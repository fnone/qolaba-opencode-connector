<?php
/**
 * Test Script für Qolaba OpenCode Adapter
 *
 * Dieses Skript testet die grundlegende Funktionalität des Adapters.
 * Es kann sowohl innerhalb als auch außerhalb von WordPress verwendet werden.
 *
 * Usage:
 *   php test-adapter.php YOUR_QOLABA_API_KEY
 *
 * @package BlogTalk
 * @subpackage Examples
 */

// Überprüfe ob API Key übergeben wurde
if (php_sapi_name() === 'cli') {
    if ($argc < 2) {
        echo "Usage: php test-adapter.php YOUR_QOLABA_API_KEY\n";
        exit(1);
    }
    $api_key = $argv[1];
} else {
    // Wenn im WordPress-Kontext, hole API Key aus Umgebungsvariable oder Konstante
    $api_key = getenv('QOLABA_API_KEY') ?: (defined('QOLABA_API_KEY') ? QOLABA_API_KEY : null);

    if (!$api_key) {
        die("Bitte setzen Sie QOLABA_API_KEY als Umgebungsvariable oder Konstante.\n");
    }
}

// Lade die Adapter-Klassen
$plugin_dir = dirname(__DIR__);
require_once $plugin_dir . '/includes/class-qolaba-api-client.php';
require_once $plugin_dir . '/includes/class-opencode-qolaba-adapter.php';

// Farben für Console-Output
function colored_output($text, $color = 'green') {
    $colors = [
        'green' => "\033[32m",
        'red' => "\033[31m",
        'yellow' => "\033[33m",
        'blue' => "\033[34m",
        'reset' => "\033[0m",
    ];

    if (php_sapi_name() === 'cli') {
        return $colors[$color] . $text . $colors['reset'];
    }
    return $text;
}

function print_header($text) {
    echo "\n" . str_repeat('=', 60) . "\n";
    echo colored_output($text, 'blue') . "\n";
    echo str_repeat('=', 60) . "\n";
}

function print_success($text) {
    echo colored_output("✓ " . $text, 'green') . "\n";
}

function print_error($text) {
    echo colored_output("✗ " . $text, 'red') . "\n";
}

function print_info($text) {
    echo colored_output("ℹ " . $text, 'yellow') . "\n";
}

