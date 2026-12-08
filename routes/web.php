<?php

use App\Http\Controllers\Admin\AdminBeritaController;
use App\Http\Controllers\Admin\AdminEkstrakurikulerController;
use App\Http\Controllers\Admin\AdminFasilitasController;
use App\Http\Controllers\Admin\AdminGaleriController;
use App\Http\Controllers\Admin\AdminGuruController;
use App\Http\Controllers\Admin\AdminImporSiswaController;
use App\Http\Controllers\Admin\AdminKelasController;
use App\Http\Controllers\Admin\AdminMapelController;
use App\Http\Controllers\Admin\AdminPengumumanController;
use App\Http\Controllers\Admin\AdminPenugasanGuruController;
use App\Http\Controllers\Admin\AdminPrestasiPublikController;
use App\Http\Controllers\Admin\AdminSiswaController;
use App\Http\Controllers\Admin\AdminTahunAjaranController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\EkstrakurikulerPublikController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\GuruJadwalController;
use App\Http\Controllers\SiswaProfilController;
use App\Models\Berita;
use App\Models\Fasilitas;
use App\Models\Galeri;
use App\Models\Pengumuman;
use App\Models\PrestasiPublik;
use App\Models\PublikGuru;
use App\Models\PublikSiswa;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use App\Support\RoleDatabase;

/*
|--------------------------------------------------------------------------
| Web Routes — SIAKAD SMP Muhammadiyah 7 Medan
|--------------------------------------------------------------------------
*/

// ─── Dev / Debug Showcases ──────────────────────────────────────────────
Route::get('/layout-preview', function () {
    return view('pages.layout-preview');
})->name('layout.preview');

Route::get('/components-preview', function () {
    return view('pages.components-preview');
})->name('components.preview');

// ─── Beranda ─────────────────────────────────────────────────────────────
Route::get('/', [HomeController::class, 'index'])->name('home');

// ─── Profil Sekolah ──────────────────────────────────────────────────────
Route::prefix('profil')->group(function () {
    Route::get('/', function () {
        return view('pages.profile.index');
    })->name('profile.index');

    Route::get('/kepala-sekolah', function () {
        return view('pages.profile.principal');
    })->name('profile.principal');

    Route::get('/struktur', function () {
        return view('pages.profile.structure');
    })->name('profile.structure');

    Route::get('/fasilitas', function () {
        $dbFacilities = (RoleDatabase::enabled() ? Fasilitas::on('mysql_public')->from('v_publik_fasilitas') : Fasilitas::published())->orderByDesc('id')->get();
        if ($dbFacilities->isNotEmpty()) {
            $facilities = $dbFacilities->map(fn($item) => [
                'id'          => $item->id,
                'name'        => $item->nama,
                'description' => $item->deskripsi,
                'image'       => $item->image_url,
                'icon'        => 'building-office',
            ])->all();
        } else {
            $facilities = require database_path('dummy/facilities.php');
        }

        return view('pages.profile.facilities', compact('facilities'));
    })->name('profile.facilities');
});

// ─── Direktori Guru & Siswa ──────────────────────────────────────────────
Route::get('/guru', function () {
    $q     = trim(request('q', ''));
    $mapel = trim(request('mapel', ''));

    // Coba ambil dari Database View v_publik_guru
    $guruQuery = PublikGuru::query();
    if (!empty($q)) {
        $guruQuery->search($q);
    }
    if (!empty($mapel)) {
        $guruQuery->mapel($mapel);
    }
    $dbTeachers = $guruQuery->orderBy('nama')->paginate(16)->withQueryString();

    if ($dbTeachers->total() > 0) {
        $teachers = $dbTeachers->through(fn($item) => [
            'id'           => $item->id,
            'nama_lengkap' => $item->nama,
            'mapel'        => $item->mata_pelajaran ?: 'Tenaga Kependidikan',
            'jabatan'      => null,
        ]);

        // Daftar opsi mata pelajaran dari database view
        $allMapels = PublikGuru::whereNotNull('mata_pelajaran')
            ->where('mata_pelajaran', '!=', '')
            ->pluck('mata_pelajaran')
            ->flatMap(fn($str) => array_map('trim', explode(',', $str)))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->toArray();
        $mapelOptions = array_combine($allMapels, $allMapels);
        $totalCount   = $dbTeachers->total();
    } else {
        // Fallback jika database view kosong / kondisi pencarian khusus
        $allTeachers = require database_path('dummy/teachers_dummy.php');
        if ($q) {
            $allTeachers = array_values(array_filter($allTeachers, fn($t) =>
                stripos($t['nama_lengkap'], $q) !== false
            ));
        }
        if ($mapel) {
            $allTeachers = array_values(array_filter($allTeachers, fn($t) =>
                stripos($t['mapel'], $mapel) !== false
            ));
        }
        usort($allTeachers, fn($a, $b) => strcoll($a['nama_lengkap'], $b['nama_lengkap']));

        $allRaw       = require database_path('dummy/teachers_dummy.php');
        $mapelList    = collect($allRaw)->pluck('mapel')->filter()->unique()->sort()->values()->toArray();
        $mapelOptions = array_combine($mapelList, $mapelList);
        $teachers     = $allTeachers;
        $totalCount   = count($allTeachers);
    }

    return view('pages.directory.teachers', [
        'teachers'     => $teachers,
        'mapelOptions' => $mapelOptions,
        'totalCount'   => $totalCount,
    ]);
})->name('directory.teachers');

