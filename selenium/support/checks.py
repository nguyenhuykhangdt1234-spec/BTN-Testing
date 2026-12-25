from support import db


def assert_created(page, username):
    assert page.current_path() == "/certificates"
    assert page.codes() == ["CERT_REQUEST_CREATED"]
    assert [row["status"] for row in page.history()] == ["Chờ xử lý"]
    assert [row[2] for row in db.requests_of(username)] == ["pending"]


def assert_rejected(page, username, field, code):
    assert page.codes() == [code]
    assert page.codes_beside(field) == [code]
    assert page.history() == []
    assert db.requests_of(username) == []
