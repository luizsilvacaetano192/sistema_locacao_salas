# Publicação em produção

## Checklist

1. Configure DNS e HTTPS.
2. Defina `APP_ENV=production`, `APP_DEBUG=false` e `APP_URL=https://...`.
3. Gere `APP_KEY` uma única vez e guarde-a em local seguro.
4. Use senhas fortes para PostgreSQL e administrador.
5. Configure InfinitePay, WhatsApp e e-mail.
6. Execute `docker compose build --pull`.
7. Execute migrações com `php artisan migrate --force`.
8. Execute `php artisan config:cache`, `route:cache` e `view:cache`.
9. Garanta backup dos volumes `postgres_data`, `public_storage` e `private_storage`.
10. Monitore os contêineres `worker` e `scheduler`.

## Comandos

```bash
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache
docker compose exec app php artisan view:cache
```

## Locaweb

Em hospedagem compartilhada, confirme antes:

- suporte a PHP 8.3 ou superior;
- PostgreSQL;
- Redis ou alternativa de fila;
- processos persistentes para worker e scheduler;
- LibreOffice headless;
- acesso SSH e possibilidade de apontar o document root para `public/`.

Caso o plano não permita Docker, worker persistente ou LibreOffice, use um VPS/Cloud. O custo de hospedagem citado comercialmente deve ser confirmado com a provedora, pois os planos e recursos podem mudar.
