<?php
/**
 * Plugin Name: SONIX WooCommerce Product Importer
 * Plugin URI: https://sonix.local
 * Description: مستورد متكامل وموثوق لجميع باقات وتصنيفات وسيرفرات متجر SONIX إلى WooCommerce مع رفع الصور تلقائياً لمكتبة الوسائط ومنع التكرار.
 * Version: 1.0.0
 * Author: SONIX Store
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Requires Plugins: woocommerce
 * Text Domain: sonix-importer
 *
 * @package SONIX_Importer
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SONIX_IMPORTER_VERSION', '1.0.0' );
define( 'SONIX_IMPORTER_DIR', plugin_dir_path( __FILE__ ) );
define( 'SONIX_IMPORTER_URL', plugin_dir_url( __FILE__ ) );

/**
 * Declare compatibility with WooCommerce High-Performance Order Storage (HPOS).
 */
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

/**
 * Ensure product_server taxonomy exists even if active theme is not SONIX yet.
 */
function sonix_importer_ensure_taxonomy() {
	if ( ! taxonomy_exists( 'product_server' ) && post_type_exists( 'product' ) ) {
		register_taxonomy(
			'product_server',
			array( 'product' ),
			array(
				'hierarchical'      => true,
				'label'             => __( 'السيرفرات', 'sonix-importer' ),
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'query_var'         => true,
				'rewrite'           => array( 'slug' => 'server' ),
			)
		);
	}
}
add_action( 'init', 'sonix_importer_ensure_taxonomy', 20 );

/**
 * Register admin submenu under WooCommerce.
 */
function sonix_importer_admin_menu() {
	if ( class_exists( 'WooCommerce' ) ) {
		add_submenu_page(
			'woocommerce',
			__( 'مستورد منتجات SONIX', 'sonix-importer' ),
			__( 'مستورد منتجات SONIX', 'sonix-importer' ),
			'manage_woocommerce',
			'sonix-product-importer',
			'sonix_importer_render_admin_page'
		);
	} else {
		add_management_page(
			__( 'مستورد منتجات SONIX', 'sonix-importer' ),
			__( 'مستورد منتجات SONIX', 'sonix-importer' ),
			'manage_options',
			'sonix-product-importer',
			'sonix_importer_render_admin_page'
		);
	}
}
add_action( 'admin_menu', 'sonix_importer_admin_menu', 99 );

/**
 * Show admin notice if WooCommerce is inactive.
 */
function sonix_importer_missing_wc_notice() {
	if ( ! class_exists( 'WooCommerce' ) && current_user_can( 'activate_plugins' ) ) {
		echo '<div class="notice notice-error"><p>';
		echo esc_html__( 'إضافة SONIX WooCommerce Product Importer تتطلب تفعيل إضافة WooCommerce أولاً.', 'sonix-importer' );
		echo '</p></div>';
	}
}
add_action( 'admin_notices', 'sonix_importer_missing_wc_notice' );

/**
 * Load bundled SONIX catalog JSON safely.
 *
 * @return array|WP_Error
 */
