import re
import time
import uuid

from playwright.sync_api import Page, expect
import pytest

from tests.e2e.conftest import BASE_URL, E2eDbFactory

"""
ALUR 5 & 6: Kasir POS Checkout, Quick-Add Pelanggan, Idempotency Button, & Struk Thermal
Mencakup TC-POS-001, TC-POS-002, TC-POS-003, TC-POS-004.
"""


@pytest.mark.pos
def test_pos_search_matches_local_and_international_phone_formats(
    staff_page: Page, e2e_db: E2eDbFactory,
):
    suffix = uuid.uuid4().int % 100000000
    legacy_phone = f"0817{suffix:08d}"
    local_phone = f"0818628{suffix % 100000:05d}"
    name = f"E2E Budi {suffix}"
    legacy = e2e_db.create_customer(name=name, phone=f"+62{legacy_phone[1:]}")
    local = e2e_db.create_customer(name=name, phone=local_phone)

    staff_page.goto(f"{BASE_URL}/staff/transactions/create")
    search = staff_page.get_by_role("combobox", name="Data Pelanggan")

    for query, customer, expected in [
        (legacy_phone[:-1], legacy, legacy_phone),
        (f"+62{legacy_phone[1:-1]}", legacy, legacy_phone),
        (f"62{local_phone[1:]}", local, local_phone),
        (local_phone[4:], local, local_phone),
    ]:
        search.fill(query)
        staff_page.get_by_role("option", name=f"{name} ({expected})", exact=True).click()
        expect(staff_page.locator("#customer_id")).to_have_value(str(customer["customer_id"]))
        expect(search).to_have_value(f"{name} ({expected})")


@pytest.mark.smoke
@pytest.mark.pos
def test_pos_checkout_multi_item_bayar_dp_dan_cetak_struk_thermal(
    staff_page: Page,
    e2e_db: E2eDbFactory,
    active_services: list[dict],
):
    """Alur POS penuh: quick-add pelanggan, pilih 2 layanan, bayar DP, redirect detail, & cetak struk QR."""
    assert len(active_services) >= 2, "Minimal dibutuhkan 2 layanan aktif untuk uji POS multi-item."
    svc_first = active_services[0]
    svc_second = active_services[1]

    suffix = uuid.uuid4().hex[:6].upper()
    quick_name = f"E2E Quick {suffix}"
    quick_phone = f"0899{str(int(time.time()))[-8:]}"

    staff_page.goto(f"{BASE_URL}/staff/transactions/create")
    expect(
        staff_page.get_by_role("heading", name="Kasir POS — Transaksi Baru")
    ).to_be_visible()

    # 1. Uji Quick-Add Pelanggan lewat drawer #modal-quick-customer
    staff_page.locator("#btn-open-quick-customer").click()
    expect(staff_page.locator("#form-quick-customer")).to_be_visible()
    staff_page.locator("#quick_customer_name").fill(quick_name)
    staff_page.locator("#quick_customer_phone").fill(quick_phone)
    staff_page.locator("#quick_customer_address").fill("Jl. Pos Merdeka No. 12")
    staff_page.locator("#btn-save-quick-customer").click()

    # Tunggu preview dan kolom pelanggan terisi
    preview_card = staff_page.locator("#customer-preview-card")
    expect(preview_card).to_be_visible()
    expect(preview_card).to_contain_text(quick_name)
    expect(staff_page.get_by_role("combobox", name="Data Pelanggan")).to_have_value(
        f"{quick_name} ({quick_phone})"
    )
    selected_customer_id = staff_page.locator("#customer_id").input_value()
    assert selected_customer_id.isdigit()
    e2e_db.track_customer_id(int(selected_customer_id))

    # 2. Pilih layanan pertama di Item #1 (berat 3 kg) lalu uji Tambah Baris untuk layanan kedua (berat 2 kg)
    staff_page.locator('select[name="items[0][service_id]"]').select_option(str(svc_first["id"]))
    staff_page.locator('input[name="items[0][weight]"]').fill("3")

    staff_page.get_by_role("button", name="Tambah Baris").click()
    staff_page.locator('select[name="items[1][service_id]"]').select_option(str(svc_second["id"]))
    staff_page.locator('input[name="items[1][weight]"]').fill("2")

    # 3. Uji pencarian katalog cepat: klik layanan pertama menaikkan berat Item #1 (3 -> 4.00 kg)
    search_box = staff_page.locator("#service-search-input")
    search_box.fill(svc_first["name"])
    staff_page.get_by_role("button", name=f"Tambah {svc_first['name']} ke nota").click()
    expect(staff_page.locator('input[name="items[0][weight]"]')).to_have_value("4.00")
    search_box.fill("")

    # 4. Pilih pembayaran DP Tunai sebesar Rp 10.000
    staff_page.get_by_role("button", name="Bayar DP").click()
    staff_page.locator("#payment_amount").fill("10000")

    # Submit nota POS dan pastikan redirect ke detail transaksi
    staff_page.locator("#btn-submit-transaction").click()
    expect(staff_page).to_have_url(re.compile(rf"^{re.escape(BASE_URL)}/staff/transactions/\d+$"))

    expect(staff_page.locator("body")).to_contain_text("Transaksi berhasil disimpan")
    expect(staff_page.locator("body")).to_contain_text(quick_name)
    expect(staff_page.locator("body")).to_contain_text("DP")

    trx_code = staff_page.locator("p.font-mono.tabular-nums").first.inner_text().strip()
    assert trx_code.startswith("TRX-")
    e2e_db.track_transaction_code(trx_code)

    # 5. Verifikasi halaman struk thermal (Code128 barcode & QR code SVG)
    print_href = staff_page.locator("#btn-print-receipt").get_attribute("href")
    assert print_href is not None
    # Cegah dialog print native browser memblokir interaksi klik pada mode --headed
    staff_page.add_init_script("window.print = () => {};")
    staff_page.goto(print_href)

    receipt = staff_page.locator("#receipt")
    expect(receipt).to_be_visible()
    expect(receipt).to_contain_text("CUCI.IN LAUNDRY")
    expect(receipt).to_contain_text(trx_code)
    expect(receipt).to_contain_text(quick_name)
    expect(receipt).to_contain_text(svc_first["name"])
    expect(receipt).to_contain_text(svc_second["name"])
    expect(receipt.locator(".barcode-section svg")).to_be_visible()
    expect(receipt.locator(".qr-section svg")).to_be_visible()

    # Uji toggle ukuran kertas thermal 58mm vs 80mm
    staff_page.locator('button[data-size="58mm"]').click()
    expect(receipt).to_have_class(re.compile(r"paper-58mm"))


