<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 134 — Purchase Request Workflow: RFQ Tables
 * Creates: tblpr_rfq, tblpr_rfq_items, tblpr_rfq_types, tblpr_rfq_requirements
 */
class Migration_Version_134 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // RFQ type master (up to 10 types, managed by BAC SEC ADMIN)
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq_types')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq_types` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `name`          VARCHAR(120) NOT NULL,
                    `code`          VARCHAR(60) NOT NULL,
                    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                    `sort_order`    INT(11) NOT NULL DEFAULT 0,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // RFQ eligibility and requirements (many-to-many with types)
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq_requirements')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq_requirements` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `rfq_type_id`   INT(11) NOT NULL,
                    `requirement`   TEXT NOT NULL,
                    `sort_order`    INT(11) NOT NULL DEFAULT 0,
                    `is_active`     TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_rfqr_type_id` (`rfq_type_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // RFQ master record per PR
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq` (
                    `id`                INT(11) NOT NULL AUTO_INCREMENT,
                    `pr_id`             INT(11) NOT NULL,
                    `rfq_number`        VARCHAR(60) NULL DEFAULT NULL,
                    `rfq_type_id`       INT(11) NOT NULL,
                    `bac_sec_user_id`   INT(11) NULL DEFAULT NULL,
                    `published_date`    DATE NULL DEFAULT NULL,
                    `closing_date`      DATE NULL DEFAULT NULL,
                    `philgeps_posted`   TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at`        DATETIME NOT NULL,
                    `updated_at`        DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_rfq_pr_id` (`pr_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // RFQ line items (supplier responses)
        if (!$CI->db->table_exists(db_prefix() . 'pr_rfq_items')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'pr_rfq_items` (
                    `id`                        INT(11) NOT NULL AUTO_INCREMENT,
                    `rfq_id`                    INT(11) NOT NULL,
                    `supplier_id`               INT(11) NULL DEFAULT NULL,
                    `item_sequence`             INT(11) NOT NULL DEFAULT 0,
                    `quantity`                  DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `uom`                       VARCHAR(60) NULL DEFAULT NULL,
                    `general_name`              VARCHAR(255) NULL DEFAULT NULL,
                    `required_specification`    TEXT NULL,
                    `unit_cost`                 DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                    `bidder_brand_model`        VARCHAR(255) NULL DEFAULT NULL,
                    `quoted_unit_price`         DECIMAL(15,2) NULL DEFAULT NULL,
                    `total_quoted_price`        DECIMAL(15,2) NULL DEFAULT NULL,
                    `total_quoted_amount`       DECIMAL(15,2) NULL DEFAULT NULL,
                    `created_at`                DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    INDEX `idx_rfqi_rfq_id` (`rfq_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }
    }
}
