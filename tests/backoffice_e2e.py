"""Back Office, end to end: fills the real forms of every module, checks the database, then removes everything it created.
Usage: python tests/backoffice_e2e.py [http://localhost/khotwa-integration/index.php]      (standard library only)
Needs the demo accounts. Compares the number of rows of every table before and after (the activity log grows, as it should)."""
import re, sys, subprocess, secrets, datetime, pathlib
import urllib.request as U, urllib.parse as P, http.cookiejar as C
from html.parser import HTMLParser
BASE = sys.argv[1] if len(sys.argv) > 1 else 'http://localhost/khotwa-integration/index.php'
HERE = pathlib.Path(__file__).parent; PW = re.search(r'pw="([^"]+)"', (HERE / 'integration_e2e.py').read_text('utf8')).group(1)
OK = KO = 0; TAG = 'zz' + secrets.token_hex(3)
def check(label, cond, info=''):
    global OK, KO
    if cond: OK += 1
    else: KO += 1; print('  KO', label, '|', str(info)[:300])
def sql(q):
    r = subprocess.run([r'C:\xampp\mysql\bin\mysql.exe', '-uroot', '-N', '--default-character-set=utf8mb4', 'khotwa_integration', '-e', q], capture_output=True, text=True, encoding='utf8')
    if r.returncode: print('SQL', r.stderr)
    return r.stdout.strip()
class Forms(HTMLParser):
    """Every form of a page with the values a browser would send."""
    def __init__(s, t): super().__init__(); s.all = []; s.f = None; s.sel = s.ta = s.leg = None; s.feed(t)
    def handle_starttag(s, tag, a):
        a = dict(a)
        if tag == 'form': s.f = {'action': a.get('action', ''), 'data': [], 'buttons': []}; s.all.append(s.f)
        if not s.f: return
        n = a.get('name')
        if tag == 'input' and n and 'disabled' not in a and a.get('type') != 'file':
            if a.get('type') in ('checkbox', 'radio') and 'checked' not in a: return
            s.f['data'].append([n, a.get('value', '')])
        elif tag == 'button' and n: s.f['buttons'].append((n, a.get('value', '')))
        elif tag == 'select' and 'disabled' not in a: s.sel = [n, None]
        elif tag == 'option' and s.sel and ('selected' in a or s.sel[1] is None): s.sel[1] = a.get('value', '')
        elif tag == 'textarea': s.ta = [n, '']
    def handle_data(s, d):
        if s.ta: s.ta[1] += d
    def handle_endtag(s, tag):
        if tag == 'form': s.f = None
        if tag == 'select' and s.sel: s.f['data'].append([s.sel[0], s.sel[1] or '']); s.sel = None
        if tag == 'textarea' and s.ta: s.f['data'].append(s.ta); s.ta = None
class R: pass
class Browser:
    def __init__(s): s.o = U.build_opener(U.HTTPCookieProcessor(C.CookieJar()))
    def go(s, url, data=None):
        if not url.startswith('http'): url = BASE.rsplit('/', 1)[0] + '/' + url
        try: x = s.o.open(url, P.urlencode([tuple(x) for x in (data.items() if isinstance(data, dict) else data)]).encode() if data is not None else None, timeout=30)
        except U.HTTPError as e: x = e
        r = R(); r.text = x.read().decode('utf8', 'replace'); r.url = x.geturl(); r.code = x.getcode()
        for w in re.findall(r'(?:<b>)?(?:Warning|Notice|Fatal error|Deprecated)(?:</b>)?:[^\n]{0,160}', r.text): check('no PHP message on ' + r.url.split('action=')[-1], False, w)
        r.msg = ' '.join(re.sub('<[^>]+>', ' ', m) for m in re.findall(r'<div class="alert[^>]*>(.*?)</div>', r.text, re.S)); return r
    def get(s, action, **p): return s.go(BASE + '?' + P.urlencode({'action': action, **p}))
    def send(s, page, action, match=None, press=None, **new):
        """Submits the form that goes to `action` (and holds `match`), after changing some values, like a person would."""
        for f in Forms(page.text).all:
            if not re.search(r'action=' + action + r'(&|$)', f['action']): continue
            if match and not all([k, str(v)] in f['data'] for k, v in match.items()): continue
            if press and press not in f['buttons']: continue
            d = [x for x in f['data'] if x[0] not in new and x[0] + '[]' not in new]
            for k, v in new.items():
                if v is None: continue
                d += [[k, y] for y in (v if isinstance(v, list) else [v])]
            return s.go(f['action'], d + ([list(press)] if press else []))
        check('form ' + action + ' found', False, match); return page
    def login(s, mail, pw): return s.send(s.get('login'), 'login', email=mail, password=pw)

