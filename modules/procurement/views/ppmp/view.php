<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$can_act      = isset($can_act) ? $can_act : false;
$is_completed = $ppmp->current_stage == PPMP_STAGE_COMPLETED;
$is_owner     = ($ppmp->staff_id == get_staff_user_id());
$is_bac_final = isset($is_bac_final) ? (bool) $is_bac_final : false;
$return_stages = procurement_get_return_stages($ppmp->current_stage);
$has_control_number = !empty($ppmp->control_number);
$ref_number    = $has_control_number ? $ppmp->control_number : 'Pending FMS Certification';
$allowed_extensions = isset($allowed_extensions) ? $allowed_extensions : [];
$allowed_extension_labels = array_map(function ($item) {
    return strtoupper($item['extension']);
}, $allowed_extensions);
$allowed_extension_accept = array_map(function ($item) {
    return '.' . $item['extension'];
}, $allowed_extensions);
$allowed_extensions_text = !empty($allowed_extension_labels) ? implode(', ', $allowed_extension_labels) : 'Use procurement settings to define allowed extensions';
$fund_source_display = !empty($ppmp->fund_source_parent_name)
    ? trim((string) $ppmp->fund_source_parent_name) . ' / ' . trim((string) ($ppmp->fund_source_name ?? ''))
    : (string) ($ppmp->fund_source_name ?? '');

// Status badge
$status_text  = 'Draft';
$status_class = 'pm-badge-draft';
if ($ppmp->overall_status === 'approved' || $is_completed) {
    $status_text = 'Approved'; $status_class = 'pm-badge-approved';
} elseif ($ppmp->overall_status === 'returned') {
    $status_text = 'Returned'; $status_class = 'pm-badge-returned';
} elseif ($ppmp->current_stage > PPMP_STAGE_ENDUSER_SIGNED && $ppmp->current_stage < PPMP_STAGE_COMPLETED) {
    $status_text = 'In Review'; $status_class = 'pm-badge-review';
}

// Signatories: pull names from roles table
$CI = &get_instance();
function _get_signatory($role_type) {
    $CI = &get_instance();
    $CI->db->select('CONCAT(s.firstname, " ", s.lastname) as name, pr.role_type');
    $CI->db->from(db_prefix() . 'procurement_roles pr');
    $CI->db->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left');
    $CI->db->where('pr.role_type', $role_type);
    $CI->db->where('pr.is_active', 1);
    $CI->db->limit(1);
    $row = $CI->db->get()->row();
    return $row ? strtoupper($row->name) : '—';
}
function _get_signatory_staff_id($role_type) {
    $CI = &get_instance();
    $CI->db->select('pr.staff_id');
    $CI->db->from(db_prefix() . 'procurement_roles pr');
    $CI->db->where('pr.role_type', $role_type);
    $CI->db->where('pr.is_active', 1);
    $CI->db->limit(1);
    $row = $CI->db->get()->row();
    return $row ? (int) $row->staff_id : null;
}

function _get_staff_office_name($staff_id)
{
    $staff_id = (int) $staff_id;
    if ($staff_id <= 0) {
        return '';
    }

    $CI = &get_instance();
    $assignment_table = db_prefix() . 'pr_staff_office_assignments';
    $office_table = db_prefix() . 'pr_offices';
    if (!$CI->db->table_exists($assignment_table) || !$CI->db->table_exists($office_table)) {
        return '';
    }

    $row = $CI->db->select('o.office_name', false)
        ->from($assignment_table . ' a')
        ->join($office_table . ' o', 'o.id = a.office_id', 'left')
        ->where('a.staff_id', $staff_id)
        ->where('a.is_active', 1)
        ->order_by('a.id', 'ASC')
        ->limit(1)
        ->get()
        ->row();

    return $row ? trim((string) ($row->office_name ?? '')) : '';
}

function _get_approved_signatory_event($approval_history, $stage_ids)
{
    $stage_ids = (array) $stage_ids;

    foreach ($stage_ids as $stage_id) {
        foreach ($approval_history as $approval) {
            if ((int) $approval['stage_id'] === (int) $stage_id && $approval['action'] === 'approved') {
                return $approval;
            }
        }
    }

    return null;
}

$bac_sign_event = _get_approved_signatory_event($approval_history, PPMP_STAGE_BAC_SECRETARIAT);
$fms_sign_event = _get_approved_signatory_event($approval_history, PPMP_STAGE_FMS);
$president_sign_event = _get_approved_signatory_event($approval_history, PPMP_STAGE_PRESIDENT);
$president_stage_enabled = procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT);
$president_skipped = false;
foreach ($approval_history as $approval_row) {
    if ((int) ($approval_row['stage_id'] ?? 0) === (int) PPMP_STAGE_PRESIDENT && ($approval_row['action'] ?? '') === 'skipped') {
        $president_skipped = true;
        break;
    }
}
$requestor_signed = !empty($ppmp->enduser_signed_at) || !empty($ppmp->submitted_at) || (int) $ppmp->current_stage >= PPMP_STAGE_DEPT_HEAD;
$requestor_card_staff_id = !empty($ppmp->submitted_by_staff_id) ? (int) $ppmp->submitted_by_staff_id : (int) ($ppmp->staff_id ?? 0);
$requestor_signed_on_behalf = !empty($ppmp->submitted_by_staff_id)
    && !empty($ppmp->submitted_on_behalf_of_staff_id)
    && (int) $ppmp->submitted_by_staff_id !== (int) $ppmp->submitted_on_behalf_of_staff_id;
$requestor_card_name = $requestor_signed_on_behalf
    ? strtoupper((string) get_staff_full_name((int) $ppmp->submitted_by_staff_id))
    : strtoupper($ppmp->staff_name);
$requestor_card_note = $requestor_signed_on_behalf
    ? ('On behalf of ' . $ppmp->staff_name)
    : '';
$balance_map = [];
if (!empty($ppmp_item_balances)) {
    foreach ($ppmp_item_balances as $balance_item) {
        $balance_map[$balance_item->type . ':' . $balance_item->id] = $balance_item;
    }
}

$signatory_cards = [
    [
        'signed'    => $requestor_signed,
        'signed_at' => !empty($ppmp->enduser_signed_at) ? $ppmp->enduser_signed_at : (!empty($ppmp->submitted_at) ? $ppmp->submitted_at : null),
        'name'      => $requestor_card_name,
        'role'      => 'End User / Requestor',
        'dept'      => $ppmp->department_name ?: '—',
        'staff_id'  => $requestor_card_staff_id,
        'note'      => $requestor_card_note,
    ],
    [
        'signed'    => !empty($bac_sign_event),
        'signed_at' => !empty($bac_sign_event['created_at']) ? $bac_sign_event['created_at'] : null,
        'name'      => !empty($bac_sign_event['staff_name']) ? strtoupper($bac_sign_event['staff_name']) : _get_signatory('bac_secretariat'),
        'role'      => 'Head, BAC Secretariat Office',
        'dept'      => 'Bids & Awards Committee',
        'staff_id'  => !empty($bac_sign_event['staff_id']) ? (int) $bac_sign_event['staff_id'] : _get_signatory_staff_id('bac_secretariat'),
    ],
    [
        'signed'    => !empty($fms_sign_event),
        'signed_at' => !empty($fms_sign_event['created_at']) ? $fms_sign_event['created_at'] : null,
        'name'      => !empty($fms_sign_event['staff_name']) ? strtoupper($fms_sign_event['staff_name']) : _get_signatory('fms'),
        'role'      => 'Director',
        'dept'      => 'Financial Management Services',
        'staff_id'  => !empty($fms_sign_event['staff_id']) ? (int) $fms_sign_event['staff_id'] : _get_signatory_staff_id('fms'),
    ],
    [
        'signed'    => !empty($president_sign_event),
        'signed_at' => !empty($president_sign_event['created_at']) ? $president_sign_event['created_at'] : null,
        'name'      => !empty($president_sign_event['staff_name']) ? strtoupper($president_sign_event['staff_name']) : _get_signatory('president'),
        'role'      => 'University President',
        'dept'      => 'State University',
        'staff_id'  => !empty($president_sign_event['staff_id']) ? (int) $president_sign_event['staff_id'] : _get_signatory_staff_id('president'),
        'hidden'    => !$president_stage_enabled || $president_skipped,
    ],
];
$tracker_steps = [
    ['stage_id' => PPMP_STAGE_ENDUSER_SIGNED, 'title' => 'Requestor Submission', 'actor' => $ppmp->staff_name],
    ['stage_id' => PPMP_STAGE_DEPT_HEAD, 'title' => 'Department Head Review', 'actor' => 'Department Head'],
    ['stage_id' => PPMP_STAGE_BAC_SECRETARIAT, 'title' => 'BAC Secretariat Review', 'actor' => 'BAC Secretariat'],
    ['stage_id' => PPMP_STAGE_FUND_VERIFICATION, 'title' => 'Fund Verification', 'actor' => 'Fund Verification'],
    ['stage_id' => PPMP_STAGE_FMS, 'title' => 'FMS Certification', 'actor' => 'Financial Management Services'],
    ['stage_id' => PPMP_STAGE_VP_RECOMMENDING, 'title' => 'Vice President Recommendation', 'actor' => 'Concerned Vice President'],
    ['stage_id' => PPMP_STAGE_PRESIDENT, 'title' => 'University President Approval', 'actor' => 'University President'],
    ['stage_id' => PPMP_STAGE_COMPLETED, 'title' => 'Purchase Request Creation', 'actor' => 'Original Requestor'],
];
$tracker_steps = array_values(array_filter($tracker_steps, function ($step) {
    return procurement_ppmp_stage_visible_in_progress((int) $step['stage_id']);
}));
$progress_steps = [];
foreach ($tracker_steps as $step) {
    $state = 'locked';
    if ((int) $step['stage_id'] === (int) PPMP_STAGE_COMPLETED) {
        if (!empty($can_create_pr)) {
            $state = 'current';
        } elseif ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && $ppmp->overall_status === PPMP_STATUS_APPROVED && !empty($review_summary['has_unresolved_items'])) {
            $state = 'blocked';
        } else {
            $state = ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && $ppmp->overall_status === PPMP_STATUS_APPROVED) ? 'current' : 'locked';
        }
    } elseif ((int) $ppmp->current_stage > (int) $step['stage_id']) {
        $state = 'completed';
    } elseif ((int) $ppmp->current_stage === (int) $step['stage_id']) {
        $state = 'current';
    }
    foreach ($approval_history as $approval_row) {
        if ((int) ($approval_row['stage_id'] ?? 0) !== (int) $step['stage_id']) {
            continue;
        }
        if (($approval_row['action'] ?? '') === 'skipped') {
            $state = 'skipped';
            break;
        }
        if (($approval_row['action'] ?? '') === 'returned') {
            $state = 'returned';
        } elseif (($approval_row['action'] ?? '') === 'rejected') {
            $state = 'rejected';
        } elseif (($approval_row['action'] ?? '') === 'approved' && $state !== 'current') {
            $state = 'completed';
        }
    }
    if ($president_skipped && (int) $step['stage_id'] === (int) PPMP_STAGE_PRESIDENT) {
        $state = 'skipped';
    }
    $progress_steps[] = $step + ['state' => $state];
}
$flow_modal_current_step_label = ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && !empty($review_summary['has_unresolved_items']))
    ? 'Waiting for BAC Item Resolution'
    : procurement_get_stage_label((int) $ppmp->current_stage);
