<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\CertificateRequest;
use App\Models\Student;
use App\Support\CertificateRequestCode;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CertificateRequestService
{
    /** @param array{certificate_type:string,purpose:string,other_purpose:?string,quantity:int|string,contact_email:string,delivery_method:string} $data */
    public function create(Student $student, array $data): CertificateRequest
    {
        return DB::transaction(function () use ($student, $data) {
            // Lock one stable row per student so concurrent submissions cannot both pass the duplicate check.
            Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();

            $duplicate = CertificateRequest::query()
                ->where('student_id', $student->id)
                ->where('certificate_type', $data['certificate_type'])
                ->where('status', 'pending')
                ->exists();

            if ($duplicate) {
                throw new DomainRuleException(
                    CertificateRequestCode::DUPLICATE,
                    'Bạn đã có yêu cầu cùng loại giấy xác nhận đang chờ xử lý.',
                    409,
                );
            }

            return CertificateRequest::create([
                'request_code' => 'CERT-'.strtoupper((string) Str::ulid()),
                'student_id' => $student->id,
                'certificate_type' => $data['certificate_type'],
                'purpose' => $data['purpose'],
                'other_purpose' => $data['purpose'] === 'other' ? $data['other_purpose'] : null,
                'quantity' => (int) $data['quantity'],
                'contact_email' => $data['contact_email'],
                'delivery_method' => $data['delivery_method'],
                'status' => 'pending',
            ]);
        }, 3);
    }

    public function cancel(Student $student, CertificateRequest $request): CertificateRequest
    {
        return DB::transaction(function () use ($student, $request) {
            Student::query()->whereKey($student->id)->lockForUpdate()->firstOrFail();
            $current = CertificateRequest::query()
                ->whereKey($request->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($current->status !== 'pending') {
                throw new DomainRuleException(
                    CertificateRequestCode::CANCEL_NOT_ALLOWED,
                    'Chỉ có thể hủy yêu cầu đang chờ xử lý.',
                    409,
                );
            }

            $current->update(['status' => 'cancelled', 'cancelled_at' => now()]);

            return $current;
        }, 3);
    }
}
