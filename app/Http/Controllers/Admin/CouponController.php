<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:40']]);
        $search = trim($filters['q'] ?? '');

        $coupons = Coupon::query()
            ->when($search !== '', fn ($query) => $query->where('code', 'like', '%'.addcslashes($search, '%_\\').'%'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $uses = $coupons->isEmpty() ? collect() : Order::whereIn('coupon_code', $coupons->pluck('code'))
            ->selectRaw('coupon_code, COUNT(*) as c')
            ->groupBy('coupon_code')
            ->pluck('c', 'coupon_code');

        return view('admin.coupons.index', ['coupons' => $coupons, 'uses' => $uses, 'search' => $search]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', ['coupon' => new Coupon(['type' => Coupon::TYPE_FIXED, 'is_active' => true])]);
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($this->attributes($request));

        return redirect()->route('admin.coupons.index')->with('success', "Coupon {$coupon->code} created.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->attributes($request));

        return redirect()->route('admin.coupons.index')->with('success', "Coupon {$coupon->code} updated.");
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', "Coupon {$coupon->code} deleted.");
    }

    /**
     * @return array<string, mixed>
     */
    private function attributes(SaveCouponRequest $request): array
    {
        $data = $request->validated();

        return [
            'code' => $data['code'],
            'type' => $data['type'],
            'value' => $data['value'],
            'min_order' => $data['min_order'] ?? 0,
            'expires_at' => $data['expires_at'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ];
    }
}
