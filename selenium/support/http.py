"""Gửi request trực tiếp, bỏ qua giao diện, để kiểm tra phía server."""
import re

import requests

from support.config import BASE_URL


def token(html):
    return re.search(r'name="_token" value="([^"]+)"', html).group(1)


def guest():
    """Phiên chưa đăng nhập, kèm CSRF token hợp lệ."""
    session = requests.Session()
    return session, token(session.get(f"{BASE_URL}/login", timeout=15).text)


def from_browser(driver):
    """Phiên dùng lại cookie của trình duyệt đang đăng nhập."""
    session = requests.Session()
    for cookie in driver.get_cookies():
        session.cookies.set(cookie["name"], cookie["value"])
    return session, token(driver.page_source)


def valid_form(csrf, **changes):
    return {"_token": csrf, "certificate_type": "enrollment", "purpose": "employment", "quantity": "1",
            "contact_email": "lienhe@stl.test", "delivery_method": "office", "confirm_information": "1", **changes}
