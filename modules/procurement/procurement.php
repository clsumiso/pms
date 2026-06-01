<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Procurement Management
Description: Philippine Government Procurement Flow Module (PPMP/Supplemental PPMP) for monitoring procurement requests with multi-stage approval workflow.
Version: 1.0.0
Requires at least: 3.3.0
Author: Raffy Pacate
Author URI: https://facebok.com/underscoree
*/

define('PROCUREMENT_MODULE_NAME', 'procurement');
define('PROCUREMENT_MODULE_PATH', __DIR__ . '/');
define('PROCUREMENT_ASSETS_PATH', module_dir_url(PROCUREMENT_MODULE_NAME, 'assets/'));

/**
 * Register activation hook
 * ERP reads Version: 1.0.0 from the header above, converts it to 100,
 * then runs install/100.php automatically during module activation/upgrade.
 */
register_activation_hook(PROCUREMENT_MODULE_NAME, 'procurement_module_activation_hook');

function procurement_module_activation_hook()
{
    $CI = &get_instance();
    require(__DIR__ . '/install/100.php');
}

/**
 * Register language files
 */
register_language_files(PROCUREMENT_MODULE_NAME, [PROCUREMENT_MODULE_NAME]);

// Procurement stages
define('PPMP_STAGE_DRAFT', 1);
define('PPMP_STAGE_ENDUSER_SIGNED', 2);
define('PPMP_STAGE_DEPT_HEAD', 3);
define('PPMP_STAGE_BAC_SECRETARIAT', 4);
define('PPMP_STAGE_FUND_VERIFICATION', 5);
define('PPMP_STAGE_FMS', 6);
define('PPMP_STAGE_VP_RECOMMENDING', 7);
define('PPMP_STAGE_BAC_FINAL', 8);
define('PPMP_STAGE_PRESIDENT', 9);
define('PPMP_STAGE_BAC_RECORDING', 10);
define('PPMP_STAGE_COMPLETED', 11);

// PPMP Types
define('PPMP_TYPE_COMMON', 'common');
define('PPMP_TYPE_SUPPLEMENTAL', 'supplemental');
define('PPMP_TYPE_SPECIAL', PPMP_TYPE_SUPPLEMENTAL);

// Approval statuses
define('PPMP_STATUS_PENDING', 'pending');
define('PPMP_STATUS_APPROVED', 'approved');
define('PPMP_STATUS_RETURNED', 'returned');
define('PPMP_STATUS_REJECTED', 'rejected');

hooks()->add_action('admin_init', 'procurement_module_init_menu_items');
hooks()->add_action('admin_init', 'procurement_module_register_permissions');
hooks()->add_action('admin_init', 'procurement_module_retire_bac_recording_stage');
hooks()->add_action('app_admin_head', 'procurement_module_add_head_components');
hooks()->add_action('app_admin_footer', 'procurement_module_add_footer_components');
hooks()->add_action('app_admin_footer', 'procurement_module_add_dashboard_widget_js');
hooks()->add_filter('get_dashboard_widgets', 'procurement_add_dashboard_widget');

/**
 * Register permissions for the procurement module
 */
function procurement_module_register_permissions()
{
    $capabilities = [];

    $capabilities['capabilities'] = [
        'view'   => _l('procurement_permission_view'),
        'create' => _l('procurement_permission_create'),
        'edit'   => _l('procurement_permission_edit'),
        'delete' => _l('procurement_permission_delete'),
    ];

    register_staff_capabilities('procurement', $capabilities, _l('procurement_module'));
}

