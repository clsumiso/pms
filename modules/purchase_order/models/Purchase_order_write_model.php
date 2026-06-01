<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order_write_model extends CI_Model
{
    /**
     * Loads upstream PR data and the PO read model used for quantity-balance enforcement.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->model('purchase_order/Purchase_order_read_model', 'po_read_model');
        require_once(module_dir_path('purchase_order') . 'helpers/purchase_order_helper.php');
    }

    /**
     * Creates or updates one vendor-scoped module-owned Purchase Order from the encoding page.
     */
    public function save_purchase_order_encoding($pr_id, $vendor_id, array $data, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $vendor_id = (int) $vendor_id;
        $staff_id = (int) $staff_id;
        if ($pr_id <= 0 || $vendor_id <= 0) {
            return false;
        }

        $activePo = $this->po_read_model->get_purchase_order_by_pr_vendor($pr_id, $vendor_id);
        $remainingMap = $this->po_read_model->get_remaining_quantity_map($pr_id, (int) ($activePo->id ?? 0));
        $headerTable = db_prefix() . 'po_purchase_orders';
        $itemTable = db_prefix() . 'po_purchase_order_items';
        $poNumber = trim((string) ($data['po_number'] ?? ''));
        if ($poNumber !== '' && $this->po_number_exists($poNumber, (int) ($activePo->id ?? 0))) {
            return false;
        }

        $lineItems = $this->build_validated_line_items((array) ($data['items'] ?? []), $remainingMap);
        if (empty($lineItems)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        if ($poNumber === '') {
            $poNumber = $this->generate_po_number();
        }

        $payload = [
            'pr_id' => $pr_id,
            'vendor_id' => $vendor_id,
            'quotation_id' => !empty($data['quotation_id']) ? (int) $data['quotation_id'] : null,
            'po_number' => $poNumber,
            'po_date' => !empty($data['po_date']) ? $data['po_date'] : date('Y-m-d'),
            'mode_of_procurement' => trim((string) ($data['mode_of_procurement'] ?? '')),
            'status' => trim((string) ($data['status'] ?? 'draft')) ?: 'draft',
            'certified_funds_staff_id' => !empty($data['certified_funds_staff_id']) ? (int) $data['certified_funds_staff_id'] : null,
            'funds_verification_status' => !empty($data['certified_funds_staff_id']) ? 'pending_certification' : 'unassigned',
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'updated_by' => $staff_id > 0 ? $staff_id : null,
            'updated_at' => $now,
        ];

        if ($activePo) {
            $this->db->where('id', (int) $activePo->id)->update($headerTable, $payload);
            $poId = (int) $activePo->id;
        } else {
            $payload['created_by'] = $staff_id > 0 ? $staff_id : null;
            $payload['created_at'] = $now;
            $this->db->insert($headerTable, $payload);
            $poId = (int) $this->db->insert_id();
        }

        if ($poId <= 0) {
            return false;
        }

        $this->db->where('po_id', $poId)->delete($itemTable);
        $total = 0.0;
        foreach ($lineItems as $index => $item) {
            $lineTotal = (float) $item['quantity'] * (float) $item['unit_price'];
            $total += $lineTotal;

            $this->db->insert($itemTable, [
                'po_id' => $poId,
                'pr_item_id' => (int) $item['pr_item_id'],
                'quotation_item_id' => (int) $item['quotation_item_id'],
                'item_name' => $item['item_name'],
                'description' => $item['description'],
                'uom' => $item['uom'],
                'quantity' => $item['quantity'],
                'unit_price' => $item['unit_price'],
                'total_amount' => $lineTotal,
                'remarks' => $item['remarks'],
                'sort_order' => $index + 1,
            ]);
        }

        $this->db->where('id', $poId)->update($headerTable, ['total_amount' => $total]);
        $this->notify_certified_funds_signatory($poId, (int) ($payload['certified_funds_staff_id'] ?? 0), $staff_id);

        return $poId;
    }

    /**
     * Marks the Accounting certification step complete for the selected PO.
     */
    public function certify_funds_available($po_id, $staff_id, array $data = [])
    {
        $purchase_order = $this->po_read_model->get_purchase_order_by_id((int) $po_id);
        $staff_id = (int) $staff_id;
        if (!$purchase_order || $staff_id <= 0 || (int) ($purchase_order->certified_funds_staff_id ?? 0) !== $staff_id) {
            return false;
        }

        return $this->db->where('id', (int) $po_id)->update(db_prefix() . 'po_purchase_orders', [
            'funds_verification_status' => 'verified',
            'funds_verified_by' => $staff_id,
            'funds_verified_at' => date('Y-m-d H:i:s'),
            'accounting_remarks' => trim((string) ($data['accounting_remarks'] ?? '')),
            'status' => ((string) ($purchase_order->status ?? 'draft') === 'completed') ? 'completed' : 'accounting_verified',
            'updated_by' => $staff_id,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Generates the next vendor-scoped PO number inside the module-owned table.
     */
    protected function generate_po_number()
    {
        $table = db_prefix() . 'po_purchase_orders';
        $count = $this->db->count_all($table) + 1;

        return 'PO-' . date('Y') . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Returns true when another module-owned PO already uses the requested PO number.
     */
    protected function po_number_exists($po_number, $exclude_po_id = 0)
    {
        $table = db_prefix() . 'po_purchase_orders';
        if (trim((string) $po_number) === '' || !$this->db->table_exists($table)) {
            return false;
        }

        $this->db->from($table)->where('po_number', trim((string) $po_number));
        if ((int) $exclude_po_id > 0) {
            $this->db->where('id !=', (int) $exclude_po_id);
        }

        return $this->db->count_all_results() > 0;
    }

    /**
     * Validates selected PO rows and clamps quantities to the remaining approved PR balance.
     */
    protected function build_validated_line_items(array $postedItems, array $remainingMap)
    {
        $lineItems = [];
        $seenPrItemIds = [];

        foreach ($postedItems as $item) {
            $selected = !empty($item['selected']);
            $prItemId = (int) ($item['pr_item_id'] ?? 0);
            $quotationItemId = (int) ($item['quotation_item_id'] ?? 0);
            if (!$selected || $prItemId <= 0 || $quotationItemId <= 0 || isset($seenPrItemIds[$prItemId])) {
                continue;
            }

            $quantity = (float) ($item['quantity'] ?? 0);
            $remaining = (float) ($remainingMap[$prItemId] ?? 0);
            if ($quantity <= 0 || $remaining <= 0) {
                continue;
            }

            if ($quantity > $remaining) {
                $quantity = $remaining;
            }

            $seenPrItemIds[$prItemId] = true;
            $lineItems[] = [
                'pr_item_id' => $prItemId,
                'quotation_item_id' => $quotationItemId,
                'item_name' => trim((string) ($item['item_name'] ?? '')),
                'description' => trim((string) ($item['description'] ?? '')),
                'uom' => trim((string) ($item['uom'] ?? '')),
                'quantity' => $quantity,
                'unit_price' => (float) ($item['unit_price'] ?? 0),
                'remarks' => trim((string) ($item['remarks'] ?? '')),
            ];
        }

        return $lineItems;
    }

    /**
     * Sends the Accounting signatory one actionable notification after PO creation or update.
     */
    protected function notify_certified_funds_signatory($po_id, $accounting_staff_id, $actor_staff_id = 0)
    {
        $po_id = (int) $po_id;
        $accounting_staff_id = (int) $accounting_staff_id;
        $actor_staff_id = (int) $actor_staff_id;
        if ($po_id <= 0 || $accounting_staff_id <= 0 || $accounting_staff_id === $actor_staff_id || !function_exists('add_notification')) {
            return;
        }

        $purchase_order = $this->po_read_model->get_purchase_order_by_id($po_id);
        if (!$purchase_order) {
            return;
        }

        add_notification([
            'touserid' => $accounting_staff_id,
            'description' => 'purchase_order_funds_verification_needed',
            'link' => admin_url('purchase_order/funds_review/' . $po_id),
            'additional_data' => serialize([
                $purchase_order->po_number ?: ('PO #' . $po_id),
                $purchase_order->pr_number ?: ('PR #' . (int) $purchase_order->pr_id),
            ]),
        ]);

        if (function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification([$accounting_staff_id]);
        }
    }
}
