<?php

namespace App\Services;

use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BookInventoryService
{
    public function deductForShippedOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $items = $order->items()->orderBy('book_id')->get();

            foreach ($items as $item) {
                $book = Book::withTrashed()->whereKey($item->book_id)->lockForUpdate()->first();
                if (!$book) {
                    throw new RuntimeException("الكتاب رقم {$item->book_id} غير موجود.");
                }

                if ($book->quantity < $item->quantity) {
                    $name = $book->translation()?->name ?? "رقم {$book->id}";
                    throw new RuntimeException(
                        "الكمية غير كافية للكتاب: {$name}. المتوفر: {$book->quantity}، المطلوب: {$item->quantity}."
                    );
                }

                $book->decrement('quantity', $item->quantity);
            }
        }, 3);
    }
}
