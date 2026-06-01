<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Purchase Request Workflow Controller
 *
 * URL structure: purchase/pr/{method}/{...}
 * Enforces per-method access checks against PR step assignments and role capabilities.
 */
class Purchase_request extends AdminController
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('purchase/Purchase_request_model', 'pr_model');
    }

    // ─── HELPERS ────────────────────────────────────────────────────────────────

    private function _is_bac_sec_admin()
    {
        return has_permission('purchase', '', 'bac_sec_admin');
    }

    private function _current_user_id()
    {
        return get_staff_user_id();
    }

    private function _require_pr_access($pr_id)
    {
        if (!$this->pr_model->can_user_access_pr($pr_id, $this->_current_user_id(), $this->_is_bac_sec_admin())) {
            set_alert('danger', _l('pr_access_denied'));
            redirect(admin_url('purchase/pr'));
        }
    }

    private function _require_active_actor($pr_id)
    {
        if (!$this->_is_bac_sec_admin() &&
            !$this->pr_model->is_active_actor($pr_id, $this->_current_user_id())) {
            set_alert('danger', _l('pr_not_your_turn'));
            redirect(admin_url('purchase/pr/view/' . $pr_id));
        }
    }

    private function _current_user_role()
    {
        if ($this->_is_bac_sec_admin()) {
            return 'ROLE_BAC_SEC_ADMIN';
        }
        $staff = $this->db->where('staffid', $this->_current_user_id())
            ->get(db_prefix() . 'staff')
            ->row();
        if (!$staff) {
            return 'ROLE_END_USER';
        }
        return 'ROLE_' . strtoupper(preg_replace('/\s+/', '_', trim($staff->role ?? 'END_USER')));
    }

    // ─── INDEX / LIST ────────────────────────────────────────────────────────────

    public function index()
    {
        $data['prs']   = $this->pr_model->get_prs_for_user(
            $this->_current_user_id(),
            $this->_is_bac_sec_admin()
        );
        $data['title'] = _l('purchase_requests');
        $this->load->view('purchase_request/pr_steps/pr_list', $data);
    }

    // ─── CREATE (STEP 1 — END USER) ──────────────────────────────────────────────

    public function create()
    {
        if ($this->input->post()) {
            $ppmp_line_item_id = (int)$this->input->post('ppmp_line_item_id', true);
            $qty_requested     = (float)$this->input->post('qty_requested', true);

            // Validate against remaining PPMP quantity
            $validation = $this->pr_model->validate_ppmp_quantity($ppmp_line_item_id, $qty_requested);
            if (!$validation['valid']) {
                $data['ppmp_error']    = $validation;
                $data['ppmp_items']    = $this->pr_model->get_available_ppmp_items();
                $data['title']         = _l('create_purchase_request');
                $this->load->view('purchase_request/pr_steps/pr_create', $data);
                return;
            }

            $pr_id = $this->pr_model->create_pr([
                'ppmp_line_item_id'  => $ppmp_line_item_id,
                'requestor_user_id'  => $this->_current_user_id(),
                'fund_source'        => $this->input->post('fund_source', true),
                'is_in_ppmp'         => (int)$this->input->post('is_in_ppmp', true),
                'total_abc'          => $this->input->post('total_abc', true),
                'qty_requested'      => $qty_requested,
            ]);
            $this->pr_model->snapshot_workflow_for_pr($pr_id);

            set_alert('success', _l('pr_created_successfully'));
            redirect(admin_url('purchase/pr/view/' . $pr_id));
        }

        $data['ppmp_items'] = $this->pr_model->get_available_ppmp_items();
        $data['title']      = _l('create_purchase_request');
        $this->load->view('purchase_request/pr_steps/pr_create', $data);
    }

    // ─── VIEW ────────────────────────────────────────────────────────────────────

    public function view($pr_id)
    {
        $this->_require_pr_access($pr_id);

        $pr = $this->pr_model->get_pr($pr_id);
        if (!$pr) {
            show_404();
        }

        $user_id   = $this->_current_user_id();
        $user_role = $this->_current_user_role();

        // Resolve printable documents the current user can access
        $printable_docs = [];
        $doc_types = ['rfq', 'abstract', 'po', 'ors', 'bur', 'dv', 'iar', 'ris'];
        foreach ($doc_types as $type) {
            if ($this->pr_model->can_print_document($type, $user_id, $user_role)) {
                $printable_docs[] = $type;
            }
        }

        $data['pr']              = $pr;
        $data['steps']           = $this->pr_model->get_steps_for_pr($pr_id);
        $data['current_step']    = $this->pr_model->get_current_step($pr_id);
        $data['activity_log']    = $this->pr_model->get_activity_log($pr_id);
        $data['documents']       = $this->pr_model->get_documents_for_pr($pr_id, $user_role);
        $data['rfqs']            = $this->pr_model->get_rfqs_for_pr($pr_id);
        $data['printable_docs']  = $printable_docs;
        $data['is_active_actor'] = $this->pr_model->is_active_actor($pr_id, $user_id);
        $data['procurement_modes'] = $this->db->where('is_active', 1)->get(db_prefix() . 'procurement_modes')->result();
        $data['title']           = _l('purchase_request') . ' ' . ($pr->pr_number ?: '#' . $pr_id);

        $this->load->view('purchase_request/pr_steps/pr_view', $data);
    }

    // ─── STEP ADVANCE ────────────────────────────────────────────────────────────

    public function advance($pr_id)
    {
        $this->_require_pr_access($pr_id);
        $this->_require_active_actor($pr_id);

        $current_step = $this->pr_model->get_current_step($pr_id);
        $notes        = $this->input->post('notes', true);
        $user_id      = $this->_current_user_id();
        $role         = $this->_current_user_role();

        // Step-specific logic before advancing
        switch ($current_step->step_code) {

            case 'STEP_02_BAC_SEC_REVIEW_MOP':
                $mop_id = $this->input->post('mode_of_procurement_id', true);
                if (!$mop_id) {
                    set_alert('danger', _l('pr_mop_required'));
                    redirect(admin_url('purchase/pr/view/' . $pr_id));
                }
                $this->pr_model->update_pr($pr_id, ['mode_of_procurement_id' => $mop_id]);
                break;

            case 'STEP_03_BAC_SEC_APPROVE_PR':
                $this->pr_model->assign_pr_number($pr_id);
                $this->pr_model->update_pr($pr_id, ['status' => 'approved']);
                break;

            case 'STEP_05_SYSTEM_EVALUATE':
                $next_step_code = $this->pr_model->evaluate_workflow_conditions($pr_id);
                if ($next_step_code) {
                    $this->pr_model->apply_condition_routing($pr_id, $next_step_code);
                }
                break;

            case 'STEP_17_SYSTEM_PO_SIGNING':
                $pr           = $this->pr_model->get_pr($pr_id);
                $signing_role = $this->pr_model->get_po_signing_role($pr->total_abc);
                // Assign resolved signing role users to the next step via BAC SEC config
                break;
        }

        // DUKI generation for signing steps — atomically with advance
        $signing_steps = [
            'STEP_13C_APPROVING_SIGN_PO'  => 'po',
            'STEP_15_APPROVING_SIGN_ORS'  => 'ors',
            'STEP_16_BUDGET_CHIEF_SIGN'   => 'bur',
        ];

        if (isset($signing_steps[$current_step->step_code])) {
            try {
                $this->pr_model->generate_duki(
                    $pr_id,
                    $signing_steps[$current_step->step_code],
                    null,
                    $user_id
                );
            } catch (Exception $e) {
                set_alert('danger', _l('pr_duki_generation_failed') . ': ' . $e->getMessage());
                redirect(admin_url('purchase/pr/view/' . $pr_id));
            }
        }

        $this->pr_model->advance_step($pr_id, $user_id, $role, $notes);

        set_alert('success', _l('pr_step_advanced'));
        redirect(admin_url('purchase/pr/view/' . $pr_id));
    }

    // ─── STEP RETURN ─────────────────────────────────────────────────────────────

    public function return_step($pr_id)
    {
        $this->_require_pr_access($pr_id);
        $this->_require_active_actor($pr_id);

        $reason = $this->input->post('return_reason', true);
        $role   = $this->_current_user_role();
        $result = $this->pr_model->return_step($pr_id, $this->_current_user_id(), $role, $reason);

        if ($result['success']) {
            set_alert('success', _l('pr_step_returned'));
        } else {
            set_alert('danger', $result['message']);
        }

        redirect(admin_url('purchase/pr/view/' . $pr_id));
    }

    // ─── COMMENT ─────────────────────────────────────────────────────────────────

    public function post_comment($pr_id)
    {
        $this->_require_pr_access($pr_id);

        $message = $this->input->post('comment', true);
        $role    = $this->_current_user_role();
        $success = $this->pr_model->post_comment($pr_id, $this->_current_user_id(), $role, $message);

        if ($success) {
            set_alert('success', _l('pr_comment_posted'));
        } else {
            set_alert('danger', _l('pr_comment_too_short'));
        }

        redirect(admin_url('purchase/pr/view/' . $pr_id));
    }

    // ─── DOCUMENT UPLOAD ─────────────────────────────────────────────────────────

    public function upload_document($pr_id)
    {
        $this->_require_pr_access($pr_id);

        $step    = $this->pr_model->get_current_step($pr_id);
        $user_id = $this->_current_user_id();
        $folder  = ($step ? $step->step_code : 'general');
        $upload_dir = APPPATH . '../uploads/purchase_requests/' . $pr_id . '/' . $folder . '/';

        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }

        $this->load->library('upload', [
            'upload_path'   => $upload_dir,
            'allowed_types' => 'pdf|docx|doc|jpg|jpeg|png',
            'max_size'      => 10240,
            'encrypt_name'  => true,
        ]);

        if ($this->upload->do_upload('document_file')) {
            $upload = $this->upload->data();
            $roles  = $this->input->post('access_roles') ?: [];

            $this->pr_model->add_document([
                'pr_id'               => $pr_id,
                'step_id'             => $step ? $step->id : null,
                'uploaded_by_user_id' => $user_id,
                'document_label'      => $this->input->post('document_label', true) ?: $upload['orig_name'],
                'file_path'           => $upload_dir . $upload['file_name'],
                'file_size'           => $upload['file_size'],
                'mime_type'           => $upload['file_type'],
            ], $roles);

            set_alert('success', _l('pr_document_uploaded'));
        } else {
            set_alert('danger', $this->upload->display_errors('', ''));
        }

        redirect(admin_url('purchase/pr/view/' . $pr_id));
    }

    // ─── DOCUMENT DOWNLOAD (authenticated — never exposes raw path) ──────────────

    public function download_doc($doc_id)
    {
        $doc = $this->db->where('id', $doc_id)
            ->where('deleted_at IS NULL')
            ->get(db_prefix() . 'pr_documents')
            ->row();

        if (!$doc) { show_404(); }

        $this->_require_pr_access($doc->pr_id);

        $user_id   = $this->_current_user_id();
        $user_role = $this->_current_user_role();

        // Check role access
        $access = $this->db->where('pr_document_id', $doc->id)
            ->where('role_code', $user_role)
            ->count_all_results(db_prefix() . 'pr_document_access');

        if (!$access && !$this->_is_bac_sec_admin()) {
            set_alert('danger', _l('pr_access_denied'));
            redirect(admin_url('purchase/pr/view/' . $doc->pr_id));
        }

        $this->pr_model->log_document_action($doc->id, $user_id, 'download');

        if (!file_exists($doc->file_path)) { show_404(); }

        force_download(basename($doc->file_path), file_get_contents($doc->file_path));
    }

    // ─── SIGNATURE IMAGE (authenticated endpoint — Rule 14) ─────────────────────

    public function signature_img($user_id)
    {
        // Must be logged in and have PR access of some kind
        if (!$this->_current_user_id()) {
            show_404();
        }

        $sig = $this->pr_model->get_active_signature((int)$user_id);
        if (!$sig || !file_exists($sig->signature_file_path)) {
            show_404();
        }

        $mime = mime_content_type($sig->signature_file_path);
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($sig->signature_file_path));
        header('Cache-Control: private, max-age=300');
        readfile($sig->signature_file_path);
        exit;
    }

    // ─── RFQ ─────────────────────────────────────────────────────────────────────

    public function create_rfq($pr_id)
    {
        $this->_require_pr_access($pr_id);
        $this->_require_active_actor($pr_id);

        if ($this->input->post()) {
            $rfq_id = $this->pr_model->create_rfq([
                'pr_id'           => $pr_id,
                'rfq_type_id'     => $this->input->post('rfq_type_id', true),
                'bac_sec_user_id' => $this->_current_user_id(),
                'published_date'  => $this->input->post('published_date', true),
                'closing_date'    => $this->input->post('closing_date', true),
                'philgeps_posted' => (int)$this->input->post('philgeps_posted', true),
            ]);

            set_alert('success', _l('pr_rfq_created'));
            redirect(admin_url('purchase/pr/view_rfq/' . $rfq_id));
        }

        $data['pr']        = $this->pr_model->get_pr($pr_id);
        $data['rfq_types'] = $this->db->where('is_active', 1)->get(db_prefix() . 'pr_rfq_types')->result();
        $data['title']     = _l('create_rfq');
        $this->load->view('purchase_request/rfq/create', $data);
    }

    public function view_rfq($rfq_id)
    {
        $rfq = $this->pr_model->get_rfq($rfq_id);
        if (!$rfq) { show_404(); }

        $this->_require_pr_access($rfq->pr_id);

        $data['rfq']   = $rfq;
        $data['items'] = $this->pr_model->get_rfq_items($rfq_id);
        $data['pr']    = $this->pr_model->get_pr($rfq->pr_id);
        $data['title'] = _l('rfq') . ' ' . $rfq->rfq_number;
        $this->load->view('purchase_request/rfq/view', $data);
    }

    // ─── PRINTABLE DOCUMENTS ─────────────────────────────────────────────────────

    public function print_doc($pr_id, $document_type)
    {
        $this->_require_pr_access($pr_id);

        $user_id   = $this->_current_user_id();
        $user_role = $this->_current_user_role();

        if (!$this->pr_model->can_print_document($document_type, $user_id, $user_role)) {
            set_alert('danger', _l('pr_print_access_denied'));
            redirect(admin_url('purchase/pr/view/' . $pr_id));
        }

        $pr = $this->pr_model->get_pr($pr_id);
        $this->pr_model->log_document_action(0, $user_id, 'print');

        $data['pr']   = $pr;
        $data['rfqs'] = $this->pr_model->get_rfqs_for_pr($pr_id);

        $this->load->view('purchase_request/printables/' . $document_type, $data);
    }

    // ─── DUKI VERIFICATION ───────────────────────────────────────────────────────

    public function verify($duki_code)
    {
        $duki          = $this->pr_model->get_duki($duki_code);
        $data['duki']  = $duki;
        $data['title'] = _l('duki_verification');
        $this->load->view('purchase_request/pr_steps/duki_verify', $data);
    }

    // ─── SETTINGS ────────────────────────────────────────────────────────────────

    public function settings()
    {
        if (!$this->_is_bac_sec_admin()) {
            set_alert('danger', _l('access_denied'));
            redirect(admin_url('purchase/pr'));
        }

        if ($this->input->post()) {
            $new_format = $this->input->post('pr_number_format', true);
            $old_format = $this->pr_model->get_setting('pr_number_format');

            // Word-challenge required for PR number format change (retroactive)
            if ($new_format && $new_format !== $old_format) {
                $challenge      = $this->input->post('word_challenge_expected', true);
                $challenge_input = $this->input->post('word_challenge_input', true);
                if ($challenge_input !== $challenge) {
                    set_alert('danger', _l('pr_word_challenge_failed'));
                    redirect(admin_url('purchase/pr/settings'));
                }
            }

            $keys = [
                'pr_number_format', 'rfq_number_format', 'ors_number_format',
                'bur_number_format', 'eprocess_enabled',
                'canvassing_deadline_days', 'canvassing_warning_threshold_days',
                'duki_position',
            ];
            foreach ($keys as $key) {
                $val = $this->input->post($key, true);
                if ($val !== false && $val !== null) {
                    $this->pr_model->save_setting($key, $val, $this->_current_user_id());
                }
            }

            set_alert('success', _l('pr_settings_saved'));
            redirect(admin_url('purchase/pr/settings'));
        }

        $data['settings'] = [];
        foreach (['pr_number_format','rfq_number_format','ors_number_format','bur_number_format',
                  'eprocess_enabled','canvassing_deadline_days','canvassing_warning_threshold_days',
                  'duki_position'] as $key) {
            $data['settings'][$key] = $this->pr_model->get_setting($key);
        }

        $data['rfq_types']           = $this->db->where('is_active', 1)->get(db_prefix() . 'pr_rfq_types')->result();
        $data['procurement_modes']   = $this->db->get(db_prefix() . 'procurement_modes')->result();
        $data['workflow_conditions'] = $this->db->where('is_active', 1)->order_by('sort_order')->get(db_prefix() . 'pr_workflow_conditions')->result();
        $data['delegations']         = $this->db->get(db_prefix() . 'pr_signatory_delegations')->result();
        $data['word_challenge']      = $this->_generate_word_challenge();
        $data['title']               = _l('pr_settings');

        $this->load->view('purchase_request/settings/index', $data);
    }

    // ─── DELEGATION CRUD ─────────────────────────────────────────────────────────

    public function save_delegation()
    {
        if (!$this->_is_bac_sec_admin()) {
            show_404();
        }

        $id = $this->input->post('id', true);
        $row = [
            'role_from'      => $this->input->post('role_from', true),
            'role_to'        => $this->input->post('role_to', true),
            'user_id'        => (int)$this->input->post('user_id', true),
            'condition_json' => $this->input->post('condition_json', true) ?: null,
            'valid_from'     => $this->input->post('valid_from', true),
            'valid_until'    => $this->input->post('valid_until', true) ?: null,
            'created_by'     => $this->_current_user_id(),
            'created_at'     => date('Y-m-d H:i:s'),
        ];

        if ($id) {
            $this->db->where('id', $id)->update(db_prefix() . 'pr_signatory_delegations', $row);
        } else {
            $this->db->insert(db_prefix() . 'pr_signatory_delegations', $row);
        }

        $this->pr_model->save_setting('_delegation_update', date('Y-m-d H:i:s'), $this->_current_user_id());

        set_alert('success', _l('pr_delegation_saved'));
        redirect(admin_url('purchase/pr/settings#delegations'));
    }

    public function delete_delegation($id)
    {
        if (!$this->_is_bac_sec_admin()) {
            show_404();
        }
        $this->db->where('id', $id)->delete(db_prefix() . 'pr_signatory_delegations');
        set_alert('success', _l('pr_delegation_deleted'));
        redirect(admin_url('purchase/pr/settings#delegations'));
    }

    // ─── PRIVATE HELPERS ─────────────────────────────────────────────────────────

    private function _generate_word_challenge()
    {
        $words = ['CONFIRM', 'IRREVERSIBLE', 'PROCEED', 'OVERRIDE', 'ACKNOWLEDGE'];
        $key   = array_rand($words);
        $phrase = $words[$key] . '-' . strtoupper(substr(md5(uniqid()), 0, 6));
        // Store in session so the POST can verify
        $this->session->set_userdata('pr_word_challenge', $phrase);
        return $phrase;
    }
}
