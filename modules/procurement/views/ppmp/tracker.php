<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$has_control_number = !empty($ppmp->control_number);
$display_reference = $has_control_number ? $ppmp->control_number : 'Pending FMS Certification';
$tracker_total = (float) ($ppmp->total_amount > 0 ? $ppmp->total_amount : $ppmp->estimated_budget);
$submitted_at = !empty($ppmp->submitted_at) ? $ppmp->submitted_at : $ppmp->created_at;
$has_unresolved_review_items = !empty($review_summary['has_unresolved_items']);
$unresolved_review_count = (int) ($review_summary['count'] ?? 0);
$resolved_review_count = 0;
if ($ppmp->ppmp_type === PPMP_TYPE_SUPPLEMENTAL && !empty($items)) {
    foreach ($items as $tracker_item) {
        if ((string) ($tracker_item['review_status'] ?? 'pending') === 'resolved') {
            $resolved_review_count++;
        }
    }
}
$purchase_request_ready = (int) $ppmp->current_stage === PPMP_STAGE_COMPLETED
    && $ppmp->overall_status === PPMP_STATUS_APPROVED
    && !$has_unresolved_review_items;
$current_status_label = procurement_get_stage_label($ppmp->current_stage);
$current_status_class = 'pm-tracker-status-review';
$current_status_icon = 'fa-hourglass-half';

if ($ppmp->overall_status === PPMP_STATUS_APPROVED && $purchase_request_ready) {
    $current_status_label = !empty($purchase_request) ? 'Purchase Request Created' : 'Approved and Completed';
    $current_status_class = 'pm-tracker-status-approved';
    $current_status_icon = !empty($purchase_request) ? 'fa-check-square-o' : 'fa-check-circle';
} elseif ($ppmp->overall_status === PPMP_STATUS_APPROVED && (int) $ppmp->current_stage === PPMP_STAGE_COMPLETED && $has_unresolved_review_items) {
    $current_status_label = 'Waiting for BAC Item Resolution';
    $current_status_class = 'pm-tracker-status-returned';
    $current_status_icon = 'fa-warning';
} elseif ($ppmp->overall_status === PPMP_STATUS_RETURNED) {
    $current_status_label = 'Returned for Revision';
    $current_status_class = 'pm-tracker-status-returned';
    $current_status_icon = 'fa-undo';
} elseif ($ppmp->overall_status === PPMP_STATUS_REJECTED) {
    $current_status_label = 'Rejected';
    $current_status_class = 'pm-tracker-status-rejected';
    $current_status_icon = 'fa-times-circle';
} elseif ((int) $ppmp->current_stage === PPMP_STAGE_DRAFT) {
    $current_status_label = 'Draft';
    $current_status_class = 'pm-tracker-status-draft';
    $current_status_icon = 'fa-pencil-square-o';
}

if (!function_exists('tracker_find_stage_event')) {
    function tracker_find_stage_event($approval_history, $stage_id)
    {
        foreach ($approval_history as $approval) {
            if ((int) $approval['stage_id'] === (int) $stage_id) {
                return $approval;
            }
        }

        return null;
    }
}

if (!function_exists('tracker_find_stage_completed_at')) {
    function tracker_find_stage_completed_at($ppmp, $approval_history, $stage_id)
    {
        if ((int) $stage_id === (int) PPMP_STAGE_ENDUSER_SIGNED) {
            return !empty($ppmp->enduser_signed_at) ? $ppmp->enduser_signed_at : (!empty($ppmp->submitted_at) ? $ppmp->submitted_at : null);
        }

        $event = tracker_find_stage_event($approval_history, $stage_id);
        if (!empty($event['created_at']) && in_array(($event['action'] ?? ''), ['approved', 'skipped'], true)) {
            return $event['created_at'];
        }

        return null;
    }
}

