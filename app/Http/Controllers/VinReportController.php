<?php

namespace App\Http\Controllers;

use App\Models\VinReport;
use App\Services\Vin\VinReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class VinReportController extends Controller
{
public function __construct(private readonly VinReportService $service) {
        
    }

    public function index(Request $request): View
    {
        $query = VinReport::query()->where('user_id', $request->user()->id);

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('vin', 'like', "%{$search}%")
                  ->orWhere('make', 'like', "%{$search}%")
                  ->orWhere('model', 'like', "%{$search}%")
                  ->orWhere('model_year', 'like', "%{$search}%");
            });
        }

        $reports = $query->latest()->paginate(15)->withQueryString();

        return view('reports.index', compact('reports', 'search'));
    }

    public function generate(Request $request): JsonResponse
    {
        $request->validate([
            'vin' => ['required', 'string', 'min:11', 'max:17'],
        ]);

        $key = 'vin-gen:'.$request->user()->id;
        if (RateLimiter::tooManyAttempts($key, 30)) {
            return response()->json([
                'ok' => false,
                'error' => 'Too many lookups – please wait a minute and try again.',
            ], 429);
        }
        RateLimiter::hit($key, 60);

        $vin = strtoupper(trim($request->input('vin')));

        $result = $this->service->generate($vin);

        if (!($result['ok'] ?? false)) {
            VinReport::create([
                'user_id'       => $request->user()->id,
                'vin'           => $vin,
                'is_valid_vin'  => false,
                'error_message' => $result['error'] ?? 'Unknown error',
                'provider'      => 'nhtsa',
            ]);

            return response()->json([
                'ok'    => false,
                'error' => $result['error'] ?? 'Could not generate report.',
            ], 422);
        }

        $report = VinReport::create([
            'user_id'       => $request->user()->id,
            'vin'           => $vin,
            'make'          => $result['summary']['make']         ?? null,
            'model'         => $result['summary']['model']        ?? null,
            'model_year'    => $result['summary']['model_year']   ?? null,
            'vehicle_type'  => $result['summary']['vehicle_type'] ?? null,
            'body_class'    => $result['summary']['body_class']   ?? null,
            'manufacturer'  => $result['summary']['manufacturer'] ?? null,
            'plant_country' => $result['summary']['plant_country']?? null,
            'engine'        => $result['summary']['engine']       ?? null,
            'fuel_type'     => $result['summary']['fuel_type']    ?? null,
            'transmission'  => $result['summary']['transmission'] ?? null,
            'recalls_count' => $result['recalls_count']           ?? 0,
            'provider'      => $result['provider']                ?? 'nhtsa',
            'decoded_data'  => $result['decoded']                 ?? null,
            'recalls_data'  => $result['recalls']                 ?? null,
            'extra_data'    => $result['extra']                   ?? null,
            'is_valid_vin'  => true,
        ]);

        return response()->json([
            'ok'         => true,
            'report_id'  => $report->id,
            'redirect'   => route('reports.show', $report),
        ]);
    }

    /**
     * Show a single report. Cast both sides to int so type mismatches
     * (string vs int from different DB drivers) don't false-trigger 403.
     */
    public function show(Request $request, VinReport $report): View|RedirectResponse
    {
        if ((int) $report->user_id !== (int) $request->user()->id) {
            return redirect()
                ->route('reports.index')
                ->with('error', 'That report belongs to a different account.');
        }
        return view('reports.show', compact('report'));
    }

    public function destroy(Request $request, VinReport $report): RedirectResponse
    {
        if ((int) $report->user_id !== (int) $request->user()->id) {
            return redirect()
                ->route('reports.index')
                ->with('error', 'You can only delete your own reports.');
        }
        $report->delete();
        return redirect()->route('reports.index')->with('success', 'Report deleted.');
    }
}