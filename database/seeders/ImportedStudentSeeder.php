<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Database\Seeder;

class ImportedStudentSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'Lab@12345';

    public function run(): void
    {
        /** @var array<int, array{string, string, string, string}> $studentRows */
        $studentRows = require __DIR__.'/data/imported_students.php';
        $activeTerm = Term::query()->where('is_active', true)->first();
        $invoiceService = app(InvoiceService::class);

        foreach ($studentRows as [$studentCode, $classCode, $familyName, $givenName]) {
            $fullName = trim($familyName.' '.$givenName);
            $email = strtolower($studentCode).'@stl.test';

            $user = User::query()->updateOrCreate(
                ['username' => $studentCode],
                [
                    'name' => $fullName,
                    'email' => $email,
                    'password' => self::DEFAULT_PASSWORD,
                    'role' => 'student',
                    'status' => 'active',
                    'failed_login_count' => 0,
                    'locked_until' => null,
                ],
            );

            $student = Student::query()->updateOrCreate(
                ['student_code' => $studentCode],
                [
                    'user_id' => $user->id,
                    'full_name' => $fullName,
                    'dob' => null,
                    'department' => 'Công nghệ thông tin',
                    'cohort' => $classCode,
                    'email' => $email,
                    'phone' => null,
                    'address' => null,
                    'credit_balance' => 0,
                ],
            );

            if ($activeTerm !== null) {
                $invoiceService->sync($student, $activeTerm);
            }
        }

        $this->command?->info(sprintf(
            'Đã nhập/cập nhật %d tài khoản sinh viên. Mật khẩu mặc định: %s',
            count($studentRows),
            self::DEFAULT_PASSWORD,
        ));
    }
}
