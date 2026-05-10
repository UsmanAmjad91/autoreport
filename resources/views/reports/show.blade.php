@extends('layouts.app')
@section('title', $report->display_name)

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 no-print">
    <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-left"></i> Back to history
    </a>
    <div class="d-flex gap-2">
        <button onclick="window.print()" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-printer"></i> Print / Save PDF
        </button>
        <form method="POST" action="{{ route('reports.destroy', $report) }}"
              onsubmit="return confirm('Delete this report?');">
            @csrf
            @method('DELETE')
            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i> Delete</button>
        </form>
    </div>
</div>

@if (! $report->is_valid_vin)
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle-fill"></i>
        This VIN could not be decoded. Reason: {{ $report->error_message ?? 'Unknown error' }}
    </div>
@else

<div class="card border-0 shadow-sm">
    {{-- Header --}}
    <div class="report-header">
        <div class="row align-items-center g-3">
            <div class="col-md-8">
                <div class="text-uppercase small opacity-75">Vehicle History Report</div>
                <h2 class="fw-bold mb-1">{{ $report->display_name }}</h2>
                <div class="opacity-75">
                    <code class="text-warning">{{ $report->vin }}</code>
                    @if ($report->body_class) &middot; {{ $report->body_class }} @endif
                </div>
            </div>
            <div class="col-md-4 text-md-end">
                <div class="small opacity-75">Generated</div>
                <div class="fw-semibold">{{ $report->created_at->format('M j, Y g:i a') }}</div>
                <div class="small opacity-75 mt-1">Source: {{ strtoupper($report->provider) }}</div>
            </div>
        </div>
    </div>

    {{-- Headline summary --}}
    <div class="report-section">
        <h5 class="fw-bold mb-3"><i class="bi bi-info-circle text-primary"></i> Vehicle Summary</h5>
        <div class="row">
            <div class="col-md-6">
                <div class="spec-row"><span class="label">Year</span><span class="value">{{ $report->model_year ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Make</span><span class="value">{{ $report->make ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Model</span><span class="value">{{ $report->model ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Vehicle Type</span><span class="value">{{ $report->vehicle_type ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Body Class</span><span class="value">{{ $report->body_class ?: '—' }}</span></div>
            </div>
            <div class="col-md-6">
                <div class="spec-row"><span class="label">Engine</span><span class="value">{{ $report->engine ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Fuel Type</span><span class="value">{{ $report->fuel_type ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Transmission</span><span class="value">{{ $report->transmission ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Manufacturer</span><span class="value">{{ $report->manufacturer ?: '—' }}</span></div>
                <div class="spec-row"><span class="label">Plant Country</span><span class="value">{{ $report->plant_country ?: '—' }}</span></div>
            </div>
        </div>
    </div>

    {{-- Recalls --}}
    <div class="report-section">
        <h5 class="fw-bold mb-3">
            <i class="bi bi-shield-exclamation text-danger"></i>
            Safety Recalls
            @if ($report->recalls_count > 0)
                <span class="badge bg-danger ms-2">{{ $report->recalls_count }} open</span>
            @else
                <span class="badge bg-success ms-2">No open recalls</span>
            @endif
        </h5>

        @if ($report->recalls_count === 0)
            <p class="text-success mb-0">
                <i class="bi bi-check-circle-fill"></i>
                No open NHTSA safety recalls were found for this make/model/year combination.
            </p>
        @else
            @foreach ($report->recalls_data ?? [] as $r)
                <div class="recall-card">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <span class="recall-id">{{ $r['NHTSACampaignNumber'] ?? 'Recall' }}</span>
                        <small class="text-muted">{{ $r['ReportReceivedDate'] ?? '' }}</small>
                    </div>
                    <div class="fw-semibold mb-1">{{ $r['Component'] ?? '' }}</div>
                    @if (!empty($r['Summary']))
                        <p class="small mb-1"><strong>Summary:</strong> {{ $r['Summary'] }}</p>
                    @endif
                    @if (!empty($r['Consequence']))
                        <p class="small mb-1"><strong>Consequence:</strong> {{ $r['Consequence'] }}</p>
                    @endif
                    @if (!empty($r['Remedy']))
                        <p class="small mb-0"><strong>Remedy:</strong> {{ $r['Remedy'] }}</p>
                    @endif
                </div>
            @endforeach
        @endif
    </div>

    {{-- Detailed specifications --}}
    <div class="report-section">
        <h5 class="fw-bold mb-3"><i class="bi bi-list-ul text-primary"></i> Full Specifications</h5>
        <p class="small text-muted">All vehicle data fields reported by the manufacturer to NHTSA.</p>
        <div class="row">
            @php
                $rows = collect($report->decoded_data ?? [])
                    ->filter(fn ($r) => !empty($r['Value']) && $r['Value'] !== 'Not Applicable' && $r['Value'] !== '0')
                    ->values();
                $half = ceil($rows->count() / 2);
            @endphp
            <div class="col-md-6">
                @foreach ($rows->slice(0, $half) as $r)
                    <div class="spec-row">
                        <span class="label">{{ $r['Variable'] }}</span>
                        <span class="value">{{ $r['Value'] }}</span>
                    </div>
                @endforeach
            </div>
            <div class="col-md-6">
                @foreach ($rows->slice($half) as $r)
                    <div class="spec-row">
                        <span class="label">{{ $r['Variable'] }}</span>
                        <span class="value">{{ $r['Value'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Extra (paid provider) --}}
    @if (!empty($report->extra_data))
        <div class="report-section">
            <h5 class="fw-bold mb-3"><i class="bi bi-clipboard-data text-primary"></i> Additional Report Data</h5>
            <p class="small text-muted">Data from {{ strtoupper($report->provider) }}.</p>
            <pre class="small bg-light p-3 rounded"><code>{{ json_encode($report->extra_data, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES) }}</code></pre>
        </div>
    @endif

    {{-- Disclaimer --}}
    <div class="report-section">
        <p class="small text-muted mb-0">
            <i class="bi bi-info-circle"></i>
            <strong>Disclaimer:</strong> This report compiles publicly available data from the NHTSA vPIC database
            (vehicle specifications) and the NHTSA Recalls API (open safety recalls). It is intended for informational
            purposes only and does not include accident, ownership, title, or odometer history. For comprehensive
            history including accidents and title records, consult a paid service such as Carfax or AutoCheck.
        </p>
    </div>
</div>
@endif
@endsection
