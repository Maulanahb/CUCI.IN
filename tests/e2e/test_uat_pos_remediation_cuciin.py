import re
from urllib.parse import unquote
import uuid

from playwright.sync_api import Page, expect
import pytest

from tests.e2e.conftest import BASE_URL, E2eDbFactory

"""
UAT POS Remediation Regression Suite (BUG-42, BUG-43, BUG-49)
Memverifikasi:
- BUG-42: Catatan tagihan minimum pada struk thermal (58mm/80mm) & tautan WhatsApp hanya tampil saat berlaku.
- BUG-43: Prefill customer_id dari panel pelanggan ke Kasir POS & toleransi parameter tidak valid.
- BUG-49: Tombol Back browser setelah simpan transaksi POS membuka form kosong tanpa memulihkan transaksi lama.
"""


@pytest.mark.pos
def test_bug42_struk_thermal_dan_whatsapp_tampilkan_tagihan_minimum_hanya_saat_berlaku(
    staff_page: Page,
    e2e_db: E2eDbFactory,
):
    """BUG-42: Struk thermal & link WhatsApp tampilkan tagihan minimum hanya saat berat < minimum_order."""
    suffix = uuid.uuid4().hex[:6].upper()
    customer = e2e_db.create_customer(name=f"E2E Bug42 Cust {suffix}")
    service = e2e_db.create_service(
        name=f"E2E Bug42 MinKg {suffix}",
        price=10000,
        minimum_order=2.0,
        unit="kg",
    )

    # Cegah dialog print native browser memblokir interaksi halaman struk.
    staff_page.add_init_script("window.print = () => {};")

    # Transaksi 1: berat 1.0 kg < minimum 2.0 kg -> ditagih 20.000 (minimum berlaku)
    trx_min = e2e_db.create_transaction(
        customer_id=customer["customer_id"],
        service_id=service["service_id"],
        weight=1.0,
        total_amount=20000.0,
    )

    staff_page.goto(f"{BASE_URL}/staff/transactions/{trx_min['transaction_id']}/print")
    receipt = staff_page.locator("#receipt")
    expect(receipt).to_be_visible()
    expect(receipt).to_contain_text("Tagihan min. 2,00 kg")

    # Pastikan tetap tampil pada mode 58mm dan 80mm
    staff_page.locator('button[data-size="58mm"]').click()
    expect(receipt).to_have_class(re.compile(r"paper-58mm"))
    expect(receipt).to_contain_text("Tagihan min. 2,00 kg")

    staff_page.locator('button[data-size="80mm"]').click()
    expect(receipt).to_have_class(re.compile(r"paper-80mm"))
    expect(receipt).to_contain_text("Tagihan min. 2,00 kg")

    wa_link_min = staff_page.locator('a[href*="wa.me"]').first
    expect(wa_link_min).to_be_visible()
    wa_href_min = wa_link_min.get_attribute("href")
    assert wa_href_min is not None
    decoded_wa_min = unquote(wa_href_min)
    assert "min. 2,00 kg" in decoded_wa_min

    # Transaksi 2: berat 3.0 kg >= minimum 2.0 kg -> ditagih 30.000 (minimum tidak berlaku)
    trx_normal = e2e_db.create_transaction(
        customer_id=customer["customer_id"],
        service_id=service["service_id"],
        weight=3.0,
        total_amount=30000.0,
    )

    staff_page.goto(f"{BASE_URL}/staff/transactions/{trx_normal['transaction_id']}/print")
    expect(receipt).to_be_visible()
    expect(receipt).not_to_contain_text("Tagihan min.")

    wa_link_normal = staff_page.locator('a[href*="wa.me"]').first
    expect(wa_link_normal).to_be_visible()
    wa_href_normal = wa_link_normal.get_attribute("href")
    assert wa_href_normal is not None
    decoded_wa_normal = unquote(wa_href_normal)
    assert "min. " not in decoded_wa_normal.lower()
    assert "tagihan minimum" not in decoded_wa_normal.lower()


