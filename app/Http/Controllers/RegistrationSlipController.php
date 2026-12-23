<?php

namespace App\Http\Controllers;

use App\Exceptions\DomainRuleException;
use App\Models\Term;
use App\Services\RegistrationSlipService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RegistrationSlipController extends Controller
{
    public function __construct(private readonly RegistrationSlipService $slips) {}

    public function download(Request $request, Term $term): Response
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;

        try {
            $slip = $this->slips->build($student, $term);
        } catch (DomainRuleException $exception) {
            return back()->withErrors(['export' => $exception->getMessage()]);
        }

        $safeTermCode = preg_replace('/[^A-Za-z0-9_-]/', '-', $term->code);

        return response()->view('registrations.slip', [
            'student' => $student,
            'term' => $term,
            ...$slip,
        ], 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="phieu-dang-ky-'.$safeTermCode.'.html"',
        ]);
    }
}
