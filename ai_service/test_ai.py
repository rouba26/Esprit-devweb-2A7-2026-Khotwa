"""python -m unittest test_ai   (all data here is invented, for tests only)"""
import unittest
from datetime import date, timedelta

import analysis
import nlp


class Themes(unittest.TestCase):
    def has(self, text, themes=(), topics=(), absent=()):
        r = nlp.analyse(text)
        for t in themes:
            self.assertIn(t, r["themes"], text)
        for t in topics:
            self.assertIn(t, r["topics"], text)
        for t in absent:
            self.assertNotIn(t, r["themes"] + r["topics"], text)

    def test_french(self):
        self.has("Je me sens isolé et je n'arrive plus à contrôler ma consommation.", ["isolement", "controle"], ["usage"])
        self.has("Depuis quelque temps, je me sens stressé, je m'isole de mes amis et je fume davantage sous pression.",
                 ["stress", "isolement", "frequence"], ["smoke"])

    def test_arabic(self):
        self.has("أشعر بالضغط وأجد صعوبة في التحكم في استهلاكي.", ["stress", "controle"], ["usage"])

    def test_tunisian(self):
        self.has("N7ess rou7i stressé w ma3adech najem ncontroli rou7i.", ["stress", "controle"])

    def test_english(self):
        self.has("I feel stressed and I cannot control my habits anymore.", ["stress", "controle"], ["usage"])

    def test_negation(self):
        self.has("Je ne suis pas stressé et je ne bois pas.", absent=["stress", "alcool"])
        self.has("I am not lonely, I never drink alcohol.", absent=["isolement", "alcool"])
        self.has("أنا لست متوتر", absent=["stress"])

    def test_language(self):
        self.assertEqual(nlp.languages("أنا متوتر")[0], "ar")
        self.assertEqual(nlp.languages("I feel that my habits are too much")[0], "en")
        self.assertEqual(nlp.languages("N7ess rou7i ta3ben barcha")[0], "tn")


class Analysis(unittest.TestCase):
    today = date(2026, 12, 26)

    def day(self, n):
        return (self.today - timedelta(days=n)).isoformat()

    def test_not_enough_data(self):
        r = analysis.journey(self.today, [], [{"day": self.day(2), "kind": "done"}], [])
        self.assertFalse(r["enough"])
        self.assertEqual(r["observations"][0]["code"], "too_recent")

    def test_trend(self):
        marks = [{"day": self.day(n), "kind": "done"} for n in (1, 2, 3, 4, 5, 20, 40)]
        r = analysis.journey(self.today, [], marks, [])
        self.assertEqual(r["observations"][0], {"code": "regular_up", "a": 5, "b": 1})

    def test_reevaluation_same_type_only(self):
        a = lambda n, mode, pct: {"date": self.day(n), "mode": mode, "pct": pct, "dims": {"stress": pct}, "themes": []}
        r = analysis.reevaluation([a(60, "complet", 70), a(30, "alcool", 10), a(1, "complet", 40)], [], [])
        self.assertEqual((r["before"], r["after"], r["down"]), (70, 40, ["stress"]))
        self.assertIsNone(analysis.reevaluation([a(1, "complet", 40)], [], []))


if __name__ == "__main__":
    unittest.main()
