<?php
/**
 * Plugin Name:       Maxsys Hub - Simple Meta Tags
 * Plugin URI:        https://github.com/MaxsysLab/maxsys-simple-meta-tags
 * Description:       Adds a user-friendly interface to set custom meta and Open Graph tags on a per-page basis, with global fallbacks.
 * Version:           1.4.1
 * Requires at least: 6.0
 * Requires PHP:      7.4
 * Author:            Maxsys Dev Team
 * Author URI:        https://maxsys.org
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       maxsys-simple-meta-tags
 *
 * @package MaxsysSimpleMetaTags
 */

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'MAXSYS_SIMPLE_META_TAGS_VERSION', '1.4.1' );

/**
 * A page's content without its shortcode tags. The words between an opening and a closing tag
 * stay, so a page laid out with a page builder still describes itself.
 *
 * @param string $content The page's content.
 * @return string
 */
function maxsys_meta_tags_remove_shortcode_tags( $content ) {
	global $shortcode_tags;
	// An embed pair holds an address, not words, so all of it goes.
	$content = preg_replace( '/\[embed\b[^\]]*\].*?\[\/embed\]/s', ' ', $content );
	if ( empty( $shortcode_tags ) ) {
		return $content;
	}
	$names = implode( '|', array_map( 'preg_quote', array_keys( $shortcode_tags ) ) );
	// A closing tag goes, and an opening tag becomes a space so that words stay apart.
	$content = preg_replace( '/\[\/(?:' . $names . ')\]/', '', $content );
	return preg_replace( '/\[(?:' . $names . ')(?![\w-])[^\]]*\]/', ' ', $content );
}

// 1. Main function to output meta tags in the <head>
// ===================================================
add_action( 'wp_head', 'maxsys_output_custom_meta_tags', 5 );
function maxsys_output_custom_meta_tags() {

	// --- Define Defaults ---
	$options       = get_option( 'maxsys_meta_tags_options', array() );
	$default_title = $options['title'] ?? get_bloginfo( 'name' );
	$default_desc  = $options['description'] ?? get_bloginfo( 'description' );
	$default_image = $options['image'] ?? '';

	// --- Initialize Variables ---
	$meta_title = '';
	$meta_desc  = '';
	$meta_image = '';
	$meta_url   = '';

	// --- Logic to get the right tags for the current page ---
	if ( is_front_page() || is_home() ) {
		// We are on the homepage. Prioritize global settings.
		$meta_title = $default_title;
		$meta_desc  = $default_desc;
		$meta_image = $default_image;

		// If it's a static front page, check for per-page overrides.
		if ( is_page() ) {
			$post_id    = get_the_ID();
			$page_title = get_post_meta( $post_id, '_maxsys_meta_title', true );
			$page_desc  = get_post_meta( $post_id, '_maxsys_meta_description', true );
			$page_image = get_post_meta( $post_id, '_maxsys_meta_image', true );

			if ( $page_title ) {
				$meta_title = $page_title;
			}
			if ( $page_desc ) {
				$meta_desc = $page_desc;
			}
			if ( $page_image ) {
				$meta_image = $page_image;
			}
		}

		if ( is_front_page() ) {
			$meta_url = home_url( '/' );
		}
	} elseif ( is_singular() ) {
		// We are on a single post or page. Prioritize per-page settings.
		$post_id    = get_the_ID();
		$meta_title = get_post_meta( $post_id, '_maxsys_meta_title', true ) ?: get_the_title( $post_id ) . ' | ' . get_bloginfo( 'name' );
		$meta_desc  = get_post_meta( $post_id, '_maxsys_meta_description', true ) ?: wp_trim_words( wp_strip_all_tags( maxsys_meta_tags_remove_shortcode_tags( get_the_content() ) ), 55, '...' );
		$meta_image = get_post_meta( $post_id, '_maxsys_meta_image', true ) ?: ( has_post_thumbnail( $post_id ) ? get_the_post_thumbnail_url( $post_id, 'full' ) : $default_image );
		$meta_url   = wp_get_canonical_url( $post_id );
	}

	// Fallback one last time to ensure no empty values
	if ( empty( $meta_title ) ) {
		$meta_title = get_bloginfo( 'name' );
	}
	if ( empty( $meta_desc ) ) {
		$meta_desc = get_bloginfo( 'description' );
	}
	if ( empty( $meta_image ) ) {
		$meta_image = $default_image;
	}
	if ( empty( $meta_url ) ) {
		$meta_url = home_url( add_query_arg( array(), $GLOBALS['wp']->request ) );
	}

	// --- Output the HTML Tags ---
	if ( $meta_title || $meta_desc || $meta_image ) {
		echo "\n<!-- Maxsys Hub Simple Meta Tags -->\n";
		if ( $meta_desc ) {
			echo '<meta name="description" content="' . esc_attr( $meta_desc ) . '" />' . "\n";
			echo '<meta property="og:description" content="' . esc_attr( $meta_desc ) . '" />' . "\n";
			echo '<meta name="twitter:description" content="' . esc_attr( $meta_desc ) . '" />' . "\n";
		}
		if ( $meta_title ) {
			echo '<meta property="og:title" content="' . esc_attr( $meta_title ) . '" />' . "\n";
			echo '<meta name="twitter:title" content="' . esc_attr( $meta_title ) . '" />' . "\n";
		}
		if ( $meta_image ) {
			echo '<meta property="og:image" content="' . esc_url( $meta_image ) . '" />' . "\n";
			echo '<meta property="og:image:width" content="1200" />' . "\n";
			echo '<meta property="og:image:height" content="630" />' . "\n";
			echo '<meta name="twitter:card" content="summary_large_image" />' . "\n";
			echo '<meta name="twitter:image" content="' . esc_url( $meta_image ) . '" />' . "\n";
		}
		echo '<meta property="og:type" content="website" />' . "\n";
		echo '<meta property="og:url" content="' . esc_url( $meta_url ) . '" />' . "\n";
		echo "<!-- End Maxsys Hub Simple Meta Tags -->\n";
	}
}

