<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Module Install Script
 * Creates all necessary database tables
 */

// ─── Settings Table ──────────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_settings')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_settings` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `setting_key` VARCHAR(255) NOT NULL,
        `setting_value` TEXT NULL,
        `setting_group` VARCHAR(100) DEFAULT 'general',
        PRIMARY KEY (`id`),
        UNIQUE KEY `setting_key` (`setting_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    // Default settings
    $defaults = [
        ['procurement_control_prefix', 'PPMP', 'general'],
        ['procurement_control_format', '{PREFIX}-{YEAR}-{SEQ}', 'general'],
        ['procurement_sequence_start', '1', 'general'],
        ['procurement_sequence_pad', '5', 'general'],
        ['procurement_allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif', 'uploads'],
        ['procurement_max_file_size', '10', 'uploads'],
        ['procurement_pre_procurement_options', 'Yes,No,N/A', 'dropdowns'],
        ['procurement_ppmp_auto_number', '1', 'general'],
        ['procurement_enable_vp_recommendation', '1', 'general'],
        ['procurement_enable_president_approval', '1', 'general'],
    ];

    foreach ($defaults as $d) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_settings` (`setting_key`, `setting_value`, `setting_group`) VALUES ('" . $d[0] . "', '" . $d[1] . "', '" . $d[2] . "');");
    }
}

$default_settings = [
    ['procurement_enable_vp_recommendation', '1', 'general'],
    ['procurement_enable_president_approval', '1', 'general'],
];

foreach ($default_settings as $setting_row) {
    $exists = $CI->db->where('setting_key', $setting_row[0])->count_all_results(db_prefix() . 'procurement_settings');
    if (!$exists) {
        $CI->db->insert(db_prefix() . 'procurement_settings', [
            'setting_key'   => $setting_row[0],
            'setting_value' => $setting_row[1],
            'setting_group' => $setting_row[2],
        ]);
    }
}

