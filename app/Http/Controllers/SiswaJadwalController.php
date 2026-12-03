<?php

namespace App\Http\Controllers;

use App\Support\RoleDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Jadwal siswa: data dibatasi memakai id_siswa dari sesi login dan kelas aktifnya. */
class SiswaJadwalController extends Controller
{
    public function index(Request $request): View
    {
        $idSiswa = $request->user()->id_siswa;
        abort_unless($idSiswa, 403, 'Akun siswa belum dihubungkan ke identitas siswa.');

        $conn = RoleDatabase::enabled() ? RoleDatabase::forAuthenticatedRole() : null;
        $db = $conn ? DB::connection($conn) : DB::connection();

        $periodeAktif = $db->table('v_periode_aktif')->first();

        $kelasQuery = $db->table('t_kelas_siswa as tks')
            ->join('m_kelas as mk', 'mk.id', '=', 'tks.id_kelas')
            ->select('tks.id_kelas', 'mk.nama as nama_kelas', 'tks.ta')
            ->where('tks.id_siswa', (int) $idSiswa);

        if ($periodeAktif && !empty($periodeAktif->ta)) {
            $kelasQuery->where('tks.ta', $periodeAktif->ta);
        }

        $kelasSiswa = $kelasQuery->orderByDesc('tks.id')->first();

        $jadwal = collect();
        if ($kelasSiswa) {
            $jadwalQuery = $db->table('v_jadwal_lengkap')
                ->select('jadwal_id', 'hari', 'jam_mulai', 'jam_selesai', 'nama_mapel', 'nama_guru', 'nama_kelas', 'tasm')
                ->where('id_kelas', (int) $kelasSiswa->id_kelas);

            if ($periodeAktif && !empty($periodeAktif->tasm)) {
                $jadwalQuery->where('tasm', $periodeAktif->tasm);
            }

            $jadwal = $jadwalQuery
                ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
                ->orderBy('jam_mulai')
                ->get();
        }

        return view('pages.siswa.jadwal', [
            'jadwalPelajaran' => $jadwal,
            'kelasSiswa'      => $kelasSiswa,
            'periodeAktif'    => $periodeAktif,
        ]);
    }
}
