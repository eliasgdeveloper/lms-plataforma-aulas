@extends('layouts.page')

@section('title', config('app.name', 'LMS') . ' - Admin')

@push('styles')
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('layouts/admin.css') }}?v=20261017c">
@endpush

@section('content')
@php
    $adminShell = trim($__env->yieldContent('admin-shell'));
    $isCourseFocus = $adminShell === 'course-focus';
@endphp
<div class="admin-wrapper{{ $isCourseFocus ? ' admin-wrapper--course-focus' : '' }}">
    <!-- Sidebar -->
    @if (! $isCourseFocus)
    <aside class="admin-sidebar">
        <div class="sidebar-header">
            <h2>LMS</h2>
            <p>Painel Admin</p>
        </div>

        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}" 
               class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                <iconify-icon icon="solar:chart-2-linear" class="icon" aria-hidden="true"></iconify-icon>
                Painel
            </a>
            <a href="{{ route('admin.usuarios.index') }}" 
               class="nav-link {{ request()->routeIs('admin.usuarios.index') ? 'active' : '' }}">
                <iconify-icon icon="solar:user-rounded-linear" class="icon" aria-hidden="true"></iconify-icon>
                Usuários
            </a>
            <a href="{{ route('admin.cursos') }}" 
               class="nav-link {{ request()->routeIs('admin.cursos') ? 'active' : '' }}">
                <iconify-icon icon="solar:square-academic-cap-linear" class="icon" aria-hidden="true"></iconify-icon>
                Cursos
            </a>
            <a href="{{ route('admin.configuracoes') }}" 
               class="nav-link {{ request()->routeIs('admin.configuracoes') ? 'active' : '' }}">
                <iconify-icon icon="solar:settings-linear" class="icon" aria-hidden="true"></iconify-icon>
                Configurações
            </a>
        </nav>

        <div class="sidebar-footer">
            <a href="{{ route('profile.edit') }}" 
               class="user-profile">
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
    @endif

    <!-- Main Content -->
    <main id="admin-content" class="admin-main">
        @yield('admin-content')
    </main>
</div>
@endsection

@push('scripts')
<script src="{{ asset('layouts/admin.js') }}" defer></script>
@endpush
