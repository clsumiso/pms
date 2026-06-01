<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_page_header(array(
                    'title'    => $title,
                    'subtitle' => 'Consolidated approved PPMP records for fiscal year ' . $selected_year,
                    'icon'     => 'fa-calendar-check-o',
                    'actions'  => '<a href="' . admin_url('procurement/ppmp') . '" class="btn btn-sm"><i class="fa fa-list"></i> PPMP Requests</a>',
                )); ?>
            </div>
        </div>

        <div class="row">
            <div class="col-md-4">
                <div class="pm-stat-card">
                    <div class="pm-stat-icon bg-success"><i class="fa fa-check-circle"></i></div>
                    <div class="pm-stat-info">
                        <h2><?php echo (int) $app_summary['count']; ?></h2>
                        <p>Approved PPMPs</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pm-stat-card">
                    <div class="pm-stat-icon bg-green"><i class="fa fa-money"></i></div>
                    <div class="pm-stat-info">
                        <h2 style="font-size:22px;"><?php echo procurement_format_money($app_summary['total_cost']); ?></h2>
                        <p>Total APP Cost</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="pm-panel" style="min-height:101px;">
                    <div class="pm-panel-header">
                        <span><i class="fa fa-filter"></i> Fiscal Year Filter</span>
                    </div>
                    <div class="panel-body">
                        <form method="get" action="<?php echo admin_url('procurement/annual_plan'); ?>" class="row">
                            <div class="col-md-8">
                                <select name="year" class="selectpicker" data-width="100%">
                                    <?php foreach ($year_options as $year_option): ?>
                                    <option value="<?php echo (int) $year_option; ?>" <?php echo (int) $year_option === (int) $selected_year ? 'selected' : ''; ?>>
                                        FY <?php echo (int) $year_option; ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-success btn-block">Apply</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_panel_open('Approved PPMP Consolidation', 'fa-table'); ?>
                    <div class="pm-table-toolbar">
                        <input type="text" class="pm-search-input" id="annualPlanSearch" placeholder="Search approved PPMP..." />
                    </div>
                    <div class="pm-panel-body-flush">
                        <div class="table-responsive">
                            <table class="pm-table" id="annualPlanTable" style="min-width:1350px;">
                                <thead>
                                    <tr>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Control #</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;min-width:320px;">Description of Request</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Category</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Department</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Director</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Requested By</th>
                                        <th class="annual-sortable sortable" data-type="text" style="background:#657a24;color:#fff;">Mode</th>
                                        <th class="annual-sortable sortable text-right" data-type="number" style="background:#657a24;color:#fff;">Total Cost</th>
                                        <th class="annual-sortable sortable" data-type="date" style="background:#657a24;color:#fff;">Approved Date</th>
                                        <th style="background:#657a24;color:#fff;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($app_rows)): ?>
                                    <?php foreach ($app_rows as $row): ?>
                                    <tr>
                                        <td><?php echo !empty($row['control_number']) ? e($row['control_number']) : 'Pending FMS Certification'; ?></td>
                                        <td>
                                            <strong><?php echo e($row['project_purpose']); ?></strong><br>
                                            <small class="text-muted">
                                                <?php echo e($row['general_description_name'] ?: 'No general description'); ?>
                                                <?php if (!empty($row['project_type_name'])): ?>
                                                | <?php echo e($row['project_type_name']); ?>
                                                <?php endif; ?>
                                            </small>
                                        </td>
                                        <td><?php echo e($row['category_name'] ?: '--'); ?></td>
                                        <td>
                                            <?php echo e($row['department_name'] ?: '--'); ?><br>
                                            <small class="text-muted"><?php echo e($row['vp_area'] ?: ''); ?></small>
                                        </td>
                                        <td><?php echo e($row['director_name'] ?: 'Unassigned'); ?></td>
                                        <td><?php echo e($row['requester_name'] ?: '--'); ?></td>
                                        <td><?php echo e($row['mode_of_procurement_name'] ?: '--'); ?></td>
                                        <td class="text-right" data-sort-value="<?php echo (float) $row['app_total_cost']; ?>"><?php echo procurement_format_money($row['app_total_cost']); ?></td>
                                        <td data-sort-value="<?php echo !empty($row['completed_at']) ? strtotime($row['completed_at']) : strtotime($row['created_at']); ?>"><?php echo !empty($row['completed_at']) ? _dt($row['completed_at']) : _dt($row['created_at']); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('procurement/ppmp/view/' . $row['id']); ?>" class="btn btn-xs btn-default">
                                                <i class="fa fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php else: ?>
                                    <tr class="no-results-row">
                                        <td colspan="10" class="text-center text-muted" style="padding:32px 16px;">
                                            No approved PPMP records were found for fiscal year <?php echo (int) $selected_year; ?>.
                                        </td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php if (!empty($app_rows)): ?>
                        <div class="pm-pagination" id="annualPlanPagination">
                            <span class="pm-page-info">Showing <span id="annualPlanShowStart">1</span>&ndash;<span id="annualPlanShowEnd"><?php echo min(count($app_rows), 5); ?></span> of <span id="annualPlanTotalCount"><?php echo count($app_rows); ?></span> records</span>
                            <span class="pm-page-info">Page <span id="annualPlanCurrentPage">1</span> of <span id="annualPlanTotalPages"><?php echo max(1, (int) ceil(count($app_rows) / 5)); ?></span></span>
                            <div class="page-nums" id="annualPlanPageNums"></div>
                        </div>
                        <?php endif; ?>
                    </div>
                <?php echo procurement_panel_close(); ?>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
