<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 133 — Purchase Request Workflow: Activity Log & Step Returns
 * Creates: tblpr_activity_log, tblpr_step_returns
 */
class Migration_Version_133 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // PR activity log (comments + system events — immutable)
        if (!$CI->db->table_exists(db_prefix() . 'pr_activity_log')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_activity_log` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`         INT(11) NOT NULL,
                    `step_id`       INT(11) NULL DEFAULT NULL,
                    `actor_user_id` INT(11) NOT NULL,
                    `actor_role`    VARCHAR(60) NULL DEFAULT NULL,
                    `entry_type`    ENUM(\'comment\',\'system\',\'step_advance\',\'step_return\') NOT NULL,
                    `message`       TEXT NOT NULL,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_al_pr_id` (`pr_id`),
                    INDEX `idx_al_actor` (`actor_user_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Step return / rollback log
        if (!$CI->db->table_exists(db_prefix() . 'pr_step_returns')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_step_returns` (
                    `id`                    INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`                 INT(11) NOT NULL,
                    `from_step_id`          INT(11) NOT NULL,
                    `to_step_id`            INT(11) NOT NULL,
                    `returned_by_user_id`   INT(11) NOT NULL,
                    `return_reason`         TEXT NOT NULL,
                    `created_at`            DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_sr_pr_id` (`pr_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
