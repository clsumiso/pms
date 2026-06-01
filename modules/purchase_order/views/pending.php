<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <style>
        .po-list-shell { border: 1px solid #d8e6d2; border-radius: 12px; background: #fff; box-shadow: 0 8px 22px rgba(60, 89, 47, 0.08); }
        .po-list-hero { border: 1px solid #d7e4cf; border-radius: 14px; background: linear-gradient(135deg, #2d4a22 0%, #527b3d 65%, #7ca85f 100%); color: #fff; padding: 18px 20px; margin-bottom: 16px; }
        .po-list-toolbar { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 12px; }
        .po-list-toolbar .form-control { min-width: 220px; }
        .po-list-table thead th { background: #f2f8ef; color: #28411c; }
    </style>

    <div class="po-list-hero">
        <div style="font-size:24px; font-weight:800;">Pending PR to PO</div>
        <div style="font-size:13px; opacity:.92;">Only Purchase Requests at the <strong>Purchase Order Preparation</strong> workflow step are listed here for Procurement and BAC Office processing.</div>
    </div>

    <div class="po-list-shell">
        <div style="padding:16px;">
            <div class="po-list-toolbar">
                <input type="text" id="po-pending-search" class="form-control" placeholder="Search PR number, requestor, purpose, department...">
            </div>
            <div class="table-responsive">
                <table class="table table-hover po-list-table" id="po-pending-table" style="margin-bottom:0;">
                    <thead>
                        <tr>
                            <th>PPMP</th>
                            <th>PR</th>
                            <th>RFQ</th>
                            <th>Requestor</th>
                            <th>Department</th>
                            <th>Purpose</th>
                            <th>ABC Amount</th>
                            <th>Workflow Step</th>
                            <th>Date</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($requests)): ?>
                        <tr><td colspan="10" class="text-muted text-center">No PR is currently waiting for Purchase Order preparation.</td></tr>
                    <?php else: ?>
                        <?php foreach ($requests as $request): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($request->ppmp_control_number ?: ($request->ppmp_reference ?? '—')); ?></td>
                            <td><strong><?php echo htmlspecialchars($request->pr_number ?: ('PR #' . (int) $request->id)); ?></strong></td>
                            <td><?php echo htmlspecialchars($request->rfq_number ?: '—'); ?></td>
                            <td><?php echo htmlspecialchars($request->staff_name ?? $request->requested_by_name ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($request->department_name ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($request->purpose ?? ''); ?></td>
                            <td><?php echo purchase_order_format_money($request->abc_amount ?? 0); ?></td>
                            <td><span class="label label-success"><?php echo htmlspecialchars($request->current_step->step_name ?? 'Purchase Order Preparation'); ?></span></td>
                            <td><?php echo !empty($request->created_at) ? date('M d, Y', strtotime($request->created_at)) : '—'; ?></td>
                            <td class="text-center"><a href="<?php echo admin_url('purchase_order/manage/' . (int) $request->id); ?>" class="btn btn-success btn-xs"><i class="fa fa-folder-open"></i> Open</a></td>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    var input = document.getElementById('po-pending-search');
    var rows = Array.prototype.slice.call(document.querySelectorAll('#po-pending-table tbody tr'));
    if (!input) return;
    input.addEventListener('input', function () {
        var needle = input.value.toLowerCase();
        rows.forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().indexOf(needle) !== -1 ? '' : 'none';
        });
    });
});
</script>
<?php init_tail(); ?>
