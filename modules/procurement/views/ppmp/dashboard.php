<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/workflow_template.php'; ?>
<div id="wrapper">
<div class="content">

    <!-- Page Header -->
    <div class="pm-page-header">
        <div>
            <h3><i class="fa fa-dashboard"></i> Dashboard</h3>
            <div class="pm-subtitle">Procurement overview &mdash; FY <?php echo date('Y'); ?></div>
        </div>
        <div>
            <?php echo procurement_workflow_button_html(); ?>
            <?php if (!empty($can_create_ppmp)): ?>
            <a href="<?php echo admin_url('procurement/ppmp/create/common'); ?>" class="btn btn-sm"><i class="fa fa-list"></i> New PPMP (Common)</a>
            <a href="<?php echo admin_url('procurement/ppmp/create/supplemental'); ?>" class="btn btn-sm"><i class="fa fa-plus"></i> New Supplemental PPMP</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Alert Banner (show if there are pending items for this user) -->
    <?php if (!empty($pending)): ?>
    <div class="pm-alert-banner">
        <i class="fa fa-clock-o"></i>
        <strong><?php echo count($pending); ?> PPMP</strong> pending your action.
        <?php
        // Show first pending item's stage as example
        $first = $pending[0];
        ?>
        Earliest at <strong><?php echo procurement_get_stage_label($first['current_stage']); ?></strong> stage awaiting review.
    </div>
    <?php endif; ?>

    <!-- Stat Cards -->
    <div class="pm-stats-row">
        <div class="pm-stat-card">
            <div class="pm-stat-icon bg-green"><i class="fa fa-file-text"></i></div>
            <div class="pm-stat-info">
                <h2><?php echo $stats['total']; ?></h2>
                <p>Total PPMP</p>
            </div>
        </div>
        <div class="pm-stat-card">
            <div class="pm-stat-icon bg-orange"><i class="fa fa-hourglass-half"></i></div>
            <div class="pm-stat-info">
                <h2><?php echo $stats['pending']; ?></h2>
                <p>Pending Action</p>
            </div>
        </div>
        <div class="pm-stat-card">
            <div class="pm-stat-icon bg-success"><i class="fa fa-check-circle"></i></div>
            <div class="pm-stat-info">
                <h2><?php echo $stats['approved']; ?></h2>
                <p>Approved</p>
            </div>
        </div>
        <div class="pm-stat-card">
            <div class="pm-stat-icon bg-red"><i class="fa fa-undo"></i></div>
            <div class="pm-stat-info">
                <h2><?php echo $stats['returned'] + $stats['rejected']; ?></h2>
                <p>Returned / Draft</p>
            </div>
        </div>
    </div>

    <!-- Recent PPMP Requests Table -->
    <div class="pm-panel">
        <div class="pm-panel-header">
            <span><i class="fa fa-list"></i> Recent PPMP Requests</span>
        </div>
        <div class="pm-table-toolbar">
            <input type="text" class="pm-search-input" id="ppmpSearch" placeholder="Search..." />
        </div>
        <div class="pm-panel-body-flush">
            <div class="table-responsive">
                <table class="pm-table" id="ppmpDashTable">
                    <thead>
                        <tr>
                            <th class="sortable" data-col="0">Ref. No.</th>
                            <th class="sortable" data-col="1">Title</th>
                            <th class="sortable" data-col="2">Dept.</th>
                            <th class="sortable" data-col="3">FY</th>
                            <th class="sortable" data-col="4">Budget</th>
                            <th class="sortable" data-col="5">Docs</th>
                            <th class="sortable" data-col="6">Status</th>
                            <th class="no-sort">Action</th>
                        </tr>
                    </thead>
                    <tbody id="ppmpTableBody">
                        <?php
                        // Merge recent + pending for a full picture, or use $recent
                        $all = !empty($recent) ? $recent : [];
                        if (empty($all)) $all = [];
                        ?>
                        <?php if (!empty($all)): ?>
                        <?php foreach ($all as $row):
                            $ref = !empty($row['control_number']) ? $row['control_number'] : 'Pending FMS Certification';
                            $fy  = date('Y', strtotime($row['created_at']));

                            // Determine status badge
                            $stage = (int)$row['current_stage'];
                            $status_text  = 'Draft';
                            $status_class = 'pm-badge-draft';
                            if ($row['overall_status'] === 'approved' || $stage == PPMP_STAGE_COMPLETED) {
                                $status_text = 'Approved'; $status_class = 'pm-badge-approved';
                            } elseif ($row['overall_status'] === 'returned') {
                                $status_text = 'Returned'; $status_class = 'pm-badge-returned';
                            } elseif ($stage > PPMP_STAGE_ENDUSER_SIGNED && $stage < PPMP_STAGE_COMPLETED) {
                                $status_text = 'In Review'; $status_class = 'pm-badge-review';
                            } elseif ($stage == PPMP_STAGE_DRAFT) {
                                $status_text = 'Draft'; $status_class = 'pm-badge-draft';
                            }

                            // Doc count
                            $CI = &get_instance();
                            $CI->db->where('ppmp_id', $row['id']);
                            $doc_count = $CI->db->count_all_results(db_prefix() . 'procurement_ppmp_attachments');
                        ?>
                        <tr>
                            <td>
                                <a href="<?php echo admin_url('procurement/ppmp/tracker/' . $row['id']); ?>" class="pm-ref-link">
                                    <?php echo $ref; ?>
                                </a>
                            </td>
                            <td><?php echo htmlspecialchars(character_limiter((string) ($row['project_purpose'] ?? ''), 50)); ?></td>
                            <td><?php echo htmlspecialchars((string) ($row['department_name'] ?? '--')); ?></td>
                            <td><?php echo $fy; ?></td>
                            <td style="text-align:right;">&#8369; <?php echo number_format($row['estimated_budget'], 0); ?></td>
                            <td style="text-align:center;">
                                <span class="pm-doc-count <?php echo $doc_count > 0 ? 'has-docs' : 'no-docs'; ?>">
                                    <?php echo $doc_count; ?>
                                </span>
                            </td>
                            <td><span class="pm-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span></td>
                            <td>
                                <a href="<?php echo admin_url('procurement/ppmp/view/' . $row['id']); ?>" class="pm-btn-view">
                                    <i class="fa fa-search"></i> View
                                </a>
                                <a href="<?php echo admin_url('procurement/ppmp/tracker/' . $row['id']); ?>" class="pm-btn-summary" style="margin-left:6px;">
                                    <i class="fa fa-map-signs"></i> Summary
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr class="no-results-row">
                            <td colspan="8" style="text-align:center; color:#999; padding:30px;">
                                No PPMP requests found. Create your first one above.
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php if (count($all) > 0): ?>
        <div class="pm-pagination" id="ppmpPagination">
            <span class="pm-page-info">Showing <span id="pageShowStart">1</span>&ndash;<span id="pageShowEnd"><?php echo min(count($all), 5); ?></span> of <span id="pageTotalCount"><?php echo count($all); ?></span> records</span>
            <div class="page-nums" id="pageNums"></div>
        </div>
        <?php endif; ?>
    </div>

