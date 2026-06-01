<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 135 — Purchase Request Workflow: Digital Signature & DUKI
 * Creates: tblpr_user_signatures, tblpr_document_duki
 */
class Migration_Version_135 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Staff digital signatures
        if (!$CI->db->table_exists(db_prefix() . 'pr_user_signatures')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_user_signatures` (
                    `id`                    INT(11) NOT NULL AUTO_INCREMENT,
                    `user_id`               INT(11) NOT NULL,
                    `signature_file_path`   VARCHAR(500) NOT NULL,
                    `is_active`             TINYINT(1) NOT NULL DEFAULT 0,
                    `uploaded_at`           DATETIME NOT NULL,
                    `approved_by_user_id`   INT(11) NULL DEFAULT NULL,
                    `approved_at`           DATETIME NULL DEFAULT NULL,
                    `deleted_at`            DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sig_user_id` (`user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Digital Unique Key ID (DUKI) — generated per signed document instance
        if (!$CI->db->table_exists(db_prefix() . 'pr_document_duki')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_document_duki` (
                    `id`                    INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`                 INT(11) NOT NULL,
                    `document_type`         ENUM(\'rfq\',\'abstract\',\'po\',\'ors\',\'bur\',\'dv\',\'iar\',\'ris\') NOT NULL,
                    `document_instance_id`  INT(11) NULL DEFAULT NULL,
                    `duki_code`             VARCHAR(64) NOT NULL,
                    `generated_at`          DATETIME NOT NULL,
                    `signatory_user_id`     INT(11) NOT NULL,
                    `signature_position`    ENUM(\'above\',\'below\') NOT NULL DEFAULT \'below\',
                    `is_verified`           TINYINT(1) NOT NULL DEFAULT 1,
                    `verified_at`           DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_duki_code` (`duki_code`),
                    INDEX `idx_duki_pr_id` (`pr_id`),
                    INDEX `idx_duki_signatory` (`signatory_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
