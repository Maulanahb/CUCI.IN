from pathlib import Path
import uuid

from playwright.sync_api import Page, expect
import pytest

from tests.e2e.conftest import BASE_URL, E2eDbFactory

"""
UAT Regression Suite: Remediasi Pembayaran & Operasional Admin (BUG-44, BUG-45, BUG-46, BUG-47)
- BUG-44: Rute pembayaran non-numerik mengembalikan 404 Not Found (bukan 500 TypeError)
- BUG-45: Katalog layanan dashboard admin menampilkan satuan dinamis (/ pcs) & subjudul campuran
- BUG-46: Lookup menampilkan status 'Menunggu Verifikasi' saat bukti pending dan mempertahankan 'DP'
- BUG-47: Laporan admin menolak rentang tanggal terbalik pada tampilan dan ekspor PDF/Excel/CSV
"""


def _unique_e2e_phone(suffix_hex: str) -> str:
    """Bangun nomor HP 12 digit unik (0899XXXXXXXX) dari potongan uuid hex."""
    numeric_tail = str(int(suffix_hex, 16)).zfill(8)[-8:]
    return f"0899{numeric_tail}"


@pytest.mark.payment
def test_bug44_rute_pembayaran_non_numerik_kembalikan_404_bukan_500(
    staff_page: Page,
    admin_page: Page,
):
    """BUG-44: Akses rute pembayaran dengan segmen non-numerik harus mengembalikan 404, bukan 500."""
    staff_verify_resp = staff_page.context.request.get(f"{BASE_URL}/staff/payments/verify")
    assert staff_verify_resp.status == 404, (
        f"Expected 404 for /staff/payments/verify, got {staff_verify_resp.status}"
    )

    admin_verify_resp = admin_page.context.request.get(f"{BASE_URL}/admin/payments/verify")
    assert admin_verify_resp.status == 404, (
        f"Expected 404 for /admin/payments/verify, got {admin_verify_resp.status}"
    )

    staff_alpha_resp = staff_page.context.request.get(f"{BASE_URL}/staff/payments/abc")
    assert staff_alpha_resp.status == 404, (
        f"Expected 404 for /staff/payments/abc, got {staff_alpha_resp.status}"
    )


@pytest.mark.admin
def test_bug45_katalog_dashboard_admin_tampilkan_satuan_dinamis_dan_subjudul_campuran(
    admin_page: Page,
    e2e_db: E2eDbFactory,
):
    """BUG-45: Katalog layanan di /admin/dashboard menampilkan satuan dinamis '/ pcs' tanpa subjudul per kilogram."""
    suffix = uuid.uuid4().hex[:6].upper()
    svc_name = f"E2E Bedcover Satuan {suffix}"
    e2e_db.track_service_name(svc_name)

    e2e_db.create_service(
        name=svc_name,
        price=25000,
        unit="pcs",
        is_active=True,
    )

    admin_page.goto(f"{BASE_URL}/admin/dashboard")

    expect(admin_page.locator("body")).not_to_contain_text("Tarif aktif per kilogram.")
    expect(admin_page.locator("body")).to_contain_text("Tarif dan satuan setiap layanan aktif.")

    service_card = admin_page.locator(
        "div.rounded-xl",
        has=admin_page.locator("h3", has_text=svc_name),
    )
    expect(service_card).to_be_visible()
    expect(service_card).to_contain_text("Rp 25.000")
    expect(service_card).to_contain_text("/ pcs")
    expect(service_card).not_to_contain_text("/ kg")


