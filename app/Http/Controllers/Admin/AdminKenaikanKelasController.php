<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\LogAktivitas;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Support\KenaikanKelasPratinjau;
use App\Support\StoredProcedureError;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminKenaikanKelasController extends Controller
{
    public function pratinjau(Request $request)
    {
        $request->session()->forget('kenaikan.pratinjau');
        $data = $request->validate([
            'tasm_asal' => ['required', 'string', 'regex:/^[0-9]{4}2$/'],
            'ta_tujuan' => ['required', 'digits:4'],
            'peta_kelas' => ['required', 'array', 'min:1'],
            'peta_kelas.*' => ['required', 'array:kelas_asal,kelas_tujuan'],
            'peta_kelas.*.kelas_asal' => ['required', 'integer', 'min:1', 'max:2147483647'],
            'peta_kelas.*.kelas_tujuan' => ['required', 'integer', 'min:1', 'max:2147483647'],
        ], [
            'tasm_asal.regex' => 'Periode asal harus semester genap (YYYY2).',
        ]);

        $tasmAsal = $data['tasm_asal'];
        $taTujuan = (int) $data['ta_tujuan'];
        if ($taTujuan !== (int) substr($tasmAsal, 0, 4) + 1) {
            throw ValidationException::withMessages(['ta_tujuan' => 'Tahun ajaran tujuan harus satu tahun setelah tahun asal.']);
        }

        $petaKelas = array_values(array_map(fn (array $peta) => [
            'kelas_asal' => (int) $peta['kelas_asal'],
            'kelas_tujuan' => (int) $peta['kelas_tujuan'],
        ], $data['peta_kelas']));

        try {
            $this->validasiTingkatRombel($petaKelas);
            $pratinjau = $this->bacaPratinjau($tasmAsal, $taTujuan, $petaKelas);
        } catch (QueryException $e) {
            return redirect()->route('admin.akademik.kenaikan', ['tasm' => $tasmAsal])
                ->withInput()
                ->with('error', StoredProcedureError::message($e, 'Pratinjau kenaikan kelas gagal dimuat.'));
        }

        $tokenPratinjau = null;
        if ($pratinjau->siap()) {
            $tokenPratinjau = Str::random(40);
            $request->session()->put('kenaikan.pratinjau', [
                'token' => $tokenPratinjau,
                'tasm' => $tasmAsal,
                'ta' => $taTujuan,
                'peta' => $petaKelas,
                'fingerprint' => $pratinjau->fingerprint(),
            ]);
        }

        return $this->index($request, [
            'tasmAsal' => $tasmAsal,
            'petaKelas' => $petaKelas,
            'hasilPratinjau' => $pratinjau->baris,
            'tokenPratinjau' => $tokenPratinjau,
        ]);
    }

    public function commit(Request $request)
    {
        $data = $request->validate([
            'token_pratinjau' => ['required', 'string', 'size:40'],
            'konfirmasi' => ['required', 'in:1'],
        ], [
            'konfirmasi.required' => 'Centang konfirmasi sebelum mengeksekusi kenaikan kelas.',
            'token_pratinjau.required' => 'Jalankan pratinjau sebelum mengeksekusi kenaikan kelas.',
        ]);

        $review = $request->session()->get('kenaikan.pratinjau');
        if ($review === null || ! hash_equals($review['token'], $data['token_pratinjau'])) {
            return redirect()->route('admin.akademik.kenaikan')
                ->with('error', 'Pratinjau tidak berlaku. Jalankan pratinjau kembali.');
        }

        $request->session()->forget('kenaikan.pratinjau');
        ['tasm' => $tasmAsal, 'ta' => $taTujuan, 'peta' => $petaKelas] = $review;
        $redirect = redirect()->route('admin.akademik.kenaikan', ['tasm' => $tasmAsal])
            ->withInput(['peta_kelas' => $petaKelas]);

        try {
            $pratinjau = $this->bacaPratinjau($tasmAsal, $taTujuan, $petaKelas);
            if (! $pratinjau->siap() || $pratinjau->fingerprint() !== $review['fingerprint']) {
                return $redirect->with('error', 'Data penempatan berubah. Periksa hasil pratinjau terbaru sebelum melanjutkan.');
            }

            DB::statement('CALL sp_kenaikan_kelas_commit(?, ?, ?, ?)', [
                $tasmAsal, $taTujuan, json_encode($petaKelas, JSON_THROW_ON_ERROR), 1,
            ]);
        } catch (QueryException $e) {
            return $redirect->with('error', StoredProcedureError::message($e, 'Kenaikan kelas gagal disimpan.'));
        }

        LogAktivitas::catat(
            $request->user()->id,
            'KENAIKAN_KELAS',
            't_kelas_siswa',
            $taTujuan,
            "Penempatan kenaikan kelas dari periode {$tasmAsal} ke TA {$taTujuan}."
        );

        return $redirect->with('success', "Kenaikan kelas ke Tahun Ajaran {$taTujuan} berhasil disimpan.");
    }

    private function bacaPratinjau(string $tasmAsal, int $taTujuan, array $petaKelas): KenaikanKelasPratinjau
    {
        return new KenaikanKelasPratinjau(DB::select('CALL sp_kenaikan_kelas_pratinjau(?, ?, ?)', [
            $tasmAsal, $taTujuan, json_encode($petaKelas, JSON_THROW_ON_ERROR),
        ], false));
    }

    private function validasiTingkatRombel(array $petaKelas): void
    {
        $ids = collect($petaKelas)->flatten()->unique()->all();
        $tingkat = Kelas::whereIn('id', $ids)->pluck('tingkat', 'id');

        foreach ($petaKelas as $peta) {
            $asal = (int) $tingkat->get($peta['kelas_asal']);
            $tujuan = $peta['kelas_tujuan'];
            if (! in_array($asal, [7, 8], true) || ($tingkat->has($tujuan) && (int) $tingkat[$tujuan] !== $asal + 1)) {
                throw ValidationException::withMessages([
                    'peta_kelas' => 'Rombel asal harus tingkat 7 atau 8 dan tujuan harus setingkat lebih tinggi.',
                ]);
            }
        }
    }

    /**
     * Halaman Pratinjau Kenaikan Kelas & Kelulusan (KNK-1 s.d KNK-9, Alur 7.13).
     * Membaca status kenaikan dari t_naikkelas RKM (READ-ONLY).
     */
    public function index(Request $request, array $pratinjau = [])
    {
        // 1. Ambil daftar semester genap yang tersedia dari t_naikkelas atau tahun
        $tasmGenapList = DB::table('t_naikkelas')
            ->select('ta')
            ->whereRaw("ta REGEXP '^[0-9]{4}2$'")
            ->distinct()
            ->orderBy('ta', 'desc')
            ->pluck('ta');

        if ($tasmGenapList->isEmpty()) {
            $tasmGenapList = collect(['20252', '20242']);
        }

        $selectedTasm = $pratinjau['tasmAsal'] ?? $request->get('tasm', $tasmGenapList->first());
        $taAsal = (int) substr($selectedTasm, 0, 4);
        $taTujuan = $taAsal + 1;

        // 2. Data master kelas
        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $kelasTingkat8 = $kelasList->where('tingkat', 8);
        $kelasTingkat9 = $kelasList->where('tingkat', 9);

        $selectedKelasAsalId = $request->get('kelas_asal_id', '');
        $selectedKelasTujuanId = $request->get('kelas_tujuan_id', '');
        $filterStatus = $request->get('filter_status', 'semua'); // 'semua', 'naik', 'lulus', 'evaluasi'

        // 3. Query Siswa pada TA Asal dengan status kenaikan dari t_naikkelas (READ-ONLY)
        $query = DB::table('t_kelas_siswa as ks')
            ->join('m_siswa as s', 's.id', '=', 'ks.id_siswa')
            ->join('m_kelas as k', 'k.id', '=', 'ks.id_kelas')
            ->leftJoin('t_naikkelas as nk', function ($join) use ($selectedTasm) {
                // Sesuai ARCHITECTURE.md 7.2 & 8.6: hanya baca id_siswa, ta, naik (catatan tidak dibaca)
                $join->on('nk.id_siswa', '=', 's.id')
                    ->where('nk.ta', '=', $selectedTasm)
                    ->whereRaw('nk.id = (SELECT MAX(n2.id) FROM t_naikkelas n2 WHERE n2.id_siswa = s.id AND n2.ta = ?)', [$selectedTasm]);
            })
            ->leftJoin('t_kelas_siswa as ks_tujuan', function ($join) use ($taTujuan) {
                $join->on('ks_tujuan.id_siswa', '=', 's.id')
                    ->where('ks_tujuan.ta', '=', $taTujuan);
            })
            ->leftJoin('m_kelas as k_sudah', 'k_sudah.id', '=', 'ks_tujuan.id_kelas')
            ->where('ks.ta', '=', $taAsal)
            ->whereRaw('ks.id = (SELECT MAX(y.id) FROM t_kelas_siswa y WHERE y.id_siswa = s.id AND y.ta = ?)', [$taAsal])
            ->where('s.stat_data', '!=', 'M'); // Hanya siswa aktif non-mutasi

        if (!empty($selectedKelasAsalId)) {
            $query->where('ks.id_kelas', $selectedKelasAsalId);
        }

        $rawStudents = $query->select([
            's.id as id_siswa',
            's.nama',
            's.nis',
            's.nisn',
            'k.id as kelas_asal_id',
            'k.nama as kelas_asal_nama',
            'k.tingkat as tingkat_asal',
            'nk.naik as status_rkm',
            'ks_tujuan.id as id_penempatan_tujuan',
            'k_sudah.id as id_kelas_tujuan_sudah',
            'k_sudah.nama as nama_kelas_tujuan_sudah',
        ])
        ->orderBy('k.tingkat')
        ->orderBy('k.nama')
        ->orderBy('s.nama')
        ->get();

        // 4. Transformasi data kandidat & penetapan rekomendasi rombel tujuan
        $students = $rawStudents->map(function ($s) use ($kelasList, $selectedKelasTujuanId) {
            $tingkat = (int) $s->tingkat_asal;
            $statusRkm = $s->status_rkm;
            $sudahDitempatkan = !empty($s->id_penempatan_tujuan);

            if ($tingkat === 9) {
                // KNK-9: Siswa kelas 9 yang lulus ditandai "Lulus, tidak ditempatkan" (jangan ubah status RKM)
                $statusType = 'lulus';
                $statusLabel = 'Lulus, tidak ditempatkan';
                $isEligible = false;
                $targetKelasId = null;
                $placementStatus = 'LULUS';
                $placementLabel = 'Lulus (Alumni)';
            } elseif ($statusRkm === 'Y') {
                $statusType = 'naik';
                $statusLabel = 'Naik Kelas';
                $isEligible = true;

                if ($sudahDitempatkan) {
                    $placementStatus = 'SUDAH';
                    $placementLabel = 'Sudah di ' . $s->nama_kelas_tujuan_sudah;
                    $targetKelasId = $s->id_kelas_tujuan_sudah;
                } else {
                    $placementStatus = 'SIAP';
                    $placementLabel = 'Siap Ditempatkan';
                    // Rekomendasi rombel tujuan (pertahankan pola nama rombel, e.g. VII-1 -> VIII-1)
                    $targetKelasId = $selectedKelasTujuanId ?: $this->guessTargetKelas($tingkat, $s->kelas_asal_nama, $kelasList);
                }
            } elseif ($statusRkm === 'N') {
                // Siswa tidak naik kelas
                $statusType = 'tinggal';
                $statusLabel = 'Tinggal Kelas';
                $isEligible = false;
                $placementStatus = 'TINGGAL';
                $placementLabel = 'Tinggal di Rombel Asal';
                $targetKelasId = null;
            } else {
                // KNK-6: Siswa tanpa status kenaikan ditandai peringatan (Belum Ditetapkan di RKM)
                $statusType = 'evaluasi';
                $statusLabel = 'Belum Ditetapkan';
                $isEligible = false;
                $placementStatus = 'BELUM_DITETAPKAN';
                $placementLabel = 'Menunggu Input RKM';
                $targetKelasId = null;
            }

            return (object) [
                'id_siswa' => $s->id_siswa,
                'nama' => $s->nama,
                'nis' => $s->nis,
                'nisn' => $s->nisn,
                'kelas_asal_id' => $s->kelas_asal_id,
                'kelas_asal_nama' => $s->kelas_asal_nama,
                'tingkat_asal' => $tingkat,
                'status_rkm' => $statusRkm,
                'status_type' => $statusType,
                'status_label' => $statusLabel,
                'is_eligible' => $isEligible,
                'is_placed' => $sudahDitempatkan,
                'target_kelas_id' => $targetKelasId,
                'target_kelas_nama' => $s->nama_kelas_tujuan_sudah,
                'placement_status' => $placementStatus,
                'placement_label' => $placementLabel,
            ];
        });

        // Filter status jika dipilih
        if ($filterStatus === 'naik') {
            $students = $students->where('status_type', 'naik');
        } elseif ($filterStatus === 'lulus') {
            $students = $students->where('status_type', 'lulus');
        } elseif ($filterStatus === 'evaluasi') {
            $students = $students->whereIn('status_type', ['tinggal', 'evaluasi']);
        }

        // 5. Metrik ringkasan
        $totalSiswa = $rawStudents->count();
        $totalNaik = $rawStudents->where('tingkat_asal', '<', 9)->where('status_rkm', 'Y')->count();
        $totalLulus = $rawStudents->where('tingkat_asal', 9)->where('status_rkm', 'Y')->count();
        $totalEvaluasi = $rawStudents->where('status_rkm', '!=', 'Y')->count();
        $totalSiap = $students->where('placement_status', 'SIAP')->count();
        $totalSudah = $rawStudents->whereNotNull('id_penempatan_tujuan')->count();

        // Cari rombel terpilih saat ini
        $selectedKelasAsal = $selectedKelasAsalId ? $kelasList->firstWhere('id', $selectedKelasAsalId) : null;

        return view('pages.admin.akademik.kenaikan', compact(
            'tasmGenapList',
            'selectedTasm',
            'taAsal',
            'taTujuan',
            'kelasList',
            'kelasTingkat8',
            'kelasTingkat9',
            'selectedKelasAsalId',
            'selectedKelasAsal',
            'selectedKelasTujuanId',
            'filterStatus',
            'students',
            'totalSiswa',
            'totalNaik',
            'totalLulus',
            'totalEvaluasi',
            'totalSiap',
            'totalSudah'
        ) + $pratinjau);
    }

    /**
     * Eksekusi Penempatan Siswa ke Tahun Ajaran Baru dalam 1 Transaksi Penuh (KNK-7, ARCHITECTURE 8.8).
     * Dilarang melakukan penyimpanan otomatis sebelum konfirmasi admin.
     */
    public function eksekusi(Request $request)
    {
        $validated = $request->validate([
            'tasm_asal' => ['required', 'string', 'regex:/^[0-9]{4}2$/'],
            'ta_tujuan' => ['required', 'integer'],
            'konfirmasi' => ['required', 'in:1'],
            'siswa_ids' => ['required', 'array', 'min:1'],
            'siswa_ids.*' => ['integer', 'exists:m_siswa,id'],
            'kelas_tujuan' => ['required', 'array'],
        ], [
            'konfirmasi.required' => 'Anda harus mencentang kotak konfirmasi sebelum mengeksekusi kenaikan kelas.',
            'siswa_ids.required' => 'Pilih setidaknya satu siswa yang memenuhi syarat kenaikan kelas.',
            'siswa_ids.min' => 'Pilih setidaknya satu siswa untuk ditempatkan.',
        ]);

        $tasmAsal = $validated['tasm_asal'];
        $taTujuan = (int) $validated['ta_tujuan'];
        $taAsal = (int) substr($tasmAsal, 0, 4);
        $siswaIds = array_unique($validated['siswa_ids']);
        $kelasTujuanMap = $validated['kelas_tujuan'];

        // Validasi tahun tujuan harus tepat 1 tahun di atas tahun asal
        if ($taTujuan !== $taAsal + 1) {
            return redirect()->back()
                ->with('error', 'Tahun tujuan harus tepat 1 tahun di atas tahun ajaran asal.')
                ->withInput();
        }

        $lockName = "siakad:penempatan:{$taTujuan}";
        $disimpan = 0;
        $dilewati = 0;

        try {
            DB::transaction(function () use ($lockName, $tasmAsal, $taAsal, $taTujuan, $siswaIds, $kelasTujuanMap, &$disimpan, &$dilewati) {
                // Per ARCHITECTURE.md 8.8: ambil user-level lock untuk mencegah konflik penempatan konkuren
                $locked = DB::select("SELECT GET_LOCK(?, 5) as locked", [$lockName]);
                if (empty($locked) || $locked[0]->locked != 1) {
                    throw new \RuntimeException('Gagal memperoleh lock transaksi penempatan. Silakan coba lagi.');
                }

                foreach ($siswaIds as $idSiswa) {
                    $targetKelasId = $kelasTujuanMap[$idSiswa] ?? null;

                    // 1. Validasi target kelas ada
                    if (!$targetKelasId || !Kelas::where('id', $targetKelasId)->exists()) {
                        $dilewati++;
                        continue;
                    }

                    // 2. Periksa status RKM: hanya siswa dengan keputusan naik 'Y' pada t_naikkelas
                    $naikRecord = DB::table('t_naikkelas')
                        ->where('id_siswa', $idSiswa)
                        ->where('ta', $tasmAsal)
                        ->orderBy('id', 'desc')
                        ->first(['id', 'naik']);

                    if (!$naikRecord || $naikRecord->naik !== 'Y') {
                        $dilewati++;
                        continue;
                    }

                    // 3. Pastikan siswa bukan kelas 9 (lulusan tidak ditempatkan di TA baru per KNK-9)
                    $lastClass = DB::table('t_kelas_siswa as ks')
                        ->join('m_kelas as k', 'k.id', '=', 'ks.id_kelas')
                        ->where('ks.id_siswa', $idSiswa)
                        ->where('ks.ta', $taAsal)
                        ->orderBy('ks.id', 'desc')
                        ->first(['k.tingkat']);

                    if ($lastClass && (int) $lastClass->tingkat === 9) {
                        $dilewati++;
                        continue; // Siswa kelas 9 lulus tidak ditempatkan
                    }

                    // 4. Pastikan belum ditempatkan pada TA tujuan (idempotent / cegah duplikasi)
                    $alreadyPlaced = DB::table('t_kelas_siswa')
                        ->where('id_siswa', $idSiswa)
                        ->where('ta', $taTujuan)
                        ->exists();

                    if ($alreadyPlaced) {
                        $dilewati++;
                        continue;
                    }

                    // 5. Eksekusi penempatan baru ke t_kelas_siswa
                    KelasSiswa::create([
                        'id_kelas' => $targetKelasId,
                        'id_siswa' => $idSiswa,
                        'ta' => $taTujuan,
                    ]);

                    $disimpan++;
                }

                // Lepas lock setelah transaksi selesai
                DB::select("DO RELEASE_LOCK(?)", [$lockName]);
            });

            // Catat log aktivitas jika ada siswa yang berhasil ditempatkan
            if ($disimpan > 0) {
                LogAktivitas::catat(
                    auth()->id(),
                    'KENAIKAN_KELAS',
                    't_kelas_siswa',
                    $taTujuan,
                    "Berhasil menempatkan {$disimpan} siswa dari periode {$tasmAsal} ke TA {$taTujuan}."
                );
            }

            $pesan = "Kenaikan kelas berhasil diproses! {$disimpan} siswa berhasil ditempatkan ke Tahun Ajaran {$taTujuan}.";
            if ($dilewati > 0) {
                $pesan .= " ({$dilewati} siswa dilewati karena sudah ditempatkan atau tidak memenuhi syarat).";
            }

            return redirect()->route('admin.akademik.kenaikan', [
                'tasm' => $tasmAsal,
                'kelas_asal_id' => $request->get('kelas_asal_id'),
            ])->with('success', $pesan);

        } catch (\Throwable $e) {
            DB::select("DO RELEASE_LOCK(?)", [$lockName]);
            Log::error('Gagal memproses kenaikan kelas: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', 'Terjadi kesalahan sistem saat mengeksekusi kenaikan kelas: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Helper tebakan rombel tujuan berdasarkan nama rombel asal (KNK-3: Mempertahankan kelompok rombel asal).
     * Contoh: "VII-1 (Fullday)" -> "VIII-1 (Fullday)", "VIII-4 (Reguler)" -> "IX-4 (Fullday)" / "IX-5 (Reguler)".
     */
    private function guessTargetKelas(int $tingkatAsal, string $namaAsal, $kelasList): ?int
    {
        $tingkatTujuan = $tingkatAsal + 1;
        if ($tingkatTujuan > 9) {
            return null; // Kelas 9 lulus
        }

        // Ambil nomor rombel dan program dari nama kelas asal (misal VII-1 -> 1)
        if (preg_match('/(?:VII|VIII|IX)-(\d+)/i', $namaAsal, $matches)) {
            $nomorRombel = $matches[1];
            // Cari kelas di tingkat tujuan dengan nomor rombel yang sama
            $kandidat = $kelasList->first(function ($k) use ($tingkatTujuan, $nomorRombel) {
                return (int) $k->tingkat === $tingkatTujuan && str_contains($k->nama, "-{$nomorRombel}");
            });

            if ($kandidat) {
                return $kandidat->id;
            }
        }

        // Fallback: kelas pertama pada tingkat tujuan
        return $kelasList->where('tingkat', $tingkatTujuan)->first()?->id;
    }
}
