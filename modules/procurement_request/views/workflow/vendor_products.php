<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$vendor = is_object($vendor ?? null) ? $vendor : (object) [];
$products = $products ?? [];
$product_filters = $product_filters ?? [];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 15, 'total' => 0, 'total_pages' => 1];
$product_pr_references = $product_pr_references ?? [];
$row_start = ((int) ($pagination['page'] ?? 1) - 1) * (int) ($pagination['per_page'] ?? 15);
function vendor_products_page_url($vendor_id, $page, $filters)
{
    $query = $filters;
    $query['page'] = $page;
    return admin_url('procurement_request/workflow/vendor_products/' . (int) $vendor_id . '?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
function vendor_products_sort_url($vendor_id, $column, $filters)
{
    $query = $filters;
    $current_sort = (string) ($filters['sort_by'] ?? '');
    $current_order = strtolower((string) ($filters['sort_order'] ?? 'asc'));
    $query['sort_by'] = $column;
    $query['sort_order'] = ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc';
    $query['page'] = 1;
    return admin_url('procurement_request/workflow/vendor_products/' . (int) $vendor_id . '?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
function vendor_products_render_ellipsis($text, $limit = 80)
{
    $text = trim((string) $text);
    if ($text === '') {
        return '—';
    }
    if (mb_strlen($text) <= $limit) {
        return htmlspecialchars($text);
    }
    $preview = htmlspecialchars(mb_substr($text, 0, $limit));
    $full = htmlspecialchars($text);
    return '<span class="vendor-ellipsis-text" title="' . $full . '" data-toggle="tooltip">' . $preview . '...</span> <button type="button" class="btn btn-link btn-xs vendor-ellipsis-toggle" title="Show full description" style="padding:0 4px;">...</button><div class="vendor-ellipsis-full" style="display:none; margin-top:4px; white-space:pre-line;" title="' . $full . '" data-toggle="tooltip">' . $full . '</div>';
}
?>
<div id="wrapper">
<div class="content">
    <?php echo pr_page_header([
        'icon' => 'fa-tags',
        'title' => 'Vendor Products',
        'subtitle' => 'All products offered by ' . htmlspecialchars($vendor->company_name ?? 'this vendor') . ' and the PR records they joined.',
        'actions' => '<a href="' . admin_url('procurement_request/workflow/vendor_edit/' . (int) ($vendor->id ?? 0)) . '" class="btn btn-default btn-sm"><i class="fa fa-pencil"></i> Edit Vendor</a> <a href="' . admin_url('procurement_request/workflow/vendors') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to Vendor List</a>',
    ]); ?>

    <div class="pm-panel">
        <div class="pm-panel-header">
            <span><i class="fa fa-list"></i> Offered Products</span>
        </div>
        <div class="pm-panel-body">
            <form method="get" action="<?php echo admin_url('procurement_request/workflow/vendor_products/' . (int) ($vendor->id ?? 0)); ?>" class="pm-request-toolbar">
                <div class="pm-request-toolbar-search">
                    <label>Search</label>
                    <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($product_filters['search'] ?? ''); ?>" placeholder="Search product, specification, or history notes">
                </div>
                <div class="pm-request-toolbar-group">
                    <label>Rows</label>
                    <select name="per_page" class="form-control">
                        <?php foreach ([10, 15, 25, 50] as $size): ?>
                            <option value="<?php echo $size; ?>" <?php echo (int) ($product_filters['per_page'] ?? 15) === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="pm-request-toolbar-actions">
                    <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Filter</button>
                    <a href="<?php echo admin_url('procurement_request/workflow/vendor_products/' . (int) ($vendor->id ?? 0)); ?>" class="btn btn-default">Reset</a>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr>
                            <th style="width:5%;">#</th>
                            <th style="width:20%;"><a href="<?php echo vendor_products_sort_url((int) ($vendor->id ?? 0), 'product_name', $product_filters); ?>" style="color:inherit;">Product</a></th>
                            <th style="width:22%;"><a href="<?php echo vendor_products_sort_url((int) ($vendor->id ?? 0), 'specification', $product_filters); ?>" style="color:inherit;">Product Offer Description</a></th>
                            <th style="width:10%;"><a href="<?php echo vendor_products_sort_url((int) ($vendor->id ?? 0), 'last_offered_price', $product_filters); ?>" style="color:inherit;">Last Price</a></th>
                            <th style="width:10%;"><a href="<?php echo vendor_products_sort_url((int) ($vendor->id ?? 0), 'last_offered_at', $product_filters); ?>" style="color:inherit;">Last Offered</a></th>
                            <th style="width:16%;">Offer History</th>
                            <th style="width:22%;">Joined PR Records</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr><td colspan="7" class="text-center text-muted">No product records matched this vendor search.</td></tr>
                        <?php else: ?>
                            <?php foreach ($products as $product): ?>
                                <?php $product_refs = $product_pr_references[trim((string) ($product->product_name ?? ''))] ?? []; ?>
                                <tr>
                                    <td><?php echo (int) (++$row_start); ?></td>
                                    <td><strong><?php echo htmlspecialchars($product->product_name ?? ''); ?></strong></td>
                                    <td><?php echo vendor_products_render_ellipsis($product->specification ?: '—'); ?></td>
                                    <td><?php echo pr_format_money($product->last_offered_price ?? 0); ?></td>
                                    <td><?php echo !empty($product->last_offered_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime((string) $product->last_offered_at))) : '—'; ?></td>
                                    <td><div style="white-space:pre-line;"><?php echo htmlspecialchars($product->offer_history_notes ?: '—'); ?></div></td>
                                    <td>
                                        <?php if (empty($product_refs)): ?>
                                            <span class="text-muted">No linked PR quotation record found</span>
                                        <?php else: ?>
                                            <?php foreach ($product_refs as $ref): ?>
                                                <div style="margin-bottom:6px;">
                                                    <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $ref->pr_id); ?>">
                                                        <?php echo htmlspecialchars($ref->pr_number ?: 'PR#' . $ref->pr_id); ?>
                                                    </a>
                                                    <div class="text-muted" style="font-size:11px;">
                                                        <?php echo htmlspecialchars(strtoupper($ref->procurement_type ?: 'svp')); ?>
                                                        <?php if (!empty($ref->quotation_number)): ?> | Quote <?php echo htmlspecialchars($ref->quotation_number); ?><?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                <nav aria-label="Product pagination">
                    <ul class="pagination" style="margin:0;">
                        <?php for ($page = 1; $page <= (int) $pagination['total_pages']; $page++): ?>
                            <li class="<?php echo $page === (int) $pagination['page'] ? 'active' : ''; ?>">
                                <a href="<?php echo vendor_products_page_url((int) ($vendor->id ?? 0), $page, $product_filters); ?>"><?php echo $page; ?></a>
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
    $('[data-toggle="tooltip"]').tooltip();
    $(document).on('click', '.vendor-ellipsis-toggle', function () {
        var full = $(this).siblings('.vendor-ellipsis-full');
        full.toggle();
        $(this).text(full.is(':visible') ? 'Hide' : '...');
    });
});
</script>
<?php init_tail(); ?>
</body>
</html>
