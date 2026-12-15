"""MATRA-FINAL browser E2E. Requires an isolated demo database, never the user's existing MySQL.
Install: python -m pip install playwright; python -m playwright install chromium
Run with MATRA_TEST_URL and MATRA_TEST_DB_CONFIRMED=yes (see docs/FINAL.md).
"""
import datetime as dt
import os
import uuid
from playwright.sync_api import sync_playwright, expect

BASE = os.environ.get('MATRA_TEST_URL', '').rstrip('/')
if not BASE or os.environ.get('MATRA_TEST_DB_CONFIRMED') != 'yes':
    raise SystemExit('Use a dedicated demo database and set MATRA_TEST_URL and MATRA_TEST_DB_CONFIRMED=yes.')
admin_email = os.environ.get('MATRA_TEST_ADMIN_EMAIL', 'admin@matra.test')
admin_password = os.environ.get('MATRA_TEST_ADMIN_PASSWORD', 'Admin#12345')
pj_password = os.environ.get('MATRA_TEST_PJ_PASSWORD', 'Pj#123456')
day = (dt.datetime.now(dt.timezone(dt.timedelta(hours=7))).date() + dt.timedelta(days=5))
date = day.isoformat()
room = 'E2E-' + uuid.uuid4().hex[:9]


def login(page, role, email, password):
    page.goto(f'{BASE}/login{role}.html')
    page.locator('input[name=email]').fill(email)
    page.locator('input[name=password]').fill(password)
    page.locator('input[type=submit]').click()
    page.wait_for_url(f'**/dashboard{role}.html*')
    expect(page.locator('.dash-portal-nama')).not_to_have_text('')
    expect(page.locator('#isiDashboard')).to_contain_text('Selamat datang')


def nav(page, section):
    page.evaluate('(section)=>{location.hash=section}', section)
    expect(page.locator(f'[data-workflow-page="{section}"]')).to_be_visible()


def api(page, path, method='GET', body=None):
    return page.evaluate('([p,m,b]) => MatraAuth.request(p,{method:m,...(m=== "GET"?{}:{body:b||{}})})', [path, method, body])


def table_row(page, text):
    row = page.locator('#isiDashboard tr').filter(has_text=text).first
    expect(row).to_be_visible()
    return row


def book(page, url, subject):
    page.goto(BASE + url)
    form = page.locator('[data-workflow-page="ajukan"] form')
    expect(form).to_be_visible()
    form.locator('[name=subject_code]').select_option(subject)
    form.locator('[name=purpose]').fill('Uji kelas pengganti MATRA')
    form.get_by_role('button', name='Kirim pengajuan').click()
    expect(page.locator('#isiDashboard')).to_contain_text('terkirim')
    page.get_by_role('link', name='Lihat pengajuan saya').click()
    expect(page.locator('#isiDashboard')).to_contain_text(room)


