<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$is_all     = ($view_type === 'all');
$is_pending = ($view_type === 'pending');
$viewer_staff_id = (int) get_staff_user_id();
$pagination = isset($pagination) ? $pagination : ['page' => 1, 'per_page' => 10, 'total' => count($requests), 'total_pages' => 1];
$highlight_review = false;
$highlight_twg_review = false;
$highlight_unread = false;
if (!empty($quick_filters)) {
    foreach ($quick_filters as $quick_filter) {
        if (($quick_filter['key'] ?? '') === 'needs_review' && (int) ($quick_filter['count'] ?? 0) > 0) {
            $highlight_review = true;
        }
        if (($quick_filter['key'] ?? '') === 'twg_review' && (int) ($quick_filter['count'] ?? 0) > 0) {
            $highlight_twg_review = true;
        }
        if (($quick_filter['key'] ?? '') === 'new_only' && (int) ($quick_filter['count'] ?? 0) > 0) {
            $highlight_unread = true;
        }
    }
}
$subtitle_map = [
    'all'     => 'All purchase requests in the system',
    'mine'    => 'Purchase requests you have created',
    'pending' => 'Purchase requests awaiting your action',
];
$pr_filter_class = function ($filter) {
    $type = (string) ($filter['type'] ?? '');
    $value = strtolower((string) ($filter['value'] ?? ''));
    $key = (string) ($filter['key'] ?? '');

    if ($key === 'new_only') {
        return ' pm-quick-filter-new';
    }
    if ($key === 'twg_review') {
        return ' pm-quick-filter-twg';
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
    if ($type === 'stage' && in_array($value, [(string) PR_STAGE_COMPLETED], true)) {
        return ' pm-quick-filter-completed';
    }

    return '';
};
?>
<div id="wrapper">
<div class="content procurement-pr-list">

    <?php echo pr_page_header([
        'icon'     => 'fa-file-text-o',
        'title'    => htmlspecialchars($title),
        'subtitle' => $subtitle_map[$view_type] ?? '',
        'actions'  => '<a href="' . admin_url('procurement_request') . '" class="btn btn-default btn-sm"><i class="fa fa-dashboard"></i> Dashboard</a>',
    ]); ?>

    <?php echo pr_panel_open($title, 'fa-table'); ?>

    <div class="pm-panel-body">
        <form method="get" class="pm-request-toolbar">
            <div class="pm-request-toolbar-group">
                <label>View</label>
                <select id="scope-switcher" class="form-control">
                    <option value="<?php echo $scope_options['all']; ?>" <?php echo $is_all ? 'selected' : ''; ?>>All</option>
                    <option value="<?php echo $scope_options['mine']; ?>" <?php echo $view_type === 'mine' ? 'selected' : ''; ?>>Mine</option>
                    <option value="<?php echo $scope_options['pending']; ?>" <?php echo $is_pending ? 'selected' : ''; ?>>Pending</option>
                </select>
            </div>
            <div class="pm-request-toolbar-group">
                <label>Sort</label>
                <select name="sort" class="form-control">
                    <?php foreach ($sort_options as $sort_key => $sort_label): ?>
                    <option value="<?php echo htmlspecialchars($sort_key); ?>" <?php echo $sort === $sort_key ? 'selected' : ''; ?>><?php echo htmlspecialchars($sort_label); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pm-request-toolbar-group">
                <label>Rows</label>
                <select name="per_page" class="form-control">
                    <?php foreach ([5, 10, 15, 25, 50] as $size): ?>
                    <option value="<?php echo $size; ?>" <?php echo (int) $per_page === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="pm-request-toolbar-group pm-request-toolbar-search">
                <label>Search</label>
                <div class="pm-search-with-action">
                    <input type="text" id="pr-search" class="form-control pm-search-input"
                           placeholder="Search by PR #, purpose, requestor...">
                    <button type="submit" class="btn btn-default">Apply</button>
                </div>
            </div>
        </form>

        <?php if (!empty($quick_filters)): ?>
        <div class="panel panel-default" style="margin-bottom:15px;">
            <div class="panel-body" style="padding:12px 15px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap;">
                    <div>
                        <strong>Quick Filters</strong>
                        <div class="text-muted" style="font-size:12px;">Use these buttons to quickly focus on the requests that need attention.</div>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div class="text-muted" style="font-size:12px;">Counts are based on the current visible dataset for this page scope.</div>
                        <button type="button"
                                class="btn btn-default btn-sm"
                                id="pr-toggle-quick-filters"
                                data-target="#pr-quick-filters-collapse"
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
                    if (in_array(($filter['key'] ?? ''), ['all', 'needs_review', 'twg_review', 'new_only'], true)) {
                        $primary_filters[] = $filter;
                    } elseif (($filter['type'] ?? '') === 'status') {
                        $status_filters[] = $filter;
                    } elseif (($filter['type'] ?? '') === 'stage') {
                        $stage_filters[] = $filter;
                    }
                }
                ?>
                <div id="pr-quick-filters-collapse" style="display:none; margin-top:12px;">
                <div id="pr-quick-filters">
                    <?php if (!empty($primary_filters)): ?>
                    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:12px;">
                        <?php foreach ($primary_filters as $filter): ?>
                        <?php $is_urgent_filter = ($filter['key'] ?? '') === 'needs_review' && (int) ($filter['count'] ?? 0) > 0; ?>
                        <button type="button"
                                class="btn btn-default btn-sm<?php echo $filter['key'] === 'all' ? ' active' : ''; ?><?php echo $is_urgent_filter ? ' pm-quick-filter-urgent' : ''; ?><?php echo $pr_filter_class($filter); ?>"
                                data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                data-filter-value="<?php echo htmlspecialchars($filter['value']); ?>"
                                title="<?php echo htmlspecialchars($filter['hint'] ?? ''); ?>">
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
                                    class="btn btn-default btn-sm<?php echo $pr_filter_class($filter); ?>"
                                    data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                    data-filter-value="<?php echo htmlspecialchars($filter['value']); ?>"
                                    title="<?php echo htmlspecialchars($filter['hint'] ?? ''); ?>">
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
                                    class="btn btn-default btn-sm<?php echo $pr_filter_class($filter); ?>"
                                    data-filter-type="<?php echo htmlspecialchars($filter['type']); ?>"
                                    data-filter-value="<?php echo htmlspecialchars($filter['value']); ?>"
                                    title="<?php echo htmlspecialchars($filter['hint'] ?? ''); ?>">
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
        <?php endif; ?>

        <?php if (empty($requests)): ?>
            <p class="text-muted" style="padding:20px;">No purchase requests found.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="pm-table table table-hover" id="pr-table">
                <thead>
                    <tr>
                        <th>PR Number</th>
                        <th>PPMP Ref.</th>
                        <th>Requestor</th>
                        <th>Department</th>
                        <th>Source of Funds</th>
                        <th>Purpose</th>
                        <th>ABC Amount</th>
                        <th>Stage</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th class="text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                    <?php
                    $row_needs_review = !empty($r->can_quick_review) ? '1' : '0';
                    $row_twg_review = !empty($r->can_twg_review) ? '1' : '0';
                    ?>
                    <tr data-stage="<?php echo (int) $r->current_stage; ?>"
                        data-status="<?php echo htmlspecialchars((string) $r->overall_status); ?>"
                        data-needs-review="<?php echo $row_needs_review; ?>"
                        data-twg-review="<?php echo $row_twg_review; ?>"
                        data-unread="<?php echo !empty($r->is_unread_for_user) ? '1' : '0'; ?>">
                        <td>
                            <?php if ($r->pr_number): ?>
                                <strong><?php echo htmlspecialchars($r->pr_number); ?></strong>
                                <?php if (!empty($r->can_quick_review)): ?>
                                    <br><span class="label label-warning" style="display:inline-block; margin-top:4px;">Awaiting your action</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted"><em>Not yet assigned</em></span>
                                <?php if (!empty($r->can_quick_review)): ?>
                                    <br><span class="label label-warning" style="display:inline-block; margin-top:4px;">New for you</span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                        <td><small><?php echo htmlspecialchars($r->ppmp_control_number ?? '—'); ?></small></td>
                        <td><?php echo htmlspecialchars($r->staff_name ?? '—'); ?></td>
                        <td><small><?php echo htmlspecialchars($r->department_name ?? '—'); ?></small></td>
                        <td><small><?php echo htmlspecialchars($r->fund_source_name ?? '—'); ?></small></td>
                        <td>
                            <span title="<?php echo htmlspecialchars($r->purpose ?? ''); ?>">
                                <?php echo htmlspecialchars(mb_strimwidth($r->purpose ?? '', 0, 60, '...')); ?>
                            </span>
                        </td>
                        <td><strong><?php echo pr_format_money($r->abc_amount); ?></strong></td>
                        <td><?php echo pr_stage_badge($r->current_stage); ?></td>
                        <td><?php echo pr_status_badge($r->overall_status); ?></td>
                        <td><small><?php echo date('M d, Y', strtotime($r->created_at)); ?></small></td>
                        <td class="text-center" style="white-space:nowrap;">
                            <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . $r->id); ?>"
                               class="btn btn-xs btn-primary" title="View">
                                <i class="fa fa-eye"></i>
                            </a>
                            <a href="<?php echo admin_url('procurement_request/purchase_request/tracker/' . $r->id); ?>"
                               class="btn btn-xs pm-btn-summary" title="Track Request">
                                <i class="fa fa-map-signs"></i>
                            </a>
                            <?php if ($r->current_stage == PR_STAGE_DRAFT && (int)$r->staff_id === (int)get_staff_user_id()): ?>
                            <a href="<?php echo admin_url('procurement_request/purchase_request/edit/' . $r->id); ?>"
                               class="btn btn-xs btn-default" title="Edit">
                                <i class="fa fa-pencil"></i>
                            </a>
                            <button class="btn btn-xs btn-danger btn-delete-pr"
                                    data-id="<?php echo $r->id; ?>" title="Delete">
                                <i class="fa fa-trash"></i>
                            </button>
                            <?php endif; ?>
                            <?php if (pr_can_access_printable_form($r)): ?>
                            <a href="<?php echo admin_url('procurement_request/purchase_request/printable/' . $r->id); ?>"
                               target="_blank" class="btn btn-xs btn-success" title="Print PR Form">
                                <i class="fa fa-print"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($r->can_rfq_workspace)): ?>
                            <a href="<?php echo admin_url('procurement_request/workflow/rfq/' . $r->id); ?>"
                               class="btn btn-xs btn-warning" title="Open RFQ Workspace">
                                <i class="fa fa-envelope-open-o"></i> <?php echo htmlspecialchars($r->rfq_workspace_label ?? 'RFQ'); ?>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($r->can_rfq_signature_page)): ?>
                            <a href="<?php echo admin_url('procurement_request/purchase_request/rfq_signature/' . $r->id); ?>"
                               class="btn btn-xs btn-info" title="Open Abstract of Quotation">
                                <i class="fa fa-pencil-square-o"></i> <?php echo htmlspecialchars($r->rfq_signature_label ?? 'Abstract'); ?>
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($r->can_twg_review)): ?>
                            <a href="<?php echo admin_url('procurement_request/workflow/twg_review/' . $r->id); ?>"
                               class="btn btn-xs pm-btn-twg-review" title="TWG Review">
                                <i class="fa fa-search"></i> TWG Review
                            </a>
                            <?php endif; ?>
                            <?php if (!empty($r->po_phase_summary['created_count'])): ?>
                                <br><span class="label label-info" style="display:inline-block; margin-top:4px;">PO Created: <?php echo (int) $r->po_phase_summary['created_count']; ?></span>
                                <?php if (!empty($r->po_phase_summary['phase_label'])): ?>
                                    <br><span class="label label-<?php echo htmlspecialchars($r->po_phase_summary['phase_badge_class'] ?? 'default'); ?>" style="display:inline-block; margin-top:4px;"><?php echo htmlspecialchars($r->po_phase_summary['phase_label']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($r->po_phase_summary['pending_accounting_count'])): ?>
                                    <br><span class="label label-warning" style="display:inline-block; margin-top:4px;">Awaiting Accounting: <?php echo (int) $r->po_phase_summary['pending_accounting_count']; ?></span>
                                <?php elseif (!empty($r->po_phase_summary['verified_count'])): ?>
                                    <br><span class="label label-success" style="display:inline-block; margin-top:4px;">Accounting Verified: <?php echo (int) $r->po_phase_summary['verified_count']; ?></span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="pm-pagination-bar">
            <div class="pm-pagination-meta">
                Showing page <?php echo (int) $pagination['page']; ?> of <?php echo (int) $pagination['total_pages']; ?>
                | Total records: <?php echo (int) $pagination['total']; ?>
            </div>
            <div class="pm-pagination-links">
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
        <?php endif; ?>
    </div>

    <?php echo pr_panel_close(); ?>

