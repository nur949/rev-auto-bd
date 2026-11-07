<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\JoinClause;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductCustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $product = isset($filters['product_id']) ? Product::find($filters['product_id'], ['id', 'name', 'slug']) : null;
        $status = OrderStatus::tryFrom($filters['status'] ?? '');

        return view('admin.product-customers.index', [
            'products' => Product::orderBy('name')->get(['id', 'name']),
            'product' => $product,
            'status' => $status,
            'buyers' => $product ? $this->buyers($product->id, $status)->paginate(25)->withQueryString() : null,
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $product = Product::findOrFail($filters['product_id'], ['id', 'name', 'slug']);
        $buyers = $this->buyers($product->id, OrderStatus::tryFrom($filters['status'] ?? ''));
        $filename = 'buyers-'.($product->slug ?: $product->id).'-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($buyers) {
            $out = fopen('php://output', 'w');
            // Excel needs the BOM to read the file as UTF-8, otherwise Bangla names break.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['SL', 'Name', 'Phone', 'WhatsApp', 'Address', 'District', 'Total qty', 'Orders', 'Spent', 'Last order', 'Last status']);

            $serial = 0;
            foreach ($buyers->cursor() as $row) {
                fputcsv($out, array_map(self::csvCell(...), [
                    ++$serial,
                    $row->customer_name,
                    $row->phone,
                    self::whatsappUrl($row->phone),
                    $row->address,
                    $row->city,
                    (int) $row->quantity,
                    (int) $row->orders_count,
                    (int) $row->spent,
                    $row->last_order_at,
                    OrderStatus::tryFrom((string) $row->last_status)?->label() ?? $row->last_status,
                ]));
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public static function whatsappUrl(string $phone): string
    {
        return 'https://wa.me/88'.Customer::normalizePhone($phone);
    }

    /**
     * Spreadsheet apps run cells starting with these characters as formulas.
     */
    private static function csvCell(mixed $value): mixed
    {
        if (is_string($value) && $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /**
     * One row per phone number, with name and address taken from that buyer's latest order.
     */
    private function buyers(int $productId, ?OrderStatus $status): Builder
    {
        $totals = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $productId)
            ->when($status, fn (Builder $query) => $query->where('orders.status', $status->value))
            ->groupBy('orders.phone')
            ->select('orders.phone')
            ->selectRaw('MAX(orders.id) as last_order_id')
            ->selectRaw('SUM(order_items.quantity) as quantity')
            ->selectRaw('COUNT(DISTINCT orders.id) as orders_count')
            ->selectRaw('SUM(order_items.total) as spent');

        return DB::table('orders as latest')
            ->joinSub($totals, 'totals', fn (JoinClause $join) => $join->on('latest.id', '=', 'totals.last_order_id'))
            ->select([
                'totals.phone', 'totals.quantity', 'totals.orders_count', 'totals.spent',
                'latest.customer_name', 'latest.address', 'latest.city',
                'latest.status as last_status', 'latest.created_at as last_order_at',
            ])
            ->orderByDesc('totals.last_order_id');
    }
}
