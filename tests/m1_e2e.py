
"""
Tests de bout en bout M1 (HTTP réel) : passation adaptative, résultat, double soumission,
onglets désactivés, recommandations personnalisées (feedback, préférences), comparaison,
historique, PDF, isolation entre utilisateurs, Back Office, CSRF.
Usage : php -S 127.0.0.1:8099 -t . (depuis la racine du projet) puis  python3 tests/m1_e2e.py
"""
import re, sys, html, requests

BASE = sys.argv[1] if len(sys.argv) > 1 else "http://127.0.0.1:8099/index.php"
OK = KO = 0

def check(label, cond, info=""):
    global OK, KO
    if cond: OK += 1; print("  \033[32m✔\033[0m", label)
    else: KO += 1; print("  \033[31m✘", label, "\033[0m", info)

def csrf(text):
    m = re.search(r'name="csrf_token" value="([a-f0-9]+)"', text)
    return m.group(1) if m else ""

def login(email, pw="Khotwa@2026"):
    s = requests.Session()
    r = s.get(BASE, params={"action": "login"})
    r = s.post(BASE + "?action=login", data={"csrf_token": csrf(r.text), "email": email, "password": pw})
    return s, r

def get(s, action, **p):
    return s.get(BASE, params={"action": action, **p})

def run_assessment(s, mode, chooser):
    r = get(s, "so_intro")
    r = s.post(BASE + "?action=so_start", data={"csrf_token": csrf(r.text), "mode": mode})
    n = 0
    while True:
        r = get(s, "so_quiz")
        if "so_finish" in r.text:
            tok = re.search(r'name="submit_token" value="([a-f0-9]+)"', r.text).group(1)
            return s.post(BASE + "?action=so_finish", data={"csrf_token": csrf(r.text), "submit_token": tok}), tok, n
        qid = re.search(r'name="question_id" value="(\d+)"', r.text).group(1)
        vals = [int(v) for v in re.findall(r'name="valeur" value="(\d+)"', r.text)]
        s.post(BASE + "?action=so_answer", data={"csrf_token": csrf(r.text), "question_id": qid, "valeur": chooser(vals)})
        n += 1
        if n > 60: raise RuntimeError("boucle questionnaire")

print("\n\033[1mVisiteur\033[0m")
v = requests.Session()
r = get(v, "so_intro"); check("page d'introduction publique", r.status_code == 200 and "Un petit pas" in r.text)
r = get(v, "so_result_last"); check("résultat protégé : redirection vers la connexion", "action=login" in r.url)
r = get(v, "so_space"); check("vue d'ensemble protégée : redirection vers la connexion", "action=login" in r.url)

print("\n\033[1mUtilisateur : passation adaptative\033[0m")
s, r = login("sami@khotwa.tn"); check("connexion utilisateur", "dashboard" in r.url or "Mon espace" in r.text)
r, tok, n = run_assessment(s, "complet", lambda vals: vals[-1])
m = re.search(r"so_result&id=(\d+)", r.url); aid = m.group(1) if m else None
check(f"évaluation complète enregistrée ({n} questions)", aid is not None and "Niveau d" in r.text, r.url)
check("aide 190 affichée au niveau élevé", "190" in r.text and "Élevé" in r.text)
check("tendances et recommandations expliquées", "Tendances identifiées" in r.text and "Pourquoi on te la propose" in r.text)
r2 = s.post(BASE + "?action=so_finish", data={"csrf_token": csrf(r.text), "submit_token": tok})
check("double soumission : renvoi vers l'évaluation existante", f"id={aid}" in r2.url and "déjà été enregistrée" in r2.text)
r, tok2, n2 = run_assessment(s, "complet", lambda vals: vals[0])
aid2 = re.search(r"so_result&id=(\d+)", r.url).group(1)
check(f"seconde évaluation, questionnaire plus court si aucun signal ({n2} questions)", n2 < n, f"{n2} vs {n}")
check("comparaison avec l'évaluation précédente", "Comparaison détaillée" in r.text)

