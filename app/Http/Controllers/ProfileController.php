<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Support\DefectSwitch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly DefectSwitch $defects) {}

    public function edit(Request $request): View
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;

        if ($this->defects->active('profile_idor_by_student_code') && $request->filled('student_code')) {
            $requestedStudent = Student::where('student_code', $request->string('student_code')->toString())->firstOrFail();
            if ($requestedStudent->id !== $student->id) {
                return view('profile.show', ['student' => $requestedStudent]);
            }
        }

        return view('profile.edit', ['student' => $student]);
    }

    public function update(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $student = $request->user()->student;
        $phonePattern = $this->defects->active('profile_phone_nine_digits')
            ? '/^0(?:[0-9]{8}|[0-9]{9})$/'
            : '/^0[0-9]{9}$/';
        $preferredMethod = $request->input('preferred_contact_method', $student->preferred_contact_method);
        $baseRules = [
            'email' => ['required', 'email', 'max:254'],
            'address' => ['nullable', 'string', 'min:1', 'max:255'],
            'preferred_contact_method' => ['sometimes', 'required', Rule::in(['email', 'phone'])],
            'emergency_contact_name' => ['nullable', 'string', 'max:100'],
        ];
        $phoneRules = [
            'phone' => ['nullable', "regex:{$phonePattern}"],
            'emergency_contact_phone' => ['nullable', 'regex:/^0[0-9]{9}$/'],
        ];
        if ($preferredMethod === 'phone' && ! $this->defects->active('profile_preferred_phone_without_number')) {
            $phoneRules['phone'][] = 'required';
        }
        if (! $this->defects->active('profile_emergency_contact_incomplete')) {
            $baseRules['emergency_contact_name'][] = 'required_with:emergency_contact_phone';
            $phoneRules['emergency_contact_phone'][] = 'required_with:emergency_contact_name';
        }

        if ($this->defects->active('profile_partial_update')) {
            $contactData = $request->validate($baseRules);
            if ($this->emailExistsForAnotherStudent($contactData['email'], $student->id)) {
                return back()->withErrors(['email' => 'Email đã được sử dụng.'])->withInput();
            }
            DB::transaction(function () use ($student, $contactData) {
                $student->update($contactData);
                $student->user->update(['email' => $contactData['email']]);
            });
            $phoneData = $request->validate($phoneRules, [
                'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
                'phone.required' => 'Cần nhập số điện thoại khi chọn liên hệ qua điện thoại.',
                'emergency_contact_name.required_with' => 'Cần nhập họ tên người liên hệ khẩn cấp.',
                'emergency_contact_phone.required_with' => 'Cần nhập số điện thoại người liên hệ khẩn cấp.',
                'emergency_contact_phone.regex' => 'Số điện thoại người liên hệ khẩn cấp phải gồm 10 chữ số và bắt đầu bằng 0.',
            ]);
            $student->update($phoneData);

            return back()->with('success', 'Thông tin liên hệ đã được cập nhật.');
        }

        $data = $request->validate([
            ...$baseRules,
            ...$phoneRules,
        ], [
            'phone.regex' => 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng 0.',
            'phone.required' => 'Cần nhập số điện thoại khi chọn liên hệ qua điện thoại.',
            'emergency_contact_name.required_with' => 'Cần nhập họ tên người liên hệ khẩn cấp.',
            'emergency_contact_phone.required_with' => 'Cần nhập số điện thoại người liên hệ khẩn cấp.',
            'emergency_contact_phone.regex' => 'Số điện thoại người liên hệ khẩn cấp phải gồm 10 chữ số và bắt đầu bằng 0.',
        ]);

        if ($this->emailExistsForAnotherStudent($data['email'], $student->id)) {
            return back()->withErrors(['email' => 'Email đã được sử dụng.'])->withInput();
        }

        DB::transaction(function () use ($student, $data) {
            $student->update($data);
            $student->user->update(['email' => $data['email']]);
        });

        return back()->with('success', 'Thông tin liên hệ đã được cập nhật.');
    }

    public function password(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'student', 403);
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        if (! $this->defects->active('password_allows_current_reuse') && Hash::check($data['password'], $request->user()->password)) {
            return back()->withErrors(['password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
        }
        $request->user()->update(['password' => $data['password']]);
        DB::table('sessions')->where('user_id', $request->user()->id)->where('id', '!=', $request->session()->getId())->delete();
        return back()->with('success', 'Mật khẩu đã được thay đổi.');
    }

    private function emailExistsForAnotherStudent(string $email, int $studentId): bool
    {
        $query = Student::query()->whereKeyNot($studentId);

        if ($this->defects->active('profile_email_unique_case_sensitive')) {
            return $query->where('email', $email)->exists();
        }

        return $query->whereRaw('LOWER(email) = ?', [mb_strtolower($email)])->exists();
    }
}
