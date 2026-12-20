@extends('layouts.cms-auth')

@section('title', 'Reset Password')

@section('content')
    <form method="POST" action="{{ route('password.store') }}" class="mt-3">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-cms.input type="email" name="email" label="Email" placeholder="Email" required autofocus
            autocomplete="email" />

        <x-cms.input type="password" name="password" label="Password" placeholder="Password" required
            autocomplete="new-password" />

        <x-cms.input type="password" name="password_confirmation" label="Confirm Password" placeholder="Confirm Password"
            required autocomplete="new-password" />

        <div class="d-grid mt-4">
            <x-cms.button>Reset Password</x-cms.button>
        </div>
    </form>
@endsection
