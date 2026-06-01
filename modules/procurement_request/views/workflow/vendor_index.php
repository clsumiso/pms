<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$vendor_filters = $vendor_filters ?? [];
$vendors = $vendors ?? [];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 15, 'total' => 0, 'total_pages' => 1];
$delete_warning = $vendor_delete_warning ?? 'Vendor deletion is disabled.';
$return_url = trim((string) ($return_url ?? ''));
function vendor_registry_page_url($page, $filters)
{
    $query = $filters;
    $query['page'] = $page;
    return admin_url('procurement_request/workflow/vendors?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
function vendor_registry_sort_url($column, $filters)
{
    $query = $filters;
    $current_sort = (string) ($filters['sort_by'] ?? '');
    $current_order = strtolower((string) ($filters['sort_order'] ?? 'asc'));
    $query['sort_by'] = $column;
    $query['sort_order'] = ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc';
    $query['page'] = 1;
    return admin_url('procurement_request/workflow/vendors?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
$row_start = ((int) ($pagination['page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 15);
$vendor_create_url = admin_url('procurement_request/workflow/vendor_create' . ($return_url !== '' ? '?return_url=' . rawurlencode($return_url) : ''));
?>
<div id="wrapper">
<div class="content">
    <?php echo pr_page_header([
        'icon' => 'fa-building-o',
        'title' => 'Vendor Registry',
        'subtitle' => 'Manage vendor records, contacts, products, and supporting documents from one workspace.',
        'actions' => '<a href="' . $vendor_create_url . '" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> Add Vendor</a> <a href="' . ($return_url !== '' ? $return_url : admin_url('procurement_request/purchase_request')) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> ' . ($return_url !== '' ? 'Back to RFQ' : 'Back to PR List') . '</a>',
    ]); ?>

    <div class="pm-panel">
        <div class="pm-panel-header">
            <span><i class="fa fa-list"></i> Registered Vendors</span>
        </div>
        <div class="pm-panel-body">
            <form method="get" action="<?php echo admin_url('procurement_request/workflow/vendors'); ?>" class="pm-request-toolbar">
                <div class="pm-request-toolbar-search">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($vendor_filters['search'] ?? ''); ?>" placeholder="Search company, contact, email, contact number, or TIN">
                </div>
                <div class="pm-request-toolbar-group">
                    <label>Vendor Type</label>
                    <select name="vendor_type" class="form-control">
                        <option value="">All Types</option>
                        <?php foreach (['general' => 'General', 'inside_clsu' => 'Inside CLSU', 'outside_clsu' => 'Outside CLSU', 'exclusive' => 'Exclusive / Direct Contracting'] as $type => $label): ?>
                            <option value="<?php echo $type; ?>" <?php echo ($vendor_filters['vendor_type'] ?? '') === $type ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pm-request-toolbar-group">
                    <label>Status</label>
                    <select name="is_active" class="form-control">
                        <option value="">All</option>
                        <option value="1" <?php echo (string) ($vendor_filters['is_active'] ?? '') === '1' ? 'selected' : ''; ?>>Active</option>
                        <option value="0" <?php echo (string) ($vendor_filters['is_active'] ?? '') === '0' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>
                <div class="pm-request-toolbar-group">
                    <label>Rows</label>
                    <select name="per_page" class="form-control">
                        <?php foreach ([10, 15, 25, 50] as $size): ?>
                            <option value="<?php echo $size; ?>" <?php echo (int) ($vendor_filters['per_page'] ?? 15) === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pm-request-toolbar-actions">
                    <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Filter</button>
                    <a href="<?php echo admin_url('procurement_request/workflow/vendors'); ?>" class="btn btn-default">Reset</a>
                </div>
            </form>

            <div class="alert alert-warning" style="margin-bottom:15px;">
                <?php echo htmlspecialchars($delete_warning); ?>
            </div>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th style="width:5%;">#</th>
                            <th style="width:22%;"><a href="<?php echo vendor_registry_sort_url('company_name', $vendor_filters); ?>" style="color:inherit;">Company</a></th>
                            <th style="width:18%;"><a href="<?php echo vendor_registry_sort_url('primary_contact', $vendor_filters); ?>" style="color:inherit;">Primary Contact</a></th>
                            <th style="width:10%;"><a href="<?php echo vendor_registry_sort_url('tin', $vendor_filters); ?>" style="color:inherit;">TIN</a></th>
                            <th style="width:10%;"><a href="<?php echo vendor_registry_sort_url('vendor_type', $vendor_filters); ?>" style="color:inherit;">Type</a></th>
                            <th style="width:12%;"><a href="<?php echo vendor_registry_sort_url('is_active', $vendor_filters); ?>" style="color:inherit;">Status</a></th>
                            <th style="width:23%;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($vendors)): ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No vendor records matched the current search.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($vendors as $vendor): ?>
                                <tr>
                                    <td><?php echo (int) (++$row_start); ?></td>
                                    <td>
                                        <strong><?php echo htmlspecialchars($vendor->company_name ?? ''); ?></strong>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;"><?php echo htmlspecialchars($vendor->address ?? 'No address recorded'); ?></div>
                                    </td>
                                    <td>
                                        <strong><?php echo htmlspecialchars(($vendor->primary_contact_name ?? $vendor->contact_person) ?: '—'); ?></strong>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;"><?php echo htmlspecialchars(($vendor->primary_contact_email ?? $vendor->email) ?: 'No email'); ?></div>
                                        <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars(($vendor->primary_contact_number ?? $vendor->contact_number) ?: 'No contact number'); ?></div>
                                    </td>
                                    <td><?php echo htmlspecialchars($vendor->tin ?: '—'); ?></td>
                                    <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $vendor->vendor_type ?: 'general'))); ?></td>
                                    <td>
                                        <?php echo !empty($vendor->is_active) ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Inactive</span>'; ?>
                                    </td>
                                    <td class="text-right">
                                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_edit/' . (int) $vendor->id); ?>" class="btn btn-default btn-xs" style="margin-bottom:4px;"><i class="fa fa-pencil"></i> Edit</a>
                                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_products/' . (int) $vendor->id); ?>" class="btn btn-info btn-xs" style="margin-bottom:4px;"><i class="fa fa-tags"></i> Show Products</a>
                                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) $vendor->id); ?>" class="btn btn-primary btn-xs" style="margin-bottom:4px;"><i class="fa fa-file-text-o"></i> Manage Vendor Documents</a>
                                        <button type="button" class="btn btn-danger btn-xs btn-vendor-delete-disabled" data-warning="<?php echo htmlspecialchars($delete_warning); ?>"><i class="fa fa-trash"></i> Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                <nav aria-label="Vendor pagination">
                    <ul class="pagination" style="margin:0;">
                        <?php for ($page = 1; $page <= (int) $pagination['total_pages']; $page++): ?>
                            <li class="<?php echo $page === (int) $pagination['page'] ? 'active' : ''; ?>">
                                <a href="<?php echo vendor_registry_page_url($page, $vendor_filters); ?>"><?php echo $page; ?></a>
                            </li>
                        <?php endfor; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
</div>
<script>
$(function () {
    $('.btn-vendor-delete-disabled').on('click', function () {
        alert($(this).data('warning') || 'Vendor deletion is disabled.');
    });
});
</script>
<?php init_tail(); ?>
</body>
</html>
