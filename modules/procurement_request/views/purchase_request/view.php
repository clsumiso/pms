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
$requestor_card_staff_id = !empty($pr->submitted_by_staff_id) ? (int) $pr->submitted_by_staff_id : (int) ($pr->staff_id ?? 0);
$requestor_signature = pr_get_staff_signature_url($requestor_card_staff_id);
$requestor_signed_on_behalf = !empty($pr->submitted_by_staff_id)
    && !empty($pr->submitted_on_behalf_of_staff_id)
    && (int) $pr->submitted_by_staff_id !== (int) $pr->submitted_on_behalf_of_staff_id;
$requestor_card_name = $requestor_signed_on_behalf
    ? strtoupper((string) get_staff_full_name((int) $pr->submitted_by_staff_id))
    : strtoupper((string) ($pr->staff_name ?? '—'));
$requestor_card_note = $requestor_signed_on_behalf
    ? ('On behalf of ' . ($pr->staff_name ?? 'the original requestor'))
    : '';
$dept_head_signature = $dept_head_event ? pr_get_staff_signature_url((int) $dept_head_event->staff_id) : '';
$bac_signature       = $bac_event ? pr_get_staff_signature_url((int) $bac_event->staff_id) : '';
$signatory_cards = [
    [
        'signed' => !empty($pr->submitted_at),
        'signed_at' => !empty($pr->submitted_at) ? $pr->submitted_at : null,
        'name' => $requestor_card_name,
        'role' => 'End User / Requestor',
        'dept' => (string) ($pr->department_name ?? '—'),
        'staff_id' => $requestor_card_staff_id,
        'signature_url' => $requestor_signature,
        'note' => $requestor_card_note,
    ],
    [
        'signed' => !empty($dept_head_event),
        'signed_at' => !empty($dept_head_event->created_at) ? $dept_head_event->created_at : null,
        'name' => !empty($dept_head_event->staff_name) ? strtoupper((string) $dept_head_event->staff_name) : 'DEPARTMENT HEAD',
        'role' => 'Department Head',
        'dept' => (string) ($pr->department_name ?? '—'),
        'staff_id' => !empty($dept_head_event->staff_id) ? (int) $dept_head_event->staff_id : 0,
        'signature_url' => $dept_head_signature,
    ],
    [
        'signed' => !empty($bac_event),
        'signed_at' => !empty($bac_event->created_at) ? $bac_event->created_at : null,
        'name' => !empty($bac_event->staff_name) ? strtoupper((string) $bac_event->staff_name) : 'BAC SECRETARIAT',
        'role' => 'BAC Secretariat',
        'dept' => 'Bids & Awards Committee',
        'staff_id' => !empty($bac_event->staff_id) ? (int) $bac_event->staff_id : 0,
        'signature_url' => $bac_signature,
    ],
];
$approval_progress_steps = [];
$approval_progress_current_label = !empty($current_step->step_label)
    ? (string) $current_step->step_label
    : pr_get_stage_label((int) ($pr->current_stage ?? 0));
$approval_progress_initial_visible = 3;
$approval_progress_total_steps = 0;
$approval_progress_current_index = -1;
$approval_progress_initial_visible_indexes = [];
$current_step_assigned_names = !empty($current_step->assigned_user_names)
    ? array_values(array_filter((array) $current_step->assigned_user_names))
    : [];
$is_current_step_assigned_to_viewer = !empty($current_step->assigned_user_ids)
    ? in_array((int) $staff_id, array_map('intval', (array) $current_step->assigned_user_ids), true)
    : false;
$saved_procurement_mode_id = (int) ($pr->final_mode_of_procurement_id ?? 0);
$has_saved_procurement_mode = $saved_procurement_mode_id > 0 && !empty($pr->procurement_mode_finalized_at);
$effective_procurement_mode_id = (int) (($pr->final_mode_of_procurement_id ?? 0) ?: ($pr->mode_of_procurement_id ?? 0));
$selected_procurement_mode = null;
foreach (($procurement_modes ?? []) as $procurement_mode_option) {
    if ((int) ($procurement_mode_option['id'] ?? 0) === $effective_procurement_mode_id) {
        $selected_procurement_mode = $procurement_mode_option;
        break;
    }
}

