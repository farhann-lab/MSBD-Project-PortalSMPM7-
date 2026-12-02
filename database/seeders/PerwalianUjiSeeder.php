<?php

namespace Database\Seeders;

use App\Models\Guru;
use App\Models\GuruMapel;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Mapel;
use App\Models\Pertemuan;
use App\Models\Siswa;
use App\Models\Tahun;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PerwalianUjiSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction() || DB::getDefaultConnection() !== 'mysql'
            || ! str_ends_with(DB::connection()->getDatabaseName(), '_dev')) {
            throw new RuntimeException('Fixture perwalian hanya untuk salinan MySQL dengan nama berakhiran _dev.');
        }

        $wali = $this->guru('PERWALIAN_UJI_GURU_ID');
        $pengampuLain = $this->guru('PERWALIAN_UJI_PENGAMPU_LAIN_ID');
        if ($wali->id === $pengampuLain->id) {
            throw new RuntimeException('Pilih dua guru yang berbeda.');
        }

        $tasm = Tahun::where('aktif', 'Y')->sole()->tahun;
        $ta = substr($tasm, 0, 4);

        DB::transaction(function () use ($wali, $pengampuLain, $tasm, $ta) {
            $kelas = Kelas::firstOrCreate(['nama' => 'UJI Perwalian A'], ['tingkat' => 7]);
            $pembanding = Kelas::firstOrCreate(['nama' => 'UJI Perwalian B'], ['tingkat' => 7]);

            if ($wali->waliKelas()->where('tasm', $tasm)->where('id_kelas', '<>', $kelas->id)->exists()
                || $kelas->waliKelas()->where('tasm', $tasm)->where('id_guru', '<>', $wali->id)->exists()) {
                throw new RuntimeException('Penetapan wali kelas uji bertabrakan dengan penetapan lain.');
            }
            $wali->waliKelas()->firstOrCreate(['tasm' => $tasm, 'id_kelas' => $kelas->id]);

            $this->siswa('991740001', 'Siswa Perwalian Uji A', 'L', $kelas, $ta);
            $this->siswa('991740002', 'Siswa Perwalian Uji B', 'P', $kelas, $ta);
            $this->siswa('991740003', 'Siswa Pembanding Uji', 'L', $pembanding, $ta);

            $mapelWali = Mapel::firstOrCreate(['kd_singkat' => 'UPW1'], [
                'nama' => 'Uji Mapel Wali', 'kelompok' => 'A', 'tambahan_sub' => 'NO', 'is_sikap' => '0',
            ]);
            $mapelLain = Mapel::firstOrCreate(['kd_singkat' => 'UPW2'], [
                'nama' => 'Uji Mapel Pengampu Lain', 'kelompok' => 'A', 'tambahan_sub' => 'NO', 'is_sikap' => '0',
            ]);
            $this->pertemuan($wali, $kelas, $mapelWali, $tasm, '08:00:00', '09:00:00');
            $this->pertemuan($pengampuLain, $kelas, $mapelLain, $tasm, '09:30:00', '10:30:00');
            $this->pertemuan($pengampuLain, $pembanding, $mapelLain, $tasm, '11:00:00', '12:00:00');
        });
    }

    private function guru(string $variabel): Guru
    {
        $guru = Guru::with('user')->findOrFail((int) env($variabel));
        if ($guru->stat_data !== 'A' || ! $guru->user?->isGuru() || ! $guru->user->is_active) {
            throw new RuntimeException("Guru pada {$variabel} harus aktif dan memiliki akun guru aktif.");
        }

        return $guru;
    }

    private function siswa(string $nis, string $nama, string $jk, Kelas $kelas, string $ta): void
    {
        $siswa = Siswa::where('nis', $nis)->first();
        if ($siswa && $siswa->nama !== $nama) {
            throw new RuntimeException('NIS fixture sudah dipakai oleh data lain.');
        }
        $siswa ??= Siswa::create(['nis' => $nis, 'nama' => $nama, 'jk' => $jk, 'stat_data' => 'A', 'inputID' => 0]);
        if (KelasSiswa::where('id_siswa', $siswa->id)->where('ta', $ta)->where('id_kelas', '<>', $kelas->id)->exists()) {
            throw new RuntimeException('Penempatan siswa uji bertabrakan dengan rombel lain.');
        }

        KelasSiswa::firstOrCreate(['id_siswa' => $siswa->id, 'id_kelas' => $kelas->id, 'ta' => $ta]);
    }

    private function pertemuan(Guru $guru, Kelas $kelas, Mapel $mapel, string $tasm, string $mulai, string $selesai): void
    {
        $penugasan = GuruMapel::firstOrCreate([
            'id_guru' => $guru->id, 'id_kelas' => $kelas->id, 'id_mapel' => $mapel->id, 'tasm' => $tasm,
        ]);
        $jadwal = Jadwal::firstOrCreate([
            'id_guru_mapel' => $penugasan->id, 'tasm' => $tasm, 'hari' => 'Senin',
            'jam_mulai' => $mulai, 'jam_selesai' => $selesai,
        ], ['aktif' => true]);

        Pertemuan::firstOrCreate(['jadwal_id' => $jadwal->id, 'sesi_ke' => 1], [
            'tanggal' => today()->toDateString(),
            'catatan' => 'Pertemuan uji perwalian',
            'dibuat_oleh' => $guru->user->id,
        ]);
    }
}
