@extends('layouts.app')

@section('title', 'Masuk - Website Saya')

@section('content')
    <section class="content">

        <div class="card auth-card">

            <span class="eyebrow">Autentikasi JWT</span>
            <h1>Masuk</h1>
            <p>Masuk untuk mengelola file upload kamu.</p>

            @if (session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            <div class="alert" id="alertBox" hidden></div>

            <form id="loginForm" class="auth-form" novalidate>
                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="current-password" placeholder="Minimal 8 karakter" required>
                </div>

                <button type="submit" class="button button-block" id="submitBtn">Masuk</button>
            </form>

            <p class="auth-switch">
                Belum punya akun? <a href="{{ route('register') }}">Daftar di sini</a>
            </p>

        </div>

    </section>
@endsection

@push('scripts')
    <script>
        const form = document.getElementById('loginForm');
        const alertBox = document.getElementById('alertBox');
        const submitBtn = document.getElementById('submitBtn');

        function showAlert(message, type = 'error') {
            alertBox.textContent = message;
            alertBox.className = `alert alert-${type}`;
            alertBox.hidden = false;
        }

        function firstError(data) {
            if (data.errors) {
                const key = Object.keys(data.errors)[0];
                return data.errors[key][0];
            }
            return data.message || 'Terjadi kesalahan. Coba lagi.';
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            alertBox.hidden = true;
            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';

            try {
                const response = await fetch('/api/auth/login', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        email: form.email.value,
                        password: form.password.value,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(firstError(data));
                }

                // Token juga disimpan di localStorage agar bisa dipakai
                // sebagai header Authorization saat memanggil API.
                localStorage.setItem('jwt_token', data.token);
                window.location.href = '/dashboard';
            } catch (error) {
                showAlert(error.message);
                submitBtn.disabled = false;
                submitBtn.textContent = 'Masuk';
            }
        });
    </script>
@endpush
