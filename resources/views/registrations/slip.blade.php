<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Phiếu đăng ký học phần</title>
    <style>
        body { font: 15px/1.55 Arial, sans-serif; color: #17243a; max-width: 850px; margin: 32px auto; padding: 0 24px; }
        h1 { font-size: 25px; text-align: center; margin-bottom: 4px; }
        .term { text-align: center; font-size: 18px; font-weight: 700; margin: 0 0 30px; }
        .details { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin-bottom: 24px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #9ca7b6; padding: 9px; text-align: left; }
        th { background: #eaf0f7; }
        .number { text-align: right; }
        .total { font-weight: 700; background: #f2f6fb; }
        .print { display: block; margin: 28px 0; padding: 10px 18px; border: 0; border-radius: 6px; background: #175a9c; color: #fff; cursor: pointer; }
        @media print { body { margin: 0; max-width: none; } .print { display: none; } }
    </style>
</head>
<body>
    <h1>PHIẾU ĐĂNG KÝ HỌC PHẦN</h1>
    <p class="term">{{ $term->name }}</p>
    <div class="details">
        <div><strong>Mã sinh viên:</strong> {{ $student->student_code }}</div>
        <div><strong>Họ và tên:</strong> {{ $student->full_name }}</div>
        <div><strong>Ngày xuất:</strong> {{ now()->timezone('Asia/Ho_Chi_Minh')->format('d/m/Y H:i') }}</div>
    </div>
    <table>
        <thead><tr><th>STT</th><th>Mã lớp</th><th>Mã môn</th><th>Tên môn học</th><th class="number">Tín chỉ</th></tr></thead>
        <tbody>
            @foreach($registrations as $registration)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $registration->section->section_code }}</td>
                    <td>{{ $registration->section->course->code }}</td>
                    <td>{{ $registration->section->course->name }}</td>
                    <td class="number">{{ $registration->section->course->credits }}</td>
                </tr>
            @endforeach
            <tr class="total"><td colspan="4">Tổng số tín chỉ</td><td class="number">{{ $totalCredits }}</td></tr>
        </tbody>
    </table>
    <button class="print" type="button" onclick="window.print()">In hoặc lưu PDF</button>
</body>
</html>
