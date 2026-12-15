"""Offline browser smoke test. Uses actual Blade markup (static asset tags removed), actual JS, and MOCK API responses.
It does not execute Laravel or prove database/authentication/concurrency correctness.
Requires Playwright + Chromium. No localhost or database needed.
"""
import datetime as dt
import json
import os
from pathlib import Path
import re
from playwright.sync_api import sync_playwright, expect

ROOT = Path(__file__).resolve().parents[2]
JS = ROOT / 'public/assets/js'
DAY = (dt.datetime.now(dt.timezone(dt.timedelta(hours=7))).date() + dt.timedelta(days=2)).isoformat()
SLOT = dict(id=101, academic_schedule_id=1, room_code='QA-101', occurrence_date=DAY, start_time='13:00:00', end_time='15:00:00', subject_code='MK-QA', subject_name='Matematika QA', original_subject_code='MK-QA', original_subject_name='Matematika QA', status='PENDING_CONFIRMATION', confirmation_deadline=DAY+'T00:00:00+07:00', bookable=False, can_confirm=True, can_release=True)
ROOMS = [dict(room_code='QA-101', type='Ruang Kelas', building='Gedung QA', floor=1, capacity=30, facilities=['Wi-Fi']), dict(room_code='QA-102', type='Lab Komputer', building='Gedung QA', floor=2, capacity=30, facilities=[])]
SCHEDULE = dict(id=1, subject_name='Matematika QA', subject_code='MK-QA', lecturer_code='DOS-QA', lecturer_name='Dosen QA', room_code='QA-101', day_of_week=1, start_time='13:00:00', end_time='15:00:00', effective_from=DAY, effective_to=DAY, occurrences_count=1, cancelled_at=None)
BOOKING = dict(id=2, occurrence=SLOT, subject_name='Matematika QA', subject_code='MK-QA', purpose='QA', status='PENDING', requester={'id':2,'name':'PJ QA'}, created_at=DAY+'T00:00:00+07:00', reviewed_at=None, rejection_reason=None, can_approve=True, can_reject=True, can_cancel=True)

MOCK = '''() => {
    const f=window.fixture;
    window.calls=[];
    const page=rows=>({data:rows,current_page:1,last_page:1,total:rows.length});
    const result=x=>new Response(JSON.stringify(x),{status:200,headers:{'Content-Type':'application/json'}});
    window.fetch=async (path, options={})=>{
        const url=new URL(path,'http://mock.invalid'), p=url.pathname,m=options.method||'GET';
        const b=options.body?JSON.parse(options.body):{}; window.calls.push([p,m,b]);
        if(p==='/api/csrf-token')return result({token:'mock'});
        if(p==='/api/me')return result({data:{id:1,name:'QA '+f.role,role:f.role}});
        if(p==='/api/dashboard')return result({data:{role:f.role,rooms_count:2,schedules_count:1,available_today:0,reserved_today:0,in_progress_today:0,pending_bookings:1,to_confirm_count:1,total_bookings:1,to_confirm:[f.slot],recent_bookings:[f.booking]},meta:{server_time:f.booking.created_at}});
        if(p==='/api/rooms'||p==='/api/public/rooms')return result(page(f.rooms));
        if(p==='/api/subjects')return result(page([{subject_code:'MK-QA',name:'Matematika QA'}]));
        if(p==='/api/lecturers')return result(page([{lecturer_code:'DOS-QA',name:'Dosen QA'}]));
        if(p==='/api/academic-schedules'&&m==='GET')return result(page([f.schedule]));
        if(p==='/api/academic-schedules/1/cancellation')return result({data:{future:1,past:0,blocked:0}});
        if(p==='/api/academic-schedules/1/cancel'){f.schedule.cancelled_at=f.booking.created_at;f.schedule.cancellation_reason=b.reason;return result({data:f.schedule});}
        if(p==='/api/occurrences/101/release'){f.slot.status='AVAILABLE';f.slot.can_confirm=false;f.slot.can_release=false;return result({data:f.slot});}
        if(p==='/api/occurrences')return result(page([f.slot]));
        if(p==='/api/booking-requests/2')return result({data:f.booking});
        if(p==='/api/booking-requests/2/cancel'){f.booking.status='CANCELLED';f.booking.can_cancel=false;return result({data:f.booking});}
        if(p==='/api/booking-requests')return result(page([f.booking]));
        if(p==='/api/public/occurrences')return result(page([]));
        if(p==='/api/calendar')return result({data:[{id:101,room_code:'QA-101',start_time:'13:00:00',end_time:'15:00:00',subject:'Matematika QA',lecturer:'Dosen QA',status:'PENDING_CONFIRMATION',pending:2,conflicts:['Potensi konflik pengajuan #102']}]});
        if(p==='/api/audit-logs')return result(page([{actor_name:'QA Admin',action:'UPDATE',object_type:'AcademicSchedule',object_id:'1',created_at:f.booking.created_at,before:{status:'PENDING'},after:{status:'CANCELLED'}}]));
        if(p==='/api/forgot-password')return result({message:'Jika email terdaftar, tautan reset akan dikirim.'});
        throw new Error('Unexpected mock API: '+m+' '+p);
    };
}'''


