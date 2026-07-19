<?php

namespace CF7PA_Pay_Addons\API;

defined('ABSPATH') || exit;

use CF7PA_Pay_Addons\Database\Transaction_Query;
use CF7PA_Pay_Addons\Shared\Security_Utils;
use WP_REST_Controller;
use WP_REST_Request;
use WP_REST_Response;

class Rest_API_Transaction_Controller extends WP_REST_Controller {

    public function __construct() {
        $this->namespace = trim( CF7PA_ADDONS_REST_API, '/' );
        $this->rest_base = 'transaction';
    }

    public function register_routes() {
        register_rest_route(
            $this->namespace,
            $this->rest_base . '/update-status',
            array(
                array(
                    'methods'             => 'POST',
                    'callback'            => array( $this, 'update_status' ),
                    'permission_callback' => array( $this, 'permission_check' ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            $this->rest_base . '/delete',
            array(
                array(
                    'methods'             => 'POST',
                    'callback'            => array( $this, 'delete_transaction' ),
                    'permission_callback' => array( $this, 'permission_check' ),
                ),
            )
        );

        register_rest_route(
            $this->namespace,
            $this->rest_base . '/details',
            array(
                array(
                    'methods'             => 'POST',
                    'callback'            => array( $this, 'get_transaction_details' ),
                    'permission_callback' => array( $this, 'permission_check' ),
                ),
            )
        );
    }

    public function permission_check( WP_REST_Request $request ) {
        return Security_Utils::admin_check( $request );
    }

    public function update_status( WP_REST_Request $request ) {
        $transaction_id = sanitize_text_field( $request->get_param( 'transaction_id' ) );
        $status         = sanitize_text_field( $request->get_param( 'status' ) );
        $comment        = sanitize_text_field( $request->get_param( 'message' ) );

        if ( ! $transaction_id || ! $status ) {
            return new WP_REST_Response( array( 'error' => 'Missing parameters' ), 400 );
        }

        $txn_query = new Transaction_Query();
        $result    = $txn_query->update_by_transaction_id(
            $transaction_id,
            array(
                'payment_status' => $status,
                'comment'        => $comment,
            )
        );

        if ( $result === false ) {
            return new WP_REST_Response( array( 'error' => 'Update failed' ), 500 );
        }

        return new WP_REST_Response( array( 'success' => true ), 200 );
    }

    public function delete_transaction( WP_REST_Request $request ) {
        $id = intval( $request->get_param( 'id' ) );
        if ( ! $id ) {
            return new WP_REST_Response( array( 'error' => 'Missing transaction ID' ), 400 );
        }

        $txn_query = new Transaction_Query();
        $deleted   = $txn_query->delete_by_id( $id );

        if ( $deleted ) {
            return new WP_REST_Response( array( 'success' => true ), 200 );
        }

        return new WP_REST_Response( array( 'error' => 'Delete failed' ), 500 );
    }

    public function get_transaction_details( WP_REST_Request $request ) {
        $id = intval( $request->get_param( 'id' ) );
        if ( ! $id ) {
            return new WP_REST_Response( array( 'error' => 'Missing transaction ID' ), 400 );
        }

        $txn_query = new Transaction_Query();
        $txn       = $txn_query->get_transaction( $id );

        if ( $txn ) {
            return new WP_REST_Response( array( 'success' => true, 'data' => $txn ), 200 );
        }

        return new WP_REST_Response( array( 'error' => 'Transaction not found' ), 404 );
    }
}
