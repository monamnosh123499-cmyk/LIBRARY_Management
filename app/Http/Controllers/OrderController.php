<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Requests\StoreOrderInfo;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;
use App\Http\Requests\ExtendReturnRequest;
use App\Models\OrderItem;
use App\Models\User;
use App\Notifications\NewOrderNotification;

class OrderController extends Controller
{

    public function index(Request $request)
    {
        $orders = $request->user()
            ->orders()
            ->with('items.book')
            ->latest()
            ->get();

        return response()->json(['orders' => $orders]);
    }






   public function store(StoreOrderInfo $request)
{
        $validated= $request->validated();
    $order = DB::transaction(function () use ($validated, $request) {
        $order = Order::create([
            'order_number'      => 'ORD-' . strtoupper(Str::random(8)),
            'user_id'           => $request->user()->id,
            'delivery_address'  => $validated['delivery_address'],
            'payment_method'    => $validated['payment_method'],
            'payment_reference' => $validated['payment_reference'] ?? null,
        ]);

        foreach ($validated['items'] as $item) {
            $book = Book::findOrFail($item['book_id']);


            $order->items()->create([
                'book_id'     => $book->id,
                'quantity'    => $item['quantity'],
                'return_date' => $item['return_date'],
                'unit_price'  => $book->price,
            ]);
        }

        return $order;
    });

        User::where('role', 'library_owner')
            ->each(fn($owner) => $owner->notify(new NewOrderNotification($order)));

    return response()->json([
        'message' => 'تم إنشاء الطلب',
        'order'   => $order->load('items'),
    ], 201);
}



    public function receive(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'غير مصرّح لك'], 403);
        }

        if ($order->status !== 'shipped') {
            return response()->json(['message' => 'لا يمكن تاكيد الاستلام قبل الإرسال'], 422);
        }

        if ($order->payment_status !== 'paid') {
            return response()->json(['message' => 'لازم الدفع ينسجّل قبل تأكيد الاستلام'], 422);
        }
        $order->update(['status' => 'received']);
        return response()->json([
            'message' => 'تم تأكيد الاستلام',
            'order'   => $order,
        ]);
    }



    public function extend(ExtendReturnRequest $request, OrderItem $item)
    {
        $order = $item->order;

        if ($order->user_id !== $request->user()->id) {
            return response()->json(['message' => 'غير مصرّح لك'], 403);
        }

        if ($order->status !== 'received') {
            return response()->json(['message' => 'ما بتقدري تمدّدي قبل الاستلام'], 422);
        }

        if ($item->returned_at !== null) {
            return response()->json(['message' => 'الكتاب مرجّع أصلاً'], 422);
        }

        $newDate = Carbon::parse($request->validated()['return_date']);

        if ($newDate->lte($item->return_date)) {
            return response()->json(['message' => 'التاريخ الجديد لازم يكون بعد التاريخ الحالي'], 422);
        }

        if ($newDate->gt($item->return_date->copy()->addDays(15))) {
            return response()->json(['message' => 'الحد الأقصى للتمديد 15 يوم'], 422);
        }

        $item->update(['return_date' => $newDate]);

        return response()->json([
            'message' => 'تم تمديد موعد الإرجاع',
            'item'    => $item->fresh(),
        ]);
    }
}