@pytest.mark.pos
def test_pos_bayar_nanti_simpan_nota_belum_bayar_dan_persisten(
    staff_page: Page,
    e2e_db: E2eDbFactory,
    active_services: list[dict],
):
    """Alur POS Bayar Nanti: menghasilkan status cucian Diterima & status pembayaran Belum Bayar."""
    name = f"E2E Budi Santoso {uuid.uuid4().hex[:6]}"
    customer = e2e_db.create_customer(name=name)
    other_customer = e2e_db.create_customer(name=name)
    svc = active_services[0]

    staff_page.goto(f"{BASE_URL}/staff/transactions")
    staff_page.get_by_role("link", name="Kasir POS", exact=True).click()
    search = staff_page.get_by_role("combobox", name="Data Pelanggan")
    expect(search).to_have_attribute("placeholder", "Cari nama atau nomor HP")
    search.click()
    expect(staff_page.get_by_role("option", name=f"{name} ({customer['phone']})")).to_be_visible()
    staff_page.get_by_role("link", name="Kelola Transaksi", exact=True).click()
    staff_page.get_by_role("link", name="Kasir POS", exact=True).click()
    search.fill(f"  {name.upper()}  ")
    expect(staff_page.locator("#customer-search-options").get_by_role("option")).to_have_count(2)
    expect(staff_page.get_by_role("option", name=f"{name} ({other_customer['phone']})")).to_be_visible()

    search.fill("Nama yang tidak cocok")
    expect(staff_page.get_by_text("Tidak ada pelanggan yang cocok")).to_be_visible()
    search.press("Escape")
    expect(staff_page.get_by_text("Tidak ada pelanggan yang cocok")).to_be_hidden()
    search.fill("")
    expect(staff_page.get_by_role("option", name=f"{name} ({other_customer['phone']})")).to_be_visible()

    search.fill(customer["phone"])
    search.press("ArrowDown")
    search.press("Enter")
    customer_id = staff_page.locator("#customer_id")
    expect(customer_id).to_have_value(str(customer["customer_id"]))
    expect(staff_page.locator("#customer-preview-card")).to_contain_text(customer["phone"])

    staff_page.get_by_role("button", name="Ganti pelanggan terpilih").click()
    expect(search).to_be_focused()
    expect(search).to_have_value("")
    expect(customer_id).to_have_value("")
    search.fill(customer["phone"])
    staff_page.get_by_role("option", name=f"{name} ({customer['phone']})").click()

    # Lewati validasi browser untuk memastikan pilihan pulih setelah validasi server menolak item kosong.
    with staff_page.expect_navigation(url=f"{BASE_URL}/staff/transactions/create"):
        staff_page.locator("#transaction-form").evaluate("(form) => form.submit()")
    expect(search).to_have_value(f"{name} ({customer['phone']})")
    expect(customer_id).to_have_value(str(customer["customer_id"]))
    expect(staff_page.locator("#customer-preview-card")).to_be_visible()

    staff_page.locator('select[name="items[0][service_id]"]').select_option(str(svc["id"]))
    staff_page.locator('input[name="items[0][weight]"]').fill("4")
    search.fill(name)
    expect(customer_id).to_have_value("")
    expect(staff_page.locator("#customer-preview-card")).to_be_hidden()
    staff_page.locator("#btn-submit-transaction").click()
    assert search.evaluate("(input) => input.validationMessage") == "Pilih pelanggan dari daftar"
    expect(staff_page).to_have_url(f"{BASE_URL}/staff/transactions/create")
    search.fill(customer["phone"])
    staff_page.get_by_role("option", name=f"{name} ({customer['phone']})").click()

    # Mode default adalah 'Bayar Nanti'; pastikan hidden idempotency_key UUID terisi
    idemp_key = staff_page.locator('input[name="idempotency_key"]').input_value()
    assert len(idemp_key) >= 32

    staff_page.locator("#btn-submit-transaction").click()
    expect(staff_page).to_have_url(re.compile(rf"^{re.escape(BASE_URL)}/staff/transactions/\d+$"))

    expect(staff_page.locator("body")).to_contain_text("Diterima")
    expect(staff_page.locator("body")).to_contain_text("Belum Bayar")
    trx_code = staff_page.locator("p.font-mono.tabular-nums").first.inner_text().strip()
    e2e_db.track_transaction_code(trx_code)

    # Lapisan 2: Reload halaman detail untuk verifikasi persistensi
    staff_page.reload()
    expect(staff_page.locator("body")).to_contain_text(customer["name"])
    expect(staff_page.locator("body")).to_contain_text(customer["phone"])
    expect(staff_page.locator("body")).to_contain_text("Belum Bayar")

