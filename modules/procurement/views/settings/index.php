<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
if (!function_exists('procurement_settings_label')) {
    function procurement_settings_badge($type, $text = '')
    {
        $type = strtolower(trim((string) $type));
        $map = [
            'recommended' => ['class' => 'proc-settings-badge-recommended', 'label' => 'Recommended'],
            'advanced' => ['class' => 'proc-settings-badge-advanced', 'label' => 'Advanced'],
            'high-impact' => ['class' => 'proc-settings-badge-high-impact', 'label' => 'High Impact'],
        ];

        if (!isset($map[$type])) {
            return '';
        }

        $label = $text !== '' ? $text : $map[$type]['label'];

        return ' <span class="proc-settings-badge ' . $map[$type]['class'] . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
if (!function_exists('procurement_settings_label')) {
    function procurement_settings_label($text, $help = '', $badge = '')
    {
        $html = '<span>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span>';
        if ($badge !== '') {
            $html .= procurement_settings_badge($badge);
        }
        if ($help !== '') {
            $html .= ' <span class="proc-settings-help-tip" data-toggle="tooltip" data-placement="top" title="' . htmlspecialchars($help, ENT_QUOTES, 'UTF-8') . '"><i class="fa fa-question-circle"></i></span>';
        }

        return $html;
    }
}
?>
<div id="wrapper">
    <div class="content">
        <style>
            .proc-settings-guide {
                margin-bottom: 18px;
                border: 1px solid #d8ead3;
                background: linear-gradient(135deg, #f8fff5 0%, #eef8ea 100%);
                border-radius: 12px;
                padding: 16px 18px;
            }
            .proc-settings-guide h4 {
                margin: 0 0 8px;
                color: #23411c;
                font-weight: 700;
            }
            .proc-settings-guide p,
            .proc-settings-guide li {
                font-size: 12px;
                color: #476141;
            }
            .proc-settings-section-note {
                margin-bottom: 12px;
                padding: 10px 12px;
                border-left: 4px solid #3f7b31;
                background: #f7fbf5;
                color: #36552f;
                font-size: 12px;
                border-radius: 6px;
            }
            .proc-settings-help-tip {
                color: #3f7b31;
                cursor: pointer;
                font-size: 13px;
            }
            .proc-settings-inline-help {
                margin-top: 6px;
                font-size: 11px;
                color: #6f7f68;
            }
            .proc-settings-badge {
                display: inline-block;
                margin-left: 6px;
                padding: 2px 7px;
                border-radius: 999px;
                font-size: 10px;
                font-weight: 700;
                letter-spacing: .02em;
                vertical-align: middle;
                text-transform: uppercase;
            }
            .proc-settings-badge-recommended {
                background: #e8f7e7;
                color: #24653a;
                border: 1px solid #b7dfbb;
            }
            .proc-settings-badge-advanced {
                background: #fff4da;
                color: #8a5a00;
                border: 1px solid #f0cf89;
            }
            .proc-settings-badge-high-impact {
                background: #fde8e8;
                color: #a12929;
                border: 1px solid #f1b8b8;
            }
            .proc-settings-badge-legend {
                margin-top: 12px;
                display: flex;
                gap: 6px;
                flex-wrap: wrap;
            }
        </style>
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_page_header(array(
                    'title' => _l('procurement_settings'),
                    'subtitle' => 'Procurement overview for module configuration, uploads, and reference data',
                    'icon' => 'fa-cog'
                )); ?>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <ul class="nav nav-pills nav-stacked">
                    <li class="active"><a data-toggle="tab" href="#tab-general">General Settings</a></li>
                    <li><a data-toggle="tab" href="#tab-uploads">Upload Settings</a></li>
                    <li><a data-toggle="tab" href="#tab-categories">Categories</a></li>
                    <li><a data-toggle="tab" href="#tab-project-titles">Project / Procurement Titles</a></li>
                    <li><a data-toggle="tab" href="#tab-descriptions">General Descriptions</a></li>
                    <li><a data-toggle="tab" href="#tab-project-types">Project Types</a></li>
                    <li><a data-toggle="tab" href="#tab-modes">Procurement Modes</a></li>
                    <li><a data-toggle="tab" href="#tab-fund-sources">Fund Sources</a></li>
                    <li><a data-toggle="tab" href="#tab-departments">Departments</a></li>
                </ul>
                <div class="proc-settings-guide">
                    <h4><i class="fa fa-map-signs"></i> Admin Guide</h4>
                    <p>This page controls the master data and defaults used by PPMP creation, uploads, numbering, and approval references.</p>
                    <ul style="padding-left:18px; margin-bottom:0;">
                        <li><strong>General</strong> changes numbering and default options used during PPMP creation.</li>
                        <li><strong>Uploads</strong> controls which file types users can attach and how large those files can be.</li>
                        <li><strong>Categories, Modes, Fund Sources, Departments</strong> feed the dropdowns end users choose from in live forms.</li>
                    </ul>
                    <div class="proc-settings-badge-legend">
                        <?php echo procurement_settings_badge('recommended'); ?>
                        <?php echo procurement_settings_badge('advanced'); ?>
                        <?php echo procurement_settings_badge('high-impact'); ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="tab-content">
                    <!-- General -->
                    <div id="tab-general" class="tab-pane fade in active">
                        <?php echo procurement_panel_open('General Settings', 'fa-sliders'); ?>
                            <div class="panel-body">
                                <div class="proc-settings-section-note">
                                    Use this tab when you need to change how PPMP control numbers are generated or what default choices appear before a request starts moving through the workflow.
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Control Number Prefix', 'This text appears at the start of each generated PPMP control number. Change this if your office wants a different identifier like PPMP, SUPP, or APP.', 'recommended'); ?></label>
                                    <input type="text" class="form-control setting-input" data-key="procurement_control_prefix" value="<?php echo $settings['procurement_control_prefix']; ?>" />
                                    <div class="proc-settings-inline-help">Effect: new control numbers will begin with this prefix.</div>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Control Number Format', 'Defines the pattern used when building the control number. Use placeholders to keep numbering consistent across years and sequences.', 'high-impact'); ?></label>
                                    <input type="text" class="form-control setting-input" data-key="procurement_control_format" value="<?php echo $settings['procurement_control_format']; ?>" />
                                    <p class="help-block">Use: {PREFIX}, {YEAR}, {SEQ} as placeholders.</p>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Sequence Padding', 'Controls how many digits the running sequence should always show. Example: padding 5 turns sequence 12 into 00012.', 'recommended'); ?></label>
                                    <input type="number" class="form-control setting-input" data-key="procurement_sequence_pad" value="<?php echo $settings['procurement_sequence_pad']; ?>" />
                                    <div class="proc-settings-inline-help">Effect: larger padding makes all generated sequence values fixed-width.</div>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Pre-Procurement Conference Options', 'These values appear as the selectable choices for the pre-procurement conference question on PPMP-related forms. Separate each option with commas.', 'advanced'); ?> <small class="text-muted">(comma-separated)</small></label>
                                    <input type="text" class="form-control setting-input" data-key="procurement_pre_procurement_options" value="<?php echo $settings['procurement_pre_procurement_options']; ?>" />
                                    <div class="proc-settings-inline-help">Effect: users will see these exact choices in the corresponding dropdown or status field.</div>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Enable Vice President Recommendation Step', 'When disabled, PPMP routing skips the Vice President recommendation stage entirely and automatically moves from FMS to the next enabled approval stage. When enabled, BAC may still manually skip the VP step on individual records.', 'high-impact'); ?></label>
                                    <div class="checkbox checkbox-primary" style="margin-top:8px;">
                                        <input type="checkbox" class="setting-input" data-key="procurement_enable_vp_recommendation" value="1" <?php echo !empty($settings['procurement_enable_vp_recommendation']) ? 'checked' : ''; ?> />
                                        <label>Include VP Recommendation in the PPMP approval flow</label>
                                    </div>
                                    <div class="proc-settings-inline-help">Effect: disabled means FMS goes straight to the next enabled approval stage.</div>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Enable University President Approval Step', 'When disabled, PPMP routing skips the University President approval stage entirely and automatically moves from the prior approval step to Completed. When enabled, BAC may still manually skip the President step on individual records.', 'high-impact'); ?></label>
                                    <div class="checkbox checkbox-primary" style="margin-top:8px;">
                                        <input type="checkbox" class="setting-input" data-key="procurement_enable_president_approval" value="1" <?php echo !empty($settings['procurement_enable_president_approval']) ? 'checked' : ''; ?> />
                                        <label>Include University President Approval in the PPMP approval flow</label>
                                    </div>
                                    <div class="proc-settings-inline-help">Effect: disabled means the prior approval step goes straight to Completed.</div>
                                </div>
                                <button type="button" class="btn btn-primary btn-save-settings">
                                    <i class="fa fa-save"></i> Save Settings
                                </button>
                            </div>
                        <?php echo procurement_panel_close(); ?>
                    </div>

                    <!-- Uploads -->
                    <div id="tab-uploads" class="tab-pane fade">
                        <?php echo procurement_panel_open('Upload Settings', 'fa-upload'); ?>
                            <div class="panel-body">
                                <div class="proc-settings-section-note">
                                    This tab protects the system from unsupported uploads and helps administrators enforce consistent file requirements for procurement documents.
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Max File Size (MB)', 'Sets the largest upload size a user can attach in the Procurement module. If a file is bigger than this, the upload will be rejected.', 'high-impact'); ?></label>
                                    <input type="number" class="form-control setting-input" data-key="procurement_max_file_size" value="<?php echo $settings['procurement_max_file_size']; ?>" />
                                    <div class="proc-settings-inline-help">Effect: users must compress or split files larger than this limit.</div>
                                </div>
                                <div class="form-group">
                                    <label><?php echo procurement_settings_label('Allowed Extensions', 'These are the only file extensions the module will accept for procurement uploads. Deactivating an extension prevents future uploads using that file type.', 'high-impact'); ?></label>
                                    <p class="help-block">Manage file extensions that can be uploaded.</p>
                                    <table class="table table-condensed table-bordered" id="extensionsTable">
                                        <thead><tr><th>Extension</th><th>Active</th><th>Actions</th></tr></thead>
                                        <tbody>
                                            <?php foreach ($allowed_extensions as $ext): ?>
                                            <tr>
                                                <td><?php echo $ext['extension']; ?></td>
                                                <td><span class="label label-<?php echo $ext['is_active'] ? 'success' : 'default'; ?>"><?php echo $ext['is_active'] ? 'Yes' : 'No'; ?></span></td>
                                                <td>
                                                    <button
                                                        type="button"
                                                        class="btn btn-xs btn-info btn-edit-dropdown"
                                                        data-table="allowed_extensions"
                                                        data-id="<?php echo $ext['id']; ?>"
                                                        data-title="Allowed Extension"
                                                        data-fields='<?php echo json_encode(['extension']); ?>'
                                                        data-row='<?php echo json_encode([
                                                            'id' => $ext['id'],
                                                            'extension' => $ext['extension'],
                                                            'is_active' => (int) $ext['is_active'],
                                                        ]); ?>'>
                                                        <i class="fa fa-pencil"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="allowed_extensions" data-id="<?php echo $ext['id']; ?>">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                    <div class="input-group">
                                        <input type="text" class="form-control" id="newExtension" placeholder="e.g. zip" />
                                        <span class="input-group-btn">
                                            <button class="btn btn-info" id="btnAddExtension"><i class="fa fa-plus"></i> Add</button>
                                        </span>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-primary btn-save-settings">
                                    <i class="fa fa-save"></i> Save Settings
                                </button>
                            </div>
                        <?php echo procurement_panel_close(); ?>
                    </div>

                    <div id="tab-project-titles" class="tab-pane fade">
                        <?php echo procurement_panel_open('General Description and Objective of the Project to be Procured', 'fa-list-alt'); ?>
                            <div class="panel-body">
                                <div class="proc-settings-section-note">
                                    This master list feeds the `Project / Procurement Title` dropdown on both Common and Supplemental PPMP forms. End users may still enter a custom title, and those user-submitted titles are stored here separately with the `User Submitted` tag. Only records marked `Show in Dropdown = Yes` appear in the PPMP dropdown.
                                </div>

                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th style="width:6%;">#</th>
                                            <th>Project / Procurement Title</th>
                                            <th style="width:14%;">Source</th>
                                            <th style="width:12%;">Show in Dropdown</th>
                                            <th style="width:10%;">Sort Order</th>
                                            <th style="width:8%;">Active</th>
                                            <th style="width:10%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (($project_titles ?? []) as $row): ?>
                                        <?php
                                        $source_type = strtolower((string) ($row['source_type'] ?? 'admin'));
                                        $source_label = $source_type === 'default_seed'
                                            ? '<span class="label label-success">Default Seed</span>'
                                            : ($source_type === 'user'
                                                ? '<span class="label label-warning">User Submitted</span>'
                                                : '<span class="label label-info">Admin Added</span>');
                                        ?>
                                        <tr>
                                            <td><?php echo (int) $row['id']; ?></td>
                                            <td><?php echo nl2br(htmlspecialchars((string) ($row['name'] ?? ''))); ?></td>
                                            <td><?php echo $source_label; ?></td>
                                            <td>
                                                <span class="label label-<?php echo !empty($row['show_in_dropdown']) ? 'success' : 'default'; ?>">
                                                    <?php echo !empty($row['show_in_dropdown']) ? 'Yes' : 'No'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo (int) ($row['sort_order'] ?? 0); ?></td>
                                            <td>
                                                <span class="label label-<?php echo !empty($row['is_active']) ? 'success' : 'default'; ?>">
                                                    <?php echo !empty($row['is_active']) ? 'Yes' : 'No'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-xs btn-info btn-edit-dropdown"
                                                    data-table="project_titles"
                                                    data-id="<?php echo (int) $row['id']; ?>"
                                                    data-title="Project / Procurement Title"
                                                    data-fields='["name","source_type","show_in_dropdown","sort_order"]'
                                                    data-row='<?php echo json_encode($row); ?>'>
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="project_titles" data-id="<?php echo (int) $row['id']; ?>">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <hr />
                                <h5>Add New Admin-Managed Title</h5>
                                <div class="row">
                                    <div class="col-md-7">
                                        <div class="form-group">
                                            <label>Project / Procurement Title</label>
                                            <textarea class="form-control" id="newProjectTitleName" rows="4" placeholder="Enter the general description and objective of the project to be procured"></textarea>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Show in Dropdown</label>
                                            <select class="form-control" id="newProjectTitleShow">
                                                <option value="1">Yes</option>
                                                <option value="0">No</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Sort Order</label>
                                            <input type="number" class="form-control" id="newProjectTitleSort" value="<?php echo count($project_titles ?? []) + 1; ?>" min="0" />
                                        </div>
                                    </div>
                                    <div class="col-md-1" style="display:flex; align-items:flex-end;">
                                        <button type="button" class="btn btn-info" id="btnAddProjectTitle" style="margin-bottom:15px;">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>

                                <hr />
                                <h5>Manual Input Project Title Prefixes</h5>
                                <div class="proc-settings-section-note">
                                    This list feeds the `Project Title` dropdown that appears only when an end user selects `Other / Manual Input` on the PPMP create form. The final PPMP title becomes `Project Title + Purpose`.
                                </div>

                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th style="width:8%;">#</th>
                                            <th>Project Title</th>
                                            <th style="width:12%;">Sort Order</th>
                                            <th style="width:10%;">Active</th>
                                            <th style="width:10%;">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach (($project_title_prefixes ?? []) as $row): ?>
                                        <tr>
                                            <td><?php echo (int) ($row['id'] ?? 0); ?></td>
                                            <td><?php echo htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                            <td><?php echo (int) ($row['sort_order'] ?? 0); ?></td>
                                            <td>
                                                <span class="label label-<?php echo !empty($row['is_active']) ? 'success' : 'default'; ?>">
                                                    <?php echo !empty($row['is_active']) ? 'Yes' : 'No'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-xs btn-info btn-edit-dropdown"
                                                    data-table="project_title_prefixes"
                                                    data-id="<?php echo (int) ($row['id'] ?? 0); ?>"
                                                    data-title="Project Title Prefix"
                                                    data-fields='["name","sort_order"]'
                                                    data-row='<?php echo json_encode($row); ?>'>
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="project_title_prefixes" data-id="<?php echo (int) ($row['id'] ?? 0); ?>">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="form-group">
                                            <label>Project Title</label>
                                            <input type="text" class="form-control" id="newProjectTitlePrefixName" placeholder="Enter the reusable project title prefix" />
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Sort Order</label>
                                            <input type="number" class="form-control" id="newProjectTitlePrefixSort" value="<?php echo count($project_title_prefixes ?? []) + 1; ?>" min="0" />
                                        </div>
                                    </div>
                                    <div class="col-md-1" style="display:flex; align-items:flex-end;">
                                        <button type="button" class="btn btn-info" id="btnAddProjectTitlePrefix" style="margin-bottom:15px;">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php echo procurement_panel_close(); ?>
                    </div>

                    <?php
                    $procurement_modes_grouped = [];
                    foreach (($procurement_modes ?? []) as $mode_row) {
                        $group_name = strtoupper(trim((string) ($mode_row['mode_group'] ?? 'PROCUREMENT DIVISION')));
                        if ($group_name === '') {
                            $group_name = 'PROCUREMENT DIVISION';
                        }
                        $procurement_modes_grouped[$group_name][] = $mode_row;
                    }
                    $mode_groups_order = ['PROCUREMENT DIVISION', 'BIDS AND AWARDS COMMITTEE'];
                    $fund_source_parent_options = [];
                    foreach (($fund_sources ?? []) as $fund_source_row) {
                        if (!empty($fund_source_row['parent_id'])) {
                            continue;
                        }
                        $fund_source_parent_options[] = [
                            'id' => (int) ($fund_source_row['id'] ?? 0),
                            'name' => (string) ($fund_source_row['name'] ?? ''),
                        ];
                    }

                    // Generate tabs for each dropdown type
                    $dropdown_tabs = [
                        'categories'        => ['title' => 'Categories', 'data' => $categories, 'fields' => ['name', 'description']],
                        'descriptions'      => ['title' => 'General Descriptions', 'data' => $general_descriptions, 'fields' => ['name'], 'table' => 'general_descriptions'],
                        'project-types'     => ['title' => 'Project Types', 'data' => $project_types, 'fields' => ['name'], 'table' => 'project_types'],
                        'fund-sources'      => ['title' => 'Fund Sources', 'data' => $fund_sources, 'fields' => ['name', 'code', 'parent_id'], 'table' => 'fund_sources'],
                        'departments'       => ['title' => 'Departments', 'data' => $departments, 'fields' => ['name', 'code', 'vp_area']],
                    ];
                    foreach ($dropdown_tabs as $tab_key => $tab_info):
                        $table_name = isset($tab_info['table']) ? $tab_info['table'] : $tab_key;
                    ?>
                    <div id="tab-<?php echo $tab_key; ?>" class="tab-pane fade">
                        <?php echo procurement_panel_open($tab_info['title'], 'fa-table'); ?>
                            <div class="panel-body">
                                <div class="proc-settings-section-note">
                                    <?php
                                    $section_notes = [
                                        'categories' => 'Categories help classify procurement requests and keep reports grouped meaningfully.',
                                        'descriptions' => 'General descriptions act as reusable text choices that reduce repeated manual encoding.',
                                        'project-types' => 'Project types help end users tag requests correctly for reporting and workflow filtering.',
                                        'modes' => 'Procurement modes drive how requests are classified and may affect thresholds or routing logic.',
                                        'fund-sources' => 'Fund sources tell the system what funding bucket a request belongs to and support reporting and approvals.',
                                        'departments' => 'Departments identify where requests originate and can affect role assignments, reporting, and VP area mapping.',
                                    ];
                                    echo htmlspecialchars($section_notes[$tab_key] ?? 'Maintain this reference list carefully because end users will select from it in live forms.', ENT_QUOTES, 'UTF-8');
                                    ?>
                                </div>
                                <table class="table table-striped table-bordered">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <?php foreach ($tab_info['fields'] as $f): ?>
                                            <th><?php echo $tab_key === 'fund-sources' && $f === 'parent_id' ? 'Parent Fund' : ucfirst(str_replace('_', ' ', $f)); ?></th>
                                            <?php endforeach; ?>
                                            <th>Active</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($tab_info['data'] as $row): ?>
                                        <tr>
                                            <td><?php echo $row['id']; ?></td>
                                            <?php foreach ($tab_info['fields'] as $f): ?>
                                            <td>
                                                <?php if ($tab_key === 'fund-sources' && $f === 'name'): ?>
                                                    <?php echo htmlspecialchars((string) ($row['hierarchy_name'] ?? ($row[$f] ?? ''))); ?>
                                                <?php elseif ($tab_key === 'fund-sources' && $f === 'parent_id'): ?>
                                                    <?php echo htmlspecialchars((string) ($row['parent_name'] ?? '—')); ?>
                                                <?php else: ?>
                                                    <?php echo htmlspecialchars($row[$f] ?? ''); ?>
                                                <?php endif; ?>
                                            </td>
                                            <?php endforeach; ?>
                                            <td>
                                                <span class="label label-<?php echo (isset($row['is_active']) && $row['is_active']) ? 'success' : 'default'; ?>">
                                                    <?php echo (isset($row['is_active']) && $row['is_active']) ? 'Yes' : 'No'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <button
                                                    type="button"
                                                    class="btn btn-xs btn-info btn-edit-dropdown"
                                                    data-table="<?php echo $table_name; ?>"
                                                    data-id="<?php echo $row['id']; ?>"
                                                    data-title="<?php echo htmlspecialchars($tab_info['title'], ENT_QUOTES, 'UTF-8'); ?>"
                                                    data-fields='<?php echo json_encode($tab_info['fields']); ?>'
                                                    data-row='<?php echo json_encode($row); ?>'>
                                                    <i class="fa fa-pencil"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="<?php echo $table_name; ?>" data-id="<?php echo $row['id']; ?>">
                                                    <i class="fa fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>

                                <hr />
                                <h5>Add New</h5>
                                <div class="row">
                                    <?php foreach ($tab_info['fields'] as $f): ?>
                                    <div class="col-md-<?php echo (12 / max(count($tab_info['fields']), 1)); ?>">
                                        <div class="form-group">
                                            <label><?php echo ucfirst(str_replace('_', ' ', $f)); ?></label>
                                            <?php if ($tab_key === 'fund-sources' && $f === 'parent_id'): ?>
                                            <select class="form-control new-dropdown-field" data-field="<?php echo $f; ?>">
                                                <option value="">-- No Parent (Top-Level Fund) --</option>
                                                <?php foreach ($fund_source_parent_options as $parent_option): ?>
                                                <option value="<?php echo (int) $parent_option['id']; ?>"><?php echo htmlspecialchars((string) $parent_option['name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                            <div class="proc-settings-inline-help">Optional. Use this when the fund should appear under a parent fund such as `GAA / 164`.</div>
                                            <?php elseif ($f === 'vp_area'): ?>
                                            <select class="form-control new-dropdown-field" data-field="<?php echo $f; ?>">
                                                <option value="">-- Select VP Area --</option>
                                                <option value="Administration">Administration</option>
                                                <option value="Academic Affairs">Academic Affairs</option>
                                                <option value="Business Affairs">Business Affairs</option>
                                                <option value="Research and Extension">Research and Extension</option>
                                            </select>
                                            <?php else: ?>
                                            <input type="text" class="form-control new-dropdown-field" data-field="<?php echo $f; ?>" />
                                            <div class="proc-settings-inline-help">
                                                <?php
                                                $field_help = [
                                                    'name' => 'This is what users and admins will see in dropdowns and listings.',
                                                    'description' => 'Use this to explain the item internally or add context for administrators.',
                                                    'code' => 'Use short, stable codes when the value is referenced in reports, routing, or integrations.',
                                                ];
                                                echo htmlspecialchars($field_help[$f] ?? 'This value becomes part of the live reference data used by the module.', ENT_QUOTES, 'UTF-8');
                                                ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn btn-info btn-add-dropdown" data-table="<?php echo $table_name; ?>">
                                    <i class="fa fa-plus"></i> Add
                                </button>
                            </div>
                        <?php echo procurement_panel_close(); ?>
                    </div>
                    <?php endforeach; ?>

                    <div id="tab-modes" class="tab-pane fade">
                        <?php echo procurement_panel_open('Procurement Modes and Documentary Requirements', 'fa-sitemap'); ?>
                            <div class="panel-body">
                                <div class="proc-settings-section-note">
                                    Maintain the official Mode of Procurement master list here. Each mode belongs to either the `Procurement Division` or the `Bids and Awards Committee` group, and each mode can carry its own `Documentary Requirements` list for RFQ printing.
                                </div>

                                <?php foreach ($mode_groups_order as $mode_group_name): ?>
                                    <?php $group_rows = $procurement_modes_grouped[$mode_group_name] ?? []; ?>
                                    <div class="panel panel-default" style="margin-bottom:18px;">
                                        <div class="panel-heading" style="font-weight:700;">
                                            <?php echo htmlspecialchars($mode_group_name, ENT_QUOTES, 'UTF-8'); ?>
                                        </div>
                                        <div class="panel-body">
                                            <table class="table table-striped table-bordered">
                                                <thead>
                                                    <tr>
                                                        <th style="width:6%;">#</th>
                                                        <th style="width:30%;">Mode of Procurement Name</th>
                                                        <th style="width:12%;">Code</th>
                                                        <th>Documentary Requirements</th>
                                                        <th style="width:8%;">Active</th>
                                                        <th style="width:12%;">Actions</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php if (!empty($group_rows)): ?>
                                                        <?php foreach ($group_rows as $row): ?>
                                                            <tr>
                                                                <td><?php echo (int) ($row['id'] ?? 0); ?></td>
                                                                <td>
                                                                    <strong><?php echo htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong>
                                                                    <div class="text-muted" style="margin-top:4px;">Group: <?php echo htmlspecialchars((string) ($row['mode_group'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                                                                </td>
                                                                <td><?php echo htmlspecialchars((string) ($row['code'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                                                <td>
                                                                    <?php if (!empty($row['documentary_requirements'])): ?>
                                                                        <ol style="padding-left:18px; margin-bottom:8px;">
                                                                            <?php foreach ($row['documentary_requirements'] as $requirement): ?>
                                                                                <li style="margin-bottom:8px;">
                                                                                    <div><?php echo htmlspecialchars((string) ($requirement['requirement_text'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div>
                                                                                    <div style="margin-top:4px;">
                                                                                        <?php if (!empty($requirement['document_code'])): ?>
                                                                                            <span class="label label-default" title="<?php echo htmlspecialchars((string) $requirement['document_code'], ENT_QUOTES, 'UTF-8'); ?>" data-toggle="tooltip">
                                                                                                Code:
                                                                                                <span style="display:inline-block; max-width:140px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; vertical-align:bottom;">
                                                                                                    <?php echo htmlspecialchars((string) $requirement['document_code'], ENT_QUOTES, 'UTF-8'); ?>
                                                                                                </span>
                                                                                            </span>
                                                                                        <?php endif; ?>
                                                                                        <?php if (!empty($requirement['is_required_for_vendor_quotation'])): ?>
                                                                                            <span class="label label-danger">Required for RFQ Response</span>
                                                                                        <?php endif; ?>
                                                                                        <?php if (!empty($requirement['requires_registration_date'])): ?>
                                                                                            <span class="label label-info">Needs Registration Date</span>
                                                                                        <?php endif; ?>
                                                                                        <?php if (!empty($requirement['requires_expiration_date'])): ?>
                                                                                            <span class="label label-warning">Needs Expiration Date</span>
                                                                                        <?php endif; ?>
                                                                                    </div>
                                                                                    <div style="margin-top:4px;">
                                                                                        <button
                                                                                            type="button"
                                                                                            class="btn btn-xs btn-info btn-edit-documentary-requirement"
                                                                                            data-row='<?php echo json_encode($requirement); ?>'
                                                                                            data-mode-name="<?php echo htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>">
                                                                                            <i class="fa fa-pencil"></i> Edit
                                                                                        </button>
                                                                                        <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="mode_documentary_requirements" data-id="<?php echo (int) ($requirement['id'] ?? 0); ?>">
                                                                                            <i class="fa fa-trash"></i> Delete
                                                                                        </button>
                                                                                    </div>
                                                                                </li>
                                                                            <?php endforeach; ?>
                                                                        </ol>
                                                                    <?php else: ?>
                                                                        <span class="text-muted">No documentary requirements yet.</span>
                                                                    <?php endif; ?>
                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-xs btn-success btn-add-documentary-requirement"
                                                                        data-mode-id="<?php echo (int) ($row['id'] ?? 0); ?>"
                                                                        data-mode-name="<?php echo htmlspecialchars((string) ($row['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>"
                                                                        data-next-sort="<?php echo count($row['documentary_requirements'] ?? []) + 1; ?>">
                                                                        <i class="fa fa-plus"></i> Add Requirement
                                                                    </button>
                                                                </td>
                                                                <td>
                                                                    <span class="label label-<?php echo !empty($row['is_active']) ? 'success' : 'default'; ?>">
                                                                        <?php echo !empty($row['is_active']) ? 'Yes' : 'No'; ?>
                                                                    </span>
                                                                </td>
                                                                <td>
                                                                    <button
                                                                        type="button"
                                                                        class="btn btn-xs btn-info btn-edit-dropdown"
                                                                        data-table="modes"
                                                                        data-id="<?php echo (int) ($row['id'] ?? 0); ?>"
                                                                        data-title="Procurement Mode"
                                                                        data-fields='["name","code","mode_group","sort_order"]'
                                                                        data-row='<?php echo json_encode($row); ?>'>
                                                                        <i class="fa fa-pencil"></i>
                                                                    </button>
                                                                    <button type="button" class="btn btn-xs btn-danger btn-delete-dropdown" data-table="modes" data-id="<?php echo (int) ($row['id'] ?? 0); ?>">
                                                                        <i class="fa fa-trash"></i>
                                                                    </button>
                                                                </td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    <?php else: ?>
                                                        <tr>
                                                            <td colspan="6" class="text-muted text-center">No procurement modes available in this group.</td>
                                                        </tr>
                                                    <?php endif; ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                <?php endforeach; ?>

                                <hr />
                                <h5>Add New Procurement Mode</h5>
                                <div class="row">
                                    <div class="col-md-5">
                                        <div class="form-group">
                                            <label>Mode of Procurement Name</label>
                                            <input type="text" class="form-control" id="newModeName" />
                                        </div>
                                    </div>
                                    <div class="col-md-2">
                                        <div class="form-group">
                                            <label>Code</label>
                                            <input type="text" class="form-control" id="newModeCode" />
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group">
                                            <label>Group</label>
                                            <select class="form-control" id="newModeGroup">
                                                <option value="PROCUREMENT DIVISION">PROCUREMENT DIVISION</option>
                                                <option value="BIDS AND AWARDS COMMITTEE">BIDS AND AWARDS COMMITTEE</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-1">
                                        <div class="form-group">
                                            <label>Sort</label>
                                            <input type="number" class="form-control" id="newModeSort" value="<?php echo count($procurement_modes ?? []) + 1; ?>" min="0" />
                                        </div>
                                    </div>
                                    <div class="col-md-1" style="display:flex; align-items:flex-end;">
                                        <button type="button" class="btn btn-info" id="btnAddMode" style="margin-bottom:15px;">
                                            <i class="fa fa-plus"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php echo procurement_panel_close(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editDropdownModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> <span id="editDropdownModalTitle">Edit Record</span></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="editDropdownTable" />
                <input type="hidden" id="editDropdownId" />
                <div id="editDropdownFields"></div>
                <div class="form-group">
                    <label>Status</label>
                    <select class="form-control" id="editDropdownActive">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSaveDropdownChanges">
                    <i class="fa fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="documentaryRequirementModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-file-text-o"></i> <span id="documentaryRequirementModalTitle">Documentary Requirement</span></h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="documentaryRequirementId" />
                <input type="hidden" id="documentaryRequirementModeId" />
                <div class="form-group">
                    <label>Mode of Procurement</label>
                    <input type="text" class="form-control" id="documentaryRequirementModeName" readonly />
                </div>
                <div class="form-group">
                    <label>Documentary Requirement</label>
                    <textarea class="form-control" id="documentaryRequirementText" rows="4"></textarea>
                </div>
                <div class="form-group">
                    <label>Document Code</label>
                    <input type="text" class="form-control" id="documentaryRequirementCode" placeholder="e.g. mayors_permit" />
                    <p class="text-muted" style="margin-top:6px;">Used to identify the vendor document type across RFQ compliance checks.</p>
                </div>
                <div class="row">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Sort Order</label>
                            <input type="number" class="form-control" id="documentaryRequirementSort" min="0" value="1" />
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label>Status</label>
                            <select class="form-control" id="documentaryRequirementActive">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="checkbox checkbox-primary" style="margin-top:28px;">
                            <input type="checkbox" id="documentaryRequirementVendorQuotationRequired" value="1">
                            <label for="documentaryRequirementVendorQuotationRequired">Required for RFQ response</label>
                        </div>
                    </div>
                </div>
                <div class="row">
                    <div class="col-md-6">
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" id="documentaryRequirementRegistrationRequired" value="1">
                            <label for="documentaryRequirementRegistrationRequired">Require registration date on vendor upload</label>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" id="documentaryRequirementExpirationRequired" value="1">
                            <label for="documentaryRequirementExpirationRequired">Require expiration date on vendor upload</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnSaveDocumentaryRequirement">
                    <i class="fa fa-save"></i> Save Requirement
                </button>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
var admin_url = '<?php echo admin_url(); ?>';
var fundSourceParentOptions = <?php echo json_encode($fund_source_parent_options); ?>;

$(function(){
    var procurementHelpByKey = {
        procurement_control_prefix: 'Prefix added at the start of every new procurement control number.',
        procurement_control_format: 'Pattern used to generate control numbers. Use placeholders to keep the numbering automatic.',
        procurement_sequence_pad: 'Number of digits reserved for the running sequence.',
        procurement_pre_procurement_options: 'Comma-separated values that users will see as pre-procurement conference options.',
        procurement_enable_vp_recommendation: 'Global toggle for the Vice President recommendation stage in the PPMP workflow.',
        procurement_enable_president_approval: 'Global toggle for the University President approval stage in the PPMP workflow.',
        procurement_max_file_size: 'Maximum upload size allowed per file in the Procurement module.'
    };

    function attachProcurementSettingsHelp(root) {
        var $root = $(root || document);
        $root.find('.setting-input').each(function() {
            var key = $(this).data('key');
            var help = procurementHelpByKey[key];
            if (!help) {
                return;
            }
            if (!$(this).attr('title')) {
                $(this).attr({
                    'title': help,
                    'data-toggle': 'tooltip',
                    'data-placement': 'top'
                });
            }
        });
        $root.find('[data-toggle="tooltip"]').tooltip({container: 'body'});
    }

    attachProcurementSettingsHelp(document);

    // Save general settings
    $('.btn-save-settings').on('click', function(){
        var settings = {};
        $(this).closest('.panel-body').find('.setting-input').each(function(){
            settings[$(this).data('key')] = $(this).is(':checkbox')
                ? ($(this).is(':checked') ? '1' : '0')
                : $(this).val();
        });
        $.post(admin_url + 'procurement/settings', { settings: settings }, function(response){
            var res = JSON.parse(response);
            alert_float(res.success ? 'success' : 'danger', res.message);
        });
    });

    // Add extension
    $('#btnAddExtension').on('click', function(){
        var ext = $('#newExtension').val().trim().toLowerCase();
        if (!ext) return;
        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: 'allowed_extensions',
            data: { extension: ext, is_active: 1 }
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    // Add dropdown item
    $('.btn-add-dropdown').on('click', function(){
        var table = $(this).data('table');
        var data = {};
        $(this).closest('.panel-body').find('.new-dropdown-field').each(function(){
            data[$(this).data('field')] = $(this).val();
        });
        if (!data.name) { alert_float('warning', 'Name is required.'); return; }
        data.is_active = 1;

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: table,
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    function ucwordsLabel(field) {
        return field.replace(/_/g, ' ').replace(/\b\w/g, function(m){ return m.toUpperCase(); });
    }

    function buildEditField(field, value) {
        var safeValue = value === null || typeof value === 'undefined' ? '' : value;
        if (field === 'source_type') {
            var sourceOptions = [
                {value: 'default_seed', label: 'Default Seed'},
                {value: 'admin', label: 'Admin Added'},
                {value: 'user', label: 'User Submitted'}
            ];
            var sourceHtml = '<div class="form-group">';
            sourceHtml += '<label>Source Type</label>';
            sourceHtml += '<select class="form-control edit-dropdown-field" data-field="' + field + '">';
            sourceOptions.forEach(function(option){
                var selected = option.value == safeValue ? ' selected' : '';
                sourceHtml += '<option value="' + option.value + '"' + selected + '>' + option.label + '</option>';
            });
            sourceHtml += '</select></div>';
            return sourceHtml;
        }
        if (field === 'show_in_dropdown') {
            return '<div class="form-group">' +
                '<label>Show in Dropdown</label>' +
                '<select class="form-control edit-dropdown-field" data-field="' + field + '">' +
                    '<option value="1"' + (String(safeValue) === '1' ? ' selected' : '') + '>Yes</option>' +
                    '<option value="0"' + (String(safeValue) === '0' ? ' selected' : '') + '>No</option>' +
                '</select>' +
            '</div>';
        }
        if (field === 'vp_area') {
            var options = ['', 'Administration', 'Academic Affairs', 'Business Affairs', 'Research and Extension'];
            var html = '<div class="form-group">';
            html += '<label>' + ucwordsLabel(field) + '</label>';
            html += '<select class="form-control edit-dropdown-field" data-field="' + field + '">';
            options.forEach(function(option){
                var label = option === '' ? '-- Select VP Area --' : option;
                var selected = option == safeValue ? ' selected' : '';
                html += '<option value="' + option + '"' + selected + '>' + label + '</option>';
            });
            html += '</select></div>';
            return html;
        }
        if (field === 'parent_id') {
            var parentHtml = '<div class="form-group">';
            parentHtml += '<label>Parent Fund Source</label>';
            parentHtml += '<select class="form-control edit-dropdown-field" data-field="' + field + '">';
            parentHtml += '<option value="">-- No Parent (Top-Level Fund) --</option>';
            fundSourceParentOptions.forEach(function(option){
                var selected = String(option.id) === String(safeValue || '') ? ' selected' : '';
                parentHtml += '<option value="' + option.id + '"' + selected + '>' + $('<div>').text(option.name || '').html() + '</option>';
            });
            parentHtml += '</select>';
            parentHtml += '</div>';
            return parentHtml;
        }
        if (field === 'mode_group') {
            var groupOptions = ['PROCUREMENT DIVISION', 'BIDS AND AWARDS COMMITTEE'];
            var groupHtml = '<div class="form-group">';
            groupHtml += '<label>Mode Group</label>';
            groupHtml += '<select class="form-control edit-dropdown-field" data-field="' + field + '">';
            groupOptions.forEach(function(option){
                var selected = option == safeValue ? ' selected' : '';
                groupHtml += '<option value="' + option + '"' + selected + '>' + option + '</option>';
            });
            groupHtml += '</select></div>';
            return groupHtml;
        }

        var inputType = field === 'sort_order' ? 'number' : 'text';
        return '<div class="form-group">' +
            '<label>' + ucwordsLabel(field) + '</label>' +
            '<input type="' + inputType + '" class="form-control edit-dropdown-field" data-field="' + field + '" value="' + $('<div>').text(safeValue).html() + '" />' +
        '</div>';
    }

    $(document).on('click', '.btn-edit-dropdown', function(){
        var table = $(this).data('table');
        var id = $(this).data('id');
        var title = $(this).data('title');
        var fields = $(this).data('fields');
        var row = $(this).data('row');
        var html = '';

        if (typeof fields === 'string') {
            fields = JSON.parse(fields);
        }
        if (typeof row === 'string') {
            row = JSON.parse(row);
        }

        $('#editDropdownTable').val(table);
        $('#editDropdownId').val(id);
        $('#editDropdownModalTitle').text('Edit ' + title);
        $('#editDropdownActive').val(String(row.is_active || 0));

        $.each(fields, function(_, field){
            html += buildEditField(field, row[field]);
        });

        $('#editDropdownFields').html(html);
        $('#editDropdownModal').modal('show');
    });

    $('#btnSaveDropdownChanges').on('click', function(){
        var table = $('#editDropdownTable').val();
        var data = {
            id: $('#editDropdownId').val(),
            is_active: $('#editDropdownActive').val()
        };

        $('#editDropdownFields').find('.edit-dropdown-field').each(function(){
            data[$(this).data('field')] = $(this).val();
        });

        if (!data.name && table !== 'allowed_extensions' && table !== 'general_descriptions' && table !== 'project_types') {
            alert_float('warning', 'Name is required.');
            return;
        }
        if ((table === 'allowed_extensions' || table === 'general_descriptions' || table === 'project_types') && !Object.values(data).some(function(v){ return v && v !== data.id && v !== data.is_active; })) {
            alert_float('warning', 'At least one field is required.');
            return;
        }

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: table,
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) {
                alert_float('success', res.message);
                $('#editDropdownModal').modal('hide');
                location.reload();
            } else {
                alert_float('danger', res.message);
            }
        });
    });

    // Delete dropdown item
    $(document).on('click', '.btn-delete-dropdown', function(){
        if (!confirm('Are you sure?')) return;
        var table = $(this).data('table');
        var id = $(this).data('id');
        $.post(admin_url + 'procurement/settings/delete_dropdown', { table: table, id: id }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    $('#btnAddProjectTitle').on('click', function(){
        var data = {
            name: $('#newProjectTitleName').val(),
            source_type: 'admin',
            show_in_dropdown: $('#newProjectTitleShow').val(),
            sort_order: $('#newProjectTitleSort').val(),
            is_active: 1
        };
        if (!$.trim(data.name)) {
            alert_float('warning', 'Project / Procurement Title is required.');
            return;
        }

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: 'project_titles',
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    $('#btnAddProjectTitlePrefix').on('click', function(){
        var data = {
            name: $('#newProjectTitlePrefixName').val(),
            sort_order: $('#newProjectTitlePrefixSort').val(),
            is_active: 1
        };
        if (!$.trim(data.name)) {
            alert_float('warning', 'Project Title is required.');
            return;
        }

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: 'project_title_prefixes',
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    $('#btnAddMode').on('click', function(){
        var data = {
            name: $('#newModeName').val(),
            code: $('#newModeCode').val(),
            mode_group: $('#newModeGroup').val(),
            sort_order: $('#newModeSort').val(),
            is_active: 1
        };
        if (!$.trim(data.name)) {
            alert_float('warning', 'Mode of Procurement Name is required.');
            return;
        }

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: 'modes',
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    $(document).on('click', '.btn-add-documentary-requirement', function(){
        $('#documentaryRequirementId').val('');
        $('#documentaryRequirementModeId').val($(this).data('mode-id'));
        $('#documentaryRequirementModeName').val($(this).data('mode-name'));
        $('#documentaryRequirementText').val('');
        $('#documentaryRequirementCode').val('');
        $('#documentaryRequirementSort').val($(this).data('next-sort') || 1);
        $('#documentaryRequirementActive').val('1');
        $('#documentaryRequirementVendorQuotationRequired').prop('checked', false);
        $('#documentaryRequirementRegistrationRequired').prop('checked', false);
        $('#documentaryRequirementExpirationRequired').prop('checked', false);
        $('#documentaryRequirementModalTitle').text('Add Documentary Requirement');
        $('#documentaryRequirementModal').modal('show');
    });

    $(document).on('click', '.btn-edit-documentary-requirement', function(){
        var row = $(this).data('row');
        if (typeof row === 'string') {
            row = JSON.parse(row);
        }
        $('#documentaryRequirementId').val(row.id || '');
        $('#documentaryRequirementModeId').val(row.mode_id || '');
        $('#documentaryRequirementModeName').val($(this).data('mode-name') || '');
        $('#documentaryRequirementText').val(row.requirement_text || '');
        $('#documentaryRequirementCode').val(row.document_code || '');
        $('#documentaryRequirementSort').val(row.sort_order || 0);
        $('#documentaryRequirementActive').val(String(row.is_active || 0));
        $('#documentaryRequirementVendorQuotationRequired').prop('checked', Number(row.is_required_for_vendor_quotation || 0) === 1);
        $('#documentaryRequirementRegistrationRequired').prop('checked', Number(row.requires_registration_date || 0) === 1);
        $('#documentaryRequirementExpirationRequired').prop('checked', Number(row.requires_expiration_date || 0) === 1);
        $('#documentaryRequirementModalTitle').text('Edit Documentary Requirement');
        $('#documentaryRequirementModal').modal('show');
    });

    $('#btnSaveDocumentaryRequirement').on('click', function(){
        var data = {
            id: $('#documentaryRequirementId').val(),
            mode_id: $('#documentaryRequirementModeId').val(),
            requirement_text: $('#documentaryRequirementText').val(),
            document_code: $('#documentaryRequirementCode').val(),
            is_required_for_vendor_quotation: $('#documentaryRequirementVendorQuotationRequired').is(':checked') ? 1 : 0,
            requires_registration_date: $('#documentaryRequirementRegistrationRequired').is(':checked') ? 1 : 0,
            requires_expiration_date: $('#documentaryRequirementExpirationRequired').is(':checked') ? 1 : 0,
            sort_order: $('#documentaryRequirementSort').val(),
            is_active: $('#documentaryRequirementActive').val()
        };

        if (!$.trim(data.mode_id) || !$.trim(data.requirement_text)) {
            alert_float('warning', 'Mode and documentary requirement are required.');
            return;
        }

        $.post(admin_url + 'procurement/settings/save_dropdown', {
            table: 'mode_documentary_requirements',
            data: data
        }, function(response){
            var res = JSON.parse(response);
            if (res.success) {
                alert_float('success', res.message);
                $('#documentaryRequirementModal').modal('hide');
                location.reload();
            } else {
                alert_float('danger', res.message);
            }
        });
    });
});
</script>
