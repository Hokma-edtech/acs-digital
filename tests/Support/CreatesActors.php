<?php

namespace Tests\Support;

use App\Domain\Customers\CustomerService;
use App\Models\InsuranceBranch;
use App\Models\Insurer;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\ReferenceSeeder;

trait CreatesActors
{
    protected function seedReferences(): void
    {
        $this->seed(ReferenceSeeder::class);
    }

    protected function actor(string ...$roles): User
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::whereIn('code', $roles)->pluck('id'));

        return $user;
    }

    protected function insurer(string $code = 'ALPHA'): Insurer
    {
        return Insurer::query()->firstOrCreate(['code' => $code], ['name' => "Compagnie $code"]);
    }

    protected function branch(string $code = 'AUTO'): InsuranceBranch
    {
        return InsuranceBranch::where('code', $code)->firstOrFail();
    }

    protected function customerFor(User $by)
    {
        return app(CustomerService::class)->create(['type' => 'physique', 'name' => 'KONAN', 'first_name' => 'Ange'], $by);
    }
}
