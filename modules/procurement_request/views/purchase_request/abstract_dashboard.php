<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$rows = $rows ?? [];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 25, 'total' => count($rows), 'total_pages' => 1];
$view_type = $view_type ?? 'all';
$sort = $sort ?? 'recorded_desc';
$per_page = $per_page ?? 25;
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
?>
<div id="wrapper">
<div class="content procurement-abs-dashboard">

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text',
        'title'    => htmlspecialchars($title ?? _l('pr_abs_dashboard_title')),
        'subtitle' => _l('pr_abs_dashboard_subtitle'),
        'actions'  => '<a href="' . admin_url('procurement_request') . '" class="btn btn-default btn-sm"><i class="fa fa-dashboard"></i> ' . htmlspecialchars(_l('pr_dashboard')) . '</a>',
    ]); ?>

    <?php echo pr_panel_open(_l('pr_abs_dashboard_title'), 'fa-table'); ?>
    <div class="pm-panel-body">
        <form method="get" class="pm-request-toolbar">
            <div class="pm-request-toolbar-group">
                <label><?php echo htmlspecialchars(_l('pr_abs_toolbar_view')); ?></label>
                <select name="view" class="form-control">
                    <?php foreach (($view_options ?? []) as $view_key => $view_label): ?>
                    <option value="<?php echo htmlspecialchars($view_key); ?>" <?php echo $view_type === $view_key ? 'selected' : ''; ?>><?php echo htmlspecialchars($view_label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pm-request-toolbar-group">
                <label><?php echo htmlspecialchars(_l('pr_abs_toolbar_sort')); ?></label>
                <select name="sort" class="form-control">
                    <?php foreach (($sort_options ?? []) as $sort_key => $sort_label): ?>
                    <option value="<?php echo htmlspecialchars($sort_key); ?>" <?php echo $sort === $sort_key ? 'selected' : ''; ?>><?php echo htmlspecialchars($sort_label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pm-request-toolbar-group">
                <label><?php echo htmlspecialchars(_l('pr_abs_toolbar_rows')); ?></label>
                <select name="per_page" class="form-control">
                    <?php foreach ([10, 15, 25, 50, 100] as $size): ?>
                    <option value="<?php echo $size; ?>" <?php echo (int) $per_page === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pm-request-toolbar-group pm-request-toolbar-search">
                <label><?php echo htmlspecialchars(_l('pr_abs_toolbar_search')); ?></label>
                <div class="pm-search-with-action">
                    <input type="text" id="abs-search" class="form-control pm-search-input" placeholder="<?php echo htmlspecialchars(_l('pr_abs_search_placeholder')); ?>">
                    <button type="submit" class="btn btn-default"><?php echo htmlspecialchars(_l('pr_abs_toolbar_apply')); ?></button>
                </div>
            </div>
        </form>

        <?php if (!empty($quick_filters)): ?>
        <div class="panel panel-default" style="margin-bottom:15px;">
            <div class="panel-body" style="padding:12px 15px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <div>
                        <strong><?php echo htmlspecialchars(_l('pr_abs_quick_filters')); ?></strong>
                        <div class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars(_l('pr_abs_quick_filters_help')); ?></div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars(_l('pr_abs_quick_filters_meta')); ?></div>
                        <button type="button" class="btn btn-default btn-sm" id="abs-toggle-quick-filters" aria-expanded="false">
                            <i class="fa fa-chevron-down"></i> <?php echo htmlspecialchars(_l('pr_abs_show_filters')); ?>
                        </button>
                    </div>
                </div>
                <div id="abs-quick-filters-collapse" style="display:none; margin-top:12px;">
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <?php foreach ($quick_filters as $filter): ?>
                        <a href="<?php echo htmlspecialchars($build_query_link(['view' => $filter['value'], 'page' => 1])); ?>"
                           class="btn btn-default btn-sm<?php echo $view_type === ($filter['value'] ?? '') ? ' active' : ''; ?>"
                           title="<?php echo htmlspecialchars($filter['hint'] ?? ''); ?>">
                            <?php echo htmlspecialchars($filter['label']); ?>
                            <span class="badge" style="margin-left:6px;"><?php echo (int) ($filter['count'] ?? 0); ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (empty($rows)): ?>
            <p class="text-muted" style="padding:20px;"><?php echo htmlspecialchars(_l('pr_abs_no_records')); ?></p>
        <?php else: ?>
        <div class="table-responsive abs-table-wrap">
            <table class="pm-table table table-hover" id="abs-table" style="min-width:2000px;">
                <thead>
                    <tr>
                        <th><a href="<?php echo htmlspecialchars($sort_link('rfq_asc', 'rfq_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_rfq_number')); ?><?php echo $sort_indicator('rfq_asc', 'rfq_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('recorded_asc', 'recorded_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_recorded_at')); ?><?php echo $date_sort_indicator('recorded_asc', 'recorded_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('abstract_asc', 'abstract_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_abstract_number')); ?><?php echo $sort_indicator('abstract_asc', 'abstract_desc'); ?></a></th>
                        <th><?php echo htmlspecialchars(_l('pr_abs_col_ppmp_number')); ?></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('po_asc', 'po_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_po_number')); ?><?php echo $sort_indicator('po_asc', 'po_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('pr_asc', 'pr_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_pr_number')); ?><?php echo $sort_indicator('pr_asc', 'pr_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('office_asc', 'office_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_requesting_office')); ?><?php echo $sort_indicator('office_asc', 'office_desc'); ?></a></th>
                        <th><?php echo htmlspecialchars(_l('pr_abs_col_pr_created_at')); ?></th>
                        <th><?php echo htmlspecialchars(_l('pr_abs_col_item_requested')); ?></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('amount_asc', 'amount_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_estimated_amount')); ?><?php echo $date_sort_indicator('amount_asc', 'amount_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('fund_asc', 'fund_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_source_of_fund')); ?><?php echo $sort_indicator('fund_asc', 'fund_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('buyer_asc', 'buyer_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_assigned_buyer')); ?><?php echo $sort_indicator('buyer_asc', 'buyer_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('program_asc', 'program_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_program')); ?><?php echo $sort_indicator('program_asc', 'program_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('abstract_created_asc', 'abstract_created_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_abstract_created_at')); ?><?php echo $date_sort_indicator('abstract_created_asc', 'abstract_created_desc'); ?></a></th>
                        <th><a href="<?php echo htmlspecialchars($sort_link('winner_asc', 'winner_desc')); ?>"><?php echo htmlspecialchars(_l('pr_abs_col_winning_supplier')); ?><?php echo $sort_indicator('winner_asc', 'winner_desc'); ?></a></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                    <?php $pr_id = (int) ($row->pr_id ?? 0); ?>
                    <tr>
                        <td>
                            <?php if (!empty($row->rfq_number)): ?>
                            <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . $pr_id); ?>" target="_blank"><strong><?php echo htmlspecialchars($row->rfq_number); ?></strong></a>
                            <?php else: ?>
                            <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo !empty($row->recorded_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime($row->recorded_at))) : htmlspecialchars(_l('pr_abs_inline_empty')); ?></td>
                        <td>
                            <?php if (!empty($row->abstract_number)): ?>
                            <a href="<?php echo admin_url('purchase_order/abstract_preview/' . $pr_id); ?>" target="_blank"><strong><?php echo htmlspecialchars($row->abstract_number); ?></strong></a>
                            <?php else: ?>
                            <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row->ppmp_control_number) && !empty($row->ppmp_id)): ?>
                            <a href="<?php echo admin_url('procurement/ppmp/view/' . (int) $row->ppmp_id); ?>" target="_blank"><strong><?php echo htmlspecialchars($row->ppmp_control_number); ?></strong></a>
                            <?php else: ?>
                            <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row->po_entries)): ?>
                                <?php $po_preview = array_slice((array) $row->po_entries, 0, 2); ?>
                                <?php foreach ($po_preview as $po_entry): ?>
                                    <div><a href="<?php echo admin_url('purchase_order/printable/' . (int) $po_entry->id); ?>" target="_blank"><?php echo htmlspecialchars($po_entry->po_number ?: _l('pr_abs_inline_empty')); ?></a></div>
                                <?php endforeach; ?>
                                <?php if (count((array) $row->po_entries) > 2): ?>
                                    <button type="button" class="btn btn-link btn-xs" data-toggle="modal" data-target="#absPoModal<?php echo $pr_id; ?>"><?php echo htmlspecialchars(_l('pr_abs_action_view_more')); ?></button>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!empty($row->pr_number)): ?>
                            <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . $pr_id); ?>" target="_blank"><strong><?php echo htmlspecialchars($row->pr_number); ?></strong></a>
                            <?php else: ?>
                            <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($row->requesting_office ?: _l('pr_abs_inline_empty')); ?></td>
                        <td><?php echo !empty($row->pr_created_at) ? htmlspecialchars(date('M d, Y', strtotime($row->pr_created_at))) : htmlspecialchars(_l('pr_abs_inline_empty')); ?></td>
                        <td><button type="button" class="btn btn-default btn-xs" data-toggle="modal" data-target="#absItemsModal<?php echo $pr_id; ?>"><?php echo htmlspecialchars(_l('pr_abs_action_view_items')); ?></button></td>
                        <td><strong><?php echo pr_format_money((float) ($row->abc_amount ?? 0)); ?></strong></td>
                        <td><?php echo htmlspecialchars($row->fund_source_name ?: _l('pr_abs_inline_empty')); ?></td>
                        <td><?php echo htmlspecialchars($row->assigned_buyer_name ?: _l('pr_abs_inline_empty')); ?></td>
                        <td><?php echo htmlspecialchars($row->program_name ?: _l('pr_abs_inline_empty')); ?></td>
                        <td><?php echo !empty($row->abstract_prepared_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime($row->abstract_prepared_at))) : htmlspecialchars(_l('pr_abs_inline_empty')); ?></td>
                        <td>
                            <?php if (!empty($row->winning_supplier_groups)): ?>
                                <?php $winner_preview = array_slice((array) $row->winning_supplier_groups, 0, 2); ?>
                                <?php $winner_badge_classes = ['label-primary', 'label-success', 'label-warning', 'label-info', 'label-danger']; ?>
                                <?php foreach ($winner_preview as $winner_index => $winner_group): ?>
                                    <?php $badge_class = $winner_badge_classes[$winner_index % count($winner_badge_classes)]; ?>
                                    <div style="margin-bottom:4px;"><span class="label <?php echo $badge_class; ?>"><?php echo htmlspecialchars($winner_group['vendor_name'] ?? _l('pr_abs_inline_empty')); ?></span></div>
                                <?php endforeach; ?>
                                <?php if (count((array) $row->winning_supplier_groups) > 2): ?>
                                <button type="button" class="btn btn-link btn-xs" data-toggle="modal" data-target="#absWinnerModal<?php echo $pr_id; ?>"><?php echo htmlspecialchars(_l('pr_abs_action_view_more')); ?></button>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted"><?php echo htmlspecialchars(_l('pr_abs_inline_empty')); ?></span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="pm-pagination-bar">
            <div class="pm-pagination-meta">
                <?php echo sprintf(htmlspecialchars(_l('pr_abs_pagination_meta')), (int) $pagination['page'], (int) $pagination['total_pages'], (int) $pagination['total']); ?>
            </div>
            <div class="pm-pagination-links">
                <?php for ($page_no = 1; $page_no <= (int) $pagination['total_pages']; $page_no++): ?>
                <a href="<?php echo htmlspecialchars($build_query_link(['page' => $page_no])); ?>" class="btn btn-xs <?php echo $page_no === (int) $pagination['page'] ? 'btn-primary' : 'btn-default'; ?>">
                    <?php echo $page_no; ?>
                </a>
                <?php endfor; ?>
            </div>
        </div>

        <?php foreach ($rows as $row): ?>
        <?php $pr_id = (int) ($row->pr_id ?? 0); ?>
        <div class="modal fade" id="absItemsModal<?php echo $pr_id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        <h4 class="modal-title"><?php echo htmlspecialchars(_l('pr_abs_modal_items_title')); ?> - <?php echo htmlspecialchars($row->pr_number ?: _l('pr_abs_inline_empty')); ?></h4>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_item_qty')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_item_unit')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_item_name')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_item_description')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ((array) $row->pr_items as $index => $item): ?>
                                    <tr>
                                        <td><?php echo (int) $index + 1; ?></td>
                                        <td><?php echo htmlspecialchars((string) ($item->quantity ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($item->unit ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($item->item_name ?? $item->general_name ?? '')); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($item->description ?? '')); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo htmlspecialchars(_l('pr_abs_modal_close')); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="absPoModal<?php echo $pr_id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        <h4 class="modal-title"><?php echo htmlspecialchars(_l('pr_abs_modal_po_title')); ?> - <?php echo htmlspecialchars($row->pr_number ?: _l('pr_abs_inline_empty')); ?></h4>
                    </div>
                    <div class="modal-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_col_po_number')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_po_vendor')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_po_status')); ?></th>
                                        <th><?php echo htmlspecialchars(_l('pr_abs_po_open')); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ((array) $row->po_entries as $po_entry): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars((string) ($po_entry->po_number ?? _l('pr_abs_inline_empty'))); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($po_entry->company_name ?? _l('pr_abs_inline_empty'))); ?></td>
                                        <td><?php echo htmlspecialchars(ucfirst((string) ($po_entry->status ?? 'draft'))); ?></td>
                                        <td><a href="<?php echo admin_url('purchase_order/printable/' . (int) $po_entry->id); ?>" target="_blank" class="btn btn-default btn-xs"><?php echo htmlspecialchars(_l('pr_abs_po_open')); ?></a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo htmlspecialchars(_l('pr_abs_modal_close')); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="absWinnerModal<?php echo $pr_id; ?>" tabindex="-1" role="dialog" aria-hidden="true">
            <div class="modal-dialog modal-lg" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                        <h4 class="modal-title"><?php echo htmlspecialchars(_l('pr_abs_modal_winners_title')); ?> - <?php echo htmlspecialchars($row->abstract_number ?: _l('pr_abs_inline_empty')); ?></h4>
                    </div>
                    <div class="modal-body abs-winner-modal-body">
                        <?php $winner_section_classes = ['abs-winner-card-blue', 'abs-winner-card-green', 'abs-winner-card-amber', 'abs-winner-card-red', 'abs-winner-card-slate']; ?>
                        <?php foreach ((array) $row->winning_supplier_groups as $winner_index => $winner_group): ?>
                        <div class="panel panel-default abs-winner-card <?php echo $winner_section_classes[$winner_index % count($winner_section_classes)]; ?>">
                            <div class="panel-heading abs-winner-card-heading">
                                <strong><?php echo htmlspecialchars($winner_group['vendor_name'] ?? _l('pr_abs_inline_empty')); ?></strong>
                            </div>
                            <div class="panel-body">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                        <thead>
                                            <tr>
                                                <th><?php echo htmlspecialchars(_l('pr_abs_winner_items')); ?></th>
                                                <th><?php echo htmlspecialchars(_l('pr_abs_winner_quantity')); ?></th>
                                                <th><?php echo htmlspecialchars(_l('pr_abs_winner_unit')); ?></th>
                                                <th><?php echo htmlspecialchars(_l('pr_abs_winner_unit_price')); ?></th>
                                                <th><?php echo htmlspecialchars(_l('pr_abs_winner_quoted_amount')); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ((array) ($winner_group['items'] ?? []) as $winner_item): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars((string) ($winner_item->offer_description ?? $winner_item->item_name ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars((string) ($winner_item->quantity ?? '')); ?></td>
                                                <td><?php echo htmlspecialchars((string) ($winner_item->unit ?? _l('pr_abs_inline_empty'))); ?></td>
                                                <td><?php echo pr_format_money((float) ($winner_item->unit_price ?? 0)); ?></td>
                                                <td><?php echo pr_format_money(((float) ($winner_item->unit_price ?? 0) * (float) ($winner_item->quantity ?? 0))); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo htmlspecialchars(_l('pr_abs_modal_close')); ?></button>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php echo pr_panel_close(); ?>
</div>
</div>

<style>
.procurement-abs-dashboard #abs-table thead th {
    background: #e8f0e6;
    color: #27411f;
    border-bottom: 2px solid #c9d8c5;
    font-weight: 700;
    white-space: nowrap;
}
.procurement-abs-dashboard #abs-table thead th a {
    color: inherit;
    text-decoration: none;
}
.procurement-abs-dashboard .abs-table-wrap {
    overflow-x: auto;
}
.procurement-abs-dashboard .pm-request-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
}
.procurement-abs-dashboard .pm-request-toolbar-group {
    flex: 0 0 auto;
}
.procurement-abs-dashboard .pm-request-toolbar-search {
    flex: 0 1 360px;
    min-width: 260px;
}
.procurement-abs-dashboard .pm-search-with-action {
    display: flex;
    align-items: center;
    gap: 8px;
}
.procurement-abs-dashboard .pm-search-with-action .pm-search-input {
    flex: 1 1 auto;
}
.procurement-abs-dashboard .btn.active {
    box-shadow: inset 0 0 0 1px rgba(0,0,0,0.08);
}
.procurement-abs-dashboard .abs-winner-modal-body {
    max-height: 70vh;
    overflow-y: auto;
}
.procurement-abs-dashboard .abs-winner-card {
    border-width: 2px;
}
.procurement-abs-dashboard .abs-winner-card-heading {
    color: #fff;
    font-size: 15px;
}
.procurement-abs-dashboard .abs-winner-card-blue {
    border-color: #2f6cad;
}
.procurement-abs-dashboard .abs-winner-card-blue .abs-winner-card-heading {
    background: #2f6cad;
}
.procurement-abs-dashboard .abs-winner-card-green {
    border-color: #2e7d32;
}
.procurement-abs-dashboard .abs-winner-card-green .abs-winner-card-heading {
    background: #2e7d32;
}
.procurement-abs-dashboard .abs-winner-card-amber {
    border-color: #b26a00;
}
.procurement-abs-dashboard .abs-winner-card-amber .abs-winner-card-heading {
    background: #b26a00;
}
.procurement-abs-dashboard .abs-winner-card-red {
    border-color: #b23a48;
}
.procurement-abs-dashboard .abs-winner-card-red .abs-winner-card-heading {
    background: #b23a48;
}
.procurement-abs-dashboard .abs-winner-card-slate {
    border-color: #4e5d6c;
}
.procurement-abs-dashboard .abs-winner-card-slate .abs-winner-card-heading {
    background: #4e5d6c;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('abs-search');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            var value = this.value.toLowerCase();
            document.querySelectorAll('#abs-table tbody tr').forEach(function (row) {
                row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
            });
        });
    }

    var quickToggle = document.getElementById('abs-toggle-quick-filters');
    var quickCollapse = document.getElementById('abs-quick-filters-collapse');
    if (quickToggle && quickCollapse) {
        quickToggle.addEventListener('click', function () {
            var isOpen = quickCollapse.style.display !== 'none';
            quickCollapse.style.display = isOpen ? 'none' : 'block';
            quickToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            quickToggle.innerHTML = '<i class="fa fa-chevron-down"></i> ' + (isOpen ? <?php echo json_encode(_l('pr_abs_show_filters')); ?> : <?php echo json_encode(_l('pr_abs_hide_filters')); ?>);
        });
    }
});
</script>

<?php init_tail(); ?>
