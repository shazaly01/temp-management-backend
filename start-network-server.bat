@echo off
chcp 65001 > nul

:: التأكد من تشغيل السكربت بصلاحيات المسؤول (Administrator) لفتح جدار الحماية وتسجيل الخدمات
net session >nul 2>&1
if %errorlevel% neq 0 (
    echo [تنبيه]: يرجى تشغيل هذا الملف كمسؤول (Run as Administrator) لتفعيل إعدادات الشبكة.
    pause
    exit
)

cd /d "%~dp0"

:: 1. فتح منفذ 8000 في جدار حماية الويندوز للسماح للأجهزة الأخرى بالاتصال أوفلاين
netsh advfirewall firewall show rule name="Template System HTTP" >nul 2>&1
if %errorlevel% neq 0 (
    netsh advfirewall firewall add rule name="Template System HTTP" dir=in action=allow protocol=TCP localport=8000 > nul
)

:: 2. فحص وتشغيل خادم MySQL المحمول كخدمة صامتة
sc query "TemplateMySQL" >nul 2>&1
if %errorlevel% neq 0 (
    :: إذا لم تكن الخدمة مسجلة، نقوم بتسجيلها ديناميكياً من المسار الحالي
    "%~dp0mysql\bin\mysqld.exe" --install "TemplateMySQL" --defaults-file="%~dp0mysql\my.ini" > nul
)
net start "TemplateMySQL" >nul 2>&1

:: 3. فحص وتشغيل خادم Apache/Nginx المحمول كخدمة صامتة لخدمة لارافيل والواجهة
sc query "TemplateApache" >nul 2>&1
if %errorlevel% neq 0 (
    "%~dp0apache\bin\httpd.exe" -k install -n "TemplateApache" > nul
)
net start "TemplateApache" >nul 2>&1

:: 4. فتح المتصفح على السيرفر الرئيسي للشبكة
start http://localhost:8000/spa
exit
