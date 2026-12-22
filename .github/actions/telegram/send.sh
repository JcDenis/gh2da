#!/usr/bin/env bash
# Send a Telegram message from environment variables, see action.yml. Always exits with 0.
set -uo pipefail

api="${TELEGRAM_API:-https://api.telegram.org}"
format="${TELEGRAM_FORMAT:-}"
message="${TELEGRAM_MESSAGE:-}"
# Seconds to wait after each failed try, none after the last one
read -ra waits <<< "${TELEGRAM_WAITS:-10 30 60 90 0}"
# Telegram limit is 4096 characters
if [ "${#message}" -gt 4000 ]; then
  message="${message:0:4000}…"
fi

# Set code (HTTP status, 000 without answer) and reason
function try_send {
  local answer
  # URL is given on standard input to keep the token out of the processes list
  answer=$(printf 'url = "%s/bot%s/sendMessage"\n' "$api" "${TELEGRAM_TOKEN:-}" | curl --config - -sS --max-time 20 -w '\n%{http_code}' \
    --data-urlencode "chat_id=${TELEGRAM_ID:-}" \
    --data-urlencode "disable_web_page_preview=${TELEGRAM_NO_PREVIEW:-false}" \
    --data-urlencode "parse_mode=$1" \
    --data-urlencode "text=${message}" 2>&1)
  code="${answer##*$'\n'}"
  reason="${answer%$'\n'*}"
}

if [ -z "${TELEGRAM_ID:-}" ] || [ -z "${TELEGRAM_TOKEN:-}" ]; then
  reason="secret TELEGRAM_ID or TELEGRAM_TOKEN is missing"
else
  for i in "${!waits[@]}"; do
    try_send "$format"
    if [ "$code" = "400" ] && [ -n "$format" ]; then
      echo "Message refused with format ${format}, sent again as plain text: ${reason}"
      format=""
      try_send ""
    fi
    if [ "$code" = "200" ]; then
      echo "Telegram message sent"
      exit 0
    fi
    echo "Try $((i + 1)) of ${#waits[@]} failed: ${code} ${reason}"
    # Wrong token, chat or message: trying again is useless
    case "$code" in 400|401|403|404) break ;; esac
    sleep "${waits[$i]}"
  done
fi

# Title "Telegram" is searched by telegram-watch.yml, do not change it
text="Message not sent (${reason//$'\n'/ })"$'\n'"${message}"
text="${text//'%'/%25}"
text="${text//$'\r'/}"
echo "::warning title=Telegram::${text//$'\n'/%0A}"
exit 0
