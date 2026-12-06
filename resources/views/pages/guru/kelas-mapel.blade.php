<x-layouts.guru 
    title="Kelas & Mata Pelajaran" 
    activeMenu="kelas-mapel"
    :breadcrumbs="[
        ['label' => 'Akademik & Pembelajaran', 'url' => ''],
        ['label' => 'Kelas & Mata Pelajaran', 'url' => route('guru.kelas-mapel')],
    ]"
>
    <div class="space-y-6">

        <!-- Header Card -->
        <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold uppercase tracking-wider">
                        Tahun Ajaran {{ $tahunAjaran }}
                    </span>
                    <span class="text-xs text-muted-text">&bull; {{ $semesterLabel }}</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-darkgreen tracking-tight">
                    Kelas &amp; Mata Pelajaran Diampu
                </h1>
                <p class="text-xs sm:text-sm text-muted-text mt-1">
                    Daftar rombongan belajar (rombel) dan mata pelajaran yang berada di bawah penugasan mengajar Anda pada periode aktif.
                </p>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                <span class="px-3 py-1.5 rounded-xl bg-soft text-darkgreen text-xs font-bold border border-border-soft">
                    Total {{ $totalRombel }} Rombel &bull; {{ $totalSiswaUnik }} Siswa
                </span>
            </div>
        </div>

        @if($rombelList->isEmpty())
            <div class="p-8 rounded-3xl bg-white border border-border-soft text-center space-y-2">
                <p class="text-sm font-bold text-darkgreen">Belum Ada Penugasan Mengajar</p>
                <p class="text-xs text-muted-text">Anda belum memiliki penugasan kelas dan mata pelajaran pada periode aktif saat ini.</p>
            </div>
        @else
            <!-- Class Cards Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($rombelList as $item)
                    @php
                        $kodeKelas = strtoupper(str_replace(['-', ' '], '', $item->nama_kelas));
                        $hariText = !empty($item->hari_list) ? implode(', ', $item->hari_list) : 'Belum dijadwalkan';
                    @endphp
                    <div class="bg-white rounded-3xl border border-border-soft shadow-xs p-6 flex flex-col justify-between hover:border-forest/40 transition-colors">
                        <div>
                            <div class="flex items-center justify-between pb-4 border-b border-border-soft">
                                <div class="flex items-center gap-3">
                                    <span class="w-12 h-12 rounded-2xl bg-forest/10 text-forest flex items-center justify-center font-black text-base shrink-0">
                                        {{ \Illuminate\Support\Str::limit($kodeKelas, 4, '') }}
                                    </span>
                                    <div>
                                        <h2 class="text-lg font-black text-darkgreen">Kelas {{ $item->nama_kelas }}</h2>
                                        <p class="text-xs text-muted-text">
                                            {{ $item->tingkat ? "Tingkat {$item->tingkat}" : 'Rombongan Belajar' }}
                                        </p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold border border-emerald-200">
                                    Aktif
                                </span>
                            </div>

                            <div class="py-4 space-y-2.5 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted-text">Mata Pelajaran:</span>
                                    <span class="font-bold text-darkgreen text-right">{{ $item->nama_mapel }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted-text">Beban Mengajar:</span>
                                    <span class="font-bold text-darkgreen">{{ $item->jumlah_jp }} Jam Pelajaran (JP) / Minggu</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted-text">Jumlah Siswa:</span>
                                    <span class="font-bold text-darkgreen">{{ $item->total_siswa }} Siswa ({{ $item->total_l }} L / {{ $item->total_p }} P)</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-muted-text">Wali Kelas:</span>
                                    <span class="font-semibold text-darkgreen text-right">{{ $item->nama_wali }}</span>
                                </div>
                            </div>
                        </div>

                        <div class="pt-4 border-t border-border-soft flex items-center justify-between gap-3">
                            @if($item->first_jadwal_id)
                                <a href="{{ route('guru.absensi', ['jadwal_id' => $item->first_jadwal_id]) }}" class="px-4 py-2 rounded-xl bg-forest hover:bg-forest/90 text-white text-xs font-bold transition-colors inline-flex items-center gap-2">
                                    <x-icon name="clipboard-document-check" class="w-4 h-4" />
                                    <span>Input Absensi</span>
                                </a>
                            @else
                                <span class="px-4 py-2 rounded-xl bg-soft text-muted-text text-xs font-semibold">
                                    Belum Ada Jadwal
                                </span>
                            @endif
                            <span class="text-xs text-muted-text font-medium text-right">Jadwal: {{ $hariText }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-layouts.guru>
