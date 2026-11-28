# Démo Symfony 8.2 : une commande pour passer d'une étape à l'autre.
#
#   make next    étape suivante : checkout du tag, composer install, cache,
#                redémarrage du serveur, ouverture de la page
#   make demo    lance la démo de l'étape courante
#   make diff    ce qui a changé depuis l'étape précédente
#
# Ce Makefile évolue à chaque tag : seul le bloc « Étape courante » change.
# BROWSER=0 make next  pour ne pas ouvrir le navigateur.

# ------------------------------------------------------------------------------
# Étape courante
# ------------------------------------------------------------------------------
STEP       := 04-lock-avant
STEP_TITLE := \#[Lock] · avant (le double clic qui paie deux fois)
STEP_URL   := /demo/lock

define STEP_NOTES
Le paiement prend 2 s. Deux requêtes simultanées = deux paiements.
make demo envoie les deux requêtes depuis le terminal.
endef
export STEP_NOTES

demo: ## Lance la démo de cette étape
	@curl -s -X POST -o /dev/null $(HOST)/demo/lock/reset
	@echo "Deux paiements simultanés de la commande #42 (chacun prend 2 s) :"
	@for i in 1 2; do ( r=$$(curl -s -X POST -w '\n%{http_code} %{time_total}' $(HOST)/demo/lock/orders/42/pay); meta=$$(echo "$$r" | tail -1); msg=$$(echo "$$r" | sed '$$d' | php -r '$$d = json_decode(stream_get_contents(STDIN), true); echo is_array($$d) ? ($$d["error"] ?? $$d["status"] ?? "") : "";'); echo "  Requête $$i → HTTP $${meta%% *} en $${meta##* }s$${msg:+ · $$msg}" ) & done; wait
	@curl -s $(HOST)/demo/lock | grep -o 'Paiements enregistrés : [0-9]*' | sed 's/^/  /'

# ------------------------------------------------------------------------------
# Commun à toutes les étapes
# ------------------------------------------------------------------------------
.DEFAULT_GOAL := help
SHELL := /bin/bash

TAGS    := 00-init 01-exception-avant 01-exception-apres 02-forms-avant 02-forms-apres 03-console-avant 03-console-apres 04-lock-avant 04-lock-apres 04-lock-bonus 05-sudo-avant 05-sudo-apres
HOST    := http://127.0.0.1:8000
CONSOLE := php bin/console
BROWSER ?= 1

.PHONY: help next prev first goto start stop demo diff open

help: ## Affiche l'étape courante et les commandes
	@echo ""
	@echo "  Étape $(STEP) : $(STEP_TITLE)"
	@echo ""
	@echo "$$STEP_NOTES" | sed 's/^/    /'
	@echo ""
	@grep -E '^[a-z]+:.*## ' $(firstword $(MAKEFILE_LIST)) | awk 'BEGIN {FS = ":.*## "}; {printf "  \033[32mmake %-6s\033[0m %s\n", $$1, $$2}'
	@echo ""

next: ## Passe à l'étape suivante (checkout, install, serveur, page)
	@current=$$(git describe --tags --exact-match 2>/dev/null); \
	if [ -z "$$current" ]; then echo "Vous n'êtes pas sur une étape : 'make first' pour commencer."; exit 1; fi; \
	tag=$$(echo "$(TAGS)" | tr ' ' '\n' | grep -A1 -x "$$current" | sed -n 2p); \
	if [ -z "$$tag" ]; then echo "C'était la dernière étape ! (c'est aussi la version finale, celle de main)"; exit 0; fi; \
	$(MAKE) --no-print-directory goto TAG=$$tag

prev: ## Revient à l'étape précédente
	@current=$$(git describe --tags --exact-match 2>/dev/null); \
	if [ -z "$$current" ]; then tag=$(lastword $(TAGS)); \
	else tag=$$(echo "$(TAGS)" | tr ' ' '\n' | grep -B1 -x "$$current" | sed -n '1{/^'"$$current"'$$/!p;}'); fi; \
	if [ -z "$$tag" ]; then echo "Vous êtes déjà à la première étape."; exit 0; fi; \
	$(MAKE) --no-print-directory goto TAG=$$tag

first: ## Revient au tout début (00-init)
	@$(MAKE) --no-print-directory goto TAG=$(firstword $(TAGS))

goto: ## Va à une étape précise : make goto TAG=02-forms-avant
	@echo " $(TAGS) main " | grep -q " $(TAG) " || { echo "TAG inconnu : '$(TAG)'. Choisissez parmi : $(TAGS) main"; exit 1; }
	@git checkout -q $(TAG)
	@$(MAKE) --no-print-directory start

start: ## Installe, vide le cache, relance le serveur et ouvre la page de l'étape
	@echo "→ composer install"
	@composer install --quiet
	@rm -rf var/cache
	@echo "→ redémarrage du serveur"
	@symfony server:stop >/dev/null 2>&1 || true
	@symfony server:start --daemon --no-tls >/dev/null 2>&1 || { echo "Le serveur n'a pas démarré : lancez symfony server:start pour voir l'erreur."; exit 1; }
	@echo "→ Symfony $$($(CONSOLE) --version | grep -o 'v8\.[0-9.]*')"
	@$(MAKE) --no-print-directory help
	@if [ -n "$(STEP_URL)" ]; then $(MAKE) --no-print-directory open PAGE=$(STEP_URL); fi

stop: ## Arrête le serveur
	@symfony server:stop

diff: ## Affiche ce qui change par rapport à l'étape précédente
	@current=$$(git describe --tags --exact-match 2>/dev/null); \
	prev=$$(echo "$(TAGS)" | tr ' ' '\n' | grep -B1 -x "$$current" | sed -n '1{/^'"$$current"'$$/!p;}'); \
	if [ -z "$$prev" ]; then echo "Pas d'étape précédente."; exit 0; fi; \
	echo "git diff $$prev $$current"; \
	git --no-pager diff --stat $$prev $$current -- . ':!composer.lock' ':!symfony.lock' ':!Makefile'; \
	git diff $$prev $$current -- . ':!composer.lock' ':!symfony.lock' ':!Makefile'

open:
	@if [ "$(BROWSER)" = "1" ]; then (command -v open >/dev/null && open $(HOST)$(PAGE)) || (command -v xdg-open >/dev/null && xdg-open $(HOST)$(PAGE)) || true; fi
	@echo "→ $(HOST)$(PAGE)"
