<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\UserIsWaitingForActivation;
use App\Rights;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserIsWaitingForActivationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mail_action_links_to_filament_user_edit_page(): void
    {
        $admin = User::factory()->create(['status' => User::STATUS_UNLOCKED]);
        $admin->assignRole(Rights::R_ADMIN);
        $user = User::factory()->create(['status' => User::STATUS_NEW]);

        $mail = (new UserIsWaitingForActivation($user))->toMail($admin);

        $this->assertSame(url("/admin/users/{$user->getKey()}/edit"), $mail->actionUrl);
        $this->assertStringContainsString(
            "/admin/users/{$user->getKey()}/edit",
            (string) $mail->render(),
        );
    }

    public function test_admin_can_open_mail_action_url(): void
    {
        $admin = User::factory()->create(['status' => User::STATUS_UNLOCKED]);
        $admin->assignRole(Rights::R_ADMIN);
        $user = User::factory()->create(['status' => User::STATUS_NEW]);

        $mail = (new UserIsWaitingForActivation($user))->toMail($admin);

        $this->actingAs($admin)->get($mail->actionUrl)->assertOk();
    }
}
