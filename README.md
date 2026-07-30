# Sistema de Locação de Salas para Atendimento Psicológico

Aplicação completa em **Laravel 13 + React 19 + Inertia + TypeScript + PostgreSQL + Redis + Docker**. O código-fonte, classes, banco, testes e integrações estão em inglês; toda a interface apresentada ao usuário está em português do Brasil.

## Funcionalidades entregues

### Cliente

- Cadastro com nome, CPF, senha, telefone, endereço, nome da clínica e e-mail opcional; login exclusivamente por CPF e senha.
- CPF validado, criptografado e pesquisável somente por hash.
- Aceite versionado dos Termos e Condições, disponível posteriormente na conta.
- Catálogo responsivo das salas, com todas as fotos em carrossel.
- Locação única ou recorrente:
  - todos os dias em um período;
  - dias selecionados da semana;
  - segunda e quarta, toda terça-feira etc.;
  - repetição semanal ou em semanas intercaladas;
  - semana inteira, mês inteiro ou qualquer intervalo de datas;
  - horário fixo em cada ocorrência.
- Validação de funcionamento e conflito de horários.
- Checkout integrado InfinitePay.
- Histórico, comprovante, contrato e status de cada ocorrência.
- Cancelamento com antecedência mínima configurável de 24 horas.
- Checklist de saída e avaliação por ocorrência.
- Notificações transacionais via WhatsApp oficial.

### Administração

- Dashboard com agenda diária, ocupação, clientes e receita.
- Cadastro, edição e desativação de salas.
- Upload de até 20 fotos por sala, definição de capa e remoção.
- Preço por hora, comodidades, capacidade e horários de funcionamento.
- Consulta de locações, clientes, pagamentos, contratos, checklists e avaliações.
- Upload e ativação de modelos DOCX de contrato.
- Aviso via WhatsApp a cada nova locação.

### Contratos

O administrador envia um modelo `.docx` com marcadores. Após o pagamento de uma locação recorrente, o sistema:

1. preenche automaticamente os dados do cliente e da reserva;
2. gera DOCX e PDF;
3. disponibiliza o PDF para download;
4. encaminha o cliente ao assinador público Gov.br;
5. recebe o upload do PDF assinado;
6. calcula e armazena SHA-256 do documento;
7. confirma a locação recorrente.

> **Limitação oficial do Gov.br:** a integração direta da API de Assinatura Eletrônica é destinada a órgãos e entidades públicas. Por isso, para uma clínica privada, o projeto implementa o fluxo correto de baixar o PDF, assinar no portal Gov.br e enviar o documento assinado. A abstração `SignatureProvider` permite substituir esse fluxo por Clicksign, ZapSign, D4Sign ou outro provedor com API sem alterar o domínio.

## Requisitos

- Docker Engine com Docker Compose v2.
- Portas 8080 e 5432 livres, ou alteração em `.env`.

## Inicialização completa

```bash
cp .env.example .env
make setup
```

Acesse:

```text
http://localhost:8080
```

Usuário administrativo inicial:

```text
CPF: 529.982.247-25
Senha: ChangeMe123!
```

Altere `ADMIN_CPF` e `ADMIN_PASSWORD` antes de executar o seed em produção. O e-mail administrativo é opcional e não é utilizado no login.

### Comandos úteis

```bash
make up          # inicia os contêineres
make down        # encerra os contêineres
make logs        # acompanha logs
make shell       # abre shell do PHP
make migrate     # executa migrações
make fresh       # recria banco e dados de demonstração
make test        # executa testes
make lint        # valida padrão Laravel Pint
make rebuild     # reconstrói imagens
```

## Configuração da InfinitePay

No `.env`:

```dotenv
INFINITEPAY_HANDLE=sua_infinite_tag
INFINITEPAY_WEBHOOK_SECRET=gere-um-segredo-longo-e-aleatorio
```

