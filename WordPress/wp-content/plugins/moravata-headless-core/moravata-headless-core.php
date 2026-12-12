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
// Регистриране на Custom Post Types (Услуги и Специални решения) и таксономия
add_action( 'init', function () {

    // 1. Таксономия: Тип услуга (Еднократно / Абонаментно)
    register_taxonomy( 'service_category', array( 'service' ), array(
        'labels' => array(
            'name'          => 'Типове услуги',
            'singular_name' => 'Тип услуга',
        ),
        'public'            => true,
        'hierarchical'      => true,
        'show_in_rest'      => true,
        'rest_base'         => 'service-categories',
    ) );

    // 2. CPT: Услуги (еднократни варианти и 3-те абонаментни пакета)
    register_post_type( 'service', array(
        'labels' => array(
            'name'          => 'Услуги',
            'singular_name' => 'Услуга',
            'add_new_item'  => 'Добави нова услуга',
        ),
        'public'       => true,
        'has_archive'  => false,
        'menu_icon'    => 'dashicons-hammer',
        'supports'     => array( 'title', 'editor', 'excerpt', 
        'custom-fields', 'thumbnail' ),
        'show_in_rest' => true,
        'rest_base'    => 'services',
    ) );

    // 3. CPT: Специални решения / Лендинг страници (напр. имот за продажба)
    register_post_type( 'solution', array(
        'labels' => array(
            'name'          => 'Специални решения',
            'singular_name' => 'Специално решение',
            'add_new_item'  => 'Добави лендинг страница',
        ),
        'public'       => true,
        'has_archive'  => false,
        'menu_icon'    => 'dashicons-megaphone',
        'supports'     => array( 'title', 'editor', 'excerpt', 
        'custom-fields', 'thumbnail' ),
        'show_in_rest' => true,
        'rest_base'    => 'solutions',
    ) );
} );
// Регистриране на мета-полета за Услуги и Специални решения в REST API
add_action( 'init', function () {

    // Полета за Услуги (еднократно и абонаментно косене)
    $service_meta = array(
        'price_value'       => 'string', // напр. "0.35" или "120"
        'price_unit'        => 'string', // напр. "лв. / кв.м" или "лв. / месец"
        'grass_height'      => 'string', // за еднократно: "до 20 см", "висока / бурени"
        'terrain_notes'     => 'string', // за еднократно: "храсти, наклон, камъни"
        'frequency_label'   => 'string', // за абонамент: "2 посещения / месец"
        'pricing_highlight' => 'boolean', // дали да се откроява в ценовата листа
    );

    foreach ( $service_meta as $key => $type ) {
        register_post_meta( 'service', $key, array(
            'show_in_rest' => true,
            'single'       => true,
            'type'         => $type,
            'auth_callback' => function () {
                return current_user_can( 'edit_posts' );
            },
        ) );
    }

    // Полета за Специални решения / Лендинг страници
    $solution_meta = array(
        'hero_subtitle' => 'string', // подзаглавие под основното заглавие
        'cta_label'     => 'string', // текст на бутона за действие, напр. "Заяви оглед преди продажба"
        'key_benefits'  => 'string', // ключови стъпки/ползи (напр. разделени с нов ред или запетая)
    );

    foreach ( $solution_meta as $key => $type ) {
        register_post_meta( 'solution', $key, array(
            'show_in_rest' => true,
            'single'       => true,
            'type'         => $type,
            'auth_callback' => function () {
                return current_user_can( 'edit_posts' );
            },
        ) );
    }
} );
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'moravata_service_details',
        'Параметри на услугата (Моравата)',
        function ( $post ) {
            wp_nonce_field( 'moravata_save_service_meta', 'moravata_service_nonce' );
            $fields = array(
                'price_value'     => 'Цена (число/текст)',
                'price_unit'      => 'Мерна единица (напр. лв./кв.м или лв./мес.)',
                'grass_height'    => 'Височина на тревата (за еднократно)',
                'terrain_notes'   => 'Особености / храсти / терен',
                'frequency_label' => 'Честота (за абонамент)',
            );
            foreach ( $fields as $key => $label ) {
                $val = get_post_meta( $post->ID, $key, true );
                echo '<p><label><strong>' . esc_html( $label ) . '</strong><br>';
                echo '<input type="text" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" style="width:100%;"></label></p>';
            }
        },
        'service',
        'normal',
        'default'
    );
} );

add_action( 'save_post_service', function ( $post_id ) {
    if ( ! isset( $_POST['moravata_service_nonce'] ) || ! wp_verify_nonce( $_POST['moravata_service_nonce'], 'moravata_save_service_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    foreach ( array( 'price_value', 'price_unit', 'grass_height', 'terrain_notes', 'frequency_label' ) as $key ) {
        if ( isset( $_POST[ $key ] ) ) {
            update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
        }
    }
} );
// Панел с полета под редактора за Специални решения (Лендинг страници)
add_action( 'add_meta_boxes', function () {
    add_meta_box(
        'moravata_solution_details',
        'Детайли за лендинг страницата (Моравата)',
        function ( $post ) {
            wp_nonce_field( 'moravata_save_solution_meta', 'moravata_solution_nonce' );
            $fields = array(
                'hero_subtitle' => 'Подзаглавие (Hero Subtitle)',
                'cta_label'     => 'Текст на бутона за действие (напр. Заяви оглед на имот)',
                'key_benefits'  => 'Основни ползи (разделени със запетая или нов ред)',
            );
            foreach ( $fields as $key => $label ) {
                $val = get_post_meta( $post->ID, $key, true );
                echo '<p><label><strong>' . esc_html( $label ) . '</strong><br>';
                echo '<input type="text" name="' . esc_attr( $key ) . '" value="' . esc_attr( $val ) . '" style="width:100%;"></label></p>';
            }
        },
        'solution',
        'normal',
        'default'
    );
} );

add_action( 'save_post_solution', function ( $post_id ) {
    if ( ! isset( $_POST['moravata_solution_nonce'] ) || ! wp_verify_nonce( $_POST['moravata_solution_nonce'], 'moravata_save_solution_meta' ) ) {
        return;
    }
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }
    foreach ( array( 'hero_subtitle', 'cta_label', 'key_benefits' ) as $key ) {
        if ( isset( $_POST[ $key ] ) ) {
            update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
        }
    }
} );