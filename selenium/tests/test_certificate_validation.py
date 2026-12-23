"""SRS Bài 2, mục 2.1, CE02 và CE03: kiểm tra từng trường của form giấy xác nhận."""
import pytest

from pages.certificate_page import CertificatePage
from pages.login_page import LoginPage
from support import db
from support.checks import assert_created, assert_rejected

ACCOUNTS = (USER,) = ("sv004",)


@pytest.fixture
def page(driver):
    LoginPage(driver).login(USER)
    return CertificatePage(driver).open()


@pytest.mark.parametrize("text, code", [
    pytest.param("", "CERT_OTHER_PURPOSE_REQUIRED", id="TC_CE_20"),
    pytest.param(" " * 12, "CERT_OTHER_PURPOSE_REQUIRED", id="TC_CE_21"),
    pytest.param("a" * 9, "CERT_OTHER_PURPOSE_LENGTH", id="TC_CE_22"),
    pytest.param("a" * 10, None, id="TC_CE_23"),
    pytest.param("a" * 11, None, id="TC_CE_24"),
    pytest.param("a" * 499, None, id="TC_CE_25"),
    pytest.param("a" * 500, None, id="TC_CE_26"),
    pytest.param("a" * 501, "CERT_OTHER_PURPOSE_LENGTH", id="TC_CE_27"),
    pytest.param("  " + "a" * 9 + "  ", "CERT_OTHER_PURPOSE_LENGTH", id="TC_CE_28"),
    pytest.param("  " + "a" * 500 + "  ", None, id="TC_CE_29"),
    pytest.param("ệ" * 9, "CERT_OTHER_PURPOSE_LENGTH", id="TC_CE_30"),
    pytest.param("ệ" * 500, None, id="TC_CE_31"),
])
def test_noi_dung_khac(page, text, code):
    page.fill(purpose="other", other=text).send()
    if code:
        assert_rejected(page, USER, "other", code)
    else:
        assert_created(page, USER)


@pytest.mark.parametrize("quantity, code", [
    pytest.param("", "CERT_QUANTITY_REQUIRED", id="TC_CE_33"),
    pytest.param("0", "CERT_QUANTITY_INVALID", id="TC_CE_34"),
    pytest.param("2", None, id="TC_CE_35"),
    pytest.param("4", None, id="TC_CE_36"),
    pytest.param("6", "CERT_QUANTITY_INVALID", id="TC_CE_37"),
    pytest.param("1.5", "CERT_QUANTITY_INVALID", id="TC_CE_38"),
    pytest.param("abc", "CERT_QUANTITY_INVALID", id="TC_CE_39"),
])
def test_so_luong(page, quantity, code):
    page.tamper("quantity", "el.type = 'text'")  # ô number không cho gõ chữ
    page.fill(quantity=quantity).send()
    if code:
        assert_rejected(page, USER, "quantity", code)
    else:
        assert_created(page, USER)
        assert page.history()[0]["quantity"] == quantity


@pytest.mark.parametrize("email, code", [
    pytest.param("", "CERT_EMAIL_REQUIRED", id="TC_CE_40"),
    pytest.param("sinhvien.stl.test", "CERT_EMAIL_INVALID", id="TC_CE_41"),
    pytest.param("sinhvien@", "CERT_EMAIL_INVALID", id="TC_CE_42"),
    pytest.param("@stl.test", "CERT_EMAIL_INVALID", id="TC_CE_43"),
    pytest.param("sinh vien@stl.test", "CERT_EMAIL_INVALID", id="TC_CE_44"),
    pytest.param("sinh.vien+giay@stl.test", None, id="TC_CE_45"),
])
def test_email(page, email, code):
    page.tamper("email", "el.type = 'text'")  # tránh trình duyệt tự sửa giá trị
    page.fill(email=email).send()
    if code:
        assert_rejected(page, USER, "email", code)
    else:
        assert_created(page, USER)
        assert page.history()[0]["email"] == email


@pytest.mark.parametrize("field, code", [
    pytest.param("type", "CERT_TYPE_REQUIRED", id="TC_CE_46"),
    pytest.param("purpose", "CERT_PURPOSE_REQUIRED", id="TC_CE_48"),
    pytest.param("delivery", "CERT_DELIVERY_REQUIRED", id="TC_CE_50"),
    pytest.param("confirm", "CERT_CONFIRM_REQUIRED", id="TC_CE_52"),
])
def test_thieu_lua_chon(page, field, code):
    page.fill(**{field: None}).send()
    assert_rejected(page, USER, field, code)


@pytest.mark.parametrize("field, script, code", [
    pytest.param("type", "el.selectedOptions[0].value = 'passport'", "CERT_TYPE_INVALID", id="TC_CE_47"),
    pytest.param("purpose", "el.selectedOptions[0].value = 'travel'", "CERT_PURPOSE_INVALID", id="TC_CE_49"),
    pytest.param("delivery", "el.value = 'drone'", "CERT_DELIVERY_INVALID", id="TC_CE_51"),
])
def test_lua_chon_ngoai_danh_sach(page, field, script, code):
    page.fill()
    page.tamper(field, script)
    page.send()
    assert_rejected(page, USER, field, code)


def test_TC_CE_53_bo_trong_toan_bo(page):
    page.fill(type=None, purpose=None, quantity=None, email=None, delivery=None, confirm=None).send()
    for field, code in [("type", "CERT_TYPE_REQUIRED"), ("purpose", "CERT_PURPOSE_REQUIRED"),
                        ("quantity", "CERT_QUANTITY_REQUIRED"), ("email", "CERT_EMAIL_REQUIRED"),
                        ("delivery", "CERT_DELIVERY_REQUIRED"), ("confirm", "CERT_CONFIRM_REQUIRED")]:
        assert page.codes_beside(field) == [code]
    assert db.requests_of(USER) == []
