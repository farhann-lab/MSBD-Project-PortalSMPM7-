<?php

namespace App\Http\Controllers;

use App\Models\AbsensiSiswa;
use App\Models\Jadwal;
use App\Models\Pertemuan;
use App\Models\Siswa;
use App\Models\Tahun;
use App\Support\RoleDatabase;
use App\Support\StoredProcedureError;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class GuruAbsensiController extends Controller
{
    /**
     * Tampilkan antarmuka pemilihan jadwal dan pembukaan sesi presensi (ABS-1 s.d. ABS-3).
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403, 'Akses khusus guru.');
        }

        $guru = $user->guru;
        $tasmAktif = Tahun::getTasmAktif();
        abort_unless($user->id_guru, 403, 'Akun ini belum terhubung ke data guru.');

        // 1. Ambil daftar jadwal mengajar guru pada periode semester aktif & kelompokkan per pertemuan (id_guru_mapel + hari)
        $rawJadwalList = Jadwal::with(['guruMapel.kelas', 'guruMapel.mapel'])
            ->where('tasm', $tasmAktif)
            ->where('aktif', 1)
            ->whereHas('guruMapel', function ($q) use ($user, $tasmAktif) {
                $q->where('id_guru', $user->id_guru)->where('tasm', $tasmAktif);
            })
            ->orderByRaw("FIELD(hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu')")
            ->orderBy('jam_mulai')
            ->get();

        $jadwalList = $rawJadwalList
            ->groupBy(fn ($j) => $j->id_guru_mapel . '|' . $j->hari)
            ->map(function ($group) {
                $rep = $group->first();
                $rep->setAttribute('jam_mulai_blok', $group->min('jam_mulai'));
                $rep->setAttribute('jam_selesai_blok', $group->max('jam_selesai'));
                $rep->setAttribute('jumlah_jp', $group->count());
                $rep->setAttribute('group_jadwal_ids', $group->pluck('id')->map(fn ($id) => (int) $id)->all());
                return $rep;
            })
            ->values();

        $selectedJadwalId = $request->get('jadwal_id');
        if (!$selectedJadwalId && $jadwalList->isNotEmpty()) {
            $selectedJadwalId = $jadwalList->first()->id;
        }

        $selectedJadwal = null;
        $daftarPertemuan = collect();
        $selectedPertemuan = null;
        $siswaRombel = collect();
        $absensiMap = [];

        if ($selectedJadwalId) {
            $selectedJadwal = $jadwalList->first(
                fn ($j) => in_array((int) $selectedJadwalId, $j->group_jadwal_ids ?? [$j->id], true)
            );

            if ($selectedJadwal) {
                $selectedJadwalId = $selectedJadwal->id;
                // Riwayat pertemuan pada jadwal ini (mencakup seluruh JP dalam blok hari yang sama)
                $daftarPertemuan = Pertemuan::with('absensiSiswa')
                    ->whereIn('jadwal_id', $selectedJadwal->group_jadwal_ids ?? [$selectedJadwal->id])
                    ->orderBy('tanggal', 'desc')
                    ->orderBy('sesi_ke', 'desc')
                    ->get();

                // Pilih pertemuan tertentu atau default ke pertemuan terbaru jika ada
                $selectedPertemuanId = $request->get('pertemuan_id');
                if ($selectedPertemuanId) {
                    $selectedPertemuan = $daftarPertemuan->firstWhere('id', $selectedPertemuanId);
                }

                // Ambil daftar siswa aktif yang terdaftar di rombel kelas jadwal ini pada tahun ajaran aktif
                $siswaRombel = $this->siswaJadwal($selectedJadwal)->orderBy('nama')->get(['id', 'nis', 'nama', 'jk']);

                // Peta absensi yang sudah tersimpan untuk pertemuan terpilih
                if ($selectedPertemuan) {
                    $absensiMap = AbsensiSiswa::where('pertemuan_id', $selectedPertemuan->id)
                        ->get()
                        ->keyBy('id_siswa');
                }
            }
        }

        // Tentukan status wali kelas untuk header layout
        $isWaliKelas = $user->isWaliKelas($tasmAktif);
        $waliKelasRecord = $isWaliKelas ? $guru->waliKelas()->where('tasm', $tasmAktif)->with('kelas')->first() : null;
        $kelasPerwalian = $waliKelasRecord ? ($waliKelasRecord->kelas->nama ?? '-') : '-';
        $rentangTanggal = Tahun::getRentangTanggalAktif();

        return view('pages.guru.absensi', compact(
            'guru',
            'tasmAktif',
            'rentangTanggal',
            'jadwalList',
            'selectedJadwalId',
            'selectedJadwal',
            'daftarPertemuan',
            'selectedPertemuan',
            'siswaRombel',
            'absensiMap',
            'isWaliKelas',
            'kelasPerwalian'
        ));
    }

    /**
     * Buka sesi pertemuan baru untuk jadwal tertentu (ABS-2, ABS-3).
     */
    public function bukaSesi(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $rentangTanggal = Tahun::getRentangTanggalAktif();

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:siakad_jadwal,id'],
            'tanggal'   => [
                'required',
                'date',
                'after_or_equal:' . $rentangTanggal['start'],
                'before_or_equal:' . $rentangTanggal['end'],
            ],
            'catatan'   => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.after_or_equal'  => "Tanggal pertemuan harus berada dalam rentang semester aktif ({$rentangTanggal['start']} s.d. {$rentangTanggal['end']}).",
            'tanggal.before_or_equal' => "Tanggal pertemuan harus berada dalam rentang semester aktif ({$rentangTanggal['start']} s.d. {$rentangTanggal['end']}).",
        ]);

        $jadwal = Jadwal::with('guruMapel')->findOrFail($validated['jadwal_id']);

        // Verifikasi kepemilikan jadwal (guru yang login harus pengampu jadwal)
        if (! $user->id_guru || $jadwal->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak berwenang membuka absensi untuk jadwal ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->with('error', 'Sesi hanya dapat dibuka untuk jadwal pada semester aktif.');
        }

        // Cegah duplikasi sesi pertemuan pada jadwal (blok hari & mapel-kelas) dan tanggal yang sama
        $groupIds = $this->groupJadwalIds($jadwal);
        $duplikat = Pertemuan::whereIn('jadwal_id', $groupIds)
            ->where('tanggal', $validated['tanggal'])
            ->exists();

        if ($duplikat) {
            return back()->withInput()->with('error', 'Sesi pertemuan untuk jadwal dan tanggal tersebut sudah pernah dibuat.');
        }

        // Hitung sesi_ke berikutnya untuk jadwal ini
        $sesiKeTerakhir = Pertemuan::whereIn('jadwal_id', $groupIds)->max('sesi_ke') ?? 0;
        $sesiKeBaru = $sesiKeTerakhir + 1;

        try {
            $pertemuan = Pertemuan::create([
                'jadwal_id'   => $jadwal->id,
                'tanggal'     => $validated['tanggal'],
                'sesi_ke'     => $sesiKeBaru,
                'catatan'     => $validated['catatan'] ?? null,
                'dibuat_oleh' => $user->id,
            ]);

            return redirect()->route('guru.absensi', [
                'jadwal_id' => $jadwal->id,
                'pertemuan_id' => $pertemuan->id,
            ])->with('success', "Sesi Pertemuan Ke-{$sesiKeBaru} berhasil dibuka. Silakan input status kehadiran siswa.");
        } catch (Throwable $e) {
            return back()->with('error', 'Gagal membuka sesi pertemuan: ' . $e->getMessage());
        }
    }

    /**
     * Edit tanggal atau catatan sesi pertemuan.
     */
    public function updatePertemuan(Request $request, $pertemuanId)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $pertemuan = Pertemuan::with('jadwal.guruMapel')->findOrFail($pertemuanId);
        $jadwal = $pertemuan->jadwal;

        if (! $user->id_guru || $jadwal?->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak berwenang mengubah sesi pertemuan ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->with('error', 'Pertemuan hanya dapat diubah untuk jadwal pada semester aktif.');
        }

        $rentangTanggal = Tahun::getRentangTanggalAktif();

        $validated = $request->validate([
            'tanggal' => [
                'required',
                'date',
                'after_or_equal:' . $rentangTanggal['start'],
                'before_or_equal:' . $rentangTanggal['end'],
            ],
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'tanggal.after_or_equal'  => "Tanggal pertemuan harus berada dalam rentang semester aktif ({$rentangTanggal['start']} s.d. {$rentangTanggal['end']}).",
            'tanggal.before_or_equal' => "Tanggal pertemuan harus berada dalam rentang semester aktif ({$rentangTanggal['start']} s.d. {$rentangTanggal['end']}).",
        ]);

        $duplikat = Pertemuan::whereIn('jadwal_id', $this->groupJadwalIds($jadwal))
            ->where('tanggal', $validated['tanggal'])
            ->where('id', '!=', $pertemuan->id)
            ->exists();

        if ($duplikat) {
            return back()->withInput()->with('error', 'Sesi pertemuan untuk jadwal dan tanggal tersebut sudah ada.');
        }

        $pertemuan->update([
            'tanggal' => $validated['tanggal'],
            'catatan' => $validated['catatan'] ?? null,
        ]);

        return redirect()->route('guru.absensi', [
            'jadwal_id'    => $jadwal->id,
            'pertemuan_id' => $pertemuan->id,
        ])->with('success', "Pertemuan Ke-{$pertemuan->sesi_ke} berhasil diperbarui.");
    }

    /**
     * Hapus sesi pertemuan (hanya jika belum ada data absensi siswa yang tersimpan).
     */
    public function destroyPertemuan($pertemuanId)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $pertemuan = Pertemuan::with('jadwal.guruMapel')->findOrFail($pertemuanId);
        $jadwal = $pertemuan->jadwal;

        if (! $user->id_guru || $jadwal?->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak berwenang menghapus sesi pertemuan ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->with('error', 'Pertemuan hanya dapat dihapus untuk jadwal pada semester aktif.');
        }

        if (AbsensiSiswa::where('pertemuan_id', $pertemuan->id)->exists()) {
            return back()->with('error', 'Pertemuan yang sudah memiliki data absensi siswa tidak dapat dihapus. Anda hanya dapat mengedit tanggal atau catatannya.');
        }

        $sesiKe = $pertemuan->sesi_ke;
        $jadwalId = $jadwal->id;
        $pertemuan->delete();

        return redirect()->route('guru.absensi', [
            'jadwal_id' => $jadwalId,
        ])->with('success', "Pertemuan Ke-{$sesiKe} berhasil dihapus.");
    }

    /**
     * Simpan status absensi rombel siswa pada sesi pertemuan (ABS-4 s.d. ABS-6, ABS-8).
     */
    public function simpanAbsensi(Request $request, $pertemuanId)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403);
        }

        $pertemuan = Pertemuan::with('jadwal.guruMapel')->findOrFail($pertemuanId);

        // Verifikasi kepemilikan sesi pertemuan
        $jadwal = $pertemuan->jadwal;
        if (! $user->id_guru || $jadwal?->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak memiliki hak akses untuk menginput absensi pada pertemuan ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->withInput()->with('error', 'Presensi hanya dapat disimpan untuk jadwal pada semester aktif.');
        }

        $validated = $request->validate([
            'absensi' => ['required', 'array'],
            'absensi.*.status' => ['required', 'in:H,S,I,A'],
            'absensi.*.keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'absensi.*.status.required' => 'Status kehadiran siswa wajib dipilih.',
            'absensi.*.status.in' => 'Status absensi harus bernilai Hadir (H), Sakit (S), Izin (I), atau Alpa (A).',
        ]);

        $absensiData = $validated['absensi'];
        $ids = array_keys($absensiData);
        foreach ($ids as $idSiswa) {
            if (! is_int($idSiswa) || $idSiswa < 1 || $idSiswa > 2147483647) {
                throw ValidationException::withMessages(['absensi' => 'Daftar presensi mengandung ID siswa yang tidak valid.']);
            }
        }

        // Periksa seluruh daftar sebelum SP pertama, termasuk formulir yang dibuka sebelum mutasi rombel.
        if ($this->siswaJadwal($jadwal)->whereKey($ids)->count() !== count($ids)) {
            return back()->withInput()->with('error', 'Ada siswa yang sudah tidak terdaftar pada rombel pertemuan. Muat ulang daftar siswa sebelum menyimpan.');
        }

        $tersimpan = AbsensiSiswa::where('pertemuan_id', $pertemuan->id)->whereIn('id_siswa', $ids)
            ->get(['id_siswa', 'status', 'keterangan'])->keyBy('id_siswa');
        $jumlahTersimpan = 0;
        $penulis = DB::connection(RoleDatabase::attendanceWriter());
        // SP memakai transaksi per siswa. Lewati baris yang tidak berubah agar koreksi tidak menyentuh siswa lain.
        try {
            foreach ($absensiData as $idSiswa => $item) {
                $lama = $tersimpan->get($idSiswa);
                $keterangan = $item['keterangan'] ?? null;
                if ($lama && $lama->status === $item['status'] && ($lama->keterangan === '' ? null : $lama->keterangan) === $keterangan) {
                    continue;
                }

                $penulis->statement('CALL sp_simpan_absensi_siswa(?, ?, ?, ?, ?)', [
                    $pertemuan->id,
                    $idSiswa,
                    $user->id,
                    $item['status'],
                    $keterangan,
                ]);
                $jumlahTersimpan++;
            }
        } catch (QueryException $e) {
            $pesan = StoredProcedureError::message($e, 'Presensi siswa gagal disimpan.', reportBindings: false);
            if ($jumlahTersimpan > 0) {
                $pesan = "{$jumlahTersimpan} presensi sudah tersimpan sebelum terjadi kendala. {$pesan}";
            }

            return back()->withInput()->with('error', $pesan);
        }

        return redirect()->route('guru.absensi', [
            'jadwal_id' => $pertemuan->jadwal_id,
            'pertemuan_id' => $pertemuan->id,
        ])->with('success', 'Presensi siswa pertemuan ke-' . $pertemuan->sesi_ke . ' berhasil disimpan.');
    }

    /**
     * Export rekapitulasi absensi siswa per jadwal ke file Excel (.xlsx).
     */
    public function exportExcel(Request $request)
    {
        $user = Auth::user();
        if (!$user || !$user->isGuru()) {
            abort(403, 'Akses khusus guru.');
        }

        $validated = $request->validate([
            'jadwal_id' => ['required', 'integer', 'exists:siakad_jadwal,id'],
        ]);

        $jadwal = Jadwal::with(['guruMapel.kelas', 'guruMapel.mapel', 'guruMapel.guru'])
            ->findOrFail($validated['jadwal_id']);

        if (! $user->id_guru || $jadwal->guruMapel?->id_guru != $user->id_guru) {
            abort(403, 'Anda tidak berwenang mengunduh rekapitulasi jadwal ini.');
        }

        if (! $this->jadwalAktif($jadwal)) {
            return back()->with('error', 'Rekapitulasi hanya tersedia untuk jadwal pada semester aktif.');
        }

        $siswaList = $this->siswaJadwal($jadwal)->orderBy('nama')->get(['id', 'nis', 'nama']);
        $pertemuanList = Pertemuan::whereIn('jadwal_id', $this->groupJadwalIds($jadwal))
            ->orderBy('tanggal', 'asc')
            ->orderBy('sesi_ke', 'asc')
            ->get();

        $absensiMap = [];
        if ($pertemuanList->isNotEmpty()) {
            $records = AbsensiSiswa::whereIn('pertemuan_id', $pertemuanList->pluck('id'))
                ->get(['pertemuan_id', 'id_siswa', 'status']);

            foreach ($records as $rec) {
                $absensiMap[$rec->id_siswa][$rec->pertemuan_id] = $rec->status;
            }
        }

        $namaKelas = $jadwal->guruMapel->kelas->nama ?? 'Kelas';
        $namaMapel = $jadwal->guruMapel->mapel->nama ?? 'Mapel';
        $namaGuru = $jadwal->guruMapel->guru->nama ?? ($user->guru->nama ?? '-');
        $tasm = $jadwal->tasm;
        $thAwal = (int) substr($tasm, 0, 4);
        $smt = substr($tasm, 4, 1) === '1' ? 'Ganjil' : 'Genap';
        $periodeLabel = "Semester {$smt} {$thAwal}/" . ($thAwal + 1);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Rekap Absensi');

        $jumlahPertemuan = $pertemuanList->count();
        // Kolom: A=No, B=NIS, C=Nama Siswa, D..=Pertemuan, lalu H, S, I, A, % Kehadiran
        $totalCols = 3 + $jumlahPertemuan + 5;
        $lastColLetter = Coordinate::stringFromColumnIndex($totalCols);

        // Header Informasi (Baris 1-5)
        $sheet->setCellValue('A1', 'REKAPITULASI PRESENSI SISWA');
        $sheet->mergeCells("A1:{$lastColLetter}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A2', 'SMP Muhammadiyah 7 Medan');
        $sheet->mergeCells("A2:{$lastColLetter}2");
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11);
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A3', "Mata Pelajaran: {$namaMapel}  |  Kelas: {$namaKelas}");
        $sheet->mergeCells("A3:{$lastColLetter}3");
        $sheet->setCellValue('A4', "Guru Pengampu: {$namaGuru}  |  Periode: {$periodeLabel}");
        $sheet->mergeCells("A4:{$lastColLetter}4");
        $sheet->getStyle('A3:A4')->getFont()->setSize(10);

        // Header Tabel (Baris 6-7)
        $headerRow1 = 6;
        $headerRow2 = 7;

        $sheet->setCellValue("A{$headerRow1}", 'No');
        $sheet->mergeCells("A{$headerRow1}:A{$headerRow2}");
        $sheet->setCellValue("B{$headerRow1}", 'NIS');
        $sheet->mergeCells("B{$headerRow1}:B{$headerRow2}");
        $sheet->setCellValue("C{$headerRow1}", 'Nama Siswa');
        $sheet->mergeCells("C{$headerRow1}:C{$headerRow2}");

        $colIdx = 4;
        foreach ($pertemuanList as $index => $pertemuan) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue("{$colLetter}{$headerRow1}", 'P' . ($index + 1));
            $tgl = $pertemuan->tanggal ? \Carbon\Carbon::parse($pertemuan->tanggal)->format('d/m') : '-';
            $sheet->setCellValue("{$colLetter}{$headerRow2}", $tgl);
            $colIdx++;
        }

        $rekapHeaders = ['H', 'S', 'I', 'A', '% Hadir'];
        foreach ($rekapHeaders as $label) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet->setCellValue("{$colLetter}{$headerRow1}", $label);
            $sheet->mergeCells("{$colLetter}{$headerRow1}:{$colLetter}{$headerRow2}");
            $colIdx++;
        }

        // Styling Header Tabel
        $headerRange = "A{$headerRow1}:{$lastColLetter}{$headerRow2}";
        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '14532D']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);

        // Isi Data Siswa
        $rowNum = 8;
        $statusColors = [
            'S' => ['fill' => 'FEF3C7', 'font' => '92400E'],
            'I' => ['fill' => 'DBEAFE', 'font' => '1E40AF'],
            'A' => ['fill' => 'FFE4E6', 'font' => '9F1239'],
        ];

        foreach ($siswaList as $no => $siswa) {
            $sheet->setCellValue("A{$rowNum}", $no + 1);
            $sheet->setCellValue("B{$rowNum}", $siswa->nis ?? '-');
            $sheet->setCellValue("C{$rowNum}", $siswa->nama);

            // Zebra striping
            if ($no % 2 === 1) {
                $sheet->getStyle("A{$rowNum}:{$lastColLetter}{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()->setRGB('F8FAFC');
            }

            $cIdx = 4;
            $countH = 0;
            $countS = 0;
            $countI = 0;
            $countA = 0;

            foreach ($pertemuanList as $pertemuan) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx);
                $status = $absensiMap[$siswa->id][$pertemuan->id] ?? '-';
                $sheet->setCellValue("{$colLetter}{$rowNum}", $status);
                $sheet->getStyle("{$colLetter}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                if ($status === 'H') {
                    $countH++;
                } elseif ($status === 'S') {
                    $countS++;
                } elseif ($status === 'I') {
                    $countI++;
                } elseif ($status === 'A') {
                    $countA++;
                }

                if (isset($statusColors[$status])) {
                    $sheet->getStyle("{$colLetter}{$rowNum}")->applyFromArray([
                        'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $statusColors[$status]['fill']]],
                        'font' => ['bold' => true, 'color' => ['rgb' => $statusColors[$status]['font']]],
                    ]);
                }

                $cIdx++;
            }

            $persen = $jumlahPertemuan > 0 ? round(($countH / $jumlahPertemuan) * 100) . '%' : '0%';
            $rekapValues = [$countH, $countS, $countI, $countA, $persen];
            foreach ($rekapValues as $val) {
                $colLetter = Coordinate::stringFromColumnIndex($cIdx);
                $sheet->setCellValue("{$colLetter}{$rowNum}", $val);
                $sheet->getStyle("{$colLetter}{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $cIdx++;
            }

            $sheet->getStyle("A{$rowNum}:B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum++;
        }

        // Border seluruh tabel data
        $lastDataRow = max(8, $rowNum - 1);
        $sheet->getStyle("A{$headerRow1}:{$lastColLetter}{$lastDataRow}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)
            ->getColor()->setRGB('CBD5E1');

        // Keterangan di bawah tabel
        $ketRow = $lastDataRow + 2;
        $sheet->setCellValue("A{$ketRow}", 'Keterangan: H = Hadir, S = Sakit, I = Izin, A = Alpa');
        $sheet->getStyle("A{$ketRow}")->getFont()->setItalic(true)->setSize(9);

        // Auto-size kolom & Freeze pane
        for ($i = 1; $i <= $totalCols; $i++) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i))->setAutoSize(true);
        }
        $sheet->freezePane('D8');

        $safeKelas = preg_replace('/[^A-Za-z0-9\-_]/', '_', $namaKelas);
        $safeMapel = preg_replace('/[^A-Za-z0-9\-_]/', '_', $namaMapel);
        $fileName = "Rekap_Absensi_{$safeKelas}_{$safeMapel}_{$tasm}.xlsx";

        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function siswaJadwal(Jadwal $jadwal): Builder
    {
        return Siswa::on(DB::getDefaultConnection())
            ->rombelTerakhir($jadwal->guruMapel->id_kelas, substr($jadwal->tasm, 0, 4))
            ->where('stat_data', 'A');
    }

    private function jadwalAktif(Jadwal $jadwal): bool
    {
        return $jadwal->aktif && $jadwal->tasm === $jadwal->guruMapel->tasm && $jadwal->tasm === Tahun::getTasmAktif();
    }

    /**
     * Ambil seluruh ID jadwal dalam satu blok pertemuan (tasm, id_guru_mapel, dan hari yang sama).
     */
    private function groupJadwalIds(Jadwal $jadwal): array
    {
        return Jadwal::where('tasm', $jadwal->tasm)
            ->where('id_guru_mapel', $jadwal->id_guru_mapel)
            ->where('hari', $jadwal->hari)
            ->where('aktif', 1)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all() ?: [(int) $jadwal->id];
    }
}
