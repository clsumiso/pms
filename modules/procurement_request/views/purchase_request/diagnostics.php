<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="panel_s">
                    <div class="panel-body">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:15px;">
                            <div>
                                <h4 class="no-margin">PR Diagnostics</h4>
                                <p class="text-muted" style="margin:6px 0 0;">
                                    PR #<?php echo htmlspecialchars($pr->pr_number ?: 'Draft'); ?>:
                                    <?php echo htmlspecialchars($pr->general_description ?: 'Purchase Request'); ?>
                                </p>
                            </div>
                            <div>
                                <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $pr->id); ?>" class="btn btn-default">
                                    <i class="fa fa-arrow-left"></i> Back to PR View
                                </a>
                            </div>
                        </div>

                        <?php if (!empty($workflow_blockers)): ?>
                        <div class="alert alert-<?php echo !empty($workflow_blockers['is_clear']) ? 'success' : 'warning'; ?>">
                            <strong><?php echo htmlspecialchars($workflow_blockers['headline']); ?></strong>
                            <?php echo htmlspecialchars($workflow_blockers['message']); ?>
                            <?php if (!empty($workflow_blockers['assigned_names'])): ?>
                                Assigned to: <?php echo htmlspecialchars(implode(', ', $workflow_blockers['assigned_names'])); ?>.
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($context_mismatch)): ?>
                        <div class="alert alert-warning" style="margin-bottom:15px;">
                            <strong><?php echo htmlspecialchars($context_mismatch['headline']); ?></strong>
                            <?php echo htmlspecialchars($context_mismatch['message']); ?><br>
                            <small>
                                PR Department Context:
                                <?php echo htmlspecialchars(trim(($context_mismatch['department_program'] ?? '') . ' / ' . ($context_mismatch['department_office'] ?? '')) ?: 'N/A'); ?>
                                |
                                Requestor Hierarchy Context:
                                <?php echo htmlspecialchars(trim(($context_mismatch['requestor_program'] ?? '') . ' / ' . ($context_mismatch['requestor_office'] ?? '')) ?: 'N/A'); ?>
                            </small>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($requestor_assignment_sync['is_visible']) || (!empty($requestor_assignment_sync['is_requestor']) && !empty($requestor_assignment_sync['is_ambiguous']))): ?>
                        <div class="alert alert-info" style="margin-bottom:15px;">
                            <strong>Requestor Assignment Sync</strong>
                            <?php echo htmlspecialchars($requestor_assignment_sync['message'] ?? ''); ?>
                            <?php if (empty($requestor_assignment_sync['is_ambiguous'])): ?>
                                <br>
                                <small>
                                    Current PR context:
                                    <?php echo htmlspecialchars($requestor_assignment_sync['current_department_name'] ?? 'N/A'); ?>
                                    |
                                    Active assignment:
                                    <?php echo htmlspecialchars(trim(($requestor_assignment_sync['new_program_name'] ?? '') . ' / ' . ($requestor_assignment_sync['new_office_name'] ?? '') . ' / ' . ($requestor_assignment_sync['new_department_name'] ?? ''))); ?>
                                </small>
                                <?php if (!empty($requestor_assignment_sync['eligible_routes'])): ?>
                                    <br><small>Eligible unfinished stages: <?php echo htmlspecialchars(implode(', ', $requestor_assignment_sync['eligible_routes'])); ?>.</small>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <?php endif; ?>

                        <div class="alert alert-info" style="margin-bottom:15px;">
                            <strong>Legend:</strong>
                            `Current Step` marks the document most closely tied to the active workflow stage.
                            `Ready` means the saved record currently satisfies the module validation rules.
                            `Blocked` under Printable means the document either is not complete yet or your access/rule gate still prevents printing.
                        </div>

                        <div class="row">
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Current Step</strong><br>
                                    <?php echo htmlspecialchars($current_step->step_label ?? 'No active step'); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Lifecycle Completion</strong><br>
                                    <?php echo (int) ($lifecycle_validation['complete_count'] ?? 0); ?> /
                                    <?php echo (int) ($lifecycle_validation['total_count'] ?? 0); ?> checkpoints complete
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Pending Blockers</strong><br>
                                    <?php echo (int) ($workflow_blockers['pending_count'] ?? 0); ?> remaining
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($printable_activity_summary) && (int) ($printable_activity_summary['total'] ?? 0) > 0): ?>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Printable Clicks</strong><br>
                                    <?php echo (int) ($printable_activity_summary['total'] ?? 0); ?> recorded
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Last Print User</strong><br>
                                    <?php echo htmlspecialchars($printable_activity_summary['last_user'] ?? ''); ?>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="well well-sm">
                                    <strong>Last Print Time</strong><br>
                                    <?php echo !empty($printable_activity_summary['last_when']) ? date('M d, Y h:i A', strtotime($printable_activity_summary['last_when'])) : '—'; ?>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($step21_validation) || !empty($step23_validation)): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert <?php echo !empty($step21_validation['is_complete']) ? 'alert-success' : 'alert-warning'; ?>" style="margin-bottom:15px;">
                                    <strong>Step 21 - Award and PhilGEPS Documents</strong><br>
                                    <?php echo htmlspecialchars($step21_validation['detail'] ?? 'No Step 21 data available.'); ?>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert <?php echo !empty($step23_validation['is_complete']) ? 'alert-success' : 'alert-warning'; ?>" style="margin-bottom:15px;">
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

                        <?php if (!empty($hierarchy_resolution_checks)): ?>
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Hierarchy Resolution Check</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <p class="text-muted">
                                    This shows who the hierarchy resolver would assign for the current PR context using the request department, requestor, and ABC amount.
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Role</th>
                                                <th>Resolved Staff</th>
                                                <th>Source</th>
                                                <th>Program / Office</th>
                                                <th>Note</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($hierarchy_resolution_checks as $check): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($check['label'] ?? $check['role_code']); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($check['role_code'] ?? ''); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($check['staff_name'] ?: 'No match'); ?>
                                                        <?php if (!empty($check['staff_position'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($check['staff_position']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="label label-<?php echo !empty($check['staff_id']) ? 'success' : 'default'; ?>">
                                                            <?php echo htmlspecialchars($check['source'] ?: 'none'); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo (int) ($check['program_id'] ?? 0); ?> / <?php echo (int) ($check['office_id'] ?? 0); ?></td>
                                                    <td><?php echo htmlspecialchars($check['note'] ?? ''); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($printable_activity_log)): ?>
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Recent Printable Activity</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <p class="text-muted">
                                    These are the recent printable clicks recorded for this PR.
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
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
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Recent Attention Notifications</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <p class="text-muted">
                                    These are the latest bell notifications sent for this PR as it moved between workflow steps.
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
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

                        <?php if (!empty($signatory_mismatch_checks)): ?>
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Signatory Mismatch Check</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <p class="text-muted">
                                    This compares the PR's current document signatory slots against what the hierarchy resolver says they should resolve to right now.
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Document</th>
                                                <th>Slot</th>
                                                <th>Actual</th>
                                                <th>Expected</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($signatory_mismatch_checks as $check): ?>
                                                <tr>
                                                    <td><?php echo strtoupper(htmlspecialchars($check['document_type'] ?? '')); ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($check['slot_label'] ?? ''); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($check['role_code'] ?? ''); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($check['actual_name'] ?: 'Unassigned'); ?>
                                                        <?php if (!empty($check['actual_source'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($check['actual_source']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars($check['expected_name'] ?: 'No hierarchy match'); ?>
                                                        <?php if (!empty($check['expected_source'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($check['expected_source']); ?></small>
                                                        <?php endif; ?>
                                                        <?php if (!empty($check['expected_note'])): ?>
                                                            <br><small class="text-warning"><?php echo htmlspecialchars($check['expected_note']); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <span class="label label-<?php echo !empty($check['is_match']) ? 'success' : 'warning'; ?>">
                                                            <?php echo !empty($check['is_match']) ? 'Match' : 'Mismatch'; ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($route_resolution_checks)): ?>
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Workflow Route Resolution</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <p class="text-muted">
                                    This shows how each workflow stage currently resolves its assignee, whether from hierarchy, org-target routing, manual override, or fallback behavior.
                                </p>
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Stage</th>
                                                <th>Org Target</th>
                                                <th>Current Assignee</th>
                                                <th>Expected Assignee</th>
                                                <th>Resolution</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($route_resolution_checks as $route_check): ?>
                                                <tr>
                                                    <td>
                                                        <span class="label label-default" style="margin-right:6px;"><?php echo (int) ($route_check['stage_order'] ?? 0); ?></span>
                                                        <strong><?php echo htmlspecialchars($route_check['stage_name'] ?? ''); ?></strong><br>
                                                        <small class="text-muted"><?php echo htmlspecialchars($route_check['stage_code'] ?? ''); ?> | <?php echo htmlspecialchars($route_check['assigned_role'] ?? ''); ?></small>
                                                    </td>
                                                    <td>
                                                        <?php echo htmlspecialchars(trim(implode(' / ', array_filter([
                                                            $route_check['target_program_name'] ?? '',
                                                            $route_check['target_office_name'] ?? '',
                                                            $route_check['target_role_label'] ?? '',
                                                        ]))) ?: 'Default stage mapping'); ?>
                                                        <?php if (!empty($route_check['target_capability'])): ?>
                                                            <br><small class="text-muted"><?php echo htmlspecialchars($route_check['target_capability']); ?> | <?php echo htmlspecialchars($route_check['resolution_mode'] ?? 'auto'); ?></small>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td><?php echo htmlspecialchars(!empty($route_check['current_assignees']) ? implode(', ', $route_check['current_assignees']) : 'Unassigned'); ?></td>
                                                    <td><?php echo htmlspecialchars($route_check['expected_assignee'] ?: 'No match'); ?></td>
                                                    <td>
                                                        <span class="label label-<?php echo !empty($route_check['expected_assignees']) ? 'info' : 'default'; ?>">
                                                            <?php echo htmlspecialchars($route_check['expected_source'] ?: 'none'); ?>
                                                        </span>
                                                        <br><small class="text-muted"><?php echo htmlspecialchars($route_check['expected_note'] ?? ''); ?></small>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($diagnostics_totals)): ?>
                        <div class="row">
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong><?php echo (int) $diagnostics_totals['documents']; ?></strong><br>
                                    <span class="text-muted">Documents</span>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong class="text-success"><?php echo (int) $diagnostics_totals['ready']; ?></strong><br>
                                    <span class="text-muted">Ready</span>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong class="text-warning"><?php echo (int) $diagnostics_totals['pending']; ?></strong><br>
                                    <span class="text-muted">Pending</span>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong class="text-info"><?php echo (int) $diagnostics_totals['printable']; ?></strong><br>
                                    <span class="text-muted">Printable</span>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong class="text-danger"><?php echo (int) $diagnostics_totals['signature_pending']; ?></strong><br>
                                    <span class="text-muted">Need Sign-off</span>
                                </div>
                            </div>
                            <div class="col-md-2 col-sm-4 col-xs-6">
                                <div class="well well-sm text-center">
                                    <strong><?php echo (int) $diagnostics_totals['current_focus']; ?></strong><br>
                                    <span class="text-muted">In Focus</span>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($regression_guide)): ?>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading"><strong>Suggested Next Action</strong></div>
                                    <div class="panel-body">
                                        <p style="margin-bottom:8px;"><strong><?php echo htmlspecialchars($regression_guide['next_action']); ?></strong></p>
                                        <p class="text-muted" style="margin-bottom:12px;"><?php echo htmlspecialchars($regression_guide['next_action_detail']); ?></p>
                                        <div class="input-group input-group-sm" style="margin-bottom:12px;">
                                            <input type="text" class="form-control" id="next-action-copy"
                                                   value="<?php echo htmlspecialchars(($regression_guide['next_action'] ?? '') . ' ' . ($regression_guide['next_action_detail'] ?? '')); ?>"
                                                   readonly>
                                            <span class="input-group-btn">
                                                <button type="button" class="btn btn-default" id="btn-copy-next-action">Copy</button>
                                            </span>
                                        </div>
                                        <?php if (!empty($regression_guide['next_workspace_url'])): ?>
                                            <a href="<?php echo $regression_guide['next_workspace_url']; ?>" class="btn btn-default btn-sm" style="margin-right:6px;">Open Workspace</a>
                                        <?php endif; ?>
                                        <?php if (!empty($regression_guide['next_print_url'])): ?>
                                            <a href="<?php echo $regression_guide['next_print_url']; ?>" class="btn btn-info btn-sm" target="_blank">Try Print</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="panel panel-default">
                                    <div class="panel-heading"><strong>Regression Checklist</strong></div>
                                    <div class="panel-body">
                                        <ul style="padding-left:18px; margin-bottom:0;">
                                            <?php foreach (($regression_guide['checklist'] ?? []) as $check): ?>
                                                <li style="margin-bottom:6px;"><?php echo htmlspecialchars($check); ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Validation Summary</strong></div>
                            <div class="panel-body">
                                <?php
                                $summary_lines = [
                                    'PR: ' . ($pr->pr_number ?: ('Draft #' . (int) $pr->id)),
                                    'Current Step: ' . ($current_step->step_label ?? 'No active step'),
                                    'Lifecycle: ' . (int) ($lifecycle_validation['complete_count'] ?? 0) . '/' . (int) ($lifecycle_validation['total_count'] ?? 0) . ' checkpoints complete',
                                    'Documents: ' . (int) ($diagnostics_totals['documents'] ?? 0) . ' total',
                                    'Ready: ' . (int) ($diagnostics_totals['ready'] ?? 0),
                                    'Pending: ' . (int) ($diagnostics_totals['pending'] ?? 0),
                                    'Printable: ' . (int) ($diagnostics_totals['printable'] ?? 0),
                                    'Need Sign-off: ' . (int) ($diagnostics_totals['signature_pending'] ?? 0),
                                ];

                                if (!empty($workflow_blockers['pending_checkpoints'])) {
                                    foreach ($workflow_blockers['pending_checkpoints'] as $checkpoint) {
                                        $summary_lines[] = 'Blocker - ' . $checkpoint['label'] . ': ' . $checkpoint['detail'];
                                    }
                                }

                                $summary_text = implode("\n", $summary_lines);
                                ?>
                                <textarea id="diagnostics-summary" class="form-control" rows="8" readonly><?php echo htmlspecialchars($summary_text); ?></textarea>
                                <div style="display:flex; justify-content:flex-end; margin-top:10px;">
                                    <button type="button" class="btn btn-info btn-sm" id="btn-copy-summary">Copy Summary</button>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Validation Notes</strong></div>
                            <div class="panel-body">
                                <p class="text-muted" style="margin-bottom:10px;">
                                    Use this scratch area while checking the current PR. The notes stay in your browser only and can be copied out after testing.
                                </p>
                                <textarea id="diagnostics-notes" class="form-control" rows="5"
                                          placeholder="Example: RFQ saved correctly. PO printable still blocked even after sign-off."></textarea>
                                <div style="display:flex; gap:8px; justify-content:flex-end; margin-top:10px; flex-wrap:wrap;">
                                    <button type="button" class="btn btn-default btn-sm" id="btn-clear-notes">Clear Notes</button>
                                    <button type="button" class="btn btn-info btn-sm" id="btn-copy-notes">Copy Notes</button>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($focus_rows)): ?>
                        <div class="panel panel-default">
                            <div class="panel-heading"><strong>Focus Rows</strong></div>
                            <div class="panel-body" style="padding-bottom:0;">
                                <div class="table-responsive">
                                    <table class="table table-condensed table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Document</th>
                                                <th>Focus</th>
                                                <th>Ready</th>
                                                <th>Printable</th>
                                                <th>Actions</th>
                                                <th>Hint</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($focus_rows as $row): ?>
                                            <tr<?php echo !empty($row['is_current_focus']) ? ' class="info"' : ''; ?>>
                                                <td><strong><?php echo htmlspecialchars($row['label']); ?></strong></td>
                                                <td><?php echo !empty($row['is_current_focus']) ? '<span class="label label-info">Current Step</span>' : '<span class="label label-warning">Pending</span>'; ?></td>
                                                <td><?php echo !empty($row['is_complete']) ? '<span class="label label-success">Ready</span>' : '<span class="label label-default">Pending</span>'; ?></td>
                                                <td><?php echo !empty($row['can_print']) ? '<span class="label label-success">Allowed</span>' : '<span class="label label-default">Blocked</span>'; ?></td>
                                                <td>
                                                    <?php if (!empty($row['workspace_url'])): ?>
                                                        <a href="<?php echo $row['workspace_url']; ?>" class="btn btn-default btn-xs" style="margin-right:4px;">Open</a>
                                                    <?php endif; ?>
                                                    <?php if (!empty($row['print_url'])): ?>
                                                        <a href="<?php echo $row['print_url']; ?>" class="btn btn-info btn-xs" target="_blank">Print</a>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars($row['status_hint'] ?? ''); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:10px;">
                            <div>
                                <strong>Document Matrix</strong>
                                <div class="text-muted" style="font-size:12px;">Switch between the full list and only the rows that still need validation attention.</div>
                            </div>
                            <div class="btn-group btn-group-sm" role="group" aria-label="Diagnostics filter">
                                <button type="button" class="btn btn-default active" data-diag-filter="all">All Rows</button>
                                <button type="button" class="btn btn-default" data-diag-filter="attention">Needs Attention</button>
                            </div>
                        </div>

                        <div class="row" style="margin-bottom:10px;">
                            <div class="col-md-4 col-sm-6">
                                <div class="alert alert-warning" style="margin-bottom:0; padding:10px 12px;">
                                    <strong>Pending or Current:</strong>
                                    <?php echo count(array_filter($document_diagnostics, function ($row) {
                                        return !empty($row['is_current_focus']) || empty($row['is_complete']);
                                    })); ?> row(s)
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-6">
                                <div class="alert alert-info" style="margin-bottom:0; padding:10px 12px;">
                                    <strong>Ready but Not Printable:</strong>
                                    <?php echo count(array_filter($document_diagnostics, function ($row) {
                                        return !empty($row['is_complete']) && empty($row['can_print']);
                                    })); ?> row(s)
                                </div>
                            </div>
                            <div class="col-md-4 col-sm-12">
                                <div class="alert alert-success" style="margin-bottom:0; padding:10px 12px;">
                                    <strong>Ready and Printable:</strong>
                                    <?php echo count(array_filter($document_diagnostics, function ($row) {
                                        return !empty($row['is_complete']) && !empty($row['can_print']);
                                    })); ?> row(s)
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="diagnostics-table">
                                <thead>
                                    <tr>
                                        <th>Document</th>
                                        <th>Focus</th>
                                        <th>Ready</th>
                                        <th>Signatures</th>
                                        <th>Printable</th>
                                        <th>Actions</th>
                                        <th>Resolved From</th>
                                        <th>Hint</th>
                                        <th>Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($document_diagnostics as $row): ?>
                                    <tr<?php echo !empty($row['is_current_focus']) ? ' class="info"' : ''; ?>
                                        data-needs-attention="<?php echo (!empty($row['is_current_focus']) || empty($row['is_complete']) || empty($row['can_print'])) ? '1' : '0'; ?>">
                                        <td><strong><?php echo htmlspecialchars($row['label']); ?></strong></td>
                                        <td>
                                            <?php if (!empty($row['is_current_focus'])): ?>
                                                <span class="label label-info">Current Step</span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="label label-<?php echo !empty($row['is_complete']) ? 'success' : 'default'; ?>">
                                                <?php echo !empty($row['is_complete']) ? 'Ready' : 'Pending'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo (int) $row['signed_count']; ?> / <?php echo (int) $row['signatory_total']; ?>
                                        </td>
                                        <td>
                                            <span class="label label-<?php echo !empty($row['can_print']) ? 'success' : 'default'; ?>">
                                                <?php echo !empty($row['can_print']) ? 'Allowed' : 'Blocked'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($row['workspace_url'])): ?>
                                                <a href="<?php echo $row['workspace_url']; ?>" class="btn btn-default btn-xs" style="margin-right:4px;">
                                                    Open
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($row['print_url'])): ?>
                                                <a href="<?php echo $row['print_url']; ?>" class="btn btn-info btn-xs" target="_blank">
                                                    Print
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($row['resolution_summary'])): ?>
                                                <span class="text-muted"><?php echo htmlspecialchars($row['resolution_summary']); ?></span>
                                                <?php if (!empty($row['resolution_note_summary'])): ?>
                                                    <br><small class="text-warning"><?php echo htmlspecialchars($row['resolution_note_summary']); ?></small>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo htmlspecialchars($row['status_hint'] ?? ''); ?></td>
                                        <td><?php echo htmlspecialchars($row['detail']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    $(function () {
        $('[data-diag-filter]').on('click', function () {
            var filter = $(this).data('diag-filter');
            $('[data-diag-filter]').removeClass('active');
            $(this).addClass('active');

            $('#diagnostics-table tbody tr').each(function () {
                var needsAttention = $(this).data('needs-attention') === 1 || $(this).data('needs-attention') === '1';
                $(this).toggle(filter === 'all' || needsAttention);
            });
        });

        $('#btn-copy-next-action').on('click', function () {
            var input = document.getElementById('next-action-copy');
            if (!input) {
                return;
            }

            input.select();
            input.setSelectionRange(0, 99999);

            try {
                document.execCommand('copy');
                $(this).text('Copied');
                var button = $(this);
                setTimeout(function () {
                    button.text('Copy');
                }, 1200);
            } catch (e) {
                $(this).text('Select Text');
            }
        });

        var notesKey = 'pr-diagnostics-notes-<?php echo (int) $pr->id; ?>';
        var notesField = $('#diagnostics-notes');
        notesField.val(localStorage.getItem(notesKey) || '');

        notesField.on('input', function () {
            localStorage.setItem(notesKey, $(this).val());
        });

        $('#btn-clear-notes').on('click', function () {
            notesField.val('');
            localStorage.removeItem(notesKey);
        });

        $('#btn-copy-notes').on('click', function () {
            var input = notesField.get(0);
            if (!input) {
                return;
            }

            input.select();
            input.setSelectionRange(0, 99999);

            try {
                document.execCommand('copy');
                $(this).text('Copied');
                var button = $(this);
                setTimeout(function () {
                    button.text('Copy Notes');
                }, 1200);
            } catch (e) {
                $(this).text('Select Text');
            }
        });

        $('#btn-copy-summary').on('click', function () {
            var input = document.getElementById('diagnostics-summary');
            if (!input) {
                return;
            }

            input.select();
            input.setSelectionRange(0, 99999);

            try {
                document.execCommand('copy');
                $(this).text('Copied');
                var button = $(this);
                setTimeout(function () {
                    button.text('Copy Summary');
                }, 1200);
            } catch (e) {
                $(this).text('Select Text');
            }
        });
    });
</script>
