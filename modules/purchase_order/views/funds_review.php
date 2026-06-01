<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$status      = (string) ($selected_po->funds_verification_status ?? 'pending_certification');
$is_verified = $status === 'verified';
$po_number   = (string) ($selected_po->po_number ?? 'Draft PO');
$vendor_name = (string) ($selected_po->company_name ?? '—');
$total_amount = (float) ($selected_po->total_amount ?? 0);
$current_user_has_signature = !empty($current_user_has_signature);
$signature_upload_url = (string) ($signature_upload_url ?? (admin_url('staff/edit_profile') . '#staff-signature'));

$po_items_total = 0.0;
foreach (($selected_po->items ?? []) as $item) {
    $po_items_total += (float) ($item->total_amount ?? 0);
}
?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <style>
        .po-hero{background:linear-gradient(135deg,#2d4a22 0%,#567d40 70%,#80a95f 100%);color:#fff;border-radius:16px;padding:20px 22px;margin-bottom:18px}
        .po-hero-title{font-size:24px;font-weight:800}
        .po-hero-sub{font-size:13px;opacity:.9;margin-top:4px}
        .po-hero-top{display:flex;flex-direction:column;gap:12px}
        .po-hero-meta{min-width:0}
        .po-hero-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;align-items:center;flex-shrink:0;margin-left:auto}
        .po-hero-row{display:flex;justify-content:space-between;gap:18px;align-items:center}
        .po-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
        .po-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.25);font-size:12px;font-weight:700}
        .po-chip-status-ok{background:rgba(74,222,128,.22);border-color:rgba(74,222,128,.45)}
        .po-chip-status-pending{background:rgba(251,191,36,.22);border-color:rgba(251,191,36,.45)}
        .fr-shell{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(300px,.8fr);gap:18px;align-items:start}
        .fr-card{background:#fff;border:1px solid #d8e6d2;border-radius:14px;box-shadow:0 4px 16px rgba(60,89,47,.07);margin-bottom:18px}
        .fr-card-head{padding:13px 16px;border-bottom:1px solid #e5eee0;font-weight:800;color:#2b4720;background:#f6faf3;border-radius:14px 14px 0 0;display:flex;align-items:center;gap:8px;font-size:14px}
        .fr-card-body{padding:16px}
        .fr-info-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:10px}
        .fr-info-cell{background:#fbfdf9;border:1px solid #e6efe1;border-radius:9px;padding:11px 13px}
        .fr-label{font-size:10px;text-transform:uppercase;letter-spacing:.07em;color:#6c7f64;font-weight:700;margin-bottom:4px}
        .fr-value{font-size:13px;font-weight:700;color:#27411d}
        .fr-table thead th{background:#f2f8ef;color:#28411c;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.04em}
        .fr-table tfoot td{background:#f2f8ef;font-weight:700}
        .fr-status-badge{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:5px 12px;font-size:12px;font-weight:700}
        .fr-status-ok{background:#e4f7dc;color:#1a5c2a;border:1px solid #a8d89e}
        .fr-status-pending{background:#fff8e3;color:#8a5b16;border:1px solid #edd699}
        .fr-action-callout{border-radius:12px;padding:14px 16px;margin-bottom:16px}
        .fr-action-callout-do{background:#eaf3fd;border:1px solid #bcd8f0;color:#1a4971}
        .fr-action-callout-done{background:#e4f7dc;border:1px solid #a8d89e;color:#1a5c2a}
        /* ── Chat modal ──── */
        .fr-modal-head{background:linear-gradient(135deg,#1a4f8a,#2c73c9);border-radius:6px 6px 0 0;padding:14px 20px}
        .fr-chat-stream{height:380px;overflow-y:auto;padding:14px 18px;background:#f2f5fb;display:flex;flex-direction:column;gap:6px}
        .fr-chat-form{padding:14px 18px;background:#fff;border-top:1px solid #dde5f0}
        .pofc-row{display:flex;gap:9px;align-items:flex-end;max-width:82%}
        .pofc-row-other{align-self:flex-start}
        .pofc-row-self{align-self:flex-end;flex-direction:row-reverse}
        .pofc-avatar{width:34px;height:34px;min-width:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:#fff;letter-spacing:.02em;box-shadow:0 2px 6px rgba(0,0,0,.18)}
        .pofc-bub-wrap{display:flex;flex-direction:column}
        .pofc-row-self .pofc-bub-wrap{align-items:flex-end}
        .pofc-name{font-size:11px;font-weight:700;color:#4a5e78;margin-bottom:4px;padding-left:2px}
        .pofc-bub{display:inline-block;width:auto;max-width:100%;padding:9px 13px;font-size:13px;line-height:1.6;white-space:pre-wrap;word-break:break-word;text-align:left}
        .pofc-bub-other{background:#fff;border:1px solid #dde5f0;border-radius:4px 16px 16px 16px;color:#2d3a4e;box-shadow:0 1px 4px rgba(0,0,0,.07)}
        .pofc-bub-self{background:linear-gradient(135deg,#1a4f8a,#2c73c9);color:#fff;border-radius:16px 4px 16px 16px;box-shadow:0 2px 8px rgba(26,79,138,.28)}
        .pofc-time{font-size:10px;color:#a0aec0;margin-top:4px;padding:0 2px}
        .pofc-empty{display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;color:#90a0b8;font-size:13px;padding:20px 0;text-align:center}
        .pofc-empty i{font-size:32px;margin-bottom:10px;opacity:.5}
        @media(max-width:991px){.po-hero-row{flex-direction:column;align-items:flex-start}.po-hero-actions{justify-content:flex-start;margin-left:0}.fr-shell{grid-template-columns:1fr}.fr-info-grid{grid-template-columns:1fr 1fr}}
        @media(max-width:600px){.fr-info-grid{grid-template-columns:1fr}}
    </style>

    <div class="po-hero">
        <div class="po-hero-top">
            <div class="po-hero-meta">
                <div class="po-hero-title">Purchase Order Funds Review</div>
                <div class="po-hero-sub">Review the encoded Purchase Order, coordinate through the discussion thread, then certify funds availability for vendor release.</div>
            </div>
            <div class="po-hero-row">
                <div class="po-chip-row" style="margin-top:0;">
                    <span class="po-chip"><i class="fa fa-hashtag"></i><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></span>
                    <?php if (!empty($ppmp->control_number)): ?><span class="po-chip"><i class="fa fa-book"></i><?php echo htmlspecialchars($ppmp->control_number); ?></span><?php endif; ?>
                    <span class="po-chip"><i class="fa fa-file-text-o"></i><?php echo htmlspecialchars($po_number); ?></span>
                    <span class="po-chip"><i class="fa fa-building-o"></i><?php echo htmlspecialchars($vendor_name); ?></span>
                    <span class="po-chip <?php echo $is_verified ? 'po-chip-status-ok' : 'po-chip-status-pending'; ?>">
                        <i class="fa <?php echo $is_verified ? 'fa-check-circle' : 'fa-hourglass-half'; ?>"></i>
                        <?php echo $is_verified ? 'Funds Certified' : 'Awaiting Certification'; ?>
                    </span>
                </div>
                <div class="po-hero-actions">
                    <a href="<?php echo admin_url('purchase_order/manage/' . (int) $pr->id); ?>" class="po-chip" style="text-decoration:none;background:rgba(255,255,255,.18);color:#fff;"><i class="fa fa-arrow-left"></i> Back to PO Overview</a>
                    <?php if (!empty($can_post_comments)): ?>
                    <button type="button" class="po-chip" id="poOpenCommentsBtn" style="border:none;cursor:pointer;background:rgba(255,255,255,.18);" data-toggle="modal" data-target="#poCommentsModal"><i class="fa fa-comments"></i> Purchase Order Comments</button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="fr-shell">
        <!-- ── LEFT: PO details ────────────────────────── -->
        <div>
            <!-- PO Summary -->
            <div class="fr-card">
                <div class="fr-card-head"><i class="fa fa-file-text-o"></i> Purchase Order Summary</div>
                <div class="fr-card-body">
                    <div class="fr-info-grid" style="margin-bottom:14px;">
                        <div class="fr-info-cell"><div class="fr-label">PR Number</div><div class="fr-value"><?php echo htmlspecialchars($pr->pr_number ?? '—'); ?></div></div>
                        <div class="fr-info-cell"><div class="fr-label">PO Number</div><div class="fr-value"><?php echo htmlspecialchars($po_number); ?></div></div>
                        <div class="fr-info-cell"><div class="fr-label">PO Date</div><div class="fr-value"><?php echo !empty($selected_po->po_date) ? _d($selected_po->po_date) : '—'; ?></div></div>
                        <div class="fr-info-cell"><div class="fr-label">Vendor</div><div class="fr-value"><?php echo htmlspecialchars($vendor_name); ?></div></div>
                        <div class="fr-info-cell"><div class="fr-label">Mode of Procurement</div><div class="fr-value"><?php echo htmlspecialchars($selected_po->mode_of_procurement ?? $pr->final_mode_name ?? '—'); ?></div></div>
                        <div class="fr-info-cell" style="background:<?php echo $is_verified ? '#e8f8e2' : '#f6faff'; ?>;border-color:<?php echo $is_verified ? '#a8d89e' : '#bcd8f0'; ?>;">
                            <div class="fr-label">Certification Status</div>
                            <div>
                                <span class="fr-status-badge <?php echo $is_verified ? 'fr-status-ok' : 'fr-status-pending'; ?>">
                                    <i class="fa <?php echo $is_verified ? 'fa-check-circle' : 'fa-hourglass-half'; ?>"></i>
                                    <?php echo $is_verified ? 'Certified' : 'Pending'; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php if ($is_verified && !empty($selected_po->funds_verified_at)): ?>
                    <div style="background:#e8f8e2;border:1px solid #a8d89e;border-radius:10px;padding:12px 14px;display:flex;align-items:center;gap:10px;">
                        <i class="fa fa-check-circle" style="color:#2d7a2d;font-size:18px;flex-shrink:0;"></i>
                        <div>
                            <div style="font-weight:700;color:#1a5c2a;font-size:13px;">Funds certified by <?php echo htmlspecialchars($selected_po->certified_funds_name ?? '—'); ?></div>
                            <div style="font-size:12px;color:#3a8c5e;margin-top:2px;"><?php echo _dt($selected_po->funds_verified_at); ?></div>
                        </div>
                    </div>
                    <?php elseif (!empty($selected_po->certified_funds_name)): ?>
                    <div style="background:#f6faff;border:1px solid #bcd8f0;border-radius:10px;padding:12px 14px;font-size:13px;color:#1a4971;">
                        <i class="fa fa-user-o" style="margin-right:5px;"></i> Certifying officer: <strong><?php echo htmlspecialchars($selected_po->certified_funds_name); ?></strong>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PO Items -->
            <div class="fr-card">
                <div class="fr-card-head"><i class="fa fa-list-ul"></i> Purchase Order Line Items <span style="margin-left:auto;font-size:12px;font-weight:400;color:#6c7f64;"><?php echo count($selected_po->items ?? []); ?> item(s)</span></div>
                <div class="fr-card-body" style="padding:0;">
                    <div class="table-responsive">
                        <table class="table table-bordered fr-table" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item Name</th>
                                    <th>Description</th>
                                    <th style="width:70px;" class="text-center">UOM</th>
                                    <th style="width:80px;" class="text-right">Qty</th>
                                    <th style="width:110px;" class="text-right">Unit Price</th>
                                    <th style="width:120px;" class="text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (($selected_po->items ?? []) as $idx => $item): ?>
                                <tr>
                                    <td class="text-center"><?php echo $idx + 1; ?></td>
                                    <td><strong><?php echo htmlspecialchars($item->item_name ?? 'Item'); ?></strong></td>
                                    <td style="font-size:12px;"><?php echo nl2br(htmlspecialchars($item->description ?? '—')); ?></td>
                                    <td class="text-center"><?php echo htmlspecialchars($item->uom ?? '—'); ?></td>
                                    <td class="text-right"><?php echo number_format((float) ($item->quantity ?? 0), 2); ?></td>
                                    <td class="text-right"><?php echo purchase_order_format_money($item->unit_price ?? 0); ?></td>
                                    <td class="text-right" style="font-weight:700;"><?php echo purchase_order_format_money($item->total_amount ?? 0); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="6" class="text-right"><strong>Grand Total</strong></td>
                                    <td class="text-right" style="font-size:15px;font-weight:800;color:#2f5c23;"><?php echo purchase_order_format_money($total_amount ?: $po_items_total); ?></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- ── RIGHT: Action sidebar ───────────────────── -->
        <div style="position:sticky;top:18px;">
            <?php if ($is_verified): ?>
            <!-- Already certified -->
            <div class="fr-card">
                <div class="fr-card-head"><i class="fa fa-check-circle" style="color:#2d7a2d;"></i> Certification Complete</div>
                <div class="fr-card-body">
                    <div class="fr-action-callout fr-action-callout-done">
                        <strong><i class="fa fa-check-circle"></i> Funds have been certified.</strong>
                        <div style="font-size:13px;margin-top:6px;line-height:1.6;">
                            This Purchase Order has been verified and funds are confirmed available. No further action is required on this page.
                        </div>
                    </div>
                    <div style="margin-top:14px;padding:12px;background:#f5faf2;border-radius:9px;border:1px solid #d5e8cd;">
                        <div class="fr-label" style="margin-bottom:8px;">Certification Details</div>
                        <div style="font-size:13px;color:#27411d;margin-bottom:6px;"><strong>Certified by:</strong> <?php echo htmlspecialchars($selected_po->certified_funds_name ?? '—'); ?></div>
                        <?php if (!empty($selected_po->funds_verified_at)): ?>
                        <div style="font-size:13px;color:#27411d;margin-bottom:6px;"><strong>Certified on:</strong> <?php echo _dt($selected_po->funds_verified_at); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($selected_po->accounting_remarks)): ?>
                        <div style="font-size:13px;color:#27411d;margin-top:8px;padding-top:8px;border-top:1px solid #d5e8cd;">
                            <strong>Accounting Remarks:</strong><br>
                            <?php echo nl2br(htmlspecialchars($selected_po->accounting_remarks)); ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Pending — action required -->
            <div class="fr-card" style="border-color:#bcd8f0;">
                <div class="fr-card-head" style="background:#edf4fd;color:#1d4f78;border-bottom-color:#cfe0f5;"><i class="fa fa-shield"></i> Certify Funds Available</div>
                <div class="fr-card-body">
                    <div class="fr-action-callout fr-action-callout-do">
                        <strong><i class="fa fa-info-circle"></i> Action Required</strong>
                        <div style="font-size:13px;margin-top:6px;line-height:1.6;">
                            Review the PO details and line items on the left. Once confirmed, enter your accounting remarks and click <strong>Certify Funds</strong> to complete this step.
                        </div>
                    </div>
                    <div style="background:#f0f4f9;border-radius:9px;padding:12px 14px;margin-bottom:16px;">
                        <div class="fr-label" style="margin-bottom:6px;">Amount to Certify</div>
                        <div style="font-size:22px;font-weight:800;color:#1a3e6f;"><?php echo purchase_order_format_money($total_amount ?: $po_items_total); ?></div>
                        <div style="font-size:11px;color:#6b88a8;margin-top:3px;"><?php echo htmlspecialchars($vendor_name); ?> · <?php echo htmlspecialchars($po_number); ?></div>
                    </div>
                    <?php if (empty($current_user_has_signature)): ?>
                    <div style="background:#fff8e3;border:1px solid #edd699;border-radius:10px;padding:12px 14px;margin-bottom:16px;color:#8a5b16;font-size:13px;line-height:1.6;">
                        <strong><i class="fa fa-warning"></i> Signature Required</strong><br>
                        Your saved staff signature will be used on the Purchase Order printable. Upload your signature in your profile before certifying funds.
                        <div style="margin-top:8px;">
                            <a href="<?php echo htmlspecialchars($signature_upload_url); ?>" target="_blank" class="btn btn-warning btn-sm">
                                <i class="fa fa-upload"></i> Upload Signature in Profile
                            </a>
                        </div>
                    </div>
                    <?php endif; ?>
                    <form method="post" action="<?php echo admin_url('purchase_order/funds_review/' . (int) $selected_po->id); ?>" id="poFundsReviewForm">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="funds_review_action" value="certify">
                        <div class="form-group">
                            <label class="control-label" style="font-size:12px;font-weight:700;color:#1d4f78;">Accounting Remarks</label>
                            <textarea name="accounting_remarks" rows="4" class="form-control" style="font-size:13px;resize:vertical;" placeholder="Enter your certification remarks, allotment details, or notes…"><?php echo htmlspecialchars($selected_po->accounting_remarks ?? ''); ?></textarea>
                            <small class="text-muted">Optional. These remarks will be recorded with the certification.</small>
                        </div>
                        <button type="button" class="btn btn-success btn-block" id="poFundsReviewConfirmBtn" style="font-size:14px;padding:10px;">
                            <i class="fa fa-check-circle"></i> Certify Funds Available
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick summary card -->
            <div class="fr-card">
                <div class="fr-card-head"><i class="fa fa-info-circle"></i> PO Quick Reference</div>
                <div class="fr-card-body" style="padding:12px;">
                    <div style="display:flex;flex-direction:column;gap:8px;font-size:13px;">
                        <div style="display:flex;justify-content:space-between;"><span style="color:#6c7f64;">Requestor</span><span style="font-weight:700;color:#27411d;"><?php echo htmlspecialchars($pr->staff_name ?? $pr->requested_by_name ?? '—'); ?></span></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:#6c7f64;">Department</span><span style="font-weight:700;color:#27411d;text-align:right;max-width:55%;"><?php echo htmlspecialchars($pr->department_name ?? '—'); ?></span></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:#6c7f64;">Mode</span><span style="font-weight:700;color:#27411d;text-align:right;max-width:55%;"><?php echo htmlspecialchars($selected_po->mode_of_procurement ?? $pr->final_mode_name ?? '—'); ?></span></div>
                        <div style="border-top:1px solid #e4eedf;padding-top:8px;display:flex;justify-content:space-between;">
                            <span style="color:#6c7f64;">Total PO Amount</span>
                            <span style="font-weight:800;color:#2f5c23;font-size:14px;"><?php echo purchase_order_format_money($total_amount ?: $po_items_total); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="modal fade" id="poFundsConfirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-check-circle text-success"></i> Confirm Purchase Order Certification</h4>
            </div>
            <div class="modal-body">
                <p>You are about to certify that funds are available for this Purchase Order.</p>
                <p class="text-muted" style="font-size:13px;line-height:1.6;">
                    Please confirm that you have reviewed the Purchase Order details, vendor, line items, and total amount before proceeding.
                </p>
                <div style="background:#f6faf3;border:1px solid #d8e6d2;border-radius:10px;padding:12px 14px;font-size:13px;color:#27411d;">
                    <div><strong>PO Number:</strong> <?php echo htmlspecialchars($po_number); ?></div>
                    <div><strong>Vendor:</strong> <?php echo htmlspecialchars($vendor_name); ?></div>
                    <div><strong>Total Amount:</strong> <?php echo purchase_order_format_money($total_amount ?: $po_items_total); ?></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="poFundsConfirmExecuteBtn">
                    <i class="fa fa-check-circle"></i> Confirm and Certify
                </button>
            </div>
        </div>
    </div>
</div>

<!-- ── PO Discussion Modal ──────────────────────────── -->
<div class="modal fade" id="poCommentsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:860px;" role="document">
        <div class="modal-content">
            <div class="modal-header fr-modal-head" style="padding:14px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.85;font-size:22px;">&times;</button>
                <h4 class="modal-title" style="font-weight:800;font-size:16px;color:#fff;">
                    <i class="fa fa-comments" style="margin-right:8px;"></i> Purchase Order Discussion
                    <span style="font-size:12px;font-weight:400;color:rgba(255,255,255,.82);margin-left:10px;"><?php echo htmlspecialchars($po_number . ' · ' . $vendor_name); ?></span>
                </h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <div id="poCommentStream" class="fr-chat-stream">
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#90a0b8;font-size:13px;">
                        <i class="fa fa-spinner fa-spin" style="margin-right:6px;"></i> Loading comments…
                    </div>
                </div>
                <?php if (!empty($can_post_comments)): ?>
                <div class="fr-chat-form">
                    <form id="poCommentForm" action="<?php echo admin_url('purchase_order/funds_review/' . (int) $selected_po->id); ?>" method="post" enctype="multipart/form-data" autocomplete="off">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="po_comment_action" value="post_comment">
                        <div style="display:flex;gap:10px;align-items:flex-end;margin-bottom:8px;">
                            <textarea name="message" id="poCommentMessage" rows="3" placeholder="Write a PO note or follow-up for this Purchase Order…" class="form-control" style="resize:vertical;font-size:13px;flex:1;"></textarea>
                            <div style="display:flex;flex-direction:column;gap:6px;flex-shrink:0;">
                                <button type="submit" class="btn btn-primary btn-sm" style="padding:8px 16px;"><i class="fa fa-paper-plane"></i> Post</button>
                                <button type="button" id="poRefreshComments" class="btn btn-default btn-sm" style="padding:8px 12px;" title="Refresh"><i class="fa fa-refresh"></i> Refresh</button>
                            </div>
                        </div>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
(function () {
    if (!window.jQuery) { return; }
    var $stream    = document.getElementById('poCommentStream');
    var form       = document.getElementById('poCommentForm');
    var refreshBtn = document.getElementById('poRefreshComments');
    var loadUrl = <?php echo json_encode(admin_url('purchase_order/funds_review/' . (int) $selected_po->id . '?po_comments_json=1')); ?>;
    var reviewForm = document.getElementById('poFundsReviewForm');
    var reviewOpenBtn = document.getElementById('poFundsReviewConfirmBtn');
    var reviewExecuteBtn = document.getElementById('poFundsConfirmExecuteBtn');
    var currentUserHasSignature = <?php echo $current_user_has_signature ? 'true' : 'false'; ?>;
    var signatureUploadUrl = <?php echo json_encode($signature_upload_url); ?>;
    var currentUid = <?php echo (int) ($po_comment_current_user_id ?? 0); ?>;

    function loadingState() {
        if (!$stream) { return; }
        $stream.innerHTML = '<div class="pofc-empty"><i class="fa fa-spinner fa-spin"></i> Loading comments…</div>';
    }

    function scrollToBottom() {
        if ($stream) { $stream.scrollTop = $stream.scrollHeight; }
    }

    function avatarColor(name) {
        var palette = ['#3b82f6','#059669','#d97706','#7c3aed','#0891b2','#db2777','#65a30d','#0d9488','#b45309','#4f46e5'];
        var h = 0;
        for (var i = 0; i < (name || '').length; i++) { h = ((h << 5) - h) + (name || '').charCodeAt(i); h |= 0; }
        return palette[Math.abs(h) % palette.length];
    }

    function initials(name) {
        if (!name) { return '?'; }
        var p = name.trim().split(/\s+/);
        return p.length === 1 ? p[0].charAt(0).toUpperCase() : (p[0].charAt(0) + p[p.length - 1].charAt(0)).toUpperCase();
    }

    function esc(s) {
        return (s || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }

    function fmtDate(str) {
        if (!str) { return ''; }
        try {
            return new Date(str.replace(' ', 'T')).toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' });
        } catch (e) {
            return str;
        }
    }

    function refreshThread(callback) {
        loadingState();
        jQuery.get(loadUrl, function (data) {
            var d = typeof data === 'string' ? JSON.parse(data) : data;
            if (!d || !d.success) {
                if ($stream) { $stream.innerHTML = '<div class="pofc-empty" style="color:#e05353;">Failed to load comments.</div>'; }
                if (typeof callback === 'function') { callback(); }
                return;
            }
            if (!d.comments || d.comments.length === 0) {
                if ($stream) { $stream.innerHTML = '<div class="pofc-empty"><i class="fa fa-comment-o"></i>No comments yet.<br><span style="font-size:12px;opacity:.7;">Start the discussion below.</span></div>'; }
                if (typeof callback === 'function') { callback(); }
                return;
            }
            d.comments.sort(function (a, b) {
                return new Date((a.created_at || '').replace(' ', 'T')) - new Date((b.created_at || '').replace(' ', 'T'));
            });
            var frag = '';
            d.comments.forEach(function (c) {
                var isSelf = parseInt(c.created_by, 10) === currentUid;
                var name = c.author_name || 'User';
                var msg = esc(c.message || '').replace(/\n/g, '<br>');
                var color = avatarColor(name);
                var ini = initials(name);
                var time = fmtDate(c.created_at);
                var avatarHtml = '<div class="pofc-avatar" style="background:' + color + ';" title="' + esc(name) + '">' + ini + '</div>';
                if (isSelf) {
                    frag += '<div class="pofc-row pofc-row-self">'
                        + avatarHtml
                        + '<div class="pofc-bub-wrap">'
                        +   '<div class="pofc-bub pofc-bub-self">' + msg + '</div>'
                        +   '<div class="pofc-time">' + time + '</div>'
                        + '</div>'
                        + '</div>';
                } else {
                    frag += '<div class="pofc-row pofc-row-other">'
                        + avatarHtml
                        + '<div class="pofc-bub-wrap">'
                        +   '<div class="pofc-name">' + esc(name) + '</div>'
                        +   '<div class="pofc-bub pofc-bub-other">' + msg + '</div>'
                        +   '<div class="pofc-time">' + time + '</div>'
                        + '</div>'
                        + '</div>';
                }
            });
            if ($stream) { $stream.innerHTML = frag; scrollToBottom(); }
            if (typeof callback === 'function') { callback(); }
        }).fail(function () {
            if ($stream) {
                $stream.innerHTML = '<div class="pofc-empty" style="color:#e05353;">Unable to load comments right now.</div>';
            }
            if (typeof callback === 'function') { callback(); }
        });
    }

    jQuery('#poCommentsModal').on('show.bs.modal', function () {
        refreshThread();
    });

    if (refreshBtn) {
        refreshBtn.addEventListener('click', function () {
            refreshBtn.innerHTML = '<i class="fa fa-refresh fa-spin"></i>';
            refreshThread(function () { refreshBtn.innerHTML = '<i class="fa fa-refresh"></i> Refresh'; });
        });
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) { submitBtn.disabled = true; }
            jQuery.ajax({
                url: form.action,
                type: 'POST',
                data: new FormData(form),
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (payload) {
                    if (!payload || !payload.success) {
                        alert((payload && payload.message) || 'Unable to post comment.');
                        return;
                    }
                    refreshThread();
                    if (payload.csrf_name && payload.csrf_hash) {
                        var f = form.querySelector('input[name="' + payload.csrf_name + '"]');
                        if (f) { f.value = payload.csrf_hash; }
                    }
                    form.reset();
                },
                error: function () { alert('Unable to post comment right now.'); },
                complete: function () { if (submitBtn) { submitBtn.disabled = false; } }
            });
        });
    }

    if (reviewOpenBtn && reviewForm) {
        reviewOpenBtn.addEventListener('click', function () {
            if (!currentUserHasSignature) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Signature Not Uploaded',
                        html: 'Your signature image has not been uploaded yet.<br>Please upload it in your profile before certifying this Purchase Order.<br><br>' +
                              '<a href="' + signatureUploadUrl + '" class="btn btn-primary btn-sm" target="_blank">' +
                              '<i class="fa fa-upload"></i> Upload Signature in Profile</a>',
                        icon: 'warning',
                        confirmButtonText: 'OK'
                    });
                } else {
                    var go = confirm('Your signature image has not been uploaded yet.\n\nClick OK to go to your profile and upload it, or Cancel to abort.');
                    if (go) { window.open(signatureUploadUrl, '_blank'); }
                }
                return;
            }
            jQuery('#poFundsConfirmModal').modal('show');
        });
    }

    if (reviewExecuteBtn && reviewForm) {
        reviewExecuteBtn.addEventListener('click', function () {
            reviewExecuteBtn.disabled = true;
            jQuery('#poFundsConfirmModal').modal('hide');
            reviewForm.submit();
        });
    }
}());
</script>
