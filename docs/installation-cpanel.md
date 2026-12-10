# Installation sur Arvixe / cPanel

Ce guide suit la section 14 bis du DAT. Ne jamais transmettre les identifiants cPanel ni des données clients réelles à un tiers ou à un assistant.

## 1. Vérifications préalables (dans cPanel)

| Point | Où le voir | Attendu |
|---|---|---|
| Version PHP (web et CLI) | *Select PHP Version* / *MultiPHP Manager*, Terminal `php -v` | 8.3 ou plus |
| Extensions | *Select PHP Version > Extensions* | pdo_mysql, openssl, mbstring, dom, xml, fileinfo, zip, gd, intl, bcmath, ctype, tokenizer |
| Base de données | *Server Information* | MySQL 8.0+ ou MariaDB 10.6+, moteur InnoDB |
| Cron | *Cron Jobs* | intervalle de 5 minutes autorisé |
| Terminal / SSH | *Terminal* | recommandé pour les migrations |
| Quotas | *Resource Usage* | CPU, RAM, inodes et disque suffisants |

Si PHP 8.3 n'est pas disponible, ne pas installer : demander la mise à jour à l'hébergeur.

Constat du 10/12/2026 sur le compte ACS : PHP 8.3 (ea-php83) est disponible et c'est la version système par défaut ; les domaines existants restent en 8.2 et ne doivent pas être modifiés. MySQL : Percona Server 5.7.23, utf8mb4 (compatible). La base existante `acs` n'est pas réutilisée : créer une base dédiée.

## 2. Construire le ZIP (sur un poste, pas sur le serveur)

```bash
bash deploy/cpanel/build.sh
```

Le ZIP (`dist/acs-digital-<version>.zip`) contient `vendor/` et `public/build/`, sans `.env`, `node_modules` ni tests. Son empreinte SHA-256 est écrite à côté.

## 3. Base de données

*MySQL Database Wizard* : créer la base (ex. `cpuser_acs`) et un utilisateur applicatif dédié avec un mot de passe fort. Droits : SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, DROP, REFERENCES, LOCK TABLES.

## 4. Code et sous-domaine

1. *File Manager* : téléverser le ZIP dans le dossier personnel et l'extraire dans `~/acs-digital`.
2. *Domains / Subdomains* : créer `erp.acs.ci` avec pour racine **`acs-digital/public`**.
3. Si cPanel impose une racine sous `public_html` : copier uniquement le contenu de `~/acs-digital/public` dans ce dossier, puis remplacer son `index.php` par `deploy/cpanel/public_html-index.php`.
4. *MultiPHP Manager* : régler `erp.acs.ci` sur **PHP 8.3 (ea-php83)** explicitement (et non « inherit »), sans toucher aux autres domaines.
5. *SSL/TLS Status* : activer AutoSSL pour le sous-domaine.

## 5. Configuration

Créer `~/acs-digital/.env` à partir de `deploy/cpanel/env.production.example` (APP_DEBUG=false, identifiants de base, SMTP). Puis dans *Terminal* (le `php` par défaut du Terminal peut différer : utiliser le binaire 8.3) :

```bash
cd ~/acs-digital
alias php=/opt/cpanel/ea-php83/root/usr/bin/php && php -v
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force          # rôles et branches uniquement
php artisan acs:create-user admin@acs.ci "Administrateur" --role=admin_it
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```

Sans Terminal : demander à l'hébergeur une procédure sécurisée. Ne jamais exposer d'installateur web ou de route Artisan.

## 6. Cron

Voir `deploy/cpanel/cron.txt` : `php artisan schedule:run` toutes les 5 minutes, avec le chemin complet du dossier personnel (`echo $HOME`, ex. `/home3/assureur`) (vérification quotidienne de la chaîne d'audit, traitement de la file).

## 7. Contrôles après installation

- `https://erp.acs.ci/.env`, `/vendor/`, `/storage/` doivent répondre 404 ou 403.
- `https://erp.acs.ci/up` répond 200.
- Connexion, enrôlement MFA, création d'un client fictif, puis suppression via la recette (base distincte).
- `php artisan acs:audit-verify` affiche « Chaîne d'audit intègre ».

## 8. Sauvegardes

Export quotidien chiffré de la base (*Backup* ou `mysqldump`) **et** de `storage/app/private`, conservé hors du compte cPanel. Tester une restauration complète sur un environnement distinct avant la mise en service (T17).

## Mise à jour

Construire un nouveau ZIP, activer la maintenance (`php artisan down`), remplacer le code en conservant `.env` et `storage/`, puis `php artisan migrate --force`, recacher la config et `php artisan up`.
