{{-- Halaman masuk: form dikirim ke AuthController@masuk (tabel pengguna). Latar: foto kampus Telkom University. --}}
@extends('layouts.app')

@section('judul', 'Masuk · PilahKu')
@section('polos', '1')
@section('lebar', 'max-w-6xl')

@push('gaya')
    <style>
        /* Kaca cair: lapisan putih tembus pandang + blur latar, dengan kilau tipis di tepi atas. */
        .pk-kaca {
            background: linear-gradient(155deg, rgb(255 255 255 / .86), rgb(255 255 255 / .74));
            border: 1px solid rgb(255 255 255 / .65);
            box-shadow: 0 30px 80px -24px rgb(6 30 18 / .55), inset 0 1px 0 rgb(255 255 255 / .9), inset 0 -1px 0 rgb(255 255 255 / .25);
            -webkit-backdrop-filter: blur(22px) saturate(170%);
            backdrop-filter: blur(22px) saturate(170%);
        }
        .pk-kaca-gelap {
            background: rgb(255 255 255 / .1);
            border: 1px solid rgb(255 255 255 / .22);
            -webkit-backdrop-filter: blur(14px) saturate(150%);
            backdrop-filter: blur(14px) saturate(150%);
        }
        .pk-kaca-input {
            background: rgb(255 255 255 / .78);
            border: 1px solid rgb(15 61 38 / .16);
            transition: border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
        }
        .pk-kaca-input:hover { border-color: rgb(15 61 38 / .3); }
        .pk-kaca-input:focus { outline: none; background: #fff; border-color: #15803d; box-shadow: 0 0 0 4px rgb(22 163 74 / .2); }
        .pk-kaca-input[aria-invalid="true"] { border-color: #b91c1c; box-shadow: 0 0 0 4px rgb(185 28 28 / .12); }
        .pk-kaca-input::placeholder { color: #5b6b62; }
        /* Tanpa dukungan blur atau pengguna meminta transparansi rendah: pakai permukaan padat. */
        @supports not ((backdrop-filter: blur(1px)) or (-webkit-backdrop-filter: blur(1px))) {
            .pk-kaca { background: #fff; }
            .pk-kaca-gelap { background: rgb(11 46 29 / .75); }
        }
        @media (prefers-reduced-transparency: reduce) {
            .pk-kaca { background: #fff; -webkit-backdrop-filter: none; backdrop-filter: none; }
            .pk-kaca-gelap { background: rgb(11 46 29 / .85); -webkit-backdrop-filter: none; backdrop-filter: none; }
        }
        @media (prefers-reduced-motion: no-preference) {
            .pk-muncul { animation: pk-muncul .5s cubic-bezier(.2, .8, .2, 1) both; }
            .pk-muncul-2 { animation-delay: .08s; }
        }
        /* Tidak mulai dari opacity 0: teks tetap terbaca pembaca layar & test browser selama animasi. */
        @keyframes pk-muncul { from { opacity: .55; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    </style>
@endpush

@section('isi')
    {{-- Latar foto kampus, menutup seluruh layar --}}
    <div aria-hidden="true" class="fixed inset-0 z-0 overflow-hidden">
        <img src="{{ asset('images/kampus-telkom.jpg') }}" alt="" class="size-full object-cover object-[50%_40%]" fetchpriority="high" decoding="async">
        <div class="absolute inset-0 bg-gradient-to-br from-[#06281a]/85 via-[#0b3d26]/55 to-[#06281a]/30"></div>
        <div class="absolute inset-x-0 bottom-0 h-1/2 bg-gradient-to-t from-[#04180f]/80 to-transparent"></div>
    </div>

    <div class="relative z-10 grid items-center gap-8 lg:grid-cols-[1.1fr_minmax(0,440px)] lg:gap-14">
        {{-- Sisi merek --}}
        <section class="pk-muncul text-white">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-3 rounded-xl focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-white" aria-label="PilahKu, kembali ke beranda">
                <span class="grid size-11 place-items-center rounded-2xl bg-gradient-to-br from-[#22C55E] to-[#15803D] shadow-lg shadow-black/20 ring-1 ring-white/30">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
                </span>
                <span class="leading-tight">
                    <span class="block text-xl font-bold tracking-tight">PilahKu</span>
                    <span class="block text-[13px] text-white/80">Kampus Berkelanjutan</span>
                </span>
            </a>

            <h2 class="mt-8 max-w-lg text-3xl font-bold leading-tight tracking-tight text-balance sm:text-4xl lg:mt-12 lg:text-5xl">
                Pilah sampahmu, kumpulkan poinnya.
            </h2>
            <p class="mt-4 hidden max-w-md text-base leading-7 text-white/85 sm:block">
                Pindai QR di tong sampah Telkom University, foto sampahmu, dan poin masuk setelah divalidasi.
            </p>

            <ul class="mt-8 hidden flex-wrap gap-2.5 lg:flex">
                @foreach (['Pindai QR tong', 'Deteksi otomatis', 'Tukar poin'] as $fitur)
                    <li class="pk-kaca-gelap inline-flex items-center gap-2 rounded-full px-3.5 py-2 text-sm font-medium">
                        <svg class="size-4 text-[#86EFAC]" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/></svg>
                        {{ $fitur }}
                    </li>
                @endforeach
            </ul>

            <p class="pk-kaca-gelap mt-10 hidden w-fit items-center gap-2 rounded-full px-3.5 py-1.5 text-[13px] text-white/90 lg:inline-flex">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 4.99-5.54 10.19-7.4 11.79a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/></svg>
                Telkom University, Bandung
            </p>
        </section>

        {{-- Kartu form kaca --}}
        <section class="pk-kaca pk-muncul pk-muncul-2 rounded-[28px] p-6 sm:p-9" aria-labelledby="judul-masuk">
            <h1 id="judul-masuk" class="text-2xl font-bold tracking-tight text-[#0F2A1C]">Masuk ke akunmu</h1>
            <p class="mt-1.5 text-sm text-[#3f5248]">Gunakan email kampus Telkom University untuk melanjutkan.</p>

            @if (session('status'))
                <p role="status" data-notifikasi class="mt-6 rounded-xl border border-[#F5D58A] bg-[#FFF7E0]/90 px-3.5 py-2.5 text-sm font-medium text-[#7A4D00]">{{ session('status') }}</p>
            @endif

            <form id="form-login" method="post" action="{{ route('login.masuk') }}" novalidate class="mt-7 space-y-5">
                @csrf
                <div class="space-y-1.5">
                    <label for="email" class="block text-sm font-semibold text-[#0F2A1C]">Email Kampus</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" autofocus required
                           placeholder="nama@student.telkomuniversity.ac.id"
                           class="pk-kaca-input h-12 w-full rounded-xl px-4 text-[15px] text-[#0F2A1C]"
                           @error('email') aria-invalid="true" aria-describedby="galat-email" @enderror>
                    @error('email')
                        <p id="galat-email" role="alert" class="text-sm font-medium text-[#b91c1c]">{{ $message }}</p>
                    @enderror
                </div>

                <div class="space-y-1.5">
                    <div class="flex items-center justify-between gap-3">
                        <label for="kata_sandi" class="block text-sm font-semibold text-[#0F2A1C]">Kata Sandi</label>
                        <button type="button" id="tombol-lupa" aria-expanded="false" aria-controls="info-lupa"
                                class="-my-2 rounded-md px-1 py-2 text-[13px] font-semibold text-[#15803D] hover:underline focus-visible:outline-2 focus-visible:outline-[#15803D]">Lupa kata sandi?</button>
                    </div>
                    <div class="relative">
                        <input id="kata_sandi" name="kata_sandi" type="password" autocomplete="current-password" required
                               placeholder="Kata sandi akunmu"
                               class="pk-kaca-input h-12 w-full rounded-xl pl-4 pr-12 text-[15px] text-[#0F2A1C]"
                               @error('kata_sandi') aria-invalid="true" aria-describedby="galat-sandi" @enderror>
                        <button type="button" id="tombol-intip" aria-pressed="false" aria-label="Tampilkan kata sandi"
                                class="absolute inset-y-0 right-0 grid w-12 place-items-center rounded-r-xl text-[#3f5248] hover:text-[#0F2A1C] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#15803D]">
                            <svg data-ikon="buka" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg data-ikon="tutup" class="hidden size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10.73 5.08A10.43 10.43 0 0 1 12 5c4.97 0 8.4 3.6 9.94 6.65a1 1 0 0 1 0 .7 13.16 13.16 0 0 1-1.67 2.68"/><path d="M14.08 14.16a3 3 0 0 1-4.24-4.24"/><path d="M17.48 17.5A10.75 10.75 0 0 1 2.06 12.35a1 1 0 0 1 0-.7 13.16 13.16 0 0 1 4.46-5.14"/><path d="m2 2 20 20"/></svg>
                        </button>
                    </div>
                    @error('kata_sandi')
                        <p id="galat-sandi" role="alert" class="text-sm font-medium text-[#b91c1c]">{{ $message }}</p>
                    @enderror
                    <p id="info-lupa" hidden class="rounded-xl bg-[#ECFDF3]/90 px-3.5 py-2.5 text-sm text-[#14532D]">
                        Hubungi Admin PilahKu di kampus untuk mengatur ulang kata sandimu.
                    </p>
                </div>

                <button type="submit" id="tombol-masuk"
                        class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-[#15803D] text-[15px] font-semibold text-white shadow-lg shadow-[#15803D]/30 transition hover:bg-[#166534] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#15803D] active:scale-[.99] disabled:cursor-wait disabled:opacity-80">
                    <svg data-memuat class="hidden size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                    <span data-label>Masuk</span>
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-[#3f5248]">
                Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-[#15803D] hover:underline">Daftar</a>
            </p>
            <p class="mt-3 text-center">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 rounded-md px-2 py-1.5 text-[13px] font-medium text-[#3f5248] hover:text-[#0F2A1C]">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
                    Kembali ke beranda
                </a>
            </p>
        </section>
    </div>
@endsection

@push('skrip')
    <script>
        (() => {
            const sandi = document.getElementById('kata_sandi');
            const intip = document.getElementById('tombol-intip');
            intip.addEventListener('click', () => {
                const tampil = sandi.type === 'password';
                sandi.type = tampil ? 'text' : 'password';
                intip.setAttribute('aria-pressed', String(tampil));
                intip.setAttribute('aria-label', tampil ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
                intip.querySelector('[data-ikon="buka"]').classList.toggle('hidden', tampil);
                intip.querySelector('[data-ikon="tutup"]').classList.toggle('hidden', !tampil);
            });

            const lupa = document.getElementById('tombol-lupa');
            const info = document.getElementById('info-lupa');
            lupa.addEventListener('click', () => {
                info.hidden = !info.hidden;
                lupa.setAttribute('aria-expanded', String(!info.hidden));
            });

            const form = document.getElementById('form-login');
            const tombol = document.getElementById('tombol-masuk');
            form.addEventListener('submit', () => {
                tombol.disabled = true;
                tombol.querySelector('[data-memuat]').classList.remove('hidden');
                tombol.querySelector('[data-label]').textContent = 'Memproses…';
            });
        })();
    </script>
@endpush
