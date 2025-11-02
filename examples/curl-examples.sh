#!/bin/bash

###############################################################################
# Qolaba OpenCode Adapter - cURL Examples
#
# Diese Datei enthält Beispiele für die Verwendung der Adapter-API mit cURL.
#
# Verwendung:
#   1. Setzen Sie die Umgebungsvariablen:
#      export QOLABA_API_KEY="ihr-api-key"
#      export WORDPRESS_URL="https://ihre-domain.de"
#
#   2. Führen Sie die gewünschten Beispiele aus:
#      bash curl-examples.sh
#
###############################################################################

# Konfiguration
API_KEY="${QOLABA_API_KEY:-your_api_key_here}"
BASE_URL="${WORDPRESS_URL:-http://localhost}/wp-json/opencode-qolaba/v1"

# Farben für Output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

# Hilfsfunktionen
print_header() {
    echo -e "\n${BLUE}========================================${NC}"
    echo -e "${BLUE}$1${NC}"
    echo -e "${BLUE}========================================${NC}\n"
}

print_success() {
    echo -e "${GREEN}✓ $1${NC}"
}

print_error() {
    echo -e "${RED}✗ $1${NC}"
}

print_info() {
    echo -e "${YELLOW}ℹ $1${NC}"
}

# Überprüfe Konfiguration
if [ "$API_KEY" = "your_api_key_here" ]; then
    print_error "Bitte setzen Sie QOLABA_API_KEY als Umgebungsvariable"
    echo "Beispiel: export QOLABA_API_KEY='ihr-key'"
    exit 1
fi

###############################################################################
# Beispiel 1: Health Check (keine Authentifizierung erforderlich)
###############################################################################
print_header "Beispiel 1: Health Check"

print_info "Request:"
echo "curl -X GET \"$BASE_URL/health\""

print_info "\nResponse:"
curl -s -X GET "$BASE_URL/health" | jq '.'

###############################################################################
# Beispiel 2: Verbindungstest
###############################################################################
print_header "Beispiel 2: Verbindungstest"

print_info "Request:"
echo "curl -X GET \"$BASE_URL/test\" \\"
echo "  -H \"Authorization: Bearer \$QOLABA_API_KEY\""

print_info "\nResponse:"
curl -s -X GET "$BASE_URL/test" \
  -H "Authorization: Bearer $API_KEY" | jq '.'

###############################################################################
# Beispiel 3: Verfügbare Modelle auflisten
###############################################################################
print_header "Beispiel 3: Verfügbare Modelle auflisten"

print_info "Request:"
echo "curl -X GET \"$BASE_URL/models\" \\"
echo "  -H \"Authorization: Bearer \$QOLABA_API_KEY\""

print_info "\nResponse:"
curl -s -X GET "$BASE_URL/models" \
  -H "Authorization: Bearer $API_KEY" | jq '.'

###############################################################################
# Beispiel 4: Einfache Chat-Completion
###############################################################################
print_header "Beispiel 4: Einfache Chat-Completion (GPT-3.5)"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-3.5-turbo",
    "messages": [
      {
        "role": "user",
        "content": "Was ist die Hauptstadt von Deutschland?"
      }
    ]
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-3.5-turbo",
    "messages": [
      {
        "role": "user",
        "content": "Was ist die Hauptstadt von Deutschland?"
      }
    ]
  }' | jq '.'

###############################################################################
# Beispiel 5: Chat mit System Message
###############################################################################
print_header "Beispiel 5: Chat mit System Message"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-4",
    "messages": [
      {
        "role": "system",
        "content": "Du bist ein hilfreicher Mathematik-Tutor."
      },
      {
        "role": "user",
        "content": "Erkläre mir die Quadratische Formel."
      }
    ],
    "temperature": 0.7,
    "max_tokens": 200
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-4",
    "messages": [
      {
        "role": "system",
        "content": "Du bist ein hilfreicher Mathematik-Tutor."
      },
      {
        "role": "user",
        "content": "Erkläre mir die Quadratische Formel."
      }
    ],
    "temperature": 0.7,
    "max_tokens": 200
  }' | jq '.'

