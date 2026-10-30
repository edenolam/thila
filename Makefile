SHELL := /bin/sh
.DEFAULT_GOAL := help

COMPOSE ?= docker compose
APP = $(COMPOSE) exec -T app
CONSOLE = $(APP) php bin/console
PROD_COMPOSE = $(COMPOSE) --env-file .env.prod.local -f compose.prod.yaml

ARGS ?=

.PHONY: help install up wait down restart status logs shell composer console migrate seed admin cache-clear test check lint-php fix-php analyse test-deploy demo prod-config prod-up prod-migrate prod-admin prod-down hostinger-package configure-db

help: ## Afficher les commandes disponibles
	@awk 'BEGIN {FS = ":.*## "} /^[a-z-]+:.*## / {printf "  %-16s %s\n", $$1, $$2}' $(MAKEFILE_LIST)

install: ## Démarrer et initialiser le site (sans écraser les contenus)
	$(MAKE) up
	$(MAKE) wait
	$(MAKE) migrate
	$(MAKE) seed
	$(MAKE) demo
	@printf '\nSite initialisé. Créer un administrateur avec : make admin\n'

up: ## Construire et démarrer les conteneurs
	$(COMPOSE) up -d --build

wait: ## Attendre Apache et la fin de l’installation Composer (60 s maximum)
	$(APP) php -r 'for ($$i = 0; $$i < 60; ++$$i) { $$socket = @fsockopen("127.0.0.1", 80, $$errno, $$error, 1); if ($$socket) { fclose($$socket); exit(0); } sleep(1); } fwrite(STDERR, "Application indisponible : consulter make logs.\n"); exit(1);'

down: ## Arrêter les conteneurs en conservant les données
	$(COMPOSE) down

restart: ## Redémarrer les services
	$(COMPOSE) restart

status: ## Afficher l’état des conteneurs
	$(COMPOSE) ps

logs: ## Suivre les logs Symfony / Apache
	$(COMPOSE) logs -f app

shell: ## Ouvrir un shell interactif dans le conteneur PHP
	$(COMPOSE) exec app sh

composer: ## Exécuter Composer : make composer ARGS='show'
	$(APP) composer $(ARGS)

console: ## Exécuter Symfony : make console ARGS='debug:router'
	$(CONSOLE) $(ARGS)

migrate: ## Appliquer les migrations MariaDB
	$(CONSOLE) doctrine:migrations:migrate --no-interaction

seed: ## Ajouter les contenus initiaux manquants
	$(CONSOLE) app:seed-content

admin: ## Créer un administrateur ou renouveler son mot de passe
	$(COMPOSE) exec app php bin/console app:create-admin

cache-clear: ## Vider le cache Symfony
	$(CONSOLE) cache:clear

test: ## Préparer la base de test isolée et exécuter PHPUnit
	$(APP) composer test -- $(ARGS)

check: ## Exécuter les mêmes contrôles que GitHub et valider le schéma de développement
	$(APP) composer check
	$(CONSOLE) doctrine:schema:validate

lint-php: ## Vérifier le style PHP et l’indentation (conventions Symfony)
	$(APP) composer lint:php

fix-php: ## Corriger automatiquement le style PHP et l’indentation
	$(APP) composer fix:php

analyse: ## Analyser le code et les tests avec PHPStan (niveau 6)
	$(APP) composer analyse

test-deploy: ## Tester la livraison et les retours arrière simulés (sans connexion SSH)
	$(APP) composer test-deploy

demo: ## Installer les trois articles d’exemple de la maquette (développement)
	$(CONSOLE) app:seed-demo

prod-config: ## Vérifier compose.prod.yaml avec .env.prod.local (sans afficher les secrets)
	$(PROD_COMPOSE) config --quiet

prod-up: ## Construire et démarrer la production VPS configurée
	$(PROD_COMPOSE) up -d --build

prod-migrate: ## Appliquer les migrations et initialiser les textes en production
	$(PROD_COMPOSE) exec -T app php bin/console doctrine:migrations:migrate --no-interaction
	$(PROD_COMPOSE) exec -T app php bin/console app:seed-content

prod-admin: ## Créer ou renouveler l’administrateur de production
	$(PROD_COMPOSE) exec app php bin/console app:create-admin

prod-down: ## Arrêter la production VPS en conservant les données
	$(PROD_COMPOSE) down

hostinger-package: ## Construire l’archive pour l’hébergement PHP mutualisé Hostinger
	sh scripts/package-hostinger.sh

configure-db: ## Saisir et vérifier la base Hostinger sans afficher son mot de passe
	python3 scripts/configure-hostinger-db.py $(ARGS)
