<x-layouts.admin title="Dashboard Admin" activeMenu="dashboard">
    <div class="space-y-8">
        
        <!-- Welcome Banner Section (Forest Green Theme) -->
        <div class="relative overflow-hidden rounded-3xl bg-linear-to-br from-[#0F1D0F] via-[#162719] to-[#344B39] text-white p-6 sm:p-8 shadow-md">
            <div class="relative z-10 max-w-3xl space-y-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-white/10 text-mint text-xs font-semibold backdrop-blur-xs border border-white/15">
                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                    <span>{{ $periodeAktif['label_lengkap'] ?? ($globalPeriodeAktif['label_lengkap'] ?? 'Tahun Ajaran 2026/2027 Semester 1 (Ganjil)') }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight font-sans">
                    Selamat Datang di SIAKAD Admin, {{ auth()->user()->username ?? 'Administrator' }}!
                </h1>
                <p class="text-sm sm:text-base text-white/80 leading-relaxed">
                    Pusat kendali operasional sekolah, direktori guru & siswa, konten informasi publik, dan administrasi akademik SMP Muhammadiyah 7 Medan.
                </p>
                <div class="pt-2 flex flex-wrap items-center gap-3">
                    <a href="{{ route('admin.master.siswa.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-darkgreen text-xs sm:text-sm font-bold shadow-xs hover:bg-mint transition-colors">
                        <x-icon name="user-group" class="w-4 h-4 text-forest" />
                        <span>Data Siswa & Impor</span>
                    </a>
                    <a href="{{ url('/admin#berita') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white/15 text-white text-xs sm:text-sm font-medium hover:bg-white/25 transition-colors border border-white/20">
                        <x-icon name="newspaper" class="w-4 h-4 text-mint" />
                        <span>Kelola Berita & Informasi</span>
                    </a>
                </div>
            </div>

            <!-- Background Decorative Overlay -->
            <div class="absolute -right-10 -bottom-10 w-80 h-80 rounded-full bg-mint/10 blur-3xl pointer-events-none"></div>
            <div class="absolute right-12 top-1/2 -translate-y-1/2 hidden lg:block opacity-15 pointer-events-none">
                <img src="{{ asset('images/school/logo.png') }}" alt="" class="w-48 h-48 object-contain">
            </div>
        </div>

        <!-- 5 Key Summary Cards (DESIGN.md 10.1: Guru, Siswa, Kelas, Mata Pelajaran, Tahun Ajaran) -->
        <div>
            <div class="flex items-center justify-between mb-4">
                <h2 class="text-base font-bold text-darkgreen">Statistik Utama Sekolah</h2>
                <span class="text-xs text-muted-text">Data riil basis data terhubung</span>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                
                <!-- Guru Card -->
                <div class="p-5 rounded-2xl bg-white border border-border-soft shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-muted-text uppercase tracking-wider">Guru & Tendik</span>
                    </div>
                    <div class="mt-3">
                        <span class="text-2xl sm:text-3xl font-extrabold text-darkgreen">{{ $stats['total_guru'] ?? 0 }}</span>
                        <span class="text-xs text-muted-text ml-1">Pendidik</span>
                    </div>
                    <div class="mt-2 text-xs text-emerald-600 font-medium flex items-center gap-1">
                        <x-icon name="check-circle" class="w-3.5 h-3.5" />
                        <span>100% Aktif Mengajar</span>
                    </div>
                </div>

                <!-- Siswa Card -->
                <div class="p-5 rounded-2xl bg-white border border-border-soft shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-muted-text uppercase tracking-wider">Total Siswa</span>
                    </div>
                    <div class="mt-3">
                        <span class="text-2xl sm:text-3xl font-extrabold text-darkgreen">{{ number_format($stats['total_siswa'] ?? 0, 0, ',', '.') }}</span>
                        <span class="text-xs text-muted-text ml-1">Siswa Terdaftar</span>
                    </div>
                    <div class="mt-2 text-xs text-muted-text flex items-center gap-1">
                        <span>VII, VIII, IX Lengkap</span>
                    </div>
                </div>

                <!-- Kelas Card -->
                <div class="p-5 rounded-2xl bg-white border border-border-soft shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-muted-text uppercase tracking-wider">Rombel Kelas</span>
                    </div>
                    <div class="mt-3">
                        <span class="text-2xl sm:text-3xl font-extrabold text-darkgreen">{{ $stats['total_kelas'] ?? 0 }}</span>
                        <span class="text-xs text-muted-text ml-1">Rombel</span>
                    </div>
                    <div class="mt-2 text-xs text-purple-700 font-medium">
                        <span>Wali Kelas Ditetapkan</span>
                    </div>
                </div>

                <!-- Mata Pelajaran Card -->
                <div class="p-5 rounded-2xl bg-white border border-border-soft shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-muted-text uppercase tracking-wider">Mata Pelajaran</span>
                    </div>
                    <div class="mt-3">
                        <span class="text-2xl sm:text-3xl font-extrabold text-darkgreen">{{ $stats['total_mapel'] ?? 0 }}</span>
                        <span class="text-xs text-muted-text ml-1">Mata Pelajaran</span>
                    </div>
                    <div class="mt-2 text-xs text-amber-700 font-medium">
                        <span>Kurikulum Merdeka</span>
                    </div>
                </div>

                <!-- Tahun Ajaran Card -->
                <div class="p-5 rounded-2xl bg-white border border-border-soft shadow-xs hover:shadow-md transition-shadow">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-muted-text uppercase tracking-wider">Tahun Ajaran</span>
                    </div>
                    <div class="mt-3">
                        <span class="text-xl sm:text-2xl font-extrabold text-darkgreen">{{ $periodeAktif['tahun_ajaran'] ?? ($globalPeriodeAktif['tahun_ajaran'] ?? '2026/2027') }}</span>
                    </div>
                    <div class="mt-2 text-xs text-teal-700 font-medium">
                        <span>Semester 1 (Ganjil)</span>
                    </div>
                </div>

            </div>
        </div>

        <!-- Quick Action & Activity Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Quick Management Shortcuts (2 Columns on large screens) -->
            <div class="lg:col-span-2 space-y-6">
                
                <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-darkgreen">Pintasan Pengelolaan Cepat</h3>
                            <p class="text-xs text-muted-text">Akses fitur administratif yang sering digunakan</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                        <a href="{{ route('admin.master.siswa.index') }}#alur-impor-siswa" class="p-4 rounded-2xl border border-border-soft hover:border-forest/40 hover:bg-soft/70 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-xl bg-forest text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                                <x-icon name="user-plus" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-darkgreen group-hover:text-forest transition-colors">Impor Siswa Excel</h4>
                                <p class="text-xs text-muted-text mt-0.5">Unggah data rombel siswa dari format XLS/XLSX.</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.cms.berita.create') }}" class="p-4 rounded-2xl border border-border-soft hover:border-forest/40 hover:bg-soft/70 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-xl bg-forest text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                                <x-icon name="newspaper" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-darkgreen group-hover:text-forest transition-colors">Tulis Berita Baru</h4>
                                <p class="text-xs text-muted-text mt-0.5">Publikasikan informasi kegiatan ke website resmi.</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.master.penugasan.index') }}" class="p-4 rounded-2xl border border-border-soft hover:border-forest/40 hover:bg-soft/70 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-xl bg-forest text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                                <x-icon name="clipboard-check" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-darkgreen group-hover:text-forest transition-colors">Atur Penugasan Guru</h4>
                                <p class="text-xs text-muted-text mt-0.5">Tetapkan mata pelajaran dan kelas yang diampu guru.</p>
                            </div>
                        </a>

                        <a href="{{ route('admin.sistem.reset-password') }}" class="p-4 rounded-2xl border border-border-soft hover:border-forest/40 hover:bg-soft/70 transition-all flex items-start gap-3.5 group">
                            <div class="w-10 h-10 rounded-xl bg-forest text-white flex items-center justify-center shrink-0 group-hover:scale-105 transition-transform shadow-xs">
                                <x-icon name="key" class="w-5 h-5" />
                            </div>
                            <div class="min-w-0">
                                <h4 class="text-sm font-bold text-darkgreen group-hover:text-forest transition-colors">Reset Sandi Pengguna</h4>
                                <p class="text-xs text-muted-text mt-0.5">Reset kata sandi akun guru, wali kelas, atau siswa.</p>
                            </div>
                        </a>
                    </div>
                </div>

                <!-- Recent Content Activity / Monitoring (DSH-4, CMS-LOG-001) -->
                <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-darkgreen">Log Aktivitas Konten</h3>
                        </div>
                    </div>

                    <div class="divide-y divide-border-soft text-xs">
                        @forelse($aktivitasTerkini ?? [] as $log)
                            @php
                                $dotColor = match($log->aksi) {
                                    'tambah', 'terbit' => 'bg-emerald-500',
                                    'ubah' => 'bg-blue-500',
                                    'hapus' => 'bg-rose-500',
                                    default => 'bg-amber-500',
                                };
                            @endphp
                            <div class="py-3 flex items-start justify-between gap-4">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-2 h-2 rounded-full {{ $dotColor }} shrink-0 mt-1.5"></span>
                                    <div class="min-w-0">
                                        <p class="font-semibold text-darkgreen truncate">
                                            {{ $log->ringkasan ?: ucfirst($log->aksi) . ' ' . $log->entity_type }}
                                        </p>
                                        <p class="text-[11px] text-muted-text">
                                            Oleh: <span class="font-medium text-darkgreen">{{ $log->user->nama ?? ($log->user->username ?? 'Sistem') }}</span>
                                            &bull; {{ ucfirst(str_replace('_', ' ', $log->entity_type)) }}
                                            &bull; {{ ucfirst($log->aksi) }}
                                        </p>
                                    </div>
                                </div>
                                @if($log->created_at)
                                    <time datetime="{{ $log->created_at->toIso8601String() }}" class="text-[11px] text-muted-text shrink-0 font-medium">
                                        {{ $log->created_at->copy()->setTimezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB
                                    </time>
                                @endif
                            </div>
                        @empty
                            <div class="py-4 text-center text-xs text-muted-text italic">
                                Belum ada aktivitas konten tercatat di sistem.
                            </div>
                        @endforelse
                    </div>
                </div>

            </div>

            <!-- System Info & Admin Help Card -->
            <div class="space-y-6">

                <a href="{{ route('admin.akademik.absensi', ['tasm' => $semesterAbsensi, 'tanggal_mulai' => $tanggalAbsensi, 'tanggal_akhir' => $tanggalAbsensi]) }}"
                    class="block p-6 rounded-3xl bg-white border border-border-soft shadow-xs space-y-3 hover:border-forest/40 hover:shadow-md focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-forest transition-shadow">
                    <h3 class="text-base font-bold text-darkgreen">Absensi Hari Ini</h3>
                    @if($rombelTerabsen === null)
                        <p class="text-sm text-muted-text">Ringkasan absensi belum tersedia.</p>
                    @elseif($rombelTerabsen === 0)
                        <p class="text-sm text-muted-text">Belum ada absensi tercatat hari ini.</p>
                    @else
                        <p class="text-sm text-muted-text"><strong class="text-2xl font-extrabold text-darkgreen">{{ $rombelTerabsen }}</strong> rombel sudah mencatat absensi</p>
                    @endif
                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-forest">
                        Buka Pemantauan Absensi
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </span>
                </a>

                <!-- School Info Card -->
                <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs space-y-4">
                    <h3 class="text-base font-bold text-darkgreen">Informasi Satuan Pendidikan</h3>
                    
                    <div class="space-y-3 text-xs">
                        <div class="p-3 rounded-xl bg-soft">
                            <span class="text-muted-text block text-[11px]">NPSN Sekolah</span>
                            <span class="font-bold text-darkgreen text-sm">{{ config('sekolah.npsn', '10210871') }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-soft">
                            <span class="text-muted-text block text-[11px]">Nama Satuan</span>
                            <span class="font-bold text-darkgreen text-sm">{{ config('sekolah.nama', 'SMP Muhammadiyah 7 Medan') }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-soft">
                            <span class="text-muted-text block text-[11px]">Akreditasi</span>
                            <span class="font-bold text-emerald-700 text-sm">Akreditasi A (Unggul)</span>
                        </div>
                        <div class="p-3 rounded-xl bg-soft">
                            <span class="text-muted-text block text-[11px]">Alamat</span>
                            <span class="font-medium text-darkgreen text-xs">{{ config('sekolah.kontak.alamat', 'Jl. Pelita II No. 17, Sidorame Barat II, Kec. Medan Perjuangan, Kota Medan') }}</span>
                        </div>
                    </div>
                </div>

                <!-- Support & Help -->
                <div class="p-6 rounded-3xl bg-linear-to-br from-[#F5F8F5] to-emerald-50 border border-emerald-200/60 shadow-xs space-y-3">
                    <div class="flex items-center gap-2 text-forest font-bold text-sm">
                        <x-icon name="help" class="w-5 h-5 text-forest" />
                        <span>Panduan Administrator</span>
                    </div>
                    <p class="text-xs text-darkgreen/80 leading-relaxed">
                        Perlu bantuan dalam sinkronisasi data master atau reset akun pengguna? Silakan lihat dokumentasi sistem atau hubungi tim teknis.
                    </p>
                    <a href="mailto:{{ config('sekolah.kontak.email', 'smpmuhammadiyah7medan@gmail.com') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-forest hover:text-darkgreen hover:underline">
                        <span>Hubungi Bantuan Teknis</span>
                        <x-icon name="arrow-right" class="w-3.5 h-3.5" />
                    </a>
                </div>

            </div>

        </div>

    </div>
</x-layouts.admin>
