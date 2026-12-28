"""Describes how a journey evolves. Descriptive only: it counts and compares, it does not predict.

Returns codes and numbers; all the sentences shown to people live in PHP, where they are translated.
"""
from datetime import date, timedelta

# M1 dimension -> theme of the Recovery Journey goals
GOAL_THEME = {"stress": "cravings", "isolement": "support", "social": "triggers", "controle": "triggers", "pression": "routine",
              "ennui": "activity", "activite": "healthy", "frequence": "progress", "consequences": "care", "maintien": "progress"}


def _days(rows, start: date, end: date, kind: str = "done") -> set:
    return {r["day"] for r in rows if r.get("kind", "done") == kind and start <= date.fromisoformat(r["day"]) <= end}


def journey(today: date, steps: list, marks: list, moods: list) -> dict:
    ago = lambda n: today - timedelta(days=n)
    weeks = [len(_days(marks, ago(7 * w + 6), ago(7 * w))) for w in range(7, -1, -1)]
    obs, sug = [], []
    first = min([m["day"] for m in marks] + [s["created"] for s in steps], default=None)
    age = (today - date.fromisoformat(first)).days + 1 if first else 0

    now, before = len(_days(marks, ago(13), today)), len(_days(marks, ago(27), ago(14)))
    if age < 28:
        obs.append({"code": "too_recent", "a": age})
    else:
        code = "regular_up" if now - before >= 2 else "regular_down" if before - now >= 2 else "regular_same"
        obs.append({"code": code, "a": now, "b": before})
        hard_now, hard_before = len(_days(marks, ago(13), today, "hard")), len(_days(marks, ago(27), ago(14), "hard"))
        if hard_now != hard_before:
            obs.append({"code": "hard_days", "a": hard_now, "b": hard_before})

    recent = [m["mood"] for m in moods if ago(13) <= date.fromisoformat(m["day"]) <= today]
    older = [m["mood"] for m in moods if ago(27) <= date.fromisoformat(m["day"]) < ago(13)]
    if len(recent) >= 3 and len(older) >= 3:
        diff = sum(recent) / len(recent) - sum(older) / len(older)
        obs.append({"code": "mood_up" if diff >= .5 else "mood_down" if diff <= -.5 else "mood_same"})

    for status, code in (("done", "theme_done"), ("let_go", "theme_left")):
        count: dict = {}
        for s in steps:
            if s["status"] == status:
                count[s["theme"]] = count.get(s["theme"], 0) + 1
        if count:
            theme = max(sorted(count), key=count.get)
            if count[theme] >= 2:
                obs.append({"code": code, "theme": theme, "a": count[theme]})

    if sum(s["status"] == "let_go" and s.get("reason") == "too_big" for s in steps) >= 2:
        sug.append({"code": "smaller"})
    if steps and now == 0:
        sug.append({"code": "restart"})
    return {"weeks": weeks, "observations": obs, "suggestions": sug, "enough": age >= 28}


def themes_to_offer(assessments: list, steps: list) -> list:
    """Themes of the last assessment that have no goal yet."""
    if not assessments:
        return []
    last = assessments[-1]
    wanted = list(last.get("themes", [])) + [d for d, v in sorted(last.get("dims", {}).items(), key=lambda kv: -kv[1]) if v >= 50]
    busy = {s["theme"] for s in steps if s["status"] in ("active", "resting")}
    out = []
    for d in wanted:
        theme = GOAL_THEME.get(d)
        if theme and theme not in busy and theme not in out:
            out.append(theme)
    return out[:2]


def reevaluation(assessments: list, steps: list, marks: list) -> dict | None:
    """Compares the last assessment with the previous one OF THE SAME TYPE."""
    if not assessments:
        return None
    last = assessments[-1]
    same = [a for a in assessments[:-1] if a["mode"] == last["mode"]]
    if not same:
        return None
    prev = same[-1]
    a, b = date.fromisoformat(prev["date"]), date.fromisoformat(last["date"])
    dims = {d: round(last["dims"][d] - prev["dims"][d], 1) for d in last["dims"] if d in prev["dims"]}
    old, new = set(prev.get("themes", [])), set(last.get("themes", []))
    return {"mode": last["mode"], "before": prev["pct"], "after": last["pct"], "delta": round(last["pct"] - prev["pct"], 1),
            "days": (b - a).days, "previous_date": prev["date"], "last_date": last["date"],
            "up": [d for d, v in dims.items() if v >= 10], "down": [d for d, v in dims.items() if v <= -10],
            "themes_new": sorted(new - old) if old else [], "themes_gone": sorted(old - new) if new else [],
            "themes_kept": sorted(old & new),
            "guided": bool(old) != bool(new),     # one was guided by a talk, the other not: compare with care
            "active_days": len(_days(marks, a, b)),
            "goals_done": sum(1 for s in steps if s.get("done") and a <= date.fromisoformat(s["done"]) <= b)}
