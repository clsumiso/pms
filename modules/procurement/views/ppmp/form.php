<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$is_edit    = isset($ppmp) && $ppmp;
$ppmp_id    = $is_edit ? $ppmp->id : 0;
$can_edit   = isset($can_edit) ? $can_edit : true;
$is_common  = $ppmp_type === 'common';
$type_label = $is_common ? _l('procurement_ppmp_type_common') : _l('procurement_ppmp_type_supplemental');
$ext_list   = implode(', ', array_map(function($e){ return strtoupper($e['extension']); }, $allowed_extensions));
$ext_accept = implode(',', array_map(function($e){ return '.' . $e['extension']; }, $allowed_extensions));
$allowed_extension_labels = array_map(function($e){ return strtoupper($e['extension']); }, $allowed_extensions);
$allowed_extensions_text = !empty($allowed_extension_labels) ? implode(', ', $allowed_extension_labels) : 'Use procurement settings to define allowed extensions';
$resolved_department_name = !empty($department_context['department_name'])
    ? $department_context['department_name']
    : ($is_edit ? ($ppmp->department_name ?? '') : '');
$resolved_department_id = !empty($department_context['department_id'])
    ? (int) $department_context['department_id']
    : ($is_edit ? (int) ($ppmp->department_id ?? 0) : 0);
