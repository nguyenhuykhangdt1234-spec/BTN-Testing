<?php

namespace App\Http\Controllers;

use App\Models\CourseSection;
use App\Models\Term;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SectionController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->role === 'student', 403);
        $term = Term::query()->where('is_active', true)->orderByDesc('id')->first();
        $query = CourseSection::with(['course', 'term'])->withCount('activeRegistrations')
            ->where('status', 'published')->where('term_id', $term?->id);
        if ($request->filled('q')) {
            $q = $request->string('q')->toString();
            $query->where(function ($builder) use ($q) {
                $builder->where('section_code', 'like', "%{$q}%")
                    ->orWhereHas('course', fn ($course) => $course->where('code', 'like', "%{$q}%")->orWhere('name', 'like', "%{$q}%"));
            });
        }
        $sections = $query->orderBy('section_code')->paginate(10)->withQueryString();
        $registeredIds = $request->user()->student->registrations()->where('status', 'active')->pluck('section_id')->all();
        return view('sections.index', compact('sections', 'registeredIds', 'term'));
    }
}