$(function () {
    var $table = $('#annualPlanTable');
    var perPage = 5;
    var currentPage = 1;
    var $rows = $table.find('tbody tr').not('.no-results-row');
    var filteredRows = $rows;

    function updateFilteredRows() {
        var query = $('#annualPlanSearch').val().toLowerCase();
        filteredRows = $rows.filter(function () {
            return $(this).text().toLowerCase().indexOf(query) !== -1;
        });
    }

    function paginate() {
        if (!$rows.length) {
            return;
        }

        var total = filteredRows.length;
        var pages = Math.ceil(total / perPage) || 1;
        if (currentPage > pages) {
            currentPage = pages;
        }

        $rows.hide();
        filteredRows.slice((currentPage - 1) * perPage, currentPage * perPage).show();

        var start = total === 0 ? 0 : ((currentPage - 1) * perPage) + 1;
        var end = Math.min(currentPage * perPage, total);
        $('#annualPlanShowStart').text(start);
        $('#annualPlanShowEnd').text(end);
        $('#annualPlanTotalCount').text(total);
        $('#annualPlanCurrentPage').text(total === 0 ? 0 : currentPage);
        $('#annualPlanTotalPages').text(total === 0 ? 0 : pages);

        var html = '<a class="page-btn" data-p="prev">&laquo;</a>';
        for (var p = 1; p <= pages; p++) {
            html += '<a class="page-btn' + (p === currentPage ? ' active' : '') + '" data-p="' + p + '">' + p + '</a>';
        }
        html += '<a class="page-btn" data-p="next">&raquo;</a>';
        $('#annualPlanPageNums').html(html);
    }

    $('#annualPlanSearch').on('keyup', function () {
        updateFilteredRows();
        currentPage = 1;
        paginate();
    });

    $table.find('.annual-sortable').on('click', function () {
        var $th = $(this);
        var index = $th.index();
        var type = $th.data('type') || 'text';
        var asc = !$th.hasClass('sort-asc');

        $table.find('.annual-sortable').removeClass('sort-asc sort-desc');
        $th.addClass(asc ? 'sort-asc' : 'sort-desc');

        var sorted = $rows.get().sort(function (a, b) {
            var aVal = $(a).children().eq(index).data('sort-value');
            var bVal = $(b).children().eq(index).data('sort-value');

            if (typeof aVal === 'undefined') {
                aVal = $(a).children().eq(index).text().trim();
            }
            if (typeof bVal === 'undefined') {
                bVal = $(b).children().eq(index).text().trim();
            }

            if (type === 'number' || type === 'date') {
                aVal = parseFloat(aVal || 0);
                bVal = parseFloat(bVal || 0);
                return asc ? aVal - bVal : bVal - aVal;
            }

            aVal = String(aVal).toLowerCase();
            bVal = String(bVal).toLowerCase();
            if (aVal === bVal) {
                return 0;
            }
            return asc ? (aVal > bVal ? 1 : -1) : (aVal < bVal ? 1 : -1);
        });

        $.each(sorted, function (_, row) {
            $table.children('tbody').append(row);
        });
        $rows = $table.find('tbody tr').not('.no-results-row');
        updateFilteredRows();
        currentPage = 1;
        paginate();
    });

    $(document).on('click', '#annualPlanPageNums .page-btn', function (e) {
        e.preventDefault();
        var page = $(this).data('p');
        var pages = Math.ceil(filteredRows.length / perPage) || 1;
        if (page === 'prev') {
            if (currentPage > 1) {
                currentPage--;
            }
        } else if (page === 'next') {
            if (currentPage < pages) {
                currentPage++;
            }
        } else {
            currentPage = parseInt(page, 10);
        }
        paginate();
    });

    updateFilteredRows();
    paginate();
});
</script>
