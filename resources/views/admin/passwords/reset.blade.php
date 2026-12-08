@extends('layouts.app')

@section('title', 'Choose a New Password')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-4 text-center">Choose a new password</h2>

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label for="email" class="form-label">Account email</label>
                        <input type="email" name="email" id="email" class="form-control" value="{{ old('email', $email) }}" autocomplete="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">New password</label>
                        <input type="password" name="password" id="password" class="form-control" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label for="password_confirmation" class="form-label">Confirm new password</label>
                        <input type="password" name="password_confirmation" id="password_confirmation" class="form-control" autocomplete="new-password" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Reset password</button>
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
