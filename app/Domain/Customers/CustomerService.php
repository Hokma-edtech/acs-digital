<?php

namespace App\Domain\Customers;

use App\Domain\Audit\AuditLogger;
use App\Domain\Shared\SequenceGenerator;
use App\Models\Customer;
use App\Models\Portfolio;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CustomerService
{
    public function __construct(private SequenceGenerator $sequences, private AuditLogger $audit) {}

    /** Crée le client (ACS-CLI) et son portefeuille principal. */
    public function create(array $data, User $by): Customer
    {
        return DB::transaction(function () use ($data, $by) {
            $customer = new Customer($data);
            $customer->reference = $this->sequences->next('customer');
            $customer->created_by = $by->id;
            $customer->manager_id ??= $by->id;
            $customer->save();

            $this->createPortfolio($customer, 'Portefeuille principal', $by);
            $this->audit->record('customer.created', $customer, after: $customer->only(['reference', 'type', 'name', 'first_name']), user: $by);

            return $customer;
        });
    }

    public function update(Customer $customer, array $data, User $by): Customer
    {
        return DB::transaction(function () use ($customer, $data, $by) {
            $before = $customer->only(array_keys($data));
            $customer->fill($data)->save();
            $this->audit->record('customer.updated', $customer, $before, $customer->only(array_keys($data)), user: $by);

            return $customer;
        });
    }

    public function createPortfolio(Customer $customer, string $name, User $by): Portfolio
    {
        $portfolio = new Portfolio(['name' => $name, 'manager_id' => $customer->manager_id]);
        $portfolio->reference = $this->sequences->next('portfolio');
        $portfolio->customer()->associate($customer);
        $portfolio->save();
        $this->audit->record('portfolio.created', $portfolio, after: ['reference' => $portfolio->reference, 'customer' => $customer->reference], user: $by);

        return $portfolio;
    }
}
