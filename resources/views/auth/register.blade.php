@extends('layouts.app')

@section('title', 'Daftar - Website Saya')

@section('content')
    <section class="content">

        <div class="card auth-card">

            <span class="eyebrow">Autentikasi JWT</span>
            <h1>Daftar Akun</h1>
            <p>Buat akun baru untuk mulai mengunggah file.</p>

            <div class="alert" id="alertBox" hidden></div>

            <form id="registerForm" class="auth-form" novalidate>
                <div class="form-group">
                    <label for="name">Nama</label>
                    <input type="text" id="name" name="name" autocomplete="name" placeholder="Nama lengkap" required>
                </div>

                <div class="form-group">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" autocomplete="email" placeholder="nama@email.com" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" autocomplete="new-password" placeholder="Minimal 8 karakter" required>
                </div>

                <div class="form-group">
                    <label for="password_confirmation">Konfirmasi Password</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" placeholder="Ulangi password" required>
                </div>

                <button type="submit" class="button button-block" id="submitBtn">Daftar</button>
            </form>

            <p class="auth-switch">
                Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
            </p>

        </div>

    </section>
@endsection

@push('scripts')
    <script>
        const form = document.getElementById('registerForm');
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

            if (form.password.value !== form.password_confirmation.value) {
                showAlert('Konfirmasi password tidak cocok.');
                return;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Memproses...';

            try {
                const response = await fetch('/api/auth/register', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        name: form.name.value,
                        email: form.email.value,
                        password: form.password.value,
                        password_confirmation: form.password_confirmation.value,
                    }),
                });

                const data = await response.json();

                if (!response.ok) {
                    throw new Error(firstError(data));
                }

                localStorage.setItem('jwt_token', data.token);
                window.location.href = '/dashboard';
            } catch (error) {
                showAlert(error.message);
                submitBtn.disabled = false;
                submitBtn.textContent = 'Daftar';
            }
        });
    </script>
@endpush
