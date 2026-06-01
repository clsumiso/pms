<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$find = function ($rows, $id) {
    foreach ($rows as $row) {
        if ((int) $row->id === (int) $id) {
            return $row;
        }
    }
    return null;
};
$edit_program    = $find($programs, $edit_program_id);
$edit_office     = $find($offices, $edit_office_id);
$edit_assignment = $find($assignments, $edit_assignment_id);
$edit_override   = $find($overrides, $edit_override_id);
$edit_end_user   = null;
foreach (($end_users ?? []) as $end_user_row) {
    if ((int) ($end_user_row->staffid ?? 0) === (int) ($edit_end_user_id ?? 0)) {
        $edit_end_user = $end_user_row;
        break;
    }
}
$selected_program_ids = $edit_office ? ($office_program_map[(int) $edit_office->id] ?? []) : [];
$end_user_import_results = is_array($end_user_import_results ?? null) ? $end_user_import_results : [];
$edit_assignment_role_code = (string) ($edit_assignment->hierarchy_role_code ?? '');
$edit_assignment_office_key = (string) ($edit_assignment->office_key ?? '');
$default_rfq_tab_permissions = $this->pr_model->get_default_rfq_tab_permissions($edit_assignment_role_code, $edit_assignment_office_key);
$default_rfq_action_permissions = $this->pr_model->get_default_rfq_action_permissions($edit_assignment_role_code, $edit_assignment_office_key);
$edit_rfq_tab_permissions = $this->pr_model->normalize_rfq_tab_permissions($edit_assignment->rfq_tab_permissions_json ?? '', $edit_assignment_role_code, $edit_assignment_office_key);
$edit_rfq_action_permissions = $this->pr_model->normalize_rfq_action_permissions($edit_assignment->rfq_action_permissions_json ?? '', $edit_assignment_role_code, $edit_assignment_office_key);
$rfq_tab_labels = [
    'draft' => 'RFQ Preparation',
    'philgeps' => 'PhilGEPS Record',
    'served' => 'Process RFQ to Vendors',
    'quotations' => 'Vendors Quotations Encoding',
    'review' => 'Comparison Review Result',
    'buyer_review' => 'Buyers Clerk Recommendation',
    'signature' => 'Abstract Review and Approval',
];
$rfq_action_labels = [
    'save_draft' => 'Save RFQ Preparation',
    'process_to_vendors' => 'Process RFQ to Vendors',
    'save_served_status' => 'Save Served Status / PhilGEPS',
    'save_quotations' => 'Save Vendor Quotations',
    'request_twg_review' => 'Request TWG Review',
    'finalize_comparison_review' => 'Finalize Comparison Review',
    'finalize_buyer_recommendation' => 'Finalize Buyers Clerk Recommendation',
    'bac_acknowledge_vendor' => 'BAC Vendor Acknowledgement',
    'abstract_review_actions' => 'Abstract Review / Approval Actions',
    'quotation_signature_printing' => 'Quotation Signature / Printing',
];

$field_label = function ($label, $tip) {
    return '<span class="hierarchy-label">' . htmlspecialchars($label) . ' <span class="hierarchy-tip" title="' . htmlspecialchars($tip, ENT_QUOTES, 'UTF-8') . '">?</span></span>';
};

