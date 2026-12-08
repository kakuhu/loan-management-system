@extends('layouts.app')

@section('title', 'Password Recovery')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-4 text-center">Forgot your password?</h2>
                <p>Enter the email address linked to your account to request a password reset link.</p>

                @if(session('status'))
                    <div class="alert alert-success">{{ session('status') }}</div>
                @endif

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="email" class="form-label">Account email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email') }}" autocomplete="email" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Send reset link</button>
                </form>

                <div class="d-flex justify-content-center gap-3 mt-3 flex-wrap">
                    <a href="{{ route('admin.login') }}">Admin login</a>
                    <a href="{{ route('loan.officer.login') }}">Loan officer login</a>
                    <a href="{{ route('credit.officer.login') }}">Credit officer login</a>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
