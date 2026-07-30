# Arquitetura

## Princípios

- Código de domínio e infraestrutura em inglês.
- Interface, validações visíveis e mensagens em português do Brasil.
- Controllers finos, Form Requests para entrada, services para regras e policies para autorização.
- Integrações externas atrás de interfaces (`PaymentGateway`, `WhatsAppClient`, `SignatureProvider`).
- Operações lentas e externas executadas por filas.
- Idempotência em webhooks e consistência transacional.

## Fluxo de reserva

1. `StoreBookingRequest` valida a entrada.
2. `RecurrenceGenerator` expande a regra em ocorrências reais.
3. `BookingService` valida datas futuras, funcionamento e conflitos.
4. PostgreSQL repete a proteção com uma exclusion constraint por sala e intervalo.
5. A reserva fica em `pending_payment` por tempo limitado.
6. `InfinitePayGateway` cria o checkout.
7. O webhook é enfileirado e confirmado novamente via `payment_check`.
8. Uma reserva única passa a `confirmed`.
9. Uma reserva recorrente passa a `pending_contract` e gera contrato em fila.
10. O upload do contrato assinado ativa todas as ocorrências.

## Estados principais

### Booking

- `pending_payment`
- `pending_contract`
- `confirmed`
- `in_progress`
- `completed`
- `cancelled`
- `expired`

### BookingOccurrence

Cada data da recorrência é uma ocorrência independente, permitindo checklist, feedback, lembretes e histórico próprios.

## Concorrência

A aplicação verifica conflitos antes de inserir e o PostgreSQL mantém a regra definitiva:

```sql
EXCLUDE USING gist (
  room_id WITH =,
  tstzrange(starts_at, ends_at, '[)') WITH &&
)
```

A restrição vale apenas para estados que ocupam agenda.

## Dados pessoais

O login utiliza exclusivamente CPF e senha. O CPF é armazenado com cast criptografado do Laravel. A coluna `cpf_hash` contém SHA-256 normalizado apenas para impedir duplicidade e localizar existência sem descriptografar todos os registros.

## Documentos

Templates, contratos gerados e PDFs assinados ficam no disco privado. Somente controllers autenticados e policies autorizadas entregam arquivos ao usuário.
