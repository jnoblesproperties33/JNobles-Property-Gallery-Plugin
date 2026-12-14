<?php
// Standalone WP-stub test harness for JNobles Property Gallery.
// Run: php tests/run-stub-tests.php
error_reporting( E_ALL );
define( 'ABSPATH', __DIR__ . '/' );

$GLOBALS['meta']           = array();
$GLOBALS['hooks']          = array();
$GLOBALS['post_types']     = array();
$GLOBALS['registered_cpt'] = null;
$GLOBALS['attachments']    = array(
	101 => array( 'type' => 'attachment', 'image' => true ),
	102 => array( 'type' => 'attachment', 'image' => true ),
	103 => array( 'type' => 'attachment', 'image' => false ),
	104 => array( 'type' => false, 'image' => false ),
);
$GLOBALS['can_edit']   = true;
$GLOBALS['is_revision'] = false;
$GLOBALS['acf_groups'] = array();
$GLOBALS['meta_boxes'] = array();
$GLOBALS['scripts']    = array();
$GLOBALS['inline_js']  = '';

function add_action( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = array( $cb, $prio ); }
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = array( $cb, $prio ); }
function apply_filters( $tag, $value ) { return $value; }
function __( $s, $d = null ) { return $s; }
function esc_html_e( $s, $d = null ) { echo $s; }
function esc_html( $s ) { return is_scalar( $s ) ? htmlspecialchars( (string) $s, ENT_QUOTES ) : ''; }
function esc_attr( $s ) { return is_scalar( $s ) ? htmlspecialchars( (string) $s, ENT_QUOTES ) : ''; }
function esc_textarea( $s ) { return is_scalar( $s ) ? htmlspecialchars( (string) $s, ENT_QUOTES ) : ''; }
function esc_url( $s ) { return (string) $s; }
function esc_url_raw( $s ) { return (string) $s; }
function selected( $a, $b ) { if ( $a === $b ) { echo ' selected="selected"'; } }
function checked( $a, $b ) { if ( $a === $b ) { echo ' checked="checked"'; } }
function wp_nonce_field( $a, $n ) { echo '<input type="hidden" name="' . $n . '" value="valid">'; return ''; }
function get_post_meta( $id, $key, $single = false ) { return $GLOBALS['meta'][ $id ][ $key ] ?? ''; }
function update_post_meta( $id, $key, $value ) { $GLOBALS['meta'][ $id ][ $key ] = $value; return true; }
function delete_post_meta( $id, $key ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); return true; }
function wp_verify_nonce( $nonce, $action ) { return 'valid' === $nonce; }
function sanitize_text_field( $v ) { return is_scalar( $v ) ? trim( strip_tags( (string) $v ) ) : ''; }
function sanitize_textarea_field( $v ) { return is_scalar( $v ) ? trim( strip_tags( (string) $v ) ) : ''; }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function absint( $v ) { return is_scalar( $v ) ? abs( (int) $v ) : 0; }
function wp_is_post_revision( $id ) { return $GLOBALS['is_revision']; }
function current_user_can( $cap, $id = null ) { return $GLOBALS['can_edit']; }
function get_post_type( $id ) { return $GLOBALS['attachments'][ $id ]['type'] ?? false; }
function wp_attachment_is_image( $id ) { return ! empty( $GLOBALS['attachments'][ $id ]['image'] ); }
function wp_get_attachment_image_url( $id, $size = 'full' ) {
	if ( empty( $GLOBALS['attachments'][ $id ] ) || false === $GLOBALS['attachments'][ $id ]['type'] || ! $GLOBALS['attachments'][ $id ]['image'] ) {
		return false;
	}
	return 'thumbnail' === $size ? "https://example.com/img-{$id}-150x150.jpg" : "https://example.com/img-{$id}.jpg";
}
function wp_get_attachment_metadata( $id ) { return array( 'width' => 1920, 'height' => 1080 ); }
function get_the_title( $id ) { return 'Title ' . $id; }
function wp_get_attachment_caption( $id ) { return 'Caption ' . $id; }
function post_type_exists( $pt ) { return ! empty( $GLOBALS['post_types'][ $pt ] ); }
function register_post_type( $pt, $args ) { $GLOBALS['registered_cpt'] = array( $pt, $args ); $GLOBALS['post_types'][ $pt ] = true; }
function add_meta_box( $id, $title, $cb, $screen, $ctx, $prio ) { $GLOBALS['meta_boxes'][] = $id; }
function get_current_screen() { return (object) array( 'post_type' => 'property' ); }
function wp_enqueue_media() {}
function wp_register_script( $h, $src, $deps = array(), $ver = false, $footer = false ) { $GLOBALS['scripts'][ $h ] = $deps; }
function wp_enqueue_script( $h ) {}
function wp_add_inline_script( $h, $js ) { $GLOBALS['inline_js'] = $js; }
function wp_register_style( $h, $src, $deps = array(), $ver = false ) {}
function wp_enqueue_style( $h ) {}
function wp_add_inline_style( $h, $css ) {}
function acf_get_field_groups() { return $GLOBALS['acf_groups']; }
function acf_get_fields( $group ) { return $group['fields'] ?? array(); }

