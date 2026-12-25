"""SRS Bài 2, mục 2.1 và CE01-CE03: form đăng ký giấy xác nhận."""
import pytest

from pages.certificate_page import CertificatePage
from pages.login_page import LoginPage
from support import db, http
from support.checks import assert_created
from support.config import BASE_URL

ACCOUNTS = USER, OTHER = "sv001", "sv002"

INITIAL = {"type": "", "purpose": "", "delivery": "", "confirm": False}
TYPE_TEXT = {"enrollment": "đang học", "transcript": "kết quả học tập", "tuition": "học phí"}
PURPOSE_TEXT = {"student_loan": "vay vốn", "personal_file": "hồ sơ cá nhân",
                "employment": "xin việc hoặc thực tập", "other": "khác"}
DELIVERY_TEXT = {"office": "trực tiếp", "email": "điện tử"}
OTHER_TEXT = "Nộp hồ sơ xin học bổng khác"


@pytest.fixture
def page(driver):
    LoginPage(driver).login(USER)
    return CertificatePage(driver).open()


def test_TC_CE_01_chua_dang_nhap_khong_xem_duoc(driver):
    page = CertificatePage(driver).open()
    assert page.current_path() == "/login"


def test_TC_CE_02_chua_dang_nhap_khong_gui_duoc():
    session, csrf = http.guest()
    response = session.post(f"{BASE_URL}/certificates", data=http.valid_form(csrf), timeout=15)
    assert response.url == f"{BASE_URL}/login"
    assert db.requests_of(USER) == [] and db.requests_of(OTHER) == []


def test_TC_CE_03_thong_tin_sinh_vien_chi_doc(page):
    code, name = page.by_id("student-code"), page.by_id("student-name")
    assert (code.get_property("value"), name.get_property("value")) == ("SV001", "Nguyễn Minh An")
    assert code.get_property("readOnly") and name.get_property("readOnly")


def test_TC_CE_04_student_id_gia(page):
    fake = db.run(f"SELECT {db.student_id(OTHER)};")[0][0]
    page.fill()
    page.tamper("type", "el.form.insertAdjacentHTML('beforeend',"
                        " '<input type=hidden name=student_id value=' + arguments[1] + '>')", fake)
    page.send()
    assert_created(page, USER)
    assert db.requests_of(OTHER) == []


def test_TC_CE_05_tai_khoan_khong_phai_sinh_vien(driver):
    assert LoginPage(driver).login("admin").has_session()
    page = CertificatePage(driver).open()
    assert page.all_by_id("certificate-request-form") == []


def test_TC_CE_06_form_ban_dau(page):
    state = page.state()
    assert {key: state[key] for key in INITIAL} == INITIAL


def test_TC_CE_07_nhap_lai(page):
    db.add_request(USER, "T-CE07", status="completed")
    page.open()
    before, history = page.state(), page.history()
    page.fill(purpose="other", other=OTHER_TEXT, quantity="3", delivery="email")
    page.by_id("reset-form").click()
    page.wait.until(lambda _: page.state() == before)
    assert page.open().history() == history


def test_TC_CE_74_nhap_lai_sau_khi_gui_loi(page):
    before = page.state()
    page.fill(purpose="other", other=OTHER_TEXT, quantity="0").send()
    page.by_id("reset-form").click()
    page.wait.until(lambda _: page.state() == before)


# Pairwise: mục đích (4) x loại giấy (3) x số lượng (1, 3, 5) x hình thức (2), 72 tổ hợp còn 12
@pytest.mark.parametrize("purpose, kind, quantity, delivery", [
    pytest.param("student_loan", "enrollment", "1", "office", id="TC_CE_08"),
    pytest.param("student_loan", "transcript", "3", "email", id="TC_CE_09"),
    pytest.param("student_loan", "tuition", "5", "office", id="TC_CE_10"),
    pytest.param("personal_file", "enrollment", "3", "email", id="TC_CE_11"),
    pytest.param("personal_file", "transcript", "5", "office", id="TC_CE_12"),
    pytest.param("personal_file", "tuition", "1", "email", id="TC_CE_13"),
    pytest.param("employment", "enrollment", "5", "office", id="TC_CE_14"),
    pytest.param("employment", "transcript", "1", "email", id="TC_CE_15"),
    pytest.param("employment", "tuition", "3", "office", id="TC_CE_16"),
    pytest.param("other", "enrollment", "1", "email", id="TC_CE_17"),
    pytest.param("other", "transcript", "3", "office", id="TC_CE_18"),
    pytest.param("other", "tuition", "5", "email", id="TC_CE_19"),
])
def test_form_hop_le(page, purpose, kind, quantity, delivery):
    page.fill(type=kind, purpose=purpose, quantity=quantity, delivery=delivery,
              other=OTHER_TEXT if purpose == "other" else None).send()
    assert_created(page, USER)
    row = page.history()[0]
    assert TYPE_TEXT[kind] in row["type"].lower()
    assert PURPOSE_TEXT[purpose] in row["purpose"].lower()
    assert row["quantity"] == quantity
    assert row["email"] == "lienhe@stl.test"
    assert DELIVERY_TEXT[delivery] in row["delivery"].lower()


def test_TC_CE_32_doi_khoi_muc_dich_khac(page):
    page.fill(purpose="other", other=OTHER_TEXT)
    page.by_id("purpose").find_element("css selector", 'option[value="employment"]').click()
    # Gửi kèm nội dung cũ để kiểm tra chính server có bỏ nó không.
    page.tamper("other", "el.disabled = false; el.value = arguments[1]", OTHER_TEXT)
    page.send()
    assert_created(page, USER)
    assert OTHER_TEXT not in page.history()[0]["purpose"]
    assert db.requests_of(USER)[0][3] == "NULL"


def test_TC_CE_54_giu_lai_gia_tri_hop_le(page):
    entered = {"type": "tuition", "purpose": "other", "other": OTHER_TEXT,
               "email": "giu.lai@stl.test", "delivery": "email"}
    page.fill(**entered, quantity="0").send()
    assert page.codes() == ["CERT_QUANTITY_INVALID"]
    state = page.state()
    assert {key: state[key] for key in entered} == entered
