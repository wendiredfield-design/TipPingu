<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Donasi</title><style>body{font-family:system-ui;max-width:640px;margin:auto;padding:16px}input,textarea,select,button{width:100%;box-sizing:border-box;padding:10px;margin:4px 0}img{max-width:100%}</style></head><body>
<h1>Dashboard</h1>
<form id="login"><input name="email" type="email" placeholder="Email" required><input name="password" type="password" placeholder="Password" required><button>Masuk</button></form>
<div id="app" hidden>
<p id="url"></p>
<button id="skip">Skip alert</button><button id="regen">Ganti token overlay</button>
<select id="status"><option value="">Semua status</option><option>paid</option><option>pending</option><option>expired</option><option>failed</option></select>
<input id="date" type="date"><div id="list"></div></div>
<p id="note"></p>
<script>
let token, sure = false;
const call = async (path, body, method = 'GET') => {
  const r = await fetch('/api/' + path, {method, body: body && JSON.stringify(body),
    headers: {Accept:'application/json', 'Content-Type':'application/json', ...(token && {Authorization: 'Bearer ' + token})}});
  const d = await r.json();
  if (!r.ok) { note.textContent = d.message; throw new Error(d.message); }
  return d;
};
async function load() {
  const d = await call(`creator/donations?status=${status.value}&date=${date.value}`);
  url.textContent = d.overlay_url;
  list.replaceChildren(...d.data.map(x => {
    const p = document.createElement('p');
    p.textContent = `${x.donor_name} | Rp${Number(x.gross_amount).toLocaleString('id-ID')} | ${x.status} | ${x.message ?? ''}`;
    if (x.status === 'paid') {
      const b = document.createElement('button'); b.textContent = 'Replay';
      b.onclick = () => call(`creator/overlay/replay/${x.id}`, null, 'POST'); p.append(b);
    }
    return p;
  }));
}
login.onsubmit = async (e) => {
  e.preventDefault();
  token = (await call('login', Object.fromEntries(new FormData(login)), 'POST')).token;
  login.hidden = true; app.hidden = false; note.textContent = ''; load();
};
status.onchange = date.onchange = load;
skip.onclick = () => call('creator/overlay/skip', null, 'POST');
regen.onclick = async () => {
  if (!sure) { sure = true; regen.textContent = 'Klik lagi untuk konfirmasi'; return; }
  await call('creator/overlay/regenerate-token', null, 'POST');
  sure = false; regen.textContent = 'Ganti token overlay'; load();
};
</script></body></html>
