<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Procurement_request extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
    }

    public function index()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $staff_id = get_staff_user_id();
        $data['stats']         = $this->pr_model->get_stats($staff_id);
        $data['recent']        = $this->pr_model->get_pending_for_staff($staff_id);
        $data['my_recent']     = $this->pr_model->get_visible_requests_for_staff($staff_id);
        $data['pending_count'] = count($this->pr_model->get_pending_for_staff($staff_id));
        $data['title']         = _l('pr_dashboard');

        $this->load->view('procurement_request/dashboard', $data);
    }
}