// Determine which tab to activate
$active_tab = (string) $this->input->get('active_tab');
if ($active_tab === '') $active_tab = 'directory';
if ($edit_program_id)    $active_tab = 'programs';
if ($edit_office_id)     $active_tab = 'offices';
if ($edit_assignment_id) $active_tab = 'assignments';
if ($edit_override_id)   $active_tab = 'overrides';
if (!empty($edit_end_user)) $active_tab = 'end_users';
if (!empty($end_user_import_results)) $active_tab = 'end_users';
if (!empty($resolution_preview) || !empty($resolution_preview_filters['preview_role_code'])) $active_tab = 'preview';
?>
<div id="wrapper"><div class="content">
<style>
    .hierarchy-label {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-weight: 600;
    }
    .hierarchy-tip {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        background: #3c8dbc;
        color: #fff;
        font-size: 10px;
        line-height: 1;
        cursor: help;
    }
    .hierarchy-mini-note {
        font-size: 12px;
        color: #6c7a89;
        margin-top: 4px;
    }
    /* Tab pane spacing */
    .hierarchy-tab-pane {
        padding: 20px 0 0;
    }
    /* Compact filter bar */
    .hierarchy-filter-bar {
        background: #f8f9fa;
        border: 1px solid #e0e0e0;
        border-radius: 4px;
        padding: 10px 14px;
        margin-bottom: 16px;
        display: flex;
        align-items: flex-end;
        gap: 12px;
        flex-wrap: wrap;
    }
    .hierarchy-filter-bar .filter-group {
        display: flex;
        flex-direction: column;
        gap: 4px;
        min-width: 160px;
    }
    .hierarchy-filter-bar label {
        font-size: 12px;
        font-weight: 600;
        margin: 0;
        color: #555;
    }
    /* Section dividers within tabs */
    .hierarchy-section-title {
        font-size: 14px;
        font-weight: 700;
        color: #333;
        margin: 0 0 12px;
        padding-bottom: 6px;
        border-bottom: 2px solid #e8e8e8;
    }
    /* Edit mode form container */
    .hierarchy-form-panel {
        background: #f9fbfc;
        border: 1px solid #d9e7f2;
        border-left: 4px solid #3c8dbc;
        border-radius: 4px;
        padding: 14px 16px;
        margin-bottom: 18px;
    }
    .hierarchy-form-panel .form-title {
        font-size: 13px;
        font-weight: 700;
        color: #2d6a9f;
        margin: 0 0 12px;
    }
    .hierarchy-accordion-toggle {
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #eef5fa;
        border: 1px solid #d9e7f2;
        border-radius: 4px;
        padding: 10px 12px;
        text-align: left;
        color: #2d6a9f;
        font-weight: 700;
    }
    .hierarchy-accordion-toggle:hover,
    .hierarchy-accordion-toggle:focus {
        color: #1f4c71;
        background: #e4eff7;
        text-decoration: none;
        outline: none;
    }
    .hierarchy-accordion-toggle .accordion-meta {
        font-size: 12px;
        font-weight: 400;
        color: #5f7d94;
    }
    .hierarchy-accordion-body {
        display: none;
        margin-top: 12px;
    }
    .hierarchy-accordion-body.is-open {
        display: block;
    }
    .hierarchy-rfq-settings[hidden] {
        display: none !important;
    }
    /* Pagination controls inline */
    .hierarchy-table-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 12px;
    }
    .hierarchy-table-controls .pm-pagination-meta {
        font-size: 12px;
        color: #666;
    }
    .hierarchy-table-controls .rows-control {
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .hierarchy-table-controls .rows-control label {
        font-size: 12px;
        margin: 0;
        color: #555;
    }
    /* Nav tab badge */
    .nav-tabs > li > a .tab-badge {
        display: inline-block;
        background: #aaa;
        color: #fff;
        border-radius: 10px;
        font-size: 10px;
        padding: 1px 6px;
        margin-left: 5px;
        line-height: 1.5;
    }
    .nav-tabs > li.active > a .tab-badge { background: #2d4a22; }
    /* Olive green tab styling */
    #hierarchy-tabs.nav-tabs { border-bottom: 2px solid #2d4a22; }
    #hierarchy-tabs.nav-tabs > li > a {
        color: #2d4a22;
        border-color: transparent;
        font-size: 13px;
        padding: 8px 14px;
    }
    #hierarchy-tabs.nav-tabs > li > a:hover {
        background: #eaf2e4;
        border-color: transparent;
        color: #1a2e14;
    }
    #hierarchy-tabs.nav-tabs > li.active > a,
    #hierarchy-tabs.nav-tabs > li.active > a:hover,
    #hierarchy-tabs.nav-tabs > li.active > a:focus {
        background: #2d4a22;
        color: #fff;
        border-color: #2d4a22;
        font-weight: 600;
    }
    /* Scrollable directory content */
    .hierarchy-dir-scroll {
        max-height: 520px;
        overflow-y: auto;
        padding-right: 4px;
    }
    /* Directory cards */
    .hierarchy-dir-card {
        border: 1px solid #dde8f0;
        border-radius: 6px;
        margin-bottom: 14px;
        overflow: hidden;
    }
    .hierarchy-dir-card-header {
        background: #e8f0f8;
        padding: 8px 14px;
        font-weight: 700;
        font-size: 14px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .hierarchy-dir-card-body {
        padding: 12px 14px;
    }
    .hierarchy-office-row {
        border-top: 1px solid #eee;
        padding-top: 10px;
        margin-top: 10px;
    }
    .hierarchy-office-row:first-child {
        border-top: none;
        padding-top: 0;
        margin-top: 0;
    }
    /* Participation tag pills */
    .tag-pill {
        display: inline-block;
        font-size: 10px;
        padding: 2px 6px;
        border-radius: 10px;
        background: #e8e8e8;
        color: #444;
        margin: 0 2px 2px 0;
        white-space: nowrap;
    }
    .tag-pill.tag-process { background: #d4edda; color: #155724; }
    .tag-pill.tag-approve { background: #cce5ff; color: #004085; }
    .tag-pill.tag-sign    { background: #fff3cd; color: #856404; }
    .tag-pill.tag-request { background: #f8d7da; color: #721c24; }
    .status-toggle-form {
        margin: 0;
        display: inline-block;
    }
    .status-switch {
        position: relative;
        display: inline-block;
        width: 42px;
        height: 22px;
        margin: 0;
    }
    .status-switch input {
        opacity: 0;
        width: 0;
        height: 0;
    }
    .status-switch-slider {
        position: absolute;
        cursor: pointer;
        inset: 0;
        background: #c9d2db;
        transition: .2s;
        border-radius: 22px;
    }
    .status-switch-slider:before {
        position: absolute;
        content: "";
        height: 16px;
        width: 16px;
        left: 3px;
        top: 3px;
        background: #fff;
        transition: .2s;
        border-radius: 50%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.2);
    }
    .status-switch input:checked + .status-switch-slider {
        background: #5cb85c;
    }
    .status-switch input:checked + .status-switch-slider:before {
        transform: translateX(20px);
    }
    .hierarchy-search-bar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
        margin-bottom: 12px;
    }
    .hierarchy-search-bar .search-input-wrap {
        min-width: 280px;
        flex: 1 1 320px;
    }
</style>

<!-- Page header -->
<div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px; flex-wrap:wrap; gap:8px;">
    <div>
        <h3 style="margin:0;">Staff Hierarchy</h3>
        <p class="text-muted" style="margin:4px 0 0;">Programs, offices, assignments, and routing overrides for PPMP / PR workflows.</p>
    </div>
    <a href="#" class="btn btn-default btn-sm" data-toggle="modal" data-target="#hierarchyHelpModal">
        <i class="fa fa-question-circle"></i> View Guide
    </a>
</div>

<!-- Tab navigation -->
<ul class="nav nav-tabs" id="hierarchy-tabs" style="margin-bottom:0;">
    <li class="<?php echo $active_tab === 'directory'   ? 'active' : ''; ?>">
        <a href="#tab-directory" data-toggle="tab"><i class="fa fa-sitemap"></i> PROGRAMS</a>
    </li>
    <li class="<?php echo $active_tab === 'programs'    ? 'active' : ''; ?>">
        <a href="#tab-programs" data-toggle="tab">
            <i class="fa fa-folder"></i> Programs
            <span class="tab-badge"><?php echo count($programs); ?></span>
        </a>
    </li>
    <li class="<?php echo $active_tab === 'offices'     ? 'active' : ''; ?>">
        <a href="#tab-offices" data-toggle="tab">
            <i class="fa fa-building"></i> Offices
            <span class="tab-badge"><?php echo count($offices); ?></span>
        </a>
    </li>
    <li class="<?php echo $active_tab === 'assignments' ? 'active' : ''; ?>">
        <a href="#tab-assignments" data-toggle="tab">
            <i class="fa fa-users"></i> Assignments
            <span class="tab-badge"><?php echo count($assignments); ?></span>
        </a>
    </li>
    <li class="<?php echo $active_tab === 'overrides'   ? 'active' : ''; ?>">
        <a href="#tab-overrides" data-toggle="tab">
            <i class="fa fa-random"></i> Overrides
            <span class="tab-badge"><?php echo count($overrides); ?></span>
        </a>
    </li>
    <li class="<?php echo $active_tab === 'end_users'   ? 'active' : ''; ?>">
        <a href="#tab-end-users" data-toggle="tab">
            <i class="fa fa-user-plus"></i> User Enrollment
            <span class="tab-badge"><?php echo count($end_users ?? []); ?></span>
        </a>
    </li>
    <li class="<?php echo $active_tab === 'preview'     ? 'active' : ''; ?>">
        <a href="#tab-preview" data-toggle="tab"><i class="fa fa-flask"></i> Resolution Preview</a>
    </li>
</ul>

<div class="tab-content" style="border:1px solid #ddd; border-top:none; padding:20px; background:#fff; border-radius:0 0 4px 4px;">

    <!-- ================================================================
         TAB: DIRECTORY
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'directory' ? 'active' : ''; ?>" id="tab-directory">
        <p class="text-muted" style="margin:0 0 14px;">Read-only view of programs, offices, leaders, and reporting lines. Use this to inspect the hierarchy before making changes in the other tabs.</p>

        <!-- Directory filter -->
        <form method="get" action="<?php echo admin_url('procurement_request/hierarchy'); ?>" class="hierarchy-filter-bar">
            <div class="filter-group">
                <label>Program</label>
                <select name="program_id" class="form-control input-sm" style="min-width:160px;">
                    <option value="">All programs</option>
                    <?php foreach ($programs as $program): ?>
                        <option value="<?php echo (int) $program->id; ?>" <?php echo (int) $filters['program_id'] === (int) $program->id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($program->program_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="filter-group">
                <label>Office</label>
                <select name="office_id" class="form-control input-sm" style="min-width:160px;">
                    <option value="">All offices</option>
                    <?php foreach ($offices as $office): ?>
                        <option value="<?php echo (int) $office->id; ?>" <?php echo (int) $filters['office_id'] === (int) $office->id ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($office->office_name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; gap:6px; align-items:flex-end;">
                <button class="btn btn-default btn-sm">Apply Filter</button>
                <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy'); ?>">Reset</a>
            </div>
            <?php if (!empty($filters['program_id']) || !empty($filters['office_id'])): ?>
                <span style="font-size:12px; color:#856404; background:#fff3cd; padding:3px 8px; border-radius:3px; align-self:flex-end;">
                    <i class="fa fa-filter"></i> Filter active
                </span>
            <?php endif; ?>
        </form>
        <?php if (empty($hierarchy_directory)): ?>
            <div class="alert alert-info">No programs found. Add a program in the Programs tab to get started.</div>
        <?php else: ?>
        <div class="hierarchy-dir-scroll">
            <div class="row">
                <?php foreach ($hierarchy_directory as $program): ?>
                    <div class="col-md-6">
                        <div class="hierarchy-dir-card">
                            <div class="hierarchy-dir-card-header">
                                <span><?php echo htmlspecialchars($program->program_name); ?></span>
                                <span style="font-size:11px; font-weight:400; color:#5a7a9a;">
                                    Code: <?php echo htmlspecialchars($program->program_code); ?>
                                    <?php if (!empty($program->parent_program_name)): ?>
                                        &nbsp;&middot;&nbsp;Parent: <?php echo htmlspecialchars($program->parent_program_name); ?>
                                    <?php endif; ?>
                                </span>
                            </div>
                            <div class="hierarchy-dir-card-body">
                                <div style="font-size:12px; color:#777; margin-bottom:10px;">
                                    <?php echo (int) $program->office_count; ?> office<?php echo (int) $program->office_count !== 1 ? 's' : ''; ?> &nbsp;&middot;&nbsp;
                                    <?php echo (int) $program->assignment_count; ?> assignment<?php echo (int) $program->assignment_count !== 1 ? 's' : ''; ?>
                                </div>
                                <?php if (!empty($program->description)): ?>
                                    <p style="font-size:12px; color:#555; margin-bottom:10px;"><?php echo htmlspecialchars($program->description); ?></p>
                                <?php endif; ?>
                                <?php if (empty($program->offices)): ?>
                                    <div class="text-muted" style="font-size:12px;">No offices mapped to this program yet.</div>
                                <?php else: ?>
                                    <?php foreach ($program->offices as $office): ?>
                                        <div class="hierarchy-office-row">
                                            <strong style="font-size:13px;"><?php echo htmlspecialchars($office->office_name); ?></strong>
                                            <?php if (!empty($office->department_name)): ?>
                                                <span class="text-muted"> &mdash; <?php echo htmlspecialchars($office->department_name); ?></span>
                                            <?php endif; ?>
                                            <div style="font-size:12px; color:#777; margin:3px 0 5px;">
                                                <?php echo (int) $office->leader_count; ?> leader<?php echo (int) $office->leader_count !== 1 ? 's' : ''; ?>
                                                &nbsp;&middot;&nbsp;
                                                <?php echo (int) $office->assignment_count; ?> member<?php echo (int) $office->assignment_count !== 1 ? 's' : ''; ?>
                                            </div>
                                            <?php if (!empty($office->leaders)): ?>
                                                <div style="margin-bottom:6px;">
                                                    <?php foreach ($office->leaders as $leader): ?>
                                                        <span class="label label-primary" style="display:inline-block; margin:0 4px 4px 0; font-size:11px;">
                                                            <?php echo htmlspecialchars($leader->staff_name ?: 'Unassigned'); ?>
                                                            <?php if (!empty($leader->custom_title) || !empty($leader->role_label)): ?>
                                                                &mdash; <?php echo htmlspecialchars($leader->custom_title ?: $leader->role_label); ?>
                                                            <?php endif; ?>
                                                        </span>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($office->reporting_lines)): ?>
                                                <ul style="margin:4px 0 0; padding-left:16px; font-size:12px; color:#555;">
                                                    <?php foreach (array_slice($office->reporting_lines, 0, 4) as $line): ?>
                                                        <li><?php echo htmlspecialchars($line); ?></li>
                                                    <?php endforeach; ?>
                                                    <?php if (count($office->reporting_lines) > 4): ?>
                                                        <li class="text-muted">...and <?php echo count($office->reporting_lines) - 4; ?> more</li>
                                                    <?php endif; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- ================================================================
         TAB: PROGRAMS
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'programs' ? 'active' : ''; ?>" id="tab-programs">
        <p class="text-muted" style="margin:0 0 16px;">Programs are the top groupings for approval routing (e.g. GASS, Academic, UBAC, VPAA, Research). A parent program enables escalation paths.</p>

        <div class="hierarchy-form-panel">
            <div class="form-title"><?php echo $edit_program ? 'Edit Program' : 'Add New Program'; ?></div>
            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/save_program'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="program_id" value="<?php echo (int) ($edit_program->id ?? 0); ?>">
                <input type="hidden" name="_tab" value="programs">
                <div class="row">
                    <div class="col-md-3">
                        <label><?php echo $field_label('Program Code', 'Short internal code such as GASS, ACADEMIC, UBAC, VPAA, or RIE.'); ?></label>
                        <input class="form-control input-sm" name="program[program_code]" placeholder="Code" value="<?php echo htmlspecialchars($edit_program->program_code ?? ''); ?>">
                    </div>
                    <div class="col-md-4">
                        <label><?php echo $field_label('Program Name', 'Full display name shown in the hierarchy directory and previews.'); ?></label>
                        <input class="form-control input-sm" name="program[program_name]" placeholder="Program name" value="<?php echo htmlspecialchars($edit_program->program_name ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Sort Order', 'Lower numbers appear first in lists.'); ?></label>
                        <input class="form-control input-sm" type="number" name="program[sort_order]" placeholder="0" value="<?php echo htmlspecialchars($edit_program->sort_order ?? '0'); ?>">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Parent Program', 'Optional. Choose a higher program this one escalates to.'); ?></label>
                        <select class="form-control input-sm" name="program[parent_program_id]">
                            <option value="">No parent program</option>
                            <?php foreach ($programs as $program_option): ?>
                                <?php if ((int) $program_option->id === (int) ($edit_program->id ?? 0)) { continue; } ?>
                                <option value="<?php echo (int) $program_option->id; ?>" <?php echo ((int) ($edit_program->parent_program_id ?? 0) === (int) $program_option->id) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($program_option->program_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row" style="margin-top:8px;">
                    <div class="col-md-9">
                        <label><?php echo $field_label('Description', 'Optional notes about this program\'s purpose in the hierarchy.'); ?></label>
                        <textarea class="form-control input-sm" rows="2" name="program[description]" placeholder="Optional description"><?php echo htmlspecialchars($edit_program->description ?? ''); ?></textarea>
                    </div>
                    <div class="col-md-3" style="padding-top:24px;">
                        <label><input type="checkbox" name="program[is_active]" value="1" <?php echo !isset($edit_program->is_active) || !empty($edit_program->is_active) ? 'checked' : ''; ?>> Active</label>
                    </div>
                </div>
                <div style="margin-top:10px;">
                    <button class="btn btn-success btn-sm">
                        <?php echo $edit_program ? 'Save Changes' : 'Add Program'; ?>
                    </button>
                    <?php if ($edit_program): ?>
                        <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy#tab-programs'); ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="hierarchy-section-title">All Programs</div>
        <table class="table table-bordered table-striped table-condensed" id="tbl-programs">
            <thead>
                <tr>
                    <th>Code</th>
                    <th>Program Name</th>
                    <th>Parent Program</th>
                    <th class="text-right" style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($programs as $program): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($program->program_code); ?></td>
                        <td><?php echo htmlspecialchars($program->program_name); ?></td>
                        <td><?php echo htmlspecialchars($program->parent_program_name ?? '—'); ?></td>
                        <td class="text-right">
                            <a class="btn btn-default btn-xs" href="<?php echo admin_url('procurement_request/hierarchy?edit_program_id=' . (int) $program->id); ?>">Edit</a>
                            <a class="btn btn-danger btn-xs" onclick="return confirm('Delete this program?');" href="<?php echo admin_url('procurement_request/hierarchy/delete_program/' . (int) $program->id); ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="hierarchy-table-controls">
            <div class="pm-pagination-meta" id="meta-programs"></div>
            <div class="rows-control">
                <label>Rows per page</label>
                <select id="per-page-programs" class="form-control input-sm" style="width:70px;">
                    <option value="5">5</option><option value="10" selected>10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                </select>
                <div class="pm-pagination-links" id="links-programs"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         TAB: OFFICES
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'offices' ? 'active' : ''; ?>" id="tab-offices">
        <p class="text-muted" style="margin:0 0 16px;">Offices are the working units under programs (e.g. Procurement Office, BAC Secretariat, Accounting, Budget). An office can belong to multiple programs.</p>

        <div class="hierarchy-form-panel">
            <div class="form-title"><?php echo $edit_office ? 'Edit Office' : 'Add New Office'; ?></div>
            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/save_office'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="office_id" value="<?php echo (int) ($edit_office->id ?? 0); ?>">
                <input type="hidden" name="_tab" value="offices">
                <div class="row">
                    <div class="col-md-3">
                        <label><?php echo $field_label('Office Key', 'Short internal key, lowercase with underscores (e.g. procurement_office, bac_secretariat).'); ?></label>
                        <input class="form-control input-sm" name="office[office_key]" placeholder="office_key" value="<?php echo htmlspecialchars($edit_office->office_key ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Office Code', 'Three-character office code used in PPMP control numbers (e.g. OVP, PRO, BAC).'); ?></label>
                        <input class="form-control input-sm" id="hierarchy-office-code" name="office[office_code]" placeholder="OVP" maxlength="3" value="<?php echo htmlspecialchars($edit_office->office_code ?? ''); ?>" style="text-transform:uppercase;">
                    </div>
                    <div class="col-md-4">
                        <label><?php echo $field_label('Office Name', 'Readable name shown in lists, directories, and resolution checks.'); ?></label>
                        <input class="form-control input-sm" id="hierarchy-office-name" name="office[office_name]" placeholder="Office name" value="<?php echo htmlspecialchars($edit_office->office_name ?? ''); ?>">
                    </div>
                    <div class="col-md-1">
                        <label><?php echo $field_label('Sort Order', 'Lower numbers appear first.'); ?></label>
                        <input class="form-control input-sm" type="number" name="office[sort_order]" placeholder="0" value="<?php echo htmlspecialchars($edit_office->sort_order ?? '0'); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Linked Department', 'Optional. Connect to a procurement department for routing context.'); ?></label>
                        <select class="form-control input-sm" name="office[department_id]">
                            <option value="">No department</option>
                            <?php foreach ($department_directory as $department): ?>
                                <option value="<?php echo (int) $department->id; ?>" <?php echo (int) ($edit_office->department_id ?? 0) === (int) $department->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($department->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row" style="margin-top:8px;">
                    <div class="col-md-5">
                        <label><?php echo $field_label('Program Membership', 'Hold Ctrl / Cmd to select multiple programs.'); ?></label>
                        <select class="form-control input-sm" multiple name="office_program_ids[]" style="height:68px;">
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo (int) $program->id; ?>" <?php echo in_array((int) $program->id, $selected_program_ids, true) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($program->program_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label><?php echo $field_label('Description', 'Optional notes about this office.'); ?></label>
                        <textarea class="form-control input-sm" rows="3" name="office[description]" placeholder="Optional description"><?php echo htmlspecialchars($edit_office->description ?? ''); ?></textarea>
                    </div>
                    <div class="col-md-2" style="padding-top:24px;">
                        <label><input type="checkbox" name="office[is_active]" value="1" <?php echo !isset($edit_office->is_active) || !empty($edit_office->is_active) ? 'checked' : ''; ?>> Active</label>
                    </div>
                </div>
                <div style="margin-top:10px;">
                    <button class="btn btn-success btn-sm">
                        <?php echo $edit_office ? 'Save Changes' : 'Add Office'; ?>
                    </button>
                    <?php if ($edit_office): ?>
                        <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy#tab-offices'); ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="hierarchy-section-title">All Offices</div>
        <table class="table table-bordered table-striped table-condensed" id="tbl-offices">
            <thead>
                <tr>
                    <th>Office Name</th>
                    <th>Office Code</th>
                    <th>Programs</th>
                    <th>Department</th>
                    <th class="text-right" style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($offices as $office): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($office->office_name); ?></td>
                        <td><span class="label label-default" style="font-size:11px; letter-spacing:0.5px;"><?php echo htmlspecialchars($office->office_code ?: '—'); ?></span></td>
                        <td><span style="font-size:12px;"><?php echo htmlspecialchars($office->program_names ?? '—'); ?></span></td>
                        <td><span style="font-size:12px;"><?php echo htmlspecialchars($office->department_name ?? '—'); ?></span></td>
                        <td class="text-right">
                            <a class="btn btn-default btn-xs" href="<?php echo admin_url('procurement_request/hierarchy?edit_office_id=' . (int) $office->id); ?>">Edit</a>
                            <a class="btn btn-danger btn-xs" onclick="return confirm('Delete this office?');" href="<?php echo admin_url('procurement_request/hierarchy/delete_office/' . (int) $office->id); ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <div class="hierarchy-table-controls">
            <div class="pm-pagination-meta" id="meta-offices"></div>
            <div class="rows-control">
                <label>Rows per page</label>
                <select id="per-page-offices" class="form-control input-sm" style="width:70px;">
                    <option value="5">5</option><option value="10" selected>10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                </select>
                <div class="pm-pagination-links" id="links-offices"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         TAB: ASSIGNMENTS
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'assignments' ? 'active' : ''; ?>" id="tab-assignments">
        <p class="text-muted" style="margin:0 0 16px;">Place staff inside an office, assign their role, set reporting lines, and control which workflow actions they can perform. One staff member may appear in multiple offices.</p>

        <div class="hierarchy-form-panel">
            <?php $show_rfq_assignment_settings = !empty($edit_assignment->can_process_pr) || !empty($edit_assignment->can_access_rfq_workspace); ?>
            <button type="button" class="hierarchy-accordion-toggle" id="assignmentFormToggle" aria-expanded="<?php echo $edit_assignment ? 'true' : 'false'; ?>" aria-controls="assignmentFormBody">
                <span><?php echo $edit_assignment ? 'Edit Staff Assignment' : 'Add New Assignment'; ?></span>
                <span class="accordion-meta"><?php echo $edit_assignment ? 'Click to hide or show this form' : 'Click to open the assignment form'; ?></span>
            </button>
            <div class="hierarchy-accordion-body <?php echo $edit_assignment ? 'is-open' : ''; ?>" id="assignmentFormBody">
            <div class="form-title" style="margin-top:2px;"><?php echo $edit_assignment ? 'Update assignment details' : 'Create a new office assignment'; ?></div>
            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/save_assignment'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="assignment_id" value="<?php echo (int) ($edit_assignment->id ?? 0); ?>">
                <input type="hidden" name="_tab" value="assignments">

                <!-- Row 1: core fields -->
                <div class="row">
                    <div class="col-md-3">
                        <label><?php echo $field_label('Staff', 'Select the staff member for this assignment.'); ?></label>
                        <select class="form-control input-sm" name="assignment[staff_id]">
                            <option value="">Select staff</option>
                            <?php foreach ($staff_directory as $staff): ?>
                                <option value="<?php echo (int) $staff->staffid; ?>" <?php echo (int) ($edit_assignment->staff_id ?? 0) === (int) $staff->staffid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim($staff->firstname . ' ' . $staff->lastname)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Office', 'The office this staff member serves in.'); ?></label>
                        <select class="form-control input-sm" name="assignment[office_id]">
                            <option value="">Select office</option>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?php echo (int) $office->id; ?>" <?php echo (int) ($edit_assignment->office_id ?? 0) === (int) $office->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($office->office_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Hierarchy Role', 'Role within the office (staff, focal person, office head, director, VP, president).'); ?></label>
                        <select class="form-control input-sm" name="assignment[hierarchy_role_code]">
                            <option value="">Select role</option>
                            <?php foreach ($hierarchy_roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role->role_code); ?>" <?php echo ($edit_assignment->hierarchy_role_code ?? '') === $role->role_code ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role->role_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Reports To', 'Optional direct supervisor within the reporting chain.'); ?></label>
                        <select class="form-control input-sm" name="assignment[reports_to_staff_id]">
                            <option value="">No supervisor set</option>
                            <?php foreach ($staff_directory as $staff): ?>
                                <option value="<?php echo (int) $staff->staffid; ?>" <?php echo (int) ($edit_assignment->reports_to_staff_id ?? 0) === (int) $staff->staffid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim($staff->firstname . ' ' . $staff->lastname)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Row 2: secondary fields -->
                <div class="row" style="margin-top:8px;">
                    <div class="col-md-3">
                        <label><?php echo $field_label('Custom Title', 'Optional. Shown instead of the generic role label (e.g. Director for Administrative Services).'); ?></label>
                        <input class="form-control input-sm" name="assignment[custom_title]" placeholder="Custom title" value="<?php echo htmlspecialchars($edit_assignment->custom_title ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Effective From', 'Optional start date for this assignment.'); ?></label>
                        <input type="date" class="form-control input-sm" name="assignment[effective_from]" value="<?php echo htmlspecialchars($edit_assignment->effective_from ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Effective To', 'Optional end date. Leave blank if still active.'); ?></label>
                        <input type="date" class="form-control input-sm" name="assignment[effective_to]" value="<?php echo htmlspecialchars($edit_assignment->effective_to ?? ''); ?>">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Notes', 'Optional internal notes about this assignment.'); ?></label>
                        <input class="form-control input-sm" name="assignment[notes]" placeholder="Notes" value="<?php echo htmlspecialchars($edit_assignment->notes ?? ''); ?>">
                    </div>
                    <div class="col-md-2" style="padding-top:22px;">
                        <label><input type="checkbox" name="assignment[is_active]" value="1" <?php echo !isset($edit_assignment->is_active) || !empty($edit_assignment->is_active) ? 'checked' : ''; ?>> Active</label>
                    </div>
                </div>

                <!-- Row 3: participation tags -->
                <div style="margin-top:10px; padding:10px 12px; background:#f0f4f8; border-radius:4px;">
                    <div style="font-size:12px; font-weight:700; color:#555; margin-bottom:8px;">Participation Tags <span style="font-weight:400; color:#888;">— controls what this staff member is allowed to do</span></div>
                    <div style="display:flex; flex-wrap:wrap; gap:6px 20px;">
                        <label style="margin:0; font-size:13px;" title="Allow processing PPMP workflow steps.">
                            <input type="checkbox" name="assignment[can_process_ppmp]" value="1" <?php echo !isset($edit_assignment->can_process_ppmp) || !empty($edit_assignment->can_process_ppmp) ? 'checked' : ''; ?>> Can Process PPMP
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow processing Purchase Request workflow steps.">
                            <input type="checkbox" id="assignment-can-process-pr" name="assignment[can_process_pr]" value="1" <?php echo !isset($edit_assignment->can_process_pr) || !empty($edit_assignment->can_process_pr) ? 'checked' : ''; ?>> Can Process PR
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow opening RFQ workspace pages and RFQ quick links for this assignment.">
                            <input type="checkbox" id="assignment-can-access-rfq-workspace" name="assignment[can_access_rfq_workspace]" value="1" <?php echo !empty($edit_assignment->can_access_rfq_workspace) ? 'checked' : ''; ?>> Can Access RFQ Workspace
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow approving PPMP stages when selected by routing.">
                            <input type="checkbox" name="assignment[can_approve_ppmp]" value="1" <?php echo !isset($edit_assignment->can_approve_ppmp) || !empty($edit_assignment->can_approve_ppmp) ? 'checked' : ''; ?>> Can Approve PPMP
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow approving Purchase Request stages.">
                            <input type="checkbox" name="assignment[can_approve_pr]" value="1" <?php echo !isset($edit_assignment->can_approve_pr) || !empty($edit_assignment->can_approve_pr) ? 'checked' : ''; ?>> Can Approve PR
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow appearing as a document signatory.">
                            <input type="checkbox" name="assignment[can_sign_documents]" value="1" <?php echo !isset($edit_assignment->can_sign_documents) || !empty($edit_assignment->can_sign_documents) ? 'checked' : ''; ?>> Can Sign Documents
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow creating or owning PPMP / PR requests.">
                            <input type="checkbox" name="assignment[can_be_requestor]" value="1" <?php echo !isset($edit_assignment->can_be_requestor) || !empty($edit_assignment->can_be_requestor) ? 'checked' : ''; ?>> Can Be Requestor
                        </label>
                        <label style="margin:0; font-size:13px;" title="Require this staff to review or sign as requestor-side signatory.">
                            <input type="checkbox" name="assignment[force_requestor_signing]" value="1" <?php echo !isset($edit_assignment->force_requestor_signing) || !empty($edit_assignment->force_requestor_signing) ? 'checked' : ''; ?>> Force Requestor Signing
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow creating Purchase Orders inside the dedicated PO module.">
                            <input type="checkbox" name="assignment[can_create_purchase_order]" value="1" <?php echo !empty($edit_assignment->can_create_purchase_order) ? 'checked' : ''; ?>> Can Create Purchase Order
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow verifying funds / approving the PO as the Accounting signatory.">
                            <input type="checkbox" name="assignment[can_approve_purchase_order]" value="1" <?php echo !empty($edit_assignment->can_approve_purchase_order) ? 'checked' : ''; ?>> Can Approve Purchase Order
                        </label>
                        <label style="margin:0; font-size:13px;" title="Allow opening the Purchase Order module in read-only or participant mode.">
                            <input type="checkbox" name="assignment[can_view_purchase_order]" value="1" <?php echo !empty($edit_assignment->can_view_purchase_order) ? 'checked' : ''; ?>> Can View Purchase Order
                        </label>
                    </div>
                </div>

                <div class="hierarchy-rfq-settings" id="assignment-rfq-settings" style="margin-top:12px; padding:12px; background:#fbfcfd; border:1px solid #d9e7f2; border-radius:4px;" <?php echo $show_rfq_assignment_settings ? '' : 'hidden'; ?>>
                    <div style="font-size:12px; font-weight:700; color:#2d6a9f; margin-bottom:8px;">RFQ Tab Visibility and Access</div>
                    <div class="hierarchy-mini-note" style="margin-bottom:10px;">Changes take effect on the next RFQ page load or form submit. Set each tab to visible, disabled, or hidden for this assignment.</div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-condensed" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th>RFQ Tab</th>
                                    <th style="width:180px;">Display Mode</th>
                                    <th style="width:110px;">Can View</th>
                                    <th style="width:110px;">Can Act</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rfq_tab_labels as $tab_key => $tab_label): ?>
                                    <?php $tab_state = $edit_rfq_tab_permissions[$tab_key] ?? ($default_rfq_tab_permissions[$tab_key] ?? ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1]); ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($tab_label); ?></td>
                                        <td>
                                            <select class="form-control input-sm" name="assignment[rfq_tabs][<?php echo htmlspecialchars($tab_key); ?>][visibility_mode]">
                                                <?php foreach (['visible' => 'Visible', 'disabled' => 'Disabled', 'hidden' => 'Hidden'] as $mode_key => $mode_label): ?>
                                                    <option value="<?php echo htmlspecialchars($mode_key); ?>" <?php echo (($tab_state['visibility_mode'] ?? 'visible') === $mode_key) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($mode_label); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                        <td class="text-center">
                                            <input type="hidden" name="assignment[rfq_tabs][<?php echo htmlspecialchars($tab_key); ?>][can_view]" value="0">
                                            <input type="checkbox" name="assignment[rfq_tabs][<?php echo htmlspecialchars($tab_key); ?>][can_view]" value="1" <?php echo !empty($tab_state['can_view']) ? 'checked' : ''; ?>>
                                        </td>
                                        <td class="text-center">
                                            <input type="hidden" name="assignment[rfq_tabs][<?php echo htmlspecialchars($tab_key); ?>][can_act]" value="0">
                                            <input type="checkbox" name="assignment[rfq_tabs][<?php echo htmlspecialchars($tab_key); ?>][can_act]" value="1" <?php echo !empty($tab_state['can_act']) ? 'checked' : ''; ?>>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="hierarchy-rfq-settings" style="margin-top:12px; padding:12px; background:#fbfcfd; border:1px solid #d9e7f2; border-radius:4px;" <?php echo $show_rfq_assignment_settings ? '' : 'hidden'; ?>>
                    <div style="font-size:12px; font-weight:700; color:#2d6a9f; margin-bottom:8px;">RFQ Action Permissions</div>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(240px, 1fr)); gap:8px 18px;">
                        <?php foreach ($rfq_action_labels as $action_key => $action_label): ?>
                            <label style="margin:0; font-size:13px;">
                                <input type="hidden" name="assignment[rfq_actions][<?php echo htmlspecialchars($action_key); ?>]" value="0">
                                <input type="checkbox" name="assignment[rfq_actions][<?php echo htmlspecialchars($action_key); ?>]" value="1" <?php echo !empty($edit_rfq_action_permissions[$action_key]) ? 'checked' : ''; ?>>
                                <?php echo htmlspecialchars($action_label); ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div style="margin-top:10px;">
                    <button class="btn btn-success btn-sm">
                        <?php echo $edit_assignment ? 'Save Changes' : 'Add Assignment'; ?>
                    </button>
                    <?php if ($edit_assignment): ?>
                        <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy#tab-assignments'); ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
            </div>
        </div>

        <div class="hierarchy-section-title">All Assignments</div>
        <div style="overflow-x:auto;">
        <table class="table table-bordered table-striped table-condensed" id="tbl-assignments">
            <thead>
                <tr>
                    <th>Staff</th>
                    <th>Office</th>
                    <th>Program(s)</th>
                    <th>Role / Title</th>
                    <th>Participation</th>
                    <th>Reports To</th>
                    <th class="text-right" style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($assignments as $assignment): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($assignment->staff_name ?? ''); ?></td>
                        <td><?php echo htmlspecialchars($assignment->office_name ?? ''); ?></td>
                        <td><span style="font-size:11px;"><?php echo htmlspecialchars($assignment->program_names ?? '—'); ?></span></td>
                        <td><?php echo htmlspecialchars($assignment->custom_title ?: ($assignment->role_label ?? '')); ?></td>
                        <td>
                            <?php
                            if (!empty($assignment->can_process_ppmp))       echo '<span class="tag-pill tag-process">PPMP Process</span>';
                            if (!empty($assignment->can_process_pr))         echo '<span class="tag-pill tag-process">PR Process</span>';
                            if (!empty($assignment->can_access_rfq_workspace)) echo '<span class="tag-pill tag-process">RFQ Access</span>';
                            if (!empty($assignment->can_approve_ppmp))       echo '<span class="tag-pill tag-approve">PPMP Approve</span>';
                            if (!empty($assignment->can_approve_pr))         echo '<span class="tag-pill tag-approve">PR Approve</span>';
                            if (!empty($assignment->can_sign_documents))     echo '<span class="tag-pill tag-sign">Doc Sign</span>';
                            if (!empty($assignment->can_be_requestor))       echo '<span class="tag-pill tag-request">Requestor</span>';
                            if (!empty($assignment->force_requestor_signing)) echo '<span class="tag-pill tag-sign">Req Sign</span>';
                            if (!empty($assignment->can_create_purchase_order)) echo '<span class="tag-pill tag-process">PO Create</span>';
                            if (!empty($assignment->can_approve_purchase_order)) echo '<span class="tag-pill tag-approve">PO Approve</span>';
                            if (!empty($assignment->can_view_purchase_order)) echo '<span class="tag-pill tag-sign">PO View</span>';
                            ?>
                        </td>
                        <td><?php echo htmlspecialchars($assignment->reports_to_name ?? '—'); ?></td>
                        <td class="text-right">
                            <a class="btn btn-default btn-xs" href="<?php echo admin_url('procurement_request/hierarchy?edit_assignment_id=' . (int) $assignment->id); ?>">Edit</a>
                            <a class="btn btn-danger btn-xs" onclick="return confirm('Delete this assignment?');" href="<?php echo admin_url('procurement_request/hierarchy/delete_assignment/' . (int) $assignment->id); ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="hierarchy-table-controls">
            <div class="pm-pagination-meta" id="meta-assignments"></div>
            <div class="rows-control">
                <label>Rows per page</label>
                <select id="per-page-assignments" class="form-control input-sm" style="width:70px;">
                    <option value="5">5</option><option value="10" selected>10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                </select>
                <div class="pm-pagination-links" id="links-assignments"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         TAB: OVERRIDES
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'overrides' ? 'active' : ''; ?>" id="tab-overrides">
        <p class="text-muted" style="margin:0 0 16px;">Overrides replace normal hierarchy resolution for specific conditions — program, office, document type, step code, or ABC amount range. Example: below ₱50,000 use Director; ₱50,000 and above use VP.</p>

        <div class="hierarchy-form-panel">
            <div class="form-title"><?php echo $edit_override ? 'Edit Routing Override' : 'Add New Override'; ?></div>
            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/save_override'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="override_id" value="<?php echo (int) ($edit_override->id ?? 0); ?>">
                <input type="hidden" name="_tab" value="overrides">

                <!-- Row 1: label + role + scope -->
                <div class="row">
                    <div class="col-md-4">
                        <label><?php echo $field_label('Override Label', 'A readable name, e.g. GASS Below 50k Approving Official.'); ?></label>
                        <input class="form-control input-sm" name="override[override_label]" placeholder="Override label" value="<?php echo htmlspecialchars($edit_override->override_label ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('PR Role', 'Which workflow role this override controls.'); ?></label>
                        <select class="form-control input-sm" name="override[role_code]">
                            <option value="">PR role</option>
                            <?php foreach ($pr_role_options as $role_code => $role_label): ?>
                                <option value="<?php echo htmlspecialchars($role_code); ?>" <?php echo ($edit_override->role_code ?? '') === $role_code ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Program', 'Optional. Limit to one program.'); ?></label>
                        <select class="form-control input-sm" name="override[program_id]">
                            <option value="">Any program</option>
                            <?php foreach ($programs as $program): ?>
                                <option value="<?php echo (int) $program->id; ?>" <?php echo (int) ($edit_override->program_id ?? 0) === (int) $program->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($program->program_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Office', 'Optional. Limit to one office.'); ?></label>
                        <select class="form-control input-sm" name="override[office_id]">
                            <option value="">Any office</option>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?php echo (int) $office->id; ?>" <?php echo (int) ($edit_override->office_id ?? 0) === (int) $office->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($office->office_name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Department', 'Optional. Limit to one department context.'); ?></label>
                        <select class="form-control input-sm" name="override[department_id]">
                            <option value="">Any department</option>
                            <?php foreach ($department_directory as $department): ?>
                                <option value="<?php echo (int) $department->id; ?>" <?php echo (int) ($edit_override->department_id ?? 0) === (int) $department->id ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($department->name); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Row 2: conditions + targets -->
                <div class="row" style="margin-top:8px;">
                    <div class="col-md-2">
                        <label><?php echo $field_label('Document Type', 'Optional. E.g. po, abstract, dv.'); ?></label>
                        <input class="form-control input-sm" name="override[document_type]" placeholder="po / abstract / dv" value="<?php echo htmlspecialchars($edit_override->document_type ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Step Code', 'Optional. E.g. po_approver.'); ?></label>
                        <input class="form-control input-sm" name="override[step_code]" placeholder="po_approver" value="<?php echo htmlspecialchars($edit_override->step_code ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Min ABC', 'Optional minimum ABC amount.'); ?></label>
                        <input type="number" step="0.01" class="form-control input-sm" name="override[min_abc]" placeholder="0.00" value="<?php echo htmlspecialchars($edit_override->min_abc ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Max ABC', 'Optional maximum ABC amount.'); ?></label>
                        <input type="number" step="0.01" class="form-control input-sm" name="override[max_abc]" placeholder="49999.99" value="<?php echo htmlspecialchars($edit_override->max_abc ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Target Staff', 'Force one exact staff member.'); ?></label>
                        <select class="form-control input-sm" name="override[target_staff_id]">
                            <option value="">Target staff</option>
                            <?php foreach ($staff_directory as $staff): ?>
                                <option value="<?php echo (int) $staff->staffid; ?>" <?php echo (int) ($edit_override->target_staff_id ?? 0) === (int) $staff->staffid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim($staff->firstname . ' ' . $staff->lastname)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Target Role', 'Point to a hierarchy role instead of one person.'); ?></label>
                        <select class="form-control input-sm" name="override[target_hierarchy_role_code]">
                            <option value="">Target role</option>
                            <?php foreach ($hierarchy_roles as $role): ?>
                                <option value="<?php echo htmlspecialchars($role->role_code); ?>" <?php echo ($edit_override->target_hierarchy_role_code ?? '') === $role->role_code ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($role->role_label); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <!-- Row 3: notes + sort + active -->
                <div class="row" style="margin-top:8px;">
                    <div class="col-md-7">
                        <label><?php echo $field_label('Notes', 'Optional explanation of why this override exists.'); ?></label>
                        <input class="form-control input-sm" name="override[notes]" placeholder="Notes" value="<?php echo htmlspecialchars($edit_override->notes ?? ''); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo $field_label('Sort Order', 'When multiple overrides match, lower values are checked first.'); ?></label>
                        <input type="number" class="form-control input-sm" name="override[sort_order]" placeholder="0" value="<?php echo htmlspecialchars($edit_override->sort_order ?? '0'); ?>">
                    </div>
                    <div class="col-md-3" style="padding-top:22px;">
                        <label><input type="checkbox" name="override[is_active]" value="1" <?php echo !isset($edit_override->is_active) || !empty($edit_override->is_active) ? 'checked' : ''; ?>> Active</label>
                    </div>
                </div>

                <div style="margin-top:10px;">
                    <button class="btn btn-success btn-sm">
                        <?php echo $edit_override ? 'Save Changes' : 'Add Override'; ?>
                    </button>
                    <?php if ($edit_override): ?>
                        <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy#tab-overrides'); ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="hierarchy-section-title">All Overrides</div>
        <div style="overflow-x:auto;">
        <table class="table table-bordered table-striped table-condensed" id="tbl-overrides">
            <thead>
                <tr>
                    <th>Label</th>
                    <th>PR Role</th>
                    <th>Scope (Program / Office / Dept)</th>
                    <th>ABC Range</th>
                    <th>Target</th>
                    <th class="text-right" style="width:120px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($overrides as $override): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($override->override_label); ?></td>
                        <td><span style="font-size:11px;"><?php echo htmlspecialchars($override->role_code); ?></span></td>
                        <td><span style="font-size:11px;"><?php echo htmlspecialchars(trim(($override->program_name ?? '') . ' ' . ($override->office_name ?? '') . ' ' . ($override->department_name ?? '')) ?: '—'); ?></span></td>
                        <td><span style="font-size:11px;"><?php echo htmlspecialchars(($override->min_abc !== null ? $override->min_abc : 'Any') . ' – ' . ($override->max_abc !== null ? $override->max_abc : 'Any')); ?></span></td>
                        <td><?php echo htmlspecialchars($override->target_staff_name ?: ($override->target_role_label ?? '—')); ?></td>
                        <td class="text-right">
                            <a class="btn btn-default btn-xs" href="<?php echo admin_url('procurement_request/hierarchy?edit_override_id=' . (int) $override->id); ?>">Edit</a>
                            <a class="btn btn-danger btn-xs" onclick="return confirm('Delete this override?');" href="<?php echo admin_url('procurement_request/hierarchy/delete_override/' . (int) $override->id); ?>">Delete</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="hierarchy-table-controls">
            <div class="pm-pagination-meta" id="meta-overrides"></div>
            <div class="rows-control">
                <label>Rows per page</label>
                <select id="per-page-overrides" class="form-control input-sm" style="width:70px;">
                    <option value="5">5</option><option value="10" selected>10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                </select>
                <div class="pm-pagination-links" id="links-overrides"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         TAB: USER ENROLLMENT
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'end_users' ? 'active' : ''; ?>" id="tab-end-users">
        <p class="text-muted" style="margin:0 0 16px;">Create login-ready end user accounts for procurement requestors, manage their email/password, and review the current status, enrollment flag, and hierarchy assignment for all staff accounts.</p>

        <div class="hierarchy-form-panel">
            <div class="form-title" style="display:flex; align-items:center; justify-content:space-between; gap:12px;">
                <span>Bulk Import End Users</span>
                <button type="button" class="btn btn-default btn-sm" data-toggle="collapse" data-target="#bulk-end-user-import-panel" aria-expanded="<?php echo !empty($end_user_import_results) ? 'true' : 'false'; ?>" aria-controls="bulk-end-user-import-panel">
                    <i class="fa fa-file-excel-o"></i> Toggle Import
                </button>
            </div>
            <div id="bulk-end-user-import-panel" class="collapse<?php echo !empty($end_user_import_results) ? ' in' : ''; ?>">
                <div class="hierarchy-mini-note" style="margin-bottom:12px;">
                    Upload an <code>.xlsx</code> or <code>.csv</code> file with these exact columns: <code>first_name</code>, <code>last_name</code>, <code>email_address</code>, <code>office</code>, <code>programs</code>.
                    New imported users will be created as active procurement end users with default password <code>Procurement123!</code>. Office and program values are validated only and are not assigned automatically.
                </div>
                <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/import_end_users'); ?>" enctype="multipart/form-data">
                    <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                    <div class="row">
                        <div class="col-md-6">
                            <label><?php echo $field_label('Import File', 'Upload a .xlsx or .csv file that follows the sample template format exactly.'); ?></label>
                            <input type="file" class="form-control input-sm" name="end_user_import_file" accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv">
                        </div>
                        <div class="col-md-6">
                            <div style="padding-top:24px; display:flex; gap:8px; flex-wrap:wrap;">
                                <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy/download_end_user_import_template'); ?>">
                                    <i class="fa fa-download"></i> Download Sample Excel
                                </a>
                                <button class="btn btn-info btn-sm">
                                    <i class="fa fa-upload"></i> Import Users
                                </button>
                            </div>
                        </div>
                    </div>
                </form>

                <?php if (!empty($end_user_import_results)): ?>
                    <div class="alert alert-<?php echo !empty($end_user_import_results['success_count']) ? 'success' : 'warning'; ?>" style="margin-top:14px; margin-bottom:12px;">
                        <strong>Import Summary:</strong>
                        Processed <strong><?php echo (int) ($end_user_import_results['total_rows'] ?? 0); ?></strong> row(s),
                        imported <strong><?php echo (int) ($end_user_import_results['success_count'] ?? 0); ?></strong>,
                        failed <strong><?php echo (int) ($end_user_import_results['failed_count'] ?? 0); ?></strong>.
                    </div>

                    <?php if (!empty($end_user_import_results['success_rows'])): ?>
                        <div class="hierarchy-section-title" style="margin-top:0;">Successful Imports</div>
                        <div style="overflow-x:auto; margin-bottom:14px;">
                            <table class="table table-bordered table-striped table-condensed">
                                <thead>
                                    <tr>
                                        <th>Row</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Office</th>
                                        <th>Programs</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($end_user_import_results['success_rows'] ?? []) as $success_row): ?>
                                        <tr>
                                            <td><?php echo (int) ($success_row['row_number'] ?? 0); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($success_row['first_name'] ?? '') . ' ' . ($success_row['last_name'] ?? ''))); ?></td>
                                            <td><?php echo htmlspecialchars($success_row['email_address'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($success_row['office'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($success_row['programs'] ?? ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($end_user_import_results['failed_rows'])): ?>
                        <div class="hierarchy-section-title" style="margin-top:0; display:flex; align-items:center; justify-content:space-between; gap:12px;">
                            <span>Failed Imports</span>
                            <a class="btn btn-warning btn-sm" href="<?php echo admin_url('procurement_request/hierarchy/download_failed_end_user_imports'); ?>">
                                <i class="fa fa-download"></i> Download Failed Rows
                            </a>
                        </div>
                        <div style="overflow-x:auto;">
                            <table class="table table-bordered table-striped table-condensed">
                                <thead>
                                    <tr>
                                        <th>Row</th>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Office</th>
                                        <th>Programs</th>
                                        <th>Error</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($end_user_import_results['failed_rows'] ?? []) as $failed_row): ?>
                                        <tr>
                                            <td><?php echo (int) ($failed_row['row_number'] ?? 0); ?></td>
                                            <td><?php echo htmlspecialchars(trim(($failed_row['first_name'] ?? '') . ' ' . ($failed_row['last_name'] ?? ''))); ?></td>
                                            <td><?php echo htmlspecialchars($failed_row['email_address'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($failed_row['office'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($failed_row['programs'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($failed_row['error'] ?? ''); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="hierarchy-form-panel">
            <div class="form-title"><?php echo $edit_end_user ? 'Edit End User Enrollment' : 'Enroll New End User'; ?></div>
            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/save_end_user'); ?>">
                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                <input type="hidden" name="end_user_id" value="<?php echo (int) ($edit_end_user->staffid ?? 0); ?>">
                <input type="hidden" name="_tab" value="end_users">

                <div class="row">
                    <div class="col-md-3">
                        <label><?php echo $field_label('First Name', 'Given name used on the account and in the UI.'); ?></label>
                        <input class="form-control input-sm" name="end_user[firstname]" value="<?php echo htmlspecialchars($edit_end_user->firstname ?? ''); ?>" placeholder="First name">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Last Name', 'Family name used on the account and in the UI.'); ?></label>
                        <input class="form-control input-sm" name="end_user[lastname]" value="<?php echo htmlspecialchars($edit_end_user->lastname ?? ''); ?>" placeholder="Last name">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Email Address', 'This email address will be used as the login username.'); ?></label>
                        <input type="email" class="form-control input-sm" name="end_user[email]" value="<?php echo htmlspecialchars($edit_end_user->email ?? ''); ?>" placeholder="name@example.com">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Current Assignment', 'Read-only summary of the active requestor-capable hierarchy assignment.'); ?></label>
                        <div class="form-control input-sm" style="height:auto; min-height:30px; background:#f8f9fa;">
                            <?php
                            $assignment_summary = trim((string) (($edit_end_user->program_names ?? '') . ' / ' . ($edit_end_user->office_names ?? '')), ' /');
                            echo htmlspecialchars($assignment_summary !== '' ? $assignment_summary : 'Not assigned yet');
                            ?>
                        </div>
                    </div>
                </div>

                <div class="row" style="margin-top:8px;">
                    <div class="col-md-3">
                        <label><?php echo $field_label('Password', $edit_end_user ? 'Optional on edit. Leave blank to keep the current password.' : 'Set the initial login password.'); ?></label>
                        <input type="password" class="form-control input-sm" name="end_user[password]" placeholder="<?php echo $edit_end_user ? 'Leave blank to keep current password' : 'Password'; ?>">
                    </div>
                    <div class="col-md-3">
                        <label><?php echo $field_label('Confirm Password', 'Must match the password field exactly.'); ?></label>
                        <input type="password" class="form-control input-sm" name="end_user[password_confirm]" placeholder="Re-enter password">
                    </div>
                    <div class="col-md-6">
                        <div class="hierarchy-mini-note" style="margin-top:24px;">
                            Use the reset button in the list below to restore any enrolled account password back to <code>Procurement123!</code>.
                        </div>
                    </div>
                </div>

                <div style="margin-top:10px;">
                    <button class="btn btn-success btn-sm">
                        <?php echo $edit_end_user ? 'Save Changes' : 'Enroll User'; ?>
                    </button>
                    <?php if ($edit_end_user): ?>
                        <a class="btn btn-default btn-sm" href="<?php echo admin_url('procurement_request/hierarchy?active_tab=end_users'); ?>">Cancel</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="hierarchy-section-title">All Staff Accounts</div>
        <div class="hierarchy-search-bar">
            <div class="search-input-wrap">
                <input type="text" class="form-control input-sm" id="search-end-users" placeholder="Search name, email, enrollment, program, office, or status">
            </div>
            <div class="text-muted" style="font-size:12px;">
                Search filters the visible list instantly across all shown columns.
            </div>
        </div>
        <div style="overflow-x:auto;">
        <table class="table table-bordered table-striped table-condensed" id="tbl-end-users">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Email / Login</th>
                    <th>Enrollment</th>
                    <th>Program</th>
                    <th>Office</th>
                    <th>Status</th>
                    <th style="width:110px;">Status Toggle</th>
                    <th>Password Reset</th>
                    <th class="text-right" style="width:140px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach (($end_users ?? []) as $end_user): ?>
                    <?php
                    $is_active_end_user = !empty($end_user->active);
                    $is_enrolled_end_user = !empty($end_user->is_enrolled_end_user);
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars(trim(($end_user->firstname ?? '') . ' ' . ($end_user->lastname ?? ''))); ?></td>
                        <td><?php echo htmlspecialchars($end_user->email ?? ''); ?></td>
                        <td>
                            <span class="label label-<?php echo $is_enrolled_end_user ? 'info' : 'default'; ?>">
                                <?php echo $is_enrolled_end_user ? 'Enrolled' : 'Not Enrolled'; ?>
                            </span>
                        </td>
                        <td><?php echo htmlspecialchars($end_user->program_names ?: 'Not assigned yet'); ?></td>
                        <td><?php echo htmlspecialchars($end_user->office_names ?: 'Not assigned yet'); ?></td>
                        <td>
                            <span class="label label-<?php echo $is_active_end_user ? 'success' : 'default'; ?>">
                                <?php echo $is_active_end_user ? 'Active' : 'Inactive'; ?>
                            </span>
                        </td>
                        <td class="text-center">
                            <form method="post" action="<?php echo admin_url('procurement_request/hierarchy/toggle_end_user_status/' . (int) $end_user->staffid); ?>" class="status-toggle-form">
                                <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                                <input type="hidden" name="is_active" value="<?php echo $is_active_end_user ? '0' : '1'; ?>">
                                <label class="status-switch" title="<?php echo $is_active_end_user ? 'Set user inactive' : 'Set user active'; ?>">
                                    <input type="checkbox" <?php echo $is_active_end_user ? 'checked' : ''; ?> onchange="if(confirm('<?php echo $is_active_end_user ? 'Set this user account to inactive?' : 'Set this user account to active?'; ?>')) { this.form.submit(); } else { this.checked = !this.checked; }">
                                    <span class="status-switch-slider"></span>
                                </label>
                            </form>
                        </td>
                        <td><code>Procurement123!</code></td>
                        <td class="text-right">
                            <a class="btn btn-default btn-xs" href="<?php echo admin_url('procurement_request/hierarchy?edit_end_user_id=' . (int) $end_user->staffid); ?>">Edit</a>
                            <a class="btn btn-warning btn-xs" onclick="return confirm('Reset this account password back to Procurement123!?');" href="<?php echo admin_url('procurement_request/hierarchy/reset_end_user_password/' . (int) $end_user->staffid); ?>">Reset Password</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        </div>
        <div class="hierarchy-table-controls">
            <div class="pm-pagination-meta" id="meta-end-users"></div>
            <div class="rows-control">
                <label>Rows per page</label>
                <select id="per-page-end-users" class="form-control input-sm" style="width:70px;">
                    <option value="5">5</option><option value="10" selected>10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                </select>
                <div class="pm-pagination-links" id="links-end-users"></div>
            </div>
        </div>
    </div>

    <!-- ================================================================
         TAB: RESOLUTION PREVIEW
    ================================================================ -->
    <div class="tab-pane <?php echo $active_tab === 'preview' ? 'active' : ''; ?>" id="tab-preview">
        <p class="text-muted" style="margin:0 0 16px;">Test who the system will resolve for a given workflow role before applying it to a live PR. Fill in the fields below and click Preview to see the result.</p>

        <form method="get" action="<?php echo admin_url('procurement_request/hierarchy'); ?>">
            <input type="hidden" name="program_id" value="<?php echo (int) ($filters['program_id'] ?? 0); ?>">
            <input type="hidden" name="office_id" value="<?php echo (int) ($filters['office_id'] ?? 0); ?>">
            <input type="hidden" name="active_tab" value="preview">

            <div class="row">
                <div class="col-md-3">
                    <label><?php echo $field_label('PR Role', 'The workflow role to test — e.g. Approving Official, VP, President, BAC Secretariat, Accounting, Budget, FMS.'); ?></label>
                    <select class="form-control" name="preview_role_code">
                        <option value="">Select role</option>
                        <?php foreach ($pr_role_options as $role_code => $role_label): ?>
                            <option value="<?php echo htmlspecialchars($role_code); ?>" <?php echo (($resolution_preview_filters['preview_role_code'] ?? '') === $role_code) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($role_label); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label><?php echo $field_label('Department', 'Optional. Use when routing depends on a specific department context.'); ?></label>
                    <select class="form-control" name="preview_department_id">
                        <option value="">Auto / none</option>
                        <?php foreach ($department_directory as $department): ?>
                            <option value="<?php echo (int) $department->id; ?>" <?php echo ((int) ($resolution_preview_filters['preview_department_id'] ?? 0) === (int) $department->id) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($department->name); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label><?php echo $field_label('Requestor', 'Optional. Use when the requestor affects routing (e.g. VP-to-President escalation).'); ?></label>
                    <select class="form-control" name="preview_requestor_staff_id">
                        <option value="">Optional</option>
                        <?php foreach ($staff_directory as $staff): ?>
                            <option value="<?php echo (int) $staff->staffid; ?>" <?php echo ((int) ($resolution_preview_filters['preview_requestor_staff_id'] ?? 0) === (int) $staff->staffid) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(trim($staff->firstname . ' ' . $staff->lastname)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label><?php echo $field_label('Document Type', 'Optional. E.g. po, abstract, dv.'); ?></label>
                    <input class="form-control" name="preview_document_type" value="<?php echo htmlspecialchars($resolution_preview_filters['preview_document_type'] ?? ''); ?>" placeholder="po / abstract / dv">
                </div>
                <div class="col-md-2">
                    <label><?php echo $field_label('Step Code', 'Optional. E.g. po_approver, vp_admin_or_admin.'); ?></label>
                    <input class="form-control" name="preview_step_code" value="<?php echo htmlspecialchars($resolution_preview_filters['preview_step_code'] ?? ''); ?>" placeholder="po_approver">
                </div>
            </div>
            <div class="row" style="margin-top:10px;">
                <div class="col-md-3">
                    <label><?php echo $field_label('ABC Amount', 'Optional. Important for threshold-based overrides (e.g. below 50,000 vs 50,000 and above).'); ?></label>
                    <input type="number" step="0.01" class="form-control" name="preview_abc_amount" value="<?php echo htmlspecialchars($resolution_preview_filters['preview_abc_amount'] ?? ''); ?>" placeholder="50000">
                </div>
                <div class="col-md-9" style="padding-top:24px;">
                    <button class="btn btn-info">Preview Resolution</button>
                    <a class="btn btn-default" href="<?php echo admin_url('procurement_request/hierarchy#tab-preview'); ?>">Clear</a>
                </div>
            </div>
        </form>

        <?php if (!empty($resolution_preview)): ?>
            <hr>
            <div class="panel_s" style="margin-top:10px;">
                <div class="panel-body">
                    <div class="alert alert-<?php echo !empty($resolution_preview['staff_id']) ? 'success' : 'warning'; ?>" style="margin-bottom:14px;">
                        <strong><?php echo !empty($resolution_preview['staff_id']) ? 'Resolved' : 'Not Resolved'; ?>:</strong>
                        <?php echo htmlspecialchars($resolution_preview['note'] ?: 'No resolution note available.'); ?>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <div style="font-size:12px; color:#777; margin-bottom:2px;">Resolved Staff</div>
                            <strong><?php echo htmlspecialchars($resolution_preview['staff_name'] ?: 'No match'); ?></strong>
                        </div>
                        <div class="col-md-2">
                            <div style="font-size:12px; color:#777; margin-bottom:2px;">Staff ID</div>
                            <strong><?php echo (int) ($resolution_preview['staff_id'] ?? 0); ?></strong>
                        </div>
                        <div class="col-md-2">
                            <div style="font-size:12px; color:#777; margin-bottom:2px;">Source</div>
                            <strong><?php echo htmlspecialchars($resolution_preview['source'] ?: '—'); ?></strong>
                        </div>
                        <div class="col-md-2">
                            <div style="font-size:12px; color:#777; margin-bottom:2px;">Program / Office</div>
                            <strong><?php echo (int) ($resolution_preview['program_id'] ?? 0); ?> / <?php echo (int) ($resolution_preview['office_id'] ?? 0); ?></strong>
                        </div>
                        <div class="col-md-3">
                            <div style="font-size:12px; color:#777; margin-bottom:2px;">Position</div>
                            <strong><?php echo htmlspecialchars($resolution_preview['staff_position'] ?: '—'); ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

</div><!-- .tab-content -->

<!-- ================================================================
     HELP MODAL
================================================================ -->
<div class="modal fade" id="hierarchyHelpModal" tabindex="-1" role="dialog" aria-labelledby="hierarchyHelpModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="hierarchyHelpModalLabel">Hierarchy Guide and Examples</h4>
            </div>
            <div class="modal-body">
                <p>This page controls how the system decides who can process, approve, and sign PPMP and Purchase Request documents.</p>

                <h4>1. Program</h4>
                <p>A program is the top grouping for approval routing.</p>
                <p><strong>Example:</strong> <code>GASS</code>, <code>Academic</code>, <code>UBAC / OUP</code>, <code>VPAA</code>, and <code>Research</code> can each be created as separate programs.</p>
                <p><strong>Parent program:</strong> if a VP-level program should escalate to the President, that program can point to <code>UBAC / OUP</code> as its parent.</p>

                <h4>2. Office</h4>
                <p>An office is the actual working unit under a program.</p>
                <p><strong>Example:</strong> <code>Procurement Office</code>, <code>BAC Secretariat Office</code>, <code>Accounting Office</code>, and <code>Budget Office</code> are offices. One office may belong to more than one program.</p>

                <h4>3. Staff Office Assignment</h4>
                <p>This connects a staff member to an office with a hierarchy role and reporting line.</p>
                <p><strong>Example:</strong> <em>Ronnie L. Gutierrez</em> can be assigned to Procurement Office as <code>office_head</code>, and also to BAC Secretariat Office if he leads both.</p>
                <p><strong>Reports To:</strong> <em>Jonjon N. Licudan</em> can report to <em>Ronnie L. Gutierrez</em>, who reports to <em>Cheryl G. Ramos</em>.</p>

                <h4>4. Participation Tags</h4>
                <p>Tags decide what a staff member is allowed to do in the workflow.</p>
                <ul>
                    <li><strong>Can Process PR</strong> — focal person who helps prepare documents</li>
                    <li><strong>Can Approve PR</strong> — approver role in workflow steps</li>
                    <li><strong>Can Sign Documents</strong> — appears as a signatory on printouts</li>
                    <li><strong>Can Be Requestor</strong> — can create PPMP / PR requests</li>
                    <li><strong>Force Requestor Signing</strong> — requestor must still sign RFQ, Abstract, PO, etc.</li>
                </ul>

                <h4>5. Resolution Preview</h4>
                <p>Use the Preview tab to simulate who the system will pick before testing a live PR.</p>
                <p><strong>Example:</strong> choose <code>ROLE_APPROVING_OFFICIAL</code>, enter ABC Amount <code>45000</code>, and confirm it resolves to the correct staff member for the below-50k path.</p>

                <h4>6. Overrides</h4>
                <p>Overrides handle special cases that the normal hierarchy cannot cover alone.</p>
                <p><strong>Example:</strong> create an override labeled <em>GASS Below 50k Approving Official</em> with role <code>ROLE_APPROVING_OFFICIAL</code>, program <code>GASS</code>, max ABC <code>49999.99</code>, target staff <em>Cheryl G. Ramos</em>. Then create a second override for 50,000 and above targeting <em>Ariel G. Mactal</em>.</p>

                <h4>7. How To Set Up One Complete Chain</h4>
                <ol>
                    <li>Create the program <strong>GASS</strong> in the Programs tab.</li>
                    <li>Create offices <strong>Procurement Office</strong> and <strong>BAC Secretariat Office</strong> in the Offices tab and assign them to GASS.</li>
                    <li>Add <strong>Ronnie L. Gutierrez</strong> as office head in the Assignments tab.</li>
                    <li>Add <strong>Jonjon N. Licudan</strong> to Procurement Office with processing and signing access.</li>
                    <li>Add <strong>Raymond P. Gelacio</strong> to BAC Secretariat with processing access.</li>
                    <li>Add threshold-based overrides in the Overrides tab.</li>
                    <li>Use the Preview tab to verify resolution, then test a real PR in Diagnostics.</li>
                </ol>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================================================================
     CLIENT-SIDE PAGINATION
================================================================ -->
<script>
(function () {
    'use strict';

    var assignmentToggle = document.getElementById('assignmentFormToggle');
    var assignmentBody = document.getElementById('assignmentFormBody');
    var processPrCheckbox = document.getElementById('assignment-can-process-pr');
    var rfqWorkspaceCheckbox = document.getElementById('assignment-can-access-rfq-workspace');
    var rfqSettingsSections = Array.prototype.slice.call(document.querySelectorAll('.hierarchy-rfq-settings'));
    var officeNameInput = document.getElementById('hierarchy-office-name');
    var officeCodeInput = document.getElementById('hierarchy-office-code');
    var officeCodeTouched = !!(officeCodeInput && officeCodeInput.value.trim() !== '');

    function setAssignmentAccordion(open) {
        if (!assignmentToggle || !assignmentBody) {
            return;
        }
        assignmentToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        assignmentBody.classList.toggle('is-open', open);
    }

    function syncRfqSettingsVisibility() {
        var show = !!((processPrCheckbox && processPrCheckbox.checked) || (rfqWorkspaceCheckbox && rfqWorkspaceCheckbox.checked));
        rfqSettingsSections.forEach(function (section) {
            section.hidden = !show;
        });
    }

    if (assignmentToggle) {
        assignmentToggle.addEventListener('click', function () {
            setAssignmentAccordion(this.getAttribute('aria-expanded') !== 'true');
        });
    }

    if (processPrCheckbox) {
        processPrCheckbox.addEventListener('change', syncRfqSettingsVisibility);
    }

    if (rfqWorkspaceCheckbox) {
        rfqWorkspaceCheckbox.addEventListener('change', syncRfqSettingsVisibility);
    }

    syncRfqSettingsVisibility();

    function normalizeOfficeCode(value) {
        return String(value || '')
            .toUpperCase()
            .replace(/[^A-Z0-9]/g, '')
            .slice(0, 3);
    }

    function deriveOfficeCodeFromName(name) {
        var normalized = String(name || '')
            .toUpperCase()
            .replace(/[^A-Z0-9 ]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
        if (!normalized) {
            return '';
        }

        var tokens = normalized.split(' ').filter(Boolean);
        var stopwords = { OF: true, THE: true, AND: true, FOR: true, NG: true, SA: true, NA: true };
        var preferred = tokens.filter(function (token) {
            return !stopwords[token];
        });
        if (!preferred.length) {
            preferred = tokens;
        }

        var code = '';
        if (preferred.length >= 3) {
            code = preferred.slice(0, 3).map(function (token) {
                return token.charAt(0);
            }).join('');
        } else if (preferred.length === 2) {
            code = preferred[0].slice(0, 2) + preferred[1].charAt(0);
        } else {
            code = preferred[0].slice(0, 3);
        }

        var fallback = preferred.join('');
        return normalizeOfficeCode((code + fallback + 'OFF').slice(0, 6));
    }

    if (officeCodeInput) {
        officeCodeInput.addEventListener('input', function () {
            this.value = normalizeOfficeCode(this.value);
            officeCodeTouched = this.value.trim() !== '';
        });
        officeCodeInput.addEventListener('blur', function () {
            this.value = normalizeOfficeCode(this.value);
        });
    }

    if (officeNameInput && officeCodeInput) {
        officeNameInput.addEventListener('input', function () {
            if (officeCodeTouched) {
                return;
            }
            officeCodeInput.value = deriveOfficeCodeFromName(this.value);
        });

        if (!officeCodeTouched && officeNameInput.value.trim() !== '') {
            officeCodeInput.value = deriveOfficeCodeFromName(officeNameInput.value);
        }
    }

    function initTablePagination(tableId, perPageId, metaId, linksId, searchId) {
        var tbody  = document.querySelector('#' + tableId + ' tbody');
        if (!tbody) { return; }
        var allRows    = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var perPageEl  = document.getElementById(perPageId);
        var metaEl     = document.getElementById(metaId);
        var linksEl    = document.getElementById(linksId);
        var searchEl   = searchId ? document.getElementById(searchId) : null;
        var currentPage = 1;

        function getFilteredRows() {
            if (!searchEl) {
                return allRows;
            }
            var query = (searchEl.value || '').toLowerCase().trim();
            if (query === '') {
                return allRows;
            }
            return allRows.filter(function (row) {
                return (row.textContent || '').toLowerCase().indexOf(query) !== -1;
            });
        }

        function render() {
            var filteredRows = getFilteredRows();
            var perPage    = parseInt(perPageEl.value, 10);
            var total      = filteredRows.length;
            var totalPages = Math.max(1, Math.ceil(total / perPage));
            currentPage    = Math.min(currentPage, totalPages);
            var start      = (currentPage - 1) * perPage;
            var end        = Math.min(start + perPage, total);

            allRows.forEach(function (row) {
                row.style.display = 'none';
            });
            filteredRows.forEach(function (row, idx) {
                row.style.display = (idx >= start && idx < end) ? '' : 'none';
            });

            // Meta text
            if (total === 0) {
                metaEl.textContent = 'No records found.';
            } else {
                metaEl.textContent = 'Showing ' + (start + 1) + '\u2013' + end + ' of ' + total + ' record' + (total !== 1 ? 's' : '');
            }

            // Page links
            linksEl.innerHTML = '';
            if (totalPages <= 1) { return; }

            // Prev button
            var prev = document.createElement('a');
            prev.className = 'btn btn-xs ' + (currentPage === 1 ? 'btn-default disabled' : 'btn-default');
            prev.innerHTML = '&laquo;';
            prev.href      = '#';
            if (currentPage > 1) {
                prev.addEventListener('click', function (e) { e.preventDefault(); currentPage--; render(); });
            }
            linksEl.appendChild(prev);

            // Page number buttons (show max 7, with ellipsis)
            var showPages = [];
            for (var p = 1; p <= totalPages; p++) {
                if (p === 1 || p === totalPages || (p >= currentPage - 2 && p <= currentPage + 2)) {
                    showPages.push(p);
                }
            }
            var prev_p = null;
            showPages.forEach(function (p) {
                if (prev_p !== null && p - prev_p > 1) {
                    var dots = document.createElement('span');
                    dots.textContent = '\u2026';
                    dots.style.cssText = 'padding:0 4px; font-size:12px; color:#999; line-height:24px; display:inline-block;';
                    linksEl.appendChild(dots);
                }
                var btn = document.createElement('a');
                btn.className = 'btn btn-xs ' + (p === currentPage ? 'btn-primary' : 'btn-default');
                btn.textContent = p;
                btn.href        = '#';
                (function (page) {
                    btn.addEventListener('click', function (e) {
                        e.preventDefault();
                        currentPage = page;
                        render();
                    });
                }(p));
                linksEl.appendChild(btn);
                prev_p = p;
            });

            // Next button
            var next = document.createElement('a');
            next.className = 'btn btn-xs ' + (currentPage === totalPages ? 'btn-default disabled' : 'btn-default');
            next.innerHTML = '&raquo;';
            next.href      = '#';
            if (currentPage < totalPages) {
                next.addEventListener('click', function (e) { e.preventDefault(); currentPage++; render(); });
            }
            linksEl.appendChild(next);
        }

        perPageEl.addEventListener('change', function () { currentPage = 1; render(); });
        if (searchEl) {
            searchEl.addEventListener('input', function () { currentPage = 1; render(); });
        }
        render();
    }

    // Initialize hierarchy admin tables
    initTablePagination('tbl-programs',    'per-page-programs',    'meta-programs',    'links-programs');
    initTablePagination('tbl-offices',     'per-page-offices',     'meta-offices',     'links-offices');
    initTablePagination('tbl-assignments', 'per-page-assignments', 'meta-assignments', 'links-assignments');
    initTablePagination('tbl-overrides',   'per-page-overrides',   'meta-overrides',   'links-overrides');
    initTablePagination('tbl-end-users',   'per-page-end-users',   'meta-end-users',   'links-end-users', 'search-end-users');
}());
</script>

</div></div>
<?php init_tail(); ?>
