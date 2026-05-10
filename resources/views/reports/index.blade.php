@extends('layouts.app')
@section('title', 'Report History')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
    <div>
        <h2 class="fw-bold mb-1"><i class="bi bi-clock-history"></i> Report History</h2>
        <p class="text-muted mb-0">Every VIN you've looked up, saved automatically.</p>
    </div>
    <a href="{{ route('scan') }}" class="btn btn-primary">
        <i class="bi bi-plus-lg"></i> New Report
    </a>
</div>

<form method="GET" class="mb-3">
    <div class="input-group">
        <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
        <input name="q" type="text" class="form-control" placeholder="Search by VIN, make, model, year…"
               value="{{ $search ?? '' }}">
        @if (!empty($search))
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-x-lg"></i> Clear
            </a>
        @endif
        <button class="btn btn-primary" type="submit">Search</button>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        @if ($reports->isEmpty())
            <div class="empty-state">
                <i class="bi bi-inbox"></i>
                <p class="mt-3 mb-1">
                    @if (!empty($search))
                        No reports match "<strong>{{ $search }}</strong>".
                    @else
                        No reports yet.
                    @endif
                </p>
                @if (empty($search))
                    <a href="{{ route('scan') }}" class="btn btn-primary btn-sm">Run your first scan</a>
                @endif
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Vehicle</th>
                            <th>VIN</th>
                            <th>Engine</th>
                            <th>Recalls</th>
                            <th>Date</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reports as $r)
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $r->display_name }}</div>
                                    <small class="text-muted">{{ $r->body_class ?? $r->vehicle_type }}</small>
                                </td>
                                <td><code>{{ $r->vin }}</code></td>
                                <td><small>{{ $r->engine ?: '—' }}</small></td>
                                <td>
                                    @if ($r->recalls_count > 0)
                                        <span class="badge bg-danger">{{ $r->recalls_count }}</span>
                                    @elseif ($r->is_valid_vin)
                                        <span class="badge bg-success">None</span>
                                    @else
                                        <span class="badge bg-secondary">—</span>
                                    @endif
                                </td>
                                <td><small class="text-muted">{{ $r->created_at->format('M j, Y g:i a') }}</small></td>
                                <td class="text-end">
                                    <a href="{{ route('reports.show', $r) }}" class="btn btn-sm btn-outline-primary">
                                        View
                                    </a>
                                    <form method="POST" action="{{ route('reports.destroy', $r) }}" class="d-inline"
                                          onsubmit="return confirm('Delete this report?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
    @if ($reports->hasPages())
        <div class="card-footer bg-white">
            {{ $reports->links() }}
        </div>
    @endif
</div>
@endsection
