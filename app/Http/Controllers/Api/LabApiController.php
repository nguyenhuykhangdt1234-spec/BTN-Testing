<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\DomainRuleException;
use App\Http\Controllers\Controller;
use App\Models\CourseSection;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Term;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\PaymentService;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class LabApiController extends Controller
{
    public function __construct(
        private readonly RegistrationService $registrations,
        private readonly InvoiceService $invoices,
        private readonly PaymentService $payments,
    ) {}

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['username' => ['required'], 'password' => ['required']]);
        $user = User::where('username', $data['username'])->first();
        if (! $user || $user->status !== 'active' || $user->locked_until?->isFuture() || ! Hash::check($data['password'], $user->password)) {
            if ($user && ! $user->locked_until?->isFuture()) {
                $attempts = $user->failed_login_count + 1;
                $user->update(['failed_login_count' => $attempts >= 5 ? 0 : $attempts, 'locked_until' => $attempts >= 5 ? now()->addMinutes(15) : null]);
            }
            return $this->error('AUTH_INVALID', 'Thông tin đăng nhập không hợp lệ.', 401);
        }
        $user->update(['failed_login_count' => 0, 'locked_until' => null]);
        return response()->json(['data' => ['username' => $user->username, 'role' => $user->role, 'auth_mode' => 'HTTP Basic for lab']]);
    }

    public function me(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        return response()->json(['data' => $request->user()->student]);
    }

    public function updateMe(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;
        $data = $request->validate([
            'email' => ['sometimes', 'email', 'max:254'],
            'phone' => ['sometimes', 'nullable', 'regex:/^0[0-9]{9}$/'],
            'address' => ['sometimes', 'nullable', 'string', 'min:1', 'max:255'],
        ]);
        if (isset($data['email']) && \App\Models\Student::whereRaw('LOWER(email) = ?', [mb_strtolower($data['email'])])->whereKeyNot($student->id)->exists()) {
            return $this->error('PROF_EMAIL_DUPLICATE', 'Email đã được sử dụng.', 422);
        }
        $student->update($data);
        if (isset($data['email'])) { $request->user()->update(['email' => $data['email']]); }
        return response()->json(['data' => $student->fresh()]);
    }

    public function sections(Request $request): JsonResponse
    {
        $sections = CourseSection::with(['course', 'term'])->withCount('activeRegistrations')
            ->when($request->q, fn ($query, $q) => $query->where('section_code', 'like', "%{$q}%"))
            ->orderBy('section_code')->get();
        return response()->json(['data' => $sections]);
    }

    public function registrationList(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        return response()->json(['data' => $request->user()->student->registrations()->with('section.course')->get()]);
    }

    public function register(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $data = $request->validate(['section_id' => ['required', 'exists:course_sections,id'], 'request_id' => ['nullable', 'string', 'max:64']]);
        try {
            $registration = $this->registrations->register($request->user()->student, CourseSection::findOrFail($data['section_id']), $data['request_id'] ?? null);
            return response()->json(['data' => $registration->load('section.course')], 201);
        } catch (DomainRuleException $exception) { return $this->domainError($exception); }
    }

    public function cancel(Request $request, Registration $registration): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        try {
            return response()->json(['data' => $this->registrations->cancel($request->user()->student, $registration)]);
        } catch (DomainRuleException $exception) { return $this->domainError($exception); }
    }

    public function invoiceList(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $term = Term::where('is_active', true)->firstOrFail();
        $this->invoices->sync($request->user()->student, $term);
        return response()->json(['data' => Invoice::where('student_id', $request->user()->student->id)->with('payments')->get()]);
    }

    public function paymentList(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $payments = Payment::whereHas('invoice', fn ($q) => $q->where('student_id', $request->user()->student->id))->with('invoice')->get();
        return response()->json(['data' => $payments]);
    }

    public function pay(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $data = $request->validate([
            'invoice_id' => ['required', 'exists:invoices,id'],
            'request_id' => ['required', 'string', 'max:64'],
            'result' => ['required', 'in:success,failure,timeout'],
        ]);
        try {
            $payment = $this->payments->pay($request->user()->student, Invoice::findOrFail($data['invoice_id']), $data['request_id'], $data['result']);
            return response()->json(['data' => $payment], 201);
        } catch (DomainRuleException $exception) { return $this->domainError($exception); }
    }

    public function refund(Request $request, Payment $payment): JsonResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        try {
            return response()->json(['data' => $this->payments->refund($request->user()->student, $payment)]);
        } catch (DomainRuleException $exception) { return $this->domainError($exception); }
    }

    private function domainError(DomainRuleException $exception): JsonResponse
    {
        return $this->error($exception->errorCode, $exception->getMessage(), $exception->status, $exception->details);
    }

    private function error(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        return response()->json(['code' => $code, 'message' => $message, 'details' => (object) $details, 'trace_id' => (string) Str::uuid()], $status);
    }
}
