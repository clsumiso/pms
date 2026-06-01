<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-balance-scale',
        'title' => htmlspecialchars($title),
        'subtitle' => 'Open or revisit the RFQ comparison reviews assigned to you as TWG.',
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR List</a>',
    ]); ?>

    <?php echo pr_panel_open($title, 'fa-table'); ?>
    <div class="pm-panel-body">
        <div class="alert alert-info" style="margin-bottom:15px;">
            This page shows TWG reviews that you can currently open. Use <strong>Open Review</strong> to continue a requested, accepted, or still-editable TWG comparison review.
        </div>

        <?php if (empty($reviews)): ?>
            <div class="text-muted" style="padding:20px 0;">No TWG review requests are available for you right now.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="pm-table table table-hover">
                    <thead>
                        <tr>
                            <th>PR Number</th>
                            <th>RFQ Number</th>
                            <th>Requestor</th>
                            <th>Department</th>
                            <th>Purpose</th>
                            <th>TWG Status</th>
                            <th>Accepted Reviewer</th>
                            <th>Requested At</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($reviews as $review): ?>
                            <?php
                            $status = (string) ($review->twg_request_status ?? 'requested');
                            $status_class = 'label-warning';
                            if ($status === 'accepted') {
                                $status_class = !empty($review->is_accepted_by_current) ? 'label-success' : 'label-info';
                            } elseif ($status === 'completed') {
                                $status_class = 'label-primary';
                            }
                            ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($review->pr_number ?: ('PR #' . (int) $review->pr_id)); ?></strong></td>
                                <td><?php echo htmlspecialchars($review->rfq_number ?: 'Pending RFQ No.'); ?></td>
                                <td><?php echo htmlspecialchars($review->requestor_name ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($review->department_name ?: 'N/A'); ?></td>
                                <td style="min-width:260px;"><?php echo htmlspecialchars($review->purpose ?: ''); ?></td>
                                <td>
                                    <span class="label <?php echo $status_class; ?>">
                                        <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $status))); ?>
                                    </span>
                                    <?php if (!empty($review->twg_reopened_to_group) && empty($review->twg_accepted_by)): ?>
                                        <div class="text-danger" style="margin-top:4px; font-size:11px;">Open again to TWG group</div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($review->accepted_reviewer_name)): ?>
                                        <?php echo htmlspecialchars($review->accepted_reviewer_name); ?>
                                        <?php if (!empty($review->is_accepted_by_current)): ?>
                                            <div class="text-success" style="font-size:11px; font-weight:600;">You accepted this review</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-muted">Not yet accepted</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo !empty($review->twg_requested_at) ? _dt($review->twg_requested_at) : '<span class="text-muted">N/A</span>'; ?></td>
                                <td class="text-center">
                                    <a href="<?php echo admin_url('procurement_request/workflow/twg_review/' . (int) $review->pr_id); ?>" class="btn btn-success btn-sm">
                                        <i class="fa fa-folder-open-o"></i> Open Review
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
    <?php echo pr_panel_close(); ?>

</div>
</div>
<?php init_tail(); ?>
</body>
</html>
