<?php

namespace App\TourCom;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class Records
{
    public static function check(bool $ok, string $field, string $message): void
    {
        if (! $ok) {
            throw ValidationException::withMessages([$field => $message]);
        }
    }

    private static function validate(Workspace $ws, string $m, array $input): array
    {
        $fields = Catalog::fields($m);
        $rules = [];
        foreach ($fields as $key => $f) {
            $type = $f['type'];
            $more = match (true) {
                str_starts_with($type, '@') => ['integer', 'min:1'], $type === 'opsi' => [Rule::in($f['choices'])],
                $type === 'metric' => [Rule::in(array_keys(Catalog::METRICS))], $type === 'direction' => [Rule::in(['min', 'max'])],
                $type === 'money' => ['numeric', 'decimal:0,2', 'between:0,999999999999'], $type === 'target' => ['numeric', 'decimal:0,4', 'gt:0', 'max:999999999999'],
                $type === 'count' => ['integer', 'min:0', 'max:9999999999'], $type === 'rating' => ['integer', 'between:1,5'], $type === 'score' => ['integer', 'between:0,100'],
                $type === 'email' => ['email', 'max:255'],$type === 'password' => ['string', 'min:8', 'max:72'],
                $type === 'check' => ['boolean'], $type === 'date' => ['date_format:Y-m-d'],
                $type === 'datetime-local' => ['date_format:Y-m-d\TH:i'],
                $type === 'file' => ['file', 'mimes:jpg,jpeg,png,webp,mp4,webm', 'max:10240'],
                default => ['string', 'max:'.match ($key) {
                    'external_ref' => 100,'handle' => 120,'platform' => 60,default => $type === 'textarea' ? 5000 : 255
                }],
            };
            if ($type === 'check') {
                $input[$key] = $input[$key] ?? 0;
            }
            if (($input[$key] ?? null) === '' && $f['optional']) {
                $input[$key] = null;
            }
            $rules[$key] = [$f['optional'] ? 'nullable' : 'required', ...$more];
        }
        $data = Validator::make($input, $rules, [], array_map(fn ($f) => $f['label'], $fields))->validate();
        foreach ($fields as $key => $f) {
            if ($f['optional']) {
                $data[$key] ??= null;
            }
            if ($data[$key] !== null && str_starts_with($f['type'], '@')) {
                $record = $ws->query(substr($f['type'], 1))->where('id', $data[$key])->lockForUpdate()->first();
                self::check((bool) $record, $key, 'Pilihan tidak tersedia dalam workspace ini.');
            }
            if ($data[$key] !== null && $f['type'] === 'datetime-local') {
                $data[$key] = str_replace('T', ' ', $data[$key]).':00';
            }
        }

        return $data;
    }

