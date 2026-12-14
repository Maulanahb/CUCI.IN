import random
import re
import time
import urllib.parse
import uuid

from playwright.sync_api import BrowserContext, Page, expect
import pytest

from tests.e2e.conftest import BASE_URL, DEFAULT_VIEWPORT, E2eDbFactory

"""
UAT REGRESSION SUITE: Remediasi BUG-48 & BUG-50 (U-13)
- BUG-48: Scroll lock latar belakang pada slide-over drawer detail transaksi customer (desktop & mobile).
- BUG-50: Diagnosis validasi nomor HP pada registrasi & form pelanggan kasir, isolasi riwayat walk-in,
          penolakan duplikasi lintas format (+62 vs 08), serta dukungan nomor 14 digit berpemisah (21 karakter).
"""


def _unique_12_digit_phone() -> str:
    """Bangkitkan nomor HP lokal 12 digit unik berawalan 0812."""
    return f"0812{random.randint(10000000, 99999999)}"


def _unique_14_digit_formatted_phone() -> tuple[str, str]:
    """Bangkitkan nomor 14 digit unik dalam format berpemisah 21 karakter (+62 (812) XXXX-XXXXXX) dan lokal 0812..."""
    part1 = f"{random.randint(1000, 9999)}"
    part2 = f"{random.randint(100000, 999999)}"
    formatted = f"+62 (812) {part1}-{part2}"
    local = f"0812{part1}{part2}"
    return formatted, local


@pytest.mark.mobile
def test_bug48_drawer_detail_transaksi_customer_kunci_scroll_latar_desktop_dan_mobile(
    make_logged_in_page,
    e2e_db: E2eDbFactory,
):
    """BUG-48: Drawer detail transaksi customer mengunci scroll body di desktop (1280x800) dan mobile (390x844)."""
    suffix = uuid.uuid4().hex[:6]
    page, user = make_logged_in_page("customer", name=f"E2E Bug48 {suffix}")

    transactions = [
        e2e_db.create_transaction(
            customer_id=user["customer_id"],
            weight=3.0 + (idx * 0.5),
            total_amount=30000.0 + (idx * 5000.0),
            status="Diproses",
            payment_mode="unpaid",
        )
        for idx in range(8)
    ]
    target_trx_code = transactions[-1]["transaction_code"]

    viewports = [
        ("desktop", {"width": 1280, "height": 800}, "button"),
        ("mobile", {"width": 390, "height": 844}, "escape"),
    ]

    for label, viewport, close_mode in viewports:
        page.set_viewport_size(viewport)
        page.goto(f"{BASE_URL}/customer/transactions?selected={target_trx_code}")

        drawer = page.locator('[role="dialog"]').first
        expect(drawer).to_be_visible()

        page.wait_for_function("() => document.body.classList.contains('overflow-hidden')")
        assert page.evaluate("() => document.body.classList.contains('overflow-hidden')") is True, (
            f"[{label}] body harus memiliki class overflow-hidden saat drawer terbuka."
        )

        sheet_body = drawer.locator("[data-sheet-body]")
        expect(sheet_body).to_be_visible()

        sheet_box = sheet_body.bounding_box()
        assert sheet_box is not None, f"[{label}] Bounding box [data-sheet-body] tidak ditemukan."

        page.mouse.move(
            sheet_box["x"] + (sheet_box["width"] / 2),
            sheet_box["y"] + (sheet_box["height"] / 2),
        )
        page.mouse.wheel(0, 400)
        page.wait_for_function(
            "() => (document.querySelector('[role=\"dialog\"] [data-sheet-body]')?.scrollTop ?? 0) > 0"
        )

        # Coba scroll lebih jauh dari batas bawah drawer untuk memastikan overscroll tidak membocorkan scroll ke latar
        page.mouse.wheel(0, 800)

        scroll_metrics = page.evaluate(
            """() => {
                const body = document.querySelector('[role="dialog"] [data-sheet-body]');
                if (!body) return null;
                return {
                    scrollHeight: body.scrollHeight,
                    clientHeight: body.clientHeight,
                    sheetScrollTop: body.scrollTop,
                    windowScrollY: window.scrollY,
                };
            }"""
        )
        assert scroll_metrics is not None, f"[{label}] [data-sheet-body] tidak ditemukan."
        assert scroll_metrics["scrollHeight"] > scroll_metrics["clientHeight"], (
            f"[{label}] Konten [data-sheet-body] seharusnya cukup tinggi untuk di-scroll: {scroll_metrics}"
        )
        assert scroll_metrics["sheetScrollTop"] > 0, (
            f"[{label}] [data-sheet-body] gagal di-scroll: {scroll_metrics}"
        )
        assert scroll_metrics["windowScrollY"] == 0, (
            f"[{label}] window.scrollY harus tetap 0 saat drawer terbuka: {scroll_metrics}"
        )

        if close_mode == "button":
            drawer.get_by_role("button", name="Tutup detail (Esc)").click()
        else:
            page.keyboard.press("Escape")

        expect(page).to_have_url(re.compile(rf"^{re.escape(BASE_URL)}/customer/transactions\??$"))
        assert "selected=" not in page.url, f"[{label}] URL masih mengandung parameter selected=: {page.url}"
        page.wait_for_function("() => !document.body.classList.contains('overflow-hidden')")
        assert page.evaluate("() => document.body.classList.contains('overflow-hidden')") is False, (
            f"[{label}] body tidak boleh lagi memiliki overflow-hidden setelah drawer ditutup."
        )


