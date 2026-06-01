<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();

$poTable = db_prefix() . 'po_purchase_orders';
if (!$CI->db->table_exists($poTable)) {
    $CI->db->query("CREATE TABLE IF NOT EXISTS `{$poTable}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `pr_id` INT(11) NOT NULL,
        `vendor_id` INT(11) NOT NULL,
        `quotation_id` INT(11) NULL,
        `po_number` VARCHAR(100) NULL,
        `po_date` DATE NULL,
        `mode_of_procurement` VARCHAR(191) NULL,
        `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
        `certified_funds_staff_id` INT(11) NULL,
        `funds_verification_status` VARCHAR(50) NOT NULL DEFAULT 'pending_certification',
        `funds_verified_by` INT(11) NULL,
        `funds_verified_at` DATETIME NULL,
        `accounting_remarks` TEXT NULL,
        `remarks` TEXT NULL,
        `signatories_json` LONGTEXT NULL,
        `total_amount` DECIMAL(15,2) NOT NULL DEFAULT '0.00',
        `created_by` INT(11) NULL,
        `updated_by` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `pr_id` (`pr_id`),
        KEY `vendor_id` (`vendor_id`),
        KEY `quotation_id` (`quotation_id`),
        KEY `status` (`status`),
        UNIQUE KEY `po_pr_vendor_unique` (`pr_id`,`vendor_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$CI->db->char_set};");
}

$poIndexes = $CI->db->query("SHOW INDEX FROM `{$poTable}`")->result_array();
$poIndexNames = array_column($poIndexes, 'Key_name');
if (in_array('pr_id_unique', $poIndexNames, true)) {
    $CI->db->query("ALTER TABLE `{$poTable}` DROP INDEX `pr_id_unique`");
}
if (!in_array('po_pr_vendor_unique', $poIndexNames, true)) {
    $CI->db->query("ALTER TABLE `{$poTable}` ADD UNIQUE KEY `po_pr_vendor_unique` (`pr_id`,`vendor_id`)");
}

$vendorField = $CI->db->field_exists('vendor_id', $poTable);
if (!$vendorField) {
    $CI->db->query("ALTER TABLE `{$poTable}` ADD COLUMN `vendor_id` INT(11) NOT NULL DEFAULT 0 AFTER `pr_id`");
}

$poAlterFields = [
    'certified_funds_staff_id' => "ALTER TABLE `{$poTable}` ADD COLUMN `certified_funds_staff_id` INT(11) NULL AFTER `status`",
    'funds_verification_status' => "ALTER TABLE `{$poTable}` ADD COLUMN `funds_verification_status` VARCHAR(50) NOT NULL DEFAULT 'pending_certification' AFTER `certified_funds_staff_id`",
    'funds_verified_by' => "ALTER TABLE `{$poTable}` ADD COLUMN `funds_verified_by` INT(11) NULL AFTER `funds_verification_status`",
    'funds_verified_at' => "ALTER TABLE `{$poTable}` ADD COLUMN `funds_verified_at` DATETIME NULL AFTER `funds_verified_by`",
    'accounting_remarks' => "ALTER TABLE `{$poTable}` ADD COLUMN `accounting_remarks` TEXT NULL AFTER `funds_verified_at`",
    'date_recorded_received' => "ALTER TABLE `{$poTable}` ADD COLUMN `date_recorded_received` DATETIME NULL AFTER `po_date`",
    'contract_signing_po_date' => "ALTER TABLE `{$poTable}` ADD COLUMN `contract_signing_po_date` DATE NULL AFTER `date_recorded_received`",
    'issued_po_date' => "ALTER TABLE `{$poTable}` ADD COLUMN `issued_po_date` DATE NULL AFTER `contract_signing_po_date`",
    'conforme_date' => "ALTER TABLE `{$poTable}` ADD COLUMN `conforme_date` DATE NULL AFTER `issued_po_date`",
    'notice_of_award_date' => "ALTER TABLE `{$poTable}` ADD COLUMN `notice_of_award_date` DATE NULL AFTER `conforme_date`",
    'payment_status' => "ALTER TABLE `{$poTable}` ADD COLUMN `payment_status` VARCHAR(30) NULL AFTER `notice_of_award_date`",
];
foreach ($poAlterFields as $field => $query) {
    if (!$CI->db->field_exists($field, $poTable)) {
        $CI->db->query($query);
    }
}