    public static function save(Workspace $ws, string $m, array $input, ?int $id = null, string $source = 'Manual'): int
    {
        abort_unless($ws->write($m), 403);

        return DB::transaction(function () use ($ws, $m, $input, $id, $source) {
            DB::table('workspaces')->where('id', $ws->item->id)->lockForUpdate()->first();
            // Recheck membership after the serialization lock, including a simultaneous role revocation.
            $ws = new Workspace($ws->item->id);
            abort_unless($ws->write($m), 403);
            $old = $id ? $ws->row($m, $id) : null;
            if ($id) {
                abort_if(in_array($m, ['evaluations', 'ethics_reviews', 'metric_records'], true), 405);
            }
            $d = self::validate($ws, $m, $input);
            if ($old) {
                foreach (Catalog::fields($m) as $key => $field) {
                    if (str_starts_with($field['type'], '@') && ! in_array($key, ['persona_id', 'interaction_id', 'role_id'], true)) {
                        self::check((int) $old->$key === (int) $d[$key], $key, 'Relasi induk tersimpan dan tidak dapat dipindahkan.');
                    }
                }
            }
            if ($m === 'destinations' || $m === 'memberships') {
                $d['workspace_id'] = $ws->item->id;
            }
            if ($m === 'memberships') {
                $role = $ws->row('roles', $d['role_id']);
                self::check($ws->item->mode !== 'live' || $role->name !== 'Student', 'role_id', 'Mahasiswa menggunakan workspace simulasi.');
                if ($old) {
                    self::check((int) $old->user_id !== (int) Auth::id(), 'role_id', 'Pengurus lain dapat mengubah peran Anda.');
                    DB::table('users')->where('id', $old->user_id)->update(['name' => $d['name'], 'updated_at' => now()]);
                    $uid = (int) $old->user_id;
                } else {
                    $email = strtolower($d['email']);
                    $account = DB::table('users')->where('email', $email)->first();
                    if (! $account) {
                        $password = ! empty($d['password']) ? $d['password'] : '123456789';
                        $uid = DB::table('users')->insertGetId(['name' => $d['name'], 'email' => $email, 'password' => Hash::make($password), 'created_at' => now(), 'updated_at' => now()]);
                    } else {
                        $uid = $account->id;
                    }
                }
                $d = ['workspace_id' => $ws->item->id, 'user_id' => $uid, 'role_id' => $role->id];
            }
            if ($m === 'campaigns') {
                self::check($d['end_date'] >= $d['start_date'], 'end_date', 'Tanggal selesai mendahului tanggal mulai.');
                if ($old) {
                    $alloc = $ws->query('campaign_channels')->where('campaign_id', $old->id);
                    self::check($alloc->sum('allocation') <= $d['budget'], 'budget', 'Anggaran lebih kecil dari total alokasi PESO.');
                    $contents = $ws->query('contents')->whereIn('campaign_channel_id', $alloc->select('id'));
                    self::check(! (clone $contents)->where(fn ($q) => $q->whereDate('scheduled_at', '<', $d['start_date'])->orWhereDate('scheduled_at', '>', $d['end_date']))->exists(), 'end_date', 'Periode baru mengecualikan jadwal konten.');
                    self::check(! $ws->query('metric_records')->whereIn('content_id', $contents->select('id'))->where(fn ($q) => $q->where('period_start', '<', $d['start_date'])->orWhere('period_end', '>', $d['end_date']))->exists(), 'end_date', 'Periode baru mengecualikan hasil pengukuran.');
                }
            }
            if ($m === 'campaign_targets' && $old) {
                self::check(! $ws->query('evaluation_results')->where('campaign_target_id', $id)->exists(), 'metric', 'Target sudah digunakan dalam evaluasi dan dikunci.');
            }
            if ($m === 'campaign_channels') {
                $c = $ws->row('campaigns', $d['campaign_id']);
                $ch = $ws->row('channels', $d['channel_id']);
                self::check($c->destination_id == $ch->destination_id, 'channel_id', 'Kanal dan kampanye harus berasal dari destinasi yang sama.');
                $total = $ws->query($m)->where('campaign_id', $c->id)->when($id, fn ($q) => $q->where('id', '<>', $id))->sum('allocation');
                self::check($total + $d['allocation'] <= $c->budget, 'allocation', 'Total alokasi melampaui anggaran kampanye.');
            }
            if ($m === 'interactions') {
                self::check($d['response_due'] >= $d['received_at'], 'response_due', 'Tenggat harus sesudah pesan diterima.');
                self::check((bool) $d['responded_at'] === (bool) $d['reply'], 'reply', 'Isi tanggapan dan waktu respons secara berpasangan.');
                self::check(! $d['responded_at'] || ($d['responded_at'] >= $d['received_at'] && $d['responded_at'] <= now()->format('Y-m-d H:i:s')), 'responded_at', 'Waktu respons harus sesudah pesan diterima dan tidak di masa depan.');
                $d['status'] = ! $d['responded_at'] ? 'Terbuka' : ($d['responded_at'] <= $d['response_due'] ? 'Tepat waktu' : 'Terlambat');
            }
            if ($m === 'incidents' && $d['interaction_id']) {
                $i = $ws->row('interactions', $d['interaction_id']);
                self::check($ws->row('channels', $i->channel_id)->destination_id == $d['destination_id'], 'interaction_id', 'Interaksi berasal dari destinasi berbeda.');
            }
            if ($m === 'contents') {
                self::check(! $old || $old->status !== 'Terbit', 'caption', 'Konten yang sudah terbit dikunci.');
                $campaign = $ws->row('campaigns', $ws->row('campaign_channels', $d['campaign_channel_id'])->campaign_id);
                self::check(! $d['persona_id'] || $ws->row('personas', $d['persona_id'])->campaign_id == $campaign->id, 'persona_id', 'Persona harus berasal dari kampanye ini.');
                $date = substr($d['scheduled_at'], 0, 10);
                self::check($date >= $campaign->start_date && $date <= $campaign->end_date, 'scheduled_at', 'Jadwal di luar periode kampanye.');
                $uploaded = $d['media'] ?? null;
                unset($d['media']);
                if ($uploaded instanceof UploadedFile) {
                    $stored = Storage::disk('public')->putFile('tourcom-media', $uploaded);
                    $d['media_path'] = 'storage/'.$stored;
                    if ($old && ! empty($old->media_path) && str_starts_with($old->media_path, 'storage/')) {
                        Storage::disk('public')->delete(substr($old->media_path, 8));
                    }
                } elseif (! empty($input['remove_media']) && $old) {
                    if (! empty($old->media_path) && str_starts_with($old->media_path, 'storage/')) {
                        Storage::disk('public')->delete(substr($old->media_path, 8));
                    }
                    $d['media_path'] = null;
                }
                $d['author_id'] = Auth::id();
                $d['revision'] = $old ? $old->revision + 1 : 1;
                $d['status'] = 'Draf';
            }
            if ($m === 'ethics_reviews') {
                $c = $ws->row('contents', $d['content_id']);
                self::check($c->status === 'Menunggu audit', 'content_id', 'Ajukan versi draf untuk audit terlebih dahulu.');
                self::check($c->author_id != Auth::id(), 'content_id', 'Audit perlu dilakukan oleh orang lain.');
                if ($d['decision'] === 'Lulus') {
                    foreach (Catalog::ETHICS as $k => $label) {
                        self::check((bool) $d[$k], $k, 'Semua aspek harus terpenuhi untuk lulus audit.');
                    }
                }
                $d += ['reviewer_id' => Auth::id(), 'revision' => $c->revision, 'reviewed_at' => now()];
                DB::table('contents')->where('id', $c->id)->update(['status' => $d['decision'] === 'Lulus' ? 'Disetujui' : 'Perlu revisi', 'updated_at' => now()]);
            }
            if ($m === 'metric_records') {
                $c = $ws->row('contents', $d['content_id']);
                $campaign = $ws->row('campaigns', $ws->row('campaign_channels', $c->campaign_channel_id)->campaign_id);
                self::check($c->status === 'Terbit', 'content_id', 'Kinerja hanya untuk konten yang telah terbit.');
                self::check($d['period_start'] >= substr($c->published_at, 0, 10) && $d['period_end'] >= $d['period_start'] && $d['period_end'] <= min($campaign->end_date, now()->toDateString()), 'period_end', 'Periode harus sejak publikasi, berada dalam kampanye, dan telah berlangsung.');
                self::check(! $ws->query($m)->where('content_id', $c->id)->where('period_start', '<=', $d['period_end'])->where('period_end', '>=', $d['period_start'])->exists(), 'period_start', 'Periode konten ini bertumpang tindih dengan data yang sudah ada.');
                $d['data_source'] = $source;
            }
            if ($m === 'evaluations') {
                if ($d['student_id'] || $d['grade'] !== null) {
                    abort_unless($ws->has('Administrator', 'Lecturer'), 403);
                    self::check($d['student_id'] && $d['grade'] !== null, 'grade', 'Pilih mahasiswa dan isi nilai.');
                }
                self::check($ws->query('campaign_targets')->where('campaign_id', $d['campaign_id'])->exists(), 'campaign_id', 'Tambahkan target SMART sebelum evaluasi.');
                $d += ['evaluated_at' => now(), 'evaluator_id' => Auth::id()];
            }
            if ($m === 'decision_actions') {
                $scores = [];
                $weights = [];
                $priority = 0;
                foreach (['impact', 'urgency', 'feasibility'] as $k) {
                    $scores[$k] = (int) $d[$k];
                    $weights[$k] = (int) $d['w_'.$k];
                    $priority += $scores[$k] * $weights[$k] / 100;
                    unset($d[$k],$d['w_'.$k]);
                }
                self::check(array_sum($weights) === 100, 'w_impact', 'Total bobot harus 100%.');
                $d += ['criteria_scores' => json_encode($scores), 'criteria_weights' => json_encode($weights), 'priority_score' => round($priority, 2)];
            }
            $unique = match ($m) {
                'memberships' => ['workspace_id', 'user_id', 'role_id'],'channels' => ['destination_id', 'platform', 'handle'],'campaign_channels' => ['campaign_id', 'channel_id', 'peso'],'campaign_targets' => ['campaign_id', 'metric'],'interactions' => ['channel_id', 'external_ref'],default => []
            };
            if ($unique) {
                $q = $ws->query($m)->when($id, fn ($q) => $q->where('id', '<>', $id));
                foreach ($unique as $k) {
                    $q->where($k, $d[$k]);
                }
                self::check(! $q->exists(), $unique[count($unique) - 1], 'Kombinasi ini sudah terdaftar.');
            }
            $d['updated_at'] = now();
            if ($id) {
                DB::table($m)->where('id', $id)->update($d);
                Performance::invalidate($ws->item->id);

                return $id;
            }
            $id = DB::table($m)->insertGetId($d + ['created_at' => now()]);
            if ($m === 'evaluations') {
                Performance::snapshot($ws, $d['campaign_id'], $id);
            }
            Performance::invalidate($ws->item->id);

            return $id;
        }, 3);
    }

