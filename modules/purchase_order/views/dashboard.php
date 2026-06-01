<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <style>
        .po-shell-card { border: 1px solid #d8e6d2; border-radius: 12px; background: #fff; box-shadow: 0 8px 22px rgba(60, 89, 47, 0.08); }
        .po-shell-hero { border: 1px solid #d7e4cf; border-radius: 14px; background: linear-gradient(135deg, #2d4a22 0%, #527b3d 65%, #7ca85f 100%); color: #fff; padding: 18px 20px; margin-bottom: 16px; }
        .po-stat-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 12px; margin-bottom: 16px; }
        .po-stat-card { border: 1px solid #dbe7d5; border-radius: 12px; background: #fbfdf9; padding: 16px; }
        .po-stat-label { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #6b7f63; }
        .po-stat-value { font-size: 28px; font-weight: 800; color: #264019; margin-top: 6px; }
        .po-table thead th { background: #f2f8ef; color: #28411c; }
        @media (max-width: 991px) { .po-stat-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (max-width: 767px) { .po-stat-grid { grid-template-columns: 1fr; } }
    </style>

    <div class="po-shell-hero">
        <div style="font-size:24px; font-weight:800;">Purchase Order Dashboard</div>
        <div style="font-size:13px; opacity:.92;">Track PRs waiting for PO preparation and monitor module-owned Purchase Orders for Procurement, BAC Office, Accounting, and other authorized PO participants.</div>
    </div>

    <div class="po-stat-grid">
        <div class="po-stat-card"><div class="po-stat-label">Pending PR to PO</div><div class="po-stat-value"><?php echo (int) ($summary['pending_pr_count'] ?? 0); ?></div></div>
        <div class="po-stat-card"><div class="po-stat-label">In Progress PO</div><div class="po-stat-value"><?php echo (int) ($summary['in_progress_count'] ?? 0); ?></div></div>
        <div class="po-stat-card"><div class="po-stat-label">Completed PO</div><div class="po-stat-value"><?php echo (int) ($summary['completed_count'] ?? 0); ?></div></div>
        <div class="po-stat-card"><div class="po-stat-label">All Module PO</div><div class="po-stat-value"><?php echo (int) ($summary['all_count'] ?? 0); ?></div></div>
    </div>

    <div class="row">
        <div class="col-md-7">
            <div class="po-shell-card">
                <div style="padding:14px 16px; border-bottom:1px solid #e6ede2; font-weight:700; color:#28411c;">Recent Purchase Orders</div>
                <div style="padding:14px 16px;">
                    <?php if (empty($summary['recent_purchase_orders'])): ?>
                        <div class="text-muted">No module-owned Purchase Order has been created yet.</div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover po-table" style="margin-bottom:0;">
                                <thead><tr><th>PO Number</th><th>PPMP</th><th>PR</th><th>RFQ</th><th>Status</th><th>Total</th><th class="text-center">Action</th></tr></thead>
                                <tbody>
                                <?php foreach ($summary['recent_purchase_orders'] as $row): ?>
                                    <tr>
                                        <td><strong><?php echo htmlspecialchars($row->po_number ?: 'Draft'); ?></strong></td>
                                        <td><?php echo htmlspecialchars($row->ppmp_control_number ?: '—'); ?></td>
                                        <td><?php echo htmlspecialchars($row->pr_number ?: ('PR #' . (int) $row->pr_id)); ?></td>
                                        <td><?php echo htmlspecialchars($row->rfq_number ?: '—'); ?></td>
                                        <td><span class="label label-<?php echo ($row->status ?? '') === 'completed' ? 'success' : 'default'; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($row->status ?? 'draft')))); ?></span></td>
                                        <td><?php echo purchase_order_format_money($row->total_amount ?? 0); ?></td>
                                        <td class="text-center"><a href="<?php echo admin_url('purchase_order/manage/' . (int) $row->pr_id); ?>" class="btn btn-success btn-xs"><i class="fa fa-eye"></i> Open</a></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-md-5">
            <div class="po-shell-card">
                <div style="padding:14px 16px; border-bottom:1px solid #e6ede2; font-weight:700; color:#28411c;">Quick Actions</div>
                <div style="padding:16px;">
                    <p class="text-muted">Open the pending queue to prepare or monitor a module-owned Purchase Order from a PR already parked at the Purchase Order Preparation step.</p>
                    <a href="<?php echo admin_url('purchase_order/pending'); ?>" class="btn btn-success btn-block"><i class="fa fa-clock-o"></i> Open Pending PR to PO</a>
                    <a href="<?php echo admin_url('purchase_order/all'); ?>" class="btn btn-default btn-block" style="margin-top:8px;"><i class="fa fa-files-o"></i> View All Purchase Order</a>
                    <?php if (is_admin()): ?>
                    <a href="<?php echo admin_url('purchase_order/settings'); ?>" class="btn btn-default btn-block" style="margin-top:8px;"><i class="fa fa-sliders"></i> Manage PO Access</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<?php init_tail(); ?>