Route::get('/siswa', function () {
    $q     = trim(request('q', ''));
    $kelas = trim(request('kelas', ''));

    // Coba ambil dari Database View v_publik_siswa
    $siswaQuery = PublikSiswa::query();
    if (!empty($q)) {
        $siswaQuery->search($q);
    }
    if (!empty($kelas)) {
        $siswaQuery->kelas($kelas);
    }
    $dbStudents = $siswaQuery->orderBy('nama')->paginate(20)->withQueryString();

    if ($dbStudents->total() > 0) {
        $students = $dbStudents->through(fn($item) => [
            'id'           => $item->id,
            'nama_lengkap' => $item->nama,
            'kelas'        => $item->nama_kelas,
        ]);

        $kelasList = PublikSiswa::whereNotNull('nama_kelas')
            ->distinct()
            ->pluck('nama_kelas')
            ->sort()
            ->values()
            ->toArray();
        $kelasOptions = array_combine($kelasList, $kelasList);
        $totalCount   = $dbStudents->total();
    } else {
        // Fallback jika database view kosong / tidak ada hasil
        $allStudents = require database_path('dummy/students_dummy.php');
        if ($q) {
            $allStudents = array_values(array_filter($allStudents, fn($s) =>
                stripos($s['nama_lengkap'], $q) !== false
            ));
        }
        if ($kelas) {
            $allStudents = array_values(array_filter($allStudents, fn($s) =>
                $s['kelas'] === $kelas || stripos($s['kelas'], $kelas) === 0
            ));
        }
        usort($allStudents, fn($a, $b) => strcoll($a['nama_lengkap'], $b['nama_lengkap']));

        $allRaw       = require database_path('dummy/students_dummy.php');
        $kelasList    = collect($allRaw)->pluck('kelas')->unique()->sort()->values()->toArray();
        $kelasOptions = array_combine($kelasList, $kelasList);
        $students     = $allStudents;
        $totalCount   = count($allStudents);
    }

    return view('pages.directory.students', [
        'students'     => $students,
        'kelasOptions' => $kelasOptions,
        'totalCount'   => $totalCount,
    ]);
})->name('directory.students');

// ─── Kesiswaan ───────────────────────────────────────────────────────────
Route::prefix('kesiswaan')->group(function () {
    Route::get('/', function () {
        return redirect()->route('student-life.extracurriculars');
    });

    Route::get('/organisasi', function () {
        $organizations = require database_path('dummy/organizations.php');
        return view('pages.student-life.organizations', compact('organizations'));
    })->name('student-life.organizations');

    Route::get('/ekstrakurikuler', [EkstrakurikulerPublikController::class, 'index'])->name('student-life.extracurriculars');
    Route::get('/ekstrakurikuler/{ekskul}/gambar', [EkstrakurikulerPublikController::class, 'image'])
        ->whereNumber('ekskul')->name('student-life.extracurriculars.image');

    Route::get('/prestasi', function () {
        $dbAchievements = (RoleDatabase::enabled() ? PrestasiPublik::on('mysql_public')->from('v_publik_prestasi') : PrestasiPublik::published())->latest('tanggal')->get();
        if ($dbAchievements->isNotEmpty()) {
            $achievements = $dbAchievements->map(fn($item) => [
                'id'          => $item->id,
                'name'        => $item->judul,
                'jenis'       => 'Prestasi Siswa',
                'tingkat'     => $item->tingkat ?? 'Kota',
                'tahun'       => $item->tahun,
                'description' => $item->deskripsi,
                'image'       => $item->image_url,
            ])->all();
        } else {
            $achievements = require database_path('dummy/achievements.php');
        }

        return view('pages.student-life.achievements', compact('achievements'));
    })->name('student-life.achievements');
});

