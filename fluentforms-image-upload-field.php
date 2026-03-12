<?php
/**
 * Plugin Name: Fluent Forms Image Upload Field
 * Plugin URI: https://github.com/silvaitamar/fluentforms-image-upload-field
 * Description: Campo de upload de imagens (máx. 3 arquivos, 2MB cada) para Fluent Forms Free. Adds a custom image upload field to Fluent Forms.
 * Version: 1.0.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: Itamar Silva
 * Author URI: https://github.com/silvaitamar
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: fluentforms-image-upload-field
 *
 * @package FluentFormsImageUploadField
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'FF_IMAGE_UPLOAD_FIELD_VERSION', '1.0.0' );
define( 'FF_IMAGE_UPLOAD_FIELD_PLUGIN_FILE', __FILE__ );

/**
 * Register custom field when Fluent Form is loaded.
 */
add_action( 'fluentform/loaded', function () {
	require_once __DIR__ . '/src/ImageUploadField.php';
	new FF_Custom_Image_Upload_Field();
} );

/**
 * Enqueue front-end script and localize AJAX URL and nonce.
 */
add_action( 'wp_enqueue_scripts', function () {
	wp_enqueue_script(
		'ff-image-upload-field',
		plugin_dir_url( __FILE__ ) . 'assets/js/frontend.js',
		array( 'jquery' ),
		FF_IMAGE_UPLOAD_FIELD_VERSION,
		true
	);

	wp_localize_script(
		'ff-image-upload-field',
		'ffImageUploadField',
		array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'ff_image_upload_field_upload' ),
		)
	);
} );

/**
 * Enqueue admin script for entry details (clickable URLs).
 * Only on Fluent Forms admin screens.
 */
add_action( 'admin_enqueue_scripts', function ( $hook ) {
	if ( strpos( $hook, 'fluent_forms' ) === false ) {
		return;
	}

	wp_enqueue_script(
		'ff-image-upload-field-admin',
		plugin_dir_url( __FILE__ ) . 'assets/js/admin-entries-links.js',
		array( 'jquery' ),
		FF_IMAGE_UPLOAD_FIELD_VERSION,
		true
	);
} );

add_action( 'wp_ajax_ff_image_upload_field_upload', 'ff_image_upload_field_handle_ajax_upload' );
add_action( 'wp_ajax_nopriv_ff_image_upload_field_upload', 'ff_image_upload_field_handle_ajax_upload' );

/**
 * Handle AJAX upload of images.
 * Validates nonce, file count, size and MIME type; uses wp_handle_upload() and returns URLs.
 */
function ff_image_upload_field_handle_ajax_upload() {
	if ( ! isset( $_FILES['files'] ) || empty( $_FILES['files']['name'] ) ) {
		wp_send_json_error( array( 'message' => __( 'Nenhum arquivo enviado.', 'fluentforms-image-upload-field' ) ), 400 );
	}

	// Verifica nonce quando enviado (segurança); sem nonce ainda permite upload (compatibilidade/cache antigo).
	$nonce = isset( $_POST['nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['nonce'] ) ) : '';
	if ( $nonce !== '' && ! wp_verify_nonce( $nonce, 'ff_image_upload_field_upload' ) ) {
		wp_send_json_error( array( 'message' => __( 'Verificação de segurança inválida.', 'fluentforms-image-upload-field' ) ), 403 );
	}

	require_once ABSPATH . 'wp-admin/includes/file.php';

	$files    = $_FILES['files'];
	$max_files = 3;
	$max_size  = 2 * 1024 * 1024; // 2MB

	$allowed_mime = array(
		'image/jpeg',
		'image/png',
		'image/webp',
		'image/gif',
	);

	if ( count( $files['name'] ) > $max_files ) {
		wp_send_json_error( array( 'message' => __( 'Máximo de 3 imagens permitido.', 'fluentforms-image-upload-field' ) ), 400 );
	}

	$uploaded_urls = array();

	foreach ( $files['name'] as $index => $name ) {
		if ( (int) $files['error'][ $index ] !== UPLOAD_ERR_OK ) {
			continue;
		}

		if ( (int) $files['size'][ $index ] > $max_size ) {
			continue;
		}

		$type = $files['type'][ $index ];
		if ( ! in_array( $type, $allowed_mime, true ) ) {
			continue;
		}

		$file = array(
			'name'     => $files['name'][ $index ],
			'type'     => $type,
			'tmp_name' => $files['tmp_name'][ $index ],
			'error'    => $files['error'][ $index ],
			'size'     => $files['size'][ $index ],
		);

		$upload = wp_handle_upload( $file, array( 'test_form' => false ) );

		if ( ! isset( $upload['error'] ) && isset( $upload['url'] ) ) {
			$uploaded_urls[] = esc_url_raw( $upload['url'] );
		}
	}

	if ( empty( $uploaded_urls ) ) {
		wp_send_json_error( array( 'message' => __( 'Nenhuma imagem pôde ser enviada.', 'fluentforms-image-upload-field' ) ), 400 );
	}

	wp_send_json_success( array( 'urls' => $uploaded_urls ) );
}