    public static function delete(Workspace $ws, string $m, int $id): void
    {
        abort_unless($ws->canDelete($m), 403);

        DB::transaction(function () use ($ws, $m, $id): void {
            DB::table('workspaces')->where('id', $ws->item->id)->lockForUpdate()->first();
            $ws = new Workspace($ws->item->id);
            abort_unless($ws->canDelete($m), 403);

            $row = $ws->row($m, $id);
            if ($m === 'contents') {
                self::check($row->status !== 'Terbit', 'status', 'Konten yang sudah terbit dikunci dan tidak dapat dihapus.');
            }

            $children = match ($m) {
                'destinations' => [['channels', 'destination_id'], ['campaigns', 'destination_id'], ['incidents', 'destination_id']],
                'channels' => [['campaign_channels', 'channel_id'], ['interactions', 'channel_id']],
                'campaigns' => [['personas', 'campaign_id'], ['campaign_targets', 'campaign_id'], ['campaign_channels', 'campaign_id'], ['evaluations', 'campaign_id']],
                'personas' => [['contents', 'persona_id']],
                'campaign_targets' => [['evaluation_results', 'campaign_target_id']],
                'campaign_channels' => [['contents', 'campaign_channel_id']],
                'interactions' => [['incidents', 'interaction_id']],
                'contents' => [['ethics_reviews', 'content_id'], ['metric_records', 'content_id']],
                default => [],
            };

            foreach ($children as [$childTable, $fk]) {
                self::check(! $ws->query($childTable)->where($fk, $id)->exists(), 'id', 'Data masih memiliki relasi aktif dan tidak dapat dihapus.');
            }

            if ($m === 'contents' && ! empty($row->media_path) && str_starts_with($row->media_path, 'storage/')) {
                Storage::disk('public')->delete(substr($row->media_path, 8));
            }

            DB::table($m)->where('id', $id)->delete();
            Performance::invalidate($ws->item->id);
        }, 3);
    }
}
