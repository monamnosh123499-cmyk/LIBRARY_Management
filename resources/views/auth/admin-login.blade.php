<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>تسجيل دخول الإدارة - Read Realm</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-5">
    <section class="card border-0 shadow-sm rounded-4 p-4" style="width:100%;max-width:440px">
        <h1 class="h4 fw-bold mb-2">لوحة إدارة Read Realm</h1>
        <p class="text-secondary mb-4">سجّلي الدخول بحساب مالك المكتبة.</p>
        @if ($errors->any())
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.login.store') }}">
            @csrf
            <div class="mb-3">
                <label for="phone" class="form-label">رقم الهاتف</label>
                <input id="phone" name="phone" type="text" class="form-control" value="{{ old('phone') }}" required autofocus autocomplete="username">
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">كلمة المرور</label>
                <input id="password" name="password" type="password" class="form-control" required autocomplete="current-password">
            </div>
            <div class="form-check mb-3">
                <input id="remember" name="remember" type="checkbox" value="1" class="form-check-input">
                <label for="remember" class="form-check-label">تذكرني</label>
            </div>
            <button class="btn btn-primary w-100" type="submit">تسجيل الدخول</button>
        </form>
    </section>
</main>
</body>
</html>
