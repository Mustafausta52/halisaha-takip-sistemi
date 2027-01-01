@echo off
chcp 65001 >nul
title Hali Saha Takip Sistemi - MySQL84 & Workbench Kurulum

echo ============================================================
echo   HALI SAHA TAKIP SISTEMI - OTOMATIK KURULUM VE BASLATMA
echo   Ogrenci: Mustafa Usta (254309013)
echo ============================================================
echo.

set "KAYNAK=%USERPROFILE%\Desktop\Halisaha_Takip_Sistemi"
set "HEDEF=C:\xampp\htdocs\Halisaha_Takip_Sistemi"
set "RAPOR=%KAYNAK%\Raporlar\Tum_Haftalar_Rapor_Mustafa_Usta_254309013.html"
set "WORKBENCH=C:\Program Files\MySQL\MySQL Workbench 8.0 CE\MySQLWorkbench.exe"
set "MYSQL_EXE=C:\Program Files\MySQL\MySQL Server 8.4\bin\mysql.exe"
if not exist "%MYSQL_EXE%" set "MYSQL_EXE=C:\xampp\mysql\bin\mysql.exe"

if not exist "%KAYNAK%" (
    echo [HATA] Proje klasoru bulunamadi: %KAYNAK%
    pause
    exit /b 1
)

echo [1/5] Proje dosyalari XAMPP htdocs klasorune kopyalaniyor...
xcopy "%KAYNAK%" "%HEDEF%" /E /I /Y >nul
echo       Tamamlandi: %HEDEF%

echo [2/5] MySQL84 servisi kontrol ediliyor...
sc query MySQL84 | find /I "RUNNING" >nul
if "%ERRORLEVEL%"=="1" (
    echo       MySQL84 baslatiliyor...
    net start MySQL84 >nul 2>&1
) else (
    echo       MySQL84 zaten calisiyor.
)

echo [3/5] XAMPP Apache kontrol ediliyor...
tasklist /FI "IMAGENAME eq httpd.exe" 2>NUL | find /I /N "httpd.exe">NUL
if "%ERRORLEVEL%"=="1" (
    echo       Apache baslatiliyor...
    start "" /B "C:\xampp\apache_start.bat"
    timeout /t 2 /nobreak >nul
) else (
    echo       Apache zaten calisiyor.
)

echo [4/5] Veritabani (kurulum.sql) MySQL84'e aktariliyor...
"%MYSQL_EXE%" -u root -p1234 < "%HEDEF%\kurulum.sql" 2>nul
if errorlevel 1 (
    "%MYSQL_EXE%" -u root < "%HEDEF%\kurulum.sql" 2>nul
)
if errorlevel 1 (
    echo [UYARI] Otomatik iceri aktarma basarisiz oldu.
    echo         MySQL Workbench icinden kurulum.sql dosyasini calistirabilirsiniz.
) else (
    echo       halisaha_takip veritabani ve test kayitlari hazir!
)

echo [5/5] Uygulama, MySQL Workbench ve 5 Haftalik Rapor aciliyor...
start "" "http://localhost/Halisaha_Takip_Sistemi/"
start "" "%RAPOR%"
if exist "%WORKBENCH%" (
    start "" "%WORKBENCH%"
)

echo.
echo ============================================================
echo   HAZIR! Test Hesaplari:
echo     1) Kullanici: mustafa  | Sifre: 123456
echo     2) Kullanici: ahmet    | Sifre: 123456
echo   MySQL84 Root Sifresi: 1234
echo ============================================================
pause
