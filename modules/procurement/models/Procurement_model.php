<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement_model — Facade
 *
 * Thin wrapper that lazy-loads Ppmp_* domain sub-models and delegates every
 * public method to the correct sub-model. Controllers and helpers continue
 * calling methods on this class exactly as before — zero changes needed there.
 *
 * Sub-models follow the same pattern as the procurement_request module:
 * each sub-model has set_facade($this) so it can call back through the facade
 * for cross-domain operations.
 */
class Procurement_model extends App_Model
{
    // ─── Sub-model instances (lazy-loaded) ───────────────────────
    protected $ppmp_schema_model;
    protected $ppmp_settings_model;
    protected $ppmp_catalog_model;
    protected $ppmp_analytics_model;
    protected $ppmp_attachment_model;
    protected $ppmp_pr_model;
    protected $ppmp_common_item_model;
    protected $ppmp_role_model;
    protected $ppmp_item_review_model;
    protected $ppmp_item_model;
    protected $ppmp_approval_model;
    protected $ppmp_attention_model;
    protected $ppmp_core_model;
    protected $procurement_request_model;

    public function __construct()
    {
        parent::__construct();
        require_once(module_dir_path('procurement') . 'helpers/procurement_helper.php');
        $this->get_ppmp_schema_model()->ensure_role_permissions_schema();
    }

    // ─── Lazy-load getters ────────────────────────────────────────

    protected function get_ppmp_schema_model()
    {
        if (!$this->ppmp_schema_model) {
            $this->load->model('procurement/Ppmp_schema_model', 'ppmp_schema_model_inst');
            $this->ppmp_schema_model = get_instance()->ppmp_schema_model_inst;
            $this->ppmp_schema_model->set_facade($this);
        }
        return $this->ppmp_schema_model;
    }

    protected function get_ppmp_settings_model()
    {
        if (!$this->ppmp_settings_model) {
            $this->load->model('procurement/Ppmp_settings_model', 'ppmp_settings_model_inst');
            $this->ppmp_settings_model = get_instance()->ppmp_settings_model_inst;
            $this->ppmp_settings_model->set_facade($this);
        }
        return $this->ppmp_settings_model;
    }

    protected function get_ppmp_catalog_model()
    {
        if (!$this->ppmp_catalog_model) {
            $this->load->model('procurement/Ppmp_catalog_model', 'ppmp_catalog_model_inst');
            $this->ppmp_catalog_model = get_instance()->ppmp_catalog_model_inst;
            $this->ppmp_catalog_model->set_facade($this);
        }
        return $this->ppmp_catalog_model;
    }

    protected function get_ppmp_analytics_model()
    {
        if (!$this->ppmp_analytics_model) {
            $this->load->model('procurement/Ppmp_analytics_model', 'ppmp_analytics_model_inst');
            $this->ppmp_analytics_model = get_instance()->ppmp_analytics_model_inst;
            $this->ppmp_analytics_model->set_facade($this);
        }
        return $this->ppmp_analytics_model;
    }

    protected function get_ppmp_attachment_model()
    {
        if (!$this->ppmp_attachment_model) {
            $this->load->model('procurement/Ppmp_attachment_model', 'ppmp_attachment_model_inst');
            $this->ppmp_attachment_model = get_instance()->ppmp_attachment_model_inst;
            $this->ppmp_attachment_model->set_facade($this);
        }
        return $this->ppmp_attachment_model;
    }

    protected function get_ppmp_pr_model()
    {
        if (!$this->ppmp_pr_model) {
            $this->load->model('procurement/Ppmp_pr_model', 'ppmp_pr_model_inst');
            $this->ppmp_pr_model = get_instance()->ppmp_pr_model_inst;
            $this->ppmp_pr_model->set_facade($this);
        }
        return $this->ppmp_pr_model;
    }

    protected function get_ppmp_common_item_model()
    {
        if (!$this->ppmp_common_item_model) {
            $this->load->model('procurement/Ppmp_common_item_model', 'ppmp_common_item_model_inst');
            $this->ppmp_common_item_model = get_instance()->ppmp_common_item_model_inst;
            $this->ppmp_common_item_model->set_facade($this);
        }
        return $this->ppmp_common_item_model;
    }

    protected function get_ppmp_role_model()
    {
        if (!$this->ppmp_role_model) {
            $this->load->model('procurement/Ppmp_role_model', 'ppmp_role_model_inst');
            $this->ppmp_role_model = get_instance()->ppmp_role_model_inst;
            $this->ppmp_role_model->set_facade($this);
        }
        return $this->ppmp_role_model;
    }