print("\n\033[1mRègles côté serveur\033[0m")
r = get(s, "so_intro"); s.post(BASE + "?action=so_start", data={"csrf_token": csrf(r.text), "mode": "alcool"})
r = get(s, "so_quiz"); qid = re.search(r'name="question_id" value="(\d+)"', r.text).group(1)
r = s.post(BASE + "?action=so_answer", data={"csrf_token": csrf(r.text), "question_id": qid, "valeur": "9"})
check("valeur hors options refusée", "Choisis une des réponses" in r.text)
r = s.post(BASE + "?action=so_answer", data={"csrf_token": csrf(r.text), "question_id": "999999", "valeur": "1"})
check("réponse à une question non attendue refusée", "actualit" in r.text)
r = s.post(BASE + "?action=so_answer", data={"csrf_token": "bad", "question_id": qid, "valeur": "1"})
check("jeton CSRF invalide refusé", "jeton de sécurité" in r.text.lower())
r = get(s, "so_quiz"); s.post(BASE + "?action=so_cancel", data={"csrf_token": csrf(r.text)})

print("\n\033[1mNavigation : « Vue d'ensemble » et « Mon résultat » actifs\033[0m")
r = get(s, "so_result_last"); check("Mon résultat fonctionne", r.status_code == 200 and "Niveau d" in r.text)
nav = re.search(r'<nav class="so-tabs".*?</nav>', r.text, re.S).group(0)
for lbl in ["Vue d&#039;ensemble", "Mon résultat", "Mon parcours", "Objectifs", "Habitudes &amp; déclencheurs", "Mon évolution", "Recommandations", "Notifications"]:
    check(f"onglet visible : {html.unescape(lbl)}", lbl in nav)
check("6 onglets désactivés (aria-disabled, sans lien)", nav.count('aria-disabled="true"') == 6 and nav.count("<a ") == 2)
check("liens de la barre : Vue d'ensemble et Mon résultat", re.findall(r'href="([^"]+)"', nav) == ["index.php?action=so_space", "index.php?action=so_result_last"])
r = get(s, "so_space"); check("Vue d'ensemble fonctionne", r.status_code == 200 and "voici où tu en es" in r.text and "Dernier score" in r.text and 'aria-current="page">Vue d' in r.text)
check("Mon évolution : suivi longitudinal alimenté par l'historique", 'data-evolution=' in r.text and "data-evo-metric" in r.text and "Comparer deux évaluations" not in r.text)
m = re.search(r'data-evolution="([^"]+)"', r.text); import json as _j; evo = _j.loads(html.unescape(m.group(1))) if m else {"evals": []}
check("Mon évolution : uniquement les évaluations de l'utilisateur connecté", {int(aid), int(aid2)} <= {e["id"] for e in evo["evals"]})
for act in ["so_plan", "so_goals", "so_prevention", "so_evolution", "so_recos", "so_notifications"]:
    r = get(s, act); check(f"{act} inaccessible par URL directe", "so_result" in r.url and "temporairement désactivée" in r.text, r.url)
for act in ["so_pros", "so_simulator", "so_step_toggle", "so_goal_save", "so_item_add", "so_prefs", "so_simulate"]:
    r = get(s, act); check(f"{act} supprimé (404)", r.status_code == 404, str(r.status_code))

print("\n\033[1mMon résultat : métiers M1\033[0m")
r = get(s, "so_result", id=aid2)
check("section « Évolution et historique » supprimée", "Évolution et historique" not in r.text and 'data-chart=' not in r.text)
check("comparaison avec la précédente intégrée", "Depuis ton évaluation du" in r.text)
check("section « Signaux d'évolution récents » supprimée", "Signaux d&#039;évolution récents" not in r.text and "Signaux d'évolution récents" not in r.text)
r = get(s, "so_compare", a=aid, b=aid2); check("comparaison détaillée", "Par dimension" in r.text and "Réponses qui ont changé" in r.text and 'aria-current="page">Mon résultat' in r.text)
r = get(s, "so_pdf", id=aid); check("PDF téléchargé", r.headers.get("Content-Type") == "application/pdf" and r.content.startswith(b"%PDF"))
r = get(s, "so_result", id=aid); check("ancienne évaluation : lien vers le dernier résultat", "plus ancienne" in r.text and "Actualiser selon mes retours" not in r.text)
r = get(s, "so_result_last"); fid = re.search(r'action=so_feedback".*?name="id" value="(\d+)"', r.text, re.S).group(1)
r = s.post(BASE + "?action=so_feedback", data={"csrf_token": csrf(r.text), "id": fid, "feedback": "pas_pour_moi"})
check("feedback enregistré", "ne te sera plus proposée" in r.text and "so_result" in r.url)
r = s.post(BASE + "?action=so_recos_refresh", data={"csrf_token": csrf(r.text)}); check("recommandations actualisées selon les retours", "recommandation" in r.text)
r = s.post(BASE + "?action=so_reco_prefs", data={"csrf_token": csrf(r.text), "types_preferes[]": ["activite"], "types_exclus[]": ["activite"]})
check("préférences contradictoires refusées", "à la fois préféré et exclu" in r.text)
r = s.post(BASE + "?action=so_reco_prefs", data={"csrf_token": csrf(r.text), "types_preferes[]": ["activite"], "motivations[]": ["stress"]})
check("préférences enregistrées", "Préférences enregistrées" in r.text)
r = s.post(BASE + "?action=so_reco_prefs", data={"csrf_token": "bad"}); check("préférences : CSRF exigé", "jeton de sécurité" in r.text.lower())

