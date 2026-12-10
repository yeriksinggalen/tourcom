<p align="center">
  <img src="docs/banner.svg" alt="TourCom" width="100%">
</p>

<p align="center">
  <img alt="PHP" src="https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-13-FF2D20?style=for-the-badge&logo=laravel&logoColor=white">
  <img alt="Tailwind CSS" src="https://img.shields.io/badge/Tailwind%20CSS-4-06B6D4?style=for-the-badge&logo=tailwindcss&logoColor=white">
  <img alt="Marketing" src="https://img.shields.io/badge/Marketing-PESO-84CC16?style=for-the-badge">
  <img alt="Lisensi" src="https://img.shields.io/badge/Lisensi-MIT-16A34A?style=for-the-badge">
    <img alt="Studi Kasus" src="https://img.shields.io/badge/Studi%20Kasus-BUKU%20SIM-0F766E?style=for-the-badge&logo=bookstack&logoColor=white">
</p>

<p align="center">
  <b>Workspace kolaboratif untuk merencanakan, menjalankan, dan mengevaluasi kampanye komunikasi pemasaran digital destinasi wisata.</b>
</p>

<p align="center">
  <a href="docs/ALUR-SISTEM.md">📘 Panduan Alur Sistem</a> ·
  <a href="#-fitur-utama">✨ Fitur</a> ·
  <a href="#️-tampilan-aplikasi">🖼️ Tampilan</a> ·
  <a href="#-menjalankan-secara-lokal">🚀 Instalasi</a> ·
  <a href="#-sitasi">📚 Sitasi</a>
</p>

---

## 📖 Tentang

**TourCom** memodelkan satu siklus kampanye pemasaran destinasi dari awal sampai akhir: menetapkan **persona** dan **target SMART**, mengalokasikan anggaran ke kanal **PESO** (Paid, Earned, Shared, Owned), menyusun **kalender editorial**, memastikan setiap konten **lulus audit etika**, mencatat **kinerja** (CTR, engagement, ROAS, ROI), lalu mengevaluasi hasil terhadap target. Data dikelompokkan dalam **workspace** sehingga cocok untuk kelas praktik maupun tim nyata.

> [!TIP]
> **Baru belajar?** Mulailah dari [**Panduan Alur Sistem**](docs/ALUR-SISTEM.md). Panduan ini menjelaskan arsitektur, peran pengguna, alur proses, dan struktur database lewat diagram yang mudah diikuti.

## ✨ Fitur Utama

- **Perencanaan kampanye**: destinasi, kanal media sosial, kampanye, persona, target SMART
- **Alokasi PESO**: anggaran per kanal Paid, Earned, Shared, dan Owned
- **Kalender editorial**: draf, jadwal, dan publikasi konten per kanal
- **Audit etika 5 aspek**: privasi, hak cipta, transparansi sponsor, aksesibilitas, etika AI
- **Interaksi & insiden**: pencatatan percakapan dengan SLA dan penanganan krisis reputasi
- **Metrik kinerja**: CTR, engagement rate, konversi, CPC, CPA, ROAS, ROI dihitung otomatis
- **Evaluasi & ekspor**: perbandingan dengan target SMART dan laporan CSV
- **Workspace multi-peran**: mode simulasi atau live, peran per workspace

## 👥 Peran Pengguna

| Peran | Yang bisa dilakukan |
|---|---|
| Administrator | Kelola anggota, peran, dan workspace |
| Lecturer / Destination Manager | Perencanaan kampanye, target, alokasi PESO, evaluasi |
| Content Creator | Menulis konten di kalender editorial |
| Ethics Reviewer | Mengaudit etika setiap versi konten |
| Community Manager | Interaksi audiens dan insiden reputasi |
| Digital Analyst | Kinerja konten, evaluasi, prioritas optimasi |
| Student | Mengerjakan modul praktik kampanye |

## 🖼️ Tampilan Aplikasi

<table>
<tr><td width="50%" align="center"><img src="docs/screenshots/01_beranda.jpg" alt="Beranda"><br><sub><b>Beranda</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/02_dashboard.jpg" alt="Ringkasan studio"><br><sub><b>Ringkasan studio</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/03_kampanye.jpg" alt="Daftar kampanye"><br><sub><b>Daftar kampanye</b></sub></td><td width="50%" align="center"><img src="docs/screenshots/04_kalender_konten.jpg" alt="Kalender editorial"><br><sub><b>Kalender editorial</b></sub></td></tr>
<tr><td width="50%" align="center"><img src="docs/screenshots/05_kinerja.jpg" alt="Kinerja konten"><br><sub><b>Kinerja konten</b></sub></td></tr>
</table>



