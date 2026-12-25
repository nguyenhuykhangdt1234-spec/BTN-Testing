from selenium.webdriver.common.by import By
from selenium.webdriver.support.ui import Select

from pages.base_page import BasePage

VALID = {"type": "enrollment", "purpose": "employment", "other": None, "quantity": "1",
         "email": "lienhe@stl.test", "delivery": "office", "confirm": True}

COLUMNS = {"code": "request-code", "type": "request-certificate-type", "purpose": "request-purpose",
           "quantity": "request-quantity", "email": "request-contact-email",
           "delivery": "request-delivery-method", "created_at": "request-created-at", "status": "request-status"}

FIELDS = {"type": "certificate-type", "purpose": "purpose", "other": "other-purpose", "quantity": "quantity",
          "email": "contact-email", "delivery": "delivery-office", "confirm": "confirm-information"}


class CertificatePage(BasePage):
    path = "/certificates"

    def fill(self, **changes):
        """Điền form hợp lệ, chỉ thay các trường truyền vào. None nghĩa là bỏ trống."""
        data = {**VALID, **changes}
        Select(self.by_id("certificate-type")).select_by_value(data["type"] or "")
        Select(self.by_id("purpose")).select_by_value(data["purpose"] or "")
        if data["other"] is not None:
            self.by_id("other-purpose").send_keys(data["other"])
        for field in ("quantity", "email"):
            box = self.by_id(FIELDS[field])
            box.clear()
            box.send_keys(data[field] or "")
        if data["delivery"]:
            self.by_id(f"delivery-{data['delivery']}").click()
        if data["confirm"]:
            self.by_id("confirm-information").click()
        return self

    def tamper(self, field, script, *args):
        """Sửa phần tử bằng JavaScript để gửi giá trị mà giao diện không cho nhập."""
        self.driver.execute_script(f"const el = arguments[0]; {script}", self.by_id(FIELDS[field]), *args)

    def send(self):
        self.leave_page(self.by_id("submit-request").click)
        return self

    def codes(self):
        """Mã kết quả của các thông báo đang hiện và có chữ đọc được."""
        found = self.driver.find_elements(By.CSS_SELECTOR, "[data-code]")
        return [e.get_attribute("data-code") for e in found if e.is_displayed() and e.text.strip()]

    def codes_beside(self, field):
        """Mã lỗi nằm trong cùng khối với trường nhập."""
        block = self.driver.execute_script(
            "return arguments[0].closest('.certificate-form-grid > *')", self.by_id(FIELDS[field]))
        found = block.find_elements(By.CSS_SELECTOR, "[data-code]")
        return [e.get_attribute("data-code") for e in found if e.is_displayed() and e.text.strip()]

    def state(self):
        """Giá trị hiện tại của form."""
        delivery = [d for d in ("office", "email") if self.by_id(f"delivery-{d}").is_selected()]
        return {"type": self.by_id("certificate-type").get_property("value"),
                "purpose": self.by_id("purpose").get_property("value"),
                "other": self.by_id("other-purpose").get_property("value"),
                "quantity": self.by_id("quantity").get_property("value"),
                "email": self.by_id("contact-email").get_property("value"),
                "delivery": delivery[0] if delivery else "",
                "confirm": self.by_id("confirm-information").is_selected()}

    def history(self):
        return [{name: row.find_element(By.CSS_SELECTOR, f'[data-testid="{test_id}"]').text.strip()
                 for name, test_id in COLUMNS.items()} for row in self.all_by_id("request-row")]

    def ask_cancel(self, code):
        row = self.driver.find_element(By.CSS_SELECTOR, f'[data-request-code="{code}"]')
        row.find_element(By.CSS_SELECTOR, '[data-testid="cancel-request-button"]').click()
        self.wait.until(lambda _: self.by_id("cancel-confirmation-modal").is_displayed())

    def cancel(self, code):
        self.ask_cancel(code)
        self.leave_page(self.by_id("confirm-cancel-button").click)

    def force_cancel(self, request_id):
        """Gửi form hủy cho một id bất kỳ, kể cả khi giao diện không hiện nút hủy."""
        self.leave_page(lambda: self.driver.execute_script(
            "const f = document.getElementById('cancel-certificate-form');"
            "f.action = '/certificates/' + arguments[0]; f.submit();", request_id))
