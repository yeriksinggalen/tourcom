<?php

namespace App\TourCom;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class Demo
{
    // Called only while creating a new simulation workspace, inside the setup transaction.
    public static function fill(int $workspace, int $admin): void
    {
        $now = now('Asia/Jakarta');
        $date = fn ($i) => $now->copy()->addDays($i)->toDateString();
        $at = fn ($i, $hour) => $date($i).' '.$hour.':00';
        $add = fn ($t, $data) => DB::table($t)->insertGetId($data + ['created_at' => $now, 'updated_at' => $now]);
        $reviewer = $add('users', ['name' => 'Rani · Reviewer simulasi', 'email' => 'sim-'.Str::uuid().'@example.invalid', 'password' => Hash::make('123456789')]);
        $add('memberships', ['user_id' => $reviewer, 'role_id' => DB::table('roles')->where('name', 'Ethics Reviewer')->value('id'), 'workspace_id' => $workspace]);
        $dst = $add('destinations', ['workspace_id' => $workspace, 'name' => 'Kota Lama Semarang', 'location' => 'Semarang, Jawa Tengah', 'description' => 'Kawasan heritage perkotaan dengan tur jalan kaki, galeri, dan komunitas pemandu lokal. Data workspace ini merupakan simulasi perkuliahan PAR 307.']);
        $ig = $add('channels', ['destination_id' => $dst, 'platform' => 'Instagram', 'handle' => '@kotalama.walks']);
        $tiktok = $add('channels', ['destination_id' => $dst, 'platform' => 'TikTok', 'handle' => '@kotalama.tiktok']);
        $web = $add('channels', ['destination_id' => $dst, 'platform' => 'Website', 'handle' => 'Portal wisata destinasi']);
        $camp = $add('campaigns', ['destination_id' => $dst, 'name' => 'Jalan Pagi Kota Lama', 'start_date' => $date(-20), 'end_date' => $date(20), 'budget' => 12500000, 'booking_value' => 150000, 'status' => 'Aktif']);
        $add('campaigns', ['destination_id' => $dst, 'name' => 'Akhir Pekan di Galeri', 'start_date' => $date(3), 'end_date' => $date(30), 'budget' => 6000000, 'booking_value' => 85000, 'status' => 'Direncanakan']);
        $persona = $add('personas', ['campaign_id' => $camp, 'name' => 'Penjelajah akhir pekan', 'needs' => 'Rute pendek, titik temu jelas, dan akses transportasi umum.', 'message' => 'Temukan kisah lokal dalam satu pagi bersama pemandu warga.']);
        $add('campaign_targets', ['campaign_id' => $camp, 'metric' => 'ctr', 'target_value' => 3, 'direction' => 'min']);
        $add('campaign_targets', ['campaign_id' => $camp, 'metric' => 'bookings', 'target_value' => 120, 'direction' => 'min']);
        $paid = $add('campaign_channels', ['campaign_id' => $camp, 'channel_id' => $ig, 'peso' => 'Paid', 'allocation' => 7500000]);
        $tiktokCh = $add('campaign_channels', ['campaign_id' => $camp, 'channel_id' => $tiktok, 'peso' => 'Shared', 'allocation' => 1500000]);
        $add('campaign_channels', ['campaign_id' => $camp, 'channel_id' => $web, 'peso' => 'Owned', 'allocation' => 2500000]);
        $content = function ($caption, $offset, $status, string $format = 'Reel', ?string $media = null, ?int $channel = null) use ($add, $paid, $persona, $admin, $at) {
            return $add('contents', ['campaign_channel_id' => $channel ?? $paid, 'persona_id' => $persona, 'author_id' => $admin, 'format' => $format, 'caption' => $caption, 'cta' => 'Lihat jadwal tur dan pesan tempat.', 'media_path' => $media, 'scheduled_at' => $at($offset, '07:00'), 'published_at' => $status === 'Terbit' ? $at($offset, '07:05') : null, 'status' => $status, 'revision' => 1]);
        };
        $post = $content('Tiga sudut Kota Lama yang paling hidup sebelum pukul sembilan.', -10, 'Terbit', 'Foto', 'tourcom/samples/ig-feed-heritage.jpg');
        $add('ethics_reviews', array_fill_keys(array_keys(Catalog::ETHICS), 1) + ['content_id' => $post, 'reviewer_id' => $reviewer, 'revision' => 1, 'decision' => 'Lulus', 'notes' => 'Izin gambar, atribusi musik, dan takarir sudah diperiksa.', 'reviewed_at' => $at(-11, '16:00')]);
        $content('Rute ramah pejalan kaki dari stasiun menuju titik temu tur.', 2, 'Menunggu audit', 'Story', 'tourcom/samples/ig-story-rute-stasiun.jpg');
        $content('Cerita di balik jendela galeri tua bersama pemandu lokal — hadir di tur akhir pekan Kota Lama.', 4, 'Draf', 'Poster', 'tourcom/samples/poster-kota-lama.jpg');
        $tiktokPost = $content('POV pagi di Semarang: 3 sudut galeri tua paling estetik untuk tur jalan kaki akhir pekan.', -1, 'Disetujui', 'Reel', 'tourcom/samples/tiktok-reel-galeri.jpg', $tiktokCh);
        $add('ethics_reviews', array_fill_keys(array_keys(Catalog::ETHICS), 1) + ['content_id' => $tiktokPost, 'reviewer_id' => $reviewer, 'revision' => 1, 'decision' => 'Lulus', 'notes' => 'Visual video vertikal, teks aman terbaca, dan atribusi musik lokal tercantum.', 'reviewed_at' => $at(-2, '15:00')]);
        $series = [6200, 8450, 7500, 12200, 10100, 14500, 17300];
        foreach ($series as $index => $n) {
            $day = $date($index - 6);
            $book = 8 + $index * 2;
            $add('metric_records', ['content_id' => $post, 'period_start' => $day, 'period_end' => $day, 'impressions' => $n, 'reach' => round($n * .72), 'clicks' => round($n * .037), 'likes' => round($n * .026), 'comments' => 17 + $index, 'shares' => 23 + $index, 'saves' => 50 + $index * 3, 'leads' => 45 + $index * 4, 'bookings' => $book, 'spend' => 240000 + $index * 10000, 'revenue' => $book * 150000, 'data_source' => 'Simulasi']);
        }
        $i = $add('interactions', ['channel_id' => $ig, 'external_ref' => 'SIM-IG-001', 'mention_text' => 'Di mana titik temu untuk pengunjung yang menggunakan kursi roda?', 'sentiment' => 'Netral', 'received_at' => $at(-1, '09:00'), 'response_due' => $at(-1, '12:00'), 'status' => 'Terbuka']);
        $add('incidents', ['destination_id' => $dst, 'interaction_id' => $i, 'risk_score' => 75, 'response' => 'Verifikasi jalur akses sementara dengan pemandu, lalu perbarui informasi titik temu.', 'status' => 'Dalam penanganan']);
        $add('interactions', ['channel_id' => $ig, 'external_ref' => 'SIM-IG-002', 'mention_text' => 'Pemandunya informatif dan rutenya nyaman.', 'sentiment' => 'Positif', 'received_at' => $at(-2, '10:00'), 'response_due' => $at(-2, '14:00'), 'responded_at' => $at(-2, '10:30'), 'reply' => 'Terima kasih sudah mengikuti tur bersama warga.', 'status' => 'Tepat waktu']);
        $ev = $add('evaluations', ['campaign_id' => $camp, 'evaluator_id' => $admin, 'evaluated_at' => $now, 'summary' => 'CTR melampaui sasaran awal. Perjelas alur pemesanan dan informasi akses menuju titik temu.']);
        $ws = new Workspace($workspace);
        Performance::snapshot($ws, $camp, $ev);
        $add('decision_actions', ['evaluation_id' => $ev, 'title' => 'Sederhanakan halaman pemesanan tur', 'criteria_scores' => json_encode(['impact' => 5, 'urgency' => 4, 'feasibility' => 4]), 'criteria_weights' => json_encode(['impact' => 40, 'urgency' => 35, 'feasibility' => 25]), 'priority_score' => 4.4, 'status' => 'Direncanakan']);
        Performance::invalidate($workspace);
    }
}
