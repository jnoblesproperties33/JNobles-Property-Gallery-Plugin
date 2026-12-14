<?php
/**
 * Plugin Name:       JNobles Property Gallery
 * Plugin URI:        https://github.com/jnoblesproperties33/JNobles-Property-Gallery-Plugin
 * Description:       Adds a multi-image Media Library gallery and native Property Details fields to Property listings, exposed through the WordPress REST API. No ACF Pro required.
 * Version:           1.2.0
 * Author:            JNobles Properties
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jnobles-property-gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JNobles_Property_Gallery {
	const META_KEY            = '_jnobles_property_gallery_ids';
	const NONCE_ACTION        = 'jnobles_save_property_gallery';
	const NONCE_NAME          = 'jnobles_property_gallery_nonce';
	const DETAILS_NONCE_ACTION = 'jnobles_save_property_details';
	const DETAILS_NONCE_NAME   = 'jnobles_property_details_nonce';
	const VERSION             = '1.2.0';

	public function __construct() {
		add_action( 'init', array( $this, 'maybe_register_property_post_type' ), 99 );
		add_action( 'add_meta_boxes_property', array( $this, 'add_meta_boxes' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'save_post_property', array( $this, 'save_gallery' ) );
		add_action( 'save_post_property', array( $this, 'save_property_details' ) );
		add_filter( 'rest_prepare_property', array( $this, 'add_property_to_rest_response' ), 99, 3 );
	}

	public function maybe_register_property_post_type() {
		if ( post_type_exists( 'property' ) ) {
			return;
		}

		register_post_type(
			'property',
			array(
				'labels'            => array(
					'name'               => __( 'Properties', 'jnobles-property-gallery' ),
					'singular_name'      => __( 'Property', 'jnobles-property-gallery' ),
					'add_new'            => __( 'Add New', 'jnobles-property-gallery' ),
					'add_new_item'       => __( 'Add New Property', 'jnobles-property-gallery' ),
					'edit_item'          => __( 'Edit Property', 'jnobles-property-gallery' ),
					'new_item'           => __( 'New Property', 'jnobles-property-gallery' ),
					'view_item'          => __( 'View Property', 'jnobles-property-gallery' ),
					'search_items'       => __( 'Search Properties', 'jnobles-property-gallery' ),
					'not_found'          => __( 'No properties found', 'jnobles-property-gallery' ),
					'not_found_in_trash' => __( 'No properties found in Trash', 'jnobles-property-gallery' ),
					'menu_name'          => __( 'Properties', 'jnobles-property-gallery' ),
				),
				'public'            => true,
				'has_archive'       => true,
				'show_in_rest'      => true,
				'rest_base'         => 'property',
				'menu_icon'         => 'dashicons-building',
				'menu_position'     => 5,
				'capability_type'   => 'post',
				'supports'          => array( 'title', 'editor', 'thumbnail', 'excerpt' ),
				'rewrite'           => array( 'slug' => 'property' ),
			)
		);
	}

	private function get_property_fields() {
		$corridor_choices = apply_filters(
			'jnobles_property_corridor_choices',
			array(
				'Lagos Island'   => __( 'Lagos Island', 'jnobles-property-gallery' ),
				'Lagos Mainland' => __( 'Lagos Mainland', 'jnobles-property-gallery' ),
				'Nationwide'     => __( 'Nationwide', 'jnobles-property-gallery' ),
			)
		);

		$category_choices = apply_filters(
			'jnobles_property_category_choices',
			array(
				'Houses for Sale'           => __( 'Houses for Sale', 'jnobles-property-gallery' ),
				'Houses for Rent'           => __( 'Houses for Rent', 'jnobles-property-gallery' ),
				'Land for Sale'             => __( 'Land for Sale', 'jnobles-property-gallery' ),
				'Commercial Properties'     => __( 'Commercial Properties', 'jnobles-property-gallery' ),
				'Residential Apartments'    => __( 'Residential Apartments', 'jnobles-property-gallery' ),
				'Luxury Properties'         => __( 'Luxury Properties', 'jnobles-property-gallery' ),
				'Office Spaces'             => __( 'Office Spaces', 'jnobles-property-gallery' ),
				'Development Opportunities' => __( 'Development Opportunities', 'jnobles-property-gallery' ),
			)
		);

		$transaction_type_choices = apply_filters(
			'jnobles_property_transaction_type_choices',
			array(
				'Buy'        => __( 'Buy', 'jnobles-property-gallery' ),
				'Rent'       => __( 'Rent', 'jnobles-property-gallery' ),
				'Lease'      => __( 'Lease', 'jnobles-property-gallery' ),
				'Investment' => __( 'Investment', 'jnobles-property-gallery' ),
			)
		);

		$availability_choices = apply_filters(
			'jnobles_property_availability_choices',
			array(
				'Available'   => __( 'Available', 'jnobles-property-gallery' ),
				'Under Offer' => __( 'Under Offer', 'jnobles-property-gallery' ),
				'Sold / Leased' => __( 'Sold / Leased', 'jnobles-property-gallery' ),
			)
		);

		return array(
			array( 'key' => 'reference', 'label' => __( 'Property Reference', 'jnobles-property-gallery' ), 'type' => 'text' ),
			array( 'key' => 'price_ngn', 'label' => __( 'Property Price (NGN)', 'jnobles-property-gallery' ), 'type' => 'number' ),
			array( 'key' => 'price_note', 'label' => __( 'Price Note', 'jnobles-property-gallery' ), 'type' => 'text' ),
			array( 'key' => 'location', 'label' => __( 'Location', 'jnobles-property-gallery' ), 'type' => 'text' ),
			array( 'key' => 'corridor', 'label' => __( 'Corridor', 'jnobles-property-gallery' ), 'type' => 'select', 'choices' => $corridor_choices ),
			array( 'key' => 'category', 'label' => __( 'Category', 'jnobles-property-gallery' ), 'type' => 'select', 'choices' => $category_choices ),
			array( 'key' => 'transaction_type', 'label' => __( 'Transaction Type', 'jnobles-property-gallery' ), 'type' => 'select', 'choices' => $transaction_type_choices ),
			array( 'key' => 'bedrooms', 'label' => __( 'Bedrooms', 'jnobles-property-gallery' ), 'type' => 'number' ),
			array( 'key' => 'bathrooms', 'label' => __( 'Bathrooms', 'jnobles-property-gallery' ), 'type' => 'number' ),
			array( 'key' => 'size_sqm', 'label' => __( 'Property Size (SQM)', 'jnobles-property-gallery' ), 'type' => 'number' ),
			array( 'key' => 'size_label', 'label' => __( 'Size Label', 'jnobles-property-gallery' ), 'type' => 'text' ),
			array( 'key' => 'facilities', 'label' => __( 'Facilities', 'jnobles-property-gallery' ), 'type' => 'textarea' ),
			array( 'key' => 'features', 'label' => __( 'Features', 'jnobles-property-gallery' ), 'type' => 'textarea' ),
			array( 'key' => 'featured', 'label' => __( 'Featured Property', 'jnobles-property-gallery' ), 'type' => 'true_false' ),
			array( 'key' => 'availability', 'label' => __( 'Availability', 'jnobles-property-gallery' ), 'type' => 'select', 'choices' => $availability_choices ),
			array( 'key' => 'lat', 'label' => __( 'Latitude', 'jnobles-property-gallery' ), 'type' => 'number' ),
			array( 'key' => 'lng', 'label' => __( 'Longitude', 'jnobles-property-gallery' ), 'type' => 'number' ),
		);
	}

	private function acf_property_group_exists() {
		if ( ! function_exists( 'acf_get_field_groups' ) ) {
			return false;
		}

		$groups = acf_get_field_groups();
		if ( ! is_array( $groups ) ) {
			return false;
		}

		foreach ( $groups as $group ) {
			if ( isset( $group['title'] ) && 'Property Information' === $group['title'] ) {
				return true;
			}

			$fields = array();
			if ( isset( $group['fields'] ) && is_array( $group['fields'] ) ) {
				$fields = $group['fields'];
			} elseif ( function_exists( 'acf_get_fields' ) ) {
				$fields = acf_get_fields( isset( $group['ID'] ) ? $group['ID'] : $group );
			}

			if ( ! is_array( $fields ) ) {
				continue;
			}

			foreach ( $fields as $field ) {
				if ( isset( $field['name'] ) && in_array( $field['name'], array( 'price_ngn', 'reference' ), true ) ) {
					return true;
				}
			}
		}

		return false;
	}

	public function add_meta_boxes() {
		if ( ! $this->acf_property_group_exists() ) {
			add_meta_box(
				'jnobles-property-details',
				__( 'Property Details & Information', 'jnobles-property-gallery' ),
				array( $this, 'render_details_meta_box' ),
				'property',
				'normal',
				'high'
			);
		}

		add_meta_box(
			'jnobles-property-gallery',
			__( 'Property Gallery', 'jnobles-property-gallery' ),
			array( $this, 'render_meta_box' ),
			'property',
			'normal',
			'high'
		);
	}

	public function enqueue_admin_assets( $hook ) {
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		$screen = get_current_screen();
		if ( ! $screen || 'property' !== $screen->post_type ) {
			return;
		}

		wp_enqueue_media();

		wp_register_script( 'jnobles-property-gallery-admin', '', array( 'jquery', 'jquery-ui-sortable' ), self::VERSION, true );
		wp_enqueue_script( 'jnobles-property-gallery-admin' );

		$script = <<<'JS'
jQuery(function ($) {
	let activeFrame = null;

	function syncIds() {
		const ordered = $('#jnobles-gallery-preview li').map(function () {
			return $(this).attr('data-id');
		}).get();
		$('#jnobles-gallery-ids').val(ordered.join(','));
	}

	if ($.fn.sortable) {
		$('#jnobles-gallery-preview').sortable({
			cancel: '.jnobles-remove-image',
			update: syncIds
		});
	}

	function renderItems(items) {
		const $list = $('#jnobles-gallery-preview');
		$list.empty();

		items.forEach(function (item) {
			const url = item.sizes && item.sizes.thumbnail ? item.sizes.thumbnail.url : item.url;
			$list.append(
				$('<li>', { 'data-id': item.id }).append(
					$('<img>', { src: url, alt: '', draggable: false })
				).append(
					$('<button>', {
						type: 'button',
						class: 'button-link-delete jnobles-remove-image',
						text: 'Remove'
					})
				)
			);
		});
	}

	$('#jnobles-select-gallery').on('click', function (event) {
		event.preventDefault();

		const ids = ($('#jnobles-gallery-ids').val() || '')
			.split(',')
			.map(Number)
			.filter(Boolean);

		activeFrame = wp.media({
			title: 'Select property images',
			button: { text: 'Use these images' },
			library: { type: 'image' },
			multiple: true
		});

		activeFrame.on('open', function () {
			const selection = activeFrame.state().get('selection');
			ids.forEach(function (id) {
				const attachment = wp.media.attachment(id);
				selection.add(attachment);
				attachment.fetch().done(function () {
					selection.add(attachment);
				});
			});
		});

		activeFrame.on('select', function () {
			const selection = activeFrame.state().get('selection');
			const selected = selection.toJSON();
			const selectedIds = selected.map(function (item) { return item.id; });

			$('#jnobles-gallery-ids').val(selectedIds.join(','));
			renderItems(selected);
		});

		activeFrame.open();
	});

	$('#jnobles-gallery-preview').on('click', '.jnobles-remove-image', function (event) {
		event.preventDefault();
		const $item = $(this).closest('li');
		const removedId = Number($item.attr('data-id'));
		const ids = ($('#jnobles-gallery-ids').val() || '')
			.split(',')
			.map(Number)
			.filter(function (id) { return id && id !== removedId; });

		$('#jnobles-gallery-ids').val(ids.join(','));
		$item.remove();
	});

	$('#jnobles-clear-gallery').on('click', function (event) {
		event.preventDefault();
		$('#jnobles-gallery-ids').val('');
		$('#jnobles-gallery-preview').empty();
	});
});
JS;

		wp_add_inline_script( 'jnobles-property-gallery-admin', $script );

		wp_register_style( 'jnobles-property-gallery-admin-style', false, array(), self::VERSION );
		wp_enqueue_style( 'jnobles-property-gallery-admin-style' );
		wp_add_inline_style(
			'jnobles-property-gallery-admin-style',
			'#jnobles-gallery-preview{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0 0;padding:0;list-style:none}' .
			'#jnobles-gallery-preview li{position:relative;width:110px;height:90px;border:1px solid #ccd0d4;background:#f6f7f7;padding:3px;cursor:grab}' .
			'#jnobles-gallery-preview img{width:100%;height:100%;object-fit:cover}' .
			'#jnobles-gallery-preview .jnobles-remove-image{position:absolute;right:2px;top:2px;background:#fff;padding:2px 5px}' .
			'.jnobles-field{display:grid;grid-template-columns:190px 1fr;gap:8px 16px;align-items:start;padding:10px 0;border-bottom:1px solid #eee}' .
			'.jnobles-field:last-child{border-bottom:0}' .
			'.jnobles-field label{font-weight:600;padding-top:4px}' .
			'.jnobles-field input[type=text],.jnobles-field input[type=number],.jnobles-field select,.jnobles-field textarea{width:100%;max-width:560px}' .
			'@media(max-width:782px){.jnobles-field{grid-template-columns:1fr}}'
		);
	}

	public function render_details_meta_box( $post ) {
		wp_nonce_field( self::DETAILS_NONCE_ACTION, self::DETAILS_NONCE_NAME );

		foreach ( $this->get_property_fields() as $field ) {
			$key   = $field['key'];
			$value = get_post_meta( $post->ID, $key, true );
			$value = is_scalar( $value ) ? (string) $value : '';
			$name  = 'jnobles_field_' . $key;
			$id    = 'jnobles-field-' . $key;
			?>
			<div class="jnobles-field">
				<label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
				<div>
					<?php if ( 'textarea' === $field['type'] ) : ?>
						<textarea id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" rows="4"><?php echo esc_textarea( $value ); ?></textarea>
					<?php elseif ( 'select' === $field['type'] ) : ?>
						<select id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>">
							<option value=""><?php esc_html_e( '— Select —', 'jnobles-property-gallery' ); ?></option>
							<?php
							$choices = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
							if ( '' !== $value && ! isset( $choices[ $value ] ) ) {
								$choices[ $value ] = $value;
							}
							foreach ( $choices as $choice_value => $choice_label ) :
								?>
								<option value="<?php echo esc_attr( $choice_value ); ?>" <?php selected( $value, $choice_value ); ?>><?php echo esc_html( $choice_label ); ?></option>
							<?php endforeach; ?>
						</select>
					<?php elseif ( 'true_false' === $field['type'] ) : ?>
						<label>
							<input type="checkbox" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="1" <?php checked( $value, '1' ); ?> />
							<?php esc_html_e( 'Featured property', 'jnobles-property-gallery' ); ?>
						</label>
					<?php elseif ( 'number' === $field['type'] ) : ?>
						<input type="number" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" step="any" />
					<?php else : ?>
						<input type="text" id="<?php echo esc_attr( $id ); ?>" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>" />
					<?php endif; ?>
				</div>
			</div>
			<?php
		}
	}

	public function render_meta_box( $post ) {
		$ids = get_post_meta( $post->ID, self::META_KEY, true );
		$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p><?php esc_html_e( 'Select multiple images from the WordPress Media Library. Drag thumbnails to reorder them.', 'jnobles-property-gallery' ); ?></p>
		<input
			type="hidden"
			id="jnobles-gallery-ids"
			name="jnobles_gallery_ids"
			value="<?php echo esc_attr( implode( ',', $ids ) ); ?>"
		/>
		<p>
			<button type="button" class="button button-primary" id="jnobles-select-gallery"><?php esc_html_e( 'Select / Manage Gallery Images', 'jnobles-property-gallery' ); ?></button>
			<button type="button" class="button" id="jnobles-clear-gallery"><?php esc_html_e( 'Clear Gallery', 'jnobles-property-gallery' ); ?></button>
		</p>
		<ul id="jnobles-gallery-preview">
			<?php foreach ( $ids as $image_id ) : ?>
				<?php
				$thumbnail = wp_get_attachment_image_url( $image_id, 'thumbnail' );
				if ( ! $thumbnail ) {
					continue;
				}
				?>
				<li data-id="<?php echo esc_attr( $image_id ); ?>">
					<img src="<?php echo esc_url( $thumbnail ); ?>" alt="" />
					<button type="button" class="button-link-delete jnobles-remove-image"><?php esc_html_e( 'Remove', 'jnobles-property-gallery' ); ?></button>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private function verify_save_request( $post_id, $nonce_name, $nonce_action ) {
		$nonce = isset( $_POST[ $nonce_name ] ) && is_scalar( $_POST[ $nonce_name ] ) ? sanitize_text_field( wp_unslash( $_POST[ $nonce_name ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $nonce_action ) ) {
			return false;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return false;
		}

		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return false;
		}

		return true;
	}

	public function save_gallery( $post_id ) {
		if ( ! $this->verify_save_request( $post_id, self::NONCE_NAME, self::NONCE_ACTION ) ) {
			return;
		}

		$raw_ids = isset( $_POST['jnobles_gallery_ids'] ) && is_scalar( $_POST['jnobles_gallery_ids'] )
			? sanitize_text_field( wp_unslash( $_POST['jnobles_gallery_ids'] ) )
			: '';

		$ids = array_filter( array_map( 'absint', explode( ',', $raw_ids ) ) );
		$ids = array_values( array_unique( $ids ) );

		$ids = array_values(
			array_filter(
				$ids,
				function ( $id ) {
					return 'attachment' === get_post_type( $id ) && wp_attachment_is_image( $id );
				}
			)
		);

		if ( empty( $ids ) ) {
			delete_post_meta( $post_id, self::META_KEY );
		} else {
			update_post_meta( $post_id, self::META_KEY, $ids );
		}
	}

	public function save_property_details( $post_id ) {
		if ( $this->acf_property_group_exists() ) {
			return;
		}

		if ( ! $this->verify_save_request( $post_id, self::DETAILS_NONCE_NAME, self::DETAILS_NONCE_ACTION ) ) {
			return;
		}

		$int_fields   = array( 'bedrooms', 'bathrooms' );
		$float_fields = array( 'price_ngn', 'size_sqm', 'lat', 'lng' );

		foreach ( $this->get_property_fields() as $field ) {
			$key  = $field['key'];
			$name = 'jnobles_field_' . $key;

			if ( 'true_false' === $field['type'] ) {
				update_post_meta( $post_id, $key, isset( $_POST[ $name ] ) ? '1' : '0' );
				continue;
			}

			$raw = isset( $_POST[ $name ] ) ? wp_unslash( $_POST[ $name ] ) : '';
			$raw = is_scalar( $raw ) ? trim( (string) $raw ) : '';

			if ( in_array( $key, $int_fields, true ) ) {
				if ( '' === $raw || ! is_numeric( $raw ) ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, absint( $raw ) );
				}
			} elseif ( in_array( $key, $float_fields, true ) ) {
				if ( '' === $raw || ! is_numeric( $raw ) ) {
					delete_post_meta( $post_id, $key );
				} else {
					$number = (float) $raw;
					$invalid = $number < 0 && in_array( $key, array( 'price_ngn', 'size_sqm' ), true );
					$invalid = $invalid || ( 'lat' === $key && ( $number < -90 || $number > 90 ) );
					$invalid = $invalid || ( 'lng' === $key && ( $number < -180 || $number > 180 ) );
					if ( $invalid ) {
						delete_post_meta( $post_id, $key );
					} else {
						update_post_meta( $post_id, $key, $number );
					}
				}
			} elseif ( 'select' === $field['type'] ) {
				$value    = sanitize_text_field( $raw );
				$existing = get_post_meta( $post_id, $key, true );
				$choices  = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
				if ( '' === $value ) {
					delete_post_meta( $post_id, $key );
				} elseif ( isset( $choices[ $value ] ) || $value === $existing ) {
					update_post_meta( $post_id, $key, $value );
				} else {
					delete_post_meta( $post_id, $key );
				}
			} elseif ( 'textarea' === $field['type'] ) {
				$value = sanitize_textarea_field( $raw );
				if ( '' === $value ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, $value );
				}
			} else {
				$value = sanitize_text_field( $raw );
				if ( '' === $value ) {
					delete_post_meta( $post_id, $key );
				} else {
					update_post_meta( $post_id, $key, $value );
				}
			}
		}
	}

	private function get_gallery_images( $post_id ) {
		$ids = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! is_array( $ids ) ) {
			return array();
		}

		$images = array();

		foreach ( $ids as $id ) {
			$id        = absint( $id );
			$url       = wp_get_attachment_image_url( $id, 'full' );
			$thumbnail = wp_get_attachment_image_url( $id, 'thumbnail' );
			$metadata  = wp_get_attachment_metadata( $id );

			if ( ! $url ) {
				continue;
			}

			$images[] = array(
				'ID'        => $id,
				'id'        => $id,
				'url'       => esc_url_raw( $url ),
				'alt'       => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
				'title'     => get_the_title( $id ),
				'caption'   => wp_get_attachment_caption( $id ),
				'thumbnail' => $thumbnail ? esc_url_raw( $thumbnail ) : esc_url_raw( $url ),
				'width'     => isset( $metadata['width'] ) ? (int) $metadata['width'] : 0,
				'height'    => isset( $metadata['height'] ) ? (int) $metadata['height'] : 0,
			);
		}

		return $images;
	}

	private function get_property_field_values( $post_id ) {
		$values     = array();
		$int_fields   = array( 'bedrooms', 'bathrooms' );
		$float_fields = array( 'price_ngn', 'size_sqm', 'lat', 'lng' );

		foreach ( $this->get_property_fields() as $field ) {
			$key = $field['key'];
			$raw = get_post_meta( $post_id, $key, true );

			if ( 'true_false' === $field['type'] ) {
				$values[ $key ] = ( '1' === (string) $raw || 1 === $raw || true === $raw );
			} elseif ( in_array( $key, $int_fields, true ) ) {
				$values[ $key ] = is_scalar( $raw ) && '' !== $raw ? (int) $raw : null;
			} elseif ( in_array( $key, $float_fields, true ) ) {
				$values[ $key ] = is_scalar( $raw ) && '' !== $raw ? (float) $raw : null;
			} else {
				$values[ $key ] = is_scalar( $raw ) ? (string) $raw : '';
			}
		}

		return $values;
	}

	public function add_property_to_rest_response( $response, $post, $request ) {
		if ( ! isset( $response->data ) || ! is_array( $response->data ) ) {
			return $response;
		}

		$gallery = $this->get_gallery_images( $post->ID );
		$fields  = $this->get_property_field_values( $post->ID );

		$response->data['gallery'] = $gallery;

		if ( ! isset( $response->data['acf'] ) || ! is_array( $response->data['acf'] ) ) {
			$response->data['acf'] = array();
		}

		foreach ( $fields as $key => $value ) {
			if ( array_key_exists( $key, $response->data['acf'] ) ) {
				continue;
			}
			$response->data['acf'][ $key ] = $value;
		}

		$response->data['acf']['gallery'] = $gallery;

		return $response;
	}
}

new JNobles_Property_Gallery();
