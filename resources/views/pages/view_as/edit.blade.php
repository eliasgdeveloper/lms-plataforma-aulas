@extends('layouts.page')

@section('title', 'Mudar papel')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('pages/view_as/style.css') }}?v=20261017c">
@endpush

@section('content')
<div class="role-switch-page">
    <header class="role-switch-heading">
        <span class="role-switch-heading__icon" aria-hidden="true">
            <iconify-icon icon="solar:users-group-rounded-linear"></iconify-icon>
        </span>
        <div>
            <h1>Mudar papel para...</h1>
            <p>
        Escolha um papel para ver a plataforma como essa pessoa vê.
        Sua conta continua sendo <strong>{{ \App\Support\ViewAs::label($realRole) }}</strong>.
        Nada do que você marcar na prévia é gravado, e o progresso do Leandro não muda.
            </p>
        </div>
    </header>

    <section class="role-switch-card" aria-label="Papéis disponíveis">
        <p class="role-switch-current">Papel atual da tela: <strong>{{ \App\Support\ViewAs::label($effectiveRole) }}</strong></p>
        <div class="role-switch-options">
        @foreach ($roles as $role => $label)
            <form method="POST" action="{{ route('view-as.update') }}" class="role-switch-form">
                @csrf
                <input type="hidden" name="role" value="{{ $role }}">
                <button type="submit" class="role-option{{ $effectiveRole === $role ? ' is-current' : '' }}">
                    @switch($role)
                        @case('admin')
                            <iconify-icon icon="solar:settings-linear" class="role-option__icon role-option__icon--admin" aria-hidden="true"></iconify-icon>
                            @break
                        @case('professor')
                            <iconify-icon icon="solar:square-academic-cap-linear" class="role-option__icon role-option__icon--professor" aria-hidden="true"></iconify-icon>
                            @break
                        @case('aluno')
                            <iconify-icon icon="solar:book-2-linear" class="role-option__icon role-option__icon--student" aria-hidden="true"></iconify-icon>
                                @break
                            @default
                            <iconify-icon icon="solar:user-rounded-linear" class="role-option__icon role-option__icon--default" aria-hidden="true"></iconify-icon>
                    @endswitch
                    <span class="role-option__label">
                        <span>{{ $label }}</span>
                        @if ($realRole === $role)
                            <small>Seu papel</small>
                        @endif
                    </span>
                    <iconify-icon icon="solar:alt-arrow-right-linear" class="role-option__arrow" aria-hidden="true"></iconify-icon>
                </button>
            </form>
        @endforeach
        </div>
    </section>

    <a href="{{ url()->previous() }}" class="role-switch-cancel">Voltar</a>
</div>
@endsection
