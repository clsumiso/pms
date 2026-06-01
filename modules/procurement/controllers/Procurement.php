<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Procurement extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement/procurement_model', 'procurement_model');
        $this->load->helper('procurement/procurement');
        $this->load->helper('text');
    }

    /**
     * Dashboard
     */
    public function index()
    {
        if (!has_permission('procurement', '', 'view') && !$this->procurement_model->can_access_module(get_staff_user_id()) && !is_admin()) {
            access_denied('procurement');
        }

        $data['title']  = _l('procurement_dashboard');
        $data['stats']  = $this->procurement_model->get_dashboard_stats(get_staff_user_id());
        $data['pending'] = $this->procurement_model->get_pending_for_staff(get_staff_user_id());
        $data['can_create_ppmp'] = $this->procurement_model->can_create_ppmp(get_staff_user_id());

        $data['recent'] = $this->procurement_model->get_dashboard_recent_ppmp_records(get_staff_user_id(), 50);
        $data['workflow_steps'] = procurement_get_workflow_steps();

        $this->load->view('ppmp/dashboard', $data);
    }

    public function annual_plan()
    {
        $staff_id = get_staff_user_id();
        $can_view_all = is_admin();

        if (!$can_view_all && !$this->procurement_model->staff_has_capability($staff_id, 'view_own')) {
            if (!$this->procurement_model->can_access_module($staff_id)) {
                access_denied('procurement');
            }
        }

        $year = (int) $this->input->get('year');
        if ($year < 2000 || $year > ((int) date('Y') + 5)) {
            $year = (int) date('Y');
        }

        $data['title'] = _l('procurement_annual_procurement_plan');
        $data['selected_year'] = $year;
        $data['year_options'] = range((int) date('Y') + 1, 2020);
        $data['app_rows'] = $this->procurement_model->get_annual_procurement_plan($year, $staff_id);
        $data['app_summary'] = $this->procurement_model->get_annual_procurement_plan_summary($year, $staff_id);
        $data['can_view_all'] = $can_view_all;

        $this->load->view('annual_plan/index', $data);
    }

    public function annual_plan_widget_data()
    {
        $staff_id = get_staff_user_id();
        $can_view_all = is_admin();

        if (!$can_view_all && !$this->procurement_model->staff_has_capability($staff_id, 'view_own')) {
            if (!$this->procurement_model->can_access_module($staff_id)) {
                ajax_access_denied();
            }
        }

        $year = (int) $this->input->get('year');
        if ($year < 2000 || $year > ((int) date('Y') + 5)) {
            $year = (int) date('Y');
        }

        $page = (int) $this->input->get('page');
        if ($page < 1) {
            $page = 1;
        }
        $status = $this->input->get('status');
        $filters = [];
        if (in_array($status, [PPMP_STATUS_PENDING, PPMP_STATUS_APPROVED, PPMP_STATUS_RETURNED, PPMP_STATUS_REJECTED], true)) {
            $filters['overall_status'] = $status;
        }

        $summary = $this->procurement_model->get_widget_ppmp_summary($year, $staff_id);
        $result = $this->procurement_model->get_widget_ppmp_paginated(
            $year,
            $staff_id,
            $page,
            20,
            $filters
        );

        $payload = [
            'success'     => true,
            'page'        => $result['page'],
            'per_page'    => $result['per_page'],
            'total'       => $result['total'],
            'total_pages' => $result['total_pages'],
            'summary'     => [
                'total_records' => $summary['total_records'],
                'approved_total_cost' => procurement_format_money($summary['approved_total_cost']),
                'pending_total_cost' => procurement_format_money($summary['pending_total_cost']),
            ],
            'rows'        => [],
        ];

        foreach ($result['rows'] as $row) {
            $statusText = ucfirst($row['overall_status']);
            if ((int) $row['current_stage'] === PPMP_STAGE_COMPLETED && $row['overall_status'] === PPMP_STATUS_APPROVED) {
                $statusText = 'Approved';
            } elseif ((int) $row['current_stage'] === PPMP_STAGE_DRAFT && $row['overall_status'] === PPMP_STATUS_PENDING) {
                $statusText = 'Draft';
            } elseif ($row['overall_status'] === PPMP_STATUS_PENDING) {
                $statusText = 'Pending Review';
            }

            $payload['rows'][] = [
                'id' => (int) $row['id'],
                'control_number' => !empty($row['control_number'])
                    ? $row['control_number']
                    : 'Pending FMS Certification',
                'project_purpose' => $row['project_purpose'],
                'department_name' => $row['department_name'] ?: '--',
                'director_name' => $row['director_name'] ?: 'Unassigned',
                'requester_name' => $row['requester_name'] ?: '--',
                'total_cost' => procurement_format_money($row['app_total_cost']),
                'total_cost_value' => (float) $row['app_total_cost'],
                'stage_name' => procurement_get_stage_label((int) $row['current_stage']),
                'status_text' => $statusText,
                'record_date' => !empty($row['completed_at']) ? _dt($row['completed_at']) : _dt($row['created_at']),
                'record_timestamp' => !empty($row['completed_at']) ? strtotime($row['completed_at']) : strtotime($row['created_at']),
                'view_url' => admin_url('procurement/ppmp/view/' . $row['id']),
            ];
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }
}
