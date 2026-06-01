<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$display_reference = !empty($pr->pr_number) ? $pr->pr_number : ('Draft PR #' . (int) $pr->id);
$tracker_total = (float) $pr->abc_amount;
$fund_label = trim((string) (($pr->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : '')));
$current_status_label = pr_get_stage_label($pr->current_stage);
$current_status_class = 'pm-tracker-status-review';
$current_status_icon = 'fa-hourglass-half';

if ($pr->overall_status === PR_STATUS_APPROVED && (int) $pr->current_stage === (int) PR_STAGE_COMPLETED) {
    $current_status_label = !empty($method['name']) ? ($method['name'] . ' Workflow Ongoing') : 'PR Number Assigned';
    $current_status_class = 'pm-tracker-status-approved';
    $current_status_icon = 'fa-check-circle';
} elseif ($pr->overall_status === PR_STATUS_RETURNED) {
    $current_status_label = 'Returned for Revision';
    $current_status_class = 'pm-tracker-status-returned';
    $current_status_icon = 'fa-undo';
} elseif ($pr->overall_status === PR_STATUS_REJECTED) {
    $current_status_label = 'Rejected';
    $current_status_class = 'pm-tracker-status-rejected';
    $current_status_icon = 'fa-times-circle';
} elseif ((int) $pr->current_stage === (int) PR_STAGE_DRAFT) {
    $current_status_label = 'Draft';
    $current_status_class = 'pm-tracker-status-draft';
    $current_status_icon = 'fa-pencil-square-o';
}

$dept_head_event = null;
$bac_event = null;
foreach ($history as $approval) {
    if ((int) $approval->stage === (int) PR_STAGE_DEPT_HEAD && $approval->action === 'approved' && !$dept_head_event) {
        $dept_head_event = $approval;
    }
    if ((int) $approval->stage === (int) PR_STAGE_BAC_REVIEW && $approval->action === 'approved' && !$bac_event) {
        $bac_event = $approval;
    }
}

$core_steps = [
    [
        'stage_id' => PR_STAGE_DRAFT,
        'title' => 'Draft Preparation',
        'description' => 'The end user prepares the Purchase Request items and purpose based on the approved PPMP.',
        'icon' => 'fa-pencil-square-o',
        'pending_actor' => $pr->staff_name,
        'completed_at' => !empty($pr->submitted_at) ? $pr->submitted_at : null,
    ],
    [
        'stage_id' => PR_STAGE_DEPT_HEAD,
        'title' => 'Department Head Review',
        'description' => 'The department head reviews and approves the submitted Purchase Request.',
        'icon' => 'fa-sitemap',
        'pending_actor' => 'Assigned Department Head',
        'completed_at' => $dept_head_event ? $dept_head_event->created_at : null,
    ],
    [
        'stage_id' => PR_STAGE_BAC_REVIEW,
        'title' => 'BAC Secretariat Review / PR Numbering',
        'description' => 'BAC reviews the PR, determines the process flow, and assigns the PR number.',
        'icon' => 'fa-check-square-o',
        'pending_actor' => 'BAC Secretariat',
        'completed_at' => $bac_event ? $bac_event->created_at : (!empty($pr->completed_at) ? $pr->completed_at : null),
    ],
];

$process_flow_steps = [];
 $workflow_step_map = [];
