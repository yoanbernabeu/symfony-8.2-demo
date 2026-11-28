# Symfony 8.2 : 5 nouveautés, un tag par étape

Démo de 5 nouveautés de Symfony 8.2, à parcourir de tag en tag pour voir l'avant et l'après.

| # | Nouveauté | Tags |
|---|---|---|
| 1 | Nouvelle page d'exception | `01-exception-avant` (Symfony 8.1) → `01-exception-apres` (Symfony 8.2) |
| 2 | Formulaires par attributs (`#[AsFormType]`, `#[FormField]`) | `02-forms-avant` → `02-forms-apres` |
| 3 | Sous-commandes console (`tenant users import`) | `03-console-avant` → `03-console-apres` |
| 4 | Verrouiller un contrôleur (`#[Lock]`) | `04-lock-avant` → `04-lock-apres` → `04-lock-bonus` |
| 5 | Sudo mode (`IS_AUTHENTICATED_RECENTLY`) | `05-sudo-avant` → `05-sudo-apres` |

Ce README est le même à chaque étape : vous pouvez le relire à tout moment pendant le parcours.

## Démarrer

Prérequis : PHP 8.4+, Composer, la [CLI Symfony](https://symfony.com/download) et `make`. Pas de base de données : l'utilisateur de démo est en mémoire (`yoan` / `demo`).

```bash
git clone https://github.com/yoanbernabeu/symfony-8.2-demo.git
cd symfony-8.2-demo
make first
```

`make first` va à la première étape (`00-init`), lance `composer install`, démarre le serveur sur **http://127.0.0.1:8000** (en http, sans TLS) et ouvre la page.

## Parcourir les étapes

```bash
make next      # étape suivante : checkout du tag, composer install, cache,
               # redémarrage du serveur et ouverture de la page de l'étape
make demo      # lance la démo de l'étape (dans le terminal pour la console et le lock)
make diff      # ce qui a changé depuis l'étape précédente
make prev      # étape précédente
make goto TAG=04-lock-avant
make help      # l'étape courante, ce qu'il faut regarder et les commandes
make stop      # arrête le serveur
```

Le Makefile évolue à chaque tag : son bloc « Étape courante » décrit l'étape où vous êtes. Avec `BROWSER=0 make next`, le navigateur ne s'ouvre pas. La dernière étape (`05-sudo-apres`) est aussi la version finale, celle de `main`.

Pendant le parcours, git est en « detached HEAD » : c'est normal, on est posé sur un tag et pas sur une branche. Pour revenir sur `main` à la fin : `make goto TAG=main` (ou `git checkout main`).

<details>
<summary>Sans make</summary>

```bash
git checkout 01-exception-avant
composer install                     # indispensable : 00-init et 01-exception-avant sont en Symfony 8.1
symfony server:stop; symfony server:start -d --no-tls
git diff 01-exception-avant 01-exception-apres -- . ':!composer.lock' ':!symfony.lock' ':!Makefile'
```

</details>

## Les 5 démos

### 1. Nouvelle page d'exception

- Page : http://127.0.0.1:8000/demo/exception
- L'erreur : une facture qui plante pendant l'affichage d'un template Twig (la fonction `invoice_total()` ne trouve pas le tarif d'un produit). Twig enveloppe l'erreur, ce qui donne trois exceptions emboîtées.
- `01-exception-avant` : la page d'erreur de Symfony 8.1. Trois blocs d'exceptions, une cinquantaine de lignes de Twig et de Symfony, et la vraie cause (« Aucun tarif pour le produit SF-82 ») repliée tout en bas.
- `01-exception-apres` : la même erreur en 8.2. Les trois exceptions sont résumées dans l'en-tête, la vraie cause est visible immédiatement, les lignes `vendor` sont repliées, et les logs suivent la trace.
- Aucun code applicatif ne change. Le diff contient seulement la montée de version dans `composer.json` (`8.1.*` → `8.2.*`, plus les contraintes de `symfony/flex` et `monolog-bundle` mises à jour par Composer), la recipe Flex `config/packages/csrf_protection.yaml` et une dépréciation corrigée dans `config/routes/security.yaml`.

### 2. Formulaires par attributs

- Page : http://127.0.0.1:8000/demo/form
- `02-forms-avant` : un DTO `EventRegistration` et une classe `EventRegistrationType` qui décrit chaque champ.
- `02-forms-apres` : la classe `FormType` est supprimée. `#[AsFormType]` sur le DTO et `#[FormField]` sur chaque propriété suffisent. Les types sont devinés depuis le PHP : `int` donne `IntegerType`, `?\DateTimeImmutable` donne `DateTimeType`, `bool` donne `CheckboxType`. Le contrôleur fait `createForm(EventRegistration::class, $registration)`.
- Bonus : `empty_data` est lui aussi déduit du type. Pour le voir, videz « Nombre de places » et validez. À l'étape `02-forms-avant`, on obtient une erreur 500 « Expected argument of type "int", "null" given ». À l'étape `02-forms-apres`, le champ vaut `0` et la contrainte `Range` affiche son message.

### 3. Sous-commandes console

```bash
# 03-console-avant : deux commandes, l'option --tenant déclarée deux fois
php bin/console tenant:users:list --tenant=globex
php bin/console tenant:users:import data/new-users.csv --dry-run

# 03-console-apres : un groupe "tenant" avec une option partagée
php bin/console tenant --help
php bin/console tenant --name=globex users list
php bin/console tenant users import data/new-users.csv --dry-run
php bin/console cache clear          # marche aussi pour toutes les commandes existantes
```

L'option `--name` appartient au groupe : elle se place juste après `tenant` (`tenant --name=globex users list`). `tenant users list --name=globex` et `tenant:users:list --name=globex` ne la connaissent pas. Avec `tenant:users:list`, le tenant par défaut (`acme`) est utilisé. Pour voir les sous-commandes d'un niveau : `tenant users --help`.

### 4. `#[Lock]` sur un contrôleur

- Page : http://127.0.0.1:8000/demo/lock. Cliquez sur « Simuler un double clic » (ou lancez `make demo`) : deux POST partent en même temps, et le paiement prend 2 secondes.
- `04-lock-avant` : les deux requêtes passent, la commande est payée deux fois.
- `04-lock-apres` : `#[Lock('payment-{order}')]` sur l'action. La requête arrivée en second reçoit immédiatement un `409 Conflict` (dans `make demo`, ce peut être « Requête 1 » ou « Requête 2 »).
- `04-lock-bonus` : un argument `?LockConflictedException $conflict` permet de reprendre la main et de renvoyer un message propre.

### 5. Sudo mode

- Page : http://127.0.0.1:8000/account (connexion `yoan` / `demo`), puis « Changer mon email ».
- `05-sudo-avant` : la page est accessible tant qu'on est connecté, même depuis des semaines.
- `05-sudo-apres` : `#[IsGranted('IS_AUTHENTICATED_RECENTLY')]`. Pour la démo, « récemment » veut dire moins de 30 s (`recent_authentication_lifetime: 30`, 2 h par défaut). Après ce délai, Symfony redemande le mot de passe avec l'identifiant déjà rempli, puis renvoie sur la page demandée.

## Licence

[MIT](LICENSE)
