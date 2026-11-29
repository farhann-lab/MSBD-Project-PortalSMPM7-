<x-layouts.admin
    title="Kenaikan Kelas & Kelulusan"
    activeMenu="akademik-kenaikan"
    :breadcrumbs="[
        ['label' => 'Akademik', 'url' => route('admin.akademik.kenaikan')],
        ['label' => 'Kenaikan Kelas', 'url' => ''],
    ]"
>
    @php
        $kelasAsal = $kelas->whereIn('tingkat', [7, 8]);
        $kelasTujuan = $kelas->whereIn('tingkat', [8, 9]);
        $barisPeta = $petaKelas ?: [['kelas_asal' => '', 'kelas_tujuan' => '']];
        $statusLabels = [
            'SIAP' => 'Siap',
            'BELUM_DIPETAKAN' => 'Belum dipetakan',
            'KELAS_TUJUAN_TIDAK_ADA' => 'Kelas tujuan tidak ada',
            'SUDAH_DITEMPATKAN' => 'Sudah ditempatkan',
        ];
    @endphp

    <div class="space-y-6">
        @if (session('success'))
            <p role="status" class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <ul role="alert" class="list-inside list-disc space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif

        <section class="space-y-5 rounded-3xl border border-border-soft bg-white p-6 shadow-xs" aria-labelledby="judul-pemetaan">
            <div>
                <h2 id="judul-pemetaan" class="text-xl font-bold text-darkgreen">Pemetaan Rombel Kenaikan Kelas</h2>
                <p class="mt-1 text-sm text-muted-text">Pilih tujuan untuk tiap rombel asal. Keputusan naik dibaca dari t_naikkelas di RKM.</p>
            </div>

            @if ($tasmGenapList->isEmpty() || $kelasAsal->isEmpty() || $kelasTujuan->isEmpty())
                <p class="rounded-xl bg-amber-50 p-4 text-sm text-amber-900">Pemetaan memerlukan semester genap dan data rombel asal serta tujuan.</p>
            @else
                <form id="form-pemetaan-kenaikan" method="POST" action="{{ route('admin.akademik.kenaikan.pratinjau') }}" class="space-y-5">
                    @csrf
                    <div class="grid gap-4 sm:grid-cols-2">
                        <label class="space-y-1.5 text-sm font-semibold text-darkgreen">
                            <span>Semester Asal (Genap)</span>
                            <select id="semester-asal" name="tasm_asal" required class="w-full rounded-xl border border-border-soft bg-white px-3 py-2.5 font-normal">
                                @foreach ($tasmGenapList as $tasm)
                                    @php($tahun = (int) substr($tasm, 0, 4))
                                    <option value="{{ $tasm }}" @selected($selectedTasm === $tasm)>{{ $tahun }}/{{ $tahun + 1 }} Genap ({{ $tasm }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="space-y-1.5 text-sm font-semibold text-darkgreen">
                            <span>Tahun Ajaran Tujuan</span>
                            <input id="tahun-tujuan" type="text" inputmode="numeric" name="ta_tujuan" value="{{ $taTujuan }}" readonly class="w-full rounded-xl border border-border-soft bg-soft px-3 py-2.5">
                        </label>
                    </div>

                    <div id="daftar-pemetaan" class="space-y-3">
                        @foreach ($barisPeta as $index => $peta)
                            <div data-baris-peta class="grid gap-3 rounded-xl border border-border-soft p-3 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                                <label class="space-y-1.5 text-sm font-semibold text-darkgreen">
                                    <span>Pilih Rombel Asal</span>
                                    <select data-asal name="peta_kelas[{{ $index }}][kelas_asal]" required class="w-full rounded-xl border border-border-soft bg-white px-3 py-2.5 font-normal">
                                        <option value="">Pilih rombel tingkat 7 atau 8</option>
                                        @foreach ($kelasAsal as $rombel)
                                            <option value="{{ $rombel->id }}" data-tingkat="{{ $rombel->tingkat }}" @selected((string) $peta['kelas_asal'] === (string) $rombel->id)>{{ $rombel->nama }} (Tingkat {{ $rombel->tingkat }})</option>
                                        @endforeach
                                    </select>
                                </label>
                                <label class="space-y-1.5 text-sm font-semibold text-darkgreen">
                                    <span>Pilih Rombel Tujuan</span>
                                    <select data-tujuan name="peta_kelas[{{ $index }}][kelas_tujuan]" required class="w-full rounded-xl border border-border-soft bg-white px-3 py-2.5 font-normal">
                                        <option value="">Pilih rombel setingkat lebih tinggi</option>
                                        @foreach ($kelasTujuan as $rombel)
                                            <option value="{{ $rombel->id }}" data-tingkat="{{ $rombel->tingkat }}" @selected((string) $peta['kelas_tujuan'] === (string) $rombel->id)>{{ $rombel->nama }} (Tingkat {{ $rombel->tingkat }})</option>
                                        @endforeach
                                    </select>
                                </label>
                                <button type="button" data-hapus class="rounded-xl border border-border-soft px-4 py-2.5 text-sm font-semibold text-rose-700 disabled:opacity-40">Hapus</button>
                            </div>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap justify-between gap-3">
                        <button id="tambah-pemetaan" type="button" class="rounded-xl border border-border-soft px-4 py-2.5 text-sm font-semibold text-darkgreen">Tambah Pemetaan</button>
                        <button type="submit" class="rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest/90">Jalankan Pratinjau</button>
                    </div>
                </form>
            @endif
        </section>

        @if ($hasilPratinjau !== null)
            @php($jumlahStatus = collect($hasilPratinjau)->countBy('status_pratinjau'))
            <section class="overflow-hidden rounded-3xl border border-border-soft bg-white shadow-xs" aria-labelledby="judul-pratinjau">
                <div class="space-y-4 border-b border-border-soft p-5">
                    <h2 id="judul-pratinjau" class="text-lg font-bold text-darkgreen">Hasil Pratinjau TA {{ $taTujuan }}/{{ $taTujuan + 1 }}</h2>
                    @if ($hasilPratinjau)
                        <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                            @foreach ($statusLabels as $status => $label)
                                <div class="rounded-xl bg-soft px-3 py-2.5">
                                    <dt class="text-xs text-muted-text">{{ $label }}</dt>
                                    <dd class="mt-1 text-lg font-bold text-darkgreen">{{ $jumlahStatus->get($status, 0) }}</dd>
                                </div>
                            @endforeach
                        </dl>
                    @endif
                </div>

                @if ($hasilPratinjau)
                    <div class="overflow-x-auto">
                        <table class="w-full divide-y divide-border-soft text-left text-sm">
                            <thead class="bg-soft text-darkgreen">
                                <tr>
                                    <th scope="col" class="px-4 py-3">Nama Siswa</th>
                                    <th scope="col" class="px-4 py-3">Rombel Asal</th>
                                    <th scope="col" class="px-4 py-3">Rombel Tujuan</th>
                                    <th scope="col" class="px-4 py-3">Status Penempatan</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-border-soft">
                                @foreach ($hasilPratinjau as $siswa)
                                    <tr>
                                        <td class="px-4 py-3 font-semibold">{{ $siswa->nama }}</td>
                                        <td class="px-4 py-3">{{ $kelas->get($siswa->kelas_asal)?->nama ?? '—' }}</td>
                                        <td class="px-4 py-3">{{ $siswa->kelas_tujuan === null ? '—' : ($kelas->get($siswa->kelas_tujuan)?->nama ?? 'ID ' . $siswa->kelas_tujuan) }}</td>
                                        <td class="px-4 py-3">
                                            <span data-status="{{ $siswa->status_pratinjau }}" @class([
                                                'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                                'bg-emerald-50 text-emerald-800' => $siswa->status_pratinjau === 'SIAP',
                                                'bg-amber-50 text-amber-900' => $siswa->status_pratinjau !== 'SIAP',
                                            ])>{{ $statusLabels[$siswa->status_pratinjau] ?? $siswa->status_pratinjau }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="border-t border-border-soft p-5">
                        @if ($tokenPratinjau)
                            <button id="buka-konfirmasi-kenaikan" type="button" class="rounded-xl bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest/90">Eksekusi Kenaikan Kelas</button>
                            <p id="pemetaan-berubah" class="hidden text-sm text-amber-900" role="status">Pemetaan berubah. Jalankan pratinjau kembali sebelum melanjutkan.</p>
                            <dialog id="konfirmasi-kenaikan" aria-labelledby="judul-konfirmasi" class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-border-soft bg-white p-6 shadow-xl backdrop:bg-black/50">
                                <form method="POST" action="{{ route('admin.akademik.kenaikan.commit') }}" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="token_pratinjau" value="{{ $tokenPratinjau }}">
                                    <h3 id="judul-konfirmasi" class="text-lg font-bold text-darkgreen">Konfirmasi Eksekusi Kenaikan</h3>
                                    <p class="text-sm text-muted-text">Tempatkan {{ count($hasilPratinjau) }} siswa ke rombel tujuan pada TA {{ $taTujuan }}/{{ $taTujuan + 1 }}.</p>
                                    <label class="flex items-start gap-3 text-sm text-darkgreen">
                                        <input type="checkbox" name="konfirmasi" value="1" required class="mt-0.5 rounded border-border-soft text-forest">
                                        <span>Saya sudah memeriksa pemetaan dan hasil pratinjau.</span>
                                    </label>
                                    <div class="flex flex-wrap justify-end gap-3">
                                        <button id="batal-konfirmasi-kenaikan" type="button" class="rounded-xl border border-border-soft px-4 py-2 text-sm font-semibold">Batal</button>
                                        <button type="submit" class="rounded-xl bg-forest px-4 py-2 text-sm font-semibold text-white">Simpan Penempatan</button>
                                    </div>
                                </form>
                            </dialog>
                        @else
                            <p class="text-sm text-amber-900">Eksekusi tersedia setelah semua siswa berstatus Siap. Tinjau pemetaan dan penempatan yang sudah ada.</p>
                        @endif
                    </div>
                @else
                    <p class="p-5 text-sm text-muted-text">Belum ada siswa dengan keputusan naik pada periode ini.</p>
                @endif
            </section>
        @endif

        @if ($lulusan->isNotEmpty())
            <details class="rounded-2xl border border-border-soft bg-white p-5 shadow-xs">
                <summary class="cursor-pointer text-sm font-semibold text-darkgreen">{{ $lulusan->count() }} siswa kelas 9 lulus</summary>
                <ul class="mt-3 divide-y divide-border-soft text-sm">
                    @foreach ($lulusan as $siswa)
                        <li class="flex flex-wrap justify-between gap-2 py-2">
                            <span>{{ $siswa->nama }} ({{ $siswa->rombel }})</span>
                            <span class="text-muted-text">Lulus, tidak ditempatkan</span>
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('form-pemetaan-kenaikan');
            if (!form) return;

            const daftar = document.getElementById('daftar-pemetaan');
            const semester = document.getElementById('semester-asal');
            const tahunTujuan = document.getElementById('tahun-tujuan');
            const tambah = document.getElementById('tambah-pemetaan');
            const buka = document.getElementById('buka-konfirmasi-kenaikan');
            const modal = document.getElementById('konfirmasi-kenaikan');

            const perbaruiTujuan = (baris) => {
                const asal = baris.querySelector('[data-asal]');
                const tujuan = baris.querySelector('[data-tujuan]');
                const tingkat = Number(asal.selectedOptions[0]?.dataset.tingkat);
                for (const opsi of tujuan.options) {
                    if (!opsi.value) continue;
                    opsi.disabled = Number(opsi.dataset.tingkat) !== tingkat + 1;
                    opsi.hidden = opsi.disabled;
                }
                if (tujuan.selectedOptions[0]?.disabled) tujuan.value = '';
                tujuan.disabled = !asal.value;
            };

            const perbaruiBaris = () => {
                const baris = daftar.querySelectorAll('[data-baris-peta]');
                baris.forEach((item, indeks) => {
                    item.querySelector('[data-asal]').name = 'peta_kelas[' + indeks + '][kelas_asal]';
                    item.querySelector('[data-tujuan]').name = 'peta_kelas[' + indeks + '][kelas_tujuan]';
                    item.querySelector('[data-hapus]').disabled = baris.length === 1;
                    perbaruiTujuan(item);
                });
            };

            const batalkanPratinjau = () => {
                if (!buka) return;
                buka.hidden = true;
                document.getElementById('pemetaan-berubah').classList.remove('hidden');
            };

            form.addEventListener('change', (event) => {
                if (event.target === semester) tahunTujuan.value = Number(semester.value.slice(0, 4)) + 1;
                if (event.target.matches('[data-asal]')) perbaruiTujuan(event.target.closest('[data-baris-peta]'));
                batalkanPratinjau();
            });

            tambah.addEventListener('click', () => {
                const baris = daftar.firstElementChild.cloneNode(true);
                baris.querySelectorAll('select').forEach((select) => select.value = '');
                daftar.append(baris);
                perbaruiBaris();
                batalkanPratinjau();
                baris.querySelector('[data-asal]').focus();
            });

            daftar.addEventListener('click', (event) => {
                const hapus = event.target.closest('[data-hapus]');
                if (!hapus) return;
                hapus.closest('[data-baris-peta]').remove();
                perbaruiBaris();
                batalkanPratinjau();
                tambah.focus();
            });

            buka?.addEventListener('click', () => {
                modal.querySelector('[name=konfirmasi]').checked = false;
                modal.showModal();
            });
            document.getElementById('batal-konfirmasi-kenaikan')?.addEventListener('click', () => modal.close());
            perbaruiBaris();
        });
    </script>
</x-layouts.admin>
