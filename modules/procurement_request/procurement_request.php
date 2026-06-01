<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: Procurement Request Management
Description: Purchase Request workflow module bridging approved PPMP to Purchase Request, RFQ, and procurement process (RA 9184 - SVP Flow).
Version: 1.0.0
Requires at least: 3.3.0
Author: Raffy Pacate
*/

define('PR_MODULE_NAME', 'procurement_request');
define('PR_MODULE_PATH', __DIR__ . '/');
define('PR_ASSETS_PATH', module_dir_url(PR_MODULE_NAME, 'assets/'));
define('PR_MODULE_DB_VERSION', 200);
define('PR_MODULE_DB_OPTION', 'procurement_request_db_version');

/**
 * Register activation hook
 * ERP reads Version: 1.0.0 → converts to 100 → runs install/100.php
 */
register_activation_hook(PR_MODULE_NAME, 'pr_module_activation_hook');

function pr_module_activation_hook()
{
    pr_module_run_pending_upgrades();
}

register_language_files(PR_MODULE_NAME, [PR_MODULE_NAME]);

// ─── PR Workflow Stages ───────────────────────────────────────────
define('PR_STAGE_DRAFT',          1);   // End User creating / editing
define('PR_STAGE_SUBMITTED',      2);   // Submitted — awaiting Dept Head
define('PR_STAGE_DEPT_HEAD',      3);   // Dept Head reviewing
define('PR_STAGE_BAC_REVIEW',     4);   // BAC Secretariat reviewing
define('PR_STAGE_COMPLETED',      5);   // BAC assigned PR number — Phase 1 complete
define('PR_STAGE_RFQ_PREP',       6);   // RFQ creation, PhilGEPS posting, RFQ serving
define('PR_STAGE_CANVASS',        7);   // Procurement buyer canvass, supplier consultation
define('PR_STAGE_EVALUATION',     8);   // Quotation opening, abstract preparation
define('PR_STAGE_AWARD_SIGN',     9);   // Award tagging, signing chain
define('PR_STAGE_PURCHASE_ORDER', 10);  // Purchase order preparation and approval
define('PR_STAGE_BUDGET',         11);  // Budget office ORS / BUR
define('PR_STAGE_ACCOUNTING',     12);  // Accounting or FMS review
define('PR_STAGE_AUDIT_ADMIN',    13);  // Internal audit, VP admin
define('PR_STAGE_DELIVERY',       14);  // Goods acceptance and inventory
define('PR_STAGE_PAYMENT',        15);  // Cashier preparation of payment
define('PR_STAGE_PROCESS_DONE',   16);  // All workflow steps complete

// ─── PR Status Constants ──────────────────────────────────────────
define('PR_STATUS_PENDING',  'pending');
define('PR_STATUS_APPROVED', 'approved');
define('PR_STATUS_RETURNED', 'returned');
define('PR_STATUS_REJECTED', 'rejected');

// ─── ABC Thresholds (defaults; overridable via pr_settings table) ─
define('PR_ABC_REIMBURSEMENT', 1000);
define('PR_ABC_PHILGEPS',      200000);
define('PR_ABC_BUDGET_SPLIT',  50000);

// ─── Hooks ────────────────────────────────────────────────────────
hooks()->add_action('admin_init',       'pr_module_init_menu_items');
hooks()->add_action('admin_init',       'pr_module_register_permissions');
hooks()->add_action('admin_init',       'pr_module_run_pending_upgrades');
hooks()->add_action('admin_init',       'pr_module_refresh_incomplete_routes_after_buyer_priority_fix');
hooks()->add_action('admin_init',       'pr_module_send_twg_review_reminders');
hooks()->add_action('admin_init',       'pr_module_send_philgeps_deadline_reminders');
hooks()->add_action('app_admin_head',   'pr_module_add_head_components');
hooks()->add_action('app_admin_footer', 'pr_module_add_footer_components');
hooks()->add_action('app_admin_footer', 'pr_module_render_end_user_delegation_modal');
hooks()->add_filter('admin_area_auto_loaded_vars', 'pr_module_register_end_user_delegation_vars');

