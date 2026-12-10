<?php

namespace App\TourCom;

final class Catalog
{
    public const GROUPS = [
        'Perencanaan' => ['destinations', 'channels', 'campaigns', 'personas', 'campaign_targets', 'campaign_channels'],
        'Komunikasi' => ['interactions', 'incidents', 'contents', 'ethics_reviews'],
        'Pengukuran' => ['metric_records', 'evaluations', 'decision_actions'],
        'Administrasi' => ['memberships'],
    ];

    public const TITLES = [
        'destinations' => 'Destinasi', 'channels' => 'Kanal destinasi', 'campaigns' => 'Kampanye', 'personas' => 'Persona audiens',
        'campaign_targets' => 'Target SMART', 'campaign_channels' => 'Alokasi PESO', 'interactions' => 'Interaksi & SLA', 'incidents' => 'Insiden reputasi',
        'contents' => 'Kalender editorial', 'ethics_reviews' => 'Audit etika', 'metric_records' => 'Kinerja konten', 'evaluations' => 'Evaluasi SMART',
        'decision_actions' => 'Prioritas optimasi', 'memberships' => 'Anggota & peran',
    ];

    public const HELP = [
        'destinations' => 'Profil destinasi yang menjadi studi kasus dalam workspace.',
        'channels' => 'Daftarkan akun media yang digunakan setiap destinasi.',
        'campaigns' => 'Tetapkan periode, anggaran, dan nilai pemesanan untuk satu kampanye.',
        'personas' => 'Hubungkan kebutuhan audiens dengan pesan utama kampanye.',
        'campaign_targets' => 'Pilih indikator, arah keberhasilan, dan nilai sasaran selama periode kampanye.',
        'campaign_channels' => 'Alokasikan anggaran pada kanal Paid, Earned, Shared, atau Owned.',
        'interactions' => 'Catat percakapan, sentimen, tenggat respons, dan tindak lanjut.',
        'incidents' => 'Hubungkan insiden dengan interaksi pemicu dan catat mitigasinya.',
        'contents' => 'Susun draf, jadwalkan konten, dan catat publikasi manual setelah audit.',
        'ethics_reviews' => 'Periksa kelima aspek untuk versi konten yang akan dipublikasikan.',
        'metric_records' => 'Catat hasil per konten terbit. Periode untuk konten yang sama harus terpisah.',
        'evaluations' => 'Simpan hasil pengukuran terhadap target kampanye dan ekspor laporannya.',
        'decision_actions' => 'Urutkan tindak lanjut berdasarkan dampak, urgensi, dan kelayakan.',
        'memberships' => 'Atur akun dan peran yang berlaku di workspace ini.',
    ];

    public const COUNTS = ['impressions', 'reach', 'clicks', 'likes', 'comments', 'shares', 'saves', 'leads', 'bookings'];

    public const METRICS = [
        'impressions' => 'Impresi', 'reach' => 'Jangkauan kumulatif', 'clicks' => 'Klik', 'leads' => 'Prospek', 'bookings' => 'Pemesanan',
        'engagements' => 'Interaksi konten', 'ctr' => 'CTR (%)', 'er' => 'Engagement rate per jangkauan (%)', 'conversion' => 'Konversi klik ke pemesanan (%)',
        'spend' => 'Biaya (Rp)', 'revenue' => 'Pendapatan (Rp)', 'cpc' => 'Biaya per klik (Rp)', 'cpa' => 'Biaya per pemesanan (Rp)', 'roas' => 'ROAS (×)', 'roi' => 'ROI pemasaran (%)',
    ];

    public const ETHICS = ['privacy' => 'Privasi dan persetujuan', 'copyright' => 'Hak cipta dan atribusi', 'sponsor' => 'Transparansi sponsor', 'accessibility' => 'Aksesibilitas konten', 'ai_ethics' => 'Etika penggunaan AI'];

    public const STUDENT_WRITE = ['campaigns', 'personas', 'campaign_targets', 'campaign_channels', 'interactions', 'incidents', 'contents', 'metric_records', 'evaluations', 'decision_actions'];

    public const WRITE = [
        'destinations' => ['Lecturer', 'Destination Manager'], 'channels' => ['Lecturer', 'Destination Manager'],
        'campaigns' => ['Lecturer', 'Destination Manager'], 'personas' => ['Lecturer', 'Destination Manager'], 'campaign_targets' => ['Lecturer', 'Destination Manager'], 'campaign_channels' => ['Lecturer', 'Destination Manager'],
        'interactions' => ['Community Manager'], 'incidents' => ['Community Manager', 'Destination Manager'], 'contents' => ['Content Creator'],
        'ethics_reviews' => ['Ethics Reviewer', 'Lecturer'], 'metric_records' => ['Digital Analyst'], 'evaluations' => ['Digital Analyst', 'Lecturer', 'Destination Manager'],
        'decision_actions' => ['Digital Analyst', 'Destination Manager'], 'memberships' => [],
    ];

    /**
     * @var array<string, array<string, array{label: string, type: string, optional: bool, choices: list<string>}>>
     */
    private static array $fieldCache = [];

