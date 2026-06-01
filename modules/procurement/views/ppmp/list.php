<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php require_once dirname(__DIR__) . '/partials/workflow_template.php'; ?>
<?php
$subtitle_map = [
    'all' => 'All PPMP and Supplemental PPMP records in the system',
    'mine' => 'PPMP requests you have created',
    'pending' => 'PPMP requests awaiting your action',
    'ppmp_pr' => 'Approved PPMP records available for PR linkage',
];
$pagination = isset($pagination) ? $pagination : ['page' => 1, 'per_page' => 10, 'total' => count($ppmp_list), 'total_pages' => 1];
$highlight_review = false;
$highlight_unread = false;
if (!empty($quick_filters)) {
    foreach ($quick_filters as $quick_filter) {
        if (($quick_filter['key'] ?? '') === 'needs_review' && (int) ($quick_filter['count'] ?? 0) > 0) {
            $highlight_review = true;
        }
        if (($quick_filter['key'] ?? '') === 'new_only' && (int) ($quick_filter['count'] ?? 0) > 0) {
            $highlight_unread = true;
        }
    }
}
$ppmp_filter_class = function ($filter) {
    $type = (string) ($filter['type'] ?? '');
    $value = strtolower((string) ($filter['value'] ?? ''));
    $key = (string) ($filter['key'] ?? '');

    if ($key === 'new_only') {
        return ' pm-quick-filter-new';
    }
    if ($type === 'status') {
        if ($value === 'rejected') {
            return ' pm-quick-filter-danger';
        }
        if ($value === 'returned') {
            return ' pm-quick-filter-returned';
        }
        if ($value === 'approved') {
            return ' pm-quick-filter-completed';
        }
    }
    if ($type === 'stage' && in_array($value, [(string) PPMP_STAGE_COMPLETED], true)) {
        return ' pm-quick-filter-completed';
    }

    return '';
};
?>
<div id="wrapper">
    <div class="content procurement-ppmp-list">
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_page_header(array(
                    'title' => $title,
                    'subtitle' => $subtitle_map[$view_type] ?? 'Procurement overview of PPMP records',
                    'icon' => 'fa-list-alt',
                    'actions' => procurement_workflow_button_html()
                        . (!empty($can_create_ppmp) ? '
                        <a href="' . admin_url('procurement/ppmp/create/common') . '" class="btn btn-sm"><i class="fa fa-list"></i> New PPMP (Common)</a>
                        <a href="' . admin_url('procurement/ppmp/create/supplemental') . '" class="btn btn-sm"><i class="fa fa-plus"></i> New Supplemental PPMP</a>' : '')
                )); ?>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_panel_open('PPMP Request Records', 'fa-table'); ?>

                <div class="pm-panel-body" style="padding:15px 18px 12px;">
                    <form method="get" class="pm-request-toolbar">
                        <div class="pm-request-toolbar-group" style="min-width:110px; flex:0 0 110px;">
                            <label>View</label>
                            <select id="scope-switcher" class="form-control">
                                <option value="<?php echo $scope_options['all']; ?>" <?php echo $view_type === 'all' ? 'selected' : ''; ?>>All</option>
                                <option value="<?php echo $scope_options['mine']; ?>" <?php echo $view_type === 'mine' ? 'selected' : ''; ?>>Mine</option>
                                <option value="<?php echo $scope_options['pending']; ?>" <?php echo $view_type === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            </select>
                        </div>
                        <div class="pm-request-toolbar-group" style="min-width:150px; flex:0 0 150px;">
                            <label>Sort</label>
                            <select name="sort" class="form-control">
                                <?php foreach (($sort_options ?? []) as $sort_key => $sort_label): ?>
                                <option value="<?php echo htmlspecialchars($sort_key); ?>" <?php echo ($sort ?? 'created_desc') === $sort_key ? 'selected' : ''; ?>><?php echo htmlspecialchars($sort_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="pm-request-toolbar-group" style="min-width:90px; flex:0 0 90px;">
                            <label>Rows</label>
                            <select name="per_page" class="form-control">
                                <?php foreach ([5, 10, 15, 25, 50] as $size): ?>
                                <option value="<?php echo $size; ?>" <?php echo (int) ($per_page ?? 10) === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="pm-request-toolbar-group pm-request-toolbar-search" style="min-width:260px; flex:1 1 260px;">
                            <label>Search</label>
                            <div class="pm-search-with-action">
                                <input type="text" id="ppmp-search" class="form-control pm-search-input"
                                       placeholder="Search by control #, purpose, requestor, department...">
                                <button type="submit" class="btn btn-default">Apply</button>
                            </div>
                        </div>
                    </form>
                </div>

                <?php if (!empty($quick_filters)): ?>
                <div class="pm-panel-body" style="padding:12px 18px;">
                    <div class="panel panel-default" style="margin-bottom:0;">
                        <div class="panel-body" style="padding:12px 15px;">
                            <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                                <div>
                                    <strong>Quick Filters</strong>
                                    <div class="text-muted" style="font-size:12px;">Use these buttons to quickly focus on the PPMPs that need attention.</div>
                                </div>
                                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                    <div class="text-muted" style="font-size:12px;">Counts are based on the current visible dataset for this page scope.</div>
                                    <button type="button"
                                            class="btn btn-default btn-sm"
                                            id="ppmp-toggle-quick-filters"
                                            data-target="#ppmp-quick-filters-collapse"
                                            aria-expanded="false">
                                        <i class="fa fa-chevron-down"></i> Show Filters
                                    </button>
                                </div>
                            </div>
                            <?php
                            $primary_filters = [];
                            $status_filters = [];
                            $stage_filters = [];
                            foreach ($quick_filters as $filter) {
                                if (in_array(($filter['key'] ?? ''), ['all', 'needs_review', 'new_only'], true)) {
                                    $primary_filters[] = $filter;
                                } elseif (($filter['type'] ?? '') === 'status') {
                                    $status_filters[] = $filter;
                                } elseif (($filter['type'] ?? '') === 'stage') {
                                    $stage_filters[] = $filter;
                                }
                            }
                            ?>
                            <div id="ppmp-quick-filters-collapse" style="display:none; margin-top:12px;">
                            <div id="ppmp-quick-filters">
                                <?php if (!empty($primary_filters)): ?>
                                <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                                    <?php foreach ($primary_filters as $filter): ?>
                                    <?php $is_urgent_filter = ($filter['key'] ?? '') === 'needs_review' && (int) ($filter['count'] ?? 0) > 0; ?>
                                    <button type="button"
                                            class="btn btn-default btn-sm ppmp-quick-filter<?php echo ($filter['key'] ?? '') === 'all' ? ' active' : ''; ?><?php echo $is_urgent_filter ? ' pm-quick-filter-urgent' : ''; ?><?php echo $ppmp_filter_class($filter); ?>"
                                            data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                            data-filter-value="<?php echo htmlspecialchars((string) $filter['value']); ?>">
                                        <?php echo htmlspecialchars($filter['label']); ?>
                                        <span class="badge" style="margin-left:6px;"><?php echo (int) $filter['count']; ?></span>
                                    </button>
                                    <?php endforeach; ?>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($status_filters)): ?>
                                <div style="margin-bottom:10px;">
                                    <div class="text-muted" style="font-size:12px; font-weight:600; margin-bottom:6px;">Transaction Status</div>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <?php foreach ($status_filters as $filter): ?>
                                        <button type="button"
                                                class="btn btn-default btn-sm ppmp-quick-filter<?php echo $ppmp_filter_class($filter); ?>"
                                                data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                                data-filter-value="<?php echo htmlspecialchars((string) $filter['value']); ?>">
                                            <?php echo htmlspecialchars($filter['label']); ?>
                                            <span class="badge" style="margin-left:6px;"><?php echo (int) $filter['count']; ?></span>
                                        </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <?php if (!empty($stage_filters)): ?>
                                <div>
                                    <div class="text-muted" style="font-size:12px; font-weight:600; margin-bottom:6px;">Current Stage</div>
                                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                                        <?php foreach ($stage_filters as $filter): ?>
                                        <button type="button"
                                                class="btn btn-default btn-sm ppmp-quick-filter<?php echo $ppmp_filter_class($filter); ?>"
                                                data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                                data-filter-value="<?php echo htmlspecialchars((string) $filter['value']); ?>">
                                            <?php echo htmlspecialchars($filter['label']); ?>
                                            <span class="badge" style="margin-left:6px;"><?php echo (int) $filter['count']; ?></span>
                                        </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

                <div class="pm-panel-body-flush" style="padding:0 18px 16px;">
                    <?php if (empty($ppmp_list)): ?>
                        <p class="text-muted" style="padding:20px 0;">No PPMP records found.</p>
                    <?php else: ?>
                    <div class="table-responsive">
                        <table class="pm-table table table-hover" id="ppmp-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Control #</th>
                                    <th>Type</th>
                                    <th>Project Purpose</th>
                                    <th>Requestor</th>
                                    <th>Department</th>
                                    <th>Source of Funds</th>
                                    <th>Estimated Budget</th>
                                    <th>Total Amount</th>
                                    <?php if (!empty($show_pr_column)): ?><th>Purchase Request</th><?php endif; ?>
                                    <th>Current Stage</th>
                                    <th>Status</th>
                                    <th>Created</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($ppmp_list as $ppmp): ?>
                                <tr data-stage="<?php echo (int) $ppmp['current_stage']; ?>"
                                    data-status="<?php echo htmlspecialchars(strtolower((string) $ppmp['overall_status'])); ?>"
                                    data-needs-review="<?php echo !empty($ppmp['can_quick_review']) ? '1' : '0'; ?>"
                                    data-unread="<?php echo !empty($ppmp['is_unread_for_user']) ? '1' : '0'; ?>">
                                    <td><?php echo (int) $ppmp['id']; ?></td>
                                    <td>
                                        <?php echo !empty($ppmp['control_number']) ? htmlspecialchars($ppmp['control_number']) : '<span class="text-muted">--</span>'; ?>
                                        <?php if (!empty($ppmp['has_unresolved_non_cse_items'])): ?>
                                            <br><span class="label label-warning" data-toggle="tooltip" title="<?php echo htmlspecialchars($ppmp['pr_gate_message'] ?: 'BAC must accept or map all Non-CSE items before PR creation can proceed.'); ?>">
                                                <i class="fa fa-warning"></i> Non-CSE Review Pending
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($ppmp['can_quick_review'])): ?>
                                            <br><span class="label label-warning" style="display:inline-block; margin-top:4px;">
                                                <?php echo !empty($ppmp['control_number']) ? 'Awaiting your action' : 'New for you'; ?>
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="label label-<?php echo $ppmp['ppmp_type'] == 'common' ? 'info' : 'primary'; ?>">
                                            <?php echo $ppmp['ppmp_type'] == 'common' ? 'Common' : 'Supplemental'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span title="<?php echo htmlspecialchars((string) ($ppmp['project_purpose'] ?? '')); ?>">
                                            <?php echo htmlspecialchars(character_limiter((string) ($ppmp['project_purpose'] ?? ''), 55)); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars((string) ($ppmp['staff_name'] ?? '—')); ?></td>
                                    <td><?php echo htmlspecialchars((string) ($ppmp['department_name'] ?? '—')); ?></td>
                                    <td><small><?php echo htmlspecialchars((string) (($ppmp['fund_source_name'] ?? '') !== '' ? $ppmp['fund_source_name'] : '—')); ?></small></td>
                                    <td class="text-right"><?php echo procurement_format_money($ppmp['estimated_budget']); ?></td>
                                    <td class="text-right"><?php echo procurement_format_money($ppmp['total_amount']); ?></td>
                                    <?php if (!empty($show_pr_column)): ?>
                                    <td>
                                        <?php $pr_links = $ppmp_pr_links_map[$ppmp['id']] ?? []; ?>
                                        <?php if (empty($pr_links)): ?>
                                            <span class="text-muted">No PR yet</span>
                                        <?php else: ?>
                                            <?php foreach ($pr_links as $pr_link): ?>
                                                <div style="margin-bottom:4px;">
                                                    <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $pr_link['id']); ?>">
                                                        <?php echo htmlspecialchars($pr_link['pr_number'] ?: 'PR#' . $pr_link['id']); ?>
                                                    </a>
                                                    <span class="label label-<?php echo $pr_link['overall_status'] === 'approved' ? 'success' : ($pr_link['overall_status'] === 'rejected' ? 'danger' : 'warning'); ?>">
                                                        <?php echo htmlspecialchars(ucfirst($pr_link['overall_status'])); ?>
                                                    </span>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td>
                                        <span class="label label-<?php echo procurement_get_stage_class($ppmp['current_stage']); ?>">
                                            <?php echo procurement_get_stage_label($ppmp['current_stage']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php
                                        $status_class = 'default';
                                        if ($ppmp['overall_status'] == 'approved') $status_class = 'success';
                                        elseif ($ppmp['overall_status'] == 'returned') $status_class = 'warning';
                                        elseif ($ppmp['overall_status'] == 'rejected') $status_class = 'danger';
                                        ?>
                                        <span class="label label-<?php echo $status_class; ?>">
                                            <?php echo ucfirst($ppmp['overall_status']); ?>
                                        </span>
                                    </td>
                                    <td><small><?php echo _d($ppmp['created_at']); ?></small></td>
                                    <td>
                                        <a href="<?php echo admin_url('procurement/ppmp/view/' . $ppmp['id']); ?>" class="btn btn-xs btn-default" title="View">
                                            <i class="fa fa-eye"></i>
                                        </a>
                                        <a href="<?php echo admin_url('procurement/ppmp/tracker/' . $ppmp['id']); ?>" class="btn btn-xs pm-btn-summary" title="Summary Tracker">
                                            <i class="fa fa-map-signs"></i> Summary
                                        </a>
                                        <?php if (!empty($can_edit_records) && $ppmp['current_stage'] == PPMP_STAGE_DRAFT && ($ppmp['staff_id'] == get_staff_user_id() || is_admin())): ?>
                                        <a href="<?php echo admin_url('procurement/ppmp/edit/' . $ppmp['id']); ?>" class="btn btn-xs pm-btn-edit" title="Edit">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!empty($can_delete_records) && $ppmp['overall_status'] == PPMP_STATUS_RETURNED && $ppmp['current_stage'] == PPMP_STAGE_DRAFT && $ppmp['staff_id'] == get_staff_user_id()): ?>
                                        <a href="#" class="btn btn-xs pm-btn-delete btn-delete-ppmp" data-ppmp-id="<?php echo $ppmp['id']; ?>" title="Delete Returned Request">
                                            <i class="fa fa-trash"></i> Delete
                                        </a>
                                        <?php endif; ?>
                                        <?php if (!empty($ppmp['can_create_pr_now']) && $ppmp['current_stage'] == PPMP_STAGE_COMPLETED): ?>
                                        <a href="<?php echo admin_url('procurement_request/purchase_request/create/' . $ppmp['id']); ?>" class="btn btn-xs btn-success" title="Create Purchase Request">
                                            <i class="fa fa-file-text-o"></i> Create PR
                                        </a>
                                        <?php elseif ((int) $ppmp['current_stage'] === (int) PPMP_STAGE_COMPLETED && (int) ($ppmp['staff_id'] ?? 0) === (int) get_staff_user_id() && !empty($ppmp['is_pr_fully_consumed'])): ?>
                                        <button type="button"
                                                class="btn btn-xs btn-default"
                                                disabled="disabled"
                                                data-toggle="tooltip"
                                                title="<?php echo htmlspecialchars($ppmp['pr_gate_message'] ?: 'All PPMP item quantities have already been allocated across existing Purchase Requests.'); ?>"
                                                style="opacity:.85;">
                                            <i class="fa fa-check-square-o"></i> PR Full
                                        </button>
                                        <?php elseif ((int) $ppmp['current_stage'] === (int) PPMP_STAGE_COMPLETED && (int) ($ppmp['staff_id'] ?? 0) === (int) get_staff_user_id() && !empty($ppmp['has_unresolved_non_cse_items'])): ?>
                                        <button type="button"
                                                class="btn btn-xs btn-default"
                                                disabled="disabled"
                                                data-toggle="tooltip"
                                                title="<?php echo htmlspecialchars($ppmp['pr_gate_message'] ?: 'Purchase Request creation is blocked until BAC accepts or maps all Non-CSE items.'); ?>"
                                                style="opacity:.85;">
                                            <i class="fa fa-lock"></i> PR Blocked
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>

                <div class="pm-pagination-bar" style="padding:0 18px 18px; display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap;">
                    <div class="pm-pagination-meta">
                        Showing page <?php echo (int) $pagination['page']; ?> of <?php echo (int) $pagination['total_pages']; ?>
                        | Total records: <?php echo (int) $pagination['total']; ?>
                    </div>
                    <div class="pm-pagination-links" style="display:flex; justify-content:flex-end; gap:4px; flex-wrap:wrap; margin-left:auto;">
                        <?php
                        $query = $_GET;
                        for ($page_no = 1; $page_no <= (int) $pagination['total_pages']; $page_no++):
                            $query['page'] = $page_no;
                            $link = current_url() . (!empty($query) ? '?' . http_build_query($query) : '');
                        ?>
                            <a href="<?php echo htmlspecialchars($link); ?>" class="btn btn-xs <?php echo $page_no === (int) $pagination['page'] ? 'btn-primary' : 'btn-default'; ?>">
                                <?php echo $page_no; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                </div>

                <?php echo procurement_panel_close(); ?>
            </div>
        </div>
    </div>
