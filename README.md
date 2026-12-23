<p align="center">
  <img src="docs/media/banner.webp" alt="ILDIS: dokumen hukum yang tertata, terbuka, dan mudah dicari. Tampilan portal di komputer dan ponsel." width="100%">
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.3%2B-16224a?style=flat-square&logo=php&logoColor=white" alt="PHP 8.3 atau lebih baru">
  <img src="https://img.shields.io/badge/Yii-2-16224a?style=flat-square" alt="Yii 2">
  <img src="https://img.shields.io/badge/MariaDB%20%2F%20MySQL-16224a?style=flat-square&logo=mariadb&logoColor=white" alt="MariaDB atau MySQL">
  <img src="https://img.shields.io/badge/Tanpa-Node.js-f5b301?style=flat-square" alt="Tanpa Node.js">
  <img src="https://img.shields.io/badge/Bahasa-ID%20%C2%B7%20EN%20%C2%B7%20%E4%B8%AD%E6%96%87-4a98d6?style=flat-square" alt="Bahasa Indonesia, Inggris, dan Mandarin">
</p>

<p align="center">
  <a href="#fitur">Fitur</a> ·
  <a href="#alur-kerja">Alur kerja</a> ·
  <a href="#memasang">Memasang</a> ·
  <a href="#identitas-instansi">Identitas instansi</a> ·
  <a href="#pengembangan">Pengembangan</a>
</p>

**ILDIS** (Indonesian Law Documentation Information System) adalah sistem informasi dokumentasi hukum untuk anggota JDIHN (Jaringan Dokumentasi dan Informasi Hukum Nasional): instansi pusat, pemerintah daerah, dan DPRD. Aplikasi ini mengelola peraturan, monografi, artikel, putusan, dan dokumen pembentukan PUU, menerbitkannya ke portal publik, dan menyediakan feed JSON untuk `connect.jdihn.go.id`.

*ILDIS is the legal documentation system for members of Indonesia's national law network: a public portal, an admin panel and a JSON feed.*