    protected function get_ppmp_item_review_model()
    {
        if (!$this->ppmp_item_review_model) {
            $this->load->model('procurement/Ppmp_item_review_model', 'ppmp_item_review_model_inst');
            $this->ppmp_item_review_model = get_instance()->ppmp_item_review_model_inst;
            $this->ppmp_item_review_model->set_facade($this);
        }
        return $this->ppmp_item_review_model;
    }

    protected function get_ppmp_item_model()
    {
        if (!$this->ppmp_item_model) {
            $this->load->model('procurement/Ppmp_item_model', 'ppmp_item_model_inst');
            $this->ppmp_item_model = get_instance()->ppmp_item_model_inst;
            $this->ppmp_item_model->set_facade($this);
        }
        return $this->ppmp_item_model;
    }

    protected function get_ppmp_approval_model()
    {
        if (!$this->ppmp_approval_model) {
            $this->load->model('procurement/Ppmp_approval_model', 'ppmp_approval_model_inst');
            $this->ppmp_approval_model = get_instance()->ppmp_approval_model_inst;
            $this->ppmp_approval_model->set_facade($this);
        }
        return $this->ppmp_approval_model;
    }

    protected function get_ppmp_attention_model()
    {
        if (!$this->ppmp_attention_model) {
            $this->load->model('procurement/Ppmp_attention_model', 'ppmp_attention_model_inst');
            $this->ppmp_attention_model = get_instance()->ppmp_attention_model_inst;
            $this->ppmp_attention_model->set_facade($this);
        }
        return $this->ppmp_attention_model;
    }

    protected function get_ppmp_core_model()
    {
        if (!$this->ppmp_core_model) {
            $this->load->model('procurement/Ppmp_core_model', 'ppmp_core_model_inst');
            $this->ppmp_core_model = get_instance()->ppmp_core_model_inst;
            $this->ppmp_core_model->set_facade($this);
        }
        return $this->ppmp_core_model;
    }

    protected function get_procurement_request_model()
    {
        if (!$this->procurement_request_model) {
            $this->load->model('procurement_request/Procurement_request_model', 'procurement_request_model_inst');
            $this->procurement_request_model = get_instance()->procurement_request_model_inst;
        }
        return $this->procurement_request_model;
    }

    // ─── Core / PPMP CRUD ─────────────────────────────────────────

    public function normalize_ppmp_type($type)
    {
        return $this->get_ppmp_core_model()->normalize_ppmp_type($type);
    }

    public function get_ppmp_type_label($type)
    {
        return $this->get_ppmp_core_model()->get_ppmp_type_label($type);
    }

    public function get_staff_department_resolution($staff_id)
    {
        return $this->get_ppmp_core_model()->get_staff_department_resolution($staff_id);
    }

    public function preview_next_cost_center($department_id, $department_name = '')
    {
        return $this->get_ppmp_core_model()->preview_next_cost_center($department_id, $department_name);
    }

    public function validate_ppmp_payload(array $data, $existing_ppmp = null)
    {
        return $this->get_ppmp_core_model()->validate_ppmp_payload($data, $existing_ppmp);
    }

    public function get_ppmp($id = '', $filters = [])
    {
        return $this->get_ppmp_core_model()->get_ppmp($id, $filters);
    }

    /**
     * Lightweight owned-PPMP counter for sidebar badges and other requestor-owned summaries.
     */
    public function count_owned_ppmp($staff_id)
    {
        return $this->get_ppmp_core_model()->count_owned_ppmp($staff_id);
    }

    public function build_ppmp_list_query($filters = [])
    {
        return $this->get_ppmp_core_model()->build_ppmp_list_query($filters);
    }

    public function get_ppmp_paginated($filters = [], $page = 1, $per_page = 10, $sort = 'created_desc')
    {
        return $this->get_ppmp_core_model()->get_ppmp_paginated($filters, $page, $per_page, $sort);
    }

    public function get_pending_stage_filters_for_staff($staff_id)
    {
        return $this->get_ppmp_core_model()->get_pending_stage_filters_for_staff($staff_id);
    }

    public function create_ppmp($data)
    {
        return $this->get_ppmp_core_model()->create_ppmp($data);
    }

    public function update_ppmp($id, $data)
    {
        return $this->get_ppmp_core_model()->update_ppmp($id, $data);
    }

