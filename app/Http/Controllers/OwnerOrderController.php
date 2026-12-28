<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Book;

use Illuminate\Support\Facades\DB;
use App\Http\Requests\ExtendReturnRequest;
use App\Models\OrderItem;


class OwnerOrderController extends Controller
{

    public function ship(Order $order, \App\Services\BookInventoryService $inventory)
    {
        try {
            DB::transaction(function () use ($order, $inventory): void {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->status !== 'preparing') {
                    throw new \RuntimeException('الطلب ليس في حالة قيد التحضير.');
                }

                if ($lockedOrder->payment_method === 'electronic' && $lockedOrder->payment_status !== 'paid') {
                    throw new \RuntimeException('يجب تأكيد الدفع الإلكتروني قبل الشحن.');
                }

                $inventory->deductForShippedOrder($lockedOrder);
                $lockedOrder->update(['status' => 'shipped']);
            }, 3);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'تم شحن الطلب',
            'order' => $order->fresh(['items.book']),
        ]);
    }

    public function markPaid(Order $order)
    {
        try {
            DB::transaction(function () use ($order) {

                $order = Order::whereKey($order->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->payment_status === 'paid') {
                    throw new \RuntimeException(
                        'الطلب مدفوع أصلاً'
                    );
                }

                // الدفع الإلكتروني: يجب أن يكون قبل الشحن
                if ($order->payment_method === 'electronic') {

                    if ($order->status !== 'preparing') {
                        throw new \RuntimeException(
                            'حالة الطلب لا تسمح بتسجيل الدفع الإلكتروني'
                        );
                    }

                    // هنا يجب أن يكون الدفع قد تم التحقق منه فعلياً
                }

                // الدفع عند الاستلام: نسجل الدفع بعد الشحن
                elseif ($order->payment_method === 'cash_on_delivery') {

                    if ($order->status !== 'shipped') {
                        throw new \RuntimeException(
                            'لا يمكن تسجيل دفع الكاش قبل شحن الطلب'
                        );
                    }
                } else {
                    throw new \RuntimeException(
                        'طريقة الدفع غير معروفة'
                    );
                }

                $order->update([
                    'payment_status' => 'paid',
                    'paid_at' => now()
                ]);
            });
        } catch (\RuntimeException $e) {

            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }

        return response()->json([
            'message' => 'تم تسجيل الدفع',
            'order' => $order->fresh()
        ]);
    }


    // public function markPaid(Order $order)
    // {
    //     if ($order->payment_status === 'paid') {
    //         return response()->json(['message' => 'الطلب مدفوع أصلاً'], 422);
    //     }

    //     $order->update(['payment_status' => 'paid', 'paid_at' => now()]);

    //     return response()->json(['message' => 'تم تسجيل الدفع', 'order' => $order]);
    // }




    public function index(Request $request)
    {
        $orders = Order::with(['user:id,name,phone', 'items.book'])
            ->when($request->status, fn($q, $status) => $q->where('status', $status))
            ->when($request->payment_status, fn($q, $paid) => $q->where('payment_status', $paid))
            ->latest()
            ->get();

        return response()->json(['orders' => $orders]);
    }







    // public function returnItem(OrderItem $item)
    // {
    //     if ($item->order->status !== 'received') {
    //         return response()->json(['message' => 'الطلب لسا ما انستلم'], 422);
    //     }

    //     if ($item->returned_at !== null) {
    //         return response()->json(['message' => 'الكتاب مرجّع أصلاً'], 422);
    //     }

    //     DB::transaction(function () use ($item) {
    //         $item->update(['returned_at' => now()]);

    //         Book::withTrashed()
    //             ->findOrFail($item->book_id)
    //             ->increment('quantity', $item->quantity);
    //     });

    //     return response()->json([
    //         'message' => 'تم تسجيل الإرجاع',
    //         'item'    => $item->fresh(),
    //     ]);
    // }


    public function returnItem(OrderItem $item)
    {
        try {
            $returnedItem = DB::transaction(function () use ($item) {

                $order = Order::whereKey($item->order_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $item = OrderItem::whereKey($item->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($order->status !== 'received') {
                    throw new \RuntimeException('الطلب لسا ما انستلم');
                }

                if ($item->returned_at !== null) {
                    throw new \RuntimeException('الكتاب مرجّع أصلاً');
                }

                $book = Book::withTrashed()
                    ->lockForUpdate()
                    ->findOrFail($item->book_id);

                $item->update([
                    'returned_at' => now()
                ]);

                $book->increment('quantity', $item->quantity);

                return $item->fresh();
            }, 3);
        } catch (\RuntimeException $e) {

            return response()->json([
                'message' => $e->getMessage()
            ], 422);
        }

        return response()->json([
            'message' => 'تم تسجيل الإرجاع',
            'item'    => $returnedItem,
        ]);
    }

}