// 2. Admin Global Settings Page
// ===================================
add_action( 'admin_menu', 'maxsys_meta_tags_add_admin_menu' );
function maxsys_meta_tags_add_admin_menu() {
	add_options_page(
		__( 'Simple Meta Tags', 'maxsys-simple-meta-tags' ),
		__( 'Simple Meta Tags', 'maxsys-simple-meta-tags' ),
		'manage_options',
		'maxsys_meta_tags',
		'maxsys_meta_tags_options_page'
	);
}

add_action( 'admin_init', 'maxsys_meta_tags_settings_init' );
function maxsys_meta_tags_settings_init() {
	register_setting(
		'maxsysMetaTags',
		'maxsys_meta_tags_options',
		array(
			'type'              => 'array',
			'sanitize_callback' => 'maxsys_meta_tags_sanitize_options',
			'default'           => array(),
		)
	);
	add_settings_section( 'maxsys_meta_tags_section', __( 'Global Meta Tags (Fallback)', 'maxsys-simple-meta-tags' ), null, 'maxsysMetaTags' );
	add_settings_field( 'title', __( 'Custom Title', 'maxsys-simple-meta-tags' ), 'maxsys_meta_tags_field_render', 'maxsysMetaTags', 'maxsys_meta_tags_section', array( 'type' => 'text', 'name' => 'title' ) );
	add_settings_field( 'description', __( 'Description', 'maxsys-simple-meta-tags' ), 'maxsys_meta_tags_field_render', 'maxsysMetaTags', 'maxsys_meta_tags_section', array( 'type' => 'textarea', 'name' => 'description' ) );
	add_settings_field( 'image', __( 'OG Image', 'maxsys-simple-meta-tags' ), 'maxsys_meta_tags_field_render', 'maxsysMetaTags', 'maxsys_meta_tags_section', array( 'type' => 'image', 'name' => 'image' ) );
}

