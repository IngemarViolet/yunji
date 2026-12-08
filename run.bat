@echo off
chcp 65001 >nul
cd /d "%~dp0"
echo ============================================
echo   云集商城运营中台
echo   主站       http://127.0.0.1:8301
echo   联调服务   http://127.0.0.1:8302
echo ============================================
start "" /b "..\php81\php.exe" -S 127.0.0.1:8301 -t public
start "" /b "..\php81\php.exe" -S 127.0.0.1:8302 -t "..\partner-yjshop-bridge\public"
echo 两个服务已启动，关闭本窗口不影响后台进程。
echo 如需停止，请在任务管理器中结束对应的 php.exe 进程。
timeout /t 3 >nul
