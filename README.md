# Qolaba OpenCode Connector

Ein WordPress-Plugin, das die Integration zwischen OpenCode.ai und der Qolaba REST API ermöglicht.

## 🎯 Übersicht

Dieses Plugin bietet einen **OpenAI-kompatiblen Adapter**, der es OpenCode und anderen OpenAI-kompatiblen Tools ermöglicht, nahtlos mit der Qolaba-Plattform zu arbeiten. Alle verfügbaren LLMs von Qolaba können fehlerfrei angesprochen werden.

### Hauptfeatures

✅ **OpenAI-kompatibles API Interface**
- Vollständig kompatibel mit OpenCode und anderen OpenAI-Clients
- `/v1/chat/completions` und `/v1/models` Endpoints
- Bearer Token Authentifizierung

✅ **Multi-LLM Unterstützung**
- **OpenAI**: GPT-4, GPT-4 Turbo, GPT-3.5
- **Claude**: Opus, Sonnet, Haiku
- **Gemini**: Pro, Pro Vision
- **Mistral**: Large, Medium, Small

✅ **Automatische Format-Übersetzung**
- OpenAI ↔ Qolaba Format-Konvertierung
- System Message Support
- Multi-Modal Support (Text + Bilder)
- Conversation History Management

✅ **Enterprise-Ready**
- API-Key Authentifizierung
- Fehlerbehandlung und Logging
- WordPress REST API Integration
- Rate Limiting Support

## 📦 Installation

### Voraussetzungen