foreach (($workflow_steps ?? []) as $workflow_step) {
    $workflow_step_map[$workflow_step->step_code] = $workflow_step;
}
foreach (($workflow_routes ?? []) as $route) {
    $workflow_step = $workflow_step_map[$route->stage_code] ?? null;
    $description = 'Assigned role: ' . ucwords(str_replace('_', ' ', $route->assigned_role ?: 'system')) . ($route->is_manual_status ? ' | Manual-status step' : '');
    if (!empty($route->target_summary)) {
        $description .= ' | Org target: ' . $route->target_summary;
    }
    if (!empty($route->resolution_source)) {
        $description .= ' | Source: ' . $route->resolution_source;
    }
    $process_flow_steps[] = [
        'stage_code' => $route->stage_code,
        'title' => $route->stage_name,
        'description' => $description,
        'icon' => !empty($route->is_manual_status) ? 'fa-random' : 'fa-check',
        'pending_actor' => $route->assigned_staff_names_text ?: $route->assigned_vendor_name ?: 'Awaiting assignment',
        'status' => $route->status,
        'completed_at' => !empty($route->acted_at) ? $route->acted_at : null,
        'activated_at' => $workflow_step->activated_at ?? null,
        'deadline_at' => $workflow_step->deadline_at ?? null,
        'deadline_status' => $workflow_step->deadline_status ?? 'none',
        'deadline_message' => $workflow_step->deadline_message ?? '',
        'is_current_route' => !empty($route->is_current_route),
        'is_terminal' => !empty($route->is_terminal),
        'is_warning_state' => !empty($workflow_step->is_warning_state),
        'blocking_stage_name' => $route->blocking_stage_name ?? '',
        'remarks' => $route->remarks ?? '',
        'resolution_note' => $route->resolution_note ?? '',
    ];
}

$timeline = [];
foreach ($history as $approval) {
    $action = $approval->action;
    $title = ucfirst($action);
    $summary = $approval->comment;
    $class = 'pm-tracker-log-comment';
    $icon = 'fa-check-circle';

    if ($action === 'submitted') {
        $title = 'Submitted to Department Head';
        $summary = !empty($summary) ? $summary : 'The draft PR was submitted for review.';
        $class = 'pm-tracker-log-approved';
        $icon = 'fa-paper-plane';
    } elseif ($action === 'approved') {
        $title = 'Approved at ' . pr_stage_role_label($approval->stage);
        $summary = !empty($summary) ? $summary : 'Request moved to the next stage.';
        $class = 'pm-tracker-log-approved';
        $icon = 'fa-check';
    } elseif ($action === 'returned') {
        $title = 'Returned for Revision';
        $summary = !empty($summary) ? $summary : 'The request was returned for revision.';
        $class = 'pm-tracker-log-returned';
        $icon = 'fa-undo';
    } elseif ($action === 'rejected') {
        $title = 'Rejected';
        $summary = !empty($summary) ? $summary : 'The request was rejected at this stage.';
        $class = 'pm-tracker-log-rejected';
        $icon = 'fa-times';
    }

    $timeline[] = [
        'title' => $title,
        'summary' => $summary,
        'who' => $approval->staff_name ?? 'System',
        'when' => $approval->created_at,
        'icon' => $icon,
        'class' => $class,
    ];
}
foreach (($workflow_routes ?? []) as $route) {
    if (empty($route->acted_at)) {
        continue;
    }
    $timeline[] = [
        'title' => 'Workflow Route Updated',
        'summary' => $route->stage_name . ' marked as ' . ucwords(str_replace('_', ' ', $route->status)) . (!empty($route->remarks) ? (' — ' . $route->remarks) : ''),
        'who' => $route->acted_by_name ?: ($route->assigned_staff_names_text ?: 'Workflow Assignee'),
        'when' => $route->acted_at,
        'icon' => 'fa-random',
        'class' => 'pm-tracker-log-comment',
    ];
}
if (!empty($rfq) && !empty($rfq->created_at)) {
    $timeline[] = [
        'title' => 'RFQ Workspace Created',
        'summary' => 'RFQ #' . ($rfq->rfq_number ?: 'Draft') . ' was recorded for this request.',
        'who' => 'BAC Secretariat',
        'when' => $rfq->created_at,
        'icon' => 'fa-envelope-open-o',
        'class' => 'pm-tracker-log-comment',
    ];
}
if (!empty($abstract) && !empty($abstract->created_at)) {
    $timeline[] = [
        'title' => 'Abstract Prepared',
        'summary' => 'Abstract of quotations has been encoded for this request.',
        'who' => 'BAC Secretariat',
        'when' => $abstract->created_at,
        'icon' => 'fa-table',
        'class' => 'pm-tracker-log-comment',
    ];
}
if (!empty($award) && !empty($award->created_at)) {
    $timeline[] = [
        'title' => 'Award Tagged',
        'summary' => 'Winning supplier / award details were recorded.',
        'who' => 'BAC Secretariat',
        'when' => $award->created_at,
        'icon' => 'fa-flag',
        'class' => 'pm-tracker-log-approved',
    ];
}
if (!empty($purchase_order) && !empty($purchase_order->created_at)) {
    $timeline[] = [
        'title' => 'Purchase Order Prepared',
        'summary' => 'PO #' . ($purchase_order->po_number ?: 'Draft') . ' was prepared for this request.',
        'who' => 'BAC Secretariat',
        'when' => $purchase_order->created_at,
        'icon' => 'fa-file-text-o',
        'class' => 'pm-tracker-log-approved',
    ];
}
if (!empty($po_phase_summary['created_count']) && !empty($po_phase_summary['latest_created_at'])) {
    $timeline[] = [
        'title' => 'Module-owned PO Created',
        'summary' => $po_phase_summary['created_count'] . ' PO(s) have been encoded in the Purchase Order module.',
        'who' => 'Purchase Order Module',
        'when' => $po_phase_summary['latest_created_at'],
        'icon' => 'fa-shopping-bag',
        'class' => 'pm-tracker-log-approved',
    ];
}
if (!empty($po_phase_summary['pending_accounting_count'])) {
    $timeline[] = [
        'title' => 'Awaiting Accounting Verification',
        'summary' => $po_phase_summary['pending_accounting_count'] . ' created PO(s) are still pending the Certified Funds Available review.',
        'who' => 'Accounting Office',
        'when' => $po_phase_summary['latest_activity_at'] ?: $po_phase_summary['latest_created_at'],
        'icon' => 'fa-hourglass-half',
        'class' => 'pm-tracker-log-comment',
    ];
}
if (!empty($po_phase_summary['verified_count']) && !empty($po_phase_summary['latest_verified_at'])) {
    $timeline[] = [
        'title' => 'Accounting Verified Purchase Order',
        'summary' => $po_phase_summary['verified_count'] . ' PO(s) have already been certified by Accounting.',
        'who' => 'Accounting Office',
        'when' => $po_phase_summary['latest_verified_at'],
        'icon' => 'fa-money',
        'class' => 'pm-tracker-log-approved',
    ];
}
usort($timeline, function ($a, $b) {
    return strtotime($b['when']) - strtotime($a['when']);
});

