"""Loopback-only FastAPI service; no user IDs, clinical scores or external inference calls."""
from pathlib import Path
import hmac, os, secrets, sys, threading
from datetime import date
from typing import Literal
from fastapi import FastAPI, Header, HTTPException, Depends
from pydantic import BaseModel, Field, ConfigDict
import uvicorn
from engine import Ranker

ROOT=Path(__file__).resolve().parent.parent
TOKEN_PATH=ROOT/'storage'/'event_ai_token.txt'
app=FastAPI(title='KHOTWA Event Assistant',docs_url=None,redoc_url=None,openapi_url=None)
lock=threading.Lock()
ranker=Ranker()

def token():
    TOKEN_PATH.parent.mkdir(exist_ok=True)
    if not TOKEN_PATH.exists():
        try:
            with TOKEN_PATH.open('x',encoding='ascii') as f: f.write(secrets.token_hex(32))
            try: TOKEN_PATH.chmod(0o600)
            except OSError: pass
        except FileExistsError: pass
    return TOKEN_PATH.read_text(encoding='ascii').strip()

def auth(x_khotwa_event_token: str=Header(default='')):
    if not hmac.compare_digest(x_khotwa_event_token, token()): raise HTTPException(403,'Access denied')

class Event(BaseModel):
    model_config=ConfigDict(extra='forbid')
    id:int=Field(gt=0)
    title:str=Field(max_length=150)
    description:str=Field(default='',max_length=1800)
    campaign:str=Field(default='',max_length=150)
    campaign_description:str=Field(default='',max_length=600)
    date:date
    time:str=Field(max_length=8)
    city:str=Field(default='',max_length=100)
    format:Literal['online','in_person']
    capacity:int=Field(ge=1)
    available:int=Field(ge=0)
    registrations:int=Field(ge=0)
class State(BaseModel):
    model_config=ConfigDict(extra='forbid')
    query:str=Field(default='',max_length=500)
    format:Literal['','in_person','online']=''
    city:str=Field(default='',max_length=100)
    window:Literal['','today','tomorrow','week']=''
    type:Literal['','workshop','talk','walk']=''
    language:Literal['en','fr','ar','tn']='en'
    shown:list[int]=Field(default_factory=list,max_length=500)
    hidden:list[int]=Field(default_factory=list,max_length=500)
class Input(BaseModel):
    model_config=ConfigDict(extra='forbid')
    events:list[Event]=Field(max_length=500)
    message:str=Field(default='',max_length=500)
    state:State=Field(default_factory=State)
    context:list[str]=Field(default_factory=list,max_length=12)
    profile_city:str=Field(default='',max_length=100)
    prefs:dict[str,str]=Field(default_factory=dict)
    interface:Literal['en','fr','ar']='en'
    operation:Literal['chat','initial','more','all','why','hide']='chat'
    today:date
@app.middleware('http')
async def private_response(request,call_next):
    try:
        if int(request.headers.get('content-length','0'))>3_000_000:
            from fastapi.responses import JSONResponse
            return JSONResponse({'detail':'Request too large'},status_code=413)
    except ValueError: raise HTTPException(400,'Invalid content length')
    response=await call_next(request);response.headers['Cache-Control']='no-store';return response
@app.get('/health',dependencies=[Depends(auth)])
def health(): return {'ready':True,'mode':ranker.mode}
@app.post('/api/chat',dependencies=[Depends(auth)])
def chat(data:Input):
    allowed={'format':{'online','in_person'},'window':{'today','tomorrow','week'},'type':{'workshop','talk','walk'}}
    prefs={k:v for k,v in data.prefs.items() if (k=='city' and len(v)<=100) or (k in allowed and v in allowed[k])}
    if any(len(v)>500 for v in data.context): raise HTTPException(400,'Context too long')
    with lock:
        return ranker.recommend([e.model_dump(mode='json') for e in data.events], data.message,data.state.model_dump(),data.context,data.profile_city,prefs,data.interface,data.operation,data.today)
def main():
    global ranker
    token()
    if '--lexical' not in sys.argv:
        try:
            from sentence_transformers import SentenceTransformer
            print('Loading multilingual semantic model (first launch downloads weights)...',flush=True)
            ranker=Ranker(SentenceTransformer('sentence-transformers/paraphrase-multilingual-MiniLM-L12-v2',device='cpu',cache_folder=str(ROOT/'storage'/'event_ai_models'),trust_remote_code=False))
        except Exception:
            print('Semantic model unavailable. Using transparent TF-IDF text similarity instead.',flush=True)
    print('Khotwa Event Assistant ready: http://127.0.0.1:8767 ('+ranker.mode+')',flush=True)
    uvicorn.run(app,host='127.0.0.1',port=8767,access_log=False,log_level='warning')
if __name__=='__main__': main()
