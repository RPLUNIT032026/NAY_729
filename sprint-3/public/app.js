const $ = id => document.getElementById(id);
const state = {admin:false, running:false, events:[], tab:"all", csrf:"", today:""};
const labels = {empty:"Kosong", occupied:"Terisi", maintenance:"Dalam perbaikan"};
let slots=[], activeSlot=null, registering=false, busy=false, reading=false;
let generation=0, reportRequest=0, entryPage=1;
const typeOf = id => id.startsWith("C") ? "Mobil" : "Motor";
const activeSlots = () => slots.filter(s=>s.occupied);
const esc = s => String(s??"").replace(/[&<>"']/g,c=>({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[c]));
function showToast(msg){
  $("toast").textContent=msg;
  $("toast").classList.remove("hidden");
  clearTimeout(showToast.timer);
  showToast.timer=setTimeout(()=>$("toast").classList.add("hidden"),3000);
}
function renderMap(targetId){
  const target=$(targetId); if(!target)return;
  target.innerHTML = `<div class="map-overlay-slots" aria-label="Slot parkir interaktif">
    ${slots.map(s=>{
      const isMotor=s.type==="Motor";
      const index=Number(s.id.split("-")[1])-1;
      const col=index%5, row=Math.floor(index/5);
      const motorX=[14.0,20.3,26.6,32.9,39.2];
      const carX=[64.1,70.4,76.7,83.0,89.3];
      const x=(isMotor?motorX:carX)[col];
      const y=[46.0,57.8][row];
      const icon=s.status==="maintenance" ? "🔧" : s.occupied ? `<img class="vehicle-img" src="assets/${isMotor?"motorcycle-top.svg":"car-top.svg"}" alt="${isMotor?"Motor":"Mobil"}">` : "";
      return `<button type="button" class="parking-slot map-slot ${s.status}" data-slot="${s.id}" style="left:${x}%;top:${y}%" title="${s.id} · ${labels[s.status]}" aria-label="Slot ${s.id}, ${labels[s.status]}">${icon}<span class="slot-code">${s.id}</span></button>`;
    }).join("")}
  </div>`;
  target.querySelectorAll(".parking-slot").forEach(el=>el.addEventListener("click",()=>openSlot(el.dataset.slot)));
}
function renderTable(){const q=$("searchPlate").value.toLowerCase(),type=$("typeFilter").value;let rows;if(state.tab==="all")rows=activeSlots().map(s=>({time:s.since,plate:s.plate,type:s.type,slot:s.id,action:"Parkir",status:"Parkir"}));else rows=state.events.filter(e=>e.action===(state.tab==="in"?"Masuk":"Keluar")).map(e=>({...e,status:e.action}));if(type!=="all")rows=rows.filter(r=>r.type===type);if(q)rows=rows.filter(r=>`${r.plate} ${r.slot}`.toLowerCase().includes(q));const head=$("vehicleHead"),body=$("vehicleBody");head.innerHTML=state.tab==="out"?'<tr><th>No</th><th>Waktu Keluar</th><th>Plat Nomor</th><th>Jenis</th><th>Slot</th><th>Status</th></tr>':state.tab==="in"?'<tr><th>No</th><th>Waktu Masuk</th><th>Plat Nomor</th><th>Jenis</th><th>Slot</th><th>Status</th></tr>':'<tr><th>No</th><th>Plat Nomor</th><th>Jenis</th><th>Slot</th><th>Waktu Masuk</th><th>Status</th></tr>';if(!rows.length){body.innerHTML='<tr><td class="empty-row" colspan="6">Tidak ada data yang cocok.</td></tr>';}else body.innerHTML=rows.slice().reverse().map((r,i)=>`<tr><td>${i+1}</td>${state.tab==="out"?`<td>${r.time||"—"}</td><td>${esc(r.plate)}</td><td>${r.type}</td><td>${r.slot}</td><td><span class="status-badge out">Keluar</span></td>`:state.tab==="in"?`<td>${r.time||"—"}</td><td>${esc(r.plate)}</td><td>${r.type}</td><td>${r.slot}</td><td><span class="status-badge">Masuk</span></td>`:`<td>${esc(r.plate)}</td><td>${r.type}</td><td>${r.slot}</td><td>${r.time||"—"}</td><td><span class="status-badge">Parkir</span></td>`}</tr>`).join("");$("tableCount").textContent=`${rows.length} data`;}
async function api(action,data,params={}) {
  const url='api.php?'+new URLSearchParams({action,...params});
  const opts=data ? {method:'POST',headers:{'Content-Type':'application/json','X-CSRF-Token':state.csrf},body:JSON.stringify(data)} : {};
  const res=await fetch(url,{cache:'no-store',...opts});
  const result=await res.json();
  if(!res.ok) throw Error(result.error||'Permintaan gagal.');
  return result;
}
function text(id,value){$(id).textContent=value}
function setPage(page){
  if(!state.admin) page='beranda';
  document.querySelectorAll('.page').forEach(p=>p.classList.toggle('active',p.id==='page-'+page));
  document.querySelectorAll('.nav-item').forEach(b=>b.classList.toggle('active',b.dataset.page===page));
  if (matchMedia('(max-width: 760px), (max-width: 960px) and (max-height: 540px)').matches) window.scrollTo(0, 0);
  if(page==='laporan') loadReport();
}
function stats(){
  for(const [key,type] of [['car','Mobil'],['motor','Motor']]){
    const group=slots.filter(s=>s.type===type);
    const n=group.filter(s=>s.occupied).length;
    text(key+'Occupied',n);text(key+'Now',n);
    text(key+'Empty',group.filter(s=>s.status==='empty').length);
    text(key+'Repair',group.filter(s=>s.status==='maintenance').length);
  }
  const n=activeSlots().length;
  text('vehicleTotal',n);text('occupancy',Math.round(n/slots.length*100));
  text('occupancyText',n+' / '+slots.length+' slot terisi');
}
function sum(rows,key){return rows.reduce((a,r)=>a+Number(r[key]),0)}
function dashboard(data){
  text('simState',data.running?'Sedang berjalan':'Dijeda');
  $('simState').classList.toggle('running',data.running);
  document.querySelectorAll('.speed').forEach(b=>b.classList.toggle('active',b.dataset.speed===data.speed));
  text('entriesToday',sum(data.daily,'entries'));text('exitsToday',sum(data.daily,'exits'));
  $('recentActivity').innerHTML=state.events.slice(-5).reverse().map(e=>
    '<div class="activity-item"><strong>'+esc(e.slot)+'</strong><span>'+esc(e.action)+'</span><small>'+esc(e.time)+'</small></div>'
  ).join('')||'<p>Belum ada kejadian.</p>';
  const totals=Array(24).fill(0);
  for(const r of data.hourly) totals[Number(r.h)]=Number(r.n);
  const max=Math.max(1,...totals);
  $('miniChart').innerHTML=totals.map((v,i)=>'<span title="'+i+'.00 WIB · '+v+' kendaraan" style="height:'+Math.round(60*v/max)+'px"></span>').join('');
  renderTable();
}
async function refresh(force=false){
  if((reading||busy)&&!force)return;
  const ticket=++generation;
  reading=true;
  try {
    const data=await api('state');
    if(ticket!==generation)return;
    if(data.registrationReady && registrationMode!=='regular')registrationChoice('regular');
    renderRegistrationNotice(data.admin ? null : data.registrationStatus);
    const changed=state.admin!==data.admin, followToday=data.today!==state.today && $('reportDate').value===state.today;
    Object.assign(state,{admin:data.admin,running:data.running,csrf:data.csrf,today:data.today});
    document.body.classList.toggle('public-view',!state.admin);
    document.body.classList.remove('pending');
    $('serviceError').hidden=true;text('connection','Sistem Online');
    text('adminBtn',state.admin?'Logout Admin':'Login Admin');
    slots=data.slots.map(s=>({...s,type:typeOf(s.id),occupied:s.status==='occupied'}));
    state.events=(data.events||[]).map(e=>({...e,type:typeOf(e.slot)}));
    if(changed){
      closeSlot();setPage('beranda');
      if(!state.admin){ $('recentActivity').replaceChildren();$('vehicleBody').replaceChildren();$('popularBody').replaceChildren(); }
    }
    $('requestsNav').hidden=!data.owner;
    renderRequests(data.requests||[]);
    renderMap("mapHome");stats();
    if(activeSlot)openSlot(activeSlot);
    if(state.admin){
      if (followToday || (!$('reportDate').value && !reportRequest)) {
        $('reportDate').value=data.today; entryPage=1;
      }
      dashboard(data);
      if($('page-laporan').classList.contains('active') && $('reportDate').value===data.today)await loadReport();
    }
  }catch(e){
    if(ticket!==generation)return;
    $('serviceError').hidden=false;text('serviceError',e.message||'Koneksi terputus.');
    text('connection','Data belum diperbarui');
  }finally{if(ticket===generation)reading=false;}
}
async function send(action,data={}){
  if(busy)return;
  busy=true;generation++;
  try{
    await api(action,data);
    if(action==='logout'){location.replace(location.pathname);return;}
    closeSlot();await refresh(true);
  }
  catch(e){showToast(e.message);await refresh(true);}
  finally{busy=false;}
}
function closeSlot(){activeSlot=null;$('slotModal').classList.add('hidden');}
function openSlot(id){
  const s=slots.find(row=>row.id===id);
  if(!s)return;
  activeSlot=id;
  const lines=[['Jenis',s.type],['Status',labels[s.status]]];
  if(s.repair_until)lines.push(['Selesai perbaikan (WIB)',s.repair_until]);
  if(state.admin&&s.occupied)lines.push(['Nomor kendaraan',s.plate],['Waktu masuk (WIB)',s.since]);
  $('modalContent').innerHTML='<h2>Slot '+esc(s.id)+'</h2><div class="modal-detail">'+lines.map(([k,v])=>'<div><small>'+k+'</small><strong>'+esc(v)+'</strong></div>').join('')+'</div>';
  const area=$('slotActions');area.replaceChildren();
  function button(title,cmd){
    const b=document.createElement('button');b.className='btn';b.textContent=title;
    b.onclick=()=>send(cmd,{slot:id});area.append(b);
  }
  if(state.admin&&s.status!=='maintenance'){
    if(!state.running)button(s.occupied?'Keluarkan kendaraan':'Isi slot',s.occupied?'exit':'enter');
    if(s.status==='empty'&&!slots.some(row=>row.status==='maintenance'))button('🔧 Mulai perbaikan','repair');
  }
  $('slotModal').classList.remove('hidden');
}
function hourlyChart(hours) {
  const max = Math.max(1, ...hours.flatMap(row => [Number(row.entries), Number(row.exits)]));
  const baseline = 193;
  const plotHeight = 180;
  const guidelines = Array.from({length: 6}, (_, i) => {
    const y = baseline - i * plotHeight / 5;
    return `<line x1="0" x2="720" y1="${y}" y2="${y}" stroke="#e5edf3"/>`;
  });
  const columns = Array.from({length: 24}, (_, hour) => {
    const row = hours.find(item => Number(item.h) === hour);
    const entries = Number(row?.entries || 0);
    const exits = Number(row?.exits || 0);
    const label = String(hour).padStart(2, '0');
    const center = (hour + 0.5) * 30;
    const bar = (value, x, color) => {
      const height = value / max * plotHeight;
      return `<rect x="${x}" y="${baseline-height}" width="9" height="${height}" rx="2" fill="${color}"/>`;
    };
    return `<g transform="translate(${center},0)">
      <title>${label}.00 WIB · ${entries} masuk, ${exits} keluar</title>
      ${bar(entries, -10, '#1d7af0')}${bar(exits, 1, '#16a875')}
      <text x="0" y="211" text-anchor="middle" font-size="13" fill="#425d70">${label}</text>
    </g>`;
  });
  return guidelines.join('') + columns.join('');
}
async function loadReport(){
  const date=$('reportDate').value,request=++reportRequest;
  if(!date||!state.admin)return;
  try{
    const r=await api('report',undefined,{date,page:entryPage});
    if(request!==reportRequest||!state.admin||date!==$('reportDate').value)return;
    const {page,pages,offset,count}=r.pagination;
    entryPage=page;
    $('entryRows').innerHTML=r.entries.map((row,i)=>
      `<tr><td>${offset+i+1}</td><td>${esc(row.time)}</td><td>${esc(row.plate)}</td><td>${typeOf(row.slot)}</td><td>${esc(row.slot)}</td></tr>`
    ).join('') || '<tr><td colspan="5">Belum ada kendaraan masuk pada tanggal ini.</td></tr>';
    text('entryCount',count ? `${offset+1}–${offset+r.entries.length} dari ${count} kendaraan masuk` : '0 kendaraan masuk');
    $('entryPrev').disabled=page<=1; $('entryNext').disabled=page>=pages;
    text('reportEntries',sum(r.daily,'entries'));text('reportExits',sum(r.daily,'exits'));text('reportOccupancy',sum(r.daily,'repairs'));
    text('popularSlot',r.popular[0]?.slot||'—');text('popularCount',(r.popular[0]?.n||0)+' kali digunakan');
    $('popularBody').innerHTML=r.popular.map(v=>'<tr><td>'+esc(v.slot)+'</td><td>'+typeOf(v.slot)+'</td><td>'+Number(v.n)+'</td></tr>').join('')||'<tr><td colspan="3">Belum ada kendaraan masuk.</td></tr>';
    $('reportTypes').innerHTML=['C','M'].map(code=>{
      const row=r.daily.find(v=>v.vehicle_code===code);
      return '<tr><td>'+typeOf(code)+'</td><td>'+Number(row?.entries||0)+'</td><td>'+Number(row?.exits||0)+'</td></tr>';
    }).join('');
    $('eventChart').innerHTML=hourlyChart(r.hours);
  }catch(e){
    if(request===reportRequest && state.admin){text('entryCount','Gagal memuat laporan.'); showToast(e.message);}
  }
}
function renderRegistrationNotice(status){
  const messages={
    pending:'⏳ Menunggu persetujuan. Permintaan akun admin kamu sudah diterima untuk ditinjau.',
    active:'✓ Disetujui. Admin utama telah menyetujui pendaftaranmu. Pilih Login Admin untuk masuk.',
    rejected:'Pendaftaran ditolak oleh admin utama.'
  };
  const box=$('registrationNotice');
  box.hidden=!Object.hasOwn(messages,status);
  if(box.dataset.status===(status||''))return;
  box.dataset.status=status||'';
  box.textContent=box.hidden?'':messages[status];
}
let registrationMode='unknown';
function registrationChoice(mode) {
  registrationMode=mode;
  const choice=$('authToggle');
  choice.hidden=!registering && !['first','regular'].includes(mode);
  text('authToggle',registering?'Kembali ke login':mode==='first'?'Register Perdana':'Register');
  $('checkRegistration').hidden=registering || mode!=='regular';
}
async function openLogin(){
  authMode(false);
  $('auth').showModal();
  try {
    const result=await api('registration_mode');
    registrationChoice(result.mode);
    if(result.mode==='unavailable')text('authMessage','Menunggu pemasangan admin utama oleh pengelola.');
  } catch(e){text('authMessage',e.message);}
}
function authMode(reg){
  $('checkRegistration').hidden=reg;
  registering=reg;
  $('auth').classList.toggle('register',reg);
  const inputs=$('authForm').elements;
  inputs.username.disabled=inputs.confirm.disabled=!reg;
  inputs.username.required=inputs.confirm.required=reg;
  inputs.password.autocomplete=reg?'new-password':'current-password';
  text('authTitle',reg?'Register Admin':'Login Admin');text('authSubmit',reg?'Daftar':'Login');
  registrationChoice(registrationMode);
  text('authMessage',reg?'Setelah mendaftar, tunggu persetujuan admin utama.':'');
}
$('adminBtn').onclick=()=>{if(state.admin)send('logout');else openLogin();};
$('authToggle').onclick=()=>{
  if (!registering && registrationMode==='first') location.assign('pasang.php');
  else authMode(!registering);
};
if(location.hash==='#login'){
  history.replaceState(null,'',location.pathname+location.search);
  openLogin();
}
$('authClose').onclick=()=>$('auth').close();
$('authForm').onsubmit=async e=>{
  e.preventDefault();if(busy)return;
  busy=true;++generation;
  const data=Object.fromEntries(new FormData(e.target));
  try {
    const checking=e.submitter===$('checkRegistration');
    await api(registering?'register':checking?'check_registration':'login',data);
    e.target.reset();
    if(registering||checking){authMode(false);e.target.elements.email.value=data.email;$('auth').close();}
    else{$('auth').close();showToast('Login berhasil.');}
  }catch(err){text('authMessage',err.message);}finally{busy=false;await refresh(true);}
};
document.querySelectorAll('[data-page],[data-goto]').forEach(b=>b.onclick=()=>setPage(b.dataset.page||b.dataset.goto));
$('startBtn').onclick=()=>send('start');$('pauseBtn').onclick=()=>send('pause');
$('resetBtn').onclick=()=>{if(confirm('Kosongkan seluruh slot dan jeda simulasi? Riwayat laporan tetap tersimpan.'))send('reset');};
document.querySelectorAll('.speed').forEach(b=>b.onclick=()=>send('speed',{speed:b.dataset.speed}));
document.querySelectorAll('.tab').forEach(b=>b.onclick=()=>{
  state.tab=b.dataset.tab;document.querySelectorAll('.tab').forEach(x=>x.classList.toggle('active',x===b));renderTable();
});
$('typeFilter').onchange=$('searchPlate').oninput=renderTable;
$('clearSearch').onclick=()=>{$('typeFilter').value='all';$('searchPlate').value='';renderTable();};
$('refreshTable').onclick=()=>refresh();$('closeModal').onclick=closeSlot;
$('slotModal').onclick=e=>{if(e.target===$('slotModal'))closeSlot();};
function selectReportPage(page){
  entryPage=page;
  $('entryRows').replaceChildren();
  $('entryPrev').disabled=$('entryNext').disabled=true;
  text('entryCount','Memuat riwayat…');
  loadReport();
}
$('reportDate').onchange=()=>{
  if (!$('reportDate').value) $('reportDate').value=state.today;
  for(const id of ['reportEntries','reportExits','reportOccupancy','popularSlot','popularCount'])text(id,'—');
  for(const id of ['eventChart','reportTypes','popularBody'])$(id).replaceChildren();
  selectReportPage(1);
};
$('entryPrev').onclick=()=>selectReportPage(entryPage-1);
$('entryNext').onclick=()=>selectReportPage(entryPage+1);
$('entryCsv').onclick=()=>{if($('reportDate').value)location.assign('api.php?action=csv&scope=entries&date='+encodeURIComponent($('reportDate').value));};
$('exportBtn').onclick=()=>{if($('reportDate').value)location.assign('api.php?action=csv&date='+encodeURIComponent($('reportDate').value));};
setInterval(()=>text('clock',new Date().toLocaleTimeString('id-ID',{timeZone:'Asia/Jakarta'})+' WIB'),1000);
refresh();
setInterval(()=>refresh(),2000);

function renderRequests(requests){
  const list=$('requestsList');
  const key=JSON.stringify(requests);
  if(list.dataset.rendered===key)return;
  list.dataset.rendered=key;
  list.replaceChildren();
  if(!requests.length){list.textContent='Belum ada permintaan yang menunggu persetujuan.';return;}
  for(const account of requests){
    const row=document.createElement('div');
    row.className='request-row';
    const person=document.createElement('strong');
    person.textContent=account.username+' · '+account.email;
    row.append(person);
    for(const [action,label] of [['approve','Setujui'],['reject','Tolak']]){
      const button=document.createElement('button');
      button.className='btn';button.textContent=label;
      button.onclick=()=>{if(confirm(label+' pendaftaran '+account.email+'?'))send(action,{id:account.id});};
      row.append(button);
    }
    list.append(row);
  }
}
