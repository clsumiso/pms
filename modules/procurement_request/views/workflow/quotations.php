<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php $current = current_url(); ?>
<?php
$item_map = [];
foreach ($edit_quotation_items as $item) {
    $item_map[$item->pr_item_id] = $item;
}
?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-files-o',
        'title' => 'Vendor Quotations',
        'subtitle' => 'Encode quotation offers from served RFQs for PR #' . htmlspecialchars($pr->pr_number ?: 'Draft'),
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request/view/' . (int) $pr->id) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR</a>',
    ]); ?>

    <?php if (is_admin()): ?>
    <div class="pm-workflow-nav">
        <?php foreach ($workflow_nav as $nav): ?>
            <a href="<?php echo $nav['href']; ?>" class="btn btn-sm <?php echo $nav['href'] === $current ? 'btn-primary' : 'btn-default'; ?>"><?php echo htmlspecialchars($nav['label']); ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($deadline_summary['has_deadline'])): ?>
        <div class="alert alert-<?php echo $deadline_summary['deadline_status'] === 'overdue' ? 'danger' : ($deadline_summary['deadline_status'] === 'warning' ? 'warning' : 'info'); ?>">
            <strong><?php echo htmlspecialchars($deadline_summary['current_step']->step_label ?? 'Current Step'); ?> deadline:</strong>
            <?php echo htmlspecialchars($deadline_summary['deadline_message']); ?>
            <?php if (!empty($deadline_summary['deadline_at'])): ?>
                Deadline is <?php echo date('M d, Y h:i A', strtotime($deadline_summary['deadline_at'])); ?>.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-7">
            <div class="pm-panel">
                <div class="pm-panel-header"><span><i class="fa fa-pencil-square-o"></i> <?php echo $edit_quotation ? 'Edit Quotation' : 'Add Quotation'; ?></span></div>
                <div class="pm-panel-body" style="padding:15px;">
                    <?php if (!$rfq): ?>
                        <div class="alert alert-warning">Create the RFQ workspace first before recording quotations.</div>
                    <?php else: ?>
                        <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('procurement_request/workflow/save_quotation/' . (int) $pr->id); ?>">
                            <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                            <input type="hidden" name="quotation_id" value="<?php echo (int) ($edit_quotation->id ?? 0); ?>">

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Vendor</label>
                                        <select name="vendor_id" class="form-control" required>
                                            <option value="">Select vendor</option>
                                            <?php $selected_vendor = $edit_quotation->vendor_id ?? 0; ?>
                                            <?php foreach ($vendors as $vendor): ?>
                                                <option value="<?php echo (int) $vendor->id; ?>" <?php echo (int) $selected_vendor === (int) $vendor->id ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($vendor->company_name); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Quotation Number</label>
                                        <input type="text" name="quotation_number" class="form-control" value="<?php echo htmlspecialchars($edit_quotation->quotation_number ?? ''); ?>">
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Quoted At</label>
                                        <input type="datetime-local" name="quoted_at" class="form-control" value="<?php echo !empty($edit_quotation->quoted_at) ? date('Y-m-d\TH:i', strtotime($edit_quotation->quoted_at)) : ''; ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <?php $quotation_status = $edit_quotation->status ?? 'received'; ?>
                                        <select name="status" class="form-control">
                                            <?php foreach (['received' => 'Received', 'opened' => 'Opened', 'evaluated' => 'Evaluated'] as $value => $label): ?>
                                                <option value="<?php echo $value; ?>" <?php echo $quotation_status === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <div class="form-group">
                                        <label>Remarks</label>
                                        <input type="text" name="remarks" class="form-control" value="<?php echo htmlspecialchars($edit_quotation->remarks ?? ''); ?>">
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <label>Upload Vendor Quotation File(s)</label>
                                <input type="file" name="quotation_files[]" class="form-control" multiple>
                                <span class="help-block">Attach the vendor-submitted quotation document, then encode the offered items below.</span>
                            </div>
                            <?php if (!empty($edit_quotation_attachments)): ?>
                                <div class="pm-workflow-card">
                                    <strong>Uploaded Files</strong>
                                    <?php foreach ($edit_quotation_attachments as $attachment): ?>
                                        <div style="margin-top:6px;">
                                            <a href="<?php echo site_url($attachment->file_path); ?>" target="_blank" rel="noopener">
                                                <i class="fa fa-paperclip"></i> <?php echo htmlspecialchars($attachment->file_name); ?>
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div class="table-responsive">
                                <table class="table table-bordered">
                                    <thead>
                                        <tr>
                                            <th>PR Item</th>
                                            <th width="32%">Offer Description</th>
                                            <th width="12%">Qty</th>
                                            <th width="16%">Unit Price</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $pr_item): ?>
                                            <?php $saved_item = $item_map[$pr_item->id] ?? null; ?>
                                            <tr>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($pr_item->item_name); ?></strong>
                                                    <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($pr_item->description ?: ''); ?></div>
                                                    <input type="hidden" name="pr_item_id[]" value="<?php echo (int) $pr_item->id; ?>">
                                                </td>
                                                <td>
                                                    <textarea name="offer_description[]" class="form-control" rows="2"><?php echo htmlspecialchars($saved_item->offer_description ?? $pr_item->description); ?></textarea>
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" min="0" name="quantity[]" class="form-control" value="<?php echo htmlspecialchars($saved_item->quantity ?? $pr_item->quantity); ?>">
                                                </td>
                                                <td>
                                                    <input type="number" step="0.01" min="0" name="unit_price[]" class="form-control" value="<?php echo htmlspecialchars($saved_item->unit_price ?? $pr_item->unit_price); ?>">
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>

                            <?php if (!empty($can_act_on_workflow)): ?>
                                <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save Quotation</button>
                                <?php if ($edit_quotation): ?>
                                    <a href="<?php echo admin_url('procurement_request/workflow/quotations/' . (int) $pr->id); ?>" class="btn btn-default">Cancel Edit</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-md-5">
            <div class="pm-panel">
                <div class="pm-panel-header"><span><i class="fa fa-table"></i> Saved Quotations</span></div>
                <div class="pm-panel-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Vendor</th>
                                    <th>Quotation</th>
                                    <th>Total</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($quotations)): ?>
                                    <tr><td colspan="4" class="text-center text-muted">No quotations encoded yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($quotations as $quotation): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($quotation->company_name); ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($quotation->quotation_number ?: '—'); ?>
                                                <div class="text-muted" style="font-size:11px;"><?php echo !empty($quotation->quoted_at) ? date('M d, Y h:i A', strtotime($quotation->quoted_at)) : '—'; ?></div>
                                            </td>
                                            <td><strong><?php echo pr_format_money($quotation->total_amount); ?></strong></td>
                                            <td class="text-right">
                                                <a href="<?php echo admin_url('procurement_request/workflow/quotations/' . (int) $pr->id . '?quotation_id=' . (int) $quotation->id); ?>" class="btn btn-default btn-xs">
                                                    <i class="fa fa-pencil"></i> Edit
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>
<?php init_tail(); ?>
