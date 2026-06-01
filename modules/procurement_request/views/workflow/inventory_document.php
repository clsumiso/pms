<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$current = current_url();
$document_number_field = $document_type . '_number';
$document_number = $document->{$document_number_field} ?? '';
$is_iar = $document_type === 'iar';
$printable_url = admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/' . $document_type);
$document_status = $document->status ?? 'draft';
$default_rows = [];
foreach ($items as $index => $pr_item) {
    $quantity = (float) ($pr_item->quantity ?? 0);
    $unit_cost = (float) ($pr_item->unit_cost ?? $pr_item->estimated_unit_cost ?? 0);
    $default_rows[] = (object) [
        'sequence_no' => $index + 1,
        'pr_item_id' => $pr_item->id,
        'stock_number' => '',
        'uom' => $pr_item->unit ?? '',
        'general_name' => $pr_item->item_name ?? '',
        'unit_cost' => $unit_cost,
        'total_amount' => $quantity * $unit_cost,
        'qty_ordered' => $quantity,
        'qty_delivered' => $is_iar ? $quantity : 0,
        'qty_requested' => !$is_iar ? $quantity : 0,
        'qty_issued' => 0,
        'item_condition' => '',
        'remarks' => '',
    ];
}
$item_rows = !empty($document_items) ? $document_items : $default_rows;
$po_number = $document->po_number ?? ($purchase_order->po_number ?? '');
$po_date = $document->po_date ?? (!empty($purchase_order->po_date) ? date('Y-m-d', strtotime($purchase_order->po_date)) : '');
$supplier_name = $document->supplier_name ?? ($purchase_order->company_name ?? $award->company_name ?? '');
$requisitioning_office = $document->requisitioning_office ?? ($pr->department_name ?? '');
$responsibility_center_code = $document->responsibility_center_code ?? '';
$invoice_number = $document->invoice_number ?? '';
$invoice_date = $document->invoice_date ?? '';
$entity_name = $document->entity_name ?? 'Central Luzon State University';
$requestor_division = $document->requestor_division ?? ($pr->department_name ?? '');
$requestor_office = $document->requestor_office ?? ($pr->office_name ?? '');
$fund_cluster = $document->fund_cluster ?? ($pr->fund_source_code ?? $pr->fund_source_name ?? ($method->method_name ?? ''));
$acceptance_status = $document->acceptance_status ?? 'complete';
$acceptance_partial_quantity = $document->acceptance_partial_quantity ?? 0;
?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-archive',
        'title' => $document_label,
        'subtitle' => $is_iar
            ? 'Capture receiving, inspection, and acceptance details from the supplier delivery.'
            : 'Capture issuance details from Property and Supply before releasing items to the requestor.',
        'actions' => '<button type="button" class="btn btn-success btn-sm js-open-document-print-modal" data-title="' . htmlspecialchars($document_label . ' Printable') . '" data-print-url="' . htmlspecialchars($printable_url) . '" data-download-url="' . htmlspecialchars($printable_url . '?download=pdf') . '" style="margin-right:6px;"><i class="fa fa-print"></i> View Printable</button>'
            . '<a href="' . admin_url('procurement_request/purchase_request/view/' . (int) $pr->id) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR</a>',
    ]); ?>

    <?php if (is_admin()): ?>
    <div class="pm-workflow-nav">
        <?php foreach ($workflow_nav as $nav): ?>
            <a href="<?php echo $nav['href']; ?>" class="btn btn-sm <?php echo $nav['href'] === $current ? 'btn-primary' : 'btn-default'; ?>"><?php echo htmlspecialchars($nav['label']); ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <div class="pm-panel">
        <div class="pm-panel-header"><span><i class="fa fa-list-alt"></i> <?php echo htmlspecialchars($document_label); ?> Workspace</span></div>
        <div class="pm-panel-body" style="padding:15px;">
            <form method="post" action="<?php echo admin_url('procurement_request/workflow/save_' . $document_type . '/' . (int) $pr->id); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>

                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><?php echo strtoupper($document_type); ?> Number</label>
                            <input type="text" name="document_number" class="form-control" value="<?php echo htmlspecialchars($document_number); ?>">
                            <p class="text-muted" style="margin-top:5px;"><?php echo $is_iar ? 'Leave blank to auto-generate, or enter a manual IAR number.' : 'Leave blank to auto-generate, or enter a manual RIS number.'; ?></p>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><?php echo $is_iar ? 'IAR Date' : 'RIS Date'; ?></label>
                            <input type="date" name="document_date" class="form-control" value="<?php echo htmlspecialchars($document->date ?? date('Y-m-d')); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><?php echo $is_iar ? 'Delivery Date' : 'Date Issued'; ?></label>
                            <input type="date" name="delivery_date" class="form-control" value="<?php echo htmlspecialchars($document->delivery_date ?? date('Y-m-d')); ?>">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group">
                            <label><?php echo $is_iar ? 'Receipt Date' : 'Date Received'; ?></label>
                            <input type="date" name="receipt_date" class="form-control" value="<?php echo htmlspecialchars($document->receipt_date ?? date('Y-m-d')); ?>">
                        </div>
                    </div>
                </div>

                <?php if ($is_iar): ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Supplier Name</label>
                                <input type="text" name="supplier_name" class="form-control" value="<?php echo htmlspecialchars($supplier_name); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Number</label>
                                <input type="text" name="po_number" class="form-control" value="<?php echo htmlspecialchars($po_number); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>PO Date</label>
                                <input type="date" name="po_date" class="form-control" value="<?php echo htmlspecialchars($po_date); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Requisitioning Office / Department</label>
                                <input type="text" name="requisitioning_office" class="form-control" value="<?php echo htmlspecialchars($requisitioning_office); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Responsibility Center Code</label>
                                <input type="text" name="responsibility_center_code" class="form-control" value="<?php echo htmlspecialchars($responsibility_center_code); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Number</label>
                                <input type="text" name="invoice_number" class="form-control" value="<?php echo htmlspecialchars($invoice_number); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Invoice Date</label>
                                <input type="date" name="invoice_date" class="form-control" value="<?php echo htmlspecialchars($invoice_date); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Division / Office</label>
                                <input type="text" name="division" class="form-control" value="<?php echo htmlspecialchars($document->division ?? $pr->department_name ?? ''); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fund Cluster</label>
                                <input type="text" name="fund_cluster" class="form-control" value="<?php echo htmlspecialchars($fund_cluster); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <?php foreach (['draft' => 'Draft', 'for_validation' => 'For Validation', 'completed' => 'Completed'] as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo $document_status === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Entity Name</label>
                                <input type="text" name="entity_name" class="form-control" value="<?php echo htmlspecialchars($entity_name); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Requestor Division</label>
                                <input type="text" name="requestor_division" class="form-control" value="<?php echo htmlspecialchars($requestor_division); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Requestor Office</label>
                                <input type="text" name="requestor_office" class="form-control" value="<?php echo htmlspecialchars($requestor_office); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Responsibility Center Code</label>
                                <input type="text" name="responsibility_center_code" class="form-control" value="<?php echo htmlspecialchars($responsibility_center_code); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Fund Cluster</label>
                                <input type="text" name="fund_cluster" class="form-control" value="<?php echo htmlspecialchars($fund_cluster); ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <?php foreach (['draft' => 'Draft', 'for_validation' => 'For Validation', 'completed' => 'Completed'] as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo $document_status === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label><?php echo $is_iar ? 'Inspection Notes' : 'Purpose'; ?></label>
                            <textarea name="<?php echo $is_iar ? 'inspection_notes' : 'purpose'; ?>" class="form-control" rows="3"><?php echo htmlspecialchars($is_iar ? ($document->inspection_notes ?? '') : ($document->purpose ?? ($pr->purpose ?? ''))); ?></textarea>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3"><?php echo htmlspecialchars($document->remarks ?? ''); ?></textarea>
                        </div>
                    </div>
                </div>

                <?php if ($is_iar): ?>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Acceptance Status</label>
                                <select name="acceptance_status" class="form-control">
                                    <option value="complete" <?php echo $acceptance_status === 'complete' ? 'selected' : ''; ?>>Complete</option>
                                    <option value="partial" <?php echo $acceptance_status === 'partial' ? 'selected' : ''; ?>>Partial</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>Partial Quantity</label>
                                <input type="number" step="0.01" min="0" name="acceptance_partial_quantity" class="form-control" value="<?php echo htmlspecialchars($acceptance_partial_quantity); ?>">
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th style="width:70px;">Seq.</th>
                                <th>Item Description</th>
                                <th>UOM</th>
                                <th>Qty Ordered</th>
                                <?php if ($is_iar): ?>
                                    <th>Qty Delivered</th>
                                <?php else: ?>
                                    <th>Qty Requested</th>
                                    <th>Qty Issued</th>
                                <?php endif; ?>
                                <th>Unit Cost</th>
                                <th>Total Amount</th>
                                <th>Condition</th>
                                <th>Remarks</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($item_rows as $index => $row): ?>
                                <tr>
                                    <td>
                                        <input type="hidden" name="item_pr_item_id[]" value="<?php echo (int) ($row->pr_item_id ?? 0); ?>">
                                        <input type="number" name="item_sequence_no[]" class="form-control" value="<?php echo (int) ($row->sequence_no ?? ($index + 1)); ?>">
                                    </td>
                                    <td>
                                        <input type="text" name="item_general_name[]" class="form-control" value="<?php echo htmlspecialchars($row->general_name ?? ''); ?>">
                                        <input type="hidden" name="item_stock_number[]" value="<?php echo htmlspecialchars($row->stock_number ?? ''); ?>">
                                    </td>
                                    <td><input type="text" name="item_uom[]" class="form-control" value="<?php echo htmlspecialchars($row->uom ?? ''); ?>"></td>
                                    <td><input type="number" step="0.01" min="0" name="item_qty_ordered[]" class="form-control" value="<?php echo htmlspecialchars($row->qty_ordered ?? 0); ?>"></td>
                                    <?php if ($is_iar): ?>
                                        <td><input type="number" step="0.01" min="0" name="item_qty_delivered[]" class="form-control" value="<?php echo htmlspecialchars($row->qty_delivered ?? 0); ?>"></td>
                                        <input type="hidden" name="item_qty_requested[]" value="<?php echo htmlspecialchars($row->qty_requested ?? 0); ?>">
                                        <input type="hidden" name="item_qty_issued[]" value="<?php echo htmlspecialchars($row->qty_issued ?? 0); ?>">
                                    <?php else: ?>
                                        <td><input type="number" step="0.01" min="0" name="item_qty_requested[]" class="form-control" value="<?php echo htmlspecialchars($row->qty_requested ?? 0); ?>"></td>
                                        <td><input type="number" step="0.01" min="0" name="item_qty_issued[]" class="form-control" value="<?php echo htmlspecialchars($row->qty_issued ?? 0); ?>"></td>
                                        <input type="hidden" name="item_qty_delivered[]" value="<?php echo htmlspecialchars($row->qty_delivered ?? 0); ?>">
                                    <?php endif; ?>
                                    <td><input type="number" step="0.01" min="0" name="item_unit_cost[]" class="form-control" value="<?php echo htmlspecialchars($row->unit_cost ?? 0); ?>"></td>
                                    <td><input type="number" step="0.01" min="0" name="item_total_amount[]" class="form-control" value="<?php echo htmlspecialchars($row->total_amount ?? 0); ?>"></td>
                                    <td><input type="text" name="item_condition[]" class="form-control" value="<?php echo htmlspecialchars($row->item_condition ?? ''); ?>"></td>
                                    <td><input type="text" name="item_remarks[]" class="form-control" value="<?php echo htmlspecialchars($row->remarks ?? ''); ?>"></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (!empty($can_edit_document_workspace)): ?>
                    <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save <?php echo htmlspecialchars(strtoupper($document_type)); ?></button>
                <?php else: ?>
                    <div class="alert alert-warning" style="margin-top:15px; margin-bottom:0;">
                        This workspace is currently open in read-only mode. Save actions remain limited to the assigned workflow actor or matching signatories.
                    </div>
                <?php endif; ?>
            </form>
        </div>
    </div>

    <?php if (!empty($signatory_states)): ?>
    <div class="pm-panel" style="margin-top:15px;">
        <div class="pm-panel-header"><span><i class="fa fa-pencil"></i> Signature Progress</span></div>
        <div class="pm-panel-body" style="padding:15px;">
            <?php foreach ($signatory_states as $signatory): ?>
                <div style="border:1px solid #e5e5e5; border-radius:6px; padding:10px; margin-bottom:10px;">
                    <div><strong><?php echo htmlspecialchars($signatory['slot_label'] ?? 'Signatory'); ?></strong></div>
                    <div class="text-muted"><?php echo htmlspecialchars($signatory['name'] ?? 'To be assigned'); ?><?php echo !empty($signatory['designation']) ? ' | ' . htmlspecialchars($signatory['designation']) : ''; ?></div>
                    <div style="margin-top:6px;">
                        <span class="label label-<?php echo !empty($signatory['is_signed']) ? 'success' : 'default'; ?>">
                            <?php echo !empty($signatory['is_signed']) ? 'Signed' : 'Pending'; ?>
                        </span>
                        <?php if (!empty($signatory['signed_at'])): ?>
                            <span class="text-muted" style="margin-left:6px;"><?php echo date('M d, Y h:i A', strtotime($signatory['signed_at'])); ?></span>
                        <?php endif; ?>
                    </div>
                    <?php if ((int) ($signatory['staff_id'] ?? 0) === (int) get_staff_user_id() && empty($signatory['is_signed'])): ?>
                        <button type="button" class="btn btn-primary btn-sm btn-sign-document" data-document-type="<?php echo htmlspecialchars($document_type); ?>" data-pr-id="<?php echo (int) $pr->id; ?>" style="margin-top:8px;">
                            <i class="fa fa-pencil-square-o"></i> Sign As <?php echo htmlspecialchars($signatory['slot_label'] ?? 'Signatory'); ?>
                        </button>
                    <?php elseif ((int) ($signatory['staff_id'] ?? 0) === (int) get_staff_user_id() && !empty($signatory['is_signed'])): ?>
                        <button type="button" class="btn btn-danger btn-sm btn-retract-document" data-document-type="<?php echo htmlspecialchars($document_type); ?>" data-pr-id="<?php echo (int) $pr->id; ?>" style="margin-top:8px;">
                            <i class="fa fa-undo"></i> Retract Signature
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>
<div class="modal fade" id="documentPrintableModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width:92%; max-width:1200px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="documentPrintableModalTitle"><?php echo htmlspecialchars($document_label); ?> Printable</h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <iframe id="documentPrintableModalFrame" src="" style="width:100%; height:78vh; border:0;"></iframe>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                <div>
                    <a href="<?php echo htmlspecialchars($printable_url); ?>" target="_blank" id="documentPrintableModalOpenTab" class="btn btn-primary"><i class="fa fa-external-link"></i> Open in New Tab</a>
                    <a href="<?php echo htmlspecialchars($printable_url . '?download=pdf'); ?>" target="_blank" id="documentPrintableModalDownloadPdf" class="btn btn-success"><i class="fa fa-file-pdf-o"></i> Download PDF</a>
                </div>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var printableModal = $('#documentPrintableModal');
    var printableFrame = document.getElementById('documentPrintableModalFrame');
    var printableTitle = document.getElementById('documentPrintableModalTitle');
    var printableOpenTab = document.getElementById('documentPrintableModalOpenTab');
    var printableDownloadPdf = document.getElementById('documentPrintableModalDownloadPdf');

    document.querySelectorAll('.js-open-document-print-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            var printUrl = this.getAttribute('data-print-url') || '';
            var downloadUrl = this.getAttribute('data-download-url') || printUrl;
            var modalTitle = this.getAttribute('data-title') || 'Printable Preview';

            if (printableTitle) {
                printableTitle.textContent = modalTitle;
            }
            if (printableFrame) {
                printableFrame.src = printUrl;
            }
            if (printableOpenTab) {
                printableOpenTab.href = printUrl;
            }
            if (printableDownloadPdf) {
                printableDownloadPdf.href = downloadUrl;
            }

            printableModal.modal('show');
        });
    });

    printableModal.on('hidden.bs.modal', function () {
        if (printableFrame) {
            printableFrame.src = '';
        }
    });

    document.querySelectorAll('.btn-sign-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var prId = this.getAttribute('data-pr-id');
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            self.disabled = true;

            $.post('<?php echo admin_url('procurement_request/purchase_request/sign_document/'); ?>' + prId + '/' + documentType, {
                <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>
            }).done(function (response) {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
                alert(data.message || 'Signature recorded.');
                if (data.success) {
                    window.location.reload();
                }
            }).fail(function () {
                alert('Unable to record the signature right now.');
            }).always(function () {
                self.disabled = false;
            });
        });
    });

    document.querySelectorAll('.btn-retract-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var prId = this.getAttribute('data-pr-id');
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            if (!confirm('Retract your signature for this document?')) {
                return;
            }
            self.disabled = true;

            $.post('<?php echo admin_url('procurement_request/purchase_request/retract_document_signature/'); ?>' + prId + '/' + documentType, {
                <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>
            }).done(function (response) {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
                alert(data.message || 'Signature retracted.');
                if (data.success) {
                    window.location.reload();
                }
            }).fail(function () {
                alert('Unable to retract the signature right now.');
            }).always(function () {
                self.disabled = false;
            });
        });
    });
});
</script>
