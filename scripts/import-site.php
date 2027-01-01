<?php
/**
 * Seed pages, menus, WooCommerce settings and catalog products.
 * Run with: wp eval-file scripts/import-site.php
 */

if (!defined('ABSPATH')) {
    fwrite(STDERR, "Pokrenite preko WP-CLI.\n");
    exit(1);
}

$root = dirname(__DIR__);
$catalog = json_decode(file_get_contents($root . '/data/products.json'), true);
if (!$catalog || empty($catalog['products'])) {
    WP_CLI::error('Nedostaje data/products.json');
}

update_option('blogname', 'MATRIX PRINT DOO');
update_option('blogdescription', 'Reklamni i promotivni materijal');
update_option('WPLANG', 'sr_RS');
update_option('timezone_string', 'Europe/Belgrade');
update_option('date_format', 'j. n. Y.');
update_option('time_format', 'H:i');
update_option('start_of_week', 1);

if (class_exists('WooCommerce')) {
    update_option('woocommerce_currency', 'EUR');
    update_option('woocommerce_currency_pos', 'right_space');
    update_option('woocommerce_price_thousand_sep', '.');
    update_option('woocommerce_price_decimal_sep', ',');
    update_option('woocommerce_price_num_decimals', '2');
    update_option('woocommerce_default_country', 'RS');
    update_option('woocommerce_calc_taxes', 'no');
    update_option('woocommerce_onboarding_profile', ['skipped' => true]);
    update_option('woocommerce_task_list_hidden', 'yes');
    update_option('woocommerce_coming_soon', 'no');
    update_option('woocommerce_store_pages_only', 'no');
    update_option('woocommerce_demo_store', 'no');
}

function matrixprint_upsert_page($slug, $title, $content) {
    $existing = get_page_by_path($slug);
    $data = [
        'post_title'   => $title,
        'post_name'    => $slug,
        'post_content' => $content,
        'post_status'  => 'publish',
        'post_type'    => 'page',
    ];
    if ($existing) {
        $data['ID'] = $existing->ID;
        return wp_update_post($data, true);
    }
    return wp_insert_post($data, true);
}

$home_id = matrixprint_upsert_page(
    'pocetna',
    'Početna',
    "<!-- wp:paragraph -->\n<p>Dobrodošli u prodavnicu reklamnog i promotivnog materijala firme MATRIX PRINT DOO.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Početni asortiman preuzet je iz javnog kataloga dobavljača <a href=\"https://smesko.rs\">smesko.rs</a>. Cene su prikazane kako su navedene u tom katalogu, u evrima.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p><a href=\"/prodavnica/\">Pogledajte prodavnicu</a></p>\n<!-- /wp:paragraph -->"
);

$about_id = matrixprint_upsert_page(
    'o-nama',
    'O nama',
    "<!-- wp:paragraph -->\n<p>MATRIX PRINT DOO priprema WooCommerce prodavnicu za reklamni i promotivni materijal.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Proizvodi će se snabdevati iz kataloga dobavljača Smeško: <a href=\"https://smesko.rs\">https://smesko.rs</a>.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Pravni podaci firme (adresa, PIB, matični broj) nisu uneti jer nisu navedeni u briefu. Biće dopunjeni kada budu dostavljeni.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Klijentska tema još nije postavljena. Sajt trenutno koristi Storefront temu da bi kasnije mogao da primi dostavljenu temu.</p>\n<!-- /wp:paragraph -->"
);

$contact_id = matrixprint_upsert_page(
    'kontakt',
    'Kontakt',
    "<!-- wp:paragraph -->\n<p>Kontakt podaci firme MATRIX PRINT DOO — telefon, adresa, PIB i e-mail — nisu navedeni u briefu i zato nisu uneti na sajt.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:paragraph -->\n<p>Ova stranica je spremna za dopunu kada podaci budu dostavljeni.</p>\n<!-- /wp:paragraph -->"
);

$shop_id = 0;
if (function_exists('wc_get_page_id')) {
    $shop_id = wc_get_page_id('shop');
    if ($shop_id > 0) {
        wp_update_post([
            'ID'         => $shop_id,
            'post_title' => 'Prodavnica',
            'post_name'  => 'prodavnica',
        ]);
    }
    foreach (['cart' => 'Korpa', 'checkout' => 'Plaćanje', 'myaccount' => 'Moj nalog'] as $key => $title) {
        $pid = wc_get_page_id($key);
        if ($pid > 0) {
            wp_update_post(['ID' => $pid, 'post_title' => $title]);
        }
    }
}

