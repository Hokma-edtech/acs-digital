# ACS Digital : consignes pour le dépôt

- Application Laravel 13 destinée à un hébergement mutualisé cPanel : aucune dépendance à Docker, Redis, Node serveur ou démon permanent. Tâches de fond via Cron (`schedule:run`) et queue `database`.
- Langue de l'interface et des messages : français. Devise XOF en entiers (jamais de float).
- Toute écriture métier passe par un service de `app/Domain` dans une transaction, avec un événement `AuditLogger`. Les refus sont aussi journalisés (hors de la transaction annulée).
- Ne jamais ajouter de suppression ou de modification directe sur une pièce validée : correction par contre-passation ou avoir.
- Les droits sont dans `config/acs.php` et vérifiés côté serveur ; la séparation initiation / validation est contrôlée par identifiant d'utilisateur.
- Tests : `php artisan test` (SQLite en mémoire). Assets : `npm run build` avant un ZIP de déploiement.
