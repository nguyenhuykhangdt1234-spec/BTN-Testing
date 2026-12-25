from selenium.webdriver.common.by import By
from selenium.webdriver.common.keys import Keys

from pages.base_page import BasePage
from support.config import PASSWORD


class LoginPage(BasePage):
    path = "/login"

    @property
    def username(self):
        return self.by_id("login-username")

    @property
    def password(self):
        return self.by_id("login-password")

    @property
    def remember(self):
        return self.driver.find_element(By.NAME, "remember")

    @property
    def submit(self):
        return self.by_id("login-submit")

    def login(self, username, password=PASSWORD, remember=False, by_enter=False):
        self.open()
        self.username.send_keys(username)
        self.password.send_keys(password)
        if remember:
            self.remember.click()
        self.leave_page((lambda: self.password.send_keys(Keys.ENTER)) if by_enter else self.submit.click)
        return self

    def messages(self):
        """Các thông báo lỗi nhìn thấy được, nối bằng xuống dòng."""
        alerts = self.driver.find_elements(By.CSS_SELECTOR, '[role="alert"]')
        return "\n".join(a.text.strip() for a in alerts if a.is_displayed())

    def has_session(self):
        """Mở /dashboard: còn ở đó là có phiên, bị đưa về /login là không."""
        self.open("/dashboard")
        assert self.current_path() in ("/dashboard", "/login"), self.driver.current_url
        return self.current_path() == "/dashboard"
