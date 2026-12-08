@extends('layouts.app')

@section('title', 'Approved Loans')

@section('content')
<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Approved Loans</h2>
        <a href="{{ route('admin.dashboard') }}" class="btn btn-secondary">Back to dashboard</a>
    </div>

    <div class="card p-4">
        <form method="GET" action="{{ route('admin.approved_loans') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-9">
                <label class="form-label" for="approved-loan-search">Search by name, contact, or NRC</label>
                <input id="approved-loan-search" type="search" name="search" value="{{ $search }}" class="form-control" maxlength="255" placeholder="Name, phone number, or NRC">
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                @if($search !== '')
                    <a href="{{ route('admin.approved_loans') }}" class="btn btn-outline-secondary">Clear</a>
                @endif
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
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
                            <td>K{{ number_format($applicant->loan_amount, 2) }}</td>
                            <td>{{ $applicant->loan_duration }}</td>
                            <td>{{ $applicant->loan_status }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">{{ $search !== '' ? 'No approved loans matched your search.' : 'No approved loans found.' }}</td>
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
