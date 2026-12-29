document.addEventListener('DOMContentLoaded',()=>{
 const panel=document.getElementById('voice-panel');if(!panel)return;
 const $=id=>document.getElementById('voice-'+id), form=panel.closest('form'), start=$('start'),stop=$('stop'),status=$('status'),message=$('message'),preview=$('preview'),txt=$('text'),timer=$('timer');
 let ready=false,busy=false,recorder=null,stream=null,clock=null,limit=null,selected=null,startedAt=0,leaving=false;
 const supported=!!(navigator.mediaDevices?.getUserMedia&&window.MediaRecorder);
 function controls(){start.disabled=!ready||busy||!supported||!$('consent').checked||!form.elements.appointment_id.value;stop.disabled=!recorder||recorder.state!=='recording';$('field').disabled=busy;$('language').disabled=busy;form.elements.appointment_id.disabled=busy; $('check').disabled=busy;}
 function release(){if(stream)stream.getTracks().forEach(t=>t.stop());stream=null;clearInterval(clock);clearTimeout(limit);panel.classList.remove('recording');}
 async function check(){if(busy)return;status.textContent='Checking…';try{const r=await fetch('index.php?action=voice_status',{cache:'no-store'});const j=await r.json();ready=r.ok&&j.ready===true;}catch{ready=false;}status.textContent=ready?'Service ready':'Service offline';status.classList.toggle('ready',ready);message.textContent=!supported?'Microphone unavailable. Use Chrome or Edge on localhost.':ready?'Choose a field, then start dictating.':'Run voice_service/start_voice.bat, then check the service.';controls();}
 $('check').addEventListener('click',check); $('consent').addEventListener('change',controls);form.elements.appointment_id.addEventListener('change',controls);
 form.addEventListener('submit',e=>{if(busy){e.preventDefault();message.textContent='Finish dictating before saving the report.';}});
 start.addEventListener('click',async()=>{
  if(busy||!ready||!$('consent').checked||!form.elements.appointment_id.value)return;
  selected={field:$('field').value,language:$('language').value,appointment:form.elements.appointment_id.value};busy=true;controls();preview.hidden=true;txt.value='';
  try{
   stream=await navigator.mediaDevices.getUserMedia({audio:true});
   if(leaving){release();return;}
   const formats=['audio/webm;codecs=opus','audio/ogg;codecs=opus','audio/mp4'];
   const mime=formats.find(m=>MediaRecorder.isTypeSupported(m));
   recorder=mime?new MediaRecorder(stream,{mimeType:mime}):new MediaRecorder(stream);
   const chunks=[];
   recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data);};
   recorder.onerror=()=>{release();busy=false;recorder=null;message.textContent='Microphone error. Try again.';controls();};
   recorder.onstop=async()=>{
    release();recorder=null;if(leaving)return;controls();message.textContent='Transcribing locally…';
    try{
     const blob=new Blob(chunks,{type:mime||'audio/webm'});if(blob.size>8*1024*1024||!blob.size)throw Error('Empty audio or file too large.');
     const data=new FormData();data.append('audio',blob,'recording');data.append('csrf_token',form.elements.csrf_token.value);data.append('appointment_id',selected.appointment);data.append('language',selected.language);data.append('consent','1');
     const r=await fetch('index.php?action=voice_transcribe',{method:'POST',body:data});const j=await r.json();if(!r.ok||!j.text)throw Error(j.error||'Transcription unavailable.');
     txt.value=j.text;preview.hidden=false;message.textContent='Review and correct the text before inserting it.';
    }catch(e){message.textContent=e.message||'Transcription failed. Try again.';}finally{busy=false;controls();}
   };
   recorder.start();panel.classList.add('recording');startedAt=Date.now();timer.textContent='00:00 / 01:30';message.textContent='Recording…';controls();
   clock=setInterval(()=>{const s=Math.min(90,Math.floor((Date.now()-startedAt)/1000));timer.textContent=String(Math.floor(s/60)).padStart(2,'0')+':'+String(s%60).padStart(2,'0')+' / 01:30';},250);
   limit=setTimeout(()=>{if(recorder?.state==='recording')recorder.stop();},89000);
  }catch(e){release();busy=false;recorder=null;controls();message.textContent='Allow microphone access or type manually.';}
 });
 stop.addEventListener('click',()=>{if(recorder?.state==='recording')recorder.stop();});
 $('apply').addEventListener('click',()=>{
  if(!selected||form.elements.appointment_id.value!==selected.appointment){message.textContent='The appointment changed. Dictate again.';return;}
  const target=form.elements[selected.field], value=txt.value.trim();if(!value){message.textContent='The text is empty.';return;}
  const combined=[target.value.trim(),value].filter(Boolean).join(target.tagName==='INPUT'?' ':'\n');
  if(target.maxLength>0&&combined.length>target.maxLength){message.textContent='The text exceeds the field limit. Shorten it.';return;}
  target.value=combined;target.dispatchEvent(new Event('input',{bubbles:true}));preview.hidden=true;txt.value='';message.textContent='Text inserted. Review the report before saving.';target.focus();
 });
 $('discard').addEventListener('click',()=>{preview.hidden=true;txt.value='';message.textContent='Transcription discarded.';});
 window.addEventListener('pagehide',()=>{leaving=true;if(recorder?.state==='recording'){recorder.onstop=null;recorder.stop();}release();});check();
});
