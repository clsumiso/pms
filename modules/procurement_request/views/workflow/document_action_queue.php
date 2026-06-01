<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-inbox',
        'title' => htmlspecialchars($title),
        'subtitle' => htmlspecialchars($subtitle ?? ''),
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR List</a>',
    ]); ?>

    <?php echo pr_panel_open($title, 'fa-table'); ?>
    <div class="pm-panel-body">
        <div class="alert alert-info" style="margin-bottom:15px;">
            This queue shows the Purchase Requests that are currently actionable for your assigned process workspace.
        </div>

        <?php if (empty($requests)): ?>
            <div class="text-muted" style="padding:20px 0;">No purchase requests are available in this queue right now.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="pm-table table table-hover">
                    <thead>
                        <tr>
                            <th>PR Number</th>
                            <th>Requestor</th>
                            <th>Department</th>
                            <th>Purpose</th>
                            <th>ABC Amount</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $request): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($request->pr_number ?: ('PR #' . (int) $request->id)); ?></strong></td>
                                <td><?php echo htmlspecialchars(trim(($request->firstname ?? '') . ' ' . ($request->lastname ?? '')) ?: 'N/A'); ?></td>
                                <td><?php echo htmlspecialchars($request->department_name ?? 'N/A'); ?></td>
                                <td style="min-width:260px;"><?php echo htmlspecialchars($request->purpose ?? ''); ?></td>
                                <td><?php echo function_exists('app_format_money') ? app_format_money((float) ($request->abc_amount ?? 0), '') : number_format((float) ($request->abc_amount ?? 0), 2); ?></td>
                                <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($request->overall_status ?? 'draft')))); ?></td>
                                <td class="text-center">
                                    <a href="<?php echo admin_url('procurement_request/workflow/' . $document_type . '/' . (int) $request->id); ?>" class="btn btn-success btn-sm">
                                        <i class="fa fa-folder-open-o"></i> Open <?php echo htmlspecialchars($document_label); ?>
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
