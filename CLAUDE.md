# Bài tập nhóm: Đảm bảo chất lượng và kiểm thử phần mềm

Ứng dụng cần kiểm thử: UniPortal (Laravel, MySQL). Mã nguồn khởi đầu do giảng viên phát.

## 1. Kiểm thử
- Kiểm thử hộp đen: KHÔNG đọc `instructor-private`, `app/Support/DefectSwitch.php`, các file `DANH_SACH_LOI*`.
- Mỗi test case ghi mã yêu cầu (LG, CE, GN, PF, PW, CS, RG) hoặc mục trong SRS (Bài 1). Không sửa kết quả mong đợi cho khớp ứng dụng.
- Không sửa thư mục `app`, trừ khi chép `phase1`, `phase2` do giảng viên phát.
- Không đọc, không chép bài từ `..\ktpm\bai_tap_1` và `..\ktpm\bao_cao` (bản cũ).

## 2. Git
- Mỗi bài một nhánh, tách từ `main` mới nhất: `Bai_tap-1`, `Bai_tap-2`, `Bai_tap-3`.
- Hỏi người dùng trước khi commit, push. Không commit `.env` và `instructor-private`.
- Repo public: không đưa mật khẩu thật, token hay thông tin cá nhân thật lên.

## 3. Phạm vi lý thuyết
- Khái niệm, kỹ thuật, quy trình CHỈ lấy từ 7 chương. Mỗi ý ghi nguồn dạng `[C5, slide 9]`, phải mở slide kiểm tra trước khi ghi. Số slide = số trang PDF.
- Bản Markdown bị vỡ bảng hoặc thiếu hình thì mở PDF gốc.
- Kỹ thuật hộp đen chỉ lấy trong 8 kỹ thuật của chương 5 [C5, slide 9], ưu tiên kỹ thuật có slide giảng chi tiết:

| Kỹ thuật | Slide giảng chi tiết |
|---|---|
| Phân lớp tương đương | C5, slide 10-26 |
| Phân tích giá trị biên | C5, slide 27-45 |
| Bảng quyết định | C5, slide 46-59 |
| Chuyển trạng thái | C5, slide 60-65 |
| Pairwise | C5, slide 66-84 |
| Use case | C5, slide 85-86 |
| Phân tích vùng miền | Chỉ nêu tên ở slide 9 |
| Đồ thị nhân quả | Chỉ nêu tên ở slide 9 |

- Mẫu test case theo [C3, slide 57-59], RTM theo [C3, slide 71-81].
- Kiểm thử đơn vị theo [C4, slide 4-13]; tích hợp theo [C4, slide 15-37]; stub và driver theo [C4, slide 20-21].
- Kiểm thử dữ liệu theo chương 6, quy trình ở [C6, slide 15].
- Tự động hóa theo 8 bước [C7, slide 9], ví dụ website ở [C7, slide 10-13].
- Cần nội dung mà 7 chương không có thì dừng lại hỏi người dùng.

## 4. Công cụ
- Bài 1: PHPUnit. Bài 2 và 3: Python + Selenium WebDriver + pytest. CI/CD: GitHub Actions.
- Slide chương 7 minh họa bằng Java + TestNG + Maven + Jenkins [C7, slide 10]. Nhóm theo đúng 8 bước của chương 7, chỉ thay công cụ tương đương, và ghi rõ điều này trong báo cáo.
- PHPUnit, pytest, GitHub Actions, Page Object là công cụ hoặc cách tổ chức code, không trình bày như lý thuyết môn học.

## 5. Nhật ký vấn đáp
- Xong mỗi bước, ghi ngay vào `..\on_van_dap\nhat_ky.md` (ngoài repo, không push): làm gì, vì sao, lệnh đã chạy, file tạo hoặc sửa, kết quả thật, lỗi gặp phải và cách xử lý, phần nào Claude làm, phần nào người dùng làm.
- Chỉ ghi việc đã xảy ra. Viết tiếng Việt dễ hiểu cho sinh viên.

## Tài liệu (tính từ thư mục repo)
- Lý thuyết: `..\..\00-Tai-lieu\md\HUB_DBCLKTPM_C1.md` đến `C7_SV.md`; PDF gốc ở `..\..\00-Tai-lieu\`.
- Đề bài: `..\ktpm\BÀI TẬP NHÓM.docx`. Đặc tả: `..\ktpm\SRS_BAI_1_*.docx`, `SRS_BAI_2_*.docx`, `SRS_BAI_3_*.docx`. Hướng dẫn: `..\ktpm\Huong_dan_*.pptx`. Đọc bằng `markitdown`.

## Lệnh thường dùng
```powershell
composer install
php artisan test tests/Unit
php artisan test tests/Regression
```
