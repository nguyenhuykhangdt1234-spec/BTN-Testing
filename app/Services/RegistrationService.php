<?php

namespace App\Services;

use App\Contracts\InvoiceSynchronizer;
use App\Exceptions\DomainRuleException;
use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Student;
use App\Support\DefectSwitch;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    public function __construct(
        private readonly InvoiceSynchronizer $invoices,
        private readonly RegistrationEligibilityService $eligibility,
        private readonly DefectSwitch $defects,
    ) {}

    public function register(Student $student, CourseSection $section, ?string $requestId = null): Registration
    {
        return DB::transaction(function () use ($student, $section, $requestId) {
            $section = CourseSection::query()->with(['course', 'term'])->lockForUpdate()->findOrFail($section->id);
            $now = now();

            if (! $section->term->is_active) {
                throw new DomainRuleException('REG_TERM_INACTIVE', 'Học kỳ này không phải học kỳ đăng ký hiện tại.');
            }

            if ($now->lt($section->term->open_at) || ! $now->lt($section->term->close_at)) {
                throw new DomainRuleException('REG_TERM_CLOSED', 'Đợt đăng ký hiện không mở.');
            }

            if ($section->status !== 'published') {
                throw new DomainRuleException('REG_NOT_PUBLISHED', 'Lớp học phần chưa được công bố.');
            }

            if (Registration::where('student_id', $student->id)->where('section_id', $section->id)->where('status', 'active')->exists()) {
                throw new DomainRuleException('REG_DUPLICATE', 'Bạn đã đăng ký lớp học phần này.', 409);
            }

            $currentRegistrations = Registration::query()
                ->where('student_id', $student->id)->where('status', 'active')
                ->whereHas('section', fn ($query) => $query->where('term_id', $section->term_id))
                ->with('section.course')->get();

            if (! $this->defects->active('registration_skips_backend_capacity')
                && $section->activeRegistrations()->count() >= $section->capacity) {
                throw new DomainRuleException('REG_CAPACITY_FULL', 'Lớp học phần đã đủ sĩ số.');
            }

            $decision = $this->eligibility->evaluate(
                studentId: $student->id,
                currentCredits: (int) $currentRegistrations->sum(
                    fn ($registration) => $registration->section->course->credits,
                ),
                requestedCredits: (int) $section->course->credits,
                registeredSlots: $currentRegistrations->map(fn ($registration) => [
                    'weekday' => (int) $registration->section->weekday,
                    'start_time' => (string) $registration->section->start_time,
                    'end_time' => (string) $registration->section->end_time,
                ])->all(),
                candidateSlot: [
                    'weekday' => (int) $section->weekday,
                    'start_time' => (string) $section->start_time,
                    'end_time' => (string) $section->end_time,
                ],
                requiredCourseIds: DB::table('prerequisites')
                    ->where('course_id', $section->course_id)
                    ->pluck('required_course_id')
                    ->map(fn ($courseId) => (int) $courseId)
                    ->all(),
            );
            if (! $decision['allowed']) {
                throw new DomainRuleException(
                    $decision['code'],
                    $decision['message'],
                    422,
                    $decision['details'],
                );
            }

            $registration = Registration::create([
                'student_id' => $student->id,
                'section_id' => $section->id,
                'status' => 'active',
                'request_id' => $requestId,
            ]);
            $this->invoices->sync($student, $section->term);

            return $registration;
        }, 3);
    }

    public function cancel(Student $student, Registration $registration): Registration
    {
        if ($registration->student_id !== $student->id) {
            throw new DomainRuleException('REG_FORBIDDEN', 'Bạn không có quyền hủy đăng ký này.', 403);
        }
        if ($registration->status !== 'active') {
            throw new DomainRuleException('REG_ALREADY_CANCELLED', 'Đăng ký đã được hủy trước đó.', 409);
        }

        $registration->load('section.term');
        if (! now()->lt($registration->section->term->cancel_deadline)) {
            throw new DomainRuleException('REG_CANCEL_CLOSED', 'Đã quá hạn hủy học phần.');
        }

        $registration->update(['status' => 'cancelled', 'cancelled_at' => now()]);
        $this->invoices->sync($student, $registration->section->term);

        return $registration->refresh();
    }
}
