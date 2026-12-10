from playwright.sync_api import BrowserContext, expect
import pytest

from tests.e2e.conftest import BASE_URL, E2eDbFactory

"""
ALUR RESPONSIF MOBILE & TABLET MATRIX (TC-MOB-001)
Mencakup 360x800, 375x812, 430x932, dan 768x1024 lintas peran. Ditempatkan terpisah agar
jendela throttle:lookup pada test_landing_and_lookup_cuciin tidak bertumpuk dalam 60 detik.
"""


@pytest.mark.mobile
@pytest.mark.parametrize(
    "viewport",
    [
        {"width": 360, "height": 800},
        {"width": 375, "height": 812},
        {"width": 430, "height": 932},
        {"width": 768, "height": 1024},
    ],
)
def test_responsive_mobile_matrix_lintas_halaman_tanpa_overflow(
    new_context,
    e2e_db: E2eDbFactory,
    admin_storage_state: dict,
    staff_storage_state: dict,
    customer_storage_state: dict,
    viewport: dict,
):
    """Matrix viewport 360px/375px/430px/768px bebas horizontal overflow dan heading/kontrol utama utuh (TC-MOB-001)."""
    customer = e2e_db.create_customer(name="E2E Pelanggan Mobile", phone="089988776655")
    trx = e2e_db.create_transaction(
        customer_id=customer["customer_id"],
        weight=2.5,
        total_amount=25000.0,
        status="Diproses",
        payment_mode="unpaid",
    )

    guest_ctx: BrowserContext = new_context(viewport=viewport)
    customer_ctx: BrowserContext = new_context(viewport=viewport, storage_state=customer_storage_state)
    staff_ctx: BrowserContext = new_context(viewport=viewport, storage_state=staff_storage_state)
    admin_ctx: BrowserContext = new_context(viewport=viewport, storage_state=admin_storage_state)

    guest_paths = [
        "/",
        f"/lookup?code={trx['transaction_code']}&phone_last_4={trx['customer_phone_last_4']}",
        "/login",
    ]
    if viewport["width"] in (360, 375):
        guest_paths.insert(1, "/lookup")

    routes_by_context = [
        ("guest", guest_ctx.new_page(), guest_paths),
        ("customer", customer_ctx.new_page(), ["/customer/dashboard"]),
        ("staff", staff_ctx.new_page(), ["/staff/transactions/create", "/staff/transactions"]),
        ("admin", admin_ctx.new_page(), ["/admin/dashboard", "/admin/users"]),
    ]

    overflow_script = """() => {
        const vw = window.innerWidth;
        const sw = document.documentElement.scrollWidth;
        if (sw <= vw + 1) return { ok: true, vw, sw, offenders: [] };
        const offenders = [];
        for (const el of document.querySelectorAll('body *')) {
            const rect = el.getBoundingClientRect();
            if (rect.width > 0 && rect.height > 0 && rect.right > vw + 1) {
                const style = getComputedStyle(el);
                if (style.position === 'fixed') continue;
                offenders.push({
                    tag: el.tagName.toLowerCase(),
                    id: el.id || null,
                    cls: typeof el.className === 'string' ? el.className.split(/\\s+/).slice(0, 4).join('.') : '',
                    right: Math.round(rect.right),
                    left: Math.round(rect.left),
                });
                if (offenders.length >= 5) break;
            }
        }
        return { ok: false, vw, sw, offenders };
    }"""

    for role_name, page, paths in routes_by_context:
        for path in paths:
            resp = page.goto(f"{BASE_URL}{path}")
            assert resp is not None and resp.status == 200, f"[{role_name}] {path} gagal dimuat: {resp.status if resp else None}"
            if role_name != "guest":
                assert "/login" not in page.url, f"[{role_name}] {path} ter-redirect ke {page.url} (sesi tidak aktif)"

            heading = page.locator("h1:visible").first
            expect(heading).to_be_visible()
            heading_box = heading.bounding_box()
            assert heading_box is not None, f"[{role_name}] {path} tidak memiliki bounding box h1."
            assert heading_box["x"] >= -1 and (heading_box["x"] + heading_box["width"]) <= viewport["width"] + 2, (
                f"[{role_name}] {path} heading h1 keluar batas viewport {viewport['width']}px: {heading_box}"
            )

            submit_or_header_btn = page.locator("main button:visible, main a[href]:visible").first
            if submit_or_header_btn.count() > 0:
                btn_box = submit_or_header_btn.bounding_box()
                assert btn_box is not None
                assert btn_box["x"] >= -1 and (btn_box["x"] + btn_box["width"]) <= viewport["width"] + 2, (
                    f"[{role_name}] {path} kontrol primer keluar viewport {viewport['width']}px: {btn_box}"
                )

            overflow = page.evaluate(overflow_script)
            assert overflow["ok"], (
                f"[{role_name}] {path} horizontal overflow di {viewport['width']}px: "
                f"scrollWidth={overflow['sw']} > innerWidth={overflow['vw']}, offenders={overflow['offenders']}"
            )