update_option('show_on_front', 'page');
update_option('page_on_front', (int) $home_id);
if ($shop_id > 0) {
    update_option('woocommerce_shop_page_id', $shop_id);
}

$menu_name = 'Glavni meni';
$menu = wp_get_nav_menu_object($menu_name);
if (!$menu) {
    $menu_id = wp_create_nav_menu($menu_name);
} else {
    $menu_id = (int) $menu->term_id;
    $items = wp_get_nav_menu_items($menu_id);
    if ($items) {
        foreach ($items as $item) {
            wp_delete_post($item->ID, true);
        }
    }
}

$menu_items = [
    ['title' => 'Početna', 'object_id' => (int) $home_id],
    ['title' => 'Prodavnica', 'object_id' => (int) $shop_id],
    ['title' => 'O nama', 'object_id' => (int) $about_id],
    ['title' => 'Kontakt', 'object_id' => (int) $contact_id],
];
foreach ($menu_items as $item) {
    if ($item['object_id'] > 0) {
        wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title'     => $item['title'],
            'menu-item-object'    => 'page',
            'menu-item-object-id' => $item['object_id'],
            'menu-item-type'      => 'post_type',
            'menu-item-status'    => 'publish',
        ]);
    }
}

$locations = get_theme_mod('nav_menu_locations');
if (!is_array($locations)) {
    $locations = [];
}
$locations['primary'] = $menu_id;
$locations['handheld'] = $menu_id;
set_theme_mod('nav_menu_locations', $locations);

if (!class_exists('WooCommerce')) {
    WP_CLI::warning('WooCommerce nije aktivan; proizvodi nisu uvezeni.');
    return;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

foreach ($catalog['products'] as $product) {
    $existing_id = wc_get_product_id_by_sku($product['sku']);
    $wc_product = $existing_id ? wc_get_product($existing_id) : new WC_Product_Simple();
    $wc_product->set_name($product['name']);
    $wc_product->set_sku($product['sku']);
    $wc_product->set_regular_price($product['price']);
    $wc_product->set_short_description($product['short_description']);
    $wc_product->set_description($product['description']);
    $wc_product->set_status('publish');
    $wc_product->set_catalog_visibility('visible');
    $wc_product->set_manage_stock(false);
    $wc_product->set_stock_status('instock');

    $term = term_exists($product['category'], 'product_cat');
    if (!$term) {
        $term = wp_insert_term($product['category'], 'product_cat');
    }
    if (!is_wp_error($term)) {
        $term_id = is_array($term) ? (int) $term['term_id'] : (int) $term;
        $wc_product->set_category_ids([$term_id]);
    }

    $product_id = $wc_product->save();

    update_post_meta($product_id, '_matrixprint_source_url', esc_url_raw($product['source_url']));
    update_post_meta($product_id, '_matrixprint_image_url', esc_url_raw($product['image_url']));

    $image_path = $root . '/data/images/' . $product['image'];
    if (file_exists($image_path) && !has_post_thumbnail($product_id)) {
        $tmp = wp_tempnam($product['image']);
        copy($image_path, $tmp);
        $file_array = [
            'name'     => $product['image'],
            'tmp_name' => $tmp,
        ];
        $attachment_id = media_handle_sideload($file_array, $product_id, $product['name']);
        if (!is_wp_error($attachment_id)) {
            set_post_thumbnail($product_id, $attachment_id);
        } else {
            @unlink($tmp);
            WP_CLI::warning('Slika nije uvezena za ' . $product['name'] . ': ' . $attachment_id->get_error_message());
        }
    }

    WP_CLI::log(sprintf('%s — %s EUR', $product['name'], $product['price']));
}

$sidebars = wp_get_sidebars_widgets();
if (is_array($sidebars) && !empty($sidebars['sidebar-1'])) {
    $sidebars['sidebar-1'] = array_values(array_filter(
        $sidebars['sidebar-1'],
        static function ($widget_id) {
            return $widget_id === 'block-2' || strpos((string) $widget_id, 'block-') !== 0;
        }
    ));
    wp_set_sidebars_widgets($sidebars);
}

flush_rewrite_rules();
WP_CLI::success('Sajt MATRIX PRINT DOO je podešen.');
