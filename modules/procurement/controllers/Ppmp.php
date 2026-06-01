<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Ppmp extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement/procurement_model', 'procurement_model');
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->helper('procurement/procurement');
        $this->load->helper('text');
    }

    protected function respond_json(array $payload)
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode($payload));
    }

    // ─── LIST ALL PPMP REQUESTS ──────────────────────────────────

    public function index()
    {
        $staff_id = get_staff_user_id();
        if (!has_permission('procurement', '', 'view') && !$this->procurement_model->can_access_module($staff_id) && !is_admin()) {
            access_denied('procurement');
        }
        $filters = [];
        if (!is_admin() && !$this->procurement_model->staff_has_capability($staff_id, 'view')) {
            $filters['staff_id'] = $staff_id;
        }
        $this->render_ppmp_list('all', $filters, _l('procurement_ppmp_list'), false);
    }

    /**
     * My Requests
     */
    public function my_requests()
    {
        $staff_id = get_staff_user_id();
        if (!$this->procurement_model->staff_has_capability($staff_id, 'view_own') && !is_admin()) {
            access_denied('procurement');
        }
        $this->render_ppmp_list('mine', ['staff_id' => $staff_id], _l('procurement_my_requests'), true);
    }

    /**
     * Pending Approvals for current staff
     */
    public function pending_approvals()
    {
        $staff_id = get_staff_user_id();
        $delegator_ids = method_exists($this->pr_model, 'get_end_user_delegator_ids_for_delegate')
            ? $this->pr_model->get_end_user_delegator_ids_for_delegate((int) $staff_id)
            : [];
        if (!$this->procurement_model->staff_has_capability($staff_id, 'approve') && empty($delegator_ids) && !is_admin()) {
            access_denied('procurement');
        }
        $filters = ['is_submitted' => 1];
        if (!empty($delegator_ids) && !$this->procurement_model->staff_has_capability($staff_id, 'approve') && !is_admin()) {
            $filters = [
                'staff_ids' => array_map('intval', $delegator_ids),
                'stage_in' => [PPMP_STAGE_DRAFT],
            ];
        } elseif (!is_admin()) {
            $filters['stage_in'] = $this->procurement_model->get_pending_stage_filters_for_staff($staff_id);
        }
        $this->render_ppmp_list('pending', $filters, _l('procurement_pending_approval'), false);
    }

    public function ppmp_pr()
    {
        $staff_id = get_staff_user_id();
        if (!$this->procurement_model->staff_has_capability($staff_id, 'view_own') && !is_admin() && !has_permission('procurement', '', 'view')) {
            access_denied('procurement');
        }

        if (is_admin() || has_permission('procurement', '', 'view')) {
            $ppmp_list = $this->procurement_model->get_ppmp_for_staff($staff_id);
        } else {
            $ppmp_list = $this->procurement_model->get_ppmp('', ['staff_id' => $staff_id]);
        }

        $approved_or_linked = [];
        foreach ($ppmp_list as $ppmp) {
            if ((int) $ppmp['current_stage'] === (int) PPMP_STAGE_COMPLETED || $ppmp['overall_status'] === PPMP_STATUS_APPROVED) {
                $approved_or_linked[] = $ppmp;
            }
        }

        $approved_or_linked = $this->decorate_ppmp_list_for_ui($approved_or_linked, $staff_id);
        $this->render_ppmp_list_from_array('ppmp_pr', $approved_or_linked, 'PPMP - PR', true);
    }

    protected function render_ppmp_list($view_type, array $filters, $title, $show_pr_column)
    {
        $staff_id = get_staff_user_id();
        $page = max(1, (int) ($this->input->get('page') ?: 1));
        $per_page = (int) ($this->input->get('per_page') ?: 10);
        if (!in_array($per_page, [5, 10, 15, 25, 50], true)) {
            $per_page = 10;
        }
        $sort_options = $this->get_ppmp_sort_options();
        $sort = (string) ($this->input->get('sort') ?: 'created_desc');
        if (!isset($sort_options[$sort])) {
            $sort = 'created_desc';
        }

        $pagination = $this->procurement_model->get_ppmp_paginated($filters, $page, $per_page, $sort);
        $ppmp_list = $this->decorate_ppmp_list_for_ui($pagination['rows'], $staff_id);

        $data['title'] = $title;
        $data['view_type'] = $view_type;
        $data['ppmp_list'] = $ppmp_list;
        $data['bodyclass'] = 'procurement-ppmp-list';
        $data['can_create_ppmp'] = $this->procurement_model->can_create_ppmp($staff_id);
        $data['can_edit_records'] = $this->procurement_model->staff_has_capability($staff_id, 'edit');
        $data['can_delete_records'] = $this->procurement_model->staff_has_capability($staff_id, 'delete');
        $data['can_create_pr'] = $this->procurement_model->staff_has_capability($staff_id, 'create_pr');
        $data['show_pr_column'] = $show_pr_column;
        $data['quick_filters'] = $this->build_ppmp_quick_filters($ppmp_list);
        $data['pagination'] = $pagination;
        $data['per_page'] = $pagination['per_page'];
        $data['sort'] = $sort;
        $data['sort_options'] = $sort_options;
        $data['scope_options'] = [
            'all' => admin_url('procurement/ppmp'),
            'mine' => admin_url('procurement/ppmp/my_requests'),
            'pending' => admin_url('procurement/ppmp/pending_approvals'),
        ];
        if ($show_pr_column) {
            $data['ppmp_pr_links_map'] = $this->procurement_model->get_ppmp_pr_links_map(array_column($ppmp_list, 'id'));
        }

        $this->load->view('ppmp/list', $data);
    }

    protected function render_ppmp_list_from_array($view_type, array $ppmp_list, $title, $show_pr_column)
    {
        $staff_id = get_staff_user_id();
        $page = max(1, (int) ($this->input->get('page') ?: 1));
        $per_page = (int) ($this->input->get('per_page') ?: 10);
        if (!in_array($per_page, [5, 10, 15, 25, 50], true)) {
            $per_page = 10;
        }
        $sort_options = $this->get_ppmp_sort_options();
        $sort = (string) ($this->input->get('sort') ?: 'created_desc');
        if (!isset($sort_options[$sort])) {
            $sort = 'created_desc';
        }

        usort($ppmp_list, function ($a, $b) use ($sort) {
            switch ($sort) {
                case 'created_asc': return strtotime($a['created_at']) <=> strtotime($b['created_at']);
                case 'budget_desc': return ((float) ($b['total_amount'] ?: $b['estimated_budget'])) <=> ((float) ($a['total_amount'] ?: $a['estimated_budget']));
                case 'budget_asc': return ((float) ($a['total_amount'] ?: $a['estimated_budget'])) <=> ((float) ($b['total_amount'] ?: $b['estimated_budget']));
                case 'requestor_asc': return strcasecmp((string) $a['staff_name'], (string) $b['staff_name']);
                case 'department_asc': return strcasecmp((string) $a['department_name'], (string) $b['department_name']);
                case 'stage_asc': return ((int) $a['current_stage']) <=> ((int) $b['current_stage']);
                case 'status_asc': return strcasecmp((string) $a['overall_status'], (string) $b['overall_status']);
                case 'created_desc':
                default: return strtotime($b['created_at']) <=> strtotime($a['created_at']);
            }
        });

        $total = count($ppmp_list);
        $offset = ($page - 1) * $per_page;
        $rows = array_slice($ppmp_list, $offset, $per_page);

        $data['title'] = $title;
        $data['view_type'] = $view_type;
        $data['ppmp_list'] = $rows;
        $data['bodyclass'] = 'procurement-ppmp-list';
        $data['can_create_ppmp'] = $this->procurement_model->can_create_ppmp($staff_id);
        $data['can_edit_records'] = $this->procurement_model->staff_has_capability($staff_id, 'edit');
        $data['can_delete_records'] = $this->procurement_model->staff_has_capability($staff_id, 'delete');
        $data['can_create_pr'] = $this->procurement_model->staff_has_capability($staff_id, 'create_pr');
        $data['show_pr_column'] = $show_pr_column;
        $data['quick_filters'] = $this->build_ppmp_quick_filters($ppmp_list);
        $data['pagination'] = [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
        ];
        $data['per_page'] = $per_page;
        $data['sort'] = $sort;
        $data['sort_options'] = $sort_options;
        $data['scope_options'] = [
            'all' => admin_url('procurement/ppmp'),
            'mine' => admin_url('procurement/ppmp/my_requests'),
            'pending' => admin_url('procurement/ppmp/pending_approvals'),
        ];
        if ($show_pr_column) {
            $data['ppmp_pr_links_map'] = $this->procurement_model->get_ppmp_pr_links_map(array_column($rows, 'id'));
        }

        $this->load->view('ppmp/list', $data);
    }

    protected function get_ppmp_sort_options()
    {
        return [
            'created_desc' => 'Newest first',
            'created_asc' => 'Oldest first',
            'budget_desc' => 'Highest amount',
            'budget_asc' => 'Lowest amount',
            'requestor_asc' => 'Requestor A-Z',
            'department_asc' => 'Department A-Z',
            'stage_asc' => 'Stage order',
            'status_asc' => 'Status A-Z',
        ];
    }

    protected function decorate_ppmp_list_for_ui(array $ppmp_list, $staff_id)
    {
        if (empty($ppmp_list)) {
            return $ppmp_list;
        }

        // ── Batch pre-fetch: eliminates N×(2 COUNT + 1 attention row + 1 unresolved count) queries ──
        $ppmp_ids = array_values(array_unique(array_map(function ($p) {
            return (int) ($p['id'] ?? 0);
        }, $ppmp_list)));

        $supplemental_ids = [];
        foreach ($ppmp_list as $p) {
            if ($this->procurement_model->normalize_ppmp_type($p['ppmp_type'] ?? '') === PPMP_TYPE_SUPPLEMENTAL) {
                $supplemental_ids[] = (int) ($p['id'] ?? 0);
            }
        }

        $this->procurement_model->batch_prime_ppmp_approval_counts($ppmp_ids);
        $this->procurement_model->batch_prime_ppmp_attention_rows($ppmp_ids, (int) $staff_id);
        if (!empty($supplemental_ids)) {
            $this->procurement_model->batch_prime_ppmp_unresolved_counts($supplemental_ids);
        }
        // ─────────────────────────────────────────────────────────────────────────────────────────

        foreach ($ppmp_list as &$ppmp) {
            $ppmp_object = (object) $ppmp;
            $ppmp['can_quick_review'] = $this->procurement_model->can_act_on_ppmp($ppmp_object, (int) $staff_id);
            $attention_state = $this->procurement_model->get_ppmp_attention_state($ppmp_object, (int) $staff_id);
            $ppmp['is_unread_for_user'] = !empty($attention_state['is_unread']) ? 1 : 0;
            $ppmp['stage_label'] = procurement_get_stage_label($ppmp['current_stage']);
            $ppmp['status_label'] = ucfirst((string) $ppmp['overall_status']);
            $pr_gate = $this->procurement_model->get_ppmp_pr_gate_state($ppmp_object, (int) $staff_id);
            $review_summary = $this->procurement_model->normalize_ppmp_type($ppmp['ppmp_type'] ?? '') === PPMP_TYPE_SUPPLEMENTAL
                ? $this->procurement_model->get_ppmp_unresolved_review_summary((int) ($ppmp['id'] ?? 0))
                : ['has_unresolved_items' => false, 'count' => 0];
            $ppmp['can_create_pr_now'] = !empty($pr_gate['allowed']) ? 1 : 0;
            $ppmp['pr_gate_message'] = (string) ($pr_gate['message'] ?? '');
            $ppmp['is_pr_fully_consumed'] = !empty($pr_gate['is_fully_consumed']) ? 1 : 0;
            $ppmp['has_unresolved_non_cse_items'] = !empty($review_summary['has_unresolved_items']) ? 1 : 0;
            $ppmp['unresolved_non_cse_count'] = (int) ($review_summary['count'] ?? 0);
        }
        unset($ppmp);

        return $ppmp_list;
    }

    protected function build_ppmp_quick_filters(array $ppmp_list)
    {
        $filters = [];
        $filters[] = [
            'key' => 'all',
            'label' => 'All',
            'count' => count($ppmp_list),
            'type' => 'all',
            'value' => '',
            'is_urgent' => false,
        ];

        $needs_review_count = 0;
        $new_only_count = 0;
        $stage_counts = [];
        $status_counts = [];

        foreach ($ppmp_list as $ppmp) {
            if (!empty($ppmp['can_quick_review'])) {
                $needs_review_count++;
            }
            if (!empty($ppmp['is_unread_for_user'])) {
                $new_only_count++;
            }

            $stage_key = (string) ($ppmp['current_stage'] ?? '');
            if ($stage_key !== '') {
                if (!isset($stage_counts[$stage_key])) {
                    $stage_counts[$stage_key] = [
                        'label' => procurement_get_stage_label((int) $ppmp['current_stage']),
                        'count' => 0,
                    ];
                }
                $stage_counts[$stage_key]['count']++;
            }

            $status_key = strtolower((string) ($ppmp['overall_status'] ?? ''));
            if ($status_key !== '') {
                if (!isset($status_counts[$status_key])) {
                    $status_counts[$status_key] = 0;
                }
                $status_counts[$status_key]++;
            }
        }

        $filters[] = [
            'key' => 'needs_review',
            'label' => 'Needs My Review',
            'count' => $needs_review_count,
            'type' => 'review',
            'value' => '1',
            'is_urgent' => $needs_review_count > 0,
        ];
        if ($new_only_count > 0) {
            $filters[] = [
                'key' => 'new_only',
                'label' => 'New Only',
                'count' => $new_only_count,
                'type' => 'unread',
                'value' => '1',
                'is_urgent' => false,
            ];
        }

        foreach ($stage_counts as $stage_key => $meta) {
            $filters[] = [
                'key' => 'stage_' . $stage_key,
                'label' => $meta['label'],
                'count' => $meta['count'],
                'type' => 'stage',
                'value' => $stage_key,
                'is_urgent' => false,
            ];
        }

        foreach (['pending', 'approved', 'returned', 'rejected'] as $status_key) {
            if (empty($status_counts[$status_key])) {
                continue;
            }
            $filters[] = [
                'key' => 'status_' . $status_key,
                'label' => ucfirst($status_key),
                'count' => $status_counts[$status_key],
                'type' => 'status',
                'value' => $status_key,
                'is_urgent' => false,
            ];
        }

        return $filters;
    }

    // ─── CREATE PPMP ─────────────────────────────────────────────

    /**
     * Create PPMP form (type = common or supplemental)
     */
    public function create($type = 'supplemental')
    {
        if (!has_permission('procurement', '', 'create') && !$this->procurement_model->can_create_ppmp(get_staff_user_id()) && !is_admin()) {
            access_denied('procurement');
        }

        $type = strtolower(trim((string) $type));
        if ($type === 'special') {
            $type = PPMP_TYPE_SUPPLEMENTAL;
        }
        if (!in_array($type, [PPMP_TYPE_COMMON, PPMP_TYPE_SUPPLEMENTAL], true)) {
            $type = PPMP_TYPE_SUPPLEMENTAL;
        }

        $data['title']                = _l('procurement_create_ppmp');
        $data['ppmp_type']            = $type;
        $data['categories']           = $this->procurement_model->get_categories();
        $data['general_descriptions'] = $this->procurement_model->get_general_descriptions();
        $data['project_types']        = $this->procurement_model->get_project_types();
        $data['procurement_modes']    = $this->procurement_model->get_procurement_modes();
        $data['fund_sources']         = $this->procurement_model->get_fund_sources();
        $data['departments']          = $this->procurement_model->get_departments();
        $data['project_titles']       = $this->procurement_model->get_project_titles(['show_in_dropdown' => true]);
        $data['project_title_prefixes'] = $this->procurement_model->get_project_title_prefixes();
        $data['resolved_general_description_id'] = $this->procurement_model->resolve_default_general_description_id($type);
        $data['allowed_extensions']   = $this->procurement_model->get_allowed_extensions();
        $data['pre_procurement_options'] = explode(',', $this->procurement_model->get_setting('procurement_pre_procurement_options', 'Yes,No,N/A'));
        $department_context = $this->procurement_model->get_staff_department_resolution((int) get_staff_user_id());
        $data['department_context'] = $department_context;
        $data['generated_cost_center'] = !empty($department_context['success'])
            ? $this->procurement_model->preview_next_cost_center((int) ($department_context['department_id'] ?? 0), (string) ($department_context['department_name'] ?? ''))
            : '';

        $this->load->view('ppmp/form', $data);
    }

    /**
     * Store PPMP (AJAX POST)
     */
    public function store()
    {
        if ($this->input->is_ajax_request()) {
            if (!has_permission('procurement', '', 'create') && !$this->procurement_model->can_create_ppmp(get_staff_user_id()) && !is_admin()) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            $data = $this->input->post();
            $data['staff_id'] = get_staff_user_id();
            $data['ppmp_type'] = $this->procurement_model->normalize_ppmp_type($data['ppmp_type'] ?? '');

            // Validate required fields with friendly labels
            $required = [
                'ppmp_type'                 => 'PPMP Type',
                'project_purpose'           => 'Project / Procurement Title',
                'category_id'               => 'Category',
                'project_type_id'           => 'Project Type',
                'mode_of_procurement_id'    => 'Mode of Procurement',
                'pre_procurement_conference' => 'Pre-Procurement Conference',
                'start_procurement'         => 'Start Procurement Date',
                'end_procurement'           => 'End Procurement Date',
                'expected_delivery'         => 'Expected Delivery Date',
                'fund_source_parent_id'     => 'Parent Fund Source',
            ];

            $missing = [];
            foreach ($required as $field => $label) {
                if (empty($data[$field])) {
                    $missing[] = $label;
                }
            }

            if (!empty($missing)) {
                echo json_encode(['success' => false, 'message' => 'Please fill in: ' . implode(', ', $missing)]);
                die();
            }

            $result = $this->procurement_model->create_ppmp($data);

            if (!empty($result['success'])) {
                echo json_encode([
                    'success'  => true,
                    'message'  => _l('procurement_saved_successfully'),
                    'ppmp_id'  => (int) $result['ppmp_id'],
                    'redirect' => admin_url('procurement/ppmp/edit/' . (int) $result['ppmp_id']),
                ]);
            } else {
                echo json_encode(['success' => false, 'message' => $result['message'] ?: _l('procurement_error_occurred')]);
            }
            die();
        }
    }

    // ─── EDIT PPMP ───────────────────────────────────────────────

    public function edit($id)
    {
        $ppmp = $this->procurement_model->get_ppmp($id);
        if (!$ppmp) {
            set_alert('danger', _l('procurement_not_found'));
            redirect(admin_url('procurement/ppmp'));
        }

        // Only owner can edit in draft, or admin
        $can_edit = $this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id());

        $data['title']                = _l('procurement_edit_ppmp');
        $data['ppmp']                 = $ppmp;
        $data['ppmp_type']            = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type);
        $data['can_edit']             = $can_edit;
        $data['categories']           = $this->procurement_model->get_categories();
        $data['general_descriptions'] = $this->procurement_model->get_general_descriptions();
        $data['project_types']        = $this->procurement_model->get_project_types();
        $data['procurement_modes']    = $this->procurement_model->get_procurement_modes();
        $data['fund_sources']         = $this->procurement_model->get_fund_sources();
        $data['departments']          = $this->procurement_model->get_departments();
        $data['project_titles']       = $this->procurement_model->get_project_titles(['show_in_dropdown' => true]);
        $data['project_title_prefixes'] = $this->procurement_model->get_project_title_prefixes();
        $data['resolved_general_description_id'] = (int) ($ppmp->general_description_id ?? $this->procurement_model->resolve_default_general_description_id($data['ppmp_type']));
        $data['allowed_extensions']   = $this->procurement_model->get_allowed_extensions();
        $data['pre_procurement_options'] = explode(',', $this->procurement_model->get_setting('procurement_pre_procurement_options', 'Yes,No,N/A'));
        $data['department_context'] = [
            'success' => true,
            'department_id' => (int) ($ppmp->department_id ?? 0),
            'department_name' => (string) ($ppmp->department_name ?? ''),
        ];
        $data['generated_cost_center'] = (string) ($ppmp->cost_center ?? '');

        // Items
        if ($this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_COMMON) {
            $data['items'] = $this->procurement_model->get_ppmp_common_items($id);
        } else {
            $data['items'] = $this->procurement_model->get_ppmp_items($id);
        }

        // Attachments, comments, approvals
        $data['attachments']      = $this->procurement_model->get_attachments($id);
        $data['allowed_extensions'] = $this->procurement_model->get_allowed_extensions();
        $data['comments']         = $this->procurement_model->get_comments($id);
        $data['approval_history'] = $this->procurement_model->get_approval_history($id);

        $this->load->view('ppmp/form', $data);
    }

    /**
     * Update PPMP (AJAX POST)
     */
    public function update($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($id);
            if (!$ppmp) {
                echo json_encode(['success' => false, 'message' => _l('procurement_not_found')]);
                die();
            }

            $can_edit = $this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id());
            if (!$can_edit) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            $data = $this->input->post();
            $result = $this->procurement_model->update_ppmp($id, $data);

            echo json_encode([
                'success' => !empty($result['success']),
                'message' => !empty($result['success']) ? _l('procurement_updated_successfully') : ($result['message'] ?: _l('procurement_error_occurred')),
            ]);
            die();
        }
    }

    /**
     * Delete PPMP (AJAX POST)
     */
    public function delete($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($id);
            if (!$ppmp) {
                echo json_encode(['success' => false, 'message' => _l('procurement_not_found')]);
                die();
            }

            if (!$this->procurement_model->can_delete_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            $result = $this->procurement_model->delete_ppmp($id);

            echo json_encode([
                'success'  => (bool) $result,
                'message'  => $result ? _l('procurement_deleted_successfully') : 'Only returned PPMP requests can be deleted by the original requestor.',
                'redirect' => admin_url('procurement/ppmp'),
            ]);
            die();
        }
    }

    // ─── VIEW PPMP (Read-Only) ───────────────────────────────────

    public function view($id)
    {
        $ppmp = $this->procurement_model->get_ppmp($id);
        if (!$ppmp) {
            set_alert('danger', _l('procurement_not_found'));
            redirect(admin_url('procurement/ppmp'));
        }

        if (!$this->procurement_model->can_view_ppmp($ppmp, get_staff_user_id())) {
            set_alert('danger', _l('procurement_no_permission'));
            redirect(admin_url('procurement/ppmp'));
        }

        $this->procurement_model->mark_ppmp_attention_read((int) $id, (int) get_staff_user_id());
        $ppmp = $this->procurement_model->get_ppmp($id);

        $data['title']           = _l('procurement_view_ppmp') . ' #' . $id;
        $data['ppmp']            = $ppmp;
        $data['ppmp_type']       = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type);
        $data['can_edit']        = false;
        $staff_id = (int) get_staff_user_id();
        $data['can_edit_record'] = $this->procurement_model->can_edit_ppmp($ppmp, $staff_id);
        $data['can_delegate_submit'] = !empty($this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($ppmp->staff_id ?? 0)))
            && (int) ($ppmp->current_stage ?? 0) === (int) PPMP_STAGE_DRAFT;
        $data['can_act']         = $this->procurement_model->can_act_on_ppmp($ppmp, get_staff_user_id());
        $data['can_item_review_resolution'] = $this->procurement_model->can_resolve_unresolved_supplemental_items($ppmp, get_staff_user_id());
        $data['can_skip']        = $this->procurement_model->can_bac_skip_stage($ppmp, get_staff_user_id());
        $data['pr_gate_state']   = $this->procurement_model->get_ppmp_pr_gate_state($ppmp, (int) get_staff_user_id());
        $data['can_create_pr']   = !empty($data['pr_gate_state']['allowed']);
        $data['can_view_printable'] = $this->procurement_model->can_view_ppmp_printable($ppmp, get_staff_user_id());
        $data['attention_state'] = $this->procurement_model->get_ppmp_attention_state($ppmp, (int) get_staff_user_id());
        $data['procurement_modes'] = $this->procurement_model->get_procurement_modes();

        if ($this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_COMMON) {
            $data['items'] = $this->procurement_model->get_ppmp_common_items($id);
        } else {
            $data['items'] = $this->procurement_model->get_ppmp_items($id);
        }

        $data['attachments']      = $this->procurement_model->get_attachments($id);
        $data['comments']         = $this->procurement_model->get_comments($id);
        $data['approval_history'] = $this->procurement_model->get_approval_history($id);
        $data['attention_notification_log'] = $this->procurement_model->get_ppmp_attention_notification_log((int) $id, 10);
        $data['ppmp_item_balances'] = $this->pr_model->get_ppmp_items($id);
        $data['current_user_has_signature'] = (bool) $this->pr_model->get_staff_signature(get_staff_user_id());
        $data['review_summary'] = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_SUPPLEMENTAL
            ? $this->procurement_model->get_ppmp_unresolved_review_summary((int) $id)
            : ['has_unresolved_items' => false, 'count' => 0];

        $this->load->view('ppmp/view', $data);
    }

    public function printable($id)
    {
        $context = $this->build_printable_context($id);
        if (!$context) {
            return;
        }

        try {
            $pdf = procurement_ppmp_pdf((object) $context);
        } catch (Exception $e) {
            echo $e->getMessage();
            die;
        }

        $filename = mb_strtoupper(slug_it('PPMP-' . ($context['ppmp']->control_number ?: ('REQUEST-' . $context['ppmp']->id)))) . '.pdf';
        $type = $this->input->get('output_type') ?: 'I';
        $pdf->Output($filename, $type);
    }

    public function download_printable($id)
    {
        $_GET['output_type'] = 'D';
        $this->printable($id);
    }

    public function tracker($id)
    {
        $ppmp = $this->procurement_model->get_ppmp($id);
        if (!$ppmp) {
            set_alert('danger', _l('procurement_not_found'));
            redirect(admin_url('procurement/ppmp'));
        }

        if (!$this->procurement_model->can_view_ppmp($ppmp, get_staff_user_id())) {
            set_alert('danger', _l('procurement_no_permission'));
            redirect(admin_url('procurement/ppmp'));
        }

        $this->procurement_model->mark_ppmp_attention_read((int) $id, (int) get_staff_user_id());
        $ppmp = $this->procurement_model->get_ppmp($id);

        $data['title'] = 'PPMP Request Tracker';
        $data['ppmp'] = $ppmp;
        $data['can_act'] = $this->procurement_model->can_act_on_ppmp($ppmp, (int) get_staff_user_id());
        $data['attention_state'] = $this->procurement_model->get_ppmp_attention_state($ppmp, (int) get_staff_user_id());
        $data['items'] = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_COMMON
            ? $this->procurement_model->get_ppmp_common_items($id)
            : $this->procurement_model->get_ppmp_items($id);
        $data['attachments'] = $this->procurement_model->get_attachments($id);
        $data['comments'] = $this->procurement_model->get_comments($id);
        $data['approval_history'] = $this->procurement_model->get_approval_history($id);
        $data['attention_notification_log'] = $this->procurement_model->get_ppmp_attention_notification_log((int) $id, 10);
        $data['purchase_request'] = $this->procurement_model->get_ppmp_purchase_request($id);
        $data['ppmp_item_balances'] = $this->pr_model->get_ppmp_items($id);
        $data['review_summary'] = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_SUPPLEMENTAL
            ? $this->procurement_model->get_ppmp_unresolved_review_summary((int) $id)
            : ['has_unresolved_items' => false, 'count' => 0];

        $this->load->view('ppmp/tracker', $data);
    }

    public function mark_unread($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        echo json_encode($this->procurement_model->set_ppmp_attention_unread((int) $id, (int) get_staff_user_id(), true));
    }

    public function mark_read($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        echo json_encode($this->procurement_model->set_ppmp_attention_unread((int) $id, (int) get_staff_user_id(), false));
    }

    protected function build_printable_context($id)
    {
        $ppmp = $this->procurement_model->get_ppmp($id);
        if (!$ppmp) {
            set_alert('danger', _l('procurement_not_found'));
            redirect(admin_url('procurement/ppmp'));
            return null;
        }

        if (!$this->procurement_model->can_view_ppmp_printable($ppmp, get_staff_user_id())) {
            set_alert('danger', 'Printable PPMP is only available after full approval and only for BAC Secretariat or Web Admin.');
            redirect(admin_url('procurement/ppmp/view/' . $id));
            return null;
        }

        $items = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_COMMON
            ? $this->procurement_model->get_ppmp_common_items($id)
            : $this->procurement_model->get_ppmp_items($id);

        $approval_history = $this->procurement_model->get_approval_history($id);
        $signatories = [
            'prepared_by' => [
                'name' => strtoupper($ppmp->staff_name ?: '—'),
                'role' => 'End User (Prepared By)',
                'signed_at' => !empty($ppmp->enduser_signed_at) ? $ppmp->enduser_signed_at : (!empty($ppmp->submitted_at) ? $ppmp->submitted_at : null),
            ],
            'department_head' => $this->build_print_signatory($approval_history, PPMP_STAGE_DEPT_HEAD, 'Department Head'),
            'bac_secretariat' => $this->build_print_signatory($approval_history, PPMP_STAGE_BAC_SECRETARIAT, 'Head of BAC Secretariat Office'),
            'fms' => $this->build_print_signatory($approval_history, PPMP_STAGE_FMS, 'FMS Fund Certifying'),
        ];

        return [
            'ppmp' => $ppmp,
            'items' => $items,
            'approval_history' => $approval_history,
            'signatories' => $signatories,
            'fiscal_year' => date('Y', strtotime($ppmp->created_at)),
            'mode_name' => $ppmp->final_mode_name ?: $ppmp->mode_of_procurement_name,
            'grand_total' => !empty($ppmp->total_amount) ? (float) $ppmp->total_amount : (float) $ppmp->estimated_budget,
        ];
    }

    protected function build_print_signatory(array $approval_history, $stage_ids, $default_role)
    {
        $stage_ids = (array) $stage_ids;
        foreach ($stage_ids as $stage_id) {
            foreach ($approval_history as $approval) {
                if ((int) $approval['stage_id'] === (int) $stage_id && $approval['action'] === 'approved') {
                    return [
                        'name' => strtoupper($approval['staff_name'] ?: '—'),
                        'role' => $default_role,
                        'signed_at' => $approval['created_at'] ?? null,
                    ];
                }
            }
        }

        return [
            'name' => '—',
            'role' => $default_role,
            'signed_at' => null,
        ];
    }

    // ─── APPROVAL FLOW DATA (AJAX) ───────────────────────────

    public function approval_flow_data($id)
    {
        if (!$this->input->is_ajax_request()) {
            show_404();
        }

        $ppmp = $this->procurement_model->get_ppmp($id);
        if (!$ppmp || !$this->procurement_model->can_view_ppmp($ppmp, get_staff_user_id())) {
            $this->respond_json(['success' => false, 'message' => 'Not found or no permission.']);
            return;
        }

        $approval_history = $this->procurement_model->get_approval_history($id);
        $review_summary   = $this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_SUPPLEMENTAL
            ? $this->procurement_model->get_ppmp_unresolved_review_summary((int) $id)
            : ['has_unresolved_items' => false, 'count' => 0];
        $can_create_pr = !empty($this->procurement_model->get_ppmp_pr_gate_state($ppmp, (int) get_staff_user_id())['allowed']);

        $resolve_role_name = function ($role_types, $department_id = null) {
            foreach ((array) $role_types as $rt) {
                // Pass 1: prefer department-specific row, then NULL-department (global)
                if (!empty($department_id)) {
                    $this->db->select('CONCAT(s.firstname, " ", s.lastname) as name');
                    $this->db->from(db_prefix() . 'procurement_roles pr');
                    $this->db->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left');
                    $this->db->where('pr.role_type', $rt);
                    $this->db->where('pr.is_active', 1);
                    $this->db->group_start()
                        ->where('pr.department_id', (int) $department_id)
                        ->or_where('pr.department_id IS NULL', null, false)
                    ->group_end();
                    $this->db->order_by('ISNULL(pr.department_id)', 'ASC');
                    $this->db->limit(1);
                    $row = $this->db->get()->row();
                    if ($row && !empty($row->name)) {
                        return strtoupper(trim($row->name));
                    }
                }

                // Pass 2: fall back to any active role of this type (no department filter)
                $this->db->select('CONCAT(s.firstname, " ", s.lastname) as name');
                $this->db->from(db_prefix() . 'procurement_roles pr');
                $this->db->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left');
                $this->db->where('pr.role_type', $rt);
                $this->db->where('pr.is_active', 1);
                $this->db->limit(1);
                $row = $this->db->get()->row();
                if ($row && !empty($row->name)) {
                    return strtoupper(trim($row->name));
                }
            }
            return null;
        };

        $get_approved_actor = function ($stage_ids) use ($approval_history) {
            foreach ((array) $stage_ids as $stage_id) {
                foreach ($approval_history as $a) {
                    if ((int) $a['stage_id'] === (int) $stage_id && $a['action'] === 'approved') {
                        return strtoupper(trim((string) $a['staff_name']));
                    }
                }
            }
            return null;
        };

        $tracker_steps = [
            [
                'stage_id'   => PPMP_STAGE_ENDUSER_SIGNED,
                'title'      => 'Requestor Submission',
                'actor'      => strtoupper((string) $ppmp->staff_name),
                'role_label' => 'End User / Requestor',
            ],
            [
                'stage_id'   => PPMP_STAGE_DEPT_HEAD,
                'title'      => 'Department Head Review',
                'actor'      => $get_approved_actor(PPMP_STAGE_DEPT_HEAD) ?: ($resolve_role_name('dept_head', (int) ($ppmp->department_id ?? 0)) ?: 'Department Head'),
                'role_label' => 'Department Head',
            ],
            [
                'stage_id'   => PPMP_STAGE_BAC_SECRETARIAT,
                'title'      => 'BAC Secretariat Review',
                'actor'      => $get_approved_actor(PPMP_STAGE_BAC_SECRETARIAT) ?: ($resolve_role_name('bac_secretariat') ?: 'BAC Secretariat'),
                'role_label' => 'Head, BAC Secretariat Office',
            ],
            [
                'stage_id'   => PPMP_STAGE_FUND_VERIFICATION,
                'title'      => 'Fund Verification',
                'actor'      => $get_approved_actor(PPMP_STAGE_FUND_VERIFICATION) ?: ($resolve_role_name('fund_verification') ?: 'Fund Verification Officer'),
                'role_label' => 'Fund Verification Officer',
            ],
            [
                'stage_id'   => PPMP_STAGE_FMS,
                'title'      => 'FMS Certification',
                'actor'      => $get_approved_actor(PPMP_STAGE_FMS) ?: ($resolve_role_name('fms') ?: 'Financial Management Services'),
                'role_label' => 'Director, Financial Management Services',
            ],
            [
                'stage_id'   => PPMP_STAGE_VP_RECOMMENDING,
                'title'      => 'Vice President Recommendation',
                'actor'      => $get_approved_actor(PPMP_STAGE_VP_RECOMMENDING) ?: ($resolve_role_name(['vp_admin', 'vp_academic', 'vp_business', 'vp_research']) ?: 'Concerned Vice President'),
                'role_label' => 'Concerned Vice President',
            ],
            [
                'stage_id'   => PPMP_STAGE_PRESIDENT,
                'title'      => 'University President Approval',
                'actor'      => $get_approved_actor(PPMP_STAGE_PRESIDENT) ?: ($resolve_role_name('president') ?: 'University President'),
                'role_label' => 'University President',
            ],
            [
                'stage_id'   => PPMP_STAGE_COMPLETED,
                'title'      => 'Purchase Request Creation',
                'actor'      => strtoupper((string) $ppmp->staff_name),
                'role_label' => 'Original Requestor',
            ],
        ];
        $tracker_steps = array_values(array_filter($tracker_steps, function ($step) {
            return procurement_ppmp_stage_visible_in_progress((int) $step['stage_id']);
        }));

        $president_skipped = false;
        foreach ($approval_history as $row) {
            if ((int) ($row['stage_id'] ?? 0) === (int) PPMP_STAGE_PRESIDENT && ($row['action'] ?? '') === 'skipped') {
                $president_skipped = true;
                break;
            }
        }

        $progress_steps = [];
        foreach ($tracker_steps as $step) {
            $state = 'locked';
            if ((int) $step['stage_id'] === (int) PPMP_STAGE_COMPLETED) {
                if (!empty($can_create_pr)) {
                    $state = 'current';
                } elseif ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && $ppmp->overall_status === PPMP_STATUS_APPROVED && !empty($review_summary['has_unresolved_items'])) {
                    $state = 'blocked';
                } else {
                    $state = ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && $ppmp->overall_status === PPMP_STATUS_APPROVED) ? 'current' : 'locked';
                }
            } elseif ((int) $ppmp->current_stage > (int) $step['stage_id']) {
                $state = 'completed';
            } elseif ((int) $ppmp->current_stage === (int) $step['stage_id']) {
                $state = 'current';
            }

            foreach ($approval_history as $approval_row) {
                if ((int) ($approval_row['stage_id'] ?? 0) !== (int) $step['stage_id']) {
                    continue;
                }
                if (($approval_row['action'] ?? '') === 'skipped') {
                    $state = 'skipped';
                    break;
                }
                if (($approval_row['action'] ?? '') === 'returned') {
                    $state = 'returned';
                } elseif (($approval_row['action'] ?? '') === 'rejected') {
                    $state = 'rejected';
                } elseif (($approval_row['action'] ?? '') === 'approved' && $state !== 'current') {
                    $state = 'completed';
                }
            }

            if ($president_skipped && (int) $step['stage_id'] === (int) PPMP_STAGE_PRESIDENT) {
                $state = 'skipped';
            }

            $progress_steps[] = $step + ['state' => $state];
        }

        $current_stage_label = ((int) $ppmp->current_stage === (int) PPMP_STAGE_COMPLETED && !empty($review_summary['has_unresolved_items']))
            ? 'Waiting for BAC Item Resolution'
            : procurement_get_stage_label((int) $ppmp->current_stage);

        $this->respond_json([
            'success'             => true,
            'steps'               => array_reverse($progress_steps),
            'current_stage_label' => $current_stage_label,
            'has_unresolved_items' => !empty($review_summary['has_unresolved_items']),
            'unresolved_count'    => (int) ($review_summary['count'] ?? 0),
        ]);
    }

    // ─── SIGN & SUBMIT ──────────────────────────────────────────

    public function sign_submit($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($id);
            $staff_id = (int) get_staff_user_id();
            $delegation = $ppmp ? $this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($ppmp->staff_id ?? 0)) : null;
            $can_delegate_submit = !empty($delegation) && (int) ($ppmp->current_stage ?? 0) === (int) PPMP_STAGE_DRAFT;
            if (!$ppmp || (!$this->procurement_model->can_edit_ppmp($ppmp, $staff_id) && !$can_delegate_submit)) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            // Validate: must have at least one item
            $item_count = 0;
            if ($this->procurement_model->normalize_ppmp_type($ppmp->ppmp_type) === PPMP_TYPE_COMMON) {
                $items = $this->procurement_model->get_ppmp_common_items($id);
            } else {
                $items = $this->procurement_model->get_ppmp_items($id);
            }
            $item_count = count($items);

            if ($item_count === 0) {
                echo json_encode(['success' => false, 'message' => 'Please add at least one item before submitting.']);
                die();
            }

            $result = $this->procurement_model->sign_and_submit($id, $staff_id, (int) ($delegation->delegator_staff_id ?? 0), (int) ($delegation->id ?? 0));

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'PPMP signed and submitted successfully.' : _l('procurement_error_occurred'),
                'redirect' => admin_url('procurement/ppmp/view/' . $id),
            ]);
            die();
        }
    }

    // ─── STAGE ACTIONS (Approve/Return/Reject) ──────────────────

    public function process_action($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($id);
            if (!$ppmp) {
                echo json_encode(['success' => false, 'message' => _l('procurement_not_found')]);
                die();
            }

            $can_act = $this->procurement_model->can_act_on_ppmp($ppmp, get_staff_user_id());
            $action_requested = $this->input->post('action');
            if (!$can_act) {
                $can_skip = $this->procurement_model->can_bac_skip_stage($ppmp, get_staff_user_id());
                if ($action_requested !== 'skipped' || !$can_skip) {
                    echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                    die();
                }
            }

            $data = [
                'action'                 => $this->input->post('action'),
                'comment'                => $this->input->post('comment'),
                'staff_id'               => get_staff_user_id(),
                'return_to_stage'        => $this->input->post('return_to_stage'),
                'mode_of_procurement_id' => $this->input->post('mode_of_procurement_id'),
                'confirm_unresolved_items' => $this->input->post('confirm_unresolved_items'),
            ];

            $result = $this->procurement_model->process_stage_action($id, $data);

            if ($result['success']) {
                $result['redirect'] = admin_url('procurement/ppmp/view/' . $id);
            }

            echo json_encode($result);
            die();
        }
    }

    // ─── ITEM MANAGEMENT (Special Items / 1.B) ──────────────────

    public function add_item()
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $ppmp = $this->procurement_model->get_ppmp($data['ppmp_id']);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            // Validate
            if (
                empty($data['ppmp_id'])
                || trim((string) ($data['product_name'] ?? '')) === ''
                || trim((string) ($data['product_variant'] ?? '')) === ''
                || empty($data['quantity'])
                || trim((string) ($data['unit'] ?? '')) === ''
                || !isset($data['unit_price']) || $data['unit_price'] === ''
            ) {
                echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
                die();
            }

            if (!empty($data['source_link']) && !filter_var(trim($data['source_link']), FILTER_VALIDATE_URL)) {
                echo json_encode(['success' => false, 'message' => 'Please provide a valid item source link.']);
                die();
            }

            $id = $this->procurement_model->add_ppmp_item($data);
            if ($id && !empty($_FILES['item_attachments'])) {
                $upload_result = $this->handle_ppmp_item_attachments_upload((int) $id, (int) $data['ppmp_id']);
                if (!$upload_result['success']) {
                    echo json_encode($upload_result);
                    die();
                }
            }

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'Item added successfully.' : _l('procurement_error_occurred'),
                'item_id' => $id,
            ]);
            die();
        }
    }

    public function update_item($item_id)
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $ppmp = $this->procurement_model->get_ppmp($data['ppmp_id']);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            if (
                trim((string) ($data['product_name'] ?? '')) === ''
                || trim((string) ($data['product_variant'] ?? '')) === ''
                || empty($data['quantity'])
                || trim((string) ($data['unit'] ?? '')) === ''
                || !isset($data['unit_price']) || $data['unit_price'] === ''
            ) {
                echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
                die();
            }

            if (!empty($data['source_link']) && !filter_var(trim($data['source_link']), FILTER_VALIDATE_URL)) {
                echo json_encode(['success' => false, 'message' => 'Please provide a valid item source link.']);
                die();
            }

            $result = $this->procurement_model->update_ppmp_item($item_id, $data);
            if ($result && !empty($_FILES['item_attachments'])) {
                $upload_result = $this->handle_ppmp_item_attachments_upload((int) $item_id, (int) $data['ppmp_id']);
                if (!$upload_result['success']) {
                    echo json_encode($upload_result);
                    die();
                }
            }

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Item updated successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    public function get_supplemental_item_suggestions()
    {
        $term = (string) $this->input->get('term');
        $this->respond_json([
            'items' => $this->procurement_model->search_supplemental_item_catalog($term, 8),
        ]);
    }

    public function save_item_review($item_id)
    {
        $ppmp_id = (int) $this->input->post('ppmp_id');
        $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
        if (!$ppmp || !$this->procurement_model->can_resolve_unresolved_supplemental_items($ppmp, get_staff_user_id())) {
            $this->respond_json(['success' => false, 'message' => _l('procurement_no_permission')]);
            return;
        }

        $item = $this->db->where('id', (int) $item_id)->get(db_prefix() . 'procurement_ppmp_items')->row();
        if (!$item || (int) $item->ppmp_id !== $ppmp_id) {
            $this->respond_json(['success' => false, 'message' => 'The selected PPMP item does not belong to this request.']);
            return;
        }

        try {
            $result = $this->procurement_model->save_bac_item_review((int) $item_id, $this->input->post(), (int) get_staff_user_id());
            $this->respond_json($result);
        } catch (Throwable $e) {
            log_activity('PPMP item review save failed [' . (int) $item_id . ']: ' . $e->getMessage());
            $this->respond_json([
                'success' => false,
                'message' => 'Unable to save the BAC item review right now. Please try again or contact the administrator if the issue continues.',
            ]);
        }
    }

    public function item_review_action()
    {
        $ppmp_id = (int) $this->input->post('ppmp_id');
        $action = (string) $this->input->post('action');
        $item_ids = $this->input->post('item_ids');
        $item_ids = is_array($item_ids) ? $item_ids : [$item_ids];

        $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
        if (!$ppmp || !$this->procurement_model->can_resolve_unresolved_supplemental_items($ppmp, get_staff_user_id())) {
            $this->respond_json(['success' => false, 'message' => _l('procurement_no_permission')]);
            return;
        }

        try {
            $result = $this->procurement_model->process_bac_item_review_action($ppmp_id, $item_ids, $action, (int) get_staff_user_id());
            $this->respond_json($result);
        } catch (Throwable $e) {
            log_activity('PPMP item review action failed [' . (int) $ppmp_id . ']: ' . $e->getMessage());
            $this->respond_json([
                'success' => false,
                'message' => 'Unable to process the BAC item action right now. Please try again.',
            ]);
        }
    }

    protected function handle_ppmp_item_attachments_upload($item_id, $ppmp_id)
    {
        $allowed = array_map('strtolower', array_column($this->procurement_model->get_allowed_extensions(), 'extension'));
        $allowed_item_extensions = array_values(array_intersect($allowed, ['pdf', 'png', 'jpg', 'jpeg', 'gif', 'webp']));
        if (empty($allowed_item_extensions)) {
            $allowed_item_extensions = ['pdf', 'png', 'jpg', 'jpeg'];
        }

        $files = $_FILES['item_attachments'];
        $upload_dir = FCPATH . 'uploads/procurement/item_attachments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        for ($i = 0; $i < count($files['name']); $i++) {
            if (empty($files['name'][$i]) || (int) $files['error'][$i] === 4) {
                continue;
            }

            if ((int) $files['error'][$i] !== 0) {
                return ['success' => false, 'message' => 'One of the item attachments failed to upload.'];
            }

            $original_name = (string) $files['name'][$i];
            $ext = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
            if (!in_array($ext, $allowed_item_extensions, true)) {
                return ['success' => false, 'message' => 'Only image and PDF files are allowed for supplemental item attachments.'];
            }

            $stored_name = 'ppmp_item_' . (int) $item_id . '_' . time() . '_' . $i . '.' . $ext;
            if (!@move_uploaded_file($files['tmp_name'][$i], $upload_dir . $stored_name)) {
                return ['success' => false, 'message' => 'Unable to save one of the item attachments.'];
            }

            $this->procurement_model->add_ppmp_item_attachment([
                'ppmp_item_id' => (int) $item_id,
                'ppmp_id' => (int) $ppmp_id,
                'file_name' => $stored_name,
                'original_name' => $original_name,
                'file_type' => (string) ($files['type'][$i] ?? ''),
                'file_size' => (int) ($files['size'][$i] ?? 0),
                'uploaded_by' => (int) get_staff_user_id(),
            ]);
        }

        return ['success' => true];
    }

    public function delete_item($item_id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp_id = $this->input->post('ppmp_id');
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }
            $result = $this->procurement_model->delete_ppmp_item($item_id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Item removed successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    // ─── COMMON ITEM MANAGEMENT (1.A) ───────────────────────────

    /**
     * Get catalog items for the modal (AJAX)
     */
    public function get_catalog_items()
    {
        if ($this->input->is_ajax_request()) {
            $filters = [
                'search'        => $this->input->get('search'),
                'group_id'      => $this->input->get('group_id'),
                'category_name' => $this->input->get('category_name'),
                'page'          => $this->input->get('page') ?: 1,
                'per_page'      => $this->input->get('per_page') ?: 10,
            ];

            $result = $this->procurement_model->get_catalog_items($filters);
            $result['groups'] = $this->procurement_model->get_item_groups();

            echo json_encode($result);
            die();
        }
    }

    public function add_common_item()
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $ppmp = $this->procurement_model->get_ppmp($data['ppmp_id']);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            if (empty($data['ppmp_id']) || empty($data['item_id']) || empty($data['quantity'])) {
                echo json_encode(['success' => false, 'message' => 'Please fill in all required fields.']);
                die();
            }

            $id = $this->procurement_model->add_common_item($data);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'Item added successfully.' : _l('procurement_error_occurred'),
                'item_id' => $id,
            ]);
            die();
        }
    }

    /**
     * Batch add common items (from checkbox modal)
     */
    public function add_common_items_batch()
    {
        if ($this->input->is_ajax_request()) {
            $ppmp_id = $this->input->post('ppmp_id');
            $items   = $this->input->post('items'); // array of {item_id, quantity}
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            if (empty($ppmp_id) || empty($items) || !is_array($items)) {
                echo json_encode(['success' => false, 'message' => 'No items selected.']);
                die();
            }

            $added = 0;
            foreach ($items as $item) {
                if (!empty($item['item_id']) && !empty($item['quantity']) && (int)$item['quantity'] > 0) {
                    $id = $this->procurement_model->add_common_item([
                        'ppmp_id'  => $ppmp_id,
                        'item_id'  => $item['item_id'],
                        'quantity' => $item['quantity'],
                        'remarks'  => isset($item['remarks']) ? $item['remarks'] : '',
                    ]);
                    if ($id) $added++;
                }
            }

            echo json_encode([
                'success' => $added > 0,
                'message' => $added > 0 ? $added . ' item(s) added successfully.' : 'No items were added.',
                'count'   => $added,
            ]);
            die();
        }
    }

    public function update_common_item($id)
    {
        if ($this->input->is_ajax_request()) {
            $data = $this->input->post();
            $ppmp = $this->procurement_model->get_ppmp($data['ppmp_id']);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }
            $result = $this->procurement_model->update_common_item($id, $data);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Item updated successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    public function delete_common_item($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp_id = $this->input->post('ppmp_id');
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }
            $result = $this->procurement_model->delete_common_item($id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Item removed successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    // ─── ATTACHMENTS ─────────────────────────────────────────────

    public function upload_attachment($ppmp_id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp) {
                echo json_encode(['success' => false, 'message' => _l('procurement_not_found')]);
                die();
            }
            if (!$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }

            $source_type = $this->input->post('source_type') ?: 'file';
            $description = trim((string) $this->input->post('file_description'));
            $document_version = trim((string) $this->input->post('document_version'));
            $external_url = trim((string) $this->input->post('external_url'));

            // Get allowed extensions
            $extensions = $this->procurement_model->get_allowed_extensions();
            $allowed    = array_column($extensions, 'extension');
            $max_size   = (int) $this->procurement_model->get_setting('procurement_max_file_size', 10) * 1024; // KB

            if ($source_type === 'link') {
                if ($external_url === '' || !filter_var($external_url, FILTER_VALIDATE_URL)) {
                    echo json_encode(['success' => false, 'message' => 'Please provide a valid document link.']);
                    die();
                }

                $path = parse_url($external_url, PHP_URL_PATH);
                $ext = strtolower(pathinfo((string) $path, PATHINFO_EXTENSION));
                if ($ext !== '' && !in_array($ext, $allowed)) {
                    echo json_encode(['success' => false, 'message' => 'The link file extension is not allowed by procurement settings.']);
                    die();
                }

                $file_name = basename((string) $path);
                if ($file_name === '' || $file_name === '/' || $file_name === '.') {
                    $file_name = 'Hosted Document';
                }

                $att_data = [
                    'ppmp_id'           => $ppmp_id,
                    'source_type'       => 'link',
                    'file_name'         => '',
                    'original_name'     => $file_name,
                    'file_type'         => 'link',
                    'file_size'         => 0,
                    'external_url'      => $external_url,
                    'document_version'  => $document_version,
                    'uploaded_by'       => get_staff_user_id(),
                    'description'       => $description,
                ];

                $id = $this->procurement_model->add_attachment($att_data);
                echo json_encode([
                    'success' => (bool) $id,
                    'message' => $id ? 'Document link added successfully.' : _l('procurement_error_occurred'),
                ]);
                die();
            }

            $upload_path = FCPATH . 'uploads/procurement/';
            if (!is_dir($upload_path)) {
                mkdir($upload_path, 0755, true);
            }

            $config['upload_path']   = $upload_path;
            $config['allowed_types'] = implode('|', $allowed);
            $config['max_size']      = $max_size;
            $config['encrypt_name']  = true;

            $this->load->library('upload', $config);

            if (!$this->upload->do_upload('attachment_file')) {
                echo json_encode(['success' => false, 'message' => $this->upload->display_errors('', '')]);
                die();
            }

            $upload_data = $this->upload->data();

            $att_data = [
                'ppmp_id'           => $ppmp_id,
                'source_type'       => 'file',
                'file_name'         => $upload_data['file_name'],
                'original_name'     => $upload_data['orig_name'],
                'file_type'         => $upload_data['file_type'],
                'file_size'         => $upload_data['file_size'],
                'external_url'      => null,
                'document_version'  => $document_version,
                'uploaded_by'       => get_staff_user_id(),
                'description'       => $description,
            ];

            $id = $this->procurement_model->add_attachment($att_data);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'File uploaded successfully.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    public function delete_attachment($id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp_id = $this->input->post('ppmp_id');
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp || !$this->procurement_model->can_edit_ppmp($ppmp, get_staff_user_id())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }
            $result = $this->procurement_model->delete_attachment($id);

            echo json_encode([
                'success' => (bool) $result,
                'message' => $result ? 'Attachment removed.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    public function download_attachment($id)
    {
        $att = $this->procurement_model->get_attachment($id);
        if (!$att) {
            set_alert('danger', 'Attachment not found.');
            redirect(admin_url('procurement/ppmp'));
        }

        if ((isset($att->source_type) ? $att->source_type : 'file') === 'link') {
            if (!empty($att->external_url)) {
                redirect($att->external_url);
            }
            set_alert('danger', 'External document link is not available.');
            redirect($_SERVER['HTTP_REFERER']);
        }

        $path = FCPATH . 'uploads/procurement/' . $att->file_name;
        if (file_exists($path)) {
            $this->load->helper('download');
            force_download($att->original_name, file_get_contents($path));
        } else {
            set_alert('danger', 'File not found on server.');
            redirect($_SERVER['HTTP_REFERER']);
        }
    }

    // ─── COMMENTS ────────────────────────────────────────────────

    public function add_comment($ppmp_id)
    {
        if ($this->input->is_ajax_request()) {
            $comment = $this->input->post('comment');
            if (empty($comment)) {
                echo json_encode(['success' => false, 'message' => 'Comment cannot be empty.']);
                die();
            }

            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp) {
                echo json_encode(['success' => false, 'message' => _l('procurement_not_found')]);
                die();
            }

            $id = $this->procurement_model->add_comment([
                'ppmp_id'     => $ppmp_id,
                'staff_id'    => get_staff_user_id(),
                'stage_id'    => $ppmp->current_stage,
                'comment'     => $comment,
                'action_type' => 'comment',
            ]);

            echo json_encode([
                'success' => (bool) $id,
                'message' => $id ? 'Comment added.' : _l('procurement_error_occurred'),
            ]);
            die();
        }
    }

    // ─── PURCHASE REQUEST ────────────────────────────────────────

    public function create_purchase_request($ppmp_id)
    {
        if ($this->input->is_ajax_request()) {
            $ppmp = $this->procurement_model->get_ppmp($ppmp_id);
            if (!$ppmp || (!$this->procurement_model->staff_has_capability(get_staff_user_id(), 'create_pr') && $ppmp->staff_id != get_staff_user_id() && !is_admin())) {
                echo json_encode(['success' => false, 'message' => _l('procurement_no_permission')]);
                die();
            }
            $data = [
                'ppmp_id'  => $ppmp_id,
                'staff_id' => get_staff_user_id(),
                'purpose'  => $this->input->post('purpose'),
            ];

            $pr_id = $this->procurement_model->create_purchase_request($data);

            echo json_encode([
                'success' => (bool) $pr_id,
                'message' => $pr_id ? 'Purchase Request created successfully.' : 'Cannot create PR. PPMP must be completed first.',
                'pr_id'   => $pr_id,
            ]);
            die();
        }
    }
}
