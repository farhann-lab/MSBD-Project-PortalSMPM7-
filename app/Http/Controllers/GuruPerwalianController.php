<?php

namespace App\Http\Controllers;

use App\Models\Siswa;
use App\Models\Tahun;
use App\Models\Walikelas;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class GuruPerwalianController extends Controller
{
    public function siswa(Request $request): View
    {
        $konteks = $this->konteks($request);
        $filter = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jk' => ['nullable', 'in:L,P'],
            'status' => ['nullable', 'in:A,K,M,L'],
        ]);
        $anggota = $this->anggota($konteks);
        $semua = (clone $anggota)->get();
        $siswa = $anggota
            ->when(isset($filter['q']), fn ($query) => $query->where(fn ($match) => $match
                ->where('nama', 'like', "%{$filter['q']}%")
                ->orWhere('nis', 'like', "%{$filter['q']}%")))
            ->when($filter['jk'] ?? null, fn ($query, $jk) => $query->where('jk', $jk))
            ->status($filter['status'] ?? null)
            ->orderBy('nama')->paginate(30)->withQueryString();
        $rekap = $this->rekap($this->pertemuan($konteks), $semua->modelKeys());

        return view('pages.guru.perwalian.siswa', $konteks + compact('filter', 'siswa', 'semua', 'rekap'));
    }

    public function absensi(Request $request): View
    {
        $konteks = $this->konteks($request);
        $rentang = $this->rentang($request);
        $mapelId = $request->validate(['mapel_id' => ['nullable', 'integer']])['mapel_id'] ?? null;
        $mapelId = $mapelId ? (int) $mapelId : null;

        $mapelList = DB::table('t_guru_mapel as gm')
            ->join('m_mapel as m', 'm.id', '=', 'gm.id_mapel')
            ->where('gm.tasm', $konteks['tasm'])
            ->where('gm.id_kelas', $konteks['kelas']->id)
            ->select('m.id', 'm.nama')
            ->distinct()
            ->orderBy('m.nama')
            ->get();

        $siswa = $this->anggota($konteks)->orderBy('nama')->get();
        $pertemuan = $this->pertemuan($konteks, $rentang, $mapelId);
        $jumlahPertemuan = (clone $pertemuan)->count('p.id');
        $rekap = $this->rekap($pertemuan, $siswa->modelKeys());
        $peringatan = $siswa->filter(fn ($item) => ($rekap['perSiswa']->get($item->id)->alpa ?? 0) >= 3);

        return view('pages.guru.perwalian.absensi', $konteks + compact('rentang', 'mapelList', 'mapelId', 'siswa', 'jumlahPertemuan', 'rekap', 'peringatan'));
    }

    public function detail(Request $request, int $siswa): View
    {
        $konteks = $this->konteks($request);
        $anggota = $this->anggota($konteks)->findOrFail($siswa);
        $rentang = $this->rentang($request);
        $riwayat = $this->pertemuan($konteks, $rentang)
            ->join('m_mapel as m', 'm.id', '=', 'gm.id_mapel')
            ->join('m_guru as g', 'g.id', '=', 'gm.id_guru')
            ->leftJoin('siakad_absensi_siswa as a', fn ($join) => $join
                ->on('a.pertemuan_id', '=', 'p.id')->where('a.id_siswa', $anggota->id))
            ->orderByDesc('p.tanggal')->orderByDesc('p.id')
            ->paginate(25, ['p.tanggal', 'p.sesi_ke', 'm.nama as mapel', 'g.nama as guru', 'a.status'])
            ->withQueryString();

        return view('pages.guru.perwalian.detail', $konteks + compact('anggota', 'rentang', 'riwayat'));
    }

    private function konteks(Request $request): array
    {
        $idGuru = $request->user()->id_guru;
        abort_unless($idGuru, 403, 'Akun ini belum terhubung ke data guru.');

        $tasmAktif = Tahun::getTasmAktif();
        $tasm = $request->validate(['tasm' => ['nullable', 'string', 'regex:/^[0-9]{4}[12]$/']])['tasm'] ?? $tasmAktif;
        $penetapan = Walikelas::with('kelas:id,nama')
            ->where('id_guru', $idGuru)->orderByDesc('tasm')->get(['id_kelas', 'tasm'])
            ->groupBy('tasm')
            ->map(fn (Collection $baris) => $baris->unique('id_kelas'))
            ->filter(fn (Collection $baris) => $baris->count() === 1 && $baris->first()->kelas !== null)
            ->map(fn (Collection $baris) => $baris->first()->kelas);

        abort_unless($penetapan->has($tasmAktif), 403, 'Akses perwalian memerlukan penetapan wali kelas pada semester aktif.');
        abort_unless($penetapan->has($tasm), 403, 'Anda tidak memiliki penetapan wali kelas pada semester tersebut.');

        return [
            'tasm' => $tasm,
            'ta' => substr($tasm, 0, 4),
            'kelas' => $penetapan->get($tasm),
            'kelasAktif' => $penetapan->get($tasmAktif),
            'periode' => $penetapan->keys(),
        ];
    }

    private function anggota(array $konteks): EloquentBuilder
    {
        return Siswa::on(DB::getDefaultConnection())
            ->select('m_siswa.id', 'm_siswa.nis', 'm_siswa.nama', 'm_siswa.jk', 'm_siswa.stat_data')
            ->rombelTerakhir($konteks['kelas']->id, $konteks['ta']);
    }

    private function rentang(Request $request): array
    {
        return $request->validate([
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_akhir' => ['nullable', 'date_format:Y-m-d', ...($request->filled('tanggal_mulai') ? ['after_or_equal:tanggal_mulai'] : [])],
        ]);
    }

    private function pertemuan(array $konteks, array $rentang = [], ?int $mapelId = null): Builder
    {
        return DB::table('siakad_pertemuan as p')
            ->join('siakad_jadwal as j', 'j.id', '=', 'p.jadwal_id')
            ->join('t_guru_mapel as gm', fn ($join) => $join->on('gm.id', '=', 'j.id_guru_mapel')->on('gm.tasm', '=', 'j.tasm'))
            ->where('j.tasm', $konteks['tasm'])->where('gm.id_kelas', $konteks['kelas']->id)
            ->when($mapelId, fn ($query, $id) => $query->where('gm.id_mapel', $id))
            ->when($rentang['tanggal_mulai'] ?? null, fn ($query, $tanggal) => $query->where('p.tanggal', '>=', $tanggal))
            ->when($rentang['tanggal_akhir'] ?? null, fn ($query, $tanggal) => $query->where('p.tanggal', '<=', $tanggal));
    }

    private function rekap(Builder $pertemuan, array $ids): array
    {
        $perSiswa = $pertemuan->join('siakad_absensi_siswa as a', 'a.pertemuan_id', '=', 'p.id')
            ->whereIn('a.id_siswa', $ids)->groupBy('a.id_siswa')
            ->selectRaw("a.id_siswa, COUNT(*) AS jumlah,
                SUM(a.status = 'H') AS hadir, SUM(a.status = 'S') AS sakit,
                SUM(a.status = 'I') AS izin, SUM(a.status = 'A') AS alpa")
            ->get()->keyBy('id_siswa');
        $jumlah = $perSiswa->sum('jumlah');

        return [
            'perSiswa' => $perSiswa,
            'jumlah' => $jumlah,
            'persen' => $jumlah > 0 ? round($perSiswa->sum('hadir') * 100 / $jumlah, 1) : null,
            'sakit' => $perSiswa->sum('sakit'),
            'izin' => $perSiswa->sum('izin'),
            'alpa' => $perSiswa->sum('alpa'),
        ];
    }
}
