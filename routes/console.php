<?php

use App\Domain\Audit\AuditLogger;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('acs:create-user {email} {name} {--role=* : Codes de rôle (config/acs.php)}', function (AuditLogger $audit) {
    $roles = $this->option('role');
    $unknown = array_diff($roles, array_keys(config('acs.roles')));
    if (! $roles || $unknown) {
        $this->error('Rôle(s) invalide(s). Rôles possibles : '.implode(', ', array_keys(config('acs.roles'))));

        return 1;
    }
    $password = $this->secret('Mot de passe (12 caractères minimum)');
    if (strlen((string) $password) < 12 || $password !== $this->secret('Confirmation')) {
        $this->error('Mot de passe trop court ou confirmation différente.');

        return 1;
    }
    $user = User::create(['email' => $this->argument('email'), 'name' => $this->argument('name'), 'password' => Hash::make($password)]);
    $user->roles()->attach(Role::whereIn('code', $roles)->pluck('id'));
    $audit->record('user.created', $user, after: ['email' => $user->email, 'roles' => $roles], reason: 'Création en ligne de commande');
    $this->info("Utilisateur {$user->email} créé. La double authentification sera demandée à la première connexion.");
})->purpose('Créer un utilisateur ACS Digital avec ses rôles');

Artisan::command('acs:audit-verify', function (AuditLogger $audit) {
    $broken = $audit->verify();
    if ($broken) {
        Log::critical("Chaîne d'audit rompue à l'événement #$broken");
        $this->error("Chaîne d'audit rompue à l'événement #$broken");

        return 1;
    }
    $this->info("Chaîne d'audit intègre.");
})->purpose("Vérifier l'intégrité de la chaîne de hash du journal d'audit");

// Cron cPanel : php artisan schedule:run toutes les 5 minutes.
Schedule::command('acs:audit-verify')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('queue:work --stop-when-empty --max-time=240')->everyFiveMinutes()->withoutOverlapping();
