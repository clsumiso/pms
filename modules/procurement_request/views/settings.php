<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__FILE__) . '/partials/ui_template.php'; ?>
<?php
if (!function_exists('pr_settings_label')) {
    function pr_settings_badge($type, $text = '')
    {
        $type = strtolower(trim((string) $type));
        $map = [
            'recommended' => ['class' => 'pr-settings-badge-recommended', 'label' => 'Recommended'],
            'advanced' => ['class' => 'pr-settings-badge-advanced', 'label' => 'Advanced'],
            'high-impact' => ['class' => 'pr-settings-badge-high-impact', 'label' => 'High Impact'],
        ];

        if (!isset($map[$type])) {
            return '';
        }

        $label = $text !== '' ? $text : $map[$type]['label'];

        return ' <span class="pr-settings-badge ' . $map[$type]['class'] . '">' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span>';
    }
}
if (!function_exists('pr_settings_label')) {
    function pr_settings_label($text, $help = '', $badge = '')
    {
        $html = '<span>' . htmlspecialchars($text, ENT_QUOTES, 'UTF-8') . '</span>';
        if ($badge !== '') {
            $html .= pr_settings_badge($badge);
        }
        if ($help !== '') {
            $html .= ' <span class="pr-settings-help-tip" data-toggle="tooltip" data-placement="top" title="' . htmlspecialchars($help, ENT_QUOTES, 'UTF-8') . '"><i class="fa fa-question-circle"></i></span>';
        }

        return $html;
    }
}
?>
<div id="wrapper">
<div class="content procurement-pr-settings">
    <style>
        .pr-settings-guide {
            margin-bottom: 16px;
            border: 1px solid #d6e8d0;
            background: linear-gradient(135deg, #fbfffa 0%, #eff8eb 100%);
            border-radius: 12px;
            padding: 16px 18px;
        }
        .pr-settings-guide h4 {
            margin: 0 0 8px;
            color: #22411b;
            font-weight: 700;
        }
        .pr-settings-guide p,
        .pr-settings-guide li,
        .pr-settings-tab-note,
        .pr-settings-inline-help {
            font-size: 12px;
        }
        .pr-settings-guide p,
        .pr-settings-guide li,
        .pr-settings-tab-note {
            color: #476141;
        }
        .pr-settings-tab-note {
            margin-bottom: 12px;
            padding: 10px 12px;
            border-left: 4px solid #3f7b31;
            background: #f8fcf6;
            border-radius: 6px;
        }
        .pr-settings-help-tip {
            color: #3f7b31;
            cursor: pointer;
            font-size: 13px;
        }
        .pr-settings-inline-help {
            margin-top: 6px;
            color: #72826b;
        }
        .pr-settings-badge {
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
        .pr-settings-badge-recommended {
            background: #e8f7e7;
            color: #24653a;
            border: 1px solid #b7dfbb;
        }
        .pr-settings-badge-advanced {
            background: #fff4da;
            color: #8a5a00;
            border: 1px solid #f0cf89;
        }
        .pr-settings-badge-high-impact {
            background: #fde8e8;
            color: #a12929;
            border: 1px solid #f1b8b8;
        }
        .pr-settings-badge-legend {
            margin-top: 12px;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }
        /* Olive green horizontal nav-tabs */
        #settings-tabs.nav-tabs { border-bottom: 2px solid #2d4a22; }
        #settings-tabs.nav-tabs > li > a {
            color: #2d4a22;
            border-color: transparent;
            font-size: 13px;
            padding: 8px 14px;
        }
        #settings-tabs.nav-tabs > li > a:hover {
            background: #eaf2e4;
            border-color: transparent;
            color: #1a2e14;
        }
        #settings-tabs.nav-tabs > li.active > a,
        #settings-tabs.nav-tabs > li.active > a:hover,
        #settings-tabs.nav-tabs > li.active > a:focus {
            background: #2d4a22;
            color: #fff;
            border-color: #2d4a22;
            font-weight: 600;
        }
        /* Scrollable tab content */
        .settings-tab-scroll {
            max-height: 560px;
            overflow-y: auto;
            padding-right: 4px;
        }
        /* Compact guide bar above tabs */
        .settings-guide-bar {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            background: #f3f8f0;
            border: 1px solid #d0e4c8;
            border-radius: 4px;
            padding: 8px 14px;
            margin-bottom: 10px;
            font-size: 12px;
            color: #476141;
        }
        .settings-guide-bar strong { color: #22411b; }
    </style>

    <?php echo pr_page_header([
        'icon'     => 'fa-sliders',
        'title'    => htmlspecialchars($title),
        'subtitle' => 'Configure procurement method thresholds, branch requirements, and the SVP workflow foundation',
        'actions'  => '<a href="#routing-presets-panel" class="btn btn-info btn-sm"><i class="fa fa-magic"></i> Routing Presets</a> <a href="' . admin_url('procurement_request') . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Dashboard</a>',
    ]); ?>

    <form method="post" action="<?php echo admin_url('procurement_request/settings/save'); ?>">
        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
        <div class="alert alert-info" style="display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:15px;">
            <div style="font-size:12px;">
                The main save button applies to the tabbed settings on this page. Use the preset save button only for `Process Flow Routing Presets`.
            </div>
            <button type="submit" class="btn btn-success btn-sm">
                <i class="fa fa-save"></i> Save Procurement Settings
            </button>
        </div>

        <div class="settings-guide-bar">
            <i class="fa fa-map-signs" style="color:#2d4a22;"></i>
            <strong>Guide:</strong>
            <span><strong>General</strong> — PR defaults &amp; numbering</span> &middot;
            <span><strong>Routing</strong> — step conditions &amp; presets</span> &middot;
            <span><strong>Documents</strong> — RFQ types, signatories &amp; print access</span> &middot;
            <span><strong>Method Rules</strong> — thresholds &amp; document flags</span> &middot;
            <span><strong>PO Access</strong> — program and office delegation</span> &middot;
            <span><strong>Audit</strong> — change history</span>
            <span style="margin-left:auto; display:flex; gap:6px;">
                <?php echo pr_settings_badge('recommended'); ?>
                <?php echo pr_settings_badge('advanced'); ?>
                <?php echo pr_settings_badge('high-impact'); ?>
            </span>
        </div>

        <ul class="nav nav-tabs" id="settings-tabs" style="margin-bottom:0;">
            <li class="active"><a data-toggle="tab" href="#tab-general"><i class="fa fa-cogs"></i> General Settings</a></li>
            <li><a data-toggle="tab" href="#tab-routing"><i class="fa fa-random"></i> Workflow Routing</a></li>
            <li><a data-toggle="tab" href="#tab-documents"><i class="fa fa-print"></i> Documents &amp; Printing</a></li>
            <li><a data-toggle="tab" href="#tab-methods"><i class="fa fa-sitemap"></i> Method Rules</a></li>
            <li><a data-toggle="tab" href="#tab-po-module-access"><i class="fa fa-shopping-bag"></i> PO Module Access</a></li>
            <li><a data-toggle="tab" href="#tab-audit"><i class="fa fa-history"></i> Audit Trail</a></li>
        </ul>

        <div style="border:1px solid #ddd; border-top:none; padding:20px; background:#fff; border-radius:0 0 4px 4px;">
            <div class="tab-content">
                <div id="tab-general" class="tab-pane fade in active">
                <div class="settings-tab-scroll">

        <div class="alert alert-info" style="font-size:12px;">
            Use <strong>General Settings</strong> for default PR behavior, numbering formats, and overall procurement workflow preferences.
        </div>

        <?php echo pr_panel_open('Workflow Defaults', 'fa-cogs'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">These defaults shape how end users first see the PR list and how the SVP branch checks minimum supplier participation.</div>
            <div class="row">
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('Default Scope', 'Sets the first list filter applied when users open the PR table. Use this to decide whether users start from all requests, only their requests, or pending work.', 'recommended'); ?></label>
                    <select name="workflow[pr_scope_default]" class="form-control">
                        <option value="all" <?php echo $workflow_settings['pr_scope_default'] === 'all' ? 'selected' : ''; ?>>All</option>
                        <option value="mine" <?php echo $workflow_settings['pr_scope_default'] === 'mine' ? 'selected' : ''; ?>>Mine</option>
                        <option value="pending" <?php echo $workflow_settings['pr_scope_default'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    </select>
                    <div class="pr-settings-inline-help">Effect: this changes the default PR inbox view for users.</div>
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('Default Sort', 'Determines how PR records are ordered when the page first loads.', 'recommended'); ?></label>
                    <select name="workflow[pr_list_default_sort]" class="form-control">
                        <option value="created_desc" <?php echo $workflow_settings['pr_list_default_sort'] === 'created_desc' ? 'selected' : ''; ?>>Newest first</option>
                        <option value="created_asc" <?php echo $workflow_settings['pr_list_default_sort'] === 'created_asc' ? 'selected' : ''; ?>>Oldest first</option>
                        <option value="pr_number_asc" <?php echo $workflow_settings['pr_list_default_sort'] === 'pr_number_asc' ? 'selected' : ''; ?>>PR number A-Z</option>
                        <option value="amount_desc" <?php echo $workflow_settings['pr_list_default_sort'] === 'amount_desc' ? 'selected' : ''; ?>>ABC amount high-low</option>
                    </select>
                    <div class="pr-settings-inline-help">Effect: users will see records prioritized in this order until they manually change sorting.</div>
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('Rows Per Page', 'Controls the default number of PR records shown per page before pagination starts.', 'recommended'); ?></label>
                    <input type="number" min="5" max="100" class="form-control" name="workflow[pr_list_default_per_page]" value="<?php echo (int) $workflow_settings['pr_list_default_per_page']; ?>">
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('SVP Served RFQ', 'Minimum number of suppliers that must be served an RFQ before the SVP branch is considered compliant.', 'high-impact'); ?></label>
                    <input type="number" min="1" class="form-control" name="workflow[pr_svp_served_rfq_required]" value="<?php echo (int) $workflow_settings['pr_svp_served_rfq_required']; ?>">
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('SVP Quoted RFQ', 'Minimum number of supplier quotations expected before the SVP branch may proceed normally.', 'high-impact'); ?></label>
                    <input type="number" min="1" class="form-control" name="workflow[pr_svp_quoted_rfq_required]" value="<?php echo (int) $workflow_settings['pr_svp_quoted_rfq_required']; ?>">
                </div>
            </div>
            <div class="row" style="margin-top:12px;">
                <div class="col-md-4">
                    <label><input type="checkbox" name="workflow[pr_enable_manual_canvass_status]" value="1" <?php echo $workflow_settings['pr_enable_manual_canvass_status'] === '1' ? 'checked' : ''; ?>> <?php echo pr_settings_label('Enable Manual Canvass Status', 'When checked, users can track manual canvass progress as a visible workflow status instead of treating it as an external/off-record step.', 'advanced'); ?></label>
                </div>
                <div class="col-md-4">
                    <label><input type="checkbox" name="workflow[pr_enable_supplier_consultation_status]" value="1" <?php echo $workflow_settings['pr_enable_supplier_consultation_status'] === '1' ? 'checked' : ''; ?>> <?php echo pr_settings_label('Enable Supplier Consultation Status', 'When checked, the workflow can explicitly show supplier consultation as a status that BAC/Admin users can monitor.', 'advanced'); ?></label>
                </div>
                <div class="col-md-4">
                    <label><input type="checkbox" name="workflow[pr_enable_quotation_opening_status]" value="1" <?php echo $workflow_settings['pr_enable_quotation_opening_status'] === '1' ? 'checked' : ''; ?>> <?php echo pr_settings_label('Enable Quotation Opening Status', 'When enabled, quotation opening becomes a visible milestone in the PR tracking timeline.', 'advanced'); ?></label>
                </div>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

        <?php echo pr_panel_open('Purchase Settings Configuration', 'fa-sliders'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">These values control how PR, RFQ, ORS, and BUR identifiers appear in printouts and records. Use stable formats so finance and procurement can trace documents consistently.</div>
            <div class="row">
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('PR Prefix', 'Text placed at the start of every generated PR number.'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[pr_number_prefix]" value="<?php echo htmlspecialchars($purchase_admin_settings['pr_number_prefix']); ?>">
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('PR Suffix', 'Optional text added at the end of generated PR numbers.'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[pr_number_suffix]" value="<?php echo htmlspecialchars($purchase_admin_settings['pr_number_suffix']); ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('PR Number Format', 'Pattern used when generating PR numbers. Use the token guide below so numbering stays machine-readable and predictable.', 'high-impact'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[pr_number_format]" value="<?php echo htmlspecialchars($purchase_admin_settings['pr_number_format']); ?>">
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('Sequence Pad', 'How many digits should always be reserved for the running PR sequence.', 'recommended'); ?></label>
                    <input type="number" min="1" class="form-control" name="purchase_admin[pr_number_pad]" value="<?php echo (int) $purchase_admin_settings['pr_number_pad']; ?>">
                </div>
                <div class="col-md-1">
                    <label><?php echo pr_settings_label('Auto', 'If checked, the system automatically generates the next PR number. If unchecked, administrators may manage numbering more manually.', 'high-impact'); ?></label>
                    <div style="padding-top:9px;">
                        <label><input type="checkbox" name="purchase_admin[pr_number_auto]" value="1" <?php echo $purchase_admin_settings['pr_number_auto'] === '1' ? 'checked' : ''; ?>> Yes</label>
                    </div>
                </div>
                <div class="col-md-2">
                    <label><?php echo pr_settings_label('Next Sequence', 'The next number the system will use when generating a new PR identifier.', 'high-impact'); ?></label>
                    <input type="number" min="1" class="form-control" name="purchase_admin[pr_number_next_seq]" value="<?php echo (int) $purchase_admin_settings['pr_number_next_seq']; ?>">
                </div>
            </div>

            <div class="row" style="margin-top:12px;">
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('RFQ Number Format', 'Controls the generated number pattern for RFQ documents.'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[rfq_number_format]" value="<?php echo htmlspecialchars($purchase_admin_settings['rfq_number_format']); ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('ORS Number Format', 'Controls the generated number pattern for ORS documents.'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[ors_number_format]" value="<?php echo htmlspecialchars($purchase_admin_settings['ors_number_format']); ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('BUR Number Format', 'Controls the generated number pattern for BUR documents.'); ?></label>
                    <input type="text" class="form-control" name="purchase_admin[bur_number_format]" value="<?php echo htmlspecialchars($purchase_admin_settings['bur_number_format']); ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('DUKI Position', 'Determines whether the DUKI label is rendered above or below the signature area on printables.'); ?></label>
                    <select class="form-control" name="purchase_admin[duki_position]">
                        <option value="below" <?php echo $purchase_admin_settings['duki_position'] === 'below' ? 'selected' : ''; ?>>Below Signature</option>
                        <option value="above" <?php echo $purchase_admin_settings['duki_position'] === 'above' ? 'selected' : ''; ?>>Above Signature</option>
                    </select>
                </div>
            </div>

            <div class="row" style="margin-top:12px;">
                <div class="col-md-3">
                    <label><input type="checkbox" name="purchase_admin[eprocess_enabled]" value="1" <?php echo $purchase_admin_settings['eprocess_enabled'] === '1' ? 'checked' : ''; ?>> <?php echo pr_settings_label('Enable e-Process Route', 'When checked, requests that qualify for electronic processing can follow the e-process routing path instead of the standard route.', 'high-impact'); ?></label>
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('Canvassing Deadline Days', 'Sets the expected number of days allowed for canvassing before the request is considered delayed.', 'recommended'); ?></label>
                    <input type="number" min="1" class="form-control" name="purchase_admin[canvassing_deadline_days]" value="<?php echo (int) $purchase_admin_settings['canvassing_deadline_days']; ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('Warning Threshold Days', 'How early the system should start warning users before the canvassing deadline is reached.', 'recommended'); ?></label>
                    <input type="number" min="1" class="form-control" name="purchase_admin[canvassing_warning_threshold_days]" value="<?php echo (int) $purchase_admin_settings['canvassing_warning_threshold_days']; ?>">
                </div>
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('PhilGEPS Warning Threshold Days', 'How early BAC should start receiving PhilGEPS posting deadline reminders before the posting becomes overdue.', 'recommended'); ?></label>
                    <input type="number" min="1" class="form-control" name="purchase_admin[philgeps_warning_threshold_days]" value="<?php echo (int) $purchase_admin_settings['philgeps_warning_threshold_days']; ?>">
                </div>
            </div>
            <div class="row" style="margin-top:12px;">
                <div class="col-md-3">
                    <label><?php echo pr_settings_label('Format Tokens', 'These are the available placeholders you can use inside number format patterns.'); ?></label>
                    <div class="text-muted" style="padding-top:9px;">Use `PREFIX`, `YEAR`, `SEQ`, `YY`, `SUFFIX` as needed.</div>
                </div>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

        <div style="margin-top:15px; text-align:right;">
            <button type="submit" class="btn btn-success btn-sm">
                <i class="fa fa-save"></i> Save General Settings
            </button>
        </div>

                </div><!-- /.settings-tab-scroll -->
                </div><!-- /#tab-general -->
                <div id="tab-routing" class="tab-pane fade">
                <div class="settings-tab-scroll">

        <div class="alert alert-info" style="font-size:12px;">
            Use <strong>Workflow Routing</strong> for conditional step logic and reusable routing presets that assign people and vendors per stage.
        </div>

        <?php echo pr_panel_open('Step 5 Workflow Conditions', 'fa-random'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">These conditions decide what happens after BAC chooses a procurement method. The more accurate these rules are, the less manual rerouting BAC/Admin users need to do later.</div>
            <p class="text-muted" style="margin-bottom:12px;">These rules define which next step is selected after BAC chooses the procurement mode. Keep the most specific rules first.</p>
            <div id="workflow-condition-rows">
                <?php $workflow_conditions = !empty($workflow_conditions) ? $workflow_conditions : [null]; ?>
                <?php foreach ($workflow_conditions as $condition_index => $condition): ?>
                <div class="pm-workflow-card workflow-condition-row">
                    <div style="display:flex; justify-content:flex-end; margin-bottom:8px;">
                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Condition Label', 'A human-readable name for this routing rule so admins can identify it quickly later.', 'recommended'); ?></label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][condition_label]" value="<?php echo htmlspecialchars($condition->condition_label ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Method Code', 'The procurement method this routing rule applies to, such as SVP or another coded method.', 'high-impact'); ?></label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][method_code]" value="<?php echo htmlspecialchars($condition->method_code ?? 'svp'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label>Fund Source</label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][fund_source_code]" value="<?php echo htmlspecialchars($condition->fund_source_code ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Min ABC', 'Minimum ABC value required before this rule becomes eligible.', 'high-impact'); ?></label>
                            <input type="number" step="0.01" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][min_abc]" value="<?php echo htmlspecialchars($condition->min_abc ?? '0'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Max ABC', 'Maximum ABC value this rule should still cover. Leave blank if no upper limit is needed.', 'high-impact'); ?></label>
                            <input type="number" step="0.01" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][max_abc]" value="<?php echo htmlspecialchars($condition->max_abc ?? ''); ?>">
                        </div>
                        <div class="col-md-1">
                            <label><?php echo pr_settings_label('e-Proc', 'Tick this when the rule should apply only to e-process/e-procurement scenarios.'); ?></label>
                            <div style="padding-top:9px;">
                                <label><input type="checkbox" name="workflow_conditions[<?php echo $condition_index; ?>][is_eprocess]" value="1" <?php echo !empty($condition->is_eprocess) ? 'checked' : ''; ?>></label>
                            </div>
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px;">
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Mode Code', 'Optional narrower procurement mode filter inside the selected method.'); ?></label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][mode_code]" value="<?php echo htmlspecialchars($condition->mode_code ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Next Step Code', 'The workflow step that should be activated if this rule matches.', 'high-impact'); ?></label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][next_step_code]" value="<?php echo htmlspecialchars($condition->next_step_code ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Sort Order', 'Lower values are checked first. Put the most specific rules earlier than the more general ones.', 'high-impact'); ?></label>
                            <input type="number" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][sort_order]" value="<?php echo htmlspecialchars($condition->sort_order ?? (($condition_index + 1) * 10)); ?>">
                        </div>
                        <div class="col-md-4">
                            <label><?php echo pr_settings_label('Condition JSON', 'Advanced matching data for special cases that cannot be expressed with the basic ABC/method inputs.', 'advanced'); ?></label>
                            <input type="text" class="form-control" name="workflow_conditions[<?php echo $condition_index; ?>][condition_json]" value="<?php echo htmlspecialchars($condition->condition_json ?? ''); ?>" placeholder='Optional JSON for advanced checks'>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; gap:8px; flex-wrap:wrap;">
                <button type="button" class="btn btn-default btn-sm" id="btn-add-workflow-condition"><i class="fa fa-plus"></i> Add Condition</button>
                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-save"></i> Save Routing Settings</button>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

                </div><!-- /.settings-tab-scroll -->
                </div><!-- /#tab-routing -->
                <div id="tab-documents" class="tab-pane fade">
                <div class="settings-tab-scroll">

        <div class="alert alert-info" style="font-size:12px;">
            Use <strong>Documents &amp; Printing</strong> to manage RFQ types, signatory delegation, printable document visibility, and print access controls.
        </div>

        <?php echo pr_panel_open('RFQ Types', 'fa-files-o'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Configure how RFQ variants appear to end users and which print template each RFQ type should use.</div>
            <div id="rfq-type-rows">
                <?php $rfq_types = !empty($rfq_types) ? $rfq_types : [null]; ?>
                <?php foreach ($rfq_types as $rfq_index => $rfq_type): ?>
                <div class="pm-workflow-card rfq-type-row">
                    <div style="display:flex; justify-content:flex-end; margin-bottom:8px;">
                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('RFQ Type Name', 'The display name users will see when selecting an RFQ type.', 'recommended'); ?></label>
                            <input type="text" class="form-control" name="rfq_types[<?php echo $rfq_index; ?>][rfq_type_name]" value="<?php echo htmlspecialchars($rfq_type->rfq_type_name ?? ''); ?>">
                        </div>
                        <div class="col-md-4">
                            <label><?php echo pr_settings_label('Description', 'Short explanation of when this RFQ type should be used.'); ?></label>
                            <input type="text" class="form-control" name="rfq_types[<?php echo $rfq_index; ?>][description]" value="<?php echo htmlspecialchars($rfq_type->description ?? ''); ?>">
                        </div>
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Print View Key', 'Template identifier used to decide which RFQ printable layout should render for this type.', 'high-impact'); ?></label>
                            <input type="text" class="form-control" name="rfq_types[<?php echo $rfq_index; ?>][print_view]" value="<?php echo htmlspecialchars($rfq_type->print_view ?? ''); ?>" placeholder="print_goods">
                        </div>
                        <div class="col-md-1">
                            <label><?php echo pr_settings_label('Sort', 'Controls the order in which this RFQ type appears in lists.'); ?></label>
                            <input type="number" class="form-control" name="rfq_types[<?php echo $rfq_index; ?>][sort_order]" value="<?php echo htmlspecialchars($rfq_type->sort_order ?? (($rfq_index + 1) * 10)); ?>">
                        </div>
                        <div class="col-md-1">
                            <label><?php echo pr_settings_label('Active', 'If unchecked, this RFQ type stays in history but can no longer be chosen for new work.', 'high-impact'); ?></label>
                            <div style="padding-top:9px;">
                                <label><input type="checkbox" name="rfq_types[<?php echo $rfq_index; ?>][is_active]" value="1" <?php echo !isset($rfq_type->is_active) || !empty($rfq_type->is_active) ? 'checked' : ''; ?>></label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-default btn-sm" id="btn-add-rfq-type"><i class="fa fa-plus"></i> Add RFQ Type</button>
        </div>
        <?php echo pr_panel_close(); ?>

        <?php echo pr_panel_open('Signatory Delegation Rules', 'fa-share-alt'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Delegation rules let Admin or BAC set temporary signatory replacements without rewriting document templates. Use date limits and conditions so delegated signing stops automatically when it should.</div>
            <div id="delegation-rows">
                <?php $signatory_delegations = !empty($signatory_delegations) ? $signatory_delegations : [null]; ?>
                <?php foreach ($signatory_delegations as $delegation_index => $delegation): ?>
                <div class="pm-workflow-card delegation-row">
                    <div style="display:flex; justify-content:flex-end; margin-bottom:8px;">
                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Delegating Role', 'The original signatory role that can be delegated, such as VP, office head, or another named approver.', 'high-impact'); ?></label>
                            <select class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][role_from]">
                                <option value="">Select role</option>
                                <?php foreach ($pr_role_options as $role_code => $role_label): ?>
                                <option value="<?php echo htmlspecialchars($role_code); ?>" <?php echo ($delegation->role_from ?? '') === $role_code ? 'selected' : ''; ?>><?php echo htmlspecialchars($role_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Delegate To Staff', 'The specific staff member who may sign or act in place of the delegating role while this rule is active.', 'high-impact'); ?></label>
                            <select class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][user_id]">
                                <option value="">Select staff</option>
                                <?php foreach ($staff_directory as $staff_member): ?>
                                <option value="<?php echo (int) $staff_member->staffid; ?>" <?php echo (int) ($delegation->user_id ?? 0) === (int) $staff_member->staffid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim($staff_member->firstname . ' ' . $staff_member->lastname)); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Role To Label', 'Optional display label shown on printables or tracking pages when a delegated signer is used.', 'advanced'); ?></label>
                            <input type="text" class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][role_to]" value="<?php echo htmlspecialchars($delegation->role_to ?? 'delegate'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Valid From', 'The first date this delegation rule becomes valid. Leave blank to allow it immediately.', 'recommended'); ?></label>
                            <input type="date" class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][valid_from]" value="<?php echo htmlspecialchars($delegation->valid_from ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Valid Until', 'The last date this delegation rule should remain valid. Leave blank only if it should stay open-ended.', 'recommended'); ?></label>
                            <input type="date" class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][valid_until]" value="<?php echo htmlspecialchars($delegation->valid_until ?? ''); ?>">
                        </div>
                    </div>
                    <div class="row" style="margin-top:10px;">
                        <div class="col-md-12">
                            <label><?php echo pr_settings_label('Condition Summary / JSON', 'Advanced conditional filter for situations like department-specific delegation, temporary absences, or special approval windows.', 'advanced'); ?></label>
                            <input type="text" class="form-control" name="signatory_delegations[<?php echo $delegation_index; ?>][condition_json]" value="<?php echo htmlspecialchars($delegation->condition_json ?? ''); ?>" placeholder='Example: {"department":"CAS","when_absent":true}'>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-default btn-sm" id="btn-add-delegation"><i class="fa fa-plus"></i> Add Delegation Rule</button>
        </div>
        <?php echo pr_panel_close(); ?>

        <?php echo pr_panel_open('Printable Document Controls', 'fa-print'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Use printable document controls to decide which document types appear in the UI and how they are ordered for end users. Disabling a type hides it from normal printing flows without deleting its historical records.</div>
            <div id="document-type-config-rows">
                <?php $document_type_configs = !empty($document_type_configs) ? $document_type_configs : [null]; ?>
                <?php foreach ($document_type_configs as $doc_index => $doc_config): ?>
                <div class="pm-workflow-card document-type-config-row">
                    <div style="display:flex; justify-content:flex-end; margin-bottom:8px;">
                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                    <div class="row">
                        <div class="col-md-3">
                            <label><?php echo pr_settings_label('Document Type', 'System key for the document, such as pr, rfq, abstract, po, ors, or bur. Keep this stable once used in live records.', 'high-impact'); ?></label>
                            <input type="text" class="form-control" name="document_type_configs[<?php echo $doc_index; ?>][document_type]" value="<?php echo htmlspecialchars($doc_config->document_type ?? ''); ?>" placeholder="pr / rfq / abstract / po">
                        </div>
                        <div class="col-md-5">
                            <label><?php echo pr_settings_label('Label', 'Human-friendly document name shown to users in printable lists and document action areas.', 'recommended'); ?></label>
                            <input type="text" class="form-control" name="document_type_configs[<?php echo $doc_index; ?>][label]" value="<?php echo htmlspecialchars($doc_config->label ?? ''); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Sort Order', 'Controls where this document appears relative to other printables. Lower values appear first.', 'recommended'); ?></label>
                            <input type="number" class="form-control" name="document_type_configs[<?php echo $doc_index; ?>][sort_order]" value="<?php echo htmlspecialchars($doc_config->sort_order ?? (($doc_index + 1) * 10)); ?>">
                        </div>
                        <div class="col-md-2">
                            <label><?php echo pr_settings_label('Printable', 'When enabled, the document can appear in printable actions and document panels. Disable it to hide the type from normal use.', 'high-impact'); ?></label>
                            <div style="padding-top:9px;">
                                <label><input type="checkbox" name="document_type_configs[<?php echo $doc_index; ?>][is_printable]" value="1" <?php echo !isset($doc_config->is_printable) || !empty($doc_config->is_printable) ? 'checked' : ''; ?>> Enabled</label>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-default btn-sm" id="btn-add-document-type-config"><i class="fa fa-plus"></i> Add Document Type</button>
        </div>
        <?php echo pr_panel_close(); ?>

        <?php echo pr_panel_open('Print Access Rules', 'fa-lock'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Print access rules restrict who may print sensitive documents. You can allow by role, by specific staff, or by both for a tighter control model.</div>
            <div id="print-access-rows">
                <?php $print_access_entries = !empty($print_access_entries) ? $print_access_entries : [null]; ?>
                <?php foreach ($print_access_entries as $access_index => $access_entry): ?>
                <div class="pm-workflow-card print-access-row">
                    <div style="display:flex; justify-content:flex-end; margin-bottom:8px;">
                        <button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button>
                    </div>
                    <div class="row">
                        <div class="col-md-4">
                            <label><?php echo pr_settings_label('Document Type', 'Document key this print access rule applies to. Match the same code used in printable document controls.', 'high-impact'); ?></label>
                            <input type="text" class="form-control" name="print_access_entries[<?php echo $access_index; ?>][document_type]" value="<?php echo htmlspecialchars($access_entry->document_type ?? ''); ?>" placeholder="pr / rfq / abstract / po">
                        </div>
                        <div class="col-md-4">
                            <label><?php echo pr_settings_label('Role Code', 'Role-level permission to print the selected document type. Leave blank if you want the rule to target only one staff member.', 'high-impact'); ?></label>
                            <select class="form-control" name="print_access_entries[<?php echo $access_index; ?>][role_code]">
                                <option value="">No role restriction</option>
                                <?php foreach ($pr_role_options as $role_code => $role_label): ?>
                                <option value="<?php echo htmlspecialchars($role_code); ?>" <?php echo ($access_entry->role_code ?? '') === $role_code ? 'selected' : ''; ?>><?php echo htmlspecialchars($role_label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label><?php echo pr_settings_label('Specific User', 'Optional named user who may print this document even if they are outside the broader role restriction.', 'advanced'); ?></label>
                            <select class="form-control" name="print_access_entries[<?php echo $access_index; ?>][user_id]">
                                <option value="">No specific user</option>
                                <?php foreach ($staff_directory as $staff_member): ?>
                                <option value="<?php echo (int) $staff_member->staffid; ?>" <?php echo (int) ($access_entry->user_id ?? 0) === (int) $staff_member->staffid ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars(trim($staff_member->firstname . ' ' . $staff_member->lastname)); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-default btn-sm" id="btn-add-print-access"><i class="fa fa-plus"></i> Add Print Access Rule</button>
            <div class="text-muted" style="margin-top:10px; font-size:11px;">If a document type has no print access rows, only BAC Secretariat roles can print it.</div>
            <div style="margin-top:10px;">
                <button type="submit" class="btn btn-success btn-sm"><i class="fa fa-save"></i> Save Document Settings</button>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

                </div><!-- /.settings-tab-scroll -->
                </div><!-- /#tab-documents -->
                <div id="tab-methods" class="tab-pane fade">
                <div class="settings-tab-scroll">

        <div class="alert alert-info" style="font-size:12px;">
            Use <strong>Method Rules</strong> to maintain procurement thresholds, required documents, and method-specific workflow behavior.
        </div>

        <?php foreach ($methods as $index => $method): ?>
            <?php echo pr_panel_open($method['name'], 'fa-sitemap'); ?>
            <div class="pm-panel-body">
                <div class="pr-settings-tab-note">This method card controls the financial thresholds, required documents, and stage expectations for <strong><?php echo htmlspecialchars($method['name']); ?></strong>. Changes here can affect how live PRs branch and what documents become mandatory.</div>
                <input type="hidden" name="methods[<?php echo $index; ?>][code]" value="<?php echo htmlspecialchars($method['code']); ?>">
                <div class="row">
                    <div class="col-md-3">
                        <label><?php echo pr_settings_label('Name', 'Display name of this procurement method shown in settings, diagnostics, and admin-facing workflow references.', 'recommended'); ?></label>
                        <input type="text" class="form-control" name="methods[<?php echo $index; ?>][name]" value="<?php echo htmlspecialchars($method['name']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('Sort Order', 'Controls the position of this method in settings and method resolution order displays.', 'recommended'); ?></label>
                        <input type="number" class="form-control" name="methods[<?php echo $index; ?>][sort_order]" value="<?php echo (int) $method['sort_order']; ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('Active', 'Disabling a method keeps history intact but prevents it from being treated as an active live option.', 'high-impact'); ?></label>
                        <div style="padding-top:9px;">
                            <label><input type="checkbox" name="methods[<?php echo $index; ?>][is_active]" value="1" <?php echo !empty($method['is_active']) ? 'checked' : ''; ?>> Enabled</label>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <label><?php echo pr_settings_label('Description', 'Short explanation of when this procurement method should be used or what policy range it covers.', 'recommended'); ?></label>
                        <input type="text" class="form-control" name="methods[<?php echo $index; ?>][description]" value="<?php echo htmlspecialchars($method['description']); ?>">
                    </div>
                </div>

                <div class="row" style="margin-top:12px;">
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('Reimbursement', 'Threshold used when reimbursement logic should apply for this method.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][reimbursement_threshold]" value="<?php echo htmlspecialchars($method['reimbursement_threshold']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('RFQ Threshold', 'Amount at which this method should start requiring or expecting RFQ behavior.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][rfq_threshold]" value="<?php echo htmlspecialchars($method['rfq_threshold']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('PhilGEPS Threshold', 'Amount at which PhilGEPS posting or support documents become part of this method flow.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][philgeps_threshold]" value="<?php echo htmlspecialchars($method['philgeps_threshold']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('Accounting/FMS Split', 'Threshold that decides when the accounting or FMS branch becomes part of this method path.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][accounting_threshold]" value="<?php echo htmlspecialchars($method['accounting_threshold']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('VP/Admin Split', 'Threshold that decides when VP/Admin acknowledgment or approval behavior becomes required.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][vp_admin_threshold]" value="<?php echo htmlspecialchars($method['vp_admin_threshold']); ?>">
                    </div>
                    <div class="col-md-2">
                        <label><?php echo pr_settings_label('Award Threshold', 'Threshold where award-related records, approvals, or notices become required for this method.', 'high-impact'); ?></label>
                        <input type="number" step="0.01" class="form-control" name="methods[<?php echo $index; ?>][award_threshold]" value="<?php echo htmlspecialchars($method['award_threshold']); ?>">
                    </div>
                </div>

                <div class="row" style="margin-top:12px;">
                    <?php
                    $flags = [
                        'require_rfq' => ['label' => 'RFQ', 'help' => 'When enabled, this method expects RFQ generation and related RFQ workflow records before downstream processing can fully proceed.'],
                        'require_abstract' => ['label' => 'Abstract', 'help' => 'When enabled, abstract preparation becomes part of the expected document trail for this procurement method.'],
                        'require_po' => ['label' => 'PO', 'help' => 'When enabled, purchase order generation is treated as a required downstream document for this method.'],
                        'require_philgeps' => ['label' => 'PhilGEPS', 'help' => 'When enabled, PhilGEPS posting or support evidence is expected for this method based on its thresholds and workflow branch.'],
                        'require_vendor_quotation' => ['label' => 'Vendor Quotations', 'help' => 'When enabled, supplier quotation records are expected and may become blockers in diagnostics if missing.'],
                        'require_notice_of_award' => ['label' => 'Notice of Award', 'help' => 'When enabled, notice of award preparation and related documentation become part of the expected completion path.'],
                        'require_end_user_final_sign' => ['label' => 'End User Final Sign', 'help' => 'When enabled, the requestor or end user must complete the final signature stage before later acknowledgments can move forward.'],
                        'require_chief_procurement_sign' => ['label' => 'Chief Procurement Sign', 'help' => 'When enabled, chief procurement sign-off is expected as a formal approval/signature step in this method.'],
                    ];
                    ?>
                    <?php foreach ($flags as $field => $flag_meta): ?>
                    <div class="col-md-3" style="margin-bottom:6px;">
                        <label><input type="checkbox" name="methods[<?php echo $index; ?>][<?php echo $field; ?>]" value="1" <?php echo !empty($method[$field]) ? 'checked' : ''; ?>> <?php echo pr_settings_label($flag_meta['label'], $flag_meta['help'], 'high-impact'); ?></label>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div class="row" style="margin-top:12px;">
                    <div class="col-md-7">
                        <h5 style="margin-top:0;"><?php echo pr_settings_label('Stage Map', 'Read-only view of the workflow stages normally associated with this procurement method. Use it to understand what the thresholds and flags below are shaping.'); ?></h5>
                        <div class="pm-settings-stage-list">
                            <?php foreach (($stage_map[$method['code']] ?? []) as $stage): ?>
                                <div class="pm-settings-stage-item">
                                    <strong><?php echo (int) $stage['stage_order']; ?>.</strong>
                                    <?php echo htmlspecialchars($stage['stage_name']); ?>
                                    <span class="text-muted">| <?php echo htmlspecialchars($stage['assigned_role'] ?: 'manual'); ?> | <?php echo htmlspecialchars($stage['stage_kind']); ?></span>
                                    <?php if (!empty($stage['is_manual_status'])): ?>
                                        <span class="label label-default">manual status</span>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-5">
                        <h5 style="margin-top:0;"><?php echo pr_settings_label('Document / Rule Checklist', 'Summary of extra document rules and validation expectations tied to this method.'); ?></h5>
                        <div class="pm-settings-doc-list">
                            <?php if (!empty($document_rules[$method['code']])): ?>
                                <?php foreach ($document_rules[$method['code']] as $rule): ?>
                                <div class="pm-settings-doc-item">
                                    <strong><?php echo htmlspecialchars($rule['label']); ?></strong>
                                    <div class="text-muted"><?php echo htmlspecialchars($rule['description']); ?></div>
                                    <small><?php echo htmlspecialchars($rule['applies_when']); ?></small>
                                </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-muted">No extra document rules scaffolded yet.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php echo pr_panel_close(); ?>
        <?php endforeach; ?>

                    <div style="margin:18px 0 30px; text-align:right; border-top:1px solid #e5e5e5; padding-top:15px;">
                        <button type="submit" class="btn btn-success">
                            <i class="fa fa-save"></i> Save Procurement Settings
                        </button>
                    </div>
                </div>
            </div>
        </div>
    <?php
    $selected_preset_method = $edit_preset->method_code ?? ($methods[0]['code'] ?? 'svp');
    ?>
    <div id="routing-presets-panel"></div>
    <?php echo pr_panel_open('Process Flow Routing Presets', 'fa-magic'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Routing presets are reusable stage assignment templates. Use them when a procurement method should always start from a known office/role pattern, but avoid manual overrides unless a named person must permanently own a stage.</div>
            <div class="row">
                <div class="col-md-5">
                        <input type="hidden" name="preset_id" value="<?php echo (int) ($edit_preset->id ?? 0); ?>">

                        <div class="row">
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Preset Name', 'Friendly name shown to admins when selecting or editing a reusable routing preset.', 'recommended'); ?></label>
                                <input type="text" name="preset[preset_name]" class="form-control" value="<?php echo htmlspecialchars($edit_preset->preset_name ?? ''); ?>">
                            </div>
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Method', 'Procurement method this preset belongs to. The preset will only be used for this method family.', 'high-impact'); ?></label>
                                <select name="preset[method_code]" id="preset-method-select" class="form-control">
                                    <?php foreach ($methods as $method): ?>
                                        <option value="<?php echo htmlspecialchars($method['code']); ?>" <?php echo $selected_preset_method === $method['code'] ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($method['name']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row" style="margin-top:12px;">
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Preset Code', 'Stable internal code for this preset. Keep this consistent once external references or defaults depend on it.', 'high-impact'); ?></label>
                                <input type="text" name="preset[preset_code]" class="form-control" value="<?php echo htmlspecialchars($edit_preset->preset_code ?? ''); ?>" placeholder="auto-generated if blank">
                            </div>
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Description', 'Short explanation of what org structure or routing scenario this preset is meant to cover.', 'recommended'); ?></label>
                                <input type="text" name="preset[description]" class="form-control" value="<?php echo htmlspecialchars($edit_preset->description ?? ''); ?>">
                            </div>
                        </div>

                        <div class="row" style="margin-top:12px;">
                            <div class="col-md-6">
                                <label><input type="checkbox" name="preset[is_default]" value="1" <?php echo !empty($edit_preset->is_default) ? 'checked' : ''; ?>> <?php echo pr_settings_label('Default preset for this method', 'When ticked, this preset becomes the default fallback whenever a PR of this method does not explicitly use another preset.', 'high-impact'); ?></label>
                            </div>
                            <div class="col-md-6">
                                <label><input type="checkbox" name="preset[is_active]" value="1" <?php echo !isset($edit_preset) || !empty($edit_preset->is_active) ? 'checked' : ''; ?>> <?php echo pr_settings_label('Active preset', 'Inactive presets remain in history but will not be available for new routing resolution.', 'high-impact'); ?></label>
                            </div>
                        </div>

                        <hr>
                        <h5 style="margin-top:0;">Stage Assignments</h5>
                        <p class="text-muted" style="font-size:12px;">Route each stage to an organizational target first. Use the manual staff override only for exceptional cases or to preserve legacy person-based routing.</p>

                        <?php foreach ($methods as $method): ?>
                            <div class="pm-preset-stage-group" data-method="<?php echo htmlspecialchars($method['code']); ?>" style="<?php echo $selected_preset_method === $method['code'] ? '' : 'display:none;'; ?>">
                                <?php foreach (($stage_map[$method['code']] ?? []) as $stage): ?>
                                    <?php
                                    $stage_items = $edit_preset && $selected_preset_method === $method['code']
                                        ? ($edit_preset_items[$stage['stage_code']] ?? [])
                                        : [];
                                    $selected_staff_ids = array_map(function ($item) { return (int) ($item->assigned_staff_id ?? 0); }, $stage_items);
                                    $selected_staff_ids = array_values(array_filter($selected_staff_ids));
                                    $stage_status = $stage_items[0]->default_status ?? 'pending';
                                    $stage_remarks = $stage_items[0]->remarks ?? '';
                                    $stage_vendor_id = $stage_items[0]->assigned_vendor_id ?? '';
                                    $target_program_id = (int) ($stage_items[0]->target_program_id ?? 0);
                                    $target_office_id = (int) ($stage_items[0]->target_office_id ?? 0);
                                    $target_hierarchy_role_code = (string) ($stage_items[0]->target_hierarchy_role_code ?? '');
                                    $target_capability = (string) ($stage_items[0]->target_capability ?? '');
                                    $resolution_mode = (string) ($stage_items[0]->resolution_mode ?? 'auto');
                                    $stage_preview = $edit_preset_stage_previews[$stage['stage_code']] ?? null;
                                    $recommended_office = 'Requestor / PR context';
                                    if (in_array($stage['stage_code'], ['bac_review', 'philgeps_posting', 'award_selection', 'chief_procurement_sign', 'purchase_order', 'po_approver'], true)) {
                                        $recommended_office = 'BAC Secretariat Office';
                                    } elseif (in_array($stage['stage_code'], ['rfq_creation', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation'], true)) {
                                        $recommended_office = 'Procurement Office';
                                    } elseif ($stage['stage_code'] === 'budget_office') {
                                        $recommended_office = 'Budget Office';
                                    } elseif ($stage['stage_code'] === 'accounting_or_fms') {
                                        $recommended_office = 'Accounting Office';
                                    } elseif ($stage['stage_code'] === 'internal_audit') {
                                        $recommended_office = 'Internal Audit Office';
                                    } elseif ($stage['stage_code'] === 'vp_admin_or_admin') {
                                        $recommended_office = 'VP / Program Office';
                                    }
                                    $has_manual_override = !empty(array_filter($stage_items, function ($item) {
                                        return !empty($item->target_staff_id) || !empty($item->assigned_staff_id);
                                    }));
                                    ?>
                                    <div class="pm-workflow-card">
                                        <div style="display:flex; justify-content:space-between; gap:12px; align-items:flex-start; margin-bottom:8px;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($stage['stage_name']); ?></strong>
                                                <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($stage['assigned_role'] ?: 'manual'); ?> | <?php echo htmlspecialchars($stage['stage_kind']); ?></div>
                                                <div class="text-muted" style="font-size:11px; margin-top:4px;">
                                                    Recommended org target: <strong><?php echo htmlspecialchars($recommended_office); ?></strong>
                                                    <?php if ($has_manual_override): ?>
                                                        <span class="label label-warning" style="margin-left:6px;">Manual Override Active</span>
                                                    <?php elseif (!empty($stage_preview['source']) && $stage_preview['source'] === 'hierarchy_target'): ?>
                                                        <span class="label label-success" style="margin-left:6px;">Hierarchy Target Active</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div style="min-width:130px;">
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][default_status]" class="form-control input-sm">
                                                    <?php foreach (['pending' => 'Pending', 'in_progress' => 'In Progress', 'completed' => 'Completed', 'returned' => 'Returned', 'skipped' => 'Skipped'] as $status_value => $status_label): ?>
                                                        <option value="<?php echo $status_value; ?>" <?php echo $stage_status === $status_value ? 'selected' : ''; ?>><?php echo $status_label; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Target Program / Unit', 'Fixes this stage to a specific program or unit instead of following the requestor context.', 'high-impact'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][target_program_id]" class="form-control input-sm pm-preset-program-select" data-stage="<?php echo htmlspecialchars($stage['stage_code']); ?>">
                                                    <option value="">Use PR context</option>
                                                    <?php foreach ($hierarchy_programs as $program_option): ?>
                                                        <option value="<?php echo (int) $program_option->id; ?>" <?php echo $target_program_id === (int) $program_option->id ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($program_option->program_name); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:4px;">Pick a program only when this stage should always resolve inside a fixed program instead of following the PR/requestor context.</p>
                                            </div>
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Target Office / Division', 'Explicit office or division this stage should resolve to. Leave blank to let the preset or PR context decide.', 'high-impact'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][target_office_id]" class="form-control input-sm pm-preset-office-select" data-stage="<?php echo htmlspecialchars($stage['stage_code']); ?>">
                                                    <option value="">Use program/default office</option>
                                                    <?php foreach ($hierarchy_offices as $office_option): ?>
                                                        <?php $office_programs = $hierarchy_office_program_map[(int) $office_option->id] ?? []; ?>
                                                        <option value="<?php echo (int) $office_option->id; ?>"
                                                                data-program-ids="<?php echo htmlspecialchars(implode(',', $office_programs)); ?>"
                                                                <?php echo $target_office_id === (int) $office_option->id ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($office_option->office_name); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:4px;">For shared-office stages like BAC or Procurement, this should usually stay on the office that owns the stage.</p>
                                            </div>
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Target Hierarchy Role', 'Specific hierarchy role that should receive this stage, such as office head, VP, or president.', 'high-impact'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][target_hierarchy_role_code]" class="form-control input-sm">
                                                    <option value="">Use stage role mapping</option>
                                                    <?php foreach ($hierarchy_roles as $hierarchy_role): ?>
                                                        <option value="<?php echo htmlspecialchars($hierarchy_role->role_code); ?>" <?php echo $target_hierarchy_role_code === $hierarchy_role->role_code ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($hierarchy_role->role_label); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:4px;">Use this when the stage must land on a specific hierarchy role like office head, VP, or president.</p>
                                            </div>
                                        </div>
                                        <div class="row" style="margin-top:10px;">
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Required Capability', 'Capability filter used to exclude staff who belong to the office but should not process this stage.', 'recommended'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][target_capability]" class="form-control input-sm">
                                                    <option value="">Use stage default capability</option>
                                                    <?php foreach (['process_pr' => 'Process PR', 'approve_pr' => 'Approve PR', 'sign' => 'Sign Documents', 'requestor' => 'Requestor Access'] as $capability_value => $capability_label): ?>
                                                        <option value="<?php echo htmlspecialchars($capability_value); ?>" <?php echo $target_capability === $capability_value ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($capability_label); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:4px;">Capability filters out staff who should not process, approve, or sign at this stage even if they belong to the office.</p>
                                            </div>
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Resolution Mode', 'Controls whether the stage resolves automatically, follows requestor hierarchy first, or favors an explicit/manual target.', 'high-impact'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][resolution_mode]" class="form-control input-sm">
                                                    <?php foreach (['auto' => 'Auto', 'requestor_first' => 'Requestor Hierarchy First', 'department_first' => 'PR Department First', 'explicit_target' => 'Explicit Org Target', 'manual_override' => 'Manual Override First'] as $mode_value => $mode_label): ?>
                                                        <option value="<?php echo htmlspecialchars($mode_value); ?>" <?php echo $resolution_mode === $mode_value ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($mode_label); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:4px;">Use <strong>Auto</strong> for normal stages. Use <strong>Manual Override First</strong> only when a named person must take this stage.</p>
                                            </div>
                                            <div class="col-md-4">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Vendor', 'Optional vendor linked to this stage when the routing preset needs a preselected supplier context.', 'advanced'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][assigned_vendor_id]" class="form-control">
                                                    <option value="">No vendor</option>
                                                    <?php foreach ($vendor_options as $vendor_option): ?>
                                                        <option value="<?php echo (int) $vendor_option->id; ?>" <?php echo (int) $stage_vendor_id === (int) $vendor_option->id ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars($vendor_option->company_name); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="row" style="margin-top:10px;">
                                            <div class="col-md-7">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Manual Staff Override', 'Named staff override for exceptional cases. Leave empty for normal hierarchy-driven resolution.', 'high-impact'); ?></label>
                                                <select name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][staff_ids][]" class="form-control" multiple size="4">
                                                    <?php foreach ($staff_directory as $staff_member): ?>
                                                        <option value="<?php echo (int) $staff_member->staffid; ?>" <?php echo in_array((int) $staff_member->staffid, $selected_staff_ids, true) ? 'selected' : ''; ?>>
                                                            <?php echo htmlspecialchars(trim($staff_member->firstname . ' ' . $staff_member->lastname)); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <p class="text-muted" style="font-size:11px; margin-top:6px;">
                                                    Leave this empty to let hierarchy resolution pick the current eligible staff. Use it only when you need a manual exception.
                                                </p>
                                            </div>
                                            <div class="col-md-5">
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Stage Preview', 'Shows the current target summary based on the preset fields above. Use this to sanity-check the route before saving.', 'recommended'); ?></label>
                                                <div class="well well-sm" style="min-height:98px; margin-bottom:8px;">
                                                    <div><strong><?php echo htmlspecialchars($stage_preview['target_summary'] ?? 'No target yet'); ?></strong></div>
                                                    <div class="text-muted" style="font-size:12px;"><?php echo htmlspecialchars($stage_preview['staff_name'] ?? ''); ?></div>
                                                    <div class="text-muted" style="font-size:11px; margin-top:6px;">
                                                        <?php echo htmlspecialchars($stage_preview['source'] ?? ''); ?>
                                                    </div>
                                                    <div style="font-size:11px; margin-top:6px;">
                                                        <?php echo htmlspecialchars($stage_preview['note'] ?? 'Use the Hierarchy Resolution Preview page for a requestor-specific result.'); ?>
                                                    </div>
                                                    <?php if ($has_manual_override): ?>
                                                    <div class="text-warning" style="font-size:11px; margin-top:6px;">
                                                        This preview is currently driven by manual override staff, so hierarchy changes will not affect this stage until the override is cleared.
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                                <label style="font-size:12px;"><?php echo pr_settings_label('Remarks', 'Internal admin note describing why this stage was customized or what scenario it is meant to support.', 'advanced'); ?></label>
                                                <textarea name="preset_stage_assignments[<?php echo htmlspecialchars($stage['stage_code']); ?>][remarks]" class="form-control" rows="2"><?php echo htmlspecialchars($stage_remarks); ?></textarea>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>

                        <div style="margin-top:15px;">
                            <button type="submit" class="btn btn-success" formaction="<?php echo admin_url('procurement_request/settings/save_preset'); ?>" formmethod="post"><i class="fa fa-save"></i> Save Routing Preset</button>
                            <?php if ($edit_preset): ?>
                                <a href="<?php echo admin_url('procurement_request/settings'); ?>" class="btn btn-default">New Preset</a>
                            <?php endif; ?>
                        </div>
                </div>

                <div class="col-md-7">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Preset</th>
                                    <th>Method</th>
                                    <th>Description</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($workflow_presets)): ?>
                                    <tr><td colspan="5" class="text-center text-muted">No routing presets configured yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($workflow_presets as $preset): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($preset->preset_name); ?></strong>
                                                <?php if (!empty($preset->is_default)): ?>
                                                    <div><span class="label label-success">Default</span></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $preset->method_code))); ?></td>
                                            <td><?php echo htmlspecialchars($preset->description ?: '—'); ?></td>
                                            <td><?php echo !empty($preset->is_active) ? '<span class="label label-success">Active</span>' : '<span class="label label-default">Inactive</span>'; ?></td>
                                            <td class="text-right">
                                                <a href="<?php echo admin_url('procurement_request/settings?preset_id=' . (int) $preset->id); ?>" class="btn btn-default btn-xs">
                                                    <i class="fa fa-pencil"></i> Edit
                                                </a>
                                                <a href="<?php echo admin_url('procurement_request/settings/delete_preset/' . (int) $preset->id); ?>" class="btn btn-danger btn-xs" onclick="return confirm('Delete this routing preset?');">
                                                    <i class="fa fa-trash"></i> Delete
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        <?php echo pr_panel_close(); ?>

        <?php echo pr_panel_open('Workflow Entity Design', 'fa-database'); ?>
        <div class="pm-panel-body">
            <div class="table-responsive">
                <table class="table pm-table">
                    <thead>
                        <tr>
                            <th>Entity</th>
                            <th>Table</th>
                            <th>Purpose</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($blueprint['entity_tables'] as $entity): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($entity['name']); ?></td>
                            <td><code><?php echo htmlspecialchars($entity['table']); ?></code></td>
                            <td><?php echo htmlspecialchars($entity['purpose']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

        <div style="margin:18px 0 30px; text-align:right; border-top:1px solid #e5e5e5; padding-top:15px;">
            <button type="submit" class="btn btn-success">
                <i class="fa fa-save"></i> Save Method Rules
            </button>
        </div>

                </div><!-- /.settings-tab-scroll -->
                </div><!-- /#tab-methods -->
                <div id="tab-po-module-access" class="tab-pane fade">
                <div class="settings-tab-scroll">
                    <div class="alert alert-info" style="font-size:12px;">
                        Configure which <strong>Program + Office</strong> combinations may access the standalone <strong>Purchase Order</strong> module. Staff must have an active office assignment that matches one configured combination before the module menu becomes visible.
                    </div>

                    <?php echo pr_panel_open('Purchase Order Module Access', 'fa-shopping-bag'); ?>
                    <div class="pm-panel-body">
                        <div class="pr-settings-tab-note">This is separate from Procurement Request permissions. These rules only control access to the new Purchase Order module and its menu.</div>
                        <div class="row">
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Programs Allowed', 'Choose one or more Programs that may participate in the standalone Purchase Order module.', 'high-impact'); ?></label>
                                <select name="po_access_program_ids[]" class="form-control" multiple size="12">
                                    <?php foreach ($hierarchy_programs as $program): ?>
                                    <option value="<?php echo (int) $program->id; ?>" <?php echo in_array((int) $program->id, $po_selected_rule_ids['program_ids'], true) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($program->program_name); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="pr-settings-inline-help">Every selected Program will be paired with every selected Office when saving.</div>
                            </div>
                            <div class="col-md-6">
                                <label><?php echo pr_settings_label('Offices Allowed', 'Choose one or more Offices that may participate in the standalone Purchase Order module.', 'high-impact'); ?></label>
                                <select name="po_access_office_ids[]" class="form-control" multiple size="12">
                                    <?php foreach ($hierarchy_offices as $office): ?>
                                    <option value="<?php echo (int) $office->id; ?>" <?php echo in_array((int) $office->id, $po_selected_rule_ids['office_ids'], true) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($office->office_name); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="pr-settings-inline-help">Staff must match both Program and Office through their active hierarchy assignment to see the Purchase Order module.</div>
                            </div>
                        </div>

                        <div style="margin-top:16px;">
                            <strong>Currently Saved Access Rules</strong>
                            <div class="table-responsive" style="margin-top:10px;">
                                <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                    <thead>
                                        <tr>
                                            <th>Program</th>
                                            <th>Office</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($po_access_rules)): ?>
                                        <tr>
                                            <td colspan="2" class="text-muted text-center">No Purchase Order access rules saved yet.</td>
                                        </tr>
                                        <?php else: ?>
                                            <?php foreach ($po_access_rules as $rule): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($rule->program_name ?: '—'); ?></td>
                                                <td><?php echo htmlspecialchars($rule->office_name ?: '—'); ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                    <?php echo pr_panel_close(); ?>
                </div>
                </div><!-- /#tab-po-module-access -->

                <div id="tab-audit" class="tab-pane fade">
                <div class="settings-tab-scroll">

        <div class="alert alert-info" style="font-size:12px;">
            <strong>Audit Trail</strong> is read-only and shows what procurement settings changed, when they changed, and who updated them.
        </div>

        <?php echo pr_panel_open('Settings Audit Log', 'fa-history'); ?>
        <div class="pm-panel-body">
            <div class="pr-settings-tab-note">Use this log when you need to trace why routing, numbering, or document behavior changed. It is especially useful after admins adjust thresholds, presets, or print permissions.</div>
            <div class="table-responsive">
                <table class="table table-striped">
                    <thead>
                        <tr>
                            <th>When</th>
                            <th>Setting</th>
                            <th>Old Value</th>
                            <th>New Value</th>
                            <th>Changed By</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($settings_audit)): ?>
                            <tr><td colspan="5" class="text-center text-muted">No settings audit entries yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($settings_audit as $audit): ?>
                            <tr>
                                <td><?php echo date('M d, Y h:i A', strtotime($audit->created_at)); ?></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($audit->setting_key); ?></strong>
                                    <div class="text-muted" style="font-size:11px;"><?php echo htmlspecialchars($audit->setting_group); ?></div>
                                </td>
                                <td><?php echo htmlspecialchars(mb_strimwidth((string) ($audit->old_value ?? '—'), 0, 70, '...')); ?></td>
                                <td><?php echo htmlspecialchars(mb_strimwidth((string) ($audit->new_value ?? '—'), 0, 70, '...')); ?></td>
                                <td><?php echo htmlspecialchars($audit->actor_name ?: 'System'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php echo pr_panel_close(); ?>

                </div><!-- /.settings-tab-scroll -->
                </div><!-- /#tab-audit -->
            </div><!-- /.tab-content -->
        </div><!-- /.tab-wrapper -->
    </form>

</div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    function normalizeFieldName(name) {
        return (name || '').replace(/\[\d+\]/g, '[*]');
    }

    var prHelpByName = {
        'workflow[pr_scope_default]': 'Default filter scope shown on the PR list page.',
        'workflow[pr_list_default_sort]': 'Default record ordering shown when the PR list opens.',
        'workflow[pr_list_default_per_page]': 'Default number of PR records shown before pagination.',
        'workflow[pr_svp_served_rfq_required]': 'Minimum number of suppliers that must be served in SVP.',
        'workflow[pr_svp_quoted_rfq_required]': 'Minimum number of actual quotations expected in SVP.',
        'workflow[pr_enable_manual_canvass_status]': 'Shows manual canvass as a trackable PR status.',
        'workflow[pr_enable_supplier_consultation_status]': 'Shows supplier consultation as a visible workflow status.',
        'workflow[pr_enable_quotation_opening_status]': 'Shows quotation opening as a visible workflow milestone.',
        'purchase_admin[pr_number_prefix]': 'Prefix added to generated PR numbers.',
        'purchase_admin[pr_number_suffix]': 'Suffix added to generated PR numbers.',
        'purchase_admin[pr_number_format]': 'Pattern used to generate PR numbers.',
        'purchase_admin[pr_number_pad]': 'Number of digits reserved for the PR running sequence.',
        'purchase_admin[pr_number_auto]': 'If checked, PR numbers are generated automatically.',
        'purchase_admin[pr_number_next_seq]': 'Next PR sequence number to be used.',
        'purchase_admin[rfq_number_format]': 'Pattern used when generating RFQ numbers.',
        'purchase_admin[ors_number_format]': 'Pattern used when generating ORS numbers.',
        'purchase_admin[bur_number_format]': 'Pattern used when generating BUR numbers.',
        'purchase_admin[duki_position]': 'Controls where the DUKI text is placed in printables.',
        'purchase_admin[eprocess_enabled]': 'Enables the e-process route where supported.',
        'purchase_admin[canvassing_deadline_days]': 'Expected canvassing completion window in days.',
        'purchase_admin[canvassing_warning_threshold_days]': 'How early to warn users before canvassing becomes overdue.',
        'purchase_admin[philgeps_warning_threshold_days]': 'How early BAC should be reminded before the PhilGEPS posting deadline becomes overdue.',
        'workflow_conditions[*][condition_label]': 'Readable name of this routing rule.',
        'workflow_conditions[*][method_code]': 'Procurement method this rule applies to.',
        'workflow_conditions[*][fund_source_code]': 'Optional fund source filter for this rule.',
        'workflow_conditions[*][min_abc]': 'Minimum ABC covered by this rule.',
        'workflow_conditions[*][max_abc]': 'Maximum ABC covered by this rule.',
        'workflow_conditions[*][is_eprocess]': 'Restricts the rule to e-process scenarios.',
        'workflow_conditions[*][mode_code]': 'Optional more specific mode inside the method.',
        'workflow_conditions[*][next_step_code]': 'Workflow step to activate when the rule matches.',
        'workflow_conditions[*][sort_order]': 'Evaluation order for this rule.',
        'workflow_conditions[*][condition_json]': 'Advanced extra matching logic for special cases.',
        'rfq_types[*][rfq_type_name]': 'Display name of the RFQ type.',
        'rfq_types[*][description]': 'Short description of when this RFQ type is used.',
        'rfq_types[*][print_view]': 'Template key used to render the RFQ printable.',
        'rfq_types[*][sort_order]': 'Ordering weight of this RFQ type.',
        'rfq_types[*][is_active]': 'If unchecked, this RFQ type is hidden from new transactions.'
    };

    function attachPrSettingsTooltips(root) {
        var scope = root || document;
        scope.querySelectorAll('input, select, textarea').forEach(function (field) {
            var key = normalizeFieldName(field.getAttribute('name'));
            var help = prHelpByName[key];
            if (!help) return;
            field.setAttribute('data-toggle', 'tooltip');
            field.setAttribute('data-placement', 'top');
            field.setAttribute('title', help);
        });
        if (typeof jQuery !== 'undefined') {
            jQuery(scope).find('[data-toggle="tooltip"]').tooltip({container: 'body'});
        }
    }

    attachPrSettingsTooltips(document);

    var settingsTabStorageKey = 'pr_settings_active_tab';
    var savedTab = window.localStorage ? localStorage.getItem(settingsTabStorageKey) : null;
    if (window.location.hash && document.querySelector('a[data-toggle="tab"][href="' + window.location.hash + '"]')) {
        savedTab = window.location.hash;
    }
    if (savedTab) {
        var savedTabLink = document.querySelector('a[data-toggle="tab"][href="' + savedTab + '"]');
        if (savedTabLink && typeof jQuery !== 'undefined') {
            jQuery(savedTabLink).tab('show');
        }
    }

    if (typeof jQuery !== 'undefined') {
        jQuery('a[data-toggle="tab"]').on('shown.bs.tab', function (e) {
            var target = e.target.getAttribute('href');
            if (window.localStorage && target) {
                localStorage.setItem(settingsTabStorageKey, target);
            }
        });
    }

    var methodSelect = document.getElementById('preset-method-select');
    function syncPresetGroups() {
        if (!methodSelect) return;
        var methodCode = methodSelect.value;
        document.querySelectorAll('.pm-preset-stage-group').forEach(function (el) {
            el.style.display = el.getAttribute('data-method') === methodCode ? '' : 'none';
        });
    }

    if (methodSelect) {
        methodSelect.addEventListener('change', syncPresetGroups);
    }
    syncPresetGroups();

    function syncPresetOfficeOptions(stageCode) {
        var programSelect = document.querySelector('.pm-preset-program-select[data-stage="' + stageCode + '"]');
        var officeSelect = document.querySelector('.pm-preset-office-select[data-stage="' + stageCode + '"]');
        if (!programSelect || !officeSelect) return;

        var programId = programSelect.value;
        Array.prototype.forEach.call(officeSelect.options, function (option, index) {
            if (index === 0) {
                option.hidden = false;
                return;
            }
            var programIds = (option.getAttribute('data-program-ids') || '').split(',').filter(Boolean);
            option.hidden = !!(programId && programIds.length && programIds.indexOf(programId) === -1);
        });

        if (officeSelect.selectedOptions.length && officeSelect.selectedOptions[0].hidden) {
            officeSelect.value = '';
        }
    }

    document.querySelectorAll('.pm-preset-program-select').forEach(function (select) {
        syncPresetOfficeOptions(select.getAttribute('data-stage'));
        select.addEventListener('change', function () {
            syncPresetOfficeOptions(select.getAttribute('data-stage'));
        });
    });

    function addHtmlRow(containerId, html) {
        var container = document.getElementById(containerId);
        if (!container) return;
        var wrapper = document.createElement('div');
        wrapper.innerHTML = html;
        var node = wrapper.firstElementChild;
        container.appendChild(node);
        attachPrSettingsTooltips(node);
    }

    document.addEventListener('click', function (e) {
        var removeBtn = e.target.closest('.btn-remove-row');
        if (!removeBtn) return;
        var row = removeBtn.closest('.pm-workflow-card');
        if (row) {
            row.remove();
        }
    });

    var nextConditionIndex = document.querySelectorAll('.workflow-condition-row').length;
    var btnAddWorkflowCondition = document.getElementById('btn-add-workflow-condition');
    if (btnAddWorkflowCondition) {
        btnAddWorkflowCondition.addEventListener('click', function () {
            var i = nextConditionIndex++;
            addHtmlRow('workflow-condition-rows',
                '<div class="pm-workflow-card workflow-condition-row">'
                + '<div style="display:flex; justify-content:flex-end; margin-bottom:8px;"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button></div>'
                + '<div class="row">'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Condition Label', 'A human-readable name for this routing rule so admins can identify it quickly later.', 'recommended')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][condition_label]"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Method Code', 'The procurement method this routing rule applies to, such as SVP or another coded method.', 'high-impact')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][method_code]" value="svp"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Fund Source', 'Optional fund source code filter for this routing rule when only certain funding sources should use it.', 'advanced')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][fund_source_code]"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Min ABC', 'Minimum ABC value required before this rule becomes eligible.', 'high-impact')); ?></label><input type="number" step="0.01" class="form-control" name="workflow_conditions[' + i + '][min_abc]" value="0"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Max ABC', 'Maximum ABC value this rule should still cover. Leave blank if no upper limit is needed.', 'high-impact')); ?></label><input type="number" step="0.01" class="form-control" name="workflow_conditions[' + i + '][max_abc]"></div>'
                + '<div class="col-md-1"><label><?php echo addslashes(pr_settings_label('e-Proc', 'Tick this when the rule should apply only to e-process or e-procurement scenarios.', 'advanced')); ?></label><div style="padding-top:9px;"><label><input type="checkbox" name="workflow_conditions[' + i + '][is_eprocess]" value="1"></label></div></div>'
                + '</div>'
                + '<div class="row" style="margin-top:10px;">'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Mode Code', 'Optional narrower mode filter inside the selected procurement method.', 'advanced')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][mode_code]"></div>'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Next Step Code', 'The workflow step that should be activated if this rule matches.', 'high-impact')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][next_step_code]"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Sort Order', 'Lower values are checked first. Put the most specific rules earlier than the more general ones.', 'high-impact')); ?></label><input type="number" class="form-control" name="workflow_conditions[' + i + '][sort_order]" value="' + ((i + 1) * 10) + '"></div>'
                + '<div class="col-md-4"><label><?php echo addslashes(pr_settings_label('Condition JSON', 'Advanced matching data for special cases that cannot be expressed with the basic ABC/method inputs.', 'advanced')); ?></label><input type="text" class="form-control" name="workflow_conditions[' + i + '][condition_json]"></div>'
                + '</div></div>'
            );
        });
    }

    var nextRfqTypeIndex = document.querySelectorAll('.rfq-type-row').length;
    var btnAddRfqType = document.getElementById('btn-add-rfq-type');
    if (btnAddRfqType) {
        btnAddRfqType.addEventListener('click', function () {
            var i = nextRfqTypeIndex++;
            addHtmlRow('rfq-type-rows',
                '<div class="pm-workflow-card rfq-type-row">'
                + '<div style="display:flex; justify-content:flex-end; margin-bottom:8px;"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button></div>'
                + '<div class="row">'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('RFQ Type Name', 'The display name users will see when selecting an RFQ type.', 'recommended')); ?></label><input type="text" class="form-control" name="rfq_types[' + i + '][rfq_type_name]"></div>'
                + '<div class="col-md-4"><label><?php echo addslashes(pr_settings_label('Description', 'Short explanation of when this RFQ type should be used.', 'recommended')); ?></label><input type="text" class="form-control" name="rfq_types[' + i + '][description]"></div>'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Print View Key', 'Template identifier used to decide which RFQ printable layout should render for this type.', 'high-impact')); ?></label><input type="text" class="form-control" name="rfq_types[' + i + '][print_view]"></div>'
                + '<div class="col-md-1"><label><?php echo addslashes(pr_settings_label('Sort', 'Controls the order in which this RFQ type appears in lists.', 'recommended')); ?></label><input type="number" class="form-control" name="rfq_types[' + i + '][sort_order]" value="' + ((i + 1) * 10) + '"></div>'
                + '<div class="col-md-1"><label><?php echo addslashes(pr_settings_label('Active', 'If unchecked, this RFQ type stays in history but can no longer be chosen for new work.', 'high-impact')); ?></label><div style="padding-top:9px;"><label><input type="checkbox" name="rfq_types[' + i + '][is_active]" value="1" checked></label></div></div>'
                + '</div></div>'
            );
        });
    }

    var nextDelegationIndex = document.querySelectorAll('.delegation-row').length;
    var btnAddDelegation = document.getElementById('btn-add-delegation');
    var roleOptions = <?php echo json_encode($pr_role_options); ?>;
    var staffOptions = <?php echo json_encode(array_map(function ($staff_member) {
        return [
            'id' => (int) $staff_member->staffid,
            'name' => trim($staff_member->firstname . ' ' . $staff_member->lastname),
        ];
    }, $staff_directory)); ?>;
    if (btnAddDelegation) {
        btnAddDelegation.addEventListener('click', function () {
            var i = nextDelegationIndex++;
            var roleHtml = '<option value="">Select role</option>';
            Object.keys(roleOptions).forEach(function (key) {
                roleHtml += '<option value="' + key + '">' + roleOptions[key] + '</option>';
            });
            var staffHtml = '<option value="">Select staff</option>';
            staffOptions.forEach(function (item) {
                staffHtml += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            addHtmlRow('delegation-rows',
                '<div class="pm-workflow-card delegation-row">'
                + '<div style="display:flex; justify-content:flex-end; margin-bottom:8px;"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button></div>'
                + '<div class="row">'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Delegating Role', 'The original signatory role that can be delegated, such as VP, office head, or another named approver.', 'high-impact')); ?></label><select class="form-control" name="signatory_delegations[' + i + '][role_from]">' + roleHtml + '</select></div>'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Delegate To Staff', 'The specific staff member who may sign or act in place of the delegating role while this rule is active.', 'high-impact')); ?></label><select class="form-control" name="signatory_delegations[' + i + '][user_id]">' + staffHtml + '</select></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Role To Label', 'Optional display label shown on printables or tracking pages when a delegated signer is used.', 'advanced')); ?></label><input type="text" class="form-control" name="signatory_delegations[' + i + '][role_to]" value="delegate"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Valid From', 'The first date this delegation rule becomes valid. Leave blank to allow it immediately.', 'recommended')); ?></label><input type="date" class="form-control" name="signatory_delegations[' + i + '][valid_from]"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Valid Until', 'The last date this delegation rule should remain valid. Leave blank only if it should stay open-ended.', 'recommended')); ?></label><input type="date" class="form-control" name="signatory_delegations[' + i + '][valid_until]"></div>'
                + '</div>'
                + '<div class="row" style="margin-top:10px;"><div class="col-md-12"><label><?php echo addslashes(pr_settings_label('Condition Summary / JSON', 'Advanced conditional filter for situations like department-specific delegation, temporary absences, or special approval windows.', 'advanced')); ?></label><input type="text" class="form-control" name="signatory_delegations[' + i + '][condition_json]"></div></div>'
                + '</div>'
            );
        });
    }

    var nextDocumentTypeConfigIndex = document.querySelectorAll('.document-type-config-row').length;
    var btnAddDocumentTypeConfig = document.getElementById('btn-add-document-type-config');
    if (btnAddDocumentTypeConfig) {
        btnAddDocumentTypeConfig.addEventListener('click', function () {
            var i = nextDocumentTypeConfigIndex++;
            addHtmlRow('document-type-config-rows',
                '<div class="pm-workflow-card document-type-config-row">'
                + '<div style="display:flex; justify-content:flex-end; margin-bottom:8px;"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button></div>'
                + '<div class="row">'
                + '<div class="col-md-3"><label><?php echo addslashes(pr_settings_label('Document Type', 'System key for the document, such as pr, rfq, abstract, po, ors, or bur. Keep this stable once used in live records.', 'high-impact')); ?></label><input type="text" class="form-control" name="document_type_configs[' + i + '][document_type]"></div>'
                + '<div class="col-md-5"><label><?php echo addslashes(pr_settings_label('Label', 'Human-friendly document name shown to users in printable lists and document action areas.', 'recommended')); ?></label><input type="text" class="form-control" name="document_type_configs[' + i + '][label]"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Sort Order', 'Controls where this document appears relative to other printables. Lower values appear first.', 'recommended')); ?></label><input type="number" class="form-control" name="document_type_configs[' + i + '][sort_order]" value="' + ((i + 1) * 10) + '"></div>'
                + '<div class="col-md-2"><label><?php echo addslashes(pr_settings_label('Printable', 'When enabled, the document can appear in printable actions and document panels. Disable it to hide the type from normal use.', 'high-impact')); ?></label><div style="padding-top:9px;"><label><input type="checkbox" name="document_type_configs[' + i + '][is_printable]" value="1" checked> Enabled</label></div></div>'
                + '</div></div>'
            );
        });
    }

    var nextPrintAccessIndex = document.querySelectorAll('.print-access-row').length;
    var btnAddPrintAccess = document.getElementById('btn-add-print-access');
    if (btnAddPrintAccess) {
        btnAddPrintAccess.addEventListener('click', function () {
            var i = nextPrintAccessIndex++;
            var roleHtml = '<option value="">No role restriction</option>';
            Object.keys(roleOptions).forEach(function (key) {
                roleHtml += '<option value="' + key + '">' + roleOptions[key] + '</option>';
            });
            var staffHtml = '<option value="">No specific user</option>';
            staffOptions.forEach(function (item) {
                staffHtml += '<option value="' + item.id + '">' + item.name + '</option>';
            });
            addHtmlRow('print-access-rows',
                '<div class="pm-workflow-card print-access-row">'
                + '<div style="display:flex; justify-content:flex-end; margin-bottom:8px;"><button type="button" class="btn btn-danger btn-xs btn-remove-row"><i class="fa fa-trash"></i> Delete</button></div>'
                + '<div class="row">'
                + '<div class="col-md-4"><label><?php echo addslashes(pr_settings_label('Document Type', 'Document key this print access rule applies to. Match the same code used in printable document controls.', 'high-impact')); ?></label><input type="text" class="form-control" name="print_access_entries[' + i + '][document_type]"></div>'
                + '<div class="col-md-4"><label><?php echo addslashes(pr_settings_label('Role Code', 'Role-level permission to print the selected document type. Leave blank if you want the rule to target only one staff member.', 'high-impact')); ?></label><select class="form-control" name="print_access_entries[' + i + '][role_code]">' + roleHtml + '</select></div>'
                + '<div class="col-md-4"><label><?php echo addslashes(pr_settings_label('Specific User', 'Optional named user who may print this document even if they are outside the broader role restriction.', 'advanced')); ?></label><select class="form-control" name="print_access_entries[' + i + '][user_id]">' + staffHtml + '</select></div>'
                + '</div></div>'
            );
        });
    }
});
</script>
<?php init_tail(); ?>
