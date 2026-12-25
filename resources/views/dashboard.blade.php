@extends('layouts.app')
@section('title', 'Tổng quan sinh viên')
@section('section', 'SINH VIÊN')
@section('heading', 'Xin chào, '.$student->full_name)
@section('content')
<section class="hero-card">
    <div><span class="eyebrow light">HỌC KỲ ĐANG HOẠT ĐỘNG</span><h2>{{ $term?->name ?? 'Chưa có học kỳ' }}</h2><p>Đợt đăng ký: {{ $term?->open_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }} — {{ $term?->close_at?->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y') }}</p></div>
    <a class="btn btn-light light" href="{{ route('sections.index') }}">Tìm lớp học phần <span>→</span></a>
</section>
<section class="metric-grid">
    <article class="metric"><span class="metric-icon blue">TC</span><div><small>TÍN CHỈ ACTIVE</small><strong>{{ $credits }}<em>/30</em></strong><span>{{ max(0, 30 - $credits) }} tín chỉ còn lại</span></div></article>
    <article class="metric"><span class="metric-icon orange">₫</span><div><small>PHẢI THANH TOÁN</small><strong>{{ number_format($invoice?->total_amount ?? 0, 0, ',', '.') }}<em>đ</em></strong><span>{{ strtoupper($invoice?->status ?? 'CHƯA CÓ') }}</span></div></article>
    <article class="metric"><span class="metric-icon green">✓</span><div><small>LỚP ĐANG HỌC</small><strong>{{ $active->count() }}</strong><span>Đăng ký có hiệu lực</span></div></article>
</section>
<div class="content-grid two-thirds">
    <section class="panel card shadow-sm"><div class="panel-head"><div><span class="eyebrow">LỊCH HỌC HIỆN TẠI</span><h2>Các lớp đã đăng ký</h2></div><a href="{{ route('registrations.index') }}">Xem tất cả →</a></div>
        <div class="class-list">
        @forelse($active->take(5) as $registration)
            <article><span class="course-code">{{ $registration->section->course->code }}</span><div><strong>{{ $registration->section->course->name }}</strong><small>Thứ {{ $registration->section->weekday + 1 }} · {{ substr($registration->section->start_time,0,5) }}–{{ substr($registration->section->end_time,0,5) }} · {{ $registration->section->room }}</small></div><span class="badge neutral">{{ $registration->section->course->credits }} TC</span></article>
        @empty <div class="empty">Chưa có lớp học phần nào.</div> @endforelse
        </div>
    </section>
    <aside class="panel test-focus"><span class="eyebrow">THÔNG TIN HỌC VỤ</span><h2>Lưu ý trong học kỳ</h2><p>Sinh viên có thể đăng ký tối đa 30 tín chỉ. Số dư do đóng thừa được khấu trừ vào học phí phải đóng.</p><div class="rule"><span>30</span><strong>Tín chỉ tối đa</strong></div><div class="rule"><span>₫</span><strong>Số dư được khấu trừ học phí</strong></div></aside>
</div>
@endsection
