<?php

namespace App\Livewire;

use App\Models\InsuranceOrder;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class OrdersTable extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url]
    public string $status = '';

    #[Url]
    public bool $mine = false;

    public function updating(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('orders.view');
        $term = trim($this->search);

        $orders = InsuranceOrder::query()
            ->with(['customer', 'branch', 'assignee'])
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->mine, fn ($q) => $q->where('assigned_to', auth()->id()))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn ($w) => $w->where('reference', 'like', $like)
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $like)->orWhere('reference', 'like', $like)));
            })
            ->latest('id')
            ->paginate(25);

        return view('livewire.orders-table', ['orders' => $orders]);
    }
}
