<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__FILE__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
<div class="content procurement-pr-dashboard">

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text-o',
        'title'    => 'Purchase Request',
        'subtitle' => 'Manage and monitor all purchase requests linked to approved PPMPs',
        'actions'  => '<a href="' . admin_url('procurement_request/purchase_request') . '" class="btn btn-default btn-sm"><i class="fa fa-list"></i> All Requests</a>',
    ]); ?>

    <?php if (!empty($pending_count)): ?>
    <div class="pm-alert-banner">
        <i class="fa fa-bell"></i>
        You have <strong><?php echo $pending_count; ?></strong> purchase request(s) pending your action.
        <a href="<?php echo admin_url('procurement_request/purchase_request/pending_approvals'); ?>" class="btn btn-xs btn-warning" style="margin-left:8px;">View Pending</a>
    </div>
    <?php endif; ?>

    <!-- Stats Row -->
    <div class="row" style="margin-bottom:20px;">
        <div class="col-md-3 col-sm-6">
            <div class="pm-stat-card">
                <div class="pm-stat-icon" style="background:#2d4a22;"><i class="fa fa-file-text-o"></i></div>
                <div class="pm-stat-info">
                    <div class="pm-stat-number"><?php echo $stats['total']; ?></div>
                    <div class="pm-stat-label">Total Requests</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="pm-stat-card">
                <div class="pm-stat-icon" style="background:#e6a817;"><i class="fa fa-clock-o"></i></div>
                <div class="pm-stat-info">
                    <div class="pm-stat-number"><?php echo $stats['pending']; ?></div>
                    <div class="pm-stat-label">Pending Approval</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="pm-stat-card">
                <div class="pm-stat-icon" style="background:#28a745;"><i class="fa fa-check-circle"></i></div>
                <div class="pm-stat-info">
                    <div class="pm-stat-number"><?php echo $stats['approved']; ?></div>
                    <div class="pm-stat-label">PR Number Assigned</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-sm-6">
            <div class="pm-stat-card">
                <div class="pm-stat-icon" style="background:#e67e22;"><i class="fa fa-undo"></i></div>
                <div class="pm-stat-info">
                    <div class="pm-stat-number"><?php echo $stats['returned']; ?></div>
                    <div class="pm-stat-label">Returned</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Pending Approvals Panel -->
        <div class="col-md-7">
            <?php echo pr_panel_open('Pending Action', 'fa-hourglass-half'); ?>
            <div class="pm-panel-body">
                <?php if (empty($recent)): ?>
                    <p class="text-muted" style="padding:15px;">No requests pending approval right now.</p>
                <?php else: ?>
                <table class="pm-table table">
                    <thead>
                        <tr>
                            <th>PR #</th>
                            <th>Requestor</th>
                            <th>Stage</th>
                            <th>Amount</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent as $r): ?>
                        <tr>
                            <td><?php echo $r->pr_number ? htmlspecialchars($r->pr_number) : '<span class="text-muted">—</span>'; ?></td>
                            <td><?php echo htmlspecialchars($r->staff_name ?? '—'); ?></td>
                            <td><?php echo pr_stage_badge($r->current_stage); ?></td>
                            <td><?php echo pr_format_money($r->abc_amount); ?></td>
                            <td>
                                <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . $r->id); ?>" class="btn btn-xs btn-primary">
                                    <i class="fa fa-eye"></i> View
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>
        </div>

        <!-- Visible Requests -->
        <div class="col-md-5">
            <?php echo pr_panel_open('Visible Requests', 'fa-user'); ?>
            <div class="pm-panel-body">
                <?php if (empty($my_recent)): ?>
                    <p class="text-muted" style="padding:15px;">No purchase requests are visible for your current role yet.</p>
                <?php else: ?>
                <table class="pm-table table">
                    <thead>
                        <tr>
                            <th>PR #</th>
                            <th>Stage</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach (array_slice($my_recent, 0, 8) as $r): ?>
                        <tr>
                            <td><?php echo $r->pr_number ? htmlspecialchars($r->pr_number) : '<span class="text-muted">Draft</span>'; ?></td>
                            <td><?php echo pr_stage_badge($r->current_stage); ?></td>
                            <td><?php echo pr_status_badge($r->overall_status); ?></td>
                            <td>
                                <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . $r->id); ?>" class="btn btn-xs btn-default">
                                    <i class="fa fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php endif; ?>
            </div>
            <?php echo pr_panel_close(); ?>
        </div>
    </div>

</div><!-- .content -->
</div><!-- #wrapper -->
<?php init_tail(); ?>
