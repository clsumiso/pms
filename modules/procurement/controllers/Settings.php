<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Settings extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement/procurement_model', 'procurement_model');
        $this->load->helper('procurement/procurement');
    }

    /**
     * General Settings
     */
    public function index()
    {
        if (!is_admin() && !has_permission('procurement', '', 'edit')) {
            access_denied('procurement');
        }

        if ($this->input->is_ajax_request() && $this->input->post()) {
            $settings = $this->input->post('settings');
            if ($settings && is_array($settings)) {
                foreach ($settings as $key => $val) {
                    $this->procurement_model->save_setting($key, $val);
                }
            }
            echo json_encode(['success' => true, 'message' => _l('procurement_updated_successfully')]);
            die();
        }

        $data['title'] = _l('procurement_settings');

        // Load all settings
        $data['settings'] = [
            'procurement_control_prefix'       => $this->procurement_model->get_setting('procurement_control_prefix', 'PPMP'),
            'procurement_control_format'       => $this->procurement_model->get_setting('procurement_control_format', '{PREFIX}-{YEAR}-{SEQ}'),
            'procurement_sequence_pad'         => $this->procurement_model->get_setting('procurement_sequence_pad', '5'),
            'procurement_allowed_extensions'   => $this->procurement_model->get_setting('procurement_allowed_extensions', 'pdf,doc,docx,xls,xlsx,jpg,jpeg,png,gif'),
            'procurement_max_file_size'        => $this->procurement_model->get_setting('procurement_max_file_size', '10'),
            'procurement_pre_procurement_options' => $this->procurement_model->get_setting('procurement_pre_procurement_options', 'Yes,No,N/A'),
            'procurement_ppmp_auto_number'     => $this->procurement_model->get_setting('procurement_ppmp_auto_number', '1'),
            'procurement_enable_vp_recommendation' => $this->procurement_model->get_setting('procurement_enable_vp_recommendation', '1'),
            'procurement_enable_president_approval' => $this->procurement_model->get_setting('procurement_enable_president_approval', '1'),
        ];

        // Dropdown data
        $data['categories']           = $this->procurement_model->get_categories(false);
        $data['general_descriptions'] = $this->procurement_model->get_general_descriptions(false);
        $data['project_types']        = $this->procurement_model->get_project_types(false);
        $data['procurement_modes']    = $this->procurement_model->get_procurement_modes_with_requirements(false);
        $data['fund_sources']         = $this->procurement_model->get_fund_sources(false);
        $data['departments']          = $this->procurement_model->get_departments(false);
        $data['allowed_extensions']   = $this->procurement_model->get_allowed_extensions();
        $data['project_titles']       = $this->procurement_model->get_project_titles(['active_only' => false]);
        $data['project_title_prefixes'] = $this->procurement_model->get_project_title_prefixes(false);

        $this->load->view('settings/index', $data);
    }

    // ─── ROLES & ASSIGNMENTS ─────────────────────────────────────

    public function roles()
    {
        if (!is_admin() && !has_permission('procurement', '', 'edit')) {
            access_denied('procurement');
        }

        $data['title']       = _l('procurement_roles');
        $data['roles']       = $this->procurement_model->get_roles();
        $data['departments'] = $this->procurement_model->get_departments();
        $data['delegations'] = $this->procurement_model->get_delegations(['staff_active' => 1]);
        // Role/delegation pickers must not offer inactive staff accounts.
        $data['staff']       = $this->db->select('staffid, firstname, lastname, email')
                                        ->from(db_prefix() . 'staff')
                                        ->where('active', 1)
                                        ->order_by('firstname', 'ASC')
                                        ->order_by('lastname', 'ASC')
                                        ->get()
                                        ->result_array();

        $data['role_types'] = [
            'end_user'          => _l('procurement_role_end_user'),
            'dept_head'         => _l('procurement_role_dept_head'),
            'bac_secretariat'   => _l('procurement_role_bac_secretariat'),
            'fund_verification' => _l('procurement_role_fund_verification'),
            'fms'               => _l('procurement_role_fms'),
            'vp_admin'          => _l('procurement_role_vp_admin'),
            'vp_academic'       => _l('procurement_role_vp_academic'),
            'vp_business'       => _l('procurement_role_vp_business'),
            'vp_research'       => _l('procurement_role_vp_research'),
            'president'         => _l('procurement_role_president'),
        ];
        $data['capability_labels'] = procurement_capability_labels();
        $data['role_capability_defaults'] = [];
        foreach (array_keys($data['role_types']) as $role_type) {
            $data['role_capability_defaults'][$role_type] = procurement_default_role_capabilities($role_type);
        }

        $this->load->view('settings/roles', $data);
    }

    /**
     * Assign role (AJAX)
     */
    public function assign_role()
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $data['assigned_by'] = get_staff_user_id();

            $id = $this->procurement_model->assign_role($data);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'Role assigned successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    public function update_role($id)
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $result = $this->procurement_model->update_role($id, $data);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Role updated successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    /**
     * Remove role (AJAX)
     */
    public function remove_role($id)
    {
        if ($this->input->is_ajax_request()) {
            $result = $this->procurement_model->remove_role($id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Role removed.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    /**
     * Create delegation (AJAX)
     */
    public function create_delegation()
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $data['delegator_staff_id'] = get_staff_user_id();

            $id = $this->procurement_model->create_delegation($data);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'Delegation created successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    /**
     * Delete delegation (AJAX)
     */
    public function delete_delegation($id)
    {
        if ($this->input->is_ajax_request()) {
            $result = $this->procurement_model->delete_delegation($id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Delegation removed.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    // ─── DROPDOWN MANAGEMENT (AJAX CRUD) ─────────────────────────

    public function save_dropdown()
    {
        if ($this->input->is_ajax_request()) {
            $table = $this->input->post('table');
            $data  = $this->input->post('data');

            $allowed_tables = ['categories', 'general_descriptions', 'project_types', 'modes', 'fund_sources', 'departments', 'allowed_extensions', 'project_titles', 'project_title_prefixes', 'mode_documentary_requirements'];
            if (!in_array($table, $allowed_tables)) {
                echo json_encode(['success' => false, 'message' => 'Invalid table.']);
                die();
            }

            $id = $this->procurement_model->save_dropdown_item($table, $data);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? _l('procurement_saved_successfully') : _l('procurement_error_occurred'),
                'id'      => $id,
            ]);
            die();
        }
    }

    public function delete_dropdown()
    {
        if ($this->input->is_ajax_request()) {
            $table = $this->input->post('table');
            $id    = $this->input->post('id');

            $result = $this->procurement_model->delete_dropdown_item($table, $id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? _l('procurement_deleted_successfully') : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }
}
