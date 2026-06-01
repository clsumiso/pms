<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property-read Announcements_model  $announcements_model
 * @property-read Authentication_model $Authentication_model
 * @property-read App_Form_validation  $form_validation
 */
class Authentication extends App_Controller
{
    public function __construct()
    {
        parent::__construct();

        if ($this->app->is_db_upgrade_required()) {
            redirect(admin_url());
        }

        load_admin_language();
        $this->load->model('Authentication_model');
        $this->load->library('form_validation');

        $this->form_validation->set_message('required', _l('form_validation_required'));
        $this->form_validation->set_message('valid_email', _l('form_validation_valid_email'));
        $this->form_validation->set_message('matches', _l('form_validation_matches'));

        hooks()->do_action('admin_auth_init');
    }

    public function index()
    {
        $this->admin();
    }

    public function admin()
    {
        $this->render_admin_auth(1);
    }

    public function admin_v2()
    {
        $this->render_admin_auth(2);
    }

    protected function render_admin_auth($version = 1)
    {
        if (is_staff_logged_in()) {
            redirect(admin_url());
        }

        $this->set_admin_auth_version($version);
        $this->form_validation->set_rules('password', _l('admin_auth_login_password'), 'required');
        $this->form_validation->set_rules('email', _l('admin_auth_login_email'), 'trim|required|valid_email');
        if (show_recaptcha()) {
            $this->form_validation->set_rules('g-recaptcha-response', 'Captcha', 'callback_recaptcha');
        }
        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                $email    = $this->input->post('email');
                $password = $this->input->post('password', false);
                $remember = $this->input->post('remember');

                $data = $this->Authentication_model->login($email, $password, $remember, true);

                if (is_array($data) && isset($data['memberinactive'])) {
                    set_alert('danger', _l('admin_auth_inactive_account'));
                    redirect($this->get_admin_auth_url($version));
                } elseif (is_array($data) && isset($data['two_factor_auth'])) {
                    $this->session->set_userdata('_two_factor_auth_established', true);
                    if ($data['user']->two_factor_auth_enabled == 1) {
                        $this->Authentication_model->set_two_factor_auth_code($data['user']->staffid);
                        $sent = send_mail_template('staff_two_factor_auth_key', $data['user']);

                        if (! $sent) {
                            set_alert('danger', _l('two_factor_auth_failed_to_send_code'));
                            redirect($this->get_admin_auth_url($version));
                        } else {
                            $this->session->set_userdata('_two_factor_auth_staff_email', $email);
                            set_alert('success', _l('two_factor_auth_code_sent_successfully', $email));
                            redirect($this->get_admin_auth_url($version, 'two_factor'));
                        }
                    } else {
                        set_alert('success', _l('enter_two_factor_auth_code_from_mobile'));
                        redirect($this->get_admin_auth_url($version, 'two_factor/app'));
                    }
                } elseif ($data == false) {
                    set_alert('danger', _l('admin_auth_invalid_email_or_password'));
                    redirect($this->get_admin_auth_url($version));
                }

                $this->load->model('announcements_model');
                $this->announcements_model->set_announcements_as_read_except_last_one(get_staff_user_id(), true);

                // is logged in
                maybe_redirect_to_previous_url();

                hooks()->do_action('after_staff_login');
                redirect(admin_url());
            }
        }

        $data['title'] = _l('admin_auth_login_heading');
        $data = array_merge($data, $this->get_development_login_switcher_view_data());
        if ((int) $version === 2) {
            $data = array_merge($data, $this->get_login_v2_view_data());
        }
        $this->load->view($this->get_admin_auth_view_path($version, 'login_admin'), $data);
    }

    public function reset_test_data()
    {
        if (!defined('ENVIRONMENT') || strtolower((string) ENVIRONMENT) === 'production') {
            show_404();
        }

        if (!$this->input->post()) {
            redirect(admin_url('authentication'));
        }

        try {
            $summary = $this->perform_development_test_data_reset();
            set_alert('success', 'Development test data reset completed. Deleted ' . (int) $summary['ppmp_count'] . ' PPMP record(s), ' . (int) $summary['pr_count'] . ' PR record(s), and ' . (int) $summary['deleted_files'] . ' file(s).');
        } catch (Throwable $e) {
            set_alert('danger', 'Development test data reset failed: ' . $e->getMessage());
        }

        redirect(admin_url('authentication'));
    }

    public function clear_all_procurement_request_data()
    {
        if (!defined('ENVIRONMENT') || strtolower((string) ENVIRONMENT) === 'production') {
            show_404();
        }

        if (!$this->input->post()) {
            redirect(admin_url('authentication'));
        }

        try {
            $summary = $this->perform_full_procurement_request_clear();
            set_alert('success', 'Full development PPMP/PR wipe completed. Deleted ' . (int) $summary['ppmp_count'] . ' PPMP record(s), ' . (int) $summary['pr_count'] . ' PR record(s), and ' . (int) $summary['deleted_files'] . ' file(s).');
        } catch (Throwable $e) {
            set_alert('danger', 'Full development PPMP/PR wipe failed: ' . $e->getMessage());
        }

        redirect(admin_url('authentication'));
    }

    public function generate_development_cse_ppmp_requests()
    {
        $this->handle_development_ppmp_generation('common');
    }

    public function generate_development_supplemental_ppmp_requests()
    {
        $this->handle_development_ppmp_generation(defined('PPMP_TYPE_SUPPLEMENTAL') ? PPMP_TYPE_SUPPLEMENTAL : 'supplemental');
    }

    protected function handle_development_ppmp_generation($ppmp_type)
    {
        if (!defined('ENVIRONMENT') || strtolower((string) ENVIRONMENT) === 'production') {
            show_404();
        }

        if (!$this->input->post()) {
            redirect(admin_url('authentication'));
        }

        try {
            $summary = $this->perform_development_ppmp_generation((string) $ppmp_type, 30);
            set_alert('success', 'Generated ' . (int) $summary['count'] . ' ' . strtoupper((string) $summary['type_label']) . ' PPMP request(s) across ' . (int) $summary['program_count'] . ' program(s).');
        } catch (Throwable $e) {
            set_alert('danger', 'Development PPMP generation failed: ' . $e->getMessage());
        }

        redirect(admin_url('authentication'));
    }

    protected function get_development_login_switcher_view_data()
    {
        $data = [
            'dev_login_switcher_enabled' => false,
            'dev_login_shared_password' => '',
            'dev_login_accounts' => [],
            'dev_login_programs' => [],
            'dev_login_offices' => [],
            'dev_login_divisions' => [],
        ];

        if (!defined('ENVIRONMENT') || strtolower((string) ENVIRONMENT) === 'production') {
            return $data;
        }

        try {
            $this->load->model('procurement_request/procurement_request_model');
            $switcher = $this->procurement_request_model->get_development_login_switcher_data();
            $data['dev_login_switcher_enabled'] = !empty($switcher['accounts']);
            $data['dev_login_shared_password'] = (string) ($switcher['shared_password'] ?? '');
            $data['dev_login_accounts'] = $switcher['accounts'] ?? [];
            $data['dev_login_programs'] = $switcher['programs'] ?? [];
            $data['dev_login_offices'] = $switcher['offices'] ?? [];
            $data['dev_login_divisions'] = $switcher['divisions'] ?? [];
        } catch (Throwable $e) {
            log_activity('Development login switcher failed to load: ' . $e->getMessage());
        }

        return $data;
    }

    protected function perform_development_test_data_reset()
    {
        $db = $this->db;
        $deleted_files = 0;
        $ppmp_ids = [];
        $pr_ids = [];
        $staff_ids = [];

        $staff_rows = $db->select('staffid')
            ->from(db_prefix() . 'staff')
            ->group_start()
            ->like('email', 'demo.pr.', 'after')
            ->or_like('email', 'mock.', 'after')
            ->or_like('email', 'demo.', 'after')
            ->group_end()
            ->get()
            ->result_array();
        foreach ($staff_rows as $row) {
            $staff_ids[] = (int) $row['staffid'];
        }

        if (!empty($staff_ids)) {
            $db->group_start()
                ->where_in('staff_id', $staff_ids)
                ->or_like('project_purpose', 'Mock APP Seed ', 'after')
                ->or_like('project_purpose', 'PR Demo Seed ', 'after')
                ->group_end();
        } else {
            $db->group_start()
                ->like('project_purpose', 'Mock APP Seed ', 'after')
                ->or_like('project_purpose', 'PR Demo Seed ', 'after')
                ->group_end();
        }
        $ppmp_rows = $db->select('id')->from(db_prefix() . 'procurement_ppmp')->get()->result_array();
        foreach ($ppmp_rows as $row) {
            $ppmp_ids[] = (int) $row['id'];
        }

        if (!empty($staff_ids)) {
            $db->group_start()
                ->where_in('staff_id', $staff_ids)
                ->or_like('purpose', 'PR Demo Seed ', 'after')
                ->or_where_in('ppmp_id', !empty($ppmp_ids) ? $ppmp_ids : [0])
                ->group_end();
        } else {
            $db->group_start()
                ->like('purpose', 'PR Demo Seed ', 'after');
            if (!empty($ppmp_ids)) {
                $db->or_where_in('ppmp_id', $ppmp_ids);
            }
            $db->group_end();
        }
        $pr_rows = $db->select('id')->from(db_prefix() . 'pr_requests')->get()->result_array();
        foreach ($pr_rows as $row) {
            $pr_ids[] = (int) $row['id'];
        }

        $db->trans_begin();

        if (!empty($pr_ids)) {
            $deleted_files += $this->delete_pr_test_files($pr_ids);
            $deleted_files += $this->delete_test_quotation_files_by_pr($pr_ids);
            $this->delete_pr_test_records($pr_ids);
        }

        if (!empty($ppmp_ids)) {
            $deleted_files += $this->delete_ppmp_test_files($ppmp_ids);
            $this->delete_ppmp_test_records($ppmp_ids);
        }

        if ($db->trans_status() === false) {
            $db->trans_rollback();
            throw new RuntimeException('Database cleanup failed.');
        }

        $db->trans_commit();

        log_activity('Development test data reset executed. [PPMP count: ' . count($ppmp_ids) . ', PR count: ' . count($pr_ids) . ', deleted files: ' . $deleted_files . ']');

        return [
            'ppmp_count' => count($ppmp_ids),
            'pr_count' => count($pr_ids),
            'deleted_files' => $deleted_files,
        ];
    }

    protected function perform_full_procurement_request_clear()
    {
        $db = $this->db;
        $deleted_files = 0;
        $ppmp_ids = array_map('intval', array_column($db->select('id')->from(db_prefix() . 'procurement_ppmp')->get()->result_array(), 'id'));
        $pr_ids = array_map('intval', array_column($db->select('id')->from(db_prefix() . 'pr_requests')->get()->result_array(), 'id'));

        if (!empty($pr_ids)) {
            $deleted_files += $this->delete_pr_test_files($pr_ids);
            $deleted_files += $this->delete_test_quotation_files_by_pr($pr_ids);
        }

        if (!empty($ppmp_ids)) {
            $deleted_files += $this->delete_ppmp_test_files($ppmp_ids);
        }

        $this->force_truncate_development_procurement_tables();

        $deleted_files += $this->delete_directory_tree(FCPATH . 'uploads/procurement_request/pr_documents');
        $deleted_files += $this->delete_directory_tree(FCPATH . 'uploads/procurement_request/quotation_attachments');
        $deleted_files += $this->delete_directory_tree(FCPATH . 'uploads/procurement/item_attachments');

        $remaining_ppmp = (int) $db->count_all(db_prefix() . 'procurement_ppmp');
        $remaining_pr = (int) $db->count_all(db_prefix() . 'pr_requests');
        if ($remaining_ppmp > 0 || $remaining_pr > 0) {
            throw new RuntimeException('Force wipe incomplete. Remaining PPMP: ' . $remaining_ppmp . ', remaining PR: ' . $remaining_pr . '.');
        }

        log_activity('Development full PPMP/PR clear executed. [PPMP count: ' . count($ppmp_ids) . ', PR count: ' . count($pr_ids) . ', deleted files: ' . $deleted_files . ']');

        return [
            'ppmp_count' => count($ppmp_ids),
            'pr_count' => count($pr_ids),
            'deleted_files' => $deleted_files,
        ];
    }

    protected function force_truncate_development_procurement_tables()
    {
        $db = $this->db;

        $tables = [
            db_prefix() . 'procurement_purchase_requests',
            db_prefix() . 'pr_workflow_route_staff',
            db_prefix() . 'pr_workflow_step_assignments',
            db_prefix() . 'pr_vendor_quotation_items',
            db_prefix() . 'pr_vendor_quotation_attachments',
            db_prefix() . 'pr_vendor_quotations',
            db_prefix() . 'pr_rfq_recipients',
            db_prefix() . 'pr_rfqs',
            db_prefix() . 'pr_abstract_items',
            db_prefix() . 'pr_abstracts',
            db_prefix() . 'pr_purchase_order_items',
            db_prefix() . 'pr_purchase_orders',
            db_prefix() . 'pr_financial_document_items',
            db_prefix() . 'pr_financial_documents',
            db_prefix() . 'pr_inventory_document_items',
            db_prefix() . 'pr_inventory_documents',
            db_prefix() . 'pr_document_access',
            db_prefix() . 'pr_document_view_log',
            db_prefix() . 'pr_document_duki',
            db_prefix() . 'pr_document_signoffs',
            db_prefix() . 'pr_documents',
            db_prefix() . 'pr_workflow_routes',
            db_prefix() . 'pr_workflow_steps',
            db_prefix() . 'pr_step_audit',
            db_prefix() . 'pr_step_returns',
            db_prefix() . 'pr_activity_log',
            db_prefix() . 'pr_approvals',
            db_prefix() . 'pr_request_items',
            db_prefix() . 'pr_attention_states',
            db_prefix() . 'pr_request_flags',
            db_prefix() . 'pr_requests',
            db_prefix() . 'procurement_ppmp_item_attachments',
            db_prefix() . 'procurement_ppmp_items',
            db_prefix() . 'procurement_ppmp_common_items',
            db_prefix() . 'procurement_ppmp_attachments',
            db_prefix() . 'procurement_ppmp_comments',
            db_prefix() . 'procurement_ppmp_approvals',
            db_prefix() . 'procurement_ppmp_attention_states',
            db_prefix() . 'procurement_ppmp',
        ];

        $db->query('SET FOREIGN_KEY_CHECKS=0');
        try {
            foreach ($tables as $table) {
                if ($db->table_exists($table)) {
                    $db->query('TRUNCATE TABLE `' . $table . '`');
                }
            }
        } finally {
            $db->query('SET FOREIGN_KEY_CHECKS=1');
        }
    }

    protected function perform_development_ppmp_generation($ppmp_type, $count = 30)
    {
        $ppmp_type = strtolower(trim((string) $ppmp_type));
        if ($ppmp_type === 'special') {
            $ppmp_type = defined('PPMP_TYPE_SUPPLEMENTAL') ? PPMP_TYPE_SUPPLEMENTAL : 'supplemental';
        }
        if (!in_array($ppmp_type, ['common', defined('PPMP_TYPE_SUPPLEMENTAL') ? PPMP_TYPE_SUPPLEMENTAL : 'supplemental'], true)) {
            throw new RuntimeException('Unsupported PPMP type for development generation.');
        }

        $this->load->model('procurement/procurement_model');
        $this->load->model('procurement_request/procurement_request_model');

        $programs = array_values(array_filter($this->procurement_request_model->get_hierarchy_programs(true), function ($program) {
            return !empty($program->id);
        }));
        if (empty($programs)) {
            throw new RuntimeException('No active hierarchy programs found.');
        }
        $programs = array_slice($programs, 0, 5);

        $requestor_candidates = $this->get_development_ppmp_requestor_candidates();
        if (empty($requestor_candidates['all'])) {
            throw new RuntimeException('No requestor-capable hierarchy assignments found. Configure Staff Office Assignments first.');
        }

        $departments = $this->procurement_model->get_departments(true);
        $categories = $this->db->select('id')->from(db_prefix() . 'procurement_categories')->order_by('id', 'ASC')->get()->result_array();
        $general_descriptions = $this->db->select('id')->from(db_prefix() . 'procurement_general_descriptions')->order_by('id', 'ASC')->get()->result_array();
        $project_types = $this->db->select('id')->from(db_prefix() . 'procurement_project_types')->order_by('id', 'ASC')->get()->result_array();
        $modes = $this->db->select('id')->from(db_prefix() . 'procurement_modes')->order_by('id', 'ASC')->get()->result_array();
        $fund_sources = $this->db->select('id')->from(db_prefix() . 'procurement_fund_sources')->order_by('id', 'ASC')->get()->result_array();
        $catalog_items = $this->db->select('id, description, long_description, rate, unit')
            ->from(db_prefix() . 'items')
            ->where('rate >', 0)
            ->order_by('id', 'ASC')
            ->get()
            ->result_array();

        if (empty($departments) || empty($categories) || empty($general_descriptions) || empty($project_types) || empty($modes) || empty($fund_sources)) {
            throw new RuntimeException('Required PPMP reference data is incomplete.');
        }
        if ($ppmp_type === 'common' && empty($catalog_items)) {
            throw new RuntimeException('No CSE catalog items found in tblitems.');
        }

        $role_sequence = array_merge(
            array_fill(0, 10, 'vp_program'),
            array_fill(0, 5, 'director'),
            array_fill(0, 5, 'office_head'),
            array_fill(0, 5, 'focal_person'),
            array_fill(0, 5, 'staff')
        );
        $amount_targets = $this->build_development_amount_targets((int) $count);
        shuffle($role_sequence);
        shuffle($amount_targets);

        $created_ids = [];
        $type_label = $ppmp_type === 'common' ? 'CSE' : 'Supplemental';
        $today = date('Y-m-d');
        $department_fallback_id = (int) ($departments[0]['id'] ?? 0);

        $this->db->trans_begin();

        for ($i = 0; $i < $count; $i++) {
            $program = $programs[$i % count($programs)];
            $role_code = $role_sequence[$i] ?? 'staff';
            $target = $amount_targets[$i] ?? $this->build_development_amount_target('mid');
            $candidate = $this->pick_development_requestor_candidate($requestor_candidates, (int) $program->id, $role_code);
            $department_id = (int) ($candidate['department_id'] ?? 0);
            if ($department_id <= 0) {
                $department_id = $department_fallback_id;
            }

            $start_month = str_pad((string) mt_rand(1, 9), 2, '0', STR_PAD_LEFT);
            $start_day = str_pad((string) mt_rand(1, 20), 2, '0', STR_PAD_LEFT);
            $start_procurement = date('Y') . '-' . $start_month . '-' . $start_day;
            $end_procurement = date('Y-m-d', strtotime($start_procurement . ' +20 days'));
            $expected_delivery = date('Y-m-d', strtotime($end_procurement . ' +30 days'));

            $ppmp_id = (int) $this->procurement_model->create_ppmp([
                'ppmp_type' => $ppmp_type,
                'staff_id' => (int) $candidate['staff_id'],
                'department_id' => $department_id,
                'project_purpose' => $this->build_development_ppmp_purpose($type_label, $i + 1, $program->program_name ?? ('Program ' . $program->id), $role_code),
                'general_description_id' => (int) $this->pick_development_array_value(array_column($general_descriptions, 'id')),
                'category_id' => (int) $this->pick_development_array_value(array_column($categories, 'id')),
                'project_type_id' => (int) $this->pick_development_array_value(array_column($project_types, 'id')),
                'mode_of_procurement_id' => (int) $this->pick_development_array_value(array_column($modes, 'id')),
                'pre_procurement_conference' => (string) $this->pick_development_array_value(['Yes', 'No', 'N/A']),
                'start_procurement' => $start_procurement,
                'end_procurement' => $end_procurement,
                'expected_delivery' => $expected_delivery,
                'fund_source_id' => (int) $this->pick_development_array_value(array_column($fund_sources, 'id')),
                'estimated_budget' => (float) $target['target_amount'],
            ]);

            if ($ppmp_id <= 0) {
                continue;
            }

            if ($ppmp_type === 'common') {
                $lines = $this->build_development_common_item_lines($catalog_items, $target);
                foreach ($lines as $line) {
                    $this->procurement_model->add_common_item([
                        'ppmp_id' => $ppmp_id,
                        'item_id' => (int) $line['item_id'],
                        'quantity' => (int) $line['quantity'],
                        'remarks' => (string) ($line['remarks'] ?? ''),
                    ]);
                }
            } else {
                $lines = $this->build_development_supplemental_item_lines($target, $i + 1);
                foreach ($lines as $line) {
                    $this->procurement_model->add_ppmp_item([
                        'ppmp_id' => $ppmp_id,
                        'product_name' => $line['product_name'],
                        'product_variant' => $line['product_variant'],
                        'product_description' => $line['product_description'],
                        'quantity' => (int) $line['quantity'],
                        'unit' => $line['unit'],
                        'unit_price' => (float) $line['unit_price'],
                        'remarks' => $line['remarks'],
                        'catalog_reference' => 'development_seed',
                    ]);
                }
            }

            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            $actual_total = (float) ($ppmp->total_amount ?? $target['target_amount']);
            $this->procurement_model->update_ppmp($ppmp_id, [
                'estimated_budget' => $actual_total,
                'department_id' => $department_id,
            ]);

            $this->db->where('id', $ppmp_id)->update(db_prefix() . 'procurement_ppmp', [
                'created_at' => $today . ' ' . str_pad((string) mt_rand(8, 16), 2, '0', STR_PAD_LEFT) . ':' . str_pad((string) mt_rand(0, 59), 2, '0', STR_PAD_LEFT) . ':00',
            ]);

            $created_ids[] = $ppmp_id;
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            throw new RuntimeException('Failed to generate development PPMP requests.');
        }

        $this->db->trans_commit();

        log_activity('Development PPMP generator executed. [type: ' . $ppmp_type . ', count: ' . count($created_ids) . ']');

        return [
            'count' => count($created_ids),
            'program_count' => count($programs),
            'type_label' => $type_label,
            'ids' => $created_ids,
        ];
    }

    protected function get_development_ppmp_requestor_candidates()
    {
        $today = date('Y-m-d');
        $rows = $this->db->select('a.staff_id, a.hierarchy_role_code, o.department_id, po.program_id, p.program_name, p.program_code, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'inner')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'inner')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('a.is_active', 1)
            ->where('a.can_be_requestor', 1)
            ->group_start()
                ->where('a.effective_from IS NULL', null, false)
                ->or_where('a.effective_from <=', $today)
            ->group_end()
            ->group_start()
                ->where('a.effective_to IS NULL', null, false)
                ->or_where('a.effective_to >=', $today)
            ->group_end()
            ->order_by('p.sort_order', 'ASC')
            ->order_by('a.staff_id', 'ASC')
            ->get()
            ->result_array();

        $bucketed = ['all' => []];
        foreach ($rows as $row) {
            $candidate = [
                'staff_id' => (int) ($row['staff_id'] ?? 0),
                'role_code' => (string) ($row['hierarchy_role_code'] ?? 'staff'),
                'department_id' => (int) ($row['department_id'] ?? 0),
                'program_id' => (int) ($row['program_id'] ?? 0),
                'program_name' => (string) ($row['program_name'] ?? ''),
                'program_code' => (string) ($row['program_code'] ?? ''),
                'staff_name' => (string) ($row['staff_name'] ?? ''),
            ];
            if ($candidate['staff_id'] <= 0) {
                continue;
            }
            $bucketed['all'][] = $candidate;
            $bucketed[$candidate['role_code']][] = $candidate;
        }

        return $bucketed;
    }

    protected function pick_development_requestor_candidate(array $candidates, $program_id, $role_code)
    {
        $role_candidates = $candidates[$role_code] ?? [];
        $program_role_candidates = array_values(array_filter($role_candidates, function ($candidate) use ($program_id) {
            return (int) ($candidate['program_id'] ?? 0) === (int) $program_id;
        }));
        if (!empty($program_role_candidates)) {
            return $program_role_candidates[array_rand($program_role_candidates)];
        }
        if (!empty($role_candidates)) {
            return $role_candidates[array_rand($role_candidates)];
        }

        $all = $candidates['all'] ?? [];
        if (empty($all)) {
            throw new RuntimeException('No requestor candidates available for PPMP seeding.');
        }

        $program_candidates = array_values(array_filter($all, function ($candidate) use ($program_id) {
            return (int) ($candidate['program_id'] ?? 0) === (int) $program_id;
        }));
        if (!empty($program_candidates)) {
            return $program_candidates[array_rand($program_candidates)];
        }

        return $all[array_rand($all)];
    }

    protected function build_development_amount_targets($count)
    {
        $targets = [];
        for ($i = 0; $i < min(5, $count); $i++) {
            $targets[] = $this->build_development_amount_target('micro');
        }
        for ($i = 0; $i < min(10, max(0, $count - count($targets))); $i++) {
            $targets[] = $this->build_development_amount_target('mid');
        }
        while (count($targets) < $count) {
            $targets[] = $this->build_development_amount_target('large');
        }

        return $targets;
    }

    protected function build_development_amount_target($tier)
    {
        switch ($tier) {
            case 'micro':
                return ['tier' => 'micro', 'min' => 200, 'max' => 999, 'target_amount' => mt_rand(200, 950)];
            case 'large':
                return ['tier' => 'large', 'min' => 200000, 'max' => 420000, 'target_amount' => mt_rand(200000, 420000)];
            case 'mid':
            default:
                return ['tier' => 'mid', 'min' => 10000, 'max' => 50000, 'target_amount' => mt_rand(10000, 50000)];
        }
    }

    protected function build_development_common_item_lines(array $catalog_items, array $target)
    {
        $tier = (string) ($target['tier'] ?? 'mid');
        $min = (float) ($target['min'] ?? 0);
        $max = (float) ($target['max'] ?? 0);

        $pool = array_values(array_filter($catalog_items, function ($item) use ($tier, $max) {
            $rate = (float) ($item['rate'] ?? 0);
            if ($rate <= 0) {
                return false;
            }
            if ($tier === 'micro') {
                return $rate <= max(1000, $max);
            }
            return true;
        }));
        if (empty($pool)) {
            $pool = $catalog_items;
        }

        for ($attempt = 0; $attempt < 60; $attempt++) {
            $working_pool = $pool;
            shuffle($working_pool);
            $line_count = $tier === 'micro' ? mt_rand(1, 2) : ($tier === 'mid' ? mt_rand(2, 4) : mt_rand(3, 6));
            $line_count = min($line_count, count($working_pool));
            $lines = [];
            $total = 0.0;

            for ($i = 0; $i < $line_count; $i++) {
                $item = $working_pool[$i];
                $rate = max(1, (float) ($item['rate'] ?? 0));
                if ($i === $line_count - 1) {
                    $remaining_min = max(1, $min - $total);
                    $remaining_max = max($remaining_min, $max - $total);
                    $min_qty = max(1, (int) ceil($remaining_min / $rate));
                    $max_qty = max($min_qty, (int) floor($remaining_max / $rate));
                    if ($max_qty < $min_qty) {
                        continue 2;
                    }
                    $qty = mt_rand($min_qty, max($min_qty, min($max_qty, $min_qty + ($tier === 'large' ? 40 : 12))));
                } else {
                    $remaining_budget = max(1, $max - $total);
                    $max_qty = max(1, (int) floor(($remaining_budget / max(1, $line_count - $i)) / $rate));
                    $qty = mt_rand(1, max(1, min($max_qty, $tier === 'large' ? 25 : 8)));
                }

                $total += $qty * $rate;
                $lines[] = [
                    'item_id' => (int) $item['id'],
                    'quantity' => $qty,
                    'remarks' => 'Development seed ' . strtoupper($tier) . ' line',
                ];
            }

            if ($total >= $min && $total <= $max) {
                return $lines;
            }
        }

        usort($pool, function ($left, $right) {
            return ((float) ($left['rate'] ?? 0)) <=> ((float) ($right['rate'] ?? 0));
        });
        $fallback = $pool[0] ?? null;
        if (!$fallback) {
            throw new RuntimeException('Unable to build common PPMP lines from the CSE catalog.');
        }

        $rate = max(1, (float) ($fallback['rate'] ?? 0));
        $qty = max(1, (int) ceil(((float) ($target['target_amount'] ?? $min)) / $rate));

        return [[
            'item_id' => (int) $fallback['id'],
            'quantity' => $qty,
            'remarks' => 'Development seed fallback line',
        ]];
    }

    protected function build_development_supplemental_item_lines(array $target, $seed_no)
    {
        $tier = (string) ($target['tier'] ?? 'mid');
        $target_amount = (float) ($target['target_amount'] ?? 0);
        $line_count = $tier === 'micro' ? mt_rand(1, 2) : ($tier === 'mid' ? mt_rand(2, 4) : mt_rand(3, 5));
        $lines = [];
        $remaining = $target_amount;

        for ($i = 0; $i < $line_count; $i++) {
            $is_last = $i === ($line_count - 1);
            if ($is_last) {
                $quantity = mt_rand(1, 4);
                $unit_price = max(50, round($remaining / max(1, $quantity), 2));
            } else {
                $quantity = mt_rand(1, $tier === 'large' ? 10 : 4);
                if ($tier === 'micro') {
                    $unit_price = mt_rand(50, 400);
                } elseif ($tier === 'mid') {
                    $unit_price = mt_rand(1500, 9000);
                } else {
                    $unit_price = mt_rand(8000, 45000);
                }
                if (($quantity * $unit_price) >= $remaining) {
                    $unit_price = max(100, floor(($remaining / max(1, $quantity + 1)) * 100) / 100);
                }
            }

            $total = round($quantity * $unit_price, 2);
            $remaining = max(0, round($remaining - $total, 2));
            $lines[] = [
                'product_name' => 'Development Supplemental Item ' . $seed_no . '-' . ($i + 1),
                'product_variant' => 'DEV-' . strtoupper($tier) . '-' . str_pad((string) $seed_no, 3, '0', STR_PAD_LEFT) . '-' . ($i + 1),
                'product_description' => 'Development-generated supplemental procurement item for end-to-end testing.',
                'quantity' => $quantity,
                'unit' => (string) $this->pick_development_array_value(['unit', 'pcs', 'set', 'lot']),
                'unit_price' => $unit_price,
                'remarks' => 'Development seed ' . strtoupper($tier) . ' supplemental line',
            ];
        }

        return $lines;
    }

    protected function pick_development_array_value(array $values)
    {
        if (empty($values)) {
            return null;
        }

        return $values[array_rand($values)];
    }

    protected function build_development_ppmp_purpose($type_label, $sequence_no, $program_name, $role_code)
    {
        $role_labels = [
            'vp_program' => 'VP',
            'director' => 'Dean/Director',
            'office_head' => 'Office Head',
            'focal_person' => 'Focal Person',
            'staff' => 'Staff',
        ];

        return 'Development Seed ' . strtoupper($type_label) . ' PPMP #' . str_pad((string) $sequence_no, 2, '0', STR_PAD_LEFT)
            . ' - ' . trim((string) $program_name)
            . ' - Requested by ' . ($role_labels[$role_code] ?? ucfirst(str_replace('_', ' ', (string) $role_code)));
    }

    protected function delete_pr_test_records(array $pr_ids)
    {
        $pr_ids = array_values(array_unique(array_map('intval', $pr_ids)));
        if (empty($pr_ids)) {
            return;
        }

        $db = $this->db;

        $rfq_ids = array_column($db->select('id')->from(db_prefix() . 'pr_rfqs')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $quotation_ids = [];
        if (!empty($rfq_ids)) {
            $quotation_ids = array_column($db->select('id')->from(db_prefix() . 'pr_vendor_quotations')->where_in('rfq_id', $rfq_ids)->get()->result_array(), 'id');
        }
        $document_ids = array_column($db->select('id')->from(db_prefix() . 'pr_documents')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $route_ids = array_column($db->select('id')->from(db_prefix() . 'pr_workflow_routes')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $step_ids = array_column($db->select('id')->from(db_prefix() . 'pr_workflow_steps')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $abstract_ids = array_column($db->select('id')->from(db_prefix() . 'pr_abstracts')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $po_ids = array_column($db->select('id')->from(db_prefix() . 'pr_purchase_orders')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $financial_ids = array_column($db->select('id')->from(db_prefix() . 'pr_financial_documents')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        $inventory_ids = array_column($db->select('id')->from(db_prefix() . 'pr_inventory_documents')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');

        if (!empty($quotation_ids)) {
            $db->where_in('quotation_id', $quotation_ids)->delete(db_prefix() . 'pr_vendor_quotation_items');
            $db->where_in('quotation_id', $quotation_ids)->delete(db_prefix() . 'pr_vendor_quotation_attachments');
            $db->where_in('id', $quotation_ids)->delete(db_prefix() . 'pr_vendor_quotations');
        }
        if (!empty($rfq_ids)) {
            $db->where_in('rfq_id', $rfq_ids)->delete(db_prefix() . 'pr_rfq_recipients');
            $db->where_in('id', $rfq_ids)->delete(db_prefix() . 'pr_rfqs');
        }
        if (!empty($abstract_ids)) {
            $db->where_in('abstract_id', $abstract_ids)->delete(db_prefix() . 'pr_abstract_items');
            $db->where_in('id', $abstract_ids)->delete(db_prefix() . 'pr_abstracts');
        }
        if (!empty($po_ids)) {
            $db->where_in('po_id', $po_ids)->delete(db_prefix() . 'pr_purchase_order_items');
            $db->where_in('id', $po_ids)->delete(db_prefix() . 'pr_purchase_orders');
        }
        if (!empty($financial_ids)) {
            $db->where_in('document_id', $financial_ids)->delete(db_prefix() . 'pr_financial_document_items');
            $db->where_in('id', $financial_ids)->delete(db_prefix() . 'pr_financial_documents');
        }
        if (!empty($inventory_ids)) {
            $db->where_in('document_id', $inventory_ids)->delete(db_prefix() . 'pr_inventory_document_items');
            $db->where_in('id', $inventory_ids)->delete(db_prefix() . 'pr_inventory_documents');
        }

        if (!empty($document_ids)) {
            $db->where_in('pr_document_id', $document_ids)->delete(db_prefix() . 'pr_document_access');
            $db->where_in('pr_document_id', $document_ids)->delete(db_prefix() . 'pr_document_view_log');
        }
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_document_duki');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_document_signoffs');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_documents');
        if (!empty($route_ids)) {
            $db->where_in('route_id', $route_ids)->delete(db_prefix() . 'pr_workflow_route_staff');
        }
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_workflow_routes');
        if (!empty($step_ids)) {
            $db->where_in('workflow_step_id', $step_ids)->delete(db_prefix() . 'pr_workflow_step_assignments');
        }
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_workflow_steps');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_step_audit');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_step_returns');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_activity_log');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_approvals');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_request_items');
        $db->where_in('pr_id', $pr_ids)->delete(db_prefix() . 'pr_attention_states');
        if ($db->table_exists(db_prefix() . 'procurement_purchase_requests')) {
            $db->where_in('pur_request_id', $pr_ids)->delete(db_prefix() . 'procurement_purchase_requests');
        }
        $db->where_in('id', $pr_ids)->delete(db_prefix() . 'pr_requests');
    }

    protected function delete_ppmp_test_records(array $ppmp_ids)
    {
        $ppmp_ids = array_values(array_unique(array_map('intval', $ppmp_ids)));
        if (empty($ppmp_ids)) {
            return;
        }

        $db = $this->db;
        $item_ids = array_column($db->select('id')->from(db_prefix() . 'procurement_ppmp_items')->where_in('ppmp_id', $ppmp_ids)->get()->result_array(), 'id');

        if (!empty($item_ids) && $db->table_exists(db_prefix() . 'procurement_ppmp_item_attachments')) {
            $db->where_in('ppmp_item_id', $item_ids)->delete(db_prefix() . 'procurement_ppmp_item_attachments');
        }

        $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_items');
        $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_common_items');
        $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_attachments');
        $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_comments');
        $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_approvals');
        if ($db->table_exists(db_prefix() . 'procurement_ppmp_attention_states')) {
            $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp_attention_states');
        }
        if ($db->table_exists(db_prefix() . 'procurement_purchase_requests')) {
            $db->where_in('ppmp_id', $ppmp_ids)->delete(db_prefix() . 'procurement_purchase_requests');
        }
        $db->where_in('id', $ppmp_ids)->delete(db_prefix() . 'procurement_ppmp');
    }

    protected function delete_pr_test_files(array $pr_ids)
    {
        $deleted = 0;
        $rows = $this->db->select('file_path')->from(db_prefix() . 'pr_documents')->where_in('pr_id', $pr_ids)->get()->result_array();
        foreach ($rows as $row) {
            $deleted += $this->delete_file_if_exists(FCPATH . ltrim((string) ($row['file_path'] ?? ''), '/\\'));
        }
        foreach ($pr_ids as $pr_id) {
            $deleted += $this->delete_directory_tree(FCPATH . 'uploads/procurement_request/pr_documents/' . (int) $pr_id);
        }
        return $deleted;
    }

    protected function delete_test_quotation_files_by_pr(array $pr_ids)
    {
        $deleted = 0;
        $rfq_ids = array_column($this->db->select('id')->from(db_prefix() . 'pr_rfqs')->where_in('pr_id', $pr_ids)->get()->result_array(), 'id');
        if (empty($rfq_ids)) {
            return 0;
        }
        $quotation_ids = array_column($this->db->select('id')->from(db_prefix() . 'pr_vendor_quotations')->where_in('rfq_id', $rfq_ids)->get()->result_array(), 'id');
        if (empty($quotation_ids)) {
            return 0;
        }
        $rows = $this->db->select('file_path')->from(db_prefix() . 'pr_vendor_quotation_attachments')->where_in('quotation_id', $quotation_ids)->get()->result_array();
        foreach ($rows as $row) {
            $deleted += $this->delete_file_if_exists(FCPATH . ltrim((string) ($row['file_path'] ?? ''), '/\\'));
        }
        return $deleted;
    }

    protected function delete_ppmp_test_files(array $ppmp_ids)
    {
        $deleted = 0;
        $rows = $this->db->select('file_name')->from(db_prefix() . 'procurement_ppmp_attachments')->where_in('ppmp_id', $ppmp_ids)->get()->result_array();
        foreach ($rows as $row) {
            $deleted += $this->delete_file_if_exists(FCPATH . 'uploads/procurement/' . (string) ($row['file_name'] ?? ''));
        }
        if ($this->db->table_exists(db_prefix() . 'procurement_ppmp_item_attachments')) {
            $item_rows = $this->db->select('file_name')->from(db_prefix() . 'procurement_ppmp_item_attachments')->where_in('ppmp_id', $ppmp_ids)->get()->result_array();
            foreach ($item_rows as $row) {
                $deleted += $this->delete_file_if_exists(FCPATH . 'uploads/procurement/item_attachments/' . (string) ($row['file_name'] ?? ''));
            }
        }
        return $deleted;
    }

    protected function delete_file_if_exists($path)
    {
        if ($path && file_exists($path) && is_file($path)) {
            @unlink($path);
            return 1;
        }
        return 0;
    }

    protected function delete_directory_tree($path)
    {
        $deleted = 0;
        if (!$path || !is_dir($path)) {
            return 0;
        }

        $items = array_diff(scandir($path), ['.', '..']);
        foreach ($items as $item) {
            $full_path = $path . DIRECTORY_SEPARATOR . $item;
            if (is_dir($full_path)) {
                $deleted += $this->delete_directory_tree($full_path);
            } elseif (is_file($full_path)) {
                @unlink($full_path);
                $deleted++;
            }
        }
        @rmdir($path);

        return $deleted;
    }

    public function two_factor($type = 'email')
    {
        $this->render_two_factor($type, 1);
    }

    public function two_factor_v2($type = 'email')
    {
        $this->render_two_factor($type, 2);
    }

    protected function render_two_factor($type = 'email', $version = 1)
    {
        if (! $this->session->has_userdata('_two_factor_auth_established')) {
            show_404();
        }

        $this->set_admin_auth_version($version);
        $this->form_validation->set_rules('code', _l('two_factor_authentication_code'), 'required');

        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                $code  = $this->input->post('code');
                $code  = trim($code);
                $email = $this->session->userdata('_two_factor_auth_staff_email');
                if ($this->Authentication_model->is_two_factor_code_valid($code, $email) && $type === 'email') {
                    $this->session->unset_userdata('_two_factor_auth_staff_email');

                    $user = $this->Authentication_model->get_user_by_two_factor_auth_code($code);
                    $this->Authentication_model->clear_two_factor_auth_code($user->staffid);
                    $this->Authentication_model->two_factor_auth_login($user);
                    $this->session->unset_userdata('_two_factor_auth_established');
                    $this->load->model('announcements_model');
                    $this->announcements_model->set_announcements_as_read_except_last_one(get_staff_user_id(), true);

                    maybe_redirect_to_previous_url();

                    hooks()->do_action('after_staff_login');
                    redirect(admin_url());
                } elseif ($this->Authentication_model->is_google_two_factor_code_valid($code) && $type === 'app') {
                    $user = get_staff($this->session->userdata('tfa_staffid'));
                    $this->Authentication_model->two_factor_auth_login($user);
                    $this->session->unset_userdata('_two_factor_auth_established');
                    $this->load->model('announcements_model');
                    $this->announcements_model->set_announcements_as_read_except_last_one(get_staff_user_id(), true);

                    maybe_redirect_to_previous_url();

                    hooks()->do_action('after_staff_login');
                    redirect(admin_url());
                } else {
                    log_activity('Failed Two factor authentication attempt [Staff Name: ' . get_staff_full_name() . ', IP: ' . $this->input->ip_address() . ']');

                    set_alert('danger', _l('two_factor_code_not_valid'));
                    redirect($this->get_admin_auth_url($version, 'two_factor/' . $type));
                }
            }
        }

        $this->load->view($this->get_admin_auth_view_path($version, 'set_two_factor_auth_code'));
    }

    public function forgot_password()
    {
        $this->render_forgot_password(1);
    }

    public function forgot_password_v2()
    {
        $this->render_forgot_password(2);
    }

    protected function render_forgot_password($version = 1)
    {
        if (is_staff_logged_in()) {
            redirect(admin_url());
        }
        $this->set_admin_auth_version($version);
        $this->form_validation->set_rules('email', _l('admin_auth_login_email'), 'trim|required|valid_email|callback_email_exists');
        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                $success = $this->Authentication_model->forgot_password($this->input->post('email'), true, [
                    'auth_version' => $version,
                ]);
                if (is_array($success) && isset($success['memberinactive'])) {
                    set_alert('danger', _l('inactive_account'));
                    redirect($this->get_admin_auth_url($version, 'forgot_password'));
                } elseif ($success == true) {
                    set_alert('success', _l('check_email_for_resetting_password'));
                    redirect($this->get_admin_auth_url($version));
                } else {
                    set_alert('danger', _l('error_setting_new_password_key'));
                    redirect($this->get_admin_auth_url($version, 'forgot_password'));
                }
            }
        }
        $this->load->view($this->get_admin_auth_view_path($version, 'forgot_password'));
    }

    public function reset_password($staff, $userid, $new_pass_key)
    {
        $this->render_reset_password($staff, $userid, $new_pass_key, 1);
    }

    public function reset_password_v2($staff, $userid, $new_pass_key)
    {
        $this->render_reset_password($staff, $userid, $new_pass_key, 2);
    }

    protected function render_reset_password($staff, $userid, $new_pass_key, $version = 1)
    {
        $this->set_admin_auth_version($version);
        if (! $this->Authentication_model->can_reset_password($staff, $userid, $new_pass_key)) {
            set_alert('danger', _l('password_reset_key_expired'));
            redirect($this->get_admin_auth_url($version));
        }
        $this->form_validation->set_rules('password', _l('admin_auth_reset_password'), 'required');
        $this->form_validation->set_rules('passwordr', _l('admin_auth_reset_password_repeat'), 'required|matches[password]');
        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                hooks()->do_action('before_user_reset_password', [
                    'staff'  => $staff,
                    'userid' => $userid,
                ]);
                $success = $this->Authentication_model->reset_password($staff, $userid, $new_pass_key, $this->input->post('passwordr', false));
                if (is_array($success) && $success['expired'] == true) {
                    set_alert('danger', _l('password_reset_key_expired'));
                } elseif ($success == true) {
                    hooks()->do_action('after_user_reset_password', [
                        'staff'  => $staff,
                        'userid' => $userid,
                    ]);
                    set_alert('success', _l('password_reset_message'));
                } else {
                    set_alert('danger', _l('password_reset_message_fail'));
                }
                redirect($this->get_admin_auth_url($version));
            }
        }
        $this->load->view($this->get_admin_auth_view_path($version, 'reset_password'));
    }

    public function set_password($staff, $userid, $new_pass_key)
    {
        $this->render_set_password($staff, $userid, $new_pass_key, 1);
    }

    public function set_password_v2($staff, $userid, $new_pass_key)
    {
        $this->render_set_password($staff, $userid, $new_pass_key, 2);
    }

    protected function render_set_password($staff, $userid, $new_pass_key, $version = 1)
    {
        $this->set_admin_auth_version($version);
        if (! $this->Authentication_model->can_set_password($staff, $userid, $new_pass_key)) {
            set_alert('danger', _l('password_reset_key_expired'));
            if ($staff == 1) {
                redirect($this->get_admin_auth_url($version));
            } else {
                redirect(site_url('authentication'));
            }
        }
        $this->form_validation->set_rules('password', _l('admin_auth_set_password'), 'required');
        $this->form_validation->set_rules('passwordr', _l('admin_auth_set_password_repeat'), 'required|matches[password]');
        if ($this->input->post()) {
            if ($this->form_validation->run() !== false) {
                $success = $this->Authentication_model->set_password($staff, $userid, $new_pass_key, $this->input->post('passwordr', false));
                if (is_array($success) && $success['expired'] == true) {
                    set_alert('danger', _l('password_reset_key_expired'));
                } elseif ($success == true) {
                    set_alert('success', _l('password_reset_message'));
                } else {
                    set_alert('danger', _l('password_reset_message_fail'));
                }
                if ($staff == 1) {
                    redirect($this->get_admin_auth_url($version));
                } else {
                    redirect(site_url());
                }
            }
        }
        $this->load->view($this->get_admin_auth_view_path($version, 'set_password'));
    }

    public function logout()
    {
        $this->Authentication_model->logout();
        hooks()->do_action('after_user_logout');
        redirect(admin_url('authentication'));
    }

    public function email_exists($email)
    {
        $total_rows = total_rows(db_prefix() . 'staff', [
            'email' => $email,
        ]);
        if ($total_rows == 0) {
            $this->form_validation->set_message('email_exists', _l('auth_reset_pass_email_not_found'));

            return false;
        }

        return true;
    }

    public function recaptcha($str = '')
    {
        return do_recaptcha_validation($str);
    }

    public function get_qr()
    {
        if (! is_staff_logged_in()) {
            ajax_access_denied();
        }

        $company_name = preg_replace('/:/', '-', get_option('companyname'));

        if ($company_name == '') {
            // Colons is not allowed in the issuer name
            $company_name = rtrim(preg_replace('/^https?:\/\//', '', site_url()), '/') . ' - CRM';
        }

        $data = $this->Authentication_model->get_qr($company_name);
        $this->load->view('admin/includes/google_two_factor', $data);
    }

    protected function get_admin_auth_url($version = 1, $suffix = '')
    {
        $base = 'authentication';

        if ((int) $version === 2) {
            $base .= '/2';
        }

        if ($suffix !== '') {
            $base .= '/' . ltrim($suffix, '/');
        }

        return admin_url($base);
    }

    protected function get_admin_auth_view_path($version, $view)
    {
        $folder = (int) $version === 2 ? 'authentication_new' : 'authentication';

        return $folder . '/' . $view;
    }

    protected function set_admin_auth_version($version = 1)
    {
        $this->session->set_userdata('_admin_auth_version', (int) $version === 2 ? 2 : 1);
    }

    protected function get_login_v2_view_data()
    {
        $data = [
            'login_v2_announcements' => [],
            'login_v2_show_sso' => false,
        ];

        $this->load->model('announcements_model');
        $announcements = $this->announcements_model->get('', [
            'showtostaff' => 1,
        ], 3);

        $data['login_v2_announcements'] = is_array($announcements) ? $announcements : [];

        return $data;
    }
}
