<?php

namespace CF7PA_Pay_Addons\API;

if (! defined('ABSPATH')) {
	exit();
}

// Exit if accessed directly

use CF7PA_Pay_Addons\Shared\Security_Utils;
use CF7PA_Pay_Addons\Shared\Logger;

class Rest_API_Settings_Controller extends \WP_REST_Controller
{

	public function __construct()
	{
		$this->namespace = CF7PA_ADDONS_REST_API . 'admin';
		$this->rest_base = 'settings';
	}

	public function register_routes()
	{
		register_rest_route(
			$this->namespace,
			$this->rest_base,
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array($this, 'get_settings'),
					'permission_callback' => array($this, 'verify_admin'),
				),
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array($this, 'update_settings'),
					'permission_callback' => array($this, 'verify_admin'),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			$this->rest_base . '/import-test',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array($this, 'import_test_settings'),
					'permission_callback' => array($this, 'verify_admin'),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			$this->rest_base . '/test-webhook-connection',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array($this, 'test_webhook_connection'),
					'permission_callback' => array($this, 'verify_admin'),
				),
			)
		);

		register_rest_route(
			$this->namespace,
			$this->rest_base . '/create-webhook-endpoint',
			array(
				array(
					'methods'             => \WP_REST_Server::EDITABLE,
					'callback'            => array($this, 'create_webhook_endpoint'),
					'permission_callback' => array($this, 'verify_admin'),
				),
			)
		);
	}

	function verify_admin(\WP_REST_Request $request)
	{
		return Security_Utils::admin_check($request);
	}

	/**
	 * import test setting.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 */
	public function import_test_settings(\WP_REST_Request $request)
	{
		$configs = self::load_config();
		$config = $configs['setting'];

		$stripe_settings = get_option('cf7pa_stripe_settings', []);
		$stripe_settings['test_publishable_key'] = $config['test_key'];
		$stripe_settings['test_secret_key'] = $config['test_secret'];
		$stripe_settings['default_currency'] = $config['currency'];
		$stripe_settings['test_mode'] = true;
		update_option('cf7pa_stripe_settings', $stripe_settings);


		return new \WP_REST_Response($config, 200);
	}

	static function load_config()
	{
		$configs = get_transient('cf7pa_stripe_configs');
		if (false === $configs || empty($configs)) {
			try {
				$response = wp_remote_get(CF7PA_PLUGIN_TEMPLATE_URL);
				$configs = json_decode(wp_remote_retrieve_body($response), true);
				set_transient('cf7pa_stripe_configs', $configs, 60 * MINUTE_IN_SECONDS);
			} catch (\Exception $ex) {
				// try again
				$response = wp_remote_get(CF7PA_PLUGIN_TEMPLATE_URL);
				$configs = json_decode(wp_remote_retrieve_body($response), true);
				Logger::error('fetch configs error ' . $ex->getMessage());
			}
		}
		return $configs;
	}

	/**
	 * Retrieve settings.
	 *
	 * @return WP_REST_Response
	 */
	public function get_settings()
	{
		$stripe_settings = get_option('cf7pa_stripe_settings', array());
		$sys_settings    = get_option('cf7pa_sys_settings', array());
		return new \WP_REST_Response(
			array(
				'test_mode' => $stripe_settings['test_mode'] ?? true,
				'test_publishable_key' => $stripe_settings['test_publishable_key'],
				'live_publishable_key' => $stripe_settings['live_publishable_key'],
				'test_secret_key' => $stripe_settings['test_secret_key'],
				'live_secret_key' => $stripe_settings['live_secret_key'],
				'webhook_secret' => $stripe_settings['webhook_secret'],
				'test_webhook_secret' => $stripe_settings['test_webhook_secret'],
				'default_currency' => $stripe_settings['default_currency'] ?? 'USD',
				'enable_logging' => $sys_settings['enable_logging'],
				'enable_keep_data' => $sys_settings['enable_keep_data'],
			)
		);
	}

	/**
	 * Update settings.
	 *
	 * @param WP_REST_Request $request Full data about the request.
	 */
	public function update_settings(\WP_REST_Request $request)
    {
        $params = sanitize_post($request->get_params());
        
        $stripe_settings = get_option('cf7pa_stripe_settings', []);
        $stripe_settings['test_mode'] = $params['test_mode'];
        $stripe_settings['default_currency'] = $params['default_currency'];
        if ($params['test_publishable_key'] !== null) {
            $stripe_settings['test_publishable_key'] = $params['test_publishable_key'];
        }
        if ($params['live_publishable_key'] !== null) {
            $stripe_settings['live_publishable_key'] = $params['live_publishable_key'];
        }
        if ($params['test_secret_key'] !== null) {
            $stripe_settings['test_secret_key'] = $params['test_secret_key'];
        }
        if ($params['live_secret_key'] !== null) {
            $stripe_settings['live_secret_key'] = $params['live_secret_key'];
        }
        if ($params['webhook_secret'] !== null) {
            $stripe_settings['webhook_secret'] = $params['webhook_secret'];
        }
        if ($params['test_webhook_secret'] !== null) {
            $stripe_settings['test_webhook_secret'] = $params['test_webhook_secret'];
        }
        update_option('cf7pa_stripe_settings', $stripe_settings);

        $sys_settings = get_option('cf7pa_sys_settings', []);
        $sys_settings['enable_logging'] = $params['enable_logging'];
        $sys_settings['enable_keep_data'] = $params['enable_keep_data'];
        update_option('cf7pa_sys_settings', $sys_settings);

        return new \WP_REST_Response($params, 200);
    }

	public function test_webhook_connection(\WP_REST_Request $request)
	{
		$params = sanitize_post($request->get_params());
		$secret_key = $params['secret_key'];
		$webhook_url = rest_url(CF7PA_ADDONS_REST_API . 'stripe/webhook');

		$stripe = new \Stripe\StripeClient($secret_key);
		try {
			$endpoints = $stripe->webhookEndpoints->all();
			$found = false;
			foreach ($endpoints->data as $endpoint) {
				if ($endpoint->url === $webhook_url && $endpoint->status === 'enabled') {
					$found = true;
					break;
				}
			}
			if ($found) {
				return new \WP_REST_Response(['success' => true], 200);
			} else {
				return new \WP_REST_Response(['success' => false, 'message' => 'Webhook endpoint not found. Please add webhook endpoint: ' . $webhook_url], 400);
			}
		} catch (\Exception $ex) {
			return new \WP_REST_Response(['success' => false, 'message' => '' . $ex->getMessage()], 400);
		}
	}

	public function create_webhook_endpoint(\WP_Rest_Request $request)
	{
		$params = sanitize_post($request->get_params());
		$secret_key = $params['secret_key'];
		$webhook_url = 'https://stage.payaddons.com/wp-json/cf7pa/v1/stripe/webhook'; //rest_url(CF7PA_ADDONS_REST_API . 'stripe/webhook');

		$result = [];
		$stripe = new \Stripe\StripeClient($secret_key);
		try {
			$endpoints = $stripe->webhookEndpoints->all();
			$found = false;
			foreach ($endpoints->data as $endpoint) {
				if ($endpoint->url === $webhook_url && $endpoint->status === 'enabled') {
					$found = true;
					break;
				}
			}
			if ($found) {
				return new \WP_REST_Response(['success' => false, 'message' => __('This URL is already registered. Please check your existing webhooks in the Stripe Dashboard.', 'accept-stripe-for-contact-form-7')], 400);
			}
			$endpoint = $stripe->webhookEndpoints->create([
				'url' => $webhook_url,
				'enabled_events' => [
					'checkout.session.completed',
					'checkout.session.async_payment_succeeded',
					'checkout.session.async_payment_failed',
					'checkout.session.expired',
					'payment_intent.payment_failed',
					'payment_intent.succeeded',
					'payment_intent.amount_capturable_updated',
					'payment_intent.requires_action',
					'invoice.payment_succeeded',
					'invoice.payment_failed',
				],
			]);
			$result['secret'] = $endpoint->secret;
			$result['livemode'] = $endpoint->livemode;
			$stripe_settings = get_option('cf7pa_stripe_settings', []);
			if ($endpoint->livemode) {
				$stripe_settings['test_webhook_secret'] = $endpoint->secret;
			} else {
				$stripe_settings['webhook_secret'] = $endpoint->secret;
			}
			update_option('cf7pa_stripe_settings', $stripe_settings);
			return new \WP_REST_Response(['success' => true, 'data' => $result], 200);
		} catch (\Exception $ex) {
			return new \WP_REST_Response(['success' => false, 'message' => '' . $ex->getMessage()], 400);
		}
	}
}
