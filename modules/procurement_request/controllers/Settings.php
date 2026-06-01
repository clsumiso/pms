<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Settings extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->model('purchase_order/Purchase_order_access_model', 'po_access_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
    }

    public function index()
    {
        if (!is_admin() && !has_permission('procurement_request', '', 'edit')) {
            access_denied('procurement_request');
        }

        $data['title'] = _l('pr_settings');
        $data['methods'] = $this->pr_model->get_procurement_method_configs();
        $data['stage_map'] = $this->pr_model->get_method_stage_map();
        $data['document_rules'] = $this->pr_model->get_method_document_rules();
        $data['blueprint'] = $this->pr_model->get_stage_blueprint_summary();
        $data['staff_directory'] = $this->pr_model->get_staff_directory();
        $data['vendor_options'] = $this->pr_model->get_vendors();
        $data['workflow_presets'] = $this->pr_model->get_workflow_presets();
        $data['hierarchy_programs'] = $this->pr_model->get_hierarchy_programs(true);
        $data['hierarchy_offices'] = $this->pr_model->get_hierarchy_offices(['is_active' => 1]);
        $data['hierarchy_office_program_map'] = $this->pr_model->get_hierarchy_office_program_map();
        $data['hierarchy_roles'] = $this->pr_model->get_hierarchy_roles();
        $data['edit_preset'] = null;
        $data['edit_preset_items'] = [];
        $data['edit_preset_stage_previews'] = [];

        $preset_id = (int) $this->input->get('preset_id');
        if ($preset_id) {
            $data['edit_preset'] = $this->pr_model->get_workflow_preset($preset_id);
            if ($data['edit_preset']) {
                $data['edit_preset_items'] = $this->pr_model->get_workflow_preset_items($preset_id);
                $data['edit_preset_stage_previews'] = $this->pr_model->get_workflow_preset_stage_preview_map($data['edit_preset_items'], (string) ($data['edit_preset']->method_code ?? ''));
            }
        }

        $data['workflow_settings'] = [
            'pr_scope_default' => $this->pr_model->get_setting('pr_scope_default', 'all'),
            'pr_list_default_sort' => $this->pr_model->get_setting('pr_list_default_sort', 'created_desc'),
            'pr_list_default_per_page' => $this->pr_model->get_setting('pr_list_default_per_page', '10'),
            'pr_svp_served_rfq_required' => $this->pr_model->get_setting('pr_svp_served_rfq_required', '3'),
            'pr_svp_quoted_rfq_required' => $this->pr_model->get_setting('pr_svp_quoted_rfq_required', '1'),
            'pr_enable_manual_canvass_status' => $this->pr_model->get_setting('pr_enable_manual_canvass_status', '1'),
            'pr_enable_supplier_consultation_status' => $this->pr_model->get_setting('pr_enable_supplier_consultation_status', '1'),
            'pr_enable_quotation_opening_status' => $this->pr_model->get_setting('pr_enable_quotation_opening_status', '1'),
        ];
        $data['purchase_admin_settings'] = $this->pr_model->get_purchase_admin_settings();
        $data['workflow_conditions'] = $this->pr_model->get_workflow_conditions();
        if (empty($data['workflow_conditions'])) {
            $data['workflow_conditions'] = [
                (object) [
                    'condition_label' => 'SVP - Small Value Procurement',
                    'method_code' => 'svp',
                    'fund_source_code' => '',
                    'min_abc' => '0',
                    'max_abc' => '1000000',
                    'mode_code' => 'small_value_procurement',
                    'is_eprocess' => 0,
                    'next_step_code' => 'rfq_creation',
                    'condition_json' => '',
                    'sort_order' => 10,
                ],
                (object) [
                    'condition_label' => 'Agency to Agency Transfer',
                    'method_code' => 'agency_to_agency',
                    'fund_source_code' => '',
                    'min_abc' => '0',
                    'max_abc' => '',
                    'mode_code' => 'agency_to_agency',
                    'is_eprocess' => 0,
                    'next_step_code' => 'purchase_order',
                    'condition_json' => '',
                    'sort_order' => 20,
                ],
            ];
        }
        $data['rfq_types'] = $this->pr_model->get_rfq_types();
        $data['signatory_delegations'] = $this->pr_model->get_signatory_delegations();
        $data['document_type_configs'] = $this->pr_model->get_document_type_configs();
        $data['print_access_entries'] = $this->pr_model->get_print_access_entries();
        $data['settings_audit'] = $this->pr_model->get_settings_audit(100);
        $data['po_access_rules'] = $this->po_access_model->get_access_rules();
        $data['po_selected_rule_ids'] = $this->po_access_model->get_selected_rule_ids();
        $data['pr_role_options'] = [
            'ROLE_BAC_SEC_ADMIN' => 'BAC Secretariat Admin',
            'ROLE_BAC_SECRETARIAT' => 'BAC Secretariat',
            'ROLE_APPROVING_OFFICIAL' => 'Approving Official',
            'ROLE_VP_ADMIN' => 'VP for Administration',
            'ROLE_PRESIDENT' => 'President',
            'ROLE_ACCOUNTING' => 'Accounting Office',
            'ROLE_BUDGET' => 'Budget Office',
            'ROLE_FMS' => 'FMS',
            'ROLE_END_USER' => 'End User',
        ];

        $this->load->view('procurement_request/settings', $data);
    }

    public function save()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        if (!is_admin() && !has_permission('procurement_request', '', 'edit')) {
            access_denied('procurement_request');
        }

        $methods = (array) $this->input->post('methods');
        $workflow = (array) $this->input->post('workflow');
        $purchase_admin = (array) $this->input->post('purchase_admin');
        $workflow_conditions = (array) $this->input->post('workflow_conditions');
        $rfq_types = (array) $this->input->post('rfq_types');
        $signatory_delegations = (array) $this->input->post('signatory_delegations');
        $document_type_configs = (array) $this->input->post('document_type_configs');
        $print_access_entries = (array) $this->input->post('print_access_entries');
        $staff_id = get_staff_user_id();

        $this->pr_model->save_procurement_method_configs($methods, $workflow);
        $this->pr_model->save_purchase_admin_settings($purchase_admin, $staff_id);
        $this->pr_model->save_workflow_conditions($workflow_conditions, $staff_id);
        $this->pr_model->save_rfq_types($rfq_types, $staff_id);
        $this->pr_model->save_signatory_delegations($signatory_delegations, $staff_id);
        $this->pr_model->save_document_type_configs($document_type_configs, $staff_id);
        $this->pr_model->save_print_access_entries($print_access_entries, $staff_id);
        $this->po_access_model->save_access_rules(
            (array) $this->input->post('po_access_program_ids'),
            (array) $this->input->post('po_access_office_ids'),
            $staff_id
        );

        set_alert('success', 'Purchase Request settings updated successfully.');
        redirect(admin_url('procurement_request/settings'));
    }

    public function save_preset()
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        if (!is_admin() && !has_permission('procurement_request', '', 'edit')) {
            access_denied('procurement_request');
        }

        $preset_id = (int) $this->input->post('preset_id');
        $preset = (array) $this->input->post('preset');
        $stage_assignments = (array) $this->input->post('preset_stage_assignments');

        if (empty($preset['preset_name']) || empty($preset['method_code'])) {
            set_alert('danger', 'Preset name and method are required.');
            redirect(admin_url('procurement_request/settings'));
        }

        $saved_id = $this->pr_model->save_workflow_preset($preset, $stage_assignments, $preset_id ?: null);

        set_alert($saved_id ? 'success' : 'danger', $saved_id ? 'Workflow preset saved successfully.' : 'Failed to save workflow preset.');
        redirect(admin_url('procurement_request/settings' . ($saved_id ? '?preset_id=' . (int) $saved_id : '')));
    }

    public function delete_preset($preset_id)
    {
        if (!is_admin() && !has_permission('procurement_request', '', 'edit')) {
            access_denied('procurement_request');
        }

        $preset_id = (int) $preset_id;
        if ($preset_id <= 0) {
            show_404();
        }

        $this->pr_model->delete_workflow_preset($preset_id);
        set_alert('success', 'Workflow preset deleted.');
        redirect(admin_url('procurement_request/settings'));
    }
}