    public function delete_ppmp($id)
    {
        return $this->get_ppmp_core_model()->delete_ppmp($id);
    }

    public function recalculate_total($ppmp_id)
    {
        return $this->get_ppmp_core_model()->recalculate_total($ppmp_id);
    }

    public function log_global_ppmp_activity($ppmp_id, $message)
    {
        return $this->get_ppmp_core_model()->log_global_ppmp_activity($ppmp_id, $message);
    }

    public function get_ppmp_reference_label($ppmp)
    {
        return $this->get_ppmp_core_model()->get_ppmp_reference_label($ppmp);
    }

    // ─── Settings ─────────────────────────────────────────────────

    public function get_setting($key, $default = '')
    {
        return $this->get_ppmp_settings_model()->get_setting($key, $default);
    }

    public function save_setting($key, $value, $group = 'general')
    {
        return $this->get_ppmp_settings_model()->save_setting($key, $value, $group);
    }

    public function normalize_department_abbreviation($name)
    {
        return $this->get_ppmp_settings_model()->normalize_department_abbreviation($name);
    }

    public function ensure_department_abbreviation($department_id, $department_name = '')
    {
        return $this->get_ppmp_settings_model()->ensure_department_abbreviation($department_id, $department_name);
    }

    // ─── Catalog / Dropdowns ──────────────────────────────────────

    public function get_categories($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_categories($active_only);
    }

    public function get_general_descriptions($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_general_descriptions($active_only);
    }

    public function get_project_types($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_project_types($active_only);
    }

    public function get_procurement_modes($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_procurement_modes($active_only);
    }

    public function get_mode_documentary_requirements($mode_id, $active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_mode_documentary_requirements($mode_id, $active_only);
    }

    public function get_procurement_modes_with_requirements($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_procurement_modes_with_requirements($active_only);
    }

    public function get_fund_sources($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_fund_sources($active_only);
    }

    public function get_departments($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_departments($active_only);
    }

    public function get_project_titles($filters = [])
    {
        return $this->get_ppmp_catalog_model()->get_project_titles($filters);
    }

    public function get_project_title_prefixes($active_only = true)
    {
        return $this->get_ppmp_catalog_model()->get_project_title_prefixes($active_only);
    }

    public function resolve_default_general_description_id($ppmp_type = '')
    {
        return $this->get_ppmp_catalog_model()->resolve_default_general_description_id($ppmp_type);
    }

    public function find_project_title_by_name($name)
    {
        return $this->get_ppmp_catalog_model()->find_project_title_by_name($name);
    }

    public function capture_manual_project_title($title, $staff_id = 0)
    {
        return $this->get_ppmp_catalog_model()->capture_manual_project_title($title, $staff_id);
    }

    public function sync_project_title_catalog(array $data)
    {
        return $this->get_ppmp_catalog_model()->sync_project_title_catalog($data);
    }

    public function save_dropdown_item($table, $data)
    {
        return $this->get_ppmp_catalog_model()->save_dropdown_item($table, $data);
    }

    public function delete_dropdown_item($table, $id)
    {
        return $this->get_ppmp_catalog_model()->delete_dropdown_item($table, $id);
    }

    // ─── Roles & Permissions ──────────────────────────────────────

    public function get_roles($filters = [])
    {
        return $this->get_ppmp_role_model()->get_roles($filters);
    }

    public function get_staff_roles($staff_id)
    {
        return $this->get_ppmp_role_model()->get_staff_roles($staff_id);
    }

    public function get_role($id)
    {
        return $this->get_ppmp_role_model()->get_role($id);
    }

    public function has_role($staff_id, $role_type)
    {
        return $this->get_ppmp_role_model()->has_role($staff_id, $role_type);
    }

    public function assign_role($data)
    {
        return $this->get_ppmp_role_model()->assign_role($data);
    }

    public function update_role($id, $data)
    {
        return $this->get_ppmp_role_model()->update_role($id, $data);
    }

    public function remove_role($id)
    {
        return $this->get_ppmp_role_model()->remove_role($id);
    }

    public function can_act_on_ppmp($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_act_on_ppmp($ppmp, $staff_id);
    }

    public function can_bac_skip_stage($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_bac_skip_stage($ppmp, $staff_id);
    }

    public function can_resolve_unresolved_supplemental_items($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_resolve_unresolved_supplemental_items($ppmp, $staff_id);
    }

