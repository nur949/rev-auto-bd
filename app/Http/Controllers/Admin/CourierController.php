<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ChangeOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Services\BdCourierFraudCheck;
use App\Services\Couriers\CarrybeeCourier;
use App\Services\Couriers\Courier;
use App\Services\Couriers\CourierException;
use App\Services\Couriers\PathaoCourier;
use App\Services\Couriers\SteadfastCourier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CourierController extends Controller
{
    public const COURIERS = [
        'steadfast' => SteadfastCourier::class,
        'pathao' => PathaoCourier::class,
        'carrybee' => CarrybeeCourier::class,
    ];

    // Each booking is a live API call, so a batch is kept small enough to finish inside one request.
    private const MAX_BATCH = 50;

    private const ERRORS_SHOWN = 3;

    /**
     * Couriers whose API keys are filled in, keyed by slug.
     *
     * @return array<string, Courier>
     */
    public static function available(): array
    {
        return collect(self::COURIERS)
            ->map(fn (string $class): Courier => app($class))
            ->filter(fn (Courier $courier): bool => $courier->isConfigured())
            ->all();
    }

    public static function trackingUrl(Order $order): ?string
    {
        $class = self::COURIERS[$order->courier_name] ?? null;

        return $class ? app($class)->trackingUrl($order) : null;
    }

    public function send(Request $request, ChangeOrderStatus $changeStatus): RedirectResponse
    {
        abort_unless($request->user()->hasPerm('orders-status-change'), 403, 'Your role cannot send orders to a courier.');

        $validated = $request->validate([
            'courier' => ['required', 'string', Rule::in(array_keys(self::COURIERS))],
            'ids' => ['required', 'array', 'max:'.self::MAX_BATCH],
            'ids.*' => ['integer'],
        ], [
            'ids.max' => 'Send at most '.self::MAX_BATCH.' orders at a time.',
        ]);

        $courier = app(self::COURIERS[$validated['courier']]);

        if (! $courier->isConfigured()) {
            return back()->with('error', "Add the {$courier->label()} API keys in Settings first.");
        }

        $orders = Order::visibleTo($request->user())
            ->whereIn('id', array_unique($validated['ids']))
            ->with('items:id,order_id,product_name,quantity')
            ->get();

        $sent = 0;
        $skipped = 0;
        $errors = [];

        foreach ($orders as $order) {
            $result = $this->bookOne($courier, $order, $changeStatus);

            match (true) {
                $result === true => $sent++,
                $result === false => $skipped++,
                default => $errors[] = "{$order->order_number}: {$result}",
            };
        }

        return back()->with($sent > 0 ? 'success' : 'error', $this->summary($courier, $sent, $skipped, $errors));
    }

    public function fraudCheck(Request $request, BdCourierFraudCheck $fraudCheck): JsonResponse
    {
        $validated = $request->validate(['phone' => ['required', 'string', 'max:20']]);
        $phone = Customer::normalizePhone($validated['phone']);

        if (! preg_match('/^01\d{9}$/', $phone)) {
            return response()->json(['ok' => false, 'message' => 'That is not a valid Bangladeshi mobile number.']);
        }

        try {
            $result = $fraudCheck->check($phone);
        } catch (CourierException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()]);
        }

        return response()->json(['ok' => true, 'phone' => $phone] + $result);
    }

    /**
     * True when booked, false when skipped, or the reason it failed.
     */
    private function bookOne(Courier $courier, Order $order, ChangeOrderStatus $changeStatus): bool|string
    {
        // The lock stops two staff members booking the same order twice from separate tabs.
        $lock = Cache::lock('courier-booking.'.$order->id, 60);

        if (! $lock->get()) {
            return false;
        }

        try {
            $order->refresh();

            if ($order->consignment_id || in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Returned, OrderStatus::Delivered], true)) {
                return false;
            }

            try {
                $booking = $courier->book($order);
            } catch (CourierException $e) {
                return $e->getMessage();
            }

            $order->update([
                'courier_name' => array_search($courier::class, self::COURIERS, true),
                'consignment_id' => Str::limit($booking['consignment_id'], 60, ''),
                'tracking_code' => Str::limit($booking['tracking_code'], 60, ''),
                'courier_status' => Str::limit($booking['status'], 40, ''),
            ]);
            $changeStatus->handle($order, OrderStatus::Shipped);

            return true;
        } finally {
            $lock->release();
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function summary(Courier $courier, int $sent, int $skipped, array $errors): string
    {
        $parts = [$sent.' '.Str::plural('order', $sent)." sent to {$courier->label()}."];

        if ($skipped > 0) {
            $parts[] = $skipped.' skipped (already booked, closed or in progress).';
        }

        if ($errors !== []) {
            $parts[] = count($errors).' failed. '.implode(' ', array_slice($errors, 0, self::ERRORS_SHOWN));
        }

        return implode(' ', $parts);
    }
}
