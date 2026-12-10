<?php

namespace App\TourCom;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class Workspace
{
    public $item;

    public array $roles;

    public function __construct(int $id)
    {
        $this->item = DB::table('workspaces')->find($id);
        $this->roles = DB::table('memberships')->join('roles', 'roles.id', '=', 'memberships.role_id')
            ->where('user_id', Auth::id())->where('workspace_id', $id)->pluck('roles.name')->all();
        abort_unless($this->item && $this->roles && ($this->item->mode === 'simulation' || array_diff($this->roles, ['Student'])), 403);
    }

    public function has(string ...$names): bool
    {
        return (bool) array_intersect($this->roles, $names);
    }

    public function write(string $module): bool
    {
        return $this->has('Administrator') || (bool) array_intersect($this->roles, Catalog::WRITE[$module])
            || ($this->item->mode === 'simulation' && $this->has('Student') && in_array($module, Catalog::STUDENT_WRITE, true));
    }

    public function read(string $module): bool
    {
        return $module !== 'memberships' || $this->has('Administrator');
    }

    public function canDelete(string $module): bool
    {
        return $this->write($module) && ! in_array($module, ['memberships', 'ethics_reviews', 'evaluations', 'metric_records'], true);
    }

    public function query(string $table): Builder
    {
        $q = DB::table($table === 'students' ? 'users' : $table);
        if ($table === 'roles') {
            return $q;
        }

        $workspaceId = $this->item->id;

        if ($table === 'students') {
            return $q->whereIn('id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('memberships as _m')
                    ->join('roles as _r', '_r.id', '=', '_m.role_id')
                    ->where('_m.workspace_id', $workspaceId)
                    ->where('_r.name', 'Student')
                    ->select('_m.user_id');
            });
        }
        if (in_array($table, ['memberships', 'destinations'], true)) {
            return $q->where('workspace_id', $workspaceId);
        }

