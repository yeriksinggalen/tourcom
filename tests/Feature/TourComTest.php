<?php

namespace Tests\Feature;

use App\Models\User;
use App\TourCom\Catalog;
use App\TourCom\Demo;
use App\TourCom\Performance;
use App\TourCom\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourComTest extends TestCase
{
    use RefreshDatabase;

    private $admin;

    private $ws;

    protected function beforeRefreshingDatabase(): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite' || $connection->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Pengujian TourCom hanya menggunakan SQLite dalam memori.');
        }
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-30 12:00:00', 'Asia/Jakarta'));
        $this->admin = User::factory()->create();
        $this->ws = DB::table('workspaces')->insertGetId(['name' => 'Studio Uji', 'mode' => 'simulation']);
        $this->role($this->admin, 'Administrator', $this->ws);
        $this->actingAs($this->admin)->withSession(['workspace' => $this->ws]);
        Demo::fill($this->ws, $this->admin->id);
    }

    private function role($user, $role, $workspace)
    {
        DB::table('memberships')->insert(['user_id' => $user->id, 'role_id' => DB::table('roles')->where('name', $role)->value('id'), 'workspace_id' => $workspace]);
    }

    public function test_all_modules_and_forms_render_and_dashboard_uses_records(): void
    {
        $this->withoutExceptionHandling();
        $this->get('/')->assertOk()->assertSee('76.250')->assertSee('Ringkasan studio');
        foreach (Catalog::TITLES as $module => $label) {
            $this->get("/modul/$module")->assertOk()->assertSee($label);
            $this->get("/modul/$module/baru")->assertOk();
            $id = DB::table($module)->min('id');
            $this->get("/modul/$module/$id")->assertOk();
        }
        $this->get('/modul/contents?bulan=2026-12')->assertOk()->assertSee('Desember 2026');
    }

    public function test_audits_are_independent_revisions_and_publication_is_gated(): void
    {
        $c = DB::table('contents')->where('status', 'Draf')->first();
        $root = "/modul/contents/$c->id";
        $data = (array) $c;
        $data['scheduled_at'] = '2026-11-29T09:00';
        $this->put($root, $data)->assertSessionHasNoErrors();
        $this->post("/konten/$c->id/terbit")->assertSessionHasErrors('status');
        $this->post("/konten/$c->id/ajukan")->assertSessionHasNoErrors();
        $audit = ['content_id' => $c->id, 'decision' => 'Lulus', 'notes' => 'Periksa kelima aspek.'] + array_fill_keys(array_keys(Catalog::ETHICS), 1);
        $this->post('/modul/ethics_reviews', $audit)->assertSessionHasErrors('content_id');
        $reviewer = User::factory()->create();
        $this->role($reviewer, 'Ethics Reviewer', $this->ws);
        $this->actingAs($reviewer);
        $this->post('/modul/ethics_reviews', array_merge($audit, ['privacy' => 0]))->assertSessionHasErrors('privacy');
        $this->post('/modul/ethics_reviews', $audit)->assertSessionHasNoErrors();
        $this->actingAs($this->admin);
        $data['caption'] = 'Naskah revisi';
        $this->put($root, $data)->assertSessionHasNoErrors();
        $this->post("/konten/$c->id/terbit")->assertSessionHasErrors('status');
        $this->post("/konten/$c->id/ajukan")->assertSessionHasNoErrors();
        $this->actingAs($reviewer);
        $this->post('/modul/ethics_reviews', $audit)->assertSessionHasNoErrors();
        $this->actingAs($this->admin);
        $this->post("/konten/$c->id/terbit")->assertSessionHasNoErrors();
        $this->assertDatabaseHas('contents', ['id' => $c->id, 'status' => 'Terbit', 'revision' => 3]);
        $this->put($root, $data)->assertSessionHasErrors('caption');
    }

    public function test_role_workspace_and_foreign_keys_are_enforced(): void
    {
        $student = User::factory()->create();
        $this->role($student, 'Student', $this->ws);
        $this->actingAs($student);
        $this->get('/modul/memberships')->assertForbidden();
        $this->post('/modul/ethics_reviews', [])->assertForbidden();
        $other = DB::table('workspaces')->insertGetId(['name' => 'Privé', 'mode' => 'live']);
        $this->post('/workspace', ['workspace' => $other])->assertForbidden();
        $foreign = DB::table('destinations')->insertGetId(['name' => 'Privé', 'location' => 'X', 'description' => 'X', 'workspace_id' => $other]);
        $this->get("/modul/destinations/$foreign")->assertNotFound();
        $this->post('/modul/campaigns', ['name' => 'X', 'destination_id' => $foreign, 'budget' => 1, 'booking_value' => 1, 'start_date' => '2026-11-01', 'end_date' => '2026-12-31', 'status' => 'Aktif'])->assertSessionHasErrors('destination_id');
    }

    public function test_overlaps_and_import_errors_roll_back_every_row(): void
    {
        $keys = array_keys(Catalog::fields('metric_records'));
        $row = (array) DB::table('metric_records')->first();
        $this->post('/modul/metric_records', $row)->assertSessionHasErrors('period_start');
        $first = $row;
        $first['period_start'] = $first['period_end'] = '2026-11-21';
        $csv = implode(',', $keys)."\n";
        foreach ([$first, $row] as $r) {
            $csv .= implode(',', array_map(fn ($k) => $r[$k], $keys))."\n";
        }
        $this->post('/modul/metric_records/impor', ['csv' => UploadedFile::fake()->createWithContent('kpi.csv', $csv)])->assertSessionHasErrors('csv');
        $this->assertDatabaseCount('metric_records', 7);
        $clean = implode(',', $keys)."\n".implode(',', array_map(fn ($k) => $first[$k], $keys))."\n";
        $this->post('/modul/metric_records/impor', ['csv' => UploadedFile::fake()->createWithContent('kpi.csv', $clean)])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('metric_records', 8);
    }

    public function test_measurement_priorities_grades_and_export(): void
    {
        $campaign = DB::table('campaigns')->min('id');
        $ws = new Workspace($this->ws);
        $d = Performance::totals($ws, $campaign);
        $this->assertEquals(98, $d['bookings']);
        $this->assertEqualsWithDelta(3.7, $d['ctr'], .01);
        $student = User::factory()->create();
        $this->role($student, 'Student', $this->ws);
        $payload = ['campaign_id' => $campaign, 'summary' => 'Hasil uji', 'student_id' => $student->id, 'grade' => 85];
        $this->post('/modul/evaluations', $payload)->assertSessionHasNoErrors();
        $id = DB::table('evaluations')->max('id');
        $this->assertEquals(2, DB::table('evaluation_results')->where('evaluation_id', $id)->count());
        $r = $this->get("/laporan/$id/csv")->assertOk();
        $this->assertStringContainsString('Hasil uji', $r->streamedContent());
        $action = ['evaluation_id' => $id, 'title' => 'Tingkatkan konversi', 'impact' => 5, 'urgency' => 4, 'feasibility' => 3, 'w_impact' => 40, 'w_urgency' => 35, 'w_feasibility' => 25, 'status' => 'Direncanakan'];
        $this->post('/modul/decision_actions', array_merge($action, ['w_impact' => 20]))->assertSessionHasErrors('w_impact');
        $this->post('/modul/decision_actions', $action)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('decision_actions', ['title' => 'Tingkatkan konversi', 'priority_score' => 4.15]);
        $other = User::factory()->create();
        $this->role($other, 'Student', $this->ws);
        $this->actingAs($other);
        $this->get("/laporan/$id/csv")->assertNotFound();
        $this->post('/modul/evaluations', $payload)->assertForbidden();
        $this->actingAs($student);
        $this->get("/modul/evaluations/$id")->assertOk();
    }

    public function test_reputation_budget_scope_and_sla(): void
    {
        $ch = DB::table('channels')->min('id');
        $dst = DB::table('destinations')->min('id');
        $camp = DB::table('campaigns')->min('id');
        $this->post('/modul/campaign_channels', ['campaign_id' => $camp, 'channel_id' => $ch, 'peso' => 'Shared', 'allocation' => 5000000])->assertSessionHasErrors('allocation');
        $data = ['channel_id' => $ch, 'external_ref' => 'X-41', 'mention_text' => 'Butuh panduan arah', 'sentiment' => 'Negatif', 'received_at' => '2026-11-29T08:00', 'response_due' => '2026-11-29T10:00', 'responded_at' => '2026-11-29T11:00', 'reply' => 'Peta dikirim'];
        $this->post('/modul/interactions', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('interactions', ['external_ref' => 'X-41', 'status' => 'Terlambat']);
        $this->post('/modul/incidents', ['destination_id' => $dst, 'interaction_id' => DB::table('interactions')->max('id'), 'risk_score' => 90, 'response' => 'Ubah peta', 'status' => 'Terbuka'])->assertSessionHasNoErrors();
    }

    public function test_rbac_roles_and_default_password_are_enforced(): void
    {
        $analystRoleId = DB::table('roles')->where('name', 'Digital Analyst')->value('id');
        $this->post('/modul/memberships', [
            'name' => 'Analis Baru',
            'email' => 'analis.baru@tourcom.test',
            'password' => '',
            'role_id' => $analystRoleId,
        ])->assertSessionHasNoErrors();

        $created = User::where('email', 'analis.baru@tourcom.test')->firstOrFail();
        $this->assertTrue(Hash::check('123456789', $created->password));

        $this->actingAs($created);
        $this->get('/modul/metric_records/baru')->assertOk();
        $this->get('/modul/destinations/baru')->assertForbidden();
        $this->get('/modul/memberships')->assertForbidden();
    }

    public function test_filters_membership_role_edit_media_upload_and_safe_delete(): void
    {
        Storage::fake('public');

        // Status filtering on index modules
        $this->get('/modul/contents?status=Menunggu+audit')->assertOk()->assertSee('Rute ramah pejalan kaki');
        $this->get('/modul/incidents?status=risiko_tinggi')->assertOk()->assertSee('Verifikasi jalur akses');
        $this->get('/modul/interactions?status=lewat_sla')->assertOk()->assertSee('SIM-IG-001');

        // Upload visual poster on new content
        $cc = DB::table('campaign_channels')->min('id');
        $persona = DB::table('personas')->min('id');
        $poster = UploadedFile::fake()->image('poster-test.png', 800, 1000);
        $this->post('/modul/contents', [
            'campaign_channel_id' => $cc,
            'persona_id' => $persona,
            'format' => 'Poster',
            'caption' => 'Poster uji wisata lokal',
            'cta' => 'Daftar sekarang',
            'media' => $poster,
            'scheduled_at' => '2026-11-30T14:00',
        ])->assertSessionHasNoErrors();

        $newContentId = (int) DB::table('contents')->max('id');
        $storedPath = DB::table('contents')->where('id', $newContentId)->value('media_path');
        $this->assertNotNull($storedPath);
        Storage::disk('public')->assertExists(substr($storedPath, 8));
        $this->get("/modul/contents/$newContentId")->assertOk()->assertSee($storedPath);

        // Draft content can be deleted; published content cannot
        $this->delete("/modul/contents/$newContentId")->assertRedirect('/modul/contents');
        $this->assertDatabaseMissing('contents', ['id' => $newContentId]);
        Storage::disk('public')->assertMissing(substr($storedPath, 8));

        $publishedId = DB::table('contents')->where('status', 'Terbit')->value('id');
        $this->delete("/modul/contents/$publishedId")->assertSessionHasErrors('status');
        $this->assertDatabaseHas('contents', ['id' => $publishedId]);

        // Edit existing member role without revoking
        $creatorRoleId = DB::table('roles')->where('name', 'Content Creator')->value('id');
        $reviewerRoleId = DB::table('roles')->where('name', 'Ethics Reviewer')->value('id');
        $memberUser = User::factory()->create(['name' => 'Anggota Lama', 'email' => 'anggota.lama@tourcom.test']);
        $membershipId = DB::table('memberships')->insertGetId([
            'workspace_id' => $this->ws,
            'user_id' => $memberUser->id,
            'role_id' => $creatorRoleId,
        ]);

        $this->put("/modul/memberships/$membershipId", [
            'name' => 'Anggota Diperbarui',
            'email' => 'anggota.lama@tourcom.test',
            'role_id' => $reviewerRoleId,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('memberships', ['id' => $membershipId, 'role_id' => $reviewerRoleId]);
        $this->assertDatabaseHas('users', ['id' => $memberUser->id, 'name' => 'Anggota Diperbarui']);
    }

    public function test_default_password_reminder_clears_after_password_update(): void
    {
        $user = User::factory()->create(['email' => 'reminder@tourcom.test', 'password' => Hash::make('123456789')]);
        $this->role($user, 'Content Creator', $this->ws);

        $this->post('/masuk', ['email' => 'reminder@tourcom.test', 'password' => '123456789'])
            ->assertRedirect('/');

        $this->get('/')->assertOk()->assertSee('kata sandi bawaan');

        $this->post('/akun', [
            'current_password' => '123456789',
            'password' => 'rahasia-baru-99',
            'password_confirmation' => 'rahasia-baru-99',
        ])->assertSessionHasNoErrors();

        $this->get('/')->assertOk()->assertDontSee('kata sandi bawaan');
    }
}
