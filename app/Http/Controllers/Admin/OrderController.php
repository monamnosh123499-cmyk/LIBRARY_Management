<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\BookInventoryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status'         => ['nullable', 'in:preparing,shipped,received'],
            'payment_status' => ['nullable', 'in:unpaid,paid'],
        ]);

        $orders = Order::with(['user:id,name,phone', 'items.book'])
            ->when($validated['status'] ?? null, fn($q, $status) => $q->where('status', $status))
            ->when($validated['payment_status'] ?? null, fn($q, $paid) => $q->where('payment_status', $paid))
            ->latest()
            ->get();

        return view('admin.orders.index', compact('orders'));
    }



    public function updateStatus(Request $request, Order $order, BookInventoryService $inventory): RedirectResponse
    {
        $validated = $request->validate(['status' => ['required', 'in:shipped,received']]);
        $newStatus = $validated['status'];

        try {
            DB::transaction(function () use ($order, $newStatus, $inventory): void {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
                $nextAllowed = ['preparing' => 'shipped', 'shipped' => 'received'];

                if (($nextAllowed[$lockedOrder->status] ?? null) !== $newStatus) {
                    throw new RuntimeException(__('admin.order_invalid_transition'));
                }

                if ($newStatus === 'shipped') {
                    if ($lockedOrder->payment_method === 'electronic' && $lockedOrder->payment_status !== 'paid') {
                        throw new RuntimeException(__('admin.order_pay_before_ship'));
                    }
                    $inventory->deductForShippedOrder($lockedOrder);
                }

                if ($newStatus === 'received' && $lockedOrder->payment_status !== 'paid') {
                    throw new RuntimeException(__('admin.order_pay_before_receive'));
                }

                $lockedOrder->update(['status' => $newStatus]);
            }, 3);
        } catch (RuntimeException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('Success', __('admin.order_status_updated'));
    }

    public function markPaid(Order $order): RedirectResponse
    {
        try {
            DB::transaction(function () use ($order): void {
                $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

                if ($lockedOrder->payment_status === 'paid') {
                    throw new RuntimeException(__('admin.order_already_paid'));
                }

                if ($lockedOrder->payment_method === 'electronic' && $lockedOrder->status !== 'preparing') {
                    throw new RuntimeException('لا يمكن تسجيل الدفع الإلكتروني بعد شحن الطلب.');
                }

                if ($lockedOrder->payment_method === 'cash_on_delivery' && $lockedOrder->status !== 'shipped') {
                    throw new RuntimeException('لا يمكن تسجيل الدفع عند الاستلام قبل شحن الطلب.');
                }

                if (!in_array($lockedOrder->payment_method, ['electronic', 'cash_on_delivery'], true)) {
                    throw new RuntimeException('طريقة الدفع غير معروفة.');
                }

                $lockedOrder->update(['payment_status' => 'paid', 'paid_at' => now()]);
            }, 3);
        } catch (RuntimeException $e) {
            return back()->withErrors(['payment' => $e->getMessage()]);
        }

        return back()->with('Success', __('admin.order_paid_done'));
    }
}
