@extends('layout.app')

@php
    $isRtl = app()->getLocale() === 'ar';

    $statusLabels = [
        'preparing' => $isRtl ? 'قيد التحضير' : 'Preparing',
        'shipped'   => $isRtl ? 'تم الإرسال' : 'Shipped',
        'received'  => $isRtl ? 'مستلمة' : 'Received',
    ];
    $paymentLabels = [
        'unpaid' => $isRtl ? 'غير مدفوع' : 'Unpaid',
        'paid'   => $isRtl ? 'مدفوع' : 'Paid',
    ];
    $methodLabels = [
        'cash_on_delivery' => $isRtl ? 'كاش عند التسليم' : 'Cash on delivery',
        'electronic'       => $isRtl ? 'إلكتروني' : 'Electronic',
    ];
@endphp

@section('title', $isRtl ? 'الطلبات' : 'Orders')

@section('content')
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">{{ $isRtl ? 'الطلبات' : 'Orders' }}</h1>
        <div class="small" style="color: var(--rr-on-surface-variant);">
            {{ $isRtl ? 'عرض طلبات الاستعارة وحالاتها' : 'View borrowing orders and their statuses' }}
        </div>
    </div>

    <form method="GET" action="{{ route('admin.orders.index') }}" class="rr-card p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <select name="status" class="form-select">
                    <option value="">{{ $isRtl ? 'كل حالات الطلب' : 'All order statuses' }}</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4">
                <select name="payment_status" class="form-select">
                    <option value="">{{ $isRtl ? 'كل حالات الدفع' : 'All payment statuses' }}</option>
                    @foreach ($paymentLabels as $value => $label)
                        <option value="{{ $value }}" @selected(request('payment_status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary w-100">{{ $isRtl ? 'بحث' : 'Filter' }}</button>
                <a href="{{ route('admin.orders.index') }}" class="btn rr-btn-outline">{{ $isRtl ? 'إعادة' : 'Reset' }}</a>
            </div>
        </div>
    </form>

    @forelse ($orders as $order)
        <div class="rr-strip p-3 mb-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <div>
                    <span class="fw-bold">{{ $order->order_number }}</span>
                    <span class="small" style="color: var(--rr-on-surface-variant);">
                        · {{ $order->created_at->format('Y-m-d H:i') }}
                    </span>
                </div>

                <div class="d-flex flex-wrap gap-2">
                    <span class="badge rounded-pill rr-badge-cat">{{ $statusLabels[$order->status] }}</span>
                    <span class="badge rounded-pill {{ $order->payment_status === 'paid' ? 'rr-badge-ok' : 'rr-badge-low' }}">
                        {{ $paymentLabels[$order->payment_status] }}
                    </span>
                </div>
            </div>

            <div class="small mb-2" style="color: var(--rr-on-surface-variant);">
                {{ $isRtl ? 'العميل:' : 'Customer:' }}
                <strong>{{ $order->user->name }}</strong> ({{ $order->user->phone }})
                <br>
                {{ $isRtl ? 'العنوان:' : 'Address:' }} {{ $order->delivery_address }}
                <br>
                {{ $isRtl ? 'طريقة الدفع:' : 'Payment method:' }}
                {{ $methodLabels[$order->payment_method] ?? $order->payment_method }}
                @if ($order->payment_reference)
                    · {{ $isRtl ? 'الرقم المرجعي:' : 'Reference:' }} {{ $order->payment_reference }}
                @endif
            </div>

            <div class="pt-2 border-top" style="border-color: var(--rr-outline) !important;">
                @foreach ($order->items as $item)
                    <div class="small d-flex flex-wrap justify-content-between">
                        <span>{{ $item->book?->translation(app()->getLocale())?->name ?? $item->book?->translation('ar')?->name ?? ('#'.$item->book_id) }} × {{ $item->quantity }}</span>
                        <span style="color: var(--rr-on-surface-variant);">
                            {{ $isRtl ? 'الإرجاع:' : 'Return by:' }}
                            {{ \Illuminate\Support\Carbon::parse($item->return_date)->toDateString() }}
                        </span>
                    </div>

                @endforeach
            </div>
                        @php
                $next = ['preparing' => 'shipped', 'shipped' => 'received'][$order->status] ?? null;
            @endphp

            @if ($next || $order->payment_status === 'unpaid')
                <div class="d-flex flex-wrap gap-2 mt-3 pt-3 border-top" style="border-color: var(--rr-outline) !important;">
                    @if ($next)
                        <form method="POST"
                              action="{{ route('admin.orders.status', $order) }}"
                              @if ($next === 'shipped')
                                  onsubmit="return confirm('{{ $isRtl ? 'سيتم خصم الكميات من المخزون. متابعة؟' : 'Stock will be deducted. Continue?' }}');"
                              @endif>
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $next }}">
                            <button type="submit" class="btn btn-sm rr-btn-primary px-3">
                                {{ $isRtl ? 'نقل إلى:' : 'Move to:' }} {{ $statusLabels[$next] }}
                            </button>
                        </form>
                    @endif

                    @if ($order->payment_status === 'unpaid')
                        <form method="POST" action="{{ route('admin.orders.pay', $order) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="btn btn-sm rr-btn-secondary px-3">
                                {{ $isRtl ? 'تأكيد الدفع' : 'Confirm payment' }}
                            </button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @empty
        <div class="rr-card p-5 text-center">
            {{ $isRtl ? 'لا توجد طلبات.' : 'No orders found.' }}
        </div>
    @endforelse
@endsection
