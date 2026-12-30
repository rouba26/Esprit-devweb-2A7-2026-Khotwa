"""Local, explainable event retrieval. No clinical classification or generative event data."""
import re
import unicodedata
from datetime import date, timedelta
import numpy as np
from sklearn.feature_extraction.text import TfidfVectorizer
from sklearn.metrics.pairwise import cosine_similarity

# Cross-language aliases help short queries/Arabizi and the transparent offline TF-IDF mode.
THEMES = {
    'alcohol': ('alcohol alcool alcoolisme sobriété sober alcoolique drinking كحول الكحول الخمر الشراب الشرب charab chrob chrab', 'alcohol awareness prevention'),
    'tobacco': ('tobacco tabac smoking cigarettes cigarette fumer nicotine vape vaping تدخين التدخين التبغ تبغ دخان الدخان سجائر السجائر سيجارة دخان dokhan do5an', 'tobacco smoking prevention'),
    'screen': ('screen screens écran écrans ecran ecrans phone téléphone telephone digital smartphone gaming internet شاشة الشاشة شاشات الشاشات هاتف الهاتف gaming tlfn talifoun', 'screen time digital wellbeing'),
    'stress': ('stress stressful anxiety anxiété anxiete relaxation breathing calm pression قلق القلق توتر التوتر ضغط الضغط تنفس stressi', 'stress management relaxation'),
    'wellbeing': ('wellbeing wellness mental santé sante mentale health healthy lifestyle bien-être bienetre bien être wellbeing صحة نفسية نفس الصحة', 'mental wellbeing healthy habits'),
    'substances': ('drug drugs drogues drogue substances substance مخدرات المخدرات', 'substance awareness prevention'),
    'family': ('family families parents parent famille proches entourage caregiver relatives عائلة العائلة والدين أهل اهل famille', 'family support communication'),
    'prevention': ('prevention prévention sensibilisation awareness prévention prevention توعية وقاية الوقاية تحسيس', 'addiction awareness prevention'),
    'community': ('solidarity solidarité solidarité walk marche bénévolat volunteer community communal communauté تضامن تطوع مجتمع مشي', 'community solidarity volunteering'),
}
# phrases with spaces need a real word boundary, not substring e.g. "art" in "party".
def norm(text):
    s = ''.join(c for c in unicodedata.normalize('NFKD', str(text).lower()) if not unicodedata.combining(c))
    return ' '.join(re.findall(r'\w+', s, flags=re.UNICODE))

def has(text, phrases):
    padded = ' ' + norm(text) + ' '
    return any(' ' + norm(p) + ' ' in padded for p in phrases if norm(p))

def theme_keys(text):
    return [k for k,(aliases,_) in THEMES.items() if has(text, aliases.split())]

def augment(text):
    keys = theme_keys(text)
    # identifiable concept markers work across French, Arabic and English.
    return norm(text) + ' ' + ' '.join('concept_'+k+' '+THEMES[k][1] for k in keys)

def language_of(text, default='en'):
    if re.search('[\u0600-\u06ff]', text): return 'ar'
    if has(text, ['nheb','nhb','n7eb','bch','chnw','chneya','3al','mtaa','mtai','fama','najm','tounes','a3tini','warini']): return 'tn'
    if has(text, ['je','veux','cherche','montre','cette','semaine','atelier','ateliers','événement','événements','pourquoi','autres','préférence','sur','alcool','français','en ligne','plus','merci']): return 'fr'
    if has(text, ['i','want','show','events','this','week','why','workshop','online','more','english','please','interested','around']): return 'en'
    return default if default in ('en','fr','ar','tn') else 'en'