// ─── Categories Table ────────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_categories')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_categories` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `description` TEXT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT(11) DEFAULT 0,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $cats = ['Office Supplies', 'IT Equipment', 'Furniture', 'Vehicles', 'Construction Materials',
             'Medical Supplies', 'Laboratory Equipment', 'Books and References', 'Janitorial Supplies', 'Others'];
    foreach ($cats as $i => $c) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_categories` (`name`, `sort_order`) VALUES ('" . $c . "', " . ($i + 1) . ");");
    }
}

// ─── General Descriptions Table ──────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_general_descriptions')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_general_descriptions` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT(11) DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $descs = ['Common-Use Supplies and Equipment (CSE)', 'Non-Common Supplies and Equipment',
              'Consulting Services', 'General Services', 'Infrastructure', 'Goods'];
    foreach ($descs as $i => $d) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_general_descriptions` (`name`, `sort_order`) VALUES ('" . $d . "', " . ($i + 1) . ");");
    }
}

// ─── Project Types Table ─────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_project_types')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_project_types` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT(11) DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $types = ['Capital Outlay', 'MOOE (Maintenance and Other Operating Expenses)',
              'Personal Services', 'Financial Expenses'];
    foreach ($types as $i => $t) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_project_types` (`name`, `sort_order`) VALUES ('" . $t . "', " . ($i + 1) . ");");
    }
}

// ─── Procurement Modes Table ─────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_modes')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_modes` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `code` VARCHAR(50) NULL,
        `description` TEXT NULL,
        `mode_group` VARCHAR(120) NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT(11) DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('mode_group', db_prefix() . 'procurement_modes')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_modes` ADD `mode_group` VARCHAR(120) NULL AFTER `description`;");
}
if (!$CI->db->table_exists(db_prefix() . 'procurement_mode_documentary_requirements')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_mode_documentary_requirements` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `mode_id` INT(11) NOT NULL,
        `requirement_text` TEXT NOT NULL,
        `sort_order` INT(11) NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `mode_id` (`mode_id`),
        KEY `sort_order` (`sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

$procurement_mode_seed = [
    ['name' => 'SMALL VALUE PROCUREMENT [ SEC. 34 ]', 'code' => 'SVP_SEC34', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Income / Business Tax Return (for ABC\'s above Php 500,000.00)', 'Omnibus Sworn Statement (for ABC\'s above Php 200,000.00)', 'Philippine Contractors Accreditation Board License (Infrastructure)', 'Professional License/Curriculum Vitae (Consulting Services)']],
    ['name' => 'NP-LEASE OF REAL PROPERTY AND VENUE [ SEC. 35.9 ]', 'code' => 'NP_LEASE_35_9', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Income / Business Tax Return']],
    ['name' => 'NP-EMERGENCY CASES [ SEC. 35.2 ]', 'code' => 'NP_EMERGENCY_35_2', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Income / Business Tax Return (for ABC\'s above Php 500,000.00)', 'Omnibus Sworn Statement (for ABC\'s above Php 500,000.00)', 'Philippine Contractors Accreditation Board License (Infrastructure)', 'Net Financial Contracting Capacity (Infrastructure for ABC\'s above Php 500,000.00)']],
    ['name' => 'NP-DIRECT RETAIL PURCHASE OF POL, E-CHARGING DEVICES, AND ONLINE SUBSCRIPTION [ SEC. 35.13 ]', 'code' => 'NP_DIRECT_RETAIL_35_13', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Income / Business Tax Return (for ABC\'s above Php 500,000.00)', 'Omnibus Sworn Statement (for ABC\'s above Php 500,000.00)']],
    ['name' => 'DIRECT CONTRACTING [ SEC. 31 ]', 'code' => 'DC_SEC31', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Income / Business Tax Return (for ABC\'s above Php 500,000.00)', 'Certification of no other supplier selling at lower price (Exclusive Distributor)', 'Apostille Documents or Red Ribbon Certificate issued by the Philippine Consul where the manufacture is located. (Exclusive Distributor)']],
    ['name' => 'NP-AGENCY-TO-AGENCY [ SEC. 35.5 ] CLSU IN-HOUSE', 'code' => 'NP_A2A_CLSU_INHOUSE', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['No Eligibility and Other Requirements needed.']],
    ['name' => 'NP-SCIENTIFIC, SCHOLARLY OR ARTISTIC WORK, EXCLUSIVE TECH. AND MEDIA SVCS [ SEC. 35.6 ]', 'code' => 'NP_SCIENTIFIC_35_6', 'mode_group' => 'BIDS AND AWARDS COMMITTEE', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Income / Business Tax Return (for ABC\'s above Php 500,000.00)', 'Requirements under Section 53.6 of the IRR of RA No. 9184 will not apply to artists such as singer, performer, poet, writer, painter, and sculptor who are not engaged in business.']],
    ['name' => 'NP-COMMUNITY PARTICIPATION LOCAL FARMER [ SEC. 35.11 ]', 'code' => 'NP_LOCAL_FARMER_35_11', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Certification that the local farmer is in the Registry System for Basic Sectors in Agriculture (RSBSA) or photocopy of the RSBSA identification card.']],
    ['name' => 'NP-COMMUNITY PARTICIPATION FISHERFOLK [ SEC. 35.11 ]', 'code' => 'NP_FISHERFOLK_35_11', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Certification that the local fisherfolk is registered in the National Program for Municipal Fisherfolk Registration (FishR) or photocopy of the FishR identification card.']],
    ['name' => 'NP-ADJACENT OR CONTIGUOUS [ SEC. 35.4 ]', 'code' => 'NP_ADJ_CONTIG_35_4', 'mode_group' => 'BIDS AND AWARDS COMMITTEE', 'requirements' => ['Philippine Contractors Accreditation Board License (Infrastructure)', 'Net Financial Contracting Capacity (Infrastructure for ABC\'s above Php 500,000.00)', 'Professional License/Curriculum Vitae (Consulting Services)']],
    ['name' => 'NP-HIGHLY TECHNICAL CONSULTANTS [ SEC. 35.7 ]', 'code' => 'NP_HTC_35_7', 'mode_group' => 'BIDS AND AWARDS COMMITTEE', 'requirements' => ['If no Mayor\'s Permit, BIR Certificate of Registration (Individual Consultant)', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Professional License/Curriculum Vitae (Consulting Services)']],
    ['name' => 'NP-TAKE-OVER OF CONTRACTS [ SEC. 35.3 ]', 'code' => 'NP_TAKEOVER_35_3', 'mode_group' => 'BIDS AND AWARDS COMMITTEE', 'requirements' => ['Valid and Current Mayor\'s / Business Permit', 'Valid and Current PhilGEPS Registration Certificate / Number', 'Professional License/Curriculum Vitae (Consulting Services)', 'Philippine Contractors Accreditation Board License (Infrastructure)', 'Net Financial Contracting Capacity (Infrastructure)']],
    ['name' => 'NP-AGENCY-TO-AGENCY [ SEC. 35.5 ] GOVERNMENT AGENCY OUTSIDE CLSU', 'code' => 'NP_A2A_GOV_OUTSIDE_CLSU', 'mode_group' => 'PROCUREMENT DIVISION', 'requirements' => ['Certification issued by the supplying agency stating that the agency is authorized to sell the produce, sell the items, or undertake the project.', 'Certification that the goods/services are within the supplying agency\'s legal mandate.', 'Written certification that the supplying agency has the technical capability, manpower, equipment, and experience.', 'Written certification that the supplying agency can deliver the project within the required timeframe.']],
];
foreach ($procurement_mode_seed as $i => $mode_seed) {
    $row = $CI->db->where('code', $mode_seed['code'])->get(db_prefix() . 'procurement_modes')->row();
    $payload = [
        'name' => $mode_seed['name'],
        'code' => $mode_seed['code'],
        'mode_group' => $mode_seed['mode_group'],
        'sort_order' => $i + 1,
        'is_active' => 1,
    ];
    if ($row) {
        $CI->db->where('id', (int) $row->id)->update(db_prefix() . 'procurement_modes', $payload);
        $mode_id = (int) $row->id;
    } else {
        $CI->db->insert(db_prefix() . 'procurement_modes', $payload);
        $mode_id = (int) $CI->db->insert_id();
    }

    foreach ($mode_seed['requirements'] as $req_index => $requirement_text) {
        $req_exists = $CI->db->query("SELECT id FROM `" . db_prefix() . "procurement_mode_documentary_requirements` WHERE mode_id = " . $mode_id . " AND LOWER(TRIM(requirement_text)) = " . $CI->db->escape(strtolower(trim($requirement_text))) . " LIMIT 1")->row();
        $req_payload = [
            'mode_id' => $mode_id,
            'requirement_text' => $requirement_text,
            'sort_order' => $req_index + 1,
            'is_active' => 1,
        ];
        if ($req_exists) {
            $CI->db->where('id', (int) $req_exists->id)->update(db_prefix() . 'procurement_mode_documentary_requirements', $req_payload);
        } else {
            $CI->db->insert(db_prefix() . 'procurement_mode_documentary_requirements', $req_payload);
        }
    }
}

// ─── Fund Sources Table ──────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_fund_sources')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_fund_sources` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `code` VARCHAR(50) NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT(11) DEFAULT 0,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $sources = [
        ['General Appropriation Act (GAA)', 'GAA'],
        ['Income/Revenue', 'INC'],
        ['Special Trust Fund', 'STF'],
        ['Continuing Appropriation', 'CA'],
        ['Supplemental Budget', 'SB'],
        ['External/Foreign Funded', 'EFF'],
    ];
    foreach ($sources as $i => $s) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_fund_sources` (`name`, `code`, `sort_order`) VALUES ('" . $s[0] . "', '" . $s[1] . "', " . ($i + 1) . ");");
    }
}

// ─── Departments / Divisions Table ───────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_departments')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_departments` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `abbreviation` VARCHAR(20) NULL,
        `code` VARCHAR(50) NULL,
        `vp_area` VARCHAR(100) NULL COMMENT 'Administration, Academic Affairs, Business Affairs, Research and Extension',
        `parent_id` INT(11) DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('abbreviation', db_prefix() . 'procurement_departments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_departments` ADD `abbreviation` VARCHAR(20) NULL AFTER `name`;");
}

// ─── Project / Procurement Titles Table ─────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_project_titles')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_project_titles` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

$project_titles_seed = [
    'Supply and Delivery of various common-use office supplies such as bond paper (A4 and legal), pens, markers, highlighters, staplers and staples, paper clips, fasteners, folders, envelopes, record books, correction tape, sticky notes, tapes, scissors, glue, and other consumable materials necessary for the daily administrative and operational requirements of the agency for the year 2026',
    'Supply and Delivery of Janitorial supplies needed to maintain the cleanliness and orderliness of the Procurement Office and BAC Secretariat Office for the year 2026',
    'Supply and Delivery of IT supplies such as printer ink, toner, flash drives, external drives, computer accessories, cables, and other related consumables needed for office operations for the year 2026',
    'Supply and Delivery of fuel for use in official business travel and for the operation of the procuring entity’s vehicles used in day-to-day procurement activities; provision of catering services for official activities, meetings, and other events',
    'Supply, delivery, installation, configuration, and testing of professional-grade video conferencing equipment, including a Pan-Tilt-Zoom (PTZ) camera, dedicated camera controller, and all necessary accessories to ensure full system functionality. The equipment will support high-quality virtual meetings, remote presentations, hybrid conferences, and digital communication requirements essential to operations.',
    'Supply, delivery, and testing of brand-new high-end laptop computer to be used in the operations of public bidding. The laptops will support the preparation of bidding documents, evaluation of submissions, communication with suppliers, and other related procurement activities.',
    'Supply, delivery, and testing of a Network Attached Storage (NAS) system to be used for storing, organizing, and securing files related to public bidding operations. The NAS shall support reliable file sharing, centralized storage, and data management for procurement documents.',
    'Supply, delivery, and testing of a document scanner to support procurement operations. The scanner will be used for digitizing procurement files, bidding documents, records, and other related materials to improve document management, accessibility, and archiving.',
];
foreach ($project_titles_seed as $i => $title) {
    $exists = $CI->db->query("SELECT id FROM `" . db_prefix() . "procurement_project_titles` WHERE LOWER(TRIM(name)) = " . $CI->db->escape(strtolower(trim($title))) . " LIMIT 1")->row();
    if ($exists) {
        $CI->db->where('id', (int) $exists->id)->update(db_prefix() . 'procurement_project_titles', [
            'source_type' => 'default_seed',
            'show_in_dropdown' => 1,
            'sort_order' => $i + 1,
            'is_active' => 1,
        ]);
        continue;
    }

    $CI->db->insert(db_prefix() . 'procurement_project_titles', [
        'name' => $title,
        'source_type' => 'default_seed',
        'show_in_dropdown' => 1,
        'sort_order' => $i + 1,
        'is_active' => 1,
    ]);
}

// ─── Project Title Prefixes Table ───────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_project_title_prefixes')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_project_title_prefixes` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `name` VARCHAR(255) NOT NULL,
        `sort_order` INT(11) NOT NULL DEFAULT 0,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `is_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

$project_title_prefix_seed = [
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
foreach ($project_title_prefix_seed as $i => $title_prefix) {
    $exists = $CI->db->query("SELECT id FROM `" . db_prefix() . "procurement_project_title_prefixes` WHERE LOWER(TRIM(name)) = " . $CI->db->escape(strtolower(trim($title_prefix))) . " LIMIT 1")->row();
    if ($exists) {
        $CI->db->where('id', (int) $exists->id)->update(db_prefix() . 'procurement_project_title_prefixes', [
            'sort_order' => $i + 1,
            'is_active' => 1,
        ]);
        continue;
    }

    $CI->db->insert(db_prefix() . 'procurement_project_title_prefixes', [
        'name' => $title_prefix,
        'sort_order' => $i + 1,
        'is_active' => 1,
    ]);
}

// ─── Procurement Roles Table ─────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_roles')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_roles` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `staff_id` INT(11) NOT NULL,
        `role_type` VARCHAR(100) NOT NULL COMMENT 'end_user,dept_head,bac_secretariat,fund_verification,fms,vp_admin,vp_academic,vp_business,vp_research,president',
        `department_id` INT(11) DEFAULT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `assigned_by` INT(11) DEFAULT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `staff_id` (`staff_id`),
        KEY `role_type` (`role_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('permissions', db_prefix() . 'procurement_roles')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_roles` ADD `permissions` TEXT NULL AFTER `department_id`;");
}

// ─── Delegation Authority Table ──────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_delegations')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_delegations` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `delegator_staff_id` INT(11) NOT NULL,
        `delegate_staff_id` INT(11) NOT NULL,
        `role_type` VARCHAR(100) NOT NULL,
        `date_from` DATE NOT NULL,
        `date_to` DATE NOT NULL,
        `reason` TEXT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `delegator_staff_id` (`delegator_staff_id`),
        KEY `delegate_staff_id` (`delegate_staff_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── Main PPMP Table ─────────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `control_number` VARCHAR(100) NULL COMMENT 'Generated on completion',
        `ppmp_type` VARCHAR(20) NOT NULL DEFAULT 'supplemental' COMMENT 'common or supplemental',
        `staff_id` INT(11) NOT NULL COMMENT 'End user who created',
        `department_id` INT(11) DEFAULT NULL,
        `cost_center` VARCHAR(100) NULL,
        `has_unresolved_non_cse_items` TINYINT(1) NOT NULL DEFAULT 0,
        `unresolved_non_cse_count` INT(11) NOT NULL DEFAULT 0,
        `project_purpose` VARCHAR(500) NOT NULL,
        `general_description_id` INT(11) NOT NULL,
        `category_id` INT(11) NOT NULL,
        `project_type_id` INT(11) NOT NULL,
        `mode_of_procurement_id` INT(11) NOT NULL,
        `final_mode_of_procurement_id` INT(11) NULL COMMENT 'Set by BAC Final stage',
        `pre_procurement_conference` VARCHAR(50) NOT NULL,
        `start_procurement` DATE NOT NULL,
        `end_procurement` DATE NOT NULL,
        `expected_delivery` DATE NOT NULL,
        `fund_source_id` INT(11) NOT NULL,
        `estimated_budget` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `current_stage` TINYINT(4) NOT NULL DEFAULT 1,
        `overall_status` VARCHAR(20) NOT NULL DEFAULT 'pending' COMMENT 'pending,approved,returned,rejected',
        `is_submitted` TINYINT(1) DEFAULT 0,
        `submitted_at` DATETIME NULL,
        `enduser_signed_at` DATETIME NULL,
        `completed_at` DATETIME NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `staff_id` (`staff_id`),
        KEY `current_stage` (`current_stage`),
        KEY `overall_status` (`overall_status`),
        KEY `department_id` (`department_id`),
        KEY `control_number` (`control_number`),
        UNIQUE KEY `procurement_ppmp_cost_center_unique` (`cost_center`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('cost_center', db_prefix() . 'procurement_ppmp')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp` ADD `cost_center` VARCHAR(100) NULL AFTER `department_id`;");
}
if (!$CI->db->field_exists('has_unresolved_non_cse_items', db_prefix() . 'procurement_ppmp')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp` ADD `has_unresolved_non_cse_items` TINYINT(1) NOT NULL DEFAULT 0 AFTER `cost_center`;");
}
if (!$CI->db->field_exists('unresolved_non_cse_count', db_prefix() . 'procurement_ppmp')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp` ADD `unresolved_non_cse_count` INT(11) NOT NULL DEFAULT 0 AFTER `has_unresolved_non_cse_items`;");
}
if (!$CI->db->query("SHOW INDEX FROM `" . db_prefix() . "procurement_ppmp` WHERE Key_name = 'procurement_ppmp_cost_center_unique'")->num_rows()) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp` ADD UNIQUE KEY `procurement_ppmp_cost_center_unique` (`cost_center`);");
}

// ─── PPMP Custom Items (Type: Supplemental / 1.B) ────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_items` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `product_name` VARCHAR(500) NOT NULL,
        `product_variant` VARCHAR(255) NULL,
        `product_description` TEXT NULL,
        `quantity` INT(11) NOT NULL DEFAULT 1,
        `unit` VARCHAR(100) NOT NULL,
        `unit_price` DECIMAL(15,2) DEFAULT 0.00,
        `total_price` DECIMAL(15,2) DEFAULT 0.00,
        `remarks` TEXT NULL,
        `source_link` TEXT NULL,
        `catalog_reference` VARCHAR(100) NULL,
        `review_resolution_type` VARCHAR(50) NOT NULL DEFAULT 'pending_review',
        `review_status` VARCHAR(50) NOT NULL DEFAULT 'pending',
        `review_catalog_item_id` INT(11) NULL,
        `reviewed_by` INT(11) NULL,
        `reviewed_at` DATETIME NULL,
        `review_notes` TEXT NULL,
        `sort_order` INT(11) DEFAULT 0,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('source_link', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `source_link` TEXT NULL AFTER `remarks`;");
}
if (!$CI->db->field_exists('catalog_reference', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `catalog_reference` VARCHAR(100) NULL AFTER `source_link`;");
}
if (!$CI->db->field_exists('review_resolution_type', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `review_resolution_type` VARCHAR(50) NOT NULL DEFAULT 'pending_review' AFTER `catalog_reference`;");
}
if (!$CI->db->field_exists('review_status', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `review_status` VARCHAR(50) NOT NULL DEFAULT 'pending' AFTER `review_resolution_type`;");
}
if (!$CI->db->field_exists('review_catalog_item_id', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `review_catalog_item_id` INT(11) NULL AFTER `review_status`;");
}
if (!$CI->db->field_exists('reviewed_by', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `reviewed_by` INT(11) NULL AFTER `review_catalog_item_id`;");
}
if (!$CI->db->field_exists('reviewed_at', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `reviewed_at` DATETIME NULL AFTER `reviewed_by`;");
}
if (!$CI->db->field_exists('review_notes', db_prefix() . 'procurement_ppmp_items')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_items` ADD `review_notes` TEXT NULL AFTER `reviewed_at`;");
}

if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_item_attachments')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_item_attachments` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_item_reviews')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_item_reviews` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_item_review_logs')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_item_review_logs` (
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
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── PPMP Common Use Items (Type: Common / 1.A) ─────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_common_items')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_common_items` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `item_id` INT(11) NOT NULL COMMENT 'FK to tblitems',
        `quantity` INT(11) NOT NULL DEFAULT 1,
        `unit_price` DECIMAL(15,2) DEFAULT 0.00,
        `total_price` DECIMAL(15,2) DEFAULT 0.00,
        `remarks` TEXT NULL,
        `sort_order` INT(11) DEFAULT 0,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`),
        KEY `item_id` (`item_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── PPMP Attachments Table ──────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_attachments')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_attachments` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `source_type` VARCHAR(20) NOT NULL DEFAULT 'file' COMMENT 'file or link',
        `file_name` VARCHAR(500) NOT NULL,
        `original_name` VARCHAR(500) NOT NULL,
        `file_type` VARCHAR(100) NULL,
        `file_size` INT(11) DEFAULT 0,
        `external_url` TEXT NULL,
        `document_version` VARCHAR(100) NULL,
        `uploaded_by` INT(11) NOT NULL,
        `description` VARCHAR(500) NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
if (!$CI->db->field_exists('source_type', db_prefix() . 'procurement_ppmp_attachments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_attachments` ADD `source_type` VARCHAR(20) NOT NULL DEFAULT 'file' AFTER `ppmp_id`;");
}
if (!$CI->db->field_exists('external_url', db_prefix() . 'procurement_ppmp_attachments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_attachments` ADD `external_url` TEXT NULL AFTER `file_size`;");
}
if (!$CI->db->field_exists('document_version', db_prefix() . 'procurement_ppmp_attachments')) {
    $CI->db->query("ALTER TABLE `" . db_prefix() . "procurement_ppmp_attachments` ADD `document_version` VARCHAR(100) NULL AFTER `external_url`;");
}

// ─── PPMP Comments Table ─────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_comments')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_comments` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `staff_id` INT(11) NOT NULL,
        `stage_id` TINYINT(4) NOT NULL COMMENT 'Stage when comment was made',
        `comment` TEXT NOT NULL,
        `action_type` VARCHAR(50) DEFAULT 'comment' COMMENT 'comment,approval,return,rejection',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`),
        KEY `staff_id` (`staff_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── PPMP Approval Trail ─────────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_ppmp_approvals')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_ppmp_approvals` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `stage_id` TINYINT(4) NOT NULL,
        `staff_id` INT(11) NOT NULL,
        `action` VARCHAR(50) NOT NULL COMMENT 'approved,returned,rejected',
        `return_to_stage` TINYINT(4) NULL COMMENT 'Stage to return to if rejected/returned',
        `comment` TEXT NULL,
        `mode_of_procurement_id` INT(11) NULL COMMENT 'If BAC changes mode',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`),
        KEY `stage_id` (`stage_id`),
        KEY `staff_id` (`staff_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}

// ─── Allowed File Extensions Table ───────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_allowed_extensions')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_allowed_extensions` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `extension` VARCHAR(20) NOT NULL,
        `is_active` TINYINT(1) DEFAULT 1,
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");

    $exts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif'];
    foreach ($exts as $e) {
        $CI->db->query("INSERT INTO `" . db_prefix() . "procurement_allowed_extensions` (`extension`) VALUES ('" . $e . "');");
    }
}

// ─── Purchase Request Table ──────────────────────────────────────
if (!$CI->db->table_exists(db_prefix() . 'procurement_purchase_requests')) {
    $CI->db->query("CREATE TABLE `" . db_prefix() . "procurement_purchase_requests` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `ppmp_id` INT(11) NOT NULL,
        `pr_number` VARCHAR(100) NULL,
        `staff_id` INT(11) NOT NULL,
        `purpose` TEXT NULL,
        `status` VARCHAR(50) DEFAULT 'draft',
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `ppmp_id` (`ppmp_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=" . $CI->db->char_set . ";");
}
