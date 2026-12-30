<?php

namespace App\Services;

use App\Exceptions\DomainRuleException;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Term;

class RegistrationSlipService
{
    public function __construct(private readonly RegistrationSlipCreditPolicy $creditPolicy) {}

    /** @return array{registrations: \Illuminate\Database\Eloquent\Collection<int, Registration>, totalCredits: int} */
    public function build(Student $student, Term $term): array
    {
        $registrations = Registration::query()
            ->where('student_id', $student->id)
            ->where('status', 'active')
            ->whereHas('section', fn ($query) => $query->where('term_id', $term->id))
            ->with('section.course')
            ->orderBy('id')
            ->get();

        $decision = $this->creditPolicy->evaluate($registrations->map(
            fn (Registration $registration) => (int) $registration->section->course->credits,
        )->all());

        if ($decision['code'] === 'REG_EXPORT_EMPTY') {
            throw new DomainRuleException('REG_EXPORT_EMPTY', 'Học kỳ này chưa có học phần đang đăng ký.');
        }

        $totalCredits = $decision['totalCredits'];
        if ($decision['code'] === 'REG_EXPORT_CREDIT_LIMIT') {
            throw new DomainRuleException(
                'REG_EXPORT_CREDIT_LIMIT',
                "Không thể xuất phiếu: tổng {$totalCredits} tín chỉ vượt giới hạn 30 tín chỉ.",
            );
        }

        return compact('registrations', 'totalCredits');
    }
}
