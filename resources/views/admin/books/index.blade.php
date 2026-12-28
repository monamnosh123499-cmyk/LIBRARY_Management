@extends('layout.app')

@php
    $locale = app()->getLocale();
    $fallback = $locale === 'ar' ? 'en' : 'ar';
    $isRtl = $locale === 'ar';
@endphp

@section('title', $isRtl ? 'إدارة الكتب' : 'Books Management')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $isRtl ? 'الكتب' : 'Books' }}</h1>
            <div class="small" style="color: var(--rr-on-surface-variant);">
                {{ $isRtl ? 'إدارة الكتب، التصنيفات، وتوفر النسخ' : 'Manage books, categories, and availability' }}
            </div>
        </div>

        <a href="{{ route('admin.books.create') }}" class="btn rr-btn-primary px-4">
            + {{ $isRtl ? 'إضافة كتاب' : 'Add Book' }}
        </a>
    </div>

    <form method="GET" action="{{ route('admin.books.index') }}" class="rr-card p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text"
                       name="search"
                       value="{{ request('search') }}"
                       class="form-control"
                       placeholder="{{ $isRtl ? 'ابحث باسم الكتاب أو المؤلف...' : 'Search by book title or author...' }}">
            </div>

            <div class="col-md-3">
                <select name="parent_category_id" id="parentCategorySelect" class="form-select">
                    <option value="">{{ $isRtl ? 'كل التصنيفات الرئيسية' : 'All Main Categories' }}</option>
                    @foreach ($mainCategories ?? [] as $mainCat)
                        @php
                            $mainCatName = $mainCat->translation($locale)?->name
                                ?? $mainCat->translation($fallback)?->name
                                ?? '-';
                        @endphp
                        <option value="{{ $mainCat->id }}" @selected((string) request('parent_category_id') === (string) $mainCat->id)>
                            {{ $mainCatName }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-3">
                <select name="category_id" id="subCategorySelect" class="form-select" disabled>
                    <option value="">{{ $isRtl ? 'اختر التصنيف الفرعي' : 'Select Subcategory' }}</option>
                </select>
            </div>

            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary w-100">
                    {{ $isRtl ? 'بحث' : 'Filter' }}
                </button>
                @if (request()->filled('search') || request()->filled('parent_category_id') || request()->filled('category_id'))
                    <a href="{{ route('admin.books.index') }}" class="btn rr-btn-outline">
                        {{ $isRtl ? 'إعادة' : 'Reset' }}
                    </a>
                @endif
            </div>
        </div>
    </form>

    @forelse ($books as $book)
        @php
            $translation = $book->translation($locale) ?? $book->translation($fallback);

            $title = $translation?->name ?? ($isRtl ? 'بدون عنوان' : 'Untitled');
            $author = $translation?->author ?? null;
            $description = $translation?->description ?? null;

            $stock = $book->quantity ?? $book->stock ?? $book->available_copies ?? null;
            $rawCover = $book->image_path ?? $book->cover_image ?? null;
            $coverUrl = null;

            if (!empty($rawCover)) {
                if (\Illuminate\Support\Str::startsWith($rawCover, ['http://', 'https://'])) {
                    $coverUrl = $rawCover;
                } else {
                    $cleanPath = preg_replace('#^(public/|storage/)#', '', ltrim($rawCover, '/'));
                    $coverUrl = asset('storage/' . $cleanPath);
                }
            }
        @endphp

        <div class="rr-strip p-3 mb-3">
            <div class="row g-3 align-items-start">
                <div class="col-12 col-sm-auto">
                    @if ($coverUrl)
                        <img src="{{ $coverUrl }}"
                             alt="{{ $title }}"
                             style="width: 124px; height: 174px; object-fit: cover; border-radius: 12px; border: 1px solid var(--rr-outline); display: block;">
                    @else
                        <div class="d-flex align-items-center justify-content-center small fw-semibold text-center p-2"
                             style="width: 124px; height: 174px; border-radius: 12px; background-color: var(--rr-surface-container); color: var(--rr-on-surface-variant); border: 1px solid var(--rr-outline);">
                            {{ $isRtl ? 'لا يوجد غلاف' : 'No Cover' }}
                        </div>
                    @endif
                </div>

                <div class="col">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                        <h2 class="h5 fw-bold mb-0">{{ $title }}</h2>

                        @if (!is_null($book->price ?? null))
                            @php $formattedPrice = number_format((float) $book->price, 2); @endphp
                            <span class="badge rounded-pill rr-badge-cat">
                                {{ $isRtl ? 'السعر: $' . $formattedPrice : 'Price: $' . $formattedPrice }}
                            </span>
                        @endif

                        @if (!is_null($stock))
                            <span class="badge rounded-pill {{ (int) $stock > 0 ? 'rr-badge-ok' : 'rr-badge-low' }}">
                                {{ $isRtl ? 'المتوفر: ' . $stock : 'Stock: ' . $stock }}
                            </span>
                        @endif
                    </div>

                    @if (!empty($author))
                        <div class="small mb-2" style="color: var(--rr-on-surface-variant);">
                            {{ $isRtl ? 'المؤلف:' : 'Author:' }} <strong>{{ $author }}</strong>
                        </div>
                    @endif

                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @forelse ($book->categories ?? [] as $category)
                            @php
                                $catName = $category->translation($locale)?->name
                                    ?? $category->translation($fallback)?->name
                                    ?? '-';
                            @endphp
                            <span class="badge rounded-pill rr-badge-cat">{{ $catName }}</span>
                        @empty
                            <span class="small" style="color: var(--rr-on-surface-variant);">
                                {{ $isRtl ? 'بدون تصنيف' : 'Uncategorized' }}
                            </span>
                        @endforelse
                    </div>

                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.books.edit', $book) }}" class="btn btn-sm rr-btn-outline px-3">
                            {{ $isRtl ? 'تعديل' : 'Edit' }}
                        </a>

                        <form method="POST"
                              action="{{ route('admin.books.destroy', $book) }}"
                              onsubmit="return confirm('{{ $isRtl ? 'هل أنت متأكد من حذف هذا الكتاب؟' : 'Are you sure you want to delete this book?' }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm rr-btn-secondary px-3">
                                {{ $isRtl ? 'حذف' : 'Delete' }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            @if (!empty($description))
                <div class="mt-3 pt-3 border-top" style="border-color: var(--rr-outline) !important;">
                    <div class="small fw-semibold mb-1" style="color: var(--rr-tertiary);">
                        {{ $isRtl ? 'الوصف' : 'Description' }}
                    </div>
                    <p class="mb-0 small" style="color: var(--rr-on-surface); line-height: 1.7;">
                        {{ $description }}
                    </p>
                </div>
            @endif
        </div>
    @empty
        <div class="rr-card p-5 text-center">
            <p class="mb-3 fw-semibold">
                {{ $isRtl ? 'لا توجد كتب مطابقة حالياً.' : 'No books found.' }}
            </p>
            <a href="{{ route('admin.books.create') }}" class="btn rr-btn-primary">
                + {{ $isRtl ? 'إضافة أول كتاب' : 'Add First Book' }}
            </a>
        </div>
    @endforelse

    @if (method_exists($books, 'links'))
        <div class="mt-4">
            {{ $books->links() }}
        </div>
    @endif

    <script>
        (function () {
            const mainCategories = @json($mainCategoriesPayload ?? []);
            const parentSelect = document.getElementById('parentCategorySelect');
            const subSelect = document.getElementById('subCategorySelect');
            const selectedSubId = @json((string) request('category_id', ''));
            const isRtl = @json($isRtl);

            function populateSubcategories(parentId, preselectedId = '') {
                subSelect.innerHTML = '';

                const defaultOption = document.createElement('option');
                defaultOption.value = '';
                defaultOption.textContent = isRtl ? 'كل التصنيفات الفرعية' : 'All Subcategories';
                subSelect.appendChild(defaultOption);

                if (!parentId) {
                    subSelect.disabled = true;
                    return;
                }

                const parent = mainCategories.find(c => String(c.id) === String(parentId));
                const children = parent && Array.isArray(parent.children) ? parent.children : [];

                if (children.length === 0) {
                    subSelect.disabled = true;
                    return;
                }

                children.forEach(child => {
                    const option = document.createElement('option');
                    option.value = child.id;
                    option.textContent = child.name;
                    if (String(child.id) === String(preselectedId)) {
                        option.selected = true;
                    }
                    subSelect.appendChild(option);
                });

                subSelect.disabled = false;
            }

            parentSelect.addEventListener('change', function () {
                populateSubcategories(this.value, '');
            });

            populateSubcategories(parentSelect.value, selectedSubId);
        })();
    </script>
@endsection
