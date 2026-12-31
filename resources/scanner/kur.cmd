@echo off
chcp 65001 >nul
title MEHMET CELEBI TURIZM - Tarayici Koprusu Kurulumu
echo.
echo  MEHMET CELEBI TURIZM - Tarayici Koprusu Kurulumu
echo  -----------------------------------------------
echo  Panelde "Tara" dugmesinin bilgisayara bagli tarayiciya
echo  erisebilmesi icin bu bilgisayara bir kez kurulur.
echo  Yonetici yetkisi gerekmez. Yalnizca bu bilgisayardan erisilebilir.
echo.

set "HEDEF=%LOCALAPPDATA%\CelebiTarayici"
if not exist "%HEDEF%" mkdir "%HEDEF%"

if not exist "%~dp0CelebiTarayici.ps1" (
  echo  HATA: CelebiTarayici.ps1 bu dosyayla ayni klasorde olmali.
  pause
  exit /b 1
)
copy /Y "%~dp0CelebiTarayici.ps1" "%HEDEF%\CelebiTarayici.ps1" >nul

rem Pencere acmadan calistiran baslatici
> "%HEDEF%\baslat.vbs" echo CreateObject("WScript.Shell").Run "powershell.exe -NoProfile -ExecutionPolicy Bypass -WindowStyle Hidden -File ""%HEDEF%\CelebiTarayici.ps1""", 0, False

rem Windows acilisinda otomatik baslat
copy /Y "%HEDEF%\baslat.vbs" "%APPDATA%\Microsoft\Windows\Start Menu\Programs\Startup\CelebiTarayici.vbs" >nul

rem Calisan eski surumu kapat, yenisini baslat
powershell.exe -NoProfile -Command "Get-CimInstance Win32_Process -Filter \"Name='powershell.exe'\" | Where-Object { $_.CommandLine -like '*CelebiTarayici.ps1*' } | ForEach-Object { Stop-Process -Id $_.ProcessId -Force }" >nul 2>&1
wscript.exe "%HEDEF%\baslat.vbs"

echo  Kurulum tamamlandi. Kopru calisiyor ve Windows acilisinda otomatik baslayacak.
echo  Paneli yenileyip belge yukleme ekranindaki "Tara" dugmesini kullanabilirsiniz.
echo.
echo  Kaldirmak icin: kaldir.cmd
echo.
pause
