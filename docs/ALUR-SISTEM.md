# Panduan Alur Sistem TourCom (Komunikasi Pemasaran Digital Destinasi)

Dokumen ini ditulis untuk pemula. Bacalah berurutan: gambaran besar, peran pengguna, alur kerja, lalu struktur database. Semua diagram ditulis dengan [Mermaid](https://mermaid.js.org/) sehingga langsung tampil sebagai gambar di GitHub.

## 1. Aplikasi ini untuk apa?

TourCom adalah aplikasi praktik **komunikasi pemasaran digital destinasi wisata**. Satu siklus kampanye dikelola dari awal sampai akhir dalam empat kelompok modul:

| Kelompok | Modul | Isinya |
|---|---|---|
| **Perencanaan** | Destinasi, Kanal, Kampanye, Persona, Target SMART, Alokasi PESO | Siapa sasarannya, lewat kanal apa, berapa anggarannya, apa targetnya |
| **Komunikasi** | Kalender editorial (konten), Audit etika, Interaksi & SLA, Insiden reputasi | Membuat konten, memeriksa etika, membalas audiens, menangani krisis |
| **Pengukuran** | Kinerja konten, Evaluasi SMART, Prioritas optimasi | Mencatat metrik (CTR, ROAS, ROI, dll.) dan menentukan tindak lanjut |
| **Administrasi** | Anggota & peran | Mengatur siapa boleh melakukan apa |

Semua data berada di dalam sebuah **workspace** (mode `simulation` untuk latihan atau `live` untuk data nyata), sehingga beberapa kelas atau tim bisa bekerja tanpa saling mengganggu.

## 2. Teknologi yang dipakai

| Lapisan | Teknologi | Fungsinya |
|---|---|---|
| Backend | Laravel (PHP) | Routing, logika bisnis, autentikasi |
| Tampilan | Blade + Tailwind CSS | Halaman HTML |
| Logika domain | `app/TourCom/*` | Katalog modul, aturan simpan data, perhitungan kinerja |
| Database | MySQL/MariaDB atau SQLite | Menyimpan semua data |

## 3. Gambaran besar arsitektur

Aplikasi ini memakai **satu controller generik** (`TourComController`) untuk semua modul. Nama modul ada di URL, misalnya `/modul/campaigns`, dan aturan tiap modul dibaca dari `Catalog`.

```mermaid
flowchart LR
    U["Pengguna<br/>(browser)"] -->|"/modul/{nama-modul}"| R["routes/tourcom.php"]
    R --> C["TourComController"]
    C --> WS["Workspace<br/>(cek workspace aktif & peran)"]
    C --> CAT["Catalog<br/>(daftar modul, field form,<br/>siapa boleh menulis)"]
    C --> REC["Records<br/>(validasi & simpan data)"]
    C --> PERF["Performance<br/>(hitung CTR, ER, ROAS, ROI)"]
    C --> DSP["Display<br/>(format tampilan)"]
    REC <--> DB[("Database")]
    PERF <--> DB
    WS <--> DB
    C --> V["View Blade"] --> U
```

## 4. Peran pengguna

Peran diberikan **per workspace** lewat tabel `memberships`, jadi satu orang bisa punya peran berbeda di workspace lain.

```mermaid
flowchart TB
    ADM["Administrator"] --> A["Kelola anggota & peran,<br/>reset sandi, buat workspace"]
    LEC["Lecturer (dosen)"] --> B["Destinasi, kanal, kampanye, persona,<br/>target, alokasi PESO, audit etika, evaluasi"]
    DM["Destination Manager"] --> C["Destinasi, kanal, kampanye, persona,<br/>target, PESO, insiden, evaluasi, prioritas"]
    CM["Community Manager"] --> D["Interaksi & SLA, insiden reputasi"]
    CC["Content Creator"] --> E["Menulis konten di kalender editorial"]
    ER["Ethics Reviewer"] --> F["Audit etika konten"]
    DA["Digital Analyst"] --> G["Kinerja konten, evaluasi, prioritas optimasi"]
    ST["Student (mahasiswa)"] --> H["Mengerjakan modul praktik<br/>(kampanye sampai prioritas optimasi)"]
```

Daftar lengkap siapa boleh menulis di modul mana ada di konstanta `WRITE` dan `STUDENT_WRITE` pada `app/TourCom/Catalog.php`.

## 5. Alur utama

### 5a. Siklus satu kampanye

```mermaid
flowchart LR
    A["Destinasi & kanal<br/>(Instagram, TikTok, dll.)"] --> B["Kampanye<br/>periode + anggaran"]
    B --> C["Persona audiens"]
    B --> D["Target SMART<br/>(indikator, min/max, nilai)"]
    B --> E["Alokasi PESO<br/>Paid, Earned, Shared, Owned"]
    E --> F["Konten di kalender editorial"]
    C --> F
    F --> G["Audit etika"]
    G --> H["Konten terbit"]
    H --> I["Catat kinerja<br/>(impresi, klik, booking, biaya)"]
    I --> J["Evaluasi terhadap target SMART"]
    J --> K["Prioritas optimasi<br/>(dampak, urgensi, kelayakan)"]
    K -.->|"kampanye berikutnya"| B
```

### 5b. Status sebuah konten

Konten tidak bisa langsung terbit. Versi terbaru wajib **lulus audit etika** terlebih dahulu.

```mermaid
stateDiagram-v2
    [*] --> Draf: Content Creator menulis konten
    Draf --> Menunggu_audit: klik ajukan
    Menunggu_audit --> Disetujui: Ethics Reviewer memberi Lulus
    Menunggu_audit --> Perlu_revisi: Ethics Reviewer memberi Revisi
    Perlu_revisi --> Draf: konten diperbaiki (revisi +1)
    Disetujui --> Terbit: klik terbit, saat jadwal tiba dan kampanye masih berjalan
    Terbit --> [*]
```

Audit etika memeriksa lima aspek: privasi dan persetujuan, hak cipta dan atribusi, transparansi sponsor, aksesibilitas, dan etika penggunaan AI.

### 5c. Dari metrik ke keputusan

```mermaid
flowchart TD
    M["Digital Analyst mencatat angka mentah<br/>impressions, reach, clicks, likes, comments,<br/>shares, saves, leads, bookings, biaya"] --> P["Performance menghitung<br/>CTR, engagement rate, konversi,<br/>CPC, CPA, ROAS, ROI"]
    P --> EV["Evaluasi: bandingkan dengan target SMART<br/>(tercapai / tidak)"]
    EV --> EX["Ekspor laporan CSV"]
    EV --> DA["Prioritas optimasi"]
```

## 6. Struktur database (ERD)

```mermaid
erDiagram
    WORKSPACES ||--o{ MEMBERSHIPS : "punya anggota"
    USERS ||--o{ MEMBERSHIPS : "tergabung"
    ROLES ||--o{ MEMBERSHIPS : "sebagai"
    WORKSPACES ||--o{ DESTINATIONS : "berisi"
    DESTINATIONS ||--o{ CHANNELS : "punya akun"
    DESTINATIONS ||--o{ CAMPAIGNS : "punya"
    DESTINATIONS ||--o{ INCIDENTS : "mengalami"
    CAMPAIGNS ||--o{ PERSONAS : "menyasar"
    CAMPAIGNS ||--o{ CAMPAIGN_TARGETS : "punya target"
    CAMPAIGNS ||--o{ CAMPAIGN_CHANNELS : "alokasi PESO"
    CHANNELS ||--o{ CAMPAIGN_CHANNELS : "dipakai"
    CHANNELS ||--o{ INTERACTIONS : "menerima"
    INTERACTIONS |o--o{ INCIDENTS : "memicu"
    CAMPAIGN_CHANNELS ||--o{ CONTENTS : "berisi"
    PERSONAS |o--o{ CONTENTS : "untuk"
    CONTENTS ||--o{ ETHICS_REVIEWS : "diaudit"
    CONTENTS ||--o{ METRIC_RECORDS : "diukur"
    CAMPAIGNS ||--o{ EVALUATIONS : "dievaluasi"
    EVALUATIONS ||--o{ EVALUATION_RESULTS : "hasil per target"
    CAMPAIGN_TARGETS ||--o{ EVALUATION_RESULTS : "dinilai"
    EVALUATIONS ||--o{ DECISION_ACTIONS : "menghasilkan"

    WORKSPACES {
        string name
        enum mode "simulation, live"
    }
    CAMPAIGN_CHANNELS {
        int campaign_id FK
        int channel_id FK
        enum peso "Paid, Earned, Shared, Owned"
    }
    CONTENTS {
        int campaign_channel_id FK
        int author_id FK
        string status "Draf ... Terbit"
        int revision
        datetime scheduled_at
    }
    ETHICS_REVIEWS {
        int content_id FK
        int reviewer_id FK
        int revision
        string decision "Lulus, Revisi"
    }
    CAMPAIGN_TARGETS {
        int campaign_id FK
        enum direction "min, max"
    }
```

## 7. Di mana mencari kodenya?

| Kalau ingin mengubah... | Buka file ini |
|---|---|
| Alamat URL | `routes/tourcom.php` |
| Semua aksi halaman (daftar, form, simpan, hapus, ekspor) | `app/Http/Controllers/TourComController.php` |
| Daftar modul, field form, siapa boleh menulis | `app/TourCom/Catalog.php` |
| Aturan validasi dan penyimpanan | `app/TourCom/Records.php` |
| Rumus metrik kinerja | `app/TourCom/Performance.php` |
| Workspace aktif dan cek peran | `app/TourCom/Workspace.php` |
| Data contoh | `app/TourCom/Demo.php`, `database/seeders/DatabaseSeeder.php` |
| Struktur tabel | `database/migrations/2026_11_30_000100_create_tourcom_tables.php` |

## 8. Menjalankan di komputer sendiri

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run build
php artisan serve
```

Seeder membuat satu akun contoh untuk setiap peran (lihat `database/seeders/DatabaseSeeder.php`). Segera ganti kata sandinya jika aplikasi dipakai di luar komputer lokal.
