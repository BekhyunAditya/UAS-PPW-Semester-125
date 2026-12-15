"""Parallel HTTP integration test. Run ONLY against a disposable, seeded MySQL/MariaDB test instance.
Requires PHP server with multiple workers, not a single artisan serve worker.
Usage: MATRA_TEST_URL=http://127.0.0.1:8000 python tests/browser/concurrency.py
"""
import concurrent.futures
import datetime as dt
import http.cookiejar
import json
import os
import threading
import urllib.error
import urllib.request
import uuid

BASE = os.environ.get('MATRA_TEST_URL', '').rstrip('/')
if not BASE or os.environ.get('MATRA_TEST_DB_CONFIRMED') != 'yes':
    raise SystemExit('Set MATRA_TEST_URL and MATRA_TEST_DB_CONFIRMED=yes only for an isolated MySQL/MariaDB test database.')
ADMIN_EMAIL = os.environ.get('MATRA_TEST_ADMIN_EMAIL', 'admin@matra.test')
ADMIN_PASSWORD = os.environ.get('MATRA_TEST_ADMIN_PASSWORD', 'Admin#12345')
PJ_PASSWORD = os.environ.get('MATRA_TEST_PJ_PASSWORD', 'Pj#123456')

# On Windows, a second local PHP process can serve the same isolated test DB.
SECOND_BASE = os.environ.get('MATRA_TEST_SECOND_URL', BASE).rstrip('/')

class Client:
    def __init__(self, email, password, base=BASE):
        self.base = base
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        self.csrf = self.request('GET', '/csrf-token', expected=200)[1]['token']
        self.request('POST', '/login', {'email': email, 'password': password}, 200)
        self.csrf = self.request('GET', '/csrf-token', expected=200)[1]['token']

    def request(self, method, path, body=None, expected=None):
        headers = {'Accept': 'application/json', 'Content-Type': 'application/json'}
        if method != 'GET': headers['X-CSRF-TOKEN'] = self.csrf
        req = urllib.request.Request(self.base + '/api' + path, data=json.dumps(body or {}).encode() if method != 'GET' else None, headers=headers, method=method)
        try:
            res = self.opener.open(req, timeout=25)
        except urllib.error.HTTPError as e:
            res = e
        with res:
            code = res.status
            raw = res.read()
        data = json.loads(raw) if raw else {}
        if expected is not None: assert code == expected, (method, path, code, data)
        return code, data

def race(*jobs):
    barrier = threading.Barrier(len(jobs))
    def go(job):
        barrier.wait(timeout=10)
        return job()
    with concurrent.futures.ThreadPoolExecutor(max_workers=len(jobs)) as pool:
        return list(pool.map(go, jobs))

admin = Client(ADMIN_EMAIL, ADMIN_PASSWORD)
admin2 = Client(ADMIN_EMAIL, ADMIN_PASSWORD, SECOND_BASE)
pj1 = Client('pj1@matra.test', PJ_PASSWORD, SECOND_BASE)
pj1b = Client('pj1@matra.test', PJ_PASSWORD)
pj2 = Client('pj2@matra.test', PJ_PASSWORD)
day = (dt.datetime.now(dt.timezone(dt.timedelta(hours=7))).date() + dt.timedelta(days=14))
room = 'QA-' + uuid.uuid4().hex[:10]
room2 = room + '-B'
for code in (room, room2):
    admin.request('POST', '/rooms', {'room_code':code,'type':'Ruang Kelas','capacity':30}, 201)

def free(client, subject, start, end, room_code=room, expected=201):
    return client.request('POST', '/booking-requests', {'room_code':room_code,'occurrence_date':day.isoformat(),'start_time':start,'end_time':end,'subject_code':subject,'purpose':'Pengujian paralel MATRA'}, expected)

def approve(client, bid, expected=None):
    return client.request('PATCH', f'/booking-requests/{bid}/approve', {}, expected)

# Overlap partial, different occurrence IDs, independent admin sessions.
a = free(pj1,'CS-102','08:00','10:00')[1]['data']['id']
b = free(pj2,'CS-106','09:00','11:00')[1]['data']['id']
results = race(lambda:approve(admin,a), lambda:approve(admin2,b))
assert sorted(x[0] for x in results)==[200,409], results
rows = admin.request('GET','/public/occurrences?date='+day.isoformat()+'&room_code='+room,expected=200)[1]['data']
assert len(rows)==1 and rows[0]['status']=='RESERVED', rows
print('PASS: persetujuan dua interval beririsan hanya menghasilkan satu alokasi')

# Adjacent intervals and other room are allowed; boundary chosen after both competitors.
c=free(pj1,'CS-102','11:00','12:00')[1]['data']['id']
d=free(pj2,'CS-106','11:00','12:00',room2)[1]['data']['id']
assert [x[0] for x in race(lambda:approve(admin,c),lambda:approve(admin2,d))]==[200,200]
print('PASS: interval tidak beririsan / ruangan berbeda dapat disetujui')

# Duplicate request from same account, simultaneous browser sessions.
results=race(lambda:free(pj1,'CS-102','15:00','16:00',expected=None),lambda:free(pj1b,'CS-102','15:00','16:00',expected=None))
assert sorted(x[0] for x in results)==[201,409], results
bid=next(x[1]['data']['id'] for x in results if x[0]==201)
print('PASS: pengajuan duplikat PJ tidak tercatat dua kali')

# Cancel vs approve: only one transition may win.
results=race(lambda:approve(admin,bid), lambda:pj1.request('PATCH',f'/booking-requests/{bid}/cancel',{}))
assert sorted(x[0] for x in results)==[200,409], results
print('PASS: persetujuan dan pembatalan bersamaan konsisten')

# Original released schedule still works and has same exclusivity.
schedule=admin.request('POST','/academic-schedules',{'subject_code':'CS-102','lecturer_code':'DSN-01','room_code':room,'day_of_week':day.isoweekday(),'start_time':'17:00','end_time':'18:00','effective_from':day.isoformat(),'effective_to':day.isoformat()},201)[1]['data']
rows=admin.request('GET','/public/occurrences?date='+day.isoformat()+'&room_code='+room,expected=200)[1]['data']
slot=next(x['id'] for x in rows if x['start_time']=='17:00:00')
pj1.request('PATCH',f'/occurrences/{slot}/release',{},200)
a=pj1.request('POST','/booking-requests',{'occurrence_id':slot,'subject_code':'CS-102','purpose':'Pengujian slot lepas'},201)[1]['data']['id']
b=pj2.request('POST','/booking-requests',{'occurrence_id':slot,'subject_code':'CS-106','purpose':'Pengujian slot lepas'},201)[1]['data']['id']
results=race(lambda:approve(admin,a),lambda:approve(admin2,b))
assert sorted(x[0] for x in results)==[200,409], results
print('PASS: mekanisme slot lepas lama tetap eksklusif')

# Schedule creation vs free approval; schedule should not consume pending/approved booking.
e=free(pj2,'CS-106','19:00','20:00')[1]['data']['id']
new_schedule={'subject_code':'CS-102','lecturer_code':'DSN-01','room_code':room,'day_of_week':day.isoweekday(),'start_time':'19:30','end_time':'20:30','effective_from':day.isoformat(),'effective_to':day.isoformat()}
results=race(lambda:approve(admin,e),lambda:admin2.request('POST','/academic-schedules',new_schedule))
assert [x[0] for x in results]==[200,409], results
print('PASS: pembuatan jadwal dan persetujuan peminjaman tidak bertabrakan')
print('Semua skenario paralel selesai. Data QA sengaja dipertahankan dalam database uji.')
