<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Models\GuruMapel;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Tahun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xls;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminImporJadwalController extends Controller
{
    /**
     * Definisi slot jam pelajaran Pagi & Siang.
     */
    private const SLOT_WAKTU = [
        'pagi' => [
            'default' => [
                1 => ['07:45', '08:25'],
                2 => ['08:25', '09:05'],
                3 => ['09:45', '10:25'],
                4 => ['10:25', '11:05'],
                5 => ['11:05', '11:45'],
            ],
        ],
        'siang' => [
            'default' => [
                1 => ['13:10', '13:40'],
                2 => ['13:40', '14:10'],
                3 => ['14:10', '14:40'],
                4 => ['14:40', '15:10'],
                5 => ['15:10', '15:40'],
                6 => ['15:40', '16:10'],
                7 => ['16:45', '17:15'],
                8 => ['17:15', '17:45'],
            ],
            'Jumat' => [
                1 => ['13:40', '14:10'],
                2 => ['14:10', '14:40'],
                3 => ['14:40', '15:10'],
                4 => ['15:10', '15:40'],
                5 => ['15:40', '16:10'],
                6 => ['16:45', '17:15'],
                7 => ['17:15', '17:45'],
            ],
        ],
    ];

    /**
     * Download template resmi Excel Jadwal (.xls) format Matrix Pagi & Siang.
     */
    public function downloadTemplate(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();

        $kelasList = Kelas::orderBy('tingkat')->orderBy('nama')->get();
        $guruList = Guru::aktif()->orderBy('nama')->get();
        $mapelList = Mapel::orderBy('nama')->get();

        // Mapping Kode Huruf (A, B, C, ...) ke Kelas
        $kodeKelasMap = [];
        $letters = range('A', 'Z');
        foreach ($kelasList as $idx => $kls) {
            $kode = $letters[$idx] ?? ('K' . ($idx + 1));
            $kodeKelasMap[] = [
                'kode' => $kode,
                'id' => $kls->id,
                'nama' => $kls->nama,
                'tingkat' => $kls->tingkat,
            ];
        }

        // Ambil penugasan guru mapel aktif agar kolom Mata Pelajaran otomatis terisi di template
        $tasmAktif = Tahun::getTasmAktif();
        $penugasanByGuru = GuruMapel::with('mapel')
            ->where('tasm', $tasmAktif)
            ->get()
            ->groupBy('id_guru')
            ->map(fn($items) => $items->pluck('mapel')->filter()->unique('id')->values());

        // ─── SHEET 1: Jadwal_Pagi ──────────────────────────────────────────────
        $sheetPagi = $spreadsheet->getActiveSheet();
        $sheetPagi->setTitle('Jadwal_Pagi');
        $this->buildMatrixSheet($sheetPagi, 'pagi', $guruList, $penugasanByGuru);

        // ─── SHEET 2: Jadwal_Siang ─────────────────────────────────────────────
        $sheetSiang = $spreadsheet->createSheet();
        $sheetSiang->setTitle('Jadwal_Siang');
        $this->buildMatrixSheet($sheetSiang, 'siang', $guruList, $penugasanByGuru);

        // ─── SHEET 3: Referensi_Data ───────────────────────────────────────────
        $sheetRef = $spreadsheet->createSheet();
        $sheetRef->setTitle('Referensi_Data');
        $this->buildReferenceSheet($sheetRef, $kodeKelasMap, $guruList, $mapelList);

        $spreadsheet->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xls($spreadsheet);
            $writer->save('php://output');
        }, 'template_impor_jadwal_smpm7.xls', [
            'Content-Type' => 'application/vnd.ms-excel',
        ]);
    }

    /**
     * Helper membangun sheet Matrix (Pagi / Siang).
     */
    private function buildMatrixSheet($sheet, string $shift, $guruList, $penugasanByGuru): void
    {
        $isPagi = $shift === 'pagi';
        $hariSlots = $isPagi
            ? ['Senin' => 5, 'Selasa' => 5, 'Rabu' => 5, 'Kamis' => 5, 'Jumat' => 5, 'Sabtu' => 5]
            : ['Senin' => 8, 'Selasa' => 8, 'Rabu' => 8, 'Kamis' => 8, 'Jumat' => 7, 'Sabtu' => 6];

        // Title
        $sheet->setCellValue('A1', 'JADWAL PEMBELAJARAN (' . strtoupper($shift) . ')');
        $sheet->setCellValue('A2', 'SMP MUHAMMADIYAH 7 MEDAN');
        $sheet->setCellValue('A3', 'Aturan Pengisian Kelas: Isi sel jam dengan Kode Huruf (A, B, C) ATAU Angka Singkat (71 = VII-1, 72 = VII-2, 81 = VIII-1, 91 = IX-1) sesuai sheet Referensi_Data.');
        $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
        $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9);

        // Header Row 4 & 5
        $sheet->setCellValue('A4', 'NO');
        $sheet->setCellValue('B4', 'NAMA GURU');
        $sheet->setCellValue('C4', 'KODE GURU');
        $sheet->setCellValue('D4', 'MATA PELAJARAN');
        $sheet->mergeCells('A4:A5');
        $sheet->mergeCells('B4:B5');
        $sheet->mergeCells('C4:C5');
        $sheet->mergeCells('D4:D5');

        $colIdx = 5; // E
        foreach ($hariSlots as $hari => $maxSlot) {
            $startCol = Coordinate::stringFromColumnIndex($colIdx);
            $endCol = Coordinate::stringFromColumnIndex($colIdx + $maxSlot - 1);
            $sheet->setCellValue($startCol . '4', strtoupper($hari));
            $sheet->mergeCells("{$startCol}4:{$endCol}4");

            for ($s = 1; $s <= $maxSlot; $s++) {
                $c = Coordinate::stringFromColumnIndex($colIdx);
                $sheet->setCellValue($c . '5', $s);
                $sheet->getColumnDimension($c)->setWidth(4.5);
                $colIdx++;
            }
        }

        $lastCol = Coordinate::stringFromColumnIndex($colIdx - 1);

        // Styling Header
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B4332']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CCCCCC']]],
        ];
        $sheet->getStyle("A4:{$lastCol}5")->applyFromArray($headerStyle);

        $sheet->getColumnDimension('A')->setWidth(5);
        $sheet->getColumnDimension('B')->setWidth(32);
        $sheet->getColumnDimension('C')->setWidth(12);
        $sheet->getColumnDimension('D')->setWidth(24);

        // Pre-fill daftar guru aktif beserta mata pelajaran yang diampu secara otomatis
        $row = 6;
        foreach ($guruList as $idx => $guru) {
            $mapelsGuru = $penugasanByGuru->get($guru->id, collect());
            if ($mapelsGuru->isEmpty()) {
                $sheet->setCellValue("A{$row}", $idx + 1);
                $sheet->setCellValue("B{$row}", $guru->nama);
                $sheet->setCellValue("C{$row}", $guru->nip ?? '');
                $sheet->setCellValue("D{$row}", '');
                $row++;
            } else {
                foreach ($mapelsGuru as $mIdx => $mapel) {
                    $sheet->setCellValue("A{$row}", $mIdx === 0 ? ($idx + 1) : '');
                    $sheet->setCellValue("B{$row}", $mIdx === 0 ? $guru->nama : '');
                    $sheet->setCellValue("C{$row}", $mIdx === 0 ? ($guru->nip ?? '') : '');
                    $sheet->setCellValue("D{$row}", $mapel->nama);
                    $row++;
                }
            }
        }

        $lastRow = max($row - 1, 10);
        $sheet->getStyle("A6:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DDDDDD']]],
        ]);
        $sheet->getStyle("E6:{$lastCol}{$lastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    /**
     * Helper membangun sheet Referensi_Data.
     */
    private function buildReferenceSheet($sheet, array $kodeKelasMap, $guruList, $mapelList): void
    {
        $sheet->setCellValue('A1', 'REFERENSI DATA SIAKAD (JANGAN UBAH NAMA SHEET INI)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(11);

        // Tabel 1: Kode Kelas -> Nama Kelas (Kolom A-C)
        $sheet->setCellValue('A3', 'KODE KELAS');
        $sheet->setCellValue('B3', 'NAMA KELAS');
        $sheet->setCellValue('C3', 'TINGKAT');
        $sheet->getStyle('A3:C3')->getFont()->setBold(true);

        $r = 4;
        foreach ($kodeKelasMap as $item) {
            $sheet->setCellValue("A{$r}", $item['kode']);
            $sheet->setCellValue("B{$r}", $item['nama']);
            $sheet->setCellValue("C{$r}", $item['tingkat']);
            $r++;
        }

        // Tabel 2: Daftar Mapel (Kolom E-F)
        $sheet->setCellValue('E3', 'KODE MAPEL');
        $sheet->setCellValue('F3', 'NAMA MATA PELAJARAN');
        $sheet->getStyle('E3:F3')->getFont()->setBold(true);

        $r = 4;
        foreach ($mapelList as $m) {
            $sheet->setCellValue("E{$r}", $m->kd_singkat);
            $sheet->setCellValue("F{$r}", $m->nama);
            $r++;
        }

        // Tabel 3: Daftar Guru (Kolom H-I)
        $sheet->setCellValue('H3', 'NAMA GURU');
        $sheet->setCellValue('I3', 'NIP');
        $sheet->getStyle('H3:I3')->getFont()->setBold(true);

        $r = 4;
        foreach ($guruList as $g) {
            $sheet->setCellValue("H{$r}", $g->nama);
            $sheet->setCellValue("I{$r}", $g->nip ?? '-');
            $r++;
        }

        foreach (['A', 'B', 'C', 'E', 'F', 'H', 'I'] as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    /**
     * Upload & parse file Excel Matrix ke session staging, lalu arahkan ke halaman preview.
     */
    public function upload(Request $request): RedirectResponse
    {
        $request->validate([
            'tasm' => ['required', 'string', 'regex:/^[0-9]{4}[12]$/'],
            'file_excel' => ['required', 'file', 'mimes:xls,xlsx', 'max:5120'],
        ], [
            'tasm.required' => 'Pilih periode semester (TASM) tujuan.',
            'file_excel.required' => 'Pilih file Excel jadwal yang akan diunggah.',
            'file_excel.mimes' => 'Format file harus berupa Excel .xls atau .xlsx.',
            'file_excel.max' => 'Ukuran file maksimal 5 MB.',
        ]);

        $tasm = $request->input('tasm');
        $file = $request->file('file_excel');

        try {
            $spreadsheet = IOFactory::load($file->getRealPath());

            $kelasList = Kelas::all();
            $guruList = Guru::aktif()->get();
            $mapelList = Mapel::all();

            // Mapping Kode Kelas dari sheet Referensi_Data (jika ada)
            $kodeToKelas = [];
            $refSheet = $spreadsheet->getSheetByName('Referensi_Data');
            if ($refSheet) {
                $maxRefRow = $refSheet->getHighestRow();
                for ($r = 4; $r <= $maxRefRow; $r++) {
                    $kode = strtoupper(trim((string) $refSheet->getCell("A{$r}")->getValue()));
                    $namaKls = trim((string) $refSheet->getCell("B{$r}")->getValue());
                    if ($kode !== '' && $namaKls !== '') {
                        $foundKls = $kelasList->first(fn($k) => strcasecmp($k->nama, $namaKls) === 0);
                        if ($foundKls) {
                            $kodeToKelas[$kode] = $foundKls;
                        }
                    }
                }
            }

            if (empty($kodeToKelas)) {
                $letters = range('A', 'Z');
                foreach ($kelasList->sortBy('tingkat')->sortBy('nama')->values() as $idx => $kls) {
                    if (isset($letters[$idx])) {
                        $kodeToKelas[$letters[$idx]] = $kls;
                    }
                }
            }

            $existingPenugasan = GuruMapel::where('tasm', $tasm)->get();
            $existingJadwal = Jadwal::with('guruMapel')
                ->where('tasm', $tasm)
                ->where('aktif', 1)
                ->get();

            $parsedRows = [];
            $inFileTracker = [];

            foreach (['Jadwal_Pagi' => 'pagi', 'Jadwal_Siang' => 'siang'] as $sheetName => $shift) {
                $sheet = $spreadsheet->getSheetByName($sheetName);
                if (!$sheet) {
                    continue;
                }

                $this->parseMatrixSheet(
                    $sheet,
                    $shift,
                    $tasm,
                    $guruList,
                    $mapelList,
                    $kelasList,
                    $kodeToKelas,
                    $existingPenugasan,
                    $existingJadwal,
                    $inFileTracker,
                    $parsedRows
                );
            }

            if (empty($parsedRows)) {
                return back()->with('error', 'Tidak ada sel jadwal yang terisi pada sheet Jadwal_Pagi maupun Jadwal_Siang.');
            }

            $token = Str::random(24);
            session()->put("impor_jadwal_{$token}", [
                'tasm' => $tasm,
                'nama_file' => $file->getClientOriginalName(),
                'rows' => $parsedRows,
            ]);

            return redirect()->route('admin.akademik.jadwal.impor.preview', ['token' => $token]);
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membaca file Excel: ' . $e->getMessage());
        }
    }

    /**
     * Parsing satu sheet matrix (pagi/siang) menjadi baris-baris sesi per jam pelajaran.
     */
    private function parseMatrixSheet(
        $sheet,
        string $shift,
        string $tasm,
        $guruList,
        $mapelList,
        $kelasList,
        array $kodeToKelas,
        $existingPenugasan,
        $existingJadwal,
        array &$inFileTracker,
        array &$parsedRows
    ): void {
        $highestRow = $sheet->getHighestRow();
        $highestColIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());

        $colMap = [];
        $currentHari = '';
        for ($c = 5; $c <= $highestColIndex; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);
            $hariVal = trim((string) $sheet->getCell($colLetter . '4')->getValue());
            if ($hariVal !== '') {
                $currentHari = ucfirst(strtolower($hariVal));
                if ($currentHari === "Jum'at") {
                    $currentHari = 'Jumat';
                }
            }
            $slotVal = (int) trim((string) $sheet->getCell($colLetter . '5')->getValue());
            if ($currentHari !== '' && $slotVal > 0) {
                $colMap[$c] = [
                    'hari' => $currentHari,
                    'slot' => $slotVal,
                ];
            }
        }

        $lastGuruNama = '';
        $lastGuruKode = '';

        for ($r = 6; $r <= $highestRow; $r++) {
            $namaGuru = trim((string) $sheet->getCell("B{$r}")->getValue());
            $kodeGuru = trim((string) $sheet->getCell("C{$r}")->getValue());
            $namaMapel = trim((string) $sheet->getCell("D{$r}")->getValue());

            if ($namaGuru !== '') {
                $lastGuruNama = $namaGuru;
                $lastGuruKode = $kodeGuru;
            } elseif ($namaMapel !== '') {
                $namaGuru = $lastGuruNama;
                $kodeGuru = $lastGuruKode;
            } else {
                continue;
            }

            $hasAnySlot = false;
            foreach ($colMap as $c => $info) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $cellVal = trim((string) $sheet->getCell($colLetter . $r)->getValue());
                if ($cellVal !== '') {
                    $hasAnySlot = true;
                    break;
                }
            }
            if (!$hasAnySlot) {
                continue;
            }

            $guru = $guruList->first(function ($g) use ($namaGuru, $kodeGuru) {
                if ($kodeGuru !== '' && $g->nip && strcasecmp(trim($g->nip), $kodeGuru) === 0) {
                    return true;
                }
                return strcasecmp(trim($g->nama), $namaGuru) === 0;
            });

            $mapel = $mapelList->first(function ($m) use ($namaMapel) {
                return strcasecmp(trim($m->nama), $namaMapel) === 0
                    || strcasecmp(trim($m->kd_singkat), $namaMapel) === 0;
            });

            foreach ($colMap as $c => $info) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                $kodeKelasRaw = trim((string) $sheet->getCell($colLetter . $r)->getValue());
                if ($kodeKelasRaw === '') {
                    continue;
                }

                $hari = $info['hari'];
                $slot = $info['slot'];

                $waktuSlot = self::SLOT_WAKTU[$shift][$hari][$slot]
                    ?? self::SLOT_WAKTU[$shift]['default'][$slot]
                    ?? null;

                // Cari Kelas (by Kode Huruf, Nama Kelas langsung, atau normalisasi angka 71 -> VII-1)
                $kelas = $this->resolveKelas($kodeKelasRaw, $kodeToKelas, $kelasList);

                $status = 'valid';
                $pesan = 'Siap diimport';
                $idGuruMapel = null;

                if (!$guru) {
                    $status = 'error';
                    $pesan = "Guru '{$namaGuru}' tidak ditemukan di master guru aktif.";
                } elseif (!$mapel) {
                    $status = 'error';
                    $pesan = "Mata pelajaran '{$namaMapel}' tidak ditemukan di master mapel.";
                } elseif (!$kelas) {
                    $status = 'error';
                    $pesan = "Kode/Nama kelas '{$kodeKelasRaw}' tidak ditemukan.";
                } elseif (!$waktuSlot) {
                    $status = 'error';
                    $pesan = "Slot jam ke-{$slot} pada hari {$hari} ({$shift}) tidak valid.";
                } else {
                    [$jamMulai, $jamSelesai] = $waktuSlot;

                    $gm = $existingPenugasan->first(fn($p) =>
                        $p->id_guru == $guru->id
                        && $p->id_kelas == $kelas->id
                        && $p->id_mapel == $mapel->id
                    );

                    if ($gm) {
                        $idGuruMapel = $gm->id;
                    } else {
                        $status = 'butuh_penugasan';
                        $pesan = 'Penugasan guru belum terdaftar di periode ini.';
                    }

                    $bentrokGuruDb = $existingJadwal->first(fn($j) =>
                        $j->hari === $hari
                        && $j->guruMapel?->id_guru == $guru->id
                        && substr($j->jam_mulai, 0, 5) < $jamSelesai
                        && substr($j->jam_selesai, 0, 5) > $jamMulai
                    );

                    $bentrokKelasDb = $existingJadwal->first(fn($j) =>
                        $j->hari === $hari
                        && $j->guruMapel?->id_kelas == $kelas->id
                        && substr($j->jam_mulai, 0, 5) < $jamSelesai
                        && substr($j->jam_selesai, 0, 5) > $jamMulai
                    );

                    if ($bentrokGuruDb) {
                        $status = 'bentrok';
                        $pesan = "Bentrok Guru: {$guru->nama} sudah mengajar di jam {$jamMulai}-{$jamSelesai} ({$hari}).";
                    } elseif ($bentrokKelasDb) {
                        $status = 'bentrok';
                        $pesan = "Bentrok Kelas: {$kelas->nama} sudah terisi di jam {$jamMulai}-{$jamSelesai} ({$hari}).";
                    } else {
                        $keyGuru = "G_{$guru->id}_{$hari}_{$jamMulai}_{$jamSelesai}";
                        $keyKelas = "K_{$kelas->id}_{$hari}_{$jamMulai}_{$jamSelesai}";

                        if (isset($inFileTracker[$keyGuru])) {
                            $status = 'bentrok';
                            $pesan = "Bentrok di file Excel: Guru {$guru->nama} ganda pada {$hari} {$jamMulai}-{$jamSelesai}.";
                        } elseif (isset($inFileTracker[$keyKelas])) {
                            $status = 'bentrok';
                            $pesan = "Bentrok di file Excel: Kelas {$kelas->nama} ganda pada {$hari} {$jamMulai}-{$jamSelesai}.";
                        } else {
                            $inFileTracker[$keyGuru] = true;
                            $inFileTracker[$keyKelas] = true;
                        }
                    }
                }

                $parsedRows[] = [
                    'sheet' => ucfirst($shift),
                    'baris' => $r,
                    'hari' => $hari,
                    'slot' => $slot,
                    'jam_mulai' => $waktuSlot[0] ?? '-',
                    'jam_selesai' => $waktuSlot[1] ?? '-',
                    'id_guru' => $guru?->id,
                    'nama_guru' => $guru?->nama ?? $namaGuru,
                    'id_mapel' => $mapel?->id,
                    'nama_mapel' => $mapel?->nama ?? $namaMapel,
                    'id_kelas' => $kelas?->id,
                    'nama_kelas' => $kelas?->nama ?? $kodeKelasRaw,
                    'id_guru_mapel' => $idGuruMapel,
                    'status' => $status,
                    'pesan' => $pesan,
                ];
            }
        }
    }

    /**
     * Tampilkan halaman preview hasil parsing & konfirmasi penugasan otomatis.
     */
    public function preview(Request $request, string $token): View|RedirectResponse
    {
        $data = session()->get("impor_jadwal_{$token}");
        if (!$data) {
            return redirect()->route('admin.akademik.jadwal')
                ->with('error', 'Sesi pratinjau import jadwal sudah kedaluwarsa atau tidak ditemukan.');
        }

        $rows = collect($data['rows']);
        $summary = [
            'total' => $rows->count(),
            'valid' => $rows->where('status', 'valid')->count(),
            'butuh_penugasan' => $rows->where('status', 'butuh_penugasan')->count(),
            'bentrok' => $rows->where('status', 'bentrok')->count(),
            'error' => $rows->where('status', 'error')->count(),
        ];

        return view('pages.admin.akademik.jadwal_impor_preview', [
            'token' => $token,
            'tasm' => $data['tasm'],
            'namaFile' => $data['nama_file'],
            'rows' => $rows,
            'summary' => $summary,
        ]);
    }

    /**
     * Eksekusi commit jadwal valid ke siakad_jadwal.
     */
    public function commit(Request $request, string $token): RedirectResponse
    {
        $data = session()->get("impor_jadwal_{$token}");
        if (!$data) {
            return redirect()->route('admin.akademik.jadwal')
                ->with('error', 'Sesi import jadwal sudah kedaluwarsa.');
        }

        $tasm = $data['tasm'];
        $rows = $data['rows'];
        $buatPenugasanOtomatis = $request->boolean('buat_penugasan_otomatis');

        $inserted = 0;
        $skippedMessages = [];

        DB::beginTransaction();
        try {
            foreach ($rows as $row) {
                if (in_array($row['status'], ['bentrok', 'error'])) {
                    $skippedMessages[] = "Baris {$row['baris']} ({$row['hari']} jam ke-{$row['slot']}): {$row['pesan']}";
                    continue;
                }

                $idGuruMapel = $row['id_guru_mapel'];

                if ($row['status'] === 'butuh_penugasan') {
                    if (!$buatPenugasanOtomatis) {
                        $skippedMessages[] = "Baris {$row['baris']} ({$row['nama_guru']} - {$row['nama_kelas']}): Ditolak karena penugasan guru belum terdaftar.";
                        continue;
                    }

                    $gm = GuruMapel::firstOrCreate([
                        'tasm' => $tasm,
                        'id_guru' => $row['id_guru'],
                        'id_kelas' => $row['id_kelas'],
                        'id_mapel' => $row['id_mapel'],
                    ]);
                    $idGuruMapel = $gm->id;
                }

                try {
                    Jadwal::create([
                        'id_guru_mapel' => $idGuruMapel,
                        'tasm' => $tasm,
                        'hari' => $row['hari'],
                        'jam_mulai' => $row['jam_mulai'],
                        'jam_selesai' => $row['jam_selesai'],
                        'aktif' => 1,
                    ]);
                    $inserted++;
                } catch (\Throwable $e) {
                    $skippedMessages[] = "Baris {$row['baris']} ({$row['hari']} {$row['jam_mulai']}): Dilewati karena bentrok/constraint database.";
                }
            }

            DB::commit();
            session()->forget("impor_jadwal_{$token}");

            $msg = "Import selesai! {$inserted} sesi jadwal berhasil ditambahkan ke periode {$tasm}.";
            if (!empty($skippedMessages)) {
                $msg .= ' (' . count($skippedMessages) . ' sesi dilewati).';
            }

            return redirect()->route('admin.akademik.jadwal', ['tasm' => $tasm])
                ->with('success', $msg)
                ->with('import_skipped', $skippedMessages);
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyimpan data import jadwal: ' . $e->getMessage());
        }
    }

    /**
     * Helper mencari & menormalisasi Kode/Nama Kelas (misal: 'A', '71' -> 'VII-1', '82' -> 'VIII-2', '91' -> 'IX-1').
     */
    private function resolveKelas(string $raw, array $kodeToKelas, $kelasList): ?Kelas
    {
        $clean = strtoupper(trim($raw));
        if ($clean === '') {
            return null;
        }

        // 1. Cek Kode Huruf di Referensi_Data (A, B, C, ...)
        if (isset($kodeToKelas[$clean])) {
            return $kodeToKelas[$clean];
        }

        // 2. Cek kecocokan nama persis
        $exact = $kelasList->first(fn($k) => strcasecmp(trim($k->nama), $raw) === 0);
        if ($exact) {
            return $exact;
        }

        // 3. Normalisasi angka biasa ke angka Romawi (misal: 71 / 7-1 -> VII-1, 82 -> VIII-2, 91 -> IX-1)
        $romawiMap = ['7' => 'VII', '8' => 'VIII', '9' => 'IX'];
        if (preg_match('/^([789])[\-\.\s]?(\d+)$/', $clean, $m)) {
            $prefixRomawi = $romawiMap[$m[1]] . '-' . $m[2];
            $matched = $kelasList->first(function ($k) use ($prefixRomawi) {
                $namaUpper = strtoupper(trim($k->nama));
                return $namaUpper === $prefixRomawi
                    || str_starts_with($namaUpper, $prefixRomawi . ' ');
            });
            if ($matched) {
                return $matched;
            }
        }

        // 4. Cek prefix nama kelas (misal input 'VII-1' cocok dengan 'VII-1 (Fullday)')
        return $kelasList->first(function ($k) use ($clean) {
            $namaUpper = strtoupper(trim($k->nama));
            return str_starts_with($namaUpper, $clean . ' ');
        });
    }
}
