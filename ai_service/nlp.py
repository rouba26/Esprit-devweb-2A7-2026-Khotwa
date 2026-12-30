"""Finds themes in a free text written in French, Arabic, English or Tunisian Arabizi.

Rule based on purpose: it runs on this computer, nothing is sent outside, and every detection can be explained.
It names themes only. It never answers a question for the person and never gives a diagnosis.
"""
import re
import unicodedata

AR = re.compile(r"[\u0600-\u06FF]")


def normalize(text: str) -> str:
    t = unicodedata.normalize("NFKD", text.lower())
    t = "".join(c for c in t if not unicodedata.combining(c))        # French accents, Arabic vowel marks
    t = t.replace("ـ", "")
    for a, b in (("ٱ", "ا"), ("ى", "ي"), ("ة", "ه"), ("’", "'")):
        t = t.replace(a, b)
    return re.sub(r"(.)\1{2,}", r"\1\1", t)                            # "stresssss" -> "stress"


# (pattern, has_its_own_negation). Patterns are written on normalized text (no accents).
def P(*p):
    return [(x, False) for x in p]


def N(*p):
    return [(x, True) for x in p]


THEMES = {
    "stress": P(r"stress\w*", r"anxi\w+", r"angoiss\w+", r"deprim\w+", r"triste\w*", r"enerv\w+", r"sad\b", r"worried", r"overwhelm\w*",
                r"under pressure", r"sous pression", r"توتر", r"متوتر\w*", r"قلق\w*", r"الضغط", r"ضغط", r"حزين\w*", r"اكتئاب",
                r"mestressi\w*", r"mdhaye9", r"meda(y|i)e?9", r"mo(k|9)telle9", r"7zin", r"mtwatar", r"متغشش", r"مقلق"),
    "isolement": P(r"isol\w+", r"je me sens (tres )?seule?\b", r"solitude", r"lonely", r"alone", r"وحيد\w*", r"وحدي", r"وحده", r"منعزل\w*", r"العزله",
                   r"wa7di", r"wahdi", r"ma3zoul", r"نحب نقعد وحدي")
                 + N(r"je (ne )?vois plus (mes |les )?(amis|gens)", r"personne (a qui parler|ne me comprend)", r"no ?one to talk to",
                     r"nobody (gets|understands) me", r"ما عنديش (حد|شكون)", r"(لا )?(احد|حد) (لا )?يفهمني", r"ma3andich (chkoun|7ad)"),
    "social": P(r"pression (de|des|sociale)\w*", r"a cause (de mes|des) (amis|potes|copains)", r"avec mes (amis|potes|copains)", r"peer pressure", r"(potes|amis|copains) (m'obligent|me poussent|insistent)", r"friends (push|make|force) me",
                r"(with|because of) my friends", r"ضغط (الاصدقاء|اصحابي|الرفاق)", r"مع (اصحابي|اصدقائي)", r"ma3a s?7?ab(i)?", r"m3a s7ab(i)?"),
    "controle": P(r"perd\w* (le )?controle", r"hors de controle", r"losing control", r"lost control", r"out of control", r"plus que prevu",
                  r"more than i (planned|meant)", r"فقدت السيطره", r"خارج (عن )?السيطره", r"اكثر مما (اريد|كنت)")
                + N(r"(n'?arrive|arrive|parviens|reussis) (plus|pas) a (me |m'en |m')?(controler|controle|arreter|empecher)",
                    r"(ne )?(peux|sais) (plus|pas) (me )?(controler|arreter)", r"(can ?not|can't|cant|unable to) (control|stop)",
                    r"(صعوبه|عاجز|عجزت) (في )?(التحكم|السيطره|التوقف)", r"(لا|ما) (استطيع|اقدر|نجمش|نجم) (ان )?(اتوقف|التوقف|اتحكم|التحكم|اسيطر|نحبس)",
                    r"ma ?(3adech|3adch)? ?najem(ch)? ?n(controli|9if|a7bes|wa99ef)", r"ma ?najamtech ?n\w+", r"ma ?ne?je?mch ?n\w+",
                    r"ما (عادش )?نجمش (نحبس|نوقف|نتحكم|نكونترولي)"),
    "frequence": P(r"tous les jours", r"chaque (jour|soir|nuit)", r"de plus en plus", r"davantage", r"every ?day", r"every (night|evening)",
                   r"more and more", r"(drink|smoke|use)\w* more", r"كل (يوم|ليله)", r"اكثر فاكثر", r"يوميا", r"kol (youm|nhar|lila)", r"barcha (marrat|mouch)",
                   r"je (fume|bois|consomme) (beaucoup|trop)", r"تكيف برشا", r"نشرب برشا", r"netkayef barcha", r"nechrob barcha"),
    "consequences": P(r"disput\w+", r"mes (notes|etudes) (baiss\w+|chut\w+)", r"problemes? (d'argent|avec|a (la fac|l'ecole|la maison))", r"ma sante",
                      r"my (grades|health|family)", r"money problems?", r"arguments? with", r"مشاكل", r"خسرت", r"صحتي", r"دراستي",
                      r"mache?kel", r"9rayti", r"se77ti"),
    "pression": P(r"examen\w*", r"partiels?", r"revisions?", r"exams?\b", r"deadlines?", r"امتحان\w*", r"الامتحانات", r"ديفوار", r"examanet", r"examet", r"9raya", r"(ال)?قرايه"),
    "ennui": P(r"ennui\w*", r"je m'ennuie", r"bored\w*", r"boredom", r"(ال)?ملل", r"قلقان من الفراغ", r"فادد", r"فاده", r"fedd?a?d\b", r"fedet", r"qala9 mel fara8"),
    "activite": N(r"(je )?(ne )?(fais|pratique) (plus|pas) (de )?sport", r"(no|don't do any) (sport|exercise)", r"stopped exercising",
                  r"(لا|ما) (امارس|نعملش) (ال)?رياضه", r"ma na3melch? sport") + P(r"sedentaire", r"sedentary"),
    "maintien": P(r"j'?ai (essaye|tente) d'?(arreter|reduire|diminuer)", r"rechut\w+", r"tried to (quit|stop|cut)", r"relaps\w+",
                  r"حاولت (ان )?(اتوقف|التوقف|الاقلاع|نحبس|نبطل)", r"رجعت", r"7awelt ?n(a7bes|battel)", r"rja3t"),
}

