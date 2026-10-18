@extends('layouts.page')

@section('title', config('app.name', 'LMS') . ' - Professor')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('layouts/professor.css') }}?v=20261017c">
@endpush

@section('content')
@php
    $professorShell = trim($__env->yieldContent('professor-shell'));
    $isCourseFocus = $professorShell === 'course-focus';
@endphp
<div class="professor-wrapper{{ $isCourseFocus ? ' professor-wrapper--course-focus' : '' }}">
    @unless ($isCourseFocus)
    <!-- Sidebar -->
    <aside class="professor-sidebar">
        <div class="sidebar-header">
            <h2>LMS</h2>
            <p>Painel do Professor</p>
        </div>

        <nav class="sidebar-nav">
                <a href="{{ route('professor.dashboard') }}"
                    class="nav-link {{ request()->routeIs('professor.dashboard') ? 'active' : '' }}">
                <iconify-icon icon="solar:chart-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                Painel
            </a>
                <a href="{{ route('professor.cursos') }}"
                    class="nav-link {{ request()->routeIs('professor.cursos') ? 'active' : '' }}">
                     <iconify-icon icon="solar:book-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                     Cursos
                </a>
                <a href="{{ route('professor.aulas') }}"
                    class="nav-link {{ request()->routeIs('professor.aulas') ? 'active' : '' }}">
                <iconify-icon icon="solar:pen-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                Criar Aula
            </a>
                <a href="{{ route('professor.materiais') }}"
                    class="nav-link {{ request()->routeIs('professor.materiais') ? 'active' : '' }}">
                <iconify-icon icon="solar:upload-linear" class="icon" aria-hidden="true"></iconify-icon>
                Postar Material
            </a>
                <a href="{{ route('professor.alunos') }}"
                    class="nav-link {{ request()->routeIs('professor.alunos') ? 'active' : '' }}">
                <iconify-icon icon="solar:users-group-rounded-linear" class="icon" aria-hidden="true"></iconify-icon>
                Acompanhar Alunos
            </a>
                <a href="{{ route('view-as.edit') }}"
                    class="nav-link {{ request()->routeIs('view-as.edit') ? 'active' : '' }}">
                <iconify-icon icon="solar:eye-linear" class="icon" aria-hidden="true"></iconify-icon>
                Mudar papel
            </a>
        </nav>

        <div class="sidebar-footer">
                <a href="{{ route('profile.edit') }}" class="user-profile">
                <span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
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
    @endunless

    <!-- Main Content -->
    <main id="professor-content" class="professor-main">
        @yield('professor-content')
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('layouts/professor.js') }}" defer></script>
@endpush