$poItemsTable = db_prefix() . 'po_purchase_order_items';
if (!$CI->db->table_exists($poItemsTable)) {
    $CI->db->query("CREATE TABLE IF NOT EXISTS `{$poItemsTable}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `po_id` INT(11) NOT NULL,
        `pr_item_id` INT(11) NULL,
        `quotation_item_id` INT(11) NULL,
        `item_name` VARCHAR(255) NULL,
        `description` TEXT NULL,
        `uom` VARCHAR(100) NULL,
        `quantity` DECIMAL(15,2) NOT NULL DEFAULT '0.00',
        `unit_price` DECIMAL(15,2) NOT NULL DEFAULT '0.00',
        `total_amount` DECIMAL(15,2) NOT NULL DEFAULT '0.00',
        `remarks` TEXT NULL,
        `sort_order` INT(11) NOT NULL DEFAULT '0',
        PRIMARY KEY (`id`),
        KEY `po_id` (`po_id`),
        KEY `pr_item_id` (`pr_item_id`),
        KEY `quotation_item_id` (`quotation_item_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$CI->db->char_set};");
}

$accessTable = db_prefix() . 'po_access_rules';
if (!$CI->db->table_exists($accessTable)) {
    $CI->db->query("CREATE TABLE IF NOT EXISTS `{$accessTable}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `program_id` INT(11) NOT NULL,
        `office_id` INT(11) NOT NULL,
        `created_by` INT(11) NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `program_office_unique` (`program_id`,`office_id`),
        KEY `program_id` (`program_id`),
        KEY `office_id` (`office_id`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$CI->db->char_set};");
}

$commentTable = db_prefix() . 'po_comments';
if (!$CI->db->table_exists($commentTable)) {
    $CI->db->query("CREATE TABLE IF NOT EXISTS `{$commentTable}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `pr_id` INT(11) NOT NULL,
        `message` TEXT NULL,
        `created_by` INT(11) NOT NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `pr_id` (`pr_id`),
        KEY `created_by` (`created_by`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$CI->db->char_set};");
}

$attachmentTable = db_prefix() . 'po_comment_attachments';
if (!$CI->db->table_exists($attachmentTable)) {
    $CI->db->query("CREATE TABLE IF NOT EXISTS `{$attachmentTable}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `comment_id` INT(11) NOT NULL,
        `attachment_type` VARCHAR(30) NOT NULL DEFAULT 'file',
        `file_name` VARCHAR(255) NULL,
        `file_path` TEXT NULL,
        `source_url` TEXT NULL,
        `created_at` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `comment_id` (`comment_id`),
        KEY `attachment_type` (`attachment_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$CI->db->char_set};");
}

if ($CI->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
    $assignmentTable = db_prefix() . 'pr_staff_office_assignments';
    $assignmentFields = [
        'can_create_purchase_order' => "ALTER TABLE `{$assignmentTable}` ADD `can_create_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `force_requestor_signing`",
        'can_approve_purchase_order' => "ALTER TABLE `{$assignmentTable}` ADD `can_approve_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_create_purchase_order`",
        'can_view_purchase_order' => "ALTER TABLE `{$assignmentTable}` ADD `can_view_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_approve_purchase_order`",
    ];
    foreach ($assignmentFields as $field => $query) {
        if (!$CI->db->field_exists($field, $assignmentTable)) {
            $CI->db->query($query);
        }
    }
}

if (!function_exists('purchase_order_install_insert_staff')) {
    function purchase_order_install_insert_staff($CI, array $data)
    {
        $staffTable = db_prefix() . 'staff';
        $columns = ['email', 'firstname', 'lastname'];
        $values = [
            $data['email'],
            $data['firstname'],
            $data['lastname'],
        ];

        if ($CI->db->field_exists('position', $staffTable)) {
            $columns[] = 'position';
            $values[] = $data['position'] ?? 'Accounting Office';
        }

        $columns = array_merge($columns, [
            'password',
            'datecreated',
            'admin',
            'active',
            'default_language',
            'direction',
            'media_path_slug',
            'is_not_staff',
            'hourly_rate',
        ]);

        $values = array_merge($values, [
            function_exists('app_hash_password') ? app_hash_password($data['password']) : password_hash($data['password'], PASSWORD_BCRYPT),
            date('Y-m-d H:i:s'),
            0,
            1,
            'english',
            'ltr',
            slug_it(trim(($data['firstname'] ?? '') . ' ' . ($data['lastname'] ?? '')) ?: ('po-accounting-' . time())),
            0,
            '0.00',
        ]);

        $payload = array_combine($columns, $values);
        $CI->db->insert($staffTable, $payload);

        return (int) $CI->db->insert_id();
    }
}

if (!function_exists('purchase_order_install_ensure_accounting_staff')) {
    function purchase_order_install_ensure_accounting_staff($CI)
    {
        $officeTable = db_prefix() . 'pr_offices';
        $assignmentTable = db_prefix() . 'pr_staff_office_assignments';
        if (!$CI->db->table_exists($officeTable) || !$CI->db->table_exists($assignmentTable)) {
            return;
        }

        $accountingOffice = $CI->db->select('id, office_name')
            ->from($officeTable)
            ->group_start()
                ->where('office_key', 'accounting_office')
                ->or_like('office_name', 'Accounting')
            ->group_end()
            ->order_by('id', 'ASC')
            ->get()
            ->row();
        if (!$accountingOffice) {
            return;
        }

        for ($i = 1; $i <= 5; $i++) {
            $email = sprintf('po.accounting%02d@clsu.local', $i);
            $staff = $CI->db->select('staffid')->from(db_prefix() . 'staff')->where('email', $email)->get()->row();
            $staffId = $staff ? (int) $staff->staffid : 0;

            if ($staffId <= 0) {
                $staffId = purchase_order_install_insert_staff($CI, [
                    'email' => $email,
                    'firstname' => 'PO Accounting',
                    'lastname' => sprintf('%02d', $i),
                    'position' => 'Accounting Office',
                    'password' => 'password',
                ]);
            }

            if ($staffId <= 0) {
                continue;
            }

            $exists = $CI->db->select('id')
                ->from($assignmentTable)
                ->where('staff_id', $staffId)
                ->where('office_id', (int) $accountingOffice->id)
                ->where('hierarchy_role_code', 'ROLE_ACCOUNTING')
                ->get()
                ->row();

            $assignmentPayload = [
                'staff_id' => $staffId,
                'office_id' => (int) $accountingOffice->id,
                'hierarchy_role_code' => 'ROLE_ACCOUNTING',
                'custom_title' => 'Certified Funds Available',
                'can_process_ppmp' => 0,
                'can_process_pr' => 0,
                'can_approve_ppmp' => 0,
                'can_approve_pr' => 0,
                'can_sign_documents' => 1,
                'can_be_requestor' => 0,
                'force_requestor_signing' => 0,
                'can_create_purchase_order' => 0,
                'can_approve_purchase_order' => 1,
                'can_view_purchase_order' => 1,
                'is_active' => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($exists) {
                $CI->db->where('id', (int) $exists->id)->update($assignmentTable, $assignmentPayload);
            } else {
                $assignmentPayload['created_at'] = date('Y-m-d H:i:s');
                $CI->db->insert($assignmentTable, $assignmentPayload);
            }
        }
    }
}

purchase_order_install_ensure_accounting_staff($CI);
