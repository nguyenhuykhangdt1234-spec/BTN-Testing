<?php

namespace Tests\Regression;

use App\Services\ScheduleConflictChecker;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Quy ước tên bộ dữ liệu: xem CreditLoadPolicyTest. */
class ScheduleConflictCheckerTest extends TestCase
{
    private static function slot(int $weekday, string $start, string $end): array
    {
        return ['weekday' => $weekday, 'start_time' => $start, 'end_time' => $end];
    }

    public static function scheduleCases(): array
    {
        $one = [self::slot(2, '08:00', '10:00')];
        $many = [self::slot(2, '08:00', '10:00'), self::slot(3, '13:00', '15:00'), self::slot(5, '07:00', '09:00')];

        return [
            // [registeredSlots, candidate, có trùng lịch]
            'TC_SC_01 | 4.3 | EP | Danh sách rỗng' => [[], self::slot(2, '08:00', '10:00'), false],
            'TC_SC_02 | 4.3 | EP | Khác ngày, cùng giờ' => [$one, self::slot(3, '08:00', '10:00'), false],
            'TC_SC_03 | 4.3 | EP | Cùng ngày, lớp mới ở hẳn phía sau' => [$one, self::slot(2, '13:00', '15:00'), false],
            'TC_SC_04 | 4.3 | EP | Cùng ngày, lớp mới ở hẳn phía trước' => [$one, self::slot(2, '06:00', '07:30'), false],
            'TC_SC_05 | 4.3 | EP | Giao một phần ở cuối' => [$one, self::slot(2, '09:00', '11:00'), true],
            'TC_SC_06 | 4.3 | EP | Giao một phần ở đầu' => [$one, self::slot(2, '07:00', '09:00'), true],
            'TC_SC_07 | 4.3 | EP | Lớp mới nằm hoàn toàn bên trong' => [$one, self::slot(2, '08:30', '09:30'), true],
            'TC_SC_08 | 4.3 | EP | Lớp mới bao trùm lớp đã có' => [$one, self::slot(2, '07:00', '11:00'), true],
            'TC_SC_09 | 4.3 | BVA | Trùng khít giờ' => [$one, self::slot(2, '08:00', '10:00'), true],
            'TC_SC_10 | 4.3 | BVA | Tiếp giáp phía sau, bắt đầu 10:00' => [$one, self::slot(2, '10:00', '12:00'), false],
            'TC_SC_11 | 4.3 | BVA | Bắt đầu 09:59, giao 1 phút' => [$one, self::slot(2, '09:59', '12:00'), true],
            'TC_SC_12 | 4.3 | BVA | Bắt đầu 10:01, cách 1 phút' => [$one, self::slot(2, '10:01', '12:00'), false],
            'TC_SC_13 | 4.3 | BVA | Tiếp giáp phía trước, kết thúc 08:00' => [$one, self::slot(2, '06:00', '08:00'), false],
            'TC_SC_14 | 4.3 | BVA | Kết thúc 08:01, giao 1 phút' => [$one, self::slot(2, '06:00', '08:01'), true],
            'TC_SC_15 | 4.3 | BVA | Kết thúc 07:59, cách 1 phút' => [$one, self::slot(2, '06:00', '07:59'), false],
            'TC_SC_16 | 4.3 | BVA | Cùng giờ bắt đầu, kết thúc sớm hơn' => [$one, self::slot(2, '08:00', '09:00'), true],
            'TC_SC_17 | 4.3 | BVA | Cùng giờ kết thúc, bắt đầu muộn hơn' => [$one, self::slot(2, '09:00', '10:00'), true],
            'TC_SC_18 | 4.3 | EP | Nhiều lớp, chỉ trùng lớp đầu' => [$many, self::slot(2, '09:00', '11:00'), true],
            'TC_SC_19 | 4.3 | EP | Nhiều lớp, chỉ trùng lớp cuối' => [$many, self::slot(5, '08:00', '10:00'), true],
            'TC_SC_20 | 4.3 | EP | Nhiều lớp, không trùng lớp nào' => [$many, self::slot(3, '08:00', '10:00'), false],
            'TC_SC_21 | 4.2 | EP | Định dạng HH:mm:ss, có giao' => [$one, self::slot(2, '09:00:00', '11:00:00'), true],
            'TC_SC_22 | 4.2, 4.3 | BVA | Hai định dạng khác nhau, tiếp giáp' => [$one, self::slot(2, '10:00:00', '12:00:00'), false],
            'TC_SC_23 | 4.2, 4.3 | BVA | Giao đúng 1 giây' => [$one, self::slot(2, '09:59:59', '12:00:00'), true],
            'TC_SC_24 | 4.2 | BVA | Khoảng hợp lệ ngắn nhất 1 phút' => [$one, self::slot(2, '09:00', '09:01'), true],
        ];
    }

    #[DataProvider('scheduleCases')]
    public function test_phat_hien_trung_lich(array $registered, array $candidate, bool $expected): void
    {
        $this->assertSame($expected, (new ScheduleConflictChecker)->hasConflict($registered, $candidate));
    }

    public static function invalidTimeCases(): array
    {
        $one = [self::slot(2, '08:00', '10:00')];
        $valid = self::slot(2, '13:00', '15:00');

        return [
            // [registeredSlots, candidate]
            'TC_SC_25 | 4.3 | EP | Giờ không phải thời gian' => [$one, self::slot(2, 'abc', '15:00')],
            'TC_SC_26 | 4.3 | EP | Giờ là chuỗi rỗng' => [$one, self::slot(2, '13:00', '')],
            'TC_SC_27 | 4.2, 4.3 | EP | Thiếu số 0 đầu, sai HH:mm' => [$one, self::slot(2, '8:00', '10:00')],
            'TC_SC_28 | 4.2, 4.3 | BVA | Giờ 24, ngay trên 23' => [$one, self::slot(2, '13:00', '24:00')],
            'TC_SC_29 | 4.2, 4.3 | BVA | Phút 60, ngay trên 59' => [$one, self::slot(2, '13:60', '15:00')],
            'TC_SC_30 | 4.2, 4.3 | BVA | Giờ kết thúc bằng giờ bắt đầu' => [$one, self::slot(2, '13:00', '13:00')],
            'TC_SC_31 | 4.2, 4.3 | EP | Giờ kết thúc trước giờ bắt đầu' => [$one, self::slot(2, '15:00', '13:00')],
            'TC_SC_32 | 4.3 | EP | Lớp đã đăng ký sai định dạng' => [[self::slot(2, 'abc', '10:00')], $valid],
            'TC_SC_33 | 4.3 | EP | Lớp đã đăng ký có khoảng ngược' => [[self::slot(2, '10:00', '08:00')], $valid],
            'TC_SC_34 | 4.3 | EP | Danh sách rỗng, lớp mới có khoảng ngược' => [[], self::slot(2, '15:00', '13:00')],
            'TC_SC_35 | 4.3 | EP | Khác ngày, lớp mới có khoảng ngược' => [$one, self::slot(3, '15:00', '13:00')],
        ];
    }

    #[DataProvider('invalidTimeCases')]
    public function test_thoi_gian_khong_hop_le(array $registered, array $candidate): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new ScheduleConflictChecker)->hasConflict($registered, $candidate);
    }
}