function procurement_module_retire_bac_recording_stage()
{
    $option_name = 'procurement_bac_recording_stage_retired';
    if ((string) get_option($option_name) === '1') {
        return;
    }

    $CI = &get_instance();
    $table = db_prefix() . 'procurement_ppmp';
    if (!$CI->db->table_exists($table)) {
        return;
    }

    $CI->db->query(
        "UPDATE `{$table}`
         SET `current_stage` = " . (int) PPMP_STAGE_COMPLETED . ",
             `overall_status` = " . $CI->db->escape(PPMP_STATUS_APPROVED) . ",
             `completed_at` = IFNULL(`completed_at`, NOW())
         WHERE `current_stage` = " . (int) PPMP_STAGE_BAC_RECORDING . "
           AND `overall_status` != " . $CI->db->escape(PPMP_STATUS_REJECTED)
    );

    if (get_option($option_name) === false || get_option($option_name) === null) {
        add_option($option_name, '1');
    } else {
        update_option($option_name, '1');
    }
}

/**
 * Initialize menu items for the procurement module
 */
function procurement_module_init_menu_items()
{
    $CI = &get_instance();
    $pending_ppmp_unread = 0;
    $owned_ppmp_count = 0;

    if (get_staff_user_id()) {
        $CI->load->model('procurement/procurement_model', 'procurement_model');
        $staff_id = (int) get_staff_user_id();
        $pending_ppmp_unread = (int) $CI->procurement_model->get_ppmp_unread_pending_count($staff_id);
        $owned_ppmp_count = (int) $CI->procurement_model->count_owned_ppmp($staff_id);
    }

    if (has_permission('procurement', '', 'view') || is_admin() || procurement_staff_has_module_access()) {
        $CI->app_menu->add_sidebar_menu_item('procurement-menu', [
            'slug'     => 'procurement',
            'name'     => _l('procurement_module'),
            'icon'     => 'fa fa-sitemap',
            'position' => 30,
            'badge'    => $pending_ppmp_unread > 0 ? [
                'value' => ' ',
                'color' => '#ff3b30',
            ] : [],
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-dashboard',
            'name'     => _l('procurement_dashboard'),
            'href'     => admin_url('procurement'),
            'icon'     => 'fa fa-dashboard',
            'position' => 1,
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-ppmp',
            'name'     => 'PPMP Requests',
            'href'     => admin_url('procurement/ppmp'),
            'icon'     => 'fa fa-file-text-o',
            'position' => 2,
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-annual-plan',
            'name'     => 'Annual Procurement Plan',
            'href'     => admin_url('procurement/annual_plan'),
            'icon'     => 'fa fa-calendar',
            'position' => 3,
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-my-ppmp',
            'name'     => 'My PPMP Requests',
            'href'     => admin_url('procurement/ppmp/my_requests'),
            'icon'     => 'fa fa-user-circle-o',
            'position' => 4,
            'badge'    => $owned_ppmp_count > 0 ? [
                'value' => $owned_ppmp_count,
                'color' => '#28a745',
            ] : [],
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-ppmp-pr',
            'name'     => 'PPMP to Purchase Requests',
            'href'     => admin_url('procurement/ppmp/ppmp_pr'),
            'icon'     => 'fa fa-exchange',
            'position' => 5,
        ]);

        $CI->app_menu->add_sidebar_children_item('procurement-menu', [
            'slug'     => 'procurement-pending',
            'name'     => 'Pending PPMP Approvals',
            'href'     => admin_url('procurement/ppmp/pending_approvals'),
            'icon'     => 'fa fa-hourglass-half',
            'position' => 6,
            'badge'    => $pending_ppmp_unread > 0 ? [
                'value' => $pending_ppmp_unread,
                'color' => '#ff3b30',
            ] : [],
        ]);

        if (is_admin() || has_permission('procurement', '', 'edit')) {
            $CI->app_menu->add_sidebar_children_item('procurement-menu', [
                'slug'     => 'procurement-roles',
                'name'     => 'Role Assignments',
                'href'     => admin_url('procurement/settings/roles'),
                'icon'     => 'fa fa-users',
                'position' => 10,
            ]);

            $CI->app_menu->add_sidebar_children_item('procurement-menu', [
                'slug'     => 'procurement-settings',
                'name'     => 'Procurement Settings',
                'href'     => admin_url('procurement/settings'),
                'icon'     => 'fa fa-cog',
                'position' => 11,
            ]);
        }
    }
}

