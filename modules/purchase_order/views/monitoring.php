<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$rows = $rows ?? [];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 25, 'total' => count($rows), 'total_pages' => 1, 'offset' => 0];
$view_type = $view_type ?? 'all';
$sort = $sort ?? 'recorded_desc';
$per_page = $per_page ?? 25;
$search = $search ?? '';
$build_query_link = function (array $overrides = []) {
    $query = $_GET;
    foreach ($overrides as $key => $value) {
        if ($value === null || $value === '') {
            unset($query[$key]);
        } else {
            $query[$key] = $value;
        }
    }
    return current_url() . (!empty($query) ? '?' . http_build_query($query) : '');
};
$sort_link = function ($sort_key_asc, $sort_key_desc) use ($sort, $build_query_link) {
    $next_sort = $sort === $sort_key_asc ? $sort_key_desc : $sort_key_asc;
    return $build_query_link(['sort' => $next_sort, 'page' => 1]);
};
$sort_indicator = function ($sort_key_asc, $sort_key_desc) use ($sort) {
    if ($sort === $sort_key_asc) {
        return ' <i class="fa fa-sort-alpha-asc"></i>';
    }
    if ($sort === $sort_key_desc) {
        return ' <i class="fa fa-sort-alpha-desc"></i>';
    }
    return ' <i class="fa fa-sort text-muted"></i>';
};
$date_sort_indicator = function ($sort_key_asc, $sort_key_desc) use ($sort) {
    if ($sort === $sort_key_asc) {
        return ' <i class="fa fa-sort-numeric-asc"></i>';
    }
    if ($sort === $sort_key_desc) {
        return ' <i class="fa fa-sort-numeric-desc"></i>';
    }
    return ' <i class="fa fa-sort text-muted"></i>';
};
$payment_badges = [
    'RECEIVED' => 'label-default',
    'IN_PROGRESS' => 'label-warning',
    'PAID' => 'label-success',
];
?>
<div id="wrapper">
<div class="content purchase-order-monitoring-page">
    <style>
        .po-monitoring-toolbar{display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap;margin-bottom:15px}
        .po-monitoring-toolbar-group{min-width:150px}
        .po-monitoring-toolbar-search{flex:1 1 340px}
        .po-monitoring-scroll{overflow-x:auto;border:1px solid #dbe6f6;border-radius:12px}
        .po-monitoring-table{min-width:2550px;margin-bottom:0}
        .po-monitoring-table thead th{background:#eef4ff;color:#1f3b63;white-space:nowrap}
        .po-monitoring-table th a{color:inherit;text-decoration:none}
        .po-monitoring-table td{vertical-align:top}
        .po-monitoring-date-head{background:#dff2eb !important;color:#165a45 !important}
        .po-monitoring-date-cell{background:#f5fcf8}
        .po-monitoring-quick-filters{display:flex;gap:8px;flex-wrap:wrap;margin-bottom:15px}
        .po-monitoring-quick-filters .btn.active{background:#2b6cb0;color:#fff;border-color:#2b6cb0}
        .po-monitoring-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;margin-top:15px}
        .po-monitoring-item-preview{font-size:12px;color:#5c6f82;margin-top:4px}
        .po-monitoring-modal-body{max-height:70vh;overflow-y:auto}
        .po-monitoring-remarks-list{padding-left:18px;margin-bottom:0}
    </style>

    <div class="panel panel-default">
        <div class="panel-heading">
            <strong><?php echo htmlspecialchars($title ?? _l('purchase_order_monitoring_title')); ?></strong>
            <div class="text-muted" style="margin-top:4px;"><?php echo htmlspecialchars(_l('purchase_order_monitoring_subtitle')); ?></div>
        </div>
        <div class="panel-body">
            <form method="get" class="po-monitoring-toolbar">
                <div class="po-monitoring-toolbar-group">
                    <label><?php echo htmlspecialchars(_l('purchase_order_monitoring_toolbar_view')); ?></label>
                    <select name="view" class="form-control">
                        <?php foreach (($view_options ?? []) as $value => $label): ?>
                        <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $view_type === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="po-monitoring-toolbar-group">
                    <label><?php echo htmlspecialchars(_l('purchase_order_monitoring_toolbar_sort')); ?></label>
                    <select name="sort" class="form-control">
                        <?php foreach (($sort_options ?? []) as $value => $label): ?>
                        <option value="<?php echo htmlspecialchars($value); ?>" <?php echo $sort === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="po-monitoring-toolbar-group">
                    <label><?php echo htmlspecialchars(_l('purchase_order_monitoring_toolbar_rows')); ?></label>
                    <select name="per_page" class="form-control">
                        <?php foreach ([10, 15, 25, 50, 100] as $size): ?>
                        <option value="<?php echo $size; ?>" <?php echo (int) $per_page === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="po-monitoring-toolbar-group po-monitoring-toolbar-search">
                    <label><?php echo htmlspecialchars(_l('purchase_order_monitoring_toolbar_search')); ?></label>
                    <div style="display:flex;gap:8px;">
                        <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="<?php echo htmlspecialchars(_l('purchase_order_monitoring_search_placeholder')); ?>">
                        <button type="submit" class="btn btn-default"><?php echo htmlspecialchars(_l('purchase_order_monitoring_toolbar_apply')); ?></button>
                    </div>
                </div>
            </form>

            <?php if (!empty($quick_filters)): ?>
            <div class="po-monitoring-quick-filters">
                <?php foreach ($quick_filters as $filter): ?>
                <a href="<?php echo htmlspecialchars($build_query_link(['view' => $filter['value'], 'page' => 1])); ?>"
                   class="btn btn-default btn-sm<?php echo $view_type === ($filter['value'] ?? '') ? ' active' : ''; ?>"
                   title="<?php echo htmlspecialchars($filter['hint'] ?? ''); ?>">
                    <?php echo htmlspecialchars($filter['label']); ?>
                    <span class="badge" style="margin-left:6px;"><?php echo (int) ($filter['count'] ?? 0); ?></span>
                </a>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <?php if (empty($rows)): ?>
            <p class="text-muted" style="padding:20px 0;margin:0;"><?php echo htmlspecialchars(_l('purchase_order_monitoring_no_records')); ?></p>
            <?php else: ?>
            <div class="po-monitoring-scroll">
                <table class="table table-hover po-monitoring-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('po_asc', 'po_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_po_number')); ?><?php echo $sort_indicator('po_asc', 'po_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('abstract_asc', 'abstract_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_abstract_number')); ?><?php echo $sort_indicator('abstract_asc', 'abstract_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('rfq_asc', 'rfq_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_rfq_number')); ?><?php echo $sort_indicator('rfq_asc', 'rfq_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('pr_asc', 'pr_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_pr_number')); ?><?php echo $sort_indicator('pr_asc', 'pr_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('ppmp_asc', 'ppmp_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_ppmp_number')); ?><?php echo $sort_indicator('ppmp_asc', 'ppmp_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('recorded_asc', 'recorded_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_recorded_received')); ?><?php echo $date_sort_indicator('recorded_asc', 'recorded_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('contract_signing_asc', 'contract_signing_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_contract_signing_po')); ?><?php echo $date_sort_indicator('contract_signing_asc', 'contract_signing_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('issued_po_asc', 'issued_po_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_issued_po')); ?><?php echo $date_sort_indicator('issued_po_asc', 'issued_po_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('dv_date_asc', 'dv_date_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_dv_date')); ?><?php echo $date_sort_indicator('dv_date_asc', 'dv_date_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('conforme_asc', 'conforme_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_conforme_date')); ?><?php echo $date_sort_indicator('conforme_asc', 'conforme_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('delivery_completion_asc', 'delivery_completion_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_delivery_completion')); ?><?php echo $date_sort_indicator('delivery_completion_asc', 'delivery_completion_desc'); ?></a></th>
                            <th class="po-monitoring-date-head"><a href="<?php echo htmlspecialchars($sort_link('award_notice_asc', 'award_notice_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_notice_of_award')); ?><?php echo $date_sort_indicator('award_notice_asc', 'award_notice_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('delivery_terms_asc', 'delivery_terms_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_delivery_terms')); ?><?php echo $sort_indicator('delivery_terms_asc', 'delivery_terms_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('office_asc', 'office_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_office')); ?><?php echo $sort_indicator('office_asc', 'office_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('vendor_asc', 'vendor_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_payee')); ?><?php echo $sort_indicator('vendor_asc', 'vendor_desc'); ?></a></th>
                            <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_item_awarded')); ?></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('amount_asc', 'amount_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_total_quoted_amount')); ?><?php echo $date_sort_indicator('amount_asc', 'amount_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('fund_asc', 'fund_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_fund_source')); ?><?php echo $sort_indicator('fund_asc', 'fund_desc'); ?></a></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('buyer_asc', 'buyer_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_buyer_name')); ?><?php echo $sort_indicator('buyer_asc', 'buyer_desc'); ?></a></th>
                            <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_dv_number')); ?></th>
                            <th><a href="<?php echo htmlspecialchars($sort_link('payment_status_asc', 'payment_status_desc')); ?>"><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_payment_status')); ?><?php echo $sort_indicator('payment_status_asc', 'payment_status_desc'); ?></a></th>
                            <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_col_remarks')); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $index => $row): ?>
                        <?php $sequence_no = (int) ($pagination['offset'] ?? 0) + $index + 1; ?>
                        <tr>
                            <td><strong><?php echo $sequence_no; ?></strong></td>
                            <td><a href="<?php echo admin_url('purchase_order/printable/' . (int) $row->id); ?>" target="_blank"><strong><?php echo htmlspecialchars($row->po_number ?: _l('purchase_order_monitoring_inline_empty')); ?></strong></a></td>
                            <td>
                                <?php if (!empty($row->abstract_number)): ?>
                                <a href="<?php echo admin_url('purchase_order/abstract_preview/' . (int) $row->pr_id); ?>" target="_blank"><?php echo htmlspecialchars($row->abstract_number); ?></a>
                                <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row->rfq_number)): ?>
                                <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . (int) $row->pr_id); ?>" target="_blank"><?php echo htmlspecialchars($row->rfq_number); ?></a>
                                <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row->pr_number)): ?>
                                <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $row->pr_id); ?>" target="_blank"><?php echo htmlspecialchars($row->pr_number); ?></a>
                                <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($row->ppmp_control_number) && !empty($row->ppmp_id)): ?>
                                <a href="<?php echo admin_url('procurement/ppmp/view/' . (int) $row->ppmp_id); ?>" target="_blank"><?php echo htmlspecialchars($row->ppmp_control_number); ?></a>
                                <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->recorded_received_at) ? htmlspecialchars(_dt($row->recorded_received_at)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->contract_signing_po_value) ? htmlspecialchars(_d($row->contract_signing_po_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->issued_po_value) ? htmlspecialchars(_d($row->issued_po_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->dv_date_value) ? htmlspecialchars(_d($row->dv_date_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->conforme_date_value) ? htmlspecialchars(_d($row->conforme_date_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->delivery_completion_value) ? htmlspecialchars(_d($row->delivery_completion_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td class="po-monitoring-date-cell"><?php echo !empty($row->notice_of_award_value) ? htmlspecialchars(_dt($row->notice_of_award_value)) : htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td><?php echo htmlspecialchars($row->delivery_terms_value ?: _l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td><?php echo htmlspecialchars($row->requesting_office ?: _l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td><span class="label label-info"><?php echo htmlspecialchars($row->company_name ?: _l('purchase_order_monitoring_inline_empty')); ?></span></td>
                            <td>
                                <button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#poMonitoringItemsModal<?php echo (int) $row->id; ?>">
                                    <?php echo htmlspecialchars(_l('purchase_order_monitoring_action_view_items')); ?>
                                </button>
                                <?php if (!empty($row->item_awarded_preview)): ?>
                                <div class="po-monitoring-item-preview"><?php echo htmlspecialchars($row->item_awarded_preview); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><strong><?php echo purchase_order_format_money($row->total_amount ?? 0); ?></strong></td>
                            <td><?php echo htmlspecialchars($row->fund_source_name ?: _l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td><?php echo htmlspecialchars($row->assigned_buyer_name ?: _l('purchase_order_monitoring_inline_empty')); ?></td>
                            <td>
                                <?php if (!empty($row->dv_document->document_number)): ?>
                                <a href="<?php echo admin_url('procurement_request/workflow/dv/' . (int) $row->pr_id); ?>" target="_blank"><?php echo htmlspecialchars($row->dv_document->document_number); ?></a>
                                <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_inline_empty')); ?></span>
                                <?php endif; ?>
                            </td>
                            <td><span class="label <?php echo $payment_badges[(string) ($row->payment_status_value ?? '')] ?? 'label-default'; ?>"><?php echo htmlspecialchars(str_replace('_', ' ', (string) ($row->payment_status_value ?? _l('purchase_order_monitoring_inline_empty')))); ?></span></td>
                            <td>
                                <button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#poMonitoringRemarksModal<?php echo (int) $row->id; ?>">
                                    <?php echo htmlspecialchars(_l('purchase_order_monitoring_action_view_remarks')); ?>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="po-monitoring-meta">
                <div><?php echo sprintf(htmlspecialchars(_l('purchase_order_monitoring_pagination_meta')), (int) $pagination['page'], (int) $pagination['total_pages'], (int) $pagination['total']); ?></div>
                <div>
                    <?php for ($page_no = 1; $page_no <= (int) $pagination['total_pages']; $page_no++): ?>
                    <a href="<?php echo htmlspecialchars($build_query_link(['page' => $page_no])); ?>" class="btn btn-xs <?php echo $page_no === (int) $pagination['page'] ? 'btn-primary' : 'btn-default'; ?>"><?php echo $page_no; ?></a>
                    <?php endfor; ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php foreach ($rows as $row): ?>
    <div class="modal fade" id="poMonitoringItemsModal<?php echo (int) $row->id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><?php echo htmlspecialchars(_l('purchase_order_monitoring_modal_items_title')); ?> - <?php echo htmlspecialchars($row->po_number ?: _l('purchase_order_monitoring_inline_empty')); ?></h4>
                </div>
                <div class="modal-body po-monitoring-modal-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_name')); ?></th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_description')); ?></th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_uom')); ?></th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_quantity')); ?></th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_unit_price')); ?></th>
                                    <th><?php echo htmlspecialchars(_l('purchase_order_monitoring_item_total_amount')); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($row->item_awarded_rows)): ?>
                                <tr><td colspan="7" class="text-center text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_no_items')); ?></td></tr>
                                <?php else: ?>
                                <?php foreach ((array) $row->item_awarded_rows as $index => $item): ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td><?php echo htmlspecialchars((string) ($item->item_name ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($item->description ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($item->uom ?? '')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($item->quantity ?? '')); ?></td>
                                    <td><?php echo purchase_order_format_money((float) ($item->unit_price ?? 0)); ?></td>
                                    <td><?php echo purchase_order_format_money((float) ($item->total_amount ?? 0)); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo htmlspecialchars(_l('purchase_order_monitoring_modal_close')); ?></button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="poMonitoringRemarksModal<?php echo (int) $row->id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-md" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><?php echo htmlspecialchars(_l('purchase_order_monitoring_modal_remarks_title')); ?> - <?php echo htmlspecialchars($row->po_number ?: _l('purchase_order_monitoring_inline_empty')); ?></h4>
                </div>
                <div class="modal-body po-monitoring-modal-body">
                    <?php if (empty($row->remarks_entries)): ?>
                    <p class="text-muted"><?php echo htmlspecialchars(_l('purchase_order_monitoring_no_remarks')); ?></p>
                    <?php else: ?>
                    <ul class="po-monitoring-remarks-list">
                        <?php foreach ((array) $row->remarks_entries as $remark): ?>
                        <li style="margin-bottom:10px;">
                            <strong><?php echo htmlspecialchars((string) ($remark['label'] ?? '')); ?></strong><br>
                            <span><?php echo nl2br(htmlspecialchars((string) ($remark['value'] ?? ''))); ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo htmlspecialchars(_l('purchase_order_monitoring_modal_close')); ?></button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
</div>
<?php init_tail(); ?>
