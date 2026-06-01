<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_settings_model extends CI_Model
{
    /**
     * Returns the purchase-admin settings used for number generation and workflow defaults.
     */
    public function get_purchase_admin_settings()
    {
        return [
            'pr_number_prefix' => $this->get_setting('pr_number_prefix', 'PR'),
            'pr_number_suffix' => $this->get_setting('pr_number_suffix', ''),
            'pr_number_format' => $this->get_setting('pr_number_format', '{PREFIX}-{YEAR}-{SEQ}'),
            'pr_number_auto' => $this->get_setting('pr_number_auto', '1'),
            'pr_number_next_seq' => $this->get_setting('pr_number_next_seq', '1'),
            'pr_number_pad' => $this->get_setting('pr_number_pad', '5'),
            'rfq_number_format' => $this->get_setting('rfq_number_format', '{YY}-{####}'),
            'ors_number_format' => $this->get_setting('ors_number_format', 'ORS-{YEAR}-{SEQ}'),
            'bur_number_format' => $this->get_setting('bur_number_format', 'BUR-{YEAR}-{SEQ}'),
            'eprocess_enabled' => $this->get_setting('eprocess_enabled', '0'),
            'duki_position' => $this->get_setting('duki_position', 'below'),
            'canvassing_deadline_days' => $this->get_setting('canvassing_deadline_days', '7'),
            'canvassing_warning_threshold_days' => $this->get_setting('canvassing_warning_threshold_days', '2'),
            'philgeps_warning_threshold_days' => $this->get_setting('philgeps_warning_threshold_days', '2'),
        ];
    }

    /**
     * Saves purchase-admin settings while normalizing boolean-style flags.
     */
    public function save_purchase_admin_settings(array $settings, $staff_id)
    {
        foreach ($settings as $key => $value) {
            if (is_array($value)) {
                continue;
            }

            $normalized = is_bool($value) ? ($value ? '1' : '0') : trim((string) $value);
            if (in_array($key, ['pr_number_auto', 'eprocess_enabled'], true)) {
                $normalized = $normalized === '1' ? '1' : '0';
            }
            $this->save_setting($key, $normalized, 'purchase_admin', (int) $staff_id);
        }

        return true;
    }

    /**
     * Provides the settings-page entity/table summary for workflow design reference.
     */
    public function get_stage_blueprint_summary()
    {
        return [
            'entity_tables' => [
                ['name' => 'RFQ Registry', 'table' => db_prefix() . 'pr_rfqs', 'purpose' => 'Stores RFQ headers linked to a PR and procurement method.'],
                ['name' => 'RFQ Recipients', 'table' => db_prefix() . 'pr_rfq_recipients', 'purpose' => 'Tracks which vendors were served RFQs and when.'],
                ['name' => 'Vendors', 'table' => db_prefix() . 'pr_vendors', 'purpose' => 'Vendor master records with reusable contact and tax details.'],
                ['name' => 'Vendor Product History', 'table' => db_prefix() . 'pr_vendor_products', 'purpose' => 'Maintains offered products/services and historical prices.'],
                ['name' => 'Quotations', 'table' => db_prefix() . 'pr_vendor_quotations', 'purpose' => 'Vendor quotation headers per RFQ response.'],
                ['name' => 'Quotation Items', 'table' => db_prefix() . 'pr_vendor_quotation_items', 'purpose' => 'Line-by-line quoted offers used for comparison.'],
                ['name' => 'Abstract', 'table' => db_prefix() . 'pr_abstracts', 'purpose' => 'Abstract of quotations header with selected winning vendor.'],
                ['name' => 'Abstract Matrix', 'table' => db_prefix() . 'pr_abstract_items', 'purpose' => 'Compares vendor offers across requested items.'],
                ['name' => 'Award', 'table' => db_prefix() . 'pr_awards', 'purpose' => 'Winning supplier tagging and award remarks.'],
                ['name' => 'Purchase Orders', 'table' => db_prefix() . 'pr_purchase_orders', 'purpose' => 'Generated PO headers tied to the chosen supplier and quotation.'],
                ['name' => 'Purchase Order Items', 'table' => db_prefix() . 'pr_purchase_order_items', 'purpose' => 'PO line items copied from the winning quotation.'],
            ],
        ];
    }

    /**
     * Loads a single module setting with a fallback default.
     */
    public function get_setting($key, $default = '')
    {
        $this->db->where('setting_key', $key);
        $row = $this->db->get(db_prefix() . 'pr_settings')->row();

        return $row ? $row->setting_value : $default;
    }

    /**
     * Persists a single module setting and records an audit entry when the value changes.
     */
    public function save_setting($key, $value, $group = 'general', $staff_id = null)
    {
        $table = db_prefix() . 'pr_settings';
        $row = $this->db->where('setting_key', $key)->get($table)->row();
        $old_value = $row ? (string) $row->setting_value : null;
        $new_value = (string) $value;

        if ($row) {
            $this->db->where('setting_key', $key)
                ->update($table, ['setting_value' => $value, 'setting_group' => $group]);
        } else {
            $this->db->insert($table, [
                'setting_key' => $key,
                'setting_value' => $value,
                'setting_group' => $group,
            ]);
        }

        if ($staff_id !== null && $old_value !== $new_value) {
            $this->log_setting_change($key, $old_value, $new_value, $group, (int) $staff_id);
        }

        return true;
    }

    /**
     * Returns recent settings audit rows with the actor's display name.
     */
    public function get_settings_audit($limit = 100)
    {
        $table = db_prefix() . 'pr_settings_audit';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('a.*, CONCAT(s.firstname, " ", s.lastname) AS actor_name', false)
            ->from($table . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.changed_by', 'left')
            ->order_by('a.created_at', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_object();
    }

    /**
     * Loads workflow routing conditions shown in the settings UI.
     */
    public function get_workflow_conditions()
    {
        $table = db_prefix() . 'pr_workflow_conditions';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get($table)
            ->result_object();
    }

    /**
     * Replaces workflow routing conditions from the settings form submission.
     */
    public function save_workflow_conditions(array $conditions, $staff_id)
    {
        $table = db_prefix() . 'pr_workflow_conditions';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->empty_table($table);
        $sort_order = 10;

        foreach ($conditions as $condition) {
            $label = trim((string) ($condition['condition_label'] ?? ''));
            $next_step_code = trim((string) ($condition['next_step_code'] ?? ''));
            if ($label === '' || $next_step_code === '') {
                continue;
            }

            $payload = [
                'condition_label' => $label,
                'method_code' => trim((string) ($condition['method_code'] ?? 'svp')),
                'fund_source_code' => trim((string) ($condition['fund_source_code'] ?? '')),
                'min_abc' => (float) ($condition['min_abc'] ?? 0),
                'max_abc' => ($condition['max_abc'] ?? '') !== '' ? (float) $condition['max_abc'] : null,
                'mode_code' => trim((string) ($condition['mode_code'] ?? '')),
                'is_eprocess' => !empty($condition['is_eprocess']) ? 1 : 0,
                'next_step_code' => $next_step_code,
                'condition_json' => !empty($condition['condition_json']) ? trim((string) $condition['condition_json']) : null,
                'sort_order' => (int) ($condition['sort_order'] ?? $sort_order),
                'is_active' => !isset($condition['is_active']) || !empty($condition['is_active']) ? 1 : 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $this->db->insert($table, $payload);
            $sort_order += 10;
        }

        $this->log_setting_change('workflow_conditions', null, 'replaced', 'workflow', (int) $staff_id, ['count' => count($conditions)]);
        return true;
    }

    /**
     * Loads configured RFQ document types for the settings UI.
     */
    public function get_rfq_types()
    {
        $table = db_prefix() . 'pr_rfq_types';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->order_by('sort_order', 'ASC')
            ->order_by('rfq_type_name', 'ASC')
            ->get($table)
            ->result_object();
    }

    /**
     * Replaces RFQ type definitions from the settings form submission.
     */
    public function save_rfq_types(array $types, $staff_id)
    {
        $table = db_prefix() . 'pr_rfq_types';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->empty_table($table);
        $sort_order = 10;
        foreach ($types as $type) {
            $name = trim((string) ($type['rfq_type_name'] ?? ''));
            if ($name === '') {
                continue;
            }

            $this->db->insert($table, [
                'rfq_type_name' => $name,
                'description' => trim((string) ($type['description'] ?? '')),
                'print_view' => trim((string) ($type['print_view'] ?? '')),
                'is_active' => !isset($type['is_active']) || !empty($type['is_active']) ? 1 : 0,
                'sort_order' => (int) ($type['sort_order'] ?? $sort_order),
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $sort_order += 10;
        }

        $this->log_setting_change('rfq_types', null, 'replaced', 'workflow', (int) $staff_id, ['count' => count($types)]);
        return true;
    }

    /**
     * Loads signatory delegation records with delegate and creator names.
     */
    public function get_signatory_delegations()
    {
        $table = db_prefix() . 'pr_signatory_delegations';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('d.*, CONCAT(s.firstname, " ", s.lastname) AS delegate_name, CONCAT(c.firstname, " ", c.lastname) AS created_by_name', false)
            ->from($table . ' d')
            ->join(db_prefix() . 'staff s', 's.staffid = d.user_id', 'left')
            ->join(db_prefix() . 'staff c', 'c.staffid = d.created_by', 'left')
            ->order_by('d.valid_until', 'DESC')
            ->order_by('d.role_from', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Replaces signatory delegation rows from the settings form submission.
     */
    public function save_signatory_delegations(array $delegations, $staff_id)
    {
        $table = db_prefix() . 'pr_signatory_delegations';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->empty_table($table);
        foreach ($delegations as $delegation) {
            $role_from = trim((string) ($delegation['role_from'] ?? ''));
            $user_id = (int) ($delegation['user_id'] ?? 0);
            if ($role_from === '' || $user_id <= 0) {
                continue;
            }

            $this->db->insert($table, [
                'role_from' => $role_from,
                'role_to' => trim((string) ($delegation['role_to'] ?? 'delegate')),
                'user_id' => $user_id,
                'condition_json' => !empty($delegation['condition_json']) ? trim((string) $delegation['condition_json']) : null,
                'valid_from' => !empty($delegation['valid_from']) ? $delegation['valid_from'] : null,
                'valid_until' => !empty($delegation['valid_until']) ? $delegation['valid_until'] : null,
                'created_by' => (int) $staff_id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $this->log_setting_change('signatory_delegations', null, 'replaced', 'workflow', (int) $staff_id, ['count' => count($delegations)]);
        return true;
    }

    /**
     * Loads printable document type configuration rows for the settings UI.
     */
    public function get_document_type_configs()
    {
        $table = db_prefix() . 'pr_document_type_config';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->order_by('sort_order', 'ASC')
            ->order_by('document_type', 'ASC')
            ->get($table)
            ->result_object();
    }

    /**
     * Loads printable access rules with resolved user names.
     */
    public function get_print_access_entries()
    {
        $table = db_prefix() . 'pr_print_access';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('p.*, CONCAT(s.firstname, " ", s.lastname) AS user_name', false)
            ->from($table . ' p')
            ->join(db_prefix() . 'staff s', 's.staffid = p.user_id', 'left')
            ->order_by('p.document_type', 'ASC')
            ->order_by('p.role_code', 'ASC')
            ->order_by('p.user_id', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Replaces printable document type configuration rows from the settings UI.
     */
    public function save_document_type_configs(array $configs, $staff_id)
    {
        $table = db_prefix() . 'pr_document_type_config';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->empty_table($table);
        $sort_order = 10;
        foreach ($configs as $config) {
            $document_type = trim((string) ($config['document_type'] ?? ''));
            if ($document_type === '') {
                continue;
            }

            $this->db->insert($table, [
                'document_type' => $document_type,
                'label' => trim((string) ($config['label'] ?? $this->get_document_type_label($document_type))),
                'is_printable' => !isset($config['is_printable']) || !empty($config['is_printable']) ? 1 : 0,
                'sort_order' => (int) ($config['sort_order'] ?? $sort_order),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $sort_order += 10;
        }

        $this->log_setting_change('document_type_config', null, 'replaced', 'workflow', (int) $staff_id, ['count' => count($configs)]);
        return true;
    }

    /**
     * Replaces printable access rules from the settings UI.
     */
    public function save_print_access_entries(array $entries, $staff_id)
    {
        $table = db_prefix() . 'pr_print_access';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->empty_table($table);
        foreach ($entries as $entry) {
            $document_type = trim((string) ($entry['document_type'] ?? ''));
            $role_code = trim((string) ($entry['role_code'] ?? ''));
            $user_id = (int) ($entry['user_id'] ?? 0);

            if ($document_type === '' || ($role_code === '' && $user_id <= 0)) {
                continue;
            }

            $this->db->insert($table, [
                'document_type' => $document_type,
                'role_code' => $role_code !== '' ? $role_code : null,
                'user_id' => $user_id > 0 ? $user_id : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $this->log_setting_change('print_access', null, 'replaced', 'workflow', (int) $staff_id, ['count' => count($entries)]);
        return true;
    }

    /**
     * Loads configured procurement methods for admin screens and workflow reference lookups.
     */
    public function get_procurement_method_configs()
    {
        return $this->db->order_by('sort_order', 'ASC')
            ->get(db_prefix() . 'pr_procurement_methods')
            ->result_array();
    }

    /**
     * Loads a single procurement method definition by its configured code.
     */
    public function get_procurement_method($code)
    {
        return $this->db->where('code', $code)
            ->get(db_prefix() . 'pr_procurement_methods')
            ->row_array();
    }

    /**
     * Builds the configured stage sequence per procurement method for routing and diagnostics screens.
     */
    public function get_method_stage_map($method_code = null)
    {
        if ($method_code) {
            $this->db->where('method_code', $method_code);
        }

        $rows = $this->db->order_by('method_code', 'ASC')
            ->order_by('stage_order', 'ASC')
            ->get(db_prefix() . 'pr_method_stages')
            ->result_array();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['method_code']][] = $row;
        }

        return $method_code ? ($grouped[$method_code] ?? []) : $grouped;
    }

    /**
     * Builds printable and stage-document rules grouped by procurement method code.
     */
    public function get_method_document_rules($method_code = null)
    {
        if ($method_code) {
            $this->db->where('method_code', $method_code);
        }

        $rows = $this->db->order_by('method_code', 'ASC')
            ->order_by('sort_order', 'ASC')
            ->get(db_prefix() . 'pr_method_document_rules')
            ->result_array();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['method_code']][] = $row;
        }

        return $method_code ? ($grouped[$method_code] ?? []) : $grouped;
    }

    /**
     * Persists procurement-method settings and workflow thresholds from the admin maintenance screen.
     */
    public function save_procurement_method_configs(array $methods, array $settings = [])
    {
        foreach ($methods as $method) {
            if (empty($method['code'])) {
                continue;
            }

            $update = [
                'name' => isset($method['name']) ? trim($method['name']) : '',
                'description' => isset($method['description']) ? trim($method['description']) : '',
                'sort_order' => isset($method['sort_order']) ? (int) $method['sort_order'] : 0,
                'is_active' => !empty($method['is_active']) ? 1 : 0,
                'reimbursement_threshold' => isset($method['reimbursement_threshold']) ? (float) $method['reimbursement_threshold'] : 0,
                'rfq_threshold' => isset($method['rfq_threshold']) ? (float) $method['rfq_threshold'] : 0,
                'philgeps_threshold' => isset($method['philgeps_threshold']) ? (float) $method['philgeps_threshold'] : 0,
                'accounting_threshold' => isset($method['accounting_threshold']) ? (float) $method['accounting_threshold'] : 0,
                'vp_admin_threshold' => isset($method['vp_admin_threshold']) ? (float) $method['vp_admin_threshold'] : 0,
                'award_threshold' => isset($method['award_threshold']) ? (float) $method['award_threshold'] : 0,
                'require_rfq' => !empty($method['require_rfq']) ? 1 : 0,
                'require_abstract' => !empty($method['require_abstract']) ? 1 : 0,
                'require_po' => !empty($method['require_po']) ? 1 : 0,
                'require_philgeps' => !empty($method['require_philgeps']) ? 1 : 0,
                'require_vendor_quotation' => !empty($method['require_vendor_quotation']) ? 1 : 0,
                'require_notice_of_award' => !empty($method['require_notice_of_award']) ? 1 : 0,
                'require_end_user_final_sign' => !empty($method['require_end_user_final_sign']) ? 1 : 0,
                'require_chief_procurement_sign' => !empty($method['require_chief_procurement_sign']) ? 1 : 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $this->db->where('code', $method['code'])
                ->update(db_prefix() . 'pr_procurement_methods', $update);
        }

        foreach ($settings as $key => $value) {
            $this->save_setting($key, $value, 'workflow');
        }

        return true;
    }

    /**
     * Loads active RFQ signatory presets for the settings and RFQ preparation screens.
     */
    public function get_rfq_signatory_presets()
    {
        return $this->db->where('is_active', 1)
            ->order_by('preset_name', 'ASC')
            ->get(db_prefix() . 'pr_rfq_signatory_presets')
            ->result_object();
    }

    /**
     * Loads active abstract signatory presets for admin maintenance and document setup.
     */
    public function get_abstract_signatory_presets()
    {
        return $this->db->where('is_active', 1)
            ->order_by('preset_name', 'ASC')
            ->get(db_prefix() . 'pr_abstract_signatory_presets')
            ->result_object();
    }

    protected function log_setting_change($setting_key, $old_value, $new_value, $group, $staff_id, $meta = null)
    {
        $table = db_prefix() . 'pr_settings_audit';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->insert($table, [
            'setting_key' => $setting_key,
            'old_value' => $old_value,
            'new_value' => $new_value,
            'setting_group' => $group,
            'changed_by' => (int) $staff_id,
            'meta_json' => $meta ? json_encode($meta) : null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    protected function get_document_type_label($document_type)
    {
        $labels = [
            'rfq' => 'Request for Quotation',
            'abstract' => 'Abstract of Quotations',
            'po' => 'Purchase Order',
            'ors' => 'Obligation Request and Status',
            'bur' => 'Budget Utilization Request',
            'dv' => 'Disbursement Voucher',
            'iar' => 'Inspection and Acceptance Report',
            'ris' => 'Requisition and Issue Slip',
            'ppmp' => 'Project Procurement Management Plan',
            'app' => 'Annual Procurement Plan',
        ];

        return $labels[(string) $document_type] ?? strtoupper((string) $document_type);
    }

    // ─── Signatory preset helpers ─────────────────────────────────

    public function get_rfq_signatory_preset($preset_id)
    {
        return $this->db->where('id', (int) $preset_id)
            ->get(db_prefix() . 'pr_rfq_signatory_presets')
            ->row_object();
    }

    public function get_abstract_signatory_preset($preset_id)
    {
        return $this->db->where('id', (int) $preset_id)
            ->get(db_prefix() . 'pr_abstract_signatory_presets')
            ->row_object();
    }

    public function get_default_rfq_type()
    {
        $types = $this->get_rfq_types();
        return !empty($types) ? $types[0] : null;
    }
}