require dirname( __DIR__ ) . '/jnobles-property-gallery.php';
$plugin = new ReflectionClass( 'JNobles_Property_Gallery' );
$obj    = $plugin->newInstanceWithoutConstructor();

$pass = 0; $fail = 0;
function check( $name, $expected, $actual ) {
	global $pass, $fail;
	if ( $expected === $actual ) { $pass++; echo "PASS: $name\n"; }
	else { $fail++; echo "FAIL: $name\n  expected: " . var_export( $expected, true ) . "\n  actual:   " . var_export( $actual, true ) . "\n"; }
}
function reset_post( $arr ) { $_POST = $arr; }
function set_meta( $id, $arr ) { $GLOBALS['meta'][ $id ] = $arr; }

// 1. Gallery: dedupe, order, reject non-image/invalid/deleted.
set_meta( 7, array() );
reset_post( array( 'jnobles_property_gallery_nonce' => 'valid', 'jnobles_gallery_ids' => '102,101,102,103,999,abc,104' ) );
$obj->save_gallery( 7 );
check( 'gallery dedupe/order/reject-invalid', array( 102, 101 ), get_post_meta( 7, '_jnobles_property_gallery_ids', true ) );

// 2. Gallery: bad nonce leaves data untouched.
reset_post( array( 'jnobles_property_gallery_nonce' => 'bad', 'jnobles_gallery_ids' => '101' ) );
$obj->save_gallery( 7 );
check( 'gallery bad-nonce-no-change', array( 102, 101 ), get_post_meta( 7, '_jnobles_property_gallery_ids', true ) );

// 3. Gallery: no capability leaves data untouched.
$GLOBALS['can_edit'] = false;
reset_post( array( 'jnobles_property_gallery_nonce' => 'valid', 'jnobles_gallery_ids' => '101' ) );
$obj->save_gallery( 7 );
check( 'gallery no-capability-no-change', array( 102, 101 ), get_post_meta( 7, '_jnobles_property_gallery_ids', true ) );
$GLOBALS['can_edit'] = true;

// 4. Gallery: empty clears meta.
reset_post( array( 'jnobles_property_gallery_nonce' => 'valid', 'jnobles_gallery_ids' => '' ) );
$obj->save_gallery( 7 );
check( 'gallery empty-clears', '', get_post_meta( 7, '_jnobles_property_gallery_ids', true ) );

// 5. Gallery: array attack does not crash and clears (invalid input).
set_meta( 7, array( '_jnobles_property_gallery_ids' => array( 101 ) ) );
reset_post( array( 'jnobles_property_gallery_nonce' => 'valid', 'jnobles_gallery_ids' => array( '101' ) ) );
$obj->save_gallery( 7 );
check( 'gallery array-input-safe', '', get_post_meta( 7, '_jnobles_property_gallery_ids', true ) );

