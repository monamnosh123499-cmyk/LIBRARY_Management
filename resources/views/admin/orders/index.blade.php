@extends('layout.app')

@section('title', app()->getLocale() === 'ar' ? 'إدارة الطلبات' : 'Orders')

@section('content')
@php($isRtl = app()->getLocale() === 'ar')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">{{ $isRtl ? 'إدارة الطلبات' : 'Orders Management' }}</h1>
        <p class="text-secondary mb-0">{{ $isRtl ? 'متابعة حالة الطلبات والمدفوعات' : 'Track order status and payments' }}</p>
    </div>
</div>
<form method="GET" action="{{ route('admin.orders.index') }}" class="rr-card p-3 mb-4">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">{{ $isRtl ? 'حالة الطلب' : 'Order status' }}</label>
            <select name="status" class="form-select">
                <option value="">{{ $isRtl ? 'كل الحالات' : 'All statuses' }}</option>
                @foreach (['preparing' => ($isRtl ? 'قيد التحضير' : 'Preparing'), 'shipped' => ($isRtl ? 'تم الشحن' : 'Shipped'), 'received' => ($isRtl ? 'تم الاستلام' : 'Received')] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <label class="form-label">{{ $isRtl ? 'حالة الدفع' : 'Payment status' }}</label>
            <select name="payment_status" class="form-select">
                <option value="">{{ $isRtl ? 'كل الحالات' : 'All statuses' }}</option>
                <option value="unpaid" @selected(request('payment_status') === 'unpaid')>{{ $isRtl ? 'غير مدفوع' : 'Unpaid' }}</option>
                <option value="paid" @selected(request('payment_status') === 'paid')>{{ $isRtl ? 'مدفوع' : 'Paid' }}</option>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn rr-btn-primary w-100" type="submit">{{ $isRtl ? 'تصفية' : 'Filter' }}</button>
        </div>
    </div>
</form>
@forelse ($orders as $order)
    <article class="rr-card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h5 fw-bold mb-1">{{ $order->order_number }}</h2>
                <div class="small text-secondary">{{ $order->user?->name }} · {{ $order->user?->phone }}</div>
            </div>
            <div class="small text-secondary">{{ $order->created_at?->format('Y-m-d H:i') }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <span class="badge text-bg-light">{{ $isRtl ? 'الحالة: ' : 'Status: ' }}{{ ['preparing' => ($isRtl ? 'قيد التحضير' : 'Preparing'), 'shipped' => ($isRtl ? 'تم الشحن' : 'Shipped'), 'received' => ($isRtl ? 'تم الاستلام' : 'Received')][$order->status] ?? $order->status }}</span>
            <span class="badge {{ $order->payment_status === 'paid' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $order->payment_status === 'paid' ? ($isRtl ? 'مدفوع' : 'Paid') : ($isRtl ? 'غير مدفوع' : 'Unpaid') }}</span>
            <span class="badge text-bg-light">{{ $order->payment_method }}</span>
        </div>
        <div class="mb-3">
            <div class="fw-semibold mb-1">{{ $isRtl ? 'العنوان:' : 'Address:' }}</div>
            <div class="small">{{ $order->delivery_address }}</div>
        </div>
        <div class="mb-3">
            <div class="fw-semibold mb-2">{{ $isRtl ? 'الكتب:' : 'Items:' }}</div>
            <ul class="mb-0">
                @foreach ($order->items as $item)
                    @php($bookName = $item->book?->translation(app()->getLocale())?->name ?? $item->book?->translation('ar')?->name ?? ('#'.$item->book_id))
                    <li class="small">{{ $bookName }} × {{ $item->quantity }} — {{ number_format((float) $item->unit_price, 2) }}</li>
                @endforeach
            </ul>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if ($order->status === 'preparing')
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="shipped"><button class="btn btn-sm rr-btn-primary" type="submit">{{ $isRtl ? 'تأكيد الشحن' : 'Mark shipped' }}</button></form>
            @elseif ($order->status === 'shipped' && $order->payment_status === 'paid')
                <form method="POST" action="{{ route('admin.orders.status', $order) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="received"><button class="btn btn-sm rr-btn-primary" type="submit">{{ $isRtl ? 'تأكيد الاستلام' : 'Mark received' }}</button></form>
            @endif
            @if ($order->payment_status !== 'paid')
                <form method="POST" action="{{ route('admin.orders.pay', $order) }}">@csrf @method('PATCH')<button class="btn btn-sm rr-btn-outline" type="submit">{{ $isRtl ? 'تسجيل الدفع' : 'Mark paid' }}</button></form>
            @endif
        </div>
    </article>
@empty
    <div class="rr-card p-5 text-center">{{ $isRtl ? 'لا توجد طلبات حالياً.' : 'No orders found.' }}</div>
@endforelse
@endsection
