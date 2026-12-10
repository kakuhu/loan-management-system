@extends('layouts.app')

@section('title', 'Admin Verification')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card p-4">
                <h2 class="mb-3 text-center">Verify Admin Sign-In</h2>
                <p class="text-muted text-center">Enter the email code, a 6-digit authenticator code, or one of your recovery codes.</p>

                @if(session('status'))
                    <div class="alert {{ session('pending_admin_email_status') === 'queued' ? 'alert-info' : 'alert-warning' }}">
                        {{ session('status') }}
                    </div>
                @endif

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
                        <label for="code" class="form-label">Verification or recovery code</label>
                        <input
                            type="text"
                            name="code"
                            id="code"
                            class="form-control"
                            autocomplete="one-time-code"
                            maxlength="64"
                            required
                            autofocus
                        >
                        <div class="form-text">Each recovery code can be used once. Keep unused codes private.</div>
                    </div>
                    <button type="submit" class="btn btn-warning w-100">Verify and sign in</button>
                </form>

                <form method="POST" action="{{ route('admin.mfa.resend') }}" class="mt-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary w-100">Send a new code</button>
                </form>

                <a class="text-center mt-3" href="{{ route('admin.login') }}">Return to admin login</a>
            </div>
        </div>
    </div>
</div>
@endsection
