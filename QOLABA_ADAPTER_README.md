# Qolaba OpenCode Adapter

Ein Adapter, der die Qolaba REST API mit OpenAI-kompatiblen Tools wie OpenCode verbindet.

## Übersicht

Dieser Adapter ermöglicht es OpenCode.ai, mit der Qolaba-Plattform zu arbeiten, indem er ein OpenAI-kompatibles API-Interface bereitstellt. Alle verfügbaren LLMs von Qolaba können fehlerfrei angesprochen werden.

## Features

✅ **OpenAI-kompatibles API Interface**
- `/v1/chat/completions` Endpoint für Chat-Anfragen
- `/v1/models` Endpoint zum Auflisten verfügbarer Modelle
- Vollständig kompatibel mit OpenAI-Clients

✅ **Multi-LLM Unterstützung**
- OpenAI (GPT-4, GPT-4 Turbo, GPT-3.5)
- Claude (Opus, Sonnet, Haiku)
- Gemini (Pro, Pro Vision)
- Mistral (Large, Medium, Small)

✅ **Format-Übersetzung**
- Automatische Konvertierung von OpenAI zu Qolaba Format
- Bidirektionale Message-Format-Übersetzung
- System-Message Unterstützung
- Multi-Modal Support (Text + Bilder)

✅ **Enterprise-Ready**
- API-Key Authentifizierung
- Fehlerbehandlung und Logging
- Rate Limiting Support
- WordPress-Integration

## Architektur

Der Adapter besteht aus drei Hauptkomponenten:

```
┌─────────────────────────────────────────────────────────────┐
│                         OpenCode                            │
│                  (OpenAI-compatible Client)                 │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      │ OpenAI Format Request
                      │
┌─────────────────────▼───────────────────────────────────────┐
│            OpenCode_Qolaba_Rest_Api                        │
│            WordPress REST API Endpoints                     │
│            - /v1/chat/completions                          │
│            - /v1/models                                    │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      │
┌─────────────────────▼───────────────────────────────────────┐
│          OpenCode_Qolaba_Adapter                           │
│          - Format-Übersetzung                              │
│          - Model-Mapping                                   │
│          - Request/Response Transformation                 │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      │ Qolaba Format Request
                      │
┌─────────────────────▼───────────────────────────────────────┐
│             Qolaba_Api_Client                              │
│             HTTP Client für Qolaba API                     │
└─────────────────────┬───────────────────────────────────────┘
                      │
                      │
┌─────────────────────▼───────────────────────────────────────┐
│                     Qolaba API                             │
│                  api.qolaba.ai                             │
└─────────────────────────────────────────────────────────────┘
```

## Installation

### Als WordPress Plugin

1. Laden Sie das Plugin in Ihr WordPress-Plugin-Verzeichnis hoch
2. Aktivieren Sie das Plugin über das WordPress-Admin-Panel
3. Die REST API Endpoints sind automatisch verfügbar unter:
   - `https://ihre-domain.de/wp-json/opencode-qolaba/v1/`

### Standalone-Nutzung

Die Adapter-Klassen können auch außerhalb von WordPress verwendet werden:

```php
<?php
require_once 'includes/class-qolaba-api-client.php';
require_once 'includes/class-opencode-qolaba-adapter.php';

$api_key = 'ihr-qolaba-api-key';
$adapter = new OpenCode_Qolaba_Adapter($api_key);
```

## Verwendung

### Mit OpenCode

Konfigurieren Sie OpenCode, um den Adapter als OpenAI-API-Endpunkt zu verwenden:

**Endpunkt URL:**
```
https://ihre-wordpress-site.de/wp-json/opencode-qolaba/v1
```

**API Key:**
```
Ihr Qolaba API Key
```

**Header Format:**
```
Authorization: Bearer YOUR_QOLABA_API_KEY
```

### Direct API Usage

#### Chat Completion Request

```bash
curl -X POST \
  https://ihre-domain.de/wp-json/opencode-qolaba/v1/chat/completions \
  -H "Authorization: Bearer YOUR_QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-4",
    "messages": [
      {
        "role": "system",
        "content": "Du bist ein hilfreicher Assistent."
      },
      {
        "role": "user",
        "content": "Was ist die Hauptstadt von Deutschland?"
      }
    ],
    "temperature": 0.7,
    "max_tokens": 500
  }'
```

#### List Available Models

```bash
curl -X GET \
  https://ihre-domain.de/wp-json/opencode-qolaba/v1/models \
  -H "Authorization: Bearer YOUR_QOLABA_API_KEY"
```

#### Test Connection

```bash
curl -X GET \
  https://ihre-domain.de/wp-json/opencode-qolaba/v1/test \
  -H "Authorization: Bearer YOUR_QOLABA_API_KEY"
```

#### Health Check

```bash
curl -X GET \
  https://ihre-domain.de/wp-json/opencode-qolaba/v1/health
```

### PHP Usage