with sync_playwright() as p:
    options = {'headless': True}
    if os.environ.get('MATRA_CHROMIUM'):
        options['executable_path'] = os.environ['MATRA_CHROMIUM']
    browser = p.chromium.launch(**options)
    a, owner, borrower = [browser.new_context().new_page() for _ in range(3)]
    errors = []
    for page in (a, owner, borrower):
        page.on('pageerror', lambda error: errors.append(str(error)))
    login(a, 'Admin', admin_email, admin_password)
    api(a, '/api/rooms', 'POST', {'room_code': room, 'type': 'Ruang Kelas', 'building': 'Gedung QA', 'floor': 1, 'capacity': 30})
    nav(a, 'jadwal')
    a.get_by_role('button', name='Tambah jadwal mingguan').click()
    form = a.locator('#dialogDashboard form')
    for name, value in {'subject_code': 'CS-102', 'lecturer_code': 'DSN-01', 'room_code': room, 'day_of_week': str(day.isoweekday())}.items():
        form.locator(f'[name={name}]').select_option(value)
    for name, value in {'start_time': '17:00', 'end_time': '18:00', 'effective_from': date, 'effective_to': date}.items():
        form.locator(f'[name={name}]').fill(value)
    form.locator('[name=checked_schedule]').check()
    form.get_by_role('button', name='Buat jadwal dan pertemuan').click()
    expect(a.locator('#isiDashboard')).to_contain_text('Jadwal dibuat dengan 1 pertemuan')
    slots = api(a, f'/api/public/occurrences?date={date}&room_code={room}')['data']
    slot_id = slots[0]['id']
    login(owner, 'PJ', 'pj1@matra.test', pj_password)
    nav(owner, 'konfirmasi')
    filters = owner.locator('[data-workflow-filter] form')
    filters.locator('[name=from]').fill(date)
    filters.locator('[name=to]').fill(date)
    filters.get_by_role('button', name='Terapkan filter').click()
    row = table_row(owner, room)
    row.get_by_role('button', name='Konfirmasi', exact=True).click()
    owner.locator('#dialogDashboard').get_by_role('button', name='Konfirmasi penggunaan').click()
    expect(table_row(owner, room)).to_contain_text('Dikonfirmasi')
    table_row(owner, room).get_by_role('button', name='Lepas ruangan').click()
    owner.locator('#dialogDashboard').get_by_role('button', name='Ya, lepas ruangan').click()
    expect(table_row(owner, room)).to_contain_text('Tersedia')
    login(borrower, 'PJ', 'pj2@matra.test', pj_password)
    book(borrower, f'/dashboardPJ.html?room={room}&date={date}&start=08%3A00&end=10%3A00#ajukan', 'CS-106')
    book(borrower, f'/dashboardPJ.html?occurrence={slot_id}#ajukan', 'CS-106')
    nav(a, 'antrean')
    a.locator('[data-workflow-filter] [name=date]').fill(date)
    a.locator('[data-workflow-filter] form').get_by_role('button', name='Terapkan filter').click()
    for _ in range(2):
        table_row(a, room).get_by_role('button', name='Setujui', exact=True).click()
        a.locator('#dialogDashboard').get_by_role('button', name='Setujui pengajuan').click()
        expect(a.locator('#isiDashboard')).to_contain_text('Keputusan pengajuan berhasil disimpan')
    borrower.reload()
    expect(borrower.locator('#isiDashboard tr').filter(has_text=room).filter(has_text='Disetujui')).to_have_count(2)
    # Verify independent request cancellation through the UI.
    book(borrower, f'/dashboardPJ.html?room={room}&date={date}&start=11%3A00&end=12%3A00#ajukan', 'CS-106')
    borrower.locator('#isiDashboard tr').filter(has_text=room).filter(has_text='Menunggu keputusan').get_by_role('button', name='Batalkan', exact=True).click()
    borrower.locator('#dialogDashboard').get_by_role('button', name='Batalkan pengajuan').click()
    expect(borrower.locator('#isiDashboard tr').filter(has_text=room).filter(has_text='Dibatalkan')).to_have_count(1)
    # Verify admin cancellation of erroneous unclaimed schedule and history.
    wrong = room + '-ERR'
    api(a, '/api/rooms', 'POST', {'room_code': wrong, 'type': 'Ruang Kelas', 'capacity': 20})
    api(a, '/api/academic-schedules', 'POST', {'subject_code':'CS-104','lecturer_code':'DSN-02','room_code':wrong,'day_of_week':day.isoweekday(),'start_time':'19:00','end_time':'20:00','effective_from':date,'effective_to':date})
    nav(a, 'jadwal')
    table_row(a, wrong).get_by_role('button', name='Batalkan jadwal').click()
    a.locator('#dialogDashboard [name=reason]').fill('Kesalahan input pengujian')
    a.locator('#dialogDashboard').get_by_role('button', name='Batalkan jadwal', exact=True).click()
    expect(table_row(a, wrong)).to_contain_text('Dibatalkan')
    nav(a, 'kalender')
    a.locator('[data-workflow-page="kalender"] [name=date]').fill(date)
    a.get_by_role('button', name='Periksa konflik').click()
    expect(a.locator('[data-conflict-results]')).to_contain_text(room)
    nav(a, 'aktivitas')
    expect(a.locator('[data-audit-results]')).to_contain_text('AcademicSchedule')
    # Password change on disposable account only.
    email = 'qa-' + uuid.uuid4().hex[:10] + '@matra.test'
    api(a, '/api/users', 'POST', {'name':'QA Password','email':email,'role':'PJ','password':'TestOld123!','phone':None})
    pw = browser.new_context().new_page()
    pw.on('pageerror', lambda error: errors.append(str(error)))
    login(pw, 'PJ', email, 'TestOld123!')
    nav(pw, 'password')
    for name, value in {'current_password':'TestOld123!','password':'TestNew123!','password_confirmation':'TestNew123!'}.items():
        pw.locator(f'[name={name}]').fill(value)
    pw.get_by_role('button', name='Simpan password').click()
    pw.wait_for_url('**/loginPJ.html')
    login(pw, 'PJ', email, 'TestNew123!')
    assert not errors, errors
    browser.close()
print('PASS: MATRA-FINAL browser E2E (login, schedule, release, bookings, approvals, cancellations, calendar, audit, password)')
