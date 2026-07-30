# Templates do WhatsApp

Crie os templates no WhatsApp Manager com idioma `pt_BR`. A ordem dos parâmetros precisa corresponder à lista abaixo.

## `booking_created_pt_br`

```text
Olá, {{1}}. Sua reserva para {{2}} foi confirmada.
Data: {{3}}
Horário: {{4}}
Acompanhe: {{5}}
```

## `booking_reminder_pt_br`

```text
Olá, {{1}}. Este é um lembrete da sua reserva em {{2}}.
Data: {{3}}
Horário: {{4}}
Detalhes: {{5}}
```

## `booking_started_pt_br`

Mesmos cinco parâmetros do lembrete, com texto informando que o horário começou.

## `booking_finished_pt_br`

Mesmos cinco parâmetros, orientando o cliente a concluir o checklist e o feedback.

## `booking_cancelled_pt_br`

```text
Olá, {{1}}. A locação da sala {{2}}, reserva {{3}}, foi cancelada.
```

## `admin_new_booking_pt_br`

```text
Nova locação {{1}}.
Cliente: {{2}}
Sala: {{3}}
Primeiro horário: {{4}}
Valor: {{5}}
Painel: {{6}}
```

## `contract_ready_pt_br`

```text
Olá, {{1}}. O contrato {{2}} está disponível para assinatura: {{3}}
```

Os templates são transacionais. Ajuste a redação no WhatsApp Manager sem alterar a quantidade ou a ordem dos marcadores, ou atualize também `SendWhatsAppTemplateJob`.
