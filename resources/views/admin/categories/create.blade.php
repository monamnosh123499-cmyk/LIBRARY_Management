@extends('layout.app')

@php
    $locale = app()->getLocale();
    $fallback = $locale === 'ar' ? 'en' : 'ar';
    $isRtl = $locale === 'ar';
@endphp

@section('title', $isRtl ? 'إضافة تصنيف' : 'Add Category')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">{{ $isRtl ? 'إضافة تصنيف جديد' : 'Add New Category' }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="btn rr-btn-outline">
            {{ $isRtl ? 'العودة للتصنيفات' : 'Back to Categories' }}
        </a>
    </div>

    <div class="rr-card p-4">
        <form method="POST" action="{{ route('admin.categories.store') }}">
            @csrf

            <div class="mb-3">
                <label class="form-label fw-semibold">
                    {{ $isRtl ? 'نوع التصنيف / التصنيف الأب' : 'Category Type / Parent Category' }}
                </label>
                <select name="parent_id" class="form-select">
                    <option value="">
                        {{ $isRtl ? 'تصنيف رئيسي (بدون أب)' : 'Root Category (No Parent)' }}
                    </option>
                    @foreach ($parentCategories ?? [] as $parent)
                        @php
                            $parentName = $parent->translation($locale)?->name
                                ?? $parent->translation($fallback)?->name
                                ?? '-';
                        @endphp
                        <option value="{{ $parent->id }}" {{ (string) old('parent_id') === (string) $parent->id ? 'selected' : '' }}>
                            {{ $parentName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-4 p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                <h2 class="h6 fw-bold mb-3">{{ $isRtl ? 'البيانات باللغة العربية (ar)' : 'Arabic Details (ar)' }}</h2>
                <div class="mb-0">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'اسم التصنيف (عربي)' : 'Category Name (Arabic)' }}</label>
                    <input type="text" name="translations[ar][name]" value="{{ old('translations.ar.name') }}" class="form-control" required>
                </div>
            </div>

            <div class="mb-4 p-3 rounded border" style="border-color: var(--rr-outline) !important;" dir="ltr">
                <h2 class="h6 fw-bold mb-3">English Details (en)</h2>
                <div class="mb-0">
                    <label class="form-label fw-semibold">Category Name (English)</label>
                    <input type="text" name="translations[en][name]" value="{{ old('translations.en.name') }}" class="form-control" required>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary px-4">
                    {{ $isRtl ? 'حفظ التصنيف' : 'Save Category' }}
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn rr-btn-outline px-4">
                    {{ $isRtl ? 'إلغاء' : 'Cancel' }}
                </a>
            </div>
        </form>
    </div>
@endsection
