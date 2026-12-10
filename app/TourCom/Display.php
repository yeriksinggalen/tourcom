<?php

namespace App\TourCom;

use Illuminate\Support\Str;

class Display
{
    /**
     * @param  iterable<int, object>  $rows
     */
    public static function preload(Workspace $ws, string $m, iterable $rows): void
    {
        $items = collect($rows);
        if ($items->isEmpty()) {
            return;
        }

        match ($m) {
            'channels' => $ws->preloadLabels('destinations', $items->pluck('destination_id')),
            'personas', 'campaign_targets', 'evaluations' => $ws->preloadLabels('campaigns', $items->pluck('campaign_id')),
            'campaign_channels' => (function () use ($ws, $items): void {
                $ws->preloadLabels('channels', $items->pluck('channel_id'));
                $ws->preloadLabels('campaigns', $items->pluck('campaign_id'));
            })(),
            'ethics_reviews', 'metric_records' => $ws->preloadLabels('contents', $items->pluck('content_id')),
            'memberships' => (function () use ($ws, $items): void {
                $ws->preloadUsers($items->pluck('user_id'));
                $ws->preloadLabels('roles', $items->pluck('role_id'));
            })(),
            default => null,
        };
    }

    /**
     * Preload relation labels needed to render a single detail record without extra queries.
     */
    public static function preloadRow(Workspace $ws, string $m, object $row): void
    {
        self::preload($ws, $m, [$row]);

        foreach (Catalog::fields($m) as $key => $f) {
            if (str_starts_with($f['type'], '@') && ! empty($row->$key)) {
                $target = substr($f['type'], 1);
                $ws->preloadLabels($target, [$row->$key]);
            }
        }

        if ($m === 'interactions' && ! empty($row->channel_id)) {
            $ws->preloadRows('channels', [$row->channel_id]);
        }
    }

    public static function listing(Workspace $ws, string $m, object $r): array
    {
        return match ($m) {
            'destinations' => [$r->name, $r->location, Str::limit($r->description, 80)],
            'channels' => [$r->platform.' · '.$r->handle, $ws->labelById('destinations', $r->destination_id), 'Kanal'],
            'campaigns' => [$r->name, $r->start_date.' – '.$r->end_date, $r->status],
            'personas' => [$r->name, $ws->labelById('campaigns', $r->campaign_id), Str::limit($r->message, 70)],
            'campaign_targets' => [Catalog::METRICS[$r->metric], $ws->labelById('campaigns', $r->campaign_id), ($r->direction === 'min' ? '≥ ' : '≤ ').self::num($r->target_value)],
            'campaign_channels' => [$ws->labelById('channels', $r->channel_id), $ws->labelById('campaigns', $r->campaign_id), $r->peso.' · Rp '.self::num($r->allocation)],
            'interactions' => [$r->external_ref.' · '.Str::limit($r->mention_text, 65), $r->sentiment.' · '.$r->received_at, self::sla($r)],
            'incidents' => [Str::limit($r->response, 70), 'Risiko '.self::num($r->risk_score).'/100', $r->status],
            'contents' => [Str::limit($r->caption, 75), substr($r->scheduled_at, 0, 16).' WIB', $r->status],
            'ethics_reviews' => ['Audit #'.$r->id.' · '.$ws->labelById('contents', $r->content_id), 'Versi '.$r->revision.' · '.$r->reviewed_at, $r->decision],
            'metric_records' => [$ws->labelById('contents', $r->content_id), $r->period_start.' – '.$r->period_end, self::num($r->impressions).' impresi'],
            'evaluations' => ['Evaluasi #'.$r->id.' · '.$ws->labelById('campaigns', $r->campaign_id), $r->evaluated_at, Str::limit($r->summary, 70)],
            'decision_actions' => [$r->title, 'Prioritas '.self::num($r->priority_score).' / 5', $r->status],
            'memberships' => (function () use ($ws, $r): array {
                $user = $ws->user((int) $r->user_id);

                return [$user?->name, $user?->email, $ws->labelById('roles', $r->role_id)];
            })(),
        };
    }

    public static function sla(object $r): string
    {
        return ! $r->responded_at && $r->response_due < now()->format('Y-m-d H:i:s') ? 'Lewat SLA' : $r->status;
    }

    public static function num($n): string
    {
        return $n === null ? '—' : rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    }
}