// ─── Galeri ──────────────────────────────────────────────────────────────
Route::get('/galeri', function () {
    $dbGaleri = RoleDatabase::enabled()
        ? collect() // handled using flat public view below
        : Galeri::published()->with('foto')->latest()->get();
    if (RoleDatabase::enabled()) {
        $gallery = \Illuminate\Support\Facades\DB::connection('mysql_public')
            ->table('v_publik_galeri')->orderBy('galeri_id')->orderBy('urutan')->get()
            ->map(fn ($f) => [
                'id' => $f->foto_id,
                'title' => $f->judul,
                'image' => asset('storage/'.$f->gambar_path),
                'category' => 'Dokumentasi',
                'date' => null, // view publik tidak menampilkan created_at
            ])->all();
    } elseif ($dbGaleri->isNotEmpty()) {
        $gallery = [];
        foreach ($dbGaleri as $g) {
            if ($g->foto->isNotEmpty()) {
                foreach ($g->foto as $f) {
                    $gallery[] = [
                        'id'       => $f->id,
                        'title'    => $g->judul,
                        'image'    => $f->image_url,
                        'category' => 'Dokumentasi',
                        'date'     => $g->created_at ? $g->created_at->translatedFormat('d F Y') : null,
                    ];
                }
            } else {
                $gallery[] = [
                    'id'       => $g->id,
                    'title'    => $g->judul,
                    'image'    => null,
                    'category' => 'Dokumentasi',
                    'date'     => $g->created_at ? $g->created_at->translatedFormat('d F Y') : null,
                ];
            }
        }
    } else {
        $gallery = require database_path('dummy/gallery.php');
    }

    return view('pages.gallery.index', compact('gallery'));
})->name('gallery.index');

// ─── Berita ──────────────────────────────────────────────────────────────
Route::get('/berita', function () {
    $dbNews = (RoleDatabase::enabled() ? Berita::on('mysql_public')->from('v_publik_berita') : Berita::published())->latest('published_at')->get();
    if ($dbNews->isNotEmpty()) {
        $news = $dbNews->map(fn($item) => [
            'id'       => $item->id,
            'title'    => $item->judul,
            'slug'     => $item->slug,
            'summary'  => $item->summary,
            'content'  => $item->isi,
            'image'    => $item->image_url,
            'date'     => $item->formatted_date,
            'category' => 'Berita Sekolah',
        ])->all();
    } else {
        $news = require database_path('dummy/news.php');
    }

    return view('pages.news.index', compact('news'));
})->name('news.index');

Route::get('/berita/{slug}', function (string $slug) {
    $dbArticle = (RoleDatabase::enabled() ? Berita::on('mysql_public')->from('v_publik_berita') : Berita::published())->where('slug', $slug)->first();
    if ($dbArticle) {
        $article = [
            'id'       => $dbArticle->id,
            'title'    => $dbArticle->judul,
            'slug'     => $dbArticle->slug,
            'summary'  => $dbArticle->summary,
            'content'  => $dbArticle->isi,
            'image'    => $dbArticle->image_url,
            'date'     => $dbArticle->formatted_date,
            'category' => 'Berita Sekolah',
        ];
    } else {
        $news    = require database_path('dummy/news.php');
        $article = collect($news)->firstWhere('slug', $slug);
    }

    if (!$article) {
        abort(404);
    }

    return view('pages.news.show', compact('article'));
})->name('news.show');

// ─── Pengumuman ──────────────────────────────────────────────────────────
Route::get('/pengumuman', function () {
    $dbAnnouncements = (RoleDatabase::enabled() ? Pengumuman::on('mysql_public')->from('v_publik_pengumuman') : Pengumuman::published())->latest('tanggal')->get();
    if ($dbAnnouncements->isNotEmpty()) {
        $announcements = $dbAnnouncements->map(fn($item) => [
            'id'        => $item->id,
            'title'     => $item->judul,
            'slug'      => $item->slug,
            'summary'   => $item->summary,
            'content'   => $item->isi,
            'date'      => $item->formatted_date,
            'tag'       => 'Pengumuman',
            'important' => false,
        ])->all();
    } else {
        $announcements = require database_path('dummy/announcements.php');
    }

    return view('pages.announcements.index', compact('announcements'));
})->name('announcements.index');

