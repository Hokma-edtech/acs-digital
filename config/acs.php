<?php

/*
|--------------------------------------------------------------------------
| ACS Digital : paramètres métier
|--------------------------------------------------------------------------
| Les rôles et droits ci-dessous traduisent la section 07 du cahier des
| charges. Les droits sont vérifiés côté serveur (Gate::before) à chaque
| action. Les incompatibilités (maker-checker) sont contrôlées dans les
| services métier, indépendamment des rôles cumulés par un utilisateur.
*/

return [
    'currency' => 'XOF',
    'mfa_required' => env('ACS_MFA_REQUIRED', true),
    'timezone' => 'Africa/Abidjan',

    'roles' => [
        'commercial' => 'Commercial',
        'gestionnaire_production' => 'Gestionnaire production',
        'responsable_production' => 'Responsable production',
        'tresorier' => 'Trésorier / caissier',
        'comptable' => 'Comptable',
        'responsable_financier' => 'Responsable financier',
        'controleur_interne' => 'Contrôleur interne',
        'dg' => 'Direction générale',
        'admin_it' => 'Administrateur IT',
        'auditeur' => 'Auditeur',
    ],

    // Droit => rôles autorisés.
    'abilities' => [
        'customers.view' => ['commercial', 'gestionnaire_production', 'responsable_production', 'tresorier', 'comptable', 'responsable_financier', 'controleur_interne', 'dg', 'auditeur'],
        'customers.manage' => ['commercial', 'gestionnaire_production', 'responsable_production'],
        'insurers.view' => ['commercial', 'gestionnaire_production', 'responsable_production', 'tresorier', 'comptable', 'responsable_financier', 'controleur_interne', 'dg', 'auditeur'],
        'insurers.manage' => ['responsable_production', 'responsable_financier'],
        'orders.view' => ['commercial', 'gestionnaire_production', 'responsable_production', 'controleur_interne', 'dg', 'auditeur'],
        'orders.create' => ['commercial', 'gestionnaire_production', 'responsable_production'],
        'orders.instruct' => ['gestionnaire_production', 'responsable_production'],
        'orders.approve' => ['responsable_production', 'dg'],
        'orders.cancel' => ['responsable_production', 'dg'],
        'policies.view' => ['commercial', 'gestionnaire_production', 'responsable_production', 'comptable', 'responsable_financier', 'controleur_interne', 'dg', 'auditeur'],
        'policies.manage' => ['gestionnaire_production', 'responsable_production'],
        'invoices.view' => ['gestionnaire_production', 'responsable_production', 'tresorier', 'comptable', 'responsable_financier', 'controleur_interne', 'dg', 'auditeur'],
        'invoices.draft' => ['gestionnaire_production', 'responsable_production'],
        'invoices.issue' => ['responsable_production', 'responsable_financier'],
        'invoices.credit' => ['responsable_financier'],
        'audit.view' => ['controleur_interne', 'dg', 'auditeur'],
        'users.manage' => ['admin_it'],
    ],

    // Workflow des ordres (section 02) : statut => transitions possibles => droit requis.
    'order_workflow' => [
        'enregistre' => ['instruction' => 'orders.instruct', 'annule' => 'orders.cancel', 'abandonne' => 'orders.instruct'],
        'instruction' => ['cotation' => 'orders.instruct', 'annule' => 'orders.cancel', 'abandonne' => 'orders.instruct'],
        'cotation' => ['offre_acceptee' => 'orders.instruct', 'annule' => 'orders.cancel', 'abandonne' => 'orders.instruct'],
        'offre_acceptee' => ['production_autorisee' => 'orders.approve', 'annule' => 'orders.cancel'],
        'production_autorisee' => ['police_recue' => 'orders.instruct', 'annule' => 'orders.cancel'],
        'police_recue' => ['execute' => 'orders.instruct'],
        'execute' => [],
        'annule' => [],
        'abandonne' => [],
    ],

    // Transitions qui exigent un visa indépendant de l'initiateur et du chargé de dossier.
    'order_independent_transitions' => ['production_autorisee'],

    // Transitions qui exigent un motif.
    'order_reason_required' => ['annule', 'abandonne'],

    'order_statuses' => [
        'enregistre' => 'Enregistré',
        'instruction' => 'En instruction',
        'cotation' => 'En cotation',
        'offre_acceptee' => 'Offre acceptée',
        'production_autorisee' => 'Production autorisée',
        'police_recue' => 'Police reçue',
        'execute' => 'Exécuté',
        'annule' => 'Annulé',
        'abandonne' => 'Abandonné',
    ],

    // Libellés des boutons d'action (verbe).
    'order_actions' => [
        'instruction' => 'Mettre en instruction',
        'cotation' => 'Lancer la cotation',
        'offre_acceptee' => "Enregistrer l'accord client",
        'production_autorisee' => 'Viser : autoriser la production',
        'police_recue' => 'Marquer la police reçue',
        'execute' => 'Clôturer (exécuté)',
        'annule' => "Annuler l'ordre",
        'abandonne' => 'Classer abandonné',
    ],

    'order_types' => [
        'affaire_nouvelle' => 'Affaire nouvelle',
        'avenant' => 'Avenant',
        'renouvellement' => 'Renouvellement',
        'resiliation' => 'Résiliation',
    ],

    'channels' => [
        'agence' => 'Agence',
        'telephone' => 'Téléphone',
        'email' => 'E-mail',
        'whatsapp' => 'WhatsApp',
        'courrier' => 'Courrier',
        'portail' => 'Portail',
    ],

    // Composantes d'une facture (colonnes des masques Excel).
    'invoice_components' => [
        'prime_nette' => 'Prime nette',
        'accessoires_compagnie' => 'Accessoires compagnie',
        'accessoires_acs' => 'Accessoires ACS',
        'taxes' => 'Taxes',
        'fga' => 'FGA',
        'carte_brune' => 'Carte brune',
    ],

    // Numérotation officielle. {Y} = année, {N:n} = compteur sur n chiffres.
    'numbering' => [
        'customer' => 'ACS-CLI-{N:6}',
        'portfolio' => 'ACS-PTF-{N:6}',
        'order' => 'ACS-ORD-{Y}-{N:6}',
        'invoice' => 'FAC-{Y}-{N:6}',
        'credit_note' => 'AV-{Y}-{N:6}',
    ],
];
