<x-layouts.guru
    title="Daftar Siswa Perwalian"
    activeMenu="wali-kelas-siswa"
    :breadcrumbs="[['label' => 'Daftar Siswa Perwalian', 'url' => '']]"
    :is-wali-kelas="true"
    :kelas-perwalian="$kelasAktif->nama"
>
    <div class="space-y-5">
        <header class="rounded-2xl border border-border-soft bg-white p-5">
            <h1 class="text-xl font-bold text-darkgreen">Daftar Siswa Perwalian</h1>
            <p class="mt-1 text-sm text-muted-text">{{ $kelas->nama }} · TA {{ $ta }}/{{ (int) $ta + 1 }}</p>
        </header>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ([
                'Total siswa' => $semua->count(),
                'Laki-laki' => $semua->where('jk', 'L')->count(),
                'Perempuan' => $semua->where('jk', 'P')->count(),
                'Kehadiran tercatat' => $rekap['persen'] === null ? '—' : $rekap['persen'] . '%',
            ] as $label => $nilai)
                <div class="rounded-xl border border-border-soft bg-white p-4">
                    <dt class="text-sm text-muted-text">{{ $label }}</dt>
                    <dd class="mt-1 text-xl font-bold text-darkgreen">{{ $nilai }}</dd>
                </div>
            @endforeach
        </dl>

        <form action="{{ route('guru.perwalian.siswa') }}" method="GET" class="flex flex-wrap items-end gap-3 rounded-xl border border-border-soft bg-white p-4">
            @include('pages.guru.perwalian.periode')
            <label class="space-y-1 text-sm">
                <span>Cari siswa</span>
                <input type="search" name="q" value="{{ $filter['q'] ?? '' }}" placeholder="Nama atau NIS" class="block w-full rounded-lg border border-border-soft px-3 py-2">
            </label>
            <label class="space-y-1 text-sm">
                <span>Jenis kelamin</span>
                <select name="jk" class="block rounded-lg border border-border-soft px-3 py-2">
                    <option value="">Semua</option>
                    <option value="L" @selected(($filter['jk'] ?? '') === 'L')>Laki-laki</option>
                    <option value="P" @selected(($filter['jk'] ?? '') === 'P')>Perempuan</option>
                </select>
            </label>
            @php($status = ['A' => 'Aktif', 'K' => 'Keluar', 'M' => 'Mutasi', 'L' => 'Lulus'])
            <label class="space-y-1 text-sm">
                <span>Status data</span>
                <select name="status" class="block rounded-lg border border-border-soft px-3 py-2">
                    <option value="">Semua</option>
                    @foreach ($status as $kode => $label)
                        <option value="{{ $kode }}" @selected(($filter['status'] ?? '') === $kode)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <x-button type="submit">Terapkan Filter</x-button>
        </form>

        <section class="overflow-hidden rounded-2xl border border-border-soft bg-white">
            @if ($siswa->isEmpty())
                <p class="p-6 text-sm text-muted-text">{{ $semua->isEmpty() ? 'Belum ada siswa pada rombel perwalian ini.' : 'Tidak ada siswa yang cocok dengan filter.' }}</p>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full divide-y divide-border-soft text-left text-sm">
                        <thead class="bg-soft">
                            <tr>
                                <th scope="col" class="px-4 py-3">NIS</th>
                                <th scope="col" class="px-4 py-3">Nama Siswa</th>
                                <th scope="col" class="px-4 py-3">L/P</th>
                                <th scope="col" class="px-4 py-3">Status Data</th>
                                <th scope="col" class="px-4 py-3">Detail</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border-soft">
                            @foreach ($siswa as $item)
                                <tr>
                                    <td class="px-4 py-3">{{ $item->nis }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $item->nama }}</td>
                                    <td class="px-4 py-3">{{ $item->jk ?: '—' }}</td>
                                    <td class="px-4 py-3">{{ $status[$item->stat_data] ?? '—' }}</td>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('guru.perwalian.siswa.detail', ['siswa' => $item->id, 'tasm' => $tasm]) }}" class="font-semibold text-forest underline">Lihat Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @if ($siswa->hasPages())
                    <div class="p-4">{{ $siswa->links() }}</div>
                @endif
            @endif
        </section>
    </div>
</x-layouts.guru>
