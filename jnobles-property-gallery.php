<?php
/**
 * Plugin Name:       JNobles Property Gallery
 * Plugin URI:        https://github.com/jnoblesproperties33/JNobles-Property-Gallery-Plugin
 * Description:       Adds a multi-image Media Library gallery to Property listings and exposes it through the WordPress REST API.
 * Version:           1.0.0
 * Author:            JNobles Properties
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       jnobles-property-gallery
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class JNobles_Property_Gallery {
	const META_KEY      = '_jnobles_property_gallery_ids';
	const NONCE_ACTION  = 'jnobles_save_property_gallery';
	const NONCE_NAME    = 'jnobles_property_gallery_nonce';
	const VERSION       = '1.0.0';

	public function __construct() {
		add_action( 'add_meta_boxes_property', array( $this, 'add_meta_box' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'save_post_property', array( $this, 'save_gallery' ) );
		add_filter( 'rest_prepare_property', array( $this, 'add_gallery_to_rest_response' ), 10, 3 );
	}

	public function add_meta_box() {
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

		wp_register_script( 'jnobles-property-gallery-admin', '', array( 'jquery' ), self::VERSION, true );
		wp_enqueue_script( 'jnobles-property-gallery-admin' );

		$script = <<<'JS'
jQuery(function ($) {
	let activeFrame = null;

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
				attachment.fetch();
				selection.add(attachment);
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
			'#jnobles-gallery-preview li{position:relative;width:110px;height:90px;border:1px solid #ccd0d4;background:#f6f7f7;padding:3px}' .
			'#jnobles-gallery-preview img{width:100%;height:100%;object-fit:cover}' .
			'#jnobles-gallery-preview .jnobles-remove-image{position:absolute;right:2px;top:2px;background:#fff;padding:2px 5px}'
		);
	}

	public function render_meta_box( $post ) {
		$ids = get_post_meta( $post->ID, self::META_KEY, true );
		$ids = is_array( $ids ) ? array_map( 'absint', $ids ) : array();

		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );
		?>
		<p><?php esc_html_e( 'Select multiple images from the WordPress Media Library. Drag-and-drop ordering is not included in this first version.', 'jnobles-property-gallery' ); ?></p>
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

	public function save_gallery( $post_id ) {
		$nonce = isset( $_POST[ self::NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw_ids = isset( $_POST['jnobles_gallery_ids'] )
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

	private function get_gallery_images( $post_id ) {
		$ids = get_post_meta( $post_id, self::META_KEY, true );
		if ( ! is_array( $ids ) ) {
			return array();
		}

		$images = array();

		foreach ( $ids as $id ) {
			$id          = absint( $id );
			$url         = wp_get_attachment_image_url( $id, 'full' );
			$thumbnail   = wp_get_attachment_image_url( $id, 'thumbnail' );
			$metadata    = wp_get_attachment_metadata( $id );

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

	public function add_gallery_to_rest_response( $response, $post, $request ) {
		if ( ! isset( $response->data ) || ! is_array( $response->data ) ) {
			return $response;
		}

		$gallery = $this->get_gallery_images( $post->ID );

		$response->data['gallery'] = $gallery;

		if ( ! isset( $response->data['acf'] ) || ! is_array( $response->data['acf'] ) ) {
			$response->data['acf'] = array();
		}
		$response->data['acf']['gallery'] = $gallery;

		return $response;
	}
}

new JNobles_Property_Gallery();
