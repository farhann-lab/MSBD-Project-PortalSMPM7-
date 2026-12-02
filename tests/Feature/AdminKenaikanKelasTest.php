<?php

namespace Tests\Feature;

use App\Models\Kelas;
use App\Models\KelasSiswa;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminKenaikanKelasTest extends TestCase
{
    private const TASM = '20832';

    private const TA_ASAL = 2083;

    private const TA_TUJUAN = 2084;

    private User $admin;

    private Kelas $kelas7;

    private Kelas $kelas8;

    private Kelas $kelas9;

    private array $kelasIds = [];

    private array $siswaIds = [];

    private int $logTerakhir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('role', 'admin')->where('is_active', true)->first()
            ?? User::create([
                'username' => 'admin_test_knk',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'is_active' => true,
                'wajib_ganti_password' => false,
                'is_admin_utama' => true,
            ]);

        $this->logTerakhir = (int) DB::table('siakad_log_aktivitas')->max('id');
        $this->kelas7 = $this->buatKelas(7);
        $this->kelas8 = $this->buatKelas(8);
        $this->kelas9 = $this->buatKelas(9);
    }

    protected function tearDown(): void
    {
        DB::table('t_naikkelas')->whereIn('id_siswa', $this->siswaIds)->delete();
        KelasSiswa::whereIn('id_siswa', $this->siswaIds)->delete();
        Siswa::whereIn('id', $this->siswaIds)->delete();
        Kelas::whereIn('id', $this->kelasIds)->delete();
        DB::table('siakad_log_aktivitas')
            ->where('id', '>', $this->logTerakhir)
            ->where('user_id', $this->admin->id)
            ->where('aksi', 'KENAIKAN_KELAS')
            ->where('entity_id', self::TA_TUJUAN)
            ->delete();

        parent::tearDown();
    }

    private function buatKelas(int $tingkat): Kelas
    {
        $kelas = Kelas::create(['nama' => 'Rombel Uji ' . $tingkat . ' ' . Str::random(6), 'tingkat' => $tingkat]);
        $this->kelasIds[] = $kelas->id;

        return $kelas;
    }

    private function buatSiswa(Kelas $kelas, string $nama, string $keputusan = 'Y'): Siswa
    {
        $siswa = Siswa::create(['nama' => $nama, 'stat_data' => 'A']);
        $this->siswaIds[] = $siswa->id;
        $siswa->penempatanKelas()->create(['id_kelas' => $kelas->id, 'ta' => self::TA_ASAL]);
        DB::table('t_naikkelas')->insert([
            'id_siswa' => $siswa->id,
            'ta' => self::TASM,
            'naik' => $keputusan,
            'catatan_wali' => '',
        ]);

        return $siswa;
    }

    private function payloadPratinjau(array $peta = []): array
    {
        return [
            'tasm_asal' => self::TASM,
            'ta_tujuan' => self::TA_TUJUAN,
            'peta_kelas' => $peta ?: [['kelas_asal' => $this->kelas7->id, 'kelas_tujuan' => $this->kelas8->id]],
        ];
    }

    public function test_admin_can_view_kenaikan_kelas_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.akademik.kenaikan', ['tasm' => self::TASM]))
            ->assertOk()
            ->assertSee('Pemetaan Rombel Kenaikan Kelas')
            ->assertSee('t_naikkelas')
            ->assertSee('Pilih Rombel Asal')
            ->assertSee('Pilih Rombel Tujuan')
            ->assertDontSee('Konfirmasi Eksekusi Kenaikan');
    }

    public function test_siswa_kelas_9_lulus_tidak_ditempatkan(): void
    {
        $lulusan = $this->buatSiswa($this->kelas9, 'Siswa Uji Lulus');

        $this->actingAs($this->admin)->get(route('admin.akademik.kenaikan', ['tasm' => self::TASM]))
            ->assertOk()
            ->assertSee($lulusan->nama)
            ->assertSee('Lulus, tidak ditempatkan');
    }

    public function test_eksekusi_requires_confirmation(): void
    {
        $siswa = $this->buatSiswa($this->kelas7, 'Siswa Uji Konfirmasi');
        $preview = $this->actingAs($this->admin)
            ->post(route('admin.akademik.kenaikan.pratinjau'), $this->payloadPratinjau())
            ->assertOk();

        $this->post(route('admin.akademik.kenaikan.commit'), [
            'token_pratinjau' => $preview->viewData('tokenPratinjau'),
        ])->assertSessionHasErrors('konfirmasi');
        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswa->id, 'ta' => self::TA_TUJUAN]);
    }

    public function test_eksekusi_penempatan_tersimpan_di_t_kelas_siswa(): void
    {
        $siswa = $this->buatSiswa($this->kelas7, 'Siswa Uji Naik');
        $lulusan = $this->buatSiswa($this->kelas9, 'Siswa Uji Kelas Akhir');
        $preview = $this->actingAs($this->admin)
            ->post(route('admin.akademik.kenaikan.pratinjau'), $this->payloadPratinjau())
            ->assertOk()
            ->assertSee('Hasil Pratinjau')
            ->assertSee('data-status="SIAP"', false)
            ->assertSee('Konfirmasi Eksekusi Kenaikan');

        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswa->id, 'ta' => self::TA_TUJUAN]);

        $this->post(route('admin.akademik.kenaikan.commit'), [
            'token_pratinjau' => $preview->viewData('tokenPratinjau'),
            'konfirmasi' => 1,
        ])->assertRedirect(route('admin.akademik.kenaikan', ['tasm' => self::TASM]))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('t_kelas_siswa', ['id_siswa' => $siswa->id, 'id_kelas' => $this->kelas8->id, 'ta' => self::TA_TUJUAN]);
        $this->assertDatabaseHas('t_kelas_siswa', ['id_siswa' => $siswa->id, 'id_kelas' => $this->kelas7->id, 'ta' => self::TA_ASAL]);
        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $lulusan->id, 'ta' => self::TA_TUJUAN]);
        $this->assertDatabaseHas('siakad_log_aktivitas', ['aksi' => 'KENAIKAN_KELAS', 'entity_type' => 't_kelas_siswa']);

        $this->post(route('admin.akademik.kenaikan.commit'), [
            'token_pratinjau' => $preview->viewData('tokenPratinjau'),
            'konfirmasi' => 1,
        ])->assertSessionHas('error', 'Pratinjau tidak berlaku. Jalankan pratinjau kembali.');
        $this->assertSame(1, KelasSiswa::where('id_siswa', $siswa->id)->where('ta', self::TA_TUJUAN)->count());
    }

    public function test_pratinjau_melaporkan_keempat_status_dari_prosedur(): void
    {
        $kelasBelumDipetakan = $this->buatKelas(7);
        $kelasTujuanHilang = $this->buatKelas(7);
        $siap = $this->buatSiswa($this->kelas7, 'Siswa Uji Siap');
        $belum = $this->buatSiswa($kelasBelumDipetakan, 'Siswa Uji Belum Dipetakan');
        $tujuanHilang = $this->buatSiswa($kelasTujuanHilang, 'Siswa Uji Tujuan Hilang');
        $sudah = $this->buatSiswa($this->kelas8, 'Siswa Uji Sudah Ditempatkan');
        $sudah->penempatanKelas()->create(['id_kelas' => $this->kelas9->id, 'ta' => self::TA_TUJUAN]);
        $tinggal = $this->buatSiswa($this->kelas7, 'Siswa Uji Tinggal Kelas', 'N');

        $response = $this->actingAs($this->admin)
            ->post(route('admin.akademik.kenaikan.pratinjau'), $this->payloadPratinjau([
                ['kelas_asal' => $this->kelas7->id, 'kelas_tujuan' => $this->kelas8->id],
                ['kelas_asal' => $kelasTujuanHilang->id, 'kelas_tujuan' => 2147483647],
                ['kelas_asal' => $this->kelas8->id, 'kelas_tujuan' => $this->kelas9->id],
            ]))->assertOk()
            ->assertDontSee('Eksekusi Kenaikan Kelas')
            ->assertSessionMissing('kenaikan.pratinjau');

        $status = collect($response->viewData('hasilPratinjau'))->pluck('status_pratinjau', 'id_siswa');
        foreach ([
            $siap->id => 'SIAP',
            $belum->id => 'BELUM_DIPETAKAN',
            $tujuanHilang->id => 'KELAS_TUJUAN_TIDAK_ADA',
            $sudah->id => 'SUDAH_DITEMPATKAN',
        ] as $idSiswa => $hasil) {
            $this->assertSame($hasil, $status[$idSiswa]);
            $response->assertSee('data-status="' . $hasil . '"', false);
        }
        $this->assertFalse($status->has($tinggal->id));
    }

    public function test_pratinjau_menampilkan_pesan_sqlstate_untuk_kelas_asal_duplikat(): void
    {
        $siswa = $this->buatSiswa($this->kelas7, 'Siswa Uji Peta Ganda');
        $peta = ['kelas_asal' => $this->kelas7->id, 'kelas_tujuan' => $this->kelas8->id];

        $this->actingAs($this->admin)
            ->post(route('admin.akademik.kenaikan.pratinjau'), $this->payloadPratinjau([$peta, $peta]))
            ->assertRedirect(route('admin.akademik.kenaikan', ['tasm' => self::TASM]))
            ->assertSessionHas('error', 'Ada kelas asal berulang dalam JSON peta')
            ->assertSessionMissing('kenaikan.pratinjau');

        $this->get(route('admin.akademik.kenaikan', ['tasm' => self::TASM]))
            ->assertOk()
            ->assertSee('Ada kelas asal berulang dalam JSON peta')
            ->assertViewHas('petaKelas', [$peta, $peta]);

        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswa->id, 'ta' => self::TA_TUJUAN]);
    }

    public function test_pratinjau_memvalidasi_semester_tahun_dan_tingkat_tujuan(): void
    {
        $this->actingAs($this->admin);
        $route = route('admin.akademik.kenaikan.pratinjau');

        $this->post($route, array_replace($this->payloadPratinjau(), ['tasm_asal' => '20831']))
            ->assertSessionHasErrors('tasm_asal');
        $this->post($route, array_replace($this->payloadPratinjau(), ['ta_tujuan' => self::TA_TUJUAN + 1]))
            ->assertSessionHasErrors('ta_tujuan');
        $this->post($route, $this->payloadPratinjau([['kelas_asal' => $this->kelas7->id, 'kelas_tujuan' => $this->kelas9->id]]))
            ->assertSessionHasErrors('peta_kelas');
    }

    public function test_commit_menolak_pratinjau_yang_datanya_sudah_berubah(): void
    {
        $siswa = $this->buatSiswa($this->kelas7, 'Siswa Uji Perubahan Setelah Pratinjau');
        $preview = $this->actingAs($this->admin)
            ->post(route('admin.akademik.kenaikan.pratinjau'), $this->payloadPratinjau())
            ->assertOk();

        $siswaBaru = $this->buatSiswa($this->kelas7, 'Siswa Uji Ditambahkan Setelah Pratinjau');
        $this->post(route('admin.akademik.kenaikan.commit'), [
            'token_pratinjau' => $preview->viewData('tokenPratinjau'),
            'konfirmasi' => 1,
        ])->assertSessionHas('error', 'Data penempatan berubah. Periksa hasil pratinjau terbaru sebelum melanjutkan.');

        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswa->id, 'ta' => self::TA_TUJUAN]);
        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswaBaru->id, 'ta' => self::TA_TUJUAN]);
    }

    public function test_prosedur_commit_menolak_seluruh_batch_jika_satu_siswa_sudah_ditempatkan(): void
    {
        $siswa = $this->buatSiswa($this->kelas7, 'Siswa Uji Penempatan Atomik');
        $sudah = $this->buatSiswa($this->kelas7, 'Siswa Uji Penempatan Bentrok');
        $sudah->penempatanKelas()->create(['id_kelas' => $this->kelas8->id, 'ta' => self::TA_TUJUAN]);
        $peta = json_encode($this->payloadPratinjau()['peta_kelas'], JSON_THROW_ON_ERROR);

        try {
            DB::statement('CALL sp_kenaikan_kelas_commit(?, ?, ?, ?)', [self::TASM, self::TA_TUJUAN, $peta, 1]);
            $this->fail('Prosedur seharusnya menolak batch karena ada penempatan pada tahun tujuan.');
        } catch (QueryException $e) {
            $this->assertSame('45000', $e->errorInfo[0]);
            $this->assertSame('Ada siswa belum dipetakan, tujuan tidak ada, atau sudah ditempatkan', $e->errorInfo[2]);
        }

        $this->assertDatabaseMissing('t_kelas_siswa', ['id_siswa' => $siswa->id, 'ta' => self::TA_TUJUAN]);
        $this->assertSame(1, KelasSiswa::where('id_siswa', $sudah->id)->where('ta', self::TA_TUJUAN)->count());
        $lock = DB::selectOne('SELECT IS_FREE_LOCK(?) AS bebas', ['siakad:penempatan:' . self::TA_TUJUAN]);
        $this->assertSame(1, (int) $lock->bebas);
    }
}
