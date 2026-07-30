# Integrações externas

## InfinitePay

### Criação

`InfinitePayGateway::createCheckout()` envia:

- `handle`
- `redirect_url`
- `webhook_url`
- `order_nsu`
- dados opcionais do cliente
- itens com valor em centavos

### Confirmação

O webhook não é usado como verdade absoluta. O job `ProcessInfinitePayWebhookJob` chama `payment_check`, valida `success`, `paid`, valor e identificadores e só então confirma a reserva.

A idempotência usa a combinação de `order_nsu` e `transaction_nsu`.

## WhatsApp Cloud API

`MetaWhatsAppClient` envia templates aprovados em português (`pt_BR`) para `/{PHONE_NUMBER_ID}/messages` e salva cada tentativa em `whatsapp_messages`.

O webhook:

- valida `X-Hub-Signature-256` com o App Secret;
- evita processar o mesmo payload duas vezes;
- atualiza `sent`, `delivered`, `read` e `failed`.

Quando `WHATSAPP_ENABLED=false`, as mensagens são registradas como `skipped`, permitindo desenvolvimento local sem chamadas reais.

## Assinatura Gov.br

A API direta do Gov.br não é fingida nem emulada. Como a integração é restrita ao setor público, `GovBrPortalSignatureProvider` entrega instruções e o link oficial ao assinador público.

Para trocar por um provedor privado:

1. crie uma classe que implemente `SignatureProvider`;
2. substitua o binding em `AppServiceProvider`;
3. amplie `ContractService` para receber o callback assinado do provedor.

O restante do sistema permanece inalterado.
