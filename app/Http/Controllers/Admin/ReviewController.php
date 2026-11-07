<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $status = in_array($request->query('status'), ['pending', 'approved'], true) ? $request->query('status') : null;
        $search = trim((string) $request->query('q'));
        $like = '%'.addcslashes($search, '%_\\').'%';

        $reviews = Review::query()
            ->with(['user:id,name,email', 'product:id,name,slug,image'])
            ->when($status, fn (Builder $query) => $query->where('is_approved', $status === 'approved'))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $q) => $q
                ->where('body', 'like', $like)
                ->orWhereHas('product', fn (Builder $product) => $product->where('name', 'like', $like))
                ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $like)->orWhere('email', 'like', $like))))
            ->orderBy('is_approved')
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        $counts = Review::query()->selectRaw('is_approved, COUNT(*) as c')->groupBy('is_approved')->pluck('c', 'is_approved');

        return view('admin.reviews.index', [
            'reviews' => $reviews,
            'status' => $status,
            'search' => $search,
            'counts' => [
                'pending' => (int) ($counts[0] ?? 0),
                'approved' => (int) ($counts[1] ?? 0),
            ],
        ]);
    }

    public function toggle(Review $review): RedirectResponse
    {
        DB::transaction(function () use ($review) {
            $review->update(['is_approved' => ! $review->is_approved]);
            $review->product->refreshRating();
        });

        return back()->with('success', $review->is_approved ? 'Review approved. It now shows on the product page.' : 'Review hidden from the product page.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        DB::transaction(function () use ($review) {
            $review->delete();
            $review->product->refreshRating();
        });

        return back()->with('success', 'Review deleted.');
    }
}
