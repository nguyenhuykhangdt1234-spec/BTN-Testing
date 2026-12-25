@extends('layouts.app')
@section('title', 'Đăng nhập')
@section('content')
<main class="login-page">
    <section class="login-story">
        <div class="login-brand"><span class="brand-mark">UP</span><span><strong>UniPortal</strong><small>CỔNG THÔNG TIN SINH VIÊN</small></span></div>
        <div class="story-copy">
            <span class="eyebrow light">HỌC VỤ TRỰC TUYẾN</span>
            <h1>Một nơi cho toàn bộ hành trình học tập.</h1>
            <p>Tra cứu học kỳ, đăng ký học phần, theo dõi học phí và quản lý thông tin cá nhân trên cùng một hệ thống.</p>
        </div>
        <p class="story-foot">HỌC KỲ 1 · NĂM HỌC 2026–2027</p>
    </section>
    <section class="login-panel">
        <form class="login-card card shadow-sm" data-testid="login-form" method="post" action="{{ route('login.store') }}" novalidate>
            @csrf
            <span class="eyebrow">ĐĂNG NHẬP HỆ THỐNG</span>
            <h2>Chào mừng trở lại</h2>
            <p class="muted">Đăng nhập bằng tài khoản sinh viên hoặc giảng viên được cấp.</p>
            @if(session('success'))<div class="alert alert-success success compact" data-testid="login-notice" role="status">{{ session('success') }}</div>@endif
            @if($errors->any())<div class="alert alert-danger danger compact" data-testid="login-error" role="alert">@foreach($errors->all() as $message)<div>{{ $message }}</div>@endforeach</div>@endif
            <label>Tên đăng nhập hoặc email<input class="form-control" data-testid="login-username" name="login" value="{{ old('login') }}" autocomplete="username" required autofocus @if($errors->has('login')) aria-invalid="true" @endif></label>
            <label>Mật khẩu<input class="form-control" data-testid="login-password" type="password" name="password" autocomplete="current-password" required @if($errors->has('password')) aria-invalid="true" @endif></label>
            <label class="check"><input class="form-check-input" type="checkbox" name="remember" value="1"><span>Ghi nhớ phiên đăng nhập</span></label>
            <button class="btn btn-primary btn-lg primary wide" data-testid="login-submit" type="submit">Đăng nhập <span>→</span></button>
        </form>
    </section>
</main>
@endsection
