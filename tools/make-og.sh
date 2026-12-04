#!/usr/bin/env bash
# تصویر پیش‌فرض اشتراک‌گذاری (۱۲۰۰×۶۳۰) از tools/og-template.html ساخته می‌شود.
# رندر با Chromium انجام می‌شود تا متن فارسی/RTL درست چیده شود (resvg جهت RTL را نمی‌فهمد).
#   bash tools/make-og.sh [مسیر-chromium]
set -euo pipefail
cd "$(dirname "$0")/.."
CHROME="${1:-$(command -v chromium || command -v chromium-browser || echo /tmp/chromium)}"
"$CHROME" --headless --disable-gpu --no-sandbox --hide-scrollbars \
  --force-device-scale-factor=1 --window-size=1200,630 \
  --screenshot="$(pwd)/tools/og-default.jpg" \
  "file://$(pwd)/tools/og-template.html"
echo "نوشته شد: tools/og-default.jpg"
