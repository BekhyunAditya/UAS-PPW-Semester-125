import assert from 'node:assert/strict';
import {mkdir,writeFile} from 'node:fs/promises';
import {createRequire} from 'node:module';
const require=createRequire(import.meta.url);
const {chromium}=require(process.env.AC_PLAYWRIGHT||'playwright');
const base=process.env.AC_BASE_URL||'http://127.0.0.1:18089';
assert.ok(['127.0.0.1','localhost'].includes(new URL(base).hostname)&&process.env.AC_TEST_MUTATE==='1');
const dir='evidence/v2/screenshots';await mkdir(dir,{recursive:true});
const browser=await chromium.launch({headless:true,executablePath:process.env.AC_BROWSER||undefined});
const errors=[];let count=0;const pass=m=>{count++;console.log('PASS',m)};
async function newPage(){const context=await browser.newContext({viewport:{width:1366,height:950}});const page=await context.newPage();page.setDefaultTimeout(10000);page.on('pageerror',e=>errors.push(String(e)));page.on('response',r=>{if(/\/(css|js|assets)\//.test(r.url())&&!r.ok()&&r.status()!==304)errors.push(r.url()+':'+r.status());});return page;}
async function go(p,path,status=200){const r=await p.goto(base+path,{waitUntil:'networkidle'});assert.equal(r.status(),status,path);}
async function submit(p,label){await Promise.all([p.waitForNavigation({waitUntil:'networkidle'}),p.getByRole('button',{name:label,exact:true}).click()]);assert.ok(!/Kesalahan 500/.test(await p.title()));}
async function login(name){const p=await newPage();await go(p,'/masuk');await p.getByLabel('Email',{exact:true}).fill(name+'@academiccare.test');await p.getByLabel('Kata sandi',{exact:true}).fill('DemoCare!2026');await submit(p,'Masuk');assert.ok(p.url().endsWith('/dashboard'));return p;}
async function shot(p,name){await p.screenshot({path:dir+'/'+name+'.png',fullPage:true,animations:'disabled'});}
async function fits(p,label){const m=await p.evaluate(()=>({s:document.documentElement.scrollWidth,w:innerWidth}));assert.ok(m.s<=m.w+1,label+' overflow '+JSON.stringify(m));pass(label+' tanpa overflow');}
try{
 const pub=await newPage();
 for(const path of ['/beranda','/masuk','/daftar','/mentoring-hub','/katalog-modul','/katalog-modul/7','/faq','/pusat-bantuan']){await go(pub,path);pass('Halaman publik '+path);assert.equal(await pub.locator('input[type="password"][value]').count(),0);}
 await go(pub,'/daftar');await shot(pub,'01-registrasi-desktop');
 const stamp=Date.now().toString();
 await pub.getByLabel('Nama lengkap',{exact:true}).fill('Mahasiswa Uji Browser');
 await pub.getByLabel('Email',{exact:true}).fill('browser'+stamp+'@academiccare.test');
 await pub.getByLabel('Nomor Induk Mahasiswa (NIM)',{exact:true}).fill('00'+stamp);
 await pub.getByLabel('Kata sandi',{exact:true}).fill('BrowserCare!2026');
 await pub.getByLabel('Konfirmasi kata sandi',{exact:true}).fill('BrowserCare!2026');
 await pub.locator('[data-toggle-password="password"]').click();assert.equal(await pub.locator('#password').getAttribute('type'),'text');await pub.locator('[data-toggle-password="password"]').click();
 await submit(pub,'Buat akun mahasiswa');assert.ok(pub.url().endsWith('/masuk'));assert.ok((await pub.locator('body').innerText()).includes('berhasil dibuat'));pass('Registrasi dan tombol visibilitas password');
 await pub.getByLabel('Email',{exact:true}).fill('browser'+stamp+'@academiccare.test');await pub.getByLabel('Kata sandi',{exact:true}).fill('BrowserCare!2026');await submit(pub,'Masuk');await go(pub,'/profil');assert.equal(await pub.locator('#profile-nim').inputValue(),'00'+stamp);pass('Akun baru dapat login dan NIM mempertahankan nol awal');
 await go(pub,'/pengguna',403);await go(pub,'/kelola-faq',403);await go(pub,'/honor',403);pass('Mahasiswa ditolak dari manajemen dan honor');
 await go(pub,'/bantuan');await pub.getByLabel('Judul permasalahan',{exact:true}).fill('Butuh arahan materi '+stamp);await pub.getByLabel('Kategori',{exact:true}).last().selectOption({label:'Konsultasi dan tutoring'});await pub.getByLabel('Deskripsi masalah',{exact:true}).fill('Saya kesulitan memahami relasi dan normalisasi.');await submit(pub,'Kirim tiket');const ticketPath=new URL(pub.url()).pathname;assert.match(ticketPath,/^\/bantuan\/\d+$/);pass('Mahasiswa membuat tiket tersimpan');
 const admin=await login('operasional');const teacher=await login('nara');const other=await login('dimas');
 await go(other,ticketPath,403);await go(teacher,ticketPath,403);pass('Tiket ditolak untuk mahasiswa lain dan dosen belum ditugaskan');
 await go(admin,ticketPath);await admin.getByLabel('Dosen aktif',{exact:true}).selectOption('31');await submit(admin,'Simpan penugasan');
 await go(teacher,ticketPath);await teacher.getByLabel('Balasan Anda',{exact:true}).fill('Silakan mulai dari latihan kunci dan dependensi fungsional.');await submit(teacher,'Kirim balasan');
 await go(pub,ticketPath);assert.ok((await pub.locator('body').innerText()).includes('dependensi fungsional'));pass('Admin menugaskan dan dosen membalas tiket akademik');await shot(pub,'02-percakapan-tiket');
 await go(teacher,'/pengguna',403);await go(teacher,'/audit-log',403);await go(teacher,'/honor/901',403);await go(teacher,'/modul/8',403);pass('Dosen dibatasi dari akun, audit, honor dan modul orang lain');
 await go(teacher,'/kelola-faq');await teacher.getByLabel('Pertanyaan',{exact:true}).fill('Pertanyaan browser '+stamp);await teacher.getByLabel('Jawaban',{exact:true}).fill('Jawaban uji tersimpan sebagai teks <script>alert(1)</script>.');await teacher.locator('#faq-kategori-id').selectOption({index:1});await teacher.getByLabel('Publikasi',{exact:true}).selectOption('DRAFT');await submit(teacher,'Tambah FAQ');
 await go(other,'/faq?q='+stamp);assert.ok(!(await other.locator('body').innerText()).includes('Pertanyaan browser '+stamp));pass('FAQ draft tidak terlihat publik');
 await go(teacher,'/kelola-faq');const row=teacher.locator('tr').filter({hasText:'Pertanyaan browser '+stamp});await row.getByRole('link',{name:'Ubah',exact:true}).click();await teacher.getByLabel('Publikasi',{exact:true}).selectOption('PUBLIK');await submit(teacher,'Simpan perubahan');
 await go(other,'/faq?q='+stamp);const disclosure=other.locator('details').filter({hasText:'Pertanyaan browser '+stamp});await disclosure.locator('summary').click();assert.ok((await disclosure.innerText()).includes('<script>alert(1)</script>'));assert.equal(await disclosure.locator('script').count(),0);pass('Publikasi FAQ dinamis, pencarian dan escaping HTML');
 for(const [p,role,paths] of [[pub,'mahasiswa',['/dashboard','/profil','/bantuan','/katalog-modul']],[teacher,'dosen',['/dashboard','/modul','/kategori-akademik','/kelola-faq','/honor']],[admin,'admin',['/dashboard','/pengguna','/pengajuan','/sesi','/modul','/kategori-akademik','/kelola-faq','/bantuan','/honor','/audit-log']]]){
  for(const path of paths){await go(p,path);assert.ok(!(await p.content()).includes('password_hash'));pass(role+' akses '+path);}
  for(const width of [390,768,1366,1920]){await p.setViewportSize({width,height:width===390?844:1000});await go(p,'/dashboard');await fits(p,role+' dashboard '+width);await shot(p,role+'-dashboard-'+width);}
 }
 for(const width of [390,768,1366,1920]){await other.setViewportSize({width,height:width===390?844:1000});for(const path of ['/daftar','/faq','/katalog-modul','/pusat-bantuan']){const anon=await newPage();await anon.setViewportSize({width,height:width===390?844:1000});await go(anon,path);await fits(anon,path+' '+width);if(width===390||width===1366)await shot(anon,path.slice(1)+'-'+width);await anon.context().close();}}
 await admin.setViewportSize({width:1366,height:950});await go(admin,'/honor');await shot(admin,'03-rekap-honor');await go(admin,'/pengguna');await shot(admin,'04-manajemen-pengguna');
 await teacher.setViewportSize({width:1366,height:950});await go(teacher,'/kelola-faq');await shot(teacher,'05-kelola-faq');
 assert.deepEqual(errors,[],'No JS errors or missing assets');pass('Tidak ada JavaScript error atau asset hilang');
 console.log('TOTAL BROWSER V2',count);await writeFile('evidence/v2/browser-summary.json',JSON.stringify({checks:count,errors,viewports:[390,768,1366,1920]},null,2));
}finally{await browser.close();}