function pr_module_run_pending_upgrades()
{
    $installed_version = (int) get_option(PR_MODULE_DB_OPTION);
    $upgrade_versions = [100, 110, 120, 130, 140, 150, 160, 170, 180, 190, 200];

    foreach ($upgrade_versions as $version) {
        if ($installed_version >= $version) {
            continue;
        }

        $upgrade_file = __DIR__ . '/install/' . $version . '.php';
        if (!file_exists($upgrade_file)) {
            continue;
        }

        $CI = &get_instance();
        require($upgrade_file);

        if (get_option(PR_MODULE_DB_OPTION) === false || get_option(PR_MODULE_DB_OPTION) === null) {
            add_option(PR_MODULE_DB_OPTION, (string) $version);
        } else {
            update_option(PR_MODULE_DB_OPTION, (string) $version);
        }

        $installed_version = $version;
    }
}

function pr_module_refresh_incomplete_routes_after_buyer_priority_fix()
{
    $option_name = 'pr_buyer_priority_route_refresh_done';
    if ((string) get_option($option_name) === '1') {
        return;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');

    // One-time snapshot refresh so unfinished PRs adopt the corrected Procurement Office buyer priority.
    $CI->pr_model->hierarchy_bridge_refresh_all_incomplete_pr_route_assignments();

    if (get_option($option_name) === false || get_option($option_name) === null) {
        add_option($option_name, '1');
    } else {
        update_option($option_name, '1');
    }
}

function pr_module_register_permissions()
{
    $capabilities = [];
    $capabilities['capabilities'] = [
        'view'    => _l('pr_permission_view'),
        'create'  => _l('pr_permission_create'),
        'edit'    => _l('pr_permission_edit'),
        'delete'  => _l('pr_permission_delete'),
        'approve' => _l('pr_permission_approve'),
    ];
    register_staff_capabilities('procurement_request', $capabilities, _l('pr_module_name'));
}

function pr_module_send_twg_review_reminders()
{
    if (!is_staff_logged_in()) {
        return;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
    $CI->pr_model->send_daily_twg_review_reminders();
}

function pr_module_send_philgeps_deadline_reminders()
{
    if (!is_staff_logged_in()) {
        return;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
    $CI->pr_model->send_daily_philgeps_deadline_reminders();
}

function pr_module_register_end_user_delegation_vars($vars)
{
    if (!is_staff_logged_in()) {
        return $vars;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
    $notice = $CI->pr_model->get_end_user_delegation_notice((int) get_staff_user_id());

    $vars['pr_end_user_delegation_notice'] = $notice;

    return $vars;
}

function pr_module_init_menu_items()
{
    $CI = &get_instance();
    $pending_pr_unread = 0;
    $owned_pr_count = 0;
    $process_queue_states = [];
    $staff_id = (int) get_staff_user_id();

    if ($staff_id > 0) {
        $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $pending_pr_unread = (int) $CI->pr_model->get_pr_unread_pending_count($staff_id);
        $owned_pr_count = (int) $CI->pr_model->count_owned_requests($staff_id);
        $process_queue_states = (array) $CI->pr_model->get_process_queue_state_map($staff_id);
    }

    $twg_review_state = $process_queue_states['twg_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $twg_abstract_state = $process_queue_states['twg_abstract_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $dv_state = $process_queue_states['dv_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $bur_state = $process_queue_states['bur_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $ors_state = $process_queue_states['ors_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $iar_state = $process_queue_states['iar_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];
    $ris_state = $process_queue_states['ris_review'] ?? ['pending_count' => 0, 'is_new' => false, 'can_access' => false];

    $twg_process_visible = !empty($twg_review_state['can_access']) || !empty($twg_abstract_state['can_access']);
    $accounting_process_visible = !empty($dv_state['can_access']);
    $budget_process_visible = !empty($bur_state['can_access']) || !empty($ors_state['can_access']);
    $property_process_visible = !empty($iar_state['can_access']) || !empty($ris_state['can_access']);

    if ($twg_process_visible) {
        $CI->app_menu->add_sidebar_menu_item('pr-twg-process-menu', [
            'slug'     => 'procurement_request_twg_process',
            'name'     => _l('pr_twg_process'),
            'icon'     => 'fa fa-balance-scale',
            'position' => 30,
            'badge'    => (!empty($twg_review_state['is_new']) || !empty($twg_abstract_state['is_new'])) ? [
                'value' => ' ',
                'color' => '#ff3b30',
            ] : [],
        ]);

        if (!empty($twg_review_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-twg-process-menu', [
                'slug'     => 'pr-twg-process-rfq-review',
                'name'     => _l('pr_queue_rfq_review'),
                'href'     => admin_url('procurement_request/workflow/my_twg_reviews'),
                'icon'     => 'fa fa-search',
                'position' => 1,
                'badge'    => !empty($twg_review_state['is_new']) && (int) ($twg_review_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $twg_review_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }

        if (!empty($twg_abstract_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-twg-process-menu', [
                'slug'     => 'pr-twg-process-abstract-review',
                'name'     => _l('pr_queue_abstract_review'),
                'href'     => admin_url('procurement_request/purchase_request/my_twg_rfq_signatures'),
                'icon'     => 'fa fa-comments-o',
                'position' => 2,
                'badge'    => !empty($twg_abstract_state['is_new']) && (int) ($twg_abstract_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $twg_abstract_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }
    }

    if ($accounting_process_visible) {
        $CI->app_menu->add_sidebar_menu_item('pr-accounting-process-menu', [
            'slug'     => 'procurement_request_accounting_process',
            'name'     => _l('pr_accounting_process'),
            'icon'     => 'fa fa-money',
            'position' => 31,
            'badge'    => !empty($dv_state['is_new']) ? [
                'value' => ' ',
                'color' => '#ff3b30',
            ] : [],
        ]);

        if (!empty($dv_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-accounting-process-menu', [
                'slug'     => 'pr-accounting-process-dv-review',
                'name'     => _l('pr_queue_dv_review'),
                'href'     => admin_url('procurement_request/workflow/dv_actions'),
                'icon'     => 'fa fa-money',
                'position' => 1,
                'badge'    => !empty($dv_state['is_new']) && (int) ($dv_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $dv_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }
    }

    if ($budget_process_visible) {
        $CI->app_menu->add_sidebar_menu_item('pr-budget-process-menu', [
            'slug'     => 'procurement_request_budget_process',
            'name'     => _l('pr_budget_process'),
            'icon'     => 'fa fa-book',
            'position' => 32,
            'badge'    => (!empty($bur_state['is_new']) || !empty($ors_state['is_new'])) ? [
                'value' => ' ',
                'color' => '#ff3b30',
            ] : [],
        ]);

        if (!empty($bur_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-budget-process-menu', [
                'slug'     => 'pr-budget-process-bur-review',
                'name'     => _l('pr_queue_bur_review'),
                'href'     => admin_url('procurement_request/workflow/bur_actions'),
                'icon'     => 'fa fa-book',
                'position' => 1,
                'badge'    => !empty($bur_state['is_new']) && (int) ($bur_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $bur_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }

        if (!empty($ors_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-budget-process-menu', [
                'slug'     => 'pr-budget-process-ors-review',
                'name'     => _l('pr_queue_ors_review'),
                'href'     => admin_url('procurement_request/workflow/ors_actions'),
                'icon'     => 'fa fa-file-text-o',
                'position' => 2,
                'badge'    => !empty($ors_state['is_new']) && (int) ($ors_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $ors_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }
    }

    if ($property_process_visible) {
        $CI->app_menu->add_sidebar_menu_item('pr-property-process-menu', [
            'slug'     => 'procurement_request_property_process',
            'name'     => _l('pr_property_process'),
            'icon'     => 'fa fa-archive',
            'position' => 33,
            'badge'    => (!empty($iar_state['is_new']) || !empty($ris_state['is_new'])) ? [
                'value' => ' ',
                'color' => '#ff3b30',
            ] : [],
        ]);

        if (!empty($iar_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-property-process-menu', [
                'slug'     => 'pr-property-process-iar-review',
                'name'     => _l('pr_queue_iar_review'),
                'href'     => admin_url('procurement_request/workflow/iar_actions'),
                'icon'     => 'fa fa-archive',
                'position' => 1,
                'badge'    => !empty($iar_state['is_new']) && (int) ($iar_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $iar_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }

        if (!empty($ris_state['can_access'])) {
            $CI->app_menu->add_sidebar_children_item('pr-property-process-menu', [
                'slug'     => 'pr-property-process-ris-review',
                'name'     => _l('pr_queue_ris_review'),
                'href'     => admin_url('procurement_request/workflow/ris_actions'),
                'icon'     => 'fa fa-exchange',
                'position' => 2,
                'badge'    => !empty($ris_state['is_new']) && (int) ($ris_state['pending_count'] ?? 0) > 0 ? [
                    'value' => (string) (int) $ris_state['pending_count'],
                    'color' => '#ff3b30',
                ] : [],
            ]);
        }
    }

    $abs_dashboard_visible = false;
    if ($staff_id > 0 && isset($CI->pr_model) && method_exists($CI->pr_model, 'can_access_abstract_dashboard')) {
        $abs_dashboard_visible = (bool) $CI->pr_model->can_access_abstract_dashboard($staff_id);
    }

    if ($abs_dashboard_visible) {
        $CI->app_menu->add_sidebar_menu_item('pr-abstract-menu', [
            'slug'     => 'procurement_request_abstract_dashboard',
            'name'     => _l('pr_abs_menu'),
            'icon'     => 'fa fa-file-text',
            'position' => 34,
        ]);

        $CI->app_menu->add_sidebar_children_item('pr-abstract-menu', [
            'slug'     => 'pr-abstract-dashboard',
            'name'     => _l('pr_abs_dashboard'),
            'href'     => admin_url('procurement_request/purchase_request/abstract_dashboard'),
            'icon'     => 'fa fa-dashboard',
            'position' => 1,
        ]);
    }

    if (!pr_staff_has_module_access()) {
        return;
    }

    $CI->app_menu->add_sidebar_menu_item('pr-menu', [
        'slug'     => 'procurement_request',
        'name'     => _l('pr_module_name'),
        'icon'     => 'fa fa-clipboard',
        'position' => 35,
        'badge'    => $pending_pr_unread > 0 ? [
            'value' => ' ',
            'color' => '#ff3b30',
        ] : [],
    ]);

    $CI->app_menu->add_sidebar_children_item('pr-menu', [
        'slug'     => 'pr-dashboard',
        'name'     => _l('pr_dashboard'),
        'href'     => admin_url('procurement_request'),
        'icon'     => 'fa fa-dashboard',
        'position' => 1,
    ]);

    $CI->app_menu->add_sidebar_children_item('pr-menu', [
        'slug'     => 'pr-list',
        'name'     => 'All Purchase Requests',
        'href'     => admin_url('procurement_request/purchase_request'),
        'icon'     => 'fa fa-files-o',
        'position' => 2,
    ]);

    $CI->app_menu->add_sidebar_children_item('pr-menu', [
        'slug'     => 'pr-my',
        'name'     => 'My Purchase Requests',
        'href'     => admin_url('procurement_request/purchase_request/my_requests'),
        'icon'     => 'fa fa-user-circle-o',
        'position' => 3,
        'badge'    => $owned_pr_count > 0 ? [
            'value' => $owned_pr_count,
            'color' => '#28a745',
        ] : [],
    ]);

    $CI->app_menu->add_sidebar_children_item('pr-menu', [
        'slug'     => 'pr-pending',
        'name'     => 'Pending PR Approvals',
        'href'     => admin_url('procurement_request/purchase_request/pending_approvals'),
        'icon'     => 'fa fa-hourglass-half',
        'position' => 4,
        'badge'    => $pending_pr_unread > 0 ? [
            'value' => $pending_pr_unread,
            'color' => '#ff3b30',
        ] : [],
    ]);

    if (is_admin() || has_permission('procurement_request', '', 'edit')) {
        $CI->app_menu->add_sidebar_children_item('pr-menu', [
            'slug'     => 'pr-settings',
            'name'     => 'PR Workflow Settings',
            'href'     => admin_url('procurement_request/settings'),
            'icon'     => 'fa fa-sliders',
            'position' => 10,
        ]);

        $CI->app_menu->add_sidebar_children_item('pr-menu', [
            'slug'     => 'pr-hierarchy',
            'name'     => 'Staff Hierarchy',
            'href'     => admin_url('procurement_request/hierarchy'),
            'icon'     => 'fa fa-sitemap',
            'position' => 11,
        ]);
    }
}

function pr_staff_has_module_access($staff_id = null)
{
    if (is_admin()) return true;
    $staff_id = $staff_id ?: get_staff_user_id();
    if (!$staff_id) return false;
    if (pr_has_active_end_user_delegation_as_delegate((int) $staff_id)) return true;
    if (has_permission('procurement_request', '', 'view')) return true;

    $CI  = &get_instance();
    $tbl = db_prefix() . 'procurement_roles';
    if ($CI->db->table_exists($tbl)) {
        $CI->db->where('staff_id', $staff_id)->where('is_active', 1);
        if ($CI->db->count_all_results($tbl) > 0) {
            return true;
        }
    }

    $hierarchy_tbl = db_prefix() . 'pr_staff_office_assignments';
    if ($CI->db->table_exists($hierarchy_tbl)) {
        $CI->db->where('staff_id', $staff_id)->where('is_active', 1);
        if ($CI->db->count_all_results($hierarchy_tbl) > 0) {
            return true;
        }
    }

    return false;
}

function pr_has_active_end_user_delegation_as_delegate($staff_id = null)
{
    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');

    return !empty($CI->pr_model->get_end_user_delegator_ids_for_delegate($staff_id));
}

function pr_is_staff_end_user_delegate_for($delegate_staff_id, $delegator_staff_id)
{
    $delegate_staff_id = (int) $delegate_staff_id;
    $delegator_staff_id = (int) $delegator_staff_id;
    if ($delegate_staff_id <= 0 || $delegator_staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');

    return (bool) $CI->pr_model->get_active_end_user_delegation_for_pair($delegate_staff_id, $delegator_staff_id);
}

function pr_module_add_head_components()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) === 'procurement_request') {
        // Load the shared procurement.css (provides all .pm-* styles incl. #2d4a22 header)
        $proc_assets = module_dir_url('procurement', 'assets/');
        echo '<link rel="stylesheet" href="' . $proc_assets . 'css/procurement.css?v=1">';
        echo '<link rel="stylesheet" href="' . PR_ASSETS_PATH . 'css/procurement_request.css?v=' . time() . '">';
    }
}

function pr_module_add_footer_components()
{
    $CI = &get_instance();
    if ($CI->uri->segment(2) === 'procurement_request') {
        echo '<script src="' . PR_ASSETS_PATH . 'js/procurement_request.js?v=' . time() . '"></script>';
    }
}

function pr_module_render_end_user_delegation_modal()
{
    $CI = &get_instance();
    $notice = $CI->load->get_var('pr_end_user_delegation_notice');
    if (empty($notice)) {
        return;
    }

    echo $CI->load->view('procurement_request/partials/end_user_delegation_modal', ['delegation_notice' => $notice], true);
}

function pr_get_stages()
{
    return [
        PR_STAGE_DRAFT          => ['label' => 'End User (Draft / Revision)',     'class' => 'default'],
        PR_STAGE_SUBMITTED      => ['label' => 'End User (Submitted)',            'class' => 'info'],
        PR_STAGE_DEPT_HEAD      => ['label' => 'Division Head Review',            'class' => 'warning'],
        PR_STAGE_BAC_REVIEW     => ['label' => 'BAC Secretariat Review',          'class' => 'primary'],
        PR_STAGE_COMPLETED      => ['label' => 'BAC Secretariat (PR # Assigned)', 'class' => 'success'],
        PR_STAGE_RFQ_PREP       => ['label' => 'RFQ Preparation',                'class' => 'primary'],
        PR_STAGE_CANVASS        => ['label' => 'Canvassing',                     'class' => 'warning'],
        PR_STAGE_EVALUATION     => ['label' => 'Quotation & Evaluation',         'class' => 'warning'],
        PR_STAGE_AWARD_SIGN     => ['label' => 'Award & Signing',                'class' => 'info'],
        PR_STAGE_PURCHASE_ORDER => ['label' => 'Purchase Order',                 'class' => 'primary'],
        PR_STAGE_BUDGET         => ['label' => 'Budget & Finance',               'class' => 'primary'],
        PR_STAGE_ACCOUNTING     => ['label' => 'Accounting / FMS',               'class' => 'primary'],
        PR_STAGE_AUDIT_ADMIN    => ['label' => 'Audit & Administration',         'class' => 'primary'],
        PR_STAGE_DELIVERY       => ['label' => 'Goods Delivery',                 'class' => 'info'],
        PR_STAGE_PAYMENT        => ['label' => 'Payment Processing',             'class' => 'info'],
        PR_STAGE_PROCESS_DONE   => ['label' => 'Process Complete',               'class' => 'success'],
    ];
}

function pr_get_stage_label($stage)
{
    $stages = pr_get_stages();
    return isset($stages[$stage]) ? $stages[$stage]['label'] : 'Unknown';
}

function pr_get_stage_class($stage)
{
    $stages = pr_get_stages();
    return isset($stages[$stage]) ? $stages[$stage]['class'] : 'default';
}
