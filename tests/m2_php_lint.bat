@echo off
setlocal EnableDelayedExpansion
cd /d "%~dp0.."
set "PHP=C:\xampp\php\php.exe"
if not exist "%PHP%" (
  echo PHP XAMPP introuvable. Modifier le chemin dans tests\m2_php_lint.bat.
  pause
  exit /b 1
)
set failures=0
set checked=0
for /r %%F in (*.php) do (
  "%PHP%" -l "%%F" >nul 2>&1
  if errorlevel 1 (
    echo FAIL: %%F
    "%PHP%" -l "%%F"
    set /a failures+=1
  )
  set /a checked+=1
)
echo !checked! fichiers PHP controles. !failures! erreurs.
pause
if !failures! neq 0 exit /b 1
