<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Hierarchy extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
    }

    public function index()
    {
        $this->assert_hierarchy_access();
        $this->pr_model->run_upgrade_160();

        $program_id = (int) $this->input->get('program_id');
        $office_id = (int) $this->input->get('office_id');
        $preview_role_code = trim((string) $this->input->get('preview_role_code'));
        $preview_department_id = (int) $this->input->get('preview_department_id');
        $preview_requestor_staff_id = (int) $this->input->get('preview_requestor_staff_id');
        $preview_document_type = trim((string) $this->input->get('preview_document_type'));
        $preview_step_code = trim((string) $this->input->get('preview_step_code'));
        $preview_abc_amount = $this->input->get('preview_abc_amount', true);

        $data['title'] = 'Staff Hierarchy';
        $data['filters'] = [
            'program_id' => $program_id,
            'office_id' => $office_id,
        ];
        $data['programs'] = $this->pr_model->get_hierarchy_programs();
        $data['offices'] = $this->pr_model->get_hierarchy_offices(['program_id' => $program_id, 'office_id' => $office_id]);
        $data['office_program_map'] = $this->pr_model->get_hierarchy_office_program_map();
        $data['assignments'] = $this->pr_model->get_hierarchy_assignments(['program_id' => $program_id, 'office_id' => $office_id]);
        $data['overrides'] = $this->pr_model->get_hierarchy_overrides(['program_id' => $program_id, 'office_id' => $office_id]);
        $data['hierarchy_directory'] = $this->pr_model->get_hierarchy_directory(['program_id' => $program_id, 'office_id' => $office_id]);
        $data['hierarchy_roles'] = $this->pr_model->get_hierarchy_roles();
        $data['staff_directory'] = $this->pr_model->get_staff_directory();
        $data['end_users'] = $this->pr_model->get_hierarchy_end_users();
        $data['end_user_import_results'] = $this->session->flashdata('pr_hierarchy_end_user_import_results');
        $data['department_directory'] = $this->pr_model->get_procurement_departments_directory();
        $data['pr_role_options'] = [
            'ROLE_APPROVING_OFFICIAL' => 'Approving Official',
            'ROLE_BAC_SECRETARIAT' => 'BAC Secretariat',
            'ROLE_BAC_SEC_ADMIN' => 'BAC Secretariat Admin',
            'ROLE_VP_ADMIN' => 'VP for Administration',
            'ROLE_PRESIDENT' => 'President',
            'ROLE_ACCOUNTING' => 'Accounting / FMS',
            'ROLE_BUDGET' => 'Budget Office',
            'ROLE_FMS' => 'FMS',
        ];
        $data['edit_program_id'] = (int) $this->input->get('edit_program_id');
        $data['edit_office_id'] = (int) $this->input->get('edit_office_id');
        $data['edit_assignment_id'] = (int) $this->input->get('edit_assignment_id');
        $data['edit_override_id'] = (int) $this->input->get('edit_override_id');
        $data['edit_end_user_id'] = (int) $this->input->get('edit_end_user_id');
        $data['resolution_preview_filters'] = [
            'preview_role_code' => $preview_role_code,
            'preview_department_id' => $preview_department_id,
            'preview_requestor_staff_id' => $preview_requestor_staff_id,
            'preview_document_type' => $preview_document_type,
            'preview_step_code' => $preview_step_code,
            'preview_abc_amount' => $preview_abc_amount,
        ];
        $data['resolution_preview'] = $preview_role_code !== ''
            ? $this->pr_model->preview_hierarchy_resolution($preview_role_code, $preview_department_id, [
                'requestor_staff_id' => $preview_requestor_staff_id,
                'document_type' => $preview_document_type,
                'step_code' => $preview_step_code,
                'abc_amount' => $preview_abc_amount,
            ])
            : null;

        $this->load->view('procurement_request/hierarchy/index', $data);
    }

    public function save_program()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $id = (int) $this->input->post('program_id');
        $saved = $this->pr_model->save_hierarchy_program((array) $this->input->post('program'), $id ?: null);
        set_alert($saved ? 'success' : 'danger', $saved ? 'Program saved.' : 'Failed to save program.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function delete_program($id)
    {
        $this->assert_hierarchy_access();
        $this->pr_model->delete_hierarchy_program((int) $id);
        set_alert('success', 'Program deleted.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function save_office()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $id = (int) $this->input->post('office_id');
        $program_ids = (array) $this->input->post('office_program_ids');
        $saved = $this->pr_model->save_hierarchy_office((array) $this->input->post('office'), $program_ids, $id ?: null);
        set_alert($saved ? 'success' : 'danger', $saved ? 'Office saved.' : 'Failed to save office.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function delete_office($id)
    {
        $this->assert_hierarchy_access();
        $this->pr_model->delete_hierarchy_office((int) $id);
        set_alert('success', 'Office deleted.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function save_assignment()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $id = (int) $this->input->post('assignment_id');
        $saved = $this->pr_model->save_hierarchy_assignment((array) $this->input->post('assignment'), $id ?: null);
        set_alert($saved ? 'success' : 'danger', $saved ? 'Staff assignment saved.' : 'Failed to save assignment. Duplicate active staff/office/role combinations are blocked.');
        if ($saved) {
            redirect(admin_url('procurement_request/hierarchy#tab-assignments'));
        }

        $edit_query = $id > 0 ? ('?edit_assignment_id=' . $id) : '?active_tab=assignments';
        redirect(admin_url('procurement_request/hierarchy' . $edit_query));
    }

    public function delete_assignment($id)
    {
        $this->assert_hierarchy_access();
        $this->pr_model->delete_hierarchy_assignment((int) $id);
        set_alert('success', 'Assignment deleted.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function save_override()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $id = (int) $this->input->post('override_id');
        $saved = $this->pr_model->save_hierarchy_override((array) $this->input->post('override'), $id ?: null);
        set_alert($saved ? 'success' : 'danger', $saved ? 'Routing override saved.' : 'Failed to save routing override.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function delete_override($id)
    {
        $this->assert_hierarchy_access();
        $this->pr_model->delete_hierarchy_override((int) $id);
        set_alert('success', 'Routing override deleted.');
        redirect(admin_url('procurement_request/hierarchy'));
    }

    public function save_end_user()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $id = (int) $this->input->post('end_user_id');
        $result = $this->pr_model->save_hierarchy_end_user((array) $this->input->post('end_user'), $id ?: null);
        set_alert(!empty($result['success']) ? 'success' : 'danger', (string) ($result['message'] ?? 'Failed to save end user.'));

        if (!empty($result['success'])) {
            redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
        }

        $edit_query = $id > 0 ? ('?edit_end_user_id=' . $id) : '?active_tab=end_users';
        redirect(admin_url('procurement_request/hierarchy' . $edit_query));
    }

    public function reset_end_user_password($id)
    {
        $this->assert_hierarchy_access();
        $result = $this->pr_model->reset_hierarchy_end_user_password((int) $id);
        set_alert(!empty($result['success']) ? 'success' : 'danger', (string) ($result['message'] ?? 'Failed to reset password.'));
        redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
    }

    public function download_end_user_import_template()
    {
        $this->assert_hierarchy_access();
        $this->pr_model->download_end_user_import_template();
    }

    public function import_end_users()
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        if (empty($_FILES['end_user_import_file']['name']) || empty($_FILES['end_user_import_file']['tmp_name'])) {
            set_alert('danger', 'Choose an Excel file to import.');
            redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
        }

        $result = $this->pr_model->import_hierarchy_end_users_from_excel(
            (string) $_FILES['end_user_import_file']['tmp_name'],
            (string) $_FILES['end_user_import_file']['name']
        );

        if (!empty($result['failed_rows'])) {
            $this->session->set_userdata('pr_hierarchy_end_user_import_failed_rows', $result['failed_rows']);
        } else {
            $this->session->unset_userdata('pr_hierarchy_end_user_import_failed_rows');
        }

        $this->session->set_flashdata('pr_hierarchy_end_user_import_results', $result);

        if (!empty($result['success']) || !empty($result['success_count'])) {
            set_alert('success', 'End-user import completed.');
        } else {
            set_alert('warning', (string) ($result['message'] ?? 'No end users were imported.'));
        }

        redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
    }

    public function download_failed_end_user_imports()
    {
        $this->assert_hierarchy_access();
        $failed_rows = $this->session->userdata('pr_hierarchy_end_user_import_failed_rows');
        if (empty($failed_rows) || !is_array($failed_rows)) {
            set_alert('warning', 'There are no failed import rows available for download.');
            redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
        }

        $this->pr_model->download_failed_end_user_import_rows($failed_rows);
    }

    public function delete_end_user($id)
    {
        $this->assert_hierarchy_access();
        $result = $this->pr_model->delete_hierarchy_end_user((int) $id, get_staff_user_id());
        set_alert(!empty($result['success']) ? 'success' : 'danger', (string) ($result['message'] ?? 'Failed to delete end user.'));
        redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
    }

    public function toggle_end_user_status($id)
    {
        $this->assert_hierarchy_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $is_active = (int) $this->input->post('is_active');
        $result = $this->pr_model->set_hierarchy_end_user_status((int) $id, $is_active, get_staff_user_id());
        set_alert(!empty($result['success']) ? 'success' : 'danger', (string) ($result['message'] ?? 'Failed to update end user status.'));
        redirect(admin_url('procurement_request/hierarchy?active_tab=end_users'));
    }

    protected function assert_hierarchy_access()
    {
        if (is_admin() || has_permission('procurement_request', '', 'edit') || has_permission('procurement', '', 'edit')) {
            return;
        }

        if ($this->pr_model->has_role(get_staff_user_id(), 'bac_secretariat')) {
            return;
        }

        access_denied('procurement_request');
    }
}