// Haupttest-Funktion
function run_tests($api_key) {
    print_header("Qolaba OpenCode Adapter Test Suite");

    // Test 1: Adapter-Initialisierung
    print_header("Test 1: Adapter-Initialisierung");
    try {
        $adapter = new OpenCode_Qolaba_Adapter($api_key);
        print_success("Adapter erfolgreich initialisiert");
    } catch (Exception $e) {
        print_error("Adapter-Initialisierung fehlgeschlagen: " . $e->getMessage());
        return false;
    }

    // Test 2: Verbindungstest
    print_header("Test 2: Verbindungstest");
    $test_result = $adapter->test_connection();
    if ($test_result['success']) {
        print_success("Verbindung zur Qolaba API erfolgreich");
        print_info("Message: " . $test_result['message']);
    } else {
        print_error("Verbindungstest fehlgeschlagen: " . $test_result['message']);
        print_info("Hinweis: Bitte überprüfen Sie Ihren API Key");
        return false;
    }

    // Test 3: Modelle auflisten
    print_header("Test 3: Verfügbare Modelle auflisten");
    try {
        $models = $adapter->list_models();
        if (isset($models['data']) && count($models['data']) > 0) {
            print_success("Modelle erfolgreich abgerufen: " . count($models['data']) . " Modelle verfügbar");
            print_info("\nVerfügbare Modelle:");
            foreach ($models['data'] as $model) {
                $provider = isset($model['provider']) ? " (" . $model['provider'] . ")" : "";
                echo "  - " . $model['id'] . $provider . "\n";
            }
        } else {
            print_error("Keine Modelle verfügbar");
        }
    } catch (Exception $e) {
        print_error("Fehler beim Abrufen der Modelle: " . $e->getMessage());
    }

    // Test 4: Einfache Chat-Completion (GPT-3.5)
    print_header("Test 4: Einfache Chat-Completion (GPT-3.5)");
    try {
        $request = [
            'model' => 'gpt-3.5-turbo',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => 'Sage einfach "Test erfolgreich" und nichts anderes.'
                ]
            ],
            'max_tokens' => 50
        ];

        print_info("Sende Anfrage...");
        $response = $adapter->chat_completions($request);

        if (isset($response['error'])) {
            print_error("Chat-Completion fehlgeschlagen: " . $response['error']['message']);
        } else {
            print_success("Chat-Completion erfolgreich");
            print_info("Modell: " . $response['model']);
            print_info("Antwort: " . $response['choices'][0]['message']['content']);
            if (isset($response['usage'])) {
                print_info("Token-Verbrauch: " . $response['usage']['total_tokens'] . " Tokens");
            }
        }
    } catch (Exception $e) {
        print_error("Chat-Completion fehlgeschlagen: " . $e->getMessage());
    }

    // Test 5: Chat mit System Message
    print_header("Test 5: Chat mit System Message");
    try {
        $request = [
            'model' => 'gpt-4',
            'messages' => [
                [
                    'role' => 'system',
                    'content' => 'Du bist ein Mathematik-Experte. Antworte präzise und kurz.'
                ],
                [
                    'role' => 'user',
                    'content' => 'Was ist 15 * 23?'
                ]
            ],
            'temperature' => 0.3,
            'max_tokens' => 50
        ];

        print_info("Sende Anfrage mit System Message...");
        $response = $adapter->chat_completions($request);

        if (isset($response['error'])) {
            print_error("Chat fehlgeschlagen: " . $response['error']['message']);
        } else {
            print_success("Chat mit System Message erfolgreich");
            print_info("Antwort: " . $response['choices'][0]['message']['content']);
        }
    } catch (Exception $e) {
        print_error("Chat fehlgeschlagen: " . $e->getMessage());
    }

    // Test 6: Multi-Turn Conversation
    print_header("Test 6: Multi-Turn Conversation");
    try {
        $request = [
            'model' => 'claude-3-haiku',
            'messages' => [
                [
                    'role' => 'user',
                    'content' => 'Mein Name ist Alice.'
                ],
                [
                    'role' => 'assistant',
                    'content' => 'Hallo Alice! Schön dich kennenzulernen.'
                ],
                [
                    'role' => 'user',
                    'content' => 'Wie war nochmal mein Name?'
                ]
            ],
            'max_tokens' => 100
        ];

        print_info("Teste Konversations-Kontext...");
        $response = $adapter->chat_completions($request);

        if (isset($response['error'])) {
            print_error("Multi-Turn Conversation fehlgeschlagen: " . $response['error']['message']);
        } else {
            print_success("Multi-Turn Conversation erfolgreich");
            print_info("Antwort: " . $response['choices'][0]['message']['content']);
        }
    } catch (Exception $e) {
        print_error("Multi-Turn Conversation fehlgeschlagen: " . $e->getMessage());
    }

    // Test 7: Test verschiedener Provider
    print_header("Test 7: Verschiedene LLM Provider testen");
    $test_models = [
        'gpt-3.5-turbo' => 'OpenAI',
        'claude-3-haiku' => 'Claude',
        'gemini-pro' => 'Gemini',
        'mistral-small' => 'Mistral'
    ];

    foreach ($test_models as $model => $provider) {
        print_info("\nTeste $provider ($model)...");

        try {
            $request = [
                'model' => $model,
                'messages' => [
                    [
                        'role' => 'user',
                        'content' => 'Antworte mit genau einem Wort: Hallo'
                    ]
                ],
                'max_tokens' => 10
            ];

            $response = $adapter->chat_completions($request);

            if (isset($response['error'])) {
                print_error("$provider: " . $response['error']['message']);
            } else {
                print_success("$provider funktioniert");
            }
        } catch (Exception $e) {
            print_error("$provider: " . $e->getMessage());
        }
    }

    print_header("Test-Suite abgeschlossen");
    print_success("Alle Tests durchgeführt");

    return true;
}

// Tests ausführen
run_tests($api_key);
