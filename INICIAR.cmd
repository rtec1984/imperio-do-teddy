@echo off
cd /d "%~dp0"
start "" http://127.0.0.1:8822/
php -S 127.0.0.1:8822 -t public
pause
