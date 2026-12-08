@extends('layouts.app')

@section('title', $isEditing ? 'Edit User' : 'Create User')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card p-4">
                <h2 class="mb-4">{{ $isEditing ? 'Edit User' : 'Create User' }}</h2>

                @if($errors->any())
                    <div class="alert alert-danger">
                        @foreach($errors->all() as $error)
                            <div>{{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ $isEditing ? route('admin.users.update', $account) : route('admin.users.store') }}">
                    @csrf
                    @if($isEditing)
                        @method('PUT')
                    @endif

                    <div class="mb-3">
                        <label for="name" class="form-label">Full name</label>
                        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $account->name) }}" maxlength="255" required>
                    </div>

                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input id="username" name="username" type="text" class="form-control" value="{{ old('username', $account->username) }}" maxlength="255" autocomplete="username" required>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $account->email) }}" maxlength="255" autocomplete="email" required>
                        <div class="form-text">Password recovery links will be sent to this address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="role" class="form-label">Role</label>
                        <select id="role" name="role" class="form-select" required>
                            @foreach($roleLabels as $value => $label)
                                <option value="{{ $value }}" @selected(old('role', $account->role) === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">{{ $isEditing ? 'Set new password (optional)' : 'Initial password' }}</label>
                        <input id="password" name="password" type="password" class="form-control" minlength="8" autocomplete="new-password" @required(!$isEditing)>
                        @if($isEditing)
                            <div class="form-text">Leave blank to keep the current password.</div>
                        @else
                            <div class="form-text">Share the initial password with the user through a secure channel.</div>
                        @endif
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label">Confirm {{ $isEditing ? 'new password' : 'initial password' }}</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" minlength="8" autocomplete="new-password" @required(!$isEditing)>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">{{ $isEditing ? 'Save Changes' : 'Create User' }}</button>
                        <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
