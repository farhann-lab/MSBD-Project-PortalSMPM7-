<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kelas;
use App\Models\LogAktivitas;
use App\Support\KenaikanKelasPratinjau;
use App\Support\StoredProcedureError;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

    public function index(Request $request, array $pratinjau = [])
    {
        $periodeRkm = DB::table('t_naikkelas')->select('ta as tasm')
            ->whereRaw("ta REGEXP '^[0-9]{4}2$'");
        $periodeMaster = DB::table('tahun')->select('tahun as tasm')
            ->whereRaw("tahun REGEXP '^[0-9]{4}2$'");
        $tasmGenapList = DB::query()->fromSub($periodeRkm->union($periodeMaster), 'periode')
            ->orderByDesc('tasm')->pluck('tasm');

        $tasm = $pratinjau['tasmAsal'] ?? $request->old('tasm_asal', $request->query('tasm'));
        $selectedTasm = is_string($tasm) && preg_match('/^[0-9]{4}2$/', $tasm)
            ? $tasm : $tasmGenapList->first();
        if ($selectedTasm !== null && ! $tasmGenapList->containsStrict($selectedTasm)) {
            $tasmGenapList->prepend($selectedTasm);
        }

        $taAsal = $selectedTasm === null ? null : (int) substr($selectedTasm, 0, 4);
        $taTujuan = $taAsal === null ? null : $taAsal + 1;
        $kelas = Kelas::whereIn('tingkat', [7, 8, 9])->orderBy('tingkat')->orderBy('nama')->get()->keyBy('id');
        $petaKelas = $pratinjau['petaKelas'] ?? collect($request->old('peta_kelas', []))
            ->filter(fn ($peta) => is_array($peta))
            ->map(fn (array $peta) => [
                'kelas_asal' => is_scalar($peta['kelas_asal'] ?? null) ? $peta['kelas_asal'] : '',
                'kelas_tujuan' => is_scalar($peta['kelas_tujuan'] ?? null) ? $peta['kelas_tujuan'] : '',
            ])->values()->all();

        $lulusan = $selectedTasm === null ? collect() : DB::table('t_naikkelas as nk')
            ->join('m_siswa as s', 's.id', '=', 'nk.id_siswa')
            ->join('t_kelas_siswa as ks', 'ks.id_siswa', '=', 'nk.id_siswa')
            ->join('m_kelas as k', 'k.id', '=', 'ks.id_kelas')
            ->where('nk.ta', $selectedTasm)
            ->where('nk.naik', 'Y')
            ->where('ks.ta', $taAsal)
            ->where('k.tingkat', 9)
            ->where('s.stat_data', '<>', 'M')
            ->whereRaw('nk.id = (SELECT MAX(n.id) FROM t_naikkelas n WHERE n.id_siswa = nk.id_siswa AND n.ta = nk.ta)')
            ->whereRaw('ks.id = (SELECT MAX(x.id) FROM t_kelas_siswa x WHERE x.id_siswa = ks.id_siswa AND x.ta = ks.ta)')
            ->orderBy('k.nama')->orderBy('s.nama')->get(['s.nama', 'k.nama as rombel']);

        return view('pages.admin.akademik.kenaikan', [
            'tasmGenapList' => $tasmGenapList,
            'selectedTasm' => $selectedTasm,
            'taTujuan' => $taTujuan,
            'kelas' => $kelas,
            'petaKelas' => $petaKelas,
            'hasilPratinjau' => $pratinjau['hasilPratinjau'] ?? null,
            'tokenPratinjau' => $pratinjau['tokenPratinjau'] ?? null,
            'lulusan' => $lulusan,
        ]);
    }
}
