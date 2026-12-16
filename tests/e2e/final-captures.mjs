import{createRequire}from'node:module';import assert from'node:assert/strict';
const require=createRequire(import.meta.url);const{chromium}=require(process.env.AC_PLAYWRIGHT||'playwright');
const b=await chromium.launch({headless:true,executablePath:process.env.AC_BROWSER});
try {for(const width of[390,1366]){const p=await b.newPage({viewport:{width,height:950}});await p.goto(process.env.AC_BASE_URL+'/daftar',{waitUntil:'networkidle'});assert.equal(await p.locator('.auth-brand-panel strong').innerText(),'Mulai belajar.');assert.ok(await p.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1));await p.screenshot({path:'evidence/v2/screenshots/daftar-'+width+'.png',fullPage:true});console.log('PASS final registration layout '+width);await p.close();}}finally{await b.close();}
