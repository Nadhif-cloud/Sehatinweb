<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_root_route_redirects_to_sehatin_landing_page(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/sehatin.html');
    }
}
