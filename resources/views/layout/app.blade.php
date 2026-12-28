@php
    $locale = app()->getLocale();
    if (! in_array($locale, ['ar', 'en'], true)) {
        $locale = 'ar';
    }
    $isRtl = $locale === 'ar';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', $isRtl ? 'لوحة التحكم' : 'Dashboard') - Read Realm</title>

    @if ($isRtl)
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css">
    @else
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    @endif

    <style>
        :root {
            --rr-primary: #0F233C;
            --rr-primary-hover: #0A182B;
            --rr-on-primary: #FFFFFF;
            --rr-secondary: #7F2833;
            --rr-secondary-hover: #641E27;
            --rr-on-secondary: #FFFFFF;
            --rr-tertiary: #7B5815;
            --rr-background: #FCF9F2;
            --rr-surface: #FCF9F2;
            --rr-surface-container-low: #F6F1E6;
            --rr-surface-container: #EFE9DA;
            --rr-on-surface: #181612;
            --rr-on-surface-variant: #44474D;
            --rr-outline: #D4CCB8;
            --rr-success: #2E6B3E;
            --rr-error: #BA1A1A;
        }

        body {
            background-color: var(--rr-background);
            color: var(--rr-on-surface);
        }

        .rr-navbar {
            background-color: var(--rr-primary) !important;
            border-bottom: 1px solid rgba(255, 255, 255, 0.14) !important;
        }

        .rr-navbar .navbar-brand,
        .rr-navbar .nav-link {
            color: var(--rr-on-primary) !important;
        }

        .rr-navbar .rr-btn-outline {
            border: 1px solid rgba(255, 255, 255, 0.35);
            color: var(--rr-on-primary);
            background-color: transparent;
        }

        .rr-navbar .rr-btn-outline:hover,
        .rr-navbar .rr-btn-outline:focus {
            background-color: rgba(255, 255, 255, 0.14);
            border-color: var(--rr-on-primary);
            color: var(--rr-on-primary);
        }

        .rr-navbar .rr-btn-primary {
            background-color: var(--rr-surface-container);
            border-color: var(--rr-surface-container);
            color: var(--rr-primary);
            font-weight: 600;
        }

        .rr-navbar .rr-btn-primary:hover,
        .rr-navbar .rr-btn-primary:focus {
            background-color: var(--rr-on-primary);
            border-color: var(--rr-on-primary);
            color: var(--rr-primary);
        }

        .rr-card,
        .rr-strip {
            background-color: var(--rr-surface);
            border: 1px solid var(--rr-outline);
            border-radius: 16px;
        }

        .rr-btn-primary {
            background-color: var(--rr-primary);
            border-color: var(--rr-primary);
            color: var(--rr-on-primary);
        }

        .rr-btn-primary:hover,
        .rr-btn-primary:focus {
            background-color: var(--rr-primary-hover);
            border-color: var(--rr-primary-hover);
            color: var(--rr-on-primary);
        }

        .rr-btn-secondary {
            background-color: var(--rr-secondary);
            border-color: var(--rr-secondary);
            color: var(--rr-on-secondary);
        }

        .rr-btn-secondary:hover,
        .rr-btn-secondary:focus {
            background-color: var(--rr-secondary-hover);
            border-color: var(--rr-secondary-hover);
            color: var(--rr-on-secondary);
        }

        .rr-btn-outline {
            border: 1px solid var(--rr-outline);
            color: var(--rr-on-surface);
            background-color: transparent;
        }

        .rr-btn-outline:hover,
        .rr-btn-outline:focus {
            background-color: var(--rr-surface-container);
            border-color: var(--rr-primary);
            color: var(--rr-on-surface);
        }

        .rr-badge-cat {
            background-color: var(--rr-surface-container);
            color: var(--rr-on-surface);
            border: 1px solid var(--rr-outline);
        }

        .rr-badge-ok {
            background-color: rgba(46, 107, 62, 0.14);
            color: var(--rr-success);
            border: 1px solid rgba(46, 107, 62, 0.30);
        }

        .rr-badge-low {
            background-color: rgba(186, 26, 26, 0.12);
            color: var(--rr-error);
            border: 1px solid rgba(186, 26, 26, 0.28);
        }

        .form-control,
        .form-select {
            background-color: var(--rr-surface-container-low);
            color: var(--rr-on-surface);
            border-color: var(--rr-outline);
        }

        .form-control:focus,
        .form-select:focus {
            background-color: var(--rr-surface);
            color: var(--rr-on-surface);
            border-color: var(--rr-primary);
            box-shadow: 0 0 0 .2rem rgba(15, 35, 60, 0.16);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg rr-navbar mb-4">
        <div class="container">
            <a class="navbar-brand fw-bold" href="{{ route('admin.books.index') }}">
                Read Realm
            </a>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <a href="{{ route('admin.books.index') }}" class="btn btn-sm rr-btn-outline">
                    {{ $isRtl ? 'الكتب' : 'Books' }}
                </a>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-sm rr-btn-outline">
                    {{ $isRtl ? 'التصنيفات' : 'Categories' }}
                </a>
                <a href="{{ route('admin.orders.index') }}" class="btn btn-sm rr-btn-outline">
                    {{ $isRtl ? 'الطلبات' : 'Orders' }}
                </a>

                <div class="btn-group" role="group" aria-label="Language switcher">
                    <a href="{{ route('locale.switch', 'ar') }}"
                       class="btn btn-sm {{ $isRtl ? 'rr-btn-primary' : 'rr-btn-outline' }}">
                        AR
                    </a>
                    <a href="{{ route('locale.switch', 'en') }}"
                       class="btn btn-sm {{ ! $isRtl ? 'rr-btn-primary' : 'rr-btn-outline' }}">
                        EN
                    </a>
                </div>
                <form method="POST" action="{{ route('admin.logout') }}">@csrf<button class="btn btn-sm rr-btn-outline" type="submit">{{ $isRtl ? 'تسجيل الخروج' : 'Logout' }}</button></form>
            </div>
        </div>
    </nav>

    <main class="container pb-5">
        @if (session('Success') || session('success'))
            <div class="alert" style="background-color: rgba(46, 107, 62, 0.12); color: var(--rr-success); border: 1px solid rgba(46, 107, 62, 0.30);">
                {{ session('Success') ?? session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="alert" style="background-color: rgba(186, 26, 26, 0.10); color: var(--rr-error); border: 1px solid rgba(186, 26, 26, 0.28);">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
