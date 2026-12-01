<?php

namespace Tests\Feature;

use Tests\TestCase;

class UserControllerTest extends TestCase
{
    public function test_user_management_screen_renders_for_owner(): void
    {
        $owner = $this->createOwner();

        $this->actingAs($owner)->get(route('users.index'))->assertOk()->assertSee('ユーザー管理');
    }

    public function test_owner_can_create_user_in_same_organization(): void
    {
        $owner = $this->createOwner();
        $payload = ['name' => '閲覧担当', 'email' => 'viewer@example.com', 'role' => 'viewer', 'password' => 'password123', 'password_confirmation' => 'password123'];

        $this->actingAs($owner)->post(route('users.store'), $payload)->assertRedirect();
        $this->assertDatabaseHas('users', ['organization_id' => $owner->organization_id, 'email' => 'viewer@example.com', 'role' => 'viewer']);
    }
}
