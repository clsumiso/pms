<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Format currency
 */
function procurement_format_money($amount)
{
    return '₱ ' . number_format((float)$amount, 2, '.', ',');
}

/**
 * Format file size
 */
function procurement_format_filesize($bytes)
{
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576)    return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)       return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}

/**
 * Get staff full name by ID
 */
function procurement_get_staff_name($staff_id)
{
    $CI = &get_instance();
    $staff = $CI->db->select('firstname, lastname')->where('staffid', $staff_id)->get(db_prefix() . 'staff')->row();
    return $staff ? $staff->firstname . ' ' . $staff->lastname : 'Unknown';
}

/**
 * Check if current user is the PPMP owner
 */
function procurement_is_owner($ppmp)
{
    return $ppmp->staff_id == get_staff_user_id();
}

/**
 * Get role type display name
 */
function procurement_role_label($role_type)
{
    $labels = [
        'end_user'          => _l('procurement_role_end_user'),
        'dept_head'         => _l('procurement_role_dept_head'),
        'bac_secretariat'   => _l('procurement_role_bac_secretariat'),
        'fund_verification' => _l('procurement_role_fund_verification'),
        'fms'               => _l('procurement_role_fms'),
        'vp_admin'          => _l('procurement_role_vp_admin'),
        'vp_academic'       => _l('procurement_role_vp_academic'),
        'vp_business'       => _l('procurement_role_vp_business'),
        'vp_research'       => _l('procurement_role_vp_research'),
        'president'         => _l('procurement_role_president'),
    ];

    return isset($labels[$role_type]) ? $labels[$role_type] : $role_type;
}

function procurement_capability_labels()
{
    return [
        'view'      => 'View All PPMP Records',
        'view_own'  => 'View Own PPMP Records',
        'create'    => 'Create PPMP',
        'edit'      => 'Edit Draft PPMP',
        'delete'    => 'Delete Draft PPMP',
        'approve'   => 'Process Approval Actions',
        'create_pr' => 'Create Purchase Request',
    ];
}

function procurement_default_role_capabilities($role_type)
{
    $defaults = [
        'end_user'          => ['view_own', 'create', 'edit', 'delete'],
        'dept_head'         => ['view', 'approve'],
        'bac_secretariat'   => ['view', 'approve', 'create_pr'],
        'fund_verification' => ['view', 'approve'],
        'fms'               => ['view', 'approve'],
        'vp_admin'          => ['view', 'approve'],
        'vp_academic'       => ['view', 'approve'],
        'vp_business'       => ['view', 'approve'],
        'vp_research'       => ['view', 'approve'],
        'president'         => ['view', 'approve'],
    ];

    return isset($defaults[$role_type]) ? $defaults[$role_type] : ['view_own'];
}

function procurement_normalize_capabilities($capabilities, $role_type = null)
{
    if (is_string($capabilities) && $capabilities !== '') {
        $decoded = json_decode($capabilities, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            $capabilities = $decoded;
        } else {
            $capabilities = explode(',', $capabilities);
        }
    }

    if (!is_array($capabilities)) {
        $capabilities = $role_type ? procurement_default_role_capabilities($role_type) : [];
    }

    $valid = array_keys(procurement_capability_labels());
    $capabilities = array_values(array_unique(array_intersect($valid, array_filter($capabilities))));

    if (empty($capabilities) && $role_type) {
        $capabilities = procurement_default_role_capabilities($role_type);
    }

    return $capabilities;
}

function procurement_capability_badges($capabilities)
{
    $labels = procurement_capability_labels();
    $caps   = procurement_normalize_capabilities($capabilities);

    if (empty($caps)) {
        return '<span class="label label-default">No capabilities</span>';
    }

    $html = [];
    foreach ($caps as $capability) {
        $html[] = '<span class="label label-default" style="display:inline-block;margin:0 4px 4px 0;">'
            . htmlspecialchars(isset($labels[$capability]) ? $labels[$capability] : $capability, ENT_QUOTES, 'UTF-8')
            . '</span>';
    }

    return implode(' ', $html);
}

/**
 * Get the return-to stages available for a given current stage
 */
function procurement_get_return_stages($current_stage)
{
    $all_stages = procurement_get_stages();
    $return_options = [];

    // Can only return to earlier stages
    foreach ($all_stages as $id => $name) {
        if ($id < $current_stage && $id >= PPMP_STAGE_DRAFT) {
            $return_options[$id] = $name;
        }
    }

    return $return_options;
}

function procurement_ppmp_pdf($data, $tag = '')
{
    return app_pdf('procurement_ppmp', module_dir_path(PROCUREMENT_MODULE_NAME, '/libraries/pdf/Procurement_ppmp_pdf'), $data, $tag);
}

function procurement_tracker_datetime($datetime)
{
    if (empty($datetime)) {
        return '—';
    }

    $timestamp = strtotime($datetime);
    if (!$timestamp) {
        return '—';
    }

    return date('M j, Y h:i A', $timestamp);
}

function procurement_tracker_duration($start, $end = null)
{
    if (empty($start)) {
        return '—';
    }

    $start_ts = strtotime($start);
    $end_ts = $end ? strtotime($end) : time();
    if (!$start_ts || !$end_ts || $end_ts < $start_ts) {
        return '—';
    }

    $seconds = $end_ts - $start_ts;
    if ($seconds < 60) {
        return $seconds . ' sec';
    }

    $units = [
        'day' => 86400,
        'hour' => 3600,
        'min' => 60,
    ];

    $parts = [];
    foreach ($units as $label => $size) {
        if ($seconds >= $size) {
            $value = (int) floor($seconds / $size);
            $seconds -= $value * $size;
            $parts[] = $value . ' ' . $label . ($value !== 1 ? 's' : '');
        }
        if (count($parts) === 2) {
            break;
        }
    }

    return !empty($parts) ? implode(' ', $parts) : '0 min';
}

