@extends('layouts.admin')

@section('admin-content')
@push('styles')
<link rel="stylesheet" href="{{ asset('pages/admin_dashboard/style.css') }}?v=20261017c">
@endpush

<div class="dashboard-hero">
    <h1>Bem-vindo, Administrador {{ auth()->user()->name }}!</h1>
    <p>Gerencie usuários, cursos e configurações da plataforma.</p>
</div>

<nav class="dashboard-nav">
    <div class="nav-card">
        <a href="{{ route('admin.usuarios.index') }}">
            <iconify-icon icon="solar:user-rounded-linear" class="icon" aria-hidden="true"></iconify-icon>
            <h3>Gerenciar Usuários</h3>
            <p>Adicione, edite ou remova usuários</p>
        </a>
    </div>
    <div class="nav-card">
        <a href="{{ route('admin.cursos') }}">
            <iconify-icon icon="solar:square-academic-cap-linear" class="icon" aria-hidden="true"></iconify-icon>
            <h3>Gerenciar Cursos</h3>
            <p>Crie e organize os cursos</p>
        </a>
    </div>
    <div class="nav-card">
        <a href="{{ route('admin.configuracoes') }}">
            <iconify-icon icon="solar:settings-linear" class="icon" aria-hidden="true"></iconify-icon>
            <h3>Configurações</h3>
            <p>Ajuste as configurações da plataforma</p>
        </a>
    </div>
</nav>

@push('scripts')
<script src="{{ asset('pages/admin_dashboard/script.js') }}" defer></script>
@endpush
@endsection