$highlight_item_review_id = (int) $this->input->get('item_review');
$resolved_review_items = 0;
$pending_review_items = 0;
if ($ppmp->ppmp_type === 'supplemental' && !empty($items)) {
    foreach ($items as $review_item) {
        if ((string) ($review_item['review_status'] ?? 'pending') === 'resolved') {
            $resolved_review_items++;
        } else {
            $pending_review_items++;
        }
    }
}
?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
<div class="content">

    <?php
    $view_actions = '<a href="' . admin_url('procurement/ppmp') . '" class="btn btn-sm"><i class="fa fa-arrow-left"></i> Back</a>';
    if (!empty($can_edit_record)) {
        $view_actions .= ' <a href="' . admin_url('procurement/ppmp/edit/' . $ppmp->id) . '" class="btn btn-sm pm-btn-edit"><i class="fa fa-pencil"></i> Edit</a>';
    }
    if (!empty($can_view_printable)) {
        $view_actions .= ' <a href="' . admin_url('procurement/ppmp/printable/' . $ppmp->id) . '?output_type=I" target="_blank" class="btn btn-sm"><i class="fa fa-file-pdf-o"></i> Printable PDF</a>';
        $view_actions .= ' <a href="' . admin_url('procurement/ppmp/download_printable/' . $ppmp->id) . '" class="btn btn-sm"><i class="fa fa-download"></i> Download PDF</a>';
    }
    $view_actions .= ' <button type="button" class="btn btn-sm" id="btnOpenFlowModal"><i class="fa fa-random"></i> Approval Flow</button>';
    echo procurement_page_header(array(
        'title' => $has_control_number ? ('PPMP ' . $ref_number) : 'PPMP Request Summary',
        'subtitle' => 'Procurement overview for ' . ($ppmp->department_name ?: 'unassigned department') . ' | FY ' . date('Y', strtotime($ppmp->created_at)),
        'icon' => 'fa-file-text',
        'actions' => $view_actions
    ));
    ?>
    <div style="margin-top:-12px;margin-bottom:16px;">
        <span class="pm-badge <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
    </div>

    <?php if (!empty($review_summary['has_unresolved_items'])): ?>
    <div class="pm-panel" style="margin-bottom:20px; border-left:4px solid #d27b20;">
        <div class="pm-panel-body" style="padding:14px 18px;">
            <div style="display:flex; justify-content:space-between; gap:16px; flex-wrap:wrap; align-items:flex-start;">
                <div>
                    <div style="font-size:15px; font-weight:700; color:#8a5a00; margin-bottom:4px;">
                        <i class="fa fa-warning"></i> Non-CSE Review Still Pending
                    </div>
                    <div style="color:#5f6368;">
                        <?php echo (int) ($review_summary['count'] ?? 0); ?> supplemental item<?php echo (int) ($review_summary['count'] ?? 0) === 1 ? ' is' : 's are'; ?> still waiting for BAC review, mapping, or acceptance.
                    </div>
                    <div style="margin-top:6px; color:#5f6368;">
                        <?php echo htmlspecialchars($pr_gate_state['message'] ?? 'Purchase Request creation remains blocked until BAC resolves all Non-CSE items.'); ?>
                    </div>
                </div>
                <div style="min-width:220px;">
                    <div class="label label-warning" style="display:inline-block; padding:6px 10px; font-size:12px;">
                        <i class="fa fa-list"></i> Pending Items: <?php echo (int) ($review_summary['count'] ?? 0); ?>
                    </div>
                    <?php if (!empty($can_item_review_resolution)): ?>
                    <div style="margin-top:8px; font-size:12px; color:#8a5a00;">
                        BAC can still open the `Review` button on each Non-CSE item below to correct, map, or accept the item until all unresolved supplemental items are cleared.
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="pm-panel" style="margin-bottom:20px;">
        <div class="pm-panel-header"><i class="fa fa-random"></i> Procurement Approval Progress</div>
        <div class="pm-panel-body">
            <div class="pm-mobile-progress-summary visible-xs-block">
                <div class="pm-mobile-progress-current">
                    <span class="pm-mobile-progress-current-label">Current Step</span>
                    <div class="pm-mobile-progress-current-value"><?php echo htmlspecialchars($flow_modal_current_step_label); ?></div>
                </div>
                <button
                    type="button"
                    class="btn btn-default btn-sm pm-mobile-progress-toggle"
                    data-toggle="collapse"
                    data-target="#ppmpMobileApprovalProgress"
                    aria-expanded="false"
                    aria-controls="ppmpMobileApprovalProgress"
                >
                    <i class="fa fa-list-ol"></i> Show Full Progress
                </button>
            </div>
            <div id="ppmpMobileApprovalProgress" class="collapse-sm-down">
                <div class="pm-checkout-progress">
                    <?php foreach ($progress_steps as $index => $step): ?>
                    <div class="pm-checkout-step state-<?php echo htmlspecialchars($step['state']); ?>">
                        <div class="pm-checkout-dot"><?php echo $index + 1; ?></div>
                        <div class="pm-checkout-label"><?php echo htmlspecialchars($step['title']); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="row">

        <!-- ═══ LEFT COLUMN — Main Content ═══ -->
        <div class="col-md-8">

            <!-- PPMP Banner -->
            <div class="pm-panel" style="margin-bottom:0; border-radius:4px 4px 0 0;">
                <div class="pm-ppmp-banner">
                    <div>
                        <h4>PPMP / Supplemental PPMP</h4>
                        <div class="pm-banner-sub">Project Procurement Management Plan</div>
                    </div>
                    <div class="pm-ppmp-banner-right">
                        <div class="pm-ctrl-num"><?php echo $ref_number; ?></div>
                        <div class="pm-ctrl-sub"><?php echo $has_control_number ? ('FY ' . date('Y', strtotime($ppmp->created_at))) : 'Control number will be generated after FMS Certification'; ?></div>
                    </div>
                </div>

                <!-- Info Row 1 -->
                <div class="pm-info-grid">
                    <div class="pm-info-cell">
                        <label>Department</label>
                        <div class="pm-info-value"><?php echo $ppmp->department_name ?: '—'; ?></div>
                    </div>
                    <div class="pm-info-cell">
                        <label>Requestor</label>
                        <div class="pm-info-value"><?php echo htmlspecialchars($ppmp->staff_name ?: '—'); ?></div>
                    </div>
                    <div class="pm-info-cell">
                        <label>Fiscal Year</label>
                        <div class="pm-info-value"><?php echo date('Y', strtotime($ppmp->created_at)); ?></div>
                    </div>
                    <div class="pm-info-cell">
                        <label>Cost Center</label>
                        <div class="pm-info-value"><?php echo htmlspecialchars($ppmp->cost_center ?: '—'); ?></div>
                    </div>
                </div>

                <!-- Mode of Procurement -->
                <div class="pm-info-grid">
                    <div class="pm-info-cell" style="flex:2;">
                        <label>Mode of Procurement</label>
                        <?php if ($ppmp->final_mode_name): ?>
                            <div class="pm-info-value"><?php echo $ppmp->final_mode_name; ?></div>
                        <?php elseif ($ppmp->mode_of_procurement_name): ?>
                            <div class="pm-info-value"><?php echo $ppmp->mode_of_procurement_name; ?></div>
                        <?php else: ?>
                            <div class="pm-info-value muted">Pending BAC Secretariat</div>
                        <?php endif; ?>
                    </div>
                    <div class="pm-info-cell">
                        <label>Source of Funds</label>
                        <div class="pm-info-value"><?php echo $fund_source_display !== '' ? htmlspecialchars($fund_source_display) : '—'; ?></div>
                    </div>
                </div>

                <!-- Additional Info Row -->
                <div class="pm-info-grid">
                    <div class="pm-info-cell">
                        <label>Procurement Period</label>
                        <div class="pm-info-value"><?php echo date('M j, Y', strtotime($ppmp->start_procurement)); ?> &mdash; <?php echo date('M j, Y', strtotime($ppmp->end_procurement)); ?></div>
                    </div>
                    <div class="pm-info-cell">
                        <label>Expected Delivery</label>
                        <div class="pm-info-value"><?php echo date('M j, Y', strtotime($ppmp->expected_delivery)); ?></div>
                    </div>
                    <div class="pm-info-cell">
                        <label>Pre-Procurement Conf.</label>
                        <div class="pm-info-value"><?php echo $ppmp->pre_procurement_conference; ?></div>
                    </div>
                </div>

                <div class="pm-info-grid">
                    <div class="pm-info-cell" style="flex:1 1 100%;">
                        <label>General Description and Objective of the Project to be Procured</label>
                        <div class="pm-info-value"><?php echo nl2br(htmlspecialchars($ppmp->project_purpose ?: '—')); ?></div>
                    </div>
                </div>
            </div>

            <!-- Procurement Items -->
            <div class="pm-panel" style="margin-top:20px;">
                <div class="pm-panel-header"><i class="fa fa-cubes"></i> Procurement Items</div>
                <div class="pm-panel-body pm-procurement-items-body">
                <?php if ($ppmp->ppmp_type === 'supplemental' && !empty($items)): ?>
                <div class="pm-item-review-summary">
                    <div class="pm-item-review-summary-card pending">
                        <div class="pm-item-review-summary-label">Pending BAC Review</div>
                        <div class="pm-item-review-summary-value"><?php echo (int) $pending_review_items; ?></div>
                    </div>
                    <div class="pm-item-review-summary-card resolved">
                        <div class="pm-item-review-summary-label">Resolved by BAC</div>
                        <div class="pm-item-review-summary-value"><?php echo (int) $resolved_review_items; ?></div>
                    </div>
                    <?php if ($highlight_item_review_id > 0): ?>
                    <div class="pm-item-review-summary-note">
                        <i class="fa fa-bell"></i> This page opened from an item review notification and will focus the related item below.
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <?php if ($ppmp->ppmp_type === 'supplemental' && !empty($items) && !empty($can_item_review_resolution)): ?>
                <div class="pm-item-review-toolbar" style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; align-items:center; margin:0 0 12px;">
                    <div style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                        <label style="display:flex; align-items:center; gap:6px; margin:0; font-weight:600;">
                            <input type="checkbox" id="toggleAllReviewItems"> Select All
                        </label>
                        <button type="button" class="btn btn-default btn-xs" id="btnSelectPendingItems">
                            <i class="fa fa-clock-o"></i> Select For Review
                        </button>
                        <button type="button" class="btn btn-default btn-xs" id="btnSelectAcceptedItems">
                            <i class="fa fa-check-circle"></i> Select Accepted
                        </button>
                        <span class="text-muted" id="selectedReviewCount" style="font-size:12px;">0 item selected</span>
                    </div>
                    <div style="display:flex; gap:8px; flex-wrap:wrap;">
                        <button type="button" class="btn btn-success btn-sm" id="btnAcceptSelectedItems" disabled="disabled">
                            <i class="fa fa-check-circle"></i> Accept All Selected
                        </button>
                        <button type="button" class="btn btn-default btn-sm" id="btnSetSelectedForReview" disabled="disabled">
                            <i class="fa fa-undo"></i> Set Selected to Review
                        </button>
                    </div>
                </div>
                <?php endif; ?>
                <div class="pm-items-table-wrap">
                <table class="pm-items-table">
                    <thead>
                        <tr>
                            <?php if ($ppmp->ppmp_type === 'supplemental' && !empty($can_item_review_resolution)): ?>
                            <th width="4%" class="pm-review-select-col"></th>
                            <?php endif; ?>
                            <th width="5%">#</th>
                            <th width="12%">Item Code</th>
                            <th>Item / Description</th>
                            <th width="8%">Unit</th>
                            <th width="7%">Qty</th>
                            <th width="9%">Requested</th>
                            <th width="9%">Remaining</th>
                            <th width="12%">Unit Cost</th>
                            <th width="14%">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($items)): ?>
                        <?php $grand = 0; foreach ($items as $idx => $item):
                            $is_common = ($ppmp->ppmp_type === 'common');
                            $name    = $is_common ? ($item['item_description'] ?? '—') : ($item['product_name'] ?? '—');
                            $code    = $is_common ? ('IT-' . str_pad($item['item_id'], 3, '0', STR_PAD_LEFT)) : (!empty($item['product_variant']) ? $item['product_variant'] : ('SP-' . str_pad($item['id'], 3, '0', STR_PAD_LEFT)));
                            $unit    = $is_common ? ($item['group_name'] ?? 'Unit') : ($item['unit'] ?? 'Unit');
                            $qty     = (int) $item['quantity'];
                            $uprice  = (float) $item['unit_price'];
                            $total   = (float) $item['total_price'];
                            $balance_key = ($is_common ? 'common' : 'supplemental') . ':' . (int) $item['id'];
                            $balance_row = isset($balance_map[$balance_key]) ? $balance_map[$balance_key] : null;
                            $requested_qty = $balance_row ? (float) $balance_row->requested_quantity : 0;
                            $remaining_qty = $balance_row ? (float) $balance_row->remaining_quantity : $qty;
                            $item_description = !$is_common && !empty($item['product_description']) ? $item['product_description'] : '';
                            $item_source_link = !$is_common && !empty($item['source_link']) ? $item['source_link'] : '';
                            $item_attachment_count = !$is_common ? (int) ($item['attachment_count'] ?? 0) : 0;
                            $review_status = !$is_common ? (string) ($item['review_status'] ?? 'pending') : '';
                            $review_resolution = !$is_common ? (string) ($item['review_resolution_type'] ?? 'pending_review') : '';
                            $review_original_payload = !$is_common && !empty($item['review_original_payload']) && is_array($item['review_original_payload']) ? $item['review_original_payload'] : [];
                            $review_logs = !$is_common && !empty($item['review_logs']) && is_array($item['review_logs']) ? $item['review_logs'] : [];
                            $review_logs_json = !$is_common ? htmlspecialchars(json_encode($review_logs), ENT_QUOTES, 'UTF-8') : '[]';
                            $grand  += $total;
                        ?>
                        <tr<?php echo !$is_common ? ' id="ppmp-item-row-' . (int) $item['id'] . '" class="ppmp-item-row' . ($highlight_item_review_id === (int) $item['id'] ? ' is-item-review-highlight' : '') . '"' : ''; ?>>
                            <?php if (!$is_common && !empty($can_item_review_resolution)): ?>
                            <td class="pm-review-select-col">
                                <input type="checkbox"
                                       class="review-item-selector"
                                       value="<?php echo (int) $item['id']; ?>"
                                       data-item-id="<?php echo (int) $item['id']; ?>"
                                       data-review-status="<?php echo htmlspecialchars($review_status, ENT_QUOTES, 'UTF-8'); ?>">
                            </td>
                            <?php endif; ?>
                            <td><?php echo $idx + 1; ?></td>
                            <td style="font-family:'Courier New',monospace; font-size:12px;">
                                <div><?php echo $code; ?></div>
                                <?php if (!$is_common): ?>
                                <div style="margin-top:8px; display:flex; flex-direction:column; gap:6px; align-items:flex-start;">
                                    <?php if (!empty($item_source_link)): ?>
                                    <a href="<?php echo htmlspecialchars($item_source_link); ?>" target="_blank" rel="noopener" class="pm-line-item-link">
                                        <i class="fa fa-link"></i> View Source Link
                                    </a>
                                    <?php endif; ?>
                                    <?php if (!empty($review_logs)): ?>
                                    <button
                                        type="button"
                                        class="btn btn-default btn-xs btn-open-item-audit-log"
                                        data-item-label="<?php echo htmlspecialchars($code . ' | ' . $name, ENT_QUOTES, 'UTF-8'); ?>"
                                        data-review-logs="<?php echo $review_logs_json; ?>"
                                    ><i class="fa fa-history"></i> View Audit Log</button>
                                    <?php endif; ?>
                                    <?php if (!empty($can_item_review_resolution)): ?>
                                        <button
                                            type="button"
                                            class="btn btn-default btn-xs btn-open-item-review"
                                            data-item-id="<?php echo (int) $item['id']; ?>"
                                            data-product-name="<?php echo htmlspecialchars($item['product_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-product-variant="<?php echo htmlspecialchars($item['product_variant'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-product-description="<?php echo htmlspecialchars($item['product_description'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-quantity="<?php echo (int) $item['quantity']; ?>"
                                            data-unit="<?php echo htmlspecialchars($item['unit'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-unit-price="<?php echo htmlspecialchars($item['unit_price'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-source-link="<?php echo htmlspecialchars($item['source_link'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-remarks="<?php echo htmlspecialchars($item['remarks'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-catalog-reference="<?php echo htmlspecialchars($item['catalog_reference'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-review-status="<?php echo htmlspecialchars($review_status, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-review-resolution="<?php echo htmlspecialchars($review_resolution, ENT_QUOTES, 'UTF-8'); ?>"
                                            data-review-catalog-item-id="<?php echo (int) ($item['review_catalog_item_id'] ?? 0); ?>"
                                            data-review-notes="<?php echo htmlspecialchars($item['review_notes'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-product-name="<?php echo htmlspecialchars((string) ($review_original_payload['product_name'] ?? ($item['product_name'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-product-variant="<?php echo htmlspecialchars((string) ($review_original_payload['product_variant'] ?? ($item['product_variant'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-product-description="<?php echo htmlspecialchars((string) ($review_original_payload['product_description'] ?? ($item['product_description'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-quantity="<?php echo htmlspecialchars((string) ($review_original_payload['quantity'] ?? ($item['quantity'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-unit="<?php echo htmlspecialchars((string) ($review_original_payload['unit'] ?? ($item['unit'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-unit-price="<?php echo htmlspecialchars((string) ($review_original_payload['unit_price'] ?? ($item['unit_price'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-source-link="<?php echo htmlspecialchars((string) ($review_original_payload['source_link'] ?? ($item['source_link'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                            data-original-remarks="<?php echo htmlspecialchars((string) ($review_original_payload['remarks'] ?? ($item['remarks'] ?? '')), ENT_QUOTES, 'UTF-8'); ?>"
                                        ><i class="fa fa-pencil"></i> Review</button>
                                        <?php if ($review_status === 'resolved'): ?>
                                        <button
                                            type="button"
                                            class="btn btn-default btn-xs btn-quick-review-action"
                                            data-action="for_review"
                                            data-item-id="<?php echo (int) $item['id']; ?>"
                                        ><i class="fa fa-undo"></i> Set to Review</button>
                                        <?php else: ?>
                                        <button
                                            type="button"
                                            class="btn btn-success btn-xs btn-quick-review-action"
                                            data-action="accept"
                                            data-item-id="<?php echo (int) $item['id']; ?>"
                                        ><i class="fa fa-check-circle"></i> Accept</button>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="pm-line-item-name"><?php echo htmlspecialchars($name); ?></div>
                                <?php if (!empty($item_description)): ?>
                                <div class="pm-line-item-meta"><?php echo nl2br(htmlspecialchars($item_description)); ?></div>
                                <?php endif; ?>
                                <?php if ($item_attachment_count > 0): ?>
                                <div class="pm-line-item-meta"><i class="fa fa-paperclip"></i> <?php echo $item_attachment_count; ?> item attachment<?php echo $item_attachment_count > 1 ? 's' : ''; ?></div>
                                <?php endif; ?>
                                <?php if (!$is_common): ?>
                                <div class="pm-line-item-meta" style="margin-top:6px;">
                                    <?php if ($review_status === 'resolved' && $review_resolution === 'mapped_to_catalog'): ?>
                                        <span class="label label-success"><i class="fa fa-check-circle"></i> BAC mapped to catalog</span>
                                    <?php elseif ($review_status === 'resolved' && $review_resolution === 'accepted_as_new_catalog_item'): ?>
                                        <span class="label label-success"><i class="fa fa-check-circle"></i> BAC accepted as new catalog item</span>
                                    <?php elseif ($review_status === 'pending'): ?>
                                        <span class="label label-warning"><i class="fa fa-clock-o"></i> For Review</span>
                                    <?php else: ?>
                                        <span class="label label-warning"><i class="fa fa-warning"></i> Pending BAC item review</span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($unit); ?></td>
                            <td style="text-align:right;"><?php echo $qty; ?></td>
                            <td style="text-align:right;"><?php echo number_format($requested_qty, 2); ?></td>
                            <td style="text-align:right;">
                                <strong><?php echo number_format($remaining_qty, 2); ?></strong>
                                <?php if ($remaining_qty <= 0): ?>
                                    <div style="font-size:11px; color:#c0392b;">Fully requested</div>
                                <?php endif; ?>
                            </td>
                            <td style="text-align:right;">&#8369; <?php echo number_format($uprice, 0); ?></td>
                            <td style="text-align:right;">&#8369; <?php echo number_format($total, 0); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php else: ?>
                        <tr><td colspan="<?php echo ($ppmp->ppmp_type === 'supplemental' && !empty($can_item_review_resolution)) ? '10' : '9'; ?>" style="text-align:center; color:#999; padding:20px;">No items added.</td></tr>
                        <?php endif; ?>
                    </tbody>
                    <?php if (!empty($items)): ?>
                    <tfoot>
                        <tr>
                            <td colspan="<?php echo ($ppmp->ppmp_type === 'supplemental' && !empty($can_item_review_resolution)) ? '9' : '8'; ?>" style="text-align:right;">TOTAL:</td>
                            <td style="text-align:right; font-size:15px;">&#8369; <?php echo number_format($grand, 2); ?></td>
                        </tr>
                    </tfoot>
                    <?php endif; ?>
                </table>
                </div>
                </div>
            </div>

            <!-- Supporting Documents -->
            <div class="pm-panel" style="margin-top:20px;">
                <div class="pm-panel-header">
                    <span><i class="fa fa-paperclip"></i> Supporting Documents</span>
                    <span class="badge-count"><?php echo count($attachments); ?></span>
                </div>
                <div class="pm-panel-body">
                    <div class="pm-doc-notice">
                        <i class="fa fa-lock"></i>
                        Supporting documents can be added as uploaded files or hosted links. Allowed file extensions follow the procurement settings.
                    </div>

                    <?php if (!empty($can_edit_record) && in_array($ppmp->current_stage, [PPMP_STAGE_DRAFT, PPMP_STAGE_ENDUSER_SIGNED])): ?>
                    <!-- Upload Form -->
                    <form id="uploadForm" enctype="multipart/form-data" style="margin-bottom:16px;">
                        <input type="hidden" name="<?php echo $this->security->get_csrf_token_name(); ?>" value="<?php echo $this->security->get_csrf_hash(); ?>">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label style="font-size:12px;font-weight:700;">Attachment Type</label>
                                    <select class="form-control input-sm" name="source_type" id="attachmentSourceType">
                                        <option value="file">Upload File</option>
                                        <option value="link">External Link</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label style="font-size:12px;font-weight:700;">Document Version</label>
                                    <input type="text" class="form-control input-sm" name="document_version" id="documentVersionInput" placeholder="e.g. v1.0, Final, Rev 2" />
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label style="font-size:12px;font-weight:700;">Description</label>
                                    <input type="text" class="form-control input-sm" name="file_description" id="fileDescriptionInput" placeholder="Brief document description" />
                                </div>
                            </div>
                        </div>
                        <div id="attachmentFileWrap">
                            <label class="pm-upload-zone" id="uploadZone" style="position:relative;display:block;cursor:pointer;">
                                <i class="fa fa-cloud-upload"></i>
                                <p>Click or drag a file here to upload a supporting document</p>
                                <small style="display:block;margin-top:6px;color:#6c757d;">Allowed: <?php echo htmlspecialchars($allowed_extensions_text); ?></small>
                                <input type="file" name="attachment_file" id="attachmentFileInput" accept="<?php echo htmlspecialchars(implode(',', $allowed_extension_accept)); ?>" style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;" />
                            </label>
                        </div>
                        <div id="attachmentLinkWrap" style="display:none;">
                            <div class="form-group" style="margin-bottom:10px;">
                                <label style="font-size:12px;font-weight:700;">Hosted Document URL</label>
                                <input type="url" class="form-control input-sm" name="external_url" id="externalUrlInput" placeholder="https://drive.google.com/... or other file host URL" />
                            </div>
                            <button type="button" class="btn btn-info btn-sm" id="btnAddDocumentLink">
                                <i class="fa fa-link"></i> Add Document Link
                            </button>
                        </div>
                    </form>
                    <?php endif; ?>

                    <?php if (!empty($attachments)): ?>
                    <div class="pm-doc-count-label"><?php echo count($attachments); ?> DOCUMENT(S) ATTACHED</div>
                    <?php foreach ($attachments as $att):
                        $source_type = isset($att['source_type']) ? $att['source_type'] : 'file';
                        $ext = strtolower(pathinfo($att['original_name'], PATHINFO_EXTENSION));
                        $icon_class = '';
                        if ($source_type === 'link') $icon_class = 'img';
                        elseif (in_array($ext, ['pdf'])) $icon_class = 'pdf';
                        elseif (in_array($ext, ['xls','xlsx','csv'])) $icon_class = 'xls';
                        elseif (in_array($ext, ['jpg','jpeg','png','gif','bmp','webp'])) $icon_class = 'img';

                        $fa_icon = $source_type === 'link' ? 'fa-link' : 'fa-file-o';
                        if ($source_type !== 'link' && $ext === 'pdf') $fa_icon = 'fa-file-pdf-o';
                        elseif (in_array($ext, ['doc','docx'])) $fa_icon = 'fa-file-word-o';
                        elseif (in_array($ext, ['xls','xlsx'])) $fa_icon = 'fa-file-excel-o';
                        elseif (in_array($ext, ['jpg','jpeg','png','gif'])) $fa_icon = 'fa-file-image-o';

                        $file_url = $source_type === 'link' ? $att['external_url'] : site_url('uploads/procurement/' . $att['file_name']);
                    ?>
                    <div class="pm-doc-item">
                        <div class="pm-doc-icon <?php echo $icon_class; ?>"><i class="fa <?php echo $fa_icon; ?>"></i></div>
                        <div class="pm-doc-info">
                            <div class="pm-doc-name"><?php echo htmlspecialchars($att['original_name']); ?></div>
                            <div class="pm-doc-meta">
                                <i class="fa fa-user"></i> <?php echo $att['uploader_name']; ?> &bull;
                                <?php echo date('M j, Y h:i A', strtotime($att['created_at'])); ?>
                                <?php if (!empty($att['document_version'])): ?> &bull; Version <?php echo htmlspecialchars($att['document_version']); ?><?php endif; ?>
                                <?php if ($source_type !== 'link' && $att['file_size']): ?> &bull; <?php echo procurement_format_filesize($att['file_size'] * 1024); ?><?php endif; ?>
                            </div>
                            <?php if (!empty($att['description'])): ?>
                            <div style="font-size:12px;color:#55616d;margin-top:3px;"><?php echo htmlspecialchars($att['description']); ?></div>
                            <?php endif; ?>
                            <?php if ($source_type === 'link' && !empty($att['external_url'])): ?>
                            <div style="font-size:11px;color:#7b8794;margin-top:3px;word-break:break-all;"><?php echo htmlspecialchars($att['external_url']); ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="pm-doc-actions">
                            <button type="button" class="pm-btn-preview btn-preview-file"
                                    data-url="<?php echo $file_url; ?>"
                                    data-name="<?php echo htmlspecialchars($att['original_name']); ?>"
                                    data-ext="<?php echo $ext; ?>"
                                    data-source-type="<?php echo htmlspecialchars($source_type); ?>">
                                <i class="fa fa-eye"></i> View
                            </button>
                            <a href="<?php echo admin_url('procurement/ppmp/download_attachment/' . $att['id']); ?>" class="pm-btn-dl" title="<?php echo $source_type === 'link' ? 'Open Link' : 'Download'; ?>" target="_blank">
                                <i class="fa <?php echo $source_type === 'link' ? 'fa-external-link' : 'fa-download'; ?>"></i>
                            </a>
                            <?php if (!empty($can_edit_record) && $ppmp->current_stage == PPMP_STAGE_DRAFT): ?>
                            <button type="button" class="pm-btn-dl btn-delete-att" data-id="<?php echo $att['id']; ?>" title="Remove">
                                <i class="fa fa-trash text-danger"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <p style="text-align:center; color:#999; padding:16px 0;">No documents uploaded yet.</p>
                    <?php endif; ?>
                </div>
            </div>

        </div><!-- end col-md-8 -->

        <!-- ═══ RIGHT COLUMN — Sidebar ═══ -->
        <div class="col-md-4">

            <!-- Actions Card -->
            <div class="pm-sidebar-card">
                <div class="pm-sidebar-header"><i class="fa fa-bolt"></i> Actions</div>
                <div class="pm-sidebar-body">
                    <div class="pm-current-stage">CURRENT STAGE</div>
                    <div>
                        <span class="pm-stage-badge">Stage <?php echo $ppmp->current_stage; ?></span>
                        <span class="pm-stage-name"><?php echo procurement_get_stage_label($ppmp->current_stage); ?></span>
                    </div>

                    <?php if (!empty($attention_state['is_actionable'])): ?>
                    <div class="pm-action-notice" style="margin-top:10px; border-left-color:<?php echo !empty($attention_state['is_unread']) ? '#d9534f' : '#5bc0de'; ?>;">
                        <i class="fa <?php echo !empty($attention_state['is_unread']) ? 'fa-circle' : 'fa-check-circle'; ?>" style="color:<?php echo !empty($attention_state['is_unread']) ? '#d9534f' : '#5bc0de'; ?>;"></i>
                        <?php echo !empty($attention_state['is_unread']) ? 'This PPMP is currently marked as NEW for you.' : 'You have already opened this PPMP for the current approval stage.'; ?>
                        <div style="margin-top:8px;">
                            <?php if (!empty($attention_state['can_mark_unread'])): ?>
                            <button type="button" class="btn btn-default btn-xs btn-toggle-ppmp-attention" data-mode="unread">
                                <i class="fa fa-circle-o"></i> Mark as Unread
                            </button>
                            <?php elseif (!empty($attention_state['can_mark_read'])): ?>
                            <button type="button" class="btn btn-default btn-xs btn-toggle-ppmp-attention" data-mode="read">
                                <i class="fa fa-check-circle-o"></i> Mark as Read
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($can_act && !$is_completed): ?>
                    <!-- Action Form -->
                    <hr style="margin:12px 0;" />
                    <?php if ($is_bac_final): ?>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="font-size:12px; font-weight:600;">Final Mode of Procurement</label>
                        <select class="form-control input-sm" id="action_mode_id">
                            <option value="">— Keep Current —</option>
                            <?php foreach ($procurement_modes as $pm): ?>
                            <option value="<?php echo $pm['id']; ?>"><?php echo $pm['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>

                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="font-size:12px; font-weight:600;">Return To Stage <small class="text-muted">(if returning)</small></label>
                        <select class="form-control input-sm" id="action_return_stage">
                            <?php foreach ($return_stages as $rs_id => $rs_name): ?>
                            <option value="<?php echo $rs_id; ?>"><?php echo $rs_name; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="font-size:12px; font-weight:600;">Comment</label>
                        <textarea class="form-control input-sm" id="action_comment" rows="3" placeholder="Add your comments..."></textarea>
                    </div>

                    <div class="pm-action-bar">
                        <button class="btn btn-success btn-sm btn-block btn-do-action" data-action="approved">
                            <i class="fa fa-check"></i> Approve
                        </button>
                        <button class="btn btn-warning btn-sm btn-block btn-do-action" data-action="returned">
                            <i class="fa fa-undo"></i> Return
                        </button>
                        <button class="btn btn-danger btn-sm btn-block btn-do-action" data-action="rejected">
                            <i class="fa fa-times"></i> Reject
                        </button>
                    </div>

                    <?php elseif (!empty($can_edit_record) && $ppmp->current_stage == PPMP_STAGE_DRAFT): ?>
                    <hr style="margin:12px 0;" />
                    <button class="btn btn-success btn-sm btn-block" id="btnSignSubmit">
                        <i class="fa fa-check-circle"></i> Sign &amp; Submit
                    </button>

                    <?php elseif ($is_completed && !empty($can_create_pr)): ?>
                    <hr style="margin:12px 0;" />
                    <button class="btn btn-primary btn-sm btn-block" id="btnCreatePR">
                        <i class="fa fa-file-text-o"></i> Create Purchase Request
                    </button>

                    <?php elseif ($is_completed && !empty($pr_gate_state['is_fully_consumed'])): ?>
                    <hr style="margin:12px 0;" />
                    <button class="btn btn-default btn-sm btn-block" type="button" disabled="disabled" style="opacity:.88; cursor:not-allowed;">
                        <i class="fa fa-check-square-o"></i> Purchase Request Fully Allocated
                    </button>
                    <div class="pm-action-notice" style="margin-top:12px;border-left-color:#6b7280;">
                        <i class="fa fa-info-circle" style="color:#6b7280;"></i>
                        <?php echo htmlspecialchars($pr_gate_state['message'] ?: 'All PPMP item quantities have already been allocated across existing Purchase Requests.'); ?>
                    </div>

                    <?php elseif ($is_completed && empty($can_create_pr) && !empty($pr_gate_state['has_unresolved_items'])): ?>
                    <hr style="margin:12px 0;" />
                    <button class="btn btn-default btn-sm btn-block" type="button" disabled="disabled" style="opacity:.88; cursor:not-allowed;">
                        <i class="fa fa-lock"></i> Purchase Request Blocked
                    </button>
                    <div class="pm-action-notice" style="margin-top:12px;border-left-color:#d27b20;">
                        <i class="fa fa-warning" style="color:#d27b20;"></i>
                        <?php echo htmlspecialchars($pr_gate_state['message'] ?: 'Purchase Request creation is blocked until BAC resolves all Non-CSE items.'); ?>
                    </div>
                    <?php if (!empty($pr_gate_state['unresolved_count'])): ?>
                    <div class="text-muted" style="font-size:12px; margin-top:8px;">
                        <?php echo (int) $pr_gate_state['unresolved_count']; ?> Non-CSE item<?php echo (int) $pr_gate_state['unresolved_count'] === 1 ? ' still needs' : 's still need'; ?> BAC mapping or acceptance before PR creation can continue.
                    </div>
                    <?php endif; ?>

                    <?php elseif (!empty($can_skip) && !$is_completed): ?>
                    <hr style="margin:12px 0;" />
                    <div style="background:#fff8e1; border:1px solid #ffe082; border-radius:6px; padding:8px 10px; margin-bottom:10px; font-size:12px; color:#7c6c00;">
                        <i class="fa fa-info-circle"></i> As BAC Secretariat, you may skip <strong><?php echo procurement_get_stage_label($ppmp->current_stage); ?></strong> and advance the request to the next stage.
                    </div>
                    <div class="form-group" style="margin-bottom:10px;">
                        <label style="font-size:12px; font-weight:600;">Comment <small class="text-muted">(optional)</small></label>
                        <textarea class="form-control input-sm" id="action_comment" rows="2" placeholder="Reason for skipping..."></textarea>
                    </div>
                    <button class="btn btn-default btn-sm btn-block btn-do-action" data-action="skipped" style="border-color:#aaa; color:#555;">
                        <i class="fa fa-forward"></i> Skip This Step
                    </button>

                    <?php else: ?>
                    <div class="pm-action-notice">
                        <i class="fa fa-lock"></i>
                        No action available for
                        <span class="pm-badge pm-badge-review" style="font-size:10px;"><?php echo procurement_get_stage_label($ppmp->current_stage); ?></span>
                        at your current role.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Activity & Comments -->
            <div class="pm-sidebar-card">
                <div class="pm-sidebar-header">
                    <span><i class="fa fa-comments"></i> Activity &amp; Comments</span>
                    <span class="badge-count"><?php echo count($comments) + count($approval_history); ?></span>
                </div>
                <div style="max-height:420px; overflow-y:auto;">
                    <!-- Add comment -->
                    <div style="padding:10px 14px; border-bottom:1px solid #e9ecef;">
                        <div class="input-group input-group-sm">
                            <input type="text" class="form-control" id="newCommentInput" placeholder="Write a comment..." />
                            <span class="input-group-btn">
                                <button class="btn btn-default" id="btnPostComment"><i class="fa fa-send"></i></button>
                            </span>
                        </div>
                    </div>

                    <?php
                    // Merge comments, approvals, and attachments into one timeline sorted by date desc.
                    $timeline = [];
                    foreach ($comments as $c) {
                        if ($c['action_type'] !== 'comment') {
                            continue;
                        }

                        $timeline[] = [
                            'type'    => 'comment',
                            'who'     => $c['staff_name'],
                            'office'  => _get_staff_office_name((int) ($c['staff_id'] ?? 0)),
                            'when'    => $c['created_at'],
                            'text'    => $c['comment'],
                            'stage'   => $c['stage_id'],
                            'label'   => 'Comment Added',
                        ];
                    }
                    foreach ($approval_history as $approval) {
                        $action = in_array($approval['action'], ['approved', 'returned', 'rejected', 'skipped'], true)
                            ? $approval['action']
                            : 'comment';

                        $detail = '';
                        if ($action === 'approved') {
                            $detail = !empty($approval['mode_name'])
                                ? 'Mode of Procurement: ' . $approval['mode_name']
                                : 'Request moved forward in the approval flow.';
                        } elseif ($action === 'returned') {
                            $detail = !empty($approval['return_to_stage'])
                                ? 'Returned to ' . procurement_get_stage_label($approval['return_to_stage']) . '.'
                                : 'Returned for revision.';
                        } elseif ($action === 'rejected') {
                            $detail = 'Request was rejected at this approval stage.';
                        } elseif ($action === 'skipped') {
                            $detail = 'This step was skipped by the BAC Secretariat. The request was advanced to the next stage.';
                        }

                        $timeline[] = [
                            'type'    => 'approval',
                            'who'     => !empty($approval['acted_by_name']) ? $approval['acted_by_name'] : $approval['staff_name'],
                            'office'  => _get_staff_office_name((int) ($approval['staff_id'] ?? 0)),
                            'when'    => $approval['created_at'],
                            'text'    => $approval['comment'],
                            'stage'   => $approval['stage_id'],
                            'action'  => $action,
                            'label'   => ucfirst($approval['action']),
                            'detail'  => $detail,
                            'on_behalf_note' => !empty($approval['acted_by_name']) && !empty($approval['on_behalf_of_name']) && (int) ($approval['acted_by_staff_id'] ?? 0) !== (int) ($approval['on_behalf_of_staff_id'] ?? 0)
                                ? ('Performed on behalf of ' . $approval['on_behalf_of_name'])
                                : '',
                        ];
                    }
                    foreach ($attachments as $att) {
                        $timeline[] = [
                            'type'   => 'attachment',
                            'who'    => $att['uploader_name'],
                            'office' => _get_staff_office_name((int) ($att['uploaded_by'] ?? 0)),
                            'when'   => $att['created_at'],
                            'text'   => $att['original_name'],
                            'size'   => $att['file_size'],
                            'label'  => 'Document Attached',
                        ];
                    }
                    usort($timeline, function($a, $b){ return strtotime($b['when']) - strtotime($a['when']); });
                    ?>

                    <?php if (!empty($timeline)): ?>
                    <?php foreach ($timeline as $t): ?>
                    <?php
                        $timeline_class = 'is-comment';
                        $timeline_icon  = 'fa-commenting';
                        $timeline_tag_class = 'pm-timeline-tag-comment';

                        if ($t['type'] === 'attachment') {
                            $timeline_class = 'is-attachment';
                            $timeline_icon = 'fa-paperclip';
                            $timeline_tag_class = 'pm-timeline-tag-attachment';
                        } elseif ($t['type'] === 'approval') {
                            if ($t['action'] === 'approved') {
                                $timeline_class = 'is-approved';
                                $timeline_icon = 'fa-check';
                                $timeline_tag_class = 'pm-timeline-tag-approved';
                            } elseif ($t['action'] === 'returned') {
                                $timeline_class = 'is-returned';
                                $timeline_icon = 'fa-undo';
                                $timeline_tag_class = 'pm-timeline-tag-returned';
                            } elseif ($t['action'] === 'rejected') {
                                $timeline_class = 'is-rejected';
                                $timeline_icon = 'fa-times';
                                $timeline_tag_class = 'pm-timeline-tag-rejected';
                            } elseif ($t['action'] === 'skipped') {
                                $timeline_class = 'is-skipped';
                                $timeline_icon = 'fa-forward';
                                $timeline_tag_class = 'pm-timeline-tag-skipped';
                            }
                        }
                    ?>
                    <div class="pm-timeline-item <?php echo $timeline_class; ?>">
                        <div class="pm-timeline-dot <?php echo $timeline_class; ?>"><i class="fa <?php echo $timeline_icon; ?>"></i></div>
                        <div class="pm-timeline-content">
                            <div class="pm-timeline-who">
                                <?php echo $t['who']; ?>
                                <?php if (!empty($t['office'])): ?>
                                    <div style="font-size:12px; font-weight:400; color:#7a7a7a; margin-top:2px;">
                                        <?php echo htmlspecialchars($t['office']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (isset($t['stage'])): ?>
                                    <span style="font-weight:400; color:#999;"> &bull; Stage <?php echo $t['stage']; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="pm-timeline-when"><?php echo date('M j, Y h:i A', strtotime($t['when'])); ?></div>
                            <?php if (!empty($t['on_behalf_note'])): ?>
                            <div style="font-size:11px; color:#8a5a00; margin-top:4px;"><?php echo htmlspecialchars($t['on_behalf_note']); ?></div>
                            <?php endif; ?>

                            <?php if ($t['type'] === 'attachment'): ?>
                            <div class="pm-timeline-callout">
                                <div class="pm-timeline-callout-title">
                                    <span class="pm-timeline-tag <?php echo $timeline_tag_class; ?>"><?php echo htmlspecialchars($t['label']); ?></span>
                                </div>
                                Uploaded document: <strong><?php echo htmlspecialchars($t['text']); ?></strong>
                                <?php if ($t['size']): ?>(<?php echo procurement_format_filesize($t['size'] * 1024); ?>)<?php endif; ?>
                            </div>
                            <?php elseif ($t['type'] === 'approval'): ?>
                            <div class="pm-timeline-callout">
                                <div class="pm-timeline-callout-title">
                                    <span class="pm-timeline-tag <?php echo $timeline_tag_class; ?>"><?php echo htmlspecialchars($t['label']); ?></span>
                                    <?php if (!empty($t['detail'])): ?>
                                    <span class="pm-timeline-callout-detail"><?php echo htmlspecialchars($t['detail']); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="pm-timeline-text">
                                    <?php echo $t['text'] !== '' ? nl2br(htmlspecialchars($t['text'])) : '<span class="text-muted">No remarks provided.</span>'; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="pm-timeline-callout">
                                <div class="pm-timeline-callout-title">
                                    <span class="pm-timeline-tag <?php echo $timeline_tag_class; ?>"><?php echo htmlspecialchars($t['label']); ?></span>
                                </div>
                                <div class="pm-timeline-text"><?php echo nl2br(htmlspecialchars($t['text'])); ?></div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div style="padding:20px; text-align:center; color:#999; font-size:13px;">
                        No activity yet.
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($attention_notification_log)): ?>
            <div class="pm-sidebar-card">
                <div class="pm-sidebar-header" style="cursor:pointer;" data-toggle="collapse" data-target="#ppmpAttentionNotifications">
                    <span><i class="fa fa-bell"></i> Recent Attention Notifications</span>
                    <span class="badge-count"><?php echo count($attention_notification_log); ?></span>
                </div>
                <div id="ppmpAttentionNotifications" class="collapse in">
                    <div class="pm-sidebar-body" style="max-height:280px; overflow-y:auto;">
                        <div class="text-muted" style="font-size:12px; margin-bottom:10px;">
                            These are the latest bell notifications sent for this PPMP as it moved between workflow stages.
                        </div>
                        <div class="table-responsive">
                            <table class="table table-condensed" style="margin-bottom:0;">
                                <thead>
                                    <tr>
                                        <th>User</th>
                                        <th>Message</th>
                                        <th>When</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($attention_notification_log as $entry): ?>
                                    <tr>
                                        <td>
                                            <?php echo htmlspecialchars($entry['target_name'] ?: 'Unknown User'); ?>
                                            <?php if (!empty($entry['is_unread'])): ?>
                                            <br><span class="label label-danger">Unread</span>
                                            <?php else: ?>
                                            <br><span class="label label-default">Read</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php echo htmlspecialchars($entry['message'] ?: 'Notification sent.'); ?>
                                            <?php if (!empty($entry['stage_label'])): ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($entry['stage_label']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo date('M d, Y h:i A', strtotime($entry['date'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- end col-md-4 -->

    </div><!-- end row -->

    <div class="pm-panel" style="margin-top:20px;">
        <div class="pm-panel-header"><i class="fa fa-pencil-square-o"></i> Signatories</div>
        <div class="pm-panel-body">
            <div class="pm-signatories" style="margin-top:0;">
                <div class="pm-sig-row">
                    <?php foreach ($signatory_cards as $card): ?>
                    <?php if (!empty($card['hidden'])) { continue; } ?>
                    <div class="pm-sig-box <?php echo $card['signed'] ? 'signed' : 'pending'; ?>">
                        <?php if ($card['signed']): ?>
                        <div class="pm-sig-status"><i class="fa fa-check"></i> Signed</div>
                        <?php endif; ?>
                        <?php if ($card['signed'] && !empty($card['staff_id'])): ?>
                        <div class="pm-sig-image" style="min-height:50px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:2px;">
                            <img src="<?php echo admin_url('procurement_request/purchase_request/signature/' . (int) $card['staff_id']); ?>"
                                 alt="Signature"
                                 style="max-height:52px;max-width:130px;object-fit:contain;"
                                 onerror="this.style.display='none';this.parentNode.innerHTML='<div class=\'pm-sig-line\'></div>';">
                        </div>
                        <?php else: ?>
                        <div class="pm-sig-line"></div>
                        <?php endif; ?>
                        <div class="pm-sig-name"><?php echo htmlspecialchars($card['name']); ?></div>
                        <div class="pm-sig-role"><?php echo htmlspecialchars($card['role']); ?></div>
                        <div class="pm-sig-dept"><?php echo htmlspecialchars($card['dept']); ?></div>
                        <?php if (!empty($card['note'])): ?>
                        <div class="pm-sig-dept" style="font-style:italic;"><?php echo htmlspecialchars($card['note']); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($card['signed_at'])): ?>
                        <div class="pm-sig-date">Signed <?php echo date('M j, Y h:i A', strtotime($card['signed_at'])); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

<div class="modal fade" id="ppmpFlowModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:980px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-random"></i> Procurement Approval Flow</h4>
            </div>
            <div class="modal-body" style="background:#f7faf5;" id="ppmpFlowModalBody">
                <div id="ppmpFlowLoader" style="text-align:center;padding:40px 20px;">
                    <i class="fa fa-spinner fa-spin fa-2x" style="color:#3d6b2e;"></i>
                    <div style="margin-top:12px;color:#555;">Loading approval flow...</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="itemAuditLogModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:920px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-history"></i> Item Audit Log</h4>
            </div>
            <div class="modal-body" style="max-height:70vh; overflow-y:auto; background:#f7faf5;">
                <div class="pm-action-notice" style="margin-top:0; margin-bottom:16px; border-left-color:#3d6b2e;">
                    <i class="fa fa-tag" style="color:#3d6b2e;"></i>
                    <span id="itemAuditLogLabel">PPMP Item</span>
                </div>
                <div id="itemAuditLogEntries"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="itemReviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:960px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> BAC Non-CSE Item Review</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="review_item_id" value="" />
                <div class="panel panel-default" style="margin-bottom:18px;">
                    <div class="panel-heading" style="font-weight:700;">Original Requestor Entry</div>
                    <div class="panel-body" style="font-size:12px; line-height:1.6;">
                        <div><strong>Product Name:</strong> <span id="original_review_product_name">--</span></div>
                        <div><strong>Variant:</strong> <span id="original_review_product_variant">--</span></div>
                        <div><strong>Description:</strong> <span id="original_review_product_description">--</span></div>
                        <div><strong>Qty / Unit:</strong> <span id="original_review_quantity">--</span> / <span id="original_review_unit">--</span></div>
                        <div><strong>Unit Price:</strong> <span id="original_review_unit_price">--</span></div>
                        <div><strong>Source Link:</strong> <span id="original_review_source_link">--</span></div>
                        <div><strong>Remarks:</strong> <span id="original_review_remarks">--</span></div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6"><div class="form-group"><label>Product Name</label><input type="text" class="form-control" id="review_product_name"></div></div>
                    <div class="col-md-6"><div class="form-group"><label>Item Code / Variant</label><input type="text" class="form-control" id="review_product_variant"></div></div>
                </div>
                <div class="row">
                    <div class="col-md-8"><div class="form-group"><label>Description</label><textarea class="form-control" id="review_product_description" rows="3"></textarea></div></div>
                    <div class="col-md-2"><div class="form-group"><label>Qty</label><input type="number" class="form-control" id="review_quantity" min="1"></div></div>
                    <div class="col-md-2"><div class="form-group"><label>Unit</label><input type="text" class="form-control" id="review_unit"></div></div>
                </div>
                <div class="row">
                    <div class="col-md-4"><div class="form-group"><label>Unit Price</label><input type="number" class="form-control" id="review_unit_price" step="0.01" min="0"></div></div>
                    <div class="col-md-8"><div class="form-group"><label>Source Link</label><input type="url" class="form-control" id="review_source_link"></div></div>
                </div>
                <div class="form-group">
                    <label>Remarks</label>
                    <textarea class="form-control" id="review_remarks" rows="2"></textarea>
                </div>
                <div class="form-group">
                    <label>Resolution</label>
                    <select class="form-control" id="review_resolution_type">
                        <option value="pending_review">Save as pending review</option>
                        <option value="mapped_to_catalog">Map to existing Non-CSE catalog item</option>
                        <option value="accepted_as_new_catalog_item">Accept and add as new Non-CSE catalog item</option>
                    </select>
                </div>
                <div class="form-group" id="reviewCatalogPicker" style="display:none;">
                    <label>Search Existing Non-CSE Item</label>
                    <input type="text" class="form-control" id="review_catalog_search" placeholder="Type a product name to search the Non-CSE catalog">
                    <input type="hidden" id="review_matched_catalog_item_id" value="">
                    <div class="text-muted" id="review_catalog_selected_label" style="font-size:12px; margin-top:6px; display:none;"></div>
                    <div class="list-group" id="review_catalog_results" style="margin-top:10px;max-height:180px;overflow-y:auto;display:none;"></div>
                </div>
                <div class="form-group">
                    <label>Review Notes</label>
                    <textarea class="form-control" id="review_notes" rows="2" placeholder="Describe BAC corrections or acceptance notes."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btnSaveItemReview"><i class="fa fa-save"></i> Save Review</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══ Preview Modal ═══ -->
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:1280px;">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-eye"></i> <span id="previewFileName">Document Preview</span></h4>
            </div>
            <div class="modal-body" style="padding:0;background:#eef3ea;">
                <div class="pm-preview-area" id="previewArea" style="min-height:72vh;display:flex;align-items:center;justify-content:center;background:#f8faf7;">
                    <!-- Content injected by JS -->
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="previewDownloadBtn" class="btn btn-success" target="_blank"><i class="fa fa-download"></i> Download</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php init_tail(); ?>
<script>
var ppmpId = <?php echo $ppmp->id; ?>;
var admin_url = '<?php echo admin_url(); ?>';
var attachmentZoneDefault = 'Click or drag a file here to upload a supporting document';
var currentUserHasSignature = <?php echo (!empty($current_user_has_signature)) ? 'true' : 'false'; ?>;
var signatureUploadUrl = '<?php echo admin_url('staff/edit_profile'); ?>#staff-signature';
var hasUnresolvedItems = <?php echo !empty($review_summary['has_unresolved_items']) ? 'true' : 'false'; ?>;
var itemReviewHighlightId = <?php echo (int) $highlight_item_review_id; ?>;

$(function(){

    if (itemReviewHighlightId > 0) {
        var $highlightRow = $('#ppmp-item-row-' + itemReviewHighlightId);
        if ($highlightRow.length) {
            $('html, body').animate({
                scrollTop: Math.max($highlightRow.offset().top - 180, 0)
            }, 450);
            setTimeout(function(){
                $highlightRow.addClass('is-item-review-flash');
            }, 180);
        }
    }

    function resetAttachmentArea(){
        $('#uploadZone p').text(attachmentZoneDefault);
    }

    function validateAttachmentMeta(){
        return true;
    }

    $('#attachmentSourceType').on('change', function(){
        var type = $(this).val();
        $('#attachmentFileWrap').toggle(type === 'file');
        $('#attachmentLinkWrap').toggle(type === 'link');
    });

    // ─── Preview Modal ───────────────────────────────────
    $(document).on('click', '.btn-preview-file', function(){
        var url  = $(this).data('url');
        var name = $(this).data('name');
        var ext  = $(this).data('ext').toLowerCase();
        var sourceType = $(this).data('source-type') || 'file';

        $('#previewFileName').text(name);
        $('#previewDownloadBtn').attr('href', url);
        $('#previewDownloadBtn').html(sourceType === 'link' ? '<i class="fa fa-external-link"></i> Open Link' : '<i class="fa fa-download"></i> Download');

        var html = '';
        if (sourceType === 'link') {
            html = '<iframe src="' + url + '" frameborder="0" style="width:100%;height:72vh;background:#fff;"></iframe>';
        } else if (['jpg','jpeg','png','gif','webp','bmp','svg'].indexOf(ext) > -1) {
            html = '<img src="' + url + '" alt="' + name + '" />';
        } else if (ext === 'pdf') {
            html = '<iframe src="' + url + '" frameborder="0"></iframe>';
        } else {
            html = '<div class="pm-preview-nopreview">' +
                   '<i class="fa fa-file-o"></i>' +
                   '<p><strong>' + name + '</strong></p>' +
                   '<p>Preview not available for this file type.<br/>Click Download to save the file.</p>' +
                   '</div>';
        }

        $('#previewArea').html(html);
        $('#previewModal').modal('show');
    });

    // ─── File Upload ─────────────────────────────────────
    var $zone = $('#uploadZone');
    var $fileInput = $('#attachmentFileInput');

    if ($zone.length) {
        $zone.on('dragover', function(e){ e.preventDefault(); $(this).addClass('dragover'); });
        $zone.on('dragleave drop', function(){ $(this).removeClass('dragover'); });
        $zone.on('drop', function(e){
            if (!validateAttachmentMeta()) return;
            e.preventDefault();
            var files = e.originalEvent.dataTransfer.files;
            if (files.length) { $fileInput[0].files = files; doUpload(); }
        });

        $fileInput.on('click', function(e){
            if (!validateAttachmentMeta()) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
        $fileInput.on('change', function(){
            if (!validateAttachmentMeta()) return;
            if (this.files.length) doUpload();
        });
    }

    function doUpload(){
        var formData = new FormData($('#uploadForm')[0]);
        $zone.find('p').text('Uploading...');
        $.ajax({
            url: admin_url + 'procurement/ppmp/upload_attachment/' + ppmpId,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response){
                var res = JSON.parse(response);
                if (res.success) {
                    alert_float('success', res.message);
                    location.reload();
                } else {
                    alert_float('danger', res.message);
                    resetAttachmentArea();
                }
            },
            error: function(){
                alert_float('danger', 'Upload failed.');
                resetAttachmentArea();
            }
        });
    }

    $('#btnAddDocumentLink').on('click', function(){
        if (!validateAttachmentMeta()) return;
        if (!$('#externalUrlInput').val().trim()) {
            alert_float('warning', 'Hosted document URL is required.');
            return;
        }

        $.post(admin_url + 'procurement/ppmp/upload_attachment/' + ppmpId, $('#uploadForm').serialize(), function(response){
            var res = JSON.parse(response);
            if (res.success) {
                alert_float('success', res.message);
                location.reload();
            } else {
                alert_float('danger', res.message);
            }
        });
    });

    // ─── Delete Attachment ────────────────────────────────
    $(document).on('click', '.btn-delete-att', function(){
        if (!confirm('Remove this attachment?')) return;
        var id = $(this).data('id');
        $.post(admin_url + 'procurement/ppmp/delete_attachment/' + id, {ppmp_id: ppmpId}, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    // ─── Missing-signature guard ─────────────────────────
    function checkSignatureBeforeAction(callback) {
        if (currentUserHasSignature) { callback(); return; }
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Signature Not Uploaded',
                html: 'Your signature image has not been uploaded yet.<br>Please upload it in your profile before signing.<br><br>' +
                      '<a href="' + signatureUploadUrl + '" class="btn btn-primary btn-sm" target="_blank">' +
                      '<i class="fa fa-upload"></i> Upload Signature in Profile</a>',
                icon: 'warning',
                confirmButtonText: 'OK'
            });
        } else {
            var go = confirm('Your signature image has not been uploaded yet.\n\nClick OK to go to your profile and upload it, or Cancel to abort.');
            if (go) { window.open(signatureUploadUrl, '_blank'); }
        }
    }

    // ─── Approval Actions ────────────────────────────────
    $(document).on('click', '.btn-do-action', function(){
        var action  = $(this).data('action');
        var comment = $('#action_comment').val();
        var payload = {
            action: action,
            comment: comment,
            return_to_stage: $('#action_return_stage').val(),
            mode_of_procurement_id: $('#action_mode_id').val() || '',
            confirm_unresolved_items: ''
        };

        if ((action === 'returned' || action === 'rejected') && !comment.trim()) {
            alert_float('warning', 'Comment is required when returning or rejecting.');
            return;
        }

        if (action === 'approved') {
            checkSignatureBeforeAction(function(){
                if (hasUnresolvedItems) {
                    if (!confirm('Some Non-CSE items are still unresolved. BAC may continue, but Purchase Request creation will remain blocked until the items are mapped or accepted. Continue approving this stage?')) return;
                    payload.confirm_unresolved_items = '1';
                }
                if (!confirm('Are you sure you want to APPROVE this PPMP?')) return;
                $.post(admin_url + 'procurement/ppmp/process_action/' + ppmpId, payload, function(response){
                    var res = JSON.parse(response);
                    if (res.success) { alert_float('success', res.message); location.reload(); }
                    else if (res.requires_confirmation) {
                        if (confirm(res.message + '\n\nContinue?')) {
                            payload.confirm_unresolved_items = '1';
                            $.post(admin_url + 'procurement/ppmp/process_action/' + ppmpId, payload, function(secondResponse){
                                var secondRes = JSON.parse(secondResponse);
                                if (secondRes.success) { alert_float('success', secondRes.message); location.reload(); }
                                else { alert_float('danger', secondRes.message); }
                            });
                        }
                    } else { alert_float('danger', res.message); }
                });
            });
        } else {
            if (!confirm('Are you sure you want to ' + action.toUpperCase() + ' this PPMP?')) return;
            $.post(admin_url + 'procurement/ppmp/process_action/' + ppmpId, payload, function(response){
                var res = JSON.parse(response);
                if (res.success) { alert_float('success', res.message); location.reload(); }
                else { alert_float('danger', res.message); }
            });
        }
    });

    // ─── Sign & Submit ───────────────────────────────────
    $('#btnSignSubmit').on('click', function(){
        checkSignatureBeforeAction(function(){
            if (!confirm('Sign and submit this PPMP? This cannot be undone.')) return;
            $.post(admin_url + 'procurement/ppmp/sign_submit/' + ppmpId, {}, function(response){
                var res = JSON.parse(response);
                if (res.success) { alert_float('success', res.message); location.reload(); }
                else { alert_float('danger', res.message); }
            });
        });
    });

    // ─── Post Comment ────────────────────────────────────
    $('#btnPostComment').on('click', function(){
        var comment = $('#newCommentInput').val().trim();
        if (!comment) return;
        $.post(admin_url + 'procurement/ppmp/add_comment/' + ppmpId, { comment: comment }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });
    $('#newCommentInput').on('keypress', function(e){ if (e.which === 13) $('#btnPostComment').click(); });

    // ─── Create PR ───────────────────────────────────────
    $('#btnCreatePR').on('click', function(){
        window.location.href = admin_url + 'procurement_request/purchase_request/create/' + ppmpId;
    });

    var flowModalLoaded = false;
    $('#btnOpenFlowModal').on('click', function(){
        $('#ppmpFlowModal').modal('show');
        if (flowModalLoaded) return;
        $.ajax({
            url: admin_url + 'procurement/ppmp/approval_flow_data/' + ppmpId,
            type: 'GET',
            dataType: 'json',
            success: function(data) {
                if (!data.success) {
                    $('#ppmpFlowModalBody').html('<div class="text-danger text-center" style="padding:32px;">Failed to load approval flow data.</div>');
                    return;
                }
                flowModalLoaded = true;
                var html = '';
                html += '<div class="pm-tracker-status-pill pm-tracker-status-review" style="display:inline-flex;margin-bottom:16px;">';
                html += 'Current Step: ' + $('<span>').text(data.current_stage_label).html();
                html += '</div>';
                if (data.has_unresolved_items) {
                    html += '<div class="pm-action-notice" style="margin-bottom:16px; border-left-color:#d27b20;">';
                    html += '<i class="fa fa-lock" style="color:#d27b20;"></i> ';
                    var itemWord = data.unresolved_count === 1 ? ' remains' : 's remain';
                    html += 'Purchase Request creation is still blocked because ' + data.unresolved_count + ' Non-CSE item' + itemWord + ' unresolved at BAC review.';
                    html += '</div>';
                }
                $.each(data.steps, function(_, step) {
                    var stateLabel = step.state.charAt(0).toUpperCase() + step.state.slice(1).replace(/_/g, ' ');
                    html += '<div class="pm-tracker-step pm-tracker-step-' + step.state + '" style="margin-bottom:12px;">';
                    html += '<div class="pm-tracker-step-body">';
                    html += '<div class="pm-tracker-step-top">';
                    html += '<div>';
                    html += '<div class="pm-tracker-step-title">' + $('<span>').text(step.title).html() + '</div>';
                    html += '<div class="pm-tracker-step-desc" style="font-size:12px;color:#5f6368;">';
                    html += $('<span>').text(step.role_label).html();
                    html += '<br><strong>' + $('<span>').text(step.actor).html() + '</strong>';
                    html += '</div>';
                    html += '</div>';
                    html += '<span class="pm-tracker-step-badge state-' + step.state + '">' + stateLabel + '</span>';
                    html += '</div>';
                    html += '</div>';
                    html += '</div>';
                });
                $('#ppmpFlowModalBody').html(html);
            },
            error: function() {
                $('#ppmpFlowModalBody').html('<div class="text-danger text-center" style="padding:32px;">Failed to load approval flow data.</div>');
            }
        });
    });

    $(document).on('click', '.btn-open-item-audit-log', function(){
        var itemLabel = $(this).data('item-label') || 'PPMP Item';
        var reviewLogs = $(this).attr('data-review-logs') || '[]';
        var entries = [];

        try {
            entries = JSON.parse(reviewLogs);
        } catch (error) {
            entries = [];
        }

        $('#itemAuditLogLabel').text(itemLabel);

        if (!entries.length) {
            $('#itemAuditLogEntries').html(
                '<div class="text-muted" style="text-align:center; padding:24px 12px;">No audit log entries recorded for this item yet.</div>'
            );
            $('#itemAuditLogModal').modal('show');
            return;
        }

        var html = '';
        $.each(entries, function(_, entry){
            var action = entry.action_label || entry.action || 'Activity';
            var actor = entry.staff_name || 'System';
            var when = entry.created_at_label || entry.created_at || '';
            var remarks = entry.message || entry.notes || entry.review_notes || entry.comment || '';

            html += '<div class="panel panel-default" style="margin-bottom:12px;">';
            html += '<div class="panel-body" style="padding:14px 16px;">';
            html += '<div style="display:flex; justify-content:space-between; gap:12px; flex-wrap:wrap; margin-bottom:6px;">';
            html += '<div style="font-weight:700; color:#2d4a22;">' + $('<div>').text(action).html() + '</div>';
            html += '<div style="font-size:12px; color:#6c757d;">' + $('<div>').text(when).html() + '</div>';
            html += '</div>';
            html += '<div style="font-size:13px; color:#343a40; margin-bottom:4px;"><strong>Actor:</strong> ' + $('<div>').text(actor).html() + '</div>';
            if (remarks) {
                html += '<div style="font-size:13px; color:#55616d; line-height:1.6;">' + $('<div>').text(remarks).html().replace(/\\n/g, '<br>') + '</div>';
            } else {
                html += '<div class="text-muted" style="font-size:12px;">No additional details provided.</div>';
            }
            html += '</div></div>';
        });

        $('#itemAuditLogEntries').html(html);
        $('#itemAuditLogModal').modal('show');
    });

    $('#review_resolution_type').on('change', function(){
        var isMapping = $(this).val() === 'mapped_to_catalog';
        $('#reviewCatalogPicker').toggle(isMapping);
        if (!isMapping) {
            $('#review_catalog_results').hide().empty();
            $('#review_catalog_search').val('');
            $('#review_matched_catalog_item_id').val('');
            $('#review_catalog_selected_label').hide().text('');
        }
    });

    $(document).on('click', '.btn-open-item-review', function(){
        $('#review_item_id').val($(this).data('item-id'));
        $('#original_review_product_name').text($(this).data('original-product-name') || '--');
        $('#original_review_product_variant').text($(this).data('original-product-variant') || '--');
        $('#original_review_product_description').text($(this).data('original-product-description') || '--');
        $('#original_review_quantity').text($(this).data('original-quantity') || '--');
        $('#original_review_unit').text($(this).data('original-unit') || '--');
        $('#original_review_unit_price').text($(this).data('original-unit-price') || '--');
        $('#original_review_source_link').text($(this).data('original-source-link') || '--');
        $('#original_review_remarks').text($(this).data('original-remarks') || '--');
        $('#review_product_name').val($(this).data('product-name'));
        $('#review_product_variant').val($(this).data('product-variant'));
        $('#review_product_description').val($(this).data('product-description'));
        $('#review_quantity').val($(this).data('quantity'));
        $('#review_unit').val($(this).data('unit'));
        $('#review_unit_price').val($(this).data('unit-price'));
        $('#review_source_link').val($(this).data('source-link'));
        $('#review_remarks').val($(this).data('remarks'));
        $('#review_notes').val($(this).data('review-notes'));
        $('#review_resolution_type').val($(this).data('review-resolution') || 'pending_review').trigger('change');
        $('#review_matched_catalog_item_id').val($(this).data('review-catalog-item-id') || '');
        $('#review_catalog_results').hide().empty();
        $('#review_catalog_search').val('');
        if ($(this).data('review-catalog-item-id')) {
            $('#review_catalog_selected_label')
                .show()
                .text('Selected catalog item ID: ' + $(this).data('review-catalog-item-id'));
        } else {
            $('#review_catalog_selected_label').hide().text('');
        }
        $('#itemReviewModal').modal('show');
    });

    var reviewSearchTimer = null;
    $('#review_catalog_search').on('input', function(){
        var term = $(this).val();
        clearTimeout(reviewSearchTimer);
        if (!term || term.length < 2) {
            $('#review_catalog_results').hide().empty();
            return;
        }
        reviewSearchTimer = setTimeout(function(){
            $.get(admin_url + 'procurement/ppmp/get_supplemental_item_suggestions', {term: term}, function(response){
                var res = typeof response === 'string' ? JSON.parse(response) : response;
                var html = '';
                $.each(res.items || [], function(_, item){
                    if (!item.catalog_reference || item.catalog_reference.indexOf('non_cse:') !== 0) {
                        return;
                    }
                    html += '<a href="#" class="list-group-item review-catalog-option" data-id="' + (item.catalog_reference || '').replace('non_cse:', '') + '" data-label="' + $('<div>').text(item.product_name + ' | ' + (item.product_variant || '')).html() + '">' +
                        '<strong>' + $('<div>').text(item.product_name || '').html() + '</strong><br><small>' + $('<div>').text((item.product_variant || '') + ' | ' + (item.unit || '') + ' | PHP ' + parseFloat(item.unit_price || 0).toFixed(2)).html() + '</small></a>';
                });
                $('#review_catalog_results').html(html).toggle(html !== '');
            });
        }, 220);
    });

    $(document).on('click', '.review-catalog-option', function(e){
        e.preventDefault();
        $('#review_matched_catalog_item_id').val($(this).data('id'));
        $('#review_catalog_search').val($(this).text().trim());
        $('#review_catalog_selected_label').show().text('Selected catalog item: ' + $(this).text().trim());
        $('#review_catalog_results').hide().empty();
    });

    function updateSelectedReviewCount() {
        var selected = $('.review-item-selector:checked').length;
        var total = $('.review-item-selector').length;
        $('#selectedReviewCount').text(selected + ' item' + (selected === 1 ? '' : 's') + ' selected');
        $('#toggleAllReviewItems').prop('checked', total > 0 && selected === total);
        $('#btnAcceptSelectedItems, #btnSetSelectedForReview').prop('disabled', selected === 0);
    }

    function submitBulkReviewAction(action, itemIds, triggerButton) {
        if (!itemIds.length) {
            alert_float('warning', 'Select at least one PPMP item first.');
            return;
        }

        var confirmMessage = action === 'accept'
            ? 'Are you sure you want to accept the selected PPMP item' + (itemIds.length === 1 ? '' : 's') + '?'
            : 'Are you sure you want to move the selected PPMP item' + (itemIds.length === 1 ? '' : 's') + ' back to For Review?';
        if (!confirm(confirmMessage)) {
            return;
        }

        var $button = triggerButton ? $(triggerButton) : $();
        var originalLabel = $button.length ? $button.html() : '';
        if ($button.length) {
            $button.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Processing...');
        }

        $.ajax({
            url: admin_url + 'procurement/ppmp/item_review_action',
            type: 'POST',
            dataType: 'json',
            traditional: true,
            data: {
                ppmp_id: ppmpId,
                action: action,
                'item_ids[]': itemIds
            }
        }).done(function(res){
            if (res && res.success) {
                alert_float('success', res.message || 'BAC item action completed.');
                location.reload();
            } else {
                alert_float('danger', (res && res.message) ? res.message : 'Unable to process the BAC item action.');
            }
        }).fail(function(xhr){
            var message = 'Unable to process the BAC item action.';
            if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            }
            alert_float('danger', message);
        }).always(function(){
            if ($button.length) {
                $button.prop('disabled', false).html(originalLabel);
            }
        });
    }

    $('#toggleAllReviewItems').on('change', function(){
        $('.review-item-selector').prop('checked', $(this).is(':checked'));
        updateSelectedReviewCount();
    });

    $('#btnSelectPendingItems').on('click', function(){
        $('.review-item-selector').each(function(){
            $(this).prop('checked', ($(this).data('review-status') || 'pending') !== 'resolved');
        });
        updateSelectedReviewCount();
    });

    $('#btnSelectAcceptedItems').on('click', function(){
        $('.review-item-selector').each(function(){
            $(this).prop('checked', ($(this).data('review-status') || '') === 'resolved');
        });
        updateSelectedReviewCount();
    });

    $(document).on('change', '.review-item-selector', function(){
        updateSelectedReviewCount();
    });

    updateSelectedReviewCount();

    $('#btnAcceptSelectedItems').on('click', function(){
        var itemIds = $('.review-item-selector:checked').map(function(){ return $(this).val(); }).get();
        submitBulkReviewAction('accept', itemIds, this);
    });

    $('#btnSetSelectedForReview').on('click', function(){
        var itemIds = $('.review-item-selector:checked').map(function(){ return $(this).val(); }).get();
        submitBulkReviewAction('for_review', itemIds, this);
    });

    $(document).on('click', '.btn-quick-review-action', function(){
        submitBulkReviewAction($(this).data('action'), [$(this).data('item-id')], this);
    });

    $('#btnSaveItemReview').on('click', function(){
        var itemId = $('#review_item_id').val();
        var $saveButton = $(this);
        var originalLabel = $saveButton.html();
        var payload = {
            ppmp_id: ppmpId,
            product_name: $('#review_product_name').val(),
            product_variant: $('#review_product_variant').val(),
            product_description: $('#review_product_description').val(),
            quantity: $('#review_quantity').val(),
            unit: $('#review_unit').val(),
            unit_price: $('#review_unit_price').val(),
            source_link: $('#review_source_link').val(),
            remarks: $('#review_remarks').val(),
            resolution_type: $('#review_resolution_type').val(),
            matched_catalog_item_id: $('#review_matched_catalog_item_id').val(),
            review_notes: $('#review_notes').val()
        };

        payload.product_name = $.trim(payload.product_name);
        payload.product_variant = $.trim(payload.product_variant);
        payload.product_description = $.trim(payload.product_description);
        payload.unit = $.trim(payload.unit);
        payload.source_link = $.trim(payload.source_link);
        payload.remarks = $.trim(payload.remarks);
        payload.review_notes = $.trim(payload.review_notes);

        if (!itemId) {
            alert_float('danger', 'No PPMP item is selected for review.');
            return;
        }
        if (!payload.product_name || !payload.product_variant || !payload.unit || parseInt(payload.quantity, 10) <= 0) {
            alert_float('danger', 'Complete the product name, variant, quantity, and unit before saving the BAC review.');
            return;
        }
        if (payload.source_link) {
            try {
                new URL(payload.source_link);
            } catch (e) {
                alert_float('danger', 'Please enter a valid source link URL before saving the BAC review.');
                return;
            }
        }
        if (payload.resolution_type === 'mapped_to_catalog' && !payload.matched_catalog_item_id) {
            alert_float('danger', 'Select a Non-CSE catalog item before saving the mapping.');
            $('#review_catalog_search').focus();
            return;
        }

        $saveButton.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: admin_url + 'procurement/ppmp/save_item_review/' + itemId,
            type: 'POST',
            data: payload,
            dataType: 'json'
        }).done(function(res){
            if (res && res.success) {
                alert_float('success', res.message || 'BAC item review saved.');
                location.reload();
            } else {
                alert_float('danger', (res && res.message) ? res.message : 'Unable to save the BAC item review.');
            }
        }).fail(function(xhr){
            var message = 'Unable to save the BAC item review.';
            if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                message = xhr.responseJSON.message;
            } else if (xhr && xhr.responseText) {
                try {
                    var parsed = JSON.parse(xhr.responseText);
                    if (parsed && parsed.message) {
                        message = parsed.message;
                    }
                } catch (e) {}
            }
            alert_float('danger', message);
        }).always(function(){
            $saveButton.prop('disabled', false).html(originalLabel);
        });
    });

    $('.btn-toggle-ppmp-attention').on('click', function(){
        var mode = $(this).data('mode');
        var $btn = $(this);
        $btn.prop('disabled', true);
        $.post(admin_url + 'procurement/ppmp/' + (mode === 'read' ? 'mark_read/' : 'mark_unread/') + ppmpId, {}, function(response){
            var res = JSON.parse(response);
            if (res.success) {
                if (mode === 'unread') {
                    window.location.href = admin_url + 'procurement/ppmp/pending_approvals';
                } else {
                    location.reload();
                }
            } else {
                alert_float('danger', res.message || 'Unable to update review state.');
                $btn.prop('disabled', false);
            }
        });
    });

});
</script>
