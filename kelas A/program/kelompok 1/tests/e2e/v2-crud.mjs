import assert from 'node:assert/strict';
import {createRequire} from 'node:module';import{writeFile}from'node:fs/promises';
const require=createRequire(import.meta.url);const{chromium}=require(process.env.AC_PLAYWRIGHT||'playwright');
assert.equal(process.env.AC_TEST_MUTATE,'1');const base=process.env.AC_BASE_URL;assert.equal(new URL(base).hostname,'127.0.0.1');
const browser=await chromium.launch({headless:true,executablePath:process.env.AC_BROWSER});let checks=0;const pass=t=>{checks++;console.log('PASS',t)};
async function go(p,path){const r=await p.goto(base+path,{waitUntil:'networkidle'});assert.equal(r.status(),200,path);}
async function submit(p,label){await Promise.all([p.waitForNavigation({waitUntil:'networkidle'}),p.getByRole('button',{name:label,exact:true}).click()]);}
async function login(name){const p=await browser.newPage({viewport:{width:1366,height:950}});await go(p,'/masuk');await p.getByLabel('Email',{exact:true}).fill(name+'@academiccare.test');await p.getByLabel('Kata sandi',{exact:true}).fill('DemoCare!2026');await submit(p,'Masuk');assert.ok(p.url().endsWith('/dashboard'));return p;}
try{
const p=await login('nara');const stamp=Date.now().toString();
await go(p,'/kategori-akademik');const used=await p.locator('input[id^="semester-number-"]').evaluateAll(xs=>xs.map(x=>+x.value));const number=Array.from({length:14},(_,i)=>i+1).find(n=>!used.includes(n));assert.ok(number,'Semester test slot tersedia');
await p.locator('#new-semester-number').fill(String(number));await p.locator('#new-semester-name').fill('Semester uji '+stamp);await submit(p,'Tambah semester');assert.ok((await p.locator('body').innerText()).includes('Semester uji '+stamp));pass('Dosen membuat semester melalui UI');
await p.locator('#new-course-semester').selectOption({label:'Semester uji '+stamp});await p.locator('#new-course-code').fill('QA'+stamp);await p.locator('#new-course-name').fill('Mata kuliah uji '+stamp);await submit(p,'Tambah mata kuliah');assert.ok((await p.locator('input[id^="course-name-"]').evaluateAll(xs=>xs.map(x=>x.value))).includes('Mata kuliah uji '+stamp));pass('Dosen membuat mata kuliah melalui UI');
await go(p,'/modul');await p.getByLabel('Kode modul',{exact:true}).fill('QA'+stamp);await p.getByLabel('Judul modul',{exact:true}).fill('Materi uji browser '+stamp);await p.getByLabel('Mata kuliah',{exact:true}).selectOption({label:'Semester uji '+stamp+' / Mata kuliah uji '+stamp});await p.getByLabel('Deskripsi materi',{exact:true}).fill('Latihan pengelompokan materi.');await submit(p,'Simpan modul');assert.match(new URL(p.url()).pathname,/^\/modul\/\d+$/);const modulePath=new URL(p.url()).pathname;pass('Modul dosen tersimpan dengan relasi mata kuliah');
await p.getByLabel('Jumlah unit',{exact:true}).fill('3');await submit(p,'Catat stok masuk');assert.ok((await p.locator('body').innerText()).includes('3 unit'));pass('Penerimaan stok modul sendiri melalui UI');
await p.getByLabel('Judul modul',{exact:true}).fill('Materi uji diperbarui '+stamp);await submit(p,'Simpan perubahan');assert.ok((await p.locator('h1').innerText()).includes('diperbarui'));pass('Edit modul sendiri melalui UI');await p.screenshot({path:'evidence/v2/screenshots/06-modul-dosen.png',fullPage:true});
const admin=await login('operasional');await go(admin,'/honor/901');const confirm=admin.getByRole('button',{name:'Tandai sudah dibayar',exact:true});if(await confirm.count()){
 await admin.getByLabel('Catatan pembayaran (opsional)',{exact:true}).fill('Catatan pembayaran demo melalui pengujian UI.');await confirm.click();assert.ok(await admin.getByRole('dialog').isVisible());await submit(admin,'Konfirmasi');assert.ok((await admin.locator('body').innerText()).includes('Sudah dibayar'));assert.equal(await admin.getByRole('button',{name:'Tandai sudah dibayar',exact:true}).count(),0);pass('Admin mencatat pembayaran honor dengan konfirmasi');
 const token=await admin.locator('meta[name="csrf-token"]').getAttribute('content');const resp=await admin.request.post(base+'/honor/901/cairkan',{form:{_csrf:token},maxRedirects:0});assert.equal(resp.status(),303);await go(admin,'/honor/901');assert.ok((await admin.locator('body').innerText()).includes('Honor sudah dibayar'));pass('Pembayaran ulang ditolak tanpa mengubah catatan');
}
await admin.screenshot({path:'evidence/v2/screenshots/07-detail-pembayaran.png',fullPage:true});
const other=await login('bima');const denied=await other.goto(base+modulePath,{waitUntil:'networkidle'});assert.equal(denied.status(),403);pass('Modul baru tidak dapat dikelola dosen lain');
console.log('TOTAL CRUD BROWSER',checks);await writeFile('evidence/v2/browser-crud-summary.json',JSON.stringify({checks},null,2));
}finally{await browser.close();}
