@extends('layout.app')

@php
    $locale = app()->getLocale();
    $fallback = $locale === 'ar' ? 'en' : 'ar';
    $isRtl = $locale === 'ar';
@endphp

@section('title', $isRtl ? 'إضافة كتاب جديد' : 'Add New Book')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">{{ $isRtl ? 'إضافة كتاب جديد' : 'Add New Book' }}</h1>
        <a href="{{ route('admin.books.index') }}" class="btn rr-btn-outline">
            {{ $isRtl ? 'العودة للكتب' : 'Back to Books' }}
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger mb-4">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="rr-card p-4">
        <form method="POST" action="{{ route('admin.books.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                {{-- الترجمة العربية --}}
                <div class="col-12">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'اسم الكتاب' : 'Book Title' }}</label>
                                <input type="text"
                                       name="translations[ar][name]"
                                       value="{{ old('translations.ar.name') }}"
                                       class="form-control @error('translations.ar.name') is-invalid @enderror"
                                       required>
                                @error('translations.ar.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'المؤلف' : 'Author' }}</label>
                                <input type="text"
                                       name="translations[ar][author]"
                                       value="{{ old('translations.ar.author') }}"
                                       class="form-control @error('translations.ar.author') is-invalid @enderror"
                                       required>
                                @error('translations.ar.author') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'الوصف' : 'Description' }}</label>
                                <textarea name="translations[ar][description]"
                                          rows="4"
                                          class="form-control @error('translations.ar.description') is-invalid @enderror">{{ old('translations.ar.description') }}</textarea>
                                @error('translations.ar.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الترجمة الإنجليزية --}}
                <div class="col-12 mt-3" dir="ltr">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Book Title</label>
                                <input type="text"
                                       name="translations[en][name]"
                                       value="{{ old('translations.en.name') }}"
                                       class="form-control @error('translations.en.name') is-invalid @enderror"
                                       required>
                                @error('translations.en.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Author</label>
                                <input type="text"
                                       name="translations[en][author]"
                                       value="{{ old('translations.en.author') }}"
                                       class="form-control @error('translations.en.author') is-invalid @enderror"
                                       required>
                                @error('translations.en.author') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Description</label>
                                <textarea name="translations[en][description]"
                                          rows="4"
                                          class="form-control @error('translations.en.description') is-invalid @enderror">{{ old('translations.en.description') }}</textarea>
                                @error('translations.en.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- التصنيفات بعد الوصف --}}
                <div class="col-12 mt-3">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <div class="row g-3">
                            <div class="col-md-7">
                                @php
                                    $selectedIds = collect(old('category_ids', []))->map(fn ($id) => (int) $id)->all();
                                    $categoryCollection = $categories instanceof \Illuminate\Support\Collection
                                        ? $categories
                                        : collect($categories);
                                    $rootCategories = $categoryCollection->whereNull('parent_id');
                                    $rootIds = $rootCategories->pluck('id')->all();
                                    $childrenByParent = $categoryCollection->whereNotNull('parent_id')->groupBy('parent_id');
                                    $orphanCategories = $categoryCollection->whereNotNull('parent_id')
                                        ->filter(fn ($cat) => !in_array($cat->parent_id, $rootIds, true));
                                @endphp

                                <label class="form-label fw-semibold">
                                    {{ $isRtl ? 'التصنيفات' : 'Categories' }}
                                </label>

                                <input type="text"
                                       id="categorySearchInput"
                                       class="form-control mb-2"
                                       style="height: 44px;"
                                       placeholder="{{ $isRtl ? 'ابحث عن تصنيف...' : 'Search categories...' }}">

                                <div class="border rounded p-2 rr-category-box"
                                     style="max-height: 240px; overflow-y: auto; border-color: var(--rr-outline) !important;">
                                    @forelse ($rootCategories as $root)
                                        @php
                                            $rootName = $root->translation($locale)?->name
                                                ?? $root->translation($fallback)?->name
                                                ?? '-';
                                            $children = $childrenByParent->get($root->id, collect());
                                        @endphp

                                        <div class="category-group mb-1">
                                            <label class="form-check d-flex align-items-center gap-2 py-1 px-2 rounded category-item"
                                                   style="cursor: pointer;">
                                                <input type="checkbox"
                                                       name="category_ids[]"
                                                       value="{{ $root->id }}"
                                                       class="form-check-input m-0"
                                                       @checked(in_array((int) $root->id, $selectedIds, true))>
                                                <span class="fw-semibold category-label">{{ $rootName }}</span>
                                                <span class="badge rounded-pill rr-badge-cat ms-auto">
                                                    {{ $isRtl ? 'رئيسي' : 'Root' }}
                                                </span>
                                            </label>

                                            @if ($children->isNotEmpty())
                                                <div class="{{ $isRtl ? 'pe-4' : 'ps-4' }} mt-1 border-start"
                                                     style="border-color: var(--rr-outline) !important;">
                                                    @foreach ($children as $child)
                                                        @php
                                                            $childName = $child->translation($locale)?->name
                                                                ?? $child->translation($fallback)?->name
                                                                ?? '-';
                                                        @endphp
                                                        <label class="form-check d-flex align-items-center gap-2 py-1 px-2 rounded category-item"
                                                               style="cursor: pointer;">
                                                            <input type="checkbox"
                                                                   name="category_ids[]"
                                                                   value="{{ $child->id }}"
                                                                   class="form-check-input m-0"
                                                                   @checked(in_array((int) $child->id, $selectedIds, true))>
                                                            <span class="small category-label">{{ $childName }}</span>
                                                        </label>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @empty
                                        @if ($orphanCategories->isEmpty())
                                            <div class="small text-muted p-2">
                                                {{ $isRtl ? 'لا توجد تصنيفات متاحة.' : 'No categories available.' }}
                                            </div>
                                        @endif
                                    @endforelse

                                    @if ($orphanCategories->isNotEmpty())
                                        <div class="category-group mb-1">
                                            @foreach ($orphanCategories as $orphan)
                                                @php
                                                    $orphanName = $orphan->translation($locale)?->name
                                                        ?? $orphan->translation($fallback)?->name
                                                        ?? '-';
                                                @endphp
                                                <label class="form-check d-flex align-items-center gap-2 py-1 px-2 rounded category-item"
                                                       style="cursor: pointer;">
                                                    <input type="checkbox"
                                                           name="category_ids[]"
                                                           value="{{ $orphan->id }}"
                                                           class="form-check-input m-0"
                                                           @checked(in_array((int) $orphan->id, $selectedIds, true))>
                                                    <span class="small category-label">{{ $orphanName }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                @error('category_ids') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'أو أضف تصنيفاً جديداً' : 'Or Add a New Category' }}</label>
                                <input type="text"
                                       name="new_category_name"
                                       value="{{ old('new_category_name') }}"
                                       class="form-control @error('new_category_name') is-invalid @enderror"
                                       placeholder="{{ $isRtl ? 'مثال: روايات، برمجة، تاريخ...' : 'e.g. Novels, Programming, History...' }}">
                                <div class="form-text small">
                                    {{ $isRtl ? 'يمكنك اختيار تصنيف أو أكثر من القائمة، أو كتابة اسم تصنيف جديد.' : 'Select one or more categories, or enter a new category name.' }}
                                </div>
                                @error('new_category_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- السعر والكمية وغلاف الكتاب أسفل التصنيفات --}}
                <div class="col-12 mt-3">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'السعر' : 'Price' }}</label>
                                <div class="input-group" dir="ltr">
                                    <span class="input-group-text">$</span>
                                    <input type="number"
                                           name="price"
                                           step="0.01"
                                           min="0"
                                           value="{{ old('price', 0) }}"
                                           class="form-control @error('price') is-invalid @enderror">
                                </div>
                                @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'الكمية' : 'Quantity' }}</label>
                                <input type="number"
                                       name="quantity"
                                       min="0"
                                       value="{{ old('quantity', 0) }}"
                                       class="form-control @error('quantity') is-invalid @enderror">
                                @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'غلاف الكتاب' : 'Cover Image' }}</label>
                                <input type="file"
                                       name="image_path"
                                       accept="image/*"
                                       class="form-control @error('image_path') is-invalid @enderror">
                                @error('image_path') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary px-4">
                    {{ $isRtl ? 'حفظ الكتاب' : 'Save Book' }}
                </button>
                <a href="{{ route('admin.books.index') }}" class="btn rr-btn-outline px-4">
                    {{ $isRtl ? 'إلغاء' : 'Cancel' }}
                </a>
            </div>
        </form>
    </div>

    <style>
        .rr-category-box .category-item:hover {
            background-color: rgba(0, 0, 0, 0.04);
        }
    </style>

    <script>
        (function () {
            const searchInput = document.getElementById('categorySearchInput');
            const categoryBox = document.querySelector('.rr-category-box');

            if (searchInput && categoryBox) {
                const syncBoxStyleFromInput = () => {
                    const styles = window.getComputedStyle(searchInput);
                    categoryBox.style.backgroundColor = styles.backgroundColor;
                    categoryBox.style.color = styles.color;
                    categoryBox.style.borderColor = styles.borderColor;
                };

                syncBoxStyleFromInput();
                searchInput.addEventListener('blur', syncBoxStyleFromInput);
            }

            if (!searchInput) return;

            searchInput.addEventListener('input', function () {
                const term = this.value.trim().toLowerCase();
                document.querySelectorAll('.category-group').forEach(group => {
                    const items = group.querySelectorAll('.category-item');
                    let anyVisible = false;

                    items.forEach(item => {
                        const text = (item.querySelector('.category-label')?.textContent || '').toLowerCase();
                        const match = term === '' || text.includes(term);
                        item.style.display = match ? '' : 'none';
                        if (match) anyVisible = true;
                    });

                    group.style.display = anyVisible ? '' : 'none';
                });
            });
        })();
    </script>
@endsection
