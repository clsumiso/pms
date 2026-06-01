<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$CI = &get_instance();
$CI->load->model('procurement/procurement_model');
$CI->load->helper('procurement/procurement');

$staff_id = get_staff_user_id();
$current_year = (int) date('Y');
$summary = $CI->procurement_model->get_widget_ppmp_summary($current_year, $staff_id);
$initial_page = $CI->procurement_model->get_widget_ppmp_paginated($current_year, $staff_id, 1, 20);
$widget_id = basename(__FILE__, '.php');

$build_status_meta = function ($status_text) {
    $normalized = strtolower(trim($status_text));
    $meta = [
        'class' => 'is-neutral',
        'icon'  => 'fa-info-circle',
    ];

    if ($normalized === 'approved') {
        $meta = ['class' => 'is-approved', 'icon' => 'fa-check-circle'];
    } elseif ($normalized === 'pending review' || $normalized === 'pending') {
        $meta = ['class' => 'is-pending', 'icon' => 'fa-hourglass-half'];
    } elseif ($normalized === 'draft') {
        $meta = ['class' => 'is-draft', 'icon' => 'fa-pencil-square-o'];
    } elseif ($normalized === 'returned') {
        $meta = ['class' => 'is-returned', 'icon' => 'fa-undo'];
    } elseif ($normalized === 'rejected') {
        $meta = ['class' => 'is-rejected', 'icon' => 'fa-times-circle'];
    }

    return $meta;
};
?>
<div class="widget" id="widget-<?php echo $widget_id; ?>" data-name="<?php echo _l('procurement_annual_procurement_plan_widget'); ?>">
    <style>
        #widget-<?php echo $widget_id; ?> .procurement-app-shell {
            background: linear-gradient(180deg, #f6f8f1 0%, #ffffff 22%, #ffffff 100%);
            border: 1px solid #dbe4d0;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 14px 36px rgba(55, 77, 26, 0.08);
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-header {
            background: linear-gradient(135deg, #415d16 0%, #5d7825 55%, #879f45 100%);
            color: #fff;
            padding: 24px 26px;
            position: relative;
            overflow: hidden;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-header:before,
        #widget-<?php echo $widget_id; ?> .procurement-app-header:after {
            content: "";
            position: absolute;
            border-radius: 50%;
            background: rgba(255,255,255,0.08);
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-header:before {
            width: 180px;
            height: 180px;
            right: -50px;
            top: -75px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-header:after {
            width: 110px;
            height: 110px;
            right: 80px;
            bottom: -60px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-header-inner {
            position: relative;
            z-index: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            flex-wrap: wrap;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-eyebrow {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px;
            border-radius: 999px;
            background: rgba(255,255,255,0.14);
            color: rgba(255,255,255,0.92);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .6px;
            text-transform: uppercase;
            margin-bottom: 12px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-title {
            margin: 0;
            color: #fff;
            font-size: 28px;
            font-weight: 800;
            letter-spacing: -.3px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-subtitle {
            margin: 8px 0 0;
            color: rgba(255,255,255,0.84);
            font-size: 14px;
            max-width: 620px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 11px 16px;
            border-radius: 12px;
            background: #eef7d6;
            border: 1px solid rgba(238,247,214,0.55);
            color: #23440e;
            font-weight: 700;
            text-decoration: none;
            box-shadow: 0 10px 22px rgba(29, 44, 8, 0.14);
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-button:hover,
        #widget-<?php echo $widget_id; ?> .procurement-app-button:focus {
            color: #1a310b;
            text-decoration: none;
            background: #f5fbe7;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-body {
            padding: 22px 24px 20px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stats {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 18px 18px 16px;
            background: #fff;
            border: 1px solid #e4ebd9;
            border-radius: 16px;
            box-shadow: 0 8px 22px rgba(80, 102, 42, 0.06);
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-icon {
            width: 52px;
            height: 52px;
            border-radius: 14px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            color: #fff;
            flex: 0 0 52px;
            box-shadow: inset 0 1px 0 rgba(255,255,255,0.15);
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-icon.records { background: linear-gradient(135deg, #4f6c1d 0%, #7fa042 100%); }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-icon.approved { background: linear-gradient(135deg, #1e8c50 0%, #39b86f 100%); }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-icon.pending { background: linear-gradient(135deg, #c17a13 0%, #efb34d 100%); }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-label {
            display: block;
            color: #6c7a63;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .5px;
            font-weight: 700;
            margin-bottom: 4px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-value {
            margin: 0;
            font-size: 31px;
            line-height: 1.05;
            font-weight: 800;
            color: #223018;
            letter-spacing: -.5px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-stat-note {
            display: block;
            margin-top: 6px;
            color: #809070;
            font-size: 12px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            flex-wrap: wrap;
            margin-bottom: 14px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-toolbar-copy h5 {
            margin: 0 0 4px;
            color: #304319;
            font-size: 17px;
            font-weight: 800;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-toolbar-copy p {
            margin: 0;
            color: #75836d;
            font-size: 12px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-filter {
            min-width: 220px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-table-wrap {
            border: 1px solid #dde6d2;
            border-radius: 16px;
            overflow: hidden;
            background: #fff;
            box-shadow: 0 10px 24px rgba(69, 88, 37, 0.05);
        }
        #widget-<?php echo $widget_id; ?> #procurement-app-widget-table {
            margin-bottom: 0;
            min-width: 1450px;
        }
        #widget-<?php echo $widget_id; ?> #procurement-app-widget-table thead th {
            background: #617826;
            color: #fff;
            border-color: #52671f;
            white-space: nowrap;
            font-weight: 700;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: .4px;
            padding: 13px 14px;
        }
        #widget-<?php echo $widget_id; ?> #procurement-app-widget-table thead th.procurement-widget-sort {
            cursor: pointer;
        }
        #widget-<?php echo $widget_id; ?> #procurement-app-widget-table tbody td {
            padding: 13px 14px;
            vertical-align: middle;
            border-top-color: #edf2e7;
        }
        #widget-<?php echo $widget_id; ?> #procurement-app-widget-table tbody tr:hover {
            background: #f8fbf4;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-request {
            font-weight: 700;
            color: #243317;
            margin-bottom: 4px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-request-sub {
            color: #7a8770;
            font-size: 11px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 10px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .2px;
            white-space: nowrap;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-approved { background: #e8f6ee; color: #1f8a50; }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-pending { background: #fff3de; color: #a76600; }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-returned { background: #fff0da; color: #a95c00; }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-rejected { background: #fde8e7; color: #b7423a; }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-draft { background: #eceff1; color: #54616d; }
        #widget-<?php echo $widget_id; ?> .procurement-app-chip.is-neutral { background: #f0f3ee; color: #5d6c58; }
        #widget-<?php echo $widget_id; ?> .procurement-app-stage {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 9px;
            border-radius: 999px;
            background: #eef4e6;
            color: #486226;
            font-size: 11px;
            font-weight: 700;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-view {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 12px;
            border-radius: 10px;
            border: 1px solid #d5dec9;
            background: #fff;
            color: #33471c;
            font-weight: 700;
            text-decoration: none;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-view:hover,
        #widget-<?php echo $widget_id; ?> .procurement-app-view:focus {
            text-decoration: none;
            color: #fff;
            background: #5a7423;
            border-color: #5a7423;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
            flex-wrap: wrap;
            margin-top: 14px;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-meta {
            color: #72806a;
            font-size: 12px;
            font-weight: 600;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-pagination {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-pagination .procurement-app-page {
            min-width: 34px;
            height: 34px;
            padding: 0 11px;
            border-radius: 10px;
            border: 1px solid #d5dec9;
            background: #fff;
            color: #4a5d34;
            font-weight: 700;
            box-shadow: none;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-pagination .procurement-app-page.btn-success {
            background: #5d7825;
            border-color: #5d7825;
            color: #fff;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-pagination .procurement-app-page[disabled] {
            opacity: .45;
            cursor: not-allowed;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-empty {
            padding: 34px 18px;
            text-align: center;
            color: #7b8770;
            font-weight: 600;
        }
        #widget-<?php echo $widget_id; ?> .procurement-app-empty i {
            display: block;
            font-size: 26px;
            margin-bottom: 8px;
            color: #8ea26b;
        }
        @media (max-width: 991px) {
            #widget-<?php echo $widget_id; ?> .procurement-app-stats {
                grid-template-columns: 1fr;
            }
            #widget-<?php echo $widget_id; ?> .procurement-app-title {
                font-size: 23px;
            }
        }
    </style>
    <div class="panel_s user-data procurement-app-shell">
        <div class="panel-body" style="padding:0;">
            <div class="widget-dragger"></div>

            <div class="procurement-app-header">
                <div class="procurement-app-header-inner">
                    <div>
                        <div class="procurement-app-eyebrow"><i class="fa fa-line-chart"></i> Procurement Intelligence</div>
                        <h4 class="procurement-app-title"><?php echo _l('procurement_annual_procurement_plan'); ?></h4>
                        <p class="procurement-app-subtitle">Live procurement snapshot for FY <?php echo $current_year; ?> with approved totals, pending exposure, and the latest PPMP activity across departments.</p>
                    </div>
                    <a href="<?php echo admin_url('procurement/annual_plan?year=' . $current_year); ?>" class="procurement-app-button">
                        <i class="fa fa-external-link"></i> View APP
                    </a>
                </div>
            </div>

            <div class="procurement-app-body">
                <div class="procurement-app-stats">
                    <div class="procurement-app-stat">
                        <div class="procurement-app-stat-icon records"><i class="fa fa-folder-open-o"></i></div>
                        <div>
                            <span class="procurement-app-stat-label">Total Records</span>
                            <h3 class="procurement-app-stat-value" data-summary="total_records"><?php echo (int) $summary['total_records']; ?></h3>
                            <span class="procurement-app-stat-note">All fiscal-year PPMP entries</span>
                        </div>
                    </div>
                    <div class="procurement-app-stat">
                        <div class="procurement-app-stat-icon approved"><i class="fa fa-check-circle"></i></div>
                        <div>
                            <span class="procurement-app-stat-label">Approved Total Cost</span>
                            <h3 class="procurement-app-stat-value" data-summary="approved_total_cost"><?php echo procurement_format_money($summary['approved_total_cost']); ?></h3>
                            <span class="procurement-app-stat-note">Budget already cleared in workflow</span>
                        </div>
                    </div>
                    <div class="procurement-app-stat">
                        <div class="procurement-app-stat-icon pending"><i class="fa fa-hourglass-half"></i></div>
                        <div>
                            <span class="procurement-app-stat-label">Pending Possible Cost</span>
                            <h3 class="procurement-app-stat-value" data-summary="pending_total_cost"><?php echo procurement_format_money($summary['pending_total_cost']); ?></h3>
                            <span class="procurement-app-stat-note">Potential spend still in review</span>
                        </div>
                    </div>
                </div>

                <div class="procurement-app-toolbar">
                    <div class="procurement-app-toolbar-copy">
                        <h5><i class="fa fa-stream"></i> PPMP Activity Feed</h5>
                        <p>Server-paginated results with quick status filtering and per-page sorting.</p>
                    </div>
                    <div class="procurement-app-filter">
                        <select class="selectpicker" data-width="100%" data-container="body" id="procurement-app-widget-status" title="Filter by status">
                            <option value="">All Statuses</option>
                            <option value="approved">Approved</option>
                            <option value="pending">Pending</option>
                            <option value="returned">Returned</option>
                            <option value="rejected">Rejected</option>
                        </select>
                    </div>
                </div>

                <div class="procurement-app-table-wrap">
                    <div class="table-responsive">
                        <table class="table table-hover" id="procurement-app-widget-table" style="table-layout:auto;">
                            <thead>
                                <tr>
                                    <th class="procurement-widget-sort" data-sort-key="control_number" data-sort-type="text" style="min-width:140px;">Control #</th>
                                    <th class="procurement-widget-sort" data-sort-key="project_purpose" data-sort-type="text" style="min-width:320px;">Description of Request</th>
                                    <th class="procurement-widget-sort" data-sort-key="department_name" data-sort-type="text" style="min-width:170px;">Department</th>
                                    <th class="procurement-widget-sort" data-sort-key="director_name" data-sort-type="text" style="min-width:170px;">Director</th>
                                    <th class="procurement-widget-sort" data-sort-key="requester_name" data-sort-type="text" style="min-width:160px;">Requested By</th>
                                    <th class="procurement-widget-sort" data-sort-key="status_text" data-sort-type="text" style="min-width:130px;">Status</th>
                                    <th class="procurement-widget-sort" data-sort-key="stage_name" data-sort-type="text" style="min-width:180px;">Stage</th>
                                    <th class="procurement-widget-sort text-right" data-sort-key="total_cost_value" data-sort-type="number" style="min-width:140px;">Total Cost</th>
                                    <th class="procurement-widget-sort" data-sort-key="record_timestamp" data-sort-type="number" style="min-width:165px;">Record Date</th>
                                    <th style="min-width:110px;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($initial_page['rows'])): ?>
                                    <?php foreach ($initial_page['rows'] as $row): ?>
                                        <?php
                                        $status_text = ucfirst($row['overall_status']);
                                        if ((int) $row['current_stage'] === PPMP_STAGE_COMPLETED && $row['overall_status'] === PPMP_STATUS_APPROVED) {
                                            $status_text = 'Approved';
                                        } elseif ((int) $row['current_stage'] === PPMP_STAGE_DRAFT && $row['overall_status'] === PPMP_STATUS_PENDING) {
                                            $status_text = 'Draft';
                                        } elseif ($row['overall_status'] === PPMP_STATUS_PENDING) {
                                            $status_text = 'Pending Review';
                                        }

                                        $status_meta = $build_status_meta($status_text);
                                        $record_timestamp = !empty($row['completed_at']) ? strtotime($row['completed_at']) : strtotime($row['created_at']);
                                        $control_number = !empty($row['control_number']) ? $row['control_number'] : 'Pending FMS Certification';
                                        ?>
                                        <tr>
                                            <td data-sort-value="<?php echo e($control_number); ?>">
                                                <strong style="color:#2d4120;"><?php echo e($control_number); ?></strong>
                                            </td>
                                            <td>
                                                <div class="procurement-app-request"><?php echo e($row['project_purpose']); ?></div>
                                                <div class="procurement-app-request-sub">FY <?php echo date('Y', strtotime($row['created_at'])); ?> procurement entry</div>
                                            </td>
                                            <td><?php echo e($row['department_name'] ?: '--'); ?></td>
                                            <td><?php echo e($row['director_name'] ?: 'Unassigned'); ?></td>
                                            <td><?php echo e($row['requester_name'] ?: '--'); ?></td>
                                            <td>
                                                <span class="procurement-app-chip <?php echo $status_meta['class']; ?>">
                                                    <i class="fa <?php echo $status_meta['icon']; ?>"></i> <?php echo e($status_text); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="procurement-app-stage"><i class="fa fa-random"></i> <?php echo e(procurement_get_stage_label((int) $row['current_stage'])); ?></span>
                                            </td>
                                            <td class="text-right" data-sort-value="<?php echo (float) $row['app_total_cost']; ?>">
                                                <strong style="color:#203014;"><?php echo procurement_format_money($row['app_total_cost']); ?></strong>
                                            </td>
                                            <td data-sort-value="<?php echo (int) $record_timestamp; ?>"><?php echo !empty($row['completed_at']) ? _dt($row['completed_at']) : _dt($row['created_at']); ?></td>
                                            <td>
                                                <a href="<?php echo admin_url('procurement/ppmp/view/' . $row['id']); ?>" class="procurement-app-view">
                                                    <i class="fa fa-eye"></i> View
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="procurement-app-empty">
                                            <i class="fa fa-inbox"></i>
                                            No PPMP records found for FY <?php echo $current_year; ?>.
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="procurement-app-footer">
                    <?php
                    $start = $initial_page['total'] > 0 ? 1 : 0;
                    $end = min($initial_page['per_page'], $initial_page['total']);
                    ?>
                    <p class="procurement-app-meta no-margin" id="procurement-app-widget-meta">Showing <?php echo $start; ?>-<?php echo $end; ?> of <?php echo (int) $initial_page['total']; ?> PPMP records</p>
                    <div class="procurement-app-pagination" id="procurement-app-widget-pagination">
                        <?php if ((int) $initial_page['total_pages'] > 1): ?>
                            <button type="button" class="btn btn-default btn-sm procurement-app-page" data-page="0" disabled>Prev</button>
                            <?php for ($p = 1; $p <= (int) $initial_page['total_pages']; $p++): ?>
                                <?php if ($p === 1 || $p === (int) $initial_page['total_pages'] || abs($p - 1) <= 1): ?>
                                    <button type="button" class="btn btn-sm <?php echo $p === 1 ? 'btn-success' : 'btn-default'; ?> procurement-app-page" data-page="<?php echo $p; ?>"><?php echo $p; ?></button>
                                <?php elseif ($p === 3 && (int) $initial_page['total_pages'] > 4): ?>
                                    <span class="text-muted" style="display:inline-block;min-width:18px;text-align:center;">...</span>
                                <?php endif; ?>
                            <?php endfor; ?>
                            <button type="button" class="btn btn-default btn-sm procurement-app-page" data-page="2">Next</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
