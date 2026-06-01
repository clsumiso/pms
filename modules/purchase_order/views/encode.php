<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$active_group = $active_vendor_group ?? null;
$existing_po_row = $existing_po ?? null;
$multiple_vendors_selected = count((array) ($recommended_vendor_groups ?? [])) > 1;
?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <style>
            .po-encode-shell{display:grid;grid-template-columns:minmax(0,1.45fr) minmax(300px,.8fr);gap:18px}
            .po-card{background:#fff;border:1px solid #d8e6d2;border-radius:14px;box-shadow:0 6px 18px rgba(60,89,47,.07);margin-bottom:18px}
            .po-card-head{padding:14px 16px;border-bottom:1px solid #e5eee0;font-weight:800;color:#2b4720;background:#f6faf3;border-radius:14px 14px 0 0}
            .po-card-body{padding:16px}
            .po-card.po-card-recommended{border-color:#b9d0ef}
            .po-card.po-card-recommended .po-card-head{background:#edf4fd;color:#1d4f78;border-bottom-color:#cfe0f5}
            .po-card.po-card-selection{border-color:#cfe2c3}
            .po-card.po-card-selection .po-card-head{background:#f3f8ef;color:#2f5721;border-bottom-color:#dce9d4}
            .po-card.po-card-notes{border-color:#ead9a7}
            .po-card.po-card-notes .po-card-head{background:#fff8e6;color:#7b5b10;border-bottom-color:#efdfae}
            .po-vendor-tabs{display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px}
            .po-vendor-tab{display:inline-flex;align-items:center;gap:8px;padding:10px 14px;border-radius:999px;border:1px solid #cfe0c7;background:#f8fbf6;color:#2d4822;font-weight:700}
            .po-vendor-tab.active{background:#2f5322;border-color:#2f5322;color:#fff}
            .po-summary{background:linear-gradient(135deg,#2d4a22 0%,#5c8145 100%);color:#fff;border-radius:14px;padding:16px}
            .po-summary-line{display:flex;justify-content:space-between;gap:12px;padding:8px 0;border-bottom:1px solid rgba(255,255,255,.15)}
            .po-summary-line:last-child{border-bottom:0}
            .po-table thead th{background:#f1f8ed;color:#27411d;font-size:12px;text-transform:uppercase;letter-spacing:.05em}
            .po-table thead tr.po-group-header th{font-size:11px;letter-spacing:.08em}
            .po-table thead tr.po-group-header th.po-group-ppmp{background:#e8f1fb;color:#1d4f78;border-color:#c4d8f0}
            .po-table thead tr.po-group-header th.po-group-vendor{background:#fff3db;color:#7d5600;border-color:#ead29d}
            .po-table thead tr.po-detail-header th.po-col-ppmp{background:#f3f8fe;color:#24557f}
            .po-table thead tr.po-detail-header th.po-col-vendor{background:#fff8ea;color:#7b5b10}
            .po-watermark-note{background:#fff8e6;border:1px solid #ecd79b;border-radius:12px;padding:14px;color:#7b5b10;font-size:13px}
            .po-multi-vendor-note{background:#eef6ff;border:1px solid #bfd8f3;border-radius:12px;padding:14px;margin-bottom:16px;color:#1d4f78;font-size:13px}
            .po-hero{background:linear-gradient(135deg,#2d4a22 0%,#567d40 70%,#80a95f 100%);color:#fff;border-radius:16px;padding:20px 22px;margin-bottom:18px}
            .po-hero-title{font-size:24px;font-weight:800}
            .po-hero-sub{font-size:13px;opacity:.9;margin-top:4px}
            .po-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
            .po-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.25);font-size:12px;font-weight:700}
            .po-inline-check{display:flex;gap:8px;align-items:center}
            .po-inline-check .btn{white-space:nowrap}
            @media (max-width: 991px){.po-encode-shell{grid-template-columns:1fr}}
        </style>

        <?php
        $active_vendor_name = trim((string) ($active_group['vendor_name'] ?? ($active_group['quotation']->company_name ?? '')));
        ?>
        <div class="po-hero">
            <div class="po-hero-title">Purchase Order Encoding</div>
            <div class="po-hero-sub">Encode the vendor-specific Purchase Order for the recommended award. Review the comparison table, then fill in the PO details on the right.</div>
            <div class="po-chip-row">
                <span class="po-chip"><i class="fa fa-hashtag"></i><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></span>
                <?php if (!empty($ppmp->control_number)): ?><span class="po-chip"><i class="fa fa-book"></i><?php echo htmlspecialchars($ppmp->control_number); ?></span><?php endif; ?>
                <?php if ($active_vendor_name !== ''): ?><span class="po-chip"><i class="fa fa-building-o"></i><?php echo htmlspecialchars($active_vendor_name); ?></span><?php endif; ?>
                <span class="po-chip"><i class="fa fa-shopping-bag"></i><?php echo count($purchase_orders ?? []); ?> Encoded PO<?php echo count($purchase_orders ?? []) === 1 ? '' : 's'; ?></span>
                <span class="po-chip"><i class="fa fa-users"></i><?php echo count($recommended_vendor_groups ?? []); ?> Recommended Vendor<?php echo count($recommended_vendor_groups ?? []) === 1 ? '' : 's'; ?></span>
            </div>
        </div>

        <div class="po-card">
            <div class="po-card-head">PO Encoding</div>
            <div class="po-card-body">
                <div class="po-vendor-tabs">
                    <?php foreach ($recommended_vendor_groups as $group): ?>
                        <?php $is_active = (int) ($group['vendor_id'] ?? 0) === (int) ($active_vendor_id ?? 0); ?>
                        <a href="<?php echo admin_url('purchase_order/encode/' . (int) $pr->id . '?vendor=' . (int) ($group['vendor_id'] ?? 0)); ?>" class="po-vendor-tab<?php echo $is_active ? ' active' : ''; ?>">
                            <i class="fa fa-building-o"></i>
                            <?php echo htmlspecialchars($group['vendor_name'] ?? 'Vendor'); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <?php if ($multiple_vendors_selected): ?>
                    <div class="po-multi-vendor-note">
                        <strong>Multiple recommended vendors detected.</strong>
                        The finalized recommendation is item-based, so different PR items may be awarded to different vendors. Use the vendor tabs to encode one vendor-specific Purchase Order at a time and let the item quantities determine what will be purchased from each vendor.
                    </div>
                <?php endif; ?>

                <?php if (empty($active_group)): ?>
                    <p class="text-muted mbot0">No recommended vendor grouping is available yet for PO encoding.</p>
                <?php else: ?>
                    <div class="po-card po-card-recommended">
                        <div class="po-card-head">Recommended Vendor Items</div>
                        <div class="po-card-body">
                            <div class="table-responsive">
                                <table class="table table-bordered po-table">
                                    <thead>
                                        <tr class="po-group-header">
                                            <th colspan="4" class="text-center po-group-ppmp">PPMP Request Information</th>
                                            <th colspan="3" class="text-center po-group-vendor">Vendor Item Details</th>
                                        </tr>
                                        <tr class="po-detail-header">
                                            <th class="po-col-ppmp">PR Item</th>
                                            <th class="po-col-ppmp">General Name of the Item</th>
                                            <th class="po-col-ppmp">UOM</th>
                                            <th class="po-col-ppmp">Quantity</th>
                                            <th class="po-col-vendor">Offered Specification</th>
                                            <th class="text-right po-col-vendor">Quoted Unit Price</th>
                                            <th class="text-right po-col-vendor">Quoted Total</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ((array) ($active_group['rows'] ?? []) as $row): ?>
                                            <?php
                                            $ppmp_general_name = trim((string) ($row['pr_item']->description ?? $row['pr_item']->item_name ?? ''));
                                            $offered_specification = trim((string) ($row['quotation_item']->offer_description ?? ''));
                                            if ($offered_specification === '') {
                                                $offered_specification = trim((string) ($row['quotation_item']->bidder_brand_model ?? ''));
                                            }
                                            if ($offered_specification === '') {
                                                $offered_specification = $ppmp_general_name !== '' ? $ppmp_general_name : trim((string) ($row['pr_item']->item_name ?? 'Item'));
                                            }
                                            ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['pr_item']->item_name ?? 'Item'); ?></td>
                                                <td><?php echo htmlspecialchars($ppmp_general_name !== '' ? $ppmp_general_name : '—'); ?></td>
                                                <td><?php echo htmlspecialchars($row['pr_item']->unit ?? '—'); ?></td>
                                                <td class="text-right"><?php echo number_format((float) ($row['pr_item']->quantity ?? 0), 2); ?></td>
                                                <td><?php echo htmlspecialchars($offered_specification !== '' ? $offered_specification : '—'); ?></td>
                                                <td class="text-right"><?php echo purchase_order_format_money($row['quotation_item']->unit_price ?? 0); ?></td>
                                                <td class="text-right"><?php echo purchase_order_format_money($row['quotation_item']->total_price ?? 0); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <div class="po-encode-shell">
                        <div>
                            <div class="po-card po-card-selection">
                                <div class="po-card-head">Purchase Request Item Selection</div>
                                <div class="po-card-body">
                                    <form method="post" action="<?php echo admin_url('purchase_order/save_encoding/' . (int) $pr->id); ?>" id="poEncodingForm">
                                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                                        <input type="hidden" name="vendor_id" value="<?php echo (int) ($active_group['vendor_id'] ?? 0); ?>">
                                        <input type="hidden" name="quotation_id" value="<?php echo (int) ($active_group['quotation_id'] ?? 0); ?>">

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label class="control-label">PO Number</label>
                                                    <div class="po-inline-check">
                                                        <input type="text" name="po_number" id="poNumberField" class="form-control" value="<?php echo htmlspecialchars($existing_po_row->po_number ?? ''); ?>">
                                                        <button type="button" class="btn btn-default" id="poNumberCheckButton" title="Check duplicate PO number">
                                                            <i class="fa fa-question-circle"></i>
                                                        </button>
                                                    </div>
                                                    <div id="poNumberStatus" class="text-muted" style="font-size:12px;margin-top:6px;">Use the check button to verify the PO number before saving.</div>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label class="control-label">PO Date</label>
                                                    <input type="date" name="po_date" class="form-control" value="<?php echo htmlspecialchars($existing_po_row->po_date ?? date('Y-m-d')); ?>">
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label class="control-label">Status</label>
                                                    <select name="status" class="form-control">
                                                        <?php foreach (['draft' => 'Draft', 'for_review' => 'For Review', 'completed' => 'Completed'] as $status_key => $status_label): ?>
                                                            <option value="<?php echo $status_key; ?>" <?php echo (($existing_po_row->status ?? 'draft') === $status_key) ? 'selected' : ''; ?>><?php echo $status_label; ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label class="control-label">Certified Funds Available <span class="text-danger">*</span></label>
                                            <select name="certified_funds_staff_id" class="form-control" required>
                                                <option value="">— Select Accounting signatory —</option>
                                                <?php foreach (($certified_funds_signatories ?? []) as $signatory): ?>
                                                    <option value="<?php echo (int) ($signatory->staff_id ?? 0); ?>" <?php echo (int) ($existing_po_row->certified_funds_staff_id ?? 0) === (int) ($signatory->staff_id ?? 0) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars(($signatory->staff_name ?? 'Staff') . ' - ' . ($signatory->office_name ?? 'Accounting Office')); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="text-muted" style="font-size:12px;margin-top:6px;">This signatory will receive the funds-verification notification right after the PO is saved.</div>
                                        </div>

                                        <div class="form-group">
                                            <label class="control-label">Mode of Procurement</label>
                                            <?php
                                            $current_mode = (string) ($existing_po_row->mode_of_procurement ?? ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? ''));
                                            $modes_by_group = [];
                                            foreach (($procurement_modes ?? []) as $mode) {
                                                $group = trim((string) ($mode['mode_group'] ?? ''));
                                                $modes_by_group[$group ?: 'General'][] = $mode;
                                            }
                                            ?>
                                            <select name="mode_of_procurement" class="form-control">
                                                <option value="">— Select mode of procurement —</option>
                                                <?php foreach ($modes_by_group as $group_label => $group_modes): ?>
                                                <?php if (count($modes_by_group) > 1): ?><optgroup label="<?php echo htmlspecialchars($group_label); ?>"><?php endif; ?>
                                                <?php foreach ($group_modes as $mode): ?>
                                                <option value="<?php echo htmlspecialchars($mode['name']); ?>"
                                                    <?php echo $current_mode === $mode['name'] || $current_mode === ($mode['code'] ?? '') ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($mode['name']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                                <?php if (count($modes_by_group) > 1): ?></optgroup><?php endif; ?>
                                                <?php endforeach; ?>
                                                <?php if ($current_mode !== '' && !in_array($current_mode, array_column($procurement_modes ?? [], 'name'))): ?>
                                                <optgroup label="Current (not in list)">
                                                    <option value="<?php echo htmlspecialchars($current_mode); ?>" selected><?php echo htmlspecialchars($current_mode); ?></option>
                                                </optgroup>
                                                <?php endif; ?>
                                            </select>
                                        </div>

                                        <div class="form-group">
                                            <label class="control-label">Remarks</label>
                                            <textarea name="remarks" rows="3" class="form-control"><?php echo htmlspecialchars($existing_po_row->remarks ?? ''); ?></textarea>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-bordered po-table" id="poSelectionTable">
                                                <thead>
                                                    <tr>
                                                        <th style="width:60px;">Pick</th>
                                                        <th>PR Item</th>
                                                        <th>Vendor</th>
                                                        <th class="text-right">Remaining Qty</th>
                                                        <th style="width:120px;">Qty to Purchase</th>
                                                        <th class="text-right">Unit Price</th>
                                                        <th class="text-right">Line Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($selection_rows as $index => $row): ?>
                                                        <?php
                                                        $pr_item = $row['pr_item'];
                                                        $quotation_item = $row['quotation_item'];
                                                        $selected_qty = (float) ($row['selected_quantity'] ?? 0);
                                                        ?>
                                                        <tr>
                                                            <td class="text-center">
                                                                <input type="checkbox" class="po-select-row" name="items[<?php echo $index; ?>][selected]" value="1" <?php echo !empty($row['selected']) ? 'checked' : ''; ?>>
                                                                <input type="hidden" name="items[<?php echo $index; ?>][pr_item_id]" value="<?php echo (int) ($pr_item->id ?? 0); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][quotation_item_id]" value="<?php echo (int) ($quotation_item->id ?? 0); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][item_name]" value="<?php echo htmlspecialchars($pr_item->item_name ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][description]" value="<?php echo htmlspecialchars($quotation_item->offer_description ?? ($pr_item->description ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][uom]" value="<?php echo htmlspecialchars($pr_item->unit ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][unit_price]" class="po-unit-price" value="<?php echo (float) ($quotation_item->unit_price ?? 0); ?>">
                                                                <input type="hidden" name="items[<?php echo $index; ?>][remarks]" value="<?php echo htmlspecialchars($row['review']->recommendation_remarks ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                                                            </td>
                                                            <td>
                                                                <strong><?php echo htmlspecialchars($pr_item->item_name ?? 'Item'); ?></strong><br>
                                                                <span class="text-muted"><?php echo htmlspecialchars($quotation_item->offer_description ?? ($pr_item->description ?? '—')); ?></span>
                                                            </td>
                                                            <td><?php echo htmlspecialchars($active_group['vendor_name'] ?? 'Vendor'); ?></td>
                                                            <td class="text-right"><?php echo number_format((float) ($row['remaining_quantity'] ?? 0), 2); ?></td>
                                                            <td>
                                                                <input type="number" step="0.01" min="0" max="<?php echo htmlspecialchars((string) ($row['remaining_quantity'] ?? 0)); ?>" name="items[<?php echo $index; ?>][quantity]" class="form-control po-row-qty" value="<?php echo htmlspecialchars((string) $selected_qty); ?>">
                                                            </td>
                                                            <td class="text-right"><?php echo purchase_order_format_money($quotation_item->unit_price ?? 0); ?></td>
                                                            <td class="text-right po-line-total"><?php echo purchase_order_format_money(($quotation_item->unit_price ?? 0) * $selected_qty); ?></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <button type="submit" class="btn btn-success">
                                            <i class="fa fa-save"></i> Save Vendor Purchase Order
                                        </button>
                                        <a href="<?php echo admin_url('purchase_order/manage/' . (int) $pr->id); ?>" class="btn btn-default">
                                            <i class="fa fa-arrow-left"></i> Back to Overview
                                        </a>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="po-summary">
                                <div style="font-size:18px;font-weight:800;margin-bottom:12px;">Encoding Summary</div>
                                <div class="po-summary-line"><span>Selected Vendor</span><strong><?php echo htmlspecialchars($active_group['vendor_name'] ?? 'Vendor'); ?></strong></div>
                                <div class="po-summary-line"><span>Selected Rows</span><strong id="poSummaryRows">0</strong></div>
                                <div class="po-summary-line"><span>Total Selected Quantity</span><strong id="poSummaryQty">0.00</strong></div>
                                <div class="po-summary-line"><span>Total Amount</span><strong id="poSummaryTotal"><?php echo purchase_order_format_money(0); ?></strong></div>
                            </div>

                            <div class="po-card po-card-notes">
                                <div class="po-card-head">Encoding Notes</div>
                                <div class="po-card-body">
                                    <div class="po-watermark-note">
                                        <strong>Rule:</strong> one PR item can only be assigned to this one vendor in the current encoding save, and the quantity cannot exceed the remaining approved PR balance.
                                    </div>
                                    <div class="po-watermark-note" style="margin-top:12px;">
                                        <strong>Abstract Preview:</strong> the preview remains view-only and carries the watermark <strong>DIGITAL COPY ONLY- NOT VALID FOR OFFICAL RECORD</strong>.
                                    </div>
                                    <div style="margin-top:12px;">
                                        <a href="<?php echo admin_url('purchase_order/abstract_preview/' . (int) $pr->id); ?>" target="_blank" class="btn btn-default btn-block">
                                            <i class="fa fa-external-link"></i> Open Abstract Preview
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<div class="modal fade" id="poNumberDuplicateModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> Duplicate PO Number Found</h4>
            </div>
            <div class="modal-body" id="poDuplicateModalBody">
            </div>
        </div>
    </div>
</div>
<script>
(function () {
    function money(value) {
        return '₱ ' + (parseFloat(value || 0).toFixed(2)).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    function clampQuantityInput(input) {
        if (!input) { return 0; }

        var raw = parseFloat(input.value || 0);
        var max = parseFloat(input.getAttribute('max') || 0);
        if (isNaN(raw) || raw < 0) {
            raw = 0;
        }
        if (!isNaN(max) && max >= 0 && raw > max) {
            raw = max;
        }

        input.value = raw.toFixed(2).replace(/\.00$/, '');
        return raw;
    }

    function updateSummary() {
        var rows = document.querySelectorAll('#poSelectionTable tbody tr');
        var count = 0;
        var quantity = 0;
        var total = 0;

        rows.forEach(function (row) {
            var checkbox = row.querySelector('.po-select-row');
            var qtyInput = row.querySelector('.po-row-qty');
            var unitInput = row.querySelector('.po-unit-price');
            var lineCell = row.querySelector('.po-line-total');
            var qty = clampQuantityInput(qtyInput);
            var unit = parseFloat(unitInput ? unitInput.value : 0) || 0;
            var lineTotal = qty * unit;

            if (lineCell) {
                lineCell.textContent = money(lineTotal);
            }

            if (checkbox && checkbox.checked && qty > 0) {
                count += 1;
                quantity += qty;
                total += lineTotal;
            }
        });

        document.getElementById('poSummaryRows').textContent = count;
        document.getElementById('poSummaryQty').textContent = quantity.toFixed(2);
        document.getElementById('poSummaryTotal').textContent = money(total);
    }

    document.querySelectorAll('.po-select-row, .po-row-qty').forEach(function (input) {
        input.addEventListener('input', updateSummary);
        input.addEventListener('change', updateSummary);
        input.addEventListener('blur', updateSummary);
    });

    var poNumberField = document.getElementById('poNumberField');
    var poNumberStatus = document.getElementById('poNumberStatus');
    var poNumberCheckButton = document.getElementById('poNumberCheckButton');
    var poEncodingForm = document.getElementById('poEncodingForm');
    var duplicateExists = false;

    function setPoStatus(message, isError) {
        if (!poNumberStatus) { return; }
        poNumberStatus.textContent = message;
        poNumberStatus.style.color = isError ? '#b94a48' : '#6b7d63';
    }

    function renderDuplicateSummary(summary) {
        var body = document.getElementById('poDuplicateModalBody');
        if (!body || !summary) { return; }

        body.innerHTML = ''
            + '<p><strong>PO Number:</strong> ' + (summary.po_number || '') + '</p>'
            + '<p><strong>PR Number:</strong> ' + (summary.pr_number || '—') + '</p>'
            + '<p><strong>Vendor:</strong> ' + (summary.company_name || '—') + '</p>'
            + '<p><strong>Total Amount:</strong> ' + money(summary.total_amount || 0) + '</p>'
            + '<p><strong>Certified Funds Available:</strong> ' + (summary.certified_funds_name || 'Not yet selected') + '</p>'
            + '<p><strong>Status:</strong> ' + (summary.status || 'draft') + '</p>';
    }

    function checkPoNumber() {
        if (!poNumberField || !window.jQuery) { return; }
        var value = (poNumberField.value || '').trim();
        if (!value) {
            duplicateExists = false;
            setPoStatus('Enter a PO number first before checking.', true);
            return;
        }

        if (poNumberCheckButton) {
            poNumberCheckButton.disabled = true;
            poNumberCheckButton.innerHTML = '<i class="fa fa-spinner fa-spin"></i>';
        }
        setPoStatus('Checking PO number...', false);
        jQuery.post(<?php echo json_encode(admin_url('purchase_order/check_po_number')); ?>, {
            <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>,
            po_number: value,
            exclude_po_id: <?php echo (int) ($existing_po_row->id ?? 0); ?>
        }, function (payload) {
            duplicateExists = !!(payload && payload.exists);
            if (duplicateExists) {
                setPoStatus(payload.message || 'This PO number is already in use.', true);
                renderDuplicateSummary(payload.summary || null);
                jQuery('#poNumberDuplicateModal').modal('show');
            } else {
                setPoStatus((payload && payload.message) || 'The PO number is available.', false);
            }
        }, 'json').fail(function () {
            duplicateExists = false;
            setPoStatus('Unable to verify the PO number right now.', true);
        }).always(function () {
            if (poNumberCheckButton) {
                poNumberCheckButton.disabled = false;
                poNumberCheckButton.innerHTML = '<i class="fa fa-question-circle"></i>';
            }
        });
    }

    if (poNumberCheckButton) {
        poNumberCheckButton.addEventListener('click', checkPoNumber);
    }
    if (poNumberField) {
        poNumberField.addEventListener('blur', function () {
            if ((poNumberField.value || '').trim() !== '') {
                checkPoNumber();
            }
        });
    }
    if (poEncodingForm) {
        poEncodingForm.addEventListener('submit', function (event) {
            if (duplicateExists) {
                event.preventDefault();
                setPoStatus('Use a unique PO number before saving.', true);
                jQuery('#poNumberDuplicateModal').modal('show');
            }
        });
    }

    updateSummary();
}());
</script>
