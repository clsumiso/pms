<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_schema_model
 *
 * Handles database schema migrations, table creation, and seeding for the
 * procurement module. Loaded and used exclusively by the Procurement_model facade.
 */
class Ppmp_schema_model extends App_Model
{
    /** @var Procurement_model */
    protected $facade;

    public function __construct()
    {
        parent::__construct();
    }

    public function set_facade($facade)
    {
        $this->facade = $facade;
    }

    // ─── Table name helpers ──────────────────────────────────────

    /** Returns the fully-prefixed table name for PPMP item reviews. */
    public function get_ppmp_item_reviews_table()
    {
        return db_prefix() . 'procurement_ppmp_item_reviews';
    }

    /** Returns the fully-prefixed table name for PPMP item review audit logs. */
    public function get_ppmp_item_review_logs_table()
    {
        return db_prefix() . 'procurement_ppmp_item_review_logs';
    }

    /** Returns the fully-prefixed table name for PPMP per-staff attention states. */
    public function get_ppmp_attention_table()
    {
        return db_prefix() . 'procurement_ppmp_attention_states';
    }

    // ─── Schema bootstrap ────────────────────────────────────────

    /**
     * Runs all ALTER TABLE / CREATE TABLE IF NOT EXISTS migrations and seeds
     * default procurement modes and project titles. Called on every request from the facade constructor.
     */
    public function ensure_role_permissions_schema()
    {
        $charset = $this->db->char_set ?: 'utf8mb4';
        $table = db_prefix() . 'procurement_roles';
        if ($this->db->table_exists($table) && !$this->db->field_exists('permissions', $table)) {
            $this->db->query("ALTER TABLE `" . $table . "` ADD `permissions` TEXT NULL AFTER `department_id`");
        }
        $attachments = db_prefix() . 'procurement_ppmp_attachments';
        if ($this->db->table_exists($attachments) && !$this->db->field_exists('source_type', $attachments)) {
            $this->db->query("ALTER TABLE `" . $attachments . "` ADD `source_type` VARCHAR(20) NOT NULL DEFAULT 'file' AFTER `ppmp_id`");
        }
        if ($this->db->table_exists($attachments) && !$this->db->field_exists('external_url', $attachments)) {
            $this->db->query("ALTER TABLE `" . $attachments . "` ADD `external_url` TEXT NULL AFTER `file_size`");
        }
        if ($this->db->table_exists($attachments) && !$this->db->field_exists('document_version', $attachments)) {
            $this->db->query("ALTER TABLE `" . $attachments . "` ADD `document_version` VARCHAR(100) NULL AFTER `external_url`");
        }
        $items = db_prefix() . 'procurement_ppmp_items';
        if ($this->db->table_exists($items) && !$this->db->field_exists('source_link', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `source_link` TEXT NULL AFTER `remarks`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('catalog_reference', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `catalog_reference` VARCHAR(100) NULL AFTER `source_link`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('review_resolution_type', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `review_resolution_type` VARCHAR(50) NOT NULL DEFAULT 'pending_review' AFTER `catalog_reference`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('review_status', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `review_status` VARCHAR(50) NOT NULL DEFAULT 'pending' AFTER `review_resolution_type`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('review_catalog_item_id', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `review_catalog_item_id` INT(11) NULL AFTER `review_status`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('reviewed_by', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `reviewed_by` INT(11) NULL AFTER `review_catalog_item_id`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('reviewed_at', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `reviewed_at` DATETIME NULL AFTER `reviewed_by`");
        }
        if ($this->db->table_exists($items) && !$this->db->field_exists('review_notes', $items)) {
            $this->db->query("ALTER TABLE `" . $items . "` ADD `review_notes` TEXT NULL AFTER `reviewed_at`");
        }
        $ppmp_table = db_prefix() . 'procurement_ppmp';
        if ($this->db->table_exists($ppmp_table) && !$this->db->field_exists('cost_center', $ppmp_table)) {
            $this->db->query("ALTER TABLE `" . $ppmp_table . "` ADD `cost_center` VARCHAR(100) NULL AFTER `department_id`");
        }
        if ($this->db->table_exists($ppmp_table) && !$this->db->field_exists('office_id', $ppmp_table)) {
            $this->db->query("ALTER TABLE `" . $ppmp_table . "` ADD `office_id` INT(11) NULL AFTER `department_id`");
        }
        if ($this->db->table_exists($ppmp_table) && !$this->db->field_exists('has_unresolved_non_cse_items', $ppmp_table)) {
            $this->db->query("ALTER TABLE `" . $ppmp_table . "` ADD `has_unresolved_non_cse_items` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cost_center`");
        }
        if ($this->db->table_exists($ppmp_table) && !$this->db->field_exists('unresolved_non_cse_count', $ppmp_table)) {
            $this->db->query("ALTER TABLE `" . $ppmp_table . "` ADD `unresolved_non_cse_count` INT(11) NOT NULL DEFAULT 0 AFTER `has_unresolved_non_cse_items`");
        }
        if ($this->db->table_exists($ppmp_table)) {
            $index_exists = false;
            $indexes = $this->db->query("SHOW INDEX FROM `" . $ppmp_table . "` WHERE Key_name = 'procurement_ppmp_cost_center_unique'")->result_array();
            if (!empty($indexes)) {
                $index_exists = true;
            }
            if (!$index_exists) {
                $this->db->query("ALTER TABLE `" . $ppmp_table . "` ADD UNIQUE KEY `procurement_ppmp_cost_center_unique` (`cost_center`)");
            }
        }
        $fund_sources_table = db_prefix() . 'procurement_fund_sources';
        if ($this->db->table_exists($fund_sources_table) && !$this->db->field_exists('parent_id', $fund_sources_table)) {
            $this->db->query("ALTER TABLE `" . $fund_sources_table . "` ADD `parent_id` INT(11) NULL AFTER `code`");
        }
        if ($this->db->table_exists($fund_sources_table)) {
            $fund_parent_index_exists = !empty($this->db->query("SHOW INDEX FROM `" . $fund_sources_table . "` WHERE Key_name = 'procurement_fund_sources_parent_idx'")->result_array());
            if (!$fund_parent_index_exists) {
                $this->db->query("ALTER TABLE `" . $fund_sources_table . "` ADD KEY `procurement_fund_sources_parent_idx` (`parent_id`)");
            }
        }
        $ppmp_sequence_table = db_prefix() . 'procurement_ppmp_sequence_counters';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $ppmp_sequence_table . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `sequence_year` INT(11) NOT NULL,
            `scope_type` VARCHAR(30) NOT NULL,
            `scope_key` VARCHAR(190) NOT NULL,
            `current_value` INT(11) NOT NULL DEFAULT 0,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `procurement_ppmp_sequence_scope_unique` (`sequence_year`,`scope_type`,`scope_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $item_attachments = db_prefix() . 'procurement_ppmp_item_attachments';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $item_attachments . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `ppmp_item_id` INT(11) NOT NULL,
            `ppmp_id` INT(11) NOT NULL,
            `file_name` VARCHAR(500) NOT NULL,
            `original_name` VARCHAR(500) NOT NULL,
            `file_type` VARCHAR(100) NULL,
            `file_size` INT(11) DEFAULT 0,
            `uploaded_by` INT(11) NOT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `ppmp_item_id` (`ppmp_item_id`),
            KEY `ppmp_id` (`ppmp_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $item_reviews = db_prefix() . 'procurement_ppmp_item_reviews';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $item_reviews . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `ppmp_id` INT(11) NOT NULL,
            `ppmp_item_id` INT(11) NOT NULL,
            `original_payload` LONGTEXT NULL,
            `reviewed_payload` LONGTEXT NULL,
            `resolution_type` VARCHAR(50) NOT NULL DEFAULT 'pending_review',
            `matched_catalog_item_id` INT(11) NULL,
            `review_status` VARCHAR(50) NOT NULL DEFAULT 'pending',
            `review_notes` TEXT NULL,
            `reviewed_by` INT(11) NULL,
            `reviewed_at` DATETIME NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `procurement_ppmp_item_review_unique` (`ppmp_item_id`),
            KEY `ppmp_id` (`ppmp_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $item_review_logs = db_prefix() . 'procurement_ppmp_item_review_logs';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $item_review_logs . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `ppmp_id` INT(11) NOT NULL,
            `ppmp_item_id` INT(11) NOT NULL,
            `staff_id` INT(11) NOT NULL,
            `action_key` VARCHAR(100) NOT NULL,
            `message` TEXT NOT NULL,
            `context_payload` LONGTEXT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `ppmp_id` (`ppmp_id`),
            KEY `ppmp_item_id` (`ppmp_item_id`),
            KEY `staff_id` (`staff_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . db_prefix() . "procurement_ppmp_attention_states` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `ppmp_id` INT(11) NOT NULL,
            `staff_id` INT(11) NOT NULL,
            `stage_key` VARCHAR(120) NOT NULL,
            `assignment_fingerprint` VARCHAR(64) NOT NULL,
            `first_seen_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `read_at` DATETIME NULL,
            `unread_override` TINYINT(1) NOT NULL DEFAULT 0,
            `last_opened_at` DATETIME NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            UNIQUE KEY `procurement_ppmp_attention_unique` (`ppmp_id`,`staff_id`,`stage_key`,`assignment_fingerprint`),
            KEY `staff_id` (`staff_id`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $project_titles = db_prefix() . 'procurement_project_titles';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $project_titles . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `name` TEXT NOT NULL,
            `source_type` VARCHAR(30) NOT NULL DEFAULT 'admin',
            `show_in_dropdown` TINYINT(1) NOT NULL DEFAULT 1,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_by` INT(11) NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `source_type` (`source_type`),
            KEY `show_in_dropdown` (`show_in_dropdown`),
            KEY `is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $project_title_prefixes = db_prefix() . 'procurement_project_title_prefixes';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $project_title_prefixes . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `name` VARCHAR(255) NOT NULL,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `is_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        $modes_table = db_prefix() . 'procurement_modes';
        if ($this->db->table_exists($modes_table) && !$this->db->field_exists('mode_group', $modes_table)) {
            $this->db->query("ALTER TABLE `" . $modes_table . "` ADD `mode_group` VARCHAR(120) NULL AFTER `description`");
        }
        $mode_requirements = db_prefix() . 'procurement_mode_documentary_requirements';
        $this->db->query("CREATE TABLE IF NOT EXISTS `" . $mode_requirements . "` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `mode_id` INT(11) NOT NULL,
            `requirement_text` TEXT NOT NULL,
            `document_code` VARCHAR(120) NULL,
            `is_required_for_vendor_quotation` TINYINT(1) NOT NULL DEFAULT 0,
            `requires_registration_date` TINYINT(1) NOT NULL DEFAULT 0,
            `requires_expiration_date` TINYINT(1) NOT NULL DEFAULT 0,
            `sort_order` INT(11) NOT NULL DEFAULT 0,
            `is_active` TINYINT(1) NOT NULL DEFAULT 1,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `mode_id` (`mode_id`),
            KEY `sort_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        if ($this->db->table_exists($mode_requirements) && !$this->db->field_exists('document_code', $mode_requirements)) {
            $this->db->query("ALTER TABLE `" . $mode_requirements . "` ADD `document_code` VARCHAR(120) NULL AFTER `requirement_text`");
        }
        if ($this->db->table_exists($mode_requirements) && !$this->db->field_exists('is_required_for_vendor_quotation', $mode_requirements)) {
            $this->db->query("ALTER TABLE `" . $mode_requirements . "` ADD `is_required_for_vendor_quotation` TINYINT(1) NOT NULL DEFAULT 0 AFTER `document_code`");
        }
        if ($this->db->table_exists($mode_requirements) && !$this->db->field_exists('requires_registration_date', $mode_requirements)) {
            $this->db->query("ALTER TABLE `" . $mode_requirements . "` ADD `requires_registration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_required_for_vendor_quotation`");
        }
        if ($this->db->table_exists($mode_requirements) && !$this->db->field_exists('requires_expiration_date', $mode_requirements)) {
            $this->db->query("ALTER TABLE `" . $mode_requirements . "` ADD `requires_expiration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `requires_registration_date`");
        }
        $this->seed_default_project_titles();
        $this->seed_default_project_title_prefixes();
        $this->seed_default_procurement_modes_with_requirements();
        $this->backfill_requirement_document_codes();
    }

    // ─── Seed data ───────────────────────────────────────────────

    /**
     * Returns the list of default procurement project title strings used during seeding.
     * @return string[]
     */
    protected function get_default_project_titles_seed()
    {
        return [
            'Supply and Delivery of various common-use office supplies such as bond paper (A4 and legal), pens, markers, highlighters, staplers and staples, paper clips, fasteners, folders, envelopes, record books, correction tape, sticky notes, tapes, scissors, glue, and other consumable materials necessary for the daily administrative and operational requirements of the agency for the year 2026',
            'Supply and Delivery of Janitorial supplies needed to maintain the cleanliness and orderliness of the Procurement Office and BAC Secretariat Office for the year 2026',
            'Supply and Delivery of IT supplies such as printer ink, toner, flash drives, external drives, computer accessories, cables, and other related consumables needed for office operations for the year 2026',
            'Supply and Delivery of fuel for use in official business travel and for the operation of the procuring entity\'s vehicles used in day-to-day procurement activities; provision of catering services for official activities, meetings, and other events',
            'Supply, delivery, installation, configuration, and testing of professional-grade video conferencing equipment, including a Pan-Tilt-Zoom (PTZ) camera, dedicated camera controller, and all necessary accessories to ensure full system functionality. The equipment will support high-quality virtual meetings, remote presentations, hybrid conferences, and digital communication requirements essential to operations.',
            'Supply, delivery, and testing of brand-new high-end laptop computer to be used in the operations of public bidding. The laptops will support the preparation of bidding documents, evaluation of submissions, communication with suppliers, and other related procurement activities.',
            'Supply, delivery, and testing of a Network Attached Storage (NAS) system to be used for storing, organizing, and securing files related to public bidding operations. The NAS shall support reliable file sharing, centralized storage, and data management for procurement documents.',
            'Supply, delivery, and testing of a document scanner to support procurement operations. The scanner will be used for digitizing procurement files, bidding documents, records, and other related materials to improve document management, accessibility, and archiving.',
        ];
    }

    /**
     * Returns the admin-managed prefixes shown when the PPMP form is switched to manual-title mode.
     * Comment added so future admins can replace or expand the builder list safely.
     * @return string[]
     */
    protected function get_default_project_title_prefixes_seed()
    {
        return [
            'Supply and Delivery of',
            'Procurement of',
            'Purchase of',
            'Provision of',
            'Acquisition of',
            'Installation of',
            'Repair and Maintenance of',
            'Lease / Rental of',
            'Upgrade of',
            'Development of',
            'Design and Installation of',
            'Supply, Delivery and Installation of',
            'Supply and Delivery with Configuration of',
            'Printing and Delivery of',
            'Catering Services for',
            'Subscription to',
            'Construction of',
            'Rehabilitation of',
            'Improvement of',
            'Supply, Delivery, Testing and Installation of',
            'Payment of',
        ];
    }

    /**
     * Normalises a project title source type to one of the allowed values: 'default_seed', 'admin', or 'user'.
     * Defaults to 'admin' for any unrecognised input.
     * @param string $source_type
     * @return string
     */
    protected function normalize_project_title_source($source_type)
    {
        $source_type = strtolower(trim((string) $source_type));
        if (!in_array($source_type, ['default_seed', 'admin', 'user'], true)) {
            $source_type = 'admin';
        }

        return $source_type;
    }

    /**
     * Normalises a mode-group string to either 'BIDS AND AWARDS COMMITTEE' or 'PROCUREMENT DIVISION'.
     * @param string $group
     * @return string
     */
    protected function normalize_procurement_mode_group($group)
    {
        $group = strtoupper(trim((string) $group));
        if ($group === 'BIDS AND AWARDS COMMITTEE') {
            return 'BIDS AND AWARDS COMMITTEE';
        }

        return 'PROCUREMENT DIVISION';
    }

    /**
     * Returns the canonical list of procurement modes (with codes, groups, and documentary requirements)
     * used to seed or sync the procurement_modes and procurement_mode_documentary_requirements tables.
     * @return array[]
     */
    protected function get_default_procurement_mode_seed()
    {
        return [
            [
                'name' => 'SMALL VALUE PROCUREMENT [ SEC. 34 ]',
                'code' => 'SVP_SEC34',
                'mode_group' => 'PROCUREMENT DIVISION',
                'legacy_codes' => ['SVP2'],
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Income / Business Tax Return (for ABC\'s above Php 500,000.00)',
                    'Omnibus Sworn Statement (for ABC\'s above Php 200,000.00)',
                    'Philippine Contractors Accreditation Board License (Infrastructure)',
                    'Professional License/Curriculum Vitae (Consulting Services)',
                ],
            ],
            [
                'name' => 'NP-LEASE OF REAL PROPERTY AND VENUE [ SEC. 35.9 ]',
                'code' => 'NP_LEASE_35_9',
                'mode_group' => 'PROCUREMENT DIVISION',
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Income / Business Tax Return',
                ],
            ],
            [
                'name' => 'NP-EMERGENCY CASES [ SEC. 35.2 ]',
                'code' => 'NP_EMERGENCY_35_2',
                'mode_group' => 'PROCUREMENT DIVISION',
                'legacy_codes' => ['NP-E'],
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Income / Business Tax Return (for ABC\'s above Php 500,000.00)',
                    'Omnibus Sworn Statement (for ABC\'s above Php 500,000.00)',
                    'Philippine Contractors Accreditation Board License (Infrastructure)',
                    'Net Financial Contracting Capacity (Infrastructure for ABC\'s above Php 500,000.00)',
                ],
            ],
            [
                'name' => 'NP-DIRECT RETAIL PURCHASE OF POL, E-CHARGING DEVICES, AND ONLINE SUBSCRIPTION [ SEC. 35.13 ]',
                'code' => 'NP_DIRECT_RETAIL_35_13',
                'mode_group' => 'PROCUREMENT DIVISION',
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Income / Business Tax Return (for ABC\'s above Php 500,000.00)',
                    'Omnibus Sworn Statement (for ABC\'s above Php 500,000.00)',
                ],
            ],
            [
                'name' => 'DIRECT CONTRACTING [ SEC. 31 ]',
                'code' => 'DC_SEC31',
                'mode_group' => 'PROCUREMENT DIVISION',
                'legacy_codes' => ['DC'],
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Income / Business Tax Return (for ABC\'s above Php 500,000.00)',
                    'Certification of no other supplier selling at lower price (Exclusive Distributor)',
                    'Apostille Documents or Red Ribbon Certificate issued by the Philippine Consul where the manufacture is located. (Exclusive Distributor)',
                ],
            ],
            [
                'name' => 'NP-AGENCY-TO-AGENCY [ SEC. 35.5 ] CLSU IN-HOUSE',
                'code' => 'NP_A2A_CLSU_INHOUSE',
                'mode_group' => 'PROCUREMENT DIVISION',
                'requirements' => [
                    'No Eligibility and Other Requirements needed.',
                ],
            ],
            [
                'name' => 'NP-SCIENTIFIC, SCHOLARLY OR ARTISTIC WORK, EXCLUSIVE TECH. AND MEDIA SVCS [ SEC. 35.6 ]',
                'code' => 'NP_SCIENTIFIC_35_6',
                'mode_group' => 'BIDS AND AWARDS COMMITTEE',
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Income / Business Tax Return (for ABC\'s above Php 500,000.00)',
                    'Requirements under Section 53.6 of the IRR of RA No. 9184 will not apply to artists such as singer, performer, poet, writer, painter, and sculptor who are not engaged in business.',
                ],
            ],
            [
                'name' => 'NP-COMMUNITY PARTICIPATION LOCAL FARMER [ SEC. 35.11 ]',
                'code' => 'NP_LOCAL_FARMER_35_11',
                'mode_group' => 'PROCUREMENT DIVISION',
                'requirements' => [
                    'Certification that the local farmer is in the Registry System for Basic Sectors in Agriculture (RSBSA) or photocopy of the RSBSA identification card.',
                ],
            ],
            [
                'name' => 'NP-COMMUNITY PARTICIPATION FISHERFOLK [ SEC. 35.11 ]',
                'code' => 'NP_FISHERFOLK_35_11',
                'mode_group' => 'PROCUREMENT DIVISION',
                'requirements' => [
                    'Certification that the local fisherfolk is registered in the National Program for Municipal Fisherfolk Registration (FishR) or photocopy of the FishR identification card.',
                ],
            ],
            [
                'name' => 'NP-ADJACENT OR CONTIGUOUS [ SEC. 35.4 ]',
                'code' => 'NP_ADJ_CONTIG_35_4',
                'mode_group' => 'BIDS AND AWARDS COMMITTEE',
                'requirements' => [
                    'Philippine Contractors Accreditation Board License (Infrastructure)',
                    'Net Financial Contracting Capacity (Infrastructure for ABC\'s above Php 500,000.00)',
                    'Professional License/Curriculum Vitae (Consulting Services)',
                ],
            ],
            [
                'name' => 'NP-HIGHLY TECHNICAL CONSULTANTS [ SEC. 35.7 ]',
                'code' => 'NP_HTC_35_7',
                'mode_group' => 'BIDS AND AWARDS COMMITTEE',
                'requirements' => [
                    'If no Mayor\'s Permit, BIR Certificate of Registration (Individual Consultant)',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Professional License/Curriculum Vitae (Consulting Services)',
                ],
            ],
            [
                'name' => 'NP-TAKE-OVER OF CONTRACTS [ SEC. 35.3 ]',
                'code' => 'NP_TAKEOVER_35_3',
                'mode_group' => 'BIDS AND AWARDS COMMITTEE',
                'requirements' => [
                    'Valid and Current Mayor\'s / Business Permit',
                    'Valid and Current PhilGEPS Registration Certificate / Number',
                    'Professional License/Curriculum Vitae (Consulting Services)',
                    'Philippine Contractors Accreditation Board License (Infrastructure)',
                    'Net Financial Contracting Capacity (Infrastructure)',
                ],
            ],
            [
                'name' => 'NP-AGENCY-TO-AGENCY [ SEC. 35.5 ] GOVERNMENT AGENCY OUTSIDE CLSU',
                'code' => 'NP_A2A_GOV_OUTSIDE_CLSU',
                'mode_group' => 'PROCUREMENT DIVISION',
                'legacy_codes' => ['A2A'],
                'requirements' => [
                    'Certification issued by the supplying agency stating that the agency is authorized to sell the produce, sell the items, or undertake the project.',
                    'Certification that the goods/services are within the supplying agency\'s legal mandate.',
                    'Written certification that the supplying agency has the technical capability, manpower, equipment, and experience.',
                    'Written certification that the supplying agency can deliver the project within the required timeframe.',
                ],
            ],
        ];
    }

    /**
     * Upserts all default procurement modes and their documentary requirements from the seed list.
     * Soft-deletes (marks is_active = 0) any requirements no longer present in the seed, and
     * deactivates legacy mode codes that have been superseded.
     */
    protected function seed_default_procurement_modes_with_requirements()
    {
        $modes_table = db_prefix() . 'procurement_modes';
        $requirements_table = db_prefix() . 'procurement_mode_documentary_requirements';
        if (!$this->db->table_exists($modes_table) || !$this->db->table_exists($requirements_table)) {
            return;
        }

        foreach ($this->get_default_procurement_mode_seed() as $index => $mode) {
            $record = null;
            $code = trim((string) ($mode['code'] ?? ''));
            if ($code !== '') {
                $record = $this->db->where('code', $code)->get($modes_table)->row_array();
            }
            if (!$record && !empty($mode['legacy_codes'])) {
                $record = $this->db->where_in('code', (array) $mode['legacy_codes'])->order_by('id', 'ASC')->get($modes_table)->row_array();
            }
            if (!$record) {
                $record = $this->db->where('LOWER(TRIM(name)) = ' . $this->db->escape(mb_strtolower(trim((string) $mode['name']))), null, false)
                    ->get($modes_table)
                    ->row_array();
            }

            $payload = [
                'name' => trim((string) $mode['name']),
                'code' => $code,
                'mode_group' => $this->normalize_procurement_mode_group($mode['mode_group'] ?? ''),
                'sort_order' => $index + 1,
                'is_active' => 1,
            ];

            if ($record) {
                $this->db->where('id', (int) $record['id'])->update($modes_table, $payload);
                $mode_id = (int) $record['id'];
            } else {
                $this->db->insert($modes_table, $payload);
                $mode_id = (int) $this->db->insert_id();
            }

            $existing_requirements = $this->db->where('mode_id', $mode_id)->get($requirements_table)->result_array();
            $existing_map = [];
            foreach ($existing_requirements as $row) {
                $existing_map[mb_strtolower(trim((string) ($row['requirement_text'] ?? '')))] = (int) ($row['id'] ?? 0);
            }

            foreach ((array) ($mode['requirements'] ?? []) as $req_index => $requirement) {
                $requirement = trim((string) $requirement);
                if ($requirement === '') {
                    continue;
                }
                $normalized = mb_strtolower($requirement);
                $req_payload = [
                    'mode_id' => $mode_id,
                    'requirement_text' => $requirement,
                    'document_code' => $this->normalize_requirement_document_code($requirement, $mode_id, $req_index + 1),
                    'sort_order' => $req_index + 1,
                    'is_active' => 1,
                ];
                if (isset($existing_map[$normalized])) {
                    $this->db->where('id', $existing_map[$normalized])->update($requirements_table, $req_payload);
                    unset($existing_map[$normalized]);
                } else {
                    $this->db->insert($requirements_table, $req_payload);
                }
            }

            if (!empty($existing_map)) {
                $this->db->where_in('id', array_values($existing_map))->update($requirements_table, ['is_active' => 0]);
            }
        }

        $legacy_inactive_codes = ['PB', 'SVP', 'RO', 'NP-SVP', 'NP-TFB', 'ALT'];
        if (!empty($legacy_inactive_codes)) {
            $this->db->where_in('code', $legacy_inactive_codes)->update($modes_table, ['is_active' => 0]);
        }
    }

    protected function normalize_requirement_document_code($requirement, $mode_id = 0, $fallback_index = 0)
    {
        $document_code = preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower(trim((string) $requirement)));
        $document_code = trim((string) $document_code, '_');
        if ($document_code === '') {
            $document_code = 'requirement_' . (int) $mode_id . '_' . (int) $fallback_index;
        }

        return $document_code;
    }

    protected function backfill_requirement_document_codes()
    {
        $table = db_prefix() . 'procurement_mode_documentary_requirements';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $rows = $this->db->select('id, mode_id, requirement_text, document_code')
            ->from($table)
            ->get()
            ->result_array();

        foreach ($rows as $index => $row) {
            if (trim((string) ($row['document_code'] ?? '')) !== '') {
                continue;
            }

            $this->db->where('id', (int) ($row['id'] ?? 0))->update($table, [
                'document_code' => $this->normalize_requirement_document_code($row['requirement_text'] ?? '', (int) ($row['mode_id'] ?? 0), $index + 1),
            ]);
        }
    }

    /**
     * Inserts or updates default project title rows in procurement_project_titles.
     * Existing titles are matched case-insensitively and refreshed; new titles are inserted.
     */
    protected function seed_default_project_titles()
    {
        $table = db_prefix() . 'procurement_project_titles';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $existing = $this->db->select('id, name')
            ->from($table)
            ->get()
            ->result_array();
        $existing_map = [];
        foreach ($existing as $row) {
            $existing_map[mb_strtolower(trim((string) ($row['name'] ?? '')))] = (int) ($row['id'] ?? 0);
        }

        foreach ($this->get_default_project_titles_seed() as $index => $title) {
            $normalized = mb_strtolower(trim($title));
            if (isset($existing_map[$normalized])) {
                $this->db->where('id', $existing_map[$normalized])->update($table, [
                    'source_type' => 'default_seed',
                    'show_in_dropdown' => 1,
                    'is_active' => 1,
                    'sort_order' => $index + 1,
                ]);
                continue;
            }

            $this->db->insert($table, [
                'name' => $title,
                'source_type' => 'default_seed',
                'show_in_dropdown' => 1,
                'sort_order' => $index + 1,
                'is_active' => 1,
            ]);
        }
    }

    /**
     * Inserts or updates the default manual-title prefix rows used by the PPMP form builder.
     */
    protected function seed_default_project_title_prefixes()
    {
        $table = db_prefix() . 'procurement_project_title_prefixes';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $existing = $this->db->select('id, name')
            ->from($table)
            ->get()
            ->result_array();
        $existing_map = [];
        foreach ($existing as $row) {
            $existing_map[mb_strtolower(trim((string) ($row['name'] ?? '')))] = (int) ($row['id'] ?? 0);
        }

        foreach ($this->get_default_project_title_prefixes_seed() as $index => $title_prefix) {
            $normalized = mb_strtolower(trim($title_prefix));
            if (isset($existing_map[$normalized])) {
                $this->db->where('id', $existing_map[$normalized])->update($table, [
                    'is_active' => 1,
                    'sort_order' => $index + 1,
                ]);
                continue;
            }

            $this->db->insert($table, [
                'name' => $title_prefix,
                'sort_order' => $index + 1,
                'is_active' => 1,
            ]);
        }
    }
}
