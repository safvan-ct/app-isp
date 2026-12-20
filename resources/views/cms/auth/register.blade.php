@extends('layouts.cms-auth')

@section('title', 'Sign Up')

@section('content')
    <x-cms.auth-header header="Sign up" subheader="Enter your credentials to continue" />

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <x-cms.input name="name" label="Name" placeholder="Name" required autofocus />

        <x-cms.input type="email" name="email" label="Email Address / Username" placeholder="Email address / Username"
            required autocomplete="email" />

        <x-cms.input type="password" name="password" label="Password" placeholder="Password" required
            autocomplete="new-password" />

        <x-cms.input type="password" name="password_confirmation" label="Confirm Password" placeholder="Confirm Password"
            required autocomplete="new-password" />

        <div class="d-grid mt-4">
            <x-cms.button>Sign Up</x-cms.button>
        </div>
    </form>

    <hr />
    <h5 class="d-flex justify-content-center">
        <x-cms.link :url="route('login')">Already have an account?</x-cms.link>
    </h5>
@endsection
