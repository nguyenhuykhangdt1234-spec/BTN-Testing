<?php

namespace Database\Seeders;

use App\Models\CertificateRequest;
use App\Models\Student;
use Illuminate\Database\Seeder;

class CertificateRequestTestSeeder extends Seeder
{
    public function run(): void
    {
        $fixtures = [
            ['SV001', 'CERT-TEST-001', 'enrollment', 'personal_file', 'completed', 2],
            ['SV002', 'CERT-TEST-002', 'transcript', 'employment', 'pending', 1],
            ['SV003', 'CERT-TEST-003', 'tuition', 'student_loan', 'rejected', 1],
            ['SV004', 'CERT-TEST-004', 'enrollment', 'personal_file', 'cancelled', 3],
        ];

        foreach ($fixtures as $position => [$studentCode, $code, $type, $purpose, $status, $quantity]) {
            $student = Student::query()->where('student_code', $studentCode)->firstOrFail();
            CertificateRequest::query()->updateOrCreate(
                ['request_code' => $code],
                [
                    'student_id' => $student->id,
                    'certificate_type' => $type,
                    'purpose' => $purpose,
                    'other_purpose' => null,
                    'quantity' => $quantity,
                    'contact_email' => strtolower($studentCode).'@stl.test',
                    'delivery_method' => $position % 2 === 0 ? 'office' : 'email',
                    'status' => $status,
                    'cancelled_at' => $status === 'cancelled' ? now()->subDay() : null,
                    'created_at' => now()->subDays(4 - $position),
                ],
            );
        }
    }
}
