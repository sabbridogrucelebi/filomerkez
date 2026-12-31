@echo off
chcp 65001 >nul
echo  MEHMET CELEBI TURIZM - Tarayici Koprusu kaldiriliyor...
powershell.exe -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='powershell.exe'\" | Where-Object { $_.CommandLine -like '*CelebiTarayici.ps1*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }" >nul 2>&1
del /Q "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\CelebiTarayici.vbs" >nul 2>&1
rmdir /S /Q "%LOCALAPPDATA%\CelebiTarayici" >nul 2>&1
echo  Kaldirildi.
pause
