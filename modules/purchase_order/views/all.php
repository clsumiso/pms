<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <style>.po-all-shell{border:1px solid #d8e6d2;border-radius:12px;background:#fff;box-shadow:0 8px 22px rgba(60,89,47,.08)}.po-all-shell thead th{background:#f2f8ef;color:#28411c}</style>
    <div class="po-all-shell">
        <div style="padding:14px 16px; border-bottom:1px solid #e6ede2; font-size:20px; font-weight:800; color:#28411c;">All Purchase Order</div>
        <div style="padding:16px;">
            <div class="text-muted" style="margin-bottom:12px;">Review every module-owned Purchase Order available to the Procurement, BAC Office, and accounting-side processing audience.</div>
            <div class="table-responsive">
                <table class="table table-hover" style="margin-bottom:0;">
                    <thead><tr><th>PO Number</th><th>PPMP</th><th>PR</th><th>RFQ</th><th>Vendor</th><th>Status</th><th>Total</th><th>Updated</th><th class="text-center">Action</th></tr></thead>
                    <tbody>
                    <?php if (empty($purchase_orders)): ?>
                        <tr><td colspan="9" class="text-center text-muted">No module-owned Purchase Order record found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($purchase_orders as $row): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($row->po_number ?: 'Draft'); ?></strong></td>
                            <td><?php echo htmlspecialchars($row->ppmp_control_number ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($row->pr_number ?: ('PR #' . (int) $row->pr_id)); ?></td>
                            <td><?php echo htmlspecialchars($row->rfq_number ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($row->company_name ?: '—'); ?></td>
                            <td><span class="label label-<?php echo ($row->status ?? '') === 'completed' ? 'success' : 'default'; ?>"><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($row->status ?? 'draft')))); ?></span></td>
                            <td><?php echo purchase_order_format_money($row->total_amount ?? 0); ?></td>
                            <td><?php echo !empty($row->updated_at) ? _dt($row->updated_at) : '—'; ?></td>
                            <td class="text-center"><a href="<?php echo admin_url('purchase_order/manage/' . (int) $row->pr_id); ?>" class="btn btn-success btn-xs"><i class="fa fa-eye"></i> Open</a></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
<?php init_tail(); ?>
