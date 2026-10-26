const f = document.getElementById('f');
const out = { steps: [], errors: [] };
const wait = (ms) => new Promise((r) => setTimeout(r, ms));
const W = () => f.contentWindow;
const D = () => f.contentDocument;
const $ = (s) => D().querySelector(s);
const $$ = (s) => [...D().querySelectorAll(s)];
const log = (k, v) => out.steps.push(k + '=' + (typeof v === 'string' ? v : JSON.stringify(v)));
function hook() {
    const w = W();
    if (w.__h) return;
    w.__h = 1;
    ['error', 'warn'].forEach((k) => {
        const o = w.console[k].bind(w.console);
        w.console[k] = (...a) => { out.errors.push(k + ': ' + a.map((x) => (x && x.message) ? x.message : String(x)).join(' ').slice(0, 220)); o(...a); };
    });
    w.addEventListener('error', (e) => out.errors.push('ERR ' + e.message + ' @' + (e.filename || '').split('/').pop() + ':' + e.lineno));
    w.addEventListener('unhandledrejection', (e) => out.errors.push('REJ ' + ((e.reason && (e.reason.message || e.reason)) + '').slice(0, 200) + ' url=' + (e.reason && e.reason.config && e.reason.config.url)));
}
f.addEventListener('load', hook);
async function nav(path, ms = 1200) { W().history.pushState({}, '', path); W().dispatchEvent(new PopStateEvent('popstate')); await wait(ms); }
async function until(fn, ms = 4000) { const t = Date.now(); while (Date.now() - t < ms) { try { const v = fn(); if (v) return v; } catch (e) {} await wait(50); } return null; }
function overflow() { const e = D().documentElement; return e.scrollWidth - e.clientWidth; }
function setInput(el, v) { el.value = v; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }
function txt(s) { const e = $(s); return e ? e.textContent.replace(/\s+/g, ' ').trim().slice(0, 120) : null; }
function finish() { document.title = 'RESULT ' + JSON.stringify(out); }
async function start(path, fn) {
    f.src = path;
    await new Promise((r) => f.addEventListener('load', r, { once: true }));
    hook();
    await wait(1500);
    try { await fn(); } catch (e) { out.errors.push('HARNESS ' + e.message); }
    finish();
}
