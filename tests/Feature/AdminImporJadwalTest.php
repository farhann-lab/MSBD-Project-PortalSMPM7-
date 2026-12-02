<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\GuruMapel;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Tests\TestCase;

class AdminImporJadwalTest extends TestCase
{
    protected User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->adminUser = User::where('role', 'admin')->first()
            ?? User::create([
                'username' => 'admin_test_impor_jadwal',
                'password' => bcrypt('password123'),
                'role' => 'admin',
                'is_active' => true,
                'wajib_ganti_password' => false,
                'is_admin_utama' => true,
            ]);
    }

    public function test_admin_can_download_jadwal_template_xls(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.akademik.jadwal.template-impor'));

        $response->assertStatus(200);
        $this->assertStringContainsString('application/vnd.ms-excel', $response->headers->get('content-type'));
    }

    public function test_admin_can_upload_preview_and_commit_matrix_jadwal(): void
    {
        $guru = Guru::aktif()->first();
        $mapel = Mapel::first();
        $kelas = Kelas::first();
        $tasm = '20971';

        // Pastikan bersih sebelum test
        $gmIds = GuruMapel::where('tasm', $tasm)->pluck('id');
        Jadwal::whereIn('id_guru_mapel', $gmIds)->delete();
        GuruMapel::where('tasm', $tasm)->delete();

        // Buat file .xls matrix sementara
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Jadwal_Pagi');
        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'NAMA GURU');
        $sheet->setCellValue('C4', 'KODE GURU');
        $sheet->setCellValue('D4', 'MATA PELAJARAN');
        $sheet->setCellValue('E4', 'SENIN');
        $sheet->setCellValue('E5', 1);
        $sheet->setCellValue('F5', 2);

        $sheet->setCellValue('A6', 1);
        $sheet->setCellValue('B6', $guru->nama);
        $sheet->setCellValue('C6', $guru->nip ?? '');
        $sheet->setCellValue('D6', $mapel->nama);
        $sheet->setCellValue('E6', $kelas->nama); // Jam ke-1 (07:45-08:25)
        $sheet->setCellValue('F6', $kelas->nama); // Jam ke-2 (08:25-09:05) -> dipecah per jam pelajaran

        $tmpPath = sys_get_temp_dir() . '/test_impor_jadwal_' . uniqid() . '.xls';
        $writer = new Xls($spreadsheet);
        $writer->save($tmpPath);

        $uploadedFile = new UploadedFile($tmpPath, 'test_jadwal.xls', 'application/vnd.ms-excel', null, true);

        // 1. Upload
        $respUpload = $this->actingAs($this->adminUser)
            ->post(route('admin.akademik.jadwal.impor.upload'), [
                'tasm' => $tasm,
                'file_excel' => $uploadedFile,
            ]);

        $respUpload->assertRedirect();
        $redirectUrl = $respUpload->headers->get('Location');
        $this->assertStringContainsString('/preview', $redirectUrl);

        // 2. Preview
        $respPreview = $this->actingAs($this->adminUser)->get($redirectUrl);
        $respPreview->assertStatus(200);
        $respPreview->assertSee('Pratinjau Import Jadwal Pelajaran');
        $respPreview->assertSee('Konfirmasi Penugasan Mengajar Belum Terdaftar');

        // Extract token from URL
        preg_match('/impor\/([^\/]+)\/preview/', $redirectUrl, $matches);
        $token = $matches[1];

        // 3. Commit dengan buat_penugasan_otomatis = 1
        $respCommit = $this->actingAs($this->adminUser)
            ->post(route('admin.akademik.jadwal.impor.commit', $token), [
                'buat_penugasan_otomatis' => '1',
            ]);

        $respCommit->assertRedirect(route('admin.akademik.jadwal', ['tasm' => $tasm]));
        $respCommit->assertSessionHas('success');

        // Verifikasi 2 baris jadwal (dipecah per jam pelajaran) tersimpan
        $this->assertDatabaseHas('siakad_jadwal', [
            'tasm' => $tasm,
            'hari' => 'Senin',
            'jam_mulai' => '07:45:00',
            'jam_selesai' => '08:25:00',
        ]);
        $this->assertDatabaseHas('siakad_jadwal', [
            'tasm' => $tasm,
            'hari' => 'Senin',
            'jam_mulai' => '08:25:00',
            'jam_selesai' => '09:05:00',
        ]);

        // Cleanup
        @unlink($tmpPath);
        $gmIds = GuruMapel::where('tasm', $tasm)->pluck('id');
        Jadwal::whereIn('id_guru_mapel', $gmIds)->delete();
        GuruMapel::where('tasm', $tasm)->delete();
    }
}
