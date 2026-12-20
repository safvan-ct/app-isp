@extends('layouts.cms-auth')

@section('title', 'Login')

@section('content')
    <x-cms.auth-header header="Hi, Welcome Back" subheader="Enter your credentials to continue" />

    @if ($errors->get('email'))
        <x-cms.alert type="error" :message="$errors->first('email')" />
    @endif

    <form method="POST" action="{{ route('cms.login') }}">
        @csrf

        <x-cms.input type="email" name="email" label="Email Address / Username" error="0"
            placeholder="Email address / Username" required autofocus autocomplete="username" />

        <x-cms.input type="password" name="password" label="Password" placeholder="Password" required
            autocomplete="current-password" />

        <div class="d-flex mt-1 justify-content-between">
            <x-cms.check-box name="remember" label="Remember me" />
        </div>

        <div class="d-grid mt-4">
            <x-cms.button>Sign In</x-cms.button>
        </div>
    </form>
@endsection
