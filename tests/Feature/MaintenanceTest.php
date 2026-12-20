<?php

namespace Tests\Feature;

use App\Enums\FileKind;
use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use App\Notifications\AccountInvitation;
use App\Notifications\JobUpdate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MaintenanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_files_are_purged_ninety_days_after_closing(): void
    {
        Storage::fake('private');
        $old = TranslationJob::factory()->create(['status' => JobStatus::Closed, 'closed_at' => now()->subDays(91)]);
        $recent = TranslationJob::factory()->create(['status' => JobStatus::Closed, 'closed_at' => now()->subDays(10)]);

        foreach ([$old, $recent] as $job) {
            Storage::disk('private')->put("jobs/{$job->id}/a.ppf", 'data');
            $job->files()->create([
                'kind' => FileKind::Source, 'version' => 1, 'original_name' => 'a.ppf', 'disk' => 'private',
                'path' => "jobs/{$job->id}/a.ppf", 'size' => 4, 'uploaded_by' => $job->project_manager_id,
            ]);
        }

        $this->artisan('portal:purge-files')->assertSuccessful();

        Storage::disk('private')->assertMissing("jobs/{$old->id}/a.ppf");
        Storage::disk('private')->assertExists("jobs/{$recent->id}/a.ppf");
        $this->assertNotNull($old->fresh()->files_purged_at);
        $this->assertNull($recent->fresh()->files_purged_at);
    }

    public function test_due_and_overdue_reminders_are_sent_once(): void
    {
        Notification::fake();
        $linguist = User::factory()->create();
        $dueTomorrow = TranslationJob::factory()->assignedTo($linguist)->create(['due_on' => now()->addDay()->toDateString()]);
        $overdue = TranslationJob::factory()->assignedTo($linguist, JobStatus::InReview)->create(['due_on' => now()->subDays(2)->toDateString()]);

        $this->artisan('portal:due-reminders')->assertSuccessful();
        $this->artisan('portal:due-reminders')->assertSuccessful();

        Notification::assertSentToTimes($linguist, JobUpdate::class, 2);
        Notification::assertSentTo($overdue->projectManager, JobUpdate::class, fn (JobUpdate $n) => $n->event === 'overdue');
        $this->assertNotNull($dueTomorrow->fresh()->due_reminder_sent_at);
    }

    public function test_admin_imports_linguists_from_csv(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        User::factory()->create(['email' => 'existing@example.com']);

        $csv = "name,email,language_pairs\nAnna Schmidt,anna@example.com,DE>EN-GB\nExisting,existing@example.com,FR>EN\nBroken,not-an-email,DE>EN\n";
        $file = UploadedFile::fake()->createWithContent('linguists.csv', $csv);

        $this->actingAs($admin)->post('/admin/users/import', ['csv' => $file, 'send_invites' => '1'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHas('status', fn (string $status) => str_starts_with($status, 'Imported 1 linguists.'));

        $anna = User::where('email', 'anna@example.com')->sole();
        $this->assertTrue($anna->isLinguist());
        Notification::assertSentTo($anna, AccountInvitation::class);
    }

    public function test_only_admins_reach_user_admin(): void
    {
        $manager = User::factory()->projectManager()->create();

        $this->actingAs($manager)->get('/admin/users')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/users')->assertOk();
    }

    public function test_pages_render_for_each_role(): void
    {
        $this->get('/login')->assertOk();
        $admin = User::factory()->admin()->create();
        $linguist = User::factory()->create();
        $job = TranslationJob::factory()->assignedTo($linguist)->create();

        foreach (['/jobs', '/jobs/create', "/jobs/{$job->id}", '/admin/users', '/admin/users/create', '/admin/activity'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
        $this->actingAs($linguist)->get("/jobs/{$job->id}")->assertOk()->assertSee('Accept job');
    }
}
