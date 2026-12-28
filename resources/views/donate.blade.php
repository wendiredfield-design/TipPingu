<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Donasi</title><style>body{font-family:system-ui;max-width:640px;margin:auto;padding:16px}input,textarea,select,button{width:100%;box-sizing:border-box;padding:10px;margin:4px 0}img{max-width:100%}</style></head><body>
<h1>Dukung {{ $creator->display_name }}</h1>
<form id="f">
<input name="donor_name" placeholder="Nama" maxlength="50" required>
<input name="amount" type="number" min="{{ (int) $creator->min_amount }}" placeholder="Nominal (min {{ (int) $creator->min_amount }})" required>
<textarea name="message" placeholder="Pesan" maxlength="{{ $creator->max_message_length }}"></textarea>
<button>Bayar QRIS</button>
</form>
<p id="s"></p><img id="qr" alt="Kode QRIS" hidden>
<script>
f.onsubmit = async (e) => {
  e.preventDefault();
  const b = f.querySelector('button'); b.disabled = true;
  try {
    const r = await fetch('/api/donations', {method:'POST', headers:{'Content-Type':'application/json', Accept:'application/json'},
      body: JSON.stringify({...Object.fromEntries(new FormData(f)), username: @json($creator->username)})});
    const d = await r.json();
    if (!r.ok) throw new Error(d.message);
    qr.src = d.payment_url_or_qr; qr.hidden = false;
    s.textContent = 'Scan sebelum ' + new Date(d.expires_at).toLocaleTimeString('id-ID');
  } catch (err) { s.textContent = err.message; }
  b.disabled = false;
};
</script></body></html>
