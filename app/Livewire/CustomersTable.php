<?php

namespace App\Livewire;

use App\Models\Customer;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Liste des clients : recherche par nom, référence, téléphone ou immatriculation. */
class CustomersTable extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('customers.view');
        $term = trim($this->search);

        $customers = Customer::query()
            ->with('manager')
            ->withCount(['orders', 'policies'])
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn ($w) => $w->where('name', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('reference', 'like', $like)
                    ->orWhere('phone', 'like', $like)
                    ->orWhereHas('assets', fn ($a) => $a->where('identifier', 'like', $like))
                    ->orWhereHas('policies', fn ($p) => $p->where('policy_number', 'like', $like)));
            })
            ->orderBy('name')
            ->paginate(25);

        return view('livewire.customers-table', ['customers' => $customers]);
    }
}
