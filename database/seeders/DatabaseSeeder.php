<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\ContractTemplate;
use App\Models\Room;
use App\Models\Term;
use App\Models\User;
use App\Support\BrazilianDocument;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $term = Term::query()->updateOrCreate(
            ['version' => '1.0'],
            [
                'title' => 'Termos e Condições de Uso e Locação',
                'content' => $this->termContent(),
                'is_active' => true,
                'published_at' => now(),
            ],
        );

        $adminCpf = BrazilianDocument::normalizeCpf((string) env('ADMIN_CPF', '52998224725'));
        $admin = User::query()->updateOrCreate(
            ['cpf_hash' => hash('sha256', $adminCpf)],
            [
                'name' => (string) env('ADMIN_NAME', 'Administrador Espaço Cuidar'),
                'password' => Hash::make((string) env('ADMIN_PASSWORD', 'ChangeMe123!')),
                'role' => UserRole::Admin,
                'cpf' => $adminCpf,
                'cpf_hash' => hash('sha256', $adminCpf),
                'phone' => BrazilianDocument::normalizePhone((string) env('ADMIN_PHONE', '41999999999')),
                'address' => [
                    'street' => 'Rua Exemplo', 'number' => '100', 'complement' => null,
                    'district' => 'Centro', 'city' => 'Curitiba', 'state' => 'PR', 'postal_code' => '80000-000',
                ],
                'clinic_name' => 'Espaço Cuidar',
            ],
        );

        ContractTemplate::query()->updateOrCreate(
            ['version' => '1.0'],
            [
                'name' => 'Contrato padrão de locação',
                'path' => 'contract-templates/default-room-rental-contract.docx',
                'is_active' => true,
                'uploaded_by' => $admin->id,
            ],
        );

        foreach ([1, 2, 3] as $number) {
            $room = Room::query()->updateOrCreate(
                ['slug' => 'sala-de-atendimento-psicologico-'.$number],
                [
                    'name' => 'Sala de Atendimento Psicológico '.$number,
                    'description' => 'Ambiente reservado, confortável e preparado para atendimentos psicológicos presenciais.',
                    'capacity' => 2,
                    'price_per_hour' => 60 + (($number - 1) * 10),
                    'amenities' => ['Poltrona confortável', 'Ar-condicionado', 'Isolamento acústico', 'Wi-Fi', 'Iluminação acolhedora'],
                    'is_active' => true,
                    'sort_order' => $number,
                ],
            );

            foreach (range(1, 7) as $weekday) {
                $room->operatingHours()->updateOrCreate(
                    ['weekday' => $weekday],
                    [
                        'opens_at' => $weekday === 7 ? null : '08:00',
                        'closes_at' => $weekday === 7 ? null : '20:00',
                        'is_closed' => $weekday === 7,
                    ],
                );
            }

            foreach (range(1, 3) as $photoNumber) {
                $room->photos()->updateOrCreate(
                    ['path' => "rooms/demo/room-{$number}-{$photoNumber}.jpg"],
                    [
                        'alt_text' => $room->name.' - foto '.$photoNumber,
                        'sort_order' => $photoNumber,
                        'is_cover' => $photoNumber === 1,
                    ],
                );
            }
        }
    }

    private function termContent(): string
    {
        return <<<'TEXT'
1. CADASTRO E DADOS PESSOAIS
O usuário declara que as informações fornecidas são verdadeiras e autoriza o uso dos dados para identificação, reserva, pagamento, comunicação e geração de contrato.

2. RESERVAS E PAGAMENTOS
As reservas dependem da disponibilidade da sala e da confirmação do pagamento. Reservas recorrentes dependem também do envio do contrato devidamente assinado.

3. CANCELAMENTO
O cancelamento poderá ser solicitado pelo sistema com pelo menos 24 horas de antecedência em relação ao horário reservado.

4. UTILIZAÇÃO DA SALA
Ao finalizar cada atendimento, o usuário deverá concluir o checklist de saída, incluindo janelas, persianas, luzes, ar-condicionado, lixo, objetos pessoais e fechamento da porta.

5. COMUNICAÇÕES
O usuário autoriza o envio de mensagens transacionais relacionadas às reservas por WhatsApp, quando essa integração estiver habilitada.

6. REVISÃO
Este termo permanecerá disponível na área autenticada e novas versões exigirão novo aceite quando aplicável.
TEXT;
    }
}
