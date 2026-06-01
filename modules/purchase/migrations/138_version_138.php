<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 138 — Purchase Request Workflow: Signatories, PO/DV Rules, Print Access
 * Creates: tblpr_abstract_signatory_presets, tblpr_rfq_signatory_presets,
 *          tblpr_po_signing_rules, tblpr_dv_signatory_rules,
 *          tblpr_signatory_delegations, tblpr_document_type_config,
 *          tblpr_print_access, tblpr_roles, tblpr_role_capabilities
 */
class Migration_Version_138 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Abstract of Quotation signatory presets
        if (!$CI->db->table_exists(db_prefix() . 'pr_abstract_signatory_presets')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_abstract_signatory_presets` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `name`              VARCHAR(120) NOT NULL,
                    `abstract_type`     ENUM(\'procurement_division\',\'bids_and_awards_committee\') NOT NULL,
                    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Signatory items per abstract preset (ordered)
        if (!$CI->db->table_exists(db_prefix() . 'pr_abstract_signatory_items')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_abstract_signatory_items` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `preset_id`     INT(11) NOT NULL,
                    `role_label`    VARCHAR(120) NOT NULL,
                    `role_code`     VARCHAR(60) NULL DEFAULT NULL,
                    `user_id`       INT(11) NULL DEFAULT NULL,
                    `sort_order`    INT(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    INDEX `idx_asi_preset_id` (`preset_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // RFQ signatory presets (for Step 9 — Procurement Buyer selects)
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq_signatory_presets')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq_signatory_presets` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `name`          VARCHAR(120) NOT NULL,
                    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // RFQ signatory items per preset
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq_signatory_items')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq_signatory_items` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `preset_id`     INT(11) NOT NULL,
                    `role_label`    VARCHAR(120) NOT NULL,
                    `role_code`     VARCHAR(60) NULL DEFAULT NULL,
                    `user_id`       INT(11) NULL DEFAULT NULL,
                    `sort_order`    INT(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    INDEX `idx_rsi_preset_id` (`preset_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // PO signing rules — which office signs PO based on ABC (Step 17)
        if (!$CI->db->table_exists(db_prefix() . 'pr_po_signing_rules')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_po_signing_rules` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `abc_min`       DECIMAL(15,2) NULL DEFAULT NULL,
                    `abc_max`       DECIMAL(15,2) NULL DEFAULT NULL,
                    `role_code`     VARCHAR(60) NOT NULL,
                    `label`         VARCHAR(120) NOT NULL,
                    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                    `sort_order`    INT(11) NOT NULL DEFAULT 0,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "pr_po_signing_rules` (`abc_min`, `abc_max`, `role_code`, `label`, `sort_order`, `created_at`) VALUES
                (NULL,     49999.99, 'ROLE_ACCOUNTING_OFFICE', 'Accounting Office (ABC < 50,000)',  1, '{$now}'),
                (50000.00, NULL,     'ROLE_FMS_OFFICE',        'FMS Office (ABC >= 50,000)',         2, '{$now}');
            ");
        }

        // DV signatory rules (Step 20C)
        if (!$CI->db->table_exists(db_prefix() . 'pr_dv_signatory_rules')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_dv_signatory_rules` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `signatory_slot`    TINYINT(1) NOT NULL,
                    `abc_min`           DECIMAL(15,2) NULL DEFAULT NULL,
                    `abc_max`           DECIMAL(15,2) NULL DEFAULT NULL,
                    `role_code`         VARCHAR(60) NOT NULL,
                    `label`             VARCHAR(120) NOT NULL,
                    `special_case_note` VARCHAR(255) NULL DEFAULT NULL,
                    `is_active`         TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "pr_dv_signatory_rules` (`signatory_slot`, `abc_min`, `abc_max`, `role_code`, `label`, `special_case_note`, `created_at`) VALUES
                (1, NULL,     NULL,     'ROLE_ADMIN_SERVICES',   'Director (Signatory 1)',                        NULL, '{$now}'),
                (2, NULL,     NULL,     'ROLE_ACCOUNTING_OFFICE','Accounting Office (Signatory 2)',               NULL, '{$now}'),
                (3, NULL,     49999.99, 'ROLE_ADMIN_SERVICES',   'Director of Admin Services (ABC < 50,000)',     'If Signatory 1 is Director of Admin Services, escalates to VP of Program', '{$now}'),
                (3, 50000.00, NULL,     'ROLE_VP_ADMIN',         'VP of the Program (ABC >= 50,000)',             NULL, '{$now}');
            ");
        }

        // Signatory delegation rules
        if (!$CI->db->table_exists(db_prefix() . 'pr_signatory_delegations')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_signatory_delegations` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `role_from`         VARCHAR(60) NOT NULL,
                    `role_to`           VARCHAR(60) NOT NULL,
                    `user_id`           INT(11) NOT NULL,
                    `condition_json`    JSON NULL,
                    `valid_from`        DATE NOT NULL,
                    `valid_until`       DATE NULL DEFAULT NULL,
                    `created_by`        INT(11) NOT NULL,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sd_role_from` (`role_from`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Document type configuration (printable enable/disable per type)
        if (!$CI->db->table_exists(db_prefix() . 'pr_document_type_config')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_document_type_config` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `document_type`     VARCHAR(30) NOT NULL,
                    `label`             VARCHAR(120) NOT NULL,
                    `is_printable`      TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`        DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_doc_type` (`document_type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "pr_document_type_config` (`document_type`, `label`, `is_printable`, `created_at`) VALUES
                ('rfq',      'Request for Quotation',        1, '{$now}'),
                ('abstract', 'Abstract of Quotation',        1, '{$now}'),
                ('po',       'Purchase Order',               1, '{$now}'),
                ('ors',      'Obligation Request and Status', 1, '{$now}'),
                ('bur',      'Budget Utilization Request',   1, '{$now}'),
                ('dv',       'Disbursement Voucher',         1, '{$now}'),
                ('iar',      'Inspection and Acceptance Report', 1, '{$now}'),
                ('ris',      'Requisition and Issue Slip',   1, '{$now}');
            ");
        }

        // Print & download access per role/user per document type
        if (!$CI->db->table_exists(db_prefix() . 'pr_print_access')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_print_access` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `document_type`     VARCHAR(30) NOT NULL,
                    `role_code`         VARCHAR(60) NULL DEFAULT NULL,
                    `user_id`           INT(11) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_pa_doc_type` (`document_type`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Custom PR roles
        if (!$CI->db->table_exists(db_prefix() . 'pr_roles')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_roles` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `role_code`     VARCHAR(60) NOT NULL,
                    `role_name`     VARCHAR(120) NOT NULL,
                    `is_custom`     TINYINT(1) NOT NULL DEFAULT 1,
                    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_role_code` (`role_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Role capability matrix per step
        if (!$CI->db->table_exists(db_prefix() . 'pr_role_capabilities')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_role_capabilities` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `role_id`       INT(11) NOT NULL,
                    `step_code`     VARCHAR(60) NULL DEFAULT NULL,
                    `can_view`      TINYINT(1) NOT NULL DEFAULT 0,
                    `can_upload`    TINYINT(1) NOT NULL DEFAULT 0,
                    `can_print`     TINYINT(1) NOT NULL DEFAULT 0,
                    `can_sign`      TINYINT(1) NOT NULL DEFAULT 0,
                    `can_advance`   TINYINT(1) NOT NULL DEFAULT 0,
                    `can_return`    TINYINT(1) NOT NULL DEFAULT 0,
                    `can_comment`   TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_rc_role_id` (`role_id`),
                    INDEX `idx_rc_step_code` (`step_code`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
