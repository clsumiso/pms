<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 131 — Purchase Request Workflow: Core PR tables
 * Creates: tblpr_requests, tblpr_workflow_steps, tblpr_step_audit
 */
class Migration_Version_131 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Master PR record
        if (!$CI->db->table_exists(db_prefix() . 'pr_requests')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_requests` (
                    `id`                        INT(11) NOT NULL AUTO_INCREMENT,
                    `ppmp_line_item_id`          INT(11) NOT NULL,
                    `pr_number`                  VARCHAR(60) NULL DEFAULT NULL,
                    `requestor_user_id`          INT(11) NOT NULL,
                    `current_step_id`            INT(11) NULL DEFAULT NULL,
                    `status`                     VARCHAR(30) NOT NULL DEFAULT \'draft\',
                    `mode_of_procurement_id`     INT(11) NULL DEFAULT NULL,
                    `fund_source`                VARCHAR(60) NULL DEFAULT NULL,
                    `is_eprocess`                TINYINT(1) NOT NULL DEFAULT 0,
                    `is_in_ppmp`                 TINYINT(1) NOT NULL DEFAULT 1,
                    `total_abc`                  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `created_at`                 DATETIME NOT NULL,
                    `updated_at`                 DATETIME NULL DEFAULT NULL,
                    `deleted_at`                 DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_pr_requestor` (`requestor_user_id`),
                    INDEX `idx_pr_status` (`status`),
                    INDEX `idx_pr_number` (`pr_number`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Workflow step instances per PR
        if (!$CI->db->table_exists(db_prefix() . 'pr_workflow_steps')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_workflow_steps` (
                    `id`                    INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`                 INT(11) NOT NULL,
                    `step_number`           INT(11) NOT NULL,
                    `step_code`             VARCHAR(60) NOT NULL,
                    `step_label`            VARCHAR(120) NOT NULL,
                    `role_required`         VARCHAR(60) NULL DEFAULT NULL,
                    `assigned_user_ids`     JSON NULL,
                    `is_optional`           TINYINT(1) NOT NULL DEFAULT 0,
                    `is_completed`          TINYINT(1) NOT NULL DEFAULT 0,
                    `completed_at`          DATETIME NULL DEFAULT NULL,
                    `completed_by_user_id`  INT(11) NULL DEFAULT NULL,
                    `skipped`               TINYINT(1) NOT NULL DEFAULT 0,
                    `skip_reason`           VARCHAR(255) NULL DEFAULT NULL,
                    `allow_return`          TINYINT(1) NOT NULL DEFAULT 1,
                    `step_activated_at`     DATETIME NULL DEFAULT NULL,
                    `created_at`            DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_ws_pr_id` (`pr_id`),
                    INDEX `idx_ws_step_number` (`pr_id`, `step_number`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Step action audit trail (immutable)
        if (!$CI->db->table_exists(db_prefix() . 'pr_step_audit')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_step_audit` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`         INT(11) NOT NULL,
                    `step_id`       INT(11) NOT NULL,
                    `action`        VARCHAR(60) NOT NULL,
                    `actor_user_id` INT(11) NOT NULL,
                    `actor_role`    VARCHAR(60) NULL DEFAULT NULL,
                    `notes`         TEXT NULL,
                    `ip_address`    VARCHAR(45) NULL DEFAULT NULL,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sa_pr_id` (`pr_id`),
                    INDEX `idx_sa_actor` (`actor_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
