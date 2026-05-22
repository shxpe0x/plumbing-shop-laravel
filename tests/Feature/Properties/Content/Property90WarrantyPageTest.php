<?php

declare(strict_types=1);

// Feature: plumbing-shop, Unit-тест страницы «Гарантия и возврат» (task 11.7)
// Validates: Requirements 11.3

namespace Tests\Feature\Properties\Content;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class Property90WarrantyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_warranty_page_mentions_14_day_return_window(): void
    {
        $resp = $this->get('/warranty');
        $resp->assertStatus(200);
        // Согласно дефолтному телу страницы: «Срок подачи заявления на возврат — не более 14 календарных дней».
        $resp->assertSee('14');
        $resp->assertSee('возврат');
    }
}
