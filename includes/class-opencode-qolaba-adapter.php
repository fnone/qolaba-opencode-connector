<?php
/**
 * OpenCode Qolaba Adapter
 *
 * Provides an OpenAI-compatible interface for the Qolaba API.
 * Translates between OpenAI's format and Qolaba's format.
 *
 * @package BlogTalk
 * @subpackage QolabaAdapter
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

require_once plugin_dir_path(__FILE__) . 'class-qolaba-api-client.php';

class OpenCode_Qolaba_Adapter {

    /**
     * Qolaba API client instance
     *
     * @var Qolaba_Api_Client
     */
    private $client;

    /**
     * Model mapping configuration
     *
     * @var array
     */
    private $model_map;

    /**
     * Constructor
     *
     * @param string $api_key Qolaba API key
     * @param string|null $api_base_url Optional custom API base URL
     */
    public function __construct(string $api_key, ?string $api_base_url = null) {
        $base_url = $api_base_url ?? 'https://api.qolaba.ai';
        $this->client = new Qolaba_Api_Client($api_key, $base_url);
        $this->model_map = $this->initialize_model_map();
    }

    /**
     * Initialize model mapping
     * Maps OpenAI-style model names to Qolaba provider and model names
     *
     * @return array Model mapping configuration
     */
    private function initialize_model_map(): array {
        return [
            // OpenAI Models
            'gpt-4o' => [
                'provider' => 'OpenAI',
                'model' => 'gpt-4o',
            ],
            'gpt-4o-mini' => [
                'provider' => 'OpenAI',
                'model' => 'gpt-4o-mini',
            ],
            'gpt-4-turbo' => [
                'provider' => 'OpenAI',
                'model' => 'gpt-4-turbo-preview',
            ],
            'gpt-4' => [
                'provider' => 'OpenAI',
                'model' => 'gpt-4',
            ],
            'gpt-3.5-turbo' => [
                'provider' => 'OpenAI',
                'model' => 'gpt-3.5-turbo',
            ],

            // Claude Models
            'claude-3-opus' => [
                'provider' => 'Claude',
                'model' => 'claude-3-opus-20240229',
            ],
            'claude-3-opus-20240229' => [
                'provider' => 'Claude',
                'model' => 'claude-3-opus-20240229',
            ],
            'claude-3-sonnet' => [
                'provider' => 'Claude',
                'model' => 'claude-3-sonnet-20240229',
            ],
            'claude-3-sonnet-20240229' => [
                'provider' => 'Claude',
                'model' => 'claude-3-sonnet-20240229',
            ],
            'claude-3-haiku' => [
                'provider' => 'Claude',
                'model' => 'claude-3-haiku-20240307',
            ],
            'claude-3-haiku-20240307' => [
                'provider' => 'Claude',
                'model' => 'claude-3-haiku-20240307',
            ],

            // Gemini Models
            'gemini-pro' => [
                'provider' => 'Gemini',
                'model' => 'gemini-pro',
            ],
            'gemini-pro-vision' => [
                'provider' => 'Gemini',
                'model' => 'gemini-pro-vision',
            ],
            'gemini-1.5-pro' => [
                'provider' => 'Gemini',
                'model' => 'gemini-1.5-pro',
            ],

            // Mistral Models
            'mistral-large' => [
                'provider' => 'Mistral',
                'model' => 'mistral-large-latest',
            ],
            'mistral-medium' => [
                'provider' => 'Mistral',
                'model' => 'mistral-medium-latest',
            ],
            'mistral-small' => [
                'provider' => 'Mistral',
                'model' => 'mistral-small-latest',
            ],
            'open-mistral-7b' => [
                'provider' => 'Mistral',
                'model' => 'open-mistral-7b',
            ],
        ];
    }

    /**
     * Chat completion endpoint (OpenAI-compatible)
     *
     * @param array $request OpenAI-format request
     * @return array OpenAI-format response
     */
    public function chat_completions(array $request): array {
        // Validate required fields
        if (!isset($request['model']) || !isset($request['messages'])) {
            return $this->error_response('Missing required fields: model and messages');
        }

        $model = $request['model'];
        $messages = $request['messages'];

        // Get model mapping
        $model_config = $this->get_model_config($model);
        if ($model_config === null) {
            return $this->error_response("Model not supported: {$model}");
        }

        // Translate OpenAI messages to Qolaba history format
        $translation = $this->translate_messages_to_history($messages);
        $history = $translation['history'];
        $system_msg = $translation['system_msg'];

        // Extract additional parameters
        $temperature = $request['temperature'] ?? null;
        $max_tokens = $request['max_tokens'] ?? null;
        $stream = $request['stream'] ?? false;

        // Build additional params for Qolaba
        $additional_params = [];
        if ($temperature !== null) {
            $additional_params['temperature'] = $temperature;
        }
        if ($max_tokens !== null) {
            $additional_params['max_tokens'] = $max_tokens;
        }

        // Make request to Qolaba
        $qolaba_response = $this->client->chat_completion(
            $history,
            $model_config['provider'],
            $model_config['model'],
            $system_msg,
            $additional_params
        );

        if ($qolaba_response === false) {
            return $this->error_response(
                $this->client->get_last_error() ?? 'Unknown error from Qolaba API'
            );
        }

        // Translate Qolaba response to OpenAI format
        return $this->translate_response_to_openai($qolaba_response, $model, $stream);
    }

    /**
     * List models endpoint (OpenAI-compatible)
     *
     * @return array OpenAI-format models list
     */
    public function list_models(): array {
        $models_response = $this->client->get_models();

        if ($models_response === false) {
            // Return available models from our mapping
            $models = [];
            foreach ($this->model_map as $model_id => $config) {
                $models[] = [
                    'id' => $model_id,
                    'object' => 'model',
                    'created' => time(),
                    'owned_by' => $this->get_owner_from_provider($config['provider']),
                ];
            }

            return [
                'object' => 'list',
                'data' => $models,
            ];
        }

        // Format response in OpenAI style
        return [
            'object' => 'list',
            'data' => $models_response['data'] ?? [],
        ];
    }

    /**
     * Get model configuration from model map
     *
     * @param string $model Model identifier
     * @return array|null Model configuration or null if not found
     */
    private function get_model_config(string $model): ?array {
        return $this->model_map[$model] ?? null;
    }

    /**
     * Translate OpenAI messages format to Qolaba history format
     *
     * @param array $messages OpenAI messages array
     * @return array Array with 'history' and 'system_msg'
     */
    private function translate_messages_to_history(array $messages): array {
        $history = [];
        $system_msg = null;

        foreach ($messages as $message) {
            $role = $message['role'];
            $content = $message['content'];

            // Handle system messages separately
            if ($role === 'system') {
                $system_msg = is_array($content) ? $content['text'] ?? '' : $content;
                continue;
            }

            // Translate role (OpenAI uses 'user' and 'assistant', Qolaba uses the same)
            $qolaba_role = $role;

            // Handle content format
            if (is_string($content)) {
                // Simple text content
                $qolaba_content = [
                    'text' => $content,
                    'image_data' => [],
                ];
            } elseif (is_array($content)) {
                // Multi-modal content (text and images)
                $text = '';
                $image_data = [];

                foreach ($content as $part) {
                    if (isset($part['type'])) {
                        if ($part['type'] === 'text') {
                            $text .= $part['text'] ?? '';
                        } elseif ($part['type'] === 'image_url') {
                            $image_url = $part['image_url']['url'] ?? '';
                            $detail = $part['image_url']['detail'] ?? 'auto';
                            if (!empty($image_url)) {
                                $image_data[] = [
                                    'url' => $image_url,
                                    'details' => $detail,
                                ];
                            }
                        }
                    }
                }

                $qolaba_content = [
                    'text' => $text,
                    'image_data' => $image_data,
                ];
            } else {
                // Fallback
                $qolaba_content = [
                    'text' => (string) $content,
                    'image_data' => [],
                ];
            }

            $history[] = [
                'content' => $qolaba_content,
                'role' => $qolaba_role,
            ];
        }

        return [
            'history' => $history,
            'system_msg' => $system_msg,
        ];
    }

    /**
     * Translate Qolaba response to OpenAI format
     *
     * @param array $qolaba_response Qolaba API response
     * @param string $model Model identifier
     * @param bool $stream Whether streaming was requested
     * @return array OpenAI-format response
     */
    private function translate_response_to_openai(array $qolaba_response, string $model, bool $stream = false): array {
        // Extract response text from Qolaba response
        // The exact structure depends on Qolaba's response format
        // Common patterns: response, content, text, message
        $response_text = $this->extract_response_text($qolaba_response);

        // Generate unique IDs
        $id = 'chatcmpl-' . $this->generate_id();
        $created = time();

        // Build OpenAI-style response
        return [
            'id' => $id,
            'object' => 'chat.completion',
            'created' => $created,
            'model' => $model,
            'choices' => [
                [
                    'index' => 0,
                    'message' => [
                        'role' => 'assistant',
                        'content' => $response_text,
                    ],
                    'finish_reason' => 'stop',
                ],
            ],
            'usage' => [
                'prompt_tokens' => $qolaba_response['usage']['prompt_tokens'] ?? 0,
                'completion_tokens' => $qolaba_response['usage']['completion_tokens'] ?? 0,
                'total_tokens' => $qolaba_response['usage']['total_tokens'] ?? 0,
            ],
        ];
    }

    /**
     * Extract response text from Qolaba response
     * Handles various possible response structures
     *
     * @param array $response Qolaba response
     * @return string Extracted response text
     */
    private function extract_response_text(array $response): string {
        // Try different possible keys
        $possible_keys = [
            'response',
            'content',
            'text',
            'message',
            'output',
            'result',
        ];

        foreach ($possible_keys as $key) {
            if (isset($response[$key])) {
                if (is_string($response[$key])) {
                    return $response[$key];
                } elseif (is_array($response[$key])) {
                    // If it's an array, try to extract text from it
                    if (isset($response[$key]['text'])) {
                        return $response[$key]['text'];
                    }
                    if (isset($response[$key]['content'])) {
                        return $response[$key]['content'];
                    }
                }
            }
        }

        // If we can't find the response, check if there's a choices array (OpenAI-like format)
        if (isset($response['choices'][0]['message']['content'])) {
            return $response['choices'][0]['message']['content'];
        }

        // Last resort: JSON encode the entire response
        return wp_json_encode($response);
    }

    /**
     * Get owner name from provider
     *
     * @param string $provider Provider name
     * @return string Owner name
     */
    private function get_owner_from_provider(string $provider): string {
        $owner_map = [
            'OpenAI' => 'openai',
            'Claude' => 'anthropic',
            'Gemini' => 'google',
            'Mistral' => 'mistralai',
        ];

        return $owner_map[$provider] ?? strtolower($provider);
    }

    /**
     * Generate a unique ID
     *
     * @return string Unique identifier
     */
    private function generate_id(): string {
        return substr(md5(uniqid((string) mt_rand(), true)), 0, 24);
    }

    /**
     * Create an error response in OpenAI format
     *
     * @param string $message Error message
     * @param string $type Error type
     * @param int $code Error code
     * @return array OpenAI-format error response
     */
    private function error_response(string $message, string $type = 'invalid_request_error', int $code = 400): array {
        return [
            'error' => [
                'message' => $message,
                'type' => $type,
                'code' => $code,
            ],
        ];
    }

    /**
     * Test the adapter connection
     *
     * @return array Test result with status and message
     */
    public function test_connection(): array {
        $is_connected = $this->client->test_connection();

        return [
            'success' => $is_connected,
            'message' => $is_connected
                ? 'Successfully connected to Qolaba API'
                : 'Failed to connect: ' . ($this->client->get_last_error() ?? 'Unknown error'),
        ];
    }

    /**
     * Get the underlying Qolaba client
     *
     * @return Qolaba_Api_Client
     */
    public function get_client(): Qolaba_Api_Client {
        return $this->client;
    }

    /**
     * Get available models
     *
     * @return array List of available model identifiers
     */
    public function get_available_models(): array {
        return array_keys($this->model_map);
    }

    /**
     * Add custom model mapping
     *
     * @param string $model_id Model identifier
     * @param string $provider Qolaba provider name
     * @param string $model_name Qolaba model name
     * @return void
     */
    public function add_model_mapping(string $model_id, string $provider, string $model_name): void {
        $this->model_map[$model_id] = [
            'provider' => $provider,
            'model' => $model_name,
        ];
    }
}
