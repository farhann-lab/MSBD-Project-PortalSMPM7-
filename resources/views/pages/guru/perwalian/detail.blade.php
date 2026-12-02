<x-layouts.guru
    title="Detail Siswa Perwalian"
    activeMenu="wali-kelas-siswa"
    :breadcrumbs="[
        ['label' => 'Daftar Siswa Perwalian', 'url' => route('guru.perwalian.siswa', ['tasm' => $tasm])],
        ['label' => 'Detail Siswa', 'url' => ''],
    ]"
    :is-wali-kelas="true"
    :kelas-perwalian="$kelasAktif->nama"
>
    <div class="space-y-5">
        <header class="rounded-2xl border border-border-soft bg-white p-5">
            <h1 class="text-xl font-bold text-darkgreen">{{ $anggota->nama }}</h1>
            <p class="mt-1 text-sm text-muted-text">NIS {{ $anggota->nis }} · {{ $kelas->nama }} · Semester {{ $tasm }}</p>
        </header>

        <form action="{{ route('guru.perwalian.siswa.detail', $anggota->id) }}" method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-border-soft bg-white p-4">
            <input type="hidden" name="tasm" value="{{ $tasm }}">
            @include('pages.guru.perwalian.rentang')
            <x-button type="submit">Terapkan Filter</x-button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-border-soft bg-white">
            <h2 class="border-b border-border-soft p-4 font-bold text-darkgreen">Riwayat Absensi</h2>
            @if ($riwayat->isEmpty())
                <p class="p-4 text-sm text-muted-text">Belum ada pertemuan pada periode dan rentang tanggal ini.</p>
            @else
                @php($status = ['H' => 'Hadir', 'S' => 'Sakit', 'I' => 'Izin', 'A' => 'Alpa'])
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-border-soft text-left text-sm">
                        <thead class="bg-soft">
                            <tr>
                                @foreach (['Tanggal', 'Pertemuan', 'Mata Pelajaran', 'Guru', 'Status'] as $judul)
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $judul }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-soft">
                            @foreach ($riwayat as $sesi)
                                <tr>
                                    <td class="px-4 py-3">{{ $sesi->tanggal }}</td>
                                    <td class="px-4 py-3">{{ $sesi->sesi_ke }}</td>
                                    <td class="px-4 py-3">{{ $sesi->mapel }}</td>
                                    <td class="px-4 py-3">{{ $sesi->guru }}</td>
                                    <td class="px-4 py-3">{{ $status[$sesi->status] ?? 'Belum dicatat' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($riwayat->hasPages())
                    <div class="p-4">{{ $riwayat->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-layouts.guru>
