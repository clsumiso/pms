<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$staff_id   = get_staff_user_id();
$fund_label = ($pr->fund_source_name ?? '') . ($pr->fund_source_code ? ' (' . $pr->fund_source_code . ')' : '');

$dept_head_event = null;
$bac_event       = null;
$selected_method = null;
foreach (($method_options ?? []) as $method_option) {
    if (($pr->procurement_type ?: 'svp') === $method_option['code']) {
        $selected_method = $method_option;
        break;
    }
}
foreach ($history as $h) {
    if ($h->stage == PR_STAGE_DEPT_HEAD  && $h->action === 'approved' && !$dept_head_event) $dept_head_event = $h;
    if ($h->stage == PR_STAGE_BAC_REVIEW && $h->action === 'approved' && !$bac_event)       $bac_event       = $h;
}
$requestor_signature = pr_get_staff_signature_url((int) ($pr->staff_id ?? 0));
$dept_head_signature = $dept_head_event ? pr_get_staff_signature_url((int) $dept_head_event->staff_id) : '';
$bac_signature       = $bac_event ? pr_get_staff_signature_url((int) $bac_event->staff_id) : '';
?>
<div id="wrapper">
<div class="content procurement-pr-view">

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text-o',
        'title'    => 'Purchase Request ' . ($pr->pr_number ? '#' . htmlspecialchars($pr->pr_number) : '— Draft'),
        'subtitle' => htmlspecialchars(mb_strimwidth($pr->purpose ?? '', 0, 80, '...')),
        'actions'  =>
            '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back</a>'
            . (pr_can_access_printable_form($pr)
                ? ' <a href="' . admin_url('procurement_request/purchase_request/printable/' . $pr->id) . '" target="_blank" class="btn btn-success btn-sm"><i class="fa fa-print"></i> Print PR Form</a>'
                : ''),
    ]); ?>

    <?php
    /* ── "Your Turn" Banner ─────────────────────────────────────────
       Shown prominently BEFORE the two-column layout so an elderly
       user immediately knows whether they need to act or just wait.
    ─────────────────────────────────────────────────────────────── */
    $is_returned_to_user = ($pr->overall_status === 'returned' && !$can_act && !$can_submit);
    if ($can_submit): ?>
    <div class="pm-your-turn-banner action-needed">
        <div class="pm-your-turn-icon action-needed"><i class="fa fa-hand-o-right"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#155724;">Your Action Is Required</div>
            <div class="pm-your-turn-desc">This Purchase Request is a <strong>draft</strong>. You need to <strong>submit it to your Department Head</strong> for approval before it can move forward. Click the <em>Submit</em> button on the right side of this page.</div>
        </div>
    </div>
    <?php elseif ($can_act && $pr->current_stage == PR_STAGE_DEPT_HEAD): ?>
    <div class="pm-your-turn-banner action-needed">
        <div class="pm-your-turn-icon action-needed"><i class="fa fa-hand-o-right"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#155724;">Your Approval Is Needed</div>
            <div class="pm-your-turn-desc">This Purchase Request is waiting for <strong>your review and approval</strong> as Department Head. Review the details below, then use the <em>Approve</em> or <em>Return</em> button on the right side of this page.</div>
        </div>
    </div>
    <?php elseif ($can_assign_num): ?>
    <div class="pm-your-turn-banner action-needed">
        <div class="pm-your-turn-icon action-needed"><i class="fa fa-hand-o-right"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#155724;">BAC Secretariat Action Required</div>
            <div class="pm-your-turn-desc">This Purchase Request is ready for <strong>BAC Secretariat processing</strong>. Select the correct procurement method and assign the official PR Number using the controls on the right side of this page.</div>
        </div>
    </div>
    <?php elseif ($can_act): ?>
    <div class="pm-your-turn-banner action-needed">
        <div class="pm-your-turn-icon action-needed"><i class="fa fa-hand-o-right"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#155724;">Your Action Is Required</div>
            <div class="pm-your-turn-desc">This Purchase Request is <strong>waiting for you to act</strong>. Review the details below and use the action buttons on the right side of this page.</div>
        </div>
    </div>
    <?php elseif ($pr->overall_status === 'returned'): ?>
    <div class="pm-your-turn-banner returned">
        <div class="pm-your-turn-icon returned"><i class="fa fa-undo"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#856404;">This Request Was Returned</div>
            <div class="pm-your-turn-desc">This Purchase Request was <strong>returned for correction</strong>. Please check the Activity Log at the bottom of this page to see why it was returned, then make the necessary corrections.</div>
        </div>
    </div>
    <?php else: ?>
    <div class="pm-your-turn-banner waiting">
        <div class="pm-your-turn-icon waiting"><i class="fa fa-hourglass-half"></i></div>
        <div>
            <div class="pm-your-turn-title" style="color:#1a5276;">Waiting for Another Person</div>
            <div class="pm-your-turn-desc">No action is needed from you right now. This Purchase Request is currently being handled by another person. You can check the <em>Workflow Progress</em> panel on the right to see who is next.</div>
        </div>
    </div>
    <?php endif; ?>

    <div class="row">

        <!-- ── Main Content ─────────────────────────────── -->
        <div class="col-md-8">

            <!-- Status Banner — 2-row layout for readability -->
            <div class="pm-ppmp-banner" style="margin-bottom:20px;">
                <div class="pm-status-row-1">
                    <?php echo pr_status_badge($pr->overall_status); ?>
                    <?php echo pr_stage_badge($pr->current_stage); ?>
                    <?php if ($pr->pr_number): ?>
                        <span class="label label-success" style="font-size:13px; padding:5px 10px;">
                            <i class="fa fa-hashtag"></i> PR No. <?php echo htmlspecialchars($pr->pr_number); ?>
                        </span>
                    <?php else: ?>
                        <span class="label label-default" style="font-size:13px; padding:5px 10px;">
                            <i class="fa fa-clock-o"></i> PR Number Not Yet Assigned
                        </span>
                    <?php endif; ?>
                </div>
                <div class="pm-status-row-2">
                    <span><i class="fa fa-calendar"></i> Created: <strong><?php echo date('F d, Y', strtotime($pr->created_at)); ?></strong></span>
                    <span><i class="fa fa-file-text-o"></i> PPMP Control No.: <strong><?php echo htmlspecialchars($pr->ppmp_control_number ?? 'N/A'); ?></strong></span>
                </div>
            </div>

            <?php if (!empty($deadline_summary['has_deadline'])): ?>
                <div class="alert alert-<?php echo $deadline_summary['deadline_status'] === 'overdue' ? 'danger' : ($deadline_summary['deadline_status'] === 'warning' ? 'warning' : 'info'); ?>" style="margin-bottom:18px;">
                    <strong><?php echo htmlspecialchars($deadline_summary['current_step']->step_label ?? 'Current Step'); ?> deadline:</strong>
                    <?php echo htmlspecialchars($deadline_summary['deadline_message']); ?>
                    <?php if (!empty($deadline_summary['deadline_at'])): ?>
                        Deadline is <?php echo date('M d, Y h:i A', strtotime($deadline_summary['deadline_at'])); ?>.
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($requestor_assignment_sync['is_visible']) || (!empty($requestor_assignment_sync['is_requestor']) && !empty($requestor_assignment_sync['is_ambiguous']))): ?>
                <div class="alert alert-warning" style="margin-bottom:18px;">
                    <strong><?php echo !empty($requestor_assignment_sync['is_ambiguous']) ? 'Assignment Sync Needs Cleanup' : 'Assignment Transfer Detected'; ?></strong>
                    <?php echo htmlspecialchars($requestor_assignment_sync['message'] ?? ''); ?>
                    <?php if (empty($requestor_assignment_sync['is_ambiguous'])): ?>
                        <div style="margin-top:6px; font-size:12px;">
                            Current workflow context:
                            <strong><?php echo htmlspecialchars($requestor_assignment_sync['current_department_name'] ?? 'N/A'); ?></strong>
                            <br>
                            Your active assignment:
                            <strong><?php echo htmlspecialchars(trim(($requestor_assignment_sync['new_program_name'] ?? '') . ' / ' . ($requestor_assignment_sync['new_office_name'] ?? '') . ' / ' . ($requestor_assignment_sync['new_department_name'] ?? ''))); ?></strong>
                        </div>
                    <?php endif; ?>
                    <?php if (empty($requestor_assignment_sync['is_ambiguous']) && !empty($requestor_assignment_sync['eligible_routes'])): ?>
                        <div style="margin-top:6px; font-size:12px;">
                            Unfinished stages that can be realigned:
                            <?php echo htmlspecialchars(implode(', ', $requestor_assignment_sync['eligible_routes'])); ?>.
                        </div>
                    <?php endif; ?>
                    <?php if (empty($requestor_assignment_sync['is_ambiguous']) && !empty($requestor_assignment_sync['blocked_manual_overrides'])): ?>
                        <div style="margin-top:6px; font-size:12px;">
                            Manual overrides will stay as-is for:
                            <?php echo htmlspecialchars(implode(', ', $requestor_assignment_sync['blocked_manual_overrides'])); ?>.
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($requestor_assignment_sync['can_sync'])): ?>
                        <div style="margin-top:12px;">
                            <button type="button" class="btn btn-warning btn-sm" id="btn-sync-requestor-assignment">
                                <i class="fa fa-exchange"></i> Update Workflow To My New Assignment
                            </button>
                            <button type="button" class="btn btn-default btn-sm" id="btn-ignore-requestor-assignment-sync" style="margin-left:6px;">
                                <i class="fa fa-times-circle-o"></i> Ignore
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Info Grid -->
            <div class="pm-info-grid" style="margin-bottom:20px;">
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-user"></i> Requested By</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->staff_name ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-building-o"></i> Department / Office</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->department_name ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-money"></i> Fund Cluster / Source</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($fund_label ?: '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-align-left"></i> General Description</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->general_description ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-calendar"></i> Date of Request</div>
                    <div class="pm-info-value"><?php echo $pr->pr_date ? date('F d, Y', strtotime($pr->pr_date)) : '—'; ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-php"></i> Total Budget Amount (ABC)</div>
                    <div class="pm-info-value">
                        <strong><?php echo pr_format_money($pr->abc_amount); ?></strong>
                        &nbsp;<?php echo pr_abc_routing_label($pr->abc_amount); ?>
                    </div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label"><i class="fa fa-random"></i> Procurement Method</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($selected_method['name'] ?? strtoupper($pr->procurement_type ?: 'svp')); ?></div>
                </div>
            </div>

            <!-- Purpose -->
            <div class="pm-panel" style="margin-bottom:18px;">
                <div class="pm-panel-header"><span><i class="fa fa-align-left"></i> Purpose</span></div>
                <div class="pm-panel-body" style="padding:15px;">
                    <?php echo nl2br(htmlspecialchars($pr->purpose ?? '')); ?>
                </div>
            </div>

            <!-- Items Table -->
            <?php echo pr_panel_open('Procured Items', 'fa-list-ul'); ?>
            <div class="pm-panel-body">
                <div class="table-responsive">
                    <table class="pm-items-table table">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Stock No.</th>
                                <th>Unit</th>
                                <th>Item Description</th>
                                <th>Specifications</th>
                                <th>Fund Cluster</th>
                                <th class="text-right">Qty</th>
                                <th class="text-right">Unit Cost</th>
                                <th class="text-right">Total Cost</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $row_num = 1; foreach ($items as $item): ?>
                            <tr>
                                <td><?php echo $row_num++; ?></td>
                                <td><small><?php echo htmlspecialchars($item->stock_no ?? '—'); ?></small></td>
                                <td><?php echo htmlspecialchars($item->unit ?? '—'); ?></td>
                                <td><strong><?php echo htmlspecialchars($item->item_name); ?></strong></td>
                                <td><small><?php echo htmlspecialchars($item->description ?? '—'); ?></small></td>
                                <td><small><?php echo htmlspecialchars($item->fund_source ?? '—'); ?></small></td>
                                <td class="text-right"><?php echo number_format($item->quantity, 2); ?></td>
                                <td class="text-right"><?php echo pr_format_money($item->unit_price); ?></td>
                                <td class="text-right"><strong><?php echo pr_format_money($item->total_price); ?></strong></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr style="background:#f0f0f0;">
                                <td colspan="8" class="text-right"><strong>Total ABC Amount:</strong></td>
                                <td class="text-right"><strong><?php echo pr_format_money($pr->abc_amount); ?></strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>

            <?php if (!empty($document_rules)): ?>
            <?php echo pr_panel_open('Required Documents Guide', 'fa-files-o'); ?>
            <div class="pm-panel-body">
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Document</th>
                                <th>When Required</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($document_rules as $rule): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($rule['label']); ?></strong></td>
                                <td><?php echo htmlspecialchars($rule['applies_when'] ?: 'Always'); ?></td>
                                <td><?php echo htmlspecialchars($rule['description'] ?: ''); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>
            <?php endif; ?>

            <?php if (!empty($lifecycle_validation['checkpoints'])): ?>
            <?php echo pr_panel_open('Lifecycle Checkpoints', 'fa-check-square-o'); ?>
            <div class="pm-panel-body">
                <?php if (!empty($workflow_blockers)): ?>
                <div class="alert alert-<?php echo !empty($workflow_blockers['is_clear']) ? 'success' : 'warning'; ?>" style="margin-bottom:15px;">
                    <strong><?php echo htmlspecialchars($workflow_blockers['headline']); ?></strong>
                    <?php echo htmlspecialchars($workflow_blockers['message']); ?>
                    <?php if (!empty($workflow_blockers['assigned_names'])): ?>
                        Assigned to: <?php echo htmlspecialchars(implode(', ', $workflow_blockers['assigned_names'])); ?>.
                    <?php endif; ?>
                    <?php if (empty($workflow_blockers['is_clear']) && !empty($workflow_blockers['pending_checkpoints'])): ?>
                        Blocking items:
                        <?php echo htmlspecialchars(implode('; ', array_map(function ($checkpoint) {
                            return $checkpoint['label'] . ' - ' . $checkpoint['detail'];
                        }, $workflow_blockers['pending_checkpoints']))); ?>.
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div class="alert alert-info" style="margin-bottom:15px;">
                    <?php echo (int) $lifecycle_validation['complete_count']; ?> of <?php echo (int) $lifecycle_validation['total_count']; ?> workflow checkpoints currently satisfy the stored record validation rules.
                </div>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Checkpoint</th>
                                <th>Status</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($lifecycle_validation['checkpoints'] as $checkpoint): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($checkpoint['label']); ?></strong></td>
                                <td>
                                    <span class="label label-<?php echo !empty($checkpoint['is_complete']) ? 'success' : 'default'; ?>">
                                        <?php echo !empty($checkpoint['is_complete']) ? 'Complete' : 'Pending'; ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($checkpoint['detail']); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>
            <?php endif; ?>

            <?php echo pr_panel_open('PR Documents', 'fa-paperclip'); ?>
            <div class="pm-panel-body">
                <?php if (!empty($step21_validation) && !empty($step21_validation['is_active']) && empty($step21_validation['is_complete'])): ?>
                <div class="alert alert-warning" style="margin-bottom:15px;">
                    <strong>Step 21 Document Requirement</strong><br>
                    <?php echo htmlspecialchars($step21_validation['detail']); ?><br>
                    <span style="font-size:12px;">
                        Suggested upload labels: <code>PhilGEPS Posting Proof</code>, <code>PhilGEPS Notice</code>, or <code>PhilGEPS Award Attachment</code>.
                        If unsure, keep the audience broad enough for the assigned workflow actors who need to validate the late-stage records.
                    </span>
                </div>
                <?php endif; ?>

                <?php if (!empty($can_upload_documents)): ?>
                <form id="pr-document-form" enctype="multipart/form-data" style="margin-bottom:15px;">
                    <div class="row">
                        <div class="col-md-5">
                            <div class="form-group">
                                <label>Document Label</label>
                                <input type="text" name="document_label" class="form-control" placeholder="<?php echo (!empty($step21_validation) && !empty($step21_validation['is_active']) && empty($step21_validation['is_complete'])) ? 'e.g. PhilGEPS Posting Proof' : 'e.g. Signed Abstract'; ?>">
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label>File</label>
                                <input type="file" name="pr_document" class="form-control" required>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>Audience</label>
                                <select name="role_codes[]" class="form-control" multiple size="4">
                                    <?php foreach (($document_role_options ?? []) as $role_code => $role_label): ?>
                                    <option value="<?php echo htmlspecialchars($role_code); ?>"><?php echo htmlspecialchars($role_label); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-default" id="btn-upload-document">
                        <i class="fa fa-upload"></i> Upload Document
                    </button>
                </form>
                <?php endif; ?>

                <?php if (empty($documents)): ?>
                    <p class="text-muted">No visible documents uploaded yet.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Label</th>
                                    <th>Audience</th>
                                    <th>Uploaded By</th>
                                    <th>Uploaded At</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($documents as $document): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($document->document_label ?: $document->file_name); ?></strong>
                                        <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($document->file_name); ?></div>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars(!empty($document->role_codes) ? implode(', ', array_map(function ($code) use ($document_role_options) { return $document_role_options[$code] ?? $code; }, $document->role_codes)) : 'Assigned workflow actors'); ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($document->uploader_name ?: 'System'); ?></td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($document->created_at)); ?></td>
                                    <td class="text-right">
                                        <a href="<?php echo admin_url('procurement_request/purchase_request/download_document/' . (int) $document->id); ?>" class="btn btn-default btn-sm">
                                            <i class="fa fa-download"></i> Download
                                        </a>
                                        <?php $can_edit_audience = is_admin() || !empty($is_bac) || (int) $document->uploaded_by_user_id === (int) $staff_id; ?>
                                        <?php if ($can_edit_audience): ?>
                                        <button type="button"
                                                class="btn btn-default btn-sm btn-toggle-document-label"
                                                data-document-id="<?php echo (int) $document->id; ?>"
                                                style="margin-left:4px;">
                                            <i class="fa fa-pencil"></i> Label
                                        </button>
                                        <button type="button"
                                                class="btn btn-info btn-sm btn-toggle-document-audience"
                                                data-document-id="<?php echo (int) $document->id; ?>"
                                                style="margin-left:4px;">
                                            <i class="fa fa-users"></i> Audience
                                        </button>
                                        <?php endif; ?>
                                        <?php
                                        $can_remove = (int) $document->uploaded_by_user_id === (int) $staff_id
                                            && !empty($current_step)
                                            && (int) $document->workflow_step_id === (int) $current_step->id;
                                        if ($can_remove || is_admin()):
                                        ?>
                                        <button type="button"
                                                class="btn btn-danger btn-sm btn-remove-document"
                                                data-document-id="<?php echo (int) $document->id; ?>"
                                                data-pr-id="<?php echo (int) $pr->id; ?>"
                                                data-label="<?php echo htmlspecialchars($document->document_label ?: $document->file_name); ?>"
                                                style="margin-left:4px;">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php if (!empty($can_edit_audience)): ?>
                                <tr id="document-label-row-<?php echo (int) $document->id; ?>" style="display:none;">
                                    <td colspan="5" style="background:#f9f9f9;">
                                        <form class="document-label-form" data-document-id="<?php echo (int) $document->id; ?>">
                                            <div class="row">
                                                <div class="col-md-9">
                                                    <div class="form-group" style="margin-bottom:8px;">
                                                        <label style="font-size:12px;">Update Document Label</label>
                                                        <input type="text"
                                                               name="document_label"
                                                               class="form-control"
                                                               value="<?php echo htmlspecialchars($document->document_label ?: $document->file_name); ?>"
                                                               placeholder="e.g. PhilGEPS Posting Proof">
                                                        <span class="help-block" style="margin-bottom:0;">
                                                            Use a clear label here if the document should satisfy Step 21 recognition.
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 text-right">
                                                    <div style="padding-top:24px;">
                                                        <button type="submit" class="btn btn-default btn-sm">
                                                            <i class="fa fa-save"></i> Save Label
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                                <tr id="document-audience-row-<?php echo (int) $document->id; ?>" style="display:none;">
                                    <td colspan="5" style="background:#f9f9f9;">
                                        <form class="document-audience-form" data-document-id="<?php echo (int) $document->id; ?>">
                                            <div class="row">
                                                <div class="col-md-9">
                                                    <div class="form-group" style="margin-bottom:8px;">
                                                        <label style="font-size:12px;">Update Audience</label>
                                                        <select name="role_codes[]" class="form-control" multiple size="4">
                                                            <?php foreach (($document_role_options ?? []) as $role_code => $role_label): ?>
                                                            <option value="<?php echo htmlspecialchars($role_code); ?>" <?php echo in_array($role_code, (array) ($document->role_codes ?? []), true) ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($role_label); ?>
                                                            </option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                        <span class="help-block" style="margin-bottom:0;">
                                                            Leave no role selected to fall back to <code>Assigned workflow actors</code>.
                                                        </span>
                                                    </div>
                                                </div>
                                                <div class="col-md-3 text-right">
                                                    <div style="padding-top:24px;">
                                                        <button type="submit" class="btn btn-info btn-sm">
                                                            <i class="fa fa-save"></i> Save Audience
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                                <?php endif; ?>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>

            <?php echo pr_panel_open('Printable Documents', 'fa-print'); ?>
            <div class="pm-panel-body">
                <?php if (empty($printable_documents)): ?>
                    <p class="text-muted">No printable documents are available for your role on this PR yet.</p>
                <?php else: ?>
                    <div class="row">
                        <?php foreach ($printable_documents as $printable_document): ?>
                        <div class="col-md-6" style="margin-bottom:12px;">
                            <a href="<?php echo $printable_document->url; ?>" target="_blank" class="btn btn-default btn-block">
                                <i class="fa fa-print"></i> <?php echo htmlspecialchars($printable_document->label); ?>
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-muted" style="font-size:11px;">
                        Document visibility is controlled by Purchase Settings print-access rules.
                    </div>
                <?php endif; ?>

                <?php if (!empty($printable_activity_log)): ?>
                <div class="table-responsive" style="margin-top:15px;">
                    <table class="table table-condensed table-striped">
                        <thead>
                            <tr>
                                <th colspan="3">Recent Printable Activity</th>
                            </tr>
                            <tr>
                                <th>User</th>
                                <th>Action</th>
                                <th>When</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($printable_activity_log as $entry): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($entry->actor_name ?: 'System'); ?></td>
                                <td><?php echo htmlspecialchars($entry->message); ?></td>
                                <td><?php echo date('M d, Y h:i A', strtotime($entry->created_at)); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>

            <?php if (!empty($signatory_review_documents)): ?>
            <?php echo pr_panel_open('Signatory Review', 'fa-pencil-square-o'); ?>
            <div class="pm-panel-body">
                <div class="alert alert-info" style="margin-bottom:15px;">
                    Preview the printable document first, then record your signature here when you are ready.
                </div>
                <div class="row">
                    <?php foreach ($signatory_review_documents as $review_document): ?>
                    <div class="col-md-6" style="margin-bottom:15px;">
                        <div style="border:1px solid #e4e8f0; border-radius:8px; padding:15px; background:#fafcff; min-height:220px;">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px;">
                                <div>
                                    <div style="font-size:16px; font-weight:600;">
                                        <?php echo htmlspecialchars($review_document['label'] ?? strtoupper($review_document['document_type'] ?? 'Document')); ?>
                                    </div>
                                    <div class="text-muted" style="font-size:12px; margin-top:2px;">
                                        Quick review access for assigned signatories.
                                    </div>
                                </div>
                                <?php if (!empty($review_document['current_signatory']['is_signed'])): ?>
                                    <span class="label label-success">You signed</span>
                                <?php elseif (!empty($review_document['can_sign'])): ?>
                                    <span class="label label-warning">Your signature is pending</span>
                                <?php else: ?>
                                    <span class="label label-default">Read only</span>
                                <?php endif; ?>
                            </div>

                            <?php if (!empty($review_document['current_signatory'])): ?>
                                <div style="margin-top:12px; font-size:13px;">
                                    <strong>Your role:</strong>
                                    <?php echo htmlspecialchars($review_document['current_signatory']['slot_label'] ?? 'Signatory'); ?>
                                    <?php if (!empty($review_document['current_signatory']['signed_at'])): ?>
                                        <div class="text-muted" style="margin-top:4px;">
                                            Signed on <?php echo date('M d, Y h:i A', strtotime($review_document['current_signatory']['signed_at'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($review_document['signatory_states'])): ?>
                                <div style="margin-top:12px;">
                                    <div style="font-size:12px; font-weight:600; margin-bottom:6px;">Signature Progress</div>
                                    <?php foreach ($review_document['signatory_states'] as $signatory): ?>
                                        <div style="display:flex; justify-content:space-between; gap:10px; font-size:12px; padding:5px 0; border-top:1px solid #eef2f7;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($signatory['slot_label'] ?? 'Signatory'); ?></strong>
                                                <div class="text-muted"><?php echo htmlspecialchars($signatory['name'] ?? 'To be assigned'); ?></div>
                                            </div>
                                            <div style="text-align:right;">
                                                <span class="label label-<?php echo !empty($signatory['is_signed']) ? 'success' : 'default'; ?>">
                                                    <?php echo !empty($signatory['is_signed']) ? 'Signed' : 'Pending'; ?>
                                                </span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>

                            <div style="margin-top:15px; display:flex; gap:8px; flex-wrap:wrap;">
                                <?php if (!empty($review_document['can_preview']) && !empty($review_document['preview_url'])): ?>
                                    <a href="<?php echo $review_document['preview_url']; ?>" target="_blank" class="btn btn-default btn-sm">
                                        <i class="fa fa-file-text-o"></i> Preview Printable
                                    </a>
                                <?php endif; ?>
                                <?php if (!empty($review_document['can_sign'])): ?>
                                    <button type="button"
                                            class="btn btn-primary btn-sm btn-sign-document"
                                            data-document-type="<?php echo htmlspecialchars($review_document['document_type'] ?? 'abstract'); ?>"
                                            data-pr-id="<?php echo (int) $pr->id; ?>">
                                        <i class="fa fa-pencil"></i>
                                        Sign As <?php echo htmlspecialchars($review_document['current_signatory']['slot_label'] ?? 'Signatory'); ?>
                                    </button>
                                <?php endif; ?>
                                <?php if (!empty($review_document['can_retract'])): ?>
                                    <button type="button"
                                            class="btn btn-danger btn-sm btn-retract-document"
                                            data-document-type="<?php echo htmlspecialchars($review_document['document_type'] ?? 'abstract'); ?>"
                                            data-pr-id="<?php echo (int) $pr->id; ?>">
                                        <i class="fa fa-undo"></i> Retract Signature
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>
            <?php endif; ?>

            <?php echo pr_panel_open('Activity Log &amp; Comments', 'fa-history'); ?>
            <div class="pm-panel-body">
                <?php if (!empty($can_comment)): ?>
                <div class="form-group">
                    <label style="font-size:14px; font-weight:600;"><i class="fa fa-comment-o"></i> Write a Comment</label>
                    <p style="font-size:13px; color:#555; margin-bottom:6px;">Your comment will be permanently recorded and visible to everyone involved in this request.</p>
                    <textarea id="activity-comment" class="form-control" rows="3" style="font-size:14px; line-height:1.5;" placeholder="Write your comment here..."></textarea>
                </div>
                <button class="btn btn-default btn-lg" id="btn-add-comment" style="margin-bottom:18px;">
                    <i class="fa fa-comment"></i> Post Comment
                </button>
                <?php endif; ?>

                <?php if (empty($activity_log)): ?>
                    <p class="text-muted" style="font-size:14px;">No activity recorded yet for this request.</p>
                <?php else: ?>
                <ul class="pm-timeline" style="max-height:480px; overflow-y:auto; padding-right:4px;">
                    <?php foreach ($activity_log as $entry): ?>
                    <li class="pm-timeline-item">
                        <div class="pm-timeline-dot pm-timeline-<?php echo $entry->entry_type === 'comment' ? 'primary' : ($entry->entry_type === 'return' ? 'warning' : 'success'); ?>"></div>
                        <div class="pm-timeline-content">
                            <strong style="font-size:14px;"><?php echo htmlspecialchars($entry->actor_name ?: 'System'); ?></strong>
                            <span class="label label-default" style="margin-left:6px; font-size:12px;"><?php echo htmlspecialchars(pr_format_activity_type($entry->entry_type)); ?></span>
                            <div style="font-size:12px; color:#555; margin-top:3px;"><i class="fa fa-clock-o"></i> <?php echo date('F d, Y, h:i A', strtotime($entry->created_at)); ?></div>
                            <div class="pm-timeline-callout"><?php echo nl2br(htmlspecialchars($entry->message)); ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>

            <?php if (!empty($method_stage_map)): ?>
            <div style="margin-bottom:12px; text-align:right;">
                <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#modal-process-flow-stages">
                    <i class="fa fa-sitemap"></i> View Process Flow Stages
                </button>
            </div>

            <!-- Process Flow Stages Modal -->
            <div class="modal fade" id="modal-process-flow-stages" tabindex="-1" role="dialog">
                <div class="modal-dialog modal-lg" role="document">
                    <div class="modal-content">
                        <div class="modal-header">
                            <button type="button" class="close" data-dismiss="modal">&times;</button>
                            <h4 class="modal-title"><i class="fa fa-sitemap"></i> Process Flow Stages</h4>
                        </div>
                        <div class="modal-body" style="padding:20px;">
                            <div class="pm-settings-stage-list">
                                <?php foreach ($method_stage_map as $idx => $stage): ?>
                                    <div class="pm-settings-stage-item" style="display:flex; align-items:flex-start; gap:12px; padding:10px 0; border-bottom:1px solid #f0f2f5;">
                                        <div style="min-width:28px; height:28px; border-radius:50%; background:#eef2f7; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; color:#555; flex-shrink:0;">
                                            <?php echo $idx + 1; ?>
                                        </div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($stage['stage_name']); ?></strong>
                                            <div class="text-muted" style="font-size:11px; margin-top:2px;">
                                                Role: <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $stage['assigned_role'] ?: 'system'))); ?>
                                                &nbsp;|&nbsp; Type: <?php echo htmlspecialchars(ucfirst($stage['stage_kind'])); ?>
                                                <?php if (!empty($stage['is_manual_status'])): ?>
                                                    &nbsp;|&nbsp; Manual-status step
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($workflow_routes) && !empty($is_bac) && false): ?>
            <?php echo pr_panel_open('Process Flow Routing', 'fa-exchange'); ?>
            <div class="pm-panel-body">
                <div class="alert alert-info" style="margin-bottom:12px;">
                    <?php echo htmlspecialchars($route_progress_message ?? 'Only the current route stage can move forward.'); ?>
                </div>
                <?php
                $has_route_actions = !empty($is_bac);
                if (!$has_route_actions) {
                    foreach ($workflow_routes as $workflow_route) {
                        if (in_array((int) $staff_id, array_map('intval', (array) ($workflow_route->assigned_staff_ids ?? [])), true)) {
                            $has_route_actions = true;
                            break;
                        }
                    }
                }
                ?>
                <?php if (!empty($is_bac)): ?>
                <div class="row" style="margin-bottom:12px;">
                    <div class="col-md-8">
                        <label style="font-size:12px;">Routing Preset</label>
                        <select id="select-workflow-preset" class="form-control">
                            <option value="">Select a preset</option>
                            <?php foreach (($workflow_presets ?? []) as $preset): ?>
                                <option value="<?php echo (int) $preset->id; ?>"><?php echo htmlspecialchars($preset->preset_name); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <span class="help-block">A preset fills the usual assignees for this process flow. You can still adjust each stage afterward.</span>
                    </div>
                    <div class="col-md-4" style="padding-top:24px;">
                        <button type="button" class="btn btn-default btn-block" id="btn-apply-workflow-preset">
                            <i class="fa fa-magic"></i> Apply Preset
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                <div class="table-responsive">
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Stage</th>
                                <th>Assigned To</th>
                                <th>Status</th>
                                <th>Remarks</th>
                                <?php if (!empty($has_route_actions)): ?><th></th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($workflow_routes as $route): ?>
                            <?php
                            $route_is_assigned = in_array((int) $staff_id, array_map('intval', (array) ($route->assigned_staff_ids ?? [])), true);
                            $route_can_manage = !empty($is_bac);
                            $route_can_progress = (!empty($route->is_unlocked) && (!empty($is_bac) || $route_is_assigned));
                            ?>
                            <tr>
                                <td style="min-width:190px;">
                                    <strong><?php echo htmlspecialchars($route->stage_name); ?></strong>
                                    <div class="text-muted" style="font-size:11px;">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $route->assigned_role ?: 'system'))); ?>
                                        <?php if (!empty($route->is_manual_status)): ?> | Manual status<?php endif; ?>
                                    </div>
                                    <?php if (!empty($route->target_summary) || !empty($route->resolution_source)): ?>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;">
                                            <?php if (!empty($route->target_summary)): ?>
                                                Org target: <?php echo htmlspecialchars($route->target_summary); ?>
                                            <?php else: ?>
                                                Org target: Default stage mapping
                                            <?php endif; ?>
                                            <?php if (!empty($route->target_capability)): ?>
                                                | Capability: <?php echo htmlspecialchars($route->target_capability); ?>
                                            <?php endif; ?>
                                            <?php if (!empty($route->resolution_mode)): ?>
                                                | Mode: <?php echo htmlspecialchars($route->resolution_mode); ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($route->resolution_source) || !empty($route->resolution_note)): ?>
                                            <div class="text-muted" style="font-size:11px; margin-top:2px;">
                                                Source: <?php echo htmlspecialchars($route->resolution_source ?: 'n/a'); ?>
                                                <?php if (!empty($route->resolution_note)): ?>
                                                    | <?php echo htmlspecialchars($route->resolution_note); ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <div style="margin-top:4px;">
                                        <?php if (!empty($route->is_current_route)): ?>
                                            <span class="label label-primary">Current Unlocked Stage</span>
                                        <?php elseif (!empty($route->is_terminal)): ?>
                                            <span class="label label-success">Completed</span>
                                        <?php else: ?>
                                            <span class="label label-default">Locked</span>
                                            <?php if (!empty($route->blocking_stage_name)): ?>
                                                <div class="text-muted" style="font-size:11px; margin-top:3px;">Blocked by: <?php echo htmlspecialchars($route->blocking_stage_name); ?></div>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td style="min-width:250px;">
                                    <?php if (!empty($is_bac)): ?>
                                        <select class="form-control workflow-assigned-staff" data-route-id="<?php echo (int) $route->id; ?>" multiple size="4">
                                            <?php foreach ($staff_directory as $staff_member): ?>
                                                <option value="<?php echo (int) $staff_member->staffid; ?>" <?php echo in_array((int) $staff_member->staffid, array_map('intval', (array) ($route->assigned_staff_ids ?? [])), true) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars(trim($staff_member->firstname . ' ' . $staff_member->lastname)); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;">You can assign multiple staff to the same stage.</div>
                                        <select class="form-control workflow-assigned-vendor" data-route-id="<?php echo (int) $route->id; ?>" style="margin-top:6px;">
                                            <option value="">No vendor assignee</option>
                                            <?php foreach ($vendor_options as $vendor_option): ?>
                                                <option value="<?php echo (int) $vendor_option->id; ?>" <?php echo (int) $route->assigned_vendor_id === (int) $vendor_option->id ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($vendor_option->company_name); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars($route->assigned_staff_names_text ?: $route->assigned_vendor_name ?: 'Unassigned'); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width:140px;">
                                    <?php if ($route_can_progress): ?>
                                        <select class="form-control workflow-status" data-route-id="<?php echo (int) $route->id; ?>">
                                            <?php foreach (['pending' => 'Pending', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'returned' => 'Returned', 'skipped' => 'Skipped'] as $status_value => $status_label): ?>
                                                <option value="<?php echo $status_value; ?>" <?php echo $route->status === $status_value ? 'selected' : ''; ?>><?php echo $status_label; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    <?php else: ?>
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $route->status))); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="min-width:200px;">
                                    <?php if ($route_can_progress): ?>
                                        <textarea class="form-control workflow-remarks" data-route-id="<?php echo (int) $route->id; ?>" rows="2"><?php echo htmlspecialchars($route->remarks ?? ''); ?></textarea>
                                    <?php else: ?>
                                        <?php echo nl2br(htmlspecialchars($route->remarks ?: '—')); ?>
                                    <?php endif; ?>
                                    <?php if (!empty($route->acted_by_name)): ?>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;">Updated by <?php echo htmlspecialchars($route->acted_by_name); ?><?php if (!empty($route->acted_at)): ?> on <?php echo date('M d, Y h:i A', strtotime($route->acted_at)); ?><?php endif; ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($route_can_manage || $route_can_progress): ?>
                                <td style="width:90px;">
                                    <button type="button" class="btn btn-info btn-sm btn-save-route" data-route-id="<?php echo (int) $route->id; ?>">Save</button>
                                </td>
                                <?php elseif (!empty($is_bac)): ?>
                                <td></td>
                                <?php endif; ?>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>
            <?php endif; ?>

            <!-- Signatories -->
            <div class="pm-signatories" style="margin-top:18px;">
                <div class="pm-signatory-box <?php echo $pr->is_submitted ? 'signed' : 'pending'; ?>">
                    <div class="pm-sig-role">Requested By</div>
                    <?php if ($requestor_signature): ?><div style="min-height:50px; margin-bottom:6px;"><img src="<?php echo htmlspecialchars($requestor_signature); ?>" alt="Signature" style="max-height:48px; max-width:160px;"></div><?php endif; ?>
                    <div class="pm-sig-name"><?php echo htmlspecialchars($pr->staff_name ?? '—'); ?></div>
                    <div class="pm-sig-position"><?php echo htmlspecialchars($pr->staff_position ?? ''); ?></div>
                    <?php if ($pr->submitted_at): ?>
                        <div class="pm-sig-date"><?php echo date('M d, Y', strtotime($pr->submitted_at)); ?></div>
                    <?php else: ?>
                        <div class="pm-sig-pending"><i class="fa fa-clock-o"></i> Awaiting Submission</div>
                    <?php endif; ?>
                </div>
                <div class="pm-signatory-box <?php echo $dept_head_event ? 'signed' : 'pending'; ?>">
                    <div class="pm-sig-role">Approved By</div>
                    <?php if ($dept_head_signature): ?><div style="min-height:50px; margin-bottom:6px;"><img src="<?php echo htmlspecialchars($dept_head_signature); ?>" alt="Signature" style="max-height:48px; max-width:160px;"></div><?php endif; ?>
                    <div class="pm-sig-name"><?php echo $dept_head_event ? htmlspecialchars($dept_head_event->staff_name) : 'Department Head'; ?></div>
                    <div class="pm-sig-position"><?php echo $dept_head_event ? htmlspecialchars($dept_head_event->staff_position ?? '') : ''; ?></div>
                    <?php if ($dept_head_event): ?>
                        <div class="pm-sig-date"><?php echo date('M d, Y', strtotime($dept_head_event->created_at)); ?></div>
                    <?php else: ?>
                        <div class="pm-sig-pending"><i class="fa fa-clock-o"></i> Awaiting Approval</div>
                    <?php endif; ?>
                </div>
                <div class="pm-signatory-box <?php echo $bac_event ? 'signed' : 'pending'; ?>">
                    <div class="pm-sig-role">BAC Secretariat</div>
                    <?php if ($bac_signature): ?><div style="min-height:50px; margin-bottom:6px;"><img src="<?php echo htmlspecialchars($bac_signature); ?>" alt="Signature" style="max-height:48px; max-width:160px;"></div><?php endif; ?>
                    <div class="pm-sig-name"><?php echo $bac_event ? htmlspecialchars($bac_event->staff_name) : 'BAC Secretariat'; ?></div>
                    <div class="pm-sig-position"><?php echo $bac_event ? htmlspecialchars($bac_event->staff_position ?? '') : ''; ?></div>
                    <?php if ($bac_event): ?>
                        <div class="pm-sig-date"><?php echo date('M d, Y', strtotime($bac_event->created_at)); ?></div>
                    <?php else: ?>
                        <div class="pm-sig-pending"><i class="fa fa-clock-o"></i> Pending BAC Review</div>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- .col-md-8 -->

        <!-- ── Sidebar ────────────────────────────────────── -->
        <div class="col-md-4">

            <!-- Actions Card -->
            <?php if ($can_submit || $can_act || $can_assign_num): ?>
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header"><i class="fa fa-hand-o-right"></i> What You Need To Do</div>
                <div class="pm-sidebar-card-body pm-action-group">

                    <?php if (!empty($attention_state['is_actionable'])): ?>
                    <div class="alert <?php echo !empty($attention_state['is_unread']) ? 'alert-danger' : 'alert-info'; ?>" style="margin-bottom:12px;">
                        <strong style="font-size:14px;"><?php echo !empty($attention_state['is_unread']) ? '<i class="fa fa-bell"></i> New — Not Yet Reviewed' : '<i class="fa fa-check-circle"></i> Already Reviewed'; ?></strong>
                        <div style="font-size:13px; margin-top:5px; line-height:1.5;">
                            <?php echo !empty($attention_state['is_unread'])
                                ? 'This request is marked as <strong>new</strong> in your review queue and is waiting for your attention.'
                                : 'You have already opened this request. You may still take action below if needed.'; ?>
                        </div>
                        <div style="margin-top:10px;">
                            <?php if (!empty($attention_state['can_mark_unread'])): ?>
                            <button type="button" class="btn btn-default btn-sm btn-toggle-attention" data-mode="unread">
                                <i class="fa fa-circle-o"></i> Mark as Not Yet Read
                            </button>
                            <?php elseif (!empty($attention_state['can_mark_read'])): ?>
                            <button type="button" class="btn btn-default btn-sm btn-toggle-attention" data-mode="read">
                                <i class="fa fa-check-circle-o"></i> Mark as Already Read
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_submit): ?>
                    <div class="pm-action-hint">
                        This request is still a <strong>draft</strong>. To move it forward, click the button below to send it to your Department Head for review and approval.
                    </div>
                    <button class="btn btn-success btn-lg btn-block" id="btn-submit-pr">
                        <i class="fa fa-paper-plane"></i> Submit to Department Head
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && $pr->current_stage == PR_STAGE_DEPT_HEAD): ?>
                    <div class="pm-action-hint">
                        This request needs your decision as <strong>Department Head</strong>. Review the details carefully, then choose one of the options below.
                    </div>
                    <button class="btn btn-success btn-lg btn-block btn-action" data-action="approved" style="margin-bottom:8px;">
                        <i class="fa fa-check"></i> Approve — Send to BAC Secretariat
                    </button>
                    <button class="btn btn-warning btn-lg btn-block btn-action" data-action="returned">
                        <i class="fa fa-undo"></i> Return to Requestor for Correction
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && $pr->current_stage == PR_STAGE_BAC_REVIEW && !$can_assign_num): ?>
                    <div class="pm-action-hint">
                        If this request needs correction, use the button below to send it back. You will be asked to choose who receives it and to leave a comment.
                    </div>
                    <button class="btn btn-warning btn-lg btn-block btn-action" data-action="returned">
                        <i class="fa fa-undo"></i> Return for Correction (choose recipient below)
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && !empty($current_step) && $current_step->step_code === 'vp_admin_or_admin'): ?>
                    <div class="pm-action-hint">
                        This step requires you to record the <strong>VP / OUP internal acknowledgment</strong> for the cheque-signing process.
                    </div>
                    <?php if (!empty($step23_validation['detail'])): ?>
                    <div class="alert <?php echo !empty($step23_validation['is_complete']) ? 'alert-success' : 'alert-info'; ?>" style="margin-bottom:10px; font-size:13px;">
                        <?php echo htmlspecialchars($step23_validation['detail']); ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($step21_validation) && empty($step21_validation['is_complete'])): ?>
                    <div class="alert alert-warning" style="margin-bottom:10px; font-size:13px;">
                        <strong>Step 21 must be completed first.</strong> <?php echo htmlspecialchars($step21_validation['detail']); ?>
                    </div>
                    <?php endif; ?>
                    <button class="btn btn-success btn-lg btn-block btn-action" data-action="approved" style="margin-bottom:8px;" <?php echo (!empty($step21_validation) && empty($step21_validation['is_complete'])) ? 'disabled' : ''; ?>>
                        <i class="fa fa-check"></i> Record VP / OUP Acknowledgment
                    </button>
                    <?php endif; ?>

                    <?php if (!empty($current_step) && $current_step->step_code === 'cashiers_office'): ?>
                    <div class="alert alert-info" style="font-size:13px; line-height:1.5;">
                        <strong><i class="fa fa-info-circle"></i> Notification Only</strong><br>
                        This step is for the Cashier's Office. It will complete automatically once Step 21 (Award) and all PhilGEPS document requirements are satisfied. No button to click here.
                    </div>
                    <?php endif; ?>

                    <?php if ($can_assign_num): ?>
                    <div class="pm-action-hint">
                        As <strong>BAC Secretariat</strong>, select the correct procurement method for this request, then assign the official PR Number.
                    </div>
                    <div class="form-group">
                        <label style="font-size:13px; font-weight:600;">Step 1 — Choose Procurement Method</label>
                        <select id="select-procurement-type" class="form-control" style="font-size:14px; height:40px;">
                            <?php foreach (($method_options ?? []) as $method_option): ?>
                                <option value="<?php echo htmlspecialchars($method_option['code']); ?>" <?php echo ($pr->procurement_type ?: 'svp') === $method_option['code'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($method_option['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="help-block" style="font-size:13px;">This determines which workflow steps will be followed for this Purchase Request.</span>
                    </div>
                    <button class="btn btn-info btn-lg btn-block" id="btn-save-flow" style="margin-bottom:12px;">
                        <i class="fa fa-save"></i> Save Procurement Method
                    </button>
                    <label style="font-size:13px; font-weight:600;">Step 2 — Assign the Official PR Number</label>
                    <p class="pm-action-hint">
                        <?php if ($pr_number_auto == '1'): ?>
                        The system will automatically generate the next available PR number. Just click the button below.
                        <?php else: ?>
                        Type the official PR number below (e.g. PR-2026-00001), then click the button to confirm.
                        <?php endif; ?>
                    </p>
                    <?php if ($pr_number_auto != '1'): ?>
                    <div class="form-group">
                        <input type="text" id="input-pr-number" class="form-control" style="font-size:15px; height:42px;"
                               placeholder="e.g. PR-2026-00001"
                               value="<?php echo htmlspecialchars($pr->pr_number ?? ''); ?>">
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info" style="margin-bottom:10px;">
                        <strong>Auto-numbering is enabled.</strong> Once BAC Secretariat confirms the flow and clicks the button below, the system will assign the next available PR number automatically.
                    </div>
                    <?php endif; ?>
                    <button class="btn btn-success btn-lg btn-block" id="btn-assign-number">
                        <i class="fa fa-hashtag"></i> <?php echo $pr_number_auto == '1' ? 'Auto-Assign PR Number &amp; Confirm' : 'Confirm PR Number &amp; Complete'; ?>
                    </button>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Return / Remark card (shown on demand) -->
            <div class="pm-sidebar-card" id="remark-card" style="margin-top:12px; display:none;">
                <div class="pm-sidebar-card-header"><i class="fa fa-comment"></i> Add a Comment (Optional)</div>
                <div class="pm-sidebar-card-body">
                    <?php $return_stages = pr_get_return_stages($pr->current_stage); ?>
                    <?php if (!empty($return_stages)): ?>
                    <div class="form-group" id="return-stage-group" style="display:none;">
                        <label style="font-size:14px; font-weight:600;">Send Back To</label>
                        <select id="select-return-stage" class="form-control" style="font-size:14px; height:40px;">
                            <?php foreach ($return_stages as $sid => $slabel): ?>
                                <option value="<?php echo $sid; ?>"><?php echo htmlspecialchars($slabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label style="font-size:14px; font-weight:600;">Your Comment <span style="font-weight:400; color:#777;">(optional)</span></label>
                        <textarea id="action-comment" class="form-control" rows="3" style="font-size:14px; line-height:1.5;"
                                  placeholder="Write your reason or remarks here..."></textarea>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button class="btn btn-default btn-lg" id="btn-cancel-action" style="flex:0 0 auto;"><i class="fa fa-times"></i> Cancel</button>
                        <button class="btn btn-primary btn-lg" id="btn-confirm-action" style="flex:1;"><i class="fa fa-check"></i> Confirm</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($attention_notification_log)): ?>
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header"><i class="fa fa-bell"></i> Recent Attention Notifications</div>
                <div class="pm-sidebar-card-body" style="max-height:280px; overflow-y:auto;">
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Latest bell notifications sent while this PR moved between workflow steps.
                    </p>
                    <div class="table-responsive">
                        <table class="table table-condensed" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Message</th>
                                    <th>When</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attention_notification_log as $entry): ?>
                                <tr>
                                    <td>
                                        <?php echo htmlspecialchars($entry['target_name'] ?: 'Unknown User'); ?>
                                        <?php if (!empty($entry['is_unread'])): ?>
                                        <br><span class="label label-danger">Unread</span>
                                        <?php else: ?>
                                        <br><span class="label label-default">Read</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php echo htmlspecialchars($entry['message'] ?: 'Notification sent.'); ?>
                                        <?php if (!empty($entry['stage_label'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($entry['stage_label']); ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('M d, Y h:i A', strtotime($entry['date'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (!empty($is_bac) && $pr->current_stage >= PR_STAGE_BAC_REVIEW): ?>
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header" style="display:flex; align-items:center; justify-content:space-between;">
                    <span><i class="fa fa-random"></i> Workflow Workspace</span>
                    <a href="#workflow-workspace-collapse" data-toggle="collapse" aria-expanded="false" aria-controls="workflow-workspace-collapse" class="btn btn-default btn-xs">
                        <i class="fa fa-chevron-down"></i>
                    </a>
                </div>
                <div class="pm-sidebar-card-body collapse" id="workflow-workspace-collapse">
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Continue downstream processing for the selected procurement flow through RFQ, quotations, and purchase order preparation.
                    </p>
                    <div class="pm-workflow-quicklinks">
                        <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . (int) $pr->id); ?>" class="btn btn-default btn-sm btn-block">RFQ Workspace</a>
                        <a href="<?php echo admin_url('procurement_request/workflow/quotations/' . (int) $pr->id); ?>" class="btn btn-default btn-sm btn-block">Vendor Quotations</a>
                        <a href="<?php echo admin_url('procurement_request/workflow/purchase_order/' . (int) $pr->id); ?>" class="btn btn-default btn-sm btn-block">Purchase Order</a>
                        <a href="<?php echo admin_url('procurement_request/purchase_request/diagnostics/' . (int) $pr->id); ?>" class="btn btn-info btn-sm btn-block">PR Diagnostics</a>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Stage Progress -->
            <?php echo pr_panel_open('Workflow Progress', 'fa-tasks'); ?>
            <div class="pm-panel-body" style="padding:12px; max-height:500px; overflow-y:auto;">
                <?php if (!empty($workflow_steps)): ?>
                    <?php $workflow_cursor = !empty($pr->created_at) ? $pr->created_at : date('Y-m-d H:i:s'); ?>
                    <?php $workflow_step_num = 1; ?>
                    <?php foreach ($workflow_steps as $workflow_step): ?>
                    <?php
                        $is_done    = in_array($workflow_step->status, ['completed', 'skipped'], true);
                        $is_current = $workflow_step->status === 'current';
                        $is_returned = $workflow_step->status === 'returned';

                        if ($is_done && !empty($workflow_step->completed_at)) {
                            $timing_text = 'Completed: ' . pr_tracker_datetime($workflow_step->completed_at);
                            $workflow_cursor = $workflow_step->completed_at;
                        } elseif ($is_current) {
                            $active_from = !empty($workflow_step->activated_at) ? $workflow_step->activated_at : $workflow_cursor;
                            $timing_text = 'Active since: ' . pr_tracker_datetime($active_from);
                        } elseif ($is_returned) {
                            $active_from = !empty($workflow_step->activated_at) ? $workflow_step->activated_at : $workflow_cursor;
                            $timing_text = 'Was returned at this step';
                        } else {
                            $timing_text = 'Not yet reached';
                        }
                    ?>
                    <div class="pm-tracker-step <?php echo $is_current ? 'active' : ($is_done ? 'done' : 'pending-step'); ?>">
                        <div class="pm-tracker-dot"></div>
                        <div class="pm-tracker-label" style="flex:1;">
                            <span>
                                <span style="font-size:11px; font-weight:400; color:#888; margin-right:4px;">Step <?php echo $workflow_step_num; ?></span>
                                <?php echo htmlspecialchars($workflow_step->step_label); ?>
                                <?php if ($is_current): ?>
                                    <span class="label label-warning" style="font-size:11px; margin-left:4px; vertical-align:middle;">&#9654; Current</span>
                                <?php endif; ?>
                            </span>
                            <small style="display:block; color:#666; margin-top:3px;">
                                <i class="fa fa-user-o"></i>
                                <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $workflow_step->role_required ?: 'System'))); ?>
                                <?php if (!empty($workflow_step->assigned_user_names)): ?>
                                    &mdash; <?php echo htmlspecialchars(implode(', ', $workflow_step->assigned_user_names)); ?>
                                <?php endif; ?>
                            </small>
                            <?php if ($is_done): ?>
                                <small class="text-success" style="display:block; margin-top:2px;"><i class="fa fa-check-circle"></i> <?php echo $workflow_step->status === 'skipped' ? 'Skipped (not required)' : 'Done'; ?> &mdash; <?php echo htmlspecialchars($timing_text); ?></small>
                            <?php elseif ($is_current): ?>
                                <small class="text-warning" style="display:block; margin-top:2px; font-weight:600;"><i class="fa fa-clock-o"></i> <?php echo htmlspecialchars($timing_text); ?></small>
                            <?php elseif ($is_returned): ?>
                                <small class="text-danger" style="display:block; margin-top:2px;"><i class="fa fa-undo"></i> Returned</small>
                            <?php else: ?>
                                <small class="text-muted" style="display:block; margin-top:2px;"><i class="fa fa-clock-o"></i> Waiting</small>
                            <?php endif; ?>
                            <?php if (!empty($workflow_step->deadline_at) && in_array($workflow_step->deadline_status, ['on_track', 'warning', 'overdue'], true)): ?>
                                <small class="text-<?php echo $workflow_step->deadline_status === 'overdue' ? 'danger' : ($workflow_step->deadline_status === 'warning' ? 'warning' : 'info'); ?>" style="display:block; margin-top:2px;">
                                    <i class="fa fa-calendar"></i> Deadline: <?php echo date('M d, Y', strtotime($workflow_step->deadline_at)); ?>
                                    &mdash; <?php echo htmlspecialchars($workflow_step->deadline_message); ?>
                                </small>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php $workflow_step_num++; endforeach; ?>
                <?php else: ?>
                    <?php $fallback_step_num = 1; foreach (pr_get_stages() as $stage_id => $info): ?>
                    <div class="pm-tracker-step <?php
                        echo ($pr->current_stage == $stage_id) ? 'active'
                            : (($pr->current_stage > $stage_id) ? 'done' : 'pending-step');
                    ?>">
                        <div class="pm-tracker-dot"></div>
                        <div class="pm-tracker-label">
                            <span>
                                <span style="font-size:11px; font-weight:400; color:#888; margin-right:4px;">Step <?php echo $fallback_step_num; ?></span>
                                <?php echo htmlspecialchars($info['label']); ?>
                            </span>
                        </div>
                    </div>
                    <?php $fallback_step_num++; endforeach; ?>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>

            <!-- Approval History -->
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header" style="display:flex; align-items:center; justify-content:space-between;">
                    <span><i class="fa fa-history"></i> Approval History</span>
                    <a href="#approval-history-collapse" data-toggle="collapse" aria-expanded="false" aria-controls="approval-history-collapse" class="btn btn-default btn-xs">
                        <i class="fa fa-chevron-down"></i>
                    </a>
                </div>
                <div class="pm-sidebar-card-body collapse" id="approval-history-collapse" style="padding:12px; max-height:360px; overflow-y:auto;">
                    <?php if (empty($history)): ?>
                        <p class="text-muted" style="font-size:13px;">No approval actions recorded yet.</p>
                    <?php else: ?>
                    <ul class="pm-timeline">
                        <?php foreach ($history as $h): ?>
                        <li class="pm-timeline-item">
                            <div class="pm-timeline-dot pm-timeline-<?php echo pr_action_badge($h->action); ?>"></div>
                            <div class="pm-timeline-content">
                                <strong style="font-size:14px;"><?php echo htmlspecialchars($h->staff_name ?? 'System'); ?></strong>
                                <span class="label label-<?php echo pr_action_badge($h->action); ?>" style="margin-left:6px; font-size:12px;">
                                    <?php echo htmlspecialchars(ucfirst($h->action)); ?>
                                </span>
                                <div style="font-size:12px; color:#555; margin-top:4px;">
                                    <?php echo pr_stage_role_label($h->stage); ?>
                                    &mdash; <?php echo date('F d, Y, h:i A', strtotime($h->created_at)); ?>
                                </div>
                                <?php if ($h->comment): ?>
                                <div class="pm-timeline-callout"><?php echo htmlspecialchars($h->comment); ?></div>
                                <?php endif; ?>
                            </div>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- .col-md-4 -->

    </div><!-- .row -->

</div><!-- .content -->
</div><!-- #wrapper -->

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf_name  = '<?php echo $this->security->get_csrf_token_name(); ?>';
    var csrf_token = '<?php echo $this->security->get_csrf_hash(); ?>';
    var prId       = <?php echo (int)$pr->id; ?>;
    var pendingAction = null;

    function postAction(url, body, cb) {
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: csrf_name + '=' + csrf_token + (body ? '&' + body : '')
        }).then(function (r) { return r.json(); }).then(cb);
    }

    function postForm(url, formData, cb) {
        formData.append(csrf_name, csrf_token);
        fetch(url, {
            method: 'POST',
            body: formData
        }).then(function (r) { return r.json(); }).then(cb);
    }

    function getSelectedValues(selectEl) {
        if (!selectEl) return [];
        return Array.prototype.slice.call(selectEl.options || [])
            .filter(function (option) { return option.selected && option.value !== ''; })
            .map(function (option) { return option.value; });
    }

    // Submit
    var btnSubmit = document.getElementById('btn-submit-pr');
    if (btnSubmit) {
        btnSubmit.addEventListener('click', function () {
            if (!confirm('Submit this Purchase Request to your Department Head?')) return;
            btnSubmit.disabled = true;
            postAction('<?php echo admin_url('procurement_request/purchase_request/submit/'); ?>' + prId, '', function (res) {
                btnSubmit.disabled = false;
                if (res.success) location.reload(); else alert(res.message || 'Submit failed.');
            });
        });
    }

    // Approve / Return buttons
    document.querySelectorAll('.btn-action').forEach(function (btn) {
        btn.addEventListener('click', function () {
            pendingAction = this.dataset.action;
            var card = document.getElementById('remark-card');
            var grp  = document.getElementById('return-stage-group');
            card.style.display = 'block';
            if (grp) grp.style.display = pendingAction === 'returned' ? 'block' : 'none';
        });
    });

    var btnCancel = document.getElementById('btn-cancel-action');
    if (btnCancel) btnCancel.addEventListener('click', function () {
        document.getElementById('remark-card').style.display = 'none';
        pendingAction = null;
    });

    var btnConfirm = document.getElementById('btn-confirm-action');
    if (btnConfirm) btnConfirm.addEventListener('click', function () {
        if (!pendingAction) return;
        var returnStage = document.getElementById('select-return-stage')
                            ? document.getElementById('select-return-stage').value : '';
        var comment     = document.getElementById('action-comment').value;
        if (pendingAction === 'returned' && !returnStage) { alert('Select return stage.'); return; }
        if (pendingAction === 'returned' && comment.trim().length < 10) { alert('Return reason must be at least 10 characters long.'); return; }
        btnConfirm.disabled = true;
        postAction(
            '<?php echo admin_url('procurement_request/purchase_request/process_action/'); ?>' + prId,
            'action=' + encodeURIComponent(pendingAction)
            + '&return_to_stage=' + encodeURIComponent(returnStage)
            + '&comment=' + encodeURIComponent(comment),
            function (res) {
                btnConfirm.disabled = false;
                if (res.success) location.reload(); else alert(res.message || 'Action failed.');
            }
        );
    });

    // Assign PR Number
    var btnAssign = document.getElementById('btn-assign-number');
    if (btnAssign) {
        btnAssign.addEventListener('click', function () {
            var prNumInput = document.getElementById('input-pr-number');
            var prNum = prNumInput ? prNumInput.value.trim() : '';
            if (!confirm('Assign PR Number "' + (prNum || 'AUTO-GENERATED') + '" and complete this request?')) return;
            btnAssign.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/assign_pr_number/'); ?>' + prId,
                'pr_number=' + encodeURIComponent(prNum),
                function (res) {
                    btnAssign.disabled = false;
                    if (res.success) location.reload(); else alert(res.message || 'Failed to assign PR number.');
                }
            );
        });
    }

    var btnSaveFlow = document.getElementById('btn-save-flow');
    if (btnSaveFlow) {
        btnSaveFlow.addEventListener('click', function () {
            var flow = document.getElementById('select-procurement-type').value;
            btnSaveFlow.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/set_procurement_type/'); ?>' + prId,
                'procurement_type=' + encodeURIComponent(flow),
                function (res) {
                    btnSaveFlow.disabled = false;
                    if (res.success) location.reload(); else alert(res.message || 'Failed to save process flow.');
                }
            );
        });
    }

    var btnSyncRequestorAssignment = document.getElementById('btn-sync-requestor-assignment');
    if (btnSyncRequestorAssignment) {
        btnSyncRequestorAssignment.addEventListener('click', function () {
            if (!confirm('Update unfinished workflow routing to your current assignment? Completed steps and manual overrides will stay unchanged.')) {
                return;
            }
            btnSyncRequestorAssignment.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/sync_requestor_assignment/'); ?>' + prId,
                '',
                function (res) {
                    btnSyncRequestorAssignment.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to update workflow to your new assignment.');
                    }
                }
            );
        });
    }

    var btnIgnoreRequestorAssignmentSync = document.getElementById('btn-ignore-requestor-assignment-sync');
    if (btnIgnoreRequestorAssignmentSync) {
        btnIgnoreRequestorAssignmentSync.addEventListener('click', function () {
            if (!confirm('Ignore this assignment transfer notice for the current new assignment? You can still update the workflow later if needed.')) {
                return;
            }
            btnIgnoreRequestorAssignmentSync.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/ignore_requestor_assignment_sync/'); ?>' + prId,
                '',
                function (res) {
                    btnIgnoreRequestorAssignmentSync.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to ignore the assignment transfer notice.');
                    }
                }
            );
        });
    }

    var btnApplyPreset = document.getElementById('btn-apply-workflow-preset');
    if (btnApplyPreset) {
        btnApplyPreset.addEventListener('click', function () {
            var preset = document.getElementById('select-workflow-preset').value;
            if (!preset) {
                alert('Select a routing preset first.');
                return;
            }
            if (!confirm('Apply this routing preset to the process flow stages?')) return;
            btnApplyPreset.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/apply_workflow_preset/'); ?>' + prId,
                'preset_id=' + encodeURIComponent(preset),
                function (res) {
                    btnApplyPreset.disabled = false;
                    if (res.success) location.reload(); else alert(res.message || 'Failed to apply routing preset.');
                }
            );
        });
    }

    document.querySelectorAll('.btn-save-route').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var routeId = this.dataset.routeId;
            var staff = document.querySelector('.workflow-assigned-staff[data-route-id="' + routeId + '"]');
            var vendor = document.querySelector('.workflow-assigned-vendor[data-route-id="' + routeId + '"]');
            var status = document.querySelector('.workflow-status[data-route-id="' + routeId + '"]');
            var remarks = document.querySelector('.workflow-remarks[data-route-id="' + routeId + '"]');
            btn.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/update_workflow_route/'); ?>' + prId + '/' + routeId,
                'assigned_staff_ids=' + encodeURIComponent(getSelectedValues(staff).join(','))
                + '&assigned_vendor_id=' + encodeURIComponent(vendor ? vendor.value : '')
                + '&status=' + encodeURIComponent(status ? status.value : 'pending')
                + '&remarks=' + encodeURIComponent(remarks ? remarks.value : ''),
                function (res) {
                    btn.disabled = false;
                    if (res.success) location.reload(); else alert(res.message || 'Failed to update workflow route.');
                }
            );
        });
    });

    document.querySelectorAll('.btn-toggle-document-audience').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var documentId = this.dataset.documentId;
            var row = document.getElementById('document-audience-row-' + documentId);
            if (!row) return;
            row.style.display = row.style.display === 'none' ? '' : 'none';
        });
    });

    document.querySelectorAll('.btn-toggle-document-label').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var documentId = this.dataset.documentId;
            var row = document.getElementById('document-label-row-' + documentId);
            if (!row) return;
            row.style.display = row.style.display === 'none' ? '' : 'none';
        });
    });

    document.querySelectorAll('.document-label-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var documentId = this.dataset.documentId;
            var input = this.querySelector('input[name="document_label"]');
            var submitButton = this.querySelector('button[type="submit"]');
            if (!documentId || !input || !submitButton) return;

            submitButton.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/update_document_label/'); ?>' + prId + '/' + documentId,
                'document_label=' + encodeURIComponent(input.value.trim()),
                function (res) {
                    submitButton.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to update document label.');
                    }
                }
            );
        });
    });

    document.querySelectorAll('.document-audience-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var documentId = this.dataset.documentId;
            var select = this.querySelector('select[name="role_codes[]"]');
            var submitButton = this.querySelector('button[type="submit"]');
            if (!documentId || !select || !submitButton) return;

            submitButton.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/update_document_audience/'); ?>' + prId + '/' + documentId,
                'role_codes=' + encodeURIComponent(getSelectedValues(select).join(',')),
                function (res) {
                    submitButton.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to update document audience.');
                    }
                }
            );
        });
    });

    var btnAddComment = document.getElementById('btn-add-comment');
    if (btnAddComment) {
        btnAddComment.addEventListener('click', function () {
            var textarea = document.getElementById('activity-comment');
            var message = textarea.value.trim();
            if (message.length < 5) {
                alert('Comment must be at least 5 characters long.');
                return;
            }
            btnAddComment.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/add_comment/'); ?>' + prId,
                'message=' + encodeURIComponent(message),
                function (res) {
                    btnAddComment.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to add comment.');
                    }
                }
            );
        });
    }

    var documentForm = document.getElementById('pr-document-form');
    if (documentForm) {
        documentForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var button = document.getElementById('btn-upload-document');
            var formData = new FormData(documentForm);
            button.disabled = true;
            postForm(
                '<?php echo admin_url('procurement_request/purchase_request/upload_document/'); ?>' + prId,
                formData,
                function (res) {
                    button.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Failed to upload document.');
                    }
                }
            );
        });
    }

    document.querySelectorAll('.btn-sign-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            if (!confirm('Record your signature for this ' + documentType.toUpperCase() + ' document?')) {
                return;
            }
            self.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/sign_document/'); ?>' + prId + '/' + documentType,
                '',
                function (res) {
                    self.disabled = false;
                    if (res.success) {
                        alert(res.message || 'Signature recorded.');
                        location.reload();
                    } else {
                        alert(res.message || 'Unable to record your signature right now.');
                    }
                }
            );
        });
    });

    document.querySelectorAll('.btn-retract-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            if (!confirm('Retract your signature for this ' + documentType.toUpperCase() + ' document?')) {
                return;
            }
            self.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/retract_document_signature/'); ?>' + prId + '/' + documentType,
                '',
                function (res) {
                    self.disabled = false;
                    if (res.success) {
                        alert(res.message || 'Signature retracted.');
                        location.reload();
                    } else {
                        alert(res.message || 'Unable to retract your signature right now.');
                    }
                }
            );
        });
    });

    document.querySelectorAll('.btn-remove-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var docId = this.dataset.documentId;
            var docPrId = this.dataset.prId;
            var label = this.dataset.label;
            if (!confirm('Remove "' + label + '"? This cannot be undone.')) {
                return;
            }
            var self = this;
            self.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/delete_document/'); ?>' + docPrId + '/' + docId,
                '',
                function (res) {
                    self.disabled = false;
                    if (res.success) {
                        location.reload();
                    } else {
                        alert(res.message || 'Could not remove document.');
                    }
                }
            );
        });
    });

    document.querySelectorAll('.btn-toggle-attention').forEach(function (button) {
        button.addEventListener('click', function () {
            var mode = this.getAttribute('data-mode');
            var self = this;
            self.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/'); ?>' + (mode === 'read' ? 'mark_read/' : 'mark_unread/') + prId,
                '',
                function (res) {
                    self.disabled = false;
                    if (res.success) {
                        if (mode === 'unread') {
                            window.location.href = '<?php echo admin_url('procurement_request/purchase_request/pending_approvals'); ?>';
                        } else {
                            location.reload();
                        }
                    } else {
                        alert(res.message || 'Unable to update review state right now.');
                    }
                }
            );
        });
    });
});
</script>

<?php init_tail(); ?>
