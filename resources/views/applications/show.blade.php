@extends('layouts.app')

@section('title', 'Application Details')

@section('content')
<div class="container py-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
        <div>
            <p class="text-uppercase text-primary fw-bold mb-1">Application #{{ $applicant->id }}</p>
            <h2 class="mb-1">{{ $applicant->name }}</h2>
            <p class="text-muted mb-0">{{ $applicant->loan_status }} · Submitted {{ $applicant->reg_date }}</p>
        </div>
        <a href="{{ url()->previous() }}" class="btn btn-outline-secondary">Back</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h4 class="mb-3">Personal and contact details</h4>
                    <dl class="row mb-0">
                        @foreach([
                            'name' => 'Full name',
                            'date_of_birth' => 'Date of birth',
                            'email' => 'Email',
                            'nrc' => 'NRC',
                            'contacts' => 'Phone number',
                            'cell_number' => 'Cell number',
                            'gps_coordinates' => 'GPS coordinates',
                            'location' => 'Location',
                            'marital_status' => 'Marital status',
                            'spouse_name' => 'Spouse name',
                        ] as $field => $label)
                            @if(filled($applicant->{$field}))
                                <dt class="col-sm-5">{{ $label }}</dt>
                                <dd class="col-sm-7">{{ $applicant->{$field} }}</dd>
                            @endif
                        @endforeach
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <h4 class="mb-3">Loan details</h4>
                    <dl class="row mb-0">
                        @foreach([
                            'loan_amount' => 'Principal amount',
                            'interest_rate' => 'Interest rate (%)',
                            'interest_amount' => 'Interest amount',
                            'loan_processing_fee' => 'Processing fee',
                            'total_amount_repayable' => 'Total repayable',
                            'loan_duration' => $applicant->source === 'web' ? 'Duration (months)' : 'Duration (weeks)',
                            'source' => 'Application source',
                            'admin_decision_at' => 'Final decision time',
                            'loan_status' => 'Status',
                            'credit_recommendation' => 'Credit recommendation',
                            'review_notes' => 'Review notes',
                        ] as $field => $label)
                            @if(filled($applicant->{$field}))
                                <dt class="col-sm-5">{{ $label }}</dt>
                                <dd class="col-sm-7">
                                    @if(in_array($field, ['loan_amount', 'interest_amount', 'loan_processing_fee', 'total_amount_repayable'], true))
                                        ZMW {{ number_format((float) $applicant->{$field}, 2) }}
                                    @else
                                        {{ $applicant->{$field} }}
                                    @endif
                                </dd>
                            @endif
                        @endforeach
                        @if($applicant->created_by)
                            <dt class="col-sm-5">Created by</dt>
                            <dd class="col-sm-7">{{ $creator?->username ?? 'Account #'.$applicant->created_by }}</dd>
                        @endif
                    </dl>
                    @if($applicant->declaration_accepted_at)
                        <p class="small text-muted mb-0">Applicant declaration accepted {{ $applicant->declaration_accepted_at->format('Y-m-d H:i:s') }}</p>
                    @endif
                </div>
            </div>
        </div>

        @if(filled($applicant->business_type)
            || filled($applicant->business_experience_years)
            || filled($applicant->stock_of_item_sold)
            || filled($applicant->average_daily_sales)
            || filled($applicant->business_address))
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h4 class="mb-3">Business and field details</h4>
                        <dl class="row mb-0">
                            @foreach([
                                'business_type' => 'Business type',
                                'business_experience_years' => 'Business experience (years)',
                                'stock_of_item_sold' => 'Stock of items sold',
                                'average_daily_sales' => 'Average daily sales',
                                'business_address' => 'Business address',
                            ] as $field => $label)
                                @if(filled($applicant->{$field}))
                                    <dt class="col-sm-5">{{ $label }}</dt>
                                    <dd class="col-sm-7">{{ $applicant->{$field} }}</dd>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                </div>
            </div>
        @endif

        @if($applicant->public_application_details)
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body">
                        <h4 class="mb-3">Address, employment and next of kin</h4>
                        <dl class="row mb-0">
                            @foreach([
                                'residential_address' => 'Street address',
                                'residential_address_line_2' => 'Address line 2',
                                'city' => 'City',
                                'state' => 'State / Province',
                                'zip_code' => 'Zip code',
                                'country' => 'Country',
                                'next_of_kin_first_name' => 'Next of kin first name',
                                'next_of_kin_last_name' => 'Next of kin last name',
                                'next_of_kin_phone' => 'Next of kin phone',
                                'next_of_kin_relationship' => 'Next of kin relationship',
                                'employer_name' => 'Employer',
                                'job_title' => 'Job title',
                                'employee_number' => 'Employee number',
                                'monthly_net_salary' => 'Monthly net salary',
                                'collateral_description' => 'Collateral description',
                            ] as $field => $label)
                                @if(filled($applicant->public_application_details[$field] ?? null))
                                    <dt class="col-sm-5">{{ $label }}</dt>
                                    <dd class="col-sm-7">{{ $applicant->public_application_details[$field] }}</dd>
                                @endif
                            @endforeach
                        </dl>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-3">Uploaded documents</h4>
                    @include('partials.applicant-documents', ['applicant' => $applicant])
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
