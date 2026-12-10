# ACS Digital

Système de gestion de courtage d'assurance (IBMS) d'Assureurs Conseil Service, Côte d'Ivoire.
Spécification de référence : *ACS Digital, cahier des charges et DAT cPanel v1.1* (10/12/2026).

Monolithe Laravel 13 (PHP 8.3+), Blade + Livewire 4 + Tailwind 4, MySQL/MariaDB InnoDB.
Conçu pour l'hébergement mutualisé Arvixe/cPanel : pas de Docker, Redis, Node.js serveur ni démon permanent.

## État d'avancement

| Sprint | Contenu | État |
|---|---|---|
| 1 · Noyau | Identité (rôles, MFA TOTP), audit chaîné, clients et portefeuilles, ordres et workflow, compagnies, polices, factures et avoirs, API v1 | **ce dépôt** |
| 2 · Finance | Encaissements, acomptes, affectations, grand livre, bordereaux, situations de compte (3 masques Excel/PDF), commissions | à venir |
| 3 · Contrôle | Rapprochements banque/compagnies, alertes antifraude F01–F10, tests T01–T18 complets, ZIP cPanel | à venir |
| P1 / P2 | Sinistres, renouvellements, portail client, ETL et BI | plus tard |

## Principes appliqués

- **Aucune opération validée ne disparaît** : ordres, polices, factures émises et événements d'audit ne peuvent être ni supprimés ni modifiés par l'application. Une facture se corrige par avoir.
- **Maker-checker** : le visa « production autorisée » d'un ordre et l'émission d'une facture sont refusés à l'initiateur et au chargé de dossier, même s'il cumule plusieurs rôles.
- **Journal d'audit append-only** chaîné par SHA-256, refus compris. `php artisan acs:audit-verify` détecte toute altération directe en base.
- **Montants en francs CFA entiers** (XOF n'a pas de subdivision), jamais de float. Total TTC et commission toujours calculés.
- **Numérotation officielle** continue et verrouillée (`SELECT … FOR UPDATE`) : `ACS-CLI-000001`, `ACS-ORD-2026-000001`, `FAC-2026-000001`, `AV-2026-000001`.
- **Verrou optimiste** sur les ordres et brouillons (HTTP 409 si la version est obsolète).

## Structure

```
app/Domain/        Services métier (Audit, Customers, Orders, Policies, Billing, Shared)
app/Models/        Modèles Eloquent et garde-fous d'immuabilité
app/Http/          Contrôleurs web et API v1, middlewares (MFA, compte actif, request id)
app/Livewire/      Listes interactives (clients, ordres)
config/acs.php     Rôles, droits, workflow des ordres, composantes de prime, numérotation
deploy/cpanel/     Script de build du ZIP, modèle .env de production, Cron
docs/              Guide d'installation cPanel et hypothèses à valider
```

## Démarrage en local

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
# Données fictives : définir DEMO_PASSWORD dans .env, puis
php artisan migrate --seed --seeder=DemoSeeder
php artisan serve
```

Comptes de démonstration : `<rôle>@demo.acs.local` (ex. `commercial@demo.acs.local`, `responsable_production@demo.acs.local`) avec `DEMO_PASSWORD`.
En local, `ACS_MFA_REQUIRED=false` permet de passer la double authentification.

## Tests

```bash
php artisan test
```

## API v1

Authentification par jeton Sanctum (`Authorization: Bearer …`). Toutes les routes vérifient les droits côté serveur.

| Méthode | Route | Effet |
|---|---|---|
| POST | `/api/v1/customers` | Créer un client et son portefeuille principal |
| GET | `/api/v1/customers/{id}/portfolio` | Portefeuille, ordres, polices, factures |
| POST | `/api/v1/insurance-orders` | Enregistrer un ordre |
| POST | `/api/v1/insurance-orders/{id}/submit` | Mettre en instruction (`version` requis) |
| POST | `/api/v1/insurance-orders/{id}/approve` | Visa : production autorisée (`version` requis) |
| POST | `/api/v1/insurance-orders/{id}/transition` | Transition explicite (`to`, `version`, `comment`) |
| GET | `/api/v1/audit/events` | Journal d'audit (contrôle interne, DG, auditeur) |

## Déploiement

Voir [docs/installation-cpanel.md](docs/installation-cpanel.md).
