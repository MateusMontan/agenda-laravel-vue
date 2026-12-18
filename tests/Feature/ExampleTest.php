<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_raiz_leva_ao_painel()
    {
        $response = $this->get('/');

        $response->assertRedirect('/dashboard');
    }
}
