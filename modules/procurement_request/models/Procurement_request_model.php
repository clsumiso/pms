<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Procurement_request_model extends CI_Model
{
    protected $pr_global_activity_prefix = 'PR';
    protected $runtime_pr_workflow_steps_cache = [];
    protected $runtime_pr_workflow_routes_cache = [];
    protected $runtime_pr_current_workflow_step_cache = [];
    protected $runtime_pr_ensure_steps_cache = [];
    protected $runtime_pr_attention_state_cache = [];
    protected $runtime_requestor_hierarchy_context_cache = [];
    protected $runtime_twg_staff_options_cache = [];
    protected $runtime_twg_eligibility_cache = [];
    protected $pr_activity_domain_model;
    protected $pr_schema_domain_model;
    protected $pr_vendor_domain_model;
    protected $pr_settings_domain_model;
    protected $pr_request_domain_model;
    protected $pr_workflow_domain_model;
    protected $pr_rfq_domain_model;
    protected $pr_document_domain_model;
    protected $pr_view_read_domain_model;
    protected $pr_hierarchy_domain_model;
    protected $pr_end_user_delegate_domain_model;
    protected $pr_file_domain_model;
    protected $pr_access_domain_model;
    protected $pr_legacy_domain_model;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement/procurement_model', 'procurement_model');
        $this->get_pr_schema_domain_model()->bootstrap_runtime_schema();
    }

    protected function clear_pr_runtime_cache($pr_id)
    {
        $pr_id = (int) $pr_id;
        unset($this->runtime_pr_workflow_steps_cache[$pr_id]);
        unset($this->runtime_pr_workflow_routes_cache[$pr_id]);
        unset($this->runtime_pr_current_workflow_step_cache[$pr_id]);
        unset($this->runtime_pr_attention_state_cache[$pr_id]);
        unset($this->runtime_twg_eligibility_cache[$pr_id]);

        foreach (array_keys($this->runtime_pr_ensure_steps_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_pr_ensure_steps_cache[$cache_key]);
            }
        }

        if ($this->pr_activity_domain_model) {
            $this->pr_activity_domain_model->clear_runtime_cache($pr_id);
        }
        if ($this->pr_workflow_domain_model) {
            $this->pr_workflow_domain_model->clear_runtime_cache($pr_id);
        }
        if ($this->pr_rfq_domain_model) {
            $this->pr_rfq_domain_model->clear_runtime_cache($pr_id);
        }
        if ($this->pr_view_read_domain_model) {
            $this->pr_view_read_domain_model->clear_runtime_cache($pr_id);
        }
    }

    protected function get_pr_activity_domain_model()
    {
        if (!$this->pr_activity_domain_model) {
            $this->load->model('procurement_request/Pr_activity_model', 'pr_activity_domain_model');
            $this->pr_activity_domain_model = get_instance()->pr_activity_domain_model;
            if ($this->pr_activity_domain_model) {
                $this->pr_activity_domain_model->set_facade($this);
            }
        }

        return $this->pr_activity_domain_model;
    }

    protected function get_pr_schema_domain_model()
    {
        if (!$this->pr_schema_domain_model) {
            $this->load->model('procurement_request/Pr_schema_model', 'pr_schema_domain_model');
            $this->pr_schema_domain_model = get_instance()->pr_schema_domain_model;
            if ($this->pr_schema_domain_model) {
                $this->pr_schema_domain_model->set_facade($this);
            }
        }

        return $this->pr_schema_domain_model;
    }

    protected function get_pr_vendor_domain_model()
    {
        if (!$this->pr_vendor_domain_model) {
            $this->load->model('procurement_request/Pr_vendor_model', 'pr_vendor_domain_model');
            $this->pr_vendor_domain_model = get_instance()->pr_vendor_domain_model;
        }

        return $this->pr_vendor_domain_model;
    }

    protected function get_pr_settings_domain_model()
    {
        if (!$this->pr_settings_domain_model) {
            $this->load->model('procurement_request/Pr_settings_model', 'pr_settings_domain_model');
            $this->pr_settings_domain_model = get_instance()->pr_settings_domain_model;
        }

        return $this->pr_settings_domain_model;
    }

    protected function get_pr_request_domain_model()
    {
        if (!$this->pr_request_domain_model) {
            $this->load->model('procurement_request/Pr_request_model', 'pr_request_domain_model');
            $this->pr_request_domain_model = get_instance()->pr_request_domain_model;
            if ($this->pr_request_domain_model) {
                $this->pr_request_domain_model->set_facade($this);
            }
        }

        return $this->pr_request_domain_model;
    }

    protected function get_pr_workflow_domain_model()
    {
        if (!$this->pr_workflow_domain_model) {
            $this->load->model('procurement_request/Pr_workflow_model', 'pr_workflow_domain_model');
            $this->pr_workflow_domain_model = get_instance()->pr_workflow_domain_model;
            if ($this->pr_workflow_domain_model) {
                $this->pr_workflow_domain_model->set_facade($this);
            }
        }

        return $this->pr_workflow_domain_model;
    }

    protected function get_pr_rfq_domain_model()
    {
        if (!$this->pr_rfq_domain_model) {
            $this->load->model('procurement_request/Pr_rfq_model', 'pr_rfq_domain_model');
            $this->pr_rfq_domain_model = get_instance()->pr_rfq_domain_model;
            if ($this->pr_rfq_domain_model) {
                $this->pr_rfq_domain_model->set_facade($this);
            }
        }

        return $this->pr_rfq_domain_model;
    }

    protected function get_pr_document_domain_model()
    {
        if (!$this->pr_document_domain_model) {
            $this->load->model('procurement_request/Pr_document_model', 'pr_document_domain_model');
            $this->pr_document_domain_model = get_instance()->pr_document_domain_model;
            if ($this->pr_document_domain_model) {
                $this->pr_document_domain_model->set_facade($this);
            }
        }

        return $this->pr_document_domain_model;
    }

    protected function get_pr_view_read_domain_model()
    {
        if (!$this->pr_view_read_domain_model) {
            $this->load->model('procurement_request/Pr_view_read_model', 'pr_view_read_domain_model');
            $this->pr_view_read_domain_model = get_instance()->pr_view_read_domain_model;
            if ($this->pr_view_read_domain_model) {
                $this->pr_view_read_domain_model->set_facade($this);
            }
        }

        return $this->pr_view_read_domain_model;
    }

    protected function get_pr_hierarchy_domain_model()
    {
        if (!$this->pr_hierarchy_domain_model) {
            $this->load->model('procurement_request/Pr_hierarchy_model', 'pr_hierarchy_domain_model');
            $this->pr_hierarchy_domain_model = get_instance()->pr_hierarchy_domain_model;
            if ($this->pr_hierarchy_domain_model) {
                $this->pr_hierarchy_domain_model->set_facade($this);
            }
        }

        return $this->pr_hierarchy_domain_model;
    }

    protected function get_pr_end_user_delegate_domain_model()
    {
        if (!$this->pr_end_user_delegate_domain_model) {
            $this->load->model('procurement_request/Pr_end_user_delegate_model', 'pr_end_user_delegate_domain_model');
            $this->pr_end_user_delegate_domain_model = get_instance()->pr_end_user_delegate_domain_model;
            if ($this->pr_end_user_delegate_domain_model) {
                $this->pr_end_user_delegate_domain_model->set_facade($this);
            }
        }

        return $this->pr_end_user_delegate_domain_model;
    }

    protected function get_pr_file_domain_model()
    {
        if (!$this->pr_file_domain_model) {
            $this->load->model('procurement_request/Pr_file_model', 'pr_file_domain_model');
            $this->pr_file_domain_model = get_instance()->pr_file_domain_model;
            if ($this->pr_file_domain_model) {
                $this->pr_file_domain_model->set_facade($this);
            }
        }

        return $this->pr_file_domain_model;
    }

    protected function get_pr_access_domain_model()
    {
        if (!$this->pr_access_domain_model) {
            $this->load->model('procurement_request/Pr_access_model', 'pr_access_domain_model');
            $this->pr_access_domain_model = get_instance()->pr_access_domain_model;
            if ($this->pr_access_domain_model) {
                $this->pr_access_domain_model->set_facade($this);
            }
        }

        return $this->pr_access_domain_model;
    }

    protected function get_pr_legacy_domain_model()
    {
        if (!$this->pr_legacy_domain_model) {
            $this->load->model('procurement_request/Pr_legacy_model', 'pr_legacy_domain_model');
            $this->pr_legacy_domain_model = get_instance()->pr_legacy_domain_model;
            if ($this->pr_legacy_domain_model) {
                $this->pr_legacy_domain_model->set_facade($this);
            }
        }

        return $this->pr_legacy_domain_model;
    }

    public function workflow_bridge_clear_runtime_cache($pr_id)
    {
        $this->clear_pr_runtime_cache($pr_id);
    }

    public function workflow_bridge_sync_attention_notifications($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        $this->sync_pr_stage_attention_notifications($pr_id, $notification_type, $actor_user_id);
    }

    public function get_end_user_delegate_staff_options($exclude_staff_id = 0)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_active_staff_directory($exclude_staff_id);
    }

    public function get_end_user_delegation_for_delegator($delegator_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_latest_request_for_delegator((int) $delegator_staff_id);
    }

    public function get_active_end_user_delegation_for_delegator($delegator_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_active_request_for_delegator((int) $delegator_staff_id);
    }

    public function save_end_user_delegation_request($delegator_staff_id, $delegate_staff_id, $valid_from, $valid_until, $actor_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->save_request((int) $delegator_staff_id, (int) $delegate_staff_id, $valid_from, $valid_until, (int) $actor_staff_id);
    }

    public function revoke_end_user_delegation_request($request_id, $actor_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->revoke_request((int) $request_id, (int) $actor_staff_id);
    }

    public function respond_to_end_user_delegation_request($request_id, $delegate_staff_id, $decision)
    {
        return $this->get_pr_end_user_delegate_domain_model()->respond_to_request((int) $request_id, (int) $delegate_staff_id, (string) $decision);
    }

    public function get_end_user_delegation_notice($delegate_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_incoming_notice_for_delegate((int) $delegate_staff_id);
    }

    public function get_end_user_delegator_ids_for_delegate($delegate_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_active_delegator_ids_for_delegate((int) $delegate_staff_id);
    }

    public function get_active_end_user_delegation_for_pair($delegate_staff_id, $delegator_staff_id)
    {
        return $this->get_pr_end_user_delegate_domain_model()->get_active_request_for_delegate_and_delegator((int) $delegate_staff_id, (int) $delegator_staff_id);
    }

    public function workflow_bridge_normalize_stage(array $stage, $pr = null)
    {
        return $this->normalize_stage_for_pr($stage, $pr);
    }

    public function workflow_bridge_get_default_staff_ids_for_assigned_role($assigned_role, $department_id = null, $pr = null)
    {
        return $this->get_default_staff_ids_for_assigned_role($assigned_role, $department_id, $pr);
    }

    public function workflow_bridge_is_staff_assigned_to_workflow_step($step_id, $staff_id)
    {
        return $this->is_staff_assigned_to_workflow_step($step_id, $staff_id);
    }

    public function rfq_bridge_get_requestor_hierarchy_context($staff_id)
    {
        return $this->get_requestor_hierarchy_context($staff_id);
    }

    public function rfq_bridge_find_hierarchy_staff_ids_by_role_codes(array $role_codes, array $filters = [])
    {
        return $this->find_hierarchy_staff_ids_by_role_codes($role_codes, $filters);
    }

    public function rfq_bridge_upsert_vendor_product_offer($vendor_id, $product_name, $unit_price, $offered_at)
    {
        return $this->upsert_vendor_product_offer($vendor_id, $product_name, $unit_price, $offered_at);
    }

    public function rfq_bridge_generate_document_number($document_type, $pr_id)
    {
        return $this->generate_document_number($document_type, $pr_id);
    }

    public function rfq_bridge_get_rfq_signatory_preset($preset_id)
    {
        return $this->get_rfq_signatory_preset($preset_id);
    }

    public function rfq_bridge_build_signatory_snapshot_json($preset_json, $department_id)
    {
        return $this->build_signatory_snapshot_json($preset_json, $department_id);
    }

    public function rfq_bridge_get_pr_workflow_snapshot($pr_id)
    {
        return $this->get_pr_workflow_snapshot($pr_id);
    }

    public function rfq_bridge_resolve_document_signatories($document_type, $pr, array $snapshot, array $history)
    {
        return $this->resolve_document_signatories($document_type, $pr, $snapshot, $history);
    }

    public function rfq_bridge_encode_signatory_snapshot(array $signatories)
    {
        return $this->encode_signatory_snapshot($signatories);
    }

    public function document_bridge_mark_step_as_completed($pr_id, $step_code, $staff_id, $action = 'approved', $remarks = '')
    {
        return $this->mark_step_as_completed($pr_id, $step_code, $staff_id, $action, $remarks);
    }

    public function document_bridge_activate_next_pending_step($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        return $this->activate_next_pending_step($pr_id, $notification_type, $actor_user_id);
    }

    public function document_bridge_get_document_type_label($document_type)
    {
        return $this->get_document_type_label($document_type);
    }

    public function document_bridge_get_document_type_config($document_type)
    {
        return $this->get_document_type_config($document_type);
    }

    public function document_bridge_get_default_rfq_type()
    {
        return $this->get_default_rfq_type();
    }

    public function document_bridge_build_existing_rfq_recipient_rows($rfq_id)
    {
        return $this->build_existing_rfq_recipient_rows($rfq_id);
    }

    public function document_bridge_build_financial_printable_stub($pr, $document_type)
    {
        return $this->build_financial_printable_stub($pr, $document_type);
    }

    public function document_bridge_build_inventory_printable_stub($pr, $document_type)
    {
        return $this->build_inventory_printable_stub($pr, $document_type);
    }

    public function document_bridge_build_financial_item_rows($pr)
    {
        return $this->build_financial_item_rows($pr);
    }

    public function document_bridge_build_inventory_item_rows($pr)
    {
        return $this->build_inventory_item_rows($pr);
    }

    public function document_bridge_is_step21_philgeps_document($document)
    {
        return $this->is_step21_philgeps_document($document);
    }

    public function hierarchy_bridge_refresh_all_incomplete_pr_route_assignments()
    {
        $this->refresh_all_incomplete_pr_route_assignments();
    }

    public function hierarchy_bridge_map_role_code_from_stage_role($assigned_role)
    {
        return $this->map_role_code_from_stage_role($assigned_role);
    }

    public function hierarchy_bridge_resolve_role_staff_context($role_code, $department_id = null, array $options = [])
    {
        return $this->resolve_role_staff_context($role_code, $department_id, $options);
    }

    public function hierarchy_bridge_get_staff_profile($staff_id)
    {
        return $this->get_staff_profile($staff_id);
    }

    public function hierarchy_bridge_get_hierarchy_context_for_department($department_id)
    {
        return $this->get_hierarchy_context_for_department($department_id);
    }

    public function file_bridge_is_staff_assigned_to_pr_workflow($pr_id, $staff_id)
    {
        return $this->is_staff_assigned_to_pr_workflow($pr_id, $staff_id);
    }

    public function file_bridge_get_role_label($role_code)
    {
        return $this->get_role_label($role_code);
    }

    protected function ensure_table_index($table, $index_name, array $columns, $unique = false)
    {
        if (!$this->db->table_exists($table) || empty($columns)) {
            return false;
        }

        $existing = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = " . $this->db->escape($index_name))->result();
        if (!empty($existing)) {
            return true;
        }

        $escaped_columns = array_map(function ($column) {
            return '`' . str_replace('`', '', (string) $column) . '`';
        }, $columns);

        $sql = sprintf(
            'ALTER TABLE `%s` ADD %s `%s` (%s)',
            $table,
            $unique ? 'UNIQUE INDEX' : 'INDEX',
            str_replace('`', '', (string) $index_name),
            implode(', ', $escaped_columns)
        );

        $this->db->query($sql);
        return true;
    }

    protected function ensure_performance_indexes()
    {
        return $this->get_pr_schema_domain_model()->ensure_performance_indexes();
    }

    protected function get_rfq_processor_threshold()
    {
        $fallback = defined('PR_ABC_PHILGEPS') ? (float) PR_ABC_PHILGEPS : 200000;
        return (float) $this->get_setting('pr_abc_philgeps', $fallback);
    }

    protected function get_dynamic_rfq_stage_codes()
    {
        return [
            'rfq_creation',
            'philgeps_posting',
            'rfq_serving',
            'canvass',
            'supplier_consultation',
            'quotation_opening',
            'abstract_preparation',
        ];
    }

    protected function is_dynamic_rfq_stage_code($stage_code)
    {
        return in_array((string) $stage_code, $this->get_dynamic_rfq_stage_codes(), true);
    }

    protected function get_rfq_processing_role($pr = null)
    {
        if (empty($pr)) {
            return 'procurement_buyer';
        }

        $abc_amount = (float) ($pr->abc_amount ?? 0);
        return $abc_amount >= $this->get_rfq_processor_threshold()
            ? 'bac_secretariat'
            : 'procurement_buyer';
    }

    public function get_rfq_processing_role_code($pr = null)
    {
        return $this->get_rfq_processing_role($pr);
    }

    public function get_rfq_processing_role_label($pr = null)
    {
        return 'Buyers Clerk';
    }

    protected function get_rfq_processing_stage_name($stage_code, $role_code, $fallback_name = '')
    {
        $role_label = 'Buyers Clerk';
        $names = [
            'rfq_creation' => 'RFQ Creation',
            'philgeps_posting' => 'PhilGEPS Posting',
            'rfq_serving' => 'RFQ Serving to Vendors',
            'canvass' => $role_label . ' Canvass',
            'supplier_consultation' => 'Supplier / Contractor Consultation',
            'quotation_opening' => 'Opening of Quotations',
            'abstract_preparation' => 'Abstract of Quotations',
        ];

        return $names[(string) $stage_code] ?? $fallback_name;
    }

    protected function normalize_stage_for_pr(array $stage, $pr = null)
    {
        if (empty($pr) || !$this->is_dynamic_rfq_stage_code($stage['stage_code'] ?? '')) {
            return $stage;
        }

        $normalized_role = $this->get_rfq_processing_role($pr);
        $stage['assigned_role'] = $normalized_role;
        $stage['stage_name'] = $this->get_rfq_processing_stage_name(
            $stage['stage_code'] ?? '',
            $normalized_role,
            (string) ($stage['stage_name'] ?? '')
        );

        return $stage;
    }

    protected function get_pr_attention_table()
    {
        return db_prefix() . 'pr_attention_states';
    }

    protected function get_pr_queue_open_state_table()
    {
        return db_prefix() . 'pr_queue_open_states';
    }

    protected function get_process_queue_open_state_row($staff_id, $queue_key)
    {
        return $this->db->where('staff_id', (int) $staff_id)
            ->where('queue_key', (string) $queue_key)
            ->get($this->get_pr_queue_open_state_table())
            ->row();
    }

    protected function save_process_queue_open_state($staff_id, $queue_key, $fingerprint, $count)
    {
        $table = $this->get_pr_queue_open_state_table();
        $payload = [
            'staff_id' => (int) $staff_id,
            'queue_key' => (string) $queue_key,
            'last_opened_fingerprint' => (string) $fingerprint,
            'last_opened_count' => (int) $count,
            'last_opened_at' => date('Y-m-d H:i:s'),
        ];

        $existing = $this->get_process_queue_open_state_row((int) $staff_id, (string) $queue_key);
        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($table, $payload);
            return;
        }

        $this->db->insert($table, $payload);
    }

    protected function is_staff_assigned_to_current_step_snapshot(array $snapshot, $staff_id)
    {
        $current = $snapshot['current_workflow_step'] ?? null;
        if (!$current) {
            return false;
        }

        $assigned = array_map('intval', (array) ($current->assigned_user_ids ?? []));
        return in_array((int) $staff_id, $assigned, true);
    }

    protected function can_staff_access_document_action_request($pr, $staff_id, $document_type)
    {
        if (!$pr || (int) $staff_id <= 0) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        if (!empty($pr->can_quick_review)) {
            return true;
        }

        $current_stage = (int) ($pr->current_stage ?? 0);
        $minimum_stage_map = [
            'ors' => defined('PR_STAGE_BUDGET') ? PR_STAGE_BUDGET : 11,
            'bur' => defined('PR_STAGE_BUDGET') ? PR_STAGE_BUDGET : 11,
            'dv'  => defined('PR_STAGE_ACCOUNTING') ? PR_STAGE_ACCOUNTING : 12,
            'iar' => defined('PR_STAGE_DELIVERY') ? PR_STAGE_DELIVERY : 14,
            'ris' => defined('PR_STAGE_DELIVERY') ? PR_STAGE_DELIVERY : 14,
        ];

        $minimum_stage = (int) ($minimum_stage_map[(string) $document_type] ?? 0);
        if ($minimum_stage > 0 && $current_stage >= $minimum_stage) {
            return true;
        }

        return false;
    }

    protected function build_document_action_request_fingerprint($pr, $staff_id, $document_type)
    {
        return [
            'pr_id' => (int) ($pr->id ?? 0),
            'document_type' => (string) $document_type,
            'current_stage' => (int) ($pr->current_stage ?? 0),
            'overall_status' => (string) ($pr->overall_status ?? ''),
            'pr_number' => (string) ($pr->pr_number ?? ''),
            'abc_amount' => (string) ($pr->abc_amount ?? ''),
            'purpose' => (string) ($pr->purpose ?? ''),
            'updated_at' => (string) ($pr->updated_at ?? ''),
            'can_quick_review' => !empty($pr->can_quick_review) ? 1 : 0,
        ];
    }

    protected function build_queue_fingerprint($queue_key, array $rows)
    {
        $normalized = [];
        foreach ($rows as $row) {
            if (is_object($row)) {
                $normalized[] = get_object_vars($row);
            } elseif (is_array($row)) {
                $normalized[] = $row;
            } else {
                $normalized[] = ['value' => (string) $row];
            }
        }

        return sha1(json_encode([
            'queue_key' => (string) $queue_key,
            'rows' => array_values($normalized),
        ]));
    }

    protected function build_process_queue_state($queue_key, array $rows, $can_access)
    {
        $staff_id = (int) get_staff_user_id();
        $count = count($rows);
        $fingerprint = $count > 0 ? $this->build_queue_fingerprint($queue_key, $rows) : sha1($queue_key . ':empty');
        $state = [
            'queue_key' => (string) $queue_key,
            'pending_count' => $count,
            'fingerprint' => $fingerprint,
            'is_new' => false,
            'can_access' => !empty($can_access),
        ];

        if ($staff_id <= 0 || $count <= 0 || empty($can_access)) {
            return $state;
        }

        $row = $this->get_process_queue_open_state_row($staff_id, $queue_key);
        $state['is_new'] = !$row || (string) ($row->last_opened_fingerprint ?? '') !== $fingerprint;

        return $state;
    }

    protected function get_pr_attention_context($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($pr) || $staff_id <= 0 || !$this->can_act_on_pr($pr, $staff_id)) {
            return null;
        }

        $current_step = $this->get_current_workflow_step((int) $pr->id);
        if ($current_step) {
            $assigned_user_ids = array_map('intval', (array) ($current_step->assigned_user_ids ?? []));
            sort($assigned_user_ids);
            $stage_key = 'workflow_step:' . (int) $current_step->id;
            $fingerprint = sha1(json_encode([
                'stage_key' => $stage_key,
                'pr_stage' => (int) ($pr->current_stage ?? 0),
                'step_status' => (string) ($current_step->status ?? ''),
                'assigned_users' => $assigned_user_ids,
                'activated_at' => (string) ($current_step->activated_at ?? ''),
                'updated_at' => (string) ($current_step->updated_at ?? ''),
            ]));

            return [
                'stage_key' => $stage_key,
                'assignment_fingerprint' => $fingerprint,
                'label' => (string) ($current_step->step_label ?? pr_get_stage_label((int) ($pr->current_stage ?? 0))),
                'is_actionable' => true,
            ];
        }

        $stage_key = 'stage:' . (int) ($pr->current_stage ?? 0);
        $fingerprint = sha1(json_encode([
            'stage_key' => $stage_key,
            'pr_stage' => (int) ($pr->current_stage ?? 0),
            'department_id' => (int) ($pr->department_id ?? 0),
            'overall_status' => (string) ($pr->overall_status ?? ''),
        ]));

        return [
            'stage_key' => $stage_key,
            'assignment_fingerprint' => $fingerprint,
            'label' => pr_get_stage_label((int) ($pr->current_stage ?? 0)),
            'is_actionable' => true,
        ];
    }

    protected function get_pr_attention_row($pr_id, $staff_id, array $context)
    {
        return $this->db->where('pr_id', (int) $pr_id)
            ->where('staff_id', (int) $staff_id)
            ->where('stage_key', (string) $context['stage_key'])
            ->where('assignment_fingerprint', (string) $context['assignment_fingerprint'])
            ->get($this->get_pr_attention_table())
            ->row();
    }

    protected function save_pr_attention_row($pr_id, $staff_id, array $context, array $data)
    {
        $table = $this->get_pr_attention_table();
        $payload = array_merge([
            'pr_id' => (int) $pr_id,
            'staff_id' => (int) $staff_id,
            'stage_key' => (string) $context['stage_key'],
            'assignment_fingerprint' => (string) $context['assignment_fingerprint'],
        ], $data);

        $existing = $this->get_pr_attention_row((int) $pr_id, (int) $staff_id, $context);
        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($table, $payload);
            return (int) $existing->id;
        }

        if (!isset($payload['first_seen_at'])) {
            $payload['first_seen_at'] = date('Y-m-d H:i:s');
        }
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    /**
     * Builds the current user's read/unread attention state for the actionable PR stage.
     */
    public function get_pr_attention_state($pr, $staff_id)
    {
        return $this->get_pr_activity_domain_model()->get_pr_attention_state($pr, $staff_id);
    }

    /**
     * Marks the current actionable attention state as read for the given staff member.
     */
    public function mark_pr_attention_read($pr_id, $staff_id)
    {
        return $this->get_pr_activity_domain_model()->mark_pr_attention_read($pr_id, $staff_id);
    }

    /**
     * Toggles a user's manual unread marker for the PR's current actionable step.
     */
    public function set_pr_attention_unread($pr_id, $staff_id, $is_unread = true)
    {
        return $this->get_pr_activity_domain_model()->set_pr_attention_unread($pr_id, $staff_id, $is_unread);
    }

    /**
     * Counts actionable pending requests that are still unread for the staff member.
     */
    public function get_pr_unread_pending_count($staff_id)
    {
        return $this->get_pr_activity_domain_model()->get_pr_unread_pending_count($staff_id);
    }

    /**
     * One-time PR creation notice for procurement-office handlers when a PR is created from PPMP.
     */
    public function notify_procurement_creation_recipients($pr_id, $actor_user_id = 0)
    {
        $this->get_pr_activity_domain_model()->notify_procurement_creation_recipients($pr_id, $actor_user_id);
    }

    // ═══════════════════════════════════════════════════════════════
    //  APPROVED PPMP HELPERS (reads from procurement module tables)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get all approved PPMPs that have no PR yet (for the create form dropdown / list)
     */
    public function get_approved_ppmps($staff_id = null)
    {
        return $this->get_pr_request_domain_model()->get_approved_ppmps($staff_id);
    }

    /**
     * Returns the latest non-rejected PR linked to the given PPMP.
     */
    public function get_active_request_by_ppmp($ppmp_id)
    {
        return $this->get_pr_request_domain_model()->get_active_request_by_ppmp($ppmp_id);
    }

    /**
     * Get a single approved PPMP with all joined data
     */
    public function get_ppmp($ppmp_id)
    {
        return $this->get_pr_request_domain_model()->get_ppmp($ppmp_id);
    }

    /**
     * Get all items (supplemental + common) for a PPMP
     */
    public function get_ppmp_items($ppmp_id, $exclude_pr_id = null)
    {
        return $this->get_pr_request_domain_model()->get_ppmp_items($ppmp_id, $exclude_pr_id);
    }

    /**
     * Checks whether a PPMP still has at least one item with available quantity.
     */
    public function has_ppmp_remaining_items($ppmp_id, $exclude_pr_id = null)
    {
        return $this->get_pr_request_domain_model()->has_ppmp_remaining_items($ppmp_id, $exclude_pr_id);
    }

    /**
     * Aggregates requested quantities per PPMP item across active PRs.
     */
    public function get_ppmp_item_balance_map($ppmp_id, $exclude_pr_id = null)
    {
        return $this->get_pr_request_domain_model()->get_ppmp_item_balance_map($ppmp_id, $exclude_pr_id);
    }

    /**
     * Validates requested PPMP item quantities against the remaining available balances.
     */
    public function validate_ppmp_item_request($ppmp_id, array $items, $exclude_pr_id = null)
    {
        return $this->get_pr_request_domain_model()->validate_ppmp_item_request($ppmp_id, $items, $exclude_pr_id);
    }

    // ═══════════════════════════════════════════════════════════════
    //  PURCHASE REQUEST CRUD
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get purchase requests with optional filters
     */
    public function get_requests($filters = [])
    {
        return $this->get_pr_request_domain_model()->get_requests($filters);
    }

    /**
     * Returns the staff IDs that share the current user's active office visibility scope.
     * This is used by dashboard counters and "all records" lists to keep non-admin views office-limited.
     */
    public function get_request_visibility_scope_staff_ids($staff_id)
    {
        return $this->get_pr_request_domain_model()->get_request_visibility_scope_staff_ids($staff_id);
    }

    /**
     * Lightweight wrapper used by sidebar badges for the current staff member's own PR count.
     */
    public function count_owned_requests($staff_id)
    {
        return $this->get_pr_request_domain_model()->count_owned_requests($staff_id);
    }

    /**
     * Sorts an in-memory PR collection for list-page controls.
     */
    public function sort_requests_collection(array $requests, $sort_by = 'created_desc')
    {
        return $this->get_pr_request_domain_model()->sort_requests_collection($requests, $sort_by);
    }

    public function decorate_requests_for_list(array $requests, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($requests)) {
            return $requests;
        }

        $pr_ids = array_values(array_unique(array_filter(array_map(function ($request) {
            return (int) ($request->id ?? 0);
        }, $requests))));

        if (empty($pr_ids)) {
            return $requests;
        }

        $current_step_by_pr = [];
        $assignment_map = [];
        $step_rows = $this->db->select('id, pr_id, step_code, step_label, step_number, status, activated_at, updated_at')
            ->from(db_prefix() . 'pr_workflow_steps')
            ->where_in('pr_id', $pr_ids)
            ->where_in('status', ['current', 'pending', 'in_progress', 'returned'])
            ->order_by('pr_id', 'ASC')
            ->order_by('step_number', 'ASC')
            ->get()
            ->result_object();

        $step_ids = [];
        $step_rows_by_pr = [];
        foreach ($step_rows as $step_row) {
            $pr_id = (int) ($step_row->pr_id ?? 0);
            if (!isset($current_step_by_pr[$pr_id]) || (string) ($current_step_by_pr[$pr_id]->status ?? '') !== 'current') {
                $current_step_by_pr[$pr_id] = $step_row;
            }
            if (!isset($step_rows_by_pr[$pr_id])) {
                $step_rows_by_pr[$pr_id] = [];
            }
            $step_rows_by_pr[$pr_id][] = $step_row;
            $step_ids[] = (int) ($step_row->id ?? 0);
        }

        if (!empty($step_ids) && $this->db->table_exists(db_prefix() . 'pr_workflow_step_assignments')) {
            $assignment_rows = $this->db->select('workflow_step_id, staff_id')
                ->from(db_prefix() . 'pr_workflow_step_assignments')
                ->where_in('workflow_step_id', $step_ids)
                ->get()
                ->result_object();

            foreach ($assignment_rows as $assignment_row) {
                $step_id = (int) ($assignment_row->workflow_step_id ?? 0);
                if (!isset($assignment_map[$step_id])) {
                    $assignment_map[$step_id] = [];
                }
                $assignment_map[$step_id][] = (int) ($assignment_row->staff_id ?? 0);
            }
        }

        $rfq_map = [];
        $rfq_ids = [];
        $rfq_rows = $this->db->select('id, pr_id, twg_request_status, twg_review_locked, twg_accepted_by, twg_reopened_to_group')
            ->from(db_prefix() . 'pr_rfqs')
            ->where_in('pr_id', $pr_ids)
            ->get()
            ->result_object();
        foreach ($rfq_rows as $rfq_row) {
            $pr_id = (int) ($rfq_row->pr_id ?? 0);
            $rfq_map[$pr_id] = $rfq_row;
            $rfq_ids[] = (int) ($rfq_row->id ?? 0);
        }

        $twg_assignment_rfq_ids = [];
        if (!empty($rfq_ids) && $this->db->table_exists(db_prefix() . 'pr_rfq_twg_assignments')) {
            $twg_assignment_rows = $this->db->select('rfq_id')
                ->from(db_prefix() . 'pr_rfq_twg_assignments')
                ->where('staff_id', $staff_id)
                ->where_in('rfq_id', $rfq_ids)
                ->get()
                ->result_object();
            foreach ($twg_assignment_rows as $twg_assignment_row) {
                $twg_assignment_rfq_ids[(int) ($twg_assignment_row->rfq_id ?? 0)] = true;
            }
        }

        $pending_rfq_signature_pr_ids = [];
        foreach ((array) $this->get_pending_rfq_signature_requests_for_staff($staff_id) as $signature_request) {
            $pending_rfq_signature_pr_ids[(int) ($signature_request->pr_id ?? 0)] = true;
        }

        $pending_twg_abstract_pr_ids = [];
        foreach ((array) $this->get_twg_rfq_signature_requests_for_staff($staff_id) as $signature_request) {
            $pending_twg_abstract_pr_ids[(int) ($signature_request->pr_id ?? 0)] = true;
        }

        $attention_lookup = [];
        $attention_rows = [];
        if ($this->db->table_exists($this->get_pr_attention_table())) {
            $attention_rows = $this->db->select('pr_id, stage_key, assignment_fingerprint, unread_override, read_at')
                ->from($this->get_pr_attention_table())
                ->where('staff_id', $staff_id)
                ->where_in('pr_id', $pr_ids)
                ->get()
                ->result_object();
            foreach ($attention_rows as $attention_row) {
                $key = (int) ($attention_row->pr_id ?? 0) . '|' . (string) ($attention_row->stage_key ?? '') . '|' . (string) ($attention_row->assignment_fingerprint ?? '');
                $attention_lookup[$key] = $attention_row;
            }
        }

        foreach ($requests as $request) {
            $pr_id = (int) ($request->id ?? 0);
            $current_step = $current_step_by_pr[$pr_id] ?? null;
            $assigned_ids = $current_step ? array_values(array_unique(array_map('intval', (array) ($assignment_map[(int) $current_step->id] ?? [])))) : [];
            sort($assigned_ids);
            $is_assigned_current = $current_step ? in_array($staff_id, $assigned_ids, true) : false;

            $request->can_quick_review = $is_assigned_current ? 1 : 0;

            $request->can_rfq_workspace = $this->can_staff_access_rfq_workspace($request, $staff_id) ? 1 : 0;
            $request->rfq_workspace_label = 'RFQ';
            if (!empty($request->can_rfq_workspace)) {
                $rfq_permission_profile = $this->get_staff_rfq_permission_profile($staff_id, $request);
                $rfq_tab_permissions = (array) ($rfq_permission_profile['tabs'] ?? []);
                $signature_tab = (array) ($rfq_tab_permissions['signature'] ?? []);
                $signature_visible = !empty($signature_tab['can_view']) && (($signature_tab['visibility_mode'] ?? 'visible') === 'visible');
                $broad_rfq_tabs = ['draft', 'served', 'quotations', 'review', 'buyer_review', 'philgeps'];
                $has_broad_rfq_tab_access = false;

                foreach ($broad_rfq_tabs as $tab_key) {
                    $tab_state = (array) ($rfq_tab_permissions[$tab_key] ?? []);
                    if (!empty($tab_state['can_view']) && (($tab_state['visibility_mode'] ?? 'visible') === 'visible')) {
                        $has_broad_rfq_tab_access = true;
                        break;
                    }
                }

                if ($signature_visible && !$has_broad_rfq_tab_access) {
                    $request->rfq_workspace_label = 'RFQ / ABS';
                }
            }

            $rfq = $rfq_map[$pr_id] ?? null;
            $request->can_rfq_signature_page = 0;
            $request->rfq_signature_label = 'Abstract';
            if ($rfq) {
                $is_rfq_signatory = !empty($pending_rfq_signature_pr_ids[$pr_id]);
                $is_twg_abstract_reviewer = !empty($pending_twg_abstract_pr_ids[$pr_id]);
                $is_requestor_with_review_complete = (int) ($request->staff_id ?? 0) === $staff_id
                    && !empty($this->get_document_validation_state($pr_id, 'rfq')['review_complete']);

                if ($is_rfq_signatory || $is_twg_abstract_reviewer || $is_requestor_with_review_complete) {
                    $request->can_rfq_signature_page = 1;
                    $request->rfq_signature_label = $is_rfq_signatory ? 'Sign ABS' : 'Abstract';
                }
            }

            $request->can_twg_review = 0;
            if ($rfq) {
                $rfq_id = (int) ($rfq->id ?? 0);
                $status = (string) ($rfq->twg_request_status ?? 'not_requested');
                $can_access_reopened_group = !empty($rfq->twg_reopened_to_group)
                    && empty($rfq->twg_accepted_by)
                    && $this->is_staff_eligible_twg_for_pr($staff_id, $request);
                if (in_array($status, ['requested', 'accepted', 'completed'], true)
                    && empty($rfq->twg_review_locked)
                    && (!empty($twg_assignment_rfq_ids[$rfq_id]) || $can_access_reopened_group)) {
                    $request->can_twg_review = 1;
                }
            }

            $request->is_unread_for_user = 0;
            if ($current_step && $is_assigned_current) {
                // Reuse the shared attention-state resolver so list badges stay in sync with the PR view.
                $attention_state = $this->get_pr_attention_state($request, $staff_id);
                $request->is_unread_for_user = !empty($attention_state['is_unread']) ? 1 : 0;
            }

            $request->po_phase_summary = $this->get_module_owned_po_phase_summary($pr_id);
        }

        return $requests;
    }

    /**
     * Summarizes the new purchase_order module state for one PR so upstream PR pages can show PO progress.
     */
    public function get_module_owned_po_phase_summary($pr_id)
    {
        $table = db_prefix() . 'po_purchase_orders';
        $summary = [
            'created_count' => 0,
            'pending_accounting_count' => 0,
            'verified_count' => 0,
            'phase_key' => 'not_started',
            'phase_label' => 'PO Not Yet Created',
            'phase_badge_class' => 'default',
            'phase_message' => 'No module-owned Purchase Order has been encoded for this request yet.',
            'latest_created_at' => null,
            'latest_verified_at' => null,
            'latest_activity_at' => null,
        ];

        if ((int) $pr_id <= 0 || !$this->db->table_exists($table)) {
            return $summary;
        }

        $rows = $this->db->select('funds_verification_status, created_at, updated_at, funds_verified_at')
            ->from($table)
            ->where('pr_id', (int) $pr_id)
            ->get()
            ->result_object();

        $summary['created_count'] = count($rows);
        foreach ($rows as $row) {
            $createdAt = !empty($row->created_at) ? $row->created_at : null;
            $updatedAt = !empty($row->updated_at) ? $row->updated_at : null;
            $verifiedAt = !empty($row->funds_verified_at) ? $row->funds_verified_at : null;

            if ($createdAt && (empty($summary['latest_created_at']) || strtotime($createdAt) > strtotime($summary['latest_created_at']))) {
                $summary['latest_created_at'] = $createdAt;
            }
            if ($verifiedAt && (empty($summary['latest_verified_at']) || strtotime($verifiedAt) > strtotime($summary['latest_verified_at']))) {
                $summary['latest_verified_at'] = $verifiedAt;
            }

            foreach ([$updatedAt, $verifiedAt, $createdAt] as $activityAt) {
                if ($activityAt && (empty($summary['latest_activity_at']) || strtotime($activityAt) > strtotime($summary['latest_activity_at']))) {
                    $summary['latest_activity_at'] = $activityAt;
                }
            }

            if ((string) ($row->funds_verification_status ?? 'pending_certification') === 'verified') {
                $summary['verified_count']++;
            } else {
                $summary['pending_accounting_count']++;
            }
        }

        if ($summary['created_count'] <= 0) {
            return $summary;
        }

        if ($summary['pending_accounting_count'] > 0 && $summary['verified_count'] > 0) {
            $summary['phase_key'] = 'partially_verified';
            $summary['phase_label'] = 'Partially Verified by Accounting';
            $summary['phase_badge_class'] = 'warning';
            $summary['phase_message'] = $summary['verified_count'] . ' PO(s) already have Accounting certification, while '
                . $summary['pending_accounting_count'] . ' PO(s) are still waiting for Accounting review.';
        } elseif ($summary['pending_accounting_count'] > 0) {
            $summary['phase_key'] = 'awaiting_accounting';
            $summary['phase_label'] = 'Awaiting Accounting Verification';
            $summary['phase_badge_class'] = 'warning';
            $summary['phase_message'] = $summary['pending_accounting_count'] . ' created PO(s) are waiting for the selected Certified Funds Available signatory.';
        } else {
            $summary['phase_key'] = 'accounting_verified';
            $summary['phase_label'] = 'Accounting Verified';
            $summary['phase_badge_class'] = 'success';
            $summary['phase_message'] = 'All created PO(s) for this request have already been certified by Accounting.';
        }

        return $summary;
    }

    public function paginate_requests_collection(array $requests, $page = 1, $per_page = 10)
    {
        return $this->get_pr_request_domain_model()->paginate_requests_collection($requests, $page, $per_page);
    }

    public function can_access_abstract_dashboard($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        $role_matches = ['bac_secretariat', 'president', 'vp_admin', 'vp_academic', 'vp_business', 'vp_research'];
        foreach ($role_matches as $role_type) {
            if ($this->has_role($staff_id, $role_type)) {
                return true;
            }
        }

        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $offices_table = db_prefix() . 'pr_offices';
        if (!$this->db->table_exists($assignment_table) || !$this->db->table_exists($offices_table)) {
            return false;
        }

        $today = date('Y-m-d');
        $rows = $this->db->select('a.hierarchy_role_code, o.office_key')
            ->from($assignment_table . ' a')
            ->join($offices_table . ' o', 'o.id = a.office_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->group_start()
                ->where('a.effective_from IS NULL', null, false)
                ->or_where('a.effective_from <=', $today)
            ->group_end()
            ->group_start()
                ->where('a.effective_to IS NULL', null, false)
                ->or_where('a.effective_to >=', $today)
            ->group_end()
            ->get()
            ->result();

        foreach ($rows as $assignment) {
            $role_code = trim((string) ($assignment->hierarchy_role_code ?? ''));
            $office_key = trim((string) ($assignment->office_key ?? ''));
            if ($role_code === 'vp_program' || $role_code === 'president') {
                return true;
            }
            if (in_array($office_key, ['bac_secretariat_office', 'procurement_office'], true)) {
                return true;
            }
        }

        return false;
    }

    public function get_abstract_dashboard_rows()
    {
        $abstract_table = db_prefix() . 'pr_abstracts';
        if (!$this->db->table_exists($abstract_table)) {
            return [];
        }

        $this->ensure_abstract_dashboard_seed_rows();

        $rows = $this->db->select([
            'a.id AS abstract_id',
            'a.pr_id',
            'a.rfq_id',
            'a.abstract_number',
            'a.prepared_at AS abstract_prepared_at',
            'a.status AS abstract_status',
            'a.winning_vendor_id',
            'pr.pr_number',
            'pr.created_at AS pr_created_at',
            'pr.abc_amount',
            'pr.staff_id AS requestor_staff_id',
            'CONCAT(s.firstname," ",s.lastname) AS requestor_name',
            'd.name AS department_name',
            'fs.name AS fund_source_name',
            'pp.id AS ppmp_id',
            'pp.control_number AS ppmp_control_number',
            'rfq.rfq_number',
        ])
            ->from($abstract_table . ' a')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = a.pr_id', 'inner')
            ->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = pr.department_id', 'left')
            ->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = pr.fund_source_id', 'left')
            ->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.pr_id = pr.id', 'left')
            ->order_by('a.id', 'DESC')
            ->get()
            ->result_object();

        if (empty($rows)) {
            return [];
        }

        $po_table = db_prefix() . 'po_purchase_orders';
        $po_summary_map = [];
        if ($this->db->table_exists($po_table)) {
            $po_rows = $this->db->select('pr_id, COUNT(*) AS po_count, SUM(CASE WHEN status = "completed" THEN 1 ELSE 0 END) AS completed_po_count, MAX(created_at) AS latest_po_created_at', false)
                ->from($po_table)
                ->group_by('pr_id')
                ->get()
                ->result_object();
            foreach ($po_rows as $po_row) {
                $po_summary_map[(int) ($po_row->pr_id ?? 0)] = $po_row;
            }
        }

        foreach ($rows as $row) {
            $pr_id = (int) ($row->pr_id ?? 0);
            $workflow_recorded_at = $this->get_abstract_dashboard_recorded_at($pr_id);
            $row->recorded_at = $workflow_recorded_at ?: (string) ($row->abstract_prepared_at ?? $row->pr_created_at ?? '');
            $row->assigned_buyer_name = $this->get_abstract_dashboard_assigned_buyer_name($pr_id);
            $requestor_context = $this->get_abstract_dashboard_requestor_context((int) ($row->requestor_staff_id ?? 0));
            $row->requesting_office = (string) ($requestor_context['office_name'] ?? '');
            $row->program_name = (string) ($requestor_context['program_name'] ?? '');

            $abstract_state = $this->get_document_validation_state($pr_id, 'abstract');
            $row->is_signed_abstract = !empty($abstract_state['is_complete']);

            $current_step = $this->get_current_workflow_step($pr_id);
            $current_step_code = (string) ($current_step->step_code ?? '');
            $row->is_po_stage = in_array($current_step_code, ['purchase_order', 'po_approver'], true);

            $po_summary = $po_summary_map[$pr_id] ?? null;
            $row->po_count = (int) ($po_summary->po_count ?? 0);
            $row->completed_po_count = (int) ($po_summary->completed_po_count ?? 0);
            $row->has_po_created = $row->po_count > 0;
            $row->has_po_completed = $row->completed_po_count > 0;
            $row->has_no_po_yet = $row->po_count <= 0;
        }

        return $rows;
    }

    protected function ensure_abstract_dashboard_seed_rows()
    {
        $rfq_table = db_prefix() . 'pr_rfqs';
        $abstract_table = db_prefix() . 'pr_abstracts';
        if (!$this->db->table_exists($rfq_table) || !$this->db->table_exists($abstract_table)) {
            return;
        }

        $candidate_rows = $this->db->select('rfq.pr_id')
            ->from($rfq_table . ' rfq')
            ->join($abstract_table . ' a', 'a.pr_id = rfq.pr_id', 'left')
            ->where('a.id IS NULL', null, false)
            ->group_start()
                ->group_start()
                    ->where('rfq.evaluation_source', 'twg')
                    ->where('rfq.twg_review_locked', 1)
                ->group_end()
                ->or_group_start()
                    ->where('rfq.evaluation_source', 'buyers_clerk')
                    ->where('rfq.buyer_review_locked', 1)
                ->group_end()
            ->group_end()
            ->get()
            ->result_object();

        foreach ($candidate_rows as $candidate_row) {
            $pr_id = (int) ($candidate_row->pr_id ?? 0);
            if ($pr_id > 0) {
                $this->ensure_abstract_from_rfq_recommendation($pr_id);
            }
        }
    }

    public function sort_abstract_dashboard_rows(array $rows, $sort_by = 'recorded_desc')
    {
        usort($rows, function ($left, $right) use ($sort_by) {
            $left_po_number = (string) ($left->first_po_number ?? '');
            $right_po_number = (string) ($right->first_po_number ?? '');
            $left_winner = (string) ($left->first_winning_vendor_name ?? '');
            $right_winner = (string) ($right->first_winning_vendor_name ?? '');

            switch ((string) $sort_by) {
                case 'rfq_asc':
                    return strcasecmp((string) ($left->rfq_number ?? ''), (string) ($right->rfq_number ?? ''));
                case 'rfq_desc':
                    return strcasecmp((string) ($right->rfq_number ?? ''), (string) ($left->rfq_number ?? ''));
                case 'po_asc':
                    return strcasecmp($left_po_number, $right_po_number);
                case 'po_desc':
                    return strcasecmp($right_po_number, $left_po_number);
                case 'pr_asc':
                    return strcasecmp((string) ($left->pr_number ?? ''), (string) ($right->pr_number ?? ''));
                case 'pr_desc':
                    return strcasecmp((string) ($right->pr_number ?? ''), (string) ($left->pr_number ?? ''));
                case 'office_asc':
                    return strcasecmp((string) ($left->requesting_office ?? ''), (string) ($right->requesting_office ?? ''));
                case 'office_desc':
                    return strcasecmp((string) ($right->requesting_office ?? ''), (string) ($left->requesting_office ?? ''));
                case 'amount_asc':
                    return ((float) ($left->abc_amount ?? 0)) <=> ((float) ($right->abc_amount ?? 0));
                case 'amount_desc':
                    return ((float) ($right->abc_amount ?? 0)) <=> ((float) ($left->abc_amount ?? 0));
                case 'fund_asc':
                    return strcasecmp((string) ($left->fund_source_name ?? ''), (string) ($right->fund_source_name ?? ''));
                case 'fund_desc':
                    return strcasecmp((string) ($right->fund_source_name ?? ''), (string) ($left->fund_source_name ?? ''));
                case 'buyer_asc':
                    return strcasecmp((string) ($left->assigned_buyer_name ?? ''), (string) ($right->assigned_buyer_name ?? ''));
                case 'buyer_desc':
                    return strcasecmp((string) ($right->assigned_buyer_name ?? ''), (string) ($left->assigned_buyer_name ?? ''));
                case 'program_asc':
                    return strcasecmp((string) ($left->program_name ?? ''), (string) ($right->program_name ?? ''));
                case 'program_desc':
                    return strcasecmp((string) ($right->program_name ?? ''), (string) ($left->program_name ?? ''));
                case 'abstract_asc':
                    return strcasecmp((string) ($left->abstract_number ?? ''), (string) ($right->abstract_number ?? ''));
                case 'abstract_desc':
                    return strcasecmp((string) ($right->abstract_number ?? ''), (string) ($left->abstract_number ?? ''));
                case 'abstract_created_asc':
                    return strtotime((string) ($left->abstract_prepared_at ?? '')) <=> strtotime((string) ($right->abstract_prepared_at ?? ''));
                case 'abstract_created_desc':
                    return strtotime((string) ($right->abstract_prepared_at ?? '')) <=> strtotime((string) ($left->abstract_prepared_at ?? ''));
                case 'winner_asc':
                    return strcasecmp($left_winner, $right_winner);
                case 'winner_desc':
                    return strcasecmp($right_winner, $left_winner);
                case 'recorded_asc':
                    return strtotime((string) ($left->recorded_at ?? '')) <=> strtotime((string) ($right->recorded_at ?? ''));
                case 'recorded_desc':
                default:
                    return strtotime((string) ($right->recorded_at ?? '')) <=> strtotime((string) ($left->recorded_at ?? ''));
            }
        });

        return $rows;
    }

    protected function get_abstract_dashboard_recorded_at($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_workflow_steps')) {
            return '';
        }

        $step_row = $this->db->select('completed_at, activated_at, created_at, updated_at')
            ->from(db_prefix() . 'pr_workflow_steps')
            ->where('pr_id', $pr_id)
            ->where('step_code', 'purchase_order')
            ->order_by('id', 'DESC')
            ->get()
            ->row();

        foreach (['completed_at', 'activated_at', 'updated_at', 'created_at'] as $field) {
            if (!empty($step_row->{$field})) {
                return (string) $step_row->{$field};
            }
        }

        $rfq = $this->get_rfq_by_pr($pr_id);
        foreach (['signing_ready_at', 'buyer_review_locked_at', 'twg_review_locked_at', 'quotation_locked_at'] as $field) {
            if (!empty($rfq->{$field})) {
                return (string) $rfq->{$field};
            }
        }

        return '';
    }

    protected function get_abstract_dashboard_assigned_buyer_name($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_workflow_routes')) {
            return '';
        }

        $route = $this->db->select('r.assigned_staff_id, rs.staff_id, COALESCE(rs.staff_id, r.assigned_staff_id) AS resolved_staff_id', false)
            ->from(db_prefix() . 'pr_workflow_routes r')
            ->join(db_prefix() . 'pr_workflow_route_staff rs', 'rs.route_id = r.id', 'left')
            ->where('r.pr_id', $pr_id)
            ->where_in('r.stage_code', ['rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation'])
            ->order_by('r.stage_order', 'ASC')
            ->order_by('rs.id', 'ASC')
            ->get()
            ->row();

        $staff_id = (int) ($route->resolved_staff_id ?? 0);
        if ($staff_id <= 0) {
            return '';
        }

        $staff = $this->db->select('firstname, lastname')
            ->from(db_prefix() . 'staff')
            ->where('staffid', $staff_id)
            ->get()
            ->row();

        return trim((string) (($staff->firstname ?? '') . ' ' . ($staff->lastname ?? '')));
    }

    protected function get_abstract_dashboard_requestor_context($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return ['program_name' => '', 'office_name' => ''];
        }

        $row = $this->db->select('p.program_name, o.office_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->order_by('po.program_id', 'ASC')
            ->order_by('a.office_id', 'ASC')
            ->get()
            ->row();

        return [
            'program_name' => (string) ($row->program_name ?? ''),
            'office_name' => (string) ($row->office_name ?? ''),
        ];
    }

    /**
     * Loads the PR list visible to a staff member using the existing access rules.
     */
    public function get_visible_requests_for_staff($staff_id)
    {
        return $this->get_pr_request_domain_model()->get_visible_requests_for_staff($staff_id);
    }

    /**
     * Get a single PR by ID
     */
    public function get_request($id)
    {
        return $this->get_pr_request_domain_model()->get_request($id);
    }

    /**
     * Create a new purchase request
     */
    public function create_request($data)
    {
        return $this->get_pr_request_domain_model()->create_request($data);
    }

    /**
     * Update purchase request fields
     */
    public function update_request($id, $data)
    {
        return $this->get_pr_request_domain_model()->update_request($id, $data);
    }

    /**
     * Delete a draft PR (only allowed at draft stage)
     */
    public function delete_request($id)
    {
        return $this->get_pr_request_domain_model()->delete_request($id);
    }

    // ═══════════════════════════════════════════════════════════════
    //  PR ITEMS
    // ═══════════════════════════════════════════════════════════════

    public function get_items($pr_id)
    {
        return $this->get_pr_request_domain_model()->get_items($pr_id);
    }

    /**
     * Replaces the PR item set and recalculates the request ABC from selected PPMP rows.
     */
    public function save_items($pr_id, array $items)
    {
        return $this->get_pr_request_domain_model()->save_items($pr_id, $items);
    }

    // ═══════════════════════════════════════════════════════════════
    //  WORKFLOW
    // ═══════════════════════════════════════════════════════════════

    /**
     * Submit PR from draft to Dept Head stage
     */
    public function submit_request($pr_id, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->submit_request($pr_id, $staff_id);
    }

    /**
     * Process an approval action (approve / return / reject)
     */
    public function process_action($pr_id, $data)
    {
        return $this->get_pr_workflow_domain_model()->process_action($pr_id, $data);
    }

    /**
     * BAC Secretariat assigns PR number
     */
    public function assign_pr_number($pr_id, $pr_number, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->assign_pr_number($pr_id, $pr_number, $staff_id);
    }

    /**
     * Get next stage in the linear flow
     */
    public function get_next_stage($current)
    {
        return $this->get_pr_workflow_domain_model()->get_next_stage($current);
    }

    // ═══════════════════════════════════════════════════════════════
    //  APPROVAL TRAIL
    // ═══════════════════════════════════════════════════════════════

    public function log_approval($pr_id, $stage, $staff_id, $action, $return_to = null, $comment = '')
    {
        $this->get_pr_workflow_domain_model()->log_approval($pr_id, $stage, $staff_id, $action, $return_to, $comment);
    }

    public function get_approval_history($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->get_approval_history($pr_id);
    }

    // ═══════════════════════════════════════════════════════════════
    //  ROLE / ACCESS CHECKS (reuses procurement_roles table)
    // ═══════════════════════════════════════════════════════════════

    /**
     * Compatibility wrapper. Logic moved to Pr_access_model::get_staff_roles().
     */
    public function get_staff_roles($staff_id)
    {
        return $this->get_pr_access_domain_model()->get_staff_roles($staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_access_model::has_role().
     */
    public function has_role($staff_id, $role_type)
    {
        return $this->get_pr_access_domain_model()->has_role($staff_id, $role_type);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_access_model::can_access_module().
     */
    public function can_access_module($staff_id)
    {
        return $this->get_pr_access_domain_model()->can_access_module($staff_id);
    }

    /**
     * Check if a staff member can act on a PR at its current stage
     */
    public function can_act_on_pr($pr, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->can_act_on_pr($pr, $staff_id);
    }

    public function can_staff_access_rfq_workspace($pr, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->can_staff_access_rfq_workspace($pr, $staff_id);
    }

    public function can_view_pr($pr, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->can_view_pr($pr, $staff_id);
    }

    /**
     * Get PRs that are pending action for a given staff
     */
    public function get_pending_for_staff($staff_id)
    {
        return $this->get_pr_workflow_domain_model()->get_pending_for_staff($staff_id);
    }

    public function get_visible_request_ids_for_staff($staff_id)
    {
        return $this->get_pr_workflow_domain_model()->get_visible_request_ids_for_staff($staff_id);
    }

    public function get_pr_workflow_steps($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->get_pr_workflow_steps($pr_id);
    }

    public function get_current_workflow_step($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->get_current_workflow_step($pr_id);
    }

    public function ensure_pr_workflow_steps($pr_id, $method_code = 'svp', $respect_existing = true)
    {
        return $this->get_pr_workflow_domain_model()->ensure_pr_workflow_steps($pr_id, $method_code, $respect_existing);
    }

    protected function save_workflow_step_assignments($step_id, array $staff_ids)
    {
        return $this->get_pr_workflow_domain_model()->save_workflow_step_assignments($step_id, $staff_ids);
    }

    protected function get_workflow_step_assignment_map(array $step_ids)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_step_assignment_map($step_ids);
    }

    protected function get_default_staff_ids_for_workflow_step(array $stage, $pr = null)
    {
        return $this->get_pr_workflow_domain_model()->get_default_staff_ids_for_workflow_step($stage, $pr);
    }

    protected function is_staff_assigned_to_workflow_step($step_id, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->is_staff_assigned_to_workflow_step($step_id, $staff_id);
    }

    protected function is_staff_assigned_to_pr_workflow($pr_id, $staff_id)
    {
        return $this->get_pr_workflow_domain_model()->is_staff_assigned_to_pr_workflow($pr_id, $staff_id);
    }

    protected function sync_workflow_steps_from_routes($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->sync_workflow_steps_from_routes($pr_id);
    }

    public function workflow_bridge_sync_workflow_steps_from_routes($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->sync_workflow_steps_from_routes($pr_id);
    }

    protected function mark_step_as_completed($pr_id, $step_code, $staff_id, $action = 'approved', $remarks = '')
    {
        return $this->get_pr_workflow_domain_model()->mark_step_as_completed($pr_id, $step_code, $staff_id, $action, $remarks);
    }

    protected function mark_workflow_step_status($step_id, $status, $staff_id = null, $remarks = '', $action = null)
    {
        return $this->get_pr_workflow_domain_model()->mark_workflow_step_status($step_id, $status, $staff_id, $remarks, $action);
    }

    protected function activate_next_pending_step($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        return $this->get_pr_workflow_domain_model()->activate_next_pending_step($pr_id, $notification_type, $actor_user_id);
    }

    public function workflow_bridge_activate_next_pending_step($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        return $this->get_pr_workflow_domain_model()->activate_next_pending_step($pr_id, $notification_type, $actor_user_id);
    }

    public function apply_step5_condition_routing($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->apply_step5_condition_routing($pr_id);
    }

    public function workflow_bridge_apply_step5_condition_routing($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->apply_step5_condition_routing($pr_id);
    }

    public function resolve_next_step_code_from_conditions($pr)
    {
        return $this->get_pr_workflow_domain_model()->resolve_next_step_code_from_conditions($pr);
    }

    public function sync_request_stage_from_workflow($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->sync_request_stage_from_workflow($pr_id);
    }

    protected function return_workflow_step($pr_id, $current_step, $staff_id, $reason)
    {
        return $this->get_pr_workflow_domain_model()->return_workflow_step($pr_id, $current_step, $staff_id, $reason);
    }

    protected function activate_workflow_step($step_id, $activated_at = null)
    {
        return $this->get_pr_workflow_domain_model()->activate_workflow_step($step_id, $activated_at);
    }

    protected function ensure_workflow_step_activation_timestamps($pr_id)
    {
        $this->get_pr_workflow_domain_model()->ensure_workflow_step_activation_timestamps($pr_id);
    }

    public function workflow_bridge_ensure_workflow_step_activation_timestamps($pr_id)
    {
        $this->get_pr_workflow_domain_model()->ensure_workflow_step_activation_timestamps($pr_id);
    }

    protected function hydrate_workflow_step_deadlines(array $steps)
    {
        return $this->get_pr_workflow_domain_model()->hydrate_workflow_step_deadlines($steps);
    }

    protected function workflow_step_supports_deadline($step_code)
    {
        return $this->get_pr_workflow_domain_model()->workflow_step_supports_deadline($step_code);
    }

    public function get_pr_deadline_summary($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->get_pr_deadline_summary($pr_id);
    }

    /**
     * Applies the module's v110 schema and workflow backfill steps.
     */
    public function run_upgrade_110()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_110();
    }

    /**
     * Applies the module's v120 schema and printable configuration updates.
     */
    public function run_upgrade_120()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_120();
    }

    /**
     * Applies the module's v130 schema updates.
     */
    public function run_upgrade_130()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_130();
    }

    /**
     * Applies the module's v140 hierarchy schema and backfill updates.
     */
    public function run_upgrade_140()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_140();
    }

    public function run_upgrade_150()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_150();
    }

    public function run_upgrade_160()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_160();
    }

    public function run_upgrade_170()
    {
        $this->get_pr_schema_domain_model()->run_upgrade_170();
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_legacy_pr_workflow_data().
     */
    public function backfill_legacy_pr_workflow_data($limit = null)
    {
        return $this->get_pr_legacy_domain_model()->backfill_legacy_pr_workflow_data($limit);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_legacy_pr_record().
     */
    protected function backfill_legacy_pr_record($pr_id)
    {
        return $this->get_pr_legacy_domain_model()->backfill_legacy_pr_record($pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_approval_stage_steps().
     */
    protected function backfill_approval_stage_steps($pr)
    {
        return $this->get_pr_legacy_domain_model()->backfill_approval_stage_steps($pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_legacy_route_statuses().
     */
    protected function backfill_legacy_route_statuses($pr_id, $pr)
    {
        return $this->get_pr_legacy_domain_model()->backfill_legacy_route_statuses($pr_id, $pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_post_bac_workflow_state().
     */
    protected function backfill_post_bac_workflow_state($pr_id, $pr)
    {
        return $this->get_pr_legacy_domain_model()->backfill_post_bac_workflow_state($pr_id, $pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_update_step_state().
     */
    protected function backfill_update_step_state($pr_id, $step_code, $status, $activated_at = null, $completed_at = null)
    {
        return $this->get_pr_legacy_domain_model()->backfill_update_step_state($pr_id, $step_code, $status, $activated_at, $completed_at);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_step_audit_from_approvals().
     */
    protected function backfill_step_audit_from_approvals($pr_id)
    {
        return $this->get_pr_legacy_domain_model()->backfill_step_audit_from_approvals($pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_step_returns_from_approvals().
     */
    protected function backfill_step_returns_from_approvals($pr_id)
    {
        return $this->get_pr_legacy_domain_model()->backfill_step_returns_from_approvals($pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_activity_log_from_legacy_data().
     */
    protected function backfill_activity_log_from_legacy_data($pr)
    {
        return $this->get_pr_legacy_domain_model()->backfill_activity_log_from_legacy_data($pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::find_legacy_approval_time().
     */
    protected function find_legacy_approval_time(array $approvals, $stage, $action)
    {
        return $this->get_pr_legacy_domain_model()->find_legacy_approval_time($approvals, $stage, $action);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::map_legacy_stage_to_workflow_step().
     */
    protected function map_legacy_stage_to_workflow_step($stage)
    {
        return $this->get_pr_legacy_domain_model()->map_legacy_stage_to_workflow_step($stage);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::get_legacy_stage_role_label().
     */
    protected function get_legacy_stage_role_label($stage)
    {
        return $this->get_pr_legacy_domain_model()->get_legacy_stage_role_label($stage);
    }

    public function get_staff_pr_role_codes($staff_id, $pr_id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->get_staff_pr_role_codes($staff_id, $pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_primary_pr_role_code().
     */
    public function get_primary_pr_role_code($staff_id, $pr_id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->get_primary_pr_role_code($staff_id, $pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::map_role_code_from_stage_role().
     */
    public function map_role_code_from_stage_role($assigned_role)
    {
        return $this->get_pr_hierarchy_domain_model()->map_role_code_from_stage_role($assigned_role);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_role_label().
     */
    public function get_role_label($role_code)
    {
        return $this->get_pr_hierarchy_domain_model()->get_role_label($role_code);
    }

    public function is_bac_sec_admin($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->is_bac_sec_admin($staff_id);
    }

    /**
     * Persists a PR activity entry and mirrors important entries to the global system log.
     */
    public function add_activity_log($pr_id, $step_id, $actor_user_id, $actor_role, $entry_type, $message)
    {
        return $this->get_pr_activity_domain_model()->add_activity_log($pr_id, $step_id, $actor_user_id, $actor_role, $entry_type, $message);
    }

    protected function should_mirror_pr_activity_to_global($entry_type, $message)
    {
        $entry_type = trim((string) $entry_type);
        $message = trim((string) $message);
        if ($message === '') {
            return false;
        }

        if (!in_array($entry_type, ['system', 'comment', 'return', 'step_advance'], true)) {
            return false;
        }

        if (stripos($message, 'printable clicked') !== false) {
            return false;
        }

        return true;
    }

    protected function get_pr_reference_label($pr)
    {
        if (!$pr) {
            return 'PR';
        }

        $pr_number = trim((string) ($pr->pr_number ?? ''));
        if ($pr_number !== '') {
            return $pr_number;
        }

        return 'PR #' . (int) ($pr->id ?? 0);
    }

    protected function log_global_pr_activity($pr_id, $message)
    {
        $pr = $this->get_request((int) $pr_id);
        if (!$pr) {
            return;
        }

        log_activity($this->pr_global_activity_prefix . ' ' . $this->get_pr_reference_label($pr) . ': ' . trim((string) $message));
    }

    protected function pr_notification_exists($staff_id, $link)
    {
        return (int) $this->db
            ->where('touserid', (int) $staff_id)
            ->where('link', (string) $link)
            ->count_all_results(db_prefix() . 'notifications') > 0;
    }

    protected function sync_pr_stage_attention_notifications($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        $this->get_pr_activity_domain_model()->sync_pr_stage_attention_notifications($pr_id, $notification_type, $actor_user_id);
    }

    /**
     * Returns recent PR attention notifications with translated messages and unread flags.
     */
    public function get_pr_attention_notification_log($pr_id, $limit = 10)
    {
        return $this->get_pr_activity_domain_model()->get_pr_attention_notification_log($pr_id, $limit);
    }

    /**
     * Loads the PR activity timeline with actor display names for the view layer.
     */
    public function get_activity_log($pr_id)
    {
        return $this->get_pr_activity_domain_model()->get_activity_log($pr_id);
    }

    /**
     * Filters the activity timeline down to printable-document interactions.
     */
    public function get_printable_activity_log($pr_id, $limit = 20)
    {
        return $this->get_pr_activity_domain_model()->get_printable_activity_log($pr_id, $limit);
    }

    /**
     * Summarizes recent printable interactions for dashboard and workspace widgets.
     */
    public function get_printable_activity_summary($pr_id)
    {
        return $this->get_pr_activity_domain_model()->get_printable_activity_summary($pr_id);
    }

    /**
     * Internal bridge used by the extracted schema model to keep runtime bootstrap behavior stable.
     */
    public function schema_bridge_bootstrap_runtime()
    {
        return $this->get_pr_schema_domain_model()->bootstrap_runtime_schema();
    }

    /**
     * Internal bridge used by the extracted schema model for the v110 upgrade path.
     */
    public function schema_bridge_run_upgrade_110()
    {
        return $this->get_pr_schema_domain_model()->run_upgrade_110();
    }

    /**
     * Internal bridge used by the extracted schema model for the v120 upgrade path.
     */
    public function schema_bridge_run_upgrade_120()
    {
        return $this->get_pr_schema_domain_model()->run_upgrade_120();
    }

    /**
     * Internal bridge used by the extracted schema model for the v130 upgrade path.
     */
    public function schema_bridge_run_upgrade_130()
    {
        return $this->get_pr_schema_domain_model()->run_upgrade_130();
    }

    /**
     * Internal bridge used by the extracted schema model for the v140 upgrade path.
     */
    public function schema_bridge_run_upgrade_140()
    {
        return $this->get_pr_schema_domain_model()->run_upgrade_140();
    }

    public function schema_bridge_run_upgrade_150()
    {
        return $this->get_pr_schema_domain_model()->run_upgrade_150();
    }

    /**
     * Loads printable document type configuration rows for the settings UI.
     */
    public function get_document_type_configs()
    {
        return $this->get_pr_settings_domain_model()->get_document_type_configs();
    }

    /**
     * Loads printable access rules with resolved user names.
     */
    public function get_print_access_entries()
    {
        return $this->get_pr_settings_domain_model()->get_print_access_entries();
    }

    /**
     * Replaces printable document type configuration rows from the settings UI.
     */
    public function save_document_type_configs(array $configs, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_document_type_configs($configs, $staff_id);
    }

    /**
     * Replaces printable access rules from the settings UI.
     */
    public function save_print_access_entries(array $entries, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_print_access_entries($entries, $staff_id);
    }

    /**
     * Determines whether the staff member can print or preview a document for the PR.
     */
    public function can_print_document_type($pr, $staff_id, $document_type)
    {
        return $this->get_pr_document_domain_model()->can_print_document_type($pr, $staff_id, $document_type);
    }

    /**
     * Checks whether the staff member is one of the resolved document signatories.
     */
    public function is_staff_document_signatory($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->is_staff_document_signatory($pr_id, $document_type, $staff_id);
    }

    /**
     * Allows signatories to preview draft-ready documents before public printable access opens.
     */
    public function can_preview_document_type_as_signatory($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->can_preview_document_type_as_signatory($pr_id, $document_type, $staff_id);
    }

    /**
     * Loads signatory-facing review rows for the printable document review workspace.
     */
    public function get_signatory_review_documents($pr_id, $staff_id, array $document_types = ['abstract'])
    {
        return $this->get_pr_document_domain_model()->get_signatory_review_documents($pr_id, $staff_id, $document_types);
    }

    /**
     * Loads RFQ signature tasks that are currently actionable by the staff member.
     */
    public function get_pending_rfq_signature_requests_for_staff($staff_id)
    {
        return $this->get_pr_document_domain_model()->get_pending_rfq_signature_requests_for_staff($staff_id);
    }

    /**
     * Counts RFQ signature tasks currently actionable by the staff member.
     */
    public function count_pending_rfq_signature_requests_for_staff($staff_id)
    {
        return $this->get_pr_document_domain_model()->count_pending_rfq_signature_requests_for_staff($staff_id);
    }

    /**
     * Returns review-complete RFQ abstract pages visible to the assigned TWG reviewer.
     */
    public function get_twg_rfq_signature_requests_for_staff($staff_id)
    {
        return $this->get_pr_rfq_domain_model()->get_twg_rfq_signature_requests_for_staff($staff_id);
    }

    /**
     * Returns the number of review-complete RFQ abstract pages visible to the assigned TWG reviewer.
     */
    public function count_twg_rfq_signature_requests_for_staff($staff_id)
    {
        return $this->get_pr_rfq_domain_model()->count_twg_rfq_signature_requests_for_staff($staff_id);
    }

    public function get_document_action_requests_for_staff($staff_id, $document_type)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !pr_staff_has_module_access($staff_id)) {
            return [];
        }

        $requests = (array) $this->get_visible_requests_for_staff($staff_id);
        $rows = [];
        foreach ($requests as $request) {
            if (!$this->can_staff_access_document_action_request($request, $staff_id, (string) $document_type)) {
                continue;
            }

            $rows[] = $request;
        }

        return $rows;
    }

    public function get_process_queue_state_map($staff_id)
    {
        $staff_id = (int) $staff_id;
        $module_access = $staff_id > 0 && pr_staff_has_module_access($staff_id);
        $twg_reviews = $staff_id > 0 ? (array) $this->get_twg_review_requests_for_staff($staff_id) : [];
        $twg_abstracts = $staff_id > 0 ? (array) $this->get_twg_rfq_signature_requests_for_staff($staff_id) : [];
        $dv_requests = $this->get_document_action_requests_for_staff($staff_id, 'dv');
        $bur_requests = $this->get_document_action_requests_for_staff($staff_id, 'bur');
        $ors_requests = $this->get_document_action_requests_for_staff($staff_id, 'ors');
        $iar_requests = $this->get_document_action_requests_for_staff($staff_id, 'iar');
        $ris_requests = $this->get_document_action_requests_for_staff($staff_id, 'ris');

        $twg_review_rows = [];
        foreach ($twg_reviews as $row) {
            $twg_review_rows[] = [
                'pr_id' => (int) ($row->pr_id ?? 0),
                'rfq_id' => (int) ($row->rfq_id ?? 0),
                'twg_request_status' => (string) ($row->twg_request_status ?? ''),
                'twg_requested_at' => (string) ($row->twg_requested_at ?? ''),
                'twg_accepted_by' => (int) ($row->twg_accepted_by ?? 0),
                'twg_reopened_to_group' => !empty($row->twg_reopened_to_group) ? 1 : 0,
            ];
        }

        $twg_abstract_rows = [];
        foreach ($twg_abstracts as $row) {
            $twg_abstract_rows[] = [
                'pr_id' => (int) ($row->pr_id ?? 0),
                'rfq_number' => (string) ($row->rfq_number ?? ''),
                'slot_label' => (string) ($row->slot_label ?? ''),
                'signing_ready_at' => (string) ($row->signing_ready_at ?? ''),
                'signature_started_at' => (string) ($row->signature_started_at ?? ''),
            ];
        }

        $dv_rows = [];
        foreach ($dv_requests as $request) {
            $dv_rows[] = $this->build_document_action_request_fingerprint($request, $staff_id, 'dv');
        }
        $bur_rows = [];
        foreach ($bur_requests as $request) {
            $bur_rows[] = $this->build_document_action_request_fingerprint($request, $staff_id, 'bur');
        }
        $ors_rows = [];
        foreach ($ors_requests as $request) {
            $ors_rows[] = $this->build_document_action_request_fingerprint($request, $staff_id, 'ors');
        }
        $iar_rows = [];
        foreach ($iar_requests as $request) {
            $iar_rows[] = $this->build_document_action_request_fingerprint($request, $staff_id, 'iar');
        }
        $ris_rows = [];
        foreach ($ris_requests as $request) {
            $ris_rows[] = $this->build_document_action_request_fingerprint($request, $staff_id, 'ris');
        }

        return [
            'twg_review' => $this->build_process_queue_state('twg_review', $twg_review_rows, $module_access || !empty($twg_review_rows)),
            'twg_abstract_review' => $this->build_process_queue_state('twg_abstract_review', $twg_abstract_rows, $module_access || !empty($twg_abstract_rows)),
            'dv_review' => $this->build_process_queue_state('dv_review', $dv_rows, $module_access),
            'bur_review' => $this->build_process_queue_state('bur_review', $bur_rows, $module_access),
            'ors_review' => $this->build_process_queue_state('ors_review', $ors_rows, $module_access),
            'iar_review' => $this->build_process_queue_state('iar_review', $iar_rows, $module_access),
            'ris_review' => $this->build_process_queue_state('ris_review', $ris_rows, $module_access),
        ];
    }

    public function mark_process_queue_opened($staff_id, $queue_key)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists($this->get_pr_queue_open_state_table())) {
            return false;
        }

        $state_map = $this->get_process_queue_state_map($staff_id);
        $state = $state_map[(string) $queue_key] ?? null;
        if (!$state || empty($state['can_access'])) {
            return false;
        }

        $this->save_process_queue_open_state($staff_id, (string) $queue_key, (string) ($state['fingerprint'] ?? ''), (int) ($state['pending_count'] ?? 0));
        return true;
    }

    /**
     * Returns true when the staff member may open the RFQ abstract page as the assigned TWG reviewer.
     */
    public function can_staff_access_rfq_signature_as_twg($pr, $staff_id)
    {
        return $this->get_pr_rfq_domain_model()->can_staff_access_rfq_signature_as_twg($pr, $staff_id);
    }

    /**
     * Loads the lightweight workflow summary used by the PR page and workflow modal.
     */
    public function get_pr_view_workflow_summary($pr_id, $include_routes = false)
    {
        return $this->get_pr_view_read_domain_model()->get_pr_view_workflow_summary($pr_id, $include_routes);
    }

    public function get_document_validation_state($pr_id, $document_type)
    {
        return $this->get_pr_document_domain_model()->get_document_validation_state($pr_id, $document_type);
    }

    /**
     * Returns the printable document links currently available to the viewer.
     */
    public function get_printable_document_catalog($pr_id, $staff_id)
    {
        return $this->get_pr_document_domain_model()->get_printable_document_catalog($pr_id, $staff_id);
    }

    /**
     * Builds the full printable payload consumed by document templates and signing screens.
     */
    public function build_printable_document_payload($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->build_printable_document_payload($pr_id, $document_type, $staff_id);
    }

    /**
     * Reuses core signatory resolution for the optimized PR-view read model.
     */
    public function view_read_bridge_resolve_document_signatories($document_type, $pr, array $snapshot, array $history)
    {
        return $this->resolve_document_signatories($document_type, $pr, $snapshot, $history);
    }

    public function view_read_bridge_get_staff_names_for_ids(array $staff_ids)
    {
        return $this->get_staff_names_for_ids($staff_ids);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::resolve_document_signatories().
     */
    protected function resolve_document_signatories($document_type, $pr, array $snapshot, array $history)
    {
        return $this->get_pr_document_domain_model()->resolve_document_signatories($document_type, $pr, $snapshot, $history);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::resolve_signatories_from_saved_snapshot().
     */
    protected function resolve_signatories_from_saved_snapshot($signatories_json)
    {
        return $this->get_pr_document_domain_model()->resolve_signatories_from_saved_snapshot($signatories_json);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_signatory_snapshot_json().
     */
    protected function build_signatory_snapshot_json($preset_json, $department_id)
    {
        return $this->get_pr_document_domain_model()->build_signatory_snapshot_json($preset_json, $department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::encode_signatory_snapshot().
     */
    protected function encode_signatory_snapshot(array $signatories)
    {
        return $this->get_pr_document_domain_model()->encode_signatory_snapshot($signatories);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_signatory_slot_from_resolver().
     */
    protected function build_signatory_slot_from_resolver($role_code, $slot_label, $department_id = null, array $options = [])
    {
        return $this->get_pr_document_domain_model()->build_signatory_slot_from_resolver($role_code, $slot_label, $department_id, $options);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_signatory_slot().
     */
    protected function build_signatory_slot($role_code, $slot_label, $staff_id, array $meta = [])
    {
        return $this->get_pr_document_domain_model()->build_signatory_slot($role_code, $slot_label, $staff_id, $meta);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_rfq_chief_procurement_signatory().
     */
    protected function build_rfq_chief_procurement_signatory($pr_id, $department_id)
    {
        return $this->get_pr_document_domain_model()->build_rfq_chief_procurement_signatory($pr_id, $department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_rfq_admin_director_signatory().
     */
    protected function build_rfq_admin_director_signatory($pr_id, $department_id)
    {
        return $this->get_pr_document_domain_model()->build_rfq_admin_director_signatory($pr_id, $department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::resolve_dv_third_signatory().
     */
    protected function resolve_dv_third_signatory($pr, array $sig1)
    {
        return $this->get_pr_document_domain_model()->resolve_dv_third_signatory($pr, $sig1);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_financial_printable_stub().
     */
    protected function build_financial_printable_stub($pr, $document_type)
    {
        return $this->get_pr_document_domain_model()->build_financial_printable_stub($pr, $document_type);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_inventory_printable_stub().
     */
    protected function build_inventory_printable_stub($pr, $document_type)
    {
        return $this->get_pr_document_domain_model()->build_inventory_printable_stub($pr, $document_type);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_financial_item_rows().
     */
    protected function build_financial_item_rows($pr)
    {
        return $this->get_pr_document_domain_model()->build_financial_item_rows($pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::build_inventory_item_rows().
     */
    protected function build_inventory_item_rows($pr)
    {
        return $this->get_pr_document_domain_model()->build_inventory_item_rows($pr);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_staff_profile().
     */
    public function get_staff_profile($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_staff_profile($staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_staff_names_for_ids().
     */
    public function get_staff_names_for_ids(array $staff_ids)
    {
        return $this->get_pr_hierarchy_domain_model()->get_staff_names_for_ids($staff_ids);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::resolve_role_staff_context().
     */
    public function resolve_role_staff_context($role_code, $department_id = null, array $options = [])
    {
        return $this->get_pr_hierarchy_domain_model()->resolve_role_staff_context($role_code, $department_id, $options);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::resolve_role_staff_id().
     */
    public function resolve_role_staff_id($role_code, $department_id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->resolve_role_staff_id($role_code, $department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::resolve_hierarchy_staff_context().
     */
    protected function resolve_hierarchy_staff_context($role_code, $department_id = null, array $options = [])
    {
        return $this->get_pr_hierarchy_domain_model()->resolve_hierarchy_staff_context($role_code, $department_id, $options);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::resolve_procurement_role_staff_context().
     */
    protected function resolve_procurement_role_staff_context($role_code, $department_id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->resolve_procurement_role_staff_context($role_code, $department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_hierarchy_context_for_department().
     */
    public function get_hierarchy_context_for_department($department_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_context_for_department($department_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_parent_program_id().
     */
    protected function get_parent_program_id($program_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_parent_program_id($program_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_requestor_hierarchy_context().
     */
    protected function get_requestor_hierarchy_context($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_requestor_hierarchy_context($staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_requestor_active_assignment_summary().
     */
    protected function get_requestor_active_assignment_summary($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_requestor_active_assignment_summary($staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::get_requestor_active_assignment_candidates().
     */
    protected function get_requestor_active_assignment_candidates($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_requestor_active_assignment_candidates($staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::should_prefer_requestor_hierarchy_context().
     */
    protected function should_prefer_requestor_hierarchy_context($role_code, $requestor_staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->should_prefer_requestor_hierarchy_context($role_code, $requestor_staff_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::build_hierarchy_resolution_context().
     */
    protected function build_hierarchy_resolution_context($role_code, $department_id = null, array $options = [])
    {
        return $this->get_pr_hierarchy_domain_model()->build_hierarchy_resolution_context($role_code, $department_id, $options);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::is_staff_program_vp().
     */
    protected function is_staff_program_vp($staff_id, $program_id)
    {
        return $this->get_pr_hierarchy_domain_model()->is_staff_program_vp($staff_id, $program_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::find_hierarchy_override().
     */
    protected function find_hierarchy_override($role_code, array $context = [])
    {
        return $this->get_pr_hierarchy_domain_model()->find_hierarchy_override($role_code, $context);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::find_hierarchy_staff_by_role_code().
     */
    public function find_hierarchy_staff_by_role_code($role_code, array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->find_hierarchy_staff_by_role_code($role_code, $filters);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::find_hierarchy_staff_ids_by_role_codes().
     */
    public function find_hierarchy_staff_ids_by_role_codes(array $role_codes, array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->find_hierarchy_staff_ids_by_role_codes($role_codes, $filters);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::find_hierarchy_staff_by_role_codes().
     */
    public function find_hierarchy_staff_by_role_codes(array $role_codes, array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->find_hierarchy_staff_by_role_codes($role_codes, $filters);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::add_resolution_fallback_note().
     */
    protected function add_resolution_fallback_note($pr_id, $role_code, $message)
    {
        $this->get_pr_hierarchy_domain_model()->add_resolution_fallback_note($pr_id, $role_code, $message);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::resolve_active_signatory_delegate().
     */
    protected function resolve_active_signatory_delegate($role_code)
    {
        return $this->get_pr_hierarchy_domain_model()->resolve_active_signatory_delegate($role_code);
    }

    public function ensure_document_duki($pr_id, $document_type, $staff_id, $document_reference_id = 0, $signature_position = 'below')
    {
        $table = db_prefix() . 'pr_document_duki';
        if (!$this->db->table_exists($table) || $staff_id <= 0) {
            return null;
        }

        $existing = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->where('signatory_user_id', (int) $staff_id)
            ->where('document_reference_id', (int) $document_reference_id)
            ->get($table)
            ->row_object();

        if ($existing) {
            return $existing;
        }

        $timestamp = date('Y-m-d H:i:s');
        $secret = (string) get_option('encryption_key');
        $raw_hash = hash('sha256', $pr_id . '|' . $document_type . '|' . $staff_id . '|' . $timestamp . '|' . $secret);
        $formatted = strtoupper(implode('-', str_split(substr($raw_hash, 0, 32), 4)));

        $payload = [
            'pr_id' => (int) $pr_id,
            'document_type' => (string) $document_type,
            'document_reference_id' => (int) $document_reference_id,
            'signatory_user_id' => (int) $staff_id,
            'signature_position' => $signature_position === 'above' ? 'above' : 'below',
            'duki_code' => $formatted,
            'duki_label' => 'Document Key',
            'verification_hash' => $raw_hash,
            'signed_at' => null,
            'created_at' => $timestamp,
        ];

        $this->db->insert($table, $payload);
        return $this->db->where('id', (int) $this->db->insert_id())->get($table)->row_object();
    }

    /**
     * Loads document signatory slots with live signature state for the printable and signing screens.
     */
    public function get_document_signatory_states($pr_id, $document_type, $staff_id = null)
    {
        return $this->get_pr_document_domain_model()->get_document_signatory_states($pr_id, $document_type, $staff_id);
    }

    /**
     * Records a document signature using the staff member's saved signature and signoff rules.
     */
    public function sign_document_as_signatory($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->sign_document_as_signatory($pr_id, $document_type, $staff_id);
    }

    /**
     * Checks whether a signer can still retract their signature in the current workflow stage.
     */
    public function can_retract_document_signature($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->can_retract_document_signature($pr_id, $document_type, $staff_id);
    }

    /**
     * Removes a document signature while the signoff step is still active.
     */
    public function retract_document_signature($pr_id, $document_type, $staff_id)
    {
        return $this->get_pr_document_domain_model()->retract_document_signature($pr_id, $document_type, $staff_id);
    }

    protected function get_document_related_workflow_steps($document_type)
    {
        return $this->get_pr_document_domain_model()->get_document_related_workflow_steps($document_type);
    }

    protected function get_document_signoff_map($pr_id, $document_type)
    {
        return $this->get_pr_document_domain_model()->get_document_signoff_map($pr_id, $document_type);
    }

    /**
     * Resolves a DUKI verification lookup for the public verification view.
     */
    public function get_document_duki_by_code($code)
    {
        return $this->get_pr_document_domain_model()->get_document_duki_by_code($code);
    }

    /**
     * Writes a low-level printable access record when the printable audit table is available.
     */
    public function log_printable_document_action($pr_id, $staff_id, $document_type, $action)
    {
        return $this->get_pr_document_domain_model()->log_printable_document_action($pr_id, $staff_id, $document_type, $action);
    }

    /**
     * Records printable activity in both document-level and PR-level audit trails.
     */
    public function log_printable_activity($pr_id, $staff_id, $document_type, $action = 'print')
    {
        return $this->get_pr_document_domain_model()->log_printable_activity($pr_id, $staff_id, $document_type, $action);
    }

    protected function get_document_type_config($document_type)
    {
        $table = db_prefix() . 'pr_document_type_config';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->where('document_type', (string) $document_type)->get($table)->row_object();
    }

    protected function get_document_type_label($document_type)
    {
        $labels = [
            'pr' => 'Purchase Request Form',
            'rfq' => 'Request for Quotation',
            'abstract' => 'Abstract of Quotations',
            'po' => 'Purchase Order',
            'ors' => 'Obligation Request and Status',
            'bur' => 'Budget Utilization Request',
            'dv' => 'Disbursement Voucher',
            'iar' => 'Inspection and Acceptance Report',
            'ris' => 'Requisition and Issue Slip',
        ];

        return $labels[$document_type] ?? ucwords(str_replace('_', ' ', (string) $document_type));
    }

    protected function get_default_rfq_type()
    {
        $types = $this->get_rfq_types();
        return !empty($types) ? $types[0] : null;
    }


    public function add_comment($pr_id, $staff_id, $message)
    {
        $message = trim((string) $message);
        if (mb_strlen($message) < 5) {
            return false;
        }

        return $this->add_activity_log($pr_id, null, $staff_id, $this->get_primary_pr_role_code($staff_id), 'comment', $message);
    }

    /**
     * Returns only the Abstract of Quotations discussion entries recorded in the PR activity log.
     */
    public function get_aoq_comments($pr_id)
    {
        $entries = array_values(array_filter($this->get_activity_log((int) $pr_id), function ($entry) {
            return (string) ($entry->entry_type ?? '') === 'comment'
                && strpos((string) ($entry->message ?? ''), '[AoQ]') === 0;
        }));

        usort($entries, function ($left, $right) {
            return strtotime((string) ($left->created_at ?? '')) <=> strtotime((string) ($right->created_at ?? ''));
        });

        return $entries;
    }

    /**
     * Stores one Abstract of Quotations comment and refreshes the aggregated bell notifications for recipients.
     */
    public function add_aoq_comment($pr_id, $staff_id, $message)
    {
        $comment_id = $this->add_comment((int) $pr_id, (int) $staff_id, '[AoQ] ' . trim((string) $message));
        if (!$comment_id) {
            return false;
        }

        $this->sync_aoq_comment_notifications((int) $pr_id, (int) $staff_id);
        return $comment_id;
    }

    /**
     * Marks the current staff member's aggregated Abstract of Quotations bell notification as read.
     */
    public function mark_aoq_comment_notifications_read($pr_id, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if ((int) $pr_id <= 0 || $staff_id <= 0) {
            return false;
        }

        $this->db->where('touserid', $staff_id)
            ->where('description', 'pr_notification_aoq_comment')
            ->where('link', 'procurement_request/purchase_request/rfq_signature/' . (int) $pr_id)
            ->update(db_prefix() . 'notifications', [
                'isread' => 1,
                'isread_inline' => 1,
            ]);

        return true;
    }

    /**
     * Refreshes one aggregated Abstract of Quotations notification per recipient instead of creating one per comment.
     */
    public function sync_aoq_comment_notifications($pr_id, $actor_user_id = 0)
    {
        $pr = $this->get_request((int) $pr_id);
        if (!$pr || !function_exists('pusher_trigger_notification')) {
            // Pusher is optional, but we still continue with DB updates when unavailable.
        }

        if (!$pr) {
            return;
        }

        $reference = trim((string) ($pr->pr_number ?? '')) !== '' ? (string) $pr->pr_number : ('PR #' . (int) $pr->id);
        $link = 'procurement_request/purchase_request/rfq_signature/' . (int) $pr_id;
        $notify_ids = [];

        foreach ($this->get_aoq_comment_notification_recipient_ids((int) $pr_id, (int) $actor_user_id) as $recipient_id) {
            $table = db_prefix() . 'notifications';
            $existing = $this->db->where('touserid', (int) $recipient_id)
                ->where('description', 'pr_notification_aoq_comment')
                ->where('link', $link)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get($table)
                ->row();

            $count = 1;
            if ($existing) {
                $existing_data = [];
                if (!empty($existing->additional_data)) {
                    $existing_data = @unserialize($existing->additional_data);
                    if (!is_array($existing_data)) {
                        $existing_data = [];
                    }
                }

                if (empty($existing->isread) && !empty($existing_data[1])) {
                    $count = max(1, (int) $existing_data[1] + 1);
                }

                $this->db->where('id', (int) $existing->id)->update($table, [
                    'date' => date('Y-m-d H:i:s'),
                    'isread' => 0,
                    'isread_inline' => 0,
                    'fromuserid' => (int) $actor_user_id,
                    'fromclientid' => 0,
                    'fromcompany' => null,
                    'from_fullname' => $actor_user_id > 0 ? get_staff_full_name((int) $actor_user_id) : '',
                    'additional_data' => serialize([$reference, $count]),
                ]);
            } else {
                add_notification([
                    'description' => 'pr_notification_aoq_comment',
                    'touserid' => (int) $recipient_id,
                    'link' => $link,
                    'additional_data' => serialize([$reference, $count]),
                    'isread' => 0,
                    'isread_inline' => 0,
                ]);
            }

            $notify_ids[] = (int) $recipient_id;
        }

        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification(array_values(array_unique($notify_ids)));
        }
    }

    /**
     * Resolves the users who should receive aggregated Abstract of Quotations comment notifications.
     */
    public function get_aoq_comment_notification_recipient_ids($pr_id, $actor_user_id = 0)
    {
        $pr = $this->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $recipient_ids = [];
        if (!empty($pr->staff_id)) {
            $recipient_ids[] = (int) $pr->staff_id;
        }

        foreach ((array) $this->get_document_signatory_states((int) $pr_id, 'rfq', (int) $actor_user_id) as $signatory_state) {
            $staff_id = (int) ($signatory_state['staff_id'] ?? 0);
            if ($staff_id > 0) {
                $recipient_ids[] = $staff_id;
            }
        }

        $rfq = $this->get_rfq_by_pr((int) $pr_id);
        if ($rfq) {
            foreach ((array) $this->get_rfq_twg_assignments((int) $rfq->id) as $assignment) {
                $staff_id = (int) ($assignment->staff_id ?? 0);
                if ($staff_id > 0) {
                    $recipient_ids[] = $staff_id;
                }
            }

            if (!empty($rfq->twg_accepted_by)) {
                $recipient_ids[] = (int) $rfq->twg_accepted_by;
            }
        }

        $recipient_ids = array_values(array_unique(array_filter(array_map('intval', $recipient_ids))));
        if ((int) $actor_user_id > 0) {
            $recipient_ids = array_values(array_filter($recipient_ids, function ($staff_id) use ($actor_user_id) {
                return (int) $staff_id !== (int) $actor_user_id;
            }));
        }

        return $recipient_ids;
    }

    public function get_pr_documents($pr_id)
    {
        return $this->get_pr_file_domain_model()->get_pr_documents($pr_id);
    }

    /**
     * Returns only the PR documents visible to the current staff member.
     */
    public function get_visible_pr_documents($pr_id, $staff_id)
    {
        return $this->get_pr_file_domain_model()->get_visible_pr_documents($pr_id, $staff_id);
    }

    /**
     * Loads a single PR document with its resolved audience role codes.
     */
    public function get_pr_document($document_id)
    {
        return $this->get_pr_file_domain_model()->get_pr_document($document_id);
    }

    /**
     * Saves a PR file upload, its audience rules, and the matching activity entry.
     */
    public function save_pr_document($pr_id, $workflow_step_id, $staff_id, array $file, array $role_codes, $document_label = '')
    {
        return $this->get_pr_file_domain_model()->save_pr_document($pr_id, $workflow_step_id, $staff_id, $file, $role_codes, $document_label);
    }

    /**
     * Checks whether the document is visible to the staff member based on uploader, role, and workflow assignment.
     */
    public function staff_can_view_document($document, $staff_id)
    {
        return $this->get_pr_file_domain_model()->staff_can_view_document($document, $staff_id);
    }

    /**
     * Deletes a PR document when the uploader still owns the active workflow step.
     */
    public function delete_pr_document($document_id, $staff_id)
    {
        return $this->get_pr_file_domain_model()->delete_pr_document($document_id, $staff_id);
    }

    /**
     * Replaces the audience roles for a PR document and records the change in activity history.
     */
    public function update_pr_document_audience($document_id, $staff_id, array $role_codes)
    {
        return $this->get_pr_file_domain_model()->update_pr_document_audience($document_id, $staff_id, $role_codes);
    }

    /**
     * Renames a PR document label and records the change in activity history.
     */
    public function update_pr_document_label($document_id, $staff_id, $document_label)
    {
        return $this->get_pr_file_domain_model()->update_pr_document_label($document_id, $staff_id, $document_label);
    }

    /**
     * Records a PR document view event for access auditing.
     */
    public function log_document_view($document_id, $staff_id)
    {
        $this->get_pr_file_domain_model()->log_document_view($document_id, $staff_id);
    }

    // ═══════════════════════════════════════════════════════════════
    //  DASHBOARD STATS
    // ═══════════════════════════════════════════════════════════════

    /**
     * Builds the procurement dashboard totals through the read-optimized view domain.
     */
    public function get_stats($staff_id = null)
    {
        return $this->get_pr_view_read_domain_model()->get_stats($staff_id);
    }

    /**
     * Loads configured procurement methods for settings screens and method-aware workflow helpers.
     */
    public function get_procurement_method_configs()
    {
        return $this->get_pr_settings_domain_model()->get_procurement_method_configs();
    }

    /**
     * Loads a single procurement method definition by code through the settings domain.
     */
    public function get_procurement_method($code)
    {
        return $this->get_pr_settings_domain_model()->get_procurement_method($code);
    }

    /**
     * Loads procurement modes from the Procurement Settings catalog.
     */
    public function get_procurement_modes($active_only = true)
    {
        return $this->procurement_model->get_procurement_modes($active_only);
    }

    /**
     * Loads one procurement mode row from the Procurement Settings catalog.
     */
    public function get_procurement_mode($mode_id, $active_only = false)
    {
        $mode_id = (int) $mode_id;
        if ($mode_id <= 0) {
            return null;
        }

        foreach ($this->get_procurement_modes($active_only) as $mode_row) {
            if ((int) ($mode_row['id'] ?? 0) === $mode_id) {
                return $mode_row;
            }
        }

        return null;
    }

    /**
     * Best-effort bridge from procurement-mode catalog rows to PR workflow method codes.
     */
    public function resolve_method_code_from_procurement_mode($mode, $fallback = '')
    {
        if (is_numeric($mode)) {
            $mode = $this->get_procurement_mode((int) $mode, false);
        } elseif (is_object($mode)) {
            $mode = (array) $mode;
        }

        if (!is_array($mode) || empty($mode)) {
            return trim((string) $fallback);
        }

        $mode_code = strtoupper(trim((string) ($mode['code'] ?? '')));
        $mode_name = strtoupper(trim((string) ($mode['name'] ?? '')));

        $explicit_map = [
            'SVP' => 'svp',
            'SVP_SEC34' => 'svp',
            'NP-SVP' => 'svp',
            'NP_LOCAL_FARMER_35_11' => 'svp',
            'NP_FISHERFOLK_35_11' => 'svp',
            'NP_EMERGENCY_35_2' => 'svp',
            'PB' => 'svp',
            'RO' => 'svp',
            'NP-TFB' => 'svp',
            'ALT' => 'svp',
            'DC_SEC31' => 'direct_contracting',
            'NP_A2A_CLSU_INHOUSE' => 'agency_to_agency',
            'NP_A2A_GOV_OUTSIDE_CLSU' => 'agency_to_agency',
            'NP_DIRECT_RETAIL_35_13' => 'direct_retail',
            'NP_LEASE_35_9' => 'lease_property',
            'NP_SCIENTIFIC_35_6' => 'scientific_media',
            'NP_HTC_35_7' => 'scientific_media',
        ];

        if (isset($explicit_map[$mode_code])) {
            return $explicit_map[$mode_code];
        }

        if (strpos($mode_code, 'A2A') !== false || strpos($mode_name, 'AGENCY-TO-AGENCY') !== false) {
            return 'agency_to_agency';
        }
        if (strpos($mode_code, 'DIRECT_RETAIL') !== false || strpos($mode_name, 'DIRECT RETAIL') !== false) {
            return 'direct_retail';
        }
        if (strpos($mode_code, 'LEASE') !== false || strpos($mode_name, 'LEASE OF REAL PROPERTY') !== false) {
            return 'lease_property';
        }
        if (strpos($mode_code, 'SCIENTIFIC') !== false || strpos($mode_code, 'HTC') !== false
            || strpos($mode_name, 'SCIENTIFIC') !== false || strpos($mode_name, 'ARTISTIC') !== false
            || strpos($mode_name, 'MEDIA') !== false || strpos($mode_name, 'HIGHLY TECHNICAL') !== false) {
            return 'scientific_media';
        }
        if (strpos($mode_code, 'DC_') === 0 || strpos($mode_name, 'DIRECT CONTRACTING') !== false) {
            return 'direct_contracting';
        }
        if (strpos($mode_code, 'SVP') !== false || strpos($mode_name, 'SMALL VALUE') !== false || strpos($mode_name, 'SHOPPING') !== false) {
            return 'svp';
        }

        return trim((string) $fallback);
    }

    /**
     * Loads the configured workflow stage map for one or all procurement methods.
     */
    public function get_method_stage_map($method_code = null)
    {
        return $this->get_pr_settings_domain_model()->get_method_stage_map($method_code);
    }

    /**
     * Loads configured document rules for one or all procurement methods.
     */
    public function get_method_document_rules($method_code = null)
    {
        return $this->get_pr_settings_domain_model()->get_method_document_rules($method_code);
    }

    /**
     * Loads the active staff directory used by hierarchy and admin maintenance forms.
     */
    public function get_staff_directory()
    {
        return $this->get_pr_hierarchy_domain_model()->get_staff_directory();
    }

    /**
     * Loads end-user enrollment accounts maintained from the hierarchy workspace.
     */
    public function get_hierarchy_end_users()
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_end_users();
    }

    public function set_hierarchy_end_user_status($staff_id, $is_active, $actor_staff_id = 0)
    {
        return $this->get_pr_hierarchy_domain_model()->set_hierarchy_end_user_status($staff_id, $is_active, $actor_staff_id);
    }

    /**
     * Loads the procurement department directory used in hierarchy and assignment screens.
     */
    public function get_procurement_departments_directory()
    {
        return $this->get_pr_hierarchy_domain_model()->get_procurement_departments_directory();
    }

    /**
     * Loads the configured hierarchy roles for the admin hierarchy workspace.
     */
    public function get_hierarchy_roles()
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_roles();
    }

    /**
     * Loads hierarchy programs with optional active filtering and parent labels.
     */
    public function get_hierarchy_programs($active_only = false)
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_programs($active_only);
    }

    /**
     * Loads hierarchy offices with department and linked-program labels.
     */
    public function get_hierarchy_offices(array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_offices($filters);
    }

    /**
     * Returns the office-to-program map used by hierarchy directory grouping.
     */
    public function get_hierarchy_office_program_map()
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_office_program_map();
    }

    /**
     * Loads office assignments with staff and reporting metadata for hierarchy management screens.
     */
    public function get_hierarchy_assignments(array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_assignments($filters);
    }

    /**
     * Loads hierarchy override rows with their resolved target labels.
     */
    public function get_hierarchy_overrides(array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_overrides($filters);
    }

    /**
     * Builds the nested hierarchy directory grouped by program and office.
     */
    public function get_hierarchy_directory(array $filters = [])
    {
        return $this->get_pr_hierarchy_domain_model()->get_hierarchy_directory($filters);
    }

    public function get_development_login_switcher_data()
    {
        return $this->get_pr_hierarchy_domain_model()->get_development_login_switcher_data();
    }

    /**
     * Shows the resolved hierarchy target for a role under the supplied PR-like context.
     */
    public function preview_hierarchy_resolution($role_code, $department_id = 0, array $options = [])
    {
        return $this->get_pr_hierarchy_domain_model()->preview_hierarchy_resolution($role_code, $department_id, $options);
    }

    public function save_hierarchy_end_user(array $data, $id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->save_hierarchy_end_user($data, $id);
    }

    public function reset_hierarchy_end_user_password($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->reset_hierarchy_end_user_password($staff_id);
    }

    public function delete_hierarchy_end_user($staff_id, $actor_staff_id = 0)
    {
        return $this->get_pr_hierarchy_domain_model()->delete_hierarchy_end_user($staff_id, $actor_staff_id);
    }

    /**
     * Summarizes hierarchy-dependent signatory and route targets for a PR.
     */
    public function get_pr_hierarchy_resolution_summary($pr_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_pr_hierarchy_resolution_summary($pr_id);
    }

    /**
     * Builds preset target previews so workflow admins can see who each hierarchy assignment would resolve to.
     */
    public function get_workflow_preset_stage_preview_map(array $items_by_stage, $method_code = '')
    {
        return $this->get_pr_hierarchy_domain_model()->get_workflow_preset_stage_preview_map($items_by_stage, $method_code);
    }

    /**
     * Compares stored route assignees with hierarchy-resolved targets for each PR workflow stage.
     */
    public function get_pr_route_resolution_summary($pr_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_pr_route_resolution_summary($pr_id);
    }

    /**
     * Highlights PRs where the saved department context differs from the requestor's active hierarchy context.
     */
    public function get_pr_context_mismatch_summary($pr_id)
    {
        return $this->get_pr_hierarchy_domain_model()->get_pr_context_mismatch_summary($pr_id);
    }

    /**
     * Summarizes whether the requestor's active hierarchy assignment can safely realign unfinished workflow routes.
     */
    public function get_requestor_assignment_sync_state($pr_id, $viewer_staff_id = 0)
    {
        return $this->get_pr_hierarchy_domain_model()->get_requestor_assignment_sync_state($pr_id, $viewer_staff_id);
    }

    /**
     * Lets the requestor dismiss the current assignment transfer notice for the PR.
     */
    public function ignore_requestor_assignment_sync($pr_id, $staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->ignore_requestor_assignment_sync($pr_id, $staff_id);
    }

    /**
     * Reassigns unfinished workflow routes to match the requestor's current hierarchy assignment.
     */
    public function sync_requestor_assignment_workflow($pr_id, $staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->sync_requestor_assignment_workflow($pr_id, $staff_id);
    }

    /**
     * Compares saved document signatories against hierarchy-resolved staff for the PR context.
     */
    public function get_pr_signatory_mismatch_summary($pr_id, $staff_id = 0)
    {
        return $this->get_pr_hierarchy_domain_model()->get_pr_signatory_mismatch_summary($pr_id, $staff_id);
    }

    public function save_hierarchy_program(array $data, $id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->save_hierarchy_program($data, $id);
    }

    public function delete_hierarchy_program($id)
    {
        return $this->get_pr_hierarchy_domain_model()->delete_hierarchy_program($id);
    }

    public function save_hierarchy_office(array $data, array $program_ids = [], $id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->save_hierarchy_office($data, $program_ids, $id);
    }

    public function delete_hierarchy_office($id)
    {
        return $this->get_pr_hierarchy_domain_model()->delete_hierarchy_office($id);
    }

    public function save_hierarchy_assignment(array $data, $id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->save_hierarchy_assignment($data, $id);
    }

    public function get_staff_rfq_permission_profile($staff_id, $pr = null)
    {
        return $this->get_pr_hierarchy_domain_model()->get_staff_rfq_permission_profile($staff_id, $pr);
    }

    public function staff_can_view_rfq_tab($staff_id, $pr, $tab_key)
    {
        return $this->get_pr_hierarchy_domain_model()->staff_can_view_rfq_tab($staff_id, $pr, $tab_key);
    }

    public function staff_can_act_on_rfq_tab($staff_id, $pr, $tab_key)
    {
        return $this->get_pr_hierarchy_domain_model()->staff_can_act_on_rfq_tab($staff_id, $pr, $tab_key);
    }

    public function staff_can_do_rfq_action($staff_id, $pr, $action_key)
    {
        return $this->get_pr_hierarchy_domain_model()->staff_can_do_rfq_action($staff_id, $pr, $action_key);
    }

    public function staff_has_explicit_rfq_workspace_access($staff_id)
    {
        return $this->get_pr_hierarchy_domain_model()->staff_has_explicit_rfq_workspace_access($staff_id);
    }

    public function get_default_rfq_tab_permissions($role_code = '', $office_key = '')
    {
        return $this->get_pr_hierarchy_domain_model()->get_default_rfq_tab_permissions($role_code, $office_key);
    }

    public function get_default_rfq_action_permissions($role_code = '', $office_key = '')
    {
        return $this->get_pr_hierarchy_domain_model()->get_default_rfq_action_permissions($role_code, $office_key);
    }

    public function normalize_rfq_tab_permissions($value, $role_code = '', $office_key = '')
    {
        return $this->get_pr_hierarchy_domain_model()->normalize_rfq_tab_permissions($value, $role_code, $office_key);
    }

    public function normalize_rfq_action_permissions($value, $role_code = '', $office_key = '')
    {
        return $this->get_pr_hierarchy_domain_model()->normalize_rfq_action_permissions($value, $role_code, $office_key);
    }

    public function delete_hierarchy_assignment($id)
    {
        return $this->get_pr_hierarchy_domain_model()->delete_hierarchy_assignment($id);
    }

    protected function refresh_all_incomplete_pr_route_assignments()
    {
        $request_table = db_prefix() . 'pr_requests';
        if (!$this->db->table_exists($request_table)) {
            return;
        }

        $requests = $this->db->select('id')
            ->from($request_table)
            ->where('current_stage !=', PR_STAGE_COMPLETED)
            ->where('overall_status !=', PR_STATUS_REJECTED)
            ->get()
            ->result();

        foreach ($requests as $request) {
            $pr_id = (int) ($request->id ?? 0);
            if ($pr_id <= 0) {
                continue;
            }

            $pr = $this->get_request($pr_id);
            if (!$pr) {
                continue;
            }

            $this->refresh_pending_route_assignments($pr_id, $pr);
            $this->normalize_workflow_route_statuses($pr_id);
            $this->sync_workflow_steps_from_routes($pr_id);
        }
    }

    public function save_hierarchy_override(array $data, $id = null)
    {
        return $this->get_pr_hierarchy_domain_model()->save_hierarchy_override($data, $id);
    }

    public function delete_hierarchy_override($id)
    {
        return $this->get_pr_hierarchy_domain_model()->delete_hierarchy_override($id);
    }

    /**
     * Persists procurement-method settings and workflow thresholds from the admin maintenance screen.
     */
    public function save_procurement_method_configs(array $methods, array $settings = [])
    {
        return $this->get_pr_settings_domain_model()->save_procurement_method_configs($methods, $settings);
    }

    /**
     * Returns the purchase-admin settings used for number generation and workflow defaults.
     */
    public function get_purchase_admin_settings()
    {
        return $this->get_pr_settings_domain_model()->get_purchase_admin_settings();
    }

    /**
     * Saves purchase-admin settings while normalizing boolean-style flags.
     */
    public function save_purchase_admin_settings(array $settings, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_purchase_admin_settings($settings, $staff_id);
    }

    /**
     * Provides the settings-page entity/table summary for workflow design reference.
     */
    public function get_stage_blueprint_summary()
    {
        return $this->get_pr_settings_domain_model()->get_stage_blueprint_summary();
    }

    /**
     * Loads a single module setting with a fallback default.
     */
    public function get_setting($key, $default = '')
    {
        return $this->get_pr_settings_domain_model()->get_setting($key, $default);
    }

    /**
     * Persists a single module setting and records an audit entry when the value changes.
     */
    public function save_setting($key, $value, $group = 'general', $staff_id = null)
    {
        return $this->get_pr_settings_domain_model()->save_setting($key, $value, $group, $staff_id);
    }

    /**
     * Returns recent settings audit rows with the actor's display name.
     */
    public function get_settings_audit($limit = 100)
    {
        return $this->get_pr_settings_domain_model()->get_settings_audit($limit);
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

    /**
     * Loads workflow routing conditions shown in the settings UI.
     */
    public function get_workflow_conditions()
    {
        return $this->get_pr_settings_domain_model()->get_workflow_conditions();
    }

    /**
     * Replaces workflow routing conditions from the settings form submission.
     */
    public function save_workflow_conditions(array $conditions, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_workflow_conditions($conditions, $staff_id);
    }

    /**
     * Loads configured RFQ document types for the settings UI.
     */
    public function get_rfq_types()
    {
        return $this->get_pr_settings_domain_model()->get_rfq_types();
    }

    /**
     * Replaces RFQ type definitions from the settings form submission.
     */
    public function save_rfq_types(array $types, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_rfq_types($types, $staff_id);
    }

    /**
     * Loads active RFQ signatory presets for settings and RFQ preparation screens.
     */
    public function get_rfq_signatory_presets()
    {
        return $this->get_pr_settings_domain_model()->get_rfq_signatory_presets();
    }

    /**
     * Loads active abstract signatory presets for admin maintenance and document setup.
     */
    public function get_abstract_signatory_presets()
    {
        return $this->get_pr_settings_domain_model()->get_abstract_signatory_presets();
    }

    protected function get_rfq_signatory_preset($preset_id)
    {
        return $this->db->where('id', (int) $preset_id)
            ->get(db_prefix() . 'pr_rfq_signatory_presets')
            ->row_object();
    }

    protected function get_abstract_signatory_preset($preset_id)
    {
        return $this->db->where('id', (int) $preset_id)
            ->get(db_prefix() . 'pr_abstract_signatory_presets')
            ->row_object();
    }

    /**
     * Loads signatory delegation records with delegate and creator names.
     */
    public function get_signatory_delegations()
    {
        return $this->get_pr_settings_domain_model()->get_signatory_delegations();
    }

    /**
     * Replaces signatory delegation rows from the settings form submission.
     */
    public function save_signatory_delegations(array $delegations, $staff_id)
    {
        return $this->get_pr_settings_domain_model()->save_signatory_delegations($delegations, $staff_id);
    }

    /**
     * Loads vendor registry rows with optional search and status filters.
     */
    public function get_vendors($filters = [])
    {
        return $this->get_pr_vendor_domain_model()->get_vendors($filters);
    }

    /**
     * Created for the Vendor Registry workspace: returns paginated vendor rows and totals.
     */
    public function get_vendors_paginated($filters = [])
    {
        return $this->get_pr_vendor_domain_model()->get_vendors_paginated($filters);
    }

    /**
     * Loads a single vendor record with normalized company and contact fields.
     */
    public function get_vendor($id)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor($id);
    }

    public function get_vendor_contacts($vendor_id, $active_only = false)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_contacts($vendor_id, $active_only);
    }

    /**
     * Returns offered-product history grouped by vendor or scoped to one vendor.
     */
    public function get_vendor_product_history($vendor_id = null)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_product_history($vendor_id);
    }

    /**
     * Summarizes quotation participation counts per vendor across RFQ activity.
     */
    public function get_vendor_participation_summary()
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_participation_summary();
    }

    /**
     * Returns per-vendor RFQ participation details for registry drilldowns.
     */
    public function get_vendor_participation_details($vendor_id = null)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_participation_details($vendor_id);
    }

    /**
     * Created for the Vendor Registry workspace: returns one vendor's searchable participation table data.
     */
    public function get_vendor_participation_table($vendor_id, $filters = [])
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_participation_table($vendor_id, $filters);
    }

    /**
     * Created for the Vendor Registry workspace: paginates one vendor's offered products.
     */
    public function get_vendor_products_paginated($vendor_id, $filters = [])
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_products_paginated($vendor_id, $filters);
    }

    /**
     * Created for the Vendor Registry workspace: maps offered products to PR references.
     */
    public function get_vendor_product_pr_references($vendor_id, array $product_names)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_product_pr_references($vendor_id, $product_names);
    }

    /**
     * Created for the Vendor Registry workspace: paginates free-text vendor documents.
     */
    public function get_vendor_documents_paginated($vendor_id, $filters = [])
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_documents_paginated($vendor_id, $filters);
    }

    /**
     * Updated for the Vendor Registry workspace: loads vendor documents without requirement mapping.
     */
    public function get_vendor_documents($vendor_id, $active_only = false)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_documents($vendor_id, $active_only);
    }

    /**
     * Created for the Vendor Registry workspace: loads one vendor document for edit screens.
     */
    public function get_vendor_document_for_vendor($vendor_id, $vendor_document_id)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_document_for_vendor($vendor_id, $vendor_document_id);
    }

    public function get_vendor_documents_requirement_map($vendor_id, $active_only = false)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_documents_requirement_map($vendor_id, $active_only);
    }

    public function map_vendor_document_to_requirement($vendor_id, $vendor_document_id, $requirement_id)
    {
        return $this->get_pr_vendor_domain_model()->map_vendor_document_to_requirement($vendor_id, $vendor_document_id, $requirement_id);
    }

    public function unlink_vendor_requirement_document($vendor_id, $requirement_id)
    {
        return $this->get_pr_vendor_domain_model()->unlink_vendor_requirement_document($vendor_id, $requirement_id);
    }

    /**
     * Updated for the Vendor Registry workspace: loads document version history.
     */
    public function get_vendor_document_versions($vendor_document_id)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_document_versions($vendor_document_id);
    }

    public function get_vendor_document_versions_with_deleted($vendor_document_id)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_document_versions_with_deleted($vendor_document_id);
    }

    /**
     * Created for the Vendor Registry workspace: groups version history by vendor document id.
     */
    public function get_vendor_document_versions_map(array $vendor_document_ids)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_document_versions_map($vendor_document_ids);
    }

    public function get_vendor_document_versions_map_with_deleted(array $vendor_document_ids)
    {
        return $this->get_pr_vendor_domain_model()->get_vendor_document_versions_map_with_deleted($vendor_document_ids);
    }

    /**
     * Created for the Vendor Registry workspace: saves free-text vendor document metadata.
     */
    public function save_vendor_document(array $data, $vendor_document_id = null)
    {
        return $this->get_pr_vendor_domain_model()->save_vendor_document($data, $vendor_document_id);
    }

    /**
     * Created for the Vendor Registry workspace: appends uploaded files as version rows.
     */
    public function append_vendor_document_versions($vendor_document_id, array $versions)
    {
        return $this->get_pr_vendor_domain_model()->append_vendor_document_versions($vendor_document_id, $versions);
    }

    /**
     * Created for the Vendor Registry workspace: updates metadata on the current vendor document version.
     */
    public function update_vendor_document_current_version($vendor_document_id, array $data)
    {
        return $this->get_pr_vendor_domain_model()->update_vendor_document_current_version($vendor_document_id, $data);
    }

    /**
     * Updated for the Vendor Registry workspace: deletes a logical vendor document.
     */
    public function delete_vendor_document($vendor_document_id)
    {
        return $this->get_pr_vendor_domain_model()->delete_vendor_document($vendor_document_id);
    }

    public function soft_delete_vendor_document($vendor_document_id, $deleted_by = null)
    {
        return $this->get_pr_vendor_domain_model()->soft_delete_vendor_document($vendor_document_id, $deleted_by);
    }

    public function soft_delete_vendor_document_version($vendor_document_id, $version_id, $deleted_by = null)
    {
        return $this->get_pr_vendor_domain_model()->soft_delete_vendor_document_version($vendor_document_id, $version_id, $deleted_by);
    }

    /**
     * Loads workflow preset stage rows grouped by stage code for admin preset editing screens.
     */
    public function get_workflow_preset_items($preset_id)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_preset_items($preset_id);
    }

    protected function normalize_workflow_resolution_mode($mode)
    {
        $mode = trim((string) $mode);
        $allowed = ['auto', 'requestor_first', 'department_first', 'explicit_target', 'manual_override'];
        return in_array($mode, $allowed, true) ? $mode : 'auto';
    }


    public function map_stage_role_to_default_hierarchy_role_code($assigned_role, $stage_code = '')
    {
        $assigned_role = trim((string) $assigned_role);
        $stage_code = trim((string) $stage_code);

        $map = [
            'dept_head' => 'office_head',
            'vp_admin' => 'vp_program',
            'president' => 'president',
        ];

        if (!empty($map[$assigned_role])) {
            return $map[$assigned_role];
        }

        if (in_array($stage_code, ['dept_head_review'], true)) {
            return 'office_head';
        }
        if (in_array($stage_code, ['vp_admin_or_admin'], true)) {
            return 'vp_program';
        }

        return '';
    }

    public function map_stage_role_to_default_office_key($assigned_role, $stage_code = '')
    {
        $assigned_role = trim((string) $assigned_role);
        $stage_code = trim((string) $stage_code);

        $map = [
            'bac_secretariat' => 'bac_secretariat_office',
            'procurement_buyer' => 'procurement_office',
            'buyer' => 'procurement_office',
            'buyers_clerk' => 'procurement_office',
            'accounting_office' => 'accounting_office',
            'fms' => 'accounting_office',
            'budget_office' => 'budget_office',
            'internal_audit' => 'internal_audit_office',
            'gpso' => 'gpso',
            'cashier' => 'cashiering_div',
        ];

        if (!empty($map[$assigned_role])) {
            return $map[$assigned_role];
        }

        if (in_array($stage_code, ['rfq_creation', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation'], true)) {
            return 'procurement_office';
        }
        if (in_array($stage_code, ['bac_review', 'philgeps_posting', 'award_selection', 'chief_procurement_sign', 'purchase_order', 'po_approver'], true)) {
            return 'bac_secretariat_office';
        }
        if ($stage_code === 'internal_audit') {
            return 'internal_audit_office';
        }
        if ($stage_code === 'cashiers_office') {
            return 'cashiering_div';
        }

        return '';
    }

    protected function extract_stage_target_config(array $stage_data)
    {
        return [
            'target_program_id' => !empty($stage_data['target_program_id']) ? (int) $stage_data['target_program_id'] : null,
            'target_office_id' => !empty($stage_data['target_office_id']) ? (int) $stage_data['target_office_id'] : null,
            'target_hierarchy_role_code' => trim((string) ($stage_data['target_hierarchy_role_code'] ?? '')),
            'target_capability' => trim((string) ($stage_data['target_capability'] ?? '')),
            'resolution_mode' => $this->normalize_workflow_resolution_mode((string) ($stage_data['resolution_mode'] ?? 'auto')),
        ];
    }

    protected function get_workflow_route_resolution(array $route_like, $pr = null)
    {
        $manual_override_ids = array_values(array_unique(array_filter(array_map('intval', (array) ($route_like['manual_override_staff_ids'] ?? [])))));
        if (!empty($manual_override_ids)) {
            return [
                'assigned_staff_ids' => $manual_override_ids,
                'resolution_source' => 'manual_override',
                'resolution_note' => 'Resolved from manual staff override on the routing preset.',
            ];
        }

        $target_staff_id = (int) ($route_like['target_staff_id'] ?? 0);
        if ($target_staff_id > 0) {
            return [
                'assigned_staff_ids' => [$target_staff_id],
                'resolution_source' => 'manual_override',
                'resolution_note' => 'Resolved from the explicit target staff override on the route.',
            ];
        }

        $target_program_id = !empty($route_like['target_program_id']) ? (int) $route_like['target_program_id'] : null;
        $target_office_id = !empty($route_like['target_office_id']) ? (int) $route_like['target_office_id'] : null;
        $target_hierarchy_role_code = trim((string) ($route_like['target_hierarchy_role_code'] ?? ''));
        $target_capability = trim((string) ($route_like['target_capability'] ?? ''));
        $resolution_mode = $this->normalize_workflow_resolution_mode((string) ($route_like['resolution_mode'] ?? 'auto'));

        if ($target_hierarchy_role_code !== '') {
            $filters = [
                'program_id' => $target_program_id,
                'office_id' => $target_office_id,
                'capability' => $target_capability !== '' ? $target_capability : $this->map_stage_role_to_hierarchy_capability((string) ($route_like['assigned_role'] ?? '')),
            ];
            $shared_target_roles = ['staff', 'focal_person', 'buyer', 'buyers_clerk'];
            $staff_ids = in_array($target_hierarchy_role_code, $shared_target_roles, true)
                ? $this->find_hierarchy_staff_ids_by_role_codes([$target_hierarchy_role_code], $filters)
                : [];
            if (empty($staff_ids)) {
                $single_staff_id = $this->find_hierarchy_staff_by_role_code($target_hierarchy_role_code, $filters);
                if ($single_staff_id > 0) {
                    $staff_ids = [$single_staff_id];
                }
            }
            if (!empty($staff_ids)) {
                return [
                    'assigned_staff_ids' => $staff_ids,
                    'resolution_source' => 'route_hierarchy_target',
                    'resolution_note' => 'Resolved from the route organizational target.',
                ];
            }
        }

        $department_id = $pr ? (int) ($pr->department_id ?? 0) : 0;
        $assigned_role = (string) ($route_like['assigned_role'] ?? '');
        $role_code = $this->map_role_code_from_stage_role($assigned_role);
        $capability = $target_capability !== '' ? $target_capability : $this->map_stage_role_to_hierarchy_capability($assigned_role);

        if ($assigned_role === 'end_user' && $pr && !empty($pr->staff_id)) {
            return [
                'assigned_staff_ids' => [(int) $pr->staff_id],
                'resolution_source' => 'requestor',
                'resolution_note' => 'Resolved to the requestor/end user.',
            ];
        }

        if ($role_code === null || $role_code === '') {
            return [
                'assigned_staff_ids' => [],
                'resolution_source' => 'none',
                'resolution_note' => 'No role mapping available for this route.',
            ];
        }

        if ($target_office_id > 0 && in_array($assigned_role, ['bac_secretariat', 'procurement_buyer', 'buyer', 'buyers_clerk'], true)) {
            // Keep Procurement Office buyer-stage routing aligned with the hierarchy domain resolver.
            $office_target_role_codes = in_array($assigned_role, ['procurement_buyer', 'buyer'], true)
                ? ['buyer', 'focal_person', 'staff', 'office_head']
                : (($assigned_role === 'buyers_clerk')
                    ? ['buyers_clerk', 'buyer', 'focal_person', 'staff', 'office_head']
                    : ['office_head', 'focal_person', 'staff']);
            $office_target_ids = $this->find_hierarchy_staff_ids_by_role_codes($office_target_role_codes, [
                'program_id' => $target_program_id ?: null,
                'office_id' => $target_office_id,
                'capability' => $capability,
            ]);
            if (!empty($office_target_ids)) {
                return [
                    'assigned_staff_ids' => $office_target_ids,
                    'resolution_source' => 'route_office_target',
                    'resolution_note' => 'Resolved from the route target office and participation capability.',
                ];
            }
        }

        $multi_role_preferences = [
            'ROLE_BAC_SECRETARIAT' => [
                ['office_key' => 'bac_secretariat_office'],
                ['office_key' => 'procurement_office'],
            ],
            'ROLE_BAC_SEC_ADMIN' => [
                ['office_key' => 'bac_secretariat_office'],
            ],
        ];
        if (isset($multi_role_preferences[$role_code])) {
            $requestor_context = $pr ? $this->get_requestor_hierarchy_context((int) ($pr->staff_id ?? 0)) : [];
            $multi_program_id = $target_program_id ?: (int) ($requestor_context['program_id'] ?? 0);
            foreach ($multi_role_preferences[$role_code] as $preference) {
                $multi_filter_sets = [
                    [
                        'program_id' => $multi_program_id ?: null,
                        'office_id' => $target_office_id ?: null,
                        'office_key' => $preference['office_key'] ?? null,
                        'capability' => $capability,
                    ],
                    [
                        'office_id' => $target_office_id ?: null,
                        'office_key' => $preference['office_key'] ?? null,
                        'capability' => $capability,
                    ],
                ];

                foreach ($multi_filter_sets as $multi_filters) {
                    $multi_staff_ids = $this->find_hierarchy_staff_ids_by_role_codes(['office_head', 'focal_person', 'staff'], $multi_filters);
                    if (!empty($multi_staff_ids)) {
                        return [
                            'assigned_staff_ids' => $multi_staff_ids,
                            'resolution_source' => 'hierarchy_multi',
                            'resolution_note' => 'Resolved to all eligible hierarchy staff for this shared workflow office.',
                        ];
                    }
                }
            }
        }

        $resolved = $this->resolve_role_staff_context($role_code, $department_id, [
            'pr_id' => (int) ($pr->id ?? 0),
            'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
            'abc_amount' => isset($pr->abc_amount) ? (float) $pr->abc_amount : null,
            'document_type' => trim((string) ($route_like['document_type'] ?? '')),
            'step_code' => trim((string) ($route_like['stage_code'] ?? '')),
            'capability' => $capability,
            'program_id' => $target_program_id,
            'office_id' => $target_office_id,
            'resolution_mode' => $resolution_mode,
        ]);

        $staff_id = (int) ($resolved['staff_id'] ?? 0);
        if ($staff_id > 0) {
            if (($resolved['source'] ?? '') !== 'hierarchy' && !$this->staff_passes_capability_check($staff_id, $capability)) {
                return [
                    'assigned_staff_ids' => [],
                    'resolution_source' => 'blocked_by_capability',
                    'resolution_note' => 'The resolved staff failed the participation capability check.',
                ];
            }

            return [
                'assigned_staff_ids' => [$staff_id],
                'resolution_source' => (string) ($resolved['source'] ?? 'default'),
                'resolution_note' => (string) ($resolved['note'] ?? 'Resolved from stage role mapping.'),
            ];
        }

        return [
            'assigned_staff_ids' => [],
            'resolution_source' => (string) ($resolved['source'] ?? 'none'),
            'resolution_note' => (string) ($resolved['note'] ?? 'No assignee resolved.'),
        ];
    }

    /**
     * Creates or updates a workflow preset together with its stage-target assignments and manual overrides.
     */
    public function save_workflow_preset(array $preset, array $stage_assignments, $preset_id = null)
    {
        return $this->get_pr_workflow_domain_model()->save_workflow_preset($preset, $stage_assignments, $preset_id);
    }

    /**
     * Deletes a workflow preset together with its stage-assignment rows.
     */
    public function delete_workflow_preset($preset_id)
    {
        return $this->get_pr_workflow_domain_model()->delete_workflow_preset($preset_id);
    }

    /**
     * Creates or updates a vendor record while normalizing legacy column names.
     */
    public function save_vendor(array $data, $id = null)
    {
        return $this->get_pr_vendor_domain_model()->save_vendor($data, $id);
    }

    public function get_rfq_by_pr($pr_id)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_by_pr($pr_id);
    }

    public function get_rfq_recipients($rfq_id)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_recipients($rfq_id);
    }

    public function get_rfq_quoted_required_suggestion($pr = null)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_quoted_required_suggestion($pr);
    }

    public function get_rfq_twg_assignments($rfq_id)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_twg_assignments($rfq_id);
    }

    public function get_rfq_twg_assignment($rfq_id, $staff_id)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_twg_assignment($rfq_id, $staff_id);
    }

    public function update_rfq_twg_assignment_status($rfq_id, $staff_id, $status, array $extra = [])
    {
        return $this->get_pr_rfq_domain_model()->update_rfq_twg_assignment_status($rfq_id, $staff_id, $status, $extra);
    }

    public function get_rfq_twg_item_reviews($rfq_id)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_twg_item_reviews($rfq_id);
    }

    public function save_rfq_twg_item_reviews($rfq_id, $reviewer_staff_id, array $reviews)
    {
        return $this->get_pr_rfq_domain_model()->save_rfq_twg_item_reviews($rfq_id, $reviewer_staff_id, $reviews);
    }

    public function get_rfq_twg_item_attachments($rfq_id, $pr_item_id = null)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_twg_item_attachments($rfq_id, $pr_item_id);
    }

    public function add_rfq_twg_item_attachment($rfq_id, $pr_item_id, array $data)
    {
        return $this->get_pr_rfq_domain_model()->add_rfq_twg_item_attachment($rfq_id, $pr_item_id, $data);
    }

    public function delete_rfq_twg_item_attachment($attachment_id)
    {
        return $this->get_pr_rfq_domain_model()->delete_rfq_twg_item_attachment($attachment_id);
    }

    public function delete_rfq_attachment($attachment_id)
    {
        return $this->get_pr_rfq_domain_model()->delete_rfq_attachment($attachment_id);
    }

    public function send_daily_twg_review_reminders()
    {
        $today = date('Y-m-d');
        $option_key = 'pr_twg_daily_reminder_last_run';
        if ((string) get_option($option_key) === $today) {
            return;
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table)) {
            return;
        }

        $rows = $this->db->select('id, pr_id, twg_request_status, twg_accepted_by', false)
            ->from($rfq_table)
            ->where_in('twg_request_status', ['requested', 'accepted'])
            ->get()
            ->result();

        foreach ($rows as $rfq) {
            $pr = $this->get_request((int) ($rfq->pr_id ?? 0));
            if (!$pr) {
                continue;
            }

            $target_ids = [];
            $message = '';
            if ((string) ($rfq->twg_request_status ?? '') === 'accepted' && !empty($rfq->twg_accepted_by)) {
                $target_ids[] = (int) $rfq->twg_accepted_by;
                $message = 'Urgent: TWG review is still pending completion.';
            } else {
                if (!empty($rfq->twg_reopened_to_group)) {
                    foreach ($this->get_twg_staff_options($pr) as $staff_option) {
                        $target_ids[] = (int) ($staff_option['staffid'] ?? 0);
                    }
                } else {
                    $assignments = $this->get_rfq_twg_assignments((int) $rfq->id);
                    foreach ($assignments as $assignment) {
                        $target_ids[] = (int) ($assignment->staff_id ?? 0);
                    }
                    if (empty($target_ids)) {
                        foreach ($this->get_twg_staff_options($pr) as $staff_option) {
                            $target_ids[] = (int) ($staff_option['staffid'] ?? 0);
                        }
                    }
                }
                $message = 'Urgent: TWG review is still pending acceptance.';
            }

            $target_ids = array_values(array_unique(array_filter(array_map('intval', $target_ids))));
            if (empty($target_ids)) {
                continue;
            }

            $link = 'procurement_request/workflow/twg_review/' . (int) $pr->id . '?twg_reminder=' . date('Ymd');
            foreach ($target_ids as $target_id) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $target_id,
                    'fromcompany' => true,
                    'link' => $link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        $message,
                    ]),
                ]);
            }
            if (function_exists('pusher_trigger_notification')) {
                pusher_trigger_notification($target_ids);
            }
        }

        if (get_option($option_key) === false || get_option($option_key) === null) {
            add_option($option_key, $today);
        } else {
            update_option($option_key, $today);
        }
    }

    public function send_daily_philgeps_deadline_reminders()
    {
        return $this->get_pr_rfq_domain_model()->send_daily_philgeps_deadline_reminders();
    }

    public function get_rfq_attachments($rfq_id, $category = null)
    {
        return $this->get_pr_rfq_domain_model()->get_rfq_attachments($rfq_id, $category);
    }

    public function add_rfq_attachment($rfq_id, array $data)
    {
        return $this->get_pr_rfq_domain_model()->add_rfq_attachment($rfq_id, $data);
    }

    public function rfq_requires_philgeps($pr = null)
    {
        return $this->get_pr_rfq_domain_model()->rfq_requires_philgeps($pr);
    }

    public function get_twg_staff_options($pr = null)
    {
        return $this->get_pr_rfq_domain_model()->get_twg_staff_options($pr);
    }

    public function is_staff_eligible_twg_for_pr($staff_id, $pr = null)
    {
        return $this->get_pr_rfq_domain_model()->is_staff_eligible_twg_for_pr($staff_id, $pr);
    }

    public function get_twg_review_requests_for_staff($staff_id)
    {
        return $this->get_pr_rfq_domain_model()->get_twg_review_requests_for_staff($staff_id);
    }

    public function can_staff_access_twg_review($pr, $staff_id)
    {
        return $this->get_pr_rfq_domain_model()->can_staff_access_twg_review($pr, $staff_id);
    }

    protected function resolve_or_create_vendor_for_quotation(array $quotation)
    {
        return $this->get_pr_rfq_domain_model()->resolve_or_create_vendor_for_quotation($quotation);
    }

    protected function sync_rfq_twg_assignments($rfq_id, array $staff_ids, $actor_user_id = 0, $send_notifications = false)
    {
        $this->get_pr_rfq_domain_model()->sync_rfq_twg_assignments($rfq_id, $staff_ids, $actor_user_id, $send_notifications);
    }

    protected function get_rfq_by_id($rfq_id)
    {
        return $this->db->where('id', (int) $rfq_id)->get(db_prefix() . 'pr_rfqs')->row();
    }

    public function save_rfq($pr_id, array $data, array $recipients = [])
    {
        return $this->get_pr_rfq_domain_model()->save_rfq($pr_id, $data, $recipients);
    }

    public function rfq_signatory_snapshot_needs_refresh($signatories_json)
    {
        return $this->get_pr_rfq_domain_model()->rfq_signatory_snapshot_needs_refresh($signatories_json);
    }

    protected function build_current_rfq_signatory_snapshot_json($pr_id)
    {
        return $this->get_pr_rfq_domain_model()->build_current_rfq_signatory_snapshot_json($pr_id);
    }

    public function save_rfq_workspace($pr_id, array $rfq_data, array $quotations = [], array $twg_staff_ids = [], $actor_user_id = 0, array $rfq_recipients = [], $notify_twg_assignments = false, $sync_twg_assignments = false)
    {
        return $this->get_pr_rfq_domain_model()->save_rfq_workspace($pr_id, $rfq_data, $quotations, $twg_staff_ids, $actor_user_id, $rfq_recipients, $notify_twg_assignments, $sync_twg_assignments);
    }

    protected function purge_removed_rfq_vendor_data($rfq_id, array $kept_vendor_ids = [])
    {
        $this->get_pr_rfq_domain_model()->purge_removed_rfq_vendor_data($rfq_id, $kept_vendor_ids);
    }

    protected function resolve_rfq_recipients(array $rfq_recipients = [])
    {
        return $this->get_pr_rfq_domain_model()->resolve_rfq_recipients($rfq_recipients);
    }

    protected function build_rfq_recipients_from_quotations(array $quotations = [])
    {
        return $this->get_pr_rfq_domain_model()->build_rfq_recipients_from_quotations($quotations);
    }

    protected function build_existing_rfq_recipient_rows($rfq_id)
    {
        return $this->get_pr_rfq_domain_model()->build_existing_rfq_recipient_rows($rfq_id);
    }

    public function get_quotations_for_pr($pr_id)
    {
        return $this->get_pr_rfq_domain_model()->get_quotations_for_pr($pr_id);
    }

    public function get_quotation($id)
    {
        return $this->get_pr_rfq_domain_model()->get_quotation($id);
    }

    public function get_quotation_items($quotation_id)
    {
        return $this->get_pr_rfq_domain_model()->get_quotation_items($quotation_id);
    }

    public function get_quotation_attachments($quotation_id)
    {
        return $this->get_pr_rfq_domain_model()->get_quotation_attachments($quotation_id);
    }

    public function delete_quotation_attachment($attachment_id)
    {
        return $this->get_pr_rfq_domain_model()->delete_quotation_attachment($attachment_id);
    }

    public function save_quotation($pr_id, array $data, array $items)
    {
        return $this->get_pr_rfq_domain_model()->save_quotation($pr_id, $data, $items);
    }

    public function set_bac_quotation_acknowledgement($quotation_id, $is_acknowledged, $staff_id = 0)
    {
        return $this->get_pr_rfq_domain_model()->set_bac_quotation_acknowledgement($quotation_id, $is_acknowledged, $staff_id);
    }

    public function add_quotation_attachment($quotation_id, array $data)
    {
        return $this->get_pr_rfq_domain_model()->add_quotation_attachment($quotation_id, $data);
    }

    public function get_abstract_by_pr($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)
            ->get(db_prefix() . 'pr_abstracts')
            ->row_object();
    }

    public function get_abstract_items($abstract_id)
    {
        return $this->db->select('ai.*, ' . $this->get_vendor_name_column('v') . ' AS company_name, qi.quantity, qi.total_price, pi.unit, pi.item_name', false)
            ->from(db_prefix() . 'pr_abstract_items ai')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = ai.vendor_id', 'left')
            ->join(db_prefix() . 'pr_vendor_quotation_items qi', 'qi.id = ai.quotation_item_id', 'left')
            ->join(db_prefix() . 'pr_request_items pi', 'pi.id = ai.pr_item_id', 'left')
            ->where('ai.abstract_id', $abstract_id)
            ->order_by('ai.pr_item_id', 'ASC')
            ->get()
            ->result_object();
    }

    public function ensure_abstract_from_rfq_recommendation($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0) {
            return false;
        }

        $rfq = $this->get_rfq_by_pr($pr_id);
        if (!$rfq) {
            return false;
        }

        $evaluation_source = trim((string) ($rfq->evaluation_source ?? ''));
        $rfq_ready = ($evaluation_source === 'twg' && !empty($rfq->twg_review_locked))
            || ($evaluation_source === 'buyers_clerk' && !empty($rfq->buyer_review_locked));
        if (!$rfq_ready) {
            return false;
        }

        $existing = $this->get_abstract_by_pr($pr_id);
        if ($existing) {
            $existing_items = $this->get_abstract_items((int) $existing->id);
            if (!empty($existing_items)) {
                return true;
            }
        }

        $review_rows = $this->get_rfq_twg_item_reviews((int) $rfq->id);
        if (empty($review_rows)) {
            return false;
        }

        $selected_items = [];
        $winning_vendor_counts = [];
        foreach ($review_rows as $review_row) {
            $pr_item_id = (int) ($review_row->pr_item_id ?? 0);
            $quotation_item_id = (int) ($review_row->recommended_quotation_item_id ?? 0);
            $vendor_id = (int) ($review_row->vendor_id ?? 0);
            if ($pr_item_id <= 0 || $quotation_item_id <= 0) {
                continue;
            }

            $selected_items[$pr_item_id] = $quotation_item_id;
            if ($vendor_id > 0) {
                $winning_vendor_counts[$vendor_id] = ($winning_vendor_counts[$vendor_id] ?? 0) + 1;
            }
        }

        if (empty($selected_items)) {
            return false;
        }

        $winning_vendor_id = 0;
        if (!empty($winning_vendor_counts)) {
            arsort($winning_vendor_counts);
            $winning_vendor_id = (int) array_key_first($winning_vendor_counts);
        }

        $this->save_abstract($pr_id, [
            'department_id' => (int) ($this->get_request($pr_id)->department_id ?? 0),
            'abstract_number' => trim((string) ($existing->abstract_number ?? '')) !== ''
                ? $existing->abstract_number
                : $this->preview_document_number('abstract', $pr_id),
            'prepared_at' => $existing->prepared_at ?? ($rfq->signing_ready_at ?? date('Y-m-d H:i:s')),
            'winning_vendor_id' => $winning_vendor_id,
            'status' => in_array((string) ($existing->status ?? ''), ['for_signature', 'completed'], true)
                ? (string) $existing->status
                : 'for_signature',
            'remarks' => trim((string) ($existing->remarks ?? '')) !== ''
                ? $existing->remarks
                : 'Auto-generated from finalized RFQ recommendation.',
            'signatory_preset_id' => (int) ($existing->signatory_preset_id ?? 0),
        ], $selected_items);

        return true;
    }

    public function save_abstract($pr_id, array $data, array $selected_items)
    {
        $rfq = $this->get_rfq_by_pr($pr_id);
        $existing = $this->get_abstract_by_pr($pr_id);
        $preset_id = (int) ($data['signatory_preset_id'] ?? 0);
        $signatories_json = $existing->signatories_json ?? null;
        if ($preset_id > 0) {
            $preset = $this->get_abstract_signatory_preset($preset_id);
            if ($preset) {
                $signatories_json = $this->build_signatory_snapshot_json($preset->signatories_json, (int) ($data['department_id'] ?? 0));
            }
        }
        $payload = [
            'pr_id' => $pr_id,
            'rfq_id' => $rfq ? (int) $rfq->id : null,
            'abstract_number' => trim($data['abstract_number'] ?? ''),
            'prepared_at' => !empty($data['prepared_at']) ? $data['prepared_at'] : null,
            'winning_vendor_id' => !empty($data['winning_vendor_id']) ? (int) $data['winning_vendor_id'] : null,
            'status' => trim($data['status'] ?? 'draft'),
            'remarks' => trim($data['remarks'] ?? ''),
            'signatory_preset_id' => $preset_id ?: null,
            'signatories_json' => $signatories_json,
        ];

        if ($existing) {
            $this->db->where('id', $existing->id)->update(db_prefix() . 'pr_abstracts', $payload);
            $abstract_id = (int) $existing->id;
        } else {
            $this->db->insert(db_prefix() . 'pr_abstracts', $payload);
            $abstract_id = (int) $this->db->insert_id();
        }

        $this->db->where('abstract_id', $abstract_id)->delete(db_prefix() . 'pr_abstract_items');

        foreach ($selected_items as $pr_item_id => $quotation_item_id) {
            $quotation_item_id = (int) $quotation_item_id;
            $pr_item_id = (int) $pr_item_id;
            if ($quotation_item_id <= 0 || $pr_item_id <= 0) {
                continue;
            }

            $row = $this->db->select('qi.*, q.vendor_id')
                ->from(db_prefix() . 'pr_vendor_quotation_items qi')
                ->join(db_prefix() . 'pr_vendor_quotations q', 'q.id = qi.quotation_id', 'inner')
                ->where('qi.id', $quotation_item_id)
                ->get()
                ->row();

            if (!$row) {
                continue;
            }

            $this->db->insert(db_prefix() . 'pr_abstract_items', [
                'abstract_id' => $abstract_id,
                'pr_item_id' => $pr_item_id,
                'quotation_item_id' => $quotation_item_id,
                'vendor_id' => (int) $row->vendor_id,
                'offer_description' => $row->offer_description,
                'unit_price' => (float) $row->unit_price,
                'is_selected' => 1,
            ]);
        }

        return $abstract_id;
    }

    public function get_award_by_pr($pr_id)
    {
        return $this->db->select('a.*, ' . $this->get_vendor_name_column('v') . ' AS company_name', false)
            ->from(db_prefix() . 'pr_awards a')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = a.vendor_id', 'left')
            ->where('a.pr_id', $pr_id)
            ->get()
            ->row_object();
    }

    public function save_award($pr_id, array $data)
    {
        $existing = $this->get_award_by_pr($pr_id);
        $abstract = $this->get_abstract_by_pr($pr_id);
        $payload = [
            'pr_id' => $pr_id,
            'abstract_id' => $abstract ? (int) $abstract->id : null,
            'vendor_id' => (int) ($data['vendor_id'] ?? 0),
            'award_amount' => (float) ($data['award_amount'] ?? 0),
            'award_status' => trim($data['award_status'] ?? 'draft'),
            'awarded_at' => !empty($data['awarded_at']) ? $data['awarded_at'] : null,
            'remarks' => trim($data['remarks'] ?? ''),
        ];

        if ($existing) {
            $this->db->where('id', $existing->id)->update(db_prefix() . 'pr_awards', $payload);
            return (int) $existing->id;
        }

        $this->db->insert(db_prefix() . 'pr_awards', $payload);
        return (int) $this->db->insert_id();
    }

    public function get_purchase_order_by_pr($pr_id)
    {
        $row = $this->db->select('po.*, ' . $this->get_vendor_name_column('v') . ' AS company_name', false)
            ->from(db_prefix() . 'pr_purchase_orders po')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->where('po.pr_id', $pr_id)
            ->get()
            ->row_object();

        if ($row) {
            $row = $this->ensure_purchase_order_signatory_snapshot($row);
        }

        return $row;
    }

    public function get_purchase_order_items($po_id)
    {
        return $this->db->where('po_id', $po_id)
            ->get(db_prefix() . 'pr_purchase_order_items')
            ->result_object();
    }

    public function save_purchase_order($pr_id, array $data)
    {
        $existing = $this->get_purchase_order_by_pr($pr_id);
        $quotation_id = !empty($data['quotation_id']) ? (int) $data['quotation_id'] : null;
        $po_number = trim((string) ($data['po_number'] ?? ''));
        if ($po_number === '') {
            $po_number = $this->generate_document_number('po', $pr_id);
        }
        $signatories_json = $existing->signatories_json ?? $this->build_purchase_order_signatory_snapshot_json((int) $pr_id);
        $payload = [
            'pr_id' => $pr_id,
            'vendor_id' => (int) ($data['vendor_id'] ?? 0),
            'quotation_id' => $quotation_id,
            'po_number' => $po_number,
            'po_date' => !empty($data['po_date']) ? $data['po_date'] : null,
            'mode_of_procurement' => trim($data['mode_of_procurement'] ?? ''),
            'status' => trim($data['status'] ?? 'draft'),
            'remarks' => trim($data['remarks'] ?? ''),
            'signatories_json' => $signatories_json,
            'total_amount' => 0,
        ];

        if ($existing) {
            $this->db->where('id', $existing->id)->update(db_prefix() . 'pr_purchase_orders', $payload);
            $po_id = (int) $existing->id;
        } else {
            $this->db->insert(db_prefix() . 'pr_purchase_orders', $payload);
            $po_id = (int) $this->db->insert_id();
        }

        $this->db->where('po_id', $po_id)->delete(db_prefix() . 'pr_purchase_order_items');

        $total = 0;
        if ($quotation_id) {
            $quotation_items = $this->db->select('qi.*, pi.item_name, pi.description, pi.unit')
                ->from(db_prefix() . 'pr_vendor_quotation_items qi')
                ->join(db_prefix() . 'pr_request_items pi', 'pi.id = qi.pr_item_id', 'left')
                ->where('qi.quotation_id', $quotation_id)
                ->get()
                ->result();

            foreach ($quotation_items as $item) {
                $total += (float) $item->total_price;
                $this->db->insert(db_prefix() . 'pr_purchase_order_items', [
                    'po_id' => $po_id,
                    'pr_item_id' => $item->pr_item_id,
                    'item_name' => $item->item_name ?: mb_strimwidth((string) $item->offer_description, 0, 250, ''),
                    'description' => $item->offer_description ?: $item->description,
                    'quantity' => $item->quantity,
                    'unit' => $item->unit,
                    'unit_price' => $item->unit_price,
                    'total_price' => $item->total_price,
                ]);
            }
        }

        $this->db->where('id', $po_id)
            ->update(db_prefix() . 'pr_purchase_orders', ['total_amount' => $total]);

        return $po_id;
    }

    protected function ensure_purchase_order_signatory_snapshot($purchase_order)
    {
        if (!$purchase_order || !empty($purchase_order->signatories_json) || empty($purchase_order->pr_id) || !$this->db->field_exists('signatories_json', db_prefix() . 'pr_purchase_orders')) {
            return $purchase_order;
        }

        $signatories_json = $this->build_purchase_order_signatory_snapshot_json((int) $purchase_order->pr_id);
        if (empty($signatories_json)) {
            return $purchase_order;
        }

        $this->db->where('id', (int) $purchase_order->id)
            ->update(db_prefix() . 'pr_purchase_orders', ['signatories_json' => $signatories_json]);
        $purchase_order->signatories_json = $signatories_json;

        return $purchase_order;
    }

    protected function build_purchase_order_signatory_snapshot_json($pr_id)
    {
        if (!$this->db->field_exists('signatories_json', db_prefix() . 'pr_purchase_orders')) {
            return null;
        }

        $pr = $this->get_request((int) $pr_id);
        if (!$pr) {
            return null;
        }

        $history = $this->get_approval_history((int) $pr_id);
        $method_code = !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
        $snapshot = [
            'method' => $this->get_procurement_method($method_code),
        ];
        $signatories = $this->resolve_document_signatories('po', $pr, $snapshot, $history);

        return $this->encode_signatory_snapshot($signatories);
    }

    protected function refresh_pending_route_assignments($pr_id, $pr = null)
    {
        $pr_id = (int) $pr_id;
        $pr = $pr ?: $this->get_request($pr_id);
        if (!$pr) {
            return;
        }

        foreach ($this->get_workflow_routes($pr_id) as $route) {
            if (in_array((string) ($route->status ?? 'pending'), ['completed', 'skipped'], true)) {
                continue;
            }

            $resolution = $this->get_workflow_route_resolution([
                'assigned_role' => $route->assigned_role,
                'stage_code' => $route->stage_code,
                'target_program_id' => $route->target_program_id ?? null,
                'target_office_id' => $route->target_office_id ?? null,
                'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
                'target_capability' => $route->target_capability ?? '',
                'resolution_mode' => $route->resolution_mode ?? 'auto',
                'target_staff_id' => $route->target_staff_id ?? null,
                'manual_override_staff_ids' => ($route->resolution_mode ?? 'auto') === 'manual_override'
                    ? array_map('intval', (array) ($route->assigned_staff_ids ?? []))
                    : (!empty($route->target_staff_id) ? [(int) $route->target_staff_id] : []),
            ], $pr);

            $new_staff_ids = array_map('intval', (array) ($resolution['assigned_staff_ids'] ?? []));
            $current_staff_ids = array_map('intval', (array) ($route->assigned_staff_ids ?? []));
            sort($new_staff_ids);
            sort($current_staff_ids);

            if (
                $new_staff_ids !== $current_staff_ids
                || (string) ($route->resolution_source ?? '') !== (string) ($resolution['resolution_source'] ?? '')
                || (string) ($route->resolution_note ?? '') !== (string) ($resolution['resolution_note'] ?? '')
            ) {
                $this->update_workflow_route((int) $route->id, [
                    'assigned_staff_ids' => $new_staff_ids,
                    'assigned_vendor_id' => $route->assigned_vendor_id ?? null,
                    'status' => $route->status ?? 'pending',
                    'remarks' => $route->remarks ?? '',
                    'target_program_id' => $route->target_program_id ?? null,
                    'target_office_id' => $route->target_office_id ?? null,
                    'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
                    'target_capability' => $route->target_capability ?? '',
                    'resolution_mode' => $route->resolution_mode ?? 'auto',
                    'target_staff_id' => $route->target_staff_id ?? null,
                    'resolution_source' => (string) ($resolution['resolution_source'] ?? ''),
                    'resolution_note' => (string) ($resolution['resolution_note'] ?? ''),
                ]);
            }
        }
    }

    public function sync_pr_workflow_from_records($pr_id, $staff_id = null)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;

        // This remains the authoritative workflow reconciliation path; the PR page now uses a lighter read model after sync.
        // Backfill legacy step and route statuses based on old approval history / current_stage
        $pr_for_backfill = $this->get_request($pr_id);
        if ($pr_for_backfill) {
            $this->ensure_workflow_routes($pr_id, $pr_for_backfill->procurement_type ?: 'svp');
            $this->backfill_approval_stage_steps($pr_for_backfill);
            $this->backfill_legacy_route_statuses($pr_id, $pr_for_backfill);
            $this->refresh_pending_route_assignments($pr_id, $pr_for_backfill);
            $this->normalize_workflow_route_statuses($pr_id);
            $this->sync_workflow_steps_from_routes($pr_id);
            $this->backfill_post_bac_workflow_state($pr_id, $pr_for_backfill);
        }

        $rfq_state = $this->get_document_validation_state($pr_id, 'rfq');
        $quotation_state = $this->get_document_validation_state($pr_id, 'quotation');
        $abstract_state = $this->get_document_validation_state($pr_id, 'abstract');
        $award_state = $this->get_document_validation_state($pr_id, 'award');
        $po_state = $this->get_document_validation_state($pr_id, 'po');
        $ors_state = $this->get_document_validation_state($pr_id, 'ors');
        $bur_state = $this->get_document_validation_state($pr_id, 'bur');
        $dv_state = $this->get_document_validation_state($pr_id, 'dv');
        $iar_state = $this->get_document_validation_state($pr_id, 'iar');
        $ris_state = $this->get_document_validation_state($pr_id, 'ris');
        $philgeps_attachment_state = $this->get_document_validation_state($pr_id, 'philgeps_attachment');
        $step21_state = $this->get_step21_validation_state($pr_id);

        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'rfq_creation',
            ['philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation', 'award_selection', 'purchase_order', 'po_approver'],
            !empty($rfq_state['draft_complete']),
            $staff_id,
            'RFQ draft header is still incomplete from saved records.'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'philgeps_posting',
            ['rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation', 'award_selection', 'purchase_order', 'po_approver'],
            !empty($rfq_state['philgeps_complete']),
            $staff_id,
            'PhilGEPS posting is not yet marked complete.',
            'manual_reopened'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'rfq_serving',
            ['canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation', 'award_selection', 'purchase_order', 'po_approver'],
            !empty($rfq_state['recipients_complete']),
            $staff_id,
            'RFQ served tracking is still incomplete because the required vendor recipients are not yet finalized.'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'canvass',
            ['supplier_consultation', 'quotation_opening', 'abstract_preparation', 'award_selection', 'purchase_order', 'po_approver'],
            !empty($rfq_state['canvass_manual_complete']) || !empty($rfq_state['review_complete']),
            $staff_id,
            'Procurement buyer canvass was reopened by the assigned workflow actor.',
            'manual_reopened'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'quotation_opening',
            ['abstract_preparation', 'award_selection', 'purchase_order', 'po_approver'],
            !empty($quotation_state['is_complete']),
            $staff_id,
            'Supplier quotations are still incomplete from saved records.'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'abstract_preparation',
            ['award_selection', 'purchase_order', 'po_approver'],
            !empty($rfq_state['review_complete']),
            $staff_id,
            'Abstract of Quotations evaluation is still incomplete.'
        );
        // Signature-incomplete rewind: covers all steps up to po_approver
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'award_selection',
            ['end_user_final_sign', 'chief_procurement_sign', 'purchase_order', 'po_approver'],
            !empty($rfq_state['signature_complete']),
            $staff_id,
            'Abstract of Quotations signature chain is still incomplete.',
            'reopened'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'end_user_final_sign',
            ['chief_procurement_sign', 'purchase_order', 'po_approver'],
            !empty($rfq_state['signature_complete']),
            $staff_id,
            'Abstract of Quotations signature chain is still incomplete.'
        );
        $this->rewind_current_step_if_prerequisite_incomplete(
            $pr_id,
            'chief_procurement_sign',
            ['purchase_order', 'po_approver'],
            !empty($rfq_state['signature_complete']),
            $staff_id,
            'Abstract of Quotations signature chain is still incomplete.'
        );

        if (!empty($rfq_state['draft_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'rfq_creation', $staff_id, 'RFQ draft completed.');
        }
        if (!empty($rfq_state['philgeps_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'philgeps_posting', $staff_id, 'PhilGEPS posting recorded.');
        }
        if (!empty($rfq_state['recipients_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'rfq_serving', $staff_id, 'RFQ vendor recipients recorded.');
        }
        if (!empty($rfq_state['canvass_manual_complete']) || !empty($rfq_state['review_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'canvass', $staff_id, 'Procurement buyer canvass completed.');
        }
        if (!empty($rfq_state['review_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'supplier_consultation', $staff_id, 'Supplier consultation completed from RFQ review.');
        }
        if (!empty($quotation_state['is_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'quotation_opening', $staff_id, 'Opening of quotations completed from supplier quotation records.');
        }
        if (!empty($rfq_state['review_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'abstract_preparation', $staff_id, 'Abstract of Quotations evaluation finalized.');
        }
        $award_selection_ready = !empty($rfq_state['philgeps_record_complete']) && !empty($rfq_state['signature_complete']);
        if ($award_selection_ready) {
            $this->complete_workflow_step_if_current($pr_id, 'award_selection', $staff_id, 'Award tagging requirements and RFQ signatures completed.');
        } elseif (!empty($award_state['is_complete']) && !empty($rfq_state['signature_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'award_selection', $staff_id, 'Award selection recorded after RFQ signatures were completed.');
        } elseif (!empty($rfq_state['signature_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'award_selection', $staff_id, 'Abstract of Quotations fully signed — award selection confirmed.');
        }
        if (!empty($rfq_state['signature_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'end_user_final_sign', $staff_id, 'End User signature confirmed through Abstract of Quotations signing chain.');
        }
        if (!empty($rfq_state['signature_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'chief_procurement_sign', $staff_id, 'Chief of Procurement signature confirmed through Abstract of Quotations signing chain.');
        }
        if (!empty($po_state['is_complete']) && !empty($rfq_state['signature_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'purchase_order', $staff_id, 'Purchase order prepared.');
        }
        if (!empty($po_state['approved_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'po_approver', $staff_id, 'Purchase order approved.');
        }

        if (!empty($ors_state['is_complete']) || !empty($bur_state['is_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'budget_office', $staff_id, 'Budget document completed.');
        }
        if (!empty($dv_state['is_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'accounting_or_fms', $staff_id, 'Disbursement voucher completed.');
        }
        if (!empty($iar_state['is_complete']) && !empty($ris_state['is_complete']) && !empty($dv_state['is_complete'])) {
            $this->complete_workflow_step_if_current($pr_id, 'internal_audit', $staff_id, 'Inventory delivery documents completed.');
        }

        $this->auto_complete_notification_steps($pr_id, $staff_id, !empty($step21_state['is_complete']));
        $this->sync_request_stage_from_workflow($pr_id);

        return true;
    }

    protected function rewind_current_step_if_prerequisite_incomplete($pr_id, $target_step_code, array $downstream_step_codes, $is_ready, $staff_id = null, $remarks = '', $action = 'reopened')
    {
        if ($is_ready) {
            return false;
        }

        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current || !in_array((string) $current->step_code, $downstream_step_codes, true)) {
            return false;
        }

        $target = $this->db->where('pr_id', (int) $pr_id)
            ->where('step_code', (string) $target_step_code)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row_object();

        if (!$target) {
            return false;
        }

        $actor_id = $staff_id ? (int) $staff_id : 0;
        $this->mark_workflow_step_status((int) $current->id, 'pending', $actor_id, trim((string) $remarks), $action);
        $this->mark_workflow_step_status((int) $target->id, 'current', $actor_id, trim((string) $remarks), $action);

        if ($staff_id) {
            $this->add_activity_log(
                (int) $pr_id,
                (int) $target->id,
                (int) $staff_id,
                $this->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
                'system',
                $target->step_label . ': Re-opened because ' . trim((string) $remarks)
            );
        }

        return true;
    }

    public function get_financial_document_by_pr($pr_id, $document_type)
    {
        return $this->get_pr_document_domain_model()->get_financial_document_by_pr($pr_id, $document_type);
    }

    public function get_financial_document_items($document_id)
    {
        return $this->get_pr_document_domain_model()->get_financial_document_items($document_id);
    }

    public function save_financial_document($pr_id, $document_type, array $data, array $items = [])
    {
        return $this->get_pr_document_domain_model()->save_financial_document($pr_id, $document_type, $data, $items);
    }

    public function get_inventory_document_by_pr($pr_id, $document_type)
    {
        return $this->get_pr_document_domain_model()->get_inventory_document_by_pr($pr_id, $document_type);
    }

    public function get_inventory_document_items($document_id)
    {
        return $this->get_pr_document_domain_model()->get_inventory_document_items($document_id);
    }

    public function save_inventory_document($pr_id, $document_type, array $data, array $items = [])
    {
        return $this->get_pr_document_domain_model()->save_inventory_document($pr_id, $document_type, $data, $items);
    }

    public function sync_document_workflow_step($pr_id, $document_type, $status, $staff_id = null, $remarks = '')
    {
        return $this->get_pr_document_domain_model()->sync_document_workflow_step($pr_id, $document_type, $status, $staff_id, $remarks);
    }

    /**
     * Summarizes lifecycle checkpoints for the PR detail page and diagnostics widgets.
     */
    public function get_lifecycle_validation_summary($pr_id)
    {
        return $this->get_pr_view_read_domain_model()->get_lifecycle_validation_summary($pr_id);
    }

    /**
     * Evaluates the Step 21 award and PhilGEPS attachment requirements for the PR.
     */
    public function get_step21_validation_state($pr_id)
    {
        return $this->get_pr_view_read_domain_model()->get_step21_validation_state($pr_id);
    }

    /**
     * Evaluates the Step 23 VP/OUP acknowledgment status for the PR.
     */
    public function get_step23_validation_state($pr_id)
    {
        return $this->get_pr_view_read_domain_model()->get_step23_validation_state($pr_id);
    }

    /**
     * Builds the blocker summary shown near the current workflow step.
     */
    public function get_workflow_blocker_summary($pr_id, $staff_id = 0)
    {
        return $this->get_pr_view_read_domain_model()->get_workflow_blocker_summary($pr_id, $staff_id);
    }

    /**
     * Builds the document diagnostics matrix for PR detail and troubleshooting views.
     */
    public function get_pr_diagnostics_summary($pr_id, $staff_id = 0)
    {
        return $this->get_pr_view_read_domain_model()->get_pr_diagnostics_summary($pr_id, $staff_id);
    }

    /**
     * Provides the next-action troubleshooting checklist for regression and QA review.
     */
    public function get_pr_regression_guide($pr_id, $staff_id = 0)
    {
        return $this->get_pr_view_read_domain_model()->get_pr_regression_guide($pr_id, $staff_id);
    }

    /**
     * Aggregates diagnostics counters for summary cards on the PR detail page.
     */
    public function get_pr_diagnostics_totals($pr_id, $staff_id = 0)
    {
        return $this->get_pr_view_read_domain_model()->get_pr_diagnostics_totals($pr_id, $staff_id);
    }

    /**
     * Returns the diagnostics rows that deserve the most attention on the PR detail page.
     */
    public function get_pr_diagnostics_focus_rows($pr_id, $staff_id = 0)
    {
        return $this->get_pr_view_read_domain_model()->get_pr_diagnostics_focus_rows($pr_id, $staff_id);
    }

    protected function complete_workflow_step_if_current($pr_id, $step_code, $staff_id = null, $remarks = '')
    {
        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current || $current->step_code !== (string) $step_code) {
            return false;
        }

        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            $assigned = array_map('intval', (array) ($current->assigned_user_ids ?? []));
            $staff_id = !empty($assigned) ? (int) $assigned[0] : 0;
        }

        $this->mark_step_as_completed((int) $pr_id, (string) $step_code, $staff_id, 'record_sync', $remarks);
        $this->activate_next_pending_step((int) $pr_id);

        return true;
    }

    protected function auto_complete_notification_steps($pr_id, $staff_id = null, $philgeps_ready = true)
    {
        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current) {
            return false;
        }

        if ($current->step_code !== 'cashiers_office') {
            return false;
        }

        if (!$philgeps_ready) {
            return false;
        }

        $actor_id = (int) $staff_id;
        if ($actor_id <= 0) {
            $assigned_ids = array_map('intval', (array) ($current->assigned_user_ids ?? []));
            $actor_id = !empty($assigned_ids) ? (int) $assigned_ids[0] : 0;
        }

        $message = "Cashier's Office notified for cheque preparation.";
        if (!$this->activity_log_contains_message((int) $pr_id, $message)) {
            $this->add_activity_log(
                (int) $pr_id,
                (int) $current->id,
                $actor_id,
                $actor_id > 0 ? $this->get_primary_pr_role_code($actor_id, (int) $pr_id) : 'ROLE_CASHIER',
                'system',
                $message
            );
        }

        $this->mark_workflow_step_status((int) $current->id, 'completed', $actor_id, 'Notification-only step auto-completed.', 'notification_sent');
        $this->activate_next_pending_step((int) $pr_id);

        return true;
    }

    protected function activity_log_contains_message($pr_id, $message)
    {
        return $this->db->where('pr_id', (int) $pr_id)
            ->where('message', (string) $message)
            ->count_all_results(db_prefix() . 'pr_activity_log') > 0;
    }

    protected function is_step21_philgeps_document($document)
    {
        $haystack = strtolower(trim((string) (($document->document_label ?? '') . ' ' . ($document->file_name ?? ''))));
        if ($haystack === '') {
            return false;
        }

        $keywords = [
            'philgeps',
            'posting',
            'notice',
            'award attachment',
            'award_attachment',
            'posting proof',
            'posting_proof',
        ];

        foreach ($keywords as $keyword) {
            if (strpos($haystack, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::normalize_financial_document().
     */
    protected function normalize_financial_document($row, $document_type)
    {
        return $this->get_pr_document_domain_model()->normalize_financial_document($row, $document_type);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::normalize_inventory_document().
     */
    protected function normalize_inventory_document($row, $document_type)
    {
        return $this->get_pr_document_domain_model()->normalize_inventory_document($row, $document_type);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::generate_document_number().
     */
    protected function generate_document_number($document_type, $pr_id)
    {
        return $this->get_pr_document_domain_model()->generate_document_number($document_type, $pr_id);
    }

    public function preview_document_number($document_type, $pr_id)
    {
        return $this->get_pr_document_domain_model()->preview_document_number($document_type, $pr_id);
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_document_model::get_document_sequence().
     */
    protected function get_document_sequence($document_type, $year)
    {
        return $this->get_pr_document_domain_model()->get_document_sequence($document_type, $year);
    }

    public function get_pr_workflow_snapshot($pr_id)
    {
        $pr = $this->get_request($pr_id);
        if (!$pr) {
            return null;
        }

        $method_code = !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
        $this->ensure_workflow_routes($pr_id, $method_code);
        $rfq = $this->get_rfq_by_pr($pr_id);
        $abstract = $this->get_abstract_by_pr($pr_id);
        $award = $this->get_award_by_pr($pr_id);
        $purchase_order = $this->get_purchase_order_by_pr($pr_id);
        $ors = $this->get_financial_document_by_pr($pr_id, 'ors');
        $bur = $this->get_financial_document_by_pr($pr_id, 'bur');
        $dv = $this->get_financial_document_by_pr($pr_id, 'dv');
        $iar = $this->get_inventory_document_by_pr($pr_id, 'iar');
        $ris = $this->get_inventory_document_by_pr($pr_id, 'ris');

        return [
            'pr' => $pr,
            'method' => $this->get_procurement_method($method_code),
            'items' => $this->get_items($pr_id),
            'vendors' => $this->get_vendors(),
            'workflow_steps' => $this->get_pr_workflow_steps($pr_id),
            'current_workflow_step' => $this->get_current_workflow_step($pr_id),
            'deadline_summary' => $this->get_pr_deadline_summary($pr_id),
            'workflow_routes' => $this->get_workflow_routes($pr_id),
            'rfq' => $rfq,
            'rfq_recipients' => $rfq ? $this->get_rfq_recipients($rfq->id) : [],
            'rfq_twg_assignments' => $rfq ? $this->get_rfq_twg_assignments((int) $rfq->id) : [],
            'rfq_philgeps_attachments' => $rfq ? $this->get_rfq_attachments((int) $rfq->id, 'philgeps') : [],
            'quotations' => $this->get_quotations_for_pr($pr_id),
            'abstract' => $abstract,
            'abstract_items' => $abstract ? $this->get_abstract_items($abstract->id) : [],
            'award' => $award,
            'purchase_order' => $purchase_order,
            'purchase_order_items' => $purchase_order ? $this->get_purchase_order_items($purchase_order->id) : [],
            'ors' => $ors,
            'bur' => $bur,
            'dv' => $dv,
            'iar' => $iar,
            'ris' => $ris,
            'ors_items' => $ors ? $this->get_financial_document_items((int) $ors->id) : [],
            'bur_items' => $bur ? $this->get_financial_document_items((int) $bur->id) : [],
            'dv_items' => $dv ? $this->get_financial_document_items((int) $dv->id) : [],
            'iar_items' => $iar ? $this->get_inventory_document_items((int) $iar->id) : [],
            'ris_items' => $ris ? $this->get_inventory_document_items((int) $ris->id) : [],
        ];
    }

    protected function upsert_vendor_product_offer($vendor_id, $product_name, $unit_price, $offered_at)
    {
        $table = db_prefix() . 'pr_vendor_products';
        $existing = $this->db->where('vendor_id', $vendor_id)
            ->where('product_name', $product_name)
            ->get($table)
            ->row();

        $history_line = trim(date('Y-m-d', strtotime($offered_at)) . ': ' . number_format((float) $unit_price, 2));

        if ($existing) {
            $notes = trim((string) $existing->offer_history_notes);
            $notes = $notes !== '' ? $notes . PHP_EOL . $history_line : $history_line;
            $this->db->where('id', $existing->id)->update($table, [
                'last_offered_price' => $unit_price,
                'last_offered_at' => $offered_at,
                'offer_history_notes' => $notes,
            ]);
            return;
        }

        $this->db->insert($table, [
            'vendor_id' => $vendor_id,
            'product_name' => $product_name,
            'last_offered_price' => $unit_price,
            'last_offered_at' => $offered_at,
            'offer_history_notes' => $history_line,
        ]);
    }

    /**
     * Loads workflow routes with assignment and gate-state details for a PR.
     */
    public function get_workflow_routes($pr_id)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_routes($pr_id);
    }

    /**
     * Ensures persisted workflow routes match the PR's active procurement method.
     */
    public function ensure_workflow_routes($pr_id, $method_code)
    {
        return $this->get_pr_workflow_domain_model()->ensure_workflow_routes($pr_id, $method_code);
    }

    protected function get_default_workflow_preset_stage_targets($method_code)
    {
        $method_code = trim((string) $method_code);
        if ($method_code === '') {
            return [];
        }

        $preset = $this->db->select('id')
            ->from(db_prefix() . 'pr_workflow_presets')
            ->where('method_code', $method_code)
            ->where('is_default', 1)
            ->where('is_active', 1)
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        if (!$preset) {
            return [];
        }

        $rows = $this->db->select('stage_code, target_program_id, target_office_id, target_hierarchy_role_code, target_capability, resolution_mode, target_staff_id')
            ->from(db_prefix() . 'pr_workflow_preset_stage_assignments')
            ->where('preset_id', (int) $preset->id)
            ->order_by('sort_order', 'ASC')
            ->get()
            ->result();

        $targets = [];
        foreach ($rows as $row) {
            $stage_code = (string) ($row->stage_code ?? '');
            if ($stage_code === '') {
                continue;
            }
            if (!isset($targets[$stage_code])) {
                $targets[$stage_code] = [
                    'target_program_id' => isset($row->target_program_id) && $row->target_program_id !== null ? (int) $row->target_program_id : null,
                    'target_office_id' => isset($row->target_office_id) && $row->target_office_id !== null ? (int) $row->target_office_id : null,
                    'target_hierarchy_role_code' => trim((string) ($row->target_hierarchy_role_code ?? '')) ?: null,
                    'target_capability' => trim((string) ($row->target_capability ?? '')) ?: null,
                    'resolution_mode' => $this->normalize_workflow_resolution_mode((string) ($row->resolution_mode ?? 'auto')),
                ];
            }

            if (!empty($row->target_staff_id)) {
                $targets[$stage_code]['resolution_mode'] = 'manual_override';
            }
        }

        return $targets;
    }

    /**
     * Updates a workflow route together with its assignments and status metadata.
     */
    public function update_workflow_route($route_id, array $data)
    {
        return $this->get_pr_workflow_domain_model()->update_workflow_route($route_id, $data);
    }

    /**
     * Loads a single workflow route row by its identifier.
     */
    public function get_workflow_route($route_id)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_route($route_id);
    }

    /**
     * Returns the gated route view row for a specific PR route.
     */
    public function get_workflow_route_gate_state($pr_id, $route_id)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_route_gate_state($pr_id, $route_id);
    }

    /**
     * Lists active workflow presets for routing setup and application screens.
     */
    public function get_workflow_presets($method_code = null)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_presets($method_code);
    }

    /**
     * Loads a single active workflow preset definition.
     */
    public function get_workflow_preset($preset_id)
    {
        return $this->get_pr_workflow_domain_model()->get_workflow_preset($preset_id);
    }

    /**
     * Applies a workflow preset to a PR and refreshes route assignments from its target rules.
     */
    public function apply_workflow_preset($pr_id, $preset_id, $actor_staff_id = null)
    {
        return $this->get_pr_workflow_domain_model()->apply_workflow_preset($pr_id, $preset_id, $actor_staff_id);
    }

    public function is_staff_assigned_to_route($route_id, $staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $table = db_prefix() . 'pr_workflow_route_staff';
        if ($this->db->table_exists($table)) {
            $count = $this->db->where('route_id', (int) $route_id)
                ->where('staff_id', (int) $staff_id)
                ->count_all_results($table);
            if ($count > 0) {
                return true;
            }
        }

        $route = $this->db->select('assigned_staff_id')
            ->where('id', (int) $route_id)
            ->get(db_prefix() . 'pr_workflow_routes')
            ->row();

        return $route && (int) $route->assigned_staff_id === (int) $staff_id;
    }

    public function is_staff_assigned_to_pr_route($pr_id, $staff_id)
    {
        $routes = $this->db->select('id')
            ->where('pr_id', (int) $pr_id)
            ->get(db_prefix() . 'pr_workflow_routes')
            ->result_object();

        foreach ($routes as $route) {
            if ($this->is_staff_assigned_to_route((int) $route->id, (int) $staff_id)) {
                return true;
            }
        }

        return false;
    }

    public function get_pending_route_requests_for_staff($staff_id)
    {
        $route_staff_table = db_prefix() . 'pr_workflow_route_staff';
        if (!$this->db->table_exists($route_staff_table)) {
            return [];
        }

        $rows = $this->db->distinct()
            ->select('pr.id, pr.created_at')
            ->from(db_prefix() . 'pr_requests pr')
            ->join(db_prefix() . 'pr_workflow_routes r', 'r.pr_id = pr.id', 'inner')
            ->join($route_staff_table . ' rs', 'rs.route_id = r.id', 'left')
            ->group_start()
                ->where('rs.staff_id', (int) $staff_id)
                ->or_where('r.assigned_staff_id', (int) $staff_id)
            ->group_end()
            ->where_in('r.status', ['pending', 'in_progress', 'returned'])
            ->where('pr.overall_status !=', PR_STATUS_REJECTED)
            ->order_by('pr.created_at', 'DESC')
            ->get()
            ->result_object();

        $ids = array_map(function ($row) {
            return (int) $row->id;
        }, $rows);

        if (empty($ids)) {
            return [];
        }

        $requests = [];
        $route_state_by_pr = [];
        foreach ($ids as $pr_id) {
            $routes = $this->get_workflow_routes($pr_id);
            foreach ($routes as $route) {
                if (!empty($route->is_current_route) && in_array((int) $staff_id, array_map('intval', (array) ($route->assigned_staff_ids ?? [])), true)) {
                    $route_state_by_pr[$pr_id] = true;
                    break;
                }
            }
        }

        $request_rows = $this->get_requests(['ids' => $ids]);
        foreach ($request_rows as $row) {
            if (!empty($route_state_by_pr[(int) $row->id])) {
                $requests[] = $row;
            }
        }

        return $requests;
    }

    public function get_staff_signature($staff_id)
    {
        return $this->get_pr_document_domain_model()->get_staff_signature($staff_id);
    }

    public function save_staff_signature($staff_id, array $data)
    {
        return $this->get_pr_document_domain_model()->save_staff_signature($staff_id, $data);
    }

    public function delete_staff_signature($staff_id)
    {
        return $this->get_pr_document_domain_model()->delete_staff_signature($staff_id);
    }

    protected function ensure_hierarchy_schema()
    {
        return $this->get_pr_schema_domain_model()->ensure_hierarchy_schema();
    }

    protected function seed_default_hierarchy_structure()
    {
        return $this->get_pr_schema_domain_model()->seed_default_hierarchy_structure();
    }

    protected function backfill_hierarchy_from_procurement_roles()
    {
        return $this->get_pr_schema_domain_model()->backfill_hierarchy_from_procurement_roles();
    }

    protected function ensure_extended_schema()
    {
        return $this->get_pr_schema_domain_model()->ensure_extended_schema();
    }

    protected function seed_procurement_method_blueprints()
    {
        return $this->get_pr_schema_domain_model()->seed_procurement_method_blueprints();
    }

    protected function seed_workflow_presets()
    {
        return $this->get_pr_schema_domain_model()->seed_workflow_presets();
    }

    public function seed_default_printable_configs()
    {
        return $this->get_pr_schema_domain_model()->seed_default_printable_configs();
    }

    public function seed_default_signatory_presets()
    {
        return $this->get_pr_schema_domain_model()->seed_default_signatory_presets();
    }

    protected function ensure_hierarchy_schema_legacy_unused()
    {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_programs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `program_code` VARCHAR(100) NOT NULL,
                `program_name` VARCHAR(255) NOT NULL,
                `parent_program_id` INT(11) NULL,
                `description` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `parent_program_id` (`parent_program_id`),
                UNIQUE KEY `program_code` (`program_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_hierarchy_roles` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `role_code` VARCHAR(100) NOT NULL,
                `role_label` VARCHAR(255) NOT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `role_code` (`role_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_offices` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `office_key` VARCHAR(120) NULL,
                `office_name` VARCHAR(255) NOT NULL,
                `department_id` INT(11) NULL,
                `description` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `department_id` (`department_id`),
                KEY `office_key` (`office_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_program_offices` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `program_id` INT(11) NOT NULL,
                `office_id` INT(11) NOT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `program_office_unique` (`program_id`,`office_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_staff_office_assignments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `staff_id` INT(11) NOT NULL,
                `office_id` INT(11) NOT NULL,
                `hierarchy_role_code` VARCHAR(100) NOT NULL,
                `custom_title` VARCHAR(255) NULL,
                `reports_to_staff_id` INT(11) NULL,
                `effective_from` DATE NULL,
                `effective_to` DATE NULL,
                `can_process_ppmp` TINYINT(1) NOT NULL DEFAULT 1,
                `can_process_pr` TINYINT(1) NOT NULL DEFAULT 1,
                `can_approve_ppmp` TINYINT(1) NOT NULL DEFAULT 1,
                `can_approve_pr` TINYINT(1) NOT NULL DEFAULT 1,
                `can_sign_documents` TINYINT(1) NOT NULL DEFAULT 1,
                `can_be_requestor` TINYINT(1) NOT NULL DEFAULT 1,
                `force_requestor_signing` TINYINT(1) NOT NULL DEFAULT 1,
                `can_access_rfq_workspace` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `notes` TEXT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `staff_id` (`staff_id`),
                KEY `office_id` (`office_id`),
                KEY `hierarchy_role_code` (`hierarchy_role_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_hierarchy_overrides` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `override_label` VARCHAR(255) NOT NULL,
                `role_code` VARCHAR(100) NOT NULL,
                `program_id` INT(11) NULL,
                `office_id` INT(11) NULL,
                `department_id` INT(11) NULL,
                `document_type` VARCHAR(100) NOT NULL DEFAULT '',
                `step_code` VARCHAR(100) NOT NULL DEFAULT '',
                `min_abc` DECIMAL(15,2) NULL,
                `max_abc` DECIMAL(15,2) NULL,
                `target_staff_id` INT(11) NULL,
                `target_hierarchy_role_code` VARCHAR(100) NOT NULL DEFAULT '',
                `notes` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `role_code` (`role_code`),
                KEY `program_id` (`program_id`),
                KEY `office_id` (`office_id`),
                KEY `department_id` (`department_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
        ];

        foreach ($queries as $query) {
            $this->db->query($query);
        }

        $program_table = db_prefix() . 'pr_programs';
        if ($this->db->table_exists($program_table) && !$this->db->field_exists('parent_program_id', $program_table)) {
            $this->db->query("ALTER TABLE `{$program_table}` ADD `parent_program_id` INT(11) NULL AFTER `program_name`");
            $this->db->query("ALTER TABLE `{$program_table}` ADD KEY `parent_program_id` (`parent_program_id`)");
        }

        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $assignment_fields = [
            'can_process_ppmp' => "ALTER TABLE `{$assignment_table}` ADD `can_process_ppmp` TINYINT(1) NOT NULL DEFAULT 1 AFTER `effective_to`",
            'can_process_pr' => "ALTER TABLE `{$assignment_table}` ADD `can_process_pr` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_process_ppmp`",
            'can_approve_ppmp' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_ppmp` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_process_pr`",
            'can_approve_pr' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_pr` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_approve_ppmp`",
            'can_sign_documents' => "ALTER TABLE `{$assignment_table}` ADD `can_sign_documents` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_approve_pr`",
            'can_be_requestor' => "ALTER TABLE `{$assignment_table}` ADD `can_be_requestor` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_sign_documents`",
            'force_requestor_signing' => "ALTER TABLE `{$assignment_table}` ADD `force_requestor_signing` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_be_requestor`",
            'can_access_rfq_workspace' => "ALTER TABLE `{$assignment_table}` ADD `can_access_rfq_workspace` TINYINT(1) NOT NULL DEFAULT 0 AFTER `force_requestor_signing`",
            'can_create_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_create_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_access_rfq_workspace`",
            'can_approve_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_create_purchase_order`",
            'can_view_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_view_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_approve_purchase_order`",
        ];
        if ($this->db->table_exists($assignment_table)) {
            foreach ($assignment_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $assignment_table)) {
                    $this->db->query($alter_query);
                }
            }
        }

        $preset_stage_table = db_prefix() . 'pr_workflow_preset_stage_assignments';
        $preset_stage_fields = [
            'target_program_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_program_id` INT(11) NULL AFTER `assigned_vendor_id`",
            'target_office_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_office_id` INT(11) NULL AFTER `target_program_id`",
            'target_hierarchy_role_code' => "ALTER TABLE `{$preset_stage_table}` ADD `target_hierarchy_role_code` VARCHAR(80) NULL AFTER `target_office_id`",
            'target_capability' => "ALTER TABLE `{$preset_stage_table}` ADD `target_capability` VARCHAR(50) NULL AFTER `target_hierarchy_role_code`",
            'resolution_mode' => "ALTER TABLE `{$preset_stage_table}` ADD `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto' AFTER `target_capability`",
            'target_staff_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_staff_id` INT(11) NULL AFTER `resolution_mode`",
        ];
        if ($this->db->table_exists($preset_stage_table)) {
            foreach ($preset_stage_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $preset_stage_table)) {
                    $this->db->query($alter_query);
                }
            }
        }

        $route_table = db_prefix() . 'pr_workflow_routes';
        $route_fields = [
            'target_program_id' => "ALTER TABLE `{$route_table}` ADD `target_program_id` INT(11) NULL AFTER `assigned_vendor_id`",
            'target_office_id' => "ALTER TABLE `{$route_table}` ADD `target_office_id` INT(11) NULL AFTER `target_program_id`",
            'target_hierarchy_role_code' => "ALTER TABLE `{$route_table}` ADD `target_hierarchy_role_code` VARCHAR(80) NULL AFTER `target_office_id`",
            'target_capability' => "ALTER TABLE `{$route_table}` ADD `target_capability` VARCHAR(50) NULL AFTER `target_hierarchy_role_code`",
            'resolution_mode' => "ALTER TABLE `{$route_table}` ADD `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto' AFTER `target_capability`",
            'target_staff_id' => "ALTER TABLE `{$route_table}` ADD `target_staff_id` INT(11) NULL AFTER `resolution_mode`",
            'resolution_source' => "ALTER TABLE `{$route_table}` ADD `resolution_source` VARCHAR(80) NULL AFTER `target_staff_id`",
            'resolution_note' => "ALTER TABLE `{$route_table}` ADD `resolution_note` TEXT NULL AFTER `resolution_source`",
        ];
        if ($this->db->table_exists($route_table)) {
            foreach ($route_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $route_table)) {
                    $this->db->query($alter_query);
                }
            }
        }

        $request_flag_table = db_prefix() . 'pr_request_flags';
        $request_flag_charset = $this->db->char_set ?: 'utf8mb4';
        if (!$this->db->table_exists($request_flag_table)) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `{$request_flag_table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `flag_key` VARCHAR(120) NOT NULL,
                `flag_value` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_staff_flag_key` (`pr_id`,`staff_id`,`flag_key`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$request_flag_charset};");
        }
    }

    protected function seed_default_hierarchy_structure_legacy_unused()
    {
        $programs = [
            ['GASS', 'GASS PROGRAM', 'General Administration and Support Services', 10],
            ['ACADEMIC', 'ACADEMIC', 'Academic program hierarchy', 20],
            ['UBAC', 'UBAC', 'University President / UBAC hierarchy', 30],
            ['VPAA', 'VPAA', 'Business affairs hierarchy', 40],
            ['RIE', 'RESEARCH INNOVATION AND EXTENSION', 'Research, innovation, and extension hierarchy', 50],
        ];
        foreach ($programs as $program) {
            if (!$this->db->where('program_code', $program[0])->count_all_results(db_prefix() . 'pr_programs')) {
                $this->db->insert(db_prefix() . 'pr_programs', [
                    'program_code' => $program[0],
                    'program_name' => $program[1],
                    'description' => $program[2],
                    'sort_order' => $program[3],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $ubac_program_id = (int) $this->db->select('id')->from(db_prefix() . 'pr_programs')->where('program_code', 'UBAC')->get()->row('id');
        if ($ubac_program_id > 0) {
            $this->db->where_in('program_code', ['GASS', 'ACADEMIC', 'VPAA', 'RIE'])
                ->where('(parent_program_id IS NULL OR parent_program_id = 0)', null, false)
                ->update(db_prefix() . 'pr_programs', ['parent_program_id' => $ubac_program_id]);
        }

        $roles = [
            ['staff', 'Staff', 10],
            ['focal_person', 'Focal Person', 20],
            ['office_head', 'Office Head', 30],
            ['director', 'Dean / Director', 40],
            ['vp_program', 'Vice President / Program Lead', 50],
            ['president', 'University President', 60],
        ];
        foreach ($roles as $role) {
            if (!$this->db->where('role_code', $role[0])->count_all_results(db_prefix() . 'pr_hierarchy_roles')) {
                $this->db->insert(db_prefix() . 'pr_hierarchy_roles', [
                    'role_code' => $role[0],
                    'role_label' => $role[1],
                    'sort_order' => $role[2],
                    'is_active' => 1,
                ]);
            }
        }

        $program_ids = [];
        foreach ($this->get_hierarchy_programs() as $program) {
            $program_ids[$program->program_code] = (int) $program->id;
        }

        $offices = [
            ['administrative_services_office', 'Administrative Services Office', $this->find_procurement_department_id_by_name('Administrative Services'), ['GASS'], 10],
            ['procurement_office', 'Procurement Office', $this->find_procurement_department_id_by_name('Procurement'), ['GASS'], 20],
            ['bac_secretariat_office', 'BAC Secretariat Office', $this->find_procurement_department_id_by_name('BAC Secretariat'), ['GASS'], 30],
            ['accounting_office', 'Accounting Office', $this->find_procurement_department_id_by_name('Accounting'), ['GASS'], 40],
            ['budget_office', 'Budget Office', $this->find_procurement_department_id_by_name('Budget'), ['GASS'], 50],
            ['office_of_the_university_president', 'Office of the University President', $this->find_procurement_department_id_by_name('University President'), ['UBAC'], 60],
        ];

        foreach ($offices as $office) {
            $existing = $this->db->where('office_key', $office[0])->get(db_prefix() . 'pr_offices')->row_object();
            if ($existing) {
                $office_id = (int) $existing->id;
            } else {
                $this->db->insert(db_prefix() . 'pr_offices', [
                    'office_key' => $office[0],
                    'office_name' => $office[1],
                    'department_id' => $office[2] ?: null,
                    'sort_order' => $office[4],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $office_id = (int) $this->db->insert_id();
            }

            $program_ids_for_office = [];
            foreach ($office[3] as $program_code) {
                if (!empty($program_ids[$program_code])) {
                    $program_ids_for_office[] = (int) $program_ids[$program_code];
                }
            }
            $this->sync_hierarchy_office_programs($office_id, $program_ids_for_office);
        }

        $seed_staff = [
            ['Cheryl', 'Ramos', 'administrative_services_office', 'director', 'Director, Administrative Services'],
            ['Ariel', 'Mactal', 'administrative_services_office', 'vp_program', 'VP for Administration'],
            ['Ravelina', 'Velasco', 'office_of_the_university_president', 'vp_program', 'VP for Academic Affairs'],
            ['Evaristo', 'Abella', 'office_of_the_university_president', 'president', 'University President'],
            ['Karenina', 'Romualdo', 'office_of_the_university_president', 'vp_program', 'VP for Business Affairs'],
            ['Emmanuel', 'Cruz', 'office_of_the_university_president', 'vp_program', 'VP for Research, Innovation and Extension'],
            ['Ronnie', 'Gutierrez', 'procurement_office', 'office_head', 'Chief of Procurement'],
            ['Ronnie', 'Gutierrez', 'bac_secretariat_office', 'office_head', 'Chief of Procurement'],
            ['Jonjon', 'Licudan', 'procurement_office', 'focal_person', 'Procurement Office Focal Person'],
            ['Raymond', 'Gelacio', 'bac_secretariat_office', 'focal_person', 'BAC Secretariat Office Focal Person'],
        ];

        foreach ($seed_staff as $seed_row) {
            $staff_id = $this->find_staff_id_by_name($seed_row[0], $seed_row[1]);
            $office_id = $this->find_hierarchy_office_id_by_key($seed_row[2]);
            if ($staff_id <= 0 || $office_id <= 0) {
                continue;
            }

            $exists = $this->db->where('staff_id', $staff_id)
                ->where('office_id', $office_id)
                ->where('hierarchy_role_code', $seed_row[3])
                ->count_all_results(db_prefix() . 'pr_staff_office_assignments');
            if ($exists) {
                continue;
            }

            $this->db->insert(db_prefix() . 'pr_staff_office_assignments', [
                'staff_id' => $staff_id,
                'office_id' => $office_id,
                'hierarchy_role_code' => $seed_row[3],
                'custom_title' => $seed_row[4],
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $gass_program_id = (int) ($program_ids['GASS'] ?? 0);
        $admin_services_office_id = $this->find_hierarchy_office_id_by_key('administrative_services_office');
        $vp_admin_id = $this->find_staff_id_by_name('Ariel', 'Mactal');
        $director_admin_id = $this->find_staff_id_by_name('Cheryl', 'Ramos');

        $override_rows = [
            ['GASS Below 50k Approving Official', 'ROLE_APPROVING_OFFICIAL', $gass_program_id, $admin_services_office_id, null, '', '', 0, 49999.99, $director_admin_id, '', 10],
            ['GASS 50k Above VP Signer', 'ROLE_VP_ADMIN', $gass_program_id, $admin_services_office_id, null, '', '', 50000, null, $vp_admin_id, '', 20],
        ];
        foreach ($override_rows as $override) {
            if (!$this->db->where('override_label', $override[0])->count_all_results(db_prefix() . 'pr_hierarchy_overrides')) {
                $this->db->insert(db_prefix() . 'pr_hierarchy_overrides', [
                    'override_label' => $override[0],
                    'role_code' => $override[1],
                    'program_id' => $override[2] ?: null,
                    'office_id' => $override[3] ?: null,
                    'department_id' => $override[4] ?: null,
                    'document_type' => $override[5],
                    'step_code' => $override[6],
                    'min_abc' => $override[7],
                    'max_abc' => $override[8],
                    'target_staff_id' => $override[9] ?: null,
                    'target_hierarchy_role_code' => $override[10],
                    'sort_order' => $override[11],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    protected function backfill_hierarchy_from_procurement_roles_legacy_unused()
    {
        $table = db_prefix() . 'procurement_roles';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $rows = $this->db->where('is_active', 1)->get($table)->result_object();
        foreach ($rows as $row) {
            $assignment = [
                'staff_id' => (int) $row->staff_id,
                'office_id' => $this->resolve_backfill_office_id($row),
                'hierarchy_role_code' => $this->map_procurement_role_to_hierarchy_role((string) $row->role_type),
                'custom_title' => ucwords(str_replace('_', ' ', (string) $row->role_type)),
                'reports_to_staff_id' => null,
                'is_active' => 1,
            ];

            if ($assignment['office_id'] <= 0 || $assignment['hierarchy_role_code'] === '') {
                continue;
            }

            $exists = $this->db->where('staff_id', $assignment['staff_id'])
                ->where('office_id', $assignment['office_id'])
                ->where('hierarchy_role_code', $assignment['hierarchy_role_code'])
                ->count_all_results(db_prefix() . 'pr_staff_office_assignments');
            if ($exists > 0) {
                continue;
            }

            $assignment['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert(db_prefix() . 'pr_staff_office_assignments', $assignment);
        }
    }

    public function sync_hierarchy_office_programs($office_id, array $program_ids)
    {
        $table = db_prefix() . 'pr_program_offices';
        $office_id = (int) $office_id;
        $program_ids = array_values(array_unique(array_filter(array_map('intval', $program_ids))));

        $this->db->where('office_id', $office_id)->delete($table);
        foreach ($program_ids as $program_id) {
            $this->db->insert($table, [
                'program_id' => (int) $program_id,
                'office_id' => $office_id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::find_staff_id_by_name().
     */
    public function find_staff_id_by_name($first, $last)
    {
        return $this->get_pr_hierarchy_domain_model()->find_staff_id_by_name($first, $last);
    }

    public function find_procurement_department_id_by_name($keyword)
    {
        $table = db_prefix() . 'procurement_departments';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $row = $this->db->select('id')
            ->from($table)
            ->like('name', trim((string) $keyword))
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        return $row ? (int) $row->id : 0;
    }

    public function find_hierarchy_office_id_by_key($office_key)
    {
        $row = $this->db->select('id')
            ->from(db_prefix() . 'pr_offices')
            ->where('office_key', trim((string) $office_key))
            ->get()
            ->row();

        return $row ? (int) $row->id : 0;
    }

    public function map_procurement_role_to_hierarchy_role($role_type)
    {
        $map = [
            'end_user' => 'staff',
            'dept_head' => 'office_head',
            'procurement_buyer' => 'buyer',
            'bac_secretariat' => 'staff',
            'fund_verification' => 'staff',
            'fms' => 'staff',
            'vp_admin' => 'vp_program',
            'vp_academic' => 'vp_program',
            'vp_business' => 'vp_program',
            'vp_research' => 'vp_program',
            'president' => 'president',
        ];

        return $map[(string) $role_type] ?? '';
    }

    public function resolve_backfill_office_id($proc_role_row)
    {
        $role_type = (string) ($proc_role_row->role_type ?? '');
        $department_id = (int) ($proc_role_row->department_id ?? 0);

        if ($department_id > 0) {
            $office = $this->db->select('id')
                ->from(db_prefix() . 'pr_offices')
                ->where('department_id', $department_id)
                ->get()
                ->row();
            if ($office) {
                return (int) $office->id;
            }
        }

        $role_office_map = [
            'bac_secretariat' => 'bac_secretariat_office',
            'fund_verification' => 'budget_office',
            'fms' => 'accounting_office',
            'vp_admin' => 'administrative_services_office',
            'president' => 'office_of_the_university_president',
        ];

        if (!empty($role_office_map[$role_type])) {
            return $this->find_hierarchy_office_id_by_key($role_office_map[$role_type]);
        }

        return 0;
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_access_model::get_role_assignments().
     */
    protected function get_role_assignments($staff_id, $role_type)
    {
        return $this->get_pr_access_domain_model()->get_role_assignments($staff_id, $role_type);
    }

    protected function apply_ppmp_item_balance(&$row, array $balance_map)
    {
        $key = (($row->type ?? 'supplemental') === 'special' ? 'supplemental' : ($row->type ?? 'supplemental')) . ':' . (int) $row->id;
        $requested = isset($balance_map[$key]) ? (float) $balance_map[$key]['requested_quantity'] : 0;
        $pr_count = isset($balance_map[$key]) ? (int) $balance_map[$key]['pr_count'] : 0;
        $original = (float) ($row->quantity ?? 0);

        $row->requested_quantity = $requested;
        $row->remaining_quantity = max(0, $original - $requested);
        $row->available_quantity = $row->remaining_quantity;
        $row->pr_participation_count = $pr_count;
        $row->is_fully_requested = $row->remaining_quantity <= 0 ? 1 : 0;
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_access_model::has_role_for_department().
     */
    protected function has_role_for_department($staff_id, $role_type, $department_id = null)
    {
        return $this->get_pr_access_domain_model()->has_role_for_department($staff_id, $role_type, $department_id);
    }

    protected function ensure_purchase_request_bridge($ppmp_id, $staff_id, $purpose = '')
    {
        $table = db_prefix() . 'procurement_purchase_requests';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $row = $this->db->where('ppmp_id', $ppmp_id)->get($table)->row();
        if ($row) {
            return $row;
        }

        $insert = [
            'ppmp_id' => $ppmp_id,
            'staff_id' => $staff_id,
            'purpose' => $purpose,
            'status' => 'draft',
        ];

        if ($this->db->field_exists('pur_request_id', $table)) {
            $insert['pur_request_id'] = null;
        }

        $this->db->insert($table, $insert);

        return $this->db->where('ppmp_id', $ppmp_id)->get($table)->row();
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::ensure_extended_schema_legacy_unused().
     */
    protected function ensure_extended_schema_legacy_unused()
    {
        return $this->get_pr_legacy_domain_model()->ensure_extended_schema_legacy_unused();
    }

    protected function get_staff_position_select($alias = 's')
    {
        return $this->db->field_exists('position', db_prefix() . 'staff')
            ? "{$alias}.position AS staff_position"
            : '"" AS staff_position';
    }

    /**
     * Exposes the vendor display-name SQL fragment to workflow reads without duplicating alias logic.
     */
    public function workflow_bridge_get_vendor_name_column($alias = 'v')
    {
        return $this->get_vendor_name_column($alias);
    }

    /**
     * Exposes grouped route-staff assignments to the workflow domain model.
     */
    public function workflow_bridge_get_workflow_route_staff_map(array $route_ids)
    {
        return $this->get_workflow_route_staff_map($route_ids);
    }

    /**
     * Applies route gate-state decoration through the facade's shared workflow helper.
     */
    public function workflow_bridge_apply_workflow_route_gate_state(array $routes)
    {
        return $this->apply_workflow_route_gate_state($routes);
    }

    /**
     * Exposes workflow route assignee resolution to the workflow domain model.
     */
    public function workflow_bridge_get_workflow_route_resolution(array $route_like, $pr = null)
    {
        return $this->get_workflow_route_resolution($route_like, $pr);
    }

    /**
     * Exposes pending-route assignment refresh to the workflow domain model.
     */
    public function workflow_bridge_refresh_pending_route_assignments($pr_id, $pr = null)
    {
        return $this->refresh_pending_route_assignments($pr_id, $pr);
    }

    /**
     * Exposes shared cache invalidation so workflow mutations clear facade-managed caches too.
     */
    public function workflow_bridge_clear_pr_runtime_cache($pr_id)
    {
        return $this->clear_pr_runtime_cache($pr_id);
    }

    protected function get_vendor_name_column($alias = 'v')
    {
        return $this->db->field_exists('company_name', db_prefix() . 'pr_vendors')
            ? "{$alias}.company_name"
            : "{$alias}.vendor_name";
    }

    protected function get_vendor_contact_person_select($alias = 'v')
    {
        return $this->db->field_exists('contact_person', db_prefix() . 'pr_vendors')
            ? "{$alias}.contact_person"
            : '""';
    }

    protected function get_vendor_select_columns($alias = 'v')
    {
        return implode(', ', [
            "{$alias}.*",
            $this->get_vendor_name_column($alias) . ' AS company_name',
            $this->get_vendor_contact_person_select($alias) . ' AS contact_person',
        ]);
    }

    protected function get_workflow_route_staff_map(array $route_ids)
    {
        $map = [];
        if (empty($route_ids)) {
            return $map;
        }

        $table = db_prefix() . 'pr_workflow_route_staff';
        if (!$this->db->table_exists($table)) {
            return $map;
        }

        $rows = $this->db->select('rs.route_id, rs.staff_id, s.firstname, s.lastname')
            ->from($table . ' rs')
            ->join(db_prefix() . 'staff s', 's.staffid = rs.staff_id', 'left')
            ->where_in('rs.route_id', $route_ids)
            ->order_by('s.firstname', 'ASC')
            ->order_by('s.lastname', 'ASC')
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $map[(int) $row->route_id][] = $row;
        }

        return $map;
    }

    protected function apply_workflow_route_gate_state(array $routes)
    {
        $blocking_stage_name = null;
        $current_open_found = false;

        foreach ($routes as $route) {
            $status = (string) ($route->status ?? 'pending');
            $is_terminal = in_array($status, ['completed', 'skipped'], true);

            $route->is_terminal = $is_terminal ? 1 : 0;
            $route->is_current_route = 0;
            $route->is_unlocked = 0;
            $route->blocking_stage_name = $blocking_stage_name;

            if ($is_terminal) {
                $route->is_unlocked = 1;
                continue;
            }

            if (!$current_open_found) {
                $route->is_unlocked = 1;
                $route->is_current_route = 1;
                $route->blocking_stage_name = null;
                $current_open_found = true;
                $blocking_stage_name = $route->stage_name;
            } else {
                $route->blocking_stage_name = $blocking_stage_name;
            }
        }

        return $routes;
    }

    protected function normalize_workflow_route_statuses($pr_id)
    {
        $routes = $this->get_workflow_routes($pr_id);
        foreach ($routes as $route) {
            $status = (string) ($route->status ?? 'pending');

            if (!empty($route->is_terminal)) {
                continue;
            }

            if (!empty($route->is_current_route) && $status === 'pending') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'in_progress']);
                continue;
            }

            if (empty($route->is_unlocked) && $status === 'in_progress') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'pending']);
            }
        }
    }

    protected function save_workflow_route_staff($route_id, array $staff_ids)
    {
        $table = db_prefix() . 'pr_workflow_route_staff';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->where('route_id', (int) $route_id)->delete($table);
        foreach ($staff_ids as $staff_id) {
            $this->db->insert($table, [
                'route_id' => (int) $route_id,
                'staff_id' => (int) $staff_id,
            ]);
        }

        return true;
    }

    protected function get_default_staff_ids_for_route($route, $pr = null)
    {
        $resolution = $this->get_workflow_route_resolution([
            'assigned_role' => $route->assigned_role ?? null,
            'stage_code' => $route->stage_code ?? '',
            'target_program_id' => $route->target_program_id ?? null,
            'target_office_id' => $route->target_office_id ?? null,
            'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
            'target_capability' => $route->target_capability ?? '',
            'resolution_mode' => $route->resolution_mode ?? 'auto',
            'target_staff_id' => $route->target_staff_id ?? null,
            'manual_override_staff_ids' => [],
        ], $pr);

        return array_map('intval', (array) ($resolution['assigned_staff_ids'] ?? []));
    }

    protected function get_default_staff_ids_for_assigned_role($assigned_role, $department_id = null, $pr = null)
    {
        $role_code = $this->map_role_code_from_stage_role($assigned_role);
        if (empty($role_code)) {
            return [];
        }

        $capability = $this->map_stage_role_to_hierarchy_capability($assigned_role);

        $resolved = $this->resolve_role_staff_context($role_code, $department_id, [
            'pr_id' => (int) ($pr->id ?? 0),
            'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
            'abc_amount' => isset($pr->abc_amount) ? (float) $pr->abc_amount : null,
            'document_type' => '',
            'step_code' => '',
            'capability' => $capability,
        ]);

        if (!empty($resolved['staff_id'])) {
            $staff_id = (int) $resolved['staff_id'];
            // For fallback resolutions (tblprocurement_roles), capability filter was not
            // applied in the query. Apply it now as a post-check against participation tags.
            if (($resolved['source'] ?? '') !== 'hierarchy' && !$this->staff_passes_capability_check($staff_id, $capability)) {
                return [];
            }
            return [$staff_id];
        }

        return [];
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_hierarchy_model::staff_passes_capability_check().
     */
    public function staff_passes_capability_check($staff_id, $capability)
    {
        return $this->get_pr_hierarchy_domain_model()->staff_passes_capability_check($staff_id, $capability);
    }

    protected function map_stage_role_to_procurement_role($assigned_role)
    {
        $map = [
            'bac_secretariat' => 'bac_secretariat',
            'dept_head' => 'dept_head',
            'vp_admin' => 'vp_admin',
            'fms' => 'fms',
            'accounting_office' => 'fms',
            'budget_office' => 'fund_verification',
            'end_user' => 'end_user',
            'president' => 'president',
            'cashier' => 'cashier',
        ];

        return $map[$assigned_role] ?? null;
    }

    public function map_stage_role_to_hierarchy_capability($assigned_role)
    {
        $map = [
            'bac_secretariat' => 'process_pr',
            'procurement_buyer' => 'process_pr',
            'buyer' => 'process_pr',
            'buyers_clerk' => 'process_pr',
            'dept_head' => 'approve_pr',
            'vp_admin' => 'approve_pr',
            'president' => 'approve_pr',
            'accounting_office' => 'process_pr',
            'budget_office' => 'process_pr',
            'fms' => 'process_pr',
            'internal_audit' => 'process_pr',
            'gpso' => 'process_pr',
            'twg' => 'process_pr',
            'cashier' => 'process_pr',
            'end_user' => 'requestor',
        ];

        return $map[$assigned_role] ?? 'process_pr';
    }

    protected function seed_procurement_method_blueprints_legacy_unused()
    {
        $table = db_prefix() . 'pr_procurement_methods';
        if ($this->db->count_all($table) > 0) {
            return;
        }

        $methods = [
            ['agency_to_agency', 'Agency to Agency', 'Agency-only procurement and CLSU internal sourcing conditions.', 10, 0, 0, 0, 50000, 50000, 50000, 1, 0, 0, 0, 0, 0, 0, 0],
            ['direct_acquisition', 'Direct Acquisition', 'Direct acquisition for low-threshold goods with simplified supplier requirements.', 20, 0, 200000, 0, 50000, 50000, 50000, 1, 0, 1, 0, 1, 0, 0, 0],
            ['direct_contracting', 'Direct Contracting', 'Exclusive distributor or authorized seller procurement with direct-contracting requirements.', 30, 1000, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['direct_retail', 'Direct Retail / POL / Online Subscription / Airline Tickets', 'Direct retail purchase path including online subscriptions and airline tickets.', 40, 0, 0, 0, 50000, 50000, 50000, 0, 0, 1, 0, 0, 0, 0, 0],
            ['lease_property', 'Lease of Property & Venue', 'Lease workflow with inside/outside CLSU supplier and funding conditions.', 50, 0, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['scientific_media', 'Scientific / Artistic / Exclusive / Tech / Media Services', 'Specialized service procurement with service-provider compliance requirements.', 60, 2000, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['svp', 'Small Value Procurement', 'Small value procurement with reimbursement, RFQ, PhilGEPS, abstract, award, and PO flow.', 70, 1000, 200000, 200000, 50000, 50000, 50000, 1, 1, 1, 1, 1, 1, 1, 1],
        ];

        foreach ($methods as $method) {
            $this->db->insert($table, [
                'code' => $method[0],
                'name' => $method[1],
                'description' => $method[2],
                'sort_order' => $method[3],
                'reimbursement_threshold' => $method[4],
                'rfq_threshold' => $method[5],
                'philgeps_threshold' => $method[6],
                'accounting_threshold' => $method[7],
                'vp_admin_threshold' => $method[8],
                'award_threshold' => $method[9],
                'require_rfq' => $method[10],
                'require_abstract' => $method[11],
                'require_po' => $method[12],
                'require_philgeps' => $method[13],
                'require_vendor_quotation' => $method[14],
                'require_notice_of_award' => $method[15],
                'require_end_user_final_sign' => $method[16],
                'require_chief_procurement_sign' => $method[17],
            ]);
        }

        $stageRows = [
            ['svp', 'pr_draft', 'End User PR Draft', 10, 'end_user', 'approval', 1, 1, 0],
            ['svp', 'dept_head_review', 'Department Head Approval', 20, 'dept_head', 'approval', 1, 1, 0],
            ['svp', 'bac_review', 'BAC Secretariat Review / Mode Determination', 30, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'rfq_creation', 'RFQ Creation', 40, 'procurement_buyer', 'workflow', 1, 0, 0],
            ['svp', 'philgeps_posting', 'PhilGEPS Posting', 50, 'bac_secretariat', 'workflow', 1, 0, 1],
            ['svp', 'rfq_serving', 'RFQ Serving to Vendors', 60, 'procurement_buyer', 'workflow', 1, 0, 1],
            ['svp', 'canvass', 'Procurement Buyer Canvass', 70, 'procurement_buyer', 'workflow', 1, 0, 1],
            ['svp', 'supplier_consultation', 'Supplier / Contractor Consultation', 80, 'procurement_buyer', 'workflow', 1, 0, 1],
            ['svp', 'quotation_opening', 'Opening of Quotations', 90, 'procurement_buyer', 'workflow', 1, 0, 1],
            ['svp', 'abstract_preparation', 'Abstract of Quotations', 100, 'procurement_buyer', 'workflow', 1, 0, 0],
            ['svp', 'award_selection', 'Winning Supplier / Award Tagging and Requestor Confirmation', 110, 'bac_secretariat', 'workflow', 1, 1, 0],
            ['svp', 'end_user_final_sign', 'End User Final Signature', 120, 'end_user', 'approval', 1, 1, 0],
            ['svp', 'chief_procurement_sign', 'Chief of Procurement Signature', 130, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'purchase_order', 'Purchase Order Preparation', 140, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['svp', 'po_approver', 'Purchase Order Approving Officer', 150, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'budget_office', 'Budget Office ORS/BURS', 160, 'budget_office', 'workflow', 1, 0, 1],
            ['svp', 'accounting_or_fms', 'Accounting Office / FMS Review', 170, 'accounting_office', 'workflow', 1, 0, 1],
            ['svp', 'internal_audit', 'Internal Audit Services', 180, 'internal_audit', 'workflow', 1, 0, 1],
            ['svp', 'vp_admin_or_admin', 'VP Admin / Administrative Office', 190, 'vp_admin', 'approval', 1, 1, 0],
            ['svp', 'goods_acceptance', 'Goods Acceptance & Inventory Documents', 195, 'gpso', 'workflow', 1, 0, 0],
            ['svp', 'cashiers_office', 'Cashier Preparation of Check', 200, 'cashier', 'workflow', 0, 0, 1],
            ['direct_acquisition', 'bac_review', 'BAC Review / Mode Determination', 10, 'bac_secretariat', 'approval', 1, 1, 0],
            ['direct_acquisition', 'rfq_creation', 'RFQ Creation', 20, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['direct_acquisition', 'supplier_consultation', 'Supplier / Contractor Consultant', 30, 'bac_secretariat', 'workflow', 1, 0, 1],
            ['direct_acquisition', 'purchase_order', 'Purchase Order', 40, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['direct_contracting', 'bac_review', 'BAC Review / Mode Determination', 10, 'bac_secretariat', 'approval', 1, 1, 0],
            ['direct_contracting', 'rfq_creation', 'RFQ Creation', 20, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['direct_contracting', 'abstract_preparation', 'Abstract Preparation', 30, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['direct_contracting', 'purchase_order', 'Purchase Order', 40, 'bac_secretariat', 'workflow', 1, 0, 0],
        ];

        foreach ($stageRows as $row) {
            $this->db->insert(db_prefix() . 'pr_method_stages', [
                'method_code' => $row[0],
                'stage_code' => $row[1],
                'stage_name' => $row[2],
                'stage_order' => $row[3],
                'assigned_role' => $row[4],
                'stage_kind' => $row[5],
                'is_returnable' => $row[6],
                'is_rejectable' => $row[7],
                'is_manual_status' => $row[8],
            ]);
        }

        $documentRows = [
            ['svp', 'rfq', 'Request for Quotation', 'Required whenever the SVP branch enters RFQ servicing.', 'if abc >= reimbursement threshold', 1, 10],
            ['svp', 'quotation', 'Vendor Quotation', 'At least one accepted quotation; at least three served RFQs when applicable.', 'if abc >= reimbursement threshold', 1, 20],
            ['svp', 'abstract', 'Abstract of Quotations', 'Required for quotation comparison and winning supplier selection.', 'if abstract enabled', 1, 30],
            ['svp', 'po', 'Purchase Order', 'Generated after all signatories and award tagging are completed.', 'if po required', 1, 40],
            ['direct_contracting', 'exclusive_distributor_proof', 'Exclusive Distributor / Authorized Seller Proof', 'Supports direct contracting qualification.', 'always', 1, 10],
            ['direct_retail', 'subscription_documents', 'Online Subscription Supporting Documents', 'Term of agreement, billing, and approval letters for online subscriptions.', 'if online subscription', 1, 10],
            ['scientific_media', 'service_compliance', 'Service Provider Compliance Documents', 'Mayor permit, PhilGEPS, and tax return rules for specialized services.', 'always', 1, 10],
        ];

        foreach ($documentRows as $row) {
            $this->db->insert(db_prefix() . 'pr_method_document_rules', [
                'method_code' => $row[0],
                'rule_code' => $row[1],
                'label' => $row[2],
                'description' => $row[3],
                'applies_when' => $row[4],
                'is_required' => $row[5],
                'sort_order' => $row[6],
            ]);
        }

        $workflowDefaults = [
            'pr_scope_default' => 'all',
            'pr_list_default_sort' => 'created_desc',
            'pr_list_default_per_page' => '10',
            'pr_svp_served_rfq_required' => '3',
            'pr_svp_quoted_rfq_required' => '1',
            'pr_enable_manual_canvass_status' => '1',
            'pr_enable_supplier_consultation_status' => '1',
            'pr_enable_quotation_opening_status' => '1',
            'eprocess_enabled' => '0',
            'rfq_number_format' => '{YY}-{####}',
            'ors_number_format' => 'ORS-{YEAR}-{SEQ}',
            'bur_number_format' => 'BUR-{YEAR}-{SEQ}',
            'duki_position' => 'below',
            'canvassing_deadline_days' => '7',
            'canvassing_warning_threshold_days' => '2',
            'philgeps_warning_threshold_days' => '2',
        ];

        foreach ($workflowDefaults as $key => $value) {
            $this->save_setting($key, $value, 'workflow');
        }

        $rfq_type_table = db_prefix() . 'pr_rfq_types';
        if ($this->db->table_exists($rfq_type_table) && $this->db->count_all($rfq_type_table) === 0) {
            $rfq_types = [
                ['Goods RFQ', 'Standard goods and supplies request for quotation.', 'print_goods', 10],
                ['Services RFQ', 'Service-oriented request for quotation.', 'print_services', 20],
                ['Infrastructure RFQ', 'Infrastructure or works quotation format.', 'print_infra', 30],
            ];

            foreach ($rfq_types as $type) {
                $this->db->insert($rfq_type_table, [
                    'rfq_type_name' => $type[0],
                    'description' => $type[1],
                    'print_view' => $type[2],
                    'sort_order' => $type[3],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $workflow_condition_table = db_prefix() . 'pr_workflow_conditions';
        if ($this->db->table_exists($workflow_condition_table) && $this->db->count_all($workflow_condition_table) === 0) {
            $defaults = [
                ['SVP Reimbursement Route', 'svp', '', 0, 999.99, '', 0, 'end_user_final_sign', null, 10, 1],
                ['SVP Standard RFQ Route', 'svp', '', 1000, 199999.99, '', 0, 'rfq_creation', null, 20, 1],
                ['SVP PhilGEPS Route', 'svp', '', 200000, null, '', 0, 'philgeps_posting', null, 30, 1],
                ['Emergency Process Route', 'svp', '', 0, null, '', 1, 'budget_office', '{"note":"Bypass canvassing when e-process is enabled"}', 40, 1],
            ];

            foreach ($defaults as $row) {
                $this->db->insert($workflow_condition_table, [
                    'condition_label' => $row[0],
                    'method_code' => $row[1],
                    'fund_source_code' => $row[2],
                    'min_abc' => $row[3],
                    'max_abc' => $row[4],
                    'mode_code' => $row[5],
                    'is_eprocess' => $row[6],
                    'next_step_code' => $row[7],
                    'condition_json' => $row[8],
                    'sort_order' => $row[9],
                    'is_active' => $row[10],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    protected function seed_workflow_presets_legacy_unused()
    {
        $table = db_prefix() . 'pr_workflow_presets';
        if (!$this->db->table_exists($table) || $this->db->count_all($table) > 0) {
            return;
        }

        $presets = [
            [
                'method_code' => 'svp',
                'preset_code' => 'svp_standard_role_routing',
                'preset_name' => 'SVP Standard Routing',
                'description' => 'Auto-fills SVP stages using active role assignments where available.',
                'is_default' => 1,
                'is_active' => 1,
            ],
            [
                'method_code' => 'direct_acquisition',
                'preset_code' => 'direct_acquisition_standard',
                'preset_name' => 'Direct Acquisition Standard Routing',
                'description' => 'Prefills the common direct acquisition routing chain.',
                'is_default' => 1,
                'is_active' => 1,
            ],
        ];

        foreach ($presets as $preset_data) {
            $this->db->insert($table, $preset_data);
            $preset_id = (int) $this->db->insert_id();
            if (!$preset_id) {
                continue;
            }

            $sort_order = 10;
            foreach ($this->get_method_stage_map($preset_data['method_code']) as $stage) {
                $this->db->insert(db_prefix() . 'pr_workflow_preset_stage_assignments', [
                    'preset_id' => $preset_id,
                    'stage_code' => $stage['stage_code'],
                    'default_status' => 'pending',
                    'remarks' => 'Preset applied for ' . $stage['stage_name'] . '.',
                    'sort_order' => $sort_order,
                ]);
                $sort_order += 10;
            }
        }
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::patch_procurement_buyer_stage_roles().
     */
    public function patch_procurement_buyer_stage_roles()
    {
        return $this->get_pr_legacy_domain_model()->patch_procurement_buyer_stage_roles();
    }

    /**
     * Compatibility wrapper. Logic moved to Pr_legacy_model::backfill_goods_acceptance_steps().
     */
    public function backfill_goods_acceptance_steps()
    {
        return $this->get_pr_legacy_domain_model()->backfill_goods_acceptance_steps();
    }
}
