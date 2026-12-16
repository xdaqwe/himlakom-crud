## Sistem Informasi Manajemen Internal HIMALKOM ##
## Proses Bisnis Utama
1. **Manajemen Struktur Organisasi & Kepengurusan (`DIVISI` & `PENGURUS`)**
   - Mengelola **8 divisi baku HIMALKOM** dengan kode identitas tetap (`D001`–`D008`: Badan Pengurus Harian, Badan Pengawas, Kreatif, Internal, Eksternal, Edukasi, Riset dan Teknologi, serta Talent dan Sport) dan mendukung penambahan divisi dinamis (`D009+`).
   - Mencatat data pengurus aktif lengkap dengan validasi format NIM (`M0403XXXXXX`) yang bersifat unik (`UNIQUE`).
2. **Perencanaan & Monitoring Program Kerja (`PROKER`)**
   - Mengelola program kerja tingkat divisi (`Divisi`) maupun tingkat himpunan (`Mega`), di mana proker berjenis `Mega` otomatis diarahkan ke **Badan Pengurus Harian (`D001`)**.
   - Setiap program kerja baru otomatis berstatus awal **`Belum`** dan dapat diperbarui menjadi **`Sedang`** atau **`Selesai`** seiring berjalannya kegiatan.
3. **Pengelolaan Anggaran & Arus Kas (`ANGGARAN` & `TRANSAKSI`)**
   - Menyusun satu atau lebih pos sumber dana dan Rencana Anggaran Biaya (`biaya_rencana`) untuk setiap program kerja (relasi `1:N`), dengan nilai awal realisasi otomatis **`Rp 0`**.
   - Mencatat riwayat arus kas masuk dan keluar (`TRANSAKSI`) secara rinci (tanggal, nominal, pengirim, dan penerima) yang merujuk pada pos anggaran terkait.
4. **Inventaris Aset & Administrasi Persuratan (`ASET` & `SURAT`)**
   - Mendata barang inventaris milik masing-masing divisi beserta status ketersediaannya (`Sedia` / `Tidak Sedia`).
   - Mengarsipkan surat masuk dan surat keluar tiap divisi dengan status persetujuan awal otomatis **`No`** hingga diperbarui menjadi **`Acc`**.

## Daftar Fitur Aplikasi (CRUD)
Aplikasi menyediakan operasi **Create, Read, Update, dan Delete** untuk **7 tabel relasional**:
| Modul / Tab | Fitur Utama | Aturan Otomatis & Validasi |
| :--- | :--- | :--- |
| **Divisi** | Aktivasi divisi baku (`D001`–`D008`), tambah divisi baru (`D009+`), edit nama divisi, dan hapus divisi. | ID `D001`–`D008` terkunci tetap pada nama divisinya; divisi baru otomatis mendapat ID berurutan (`D009`, dst.). |
| **Pengurus** | Tambah, tampilkan, ubah data/divisi pengurus, dan hapus pengurus. | ID otomatis (`P001`, dst.); NIM wajib format `M0403` + 6 digit angka dan tidak boleh duplikat. |
| **Proker** | Tambah proker baru, perbarui status pelaksanaan, dan hapus proker. | ID otomatis (`PR01`, dst.); status awal otomatis `Belum`; jenis `Mega` otomatis terhubung ke `D001`. |
| **Anggaran** | Tambah pos anggaran proker, perbarui realisasi biaya, dan hapus anggaran. | ID otomatis (`A001`, dst.); `biaya_realisasi` otomatis bernilai `0` saat baru ditambahkan. |
| **Transaksi** | Catat transaksi keuangan, ubah rincian transaksi, dan hapus transaksi. | ID otomatis (`T001`, dst.); terhubung ke pos `id_anggaran` yang terdaftar. |
| **Aset** | Tambah data inventaris divisi, ubah jumlah/status aset, dan hapus aset. | ID otomatis (`AS01`, dst.); pilihan status terbatas pada `Sedia` atau `Tidak Sedia`. |
| **Surat** | Arsipkan surat masuk/keluar, ubah status approval, dan hapus surat. | Nomor surat sebagai Primary Key; `status_approval` otomatis bernilai `No` saat baru dibuat. |

---

## Panduan Instalasi & Menjalankan Aplikasi
### Prasyarat
- **PHP 8.x** (melalui XAMPP, Laragon, atau PHP built-in server) dengan ekstensi **`pgsql`** aktif di `php.ini`.
- **PostgreSQL** (versi 14 atau lebih baru).

### 1. Import Database PostgreSQL
1. Buat database baru bernama **`himalkom`** melalui DBeaver, pgAdmin, atau terminal `psql`.
2. Import skema dan data awal dari file `himalkom.sql`:
   psql -U postgres -d himalkom -f himalkom.sql

### 2. Konfigurasi File Koneksi
1. Salin template file `db.example.php` menjadi `db.php`
2. Isikan parameter `$password` sesuai dengan password postgres lokal
3. Pindahkan folder project ke direktori `C:\xampp\htdocs\himalkom_crud`
4. Aktifkan layanan Apache pada XAMPP
5. Buka link `http://localhost/himalkom_crud/` pada browser Anda