> [!NOTE]
> ILDIS dikembangkan oleh Pusdatin dan BPHN Kementerian Hukum RI. Repositori ini berawal dari fork [bphndigitalservice/ildis](https://github.com/bphndigitalservice/ildis) dan sejak Desember 2026 dikembangkan sendiri untuk JDIH Kabupaten Bangka. Fitur perpustakaan (eksemplar, peminjaman, anggota) sudah dihapus, tampilannya diperbarui, dan keamanannya diperketat.

## Portal publik

Cari peraturan, baca isinya, lihat peraturan mana yang dicabut atau diubah, lalu unduh PDF-nya.

<p align="center">
  <img src="docs/media/portal.webp" alt="Animasi: mencari kata sampah di portal, membuka peraturan daerah, melihat peraturan yang dicabutnya, lalu mengganti bahasa ke Inggris dan Mandarin." width="100%">
</p>

## Panel admin

Operator memeriksa dokumen, menerbitkannya, lalu memperbarui feed JDIHN.

<p align="center">
  <img src="docs/media/admin.webp" alt="Animasi: operator membuka dokumen yang menunggu, memeriksanya, menerbitkannya, lalu memperbarui feed JDIHN." width="100%">
</p>

## Fitur

<table>
  <tr>
    <td width="50%" valign="top">
      <h3>Dokumen siap JDIHN</h3>
      Halaman Kelengkapan menunjukkan dokumen yang tanggal, PDF, abstrak, atau subjeknya belum ada. Tanggal yang tidak diketahui tetap kosong, tidak ditebak.
      <br><br>
      <img src="docs/media/kelengkapan.webp" alt="Halaman Kelengkapan Dokumen JDIH dengan status feed JDIHN">
    </td>
    <td width="50%" valign="top">
      <h3>Dua peran saja</h3>
      Operator mengelola semua dokumen, berita, dan data portal. Admin juga mengatur akun dan keamanan login.
    </td>
  </tr>
</table>

<p align="center">
  <img src="docs/media/mobile.webp" alt="Empat layar ponsel: beranda, pencarian dengan filter, rincian peraturan, dan panel admin." width="100%">
</p>

| | |
|---|---|
| **Untuk masyarakat** | Pencarian dengan filter, pratinjau PDF, hubungan antarperaturan, berita, statistik, survei kepuasan, tiga bahasa |
| **Aksesibilitas** | Target WCAG 2.2 AA; perbesar teks, kontras tinggi, mode abu-abu, sorot tautan, huruf mudah dibaca, sorot fokus, hentikan animasi, kursor besar, bacakan halaman, tombol "Dengarkan" pada setiap dokumen, dan halaman pernyataan `/aksesibilitas` |
| **Aplikasi ponsel** | Tampilan responsif 320–1440 px dan Progressive Web App: dapat dipasang, dengan service worker `/sw.js` (hanya berkas tema dan halaman luring yang disimpan) |
| **Keamanan** | Content-Security-Policy ketat, pemeriksaan isi berkas unggahan, kata sandi minimal 15 karakter, langkah masuk lewat email (opsional), catatan audit |
| **Privasi** | Statistik pengunjung dan Google Analytics hanya berjalan setelah pengunjung setuju |
| **Ringan** | CSS dan JavaScript biasa, tanpa proses build dan tanpa CDN |

## Alur kerja

```mermaid
flowchart LR
    A([Operator<br>memasukkan dokumen]) --> B{Operator<br>memeriksa}
    B -- perlu diperbaiki --> A
    B -- terbitkan --> C[Portal publik]
    B -- terbitkan --> D[Feed JSON]
    D --> E[(connect.jdihn.go.id)]
```

## Memasang

Persyaratan: PHP 8.3+, MariaDB/MySQL, Nginx atau Apache.

```bash
composer install
php init --env=Production   # atau Development
cp .env.example .env        # isi koneksi database, PUBLIC_DOMAIN, kunci cookie
php yii migrate/up
php yii user/create --nonInteractive=1 --username=<nama> --email=<email> --password=<min. 15 karakter> --role=admin
php yii feed/generate-document
```

> [!IMPORTANT]
> Jalankan `php yii` sebagai pengguna web server, bukan root. Hanya `index.php` dan `backend/index.php` yang boleh dieksekusi oleh web server.

Setelah itu buka portal di `/` dan panel admin di `/administrasi`.

## Identitas instansi

ILDIS tidak membawa data instansi tertentu. Sebelum diisi, portal memakai nama "JDIH", logo JDIHN, dan ikon bawaan di `frontend/assets/img/ikon/`. Cara termudah mengisinya: **Berita & Profil Portal > Profil Instansi** di panel admin.

<details>
<summary><b>Cara lain: folder profil dan berkas milik pemasangan</b></summary>

- **Folder profil**, cocok untuk pemasangan otomatis: `php yii profil/isi /jalur/ke/profil`. Folder ini berisi `data.php` dan berkas yang disebutnya; contohnya ada di `common/tests/_data/profil/`. Perintah ini hanya mengisi yang masih kosong atau masih teks contoh ILDIS, jadi aman dijalankan ulang.
- **Berkas milik pemasangan** yang diabaikan git:
  - `frontend/assets/img/situs/`: ikon sendiri (`icon-32.png`, `icon-48.png`, `icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon.png`, `share.jpg`). Ikon yang tidak ada di sini diambil dari `ikon/`.
  - `frontend/config/params-situs.php`: pengaturan tambahan, misalnya daftar tautan menu "Jaringan" (`jaringanLinks`).

Simpan semuanya di luar repositori ini, bersama skrip pemasangan instansi Anda, supaya `git pull` tetap bersih.

</details>

## Pengembangan

| Folder | Isi |
|---|---|
| `frontend/` | Portal publik |
| `backend/` | Panel admin, dilayani di `/administrasi` (symlink `administrasi -> backend`) |
| `common/` | Model, komponen bersama, dan berkas dokumen (`common/dokumen/`) |
| `console/` | Migrasi database dan perintah `php yii` |
| `schema/` | Skema feed JDIHN |

Tes: `vendor/bin/codecept run unit -c common` (gunakan database tes tersendiri, karena fixture mengosongkan tabel `user`).

Aturan kerja ada di [AGENTS.md](AGENTS.md) dan [CONTRIBUTING.md](CONTRIBUTING.md). Riwayat perubahan: [CHANGELOG.md](CHANGELOG.md). Lisensi: [LICENSE.md](LICENSE.md).

<sub>Semua gambar memakai data rekaan "Kabupaten Contoh".</sub>
