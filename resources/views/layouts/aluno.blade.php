@extends('layouts.page')

@section('title', config('app.name', 'LMS') . ' - Aluno')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('layouts/aluno.css') }}?v=20261017b">
@endpush

@section('content')
<div class="aluno-wrapper">
    <!-- Sidebar -->
    <aside class="aluno-sidebar">
        <div class="sidebar-header">
            <div class="sidebar-brand">
                <img src="{{ asset('codar-entrada/img/brand-mark.svg') }}" width="36" height="36" alt="" aria-hidden="true">
                <div>
                    <h2>LMS</h2>
                    <p>Plataforma de Aulas</p>
                </div>
            </div>
        </div>

        <nav class="sidebar-nav">
                <a href="{{ route('aluno.dashboard') }}"
                    class="nav-link {{ request()->routeIs('aluno.dashboard') ? 'active' : '' }}">
                <iconify-icon icon="solar:chart-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                Painel
            </a>
                <a href="{{ route('aluno.cursos') }}"
                    class="nav-link {{ request()->routeIs('aluno.cursos') ? 'active' : '' }}">
                     <iconify-icon icon="solar:book-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                     Cursos
                </a>
                <a href="{{ route('aluno.aulas') }}"
                    class="nav-link {{ request()->routeIs('aluno.aulas') ? 'active' : '' }}">
                <iconify-icon icon="solar:book-linear" class="icon" aria-hidden="true"></iconify-icon>
                Aulas
            </a>
                <a href="{{ route('aluno.materiais') }}"
                    class="nav-link {{ request()->routeIs('aluno.materiais') ? 'active' : '' }}">
                <iconify-icon icon="solar:document-text-linear" class="icon" aria-hidden="true"></iconify-icon>
                Materiais
            </a>
                <a href="{{ route('aluno.notas') }}"
                    class="nav-link {{ request()->routeIs('aluno.notas') ? 'active' : '' }}">
                <iconify-icon icon="solar:check-circle-linear" class="icon" aria-hidden="true"></iconify-icon>
                Notas
            </a>
        </nav>

        <div class="sidebar-footer">
                <a href="{{ route('profile.edit') }}" class="user-profile">
                @if (!empty(auth()->user()->lms_badge))
                    <img class="avatar avatar--badge" src="{{ auth()->user()->lms_badge }}" alt="Selo do desafio">
                @else
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                @endif
                <div class="user-info">
                    <span class="user-name">{{ auth()->user()->name }}</span>
                    <span class="user-email">{{ auth()->user()->email }}</span>
                </div>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="logout-form">
                @csrf
                <button type="submit" class="logout-btn">Sair</button>
            </form>
        </div>
    </aside>

    <!-- Main Content -->
    <main id="aluno-content" class="aluno-main">
        @yield('aluno-content')
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('layouts/aluno.js') }}" defer></script>
@endpush