O projeto cria o checkout em `POST https://api.checkout.infinitepay.io/links`, associa a reserva por `order_nsu`, recebe o webhook e confirma os dados consultando `POST /payment_check` antes de marcar o pagamento como pago.

Em produção, `APP_URL` deve ser HTTPS e publicamente acessível para que a InfinitePay alcance:

```text
https://seu-dominio.com/webhooks/infinitepay?token=SEU_SEGREDO
```

## Configuração do WhatsApp Cloud API

No `.env`:

```dotenv
WHATSAPP_ENABLED=true
WHATSAPP_GRAPH_VERSION=v26.0
WHATSAPP_PHONE_NUMBER_ID=
WHATSAPP_BUSINESS_ACCOUNT_ID=
WHATSAPP_ACCESS_TOKEN=
WHATSAPP_VERIFY_TOKEN=
WHATSAPP_APP_SECRET=
WHATSAPP_ADMIN_PHONE=5541999999999
```

Configure na Meta:

```text
GET/POST https://seu-dominio.com/webhooks/whatsapp
```

Os nomes dos templates estão no `.env`. Eles devem ser criados e aprovados no WhatsApp Manager com o mesmo número e ordem de parâmetros descritos em `docs/WHATSAPP_TEMPLATES.md`.

## Modelo de contrato

O seed já instala:

```text
storage/app/private/contract-templates/default-room-rental-contract.docx
```

Marcadores aceitos:

```text
${CLIENT_NAME}
${CLIENT_CPF}
${CLIENT_EMAIL}
${CLIENT_PHONE}
${CLIENT_ADDRESS}
${CLINIC_NAME}
${ROOM_NAME}
${BOOKING_START}
${BOOKING_END}
${BOOKING_DATES}
${TOTAL_AMOUNT}
${CONTRACT_NUMBER}
${CURRENT_DATE}
```

O LibreOffice está instalado no contêiner PHP e é utilizado em modo headless para converter DOCX em PDF.

## Estrutura principal

```text
app/
├── Contracts/          Interfaces das integrações
├── DTOs/               Objetos imutáveis de entrada e saída
├── Enums/              Estados do domínio
├── Http/               Controllers, requests e middlewares
├── Jobs/               Pagamentos, contratos e WhatsApp em fila
├── Models/             Entidades Eloquent
├── Policies/           Autorização
└── Services/           Regras de reserva e integrações
resources/js/
├── components/         UI reutilizável e carrossel
├── layouts/            Área pública e administrativa
└── pages/              Telas Inertia em português
```

Detalhes adicionais:

- `docs/ARCHITECTURE.md`
- `docs/INTEGRATIONS.md`
- `docs/WHATSAPP_TEMPLATES.md`
- `docs/DEPLOYMENT.md`

## Segurança e consistência

- Proteção CSRF em rotas web.
- Verificação HMAC `X-Hub-Signature-256` nos webhooks Meta.
- Token secreto adicional na URL do webhook InfinitePay e confirmação por `payment_check`.
- Webhooks idempotentes.
- Lock transacional ao confirmar pagamentos.
- Exclusão PostgreSQL com `tstzrange` para impedir sobreposição de horários.
- Validação de arquivos, MIME, tamanho e autorização por policies.
- CPF criptografado em repouso e hash separado para unicidade.
- Contrato assinado armazenado fora da pasta pública com hash SHA-256.
- Filas separadas para pagamentos, contratos e notificações.

## Referências oficiais

- Laravel 13: https://laravel.com/docs/13.x
- InfinitePay Checkout: https://www.infinitepay.io/checkout-documentacao
- WhatsApp Cloud API: https://developers.facebook.com/docs/whatsapp/cloud-api
- Versões da Graph API: https://developers.facebook.com/docs/graph-api/changelog
- Assinatura Eletrônica Gov.br para órgãos: https://www.gov.br/governodigital/pt-br/identidade/assinatura-eletronica/assinatura-eletronica-para-orgaos
- Portal público de assinatura: https://assinador.iti.br/assinatura/index.xhtml