def load(page, view, role, scripts):
    markup = (ROOT / f'resources/views/frontend/pages/{view}.blade.php').read_text(encoding='utf-8')
    markup = re.sub(r'<script\b[^>]*>.*?</script>', '', markup, flags=re.S)
    markup = re.sub(r'<link\b[^>]*>', '', markup)
    markup = re.sub(r"\{\{\s*asset\('([^']+)'\)\s*\}\}", '', markup)
    page.set_content(markup, wait_until='domcontentloaded')
    page.add_style_tag(path=str(ROOT/'public/assets/css/style.css'))
    page.evaluate('f=>window.fixture=f',dict(role=role,slot=SLOT,rooms=ROOMS,schedule=SCHEDULE,booking={**BOOKING,'can_approve':role=='ADMIN','can_reject':role=='ADMIN','can_cancel':role=='PJ'}))
    page.evaluate(MOCK)
    for name in scripts:page.add_script_tag(path=str(JS/name))


def nav(page, section):
    page.evaluate('section=>{location.hash=section}',section)
    expect(page.locator(f'[data-workflow-page="{section}"]')).to_be_visible()


with sync_playwright() as p:
    options={'headless':True}
    if os.environ.get('MATRA_CHROMIUM'):options['executable_path']=os.environ['MATRA_CHROMIUM']
    b=p.chromium.launch(**options)
    errors=[]
    scripts=['auth.js','ui.js','rooms.js','extras.js','workflow.js','master-data.js','index.js']
    a=b.new_page(viewport={'width':1280,'height':800});a.on('pageerror',lambda exc:errors.append(str(exc)))
    load(a,'dashboard-admin','ADMIN',scripts)
    expect(a.locator('#isiDashboard')).to_contain_text('Selamat datang')
    nav(a,'jadwal')
    a.get_by_role('button',name='Tambah jadwal mingguan').click()
    expect(a.locator('#dialogDashboard [name=checked_schedule]')).to_be_visible()
    a.locator('#dialogDashboard').get_by_role('button',name='Batal',exact=True).click()
    a.get_by_role('button',name='Batalkan jadwal').click()
    a.locator('#dialogDashboard [name=reason]').fill('Salah input')
    a.locator('#dialogDashboard').get_by_role('button',name='Batalkan jadwal',exact=True).click()
    expect(a.locator('#isiDashboard')).to_contain_text('Dibatalkan')
    nav(a,'kalender');expect(a.locator('[data-conflict-results]')).to_contain_text('Potensi konflik pengajuan')
    nav(a,'aktivitas');expect(a.locator('[data-audit-results]')).to_contain_text('AcademicSchedule')
    nav(a,'password');expect(a.locator('[name=current_password]')).to_be_visible()
    print('PASS: admin dashboard, schedule preview and cancellation, conflict calendar, audit, password form')
    j=b.new_page(viewport={'width':1280,'height':800});j.on('pageerror',lambda exc:errors.append(str(exc)))
    load(j,'dashboard-pj','PJ',scripts)
    expect(j.locator('#isiDashboard')).to_contain_text('Selamat datang')
    nav(j,'konfirmasi');j.get_by_role('button',name='Lepas ruangan',exact=True).click()
    j.locator('#dialogDashboard').get_by_role('button',name='Ya, lepas ruangan').click()
    expect(j.locator('#isiDashboard')).to_contain_text('Tidak ada tindakan untuk status/waktu ini')
    nav(j,'cari');f=j.locator('[data-room-search]');f.locator('[name=date]').fill(DAY);f.locator('[name=start]').fill('08:00');f.locator('[name=end]').fill('10:00');f.get_by_role('button',name='Cari ketersediaan').click()
    expect(j.get_by_role('link',name='Ajukan ruang kosong')).to_have_count(2)
    assert 'room=QA-101' in j.get_by_role('link',name='Ajukan ruang kosong').first.get_attribute('href')
    nav(j,'pengajuan');j.get_by_role('button',name='Batalkan',exact=True).click();j.locator('#dialogDashboard').get_by_role('button',name='Batalkan pengajuan',exact=True).click()
    expect(j.locator('#isiDashboard')).to_contain_text('Dibatalkan')
    nav(j,'password');expect(j.locator('[name=password_confirmation]')).to_be_visible()
    print('PASS: PJ release and hidden actions, empty-room search and link, pending cancellation, password form')
    j.set_viewport_size({'width':390,'height':844});expect(j.locator('#tombolSidebarMobile')).to_be_visible()
    j.locator('#tombolSidebarMobile').click();expect(j.locator('#tombolSidebarMobile')).to_have_attribute('aria-expanded','true')
    j.locator('#tombolSidebar').click();expect(j.locator('#tombolSidebarMobile')).to_have_attribute('aria-expanded','false')
    print('PASS: mobile sidebar')
    assert not errors, errors
    b.close()
print('Offline mock tests passed (not a Laravel runtime test).')