        match ($table) {
            'campaigns', 'channels', 'incidents' => $q->whereIn('destination_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('destinations as _d')->where('_d.workspace_id', $workspaceId)->select('_d.id');
            }),
            'personas', 'campaign_targets', 'campaign_channels', 'evaluations' => $q->whereIn('campaign_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('campaigns as _c')
                    ->join('destinations as _d', '_d.id', '=', '_c.destination_id')
                    ->where('_d.workspace_id', $workspaceId)
                    ->select('_c.id');
            }),
            'interactions' => $q->whereIn('channel_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('channels as _ch')
                    ->join('destinations as _d', '_d.id', '=', '_ch.destination_id')
                    ->where('_d.workspace_id', $workspaceId)
                    ->select('_ch.id');
            }),
            'contents' => $q->whereIn('campaign_channel_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('campaign_channels as _cc')
                    ->join('campaigns as _c', '_c.id', '=', '_cc.campaign_id')
                    ->join('destinations as _d', '_d.id', '=', '_c.destination_id')
                    ->where('_d.workspace_id', $workspaceId)
                    ->select('_cc.id');
            }),
            'ethics_reviews', 'metric_records' => $q->whereIn('content_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('contents as _co')
                    ->join('campaign_channels as _cc', '_cc.id', '=', '_co.campaign_channel_id')
                    ->join('campaigns as _c', '_c.id', '=', '_cc.campaign_id')
                    ->join('destinations as _d', '_d.id', '=', '_c.destination_id')
                    ->where('_d.workspace_id', $workspaceId)
                    ->select('_co.id');
            }),
            'decision_actions', 'evaluation_results' => $q->whereIn('evaluation_id', function (Builder $sub) use ($workspaceId): void {
                $sub->from('evaluations as _e')
                    ->join('campaigns as _c', '_c.id', '=', '_e.campaign_id')
                    ->join('destinations as _d', '_d.id', '=', '_c.destination_id')
                    ->where('_d.workspace_id', $workspaceId)
                    ->select('_e.id');
            }),
        };

        if ($table === 'evaluations' && ! $this->has('Lecturer', 'Administrator')) {
            $q->where(fn ($q) => $q->whereNull('student_id')->orWhere('student_id', Auth::id()));
        }

        return $q;
    }

    private array $labels = [];

    /**
     * @var array<string, array<int, object>>
     */
    private array $rows = [];

    /**
     * @var array<int, ?object>
     */
    private array $users = [];

    public function row(string $table, int $id): object
    {
        return $this->rows[$table][$id] ??= $this->query($table)->where('id', $id)->first() ?? abort(404);
    }

    /**
     * @param  iterable<int|string|null>  $ids
     * @return array<int, object>
     */
    public function preloadRows(string $table, iterable $ids): array
    {
        $missing = [];
        foreach ($ids as $id) {
            if ($id !== null && $id !== '' && ! isset($this->rows[$table][(int) $id])) {
                $missing[(int) $id] = (int) $id;
            }
        }
        if ($missing !== []) {
            foreach ($this->query($table)->whereIn('id', array_values($missing))->get() as $row) {
                $this->rows[$table][$row->id] = $row;
            }
        }

        return $this->rows[$table] ?? [];
    }

    /**
     * @param  iterable<int|string|null>  $ids
     */
    public function preloadLabels(string $table, iterable $ids): void
    {
        $missing = [];
        foreach ($ids as $id) {
            if ($id !== null && $id !== '' && ! isset($this->labels[$table][(int) $id])) {
                $missing[(int) $id] = (int) $id;
            }
        }
        if ($missing === []) {
            return;
        }

        $rows = $this->preloadRows($table, $missing);
        if ($table === 'campaign_channels') {
            $this->preloadLabels('campaigns', array_map(fn (object $r): int => $r->campaign_id, $rows));
            $this->preloadLabels('channels', array_map(fn (object $r): int => $r->channel_id, $rows));
        } elseif ($table === 'evaluations') {
            $this->preloadLabels('campaigns', array_map(fn (object $r): int => $r->campaign_id, $rows));
        }

        foreach ($missing as $id) {
            if (isset($rows[$id])) {
                $this->labels[$table][$id] = $this->label($table, $rows[$id]);
            }
        }
    }

    /**
     * @param  iterable<int|string|null>  $ids
     */
    public function preloadUsers(iterable $ids): void
    {
        $missing = [];
        foreach ($ids as $id) {
            if ($id !== null && $id !== '' && ! array_key_exists((int) $id, $this->users)) {
                $missing[(int) $id] = (int) $id;
            }
        }
        if ($missing === []) {
            return;
        }

        $found = DB::table('users')->whereIn('id', array_values($missing))->get(['id', 'name', 'email'])->keyBy('id');
        foreach ($missing as $id) {
            $this->users[$id] = $found->get($id);
        }
    }

    public function user(int $id): ?object
    {
        if (! array_key_exists($id, $this->users)) {
            $this->users[$id] = DB::table('users')->where('id', $id)->first(['id', 'name', 'email']);
        }

        return $this->users[$id];
    }

    public function label(string $table, object $row): string
    {
        return match ($table) {
            'channels' => $row->platform.' · '.$row->handle,
            'contents' => '#'.$row->id.' · '.Str::limit($row->caption, 55),
            'interactions' => $row->external_ref.' · '.Str::limit($row->mention_text, 45),
            'campaign_channels' => $this->labelById('campaigns', $row->campaign_id).' · '.$this->labelById('channels', $row->channel_id).' · '.$row->peso,
            'evaluations' => '#'.$row->id.' · '.$this->labelById('campaigns', $row->campaign_id).' · '.$row->evaluated_at,
            default => $row->name ?? $row->title ?? '#'.$row->id,
        };
    }

    public function labelById(string $table, ?int $id): string
    {
        if (! $id) {
            return '—';
        }
        if (isset($this->labels[$table][$id])) {
            return $this->labels[$table][$id];
        }
        // A recorded grade keeps its student name when workspace membership changes.
        if ($table === 'students' && $this->query('evaluations')->where('student_id', $id)->exists()) {
            return $this->labels[$table][$id] = DB::table('users')->where('id', $id)->value('name') ?? 'Akun tidak tersedia';
        }

        return $this->labels[$table][$id] = $this->label($table, $this->row($table, $id));
    }

    public function options(string $table, string $module): array
    {
        $q = $this->query($table);
        if ($table === 'contents' && $module === 'metric_records') {
            $q->where('status', 'Terbit');
        }
        if ($table === 'contents' && $module === 'ethics_reviews') {
            $q->where('status', '<>', 'Terbit');
        }

        $rows = $q->orderBy('id')->get();
        if ($table === 'campaign_channels') {
            $this->preloadLabels('campaigns', $rows->pluck('campaign_id'));
            $this->preloadLabels('channels', $rows->pluck('channel_id'));
        } elseif ($table === 'evaluations') {
            $this->preloadLabels('campaigns', $rows->pluck('campaign_id'));
        }

        return $rows->mapWithKeys(fn ($row) => [$row->id => $this->label($table, $row)])->all();
    }
}
