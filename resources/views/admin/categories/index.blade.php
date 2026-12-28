@extends('layout.app')

@php
    $locale = app()->getLocale();
    $fallback = $locale === 'ar' ? 'en' : 'ar';
    $isRtl = $locale === 'ar';
@endphp

@section('title', __('admin.categories_heading'))

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ __('admin.categories_heading') }}</h1>
            <div class="small" style="color: var(--rr-on-surface-variant);">
                {{ $isRtl ? 'إدارة التصنيفات الرئيسية والفرعية وربطها بالكتب' : 'Manage parent/child categories and linked books' }}
            </div>
        </div>

        <a href="{{ route('admin.categories.create') }}" class="btn rr-btn-primary px-4">
            + {{ $isRtl ? 'إضافة تصنيف' : 'Add Category' }}
        </a>
    </div>

    @if (session('Success'))
        <div class="alert alert-success mb-3">
            {{ session('Success') }}
        </div>
    @endif

    @if (session('Failed'))
        <div class="alert alert-danger mb-3">
            {{ session('Failed') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @forelse ($categories as $category)
        @php
            $booksCount = $category->books_count ?? (isset($category->books) ? $category->books->count() : 0);
            $childrenCount = $category->children_count ?? (isset($category->children) ? $category->children->count() : 0);

            $currentName = $category->translation($locale)?->name
                ?? $category->translation($fallback)?->name
                ?? '-';

            $parentName = $category->parent
                ? ($category->parent->translation($locale)?->name
                    ?? $category->parent->translation($fallback)?->name)
                : null;
        @endphp

        <div class="rr-strip p-3 mb-3">
            <div class="d-flex flex-column gap-2">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <h2 class="h5 fw-bold mb-0">{{ $currentName }}</h2>

                    <span class="badge rounded-pill rr-badge-cat">
                        {{ $isRtl ? 'الكتب: ' . $booksCount : 'Books: ' . $booksCount }}
                    </span>

                    @if ($childrenCount > 0)
                        <span class="badge rounded-pill rr-badge-ok">
                            {{ $isRtl ? 'تصنيفات فرعية: ' . $childrenCount : 'Subcategories: ' . $childrenCount }}
                        </span>
                    @endif
                </div>

                <div class="small" style="color: var(--rr-on-surface-variant);">
                    @if ($parentName)
                        {{ $isRtl ? 'التصنيف الأب:' : 'Parent:' }} <strong>{{ $parentName }}</strong>
                    @else
                        {{ $isRtl ? 'تصنيف رئيسي' : 'Root category' }}
                    @endif
                </div>

                <div class="pt-2 mt-1 border-top d-flex flex-wrap gap-2" style="border-color: var(--rr-outline) !important;">
                    <a href="{{ route('admin.categories.edit', $category) }}" class="btn btn-sm rr-btn-outline px-3">
                        {{ $isRtl ? 'تعديل' : 'Edit' }}
                    </a>

                    <form method="POST"
                          action="{{ route('admin.categories.destroy', $category) }}"
                          onsubmit="return confirm('{{ $isRtl ? 'هل أنت متأكد من حذف هذا التصنيف؟' : 'Are you sure you want to delete this category?' }}');">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm rr-btn-secondary px-3">
                            {{ $isRtl ? 'حذف' : 'Delete' }}
                        </button>
                    </form>
                </div>
            </div>
        </div>
    @empty
        <div class="rr-card p-5 text-center">
            <p class="mb-3 fw-semibold">
                {{ $isRtl ? 'لا توجد تصنيفات حالياً.' : 'No categories found.' }}
            </p>
            <a href="{{ route('admin.categories.create') }}" class="btn rr-btn-primary">
                + {{ $isRtl ? 'إضافة أول تصنيف' : 'Add First Category' }}
            </a>
        </div>
    @endforelse

    @if (method_exists($categories, 'links'))
        <div class="mt-4">
            {{ $categories->links() }}
        </div>
    @endif
@endsection
