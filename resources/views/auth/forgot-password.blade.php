@extends('layouts.base')

@section('title', 'LukApp - Recuperar contraseña')

@push('styles')
    <link rel="stylesheet" href="{{ \App\Support\Asset::url('css/registro.css') }}">
@endpush

@section('body')
<main class="login-layout">
    <section class="login-branding">
        <div class="branding-content">
            <a href="{{ route('home') }}" class="brand-link" aria-label="LukApp">
                <img src="{{ asset('img/logo_LukApp.png') }}" alt="LukApp" class="brand-logo">
            </a>
            <div class="brand-copy">
                <span class="brand-eyebrow">Cuenta segura</span>
                <h1 class="brand-title">Recupera el acceso<br>en dos pasos.</h1>
                <div class="brand-description">
                    <h2>Solo tú recibes el código.</h2>
                    <p>Te enviamos un código de 6 dígitos al correo de tu cuenta. Vence en 15 minutos y sirve una sola vez.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="login-form-container">
        <div class="form-wrapper">
            <header class="form-header">
                <span class="form-eyebrow">¿Olvidaste tu contraseña?</span>
                <h2 id="recoveryTitle">Recuperar contraseña</h2>
            </header>

            <div class="form-message" id="recoveryMessage" role="alert" aria-live="polite" hidden></div>

            <!-- Paso 1: correo -->
            <form id="recoveryEmailForm" novalidate>
                <div class="input-group">
                    <label for="recoveryEmail">Correo electrónico de tu cuenta</label>
                    <input type="email" id="recoveryEmail" name="email" required autocomplete="email" placeholder="correo@ejemplo.com" value="{{ request('email') }}">
                </div>
                <button type="submit" class="btn-primary login-submit" id="btnSendCode" style="margin-top: 12px;">Enviarme el código</button>
            </form>

            <!-- Paso 2: código + contraseña nueva -->
            <form id="recoveryResetForm" novalidate hidden>
                <div class="input-group">
                    <label for="recoveryCode">Código de 6 dígitos</label>
                    <input type="text" id="recoveryCode" name="code" required inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000" class="code-input">
                </div>
                <div class="input-group">
                    <label for="recoveryPassword">Contraseña nueva</label>
                    <input type="password" id="recoveryPassword" name="password" required autocomplete="new-password" placeholder="Mínimo 8, con letras y números" data-strength-meter>
                </div>
                <div class="input-group">
                    <label for="recoveryPasswordConfirm">Confirmar contraseña</label>
                    <input type="password" id="recoveryPasswordConfirm" name="password_confirmation" required autocomplete="new-password" placeholder="Repite la contraseña nueva">
                </div>
                <button type="submit" class="btn-primary login-submit" id="btnResetPassword" style="margin-top: 12px;">Cambiar contraseña</button>
                <button type="button" class="signup-link" id="btnResendCode" style="margin-top: 14px;">¿No te llegó? Enviar otro código</button>
            </form>

            <footer class="form-footer">
                <p>¿Ya la recordaste? <a href="{{ route('login') }}" class="signup-link">Inicia sesión</a></p>
            </footer>
        </div>
    </section>
</main>
@endsection

@push('scripts')
    <script type="module" src="{{ \App\Support\Asset::url('js/auth/passwordRecovery.js') }}"></script>
@endpush
