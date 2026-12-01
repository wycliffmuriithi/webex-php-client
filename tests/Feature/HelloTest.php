<?php

namespace Tests\Feature;

use Tests\TestCase;

class HelloTest extends TestCase
{
    public function test_home_page_says_hello(): void
    {
        $this->get('/')->assertOk()->assertSee('Hello, World!');
    }

    public function test_health_endpoint_reports_ok(): void
    {
        $this->get('/health')->assertOk()->assertJson(['status' => 'ok']);
    }
}
