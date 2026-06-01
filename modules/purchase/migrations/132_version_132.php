<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 132 — Purchase Request Workflow: Documents & Access Control
 * Creates: tblpr_documents, tblpr_document_access, tblpr_document_view_log
 */
class Migration_Version_132 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Document uploads with role-based access
        if (!$CI->db->table_exists(db_prefix() . 'pr_documents')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_documents` (
                    `id`                    INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`                 INT(11) NOT NULL,
                    `step_id`               INT(11) NULL DEFAULT NULL,
                    `uploaded_by_user_id`   INT(11) NOT NULL,
                    `document_label`        VARCHAR(255) NOT NULL,
                    `file_path`             VARCHAR(500) NOT NULL,
                    `file_size`             INT(11) NULL DEFAULT NULL,
                    `mime_type`             VARCHAR(120) NULL DEFAULT NULL,
                    `is_required`           TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at`            DATETIME NOT NULL,
                    `deleted_at`            DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_doc_pr_id` (`pr_id`),
                    INDEX `idx_doc_step_id` (`step_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Role-based access control per document
        if (!$CI->db->table_exists(db_prefix() . 'pr_document_access')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_document_access` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_document_id`    INT(11) NOT NULL,
                    `role_code`         VARCHAR(60) NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_da_doc_id` (`pr_document_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Document view/print/download audit log
        if (!$CI->db->table_exists(db_prefix() . 'pr_document_view_log')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_document_view_log` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_document_id`    INT(11) NOT NULL,
                    `viewer_user_id`    INT(11) NOT NULL,
                    `action`            ENUM(\'view\',\'print\',\'download\',\'upload\') NOT NULL DEFAULT \'view\',
                    `viewed_at`         DATETIME NOT NULL,
                    `ip_address`        VARCHAR(45) NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_dvl_doc_id` (`pr_document_id`),
                    INDEX `idx_dvl_viewer` (`viewer_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