@pytest.mark.auth
def test_bug50_registrasi_diagnosis_nomor_hp_duplikasi_lintas_format_dan_isolasi_walkin(
    guest_page: Page,
    new_context,
    e2e_db: E2eDbFactory,
):
    """BUG-50: Diagnosis error nomor HP registrasi, isolasi riwayat walk-in, dan tolak duplikasi lintas format +62."""
    suffix = uuid.uuid4().hex[:6]
    invalid_email = f"e2e.bug50.inv.{suffix}@cuci.in"
    e2e_db.track_user_email(invalid_email)

    guest_page.goto(f"{BASE_URL}/register")

    phone_input = guest_page.locator("#phone")
    expect(phone_input).to_have_attribute("maxlength", "24")
    expect(phone_input).to_have_attribute("aria-invalid", "false")
    expect(guest_page.locator("#phone-hint")).to_be_visible()

    # Kasus invalid 1: terlalu pendek (9 digit)
    guest_page.get_by_label("Nama Lengkap").fill(f"E2E Bug50 Invalid {suffix}")
    phone_input.fill("081234567")
    guest_page.get_by_label("Email").fill(invalid_email)
    guest_page.locator("#password").fill("PasswordKuat123!")
    guest_page.locator("#password_confirmation").fill("PasswordKuat123!")
    time.sleep(2.1)
    guest_page.locator("#register-submit-button").click()

    expect(guest_page).to_have_url(f"{BASE_URL}/register")
    phone_error = guest_page.locator('#phone-error[role="alert"]')
    expect(phone_error).to_be_visible()
    expect(phone_error).to_contain_text("terlalu pendek")
    expect(guest_page.locator("#phone")).to_have_attribute("aria-invalid", "true")

    # Kasus invalid 2: mengandung huruf
    guest_page.locator("#phone").fill("0812abcd1234")
    guest_page.locator("#password").fill("PasswordKuat123!")
    guest_page.locator("#password_confirmation").fill("PasswordKuat123!")
    time.sleep(2.1)
    guest_page.locator("#register-submit-button").click()

    expect(guest_page).to_have_url(f"{BASE_URL}/register")
    phone_error = guest_page.locator('#phone-error[role="alert"]')
    expect(phone_error).to_be_visible()
    expect(phone_error).to_contain_text("hanya boleh berisi angka")

    # Isolasi walk-in: buat walk-in customer (with_user=False) + 1 transaksi walk-in
    walkin_phone = _unique_12_digit_phone()
    walkin_customer = e2e_db.create_customer(
        name=f"E2E Walkin {suffix}",
        phone=walkin_phone,
        with_user=False,
    )
    walkin_trx = e2e_db.create_transaction(
        customer_id=walkin_customer["customer_id"],
        weight=4.0,
        total_amount=40000.0,
        status="Diproses",
        payment_mode="unpaid",
    )

    # Daftar akun baru memakai nomor HP walk-in -> sukses & transaksi walk-in tidak ikut terbawa
    reg_email = f"e2e.bug50.reg.{suffix}@cuci.in"
    e2e_db.track_user_email(reg_email)

    guest_page.goto(f"{BASE_URL}/register")
    guest_page.get_by_label("Nama Lengkap").fill(f"E2E Akun Baru {suffix}")
    guest_page.locator("#phone").fill(walkin_phone)
    guest_page.get_by_label("Email").fill(reg_email)
    guest_page.locator("#password").fill("PasswordKuat123!")
    guest_page.locator("#password_confirmation").fill("PasswordKuat123!")
    time.sleep(2.1)
    guest_page.locator("#register-submit-button").click()

    expect(guest_page).to_have_url(f"{BASE_URL}/customer/dashboard")

    guest_page.goto(f"{BASE_URL}/customer/transactions")
    expect(guest_page.get_by_text(walkin_trx["transaction_code"])).to_have_count(0)
    expect(guest_page.get_by_text("Belum Ada Transaksi")).to_be_visible()

    # Duplikasi lintas format (+62) di sesi guest baru -> ditolak
    dup_context: BrowserContext = new_context(viewport=DEFAULT_VIEWPORT)
    dup_page = dup_context.new_page()
    dup_email = f"e2e.bug50.dup.{suffix}@cuci.in"
    e2e_db.track_user_email(dup_email)
    plus62_phone = f"+62{walkin_phone[1:]}"

    dup_page.goto(f"{BASE_URL}/register")
    dup_page.get_by_label("Nama Lengkap").fill(f"E2E Duplikat {suffix}")
    dup_page.locator("#phone").fill(plus62_phone)
    dup_page.get_by_label("Email").fill(dup_email)
    dup_page.locator("#password").fill("PasswordKuat123!")
    dup_page.locator("#password_confirmation").fill("PasswordKuat123!")
    time.sleep(2.1)
    dup_page.locator("#register-submit-button").click()

    expect(dup_page).to_have_url(f"{BASE_URL}/register")
    dup_error = dup_page.locator('#phone-error[role="alert"]')
    expect(dup_error).to_be_visible()
    expect(dup_error).to_contain_text("sudah terhubung dengan akun pelanggan lain")


