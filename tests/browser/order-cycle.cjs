/*
 * The whole order cycle in a real browser, at phone size, in Arabic: request, offer,
 * accept, take, failed delivery, back, delivered, cash, review, report, cancel.
 * Accounts come from accounts.php. Playwright is not a dependency of this project:
 * install it in a temporary folder and point NODE_PATH at its node_modules.
 *   E2E_PASS=<password> node order-cycle.cjs https://dev.mostashfaon.com <PHARMACY_ID>
 * Screenshots (e2e-*.png) land in the current folder. It refuses the live site.
 */
const {chromium}=require('playwright');const [,,BASE,PID]=process.argv,PASS=process.env.E2E_PASS;
if(!BASE||!PID||!PASS||/\/\/(www\.)?mostashfaon\.com/.test(BASE)){console.error('Usage: E2E_PASS=... node order-cycle.cjs <dev site> <PHARMACY_ID> (never the live site)');process.exit(2)}
let bad=0,n=0;const ok=(c,m)=>{n++;if(!c)bad++;console.log(c?'ok  ':'FAIL',m)};
(async()=>{const b=await chromium.launch(process.env.HTTPS_PROXY&&!BASE.includes('localhost')?{proxy:{server:process.env.HTTPS_PROXY}}:{});
const user=async(who,login)=>{const c=await b.newContext({viewport:{width:390,height:844},deviceScaleFactor:2,locale:'ar'});c.setDefaultTimeout(15000);
const p=await c.newPage();p.who=who;p.on('dialog',d=>d.accept());p.on('pageerror',e=>console.log('  JS',who,p.url(),e.message.slice(0,120)));p.on('response',r=>{if(r.status()>=500)ok(false,who+' '+r.status()+' '+r.url())});
await go(p,'/locale/ar');await go(p,'/login');await p.fill('#email',login);await p.fill('#password',PASS);await sub(p,()=>p.press('#password','Enter'));ok(!p.url().includes('/login'),who+' signed in');return p};
const go=(p,u)=>p.goto(BASE+u,{waitUntil:'domcontentloaded'});
const sub=async(p,f)=>{await Promise.all([p.waitForNavigation({waitUntil:'domcontentloaded'}),f()])};
const has=async(p,t,m)=>ok((await p.content()).includes(t),`${p.who}: ${m||t}`);
const snap=(p,f)=>p.screenshot({path:`e2e-${f}.png`});
const act=async(p,sel,m)=>{const l=p.locator(sel).first();if(!await l.count()){ok(false,m+' (button not found)');return}await sub(p,()=>l.click());ok(true,m)};
try{
const pat=await user('patient','e2e-patient@mostashfaon.test'),ph=await user('pharmacy','e2e-pharmacy@mostashfaon.test'),co=await user('courier','e2e-courier@mostashfaon.test');
await go(pat,'/client/addresses');if(!(await pat.content()).includes('E2E street')){await go(pat,'/client/addresses/create');await pat.selectOption('[name=city_id]',{index:1});await pat.waitForFunction(()=>document.querySelector('[name=area_id]').options.length>1);await pat.selectOption('[name=area_id]',{index:1});await pat.fill('[name=address]','E2E street 5');await sub(pat,()=>pat.locator('form:has([name=address]) [type=submit]').click())}
await has(pat,'E2E street','address saved');
const request=async()=>{await go(pat,'/client/medicine-requests/create?pharmacy_id='+PID);await pat.waitForTimeout(800);
 if(!await pat.locator('.medicine-select').count())await pat.locator('#addMedicineBtn,#add-medicine,button:has-text("دواء")').first().click();
 await pat.locator('.medicine-select + .select2').first().click();await pat.keyboard.type('panadol',{delay:40});await pat.locator('.select2-results__option--selectable,.select2-results__option[data-select2-id]').first().click();
 await pat.locator('.medicine-qty').first().fill('2');if(await pat.locator('select[name=client_address_id]').count())await pat.selectOption('select[name=client_address_id]',{index:1});
 await pat.fill('[name=note]','E2E test');await snap(pat,'1-request');await sub(pat,()=>pat.locator('#medicineRequestForm [type=submit]').click());
 await go(ph,'/pharmacy/requests');const ids=await ph.$$eval('a[href*="/offers/create/"]',a=>a.map(x=>+x.href.split('/').pop()));return Math.max(...ids)};
const offer=async id=>{await go(ph,'/admin/offers/create/'+id);await ph.waitForTimeout(800);if(!await ph.locator('.offer-price').count())await ph.click('#addAllLinesBtn');await ph.locator('.offer-price').first().fill('40');await ph.fill('[name=visit_price]','15');await ph.selectOption('#delivery_minutes','60');await ph.fill('#offer_note','E2E pharmacy message');
 ok(await ph.inputValue('#total_price')==='95.00','offer total 2×40+15 = '+await ph.inputValue('#total_price'));await snap(ph,'2-offer');await sub(ph,()=>ph.locator('#offerForm button[type=submit]').click())};
const accept=async()=>{await go(pat,'/client/offers');await has(pat,'E2E pharmacy message','sees the pharmacy message');await has(pat,'خلال ساعة','sees the delivery time');await snap(pat,'3-offers');await act(pat,'form[action$="/accept"] button','patient accepts the offer');
 await go(ph,'/pharmacy/orders');return Math.max(...await ph.$$eval('form[action*="/pharmacy/orders/"]',f=>f.map(x=>+x.action.split('/orders/')[1].split('/')[0])))};
const P=(o,r)=>`form[action$="/pharmacy/orders/${o}/${r}"] button`,D=(o,r)=>`form[action$="/delivery/orders/${o}/${r}"] button`;
const phx=async(o,r,m)=>{await go(ph,'/pharmacy/orders');await act(ph,P(o,r),m)};
const cox=async(o,tab,r,m)=>{await go(co,'/delivery/orders?tab='+tab);await act(co,D(o,r),m)};
const rid=await request();ok(rid>0,'request reached the pharmacy: '+rid);await offer(rid);const o=await accept();console.log('order',o);
await go(co,'/delivery/orders?tab=available');await has(co,'#'+o,'order is offered');ok(!(await co.content()).includes('01000000004'),'courier: patient phone hidden before taking');
await cox(o,'available','take','courier takes it');await go(co,'/delivery/orders?tab=mine');await has(co,'01000000004','patient phone after taking');await has(co,'E2E street','patient address after taking');
await phx(o,'ready','pharmacy marks ready');await go(co,'/delivery/orders?tab=mine');await has(co,'جاهز','sees Ready');await snap(co,'4-courier');
await cox(o,'mine','status','courier collects');
await go(co,'/delivery/orders?tab=mine');await co.locator('details:has(form[action$="/'+o+'/problem"]) summary').first().click();await sub(co,()=>co.locator(D(o,'problem')).first().click());ok(true,'courier reports a failed delivery');
await go(pat,'/client/orders');await has(pat,'المريض لا يرد','sees why delivery failed');await snap(pat,'5-problem');
await phx(o,'take-back','pharmacy takes it back');await cox(o,'available','take','courier takes it again');await cox(o,'mine','status','courier collects again');await cox(o,'mine','status','courier delivers');
await go(co,'/delivery/orders?tab=cash');await has(co,'95.00','owes 95.00');await snap(co,'6-cash');
await phx(o,'settle-cash','pharmacy receives the cash');await go(co,'/delivery/orders?tab=cash');ok(!(await co.content()).includes('#'+o+'<'),'courier: owes nothing for it');
await go(pat,'/client/orders');const rv=pat.locator(`form[action$="/client/orders/${o}/review"]:visible`).first();if(await rv.count()){const r=rv.locator('[name=rating]');const t=await r.first().evaluate(e=>e.tagName+e.type);if(t.startsWith('SELECT'))await r.selectOption('5');else await rv.locator('[name=rating][value="5"]').evaluate(e=>{e.checked=true});if(await rv.locator('[name=comment]').count())await rv.locator('[name=comment]').fill('E2E review');await sub(pat,()=>rv.locator('[type=submit]').first().click());ok(true,'patient reviews')}else ok(false,'review form not found');
await go(ph,'/pharmacy/reports');await has(ph,'95.00','report has the sale');await has(ph,'E2E review','report has the review');await snap(ph,'7-report');
await go(ph,`/pharmacy/orders/${o}/invoice`);await has(ph,'95.00','invoice total');
const r2=await request();ok(r2>rid,'second request: '+r2);await offer(r2);const o2=await accept();ok(o2>o,'second order: '+o2);await go(pat,'/client/orders');const cf=`form[action$="/client/orders/${o2}/cancel"]`;const dt=pat.locator(`details:has(${cf}) summary:visible`).first();if(await dt.count())await dt.click();await act(pat,cf+' button:visible','patient cancels the second order');
await go(ph,'/pharmacy/orders');await has(ph,'ألغاه المريض','sees the cancellation');
}catch(e){ok(false,'stopped: '+e.message.split('\n').slice(0,4).join(' | '));for(const c of b.contexts())for(const p of c.pages())await p.screenshot({path:'e2e-stop-'+p.who+'.png'})}
console.log(`${n-bad}/${n} passed`);await b.close();process.exit(bad?1:0)})()
