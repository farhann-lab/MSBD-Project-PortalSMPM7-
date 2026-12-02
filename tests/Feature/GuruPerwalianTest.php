<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\GuruMapel;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Pertemuan;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class GuruPerwalianTest extends TestCase
{
    use DatabaseTransactions;

    private User $wali;
    private User $pengampu;
    private Siswa $siswaA;
    private Siswa $siswaB;
    private Siswa $luar;
    private Pertemuan $sesi;
    private string $tasm;
    private string $sandiUji;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tasm = Tahun::getTasmAktif();
        $ta = substr($this->tasm, 0, 4);
        $kelas = Kelas::create(['nama' => 'Kelas Perwalian Regresi', 'tingkat' => 7]);
        $kelasLain = Kelas::create(['nama' => 'Kelas Pembanding Regresi', 'tingkat' => 7]);
        $guru = Guru::create(['nama' => 'Wali Regresi', 'stat_data' => 'A']);
        $guruLain = Guru::create(['nama' => 'Pengampu Mapel Lain', 'stat_data' => 'A']);
        $this->sandiUji = Str::password();
        $this->wali = User::create(['username' => 'wali_regresi', 'password' => bcrypt($this->sandiUji), 'role' => 'guru', 'id_guru' => $guru->id, 'is_active' => true]);
        $this->pengampu = User::create(['username' => 'pengampu_regresi', 'password' => bcrypt(Str::password()), 'role' => 'guru', 'id_guru' => $guruLain->id, 'is_active' => true]);

        $guru->waliKelas()->create(['id_kelas' => $kelas->id, 'tasm' => $this->tasm]);
        $guru->waliKelas()->create(['id_kelas' => $kelasLain->id, 'tasm' => '20182']);
        $this->siswaA = Siswa::create(['nama' => 'Siswa Binaan Regresi A', 'nis' => '99018401', 'jk' => 'L', 'stat_data' => 'A']);
        $this->siswaB = Siswa::create(['nama' => 'Siswa Binaan Regresi B', 'nis' => '99018402', 'jk' => 'P', 'stat_data' => 'A']);
        $this->luar = Siswa::create(['nama' => 'Siswa Pembanding Regresi', 'nis' => '99018403', 'jk' => 'L', 'stat_data' => 'A']);

        foreach ([$this->siswaA, $this->siswaB, $this->luar] as $siswa) {
            $siswa->penempatanKelas()->create(['ta' => $ta, 'id_kelas' => $kelas->id]);
        }
        $this->luar->penempatanKelas()->create(['ta' => $ta, 'id_kelas' => $kelasLain->id]);

        $mapel = Mapel::create(['nama' => 'Mapel Lain Regresi', 'kd_singkat' => 'WLQ', 'kelompok' => 'A', 'tambahan_sub' => 'NO', 'is_sikap' => '0']);
        $penugasan = GuruMapel::create(['id_guru' => $guruLain->id, 'id_mapel' => $mapel->id, 'id_kelas' => $kelas->id, 'tasm' => $this->tasm]);
        $jadwal = Jadwal::create(['id_guru_mapel' => $penugasan->id, 'tasm' => $this->tasm, 'hari' => 'Senin', 'jam_mulai' => '08:00', 'jam_selesai' => '09:00', 'aktif' => 1]);
        $this->sesi = Pertemuan::create(['jadwal_id' => $jadwal->id, 'tanggal' => '2026-11-09', 'sesi_ke' => 1, 'dibuat_oleh' => $this->pengampu->id]);
    }

    public function test_wali_only_sees_roster_and_details_for_the_selected_assignment(): void
    {
        $this->post(route('login.post'), ['username' => $this->wali->username, 'password' => $this->sandiUji])
            ->assertRedirect(route('dashboard.guru'));
        $this->get(route('dashboard.guru'))->assertOk()
            ->assertSee('Daftar Siswa Perwalian')->assertSee('Pemantauan Siswa Perwalian');
        $this->get(route('guru.perwalian.siswa'))
            ->assertOk()->assertSee($this->siswaA->nama)->assertSee($this->siswaB->nama)->assertDontSee($this->luar->nama);
        $this->get(route('guru.perwalian.siswa', ['q' => $this->siswaB->nis]))
            ->assertOk()->assertSee($this->siswaB->nama)->assertDontSee($this->siswaA->nama);
        $this->get(route('guru.perwalian.siswa.detail', $this->siswaA->id))->assertOk()->assertSee($this->siswaA->nama);
        $this->get(route('guru.perwalian.siswa.detail', $this->luar->id))->assertNotFound();
        $this->get(route('guru.perwalian.siswa', ['tasm' => '20182']))->assertOk()->assertSee('Belum ada siswa pada rombel perwalian ini.');
        $this->get(route('guru.perwalian.siswa', ['tasm' => '20192']))->assertForbidden();
    }

    public function test_monitor_reads_other_teachers_attendance_but_wali_cannot_change_it(): void
    {
        DB::table('siakad_absensi_siswa')->insert([
            ['pertemuan_id' => $this->sesi->id, 'id_siswa' => $this->siswaA->id, 'status' => 'H', 'diubah_oleh' => $this->pengampu->id],
            ['pertemuan_id' => $this->sesi->id, 'id_siswa' => $this->siswaB->id, 'status' => 'S', 'diubah_oleh' => $this->pengampu->id],
        ]);

        $this->actingAs($this->wali)->get(route('guru.perwalian.absensi'))
            ->assertOk()->assertSee($this->siswaA->nama)->assertSee($this->siswaB->nama)->assertDontSee($this->luar->nama)
            ->assertViewHas('rekap', fn ($rekap) => $rekap['persen'] == 50 && $rekap['sakit'] == 1 && $rekap['jumlah'] === 2);
        $this->get(route('guru.perwalian.absensi', ['tanggal_mulai' => '2026-11-10']))
            ->assertOk()->assertSee('Belum ada presensi tercatat');
        $this->get(route('guru.perwalian.siswa.detail', $this->siswaB->id))
            ->assertOk()->assertSee('Mapel Lain Regresi')->assertSee('Pengampu Mapel Lain')->assertSee('Sakit');
        $this->post(route('guru.absensi.simpan', $this->sesi->id), [
            'absensi' => [$this->siswaB->id => ['status' => 'I']],
        ])->assertForbidden();
        $this->assertDatabaseHas('siakad_absensi_siswa', ['pertemuan_id' => $this->sesi->id, 'id_siswa' => $this->siswaB->id, 'status' => 'S']);
    }
}
