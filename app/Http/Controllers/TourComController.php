<?php

namespace App\Http\Controllers;

use App\TourCom\Catalog;
use App\TourCom\Display;
use App\TourCom\Performance;
use App\TourCom\Records;
use App\TourCom\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class TourComController extends Controller
{
    /**
     * @var array<int, Collection<int, object>>
     */
    private array $cachedSpaces = [];

    public function home(Request $r)
    {
        return Auth::check() ? $this->dashboard($r) : view('tourcom.landing');
    }

    public function landing()
    {
        return Auth::check() ? redirect('/') : view('tourcom.landing');
    }

    public function loginForm()
    {
        return Auth::check() ? redirect('/') : view('tourcom.login');
    }

    public function login(Request $r)
    {
        $d = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $key = 'tc-login:'.hash('sha256', strtolower($d['email']).'|'.$r->ip());
        if (RateLimiter::tooManyAttempts($key, 6)) {
            throw ValidationException::withMessages(['email' => 'Coba kembali dalam '.RateLimiter::availableIn($key).' detik.']);
        }
        $remember = (bool) $r->boolean('remember');
        if (! Auth::attempt(['email' => strtolower($d['email']), 'password' => $d['password']], $remember)) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['email' => 'Email atau kata sandi belum sesuai.']);
        }
        RateLimiter::clear($key);
        $r->session()->regenerate();
        if ($d['password'] === '123456789') {
            $r->session()->put('using_default_password', true);
        } else {
            $r->session()->forget('using_default_password');
        }

        return redirect('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/masuk');
    }

    public function account(Request $r)
    {
        $ws = $this->workspace($r);
        $spaces = $this->listWorkspaces();

        return view('tourcom.account', compact('ws', 'spaces'));
    }

    public function password(Request $r)
    {
        $d = $r->validate(['current_password' => 'required|current_password', 'password' => 'required|string|min:8|max:72|confirmed']);
        $r->user()->forceFill(['password' => Hash::make($d['password'])])->save();
        $r->session()->regenerate();
        if ($d['password'] === '123456789') {
            $r->session()->put('using_default_password', true);
        } else {
            $r->session()->forget('using_default_password');
        }

        return back()->with('ok', 'Kata sandi diperbarui.');
    }

    private function listWorkspaces()
    {
        $uid = (int) Auth::id();

        return $this->cachedSpaces[$uid] ??= DB::table('workspaces')->whereExists(function ($q) use ($uid) {
            $q->selectRaw('1')->from('memberships')->join('roles', 'roles.id', '=', 'memberships.role_id')->whereColumn('workspace_id', 'workspaces.id')->where('user_id', $uid)
                ->where(fn ($q) => $q->where('workspaces.mode', 'simulation')->orWhere('roles.name', '<>', 'Student'));
        })->orderBy('name')->get();
    }

    public function dashboard(Request $r)
    {
        $spaces = $this->listWorkspaces();
        if ($spaces->isEmpty()) {
            return view('tourcom.empty');
        }
        if (! $spaces->contains('id', $r->session()->get('workspace'))) {
            $r->session()->put('workspace', $spaces->first()->id);
        }
        $ws = new Workspace($r->session()->get('workspace'));
        $data = Performance::totals($ws);
        $campaigns = $ws->query('campaigns')->orderByDesc('start_date')->limit(5)->get();
        $ws->preloadLabels('destinations', $campaigns->pluck('destination_id'));
        $risk = $ws->query('incidents')->where('status', '<>', 'Selesai')->where('risk_score', '>=', 70)->count();
        $late = $ws->query('interactions')->whereNull('responded_at')->where('response_due', '<', now())->count();
        $pending = $ws->query('contents')->where('status', 'Menunggu audit')->count();
        $alerts = [
            ['contents', 'Menunggu audit etika', $pending, 'Menunggu audit'],
            ['interactions', 'Melewati tenggat respons', $late, 'lewat_sla'],
            ['incidents', 'Insiden risiko tinggi', $risk, 'risiko_tinggi'],
        ];
        if ($ws->has('Content Creator') || ($ws->item->mode === 'simulation' && $ws->has('Student'))) {
            $revision = $ws->query('contents')->where('status', 'Perlu revisi')->count();
            $approved = $ws->query('contents')->where('status', 'Disetujui')->count();
            $alerts = [
                ['contents', 'Konten perlu revisi', $revision, 'Perlu revisi'],
                ['contents', 'Siap dicatat terbit', $approved, 'Disetujui'],
                ...$alerts,
            ];
        } elseif ($ws->has('Digital Analyst') && ! $ws->has('Administrator', 'Lecturer', 'Destination Manager', 'Community Manager')) {
            $openActions = $ws->query('decision_actions')->where('status', '<>', 'Selesai')->count();
            $alerts = [
                ['decision_actions', 'Tindakan optimasi aktif', $openActions, 'Direncanakan'],
                ...$alerts,
            ];
        }
        $todayKey = now()->toDateString();
        $ver = Performance::cacheVersion($ws->item->id);
        $dailyImpressions = Cache::remember("tourcom:days:{$ws->item->id}:{$ver}:{$todayKey}", now()->addMinutes(5), function () use ($ws) {
            $startDay = now()->subDays(6)->toDateString();
            $endDay = now()->toDateString();

            return $ws->query('metric_records')
                ->whereBetween('period_end', [$startDay, $endDay])
                ->selectRaw('DATE(period_end) as day_key, COALESCE(SUM(impressions), 0) as total')
                ->groupBy('day_key')
                ->pluck('total', 'day_key')
                ->all();
        });
        $days = collect(range(6, 0))->map(function ($offset) use ($dailyImpressions): array {
            $date = now()->subDays($offset);
            $key = $date->toDateString();

            return ['day' => $date->translatedFormat('D'), 'date' => $date->format('d/m'), 'value' => (int) ($dailyImpressions[$key] ?? 0)];
        });
        $recentMedia = $ws->query('contents')
            ->whereNotNull('media_path')
            ->orderByDesc('id')
            ->limit(4)
            ->get(['id', 'format', 'caption', 'media_path', 'status', 'scheduled_at']);

        return view('tourcom.dashboard', compact('spaces', 'ws', 'data', 'campaigns', 'risk', 'late', 'pending', 'alerts', 'days', 'recentMedia'));
    }

    public function switchSpace(Request $r)
    {
        $ws = new Workspace((int) $r->input('workspace'));
        $r->session()->put('workspace', $ws->item->id);

        return redirect('/');
    }

    public function createSpace(Request $r)
    {
        $ws = $this->workspace($r);
        abort_unless($ws->has('Administrator'), 403);
        $d = $r->validate(['name' => 'required|string|max:160', 'mode' => 'required|in:simulation,live']);
        $id = DB::transaction(function () use ($d) {
            $id = DB::table('workspaces')->insertGetId($d + ['created_at' => now(), 'updated_at' => now()]);
            DB::table('memberships')->insert(['workspace_id' => $id, 'user_id' => Auth::id(), 'role_id' => DB::table('roles')->where('name', 'Administrator')->value('id'), 'created_at' => now(), 'updated_at' => now()]);

            return $id;
        });
        $r->session()->put('workspace', $id);

        return redirect('/')->with('ok', 'Workspace baru siap.');
    }

    private function workspace(Request $r): Workspace
    {
        return new Workspace((int) $r->session()->get('workspace'));
    }

    private function module(Request $r, string $module, bool $write = false): Workspace
    {
        abort_unless(isset(Catalog::TITLES[$module]), 404);
        $ws = $this->workspace($r);
        abort_unless($write ? $ws->write($module) : $ws->read($module), 403);

        return $ws;
    }

    public function index(Request $r, string $module)
    {
        $ws = $this->module($r, $module);
        $q = $ws->query($module);
        $search = (string) $r->query('q', '');
        $status = (string) $r->query('status', '');
        $statusChoices = match ($module) {
            'campaigns' => ['Direncanakan' => 'Direncanakan', 'Aktif' => 'Aktif', 'Selesai' => 'Selesai'],
            'contents' => ['Draf' => 'Draf', 'Menunggu audit' => 'Menunggu audit', 'Disetujui' => 'Disetujui', 'Perlu revisi' => 'Perlu revisi', 'Terbit' => 'Terbit'],
            'interactions' => ['Terbuka' => 'Terbuka', 'Tepat waktu' => 'Tepat waktu', 'Terlambat' => 'Terlambat', 'lewat_sla' => 'Lewat SLA'],
            'incidents' => ['Terbuka' => 'Terbuka', 'Dalam penanganan' => 'Dalam penanganan', 'Selesai' => 'Selesai', 'risiko_tinggi' => 'Risiko tinggi (≥ 70)'],
            'ethics_reviews' => ['Lulus' => 'Lulus', 'Revisi' => 'Revisi'],
            'decision_actions' => ['Direncanakan' => 'Direncanakan', 'Berjalan' => 'Berjalan', 'Selesai' => 'Selesai'],
            default => [],
        };
        if ($status !== '' && isset($statusChoices[$status])) {
            if ($module === 'interactions' && $status === 'lewat_sla') {
                $q->whereNull('responded_at')->where('response_due', '<', now());
            } elseif ($module === 'incidents' && $status === 'risiko_tinggi') {
                $q->where('status', '<>', 'Selesai')->where('risk_score', '>=', 70);
            } elseif ($module === 'ethics_reviews') {
                $q->where('decision', $status);
            } else {
                $q->where('status', $status);
            }
        }
        $text = match ($module) {
            'destinations','campaigns','personas' => ['name'],'channels' => ['platform', 'handle'],'interactions' => ['mention_text', 'external_ref', 'sentiment'],'incidents' => ['response', 'status'],'contents' => ['caption', 'status'],'ethics_reviews' => ['decision', 'notes'],'evaluations' => ['summary'],'decision_actions' => ['title', 'status'],'campaign_targets' => ['metric'],'campaign_channels' => ['peso'],'metric_records' => ['data_source'],default => []
        };
        if ($search !== '') {
            if ($module === 'memberships') {
                $q->whereIn('user_id', DB::table('users')->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'))->select('id'));
            } else {
                $q->where(function ($q) use ($text, $search) {
                    foreach ($text as $s) {
                        $q->orWhere($s, 'like', '%'.$search.'%');
                    }if (ctype_digit($search)) {
                        $q->orWhere('id', (int) $search);
                    }
                });
            }
        }
        if ($module === 'contents') {
            $q->orderBy('scheduled_at', 'desc');
        }
        if ($module === 'decision_actions') {
            $q->orderByDesc('priority_score');
        }
        $rows = $q->orderByDesc('id')->paginate(16)->withQueryString();
        Display::preload($ws, $module, $rows->items());
        $spaces = $this->listWorkspaces();
        $calendar = null;
        if ($module === 'contents') {
            $month = (string) $r->query('bulan', now()->format('Y-m'));
            abort_unless(preg_match('/^(20[0-9]{2})-(0[1-9]|1[0-2])$/', $month), 422);
            $first = Carbon::parse($month.'-01')->startOfDay();
            $items = $ws->query('contents')->whereBetween('scheduled_at', [$first->toDateTimeString(), $first->copy()->endOfMonth()->toDateTimeString()])->orderBy('scheduled_at')->get()->groupBy(fn ($c) => substr($c->scheduled_at, 0, 10));
            $calendar = ['first' => $first, 'items' => $items];
        }

        return view('tourcom.index', compact('ws', 'module', 'rows', 'search', 'status', 'statusChoices', 'spaces', 'calendar'));
    }

    public function form(Request $r, string $module, ?int $id = null)
    {
        $ws = $this->module($r, $module, true);
        $row = $id ? $ws->row($module, $id) : null;
        abort_if($id && in_array($module, ['ethics_reviews', 'metric_records', 'evaluations'], true), 405);
        $fields = Catalog::fields($module);
        if ($module === 'evaluations' && ! $ws->has('Lecturer', 'Administrator')) {
            unset($fields['student_id'],$fields['grade']);
        }
        $values = $row ? (array) $row : [];
        if ($module === 'memberships' && $row) {
            $memberUser = $ws->user((int) $row->user_id);
            $values['name'] = $memberUser?->name ?? '';
            $values['email'] = $memberUser?->email ?? '';
        }
        $options = [];
        foreach ($fields as $k => $f) {
            if (str_starts_with($f['type'], '@')) {
                $options[$k] = $ws->options(substr($f['type'], 1), $module);
                if ($r->filled($k) && isset($options[$k][(int) $r->input($k)])) {
                    $values[$k] = (int) $r->input($k);
                }
            }
        }
        if ($module === 'decision_actions') {
            $weights = $row ? json_decode($row->criteria_weights, true) : ['impact' => 40, 'urgency' => 35, 'feasibility' => 25];
            foreach ($weights as $k => $v) {
                $values['w_'.$k] = $v;
            }
            if ($row) {
                $values += json_decode($row->criteria_scores, true);
            }
        }
        $campaignMap = $module === 'contents' ? [
            'campaign_channels' => $ws->query('campaign_channels')->pluck('campaign_id', 'id')->all(),
            'personas' => $ws->query('personas')->pluck('campaign_id', 'id')->all(),
        ] : [];
        $spaces = $this->listWorkspaces();

        return view('tourcom.form', compact('ws', 'module', 'row', 'fields', 'values', 'options', 'spaces', 'campaignMap'));
    }

    public function store(Request $r, string $module, ?int $id = null)
    {
        $ws = $this->module($r, $module, true);
        $saved = Records::save($ws, $module, $r->all(), $id);

        return redirect("/modul/$module/$saved")->with('ok', 'Data tersimpan.');
    }

    public function destroy(Request $r, string $module, int $id)
    {
        $ws = $this->module($r, $module, true);
        Records::delete($ws, $module, $id);

        return redirect("/modul/$module")->with('ok', 'Data dihapus.');
    }

    public function detail(Request $r, string $module, int $id)
    {
        $ws = $this->module($r, $module);
        $row = $ws->row($module, $id);
        Display::preloadRow($ws, $module, $row);
        $spaces = $this->listWorkspaces();
        $results = $module === 'evaluations' ? $ws->query('evaluation_results')->where('evaluation_id', $id)->get() : collect();
        if ($results->isNotEmpty()) {
            $ws->preloadRows('campaign_targets', $results->pluck('campaign_target_id'));
        }
        $reviews = $module === 'contents' ? $ws->query('ethics_reviews')->where('content_id', $id)->orderByDesc('id')->get() : collect();
        $kpis = $module === 'campaigns' ? Performance::totals($ws, $id) : null;
        $contentPreview = null;
        if ($module === 'contents') {
            $cc = $ws->row('campaign_channels', (int) $row->campaign_channel_id);
            $ch = $ws->row('channels', (int) $cc->channel_id);
            $camp = $ws->row('campaigns', (int) $cc->campaign_id);
            $author = $ws->user((int) $row->author_id);
            $contentPreview = (object) [
                'platform' => $ch->platform,
                'handle' => $ch->handle,
                'peso' => $cc->peso,
                'campaign' => $camp->name,
                'author' => $author?->name ?? 'Tim Konten',
            ];
        }

        return view('tourcom.detail', compact('ws', 'module', 'row', 'spaces', 'results', 'reviews', 'kpis', 'contentPreview'));
    }

    public function transition(Request $r, int $id, string $step)
    {
        DB::transaction(function () use ($r, $id, $step) {
            $ws = $this->module($r, 'contents', true);
            DB::table('workspaces')->where('id', $ws->item->id)->lockForUpdate()->first();
            $ws = $this->module($r, 'contents', true);
            $c = $ws->row('contents', $id);
            if ($step === 'ajukan') {
                Records::check($c->status === 'Draf', 'status', 'Simpan revisi sebagai draf sebelum mengajukan audit.');
                $d = ['status' => 'Menunggu audit'];
            } else {
                $audit = $ws->query('ethics_reviews')->where('content_id', $id)->orderByDesc('id')->first();
                Records::check($c->status === 'Disetujui' && $audit && $audit->revision == $c->revision && $audit->decision === 'Lulus', 'status', 'Versi terbaru wajib lulus audit.');
                $campaign = $ws->row('campaigns', $ws->row('campaign_channels', $c->campaign_channel_id)->campaign_id);
                Records::check($c->scheduled_at <= now()->format('Y-m-d H:i:s') && now()->toDateString() <= $campaign->end_date, 'scheduled_at', 'Publikasi manual dicatat mulai jadwal konten dan selama kampanye.');
                $d = ['status' => 'Terbit', 'published_at' => now()];
            }
            DB::table('contents')->where('id', $id)->update($d + ['updated_at' => now()]);
            Performance::invalidate($ws->item->id);
        });

        return back()->with('ok', 'Status konten diperbarui.');
    }

    public function revoke(Request $r, int $id)
    {
        $ws = $this->module($r, 'memberships', true);
        DB::transaction(function () use ($ws, $id) {
            DB::table('workspaces')->where('id', $ws->item->id)->lockForUpdate()->first();
            $actor = new Workspace($ws->item->id);
            abort_unless($actor->has('Administrator'), 403);
            $m = $actor->row('memberships', $id);
            Records::check($m->user_id != Auth::id(), 'role_id', 'Pengurus lain dapat mengubah peran Anda.');
            DB::table('memberships')->where('id', $id)->delete();
            Performance::invalidate($ws->item->id);
        });

        return redirect('/modul/memberships')->with('ok', 'Akses peran dicabut.');
    }

    public function resetPassword(Request $r, int $id)
    {
        $ws = $this->module($r, 'memberships', true);
        abort_unless($ws->has('Administrator'), 403);
        $m = $ws->row('memberships', $id);
        Records::check($m->user_id != Auth::id(), 'user_id', 'Gunakan halaman Akun untuk mengubah kata sandi sendiri.');
        DB::table('users')->where('id', $m->user_id)->update([
            'password' => Hash::make('123456789'),
            'updated_at' => now(),
        ]);

        return back()->with('ok', 'Kata sandi direset ke default (123456789).');
    }

    public function csvTemplate(Request $r, string $module)
    {
        $this->module($r, $module, true);
        abort_unless(in_array($module, ['interactions', 'metric_records']), 404);

        return $this->csv($module.'-template.csv', [array_keys(Catalog::fields($module))]);
    }

    public function import(Request $r, string $module)
    {
        $ws = $this->module($r, $module, true);
        abort_unless(in_array($module, ['interactions', 'metric_records']), 404);
        $r->validate(['csv' => 'required|file|max:2048']);
        $file = fopen($r->file('csv')->getRealPath(), 'rb');
        try {
            $keys = array_keys(Catalog::fields($module));
            $header = fgetcsv($file, 0, ',', '"', '');
            if ($header) {
                $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', $header[0]);
            }
            Records::check($header === $keys, 'csv', 'Nama dan urutan kolom harus sesuai template CSV.');
            $count = DB::transaction(function () use ($file, $keys, $ws, $module) {
                $count = 0;
                $line = 1;
                while (($cells = fgetcsv($file, 0, ',', '"', '')) !== false) {
                    $line++;
                    if ($cells === [null]) {
                        continue;
                    }
                    Records::check($count < 1000 && count($cells) === count($keys), 'csv', "Baris $line: jumlah kolom salah atau lebih dari 1.000 baris.");
                    try {
                        Records::save($ws, $module, array_combine($keys, $cells), null, 'CSV');
                    } catch (ValidationException $e) {
                        throw ValidationException::withMessages(['csv' => "Baris $line: ".collect($e->errors())->flatten()->first()]);
                    }
                    $count++;
                }
                Records::check($count > 0, 'csv', 'CSV masih kosong.');

                return $count;
            });
        } finally {
            fclose($file);
        }

        return redirect("/modul/$module")->with('ok', "$count baris berhasil diimpor.");
    }

    public function export(Request $r, int $id)
    {
        $ws = $this->module($r, 'evaluations');
        $ev = $ws->row('evaluations', $id);
        $c = $ws->row('campaigns', $ev->campaign_id);
        $rows = [['TourCom', 'Laporan evaluasi'], ['Workspace', $ws->item->name], ['Kampanye', $c->name], ['Periode', $c->start_date, $c->end_date], ['Evaluasi', $ev->evaluated_at], ['Penilai', DB::table('users')->where('id', $ev->evaluator_id)->value('name')], ['Kesimpulan', $ev->summary]];
        if ($ev->student_id) {
            $rows[] = ['Mahasiswa', $ws->labelById('students', $ev->student_id), 'Nilai', $ev->grade];
        }
        $rows[] = ['Indikator', 'Arah', 'Target', 'Aktual', 'Pencapaian (%)', 'Status'];
        $results = $ws->query('evaluation_results')->where('evaluation_id', $id)->get();
        $ws->preloadRows('campaign_targets', $results->pluck('campaign_target_id'));
        foreach ($results as $result) {
            $target = $ws->row('campaign_targets', $result->campaign_target_id);
            $rows[] = [Catalog::METRICS[$target->metric], $target->direction, $target->target_value, $result->actual_value, $result->achievement_pct, $result->status];
        }
        $rows[] = [];
        $rows[] = ['Tindakan optimasi', 'Prioritas (1–5)', 'Status'];
        foreach ($ws->query('decision_actions')->where('evaluation_id', $id)->orderByDesc('priority_score')->get() as $a) {
            $rows[] = [$a->title, $a->priority_score, $a->status];
        }

        return $this->csv("TourCom-evaluasi-$id.csv", $rows);
    }

    private function csv(string $name, array $rows)
    {
        return response()->streamDownload(function () use ($rows) {
            $f = fopen('php://output', 'wb');
            fwrite($f, "\xEF\xBB\xBF");
            foreach ($rows as $row) {
                fputcsv($f, array_map(fn ($v) => is_string($v) && ! is_numeric($v) && preg_match('/^[\s]*[=+\-@]/', $v) ? "'".$v : $v, $row), ',', '"', '');
            }
            fclose($f);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