if (!empty($workflow_steps)) {
    foreach ($workflow_steps as $workflow_index => $workflow_step) {
        if ((string) ($workflow_step->step_code ?? '') === 'internal_audit') {
            continue;
        }

        $raw_status = (string) ($workflow_step->status ?? 'pending');
        $state = 'locked';

        if (!empty($workflow_step->is_warning_state)) {
            $state = 'warning';
        } elseif (in_array($raw_status, ['completed', 'current', 'returned', 'skipped', 'rejected'], true)) {
            $state = $raw_status;
        } elseif ($raw_status === 'in_progress') {
            $state = 'current';
        }

        if (
            $approval_progress_current_index < 0
            && (
                $state === 'current'
                || $state === 'warning'
                || (!empty($current_step) && (int) ($current_step->id ?? 0) > 0 && (int) ($workflow_step->id ?? 0) === (int) ($current_step->id ?? 0))
            )
        ) {
            $approval_progress_current_index = (int) $workflow_index;
        }

        $approval_progress_steps[] = [
            'title' => (string) ($workflow_step->step_label ?? 'Workflow Step'),
            'state' => $state,
        ];
    }
} else {
    foreach (pr_get_stages() as $stage_id => $info) {
        $approval_progress_steps[] = [
            'title' => (string) ($info['label'] ?? 'Stage'),
            'state' => ((int) $pr->current_stage === (int) $stage_id)
                ? 'current'
                : (((int) $pr->current_stage > (int) $stage_id) ? 'completed' : 'locked'),
        ];
    }
}
$approval_progress_total_steps = count($approval_progress_steps);
if ($approval_progress_total_steps > 0) {
    if ($approval_progress_current_index < 0) {
        $approval_progress_current_index = 0;
    }
    $approval_progress_initial_visible_indexes = range(
        $approval_progress_current_index,
        min($approval_progress_total_steps - 1, $approval_progress_current_index + ($approval_progress_initial_visible - 1))
    );
}
?>
<div id="wrapper">
<div class="content procurement-pr-view">

    <style>
        .pr-approval-progress-header {
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:12px;
            flex-wrap:wrap;
        }
        .pr-approval-progress-header-actions {
            display:flex;
            align-items:center;
            gap:8px;
            flex-wrap:wrap;
        }
        .pr-approval-progress-summary {
            display:flex;
            align-items:flex-start;
            justify-content:space-between;
            gap:12px;
            flex-wrap:wrap;
            margin-bottom:14px;
        }
        .pr-approval-progress-current-callout {
            width:100%;
            background:#fff7cc;
            border:1px solid #f0d76a;
            color:#7a5a00;
            border-radius:8px;
            padding:10px 14px;
            font-size:13px;
            font-weight:700;
            text-transform:uppercase;
            letter-spacing:.02em;
        }
        .pr-approval-progress-current-callout i {
            color:#d4a300;
            margin-right:6px;
        }
        .pr-approval-progress-summary-meta {
            font-size:12px;
            color:#6b7280;
        }
        .pr-approval-progress-summary-meta strong {
            color:#1f2937;
        }
        .pr-approval-progress-list .pm-checkout-step {
            min-width:0;
        }
        .pr-approval-progress-list .pm-checkout-label {
            white-space:nowrap;
            overflow:hidden;
            text-overflow:ellipsis;
            max-width:100%;
        }
        .pr-approval-progress-list .pm-checkout-dot {
            white-space:nowrap;
        }
        .pr-approval-progress-list .pr-stage-hidden {
            display:none;
        }
        .pr-approval-progress-list .pm-checkout-step.state-warning .pm-checkout-dot {
            background:#f0ad4e;
            color:#fff;
            border-color:#ec971f;
        }
        .pr-approval-progress-list .pm-checkout-step.state-warning .pm-checkout-label {
            color:#8a6d3b;
            font-weight:700;
        }
        .pr-approval-progress-list .pm-checkout-step.state-returned .pm-checkout-dot,
        .pr-approval-progress-list .pm-checkout-step.state-rejected .pm-checkout-dot {
            background:#ff5d5d;
            color:#fff;
            border-color:#ff5d5d;
        }
        .pr-approval-progress-list .pm-checkout-step.state-returned .pm-checkout-label,
        .pr-approval-progress-list .pm-checkout-step.state-rejected .pm-checkout-label {
            color:#c62828;
            font-weight:700;
        }
        .pr-approval-progress-actions {
            display:flex;
            justify-content:center;
            margin-top:14px;
        }
        @media (max-width: 1366px) {
            .pr-approval-progress-list .pm-checkout-label {
                max-width:120px;
            }
        }
        @media (max-width: 1199px) {
            .pr-approval-progress-list .pm-checkout-label {
                max-width:104px;
            }
        }
        @media (max-width: 767px) {
            .pr-approval-progress-summary {
                display:none;
            }
            .pr-approval-progress-list .pm-checkout-label {
                max-width:none;
            }
        }
        .pm-pr-number-guard {
            position:relative;
        }
        .pm-pr-number-guard.is-locked > :not(.pm-pr-number-guard-overlay) {
            opacity:.42;
            pointer-events:none;
            user-select:none;
        }
        .pm-pr-number-guard-overlay {
            position:absolute;
            inset:0;
            z-index:5;
            display:flex;
            align-items:center;
            justify-content:center;
            border-radius:10px;
            background:rgba(255,255,255,.72);
            backdrop-filter:blur(1px);
            cursor:not-allowed;
        }
        .pm-pr-number-guard-message {
            max-width:300px;
            text-align:center;
            background:#fff7d6;
            border:1px solid #efd17c;
            color:#7a5900;
            border-radius:10px;
            padding:12px 14px;
            box-shadow:0 8px 24px rgba(15,23,42,.08);
            font-size:12px;
            font-weight:700;
            line-height:1.45;
        }
        .pm-pr-number-guard-message i {
            margin-right:6px;
        }
    </style>

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text-o',
        'title'    => 'Purchase Request ' . ($pr->pr_number ? '#' . htmlspecialchars($pr->pr_number) : '— Draft'),
        'subtitle' => htmlspecialchars(mb_strimwidth($pr->purpose ?? '', 0, 80, '...')),
        'actions'  =>
            '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back</a>'
            . (pr_can_access_printable_form($pr)
                ? ' <a href="' . admin_url('procurement_request/purchase_request/printable/' . $pr->id) . '" target="_blank" class="btn btn-success btn-sm"><i class="fa fa-print"></i> Print PR Form</a>'
                : '')
            . ' <button type="button" class="btn btn-default btn-sm" id="btn-open-workflow-progress-modal"><i class="fa fa-tasks"></i> Workflow Progress</button>'
            . ' <button type="button" class="btn btn-default btn-sm" id="btn-open-activity-log-modal"><i class="fa fa-history"></i> Activity Log</button>'
            . ' <button type="button" class="btn btn-default btn-sm" id="btn-open-approval-history-modal"><i class="fa fa-clock-o"></i> Approval History</button>',
    ]); ?>

    <div class="pm-panel" style="margin-bottom:20px;">
        <div class="pm-panel-header">
            <div class="pr-approval-progress-header">
                <span><i class="fa fa-random"></i> Procurement Approval Progress</span>
                <div class="pr-approval-progress-header-actions">
                    <button
                        type="button"
                        class="btn btn-default btn-xs"
                        data-toggle="collapse"
                        data-target="#prApprovalProgressCollapse"
                        aria-expanded="true"
                        aria-controls="prApprovalProgressCollapse"
                    >
                        <i class="fa fa-chevron-down"></i> Toggle
                    </button>
                </div>
            </div>
        </div>
        <div class="pm-panel-body collapse in" id="prApprovalProgressCollapse">
            <div class="pr-approval-progress-summary hidden-xs">
                <div class="pr-approval-progress-summary-meta">
                    Showing <strong id="pr-approval-progress-visible-count"><?php echo count($approval_progress_initial_visible_indexes); ?></strong>
                    of <strong><?php echo (int) $approval_progress_total_steps; ?></strong> stages
                </div>
                <div class="pr-approval-progress-summary-meta">
                    Active window starts at stage <strong><?php echo (int) ($approval_progress_current_index + 1); ?></strong>
                </div>
                <div class="pr-approval-progress-current-callout">
                    <i class="fa fa-exclamation-circle"></i> Current Step: <?php echo htmlspecialchars($approval_progress_current_label); ?>
                </div>
            </div>
            <div class="pm-mobile-progress-summary visible-xs-block">
                <div class="pm-mobile-progress-current">
                    <span class="pm-mobile-progress-current-label">Current Step</span>
                    <div class="pm-mobile-progress-current-value"><?php echo htmlspecialchars($approval_progress_current_label); ?></div>
                </div>
                <button
                    type="button"
                    class="btn btn-default btn-sm pm-mobile-progress-toggle"
                    data-toggle="collapse"
                    data-target="#prMobileApprovalProgress"
                    aria-expanded="false"
                    aria-controls="prMobileApprovalProgress"
                >
                    <i class="fa fa-list-ol"></i> Show Full Progress
                </button>
            </div>
            <div id="prMobileApprovalProgress" class="collapse-sm-down">
                <div class="pm-checkout-progress pr-approval-progress-list" id="pr-approval-progress-list">
                    <?php foreach ($approval_progress_steps as $index => $step): ?>
                    <div
                        class="pm-checkout-step state-<?php echo htmlspecialchars($step['state']); ?><?php echo in_array($index, $approval_progress_initial_visible_indexes, true) ? '' : ' pr-stage-hidden'; ?>"
                        data-stage-index="<?php echo (int) $index; ?>"
                        data-stage-initial="<?php echo in_array($index, $approval_progress_initial_visible_indexes, true) ? '1' : '0'; ?>"
                    >
                        <div class="pm-checkout-dot"><?php echo $index + 1; ?></div>
                        <div class="pm-checkout-label" title="<?php echo htmlspecialchars($step['title']); ?>"><?php echo htmlspecialchars($step['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php if ($approval_progress_total_steps > $approval_progress_initial_visible): ?>
                <div class="pr-approval-progress-actions">
                    <button type="button" class="btn btn-default btn-sm" id="btn-load-more-pr-stages">
                        <i class="fa fa-plus-circle"></i> Load More Stages
                    </button>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="row">

        <!-- ── Main Content ─────────────────────────────── -->
        <div class="col-md-8">

            <!-- Status Banner -->
            <div class="pm-ppmp-banner" style="margin-bottom:18px;">
                <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px; align-items:center;">
                    <div>
                        <?php echo pr_status_badge($pr->overall_status); ?>
                        &nbsp;
                        <?php echo pr_stage_badge($pr->current_stage); ?>
                        <?php if ($pr->pr_number): ?>
                            &nbsp;<span class="label label-success"><i class="fa fa-hashtag"></i> <?php echo htmlspecialchars($pr->pr_number); ?></span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size:12px; color:rgba(255,255,255,0.8);">
                        Created: <?php echo date('M d, Y', strtotime($pr->created_at)); ?>
                        &nbsp;|&nbsp;
                        PPMP: <strong><?php echo htmlspecialchars($pr->ppmp_control_number ?? 'N/A'); ?></strong>
                    </div>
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

            <?php if (!empty($po_phase_summary['created_count'])): ?>
                <div class="alert alert-<?php echo htmlspecialchars($po_phase_summary['phase_badge_class'] ?? 'info'); ?>" style="margin-bottom:18px;">
                    <strong>Purchase Order Phase Update:</strong>
                    <?php echo (int) $po_phase_summary['created_count']; ?> PO<?php echo (int) $po_phase_summary['created_count'] === 1 ? '' : 's'; ?> have been created for this request.
                    <?php if (!empty($po_phase_summary['phase_message'])): ?>
                        <?php echo htmlspecialchars($po_phase_summary['phase_message']); ?>
                    <?php endif; ?>
                    <?php if (!empty($po_phase_summary['latest_activity_at'])): ?>
                        <div style="margin-top:6px; font-size:12px;">
                            Latest PO activity: <strong><?php echo _dt($po_phase_summary['latest_activity_at']); ?></strong>
                        </div>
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
            <div class="pm-info-grid" style="margin-bottom:18px;">
                <div class="pm-info-item">
                    <div class="pm-info-label">Requestor</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->staff_name ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">Department</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->department_name ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">Fund Cluster</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($fund_label ?: '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">General Description</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($pr->general_description ?? '—'); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">PR Date</div>
                    <div class="pm-info-value"><?php echo $pr->pr_date ? date('M d, Y', strtotime($pr->pr_date)) : '—'; ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">ABC Amount</div>
                    <div class="pm-info-value">
                        <strong><?php echo pr_format_money($pr->abc_amount); ?></strong>
                        &nbsp;<?php echo pr_abc_routing_label($pr->abc_amount); ?>
                    </div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">Procurement Mode</div>
                    <div class="pm-info-value"><?php echo htmlspecialchars($selected_procurement_mode['name'] ?? ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? 'Mode not set')); ?></div>
                </div>
                <div class="pm-info-item">
                    <div class="pm-info-label">Aligned Workflow Process</div>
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

            <div class="pm-panel" style="margin-top:20px;">
                <div class="pm-panel-header"><i class="fa fa-pencil-square-o"></i> Signatories</div>
                <div class="pm-panel-body">
                    <div class="pm-signatories pm-signatories--ppmp-style">
                        <div class="pm-sig-row">
                            <?php foreach ($signatory_cards as $card): ?>
                            <div class="pm-sig-box <?php echo !empty($card['signed']) ? 'signed' : 'pending'; ?>">
                                <?php if (!empty($card['signed'])): ?>
                                <div class="pm-sig-status"><i class="fa fa-check"></i> Signed</div>
                                <?php endif; ?>
                                <?php if (!empty($card['signed']) && !empty($card['signature_url'])): ?>
                                <div class="pm-sig-image" style="min-height:50px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:2px;">
                                    <img src="<?php echo htmlspecialchars((string) $card['signature_url']); ?>"
                                         alt="Signature"
                                         style="max-height:52px;max-width:130px;object-fit:contain;"
                                         onerror="this.style.display='none';this.parentNode.innerHTML='<div class=\'pm-sig-line\'></div>';">
                                </div>
                                <?php else: ?>
                                <div class="pm-sig-line"></div>
                                <?php endif; ?>
                                <div class="pm-sig-name"><?php echo htmlspecialchars((string) ($card['name'] ?? '—')); ?></div>
                                <div class="pm-sig-role"><?php echo htmlspecialchars((string) ($card['role'] ?? '')); ?></div>
                                <div class="pm-sig-dept"><?php echo htmlspecialchars((string) ($card['dept'] ?? '—')); ?></div>
                                <?php if (!empty($card['note'])): ?>
                                <div class="pm-sig-dept" style="font-style:italic;"><?php echo htmlspecialchars((string) $card['note']); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($card['signed_at'])): ?>
                                <div class="pm-sig-date">Signed <?php echo date('M j, Y h:i A', strtotime($card['signed_at'])); ?></div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- .col-md-8 -->

        <!-- ── Sidebar ────────────────────────────────────── -->
        <div class="col-md-4">

            <!-- Actions Card -->
            <?php if ($can_submit || $can_act || $can_assign_num || !empty($current_step)): ?>
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header"><i class="fa fa-cog"></i> Actions</div>
                <div class="pm-sidebar-card-body">
                    <?php if (!$can_submit && !$can_act && !$can_assign_num && !empty($current_step)): ?>
                    <div class="alert alert-info" style="margin-bottom:10px;">
                        <strong><?php echo htmlspecialchars((string) ($current_step->step_label ?? 'Current workflow step')); ?> is currently in progress.</strong>
                        <div style="font-size:12px; margin-top:4px;">
                            <?php if (!empty($current_step_assigned_names)): ?>
                                This step is currently being processed by <?php echo htmlspecialchars(implode(', ', $current_step_assigned_names)); ?>. You can monitor the request here while waiting for the assigned user to complete the action.
                            <?php elseif (!$is_current_step_assigned_to_viewer): ?>
                                This step is currently assigned to another workflow user who will complete the required action.
                            <?php else: ?>
                                This step is available in the workflow, but no direct action is exposed on this page.
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($attention_state['is_actionable'])): ?>
                    <div class="alert <?php echo !empty($attention_state['is_unread']) ? 'alert-danger' : 'alert-info'; ?>" style="margin-bottom:10px;">
                        <strong><?php echo !empty($attention_state['is_unread']) ? 'NEW for you' : 'Already reviewed'; ?></strong>
                        <div style="font-size:12px; margin-top:4px;">
                            <?php echo !empty($attention_state['is_unread'])
                                ? 'This actionable request is currently marked as unread for your review queue.'
                                : 'You have already opened this actionable request for the current workflow step.'; ?>
                        </div>
                        <div style="margin-top:8px;">
                            <?php if (!empty($attention_state['can_mark_unread'])): ?>
                            <button type="button" class="btn btn-default btn-xs btn-toggle-attention" data-mode="unread">
                                <i class="fa fa-circle-o"></i> Mark as Unread
                            </button>
                            <?php elseif (!empty($attention_state['can_mark_read'])): ?>
                            <button type="button" class="btn btn-default btn-xs btn-toggle-attention" data-mode="read">
                                <i class="fa fa-check-circle-o"></i> Mark as Read
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_submit): ?>
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        This PR is in draft. Submit it to your Department Head for approval.
                    </p>
                    <button class="btn btn-success btn-block" id="btn-submit-pr">
                        <i class="fa fa-paper-plane"></i> Submit for Dept Head Approval
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && $pr->current_stage == PR_STAGE_DEPT_HEAD): ?>
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Review and approve or return this purchase request.
                    </p>
                    <button class="btn btn-success btn-block btn-action" data-action="approved" style="margin-bottom:6px;">
                        <i class="fa fa-check"></i> Approve — Forward to BAC
                    </button>
                    <button class="btn btn-warning btn-block btn-action" data-action="returned">
                        <i class="fa fa-undo"></i> Return to End User
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && $pr->current_stage == PR_STAGE_BAC_REVIEW && !$can_assign_num): ?>
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Return this PR if it needs attention. Choose who it goes back to.
                    </p>
                    <button class="btn btn-warning btn-block btn-action" data-action="returned" style="margin-bottom:6px;">
                        <i class="fa fa-undo"></i> Return (select target below)
                    </button>
                    <?php endif; ?>

                    <?php if ($can_act && !empty($current_step) && $current_step->step_code === 'vp_admin_or_admin'): ?>
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Record the internal VP/OUP acknowledgment for the late-stage cheque-signing flow.
                    </p>
                    <?php if (!empty($step23_validation['detail'])): ?>
                    <div class="alert <?php echo !empty($step23_validation['is_complete']) ? 'alert-success' : 'alert-info'; ?>" style="margin-bottom:10px;">
                        <?php echo htmlspecialchars($step23_validation['detail']); ?>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($step21_validation) && empty($step21_validation['is_complete'])): ?>
                    <div class="alert alert-warning" style="margin-bottom:10px;">
                        Step 21 must be completed first. <?php echo htmlspecialchars($step21_validation['detail']); ?>
                    </div>
                    <?php endif; ?>
                    <button class="btn btn-success btn-block btn-action" data-action="approved" style="margin-bottom:6px;" <?php echo (!empty($step21_validation) && empty($step21_validation['is_complete'])) ? 'disabled' : ''; ?>>
                        <i class="fa fa-check"></i> Record VP/OUP Acknowledgment
                    </button>
                    <?php endif; ?>

                    <?php if (!empty($current_step) && $current_step->step_code === 'cashiers_office'): ?>
                    <div class="alert alert-info" style="margin-bottom:10px;">
                        Cashier's Office is a notification-only step. It will auto-complete only after the Step 21 award and PhilGEPS document requirements are satisfied.
                    </div>
                    <?php endif; ?>

                    <?php if ($can_assign_num): ?>
                    <div class="form-group">
                        <label style="font-size:12px;">Final Procurement Mode</label>
                        <select id="select-procurement-mode" class="form-control">
                            <option value="">Select procurement mode</option>
                            <?php foreach (($procurement_modes ?? []) as $procurement_mode_option): ?>
                                <option value="<?php echo (int) ($procurement_mode_option['id'] ?? 0); ?>" <?php echo (int) ($procurement_mode_option['id'] ?? 0) === $effective_procurement_mode_id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($procurement_mode_option['name'] ?? ''); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="help-block">BAC Secretariat confirms the official procurement mode from Procurement Settings. The PR workflow process is aligned automatically from this selection.</span>
                    </div>
                    <button class="btn btn-info btn-block" id="btn-save-flow" style="margin-bottom:8px;">
                        <i class="fa fa-random"></i> Save Procurement Mode / Process Flow
                    </button>
                    <div class="pm-pr-number-guard <?php echo !$has_saved_procurement_mode ? 'is-locked' : ''; ?>" id="pr-number-guard">
                        <?php if (!$has_saved_procurement_mode): ?>
                        <div class="pm-pr-number-guard-overlay" aria-hidden="true">
                            <div class="pm-pr-number-guard-message">
                                <i class="fa fa-lock"></i> Procurement Mode must be saved first before PR Assignment.
                            </div>
                        </div>
                        <?php endif; ?>
                    <p class="text-muted" style="font-size:12px; margin-bottom:8px;">
                        Assign the official PR number to complete this request.
                        <?php if ($pr_number_auto == '1'): ?>
                        <em>The number will be auto-generated from Purchase Settings Configuration after the BAC procurement mode is saved.</em>
                        <?php endif; ?>
                    </p>
                    <?php if ($pr_number_auto != '1'): ?>
                    <div class="form-group">
                        <input type="text" id="input-pr-number" class="form-control"
                               placeholder="e.g. PR-2026-00001"
                               value="<?php echo htmlspecialchars($pr->pr_number ?? ''); ?>"
                               <?php echo !$has_saved_procurement_mode ? 'disabled' : ''; ?>>
                    </div>
                    <?php else: ?>
                    <div class="alert alert-info" style="margin-bottom:10px;">
                        <strong>Auto-numbering is enabled.</strong> Once BAC Secretariat saves the procurement mode and clicks the button below, the system will assign the next available PR number automatically.
                    </div>
                    <?php endif; ?>
                    <?php if (!$has_saved_procurement_mode): ?>
                    <div class="alert alert-warning" style="margin-bottom:10px;">
                        Save the Procurement Mode first before assigning the PR number and completing BAC Secretariat processing.
                    </div>
                    <?php endif; ?>
                    <button class="btn btn-success btn-block" id="btn-assign-number" <?php echo !$has_saved_procurement_mode ? 'disabled' : ''; ?>>
                        <i class="fa fa-hashtag"></i> <?php echo $pr_number_auto == '1' ? 'Auto-Assign PR Number &amp; Complete' : 'Assign PR Number &amp; Complete'; ?>
                    </button>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <!-- Return / Remark card (shown on demand) -->
            <div class="pm-sidebar-card" id="remark-card" style="margin-top:12px; display:none;">
                <div class="pm-sidebar-card-header"><i class="fa fa-comment"></i> Remarks</div>
                <div class="pm-sidebar-card-body">
                    <?php $return_stages = pr_get_return_stages($pr->current_stage); ?>
                    <?php if (!empty($return_stages)): ?>
                    <div class="form-group" id="return-stage-group" style="display:none;">
                        <label style="font-size:12px;">Return To Stage</label>
                        <select id="select-return-stage" class="form-control">
                            <?php foreach ($return_stages as $sid => $slabel): ?>
                                <option value="<?php echo $sid; ?>"><?php echo htmlspecialchars($slabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="form-group">
                        <label style="font-size:12px;">Comment (optional)</label>
                        <textarea id="action-comment" class="form-control" rows="3"
                                  placeholder="Reason or remarks..."></textarea>
                    </div>
                    <div style="display:flex; gap:8px;">
                        <button class="btn btn-default btn-sm" id="btn-cancel-action">Cancel</button>
                        <button class="btn btn-primary btn-sm flex-fill" id="btn-confirm-action" style="flex:1;">Confirm</button>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if ((!empty($is_bac) && $pr->current_stage >= PR_STAGE_BAC_REVIEW) || !empty($can_rfq_workspace)): ?>
            <div class="pm-sidebar-card" style="margin-top:15px;">
                <div class="pm-sidebar-card-header" style="display:flex; align-items:center; justify-content:space-between;">
                    <span><i class="fa fa-random"></i> Workflow Workspace</span>
                    <a href="#workflow-workspace-collapse" data-toggle="collapse" aria-expanded="true" aria-controls="workflow-workspace-collapse" class="btn btn-default btn-xs">
                        <i class="fa fa-chevron-down"></i>
                    </a>
                </div>
                <div class="pm-sidebar-card-body collapse in" id="workflow-workspace-collapse">
                    <p class="text-muted" style="font-size:12px; margin-bottom:10px;">
                        Continue downstream processing for the selected procurement flow through RFQ, quotations, and purchase order preparation.
                    </p>
                    <div class="pm-workflow-quicklinks">
                        <?php if (!empty($can_rfq_workspace)): ?>
                        <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . (int) $pr->id); ?>" class="btn btn-default btn-sm btn-block">RFQ Workspace</a>
                        <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'); ?>" class="btn btn-default btn-sm btn-block">Vendor Quotations</a>
                        <?php endif; ?>
                        <?php if (is_admin()): ?>
                        <a href="<?php echo admin_url('procurement_request/purchase_request/diagnostics/' . (int) $pr->id); ?>" class="btn btn-info btn-sm btn-block">PR Diagnostics</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="pm-sidebar-card pm-inline-activity-card" style="margin-top:12px;">
                <div class="pm-sidebar-card-header"><i class="fa fa-comments"></i> Activity &amp; Comments</div>
                <div class="pm-sidebar-body" id="inline-activity-log-body">
                    <div class="pm-inline-activity-placeholder">
                        <div>
                            <div><i class="fa fa-spinner fa-spin"></i></div>
                            <div style="font-weight:600;">Preparing activity timeline...</div>
                            <div class="text-muted" style="margin-top:6px;">This section loads after the rest of the page so the main request content stays fast.</div>
                        </div>
                    </div>
                </div>
            </div>

        </div><!-- .col-md-4 -->

    </div><!-- .row -->

