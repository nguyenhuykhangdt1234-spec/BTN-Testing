import os

BASE_URL = os.getenv("BASE_URL", "http://127.0.0.1:8010")
# Web thứ hai, cùng database, để gửi hai request thật sự đồng thời (TC_CE_60).
SECOND_URL = os.getenv("SECOND_URL", "http://127.0.0.1:8011")
DB_NAME = os.getenv("DB_DATABASE", "software_testing_lab_selenium")
PASSWORD = "Lab@12345"  # mật khẩu mẫu trong DatabaseSeeder
