<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_request extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->model('procurement/Procurement_model', 'procurement_model');
        $this->load->model('purchase_order/Purchase_order_read_model', 'po_read_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
        require_once(module_dir_path('procurement') . 'helpers/procurement_helper.php');
    }

    // ─── LIST VIEWS ───────────────────────────────────────────────

    public function index()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $this->render_request_list(
            'all',
            $this->pr_model->get_visible_requests_for_staff(get_staff_user_id()),
            _l('pr_purchase_requests')
        );
    }

    public function my_requests()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $this->render_request_list(
            'mine',
            $this->pr_model->get_requests(['staff_id' => get_staff_user_id()]),
            _l('pr_my_requests')
        );
    }

    public function pending_approvals()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $this->render_request_list(
            'pending',
            $this->pr_model->get_pending_for_staff(get_staff_user_id()),
            _l('pr_pending_approval')
        );
    }

    public function my_rfq_signatures()
    {
        $staff_id = (int) get_staff_user_id();
        if (!$staff_id) {
            access_denied('procurement_request');
        }
        if (!pr_staff_has_module_access() && $this->pr_model->count_pending_rfq_signature_requests_for_staff($staff_id) === 0) {
            access_denied('procurement_request');
        }

        $data['title'] = 'My Abstract of Quotations';
        $data['signature_requests'] = $this->pr_model->get_pending_rfq_signature_requests_for_staff($staff_id);

        $this->load->view('procurement_request/purchase_request/my_rfq_signatures', $data);
    }

    public function my_twg_rfq_signatures()
    {
        $staff_id = (int) get_staff_user_id();
        if (!$staff_id) {
            access_denied('procurement_request');
        }
        if (!pr_staff_has_module_access() && $this->pr_model->count_twg_rfq_signature_requests_for_staff($staff_id) === 0) {
            access_denied('procurement_request');
        }

        $this->pr_model->mark_process_queue_opened($staff_id, 'twg_abstract_review');
        $data['title'] = _l('pr_queue_title_abstract_review');
        $data['signature_requests'] = $this->pr_model->get_twg_rfq_signature_requests_for_staff($staff_id);
        $data['is_twg_review_access'] = true;

        $this->load->view('procurement_request/purchase_request/my_rfq_signatures', $data);
    }

    public function abstract_dashboard()
    {
        $staff_id = (int) get_staff_user_id();
        if (!$this->pr_model->can_access_abstract_dashboard($staff_id)) {
            access_denied('procurement_request');
        }

        $view = trim((string) $this->input->get('view'));
        if ($view === '') {
            $view = 'all';
        }
        $sort = trim((string) $this->input->get('sort'));
        if ($sort === '') {
            $sort = 'recorded_desc';
        }
        $per_page = (int) $this->input->get('per_page');
        if ($per_page <= 0) {
            $per_page = 25;
        }
        $page = (int) $this->input->get('page');

        $rows = $this->pr_model->get_abstract_dashboard_rows();
        $quick_filters = $this->build_abstract_dashboard_quick_filters($rows);
        $rows = $this->filter_abstract_dashboard_rows($rows, $view);
        $rows = $this->enrich_abstract_dashboard_rows($rows);
        $rows = $this->pr_model->sort_abstract_dashboard_rows($rows, $sort);
        $pagination = $this->pr_model->paginate_requests_collection($rows, $page, $per_page);

        $data['title'] = _l('pr_abs_dashboard_title');
        $data['rows'] = $pagination['rows'];
        $data['pagination'] = $pagination;
        $data['view_type'] = $view;
        $data['sort'] = $sort;
        $data['per_page'] = $pagination['per_page'];
        $data['quick_filters'] = $quick_filters;
        $data['view_options'] = [
            'all' => _l('pr_abs_view_all'),
            'signed' => _l('pr_abs_view_signed'),
            'po_stage' => _l('pr_abs_view_po_stage'),
            'po_created' => _l('pr_abs_view_po_created'),
            'po_completed' => _l('pr_abs_view_po_completed'),
            'no_po_yet' => _l('pr_abs_view_no_po_yet'),
        ];
        $data['sort_options'] = [
            'recorded_desc' => _l('pr_abs_sort_recorded_desc'),
            'recorded_asc' => _l('pr_abs_sort_recorded_asc'),
            'rfq_asc' => _l('pr_abs_sort_rfq_asc'),
            'rfq_desc' => _l('pr_abs_sort_rfq_desc'),
            'po_asc' => _l('pr_abs_sort_po_asc'),
            'po_desc' => _l('pr_abs_sort_po_desc'),
            'pr_asc' => _l('pr_abs_sort_pr_asc'),
            'pr_desc' => _l('pr_abs_sort_pr_desc'),
            'amount_desc' => _l('pr_abs_sort_amount_desc'),
            'amount_asc' => _l('pr_abs_sort_amount_asc'),
            'abstract_created_desc' => _l('pr_abs_sort_abstract_created_desc'),
            'abstract_created_asc' => _l('pr_abs_sort_abstract_created_asc'),
        ];

        $this->load->view('procurement_request/purchase_request/abstract_dashboard', $data);
    }

    // ─── CREATE / STORE ───────────────────────────────────────────

    /**
     * Show the create form pre-populated from a specific approved PPMP
     */
    public function create($ppmp_id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $ppmp = $this->pr_model->get_ppmp($ppmp_id);

        if (!$ppmp || $ppmp->overall_status !== 'approved' || (int)$ppmp->current_stage !== PPMP_STAGE_COMPLETED) {
            set_alert('danger', _l('pr_ppmp_not_eligible'));
            redirect(admin_url('procurement_request/purchase_request'));
        }

        // Only the PPMP owner (end user) can create a PR from it
        if (!is_admin() && (int)$ppmp->staff_id !== (int)get_staff_user_id()) {
            access_denied('procurement_request');
        }

        $pr_gate = $this->procurement_model->get_ppmp_pr_gate_state($ppmp, (int) get_staff_user_id());
        if (empty($pr_gate['allowed'])) {
            set_alert('warning', $pr_gate['message'] ?: _l('pr_ppmp_not_eligible'));
            redirect(admin_url('procurement/ppmp/view/' . $ppmp_id));
        }

        if (!$this->pr_model->has_ppmp_remaining_items($ppmp_id)) {
            set_alert('warning', 'All PPMP item quantities have already been allocated to Purchase Requests.');
            redirect(admin_url('procurement/ppmp/view/' . $ppmp_id));
        }

        $data['ppmp']       = $ppmp;
        $data['ppmp_items'] = $this->pr_model->get_ppmp_items($ppmp_id);
        $data['title']      = _l('pr_create_purchase_request');
        $this->load->view('procurement_request/purchase_request/create', $data);
    }

    /**
     * AJAX — return PPMP items as JSON for dynamic loading
     */
    public function get_ppmp_items($ppmp_id)
    {
        if (!pr_staff_has_module_access()) {
            echo json_encode(['success' => false]);
            return;
        }
        $items = $this->pr_model->get_ppmp_items($ppmp_id);
        echo json_encode(['success' => true, 'items' => $items]);
    }

    /**
     * AJAX — return list of approved PPMPs the current user can create PR from
     */
    public function get_approved_ppmps()
    {
        if (!pr_staff_has_module_access()) {
            echo json_encode([]);
            return;
        }
        $staff_id = is_admin() ? null : get_staff_user_id();
        $ppmps    = $this->pr_model->get_approved_ppmps($staff_id);
        echo json_encode($ppmps);
    }

    /**
     * Store (save) a new purchase request
     */
    public function store()
    {
        if (!pr_staff_has_module_access() || $this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $ppmp_id = (int)$this->input->post('ppmp_id');
        $ppmp    = $this->pr_model->get_ppmp($ppmp_id);

        if (
            !$ppmp
            || $ppmp->overall_status !== 'approved'
            || (int) $ppmp->current_stage !== PPMP_STAGE_COMPLETED
        ) {
            echo json_encode(['success' => false, 'message' => _l('pr_ppmp_not_eligible')]);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!is_admin() && (int) $ppmp->staff_id !== (int) $staff_id) {
            echo json_encode(['success' => false, 'message' => 'Only the original PPMP requestor can create this Purchase Request.']);
            return;
        }

        $pr_gate = $this->procurement_model->get_ppmp_pr_gate_state($ppmp, (int) $staff_id);
        if (empty($pr_gate['allowed'])) {
            echo json_encode([
                'success' => false,
                'message' => $pr_gate['message'] ?: _l('pr_ppmp_not_eligible'),
                'redirect' => admin_url('procurement/ppmp/view/' . $ppmp_id),
            ]);
            return;
        }

        if (!$this->pr_model->has_ppmp_remaining_items($ppmp_id)) {
            echo json_encode([
                'success'  => false,
                'message'  => 'This PPMP no longer has remaining item quantities available for PR creation.',
                'redirect' => admin_url('procurement/ppmp/view/' . $ppmp_id),
            ]);
            return;
        }

        $pr_data = [
            'ppmp_id'                => $ppmp_id,
            'staff_id'               => $staff_id,
            'department_id'          => $ppmp->department_id,
            'purpose'                => $this->input->post('purpose'),
            'general_description_id' => $ppmp->general_description_id,
            'fund_source_id'         => $ppmp->fund_source_id,
            'abc_amount'             => 0,
            'procurement_type'       => 'svp',
        ];

        $items_raw = $this->input->post('items');
        if (!empty($items_raw) && is_array($items_raw)) {
            $validation = $this->pr_model->validate_ppmp_item_request($ppmp_id, $items_raw);
            if ($validation !== true) {
                echo json_encode(['success' => false, 'message' => $validation]);
                return;
            }
        }

        $this->db->trans_begin();
        $pr_id = $this->pr_model->create_request($pr_data);

        if (!$pr_id) {
            $this->db->trans_rollback();
            echo json_encode(['success' => false, 'message' => _l('pr_create_failed')]);
            return;
        }

        if (!empty($items_raw) && is_array($items_raw)) {
            $saved_total = $this->pr_model->save_items($pr_id, $items_raw);
            if ($saved_total === false) {
                $this->db->trans_rollback();
                echo json_encode([
                    'success' => false,
                    'message' => 'One or more selected PPMP item quantities exceed the remaining balance.',
                ]);
                return;
            }
        }

        if ($this->db->trans_status() === false) {
            $this->db->trans_rollback();
            echo json_encode(['success' => false, 'message' => _l('pr_create_failed')]);
            return;
        }

        $this->db->trans_commit();

        echo json_encode([
            'success'  => true,
            'message'  => _l('pr_created_successfully'),
            'redirect' => admin_url('procurement_request/purchase_request/view/' . $pr_id),
        ]);
    }

    // ─── EDIT / UPDATE ────────────────────────────────────────────

    public function edit($id)
    {
        $pr = $this->pr_model->get_request($id);

        if (!$pr || $pr->current_stage != PR_STAGE_DRAFT) {
            set_alert('danger', _l('pr_not_editable'));
            redirect(admin_url('procurement_request/purchase_request/view/' . $id));
        }

        if (!is_admin() && (int)$pr->staff_id !== (int)get_staff_user_id()) {
            access_denied('procurement_request');
        }

        $data['pr']         = $pr;
        $data['items']      = $this->pr_model->get_items($id);
        $data['ppmp']       = $this->pr_model->get_ppmp($pr->ppmp_id);
        $data['ppmp_items'] = $this->pr_model->get_ppmp_items($pr->ppmp_id, $id);
        $data['title']      = _l('pr_edit_purchase_request');
        $this->load->view('procurement_request/purchase_request/create', $data);
    }

    public function update($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr || $pr->current_stage != PR_STAGE_DRAFT) {
            echo json_encode(['success' => false, 'message' => _l('pr_not_editable')]);
            return;
        }

        if (!is_admin() && (int)$pr->staff_id !== (int)get_staff_user_id()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $this->pr_model->update_request($id, [
            'purpose' => $this->input->post('purpose'),
            'procurement_type' => $this->input->post('procurement_type') ?: $pr->procurement_type,
        ]);

        $items_raw = $this->input->post('items');
        if (!empty($items_raw) && is_array($items_raw)) {
            $validation = $this->pr_model->validate_ppmp_item_request((int) $pr->ppmp_id, $items_raw, $id);
            if ($validation !== true) {
                echo json_encode(['success' => false, 'message' => $validation]);
                return;
            }

            $saved_total = $this->pr_model->save_items($id, $items_raw);
            if ($saved_total === false) {
                echo json_encode(['success' => false, 'message' => 'One or more selected PPMP item quantities exceed the remaining balance.']);
                return;
            }
        }

        echo json_encode([
            'success'  => true,
            'message'  => _l('pr_updated_successfully'),
            'redirect' => admin_url('procurement_request/purchase_request/view/' . $id),
        ]);
    }

    public function delete($id)
    {
        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false]);
            return;
        }

        if (!is_admin() && (int)$pr->staff_id !== (int)get_staff_user_id()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        $result = $this->pr_model->delete_request($id);
        echo json_encode(['success' => $result]);
    }

    // ─── VIEW ─────────────────────────────────────────────────────

    public function view($id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            show_404();
        }

        $staff_id = get_staff_user_id();

        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            access_denied('procurement_request');
        }


        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, (int) $staff_id);

        $pr = $this->pr_model->get_request($id);
        $this->pr_model->mark_pr_attention_read((int) $pr->id, (int) $staff_id);

        $data['pr']               = $pr;
        $data['items']            = $this->pr_model->get_items($id);
        $data['history']          = $this->pr_model->get_approval_history($id);
        $data['ppmp']             = $this->pr_model->get_ppmp($pr->ppmp_id);
        $data['can_act']          = $this->pr_model->can_act_on_pr($pr, $staff_id);
        $delegate_request = $this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($pr->staff_id ?? 0));
        $data['can_submit']       = ($pr->current_stage == PR_STAGE_DRAFT)
            && ((int)$pr->staff_id === (int)$staff_id || !empty($delegate_request));
        $is_bac_or_admin          = $this->pr_model->has_role($staff_id, 'bac_secretariat') || is_admin();
        $data['can_assign_num']   = ((int)$pr->current_stage === (int)PR_STAGE_BAC_REVIEW && $is_bac_or_admin);
        $data['is_bac']           = $is_bac_or_admin;
        $data['can_rfq_workspace'] = $this->pr_model->can_staff_access_rfq_workspace($pr, $staff_id);
        $data['return_stages']    = pr_get_return_stages($pr->current_stage);
        
        // create auto number for purchase request
        $data['pr_number_auto']   = pr_get_setting('pr_number_auto', '1');
        $data['method_options']   = $this->pr_model->get_procurement_method_configs();
        $data['procurement_modes'] = $this->pr_model->get_procurement_modes(true);
        $workflow_summary         = $this->pr_model->get_pr_view_workflow_summary((int) $pr->id);

        $data['current_step']     = $workflow_summary['current_step'];
        $data['workflow_steps']   = $workflow_summary['workflow_steps'];
        $data['deadline_summary'] = $workflow_summary['deadline_summary'];
        $data['documents']        = $this->pr_model->get_visible_pr_documents((int) $pr->id, (int) $staff_id);
        $rfq_signature_summary = $this->build_rfq_signature_summary((int) $pr->id, (int) $staff_id);
        $data['rfq_signature_summary'] = $rfq_signature_summary;
        $data['po_phase_summary'] = $this->pr_model->get_module_owned_po_phase_summary((int) $pr->id);


        $data['step21_validation'] = $this->pr_model->get_step21_validation_state((int) $pr->id);
        $data['step23_validation'] = $this->pr_model->get_step23_validation_state((int) $pr->id);
        $data['requestor_assignment_sync'] = $this->pr_model->get_requestor_assignment_sync_state((int) $pr->id, (int) $staff_id);
        $data['document_role_options'] = pr_get_document_role_options();
        $data['can_upload_documents'] = $this->pr_model->can_view_pr($pr, $staff_id);
        $data['attention_state']  = $this->pr_model->get_pr_attention_state($pr, (int) $staff_id);
        $data['can_view_workflow_interval_metrics'] = $this->can_view_pr_workflow_interval_metrics((int) $staff_id);
        $data['title']            = _l('pr_view_purchase_request');
        $this->load->view('procurement_request/purchase_request/view', $data);
    }

    public function rfq_signature($id)
    {
        $staff_id = (int) get_staff_user_id();
        if (!$staff_id) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request((int) $id);
        if (!$pr) {
            show_404();
        }

        $is_rfq_signatory = $this->pr_model->is_staff_document_signatory((int) $pr->id, 'rfq', $staff_id);
        $requestor_delegation = $this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($pr->staff_id ?? 0));
        $is_pr_requestor   = (int) $staff_id === (int) ($pr->staff_id ?? 0) || !empty($requestor_delegation);
        $is_twg_abstract_reviewer = $this->pr_model->can_staff_access_rfq_signature_as_twg($pr, $staff_id);

        if (!$is_rfq_signatory && !$is_pr_requestor && !$is_twg_abstract_reviewer && !pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        if (!$is_rfq_signatory && !$is_pr_requestor && !$is_twg_abstract_reviewer) {
            access_denied('procurement_request');
        }

        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, $staff_id);
        $pr = $this->pr_model->get_request((int) $id);
        $signature_summary = $this->build_rfq_signature_summary((int) $pr->id, $staff_id);
        if (empty($signature_summary['rfq']) || empty($signature_summary['review_complete'])) {
            access_denied('procurement_request');
        }

        $this->pr_model->mark_aoq_comment_notifications_read((int) $pr->id, $staff_id);

        $snapshot = $this->pr_model->get_pr_workflow_snapshot((int) $pr->id);
        $data['title'] = 'Abstract of Quotation Review and Approval';
        $data['pr'] = $snapshot['pr'];
        $data['method'] = $snapshot['method'];
        $data['items'] = $snapshot['items'];
        $data['rfq'] = $snapshot['rfq'];
        $data['quotations'] = $snapshot['quotations'];
        $data['quotation_items_map'] = [];
        foreach ($data['quotations'] as $quotation) {
            $data['quotation_items_map'][(int) $quotation->id] = $this->pr_model->get_quotation_items((int) $quotation->id);
        }
        $data['rfq_twg_assignments'] = $snapshot['rfq_twg_assignments'];
        $data['rfq_processor_label'] = $this->pr_model->get_rfq_processing_role_label($data['pr']);
        $data['signatory_states'] = $signature_summary['signatory_states'];
        $data['twg_review_map'] = [];
        $data['twg_attachment_map'] = [];
        if (!empty($data['rfq']->id)) {
            foreach ($this->pr_model->get_rfq_twg_item_reviews((int) $data['rfq']->id) as $review_row) {
                $data['twg_review_map'][(int) ($review_row->pr_item_id ?? 0)] = $review_row;
            }
            foreach ($this->pr_model->get_rfq_twg_item_attachments((int) $data['rfq']->id) as $attachment_row) {
                $pr_item_id = (int) ($attachment_row->pr_item_id ?? 0);
                if (!isset($data['twg_attachment_map'][$pr_item_id])) {
                    $data['twg_attachment_map'][$pr_item_id] = [];
                }
                $data['twg_attachment_map'][$pr_item_id][] = $attachment_row;
            }
        }
        $data['twg_general_attachments'] = !empty($data['rfq']->id)
            ? $this->pr_model->get_rfq_attachments((int) $data['rfq']->id, 'twg_general')
            : [];
        $data['rfq_twg_comments'] = array_values(array_filter($this->pr_model->get_activity_log((int) $pr->id), function ($entry) {
            return (string) ($entry->entry_type ?? '') === 'comment'
                && strpos((string) ($entry->message ?? ''), '[RFQ/TWG]') === 0;
        }));
        $data['can_print_rfq'] = $this->pr_model->can_print_document_type($pr, $staff_id, 'rfq');
        $data['is_twg_abstract_reviewer'] = $is_twg_abstract_reviewer;
        $data['current_user_signature_url'] = function_exists('pr_get_staff_signature_url')
            ? (string) pr_get_staff_signature_url($staff_id)
            : '';

        $this->load->view('procurement_request/purchase_request/rfq_signature', $data);
    }

    public function modal_workflow_progress($id)
    {
        $context = $this->get_pr_modal_context($id);
        if (!$context['success']) {
            $this->render_pr_modal_error($context['message'], $context['status']);
            return;
        }

        $pr = $context['pr'];
        $data['pr'] = $pr;
        $workflow_summary = $this->pr_model->get_pr_view_workflow_summary((int) $pr->id);
        $data['workflow_steps'] = $workflow_summary['workflow_steps'];
        $data['can_view_workflow_interval_metrics'] = $this->can_view_pr_workflow_interval_metrics((int) $context['staff_id']);
        $this->load->view('procurement_request/purchase_request/partials/modal_workflow_progress', $data);
    }

    public function modal_activity_log($id)
    {
        $context = $this->get_pr_modal_context($id);
        if (!$context['success']) {
            $this->render_pr_modal_error($context['message'], $context['status']);
            return;
        }

        $pr = $context['pr'];
        $staff_id = (int) $context['staff_id'];
        $data['pr'] = $pr;
        $data['can_comment'] = $this->pr_model->can_view_pr($pr, $staff_id);
        $data['activity_log'] = $this->pr_model->get_activity_log((int) $pr->id);
        $this->load->view('procurement_request/purchase_request/partials/modal_activity_log', $data);
    }

    public function inline_activity_log($id)
    {
        $context = $this->get_pr_modal_context($id);
        if (!$context['success']) {
            $this->render_pr_modal_error($context['message'], $context['status']);
            return;
        }

        $pr = $context['pr'];
        $staff_id = (int) $context['staff_id'];
        $data['pr'] = $pr;
        $data['can_comment'] = $this->pr_model->can_view_pr($pr, $staff_id);
        $data['activity_log'] = $this->pr_model->get_activity_log((int) $pr->id);
        $this->load->view('procurement_request/purchase_request/partials/inline_activity_log', $data);
    }

    public function modal_approval_history($id)
    {
        $context = $this->get_pr_modal_context($id);
        if (!$context['success']) {
            $this->render_pr_modal_error($context['message'], $context['status']);
            return;
        }

        $pr = $context['pr'];
        $data['pr'] = $pr;
        $data['history'] = $this->pr_model->get_approval_history((int) $pr->id);
        $this->load->view('procurement_request/purchase_request/partials/modal_approval_history', $data);
    }

    protected function get_pr_modal_context($id)
    {
        if (!pr_staff_has_module_access()) {
            return ['success' => false, 'message' => 'Unauthorized.', 'status' => 403];
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            return ['success' => false, 'message' => 'Purchase Request not found.', 'status' => 404];
        }

        $staff_id = (int) get_staff_user_id();
        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            return ['success' => false, 'message' => 'You do not have access to this Purchase Request.', 'status' => 403];
        }

        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, $staff_id);
        $pr = $this->pr_model->get_request($id);

        return [
            'success' => true,
            'pr' => $pr,
            'staff_id' => $staff_id,
        ];
    }

    /**
     * Restricts workflow interval visibility to admin, BAC, procurement office, vice presidents,
     * and the president so timing metrics stay hidden from other end users.
     */
    protected function can_view_pr_workflow_interval_metrics($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        $procurement_role_matches = ['bac_secretariat', 'president', 'vp_admin', 'vp_academic', 'vp_business', 'vp_research'];
        foreach ($procurement_role_matches as $role_type) {
            if ($this->pr_model->has_role($staff_id, $role_type)) {
                return true;
            }
        }

        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $offices_table = db_prefix() . 'pr_offices';
        if (!$this->db->table_exists($assignment_table) || !$this->db->table_exists($offices_table)) {
            return false;
        }

        $today = date('Y-m-d');
        $row = $this->db->select('a.hierarchy_role_code, o.office_key')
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
            ->order_by('a.id', 'ASC')
            ->get()
            ->result();

        foreach ($row as $assignment) {
            $hierarchy_role_code = trim((string) ($assignment->hierarchy_role_code ?? ''));
            $office_key = trim((string) ($assignment->office_key ?? ''));
            if ($hierarchy_role_code === 'vp_program' || $hierarchy_role_code === 'president') {
                return true;
            }
            if (in_array($office_key, ['bac_secretariat_office', 'procurement_office'], true)) {
                return true;
            }
        }

        return false;
    }

    protected function build_rfq_signature_summary($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $rfq = $this->pr_model->get_rfq_by_pr($pr_id);
        $validation = $this->pr_model->get_document_validation_state($pr_id, 'rfq');
        $signatory_states = $rfq ? $this->pr_model->get_document_signatory_states($pr_id, 'rfq', $staff_id) : [];
        $signature_cluster_signed = false;
        $requestor_signature_done = false;
        $chief_signature_done = false;
        $current_actors = [];

        foreach ($signatory_states as $signatory_state) {
            $is_initial_group = !empty($signatory_state['any_one_group']) && (string) ($signatory_state['signing_group'] ?? '') === 'rfq_initial';
            if ($is_initial_group && !empty($signatory_state['is_signed'])) {
                $signature_cluster_signed = true;
            }

            $order = (int) ($signatory_state['signing_order'] ?? 0);
            if ($order === 2 && !empty($signatory_state['is_signed'])) {
                $requestor_signature_done = true;
            } elseif ($order === 3 && !empty($signatory_state['is_signed'])) {
                $chief_signature_done = true;
            }
        }

        foreach ($signatory_states as $signatory_state) {
            if (!empty($signatory_state['is_signed'])) {
                continue;
            }

            $is_initial_group = !empty($signatory_state['any_one_group']) && (string) ($signatory_state['signing_group'] ?? '') === 'rfq_initial';
            if ($is_initial_group) {
                if (!$signature_cluster_signed || !empty($signatory_state['can_sign_after_cluster'])) {
                    $current_actors[] = $signatory_state;
                }
                continue;
            }

            $order = (int) ($signatory_state['signing_order'] ?? 0);
            if ($order === 2 && $signature_cluster_signed && !$requestor_signature_done) {
                $current_actors[] = $signatory_state;
                continue;
            }
            if ($order === 3 && $requestor_signature_done && !$chief_signature_done) {
                $current_actors[] = $signatory_state;
                continue;
            }
            if ($order === 4 && $chief_signature_done) {
                $current_actors[] = $signatory_state;
                continue;
            }
        }

        $current_user_slot = null;
        $current_actor_labels = [];
        foreach ($current_actors as $current_actor) {
            $current_actor_labels[] = (string) ($current_actor['slot_label'] ?? 'Signatory');
            if ((int) ($current_actor['staff_id'] ?? 0) === $staff_id) {
                $current_user_slot = $current_actor;
            }
        }

        return [
            'rfq' => $rfq,
            'validation' => $validation,
            'signatory_states' => $signatory_states,
            'review_complete' => !empty($validation['review_complete']),
            'signature_complete' => !empty($validation['signature_complete']),
            'current_actors' => $current_actors,
            'current_actor_labels' => array_values(array_unique(array_filter($current_actor_labels))),
            'current_user_slot' => $current_user_slot,
        ];
    }

    protected function render_pr_modal_error($message, $status = 400)
    {
        set_status_header((int) $status);
        echo '<div class="alert alert-danger" style="margin-bottom:0;">' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</div>';
    }

    public function sync_requestor_assignment($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        if (!pr_staff_has_module_access()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $staff_id = get_staff_user_id();
        if ((int) ($pr->staff_id ?? 0) !== (int) $staff_id) {
            echo json_encode(['success' => false, 'message' => 'Only the requestor can update this workflow assignment.']);
            return;
        }

        $result = $this->pr_model->sync_requestor_assignment_workflow((int) $id, (int) $staff_id);
        echo json_encode($result);
    }

    public function ignore_requestor_assignment_sync($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        if (!pr_staff_has_module_access()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $staff_id = get_staff_user_id();
        if ((int) ($pr->staff_id ?? 0) !== (int) $staff_id) {
            echo json_encode(['success' => false, 'message' => 'Only the requestor can ignore this notice.']);
            return;
        }

        $result = $this->pr_model->ignore_requestor_assignment_sync((int) $id, (int) $staff_id);
        echo json_encode($result);
    }

    public function tracker($id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            show_404();
        }

        $staff_id = get_staff_user_id();
        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            access_denied('procurement_request');
        }

        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, (int) $staff_id);
        $pr = $this->pr_model->get_request($id);
        $this->pr_model->mark_pr_attention_read((int) $pr->id, (int) $staff_id);
        $snapshot = $this->pr_model->get_pr_workflow_snapshot((int) $pr->id);

        $data['title'] = 'Purchase Request Tracker';
        $data['pr'] = $pr;
        $data['can_act'] = $this->pr_model->can_act_on_pr($pr, $staff_id);
        $data['attention_state'] = $this->pr_model->get_pr_attention_state($pr, (int) $staff_id);
        $data['ppmp'] = $this->pr_model->get_ppmp($pr->ppmp_id);
        $data['items'] = $this->pr_model->get_items($id);
        $data['history'] = $this->pr_model->get_approval_history($id);
        $data['workflow_steps'] = $snapshot['workflow_steps'];
        $data['current_workflow_step'] = $snapshot['current_workflow_step'];
        $data['deadline_summary'] = $snapshot['deadline_summary'];
        $data['workflow_routes'] = $snapshot['workflow_routes'];
        $data['method'] = $snapshot['method'];
        $data['rfq'] = $snapshot['rfq'];
        $data['quotations'] = $snapshot['quotations'];
        $data['abstract'] = $snapshot['abstract'];
        $data['award'] = $snapshot['award'];
        $data['purchase_order'] = $snapshot['purchase_order'];
        $data['po_phase_summary'] = $this->pr_model->get_module_owned_po_phase_summary((int) $pr->id);
        $data['lifecycle_validation'] = $this->pr_model->get_lifecycle_validation_summary((int) $pr->id);
        $data['workflow_blockers'] = $this->pr_model->get_workflow_blocker_summary((int) $pr->id, (int) $staff_id);
        $data['step21_validation'] = $this->pr_model->get_step21_validation_state((int) $pr->id);
        $data['step23_validation'] = $this->pr_model->get_step23_validation_state((int) $pr->id);
        $data['printable_activity_log'] = $this->pr_model->get_printable_activity_log((int) $pr->id, 10);
        $data['attention_notification_log'] = $this->pr_model->get_pr_attention_notification_log((int) $pr->id, 10);

        $this->load->view('procurement_request/purchase_request/tracker', $data);
    }

    public function diagnostics($id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            show_404();
        }

        $staff_id = get_staff_user_id();
        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            access_denied('procurement_request');
        }

        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, (int) $staff_id);
        $pr = $this->pr_model->get_request($id);

        $data['title'] = 'PR Diagnostics';
        $data['pr'] = $pr;
        $data['current_step'] = $this->pr_model->get_current_workflow_step((int) $pr->id);
        $data['workflow_blockers'] = $this->pr_model->get_workflow_blocker_summary((int) $pr->id, (int) $staff_id);
        $data['lifecycle_validation'] = $this->pr_model->get_lifecycle_validation_summary((int) $pr->id);
        $data['step21_validation'] = $this->pr_model->get_step21_validation_state((int) $pr->id);
        $data['step23_validation'] = $this->pr_model->get_step23_validation_state((int) $pr->id);
        $data['document_diagnostics'] = $this->pr_model->get_pr_diagnostics_summary((int) $pr->id, (int) $staff_id);
        $data['hierarchy_resolution_checks'] = $this->pr_model->get_pr_hierarchy_resolution_summary((int) $pr->id);
        $data['signatory_mismatch_checks'] = $this->pr_model->get_pr_signatory_mismatch_summary((int) $pr->id, (int) $staff_id);
        $data['route_resolution_checks'] = $this->pr_model->get_pr_route_resolution_summary((int) $pr->id);
        $data['context_mismatch'] = $this->pr_model->get_pr_context_mismatch_summary((int) $pr->id);
        $data['printable_activity_log'] = $this->pr_model->get_printable_activity_log((int) $pr->id, 10);
        $data['printable_activity_summary'] = $this->pr_model->get_printable_activity_summary((int) $pr->id);
        $data['attention_notification_log'] = $this->pr_model->get_pr_attention_notification_log((int) $pr->id, 10);
        $data['requestor_assignment_sync'] = $this->pr_model->get_requestor_assignment_sync_state((int) $pr->id, (int) $staff_id);
        $data['regression_guide'] = $this->pr_model->get_pr_regression_guide((int) $pr->id, (int) $staff_id);
        $data['diagnostics_totals'] = $this->pr_model->get_pr_diagnostics_totals((int) $pr->id, (int) $staff_id);
        $data['focus_rows'] = $this->pr_model->get_pr_diagnostics_focus_rows((int) $pr->id, (int) $staff_id);

        $this->load->view('procurement_request/purchase_request/diagnostics', $data);
    }

    // ─── WORKFLOW ACTIONS ─────────────────────────────────────────

    public function submit($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr || $pr->current_stage != PR_STAGE_DRAFT) {
            echo json_encode(['success' => false, 'message' => _l('pr_not_submittable')]);
            return;
        }

        $staff_id = (int) get_staff_user_id();
        $delegation = $this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($pr->staff_id ?? 0));
        if (!is_admin() && (int)$pr->staff_id !== $staff_id && empty($delegation)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            return;
        }

        // Must have at least one item
        $items = $this->pr_model->get_items($id);
        if (empty($items)) {
            echo json_encode(['success' => false, 'message' => _l('pr_no_items_to_submit')]);
            return;
        }

        $result = $this->pr_model->submit_request(
            $id,
            $staff_id,
            !empty($delegation) ? (int) ($pr->staff_id ?? 0) : 0,
            !empty($delegation->id) ? (int) $delegation->id : 0
        );
        echo json_encode([
            'success' => $result,
            'message' => $result ? _l('pr_submitted_successfully') : _l('pr_submit_failed'),
        ]);
    }

    public function process_action($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!$this->pr_model->can_act_on_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $action = $this->input->post('action');
        if (!in_array($action, ['approved', 'returned', 'rejected'])) {
            echo json_encode(['success' => false, 'message' => 'Invalid action.']);
            return;
        }

        if ($action === 'returned' && !$this->input->post('return_to_stage')) {
            echo json_encode(['success' => false, 'message' => _l('pr_select_return_stage')]);
            return;
        }

        if ($action === 'returned' && mb_strlen(trim((string) $this->input->post('comment'))) < 10) {
            echo json_encode(['success' => false, 'message' => 'Return reason must be at least 10 characters long.']);
            return;
        }

        $current_step = $this->pr_model->get_current_workflow_step((int) $id);
        if ($action === 'approved' && $current_step && $current_step->step_code === 'vp_admin_or_admin') {
            $step21_state = $this->pr_model->get_step21_validation_state((int) $id);
            if (empty($step21_state['is_complete'])) {
                echo json_encode([
                    'success' => false,
                    'message' => 'Step 21 must be completed first. ' . trim((string) ($step21_state['detail'] ?? 'Award and PhilGEPS document requirements are still incomplete.')),
                ]);
                return;
            }
        }

        $result = $this->pr_model->process_action($id, [
            'action'          => $action,
            'staff_id'        => $staff_id,
            'return_to_stage' => (int)$this->input->post('return_to_stage'),
            'comment'         => $this->input->post('comment'),
        ]);

        $message = $result ? _l('pr_action_recorded') : _l('pr_action_failed');
        if ($result && $action === 'approved' && $current_step && $current_step->step_code === 'vp_admin_or_admin') {
            $message = 'VP/OUP acknowledgment recorded.';
        }

        echo json_encode([
            'success' => $result,
            'message' => $message,
        ]);
    }

    public function add_comment($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $message = trim((string) $this->input->post('message'));
        if (mb_strlen($message) < 5) {
            echo json_encode(['success' => false, 'message' => 'Comment must be at least 5 characters long.']);
            return;
        }

        $result = $this->pr_model->add_comment((int) $id, (int) $staff_id, $message);
        echo json_encode([
            'success' => (bool) $result,
            'message' => $result ? 'Comment added.' : 'Failed to add comment.',
        ]);
    }

    public function get_aoq_comments($id)
    {
        $pr = $this->pr_model->get_request((int) $id);
        if (!$pr) { echo json_encode(['success' => false]); return; }
        $staff_id = (int) get_staff_user_id();
        $is_signatory = $this->pr_model->is_staff_document_signatory((int) $pr->id, 'rfq', $staff_id);
        $is_requestor = $staff_id === (int) ($pr->staff_id ?? 0);
        $is_twg_abstract_reviewer = $this->pr_model->can_staff_access_rfq_signature_as_twg($pr, $staff_id);
        if (!$this->pr_model->can_view_pr($pr, $staff_id) && !$is_signatory && !$is_requestor && !$is_twg_abstract_reviewer) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']); return;
        }
        $comments = $this->pr_model->get_aoq_comments((int) $pr->id);
        echo json_encode(['success' => true, 'comments' => $comments]);
    }

    public function add_aoq_comment($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]); return;
        }
        $pr = $this->pr_model->get_request((int) $id);
        if (!$pr) { echo json_encode(['success' => false, 'message' => 'PR not found.']); return; }
        $staff_id = (int) get_staff_user_id();
        $is_signatory = $this->pr_model->is_staff_document_signatory((int) $pr->id, 'rfq', $staff_id);
        $is_requestor = $staff_id === (int) ($pr->staff_id ?? 0);
        $is_twg_abstract_reviewer = $this->pr_model->can_staff_access_rfq_signature_as_twg($pr, $staff_id);
        if (!$this->pr_model->can_view_pr($pr, $staff_id) && !$is_signatory && !$is_requestor && !$is_twg_abstract_reviewer) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']); return;
        }
        $message = trim((string) $this->input->post('message'));
        if (mb_strlen($message) < 5) {
            echo json_encode(['success' => false, 'message' => 'Comment must be at least 5 characters.']); return;
        }
        $result = $this->pr_model->add_aoq_comment((int) $id, $staff_id, $message);
        echo json_encode(['success' => (bool) $result, 'message' => $result ? 'Comment posted.' : 'Failed to post comment.']);
    }

    public function upload_document($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!$this->pr_model->can_view_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $upload = pr_handle_document_upload('pr_document', (int) $id);
        if (!$upload) {
            echo json_encode(['success' => false, 'message' => 'Upload failed. Only common office document formats are accepted.']);
            return;
        }

        $role_codes = $this->input->post('role_codes');
        if (!is_array($role_codes)) {
            $role_codes = array_filter(array_map('trim', explode(',', (string) $role_codes)));
        }
        if (empty($role_codes)) {
            $role_codes = ['ROLE_ASSIGNED_ACTOR'];
        }

        $current_step = $this->pr_model->get_current_workflow_step((int) $id);
        $document_id = $this->pr_model->save_pr_document(
            (int) $id,
            $current_step ? (int) $current_step->id : null,
            (int) $staff_id,
            $upload,
            $role_codes,
            (string) $this->input->post('document_label')
        );

        if ($document_id) {
            $this->pr_model->sync_pr_workflow_from_records((int) $id, (int) $staff_id);
        }

        $message = $document_id ? 'Document uploaded.' : 'Failed to save document.';
        if ($document_id) {
            $step21_state = $this->pr_model->get_step21_validation_state((int) $id);
            if (!empty($step21_state['is_active'])) {
                $message .= ' Step 21 status: ' . $step21_state['detail'];
            }
        }

        echo json_encode([
            'success' => (bool) $document_id,
            'message' => $message,
        ]);
    }

    public function download_document($document_id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $document = $this->pr_model->get_pr_document((int) $document_id);
        if (!$document) {
            show_404();
        }

        $pr = $this->pr_model->get_request((int) $document->pr_id);
        if (!$pr || !$this->pr_model->can_view_pr($pr, get_staff_user_id()) || !$this->pr_model->staff_can_view_document($document, get_staff_user_id())) {
            access_denied('procurement_request');
        }

        $full_path = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $document->file_path);
        if (!file_exists($full_path)) {
            show_404();
        }

        $this->pr_model->log_document_view((int) $document->id, (int) get_staff_user_id());

        header('Content-Description: File Transfer');
        header('Content-Type: ' . (!empty($document->mime_type) ? $document->mime_type : 'application/octet-stream'));
        header('Content-Disposition: attachment; filename="' . basename($document->file_name) . '"');
        header('Content-Length: ' . filesize($full_path));
        readfile($full_path);
        exit;
    }

    public function delete_document($pr_id, $document_id)
    {
        if (!pr_staff_has_module_access() || $this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        $pr = $this->pr_model->get_request($pr_id);
        if (!$pr || !$this->pr_model->can_view_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            return;
        }

        $result = $this->pr_model->delete_pr_document((int) $document_id, (int) $staff_id);
        echo json_encode($result);
    }

    public function update_document_audience($pr_id, $document_id)
    {
        if (!pr_staff_has_module_access() || $this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        $pr = $this->pr_model->get_request($pr_id);
        if (!$pr || !$this->pr_model->can_view_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            return;
        }

        $document = $this->pr_model->get_pr_document((int) $document_id);
        if (!$document || (int) $document->pr_id !== (int) $pr_id) {
            echo json_encode(['success' => false, 'message' => 'Document not found.']);
            return;
        }

        $role_codes = $this->input->post('role_codes');
        if (!is_array($role_codes)) {
            $role_codes = array_filter(array_map('trim', explode(',', (string) $role_codes)));
        }

        $result = $this->pr_model->update_pr_document_audience((int) $document_id, (int) $staff_id, (array) $role_codes);
        if (!empty($result['success'])) {
            $this->pr_model->sync_pr_workflow_from_records((int) $pr_id, (int) $staff_id);
        }

        echo json_encode($result);
    }

    public function update_document_label($pr_id, $document_id)
    {
        if (!pr_staff_has_module_access() || $this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        $pr = $this->pr_model->get_request($pr_id);
        if (!$pr || !$this->pr_model->can_view_pr($pr, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Access denied.']);
            return;
        }

        $document = $this->pr_model->get_pr_document((int) $document_id);
        if (!$document || (int) $document->pr_id !== (int) $pr_id) {
            echo json_encode(['success' => false, 'message' => 'Document not found.']);
            return;
        }

        $result = $this->pr_model->update_pr_document_label(
            (int) $document_id,
            (int) $staff_id,
            (string) $this->input->post('document_label')
        );

        if (!empty($result['success'])) {
            $this->pr_model->sync_pr_workflow_from_records((int) $pr_id, (int) $staff_id);
            $step21_state = $this->pr_model->get_step21_validation_state((int) $pr_id);
            if (!empty($step21_state['is_active'])) {
                $result['message'] .= ' Step 21 status: ' . $step21_state['detail'];
            }
        }

        echo json_encode($result);
    }

    public function assign_pr_number($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!is_admin() && !$this->pr_model->has_role($staff_id, 'bac_secretariat')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr || (int) $pr->current_stage !== (int) PR_STAGE_BAC_REVIEW) {
            $message = _l('pr_not_at_bac_stage');
            if ($pr) {
                $message .= ' Current stage: ' . pr_get_stage_label((int) $pr->current_stage) . '.';
            }
            echo json_encode(['success' => false, 'message' => $message]);
            return;
        }

        if (empty($pr->procurement_mode_finalized_at) || (int) ($pr->final_mode_of_procurement_id ?? 0) <= 0) {
            echo json_encode(['success' => false, 'message' => 'Save the Procurement Mode first before assigning the PR number.']);
            return;
        }

        if (trim((string) ($pr->procurement_type ?? '')) === '') {
            echo json_encode(['success' => false, 'message' => 'Save the Procurement Mode / Process Flow first before assigning the PR number.']);
            return;
        }

        $pr_number = $this->input->post('pr_number');
        $auto      = pr_get_setting('pr_number_auto', '1');

        if (empty($pr_number)) {
            if ($auto == '1') {
                $pr_number = pr_generate_number();
            } else {
                echo json_encode(['success' => false, 'message' => _l('pr_number_required')]);
                return;
            }
        }

        $result = $this->pr_model->assign_pr_number($id, $pr_number, $staff_id);
        echo json_encode([
            'success'   => $result,
            'pr_number' => $pr_number,
            'message'   => $result ? _l('pr_number_assigned') : _l('pr_number_assign_failed'),
        ]);
    }

    public function set_procurement_type($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!is_admin() && !$this->pr_model->has_role($staff_id, 'bac_secretariat')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $mode_id = (int) $this->input->post('mode_of_procurement_id');
        $mode = $mode_id > 0 ? $this->pr_model->get_procurement_mode($mode_id, false) : null;
        if (empty($mode)) {
            echo json_encode(['success' => false, 'message' => 'Select a valid procurement mode from Procurement Settings.']);
            return;
        }

        $procurement_type = trim((string) $this->pr_model->resolve_method_code_from_procurement_mode($mode, ''));
        $method = $this->pr_model->get_procurement_method($procurement_type);
        if (empty($procurement_type) || empty($method)) {
            echo json_encode(['success' => false, 'message' => 'The selected procurement mode is not yet mapped to a supported PR workflow process.']);
            return;
        }

        $previous_type = trim((string) ($pr->procurement_type ?? ''));
        $previous_mode_name = trim((string) ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? ''));
        $this->pr_model->update_request($id, [
            'mode_of_procurement_id' => $mode_id,
            'final_mode_of_procurement_id' => $mode_id,
            'procurement_mode_finalized_at' => date('Y-m-d H:i:s'),
            'procurement_mode_finalized_by' => (int) $staff_id,
            'procurement_type' => $procurement_type,
        ]);
        $this->pr_model->add_activity_log(
            (int) $id,
            null,
            (int) $staff_id,
            $this->pr_model->get_primary_pr_role_code((int) $staff_id, (int) $id),
            'system',
            'Procurement mode finalized: ' . (string) ($mode['name'] ?? strtoupper((string) ($mode['code'] ?? 'MODE')))
            . ($previous_mode_name !== '' && strcasecmp($previous_mode_name, (string) ($mode['name'] ?? '')) !== 0 ? ' (updated from ' . $previous_mode_name . ')' : '')
            . '; process flow aligned to ' . (string) ($method['name'] ?? strtoupper($procurement_type))
            . ($previous_type !== '' && $previous_type !== $procurement_type ? ' (updated from ' . strtoupper($previous_type) . ')' : '')
            . '.'
        );
        $this->pr_model->workflow_bridge_sync_attention_notifications((int) $id, 'assigned', (int) $staff_id);

        echo json_encode([
            'success' => true,
            'message' => 'Procurement mode saved and the PR workflow process was aligned automatically.',
            'procurement_type' => $procurement_type,
            'mode_of_procurement_id' => $mode_id,
        ]);
    }

    public function apply_workflow_preset($id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        if (!is_admin() && !$this->pr_model->has_role($staff_id, 'bac_secretariat')) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $preset_id = (int) $this->input->post('preset_id');
        if (empty($preset_id)) {
            echo json_encode(['success' => false, 'message' => 'Select a routing preset first.']);
            return;
        }

        $result = $this->pr_model->apply_workflow_preset((int) $id, $preset_id, $staff_id);
        echo json_encode([
            'success' => (bool) $result,
            'message' => $result ? 'Workflow routing preset applied.' : 'Failed to apply workflow routing preset.',
        ]);
    }

    public function update_workflow_route($id, $route_id)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false]);
            return;
        }

        $staff_id = get_staff_user_id();
        $is_bac = is_admin() || $this->pr_model->has_role($staff_id, 'bac_secretariat');
        if (!$is_bac && !$this->pr_model->is_staff_assigned_to_route((int) $route_id, $staff_id)) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) {
            echo json_encode(['success' => false, 'message' => 'PR not found.']);
            return;
        }

        $route = $this->pr_model->get_workflow_route((int) $route_id);
        if (!$route || (int) $route->pr_id !== (int) $pr->id) {
            echo json_encode(['success' => false, 'message' => 'Workflow route not found.']);
            return;
        }

        $assigned_staff_ids = $this->input->post('assigned_staff_ids');
        if (!is_array($assigned_staff_ids)) {
            $assigned_staff_ids = array_filter(array_map('intval', explode(',', (string) $assigned_staff_ids)));
        }

        $requested_status = trim((string) $this->input->post('status'));
        $requested_remarks = (string) $this->input->post('remarks');
        $gate_state = $this->pr_model->get_workflow_route_gate_state((int) $pr->id, (int) $route_id);
        $status_changed = $requested_status !== '' && $requested_status !== (string) ($route->status ?? 'pending');
        $remarks_changed = $requested_remarks !== (string) ($route->remarks ?? '');

        if ((!empty($status_changed) || !empty($remarks_changed)) && (empty($gate_state) || empty($gate_state->is_unlocked))) {
            $blocking = !empty($gate_state->blocking_stage_name) ? $gate_state->blocking_stage_name : 'an earlier route stage';
            echo json_encode([
                'success' => false,
                'message' => 'This stage is locked. Complete or skip "' . $blocking . '" first before updating this route.',
            ]);
            return;
        }

        $payload = [
            'status' => $requested_status,
            'remarks' => $requested_remarks,
            'acted_by' => $staff_id,
            'acted_at' => date('Y-m-d H:i:s'),
        ];

        if ($is_bac) {
            $payload['assigned_staff_ids'] = $assigned_staff_ids;
            $payload['assigned_vendor_id'] = $this->input->post('assigned_vendor_id');
            if (!empty($assigned_staff_ids)) {
                $payload['target_staff_id'] = (int) $assigned_staff_ids[0];
                $payload['resolution_mode'] = 'manual_override';
                $payload['resolution_source'] = 'manual_route_override';
                $payload['resolution_note'] = 'Manually assigned from the PR workflow routing panel.';
            } else {
                $payload['target_staff_id'] = null;
                $payload['resolution_mode'] = 'auto';
                $payload['resolution_source'] = null;
                $payload['resolution_note'] = null;
            }
        }

        $result = $this->pr_model->update_workflow_route((int) $route_id, $payload);

        echo json_encode(['success' => (bool) $result, 'message' => $result ? 'Workflow route updated.' : 'Failed to update workflow route.']);
    }

    // ─── PRINT ────────────────────────────────────────────────────

    public function printable($id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request($id);
        if (!$pr) show_404();

        if (!pr_can_access_printable_form($pr, get_staff_user_id())) {
            access_denied('procurement_request');
        }

        $staff_id = (int) get_staff_user_id();
        $data = $this->pr_model->build_printable_document_payload((int) $id, 'pr', $staff_id);
        $data['print_access_only'] = true;
        $this->pr_model->log_printable_activity((int) $id, $staff_id, 'pr', 'print');
        $this->load->view('procurement_request/purchase_request/print', $data);
    }

    public function print_pr($id)
    {
        return $this->printable($id);
    }

    public function printable_document($id, $document_type)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $pr = $this->pr_model->get_request((int) $id);
        if (!$pr) {
            show_404();
        }

        $staff_id = (int) get_staff_user_id();
        if ((string) $document_type === 'abstract') {
            $this->pr_model->ensure_abstract_from_rfq_recommendation((int) $id);
        }
        if (!$this->pr_model->can_print_document_type($pr, $staff_id, (string) $document_type)) {
            access_denied('procurement_request');
        }

        $data = $this->pr_model->build_printable_document_payload((int) $id, (string) $document_type, $staff_id);
        if (!$data) {
            show_404();
        }

        $data['print_access_only'] = true;
        $this->pr_model->log_printable_activity((int) $id, $staff_id, (string) $document_type, 'print');

        $view_map = [
            'pr' => 'procurement_request/purchase_request/print',
            'rfq' => 'procurement_request/printables/rfq',
            'abstract' => 'procurement_request/printables/abstract',
            'po' => 'procurement_request/printables/po',
            'ors' => 'procurement_request/purchase_request/printables/ors',
            'bur' => 'procurement_request/purchase_request/printables/bur',
            'dv' => 'procurement_request/purchase_request/printables/dv',
            'iar' => 'procurement_request/purchase_request/printables/iar',
            'ris' => 'procurement_request/purchase_request/printables/ris',
        ];
        $view = $view_map[$document_type] ?? null;
        if (!$view) {
            show_404();
        }

        $this->load->view($view, $data);
    }

    public function sample_printable($document_type = 'ppmp')
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $document_type = strtolower(trim((string) $document_type));
        $data['print_access_only'] = true;

        if ($document_type === 'app') {
            $data['sample_app'] = (object) [
                'app_number' => 'APP-SAMPLE-2026-001',
                'fiscal_year' => '2026',
                'department_name' => 'Administrative Services Office',
                'program_name' => 'GASS Program',
                'fund_cluster' => 'General Fund (GF-01)',
                'project_title' => 'Consolidated Annual Procurement Plan',
                'purpose' => 'Sample consolidated PPMP rows merged into an APP printable for layout work.',
                'rcc' => 'GASS-APP-2026',
            ];
            $data['sample_rows'] = [
                ['office' => 'Procurement Office', 'ppmp_number' => 'PPMP-SAMPLE-2026-001', 'category' => 'ICT Equipment', 'mode' => 'SVP', 'fund_source' => 'General Fund', 'amount' => 185000.00, 'remarks' => 'For office operations'],
                ['office' => 'BAC Secretariat Office', 'ppmp_number' => 'PPMP-SAMPLE-2026-002', 'category' => 'Printing Supplies', 'mode' => 'Shopping', 'fund_source' => 'General Fund', 'amount' => 42500.00, 'remarks' => 'Bid docs and forms'],
                ['office' => 'Accounting Office', 'ppmp_number' => 'PPMP-SAMPLE-2026-003', 'category' => 'Office Consumables', 'mode' => 'Small Value', 'fund_source' => 'Trust Fund', 'amount' => 37850.00, 'remarks' => 'Quarter 1 sample'],
                ['office' => 'Budget Office', 'ppmp_number' => 'PPMP-SAMPLE-2026-004', 'category' => 'Data Processing', 'mode' => 'Agency to Agency', 'fund_source' => 'General Fund', 'amount' => 98000.00, 'remarks' => 'Shared services'],
            ];
            $data['sample_signatories'] = [
                ['label' => 'Prepared By', 'name' => 'Jonjon N. Licudan', 'designation' => 'Focal Person, Procurement Office'],
                ['label' => 'Reviewed By', 'name' => 'Ronnie L. Gutierrez', 'designation' => 'Chief of Procurement'],
                ['label' => 'Approved By', 'name' => 'Ariel G. Mactal', 'designation' => 'VP for Administration'],
            ];

            $this->load->view('procurement_request/purchase_request/printables/app', $data);
            return;
        }

        $data['sample_ppmp'] = (object) [
            'control_number' => 'PPMP-SAMPLE-2026-001',
            'fiscal_year' => '2026',
            'department_name' => 'Procurement Office',
            'program_name' => 'GASS Program',
            'fund_cluster' => 'General Fund (GF-01)',
            'general_description' => 'Office Equipment, ICT, and Support Services',
            'project_purpose' => 'Sample PPMP printable for layout refinement and column formatting.',
            'rcc' => 'PROC-2026-001',
        ];
        $data['sample_rows'] = [
            ['description' => 'Desktop Computers and Monitors', 'project_type' => 'Goods', 'quantity' => '12 Units', 'mode' => 'SVP', 'conference' => 'Yes', 'start' => '05/2026', 'end' => '06/2026', 'delivery' => '07/2026', 'fund_source' => 'General Fund', 'amount' => 360000.00, 'documents' => 'Yes', 'remarks' => 'Phase 1 sample'],
            ['description' => 'Printer Consumables and Ink', 'project_type' => 'Goods', 'quantity' => '24 Boxes', 'mode' => 'Shopping', 'conference' => 'No', 'start' => '04/2026', 'end' => '04/2026', 'delivery' => '05/2026', 'fund_source' => 'General Fund', 'amount' => 48250.00, 'documents' => 'Yes', 'remarks' => 'Routine supply'],
            ['description' => 'Network Maintenance Services', 'project_type' => 'Services', 'quantity' => '1 Lot', 'mode' => 'Agency to Agency', 'conference' => 'Yes', 'start' => '08/2026', 'end' => '09/2026', 'delivery' => '10/2026', 'fund_source' => 'Trust Fund', 'amount' => 125000.00, 'documents' => 'No', 'remarks' => 'Shared services'],
        ];
        $data['sample_signatories'] = [
            ['label' => 'Prepared By', 'name' => 'Jonjon N. Licudan', 'designation' => 'Focal Person, Procurement Office'],
            ['label' => 'Reviewed By', 'name' => 'Ronnie L. Gutierrez', 'designation' => 'Chief of Procurement'],
            ['label' => 'Submitted By', 'name' => 'Cheryl G. Ramos', 'designation' => 'Director, Administrative Services'],
            ['label' => 'Certified Funds Available', 'name' => 'Karenina B. Romualdo', 'designation' => 'VP for Business Affairs'],
        ];

        $this->load->view('procurement_request/purchase_request/printables/ppmp', $data);
    }

    public function ppmp_printable($ppmp_id = null)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $ppmp_id = (int) $ppmp_id;
        if ($ppmp_id <= 0) {
            return $this->sample_printable('ppmp');
        }

        $context = $this->build_procurement_ppmp_printable_context($ppmp_id);
        if (!$context) {
            show_404();
        }

        $context['print_access_only'] = true;
        $context['is_sample'] = false;
        $linked_pr_id = (int) $this->input->get('pr_id');
        if ($linked_pr_id > 0) {
            $this->pr_model->log_printable_activity($linked_pr_id, (int) get_staff_user_id(), 'ppmp', 'print');
        }
        $this->load->view('procurement_request/purchase_request/printables/ppmp', $context);
    }

    public function app_printable($year = null)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $year = (int) $year;
        if ($year < 2000 || $year > ((int) date('Y') + 5)) {
            $year = (int) $this->input->get('year');
        }
        if ($year < 2000 || $year > ((int) date('Y') + 5)) {
            $year = 0;
        }

        if ($year === 0) {
            return $this->sample_printable('app');
        }

        $staff_id = get_staff_user_id();
        $can_view_all = is_admin()
            || has_permission('procurement', '', 'view')
            || $this->procurement_model->staff_has_capability($staff_id, 'view')
            || $this->procurement_model->staff_has_capability($staff_id, 'approve');

        if (!$can_view_all && !$this->procurement_model->staff_has_capability($staff_id, 'view_own')) {
            access_denied('procurement');
        }

        $rows = $this->procurement_model->get_annual_procurement_plan($year, $can_view_all ? null : $staff_id);
        $summary = $this->procurement_model->get_annual_procurement_plan_summary($year, $can_view_all ? null : $staff_id);

        if (empty($rows)) {
            return $this->sample_printable('app');
        }

        $first = $rows[0];
        $data['sample_app'] = (object) [
            'app_number' => sprintf('APP-%d-CONSOLIDATED', $year),
            'fiscal_year' => (string) $year,
            'department_name' => $first['department_name'] ?? 'Consolidated Approved PPMP',
            'program_name' => $first['vp_area'] ?? 'Consolidated Procurement Plan',
            'fund_cluster' => 'Multiple Fund Sources',
            'project_title' => 'Consolidated Annual Procurement Plan',
            'purpose' => 'Live annual procurement plan generated from approved PPMP records.',
            'rcc' => 'APP-' . $year,
        ];
        $data['sample_rows'] = array_map(function ($row) {
            return [
                'office' => $row['department_name'] ?? 'Office',
                'ppmp_number' => !empty($row['control_number']) ? $row['control_number'] : ('PPMP-' . ($row['id'] ?? '')),
                'category' => $row['general_description_name'] ?? $row['category_name'] ?? $row['project_type_name'] ?? 'Procurement Item',
                'mode' => $row['final_mode_name'] ?? $row['mode_of_procurement_name'] ?? '—',
                'fund_source' => $row['fund_source_name'] ?? '—',
                'amount' => (float) ($row['app_total_cost'] ?? 0),
                'remarks' => $row['requester_name'] ?? '',
            ];
        }, $rows);
        $data['sample_signatories'] = [
            ['label' => 'Prepared By', 'name' => strtoupper($first['requester_name'] ?? '—'), 'designation' => 'Requestor / Consolidated Source'],
            ['label' => 'Reviewed By', 'name' => strtoupper($first['director_name'] ?? '—'), 'designation' => 'Director / Approving Official'],
            ['label' => 'Approved By', 'name' => 'BAC SECRETARIAT / ADMIN', 'designation' => 'Consolidated APP Review'],
        ];
        $data['app_summary'] = $summary;
        $data['print_access_only'] = true;
        $data['is_sample'] = false;
        $linked_pr_id = (int) $this->input->get('pr_id');
        if ($linked_pr_id > 0) {
            $this->pr_model->log_printable_activity($linked_pr_id, (int) $staff_id, 'app', 'print');
        }

        $this->load->view('procurement_request/purchase_request/printables/app', $data);
    }

    protected function build_procurement_ppmp_printable_context($id)
    {
        $ppmp = $this->procurement_model->get_ppmp((int) $id);
        if (!$ppmp) {
            return null;
        }

        if (!$this->procurement_model->can_view_ppmp_printable($ppmp, get_staff_user_id())) {
            access_denied('procurement');
        }

        $items = $ppmp->ppmp_type === PPMP_TYPE_COMMON
            ? $this->procurement_model->get_ppmp_common_items((int) $id)
            : $this->procurement_model->get_ppmp_items((int) $id);

        $approval_history = $this->procurement_model->get_approval_history((int) $id);
        $signatories = [
            ['label' => 'Prepared By', 'name' => strtoupper($ppmp->staff_name ?: '—'), 'designation' => 'End User (Prepared By)'],
            ['label' => 'Reviewed By', 'name' => $this->extract_procurement_print_signatory($approval_history, [PPMP_STAGE_DEPT_HEAD], 'Department Head'), 'designation' => 'Department Head'],
            ['label' => 'Submitted By', 'name' => $this->extract_procurement_print_signatory($approval_history, [PPMP_STAGE_BAC_SECRETARIAT, PPMP_STAGE_BAC_FINAL, PPMP_STAGE_BAC_RECORDING], 'Head of BAC Secretariat Office'), 'designation' => 'BAC Secretariat Office'],
            ['label' => 'Certified Funds Available', 'name' => $this->extract_procurement_print_signatory($approval_history, [PPMP_STAGE_FMS], 'FMS Fund Certifying'), 'designation' => 'FMS Fund Certifying'],
        ];

        $rows = [];
        foreach ($items as $item) {
            $is_common = ($ppmp->ppmp_type === PPMP_TYPE_COMMON);
            $description = $is_common
                ? ($item['item_description'] ?? '—')
                : trim((string) (($item['product_name'] ?? '—') . (!empty($item['product_description']) ? ' - ' . $item['product_description'] : '')));
            $rows[] = [
                'description' => $description,
                'project_type' => $ppmp->project_type_name ?: 'Goods',
                'quantity' => number_format((float) ($item['quantity'] ?? 0), 2),
                'mode' => $ppmp->final_mode_name ?: $ppmp->mode_of_procurement_name ?: '—',
                'conference' => $ppmp->pre_procurement_conference ?: '—',
                'start' => !empty($ppmp->start_procurement) ? date('m/Y', strtotime($ppmp->start_procurement)) : '—',
                'end' => !empty($ppmp->end_procurement) ? date('m/Y', strtotime($ppmp->end_procurement)) : '—',
                'delivery' => !empty($ppmp->expected_delivery) ? date('m/Y', strtotime($ppmp->expected_delivery)) : '—',
                'fund_source' => $ppmp->fund_source_name ?: '—',
                'amount' => (float) ($item['total_price'] ?? 0),
                'documents' => '—',
                'remarks' => $item['remarks'] ?? '',
            ];
        }

        return [
            'sample_ppmp' => (object) [
                'control_number' => $ppmp->control_number ?: ('PPMP-' . $ppmp->id),
                'fiscal_year' => date('Y', strtotime($ppmp->created_at)),
                'department_name' => $ppmp->department_name ?: '—',
                'program_name' => '',
                'fund_cluster' => $ppmp->fund_source_name ?: '',
                'general_description' => $ppmp->general_description_name ?: '',
                'project_purpose' => $ppmp->project_purpose ?: '',
                'rcc' => $ppmp->rcc ?? '',
            ],
            'sample_rows' => $rows,
            'sample_signatories' => $signatories,
        ];
    }

    protected function extract_procurement_print_signatory(array $approval_history, array $stage_ids, $fallback)
    {
        foreach ($stage_ids as $stage_id) {
            foreach ($approval_history as $approval) {
                if ((int) ($approval['stage_id'] ?? 0) === (int) $stage_id && ($approval['action'] ?? '') === 'approved') {
                    return strtoupper((string) ($approval['staff_name'] ?? '—'));
                }
            }
        }

        return strtoupper((string) $fallback);
    }

    public function signature($staff_id)
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $signature = $this->pr_model->get_staff_signature((int) $staff_id);
        if (!$signature) {
            show_404();
        }

        $full_path = FCPATH . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $signature->file_path);
        if (!file_exists($full_path)) {
            show_404();
        }

        $variant = trim((string) $this->input->get('variant'));
        $served_file = $this->resolve_signature_variant_path((int) $staff_id, $full_path, $variant);

        if (!$served_file || !file_exists($served_file)) {
            $served_file = $full_path;
        }

        $this->output_signature_file($served_file);
        exit;
    }

    protected function resolve_signature_variant_path($staff_id, $full_path, $variant = '')
    {
        $variant = strtolower(trim((string) $variant));
        $variant_widths = [
            'inline' => 320,
            'profile' => 320,
            'print' => 900,
            'full' => 0,
            'original' => 0,
        ];

        if (!isset($variant_widths[$variant])) {
            $variant = 'inline';
        }

        $target_width = (int) $variant_widths[$variant];
        if ($target_width <= 0) {
            return $full_path;
        }

        $image_info = @getimagesize($full_path);
        if (!$image_info || empty($image_info[0]) || empty($image_info[1])) {
            return $full_path;
        }

        $source_width = (int) $image_info[0];
        $source_height = (int) $image_info[1];
        if ($source_width <= $target_width) {
            return $full_path;
        }

        if (!function_exists('imagecreatetruecolor') || !function_exists('imagecreatefromstring')) {
            return $full_path;
        }

        $cache_dir = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'pr_signature_cache';
        if (!is_dir($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }

        if (!is_dir($cache_dir) || !is_writable($cache_dir)) {
            return $full_path;
        }

        $source_mtime = (int) @filemtime($full_path);
        $cache_file = $cache_dir . DIRECTORY_SEPARATOR . 'sig-' . (int) $staff_id . '-' . $variant . '-' . $target_width . '-' . $source_mtime . '.png';
        if (file_exists($cache_file)) {
            return $cache_file;
        }

        $source_binary = @file_get_contents($full_path);
        if ($source_binary === false) {
            return $full_path;
        }

        $source_image = @imagecreatefromstring($source_binary);
        if (!$source_image) {
            return $full_path;
        }

        $target_height = max(1, (int) round(($source_height / $source_width) * $target_width));
        $target_image = imagecreatetruecolor($target_width, $target_height);
        if (!$target_image) {
            imagedestroy($source_image);
            return $full_path;
        }

        imagealphablending($target_image, false);
        imagesavealpha($target_image, true);
        $transparent = imagecolorallocatealpha($target_image, 0, 0, 0, 127);
        imagefilledrectangle($target_image, 0, 0, $target_width, $target_height, $transparent);

        imagecopyresampled(
            $target_image,
            $source_image,
            0,
            0,
            0,
            0,
            $target_width,
            $target_height,
            $source_width,
            $source_height
        );

        @imagepng($target_image, $cache_file, 6);
        imagedestroy($target_image);
        imagedestroy($source_image);

        return file_exists($cache_file) ? $cache_file : $full_path;
    }

    protected function output_signature_file($file_path)
    {
        $last_modified = (int) @filemtime($file_path);
        $etag = '"' . md5($file_path . '|' . $last_modified . '|' . (string) @filesize($file_path)) . '"';
        $if_none_match = trim((string) $this->input->server('HTTP_IF_NONE_MATCH'));
        $if_modified_since = strtotime((string) $this->input->server('HTTP_IF_MODIFIED_SINCE'));

        header('Cache-Control: public, max-age=604800, immutable');
        header('ETag: ' . $etag);
        if ($last_modified > 0) {
            header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $last_modified) . ' GMT');
        }

        if (($if_none_match !== '' && $if_none_match === $etag) || ($last_modified > 0 && $if_modified_since && $if_modified_since >= $last_modified)) {
            set_status_header(304);
            return;
        }

        header('Content-Type: ' . (get_mime_by_extension($file_path) ?: 'application/octet-stream'));
        header('Content-Length: ' . filesize($file_path));
        readfile($file_path);
    }

    public function verify_duki()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }

        $code = trim((string) $this->input->get('code'));
        $data['title'] = 'Verify Document Key';
        $data['duki_record'] = $code !== '' ? $this->pr_model->get_document_duki_by_code($code) : null;
        $data['requested_code'] = $code;
        $this->load->view('procurement_request/printables/verify_duki', $data);
    }

    public function sign_document($id, $document_type)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        $staff_id = (int) get_staff_user_id();
        if (!$staff_id) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }
        if (!pr_staff_has_module_access() && !$this->pr_model->is_staff_document_signatory((int) $id, (string) $document_type, $staff_id)) {
            $pr_check      = $this->pr_model->get_request((int) $id);
            $is_requestor  = $pr_check && (
                (int) $staff_id === (int) ($pr_check->staff_id ?? 0)
                || !empty($this->pr_model->get_active_end_user_delegation_for_pair($staff_id, (int) ($pr_check->staff_id ?? 0)))
            );
            if (!$is_requestor) {
                echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
                return;
            }
        }

        $result = $this->pr_model->sign_document_as_signatory((int) $id, (string) $document_type, $staff_id);
        if (!empty($result['success'])) {
            $this->pr_model->sync_pr_workflow_from_records((int) $id, $staff_id);
        }

        echo json_encode($result);
    }

    public function retract_document_signature($id, $document_type)
    {
        if ($this->input->method() !== 'post') {
            echo json_encode(['success' => false, 'message' => 'Invalid request.']);
            return;
        }

        if (!pr_staff_has_module_access()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        $result = $this->pr_model->retract_document_signature((int) $id, (string) $document_type, (int) get_staff_user_id());
        if (!empty($result['success'])) {
            $this->pr_model->sync_pr_workflow_from_records((int) $id, (int) get_staff_user_id());
        }

        echo json_encode($result);
    }

    protected function render_request_list($view_type, array $requests, $title)
    {
        $staff_id = (int) get_staff_user_id();
        $sort = $this->input->get('sort') ?: $this->pr_model->get_setting('pr_list_default_sort', 'created_desc');
        $per_page = (int) ($this->input->get('per_page') ?: $this->pr_model->get_setting('pr_list_default_per_page', '10'));
        $page = (int) $this->input->get('page');

        $requests = $this->pr_model->decorate_requests_for_list($requests, $staff_id);

        $sorted = $this->pr_model->sort_requests_collection($requests, $sort);
        $pagination = $this->pr_model->paginate_requests_collection($sorted, $page, $per_page);

        $data['requests'] = $pagination['rows'];
        $data['title'] = $title;
        $data['view_type'] = $view_type;
        $data['pagination'] = $pagination;
        $data['sort'] = $sort;
        $data['per_page'] = $pagination['per_page'];
        $data['quick_filters'] = $this->build_request_quick_filters($sorted, $staff_id);
        $data['scope_options'] = [
            'all' => admin_url('procurement_request/purchase_request'),
            'mine' => admin_url('procurement_request/purchase_request/my_requests'),
            'pending' => admin_url('procurement_request/purchase_request/pending_approvals'),
        ];
        $data['sort_options'] = [
            'created_desc' => 'Newest first',
            'created_asc' => 'Oldest first',
            'pr_number_asc' => 'PR number A-Z',
            'pr_number_desc' => 'PR number Z-A',
            'amount_desc' => 'ABC amount high-low',
            'amount_asc' => 'ABC amount low-high',
            'stage_asc' => 'Stage ascending',
            'stage_desc' => 'Stage descending',
            'status_asc' => 'Status A-Z',
        ];

        $this->load->view('procurement_request/purchase_request/list', $data);
    }

    protected function build_abstract_dashboard_quick_filters(array $rows)
    {
        $counts = [
            'all' => count($rows),
            'signed' => 0,
            'po_stage' => 0,
            'po_created' => 0,
            'po_completed' => 0,
            'no_po_yet' => 0,
        ];

        foreach ($rows as $row) {
            if (!empty($row->is_signed_abstract)) {
                $counts['signed']++;
            }
            if (!empty($row->is_po_stage)) {
                $counts['po_stage']++;
            }
            if (!empty($row->has_po_created)) {
                $counts['po_created']++;
            }
            if (!empty($row->has_po_completed)) {
                $counts['po_completed']++;
            }
            if (!empty($row->has_no_po_yet)) {
                $counts['no_po_yet']++;
            }
        }

        return [
            ['key' => 'all', 'label' => _l('pr_abs_view_all'), 'count' => $counts['all'], 'type' => 'view', 'value' => 'all', 'hint' => _l('pr_abs_hint_all')],
            ['key' => 'signed', 'label' => _l('pr_abs_view_signed'), 'count' => $counts['signed'], 'type' => 'view', 'value' => 'signed', 'hint' => _l('pr_abs_hint_signed')],
            ['key' => 'po_stage', 'label' => _l('pr_abs_view_po_stage'), 'count' => $counts['po_stage'], 'type' => 'view', 'value' => 'po_stage', 'hint' => _l('pr_abs_hint_po_stage')],
            ['key' => 'po_created', 'label' => _l('pr_abs_view_po_created'), 'count' => $counts['po_created'], 'type' => 'view', 'value' => 'po_created', 'hint' => _l('pr_abs_hint_po_created')],
            ['key' => 'po_completed', 'label' => _l('pr_abs_view_po_completed'), 'count' => $counts['po_completed'], 'type' => 'view', 'value' => 'po_completed', 'hint' => _l('pr_abs_hint_po_completed')],
            ['key' => 'no_po_yet', 'label' => _l('pr_abs_view_no_po_yet'), 'count' => $counts['no_po_yet'], 'type' => 'view', 'value' => 'no_po_yet', 'hint' => _l('pr_abs_hint_no_po_yet')],
        ];
    }

    protected function filter_abstract_dashboard_rows(array $rows, $view_type)
    {
        return array_values(array_filter($rows, function ($row) use ($view_type) {
            switch ((string) $view_type) {
                case 'signed':
                    return !empty($row->is_signed_abstract);
                case 'po_stage':
                    return !empty($row->is_po_stage);
                case 'po_created':
                    return !empty($row->has_po_created);
                case 'po_completed':
                    return !empty($row->has_po_completed);
                case 'no_po_yet':
                    return !empty($row->has_no_po_yet);
                case 'all':
                default:
                    return true;
            }
        }));
    }

    protected function enrich_abstract_dashboard_rows(array $rows)
    {
        foreach ($rows as $row) {
            $pr_id = (int) ($row->pr_id ?? 0);
            $abstract_id = (int) ($row->abstract_id ?? 0);
            $row->pr_items = $this->pr_model->get_items($pr_id);
            $row->po_entries = $this->po_read_model->get_purchase_orders_by_pr($pr_id);
            $row->first_po_number = '';
            foreach ((array) $row->po_entries as $po_entry) {
                if (trim((string) ($po_entry->po_number ?? '')) !== '') {
                    $row->first_po_number = (string) $po_entry->po_number;
                    break;
                }
            }
            $row->winning_supplier_groups = $this->build_abstract_winning_supplier_groups($abstract_id);
            $row->first_winning_vendor_name = !empty($row->winning_supplier_groups[0]['vendor_name'])
                ? (string) $row->winning_supplier_groups[0]['vendor_name']
                : '';
        }

        return $rows;
    }

    protected function build_abstract_winning_supplier_groups($abstract_id)
    {
        $groups = [];
        foreach ((array) $this->pr_model->get_abstract_items((int) $abstract_id) as $item) {
            $vendor_id = (int) ($item->vendor_id ?? 0);
            if (!isset($groups[$vendor_id])) {
                $groups[$vendor_id] = [
                    'vendor_id' => $vendor_id,
                    'vendor_name' => (string) ($item->company_name ?? 'Vendor'),
                    'items' => [],
                    'total_amount' => 0,
                ];
            }

            $groups[$vendor_id]['items'][] = $item;
            $groups[$vendor_id]['total_amount'] += ((float) ($item->unit_price ?? 0) * (float) ($item->quantity ?? 0));
        }

        return array_values($groups);
    }

    protected function build_request_quick_filters(array $requests, $staff_id)
    {
        $filters = [];
        $stage_counts = [];
        $status_counts = [];
        $needs_review_count = 0;
        $twg_review_count = 0;
        $new_only_count = 0;

        foreach ($requests as $request) {
            $stage = (int) ($request->current_stage ?? 0);
            $status = (string) ($request->overall_status ?? '');

            if ($stage > 0) {
                $stage_counts[$stage] = ($stage_counts[$stage] ?? 0) + 1;
            }
            if ($status !== '') {
                $status_counts[$status] = ($status_counts[$status] ?? 0) + 1;
            }
            if (!empty($request->can_quick_review)) {
                $needs_review_count++;
            }
            if (!empty($request->can_twg_review)) {
                $twg_review_count++;
            }
            if (!empty($request->is_unread_for_user)) {
                $new_only_count++;
            }
        }

        $filters[] = [
            'key' => 'all',
            'label' => 'All',
            'count' => count($requests),
            'type' => 'all',
            'value' => '',
            'hint' => 'Show every visible purchase request in this list.',
        ];

        if ($needs_review_count > 0) {
            $filters[] = [
                'key' => 'needs_review',
                'label' => 'Needs My Review',
                'count' => $needs_review_count,
                'type' => 'review',
                'value' => '1',
                'hint' => 'Requests where you are currently allowed to act.',
            ];
        }
        if ($twg_review_count > 0) {
            $filters[] = [
                'key' => 'twg_review',
                'label' => 'TWG Review',
                'count' => $twg_review_count,
                'type' => 'twg_review',
                'value' => '1',
                'hint' => 'Requests where you can open the TWG review workspace.',
            ];
        }
        if ($new_only_count > 0) {
            $filters[] = [
                'key' => 'new_only',
                'label' => 'New Only',
                'count' => $new_only_count,
                'type' => 'unread',
                'value' => '1',
                'hint' => 'Actionable requests you have not fully reviewed yet.',
            ];
        }

        ksort($stage_counts);
        foreach ($stage_counts as $stage => $count) {
            $filters[] = [
                'key' => 'stage_' . $stage,
                'label' => pr_get_stage_label($stage),
                'count' => $count,
                'type' => 'stage',
                'value' => (string) $stage,
                'hint' => 'Requests currently sitting at this stage.',
            ];
        }

        foreach ([PR_STATUS_RETURNED, PR_STATUS_REJECTED, PR_STATUS_APPROVED, PR_STATUS_PENDING] as $status) {
            if (empty($status_counts[$status])) {
                continue;
            }
            $status_label = $status === PR_STATUS_PENDING
                ? 'In Progress'
                : ucwords(str_replace('_', ' ', $status));
            $filters[] = [
                'key' => 'status_' . $status,
                'label' => $status_label,
                'count' => (int) $status_counts[$status],
                'type' => 'status',
                'value' => $status,
                'hint' => 'Requests with overall status ' . $status_label . '.',
            ];
        }

        return $filters;
    }

    public function mark_unread($id)
    {
        if ($this->input->method() !== 'post' || !pr_staff_has_module_access()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        echo json_encode($this->pr_model->set_pr_attention_unread((int) $id, (int) get_staff_user_id(), true));
    }

    public function mark_read($id)
    {
        if ($this->input->method() !== 'post' || !pr_staff_has_module_access()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
            return;
        }

        echo json_encode($this->pr_model->set_pr_attention_unread((int) $id, (int) get_staff_user_id(), false));
    }
}
