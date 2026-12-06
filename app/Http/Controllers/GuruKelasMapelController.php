<?php

namespace App\Http\Controllers;

use App\Models\Tahun;
use App\Support\RoleDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Kelas & Mata Pelajaran yang diampu guru pada periode semester aktif. */
class GuruKelasMapelController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $idGuru = $user->id_guru;
        abort_unless($idGuru, 403, 'Akun guru belum dihubungkan ke identitas guru.');

        $conn = RoleDatabase::enabled() ? RoleDatabase::forAuthenticatedRole() : null;
        $db = $conn ? DB::connection($conn) : DB::connection();

        $tasmAktif = Tahun::getTasmAktif();
        $taAktif = (int) substr($tasmAktif, 0, 4);

        // 1. Ambil daftar penugasan guru (t_guru_mapel) pada periode aktif
        $penugasanList = $db->table('t_guru_mapel as gm')
            ->join('m_kelas as k', 'k.id', '=', 'gm.id_kelas')
            ->join('m_mapel as m', 'm.id', '=', 'gm.id_mapel')
            ->where('gm.id_guru', (int) $idGuru)
            ->where('gm.tasm', $tasmAktif)
            ->select(
                'gm.id as id_guru_mapel',
                'gm.id_kelas',
                'k.nama as nama_kelas',
                'k.tingkat',
                'gm.id_mapel',
                'm.nama as nama_mapel'
            )
            ->orderBy('k.tingkat')
            ->orderBy('k.nama')
            ->orderBy('m.nama')
            ->get();

        $gmIds = $penugasanList->pluck('id_guru_mapel')->all();
        $kelasIds = $penugasanList->pluck('id_kelas')->unique()->values()->all();

        // 2. Ambil jadwal aktif untuk menghitung JP/minggu, hari mengajar, dan jadwal_id pertama
        $jadwalMap = collect();
        if (!empty($gmIds)) {
            $jadwalMap = $db->table('siakad_jadwal')
                ->whereIn('id_guru_mapel', $gmIds)
                ->where('tasm', $tasmAktif)
                ->where('aktif', 1)
                ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
                ->orderBy('jam_mulai')
                ->get(['id', 'id_guru_mapel', 'hari'])
                ->groupBy('id_guru_mapel');
        }

        // 3. Hitung jumlah siswa (Total, L, P) per kelas pada TA aktif
        $siswaCountMap = collect();
        if (!empty($kelasIds)) {
            $siswaCountMap = $db->table('t_kelas_siswa as tks')
                ->join('m_siswa as s', 's.id', '=', 'tks.id_siswa')
                ->whereIn('tks.id_kelas', $kelasIds)
                ->where('tks.ta', $taAktif)
                ->where('s.stat_data', 'A')
                ->selectRaw("
                    tks.id_kelas,
                    COUNT(DISTINCT s.id) as total_siswa,
                    SUM(CASE WHEN s.jk = 'L' THEN 1 ELSE 0 END) as total_l,
                    SUM(CASE WHEN s.jk = 'P' THEN 1 ELSE 0 END) as total_p
                ")
                ->groupBy('tks.id_kelas')
                ->get()
                ->keyBy('id_kelas');
        }

        // 4. Ambil wali kelas per kelas pada TASM aktif
        $waliKelasMap = collect();
        if (!empty($kelasIds)) {
            $waliKelasMap = $db->table('t_walikelas as tw')
                ->join('m_guru as g', 'g.id', '=', 'tw.id_guru')
                ->whereIn('tw.id_kelas', $kelasIds)
                ->where('tw.tasm', $tasmAktif)
                ->select('tw.id_kelas', 'g.nama as nama_wali')
                ->get()
                ->keyBy('id_kelas');
        }

        // Gabungkan data ke setiap item penugasan
        $rombelList = $penugasanList->map(function ($item) use ($jadwalMap, $siswaCountMap, $waliKelasMap) {
            $jadwalItems = $jadwalMap->get($item->id_guru_mapel, collect());
            $siswaStats = $siswaCountMap->get($item->id_kelas);
            $wali = $waliKelasMap->get($item->id_kelas);

            $hariUnik = $jadwalItems->pluck('hari')->unique()->values()->all();

            return (object) [
                'id_guru_mapel' => $item->id_guru_mapel,
                'id_kelas'      => $item->id_kelas,
                'nama_kelas'    => $item->nama_kelas,
                'tingkat'       => $item->tingkat,
                'nama_mapel'    => $item->nama_mapel,
                'jumlah_jp'     => $jadwalItems->count(),
                'hari_list'     => $hariUnik,
                'first_jadwal_id' => $jadwalItems->first()?->id,
                'total_siswa'   => (int) ($siswaStats->total_siswa ?? 0),
                'total_l'       => (int) ($siswaStats->total_l ?? 0),
                'total_p'       => (int) ($siswaStats->total_p ?? 0),
                'nama_wali'     => $wali->nama_wali ?? '-',
            ];
        });

        // Total siswa unik di seluruh kelas yang diajar
        $totalSiswaUnik = $siswaCountMap->sum('total_siswa');

        $thAwal = (int) substr($tasmAktif, 0, 4);
        $smt = substr($tasmAktif, 4, 1) === '1' ? 'Ganjil' : 'Genap';

        return view('pages.guru.kelas-mapel', [
            'rombelList'     => $rombelList,
            'totalRombel'    => $rombelList->pluck('id_kelas')->unique()->count(),
            'totalSiswaUnik' => $totalSiswaUnik,
            'tahunAjaran'    => "{$thAwal}/" . ($thAwal + 1),
            'semesterLabel'  => "Semester {$smt}",
        ]);
    }
}
