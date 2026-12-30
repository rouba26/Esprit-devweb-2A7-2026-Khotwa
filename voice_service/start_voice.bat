@echo off
cd /d "%~dp0"
if not exist ".venv\Scripts\python.exe" (
  py -3.11 -m venv .venv
  if errorlevel 1 goto error
)
".venv\Scripts\python.exe" -c "import flask, faster_whisper, waitress" >nul 2>&1
if errorlevel 1 (
  ".venv\Scripts\python.exe" -m pip install -r requirements.txt
  if errorlevel 1 goto error
)
".venv\Scripts\python.exe" server.py
if errorlevel 1 goto error
exit /b 0
:error
echo Erreur: installez Python 3.11 64 bits, verifiez Internet et relancez.
pause