    public function staff_has_capability($staff_id, $capability, $role_types = [])
    {
        return $this->get_ppmp_role_model()->staff_has_capability($staff_id, $capability, $role_types);
    }

    public function can_access_module($staff_id)
    {
        return $this->get_ppmp_role_model()->can_access_module($staff_id);
    }

    public function can_view_ppmp($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_view_ppmp($ppmp, $staff_id);
    }

    public function can_view_ppmp_printable($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_view_ppmp_printable($ppmp, $staff_id);
    }

    public function can_create_ppmp($staff_id)
    {
        return $this->get_ppmp_role_model()->can_create_ppmp($staff_id);
    }

    public function can_edit_ppmp($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_edit_ppmp($ppmp, $staff_id);
    }

    public function can_delete_ppmp($ppmp, $staff_id)
    {
        return $this->get_ppmp_role_model()->can_delete_ppmp($ppmp, $staff_id);
    }

    public function get_ppmp_for_staff($staff_id, $mode = 'auto')
    {
        return $this->get_ppmp_role_model()->get_ppmp_for_staff($staff_id, $mode);
    }

    public function get_pending_for_staff($staff_id)
    {
        return $this->get_ppmp_role_model()->get_pending_for_staff($staff_id);
    }

    public function get_delegations($filters = [])
    {
        return $this->get_ppmp_role_model()->get_delegations($filters);
    }

    public function create_delegation($data)
    {
        return $this->get_ppmp_role_model()->create_delegation($data);
    }

    public function delete_delegation($id)
    {
        return $this->get_ppmp_role_model()->delete_delegation($id);
    }

    // ─── Item Review (Non-CSE / BAC) ──────────────────────────────

    public function normalize_item_review_payload(array $item)
    {
        return $this->get_ppmp_item_review_model()->normalize_item_review_payload($item);
    }

    public function ensure_ppmp_item_review_row($ppmp_item_id)
    {
        return $this->get_ppmp_item_review_model()->ensure_ppmp_item_review_row($ppmp_item_id);
    }

    public function add_ppmp_item_review_log($ppmp_id, $ppmp_item_id, $staff_id, $action_key, $message, array $context = [])
    {
        return $this->get_ppmp_item_review_model()->add_ppmp_item_review_log($ppmp_id, $ppmp_item_id, $staff_id, $action_key, $message, $context);
    }

    public function get_ppmp_item_review($ppmp_item_id)
    {
        return $this->get_ppmp_item_review_model()->get_ppmp_item_review($ppmp_item_id);
    }

    public function get_ppmp_item_review_logs($ppmp_item_id)
    {
        return $this->get_ppmp_item_review_model()->get_ppmp_item_review_logs($ppmp_item_id);
    }

    public function get_ppmp_unresolved_review_summary($ppmp_id)
    {
        return $this->get_ppmp_item_review_model()->get_ppmp_unresolved_review_summary($ppmp_id);
    }

    public function sync_ppmp_unresolved_item_summary($ppmp_id)
    {
        return $this->get_ppmp_item_review_model()->sync_ppmp_unresolved_item_summary($ppmp_id);
    }

    public function get_ppmp_pr_gate_state($ppmp, $staff_id)
    {
        return $this->get_ppmp_item_review_model()->get_ppmp_pr_gate_state($ppmp, $staff_id);
    }

    public function search_supplemental_item_catalog($term = '', $limit = 8)
    {
        return $this->get_ppmp_item_review_model()->search_supplemental_item_catalog($term, $limit);
    }

    public function save_bac_item_review($item_id, array $data, $staff_id)
    {
        return $this->get_ppmp_item_review_model()->save_bac_item_review($item_id, $data, $staff_id);
    }

    public function process_bac_item_review_action($ppmp_id, array $item_ids, $action, $staff_id)
    {
        return $this->get_ppmp_item_review_model()->process_bac_item_review_action($ppmp_id, $item_ids, $action, $staff_id);
    }

    public function batch_prime_unresolved_counts_internal(array $ppmp_ids)
    {
        return $this->get_ppmp_item_review_model()->batch_prime_unresolved_counts_internal($ppmp_ids);
    }

    // ─── PPMP Items (Non-CSE supplemental) ───────────────────────

    public function get_ppmp_items($ppmp_id)
    {
        return $this->get_ppmp_item_model()->get_ppmp_items($ppmp_id);
    }

    public function add_ppmp_item($data)
    {
        return $this->get_ppmp_item_model()->add_ppmp_item($data);
    }

