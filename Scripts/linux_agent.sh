#!/bin/bash

UUID="agent-001"
SERVER="http://your-server/api"
CACHE_FILE="/tmp/.agent_$UUID"
VERSION="1.0"

HOSTNAME=$(hostname)
OS=$(uname -o)
ARCH=$(uname -m)
KERNEL=$(uname -r)
IP=$(hostname -I | awk '{print $1}')

register_agent() {
  echo "[*] Registering agent..."
  curl -s -X POST "$SERVER/agents/register" \
    -H "Content-Type: application/json" \
    -d "{
      \"uuid\": \"$UUID\",
      \"hostname\": \"$HOSTNAME\",
      \"os\": \"$OS\",
      \"architecture\": \"$ARCH\",
      \"kernel_version\": \"$KERNEL\",
      \"ip_address\": \"$IP\",
      \"agent_version\": \"$VERSION\"
    }" && touch "$CACHE_FILE"
}

if [ ! -f "$CACHE_FILE" ]; then
  register_agent
fi

while true; do
  RESPONSE=$(curl -s -X POST "$SERVER/agents/checkin" \
    -H "Content-Type: application/json" \
    -d "{\"uuid\": \"$UUID\"}")

  CMD=$(echo "$RESPONSE" | jq -r '.command_text // empty')
  CMD_ID=$(echo "$RESPONSE" | jq -r '.id // empty')

  if [ -n "$CMD" ] && [ -n "$CMD_ID" ]; then
    echo "[*] Received command: $CMD"
    OUTPUT=$(eval "$CMD" 2>&1)
    curl -s -X POST "$SERVER/commands/result" \
      -H "Content-Type: application/json" \
      -d "{
        \"uuid\": \"$UUID\",
        \"command_id\": $CMD_ID,
        \"output\": \"$(echo "$OUTPUT" | sed 's/"/\\"/g')\",
        \"status\": \"executed\"
      }"
  fi

  sleep 10
done
