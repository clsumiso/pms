<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Format peso amount
 */
function pr_format_money($amount)
{
    return '₱ ' . number_format((float)$amount, 2, '.', ',');
}

/**
 * Get staff full name
 */
function pr_get_staff_name($staff_id)
{
    $CI    = &get_instance();
    $staff = $CI->db->select('firstname, lastname')
                    ->where('staffid', $staff_id)
                    ->get(db_prefix() . 'staff')
                    ->row();
    return $staff ? trim($staff->firstname . ' ' . $staff->lastname) : 'Unknown';
}

/**
 * Get staff designation / position (from tblstaff if available)
 */
function pr_get_staff_position($staff_id)
{
    $CI = &get_instance();
    $table = db_prefix() . 'staff';

    if (!$CI->db->field_exists('position', $table)) {
        return '';
    }

    $staff = $CI->db->select('position')
        ->where('staffid', $staff_id)
        ->get($table)
        ->row();

    return $staff && !empty($staff->position) ? $staff->position : '';
}

/**
 * Check if current user owns the PR
 */
function pr_is_owner($pr)
{
    return (int)$pr->staff_id === (int)get_staff_user_id();
}

/**
 * Map PR stage to display role label
 */
function pr_stage_role_label($stage)
{
    $map = [
        PR_STAGE_DRAFT      => 'End User (Draft)',
        PR_STAGE_SUBMITTED  => 'End User (Submitted)',
        PR_STAGE_DEPT_HEAD  => 'Division Head',
        PR_STAGE_BAC_REVIEW => 'BAC Secretariat',
        PR_STAGE_COMPLETED  => 'BAC Secretariat (PR # Assigned)',
    ];
    return isset($map[$stage]) ? $map[$stage] : 'Unknown';
}

/**
 * Action badge Bootstrap class
 */
function pr_action_badge($action)
{
    switch ($action) {
        case 'approved': return 'success';
        case 'returned': return 'warning';
        case 'rejected': return 'danger';
        default:         return 'default';
    }
}

/**
 * Return-to stage options for a given current stage
 */
function pr_get_return_stages($current_stage)
{
    $options = [];
    $stages  = pr_get_stages();
    foreach ($stages as $id => $info) {
        if ($id < $current_stage && $id >= PR_STAGE_DRAFT) {
            $options[$id] = $info['label'];
        }
    }
    return $options;
}

/**
 * Generate the next PR number based on settings
 */
function pr_generate_number()
{
    $CI = &get_instance();

    $get = function ($key) use ($CI) {
        $row = $CI->db->where('setting_key', $key)->get(db_prefix() . 'pr_settings')->row();
        return $row ? $row->setting_value : null;
    };

    $prefix  = $get('pr_number_prefix') ?: 'PR';
    $suffix  = $get('pr_number_suffix') ?: '';
    $format  = $get('pr_number_format')  ?: '{PREFIX}-{YEAR}-{SEQ}';
    $seq     = (int)($get('pr_number_next_seq') ?: 1);
    $pad     = (int)($get('pr_number_pad') ?: 5);
    $year    = date('Y');

    $number  = str_replace(
        ['{PREFIX}', '{YEAR}', '{SEQ}', '{SUFFIX}'],
        [$prefix, $year, str_pad($seq, $pad, '0', STR_PAD_LEFT), $suffix],
        $format
    );

    // Increment sequence
    $CI->db->where('setting_key', 'pr_number_next_seq')
           ->update(db_prefix() . 'pr_settings', ['setting_value' => $seq + 1]);

    return $number;
}

/**
 * Get a setting value from tblpr_settings
 */
function pr_get_setting($key, $default = '')
{
    $CI  = &get_instance();
    $row = $CI->db->where('setting_key', $key)->get(db_prefix() . 'pr_settings')->row();
    return $row ? $row->setting_value : $default;
}

/**
 * Determine ABC routing label for display
 */
function pr_abc_routing_label($amount)
{
    $reimb   = (float)pr_get_setting('pr_abc_reimbursement', PR_ABC_REIMBURSEMENT);
    $philgeps = (float)pr_get_setting('pr_abc_philgeps',     PR_ABC_PHILGEPS);

    if ($amount < $reimb) {
        return '<span class="label label-default">Reimbursement</span>';
    }
    if ($amount < $philgeps) {
        return '<span class="label label-warning">SVP — Below ₱200K (RFQ)</span>';
    }
    return '<span class="label label-primary">SVP — Above ₱200K (PhilGEPS + RFQ)</span>';
}

function pr_get_staff_signature($staff_id)
{
    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
    return $CI->pr_model->get_staff_signature($staff_id);
}

function pr_get_staff_signature_url($staff_id, $variant = 'inline')
{
    $signature = pr_get_staff_signature($staff_id);
    if (!$signature) {
        return '';
    }

    $variant = trim((string) $variant);
    $url = admin_url('procurement_request/purchase_request/signature/' . (int) $staff_id);

    return $variant !== '' ? ($url . '?variant=' . rawurlencode($variant)) : $url;
}

function pr_tracker_datetime($datetime)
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

function pr_tracker_duration($start, $end = null)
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

