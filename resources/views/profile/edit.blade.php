@extends('layouts.app')
@section('title', 'Hồ sơ cá nhân')
@section('section', 'HỒ SƠ')
@section('heading', 'Hồ sơ cá nhân')
@section('content')
@php($acceptsNineDigits = app(\App\Support\DefectSwitch::class)->active('profile_phone_nine_digits'))
<div class="content-grid two-thirds">
    <section class="panel card shadow-sm">
        <div class="panel-head">
            <div><span class="eyebrow">THÔNG TIN SINH VIÊN</span><h2>Dữ liệu hồ sơ</h2></div>
            <span class="badge green">Đang hoạt động</span>
        </div>
        <div class="readonly-grid">
            <div><small>Mã sinh viên</small><strong>{{ $student->student_code }}</strong></div>
            <div><small>Họ và tên</small><strong>{{ $student->full_name }}</strong></div>
            <div><small>Ngày sinh</small><strong>{{ $student->dob?->format('d/m/Y') }}</strong></div>
            <div><small>Khoa</small><strong>{{ $student->department }}</strong></div>
            <div><small>Khóa học</small><strong>{{ $student->cohort }}</strong></div>
            <div><small>Số dư học phí</small><strong>{{ number_format($student->credit_balance, 0, ',', '.') }} đ</strong></div>
        </div>
        <hr>
        <form method="post" action="{{ route('profile.update') }}" class="form-grid">
            @csrf @method('PATCH')
            <div class="span-2"><span class="eyebrow">THÔNG TIN LIÊN HỆ</span></div>
            <div class="span-2 contact-preference">
                <label for="preferred-contact-method">Phương thức liên hệ ưu tiên</label>
                <select class="form-select" id="preferred-contact-method" name="preferred_contact_method">
                    <option value="email" @selected(old('preferred_contact_method', $student->preferred_contact_method) === 'email')>Email</option>
                    <option value="phone" @selected(old('preferred_contact_method', $student->preferred_contact_method) === 'phone')>Số điện thoại</option>
                </select>
                <p class="form-text mb-0">Nhập hoặc cập nhật thông tin liên hệ ngay bên dưới. Trường được chọn là cách liên hệ ưu tiên.</p>
                <div class="contact-fields">
                    <div class="contact-field" data-contact-method="email">
                        <label for="contact-email">Email liên hệ <span class="contact-note" data-contact-note></span></label>
                        <input class="form-control" id="contact-email" type="email" name="email" value="{{ old('email', $student->email) }}" maxlength="254" required>
                        <small>Email này cũng được dùng cho tài khoản đăng nhập và phải duy nhất.</small>
                    </div>
                    <div class="contact-field" data-contact-method="phone">
                        <label for="contact-phone">Số điện thoại liên hệ <span class="contact-note" data-contact-note></span></label>
                        <input class="form-control" id="contact-phone" name="phone" value="{{ old('phone', $student->phone) }}" maxlength="10" pattern="{{ $acceptsNineDigits ? '0[0-9]{8,9}' : '0[0-9]{9}' }}">
                        <small>10 chữ số, bắt đầu bằng 0. Cần nhập khi ưu tiên liên hệ qua điện thoại.</small>
                    </div>
                </div>
            </div>
            <label class="span-2">Địa chỉ
                <textarea class="form-control" name="address" maxlength="255" rows="3">{{ old('address', $student->address) }}</textarea>
            </label>
            <div class="span-2"><span class="eyebrow">LIÊN HỆ KHẨN CẤP</span><small>Nhập cả họ tên và số điện thoại, hoặc để trống cả hai.</small></div>
            <label>Họ tên người liên hệ khẩn cấp
                <input class="form-control" name="emergency_contact_name" value="{{ old('emergency_contact_name', $student->emergency_contact_name) }}" maxlength="100">
            </label>
            <label>Số điện thoại người liên hệ khẩn cấp
                <input class="form-control" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $student->emergency_contact_phone) }}" maxlength="10" pattern="0[0-9]{9}">
            </label>
            <div class="span-2 form-actions"><button class="btn btn-primary primary" type="submit">Lưu thay đổi</button></div>
        </form>
    </section>
    <aside class="stack">
        <section class="panel card shadow-sm">
            <span class="eyebrow">ĐỔI MẬT KHẨU</span><h2>Bảo vệ tài khoản</h2>
            <form method="post" action="{{ route('profile.password') }}" class="form-stack">
                @csrf @method('PUT')
                <label>Mật khẩu hiện tại<input class="form-control" type="password" name="current_password" required></label>
                <label>Mật khẩu mới<input class="form-control" type="password" name="password" required><small>8–64 ký tự, có chữ và số</small></label>
                <label>Xác nhận mật khẩu<input class="form-control" type="password" name="password_confirmation" required></label>
                <button class="btn btn-outline-primary secondary wide" type="submit">Cập nhật mật khẩu</button>
            </form>
        </section>
    </aside>
</div>
<script src="{{ asset('js/profile-contact.js') }}" defer></script>
@endsection
