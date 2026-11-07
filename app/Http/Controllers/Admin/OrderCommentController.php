<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderComment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderCommentController extends Controller
{
    public function index(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->isVisibleTo($request->user()), 403, 'This order is not assigned to you.');

        return response()->json([
            'comments' => $order->comments()->get()->map($this->present(...)),
        ]);
    }

    public function store(Request $request, Order $order): JsonResponse
    {
        abort_unless($order->isVisibleTo($request->user()), 403, 'This order is not assigned to you.');

        $validated = $request->validate(['body' => ['required', 'string', 'max:1000']]);

        $comment = $order->comments()->create([
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'body' => trim($validated['body']),
        ]);

        return response()->json([
            'comment' => $this->present($comment),
            'count' => $order->comments()->count(),
        ]);
    }

    /**
     * @return array{author: string, body: string, time: string, ago: string}
     */
    private function present(OrderComment $comment): array
    {
        return [
            'author' => $comment->author_name,
            'body' => $comment->body,
            'time' => $comment->created_at->format('d M Y, h:i A'),
            'ago' => $comment->created_at->diffForHumans(),
        ];
    }
}
