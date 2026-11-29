<x-layouts.public title="Login SIAKAD" description="Pintu masuk Sistem Informasi Akademik Terpadu (SIAKAD) SMP Muhammadiyah 7 Medan untuk Guru, Siswa, dan Staf.">

    {{-- Latar Belakang Lembut Sesuai DESIGN.md & Gambar Desain --}}
    <div class="relative flex-1 flex flex-col justify-between py-6 sm:py-10 px-4 sm:px-6 min-h-[calc(100vh-5rem)] overflow-hidden">

        {{-- Subtle radial gradient glows (Hijau Mint/Sage lembut) --}}
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-gradient-to-tr from-mint/20 via-sage/10 to-transparent rounded-full blur-3xl pointer-events-none" aria-hidden="true"></div>

        {{-- ── 1. Top Utility Bar ── --}}
        <div class="relative w-full max-w-7xl mx-auto flex items-center justify-between pb-6 sm:pb-8">
            <a href="{{ url('/') }}"
               class="inline-flex items-center gap-2 text-xs sm:text-sm font-bold text-darkgreen hover:text-forest transition-colors rounded-xl px-3 py-2 bg-white/70 hover:bg-white border border-border-soft/80 shadow-2xs focus-visible:outline-2 focus-visible:outline-forest">
                <x-icon name="arrow-left" class="w-4 h-4 text-forest stroke-[2.5]" />
                <span>Website Sekolah</span>
            </a>

            <div class="flex items-center gap-4 sm:gap-6 text-xs sm:text-sm">
                {{-- Status Server Aktif & Aman --}}
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/90 border border-border-soft shadow-2xs text-darkgreen font-bold">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span class="text-xs tracking-tight">Server Aktif &amp; Aman</span>
                </div>

                {{-- Pusat Bantuan --}}
                <a href="mailto:{{ config('sekolah.kontak.email', 'smpm7medan@gmail.com') }}"
                   class="inline-flex items-center gap-1.5 text-muted-text hover:text-forest transition-colors font-bold text-xs sm:text-sm">
                    <x-icon name="help" class="w-4 h-4 text-forest stroke-[2]" />
                    <span>Pusat Bantuan</span>
                </a>
            </div>
        </div>

        {{-- ── 2. Card Login Utama (Lebih Lebar, Memenuhi Layar, Font Bold & Formal) ── --}}
        <div class="relative w-full max-w-xl sm:max-w-2xl mx-auto my-auto py-4">
            <div class="bg-white rounded-3xl border border-border-soft/90 shadow-xl shadow-darkgreen/5 p-8 sm:p-12 transition-all">

                {{-- Logo SIAKAD Menyatu Alami Tanpa Background & Shadow Tambahan --}}
                <div class="flex justify-center mb-6">
                    <img
                        src="{{ asset('images/school/logo.png') }}"
                        alt="Logo SMP Muhammadiyah 7 Medan"
                        class="w-24 h-24 sm:w-28 sm:h-28 object-contain select-none"
                        width="112"
                        height="112"
                    />
                </div>

                {{-- Heading & Identitas --}}
                <div class="text-center space-y-2 mb-8">
                    <h1 class="text-2xl sm:text-3xl font-black text-darkgreen tracking-tight leading-tight">
                        SIAKAD SMP Muhammadiyah 7
                    </h1>
                    <p class="text-sm sm:text-base font-bold text-forest tracking-normal">
                        Sistem Informasi Akademik Terpadu
                    </p>

                    {{-- Tahun Ajaran Pill Badge --}}
                    <div class="pt-2">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-xs font-bold bg-soft border border-border-soft text-darkgreen">
                            <x-icon name="calendar" class="w-4 h-4 text-forest stroke-[2]" />
                            <span>Tahun Ajaran {{ config('sekolah.tahun_ajaran_aktif', '2026/2027 Ganjil') }}</span>
                        </span>
                    </div>
                </div>

                {{-- Notifikasi Status / Pesan Sukses --}}
                @if (session('status'))
                    <div class="mb-5 p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-medium flex items-center gap-2">
                        <x-icon name="check" class="w-4 h-4 text-emerald-600 shrink-0" />
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                {{-- Notifikasi Error Global --}}
                @if ($errors->any())
                    <div class="mb-5 p-3.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-medium space-y-1">
                        @foreach ($errors->all() as $error)
                            <div class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-500 shrink-0"></span>
                                <span>{{ $error }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif

                {{-- Form Login Utama (Universal untuk Seluruh Role) --}}
                <form action="{{ route('login.post') }}" method="POST" class="space-y-5">
                    @csrf

                    {{-- Username / ID Input --}}
                    <div>
                        <label for="username" class="block text-sm font-bold text-darkgreen mb-2 tracking-tight">
                            Username / Nomor Induk (NIS/NIP)
                        </label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-muted-text">
                                <x-icon name="user" class="w-5 h-5 text-forest" />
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
                                class="w-full pl-11 pr-4 py-3 rounded-xl border {{ $errors->has('username') ? 'border-rose-400 bg-rose-50/20' : 'border-border-soft bg-white' }} text-sm sm:text-base font-semibold text-darkgreen placeholder:text-muted-text/60 placeholder:font-normal focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest transition-all"
                            />
                        </div>
                        <p id="username-helper" class="mt-1.5 text-xs font-semibold text-muted-text">
                            Gunakan kredensial akun SIAKAD resmi yang telah terdaftar
                        </p>
                    </div>

                    {{-- Password Input with Visibility Toggle --}}
                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label for="password" class="block text-sm font-bold text-darkgreen tracking-tight">
                                Password
                            </label>
                            <a href="mailto:{{ config('sekolah.kontak.email') }}" class="text-xs font-bold text-forest hover:underline">
                                Lupa password? Hubungi Admin
                            </a>
                        </div>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-muted-text">
                                <x-icon name="lock" class="w-5 h-5 text-forest" />
                            </span>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan password Anda"
                                class="w-full pl-11 pr-12 py-3 rounded-xl border {{ $errors->has('password') ? 'border-rose-400 bg-rose-50/20' : 'border-border-soft bg-white' }} text-sm sm:text-base font-semibold text-darkgreen placeholder:text-muted-text/60 placeholder:font-normal focus:bg-white focus:outline-none focus:ring-2 focus:ring-forest/20 focus:border-forest transition-all"
                            />
                            {{-- Toggle View Password --}}
                            <button
                                type="button"
                                id="toggle-password-btn"
                                aria-label="Lihat password"
                                class="absolute inset-y-0 right-0 pr-4 flex items-center text-muted-text hover:text-forest transition-colors cursor-pointer">
                                <x-icon id="icon-eye-open" name="eye" class="w-5 h-5" />
                                <x-icon id="icon-eye-closed" name="eye-off" class="w-5 h-5 hidden" />
                            </button>
                        </div>
                    </div>

                    {{-- Tombol Masuk / Login CTA --}}
                    <div class="pt-3">
                        <button
                            type="submit"
                            id="submit-login-btn"
                            class="w-full py-3.5 px-5 rounded-xl bg-forest hover:bg-forest/90 text-white font-bold text-base tracking-wide shadow-md shadow-darkgreen/15 transition-all duration-200 flex items-center justify-center gap-2.5 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest cursor-pointer">
                            <span>Masuk ke SIAKAD</span>
                            <x-icon name="arrow-right" class="w-5 h-5 stroke-[2.5]" />
                        </button>
                    </div>
                </form>

            </div>
        </div>

        {{-- ── 3. Footer Bar Bawah ── --}}
        <div class="relative w-full max-w-7xl mx-auto flex flex-col sm:flex-row items-center justify-between pt-8 border-t border-border-soft/60 text-muted-text gap-3">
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
            // Toggle password visibility
            const togglePasswordBtn = document.getElementById('toggle-password-btn');
            const passwordInput = document.getElementById('password');
            const iconEyeOpen = document.getElementById('icon-eye-open');
            const iconEyeClosed = document.getElementById('icon-eye-closed');

            if (togglePasswordBtn && passwordInput) {
                togglePasswordBtn.addEventListener('click', () => {
                    const isPassword = passwordInput.getAttribute('type') === 'password';
                    passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                    if (isPassword) {
                        iconEyeOpen.classList.add('hidden');
                        iconEyeClosed.classList.remove('hidden');
                    } else {
                        iconEyeOpen.classList.remove('hidden');
                        iconEyeClosed.classList.add('hidden');
                    }
                });
            }
        });
    </script>
    @endpush

</x-layouts.public>
