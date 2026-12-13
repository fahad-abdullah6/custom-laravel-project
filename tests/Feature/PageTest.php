<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageTest extends TestCase
{
    use RefreshDatabase;

    public function test_drafts_are_private_and_publication_is_explicit(): void
    {
        $data = ['title' => 'Collection', 'sections' => [['type' => 'hero', 'variant' => 1, 'heading' => 'Summer', 'body' => '', 'hidden' => false]], 'publish' => false];
        $this->putJson('/admin/pages/home', $data)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->putJson('/admin/pages/home', $data)->assertNoContent();
        $this->get('/admin/preview/home')->assertSee('Summer');
        $this->get('/p/home')->assertNotFound();
        $this->get('/')->assertDontSee('Summer');
        $data['publish'] = true;
        $this->putJson('/admin/pages/home', $data)->assertNoContent();
        $this->get('/')->assertSee('Summer');
        $data['publish'] = false;
        $data['sections'][0]['heading'] = 'Winter';
        $this->putJson('/admin/pages/home', $data)->assertNoContent();
        $this->get('/p/home')->assertSee('Summer')->assertDontSee('Winter');
    }

    public function test_canvas_renders_unsaved_edits_without_changing_the_store(): void
    {
        $page = ['title' => 'Draft', 'publish' => false, 'sections' => [
            ['type' => 'banner', 'variant' => 4, 'heading' => 'Preview only', 'hidden' => false, 'link_url' => '/shop', 'image_url' => '/market/seat.jpg'],
            ['type' => 'faq', 'variant' => 1, 'heading' => 'Hidden question', 'hidden' => true],
        ]];
        $this->postJson('/admin/preview/home', $page)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->postJson('/admin/preview/home', $page)
            ->assertOk()->assertSee('Preview only')->assertSee('variant-4')->assertDontSee('Hidden question');
        $this->assertDatabaseCount('pages', 0);
        $this->getJson('/admin/pages/home')->assertJsonPath('saved', false);
        $this->putJson('/admin/pages/home', $page)->assertNoContent();
        $this->get('/')->assertDontSee('Preview only');
        $page['publish'] = true;
        $this->putJson('/admin/pages/home', $page)->assertNoContent();
        $this->get('/')->assertOk()->assertSee('Preview only')->assertDontSee('Hidden question');
    }

    public function test_owner_can_publish_multiple_landing_pages(): void
    {
        $this->actingAs(User::factory()->create());
        foreach (['eid-offer', 'winter-sale'] as $slug) {
            $this->putJson('/admin/pages/'.$slug, [
                'title' => $slug,
                'sections' => [['type' => 'hero', 'variant' => 5, 'heading' => $slug,
                    'body' => '', 'hidden' => false]],
                'publish' => true,
            ])->assertNoContent();
            $this->get('/p/'.$slug)->assertOk()->assertSee($slug);
        }
        $this->getJson('/admin/pages')->assertJsonCount(2, 'data');
    }
}