function procurement_staff_has_module_access($staff_id = null)
{
    $CI = &get_instance();
    $staff_id = $staff_id ?: get_staff_user_id();

    if (!$staff_id || is_admin()) {
        return true;
    }

    if (function_exists('pr_has_active_end_user_delegation_as_delegate') && pr_has_active_end_user_delegation_as_delegate((int) $staff_id)) {
        return true;
    }

    $table = db_prefix() . 'procurement_roles';
    if (!$CI->db->table_exists($table)) {
        return false;
    }

    $CI->db->where('staff_id', $staff_id);
    $CI->db->where('is_active', 1);
    $roles = $CI->db->get($table)->result_array();

    foreach ($roles as $role) {
        $permissions = [];
        if (isset($role['permissions']) && $role['permissions']) {
            $decoded = json_decode($role['permissions'], true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $permissions = $decoded;
            }
        }

        if (empty($permissions)) {
            $permissions = function_exists('procurement_default_role_capabilities')
                ? procurement_default_role_capabilities($role['role_type'])
                : ['view_own'];
        }

        if (array_intersect($permissions, ['view', 'view_own', 'create', 'approve', 'create_pr'])) {
            return true;
        }
    }

    return false;
}

function procurement_add_dashboard_widget($widgets)
{
    if (has_permission('procurement', '', 'view') || is_admin() || procurement_staff_has_module_access()) {
        $widgets[] = [
            'path'      => 'procurement/procurement_widget',
            'container' => 'top-12',
        ];
    }

    return $widgets;
}

/**
 * Add CSS to admin head
 */
function procurement_module_add_head_components()
{
    $CI = &get_instance();

    echo '<style>
        .menu-item-procurement-menu > a .badge,
        .menu-item-pr-menu > a .badge {
            width: 10px;
            min-width: 10px;
            height: 10px;
            padding: 0;
            border-radius: 999px;
            font-size: 0;
            line-height: 0;
            box-shadow: 0 0 0 2px rgba(255, 59, 48, 0.18);
        }
    </style>';

    if ($CI->uri->segment(2) === 'procurement' || $CI->uri->segment(3) === 'procurement') {
        echo '<link rel="stylesheet" href="' . PROCUREMENT_ASSETS_PATH . 'css/procurement.css?v=' . time() . '">';
    }
}

/**
 * Add JS to admin footer
 */
function procurement_module_add_footer_components()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) === 'procurement' || $CI->uri->segment(3) === 'procurement') {
        echo '<script src="' . PROCUREMENT_ASSETS_PATH . 'js/procurement.js?v=' . time() . '"></script>';
    }
}

function procurement_module_add_dashboard_widget_js()
{
    $CI = &get_instance();
    $segment1 = $CI->uri->segment(1);
    $segment2 = $CI->uri->segment(2);
    $on_dashboard = $segment1 === 'admin' && ($segment2 === '' || $segment2 === null || $segment2 === 'dashboard');

    if ($on_dashboard && (has_permission('procurement', '', 'view') || is_admin() || procurement_staff_has_module_access())) {
        echo $CI->load->view('procurement/procurement_widget_js', [], true);
    }
}

/**
 * Get all procurement stages
 */