- WordPress 6.0 oder höher
- PHP 8.0 oder höher
- Ein Qolaba API Key ([erhalten Sie hier](https://www.qolaba.ai/))

### Schritt-für-Schritt Installation

1. **Plugin herunterladen und installieren**
   ```bash
   cd /pfad/zu/wordpress/wp-content/plugins/
   git clone [repository-url] qolaba-opencode-connector
   ```

2. **Plugin aktivieren**
   - Gehen Sie zu WordPress Admin → Plugins
   - Aktivieren Sie "BlogTalk / Qolaba OpenCode Connector"

3. **Verbindung testen**
   ```bash
   curl -X GET https://ihre-domain.de/wp-json/opencode-qolaba/v1/health
   ```

   Erwartete Antwort:
   ```json
   {
     "status": "ok",
     "version": "1.0.0",
     "adapter": "opencode-qolaba"
   }
   ```

## 🚀 Schnellstart

### Mit OpenCode verwenden

1. **Konfigurieren Sie OpenCode mit dem Adapter-Endpoint:**

   ```bash
   export OPENAI_API_KEY="IHR_QOLABA_API_KEY"
   export OPENAI_BASE_URL="https://ihre-wordpress-site.de/wp-json/opencode-qolaba/v1"
   ```

2. **OpenCode starten:**

   ```bash
   opencode --model gpt-4
   ```

3. **Oder verwenden Sie eine Config-Datei:**

   Siehe `examples/opencode-config-example.json` für ein vollständiges Beispiel.

### Mit cURL testen

```bash
# Chat Completion Request
curl -X POST https://ihre-domain.de/wp-json/opencode-qolaba/v1/chat/completions \
  -H "Authorization: Bearer IHR_QOLABA_API_KEY" \
  -H "Content-Type: application/json" \
  -d '{
    "model": "gpt-4",
    "messages": [
      {
        "role": "user",
        "content": "Was ist die Hauptstadt von Deutschland?"
      }
    ]
  }'
```

Weitere Beispiele finden Sie in `examples/curl-examples.sh`.

### Mit PHP verwenden

```php
<?php
require_once WP_PLUGIN_DIR . '/qolaba-opencode-connector/includes/class-opencode-qolaba-adapter.php';

$adapter = new OpenCode_Qolaba_Adapter('IHR_QOLABA_API_KEY');

$response = $adapter->chat_completions([
    'model' => 'gpt-4',
    'messages' => [
        ['role' => 'user', 'content' => 'Hallo, Welt!']
    ]
]);

echo $response['choices'][0]['message']['content'];
?>
```

## 📚 Dokumentation

### Verfügbare Endpoints

| Endpoint | Methode | Beschreibung | Auth |
|----------|---------|--------------|------|
| `/health` | GET | Health Check | Nein |
| `/test` | GET | Verbindungstest | Ja |
| `/models` | GET | Verfügbare Modelle | Ja |
| `/chat/completions` | POST | Chat Completion | Ja |

**Base URL:** `https://ihre-domain.de/wp-json/opencode-qolaba/v1`

### Authentifizierung

Alle geschützten Endpoints benötigen einen Authorization Header:

```bash
Authorization: Bearer IHR_QOLABA_API_KEY
```

### Unterstützte Modelle

#### OpenAI Models
- `gpt-4o` - Neuestes GPT-4 Modell
- `gpt-4o-mini` - Kompaktes GPT-4 Modell
- `gpt-4-turbo` - Schnelles GPT-4
- `gpt-4` - Standard GPT-4
- `gpt-3.5-turbo` - Schnell und günstig

#### Claude Models (Anthropic)
- `claude-3-opus` - Stärkstes Modell
- `claude-3-sonnet` - Ausgewogen
- `claude-3-haiku` - Schnellstes Modell

#### Gemini Models (Google)
- `gemini-pro` - Standard Modell
- `gemini-pro-vision` - Mit Bildverarbeitung

#### Mistral Models
- `mistral-large` - Größtes Modell
- `mistral-medium` - Ausgewogen
- `mistral-small` - Kompakt

### Beispiele

Alle Beispiele finden Sie im `examples/` Verzeichnis:

- **`test-adapter.php`** - PHP Test-Suite für den Adapter
- **`curl-examples.sh`** - Bash-Skript mit cURL-Beispielen
- **`opencode-config-example.json`** - OpenCode Konfigurationsbeispiel

#### Test-Suite ausführen

```bash
php examples/test-adapter.php IHR_QOLABA_API_KEY
```

#### cURL-Beispiele ausführen

```bash
export QOLABA_API_KEY="ihr-key"
export WORDPRESS_URL="https://ihre-domain.de"
bash examples/curl-examples.sh
```

## 🏗️ Architektur

```
┌─────────────────────────────────────────┐
│           OpenCode / Client             │
│      (OpenAI-compatible API)            │
└──────────────────┬──────────────────────┘
                   │
                   │ OpenAI Format
                   │
┌──────────────────▼──────────────────────┐
│    OpenCode_Qolaba_Rest_Api             │
│    WordPress REST API Endpoints         │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│    OpenCode_Qolaba_Adapter              │
│    - Format-Übersetzung                 │
│    - Model-Mapping                      │
└──────────────────┬──────────────────────┘
                   │
                   │ Qolaba Format
                   │
┌──────────────────▼──────────────────────┐
│       Qolaba_Api_Client                 │
│       HTTP Client                       │
└──────────────────┬──────────────────────┘
                   │
┌──────────────────▼──────────────────────┐
│          Qolaba REST API                │
│          api.qolaba.ai                  │
└─────────────────────────────────────────┘
```

### Komponenten

1. **Qolaba_Api_Client** (`includes/class-qolaba-api-client.php`)
   - Low-level HTTP Client für Qolaba API
   - Request/Response Handling
   - Fehlerbehandlung

2. **OpenCode_Qolaba_Adapter** (`includes/class-opencode-qolaba-adapter.php`)
   - Format-Übersetzung (OpenAI ↔ Qolaba)
   - Model-Mapping
   - Hauptgeschäftslogik

3. **OpenCode_Qolaba_Rest_Api** (`includes/class-opencode-qolaba-rest-api.php`)
   - WordPress REST API Endpoints
   - Authentifizierung
   - Request Routing

## 🔧 Konfiguration

### Custom Qolaba Base URL

Falls Sie eine eigene Qolaba-Installation verwenden:

```php
// In wp-config.php
update_option('qolaba_api_base_url', 'https://ihre-qolaba-instance.com');
```

### Timeout anpassen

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
    'custom-model-id',
    'OpenAI',
    'gpt-4-custom'
);
```

## 🛠️ Entwicklung

### Verzeichnisstruktur

```
qolaba-opencode-connector/
├── blogtalk.php                          # Haupt-Plugin-Datei
├── README.md                             # Diese Datei
├── QOLABA_ADAPTER_README.md             # Detaillierte Adapter-Dokumentation
├── includes/
│   ├── class-qolaba-api-client.php      # Qolaba API Client
│   ├── class-opencode-qolaba-adapter.php # OpenAI-Adapter
│   ├── class-opencode-qolaba-rest-api.php # REST API Handler
│   └── (andere Plugin-Dateien)
├── examples/
│   ├── test-adapter.php                  # PHP Test-Suite
│   ├── curl-examples.sh                  # Bash cURL Beispiele
│   └── opencode-config-example.json      # OpenCode Config
├── admin/
│   └── (Admin-Interface Dateien)
└── public/
    └── (Frontend Dateien)
```

### Debugging

Aktivieren Sie WordPress Debug-Logging:

```php
// In wp-config.php
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('WP_DEBUG_DISPLAY', false);
```

Logs erscheinen in `/wp-content/debug.log`.

### Tests ausführen

```bash
# PHP Test-Suite
php examples/test-adapter.php IHR_API_KEY

# cURL Tests
bash examples/curl-examples.sh

# WordPress PHPUnit Tests (falls vorhanden)
phpunit
```

## 🐛 Troubleshooting

### Problem: "No authorization header provided"

**Lösung:** Stellen Sie sicher, dass der Authorization Header korrekt gesetzt ist:
```bash
-H "Authorization: Bearer IHR_API_KEY"
```

### Problem: "Model not supported"

**Lösung:** Liste verfügbare Modelle:
```bash
curl https://ihre-domain.de/wp-json/opencode-qolaba/v1/models \
  -H "Authorization: Bearer IHR_API_KEY"
```

### Problem: Connection Timeout

**Lösung:** Erhöhen Sie das Timeout in der Client-Konfiguration.

### Problem: 403 Forbidden

**Lösung:**
- Prüfen Sie, ob das WordPress-Plugin aktiviert ist
- Prüfen Sie die Permalink-Einstellungen (Einstellungen → Permalinks → Speichern)
- Prüfen Sie .htaccess Berechtigungen

Weitere Lösungen finden Sie in `QOLABA_ADAPTER_README.md`.

## 📋 Anforderungen

- **WordPress**: 6.0+
- **PHP**: 8.0+
- **Qolaba API Key**: Erforderlich für alle API-Aufrufe

## 📄 Lizenz

GPL v2 or later

## 🤝 Support

- **Dokumentation**: Siehe `QOLABA_ADAPTER_README.md`
- **Beispiele**: Siehe `examples/` Verzeichnis
- **Issues**: [GitHub Issues]

## 🙏 Danksagungen

- **Qolaba.ai** - Für die REST API
- **OpenCode.ai** - Für die OpenAI-kompatible Integration
- **WordPress Community** - Für das REST API Framework

## 📝 Changelog

### Version 1.0.0 (2025-01-XX)

#### Neu
- ✅ Qolaba API Client Implementation
- ✅ OpenAI-kompatibler Adapter
- ✅ WordPress REST API Endpoints
- ✅ Multi-LLM Support (GPT, Claude, Gemini, Mistral)
- ✅ Format-Übersetzung (OpenAI ↔ Qolaba)
- ✅ System Message Support
- ✅ Multi-Modal Support (Text + Bilder)
- ✅ Authentifizierung mit Bearer Token
- ✅ Fehlerbehandlung und Logging
- ✅ Umfangreiche Dokumentation und Beispiele

## 🚀 Nächste Schritte

1. **Installation**: Folgen Sie der Installationsanleitung oben
2. **Konfiguration**: Richten Sie Ihren API Key ein
3. **Testen**: Führen Sie die Test-Suite aus
4. **Integration**: Konfigurieren Sie OpenCode
5. **Entwickeln**: Beginnen Sie mit der Nutzung!

## 📖 Weiterführende Dokumentation

Für detaillierte Informationen lesen Sie:
- **`QOLABA_ADAPTER_README.md`** - Vollständige Adapter-Dokumentation
- **`examples/`** - Code-Beispiele und Tests

---

**Entwickelt für die nahtlose Integration zwischen OpenCode.ai und Qolaba**
