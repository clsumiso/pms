<script>
(function () {
    function initProcurementWidget() {
        var $widget = $('#widget-procurement_widget');
        if (!$widget.length || $widget.data('procurement-widget-ready')) {
            return;
        }

        $widget.data('procurement-widget-ready', true);

        var currentPage = 1;
        var currentYear = new Date().getFullYear();
        var endpoint = admin_url + 'procurement/annual_plan_widget_data';
        var $tableBody = $widget.find('#procurement-app-widget-table tbody');
        var $meta = $widget.find('#procurement-app-widget-meta');
        var $pagination = $widget.find('#procurement-app-widget-pagination');
        var $statusFilter = $widget.find('#procurement-app-widget-status');
        var sortState = {
            key: 'record_timestamp',
            type: 'number',
            direction: 'desc'
        };

        function escapeHtml(value) {
            return $('<div>').text(value || '').html();
        }

        function setLoading() {
            $tableBody.html('<tr><td colspan="10" class="procurement-app-empty"><i class="fa fa-spinner fa-spin"></i>Loading PPMP records...</td></tr>');
            $meta.text('Loading...');
        }

        function buildStatusMeta(statusText) {
            var normalized = String(statusText || '').toLowerCase();
            if (normalized === 'approved') {
                return { className: 'is-approved', icon: 'fa-check-circle' };
            }
            if (normalized === 'pending review' || normalized === 'pending') {
                return { className: 'is-pending', icon: 'fa-hourglass-half' };
            }
            if (normalized === 'draft') {
                return { className: 'is-draft', icon: 'fa-pencil-square-o' };
            }
            if (normalized === 'returned') {
                return { className: 'is-returned', icon: 'fa-undo' };
            }
            if (normalized === 'rejected') {
                return { className: 'is-rejected', icon: 'fa-times-circle' };
            }

            return { className: 'is-neutral', icon: 'fa-info-circle' };
        }

        function buildPagination(page, totalPages) {
            if (totalPages <= 1) {
                $pagination.html('');
                return;
            }

            var html = '';
            html += '<button type="button" class="btn btn-default btn-sm procurement-app-page" data-page="' + (page - 1) + '"' + (page <= 1 ? ' disabled' : '') + '>Prev</button> ';
            for (var p = 1; p <= totalPages; p++) {
                if (p === page || p === 1 || p === totalPages || Math.abs(p - page) <= 1) {
                    html += '<button type="button" class="btn btn-sm ' + (p === page ? 'btn-success' : 'btn-default') + ' procurement-app-page" data-page="' + p + '">' + p + '</button> ';
                } else if (Math.abs(p - page) === 2) {
                    html += '<span class="text-muted" style="display:inline-block;min-width:18px;text-align:center;">...</span> ';
                }
            }
            html += '<button type="button" class="btn btn-default btn-sm procurement-app-page" data-page="' + (page + 1) + '"' + (page >= totalPages ? ' disabled' : '') + '>Next</button>';
            $pagination.html(html);
        }

        function renderRows(response) {
            if (!response.rows || !response.rows.length) {
                $tableBody.html('<tr><td colspan="10" class="procurement-app-empty"><i class="fa fa-inbox"></i>No PPMP records found for FY ' + currentYear + '.</td></tr>');
                $meta.text('0 records');
                $pagination.html('');
                return;
            }

            var rows = response.rows.slice(0);
            rows.sort(function (a, b) {
                var first = a[sortState.key];
                var second = b[sortState.key];
                if (sortState.type === 'number') {
                    first = parseFloat(first || 0);
                    second = parseFloat(second || 0);
                    return sortState.direction === 'asc' ? first - second : second - first;
                }

                first = String(first || '').toLowerCase();
                second = String(second || '').toLowerCase();
                if (first === second) {
                    return 0;
                }
                if (sortState.direction === 'asc') {
                    return first > second ? 1 : -1;
                }
                return first < second ? 1 : -1;
            });

            var html = '';
            $.each(rows, function (_, row) {
                var statusMeta = buildStatusMeta(row.status_text);
                html += '<tr>';
                html += '<td><strong style="color:#2d4120;">' + escapeHtml(row.control_number) + '</strong></td>';
                html += '<td><div class="procurement-app-request">' + escapeHtml(row.project_purpose) + '</div><div class="procurement-app-request-sub">FY ' + currentYear + ' procurement entry</div></td>';
                html += '<td>' + escapeHtml(row.department_name) + '</td>';
                html += '<td>' + escapeHtml(row.director_name) + '</td>';
                html += '<td>' + escapeHtml(row.requester_name) + '</td>';
                html += '<td><span class="procurement-app-chip ' + statusMeta.className + '"><i class="fa ' + statusMeta.icon + '"></i> ' + escapeHtml(row.status_text) + '</span></td>';
                html += '<td><span class="procurement-app-stage"><i class="fa fa-random"></i> ' + escapeHtml(row.stage_name) + '</span></td>';
                html += '<td class="text-right"><strong style="color:#203014;">' + escapeHtml(row.total_cost) + '</strong></td>';
                html += '<td>' + escapeHtml(row.record_date) + '</td>';
                html += '<td><a href="' + row.view_url + '" class="procurement-app-view"><i class="fa fa-eye"></i> View</a></td>';
                html += '</tr>';
            });
            $tableBody.html(html);

            var start = response.total === 0 ? 0 : ((response.page - 1) * response.per_page) + 1;
            var end = Math.min(response.page * response.per_page, response.total);
            $meta.text('Showing ' + start + '-' + end + ' of ' + response.total + ' PPMP records');
            buildPagination(response.page, response.total_pages);
        }

        function updateSummary(summary) {
            if (!summary) {
                return;
            }

            $widget.find('[data-summary="total_records"]').text(summary.total_records);
            $widget.find('[data-summary="approved_total_cost"]').text(summary.approved_total_cost);
            $widget.find('[data-summary="pending_total_cost"]').text(summary.pending_total_cost);
        }

        function loadPage(page) {
            currentPage = page;
            setLoading();
            $.getJSON(endpoint, {
                year: currentYear,
                page: page,
                status: $statusFilter.val()
            }).done(function (response) {
                if (!response || !response.success) {
                    $tableBody.html('<tr><td colspan="10" class="text-center text-danger">Failed to load PPMP records.</td></tr>');
                    $meta.text('Unable to load records');
                    $pagination.html('');
                    return;
                }

                updateSummary(response.summary);
                renderRows(response);
            }).fail(function () {
                $tableBody.html('<tr><td colspan="10" class="text-center text-danger">Failed to load PPMP records.</td></tr>');
                $meta.text('Unable to load records');
                $pagination.html('');
            });
        }

        $widget.on('click', '#procurement-app-widget-pagination .procurement-app-page:not([disabled])', function () {
            var page = parseInt($(this).data('page'), 10);
            if (page > 0 && page !== currentPage) {
                loadPage(page);
            }
        });

        $statusFilter.on('changed.bs.select change', function () {
            loadPage(1);
        });

        $widget.on('click', '.procurement-widget-sort', function () {
            var $th = $(this);
            var key = $th.data('sort-key');
            var type = $th.data('sort-type') || 'text';

            if (sortState.key === key) {
                sortState.direction = sortState.direction === 'asc' ? 'desc' : 'asc';
            } else {
                sortState.key = key;
                sortState.type = type;
                sortState.direction = type === 'number' ? 'desc' : 'asc';
            }

            $widget.find('.procurement-widget-sort').removeClass('sort-asc sort-desc');
            $th.addClass(sortState.direction === 'asc' ? 'sort-asc' : 'sort-desc');
            loadPage(currentPage);
        });

        if ($.fn.selectpicker) {
            $statusFilter.selectpicker('render');
            $statusFilter.selectpicker('refresh');
        }
    }

    $(function () {
        initProcurementWidget();
    });
})();
</script>
