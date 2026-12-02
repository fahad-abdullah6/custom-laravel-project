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
}
