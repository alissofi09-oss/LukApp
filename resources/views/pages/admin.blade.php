@extends('layouts.base')

@section('title', 'LukApp - Administración Global')

@push('head')
    {{-- Tema guardado del administrador, aplicado antes de pintar --}}
    <script>
        (function () {
            try {
                var pref = (window.LUKAPP && window.LUKAPP.theme) || 'light';
                var resolved = pref === 'auto' ? ((new Date().getHours() >= 18 || new Date().getHours() < 6) ? 'dark' : 'light') : pref;
                document.documentElement.dataset.theme = resolved === 'dark' ? 'dark' : 'light';
                document.documentElement.dataset.themePreference = pref;
            } catch (e) {}
        })();
    </script>
    <!-- CDN de Chart.js para estadísticas globales -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
@endpush

@push('styles')
    {{-- dashboard.css: estructura compartida del panel (KPIs, tablas); admin.html original no la cargaba --}}
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/dashboard.css') }}">
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/admin.css') }}">
@endpush

@section('body')
    <div class="app-layout">
        
        <!-- SIDEBAR ADMINISTRATIVA -->
        <aside class="sidebar admin-sidebar" id="sidebar">
            <div class="sidebar-brand">
                <div class="logo-container">
                    <span class="logo-icon">A</span>
                    <span class="logo-text">LukApp <span class="badge-pro">ADMIN</span></span>
                </div>
            </div>

            <nav class="sidebar-nav">
                <span class="nav-section-title">ADMINISTRACIÓN</span>
                <ul class="nav-list" id="adminNavList">
                    <li class="nav-item active"><button type="button" class="nav-link-btn" data-target="panel"><span class="nav-icon">⌂</span><span>Panel General</span></button></li>
                    <li class="nav-item"><button type="button" class="nav-link-btn" data-target="usuarios"><span class="nav-icon">👥</span><span>Usuarios</span></button></li>
                    <li class="nav-item"><button type="button" class="nav-link-btn" data-target="estadisticas"><span class="nav-icon">📈</span><span>Estadísticas Globales</span></button></li>
                    <li class="nav-item"><button type="button" class="nav-link-btn" data-target="sistema"><span class="nav-icon">🖥️</span><span>Sistema</span></button></li>
                </ul>

                <ul class="nav-list nav-bottom">
                    <li class="nav-item"><a href="{{ route('dashboard') }}" title="Tu cuenta también es de usuario"><span class="nav-icon">💰</span><span>Mis finanzas</span></a></li>
                    <li class="nav-item"><button type="button" class="nav-link-btn" data-target="configuracion"><span class="nav-icon">⚙</span><span>{{ $authUser?->isSuperAdmin() ? 'Configuración Admin' : 'Mi rol' }}</span></button></li>
                    <li class="nav-item"><a href="{{ route('login') }}" id="btnLogout"><span class="nav-icon">↪</span><span>Cerrar sesión</span></a></li>
                </ul>
            </nav>
        </aside>

        <!-- CONTENIDO PRINCIPAL -->
        <div class="main-content">
            
            <!-- TOPBAR -->
            <header class="topbar">
                <div class="topbar-left">
                    <button type="button" class="sidebar-toggle" id="sidebarToggle">☰</button>
                    <div class="topbar-title">
                        <span class="topbar-section-label topbar-admin-label">{{ str_replace('Panel de', 'Modo', \App\Support\AdminRoles::panelLabel($authUser?->admin_role)) }}</span>
                        <h2 id="topbarTitleDynamic">Panel General</h2>
                    </div>
                </div>
                <div class="topbar-actions">
                    <button type="button" class="topbar-action" id="btnTheme" title="Cambiar tema">◐</button>
                    <div class="user-profile-widget">
                        <div class="user-avatar">A</div>
                        <div class="user-info">
                            <span class="user-name">{{ $authUser?->name ?? 'Administrador' }}</span>
                            <span class="user-plan">{{ \App\Support\AdminRoles::label($authUser?->admin_role) ?? 'Administrador' }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <main class="dashboard-container">
                
                <!-- ================== 1. PANEL GENERAL ================== -->
                <section id="section-panel" class="admin-section active">
                    <header class="page-header">
                        <div class="header-titles">
                            <h1>Resumen Global</h1>
                            <span class="records-count">Visión general del estado de LukApp</span>
                        </div>
                    </header>
                    
                    <div class="kpi-grid">
                        <article class="kpi-card">
                            <span class="kpi-label">USUARIOS REGISTRADOS</span>
                            <h2 class="kpi-value mono" id="mockUsers">--</h2>
                        </article>
                        <article class="kpi-card">
                            <span class="kpi-label">MOVIMIENTOS TOTALES</span>
                            <h2 class="kpi-value mono" id="mockMovements">--</h2>
                        </article>
                        <article class="kpi-card">
                            <span class="kpi-label">METAS CREADAS</span>
                            <h2 class="kpi-value mono" id="mockGoals">--</h2>
                        </article>
                        <article class="kpi-card">
                            <span class="kpi-label">NOTIFICACIONES</span>
                            <h2 class="kpi-value mono" id="mockNotifications">--</h2>
                        </article>
                    </div>
                </section>

                <!-- ================== 2. USUARIOS ================== -->
                <section id="section-usuarios" class="admin-section admin-users">
                    <header class="page-header">
                        <div class="header-titles">
                            <span class="page-eyebrow">Administración</span>
                            <h1>Gestión de Usuarios</h1>
                            <span class="records-count">Consulta, suspende, elimina y recupera cuentas de usuario</span>
                        </div>
                    </header>

                    <!-- Resumen de cuentas -->
                    <div class="users-summary-grid" id="usersSummary">
                        <button type="button" class="users-summary-card" data-status="">
                            <span class="users-summary-label">Usuarios registrados</span>
                            <strong class="users-summary-value mono" id="sumTotal">--</strong>
                            <span class="users-summary-hint" id="sumNew">&nbsp;</span>
                        </button>
                        <button type="button" class="users-summary-card is-success" data-status="activo">
                            <span class="users-summary-label">Activos</span>
                            <strong class="users-summary-value mono" id="sumActive">--</strong>
                            <span class="users-summary-hint">Pueden iniciar sesión</span>
                        </button>
                        <button type="button" class="users-summary-card is-muted" data-status="bloqueado">
                            <span class="users-summary-label">Bloqueados</span>
                            <strong class="users-summary-value mono" id="sumBlocked">--</strong>
                            <span class="users-summary-hint">Acceso suspendido</span>
                        </button>
                        <button type="button" class="users-summary-card is-danger" data-status="eliminado">
                            <span class="users-summary-label">En papelera</span>
                            <strong class="users-summary-value mono" id="sumTrashed">--</strong>
                            <span class="users-summary-hint" id="sumGrace">Recuperables</span>
                        </button>
                    </div>

                    <!-- Barra de herramientas -->
                    <div class="users-toolbar">
                        <div class="users-search">
                            <span class="users-search-icon" aria-hidden="true">⌕</span>
                            <input type="search" placeholder="Buscar por nombre o correo..." class="admin-search-input" aria-label="Buscar usuario">
                        </div>

                        <div class="users-filter-tabs" role="tablist" aria-label="Filtrar por estado">
                            <button type="button" class="users-filter-tab active" data-status="">Todos</button>
                            <button type="button" class="users-filter-tab" data-status="activo">Activos</button>
                            <button type="button" class="users-filter-tab" data-status="bloqueado">Bloqueados</button>
                            <button type="button" class="users-filter-tab" data-status="eliminado">Papelera</button>
                        </div>

                        <label class="users-sort">
                            <span>Ordenar</span>
                            <select id="adminUsersSort">
                                <option value="recientes">Más recientes</option>
                                <option value="nombre">Nombre (A-Z)</option>
                                <option value="acceso">Último acceso</option>
                            </select>
                        </label>
                    </div>

                    <p class="users-trash-note" id="usersTrashNote" hidden>
                        Las cuentas en la papelera conservan todos sus datos y se pueden restaurar.
                        Pasado el plazo de recuperación se borran definitivamente de forma automática.
                    </p>

                    <div class="table-responsive-container users-table-card">
                        <table class="data-table admin-table">
                            <thead id="adminUsersTableHead">
                                <!-- Renderizado por JS según el filtro -->
                            </thead>
                            <tbody id="adminUsersTableBody">
                                <!-- Renderizado por JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="admin-pagination" id="adminUsersPagination">
                        <span class="text-muted" id="adminUsersPaginationInfo"></span>
                        <div class="admin-pagination-buttons">
                            <button type="button" class="btn-secondary" id="adminUsersPrev" disabled>← Anterior</button>
                            <button type="button" class="btn-secondary" id="adminUsersNext" disabled>Siguiente →</button>
                        </div>
                    </div>
                </section>

                <!-- ================== 3. ESTADÍSTICAS GLOBALES ================== -->
                <section id="section-estadisticas" class="admin-section">
                    <header class="page-header">
                        <div class="header-titles">
                            <h1>Estadísticas Globales</h1>
                            <span class="records-count">Métricas de adopción y uso</span>
                        </div>
                    </header>
                    
                    <div class="admin-charts-grid">
                        <article class="chart-card">
                            <h3>Crecimiento de Usuarios</h3>
                            <div class="chart-wrapper" style="height:200px;"><canvas id="chartAdminUsers"></canvas></div>
                        </article>
                        <article class="chart-card">
                            <h3>Volumen de Transacciones</h3>
                            <div class="chart-wrapper" style="height:200px;"><canvas id="chartAdminTransactions"></canvas></div>
                        </article>
                    </div>
                </section>

                <!-- ================== 4. SISTEMA ================== -->
                <section id="section-sistema" class="admin-section">
                    <header class="page-header">
                        <div class="header-titles">
                            <h1>Estado del Sistema</h1>
                            <span class="records-count">Monitoreo de infraestructura del servidor</span>
                        </div>
                    </header>

                    <div class="system-grid">
                        <div class="system-card">
                            <div class="system-icon success" id="systemDbIcon">✓</div>
                            <div class="system-info">
                                <strong>Base de datos</strong>
                                <span id="systemDbStatus">Verificando conexión...</span>
                            </div>
                        </div>
                        <div class="system-card">
                            <div class="system-icon info">i</div>
                            <div class="system-info">
                                <strong>Versión del Sistema</strong>
                                <span id="systemVersion">LukApp Core v2.1.0</span>
                            </div>
                        </div>
                        <div class="system-card">
                            <div class="system-icon success">✓</div>
                            <div class="system-info">
                                <strong>Cuentas nuevas</strong>
                                <span>Inician vacías, sin datos de ejemplo</span>
                            </div>
                        </div>
                        <div class="system-card">
                            <div class="system-icon">💾</div>
                            <div class="system-info">
                                <strong>Espacio utilizado</strong>
                                <span id="systemStorage">Calculando...</span>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- ================== 5. CONFIGURACIÓN ================== -->
                <section id="section-configuracion" class="admin-section">
                    <header class="page-header">
                        <div class="header-titles">
                            @if ($authUser?->isSuperAdmin())
                            <h1>Configuración Admin</h1>
                            <span class="records-count">Preferencias del panel administrativo</span>
                            @else
                            <h1>Mi rol</h1>
                            <span class="records-count">Lo que puedes hacer en este panel</span>
                            @endif
                        </div>
                    </header>
                    @php($myRole = $authUser?->admin_role)
                    <div class="admin-settings-layout admin-config">
                        <!-- Mi rol y permisos -->
                        <div class="settings-card">
                            <h3>{{ $authUser?->isSuperAdmin() ? 'Mi rol' : 'Tus permisos' }}</h3>
                            <p><span class="role-badge role-{{ $myRole }}">{{ \App\Support\AdminRoles::label($myRole) }}</span></p>
                            <p class="text-muted" style="margin-top:12px;">Con este rol puedes:</p>
                            <ul class="perm-list">
                                @foreach (\App\Support\AdminRoles::permissions($myRole) as $perm)
                                    <li>✓ {{ \App\Support\AdminRoles::PERMISSIONS[$perm] }}</li>
                                @endforeach
                            </ul>
                            <p class="text-muted" style="margin-top:12px;">Tu cuenta también es de usuario: tus ingresos, gastos y metas están en <a href="{{ route('dashboard') }}">Mis finanzas</a>.</p>
                            @unless ($authUser?->isSuperAdmin())
                            <p class="text-muted" style="margin-top:8px;">Tu nombre y tu contraseña se cambian en la <a href="{{ route('settings') }}">configuración de tu cuenta</a>.</p>
                            @endunless
                        </div>

                        @if ($authUser?->isSuperAdmin())
                        <!-- Mi cuenta (solo el supremo; los demás roles la cambian en su configuración normal) -->
                        <div class="settings-card">
                            <h3>Mi cuenta</h3>
                            <form id="adminProfileForm" class="admin-form" novalidate>
                                <div class="input-group">
                                    <label for="adminName">NOMBRE</label>
                                    <input type="text" id="adminName" maxlength="100" value="{{ $authUser?->name }}" data-only-letters>
                                </div>
                                <button type="submit" class="btn-primary btn-sm">Guardar nombre</button>
                            </form>
                            <form id="adminPasswordForm" class="admin-form" novalidate>
                                <h4>Cambiar contraseña</h4>
                                <div class="input-group">
                                    <label for="adminCurrentPassword">CONTRASEÑA ACTUAL</label>
                                    <input type="password" id="adminCurrentPassword" autocomplete="current-password">
                                </div>
                                <div class="input-group">
                                    <label for="adminNewPassword">NUEVA CONTRASEÑA</label>
                                    <input type="password" id="adminNewPassword" autocomplete="new-password" placeholder="Mínimo 8, con letras y números" data-strength-meter>
                                </div>
                                <div class="input-group">
                                    <label for="adminConfirmPassword">CONFIRMAR CONTRASEÑA</label>
                                    <input type="password" id="adminConfirmPassword" autocomplete="new-password">
                                </div>
                                <button type="submit" class="btn-primary btn-sm">Actualizar contraseña</button>
                            </form>
                        </div>
                        @endif

                        @if ($authUser?->canAdmin('admins.manage'))
                        <!-- Equipo de administración (solo el supremo) -->
                        <div class="settings-card team-card">
                            <h3>Equipo de administración</h3>
                            <p class="text-muted">Dale un rol a cualquier persona que ya tenga cuenta en LukApp. Sigue siendo usuario con sus finanzas; el rol solo le agrega este panel.</p>
                            <form id="teamAddForm" class="team-add" novalidate>
                                <input type="email" id="teamEmail" placeholder="correo@ejemplo.com" aria-label="Correo de la persona" required>
                                <select id="teamRole" aria-label="Rol">
                                    @foreach (\App\Support\AdminRoles::catalog() as $r)
                                        <option value="{{ $r['role'] }}" @selected($r['role'] === 'soporte')>{{ $r['label'] }}</option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn-primary btn-sm">Asignar rol</button>
                            </form>
                            <div class="table-container">
                                <table class="data-table team-table">
                                    <thead><tr><th>PERSONA</th><th>ROL</th><th class="text-right">ACCIÓN</th></tr></thead>
                                    <tbody id="teamTableBody"><tr><td colspan="3" class="users-empty">Cargando...</td></tr></tbody>
                                </table>
                            </div>
                            <details class="roles-help">
                                <summary>¿Qué puede hacer cada rol?</summary>
                                <div class="roles-grid">
                                    @foreach (\App\Support\AdminRoles::catalog() as $r)
                                        <div class="role-box">
                                            <span class="role-badge role-{{ $r['role'] }}">{{ $r['label'] }}</span>
                                            <ul class="perm-list">@foreach ($r['permissions'] as $p)<li>✓ {{ $p }}</li>@endforeach</ul>
                                        </div>
                                    @endforeach
                                </div>
                            </details>
                        </div>
                        @endif
                    </div>
                </section>

            </main>
        </div>
    </div>
@endsection

@push('scripts')
    <!-- Scripts Nucleares y del Módulo Admin -->
    <script type="module" src="{{ \App\Support\Asset::url('js/core/app.js') }}"></script>
    <script type="module" src="{{ \App\Support\Asset::url('js/core/theme.js') }}"></script>
    <script type="module" src="{{ \App\Support\Asset::url('js/admin/adminController.js') }}"></script>
@endpush