$display_items = array_slice($items, 0, 5);
$remaining_items = max(count($items) - count($display_items), 0);
?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
    <div class="content">
        <?php
        echo pr_page_header([
            'title' => 'Purchase Request Tracker',
            'subtitle' => 'Process flow stages, waiting time, and request activity for this Purchase Request',
            'icon' => 'fa-map-signs',
            'actions' => '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-sm"><i class="fa fa-arrow-left"></i> Back</a> '
                . '<a href="' . admin_url('procurement_request/purchase_request/view/' . $pr->id) . '" class="btn btn-sm"><i class="fa fa-file-text-o"></i> Full Record</a> '
                . '<a href="' . admin_url('procurement_request/purchase_request/diagnostics/' . $pr->id) . '" class="btn btn-sm btn-info"><i class="fa fa-stethoscope"></i> Diagnostics</a>'
        ]);
        ?>

        <?php if (!empty($deadline_summary['has_deadline'])): ?>
            <div class="alert alert-<?php echo $deadline_summary['deadline_status'] === 'overdue' ? 'danger' : ($deadline_summary['deadline_status'] === 'warning' ? 'warning' : 'info'); ?>">
                <strong><?php echo htmlspecialchars($deadline_summary['current_step']->step_label ?? 'Current Step'); ?> deadline:</strong>
                <?php echo htmlspecialchars($deadline_summary['deadline_message']); ?>
                <?php if (!empty($deadline_summary['deadline_at'])): ?>
                    Deadline is <?php echo date('F j, Y g:i A', strtotime($deadline_summary['deadline_at'])); ?>.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($po_phase_summary['created_count'])): ?>
            <div class="alert alert-<?php echo htmlspecialchars($po_phase_summary['phase_badge_class'] ?? 'info'); ?>" style="margin-bottom:18px;">
                <strong>Purchase Order Phase:</strong>
                <?php echo htmlspecialchars($po_phase_summary['phase_label'] ?? 'PO Created'); ?>.
                <?php if (!empty($po_phase_summary['phase_message'])): ?>
                    <?php echo htmlspecialchars($po_phase_summary['phase_message']); ?>
                <?php endif; ?>
                <?php if (!empty($po_phase_summary['latest_activity_at'])): ?>
                    Latest PO activity was recorded on <strong><?php echo _dt($po_phase_summary['latest_activity_at']); ?></strong>.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($step21_validation) || !empty($step23_validation)): ?>
            <div class="row">
                <div class="col-md-6">
                    <div class="alert <?php echo !empty($step21_validation['is_complete']) ? 'alert-success' : 'alert-warning'; ?>">
                        <strong>Step 21 - Award and PhilGEPS Documents</strong><br>
                        <?php echo htmlspecialchars($step21_validation['detail'] ?? 'No Step 21 data available.'); ?>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="alert <?php echo !empty($step23_validation['is_complete']) ? 'alert-success' : 'alert-warning'; ?>">
                        <strong>Step 23 - VP/OUP Internal Acknowledgment</strong><br>
                        <?php echo htmlspecialchars($step23_validation['detail'] ?? 'No Step 23 data available.'); ?>
                        <?php if (!empty($step23_validation['is_active']) && empty($step23_validation['is_complete'])): ?>
                        <div style="margin-top:10px;">
                            <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $pr->id); ?>" class="btn btn-default btn-sm">
                                <i class="fa fa-external-link"></i> Open PR View
                            </a>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($printable_activity_log)): ?>
            <div class="panel_s">
                <div class="panel-body">
                    <h4 class="no-margin" style="margin-bottom:10px;">Recent Printable Activity</h4>
                    <p class="text-muted" style="margin-bottom:12px;">Recent printable clicks recorded for this PR.</p>
                    <div class="table-responsive">
                        <table class="table table-condensed table-striped">
                            <thead>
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
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($attention_notification_log)): ?>
            <div class="panel_s">
                <div class="panel-body">
                    <h4 class="no-margin" style="margin-bottom:10px;">Recent Attention Notifications</h4>
                    <p class="text-muted" style="margin-bottom:12px;">Latest bell notifications sent while this PR moved between workflow steps.</p>
                    <div class="table-responsive">
                        <table class="table table-condensed table-striped">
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

        <div class="pm-panel pm-tracker-summary-panel">
            <div class="pm-panel-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="pm-tracker-kicker">Purchase Request Reference</div>
                        <div class="pm-tracker-ref"><?php echo htmlspecialchars($display_reference); ?></div>
                        <div class="pm-tracker-title"><?php echo htmlspecialchars($pr->purpose ?: 'No purpose provided'); ?></div>
                        <div class="pm-tracker-badges">
                            <span class="pm-tracker-chip"><i class="fa fa-calendar"></i> Filed <?php echo date('F j, Y', strtotime($pr->created_at)); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-user"></i> <?php echo htmlspecialchars($pr->staff_name); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-building"></i> <?php echo htmlspecialchars($pr->department_name ?: 'Unassigned Department'); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-tag"></i> <?php echo htmlspecialchars($method['name'] ?? strtoupper($pr->procurement_type ?: 'svp')); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-folder-open"></i> <?php echo htmlspecialchars($fund_label ?: 'No fund cluster'); ?></span>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="pm-tracker-status-card">
                            <div class="pm-tracker-status-label">Current Status</div>
                            <div class="pm-tracker-status-pill <?php echo $current_status_class; ?>">
                                <i class="fa <?php echo $current_status_icon; ?>"></i> <?php echo htmlspecialchars($current_status_label); ?>
                            </div>
                            <div class="pm-tracker-stage">Current workflow stage: <?php echo htmlspecialchars(pr_get_stage_label($pr->current_stage)); ?></div>
                            <?php if (!empty($attention_state['is_actionable'])): ?>
                            <div class="pm-tracker-note" style="margin-top:10px;">
                                <i class="fa <?php echo !empty($attention_state['is_unread']) ? 'fa-circle' : 'fa-check-circle'; ?>" style="color:<?php echo !empty($attention_state['is_unread']) ? '#d9534f' : '#2d7f1f'; ?>;"></i>
                                <?php echo !empty($attention_state['is_unread']) ? 'This request is marked as NEW for you.' : 'This request has already been reviewed by you for the current step.'; ?>
                                <div style="margin-top:8px;">
                                    <?php if (!empty($attention_state['can_mark_unread'])): ?>
                                    <button type="button" class="btn btn-default btn-xs btn-toggle-pr-attention" data-mode="unread">
                                        <i class="fa fa-circle-o"></i> Mark as Unread
                                    </button>
                                    <?php elseif (!empty($attention_state['can_mark_read'])): ?>
                                    <button type="button" class="btn btn-default btn-xs btn-toggle-pr-attention" data-mode="read">
                                        <i class="fa fa-check-circle-o"></i> Mark as Read
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="pm-tracker-total-label">ABC Amount</div>
                            <div class="pm-tracker-total"><?php echo pr_format_money($tracker_total); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($lifecycle_validation['checkpoints'])): ?>
        <div class="pm-panel">
            <div class="pm-panel-header"><i class="fa fa-shield"></i> Lifecycle Validation</div>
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
                    <?php echo (int) $lifecycle_validation['complete_count']; ?> of <?php echo (int) $lifecycle_validation['total_count']; ?> lifecycle checkpoints are currently complete based on saved workflow records.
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
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-md-7">
                <div class="pm-panel">
                    <div class="pm-panel-header" style="display:flex; align-items:center; justify-content:space-between; gap:10px;">
                        <span><i class="fa fa-random"></i> Process Flow Stages</span>
                        <div class="btn-group btn-group-xs" id="process-flow-sort-toggle">
                            <button type="button" class="btn btn-default" data-sort-direction="desc">Final to Start</button>
                            <button type="button" class="btn btn-default" data-sort-direction="asc">Start to Final</button>
                        </div>
                    </div>
                    <div class="pm-panel-body">
                        <div class="pm-tracker-steps" id="process-flow-stage-list">
                            <?php
                            $stage_cursor = $pr->created_at;
                            foreach ($core_steps as $index => $step):
                                $step_state = 'pending';
                                $step_badge = 'Pending';
                                $step_meta = 'Waiting for prior approvals.';
                                $step_class = 'pm-tracker-step-pending';
                                $step_icon = $step['icon'];

                                if (!empty($step['completed_at'])) {
                                    $step_state = 'completed';
                                    $step_badge = 'Completed';
                                    $step_meta = 'Processed: ' . pr_tracker_datetime($step['completed_at']) . ' | Interval from previous step: ' . pr_tracker_duration($stage_cursor, $step['completed_at']);
                                    $step_class = 'pm-tracker-step-completed';
                                    $step_icon = 'fa-check';
                                    $stage_cursor = $step['completed_at'];
                                } elseif ((int) $pr->current_stage === (int) $step['stage_id']) {
                                    $step_state = $pr->overall_status === PR_STATUS_RETURNED ? 'returned' : ($pr->overall_status === PR_STATUS_REJECTED ? 'rejected' : 'current');
                                    $step_badge = $step_state === 'current' ? 'In Progress' : ucfirst($step_state);
                                    $step_meta = 'Current assignee: ' . $step['pending_actor'] . ' | Elapsed since previous step: ' . pr_tracker_duration($stage_cursor);
                                    $step_class = 'pm-tracker-step-' . $step_state;
                                    $step_icon = $step_state === 'current' ? 'fa-hourglass-half' : ($step_state === 'returned' ? 'fa-undo' : 'fa-times');
                                }
                            ?>
                            <div class="pm-tracker-step <?php echo $step_class; ?>" data-step-order="<?php echo $index + 1; ?>">
                                <div class="pm-tracker-step-marker">
                                    <span class="pm-tracker-step-number"><?php echo $index + 1; ?></span>
                                    <span class="pm-tracker-step-line"></span>
                                </div>
                                <div class="pm-tracker-step-body">
                                    <div class="pm-tracker-step-top">
                                        <div>
                                            <div class="pm-tracker-step-title"><i class="fa <?php echo $step_icon; ?>"></i> <?php echo htmlspecialchars($step['title']); ?></div>
                                            <div class="pm-tracker-step-desc"><?php echo htmlspecialchars($step['description']); ?></div>
                                        </div>
                                        <span class="pm-tracker-step-badge state-<?php echo $step_state; ?>"><?php echo htmlspecialchars($step_badge); ?></span>
                                    </div>
                                    <div class="pm-tracker-step-meta"><?php echo htmlspecialchars($step_meta); ?></div>
                                </div>
                            </div>
                            <?php endforeach; ?>

                            <?php if (!empty($process_flow_steps)): ?>
                                <?php foreach ($process_flow_steps as $offset => $step): ?>
                                    <?php
                                    $step_state = 'pending';
                                    $step_badge = 'Pending';
                                    $step_meta = 'Waiting for prior stage to finish.';
                                    $step_class = 'pm-tracker-step-pending';
                                    $step_icon = $step['icon'];

                                    if (!empty($step['is_terminal'])) {
                                        $step_state = 'completed';
                                        $step_badge = 'Completed';
                                        $step_meta = 'Processed: ' . pr_tracker_datetime($step['completed_at']) . ' | Interval from previous step: ' . pr_tracker_duration($stage_cursor, $step['completed_at']);
                                        if (!empty($step['remarks'])) {
                                            $step_meta .= ' | Note: ' . $step['remarks'];
                                        }
                                        $step_class = 'pm-tracker-step-completed';
                                        $step_icon = 'fa-check';
                                        $stage_cursor = $step['completed_at'];
                                    } elseif (!empty($step['is_current_route'])) {
                                        $route_state = !empty($step['is_warning_state'])
                                            ? 'warning'
                                            : (in_array($step['status'], ['returned'], true) ? 'returned' : 'current');
                                        $step_state = $route_state;
                                        $step_badge = $route_state === 'warning'
                                            ? 'Reopened / Altered'
                                            : ($route_state === 'current' ? 'In Progress' : 'Returned');
                                        $waiting_from = !empty($step['activated_at']) ? $step['activated_at'] : $stage_cursor;
                                        $step_meta = 'Current assignee: ' . $step['pending_actor'] . ' | Elapsed in this step: ' . pr_tracker_duration($waiting_from);
                                        if (!empty($step['remarks'])) {
                                            $step_meta .= ' | Note: ' . $step['remarks'];
                                        }
                                        if (!empty($step['is_warning_state'])) {
                                            $step_meta .= ' | This step was reopened after a completed manual RFQ milestone was altered.';
                                        }
                                        if (!empty($step['deadline_at']) && in_array($step['deadline_status'], ['on_track', 'warning', 'overdue'], true)) {
                                            $step_meta .= ' | ' . $step['deadline_message'] . ' Deadline: ' . pr_tracker_datetime($step['deadline_at']);
                                        }
                                        $step_class = $route_state === 'warning'
                                            ? 'pm-tracker-step-current'
                                            : ('pm-tracker-step-' . $route_state);
                                        $step_icon = $route_state === 'warning' ? 'fa-exclamation-triangle' : ($route_state === 'current' ? 'fa-hourglass-half' : 'fa-undo');
                                    } elseif (!empty($step['completed_at']) && in_array($step['status'], ['skipped'], true)) {
                                        $step_state = 'completed';
                                        $step_badge = 'Skipped';
                                        $step_meta = 'Processed: ' . pr_tracker_datetime($step['completed_at']) . ' | Interval from previous step: ' . pr_tracker_duration($stage_cursor, $step['completed_at']);
                                        if (!empty($step['remarks'])) {
                                            $step_meta .= ' | Note: ' . $step['remarks'];
                                        }
                                        $step_class = 'pm-tracker-step-completed';
                                        $step_icon = 'fa-forward';
                                        $stage_cursor = $step['completed_at'];
                                    } else {
                                        $step_meta = !empty($step['blocking_stage_name'])
                                            ? ('Blocked by: ' . $step['blocking_stage_name'])
                                            : ('Waiting assignment: ' . $step['pending_actor']);
                                    }
                                    ?>
                                    <div class="pm-tracker-step <?php echo $step_class; ?>" data-step-order="<?php echo count($core_steps) + $offset + 1; ?>">
                                        <div class="pm-tracker-step-marker">
                                            <span class="pm-tracker-step-number"><?php echo count($core_steps) + $offset + 1; ?></span>
                                            <?php if ($offset < count($process_flow_steps) - 1): ?><span class="pm-tracker-step-line"></span><?php endif; ?>
                                        </div>
                                        <div class="pm-tracker-step-body">
                                            <div class="pm-tracker-step-top">
                                                <div>
                                                    <div class="pm-tracker-step-title"><i class="fa <?php echo $step_icon; ?>"></i> <?php echo htmlspecialchars($step['title']); ?></div>
                                                    <div class="pm-tracker-step-desc"><?php echo htmlspecialchars($step['description']); ?></div>
                                                </div>
                                                <span class="pm-tracker-step-badge state-<?php echo $step_state; ?>"><?php echo htmlspecialchars($step_badge); ?></span>
                                            </div>
                                            <div class="pm-tracker-step-meta"><?php echo htmlspecialchars($step_meta); ?></div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-md-5">
                <div class="pm-panel">
                    <div class="pm-panel-header">
                        <span><i class="fa fa-clock-o"></i> Activity &amp; Comments</span>
                        <span class="badge-count"><?php echo count($timeline); ?></span>
                    </div>
                    <div class="pm-tracker-log-list">
                        <?php if (!empty($timeline)): ?>
                            <?php foreach ($timeline as $entry): ?>
                                <div class="pm-tracker-log-item <?php echo $entry['class']; ?>">
                                    <div class="pm-tracker-log-icon"><i class="fa <?php echo $entry['icon']; ?>"></i></div>
                                    <div class="pm-tracker-log-content">
                                        <div class="pm-tracker-log-title"><?php echo htmlspecialchars($entry['title']); ?></div>
                                        <div class="pm-tracker-log-summary"><?php echo nl2br(htmlspecialchars($entry['summary'])); ?></div>
                                        <div class="pm-tracker-log-meta"><?php echo htmlspecialchars($entry['who']); ?> • <?php echo pr_tracker_datetime($entry['when']); ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="pm-tracker-empty">No activity has been recorded yet.</div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pm-panel">
                    <div class="pm-panel-header"><i class="fa fa-list-ul"></i> Items Summary</div>
                    <div class="pm-panel-body-flush">
                        <div class="table-responsive">
                            <table class="pm-table">
                                <thead>
                                    <tr>
                                        <th style="width:8%;">#</th>
                                        <th>Item</th>
                                        <th style="width:18%;">Qty</th>
                                        <th style="width:20%;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php if (!empty($display_items)): ?>
                                    <?php foreach ($display_items as $index => $item): ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td><?php echo htmlspecialchars($item->item_name ?? '—'); ?></td>
                                            <td><?php echo number_format((float) $item->quantity, 0); ?> <?php echo htmlspecialchars($item->unit ?? ''); ?></td>
                                            <td><?php echo pr_format_money($item->total_price ?? 0); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if ($remaining_items > 0): ?>
                                        <tr>
                                            <td colspan="2"><span class="text-muted">+ <?php echo $remaining_items; ?> more item(s)</span></td>
                                            <td colspan="2" class="text-right text-muted">Included in total</td>
                                        </tr>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted">No items recorded on this request.</td>
                                    </tr>
                                <?php endif; ?>
                                </tbody>
                                <tfoot>
                                    <tr>
                                        <td colspan="3" class="text-right">Total</td>
                                        <td><?php echo pr_format_money($tracker_total); ?></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="pm-tracker-next">
            <i class="fa fa-info-circle"></i>
            <div>
                <strong>What happens next?</strong>
                <div>
                    <?php
                    $current_route = null;
                    foreach ($workflow_routes as $route) {
                        if (!empty($route->is_current_route)) {
                            $current_route = $route;
                            break;
                        }
                    }
                    ?>
                    <?php if ($pr->overall_status === PR_STATUS_RETURNED): ?>
                        This request was returned for revision. Update the PR, then re-submit it so the flow can continue.
                    <?php elseif ($pr->overall_status === PR_STATUS_REJECTED): ?>
                        This request was rejected. Review the recorded remarks in the activity log before reworking the request.
                    <?php elseif (!empty($workflow_blockers['current_step_warning']) && !empty($workflow_blockers['current_step_label'])): ?>
                        The workflow was reopened at <strong><?php echo htmlspecialchars($workflow_blockers['current_step_label']); ?></strong> because a completed RFQ milestone was altered. Resolve that checkpoint first before later stages can continue.
                    <?php elseif ($current_route): ?>
                        The request is currently waiting at <strong><?php echo htmlspecialchars($current_route->stage_name); ?></strong>. Once this stage is completed, it automatically unlocks the next process-flow stage.
                    <?php elseif ((int) $pr->current_stage === (int) PR_STAGE_BAC_REVIEW): ?>
                        The request is waiting for BAC Secretariat review and PR number assignment.
                    <?php else: ?>
                        The request is currently waiting at <strong><?php echo htmlspecialchars(pr_get_stage_label($pr->current_stage)); ?></strong>. Once that stage is completed, the next approval level begins.
                    <?php endif; ?>
                </div>
            </div>
        </div>