COPY = {
 'en': {'ask':'Tell me what you would like to explore, or pick a practical workshop, a talk or an online event.', 'found':'Here are the events that match your interests and availability.', 'cold':'Here are upcoming events, ordered by interest from the community and date. Tell me a topic to personalize them.', 'empty':'I could not find an available match. Try a different topic, format or date; the full catalogue is still below.', 'more':'Here are more available options using your current preferences.', 'all':'Here are upcoming options across all topics. You can browse the full catalogue below.', 'why':'The notes below each ticket explain the ranking: your selected topic, authorized preferences, or upcoming availability.', 'matched':'Matches the topic you described.', 'context':'Relevant to preferences you chose to share.', 'general':'Upcoming and open for registration.', 'why_format':'Fits your selected format.', 'why_city':'Matches your preferred city.', 'why_type':'Fits your requested activity type.'},
 'fr': {'ask':'Dis-moi les sujets qui t’intéressent, ou choisis un atelier pratique, une conférence ou un événement en ligne.', 'found':'Voici les événements qui correspondent à tes intérêts et aux disponibilités.', 'cold':'Voici les prochains événements, classés selon la participation de la communauté et la date. Indique un sujet pour personnaliser la sélection.', 'empty':'Aucun événement disponible ne correspond. Essaie un autre sujet, format ou une autre date ; le catalogue complet reste accessible.', 'more':'Voici d’autres possibilités selon tes préférences actuelles.', 'all':'Voici des événements à venir sur tous les sujets. Le catalogue complet est disponible ci-dessous.', 'why':'Les notes sous chaque billet expliquent le classement : sujet choisi, préférences autorisées ou disponibilité.', 'matched':'Correspond au sujet que tu as indiqué.', 'context':'Pertinent selon les préférences que tu as choisi de partager.', 'general':'À venir et ouvert aux inscriptions.', 'why_format':'Correspond au format souhaité.', 'why_city':'Correspond à la ville souhaitée.', 'why_type':'Correspond au type d’activité souhaité.'},
 'ar': {'ask':'أخبرني بالمواضيع التي تهمك، أو اختر ورشة عملية أو محاضرة أو فعالية عن بعد.', 'found':'إليك الفعاليات التي تناسب اهتماماتك والمتاحة للتسجيل.', 'cold':'إليك الفعاليات القادمة مرتبة حسب المشاركة والموعد. اختر موضوعاً لتخصيص الاقتراحات.', 'empty':'لم أجد فعالية متاحة مناسبة. جرّب موضوعاً أو موعداً آخر، وتصفح القائمة الكاملة أدناه.', 'more':'إليك خيارات أخرى متاحة وفق تفضيلاتك الحالية.', 'all':'إليك فعاليات قادمة في جميع المواضيع. القائمة الكاملة أدناه.', 'why':'توضح الملاحظات تحت كل تذكرة سبب الترتيب: الموضوع المختار أو التفضيلات التي سمحت بها أو الموعد المتاح.', 'matched':'تتناسب مع الموضوع الذي اخترته.', 'context':'تتناسب مع التفضيلات التي اخترت مشاركتها.', 'general':'فعالية قادمة ومتاحة للتسجيل.', 'why_format':'توافق نوع الحضور المختار.', 'why_city':'توافق المدينة المفضلة.', 'why_type':'توافق نوع النشاط المطلوب.'},
 'tn': {'ask':'9olli chnowa yhemmek : atelier, conférence wala événement en ligne?', 'found':'Hedhom des événements disponibles ynajmou yhemmouk.', 'cold':'Hedhom les événements li jeyin. 9olli chnowa yhemmek bech npersonnalisi la liste.', 'empty':'Ma l9itch événement disponible compatible. Jarreb sujet wala date o5ra, el catalogue mawjoud louta.', 'more':'Hedhom des événements o5rin 7asb les préférences mte3ek.', 'all':'Hedhom les événements li jeyin. Tnajem tchouf el catalogue lkol louta.', 'why':'Ta7t kol billet fama 3lech t9addem fel classement.', 'matched':'Yneseb el sujet elli 5tartou.', 'context':'Yneseb les préférences elli 5tart tpartagihom.', 'general':'Événement à venir, ouvert aux inscriptions.', 'why_format':'Yneseb el format elli 5tartou.', 'why_city':'Yneseb el ville elli 5tartha.', 'why_type':'Yneseb naw3 el activité.'}
}
ACTIVITY = {
 'workshop':['workshop','workshops','atelier','ateliers','practical','pratique','ورشة','ورشات','ورش'],
 'talk':['talk','talks','conference','conférence','conférences','webinar','webinaire','lecture','محاضرة','ندوة','ندوات'],
 'walk':['walk','walks','marche','marches','randonnée','marcher','مسيرة','مشي'],
}
CONTROL = {
 'more':['more events','show more','other events','others','autres événements','autres','encore','plus d événements','المزيد','أخرى','o5rin','okhrin','zidni'],
 'all':['all events','show all','tous les événements','tous','tout','كل الفعاليات','الكل','kol','lkol'],
 'why':['why','why this','pourquoi','pour quelle raison','لماذا','علاش','3lech','aleh'],
 'help':['no idea','not sure','i do not know','je ne sais pas','je sais pas','je ne sais pas trop','pas trop','aucune idée','لا أعرف','مش عارف','manich 3aref','ma na3refch'],
}
def default_state():
    return {'query':'','format':'','city':'','window':'','type':'','language':'en','shown':[], 'hidden':[]}

