@extends('layouts.cms-auth')

@section('title', 'Forgot Password')

@section('content')
    <x-cms.auth-header
        subheader="Forgot your password? No problem. Just let us know your email address and we will email you a password reset link that will allow you to choose a new one." />

    <x-cms.auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <x-cms.input type="email" name="email" label="Email" placeholder="Email" autofocus required />

        <div class="d-grid mt-4">
            <x-cms.button>Email Password Reset Link</x-cms.button>
        </div>
    </form>

    <hr />
    <h5 class="d-flex justify-content-center">
        <x-cms.link :url="route('login')">Sign In</x-cms.link>
    </h5>
@endsection