// 6. Details: valid save with typed storage.
set_meta( 8, array() );
reset_post( array(
	'jnobles_property_details_nonce' => 'valid',
	'jnobles_field_reference' => 'PROP-001',
	'jnobles_field_price_ngn' => '150000000',
	'jnobles_field_price_note' => 'Per annum',
	'jnobles_field_location' => 'Lekki Phase 1',
	'jnobles_field_corridor' => 'Lagos Island',
	'jnobles_field_category' => 'Houses for Rent',
	'jnobles_field_transaction_type' => 'Rent',
	'jnobles_field_bedrooms' => '4',
	'jnobles_field_bathrooms' => '5',
	'jnobles_field_size_sqm' => '450.5',
	'jnobles_field_size_label' => 'sqm',
	'jnobles_field_facilities' => "Pool\nGym",
	'jnobles_field_features' => 'B fitted kitchen',
	'jnobles_field_featured' => '1',
	'jnobles_field_availability' => 'Sold / Leased',
	'jnobles_field_lat' => '6.4474',
	'jnobles_field_lng' => '3.4723',
) );
$obj->save_property_details( 8 );
check( 'details reference', 'PROP-001', get_post_meta( 8, 'reference', true ) );
check( 'details price float', 150000000.0, get_post_meta( 8, 'price_ngn', true ) );
check( 'details bedrooms int', 4, get_post_meta( 8, 'bedrooms', true ) );
check( 'details featured 1', '1', get_post_meta( 8, 'featured', true ) );
check( 'details lat float', 6.4474, get_post_meta( 8, 'lat', true ) );
check( 'details corridor exact', 'Lagos Island', get_post_meta( 8, 'corridor', true ) );

// 7. Details: unchecked featured -> 0; invalid select rejected; legacy value preserved.
reset_post( array(
	'jnobles_property_details_nonce' => 'valid',
	'jnobles_field_bedrooms' => 'abc',
	'jnobles_field_price_ngn' => '-5',
	'jnobles_field_lat' => '999',
	'jnobles_field_corridor' => 'HACKED',
	'jnobles_field_category' => 'Old Category',
) );
set_meta( 8, array_merge( get_post_meta( 8, 'x', true ) ? array() : array(), $GLOBALS['meta'][8] ) );
$GLOBALS['meta'][8]['category'] = 'Old Category';
$obj->save_property_details( 8 );
check( 'details featured-unchecked-0', '0', get_post_meta( 8, 'featured', true ) );
check( 'details invalid-select-rejected', '', get_post_meta( 8, 'corridor', true ) );
check( 'details legacy-select-preserved', 'Old Category', get_post_meta( 8, 'category', true ) );
check( 'details nonnumeric-int-deleted', '', get_post_meta( 8, 'bedrooms', true ) );
check( 'details negative-price-deleted', '', get_post_meta( 8, 'price_ngn', true ) );
check( 'details out-of-range-lat-deleted', '', get_post_meta( 8, 'lat', true ) );

// 8. Details: array attack safe.
reset_post( array(
	'jnobles_property_details_nonce' => 'valid',
	'jnobles_field_reference' => array( 'x' ),
	'jnobles_field_lat' => array( 'x' ),
) );
$obj->save_property_details( 8 );
check( 'details array-input-safe', '', get_post_meta( 8, 'reference', true ) );

// 9. Details: bad nonce leaves data untouched.
set_meta( 9, array( 'reference' => 'KEEP-ME' ) );
reset_post( array( 'jnobles_property_details_nonce' => 'bad', 'jnobles_field_reference' => 'CHANGED' ) );
$obj->save_property_details( 9 );
check( 'details bad-nonce-no-change', 'KEEP-ME', get_post_meta( 9, 'reference', true ) );

// 10. REST: fresh property, typed acf + gallery order + deleted attachment skipped.
set_meta( 10, array(
	'_jnobles_property_gallery_ids' => array( 102, 101, 104 ),
	'reference' => 'PROP-010', 'price_ngn' => '250000000', 'bedrooms' => '3',
	'featured' => '1', 'lat' => '6.5', 'corridor' => 'Lagos Mainland',
	101 => '', '_wp_attachment_image_alt' => '',
) );
$GLOBALS['meta'][101]['_wp_attachment_image_alt'] = 'Front';
$response = (object) array( 'data' => array( 'id' => 10 ) );
$post     = (object) array( 'ID' => 10 );
$out      = $obj->add_property_to_rest_response( $response, $post, null );
check( 'rest gallery top-level count', 2, count( $out->data['gallery'] ) );
check( 'rest gallery order', 102, $out->data['gallery'][0]['id'] );
check( 'rest gallery image shape', 'https://example.com/img-102.jpg', $out->data['gallery'][0]['url'] );
check( 'rest gallery thumbnail', 'https://example.com/img-102-150x150.jpg', $out->data['gallery'][0]['thumbnail'] );
check( 'rest acf.gallery equals gallery', $out->data['gallery'], $out->data['acf']['gallery'] );
check( 'rest acf price typed float', 250000000.0, $out->data['acf']['price_ngn'] );
check( 'rest acf bedrooms int', 3, $out->data['acf']['bedrooms'] );
check( 'rest acf featured bool', true, $out->data['acf']['featured'] );
check( 'rest acf lat float', 6.5, $out->data['acf']['lat'] );