function pr_can_access_printable_form($pr = null, $staff_id = null)
{
    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');

    $staff_id = $staff_id ?: get_staff_user_id();
    if (!$staff_id) {
        return false;
    }

    return $pr ? $CI->pr_model->can_print_document_type($pr, (int) $staff_id, 'pr') : false;
}

function pr_find_role_staff($role_type, $department_id = null, $department_keyword = null)
{
    $CI = &get_instance();

    $CI->db->select([
        's.staffid',
        'CONCAT(s.firstname, " ", s.lastname) AS name',
        'r.department_id',
        'd.name AS department_name',
    ]);
    $CI->db->from(db_prefix() . 'procurement_roles r');
    $CI->db->join(db_prefix() . 'staff s', 's.staffid = r.staff_id', 'inner');
    $CI->db->join(db_prefix() . 'procurement_departments d', 'd.id = r.department_id', 'left');
    $CI->db->where('r.role_type', $role_type);
    $CI->db->where('r.is_active', 1);
    $CI->db->where('s.active', 1);

    if (!empty($department_id)) {
        $CI->db->where('r.department_id', (int) $department_id);
    }

    if (!empty($department_keyword)) {
        $CI->db->like('d.name', $department_keyword);
    }

    $CI->db->order_by('CASE WHEN r.department_id IS NULL THEN 1 ELSE 0 END', 'ASC', false);
    $CI->db->order_by('s.firstname', 'ASC');
    $CI->db->order_by('s.lastname', 'ASC');

    $staff = $CI->db->get()->row();
    if (!$staff) {
        return null;
    }

    $staff->position = pr_get_staff_position((int) $staff->staffid);
    return $staff;
}

function pr_get_document_role_options()
{
    return [
        'ROLE_END_USER' => 'End User',
        'ROLE_APPROVING_OFFICIAL' => 'Approving Officials',
        'ROLE_BAC_SECRETARIAT' => 'BAC / Procurement Team',
        'ROLE_BAC_SEC_ADMIN' => 'BAC Secretariat Admin',
        'ROLE_VP_ADMIN' => 'VP for Administration',
        'ROLE_PRESIDENT' => 'President',
        'ROLE_ACCOUNTING' => 'Accounting Office',
        'ROLE_BUDGET' => 'Budget Office',
        'ROLE_FMS' => 'FMS',
        'ROLE_ASSIGNED_ACTOR' => 'Assigned Workflow Actors',
    ];
}

function pr_format_activity_type($entry_type)
{
    $map = [
        'comment' => 'Comment',
        'return' => 'Return',
        'system' => 'System',
    ];

    return $map[$entry_type] ?? ucwords(str_replace('_', ' ', (string) $entry_type));
}

function pr_handle_document_upload($field_name, $pr_id)
{
    if (empty($_FILES[$field_name]) || empty($_FILES[$field_name]['name'])) {
        return false;
    }

    $file = $_FILES[$field_name];
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'doc', 'docx', 'xls', 'xlsx'];
    if (!in_array($extension, $allowed, true)) {
        return false;
    }

    $upload_dir = FCPATH . 'uploads/procurement_request/pr_documents/' . (int) $pr_id . '/';
    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    $stored_name = 'pr_' . (int) $pr_id . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
    $target = $upload_dir . $stored_name;

    if (!@move_uploaded_file($file['tmp_name'], $target)) {
        return false;
    }

    return [
        'file_name' => $file['name'],
        'stored_name' => $stored_name,
        'file_path' => 'uploads/procurement_request/pr_documents/' . (int) $pr_id . '/' . $stored_name,
        'file_size' => (int) ($file['size'] ?? 0),
        'mime_type' => $file['type'] ?? '',
    ];
}

function pr_handle_staff_signature_upload($staff_id)
{
    if (empty($_FILES['staff_signature']) || empty($_FILES['staff_signature']['name'])) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');

    $upload_dir = FCPATH . 'uploads/procurement_request/staff_signatures/' . (int) $staff_id . '/';
    if (!is_dir($upload_dir)) {
        @mkdir($upload_dir, 0777, true);
    }

    $tmp_name = $_FILES['staff_signature']['tmp_name'];
    $original_name = $_FILES['staff_signature']['name'];
    $extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
    if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp'])) {
        return false;
    }

    $stored_name = 'signature_' . (int) $staff_id . '.' . $extension;
    $target = $upload_dir . $stored_name;

    if (!@move_uploaded_file($tmp_name, $target)) {
        return false;
    }

    $CI->pr_model->save_staff_signature($staff_id, [
        'file_name' => $original_name,
        'stored_name' => $stored_name,
        'file_path' => 'uploads/procurement_request/staff_signatures/' . (int) $staff_id . '/' . $stored_name,
    ]);

    return true;
}

function pr_remove_staff_signature_file($staff_id)
{
    $CI = &get_instance();
    $CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
    $signature = $CI->pr_model->delete_staff_signature($staff_id);
    if ($signature && !empty($signature->file_path)) {
        $full = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $signature->file_path);
        if (file_exists($full)) {
            @unlink($full);
        }
    }

    return true;
}
