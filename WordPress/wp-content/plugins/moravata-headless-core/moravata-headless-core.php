<?php
/**
 * Plugin Name: Moravata Headless Core
 * Description: Основна логика, CORS настройки и типове съдържание за Headless сайта Моравата.
 * Version: 1.0.0
 * Author: Моравата
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Разрешаване на CORS заявки от локалния React сървър (Vite)
add_action( 'rest_api_init', function () {
    remove_filter( 'rest_pre_serve_request', 'rest_send_cors_headers' );
    add_filter( 'rest_pre_serve_request', function ( $value ) {
        header( 'Access-Control-Allow-Origin: http://localhost:5173' );
        header( 'Access-Control-Allow-Methods: GET, POST, OPTIONS' );
        header( 'Access-Control-Allow-Credentials: true' );
        header( 'Access-Control-Allow-Headers: Authorization, Content-Type' );
        return $value;
    } );
}, 15 );