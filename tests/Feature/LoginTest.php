<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_login_with_cpf_and_password(): void
    {
        $user = User::factory()->create([
            'cpf' => '52998224725',
            'cpf_hash' => hash('sha256', '52998224725'),
            'password' => 'Password123!',
        ]);

        $response = $this->post('/entrar', [
            'cpf' => '529.982.247-25',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect('/salas');
        $this->assertAuthenticatedAs($user);
    }

    public function test_email_is_not_accepted_as_login_identifier(): void
    {
        User::factory()->create([
            'email' => 'maria@example.com',
            'cpf' => '52998224725',
            'cpf_hash' => hash('sha256', '52998224725'),
            'password' => 'Password123!',
        ]);

        $response = $this->post('/entrar', [
            'cpf' => 'maria@example.com',
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('cpf');
        $this->assertGuest();
    }
}
