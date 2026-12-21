<?php
/**
 * Plugin Name: Starter Product Updater
 * Description: Обновляет товары WooCommerce (картинки, характеристики, категории) данными, спарсенными с сайтов производителей (CSV: url,name,category,images,attributes).
 * Version: 1.0.0
 * Author: Starter
 * Text Domain: starter-product-updater
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'STARTER_PU_VERSION', '1.0.0' );
define( 'STARTER_PU_DIR', plugin_dir_path( __FILE__ ) );

require_once STARTER_PU_DIR . 'includes/matcher.php';
require_once STARTER_PU_DIR . 'includes/importer.php';
require_once STARTER_PU_DIR . 'includes/admin-page.php';
