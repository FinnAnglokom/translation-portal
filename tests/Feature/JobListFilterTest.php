<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Models\TranslationJob;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JobListFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_open_list_offers_the_closed_jobs(): void
    {
        $admin = User::factory()->admin()->create();
        TranslationJob::factory()->count(2)->create(['status' => JobStatus::Closed]);

        $this->actingAs($admin)->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('No open jobs right now.')
            ->assertSee('Show 2 closed jobs');
    }

    public function test_closed_filter_with_search_finds_closed_jobs_by_title_and_order_number(): void
    {
        $admin = User::factory()->admin()->create();
        $closed = TranslationJob::factory()->create(['title' => 'Neuer_Auftrag_SSP', 'status' => JobStatus::Closed]);
        $closed->orders()->create(['position' => 1, 'order_number' => 'U00956503']);
        TranslationJob::factory()->create(['title' => 'Open SSP job']);

        $this->actingAs($admin)->get(route('jobs.index', ['status' => 'closed', 'q' => 'SSP']))
            ->assertSee('Neuer_Auftrag_SSP')
            ->assertDontSee('Open SSP job');

        $this->actingAs($admin)->get(route('jobs.index', ['status' => 'closed', 'q' => 'U00956503']))
            ->assertSee('Neuer_Auftrag_SSP');

        $this->actingAs($admin)->get(route('jobs.index', ['status' => 'closed', 'q' => 'nothing']))
            ->assertSee('No closed jobs match.');
    }

    public function test_status_dropdown_applies_itself(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('jobs.index'))->assertSee('data-auto-filter', false);
    }
}