$tracker_steps = [
    [
        'stage_id' => PPMP_STAGE_ENDUSER_SIGNED,
        'title' => 'Requestor Submission',
        'description' => 'The end user signs and submits the PPMP/Supplemental PPMP with the required item lines and budget details.',
        'icon' => 'fa-pencil-square-o',
        'pending_actor' => $ppmp->staff_name,
    ],
    [
        'stage_id' => PPMP_STAGE_DEPT_HEAD,
        'title' => 'Department Head Review',
        'description' => 'Department head checks the request before it proceeds to BAC Secretariat.',
        'icon' => 'fa-sitemap',
        'pending_actor' => 'Assigned Department Head',
    ],
    [
        'stage_id' => PPMP_STAGE_BAC_SECRETARIAT,
        'title' => 'BAC Secretariat Review',
        'description' => 'BAC Secretariat reviews the request details and prepares the initial procurement handling.',
        'icon' => 'fa-search',
        'pending_actor' => 'BAC Secretariat',
    ],
    [
        'stage_id' => PPMP_STAGE_FUND_VERIFICATION,
        'title' => 'Fund Verification',
        'description' => 'Funding source and available allocation are verified before financial certification.',
        'icon' => 'fa-money',
        'pending_actor' => 'Fund Verification',
    ],
    [
        'stage_id' => PPMP_STAGE_FMS,
        'title' => 'FMS Certification',
        'description' => procurement_ppmp_stage_enabled(PPMP_STAGE_VP_RECOMMENDING)
            ? 'Financial Management Services certifies fund availability for the request.'
            : (procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT)
                ? 'Financial Management Services certifies fund availability before University President approval.'
                : 'Financial Management Services certifies fund availability before completion.'),
        'icon' => 'fa-bank',
        'pending_actor' => 'Financial Management Services',
    ],
    [
        'stage_id' => PPMP_STAGE_VP_RECOMMENDING,
        'title' => 'Vice President Recommendation',
        'description' => 'The concerned Vice President reviews and recommends the request.',
        'icon' => 'fa-user-circle',
        'pending_actor' => 'Concerned Vice President',
    ],
    [
        'stage_id' => PPMP_STAGE_PRESIDENT,
        'title' => 'University President Approval',
        'description' => 'The University President gives the final approval or returns the request for further action.',
        'icon' => 'fa-university',
        'pending_actor' => 'University President',
    ],
];
$tracker_steps = array_values(array_filter($tracker_steps, function ($step) {
    return procurement_ppmp_stage_visible_in_progress((int) $step['stage_id']);
}));

