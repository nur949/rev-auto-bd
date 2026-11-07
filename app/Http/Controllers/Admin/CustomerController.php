<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([Customer::STATUS_ACTIVE, Customer::STATUS_BLOCKED])],
        ]);

        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? null;
        $like = '%'.addcslashes($search, '%_\\').'%';

        $customers = Customer::query()
            ->select(['id', 'name', 'phone', 'district', 'status', 'created_at'])
            ->withCount('orders')
            ->withSum('orders', 'total')
            ->when($status, fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('name', 'like', $like)
                ->orWhere('phone', 'like', $like)))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $search,
            'status' => $status,
            'counts' => Customer::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Customer $customer): View
    {
        $orders = $customer->orders()
            ->latest()
            ->paginate(20, ['id', 'order_number', 'customer_name', 'phone', 'address', 'city', 'total', 'status', 'created_at']);

        $totals = $customer->orders()
            ->toBase()
            ->selectRaw('COUNT(*) as orders')
            ->selectRaw('COALESCE(SUM(CASE WHEN status <> ? THEN total ELSE 0 END), 0) as spent', [OrderStatus::Cancelled->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as delivered', [OrderStatus::Delivered->value])
            ->selectRaw('COALESCE(SUM(CASE WHEN status = ? THEN 1 ELSE 0 END), 0) as cancelled', [OrderStatus::Cancelled->value])
            ->first();

        return view('admin.customers.show', [
            'customer' => $customer,
            'orders' => $orders,
            'totals' => $totals,
        ]);
    }

    public function toggle(Customer $customer): RedirectResponse
    {
        $customer->update([
            'status' => $customer->isBlocked() ? Customer::STATUS_ACTIVE : Customer::STATUS_BLOCKED,
        ]);

        return back()->with('success', $customer->isBlocked()
            ? "{$customer->name} is blocked."
            : "{$customer->name} is active again.");
    }
}
