@extends('layouts.app')
@section('title', 'Thông tin sinh viên')
@section('section', 'HỒ SƠ')
@section('heading', 'Thông tin sinh viên')
@section('content')
<section class="panel card shadow-sm">
    <div class="panel-head">
        <div><span class="eyebrow">THÔNG TIN SINH VIÊN</span><h2>{{ $student->full_name }}</h2></div>
        <span class="badge green">Đang hoạt động</span>
    </div>
    <div class="readonly-grid">
        <div><small>Mã sinh viên</small><strong>{{ $student->student_code }}</strong></div>
        <div><small>Họ và tên</small><strong>{{ $student->full_name }}</strong></div>
        <div><small>Ngày sinh</small><strong>{{ $student->dob?->format('d/m/Y') }}</strong></div>
        <div><small>Khoa</small><strong>{{ $student->department }}</strong></div>
        <div><small>Khóa học</small><strong>{{ $student->cohort }}</strong></div>
        <div><small>Số dư học phí</small><strong>{{ number_format($student->credit_balance, 0, ',', '.') }} đ</strong></div>
        <div><small>Email</small><strong>{{ $student->email }}</strong></div>
        <div><small>Số điện thoại</small><strong>{{ $student->phone ?: 'Chưa cập nhật' }}</strong></div>
        <div><small>Địa chỉ</small><strong>{{ $student->address ?: 'Chưa cập nhật' }}</strong></div>
        <div><small>Phương thức liên hệ ưu tiên</small><strong>{{ $student->preferred_contact_method === 'phone' ? 'Số điện thoại' : 'Email' }}</strong></div>
        <div><small>Người liên hệ khẩn cấp</small><strong>{{ $student->emergency_contact_name ?: 'Chưa cập nhật' }}</strong></div>
        <div><small>Số điện thoại khẩn cấp</small><strong>{{ $student->emergency_contact_phone ?: 'Chưa cập nhật' }}</strong></div>
    </div>
</section>
@endsection
