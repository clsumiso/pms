<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$is_edit   = isset($pr);
$form_id   = $is_edit ? $pr->id : null;
$fund_label = ($ppmp->fund_source_name ?? '') . ($ppmp->fund_source_code ? ' (' . $ppmp->fund_source_code . ')' : '');
?>
<div id="wrapper">
<div class="content procurement-pr-create">

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text-o',
        'title'    => htmlspecialchars($title),
        'subtitle' => $is_edit
            ? 'Edit Purchase Request — save and resubmit when ready'
            : 'Creating PR from PPMP: ' . htmlspecialchars($ppmp->control_number ?? ''),
        'actions'  => '<a href="' . admin_url('procurement_request/purchase_request/my_requests') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back</a>',
    ]); ?>

    <!-- PPMP Reference Banner -->
    <div class="pm-ppmp-banner" style="margin-bottom:20px;">
        <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:10px;">
            <div>
                <strong>PPMP Reference:</strong> <?php echo htmlspecialchars($ppmp->control_number ?? 'N/A'); ?>
                &nbsp;|&nbsp;
                <strong>General Description:</strong> <?php echo htmlspecialchars($ppmp->general_description ?? '—'); ?>
            </div>
            <div>
                <strong>Fund Cluster:</strong> <?php echo htmlspecialchars($fund_label); ?>
                &nbsp;|&nbsp;
                <strong>Department:</strong> <?php echo htmlspecialchars($ppmp->department_name ?? '—'); ?>
            </div>
        </div>
    </div>

    <div class="pm-info-grid" style="margin-bottom:18px;">
        <div class="pm-info-item">
            <div class="pm-info-label">PR Flow</div>
            <div class="pm-info-value">End User Draft -> Department Head Approval -> BAC Review -> PR Number</div>
        </div>
        <div class="pm-info-item">
            <div class="pm-info-label">Auto-Pulled From PPMP</div>
            <div class="pm-info-value">Item name, unit, specification, fund cluster, unit cost, and source details</div>
        </div>
        <div class="pm-info-item">
            <div class="pm-info-label">PR Allocation Rule</div>
            <div class="pm-info-value">You can create multiple PRs from one PPMP as long as the item still has remaining quantity or amount to request.</div>
        </div>
    </div>

    <form id="pr-form">
        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
        <?php echo form_hidden('ppmp_id', $ppmp->id); ?>
        <?php if ($is_edit): ?>
            <?php echo form_hidden('pr_id', $form_id); ?>
        <?php endif; ?>

        <!-- Section 1: Purpose -->
        <div class="row">
            <div class="col-md-12">
                <?php echo pr_panel_open('Section 1 — Purpose / Description', 'fa-align-left'); ?>
                <div class="pm-panel-body">
                    <div class="form-group">
                        <label>Purpose / Project Description <span class="text-danger">*</span></label>
                        <textarea name="purpose" id="purpose" class="form-control" rows="3" required
                                  placeholder="State the purpose of this purchase request..."><?php
                            echo htmlspecialchars($is_edit ? $pr->purpose : ($ppmp->project_purpose ?? ''));
                        ?></textarea>
                        <span class="help-block">Pre-filled from PPMP. You may edit if needed.</span>
                    </div>
                </div>
                <?php echo pr_panel_close(); ?>
            </div>
        </div>

        <!-- Section 2: Item Selection -->
        <div class="row" style="margin-top:15px;">
            <div class="col-md-12">
                <?php echo pr_panel_open('Section 2 — Select Items from PPMP', 'fa-list-ul',
                    '<small class="text-muted" style="margin-right:8px;">Select items and set the quantity needed for this PR</small>'
                ); ?>
                <div class="pm-panel-body">
                    <div style="margin-bottom:10px;">
                        <button type="button" id="btn-select-all" class="btn btn-xs btn-default">
                            <i class="fa fa-check-square-o"></i> Select All
                        </button>
                        <button type="button" id="btn-deselect-all" class="btn btn-xs btn-default">
                            <i class="fa fa-square-o"></i> Deselect All
                        </button>
                        <span class="text-muted" style="margin-left:10px; font-size:12px;">
                            Quantity cannot exceed the remaining PPMP balance. Unit cost is fixed from PPMP.
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="pm-items-table table" id="items-select-table">
                            <thead>
                                <tr>
                                    <th style="width:40px;"><input type="checkbox" id="chk-all"></th>
                                    <th>Item Name</th>
                                    <th>Unit</th>
                                    <th>Required Specifications</th>
                                    <th>Fund Cluster</th>
                                    <th style="width:110px;">PR Qty</th>
                                    <th>PPMP Qty</th>
                                    <th>Already Requested</th>
                                    <th>Remaining</th>
                                    <th>Unit Cost</th>
                                    <th>Total Cost</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ppmp_items as $idx => $item):
                                    $selected_qty = $item->remaining_quantity;
                                    $is_checked   = false;
                                    if ($is_edit && isset($items)) {
                                        foreach ($items as $saved) {
                                            if ((int)$saved->ppmp_item_id == (int)$item->id && $saved->ppmp_item_type == $item->type) {
                                                $selected_qty = $saved->quantity;
                                                $is_checked   = true;
                                                break;
                                            }
                                        }
                                    }
                                    $remaining_qty = (float) ($item->remaining_quantity ?? $item->quantity);
                                    $requested_qty = (float) ($item->requested_quantity ?? 0);
                                    $row_disabled = !$is_checked && $remaining_qty <= 0;
                                ?>
                                <tr class="item-row"
                                    data-unit-price="<?php echo $item->unit_price; ?>"
                                    data-max-qty="<?php echo $remaining_qty; ?>">
                                    <td>
                                        <input type="checkbox" class="item-checkbox"
                                               <?php echo $is_checked ? 'checked' : ''; ?>
                                               <?php echo $row_disabled ? 'disabled' : ''; ?>>
                                        <input type="hidden" name="items[<?php echo $idx; ?>][ppmp_item_id]"   value="<?php echo $item->id; ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][ppmp_item_type]" value="<?php echo htmlspecialchars($item->type); ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][item_name]"      value="<?php echo htmlspecialchars($item->item_name); ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][description]"    value="<?php echo htmlspecialchars($item->description ?? ''); ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][unit]"           value="<?php echo htmlspecialchars($item->unit ?? ''); ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][unit_price]"     value="<?php echo $item->unit_price; ?>">
                                        <input type="hidden" name="items[<?php echo $idx; ?>][fund_source]"    value="<?php echo htmlspecialchars($fund_label); ?>">
                                        <input type="hidden" class="item-selected-flag" name="items[<?php echo $idx; ?>][selected]" value="<?php echo $is_checked ? '1' : '0'; ?>">
                                    </td>
                                    <td><strong><?php echo htmlspecialchars($item->item_name); ?></strong></td>
                                    <td><?php echo htmlspecialchars($item->unit ?? '—'); ?></td>
                                    <td><small><?php echo htmlspecialchars($item->description ?? '—'); ?></small></td>
                                    <td><small><?php echo htmlspecialchars($fund_label); ?></small></td>
                                    <td>
                                        <input type="number"
                                               name="items[<?php echo $idx; ?>][quantity]"
                                               class="form-control item-qty"
                                               value="<?php echo $selected_qty; ?>"
                                               min="1"
                                               max="<?php echo $remaining_qty; ?>"
                                               style="width:80px;"
                                               <?php echo ($is_checked && !$row_disabled) ? '' : 'disabled'; ?>>
                                    </td>
                                    <td><?php echo number_format($item->quantity, 2); ?></td>
                                    <td><?php echo number_format($requested_qty, 2); ?></td>
                                    <td>
                                        <strong><?php echo number_format($remaining_qty, 2); ?></strong>
                                        <?php if ($remaining_qty <= 0): ?>
                                            <div class="text-danger" style="font-size:11px;">Fully requested</div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo pr_format_money($item->unit_price); ?></td>
                                    <td class="item-total">
                                        <?php echo pr_format_money(($is_checked ? $selected_qty : 0) * $item->unit_price); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr style="background:#f5f5f5;">
                                    <td colspan="10" class="text-right"><strong>Total ABC Amount:</strong></td>
                                    <td><strong id="grand-total">₱ 0.00</strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <?php echo pr_panel_close(); ?>
            </div>
        </div>

        <!-- Action Bar -->
        <div class="row" style="margin-top:15px; margin-bottom:30px;">
            <div class="col-md-12 text-right">
                <a href="<?php echo admin_url('procurement_request/purchase_request/my_requests'); ?>"
                   class="btn btn-default">Cancel</a>
                <button type="button" id="btn-save-pr" class="btn btn-success" style="margin-left:8px;">
                    <i class="fa fa-save"></i>
                    <?php echo $is_edit ? 'Update Purchase Request' : 'Save as Draft'; ?>
                </button>
            </div>
        </div>

    </form>

