@extends('layout.app')

@php
    $isRtl = app()->getLocale() === 'ar';
    $ar = $category->translation('ar');
    $en = $category->translation('en');
@endphp

@section('title', $isRtl ? 'تعديل تصنيف' : 'Edit Category')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">{{ $isRtl ? 'تعديل تصنيف' : 'Edit Category' }}</h1>
        <a href="{{ route('admin.categories.index') }}" class="btn rr-btn-outline">
            {{ $isRtl ? 'العودة للتصنيفات' : 'Back to Categories' }}
        </a>
    </div>

    <div class="rr-card p-4">
        <form method="POST" action="{{ route('admin.categories.update', $category) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'التصنيف الأب (اختياري)' : 'Parent Category (Optional)' }}</label>
                    <select name="parent_id" class="form-select">
                        <option value="">{{ $isRtl ? 'تصنيف رئيسي (بدون أب)' : 'Root Category (No Parent)' }}</option>
                        @foreach ($parentCategories ?? [] as $parentCategory)
                            <option value="{{ $parentCategory->id }}" @selected((string) old('parent_id', $category->parent_id) === (string) $parentCategory->id)>
                                {{ $parentCategory->translation()?->name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                    <h2 class="h6 fw-bold mb-3">{{ $isRtl ? 'البيانات باللغة العربية (ar)' : 'Arabic Details (ar)' }}</h2>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">{{ $isRtl ? 'اسم التصنيف (عربي)' : 'Category Name (Arabic)' }}</label>
                        <input type="text"
                               name="translations[ar][name]"
                               value="{{ old('translations.ar.name', $ar?->name) }}"
                               class="form-control"
                               required>
                    </div>
                </div>

                <div class="col-12 p-3 rounded border" style="border-color: var(--rr-outline) !important;" dir="ltr">
                    <h2 class="h6 fw-bold mb-3">English Details (en)</h2>
                    <div class="mb-0">
                        <label class="form-label fw-semibold">Category Name (English)</label>
                        <input type="text"
                               name="translations[en][name]"
                               value="{{ old('translations.en.name', $en?->name) }}"
                               class="form-control"
                               required>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary px-4">
                    {{ $isRtl ? 'تحديث التصنيف' : 'Update Category' }}
                </button>
                <a href="{{ route('admin.categories.index') }}" class="btn rr-btn-outline px-4">
                    {{ $isRtl ? 'إلغاء' : 'Cancel' }}
                </a>
            </div>
        </form>
    </div>
@endsection
