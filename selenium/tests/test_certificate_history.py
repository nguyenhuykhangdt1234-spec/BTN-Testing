"""SRS Bài 2, CE04-CE07 và GN01-GN03: yêu cầu trùng, lịch sử, hủy, quy định chung."""
import re
import threading
from datetime import datetime, timedelta, timezone

import pytest

from pages.certificate_page import CertificatePage
from pages.login_page import LoginPage
from support import db, http
from support.config import BASE_URL, SECOND_URL

ACCOUNTS = USER, OTHER = "sv005", "sv006"


@pytest.fixture
def page(driver):
    LoginPage(driver).login(USER)
    return CertificatePage(driver)


def kinds_and_statuses(username):
    return [(row[1], row[2]) for row in db.requests_of(username)]


@pytest.mark.parametrize("owner, kind, status, code", [
    # Bảng quyết định: cùng loại giấy, còn pending, cùng sinh viên
    pytest.param(USER, "enrollment", "pending", "CERT_REQUEST_DUPLICATE", id="TC_CE_55"),
    pytest.param(USER, "transcript", "pending", "CERT_REQUEST_CREATED", id="TC_CE_56"),
    pytest.param(USER, "enrollment", "completed", "CERT_REQUEST_CREATED", id="TC_CE_57"),
    pytest.param(USER, "enrollment", "rejected", "CERT_REQUEST_CREATED", id="TC_CE_58"),
    pytest.param(OTHER, "enrollment", "pending", "CERT_REQUEST_CREATED", id="TC_CE_59"),
])
def test_yeu_cau_trung(page, owner, kind, status, code):
    db.add_request(owner, "T-DUP", kind, status)
    before = kinds_and_statuses(USER)
    page.open().fill(type="enrollment").send()
    assert page.codes() == [code]
    created = [] if code == "CERT_REQUEST_DUPLICATE" else [("enrollment", "pending")]
    assert kinds_and_statuses(USER) == before + created


def test_TC_CE_60_gui_dong_thoi(page):
    page.open()
    session, csrf = http.from_browser(page.driver)
    cookies = session.cookies.get_dict()
    for _ in range(5):  # tranh chấp phụ thuộc thời điểm nên thử nhiều vòng
        db.reset(ACCOUNTS)
        barrier, statuses = threading.Barrier(2), []

        def send(base):
            barrier.wait()
            statuses.append(http.requests.post(f"{base}/certificates", data=http.valid_form(csrf), cookies=cookies,
                                               allow_redirects=False, timeout=15).status_code)

        threads = [threading.Thread(target=send, args=(base,)) for base in (BASE_URL, SECOND_URL)]
        [t.start() for t in threads]
        [t.join() for t in threads]
        assert statuses == [302, 302]
        assert kinds_and_statuses(USER) == [("enrollment", "pending")]


def test_TC_CE_61_chi_thay_yeu_cau_cua_minh(page):
    db.add_request(USER, "T-MINE")
    db.add_request(OTHER, "T-THEIRS")
    assert [row["code"] for row in page.open().history()] == ["T-MINE"]


def test_TC_CE_62_moi_nhat_truoc(page):
    # id tăng dần nhưng thời gian không tăng theo, để phân biệt sắp theo created_at với theo id
    db.add_request(USER, "T-NEW", "enrollment", created_at="2026-12-03 08:00:00")
    db.add_request(USER, "T-OLD", "transcript", created_at="2026-12-01 08:00:00")
    db.add_request(USER, "T-MID", "tuition", created_at="2026-12-02 08:00:00")
    assert [row["code"] for row in page.open().history()] == ["T-NEW", "T-MID", "T-OLD"]


def test_TC_CE_63_trung_gio_thi_id_giam_dan(page):
    for code, kind in [("T-1", "enrollment"), ("T-2", "transcript"), ("T-3", "tuition")]:
        db.add_request(USER, code, kind)
    assert [row["code"] for row in page.open().history()] == ["T-3", "T-2", "T-1"]


def test_TC_CE_64_du_tam_cot(page):
    page.open().fill(type="tuition", quantity="2", delivery="email").send()
    row = page.history()[0]
    assert all(row.values()), row
    assert row["quantity"] == "2" and row["email"] == "lienhe@stl.test"
    today = datetime.now(timezone(timedelta(hours=7))).strftime("%d/%m/%Y")
    assert today in row["created_at"]


