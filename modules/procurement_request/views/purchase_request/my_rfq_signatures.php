<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-pencil-square-o',
        'title' => htmlspecialchars($title),
        'subtitle' => !empty($is_twg_review_access)
            ? 'Abstract of Quotations pages that are open to you as the assigned TWG reviewer for comments and discussion.'
            : 'Abstract of Quotations signature tasks that are currently waiting for your action.',
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR List</a>',
    ]); ?>

    <?php echo pr_panel_open($title, 'fa-table'); ?>
    <div class="pm-panel-body">
        <div class="alert alert-info" style="margin-bottom:15px;">
            <?php if (!empty($is_twg_review_access)): ?>
                This page is for TWG access only. Open the abstract page to review the finalized comparison, comments, and discussion tied to the RFQ you handled.
            <?php else: ?>
                This page is for signing only. Open the signature page when you are the current RFQ signatory.
            <?php endif; ?>
        </div>

        <?php if (empty($signature_requests)): ?>
            <div class="text-muted" style="padding:20px 0;">
                <?php echo !empty($is_twg_review_access)
                    ? 'No TWG abstract pages are assigned to you right now.'
                    : 'No RFQ signature requests are waiting for your action right now.'; ?>
            </div>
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
                            <th>Recommendation Source</th>
                            <th><?php echo !empty($is_twg_review_access) ? 'Your TWG Role' : 'Your Signature Slot'; ?></th>
                            <th>Ready Since</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($signature_requests as $request): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($request->pr_number ?: ('PR #' . (int) $request->pr_id)); ?></strong></td>
                                <td><?php echo htmlspecialchars($request->rfq_number ?: 'Pending RFQ No.'); ?></td>
                                <td><?php echo htmlspecialchars($request->requestor_name ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($request->department_name ?: 'N/A'); ?></td>
                                <td style="min-width:260px;"><?php echo htmlspecialchars($request->purpose ?: ''); ?></td>
                                <td>
                                    <?php
                                    $source = (string) ($request->evaluation_source ?? '');
                                    $source_label = $source === 'twg'
                                        ? 'Technical Working Group Review'
                                        : ($source === 'buyers_clerk' ? 'BAC / Procurement Buyer Review' : 'Recommendation Ready');
                                    ?>
                                    <span class="label label-info"><?php echo htmlspecialchars($source_label); ?></span>
                                </td>
                                <td>
                                    <strong><?php echo htmlspecialchars($request->slot_label ?? (!empty($is_twg_review_access) ? 'TWG Reviewer' : 'Signatory')); ?></strong>
                                </td>
                                <td><?php echo !empty($request->signing_ready_at) ? _dt($request->signing_ready_at) : '<span class="text-muted">N/A</span>'; ?></td>
                                <td class="text-center">
                                    <a href="<?php echo htmlspecialchars($request->signature_url); ?>" class="btn btn-success btn-sm">
                                        <i class="fa <?php echo !empty($is_twg_review_access) ? 'fa-comments-o' : 'fa-pencil'; ?>"></i>
                                        <?php echo !empty($is_twg_review_access) ? 'Open Abstract Page' : 'Open Signature'; ?>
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
