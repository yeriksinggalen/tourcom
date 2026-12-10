<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $definitions = [
            'roles' => function ($t) {
                $t->string('name')->unique();
            },
            'workspaces' => function ($t) {
                $t->string('name');
                $t->enum('mode', ['simulation', 'live']);
            },
            'memberships' => function ($t) {
                foreach (['workspace', 'user', 'role'] as $key) {
                    $t->foreignId($key.'_id')->constrained();
                }
                $t->unique(['workspace_id', 'user_id', 'role_id']);
            },
            'destinations' => function ($t) {
                $t->foreignId('workspace_id')->constrained();
                $t->string('name');
                $t->string('location');
                $t->text('description');
            },
            'channels' => function ($t) {
                $t->foreignId('destination_id')->constrained();
                $t->string('platform', 60);
                $t->string('handle', 120);
                $t->unique(['destination_id', 'platform', 'handle']);
            },
            'campaigns' => function ($t) {
                $t->foreignId('destination_id')->constrained();
                $t->string('name');
                $t->date('start_date');
                $t->date('end_date');
                $t->decimal('budget', 16, 2);
                $t->decimal('booking_value', 16, 2);
                $t->string('status', 30);
            },
            'personas' => function ($t) {
                $t->foreignId('campaign_id')->constrained();
                $t->string('name');
                $t->text('needs');
                $t->text('message');
            },
            'campaign_targets' => function ($t) {
                $t->foreignId('campaign_id')->constrained();
                $t->string('metric', 60);
                $t->decimal('target_value', 18, 4);
                $t->enum('direction', ['min', 'max']);
                $t->unique(['campaign_id', 'metric']);
            },
            'campaign_channels' => function ($t) {
                $t->foreignId('campaign_id')->constrained();
                $t->foreignId('channel_id')->constrained();
                $t->enum('peso', ['Paid', 'Earned', 'Shared', 'Owned']);
                $t->decimal('allocation', 16, 2);
                $t->unique(['campaign_id', 'channel_id', 'peso']);
            },
            'interactions' => function ($t) {
                $t->foreignId('channel_id')->constrained();
                $t->string('external_ref', 100);
                $t->text('mention_text');
                $t->string('sentiment', 30);
                $t->dateTime('received_at');
                $t->dateTime('response_due');
                $t->dateTime('responded_at')->nullable();
                $t->text('reply')->nullable();
                $t->string('status', 30);
                $t->unique(['channel_id', 'external_ref']);
            },
            'incidents' => function ($t) {
                $t->foreignId('destination_id')->constrained();
                $t->foreignId('interaction_id')->nullable()->constrained();
                $t->decimal('risk_score', 5, 2);
                $t->text('response');
                $t->string('status', 30);
            },
            'contents' => function ($t) {
                $t->foreignId('campaign_channel_id')->constrained();
                $t->foreignId('persona_id')->nullable()->constrained();
                $t->foreignId('author_id')->constrained('users');
                $t->string('format', 80);
                $t->text('caption');
                $t->text('cta');
                $t->dateTime('scheduled_at');
                $t->dateTime('published_at')->nullable();
                $t->string('status', 30);
                $t->unsignedInteger('revision')->default(1);
            },
            'ethics_reviews' => function ($t) {
                $t->foreignId('content_id')->constrained();
                $t->foreignId('reviewer_id')->constrained('users');
                $t->unsignedInteger('revision');
                foreach (['privacy', 'copyright', 'sponsor', 'accessibility', 'ai_ethics'] as $key) {
                    $t->boolean($key);
                }
                $t->string('decision', 30);
                $t->text('notes');
                $t->dateTime('reviewed_at');
            },
            'metric_records' => function ($t) {
                $t->foreignId('content_id')->constrained();
                $t->date('period_start');
                $t->date('period_end');
                foreach (['impressions', 'reach', 'clicks', 'likes', 'comments', 'shares', 'saves', 'leads', 'bookings'] as $key) {
                    $t->unsignedBigInteger($key);
                }
                $t->decimal('spend', 16, 2);
                $t->decimal('revenue', 16, 2);
                $t->string('data_source', 30);
                $t->unique(['content_id', 'period_start', 'period_end']);
            },
            'evaluations' => function ($t) {
                $t->foreignId('campaign_id')->constrained();
                $t->foreignId('evaluator_id')->constrained('users');
                $t->foreignId('student_id')->nullable()->constrained('users');
                $t->unsignedTinyInteger('grade')->nullable();
                $t->dateTime('evaluated_at');
                $t->text('summary');
            },
            'evaluation_results' => function ($t) {
                $t->foreignId('evaluation_id')->constrained();
                $t->foreignId('campaign_target_id')->constrained();
                $t->decimal('actual_value', 22, 4)->nullable();
                $t->decimal('achievement_pct', 22, 4)->nullable();
                $t->string('status', 30);
                $t->unique(['evaluation_id', 'campaign_target_id']);
            },
            'decision_actions' => function ($t) {
                $t->foreignId('evaluation_id')->constrained();
                $t->string('title');
                $t->json('criteria_scores');
                $t->json('criteria_weights');
                $t->decimal('priority_score', 6, 2);
                $t->string('status', 30);
            },
        ];
        foreach ($definitions as $name => $define) {
            Schema::create($name, function (Blueprint $t) use ($define) {
                $t->id();
                $define($t);
                $t->timestamps();
            });
        }
        foreach (['Administrator', 'Lecturer', 'Student', 'Destination Manager', 'Community Manager', 'Content Creator', 'Ethics Reviewer', 'Digital Analyst'] as $name) {
            DB::table('roles')->insert(['name' => $name, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        foreach (['decision_actions', 'evaluation_results', 'evaluations', 'metric_records', 'ethics_reviews', 'contents', 'incidents', 'interactions', 'campaign_channels', 'campaign_targets', 'personas', 'campaigns', 'channels', 'destinations', 'memberships', 'workspaces', 'roles'] as $name) {
            Schema::dropIfExists($name);
        }
    }
};
