<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var array<string, list<string|list<string>>>
     */
    private const INDEXES = [
        'memberships' => [['user_id', 'workspace_id'], 'role_id'],
        'destinations' => ['workspace_id'],
        'channels' => ['destination_id'],
        'campaigns' => ['destination_id', 'start_date'],
        'personas' => ['campaign_id'],
        'campaign_targets' => ['campaign_id'],
        'campaign_channels' => ['channel_id'],
        'interactions' => ['channel_id', ['responded_at', 'response_due']],
        'incidents' => ['destination_id', 'interaction_id', ['status', 'risk_score']],
        'contents' => ['campaign_channel_id', 'persona_id', 'author_id', 'status', 'scheduled_at'],
        'ethics_reviews' => ['content_id', 'reviewer_id'],
        'metric_records' => ['content_id', 'period_end'],
        'evaluations' => ['campaign_id', 'evaluator_id', 'student_id'],
        'evaluation_results' => ['campaign_target_id'],
        'decision_actions' => ['evaluation_id', 'priority_score'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns): void {
                foreach ($columns as $column) {
                    $t->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $t) use ($columns): void {
                foreach ($columns as $column) {
                    $t->dropIndex(is_array($column) ? $column : [$column]);
                }
            });
        }
    }
};
