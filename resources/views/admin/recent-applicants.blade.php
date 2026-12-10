@extends('layouts.app')

@section('title', 'Recent Applicants')

@section('content')
<div class="container py-5">
    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('warning'))
        <div class="alert alert-warning">{{ session('warning') }}</div>
    @endif

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Recent Applicants</h2>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Back to dashboard</a>
    </div>

    <div class="card p-4">
        <form method="GET" action="{{ route('admin.applicants') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-9">
                <label class="form-label" for="applicant-search">Search by name, contact, or NRC</label>
                <input id="applicant-search" type="search" name="search" value="{{ $search }}" class="form-control" maxlength="255" placeholder="Name, phone number, or NRC">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.applicants') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Contacts</th>
                        <th>Loan Amount</th>
                        <th>Duration</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($applicants as $applicant)
                        <tr>
                            <td><a href="{{ route('application.details', $applicant) }}">{{ $applicant->name }}</a></td>
                            <td>{{ $applicant->email }}</td>
                            <td>{{ $applicant->contacts }}</td>
                            <td>K{{ number_format($applicant->loan_amount, 2) }}</td>
                            <td>{{ $applicant->loan_duration }}</td>
                            <td>
                                <div><strong>Status:</strong> {{ $applicant->loan_status }}</div>
                                <div class="mt-2"><strong>Recommendation:</strong> {{ $applicant->credit_recommendation ?? 'Not yet reviewed' }}</div>
                                <div class="mt-2"><strong>Comments:</strong> {{ $applicant->review_notes ?? 'No comments yet' }}</div>

                                @include('partials.applicant-documents', ['applicant' => $applicant])

                                <form method="POST" action="{{ route('admin.application.decision', $applicant) }}" class="mt-3">
                                    @csrf
                                    <div class="mb-2">
                                        <label class="form-label small mb-1">Decision notes</label>
                                        <textarea name="review_notes" class="form-control form-control-sm" rows="2" placeholder="Add reason for rejection or approval notes"></textarea>
                                    </div>
                                    <div class="input-group input-group-sm">
                                        <select name="decision" class="form-select" required>
                                            <option value="APPROVED">Approve</option>
                                            <option value="REJECTED">Reject</option>
                                        </select>
                                        <button type="submit" class="btn btn-dark">Save</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">{{ $search !== '' ? 'No applicants matched your search.' : 'No applicants found.' }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($applicants->hasPages())
            <div class="d-flex justify-content-center mt-4">
                {{ $applicants->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