</div><!-- .content -->
</div><!-- #wrapper -->

<div class="modal fade" id="workflowProgressModal" tabindex="-1" role="dialog" aria-labelledby="workflowProgressModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="workflowProgressModalLabel"><i class="fa fa-tasks"></i> Workflow Progress</h4>
            </div>
            <div class="modal-body" id="workflow-progress-modal-body" style="max-height:70vh; overflow-y:auto;"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="activityLogModal" tabindex="-1" role="dialog" aria-labelledby="activityLogModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="activityLogModalLabel"><i class="fa fa-history"></i> Activity Log</h4>
            </div>
            <div class="modal-body" id="activity-log-modal-body"></div>
        </div>
    </div>
</div>

<div class="modal fade" id="approvalHistoryModal" tabindex="-1" role="dialog" aria-labelledby="approvalHistoryModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="approvalHistoryModalLabel"><i class="fa fa-clock-o"></i> Approval History</h4>
            </div>
            <div class="modal-body" id="approval-history-modal-body"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var csrf_name  = '<?php echo $this->security->get_csrf_token_name(); ?>';
    var csrf_token = '<?php echo $this->security->get_csrf_hash(); ?>';
    var prId       = <?php echo (int)$pr->id; ?>;
    var pendingAction = null;
    var workflowModalBody = document.getElementById('workflow-progress-modal-body');
    var activityModalBody = document.getElementById('activity-log-modal-body');
    var inlineActivityLogBody = document.getElementById('inline-activity-log-body');
    var approvalHistoryModalBody = document.getElementById('approval-history-modal-body');
    var workflowModalUrl = '<?php echo admin_url('procurement_request/purchase_request/modal_workflow_progress/'); ?>' + prId;
    var activityModalUrl = '<?php echo admin_url('procurement_request/purchase_request/modal_activity_log/'); ?>' + prId;
    var inlineActivityLogUrl = '<?php echo admin_url('procurement_request/purchase_request/inline_activity_log/'); ?>' + prId;
    var approvalHistoryModalUrl = '<?php echo admin_url('procurement_request/purchase_request/modal_approval_history/'); ?>' + prId;
    var inlineActivityLogLoaded = false;
    var hideSystemActivity = false;
    var stageLoadMoreBtn = document.getElementById('btn-load-more-pr-stages');
    var stageVisibleCountEl = document.getElementById('pr-approval-progress-visible-count');
    var stageItems = Array.prototype.slice.call(document.querySelectorAll('#pr-approval-progress-list .pm-checkout-step'));
    var stageVisibleCount = <?php echo count($approval_progress_initial_visible_indexes); ?>;
    var stageLoadBatchSize = 4;
    var hiddenStageIndexes = stageItems
        .filter(function (stageItem) { return stageItem.dataset.stageInitial !== '1'; })
        .map(function (stageItem) { return parseInt(stageItem.dataset.stageIndex || '0', 10); });

    function syncApprovalProgressVisibility() {
        if (!stageItems.length) {
            return;
        }

        stageItems.forEach(function (stageItem) {
            var stageIndex = parseInt(stageItem.dataset.stageIndex || '0', 10);
            if (stageItem.dataset.stageInitial === '1' || hiddenStageIndexes.indexOf(stageIndex) === -1) {
                stageItem.classList.remove('pr-stage-hidden');
            } else {
                stageItem.classList.add('pr-stage-hidden');
            }
        });

        if (stageVisibleCountEl) {
            stageVisibleCountEl.textContent = String(Math.min(stageVisibleCount, stageItems.length));
        }

        if (stageLoadMoreBtn) {
            if (stageVisibleCount >= stageItems.length) {
                stageLoadMoreBtn.style.display = 'none';
            } else {
                stageLoadMoreBtn.style.display = '';
            }
        }
    }

    if (stageLoadMoreBtn) {
        stageLoadMoreBtn.addEventListener('click', function () {
            hiddenStageIndexes.splice(0, stageLoadBatchSize).forEach(function (stageIndex) {
                var stageItem = document.querySelector('#pr-approval-progress-list .pm-checkout-step[data-stage-index="' + stageIndex + '"]');
                if (stageItem) {
                    stageItem.dataset.stageInitial = '1';
                }
            });
            stageVisibleCount = Math.min(stageItems.length, stageItems.filter(function (stageItem) {
                return stageItem.dataset.stageInitial === '1';
            }).length);
            syncApprovalProgressVisibility();
        });
    }

    syncApprovalProgressVisibility();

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

    function modalPreloaderHtml(message) {
        return '<div style="display:flex; align-items:center; justify-content:center; min-height:220px; text-align:center;">'
            + '<div>'
            + '<div style="font-size:28px; margin-bottom:12px; color:#6b7280;"><i class="fa fa-spinner fa-spin"></i></div>'
            + '<div style="font-weight:600;">' + message + '</div>'
            + '<div class="text-muted" style="margin-top:6px;">Please wait while the content is loading.</div>'
            + '</div>'
            + '</div>';
    }

    function modalErrorHtml(message) {
        return '<div class="alert alert-danger" style="margin-bottom:0;">' + message + '</div>';
    }

    function loadModalContent(modalBody, url, loadingMessage) {
        if (!modalBody) {
            return Promise.resolve();
        }

        modalBody.innerHTML = modalPreloaderHtml(loadingMessage);

        return fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (response) {
            if (!response.ok) {
                throw new Error('Unable to load content right now.');
            }
            return response.text();
        }).then(function (html) {
            modalBody.innerHTML = html;
            syncSystemActivityToggleStates(modalBody);
            applySystemActivityFilter(modalBody);
        }).catch(function (error) {
            modalBody.innerHTML = modalErrorHtml(error.message || 'Unable to load content right now.');
        });
    }

    function syncSystemActivityToggleStates(root) {
        if (!root) {
            return;
        }

        Array.prototype.slice.call(root.querySelectorAll('.js-system-activity-toggle')).forEach(function (toggle) {
            toggle.checked = hideSystemActivity;
        });
    }

    function applySystemActivityFilter(root) {
        if (!root) {
            return;
        }

        Array.prototype.slice.call(root.querySelectorAll('.js-system-activity-entry')).forEach(function (entry) {
            entry.style.display = hideSystemActivity ? 'none' : '';
        });
    }

    var btnOpenWorkflowProgressModal = document.getElementById('btn-open-workflow-progress-modal');
    if (btnOpenWorkflowProgressModal) {
        btnOpenWorkflowProgressModal.addEventListener('click', function () {
            $('#workflowProgressModal').modal('show');
            loadModalContent(workflowModalBody, workflowModalUrl, 'Loading workflow progress...');
        });
    }

    var btnOpenActivityLogModal = document.getElementById('btn-open-activity-log-modal');
    if (btnOpenActivityLogModal) {
        btnOpenActivityLogModal.addEventListener('click', function () {
            $('#activityLogModal').modal('show');
            loadModalContent(activityModalBody, activityModalUrl, 'Loading activity log...');
        });
    }

    var btnOpenApprovalHistoryModal = document.getElementById('btn-open-approval-history-modal');
    if (btnOpenApprovalHistoryModal) {
        btnOpenApprovalHistoryModal.addEventListener('click', function () {
            $('#approvalHistoryModal').modal('show');
            loadModalContent(approvalHistoryModalBody, approvalHistoryModalUrl, 'Loading approval history...');
        });
    }

    function loadInlineActivityLog(forceReload) {
        if (!inlineActivityLogBody) {
            return Promise.resolve();
        }
        if (inlineActivityLogLoaded && !forceReload) {
            return Promise.resolve();
        }

        return loadModalContent(inlineActivityLogBody, inlineActivityLogUrl, 'Loading activity timeline...').then(function () {
            inlineActivityLogLoaded = true;
        });
    }

    window.addEventListener('load', function () {
        window.setTimeout(function () {
            loadInlineActivityLog(false);
        }, 0);
    });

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

    function submitWorkflowAction(action, buttonRef, comment, returnStage) {
        var payload = 'action=' + encodeURIComponent(action)
            + '&return_to_stage=' + encodeURIComponent(returnStage || '')
            + '&comment=' + encodeURIComponent(comment || '');

        if (buttonRef) {
            buttonRef.disabled = true;
        }

        btnConfirm && (btnConfirm.disabled = true);

        postAction(
            '<?php echo admin_url('procurement_request/purchase_request/process_action/'); ?>' + prId,
            payload,
            function (res) {
                if (buttonRef) {
                    buttonRef.disabled = false;
                }
                btnConfirm && (btnConfirm.disabled = false);
                if (res.success) {
                    location.reload();
                } else {
                    alert(res.message || 'Action failed.');
                }
            }
        );
    }

    // Approve / Return buttons
    document.querySelectorAll('.btn-action').forEach(function (btn) {
        btn.addEventListener('click', function () {
            pendingAction = this.dataset.action;
            if (pendingAction === 'approved') {
                var confirmMessage = this.dataset.action === 'approved' && this.textContent.indexOf('VP/OUP') !== -1
                    ? 'Record this VP/OUP acknowledgment now?'
                    : 'Approve this Purchase Request and forward it to the next workflow step?';
                if (!confirm(confirmMessage)) {
                    pendingAction = null;
                    return;
                }
                submitWorkflowAction('approved', this, '', '');
                pendingAction = null;
                return;
            }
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
        submitWorkflowAction(pendingAction, null, comment, returnStage);
    });

    // Assign PR Number
    var btnAssign = document.getElementById('btn-assign-number');
    var currentModeSelect = document.getElementById('select-procurement-mode');
    var savedProcurementModeId = <?php echo json_encode((string) $saved_procurement_mode_id); ?>;

    function syncAssignButtonState() {
        if (!btnAssign) return;
        if (!currentModeSelect) return;
        var selectedModeId = (currentModeSelect.value || '').trim();
        var savedModeId = (savedProcurementModeId || '').trim();
        btnAssign.disabled = !savedModeId || selectedModeId !== savedModeId;
    }

    if (btnAssign) {
        btnAssign.addEventListener('click', function () {
            if (currentModeSelect && ((currentModeSelect.value || '').trim() !== (savedProcurementModeId || '').trim())) {
                alert('Save the selected Procurement Mode first before assigning the PR number.');
                return;
            }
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
            var modeId = document.getElementById('select-procurement-mode').value;
            var modeLabel = currentModeSelect && currentModeSelect.options[currentModeSelect.selectedIndex]
                ? currentModeSelect.options[currentModeSelect.selectedIndex].text.trim()
                : modeId;
            if (!modeId) {
                alert('Select a Procurement Mode first.');
                syncAssignButtonState();
                return;
            }
            if (!confirm('Save "' + modeLabel + '" as the final procurement mode for this Purchase Request?')) {
                return;
            }
            btnSaveFlow.disabled = true;
            postAction(
                '<?php echo admin_url('procurement_request/purchase_request/set_procurement_type/'); ?>' + prId,
                'mode_of_procurement_id=' + encodeURIComponent(modeId),
                function (res) {
                    btnSaveFlow.disabled = false;
                    if (res.success) {
                        savedProcurementModeId = modeId;
                        location.reload();
                    } else {
                        syncAssignButtonState();
                        alert(res.message || 'Failed to save procurement mode.');
                    }
                }
            );
        });
    }

    if (currentModeSelect) {
        currentModeSelect.addEventListener('change', syncAssignButtonState);
        syncAssignButtonState();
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

    document.addEventListener('click', function (event) {
        var btnAddComment = event.target.closest('#btn-add-comment');
        var btnInlineAddComment = event.target.closest('#btn-inline-add-comment');
        var commentButton = btnAddComment || btnInlineAddComment;
        if (!commentButton) {
            return;
        }

        var textarea = btnInlineAddComment
            ? document.getElementById('inline-activity-comment')
            : document.getElementById('activity-comment');
        var message = textarea ? textarea.value.trim() : '';
        if (message.length < 5) {
            alert('Comment must be at least 5 characters long.');
            return;
        }

        commentButton.disabled = true;
        postAction(
            '<?php echo admin_url('procurement_request/purchase_request/add_comment/'); ?>' + prId,
            'message=' + encodeURIComponent(message),
            function (res) {
                commentButton.disabled = false;
                if (res.success) {
                    if (textarea) {
                        textarea.value = '';
                    }
                    loadModalContent(activityModalBody, activityModalUrl, 'Refreshing activity log...');
                    loadInlineActivityLog(true);
                } else {
                    alert(res.message || 'Failed to add comment.');
                }
            }
        );
    });

    document.addEventListener('change', function (event) {
        var systemActivityToggle = event.target.closest('.js-system-activity-toggle');
        if (!systemActivityToggle) {
            return;
        }

        hideSystemActivity = !!systemActivityToggle.checked;
        Array.prototype.slice.call(document.querySelectorAll('.js-system-activity-toggle')).forEach(function (toggle) {
            toggle.checked = hideSystemActivity;
        });
        Array.prototype.slice.call(document.querySelectorAll('.pr-modal-section')).forEach(function (section) {
            applySystemActivityFilter(section);
        });
    });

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
