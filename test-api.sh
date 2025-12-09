#!/bin/bash

BASE_URL="http://localhost:8080"

echo "Testing Chat Server API"
echo "======================="
echo ""

# Create users
echo "Creating users..."
ALICE=$(curl -s -X POST "$BASE_URL/users/add" -H "Content-Type: application/json" -d '{"username": "alice"}')
ALICE_ID=$(echo "$ALICE" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Alice created (ID: $ALICE_ID)"

BOB=$(curl -s -X POST "$BASE_URL/users/add" -H "Content-Type: application/json" -d '{"username": "bob"}')
BOB_ID=$(echo "$BOB" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Bob created (ID: $BOB_ID)"
echo ""

# Create chat
echo "Creating chat..."
CHAT=$(curl -s -X POST "$BASE_URL/chats/add" -H "Content-Type: application/json" -d "{\"name\": \"general\", \"users\": [\"$ALICE_ID\", \"$BOB_ID\"]}")
CHAT_ID=$(echo "$CHAT" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Chat created (ID: $CHAT_ID)"
echo ""

# Send messages
echo "Sending messages..."
MSG1=$(curl -s -X POST "$BASE_URL/messages/add" -H "Content-Type: application/json" -d "{\"chat\": \"$CHAT_ID\", \"author\": \"$ALICE_ID\", \"type\": \"text\", \"content\": \"Hello!\"}")
MSG1_ID=$(echo "$MSG1" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Message sent (ID: $MSG1_ID)"

sleep 1

MSG2=$(curl -s -X POST "$BASE_URL/messages/add" -H "Content-Type: application/json" -d "{\"chat\": \"$CHAT_ID\", \"author\": \"$BOB_ID\", \"type\": \"text\", \"content\": \"Hi there!\"}")
MSG2_ID=$(echo "$MSG2" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Message sent (ID: $MSG2_ID)"
echo ""

# Test image upload
echo "Testing image upload..."
BASE64_IMG="iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=="
IMG=$(curl -s -X POST "$BASE_URL/messages/add" -H "Content-Type: application/json" -d "{\"chat\": \"$CHAT_ID\", \"author\": \"$ALICE_ID\", \"type\": \"image\", \"content\": \"$BASE64_IMG\", \"ext\": \"png\"}")
IMG_ID=$(echo "$IMG" | grep -o '"id":[0-9]*' | grep -o '[0-9]*')
echo "  Image uploaded (ID: $IMG_ID)"
echo ""

# Get chats
echo "Getting user chats..."
curl -s -X POST "$BASE_URL/chats/get" -H "Content-Type: application/json" -d "{\"user\": \"$ALICE_ID\"}" | jq '.'
echo ""

# Get messages
echo "Getting chat messages..."
curl -s -X POST "$BASE_URL/messages/get" -H "Content-Type: application/json" -d "{\"chat\": \"$CHAT_ID\"}" | jq '.'
echo ""

echo "Done."
echo "Created: $ALICE_ID (alice), $BOB_ID (bob), chat $CHAT_ID, messages: $MSG1_ID, $MSG2_ID, $IMG_ID"
