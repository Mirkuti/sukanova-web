@extends('layouts.app', ['hideNav' => true])

@section('title', 'Sign in · SukaNova')

@section('content')
{{--
    The phone's login, on the web.

    One centred column over a full-bleed cane photo that dissolves into
    the canvas colour partway down — the same treatment SugarcaneBackdrop
    gives it in the app. The fields sit on the faded half, so the artwork
    is behind the brand and never behind the typing.
--}}
<div class="login">
    <div class="backdrop" aria-hidden="true"></div>
    <img src="{{ asset('images/cane.png') }}" alt="" class="cane" aria-hidden="true"
         onerror="this.style.display='none'">

    <div class="login-form">
        <img src="{{ asset('images/icon.png') }}" alt="" class="login-logo" width="88" height="88">

        <div class="wordmark"><span class="suka">Suka</span><span class="nova">Nova</span></div>
        <p class="tagline">Sign in to monitor your vinegar</p>

        @if (session('status'))
            <div class="flash">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('login.submit') }}" novalidate>
            @csrf

            <div class="field">
                {{-- The placeholder carries the name, as on the phone, so
                     the label is for screen readers only. A field whose
                     only name is a placeholder is unreadable once it has
                     text in it. --}}
                <label for="email" class="visually-hidden">Email</label>
                <div class="input-icon">
                    <span class="material-symbols-rounded" aria-hidden="true">mail</span>
                    <input type="email" id="email" name="email" placeholder="Email"
                           value="{{ old('email') }}" autocomplete="email" autofocus
                           @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                </div>
                @error('email')
                    <p class="error-text" id="email-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="field">
                <label for="password" class="visually-hidden">Password</label>
                <div class="input-icon">
                    <span class="material-symbols-rounded" aria-hidden="true">lock</span>
                    <input type="password" id="password" name="password" placeholder="Password"
                           autocomplete="current-password"
                           @error('password') aria-invalid="true" aria-describedby="password-error" @enderror>
                    <button type="button" class="peek" data-peek="password"
                            aria-label="Show password" aria-pressed="false">
                        <span class="material-symbols-rounded" aria-hidden="true">visibility</span>
                    </button>
                </div>
                @error('password')
                    <p class="error-text" id="password-error">{{ $message }}</p>
                @enderror
            </div>

            <div class="login-forgot">
                {{-- Its own form, so pressing it never submits the
                     password with the sign-in request. --}}
                <button type="submit" form="forgot" class="linkish">Forgot password?</button>
            </div>

            <button type="submit" class="btn">Sign in</button>
        </form>

        <form method="POST" action="{{ route('password.forgot') }}" id="forgot">
            @csrf
            <input type="hidden" name="email" value="{{ old('email') }}" data-mirror-email>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        'use strict';

        // Keeps the hidden field in step with what is typed above, so
        // Forgot password? uses the address on screen rather than the
        // last one that was submitted.
        var email = document.getElementById('email');
        var mirror = document.querySelector('[data-mirror-email]');
        if (email && mirror) {
            email.addEventListener('input', function () { mirror.value = email.value; });
        }

        document.querySelectorAll('[data-peek]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var input = document.getElementById(btn.getAttribute('data-peek'));
                if (!input) return;
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                btn.setAttribute('aria-pressed', show ? 'true' : 'false');
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
                btn.querySelector('.material-symbols-rounded').textContent =
                    show ? 'visibility_off' : 'visibility';
            });
        });
    })();
</script>
@endpush
