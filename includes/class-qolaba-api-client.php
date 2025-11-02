<?php
/**
 * Qolaba API Client
 *
 * Low-level client for communicating with the Qolaba REST API.
 * Handles authentication, HTTP requests, and response parsing.
 *
 * @package BlogTalk
 * @subpackage QolabaAdapter
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

class Qolaba_Api_Client {

    /**
     * Qolaba API base URL
     *
     * @var string
     */
    private $api_base_url;

    /**
     * API key for authentication
     *
     * @var string
     */
    private $api_key;

    /**
     * Request timeout in seconds
     *
     * @var int
     */
    private $timeout;

    /**
     * Last error message
     *
     * @var string|null
     */
    private $last_error;

    /**
     * Constructor
     *
     * @param string $api_key Qolaba API key
     * @param string $api_base_url Optional custom API base URL
     * @param int $timeout Request timeout in seconds
     */
    public function __construct(string $api_key, string $api_base_url = 'https://api.qolaba.ai', int $timeout = 60) {
        $this->api_key = $api_key;
        $this->api_base_url = rtrim($api_base_url, '/');
        $this->timeout = $timeout;
        $this->last_error = null;
    }

    /**
     * Send a chat completion request to Qolaba
     *
     * @param array $history Array of message history
     * @param string $llm LLM provider (e.g., 'OpenAI', 'Claude', 'Mistral')
     * @param string $llm_model Model name (e.g., 'gpt-4o-mini', 'claude-3-sonnet')
     * @param string|null $system_msg Optional system message
     * @param array $additional_params Additional parameters (temperature, max_tokens, etc.)
     * @return array|false Response array on success, false on failure
     */
    public function chat_completion(
        array $history,
        string $llm,
        string $llm_model,
        ?string $system_msg = null,
        array $additional_params = []
    ) {
        $endpoint = $this->api_base_url . '/v1/chatbot';

        // Build request body
        $body = [
            'history' => $history,
            'llm' => $llm,
            'llm_model' => $llm_model,
        ];

        // Add system message if provided
        if (!empty($system_msg)) {
            $body['system_msg'] = $system_msg;
        }

        // Merge additional parameters
        $body = array_merge($body, $additional_params);

        // Make the request
        return $this->make_request('POST', $endpoint, $body);
    }

    /**
     * Get list of available models
     *
     * @return array|false Array of available models on success, false on failure
     */
    public function get_models() {
        $endpoint = $this->api_base_url . '/v1/models';

        $response = $this->make_request('GET', $endpoint);

        if ($response === false) {
            // If the endpoint doesn't exist, return a default list
            // This will be populated with known models from configuration
            return $this->get_default_models();
        }

        return $response;
    }

    /**
     * Make an HTTP request to the Qolaba API
     *
     * @param string $method HTTP method (GET, POST, etc.)
     * @param string $endpoint Full endpoint URL
     * @param array|null $body Optional request body
     * @return array|false Response array on success, false on failure
     */
    private function make_request(string $method, string $endpoint, ?array $body = null) {
        $args = [
            'method' => $method,
            'timeout' => $this->timeout,
            'headers' => [
                'Content-Type' => 'application/json',
                'x-api-key' => $this->api_key,
            ],
        ];

        // Add body if provided
        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        // Make the request
        $response = wp_remote_request($endpoint, $args);

        // Check for errors
        if (is_wp_error($response)) {
            $this->last_error = $response->get_error_message();
            error_log('Qolaba API Error: ' . $this->last_error);
            return false;
        }

        // Get response code
        $response_code = wp_remote_retrieve_response_code($response);
        $response_body = wp_remote_retrieve_body($response);

        // Check for HTTP errors
        if ($response_code < 200 || $response_code >= 300) {
            $this->last_error = sprintf(
                'HTTP Error %d: %s',
                $response_code,
                $response_body ?: 'Unknown error'
            );
            error_log('Qolaba API Error: ' . $this->last_error);
            return false;
        }

        // Parse JSON response
        $data = json_decode($response_body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->last_error = 'Invalid JSON response: ' . json_last_error_msg();
            error_log('Qolaba API Error: ' . $this->last_error);
            return false;
        }

        return $data;
    }

    /**
     * Get the last error message
     *
     * @return string|null Last error message or null if no error
     */
    public function get_last_error(): ?string {
        return $this->last_error;
    }

    /**
     * Get default models list when API endpoint is not available
     *
     * @return array Default models configuration
     */
    private function get_default_models(): array {
        return [
            'data' => [
                // OpenAI Models
                [
                    'id' => 'gpt-4o',
                    'object' => 'model',
                    'provider' => 'OpenAI',
                    'owned_by' => 'openai',
                ],
                [
                    'id' => 'gpt-4o-mini',
                    'object' => 'model',
                    'provider' => 'OpenAI',
                    'owned_by' => 'openai',
                ],
                [
                    'id' => 'gpt-4-turbo',
                    'object' => 'model',
                    'provider' => 'OpenAI',
                    'owned_by' => 'openai',
                ],
                [
                    'id' => 'gpt-4',
                    'object' => 'model',
                    'provider' => 'OpenAI',
                    'owned_by' => 'openai',
                ],
                [
                    'id' => 'gpt-3.5-turbo',
                    'object' => 'model',
                    'provider' => 'OpenAI',
                    'owned_by' => 'openai',
                ],
                // Claude Models
                [
                    'id' => 'claude-3-opus',
                    'object' => 'model',
                    'provider' => 'Claude',
                    'owned_by' => 'anthropic',
                ],
                [
                    'id' => 'claude-3-sonnet',
                    'object' => 'model',
                    'provider' => 'Claude',
                    'owned_by' => 'anthropic',
                ],
                [
                    'id' => 'claude-3-haiku',
                    'object' => 'model',
                    'provider' => 'Claude',
                    'owned_by' => 'anthropic',
                ],
                // Gemini Models
                [
                    'id' => 'gemini-pro',
                    'object' => 'model',
                    'provider' => 'Gemini',
                    'owned_by' => 'google',
                ],
                [
                    'id' => 'gemini-pro-vision',
                    'object' => 'model',
                    'provider' => 'Gemini',
                    'owned_by' => 'google',
                ],
                // Mistral Models
                [
                    'id' => 'mistral-large',
                    'object' => 'model',
                    'provider' => 'Mistral',
                    'owned_by' => 'mistralai',
                ],
                [
                    'id' => 'mistral-medium',
                    'object' => 'model',
                    'provider' => 'Mistral',
                    'owned_by' => 'mistralai',
                ],
                [
                    'id' => 'mistral-small',
                    'object' => 'model',
                    'provider' => 'Mistral',
                    'owned_by' => 'mistralai',
                ],
            ],
            'object' => 'list',
        ];
    }

    /**
     * Test the API connection
     *
     * @return bool True if connection is successful, false otherwise
     */
    public function test_connection(): bool {
        // Simple test with a minimal request
        $test_history = [
            [
                'content' => [
                    'text' => 'test',
                    'image_data' => [],
                ],
                'role' => 'user',
            ],
        ];

        $response = $this->chat_completion(
            $test_history,
            'OpenAI',
            'gpt-3.5-turbo'
        );

        return $response !== false;
    }
}
