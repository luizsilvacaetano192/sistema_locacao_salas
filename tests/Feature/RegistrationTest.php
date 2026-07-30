<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Term;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_register_and_accept_terms(): void
    {
        $term = Term::query()->create([
            'title' => 'Termos', 'version' => '1.0', 'content' => 'Conteúdo', 'is_active' => true, 'published_at' => now(),
        ]);

        $response = $this->post('/cadastro', [
            'name' => 'Maria Oliveira',
            'cpf' => '529.982.247-25',
            'phone' => '(41) 99999-9999',
            'clinic_name' => 'Clínica Cuidar',
            'address' => [
                'street' => 'Rua das Flores', 'number' => '123', 'complement' => 'Sala 4',
                'district' => 'Centro', 'city' => 'Curitiba', 'state' => 'PR', 'postal_code' => '80000-000',
            ],
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'term_id' => $term->id,
            'terms_accepted' => '1',
        ]);

        $response->assertRedirect('/salas');
        $this->assertAuthenticated();
        $this->assertDatabaseCount('term_acceptances', 1);
        $this->assertDatabaseHas('users', ['cpf_hash' => hash('sha256', '52998224725'), 'clinic_name' => 'Clínica Cuidar']);
    }
}
