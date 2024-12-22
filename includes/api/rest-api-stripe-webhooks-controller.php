<?php

namespace CF7PA_Pay_Addons\API;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Exit if accessed directly
use CF7PA_Pay_Addons\Stripe\Stripe_API;
use CF7PA_Pay_Addons\Stripe\Stripe_Settings;
use CF7PA_Pay_Addons\Stripe\Stripe_Webhook_State;
use CF7PA_Pay_Addons\Shared\Utils;
use CF7PA_Pay_Addons\Shared\Logger;
class Rest_API_Stripe_Webhooks_Controller extends \WP_REST_Controller {
    public function __construct() {
        $this->namespace = CF7PA_ADDONS_REST_API . 'stripe';
        $this->rest_base = 'webhook';
        Stripe_Webhook_State::get_monitoring_began_at();
    }

    public function register_routes() {
        register_rest_route( $this->namespace, $this->rest_base, array(array(
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => array($this, 'handle_webhooks'),
            'permission_callback' => array($this, 'verify_access'),
        )) );
    }

    public function verify_access( \WP_REST_Request $request ) {
        return true;
    }

    public function handle_webhooks( \WP_REST_Request $request ) {
        try {
            // Parse the message body (and check the signature if possible)
            $webhookSecret = Stripe_Settings::get_setting( 'webhook_secret' );
            if ( !empty( $webhookSecret ) ) {
                try {
                    $event = \Stripe\Webhook::constructEvent( $request->get_body(), $request->get_header( 'stripe-signature' ), $webhookSecret );
                } catch ( \Exception $e ) {
                    Logger::error( 'Exception on StripeWebhook crypto:' . $e->getMessage() );
                    Stripe_Webhook_State::set_last_webhook_failure_at( time() );
                    Stripe_Webhook_State::set_last_error_reason( Stripe_Webhook_State::VALIDATION_FAILED_SIGNATURE_INVALID );
                    return http_response_code( 403 );
                }
            } else {
                $event = $request->get_json_params();
            }
            $event = apply_filters( 'CF7PA_Pay_Addons/webhook/event', $event );
            $type = $event['type'];
            $object = $event['data']['object'];
            switch ( $type ) {
                case 'checkout.session.completed':
                case 'checkout.session.async_payment_succeeded':
                case 'checkout.session.async_payment_failed':
                    $this->trigger_contact_form_7_submit( $object['id'] );
                    break;
                case 'charge.succeeded':
                    break;
                case 'invoice.upcoming':
                    break;
                case 'invoice.payment_succeeded':
                    break;
                case 'invoice.payment_failed':
                    break;
                case 'payment_intent.payment_failed':
                    $intent = $object;
                    $error_message = ( $intent->last_payment_error ? $intent->last_payment_error->message : '' );
                    Logger::info( 'Webhook received! PaymentIntent event ' . $intent['id'] . ' failed:' . $error_message );
                    $this->send_payment_failed_email( $intent );
                    break;
                case 'payment_intent.succeeded':
                    $intent = $object;
                    // Process valid response.
                    Logger::info( 'Webhook received! PaymentIntent event ' . $intent['id'] . ' succeeded' );
                    $this->send_payment_success_email( $intent, null );
                    break;
            }
            Stripe_Webhook_State::set_last_webhook_success_at( $event['created'] );
            http_response_code( 200 );
        } catch ( \Exception $e ) {
            Logger::error( 'Exception detail:', wp_json_encode( $e ) );
            return new \WP_Error('stripe_error', __( $e->getMessage() ), array(
                'status' => 400,
            ));
        }
    }

    function send_payment_success_email( $intent ) {
    }

    function send_payment_failed_email( $intent ) {
        // Send an email to the customer asking them to retry their order
    }

    public function is_redirect_based_payment_method( $charge ) {
        $payment_method = $charge['payment_method_details']['type'];
        $redirection_prone = [
            'paypal',
            'ideal',
            'giropay',
            'bancontact',
            'sofort',
            'p24',
            'eps',
            'fpx',
            'bacs_debit',
            'au_becs_debit',
            'grabpay',
            'oxxo',
            'alipay',
            'wechat_pay'
        ];
        return in_array( $payment_method, $redirection_prone );
    }

    public function trigger_contact_form_7_submit( $key ) {
        $form_data = get_transient( $key );
        if ( $form_data ) {
            // Remove the transient to prevent multiple submissions
            delete_transient( $key );
            // Restore POST data
            // Set up the original AJAX action
            $_POST = $form_data;
            $form_id = $form_data['_wpcf7'];
            // Trigger Contact Form 7 submission
            $contact_form = wpcf7_contact_form( $form_id );
            if ( $contact_form ) {
                // Submit the form
                $result = $contact_form->submit();
                if ( $result['status'] === 'mail_sent' ) {
                    Logger::info( 'Form submitted successfully for form ID: ' . $form_id );
                } else {
                    Logger::error( 'Form submission failed for form ID: ' . $form_id . '. Status: ' . $result['status'] );
                }
            } else {
                Logger::error( 'Contact form not found for ID: ' . $form_id );
            }
            // Prevent further execution
            exit;
        }
    }

}
