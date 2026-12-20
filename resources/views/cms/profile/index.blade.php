@extends('layouts.cms')

@section('title', 'Account Settings')

@section('content')
    <x-cms.alert type="success" />
    <x-cms.alert type="error" />

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @include('cms.profile.update-profile-information')

    @include('cms.profile.update-password')

    @include('cms.profile.delete-user')
@endsection

@push('scripts')
    @if ($errors->userDeletion->isNotEmpty())
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                $('#deleteAccountModal').modal('show');
            });
        </script>
    @endif
@endpush
