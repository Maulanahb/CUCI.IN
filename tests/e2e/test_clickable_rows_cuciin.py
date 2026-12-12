import pytest
from playwright.sync_api import expect

from tests.e2e.conftest import BASE_URL


@pytest.fixture(params=["staff", "admin"])
def actor(request):
    return request.getfixturevalue(f"{request.param}_page"), request.param


@pytest.fixture(params=[1440, 390])
def width(request):
    return request.param


def open_list(page, width, path):
    page.set_viewport_size({"width": width, "height": 844})
    page.set_default_timeout(3500)
    page.goto(f"{BASE_URL}/{path}")


def check_row(page, link, target, url):
    listing = page.url
    expect(link).to_have_attribute("href", url)
    target.click()
    expect(page).to_have_url(url, timeout=2000)
    page.goto(listing)
    row = page.locator("[data-detail-row]:visible").filter(has=link)
    row.hover()
    expect(row).to_have_css("cursor", "pointer")
    expect(row).not_to_have_css("background-color", "rgba(0, 0, 0, 0)")
    with page.context.expect_page(timeout=6000) as popup:
        link.click(modifiers=["ControlOrMeta"])
    expect(popup.value).to_have_url(url)
    popup.value.close()
    requests = []
    page.on("request", lambda r: requests.append(r.url) if r.is_navigation_request() else None)
    link.press("Enter")
    expect(page).to_have_url(url)
    assert requests.count(url) == 1


def test_complaints_row(actor, width, e2e_db):
    page, role = actor
    tx = e2e_db.create_transaction()
    subject = f"Noda {tx['transaction_code']}"
    ticket = e2e_db.create_complaint(tx["transaction_id"], subject=subject)
    open_list(page, width, f"{role}/complaints")
    link = page.get_by_role("link").filter(has_text=ticket["complaint_code"])
    target = page.get_by_text(subject, exact=True).filter(visible=True)
    target.evaluate("""el => {
        window.getSelection().selectAllChildren(el)
        el.click()
    }""")
    expect(page).to_have_url(f"{BASE_URL}/{role}/complaints")
    page.evaluate("window.getSelection().removeAllRanges()")
    check_row(page, link, target, f"{BASE_URL}/{role}/complaints/{ticket['complaint_id']}")


def test_payments_row(actor, width, e2e_db):
    page, role = actor
    tx = e2e_db.create_transaction(payment_mode="pending_proof")
    open_list(page, width, f"{role}/payments")
    link = page.get_by_role("link").filter(has_text=tx["transaction_code"])
    amount = page.locator("span.tabular-nums:visible").filter(has_text="Rp").first
    check_row(page, link, amount, f"{BASE_URL}/{role}/payments/{tx['payment_id']}")


def test_reports_row(admin_page, width, e2e_db):
    tx = e2e_db.create_transaction(payment_mode="paid")
    open_list(admin_page, width, "admin/reports")
    link = admin_page.get_by_role("link").filter(has_text=tx["transaction_code"])
    expect(admin_page.locator("tr[data-detail-row]:not(:has(a[href*='/transactions/']))")).to_have_count(0)
    target = admin_page.get_by_text(tx["customer_name"], exact=True).filter(visible=True).first
    check_row(admin_page, link, target, f"{BASE_URL}/admin/transactions/{tx['transaction_id']}")