$timeline = [];
foreach ($comments as $comment) {
    if (isset($comment['action_type']) && $comment['action_type'] !== 'comment') {
        continue;
    }

    $timeline[] = [
        'type' => 'comment',
        'title' => 'Comment Added',
        'summary' => $comment['comment'],
        'who' => $comment['staff_name'],
        'when' => $comment['created_at'],
        'icon' => 'fa-commenting',
        'class' => 'pm-tracker-log-comment',
    ];
}
foreach ($approval_history as $approval) {
    $action = $approval['action'];
    $title = ucfirst($action);
    $summary = $approval['comment'];
    $class = 'pm-tracker-log-comment';
    $icon = 'fa-check-circle';

    if ($action === 'approved') {
        $title = 'Approved at ' . procurement_get_stage_label($approval['stage_id']);
        $summary = !empty($summary) ? $summary : 'Request moved to the next approval stage.';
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
    } elseif ($action === 'skipped') {
        $title = 'Step Skipped at ' . procurement_get_stage_label($approval['stage_id']);
        $summary = !empty($summary) ? $summary : 'This step was skipped by the BAC Secretariat.';
        $class = 'pm-tracker-log-comment';
        $icon = 'fa-forward';
    }

    $timeline[] = [
        'type' => 'approval',
        'title' => $title,
        'summary' => $summary,
        'who' => $approval['staff_name'],
        'when' => $approval['created_at'],
        'icon' => $icon,
        'class' => $class,
    ];
}
foreach ($attachments as $attachment) {
    $timeline[] = [
        'type' => 'attachment',
        'title' => 'Document Attached',
        'summary' => $attachment['original_name'],
        'who' => $attachment['uploader_name'],
        'when' => $attachment['created_at'],
        'icon' => 'fa-paperclip',
        'class' => 'pm-tracker-log-attachment',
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
        echo procurement_page_header([
            'title' => 'PPMP Request Tracker',
            'subtitle' => 'Summary, approval progress, and request activity for this PPMP/Supplemental PPMP',
            'icon' => 'fa-map-signs',
            'actions' => '<a href="' . admin_url('procurement/ppmp') . '" class="btn btn-sm"><i class="fa fa-arrow-left"></i> Back</a> '
                . '<a href="' . admin_url('procurement/ppmp/view/' . $ppmp->id) . '" class="btn btn-sm"><i class="fa fa-file-text-o"></i> Full Record</a>'
        ]);
        ?>

        <?php if ($has_unresolved_review_items): ?>
        <div class="pm-panel" style="margin-bottom:20px; border-left:4px solid #d27b20;">
            <div class="pm-panel-body">
                <div style="font-size:15px; font-weight:700; color:#8a5a00; margin-bottom:4px;">
                    <i class="fa fa-warning"></i> Non-CSE Review Still Pending
                </div>
                <div class="text-muted">
                    <?php echo $unresolved_review_count; ?> supplemental item<?php echo $unresolved_review_count === 1 ? ' is' : 's are'; ?> still waiting for BAC review, mapping, or acceptance.
                </div>
                <div style="margin-top:6px; color:#5f6368;">
                    Purchase Request creation remains blocked until BAC accepts or maps all Non-CSE items linked to this PPMP.
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="pm-panel pm-tracker-summary-panel">
            <div class="pm-panel-body">
                <div class="row">
                    <div class="col-md-8">
                        <div class="pm-tracker-kicker">PPMP / Supplemental PPMP Request Reference</div>
                        <div class="pm-tracker-ref"><?php echo htmlspecialchars($display_reference); ?></div>
                        <div class="pm-tracker-title"><?php echo htmlspecialchars($ppmp->project_purpose); ?></div>
                        <div class="pm-tracker-badges">
                            <span class="pm-tracker-chip"><i class="fa fa-calendar"></i> Filed <?php echo date('F j, Y', strtotime($submitted_at)); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-user"></i> <?php echo htmlspecialchars($ppmp->staff_name); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-building"></i> <?php echo htmlspecialchars($ppmp->department_name ?: 'Unassigned Department'); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-hashtag"></i> <?php echo htmlspecialchars($ppmp->cost_center ?: 'No Cost Center'); ?></span>
                            <span class="pm-tracker-chip"><i class="fa fa-tag"></i> <?php echo $ppmp->ppmp_type === PPMP_TYPE_COMMON ? 'COMMON' : 'SUPPLEMENTAL'; ?></span>
                        </div>
                        <?php if (!$has_control_number): ?>
                        <div class="pm-tracker-note">
                            <i class="fa fa-info-circle"></i> Control number is generated right after FMS Certification is approved.
                        </div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <div class="pm-tracker-status-card">
                            <div class="pm-tracker-status-label">Current Status</div>
                            <div class="pm-tracker-status-pill <?php echo $current_status_class; ?>">
                                <i class="fa <?php echo $current_status_icon; ?>"></i> <?php echo htmlspecialchars($current_status_label); ?>
                            </div>
                            <div class="pm-tracker-stage">Current workflow stage: <?php echo htmlspecialchars(procurement_get_stage_label($ppmp->current_stage)); ?></div>
                            <?php if ($ppmp->ppmp_type === PPMP_TYPE_SUPPLEMENTAL): ?>
                            <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
                                <span class="pm-tracker-chip" style="background:#fff4df; color:#8a5a00;">
                                    <i class="fa fa-warning"></i> Pending Review: <?php echo (int) $unresolved_review_count; ?>
                                </span>
                                <span class="pm-tracker-chip" style="background:#edf7ee; color:#25633a;">
                                    <i class="fa fa-check-circle"></i> Resolved: <?php echo (int) $resolved_review_count; ?>
                                </span>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($attention_state['is_actionable'])): ?>
                            <div class="pm-tracker-note" style="margin-top:10px;">
                                <i class="fa <?php echo !empty($attention_state['is_unread']) ? 'fa-circle' : 'fa-check-circle'; ?>" style="color:<?php echo !empty($attention_state['is_unread']) ? '#d9534f' : '#2d7f1f'; ?>;"></i>
                                <?php echo !empty($attention_state['is_unread']) ? 'This PPMP is marked as NEW for you.' : 'This PPMP has already been reviewed by you for the current stage.'; ?>
                                <div style="margin-top:8px;">
                                    <?php if (!empty($attention_state['can_mark_unread'])): ?>
                                    <button type="button" class="btn btn-default btn-xs btn-toggle-ppmp-attention" data-mode="unread">
                                        <i class="fa fa-circle-o"></i> Mark as Unread
                                    </button>
                                    <?php elseif (!empty($attention_state['can_mark_read'])): ?>
                                    <button type="button" class="btn btn-default btn-xs btn-toggle-ppmp-attention" data-mode="read">
                                        <i class="fa fa-check-circle-o"></i> Mark as Read
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="pm-tracker-total-label">Total Amount</div>
                            <div class="pm-tracker-total"><?php echo procurement_format_money($tracker_total); ?></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (!empty($attention_notification_log)): ?>
        <div class="pm-panel">
            <div class="pm-panel-header"><i class="fa fa-bell"></i> Recent Attention Notifications</div>
            <div class="pm-panel-body">
                <p class="text-muted" style="margin-bottom:12px;">Latest bell notifications sent while this PPMP moved between approval stages.</p>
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

        <div class="row">
            <div class="col-md-7">
                <div class="pm-panel">
                    <div class="pm-panel-header"><i class="fa fa-random"></i> Procurement Approval Flow</div>
                    <div class="pm-panel-body">
                        <div class="pm-tracker-steps">
                            <?php $stage_cursor = !empty($ppmp->created_at) ? $ppmp->created_at : $submitted_at; ?>
                            <?php foreach ($tracker_steps as $index => $step): ?>
                                <?php
                                $event = tracker_find_stage_event($approval_history, $step['stage_id']);
                                $completed_at = tracker_find_stage_completed_at($ppmp, $approval_history, $step['stage_id']);
                                $step_state = 'pending';
                                $step_badge = 'Pending';
                                $step_meta = 'Waiting for prior approvals.';
                                $step_class = 'pm-tracker-step-pending';
                                $step_icon = $step['icon'];

                                if (!empty($completed_at)) {
                                    $step_state = 'completed';
                                    $step_badge = 'Completed';
                                    $step_class = 'pm-tracker-step-completed';
                                    $step_icon = 'fa-check';
                                    $actor = !empty($event['staff_name']) ? $event['staff_name'] : $step['pending_actor'];
                                    $step_meta = $actor . ' • Processed: ' . procurement_tracker_datetime($completed_at) . ' | Waited: ' . procurement_tracker_duration($stage_cursor, $completed_at);
                                    if (!empty($event['action']) && $event['action'] === 'skipped') {
                                        $step_badge = 'Skipped';
                                        $step_icon = 'fa-forward';
                                        $step_meta = $actor . ' (BAC) skipped this step • ' . procurement_tracker_datetime($completed_at);
                                    }
                                    $stage_cursor = $completed_at;
                                } elseif ($ppmp->overall_status === PPMP_STATUS_RETURNED && (((int) $ppmp->current_stage === (int) $step['stage_id']) || ((int) $ppmp->current_stage === PPMP_STAGE_DRAFT && (int) $step['stage_id'] === PPMP_STAGE_ENDUSER_SIGNED))) {
                                    $step_state = 'returned';
                                    $step_badge = 'Returned';
                                    $step_meta = 'Returned to this level for revision. | Waiting: ' . procurement_tracker_duration($stage_cursor);
                                    $step_class = 'pm-tracker-step-returned';
                                    $step_icon = 'fa-undo';
                                } elseif ($ppmp->overall_status === PPMP_STATUS_REJECTED && (((int) $ppmp->current_stage === (int) $step['stage_id']) || ((int) $ppmp->current_stage === PPMP_STAGE_DRAFT && (int) $step['stage_id'] === PPMP_STAGE_ENDUSER_SIGNED))) {
                                    $step_state = 'rejected';
                                    $step_badge = 'Rejected';
                                    $step_meta = 'Request was rejected and sent back. | Waiting: ' . procurement_tracker_duration($stage_cursor);
                                    $step_class = 'pm-tracker-step-rejected';
                                    $step_icon = 'fa-times';
                                } elseif (((int) $ppmp->current_stage === (int) $step['stage_id']) || ((int) $ppmp->current_stage === PPMP_STAGE_DRAFT && (int) $step['stage_id'] === PPMP_STAGE_ENDUSER_SIGNED)) {
                                    $step_state = 'current';
                                    $step_badge = 'In Progress';
                                    $step_meta = 'Current assignee: ' . $step['pending_actor'] . ' | Waiting: ' . procurement_tracker_duration($stage_cursor);
                                    $step_class = 'pm-tracker-step-current';
                                    $step_icon = 'fa-hourglass-half';
                                }
                                ?>
                            <div class="pm-tracker-step <?php echo $step_class; ?>">
                                <div class="pm-tracker-step-marker">
                                    <span class="pm-tracker-step-number"><?php echo $index + 1; ?></span>
                                    <?php if ($index < count($tracker_steps) - 1): ?><span class="pm-tracker-step-line"></span><?php endif; ?>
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

                            <div class="pm-tracker-step <?php echo !empty($purchase_request) ? 'pm-tracker-step-completed' : ($purchase_request_ready ? 'pm-tracker-step-current' : ($has_unresolved_review_items ? 'pm-tracker-step-returned' : 'pm-tracker-step-pending')); ?>">
                                <div class="pm-tracker-step-marker">
                                    <span class="pm-tracker-step-number"><?php echo count($tracker_steps) + 1; ?></span>
                                </div>
                                <div class="pm-tracker-step-body">
                                    <div class="pm-tracker-step-top">
                                        <div>
                                            <div class="pm-tracker-step-title"><i class="fa <?php echo !empty($purchase_request) ? 'fa-check-square-o' : ($purchase_request_ready ? 'fa-cart-plus' : ($has_unresolved_review_items ? 'fa-warning' : 'fa-lock')); ?>"></i> Purchase Request Creation</div>
                                            <div class="pm-tracker-step-desc">The requestor may create the Purchase Request only after the PPMP/Supplemental PPMP is fully approved.</div>
                                        </div>
                                        <span class="pm-tracker-step-badge state-<?php echo !empty($purchase_request) ? 'completed' : ($purchase_request_ready ? 'current' : ($has_unresolved_review_items ? 'returned' : 'pending')); ?>">
                                            <?php echo !empty($purchase_request) ? 'Created' : ($purchase_request_ready ? 'Ready' : ($has_unresolved_review_items ? 'Blocked' : 'Locked')); ?>
                                        </span>
                                    </div>
                                    <div class="pm-tracker-step-meta">
                                        <?php if (!empty($purchase_request)): ?>
                                            PR record #<?php echo (int) $purchase_request->id; ?> created on <?php echo procurement_tracker_datetime($purchase_request->created_at); ?> | Waited: <?php echo procurement_tracker_duration($stage_cursor, $purchase_request->created_at); ?>.
                                        <?php elseif ($purchase_request_ready): ?>
                                            This PPMP is complete. The requestor may now create a Purchase Request. | Waiting: <?php echo procurement_tracker_duration($stage_cursor); ?>.
                                        <?php elseif ($has_unresolved_review_items): ?>
                                            BAC must still resolve <?php echo $unresolved_review_count; ?> Non-CSE item<?php echo $unresolved_review_count === 1 ? '' : 's'; ?> before the requestor can create the Purchase Request.
                                        <?php else: ?>
                                            This step remains locked until all required approvals are completed.
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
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
                                    <div class="pm-tracker-log-meta"><?php echo htmlspecialchars($entry['who']); ?> • <?php echo procurement_tracker_datetime($entry['when']); ?></div>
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
                                        <th style="width:18%;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($display_items)): ?>
                                        <?php foreach ($display_items as $index => $item): ?>
                                            <?php
                                            $item_name = $ppmp->ppmp_type === PPMP_TYPE_COMMON ? ($item['item_description'] ?? '—') : ($item['product_name'] ?? '—');
                                            $item_unit = $ppmp->ppmp_type === PPMP_TYPE_COMMON ? ($item['group_name'] ?? '') : ($item['unit'] ?? '');
                                            $item_attachment_count = $ppmp->ppmp_type === PPMP_TYPE_COMMON ? 0 : (int) ($item['attachment_count'] ?? 0);
                                            ?>
                                        <tr>
                                            <td><?php echo $index + 1; ?></td>
                                            <td>
                                                <?php echo htmlspecialchars($item_name); ?>
                                                <?php if ($item_attachment_count > 0): ?>
                                                <div class="text-muted" style="font-size:11px;"><i class="fa fa-paperclip"></i> <?php echo $item_attachment_count; ?> attachment<?php echo $item_attachment_count > 1 ? 's' : ''; ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo (int) $item['quantity']; ?> <?php echo htmlspecialchars($item_unit); ?></td>
                                            <td><?php echo procurement_format_money($item['total_price']); ?></td>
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
                                        <td><?php echo procurement_format_money($tracker_total); ?></td>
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
                    <?php if (!empty($purchase_request)): ?>
                        The Purchase Request linked to this PPMP has already been created. You may proceed with the downstream purchase process.
                    <?php elseif ($purchase_request_ready): ?>
                        This PPMP has completed all approval stages. The requestor may now create the Purchase Request.
                    <?php elseif ($has_unresolved_review_items): ?>
                        This PPMP already finished the approval flow, but PR creation is still blocked because <?php echo $unresolved_review_count; ?> Non-CSE item<?php echo $unresolved_review_count === 1 ? ' remains' : 's remain'; ?> unresolved at BAC review level.
                    <?php elseif ($ppmp->overall_status === PPMP_STATUS_RETURNED): ?>
                        This request was returned for revision. Update the PPMP, then re-submit it so the workflow can continue.
                    <?php elseif ($ppmp->overall_status === PPMP_STATUS_REJECTED): ?>
                        This request was rejected at the current workflow stage. Review the remarks in the activity log before reworking the request.
                    <?php else: ?>
                        The request is currently waiting at <strong><?php echo htmlspecialchars(procurement_get_stage_label($ppmp->current_stage)); ?></strong>. Once that stage is completed, it automatically moves to the next approval level.
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
$(function(){
    var ppmpId = <?php echo (int) $ppmp->id; ?>;
    $('.btn-toggle-ppmp-attention').on('click', function(){
        var mode = $(this).data('mode');
        var $btn = $(this);
        $btn.prop('disabled', true);
        $.post(admin_url + 'procurement/ppmp/' + (mode === 'read' ? 'mark_read/' : 'mark_unread/') + ppmpId, {}, function(response){
            var res = JSON.parse(response);
            if (res.success) {
                if (mode === 'unread') {
                    window.location.href = admin_url + 'procurement/ppmp/pending_approvals';
                } else {
                    location.reload();
                }
            } else {
                alert_float('danger', res.message || 'Unable to update review state.');
                $btn.prop('disabled', false);
            }
        });
    });
});
</script>
<?php init_tail(); ?>
