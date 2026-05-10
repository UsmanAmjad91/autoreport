<?php

namespace App\Services\Vin;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Aggregates a "Carfax-style" report from free + optional paid sources.
 *
 * FREE sources used (no API key required):
 *   - NHTSA vPIC  : VIN decoding (make, model, year, engine, plant, ~130 fields)
 *   - NHTSA api.nhtsa.gov : safety recalls for the VIN's make/model/year
 */
class VinReportService
{
    public function generate(string $vin): array
    {
        $vin = strtoupper(trim($vin));

        $validation = VinValidator::validate($vin);
        if (!$validation['valid']) {
            return [
                'ok'    => false,
                'vin'   => $vin,
                'error' => $validation['reason'],
            ];
        }

        $decoded = Cache::remember("vin:decoded:{$vin}", now()->addHours(24), function () use ($vin) {
            return $this->fetchNhtsaDecode($vin);
        });

        if (empty($decoded) || !is_array($decoded)) {
            return [
                'ok'    => false,
                'vin'   => $vin,
                'error' => 'Failed to decode VIN with NHTSA. Please try again.',
            ];
        }

        $summary = $this->extractSummary($decoded);

        $recalls = [];
        if ($summary['make'] && $summary['model'] && $summary['model_year']) {
            $recalls = Cache::remember(
                "vin:recalls:{$summary['make']}:{$summary['model']}:{$summary['model_year']}",
                now()->addHours(12),
                fn () => $this->fetchRecalls($summary['make'], $summary['model'], $summary['model_year'])
            );
        }

        $extra = [];
        $provider = config('services.vin.paid_provider');
        if (!empty($provider) && !empty(config('services.vin.paid_api_key'))) {
            try {
                $extra = $this->fetchPaidProviderData($vin, $provider);
            } catch (\Throwable $e) {
                Log::warning('Paid VIN provider failed: '.$e->getMessage());
            }
        }

        return [
            'ok'              => true,
            'vin'             => $vin,
            'validation_note' => $validation['reason'],
            'summary'         => $summary,
            'decoded'         => $decoded,
            'recalls'         => $recalls,
            'recalls_count'   => count($recalls),
            'extra'           => $extra,
            'provider'        => empty($provider) ? 'nhtsa' : $provider,
        ];
    }

    /**
     * Build an HTTP client with our bundled CA cert (fixes shared-hosting cURL SSL issues).
     */
    private function http()
    {
        $caBundle = storage_path('certs/cacert.pem');
        $client = Http::timeout(15)->retry(2, 500);

        if (file_exists($caBundle)) {
            $client = $client->withOptions([
                'verify' => $caBundle,
            ]);
        }

        return $client;
    }

    private function fetchNhtsaDecode(string $vin): array
    {
        $base = config('services.vin.nhtsa_vpic_base', 'https://vpic.nhtsa.dot.gov/api');
        try {
            $resp = $this->http()->get("{$base}/vehicles/DecodeVin/{$vin}", ['format' => 'json']);

            if (!$resp->successful()) {
                Log::warning("NHTSA decode HTTP {$resp->status()} for VIN {$vin}");
                return [];
            }
            return $resp->json('Results') ?? [];
        } catch (\Throwable $e) {
            Log::error('NHTSA decode failed: '.$e->getMessage());
            return [];
        }
    }

    private function fetchRecalls(string $make, string $model, string $year): array
    {
        $base = config('services.vin.nhtsa_recalls_base', 'https://api.nhtsa.gov');
        try {
            $resp = $this->http()->get("{$base}/recalls/recallsByVehicle", [
                'make'      => $make,
                'model'     => $model,
                'modelYear' => $year,
            ]);
            if (!$resp->successful()) return [];
            return $resp->json('results') ?? [];
        } catch (\Throwable $e) {
            Log::warning('NHTSA recalls failed: '.$e->getMessage());
            return [];
        }
    }

    private function fetchPaidProviderData(string $vin, string $provider): array
    {
        $key = config('services.vin.paid_api_key');

        switch (strtolower($provider)) {
            case 'vinaudit':
                $resp = $this->http()->get('https://specifications.vinaudit.com/v3/specifications', [
                    'key'    => $key,
                    'vin'    => $vin,
                    'format' => 'json',
                ]);
                return $resp->successful() ? ($resp->json() ?? []) : [];

            case 'clearvin':
                $resp = $this->http()->withHeaders(['Authorization' => "Bearer {$key}"])
                    ->get("https://api.clearvin.com/v1/report/{$vin}");
                return $resp->successful() ? ($resp->json() ?? []) : [];

            case 'autocheck':
            case 'carfax':
                Log::info("Provider {$provider} configured but adapter not implemented. Add the call here.");
                return [];

            default:
                return [];
        }
    }

    private function extractSummary(array $decoded): array
    {
        $get = function (string $variable) use ($decoded): ?string {
            foreach ($decoded as $row) {
                if (($row['Variable'] ?? null) === $variable) {
                    $val = $row['Value'] ?? null;
                    return ($val === '' || $val === 'Not Applicable' || $val === null) ? null : $val;
                }
            }
            return null;
        };

        $engine = collect([
            $get('Engine Number of Cylinders'),
            $get('Displacement (L)') ? $get('Displacement (L)').'L' : null,
            $get('Engine Configuration'),
        ])->filter()->implode(' ');

        return [
            'make'           => $get('Make'),
            'model'          => $get('Model'),
            'model_year'     => $get('Model Year'),
            'vehicle_type'   => $get('Vehicle Type'),
            'body_class'     => $get('Body Class'),
            'manufacturer'   => $get('Manufacturer Name'),
            'plant_country'  => $get('Plant Country'),
            'plant_city'     => $get('Plant City'),
            'plant_state'    => $get('Plant State'),
            'engine'         => $engine ?: null,
            'fuel_type'      => $get('Fuel Type - Primary'),
            'transmission'   => $get('Transmission Style'),
            'drive_type'     => $get('Drive Type'),
            'doors'          => $get('Doors'),
            'series'         => $get('Series'),
            'trim'           => $get('Trim'),
            'gvwr'           => $get('Gross Vehicle Weight Rating From'),
            'error_code'     => $get('Error Code'),
            'error_text'     => $get('Error Text'),
        ];
    }
}