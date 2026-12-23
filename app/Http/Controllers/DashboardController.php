<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\CourseSection;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        if ($user->role !== 'student') {
            return view('admin.dashboard', [
                'students' => Student::count(),
                'sections' => CourseSection::count(),
                'registrations' => Registration::where('status', 'active')->count(),
                'revenue' => Payment::where('status', 'success')->sum('amount'),
                'recentLogs' => AuditLog::latest()->limit(8)->get(),
            ]);
        }

        $student = $user->student;
        $term = Term::where('is_active', true)->first();
        $active = $student->registrations()->where('status', 'active')->with('section.course')->get();
        $credits = $active->sum(fn ($registration) => $registration->section->course->credits);
        $invoice = $term ? Invoice::where('student_id', $student->id)->where('term_id', $term->id)->first() : null;

        return view('dashboard', compact('student', 'term', 'active', 'credits', 'invoice'));
    }
}