```php
<?php
// Initialisiere Adapter
$adapter = new OpenCode_Qolaba_Adapter('your-qolaba-api-key');

// Chat Completion Request
$response = $adapter->chat_completions([
    'model' => 'gpt-4',
    'messages' => [
        [
            'role' => 'system',
            'content' => 'Du bist ein hilfreicher Assistent.'
        ],
        [
            'role' => 'user',
            'content' => 'Erkläre Quantencomputing in einfachen Worten.'
        ]
    ],
    'temperature' => 0.7,
    'max_tokens' => 500
]);

// Prüfe auf Fehler
if (isset($response['error'])) {
    echo "Fehler: " . $response['error']['message'];
} else {
    echo $response['choices'][0]['message']['content'];
}

// Liste verfügbare Modelle
$models = $adapter->list_models();
foreach ($models['data'] as $model) {
    echo $model['id'] . "\n";
}

// Test Verbindung
$test = $adapter->test_connection();
if ($test['success']) {
    echo "Verbindung erfolgreich!";
} else {
    echo "Fehler: " . $test['message'];
}
```

## Unterstützte Modelle

### OpenAI Models
- `gpt-4o` - Neuestes GPT-4 Modell
- `gpt-4o-mini` - Kompaktes GPT-4 Modell
- `gpt-4-turbo` - Schnelles GPT-4
- `gpt-4` - Standard GPT-4
- `gpt-3.5-turbo` - Schnelles und günstiges Modell

### Claude Models
- `claude-3-opus` - Stärkstes Claude-Modell
- `claude-3-sonnet` - Ausgewogenes Modell
- `claude-3-haiku` - Schnellstes Modell

### Gemini Models
- `gemini-pro` - Googles leistungsstarkes LLM
- `gemini-pro-vision` - Mit Bildverarbeitung
- `gemini-1.5-pro` - Neueste Version

### Mistral Models
- `mistral-large` - Größtes Modell
- `mistral-medium` - Ausgewogen
- `mistral-small` - Kompakt und schnell
- `open-mistral-7b` - Open-Source Variante

## Format-Übersetzung

### OpenAI → Qolaba

**OpenAI Format:**
```json
{
  "model": "gpt-4",
  "messages": [
    {"role": "system", "content": "System prompt"},
    {"role": "user", "content": "User message"}
  ]
}
```

**Qolaba Format:**
```json
{
  "llm": "OpenAI",
  "llm_model": "gpt-4",
  "system_msg": "System prompt",
  "history": [
    {
      "role": "user",
      "content": {
        "text": "User message",
        "image_data": []
      }
    }
  ]
}
```

### Multi-Modal Support

**OpenAI Format (mit Bild):**
```json
{
  "model": "gpt-4-vision",
  "messages": [
    {
      "role": "user",
      "content": [
        {"type": "text", "text": "Was siehst du auf diesem Bild?"},
        {
          "type": "image_url",
          "image_url": {
            "url": "https://example.com/image.jpg",
            "detail": "high"
          }
        }
      ]
    }
  ]
}
```

**Qolaba Format:**
```json
{
  "history": [
    {
      "role": "user",
      "content": {
        "text": "Was siehst du auf diesem Bild?",
        "image_data": [
          {
            "url": "https://example.com/image.jpg",
            "details": "high"
          }
        ]
      }
    }
  ]
}
```

## API Endpoints

### POST /v1/chat/completions

Chat-Completion Anfrage im OpenAI-Format.

**Request Body:**
```typescript
{
  model: string;           // Modell-ID (z.B. "gpt-4")
  messages: Array<{        // Nachrichtenverlauf
    role: string;          // "system", "user", oder "assistant"
    content: string | Array; // Text oder multi-modal content
  }>;
  temperature?: number;    // 0.0 - 2.0 (optional)
  max_tokens?: number;     // Max. Ausgabe-Tokens (optional)
  stream?: boolean;        // Streaming (optional, default: false)
}
```

**Response:**
```typescript
{
  id: string;
  object: "chat.completion";
  created: number;
  model: string;
  choices: Array<{
    index: number;
    message: {
      role: "assistant";
      content: string;
    };
    finish_reason: string;
  }>;
  usage: {
    prompt_tokens: number;
    completion_tokens: number;
    total_tokens: number;
  };
}
```

### GET /v1/models

Liste aller verfügbaren Modelle.

**Response:**
```typescript
{
  object: "list";
  data: Array<{
    id: string;
    object: "model";
    created: number;
    owned_by: string;
  }>;
}
```

### GET /v1/test

Testet die Verbindung zur Qolaba API.

**Response:**
```typescript
{
  success: boolean;
  message: string;
}
```

### GET /v1/health

Health Check (keine Authentifizierung erforderlich).

**Response:**
```typescript
{
  status: "ok";
  version: string;
  adapter: "opencode-qolaba";
  endpoints: {
    chat_completions: string;
    models: string;
    test: string;
  };
}
```

## Konfiguration

### Custom Base URL

