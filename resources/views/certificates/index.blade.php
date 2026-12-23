@extends('layouts.app')
@section('title', 'Đăng ký giấy xác nhận')
@section('section', 'GIẤY XÁC NHẬN')
@section('heading', 'Đăng ký cấp giấy xác nhận sinh viên')
@section('content')
@php($certificateCodes = session('certificate_error_codes', []))
@php($fieldErrors = session('certificate_validation_errors', []))
<section class="panel card shadow-sm mb-4">
    <div class="panel-head">
        <div><span class="eyebrow">YÊU CẦU MỚI</span><h2>Thông tin đăng ký</h2></div>
    </div>

    @if(session('certificate_success'))
        <div id="success-message" data-testid="success-message" data-code="{{ session('certificate_success.code') }}" class="alert alert-success success" role="status">
            {{ session('certificate_success.message') }}
        </div>
    @endif
    @if(session('certificate_error'))
        <div id="error-message" data-testid="error-message" data-code="{{ session('certificate_error.code') }}" class="alert alert-danger danger" role="alert">
            {{ session('certificate_error.message') }}
        </div>
    @endif

    <form id="certificate-request-form" data-testid="certificate-request-form" method="post" action="{{ route('certificates.store') }}" novalidate>
        @csrf
        <div class="certificate-form-grid">
            <div>
                <label for="student-code" class="form-label">Mã sinh viên</label>
                <input id="student-code" data-testid="student-code" class="form-control" type="text" value="{{ $student->student_code }}" readonly>
            </div>
            <div>
                <label for="student-name" class="form-label">Họ và tên</label>
                <input id="student-name" data-testid="student-name" class="form-control" type="text" value="{{ $student->full_name }}" readonly>
            </div>
            <div>
                <label for="certificate-type" class="form-label">Loại giấy xác nhận <span class="text-danger">*</span></label>
                <select id="certificate-type" data-testid="certificate-type" name="certificate_type" class="form-select" @if(isset($fieldErrors['certificate_type'])) aria-invalid="true" @endif>
                    <option value="">Vui lòng chọn</option>
                    @foreach(\App\Models\CertificateRequest::TYPES as $value => $label)
                        <option value="{{ $value }}" @selected(old('certificate_type') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if(isset($fieldErrors['certificate_type']))<div id="certificate-type-error" data-testid="certificate-type-error" data-code="{{ $certificateCodes['certificate_type'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['certificate_type'][0] }}</div>@endif
            </div>
            <div>
                <label for="purpose" class="form-label">Mục đích sử dụng <span class="text-danger">*</span></label>
                <select id="purpose" data-testid="purpose" name="purpose" class="form-select" @if(isset($fieldErrors['purpose'])) aria-invalid="true" @endif>
                    <option value="">Vui lòng chọn</option>
                    @foreach(\App\Models\CertificateRequest::PURPOSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('purpose') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @if(isset($fieldErrors['purpose']))<div id="purpose-error" data-testid="purpose-error" data-code="{{ $certificateCodes['purpose'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['purpose'][0] }}</div>@endif
            </div>
            <div id="other-purpose-field" class="certificate-span-2" @if(old('purpose') !== 'other') hidden @endif>
                <label for="other-purpose" class="form-label">Nội dung mục đích khác <span class="text-danger">*</span></label>
                <textarea id="other-purpose" data-testid="other-purpose" name="other_purpose" class="form-control" rows="3" @if(old('purpose') !== 'other') disabled @endif @if(isset($fieldErrors['other_purpose'])) aria-invalid="true" @endif>{{ old('other_purpose') }}</textarea>
                <small class="form-text">Từ 10 đến 500 ký tự sau khi bỏ khoảng trắng hai đầu.</small>
                @if(isset($fieldErrors['other_purpose']))<div id="other-purpose-error" data-testid="other-purpose-error" data-code="{{ $certificateCodes['other_purpose'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['other_purpose'][0] }}</div>@endif
            </div>
            <div>
                <label for="quantity" class="form-label">Số lượng bản <span class="text-danger">*</span></label>
                <input id="quantity" data-testid="quantity" name="quantity" class="form-control" type="number" min="1" max="5" step="1" value="{{ old('quantity') }}" @if(isset($fieldErrors['quantity'])) aria-invalid="true" @endif>
                @if(isset($fieldErrors['quantity']))<div id="quantity-error" data-testid="quantity-error" data-code="{{ $certificateCodes['quantity'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['quantity'][0] }}</div>@endif
            </div>
            <div>
                <label for="contact-email" class="form-label">Email liên hệ <span class="text-danger">*</span></label>
                <input id="contact-email" data-testid="contact-email" name="contact_email" class="form-control" type="email" value="{{ old('contact_email', $student->email) }}" @if(isset($fieldErrors['contact_email'])) aria-invalid="true" @endif>
                @if(isset($fieldErrors['contact_email']))<div id="contact-email-error" data-testid="contact-email-error" data-code="{{ $certificateCodes['contact_email'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['contact_email'][0] }}</div>@endif
            </div>
            <fieldset class="certificate-span-2 certificate-fieldset" @if(isset($fieldErrors['delivery_method'])) aria-invalid="true" @endif>
                <legend class="form-label">Hình thức nhận <span class="text-danger">*</span></legend>
                <label class="form-check"><input id="delivery-office" data-testid="delivery-office" class="form-check-input" type="radio" name="delivery_method" value="office" @checked(old('delivery_method') === 'office')><span class="form-check-label">Nhận trực tiếp tại phòng công tác sinh viên</span></label>
                <label class="form-check"><input id="delivery-email" data-testid="delivery-email" class="form-check-input" type="radio" name="delivery_method" value="email" @checked(old('delivery_method') === 'email')><span class="form-check-label">Nhận bản điện tử qua email</span></label>
                @if(isset($fieldErrors['delivery_method']))<div id="delivery-method-error" data-testid="delivery-method-error" data-code="{{ $certificateCodes['delivery_method'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['delivery_method'][0] }}</div>@endif
            </fieldset>
            <div class="certificate-span-2">
                <label class="form-check"><input id="confirm-information" data-testid="confirm-information" class="form-check-input" type="checkbox" name="confirm_information" value="1" @checked(old('confirm_information') === '1') @if(isset($fieldErrors['confirm_information'])) aria-invalid="true" @endif><span class="form-check-label">Tôi xác nhận thông tin đăng ký là chính xác. <span class="text-danger">*</span></span></label>
                @if(isset($fieldErrors['confirm_information']))<div id="confirm-information-error" data-testid="confirm-information-error" data-code="{{ $certificateCodes['confirm_information'] ?? '' }}" class="invalid-feedback d-block" role="alert">{{ $fieldErrors['confirm_information'][0] }}</div>@endif
            </div>
            <div class="certificate-span-2 d-flex gap-2 flex-wrap">
                <button data-testid="submit-request" class="btn btn-primary primary" type="submit">Gửi đăng ký</button>
                <a data-testid="reset-form" class="btn btn-outline-secondary ghost" href="{{ route('certificates.index') }}">Nhập lại</a>
            </div>
        </div>
    </form>
</section>

<section class="panel card shadow-sm table-panel">
    <div class="panel-head"><div><span class="eyebrow">LỊCH SỬ YÊU CẦU</span><h2>Giấy xác nhận đã đăng ký</h2></div></div>
    <div class="table-wrap">
        <table data-testid="request-history-table" class="table table-hover align-middle mb-0">
            <thead><tr><th>Mã yêu cầu</th><th>Loại giấy</th><th>Mục đích</th><th>Số bản</th><th>Email liên hệ</th><th>Hình thức nhận</th><th>Ngày đăng ký</th><th>Trạng thái</th><th></th></tr></thead>
            <tbody>
            @forelse($requests as $item)
                <tr data-testid="request-row" data-request-id="{{ $item->id }}" data-request-code="{{ $item->request_code }}" data-status="{{ $item->status }}">
                    <td data-testid="request-code">{{ $item->request_code }}</td>
                    <td data-testid="request-certificate-type">{{ \App\Models\CertificateRequest::TYPES[$item->certificate_type] ?? $item->certificate_type }}</td>
                    <td data-testid="request-purpose">{{ $item->purpose_display }}</td>
                    <td data-testid="request-quantity">{{ $item->quantity }}</td>
                    <td data-testid="request-contact-email">{{ $item->contact_email }}</td>
                    <td data-testid="request-delivery-method">{{ \App\Models\CertificateRequest::DELIVERY_METHODS[$item->delivery_method] ?? $item->delivery_method }}</td>
                    <td data-testid="request-created-at">{{ $item->created_at->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</td>
                    <td data-testid="request-status" data-status="{{ $item->status }}"><span class="badge {{ $item->status === 'pending' ? 'amber' : ($item->status === 'completed' ? 'green' : 'neutral') }}">{{ \App\Models\CertificateRequest::STATUSES[$item->status] ?? $item->status }}</span></td>
                    <td>
                        @if($item->status === 'pending')
                            <button data-testid="cancel-request-button" data-cancel-url="{{ route('certificates.destroy', $item) }}" class="btn btn-link text-danger" type="button">Hủy yêu cầu</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="9"><div data-testid="history-empty-message" class="empty">Bạn chưa có yêu cầu cấp giấy xác nhận.</div></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>

<dialog id="cancel-confirmation-modal" data-testid="cancel-confirmation-modal" class="certificate-dialog">
    <h2>Xác nhận hủy yêu cầu</h2>
    <p>Yêu cầu sẽ được chuyển sang trạng thái Đã hủy và vẫn hiển thị trong lịch sử.</p>
    <form id="cancel-certificate-form" method="post">
        @csrf @method('DELETE')
        <div class="d-flex gap-2 justify-content-end">
            <button data-testid="dismiss-cancel-button" class="btn btn-outline-secondary" type="button">Không</button>
            <button data-testid="confirm-cancel-button" class="btn btn-danger" type="submit">Đồng ý hủy</button>
        </div>
    </form>
</dialog>
<script src="{{ asset('js/certificate-requests.js') }}" defer></script>
@endsection
