<?php
/**
 * Custom Image Upload field for Fluent Forms.
 *
 * Registers a field that allows up to 3 image uploads (2MB each, JPG/PNG/WEBP/GIF).
 * Files are uploaded via AJAX; URLs are stored in the form entry response.
 *
 * @package FluentFormsImageUploadField
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use FluentForm\App\Services\FormBuilder\BaseFieldManager;

/**
 * Class FF_Custom_Image_Upload_Field
 */
class FF_Custom_Image_Upload_Field extends BaseFieldManager {

	/**
	 * Constructor. Registers the field with Fluent Forms.
	 */
	public function __construct() {
		parent::__construct(
			'ff_image_upload',
			__( 'Image Upload', 'fluentforms-image-upload-field' ),
			array(
				'category' => 'advanced_fields',
				'icon'     => 'ff-edit-photo',
			)
		);
	}

	/**
	 * Field component definition for the editor.
	 *
	 * @return array<string, mixed>
	 */
	public function getComponent() {
		return array(
			'index'      => 15,
			'element'    => $this->key,
			'attributes' => array(
				'type' => 'file',
				'name' => $this->key,
			),
			'settings'   => array(
				'label'        => __( 'Upload de imagens', 'fluentforms-image-upload-field' ),
				'placeholder'  => '',
				'help_message' => '',
				'max_files'    => 3,
				'max_size'     => 2,
			),
			'editor_options' => array(
				'title' => __( 'Image Upload', 'fluentforms-image-upload-field' ),
			),
		);
	}

	/**
	 * Render the field on the front-end.
	 *
	 * @param array<string, mixed> $data  Field data (attributes, settings).
	 * @param object               $form  Form object.
	 */
	public function render( $data, $form ) {
		$name  = isset( $data['attributes']['name'] ) ? $data['attributes']['name'] : 'ff_image_upload';
		$label = isset( $data['settings']['label'] ) ? $data['settings']['label'] : __( 'Upload de imagens', 'fluentforms-image-upload-field' );

		$name  = sanitize_key( $name );
		?>
		<div class="ff-el-group ff-image-upload-field">
			<label><?php echo esc_html( $label ); ?></label>
			<input
				type="file"
				name="<?php echo esc_attr( $name ); ?>"
				accept="image/jpeg,image/png,image/webp,image/gif"
				multiple
			>
			<div class="ff-uploaded-list ff-image-upload-list"></div>
			<div class="ff-image-upload-errors error text-danger" aria-live="polite"></div>
			<small><?php esc_html_e( 'Máximo 3 imagens - 2MB cada', 'fluentforms-image-upload-field' ); ?></small>
		</div>
		<?php
	}
}