    public function update_ppmp_item($item_id, $data)
    {
        return $this->get_ppmp_item_model()->update_ppmp_item($item_id, $data);
    }

    public function delete_ppmp_item($item_id)
    {
        return $this->get_ppmp_item_model()->delete_ppmp_item($item_id);
    }

    public function get_ppmp_item_attachments($item_id)
    {
        return $this->get_ppmp_item_model()->get_ppmp_item_attachments($item_id);
    }

    public function add_ppmp_item_attachment(array $data)
    {
        return $this->get_ppmp_item_model()->add_ppmp_item_attachment($data);
    }

    public function delete_ppmp_item_attachments_for_item($item_id)
    {
        return $this->get_ppmp_item_model()->delete_ppmp_item_attachments_for_item($item_id);
    }

    // ─── Common / CSE Items ───────────────────────────────────────

    public function get_ppmp_common_items($ppmp_id)
    {
        return $this->get_ppmp_common_item_model()->get_ppmp_common_items($ppmp_id);
    }

    public function add_common_item($data)
    {
        return $this->get_ppmp_common_item_model()->add_common_item($data);
    }

    public function update_common_item($id, $data)
    {
        return $this->get_ppmp_common_item_model()->update_common_item($id, $data);
    }

    public function delete_common_item($id)
    {
        return $this->get_ppmp_common_item_model()->delete_common_item($id);
    }

    public function get_catalog_items($filters = [])
    {
        return $this->get_ppmp_common_item_model()->get_catalog_items($filters);
    }

    public function get_item_groups()
    {
        return $this->get_ppmp_common_item_model()->get_item_groups();
    }

    // ─── PPMP-level Attachments & Comments ───────────────────────

    public function get_attachments($ppmp_id)
    {
        return $this->get_ppmp_attachment_model()->get_attachments($ppmp_id);
    }

    public function add_attachment($data)
    {
        return $this->get_ppmp_attachment_model()->add_attachment($data);
    }

    public function get_attachment($id)
    {
        return $this->get_ppmp_attachment_model()->get_attachment($id);
    }

    public function delete_attachment($id)
    {
        return $this->get_ppmp_attachment_model()->delete_attachment($id);
    }

    public function get_allowed_extensions()
    {
        return $this->get_ppmp_attachment_model()->get_allowed_extensions();
    }

    public function get_comments($ppmp_id)
    {
        return $this->get_ppmp_attachment_model()->get_comments($ppmp_id);
    }

    public function add_comment($data)
    {
        return $this->get_ppmp_attachment_model()->add_comment($data);
    }

    // ─── Approval Workflow ────────────────────────────────────────

    public function get_approval_history($ppmp_id)
    {
        return $this->get_ppmp_approval_model()->get_approval_history($ppmp_id);
    }

    public function process_stage_action($ppmp_id, $data)
    {
        return $this->get_ppmp_approval_model()->process_stage_action($ppmp_id, $data);
    }

    public function sign_and_submit($ppmp_id, $staff_id, $on_behalf_of_staff_id = 0, $delegation_request_id = 0)
    {
        return $this->get_ppmp_approval_model()->sign_and_submit($ppmp_id, $staff_id, $on_behalf_of_staff_id, $delegation_request_id);
    }

    public function generate_control_number()
    {
        return $this->get_ppmp_approval_model()->generate_control_number();
    }

    // ─── Attention / Unread State ─────────────────────────────────

    public function batch_prime_ppmp_approval_counts(array $ppmp_ids)
    {
        return $this->get_ppmp_attention_model()->batch_prime_ppmp_approval_counts($ppmp_ids);
    }

    public function batch_prime_ppmp_attention_rows(array $ppmp_ids, $staff_id)
    {
        return $this->get_ppmp_attention_model()->batch_prime_ppmp_attention_rows($ppmp_ids, $staff_id);
    }

    public function batch_prime_ppmp_unresolved_counts(array $ppmp_ids)
    {
        return $this->get_ppmp_attention_model()->batch_prime_ppmp_unresolved_counts($ppmp_ids);
    }

    public function get_ppmp_attention_state($ppmp, $staff_id)
    {
        return $this->get_ppmp_attention_model()->get_ppmp_attention_state($ppmp, $staff_id);
    }

    public function mark_ppmp_attention_read($ppmp_id, $staff_id)
    {
        return $this->get_ppmp_attention_model()->mark_ppmp_attention_read($ppmp_id, $staff_id);
    }

