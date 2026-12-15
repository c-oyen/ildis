# ILDIS (Indonesian Law Documentation Information System)

Sistem informasi dokumentasi hukum untuk anggota JDIHN (Jaringan Dokumentasi dan Informasi Hukum Nasional): instansi pusat, pemerintah daerah, dan DPRD. ILDIS dikembangkan oleh Pusdatin dan BPHN Kementerian Hukum RI. Repositori ini adalah fork yang menghapus fitur perpustakaan (eksemplar, peminjaman, anggota) dan memperketat keamanannya.

ILDIS mengelola dokumen hukum (peraturan, monografi, artikel, putusan, dokumen pembentukan PUU), menerbitkannya ke portal publik, dan menyediakan feed JSON untuk `connect.jdihn.go.id`.

## Bagian

| Folder | Isi |
|---|---|
| `frontend/` | Portal publik (bahasa Indonesia, Inggris, Mandarin) |
| `backend/` | Panel admin, dilayani di `/administrasi` (symlink `administrasi -> backend`) |
| `common/` | Model, komponen bersama, dan berkas dokumen (`common/dokumen/`) |
| `console/` | Migrasi database dan perintah `php yii` |
| `schema/` | Skema feed JDIHN |

## Memasang

Persyaratan: PHP 8.3+, MariaDB/MySQL, Nginx atau Apache. Tidak memakai Node.js.

```bash
composer install
php init --env=Production   # atau Development
cp .env.example .env        # isi koneksi database, PUBLIC_DOMAIN, kunci cookie
php yii migrate/up
php yii user/create --username=<nama> --email=<email> --password=<min. 15 karakter> --role=superadmin
php yii feed/generate-document
```

Jalankan `php yii` sebagai pengguna web server, bukan root. Hanya `index.php` dan `backend/index.php` yang boleh dieksekusi oleh web server.

## Identitas instansi

ILDIS tidak membawa data instansi tertentu. Sebelum diisi, portal memakai nama "JDIH", logo JDIHN, dan ikon bawaan di `frontend/assets/img/ikon/`. Ada tiga cara mengisinya:

1. **Panel admin**: *Berita & Profil Portal > Profil Instansi* (nama, alamat, kontak, media sosial, halaman profil, logo).
2. **Folder profil**, cocok untuk pemasangan otomatis: `php yii profil/isi /jalur/ke/profil`. Folder ini berisi `data.php` dan berkas yang disebutnya; contohnya ada di `common/tests/_data/profil/`. Perintah ini hanya mengisi yang masih kosong atau masih teks contoh ILDIS, jadi aman dijalankan ulang.
3. **Berkas milik pemasangan** yang diabaikan git:
   - `frontend/assets/img/situs/`: ikon sendiri (`icon-32.png`, `icon-48.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`, `share.jpg`). Ikon yang tidak ada di sini diambil dari `ikon/`.
   - `frontend/config/params-situs.php`: pengaturan tambahan, misalnya daftar tautan menu "Jaringan" (`jaringanLinks`).

Simpan ketiganya di luar repositori ini, bersama skrip pemasangan instansi Anda, supaya `git pull` tetap bersih.

## Pengembangan

Aturan kerja ada di [AGENTS.md](AGENTS.md). Tes: `vendor/bin/codecept run unit -c common` (gunakan database tes tersendiri, karena fixture mengosongkan tabel `user`). Laporan keamanan: [SECURITY.md](SECURITY.md).
