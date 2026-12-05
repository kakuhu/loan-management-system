@extends('layouts.app')

@section('title', 'Admin Verification')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-4 text-center">Verify your sign-in</h2>
                <p>Enter the six-digit code sent to your administrator email address.</p>

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.mfa.verify') }}">
                    @csrf
                    <div class="mb-3">
                        <label for="code" class="form-label">Verification code</label>
                        <input type="text" name="code" id="code" class="form-control" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Verify</button>
                </form>

                <a class="text-center mt-3" href="{{ route('admin.login') }}">Return to admin login</a>
            </div>
        </div>
    </div>
</div>
@endsection
