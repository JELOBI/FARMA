<!DOCTYPE html>
<html lang="bs">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">
<title>Unos — Farma</title>
<style>
  :root{
    --ink:#242118;
    --paper:#F6F3EC;
    --paper-raised:#FFFFFF;
    --pasture:#3D5C3A;
    --pasture-dark:#2A4028;
    --barn:#963A34;
    --barn-dark:#7A2D28;
    --slate:#5B6B72;
    --amber:#B8863B;
    --line:#D9D2C0;
    --radius:14px;
  }
  *{box-sizing:border-box;}
  body{
    margin:0;
    background:var(--paper);
    color:var(--ink);
    font-family:'Work Sans',-apple-system,BlinkMacSystemFont,'Segoe UI',sans-serif;
    -webkit-font-smoothing:antialiased;
    padding-bottom:60px;
  }
  header{
    padding:28px 20px 20px;
    border-bottom:2px solid var(--ink);
    background:var(--paper);
    position:sticky;
    top:0;
    z-index:5;
  }
  header .eyebrow{
    font-family:'IBM Plex Mono',monospace;
    font-size:12px;
    letter-spacing:.14em;
    text-transform:uppercase;
    color:var(--pasture-dark);
    margin:0 0 6px;
  }
  header h1{
    margin:0;
    font-size:26px;
    font-weight:800;
    letter-spacing:-0.01em;
  }
  main{max-width:520px;margin:0 auto;padding:20px;}
  .card{
    background:var(--paper-raised);
    border:1.5px solid var(--line);
    border-radius:var(--radius);
    padding:20px;
    margin-bottom:16px;
  }
  .field-label{
    display:block;
    font-family:'IBM Plex Mono',monospace;
    font-size:11px;
    letter-spacing:.1em;
    text-transform:uppercase;
    color:var(--slate);
    margin-bottom:10px;
  }
  .chip-grid{
    display:grid;
    grid-template-columns:repeat(auto-fill,minmax(64px,1fr));
    gap:8px;
    margin-bottom:4px;
  }
  .chip{
    border:2px solid var(--line);
    background:var(--paper);
    border-radius:10px;
    padding:12px 4px;
    text-align:center;
    font-weight:700;
    font-size:16px;
    cursor:pointer;
    user-select:none;
    transition:border-color .12s, background .12s, transform .06s;
  }
  .chip:active{transform:scale(.96);}
  .chip.selected{
    border-color:var(--pasture);
    background:var(--pasture);
    color:#fff;
  }
  .status-grid{
    display:grid;
    grid-template-columns:1fr 1fr;
    gap:10px;
  }
  .status-chip{
    border:2px solid var(--line);
    background:var(--paper);
    border-radius:10px;
    padding:14px 10px;
    cursor:pointer;
    user-select:none;
    transition:border-color .12s, background .12s;
  }
  .status-chip .code{
    display:block;
    font-family:'IBM Plex Mono',monospace;
    font-size:10px;
    letter-spacing:.08em;
    opacity:.65;
    margin-bottom:4px;
  }
  .status-chip .name{font-weight:700;font-size:14.5px;}
  .status-chip.selected{border-color:var(--barn);background:#FBEFEC;}
  .status-chip.selected .code{color:var(--barn-dark);}
  .subfields{display:none;}
  .subfields.active{display:block;}
  label.text-label{
    display:block;
    font-size:13.5px;
    font-weight:600;
    margin:14px 0 6px;
  }
  input[type=text], input[type=number], select{
    width:100%;
    padding:13px 12px;
    font-size:16px;
    border:1.5px solid var(--line);
    border-radius:10px;
    background:var(--paper);
    color:var(--ink);
    font-family:inherit;
  }
  input:focus, select:focus, .chip:focus-visible, .status-chip:focus-visible{
    outline:3px solid var(--amber);
    outline-offset:1px;
  }
  .color-swatches{display:flex;gap:8px;flex-wrap:wrap;}
  .swatch{
    display:flex;align-items:center;gap:6px;
    border:2px solid var(--line);
    border-radius:20px;
    padding:8px 14px 8px 8px;
    cursor:pointer;
    font-size:14px;
    font-weight:600;
  }
  .swatch .dot{width:16px;height:16px;border-radius:50%;border:1px solid rgba(0,0,0,.15);}
  .swatch.selected{border-color:var(--ink);background:#00000008;}
  .gender-toggle{display:flex;gap:10px;}
  .gender-toggle .chip{flex:1;}
  .submit-btn{
    width:100%;
    padding:16px;
    font-size:16px;
    font-weight:800;
    letter-spacing:.02em;
    border:none;
    border-radius:12px;
    background:var(--pasture);
    color:#fff;
    cursor:pointer;
    margin-top:6px;
  }
  .submit-btn:active{background:var(--pasture-dark);}
  .submit-btn:disabled{background:#B7B2A2;cursor:not-allowed;}
  .summary-panel{
    background:var(--ink);
    color:var(--paper);
    border-radius:var(--radius);
    padding:20px;
    display:none;
  }
  .summary-panel.active{display:block;}
  .summary-panel .eyebrow{
    font-family:'IBM Plex Mono',monospace;
    font-size:11px;
    letter-spacing:.12em;
    text-transform:uppercase;
    color:#B8C9A8;
    margin:0 0 10px;
  }
  .summary-row{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #ffffff22;font-size:14.5px;}
  .summary-row:last-child{border-bottom:none;}
  .summary-row span:first-child{color:#B8C9A8;}
  .summary-actions{display:flex;gap:10px;margin-top:16px;}
  .summary-actions button{flex:1;padding:13px;border-radius:10px;font-weight:700;font-size:14.5px;border:none;cursor:pointer;}
  .btn-confirm{background:var(--pasture);color:#fff;}
  .btn-edit{background:#ffffff22;color:#fff;}
  .toast{
    position:fixed;left:20px;right:20px;bottom:20px;
    max-width:480px;margin:0 auto;
    background:var(--pasture-dark);color:#fff;
    padding:16px 18px;border-radius:12px;
    font-weight:600;font-size:14.5px;
    display:none;
    box-shadow:0 8px 24px rgba(0,0,0,.2);
  }
  .toast.show{display:block;}
  .toast.error{background:var(--barn-dark);}
  .error-text{color:var(--barn-dark);font-size:12.5px;margin-top:4px;display:none;}
  .error-text.show{display:block;}
  .hidden{display:none !important;}
</style>
</head>
<body>
<header>
  <p class="eyebrow">Dnevna evidencija · farma</p>
  <h1>Novi unos</h1>
</header>

<main>
  <form id="entryForm" novalidate>
    <div class="card">
      <span class="field-label">Staja</span>
      <div class="chip-grid" id="stajaGrid">
        @for ($i = 1; $i <= $stajeCount; $i++)
          <div class="chip" data-value="{{ $i }}" tabindex="0">{{ $i }}</div>
        @endfor
      </div>
    </div>

    <div class="card">
      <span class="field-label">Status</span>
      <div class="status-grid" id="statusGrid">
        @foreach ($statuses as $code => $s)
          <div class="status-chip" data-code="{{ $code }}" data-newlamb="{{ $s['is_new_lamb'] ? 1 : 0 }}" data-father="{{ $s['requires_father'] ? 1 : 0 }}" tabindex="0">
            <span class="code">{{ $code }}</span>
            <span class="name">{{ $s['naziv'] }}</span>
          </div>
        @endforeach
      </div>
    </div>

    <div class="card subfields" id="lambFields">
      <span class="field-label">Podaci o janjetu</span>
      <label class="text-label" for="interniBroj">Interni broj (na markici)</label>
      <input type="number" id="interniBroj" inputmode="numeric" placeholder="npr. 8">
      <label class="text-label">Boja markice</label>
      <div class="color-swatches" id="colorSwatches">
        <div class="swatch" data-value="ZELENA"><span class="dot" style="background:#3D5C3A"></span>Zelena</div>
        <div class="swatch" data-value="CRVENA"><span class="dot" style="background:#963A34"></span>Crvena</div>
        <div class="swatch" data-value="ZUTA"><span class="dot" style="background:#C9A227"></span>Žuta</div>
        <div class="swatch" data-value="PLAVA"><span class="dot" style="background:#3B6EA5"></span>Plava</div>
        <div class="swatch" data-value="NARANDZASTA"><span class="dot" style="background:#C9691F"></span>Narandžasta</div>
      </div>
      <label class="text-label">Pol</label>
      <div class="gender-toggle">
        <div class="chip" data-gender="R" tabindex="0">Žensko</div>
        <div class="chip" data-gender="E" tabindex="0">Mušlo</div>
      </div>
    </div>

    <div class="card subfields" id="sheepFields">
      <span class="field-label">Broj ovce</span>
      <label class="text-label" for="zadnjih5">Zadnjih 5 brojeva sa CIPS markice</label>
      <input type="number" id="zadnjih5" inputmode="numeric" placeholder="npr. 56313">
    </div>

    <div class="card subfields" id="fatherField">
      <label class="text-label" for="fathersId">Otac (interni broj ili puni CIPS)</label>
      <input type="text" id="fathersId" placeholder="npr. 068 ili BA42-01479310">
    </div>

    <div class="card subfields" id="motherField">
      <label class="text-label" for="mothersId">Majka (interni broj ili puni CIPS)</label>
      <input type="text" id="mothersId" placeholder="npr. 45231 ili BA42-01470001">
    </div>

    <div class="card">
      <label class="text-label" for="napomena">Napomena (opciono)</label>
      <input type="text" id="napomena" placeholder="dodatna informacija...">
      <label class="text-label" for="enteredBy">Tvoje ime</label>
      <input type="text" id="enteredBy" placeholder="npr. Adnan" autocomplete="name">
    </div>

    <div class="error-text" id="formError"></div>
    <button type="button" class="submit-btn" id="reviewBtn">Pregledaj unos</button>
  </form>

  <div class="summary-panel" id="summaryPanel">
    <p class="eyebrow">Provjeri prije slanja</p>
    <div id="summaryRows"></div>
    <div class="summary-actions">
      <button class="btn-edit" id="editBtn">Izmijeni</button>
      <button class="btn-confirm" id="confirmBtn">Potvrdi i pošalji</button>
    </div>
  </div>
</main>

<div class="toast" id="toast"></div>

<script>
const stajaGrid = document.getElementById('stajaGrid');
const statusGrid = document.getElementById('statusGrid');
const lambFields = document.getElementById('lambFields');
const sheepFields = document.getElementById('sheepFields');
const fatherField = document.getElementById('fatherField');
const motherField = document.getElementById('motherField');
const form = document.getElementById('entryForm');
const summaryPanel = document.getElementById('summaryPanel');
const summaryRows = document.getElementById('summaryRows');
const formError = document.getElementById('formError');
const toast = document.getElementById('toast');

let state = { staja: null, statusCode: null, isNewLamb: false, requiresFather: false, gender: null, color: null };

function selectSingle(container, selector, cls='selected'){
  container.querySelectorAll(selector).forEach(el => {
    el.addEventListener('click', () => {
      container.querySelectorAll(selector).forEach(x => x.classList.remove(cls));
      el.classList.add(cls);
      el.dispatchEvent(new CustomEvent('picked', {bubbles:true}));
    });
    el.addEventListener('keydown', e => { if(e.key==='Enter' || e.key===' '){ e.preventDefault(); el.click(); }});
  });
}

selectSingle(stajaGrid, '.chip');
stajaGrid.addEventListener('picked', e => { state.staja = e.target.dataset.value; });
selectSingle(statusGrid, '.status-chip');
statusGrid.addEventListener('picked', e => {
  const el = e.target.closest('.status-chip');
  state.statusCode = el.dataset.code;
  state.isNewLamb = el.dataset.newlamb === '1';
  state.requiresFather = el.dataset.father === '1';
  lambFields.classList.toggle('active', state.isNewLamb);
  sheepFields.classList.toggle('active', !state.isNewLamb);
  fatherField.classList.toggle('active', state.requiresFather);
  motherField.classList.toggle('active', state.isNewLamb);
});
selectSingle(document.getElementById('colorSwatches'), '.swatch');
document.getElementById('colorSwatches').addEventListener('picked', e => { state.color = e.target.closest('.swatch').dataset.value; });
document.querySelectorAll('#lambFields .gender-toggle .chip').forEach(el => {
  el.addEventListener('click', () => {
    document.querySelectorAll('#lambFields .gender-toggle .chip').forEach(x=>x.classList.remove('selected'));
    el.classList.add('selected');
    state.gender = el.dataset.gender;
  });
});

function val(id){ return document.getElementById(id).value.trim(); }
function buildPayload(){
  return {
    staja: state.staja,
    status_kod: state.statusCode,
    interni_broj: val('interniBroj'),
    boja: state.color,
    gender: state.gender,
    zadnjih_5_brojeva_id: val('zadnjih5'),
    fathers_id: val('fathersId'),
    mothers_id: val('mothersId'),
    napomena: val('napomena'),
    entered_by: val('enteredBy'),
  };
}
function validateClientSide(p){
  if(!p.staja) return 'Izaberi staju.';
  if(!p.status_kod) return 'Izaberi status.';
  if(!p.entered_by) return 'Upiši svoje ime.';
  if(state.isNewLamb){
    if(!p.interni_broj) return 'Upiši interni broj janjeta.';
    if(!p.boja) return 'Izaberi boju markice.';
    if(!p.gender) return 'Izaberi pol.';
    if(!p.mothers_id) return 'Upiši podatak o majci.';
  } else {
    if(!p.zadnjih_5_brojeva_id) return 'Upiši zadnjih 5 brojeva CIPS markice.';
  }
  if(state.requiresFather && !p.fathers_id) return 'Za ovaj status je potreban broj oca.';
  return null;
}
function statusName(code){
  const el = statusGrid.querySelector(`[data-code="${code}"] .name`);
  return el ? el.textContent : code;
}

document.getElementById('reviewBtn').addEventListener('click', () => {
  const payload = buildPayload();
  const err = validateClientSide(payload);
  if(err){
    formError.textContent = err;
    formError.classList.add('show');
    return;
  }
  formError.classList.remove('show');

  const rows = [
    ['Staja', payload.staja],
    ['Status', statusName(payload.status_kod)],
  ];
  if(state.isNewLamb){
    rows.push(['Oznaka', `${payload.interni_broj} ${payload.boja}`]);
    rows.push(['Pol', payload.gender === 'R' ? 'Žensko' : 'Mušlo']);
    rows.push(['Majka', payload.mothers_id]);
  } else {
    rows.push(['Broj ovce', payload.zadnjih_5_brojeva_id]);
  }
  if(payload.fathers_id) rows.push(['Otac', payload.fathers_id]);
  if(payload.napomena) rows.push(['Napomena', payload.napomena]);
  rows.push(['Uneseno od', payload.entered_by]);

  summaryRows.innerHTML = rows.map(([k,v]) => `<div class="summary-row"><span>${k}</span><span>${v}</span></div>`).join('');
  form.classList.add('hidden');
  summaryPanel.classList.add('active');
});

document.getElementById('editBtn').addEventListener('click', () => {
  summaryPanel.classList.remove('active');
  form.classList.remove('hidden');
});

document.getElementById('confirmBtn').addEventListener('click', async () => {
  const btn = document.getElementById('confirmBtn');
  btn.disabled = true;
  btn.textContent = 'Šaljem...';

  try{
    const res = await fetch('{{ url("/unos-farme") }}', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
      },
      body: JSON.stringify(buildPayload()),
    });
    const data = await res.json();

    if(!res.ok || !data.success){
      showToast('Greška: provjeri unesene podatke.', true);
      btn.disabled = false;
      btn.textContent = 'Potvrdi i pošalji';
      return;
    }

    showToast('Sačuvano. Hvala!');
    resetForm();
  }catch(e){
    showToast('Nema konekcije. Pokušaj ponovo.', true);
    btn.disabled = false;
    btn.textContent = 'Potvrdi i pošalji';
  }
});

function showToast(msg, isError=false){
  toast.textContent = msg;
  toast.classList.toggle('error', isError);
  toast.classList.add('show');
  setTimeout(() => toast.classList.remove('show'), 3200);
}

function resetForm(){
  state = { staja: null, statusCode: null, isNewLamb: false, requiresFather: false, gender: null, color: null };
  form.reset();
  document.querySelectorAll('.chip.selected, .status-chip.selected, .swatch.selected').forEach(el => el.classList.remove('selected'));
  lambFields.classList.remove('active');
  sheepFields.classList.remove('active');
  fatherField.classList.remove('active');
  motherField.classList.remove('active');
  summaryPanel.classList.remove('active');
  form.classList.remove('hidden');
  document.getElementById('confirmBtn').disabled = false;
  document.getElementById('confirmBtn').textContent = 'Potvrdi i pošalji';
}
</script>
</body>
</html>