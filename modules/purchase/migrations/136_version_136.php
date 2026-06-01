<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 136 — Purchase Request Workflow: Procurement Modes & Categories
 * Creates: tblprocurement_category, adds procurement_category_id to tblprocurement_modes
 * Seeds both tables with required values
 */
class Migration_Version_136 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        // Procurement category (Procurement Division vs BAC)
        if (!$CI->db->table_exists(db_prefix() . 'procurement_category')) {
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'procurement_category` (
                    `id`            INT(11) NOT NULL AUTO_INCREMENT,
                    `name`          VARCHAR(60) NOT NULL,
                    `label`         VARCHAR(120) NOT NULL,
                    `created_at`    DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');

            // Seed the two required categories
            $now = date('Y-m-d H:i:s');
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "procurement_category` (`name`, `label`, `created_at`) VALUES
                ('procurement_division', 'Procurement Division', '{$now}'),
                ('bids_and_awards_committee', 'Bids and Awards Committee', '{$now}');
            ");
        }

        // Add procurement_category_id to procurement_modes if not exists
        if ($CI->db->table_exists(db_prefix() . 'procurement_modes')) {
            if (!$CI->db->field_exists('procurement_category_id', db_prefix() . 'procurement_modes')) {
                $CI->db->query('
                    ALTER TABLE `' . db_prefix() . 'procurement_modes`
                    ADD COLUMN `procurement_category_id` INT(11) NULL DEFAULT NULL AFTER `id`;
                ');
            }
        } else {
            // Create the table if it does not yet exist
            $CI->db->query('
                CREATE TABLE `' . db_prefix() . 'procurement_modes` (
                    `id`                        INT(11) NOT NULL AUTO_INCREMENT,
                    `procurement_category_id`   INT(11) NULL DEFAULT NULL,
                    `code`                      VARCHAR(60) NOT NULL,
                    `name`                      VARCHAR(255) NOT NULL,
                    `section_reference`         VARCHAR(60) NULL DEFAULT NULL,
                    `is_active`                 TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at`                DATETIME NOT NULL,
                    PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
            ');
        }

        // Seed procurement modes if table is empty
        $count = $CI->db->count_all(db_prefix() . 'procurement_modes');
        if ($count == 0) {
            $now = date('Y-m-d H:i:s');
            // Category IDs: 1 = procurement_division, 2 = bids_and_awards_committee
            $CI->db->query("
                INSERT INTO `" . db_prefix() . "procurement_modes`
                    (`procurement_category_id`, `code`, `name`, `section_reference`, `is_active`, `created_at`)
                VALUES
                -- Procurement Division modes
                (1, 'SVP',         'Small Value Procurement',                        'Sec 53.9',  1, '{$now}'),
                (1, 'NP_LEASE',    'NP-Lease of Real Property and Venue',            'Sec 35.9',  1, '{$now}'),
                (1, 'NP_EMERG',    'NP-Emergency',                                   'Sec 35.2',  1, '{$now}'),
                (1, 'NP_DIRECT',   'NP-Direct Retail Purchase/POL/E-Charging/Online Subscription', 'Sec 35.13', 1, '{$now}'),
                -- BAC modes
                (2, 'DC',          'Direct Contracting',                             'Sec 31',    1, '{$now}'),
                (2, 'NP_ATA_CLSU', 'NP-Agency-to-Agency CLSU In-House',             'Sec 35.5',  1, '{$now}'),
                (2, 'NP_SCI',      'NP-Scientific/Scholarly/Artistic',              'Sec 35.6',  1, '{$now}'),
                (2, 'NP_COM_F',    'NP-Community Participation Local Farmer',        'Sec 35.11', 1, '{$now}'),
                (2, 'NP_COM_FISH', 'NP-Community Participation Fisherfolk',          'Sec 35.11', 1, '{$now}'),
                (2, 'NP_ADJ',      'NP-Adjacent or Contiguous',                      'Sec 35.4',  1, '{$now}'),
                (2, 'NP_HTC',      'NP-Highly Technical Consultants',               'Sec 35.7',  1, '{$now}'),
                (2, 'NP_TAKEOVER', 'NP-Take-Over of Contracts',                      'Sec 35.3',  1, '{$now}'),
                (2, 'NP_ATA_GOV',  'NP-Agency-to-Agency Gov\'t Agency Outside CLSU','Sec 35.5',  1, '{$now}');
            ");
        }
    }
}