def test_TC_CE_65_nhan_trang_thai(page):
    labels = {"pending": "Chờ xử lý", "completed": "Đã hoàn thành", "rejected": "Bị từ chối", "cancelled": "Đã hủy"}
    for status in labels:
        db.add_request(USER, f"T-{status}", status=status)
    assert {row["code"]: row["status"] for row in page.open().history()} == {
        f"T-{status}": label for status, label in labels.items()}


def test_TC_CE_66_dong_y_huy(page):
    db.add_request(USER, "T-CANCEL")
    page.open().cancel("T-CANCEL")
    assert page.codes() == ["CERT_REQUEST_CANCELLED"]
    assert [(row["code"], row["status"]) for row in page.history()] == [("T-CANCEL", "Đã hủy")]
    assert kinds_and_statuses(USER) == [("enrollment", "cancelled")]


def test_TC_CE_67_dang_ky_lai_sau_khi_huy(page):
    db.add_request(USER, "T-CANCEL")
    page.open().cancel("T-CANCEL")
    page.open().fill(type="enrollment").send()
    assert page.codes() == ["CERT_REQUEST_CREATED"]
    assert kinds_and_statuses(USER) == [("enrollment", "cancelled"), ("enrollment", "pending")]


def test_TC_CE_68_chon_khong_huy(page):
    db.add_request(USER, "T-KEEP")
    page.open().ask_cancel("T-KEEP")
    assert page.by_id("confirm-cancel-button").text == "Đồng ý hủy"
    assert page.by_id("dismiss-cancel-button").text == "Không"
    page.by_id("dismiss-cancel-button").click()
    page.wait.until(lambda _: not page.by_id("cancel-confirmation-modal").is_displayed())
    assert page.open().history()[0]["status"] == "Chờ xử lý"


@pytest.mark.parametrize("status", [
    pytest.param("completed", id="TC_CE_69"),
    pytest.param("rejected", id="TC_CE_70"),
    pytest.param("cancelled", id="TC_CE_71"),
])
def test_huy_khi_khong_con_pending(page, status):
    request_id = db.add_request(USER, "T-DONE", status=status)
    page.open().force_cancel(request_id)
    assert page.codes() == ["CERT_CANCEL_NOT_ALLOWED"]
    assert kinds_and_statuses(USER) == [("enrollment", status)]


def test_TC_CE_72_huy_cua_sinh_vien_khac(page):
    request_id = db.add_request(OTHER, "T-THEIRS")
    page.open()
    session, csrf = http.from_browser(page.driver)
    response = session.post(f"{BASE_URL}/certificates/{request_id}",
                            data={"_token": csrf, "_method": "DELETE"}, allow_redirects=False, timeout=15)
    assert response.status_code == 404
    assert kinds_and_statuses(OTHER) == [("enrollment", "pending")]


def test_TC_CE_73_huy_khi_chua_dang_nhap():
    request_id = db.add_request(USER, "T-GUEST")
    session, csrf = http.guest()
    response = session.post(f"{BASE_URL}/certificates/{request_id}",
                            data={"_token": csrf, "_method": "DELETE"}, timeout=15)
    assert response.url == f"{BASE_URL}/login"
    assert kinds_and_statuses(USER) == [("enrollment", "pending")]


def assert_web_page_with_message(response, visible_text):
    """GN01, GN02: trả trang HTML bình thường, thông báo là câu đọc được chứ không phải mã."""
    assert response.status_code == 200
    assert response.headers["Content-Type"].startswith("text/html")
    assert visible_text and not re.fullmatch(r"[A-Z_]+", visible_text)
    assert visible_text in response.text


def test_TC_GN_01_dang_nhap_sai_tra_trang_web(driver):
    message = LoginPage(driver).login(USER, "").messages()
    session, csrf = http.guest()
    response = session.post(f"{BASE_URL}/login", data={"_token": csrf, "login": USER, "password": ""}, timeout=15,
                            headers={"Referer": f"{BASE_URL}/login"})
    assert_web_page_with_message(response, message)


def test_TC_GN_02_giay_xac_nhan_sai_tra_trang_web(page):
    page.open().fill(quantity="0").send()
    message = page.by_id("quantity-error").text
    session, csrf = http.from_browser(page.driver)
    response = session.post(f"{BASE_URL}/certificates", data=http.valid_form(csrf, quantity="0"), timeout=15,
                            headers={"Referer": f"{BASE_URL}/certificates"})
    assert_web_page_with_message(response, message)


def test_TC_GN_03_lich_su_khong_lan_sang_sinh_vien_khac(page):
    page.open().fill().send()
    code = page.history()[0]["code"]
    page.logout()
    LoginPage(page.driver).login(OTHER)
    page.open()
    assert page.history() == []
    assert code not in page.driver.page_source