</div><!-- .content -->
</div><!-- #wrapper -->

<style>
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
    flex: 0 1 320px;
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
.pm-quick-filter-twg {
    background: #fff1e6;
    border-color: #f0ad4e;
    color: #a85300;
    font-weight: 600;
}
.pm-quick-filter-twg .badge {
    background: #f0ad4e;
}
.pm-btn-twg-review {
    background: #f0ad4e;
    border-color: #eea236;
    color: #fff;
}
.pm-btn-twg-review:hover,
.pm-btn-twg-review:focus {
    background: #ec971f;
    border-color: #d58512;
    color: #fff;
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
.procurement-pr-list #pr-quick-filters .btn.active {
    box-shadow: inset 0 0 0 1px rgba(0,0,0,0.08);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('pr-search');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            var val = this.value.toLowerCase();
            document.querySelectorAll('#pr-table tbody tr').forEach(function (row) {
                var matchesSearch = row.textContent.toLowerCase().includes(val);
                var matchesQuick = row.dataset.quickVisible !== '0';
                row.style.display = (matchesSearch && matchesQuick) ? '' : 'none';
            });
        });
    }

    var quickButtons = document.querySelectorAll('#pr-quick-filters button');
    var quickToggle = document.getElementById('pr-toggle-quick-filters');
    var quickCollapse = document.getElementById('pr-quick-filters-collapse');
    if (quickButtons.length) {
        document.querySelectorAll('#pr-table tbody tr').forEach(function (row) {
            row.dataset.quickVisible = '1';
        });

        quickButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var filterType = this.dataset.filterType;
                var filterValue = this.dataset.filterValue;
                var searchValue = searchInput ? searchInput.value.toLowerCase() : '';

                quickButtons.forEach(function (button) {
                    button.classList.remove('active');
                });
                this.classList.add('active');

                document.querySelectorAll('#pr-table tbody tr').forEach(function (row) {
                    var quickVisible = true;
                    if (filterType === 'stage') {
                        quickVisible = row.dataset.stage === filterValue;
                    } else if (filterType === 'status') {
                        quickVisible = row.dataset.status === filterValue;
                    } else if (filterType === 'review') {
                        quickVisible = row.dataset.needsReview === '1';
                    } else if (filterType === 'twg_review') {
                        quickVisible = row.dataset.twgReview === '1';
                    } else if (filterType === 'unread') {
                        quickVisible = row.dataset.unread === '1';
                    }

                    row.dataset.quickVisible = quickVisible ? '1' : '0';
                    var matchesSearch = row.textContent.toLowerCase().includes(searchValue);
                    row.style.display = (quickVisible && matchesSearch) ? '' : 'none';
                });
            });
        });
    }

    if (quickToggle && quickCollapse) {
        quickToggle.addEventListener('click', function () {
            var isOpen = quickCollapse.style.display !== 'none';
            quickCollapse.style.display = isOpen ? 'none' : 'block';
            quickToggle.classList.toggle('pm-quick-filters-toggle-open', !isOpen);
            quickToggle.setAttribute('aria-expanded', isOpen ? 'false' : 'true');
            quickToggle.innerHTML = '<i class="fa fa-chevron-down"></i> ' + (isOpen ? 'Show Filters' : 'Hide Filters');
        });
    }

    var scopeSwitcher = document.getElementById('scope-switcher');
    if (scopeSwitcher) {
        scopeSwitcher.addEventListener('change', function () {
            var target = this.value;
            var params = new URLSearchParams(window.location.search);
            params.delete('page');
            window.location.href = target + (params.toString() ? ('?' + params.toString()) : '');
        });
    }

    document.querySelectorAll('.btn-delete-pr').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var id = this.dataset.id;
            if (!confirm('Delete this Purchase Request? This cannot be undone.')) return;
            fetch('<?php echo admin_url('procurement_request/purchase_request/delete/'); ?>' + id, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: '<?php echo $this->security->get_csrf_token_name(); ?>=<?php echo $this->security->get_csrf_hash(); ?>'
            }).then(r => r.json()).then(function (res) {
                if (res.success) location.reload();
                else alert(res.message || 'Delete failed.');
            });
        });
    });
});
</script>

<?php init_tail(); ?>
