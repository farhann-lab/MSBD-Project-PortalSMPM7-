# Uji guru yang juga wali kelas

## Menyiapkan data uji

Gunakan salinan MySQL lokal atau staging dengan nama database berakhiran `_dev`. Salinan perlu memiliki satu semester aktif serta tabel, trigger, fungsi, dan prosedur presensi dari skema SIAKAD. Gunakan dua guru aktif yang sudah ada di master guru. Untuk guru yang belum memiliki akun, buka **Admin → Master Data → Guru → Buat Akun** pada record guru yang sama. Simpan sandi sementara melalui pengelola kredensial, lalu selesaikan ganti password saat login pertama.

Dengan `.env` yang mengarah ke server uji dan PHP proyek di PATH, jalankan di PowerShell dengan ID master kedua guru yang dipilih.

```powershell
$env:DB_DATABASE = 'siakad_perwalian_uji_dev'
$env:SIAKAD_RBAC_ENABLED = 'false'
$env:PERWALIAN_UJI_GURU_ID = '<ID master guru yang menjadi wali>'
$env:PERWALIAN_UJI_PENGAMPU_LAIN_ID = '<ID master guru pembanding>'
php artisan db:seed --class=PerwalianUjiSeeder
```

Seeder menyiapkan `UJI Perwalian A` dengan dua siswa dan `UJI Perwalian B` dengan satu siswa. Ada tiga pertemuan, masing-masing untuk pengampu yang menjadi wali pada rombel A, pengampu kedua pada rombel A, dan pengampu kedua pada rombel B. Perulangan seeder memakai kembali record fixture yang sudah ada. Seeder berhenti jika ada penetapan wali atau penempatan siswa yang berbenturan.

Untuk membuka lingkungan uji lokal dari sesi PowerShell yang sama, tentukan URL dan cookie khusus sebelum menjalankan server.

```powershell
$env:APP_URL = 'http://127.0.0.1:8768'
$env:SESSION_COOKIE = 'portal_perwalian_uji'
php artisan serve --host=127.0.0.1 --port=8768
```

## Alur uji PM

1. Login sebagai guru yang ditetapkan wali. Buka **Daftar Siswa** pada semester aktif. Cari kedua siswa perwalian berdasarkan nama atau NIS. Siswa pembanding tidak muncul. Buka detail siswa milik rombel, kemudian coba URL detail dengan ID siswa pembanding dan pastikan mendapat 404.
2. Buka **Pemantauan Siswa Perwalian**. Filter tanggal dan periksa status Hadir, Sakit, Izin, Alpa serta persentase dari presensi yang tercatat. Apabila belum ada catatan pada rentang itu, halaman menampilkan keadaan kosong. Rekaman pengampu lain pada rombel perwalian dapat dibaca dari detail siswa.
3. Buka **Input Absensi Siswa**, pilih **Uji Mapel Wali** dan pertemuan pertama. Pilih dua status berbeda, klik **Simpan Rekaman Presensi**, lalu muat ulang. Ubah satu status, simpan lagi, dan periksa status siswa kedua masih sama. Jadwal pengampu lain tidak tersedia pada pemilih jadwal. Permintaan simpan langsung pada pertemuan miliknya harus mendapat 403.

## Sumber data dan cakupan akses

Penetapan wali diambil dari `t_walikelas` untuk guru yang login dan semester yang dipilih. Daftar siswa memakai `m_siswa` dan penempatan terbaru di `t_kelas_siswa` pada tahun ajaran tersebut. Ringkasan dan detail presensi memakai `siakad_absensi_siswa` melalui pertemuan `siakad_pertemuan`, jadwal `siakad_jadwal`, dan penugasan `t_guru_mapel` pada rombel dan semester yang sama. Rute detail memakai batas rombel yang sama dengan daftar. Hak simpan presensi mengikuti penugasan mengajar dan jadwal aktif.

## Catatan BK

Menu lama membuka halaman contoh `Catatan / BK`. Tombol **Tambah Catatan Pembinaan** tidak terhubung ke form, rute simpan, atau handler. Halaman itu tidak memiliki tabel atau kolom tujuan, pembatasan penulis dan pembaca catatan, maupun pemakai pada laporan. Menu, rute, dan tampilan contoh dihapus tanpa perubahan tabel atau data. Kolom `t_naikkelas.catatan_wali` tetap digunakan oleh alur rapor RKM dan tidak berhubungan dengan halaman contoh tersebut. Jika diperlukan catatan konseling tersendiri, PM perlu menentukan siapa yang boleh menulis dan membaca serta keluaran laporan dan masa penyimpanannya.

## Konfigurasi koneksi presensi

Untuk `SIAKAD_RBAC_ENABLED=true`, provision akun MySQL layanan presensi melalui DBA, dengan host yang sesuai dengan instalasi. Berikan hak `EXECUTE` pada satu prosedur, lalu isi `DB_ABSENSI_USERNAME` dan `DB_ABSENSI_PASSWORD` di pengelola rahasia aplikasi. Contoh sesuaikan nama skema dan akun.

```sql
GRANT EXECUTE ON PROCEDURE `siakad_perwalian_uji_dev`.`sp_simpan_absensi_siswa`
TO 'siakad_absensi_app'@'localhost';
```

Akun layanan hanya memanggil prosedur dan tidak perlu `INSERT` atau `UPDATE` langsung ke tabel presensi. Akun baca role guru perlu `SELECT` pada data rombel, penetapan, siswa, jadwal, dan presensi yang digunakan oleh halaman. Aplikasi mengirim ID aktor dari sesi login, memeriksa pengampu, semester, dan seluruh siswa sebelum pemanggilan pertama. Prosedur memakai transaksi per siswa. Jika terjadi kegagalan database setelah sebagian baris disimpan, pesan menunjukkan berapa baris yang sudah masuk. Saat RBAC nonaktif, koneksi MySQL default dipakai.