def dialogue(message, state, cities, prefs, interface='en', operation='chat'):
    s = default_state()
    for key in s:
        if key in state: s[key] = state[key]
    lang = language_of(message, s['language'] if state and (s['query'] or s['shown']) else interface)
    s['language']=lang
    q = norm(message)
    intent = operation if operation in ('more','all','why','initial','hide') else next((k for k,words in CONTROL.items() if has(message,words)), 'search')
    if intent == 'all':
        hidden = s['hidden']; s = default_state(); s['language']=lang; s['hidden']=hidden
    new_filter=False
    if intent == 'search':
        if has(message,['any format','all formats','tous formats','peu importe le format','كل الأنواع']):
            s['format']='';new_filter=True
        elif has(message,['online','en ligne','à distance','عن بعد','اونلاين','online only']): s['format']='online';new_filter=True
        elif has(message,['in person','présentiel','en personne','sur place','حضوري']): s['format']='in_person';new_filter=True
        if has(message,['this week','next seven days','cette semaine','7 jours','هذا الأسبوع','هالأسبوع','semaine']): s['window']='week';new_filter=True
        elif has(message,['tomorrow','demain','غدا','غداً','ghodwa']): s['window']='tomorrow';new_filter=True
        elif has(message,['today','aujourd hui','اليوم','lyoum']): s['window']='today';new_filter=True
        elif has(message,['any date','all dates','toutes dates','كل المواعيد']): s['window']='';new_filter=True
        if has(message,['any city','all cities','toutes les villes','أي مدينة']): s['city']='';new_filter=True
        else:
            for city in sorted(cities, key=len, reverse=True):
                if has(message,[city]): s['city']=city;new_filter=True;break
        if has(message,['any activity','all activities','tous types','toutes les activités','كل الأنشطة']): s['type']='';new_filter=True
        else:
            for k,words in ACTIVITY.items():
                if has(message,words): s['type']=k;new_filter=True;break
        # Preserve the previous topic on filter-only requests; new substantive interests replace it.
        without = q
        for phrase in ['je prefere','je préfère','je veux','je cherche','i prefer','i want','show me','montre moi','nheb','des','les','un','une','some','the','please','events','event','événements','événement','cette','semaine','this','week','tomorrow','demain','today','aujourd hui','en ligne','online','présentiel','en personne','in person','any','format','all dates','any date','all cities','any city','all activities','any activity','tous','types','pratiques','pratique','practical','ateliers','atelier','workshop','workshops','conference','conférence','conférences','talk','talks','webinar','marche','walk','à','a','de','du','sur','autour','about','3al','في','عن','على','أريد','نحب','فعاليات','حدث','ورشة','ورشات','محاضرة','عن بعد','حضوري','اليوم','غدا','هذا الأسبوع','أي','مدينة']+cities:
            without=re.sub(r'(?<!\w)'+re.escape(norm(phrase))+r'(?!\w)',' ',without) if norm(phrase) else without
        # Activity-only follow-ups (including inflected French/Arabic) retain prior theme.
        for word in ('prefere','préférence','prefer','préférer','intéressé','interested','y','a','il','t','des','d','moi','me','est','quel','quels','هناك','هل','أفضل','اريد','أرني','عملية','العملية','الورشات','الفعاليات','هذه','هالأسبوع','لي','الاحداث'):
            without=re.sub(r'(?<!\w)'+re.escape(norm(word))+r'(?!\w)',' ',without)
        substantive=bool(theme_keys(message)) or len(norm(without))>=3
        if substantive and (not new_filter or norm(without) or theme_keys(message)):
            s['query']=message[:500]
        if new_filter or substantive: s['shown']=[]
        if not substantive and not new_filter and not s['query']: intent='help'
    # Non-chat controls are explicit preferences; empty value means leave the conversational context unchanged.
    for key in ('format','city','window','type'):
        v=prefs.get(key,'')
        if v and v!=s[key]: s[key]=v; s['shown']=[]
    return s,intent,lang

