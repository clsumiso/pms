<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 137 — Purchase Request Workflow: Settings & Workflow Config Tables
 * Creates: tblpr_settings, tblpr_settings_audit, tblpr_workflow_templates,
 *          tblpr_workflow_conditions, tblpr_step_document_rules
 */
class Migration_Version_137 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // PR settings key-value store
        if (!$CI->db->table_exists(db_prefix() . 'pr_settings')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_settings` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `setting_key`   VARCHAR(100) NOT NULL,
                    `setting_value` TEXT NULL,
                    `updated_by`    INT(11) NULL DEFAULT NULL,
                    `updated_at`    DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_setting_key` (`setting_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            // Seed default settings
            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "pr_settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
                ('pr_number_format',              'PR-{YY}-{####}',  '{$now}'),
                ('rfq_number_format',             '{YY}-{####}',     '{$now}'),
                ('ors_number_format',             'ORS-{YY}-{####}', '{$now}'),
                ('bur_number_format',             'BUR-{YY}-{####}', '{$now}'),
                ('eprocess_enabled',              '0',               '{$now}'),
                ('canvassing_deadline_days',      '30',              '{$now}'),
                ('canvassing_warning_threshold_days', '5',           '{$now}'),
                ('duki_position',                 'below',           '{$now}');
            ");
        }

        // Settings change audit trail
        if (!$CI->db->table_exists(db_prefix() . 'pr_settings_audit')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_settings_audit` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `setting_key`   VARCHAR(100) NOT NULL,
                    `old_value`     TEXT NULL,
                    `new_value`     TEXT NULL,
                    `changed_by`    INT(11) NOT NULL,
                    `change_note`   VARCHAR(255) NULL DEFAULT NULL,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sa_key` (`setting_key`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Workflow step templates (BAC SEC ADMIN defines step sequences)
        if (!$CI->db->table_exists(db_prefix() . 'pr_workflow_templates')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_workflow_templates` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `step_number`       INT(11) NOT NULL,
                    `step_code`         VARCHAR(60) NOT NULL,
                    `step_label`        VARCHAR(120) NOT NULL,
                    `role_required`     VARCHAR(60) NULL DEFAULT NULL,
                    `is_optional`       TINYINT(1) NOT NULL DEFAULT 0,
                    `allow_return`      TINYINT(1) NOT NULL DEFAULT 1,
                    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
                    `sort_order`        INT(11) NOT NULL DEFAULT 0,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_step_code` (`step_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            // Seed standard workflow steps
            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "pr_workflow_templates`
                    (`step_number`, `step_code`, `step_label`, `role_required`, `is_optional`, `allow_return`, `is_active`, `sort_order`, `created_at`)
                VALUES
                (1,  'STEP_01_END_USER_CREATE',        'End User: Create Purchase Request',                  'ROLE_END_USER',            0, 0, 1, 1,  '{$now}'),
                (2,  'STEP_02_BAC_SEC_REVIEW_MOP',     'BAC SEC: Review & Set Mode of Procurement',         'ROLE_BAC_SEC',             0, 1, 1, 2,  '{$now}'),
                (3,  'STEP_03_BAC_SEC_APPROVE_PR',     'BAC SEC: Approve PR & Generate PR Number',          'ROLE_BAC_SEC',             0, 1, 1, 3,  '{$now}'),
                (4,  'STEP_04_BAC_SEC_CREATE_RFQ',     'BAC SEC: Create RFQ',                               'ROLE_BAC_SEC',             0, 1, 1, 4,  '{$now}'),
                (5,  'STEP_04A_BAC_SEC_PROCESS_ROUTE', 'BAC SEC: Select Process Route (e-Process/Standard)','ROLE_BAC_SEC',             1, 1, 1, 5,  '{$now}'),
                (6,  'STEP_05_SYSTEM_EVALUATE',        'System: Evaluate Process Flow Conditions',          NULL,                       0, 0, 1, 6,  '{$now}'),
                (7,  'STEP_06_PROCUREMENT_CANVASS',    'Procurement Buyer: Canvassing & Quotation',         'ROLE_PROCUREMENT_BUYER',   0, 1, 1, 7,  '{$now}'),
                (8,  'STEP_07_PROCUREMENT_SUBMIT',     'Procurement Buyer: Submit Quotations',              'ROLE_PROCUREMENT_BUYER',   0, 1, 1, 8,  '{$now}'),
                (9,  'STEP_08_BAC_SEC_OPEN_QUOTATIONS','BAC SEC: Open Quotations & Assign TWG',             'ROLE_BAC_SEC',             0, 1, 1, 9,  '{$now}'),
                (10, 'STEP_09_TWG_CANVASS_REPORT',     'TWG: Submit Canvass Report',                        'ROLE_TWG',                 1, 1, 1, 10, '{$now}'),
                (11, 'STEP_10_PROCUREMENT_ABSTRACT',   'Procurement Buyer: Create Abstract of Quotation',  'ROLE_PROCUREMENT_BUYER',   0, 1, 1, 11, '{$now}'),
                (12, 'STEP_11_TWG_REVIEW_ABSTRACT',    'TWG: Review & Sign Abstract',                       'ROLE_TWG',                 1, 1, 1, 12, '{$now}'),
                (13, 'STEP_12_END_USER_SIGN_ABSTRACT', 'End User: Review & Sign Abstract',                  'ROLE_END_USER',            0, 1, 1, 13, '{$now}'),
                (14, 'STEP_13_CHIEF_PROC_SIGN',        'Chief Procurement: Review & Sign Abstract',         'ROLE_CHIEF_PROCUREMENT',   0, 1, 1, 14, '{$now}'),
                (15, 'STEP_13A_ADMIN_SERVICES_SIGN',   'Admin Services: Review & Sign Abstract',            'ROLE_ADMIN_SERVICES',      0, 1, 1, 15, '{$now}'),
                (16, 'STEP_13B_BAC_SEC_PREPARE_PO',    'BAC SEC: Prepare Purchase Order',                   'ROLE_BAC_SEC',             0, 1, 1, 16, '{$now}'),
                (17, 'STEP_13C_APPROVING_SIGN_PO',     'Approving Officer: Sign Purchase Order',            'ROLE_APPROVING_OFFICER',   0, 1, 1, 17, '{$now}'),
                (18, 'STEP_14_BUDGET_ORS_BUR',         'Budget Office: Validate Budget & Create ORS/BUR',   'ROLE_BUDGET_OFFICE',       0, 1, 1, 18, '{$now}'),
                (19, 'STEP_15_APPROVING_SIGN_ORS',     'Approving Officer: Sign ORS/BUR',                   'ROLE_APPROVING_OFFICER',   0, 1, 1, 19, '{$now}'),
                (20, 'STEP_16_BUDGET_CHIEF_SIGN',      'Budget Chief: Sign ORS/BUR',                        'ROLE_BUDGET_CHIEF',        0, 1, 1, 20, '{$now}'),
                (21, 'STEP_17_SYSTEM_PO_SIGNING',      'System: Evaluate PO Signing Condition',             NULL,                       0, 0, 1, 21, '{$now}'),
                (22, 'STEP_18_BAC_SEC_ACK_PO',         'BAC SEC: Acknowledge & Record Purchase Order',      'ROLE_BAC_SEC',             0, 1, 1, 22, '{$now}'),
                (23, 'STEP_19_PROCUREMENT_SUBMIT_PO',  'Procurement Buyer: Print & Submit PO to Supplier',  'ROLE_PROCUREMENT_BUYER',   0, 1, 1, 23, '{$now}'),
                (24, 'STEP_20_GOODS_GENERATE_DOCS',    'Goods Supply: Generate DV/IAR/RIS',                 'ROLE_GOODS_SUPPLY',        0, 1, 1, 24, '{$now}'),
                (25, 'STEP_21_BAC_SEC_AWARD',          'BAC SEC: Create Award & Attach PhilGEPS Docs',      'ROLE_BAC_SEC',             1, 1, 1, 25, '{$now}'),
                (26, 'STEP_22_CASHIER_CHEQUE',         'Cashier: Prepare Cheque',                           'ROLE_CASHIER',             0, 0, 1, 26, '{$now}'),
                (27, 'STEP_23_VP_SIGN_CHEQUE',         'VP Admin/OUP: Sign Cheque',                         'ROLE_VP_ADMIN',            0, 1, 1, 27, '{$now}');
            ");
        }

        // Workflow conditions (Step 5 routing rules — BAC SEC ADMIN configures)
        if (!$CI->db->table_exists(db_prefix() . 'pr_workflow_conditions')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_workflow_conditions` (
                    `id`                        INT(11) NOT NULL AUTO_INCREMENT,
                    `condition_code`            VARCHAR(60) NOT NULL,
                    `label`                     VARCHAR(255) NOT NULL,
                    `mode_of_procurement_id`    INT(11) NULL DEFAULT NULL,
                    `abc_min`                   DECIMAL(15,2) NULL DEFAULT NULL,
                    `abc_max`                   DECIMAL(15,2) NULL DEFAULT NULL,
                    `fund_source`               VARCHAR(60) NULL DEFAULT NULL,
                    `is_in_ppmp`                TINYINT(1) NULL DEFAULT NULL,
                    `next_step_code`            VARCHAR(60) NOT NULL,
                    `extra_rules`               JSON NULL,
                    `sort_order`                INT(11) NOT NULL DEFAULT 0,
                    `is_active`                 TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`                DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_wc_mop` (`mode_of_procurement_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Document rules per step (required/optional per step, BAC SEC ADMIN configures)
        if (!$CI->db->table_exists(db_prefix() . 'pr_step_document_rules')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_step_document_rules` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `step_code`         VARCHAR(60) NOT NULL,
                    `document_label`    VARCHAR(255) NOT NULL,
                    `is_required`       TINYINT(1) NOT NULL DEFAULT 0,
                    `allowed_mimes`     VARCHAR(500) NULL DEFAULT NULL,
                    `max_file_size_kb`  INT(11) NOT NULL DEFAULT 10240,
                    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sdr_step_code` (`step_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
