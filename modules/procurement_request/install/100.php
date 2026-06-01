<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Request Module — Install Script
 * Creates all tables required for Phase 1 (PR creation → Dept Head → BAC review → PR number)
 */

// ─── PR Settings Table ────────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'pr_settings')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_settings` (
        `id`            INT(11) NOT NULL AUTO_INCREMENT,
        `setting_key`   VARCHAR(255) NOT NULL,
        `setting_value` TEXT NULL,
        `setting_group` VARCHAR(100) DEFAULT 'general',
        PRIMARY KEY (`id`),
        UNIQUE KEY `setting_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $defaults = [
        // PR number generation
        ['pr_number_prefix',      'PR',                      'numbering'],
        ['pr_number_suffix',      '',                        'numbering'],
        ['pr_number_format',      '{PREFIX}-{YEAR}-{SEQ}',   'numbering'],
        ['pr_number_auto',        '1',                       'numbering'],  // 1=auto, 0=manual
        ['pr_number_next_seq',    '1',                       'numbering'],
        ['pr_number_pad',         '5',                       'numbering'],
        // ABC thresholds (in PHP)
        ['pr_abc_reimbursement',  '1000',                    'thresholds'],
        ['pr_abc_philgeps',       '200000',                  'thresholds'],
        ['pr_abc_budget_split',   '50000',                   'thresholds'],
    ];

    foreach ($defaults as $d) {
        $CI->db->query(
            "INSERT INTO `" . db_prefix() . "pr_settings` (`setting_key`, `setting_value`, `setting_group`)
             VALUES ('" . $d[0] . "', '" . $d[1] . "', '" . $d[2] . "');"
        );
    }
}

if (!$CI->db->table_exists(db_prefix() . 'pr_procurement_methods')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_procurement_methods` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `code` VARCHAR(50) NOT NULL,
        `name` VARCHAR(255) NOT NULL,
        `description` TEXT NULL,
        `sort_order` INT(11) NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `reimbursement_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `rfq_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `philgeps_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `accounting_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
        `vp_admin_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
        `award_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
        `require_rfq` TINYINT(1) NOT NULL DEFAULT 0,
        `require_abstract` TINYINT(1) NOT NULL DEFAULT 0,
        `require_po` TINYINT(1) NOT NULL DEFAULT 1,
        `require_philgeps` TINYINT(1) NOT NULL DEFAULT 0,
        `require_vendor_quotation` TINYINT(1) NOT NULL DEFAULT 0,
        `require_notice_of_award` TINYINT(1) NOT NULL DEFAULT 0,
        `require_end_user_final_sign` TINYINT(1) NOT NULL DEFAULT 0,
        `require_chief_procurement_sign` TINYINT(1) NOT NULL DEFAULT 0,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `code` (`code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

if (!$CI->db->table_exists(db_prefix() . 'pr_method_stages')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_method_stages` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `method_code` VARCHAR(50) NOT NULL,
        `stage_code` VARCHAR(80) NOT NULL,
        `stage_name` VARCHAR(255) NOT NULL,
        `stage_order` INT(11) NOT NULL DEFAULT 0,
        `assigned_role` VARCHAR(80) NULL,
        `stage_kind` VARCHAR(50) NOT NULL DEFAULT 'workflow',
        `is_returnable` TINYINT(1) NOT NULL DEFAULT 1,
        `is_rejectable` TINYINT(1) NOT NULL DEFAULT 1,
        `is_manual_status` TINYINT(1) NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        PRIMARY KEY (`id`),
        KEY `method_code` (`method_code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

if (!$CI->db->table_exists(db_prefix() . 'pr_method_document_rules')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_method_document_rules` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `method_code` VARCHAR(50) NOT NULL,
        `rule_code` VARCHAR(80) NOT NULL,
        `label` VARCHAR(255) NOT NULL,
        `description` TEXT NULL,
        `applies_when` VARCHAR(255) NULL,
        `is_required` TINYINT(1) NOT NULL DEFAULT 1,
        `sort_order` INT(11) NOT NULL DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `method_code` (`method_code`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

foreach ([
    'pr_vendors',
    'pr_vendor_products',
    'pr_rfqs',
    'pr_rfq_recipients',
    'pr_vendor_quotations',
    'pr_vendor_quotation_items',
    'pr_abstracts',
    'pr_abstract_items',
    'pr_awards',
    'pr_purchase_orders',
    'pr_purchase_order_items',
] as $futureTable) {
    // Runtime schema creation is also handled in the model to support existing installs.
}

// ─── Main Purchase Request Table ──────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'pr_requests')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_requests` (
        `id`                    INT(11)      NOT NULL AUTO_INCREMENT,
        `ppmp_id`               INT(11)      NOT NULL  COMMENT 'FK to tblprocurement_ppmp',
        `pr_number`             VARCHAR(100) NULL       COMMENT 'Assigned by BAC Secretariat',
        `pr_date`               DATE         NULL       COMMENT 'Date BAC assigned the PR number',
        `staff_id`              INT(11)      NOT NULL  COMMENT 'End user / requestor',
        `department_id`         INT(11)      NULL,
        `purpose`               TEXT         NULL      COMMENT 'Purpose copied/edited from PPMP project_purpose',
        `general_description_id` INT(11)    NULL       COMMENT 'From PPMP general_description_id',
        `fund_source_id`        INT(11)      NULL      COMMENT 'From PPMP fund_source_id',
        `abc_amount`            DECIMAL(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Total from selected items',
        `procurement_type`      VARCHAR(50)  DEFAULT 'svp' COMMENT 'svp,direct,agency_to_agency,etc.',
        `mode_of_procurement_id` INT(11)     NULL      COMMENT 'Suggested/selected procurement mode from Procurement Settings',
        `final_mode_of_procurement_id` INT(11) NULL    COMMENT 'Final BAC-confirmed procurement mode from Procurement Settings',
        `procurement_mode_finalized_at` DATETIME NULL  COMMENT 'When BAC explicitly finalized the procurement mode on the PR page',
        `procurement_mode_finalized_by` INT(11) NULL   COMMENT 'BAC staff who finalized the procurement mode on the PR page',
        `current_stage`         TINYINT(2)   NOT NULL DEFAULT 1,
        `overall_status`        VARCHAR(20)  NOT NULL DEFAULT 'pending' COMMENT 'pending,approved,returned,rejected',
        `is_submitted`          TINYINT(1)   DEFAULT 0,
        `submitted_at`          DATETIME     NULL,
        `dept_head_signed_at`   DATETIME     NULL,
        `bac_reviewed_at`       DATETIME     NULL,
        `completed_at`          DATETIME     NULL,
        `created_at`            DATETIME     DEFAULT CURRENT_TIMESTAMP,
        `updated_at`            DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id`        (`ppmp_id`),
        KEY `staff_id`       (`staff_id`),
        KEY `current_stage`  (`current_stage`),
        KEY `overall_status` (`overall_status`),
        KEY `department_id`  (`department_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── PR Request Items Table ───────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'pr_request_items')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_request_items` (
        `id`              INT(11)       NOT NULL AUTO_INCREMENT,
        `pr_id`           INT(11)       NOT NULL  COMMENT 'FK to tblpr_requests',
        `ppmp_item_id`    INT(11)       NULL       COMMENT 'Source item ID from PPMP',
        `ppmp_item_type`  VARCHAR(20)   DEFAULT 'supplemental' COMMENT 'supplemental or common',
        `item_name`       VARCHAR(500)  NOT NULL,
        `description`     TEXT          NULL       COMMENT 'Required item specification',
        `unit`            VARCHAR(100)  NULL,
        `quantity`        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
        `unit_price`      DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `total_price`     DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `fund_source`     VARCHAR(255)  NULL       COMMENT 'Resolved fund source label from PPMP',
        `stock_no`        VARCHAR(100)  NULL       COMMENT 'Stock number if applicable',
        `sort_order`      INT(11)       DEFAULT 0,
        PRIMARY KEY (`id`),
        KEY `pr_id` (`pr_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── PR Approval Trail ────────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'pr_approvals')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "pr_approvals` (
        `id`              INT(11)     NOT NULL AUTO_INCREMENT,
        `pr_id`           INT(11)     NOT NULL,
        `stage`           TINYINT(2)  NOT NULL COMMENT 'Stage at time of action',
        `staff_id`        INT(11)     NOT NULL,
        `action`          VARCHAR(20) NOT NULL COMMENT 'approved,returned,rejected',
        `return_to_stage` TINYINT(2)  NULL,
        `comment`         TEXT        NULL,
        `created_at`      DATETIME    DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `pr_id`    (`pr_id`),
        KEY `stage`    (`stage`),
        KEY `staff_id` (`staff_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── Bridge: link existing procurement_purchase_requests to pr_requests ──
// Add pur_request_id column to the bridge table if not yet present
if ($CI->db->table_exists(db_prefix() . 'procurement_purchase_requests')) {
    if (!$CI->db->field_exists('pur_request_id', db_prefix() . 'procurement_purchase_requests')) {
        $CI->db->query(
            "ALTER TABLE `" . db_prefix() . "procurement_purchase_requests`
             ADD `pur_request_id` INT(11) NULL COMMENT 'FK to tblpr_requests' AFTER `ppmp_id`;"
        );
    }
}