/**
 * Get approval action badge class
 */
function procurement_action_badge($action)
{
    switch ($action) {
        case 'approved':
            return 'success';
        case 'returned':
            return 'warning';
        case 'rejected':
            return 'danger';
        default:
            return 'default';
    }
}

if (!function_exists('procurement_get_workflow_steps')) {
    function procurement_get_workflow_steps()
    {
        $CI = &get_instance();

        if (!isset($CI->procurement_model) || !is_object($CI->procurement_model)) {
            $CI->load->model('procurement/procurement_model', 'procurement_model');
        }

        $role_directory = [];
        foreach ($CI->procurement_model->get_roles(['is_active' => 1]) as $role) {
            $staff_name = '';
            if (!empty($role['staff_name'])) {
                $staff_name = trim($role['staff_name']);
            } elseif (!empty($role['staff_id'])) {
                $staff_name = trim(procurement_get_staff_name($role['staff_id']));
            }

            if ($staff_name !== '') {
                $role_directory[$role['role_type']][] = $staff_name;
            }
        }

        $role_directory['vp_recommending'] = array_values(array_unique(array_filter(array_merge(
            isset($role_directory['vp_admin']) ? $role_directory['vp_admin'] : [],
            isset($role_directory['vp_academic']) ? $role_directory['vp_academic'] : [],
            isset($role_directory['vp_business']) ? $role_directory['vp_business'] : [],
            isset($role_directory['vp_research']) ? $role_directory['vp_research'] : []
        ))));
        $role_directory['create_pr'] = isset($role_directory['bac_secretariat']) ? $role_directory['bac_secretariat'] : [];

        $assigned = function ($key) use ($role_directory) {
            if (empty($role_directory[$key])) {
                return 'No active assignee yet';
            }

            return implode(', ', array_unique(array_filter($role_directory[$key])));
        };

        $vp_enabled = procurement_ppmp_stage_enabled(PPMP_STAGE_VP_RECOMMENDING);
        $president_enabled = procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT);

        $steps = [
            [
                'number'      => 1,
                'role_label'  => 'End User',
                'assigned_to' => $assigned('end_user'),
                'summary'     => 'Creates draft PPMP/Supplemental PPMP, attaches documents, signs, and submits the request.',
                'trail'       => 'Draft -> Department Head',
                'badge_class' => 'bg-green',
            ],
            [
                'number'      => 2,
                'role_label'  => 'Department Head Approval',
                'assigned_to' => $assigned('dept_head'),
                'summary'     => 'Reviews department request details and either approves, returns, or rejects with remarks.',
                'trail'       => 'Stage 3 -> BAC Secretariat',
                'badge_class' => 'bg-orange',
            ],
            [
                'number'      => 3,
                'role_label'  => 'BAC Secretariat Review',
                'assigned_to' => $assigned('bac_secretariat'),
                'summary'     => 'Performs initial procurement review and prepares the request for fund verification.',
                'trail'       => 'Stage 4 -> Fund Verification',
                'badge_class' => 'bg-primary',
            ],
            [
                'number'      => 4,
                'role_label'  => 'Fund Verification',
                'assigned_to' => $assigned('fund_verification'),
                'summary'     => 'Checks available funding and may return the request to an earlier stage when needed.',
                'trail'       => 'Stage 5 -> FMS',
                'badge_class' => 'bg-warning',
            ],
            [
                'number'      => 5,
                'role_label'  => 'Financial Management Services',
                'assigned_to' => $assigned('fms'),
                'summary'     => $vp_enabled
                    ? 'Certifies the financial side of the request before VP-level recommendation.'
                    : ($president_enabled ? 'Certifies the financial side of the request before University President approval.' : 'Certifies the financial side of the request before completion.'),
                'trail'       => $vp_enabled ? 'Stage 6 -> VP Recommendation' : ($president_enabled ? 'Stage 6 -> President' : 'Stage 6 -> Completed'),
                'badge_class' => 'bg-info',
            ],
            [
                'number'      => 6,
                'role_label'  => 'VP Recommending Approval',
                'assigned_to' => $assigned('vp_recommending'),
                'summary'     => 'Reviews the request at the Vice President level based on department area assignment.',
                'trail'       => 'Stage 7 -> President',
                'badge_class' => 'bg-primary',
            ],
            [
                'number'      => 7,
                'role_label'  => 'University President Approval',
                'assigned_to' => $assigned('president'),
                'summary'     => 'Gives final approval or returns/rejects the request with remarks.',
                'trail'       => 'Stage 8 -> Completed',
                'badge_class' => 'bg-danger',
            ],
            [
                'number'      => 8,
                'role_label'  => 'Purchase Request Creation',
                'assigned_to' => $assigned('create_pr'),
                'summary'     => 'Authorized users generate a Purchase Request linked to the approved PPMP and assign the final PPMP control number.',
                'trail'       => 'Completed -> PR',
                'badge_class' => 'bg-success',
            ],
        ];

        $steps = array_values(array_filter($steps, function ($step) {
            $role_label = (string) ($step['role_label'] ?? '');
            if ($role_label === 'VP Recommending Approval') {
                return procurement_ppmp_stage_enabled(PPMP_STAGE_VP_RECOMMENDING);
            }
            if ($role_label === 'University President Approval') {
                return procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT);
            }

            return true;
        }));

        foreach ($steps as $index => &$step) {
            $step['number'] = $index + 1;
        }
        unset($step);

        return $steps;
    }
}