// 11. REST: existing ACF values preserved, string gallery overwritten with array.
$response2 = (object) array( 'data' => array( 'id' => 10, 'acf' => array( 'price_ngn' => '250,000,000', 'reference' => 'ACF-REF', 'gallery' => 'https://old.example/x.jpg' ) ) );
$out2      = $obj->add_property_to_rest_response( $response2, $post, null );
check( 'rest preserves ACF price format', '250,000,000', $out2->data['acf']['price_ngn'] );
check( 'rest preserves ACF reference', 'ACF-REF', $out2->data['acf']['reference'] );
check( 'rest overwrites string gallery with array count', 2, count( $out2->data['acf']['gallery'] ) );

// 12. REST: empty property safe.
set_meta( 11, array() );
$empty = $obj->add_property_to_rest_response( (object) array( 'data' => array() ), (object) array( 'ID' => 11 ), null );
check( 'rest empty gallery array', array(), $empty->data['acf']['gallery'] );
check( 'rest empty price null', null, $empty->data['acf']['price_ngn'] );
check( 'rest empty featured false', false, $empty->data['acf']['featured'] );

// 13. CPT fallback registers only when missing, with REST enabled.
$GLOBALS['post_types'] = array();
$obj2 = $plugin->newInstanceWithoutConstructor();
$obj2->maybe_register_property_post_type();
check( 'cpt registered slug', 'property', $GLOBALS['registered_cpt'][0] );
check( 'cpt show_in_rest', true, $GLOBALS['registered_cpt'][1]['show_in_rest'] );
check( 'cpt rest_base', 'property', $GLOBALS['registered_cpt'][1]['rest_base'] );
$GLOBALS['registered_cpt'] = null;
$obj2->maybe_register_property_post_type();
check( 'cpt not-duplicated-when-exists', null, $GLOBALS['registered_cpt'] );

// 14. ACF guard: existing Property Information group hides native details box + save.
$GLOBALS['acf_groups'] = array( array( 'title' => 'Property Information', 'fields' => array( array( 'name' => 'price_ngn' ) ) ) );
$GLOBALS['meta_boxes'] = array();
$obj->add_meta_boxes();
check( 'acf-mode only-gallery-box', array( 'jnobles-property-gallery' ), $GLOBALS['meta_boxes'] );
set_meta( 12, array( 'reference' => 'ACF-KEEP' ) );
reset_post( array( 'jnobles_property_details_nonce' => 'valid', 'jnobles_field_reference' => 'CHANGED' ) );
$obj->save_property_details( 12 );
check( 'acf-mode native-save-disabled', 'ACF-KEEP', get_post_meta( 12, 'reference', true ) );
$GLOBALS['acf_groups'] = array();

// 15. Enqueue: sortable dependency + drag-drop sync code present.
$GLOBALS['scripts'] = array(); $GLOBALS['inline_js'] = '';
$obj->enqueue_admin_assets( 'post.php' );
check( 'enqueue jquery-ui-sortable dep', true, in_array( 'jquery-ui-sortable', $GLOBALS['scripts']['jnobles-property-gallery-admin'] ?? array(), true ) );
check( 'js sortable sync present', true, false !== strpos( $GLOBALS['inline_js'], 'sortable' ) );
check( 'js attachment fetch-done present', true, false !== strpos( $GLOBALS['inline_js'], 'fetch().done' ) );

echo "\nRESULT: $pass passed, $fail failed\n";
exit( $fail > 0 ? 1 : 0 );