TOPICS = {
    "alcool": P(r"alcool", r"alcohol", r"je bois", r"boire", r"i drink", r"drinking", r"biere", r"beer", r"vin\b", r"vodka", r"كحول", r"خمر", r"شراب", r"بيرا",
                r"nechrob (alcool|bira)", r"chrab"),
    "drogues": P(r"cannabis", r"drogue\w*", r"drugs?", r"weed", r"joints?\b", r"pilules?", r"cachets?", r"مخدرات", r"حشيش", r"زطله", r"حبوب", r"zatla", r"7chich"),
    "tabac": P(r"cigar\w+", r"tabac", r"tobacco", r"vap(e|oter|ing)\w*", r"chicha", r"shisha", r"سيجاره", r"سجائر", r"دخان", r"السيجاره", r"شيشه", r"cigarou?"),
    "smoke": P(r"je fume", r"fumer", r"fume\b", r"i smoke", r"smoking", r"ادخن", r"التدخين", r"نتكيف", r"netkayef", r"nkayef"),
    "usage": P(r"consomm\w+", r"استهلاك\w*", r"my habits?", r"mes habitudes"),
}

NEGATORS = {"pas", "ne", "n", "plus", "jamais", "aucun", "aucune", "sans", "not", "no", "never", "don't", "dont", "isn't", "without",
            "لا", "ما", "مش", "لست", "ليس", "لم", "بدون", "ma", "mch", "mech", "moch", "mouch", "mish"}
CLAUSE = re.compile(r"[.!?;,،؛؟\n]| mais | but | لكن | ama | بالحق ")
# "je n'arrive plus a arreter de fumer": "plus" there is not a negation of what follows
NOT_NEG_BEFORE = ("de plus en", "more and")


CONTROL = re.compile(r"(control|controler|controle|stop|arreter|arrete|limit|reduire|quit|التحكم|اتحكم|نتحكم|التوقف|اتوقف|نحبس|ncontroli|n7abes|na7bes)")


def negated(norm: str, start: int) -> bool:
    before = CLAUSE.split(" " + norm[:start])[-1]
    if before.rstrip().endswith(NOT_NEG_BEFORE):
        return False
    words = re.findall(r"[^\s']+", before)[-3:]
    # "I cannot control my drinking": the negation is about control, the drinking is real
    if any(CONTROL.match(w) for w in words):
        return False
    return any(w in NEGATORS for w in words)


def found(norm: str, patterns) -> bool:
    for pattern, own_negation in patterns:
        pat = normalize(pattern) if AR.search(pattern) else pattern
        for m in re.finditer(r"(?<![a-z0-9])" + pat if not AR.search(pat) else pat, norm):
            if own_negation or not negated(norm, m.start()):
                return True
    return False


FR = {"je", "suis", "les", "des", "une", "depuis", "avec", "mes", "pas", "quand", "sous", "et", "plus", "me", "sens"}
EN = {"i", "am", "the", "and", "feel", "my", "cannot", "can't", "when", "with", "since", "anymore", "to", "of"}


def languages(text: str) -> list[str]:
    norm = normalize(text)
    words = re.findall(r"[a-z0-9']+", norm)
    scores = {"fr": sum(w in FR for w in words), "en": sum(w in EN for w in words),
              "tn": sum(bool(re.search(r"[a-z][2379]|[2379][a-z]", w)) for w in words) * 2
                    + sum(w in {"w", "barcha", "rou7i", "najem", "ma3adech", "nheb", "chwaya", "ama"} for w in words) * 2}
    out = [k for k, v in sorted(scores.items(), key=lambda kv: -kv[1]) if v >= 2]
    arabic = len(AR.findall(text))
    if arabic:
        out.insert(0 if arabic > len(words) * 2 else len(out), "ar")
    return out or ["unknown"]


def analyse(text: str) -> dict:
    norm = normalize(text)
    themes = [k for k, p in THEMES.items() if found(norm, p)]
    topics = [k for k, p in TOPICS.items() if found(norm, p)]
    if "tabac" in topics or "drogues" in topics:
        topics = [t for t in topics if t != "smoke"]   # already known what is smoked
    if len(topics) > 1:
        topics = [t for t in topics if t != "usage"]
    return {"languages": languages(text), "themes": themes, "topics": topics}
