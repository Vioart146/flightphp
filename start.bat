@echo off
cd /d "%~dp0"
if not exist vendor\autoload.php (
 call composer install
 if errorlevel 1 goto fail
)
if not exist storage\lost-found.sqlite (
 call php scripts\init.php
 if errorlevel 1 goto fail
)
php -S localhost:8000 -t public public/router.php
exit /b
:fail
echo Installation impossible. Verifiez PHP et Composer.
pause
exit /b 1
