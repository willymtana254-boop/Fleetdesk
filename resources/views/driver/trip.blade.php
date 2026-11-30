<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f172a">
    <link rel="manifest" href="/d/{{ $token }}/manifest.webmanifest">
    <title>{{ $payload['code'] }} · FleetDesk</title>
    <style>
        * { box-sizing: border-box; -webkit-tap-highlight-color: transparent; }
        body { margin: 0; font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: #f1f5f9; color: #0f172a; }
        header { background: linear-gradient(135deg, #0f172a, #1e293b 60%, #b45309 140%); color: #fff; padding: 20px 18px 22px; }
        .code { font-size: 12px; letter-spacing: .2em; text-transform: uppercase; color: #fbbf24; font-weight: 700; }
        h1 { margin: 6px 0 4px; font-size: 26px; line-height: 1.15; }
        .meta { color: #cbd5e1; font-size: 14px; }
        main { padding: 16px; max-width: 520px; margin: 0 auto; }
        .card { background: #fff; border-radius: 18px; padding: 16px; margin-bottom: 14px; box-shadow: 0 1px 3px rgba(15,23,42,.12); }
        .status { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; padding: 6px 12px; border-radius: 999px; background: #fef3c7; color: #92400e; font-size: 14px; }
        .dot { width: 8px; height: 8px; border-radius: 50%; background: #f59e0b; }
        .steps { display: flex; gap: 6px; margin-top: 14px; }
        .steps div { flex: 1; height: 8px; border-radius: 999px; background: #e2e8f0; }
        .steps div.on { background: #f59e0b; }
        .btns { display: grid; gap: 10px; }
        button, label.btn { font: inherit; font-weight: 700; font-size: 18px; border: 0; border-radius: 16px; min-height: 58px; padding: 12px 16px; background: #f59e0b; color: #0f172a; width: 100%; text-align: center; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; }
        button:disabled { background: #e2e8f0; color: #94a3b8; cursor: not-allowed; }
        label.btn.ghost { background: #0f172a; color: #fff; }
        .banner { border-radius: 14px; padding: 12px 14px; font-size: 14px; font-weight: 600; margin-bottom: 14px; }
        .offline { background: #fee2e2; color: #991b1b; }
        .pending { background: #e0f2fe; color: #075985; }
        .ok { background: #dcfce7; color: #166534; }
        .hidden { display: none; }
        small { color: #64748b; }
        h2 { margin: 0 0 12px; font-size: 13px; letter-spacing: .08em; text-transform: uppercase; color: #64748b; }
    </style>
</head>
<body>
<header>
    <div class="code" id="code"></div>
    <h1 id="route"></h1>
    <div class="meta" id="meta"></div>
</header>

<main>
    <div id="offline" class="banner offline hidden">You are offline. Updates are saved on this phone and will send when the connection returns.</div>
    <div id="pending" class="banner pending hidden"></div>
    <div id="locked" class="banner ok hidden">This trip is closed. No more updates needed. Thank you!</div>

    <div class="card">
        <h2>Trip status</h2>
        <span class="status"><span class="dot"></span><span id="statusLabel"></span></span>
        <div class="steps" id="steps"><div></div><div></div><div></div><div></div></div>
    </div>

    <div class="card" id="actions">
        <h2>Update the trip</h2>
        <div class="btns">
            <button id="b-loaded" data-status="loaded">📦 Loaded</button>
            <button id="b-in_transit" data-status="in_transit">🚚 On the road</button>
            <button id="b-delivered" data-status="delivered">📍 Delivered</button>
        </div>
    </div>

    <div class="card" id="photoCard">
        <h2>Signed delivery note</h2>
        <label class="btn ghost" for="photo">📷 Take / choose photo</label>
        <input id="photo" type="file" accept="image/*" capture="environment" class="hidden">
        <p><small id="photoInfo"></small></p>
    </div>

    <p style="text-align:center"><small>FleetDesk · works without internet</small></p>
</main>

<script>
const T = @json($payload);

const RANK = { created: 0, loaded: 1, in_transit: 2, delivered: 3, closed: 4, cancelled: 99 };
const LABEL = { created: 'Waiting to load', loaded: 'Loaded', in_transit: 'On the road', delivered: 'Delivered', closed: 'Closed', cancelled: 'Cancelled' };
const LS_KEY = 'fd-status-' + T.token;
const $ = (id) => document.getElementById(id);

/* ---------- helpers ---------- */
// crypto.randomUUID only exists on HTTPS; fall back for plain-HTTP testing.
function uuid() {
    if (window.crypto && crypto.randomUUID) return crypto.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
        const r = (Math.random() * 16) | 0;
        return (c === 'x' ? r : (r & 0x3) | 0x8).toString(16);
    });
}
const higher = (a, b) => (RANK[a] >= RANK[b] ? a : b);

/* ---------- tiny IndexedDB queue (survives closing the browser) ---------- */
function openDb() {
    return new Promise((resolve, reject) => {
        const req = indexedDB.open('fleetdesk-driver', 1);
        req.onupgradeneeded = () => req.result.createObjectStore('queue', { keyPath: 'id' });
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
}
async function withStore(mode, fn) {
    const db = await openDb();
    return new Promise((resolve, reject) => {
        const t = db.transaction('queue', mode);
        const req = fn(t.objectStore('queue'));
        t.oncomplete = () => resolve(req ? req.result : undefined);
        t.onerror = () => reject(t.error);
    });
}
const qPut = (item) => withStore('readwrite', (s) => s.put(item));
const qDel = (id) => withStore('readwrite', (s) => s.delete(id));
const qAll = () => withStore('readonly', (s) => s.getAll());

/* ---------- state ---------- */
let serverStatus = higher(T.status, localStorage.getItem(LS_KEY) || 'created');

async function effectiveStatus() {
    const items = (await qAll()).filter((i) => i.token === T.token && i.type === 'event');
    return items.reduce((best, i) => higher(best, i.status), serverStatus);
}

/* ---------- sending ---------- */
let flushing = false;
async function flush() {
    if (flushing || !navigator.onLine) return;
    flushing = true;
    try {
        const items = (await qAll()).sort((a, b) => a.occurred_at.localeCompare(b.occurred_at));
        for (const it of items) {
            let res;
            try {
                if (it.type === 'event') {
                    res = await fetch('/d/' + it.token + '/events', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
                        body: JSON.stringify({ status: it.status, client_uuid: it.id, occurred_at: it.occurred_at }),
                    });
                } else {
                    const fd = new FormData();
                    fd.append('client_uuid', it.id);
                    fd.append('photo', it.blob, 'delivery-note.jpg');
                    res = await fetch('/d/' + it.token + '/photo', { method: 'POST', headers: { Accept: 'application/json' }, body: fd });
                }
            } catch (e) {
                break; // network is down: keep everything, try again later
            }

            const permanentError = res.status >= 400 && res.status < 500 && res.status !== 408 && res.status !== 429;
            if (res.ok || permanentError) {
                if (res.ok && it.type === 'event' && it.token === T.token) {
                    const json = await res.json().catch(() => null);
                    if (json && json.status) serverStatus = higher(serverStatus, json.status);
                    localStorage.setItem(LS_KEY, serverStatus);
                }
                if (res.ok && it.type === 'photo' && it.token === T.token) T.notes += 1;
                await qDel(it.id);
            } else {
                break; // server error (5xx): retry later
            }
        }
    } finally {
        flushing = false;
        render();
    }
}

async function addEvent(status) {
    await qPut({ id: uuid(), type: 'event', token: T.token, status, occurred_at: new Date().toISOString() });
    localStorage.setItem(LS_KEY, higher(await effectiveStatus(), status));
    await render();
    flush();
}

async function compress(file) {
    try {
        const bmp = await createImageBitmap(file);
        const scale = Math.min(1, 1400 / Math.max(bmp.width, bmp.height));
        const canvas = document.createElement('canvas');
        canvas.width = Math.round(bmp.width * scale);
        canvas.height = Math.round(bmp.height * scale);
        canvas.getContext('2d').drawImage(bmp, 0, 0, canvas.width, canvas.height);
        return await new Promise((resolve) => canvas.toBlob((b) => resolve(b || file), 'image/jpeg', 0.72));
    } catch (e) {
        return file;
    }
}

/* ---------- screen ---------- */
async function render() {
    const status = await effectiveStatus();
    const items = (await qAll()).filter((i) => i.token === T.token);
    const rank = RANK[status];

    $('code').textContent = 'Trip ' + T.code;
    $('route').textContent = T.origin + ' → ' + T.destination;
    $('meta').textContent = T.cargo_kg.toLocaleString() + ' kg · ' + T.client + ' · ' + T.plate;
    $('statusLabel').textContent = LABEL[status];

    [...$('steps').children].forEach((el, i) => el.classList.toggle('on', rank >= 1 && i < rank));

    ['loaded', 'in_transit', 'delivered'].forEach((s) => {
        $('b-' + s).disabled = T.locked || rank >= RANK[s];
    });
    $('locked').classList.toggle('hidden', !T.locked);
    $('actions').classList.toggle('hidden', T.locked);
    $('photoCard').classList.toggle('hidden', T.locked);

    $('offline').classList.toggle('hidden', navigator.onLine);

    const waiting = items.length;
    $('pending').classList.toggle('hidden', waiting === 0);
    $('pending').textContent = waiting + (waiting === 1 ? ' update is' : ' updates are') + ' waiting to send…';

    const pendingPhotos = items.filter((i) => i.type === 'photo').length;
    $('photoInfo').textContent = (T.notes + pendingPhotos) > 0
        ? (T.notes > 0 ? T.notes + ' sent' : '') + (pendingPhotos > 0 ? (T.notes > 0 ? ', ' : '') + pendingPhotos + ' waiting to send' : '')
        : 'Take a clear photo of the signed delivery note when you arrive.';
}

document.querySelectorAll('button[data-status]').forEach((btn) => {
    btn.addEventListener('click', () => {
        const status = btn.dataset.status;
        if (confirm('Mark this trip as "' + LABEL[status] + '"?')) addEvent(status);
    });
});

$('photo').addEventListener('change', async (e) => {
    const file = e.target.files && e.target.files[0];
    if (!file) return;
    const blob = await compress(file);
    await qPut({ id: uuid(), type: 'photo', token: T.token, blob, occurred_at: new Date().toISOString() });
    e.target.value = '';
    await render();
    flush();
});

window.addEventListener('online', () => { render(); flush(); });
window.addEventListener('offline', render);
document.addEventListener('visibilitychange', () => { if (!document.hidden) flush(); });
setInterval(flush, 30000);

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('/driver-sw.js', { scope: '/d/' }).catch(() => {});
}

render().then(flush);
</script>
</body>
</html>
