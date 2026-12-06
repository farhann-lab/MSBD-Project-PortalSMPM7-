<x-layouts.guru 
    title="Input Absensi Siswa" 
    activeMenu="absensi-siswa"
    :breadcrumbs="[
        ['label' => 'Guru', 'url' => route('dashboard.guru')],
        ['label' => 'Input Absensi Siswa', 'url' => route('guru.absensi')],
    ]"
    :isWaliKelas="$isWaliKelas"
    :kelasPerwalian="$kelasPerwalian"
>
    <div class="space-y-6" x-data="{
        modalBukaSesi: false,
        modalEditPertemuan: false,
        editPertemuanAction: '',
        editPertemuanTanggal: '',
        editPertemuanCatatan: '',
        editPertemuanLabel: '',
        openEditPertemuan(action, tanggal, catatan, label) {
            this.editPertemuanAction = action;
            this.editPertemuanTanggal = tanggal;
            this.editPertemuanCatatan = catatan;
            this.editPertemuanLabel = label;
            this.modalEditPertemuan = true;
        }
    }">

        <!-- Header Card -->
        <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold uppercase tracking-wider">
                        Presensi Pembelajaran (ABS-1 s.d. ABS-8)
                    </span>
                    <span class="text-xs text-muted-text">&bull; Semester {{ $tasmAktif }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-darkgreen tracking-tight">
                    Input &amp; Kelola Absensi Peserta Didik
                </h1>
                <p class="text-xs sm:text-sm text-muted-text mt-1">
                    Catat kehadiran siswa rombel per sesi pertemuan untuk mata pelajaran dan kelas yang Anda ampu.
                </p>
            </div>

            @if($selectedJadwal)
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($daftarPertemuan->isNotEmpty())
                        <a
                            href="{{ route('guru.absensi.export-excel', ['jadwal_id' => $selectedJadwalId]) }}"
                            class="px-4 py-2.5 rounded-xl border border-emerald-600/30 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 text-xs sm:text-sm font-bold shadow-xs flex items-center gap-2 transition-colors"
                        >
                            <x-icon name="document-arrow-down" class="w-4 h-4 text-emerald-700" />
                            <span>Export Excel</span>
                        </a>
                    @endif
                    <button 
                        type="button" 
                        @click="modalBukaSesi = true"
                        class="px-4 py-2.5 rounded-xl bg-forest hover:bg-forest/90 text-white text-xs sm:text-sm font-bold shadow-xs flex items-center gap-2 transition-colors">
                        <x-icon name="plus" class="w-4 h-4" />
                        <span>Buka Sesi Pertemuan Baru</span>
                    </button>
                </div>
            @endif
        </div>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                <p class="font-bold mb-1">Terdapat kesalahan:</p>
                <ul class="list-disc list-inside space-y-0.5 text-xs">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Filter Pilih Jadwal Mengajar (ABS-1) -->
        <div class="p-5 rounded-3xl bg-white border border-border-soft shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <form method="GET" action="{{ route('guru.absensi') }}" class="flex flex-wrap items-center gap-3 w-full md:w-auto">
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-muted-text mb-1">Pilih Jadwal Mengajar</label>
                    <select name="jadwal_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-border-soft bg-white text-xs sm:text-sm text-darkgreen font-medium focus:ring-2 focus:ring-mint focus:outline-hidden">
                        @forelse($jadwalList as $jdw)
                            @php
                                $gm = $jdw->guruMapel;
                                $jamMulai = substr($jdw->jam_mulai_blok ?? $jdw->jam_mulai, 0, 5);
                                $jamSelesai = substr($jdw->jam_selesai_blok ?? $jdw->jam_selesai, 0, 5);
                                $jpLabel = ($jdw->jumlah_jp ?? 1) > 1 ? " &bull; {$jdw->jumlah_jp} JP" : '';
                            @endphp
                            <option value="{{ $jdw->id }}" {{ $selectedJadwalId == $jdw->id ? 'selected' : '' }}>
                                Kelas {{ $gm->kelas->nama ?? '-' }} &bull; {{ $gm->mapel->nama ?? '-' }} ({{ $jdw->hari }}, {{ $jamMulai }}-{{ $jamSelesai }}{!! $jpLabel !!})
                            </option>
                        @empty
                            <option value="">Belum ada jadwal mengajar aktif</option>
                        @endforelse
                    </select>
                </div>

                @if($daftarPertemuan->isNotEmpty())
                    <div>
                        <label class="block text-[11px] font-bold uppercase tracking-wider text-muted-text mb-1">Pilih Sesi Pertemuan</label>
                        <select name="pertemuan_id" onchange="this.form.submit()" class="px-3.5 py-2 rounded-xl border border-border-soft bg-white text-xs sm:text-sm text-darkgreen font-medium focus:ring-2 focus:ring-mint focus:outline-hidden">
                            <option value="">-- Pilih Sesi Pertemuan --</option>
                            @foreach($daftarPertemuan as $pt)
                                <option value="{{ $pt->id }}" {{ $selectedPertemuan && $selectedPertemuan->id == $pt->id ? 'selected' : '' }}>
                                    Pertemuan Ke-{{ $pt->sesi_ke }} ({{ \Carbon\Carbon::parse($pt->tanggal)->format('d/m/Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
            </form>

            @if($selectedJadwal)
                <div class="text-xs text-muted-text flex items-center gap-3 self-end md:self-auto">
                    <span>Total Sesi: <strong class="text-darkgreen">{{ $daftarPertemuan->count() }}</strong></span>
                    <span>Total Siswa: <strong class="text-darkgreen">{{ $siswaRombel->count() }}</strong></span>
                </div>
            @endif
        </div>

        @if(!$selectedJadwal)
            <div class="p-8 text-center bg-white rounded-3xl border border-border-soft text-muted-text text-sm">
                Anda belum memiliki jadwal mengajar pada semester aktif. Silakan hubungi admin akademik untuk pengaturan penugasan dan jadwal pelajaran.
            </div>
        @else
            <!-- Main Content Area: Daftar Sesi & Form Pengisian Presensi -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                <!-- Left 1 Col: Daftar Riwayat Sesi Pertemuan (ABS-7) -->
                <div class="space-y-4">
                    <div class="bg-white rounded-3xl border border-border-soft p-5 shadow-xs space-y-3">
                        <div class="flex items-center justify-between pb-2 border-b border-border-soft">
                            <h3 class="text-sm font-bold text-darkgreen">Riwayat Sesi Pertemuan</h3>
                            <span class="text-xs text-muted-text font-medium">{{ $daftarPertemuan->count() }} Pertemuan</span>
                        </div>

                        <div class="space-y-2 max-h-[500px] overflow-y-auto pr-1">
                            @forelse($daftarPertemuan as $pt)
                                @php
                                    $isCurrent = $selectedPertemuan && $selectedPertemuan->id == $pt->id;
                                    $countAbsensi = $pt->absensiSiswa->count();
                                @endphp
                                <div class="p-3.5 rounded-2xl border transition-all {{ $isCurrent ? 'border-forest bg-forest/5 shadow-xs' : 'border-border-soft hover:bg-soft/50' }}">
                                    <a href="{{ route('guru.absensi', ['jadwal_id' => $selectedJadwal->id, 'pertemuan_id' => $pt->id]) }}" class="block">
                                        <div class="flex items-center justify-between">
                                            <span class="text-xs font-bold text-darkgreen">Pertemuan Ke-{{ $pt->sesi_ke }}</span>
                                            <span class="text-[11px] font-mono text-muted-text">{{ \Carbon\Carbon::parse($pt->tanggal)->format('d M Y') }}</span>
                                        </div>
                                        <div class="flex items-center justify-between mt-2 text-[11px]">
                                            <span class="text-muted-text truncate max-w-[150px]">{{ $pt->catatan ?: 'Pertemuan rutin' }}</span>
                                            @if($countAbsensi > 0)
                                                <span class="px-2 py-0.5 rounded-full font-semibold bg-emerald-100 text-emerald-800">
                                                    Terisi ({{ $countAbsensi }})
                                                </span>
                                            @else
                                                <span class="px-2 py-0.5 rounded-full font-semibold bg-rose-100 text-rose-700">
                                                    Belum Diabsen
                                                </span>
                                            @endif
                                        </div>
                                    </a>
                                    <div class="flex items-center justify-end gap-1.5 mt-2.5 pt-2 border-t border-border-soft/60">
                                        <button
                                            type="button"
                                            @click="openEditPertemuan(
                                                '{{ route('guru.absensi.pertemuan.update', $pt->id) }}',
                                                '{{ \Carbon\Carbon::parse($pt->tanggal)->format('Y-m-d') }}',
                                                @js($pt->catatan ?? ''),
                                                'Pertemuan Ke-{{ $pt->sesi_ke }}'
                                            )"
                                            class="px-2.5 py-1 rounded-lg border border-border-soft bg-white hover:bg-soft text-[11px] font-semibold text-darkgreen transition-colors cursor-pointer"
                                        >
                                            Edit
                                        </button>
                                        @if($countAbsensi === 0)
                                            <form method="POST" action="{{ route('guru.absensi.pertemuan.destroy', $pt->id) }}" onsubmit="return confirm('Hapus Pertemuan Ke-{{ $pt->sesi_ke }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-[11px] font-semibold text-rose-700 transition-colors cursor-pointer">
                                                    Hapus
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" disabled title="Pertemuan yang sudah memiliki data absensi tidak dapat dihapus" class="px-2.5 py-1 rounded-lg border border-border-soft bg-soft/60 text-[11px] font-semibold text-muted-text/60 cursor-not-allowed">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-muted-text italic">
                                    Belum ada sesi pertemuan yang dibuka. Klik tombol "Buka Sesi Pertemuan Baru" di atas.
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>

                <!-- Right 2 Cols: Form Input / Update Presensi Rombel (ABS-4 s.d. ABS-6) -->
                <div class="lg:col-span-2 space-y-6">
                    @if(!$selectedPertemuan)
                        <div class="p-8 text-center bg-white rounded-3xl border border-border-soft space-y-3">
                            <x-icon name="clipboard-document-check" class="w-12 h-12 text-forest/40 mx-auto" />
                            <h3 class="text-base font-bold text-darkgreen">Pilih Sesi Pertemuan</h3>
                            <p class="text-xs text-muted-text max-w-md mx-auto">
                                Silakan pilih salah satu sesi pertemuan dari daftar di sebelah kiri untuk mengisi atau memperbarui data presensi siswa, atau buka sesi pertemuan baru.
                            </p>
                        </div>
                    @else
                        <div class="bg-white rounded-3xl border border-border-soft shadow-xs overflow-hidden">
                            <div class="bg-soft/75 px-6 py-4 border-b border-border-soft flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <h3 class="font-bold text-darkgreen text-sm sm:text-base">
                                        Form Presensi: Pertemuan Ke-{{ $selectedPertemuan->sesi_ke }}
                                    </h3>
                                    <p class="text-xs text-muted-text">
                                        Tanggal: {{ \Carbon\Carbon::parse($selectedPertemuan->tanggal)->translatedFormat('l, d F Y') }} &bull; Rombel Kelas {{ $selectedJadwal->guruMapel->kelas->nama ?? '-' }}
                                    </p>
                                </div>

                                <div class="flex items-center gap-2">
                                    <button 
                                        type="button" 
                                        onclick="setAllRadio('H')" 
                                        class="px-3 py-1.5 rounded-xl bg-emerald-100 hover:bg-emerald-200 text-emerald-900 text-xs font-bold transition-colors">
                                        Set Semua Hadir (H)
                                    </button>
                                </div>
                            </div>

                            <form method="POST" action="{{ route('guru.absensi.simpan', $selectedPertemuan->id) }}">
                                @csrf
                                <div class="overflow-x-auto">
                                    <table class="w-full text-left text-xs divide-y divide-border-soft">
                                        <thead class="bg-white text-muted-text font-semibold uppercase text-[11px] tracking-wider">
                                            <tr>
                                                <th class="py-3 px-4 w-12">No</th>
                                                <th class="py-3 px-4">Nama Peserta Didik</th>
                                                <th class="py-3 px-4 w-56 text-center">Status Kehadiran</th>
                                                <th class="py-3 px-4 w-48">Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-border-soft">
                                            @forelse($siswaRombel as $idx => $s)
                                                @php
                                                    $existing = $absensiMap[$s->id] ?? null;
                                                    $statusCurrent = old("absensi.{$s->id}.status", $existing?->status);
                                                    $ketCurrent = old("absensi.{$s->id}.keterangan", $existing?->keterangan ?? '');
                                                @endphp
                                                <tr class="hover:bg-soft/30 transition-colors">
                                                    <td class="py-3 px-4 font-bold text-forest">
                                                        {{ $idx + 1 }}
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <div class="font-bold text-darkgreen">{{ $s->nama }}</div>
                                                        <div class="text-[11px] text-muted-text">NIS: {{ $s->nis }} &bull; {{ $s->jk === 'L' ? 'Laki-Laki' : 'Perempuan' }}</div>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <div class="flex items-center justify-center gap-1.5">
                                                            <label class="cursor-pointer">
                                                                <input type="radio" name="absensi[{{ $s->id }}][status]" value="H" {{ $statusCurrent === 'H' ? 'checked' : '' }} required class="sr-only peer status-radio-H">
                                                                <span class="px-2.5 py-1 rounded-lg border border-border-soft text-xs font-bold text-muted-text peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600 transition-all inline-block">
                                                                    H
                                                                </span>
                                                            </label>

                                                            <label class="cursor-pointer">
                                                                <input type="radio" name="absensi[{{ $s->id }}][status]" value="S" {{ $statusCurrent === 'S' ? 'checked' : '' }} class="sr-only peer status-radio-S">
                                                                <span class="px-2.5 py-1 rounded-lg border border-border-soft text-xs font-bold text-muted-text peer-checked:bg-blue-600 peer-checked:text-white peer-checked:border-blue-600 transition-all inline-block">
                                                                    S
                                                                </span>
                                                            </label>

                                                            <label class="cursor-pointer">
                                                                <input type="radio" name="absensi[{{ $s->id }}][status]" value="I" {{ $statusCurrent === 'I' ? 'checked' : '' }} class="sr-only peer status-radio-I">
                                                                <span class="px-2.5 py-1 rounded-lg border border-border-soft text-xs font-bold text-muted-text peer-checked:bg-amber-600 peer-checked:text-white peer-checked:border-amber-600 transition-all inline-block">
                                                                    I
                                                                </span>
                                                            </label>

                                                            <label class="cursor-pointer">
                                                                <input type="radio" name="absensi[{{ $s->id }}][status]" value="A" {{ $statusCurrent === 'A' ? 'checked' : '' }} class="sr-only peer status-radio-A">
                                                                <span class="px-2.5 py-1 rounded-lg border border-border-soft text-xs font-bold text-muted-text peer-checked:bg-rose-600 peer-checked:text-white peer-checked:border-rose-600 transition-all inline-block">
                                                                    A
                                                                </span>
                                                            </label>
                                                        </div>
                                                    </td>
                                                    <td class="py-3 px-4">
                                                        <input type="text" name="absensi[{{ $s->id }}][keterangan]" value="{{ $ketCurrent }}" placeholder="Catatan (opsional)" class="w-full px-2.5 py-1 rounded-lg border border-border-soft text-xs focus:ring-1 focus:ring-mint focus:outline-hidden">
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="4" class="py-6 text-center text-xs text-muted-text italic">
                                                        Belum ada siswa yang ditempatkan di rombel kelas ini.
                                                    </td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                @if($siswaRombel->isNotEmpty())
                                    <div class="p-4 border-t border-border-soft bg-soft/30 flex items-center justify-between">
                                        <span class="text-xs text-muted-text">
                                            Status: <strong>H</strong> = Hadir, <strong>S</strong> = Sakit, <strong>I</strong> = Izin, <strong>A</strong> = Alpa
                                        </span>
                                        <button type="submit" class="px-5 py-2 rounded-xl bg-forest hover:bg-forest/90 text-white font-bold text-xs shadow-xs transition-colors">
                                            Simpan Rekaman Presensi
                                        </button>
                                    </div>
                                @endif
                            </form>
                        </div>
                    @endif
                </div>

            </div>
        @endif

        <!-- Modal Buka Sesi Pertemuan Baru -->
        <div 
            x-show="modalBukaSesi" 
            x-cloak 
            class="fixed inset-0 z-50 overflow-y-auto bg-darkgreen/60 backdrop-blur-xs flex items-center justify-center p-4">
            <div 
                @click.away="modalBukaSesi = false" 
                class="bg-white rounded-3xl max-w-md w-full p-6 shadow-xl border border-border-soft space-y-4">
                
                <div class="flex items-center justify-between pb-3 border-b border-border-soft">
                    <div>
                        <h3 class="text-base font-bold text-darkgreen">Buka Sesi Pertemuan Baru</h3>
                        <p class="text-xs text-muted-text">Membuka sesi tatap muka untuk input absensi</p>
                    </div>
                    <button @click="modalBukaSesi = false" class="text-muted-text hover:text-darkgreen">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" action="{{ route('guru.absensi.buka-sesi') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-bold text-darkgreen mb-1">Mata Pelajaran & Kelas <span class="text-rose-500">*</span></label>
                        <select name="jadwal_id" required class="w-full px-3 py-2 rounded-xl border border-border-soft bg-white text-xs text-darkgreen font-semibold focus:ring-2 focus:ring-mint focus:outline-hidden">
                            @foreach($jadwalList as $j)
                                @php
                                    $jamMulai = substr($j->jam_mulai_blok ?? $j->jam_mulai, 0, 5);
                                    $jamSelesai = substr($j->jam_selesai_blok ?? $j->jam_selesai, 0, 5);
                                    $jpLabel = ($j->jumlah_jp ?? 1) > 1 ? ", {$j->jumlah_jp} JP" : '';
                                @endphp
                                <option value="{{ $j->id }}" {{ old('jadwal_id', $selectedJadwalId) == $j->id ? 'selected' : '' }}>
                                    {{ $j->guruMapel->mapel->nama ?? '-' }} &mdash; Kelas {{ $j->guruMapel->kelas->nama ?? '-' }} ({{ $j->hari }}, {{ $jamMulai }}–{{ $jamSelesai }}{{ $jpLabel }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-darkgreen mb-1">Tanggal Pertemuan <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" required value="{{ old('tanggal', now()->toDateString()) }}" min="{{ $rentangTanggal['start'] }}" max="{{ $rentangTanggal['end'] }}" class="w-full px-3 py-2 rounded-xl border border-border-soft text-xs font-medium focus:ring-2 focus:ring-mint focus:outline-hidden">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-darkgreen mb-1">Topik / Catatan Pertemuan</label>
                        <textarea name="catatan" rows="2" placeholder="Contoh: Bab 3 Aljabar Linear / Ulangan Harian" class="w-full px-3 py-2 rounded-xl border border-border-soft text-xs focus:ring-2 focus:ring-mint focus:outline-hidden"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-border-soft">
                        <button type="button" @click="modalBukaSesi = false" class="px-4 py-2 rounded-xl border border-border-soft text-xs font-semibold text-muted-text hover:bg-soft transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-forest hover:bg-forest/90 text-white font-bold text-xs shadow-xs transition-colors">
                            Buka Sesi
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Edit Pertemuan -->
        <div
            x-show="modalEditPertemuan"
            x-cloak
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div
                @click.away="modalEditPertemuan = false"
                class="bg-white rounded-3xl max-w-md w-full p-6 shadow-xl border border-border-soft space-y-4">

                <div class="flex items-center justify-between pb-3 border-b border-border-soft">
                    <div>
                        <h3 class="text-base font-bold text-darkgreen">Edit <span x-text="editPertemuanLabel"></span></h3>
                        <p class="text-xs text-muted-text">Perbarui tanggal atau topik catatan pertemuan</p>
                    </div>
                    <button type="button" @click="modalEditPertemuan = false" class="text-muted-text hover:text-darkgreen">
                        <x-icon name="x-mark" class="w-5 h-5" />
                    </button>
                </div>

                <form method="POST" :action="editPertemuanAction" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label class="block text-xs font-bold text-darkgreen mb-1">Tanggal Pertemuan <span class="text-rose-500">*</span></label>
                        <input type="date" name="tanggal" required x-model="editPertemuanTanggal" min="{{ $rentangTanggal['start'] }}" max="{{ $rentangTanggal['end'] }}" class="w-full px-3 py-2 rounded-xl border border-border-soft text-xs font-medium focus:ring-2 focus:ring-mint focus:outline-hidden">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-darkgreen mb-1">Topik / Catatan Pertemuan</label>
                        <textarea name="catatan" rows="2" x-model="editPertemuanCatatan" placeholder="Contoh: Bab 3 Aljabar Linear / Ulangan Harian" class="w-full px-3 py-2 rounded-xl border border-border-soft text-xs focus:ring-2 focus:ring-mint focus:outline-hidden"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-border-soft">
                        <button type="button" @click="modalEditPertemuan = false" class="px-4 py-2 rounded-xl border border-border-soft text-xs font-semibold text-muted-text hover:bg-soft transition-colors">
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-forest hover:bg-forest/90 text-white font-bold text-xs shadow-xs transition-colors">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    @push('scripts')
    <script>
        function setAllRadio(val) {
            const radios = document.querySelectorAll('.status-radio-' + val);
            radios.forEach(r => r.checked = true);
        }
    </script>
    @endpush
</x-layouts.guru>
