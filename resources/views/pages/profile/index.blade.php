@extends('layouts.page')

@section('content')
@push('styles')
<link rel="stylesheet" href="{{ asset('pages/profile/style.css') }}?v=20261017b">
@endpush

<div class="profile-container">
    <header class="profile-heading">
        <h1>{{ __('Profile') }}</h1>
        <p>Gerencie seus dados, mantenha sua conta segura e controle suas preferências.</p>
    </header>
    
    <div class="profile-sections">
        <section class="profile-section">
            @include('profile.partials.update-profile-information-form')
        </section>

        <section class="profile-section">
            @include('profile.partials.update-password-form')
        </section>

        <section class="profile-section">
            @include('profile.partials.delete-user-form')
        </section>
    </div>
</div>

@push('scripts')
<script src="{{ asset('pages/profile/script.js') }}" defer></script>
@endpush
@endsection
