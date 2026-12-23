# UniPortal – mã khởi đầu bài 1

Đây là ứng dụng Laravel dùng cho bài **Kiểm thử đơn vị và CI/CD**. Bản này chưa có chức năng Xuất phiếu đăng ký học phần và còn các lỗi có chủ đích trong những module được giao. Đọc [đề bài](docs/BAI_1_KIEM_THU_DON_VI_CICD.md), [đặc tả](docs/SRS_BAI_1_DON_VI_CICD.md) và [hướng dẫn](docs/HUONG_DAN_BAI_1_CICD.md) trước khi viết test.

## Chạy unit test

Cần PHP 8.3 trở lên và Composer 2. Tại thư mục này:

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
php artisan test tests/Unit
```

Nhóm tự viết các test mới trong `tests/Regression/*Test.php`, dùng `PHPUnit\Framework\TestCase`. Khi đã có file test mới:

```powershell
php artisan test tests/Regression
```

Hai lệnh test trên không cần MySQL. Muốn mở giao diện để xem phiên bản A/B/C, cấu hình MySQL ứng dụng trong `.env`, chạy `php artisan migrate --seed` trên database mới rồi `php artisan serve`.

Mã sửa giai đoạn 1 và mã Xuất phiếu giai đoạn 2 được giảng viên phát sau các mốc trong đề bài; không lấy chúng từ nhánh `main` ban đầu.

## Dùng cùng mã nguồn cho bài 2

Bản này đã có Đăng nhập và Đăng ký cấp giấy xác nhận. Đặt `DB_DATABASE=software_testing_lab_selenium` trong `.env` của **bản Laravel dành cho Selenium**, tạo và seed database thử nghiệm đó, rồi chạy web trên cổng riêng. Thư mục `selenium/` không được cấp sẵn: nhóm tự tạo nó, tự thiết kế test case, Page Object và các file kiểm thử theo [đề bài 2](docs/BAI_2_KIEM_THU_HOP_DEN_SELENIUM.md) và [hướng dẫn bài 2](docs/HUONG_DAN_BAI_2_SELENIUM.md).

### Chạy test Selenium

Mở hai cửa sổ PowerShell tại thư mục này để chạy web ở cổng 8010 và 8011:

```powershell
$env:DB_DATABASE='software_testing_lab_selenium'; php artisan serve --port=8010 --no-reload
```

```powershell
$env:DB_DATABASE='software_testing_lab_selenium'; php artisan serve --port=8011 --no-reload
```

Rồi chạy test trong thư mục `selenium` (báo cáo nằm ở `selenium/artifacts`):

```powershell
pip install -r requirements.txt
python -m pytest --html=artifacts/bao_cao.html --self-contained-html
```

## Dùng cùng mã nguồn cho bài 3

Bản này cũng có Hồ sơ cá nhân, Tìm lớp học phần và Đăng ký của tôi. Nhóm dùng database thử nghiệm riêng, ví dụ `software_testing_lab_bai3`, và tự thiết kế test case cùng Selenium theo [đề bài 3](docs/BAI_3_KIEM_THU_HOP_DEN_HO_SO_VA_HOC_PHAN.md). Các lỗi có chủ đích của hồ sơ và sĩ số lớp vẫn còn trong mã khởi đầu.
