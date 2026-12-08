@extends('layouts.app')

@section('title', 'Tentang Saya - Website Saya')

@section('content')
    <section class="content">

        <div class="card">

            <span class="eyebrow">Tentang Saya</span>

            <h1>Tentang Saya</h1>

            <p id="aboutText">
                Halo Pengunjung! Selamat datang di halaman kedua website saya.
            </p>

            <p class="muted-text">
                Website ini merupakan project lanjutan mata kuliah Pemrograman Web yang kini
                dilengkapi autentikasi JWT, upload file, dan file storage menggunakan Laravel.
            </p>

            <a href="{{ route('home') }}" class="button" id="backBtn">
                Kembali ke Halaman Utama
            </a>

        </div>

    </section>
@endsection

@push('scripts')
    <script>
        const namaPengguna = @json(auth()->user()?->name ?? 'Pengunjung');
        document.getElementById('aboutText').textContent =
            `Halo ${namaPengguna}! Selamat datang di halaman kedua website saya.`;
    </script>
@endpush
