import logging
import re
from pathlib import Path
from uuid import uuid4

import pytest
import requests
from pytest_html import extras
from selenium import webdriver

from support import db
from support.config import BASE_URL, SECOND_URL

SHOTS = Path(__file__).parent / "artifacts" / "screenshots"
pytest.register_assert_rewrite("support.checks")
log = logging.getLogger("bai2")


def start_chrome(profile=None):
    options = webdriver.ChromeOptions()
    for arg in ("--headless=new", "--window-size=1400,1800", "--lang=vi", "--no-sandbox", "--disable-dev-shm-usage"):
        options.add_argument(arg)
    if profile:
        options.add_argument(f"--user-data-dir={profile}")
    return webdriver.Chrome(options=options)


@pytest.fixture(scope="session", autouse=True)
def right_database():
    """Dừng ngay nếu web đang chạy với database khác: phiên vừa mở phải nằm trong database của Bài 2."""
    for url in (BASE_URL, SECOND_URL):
        mark = f"bai2-{uuid4()}"
        requests.get(f"{url}/login", headers={"User-Agent": mark}, timeout=15)
        if not db.run(f"SELECT id FROM sessions WHERE user_agent = '{mark}';"):
            pytest.exit(f"{url} không dùng database của Bài 2", returncode=3)


@pytest.fixture(autouse=True)
def clean_data(request):
    """Mỗi file test dùng tài khoản riêng (ACCOUNTS) nên các file chạy song song được."""
    db.reset(request.module.ACCOUNTS)


@pytest.fixture(scope="module")
def chrome():
    driver = start_chrome()
    yield driver
    driver.quit()


@pytest.fixture
def driver(chrome):
    chrome.execute_cdp_cmd("Network.clearBrowserCookies", {})
    return chrome


@pytest.hookimpl(hookwrapper=True)
def pytest_runtest_makereport(item, call):
    report = (yield).get_result()
    if report.when != "call" and not report.failed:
        return
    case = re.search(r"TC_[A-Z]{2}_\d\d", item.name).group()
    log.info("%s %s (%.1fs)", case, report.outcome.upper(), report.duration)
    browser = item.funcargs.get("driver")
    if report.failed:
        log.error("%s: %s", case, report.longreprtext)
        if browser:
            SHOTS.mkdir(parents=True, exist_ok=True)
            browser.save_screenshot(str(SHOTS / f"{case}.png"))
            report.extras = [extras.url(browser.current_url), extras.png(browser.get_screenshot_as_base64())]
