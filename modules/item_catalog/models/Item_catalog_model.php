<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Item_catalog_model extends App_Model
{
    protected $table;
    protected $settings_group_map;

    public function __construct()
    {
        parent::__construct();
        $this->table = db_prefix() . 'item_catalog_non_cse_items';
        $this->settings_group_map = [
            'units' => [
                'table' => db_prefix() . 'ware_unit_type',
                'id' => 'unit_type_id',
                'fields' => ['unit_code', 'unit_name', 'unit_symbol', 'order', 'display', 'note'],
            ],
            'commodity_group' => [
                'table' => db_prefix() . 'items_groups',
                'id' => 'id',
                'fields' => ['commodity_group_code', 'name', 'order', 'display', 'note'],
            ],
            'sub_group' => [
                'table' => db_prefix() . 'wh_sub_group',
                'id' => 'id',
                'fields' => ['sub_group_code', 'sub_group_name', 'group_id', 'order', 'display', 'note'],
            ],
            'vendor_category' => [
                'table' => db_prefix() . 'pur_vendor_cate',
                'id' => 'id',
                'fields' => ['category_name', 'description'],
            ],
        ];
        $this->ensure_schema();
    }

    public function ensure_schema()
    {
        if (!$this->db->table_exists($this->table)) {
            $charset = $this->db->char_set;
            $this->db->query("CREATE TABLE `{$this->table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `product_name` VARCHAR(500) NOT NULL,
                `product_variant` VARCHAR(255) NOT NULL,
                `product_description` TEXT NULL,
                `unit` VARCHAR(100) NOT NULL,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `remarks` TEXT NULL,
                `source_link` TEXT NULL,
                `image_path` VARCHAR(255) NULL,
                `catalog_reference` VARCHAR(100) NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `product_name` (`product_name`(191)),
                KEY `is_active` (`is_active`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        }

        if (!$this->db->field_exists('image_path', $this->table)) {
            $this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `image_path` VARCHAR(255) NULL AFTER `source_link`");
        }
    }

    public function get_non_cse_items($active_only = false, $search = '', $limit = null, $offset = 0)
    {
        $this->db->from($this->table);
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $this->db->group_start()
                ->like('product_name', $search)
                ->or_like('product_variant', $search)
                ->or_like('product_description', $search)
                ->or_like('catalog_reference', $search)
                ->or_like('source_link', $search)
                ->group_end();
        }
        $this->db->order_by('product_name', 'ASC');
        $this->db->order_by('product_variant', 'ASC');
        if ($limit !== null) {
            $this->db->limit((int) $limit, max(0, (int) $offset));
        }
        return $this->db->get()->result_array();
    }

    public function count_non_cse_items($active_only = false, $search = '')
    {
        $this->db->from($this->table);
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $search = trim((string) $search);
        if ($search !== '') {
            $this->db->group_start()
                ->like('product_name', $search)
                ->or_like('product_variant', $search)
                ->or_like('product_description', $search)
                ->or_like('catalog_reference', $search)
                ->or_like('source_link', $search)
                ->group_end();
        }

        return (int) $this->db->count_all_results();
    }

    public function get_non_cse_item($id)
    {
        return $this->db->where('id', (int) $id)->get($this->table)->row_array();
    }

    public function add_non_cse_item(array $data)
    {
        $insert = $this->normalize_non_cse_payload($data);
        if ($insert === false) {
            return 0;
        }

        $this->db->insert($this->table, $insert);
        return (int) $this->db->insert_id();
    }

    public function update_non_cse_item($id, array $data)
    {
        $existing = $this->get_non_cse_item((int) $id);
        if (!$existing) {
            return false;
        }

        $payload = $this->normalize_non_cse_payload(array_merge($existing, $data));
        if ($payload === false) {
            return false;
        }

        $this->db->where('id', (int) $id)->update($this->table, $payload);
        return true;
    }

    public function delete_non_cse_item($id, $hard_delete = false)
    {
        if ($hard_delete) {
            return (bool) $this->db->where('id', (int) $id)->delete($this->table);
        }

        $this->db->where('id', (int) $id)->update($this->table, ['is_active' => 0]);
        return $this->db->affected_rows() >= 0;
    }

    public function search_non_cse_catalog($term = '', $limit = 8)
    {
        $term = trim((string) $term);
        $limit = max(1, min(20, (int) $limit));

        $this->db->select('id, product_name, product_variant, product_description, unit, unit_price, source_link, image_path, catalog_reference');
        $this->db->from($this->table);
        $this->db->where('is_active', 1);
        if ($term !== '') {
            $this->db->group_start()
                ->like('product_name', $term)
                ->or_like('product_variant', $term)
                ->group_end();
        }
        $this->db->order_by('product_name', 'ASC');
        $this->db->limit($limit);
        $rows = $this->db->get()->result_array();

        return array_map(function ($row) {
            return [
                'id' => (int) $row['id'],
                'product_name' => trim((string) ($row['product_name'] ?? '')),
                'product_variant' => trim((string) ($row['product_variant'] ?? '')),
                'product_description' => trim((string) ($row['product_description'] ?? '')),
                'unit' => trim((string) ($row['unit'] ?? '')),
                'unit_price' => (float) ($row['unit_price'] ?? 0),
                'source_link' => trim((string) ($row['source_link'] ?? '')),
                'image_path' => trim((string) ($row['image_path'] ?? '')),
                'catalog_reference' => 'non_cse:' . (int) $row['id'],
                'source' => 'Non-CSE catalog',
            ];
        }, $rows);
    }

    public function get_non_cse_history($term = '', $limit = 10, $offset = 0)
    {
        $term = trim((string) $term);
        $limit = max(1, min(20, (int) $limit));
        $offset = max(0, (int) $offset);

        $this->db->select('product_name, product_variant, product_description, unit, unit_price, source_link, catalog_reference, MAX(id) AS latest_id', false);
        $this->db->from(db_prefix() . 'procurement_ppmp_items');
        if ($term !== '') {
            $this->db->group_start()
                ->like('product_name', $term)
                ->or_like('product_variant', $term)
                ->or_like('product_description', $term)
                ->or_like('catalog_reference', $term)
                ->group_end();
        }
        $this->db->group_by(['product_name', 'product_variant', 'product_description', 'unit', 'unit_price', 'source_link', 'catalog_reference']);
        $this->db->order_by('latest_id', 'DESC');
        $this->db->limit($limit, $offset);
        return $this->db->get()->result_array();
    }

    public function count_non_cse_history($term = '')
    {
        $term = trim((string) $term);
        $builder = $this->db->select('product_name, product_variant, product_description, unit, unit_price, source_link, catalog_reference')
            ->from(db_prefix() . 'procurement_ppmp_items');

        if ($term !== '') {
            $builder->group_start()
                ->like('product_name', $term)
                ->or_like('product_variant', $term)
                ->or_like('product_description', $term)
                ->or_like('catalog_reference', $term)
                ->or_like('source_link', $term)
                ->group_end();
        }

        $builder->group_by(['product_name', 'product_variant', 'product_description', 'unit', 'unit_price', 'source_link', 'catalog_reference']);
        $subquery = $builder->get_compiled_select();
        $row = $this->db->query('SELECT COUNT(*) AS total_rows FROM (' . $subquery . ') AS non_cse_history_rows')->row();

        return (int) ($row->total_rows ?? 0);
    }

    protected function normalize_non_cse_payload(array $data)
    {
        $product_name = trim((string) ($data['product_name'] ?? ''));
        $product_variant = trim((string) ($data['product_variant'] ?? ''));
        $unit = trim((string) ($data['unit'] ?? ''));
        $unit_price = array_key_exists('unit_price', $data) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : null;
        $source_link = trim((string) ($data['source_link'] ?? ''));
        $image_path = trim((string) ($data['image_path'] ?? ''));

        if ($product_name === '' || $product_variant === '' || $unit === '' || $unit_price === null) {
            return false;
        }

        if ($source_link !== '' && !preg_match('#^https?://#i', $source_link)) {
            $source_link = 'https://' . ltrim($source_link, '/');
        }

        if ($source_link !== '' && !filter_var($source_link, FILTER_VALIDATE_URL)) {
            return false;
        }

        return [
            'product_name' => $product_name,
            'product_variant' => $product_variant,
            'product_description' => trim((string) ($data['product_description'] ?? '')),
            'unit' => $unit,
            'unit_price' => $unit_price,
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'source_link' => $source_link,
            'image_path' => $image_path !== '' ? $image_path : null,
            'catalog_reference' => trim((string) ($data['catalog_reference'] ?? '')),
            'is_active' => isset($data['is_active']) ? (int) !empty($data['is_active']) : 1,
        ];
    }

    public function get_settings_group_rows($group)
    {
        switch ($group) {
            case 'units':
                return $this->db->order_by('`order`', 'ASC', false)
                    ->order_by('unit_name', 'ASC')
                    ->get(db_prefix() . 'ware_unit_type')
                    ->result_array();
            case 'commodity_group':
                return $this->db->order_by('`order`', 'ASC', false)
                    ->order_by('name', 'ASC')
                    ->get(db_prefix() . 'items_groups')
                    ->result_array();
            case 'sub_group':
                return $this->db->order_by('`order`', 'ASC', false)
                    ->order_by('sub_group_name', 'ASC')
                    ->get(db_prefix() . 'wh_sub_group')
                    ->result_array();
            case 'vendor_category':
                return $this->db->order_by('category_name', 'ASC')
                    ->get(db_prefix() . 'pur_vendor_cate')
                    ->result_array();
        }

        return [];
    }

    public function save_settings_group_row($group, array $data, $id = 0)
    {
        $payload = $this->normalize_settings_group_payload($group, $data);
        if ($payload === false) {
            return false;
        }

        $config = $this->settings_group_map[$group] ?? null;
        if (!$config) {
            return false;
        }

        $id = (int) $id;
        if ($id > 0) {
            $this->db->where($config['id'], $id)->update($config['table'], $payload);
            return true;
        }

        $this->db->insert($config['table'], $payload);
        return (int) $this->db->insert_id() > 0;
    }

    public function delete_settings_group_row($group, $id)
    {
        $config = $this->settings_group_map[$group] ?? null;
        if (!$config || (int) $id <= 0) {
            return false;
        }

        $this->db->where($config['id'], (int) $id)->delete($config['table']);
        return $this->db->affected_rows() > 0;
    }

    protected function normalize_settings_group_payload($group, array $data)
    {
        switch ($group) {
            case 'units':
                $unit_code = trim((string) ($data['unit_code'] ?? ''));
                $unit_name = trim((string) ($data['unit_name'] ?? ''));
                if ($unit_code === '' || $unit_name === '') {
                    return false;
                }

                return [
                    'unit_code' => $unit_code,
                    'unit_name' => $unit_name,
                    'unit_symbol' => trim((string) ($data['unit_symbol'] ?? '')),
                    'order' => (int) ($data['order'] ?? 0),
                    'display' => !empty($data['display']) ? 1 : 0,
                    'note' => trim((string) ($data['note'] ?? '')),
                ];

            case 'commodity_group':
                $code = trim((string) ($data['commodity_group_code'] ?? ''));
                $name = trim((string) ($data['name'] ?? ''));
                if ($code === '' || $name === '') {
                    return false;
                }

                return [
                    'commodity_group_code' => $code,
                    'name' => $name,
                    'order' => (int) ($data['order'] ?? 0),
                    'display' => !empty($data['display']) ? 1 : 0,
                    'note' => trim((string) ($data['note'] ?? '')),
                ];

            case 'sub_group':
                $code = trim((string) ($data['sub_group_code'] ?? ''));
                $name = trim((string) ($data['sub_group_name'] ?? ''));
                $group_id = (int) ($data['group_id'] ?? 0);
                if ($code === '' || $name === '' || $group_id <= 0) {
                    return false;
                }

                return [
                    'sub_group_code' => $code,
                    'sub_group_name' => $name,
                    'group_id' => $group_id,
                    'order' => (int) ($data['order'] ?? 0),
                    'display' => !empty($data['display']) ? 1 : 0,
                    'note' => trim((string) ($data['note'] ?? '')),
                ];

            case 'vendor_category':
                $name = trim((string) ($data['category_name'] ?? ''));
                if ($name === '') {
                    return false;
                }

                return [
                    'category_name' => $name,
                    'description' => trim((string) ($data['description'] ?? '')),
                ];
        }

        return false;
    }
}
