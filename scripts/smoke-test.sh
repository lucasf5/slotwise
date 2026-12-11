#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${1:-http://localhost:8080}"
SLUG="studio-aurora"
JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

step() { printf '\n==> %s\n' "$1"; }

step "Health check"
curl -fsS "$BASE_URL/up" > /dev/null

step "Read the storefront"
storefront="$(curl -fsS "$BASE_URL/api/public/$SLUG")"
service_id="$(jq -r '.data.services[0].id' <<< "$storefront")"
professional_id="$(jq -r '.data.services[0].professional_ids[0]' <<< "$storefront")"
echo "service=$service_id professional=$professional_id"

step "Find the next free slot"
slot=""
for offset in $(seq 1 10); do
  day="$(date -u -d "+$offset day" +%F)"
  slot="$(curl -fsS "$BASE_URL/api/public/$SLUG/slots?service_id=$service_id&professional_id=$professional_id&date=$day" | jq -r '.data[0] // empty')"
  [ -n "$slot" ] && break
done
[ -n "$slot" ]
echo "slot=$slot"

step "Book it"
booking="$(curl -fsS -X POST "$BASE_URL/api/public/$SLUG/bookings" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d "{\"service_id\":$service_id,\"professional_id\":$professional_id,\"starts_at\":\"$slot\",\"customer\":{\"name\":\"Smoke Test\",\"email\":\"smoke@example.com\",\"phone\":\"+5585999990000\"}}")"
booking_id="$(jq -r '.data.id' <<< "$booking")"
jq -e '.data.status == "pending_payment" and (.data.payment.pix_code | startswith("000201"))' <<< "$booking" > /dev/null

step "Pay with the sandbox"
curl -fsS -X POST "$BASE_URL/api/public/$SLUG/bookings/$booking_id/simulate-payment" -H 'Accept: application/json' \
  | jq -e '.data.status == "confirmed"' > /dev/null

step "Sign in to the panel"
curl -fsS -c "$JAR" -H "Referer: $BASE_URL/entrar" "$BASE_URL/sanctum/csrf-cookie" > /dev/null
xsrf="$(awk '$6 == "XSRF-TOKEN" { print $7 }' "$JAR" | python3 -c 'import sys, urllib.parse; print(urllib.parse.unquote(sys.stdin.read().strip()))')"
curl -fsS -b "$JAR" -c "$JAR" -X POST "$BASE_URL/api/auth/login" \
  -H "Referer: $BASE_URL/entrar" -H "X-XSRF-TOKEN: $xsrf" \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"email":"owner@slotwise.test","password":"slotwise-demo-2026"}' | jq -e '.data.role == "owner"' > /dev/null

step "Wait for the worker to send the WhatsApp confirmation"
for attempt in $(seq 1 30); do
  sent="$(curl -fsS -b "$JAR" -H "Referer: $BASE_URL/painel" -H 'Accept: application/json' "$BASE_URL/api/dashboard" \
    | jq '[.data.recent_messages[] | select(.template == "booking_confirmed" and .sent_at != null and (.body | contains("Smoke Test")))] | length')"
  [ "$sent" -ge 1 ] && break
  sleep 2
done
[ "$sent" -ge 1 ]

echo "Smoke test passed."
