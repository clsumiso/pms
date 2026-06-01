<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <style>
            .po-shell{display:grid;grid-template-columns:minmax(0,1.5fr) minmax(320px,.8fr);gap:18px}
            .po-card{background:#fff;border:1px solid #d8e6d2;border-radius:14px;box-shadow:0 6px 18px rgba(60,89,47,.07);margin-bottom:18px}
            .po-card-head{padding:14px 16px;border-bottom:1px solid #e5eee0;font-weight:800;color:#2b4720;background:#f6faf3;border-radius:14px 14px 0 0}
            .po-card-body{padding:16px}
            .po-hero{background:linear-gradient(135deg,#2d4a22 0%,#567d40 70%,#80a95f 100%);color:#fff;border-radius:16px;padding:20px 22px;margin-bottom:18px}
            .po-hero-title{font-size:24px;font-weight:800}
            .po-hero-sub{font-size:13px;opacity:.9;margin-top:4px}
            .po-hero-top{display:flex;flex-direction:column;gap:12px}
            .po-hero-row{display:flex;justify-content:space-between;gap:18px;align-items:center}
            .po-chip-row{display:flex;flex-wrap:wrap;gap:8px;margin-top:12px}
            .po-chip{display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:999px;background:rgba(255,255,255,.14);border:1px solid rgba(255,255,255,.25);font-size:12px;font-weight:700}
            .po-hero-actions{display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end;align-items:center;flex-shrink:0;margin-left:auto}
            .po-info-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
            .po-info-cell{background:#fbfdf9;border:1px solid #e6efe1;border-radius:10px;padding:12px}
            .po-label{font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:#6c7f64;font-weight:700;margin-bottom:4px}
            .po-value{font-size:13px;font-weight:700;color:#27411d}
            .po-actions{display:flex;flex-wrap:wrap;gap:10px}
            .po-discussion-thread{max-height:520px;overflow-y:auto;padding-right:6px}
            .po-po-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:12px}
            .po-po-card{border:1px solid #d7e4d1;border-radius:12px;background:#fbfdf9;padding:14px}
            .po-po-card h5{margin:0 0 4px;color:#24401a;font-weight:800}
            .po-po-total{font-size:22px;font-weight:800;color:#2e5e21}
            .po-approval-strip{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
            .po-approval-card{border:1px solid #dae7d3;border-radius:12px;padding:14px;background:linear-gradient(180deg,#fff 0%,#f7fbf4 100%)}
            .po-approval-card .po-label{margin-bottom:6px}
            .po-chat-list{max-height:420px;overflow:auto;padding-right:4px}
            .po-chat-item{border:1px solid #e1ebdc;border-radius:12px;padding:12px;margin-bottom:12px;background:#fbfdf9}
            .po-chat-meta{display:flex;justify-content:space-between;gap:10px;font-size:12px;color:#6b7d63;margin-bottom:8px}
            .po-chat-msg{font-size:13px;color:#2a3d22;line-height:1.6;white-space:pre-wrap}
            .po-attachment{display:inline-flex;align-items:center;gap:6px;padding:5px 10px;border-radius:999px;background:#eef5ea;border:1px solid #d3e3ca;margin:4px 6px 0 0;font-size:12px;color:#315624}
            .po-side-note{background:#fff8e6;border:1px solid #ecd79b;border-radius:12px;padding:14px;color:#7b5b10;font-size:13px}
            @media (max-width: 991px){.po-hero-row{flex-direction:column;align-items:flex-start}.po-hero-actions{justify-content:flex-start;margin-left:0}.po-shell{grid-template-columns:1fr}.po-info-grid{grid-template-columns:1fr}}
        </style>

        <div class="po-hero">
            <div class="po-hero-top">
                <div>
                    <div class="po-hero-title">Purchase Order Overview</div>
                    <div class="po-hero-sub">Track the PR, review recommended vendors, monitor vendor-scoped PO drafts, and coordinate with Procurement, BAC Office, and Accounting through the PO-only discussion thread.</div>
                </div>
                <div class="po-hero-row">
                    <div class="po-chip-row" style="margin-top:0;">
                        <span class="po-chip"><i class="fa fa-hashtag"></i><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></span>
                        <?php if (!empty($ppmp->control_number)): ?><span class="po-chip"><i class="fa fa-book"></i><?php echo htmlspecialchars($ppmp->control_number); ?></span><?php endif; ?>
                        <span class="po-chip"><i class="fa fa-shopping-bag"></i><?php echo count($purchase_orders); ?> Encoded PO<?php echo count($purchase_orders) === 1 ? '' : 's'; ?></span>
                        <span class="po-chip"><i class="fa fa-users"></i><?php echo count($recommended_vendor_groups); ?> Recommended Vendor<?php echo count($recommended_vendor_groups) === 1 ? '' : 's'; ?></span>
                    </div>
                    <div class="po-hero-actions">
                        <a href="<?php echo admin_url('purchase_order/pending'); ?>" class="po-chip" style="text-decoration:none;background:rgba(255,255,255,.18);color:#fff;">
                            <i class="fa fa-arrow-left"></i> Back to Pending PR to PO
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($has_created_purchase_orders)): ?>
            <div class="alert alert-success" style="margin-bottom:18px;">
                <strong>Purchase Order already created.</strong>
                <?php echo (int) ($po_phase_summary['created_count'] ?? 0); ?> module-owned PO<?php echo (int) ($po_phase_summary['created_count'] ?? 0) === 1 ? '' : 's'; ?> are recorded for this PR.
                <?php if (!empty($po_phase_summary['pending_accounting_count'])): ?>
                    <br><?php echo (int) $po_phase_summary['pending_accounting_count']; ?> PO<?php echo (int) $po_phase_summary['pending_accounting_count'] === 1 ? '' : 's'; ?> are still waiting for Accounting verification.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="po-shell">
            <div>
                <div class="po-card">
                    <div class="po-card-head">Processing Actions</div>
                    <div class="po-card-body">
                        <div class="po-actions">
                            <?php if (!empty($can_encode)): ?>
                                <a href="<?php echo admin_url('purchase_order/encode/' . (int) $pr->id); ?>" class="btn btn-success">
                                    <i class="fa fa-edit"></i> Open PO Encoding
                                </a>
                            <?php endif; ?>
                            <?php if (!empty($can_view_abstract)): ?>
                                <button type="button" class="btn btn-default" data-toggle="modal" data-target="#poAbstractPreviewModal">
                                    <i class="fa fa-file-text-o"></i> View Abstract Preview
                                </button>
                                <a href="<?php echo admin_url('purchase_order/abstract_preview/' . (int) $pr->id); ?>" target="_blank" class="btn btn-default">
                                    <i class="fa fa-external-link"></i> Open Preview in New Tab
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">Request Information</div>
                    <div class="po-card-body">
                        <div class="po-info-grid">
                            <div class="po-info-cell"><div class="po-label">PR Number</div><div class="po-value"><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">PPMP Number</div><div class="po-value"><?php echo htmlspecialchars($ppmp->control_number ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Requestor</div><div class="po-value"><?php echo htmlspecialchars($pr->staff_name ?? $pr->requested_by_name ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Department Head</div><div class="po-value"><?php echo htmlspecialchars($pr->department_name ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Program</div><div class="po-value"><?php echo htmlspecialchars($requestor_context['program_name'] ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Office</div><div class="po-value"><?php echo htmlspecialchars($requestor_context['office_name'] ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Fund Cluster</div><div class="po-value"><?php echo htmlspecialchars($ppmp->fund_source_name ?? $pr->fund_source_name ?? '—'); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">ABC Amount</div><div class="po-value"><?php echo purchase_order_format_money($pr->abc_amount ?? 0); ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Purchase Request Date</div><div class="po-value"><?php echo !empty($pr->created_at) ? _d($pr->created_at) : '—'; ?></div></div>
                            <div class="po-info-cell"><div class="po-label">Selected Procurement Flow</div><div class="po-value"><?php echo htmlspecialchars($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? '—'); ?></div></div>
                        </div>
                        <?php if (!empty($pr->purpose)): ?>
                            <div class="po-side-note" style="margin-top:12px;">
                                <strong>Purpose:</strong> <?php echo nl2br(htmlspecialchars($pr->purpose)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">Created Purchase Orders</div>
                    <div class="po-card-body">
                        <?php if (!empty($purchase_orders)): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped">
                                    <thead>
                                        <tr>
                                            <th>PO Number</th>
                                            <th>Vendor</th>
                                            <th class="text-right">Total Amount</th>
                                            <th>Status</th>
                                            <th>Certified Funds Available</th>
                                            <th>Updated</th>
                                            <th class="text-center" style="width:140px;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($purchase_orders as $purchase_order): ?>
                                            <tr>
                                                <td><strong><?php echo htmlspecialchars($purchase_order->po_number ?? 'Draft PO'); ?></strong></td>
                                                <td><?php echo htmlspecialchars($purchase_order->company_name ?? 'Vendor'); ?></td>
                                                <td class="text-right"><?php echo purchase_order_format_money($purchase_order->total_amount ?? 0); ?></td>
                                                <td>
                                                    <span class="label label-<?php echo ((string) ($purchase_order->funds_verification_status ?? '') === 'verified') ? 'success' : 'warning'; ?>">
                                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($purchase_order->funds_verification_status ?? 'pending_certification')))); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo htmlspecialchars($purchase_order->certified_funds_name ?? 'Not yet selected'); ?></td>
                                                <td><?php echo !empty($purchase_order->updated_at) ? _dt($purchase_order->updated_at) : '—'; ?></td>
                                                <td class="text-center">
                                                    <a href="<?php echo admin_url('purchase_order/printable/' . (int) $purchase_order->id); ?>" class="btn btn-default btn-xs" target="_blank">
                                                        <i class="fa fa-print"></i> Print
                                                    </a>
                                                    <?php if (!empty($purchase_order->certified_funds_staff_id)): ?>
                                                        <a href="<?php echo admin_url('purchase_order/funds_review/' . (int) $purchase_order->id); ?>" class="btn btn-success btn-xs">
                                                            <i class="fa fa-check-square-o"></i> Open PO Processing
                                                        </a>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mbot0">No vendor-scoped Purchase Order has been encoded yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">Participating Vendor Quotations</div>
                    <div class="po-card-body">
                        <?php if (!empty($recommended_vendor_groups)): ?>
                            <div class="po-po-grid">
                                <?php foreach ($recommended_vendor_groups as $group): ?>
                                    <div class="po-po-card">
                                        <h5><?php echo htmlspecialchars($group['vendor_name'] ?? 'Vendor'); ?></h5>
                                        <div class="po-label">Recommended Total</div>
                                        <div class="po-po-total"><?php echo purchase_order_format_money($group['group_total'] ?? 0); ?></div>
                                        <div style="margin-top:10px;font-size:12px;color:#314e26;">
                                            <?php foreach ((array) ($group['rows'] ?? []) as $row): ?>
                                                <div>
                                                    <?php echo htmlspecialchars($row['pr_item']->item_name ?? 'Item'); ?>
                                                    <span class="text-muted">· <?php echo purchase_order_format_money($row['quotation_item']->unit_price ?? 0); ?></span>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mbot0">No finalized TWG/BAC recommendation has been resolved yet for PO encoding.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">PO Discussion for Processing Team</div>
                    <div class="po-card-body">
                        <?php if (!empty($can_post_comments)): ?>
                            <form id="poCommentForm" action="<?php echo admin_url('purchase_order/manage/' . (int) $pr->id); ?>" method="post" enctype="multipart/form-data">
                                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                                <input type="hidden" name="po_comment_action" value="post_comment">
                                <div class="form-group">
                                    <textarea name="message" class="form-control" rows="3" placeholder="Post a PO-only note or follow-up for Procurement, BAC Office, Accounting, and other authorized participants."></textarea>
                                </div>
                                <div class="po-actions" style="margin-bottom:14px;">
                                    <button type="submit" class="btn btn-success"><i class="fa fa-paper-plane"></i> Post Comment</button>
                                    <button type="button" class="btn btn-default" id="poCommentRefresh"><i class="fa fa-refresh"></i> Refresh Comments</button>
                                </div>
                            </form>
                        <?php endif; ?>

                        <div id="poCommentThread" class="po-discussion-thread">
                            <?php $this->load->view('purchase_order/partials/comment_thread', [
                                'po_comments' => $po_comments,
                                'po_comment_current_user_id' => (int) get_staff_user_id(),
                                'po_comment_display_mode' => 'comment',
                            ]); ?>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="po-card">
                    <div class="po-card-head">PR Approval History</div>
                    <div class="po-card-body">
                        <?php if (!empty($pr_approval_cards)): ?>
                            <div class="po-approval-strip">
                                <?php foreach ($pr_approval_cards as $card): ?>
                                    <div class="po-approval-card">
                                        <div class="po-label"><?php echo htmlspecialchars($card['label']); ?></div>
                                        <div class="po-value"><?php echo htmlspecialchars($card['name']); ?></div>
                                        <div style="font-size:11px;color:#6b7d63;margin-top:8px;font-weight:700;">Signed / Approved On</div>
                                        <div style="font-size:12px;color:#6b7d63;margin-top:2px;"><?php echo !empty($card['acted_at']) ? _dt($card['acted_at']) : '—'; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mbot0">No completed PR approvals recorded yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">PPMP Approval History</div>
                    <div class="po-card-body">
                        <?php if (!empty($ppmp_approval_cards)): ?>
                            <div class="po-approval-strip">
                                <?php foreach ($ppmp_approval_cards as $card): ?>
                                    <div class="po-approval-card">
                                        <div class="po-label"><?php echo htmlspecialchars($card['label']); ?></div>
                                        <div class="po-value"><?php echo htmlspecialchars($card['name']); ?></div>
                                        <div style="font-size:11px;color:#6b7d63;margin-top:8px;font-weight:700;">Signed / Approved On</div>
                                        <div style="font-size:12px;color:#6b7d63;margin-top:2px;"><?php echo !empty($card['acted_at']) ? _dt($card['acted_at']) : '—'; ?></div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-muted mbot0">No completed PPMP approvals recorded yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="po-card">
                    <div class="po-card-head">Attachment Indicators</div>
                    <div class="po-card-body">
                        <div class="po-label">PR Attachments</div>
                        <?php if (!empty($pr_documents)): ?>
                            <?php foreach ($pr_documents as $document): ?>
                                <div><?php echo htmlspecialchars($document->document_label ?: basename((string) ($document->file_name ?? 'document'))); ?></div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-muted">No PR attachment indicators recorded.</div>
                        <?php endif; ?>
                        <hr>
                        <div class="po-label">PPMP Attachments</div>
                        <?php if (!empty($ppmp_attachments)): ?>
                            <?php foreach ($ppmp_attachments as $attachment): ?>
                                <div><?php echo htmlspecialchars($attachment['file_name'] ?? $attachment->file_name ?? 'attachment'); ?></div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="text-muted">No PPMP attachment indicators recorded.</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($can_view_abstract)): ?>
<div class="modal fade" id="poAbstractPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-xl" style="width:96%;max-width:1280px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-file-text-o"></i> Abstract of Quotations Preview</h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <iframe src="<?php echo admin_url('purchase_order/abstract_preview/' . (int) $pr->id); ?>" style="width:100%;height:78vh;border:0;"></iframe>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php init_tail(); ?>
<script>
(function () {
    var manageUrl = <?php echo json_encode(admin_url('purchase_order/manage/' . (int) $pr->id)); ?>;
    var threadUrl = manageUrl + '?po_comments_partial=1';
    var postUrl = manageUrl;
    var threadEl = document.getElementById('poCommentThread');
    var refreshBtn = document.getElementById('poCommentRefresh');
    var form = document.getElementById('poCommentForm');

    function refreshThread() {
        if (!threadEl) { return; }
        if (window.jQuery) {
            jQuery.get(threadUrl, function (html) {
                threadEl.innerHTML = html;
            }).fail(function () {
                alert('Unable to refresh the PO discussion right now.');
            });
            return;
        }
    }

    if (refreshBtn) {
        refreshBtn.addEventListener('click', refreshThread);
    }

    if (form) {
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var data = new FormData(form);
            if (!window.jQuery) {
                alert('Unable to post the PO discussion comment right now.');
                return;
            }
            jQuery.ajax({
                url: postUrl,
                type: 'POST',
                data: data,
                processData: false,
                contentType: false,
                dataType: 'json',
                success: function (payload) {
                    if (!payload || !payload.success) {
                        alert((payload && payload.message) || 'Unable to post comment.');
                        return;
                    }
                    if (payload.html && threadEl) {
                        threadEl.innerHTML = payload.html;
                    }
                    if (payload.csrf_name && payload.csrf_hash) {
                        var csrfField = form.querySelector('input[name="' + payload.csrf_name + '"]');
                        if (csrfField) {
                            csrfField.value = payload.csrf_hash;
                        }
                    }
                    form.reset();
                },
                error: function (xhr) {
                    var message = 'Unable to post the PO discussion comment right now.';
                    if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                        message = xhr.responseJSON.message;
                    }
                    alert(message);
                }
            });
        });
    }
}());
</script>