tables = sql("SELECT table_name FROM information_schema.tables WHERE table_schema='khotwa_integration' AND table_type='BASE TABLE'").split()
count = lambda: {t: sql(f'SELECT COUNT(*) FROM {t}') for t in tables if t != 'logs'}
before = count(); settings = sql('SELECT * FROM orientation_settings'); keep = sql('CHECKSUM TABLE questions, behavioral_patterns, recommendations, myth_facts, goal_templates, support_groups, campaigns, events, lessons, quizzes, users')
a = Browser(); r = a.login('admin@khotwa.tn', PW); check('admin login', 'action=admin' in r.url, r.url)
day = lambda n: (datetime.date.today() + datetime.timedelta(days=n)).isoformat()
one = lambda t, col: sql(f"SELECT MAX(id) FROM {t} WHERE {col} LIKE '{TAG}%'")

# accounts
secret = 'A1' + secrets.token_hex(6)
def account(name, role, **x): return a.send(a.get('admin_user_create'), 'admin_user_create', username=TAG + name, email=f'{TAG}{name}@example.test', password=secret, role=role, actif='1', **x)
r = account('m', 'user'); m = sql(f"SELECT id FROM users WHERE username='{TAG}m'"); check('add a member', m and 'admin_users' in r.url, r.msg)
r = account('m', 'user'); check('same email refused', 'admin_user_create' in r.url and r.msg, r.msg)
r = account('p', 'professional', specialite='', ville='', telephone='', numero_ordre=''); check('professional without details refused', r.msg and not sql(f"SELECT id FROM users WHERE username='{TAG}p'"), r.msg)
spec = re.search(r'<option value="([^"]+)"[^>]*>', re.search(r'<select id="specialite".*?</select>', a.get('admin_user_create').text, re.S).group(0).replace('<option value="">', '')).group(1)
r = account('p', 'professional', specialite=spec, ville='Tunis', telephone='+216 71 000 000', numero_ordre='ZZ-1000'); p = sql(f"SELECT id FROM users WHERE username='{TAG}p'"); check('add a professional', p, r.msg)
if not (m and p): sys.exit('stopped: no test accounts')
r = a.send(a.get('admin_user_edit', id=p), 'admin_user_edit', ville='Sousse', description='Test profile.'); check('edit account', sql(f'SELECT ville FROM users WHERE id={p}') == 'Sousse', r.msg)
check('edit keeps the password', 'action=login' not in Browser().login(f'{TAG}p@example.test', secret).url)
L = lambda: a.get('admin_users', q=TAG)
r = a.send(L(), 'admin_user_toggle', {'id': m}); check('block', sql(f'SELECT actif FROM users WHERE id={m}') == '0' and TAG in r.url, r.url)
check('blocked member cannot log in', 'action=login' in Browser().login(f'{TAG}m@example.test', secret).url)
check('filter blocked', TAG + 'm' in a.get('admin_users', etat='bloque').text); a.send(L(), 'admin_user_toggle', {'id': m}); check('unblock', sql(f'SELECT actif FROM users WHERE id={m}') == '1')
r = a.send(L(), 'admin_user_role', {'id': m}, role='admin'); check('change role', sql(f'SELECT role FROM users WHERE id={m}') == 'admin', r.msg); a.send(L(), 'admin_user_role', {'id': m}, role='user'); check('role back', sql(f'SELECT role FROM users WHERE id={m}') == 'user')
sql(f'UPDATE users SET valide=0 WHERE id={p}'); r = a.get('admin_pros'); check('pending shown', TAG + 'p' in r.text)
a.send(r, 'admin_pro_decision', {'id': p}, ('decision', 'valider')); check('approve', sql(f'SELECT valide FROM users WHERE id={p}') == '1')
r = a.send(a.get('admin_pros', q=TAG), 'admin_user_toggle', {'id': p}); check('block from Professionals comes back there', 'admin_pros' in r.url and sql(f'SELECT actif FROM users WHERE id={p}') == '0', r.url)
check('blocked professional leaves the list', TAG + 'p' not in a.get('medical_network').text); a.send(a.get('admin_pros', q=TAG), 'admin_user_toggle', {'id': p})
r = account('d', 'professional', specialite=spec, ville='Tunis', telephone='+216 71 000 001', numero_ordre='ZZ-1001'); d = sql(f"SELECT id FROM users WHERE username='{TAG}d'"); sql(f'UPDATE users SET valide=0 WHERE id={d}')
a.send(a.get('admin_pros'), 'admin_pro_decision', {'id': d}, ('decision', 'refuser')); check('decline', not sql(f'SELECT id FROM users WHERE id={d}'))
check('CSV of accounts', a.get('admin_export').text.count('\n') >= int(before['users'])); check('log filter', 'Log in' in a.get('admin_logs', type='login').text or 'ogged in' in a.get('admin_logs', type='login').text)
me = sql("SELECT id FROM users WHERE email='admin@khotwa.tn'"); tok = lambda pg: re.search(r'name="csrf_token" value="([^"]+)', pg.text).group(1)
a.go(BASE + '?action=admin_user_delete', {'csrf_token': tok(L()), 'id': me}); a.go(BASE + '?action=admin_user_toggle', {'csrf_token': tok(L()), 'id': me}); check('admin cannot remove or block themself', sql(f'SELECT actif FROM users WHERE id={me}') == '1')
member = Browser(); member.login(f'{TAG}m@example.test', secret); pro = Browser(); pro.login(f'{TAG}p@example.test', secret)

