<?php

namespace Database\Seeders;

use App\Domain\Customers\CustomerService;
use App\Domain\Orders\OrderService;
use App\Models\InsuranceBranch;
use App\Models\Insurer;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Données FICTIVES de recette. Ne jamais exécuter en production :
 * php artisan db:seed --class=DemoSeeder (refusé si APP_ENV=production).
 */
class DemoSeeder extends Seeder
{
    public function run(CustomerService $customers, OrderService $orders): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoSeeder refusé en production.');

            return;
        }

        $this->call(ReferenceSeeder::class);
        $password = env('DEMO_PASSWORD', 'Recette-ACS-2026!');

        $users = [];
        foreach (config('acs.roles') as $code => $name) {
            $users[$code] = User::query()->updateOrCreate(
                ['email' => "$code@demo.acs.local"],
                ['name' => "$name (démo)", 'password' => Hash::make($password), 'is_active' => true],
            );
            $users[$code]->roles()->syncWithoutDetaching([Role::where('code', $code)->value('id')]);
        }

        $insurers = [
            ['code' => 'ALPHA-VIE', 'name' => 'Alpha Vie Assurances (fictif)'],
            ['code' => 'ALPHA-IARD', 'name' => 'Alpha IARD (fictif)'],
            ['code' => 'BETA', 'name' => 'Beta Assurances (fictif)'],
            ['code' => 'GAMMA', 'name' => 'Gamma Assurances (fictif)'],
        ];
        foreach ($insurers as $i) {
            Insurer::query()->updateOrCreate(['code' => $i['code']], $i);
        }

        $commercial = $users['commercial'];
        $auto = InsuranceBranch::where('code', 'AUTO')->first();

        foreach ([
            ['type' => 'physique', 'name' => 'KOUASSI', 'first_name' => 'Aya', 'phone' => '+225 07 00 00 00 01', 'city' => 'Abidjan'],
            ['type' => 'morale', 'name' => 'Transports Lagune SARL (fictif)', 'phone' => '+225 27 00 00 00 02', 'city' => 'Abidjan'],
            ['type' => 'physique', 'name' => 'TRAORE', 'first_name' => 'Moussa', 'phone' => '+225 05 00 00 00 03', 'city' => 'Bouaké'],
        ] as $data) {
            $customer = $customers->create($data, $commercial);
            $asset = $customer->assets()->create(['type' => 'vehicule', 'identifier' => 'AB-'.random_int(1000, 9999).'-CI', 'description' => 'Véhicule de tourisme']);
            $orders->register($customer->portfolios()->first(), [
                'branch_id' => $auto->id,
                'insured_asset_id' => $asset->id,
                'type' => 'affaire_nouvelle',
                'channel' => 'agence',
                'description' => 'Assurance automobile tous risques',
                'assigned_to' => $users['gestionnaire_production']->id,
            ], $commercial);
        }
    }
}
