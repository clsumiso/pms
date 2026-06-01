<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="pm-page-header">
            <div>
                <h3><i class="fa fa-truck"></i><?php echo html_entity_decode($title); ?></h3>
                <div class="pm-subtitle">
                    <?php echo _l('item_catalog_vendor_intro'); ?>
                </div>
            </div>
            <div class="text-right">
                <?php if (has_permission('purchase_vendor_items', '', 'create') || is_admin()) { ?>
                    <a href="<?php echo admin_url('purchase/new_vendor_items'); ?>" class="btn pm-workflow-btn">
                        <i class="fa fa-plus"></i> <?php echo _l('item_catalog_vendor_open_purchase'); ?>
                    </a>
                <?php } ?>
            </div>
        </div>

        <div class="pm-alert-banner">
            <i class="fa fa-info-circle"></i>
            <strong><?php echo _l('item_catalog_manage_mappings'); ?>:</strong>
            <?php echo _l('item_catalog_legacy_editor_note'); ?>
        </div>

        <div class="pm-panel">
            <div class="pm-panel-header">
                <span><i class="fa fa-filter"></i>Filters</span>
            </div>
            <div class="pm-panel-body">
                <div class="row">
                    <div class="col-md-4">
                        <?php echo render_select('vendor_filter', $vendors, ['userid', 'company'], 'vendors', '', ['multiple' => true, 'data-actions-box' => true], [], '', '', false); ?>
                    </div>
                    <div class="col-md-4">
                        <?php echo render_select('group_items_filter', $commodity_groups, ['id', 'name'], 'group_item', '', ['multiple' => true, 'data-actions-box' => true], [], '', '', false); ?>
                    </div>
                    <div class="col-md-4">
                        <label for="item_select"><?php echo _l('items'); ?></label>
                        <?php $this->load->view('purchase/item_include/main_item_select'); ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="pm-panel">
            <div class="pm-panel-header">
                <span><i class="fa fa-table"></i><?php echo _l('item_catalog_vendor_catalog'); ?></span>
                <a href="<?php echo admin_url('purchase/vendor_items'); ?>" class="btn btn-xs btn-default">
                    <?php echo _l('item_catalog_open_legacy_editor'); ?>
                </a>
            </div>
            <div class="pm-panel-body">
                <?php render_datatable([
                    _l('vendors'),
                    _l('items'),
                    _l('date_create'),
                    _l('options'),
                ], 'item-catalog-non-cse-table', [], [
                    'id' => 'table-item-catalog-non-cse',
                    'data-last-order-identifier' => 'table-vendor-items',
                    'data-default-order' => get_table_last_order('table-vendor-items'),
                ]); ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
var itemCatalogNonCseParams = {
    "vendor_filter": '[name="vendor_filter"]',
    "items_filter": '[name="item_select"]',
    "group_items_filter": '[name="group_items_filter"]'
};

$(function() {
    "use strict";

    init_ajax_search('items', '#item_select.ajax-search', undefined, admin_url + 'purchase/pur_commodity_code_search');
    initDataTable('.table-item-catalog-non-cse-table', admin_url + 'purchase/vendor_items_table', [3], [3], itemCatalogNonCseParams, [1, 'desc']);

    $('select[name="vendor_filter"], select[name="item_select"], select[name="group_items_filter"]').on('change', function() {
        $('.table-item-catalog-non-cse-table').DataTable().ajax.reload();
    });
});
</script>
</body>
</html>