print("\n\033[1mIsolation entre utilisateurs\033[0m")
o, r = login("test_iso@khotwa.tn")
check("second utilisateur connecté", "dashboard" in r.url or "Mon espace" in r.text, r.url)
r = get(o, "so_result", id=aid); check("résultat d'un autre utilisateur : 404", r.status_code == 404)
r = get(o, "so_pdf", id=aid); check("PDF d'un autre utilisateur : 404", r.status_code == 404)
tok_o = csrf(get(o, "so_intro").text)
r = o.post(BASE + "?action=so_feedback", data={"csrf_token": tok_o, "id": fid, "feedback": "utile"}); check("feedback sur la recommandation d'un autre refusé", "introuvable" in r.text)
r = get(o, "so_compare", a=aid, b=aid2); check("comparaison des évaluations d'un autre : 404", r.status_code == 404)
r = o.post(BASE + "?action=so_delete", data={"csrf_token": tok_o, "id": aid}); check("suppression de l'évaluation d'un autre : 404", r.status_code == 404)
r = get(o, "admin_so"); check("utilisateur : Back Office interdit (403)", r.status_code == 403)

print("\n\033[1mBack Office\033[0m")
a, r = login("admin@khotwa.tn")
for act in ["admin_so", "admin_so_questions", "admin_so_question_form",
            "admin_so_settings"]:
    r = get(a, act); check(f"{act}", r.status_code == 200 and "Fatal error" not in r.text and "<b>Warning</b>" not in r.text, str(r.status_code))
for act in ["admin_so_templates", "admin_so_goals", "admin_so_supervision", "admin_so_recos", "admin_so_reco_form", "admin_so_patterns", "admin_so_pattern_form"]:
    r = get(a, act); check(f"{act} supprimé (404)", r.status_code == 404, str(r.status_code))
r = get(a, "admin_so"); check("statistiques : aucune donnée identifiante", "sami" not in r.text.split("sidebar-footer")[0].split("</aside>")[-1])
r = get(a, "admin_so_question_form")
r = a.post(BASE + "?action=admin_so_question_form", data={"csrf_token": csrf(r.text), "texte": "Test", "categorie": "alcool", "type": "oui_non", "dimension": "stress",
       "niveau": "depistage", "coefficient": "1", "ordre": "20", "opt_label[]": ["Non", "Oui", "Peut-être"], "opt_valeur[]": ["0", "0", "1"], "opt_code[]": ["", "", ""]})
check("BO : erreurs explicites (Oui/Non à 3 réponses, doublon de valeur)", "exactement 2" in r.text and "même valeur" in r.text)
r = get(a, "admin_so_questions"); used = re.search(r'name="id" value="(\d+)"><button class="btn btn-sm btn-ghost">Désactiver', r.text).group(1)
r = a.post(BASE + "?action=admin_so_question_delete", data={"csrf_token": csrf(r.text), "id": used})
check("BO : suppression d'une question utilisée refusée", "Suppression refusée" in r.text)
r = get(a, "admin_so_settings")
r = a.post(BASE + "?action=admin_so_settings", data={"csrf_token": csrf(r.text), "seuil_modere": "70", "seuil_eleve": "60"})
check("BO : seuils incohérents refusés", "strictement inférieur" in r.text or "nombre" in r.text)
r = get(a, "so_space"); check("admin redirigé hors de l'espace personnel", "admin_so" in r.url)

print(f"\n{'\033[31m' if KO else '\033[32m'}{OK} réussi(s), {KO} échec(s)\033[0m")
sys.exit(1 if KO else 0)
