<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Donasi</title><style>
body{background:transparent;margin:0;font-family:system-ui;color:#fff;text-align:center;overflow:hidden}
#box{margin:24px;padding:20px;border-radius:16px;background:#1f1b2ee6;opacity:0;transform:translateY(-30px);transition:.4s;overflow-wrap:anywhere}
#box.on{opacity:1;transform:none}#h{font-size:32px;font-weight:700;color:#ffd166}#m{font-size:24px}
</style></head><body><div id="box"><div id="h"></div><div id="m"></div></div>
<script src="https://cdn.jsdelivr.net/npm/pusher-js@8.4.0/dist/web/pusher.min.js"></script>
<script>
const token = @json($creator->overlay_token), api = `/api/overlay/${token}`;
const queue = [], done = new Map();
let current = null, audio;
const add = (a, live) => {
  if (live) done.delete(a.id);
  if (Date.now() - (done.get(a.id) || 0) < 30000 || current?.id === a.id || queue.some(q => q.id === a.id)) return;
  queue.push(a); next();
};
const ack = (id, state) => fetch(`${api}/ack/${id}`, {method:'POST', headers:{'Content-Type':'application/json'}, body: JSON.stringify({state})}).catch(() => {});
function chime() {
  audio ??= new AudioContext(); audio.resume();
  [880, 1320].forEach((freq, i) => {
    const o = audio.createOscillator(), g = audio.createGain(), t = audio.currentTime + i * .15;
    o.frequency.value = freq; g.gain.setValueAtTime(.2, t); g.gain.exponentialRampToValueAtTime(.001, t + .5);
    o.connect(g).connect(audio.destination); o.start(t); o.stop(t + .5);
  });
}
function next() {
  if (current || !queue.length) return;
  const a = current = queue.shift();
  h.textContent = `${a.name} • Rp${a.amount.toLocaleString('id-ID')}`;
  m.textContent = a.message; box.classList.add('on'); ack(a.id, 'playing'); chime();
  let spoken = !(a.tts && window.speechSynthesis), waited = false;
  const finish = () => { if (spoken && waited && current === a) end(true); };
  a.timers = [setTimeout(() => { waited = true; finish(); }, 7000), setTimeout(() => current === a && end(true), 30000)];
  if (!spoken) {
    const u = new SpeechSynthesisUtterance(`${a.name} memberi ${a.amount} rupiah. ${a.message}`);
    u.lang = 'id-ID'; u.onend = u.onerror = () => { spoken = true; finish(); };
    setTimeout(() => current === a && speechSynthesis.speak(u), 700);
  }
}
function end(played) {
  const a = current; current = null; a.timers.forEach(clearTimeout);
  window.speechSynthesis?.cancel(); box.classList.remove('on'); done.set(a.id, Date.now());
  if (played) ack(a.id, 'played');
  setTimeout(next, 600);
}
const sync = () => fetch(`${api}/pending`).then(r => r.json()).then(r => r.data.forEach(a => add(a))).catch(() => {});
const pusher = new Pusher(@json(config('broadcasting.connections.reverb.key')), {
  cluster: 'mt1', wsHost: location.hostname, wsPort: Number(location.port || 80), wssPort: Number(location.port || 443),
  forceTLS: location.protocol === 'https:', enabledTransports: ['ws', 'wss']
});
const ch = pusher.subscribe(`overlay.${token}`);
ch.bind('alert', a => add(a, true));
ch.bind('skip', ({id}) => {
  const i = queue.findIndex(q => q.id === id);
  if (i > -1) queue.splice(i, 1);
  if (current?.id === id) end(false);
});
let delay = 1000, timer;
pusher.connection.bind('state_change', ({current: state}) => {
  clearTimeout(timer);
  if (state === 'connected') { delay = 1000; sync(); }
  else if (['unavailable', 'failed', 'disconnected'].includes(state)) {
    timer = setTimeout(() => pusher.connect(), delay); delay = Math.min(delay * 2, 30000);
  }
});
setInterval(sync, 20000); sync();
</script></body></html>