/**
 * Clean the global settings before they are saved.
 *
 * @param mixed $input The submitted settings.
 * @return array The cleaned settings.
 */
function maxsys_meta_tags_sanitize_options( $input ) {
	$input = is_array( $input ) ? $input : array();

	return array(
		'title'       => sanitize_text_field( $input['title'] ?? '' ),
		'description' => sanitize_textarea_field( $input['description'] ?? '' ),
		'image'       => esc_url_raw( $input['image'] ?? '' ),
	);
}

/**
 * An image address field with its buttons and a preview, for the settings page and the box.
 *
 * @param string $id    The field's id.
 * @param string $name  The field's name.
 * @param string $value The saved image address, or an empty string.
 * @param string $style The field's inline style.
 */
function maxsys_meta_tags_image_field( $id, $name, $value, $style = 'width: 100%; max-width: 500px;' ) {
	echo '<div class="maxsys-meta-image-field">';
	echo '<input type="text" id="' . esc_attr( $id ) . '" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" style="' . esc_attr( $style ) . '" readonly><br>';
	echo '<button type="button" class="button maxsys-meta-upload-button" data-target-id="' . esc_attr( $id ) . '">' . esc_html__( 'Upload/Select Image', 'maxsys-simple-meta-tags' ) . '</button> ';
	echo '<button type="button" class="button maxsys-meta-remove-button" data-target-id="' . esc_attr( $id ) . '" style="' . esc_attr( $value ? '' : 'display: none;' ) . '">' . esc_html__( 'Remove image', 'maxsys-simple-meta-tags' ) . '</button>';
	echo '<div class="maxsys-meta-preview">';
	if ( $value ) {
		echo '<img src="' . esc_url( $value ) . '" alt="" style="max-width: 200px; height: auto; margin-top:10px;">';
	}
	echo '</div></div>';
}

function maxsys_meta_tags_field_render( $args ) {
	$options = get_option( 'maxsys_meta_tags_options', array() );
	$value   = $options[ $args['name'] ] ?? '';
	$name    = 'maxsys_meta_tags_options[' . $args['name'] . ']';

	switch ( $args['type'] ) {
		case 'textarea':
			echo '<textarea name="' . esc_attr( $name ) . '" rows="3" style="width: 100%; max-width: 500px;">' . esc_textarea( $value ) . '</textarea>';
			echo '<p class="description">' . esc_html__( 'Keep under 160 characters for SEO.', 'maxsys-simple-meta-tags' ) . '</p>';
			break;
		case 'image':
			maxsys_meta_tags_image_field( 'image_url', $name, $value );
			echo '<p class="description">' . esc_html__( 'Recommended: 1200x630px JPG/PNG.', 'maxsys-simple-meta-tags' ) . '</p>';
			break;
		default:
			echo '<input type="text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $value ) . '" style="width: 100%; max-width: 500px;">';
	}
}

function maxsys_meta_tags_options_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	echo '<div class="wrap"><h1>' . esc_html__( 'Global Meta Tags', 'maxsys-simple-meta-tags' ) . '</h1>';
	echo '<form action="options.php" method="post">';
	settings_fields( 'maxsysMetaTags' );
	do_settings_sections( 'maxsysMetaTags' );
	submit_button();
	echo '</form></div>';
}

// 3. Per-Page Meta Box
// ===================================
add_action( 'add_meta_boxes', 'maxsys_meta_tags_add_meta_box' );
function maxsys_meta_tags_add_meta_box() {
	add_meta_box( 'maxsys_meta_tags', __( 'Custom Meta & Social Tags', 'maxsys-simple-meta-tags' ), 'maxsys_meta_tags_meta_box_render', array( 'page', 'post' ), 'normal', 'high' );
}

