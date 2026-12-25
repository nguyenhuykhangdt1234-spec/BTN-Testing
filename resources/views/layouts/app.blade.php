<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name')) · UniPortal</title>
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ asset('css/fixes.css') }}">
    <link rel="stylesheet" href="{{ asset('css/bootstrap-overrides.css') }}">
</head>
<body class="{{ auth()->check() ? 'app-shell' : 'guest-shell' }}">
@auth
    @php
        $profileUrl = auth()->user()->role === 'student'
            && app(\App\Support\DefectSwitch::class)->active('profile_idor_by_student_code')
                ? route('profile.edit', ['student_code' => auth()->user()->student->student_code])
                : route('profile.edit');
    @endphp
    <aside class="sidebar">
        <a class="brand" href="{{ route('dashboard') }}">
            <span class="brand-mark">UP</span>
            <span><strong>UniPortal</strong><small>CỔNG THÔNG TIN SINH VIÊN</small></span>
        </a>
        <div class="account-card">
            <span class="avatar">{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <span><strong>{{ auth()->user()->name }}</strong><small>{{ strtoupper(auth()->user()->role) }} · {{ auth()->user()->username }}</small></span>
        </div>
        <nav class="nav" aria-label="Điều hướng chính">
            <a class="{{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span>⌂</span> Tổng quan</a>
            @if(auth()->user()->role === 'student')
                <a class="{{ request()->routeIs('sections.*') ? 'active' : '' }}" href="{{ route('sections.index') }}"><span>⌕</span> Tìm lớp học phần</a>
                <a class="{{ request()->routeIs('registrations.*') ? 'active' : '' }}" href="{{ route('registrations.index') }}"><span>✓</span> Môn học đăng ký</a>
                <a class="{{ request()->routeIs('certificates.*') ? 'active' : '' }}" href="{{ route('certificates.index') }}"><span>▤</span> Đăng ký giấy xác nhận</a>
                <a class="{{ request()->routeIs('billing.*') ? 'active' : '' }}" href="{{ route('billing.index') }}"><span>₫</span> Học phí & giao dịch</a>
                <a class="{{ request()->routeIs('profile.*') ? 'active' : '' }}" href="{{ $profileUrl }}"><span>○</span> Hồ sơ cá nhân</a>
            @endif
        </nav>
        <form method="post" action="{{ route('logout') }}">@csrf<button class="logout" type="submit">Đăng xuất <span>→</span></button></form>
    </aside>
    <main class="main">
        <header class="topbar">
            <div><span class="eyebrow">UNIPORTAL / @yield('section', 'TỔNG QUAN')</span><h1>@yield('heading', 'Cổng thông tin sinh viên')</h1></div>
        </header>
        @if(session('success'))<div class="alert alert-success success" role="status"><strong>Thành công</strong><span>{{ session('success') }}</span></div>@endif
        @if($errors->any())<div class="alert alert-danger danger" role="alert"><strong>Cần kiểm tra lại</strong><span>{{ $errors->first() }}</span></div>@endif
        @yield('content')
        <footer class="footer"><span>UniPortal · Cổng thông tin sinh viên</span><span>Asia/Ho_Chi_Minh</span></footer>
    </main>
@else
    @yield('content')
@endauth
</body>
</html>
