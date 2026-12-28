(() => {
  'use strict';
  const root = document.querySelector('#event-assistant');
  if (!root) return;
  const lang = root.dataset.lang || 'en';
  const copies = {
    en: {loading:'Finding available events…', offline:'The local event assistant is unavailable. Start event_service/start_event_ai.bat, then try again. The catalogue below still works.', invalid:'Please enter a question or topic.', semantic:'Semantic AI', tfidf:'Text similarity mode', places:'seats left', online:'Online', in_person:'In person', register:'View and register', hide:'Not for me', empty:'No matching tickets for now.', welcome:'Hello! Tell me a topic or choose one of the ideas below.', more:'Show me other events', why:'Why these events?', all:'Show all events', stress:'I am interested in stress management', workshop:'I prefer practical workshops', week:'This week', on:'Online events', retry:'Try again'},
    fr: {loading:'Recherche des événements disponibles…', offline:'L’assistant local est indisponible. Lancez event_service/start_event_ai.bat puis réessayez. Le catalogue reste accessible.', invalid:'Indiquez une question ou un sujet.', semantic:'IA sémantique', tfidf:'Mode similarité textuelle', places:'places restantes', online:'En ligne', in_person:'En présentiel', register:'Voir et s’inscrire', hide:'Pas pour moi', empty:'Aucun billet correspondant pour le moment.', welcome:'Bonjour ! Indiquez un sujet ou choisissez une idée ci-dessous.', more:'Montre-moi d’autres événements', why:'Pourquoi ces événements ?', all:'Tous les événements', stress:'Je suis intéressé par la gestion du stress', workshop:'Je préfère les ateliers pratiques', week:'Cette semaine', on:'Événements en ligne', retry:'Réessayer'},
    ar: {loading:'البحث عن الفعاليات المتاحة…', offline:'المساعد المحلي غير متاح. شغّل event_service/start_event_ai.bat ثم حاول مرة أخرى. تبقى قائمة الفعاليات متاحة.', invalid:'أدخل سؤالاً أو موضوعاً.', semantic:'ذكاء اصطناعي دلالي', tfidf:'وضع تشابه النصوص', places:'مقاعد متبقية', online:'عن بعد', in_person:'حضوري', register:'عرض والتسجيل', hide:'لا يناسبني', empty:'لا توجد تذاكر مطابقة حالياً.', welcome:'مرحباً! اختر موضوعاً أو إحدى الأفكار أدناه.', more:'أرني فعاليات أخرى', why:'لماذا هذه الفعاليات؟', all:'كل الفعاليات', stress:'أهتم بإدارة التوتر', workshop:'أفضل الورشات العملية', week:'هذا الأسبوع', on:'فعاليات عن بعد', retry:'حاول مجدداً'}
  };
  const t = copies[lang] || copies.en;
  const $ = s => root.querySelector(s);
  const chat = $('#ea-messages'), form = $('#ea-form'), input = $('#ea-message');
  const results = $('#ea-results'), status = $('#ea-status'), mode = $('#ea-mode');
  const history = $('#ea-history'), orientation = $('#ea-orientation');
  const more = $('[data-ea="more"]'), why = $('[data-ea="why"]');
  let busy = false, hasMore = false, hasResults = false;
  const make = (tag, cls, text) => {
    const el = document.createElement(tag);
    if (cls) el.className = cls;
    if (text !== undefined) el.textContent = text;
    return el;
  };
  const bubble = (message, user = false) => {
    if (!message) return;
    const el = make('div', 'ea-bubble' + (user ? ' is-user' : ''), message);
    el.dir = 'auto';
    chat.append(el);
    while (chat.children.length > 12) chat.firstElementChild.remove();
    chat.scrollTop = chat.scrollHeight;
  };
  const setBusy = value => {
    busy = value; results.setAttribute('aria-busy', String(value));
    root.querySelectorAll('button, textarea, input[type=checkbox]').forEach(el => {el.disabled = value;});
    if (!value) { more.disabled = !hasMore; why.disabled = !hasResults; }
  };
  const renderTicket = event => {
    const ticket = make('article','st-ticket ea-ticket'+(event.format === 'online'?' is-online':''));
    const stub=make('div','st-stub'), date=new Date(event.date+'T12:00:00');
    stub.append(make('span','',date.toLocaleDateString(lang,{month:'short'})),make('strong','',date.toLocaleDateString(lang,{day:'numeric'})),make('small','',String(event.time).slice(0,5)));
    const body=make('div','st-body');
    const metadata=[event.format==='online'?t.online:t.in_person,event.city,event.place].filter(Boolean);
    const desc=String(event.description||'');
    body.append(make('p','st-camp',event.campaign),make('h4','',event.title),make('p','ea-meta',metadata.join(' · ')),make('p','',desc.length>150?desc.slice(0,147)+'…':desc),make('p','ea-reason',event.reason),make('p','ea-meta',event.available+' / '+event.capacity+' '+t.places));
    const actions=make('div','ea-ticket-actions');
    const link=make('a','btn btn-primary',t.register); link.href='index.php?action=event&id='+encodeURIComponent(event.id);
    const hide=make('button','ea-text',t.hide); hide.type='button'; hide.addEventListener('click',()=>request('hide','',event.id));
    actions.append(link,hide); body.append(actions); ticket.append(stub,body); results.append(ticket);
  };
  async function request(operation='chat',message='',eventId=null) {
    if (busy) return;
    if (operation==='chat' && !message.trim()) {status.textContent=t.invalid;input.focus();return;}
    if (message) bubble(message,true);
    const data=new FormData();
    data.set('csrf_token',form.elements.csrf_token.value);
    data.set('interface',lang);data.set('operation',operation);
    data.set('message',message);data.set('use_history',history.checked?'1':'0');data.set('use_orientation',orientation.checked?'1':'0');
    if (eventId!==null) data.set('event_id',String(eventId));
    setBusy(true);status.textContent=t.loading;mode.textContent='';
    try {
      const response=await fetch(root.dataset.url,{method:'POST',body:data,credentials:'same-origin',headers:{'Accept':'application/json'}});
      if (!response.ok||!response.headers.get('Content-Type')?.includes('application/json')) throw new Error('Unavailable');
      const result=await response.json();
      if (!Array.isArray(result.items)) throw new Error('Unavailable');
      bubble(result.message);
      mode.textContent=result.mode==='semantic'?t.semantic:t.tfidf;
      hasMore=Boolean(result.has_more);hasResults=result.items.length>0;
      results.replaceChildren();result.items.forEach(renderTicket);
      status.textContent=hasResults?'':t.empty;
    } catch {
      hasResults=false;hasMore=false;results.replaceChildren();status.textContent=t.offline;
      const retry=make('button','ea-text',t.retry);retry.type='button';retry.addEventListener('click',()=>request(operation,message,eventId));results.append(retry);
    } finally {setBusy(false);}
  }
  form.addEventListener('submit',e=>{e.preventDefault();const message=input.value.trim();if(message){input.value='';request('chat',message);}else{status.textContent=t.invalid;}});
  input.addEventListener('keydown',e=>{if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();form.requestSubmit();}});
  root.querySelectorAll('[data-topic]').forEach(b=>b.addEventListener('click',()=>request('chat',t[b.dataset.topic==='online'?'on':b.dataset.topic])));
  more.addEventListener('click',()=>request('more',t.more));
  why.addEventListener('click',()=>request('why',t.why));
  $('[data-ea="all"]').addEventListener('click',()=>{if(!busy)request('all',t.all);});
  $('[data-ea="reset"]').addEventListener('click',()=>{history.checked=false;orientation.checked=false;chat.replaceChildren();input.value='';bubble(t.welcome);request('reset');});
  [history,orientation].forEach(el=>el.addEventListener('change',()=>request('initial')));
  bubble(t.welcome);
  request('initial');
})();
