<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_storefront_is_available(): void
    {
        $this->get('/')->assertOk()->assertSee('এখনো কোনো পণ্য প্রকাশিত হয়নি।');
    }
}