@pytest.mark.admin
def test_bug50_form_pelanggan_kasir_pertahankan_input_huruf_dan_simpan_14_digit_berpemisah(
    staff_page: Page,
    e2e_db: E2eDbFactory,
):
    """BUG-50: Form tambah pelanggan kasir mempertahankan input huruf saat validasi dan menerima 14 digit berpemisah (21 karakter)."""
    suffix = uuid.uuid4().hex[:6]
    invalid_name = f"E2E Kasir Invalid {suffix}"
    valid_name = f"E2E Kasir 14Digit {suffix}"
    formatted_phone, expected_local_phone = _unique_14_digit_formatted_phone()
    assert len(formatted_phone) == 21

    staff_page.goto(f"{BASE_URL}/staff/customers")
    staff_page.get_by_role("button", name="Tambah Pelanggan").click()

    phone_input = staff_page.locator("#create_customer_phone")
    expect(phone_input).to_be_visible()
    expect(phone_input).to_have_attribute("maxlength", "24")

    # 1. Input huruf tidak di-strip oleh client dan memicu error karakter (bukan terlalu pendek)
    staff_page.locator("#create_customer_name").fill(invalid_name)
    phone_input.fill("0812abcd1234")
    expect(phone_input).to_have_value("0812abcd1234")

    staff_page.get_by_role("button", name="Daftarkan Pelanggan").click()

    error_alert = staff_page.get_by_text("Terjadi kendala saat memproses data pelanggan:").locator("..")
    expect(error_alert).to_be_visible()
    expect(error_alert).to_contain_text("hanya boleh berisi angka")
    expect(error_alert).not_to_contain_text("terlalu pendek")

    # 2. Input 14 digit berpemisah 21 karakter tidak terpotong di 20 karakter dan tersimpan sebagai 0812...
    staff_page.get_by_role("button", name="Tambah Pelanggan").click()
    phone_input = staff_page.locator("#create_customer_phone")
    expect(phone_input).to_be_visible()

    staff_page.locator("#create_customer_name").fill(valid_name)
    phone_input.fill(formatted_phone)
    expect(phone_input).to_have_value(formatted_phone)

    staff_page.get_by_role("button", name="Daftarkan Pelanggan").click()

    # Cari berdasarkan nomor lokal untuk memastikan tersimpan dan tampil tanpa terpengaruh pagination
    staff_page.goto(f"{BASE_URL}/staff/customers?q={expected_local_phone}")
    customer_link = staff_page.locator("table a[data-detail-link]", has_text=valid_name).first
    expect(customer_link).to_be_visible()
    expect(staff_page.locator("table").get_by_text(expected_local_phone)).to_be_visible()

    href = customer_link.get_attribute("href") or ""
    query = urllib.parse.parse_qs(urllib.parse.urlparse(href).query)
    if "customer_id" in query and re.fullmatch(r"\d+", query["customer_id"][0]):
        e2e_db.track_customer_id(int(query["customer_id"][0]))
