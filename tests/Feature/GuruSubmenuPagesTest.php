<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\TestCase;

class GuruSubmenuPagesTest extends TestCase
{
    private User $guru;

    protected function setUp(): void
    {
        parent::setUp();

        $this->guru = new User([
            'id_user' => 2,
            'username' => 'guru_budi',
            'role' => 'guru',
            'is_active' => true,
            'wajib_ganti_password' => false,
        ]);
    }

    /**
     * Test halaman Jadwal Mengajar Guru dapat diakses dan merender grid mingguan.
     */
    public function test_jadwal_mengajar_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.jadwal'));

        $response->assertStatus(200);
        $response->assertSee('Jadwal Mengajar Guru');
        $response->assertSee('SENIN');
        $response->assertSee('SELASA');
        $response->assertSee('RABU');
        $response->assertSee('KAMIS');
        $response->assertSee('IPA Terpadu');
        $response->assertSee('Kelas VII-B');
    }

    /**
     * Test halaman Kelas & Mata Pelajaran dapat diakses dan merender 4 rombel.
     */
    public function test_kelas_mapel_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.kelas-mapel'));

        $response->assertStatus(200);
        $response->assertSee('Kelas &amp; Mata Pelajaran Diampu', false);
        $response->assertSee('Kelas VII-A');
        $response->assertSee('Kelas VII-B');
        $response->assertSee('Kelas VIII-A');
        $response->assertSee('Kelas VIII-B');
        $response->assertSee('Kelas Perwalian Anda');
    }

    public function test_absensi_siswa_rejects_a_guru_account_without_a_teacher_record_link(): void
    {
        $this->actingAs($this->guru)->get(route('guru.absensi'))->assertForbidden();
    }

    public function test_perwalian_siswa_rejects_an_unassigned_guru(): void
    {
        $this->actingAs($this->guru)->get(route('guru.perwalian.siswa'))->assertForbidden();
    }

    public function test_perwalian_absensi_rejects_an_unassigned_guru(): void
    {
        $this->actingAs($this->guru)->get(route('guru.perwalian.absensi'))->assertForbidden();
    }

    public function test_perwalian_catatan_placeholder_is_no_longer_routed(): void
    {
        $this->actingAs($this->guru)->get('/guru/perwalian/catatan')->assertNotFound();
    }

    /**
     * Test halaman Materi Pembelajaran Guru dapat diakses dan merender materi yang diampu.
     */
    public function test_guru_materi_page_renders_successfully(): void
    {
        $response = $this->actingAs($this->guru)->get(route('guru.materi'));

        $response->assertStatus(200);
        $response->assertSee('Materi &amp; Bahan Ajar Pembelajaran', false);
        $response->assertSee('Akademik &amp; Pembelajaran', false);
        $response->assertSee('Sistem Gerak pada Manusia &amp; Tumbuhan', false);
        $response->assertSee('Video Eksperimen: Pembuktian Fotosintesis');
        $response->assertSee('Besaran, Satuan, dan Pengukuran Sains');
        $response->assertSee('Unggah Materi Baru');
    }
}