class Ranker:
    """Actual multilingual embeddings when available, TF-IDF otherwise (explicit mode)."""
    def __init__(self, model=None):
        self.model=model
        self.mode='semantic' if model is not None else 'tfidf'
        self.cache={}
    def similarity(self, queries, docs):
        if not queries: return np.zeros((0,len(docs)))
        if not docs: return np.zeros((len(queries),0))
        if self.model is not None:
            # Cache only event descriptions, never user messages or private context.
            missing=list(dict.fromkeys(x for x in docs if x not in self.cache))
            if len(self.cache)+len(missing)>3000: self.cache.clear(); missing=list(dict.fromkeys(docs))
            if missing:
                vectors=self.model.encode(missing, normalize_embeddings=True, show_progress_bar=False)
                self.cache.update(zip(missing,vectors))
            qvectors=self.model.encode(queries, normalize_embeddings=True, show_progress_bar=False)
            return np.clip(np.asarray(qvectors) @ np.asarray([self.cache[x] for x in docs]).T,0,1)
        # Real text vectors. Character ngrams handle spelling/Arabizi variation; concepts add multilingual overlap.
        corpus=[augment(x) for x in docs+queries]
        results=[]
        for vectorizer in (TfidfVectorizer(ngram_range=(1,2),sublinear_tf=True,token_pattern=r'(?u)\b\w+\b'), TfidfVectorizer(analyzer='char_wb',ngram_range=(3,5),sublinear_tf=True)):
            try:
                v=vectorizer.fit_transform(corpus)
                results.append(cosine_similarity(v[len(docs):],v[:len(docs)]))
            except ValueError: results.append(np.zeros((len(queries),len(docs))))
        return .72*results[0]+.28*results[1]

    def recommend(self, events, message='', state=None, context=None, profile_city='', prefs=None, interface='en', operation='chat', today=None, limit=3):
        today=today or date.today()
        events=[e for e in events if e.get('available',0)>0 and e.get('date','')>=today.isoformat()]
        cities=list({str(e.get('city','')) for e in events if e.get('city')})
        s,intent,lang=dialogue(message,state or {},cities,prefs or {},interface,operation)
        c=COPY[lang]
        if intent=='help' and not s['query'] and not context:
            return {'state':s,'message':c['ask'],'items':[],'mode':self.mode,'language':lang,'has_more':False}
        candidates=[]
        for e in events:
            if e['id'] in s['hidden']: continue
            if s['format'] and e.get('format')!=s['format']: continue
            if s['city'] and norm(e.get('city',''))!=norm(s['city']): continue
            day=date.fromisoformat(e['date'])
            if s['window']=='week' and day>today+timedelta(days=6): continue
            if s['window']=='tomorrow' and day!=today+timedelta(days=1): continue
            if s['window']=='today' and day!=today: continue
            text=' '.join([e['title'],e.get('description',''),e.get('campaign',''),e.get('campaign_description','')])
            if s['type'] and not has(e['title']+' '+e.get('description',''),ACTIVITY.get(s['type'],[])): continue
            candidates.append((e,text))
        if not candidates:
            return {'state':s,'message':c['empty'],'items':[],'mode':self.mode,'language':lang,'has_more':False}
        query=s['query'] if intent!='all' else ''
        ctx=' '.join(context or [])[:1500] if intent!='all' else ''
        queries=[x for x in [query,ctx] if x]
        docs=[x[1] for x in candidates]
        explicit=set(theme_keys(query))
        sims=self.similarity(queries,docs)
        threshold=.25 if self.mode=='semantic' else .035
        ranked=[]
        for i,(e,_) in enumerate(candidates):
            direct=float(sims[0,i]) if query else 0
            contextual=float(sims[int(bool(query)),i]) if ctx else 0
            # Relevance is primary; bounded secondary signals only break near ties.
            relevance=(.85*direct+.15*contextual if query and ctx else direct if query else contextual)
            if query and direct<threshold: continue
            if self.mode=='tfidf' and explicit and not explicit.intersection(theme_keys(docs[i])) and direct<.18: continue
            if not query and ctx and contextual<threshold: continue
            occupancy=max(0,min(1,float(e.get('registrations',0))/max(1,e.get('capacity',1))))
            days=max(0,(date.fromisoformat(e['date'])-today).days);soon=1/(1+days/14)
            city_match=bool(intent!='all' and profile_city and norm(e.get('city',''))==norm(profile_city))
            score=.90*relevance+.05*occupancy+.03*soon+.02*city_match if queries else .55*occupancy+.43*soon+.02*city_match
            reason=[c['matched'] if query and direct>=threshold else c['context'] if ctx and contextual>=threshold else c['general']]
            if query and direct>=threshold:
                shared=set(theme_keys(query)).intersection(theme_keys(e['title']+' '+e.get('description','')))
                names={
                    'en':{'alcohol':'alcohol awareness','tobacco':'tobacco prevention','screen':'digital wellbeing','stress':'stress management','wellbeing':'wellbeing','substances':'substance awareness','family':'family support','prevention':'prevention','community':'community activities'},
                    'fr':{'alcohol':'sensibilisation à l’alcool','tobacco':'prévention du tabac','screen':'bien-être numérique','stress':'gestion du stress','wellbeing':'bien-être','substances':'sensibilisation aux substances','family':'soutien familial','prevention':'prévention','community':'activités communautaires'},
                    'ar':{'alcohol':'التوعية بالكحول','tobacco':'الوقاية من التدخين','screen':'الرفاه الرقمي','stress':'إدارة التوتر','wellbeing':'الصحة النفسية','substances':'التوعية بالمواد','family':'دعم الأسرة','prevention':'الوقاية','community':'الأنشطة المجتمعية'},
                    'tn':{'alcohol':'sensibilisation alcool','tobacco':'prévention tabac','screen':'bien-être numérique','stress':'gestion du stress','wellbeing':'bien-être','substances':'sensibilisation','family':'soutien familial','prevention':'prévention','community':'activité communautaire'},
                }
                if shared:
                    reason[0]+=' '+', '.join(names[lang][key] for key in sorted(shared))+'.'
            if s['format']: reason.append(c['why_format'])
            if s['city']: reason.append(c['why_city'])
            if s['type']: reason.append(c['why_type'])
            ranked.append((score,e['date'],e.get('time',''),e['id'],' '.join(reason)))
        ranked.sort(key=lambda x:(-x[0],x[1],x[2],x[3]))
        if intent=='more': ranked=[r for r in ranked if r[3] not in s['shown']]
        has_more=len([r for r in ranked if r[3] not in s['shown']])>0 if intent=='why' else len(ranked)>limit
        if intent=='why' and s['shown']:
            recent=set(s['shown'][-limit:]); ranked=[r for r in ranked if r[3] in recent]
        selected=ranked[:limit]
        if intent!='why': s['shown']=list(dict.fromkeys((s['shown'] if intent=='more' else [])+[r[3] for r in selected]))[-500:]
        msg=c['empty'] if not selected else c['why'] if intent=='why' else c['more'] if intent=='more' else c['all'] if intent=='all' else c['found'] if queries else c['cold']
        return {'state':s,'message':msg,'items':[{'id':r[3],'reason':r[4]} for r in selected],'mode':self.mode,'language':lang,'has_more':has_more}