</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var prId = <?php echo (int) $pr->id; ?>;
    var list = document.getElementById('process-flow-stage-list');
    var toggle = document.getElementById('process-flow-sort-toggle');
    var attentionButtons = Array.prototype.slice.call(document.querySelectorAll('.btn-toggle-pr-attention'));

    function postAttention(url, callback) {
        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
            body: ''
        })
        .then(function (response) { return response.json(); })
        .then(callback);
    }

    attentionButtons.forEach(function (button) {
        button.addEventListener('click', function () {
            var mode = button.getAttribute('data-mode');
            button.disabled = true;
            postAttention('<?php echo admin_url('procurement_request/purchase_request/'); ?>' + (mode === 'read' ? 'mark_read/' : 'mark_unread/') + prId, function (res) {
                button.disabled = false;
                if (res.success) {
                    if (mode === 'unread') {
                        window.location.href = '<?php echo admin_url('procurement_request/purchase_request/pending_approvals'); ?>';
                    } else {
                        location.reload();
                    }
                } else {
                    alert(res.message || 'Unable to update review state right now.');
                }
            });
        });
    });

    if (!list || !toggle) {
        return;
    }

    var buttons = Array.prototype.slice.call(toggle.querySelectorAll('[data-sort-direction]'));

    function refreshStepLines() {
        var cards = Array.prototype.slice.call(list.querySelectorAll('.pm-tracker-step'));
        cards.forEach(function (card, index) {
            var line = card.querySelector('.pm-tracker-step-line');
            if (!line) {
                return;
            }
            line.style.display = index === cards.length - 1 ? 'none' : '';
        });
    }

    function setActiveButton(direction) {
        buttons.forEach(function (button) {
            var isActive = button.getAttribute('data-sort-direction') === direction;
            button.classList.toggle('btn-info', isActive);
            button.classList.toggle('btn-default', !isActive);
        });
    }

    function sortStages(direction) {
        var cards = Array.prototype.slice.call(list.querySelectorAll('.pm-tracker-step'));
        cards.sort(function (a, b) {
            var aOrder = parseInt(a.getAttribute('data-step-order') || '0', 10);
            var bOrder = parseInt(b.getAttribute('data-step-order') || '0', 10);
            return direction === 'desc' ? bOrder - aOrder : aOrder - bOrder;
        });

        cards.forEach(function (card) {
            list.appendChild(card);
        });

        refreshStepLines();
        setActiveButton(direction);
    }

    buttons.forEach(function (button) {
        button.addEventListener('click', function () {
            sortStages(button.getAttribute('data-sort-direction'));
        });
    });

    sortStages('desc');
});
</script>
<?php init_tail(); ?>
