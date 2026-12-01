<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Member;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_finds_an_issue_by_title(): void
    {
        $member = Member::factory()->create();
        Issue::factory()->create(['title' => 'Piste ciclabili in città', 'description' => 'Proposta sulla mobilità']);
        Issue::factory()->create(['title' => 'Rifiuti urbani', 'description' => 'Raccolta differenziata']);

        $response = $this->actingAs($member)->get('/search?q=ciclabili');

        $response->assertOk();
        $response->assertSee('Piste ciclabili in città');
        $response->assertDontSee('Rifiuti urbani');
    }

    public function test_an_empty_query_returns_no_results(): void
    {
        $member = Member::factory()->create();
        Issue::factory()->create(['title' => 'Piste ciclabili']);

        $response = $this->actingAs($member)->get('/search');

        $response->assertOk();
        $response->assertDontSee('Piste ciclabili');
    }
}
