<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Purchase Order Process
Description: Dedicated Purchase Order processing workspace for procurement-request sourced transactions.
Version: 1.0.0
Requires at least: 3.3.0
Author: Raffy Pacate
*/

defined('PURCHASE_ORDER_PROCESS_MODULE_NAME') or define('PURCHASE_ORDER_PROCESS_MODULE_NAME', 'purchase_order');
defined('PURCHASE_ORDER_PROCESS_MODULE_PATH') or define('PURCHASE_ORDER_PROCESS_MODULE_PATH', __DIR__ . '/');

$CI = &get_instance();
$CI->load->helper(PURCHASE_ORDER_PROCESS_MODULE_NAME . '/purchase_order');

register_activation_hook(PURCHASE_ORDER_PROCESS_MODULE_NAME, function () {
    require __DIR__ . '/install.php';
});

hooks()->add_action('admin_init', 'purchase_order_module_run_install');
hooks()->add_action('admin_init', 'purchase_order_module_init_menu_items');
register_language_files(PURCHASE_ORDER_PROCESS_MODULE_NAME, [PURCHASE_ORDER_PROCESS_MODULE_NAME]);

/**
 * Ensures the module-owned tables exist when the module files are present in the workspace.
 */
function purchase_order_module_run_install()
{
    require __DIR__ . '/install.php';
}

/**
 * Registers the Purchase Order sidebar menu for admins and delegated staff.
 */
function purchase_order_module_init_menu_items()
{
    $CI = &get_instance();

    $can_module_access = purchase_order_staff_has_access();
    $can_monitoring_access = purchase_order_staff_can_access_monitoring();

    if (!$can_module_access && !$can_monitoring_access) {
        return;
    }

    $CI->app_menu->add_sidebar_menu_item('purchase-order-process-menu', [
        'slug'     => 'purchase_order',
        'name'     => 'Purchase Order',
        'icon'     => 'fa fa-shopping-bag',
        'position' => 32,
    ]);

    if ($can_module_access) {
        $CI->app_menu->add_sidebar_children_item('purchase-order-process-menu', [
            'slug'     => 'purchase-order-dashboard',
            'name'     => 'PO Dashboard',
            'href'     => admin_url('purchase_order'),
            'icon'     => 'fa fa-dashboard',
            'position' => 1,
        ]);

        $CI->app_menu->add_sidebar_children_item('purchase-order-process-menu', [
            'slug'     => 'purchase-order-pending',
            'name'     => 'Pending PR to PO',
            'href'     => admin_url('purchase_order/pending'),
            'icon'     => 'fa fa-clock-o',
            'position' => 2,
        ]);

        $CI->app_menu->add_sidebar_children_item('purchase-order-process-menu', [
            'slug'     => 'purchase-order-all',
            'name'     => 'All Purchase Order',
            'href'     => admin_url('purchase_order/all'),
            'icon'     => 'fa fa-files-o',
            'position' => 3,
        ]);

        if (is_admin()) {
            $CI->app_menu->add_sidebar_children_item('purchase-order-process-menu', [
                'slug'     => 'purchase-order-settings',
                'name'     => 'PO Settings',
                'href'     => admin_url('purchase_order/settings'),
                'icon'     => 'fa fa-sliders',
                'position' => 4,
            ]);
        }
    }

    if ($can_monitoring_access) {
        $CI->app_menu->add_sidebar_children_item('purchase-order-process-menu', [
            'slug'     => 'purchase-order-monitoring',
            'name'     => _l('purchase_order_monitoring_menu'),
            'href'     => admin_url('purchase_order/monitoring'),
            'icon'     => 'fa fa-line-chart',
            'position' => 5,
        ]);
    }
}
