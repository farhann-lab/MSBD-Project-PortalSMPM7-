<?php

namespace Tests\Unit;

use App\Support\KenaikanKelasPratinjau;
use PHPUnit\Framework\TestCase;

class KenaikanKelasPratinjauTest extends TestCase
{
    public function test_eksekusi_memerlukan_pratinjau_non_kosong_dan_semua_siswa_siap(): void
    {
        $siap = $this->baris(1, 10, 20);

        $this->assertFalse((new KenaikanKelasPratinjau([]))->siap());
        $this->assertTrue((new KenaikanKelasPratinjau([$siap]))->siap());

        foreach (['BELUM_DIPETAKAN', 'KELAS_TUJUAN_TIDAK_ADA', 'SUDAH_DITEMPATKAN'] as $status) {
            $this->assertFalse((new KenaikanKelasPratinjau([$siap, $this->baris(2, 10, null, $status)]))->siap());
        }
    }

    public function test_fingerprint_melacak_peserta_tujuan_dan_status_tanpa_dipengaruhi_urutan(): void
    {
        $pertama = $this->baris(1, 10, 20);
        $kedua = $this->baris(2, 11, 21);
        $fingerprint = (new KenaikanKelasPratinjau([$pertama, $kedua]))->fingerprint();

        $this->assertSame($fingerprint, (new KenaikanKelasPratinjau([$kedua, $pertama]))->fingerprint());
        $this->assertNotSame($fingerprint, (new KenaikanKelasPratinjau([$pertama]))->fingerprint());
        $this->assertNotSame($fingerprint, (new KenaikanKelasPratinjau([$pertama, $this->baris(2, 11, 22)]))->fingerprint());
        $this->assertNotSame($fingerprint, (new KenaikanKelasPratinjau([
            $pertama, $this->baris(2, 11, 21, 'SUDAH_DITEMPATKAN'),
        ]))->fingerprint());
    }

    private function baris(int $siswa, int $asal, ?int $tujuan, string $status = 'SIAP'): object
    {
        return (object) [
            'id_siswa' => $siswa,
            'kelas_asal' => $asal,
            'kelas_tujuan' => $tujuan,
            'status_pratinjau' => $status,
        ];
    }
}
