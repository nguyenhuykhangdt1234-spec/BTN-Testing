"""SRS Bài 2, mục 1: Đăng nhập (LG01-LG07)."""
import pytest

from conftest import start_chrome
from pages.login_page import LoginPage
from support.config import PASSWORD

ACCOUNTS = (USER,) = ("sv003",)

NO_USERNAME = "Vui lòng nhập thông tin username"
NO_PASSWORD = "Vui lòng nhập thông tin password"
LONG_USERNAME = "Username có nhiều nhất 50 ký tự"
LONG_PASSWORD = "Password có nhiều nhất 50 ký tự"
INVALID = "Thông tin đăng nhập không hợp lệ."


@pytest.mark.parametrize("username, by_enter", [
    pytest.param(USER, False, id="TC_LG_01"),
    pytest.param(USER, True, id="TC_LG_02"),
    pytest.param(f"{USER}@stl.test", False, id="TC_LG_03"),
])
def test_dang_nhap_dung(driver, username, by_enter):
    page = LoginPage(driver).login(username, by_enter=by_enter)
    assert page.current_path() == "/dashboard"
    assert page.has_session()


@pytest.mark.parametrize("username, password, expected", [
    # Bảng quyết định: tài khoản đúng/sai, mật khẩu đúng/sai
    pytest.param("khongtontai", PASSWORD, {INVALID}, id="TC_LG_04"),
    pytest.param(USER, "SaiMatKhau1", {INVALID}, id="TC_LG_05"),
    pytest.param("khongtontai", "SaiMatKhau1", {INVALID}, id="TC_LG_06"),
    pytest.param("khongtontai@stl.test", PASSWORD, {INVALID}, id="TC_LG_07"),
    # Bỏ trống
    pytest.param("", PASSWORD, {NO_USERNAME}, id="TC_LG_08"),
    pytest.param(USER, "", {NO_PASSWORD}, id="TC_LG_09"),
    pytest.param("", "", {NO_USERNAME, NO_PASSWORD}, id="TC_LG_10"),
    # Giá trị biên độ dài username
    pytest.param("u", PASSWORD, {INVALID}, id="TC_LG_11"),
    pytest.param("u" * 49, PASSWORD, {INVALID}, id="TC_LG_12"),
    pytest.param("u" * 50, PASSWORD, {INVALID}, id="TC_LG_13"),
    pytest.param("u" * 51, PASSWORD, {LONG_USERNAME}, id="TC_LG_14"),
    # Giá trị biên độ dài password
    pytest.param(USER, "p", {INVALID}, id="TC_LG_15"),
    pytest.param(USER, "p" * 49, {INVALID}, id="TC_LG_16"),
    pytest.param(USER, "p" * 50, {INVALID}, id="TC_LG_17"),
    pytest.param(USER, "p" * 51, {LONG_PASSWORD}, id="TC_LG_18"),
    pytest.param("u" * 51, "p" * 51, {LONG_USERNAME, LONG_PASSWORD}, id="TC_LG_19"),
    pytest.param("u" * 42 + "@stl.test", PASSWORD, {LONG_USERNAME}, id="TC_LG_20"),
])
def test_dang_nhap_sai(driver, username, password, expected):
    page = LoginPage(driver).login(username, password)
    assert page.current_path() == "/login"
    assert set(page.messages().splitlines()) == expected
    assert not page.has_session()


def drop_cookies(browser, keep_remember):
    for cookie in browser.get_cookies():
        if not (keep_remember and cookie["name"].startswith("remember_")):
            browser.delete_cookie(cookie["name"])


def test_TC_LG_21_ghi_nho_mo_lai_trinh_duyet(tmp_path):
    first = start_chrome(tmp_path)
    try:
        assert LoginPage(first).login(USER, remember=True).has_session()
        first.close()
    finally:
        first.quit()
    again = start_chrome(tmp_path)
    try:
        page = LoginPage(again)
        assert page.has_session()
        # Bỏ cookie phiên để chắc chắn chính cookie ghi nhớ giữ đăng nhập.
        drop_cookies(again, keep_remember=True)
        assert page.has_session()
    finally:
        again.quit()


def test_TC_LG_22_ghi_nho_roi_dang_xuat(tmp_path):
    first = start_chrome(tmp_path)
    try:
        page = LoginPage(first).login(USER, remember=True)
        assert page.has_session()
        page.logout()
        first.close()
    finally:
        first.quit()
    again = start_chrome(tmp_path)
    try:
        assert not LoginPage(again).has_session()
    finally:
        again.quit()


def test_TC_LG_23_cookie_ghi_nho_khong_con(driver):
    page = LoginPage(driver).login(USER, remember=True)
    assert page.has_session()
    drop_cookies(driver, keep_remember=False)
    assert not page.has_session()


def test_TC_LG_24_giao_dien_form(driver):
    page = LoginPage(driver).open()
    assert page.username.is_displayed()
    assert page.password.get_attribute("type") == "password"
    label = page.remember.find_element("xpath", "./ancestor::label")
    assert label.text.strip() == "Ghi nhớ phiên đăng nhập"
    assert "Đăng nhập" in page.submit.text


@pytest.mark.parametrize("username", [
    pytest.param(USER, id="TC_LG_25"),
    pytest.param("", id="TC_LG_26"),
])
def test_mat_khau_khong_bi_lo(driver, username):
    secret = "BiMat2026xyz"
    page = LoginPage(driver).login(username, secret)
    assert page.messages()
    assert page.password.get_property("value") == ""
    assert secret not in driver.current_url
    assert secret not in driver.page_source
