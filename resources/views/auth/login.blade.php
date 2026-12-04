@extends('layouts.base')

@section('title', 'LukApp - Iniciar sesión')
@section('description', 'Inicia sesión en LukApp para gestionar tus finanzas')

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/login.css') }}">
@endpush

@section('body')
<main class="login-layout">


        <!-- =================================================
             PANEL DE BRANDING
        ================================================== -->
        <section
            class="login-branding"
            aria-label="Información de LukApp">

            <div class="branding-content">


                <!-- Logo -->
                <a
                    href="{{ route('home') }}"
                    class="brand-link"
                    aria-label="LukApp">

                    <img
                        src="{{ asset('img/logo_LukApp.png') }}"
                        alt="LukApp"
                        class="brand-logo">

                </a>


                <!-- Presentación -->
                <div class="brand-copy">

                    <span class="brand-eyebrow">
                        Gestión financiera
                    </span>

                    <h1 class="brand-title">
                        Finanzas claras.
                        <br>
                        Decisiones inteligentes.
                    </h1>


                    <div class="brand-description">

                        <h2>
                            Controla tu dinero, no al revés.
                        </h2>

                        <p>
                            Registra tus movimientos, analiza tus
                            hábitos financieros y establece metas
                            para llevar un mejor control de tu dinero.
                        </p>

                    </div>

                </div>


                <!-- Beneficios -->
                <div class="brand-features">

                    <div class="feature-item">

                        <span
                            class="feature-icon"
                            aria-hidden="true">
                            ✓
                        </span>

                        <span>
                            Organiza tus ingresos y gastos
                        </span>

                    </div>


                    <div class="feature-item">

                        <span
                            class="feature-icon"
                            aria-hidden="true">
                            ✓
                        </span>

                        <span>
                            Visualiza tu comportamiento financiero
                        </span>

                    </div>


                    <div class="feature-item">

                        <span
                            class="feature-icon"
                            aria-hidden="true">
                            ✓
                        </span>

                        <span>
                            Define y controla tus metas
                        </span>

                    </div>

                </div>

            </div>

        </section>


        <!-- =================================================
             PANEL DE AUTENTICACIÓN
        ================================================== -->
        <section
            class="login-form-container"
            aria-labelledby="loginTitle">

            <div class="form-wrapper">


                <!-- Encabezado -->
                <header class="form-header">

                    <span class="form-eyebrow">
                        Bienvenido
                    </span>

                    <h2 id="loginTitle">
                        Iniciar sesión
                    </h2>

                    <p>
                        Accede a tu panel financiero de LukApp.
                    </p>

                </header>


                <!-- =================================================
                     MENSAJE DE AUTENTICACIÓN
                ================================================== -->
                @php($statusMessage = session('status_error') ?? session('status_info'))
                <div
                    class="form-message {{ session('status_error') ? 'error' : (session('status_info') ? 'info' : '') }}"
                    id="loginMessage"
                    role="alert"
                    aria-live="polite"
                    @unless ($statusMessage) hidden @endunless>{{ $statusMessage }}</div>


                <!-- =================================================
                     FORMULARIO
                ================================================== -->
                <form
                    id="loginForm"
                    @if (session('restore_email')) data-restore-email="{{ session('restore_email') }}" @endif
                    novalidate>


                    <!-- Correo -->
                    <div class="input-group">

                        <label for="userEmail">
                            Correo electrónico
                        </label>

                        <input
                            type="email"
                            id="userEmail"
                            name="email"
                            placeholder="correo@ejemplo.com"
                            autocomplete="email"
                            inputmode="email"
                            required
                            aria-required="true">

                    </div>


                    <!-- Contraseña -->
                    <div class="input-group">

                        <div class="label-row">

                            <label for="userPassword">
                                Contraseña
                            </label>

                            <button
                                type="button"
                                class="forgot-password"
                                id="btnForgotPassword">
                                ¿Olvidaste tu contraseña?
                            </button>

                        </div>


                        <div class="password-field">

                            <input
                                type="password"
                                id="userPassword"
                                name="password"
                                placeholder="Ingresa tu contraseña"
                                autocomplete="current-password"
                                required
                                aria-required="true">

                            <button
                                type="button"
                                class="password-toggle"
                                id="btnTogglePassword"
                                aria-label="Mostrar contraseña"
                                aria-pressed="false">

                                Mostrar

                            </button>

                        </div>

                    </div>


                    <!-- Recordar sesión -->
                    <div class="checkbox-group">

                        <input
                            type="checkbox"
                            id="rememberSession"
                            name="remember">

                        <label for="rememberSession">
                            Recordar sesión
                        </label>

                    </div>


                    <!-- Ingresar -->
                    <button
                        type="submit"
                        class="btn-primary login-submit"
                        id="btnLogin">

                        Ingresar a LukApp

                    </button>

                    @if (\App\Http\Controllers\Web\GoogleAuthController::enabled())
                        <div class="form-divider"><span>o</span></div>

                        <a href="{{ route('google.redirect') }}" class="btn-google" id="btnGoogleLogin">
                            <svg width="18" height="18" viewBox="0 0 48 48" aria-hidden="true"><path fill="#FFC107" d="M43.6 20.5H42V20H24v8h11.3C33.7 32.7 29.2 36 24 36c-6.6 0-12-5.4-12-12s5.4-12 12-12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 12.9 4 4 12.9 4 24s8.9 20 20 20 20-8.9 20-20c0-1.3-.1-2.4-.4-3.5z"/><path fill="#FF3D00" d="m6.3 14.7 6.6 4.8C14.7 15.1 19 12 24 12c3.1 0 5.8 1.2 7.9 3.1l5.7-5.7C34 6.1 29.3 4 24 4 16.3 4 9.7 8.3 6.3 14.7z"/><path fill="#4CAF50" d="M24 44c5.2 0 9.9-2 13.4-5.2l-6.2-5.2C29.2 35.1 26.7 36 24 36c-5.2 0-9.6-3.3-11.3-7.9l-6.5 5C9.5 39.6 16.2 44 24 44z"/><path fill="#1976D2" d="M43.6 20.5H42V20H24v8h11.3c-.8 2.2-2.2 4.2-4.1 5.6l6.2 5.2C37 39.2 44 34 44 24c0-1.3-.1-2.4-.4-3.5z"/></svg>
                            <span>Continuar con Google</span>
                        </a>
                    @endif

                </form>


                <!-- =================================================
                     REGISTRO
                ================================================== -->
                <footer class="form-footer">

                    <p>
                        ¿No tienes una cuenta?

                        <button
                            type="button"
                            class="signup-link"
                            id="btnRegister">

                            Regístrate gratis

                        </button>
                    </p>

                </footer>

            </div>

        </section>

    </main>
@endsection

@push('scripts')
    <script type="module" src="{{ \App\Support\Asset::url('js/auth/authController.js') }}"></script>
@endpush
