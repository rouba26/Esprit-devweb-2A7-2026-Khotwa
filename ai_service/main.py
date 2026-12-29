"""KHOTWA local AI service. Listens on 127.0.0.1 only; every call needs the shared token written by PHP.

No name, e-mail or user id is received. The free text is analysed in memory: it is never stored nor logged.
"""
import hmac
from datetime import date
from pathlib import Path

import numpy as np
from fastapi import Depends, FastAPI, Header, HTTPException
from pydantic import BaseModel, Field

import analysis
import companion
import nlp

TOKEN_FILE = Path(__file__).resolve().parent.parent / "storage" / "ai_token.txt"


def token_required(x_khotwa_token: str = Header(default="")):
    token = TOKEN_FILE.read_text().strip() if TOKEN_FILE.exists() else ""
    if not token or not hmac.compare_digest(x_khotwa_token.encode(), token.encode()):
        raise HTTPException(403, "Access denied.")


app = FastAPI(title="KHOTWA AI", docs_url=None, redoc_url=None, openapi_url=None, dependencies=[Depends(token_required)])


class Bandit(BaseModel):
    themes: dict[str, tuple[float, float]]  # theme -> (finished, let go or passed over)
    seed: int


class Text(BaseModel):
    text: str = Field(min_length=1, max_length=1500)


class Journey(BaseModel):
    today: date
    assessments: list[dict] = Field(default_factory=list, max_length=200)
    steps: list[dict] = Field(default_factory=list, max_length=1000)
    marks: list[dict] = Field(default_factory=list, max_length=5000)
    moods: list[dict] = Field(default_factory=list, max_length=1000)


class Chat(BaseModel):
    messages: list[dict] = Field(min_length=1, max_length=12)
    profile: dict = Field(default_factory=dict)
    language: str = "en"


@app.post("/chat")
def chat(req: Chat):
    try:
        reply = companion.ask(companion.build_messages(req.messages, req.profile, req.language))
    except (OSError, ValueError, KeyError):      # Ollama stopped, model not downloaded yet, too slow
        raise HTTPException(503, "The model is not available.")
    return {"reply": "" if companion.is_unsafe(reply) else reply, "blocked": companion.is_unsafe(reply)}


@app.post("/recommend")
def recommend(req: Bandit):
    rng = np.random.default_rng(req.seed)  # same day, same member: the list does not jump on reload
    draws = {t: float(rng.beta(max(w, 0) + 1, max(l, 0) + 1)) for t, (w, l) in sorted(req.themes.items())}
    return {"draws": draws, "best": max(draws, key=draws.get) if draws else None}


@app.post("/themes")
def themes(req: Text):
    return nlp.analyse(req.text)


@app.post("/analysis")
def analyse(req: Journey):
    return {"journey": analysis.journey(req.today, req.steps, req.marks, req.moods),
            "offer": analysis.themes_to_offer(req.assessments, req.steps),
            "reevaluation": analysis.reevaluation(req.assessments, req.steps, req.marks)}
