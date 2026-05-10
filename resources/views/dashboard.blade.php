@extends('layouts.app')
@section('title', 'Dashboard')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1">Hello, {{ Auth::user()->name }} 👋</h2>
        <p class="text-muted mb-0">Run a new VIN report or review your history.</p>
    </div>
    <a href="{{ route('scan') }}" class="btn btn-primary">
        <i class="bi bi-upc-scan"></i> New Scan
    </a>
</div>

{{-- Stats --}}
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-wrap bg-primary bg-opacity-10 text-primary"><i class="bi bi-file-earmark-text"></i></div>
                <div>
                    <div class="text-muted small">Total Reports</div>
                    <div class="fs-4 fw-bold">{{ $stats['total'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-wrap bg-success bg-opacity-10 text-success"><i class="bi bi-calendar-week"></i></div>
                <div>
                    <div class="text-muted small">This Week</div>
                    <div class="fs-4 fw-bold">{{ $stats['this_week'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card stat-card h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="icon-wrap bg-danger bg-opacity-10 text-danger"><i class="bi bi-shield-exclamation"></i></div>
                <div>
                    <div class="text-muted small">Recalls Found</div>
                    <div class="fs-4 fw-bold">{{ $stats['recalls_found'] }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- Recent reports --}}
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="mb-0 fw-semibold"><i class="bi bi-clock-history"></i> Recent Reports</h5>
        <a href="{{ route('reports.index') }}" class="btn btn-sm btn-outline-primary">View all</a>
    </div>
    <div class="card-body p-0">
        @if ($recent->isEmpty())
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <p class="mt-3 mb-1">No reports yet.</p>
                <a href="{{ route('scan') }}" class="btn btn-primary btn-sm">Run your first scan</a>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Vehicle</th>
                            <th>VIN</th>
                            <th>Recalls</th>
                            <th>Date</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $r)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $r->display_name }}</div>
                                    <small class="text-muted">{{ $r->body_class }}</small>
                                </td>
                                <td><code>{{ $r->vin }}</code></td>
                                <td>
                                    @if ($r->recalls_count > 0)
                                        <span class="badge bg-danger">{{ $r->recalls_count }}</span>
                                    @else
                                        <span class="badge bg-success">None</span>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $r->created_at->diffForHumans() }}</small></td>
                                <td class="text-end">
                                    <a href="{{ route('reports.show', $r) }}" class="btn btn-sm btn-outline-primary">
                                        View <i class="bi bi-arrow-right"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
