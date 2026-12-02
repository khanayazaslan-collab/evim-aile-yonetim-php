@echo off
setlocal
if exist "%LOCALAPPDATA%\Evim\Evim_Baslat.ps1" (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%LOCALAPPDATA%\Evim\Evim_Baslat.ps1"
) else (
    powershell.exe -NoProfile -ExecutionPolicy Bypass -File "%~dp0windows\Evim_Baslat.ps1"
)
endlocal