@pytest.mark.pos
def test_pos_quantity_uat(staff_page: Page, e2e_db: E2eDbFactory):
    suffix = uuid.uuid4().hex[:6]
    for unit in ("kg", "pcs"):
        e2e_db.create_service(name=f"UAT {unit} {suffix}", unit=unit, price=10000)
    staff_page.goto(f"{BASE_URL}/staff/transactions/create")
    staff_page.get_by_role("button", name=f"Tambah UAT kg {suffix} ke nota").click()
    kg = staff_page.locator("[data-pos-quantity]").first
    for raw in ("2,5", "2.5"):
        kg.fill(raw)
        kg.blur()
        expect(kg).to_have_value("2,50")
        expect(staff_page.get_by_text(re.compile(r"Rp\s*25\.000")).first).to_be_visible()
    kg.fill("2,345")
    kg.press("Control+Enter")
    expect(staff_page.locator("#quantity-error-0")).to_have_text("Kuantitas maksimal dua angka desimal.")
    for raw in ("", "-1", "0"):
        kg.fill(raw)
        kg.blur()
        expect(staff_page.locator("#quantity-error-0")).to_be_visible()
        expect(staff_page.get_by_role("button", name=re.compile("Kurangi 0,5", re.I))).to_be_disabled()
    staff_page.get_by_role("button", name=re.compile("Tambah 0,5", re.I)).click()
    expect(kg).to_have_value("0,50")
    staff_page.get_by_role("button", name=f"Tambah UAT pcs {suffix} ke nota").click()
    pcs = staff_page.locator("[data-pos-quantity]").nth(1)
    pcs.fill("1,50")
    pcs.blur()
    expect(staff_page.locator("#quantity-error-1")).to_have_text("Kuantitas Pcs harus bilangan bulat.")
    pcs.fill("1")
    staff_page.get_by_role("button", name="Tambah 1 Pcs", exact=True).click()
    expect(pcs).to_have_value("2")


@pytest.mark.parametrize("role", ["staff", "admin"])
def test_receipt_return_to_detail(role, request, e2e_db: E2eDbFactory):
    page = request.getfixturevalue(f"{role}_page")
    transaction = e2e_db.create_transaction()
    detail = f"{BASE_URL}/{role}/transactions/{transaction['transaction_id']}"
    page.goto(detail)
    with page.expect_popup(timeout=5000) as popup:
        page.locator("#btn-print-receipt").click(timeout=5000)
    for receipt in (popup.value, page):
        if receipt == page:
            receipt.goto(f"{detail}/print")
        expect(receipt).to_have_url(f"{detail}/print")
        receipt.get_by_role("link", name="Kembali", exact=True).click(timeout=5000)
        expect(receipt).to_have_url(detail)
        expect(receipt.locator("#btn-print-receipt")).to_be_visible()
