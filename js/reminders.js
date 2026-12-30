document.addEventListener('DOMContentLoaded',()=>{
 const count=document.getElementById('smart-count'); if(!count)return;
 let busy=false, stopped=false; const seen=new Set();
 function show(r,scope){
  const key='khotwa-reminder-'+scope+'-'+r.key;
  if(seen.has(key))return;
  try{if(Number(localStorage.getItem(key)||0)>Date.now())return;}catch{}
  seen.add(key);
  const box=document.createElement('section'); box.className='khotwa-reminder'; box.setAttribute('role','status');
  const title=document.createElement('h3');title.textContent='🔔 Consultation reminder';
  const close=document.createElement('button');close.type='button';close.className='reminder-close';close.textContent='×';close.setAttribute('aria-label','Close');
  const msg=document.createElement('p');msg.textContent=r.message;
  const when=document.createElement('strong');when.textContent=r.when;
  const link=document.createElement('a');link.className='reminder-link';link.href=r.join?'index.php?action=medical_video&id='+encodeURIComponent(r.id):'index.php?action='+(r.role==='professional'?'professional_agenda':'my_appointments');link.textContent=r.join?'Join the consultation':'View my appointment';
  if(r.join){link.target='_blank';link.rel='noopener noreferrer';}
  const later=document.createElement('button');later.type='button';later.className='reminder-later';later.textContent='Remind me in 5 min';
  function save(ms){try{localStorage.setItem(key,String(Date.now()+ms));}catch{}}
  save(172800000);close.onclick=()=>box.remove();link.onclick=()=>box.remove();later.onclick=()=>{save(300000);seen.delete(key);box.remove();};
  box.append(title,close,msg,when,link,later);document.body.append(box);
 }
 async function poll(){if(busy||stopped)return;busy=true;try{const response=await fetch('index.php?action=smart_reminders',{cache:'no-store',credentials:'same-origin'});if(response.redirected||response.status===403||response.status===401){stopped=true;return;}if(!response.ok)return;const data=await response.json();count.textContent=data.count?String(data.count):'';if(!document.querySelector('.khotwa-reminder'))for(const r of data.reminders){show({...r,role:data.role},data.scope);if(document.querySelector('.khotwa-reminder'))break;}}catch{}finally{busy=false;}}
 poll();setInterval(poll,15000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)poll();});
});