function maxsys_meta_tags_meta_box_render( $post ) {
	wp_nonce_field( 'maxsys_meta_tags_nonce', 'maxsys_meta_tags_nonce' );
	?>
	<p>
		<label for="maxsys_meta_title"><strong><?php esc_html_e( 'Meta Title', 'maxsys-simple-meta-tags' ); ?></strong></label><br>
		<input type="text" id="maxsys_meta_title" name="_maxsys_meta_title" value="<?php echo esc_attr( get_post_meta( $post->ID, '_maxsys_meta_title', true ) ); ?>" style="width: 100%;">
	</p>
	<p>
		<label for="maxsys_meta_description"><strong><?php esc_html_e( 'Meta Description', 'maxsys-simple-meta-tags' ); ?></strong></label><br>
		<textarea id="maxsys_meta_description" name="_maxsys_meta_description" rows="3" style="width: 100%;"><?php echo esc_textarea( get_post_meta( $post->ID, '_maxsys_meta_description', true ) ); ?></textarea>
	</p>
	<div style="margin: 1em 0;">
		<label for="maxsys_meta_image"><strong><?php esc_html_e( 'Social Sharing Image (OG Image)', 'maxsys-simple-meta-tags' ); ?></strong></label><br>
		<?php maxsys_meta_tags_image_field( 'maxsys_meta_image', '_maxsys_meta_image', get_post_meta( $post->ID, '_maxsys_meta_image', true ), 'width: 100%;' ); ?>
	</div>
	<?php
}

add_action( 'save_post', 'maxsys_meta_tags_save_meta' );
function maxsys_meta_tags_save_meta( $post_id ) {
	if ( ! isset( $_POST['maxsys_meta_tags_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['maxsys_meta_tags_nonce'] ) ), 'maxsys_meta_tags_nonce' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}

	$title = isset( $_POST['_maxsys_meta_title'] ) ? sanitize_text_field( wp_unslash( $_POST['_maxsys_meta_title'] ) ) : '';
	$desc  = isset( $_POST['_maxsys_meta_description'] ) ? sanitize_textarea_field( wp_unslash( $_POST['_maxsys_meta_description'] ) ) : '';
	$image = isset( $_POST['_maxsys_meta_image'] ) ? esc_url_raw( wp_unslash( $_POST['_maxsys_meta_image'] ) ) : '';

	update_post_meta( $post_id, '_maxsys_meta_title', $title );
	update_post_meta( $post_id, '_maxsys_meta_description', $desc );
	update_post_meta( $post_id, '_maxsys_meta_image', $image );
}

// 4. Enqueue Admin Scripts for Media Uploader
// ===================================================
add_action( 'admin_enqueue_scripts', 'maxsys_meta_tags_enqueue_admin_scripts' );
function maxsys_meta_tags_enqueue_admin_scripts( $hook ) {
	// Only load on the relevant admin pages
	if ( 'settings_page_maxsys_meta_tags' === $hook || 'post.php' === $hook || 'post-new.php' === $hook ) {
		wp_enqueue_media();
		wp_enqueue_script( 'maxsys-meta-tags-admin', plugin_dir_url( __FILE__ ) . 'admin.js', array( 'jquery' ), MAXSYS_SIMPLE_META_TAGS_VERSION, true );
		wp_localize_script(
			'maxsys-meta-tags-admin',
			'maxsysMetaTags',
			array(
				'uploaderTitle'  => __( 'Select a Social Sharing Image', 'maxsys-simple-meta-tags' ),
				'uploaderButton' => __( 'Use this image', 'maxsys-simple-meta-tags' ),
			)
		);
	}
}

/**
 * 5. Disable WordPress oEmbed Discovery Links in the Header
 *
 * This prevents services like Facebook from prioritizing oEmbed data over our
 * custom Open Graph (OG) meta tags, resolving title conflicts.
 */
function maxsys_hub_disable_oembed_discovery() {
	// Remove the oEmbed discovery links
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links', 10 );
	// Optional: Also remove the REST API link, which is often not needed for the front-end
	remove_action( 'wp_head', 'rest_output_link_wp_head', 10 );
}
add_action( 'after_setup_theme', 'maxsys_hub_disable_oembed_discovery' );