## 🧭 Gambaran Arsitektur

```mermaid
flowchart LR
    A["Kampanye<br/>+ persona + target SMART"] --> B["Alokasi PESO"]
    B --> C["Konten"] --> D{"Audit etika"}
    D -->|"Lulus"| E["Terbit"]
    D -->|"Revisi"| C
    E --> F["Metrik kinerja"] --> G["Evaluasi SMART"] --> H["Prioritas optimasi"]
```

Penjelasan lengkap setiap alur, beserta diagram status dan ERD, ada di [**docs/ALUR-SISTEM.md**](docs/ALUR-SISTEM.md).

## 🛠️ Teknologi

| Komponen | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.3+ |
| Tampilan | Blade, Tailwind CSS 4 |
| Logika domain | `app/TourCom/` (Catalog, Records, Performance, Workspace) |
| Database | MySQL/MariaDB atau SQLite |

## 🚀 Menjalankan Secara Lokal

**Prasyarat:** PHP 8.3+, Composer 2, Node.js 20 atau lebih baru, dan MySQL/MariaDB (misalnya lewat XAMPP). SQLite juga bisa dipakai untuk mencoba.

```bash
git clone https://github.com/yeriksinggalen/tourcom.git
cd tourcom
composer install
npm install
cp .env.example .env          # sesuaikan koneksi database
php artisan key:generate
php artisan migrate --seed    # membuat tabel dan data contoh
php artisan storage:link
npm run build
php artisan serve             # buka http://127.0.0.1:8000
```

Halaman masuk ada di `/masuk`.


**Akun demo** (dibuat oleh seeder, hanya untuk komputer lokal):

| Peran | Login | Kata sandi |
|---|---|---|
| Administrator | `admin@tourcom.test` | `123456789` |
| Dosen | `lecturer@tourcom.test` | `123456789` |
| Mahasiswa | `student@tourcom.test` | `123456789` |
| Peran lain | `manager@ / community@ / creator@ / reviewer@ / analyst@tourcom.test` | `123456789` |

## 📁 Struktur Proyek

```
app/
├── Http/Controllers/   # logika halaman
├── Models/             # model Eloquent (tabel database)
├── TourCom/            # katalog modul, aturan simpan, rumus metrik
routes/web.php           # daftar URL
database/
├── migrations/         # struktur tabel
└── seeders/            # data contoh
resources/views/        # tampilan Blade
docs/
├── ALUR-SISTEM.md      # panduan alur sistem untuk pemula
├── screenshots/        # tangkapan layar aplikasi
└── banner.svg
```

## 📚 Sitasi

Repositori ini dipakai sebagai studi kasus dalam buku **Sistem Informasi Manajemen (BUKU SIM)**. Jika Anda merujuknya, gunakan format berikut:

```text
Yerik Afrianto Singgalen. (2026). TourCom: Platform Studio Komunikasi Pemasaran Digital Destinasi Wisata [Perangkat lunak]. GitHub. https://github.com/yeriksinggalen/tourcom
```

## ⚖️ Lisensi

Dirilis di bawah [Lisensi MIT](LICENSE). Anda bebas memakai, memodifikasi, dan membagikan kode ini, termasuk untuk pembelajaran, asalkan mencantumkan nama pengembang dan menyertakan teks lisensi.

## 👤 Pengembang

**Yerik Afrianto Singgalen**. Karya inovasi sistem informasi pariwisata.

Lihat juga karya lain dalam seri ini: [NusantaraXR](https://github.com/yeriksinggalen/ar-vr) · [GeoTour](https://github.com/yeriksinggalen/geotour) · [TourDev](https://github.com/yeriksinggalen/tourdev) · [TourLink](https://github.com/yeriksinggalen/tourlink) · [Tourism360](https://github.com/yeriksinggalen/tourism360) · [UrbanCap](https://github.com/yeriksinggalen/urbancap)

---

<p align="center"><sub>Dibuat dengan Laravel · Dokumentasi alur sistem ada di <a href="docs/ALUR-SISTEM.md">docs/ALUR-SISTEM.md</a></sub></p>