###############################################################################
# Beispiel 6: Multi-Turn Conversation
###############################################################################
print_header "Beispiel 6: Multi-Turn Conversation"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "claude-3-sonnet",
    "messages": [
      {
        "role": "user",
        "content": "Ich mag Pizza."
      },
      {
        "role": "assistant",
        "content": "Das ist schön! Pizza ist ein beliebtes Gericht."
      },
      {
        "role": "user",
        "content": "Was mag ich nochmal?"
      }
    ]
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "claude-3-sonnet",
    "messages": [
      {
        "role": "user",
        "content": "Ich mag Pizza."
      },
      {
        "role": "assistant",
        "content": "Das ist schön! Pizza ist ein beliebtes Gericht."
      },
      {
        "role": "user",
        "content": "Was mag ich nochmal?"
      }
    ]
  }' | jq '.'

###############################################################################
# Beispiel 7: Claude Model verwenden
###############################################################################
print_header "Beispiel 7: Claude Model verwenden"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "claude-3-opus",
    "messages": [
      {
        "role": "user",
        "content": "Schreibe ein kurzes Haiku über Programmierung."
      }
    ],
    "temperature": 0.9,
    "max_tokens": 100
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "claude-3-opus",
    "messages": [
      {
        "role": "user",
        "content": "Schreibe ein kurzes Haiku über Programmierung."
      }
    ],
    "temperature": 0.9,
    "max_tokens": 100
  }' | jq '.'

###############################################################################
# Beispiel 8: Gemini Model verwenden
###############################################################################
print_header "Beispiel 8: Gemini Model verwenden"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gemini-pro",
    "messages": [
      {
        "role": "user",
        "content": "Was sind die drei wichtigsten Eigenschaften von Quantencomputern?"
      }
    ],
    "max_tokens": 150
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gemini-pro",
    "messages": [
      {
        "role": "user",
        "content": "Was sind die drei wichtigsten Eigenschaften von Quantencomputern?"
      }
    ],
    "max_tokens": 150
  }' | jq '.'

###############################################################################
# Beispiel 9: Mistral Model verwenden
###############################################################################
print_header "Beispiel 9: Mistral Model verwenden"

print_info "Request:"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "mistral-large",
    "messages": [
      {
        "role": "user",
        "content": "Erkläre den Unterschied zwischen Python und JavaScript."
      }
    ],
    "temperature": 0.5,
    "max_tokens": 200
  }'
EOF

print_info "\nResponse:"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "mistral-large",
    "messages": [
      {
        "role": "user",
        "content": "Erkläre den Unterschied zwischen Python und JavaScript."
      }
    ],
    "temperature": 0.5,
    "max_tokens": 200
  }' | jq '.'

###############################################################################
# Beispiel 10: Fehlerbehandlung - Ungültiges Modell
###############################################################################
print_header "Beispiel 10: Fehlerbehandlung - Ungültiges Modell"

print_info "Request (mit ungültigem Modell):"
cat << 'EOF'
curl -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "invalid-model-name",
    "messages": [
      {
        "role": "user",
        "content": "Test"
      }
    ]
  }'
EOF

print_info "\nResponse (Fehler erwartet):"
curl -s -X POST "$BASE_URL/chat/completions" \
  -H "Authorization: Bearer $API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "invalid-model-name",
    "messages": [
      {
        "role": "user",
        "content": "Test"
      }
    ]
  }' | jq '.'

print_header "Alle Beispiele abgeschlossen"
print_success "Beispiele erfolgreich ausgeführt"
print_info "Weitere Informationen finden Sie in der Dokumentation: QOLABA_ADAPTER_README.md"
