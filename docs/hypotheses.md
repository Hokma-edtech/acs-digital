# Hypothèses à valider avec ACS

Le sprint 1 applique des choix par défaut là où le cahier des charges laisse la décision à ACS. Chaque point est paramétrable.

| # | Sujet | Choix actuel | Où le changer |
|---|---|---|---|
| H1 | Numérotation | `ACS-CLI-000001`, `ACS-ORD-2026-000001`, `FAC-2026-000001`, `AV-2026-000001` ; compteurs annuels pour ordres et factures | `config/acs.php` › `numbering` |
| H2 | Format des bordereaux | Masque : `B20/2026/NSIA VIE`. À confirmer : compteur par compagnie ou global ? (sprint 2) | à venir |
| H3 | Bénéficiaire des composantes | Prime nette, accessoires compagnie, taxes, FGA, carte brune → compagnie ; accessoires ACS → ACS | `InvoiceService::BENEFICIARIES` |
| H4 | Arrondi de la commission | Prime nette × taux, arrondi au franc le plus proche | `InvoiceService::commission()` |
| H5 | Visa indépendant | Exigé pour « production autorisée », l'émission de facture et l'avoir | `config/acs.php` › `order_independent_transitions` |
| H6 | Matrice des droits | Traduction de la section 07 du cahier des charges | `config/acs.php` › `abilities` |
| H7 | Taxes et FGA | Saisies par composante (pas encore de barème daté) | barèmes au sprint 2 |
| H8 | Couverture | Aucune règle de prise d'effet encore activée : à paramétrer avec la conformité (Code CIMA art. 13) | sprint 2 |
