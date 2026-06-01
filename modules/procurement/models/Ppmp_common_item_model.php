<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_common_item_model
 *
 * Handles common/CSE (Common-Use Supplies & Equipment) PPMP items and the
 * Perfex catalog item/group lookups used when selecting CSE items.
 */
class Ppmp_common_item_model extends App_Model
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

    // ─── Common Items (CSE / 1.A) ─────────────────────────────────

    /**
     * Returns all CSE (Common-Use Supplies & Equipment) items for the given PPMP, joined with
     * catalog item and group data, ordered by sort_order.
     * @param int $ppmp_id
     * @return array
     */
    public function get_ppmp_common_items($ppmp_id)
    {
        $this->db->select('pci.*, i.id as itemid, i.description as item_description, i.long_description, i.rate as item_rate, i.group_id, ig.name as group_name');
        $this->db->from(db_prefix() . 'procurement_ppmp_common_items pci');
        $this->db->join(db_prefix() . 'items i', 'i.id = pci.item_id', 'left');
        $this->db->join(db_prefix() . 'items_groups ig', 'ig.id = i.group_id', 'left');
        $this->db->where('pci.ppmp_id', $ppmp_id);
        $this->db->order_by('pci.sort_order', 'ASC');
        return $this->db->get()->result_array();
    }

    /**
     * Inserts a new CSE item row, resolves the unit price from the Perfex catalog, computes
     * total_price, and triggers a PPMP total recalculation.
     * @param array $data  Must include ppmp_id, item_id, quantity.
     * @return int  New row ID.
     */
    public function add_common_item($data)
    {
        $item = $this->db->where('id', $data['item_id'])->get(db_prefix() . 'items')->row();
        $unit_price = $item ? (float) $item->rate : 0;

        $line_total = round(((int) $data['quantity']) * $unit_price, 2);

        $insert = [
            'ppmp_id'     => $data['ppmp_id'],
            'item_id'     => $data['item_id'],
            'quantity'    => (int) $data['quantity'],
            'unit_price'  => $unit_price,
            'total_price' => $line_total,
            'remarks'     => isset($data['remarks']) ? $data['remarks'] : '',
        ];

        $this->db->insert(db_prefix() . 'procurement_ppmp_common_items', $insert);
        $id = $this->db->insert_id();

        if ($id) {
            $this->facade->recalculate_total($data['ppmp_id']);
        }

        return $id;
    }

    /**
     * Updates the quantity and remarks of a CSE item row, recomputes total_price at the stored
     * unit price, and triggers a PPMP total recalculation.
     * @param int   $id
     * @param array $data  Must include quantity; optionally remarks.
     * @return bool
     */
    public function update_common_item($id, $data)
    {
        $item_row = $this->db->where('id', $id)->get(db_prefix() . 'procurement_ppmp_common_items')->row();
        if (!$item_row) return false;

        $unit_price = (float) $item_row->unit_price;

        $line_total = round(((int) $data['quantity']) * $unit_price, 2);

        $update = [
            'quantity'    => (int) $data['quantity'],
            'total_price' => $line_total,
            'remarks'     => isset($data['remarks']) ? $data['remarks'] : '',
        ];

        $this->db->where('id', $id);
        $this->db->update(db_prefix() . 'procurement_ppmp_common_items', $update);
        $this->facade->recalculate_total($item_row->ppmp_id);
        return true;
    }

    /**
     * Deletes a CSE item row and triggers a PPMP total recalculation.
     * @param int $id
     * @return bool  False when the row does not exist.
     */
    public function delete_common_item($id)
    {
        $item = $this->db->where('id', $id)->get(db_prefix() . 'procurement_ppmp_common_items')->row();
        if (!$item) return false;

        $this->db->where('id', $id)->delete(db_prefix() . 'procurement_ppmp_common_items');
        $this->facade->recalculate_total($item->ppmp_id);
        return true;
    }

    // ─── Perfex Catalog (items / items_groups) ────────────────────

    /**
     * Get items from Perfex items table with filtering, search, pagination.
     */
    public function get_catalog_items($filters = [])
    {
        $this->db->select('i.id as itemid, i.description, i.long_description, i.rate, i.tax, i.tax2, i.unit, i.group_id, ig.name as group_name');
        $this->db->from(db_prefix() . 'items i');
        $this->db->join(db_prefix() . 'items_groups ig', 'ig.id = i.group_id', 'left');

        if (!empty($filters['group_id'])) {
            $this->db->where('i.group_id', $filters['group_id']);
        } elseif (!empty($filters['category_name'])) {
            $this->db->like('ig.name', $filters['category_name']);
        }

        if (!empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('i.description', $filters['search']);
            $this->db->or_like('i.long_description', $filters['search']);
            $this->db->or_like('ig.name', $filters['search']);
            $this->db->or_like('CAST(i.rate AS CHAR)', $filters['search']);
            $this->db->group_end();
        }

        $total = $this->db->count_all_results('', false);

        $per_page = isset($filters['per_page']) ? (int) $filters['per_page'] : 10;
        $page     = isset($filters['page']) ? (int) $filters['page'] : 1;
        $offset   = ($page - 1) * $per_page;

        $this->db->limit($per_page, $offset);
        $this->db->order_by('i.description', 'ASC');

        $items = $this->db->get()->result_array();

        return [
            'items'       => $items,
            'total'       => $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => ceil($total / $per_page),
        ];
    }

    /**
     * Get item groups from Perfex.
     */
    public function get_item_groups()
    {
        $this->db->order_by('name', 'ASC');
        return $this->db->get(db_prefix() . 'items_groups')->result_array();
    }
}
