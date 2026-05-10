<?php

namespace App\Http\Controllers;

use App\Models\VinReport;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $recent = VinReport::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->take(5)
            ->get();

        $stats = [
            'total'     => VinReport::where('user_id', $request->user()->id)->count(),
            'this_week' => VinReport::where('user_id', $request->user()->id)
                ->where('created_at', '>=', now()->subDays(7))->count(),
            'recalls_found' => VinReport::where('user_id', $request->user()->id)
                ->sum('recalls_count'),
        ];

        return view('dashboard', compact('recent', 'stats'));
    }
}
