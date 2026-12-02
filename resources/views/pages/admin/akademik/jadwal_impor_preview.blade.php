<x-layouts.admin 
    title="Pratinjau Import Jadwal Pelajaran" 
    activeMenu="akademik-jadwal"
    :breadcrumbs="[
        ['label' => 'Akademik', 'url' => route('admin.akademik.jadwal')],
        ['label' => 'Jadwal Pelajaran', 'url' => route('admin.akademik.jadwal')],
        ['label' => 'Pratinjau Import', 'url' => ''],
    ]"
>
    <div class="space-y-6">

        <!-- Header -->
        <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h2 class="text-xl font-bold text-darkgreen tracking-tight">Pratinjau Import Jadwal Pelajaran</h2>
                <p class="text-xs sm:text-sm text-muted-text mt-1">
                    File: <strong class="text-darkgreen">{{ $namaFile }}</strong> | Target Periode: <strong class="text-forest font-mono">{{ $tasm }}</strong>
                </p>
            </div>
            <a href="{{ route('admin.akademik.jadwal', ['tasm' => $tasm]) }}" class="px-4 py-2 rounded-xl border border-border-soft hover:bg-soft text-xs font-semibold text-muted-text">
                &larr; Batal &amp; Kembali
            </a>
        </div>

        <!-- Summary Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 sm:gap-4">
            <div class="p-4 rounded-2xl bg-white border border-border-soft shadow-xs">
                <span class="text-[11px] text-muted-text uppercase font-semibold">Total Sesi Terbaca</span>
                <p class="text-2xl font-bold text-darkgreen mt-1">{{ $summary['total'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200 shadow-xs">
                <span class="text-[11px] text-emerald-700 uppercase font-semibold">Siap Diimport</span>
                <p class="text-2xl font-bold text-emerald-700 mt-1">{{ $summary['valid'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-amber-50/60 border border-amber-200 shadow-xs">
                <span class="text-[11px] text-amber-700 uppercase font-semibold">Butuh Penugasan Baru</span>
                <p class="text-2xl font-bold text-amber-700 mt-1">{{ $summary['butuh_penugasan'] }}</p>
            </div>
            <div class="p-4 rounded-2xl bg-rose-50/60 border border-rose-200 shadow-xs">
                <span class="text-[11px] text-rose-700 uppercase font-semibold">Bentrok / Error (Dilewati)</span>
                <p class="text-2xl font-bold text-rose-700 mt-1">{{ $summary['bentrok'] + $summary['error'] }}</p>
            </div>
        </div>

        <!-- Form Konfirmasi Commit -->
        <form method="POST" action="{{ route('admin.akademik.jadwal.impor.commit', $token) }}" class="space-y-6">
            @csrf

            @if($summary['butuh_penugasan'] > 0)
                <div class="p-5 rounded-3xl bg-amber-50 border border-amber-300 text-amber-900 space-y-3 shadow-xs">
                    <div class="flex items-start gap-3">
                        <x-icon name="exclamation-triangle" class="w-6 h-6 text-amber-600 shrink-0 mt-0.5" />
                        <div>
                            <h3 class="text-sm font-bold">Konfirmasi Penugasan Mengajar Belum Terdaftar</h3>
                            <p class="text-xs mt-1 leading-relaxed">
                                Ditemukan <strong>{{ $summary['butuh_penugasan'] }} sesi jadwal</strong> di mana Guru, Mata Pelajaran, dan Kelas tersebut belum terdaftar di menu <em>Penugasan Guru</em> untuk periode <strong>{{ $tasm }}</strong>. Apakah Anda tetap ingin membuat data penugasan tersebut secara otomatis?
                            </p>
                        </div>
                    </div>
                    <div class="pl-9 flex flex-col sm:flex-row gap-3 pt-1">
                        <label class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-amber-300 cursor-pointer text-xs font-bold text-darkgreen">
                            <input type="radio" name="buat_penugasan_otomatis" value="1" checked class="text-forest focus:ring-forest">
                            <span>Ya, buat data penugasan otomatis &amp; import jadwalnya</span>
                        </label>
                        <label class="flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white border border-amber-200 cursor-pointer text-xs font-semibold text-muted-text">
                            <input type="radio" name="buat_penugasan_otomatis" value="0" class="text-rose-600 focus:ring-rose-500">
                            <span>Tidak, tolak &amp; lewati sesi yang belum punya penugasan</span>
                        </label>
                    </div>
                </div>
            @endif

            <!-- Tabel Pratinjau -->
            <div class="p-6 rounded-3xl bg-white border border-border-soft shadow-xs space-y-4">
                <div class="flex items-center justify-between border-b border-border-soft pb-3">
                    <h3 class="text-sm font-bold text-darkgreen">Rincian Sesi Jadwal</h3>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-forest hover:bg-forest/90 text-white text-xs sm:text-sm font-bold shadow-xs flex items-center gap-2 transition-colors">
                        <x-icon name="check" class="w-4 h-4" />
                        <span>Eksekusi Import Jadwal</span>
                    </button>
                </div>

                <div class="overflow-x-auto max-h-[520px]">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-border-soft bg-soft text-darkgreen font-semibold sticky top-0">
                                <th class="py-2.5 px-3">Sheet / Baris</th>
                                <th class="py-2.5 px-3">Hari &amp; Jam</th>
                                <th class="py-2.5 px-3">Kelas</th>
                                <th class="py-2.5 px-3">Mata Pelajaran</th>
                                <th class="py-2.5 px-3">Guru</th>
                                <th class="py-2.5 px-3">Status</th>
                                <th class="py-2.5 px-3">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-soft">
                            @foreach($rows as $row)
                                <tr class="hover:bg-soft/40 transition-colors">
                                    <td class="py-2.5 px-3 text-muted-text font-mono">{{ $row['sheet'] }} #{{ $row['baris'] }}</td>
                                    <td class="py-2.5 px-3">
                                        <span class="font-bold text-darkgreen">{{ $row['hari'] }}</span>
                                        <span class="block text-[11px] text-muted-text">Jam ke-{{ $row['slot'] }} ({{ $row['jam_mulai'] }} - {{ $row['jam_selesai'] }})</span>
                                    </td>
                                    <td class="py-2.5 px-3 font-bold text-forest">{{ $row['nama_kelas'] }}</td>
                                    <td class="py-2.5 px-3 font-semibold text-darkgreen">{{ $row['nama_mapel'] }}</td>
                                    <td class="py-2.5 px-3 text-darkgreen">{{ $row['nama_guru'] }}</td>
                                    <td class="py-2.5 px-3">
                                        @if($row['status'] === 'valid')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Siap Diimport</span>
                                        @elseif($row['status'] === 'butuh_penugasan')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Butuh Penugasan</span>
                                        @elseif($row['status'] === 'bentrok')
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Bentrok (Dilewati)</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Error (Dilewati)</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-[11px] text-muted-text">{{ $row['pesan'] }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </form>

    </div>
</x-layouts.admin>
