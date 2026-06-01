<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_item_model
 *
 * Handles Non-CSE / supplemental PPMP items (procurement_ppmp_items) and their
 * item-level file attachments (procurement_ppmp_item_attachments).
 */
class Ppmp_item_model extends App_Model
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

    // ─── Supplemental PPMP items (1.B) ───────────────────────────

    /**
     * Returns all Non-CSE supplemental items for the given PPMP, with attachment count, review status,
     * review payload, and review logs embedded on each row.
     * @param int $ppmp_id
     * @return array
     */
    public function get_ppmp_items($ppmp_id)
    {
        $this->db->where('ppmp_id', $ppmp_id);
        $this->db->order_by('sort_order', 'ASC');
        $items = $this->db->get(db_prefix() . 'procurement_ppmp_items')->result_array();
        foreach ($items as &$item) {
            $item['attachment_count'] = count($this->get_ppmp_item_attachments((int) ($item['id'] ?? 0)));
            $review = $this->facade->get_ppmp_item_review((int) ($item['id'] ?? 0));
            if ($review) {
                $item['review_status'] = (string) ($review['review_status'] ?? 'pending');
                $item['review_resolution_type'] = (string) ($review['resolution_type'] ?? 'pending_review');
                $item['review_notes'] = (string) ($review['review_notes'] ?? '');
                $item['reviewed_by'] = (int) ($review['reviewed_by'] ?? 0);
                $item['reviewed_at'] = (string) ($review['reviewed_at'] ?? '');
                $item['review_catalog_item_id'] = (int) ($review['matched_catalog_item_id'] ?? 0);
                $item['review_payload'] = $review['reviewed_payload_data'] ?? [];
                $item['review_original_payload'] = $review['original_payload_data'] ?? [];
            }
            $item['review_logs'] = $this->facade->get_ppmp_item_review_logs((int) ($item['id'] ?? 0));
        }
        unset($item);

        return $items;
    }

    /**
     * Validates and inserts a Non-CSE supplemental item. On success: recalculates the PPMP total,
     * creates a review row, logs the creation, and syncs the unresolved item summary.
     * Returns 0 when required fields are missing or invalid.
     * @param array $data  Must include ppmp_id, product_name, product_variant, quantity, unit, unit_price.
     * @return int  New item ID, or 0 on validation failure.
     */
    public function add_ppmp_item($data)
    {
        $quantity = isset($data['quantity']) ? (int) $data['quantity'] : 0;
        $unit_price = isset($data['unit_price']) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : null;
        if (
            trim((string) ($data['product_name'] ?? '')) === ''
            || trim((string) ($data['product_variant'] ?? '')) === ''
            || $quantity <= 0
            || trim((string) ($data['unit'] ?? '')) === ''
            || $unit_price === null
        ) {
            return 0;
        }
        $line_total = round($quantity * ($unit_price !== null ? $unit_price : 0), 2);

        $insert = [
            'ppmp_id'             => $data['ppmp_id'],
            'product_name'        => trim((string) $data['product_name']),
            'product_variant'     => isset($data['product_variant']) ? trim((string) $data['product_variant']) : '',
            'product_description' => isset($data['product_description']) ? trim((string) $data['product_description']) : '',
            'quantity'            => $quantity,
            'unit'                => trim((string) $data['unit']),
            'unit_price'          => $unit_price !== null ? $unit_price : 0,
            'total_price'         => $line_total,
            'remarks'             => isset($data['remarks']) ? trim((string) $data['remarks']) : '',
            'source_link'         => isset($data['source_link']) ? trim($data['source_link']) : '',
            'catalog_reference'   => isset($data['catalog_reference']) ? trim((string) $data['catalog_reference']) : '',
            'review_resolution_type' => 'pending_review',
            'review_status'       => 'pending',
        ];

        $this->db->insert(db_prefix() . 'procurement_ppmp_items', $insert);
        $id = $this->db->insert_id();

        if ($id) {
            $this->facade->recalculate_total($data['ppmp_id']);
            $this->facade->ensure_ppmp_item_review_row((int) $id);
            $this->facade->add_ppmp_item_review_log(
                (int) $data['ppmp_id'], (int) $id, (int) get_staff_user_id(),
                'draft_item_created', 'Requestor added a draft Non-CSE item.',
                $this->facade->normalize_item_review_payload($insert)
            );
            $this->facade->sync_ppmp_unresolved_item_summary((int) $data['ppmp_id']);
        }

        return $id;
    }

    /**
     * Updates a Non-CSE supplemental item. Resets the review row to 'pending' state, logs the edit,
     * recalculates the PPMP total, and syncs the unresolved item summary.
     * @param int   $item_id
     * @param array $data  May include product_name, product_variant, quantity, unit, unit_price, remarks, etc.
     * @return bool  False when the item does not exist or validation fails.
     */
    public function update_ppmp_item($item_id, $data)
    {
        $existing = $this->db->where('id', $item_id)->get(db_prefix() . 'procurement_ppmp_items')->row_array();
        if (!$existing) {
            return false;
        }

        $product_name = isset($data['product_name']) && trim($data['product_name']) !== ''
            ? trim($data['product_name'])
            : $existing['product_name'];
        $product_variant = array_key_exists('product_variant', $data) ? trim((string) $data['product_variant']) : $existing['product_variant'];
        $quantity = isset($data['quantity']) && (int) $data['quantity'] > 0
            ? (int) $data['quantity']
            : (int) $existing['quantity'];
        $unit = isset($data['unit']) && trim($data['unit']) !== ''
            ? trim($data['unit'])
            : $existing['unit'];
        $unit_price = array_key_exists('unit_price', $data) && $data['unit_price'] !== ''
            ? (float) $data['unit_price']
            : (float) $existing['unit_price'];
        if ($product_name === '' || trim((string) $product_variant) === '' || $quantity <= 0 || $unit === '' || $unit_price === null) {
            return false;
        }

        $line_total = round($quantity * $unit_price, 2);

        $update = [
            'product_name'        => $product_name,
            'product_variant'     => $product_variant,
            'product_description' => array_key_exists('product_description', $data) ? trim((string) $data['product_description']) : $existing['product_description'],
            'quantity'            => $quantity,
            'unit'                => $unit,
            'unit_price'          => $unit_price,
            'total_price'         => $line_total,
            'remarks'             => array_key_exists('remarks', $data) ? trim((string) $data['remarks']) : $existing['remarks'],
            'source_link'         => array_key_exists('source_link', $data) ? trim($data['source_link']) : $existing['source_link'],
            'catalog_reference'   => array_key_exists('catalog_reference', $data) ? trim((string) $data['catalog_reference']) : ($existing['catalog_reference'] ?? ''),
        ];

        $this->db->where('id', $item_id);
        $this->db->update(db_prefix() . 'procurement_ppmp_items', $update);

        $item = $this->db->where('id', $item_id)->get(db_prefix() . 'procurement_ppmp_items')->row();
        if ($item) {
            $this->facade->recalculate_total($item->ppmp_id);
            $this->facade->ensure_ppmp_item_review_row((int) $item_id);
            $this->db->where('ppmp_item_id', (int) $item_id)->update(db_prefix() . 'procurement_ppmp_item_reviews', [
                'reviewed_payload' => json_encode($this->facade->normalize_item_review_payload(array_merge($existing, $update))),
                'review_status' => 'pending',
                'resolution_type' => 'pending_review',
                'matched_catalog_item_id' => null,
                'review_notes' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
            $this->facade->add_ppmp_item_review_log(
                (int) $item->ppmp_id, (int) $item_id, (int) get_staff_user_id(),
                'draft_item_updated', 'Requestor updated a draft Non-CSE item.', $update
            );
            $this->facade->sync_ppmp_unresolved_item_summary((int) $item->ppmp_id);
        }

        return true;
    }

    /**
     * Deletes a Non-CSE item along with its item-level attachments (including physical files),
     * review row, review logs, then recalculates the PPMP total and syncs the unresolved item summary.
     * @param int $item_id
     * @return bool  False when the item does not exist.
     */
    public function delete_ppmp_item($item_id)
    {
        $item = $this->db->where('id', $item_id)->get(db_prefix() . 'procurement_ppmp_items')->row();
        if (!$item) return false;

        $this->delete_ppmp_item_attachments_for_item((int) $item_id);
        $this->db->where('ppmp_item_id', (int) $item_id)->delete(db_prefix() . 'procurement_ppmp_item_reviews');
        $this->db->where('ppmp_item_id', (int) $item_id)->delete(db_prefix() . 'procurement_ppmp_item_review_logs');
        $this->db->where('id', $item_id)->delete(db_prefix() . 'procurement_ppmp_items');
        $this->facade->recalculate_total($item->ppmp_id);
        $this->facade->sync_ppmp_unresolved_item_summary((int) $item->ppmp_id);
        return true;
    }

    // ─── Item-level attachments ───────────────────────────────────

    /**
     * Returns all item-level attachment rows for the given PPMP item, ordered by creation date.
     * @param int $item_id
     * @return array
     */
    public function get_ppmp_item_attachments($item_id)
    {
        return $this->db->where('ppmp_item_id', (int) $item_id)
            ->order_by('created_at', 'ASC')
            ->get(db_prefix() . 'procurement_ppmp_item_attachments')
            ->result_array();
    }

    /**
     * Inserts an item-level attachment record and returns the new ID.
     * @param array $data  Must include ppmp_item_id, ppmp_id, file_name, original_name, uploaded_by.
     * @return int
     */
    public function add_ppmp_item_attachment(array $data)
    {
        $this->db->insert(db_prefix() . 'procurement_ppmp_item_attachments', $data);
        return (int) $this->db->insert_id();
    }

    /**
     * Deletes all item-level attachments for the given item, removing physical files from disk first.
     * @param int $item_id
     */
    public function delete_ppmp_item_attachments_for_item($item_id)
    {
        $attachments = $this->get_ppmp_item_attachments((int) $item_id);
        foreach ($attachments as $attachment) {
            $path = FCPATH . 'uploads/procurement/item_attachments/' . (string) ($attachment['file_name'] ?? '');
            if ($path !== '' && file_exists($path)) {
                @unlink($path);
            }
        }

        $this->db->where('ppmp_item_id', (int) $item_id)
            ->delete(db_prefix() . 'procurement_ppmp_item_attachments');
    }
}