</div>
</div>
<?php echo procurement_workflow_modal_html(array('steps' => isset($workflow_steps) ? $workflow_steps : procurement_get_workflow_steps())); ?>
<?php init_tail(); ?>
<script>
(function(){
    var perPage = 5;
    var currentPage = 1;
    var $tbody = $('#ppmpTableBody');
    var $allRows = $tbody.find('tr').not('.no-results-row');
    var filteredRows = $allRows;

    function applyFilter() {
        var q = $('#ppmpSearch').val().toLowerCase();
        filteredRows = $allRows.filter(function(){
            return $(this).text().toLowerCase().indexOf(q) > -1;
        });
    }

    // ─── Search ──────────────────────────────────────────
    $('#ppmpSearch').on('keyup', function(){
        applyFilter();
        currentPage = 1;
        paginate();
    });

    // ─── Sort ────────────────────────────────────────────
    $('#ppmpDashTable thead th.sortable').on('click', function(){
        var col = $(this).index();
        var $th = $(this);
        var asc = !$th.hasClass('sort-asc');

        $('#ppmpDashTable thead th').removeClass('sort-asc sort-desc');
        $th.addClass(asc ? 'sort-asc' : 'sort-desc');

        var rows = $allRows.toArray().sort(function(a, b){
            var A = $(a).find('td').eq(col).text().trim().replace(/[₱,\s]/g,'');
            var B = $(b).find('td').eq(col).text().trim().replace(/[₱,\s]/g,'');
            // Try numeric compare
            var nA = parseFloat(A), nB = parseFloat(B);
            if (!isNaN(nA) && !isNaN(nB)) return asc ? nA - nB : nB - nA;
            return asc ? A.localeCompare(B) : B.localeCompare(A);
        });

        $.each(rows, function(i, row){ $tbody.append(row); });
        $allRows = $tbody.find('tr').not('.no-results-row');
        applyFilter();
        currentPage = 1;
        paginate();
    });

    // ─── Pagination ──────────────────────────────────────
    function paginate(){
        var total = filteredRows.length;
        var pages = Math.ceil(total / perPage) || 1;
        if (currentPage > pages) currentPage = pages;

        $allRows.hide();
        filteredRows.slice((currentPage - 1) * perPage, currentPage * perPage).show();

        // Update info
        var start = total === 0 ? 0 : (currentPage - 1) * perPage + 1;
        var end   = Math.min(currentPage * perPage, total);
        $('#pageShowStart').text(start);
        $('#pageShowEnd').text(end);
        $('#pageTotalCount').text(total);

        // Build page buttons
        var html = '<a class="page-btn" data-p="prev">&laquo;</a>';
        for (var p = 1; p <= pages; p++){
            html += '<a class="page-btn' + (p === currentPage ? ' active' : '') + '" data-p="' + p + '">' + p + '</a>';
        }
        html += '<a class="page-btn" data-p="next">&raquo;</a>';
        $('#pageNums').html(html);
    }

    $(document).on('click', '.page-btn', function(e){
        e.preventDefault();
        var p = $(this).data('p');
        var pages = Math.ceil(filteredRows.length / perPage) || 1;
        if (p === 'prev') { if (currentPage > 1) currentPage--; }
        else if (p === 'next') { if (currentPage < pages) currentPage++; }
        else { currentPage = parseInt(p); }
        paginate();
    });

    applyFilter();
    if ($allRows.length > 0) paginate();
})();
</script>
