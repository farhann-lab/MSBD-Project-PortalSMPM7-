<x-layouts.guru
    title="Pemantauan Siswa Perwalian"
    activeMenu="wali-kelas-absensi"
    :breadcrumbs="[['label' => 'Pemantauan Siswa Perwalian', 'url' => '']]"
    :is-wali-kelas="true"
    :kelas-perwalian="$kelasAktif->nama"
>
    <div class="space-y-5">
        <header class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-border-soft bg-white p-5">
            <div>
                <h1 class="text-xl font-bold text-darkgreen">Pemantauan Siswa Perwalian</h1>
                <p class="mt-1 text-sm text-muted-text">{{ $kelas->nama }} · {{ $siswa->count() }} siswa · {{ $jumlahPertemuan }} pertemuan</p>
            </div>
            <x-button variant="outline" icon="printer" onclick="window.print()">Cetak Rekap Presensi</x-button>
        </header>

        <form action="{{ route('guru.perwalian.absensi') }}" method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-border-soft bg-white p-4">
            @include('pages.guru.perwalian.periode')
            <div class="flex flex-col gap-1">
                <label for="filter-mapel" class="text-xs font-semibold text-muted-text">Mata Pelajaran</label>
                <select id="filter-mapel" name="mapel_id" class="min-h-10 rounded-xl border border-border-soft bg-white px-3 py-2 text-sm text-darkgreen focus:outline-hidden focus:ring-2 focus:ring-mint">
                    <option value="">Semua Mata Pelajaran</option>
                    @foreach ($mapelList as $m)
                        <option value="{{ $m->id }}" {{ $mapelId == $m->id ? 'selected' : '' }}>{{ $m->nama }}</option>
                    @endforeach
                </select>
            </div>
            @include('pages.guru.perwalian.rentang')
            <x-button type="submit">Terapkan Filter</x-button>
        </form>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                'Kehadiran tercatat' => $rekap['persen'] === null ? '—' : $rekap['persen'] . '%',
                'Total Sakit' => $rekap['sakit'],
                'Total Izin' => $rekap['izin'],
                'Total Alpa' => $rekap['alpa'],
            ] as $label => $nilai)
                <div class="rounded-xl border border-border-soft bg-white p-4">
                    <dt class="text-sm text-muted-text">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-bold text-darkgreen">{{ $nilai }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($peringatan->isNotEmpty())
            <p class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                Alpa minimal 3 kali pada periode terpilih untuk {{ $peringatan->pluck('nama')->join(', ') }}.
            </p>
        @endif

        <section class="overflow-hidden rounded-2xl border border-border-soft bg-white">
            @php($selectedMapel = $mapelId ? $mapelList->firstWhere('id', $mapelId) : null)
            <h2 class="border-b border-border-soft p-4 font-bold text-darkgreen">
                Rekap Presensi {{ $kelas->nama }}{{ $selectedMapel ? ' · ' . $selectedMapel->nama : '' }}
            </h2>
            @if ($siswa->isEmpty())
                <p class="p-4 text-sm text-muted-text">Belum ada siswa pada rombel perwalian ini.</p>
            @else
                @if ($rekap['jumlah'] === 0)
                    <p class="p-4 text-sm text-muted-text">Belum ada presensi tercatat pada periode dan rentang tanggal ini.</p>
                @endif
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-border-soft text-left text-sm">
                        <thead class="bg-soft">
                            <tr>
                                @foreach (['NIS', 'Nama Siswa', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Kehadiran', 'Detail'] as $judul)
                                    <th scope="col" class="whitespace-nowrap px-4 py-3">{{ $judul }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-soft">
                            @foreach ($siswa as $item)
                                @php($baris = $rekap['perSiswa']->get($item->id))
                                <tr>
                                    <td class="px-4 py-3">{{ $item->nis }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $item->nama }}</td>
                                    <td class="px-4 py-3">{{ $baris->hadir ?? 0 }}</td>
                                    <td class="px-4 py-3">{{ $baris->sakit ?? 0 }}</td>
                                    <td class="px-4 py-3">{{ $baris->izin ?? 0 }}</td>
                                    <td class="px-4 py-3">{{ $baris->alpa ?? 0 }}</td>
                                    <td class="px-4 py-3">{{ $baris ? round($baris->hadir * 100 / $baris->jumlah, 1) . '%' : '—' }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('guru.perwalian.siswa.detail', ['siswa' => $item->id, 'tasm' => $tasm] + $rentang) }}" class="font-semibold text-forest underline">Lihat Riwayat</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</x-layouts.guru>