@pytest.mark.pos
def test_bug43_prefill_customer_id_dari_panel_pelanggan_ke_kasir_pos(
    staff_page: Page,
    e2e_db: E2eDbFactory,
):
    """BUG-43: Tautan Kasir POS di detail pelanggan memprefill pelanggan; parameter invalid aman kosong."""
    suffix = uuid.uuid4().hex[:6].upper()
    customer = e2e_db.create_customer(name=f"E2E Bug43 Prefill {suffix}")

    staff_page.goto(f"{BASE_URL}/staff/customers")
    staff_page.locator('input[name="q"]').fill(customer["name"])
    staff_page.get_by_role("button", name="Cari").click()

    detail_link = staff_page.locator("a[data-detail-link]", has_text=customer["name"]).first
    expect(detail_link).to_be_visible()
    detail_link.click()

    pos_link = staff_page.locator(
        f'a[href*="/staff/transactions/create"][href*="customer_id={customer["customer_id"]}"]'
    ).first
    expect(pos_link).to_be_visible()
    pos_link.click()

    expect(staff_page).to_have_url(
        f"{BASE_URL}/staff/transactions/create?customer_id={customer['customer_id']}"
    )
    expect(staff_page.locator("#customer_id")).to_have_value(str(customer["customer_id"]))
    expect(staff_page.locator("#customer-search")).to_have_value(
        re.compile(re.escape(customer["name"]))
    )

    # Uji query parameter tidak valid / tidak ditemukan: halaman tetap 200 dan #customer_id kosong
    for invalid_param in ("999999", "abc"):
        response = staff_page.goto(f"{BASE_URL}/staff/transactions/create?customer_id={invalid_param}")
        assert response is not None and response.status == 200
        expect(staff_page.locator("#customer_id")).to_have_value("")
        expect(staff_page.locator("#customer-search")).to_have_value("")


@pytest.mark.pos
def test_bug49_tombol_back_browser_setelah_simpan_pos_buka_form_kosong(
    staff_page: Page,
    e2e_db: E2eDbFactory,
    active_services: list[dict],
):
    """BUG-49: Setelah simpan nota POS lalu klik Back browser, form POS terbuka dalam kondisi kosong."""
    assert len(active_services) >= 1, "Minimal dibutuhkan 1 layanan aktif untuk uji POS."
    suffix = uuid.uuid4().hex[:6].upper()
    customer = e2e_db.create_customer(name=f"E2E Bug49 Back {suffix}")
    svc = active_services[0]

    staff_page.goto(f"{BASE_URL}/staff/transactions/create")

    search = staff_page.get_by_role("combobox", name="Data Pelanggan")
    search.fill(customer["phone"])
    staff_page.get_by_role(
        "option", name=f"{customer['name']} ({customer['phone']})", exact=True
    ).click()
    expect(staff_page.locator("#customer_id")).to_have_value(str(customer["customer_id"]))

    staff_page.get_by_role("button", name=f"Tambah {svc['name']} ke nota").click()
    weight_input = staff_page.locator('input[name="items[0][weight]"]')
    weight_input.fill("2")
    weight_input.blur()

    # Simpan dengan mode default (Bayar Nanti)
    staff_page.locator("#btn-submit-transaction").click()
    expect(staff_page).to_have_url(
        re.compile(rf"^{re.escape(BASE_URL)}/staff/transactions/\d+$")
    )

    trx_code = staff_page.locator("p.font-mono.tabular-nums").first.inner_text().strip()
    assert trx_code.startswith("TRX-")
    e2e_db.track_transaction_code(trx_code)

    # Klik tombol Back browser -> kembali ke /staff/transactions/create dengan form kosong
    staff_page.go_back()
    expect(staff_page).to_have_url(f"{BASE_URL}/staff/transactions/create")
    expect(staff_page.locator("#customer_id")).to_have_value("")
    expect(staff_page.locator("#customer-search")).to_have_value("")
    expect(staff_page.locator("#customer-preview-card")).to_be_hidden()
    expect(staff_page.locator("[data-pos-quantity]")).to_have_count(0)