</div><!-- .content -->
</div><!-- #wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf_name  = '<?php echo $this->security->get_csrf_token_name(); ?>';
    var csrf_token = '<?php echo $this->security->get_csrf_hash(); ?>';
    var isEdit     = <?php echo $is_edit ? 'true' : 'false'; ?>;
    var formId     = <?php echo $is_edit ? (int)$form_id : 'null'; ?>;

    function formatMoney(n) {
        return '₱ ' + parseFloat(n).toLocaleString('en-PH', {minimumFractionDigits:2, maximumFractionDigits:2});
    }

    function recalcRow(row) {
        var chk       = row.querySelector('.item-checkbox');
        var qtyInput  = row.querySelector('.item-qty');
        var unitPrice = parseFloat(row.dataset.unitPrice) || 0;
        var qty       = chk && chk.checked ? (parseFloat(qtyInput.value) || 0) : 0;
        row.querySelector('.item-total').textContent = formatMoney(qty * unitPrice);
        row.querySelector('.item-selected-flag').value = (chk && chk.checked) ? '1' : '0';
    }

    function recalcTotal() {
        var grand = 0;
        document.querySelectorAll('.item-row').forEach(function (row) {
            var chk = row.querySelector('.item-checkbox');
            if (chk && chk.checked) {
                grand += (parseFloat(row.dataset.unitPrice) || 0) * (parseFloat(row.querySelector('.item-qty').value) || 0);
            }
        });
        document.getElementById('grand-total').textContent = formatMoney(grand);
    }

    // Checkbox toggles qty input
    document.querySelectorAll('.item-checkbox').forEach(function (chk) {
        chk.addEventListener('change', function () {
            var row = this.closest('tr.item-row');
            row.querySelector('.item-qty').disabled = !this.checked;
            recalcRow(row);
            recalcTotal();
        });
    });

    // Qty input recalc
    document.querySelectorAll('.item-qty').forEach(function (input) {
        input.addEventListener('input', function () {
            var row    = this.closest('tr.item-row');
            var maxQty = parseFloat(row.dataset.maxQty) || 0;
            if (parseFloat(this.value) > maxQty) this.value = maxQty;
            if (parseFloat(this.value) < 1) this.value = 1;
            recalcRow(row);
            recalcTotal();
        });
    });

    // Header checkbox
    document.getElementById('chk-all').addEventListener('change', function () {
        document.querySelectorAll('.item-checkbox').forEach(function (c) {
            c.checked = this.checked;
            c.dispatchEvent(new Event('change'));
        }.bind(this));
    });
    document.getElementById('btn-select-all').addEventListener('click', function () {
        document.querySelectorAll('.item-checkbox').forEach(function (c) { c.checked = true; c.dispatchEvent(new Event('change')); });
    });
    document.getElementById('btn-deselect-all').addEventListener('click', function () {
        document.querySelectorAll('.item-checkbox').forEach(function (c) { c.checked = false; c.dispatchEvent(new Event('change')); });
    });

    recalcTotal();

    // Save
    document.getElementById('btn-save-pr').addEventListener('click', function () {
        var purpose = document.getElementById('purpose').value.trim();
        if (!purpose) { alert('Please enter the purpose.'); return; }
        if (!document.querySelector('.item-checkbox:checked')) { alert('Please select at least one item.'); return; }

        var formData = new FormData(document.getElementById('pr-form'));
        formData.set(csrf_name, csrf_token);

        var btn = this;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> Saving...';

        var url = isEdit
            ? '<?php echo admin_url('procurement_request/purchase_request/update/'); ?>' + formId
            : '<?php echo admin_url('procurement_request/purchase_request/store'); ?>';

        fetch(url, { method: 'POST', body: formData })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                btn.disabled = false;
                btn.innerHTML = isEdit
                    ? '<i class="fa fa-save"></i> Update Purchase Request'
                    : '<i class="fa fa-save"></i> Save as Draft';
                if (res.success) {
                    window.location.href = res.redirect;
                } else {
                    alert(res.message || 'Save failed. Please try again.');
                }
            })
            .catch(function () {
                btn.disabled = false;
                alert('A network error occurred. Please try again.');
            });
    });
});
</script>

<?php init_tail(); ?>