function sonix_importer_load_catalog() {
	$json_path = SONIX_IMPORTER_DIR . 'data/catalog.json';
	if ( ! file_exists( $json_path ) ) {
		return new WP_Error( 'missing_catalog', __( 'ملف catalog.json غير موجود داخل الإضافة.', 'sonix-importer' ) );
	}

	$raw  = file_get_contents( $json_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$data = json_decode( $raw, true );

	if ( ! is_array( $data ) || empty( $data['products'] ) ) {
		return new WP_Error( 'invalid_catalog', __( 'تعذر قراءة بيانات الكتالوج من catalog.json.', 'sonix-importer' ) );
	}

	return $data;
}

/**
 * Idempotently import a local image asset into WordPress Media Library.
 * Reuses existing attachment if _sonix_source_asset matches.
 *
 * @param string $relative_path Relative path inside plugin directory.
 * @param string $title         Attachment title.
 * @return int Attachment ID or 0 on failure.
 */
function sonix_importer_sideload_asset( $relative_path, $title = '' ) {
	$relative_path = ltrim( str_replace( '\\', '/', $relative_path ), '/' );
	$full_path     = SONIX_IMPORTER_DIR . $relative_path;

	if ( ! file_exists( $full_path ) ) {
		return 0;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_key'       => '_sonix_source_asset',
			'meta_value'     => $relative_path,
		)
	);

	if ( ! empty( $existing ) ) {
		return (int) $existing[0];
	}

	require_once ABSPATH . 'wp-admin/includes/image.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';

	$filename  = basename( $full_path );
	$file_data = file_get_contents( $full_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( false === $file_data ) {
		return 0;
	}

	$upload = wp_upload_bits( $filename, null, $file_data );
	if ( ! empty( $upload['error'] ) || empty( $upload['file'] ) ) {
		return 0;
	}

	$filetype = wp_check_filetype( $filename, null );
	$attach   = array(
		'post_mime_type' => $filetype['type'],
		'post_title'     => $title ? sanitize_text_field( $title ) : preg_replace( '/\.[^.]+$/', '', $filename ),
		'post_content'   => '',
		'post_status'    => 'inherit',
	);

	$attach_id = wp_insert_attachment( $attach, $upload['file'] );
	if ( is_wp_error( $attach_id ) || ! $attach_id ) {
		return 0;
	}

	$attach_meta = wp_generate_attachment_metadata( $attach_id, $upload['file'] );
	wp_update_attachment_metadata( $attach_id, $attach_meta );
	update_post_meta( $attach_id, '_sonix_source_asset', $relative_path );

	return (int) $attach_id;
}

/**
 * Run complete idempotent WooCommerce import of SONIX categories, servers, and 16 products.
 *
 * @param bool $configure_sar_and_pages Whether to set currency SAR and run SONIX theme page seeder.
 * @return array|WP_Error
 */
function sonix_importer_execute_import( $configure_sar_and_pages = true ) {
	if ( ! class_exists( 'WooCommerce' ) || ! class_exists( 'WC_Product_Simple' ) ) {
		return new WP_Error( 'no_woocommerce', __( 'يجب تفعيل WooCommerce قبل الاستيراد.', 'sonix-importer' ) );
	}

	sonix_importer_ensure_taxonomy();

	$catalog = sonix_importer_load_catalog();
	if ( is_wp_error( $catalog ) ) {
		return $catalog;
	}

	$report = array(
		'categories_synced' => 0,
		'servers_synced'    => 0,
		'products_created'  => 0,
		'products_updated'  => 0,
		'images_attached'   => 0,
		'logs'              => array(),
	);

	// 1. Sync Product Categories (3)
	$cat_term_ids = array();
	foreach ( $catalog['categories'] as $cat ) {
		$slug = sanitize_title( $cat['slug'] );
		$term = term_exists( $slug, 'product_cat' );

		if ( ! $term ) {
			$inserted = wp_insert_term(
				$cat['name'],
				'product_cat',
				array(
					'slug'        => $slug,
					'description' => $cat['description'],
				)
			);
			if ( ! is_wp_error( $inserted ) ) {
				$term_id = (int) $inserted['term_id'];
			} else {
				continue;
			}
		} else {
			$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
			wp_update_term(
				$term_id,
				'product_cat',
				array(
					'name'        => $cat['name'],
					'description' => $cat['description'],
				)
			);
		}

		$cat_term_ids[ $slug ] = $term_id;
		$report['categories_synced']++;

		if ( ! empty( $cat['image'] ) ) {
			$thumb_id = sonix_importer_sideload_asset( $cat['image'], $cat['name'] );
			if ( $thumb_id ) {
				update_term_meta( $term_id, 'thumbnail_id', $thumb_id );
				$report['images_attached']++;
			}
		}
	}

	// 2. Sync Product Servers Taxonomy (5)
	if ( taxonomy_exists( 'product_server' ) ) {
		foreach ( $catalog['servers'] as $srv ) {
			$slug = sanitize_title( $srv['key'] );
			$term = term_exists( $slug, 'product_server' );

			if ( ! $term ) {
				$inserted = wp_insert_term(
					$srv['name'],
					'product_server',
					array(
						'slug'        => $slug,
						'description' => $srv['description'],
					)
				);
				if ( ! is_wp_error( $inserted ) ) {
					$term_id = (int) $inserted['term_id'];
				} else {
					continue;
				}
			} else {
				$term_id = is_array( $term ) ? (int) $term['term_id'] : (int) $term;
				wp_update_term(
					$term_id,
					'product_server',
					array(
						'name'        => $srv['name'],
						'description' => $srv['description'],
					)
				);
			}

			update_term_meta( $term_id, '_sonix_server_tagline', sanitize_text_field( $srv['tagline'] ) );
			update_term_meta( $term_id, '_sonix_server_order', absint( $srv['order'] ) );

			if ( ! empty( $srv['logo'] ) ) {
				$logo_id = sonix_importer_sideload_asset( $srv['logo'], $srv['name'] );
				if ( $logo_id ) {
					update_term_meta( $term_id, '_sonix_server_logo_id', $logo_id );
					$logo_url = wp_get_attachment_image_url( $logo_id, 'full' );
					if ( $logo_url ) {
						update_term_meta( $term_id, '_sonix_server_logo_url', esc_url_raw( $logo_url ) );
					}
					$report['images_attached']++;
				}
			}
			$report['servers_synced']++;
		}
	}

	// 3. Sync WooCommerce Products (16)
	foreach ( $catalog['products'] as $item ) {
		$sku  = sanitize_text_field( $item['sku'] );
		$slug = sanitize_title( $item['slug'] );

		$existing_id = wc_get_product_id_by_sku( $sku );
		if ( ! $existing_id ) {
			$by_slug = get_page_by_path( $slug, OBJECT, 'product' );
			if ( $by_slug ) {
				$existing_id = (int) $by_slug->ID;
			}
		}

		$is_update = (bool) $existing_id;
		$product   = $is_update ? wc_get_product( $existing_id ) : new WC_Product_Simple();
		if ( ! $product || ! is_a( $product, 'WC_Product' ) ) {
			$product   = new WC_Product_Simple();
			$is_update = false;
		}

		$product->set_name( $item['title'] );
		$product->set_slug( $slug );
		$product->set_status( 'publish' );
		$product->set_catalog_visibility( 'visible' );
		$product->set_sku( $sku );
		$product->set_regular_price( (string) $item['regular_price'] );
		$product->set_sale_price( '' !== $item['sale_price'] ? (string) $item['sale_price'] : '' );
		$product->set_short_description( $item['short_description'] );
		$product->set_description( $item['description_html'] );
		$product->set_manage_stock( false );
		$product->set_stock_status( 'instock' );
		$product->set_reviews_allowed( true );
		$product->set_menu_order( absint( $item['menu_order'] ) );

		// Categories mapping
		$prod_cat_ids = array();
		if ( ! empty( $item['categories'] ) && is_array( $item['categories'] ) ) {
			foreach ( $item['categories'] as $c_slug ) {
				$c_slug = sanitize_title( $c_slug );
				if ( isset( $cat_term_ids[ $c_slug ] ) ) {
					$prod_cat_ids[] = $cat_term_ids[ $c_slug ];
				}
			}
		}
		if ( ! empty( $prod_cat_ids ) ) {
			$product->set_category_ids( $prod_cat_ids );
		}

		// Attributes (السيرفر & المدة)
		$attributes = array();
		if ( ! empty( $item['server_name'] ) ) {
			$attr_server = new WC_Product_Attribute();
			$attr_server->set_id( 0 );
			$attr_server->set_name( 'السيرفر' );
			$attr_server->set_options( array( $item['server_name'] ) );
			$attr_server->set_position( 0 );
			$attr_server->set_visible( true );
			$attr_server->set_variation( false );
			$attributes[] = $attr_server;
		}
		if ( ! empty( $item['duration'] ) ) {
			$attr_dur = new WC_Product_Attribute();
			$attr_dur->set_id( 0 );
			$attr_dur->set_name( 'المدة' );
			$attr_dur->set_options( array( $item['duration'] ) );
			$attr_dur->set_position( 1 );
			$attr_dur->set_visible( true );
			$attr_dur->set_variation( false );
			$attributes[] = $attr_dur;
		}
		$product->set_attributes( $attributes );

		// Featured Image sideload
		if ( ! empty( $item['image'] ) ) {
			$img_id = sonix_importer_sideload_asset( $item['image'], $item['title'] );
			if ( $img_id ) {
				$product->set_image_id( $img_id );
				$report['images_attached']++;
			}
		}

		$saved_id = $product->save();
		if ( $saved_id ) {
			if ( taxonomy_exists( 'product_server' ) && ! empty( $item['server_key'] ) ) {
				wp_set_object_terms( $saved_id, array( sanitize_title( $item['server_key'] ) ), 'product_server', false );
			}

			update_post_meta( $saved_id, '_sonix_subtitle', sanitize_text_field( $item['subtitle'] ) );
			update_post_meta( $saved_id, '_sonix_duration', sanitize_text_field( $item['duration'] ) );
			update_post_meta( $saved_id, '_sonix_sales_count', absint( $item['sales_count'] ) );
			update_post_meta( $saved_id, '_sonix_rating_avg', sanitize_text_field( $item['rating_avg'] ) );
			update_post_meta( $saved_id, '_sonix_rating_count', absint( $item['rating_count'] ) );

			if ( ! empty( $item['features'] ) && is_array( $item['features'] ) ) {
				update_post_meta( $saved_id, '_sonix_features', implode( "\n", array_map( 'sanitize_text_field', $item['features'] ) ) );
			}

			if ( $is_update ) {
				$report['products_updated']++;
				$report['logs'][] = sprintf( 'تم تحديث: %s (%s)', $item['title'], $sku );
			} else {
				$report['products_created']++;
				$report['logs'][] = sprintf( 'تم استيراد: %s (%s)', $item['title'], $sku );
			}
		}
	}

	if ( $configure_sar_and_pages ) {
		update_option( 'woocommerce_currency', 'SAR' );
		update_option( 'woocommerce_currency_pos', 'right_space' );
		if ( function_exists( 'sonix_run_initial_setup' ) ) {
			sonix_run_initial_setup();
		}
	}

	flush_rewrite_rules();

	return $report;
}

/**
 * Render Admin Importer Page UI.
 */
function sonix_importer_render_admin_page() {
	if ( ! current_user_can( 'manage_woocommerce' ) && ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'ليس لديك صلاحية للوصول إلى هذه الصفحة.', 'sonix-importer' ) );
	}

	$result  = null;
	$catalog = sonix_importer_load_catalog();

	if ( isset( $_POST['sonix_do_import'] ) ) {
		check_admin_referer( 'sonix_importer_action', 'sonix_importer_nonce' );
		$configure_extras = ! empty( $_POST['sonix_configure_extras'] );
		$result           = sonix_importer_execute_import( $configure_extras );
	}
	?>
	<div class="wrap" dir="rtl">
		<h1><?php esc_html_e( 'مستورد منتجات وتصنيفات متجر SONIX', 'sonix-importer' ); ?></h1>
		<p><?php esc_html_e( 'تتيح لك هذه الأداة استيراد جميع باقات SONIX الـ 16 و3 تصنيفات للأجهزة و5 سيرفرات IPTV مع رفع جميع الصور تلقائياً لمكتبة الوسائط دون تكرار.', 'sonix-importer' ); ?></p>

		<?php if ( is_wp_error( $result ) ) : ?>
			<div class="notice notice-error">
				<p><?php echo esc_html( $result->get_error_message() ); ?></p>
			</div>
		<?php elseif ( is_array( $result ) ) : ?>
			<div class="notice notice-success is-dismissible">
				<p>
					<?php
					echo esc_html(
						sprintf(
							'اكتمل الاستيراد بنجاح: %d تصنيف، %d سيرفر، %d منتج جديد، %d منتج محدّث، مع ربط %d صورة في مكتبة الوسائط.',
							$result['categories_synced'],
							$result['servers_synced'],
							$result['products_created'],
							$result['products_updated'],
							$result['images_attached']
						)
					);
					?>
				</p>
			</div>
		<?php endif; ?>

		<?php if ( ! is_wp_error( $catalog ) ) : ?>
			<div class="card" style="max-width: 960px; padding: 18px; margin-top: 16px;">
				<h2><?php esc_html_e( 'ملخص البيانات الجاهزة للاستيراد', 'sonix-importer' ); ?></h2>
				<ul style="list-style:disc; margin-right:20px;">
					<li><?php echo esc_html( sprintf( 'عدد تصنيفات الأجهزة: %d', count( $catalog['categories'] ) ) ); ?></li>
					<li><?php echo esc_html( sprintf( 'عدد السيرفرات (product_server): %d', count( $catalog['servers'] ) ) ); ?></li>
					<li><?php echo esc_html( sprintf( 'عدد باقات الاشتراك (WooCommerce Products): %d', count( $catalog['products'] ) ) ); ?></li>
				</ul>

				<form method="post" style="margin-top: 18px;">
					<?php wp_nonce_field( 'sonix_importer_action', 'sonix_importer_nonce' ); ?>
					<p>
						<label>
							<input type="checkbox" name="sonix_configure_extras" value="1" checked>
							<?php esc_html_e( 'ضبط عملة WooCommerce على الريال السعودي (SAR) وإنشاء صفحات وقوائم قالب SONIX تلقائياً', 'sonix-importer' ); ?>
						</label>
					</p>
					<?php submit_button( __( 'تشغيل استيراد منتجات SONIX الآن', 'sonix-importer' ), 'primary large', 'sonix_do_import' ); ?>
				</form>
			</div>

			<div class="card" style="max-width: 960px; padding: 18px; margin-top: 16px;">
				<h2><?php esc_html_e( 'حالة المنتجات الحالية (16 باقة)', 'sonix-importer' ); ?></h2>
				<table class="widefat striped">
					<thead>
						<tr>
							<th>SKU</th>
							<th><?php esc_html_e( 'المنتج', 'sonix-importer' ); ?></th>
							<th><?php esc_html_e( 'السيرفر', 'sonix-importer' ); ?></th>
							<th><?php esc_html_e( 'السعر الأساسي', 'sonix-importer' ); ?></th>
							<th><?php esc_html_e( 'سعر العرض', 'sonix-importer' ); ?></th>
							<th><?php esc_html_e( 'الحالة في WooCommerce', 'sonix-importer' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php
						foreach ( $catalog['products'] as $p ) :
							$wc_id = function_exists( 'wc_get_product_id_by_sku' ) ? wc_get_product_id_by_sku( $p['sku'] ) : 0;
							?>
							<tr>
								<td><code><?php echo esc_html( $p['sku'] ); ?></code></td>
								<td><?php echo esc_html( $p['title'] ); ?></td>
								<td><?php echo esc_html( $p['server_name'] ); ?></td>
								<td><?php echo esc_html( $p['regular_price'] ); ?> SAR</td>
								<td><?php echo $p['sale_price'] ? esc_html( $p['sale_price'] . ' SAR' ) : '—'; ?></td>
								<td>
									<?php if ( $wc_id ) : ?>
										<a href="<?php echo esc_url( get_edit_post_link( $wc_id ) ); ?>" style="color:#059669; font-weight:700;">
											<?php echo esc_html( sprintf( 'موجود (#%d)', $wc_id ) ); ?>
										</a>
									<?php else : ?>
										<span style="color:#d97706;"><?php esc_html_e( 'بانتظار الاستيراد', 'sonix-importer' ); ?></span>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
