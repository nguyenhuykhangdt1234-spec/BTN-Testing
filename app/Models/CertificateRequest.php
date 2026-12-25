<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CertificateRequest extends Model
{
    protected $guarded = [];

    public const TYPES = [
        'enrollment' => 'Giấy xác nhận đang học tại trường',
        'transcript' => 'Giấy xác nhận kết quả học tập',
        'tuition' => 'Giấy xác nhận học phí',
    ];

    public const PURPOSES = [
        'student_loan' => 'Vay vốn học tập',
        'personal_file' => 'Bổ sung hồ sơ cá nhân',
        'employment' => 'Xin việc hoặc thực tập',
        'other' => 'Mục đích khác',
    ];

    public const DELIVERY_METHODS = [
        'office' => 'Nhận trực tiếp tại phòng công tác sinh viên',
        'email' => 'Nhận bản điện tử qua email',
    ];

    public const STATUSES = [
        'pending' => 'Chờ xử lý',
        'completed' => 'Đã hoàn thành',
        'rejected' => 'Bị từ chối',
        'cancelled' => 'Đã hủy',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'cancelled_at' => 'datetime'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function getPurposeDisplayAttribute(): string
    {
        return $this->purpose === 'other'
            ? (string) $this->other_purpose
            : (self::PURPOSES[$this->purpose] ?? $this->purpose);
    }
}
