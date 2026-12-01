<?php

namespace Tests\Feature;

use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = $this->createOwner();
        $question = $this->createButtonQuestion($user->organization);
        $this->createOpenEvent($user->organization, $question);

        $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertSee('ダッシュボード')->assertSee($question->prompt);
    }
}
