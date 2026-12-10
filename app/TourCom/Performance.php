<?php

namespace App\TourCom;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class Performance
{
    public static function invalidate(int $workspaceId): void
    {
        $key = self::versionKey($workspaceId);
        Cache::put($key, ((int) Cache::get($key, 1)) + 1, now()->addHours(12));
    }

    public static function cacheVersion(int $workspaceId): int
    {
        return (int) Cache::get(self::versionKey($workspaceId), 1);
    }

    private static function versionKey(int $workspaceId): string
    {
        return "tourcom:ws:{$workspaceId}:v";
    }

    public static function totals(Workspace $ws, ?int $campaign = null): array
    {
        if ($campaign === null) {
            $ver = self::cacheVersion($ws->item->id);

            return Cache::remember("tourcom:totals:{$ws->item->id}:{$ver}", now()->addMinutes(5), fn (): array => self::computeTotals($ws));
        }

        return self::computeTotals($ws, $campaign);
    }

    private static function computeTotals(Workspace $ws, ?int $campaign = null): array
    {
        $q = $ws->query('metric_records');
        if ($campaign) {
            $channels = $ws->query('campaign_channels')->where('campaign_id', $campaign)->select('id');
            $q->whereIn('content_id', $ws->query('contents')->whereIn('campaign_channel_id', $channels)->select('id'));
        }
        $fields = [...Catalog::COUNTS, 'spend', 'revenue'];
        $parts = array_map(fn ($k) => "COALESCE(SUM($k),0) AS $k", $fields);
        $d = (array) $q->selectRaw('COUNT(*) AS records, '.implode(', ', $parts))->first();
        $d = array_map('floatval', $d);
        $ratio = fn ($a, $b, $scale = 1) => $b > 0 ? round($a / $b * $scale, 4) : null;
        $d['engagements'] = $d['likes'] + $d['comments'] + $d['shares'] + $d['saves'];
        $d['ctr'] = $ratio($d['clicks'], $d['impressions'], 100);
        $d['er'] = $ratio($d['engagements'], $d['reach'], 100);
        $d['conversion'] = $ratio($d['bookings'], $d['clicks'], 100);
        $d['roas'] = $ratio($d['revenue'], $d['spend']);
        $d['roi'] = $ratio($d['revenue'] - $d['spend'], $d['spend'], 100);
        $d['cpc'] = $ratio($d['spend'], $d['clicks']);
        $d['cpa'] = $ratio($d['spend'], $d['bookings']);

        return $d;
    }

    public static function snapshot(Workspace $ws, int $campaign, int $evaluation): void
    {
        $data = self::totals($ws, $campaign);
        foreach ($ws->query('campaign_targets')->where('campaign_id', $campaign)->get() as $target) {
            $actual = $data['records'] ? $data[$target->metric] : null;
            $goal = (float) $target->target_value;
            $higher = $target->direction === 'min';
            $met = $actual !== null && ($higher ? $actual >= $goal : $actual <= $goal);
            $pct = $actual === null ? null : ($higher ? ($goal > 0 ? $actual / $goal * 100 : null) : ($actual > 0 ? $goal / $actual * 100 : null));
            DB::table('evaluation_results')->insert(['evaluation_id' => $evaluation, 'campaign_target_id' => $target->id, 'actual_value' => $actual,
                'achievement_pct' => $pct === null ? null : min(99999999999999999, round($pct, 4)), 'status' => $actual === null ? 'Belum ada data' : ($met ? 'Tercapai' : 'Belum tercapai'),
                'created_at' => now(), 'updated_at' => now()]);
        }
    }
}
