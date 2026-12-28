@echo off
cd /d "%~dp0"
if not exist ".venv\Scripts\python.exe" (
  py -3.11 -m venv .venv
  if errorlevel 1 goto error
)
".venv\Scripts\python.exe" -c "import fastapi, uvicorn, numpy, sklearn" >nul 2>&1
if errorlevel 1 (
  ".venv\Scripts\python.exe" -m pip install -r requirements.txt
  if errorlevel 1 goto error
)
if /i "%~1"=="lexical" goto lexical
".venv\Scripts\python.exe" -c "import sentence_transformers" >nul 2>&1
if errorlevel 1 (
  ".venv\Scripts\python.exe" -m pip install -r requirements-semantic.txt
  if errorlevel 1 goto lexical
)
".venv\Scripts\python.exe" server.py
if errorlevel 1 goto error
exit /b 0
:lexical
".venv\Scripts\python.exe" server.py --lexical
if errorlevel 1 goto error
exit /b 0
:error
echo Install Python 3.11 64 bits, verify Internet and restart.
pause
