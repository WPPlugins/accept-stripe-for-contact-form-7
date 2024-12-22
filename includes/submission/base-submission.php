<?php

namespace CF7PA_Pay_Addons\submission;

if ( !defined( 'ABSPATH' ) ) {
    exit;
}
// Exit if accessed directly
use CF7PA_Pay_Addons\Stripe\Stripe_API;
use CF7PA_Pay_Addons\Shared\Logger;
use CF7PA_Pay_Addons\Shared\Utils;
class Base_Submission {
    private static $instance;

    protected $contact_form;

    static $session_prefix = 'cf7pa_user_data_';

    protected $supported_payment_methods;

    public function __construct( $contact_form ) {
        $this->contact_form = $contact_form;
        add_action( 'init', [$this, 'start_session'], 1 );
    }

    protected function get_contact_form() {
        return $this->contact_form;
    }

    public static function get_instance( $contact_form = null, $options = '' ) {
        if ( $contact_form instanceof \WPCF7_ContactForm ) {
            if ( empty( self::$instance ) ) {
                self::$instance = new static($contact_form, $options);
                return self::$instance;
            } else {
                return null;
            }
        } else {
            if ( empty( self::$instance ) ) {
                return null;
            } else {
                return self::$instance;
            }
        }
    }

    public function set_supported_payment_methods( $payment_methods ) {
        $this->supported_payment_methods = $payment_methods;
    }

    function start_session() {
        if ( !session_id() && !headers_sent() ) {
            session_start();
        }
    }

    protected function get_current_url() {
        $current_url = wp_get_referer();
        // If wp_get_referer() returns false, fallback to home_url()
        if ( !$current_url ) {
            $current_url = home_url( add_query_arg( array() ) );
        }
        return $current_url;
    }

    protected function is_subscription( $form_settings ) {
        return false;
    }

    // to be override
    protected function get_contact_form_settings() {
        $form_id = $this->get_contact_form()->id();
        return get_post_meta( $form_id, 'cf7pa_checkout_redirect_setting', true );
    }

    protected function get_form_settings( $contact_form_data ) {
        $contact_form_seting = $this->get_contact_form_settings();
        $processed_fields = [];
        $field_types = [
            'email_field',
            'onetime_currency_field',
            'onetime_quantity_field',
            'onetime_amount_field',
            'onetime_product_name_field',
            'onetime_product_desc_field',
            'sub_quantity_field',
            'sub_amount_field',
            'sub_interval_count_field',
            'sub_interval_field',
            'sub_product_name_field',
            'sub_product_desc_field',
            'payment_type_condition_field'
        ];
        foreach ( $field_types as $field_type ) {
            if ( isset( $contact_form_seting[$field_type] ) ) {
                $field_value = $contact_form_seting[$field_type];
                $value = $field_value;
                if ( preg_match( '/^\\[(.+)\\]$/', $field_value, $matches ) ) {
                    $field_name = $matches[1];
                    $value = ( isset( $contact_form_data[$field_name] ) ? $contact_form_data[$field_name] : '' );
                    if ( is_array( $value ) && count( $value ) > 0 ) {
                        $value = $value[0];
                    }
                }
                $processed_fields[$field_type] = $value;
            }
        }
        return array_merge( $contact_form_seting, $processed_fields );
    }

    protected function trim_metadata( $metadata ) {
        $index = 0;
        foreach ( $metadata as $key => $value ) {
            if ( $index > 50 ) {
                unset($metadata[$key]);
                continue;
            }
            $index++;
            $new_value = $value;
            if ( is_array( $value ) && count( $value ) > 0 ) {
                $new_value = $value[0];
                $metadata[$key] = $new_value;
            }
            if ( strlen( $new_value ) >= 500 ) {
                $metadata[$key] = substr( $new_value, 0, 500 );
            }
            if ( strlen( $key ) >= 40 ) {
                unset($metadata[$key]);
                $newkey = substr( $key, 0, 40 );
                $metadata[$newkey] = $new_value;
            }
        }
        return $metadata;
    }

    public function store_post_data( $key ) {
        set_transient( $key, $_POST );
    }

    static function is_submission_enable( $form_id, $form_setting_id ) {
        // Get payment settings
        $form_settings = get_post_meta( $form_id, $form_setting_id, true );
        // Check if payment is enabled for this form
        if ( empty( $form_settings ) || empty( $form_settings['enable'] ) || $form_settings['enable'] == 'no' ) {
            return false;
        }
        return true;
    }

    static function store_post_data_by_session( $expiration = 3600 ) {
        $session_id = session_id();
        set_transient( self::$session_prefix . $session_id, $_POST, $expiration );
    }

    static function get_post_data_by_session() {
        $session_id = session_id();
        return get_transient( self::$session_prefix . $session_id );
    }

    static function clear_session_transient() {
        $session_id = session_id();
        delete_transient( self::$session_prefix . $session_id );
    }

}
