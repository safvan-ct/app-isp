@extends('layouts.cms-auth')

@section('title', 'Confirm Password')

@section('content')
    <x-cms.auth-header
        subheader="This is a secure area of the application. Please confirm your password before continuing." />

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <x-cms.input type="password" name="password" label="Password" placeholder="Password" required
            autocomplete="current-password" autofocus />

        <div class="d-grid">
            <x-cms.button>Confirm</x-cms.button>
        </div>
    </form>
@endsection
