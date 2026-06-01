<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Item Catalog
Description: Shared catalog wrapper for CSE items, non-CSE items, and supporting settings used by procurement workflows.
Version: 1.0.0
Requires at least: 3.3.0
Author: Raffy Pacate
Author URI: https://www.facebook.com/underscoree
*/

define('ITEM_CATALOG_MODULE_NAME', 'item_catalog');
define('ITEM_CATALOG_ASSETS_PATH', module_dir_url(ITEM_CATALOG_MODULE_NAME, 'assets/'));

if (!defined('PURCHASE_MODULE_NAME')) {
    define('PURCHASE_MODULE_NAME', 'purchase');
}

if (!defined('PURCHASE_MODULE_ITEM_UPLOAD_FOLDER')) {
    define('PURCHASE_MODULE_ITEM_UPLOAD_FOLDER', 'modules/purchase/uploads/item_img/');
}

require_once(__DIR__ . '/../purchase/helpers/purchase_helper.php');

register_activation_hook(ITEM_CATALOG_MODULE_NAME, 'item_catalog_module_activation_hook');
register_language_files(ITEM_CATALOG_MODULE_NAME, [ITEM_CATALOG_MODULE_NAME]);

hooks()->add_action('admin_init', 'item_catalog_module_init_menu_items');
hooks()->add_action('app_admin_head', 'item_catalog_module_add_head_components');
hooks()->add_action('app_admin_footer', 'item_catalog_module_add_footer_components');

function item_catalog_module_activation_hook()
{
    require_once(__DIR__ . '/install.php');
}

function item_catalog_module_init_menu_items()
{
    $CI = &get_instance();

    $can_access_cse_items = is_admin() || has_permission('purchase_items', '', 'view');
    $can_access_non_cse_items = false;
    $can_access_settings = is_admin();

    if (is_admin()) {
        $can_access_non_cse_items = true;
    } else {
        $staff_id = (int) get_staff_user_id();
        if ($staff_id > 0) {
            if (has_permission('purchase_vendor_items', '', 'view')) {
                $can_access_non_cse_items = true;
            } else {
                $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
                $can_access_non_cse_items = $CI->pr_model->has_role($staff_id, 'procurement_buyer');
            }
        }
    }

    if (!$can_access_cse_items && !$can_access_non_cse_items && !$can_access_settings) {
        return;
    }

    $CI->app_menu->add_sidebar_menu_item('item-catalog-menu', [
        'collapse' => true,
        'slug'     => 'item-catalog',
        'name'     => _l('item_catalog_module'),
        'icon'     => 'fa fa-list-alt',
        'position' => 31,
    ]);

    if ($can_access_cse_items) {
        $CI->app_menu->add_sidebar_children_item('item-catalog-menu', [
            'slug'     => 'item-catalog-cse-items',
            'name'     => _l('item_catalog_cse_items'),
            'href'     => admin_url('item_catalog/cse_items'),
            'position' => 5,
        ]);
    }

    if ($can_access_non_cse_items) {
        $CI->app_menu->add_sidebar_children_item('item-catalog-menu', [
            'slug'     => 'item-catalog-non-cse-items',
            'name'     => _l('item_catalog_non_cse_items'),
            'href'     => admin_url('item_catalog/non_cse_items'),
            'position' => 10,
        ]);
    }

    if ($can_access_settings) {
        $CI->app_menu->add_sidebar_children_item('item-catalog-menu', [
            'slug'     => 'item-catalog-settings',
            'name'     => _l('item_catalog_settings'),
            'href'     => admin_url('item_catalog/settings'),
            'position' => 15,
        ]);
    }
}

function item_catalog_module_add_head_components()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) !== 'item_catalog') {
        return;
    }

    echo '<link rel="stylesheet" href="' . module_dir_url('procurement', 'assets/css/procurement.css') . '?v=' . time() . '">';
    echo '<link rel="stylesheet" href="' . ITEM_CATALOG_ASSETS_PATH . 'css/item_catalog.css?v=' . time() . '">';

    if ($CI->uri->segment(3) === 'cse_items') {
        echo '<link rel="stylesheet" href="' . module_dir_url('purchase', 'assets/css/commodity_list.css') . '?v=' . time() . '">';
        echo '<link rel="stylesheet" href="' . module_dir_url('purchase', 'assets/plugins/simplelightbox/simple-lightbox.min.css') . '">';
        echo '<link rel="stylesheet" href="' . module_dir_url('purchase', 'assets/plugins/simplelightbox/masonry-layout-vanilla.min.css') . '">';
    }
}

function item_catalog_module_add_footer_components()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) !== 'item_catalog' || $CI->uri->segment(3) !== 'cse_items') {
        return;
    }

    echo '<script src="' . module_dir_url('purchase', 'assets/plugins/simplelightbox/simple-lightbox.min.js') . '"></script>';
    echo '<script src="' . module_dir_url('purchase', 'assets/plugins/simplelightbox/simple-lightbox.jquery.min.js') . '"></script>';
    echo '<script src="' . module_dir_url('purchase', 'assets/plugins/simplelightbox/masonry-layout-vanilla.min.js') . '"></script>';
}
