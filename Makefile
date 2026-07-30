SHELL := /bin/sh

COMPOSE := docker compose
ENV_FILE := .env
APP_IMAGE := psychology-room-booking-app
NGINX_IMAGE := psychology-room-booking-nginx

.PHONY: setup ensure-env generate-key up down rebuild repair logs shell test lint migrate fresh queue verify-runtime

setup: ensure-env
	$(COMPOSE) build
	$(MAKE) generate-key
	$(COMPOSE) up -d postgres redis
	$(COMPOSE) run --rm app php artisan migrate --seed --force
	$(COMPOSE) up -d

ensure-env:
	@if [ ! -f "$(ENV_FILE)" ]; then \
		cp .env.example "$(ENV_FILE)"; \
		echo "Arquivo $(ENV_FILE) criado a partir de .env.example."; \
	fi

generate-key: ensure-env
	@if grep -Eq '^APP_KEY=base64:.+' "$(ENV_FILE)"; then \
		echo "APP_KEY já está configurada."; \
	else \
		generated_key="$$( \
			$(COMPOSE) run --rm --no-deps -T \
				--entrypoint php app \
				-r 'echo "base64:".base64_encode(random_bytes(32)).PHP_EOL;' \
			| tail -n 1 \
			| tr -d '\r' \
		)"; \
		if [ -z "$$generated_key" ]; then \
			echo "Não foi possível gerar a APP_KEY." >&2; \
			exit 1; \
		fi; \
		awk -v key="$$generated_key" ' \
			BEGIN { updated = 0 } \
			/^APP_KEY=/ { print "APP_KEY=" key; updated = 1; next } \
			{ print } \
			END { if (!updated) print "APP_KEY=" key } \
		' "$(ENV_FILE)" > "$(ENV_FILE).tmp"; \
		mv "$(ENV_FILE).tmp" "$(ENV_FILE)"; \
		echo "APP_KEY gerada e salva em $(ENV_FILE)."; \
	fi

repair: ensure-env
	$(COMPOSE) down --remove-orphans
	-docker image rm -f $(APP_IMAGE) $(NGINX_IMAGE)
	docker builder prune -af
	$(COMPOSE) build --no-cache --pull app nginx
	$(MAKE) verify-runtime
	$(COMPOSE) up -d postgres redis
	$(COMPOSE) run --rm app php artisan migrate --seed --force
	$(COMPOSE) up -d

verify-runtime:
	$(COMPOSE) run --rm --no-deps --entrypoint php app -r 'if (!extension_loaded("gd")) { fwrite(STDERR, "GD não carregou.\n"); exit(1); } require "/var/www/html/vendor/autoload.php"; if (!trait_exists("Carbon\\Traits\\Boundaries")) { fwrite(STDERR, "Carbon está incompleto.\n"); exit(1); } echo "GD e Carbon validados.\n";'

up: ensure-env
	$(COMPOSE) up -d

down:
	$(COMPOSE) down

rebuild: ensure-env
	$(COMPOSE) up -d --build

logs:
	$(COMPOSE) logs -f --tail=200

shell:
	$(COMPOSE) exec app sh

test: ensure-env
	$(COMPOSE) run --rm app php artisan test

lint: ensure-env
	$(COMPOSE) run --rm app ./vendor/bin/pint --test

migrate: ensure-env
	$(COMPOSE) run --rm app php artisan migrate --force

fresh: ensure-env
	$(COMPOSE) run --rm app php artisan migrate:fresh --seed --force

queue:
	$(COMPOSE) logs -f worker scheduler