$display_cost_center = $is_edit ? ($ppmp->cost_center ?? '') : ($generated_cost_center ?? '');
$project_titles = isset($project_titles) && is_array($project_titles) ? $project_titles : [];
$project_title_prefixes = isset($project_title_prefixes) && is_array($project_title_prefixes) ? $project_title_prefixes : [];
$fund_sources = isset($fund_sources) && is_array($fund_sources) ? $fund_sources : [];
$fund_source_lookup = [];
$selected_parent_fund_source_id = 0;
$selected_child_fund_source_id = 0;
$selected_fund_source_code = '';
foreach ($fund_sources as $fund_source_row) {
    $fund_source_lookup[(int) ($fund_source_row['id'] ?? 0)] = $fund_source_row;
}
if ($is_edit && !empty($ppmp->fund_source_id) && isset($fund_source_lookup[(int) $ppmp->fund_source_id])) {
    $selected_fund_source_row = $fund_source_lookup[(int) $ppmp->fund_source_id];
    $selected_parent_fund_source_id = !empty($selected_fund_source_row['parent_id'])
        ? (int) $selected_fund_source_row['parent_id']
        : (int) ($selected_fund_source_row['id'] ?? 0);
    $selected_child_fund_source_id = !empty($selected_fund_source_row['parent_id'])
        ? (int) ($selected_fund_source_row['id'] ?? 0)
        : 0;
    $selected_fund_source_code = (string) ($selected_fund_source_row['code'] ?? '');
}
$selected_project_title_id = 0;
$custom_project_title_value = $is_edit ? (string) ($ppmp->project_purpose ?? '') : '';
$selected_project_title_prefix_id = 0;
$custom_project_title_purpose_value = '';
$resolved_general_description_id = isset($resolved_general_description_id) ? (int) $resolved_general_description_id : 0;
foreach ($project_titles as $project_title_option) {
    if (trim((string) ($project_title_option['name'] ?? '')) === trim($custom_project_title_value)) {
        $selected_project_title_id = (int) ($project_title_option['id'] ?? 0);
        $custom_project_title_value = '';
        break;
    }
}
if ($custom_project_title_value !== '' && !empty($project_title_prefixes)) {
    $prefix_match_candidates = $project_title_prefixes;
    usort($prefix_match_candidates, function ($left, $right) {
        return strlen(trim((string) ($right['name'] ?? ''))) <=> strlen(trim((string) ($left['name'] ?? '')));
    });

    foreach ($prefix_match_candidates as $project_title_prefix_option) {
        $prefix_name = trim((string) ($project_title_prefix_option['name'] ?? ''));
        if ($prefix_name === '') {
            continue;
        }
        if (stripos($custom_project_title_value, $prefix_name) !== 0) {
            continue;
        }

        $selected_project_title_prefix_id = (int) ($project_title_prefix_option['id'] ?? 0);
        $custom_project_title_purpose_value = trim((string) substr($custom_project_title_value, strlen($prefix_name)));
        break;
    }
}
if ($custom_project_title_value !== '' && $custom_project_title_purpose_value === '') {
    $custom_project_title_purpose_value = $custom_project_title_value;
}
?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php require_once dirname(__DIR__) . '/partials/workflow_template.php'; ?>
<div id="wrapper">
<div class="content">

    <?php
    $form_badge = $is_common
        ? '<span class="pm-badge pm-badge-review" style="font-size:11px; vertical-align:middle; margin-left:6px;">Common Use Items (CSE)</span>'
        : '<span class="pm-badge pm-badge-pending" style="font-size:11px; vertical-align:middle; margin-left:6px;">Supplemental / Non-CSE Items</span>';
    echo procurement_page_header(array(
        'title' => ($is_edit ? 'Edit' : 'New') . ' PPMP / Supplemental PPMP Request',
        'subtitle' => 'Procurement overview for form entry, line items, and attachments',
        'icon' => 'fa-plus-circle',
        'actions' => procurement_workflow_button_html() . ' <a href="' . admin_url('procurement/ppmp') . '" class="btn btn-sm"><i class="fa fa-arrow-left"></i> Back to List</a>'
    ));
    ?>
    <div style="margin-top:-12px;margin-bottom:16px;"><?php echo $form_badge; ?></div>

    <?php if ($is_edit && $ppmp->overall_status === 'returned'): ?>
    <div class="pm-alert-banner" style="border-left-color:#e74c3c; background:#fdf0ef;">
        <i class="fa fa-exclamation-triangle" style="color:#e74c3c;"></i>
        <strong>This PPMP has been returned.</strong> Please review the comments, make changes, and re-submit.
    </div>
    <?php endif; ?>

    <?php if (isset($department_context['success']) && !$department_context['success']): ?>
    <div class="pm-alert-banner" style="border-left-color:#d27b20; background:#fff8ef;">
        <i class="fa fa-warning" style="color:#d27b20;"></i>
        <strong>Department mapping required.</strong> <?php echo htmlspecialchars($department_context['message'] ?? 'No requestor office mapping is available.'); ?>
    </div>
    <?php endif; ?>

    <div id="ppmpFormWrap" data-ppmp-id="<?php echo $ppmp_id; ?>" data-ppmp-type="<?php echo $ppmp_type; ?>">

    <!-- ═══════════════════════════════════════════════════════
         SECTION 1: General Information
         ═══════════════════════════════════════════════════════ -->
    <div class="pm-panel">
        <div class="pm-panel-header"><i class="fa fa-info-circle"></i> General Information</div>
        <div class="pm-panel-body">

            <div style="border-left:3px solid var(--pm-green-mid); padding-left:12px; margin-bottom:16px;">
                <strong style="font-size:13px; color:var(--pm-gray-800);">Document Details</strong>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Type <span class="text-danger">*</span></label>
                        <select class="form-control" disabled>
                            <option><?php echo $is_common ? 'PPMP (Common Use Items)' : 'Supplemental PPMP (Non-CSE Items)'; ?></option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Fiscal Year <span class="text-danger">*</span></label>
                        <select class="form-control" disabled>
                            <option><?php echo date('Y'); ?></option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Cost Center</label>
                        <input type="text" class="form-control" id="cost_center" value="<?php echo htmlspecialchars($display_cost_center); ?>" readonly style="background:#f8f9fa;" />
                        <small class="text-muted">Generated automatically from the next running sequence and your department abbreviation.</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label>Project / Procurement Title <span class="text-danger">*</span></label>
                        <select class="form-control" id="project_title_option" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select from managed titles --</option>
                            <?php foreach ($project_titles as $project_title_option): ?>
                            <option value="<?php echo (int) $project_title_option['id']; ?>"
                                    data-title="<?php echo htmlspecialchars((string) ($project_title_option['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                    <?php echo $selected_project_title_id === (int) ($project_title_option['id'] ?? 0) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars(character_limiter((string) ($project_title_option['name'] ?? ''), 160)); ?>
                            </option>
                            <?php endforeach; ?>
                            <option value="__custom__" <?php echo $custom_project_title_value !== '' ? 'selected' : ''; ?>>Other / Manual Input</option>
                        </select>
                        <div id="projectTitleBuilderWrap" style="margin-top:10px;<?php echo $custom_project_title_value !== '' ? '' : 'display:none;'; ?>">
                            <div class="row">
                                <div class="col-md-5">
                                    <label style="font-size:12px;">Project Title <span class="text-danger">*</span></label>
                                    <select class="form-control" id="project_title_prefix_id" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                                        <option value="">-- Select project title --</option>
                                        <?php foreach ($project_title_prefixes as $project_title_prefix_option): ?>
                                        <option value="<?php echo (int) ($project_title_prefix_option['id'] ?? 0); ?>"
                                                data-title="<?php echo htmlspecialchars((string) ($project_title_prefix_option['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                <?php echo $selected_project_title_prefix_id === (int) ($project_title_prefix_option['id'] ?? 0) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars((string) ($project_title_prefix_option['name'] ?? '')); ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-7">
                                    <label style="font-size:12px;">Purpose <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="project_title_purpose"
                                           value="<?php echo htmlspecialchars($custom_project_title_purpose_value); ?>"
                                           placeholder="Enter the specific purpose"
                                           <?php echo !$can_edit ? 'disabled' : ''; ?> />
                                </div>
                            </div>
                        </div>
                        <input type="hidden" id="project_purpose"
                               value="<?php echo $is_edit ? htmlspecialchars($ppmp->project_purpose) : ''; ?>" />
                        <input type="hidden" id="project_title_mode" value="<?php echo $custom_project_title_value !== '' ? 'custom' : 'catalog'; ?>" />
                        <small class="text-muted">Choose from the managed list or select `Other / Manual Input` to build the final title from `Project Title + Purpose`.</small>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label>Department / Office <span class="text-danger">*</span></label>
                        <input type="hidden" id="department_id" value="<?php echo (int) $resolved_department_id; ?>" />
                        <input type="hidden" id="general_description_id" value="<?php echo (int) $resolved_general_description_id; ?>" />
                        <input type="text" class="form-control" value="<?php echo htmlspecialchars($resolved_department_name ?: 'Department mapping not available'); ?>" readonly style="background:#f8f9fa;" />
                        <small class="text-muted">Automatically captured from the end user office record.</small>
                    </div>
                </div>
            </div>

            <!-- Mode of Procurement -->
            <div style="border-left:3px solid var(--pm-gold); padding-left:12px; margin:20px 0 10px;">
                <strong style="font-size:13px; color:var(--pm-gray-800);">Mode of Procurement</strong>
            </div>
            <div class="pm-doc-notice" style="background:#fff8e1; border-color:#ffe082; color:#6d4c00;">
                <i class="fa fa-lock"></i> This field will be <strong>locked after submission</strong> and determined by BAC Secretariat.
            </div>

            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label>Mode of Procurement <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="mode_of_procurement_id" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- To be determined by BAC --</option>
                            <?php foreach ($procurement_modes as $pm): ?>
                            <option value="<?php echo $pm['id']; ?>" <?php echo ($is_edit && $ppmp->mode_of_procurement_id == $pm['id']) ? 'selected' : ''; ?>>
                                <?php echo $pm['name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Start Procurement <span class="text-danger">*</span></label>
                        <input type="text" class="form-control datepicker" id="start_procurement"
                               value="<?php echo $is_edit ? _d($ppmp->start_procurement) : ''; ?>"
                               <?php echo !$can_edit ? 'disabled' : ''; ?> />
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>End Procurement <span class="text-danger">*</span></label>
                        <input type="text" class="form-control datepicker" id="end_procurement"
                               value="<?php echo $is_edit ? _d($ppmp->end_procurement) : ''; ?>"
                               <?php echo !$can_edit ? 'disabled' : ''; ?> />
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Category <span class="text-danger">*</span></label>
                        <select class="form-control selectpicker" id="category_id" data-live-search="true" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select --</option>
                            <?php foreach ($categories as $c): ?>
                            <option value="<?php echo $c['id']; ?>" <?php echo ($is_edit && $ppmp->category_id == $c['id']) ? 'selected' : ''; ?>><?php echo $c['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Project Type <span class="text-danger">*</span></label>
                        <select class="form-control" id="project_type_id" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select --</option>
                            <?php foreach ($project_types as $pt): ?>
                            <option value="<?php echo $pt['id']; ?>" <?php echo ($is_edit && $ppmp->project_type_id == $pt['id']) ? 'selected' : ''; ?>><?php echo $pt['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group">
                        <label>Pre-Procurement Conf. <span class="text-danger">*</span></label>
                        <select class="form-control" id="pre_procurement_conference" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select --</option>
                            <?php foreach ($pre_procurement_options as $opt): ?>
                            <option value="<?php echo trim($opt); ?>" <?php echo ($is_edit && $ppmp->pre_procurement_conference == trim($opt)) ? 'selected' : ''; ?>><?php echo trim($opt); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Parent Fund Source <span class="text-danger">*</span></label>
                        <select class="form-control" id="fund_source_parent_id" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select Parent Fund --</option>
                            <?php foreach ($fund_sources as $fs): ?>
                                <?php if (!empty($fs['parent_id'])) { continue; } ?>
                                <option value="<?php echo (int) $fs['id']; ?>" <?php echo $selected_parent_fund_source_id === (int) $fs['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars((string) ($fs['name'] ?? '')); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">Select the main funding bucket first.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Child Fund Source</label>
                        <select class="form-control" id="fund_source_child_id" <?php echo !$can_edit ? 'disabled' : ''; ?>>
                            <option value="">-- Select Child Fund (if required) --</option>
                        </select>
                        <input type="hidden" id="fund_source_id" value="<?php echo $is_edit ? (int) ($ppmp->fund_source_id ?? 0) : 0; ?>" />
                        <small class="text-muted" id="fundSourceSelectionHelp">If no child fund source exists, the parent fund itself will be used.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Expected Delivery <span class="text-danger">*</span></label>
                        <input type="text" class="form-control datepicker" id="expected_delivery"
                               value="<?php echo $is_edit ? _d($ppmp->expected_delivery) : ''; ?>"
                               <?php echo !$can_edit ? 'disabled' : ''; ?> />
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Selected Fund Code</label>
                        <input type="text" class="form-control" id="fund_source_code_preview"
                               value="<?php echo htmlspecialchars($selected_fund_source_code); ?>"
                               readonly style="background:#f8f9fa;" />
                        <small class="text-muted">This code will prefix the fund sequence in the generated PPMP number.</small>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label>Estimated Budget (&#8369;)</label>
                        <input type="number" step="0.01" min="0" class="form-control" id="estimated_budget"
                               value="<?php echo $is_edit ? number_format((float) ($ppmp->total_amount ?: $ppmp->estimated_budget), 2, '.', '') : '0.00'; ?>"
                               readonly style="background:#f8f9fa;" />
                        <small class="text-muted">Automatically computed from the total amount of the items added.</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         SECTION 2: Line Items (ALWAYS visible)
         ═══════════════════════════════════════════════════════ -->
    <div class="pm-panel">
        <div class="pm-panel-header">
            <span><i class="fa fa-cubes"></i> Line Items</span>
            <?php if ($can_edit): ?>
            <button type="button" class="btn btn-sm" style="background:#27ae60; color:#fff; border:none; font-weight:700; font-size:12px;" id="btnOpenAddItem">
                <i class="fa fa-plus"></i> Add Item
            </button>
            <?php endif; ?>
        </div>
        <div class="pm-panel-body-flush">
            <table class="pm-items-table" id="lineItemsTable">
                <thead>
                    <tr>
                        <th style="width:14%;">Item Code</th>
                        <th>Item / Description</th>
                        <th style="width:8%;">Unit</th>
                        <th style="width:7%;">Qty</th>
                        <th style="width:12%;">Unit Cost (&#8369;)</th>
                        <th style="width:13%;">Total (&#8369;)</th>
                        <?php if ($can_edit): ?><th style="width:8%;"></th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="lineItemsBody">
                    <?php if ($is_edit && !empty($items)): ?>
                    <?php foreach ($items as $idx => $item):
                        $item_name = $is_common ? ($item['item_description'] ?? '—') : ($item['product_name'] ?? '—');
                        $item_code = $is_common ? ('IT-' . str_pad($item['item_id'], 3, '0', STR_PAD_LEFT)) : ($item['product_variant'] ?: 'SP-' . str_pad($item['id'], 3, '0', STR_PAD_LEFT));
                        $item_unit = $is_common ? ($item['group_name'] ?? 'Unit') : ($item['unit'] ?? 'Unit');
                        $item_description = !$is_common && !empty($item['product_description']) ? $item['product_description'] : '';
                        $item_source_link = !$is_common && !empty($item['source_link']) ? $item['source_link'] : '';
                        $item_variant = !$is_common && !empty($item['product_variant']) ? $item['product_variant'] : '';
                        $item_remarks = !$is_common && !empty($item['remarks']) ? $item['remarks'] : '';
                        $item_attachment_count = !$is_common ? (int) ($item['attachment_count'] ?? 0) : 0;
                    ?>
                    <tr data-item-id="<?php echo $item['id']; ?>">
                        <td><input type="text" class="form-control input-sm" value="<?php echo htmlspecialchars($item_code); ?>" readonly style="background:#f8f9fa;" /></td>
                        <td>
                            <div class="pm-line-item-name"><?php echo htmlspecialchars($item_name); ?></div>
                            <?php if (!empty($item_description)): ?>
                            <div class="pm-line-item-meta"><?php echo nl2br(htmlspecialchars($item_description)); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($item_source_link)): ?>
                            <a href="<?php echo htmlspecialchars($item_source_link); ?>" target="_blank" rel="noopener" class="pm-line-item-link">
                                <i class="fa fa-link"></i> View Source Link
                            </a>
                            <?php endif; ?>
                            <?php if ($item_attachment_count > 0): ?>
                            <div class="pm-line-item-meta" style="margin-top:6px;">
                                <i class="fa fa-paperclip"></i> <?php echo $item_attachment_count; ?> item attachment<?php echo $item_attachment_count > 1 ? 's' : ''; ?> saved
                            </div>
                            <?php endif; ?>
                        </td>
                        <td><input type="text" class="form-control input-sm" value="<?php echo htmlspecialchars($item_unit); ?>" readonly style="background:#f8f9fa;" /></td>
                        <td><input type="number" class="form-control input-sm line-qty" value="<?php echo $item['quantity']; ?>" min="1" data-id="<?php echo $item['id']; ?>" /></td>
                        <td><input type="number" class="form-control input-sm" value="<?php echo $item['unit_price']; ?>" readonly style="background:#f8f9fa;" /></td>
                        <td style="text-align:right; font-weight:600; padding-right:14px;"><?php echo number_format($item['total_price'], 2); ?></td>
                        <?php if ($can_edit): ?>
                        <td style="text-align:center;">
                            <?php if (!$is_common): ?>
                            <button
                                type="button"
                                class="btn btn-default btn-xs btn-edit-supplemental-item"
                                data-id="<?php echo $item['id']; ?>"
                                data-product-name="<?php echo htmlspecialchars($item_name, ENT_QUOTES, 'UTF-8'); ?>"
                                data-product-variant="<?php echo htmlspecialchars($item_variant, ENT_QUOTES, 'UTF-8'); ?>"
                                data-description="<?php echo htmlspecialchars($item_description, ENT_QUOTES, 'UTF-8'); ?>"
                                data-quantity="<?php echo (int) $item['quantity']; ?>"
                                data-unit="<?php echo htmlspecialchars($item_unit, ENT_QUOTES, 'UTF-8'); ?>"
                                data-unit-price="<?php echo htmlspecialchars($item['unit_price'], ENT_QUOTES, 'UTF-8'); ?>"
                                data-source-link="<?php echo htmlspecialchars($item_source_link, ENT_QUOTES, 'UTF-8'); ?>"
                                data-remarks="<?php echo htmlspecialchars($item_remarks, ENT_QUOTES, 'UTF-8'); ?>"
                                data-catalog-reference="<?php echo htmlspecialchars($item['catalog_reference'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                                data-attachment-count="<?php echo $item_attachment_count; ?>"
                            ><i class="fa fa-pencil"></i></button>
                            <?php endif; ?>
                            <button type="button" class="btn btn-danger btn-xs btn-remove-line" data-id="<?php echo $item['id']; ?>"><i class="fa fa-trash"></i></button>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if (!$is_edit || empty($items)): ?>
            <div id="noItemsMsg" style="text-align:center; color:#999; padding:30px; font-size:13px;">
                <i class="fa fa-inbox" style="font-size:24px; display:block; margin-bottom:8px;"></i>
                No line items yet. Click <strong>+ Add Item</strong> to begin.
            </div>
            <?php endif; ?>

            <div style="text-align:right; padding:10px 20px; background:var(--pm-gray-100); border-top:2px solid var(--pm-gray-300); font-size:15px;">
                TOTAL: &nbsp; <strong style="font-size:17px;">&#8369; <span id="grandTotalDisplay"><?php echo $is_edit ? number_format($ppmp->total_amount, 2) : '0.00'; ?></span></strong>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         SECTION 3: Justification (ALWAYS visible)
         ═══════════════════════════════════════════════════════ -->
    <div class="pm-panel">
        <div class="pm-panel-header"><i class="fa fa-file-text-o"></i> Justification</div>
        <div class="pm-panel-body">
            <div class="form-group" style="margin-bottom:0;">
                <label>Purpose / Justification</label>
                <textarea class="form-control" id="justification" rows="4"
                          placeholder="Briefly explain the purpose and justification for this procurement..."
                          <?php echo !$can_edit ? 'disabled' : ''; ?>><?php echo $is_edit ? htmlspecialchars($ppmp->project_purpose) : ''; ?></textarea>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         SECTION 4: Supporting Documents (ALWAYS visible)
         ═══════════════════════════════════════════════════════ -->
    <div class="pm-panel">
        <div class="pm-panel-header"><i class="fa fa-paperclip"></i> Supporting Documents</div>
        <div class="pm-panel-body">
            <div style="border-left:3px solid var(--pm-orange); padding-left:12px; margin-bottom:16px;">
                <strong style="font-size:13px;"><i class="fa fa-paperclip"></i> Supporting Documents</strong>
            </div>

            <?php if ($can_edit): ?>
            <form id="uploadForm" enctype="multipart/form-data">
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
                        <i class="fa fa-cloud-upload" style="color:var(--pm-green-mid);"></i>
                        <p><strong>Click to upload</strong> or drag &amp; drop files here</p>
                        <p style="font-size:11px; color:#999; margin-top:4px;">Accepted: <?php echo $allowed_extensions_text; ?> &mdash; Max 10MB per file</p>
                        <input type="file" name="attachment_file" id="attachmentFileInput" accept="<?php echo $ext_accept; ?>" style="position:absolute;inset:0;opacity:0;cursor:pointer;width:100%;height:100%;" />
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

            <div style="margin-top:16px;">
                <?php if ($is_edit && !empty($attachments)): ?>
                <div class="pm-doc-count-label"><?php echo count($attachments); ?> DOCUMENT(S) ATTACHED</div>
                <?php foreach ($attachments as $att):
                    $source_type = isset($att['source_type']) ? $att['source_type'] : 'file';
                    $ext = strtolower(pathinfo($att['original_name'], PATHINFO_EXTENSION));
                    $icon_class = $source_type === 'link' ? 'img' : (in_array($ext, ['pdf']) ? 'pdf' : (in_array($ext, ['xls','xlsx']) ? 'xls' : (in_array($ext, ['jpg','jpeg','png','gif']) ? 'img' : '')));
                    $fa_icon = $source_type === 'link' ? 'fa-link' : (($ext==='pdf') ? 'fa-file-pdf-o' : (in_array($ext,['doc','docx']) ? 'fa-file-word-o' : (in_array($ext,['xls','xlsx']) ? 'fa-file-excel-o' : (in_array($ext,['jpg','jpeg','png','gif']) ? 'fa-file-image-o' : 'fa-file-o'))));
                    $file_url = $source_type === 'link' ? $att['external_url'] : site_url('uploads/procurement/' . $att['file_name']);
                ?>
                <div class="pm-doc-item">
                    <div class="pm-doc-icon <?php echo $icon_class; ?>"><i class="fa <?php echo $fa_icon; ?>"></i></div>
                    <div class="pm-doc-info">
                        <div class="pm-doc-name"><?php echo htmlspecialchars($att['original_name']); ?></div>
                        <div class="pm-doc-meta">
                            <i class="fa fa-user"></i> <?php echo $att['uploader_name']; ?> &bull; <?php echo date('M j, Y h:i A', strtotime($att['created_at'])); ?>
                            <?php if (!empty($att['document_version'])): ?> &bull; Version <?php echo htmlspecialchars($att['document_version']); ?><?php endif; ?>
                        </div>
                        <?php if (!empty($att['description'])): ?>
                        <div style="font-size:12px;color:#55616d;margin-top:3px;"><?php echo htmlspecialchars($att['description']); ?></div>
                        <?php endif; ?>
                        <?php if ($source_type === 'link' && !empty($att['external_url'])): ?>
                        <div style="font-size:11px;color:#7b8794;margin-top:3px;word-break:break-all;"><?php echo htmlspecialchars($att['external_url']); ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="pm-doc-actions">
                        <button type="button" class="pm-btn-preview btn-preview-file" data-url="<?php echo $file_url; ?>" data-name="<?php echo htmlspecialchars($att['original_name']); ?>" data-ext="<?php echo $ext; ?>" data-source-type="<?php echo htmlspecialchars($source_type); ?>"><i class="fa fa-eye"></i> View</button>
                        <a href="<?php echo admin_url('procurement/ppmp/download_attachment/' . $att['id']); ?>" class="pm-btn-dl" target="_blank"><i class="fa <?php echo $source_type === 'link' ? 'fa-external-link' : 'fa-download'; ?>"></i></a>
                        <?php if ($can_edit): ?>
                        <button type="button" class="pm-btn-dl btn-delete-att" data-id="<?php echo $att['id']; ?>"><i class="fa fa-trash text-danger"></i></button>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php else: ?>
                <div style="text-align:center; color:#bbb; padding:20px;">
                    <i class="fa fa-folder-open-o" style="font-size:32px; display:block; margin-bottom:8px;"></i>
                    No documents attached to this PPMP request.
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- ═══════════════════════════════════════════════════════
         Bottom Action Bar
         ═══════════════════════════════════════════════════════ -->
    <?php if ($can_edit): ?>
    <div style="text-align:right; padding:10px 0 40px; display:flex; justify-content:flex-end; gap:10px;">
        <button type="button" class="btn btn-default btn-sm" id="btnSaveDraft" style="font-weight:600;">
            <i class="fa fa-save"></i> Save as Draft
        </button>
        <?php if ($is_edit && $ppmp->current_stage == PPMP_STAGE_DRAFT): ?>
        <button type="button" class="btn btn-sm" id="btnPreviewSign" style="background:var(--pm-orange); color:#fff; font-weight:700; border:none;">
            <i class="fa fa-pencil-square-o"></i> Preview &amp; Sign
        </button>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    </div><!-- end ppmpFormWrap -->

    <!-- Comments (edit only) -->
    <?php if ($is_edit && !empty($comments)): ?>
    <div class="pm-panel">
        <div class="pm-panel-header"><i class="fa fa-comments"></i> Comments</div>
        <div style="max-height:300px; overflow-y:auto;">
            <?php foreach ($comments as $c): ?>
            <div class="pm-timeline-item">
                <div class="pm-timeline-dot"></div>
                <div class="pm-timeline-content">
                    <div class="pm-timeline-who"><?php echo $c['staff_name']; ?></div>
                    <div class="pm-timeline-when"><?php echo date('M j, Y h:i A', strtotime($c['created_at'])); ?></div>
                    <div class="pm-timeline-text"><?php echo nl2br(htmlspecialchars($c['comment'])); ?></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

</div>
</div>

<!-- ═══ MODAL: Common Items (checkbox multi-select) ═══ -->
<div class="modal fade" id="commonItemsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:1180px;">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--pm-green-dark); color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight:700;color:#fff !important;"><i class="fa fa-list"></i> Select Items from Catalog</h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <div style="padding:14px 18px; border-bottom:1px solid #dee2e6; background:#f8f9fa; display:flex; gap:10px; align-items:center;">
                    <select class="form-control input-sm" id="catFilterGroup" style="width:200px;">
                        <option value="">All Categories</option>
                    </select>
                    <input type="text" class="form-control input-sm" id="catFilterSearch" placeholder="Search items..." style="flex:1;" />
                    <button type="button" class="btn btn-sm btn-default" id="btnCatSearch"><i class="fa fa-search"></i></button>
                </div>
                <div class="table-responsive" style="max-height:380px; overflow-y:auto;">
                    <table class="pm-table" id="catalogModalTable">
                        <thead>
                            <tr>
                                <th style="width:5%; text-align:center;" class="no-sort"><input type="checkbox" id="checkAllItems" /></th>
                                <th>Item Description</th>
                                <th style="width:15%;">Category</th>
                                <th style="width:12%;">Rate (&#8369;)</th>
                                <th style="width:12%;">Qty</th>
                            </tr>
                        </thead>
                        <tbody id="catalogModalBody">
                            <tr><td colspan="5" style="text-align:center; padding:40px; color:#999;">Loading items...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div class="pm-pagination" id="catModalPagination" style="border-top:1px solid #dee2e6;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
                    <span id="catModalPageInfo" style="font-size:12px;color:#6c757d;"></span>
                    <div id="catModalPageBtns"></div>
                </div>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:space-between; align-items:center;">
                <span style="font-size:13px; color:#6c757d;"><span id="selectedCount">0</span> item(s) selected</span>
                <div>
                    <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-sm" id="btnAddCheckedItems" disabled style="background:var(--pm-green-mid); color:#fff; font-weight:700;">
                        <i class="fa fa-plus"></i> Add Selected Items
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ═══ MODAL: Supplemental Item ═══ -->
<div class="modal fade" id="supplementalItemModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--pm-green-dark); color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight:700;color:#fff !important;" id="supplementalItemTitle"><i class="fa fa-plus"></i> Add Supplemental Item</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_item_id" value="" />
                <input type="hidden" id="sp_catalog_reference" value="" />
                <div class="form-group">
                    <label><?php echo _l('procurement_search_non_cse_items'); ?></label>
                    <input type="text" class="form-control" id="sp_catalog_search" placeholder="Type a product name to search from existing non-CSE items..." autocomplete="off" />
                    <div id="sp_catalog_loading" class="text-muted" style="margin-top:8px; display:none;">
                        <i class="fa fa-spinner fa-spin"></i> Searching non-CSE items...
                    </div>
                    <div id="sp_catalog_results" class="list-group" style="margin-top:8px; max-height:180px; overflow-y:auto; display:none;"></div>
                    <small class="text-muted">You may select a suggested item or continue typing your own preferred item details.</small>
                </div>
                <div class="row">
                    <div class="col-md-6"><div class="form-group"><label>Product Name <span class="text-danger">*</span></label><input type="text" class="form-control" id="sp_product_name" /></div></div>
                    <div class="col-md-6"><div class="form-group"><label>Product Variant / Code <span class="text-danger">*</span></label><input type="text" class="form-control" id="sp_product_variant" /></div></div>
                </div>
                <div class="form-group"><label>Description</label><textarea class="form-control" id="sp_description" rows="3"></textarea></div>
                <div class="row">
                    <div class="col-md-3"><div class="form-group"><label>Quantity <span class="text-danger">*</span></label><input type="number" min="1" class="form-control" id="sp_quantity" /></div></div>
                    <div class="col-md-3"><div class="form-group"><label>Unit <span class="text-danger">*</span></label><input type="text" class="form-control" id="sp_unit" placeholder="pcs, box" /></div></div>
                    <div class="col-md-3"><div class="form-group"><label>Unit Price (&#8369;) <span class="text-danger">*</span></label><input type="number" step="0.01" min="0" class="form-control" id="sp_unit_price" /></div></div>
                </div>
                <div class="form-group">
                    <label>Item Source Link</label>
                    <input type="url" class="form-control" id="sp_source_link" placeholder="https://supplier-catalog.example/item or similar reference link" />
                    <small class="text-muted">Optional. Use this when the requester wants to reference an external product page or file host.</small>
                </div>
                <div class="form-group">
                    <label>Image / PDF Attachments</label>
                    <input type="file" class="form-control" id="sp_item_attachments" accept=".pdf,.png,.jpg,.jpeg,.gif,.webp" multiple />
                    <small class="text-muted">Attach supporting screenshots, product images, or PDFs for this item only.</small>
                    <div id="sp_attachment_hint" class="text-muted" style="margin-top:6px;"></div>
                </div>
                <div class="form-group"><label>Remarks</label><textarea class="form-control" id="sp_remarks" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="btnSaveSupplementalItem"><i class="fa fa-check"></i> Save Item</button>
            </div>
        </div>
    </div>
</div>

<!-- ═══ MODAL: Document Preview ═══ -->
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header" style="background:var(--pm-green-dark); color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff; opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title" style="font-weight:700;"><i class="fa fa-eye"></i> <span id="previewFileName">Preview</span></h4>
            </div>
            <div class="modal-body" style="padding:0;background:#eef3ea;"><div class="pm-preview-area" id="previewArea" style="min-height:72vh; display:flex; align-items:center; justify-content:center; flex-direction:column;background:#f8faf7;"></div></div>
            <div class="modal-footer">
                <a href="#" id="previewDlBtn" class="btn btn-success" target="_blank"><i class="fa fa-download"></i> Download</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<?php echo procurement_workflow_modal_html(); ?>
<?php init_tail(); ?>
<style>
#catalogModalBody tr.catalog-row {
    cursor: pointer;
}
#catalogModalBody tr.catalog-row.row-selected {
    background: #eef7e9;
}
</style>
<script>
var ppmpId    = <?php echo $ppmp_id; ?>;
var ppmpType  = '<?php echo $ppmp_type; ?>';
var fundSources = <?php echo json_encode(array_values($fund_sources)); ?>;
var selectedParentFundSourceId = <?php echo (int) $selected_parent_fund_source_id; ?>;
var selectedChildFundSourceId = <?php echo (int) $selected_child_fund_source_id; ?>;
var admin_url = '<?php echo admin_url(); ?>';
var csrfTokenName = '<?php echo $this->security->get_csrf_token_name(); ?>';
var attachmentZoneDefault = '<strong>Click to upload</strong> or drag & drop files here';
var initialGrandTotal = <?php echo json_encode((float) ($is_edit ? ($ppmp->total_amount ?? 0) : 0)); ?>;

function getCsrfTokenValue(){
    return $('input[name="' + csrfTokenName + '"]').first().val() || '';
}

function appendCsrfToFormData(formData){
    formData.append(csrfTokenName, getCsrfTokenValue());
    return formData;
}

function syncProjectPurposeField(){
    var selected = $('#project_title_option').val();
    if (selected === '__custom__') {
        var selectedPrefix = $('#project_title_prefix_id option:selected').data('title') || '';
        var purpose = $.trim($('#project_title_purpose').val() || '');
        $('#projectTitleBuilderWrap').show();
        $('#project_purpose').val($.trim((selectedPrefix ? selectedPrefix + ' ' : '') + purpose));
        $('#project_title_mode').val('custom');
        return;
    }

    $('#projectTitleBuilderWrap').hide();
    $('#project_purpose').val($('#project_title_option option:selected').data('title') || '');
    $('#project_title_mode').val(selected ? 'catalog' : 'custom');
}

function getFundSourceById(id){
    id = parseInt(id, 10) || 0;
    for (var i = 0; i < fundSources.length; i++) {
        if ((parseInt(fundSources[i].id, 10) || 0) === id) {
            return fundSources[i];
        }
    }
    return null;
}

function renderChildFundSources(parentId){
    parentId = parseInt(parentId, 10) || 0;
    var $child = $('#fund_source_child_id');
    var children = [];
    fundSources.forEach(function(source){
        if ((parseInt(source.parent_id, 10) || 0) === parentId) {
            children.push(source);
        }
    });

    $child.empty().append('<option value="">-- Select Child Fund (if required) --</option>');
    children.forEach(function(source){
        var selected = selectedChildFundSourceId > 0 && (parseInt(source.id, 10) || 0) === selectedChildFundSourceId ? ' selected' : '';
        $child.append('<option value="' + source.id + '"' + selected + '>' + esc(source.name || '') + '</option>');
    });

    var finalSource = null;
    if (children.length > 0) {
        $child.prop('disabled', false);
        $('#fundSourceSelectionHelp').text('This parent fund has child funds, so please choose the final child fund source.');
        if ($child.val()) {
            finalSource = getFundSourceById($child.val());
        }
    } else {
        $child.prop('disabled', true);
        $('#fundSourceSelectionHelp').text('No child fund source exists for this parent, so the parent fund will be used as the final selection.');
        finalSource = getFundSourceById(parentId);
    }

    $('#fund_source_id').val(finalSource ? finalSource.id : '');
    $('#fund_source_code_preview').val(finalSource ? (finalSource.code || '') : '');
}

/**
 * Collect form data for save
 */
function collectFormData(){
    return {
        ppmp_type: ppmpType,
        project_purpose: $('#project_purpose').val(),
        project_title_mode: $('#project_title_mode').val(),
        department_id: $('#department_id').val(),
        general_description_id: $('#general_description_id').val(),
        category_id: $('#category_id').val(),
        project_type_id: $('#project_type_id').val(),
        mode_of_procurement_id: $('#mode_of_procurement_id').val(),
        pre_procurement_conference: $('#pre_procurement_conference').val(),
        start_procurement: $('#start_procurement').val(),
        end_procurement: $('#end_procurement').val(),
        expected_delivery: $('#expected_delivery').val(),
        fund_source_parent_id: $('#fund_source_parent_id').val(),
        fund_source_child_id: $('#fund_source_child_id').val(),
        fund_source_id: $('#fund_source_id').val(),
        estimated_budget: getNormalizedGrandTotalValue()
    };
}

function getEstimatedBudgetValue(){
    return parseFloat(getNormalizedEstimatedBudgetValue() || '0');
}

function getNormalizedEstimatedBudgetValue(){
    var raw = ($('#estimated_budget').val() || '').toString().replace(/,/g, '').trim();
    if (!raw) {
        return '0.00';
    }

    var parsed = parseFloat(raw);
    if (!isFinite(parsed)) {
        return '0.00';
    }

    return parsed.toFixed(2);
}

function getNormalizedGrandTotalValue(){
    return getDisplayedGrandTotal().toFixed(2);
}

function getDisplayedGrandTotal(){
    var raw = ($('#grandTotalDisplay').text() || '0').replace(/,/g, '');
    return parseFloat(raw) || 0;
}

function syncEstimatedBudgetField(candidateTotal){
    var total = typeof candidateTotal === 'number' ? candidateTotal : getDisplayedGrandTotal();
    $('#estimated_budget').val((parseFloat(total) || 0).toFixed(2));
}

function evaluateBudgetState(candidateTotal){
    return {
        status: 'ok',
        message: '',
    };
}

/**
 * Save PPMP (create or update). Returns a Promise that resolves with {success, ppmp_id}
 */
function savePPMP(){
    return new Promise(function(resolve, reject){
        var startProcurement = $('#start_procurement').val();
        var endProcurement = $('#end_procurement').val();
        if (startProcurement && endProcurement && new Date(endProcurement) < new Date(startProcurement)) {
            alert_float('danger', 'End procurement must not be earlier than start procurement.');
            reject({message: 'Invalid procurement dates'});
            return;
        }
        var budgetState = evaluateBudgetState();
        if (budgetState.status === 'over') {
            alert_float('danger', budgetState.message);
            reject({message: budgetState.message});
            return;
        }
        var url = ppmpId
            ? admin_url + 'procurement/ppmp/update/' + ppmpId
            : admin_url + 'procurement/ppmp/store';
        $.post(url, collectFormData(), function(r){
            var res = JSON.parse(r);
            if (res.success) {
                if (res.ppmp_id) ppmpId = res.ppmp_id;
                // Update the data attribute
                $('#ppmpFormWrap').attr('data-ppmp-id', ppmpId);
                resolve(res);
            } else {
                alert_float('danger', res.message);
                reject(res);
            }
        }).fail(function(){ reject({message:'Network error'}); });
    });
}

/**
 * Ensure we have a saved ppmpId before performing item/upload actions.
 * If not saved yet, auto-saves the form first.
 */
function ensureSaved(callback){
    if (ppmpId) {
        callback();
        return;
    }
    // Auto-save first
    alert_float('info', 'Saving your form first...');
    savePPMP().then(function(res){
        alert_float('success', 'Draft saved! You can now add items and upload documents.');
        // Update URL without full reload so user stays on page
        if (res.redirect) {
            window.history.replaceState(null, '', res.redirect);
        }
        callback();
    }).catch(function(){});
}

$(function(){
    syncProjectPurposeField();
    syncEstimatedBudgetField();
    if (selectedParentFundSourceId > 0) {
        $('#fund_source_parent_id').val(String(selectedParentFundSourceId));
    }
    renderChildFundSources($('#fund_source_parent_id').val());

    $('#project_title_option').on('change', function(){
        syncProjectPurposeField();
    });

    $('#project_title_prefix_id, #project_title_purpose').on('change input', function(){
        syncProjectPurposeField();
        $('#project_title_mode').val('custom');
    });

    $('#fund_source_parent_id').on('change', function(){
        selectedChildFundSourceId = 0;
        renderChildFundSources($(this).val());
    });

    $('#fund_source_child_id').on('change', function(){
        var childSource = getFundSourceById($(this).val());
        $('#fund_source_id').val(childSource ? childSource.id : ($('#fund_source_parent_id').val() || ''));
        $('#fund_source_code_preview').val(childSource ? (childSource.code || '') : ((getFundSourceById($('#fund_source_parent_id').val()) || {}).code || ''));
    });

    function resetAttachmentArea(){
        $('#uploadZone p').first().html(attachmentZoneDefault);
    }

    function validateAttachmentMeta(){
        return true;
    }

    $('#attachmentSourceType').on('change', function(){
        var type = $(this).val();
        $('#attachmentFileWrap').toggle(type === 'file');
        $('#attachmentLinkWrap').toggle(type === 'link');
    });

    // ─── Save as Draft ───────────────────────────────────
    $('#btnSaveDraft').on('click', function(){
        savePPMP().then(function(res){
            alert_float('success', res.message);
            if (res.redirect && !ppmpId) window.location.href = res.redirect;
        });
    });

    // ─── Preview & Sign ──────────────────────────────────
    $('#btnPreviewSign').on('click', function(){
        if (!confirm('Sign and submit this PPMP? This cannot be undone.')) return;
        var budgetState = evaluateBudgetState();
        if (budgetState.status === 'over') {
            alert_float('danger', budgetState.message);
            return;
        }
        $.post(admin_url + 'procurement/ppmp/sign_submit/' + ppmpId, {}, function(r){
            var res = JSON.parse(r);
            if (res.success) { alert_float('success', res.message); window.location.href = res.redirect || location.href; }
            else { alert_float('danger', res.message); }
        });
    });

    // ─── Open Add Item (auto-saves first if needed) ──────
    $('#btnOpenAddItem').on('click', function(){
        ensureSaved(function(){
            if (ppmpType === 'common') {
                loadCatalogModal(1);
                $('#commonItemsModal').modal('show');
            } else {
                $('#edit_item_id, #sp_catalog_reference, #sp_catalog_search, #sp_product_name, #sp_product_variant, #sp_description, #sp_quantity, #sp_unit, #sp_unit_price, #sp_source_link, #sp_remarks').val('');
                $('#sp_item_attachments').val('');
                $('#sp_catalog_loading').hide();
                $('#sp_catalog_results').hide().empty();
                $('#sp_attachment_hint').text('');
                $('#supplementalItemTitle').html('<i class="fa fa-plus"></i> Add Supplemental Item');
                $('#supplementalItemModal').modal('show');
            }
        });
    });

    // ═══ COMMON ITEMS MODAL ══════════════════════════════

    var catalogPage = 1;
    var catalogGroupsLoaded = false;
    var checkedItems = {};
    var catalogPerPage = 8;

    function normalizeCatalogText(value){
        return (value || '')
            .toString()
            .toLowerCase()
            .replace(/&/g, 'and')
            .replace(/[^a-z0-9]+/g, ' ')
            .trim();
    }

    function getSelectedProcurementCategoryLabel(){
        return $('#category_id option:selected').text() || '';
    }

    function findMatchingGroupId(groups, categoryLabel){
        var normalizedCategory = normalizeCatalogText(categoryLabel);
        var matchedId = '';

        if (!normalizedCategory) {
            return matchedId;
        }

        $.each(groups || [], function(_, group){
            var normalizedGroup = normalizeCatalogText(group.name);
            if (!normalizedGroup) {
                return;
            }
            if (normalizedGroup === normalizedCategory || normalizedGroup.indexOf(normalizedCategory) > -1 || normalizedCategory.indexOf(normalizedGroup) > -1) {
                matchedId = group.id;
                return false;
            }
        });

        return matchedId;
    }

    function populateCatalogGroups(groups){
        var currentValue = $('#catFilterGroup').val();
        var options = '<option value="">All Categories</option>';
        $.each(groups || [], function(_, group){
            options += '<option value="' + group.id + '">' + esc(group.name) + '</option>';
        });
        $('#catFilterGroup').html(options);
        if (currentValue) {
            $('#catFilterGroup').val(currentValue);
        }
        catalogGroupsLoaded = true;
    }

    function syncCatalogCategoryFilter(groups){
        var selectedCategory = getSelectedProcurementCategoryLabel();
        var matchedGroupId = findMatchingGroupId(groups || [], selectedCategory);
        $('#catFilterGroup').val(matchedGroupId || '');
        return matchedGroupId;
    }

    function loadCatalogModal(page){
        catalogPage = page;
        $.get(admin_url + 'procurement/ppmp/get_catalog_items', {
            search: $('#catFilterSearch').val(),
            group_id: $('#catFilterGroup').val(),
            category_name: $('#catFilterGroup').val() ? '' : getSelectedProcurementCategoryLabel(),
            page: page,
            per_page: catalogPerPage
        }, function(r){
            var res = JSON.parse(r);
            if (res.groups && (!catalogGroupsLoaded || $('#catFilterGroup option').length <= 1)) {
                populateCatalogGroups(res.groups);
                if (!$('#catFilterGroup').val()) {
                    syncCatalogCategoryFilter(res.groups);
                }
            }
            var html = '';
            if (res.items && res.items.length) {
                $.each(res.items, function(_,it){
                    var chk = checkedItems[it.itemid] ? ' checked' : '';
                    var qty = checkedItems[it.itemid] ? checkedItems[it.itemid].qty : 1;
                    html += '<tr class="catalog-row'+(checkedItems[it.itemid] ? ' row-selected' : '')+'" data-item-id="'+it.itemid+'">';
                    html += '<td style="text-align:center;"><input type="checkbox" class="cat-check" value="'+it.itemid+'"'+chk+' data-name="'+esc(it.description)+'" data-rate="'+(it.rate||0)+'" /></td>';
                    html += '<td>'+esc(it.description)+'</td>';
                    html += '<td>'+(it.group_name||'—')+'</td>';
                    html += '<td style="text-align:right;">'+parseFloat(it.rate||0).toLocaleString('en',{minimumFractionDigits:2})+'</td>';
                    html += '<td><input type="number" class="form-control input-sm cat-qty" value="'+qty+'" min="1" style="width:70px;" /></td>';
                    html += '</tr>';
                });
            } else {
                html = '<tr><td colspan="5" style="text-align:center; color:#999; padding:30px;">No items found.</td></tr>';
            }
            $('#catalogModalBody').html(html);

            var start = res.total ? (((res.page - 1) * res.per_page) + 1) : 0;
            var end = Math.min(res.page * res.per_page, res.total || 0);
            $('#catModalPageInfo').text('Showing ' + start + '-' + end + ' of ' + (res.total || 0) + ' item(s)');

            var pH = '';
            if (res.total_pages > 1) {
                pH += '<div class="page-nums">';
                pH += '<a class="page-btn cat-pg' + (res.page <= 1 ? ' disabled' : '') + '" data-p="prev">&laquo;</a>';
                for (var p = 1; p <= res.total_pages; p++) {
                    pH += '<a class="page-btn cat-pg' + (p == res.page ? ' active' : '') + '" data-p="' + p + '">' + p + '</a>';
                }
                pH += '<a class="page-btn cat-pg' + (res.page >= res.total_pages ? ' disabled' : '') + '" data-p="next">&raquo;</a>';
                pH += '</div>';
            }
            $('#catModalPageBtns').html(pH);
            updateSelectedCount();
            $('#checkAllItems').prop('checked', $('#catalogModalBody .cat-check').length > 0 && $('#catalogModalBody .cat-check:not(:checked)').length === 0);
        });
    }

    $('#btnCatSearch').on('click', function(){ loadCatalogModal(1); });
    $('#catFilterSearch').on('keypress', function(e){ if(e.which===13) loadCatalogModal(1); });
    $('#catFilterGroup').on('change', function(){ loadCatalogModal(1); });
    $('#category_id').on('change', function(){
        if ($('#commonItemsModal').hasClass('in')) {
            syncCatalogCategoryFilter($.map($('#catFilterGroup option'), function(opt){
                if (!$(opt).val()) {
                    return null;
                }
                return {id: $(opt).val(), name: $(opt).text()};
            }));
            loadCatalogModal(1);
        }
    });

    $(document).on('click', '.cat-pg', function(e){
        e.preventDefault();
        if ($(this).hasClass('disabled')) return;
        var p = $(this).data('p');
        var maxP = $('#catModalPageBtns .page-btn').not('[data-p=prev],[data-p=next]').length;
        if (p==='prev') p = Math.max(1, catalogPage-1);
        else if (p==='next') p = Math.min(maxP, catalogPage+1);
        loadCatalogModal(parseInt(p));
    });

    $(document).on('change', '#checkAllItems', function(){
        $('#catalogModalBody .cat-check').prop('checked', $(this).prop('checked')).trigger('change');
    });

    $(document).on('change', '.cat-check', function(){
        var id = $(this).val(), $row = $(this).closest('tr');
        if ($(this).is(':checked')) {
            checkedItems[id] = { name: $(this).data('name'), rate: $(this).data('rate'), qty: parseInt($row.find('.cat-qty').val()) || 1 };
            $row.addClass('row-selected');
        } else { delete checkedItems[id]; }
        if (!$(this).is(':checked')) {
            $row.removeClass('row-selected');
        }
        updateSelectedCount();
    });

    $(document).on('click', '#catalogModalBody tr.catalog-row', function(e){
        if ($(e.target).is('input, button, a, label') || $(e.target).closest('input, button, a, label').length) {
            return;
        }
        var $checkbox = $(this).find('.cat-check');
        $checkbox.prop('checked', !$checkbox.prop('checked')).trigger('change');
    });

    $(document).on('change', '.cat-qty', function(){
        var id = $(this).closest('tr').find('.cat-check').val();
        if (checkedItems[id]) checkedItems[id].qty = parseInt($(this).val()) || 1;
    });

    function updateSelectedCount(){
        var c = Object.keys(checkedItems).length;
        $('#selectedCount').text(c);
        $('#btnAddCheckedItems').prop('disabled', c === 0);
    }

    $('#btnAddCheckedItems').on('click', function(){
        var items = [];
        var projectedTotal = getDisplayedGrandTotal();
        $.each(checkedItems, function(id, info){
            items.push({ item_id: id, quantity: info.qty });
            projectedTotal += ((parseFloat(info.rate) || 0) * (parseInt(info.qty, 10) || 0));
        });
        var projectedBudgetState = evaluateBudgetState(projectedTotal);
        if (projectedBudgetState.status === 'over') {
            alert_float('danger', projectedBudgetState.message);
            return;
        }
        if (projectedBudgetState.status === 'warning') {
            alert_float('warning', projectedBudgetState.message);
        }
        if (!items.length) return;
        $(this).prop('disabled',true).html('<i class="fa fa-spinner fa-spin"></i> Adding...');
        $.post(admin_url + 'procurement/ppmp/add_common_items_batch', { ppmp_id: ppmpId, items: items }, function(r){
            var res = JSON.parse(r);
            if (res.success) { alert_float('success', res.message); checkedItems = {}; $('#commonItemsModal').modal('hide'); location.reload(); }
            else { alert_float('danger', res.message); $('#btnAddCheckedItems').prop('disabled',false).html('<i class="fa fa-plus"></i> Add Selected Items'); }
        });
    });

    $('#commonItemsModal').on('hidden.bs.modal', function(){ checkedItems = {}; updateSelectedCount(); });
    $('#commonItemsModal').on('shown.bs.modal', function(){
        syncCatalogCategoryFilter($.map($('#catFilterGroup option'), function(opt){
            if (!$(opt).val()) {
                return null;
            }
            return {id: $(opt).val(), name: $(opt).text()};
        }));
    });

    // ═══ SUPPLEMENTAL ITEM SEARCH + SAVE ═══════════════════════════════

    var supplementalSearchTimer = null;

    function renderSupplementalSuggestions(items) {
        var $results = $('#sp_catalog_results');
        $('#sp_catalog_loading').hide();
        $results.empty();
        if (!items || !items.length) {
            $results.hide();
            return;
        }

        items.forEach(function(item) {
            var meta = [];
            if (item.product_variant) meta.push(item.product_variant);
            if (item.unit) meta.push(item.unit);
            if (item.unit_price) meta.push('PHP ' + parseFloat(item.unit_price).toFixed(2));
            if (item.source) meta.push(item.source);
            var html = '<a href="#" class="list-group-item supplemental-suggestion"'
                + ' data-product-name="' + $('<div>').text(item.product_name || '').html() + '"'
                + ' data-product-variant="' + $('<div>').text(item.product_variant || '').html() + '"'
                + ' data-description="' + $('<div>').text(item.product_description || '').html() + '"'
                + ' data-unit="' + $('<div>').text(item.unit || '').html() + '"'
                + ' data-unit-price="' + $('<div>').text(item.unit_price || '').html() + '"'
                + ' data-source-link="' + $('<div>').text(item.source_link || '').html() + '"'
                + ' data-catalog-reference="' + $('<div>').text(item.catalog_reference || '').html() + '">'
                + '<strong>' + $('<div>').text(item.product_name || '').html() + '</strong>'
                + '<div class="text-muted" style="font-size:12px;">' + $('<div>').text(meta.join(' | ')).html() + '</div>'
                + '</a>';
            $results.append(html);
        });

        $results.show();
    }

    $('#sp_catalog_search').on('input', function() {
        var term = $(this).val();
        clearTimeout(supplementalSearchTimer);
        if (!term || term.length < 2) {
            $('#sp_catalog_loading').hide();
            $('#sp_catalog_results').hide().empty();
            return;
        }
        $('#sp_catalog_loading').show();
        $('#sp_catalog_results').hide().empty();
        supplementalSearchTimer = setTimeout(function() {
            $.get(admin_url + 'procurement/ppmp/get_supplemental_item_suggestions', { term: term }, function(r) {
                var res = typeof r === 'string' ? JSON.parse(r) : r;
                renderSupplementalSuggestions(res.items || []);
            }).fail(function() {
                $('#sp_catalog_loading').hide();
                $('#sp_catalog_results').hide().empty();
                alert_float('warning', 'Unable to search non-CSE items right now. Please try again.');
            });
        }, 220);
    });

    $(document).on('click', '.supplemental-suggestion', function(e) {
        e.preventDefault();
        $('#sp_product_name').val($(this).data('product-name'));
        $('#sp_product_variant').val($(this).data('product-variant'));
        $('#sp_description').val($(this).data('description'));
        $('#sp_unit').val($(this).data('unit'));
        $('#sp_unit_price').val($(this).data('unit-price'));
        $('#sp_source_link').val($(this).data('source-link'));
        $('#sp_catalog_reference').val($(this).data('catalog-reference'));
        $('#sp_catalog_loading').hide();
        $('#sp_catalog_results').hide().empty();
    });

    $('#btnSaveSupplementalItem').on('click', function(){
        var itemId = $('#edit_item_id').val();
        var data = { ppmp_id: ppmpId, product_name: $('#sp_product_name').val(), product_variant: $('#sp_product_variant').val(), product_description: $('#sp_description').val(), quantity: $('#sp_quantity').val(), unit: $('#sp_unit').val(), unit_price: $('#sp_unit_price').val(), source_link: $('#sp_source_link').val(), remarks: $('#sp_remarks').val(), catalog_reference: $('#sp_catalog_reference').val() };
        if (!data.product_name || !data.product_variant || !data.quantity || !data.unit || data.unit_price === '') { alert_float('warning','Fill required fields including variant code and unit price.'); return; }
        var existingRowTotal = 0;
        if (itemId) {
            existingRowTotal = parseFloat(($('tr[data-item-id="' + itemId + '"]').find('td').eq(5).text() || '0').replace(/,/g, '')) || 0;
        }
        var projectedTotal = getDisplayedGrandTotal() - existingRowTotal + ((parseFloat(data.quantity) || 0) * (parseFloat(data.unit_price) || 0));
        var projectedBudgetState = evaluateBudgetState(projectedTotal);
        if (projectedBudgetState.status === 'over') {
            alert_float('danger', projectedBudgetState.message);
            return;
        }
        if (projectedBudgetState.status === 'warning') {
            alert_float('warning', projectedBudgetState.message);
        }
        var url = itemId ? admin_url+'procurement/ppmp/update_item/'+itemId : admin_url+'procurement/ppmp/add_item';
        var formData = appendCsrfToFormData(new FormData());
        Object.keys(data).forEach(function(key){ formData.append(key, data[key]); });
        var files = $('#sp_item_attachments')[0].files || [];
        for (var i = 0; i < files.length; i++) {
            formData.append('item_attachments[]', files[i]);
        }
        $.ajax({
            url: url,
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(r){
            var res = typeof r === 'string' ? JSON.parse(r) : r;
            if (res.success) { alert_float('success',res.message); $('#supplementalItemModal').modal('hide'); location.reload(); }
            else { alert_float('danger',res.message); }
        }});
    });

    $(document).on('click', '.btn-edit-supplemental-item', function(){
        $('#edit_item_id').val($(this).data('id'));
        $('#sp_catalog_reference').val($(this).data('catalog-reference') || '');
        $('#sp_catalog_search').val('');
        $('#sp_product_name').val($(this).data('product-name'));
        $('#sp_product_variant').val($(this).data('product-variant'));
        $('#sp_description').val($(this).data('description'));
        $('#sp_quantity').val($(this).data('quantity'));
        $('#sp_unit').val($(this).data('unit'));
        $('#sp_unit_price').val($(this).data('unit-price'));
        $('#sp_source_link').val($(this).data('source-link'));
        $('#sp_remarks').val($(this).data('remarks'));
        $('#sp_item_attachments').val('');
        $('#sp_catalog_loading').hide();
        $('#sp_catalog_results').hide().empty();
        $('#sp_attachment_hint').text(($(this).data('attachment-count') || 0) > 0 ? ($(this).data('attachment-count') + ' existing item attachment(s) will be retained unless you add more files.') : '');
        $('#supplementalItemTitle').html('<i class="fa fa-pencil"></i> Edit Supplemental Item');
        $('#supplementalItemModal').modal('show');
    });

    // ═══ REMOVE LINE ITEM ════════════════════════════════

    $(document).on('click', '.btn-remove-line', function(){
        if (!confirm('Remove this item?')) return;
        var id = $(this).data('id');
        var url = ppmpType==='common' ? admin_url+'procurement/ppmp/delete_common_item/'+id : admin_url+'procurement/ppmp/delete_item/'+id;
        $.post(url, {ppmp_id: ppmpId}, function(r){ var res=JSON.parse(r); if(res.success){alert_float('success',res.message);location.reload();}else{alert_float('danger',res.message);} });
    });

    $(document).on('change', '.line-qty', function(){
        var id=$(this).data('id'), qty=$(this).val();
        if(!qty||qty<1)return;
        var url = ppmpType==='common' ? admin_url+'procurement/ppmp/update_common_item/'+id : admin_url+'procurement/ppmp/update_item/'+id;
        var d = {ppmp_id: ppmpId, quantity:qty};
        $.post(url, d, function(r){ if(JSON.parse(r).success) location.reload(); });
    });

    // ═══ FILE UPLOAD (auto-saves first if needed) ════════

    var $zone = $('#uploadZone'), $fi = $('#attachmentFileInput');
    if ($zone.length) {
        $zone.on('dragover', function(e){ e.preventDefault(); $(this).addClass('dragover'); });
        $zone.on('dragleave drop', function(){ $(this).removeClass('dragover'); });
        $zone.on('drop', function(e){
            if (!validateAttachmentMeta()) return;
            e.preventDefault(); $(this).removeClass('dragover');
            var files = e.originalEvent.dataTransfer.files;
            if (files.length) {
                ensureSaved(function(){
                    $fi[0].files = files;
                    doUpload();
                });
            }
        });
        $fi.on('click', function(e){
            if (!validateAttachmentMeta()) {
                e.preventDefault();
                e.stopPropagation();
                return false;
            }
        });
        $fi.on('change', function(){
            if (!this.files.length) return;
            ensureSaved(function(){ doUpload(); });
        });
    }

    function doUpload(){
        var fd = new FormData($('#uploadForm')[0]);
        $zone.find('p').first().html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
        $.ajax({
            url: admin_url + 'procurement/ppmp/upload_attachment/' + ppmpId,
            type:'POST', data:fd, processData:false, contentType:false,
            success: function(r){
                var res=JSON.parse(r);
                if(res.success){alert_float('success',res.message);location.reload();}
                else{alert_float('danger',res.message);resetAttachmentArea();}
            },
            error: function(){alert_float('danger','Upload failed.');resetAttachmentArea();}
        });
    }
    $('#btnAddDocumentLink').on('click', function(){
        if (!validateAttachmentMeta()) return;
        if (!$('#externalUrlInput').val().trim()) {
            alert_float('warning', 'Hosted document URL is required.');
            return;
        }
        ensureSaved(function(){
            $.post(admin_url + 'procurement/ppmp/upload_attachment/' + ppmpId, $('#uploadForm').serialize(), function(r){
                var res = JSON.parse(r);
                if (res.success) { alert_float('success', res.message); location.reload(); }
                else { alert_float('danger', res.message); }
            });
        });
    });

    // ═══ PREVIEW MODAL ═══════════════════════════════════

    $(document).on('click', '.btn-preview-file', function(){
        var url=$(this).data('url'), name=$(this).data('name'), ext=$(this).data('ext').toLowerCase(), sourceType=$(this).data('source-type') || 'file';
        $('#previewFileName').text(name); $('#previewDlBtn').attr('href',url);
        $('#previewDlBtn').html(sourceType === 'link' ? '<i class="fa fa-external-link"></i> Open Link' : '<i class="fa fa-download"></i> Download');
        var h;
        if(sourceType === 'link') h='<iframe src="'+url+'" style="width:100%;height:72vh;border:1px solid #dee2e6;background:#fff;" frameborder="0"></iframe>';
        else if(['jpg','jpeg','png','gif','webp','svg'].indexOf(ext)>-1) h='<img src="'+url+'" style="max-width:100%;max-height:72vh;border:1px solid #dee2e6;border-radius:4px;" />';
        else if(ext==='pdf') h='<iframe src="'+url+'" style="width:100%;height:450px;border:1px solid #dee2e6;" frameborder="0"></iframe>';
        else h='<div style="text-align:center;color:#6c757d;padding:30px;"><i class="fa fa-file-o" style="font-size:48px;display:block;margin-bottom:12px;"></i><p><strong>'+esc(name)+'</strong></p><p>Preview not available. Click Download.</p></div>';
        $('#previewArea').html(h); $('#previewModal').modal('show');
    });

    // ═══ DELETE ATTACHMENT ════════════════════════════════

    $(document).on('click', '.btn-delete-att', function(){
        if(!confirm('Remove this attachment?'))return;
        $.post(admin_url+'procurement/ppmp/delete_attachment/'+$(this).data('id'),{ppmp_id: ppmpId},function(r){var res=JSON.parse(r);if(res.success){alert_float('success',res.message);location.reload();}else{alert_float('danger',res.message);}});
    });

});

function esc(t){ var m={'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}; return t?t.replace(/[&<>"']/g,function(c){return m[c];}):'';}
</script>
