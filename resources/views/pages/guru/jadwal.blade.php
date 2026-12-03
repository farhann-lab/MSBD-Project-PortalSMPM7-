@php
    $hariList = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $hariMap = [
        1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu',
        4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu',
    ];
    $hariIni = $hariMap[now()->dayOfWeekIso] ?? '';
    $groupedJadwal = ($jadwalMengajar ?? collect())->groupBy('hari');
    $totalSesi = ($jadwalMengajar ?? collect())->count();

    $periodeLabel = 'Periode Aktif';
    if (!empty($periodeAktif->tasm)) {
        $tasmStr = (string) $periodeAktif->tasm;
        $thAwal = (int) substr($tasmStr, 0, 4);
        $smt = substr($tasmStr, 4, 1) === '1' ? 'Ganjil' : 'Genap';
        $periodeLabel = "Semester {$smt} {$thAwal}/" . ($thAwal + 1);
    }
@endphp

<x-layouts.guru 
    title="Jadwal Mengajar" 
    activeMenu="jadwal-mengajar"
    :breadcrumbs="[
        ['label' => 'Akademik & Pembelajaran', 'url' => ''],
        ['label' => 'Jadwal Mengajar', 'url' => route('guru.jadwal')],
    ]"
>
    <div class="space-y-6">

        <!-- Header Card -->
        <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2.5 py-0.5 rounded-full bg-forest/10 text-forest text-xs font-bold uppercase tracking-wider">
                        {{ $periodeLabel }}
                    </span>
                    <span class="text-xs text-muted-text">&bull; Total {{ $totalSesi }} Sesi Mengajar / Minggu</span>
                </div>
                <h1 class="text-xl sm:text-2xl font-black text-darkgreen tracking-tight">
                    Jadwal Mengajar Guru
                </h1>
                <p class="text-xs sm:text-sm text-muted-text mt-1">
                    Ditampilkan sesuai penugasan jadwal mengajar Anda pada periode aktif.
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl border border-border-soft hover:bg-soft text-darkgreen text-xs font-bold flex items-center gap-2 transition-colors cursor-pointer">
                    <x-icon name="printer" class="w-4 h-4 text-forest" />
                    <span>Cetak Jadwal</span>
                </button>
            </div>
        </div>

        @if($totalSesi === 0)
            <div class="p-8 rounded-3xl bg-white border border-border-soft text-center space-y-2">
                <p class="text-sm font-bold text-darkgreen">Belum Ada Jadwal Mengajar</p>
                <p class="text-xs text-muted-text">Belum ada jadwal mengajar yang ditugaskan untuk akun Anda pada periode aktif ini.</p>
            </div>
        @else
            <!-- Weekly Schedule Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
                @foreach($hariList as $hari)
                    @php
                        $sesiHari = $groupedJadwal->get($hari, collect());
                        $isToday = ($hari === $hariIni);
                    @endphp
                    <div class="bg-white rounded-3xl {{ $isToday ? 'border-2 border-forest/30' : 'border border-border-soft' }} shadow-xs overflow-hidden flex flex-col">
                        <div class="px-5 py-4 {{ $isToday ? 'bg-forest text-white' : 'bg-soft border-b border-border-soft text-darkgreen' }} flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                @if($isToday)
                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400"></span>
                                @endif
                                <h2 class="font-bold text-sm tracking-wide uppercase">{{ $hari }}</h2>
                            </div>
                            @if($isToday)
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-white/20 text-white uppercase tracking-wider">
                                    Hari Ini
                                </span>
                            @else
                                <span class="text-xs text-muted-text">{{ $sesiHari->count() }} Sesi</span>
                            @endif
                        </div>

                        <div class="p-4 divide-y divide-border-soft/60 space-y-3 flex-1">
                            @forelse($sesiHari as $item)
                                <div class="{{ $loop->first ? 'pt-1' : 'pt-3' }} flex flex-col gap-1.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-black text-darkgreen">
                                            {{ substr($item->jam_mulai, 0, 5) }} - {{ substr($item->jam_selesai, 0, 5) }} WIB
                                        </span>
                                        <span class="text-[11px] px-2 py-0.5 rounded-full bg-soft text-darkgreen font-bold">
                                            {{ $item->nama_kelas }}
                                        </span>
                                    </div>
                                    <p class="text-sm font-bold text-darkgreen">{{ $item->nama_mapel }}</p>
                                </div>
                            @empty
                                <div class="py-6 text-center text-xs text-muted-text">
                                    Tidak ada jadwal mengajar.
                                </div>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

    </div>
</x-layouts.guru>
