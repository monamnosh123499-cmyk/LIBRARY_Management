@extends('layout.app')

@php
    $isRtl = app()->getLocale() === 'ar';
    $ar = $book->translation('ar');
    $en = $book->translation('en');
    $current = $book->translation();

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

@section('title', $isRtl ? 'تعديل كتاب' : 'Edit Book')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <h1 class="h3 fw-bold mb-0">
            {{ $isRtl ? 'تعديل كتاب' : 'Edit Book' }}
            @if ($current?->name)
                <span class="fs-6 fw-normal" style="color: var(--rr-on-surface-variant);">— {{ $current->name }}</span>
            @endif
        </h1>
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
        <form method="POST" action="{{ route('admin.books.update', $book) }}" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="row g-3">
                {{-- البيانات الأساسية --}}
                <div class="col-md-4">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'السعر' : 'Price' }}</label>
                    <div class="input-group" dir="ltr">
                        <span class="input-group-text">$</span>
                        <input type="number"
                               name="price"
                               step="0.01"
                               min="0"
                               value="{{ old('price', $book->price ?? 0) }}"
                               class="form-control @error('price') is-invalid @enderror">
                    </div>
                    @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'الكمية' : 'Quantity' }}</label>
                    <input type="number"
                           name="quantity"
                           min="0"
                           value="{{ old('quantity', $book->quantity ?? 0) }}"
                           class="form-control @error('quantity') is-invalid @enderror">
                    @error('quantity') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'تغيير صورة الغلاف' : 'Replace Cover Image' }}</label>
                    <input type="file"
                           name="image_path"
                           accept="image/*"
                           class="form-control @error('image_path') is-invalid @enderror">
                    @error('image_path') <div class="invalid-feedback">{{ $message }}</div> @enderror

                    @if ($coverUrl)
                        <div class="mt-2 d-flex align-items-center gap-2">
                            <img src="{{ $coverUrl }}"
                                 alt="{{ $current?->name ?? 'Cover' }}"
                                 style="width: 54px; height: 76px; object-fit: cover; border-radius: 8px; border: 1px solid var(--rr-outline);">
                            <span class="small" style="color: var(--rr-on-surface-variant);">
                                {{ $isRtl ? 'الغلاف الحالي' : 'Current cover' }}
                            </span>
                        </div>
                    @endif
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'اختر من التصنيفات الموجودة' : 'Existing Categories' }}</label>
                    @php
                        $defaultIds = isset($book->categories) ? $book->categories->pluck('id')->all() : [];
                        $selectedIds = collect(old('category_ids', $defaultIds))->map(fn ($id) => (int) $id)->all();
                    @endphp
                    <select name="category_ids[]" class="form-select @error('category_ids') is-invalid @enderror" multiple size="4">
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(in_array((int) $category->id, $selectedIds, true))>
                                {{ $category->translation()?->name ?? '-' }}
                            </option>
                        @endforeach
                    </select>
                    @error('category_ids') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">{{ $isRtl ? 'أو أضف تصنيفاً جديداً' : 'Or Add a New Category' }}</label>
                    <input type="text"
                           name="new_category_name"
                           value="{{ old('new_category_name') }}"
                           class="form-control @error('new_category_name') is-invalid @enderror"
                           placeholder="{{ $isRtl ? 'مثال: روايات، برمجة، تاريخ...' : 'e.g. Novels, Programming, History...' }}">
                    @error('new_category_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                {{-- الترجمة العربية --}}
                <div class="col-12 mt-4">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <h2 class="h6 fw-bold mb-3">{{ $isRtl ? 'البيانات باللغة العربية (ar)' : 'Arabic Details (ar)' }}</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'اسم الكتاب (عربي) *' : 'Book Title (Arabic) *' }}</label>
                                <input type="text"
                                       name="translations[ar][name]"
                                       value="{{ old('translations.ar.name', $ar?->name) }}"
                                       class="form-control @error('translations.ar.name') is-invalid @enderror"
                                       required>
                                @error('translations.ar.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'المؤلف (عربي) *' : 'Author (Arabic) *' }}</label>
                                <input type="text"
                                       name="translations[ar][author]"
                                       value="{{ old('translations.ar.author', $ar?->author) }}"
                                       class="form-control @error('translations.ar.author') is-invalid @enderror"
                                       required>
                                @error('translations.ar.author') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">{{ $isRtl ? 'الوصف (عربي)' : 'Description (Arabic)' }}</label>
                                <textarea name="translations[ar][description]"
                                          rows="4"
                                          class="form-control @error('translations.ar.description') is-invalid @enderror">{{ old('translations.ar.description', $ar?->description) }}</textarea>
                                @error('translations.ar.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>

                {{-- الترجمة الإنجليزية --}}
                <div class="col-12 mt-3" dir="ltr">
                    <div class="p-3 rounded border" style="border-color: var(--rr-outline) !important;">
                        <h2 class="h6 fw-bold mb-3">English Details (en)</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Book Title (English) *</label>
                                <input type="text"
                                       name="translations[en][name]"
                                       value="{{ old('translations.en.name', $en?->name) }}"
                                       class="form-control @error('translations.en.name') is-invalid @enderror"
                                       required>
                                @error('translations.en.name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold">Author (English) *</label>
                                <input type="text"
                                       name="translations[en][author]"
                                       value="{{ old('translations.en.author', $en?->author) }}"
                                       class="form-control @error('translations.en.author') is-invalid @enderror"
                                       required>
                                @error('translations.en.author') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-semibold">Description (English)</label>
                                <textarea name="translations[en][description]"
                                          rows="4"
                                          class="form-control @error('translations.en.description') is-invalid @enderror">{{ old('translations.en.description', $en?->description) }}</textarea>
                                @error('translations.en.description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn rr-btn-primary px-4">
                    {{ $isRtl ? 'تحديث الكتاب' : 'Update Book' }}
                </button>
                <a href="{{ route('admin.books.index') }}" class="btn rr-btn-outline px-4">
                    {{ $isRtl ? 'إلغاء' : 'Cancel' }}
                </a>
            </div>
        </form>
    </div>
@endsection
