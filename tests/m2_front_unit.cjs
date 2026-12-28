// Node-level tests with mocked DOM/network; no browser, PHP or real clinical audio.
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const root=path.join(__dirname,'..');
function element(value=''){
  return {value, maxLength:-1, attrs:{}, handlers:{}, children:[], dataset:{}, textContent:'', disabled:false, hidden:false,
    classList:{add(){},remove(){},toggle(){}},addEventListener(t,f){this.handlers[t]=f;},
    setAttribute(k,v){this.attrs[k]=v;},getAttribute(k){return this.attrs[k];},focus(){this.focused=true;},
    append(...a){this.children.push(...a);},replaceChildren(){this.children=[];},remove(){this.removed=true;},
    dispatchEvent(e){this.handlers[e.type]?.(e);},querySelectorAll(){return[];}};
}
function run(file,context){vm.runInNewContext(fs.readFileSync(path.join(root,'js',file),'utf8'),context,{filename:file});}
async function test(){
  const nodes={},fields={};
  for(const name of ['appointment_id','motif','symptomes','diagnostic','traitement','date_consultation']){
    const el=element();el.id=name;nodes[name]=el;fields[name]=el;
    el.insertAdjacentElement=(_,msg)=>nodes[msg.id]=msg;
  }
  fields.motif.maxLength=255;fields.date_consultation.max='2026-12-25T20:30';
  fields.appointment_id.selectedOptions=[{dataset:{start:'2026-12-24T09:00'}}];
  const form=element();form.elements=fields;
  const document={querySelectorAll:()=>[form],addEventListener:(_,fn)=>fn(),getElementById:id=>nodes[id],createElement:()=>element()};
  run('m2-report-validation.js',{document,Array});
  let denied=false;const submit=()=>{denied=false;form.handlers.submit({preventDefault(){denied=true;}});};
  submit();assert.equal(denied,true);assert.equal(fields.appointment_id.focused,true);
  for(const key of Object.keys(fields))fields[key].value='Fictional text';
  fields.appointment_id.value='7';fields.date_consultation.value='2026-12-23T10:00';submit();assert.equal(denied,true);
  fields.date_consultation.value='2026-12-25T10:00';fields.motif.value='x'.repeat(256);submit();assert.equal(denied,true);
  fields.motif.value='Fictional follow-up';submit();assert.equal(denied,false);
  console.log('PASS: report validation rejects empty fields, invalid date, excessive length; accepts valid form');
  const count=element(),body=element();let tick;
  run('reminders.js',{document:{getElementById:()=>count,addEventListener:(e,fn)=>{if(e==='DOMContentLoaded')fn();},createElement:()=>element(),querySelector:()=>body.children.find(x=>!x.removed),body},
    localStorage:{getItem:()=>null,setItem:()=>{}},fetch:async()=>({ok:true,json:async()=>({count:2,scope:'test',role:'professional',reminders:[{key:'r1',id:42,message:'Fictional reminder',when:'25/12/2026 20:00',join:false}]})}),setInterval:f=>tick=f,Set,Date,encodeURIComponent});
  await new Promise(resolve=>setImmediate(resolve));assert.equal(count.textContent,'2');assert.equal(body.children.length,1);
  assert.equal(body.children[0].children.find(x=>x.className==='reminder-link').href,'index.php?action=professional_agenda');
  await tick();assert.equal(body.children.length,1);console.log('PASS: professional reminder badge, correct link, no duplicate popup');
  const cal=element(),events=element(),heading=element();let cfg;
  cal.dataset.events=JSON.stringify([{id:1,date_rdv:'2026-12-25',heure:'09:00:00',mode:'presentiel',statut:'confirme'}]);
  cal.dataset.off=JSON.stringify(['2026-12-26']);
  const cdoc={getElementById:id=>({'medical-calendar':cal,'kh-day-events':events,'kh-day-title':heading}[id]),documentElement:{lang:'en'},createElement:()=>element(),addEventListener:(_,fn)=>fn()};
  const FullCalendar={Calendar:class{constructor(el,options){cfg=options;}render(){}}};
  run('medical-tools.js',{document:cdoc,window:{FullCalendar},FullCalendar,Date});
  assert.equal(cfg.events.length,2);assert.equal(cfg.events[0].allDay,true);cfg.dateClick({dateStr:'2026-12-26'});
  assert.equal(events.children[0].textContent,'Day off · Booking unavailable');
  console.log('PASS: calendar uses server-provided leave dates and displays unavailable day');
  // Voice: a service that is offline must leave manual input available.
  const vnodes={};const voiceForm=element();voiceForm.elements={appointment_id:element('42'),csrf_token:element('fictional')};const vp=element();vp.closest=()=>voiceForm;
  for(const id of ['start','stop','status','message','preview','text','timer','consent','field','language','check','apply','discard'])vnodes['voice-'+id]=element();
  vnodes['voice-panel']=vp;vnodes['voice-consent'].checked=true;
  run('voice-consultation.js',{document:{addEventListener:(_,fn)=>fn(),getElementById:id=>vnodes[id]},window:{MediaRecorder:class{},addEventListener(){}},navigator:{mediaDevices:{getUserMedia(){}}},fetch:async()=>({ok:true,json:async()=>({ready:false})})});
  await new Promise(resolve=>setImmediate(resolve));assert.equal(vnodes['voice-start'].disabled,true);assert.equal(voiceForm.elements.appointment_id.disabled,false);assert.equal(vnodes['voice-status'].textContent,'Service offline');
  console.log('PASS: offline voice service disables recording but keeps manual appointment selection available');
}
test().catch(e=>{console.error(e);process.exitCode=1;});
