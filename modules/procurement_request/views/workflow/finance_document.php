<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$current = current_url();
$document_number_field = $document_type . '_number';
$document_number = $document->{$document_number_field} ?? '';
$supplier_name = $document->supplier_name ?? $document->payee ?? ($purchase_order->company_name ?? $award->company_name ?? '');
$po_number = $document->po_number ?? ($purchase_order->po_number ?? '');
$po_date = $document->po_date ?? (!empty($purchase_order->po_date) ? date('Y-m-d', strtotime($purchase_order->po_date)) : '');
$printable_url = admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/' . $document_type);
$document_status = $document->status ?? 'draft';
$item_rows = !empty($document_items) ? $document_items : [(object) [
    'sequence_no' => 1,
    'account_title' => '',
    'account_code' => '',
    'uacs_code' => '',
    'responsibility_code' => $document->responsibility_center_code ?? '',
    'mfo_pap' => $document->mfo_pap ?? '',
    'debit' => 0,
    'credit' => 0,
    'amount' => $pr->abc_amount ?? 0,
    'remarks' => '',
]];
?>
<div id="wrapper">
<div class="content">

    <?php
    $print_label = strtoupper($document_type);
    if ($document_type === 'ors') {
        $print_label = 'ORS';
    } elseif ($document_type === 'bur') {
        $print_label = 'BUR';
    } elseif ($document_type === 'dv') {
        $print_label = 'DV';
    }
    echo pr_page_header([
        'icon' => 'fa-file-text-o',
        'title' => $document_label,
        'subtitle' => 'Prepare the disbursement voucher details using the supplier, PO, accounting, and payment reference sections.',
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

    <div class="row">
        <div class="col-md-8">
            <div class="pm-panel">
                <div class="pm-panel-header"><span><i class="fa fa-pencil-square-o"></i> <?php echo htmlspecialchars($document_label); ?> Details</span></div>
                <div class="pm-panel-body" style="padding:15px;">
                    <form method="post" action="<?php echo admin_url('procurement_request/workflow/save_' . $document_type . '/' . (int) $pr->id); ?>">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>DV Number</label>
                                    <input type="text" name="document_number" class="form-control" value="<?php echo htmlspecialchars($document_number); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>DV Date</label>
                                    <input type="date" name="document_date" class="form-control" value="<?php echo htmlspecialchars($document->date ?? date('Y-m-d')); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control">
                                        <?php foreach (['draft' => 'Draft', 'for_review' => 'For Review', 'completed' => 'Completed'] as $value => $label): ?>
                                            <option value="<?php echo $value; ?>" <?php echo $document_status === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Payee / Supplier</label>
                                    <input type="text" name="payee" class="form-control" value="<?php echo htmlspecialchars($document->payee ?? $supplier_name); ?>">
                                    <input type="hidden" name="supplier_name" value="<?php echo htmlspecialchars($supplier_name); ?>">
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
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Address</label>
                                    <textarea name="address" class="form-control" rows="2"><?php echo htmlspecialchars($document->address ?? ''); ?></textarea>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>TIN</label>
                                    <input type="text" name="tin" class="form-control" value="<?php echo htmlspecialchars($document->tin ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Responsibility Center Code</label>
                                    <input type="text" name="responsibility_center_code" class="form-control" value="<?php echo htmlspecialchars($document->responsibility_center_code ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>MFO/PAP</label>
                                    <input type="text" name="mfo_pap" class="form-control" value="<?php echo htmlspecialchars($document->mfo_pap ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Mode of Payment</label>
                                    <input type="text" name="mode_of_payment" class="form-control" value="<?php echo htmlspecialchars($document->mode_of_payment ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Allotment Class</label>
                                    <input type="text" name="allotment_class" class="form-control" value="<?php echo htmlspecialchars($document->allotment_class ?? ''); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Particulars</label>
                            <textarea name="particulars" class="form-control" rows="4"><?php echo htmlspecialchars($document->particulars ?? ('To: Payment of supplies with P.O.# ' . $po_number . ' dated ' . ($po_date ?: date('Y-m-d')))); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Supporting Document References</label>
                            <textarea name="supporting_document_refs" class="form-control" rows="2"><?php echo htmlspecialchars($document->supporting_document_refs ?? ''); ?></textarea>
                        </div>

                        <div class="form-group">
                            <label>Amount in Words</label>
                            <textarea name="amount_in_words" class="form-control" rows="2"><?php echo htmlspecialchars($document->amount_in_words ?? ''); ?></textarea>
                        </div>

                        <hr>
                        <div class="clearfix" style="margin-bottom:10px;">
                            <h5 style="margin:0; float:left;">Accounting Entry</h5>
                            <button type="button" class="btn btn-default btn-sm pull-right" id="add-financial-row"><i class="fa fa-plus"></i> Add Row</button>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-bordered" id="financial-items-table">
                                <thead>
                                    <tr>
                                        <th style="width:70px;">Seq.</th>
                                        <th>Account Title</th>
                                        <th>UACS Code</th>
                                        <th>Resp. Code</th>
                                        <th>MFO/PAP</th>
                                        <th>Debit</th>
                                        <th>Credit</th>
                                        <th>Amount</th>
                                        <th>Remarks</th>
                                        <th style="width:80px;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($item_rows as $index => $row): ?>
                                        <tr>
                                            <td><input type="number" name="item_sequence_no[]" class="form-control" value="<?php echo htmlspecialchars($row->sequence_no ?? ($index + 1)); ?>"></td>
                                            <td><input type="text" name="item_account_title[]" class="form-control" value="<?php echo htmlspecialchars($row->account_title ?? ''); ?>"></td>
                                            <td><input type="text" name="item_uacs_code[]" class="form-control" value="<?php echo htmlspecialchars($row->uacs_code ?? ''); ?>"></td>
                                            <td><input type="text" name="item_responsibility_code[]" class="form-control" value="<?php echo htmlspecialchars($row->responsibility_code ?? ''); ?>"></td>
                                            <td><input type="text" name="item_mfo_pap[]" class="form-control" value="<?php echo htmlspecialchars($row->mfo_pap ?? ''); ?>"></td>
                                            <td><input type="number" step="0.01" min="0" name="item_debit[]" class="form-control" value="<?php echo htmlspecialchars($row->debit ?? 0); ?>"></td>
                                            <td><input type="number" step="0.01" min="0" name="item_credit[]" class="form-control" value="<?php echo htmlspecialchars($row->credit ?? 0); ?>"></td>
                                            <td>
                                                <input type="number" step="0.01" min="0" name="item_amount[]" class="form-control" value="<?php echo htmlspecialchars($row->amount ?? 0); ?>">
                                                <input type="hidden" name="item_account_code[]" value="<?php echo htmlspecialchars($row->account_code ?? ''); ?>">
                                            </td>
                                            <td><input type="text" name="item_remarks[]" class="form-control" value="<?php echo htmlspecialchars($row->remarks ?? ''); ?>"></td>
                                            <td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove-financial-row"><i class="fa fa-trash"></i></button></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <hr>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="certified_cash_available" name="certified_cash_available" value="1" <?php echo !empty($document->certified_cash_available) ? 'checked' : ''; ?>>
                                    <label for="certified_cash_available">Cash available</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="certified_subject_to_authority" name="certified_subject_to_authority" value="1" <?php echo !empty($document->certified_subject_to_authority) ? 'checked' : ''; ?>>
                                    <label for="certified_subject_to_authority">Subject to Authority to Debit Account</label>
                                </div>
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" id="certified_supporting_documents" name="certified_supporting_documents" value="1" <?php echo !empty($document->certified_supporting_documents) ? 'checked' : ''; ?>>
                                    <label for="certified_supporting_documents">Supporting documents complete</label>
                                </div>
                            </div>
                            <div class="col-md-8">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Check/ADA No.</label>
                                            <input type="text" name="receipt_check_ada_no" class="form-control" value="<?php echo htmlspecialchars($document->receipt_check_ada_no ?? ''); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Receipt Date</label>
                                            <input type="date" name="receipt_date" class="form-control" value="<?php echo htmlspecialchars($document->receipt_date ?? date('Y-m-d')); ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Bank Name & Account Number</label>
                                    <textarea name="receipt_bank_name_account_number" class="form-control" rows="2"><?php echo htmlspecialchars($document->receipt_bank_name_account_number ?? ''); ?></textarea>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>Printed Name</label>
                                            <input type="text" name="receipt_printed_name" class="form-control" value="<?php echo htmlspecialchars($document->receipt_printed_name ?? ($pr->requestor_name ?? '')); ?>">
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label>JEV No.</label>
                                            <input type="text" name="receipt_jev_no" class="form-control" value="<?php echo htmlspecialchars($document->receipt_jev_no ?? ''); ?>">
                                        </div>
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label>Official Receipt No. & Other References</label>
                                    <textarea name="receipt_official_receipt_reference" class="form-control" rows="2"><?php echo htmlspecialchars($document->receipt_official_receipt_reference ?? ''); ?></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="form-group">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2"><?php echo htmlspecialchars($document->remarks ?? ''); ?></textarea>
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
        </div>

        <div class="col-md-4">
            <div class="pm-panel">
                <div class="pm-panel-header"><span><i class="fa fa-info-circle"></i> Reference</span></div>
                <div class="pm-panel-body" style="padding:15px;">
                    <div class="pm-workflow-summary">
                        <div><strong>PR Number:</strong> <?php echo htmlspecialchars($pr->pr_number ?: 'Draft'); ?></div>
                        <div><strong>PR Amount:</strong> <?php echo pr_format_money($pr->abc_amount); ?></div>
                        <div><strong>Supplier:</strong> <?php echo htmlspecialchars($supplier_name ?: 'Not yet selected'); ?></div>
                        <div><strong>PO Number:</strong> <?php echo htmlspecialchars($po_number ?: ''); ?></div>
                    </div>
                    <hr>
                    <p class="text-muted" style="margin-bottom:0;">This workspace now follows the DV form structure more closely, including accounting entry rows and receipt/payment references.</p>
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

    var button = document.getElementById('add-financial-row');
    var tableBody = document.querySelector('#financial-items-table tbody');
    if (button && tableBody) {
        button.addEventListener('click', function () {
            var rowCount = tableBody.querySelectorAll('tr').length + 1;
            var row = document.createElement('tr');
            row.innerHTML = '<td><input type="number" name="item_sequence_no[]" class="form-control" value="' + rowCount + '"></td>'
                + '<td><input type="text" name="item_account_title[]" class="form-control"></td>'
                + '<td><input type="text" name="item_uacs_code[]" class="form-control"></td>'
                + '<td><input type="text" name="item_responsibility_code[]" class="form-control"></td>'
                + '<td><input type="text" name="item_mfo_pap[]" class="form-control"></td>'
                + '<td><input type="number" step="0.01" min="0" name="item_debit[]" class="form-control" value="0"></td>'
                + '<td><input type="number" step="0.01" min="0" name="item_credit[]" class="form-control" value="0"></td>'
                + '<td><input type="number" step="0.01" min="0" name="item_amount[]" class="form-control" value="0"><input type="hidden" name="item_account_code[]" value=""></td>'
                + '<td><input type="text" name="item_remarks[]" class="form-control"></td>'
                + '<td class="text-center"><button type="button" class="btn btn-danger btn-sm btn-remove-financial-row"><i class="fa fa-trash"></i></button></td>';
            tableBody.appendChild(row);
        });

        tableBody.addEventListener('click', function (event) {
            var removeButton = event.target.closest('.btn-remove-financial-row');
            if (!removeButton) {
                return;
            }

            if (tableBody.querySelectorAll('tr').length === 1) {
                tableBody.querySelector('input[name="item_account_title[]"]').value = '';
                tableBody.querySelector('input[name="item_uacs_code[]"]').value = '';
                tableBody.querySelector('input[name="item_responsibility_code[]"]').value = '';
                tableBody.querySelector('input[name="item_mfo_pap[]"]').value = '';
                tableBody.querySelector('input[name="item_debit[]"]').value = '0';
                tableBody.querySelector('input[name="item_credit[]"]').value = '0';
                tableBody.querySelector('input[name="item_amount[]"]').value = '0';
                tableBody.querySelector('input[name="item_remarks[]"]').value = '';
                return;
            }

            removeButton.closest('tr').remove();
        });
    }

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
