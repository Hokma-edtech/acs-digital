<?php

namespace Database\Seeders;

use App\Models\InsuranceBranch;
use App\Models\Role;
use Illuminate\Database\Seeder;

/** Référentiels nécessaires en production : rôles et branches. */
class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('acs.roles') as $code => $name) {
            Role::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }

        $branches = [
            'AUTO' => 'Automobile',
            'SANTE' => 'Santé',
            'VIE' => 'Vie',
            'MRH' => 'Multirisque habitation',
            'MRP' => 'Multirisque professionnelle',
            'TRANSPORT' => 'Transport',
            'RC' => 'Responsabilité civile',
            'IARD' => 'Autres IARD',
        ];
        foreach ($branches as $code => $name) {
            InsuranceBranch::query()->updateOrCreate(['code' => $code], ['name' => $name]);
        }
    }
}
