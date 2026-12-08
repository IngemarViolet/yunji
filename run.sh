#!/usr/bin/env bash
# 云集商城运营中台 - 启动脚本（主站 8301 + 联调服务 8302）
set -u

cd "$(dirname "$0")"

php_bin="../php81/php.exe"
if [ ! -f "$php_bin" ]; then
    php_bin="php"
fi

echo "============================================"
echo "  云集商城运营中台"
echo "  主站       http://127.0.0.1:8301"
echo "  联调服务   http://127.0.0.1:8302"
echo "============================================"

"$php_bin" -S 127.0.0.1:8301 -t public &
pid_main=$!

"$php_bin" -S 127.0.0.1:8302 -t "../partner-yjshop-bridge/public" &
pid_bridge=$!

echo "主站进程 PID: $pid_main"
echo "联调服务进程 PID: $pid_bridge"

trap 'kill "$pid_main" "$pid_bridge" 2>/dev/null; exit 0' INT TERM
wait
