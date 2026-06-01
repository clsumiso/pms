<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$rfq_status = (string) ($rfq->twg_request_status ?? 'not_requested');
$accepted_by_current = !empty($rfq->twg_accepted_by) && (int) $rfq->twg_accepted_by === (int) get_staff_user_id();
$review_is_locked = !empty($rfq->twg_accepted_by) && !$accepted_by_current && $rfq_status !== 'completed';
$header_actions = '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR List</a>';
if (!empty($twg_can_accept)) {
    $header_actions .= ' <button type="submit" form="twg-review-form" name="twg_action" value="accept_review" class="btn btn-warning btn-sm btn-twg-accept-confirm"><i class="fa fa-handshake-o"></i> Accept TWG Review Request</button>';
}
if (!empty($twg_can_edit) && !$review_is_locked) {
    $header_actions .= ' <button type="submit" form="twg-review-form" name="twg_action" value="return_to_buyers" class="btn btn-warning btn-sm btn-twg-return-confirm"><i class="fa fa-reply"></i> Return to Buyers Clerk for Changes</button>';
    $header_actions .= ' <button type="submit" form="twg-review-form" name="twg_action" value="release_assignment" class="btn btn-danger btn-sm btn-twg-release-confirm"><i class="fa fa-unlock-alt"></i> Release My TWG Assignment</button>';
}
$vendor_palette = [
    ['header' => '#eef5ff', 'body' => '#f7fbff', 'border' => '#b8d2f2'],
    ['header' => '#fff1ea', 'body' => '#fff8f4', 'border' => '#edc2af'],
    ['header' => '#f3ecff', 'body' => '#faf7ff', 'border' => '#d0bced'],
    ['header' => '#fff7de', 'body' => '#fffbee', 'border' => '#ead48d'],
    ['header' => '#ebfff2', 'body' => '#f7fff9', 'border' => '#a7ddbc'],
    ['header' => '#ffecef', 'body' => '#fff7f8', 'border' => '#efb9c3'],
    ['header' => '#edf7f8', 'body' => '#f8fcfd', 'border' => '#acd6da'],
    ['header' => '#f6f0e8', 'body' => '#fcfaf7', 'border' => '#d8c6ae'],
    ['header' => '#eef2ff', 'body' => '#f8f9ff', 'border' => '#bec6ef'],
    ['header' => '#f0fff2', 'body' => '#f8fffa', 'border' => '#b9dfbe'],
];
?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-balance-scale',
        'title' => 'TWG Review Workspace',
        'subtitle' => 'PR #' . htmlspecialchars($pr->pr_number ?: 'Draft') . ' | Vendor Comparison Review',
        'actions' => $header_actions,
    ]); ?>

    <style>
        .twg-guidance-panel { margin-bottom: 18px; }
        .twg-compare-table thead th { vertical-align: middle !important; }
        .twg-pr-header { background: #2d8a3d !important; color: #fff !important; }
        .twg-pr-subheader { background: #2d8a3d !important; color: #fff !important; }
        .twg-pr-cell { background: #edf9ef; }
        .twg-table-wrap { overflow: auto; max-width: 100%; }
        .twg-compare-table { border-collapse: separate; border-spacing: 0; }
        .twg-compare-table thead th { position: sticky; top: 0; z-index: 20; box-shadow: inset 0 -1px 0 rgba(0,0,0,0.08); background-clip: padding-box; }
        .twg-compare-table thead tr:nth-child(2) th { top: 40px; z-index: 34; }
        .twg-compare-table th:nth-child(1),
        .twg-compare-table td:nth-child(1) { position: sticky; left: 0; min-width: 80px; width: 80px; z-index: 24; }
        .twg-compare-table th:nth-child(2),
        .twg-compare-table td:nth-child(2) { position: sticky; left: 80px; min-width: 90px; width: 90px; z-index: 24; }
        .twg-compare-table th:nth-child(3),
        .twg-compare-table td:nth-child(3) { position: sticky; left: 170px; min-width: 100px; width: 100px; z-index: 24; }
        .twg-compare-table th:nth-child(4),
        .twg-compare-table td:nth-child(4) { position: sticky; left: 270px; min-width: 360px; width: 360px; z-index: 24; }
        .twg-compare-table th:nth-child(5),
        .twg-compare-table td:nth-child(5) { position: sticky; left: 630px; min-width: 140px; width: 140px; z-index: 24; }
        .twg-compare-table thead th:nth-child(-n+5) { z-index: 40; }
        .twg-compare-table thead tr:nth-child(2) th:nth-child(-n+5) { z-index: 44; }
        .twg-compare-table thead tr:first-child th.twg-pr-header { z-index: 45; }
        .twg-compare-table tbody td:nth-child(-n+5) { box-shadow: 1px 0 0 #dce8d8; background-clip: padding-box; }
        .twg-compare-table tbody td.twg-pr-cell { position: sticky; z-index: 26; }
        .twg-vendor-cell { vertical-align: top !important; }
        .twg-vendor-offer { min-width: 180px; }
        .twg-total-cost { font-weight: 800; font-size: 15px; }
        .twg-lowest-price { color: #1f7a34; font-size: 16px; }
        .twg-lowest-cell { background: #fff4a8 !important; border-color: #e1c94a !important; box-shadow: inset 0 0 0 1px #dcbf2d; }
        .twg-remarks-cell { min-width: 320px; }
        .twg-remarks-cell textarea { min-height: 120px; resize: vertical; }
        .twg-attachments-cell { min-width: 300px; }
        .twg-attachment-box { border: 1px solid #d8e2d2; border-radius: 8px; background: #f8fbf6; padding: 8px; margin-bottom: 8px; }
        .twg-general-attachments { margin-bottom: 18px; }
        .twg-general-attachments .pm-panel-body { padding: 15px; }
        .twg-general-attachments-grid { display: flex; flex-wrap: wrap; gap: 10px; }
        .twg-general-attachment-box { width: 220px; border: 1px solid #d7e4d1; border-radius: 8px; background: #f7fbf6; padding: 10px; }
        .twg-note-banner { margin-bottom: 14px; }
    </style>

    <div class="pm-panel twg-guidance-panel">
        <div class="pm-panel-header"><span><i class="fa fa-info-circle"></i> TWG Review Guidance</span></div>
        <div class="pm-panel-body" style="padding:15px;">
            <ol style="margin:0; padding-left:18px;">
                <li>Review each Purchase Request item against all vendor quotations shown in the comparison table below.</li>
                <li>Any selected TWG member can view the comparison, but only the TWG reviewer who accepts the task can submit remarks, recommendations, and attachments.</li>
                <li>For every PR item, identify the best offer, record recommendation remarks, and attach any row-level evidence if needed.</li>
                <li>You may also upload general review files and links that support your overall recommendation.</li>
                <li>If you can no longer continue the task, use <strong>Release My TWG Assignment</strong> so the review becomes open again to the TWG group.</li>
            </ol>
        </div>
    </div>

    <?php if ($review_is_locked): ?>
        <div class="alert alert-warning twg-note-banner">
            Another TWG member already accepted this request. You may still view the full comparison, but only the accepted TWG reviewer can encode recommendations and attachments.
        </div>
    <?php elseif (!empty($twg_review_owner) && !$accepted_by_current): ?>
        <div class="alert alert-info twg-note-banner">
            This review is currently handled by <strong><?php echo htmlspecialchars(trim(($twg_review_owner->firstname ?? '') . ' ' . ($twg_review_owner->lastname ?? ''))); ?></strong>.
        </div>
    <?php elseif ($accepted_by_current): ?>
        <div class="alert alert-success twg-note-banner">
            You are the active TWG reviewer for this Purchase Request.
        </div>
    <?php elseif ((string) $rfq_status === 'completed' && empty($rfq->twg_review_locked)): ?>
        <div class="alert alert-info twg-note-banner">
            TWG review has been submitted, but it is still editable by the accepted TWG reviewer until the Buyers Clerk finalizes and locks the review from the RFQ page.
        </div>
    <?php endif; ?>

    <form method="post" action="<?php echo admin_url('procurement_request/workflow/save_twg_review/' . (int) $pr->id); ?>" enctype="multipart/form-data" id="twg-review-form">
        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>

        <div class="pm-panel twg-general-attachments">
            <div class="pm-panel-header"><span><i class="fa fa-paperclip"></i> General TWG Review Attachments</span></div>
            <div class="pm-panel-body">
                <?php if (!empty($twg_general_attachments)): ?>
                    <div class="twg-general-attachments-grid">
                        <?php foreach ($twg_general_attachments as $attachment): ?>
                            <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                            <div class="twg-general-attachment-box">
                                <div style="font-size:11px; font-weight:700; margin-bottom:6px;"><?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'URL Link' : 'File Attachment'; ?></div>
                                <div><i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-file-o'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name); ?></div>
                                <div style="margin-top:8px;">
                                    <button type="button" class="btn btn-default btn-xs btn-open-twg-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>">
                                        <i class="fa fa-eye"></i> View
                                    </button>
                                    <?php if ($twg_can_edit): ?>
                                        <label style="display:block; margin-top:6px; font-weight:normal;">
                                            <input type="checkbox" name="twg_remove_general_attachment_id[]" value="<?php echo (int) $attachment->id; ?>"> Remove on submit
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="text-muted" style="margin-bottom:10px;">No general review attachment uploaded yet.</div>
                <?php endif; ?>

                <?php if ($twg_can_edit): ?>
                    <div class="row" style="margin-top:12px;">
                        <div class="col-md-6">
                            <label>Upload General TWG Files</label>
                            <input type="file" name="twg_general_files[]" class="form-control" multiple>
                        </div>
                        <div class="col-md-6">
                            <label>General TWG Links</label>
                            <div id="twg-general-url-list">
                                <div class="input-group" style="margin-bottom:6px;">
                                    <input type="text" name="twg_general_urls[]" class="form-control" placeholder="Paste Google Drive or external link">
                                    <span class="input-group-btn">
                                        <button type="button" class="btn btn-default" id="btn-add-twg-general-url"><i class="fa fa-plus"></i></button>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <hr style="margin:18px 0;">
                <div>
                    <h5 style="margin:0 0 10px;">RFQ Coordination Comments</h5>
                    <div class="text-muted" style="margin-bottom:10px;">Use this thread to coordinate quotation changes, clarifications, and review concerns between TWG and the Buyers Clerk. Comments remain visible even if the TWG assignment changes.</div>
                    <div style="max-height:280px; overflow:auto; border:1px solid #dfe5dc; border-radius:8px; padding:10px; background:#fbfdf9; margin-bottom:12px;">
                        <?php if (empty($twg_comments)): ?>
                            <div class="text-muted">No RFQ/TWG coordination comments yet.</div>
                        <?php else: ?>
                            <?php foreach ($twg_comments as $comment_entry): ?>
                                <div style="border-bottom:1px solid #e8eee4; padding:8px 0;">
                                    <div style="font-weight:700;"><?php echo htmlspecialchars($comment_entry->actor_name ?? 'User'); ?></div>
                                    <div class="text-muted" style="font-size:12px;"><?php echo !empty($comment_entry->created_at) ? date('M d, Y h:i A', strtotime($comment_entry->created_at)) : ''; ?></div>
                                    <div style="margin-top:4px;"><?php echo nl2br(htmlspecialchars(preg_replace('/^\[RFQ\/TWG\]\s*/', '', (string) ($comment_entry->message ?? '')))); ?></div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label>Add Coordination Comment</label>
                        <textarea name="twg_comment" class="form-control" rows="4" placeholder="Explain needed changes, clarifications, or review notes that Buyers Clerk and TWG should both see."></textarea>
                    </div>
                    <div style="margin-top:10px;">
                        <button type="submit" name="twg_action" value="add_comment" class="btn btn-default">
                            <i class="fa fa-comment"></i> Post Comment
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="pm-panel">
            <div class="pm-panel-header"><span><i class="fa fa-columns"></i> Vendor Comparison and TWG Recommendation</span></div>
            <div class="pm-panel-body" style="padding:15px;">
                <?php if (empty($quotations)): ?>
                    <div class="alert alert-warning" style="margin-bottom:0;">No supplier quotations are available yet for TWG review.</div>
                <?php else: ?>
                    <div class="table-responsive twg-table-wrap">
                        <table class="table table-bordered rfq-compare-table twg-compare-table" style="min-width:1800px;">
                            <thead>
                                <tr>
                                    <th colspan="5" class="text-center twg-pr-header">PR / Request for Quotation Items</th>
                                    <?php foreach ($quotations as $quote_index => $quotation): ?>
                                        <?php $palette = $vendor_palette[$quote_index % count($vendor_palette)]; ?>
                                        <th colspan="3" class="text-center" style="background:<?php echo $palette['header']; ?>; border-color:<?php echo $palette['border']; ?>;">
                                            <?php echo htmlspecialchars($quotation->company_name ?? 'Vendor'); ?>
                                        </th>
                                    <?php endforeach; ?>
                                    <th colspan="3" class="text-center" style="background:#fff4d8;">TWG Recommendation</th>
                                </tr>
                                <tr>
                                    <th class="twg-pr-subheader">Item No.</th>
                                    <th class="twg-pr-subheader">Qty</th>
                                    <th class="twg-pr-subheader">UOM</th>
                                    <th class="twg-pr-subheader">General Name / Required Item Specification</th>
                                    <th class="twg-pr-subheader">ABC Amount</th>
                                    <?php foreach ($quotations as $quote_index => $quotation): ?>
                                        <?php $palette = $vendor_palette[$quote_index % count($vendor_palette)]; ?>
                                        <th style="background:<?php echo $palette['header']; ?>; border-color:<?php echo $palette['border']; ?>;">Offer Description</th>
                                        <th style="background:<?php echo $palette['header']; ?>; border-color:<?php echo $palette['border']; ?>;">Unit Price</th>
                                        <th style="background:<?php echo $palette['header']; ?>; border-color:<?php echo $palette['border']; ?>;">Total Cost</th>
                                    <?php endforeach; ?>
                                    <th style="background:#fff4d8;">Recommended Offer</th>
                                    <th style="background:#fff4d8;">TWG Remarks</th>
                                    <th style="background:#fff4d8;">TWG Files / Links</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $index => $pr_item): ?>
                                    <?php
                                    $pr_item_id = (int) ($pr_item->id ?? 0);
                                    $saved_review = $twg_review_map[$pr_item_id] ?? null;
                                    $saved_attachments = $twg_attachment_map[$pr_item_id] ?? [];
                                    $abc_amount = isset($pr_item->total_price) ? (float) $pr_item->total_price : ((float) ($pr_item->quantity ?? 0) * (float) ($pr_item->unit_price ?? 0));
                                    $matched_totals = [];
                                    $matched_units = [];
                                    foreach ($quotations as $quotation) {
                                        $matched_total = 0;
                                        $matched_unit = 0;
                                        foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) {
                                            if ((int) ($quotation_item->pr_item_id ?? 0) === $pr_item_id) {
                                                $matched_total = (float) ($quotation_item->total_price ?? 0);
                                                $matched_unit = (float) ($quotation_item->unit_price ?? 0);
                                                break;
                                            }
                                        }
                                        if ($matched_total > 0) {
                                            $matched_totals[] = $matched_total;
                                        }
                                        if ($matched_unit > 0) {
                                            $matched_units[] = $matched_unit;
                                        }
                                    }
                                    $lowest_total = !empty($matched_totals) ? min($matched_totals) : 0;
                                    $lowest_unit = !empty($matched_units) ? min($matched_units) : 0;
                                    ?>
                                    <tr>
                                        <td class="twg-pr-cell">
                                            <?php echo (int) ($index + 1); ?>
                                            <input type="hidden" name="twg_pr_item_id[]" value="<?php echo $pr_item_id; ?>">
                                        </td>
                                        <td class="twg-pr-cell"><?php echo number_format((float) ($pr_item->quantity ?? 0), 2); ?></td>
                                        <td class="twg-pr-cell"><?php echo htmlspecialchars($pr_item->unit ?? ''); ?></td>
                                        <td class="twg-pr-cell">
                                            <strong><?php echo htmlspecialchars($pr_item->item_name ?? ''); ?></strong>
                                            <div class="text-muted"><?php echo nl2br(htmlspecialchars($pr_item->description ?? '')); ?></div>
                                        </td>
                                        <td class="twg-pr-cell text-right">
                                            <strong><?php echo pr_format_money($abc_amount); ?></strong>
                                        </td>
                                        <?php foreach ($quotations as $quote_index => $quotation): ?>
                                            <?php
                                            $palette = $vendor_palette[$quote_index % count($vendor_palette)];
                                            $matched_item = null;
                                            foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) {
                                                if ((int) ($quotation_item->pr_item_id ?? 0) === $pr_item_id) {
                                                    $matched_item = $quotation_item;
                                                    break;
                                                }
                                            }
                                            $matched_total_price = (float) ($matched_item->total_price ?? 0);
                                            $matched_unit_price = (float) ($matched_item->unit_price ?? 0);
                                            $is_lowest_price = ($matched_unit_price > 0 && $lowest_unit > 0 && abs($matched_unit_price - $lowest_unit) < 0.0001)
                                                || ($matched_total_price > 0 && $lowest_total > 0 && abs($matched_total_price - $lowest_total) < 0.0001);
                                            ?>
                                            <td class="twg-vendor-cell twg-vendor-offer" style="background:<?php echo $palette['body']; ?>; border-color:<?php echo $palette['border']; ?>;">
                                                <?php echo nl2br(htmlspecialchars($matched_item->bidder_brand_model ?? $matched_item->offer_description ?? '')); ?>
                                            </td>
                                            <td class="twg-vendor-cell text-right <?php echo $is_lowest_price ? 'twg-lowest-cell' : ''; ?>" style="background:<?php echo $palette['body']; ?>; border-color:<?php echo $palette['border']; ?>;">
                                                <?php echo pr_format_money($matched_item->unit_price ?? 0); ?>
                                            </td>
                                            <td class="twg-vendor-cell text-right <?php echo $is_lowest_price ? 'twg-lowest-cell' : ''; ?>" style="background:<?php echo $palette['body']; ?>; border-color:<?php echo $palette['border']; ?>;">
                                                <div class="twg-total-cost <?php echo ($matched_total_price > 0 && $lowest_total > 0 && abs($matched_total_price - $lowest_total) < 0.0001) ? 'twg-lowest-price' : ''; ?>">
                                                    <?php echo pr_format_money($matched_total_price); ?>
                                                </div>
                                                <?php if (!empty($matched_item)): ?>
                                                    <div class="text-muted" style="margin-top:6px; font-size:11px;">Quotation #<?php echo htmlspecialchars($quotation->quotation_number ?? 'N/A'); ?></div>
                                                <?php endif; ?>
                                            </td>
                                        <?php endforeach; ?>
                                        <td style="background:#fffdf4;">
                                            <select name="twg_recommended_quotation_item_id[<?php echo $pr_item_id; ?>]" class="form-control" <?php echo !$twg_can_edit ? 'disabled' : ''; ?>>
                                                <option value="">Select recommended offer</option>
                                                <?php foreach ($quotations as $quotation): ?>
                                                    <?php foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item): ?>
                                                        <?php if ((int) ($quotation_item->pr_item_id ?? 0) !== $pr_item_id) { continue; } ?>
                                                        <option value="<?php echo (int) $quotation_item->id; ?>" <?php echo (int) ($saved_review->recommended_quotation_item_id ?? 0) === (int) $quotation_item->id ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars(($quotation->company_name ?? 'Vendor') . ' | ' . number_format((float) ($quotation_item->unit_price ?? 0), 2)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="twg-remarks-cell" style="background:#fffdf4;">
                                            <textarea name="twg_recommendation_remarks[<?php echo $pr_item_id; ?>]" class="form-control" rows="5" <?php echo !$twg_can_edit ? 'readonly' : ''; ?>><?php echo htmlspecialchars($saved_review->recommendation_remarks ?? ''); ?></textarea>
                                        </td>
                                        <td class="twg-attachments-cell" style="background:#fffdf4;">
                                            <?php if (!empty($saved_attachments)): ?>
                                                <div style="margin-bottom:10px;">
                                                    <?php foreach ($saved_attachments as $attachment): ?>
                                                        <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                        <div class="twg-attachment-box">
                                                            <div><i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-file-o'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name); ?></div>
                                                            <div style="margin-top:6px;">
                                                                <button type="button" class="btn btn-default btn-xs btn-open-twg-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>">
                                                                    <i class="fa fa-eye"></i> View
                                                                </button>
                                                                <?php if ($twg_can_edit): ?>
                                                                    <label style="display:block; margin-top:6px; font-weight:normal;">
                                                                        <input type="checkbox" name="twg_remove_item_attachment_id[<?php echo $pr_item_id; ?>][]" value="<?php echo (int) $attachment->id; ?>"> Remove on submit
                                                                    </label>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($twg_can_edit): ?>
                                                <input type="file" name="twg_item_files[<?php echo $pr_item_id; ?>][]" class="form-control" multiple style="margin-bottom:8px;">
                                                <div class="twg-url-list" data-pr-item-id="<?php echo $pr_item_id; ?>">
                                                    <div class="input-group" style="margin-bottom:6px;">
                                                        <input type="text" name="twg_item_urls[<?php echo $pr_item_id; ?>][]" class="form-control" placeholder="Paste Google Drive or external link">
                                                        <span class="input-group-btn">
                                                            <button type="button" class="btn btn-default btn-add-twg-url"><i class="fa fa-plus"></i></button>
                                                        </span>
                                                    </div>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-muted">Only the accepted TWG reviewer can manage row attachments.</div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($twg_can_edit): ?>
            <div style="margin-bottom:18px;">
                <button type="submit" name="twg_action" value="submit_review" class="btn btn-primary">
                    <i class="fa fa-check"></i> Submit TWG Review
                </button>
            </div>
        <?php endif; ?>
    </form>
</div>
</div>

<div class="modal fade" id="twgAttachmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:92%;max-width:1200px">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="twgAttachmentModalTitle">Attachment Viewer</h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <iframe id="twgAttachmentModalFrame" src="about:blank" style="width:100%;height:75vh;border:0;"></iframe>
            </div>
            <div class="modal-footer">
                <a href="#" target="_blank" class="btn btn-primary" id="twgAttachmentOpenTab"><i class="fa fa-external-link"></i> Open in New Tab</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var acceptButtons = document.querySelectorAll('.btn-twg-accept-confirm');
    acceptButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!confirm('Accept this TWG review request and become the active reviewer for this Purchase Request?')) {
                event.preventDefault();
            }
        });
    });

    var releaseButtons = document.querySelectorAll('.btn-twg-release-confirm');
    releaseButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!confirm('Release your TWG assignment and reopen this review to the whole TWG group?')) {
                event.preventDefault();
            }
        });
    });

    var returnButtons = document.querySelectorAll('.btn-twg-return-confirm');
    returnButtons.forEach(function (button) {
        button.addEventListener('click', function (event) {
            if (!confirm('Return this RFQ to the Buyers Clerk for quotation changes? This will unlock the quotation records and pause TWG review until the Buyers Clerk updates and re-requests review.')) {
                event.preventDefault();
            }
        });
    });

    var addGeneralUrlButton = document.getElementById('btn-add-twg-general-url');
    if (addGeneralUrlButton) {
        addGeneralUrlButton.addEventListener('click', function () {
            var list = document.getElementById('twg-general-url-list');
            var row = document.createElement('div');
            row.className = 'input-group';
            row.style.marginBottom = '6px';
            row.innerHTML = '<input type="text" name="twg_general_urls[]" class="form-control" placeholder="Paste Google Drive or external link"><span class="input-group-btn"><button type="button" class="btn btn-danger btn-remove-twg-general-url"><i class="fa fa-times"></i></button></span>';
            list.appendChild(row);
            row.querySelector('.btn-remove-twg-general-url').addEventListener('click', function () {
                row.remove();
            });
        });
    }

    document.querySelectorAll('.btn-add-twg-url').forEach(function (button) {
        button.addEventListener('click', function () {
            var list = this.closest('.twg-url-list');
            if (!list) {
                return;
            }
            var firstInput = list.querySelector('input[name^="twg_item_urls"]');
            var nameAttr = firstInput ? firstInput.getAttribute('name') : '';
            var row = document.createElement('div');
            row.className = 'input-group';
            row.style.marginBottom = '6px';
            row.innerHTML = '<input type="text" name="' + nameAttr + '" class="form-control" placeholder="Paste Google Drive or external link"><span class="input-group-btn"><button type="button" class="btn btn-danger btn-remove-twg-url"><i class="fa fa-times"></i></button></span>';
            list.appendChild(row);
            row.querySelector('.btn-remove-twg-url').addEventListener('click', function () {
                row.remove();
            });
        });
    });

    document.querySelectorAll('.btn-open-twg-attachment-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('twgAttachmentModalTitle').textContent = this.getAttribute('data-title') || 'Attachment Viewer';
            document.getElementById('twgAttachmentModalFrame').src = this.getAttribute('data-url') || 'about:blank';
            document.getElementById('twgAttachmentOpenTab').href = this.getAttribute('data-url') || '#';
            if (window.jQuery) {
                jQuery('#twgAttachmentModal').modal('show');
            }
        });
    });
});
</script>
