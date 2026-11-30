// Safe browser QA using a fresh local Chromium profile. No real leads are sent.
import { spawn } from 'node:child_process';
import { mkdir, readFile, writeFile } from 'node:fs/promises';

const base = `https://${process.env.REPLIT_DEV_DOMAIN}`;
const output = 'generated-artifacts';
const previous = process.argv.includes('--menu-only') ? JSON.parse(await readFile(`${output}/final-browser-qa.json`, 'utf8')) : null;
await mkdir(output, { recursive: true });
const chrome = spawn('chromium', ['--headless', '--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu', '--remote-debugging-port=0', `--user-data-dir=/tmp/sentra-qa-${process.pid}`, 'about:blank'], { stdio: ['ignore', 'ignore', 'pipe'] });
let ws;
try {
  const endpoint = await new Promise((resolve, reject) => {
    const timer = setTimeout(() => reject(new Error('Chromium did not start')), 15000);
    chrome.stderr.on('data', chunk => {
      const match = String(chunk).match(/DevTools listening on (ws:\/\/[^\s]+)/);
      if (match) { clearTimeout(timer); resolve(match[1]); }
    });
    chrome.on('error', reject);
  });
  const origin = new URL(endpoint).origin.replace('ws:', 'http:');
  const target = await (await fetch(`${origin}/json/new?about:blank`, { method: 'PUT' })).json();
  ws = new WebSocket(target.webSocketDebuggerUrl);
  await new Promise(resolve => ws.addEventListener('open', resolve, { once: true }));
  const pending = new Map();
  const errors = [];
  let id = 0;
  ws.addEventListener('message', event => {
    const message = JSON.parse(event.data);
    if (message.id) {
      const handler = pending.get(message.id);
      pending.delete(message.id);
      if (message.error) handler.reject(new Error(JSON.stringify(message.error)));
      else handler.resolve(message.result);
    } else if (message.method === 'Runtime.exceptionThrown') {
      errors.push(message.params.exceptionDetails.text);
    } else if (message.method === 'Network.responseReceived' && message.params.response.status >= 400) {
      errors.push(`${message.params.response.status} ${message.params.response.url}`);
    }
  });
  const send = (method, params = {}) => new Promise((resolve, reject) => {
    const messageId = ++id;
    pending.set(messageId, { resolve, reject });
    ws.send(JSON.stringify({ id: messageId, method, params }));
  });
  const evaluate = async expression => {
    const result = await send('Runtime.evaluate', { expression, awaitPromise: true, returnByValue: true });
    if (result.exceptionDetails) throw new Error(JSON.stringify(result.exceptionDetails));
    return result.result.value;
  };
  const navigate = async path => {
    await send('Page.navigate', { url: base + path });
    for (let attempt = 0; attempt < 40; attempt++) {
      await new Promise(resolve => setTimeout(resolve, 100));
      if (await evaluate(`document.readyState === 'complete' && location.pathname === ${JSON.stringify(path)}`)) return;
    }
    throw new Error(`Navigation did not settle: ${path}`);
  };
  await send('Page.enable');
  await send('Runtime.enable');
  await send('Network.enable');
  await send('Network.setCacheDisabled', { cacheDisabled: true });
  const routes = ['/', '/lasik-surgery-cost-mumbai/', '/lasik-side-effects-risks/', '/dr-shraddha-sureka-modi/', '/faq/', '/blog/screen-time-after-lasik/', '/am-i-eligible-for-lasik/'];
  const layouts = previous?.layouts || [];
  for (const width of previous ? [] : [1440, 768, 390]) {
    await send('Emulation.setDeviceMetricsOverride', { width, height: 900, deviceScaleFactor: 1, mobile: width === 390 });
    for (const path of routes) {
      await navigate(path);
      const result = await evaluate(`({title: document.title, h1:document.querySelectorAll('main h1').length, viewport:innerWidth, pageWidth:document.documentElement.scrollWidth, brokenImages:[...document.querySelectorAll('main img')].filter(i=>i.complete&&!i.naturalWidth).map(i=>i.getAttribute('src'))})`);
      layouts.push({ width, path, ...result });
    }
  }
  await send('Emulation.setDeviceMetricsOverride', { width: 390, height: 900, deviceScaleFactor: 1, mobile: true });
  await navigate('/');
  const menu = await evaluate(`(()=>{const d=document.querySelector('details.mobile-menu'),s=d?.querySelector('summary');if(!s)return {found:false};s.click();const expanded=String(d.open);s.click();return {found:true,kind:'native details',expanded,closed:String(d.open)};})()`);
  await navigate('/faq/');
  const faq = previous?.faq || await evaluate(`(()=>{
    const search=document.querySelector('[data-faq-search]');
    const visible=()=>[...document.querySelectorAll('[data-faq-item]')].filter(x=>!x.hidden).length;
    const initial=visible();search.value='cornea';search.dispatchEvent(new Event('input',{bubbles:true}));const searched=visible();
    const answer=[...document.querySelectorAll('[data-faq-item]')].find(x=>!x.hidden);if(answer)answer.querySelector('summary')?.click();
    const opened=!!answer?.open;search.value='';search.dispatchEvent(new Event('input',{bubbles:true}));
    const filters=[...document.querySelectorAll('[data-faq-filter]')];filters.find(x=>x.dataset.faqFilter!=='all')?.click();const filtered=visible();
    filters.find(x=>x.dataset.faqFilter==='all')?.click();const restored=visible();return {initial,searched,opened,filtered,restored};
  })()`);
  await navigate('/am-i-eligible-for-lasik/');
  const quiz = previous?.quiz || await evaluate(`(async()=>{
    const root=document.querySelector('[data-eligibility-quiz]'), form=root.querySelector('form');
    const requests=[];window.fetch=async(url,options)=>{requests.push({url:String(url),body:options.body});return new Response(JSON.stringify({ok:true}),{status:200,headers:{'Content-Type':'application/json'}});};
    form.requestSubmit();await new Promise(r=>setTimeout(r,30));const emptyBlocked=requests.length===0&&root.querySelector('[data-quiz-result]').hidden;
    for(const s of form.querySelectorAll('select'))s.value=[...s.options].find(o=>o.value)?.value||'';
    form.elements.name.value='QA Interface Only';form.elements.phone.value='9000000000';
    for(const c of form.querySelectorAll('input[type=checkbox]'))c.checked=true;
    form.elements.consent.checked=false;form.requestSubmit();await new Promise(r=>setTimeout(r,30));const consentBlocked=requests.length===0;
    form.elements.consent.checked=true;form.elements.q1.value='Under 18';form.requestSubmit();await new Promise(r=>setTimeout(r,80));
    return {transport:'intercepted in this browser; no request reached the server',emptyBlocked,consentBlocked,requests:requests.length,answersExcluded:requests.every(r=>!/(?:^|&)q[1-8]=/.test(r.body)),result:root.querySelector('[data-quiz-result-title]').textContent,visible:!root.querySelector('[data-quiz-result]').hidden,whatsappHost:new URL(root.querySelector('[data-quiz-whatsapp]').href).hostname};
  })()`);
  const screenshot = await send('Page.captureScreenshot', { format: 'png' });
  await writeFile(`${output}/final-quiz-mobile.png`, Buffer.from(screenshot.data, 'base64'));
  const passed = layouts.every(x => x.h1 === 1 && x.pageWidth <= x.viewport + 1 && !x.brokenImages.length) &&
    menu.found && menu.expanded === 'true' && menu.closed === 'false' &&
    faq.searched > 0 && faq.searched < faq.initial && faq.opened && faq.filtered > 0 && faq.filtered < faq.initial && faq.restored === faq.initial &&
    quiz.emptyBlocked && quiz.consentBlocked && quiz.requests === 1 && quiz.answersExcluded && quiz.visible && quiz.result === 'Not the right time to assess surgery' && !errors.length;
  const report = { passed, layouts, menu, faq, quiz, errors };
  await writeFile(`${output}/final-browser-qa.json`, JSON.stringify(report, null, 2) + '\n');
  console.log(JSON.stringify(report, null, 2));
  process.exitCode = passed ? 0 : 1;
} finally {
  ws?.close();
  chrome.kill('SIGTERM');
}