</div>
<?php echo procurement_workflow_modal_html(); ?>

<?php init_tail(); ?>
<style>
.procurement-ppmp-list #ppmp-table thead th,
.procurement-pr-list #pr-table thead th {
    background: #e8f0e6;
    color: #27411f;
    border-bottom: 2px solid #c9d8c5;
    font-weight: 700;
}
.pm-request-toolbar {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: flex-end;
}
.pm-request-toolbar-group {
    flex: 0 0 auto;
}
.pm-request-toolbar-search {
    flex: 0 1 320px !important;
    min-width: 240px;
}
.pm-search-with-action {
    display: flex;
    align-items: center;
    gap: 8px;
}
.pm-search-with-action .pm-search-input {
    flex: 1 1 auto;
}
.pm-search-with-action .btn {
    flex: 0 0 auto;
}
.pm-quick-filter-urgent {
    background: #fff4e5;
    border-color: #f0ad4e;
    color: #8a5a00;
    font-weight: 600;
}
.pm-quick-filter-urgent .badge {
    background: #f0ad4e;
}
.pm-quick-filter-new {
    background: #fdecea;
    border-color: #d9534f;
    color: #a12622;
    font-weight: 600;
}
.pm-quick-filter-new .badge {
    background: #d9534f;
}
.pm-quick-filter-danger {
    background: #f8d7da;
    border-color: #d9534f;
    color: #8b1e24;
    font-weight: 600;
}
.pm-quick-filter-danger .badge {
    background: #d9534f;
}
.pm-quick-filter-returned {
    background: #fff3cd;
    border-color: #f0ad4e;
    color: #8a5a00;
    font-weight: 600;
}
.pm-quick-filter-returned .badge {
    background: #f0ad4e;
}
.pm-quick-filter-completed {
    background: #e7f6ea;
    border-color: #5cb85c;
    color: #256029;
    font-weight: 600;
}
.pm-quick-filter-completed .badge {
    background: #5cb85c;
}
.pm-unread-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 4px;
}
.pm-unread-dot {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    background: #d9534f;
    display: inline-block;
    box-shadow: 0 0 0 2px rgba(217, 83, 79, 0.15);
}
.pm-quick-filters-toggle-open .fa {
    transform: rotate(180deg);
}
.procurement-ppmp-list #ppmp-quick-filters .btn.active {
    box-shadow: inset 0 0 0 1px rgba(0,0,0,0.08);
}
</style>
<script>
$(function(){
    var $searchInput = $('#ppmp-search');
    var $rows = $('#ppmp-table tbody tr');
    var $quickCollapse = $('#ppmp-quick-filters-collapse');
    var $quickToggle = $('#ppmp-toggle-quick-filters');

    $('#scope-switcher').on('change', function() {
        window.location.href = $(this).val();
    });

    $rows.each(function() {
        $(this).attr('data-quick-visible', '1');
    });

    function applyVisibleRows() {
        var searchValue = ($searchInput.val() || '').toLowerCase();
        $rows.each(function() {
            var $row = $(this);
            var matchesSearch = $row.text().toLowerCase().indexOf(searchValue) !== -1;
            var matchesQuick = String($row.attr('data-quick-visible')) !== '0';
            $row.toggle(matchesSearch && matchesQuick);
        });
    }

    $searchInput.on('keyup', applyVisibleRows);

    $('.ppmp-quick-filter').on('click', function() {
        var $btn = $(this);
        var filterType = $btn.data('filter-type');
        var filterValue = String($btn.data('filter-value'));

        $('.ppmp-quick-filter').removeClass('active btn-primary').each(function() {
            var $item = $(this);
            if ($item.hasClass('pm-quick-filter-urgent')) {
                $item.addClass('btn-default');
            } else {
                $item.addClass('btn-default');
            }
        });
        $btn.removeClass('btn-default btn-info').addClass('btn-primary active');

        $rows.each(function() {
            var $row = $(this);
            var matches = true;

            if (filterType === 'review') {
                matches = String($row.data('needs-review')) === filterValue;
            } else if (filterType === 'unread') {
                matches = String($row.data('unread')) === filterValue;
            } else if (filterType === 'stage') {
                matches = String($row.data('stage')) === filterValue;
            } else if (filterType === 'status') {
                matches = String($row.data('status')) === filterValue;
            }

            $row.attr('data-quick-visible', filterType === 'all' ? '1' : (matches ? '1' : '0'));
        });

        applyVisibleRows();
    });

    if ($quickToggle.length && $quickCollapse.length) {
        $quickToggle.on('click', function() {
            var isOpen = $quickCollapse.is(':visible');
            $quickCollapse.stop(true, true)[isOpen ? 'slideUp' : 'slideDown'](150);
            $quickToggle.toggleClass('pm-quick-filters-toggle-open', !isOpen);
            $quickToggle.attr('aria-expanded', isOpen ? 'false' : 'true');
            $quickToggle.html('<i class="fa fa-chevron-down"></i> ' + (isOpen ? 'Show Filters' : 'Hide Filters'));
        });
    }

    <?php if ($highlight_unread): ?>
    var $urgent = $('.ppmp-quick-filter[data-filter-type="unread"]').first();
    if ($urgent.length) {
        $urgent.trigger('click');
    } else {
        applyVisibleRows();
    }
    <?php elseif ($highlight_review): ?>
    var $urgent = $('.ppmp-quick-filter[data-filter-type="review"]').first();
    if ($urgent.length) {
        $urgent.trigger('click');
    } else {
        applyVisibleRows();
    }
    <?php else: ?>
    applyVisibleRows();
    <?php endif; ?>

    $('.btn-delete-ppmp').on('click', function(e){
        e.preventDefault();
        if (!confirm('Delete this returned PPMP request? This action cannot be undone.')) return;
        var ppmpId = $(this).data('ppmp-id');
        $.post(admin_url + 'procurement/ppmp/delete/' + ppmpId, {}, function(response){
            var res = JSON.parse(response);
            if (res.success) {
                alert_float('success', res.message);
                location.reload();
            } else {
                alert_float('danger', res.message);
            }
        });
    });
});
</script>
