<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Module Uninstall Script
 */

$tables = [
    'procurement_purchase_requests',
    'procurement_ppmp_approvals',
    'procurement_ppmp_comments',
    'procurement_ppmp_attachments',
    'procurement_ppmp_common_items',
    'procurement_ppmp_items',
    'procurement_ppmp',
    'procurement_delegations',
    'procurement_roles',
    'procurement_departments',
    'procurement_allowed_extensions',
    'procurement_fund_sources',
    'procurement_procurement_modes',
    'procurement_project_types',
    'procurement_project_title_prefixes',
    'procurement_project_titles',
    'procurement_general_descriptions',
    'procurement_categories',
    'procurement_settings',
];

foreach ($tables as $table) {
    if ($CI->db->table_exists(db_prefix() . $table)) {
        $CI->db->query("DROP TABLE IF EXISTS `" . db_prefix() . $table . "`;");
    }
}

// Remove upload directory
$upload_path = FCPATH . 'uploads/procurement';
if (is_dir($upload_path)) {
    delete_dir($upload_path);
}
