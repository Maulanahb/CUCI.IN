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
    page.set_viewport_size({"width": width, "height": 900 if width == 1440 else 844})
    page.set_default_timeout(3500)
    page.goto(f"{BASE_URL}/{path}")


def visible_row(page, link):
    return page.locator("[data-detail-row]:visible").filter(has=link)


def check_row(page, link, target, url):
    listing = page.url
    expect(link).to_have_attribute("href", url)
    requests = []
    page.on("request", lambda r: requests.append(r.url) if r.is_navigation_request() else None)
    target.click()
    assert requests.count(url) == 1
    expect(page).to_have_url(url, timeout=2000)
    page.goto(listing)
    row = visible_row(page, link)
    link.click()
    expect(page).to_have_url(url)
    assert requests.count(url) == 2
    page.goto(listing)
    row.hover()
    expect(row).to_have_css("cursor", "pointer")
    expect(row).not_to_have_css("background-color", "rgba(0, 0, 0, 0)")
    with page.context.expect_page(timeout=6000) as popup:
        link.click(modifiers=["ControlOrMeta"])
    expect(popup.value).to_have_url(url)
    popup.value.close()
    requests.clear()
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
    amount = visible_row(page, link).locator("span.tabular-nums:not(:has(span))").filter(has_text="Rp")
    check_row(page, link, amount, f"{BASE_URL}/{role}/payments/{tx['payment_id']}")


def test_reports_row(admin_page, width, e2e_db):
    tx = e2e_db.create_transaction(payment_mode="paid")
    open_list(admin_page, width, "admin/reports")
    link = admin_page.get_by_role("link").filter(has_text=tx["transaction_code"])
    expect(admin_page.locator("tr[data-detail-row]:not(:has(a[href*='/transactions/']))")).to_have_count(0)
    target = visible_row(admin_page, link).get_by_text(tx["customer_name"], exact=True)
    check_row(admin_page, link, target, f"{BASE_URL}/admin/transactions/{tx['transaction_id']}")


def test_customers_row(actor, width, e2e_db):
    page, role = actor
    name = "E2E Row Target"
    customer = e2e_db.create_customer(name=name)
    number = 2 if role == "staff" and width == 1440 else 1
    if number == 2:
        for index in range(10):
            e2e_db.create_customer(name=f"E2E Row Other {index}")
    open_list(page, width, f"{role}/customers?q=Row&page={number}")
    listing = page.url
    title = page.locator("#customer-panel-title")
    link = page.get_by_role("link", name=name, exact=True)
    row = visible_row(page, link)
    edit = row.get_by_role("button", name="Edit", exact=True)
    area = edit.locator("xpath=../..")
    area.click(position={"x": 2, "y": 3})
    expect(title).to_be_visible()
    expect(title).to_have_text(name)
    page.goto(listing)
    if width == 1440:
        row.locator("td").nth(1).click(position={"x": 2, "y": 3})
        expect(title).to_be_visible()
        page.goto(listing)
    row.hover()
    expect(row).to_have_css("cursor", "pointer")
    expect(row).not_to_have_css("background-color", "rgba(0, 0, 0, 0)")
    with page.context.expect_page() as popup:
        link.click(modifiers=["ControlOrMeta"])
    expect(popup.value.locator("#customer-panel-title")).to_have_text(name)
    expect(popup.value.locator("#customer-panel-title")).to_be_visible()
    assert f"customer_id={customer['customer_id']}" in popup.value.url
    popup.value.close()
    expect(title).to_be_hidden()
    link.press("Enter")
    expect(title).to_be_visible()
    expect(page).to_have_url(listing)
    page.goto(listing)
    edit.locator("svg").click()
    expect(page.get_by_role("heading", name="Edit Data Pelanggan")).to_be_visible()
    expect(title).to_be_hidden()
    page.goto(listing)
    row.get_by_role("button", name="Hapus", exact=True).click()
    page.get_by_role("button", name="Batal", exact=True).click()
    expect(title).to_be_hidden()
    page.context.route("https://wa.me/**", lambda route: route.fulfill(body="WhatsApp"))
    with page.context.expect_page() as chat:
        row.locator('a[href*="wa.me"]').click()
    chat.value.close()
    expect(title).to_be_hidden()
    expect(page).to_have_url(listing)


def test_transactions_row(actor, width, e2e_db):
    page, role = actor
    tx = e2e_db.create_transaction()
    code = tx["transaction_code"]
    detail = f"{BASE_URL}/{role}/transactions/{tx['transaction_id']}"
    open_list(page, width, f"{role}/transactions")
    listing = page.url
    link = page.get_by_role("link").filter(has_text=code)
    row = visible_row(page, link)
    receipt = page.get_by_role("link", name=f"Cetak struk {code}", exact=True)
    if width == 1440:
        checkbox = page.get_by_role("checkbox", name=f"Pilih transaksi {code}")
        checkbox.check()
        expect(checkbox).to_be_checked()
        checkbox.uncheck()
        page.context.route("https://wa.me/**", lambda route: route.fulfill(body="WhatsApp"))
        with page.context.expect_page() as chat:
            row.locator('a[href*="wa.me"]').click()
        chat.value.close()
        expect(page).to_have_url(listing)
    with page.context.expect_page() as popup:
        receipt.locator("svg").click()
    expect(popup.value).to_have_url(f"{detail}/print")
    popup.value.close()
    expect(page).to_have_url(listing)
    area = receipt.locator("xpath=.." if width == 1440 else "xpath=../..")
    area.click(position={"x": 2, "y": 3})
    expect(page).to_have_url(detail)
    page.goto(listing)
    target = row.get_by_text(tx["customer_name"], exact=True)
    check_row(page, link, target, detail)
