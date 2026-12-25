<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CourseResult;
use App\Models\CourseSection;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Term;
use App\Models\User;
use App\Services\InvoiceService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $password = 'Lab@12345';
        $students = [];
        $studentSeeds = [
            ['SV001', 'Nguyễn Minh An', 0, '0991234567'],
            ['SV002', 'Trần Thu Bình', 100000, '0982345678'],
            ['SV003', 'Lê Hoàng Chi', 0, '0973456789'],
            ['SV004', 'Phạm Gia Dũng', 0, '0964567890'],
            ['SV005', 'Vũ Ngọc Hà', 0, '0955678901'],
            ['SV006', 'Đỗ Quang Huy', 0, '0946789012'],
        ];

        foreach ($studentSeeds as [$code, $name, $creditBalance, $phone]) {
            $email = strtolower($code).'@stl.test';
            $user = User::create([
                'name' => $name,
                'username' => strtolower($code),
                'email' => $email,
                'password' => $password,
                'role' => 'student',
            ]);
            $students[$code] = Student::create([
                'user_id' => $user->id,
                'student_code' => $code,
                'full_name' => $name,
                'dob' => '2005-05-15',
                'department' => 'Công nghệ thông tin',
                'cohort' => 'K2023',
                'email' => $email,
                'phone' => $phone,
                'address' => 'Thành phố Hồ Chí Minh',
                'credit_balance' => $creditBalance,
            ]);
        }

        User::create(['name' => 'Quản trị viên', 'username' => 'admin', 'email' => 'admin@stl.test', 'password' => $password, 'role' => 'admin']);
        User::create(['name' => 'Giảng viên QA', 'username' => 'qa', 'email' => 'qa@stl.test', 'password' => $password, 'role' => 'qa']);

        $term = Term::create([
            'code' => 'HK1-2026', 'name' => 'Học kỳ 1 năm học 2026–2027',
            'open_at' => '2026-10-01 00:00:00', 'close_at' => '2027-02-01 00:00:00',
            'cancel_deadline' => '2027-01-15 00:00:00', 'is_active' => true,
        ]);

        $courses = [];
        foreach ([
            ['BG101', 'Nền tảng máy tính', 6], ['BG102', 'Lập trình ứng dụng', 6],
            ['BG103', 'Kỹ năng học thuật', 3], ['BG104', 'Dự án cơ sở', 4],
            ['BG105', 'Chuyên đề công nghệ', 6], ['PRE101', 'Cơ sở dữ liệu', 3],
            ['HP101', 'Kiểm thử phần mềm', 3], ['HP102', 'Đảm bảo chất lượng', 3],
            ['HP201', 'Kiểm thử tự động', 3], ['HP301', 'Kiểm thử hiệu năng', 3],
        ] as [$code, $name, $credits]) {
            $courses[$code] = Course::create(compact('code', 'name', 'credits'));
        }

        $sections = [];
        foreach ([
            ['BG101-01', 'BG101', 99, 1, '08:00', '10:00', 'A101'],
            ['BG102-01', 'BG102', 99, 3, '08:00', '10:00', 'A102'],
            ['BG103-01', 'BG103', 99, 5, '08:00', '10:00', 'A103'],
            ['BG104-01', 'BG104', 99, 6, '08:00', '10:00', 'A104'],
            ['BG105-01', 'BG105', 99, 6, '10:00', '12:00', 'A105'],
            ['HP101', 'HP101', 2, 2, '08:00', '10:00', 'LAB-01'],
            ['HP102', 'HP102', 2, 4, '13:00', '15:00', 'LAB-02'],
            ['HP201', 'HP201', 2, 5, '13:00', '15:00', 'LAB-03'],
            ['HP301', 'HP301', 2, 1, '09:00', '11:00', 'LAB-04'],
        ] as [$sectionCode, $courseCode, $capacity, $weekday, $start, $end, $room]) {
            $sections[$sectionCode] = CourseSection::create([
                'section_code' => $sectionCode, 'course_id' => $courses[$courseCode]->id,
                'term_id' => $term->id, 'capacity' => $capacity, 'weekday' => $weekday,
                'start_time' => $start, 'end_time' => $end, 'room' => $room, 'status' => 'published',
            ]);
        }

        $register = function (string $studentCode, string $sectionCode) use ($students, $sections): void {
            Registration::create(['student_id' => $students[$studentCode]->id, 'section_id' => $sections[$sectionCode]->id, 'status' => 'active']);
        };
        foreach ([
            'SV001' => ['BG101-01', 'BG102-01', 'BG103-01'],
            'SV002' => ['BG101-01', 'BG102-01', 'BG104-01'],
            'SV003' => ['BG101-01', 'BG102-01', 'BG103-01'],
            'SV004' => ['BG101-01', 'BG102-01', 'BG105-01'],
        ] as $studentCode => $sectionCodes) {
            foreach ($sectionCodes as $sectionCode) {
                $register($studentCode, $sectionCode);
            }
        }
        foreach ([['SV005', 'HP101'], ['SV005', 'HP102'], ['SV006', 'HP102'], ['SV005', 'HP201'], ['SV005', 'HP301']] as [$studentCode, $sectionCode]) {
            $register($studentCode, $sectionCode);
        }

        \DB::table('prerequisites')->insert(['course_id' => $courses['HP201']->id, 'required_course_id' => $courses['PRE101']->id]);
        foreach (['SV001', 'SV002', 'SV004', 'SV005'] as $studentCode) {
            CourseResult::create(['student_id' => $students[$studentCode]->id, 'course_id' => $courses['PRE101']->id, 'result' => 'Passed']);
        }
        CourseResult::create(['student_id' => $students['SV003']->id, 'course_id' => $courses['PRE101']->id, 'result' => 'Failed']);

        $invoiceService = app(InvoiceService::class);
        foreach ($students as $student) {
            $invoiceService->sync($student, $term);
        }

        $this->call(ImportedStudentSeeder::class);
    }
}
