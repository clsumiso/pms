<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order extends AdminController
{
    /**
     * Loads the Purchase Order module dependencies and shared helpers.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('purchase_order/Purchase_order_access_model', 'po_access_model');
        $this->load->model('purchase_order/Purchase_order_read_model', 'po_read_model');
        $this->load->model('purchase_order/Purchase_order_write_model', 'po_write_model');
        $this->load->model('purchase_order/Purchase_order_comment_model', 'po_comment_model');
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        require_once(module_dir_path('purchase_order') . 'helpers/purchase_order_helper.php');
    }

    /**
     * Shows the Purchase Order dashboard with summary cards and recent module-owned transactions.
     */
    public function index()
    {
        $this->guard_module_access();

        $data['title'] = 'PO Dashboard';
        $data['summary'] = $this->po_read_model->get_dashboard_summary();
        $this->load->view('purchase_order/dashboard', $data);
    }

    /**
     * Lists PRs currently parked at the Purchase Order Preparation workflow step.
     */
    public function pending()
    {
        $this->guard_module_access();

        $data['title'] = 'Pending PR to PO';
        $data['requests'] = $this->po_read_model->get_pending_pr_rows();
        $this->load->view('purchase_order/pending', $data);
    }

    /**
     * Lists all module-owned Purchase Order records regardless of completion state.
     */
    public function all_purchase_orders()
    {
        $this->guard_module_access();

        $data['title'] = 'All Purchase Order';
        $data['purchase_orders'] = $this->po_read_model->get_all_purchase_orders();
        $this->load->view('purchase_order/all', $data);
    }

    /**
     * Compatibility alias so /admin/purchase_order/all works even when the module route alias is not loaded.
     */
    public function all()
    {
        $this->all_purchase_orders();
    }

    /**
     * Shows the PO Monitoring dashboard for post-award and post-abstract tracking.
     */
    public function monitoring()
    {
        $this->guard_monitoring_access();

        $dashboard = $this->po_read_model->get_po_monitoring_dashboard([
            'view' => $this->input->get('view'),
            'sort' => $this->input->get('sort'),
            'search' => $this->input->get('search'),
            'per_page' => $this->input->get('per_page'),
            'page' => $this->input->get('page'),
        ]);

        $data = $dashboard;
        $data['title'] = _l('purchase_order_monitoring_title');
        $this->load->view('purchase_order/monitoring', $data);
    }

    /**
     * Opens the Purchase Order overview page with PO cards, completed approvals, and the PO-only chat thread.
     */
    public function manage($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0) {
            show_404();
        }

        $this->guard_overview_access($pr_id);
        $staff_id = (int) get_staff_user_id();

        if ($this->input->method() === 'post' && $this->input->post('po_comment_action') === 'post_comment') {
            $this->handle_manage_comment_post($pr_id, $staff_id);
            return;
        }

        if ($this->input->get('po_comments_partial')) {
            $this->render_manage_comment_thread($pr_id, $staff_id);
            return;
        }

        $data = $this->po_read_model->get_manage_context($pr_id, $staff_id);
        if (!$data) {
            show_404();
        }

        $this->po_comment_model->mark_po_comment_notifications_read($pr_id, $staff_id);
        $data['title'] = 'Purchase Order Overview';
        $data['po_comments'] = $this->po_comment_model->get_comments($pr_id);
        $data['can_encode'] = $this->can_encode_pr($pr_id);
        $data['can_post_comments'] = $this->po_comment_model->can_access_thread($pr_id, $staff_id);
        $this->load->view('purchase_order/manage', $data);
    }

    /**
     * Opens the separate PO encoding workspace for one active vendor recommendation.
     */
    public function encode($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0) {
            show_404();
        }

        $this->guard_encoding_access($pr_id);
        $vendor_id = (int) $this->input->get('vendor');
        $data = $this->po_read_model->get_encoding_context($pr_id, (int) get_staff_user_id(), $vendor_id);
        if (!$data) {
            show_404();
        }

        $data['title'] = 'PO Encoding';
        $data['procurement_modes'] = $this->db
            ->where('is_active', 1)
            ->order_by('sort_order', 'ASC')
            ->order_by('name', 'ASC')
            ->get(db_prefix() . 'procurement_modes')
            ->result_array();
        $data['certified_funds_signatories'] = $this->po_access_model->get_certified_funds_signatories();
        $this->load->view('purchase_order/encode', $data);
    }

    /**
     * Persists one vendor-scoped module-owned Purchase Order from the dedicated encoding page.
     */
    public function save_encoding($pr_id)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $pr_id = (int) $pr_id;
        $this->guard_encoding_access($pr_id);

        $vendor_id = (int) $this->input->post('vendor_id');
        $payload = [
            'quotation_id' => $this->input->post('quotation_id'),
            'po_number' => $this->input->post('po_number'),
            'po_date' => $this->input->post('po_date'),
            'mode_of_procurement' => $this->input->post('mode_of_procurement'),
            'status' => $this->input->post('status'),
            'certified_funds_staff_id' => $this->input->post('certified_funds_staff_id'),
            'remarks' => $this->input->post('remarks'),
            'items' => (array) $this->input->post('items'),
        ];

        if (empty($payload['certified_funds_staff_id'])) {
            set_alert('danger', 'Select the Certified Funds Available signatory before saving the Purchase Order.');
            redirect(admin_url('purchase_order/encode/' . $pr_id . '?vendor=' . $vendor_id));
        }

        $savedId = $this->po_write_model->save_purchase_order_encoding($pr_id, $vendor_id, $payload, (int) get_staff_user_id());
        set_alert($savedId ? 'success' : 'danger', $savedId ? 'Purchase Order encoding saved successfully.' : 'Unable to save the selected vendor encoding. Check the PO number and the selected item quantities.');
        redirect(admin_url('purchase_order/manage/' . $pr_id));
    }

    /**
     * Returns a duplicate-summary lookup for the manually entered PO number.
     */
    public function check_po_number()
    {
        $this->guard_module_access();
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $po_number = (string) $this->input->post('po_number');
        $exclude_po_id = (int) $this->input->post('exclude_po_id');
        $duplicate = $this->po_read_model->get_po_number_duplicate_summary($po_number, $exclude_po_id);

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'exists' => !empty($duplicate),
                'summary' => $duplicate,
                'message' => $duplicate ? 'This PO number is already in use.' : 'The PO number is available.',
            ]));
    }

    /**
     * Prints one module-owned Purchase Order through the purchase_order module.
     */
    public function printable($po_id)
    {
        $purchase_order = $this->po_read_model->get_purchase_order_by_id((int) $po_id);
        if (!$purchase_order) {
            show_404();
        }

        $this->guard_overview_access((int) $purchase_order->pr_id);
        $pr = $this->pr_model->get_request((int) $purchase_order->pr_id);
        if (!$pr) {
            show_404();
        }

        $data = $this->po_read_model->get_manage_context((int) $purchase_order->pr_id, (int) get_staff_user_id());
        $data['document_label'] = 'Purchase Order';
        $data['selected_po'] = $purchase_order;
        $data['signatories'] = [[
            'slot_label' => 'Certified Funds Available',
            'role_code' => 'ROLE_ACCOUNTING',
            'name' => (string) ($purchase_order->certified_funds_name ?? 'To be selected'),
            'designation' => 'Accounting Office',
            'signature_url' => '',
            'duki' => (object) ['duki_code' => ''],
        ]];
        $this->load->view('purchase_order/printables/po', $data);
    }

    /**
     * Opens the Accounting-only funds review and certification page for one selected PO.
     */
    public function funds_review($po_id)
    {
        $po_id = (int) $po_id;
        $purchase_order = $this->po_read_model->get_purchase_order_by_id($po_id);
        if (!$purchase_order) {
            show_404();
        }

        $this->guard_funds_review_access($purchase_order);
        $staff_id = (int) get_staff_user_id();

        if ($this->input->method() === 'post' && $this->input->post('funds_review_action') === 'certify') {
            if (!$this->pr_model->get_staff_signature($staff_id)) {
                set_alert('warning', 'Upload your staff signature first before certifying this Purchase Order.');
                redirect(admin_url('purchase_order/funds_review/' . $po_id));
            }
            $saved = $this->po_write_model->certify_funds_available($po_id, $staff_id, [
                'accounting_remarks' => $this->input->post('accounting_remarks'),
            ]);
            set_alert($saved ? 'success' : 'danger', $saved ? 'Funds availability certified successfully.' : 'Unable to certify funds availability for this PO.');
            redirect(admin_url('purchase_order/funds_review/' . $po_id));
        }

        if ($this->input->method() === 'post' && $this->input->post('po_comment_action') === 'post_comment') {
            $this->handle_funds_review_comment_post((int) $purchase_order->id, (int) $purchase_order->pr_id, $staff_id);
            return;
        }

        if ($this->input->get('po_comments_json')) {
            $this->render_funds_review_comment_json((int) $purchase_order->id, (int) $purchase_order->pr_id, $staff_id);
            return;
        }

        if ($this->input->get('po_comments_partial')) {
            $this->render_funds_review_comment_thread((int) $purchase_order->id, (int) $purchase_order->pr_id, $staff_id);
            return;
        }

        $data = $this->po_read_model->get_accounting_review_context($po_id, $staff_id);
        if (!$data) {
            show_404();
        }

        $this->po_comment_model->mark_po_comment_notifications_read_by_po((int) $purchase_order->id, $staff_id);
        $data['title'] = 'Accounting Funds Review';
        $data['po_comments'] = $this->po_comment_model->get_po_comments((int) $purchase_order->id);
        $data['can_post_comments'] = $this->po_comment_model->can_access_thread((int) $purchase_order->pr_id, $staff_id);
        $data['po_comment_current_user_id'] = $staff_id;
        $data['current_user_has_signature'] = (bool) $this->pr_model->get_staff_signature($staff_id);
        $data['signature_upload_url'] = admin_url('staff/edit_profile') . '#staff-signature';
        $this->load->view('purchase_order/funds_review', $data);
    }

    /**
     * Returns the PO-only chat thread partial for refresh-only updates.
     */
    public function comments($pr_id)
    {
        $pr_id = (int) $pr_id;
        $this->guard_overview_access($pr_id);

        $comments = $this->po_comment_model->get_comments($pr_id);
        $this->load->view('purchase_order/partials/comment_thread', ['po_comments' => $comments]);
    }

    /**
     * Inserts one PO-only chat comment and returns the refreshed thread markup for the page widget.
     */
    public function post_comment($pr_id)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $pr_id = (int) $pr_id;
        $staff_id = (int) get_staff_user_id();
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $commentId = $this->po_comment_model->add_comment(
            $pr_id,
            $staff_id,
            (string) $this->input->post('message')
        );

        $html = $this->load->view('purchase_order/partials/comment_thread', [
            'po_comments'                => $this->po_comment_model->get_comments($pr_id),
            'po_comment_current_user_id' => (int) $staff_id,
        ], true);

        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => (bool) $commentId,
                    'message' => $commentId ? 'Comment posted successfully.' : 'Unable to post comment.',
                    'html' => $html,
                    'csrf_name' => $this->security->get_csrf_token_name(),
                    'csrf_hash' => $this->security->get_csrf_hash(),
                ]));

            return;
        }

        set_alert($commentId ? 'success' : 'danger', $commentId ? 'Comment posted successfully.' : 'Unable to post comment.');
        redirect(admin_url('purchase_order/manage/' . $pr_id));
    }

    /**
     * Shows the admin-only settings page for Program + Office access delegation.
     */
    public function settings()
    {
        $this->guard_settings_access();

        $data['title'] = 'PO Settings';
        $data['hierarchy_programs'] = $this->pr_model->get_hierarchy_programs(true);
        $data['hierarchy_offices'] = $this->pr_model->get_hierarchy_offices(['is_active' => 1]);
        $data['hierarchy_office_program_map'] = $this->pr_model->get_hierarchy_office_program_map();
        $data['access_rules'] = $this->po_access_model->get_access_rules();
        $data['selected_rule_ids'] = $this->po_access_model->get_selected_rule_ids();
        $this->load->view('purchase_order/settings', $data);
    }

    /**
     * Saves Program + Office access rules from the module-owned settings page.
     */
    public function save_settings()
    {
        $this->guard_settings_access();

        if ($this->input->method() !== 'post') {
            show_404();
        }

        $saved = $this->po_access_model->save_access_rules(
            (array) $this->input->post('po_access_program_ids'),
            (array) $this->input->post('po_access_office_ids'),
            (int) get_staff_user_id(),
            array_map(function ($program_id, $office_id) {
                return [
                    'program_id' => (int) $program_id,
                    'office_id' => (int) $office_id,
                ];
            }, (array) $this->input->post('po_access_pair_program_ids'), (array) $this->input->post('po_access_pair_office_ids'))
        );

        set_alert($saved ? 'success' : 'danger', $saved
            ? 'Purchase Order access settings updated successfully.'
            : 'Unable to save Purchase Order access settings. Check the selected Program and Office combinations.');
        redirect(admin_url('purchase_order/settings'));
    }

    /**
     * Renders a view-only Abstract of Quotations preview with the requested digital-copy watermark.
     */
    public function abstract_preview($pr_id)
    {
        $pr_id = (int) $pr_id;
        $this->guard_overview_access($pr_id);

        $pr = $this->pr_model->get_request($pr_id);
        if (!$pr) {
            show_404();
        }

        $this->pr_model->ensure_abstract_from_rfq_recommendation($pr_id);
        $data = $this->pr_model->build_printable_document_payload($pr_id, 'abstract', (int) get_staff_user_id());
        if (!$data) {
            show_404();
        }

        $data['print_access_only'] = true;
        $data['watermark_text'] = 'DIGITAL COPY ONLY- NOT VALID FOR OFFICAL RECORD';
        $this->load->view('procurement_request/printables/abstract', $data);
    }

    /**
     * Stops non-admin users who are outside the delegated access rules from entering the module.
     */
    protected function guard_module_access()
    {
        if (!purchase_order_staff_has_access()) {
            access_denied('purchase_order');
        }
    }

    /**
     * Stops users outside the PR/PO participant set from entering the overview and chat pages.
     */
    protected function guard_overview_access($pr_id)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr) {
            show_404();
        }

        $staff_id = (int) get_staff_user_id();
        if (
            purchase_order_staff_can_view($staff_id)
            || purchase_order_staff_can_create($staff_id)
            || purchase_order_staff_can_approve($staff_id)
            || purchase_order_staff_can_access_monitoring($staff_id)
            || $this->pr_model->can_view_pr($pr, $staff_id)
        ) {
            return;
        }

        access_denied('purchase_order');
    }

    /**
     * Stops non-module users from opening the dedicated vendor encoding workspace.
     */
    protected function guard_encoding_access($pr_id)
    {
        if (!purchase_order_staff_can_create()) {
            access_denied('purchase_order');
        }
        if (!$this->can_encode_pr((int) $pr_id)) {
            access_denied('purchase_order');
        }
    }

    /**
     * Restricts the Accounting certification page to the selected Certified Funds Available signatory.
     */
    protected function guard_funds_review_access($purchase_order)
    {
        if (is_admin()) {
            return;
        }

        $staff_id = (int) get_staff_user_id();
        if (!purchase_order_staff_can_approve($staff_id) || (int) ($purchase_order->certified_funds_staff_id ?? 0) !== $staff_id) {
            access_denied('purchase_order');
        }
    }

    /**
     * Stops non-admin users from changing module access delegation rules.
     */
    protected function guard_settings_access()
    {
        if (!is_admin()) {
            access_denied('purchase_order');
        }
    }

    /**
     * Restricts PO Monitoring to BAC Office, President, Vice President, and Chief of Procurement.
     */
    protected function guard_monitoring_access()
    {
        if (!purchase_order_staff_can_access_monitoring()) {
            access_denied('purchase_order');
        }
    }

    /**
     * Returns the rendered PO discussion thread for the overview page partial refresh.
     */
    protected function render_manage_comment_thread($pr_id, $staff_id)
    {
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $this->load->view('purchase_order/partials/comment_thread', [
            'po_comments'                  => $this->po_comment_model->get_comments($pr_id),
            'po_comment_current_user_id'   => (int) $staff_id,
            'po_comment_display_mode'      => 'comment',
        ]);
    }

    /**
     * Saves one PO discussion comment from the overview page and returns the refreshed thread.
     */
    protected function handle_manage_comment_post($pr_id, $staff_id)
    {
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $commentId = $this->po_comment_model->add_comment(
            $pr_id,
            $staff_id,
            (string) $this->input->post('message')
        );

        $html = $this->load->view('purchase_order/partials/comment_thread', [
            'po_comments'                => $this->po_comment_model->get_comments($pr_id),
            'po_comment_current_user_id' => (int) $staff_id,
            'po_comment_display_mode'    => 'comment',
        ], true);

        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => (bool) $commentId,
                    'message' => $commentId ? 'Comment posted successfully.' : 'Unable to post comment.',
                    'html' => $html,
                    'csrf_name' => $this->security->get_csrf_token_name(),
                    'csrf_hash' => $this->security->get_csrf_hash(),
                ]));

            return;
        }

        set_alert($commentId ? 'success' : 'danger', $commentId ? 'Comment posted successfully.' : 'Unable to post comment.');
        redirect(admin_url('purchase_order/manage/' . $pr_id));
    }

    /**
     * Returns the rendered PO-specific discussion thread for the Accounting review page.
     */
    protected function render_funds_review_comment_thread($po_id, $pr_id, $staff_id)
    {
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $this->load->view('purchase_order/partials/comment_thread', [
            'po_comments' => $this->po_comment_model->get_po_comments($po_id),
            'po_comment_current_user_id' => (int) $staff_id,
            'po_comment_display_mode' => 'chat',
        ]);
    }

    /**
     * Returns the PO-specific discussion thread as JSON for the funds-review chat modal.
     */
    protected function render_funds_review_comment_json($po_id, $pr_id, $staff_id)
    {
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode([
                'success' => true,
                'comments' => $this->po_comment_model->get_po_comments($po_id),
            ]));
    }

    /**
     * Saves one PO-specific discussion comment from the Accounting review page and returns the refreshed thread.
     */
    protected function handle_funds_review_comment_post($po_id, $pr_id, $staff_id)
    {
        if (!$this->po_comment_model->can_access_thread($pr_id, $staff_id)) {
            access_denied('purchase_order');
        }

        $commentId = $this->po_comment_model->add_po_comment(
            $po_id,
            $staff_id,
            (string) $this->input->post('message')
        );

        $html = $this->load->view('purchase_order/partials/comment_thread', [
            'po_comments' => $this->po_comment_model->get_po_comments($po_id),
            'po_comment_current_user_id' => (int) $staff_id,
            'po_comment_display_mode' => 'chat',
        ], true);

        if ($this->input->is_ajax_request()) {
            $this->output
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'success' => (bool) $commentId,
                    'message' => $commentId ? 'Comment posted successfully.' : 'Unable to post comment.',
                    'html' => $html,
                    'csrf_name' => $this->security->get_csrf_token_name(),
                    'csrf_hash' => $this->security->get_csrf_hash(),
                ]));

            return;
        }

        set_alert($commentId ? 'success' : 'danger', $commentId ? 'Comment posted successfully.' : 'Unable to post comment.');
        redirect(admin_url('purchase_order/funds_review/' . $po_id));
    }

    /**
     * Allows encoding when the PR is in Purchase Order Preparation or already has vendor-scoped PO rows.
     */
    protected function can_encode_pr($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0) {
            return false;
        }

        if ($this->po_read_model->pr_has_purchase_orders($pr_id)) {
            return true;
        }

        $current_step = $this->pr_model->get_current_workflow_step($pr_id);

        return (string) ($current_step->step_code ?? '') === 'purchase_order';
    }
}