Route::get('/pengumuman/{slug}', function (string $slug) {
    // Cari dari database berdasarkan slug / format slug-id
    $dbItem = (RoleDatabase::enabled() ? Pengumuman::on('mysql_public')->from('v_publik_pengumuman') : Pengumuman::published())->get()->first(fn($p) => $p->slug === $slug);
    if ($dbItem) {
        $announcement = [
            'id'        => $dbItem->id,
            'title'     => $dbItem->judul,
            'slug'      => $dbItem->slug,
            'summary'   => $dbItem->summary,
            'content'   => $dbItem->isi,
            'date'      => $dbItem->formatted_date,
            'tag'       => 'Pengumuman',
            'important' => false,
        ];
    } else {
        $all          = require database_path('dummy/announcements.php');
        $announcement = collect($all)->firstWhere('slug', $slug);
    }

    if (!$announcement) {
        abort(404);
    }

    return view('pages.announcements.show', compact('announcement'));
})->name('announcements.show');

// ─── Autentikasi SIAKAD (AUTH-001 & AUTH-002) ────────────────────────────
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/ubah-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/ubah-password', [AuthController::class, 'updatePassword'])->name('password.change.update');

    // Protected Dashboard Placeholders (Dengan middleware force.password)
    Route::middleware(['force.password'])->group(function () {
        Route::middleware(['role:admin', 'db.role'])->group(function () {
        Route::get('/admin', [AdminDashboardController::class, 'index'])->name('dashboard.admin');

        // Manajemen Akun Admin — Khusus Hak Istimewa Admin Utama [ADMIN-AKN-001]
        Route::middleware(['admin.utama'])->prefix('admin/manajemen-admin')->name('admin.manajemen-admin.')->group(function () {
            Route::get('/', [AdminManagementController::class, 'index'])->name('index');
            Route::post('/', [AdminManagementController::class, 'store'])->name('store');
            Route::patch('/{admin}/toggle-status', [AdminManagementController::class, 'toggleStatus'])->name('toggle-status');
            Route::post('/{admin}/reset-password', [AdminManagementController::class, 'resetPassword'])->name('reset-password');
        });

        // Manajemen Konten Publik CMS Admin [CMS-PUB-001 & CMS-PUB-002]
        Route::prefix('admin/cms')->name('admin.cms.')->group(function () {
            Route::resource('berita', AdminBeritaController::class)->parameters(['berita' => 'berita'])->except(['show']);
            Route::resource('pengumuman', AdminPengumumanController::class)->except(['show']);
            Route::resource('fasilitas', AdminFasilitasController::class)->parameters(['fasilitas' => 'fasilitas'])->except(['show']);
            Route::resource('galeri', AdminGaleriController::class)->except(['show']);
            Route::delete('galeri/foto/{foto}', [AdminGaleriController::class, 'destroyFoto'])->name('galeri.destroy-foto');
            Route::resource('prestasi', AdminPrestasiPublikController::class)->parameters(['prestasi' => 'prestasi'])->except(['show']);
        });

        // Modul Data Master Admin (DESIGN.md 10.1 & 11)
        Route::prefix('admin/master')->name('admin.master.')->group(function () {
            // [MASTER-GRU-001] & [MASTER-AKN-002] Manajemen Data Guru & Status Keaktifan / Akun Satuan Guru
            Route::get('guru/{guru}/tinjau-nonaktif', [AdminGuruController::class, 'tinjauNonaktif'])->name('guru.tinjau-nonaktif');
            Route::patch('guru/{guru}/toggle-status', [AdminGuruController::class, 'toggleStatus'])->name('guru.toggle-status');
            Route::post('guru/{guru}/buat-akun', [AdminGuruController::class, 'buatAkun'])->name('guru.buat-akun');
            Route::post('guru/{guru}/reset-password', [AdminGuruController::class, 'resetPassword'])->name('guru.reset-password');
            Route::resource('guru', AdminGuruController::class)->except(['show']);

            // [MASTER-SIS-001], [MASTER-AKN-001], & [MASTER-AKN-002] Manajemen Data Siswa Lengkap, Akun Massal & Satuan
            Route::get('siswa/template-impor', [AdminImporSiswaController::class, 'downloadTemplate'])->name('siswa.template-impor');
            Route::post('siswa/impor/upload', [AdminImporSiswaController::class, 'upload'])->name('siswa.impor.upload');
            Route::get('siswa/impor/{impor}/preview', [AdminImporSiswaController::class, 'preview'])->name('siswa.impor.preview');
            Route::post('siswa/impor/{impor}/commit', [AdminImporSiswaController::class, 'commit'])->name('siswa.impor.commit');
            Route::delete('siswa/impor/{impor}/cancel', [AdminImporSiswaController::class, 'cancel'])->name('siswa.impor.cancel');
            Route::post('siswa/generate-akun-massal', [AdminSiswaController::class, 'generateAkunMassal'])->name('siswa.generate-akun-massal');
            Route::get('siswa/{siswa}/tinjau-nonaktif', [AdminSiswaController::class, 'tinjauNonaktif'])->name('siswa.tinjau-nonaktif');
            Route::post('siswa/{siswa}/buat-akun', [AdminSiswaController::class, 'buatAkun'])->name('siswa.buat-akun');
            Route::post('siswa/{siswa}/reset-password', [AdminSiswaController::class, 'resetPassword'])->name('siswa.reset-password');
            Route::resource('siswa', AdminSiswaController::class)->parameters(['siswa' => 'siswa'])->except(['show']);

            // [MASTER-AKD-001] Manajemen Kelas, Penempatan Siswa, & Penetapan Wali Kelas
            Route::get('kelas', [AdminKelasController::class, 'index'])->name('kelas.index');
            Route::post('kelas', [AdminKelasController::class, 'storeKelas'])->name('kelas.store');
            Route::put('kelas/{kelas}', [AdminKelasController::class, 'updateKelas'])->name('kelas.update');
            Route::delete('kelas/{kelas}', [AdminKelasController::class, 'destroyKelas'])->name('kelas.destroy');

            // Penempatan Siswa
            Route::post('penempatan-siswa', [AdminKelasController::class, 'storePenempatan'])->name('kelas.penempatan.store');
            Route::post('penempatan-siswa/pindah', [AdminKelasController::class, 'pindahRombel'])->name('kelas.penempatan.pindah');
            Route::delete('penempatan-siswa/{penempatan}', [AdminKelasController::class, 'destroyPenempatan'])->name('kelas.penempatan.destroy');

            // Penetapan Wali Kelas
            Route::post('wali-kelas', [AdminKelasController::class, 'storeWaliKelas'])->name('kelas.walikelas.store');
            Route::delete('wali-kelas/{walikelas}', [AdminKelasController::class, 'destroyWaliKelas'])->name('kelas.walikelas.destroy');
            Route::post('wali-kelas/salin', [AdminKelasController::class, 'salinWaliKelas'])->name('kelas.walikelas.salin');

            // Route alias agar backward compatible
            Route::get('master/kelas-legacy', function () {
                return redirect()->route('admin.master.kelas.index');
            })->name('kelas');

            // [MASTER-AKD-002] Manajemen Mata Pelajaran & Penugasan Mengajar Guru
            Route::resource('mapel', AdminMapelController::class)->parameters(['mapel' => 'mapel'])->except(['show', 'create', 'edit']);

            Route::get('penugasan', [AdminPenugasanGuruController::class, 'index'])->name('penugasan.index');
            Route::post('penugasan', [AdminPenugasanGuruController::class, 'store'])->name('penugasan.store');
            Route::delete('penugasan/{penugasan}', [AdminPenugasanGuruController::class, 'destroy'])->name('penugasan.destroy');
            Route::post('penugasan/salin', [AdminPenugasanGuruController::class, 'salinPenugasan'])->name('penugasan.salin');

            // Route alias legacy
            Route::get('master/penugasan-legacy', function () {
                return redirect()->route('admin.master.penugasan.index');
            })->name('penugasan');

            // [MASTER-TAJ-001] Manajemen Periode Tahun Ajaran & Semester
            Route::get('tahun-ajaran', [AdminTahunAjaranController::class, 'index'])->name('tahun-ajaran.index');
            Route::post('tahun-ajaran', [AdminTahunAjaranController::class, 'store'])->name('tahun-ajaran.store');
            Route::put('tahun-ajaran/{tahun}', [AdminTahunAjaranController::class, 'update'])->name('tahun-ajaran.update');
            Route::post('tahun-ajaran/{tahun}/aktifkan', [AdminTahunAjaranController::class, 'setAktif'])->name('tahun-ajaran.aktifkan');

            // Route alias legacy
            Route::get('master/tahun-ajaran-legacy', function () {
                return redirect()->route('admin.master.tahun-ajaran.index');
            })->name('tahun-ajaran');

            Route::controller(AdminEkstrakurikulerController::class)->prefix('ekskul')->group(function () {
                Route::get('/', 'index')->name('ekskul');
                Route::get('/tambah', 'create')->name('ekskul.create');
                Route::post('/', 'store')->name('ekskul.store');
                Route::get('/{ekskul}/edit', 'edit')->whereNumber('ekskul')->name('ekskul.edit');
                Route::put('/{ekskul}', 'update')->whereNumber('ekskul')->name('ekskul.update');
                Route::get('/{ekskul}/publik', 'editPublication')->whereNumber('ekskul')->name('ekskul.publik.edit');
                Route::put('/{ekskul}/publik', 'updatePublication')->whereNumber('ekskul')->name('ekskul.publik.update');
                Route::get('/{ekskul}/gambar', 'image')->whereNumber('ekskul')->name('ekskul.image');
            });
        });

        // Modul Akademik Admin
        Route::prefix('admin/akademik')->name('admin.akademik.')->group(function () {
            Route::get('/jadwal', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'index'])->name('jadwal');
            Route::get('/jadwal/template-impor', [\App\Http\Controllers\Admin\AdminImporJadwalController::class, 'downloadTemplate'])->name('jadwal.template-impor');
            Route::post('/jadwal/impor/upload', [\App\Http\Controllers\Admin\AdminImporJadwalController::class, 'upload'])->name('jadwal.impor.upload');
            Route::get('/jadwal/impor/{token}/preview', [\App\Http\Controllers\Admin\AdminImporJadwalController::class, 'preview'])->name('jadwal.impor.preview');
            Route::post('/jadwal/impor/{token}/commit', [\App\Http\Controllers\Admin\AdminImporJadwalController::class, 'commit'])->name('jadwal.impor.commit');
            Route::post('/jadwal', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'store'])->name('jadwal.store');
            Route::put('/jadwal/{id}', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'update'])->name('jadwal.update');
            Route::delete('/jadwal/{id}', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'destroy'])->name('jadwal.destroy');
            Route::post('/jadwal/salin', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'salin'])->name('jadwal.salin');
            Route::get('/jadwal/penugasan-ajax', [\App\Http\Controllers\Admin\AdminJadwalController::class, 'getPenugasanByKelas'])->name('jadwal.penugasan-ajax');

            Route::get('/kenaikan', [\App\Http\Controllers\Admin\AdminKenaikanKelasController::class, 'index'])->name('kenaikan');
            Route::post('/kenaikan/pratinjau', [\App\Http\Controllers\Admin\AdminKenaikanKelasController::class, 'pratinjau'])->name('kenaikan.pratinjau');
            Route::post('/kenaikan/commit', [\App\Http\Controllers\Admin\AdminKenaikanKelasController::class, 'commit'])->name('kenaikan.commit');
            Route::post('/kenaikan/eksekusi', [\App\Http\Controllers\Admin\AdminKenaikanKelasController::class, 'commit'])->name('kenaikan.eksekusi');

            Route::get('/absensi', [\App\Http\Controllers\Admin\AdminPemantauanAbsensiController::class, 'index'])->name('absensi');
        });

        // Modul Akun & Sistem Admin
        Route::prefix('admin/sistem')->name('admin.sistem.')->group(function () {
            Route::view('/pengguna', 'pages.admin.sistem.pengguna')->name('pengguna');

            Route::get('/reset-password', function () {
                return view('pages.admin.sistem.reset-password');
            })->name('reset-password');

            Route::get('/pengaturan', function () {
                return view('pages.admin.sistem.pengaturan');
            })->name('pengaturan');
        });

        // ─── Dashboard Guru & Wali Kelas ──────────────────────────────────
        }); // akhir route Admin

        Route::middleware(['role:guru', 'db.role'])->group(function () {
        Route::prefix('guru')->name('guru.')->group(function () {
            Route::get('/rkm-sso', \App\Http\Controllers\Guru\GuruRkmSsoController::class)->name('rkm.sso');
            // Akademik & Pembelajaran

            Route::get('/jadwal', [GuruJadwalController::class, 'index'])->name('jadwal');
            Route::get('/profil', [\App\Http\Controllers\UserProfileController::class, 'profileGuru'])->name('profil');
            Route::post('/profil/password', [\App\Http\Controllers\UserProfileController::class, 'updatePassword'])->name('profil.password');

           // Route::get('/jadwal', function () {
             //   return view('pages.guru.jadwal');
            //})->name('jadwal');

            Route::get('/kelas-mapel', [\App\Http\Controllers\GuruKelasMapelController::class, 'index'])->name('kelas-mapel');

            Route::get('/absensi', [\App\Http\Controllers\GuruAbsensiController::class, 'index'])->name('absensi');
            Route::get('/absensi/export-excel', [\App\Http\Controllers\GuruAbsensiController::class, 'exportExcel'])->name('absensi.export-excel');
            Route::post('/absensi/buka-sesi', [\App\Http\Controllers\GuruAbsensiController::class, 'bukaSesi'])->name('absensi.buka-sesi');
            Route::put('/absensi/pertemuan/{pertemuanId}', [\App\Http\Controllers\GuruAbsensiController::class, 'updatePertemuan'])->name('absensi.pertemuan.update');
            Route::delete('/absensi/pertemuan/{pertemuanId}', [\App\Http\Controllers\GuruAbsensiController::class, 'destroyPertemuan'])->name('absensi.pertemuan.destroy');
            Route::post('/absensi/pertemuan/{pertemuanId}', [\App\Http\Controllers\GuruAbsensiController::class, 'simpanAbsensi'])->name('absensi.simpan');

            Route::get('/materi', [\App\Http\Controllers\GuruMateriController::class, 'index'])->name('materi');
            Route::post('/materi', [\App\Http\Controllers\GuruMateriController::class, 'store'])->name('materi.store');
            Route::put('/materi/{id}', [\App\Http\Controllers\GuruMateriController::class, 'update'])->name('materi.update');
            Route::delete('/materi/{id}', [\App\Http\Controllers\GuruMateriController::class, 'destroy'])->name('materi.destroy');

            // Perwalian (Wali Kelas Aktif)
            Route::prefix('perwalian')->name('perwalian.')->group(function () {
                Route::get('/siswa', [\App\Http\Controllers\GuruPerwalianController::class, 'siswa'])->name('siswa');
                Route::get('/siswa/{siswa}', [\App\Http\Controllers\GuruPerwalianController::class, 'detail'])->whereNumber('siswa')->name('siswa.detail');
                Route::get('/absensi', [\App\Http\Controllers\GuruPerwalianController::class, 'absensi'])->name('absensi');
            });
        });

        Route::get('/guru-panel', [\App\Http\Controllers\GuruDashboardController::class, 'index'])->name('dashboard.guru');

        // ─── Dashboard Siswa ────────────────────────────────────────────────
        }); // akhir route Guru

        Route::middleware(['role:siswa', 'db.role'])->group(function () {
            Route::prefix('siswa')->name('siswa.')->group(function () {
                Route::get('/jadwal', [\App\Http\Controllers\SiswaJadwalController::class, 'index'])->name('jadwal');

                Route::get('/materi', [\App\Http\Controllers\SiswaMateriController::class, 'index'])->name('materi');


                Route::get('/absensi', [\App\Http\Controllers\SiswaAbsensiController::class, 'index'])->name('absensi');

                Route::get('/profil', [\App\Http\Controllers\UserProfileController::class, 'profileSiswa'])->name('profil');
                Route::post('/profil/password', [\App\Http\Controllers\UserProfileController::class, 'updatePassword'])->name('profil.password');
            });


            //     Route::get('/absensi', [\App\Http\Controllers\SiswaAbsensiController::class, 'index'])->name('absensi');
            //     Route::get('/profil', [SiswaProfilController::class, 'index'])->name('profil');
            //     Route::post('/profil/password', [\App\Http\Controllers\UserProfileController::class, 'updatePassword'])->name('profil.password');
            // });


            Route::get('/siswa-panel', [\App\Http\Controllers\SiswaDashboardController::class, 'index'])->name('dashboard.siswa');

            // Route Unduh Materi Terproteksi (Otorisasi Guru Pemilik & Siswa Kelas Target)
            Route::get('/materi/{id}/download', [\App\Http\Controllers\SiswaMateriController::class, 'download'])->name('materi.download');
        });
    });
});