function procurement_get_stages()
{
    return [
        PPMP_STAGE_DRAFT            => _l('procurement_stage_draft'),
        PPMP_STAGE_ENDUSER_SIGNED   => _l('procurement_stage_enduser_signed'),
        PPMP_STAGE_DEPT_HEAD        => _l('procurement_stage_dept_head'),
        PPMP_STAGE_BAC_SECRETARIAT  => _l('procurement_stage_bac_secretariat'),
        PPMP_STAGE_FUND_VERIFICATION => _l('procurement_stage_fund_verification'),
        PPMP_STAGE_FMS              => _l('procurement_stage_fms'),
        PPMP_STAGE_VP_RECOMMENDING  => _l('procurement_stage_vp_recommending'),
        PPMP_STAGE_BAC_FINAL        => _l('procurement_stage_bac_final'),
        PPMP_STAGE_PRESIDENT        => _l('procurement_stage_president'),
        PPMP_STAGE_BAC_RECORDING    => _l('procurement_stage_bac_recording'),
        PPMP_STAGE_COMPLETED        => _l('procurement_stage_completed'),
    ];
}

function procurement_ppmp_stage_enabled($stage_id)
{
    $stage_id = (int) $stage_id;
    if (!in_array($stage_id, [PPMP_STAGE_VP_RECOMMENDING, PPMP_STAGE_PRESIDENT], true)) {
        return true;
    }

    $CI = &get_instance();
    if (!isset($CI->procurement_model) || !is_object($CI->procurement_model)) {
        $CI->load->model('procurement/procurement_model', 'procurement_model');
    }

    $setting_map = [
        PPMP_STAGE_VP_RECOMMENDING => 'procurement_enable_vp_recommendation',
        PPMP_STAGE_PRESIDENT       => 'procurement_enable_president_approval',
    ];

    return $CI->procurement_model->get_setting($setting_map[$stage_id], '1') === '1';
}

function procurement_get_active_workflow_stage_ids()
{
    $stages = [
        PPMP_STAGE_ENDUSER_SIGNED,
        PPMP_STAGE_DEPT_HEAD,
        PPMP_STAGE_BAC_SECRETARIAT,
        PPMP_STAGE_FUND_VERIFICATION,
        PPMP_STAGE_FMS,
        PPMP_STAGE_VP_RECOMMENDING,
        PPMP_STAGE_PRESIDENT,
        PPMP_STAGE_COMPLETED,
    ];

    return array_values(array_filter($stages, function ($stage_id) {
        return procurement_ppmp_stage_enabled((int) $stage_id);
    }));
}

/**
 * Controls whether a workflow stage should appear in end-user-facing progress lists and trackers.
 * Comment added so admins can adjust this visibility rule later without changing workflow routing.
 */
function procurement_ppmp_stage_visible_in_progress($stage_id)
{
    $stage_id = (int) $stage_id;
    if (!procurement_ppmp_stage_enabled($stage_id)) {
        return false;
    }

    if (in_array($stage_id, [(int) PPMP_STAGE_BAC_FINAL, (int) PPMP_STAGE_BAC_RECORDING], true)) {
        return false;
    }

    return true;
}

/**
 * Get stage label
 */
function procurement_get_stage_label($stage_id)
{
    $stages = procurement_get_stages();
    return isset($stages[$stage_id]) ? $stages[$stage_id] : 'Unknown';
}

/**
 * Get stage bootstrap class
 */
function procurement_get_stage_class($stage_id)
{
    $classes = [
        PPMP_STAGE_DRAFT            => 'default',
        PPMP_STAGE_ENDUSER_SIGNED   => 'info',
        PPMP_STAGE_DEPT_HEAD        => 'warning',
        PPMP_STAGE_BAC_SECRETARIAT  => 'primary',
        PPMP_STAGE_FUND_VERIFICATION => 'warning',
        PPMP_STAGE_FMS              => 'info',
        PPMP_STAGE_VP_RECOMMENDING  => 'warning',
        PPMP_STAGE_BAC_FINAL        => 'primary',
        PPMP_STAGE_PRESIDENT        => 'danger',
        PPMP_STAGE_BAC_RECORDING    => 'primary',
        PPMP_STAGE_COMPLETED        => 'success',
    ];
    return isset($classes[$stage_id]) ? $classes[$stage_id] : 'default';
}