    public function set_ppmp_attention_unread($ppmp_id, $staff_id, $is_unread = true)
    {
        return $this->get_ppmp_attention_model()->set_ppmp_attention_unread($ppmp_id, $staff_id, $is_unread);
    }

    public function get_ppmp_unread_pending_count($staff_id)
    {
        return $this->get_ppmp_attention_model()->get_ppmp_unread_pending_count($staff_id);
    }

    public function sync_ppmp_stage_attention_notifications($ppmp_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        return $this->get_ppmp_attention_model()->sync_ppmp_stage_attention_notifications($ppmp_id, $notification_type, $actor_user_id);
    }

    public function get_ppmp_attention_notification_log($ppmp_id, $limit = 10)
    {
        return $this->get_ppmp_attention_model()->get_ppmp_attention_notification_log($ppmp_id, $limit);
    }

    // ─── Purchase Requests ────────────────────────────────────────

    public function create_purchase_request($data)
    {
        return $this->get_ppmp_pr_model()->create_purchase_request($data);
    }

    public function get_ppmp_purchase_request($ppmp_id)
    {
        return $this->get_ppmp_pr_model()->get_ppmp_purchase_request($ppmp_id);
    }

    public function get_ppmp_purchase_requests($ppmp_id)
    {
        return $this->get_ppmp_pr_model()->get_ppmp_purchase_requests($ppmp_id);
    }

    public function get_ppmp_pr_links_map(array $ppmp_ids)
    {
        return $this->get_ppmp_pr_model()->get_ppmp_pr_links_map($ppmp_ids);
    }

    public function has_ppmp_remaining_items($ppmp_id, $exclude_pr_id = null)
    {
        return $this->get_procurement_request_model()->has_ppmp_remaining_items($ppmp_id, $exclude_pr_id);
    }

    // ─── Analytics / Annual Procurement Plan ──────────────────────

    public function get_annual_procurement_plan($year = null, $staff_id = null)
    {
        return $this->get_ppmp_analytics_model()->get_annual_procurement_plan($year, $staff_id);
    }

    public function get_annual_procurement_plan_paginated($year = null, $staff_id = null, $page = 1, $per_page = 20)
    {
        return $this->get_ppmp_analytics_model()->get_annual_procurement_plan_paginated($year, $staff_id, $page, $per_page);
    }

    public function get_widget_ppmp_paginated($year = null, $staff_id = null, $page = 1, $per_page = 20, $filters = [])
    {
        return $this->get_ppmp_analytics_model()->get_widget_ppmp_paginated($year, $staff_id, $page, $per_page, $filters);
    }

    public function get_annual_procurement_plan_summary($year = null, $staff_id = null)
    {
        return $this->get_ppmp_analytics_model()->get_annual_procurement_plan_summary($year, $staff_id);
    }

    public function get_widget_ppmp_summary($year = null, $staff_id = null)
    {
        return $this->get_ppmp_analytics_model()->get_widget_ppmp_summary($year, $staff_id);
    }

    public function get_dashboard_stats($staff_id = null)
    {
        return $this->get_ppmp_analytics_model()->get_dashboard_stats($staff_id);
    }

    public function get_dashboard_recent_ppmp_records($staff_id = null, $limit = 50)
    {
        return $this->get_ppmp_analytics_model()->get_dashboard_recent_ppmp_records($staff_id, $limit);
    }

    // ─── Magic safety net ─────────────────────────────────────────

    /**
     * Fallback: if a method wasn't explicitly delegated above, scan all
     * sub-models and forward the call. Throws if truly not found.
     */
    public function __call($name, $args)
    {
        $models = [
            $this->get_ppmp_core_model(),
            $this->get_ppmp_role_model(),
            $this->get_ppmp_item_review_model(),
            $this->get_ppmp_item_model(),
            $this->get_ppmp_common_item_model(),
            $this->get_ppmp_approval_model(),
            $this->get_ppmp_attention_model(),
            $this->get_ppmp_attachment_model(),
            $this->get_ppmp_catalog_model(),
            $this->get_ppmp_settings_model(),
            $this->get_ppmp_analytics_model(),
            $this->get_ppmp_pr_model(),
            $this->get_ppmp_schema_model(),
        ];

        foreach ($models as $model) {
            if (method_exists($model, $name)) {
                return $model->$name(...$args);
            }
        }

        throw new BadMethodCallException('Procurement_model: method not found: ' . $name);
    }
}