# medical network
sql(f"INSERT INTO appointments (user_id,professional_id,date_rdv,heure,motif,mode,statut) VALUES ({m},{p},'{day(9)}','10:00','{TAG} a','presentiel','confirme'),({m},{p},'{day(-3)}','10:00','{TAG} b','presentiel','termine')")
x, y = sql(f"SELECT id FROM appointments WHERE motif LIKE '{TAG}%' ORDER BY id").split(); LA = lambda: a.get('admin_appointments', search=TAG)
r = a.send(LA(), 'admin_appointment_cancel', {'id': x}); check('cancel appointment', sql(f'SELECT statut FROM appointments WHERE id={x}') == 'annule', r.msg)
check('completed appointment: nothing to do', 'name="id" value="' + y + '"' not in LA().text)
r = a.send(a.get('admin_consultation_new'), 'admin_consultation_save', appointment_id=y, motif=TAG + ' visit', symptomes='Text.', diagnostic='Text.', traitement='Text.', date_consultation=day(-3) + 'T10:30'); k = one('consultations', 'motif'); check('add report', k not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_consultation_edit', id=k), 'admin_consultation_save', motif=TAG + ' edited'); check('edit report', sql(f'SELECT motif FROM consultations WHERE id={k}') == TAG + ' edited', r.msg)
check('report edit without a report goes to the list', 'admin_consultations' in a.get('admin_consultation_edit').url); check('stats page', 'Most requested' in a.get('admin_medical_stats').text)
a.send(a.get('admin_consultations', q=TAG), 'admin_consultation_delete', {'id': k}); check('delete report', not sql(f'SELECT id FROM consultations WHERE id={k}'))
a.send(LA(), 'admin_appointment_delete', {'id': x}); check('delete cancelled appointment', not sql(f'SELECT id FROM appointments WHERE id={x}'))

# smart orientation
r = a.send(a.get('admin_so_question_form'), 'admin_so_question_form', texte=TAG + ' question?', categorie='general', type='echelle', ordre='90', **{'opt_label[]': ['Low', 'Middle', 'High'], 'opt_valeur[]': ['0', '5', '10'], 'opt_code[]': ['', '', '']}, actif=None)
q = one('questions', 'texte'); check('add question', q not in ('', 'NULL'), r.msg)
LQ = lambda: a.get('admin_so_questions', q=TAG); a.send(LQ(), 'admin_so_question_toggle', {'id': q}); check('question on', sql(f'SELECT actif FROM questions WHERE id={q}') == '1')
r = a.send(a.get('admin_so_question_form', id=q), 'admin_so_question_form', texte=TAG + ' changed?'); check('edit question', sql(f'SELECT texte FROM questions WHERE id={q}') == TAG + ' changed?', r.msg)
a.send(LQ(), 'admin_so_question_delete', {'id': q}); check('delete question', not sql(f'SELECT id FROM questions WHERE id={q}'))
b = sql('SELECT MIN(id) FROM behavioral_patterns'); name = sql(f'SELECT nom FROM behavioral_patterns WHERE id={b}'); LB = lambda: a.get('admin_so_pattern_form', id=b)
a.send(LB(), 'admin_so_pattern_form', nom=TAG); check('edit pattern', sql(f'SELECT nom FROM behavioral_patterns WHERE id={b}') == TAG); a.send(LB(), 'admin_so_pattern_form', nom=name); check('pattern back', sql(f'SELECT nom FROM behavioral_patterns WHERE id={b}') == name)
r = a.send(LB(), 'admin_so_pattern_form', seuil='5'); check('pattern threshold checked', r.msg)
for want in ('0', '1'): a.send(a.get('admin_so_patterns'), 'admin_so_pattern_toggle', {'id': b}); check('pattern on/off', sql(f'SELECT actif FROM behavioral_patterns WHERE id={b}') == want)
r = a.send(a.get('admin_so_advice_form'), 'admin_so_advice_form', titre=TAG + ' advice', description='A test suggestion for the back office.', action_concrete='Nothing to do, this is a test.', actif=None, **{'pattern[]': [re.search(r'name="pattern\[\]" value="([^"]+)', a.get('admin_so_advice_form').text).group(1)]}); v = one('recommendations', 'titre'); check('add suggestion', v not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_so_advice_form', id=v), 'admin_so_advice_form', titre=TAG + ' advice 2'); check('edit suggestion', sql(f'SELECT titre FROM recommendations WHERE id={v}') == TAG + ' advice 2', r.msg); check('suggestion keeps its link', sql(f'SELECT COUNT(*) FROM recommendation_links WHERE recommendation_id={v}') == '1')
LV = lambda: a.get('admin_so_advice', q=TAG); a.send(LV(), 'admin_so_advice_toggle', {'id': v}); check('suggestion on', sql(f'SELECT actif FROM recommendations WHERE id={v}') == '1'); a.send(LV(), 'admin_so_advice_delete', {'id': v}); check('delete suggestion', not sql(f'SELECT id FROM recommendations WHERE id={v}'))
r = a.send(a.get('admin_so_settings'), 'admin_so_settings', seuil_modere='999'); check('settings checked', r.msg and sql('SELECT * FROM orientation_settings') == settings, r.msg)

# recovery journey
code = re.search(r'name="code" value="([^"]+)"', a.get('m3_admin_ideas').text).group(1); LI = lambda: a.get('m3_admin_ideas')
r = a.send(LI(), 'm3_admin_idea_toggle', {'code': code}); check('hide a goal', 'admin_ideas' in r.url and code in a.get('m3_admin_ideas', state='hidden').text, r.msg); a.send(a.get('m3_admin_ideas', state='hidden'), 'm3_admin_idea_toggle', {'code': code})
r = a.send(a.get('m3_admin_idea_form', code=code), 'm3_admin_idea_form', title=TAG + ' goal edited'); check('edit a goal', TAG in a.get('m3_admin_ideas', state='edited').text, r.msg); a.send(a.get('m3_admin_ideas', state='edited'), 'm3_admin_idea_delete', {'code': code}); check('restore the original', TAG not in LI().text)
theme = re.search(r'<option value="([a-z]+)"', re.search(r'<select id="theme".*?</select>', a.get('m3_admin_idea_form').text, re.S).group(0)).group(1)
r = a.send(a.get('m3_admin_idea_form'), 'm3_admin_idea_form', title=TAG + ' own goal', why='It is a test.', theme=theme, rhythm='daily', times='3'); own = a.get('m3_admin_ideas', state='own'); check('add a goal', TAG in own.text, r.msg)
oc = re.search(r'name="code" value="([^"]+)"', own.text); a.send(own, 'm3_admin_idea_delete', {'code': oc.group(1)} if oc else None); check('delete own goal', TAG not in a.get('m3_admin_ideas', state='own').text); check('no change left', sql('SELECT COUNT(*) FROM journey_ideas') == before['journey_ideas'], sql('SELECT * FROM journey_ideas'))
r = a.send(a.get('m3_admin_templates'), 'm3_admin_template_save', titre=TAG + ' model', description='Test.', type='reduire', valeur_depart='10', valeur_cible='5', unite='a day', actif=None); t = one('goal_templates', 'titre'); check('add goal model', t not in ('', 'NULL'), r.msg)
r = a.send(a.get('m3_admin_templates', edit=t), 'm3_admin_template_save', valeur_cible='4'); check('edit goal model', float(sql(f'SELECT valeur_cible FROM goal_templates WHERE id={t}')) == 4, r.msg); a.send(a.get('m3_admin_templates'), 'm3_admin_template_toggle', {'id': t}); check('goal model on', sql(f'SELECT actif FROM goal_templates WHERE id={t}') == '1'); a.send(a.get('m3_admin_templates'), 'm3_admin_template_delete', {'id': t}); check('delete goal model', not sql(f'SELECT id FROM goal_templates WHERE id={t}'))
g = sql('SELECT MIN(id) FROM goals')
if g not in ('', 'NULL'):
    old = sql(f'SELECT categorie FROM goals WHERE id={g}'); other = 'autre' if old != 'autre' else 'tabac'; a.send(a.get('m3_admin_list'), 'm3_admin_category', {'id': g}, categorie=other); check('goal topic', sql(f'SELECT categorie FROM goals WHERE id={g}') == other); a.send(a.get('m3_admin_list'), 'm3_admin_category', {'id': g}, categorie=old); check('goal topic back', sql(f'SELECT categorie FROM goals WHERE id={g}') == old)
check('totals as CSV', ',' in a.get('m3_admin_export').text or ';' in a.get('m3_admin_export').text)

# support
r = a.send(a.get('admin_support_group_create'), 'admin_support_group_create', nom=TAG + ' circle', description='A circle made by a test.', animateur_id=p); c = one('support_groups', 'nom'); check('add circle', c not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_support_group_edit', id=c), 'admin_support_group_edit', nom=TAG + ' circle 2'); check('edit circle', sql(f'SELECT CONCAT(nom,animateur_id) FROM support_groups WHERE id={c}') == f'{TAG} circle 2{p}', r.msg)
LG = lambda: a.get('admin_support_groups', q=TAG); a.send(LG(), 'admin_support_group_toggle', {'id': c}); check('archive circle', sql(f'SELECT statut FROM support_groups WHERE id={c}') == 'archive'); a.send(LG(), 'admin_support_group_toggle', {'id': c})
sql(f"INSERT INTO posts (group_id,user_id,type,contenu,statut,nb_signalements,signaleurs) VALUES ({c},{m},'public','{TAG} one','signale',1,'[{p}]'),({c},{m},'public','{TAG} two','signale',1,'[{p}]')")
o1, o2 = sql(f"SELECT id FROM posts WHERE contenu LIKE '{TAG}%' ORDER BY id").split(); LM = lambda: a.get('admin_support_moderation'); st = lambda i: sql(f'SELECT statut FROM posts WHERE id={i}')
D = lambda i, v: a.send(LM(), 'admin_post_decision', {'id': i, 'decision': v}) if ['decision', v] in sum([f['data'] for f in Forms(LM().text).all], []) else a.send(LM(), 'admin_post_decision', {'id': i}, ('decision', v))
D(o1, 'masquer'); check('hide message', st(o1) == 'masque'); D(o1, 'retablir'); check('show message again', st(o1) == 'visible'); D(o2, 'bloquer'); check('block the author', sql(f'SELECT actif FROM users WHERE id={m}') == '0' and st(o2) == 'masque'); sql(f'UPDATE users SET actif=1 WHERE id={m}'); D(o2, 'supprimer'); check('delete message', st(o2) == '')
a.send(LG(), 'admin_support_group_delete', {'id': c}); check('delete circle', not sql(f'SELECT id FROM support_groups WHERE id={c}'))

# education
r = a.send(a.get('admin_lesson_form'), 'admin_lesson_form', titre=TAG + ' lesson', resume='Short.', contenu='Text of the lesson, long enough to be read by someone.', categorie='tabac'); l = one('lessons', 'titre'); check('add lesson', l not in ('', 'NULL') and sql(f'SELECT statut FROM lessons WHERE id={l}') == 'brouillon', r.msg)
check('draft hidden from members', TAG not in member.get('lesson', id=l).text); LL = lambda: a.get('admin_lessons', q=TAG); a.send(LL(), 'admin_lesson_status', {'id': l}); check('publish', sql(f'SELECT statut FROM lessons WHERE id={l}') == 'publie'); check('published seen by members', TAG in member.get('lesson', id=l).text)
r = a.send(a.get('admin_lesson_form', id=l), 'admin_lesson_form', titre=TAG + ' lesson 2'); check('edit keeps it published', sql(f'SELECT CONCAT(titre,statut) FROM lessons WHERE id={l}') == TAG + ' lesson 2publie', r.msg)
Q = lambda n, **z: {'titre': TAG + ' quiz', 'game_type': 'questions', 'score_passage': '2', 'question[]': [f'Question {i}?' for i in range(n)], **{f'options[{i}][]': ['Yes', 'No', 'Maybe', 'Never'] for i in range(n)}, 'correct[]': ['1'] * n, 'explanation[]': ['Because.'] * n, **z}
check('lesson offered for a quiz', TAG in a.get('admin_quiz_form').text); r = a.send(a.get('admin_quiz_form', lesson_id=l), 'admin_quiz_form', **Q(3)); z = one('quizzes', 'titre'); check('add quiz', z not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_quiz_form', id=z), 'admin_quiz_form', **Q(3, titre=TAG + ' quiz 2')); check('edit quiz', sql(f'SELECT titre FROM quizzes WHERE id={z}') == TAG + ' quiz 2', r.msg); check('member can take it', TAG in member.get('quiz_take', id=z).text)
r = a.send(a.get('admin_quiz_form', id=z), 'admin_quiz_form', titre=TAG + ' game', game_type='memory'); check('turn into a game', sql(f'SELECT game_type FROM quizzes WHERE id={z}') == 'memory', r.msg)
a.send(a.get('admin_quizzes', q=TAG), 'admin_quiz_delete', {'id': z}); check('delete quiz', not sql(f'SELECT id FROM quizzes WHERE id={z}')); a.send(LL(), 'admin_lesson_delete', {'id': l}); check('delete lesson', not sql(f'SELECT id FROM lessons WHERE id={l}'))
r = a.send(a.get('admin_myths'), 'admin_myths', statement=TAG + ' is a test statement.', explanation='This explanation is long enough to pass.', is_fact='1', actif=None); f = one('myth_facts', 'statement'); check('add statement', f not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_myths', id=f), 'admin_myths', is_fact='0'); check('edit statement', sql(f'SELECT is_fact FROM myth_facts WHERE id={f}') == '0', r.msg); LF = lambda: a.get('admin_myths', q=TAG); a.send(LF(), 'admin_myth_toggle', {'id': f}); check('show statement', sql(f'SELECT actif FROM myth_facts WHERE id={f}') == '1'); a.send(LF(), 'admin_myth_delete', {'id': f}); check('delete statement', not sql(f'SELECT id FROM myth_facts WHERE id={f}'))

# community
r = a.send(a.get('admin_campaign_create'), 'admin_campaign_create', titre=TAG + ' campaign', description='Test.', date_debut=day(0), date_fin=day(20), support_goal='10'); c = one('campaigns', 'titre'); check('add campaign', c not in ('', 'NULL'), r.msg)
r = a.send(a.get('admin_campaign_edit', id=c), 'admin_campaign_edit', support_goal='12'); check('edit campaign', sql(f'SELECT support_goal FROM campaigns WHERE id={c}') == '12', r.msg)
def event(n): a.send(a.get('admin_event_create', campaign=c), 'admin_event_create', campaign_id=c, titre=TAG + n, description='Test.', date_event=day(5), heure='10:00', format='in_person', lieu='Library', ville='Tunis', capacite='5'); return one('events', 'titre')
e1 = event(' event'); check('add event', e1 not in ('', 'NULL')); r = a.send(a.get('admin_event_edit', id=e1), 'admin_event_edit', capacite='6'); check('edit event', sql(f'SELECT capacite FROM events WHERE id={e1}') == '6', r.msg)
sql(f'INSERT INTO event_registrations (event_id,user_id) VALUES ({e1},{m})'); check('who registered', TAG + 'm' in a.get('admin_event_registrants', id=e1).text); check('registered as CSV', TAG + 'm' in a.get('event_export', id=e1).text)
LE = lambda: a.get('admin_events', q=TAG); r = a.send(LE(), 'event_cancel', {'id': e1}); check('cancel event, back to the list', sql(f'SELECT statut FROM events WHERE id={e1}') == 'annule' and 'admin_events' in r.url, r.url)
a.send(LE(), 'admin_event_delete', {'id': e1}); check('delete event', not sql(f'SELECT id FROM events WHERE id={e1}')); a.send(a.get('admin_campaigns', q=TAG), 'admin_campaign_delete', {'id': c}); check('delete campaign', not sql(f'SELECT id FROM campaigns WHERE id={c}'))

# only administrators, and never without the security token
acts = [x for x in dict.fromkeys(re.findall(r"case '((?:m3_)?admin[a-z0-9_]*)'", (HERE.parent / 'index.php').read_text('utf8')))]
for who, b in (('visitor', Browser()), ('member', member), ('professional', pro)):
    bad = [x for x in acts if 'class="ad"' in (g := b.get(x)).text or 'action=' + x == g.url.split('?')[-1] and g.code == 200 and 'action=login' not in g.url]
    check(f'{who} refused on {len(acts)} admin addresses', not bad, bad)
w = [x for x in acts if re.search(r'_(toggle|delete|decision|role|status|save|cancel|category)$', x)]
for x in w: a.go(BASE + '?action=' + x, {'id': m, 'code': code, 'decision': 'bloquer', 'role': 'admin', 'statut': 'annule'}); a.get(x, id=m)
check(f'{len(w)} actions refused without token', sql(f'SELECT CONCAT(role,actif) FROM users WHERE id={m}') == 'user1' and sql('SELECT COUNT(*) FROM journey_ideas') == before['journey_ideas'])
home = a.get('admin').text; nav = set(re.findall(r'action=((?:m3_)?admin[a-z_]*)', home)); need = 'admin_users admin_pros admin_logs admin_ratings admin_so admin_so_questions admin_so_patterns admin_so_advice admin_so_assessments admin_so_settings admin_medical_stats admin_appointments admin_consultations m3_admin m3_admin_ideas m3_admin_list admin_support_stats admin_support_groups admin_support_moderation admin_wellbeing_stats admin_learning_stats admin_lessons admin_quizzes admin_myths admin_community_stats admin_campaigns admin_events'.split()
check('everything is one click from the dashboard', not set(need) - nav, set(need) - nav)

# leave nothing behind
for i in (m, p): a.send(L(), 'admin_user_delete', {'id': i})
check('delete accounts', not sql(f"SELECT id FROM users WHERE username LIKE '{TAG}%'")); after = count(); check('same number of rows as before', after == before, {t: (before[t], after[t]) for t in before if before[t] != after[t]})
print(f'{OK} passed, {KO} failed')
sys.exit(1 if KO else 0)
