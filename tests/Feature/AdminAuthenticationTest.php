<?php

namespace Tests\Feature;

use Tests\TestCase;

class AdminAuthenticationTest extends TestCase
{
    public function test_admin_data_routes_redirect_guests_to_admin_login(): void
    {
        $this->get(route('admin.login'))->assertOk();

        foreach ([
            route('admin.dashboard'),
            route('admin.applicants'),
            route('admin.approved_loans'),
            route('admin.monthly_report'),
        ] as $url) {
            $this->get($url)->assertRedirect(route('admin.login'));
        }

        $this->post(route('admin.monthly_report.filter'))
            ->assertRedirect(route('admin.login'));
    }
}
