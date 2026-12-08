@extends('layouts.app')

@section('title', 'Audit Trail')

@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1">Audit Trail</h2>
            <p class="text-muted mb-0">Recent account and loan workflow activity.</p>
        </div>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-secondary">Back to dashboard</a>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Actor</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>Metadata</th>
                        <th>IP address</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($auditLogs as $entry)
                        <tr>
                            <td class="text-nowrap">{{ $entry->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td>{{ $entry->actor_name ?? 'Unknown' }}{{ $entry->actor_id ? ' (#'.$entry->actor_id.')' : '' }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($entry->actor_role)) }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($entry->action)) }}</td>
                            <td>{{ $entry->subject_type ? $entry->subject_type.' #'.$entry->subject_id : '—' }}</td>
                            <td><code>{{ json_encode($entry->metadata ?? [], JSON_UNESCAPED_SLASHES) }}</code></td>
                            <td>{{ $entry->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">No audit activity has been recorded.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-body">
            {{ $auditLogs->links() }}
        </div>
    </div>
</div>
@endsection
