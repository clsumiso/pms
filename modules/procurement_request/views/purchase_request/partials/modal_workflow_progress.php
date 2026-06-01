<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="pr-modal-section">
    <?php if (!empty($workflow_steps)): ?>
        <?php $can_view_workflow_interval_metrics = !empty($can_view_workflow_interval_metrics); ?>
        <?php $workflow_cursor = !empty($pr->created_at) ? $pr->created_at : date('Y-m-d H:i:s'); ?>
        <?php foreach ($workflow_steps as $workflow_step): ?>
        <?php
            if ((string) ($workflow_step->step_code ?? '') === 'internal_audit') {
                continue;
            }

            $interval_text = '';
            if (in_array($workflow_step->status, ['completed', 'skipped'], true) && !empty($workflow_step->completed_at)) {
                $interval_text = 'Processed: ' . pr_tracker_datetime($workflow_step->completed_at)
                    . ' | Interval from previous step: ' . pr_tracker_duration($workflow_cursor, $workflow_step->completed_at);
                $workflow_cursor = $workflow_step->completed_at;
            } elseif ($workflow_step->status === 'current') {
                $active_from = !empty($workflow_step->activated_at) ? $workflow_step->activated_at : $workflow_cursor;
                $interval_text = 'Activated: ' . pr_tracker_datetime($active_from)
                    . ' | Elapsed in this step: ' . pr_tracker_duration($active_from);
            } elseif ($workflow_step->status === 'returned') {
                $active_from = !empty($workflow_step->activated_at) ? $workflow_step->activated_at : $workflow_cursor;
                $interval_text = 'Returned while active | Elapsed in this step: ' . pr_tracker_duration($active_from);
            } else {
                $interval_text = 'Waiting on prior step since: ' . pr_tracker_datetime($workflow_cursor);
            }
            $step_class = 'pending-step';
            if (!empty($workflow_step->is_warning_state) || $workflow_step->status === 'current') {
                $step_class = 'active';
            } elseif (in_array($workflow_step->status, ['completed', 'skipped'], true)) {
                $step_class = 'done';
            } elseif ($workflow_step->status === 'returned') {
                $step_class = 'returned-step';
            } elseif ($workflow_step->status === 'rejected') {
                $step_class = 'rejected-step';
            }
        ?>
        <div class="pm-tracker-step <?php echo $step_class; ?>">
            <div class="pm-tracker-dot"></div>
            <div class="pm-tracker-label">
                <span><?php echo htmlspecialchars($workflow_step->step_label); ?></span>
                <small class="text-muted" style="display:block;">
                    <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $workflow_step->role_required ?: 'system'))); ?>
                    <?php if (!empty($workflow_step->assigned_user_names)): ?>
                        | <?php echo htmlspecialchars(implode(', ', $workflow_step->assigned_user_names)); ?>
                    <?php endif; ?>
                </small>
                <?php if (in_array($workflow_step->status, ['completed', 'skipped'], true)): ?>
                    <small class="text-success"><i class="fa fa-check"></i> <?php echo htmlspecialchars(ucfirst($workflow_step->status)); ?></small>
                <?php elseif (!empty($workflow_step->is_warning_state)): ?>
                    <small class="text-warning"><i class="fa fa-exclamation-triangle"></i> Reopened / Altered</small>
                <?php elseif ($workflow_step->status === 'current'): ?>
                    <small class="text-warning"><i class="fa fa-circle"></i> Current</small>
                <?php elseif ($workflow_step->status === 'returned'): ?>
                    <small class="text-warning"><i class="fa fa-undo"></i> Returned</small>
                <?php else: ?>
                    <small class="text-muted"><i class="fa fa-clock-o"></i> Pending</small>
                <?php endif; ?>
                <?php if ($can_view_workflow_interval_metrics): ?>
                <small class="text-muted" style="display:block; margin-top:2px;">
                    <i class="fa fa-hourglass-half"></i> <?php echo htmlspecialchars($interval_text); ?>
                </small>
                <?php endif; ?>
                <?php if (!empty($workflow_step->deadline_at) && in_array($workflow_step->deadline_status, ['on_track', 'warning', 'overdue'], true)): ?>
                    <small class="text-<?php echo $workflow_step->deadline_status === 'overdue' ? 'danger' : ($workflow_step->deadline_status === 'warning' ? 'warning' : 'info'); ?>" style="display:block; margin-top:2px;">
                        <i class="fa fa-hourglass-half"></i>
                        <?php echo htmlspecialchars($workflow_step->deadline_message); ?>
                        Deadline: <?php echo date('M d, Y h:i A', strtotime($workflow_step->deadline_at)); ?>
                    </small>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php else: ?>
        <?php foreach (pr_get_stages() as $stage_id => $info): ?>
        <div class="pm-tracker-step <?php echo ((int) $pr->current_stage === (int) $stage_id) ? 'active' : (((int) $pr->current_stage > (int) $stage_id) ? 'done' : 'pending-step'); ?>">
            <div class="pm-tracker-dot"></div>
            <div class="pm-tracker-label">
                <span><?php echo htmlspecialchars($info['label']); ?></span>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
