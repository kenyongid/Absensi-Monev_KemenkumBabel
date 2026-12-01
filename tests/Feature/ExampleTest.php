<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_redirects_to_the_login_page(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_login_renders_the_application_name_and_password_field(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(config('app.name'))
            ->assertSee('autocomplete="current-password"', false);
    }
}
