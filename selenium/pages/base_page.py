from urllib.parse import urlparse

from selenium.common.exceptions import WebDriverException
from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import WebDriverWait

from support.config import BASE_URL


class BasePage:
    path = "/"

    def __init__(self, driver):
        self.driver = driver
        self.wait = WebDriverWait(driver, 10, ignored_exceptions=[WebDriverException])

    def open(self, path=None):
        self.driver.get(BASE_URL + (path or self.path))
        return self

    def by_id(self, test_id):
        return self.driver.find_element(By.CSS_SELECTOR, f'[data-testid="{test_id}"]')

    def all_by_id(self, test_id):
        return self.driver.find_elements(By.CSS_SELECTOR, f'[data-testid="{test_id}"]')

    def current_path(self):
        return urlparse(self.driver.current_url).path

    def leave_page(self, action):
        """Thực hiện thao tác làm tải lại trang và chờ trang mới tải xong."""
        self.driver.execute_script("window.oldPage = true")
        action()
        self.wait.until(lambda d: d.execute_script(
            "return !window.oldPage && document.readyState === 'complete'"))

    def logout(self):
        button = self.driver.find_element(By.CSS_SELECTOR, 'form[action$="/logout"] button')
        self.leave_page(button.click)
