<?php
/**
 * OpenCode Qolaba REST API Handler
 *
 * Provides WordPress REST API endpoints that are compatible with OpenAI's API format.
 * This allows OpenCode to interact with Qolaba as if it were using the OpenAI API.
 *
 * @package BlogTalk
 * @subpackage QolabaAdapter
 * @since 1.0.0
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

require_once plugin_dir_path(__FILE__) . 'class-opencode-qolaba-adapter.php';

class OpenCode_Qolaba_Rest_Api {

    /**
     * REST API namespace
     *
     * @var string
     */
    private $namespace = 'opencode-qolaba/v1';

    /**
     * Adapter instance
     *
     * @var OpenCode_Qolaba_Adapter|null
     */
    private $adapter;

    /**
     * Constructor
     */
    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }

    /**
     * Register REST API routes
     *
     * @return void
     */
    public function register_routes(): void {
        // Chat completions endpoint - OpenAI compatible
        register_rest_route($this->namespace, '/chat/completions', [
            'methods' => 'POST',
            'callback' => [$this, 'handle_chat_completions'],
            'permission_callback' => [$this, 'check_api_key_permission'],
            'args' => [
                'model' => [
                    'required' => true,
                    'type' => 'string',
                    'description' => 'ID of the model to use',
                ],
                'messages' => [
                    'required' => true,
                    'type' => 'array',
                    'description' => 'Array of messages',
                ],
                'temperature' => [
                    'required' => false,
                    'type' => 'number',
                    'description' => 'Sampling temperature',
                ],
                'max_tokens' => [
                    'required' => false,
                    'type' => 'integer',
                    'description' => 'Maximum tokens to generate',
                ],
                'stream' => [
                    'required' => false,
                    'type' => 'boolean',
                    'description' => 'Whether to stream the response',
                ],
            ],
        ]);

        // List models endpoint - OpenAI compatible
        register_rest_route($this->namespace, '/models', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_list_models'],
            'permission_callback' => [$this, 'check_api_key_permission'],
        ]);

        // Test connection endpoint
        register_rest_route($this->namespace, '/test', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_test_connection'],
            'permission_callback' => [$this, 'check_api_key_permission'],
        ]);

        // Health check endpoint (no authentication required)
        register_rest_route($this->namespace, '/health', [
            'methods' => 'GET',
            'callback' => [$this, 'handle_health_check'],
            'permission_callback' => '__return_true',
        ]);
    }

    /**
     * Check API key permission
     * Validates the Bearer token or API key from the Authorization header
     *
     * @param WP_REST_Request $request Request object
     * @return bool|WP_Error True if authorized, WP_Error otherwise
     */
    public function check_api_key_permission(WP_REST_Request $request) {
        // Get authorization header
        $auth_header = $request->get_header('authorization');

        if (empty($auth_header)) {
            return new WP_Error(
                'no_auth',
                'No authorization header provided',
                ['status' => 401]
            );
        }

        // Extract API key from header
        // Supports both "Bearer TOKEN" and "API-Key TOKEN" formats
        $api_key = null;
        if (preg_match('/^Bearer\s+(.+)$/i', $auth_header, $matches)) {
            $api_key = $matches[1];
        } elseif (preg_match('/^API-Key\s+(.+)$/i', $auth_header, $matches)) {
            $api_key = $matches[1];
        } else {
            // Try using the header value directly
            $api_key = $auth_header;
        }

        if (empty($api_key)) {
            return new WP_Error(
                'invalid_auth',
                'Invalid authorization header format',
                ['status' => 401]
            );
        }

        // Store the API key in the request for later use
        $request->set_param('_qolaba_api_key', $api_key);

        return true;
    }

    /**
     * Get or create adapter instance with the API key from the request
     *
     * @param WP_REST_Request $request Request object
     * @return OpenCode_Qolaba_Adapter
     */
    private function get_adapter(WP_REST_Request $request): OpenCode_Qolaba_Adapter {
        $api_key = $request->get_param('_qolaba_api_key');

        // Get custom base URL from settings if configured
        $api_base_url = get_option('qolaba_api_base_url', null);

        return new OpenCode_Qolaba_Adapter($api_key, $api_base_url);
    }

    /**
     * Handle chat completions request
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function handle_chat_completions(WP_REST_Request $request): WP_REST_Response {
        $adapter = $this->get_adapter($request);

        // Get request parameters
        $params = [
            'model' => $request->get_param('model'),
            'messages' => $request->get_param('messages'),
            'temperature' => $request->get_param('temperature'),
            'max_tokens' => $request->get_param('max_tokens'),
            'stream' => $request->get_param('stream'),
        ];

        // Remove null values
        $params = array_filter($params, function ($value) {
            return $value !== null;
        });

        // Make request through adapter
        $response = $adapter->chat_completions($params);

        // Check for errors
        if (isset($response['error'])) {
            $error_code = $response['error']['code'] ?? 500;
            return new WP_REST_Response($response, $error_code);
        }

        return new WP_REST_Response($response, 200);
    }

    /**
     * Handle list models request
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function handle_list_models(WP_REST_Request $request): WP_REST_Response {
        $adapter = $this->get_adapter($request);
        $models = $adapter->list_models();

        return new WP_REST_Response($models, 200);
    }

    /**
     * Handle test connection request
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function handle_test_connection(WP_REST_Request $request): WP_REST_Response {
        $adapter = $this->get_adapter($request);
        $result = $adapter->test_connection();

        $status_code = $result['success'] ? 200 : 503;
        return new WP_REST_Response($result, $status_code);
    }

    /**
     * Handle health check request
     *
     * @param WP_REST_Request $request Request object
     * @return WP_REST_Response Response object
     */
    public function handle_health_check(WP_REST_Request $request): WP_REST_Response {
        return new WP_REST_Response([
            'status' => 'ok',
            'version' => '1.0.0',
            'adapter' => 'opencode-qolaba',
            'endpoints' => [
                'chat_completions' => rest_url($this->namespace . '/chat/completions'),
                'models' => rest_url($this->namespace . '/models'),
                'test' => rest_url($this->namespace . '/test'),
            ],
        ], 200);
    }

    /**
     * Get the REST API namespace
     *
     * @return string
     */
    public function get_namespace(): string {
        return $this->namespace;
    }

    /**
     * Get the full base URL for the API
     *
     * @return string
     */
    public function get_base_url(): string {
        return rest_url($this->namespace);
    }
}

// Initialize the REST API
function opencode_qolaba_rest_api_init() {
    return new OpenCode_Qolaba_Rest_Api();
}

add_action('init', 'opencode_qolaba_rest_api_init');
