<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\Jadwal;
use App\Models\Pertemuan;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Support\RoleDatabase;
use App\Support\StoredProcedureError;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class GuruAbsensiController extends Controller
{
    /**
     * Tampilkan antarmuka pemilihan jadwal dan pembukaan sesi presensi (ABS-1 s.d. ABS-3).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403, 'Akses khusus guru.');
        }

        $guru = $user->guru;
        $tasmAktif = Tahun::getTasmAktif();
        abort_unless($user->id_guru, 403, 'Akun ini belum terhubung ke data guru.');

        // 1. Ambil daftar jadwal mengajar guru pada periode semester aktif
        $jadwalList = Jadwal::with(['guruMapel.kelas', 'guruMapel.mapel'])
            ->where('tasm', $tasmAktif)
            ->where('aktif', 1)
            ->whereHas('guruMapel', function ($q) use ($user, $tasmAktif) {
                $q->where('id_guru', $user->id_guru)->where('tasm', $tasmAktif);
            })
            ->get();

        $selectedJadwalId = $request->get('jadwal_id');
        if (!$selectedJadwalId && $jadwalList->isNotEmpty()) {
            $selectedJadwalId = $jadwalList->first()->id;
        }

        $selectedJadwal = null;
        $daftarPertemuan = collect();
        $selectedPertemuan = null;
        $siswaRombel = collect();
        $absensiMap = [];

        if ($selectedJadwalId) {
            $selectedJadwal = $jadwalList->firstWhere('id', $selectedJadwalId);

            if ($selectedJadwal) {
                // Riwayat pertemuan pada jadwal ini
                $daftarPertemuan = Pertemuan::with('absensiSiswa')
                    ->where('jadwal_id', $selectedJadwal->id)
                    ->orderBy('tanggal', 'desc')
                    ->orderBy('sesi_ke', 'desc')
                    ->get();

                // Pilih pertemuan tertentu atau default ke pertemuan terbaru jika ada
                $selectedPertemuanId = $request->get('pertemuan_id');
                if ($selectedPertemuanId) {
                    $selectedPertemuan = $daftarPertemuan->firstWhere('id', $selectedPertemuanId);
                }

                // Ambil daftar siswa aktif yang terdaftar di rombel kelas jadwal ini pada tahun ajaran aktif
                $siswaRombel = $this->siswaJadwal($selectedJadwal)->orderBy('nama')->get(['id', 'nis', 'nama', 'jk']);

                // Peta absensi yang sudah tersimpan untuk pertemuan terpilih
                if ($selectedPertemuan) {
                    $absensiMap = AbsensiSiswa::where('pertemuan_id', $selectedPertemuan->id)
                        ->get()
                        ->keyBy('id_siswa');
                }
            }
        }

        // Tentukan status wali kelas untuk header layout
        $isWaliKelas = $user->isWaliKelas($tasmAktif);
        $waliKelasRecord = $isWaliKelas ? $guru->waliKelas()->where('tasm', $tasmAktif)->with('kelas')->first() : null;
        $kelasPerwalian = $waliKelasRecord ? ($waliKelasRecord->kelas->nama ?? '-') : '-';

        return view('pages.guru.absensi', compact(
            'guru',
            'tasmAktif',
            'jadwalList',
            'selectedJadwalId',
            'selectedJadwal',
            'daftarPertemuan',
            'selectedPertemuan',
            'siswaRombel',
            'absensiMap',
            'isWaliKelas',
            'kelasPerwalian'
        ));
    }

    /**
     * Buka sesi pertemuan baru untuk jadwal tertentu (ABS-2, ABS-3).
     */
    public function bukaSesi(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:siakad_jadwal,id'],
            'tanggal'   => ['required', 'date'],
            'catatan'   => ['nullable', 'string', 'max:500'],
        ]);

        $jadwal = Jadwal::with('guruMapel')->findOrFail($validated['jadwal_id']);

        // Verifikasi kepemilikan jadwal (guru yang login harus pengampu jadwal)
        if (! $user->id_guru || $jadwal->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak berwenang membuka absensi untuk jadwal ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->with('error', 'Sesi hanya dapat dibuka untuk jadwal pada semester aktif.');
        }

        // Hitung sesi_ke berikutnya untuk jadwal ini
        $sesiKeTerakhir = Pertemuan::where('jadwal_id', $jadwal->id)->max('sesi_ke') ?? 0;
        $sesiKeBaru = $sesiKeTerakhir + 1;

        try {
            $pertemuan = Pertemuan::create([
                'jadwal_id'   => $jadwal->id,
                'tanggal'     => $validated['tanggal'],
                'sesi_ke'     => $sesiKeBaru,
                'catatan'     => $validated['catatan'] ?? null,
                'dibuat_oleh' => $user->id,
            ]);

            return redirect()->route('guru.absensi', [
                'jadwal_id' => $jadwal->id,
                'pertemuan_id' => $pertemuan->id,
            ])->with('success', "Sesi Pertemuan Ke-{$sesiKeBaru} berhasil dibuka. Silakan input status kehadiran siswa.");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuka sesi pertemuan: ' . $e->getMessage());
        }
    }

    /**
     * Simpan status absensi rombel siswa pada sesi pertemuan (ABS-4 s.d. ABS-6, ABS-8).
     */
    public function simpanAbsensi(Request $request, $pertemuanId)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $pertemuan = Pertemuan::with('jadwal.guruMapel')->findOrFail($pertemuanId);

        // Verifikasi kepemilikan sesi pertemuan
        $jadwal = $pertemuan->jadwal;
        if (! $user->id_guru || $jadwal?->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak memiliki hak akses untuk menginput absensi pada pertemuan ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->withInput()->with('error', 'Presensi hanya dapat disimpan untuk jadwal pada semester aktif.');
        }

        $validated = $request->validate([
            'absensi' => ['required', 'array'],
            'absensi.*.status' => ['required', 'in:H,S,I,A'],
            'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'absensi.*.status.required' => 'Status kehadiran siswa wajib dipilih.',
            'absensi.*.status.in' => 'Status absensi harus bernilai Hadir (H), Sakit (S), Izin (I), atau Alpa (A).',
        ]);

        $absensiData = $validated['absensi'];
        $ids = array_keys($absensiData);
        foreach ($ids as $idSiswa) {
            if (! is_int($idSiswa) || $idSiswa < 1 || $idSiswa > 2147483647) {
                throw ValidationException::withMessages(['absensi' => 'Daftar presensi mengandung ID siswa yang tidak valid.']);
            }
        }

        // Periksa seluruh daftar sebelum SP pertama, termasuk formulir yang dibuka sebelum mutasi rombel.
        if ($this->siswaJadwal($jadwal)->whereKey($ids)->count() !== count($ids)) {
            return back()->withInput()->with('error', 'Ada siswa yang sudah tidak terdaftar pada rombel pertemuan. Muat ulang daftar siswa sebelum menyimpan.');
        }

        $tersimpan = AbsensiSiswa::where('pertemuan_id', $pertemuan->id)->whereIn('id_siswa', $ids)
            ->get(['id_siswa', 'status', 'keterangan'])->keyBy('id_siswa');
        $jumlahTersimpan = 0;
        $penulis = DB::connection(RoleDatabase::attendanceWriter());
        // SP memakai transaksi per siswa. Lewati baris yang tidak berubah agar koreksi tidak menyentuh siswa lain.
        try {
            foreach ($absensiData as $idSiswa => $item) {
                $lama = $tersimpan->get($idSiswa);
                $keterangan = $item['keterangan'] ?? null;
                if ($lama && $lama->status === $item['status'] && ($lama->keterangan === '' ? null : $lama->keterangan) === $keterangan) {
                    continue;
                }

                $penulis->statement('CALL sp_simpan_absensi_siswa(?, ?, ?, ?, ?)', [
                    $pertemuan->id,
                    $idSiswa,
                    $user->id,
                    $item['status'],
                    $keterangan,
                ]);
                $jumlahTersimpan++;
            }
        } catch (QueryException $e) {
            $pesan = StoredProcedureError::message($e, 'Presensi siswa gagal disimpan.', reportBindings: false);
            if ($jumlahTersimpan > 0) {
                $pesan = "{$jumlahTersimpan} presensi sudah tersimpan sebelum terjadi kendala. {$pesan}";
            }

            return back()->withInput()->with('error', $pesan);
        }

        return redirect()->route('guru.absensi', [
            'jadwal_id' => $pertemuan->jadwal_id,
            'pertemuan_id' => $pertemuan->id,
        ])->with('success', 'Presensi siswa pertemuan ke-' . $pertemuan->sesi_ke . ' berhasil disimpan.');
    }

    private function siswaJadwal(Jadwal $jadwal): Builder
    {
        return Siswa::on(DB::getDefaultConnection())
            ->rombelTerakhir($jadwal->guruMapel->id_kelas, substr($jadwal->tasm, 0, 4))
            ->where('stat_data', 'A');
    }

    private function jadwalAktif(Jadwal $jadwal): bool
    {
        return $jadwal->aktif && $jadwal->tasm === $jadwal->guruMapel->tasm && $jadwal->tasm === Tahun::getTasmAktif();
    }
}
