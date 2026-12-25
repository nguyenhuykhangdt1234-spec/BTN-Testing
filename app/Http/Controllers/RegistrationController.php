<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainRuleException;
use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Term;
use App\Services\RegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $service) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'student', 403);
        $term = Term::query()->where('is_active', true)->orderByDesc('id')->first();
        $registrations = $request->user()->student->registrations()
            ->whereHas('section', fn ($query) => $query->where('term_id', $term?->id))
            ->with('section.course', 'section.term')->latest()->get();
        return view('registrations.index', compact('registrations', 'term'));
    }

    public function store(Request $request, CourseSection $section): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        try {
            $this->service->register($request->user()->student, $section, $request->string('request_id')->toString() ?: null);
            return back()->with('success', 'Đăng ký học phần thành công.');
        } catch (DomainRuleException $exception) {
            return back()->withErrors(['registration' => "{$exception->errorCode}: {$exception->getMessage()}"]);
        }
    }

    public function destroy(Request $request, Registration $registration): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        try {
            $this->service->cancel($request->user()->student, $registration);
            return back()->with('success', 'Đã hủy đăng ký và cập nhật học phí.');
        } catch (DomainRuleException $exception) {
            return back()->withErrors(['registration' => "{$exception->errorCode}: {$exception->getMessage()}"]);
        }
    }
}