@pytest.mark.payment
def test_bug46_lookup_tampilkan_menunggu_verifikasi_saat_bukti_pending_dan_pertahankan_dp(
    guest_page: Page,
    e2e_db: E2eDbFactory,
    sample_png_path: Path,
):
    """BUG-46: Lookup tampilkan badge 'Menunggu Verifikasi' untuk bukti pending belum bayar, dan pertahankan 'DP'."""
    # Skenario A: Belum Bayar + Upload Bukti di /lookup -> badge 'Menunggu Verifikasi'
    suffix_a = uuid.uuid4().hex[:6]
    customer_a = e2e_db.create_customer(
        name=f"E2E Lookup Pending {suffix_a.upper()}",
        phone=_unique_e2e_phone(suffix_a),
    )
    e2e_db.track_customer_id(customer_a["customer_id"])

    trx_a = e2e_db.create_transaction(
        customer_id=customer_a["customer_id"],
        weight=3.0,
        total_amount=30000.0,
        status="Diterima",
        payment_mode="unpaid",
    )
    e2e_db.track_transaction_code(trx_a["transaction_code"])

    guest_page.goto(f"{BASE_URL}/lookup")
    guest_page.get_by_label("Masukkan Kode Transaksi / Nomor Nota").fill(trx_a["transaction_code"])
    guest_page.locator("#lookup-phone-last-4").fill(trx_a["customer_phone_last_4"])
    guest_page.get_by_role("button", name="Cek Transaksi").click()

    expect(guest_page.locator("body")).to_contain_text(trx_a["transaction_code"])

    guest_page.get_by_role("button", name="Kirim Bukti Pembayaran").click()
    form_a = guest_page.locator('form[action$="/lookup/payment-proof"]')
    expect(form_a).to_be_visible()
    form_a.locator("#guest-payment-method").select_option("Transfer")
    form_a.locator("#guest-phone-last-4").fill(trx_a["customer_phone_last_4"])
    form_a.locator("#guest-proof-file").set_input_files(str(sample_png_path))
    form_a.locator('button[type="submit"]').click()

    status_row_a = guest_page.locator(
        "div.flex.items-center.justify-between",
        has_text="Status Pembayaran",
    ).first
    expect(status_row_a).to_contain_text("Menunggu Verifikasi")
    expect(guest_page.locator("body")).to_contain_text("Bukti Pembayaran Sedang Diverifikasi")
    expect(guest_page.locator("body")).not_to_contain_text("Belum ada pembayaran tercatat")

    # Skenario B: DP + Upload Bukti Pelunasan Pending di /lookup -> badge tetap 'DP' + banner verifikasi
    suffix_b = uuid.uuid4().hex[:6]
    customer_b = e2e_db.create_customer(
        name=f"E2E Lookup DP {suffix_b.upper()}",
        phone=_unique_e2e_phone(suffix_b),
    )
    e2e_db.track_customer_id(customer_b["customer_id"])

    trx_b = e2e_db.create_transaction(
        customer_id=customer_b["customer_id"],
        weight=5.0,
        total_amount=50000.0,
        status="Diproses",
        payment_mode="dp",
        dp_amount=20000.0,
    )
    e2e_db.track_transaction_code(trx_b["transaction_code"])

    guest_page.goto(
        f"{BASE_URL}/lookup?code={trx_b['transaction_code']}&phone_last_4={trx_b['customer_phone_last_4']}"
    )

    status_row_b_before = guest_page.locator(
        "div.flex.items-center.justify-between",
        has_text="Status Pembayaran",
    ).first
    expect(status_row_b_before).to_contain_text("DP")

    guest_page.get_by_role("button", name="Kirim Bukti Pembayaran").click()
    form_b = guest_page.locator('form[action$="/lookup/payment-proof"]')
    expect(form_b).to_be_visible()
    form_b.locator("#guest-payment-method").select_option("QRIS")
    form_b.locator("#guest-phone-last-4").fill(trx_b["customer_phone_last_4"])
    form_b.locator("#guest-proof-file").set_input_files(str(sample_png_path))
    form_b.locator('button[type="submit"]').click()

    status_row_b_after = guest_page.locator(
        "div.flex.items-center.justify-between",
        has_text="Status Pembayaran",
    ).first
    expect(status_row_b_after).to_contain_text("DP")
    expect(status_row_b_after).not_to_contain_text("Menunggu Verifikasi")
    expect(guest_page.locator("body")).to_contain_text("Bukti Pembayaran Sedang Diverifikasi")


@pytest.mark.admin
def test_bug47_laporan_admin_tolak_rentang_tanggal_terbalik_pada_tampilan_dan_ekspor(
    admin_page: Page,
):
    """BUG-47: Rentang tanggal terbalik ditolak dengan alert validasi, 0 transaksi, dan redirect 302 pada ekspor."""
    inverted_query = "start_date=2026-12-10&end_date=2026-12-01"

    response = admin_page.goto(f"{BASE_URL}/admin/reports?{inverted_query}")
    assert response is not None and response.status == 200

    alert = admin_page.locator('#report-date-error[role="alert"]')
    expect(alert).to_be_visible()
    expect(alert).to_contain_text("Tanggal akhir tidak boleh lebih awal dari tanggal mulai.")

    expect(admin_page.locator("#input_end_date")).to_have_attribute("aria-invalid", "true")
    expect(admin_page.locator("#input_start_date")).to_have_value("2026-12-10")
    expect(admin_page.locator("#input_end_date")).to_have_value("2026-12-01")

    expect(admin_page.locator("body")).to_contain_text("dari total 0 pesanan")
    expect(admin_page.locator("body")).to_contain_text("Tidak ada transaksi ditemukan")
    expect(admin_page.locator("tr[data-detail-row]")).to_have_count(0)

    for export_path in (
        "/admin/reports/export/pdf",
        "/admin/reports/export/excel",
        "/admin/reports/export/csv",
    ):
        export_resp = admin_page.context.request.get(
            f"{BASE_URL}{export_path}?{inverted_query}",
            max_redirects=0,
        )
        assert export_resp.status == 302, (
            f"Expected 302 redirect for {export_path} with inverted dates, got {export_resp.status}"
        )
        location = export_resp.headers.get("location", "")
        assert "/admin/reports" in location, (
            f"Expected redirect location to /admin/reports for {export_path}, got '{location}'"
        )
