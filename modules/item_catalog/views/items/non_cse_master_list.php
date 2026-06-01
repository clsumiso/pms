<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$items_base_params = ['q' => $search, 'per_page' => $items_per_page];
if ($history_search !== '') {
    $items_base_params['history_q'] = $history_search;
}
if (!empty($history_page)) {
    $items_base_params['history_page'] = $history_page;
}
$history_base_params = ['q' => $search];
if ($history_search !== '') {
    $history_base_params['history_q'] = $history_search;
}
if (!empty($items_per_page)) {
    $history_base_params['per_page'] = $items_per_page;
}
if (!empty($items_page)) {
    $history_base_params['page'] = $items_page;
}
if (!function_exists('item_catalog_source_link_is_image')) {
    function item_catalog_source_link_is_image($url)
    {
        $path = (string) parse_url((string) $url, PHP_URL_PATH);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg'], true);
    }
}
?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="pm-page-header">
            <div>
                <h3><i class="fa fa-tags"></i><?php echo html_entity_decode($title); ?></h3>
                <div class="pm-subtitle">
                    <?php echo _l('item_catalog_non_cse_intro'); ?>
                </div>
            </div>
            <div class="text-right">
                <?php if (has_permission('purchase_vendor_items', '', 'create') || is_admin()) { ?>
                    <button type="button" class="btn pm-workflow-btn" data-toggle="modal" data-target="#nonCseItemModal" id="btnAddNonCseItem">
                        <i class="fa fa-plus"></i> <?php echo _l('item_catalog_add_non_cse_item'); ?>
                    </button>
                <?php } ?>
            </div>
        </div>

        <div class="pm-alert-banner">
            <i class="fa fa-info-circle"></i>
            <strong><?php echo _l('item_catalog_non_cse_items'); ?>:</strong>
            <?php echo _l('item_catalog_non_cse_master_help'); ?>
        </div>

        <div class="row">
            <div class="col-md-8">
                <div class="pm-panel">
                    <div class="pm-panel-header">
                        <span><i class="fa fa-table"></i><?php echo _l('item_catalog_non_cse_items'); ?></span>
                    </div>
                    <div class="pm-panel-body">
                        <form method="get" action="<?php echo admin_url('item_catalog/non_cse_items'); ?>" class="item-catalog-toolbar">
                            <input type="hidden" name="history_q" value="<?php echo html_escape($history_search); ?>">
                            <input type="hidden" name="history_page" value="<?php echo (int) $history_page; ?>">
                            <div class="row">
                                <div class="col-md-8">
                                    <div class="form-group item-catalog-toolbar__search">
                                        <label for="non_cse_search"><?php echo _l('item_catalog_non_cse_search'); ?></label>
                                        <div class="input-group">
                                            <input type="text" class="form-control" id="non_cse_search" name="q" value="<?php echo html_escape($search); ?>" placeholder="<?php echo _l('item_catalog_non_cse_product_name'); ?>">
                                            <span class="input-group-btn">
                                                <button type="submit" class="btn btn-success"><?php echo _l('filter'); ?></button>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="non_cse_per_page">Rows per page</label>
                                        <select class="form-control" id="non_cse_per_page" name="per_page" onchange="this.form.submit();">
                                            <?php foreach ([10, 25, 50, 100] as $per_page_option) { ?>
                                                <option value="<?php echo (int) $per_page_option; ?>"<?php echo (int) $items_per_page === (int) $per_page_option ? ' selected' : ''; ?>>
                                                    <?php echo (int) $per_page_option; ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </form>

                        <div class="item-catalog-history-pagination item-catalog-history-pagination--top">
                            <span class="item-catalog-history-pagination__meta item-catalog-history-pagination__meta--left">
                                <?php echo (int) $items_total; ?> item<?php echo (int) $items_total === 1 ? '' : 's'; ?> found
                            </span>
                            <?php if ($items_total_pages > 1) { ?>
                                <?php
                                $prev_items_params = $items_base_params;
                                $prev_items_params['page'] = max(1, $items_page - 1);
                                $next_items_params = $items_base_params;
                                $next_items_params['page'] = min($items_total_pages, $items_page + 1);
                                ?>
                                <div class="item-catalog-history-pagination__actions">
                                    <a class="btn btn-default btn-sm<?php echo $items_page <= 1 ? ' disabled' : ''; ?>" href="<?php echo $items_page <= 1 ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($prev_items_params)); ?>">
                                        <i class="fa fa-angle-left"></i> Prev
                                    </a>
                                    <span class="item-catalog-history-pagination__meta">
                                        Page <?php echo (int) $items_page; ?> of <?php echo (int) $items_total_pages; ?>
                                    </span>
                                    <a class="btn btn-default btn-sm<?php echo $items_page >= $items_total_pages ? ' disabled' : ''; ?>" href="<?php echo $items_page >= $items_total_pages ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($next_items_params)); ?>">
                                        Next <i class="fa fa-angle-right"></i>
                                    </a>
                                </div>
                            <?php } ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-hover item-catalog-non-cse-master-table">
                                <thead>
                                    <tr>
                                        <th width="5%">#</th>
                                        <th><?php echo _l('item_catalog_cse_image'); ?></th>
                                        <th><?php echo _l('item_catalog_non_cse_variant'); ?></th>
                                        <th><?php echo _l('item_catalog_non_cse_product_name'); ?></th>
                                        <th><?php echo _l('unit_name'); ?></th>
                                        <th><?php echo _l('item_catalog_non_cse_unit_price'); ?></th>
                                        <th><?php echo _l('item_catalog_non_cse_reference'); ?> / URL</th>
                                        <th><?php echo _l('item_catalog_non_cse_status'); ?></th>
                                        <th><?php echo _l('options'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($items)) { ?>
                                        <?php $row_number = (($items_page - 1) * $items_per_page) + 1; ?>
                                        <?php foreach ($items as $item) { ?>
                                            <?php $is_active = (int) ($item['is_active'] ?? 0) === 1; ?>
                                            <?php $source_link = (string) ($item['source_link'] ?? ''); ?>
                                            <?php $uploaded_image = !empty($item['image_path']) ? site_url($item['image_path']) : ''; ?>
                                            <?php $preview_image_url = $uploaded_image !== '' ? $uploaded_image : ($source_link !== '' && item_catalog_source_link_is_image($source_link) ? $source_link : ''); ?>
                                            <?php $has_image_preview = $preview_image_url !== ''; ?>
                                            <tr>
                                                <td class="item-catalog-non-cse-rownum"><?php echo (int) $row_number++; ?></td>
                                                <td class="item-catalog-non-cse-image-cell">
                                                    <?php if ($has_image_preview) { ?>
                                                        <button
                                                            type="button"
                                                            class="btn item-catalog-preview-trigger"
                                                            data-preview-type="image"
                                                            data-preview-url="<?php echo html_escape($preview_image_url); ?>"
                                                            data-preview-title="<?php echo html_escape((string) ($item['product_name'] ?? 'Non-CSE Image')); ?>">
                                                            <img src="<?php echo html_escape($preview_image_url); ?>" alt="<?php echo html_escape((string) ($item['product_name'] ?? '')); ?>" class="item-catalog-non-cse-image">
                                                        </button>
                                                    <?php } else { ?>
                                                        <div class="item-catalog-non-cse-image item-catalog-non-cse-image--placeholder">
                                                            <i class="fa fa-image"></i>
                                                        </div>
                                                    <?php } ?>
                                                </td>
                                                <td><?php echo html_escape((string) ($item['product_variant'] ?? '')); ?></td>
                                                <td>
                                                    <strong><?php echo html_escape((string) ($item['product_name'] ?? '')); ?></strong>
                                                    <?php if (!empty($item['product_description'])) { ?>
                                                        <div class="text-muted small"><?php echo html_escape((string) $item['product_description']); ?></div>
                                                    <?php } ?>
                                                </td>
                                                <td><?php echo html_escape((string) ($item['unit'] ?? '')); ?></td>
                                                <td><?php echo app_format_money((float) ($item['unit_price'] ?? 0), 'PHP'); ?></td>
                                                <td>
                                                    <?php if (!empty($item['catalog_reference'])) { ?>
                                                        <span class="label label-default"><?php echo html_escape((string) $item['catalog_reference']); ?></span>
                                                    <?php } else { ?>
                                                        <span class="text-muted">-</span>
                                                    <?php } ?>
                                                    <?php if ($source_link !== '') { ?>
                                                        <div class="item-catalog-non-cse-url">
                                                            <button
                                                                type="button"
                                                                class="btn btn-link btn-xs item-catalog-link-trigger"
                                                                data-preview-type="link"
                                                                data-preview-url="<?php echo html_escape($source_link); ?>"
                                                                data-preview-title="<?php echo html_escape((string) ($item['product_name'] ?? 'Source URL')); ?>">
                                                                <?php echo _l('item_catalog_non_cse_source_link'); ?>
                                                            </button>
                                                            <small><?php echo html_escape($source_link); ?></small>
                                                        </div>
                                                    <?php } ?>
                                                </td>
                                                <td>
                                                    <span class="label <?php echo $is_active ? 'label-success' : 'label-default'; ?>">
                                                        <?php echo $is_active ? _l('item_catalog_non_cse_active') : _l('item_catalog_non_cse_inactive'); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-default btn-sm btn-edit-non-cse"
                                                        data-toggle="modal"
                                                        data-target="#nonCseItemModal"
                                                        data-id="<?php echo (int) $item['id']; ?>"
                                                        data-product-name="<?php echo html_escape((string) ($item['product_name'] ?? '')); ?>"
                                                        data-product-variant="<?php echo html_escape((string) ($item['product_variant'] ?? '')); ?>"
                                                        data-product-description="<?php echo html_escape((string) ($item['product_description'] ?? '')); ?>"
                                                        data-unit="<?php echo html_escape((string) ($item['unit'] ?? '')); ?>"
                                                        data-unit-price="<?php echo html_escape((string) ($item['unit_price'] ?? '')); ?>"
                                                        data-remarks="<?php echo html_escape((string) ($item['remarks'] ?? '')); ?>"
                                                        data-source-link="<?php echo html_escape((string) ($item['source_link'] ?? '')); ?>"
                                                        data-image-path="<?php echo html_escape((string) ($item['image_path'] ?? '')); ?>"
                                                        data-catalog-reference="<?php echo html_escape((string) ($item['catalog_reference'] ?? '')); ?>"
                                                        data-is-active="<?php echo $is_active ? '1' : '0'; ?>">
                                                        <i class="fa fa-pencil"></i> <?php echo _l('edit'); ?>
                                                    </button>
                                                    <?php if ($is_active) { ?>
                                                        <a href="<?php echo admin_url('item_catalog/non_cse_items/delete/' . (int) $item['id']); ?>" class="btn btn-danger btn-sm _delete">
                                                            <i class="fa fa-ban"></i> <?php echo _l('delete'); ?>
                                                        </a>
                                                    <?php } else { ?>
                                                        <a href="<?php echo admin_url('item_catalog/non_cse_items/restore/' . (int) $item['id']); ?>" class="btn btn-success btn-sm">
                                                            <i class="fa fa-refresh"></i> <?php echo _l('item_catalog_non_cse_active'); ?>
                                                        </a>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <tr>
                                            <td colspan="9" class="text-center text-muted"><?php echo _l('item_catalog_non_cse_empty'); ?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>

                        <?php if ($items_total_pages > 1) { ?>
                        <div class="item-catalog-history-pagination">
                            <?php
                            $prev_items_params = $items_base_params;
                            $prev_items_params['page'] = max(1, $items_page - 1);
                            $next_items_params = $items_base_params;
                            $next_items_params['page'] = min($items_total_pages, $items_page + 1);
                            ?>
                            <a class="btn btn-default btn-sm<?php echo $items_page <= 1 ? ' disabled' : ''; ?>" href="<?php echo $items_page <= 1 ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($prev_items_params)); ?>">
                                <i class="fa fa-angle-left"></i> Prev
                            </a>
                            <span class="item-catalog-history-pagination__meta">
                                Page <?php echo (int) $items_page; ?> of <?php echo (int) $items_total_pages; ?>
                            </span>
                            <a class="btn btn-default btn-sm<?php echo $items_page >= $items_total_pages ? ' disabled' : ''; ?>" href="<?php echo $items_page >= $items_total_pages ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($next_items_params)); ?>">
                                Next <i class="fa fa-angle-right"></i>
                            </a>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>

            <div class="col-md-4">
                <div class="pm-panel">
                    <div class="pm-panel-header">
                        <span><i class="fa fa-history"></i><?php echo _l('item_catalog_non_cse_history'); ?></span>
                    </div>
                    <div class="pm-panel-body">
                        <form method="get" action="<?php echo admin_url('item_catalog/non_cse_items'); ?>" class="item-catalog-history-search">
                            <input type="hidden" name="q" value="<?php echo html_escape($search); ?>">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label for="history_q"><?php echo _l('item_catalog_non_cse_search'); ?></label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="history_q" name="history_q" value="<?php echo html_escape($history_search); ?>" placeholder="<?php echo _l('item_catalog_non_cse_product_name'); ?>">
                                    <span class="input-group-btn">
                                        <button type="submit" class="btn btn-default"><?php echo _l('filter'); ?></button>
                                    </span>
                                </div>
                            </div>
                        </form>
                        <p class="text-muted"><?php echo _l('item_catalog_non_cse_history_help'); ?></p>
                        <p class="text-muted"><?php echo _l('item_catalog_non_cse_manual_note'); ?></p>
                        <div class="item-catalog-history-list">
                            <?php if (!empty($history_items)) { ?>
                                <?php foreach ($history_items as $history) { ?>
                                    <button
                                        type="button"
                                        class="btn btn-default btn-block text-left btn-history-prefill"
                                        data-toggle="modal"
                                        data-target="#nonCseItemModal"
                                        data-product-name="<?php echo html_escape((string) ($history['product_name'] ?? '')); ?>"
                                        data-product-variant="<?php echo html_escape((string) ($history['product_variant'] ?? '')); ?>"
                                        data-product-description="<?php echo html_escape((string) ($history['product_description'] ?? '')); ?>"
                                        data-unit="<?php echo html_escape((string) ($history['unit'] ?? '')); ?>"
                                        data-unit-price="<?php echo html_escape((string) ($history['unit_price'] ?? '')); ?>"
                                        data-remarks=""
                                        data-source-link="<?php echo html_escape((string) ($history['source_link'] ?? '')); ?>"
                                        data-catalog-reference="<?php echo html_escape((string) ($history['catalog_reference'] ?? 'history')); ?>">
                                        <strong><?php echo html_escape((string) ($history['product_name'] ?? '')); ?></strong>
                                        <div class="small text-muted">
                                            <?php echo html_escape((string) ($history['product_variant'] ?? '')); ?>
                                            <?php if (!empty($history['unit'])) { ?> | <?php echo html_escape((string) $history['unit']); ?><?php } ?>
                                            <?php if (isset($history['unit_price']) && $history['unit_price'] !== '') { ?> | PHP <?php echo number_format((float) $history['unit_price'], 2); ?><?php } ?>
                                        </div>
                                    </button>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="text-muted text-center" style="padding:18px 0;">
                                    No matching history records found.
                                </div>
                            <?php } ?>
                        </div>
                        <?php if ($history_total_pages > 1) { ?>
                        <div class="item-catalog-history-pagination">
                                <?php
                                $prev_params = $history_base_params;
                                $prev_params['history_page'] = max(1, $history_page - 1);
                                $next_params = $history_base_params;
                                $next_params['history_page'] = min($history_total_pages, $history_page + 1);
                                ?>
                                <a class="btn btn-default btn-sm<?php echo $history_page <= 1 ? ' disabled' : ''; ?>" href="<?php echo $history_page <= 1 ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($prev_params)); ?>">
                                    <i class="fa fa-angle-left"></i> Prev
                                </a>
                                <span class="item-catalog-history-pagination__meta">
                                    Page <?php echo (int) $history_page; ?> of <?php echo (int) $history_total_pages; ?>
                                    <br><small><?php echo (int) $history_total; ?> record<?php echo (int) $history_total === 1 ? '' : 's'; ?></small>
                                </span>
                                <a class="btn btn-default btn-sm<?php echo $history_page >= $history_total_pages ? ' disabled' : ''; ?>" href="<?php echo $history_page >= $history_total_pages ? '#' : admin_url('item_catalog/non_cse_items?' . http_build_query($next_params)); ?>">
                                    Next <i class="fa fa-angle-right"></i>
                                </a>
                        </div>
                        <?php } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="itemCatalogPreviewModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:1100px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="itemCatalogPreviewModalTitle">Preview</h4>
            </div>
            <div class="modal-body item-catalog-preview-modal-body">
                <div id="itemCatalogPreviewContent" class="item-catalog-preview-content"></div>
            </div>
            <div class="modal-footer">
                <a href="#" target="_blank" rel="noopener" class="btn btn-success" id="itemCatalogPreviewOpenTab">
                    <i class="fa fa-external-link"></i> Open in New Tab
                </a>
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="nonCseItemModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="<?php echo admin_url('item_catalog/non_cse_items/save'); ?>" id="nonCseItemForm" enctype="multipart/form-data">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="item_id" id="non_cse_item_id" value="">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title" id="nonCseItemModalTitle"><?php echo _l('item_catalog_add_non_cse_item'); ?></h4>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="non_cse_product_name"><?php echo _l('item_catalog_non_cse_product_name'); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="non_cse_product_name" name="product_name" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="non_cse_product_variant"><?php echo _l('item_catalog_non_cse_variant'); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="non_cse_product_variant" name="product_variant" required>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="non_cse_product_description"><?php echo _l('item_catalog_non_cse_description'); ?></label>
                        <textarea class="form-control" rows="3" id="non_cse_product_description" name="product_description"></textarea>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="non_cse_unit"><?php echo _l('unit_name'); ?> <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="non_cse_unit" name="unit" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="non_cse_unit_price"><?php echo _l('item_catalog_non_cse_unit_price'); ?> <span class="text-danger">*</span></label>
                                <input type="number" min="0" step="0.01" class="form-control" id="non_cse_unit_price" name="unit_price" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="non_cse_catalog_reference"><?php echo _l('item_catalog_non_cse_reference'); ?></label>
                                <input type="text" class="form-control" id="non_cse_catalog_reference" name="catalog_reference">
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="non_cse_source_link"><?php echo _l('item_catalog_non_cse_source_link'); ?></label>
                        <input type="text" class="form-control" id="non_cse_source_link" name="source_link" placeholder="example.com/product-page">
                        <div class="text-muted small" style="margin-top:4px;">URLs without `https://` will be saved automatically as secure links.</div>
                    </div>
                    <div class="form-group">
                        <label for="non_cse_image_file">Item Image</label>
                        <input type="file" class="form-control" id="non_cse_image_file" name="image_file" accept=".jpg,.jpeg,.png,.gif,.webp,.bmp,.svg">
                        <div class="text-muted small" style="margin-top:4px;">Upload an image for this catalog item. If no image is uploaded, the table falls back to an image URL only when the source link itself is a direct image file.</div>
                    </div>
                    <div class="form-group" id="nonCseCurrentImageWrap" style="display:none;">
                        <label>Current Image</label>
                        <div class="item-catalog-non-cse-current-image">
                            <img src="" alt="Current image" id="nonCseCurrentImagePreview">
                        </div>
                        <div class="checkbox checkbox-danger" style="margin-top:8px;">
                            <input type="checkbox" id="non_cse_remove_image" name="remove_image" value="1">
                            <label for="non_cse_remove_image">Remove current image</label>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="non_cse_remarks"><?php echo _l('item_catalog_non_cse_remarks'); ?></label>
                        <textarea class="form-control" rows="2" id="non_cse_remarks" name="remarks"></textarea>
                    </div>
                    <div class="checkbox checkbox-primary">
                        <input type="checkbox" id="non_cse_is_active" name="is_active" value="1" checked>
                        <label for="non_cse_is_active"><?php echo _l('item_catalog_non_cse_active'); ?></label>
                    </div>
                    <div class="alert alert-info item-catalog-prefill-note">
                        <strong><?php echo _l('item_catalog_non_cse_inherit_history'); ?>:</strong>
                        <?php echo _l('item_catalog_non_cse_history_help'); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                    <button type="submit" class="btn btn-success" id="nonCseItemSubmitBtn"><?php echo _l('item_catalog_non_cse_save'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
var site_url = '<?php echo site_url(); ?>';
function itemCatalogFillNonCseForm(payload) {
    payload = payload || {};
    $('#non_cse_product_name').val(payload.productName || '');
    $('#non_cse_product_variant').val(payload.productVariant || '');
    $('#non_cse_product_description').val(payload.productDescription || '');
    $('#non_cse_unit').val(payload.unit || '');
    $('#non_cse_unit_price').val(payload.unitPrice || '');
    $('#non_cse_remarks').val(payload.remarks || '');
    $('#non_cse_source_link').val(payload.sourceLink || '');
    $('#non_cse_catalog_reference').val(payload.catalogReference || '');
    $('#non_cse_is_active').prop('checked', String(payload.isActive || '1') === '1');
    $('#non_cse_remove_image').prop('checked', false);
    $('#non_cse_image_file').val('');

    if (payload.imagePath) {
        var imageUrl = payload.imagePath.indexOf('http') === 0 ? payload.imagePath : site_url + payload.imagePath.replace(/^\/+/, '');
        $('#nonCseCurrentImagePreview').attr('src', imageUrl);
        $('#nonCseCurrentImageWrap').show();
    } else {
        $('#nonCseCurrentImagePreview').attr('src', '');
        $('#nonCseCurrentImageWrap').hide();
    }
}

$(function() {
    "use strict";

    $(document).on('click', '.item-catalog-preview-trigger, .item-catalog-link-trigger', function() {
        var previewType = $(this).data('preview-type') || 'link';
        var previewUrl = $(this).data('preview-url') || '';
        var previewTitle = $(this).data('preview-title') || 'Preview';
        var $content = $('#itemCatalogPreviewContent');
        var html = '';

        $('#itemCatalogPreviewModalTitle').text(previewTitle);
        $('#itemCatalogPreviewOpenTab').attr('href', previewUrl);

        if (previewType === 'image') {
            html = '<div class="item-catalog-preview-image-wrap">' +
                '<img src="' + $('<div>').text(previewUrl).html() + '" alt="' + $('<div>').text(previewTitle).html() + '" class="item-catalog-preview-image">' +
                '</div>';
        } else {
            html = '<div class="item-catalog-preview-link-meta">' +
                '<div class="text-muted" style="margin-bottom:8px;">' + $('<div>').text(previewUrl).html() + '</div>' +
                '<iframe src="' + $('<div>').text(previewUrl).html() + '" class="item-catalog-preview-iframe" loading="lazy"></iframe>' +
                '</div>';
        }

        $content.html(html);
        $('#itemCatalogPreviewModal').modal('show');
    });

    $('#btnAddNonCseItem').on('click', function() {
        $('#nonCseItemForm').attr('action', admin_url + 'item_catalog/non_cse_items/save');
        $('#non_cse_item_id').val('');
        $('#nonCseItemModalTitle').text('<?php echo addslashes(_l('item_catalog_add_non_cse_item')); ?>');
        $('#nonCseItemSubmitBtn').text('<?php echo addslashes(_l('item_catalog_non_cse_save')); ?>');
        $('#nonCseItemForm')[0].reset();
        $('#non_cse_is_active').prop('checked', true);
        $('#nonCseCurrentImageWrap').hide();
    });

    $(document).on('click', '.btn-edit-non-cse, .btn-history-prefill', function() {
        var isEdit = $(this).hasClass('btn-edit-non-cse');
        $('#nonCseItemForm')[0].reset();
        itemCatalogFillNonCseForm({
            productName: $(this).data('product-name'),
            productVariant: $(this).data('product-variant'),
            productDescription: $(this).data('product-description'),
            unit: $(this).data('unit'),
            unitPrice: $(this).data('unit-price'),
            remarks: $(this).data('remarks'),
            sourceLink: $(this).data('source-link'),
            imagePath: $(this).data('image-path'),
            catalogReference: $(this).data('catalog-reference'),
            isActive: $(this).data('is-active')
        });

        if (isEdit) {
            var itemId = $(this).data('id');
            $('#non_cse_item_id').val(itemId);
            $('#nonCseItemForm').attr('action', admin_url + 'item_catalog/non_cse_items/save/' + itemId);
            $('#nonCseItemModalTitle').text('<?php echo addslashes(_l('item_catalog_edit_non_cse_item')); ?>');
        } else {
            $('#non_cse_item_id').val('');
            $('#nonCseItemForm').attr('action', admin_url + 'item_catalog/non_cse_items/save');
            $('#nonCseItemModalTitle').text('<?php echo addslashes(_l('item_catalog_add_non_cse_item')); ?>');
        }

        $('#nonCseItemSubmitBtn').text('<?php echo addslashes(_l('item_catalog_non_cse_save')); ?>');
    });
});
</script>
</body>
</html>