Falls Sie eine eigene Qolaba-API-Installation verwenden:

```php
// In wp-config.php oder Theme Functions
update_option('qolaba_api_base_url', 'https://ihre-qolaba-instance.com');
```

### Timeout Anpassung

```php
$client = new Qolaba_Api_Client(
    $api_key,
    $api_base_url,
    $timeout = 120  // Sekunden
);
```

### Custom Model Mapping

```php
$adapter = new OpenCode_Qolaba_Adapter($api_key);
$adapter->add_model_mapping(
    'custom-model-name',
    'OpenAI',
    'gpt-4-custom'
);
```

## Fehlerbehandlung

Der Adapter gibt Fehler im OpenAI-kompatiblen Format zurück:

```json
{
  "error": {
    "message": "Fehlertext",
    "type": "invalid_request_error",
    "code": 400
  }
}
```

### Häufige Fehler

| HTTP Code | Error Type | Beschreibung |
|-----------|------------|--------------|
| 401 | authentication_error | Ungültiger oder fehlender API Key |
| 400 | invalid_request_error | Fehlende oder ungültige Parameter |
| 404 | model_not_found | Angegebenes Modell nicht verfügbar |
| 429 | rate_limit_exceeded | Rate Limit überschritten |
| 500 | api_error | Interner Serverfehler |
| 503 | service_unavailable | Qolaba API nicht erreichbar |

## Logging

Aktivieren Sie WordPress-Debug-Logging:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Logs werden in `/wp-content/debug.log` geschrieben.

## Performance-Optimierung

### Caching

Implementieren Sie Request-Caching für wiederholte Anfragen:

```php
$cache_key = 'qolaba_response_' . md5(serialize($request));
$cached = get_transient($cache_key);

if ($cached !== false) {
    return $cached;
}

$response = $adapter->chat_completions($request);
set_transient($cache_key, $response, HOUR_IN_SECONDS);
```

### Connection Pooling

Der Adapter nutzt `wp_remote_request()`, das automatisch Connection Pooling unterstützt.

## Sicherheit

### API Key Schutz

- Speichern Sie API Keys niemals im Code
- Nutzen Sie Umgebungsvariablen oder WordPress-Optionen
- Verschlüsseln Sie Keys bei Bedarf:

```php
$encrypted_key = openssl_encrypt(
    $api_key,
    'AES-256-CBC',
    wp_salt('auth'),
    0,
    substr(wp_salt('secure_auth'), 0, 16)
);
```

### Rate Limiting

Implementieren Sie zusätzliches Rate Limiting auf WordPress-Ebene:

```php
function check_rate_limit($user_id) {
    $key = 'qolaba_requests_' . $user_id;
    $count = get_transient($key) ?: 0;

    if ($count >= 100) { // 100 requests per hour
        return false;
    }

    set_transient($key, $count + 1, HOUR_IN_SECONDS);
    return true;
}
```

## Troubleshooting

### Problem: "No authorization header provided"

**Lösung:** Stellen Sie sicher, dass der Authorization Header korrekt gesetzt ist:
```bash
-H "Authorization: Bearer YOUR_API_KEY"
```

### Problem: "Model not supported"

**Lösung:** Prüfen Sie die verfügbaren Modelle:
```bash
curl -X GET https://ihre-domain.de/wp-json/opencode-qolaba/v1/models \
  -H "Authorization: Bearer YOUR_API_KEY"
```

### Problem: Connection Timeout

**Lösung:** Erhöhen Sie das Timeout:
```php
$client = new Qolaba_Api_Client($api_key, $base_url, 120);
```

### Problem: SSL Certificate Error

**Lösung:** Aktualisieren Sie WordPress und PHP, oder deaktivieren Sie SSL-Verifizierung (nur für Tests!):
```php
add_filter('http_request_args', function($args) {
    $args['sslverify'] = false;
    return $args;
});
```

## Entwicklung

### Tests

```bash
# Unit Tests
phpunit tests/

# Integration Tests
phpunit tests/integration/
```

### Debugging

```php
// Aktiviere Verbose Logging
add_filter('qolaba_debug', '__return_true');

// Custom Error Handler
add_action('qolaba_api_error', function($error) {
    error_log('Qolaba Error: ' . print_r($error, true));
});
```

## Lizenz

GPL v2 or later

## Support

Bei Fragen oder Problemen:
- GitHub Issues: [Link zu Ihrem Repository]
- WordPress Forum: [Link]
- E-Mail: support@ihre-domain.de

## Changelog

### Version 1.0.0
- Initiales Release
- OpenAI-kompatibles API Interface
- Support für GPT, Claude, Gemini, Mistral
- Multi-Modal Support
- WordPress REST API Integration

## Autoren

- Entwickelt für die Integration von Qolaba mit OpenCode
- Basiert auf dem BlogTalk WordPress Plugin

## Danksagungen

- Qolaba.ai für die REST API
- OpenCode.ai für die OpenAI-kompatible Integration
- WordPress Community für REST API Framework
