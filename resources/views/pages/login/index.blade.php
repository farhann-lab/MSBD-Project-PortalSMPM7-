<x-layouts.public title="Login SIAKAD" description="Pintu masuk Sistem Informasi Akademik Terpadu (SIAKAD) SMP Muhammadiyah 7 Medan untuk Guru, Siswa, dan Staf.">

    {{-- Latar Belakang Lembut Sesuai DESIGN.md & Gambar Desain --}}
    <div class="relative flex-1 flex flex-col justify-between py-4 sm:py-6 px-4 sm:px-6 min-h-[calc(100vh-5rem)] overflow-hidden">

        {{-- Subtle radial gradient glows (Hijau Mint/Sage lembut) --}}
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-gradient-to-tr from-mint/20 via-sage/10 to-transparent rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>

        {{-- ── 1. Tombol Kembali (di desktop sejajar dengan card login) ── --}}
        <div class="relative w-full max-w-7xl mx-auto pb-4 lg:pb-0 lg:absolute lg:top-6 lg:left-1/2 lg:-translate-x-1/2 lg:z-10">
            <a href="{{ url('/') }}"
               class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-darkgreen hover:text-forest transition-colors rounded-xl px-3 py-2 bg-white/70 hover:bg-white border border-border-soft/80 shadow-2xs focus-visible:outline-2 focus-visible:outline-forest">
                <x-icon name="arrow-left" class="w-4 h-4 text-forest stroke-[2.5]" />
                <span>Website Sekolah</span>
            </a>
        </div>

        {{-- ── 2. Card Login Utama (Ringkas, Muat Satu Layar Desktop) ── --}}
        <div class="relative w-full max-w-md mx-auto lg:mt-0 py-2">
            <div class="bg-white rounded-3xl border border-border-soft/90 shadow-xl shadow-darkgreen/5 p-6 sm:p-8 transition-all">

                {{-- Logo SIAKAD --}}
                <div class="flex justify-center mb-4">
                    <img
                        src="{{ asset('images/school/logo.png') }}"
                        alt="Logo SMP Muhammadiyah 7 Medan"
                        class="w-16 h-16 sm:w-20 sm:h-20 object-contain select-none"
                        width="80"
                        height="80"
                    />
                </div>

                {{-- Heading & Identitas --}}
                <div class="text-center space-y-1.5 mb-6">
                    <h1 class="text-xl sm:text-2xl font-black text-darkgreen tracking-tight leading-tight">
                        SIAKAD SMP Muhammadiyah 7
                    </h1>
                    <p class="text-xs sm:text-sm font-bold text-forest tracking-normal">
                        Sistem Informasi Akademik Terpadu
                    </p>

                    {{-- Tahun Ajaran Pill Badge --}}
                    <div class="pt-1.5">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold bg-soft border border-border-soft text-darkgreen">
                            <x-icon name="calendar" class="w-3.5 h-3.5 text-forest stroke-[2]" />
                            <span>Tahun Ajaran {{ config('sekolah.tahun_ajaran_aktif', '2026/2027 Ganjil') }}</span>
                        </span>
                    </div>
                </div>

                {{-- Notifikasi Status / Pesan Sukses --}}
                @if (session('status'))
                    <div class="mb-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                        <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                {{-- Notifikasi Error Global --}}
                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Form Login Utama (Universal untuk Seluruh Role) --}}
                <form action="{{ route('login.post') }}" method="POST" class="space-y-4">
                    @csrf

                    {{-- Username / ID Input --}}
                    <div>
                        <label for="username" class="block text-sm font-bold text-darkgreen mb-1.5 tracking-tight">
                            Username / Nomor Induk (NIS/NIP)
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-muted-text">
                                <x-icon name="user" class="w-4 h-4 text-forest" />
                            </span>
                            <input
                                type="text"
                                id="username"
                                name="username"
                                required
                                autofocus
                                autocomplete="username"
                                value="{{ old('username') }}"
                                placeholder="Masukkan Username, NIP, atau NIS"
                                class="w-full pl-10 pr-4 py-2.5 rounded-xl border {{ $errors->has('username') ? 'border-rose-400 bg-rose-50/20' : 'border-border-soft bg-white' }} text-sm font-semibold text-darkgreen placeholder:text-muted-text/60 placeholder:font-normal focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest transition-all"
                            />
                        </div>
                        <p id="username-helper" class="mt-1 text-xs font-semibold text-muted-text">
                            Gunakan kredensial akun SIAKAD resmi yang telah terdaftar
                        </p>
                    </div>

                    {{-- Password Input with Visibility Toggle --}}
                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label for="password" class="block text-sm font-bold text-darkgreen tracking-tight">
                                Password
                            </label>
                            <a href="mailto:{{ config('sekolah.kontak.email') }}" class="text-xs font-bold text-forest hover:underline">
                                Lupa password? Hubungi Admin
                            </a>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-muted-text">
                                <x-icon name="lock" class="w-4 h-4 text-forest" />
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password Anda"
                                class="w-full pl-10 pr-11 py-2.5 rounded-xl border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/20' : 'border-border-soft bg-white' }} text-sm font-semibold text-darkgreen placeholder:text-muted-text/60 placeholder:font-normal focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest transition-all"
                            />
                            {{-- Toggle View Password --}}
                            <button
                                type="button"
                                id="toggle-password-btn"
                                aria-label="Lihat password"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-muted-text hover:text-forest transition-colors cursor-pointer">
                                <x-icon id="icon-eye-open" name="eye" class="w-4 h-4" />
                                <x-icon id="icon-eye-closed" name="eye-off" class="w-4 h-4 hidden" />
                            </button>
                        </div>
                    </div>

                    {{-- Tombol Masuk / Login CTA --}}
                    <div class="pt-2">
                        <button
                            type="submit"
                            id="submit-login-btn"
                            class="w-full py-3 px-5 rounded-xl bg-forest hover:bg-forest/90 text-white font-bold text-sm sm:text-base tracking-wide shadow-md shadow-darkgreen/15 transition-all duration-200 flex items-center justify-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest cursor-pointer">
                            <span>Masuk ke SIAKAD</span>
                            <x-icon name="arrow-right" class="w-4 h-4 stroke-[2.5]" />
                        </button>
                    </div>
                </form>

            </div>
        </div>

        {{-- ── 3. Footer Bar Bawah ── --}}
        <div class="relative w-full max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between pt-4 border-t border-border-soft/60 text-muted-text gap-2">
            <div class="flex items-center gap-2 text-xs font-semibold text-darkgreen">
                <x-icon name="shield" class="w-4 h-4 text-forest shrink-0 stroke-[2]" />
                <span>&copy; {{ date('Y') }} SMP Muhammadiyah 7 Medan. Hak Cipta Dilindungi.</span>
            </div>

            <div class="flex items-center gap-4 text-xs font-bold text-muted-text">
                <span class="text-forest">Enkripsi 256-bit SSL</span>
                <span class="text-border-soft">&bull;</span>
                <a href="{{ url('/profil') }}" class="hover:text-forest transition-colors">Kebijakan Privasi</a>
                <span class="text-border-soft">&bull;</span>
                <a href="{{ url('/profil') }}" class="hover:text-forest transition-colors">Syarat &amp; Ketentuan</a>
            </div>
        </div>

    </div>

    {{-- Password Visibility Toggle Script --}}
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const togglePasswordBtn = document.getElementById('toggle-password-btn');
            const passwordInput = document.getElementById('password');
            const iconEyeOpen = document.getElementById('icon-eye-open');
            const iconEyeClosed = document.getElementById('icon-eye-closed');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', () => {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    iconEyeOpen.classList.toggle('hidden', isPassword);
                    iconEyeClosed.classList.toggle('hidden', !isPassword);
                });
            }
        });
    </script>
    @endpush

</x-layouts.public>