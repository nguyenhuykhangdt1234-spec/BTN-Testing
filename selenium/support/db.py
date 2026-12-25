"""Chuẩn bị và kiểm tra dữ liệu qua lệnh mysql. SQL chỉ nhận hằng số từ code test."""
import os
import shutil
import subprocess

from support.config import DB_NAME

MYSQL = os.getenv("MYSQL_BIN") or shutil.which("mysql") or "D:/XAMP/mysql/bin/mysql.exe"


def run(sql):
    if DB_NAME != "software_testing_lab_selenium":
        raise RuntimeError(f"Từ chối chạy: database {DB_NAME!r} không phải database của Bài 2")
    out = subprocess.run(
        [MYSQL, "-h", os.getenv("DB_HOST", "127.0.0.1"), "-P", os.getenv("DB_PORT", "3306"),
         "-u", os.getenv("DB_USERNAME", "root"), "--default-character-set=utf8mb4", "-N", "-B", DB_NAME],
        input=sql, capture_output=True, encoding="utf-8", check=False,
        env={**os.environ, "MYSQL_PWD": os.getenv("DB_PASSWORD", "")},
    )
    if out.returncode:
        raise RuntimeError(out.stderr)
    return [line.split("\t") for line in out.stdout.splitlines()]


def student_id(username):
    return f"(SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.username = '{username}')"


def reset(usernames):
    names = ", ".join(f"'{name}'" for name in usernames)
    ids = ", ".join(student_id(name) for name in usernames)
    run(f"DELETE FROM certificate_requests WHERE student_id IN ({ids});"
        f"UPDATE users SET failed_login_count = 0, locked_until = NULL WHERE username IN ({names});")


def add_request(username, code, kind="enrollment", status="pending", created_at="2026-12-01 08:00:00"):
    """Thêm một yêu cầu có sẵn, trả về id."""
    return run(
        "INSERT INTO certificate_requests (request_code, student_id, certificate_type, purpose, quantity,"
        " contact_email, delivery_method, status, created_at, updated_at)"
        f" VALUES ('{code}', {student_id(username)}, '{kind}', 'employment', 1, '{username}@stl.test',"
        f" 'office', '{status}', '{created_at}', '{created_at}'); SELECT LAST_INSERT_ID();")[0][0]


def requests_of(username):
    """Danh sách [id, loại giấy, trạng thái, nội dung khác] của một sinh viên."""
    return run("SELECT id, certificate_type, status, IFNULL(other_purpose, 'NULL') FROM certificate_requests"
               f" WHERE student_id = {student_id(username)} ORDER BY id;")
