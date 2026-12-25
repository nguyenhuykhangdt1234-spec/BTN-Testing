<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainRuleException;
use App\Models\CertificateRequest;
use App\Services\CertificateRequestService;
use App\Support\CertificateRequestCode as Code;
use App\Support\DefectSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CertificateRequestController extends Controller
{
    public function __construct(
        private readonly CertificateRequestService $service,
        private readonly DefectSwitch $defects,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;
        $requests = $student->certificateRequests()
            ->orderByDesc('created_at')->orderByDesc('id')->get();

        return view('certificates.index', compact('student', 'requests'));
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $input = $request->only([
            'certificate_type', 'purpose', 'other_purpose', 'quantity',
            'contact_email', 'delivery_method', 'confirm_information',
        ]);

        if (($input['purpose'] ?? null) !== 'other') {
            $input['other_purpose'] = null;
        } elseif (is_string($input['other_purpose'] ?? null)) {
            $input['other_purpose'] = preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $input['other_purpose']);
        }

        $validator = Validator::make($input, [
            'certificate_type' => ['bail', 'required', Rule::in(array_keys(CertificateRequest::TYPES))],
            'purpose' => ['bail', 'required', Rule::in(array_keys(CertificateRequest::PURPOSES))],
            'other_purpose' => ['bail', 'required_if:purpose,other', 'nullable', 'string', 'min:'.($this->defects->active('certificate_other_purpose_nine_characters') ? 9 : 10), 'max:500'],
            'quantity' => ['bail', 'required', 'integer', 'between:1,'.($this->defects->active('certificate_quantity_six') ? 6 : 5)],
            'contact_email' => ['bail', 'required', 'email', 'max:254'],
            'delivery_method' => ['bail', 'required', Rule::in(array_keys(CertificateRequest::DELIVERY_METHODS))],
            'confirm_information' => ['accepted'],
        ], [
            'certificate_type.required' => 'Vui lòng chọn loại giấy xác nhận.',
            'certificate_type.in' => 'Loại giấy xác nhận không hợp lệ.',
            'purpose.required' => 'Vui lòng chọn mục đích sử dụng.',
            'purpose.in' => 'Mục đích sử dụng không hợp lệ.',
            'other_purpose.required_if' => 'Vui lòng nhập nội dung mục đích khác.',
            'other_purpose.min' => 'Nội dung mục đích khác phải có từ 10 đến 500 ký tự sau khi bỏ khoảng trắng hai đầu.',
            'other_purpose.max' => 'Nội dung mục đích khác phải có từ 10 đến 500 ký tự sau khi bỏ khoảng trắng hai đầu.',
            'other_purpose.string' => 'Nội dung mục đích khác không hợp lệ.',
            'quantity.required' => 'Vui lòng nhập số lượng bản.',
            'quantity.integer' => 'Số lượng bản phải là số nguyên từ 1 đến 5.',
            'quantity.between' => 'Số lượng bản phải là số nguyên từ 1 đến 5.',
            'contact_email.required' => 'Vui lòng nhập email liên hệ.',
            'contact_email.email' => 'Email liên hệ không đúng định dạng.',
            'contact_email.max' => 'Email liên hệ không hợp lệ.',
            'delivery_method.required' => 'Vui lòng chọn hình thức nhận.',
            'delivery_method.in' => 'Hình thức nhận không hợp lệ.',
            'confirm_information.accepted' => 'Vui lòng xác nhận thông tin trước khi gửi đăng ký.',
        ]);

        if ($validator->fails()) {
            return back()->withErrors($validator, 'certificate')
                ->withInput($input)
                ->with('certificate_validation_errors', $validator->errors()->messages())
                ->with('certificate_error_codes', $this->validationCodes($validator->failed()));
        }

        $data = $validator->validated();
        $data['other_purpose'] = $data['other_purpose'] ?? null;

        try {
            $this->service->create($request->user()->student, $data);
        } catch (DomainRuleException $exception) {
            return back()->withInput($input)->with('certificate_error', [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('certificates.index')->with('certificate_success', [
            'code' => Code::CREATED,
            'message' => 'Đăng ký cấp giấy xác nhận thành công.',
        ]);
    }

    public function destroy(Request $request, CertificateRequest $certificateRequest): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;
        abort_unless($certificateRequest->student_id === $student->id, 404);

        try {
            $this->service->cancel($student, $certificateRequest);
        } catch (DomainRuleException $exception) {
            return back()->with('certificate_error', [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
            ]);
        }

        return redirect()->route('certificates.index')->with('certificate_success', [
            'code' => Code::CANCELLED,
            'message' => 'Đã hủy yêu cầu cấp giấy xác nhận.',
        ]);
    }

    /** @param array<string, array<string, array<int, string>>> $failed */
    private function validationCodes(array $failed): array
    {
        $codes = [];
        foreach ($failed as $field => $rules) {
            $rule = array_key_first($rules);
            $required = in_array($rule, ['Required', 'RequiredIf', 'Accepted'], true);
            $codes[$field] = match ($field) {
                'certificate_type' => $required ? Code::TYPE_REQUIRED : Code::TYPE_INVALID,
                'purpose' => $required ? Code::PURPOSE_REQUIRED : Code::PURPOSE_INVALID,
                'other_purpose' => $required ? Code::OTHER_PURPOSE_REQUIRED : Code::OTHER_PURPOSE_LENGTH,
                'quantity' => $required ? Code::QUANTITY_REQUIRED : Code::QUANTITY_INVALID,
                'contact_email' => $required ? Code::EMAIL_REQUIRED : Code::EMAIL_INVALID,
                'delivery_method' => $required ? Code::DELIVERY_REQUIRED : Code::DELIVERY_INVALID,
                'confirm_information' => Code::CONFIRM_REQUIRED,
                default => '',
            };
        }

        return $codes;
    }
}