    public static function fields(string $module): array
    {
        if (isset(self::$fieldCache[$module])) {
            return self::$fieldCache[$module];
        }

        $spec = match ($module) {
            'destinations' => ['name' => 'Nama destinasi|text', 'location' => 'Lokasi|text', 'description' => 'Profil destinasi|textarea'],
            'channels' => ['destination_id' => 'Destinasi|@destinations', 'platform' => 'Platform|text', 'handle' => 'Akun atau alamat kanal|text'],
            'campaigns' => ['destination_id' => 'Destinasi|@destinations', 'name' => 'Nama kampanye|text', 'start_date' => 'Tanggal mulai|date', 'end_date' => 'Tanggal selesai|date', 'budget' => 'Anggaran (Rp)|money', 'booking_value' => 'Nilai per pemesanan (Rp)|money', 'status' => 'Status|opsi|Direncanakan,Aktif,Selesai'],
            'personas' => ['campaign_id' => 'Kampanye|@campaigns', 'name' => 'Nama persona|text', 'needs' => 'Kebutuhan audiens|textarea', 'message' => 'Pesan utama|textarea'],
            'campaign_targets' => ['campaign_id' => 'Kampanye|@campaigns', 'metric' => 'Indikator|metric', 'target_value' => 'Nilai target|target', 'direction' => 'Arah target|direction'],
            'campaign_channels' => ['campaign_id' => 'Kampanye|@campaigns', 'channel_id' => 'Kanal destinasi|@channels', 'peso' => 'Jenis media PESO|opsi|Paid,Earned,Shared,Owned', 'allocation' => 'Alokasi (Rp)|money'],
            'interactions' => ['channel_id' => 'Kanal|@channels', 'external_ref' => 'Referensi pesan|text', 'mention_text' => 'Pesan atau mention|textarea', 'sentiment' => 'Sentimen|opsi|Positif,Netral,Negatif', 'received_at' => 'Diterima pada|datetime-local', 'response_due' => 'Batas respons|datetime-local', 'responded_at' => 'Waktu respons|datetime-local?', 'reply' => 'Tanggapan|textarea?'],
            'incidents' => ['destination_id' => 'Destinasi|@destinations', 'interaction_id' => 'Interaksi pemicu|@interactions?', 'risk_score' => 'Risiko (0–100)|score', 'response' => 'Respons dan tindak lanjut|textarea', 'status' => 'Status|opsi|Terbuka,Dalam penanganan,Selesai'],
            'contents' => ['campaign_channel_id' => 'Kanal kampanye|@campaign_channels', 'persona_id' => 'Persona|@personas?', 'format' => 'Format|opsi|Reel,Video,Poster,Artikel,Foto,Carousel,Story', 'caption' => 'Naskah atau caption|textarea', 'cta' => 'Ajakan bertindak (CTA)|text', 'media' => 'Poster atau media konten (JPG, PNG, WEBP, MP4 · maks. 10 MB)|file?', 'scheduled_at' => 'Jadwal publikasi (WIB)|datetime-local'],
            'ethics_reviews' => ['content_id' => 'Konten yang diaudit|@contents'] + array_map(fn ($label) => $label.'|check', self::ETHICS) + ['decision' => 'Keputusan|opsi|Lulus,Revisi', 'notes' => 'Catatan dan alasan|textarea'],
            'metric_records' => ['content_id' => 'Konten terbit|@contents', 'period_start' => 'Awal periode|date', 'period_end' => 'Akhir periode|date'] +
                array_combine(self::COUNTS, array_map(fn ($s) => $s.'|count', ['Impresi', 'Jangkauan', 'Klik', 'Suka', 'Komentar', 'Bagikan', 'Simpan', 'Prospek', 'Pemesanan'])) +
                ['spend' => 'Biaya aktual (Rp)|money', 'revenue' => 'Pendapatan teratribusi (Rp)|money'],
            'evaluations' => ['campaign_id' => 'Kampanye|@campaigns', 'summary' => 'Kesimpulan dan rekomendasi|textarea', 'student_id' => 'Mahasiswa yang dinilai|@students?', 'grade' => 'Nilai praktik (0–100)|score?'],
            'decision_actions' => ['evaluation_id' => 'Evaluasi|@evaluations', 'title' => 'Tindakan optimasi|text', 'impact' => 'Dampak (1–5)|rating', 'urgency' => 'Urgensi (1–5)|rating', 'feasibility' => 'Kelayakan (1–5)|rating', 'w_impact' => 'Bobot dampak (%)|score', 'w_urgency' => 'Bobot urgensi (%)|score', 'w_feasibility' => 'Bobot kelayakan (%)|score', 'status' => 'Status|opsi|Direncanakan,Berjalan,Selesai'],
            'memberships' => ['name' => 'Nama pengguna|text', 'email' => 'Email pengguna|email', 'password' => 'Kata sandi untuk akun baru (kosongkan untuk default 123456789)|password?', 'role_id' => 'Peran|@roles'],
        };

        return self::$fieldCache[$module] = array_map(function ($v) {
            [$label,$kind,$choices] = array_pad(explode('|', $v), 3, '');

            return ['label' => $label, 'type' => rtrim($kind, '?'), 'optional' => str_ends_with($kind, '?'), 'choices' => $choices ? explode(',', $choices) : []];
        }, $spec);
    }
}
