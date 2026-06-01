<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$table = db_prefix() . 'item_catalog_non_cse_items';
$charset = $CI->db->char_set;

if (!$CI->db->table_exists($table)) {
    $CI->db->query("CREATE TABLE `{$table}` (
        `id` INT(11) NOT NULL AUTO_INCREMENT,
        `product_name` VARCHAR(500) NOT NULL,
        `product_variant` VARCHAR(255) NOT NULL,
        `product_description` TEXT NULL,
        `unit` VARCHAR(100) NOT NULL,
        `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
        `remarks` TEXT NULL,
        `source_link` TEXT NULL,
        `catalog_reference` VARCHAR(100) NULL,
        `is_active` TINYINT(1) NOT NULL DEFAULT 1,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `product_name` (`product_name`(191)),
        KEY `is_active` (`is_active`)
    ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
}

require_once(__DIR__ . '/helpers/cse_seed_helper.php');
require_once(__DIR__ . '/helpers/master_data_seed_helper.php');

item_catalog_install_ensure_purchase_supporting_tables($CI);
item_catalog_install_seed_master_data($CI);

if (!function_exists('item_catalog_install_seed_cse_items')) {
    function item_catalog_install_seed_cse_items($CI)
    {
        $items_table = db_prefix() . 'items';

        if (!$CI->db->table_exists($items_table)) {
            return;
        }

        $seed_items = item_catalog_default_cse_seed_items();
        if (empty($seed_items)) {
            return;
        }

        $fields = $CI->db->list_fields($items_table);
        if (empty($fields)) {
            return;
        }

        foreach ($seed_items as $seed_item) {
            $description = trim((string) ($seed_item['description'] ?? ''));
            $commodity_code = trim((string) ($seed_item['commodity_code'] ?? ''));

            if ($description === '' || $commodity_code === '') {
                continue;
            }

            $CI->db->group_start()
                ->where('commodity_code', $commodity_code);

            $name_fallbacks = array_values(array_filter([
                'description',
                'commodity_name',
            ], static function ($field) use ($fields) {
                return in_array($field, $fields, true);
            }));

            foreach ($name_fallbacks as $field) {
                $CI->db->or_where($field, $description);
            }

            $existing = $CI->db->get($items_table)->row();
            if ($existing) {
                continue;
            }

            $insert = [];
            $group_id = item_catalog_install_ensure_group($CI, (string) ($seed_item['group_name'] ?? 'General Supplies'));
            $sub_group_name = (string) ($seed_item['sub_group_name'] ?? 'General Purpose');
            $sub_group_id = item_catalog_install_ensure_sub_group($CI, $sub_group_name, $group_id);
            $unit_id = item_catalog_install_ensure_unit(
                $CI,
                (string) ($seed_item['unit_code'] ?? 'unit'),
                (string) ($seed_item['unit_name'] ?? 'Unit')
            );
            $purchase_price = isset($seed_item['purchase_price']) ? (float) $seed_item['purchase_price'] : 0;

            $defaults = [
                'commodity_code'      => $commodity_code,
                'description'         => $description,
                'long_description'    => (string) ($seed_item['long_description'] ?? ''),
                'rate'                => $purchase_price,
                'purchase_price'      => $purchase_price,
                'group_id'            => $group_id,
                'unit_id'             => $unit_id,
                'unit'                => (string) ($seed_item['unit_name'] ?? 'Unit'),
                'tax'                 => null,
                'tax2'                => null,
                'from_vendor_item'    => null,
                'commodity_barcode'   => null,
                'sku_code'            => null,
                'sku_name'            => null,
                'sub_group'           => $sub_group_id > 0 ? (string) $sub_group_id : null,
                'active'              => 1,
                'can_be_purchased'    => 'can_be_purchased',
                'can_be_sold'         => null,
                'can_be_manufacturing'=> null,
                'can_be_inventory'    => null,
                'long_descriptions'   => null,
            ];

            foreach ($defaults as $field => $value) {
                if (in_array($field, $fields, true)) {
                    $insert[$field] = $value;
                }
            }

            if (!empty($insert)) {
                $CI->db->insert($items_table, $insert);
            }
        }
    }
}

if (!function_exists('item_catalog_install_ensure_unit')) {
    function item_catalog_install_ensure_unit($CI, $unit_code, $unit_name)
    {
        $units_table = db_prefix() . 'ware_unit_type';

        if (!$CI->db->table_exists($units_table)) {
            return null;
        }

        $unit_code = trim($unit_code) !== '' ? trim($unit_code) : 'unit';
        $unit_name = trim($unit_name) !== '' ? trim($unit_name) : 'Unit';

        $existing = $CI->db->where('unit_code', $unit_code)->get($units_table)->row();
        if ($existing) {
            return (int) $existing->unit_type_id;
        }

        $existing_by_name = $CI->db->where('unit_name', $unit_name)->get($units_table)->row();
        if ($existing_by_name) {
            return (int) $existing_by_name->unit_type_id;
        }

        $CI->db->insert($units_table, [
            'unit_code'   => $unit_code,
            'unit_name'   => $unit_name,
            'unit_symbol' => strtoupper(substr($unit_code, 0, 10)),
            'order'       => 0,
            'display'     => 1,
            'note'        => 'Seeded by Item Catalog install.',
        ]);

        return (int) $CI->db->insert_id();
    }
}

if (!function_exists('item_catalog_install_ensure_group')) {
    function item_catalog_install_ensure_group($CI, $group_name)
    {
        $groups_table = db_prefix() . 'items_groups';

        if (!$CI->db->table_exists($groups_table)) {
            return 0;
        }

        $group_name = trim($group_name) !== '' ? trim($group_name) : 'General Supplies';

        $existing = $CI->db->where('name', $group_name)->get($groups_table)->row();
        if ($existing) {
            return (int) $existing->id;
        }

        $group_insert = ['name' => $group_name];
        $group_fields = $CI->db->list_fields($groups_table);
        if (in_array('commodity_group_code', $group_fields, true)) {
            $group_insert['commodity_group_code'] = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '_', $group_name), 0, 20));
        }
        if (in_array('order', $group_fields, true)) {
            $group_insert['order'] = 0;
        }
        if (in_array('display', $group_fields, true)) {
            $group_insert['display'] = 1;
        }
        if (in_array('note', $group_fields, true)) {
            $group_insert['note'] = 'Seeded by Item Catalog install.';
        }

        $CI->db->insert($groups_table, $group_insert);

        return (int) $CI->db->insert_id();
    }
}

if (!function_exists('item_catalog_install_ensure_sub_group')) {
    function item_catalog_install_ensure_sub_group($CI, $sub_group_name, $group_id = 0)
    {
        $sub_groups_table = db_prefix() . 'wh_sub_group';

        if (!$CI->db->table_exists($sub_groups_table)) {
            return 0;
        }

        $sub_group_name = trim($sub_group_name) !== '' ? trim($sub_group_name) : 'General Purpose';
        $sub_group_code = strtoupper(substr(preg_replace('/[^A-Za-z0-9]+/', '_', $sub_group_name), 0, 20));

        $CI->db->group_start()
            ->where('sub_group_name', $sub_group_name)
            ->or_where('sub_group_code', $sub_group_code)
        ->group_end();
        if ($group_id > 0 && $CI->db->field_exists('group_id', $sub_groups_table)) {
            $CI->db->group_start()
                ->where('group_id', $group_id)
                ->or_where('group_id IS NULL', null, false)
            ->group_end();
        }

        $existing = $CI->db->get($sub_groups_table)->row();
        if ($existing) {
            return (int) $existing->id;
        }

        $insert = [
            'sub_group_code' => $sub_group_code,
            'sub_group_name' => $sub_group_name,
            'order'          => 0,
            'display'        => 1,
            'note'           => 'Seeded by Item Catalog install.',
        ];

        $fields = $CI->db->list_fields($sub_groups_table);
        if (in_array('group_id', $fields, true)) {
            $insert['group_id'] = $group_id > 0 ? $group_id : null;
        }

        $CI->db->insert($sub_groups_table, $insert);

        return (int) $CI->db->insert_id();
    }
}

if (!function_exists('item_catalog_install_ensure_vendor_category')) {
    function item_catalog_install_ensure_vendor_category($CI, $category_name, $description = '')
    {
        $table = db_prefix() . 'pur_vendor_cate';

        if (!$CI->db->table_exists($table)) {
            return 0;
        }

        $category_name = trim($category_name);
        if ($category_name === '') {
            return 0;
        }

        $existing = $CI->db->where('category_name', $category_name)->get($table)->row();
        if ($existing) {
            return (int) $existing->id;
        }

        $CI->db->insert($table, [
            'category_name' => $category_name,
            'description'   => $description,
        ]);

        return (int) $CI->db->insert_id();
    }
}

if (!function_exists('item_catalog_install_seed_master_data')) {
    function item_catalog_install_seed_master_data($CI)
    {
        $master = item_catalog_default_master_data();
        if (empty($master)) {
            return;
        }

        foreach (($master['units'] ?? []) as $unit) {
            item_catalog_install_ensure_unit(
                $CI,
                (string) ($unit['unit_code'] ?? 'unit'),
                (string) ($unit['unit_name'] ?? 'Unit')
            );
        }

        $group_map = [];
        foreach (($master['groups'] ?? []) as $group) {
            $group_id = item_catalog_install_ensure_group($CI, (string) ($group['name'] ?? 'General Supplies'));
            if ($group_id > 0) {
                $group_map[(string) $group['name']] = $group_id;
            }
        }

        foreach (($master['sub_groups'] ?? []) as $sub_group) {
            $group_name = (string) ($sub_group['group_name'] ?? 'General Supplies');
            $group_id = $group_map[$group_name] ?? item_catalog_install_ensure_group($CI, $group_name);
            item_catalog_install_ensure_sub_group($CI, (string) ($sub_group['sub_group_name'] ?? 'General Purpose'), $group_id);
        }

        foreach (($master['vendor_categories'] ?? []) as $category) {
            item_catalog_install_ensure_vendor_category(
                $CI,
                (string) ($category['category_name'] ?? ''),
                (string) ($category['description'] ?? '')
            );
        }
    }
}

if (!function_exists('item_catalog_install_ensure_purchase_supporting_tables')) {
    function item_catalog_install_ensure_purchase_supporting_tables($CI)
    {
        $charset = $CI->db->char_set;

        if (!$CI->db->table_exists(db_prefix() . 'ware_unit_type')) {
            $CI->db->query('CREATE TABLE `' . db_prefix() . "ware_unit_type` (
              `unit_type_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
              `unit_code` varchar(100) NULL,
              `unit_name` text NULL,
              `unit_symbol` text NULL,
              `order` int(10) NULL,
              `display` int(1) NULL COMMENT  'display 1: display (yes)  0: not displayed (no)',
              `note` text NULL,
              PRIMARY KEY (`unit_type_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset . ';');
        }

        if (!$CI->db->table_exists(db_prefix() . 'items_groups')) {
            $CI->db->query('CREATE TABLE `' . db_prefix() . "items_groups` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `name` varchar(50) NOT NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset . ';');
        }

        if (!$CI->db->field_exists('commodity_group_code', db_prefix() . 'items_groups')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . "items_groups`
              ADD COLUMN `commodity_group_code` varchar(100) NULL AFTER `name`,
              ADD COLUMN `order` int(10) NULL AFTER `commodity_group_code`,
              ADD COLUMN `display` int(1) NULL AFTER `order`,
              ADD COLUMN `note` text NULL AFTER `display`;");
        }

        if (!$CI->db->table_exists(db_prefix() . 'wh_sub_group')) {
            $CI->db->query('CREATE TABLE `' . db_prefix() . "wh_sub_group` (
              `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
              `sub_group_code` varchar(100) NULL,
              `sub_group_name` text NULL,
              `order` int(10) NULL,
              `display` int(1) NULL COMMENT  'display 1: display (yes)  0: not displayed (no)',
              `note` text NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset . ';');
        }

        if (!$CI->db->field_exists('group_id', db_prefix() . 'wh_sub_group')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . "wh_sub_group`
              ADD COLUMN `group_id` int(11) NULL;");
        }

        if (!$CI->db->table_exists(db_prefix() . 'pur_vendor_cate')) {
            $CI->db->query('CREATE TABLE `' . db_prefix() . "pur_vendor_cate` (
              `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
              `category_name` VARCHAR(255) NULL,
              `description` text NULL,
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=" . $charset . ';');
        }

        if ($CI->db->table_exists(db_prefix() . 'items') && !$CI->db->field_exists('sub_group', db_prefix() . 'items')) {
            $CI->db->query('ALTER TABLE `' . db_prefix() . "items`
              ADD COLUMN `sub_group` varchar(200) NULL;");
        }
    }
}

item_catalog_install_seed_cse_items($CI);
