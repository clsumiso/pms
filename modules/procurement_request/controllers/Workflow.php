<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Workflow extends AdminController
{
    private function write_vendor_delete_trace($message)
    {
        $path = APPPATH . 'logs/codex_delete_trace.txt';
        @file_put_contents($path, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
    }

    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->model('procurement/Procurement_model', 'procurement_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
        require_once(module_dir_path('procurement') . 'helpers/procurement_helper.php');
    }

    /**
     * Updated for the Vendor Registry workspace: shows the searchable, paginated vendor list.
     */
    public function vendors()
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $filters = $this->collect_vendor_list_filters();
        $vendor_page = $this->pr_model->get_vendors_paginated($filters);
        $data = [
            'title' => 'Vendor Registry',
            'vendor_filters' => $filters,
            'vendors' => $vendor_page['rows'],
            'pagination' => $vendor_page,
            'vendor_delete_warning' => 'Vendor deletion is disabled because historical purchase request, quotation, and product records may be affected.',
            'return_url' => $this->get_vendor_registry_return_url(),
        ];

        $this->load->view('procurement_request/workflow/vendor_index', $data);
    }

    /**
     * Created for the Vendor Registry workspace: opens the vendor creation page.
     */
    public function vendor_create()
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $data = $this->build_vendor_form_view_data(null);
        $data['title'] = 'Add Vendor';
        $this->load->view('procurement_request/workflow/vendor_form', $data);
    }

    /**
     * Created for the Vendor Registry workspace: opens the vendor edit page.
     */
    public function vendor_edit($vendor_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor = $this->pr_model->get_vendor((int) $vendor_id);
        if (!$vendor) {
            show_404();
        }

        $data = $this->build_vendor_form_view_data($vendor);
        $data['title'] = 'Edit Vendor';
        $this->load->view('procurement_request/workflow/vendor_form', $data);
    }

    /**
     * Created for the Vendor Registry workspace: shows one vendor's product and PR history.
     */
    public function vendor_products($vendor_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor = $this->pr_model->get_vendor((int) $vendor_id);
        if (!$vendor) {
            show_404();
        }

        $filters = $this->collect_paginated_filters('search');
        $product_page = $this->pr_model->get_vendor_products_paginated((int) $vendor_id, $filters);
        $product_names = array_map(function ($row) {
            return (string) ($row->product_name ?? '');
        }, $product_page['rows']);

        $data = [
            'title' => 'Vendor Products',
            'vendor' => $vendor,
            'product_filters' => $filters,
            'products' => $product_page['rows'],
            'pagination' => $product_page,
            'product_pr_references' => $this->pr_model->get_vendor_product_pr_references((int) $vendor_id, $product_names),
        ];

        $this->load->view('procurement_request/workflow/vendor_products', $data);
    }

    /**
     * Created for the Vendor Registry workspace: shows free-text document management for one vendor.
     */
    public function vendor_documents($vendor_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor_id = (int) $vendor_id;
        $vendor = $this->pr_model->get_vendor((int) $vendor_id);
        if (!$vendor) {
            show_404();
        }
        
        $filters = $this->collect_paginated_filters('search');
        $document_page = $this->pr_model->get_vendor_documents_paginated((int) $vendor_id, $filters);
        $document_id = (int) $this->input->get('document_id');
        $edit_document = $document_id > 0 ? $this->pr_model->get_vendor_document_for_vendor((int) $vendor_id, $document_id) : null;
        $document_ids = array_map(function ($row) {
            return (int) ($row->id ?? 0);
        }, $document_page['rows']);
        $document_versions_map = $this->pr_model->get_vendor_document_versions_map($document_ids);
        $document_versions_with_deleted_map = $this->pr_model->get_vendor_document_versions_map_with_deleted($document_ids);

        $data = [
            'title' => 'Manage Vendor Documents',
            'vendor' => $vendor,
            'document_filters' => $filters,
            'documents' => $document_page['rows'],
            'pagination' => $document_page,
            'document_versions_map' => $document_versions_map,
            'document_versions_with_deleted_map' => $document_versions_with_deleted_map,
            'edit_document' => $edit_document,
            'return_url' => $this->get_vendor_registry_return_url(),
        ];

        $data = array_merge($data, $this->build_vendor_registry_requirement_context());

        $this->load->view('procurement_request/workflow/vendor_documents', $data);
    }

    /**
     * Updated for the Vendor Registry workspace: keeps the legacy vendor catalog URL pointed at the vendor list.
     */
    public function vendor_catalog()
    {
        redirect(admin_url('procurement_request/workflow/vendors'));
    }

    public function save_vendor()
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        if ($this->input->method() !== 'post') {
            redirect(admin_url('procurement_request/workflow/vendors'));
        }

        $vendor_id = (int) $this->input->post('vendor_id');
        $is_update = $vendor_id > 0;
        $company_name = trim((string) $this->input->post('company_name'));
        $return_url = $this->get_vendor_registry_return_url('post');
        $next_action = trim((string) $this->input->post('next_action'));
        $mode_id = (int) $this->input->post('mode_of_procurement_id');
        $pr_id = (int) $this->input->post('pr_id');

        if ($company_name === '') {
            set_alert('danger', 'Vendor company name is required.');
            redirect(admin_url($vendor_id > 0
                ? 'procurement_request/workflow/vendor_edit/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id)
                : 'procurement_request/workflow/vendor_create' . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, $company_name, $next_action)));
        }

        $vendor_id = (int) $this->pr_model->save_vendor([
            'company_name' => $company_name,
            'contact_person' => $this->input->post('contact_person'),
            'service_channel' => $this->input->post('service_channel'),
            'email' => $this->input->post('email'),
            'contact_number' => $this->input->post('contact_number'),
            'address' => $this->input->post('address'),
            'tin' => $this->input->post('tin'),
            'vendor_type' => $this->input->post('vendor_type'),
            'is_active' => $this->input->post('is_active') ? 1 : 0,
            'contacts' => $this->collect_vendor_contacts(),
        ], $vendor_id ?: null);

        set_alert('success', $is_update ? 'Vendor updated.' : 'Vendor added.');
        if ($next_action === 'documents') {
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id)));
        }
        redirect(admin_url('procurement_request/workflow/vendor_edit/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id)));
    }

    /**
     * Updated for the Vendor Registry workspace: saves free-text vendor document metadata and uploaded version files.
     */
    public function save_vendor_document($vendor_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor_id = (int) $vendor_id;
        $return_url = $this->get_vendor_registry_return_url('post');
        $mode_id = (int) $this->input->post('mode_of_procurement_id');
        $pr_id = (int) $this->input->post('pr_id');
        $vendor = $this->pr_model->get_vendor($vendor_id);
        if (!$vendor) {
            show_404();
        }
        if ($this->input->method() !== 'post') {
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id)));
        }

        $vendor_document_id = (int) $this->input->post('document_id');
        $requirement_id = (int) $this->input->post('requirement_id');
        $document_name = trim((string) $this->input->post('document_name'));
        $has_registration_date = $this->input->post('has_registration_date') ? 1 : 0;
        $has_expiration_date = $this->input->post('has_expiration_date') ? 1 : 0;
        $registration_date = trim((string) $this->input->post('registration_date'));
        $expiration_date = trim((string) $this->input->post('expiration_date'));
        $document_remarks = trim((string) $this->input->post('remarks'));
        $requirement_meta = null;
        foreach ((array) ($this->build_vendor_registry_requirement_context()['rfq_required_vendor_documents'] ?? []) as $requirement_row) {
            if ((int) ($requirement_row['id'] ?? 0) === $requirement_id) {
                $requirement_meta = $requirement_row;
                break;
            }
        }

        if ($requirement_meta) {
            if ($document_name === '') {
                $document_name = trim((string) ($requirement_meta['requirement_text'] ?? ''));
            }
            if (!empty($requirement_meta['requires_registration_date'])) {
                $has_registration_date = 1;
            }
            if (!empty($requirement_meta['requires_expiration_date'])) {
                $has_expiration_date = 1;
            }
        }

        if ($vendor_document_id > 0 && !$this->pr_model->get_vendor_document_for_vendor($vendor_id, $vendor_document_id)) {
            set_alert('danger', 'The selected vendor document could not be found.');
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id)));
        }

        if ($document_name === '') {
            set_alert('danger', 'Document name is required.');
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, '', '', ['document_id' => $vendor_document_id > 0 ? $vendor_document_id : null])));
        }
        if ($has_registration_date && $registration_date === '') {
            set_alert('danger', 'Registration date is required for this document.');
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, '', '', ['document_id' => $vendor_document_id > 0 ? $vendor_document_id : null])));
        }
        if ($has_expiration_date && $expiration_date === '') {
            set_alert('danger', 'Expiration date is required for this document.');
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, '', '', ['document_id' => $vendor_document_id > 0 ? $vendor_document_id : null])));
        }

        try {
            $vendor_document_id = $this->pr_model->save_vendor_document([
                'vendor_id' => $vendor_id,
                'requirement_id' => $requirement_id,
                'document_name' => $document_name,
                'has_registration_date' => $has_registration_date,
                'has_expiration_date' => $has_expiration_date,
                'remarks' => $document_remarks,
                'is_active' => $this->input->post('is_active') ? 1 : 0,
                'created_by' => (int) get_staff_user_id(),
            ], $vendor_document_id ?: null);
        } catch (Throwable $e) {
            log_message('error', 'Vendor document save failed for vendor ' . $vendor_id . ': ' . $e->getMessage());
            set_alert('danger', $e->getMessage());
            redirect(admin_url('procurement_request/workflow/vendor_documents/' . $vendor_id . $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, '', '', ['document_id' => $vendor_document_id > 0 ? $vendor_document_id : null])));
        }

        if ($vendor_document_id > 0) {
            $this->pr_model->update_vendor_document_current_version($vendor_document_id, [
                'registration_date' => $registration_date,
                'expiration_date' => $expiration_date,
                'remarks' => $document_remarks,
            ]);
        }

        set_alert('success', (int) $this->input->post('document_id') <= 0
            ? 'Vendor document record created.'
            : 'Vendor document details updated.');

        // After a successful metadata save/update, return to the blank add form
        // instead of keeping the last edited document loaded.
        redirect($this->vendor_document_redirect_url($vendor_id, 0, $return_url, $pr_id, $mode_id));
    }

    /**
     * Created for the Vendor Registry workspace: uploads one file version for an existing vendor document.
     */
    public function upload_vendor_document_file($vendor_id, $vendor_document_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor_id = (int) $vendor_id;
        $vendor_document_id = (int) $vendor_document_id;
        $return_url = $this->get_vendor_registry_return_url('post');
        $mode_id = (int) $this->input->post('mode_of_procurement_id');
        $pr_id = (int) $this->input->post('pr_id');
        $vendor = $this->pr_model->get_vendor($vendor_id);
        $document = $this->pr_model->get_vendor_document_for_vendor($vendor_id, $vendor_document_id);
        if (!$vendor || !$document) {
            show_404();
        }

        if ($this->input->method() !== 'post') {
            redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id, $return_url, $pr_id, $mode_id));
        }

        $registration_date = trim((string) $this->input->post('registration_date'));
        $expiration_date = trim((string) $this->input->post('expiration_date'));
        $remarks = trim((string) $this->input->post('remarks'));

        if (!empty($document->has_registration_date) && $registration_date === '') {
            set_alert('danger', 'Registration date is required for this document.');
            redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id, $return_url, $pr_id, $mode_id));
        }

        if (!empty($document->has_expiration_date) && $expiration_date === '') {
            set_alert('danger', 'Expiration date is required for this document.');
            redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id, $return_url, $pr_id, $mode_id));
        }

        if (empty($_FILES['vendor_document_file']['name'])) {
            set_alert('danger', 'Choose one file to upload.');
            redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id, $return_url, $pr_id, $mode_id));
        }

        try {
            $this->store_vendor_document_upload($vendor_id, $document, $registration_date, $expiration_date, $remarks);
            set_alert('success', 'Vendor document file uploaded as a new version.');
        } catch (Throwable $e) {
            log_message('error', 'Vendor document upload failed for vendor ' . $vendor_id . ': ' . $e->getMessage());
            set_alert('danger', $e->getMessage());
        }

        redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id, $return_url, $pr_id, $mode_id));
    }

    private function vendor_document_redirect_url($vendor_id, $vendor_document_id = 0, $return_url = '', $pr_id = 0, $mode_id = 0)
    {
        $url = admin_url('procurement_request/workflow/vendor_documents/' . (int) $vendor_id);
        $url .= $this->build_vendor_registry_query_suffix($return_url, $pr_id, $mode_id, '', '', [
            'document_id' => (int) $vendor_document_id > 0 ? (int) $vendor_document_id : null,
        ]);

        return $url;
    }

    private function store_vendor_document_upload($vendor_id, $document, $registration_date, $expiration_date, $remarks)
    {
        $upload_dir = FCPATH . 'uploads/procurement_request/vendor_documents/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        $original_name = trim((string) ($_FILES['vendor_document_file']['name'] ?? ''));
        $error = (int) ($_FILES['vendor_document_file']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($original_name === '' || $error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('The selected file could not be uploaded.');
        }

        $extension = pathinfo($original_name, PATHINFO_EXTENSION);
        $existing_versions = $this->pr_model->get_vendor_document_versions((int) ($document->id ?? 0));
        $next_version = empty($existing_versions) ? 1 : ((int) ($existing_versions[0]->version_no ?? 0) + 1);
        $base_name = $this->build_vendor_document_file_base_name($vendor_id, $document, $next_version);
        $display_name = $base_name . ($extension ? '.' . strtolower($extension) : '');
        $stored_name = $base_name . '_' . time() . ($extension ? '.' . strtolower($extension) : '');
        $target = $upload_dir . $stored_name;
        $tmp_name = (string) ($_FILES['vendor_document_file']['tmp_name'] ?? '');

        if ($tmp_name === '' || !@move_uploaded_file($tmp_name, $target)) {
            throw new RuntimeException('The file could not be moved to the uploads folder.');
        }

        $this->pr_model->append_vendor_document_versions((int) ($document->id ?? 0), [[
            'file_name' => $display_name,
            'stored_name' => $stored_name,
            'file_path' => 'uploads/procurement_request/vendor_documents/' . $stored_name,
            'mime_type' => trim((string) ($_FILES['vendor_document_file']['type'] ?? '')),
            'registration_date' => $registration_date,
            'expiration_date' => $expiration_date,
            'remarks' => $remarks !== '' ? $remarks : trim((string) ($document->remarks ?? '')),
            'uploaded_by' => (int) get_staff_user_id(),
        ]]);
    }

    private function build_vendor_document_file_base_name($vendor_id, $document, $version_no)
    {
        $vendor = $this->pr_model->get_vendor((int) $vendor_id);
        $company_name = trim((string) ($vendor->company_name ?? 'vendor'));
        $document_name = trim((string) ($document->document_name ?? 'document'));

        $segments = [
            $this->sanitize_vendor_document_filename_segment($company_name),
            $this->sanitize_vendor_document_filename_segment($document_name),
            'version' . max(1, (int) $version_no),
        ];

        return implode('_', array_filter($segments, function ($segment) {
            return $segment !== '';
        }));
    }

    private function sanitize_vendor_document_filename_segment($value)
    {
        $value = strtolower(trim((string) $value));
        $value = preg_replace('/[^a-z0-9]+/', '_', $value);
        $value = trim((string) $value, '_');

        return $value !== '' ? $value : 'document';
    }

    /**
     * Updated for the Vendor Registry workspace: deletes one logical vendor document record.
     */
    public function delete_vendor_document($vendor_id, $vendor_document_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor_id = (int) $vendor_id;
        $vendor_document_id = (int) $vendor_document_id;
        $this->write_vendor_delete_trace('Controller delete_vendor_document entered. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id . ', method=' . strtoupper((string) $this->input->method()) . ', staff_id=' . (int) get_staff_user_id());
        log_message('error', 'TRACE vendor document delete request received. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id . ', staff_id=' . (int) get_staff_user_id());

        if (!$this->pr_model->get_vendor_document_for_vendor($vendor_id, $vendor_document_id)) {
            $this->write_vendor_delete_trace('Controller delete_vendor_document document lookup failed. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id);
            log_message('error', 'Vendor document delete aborted: document not found for vendor. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id);
            show_404();
        }

        $delete_result = $this->pr_model->soft_delete_vendor_document($vendor_document_id, (int) get_staff_user_id());
        $this->write_vendor_delete_trace('Controller delete_vendor_document model returned ' . ($delete_result ? 'true' : 'false') . '. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id);
        log_message('error', 'TRACE vendor document delete model result. vendor_id=' . $vendor_id . ', vendor_document_id=' . $vendor_document_id . ', result=' . ($delete_result ? 'true' : 'false'));

        if (!$delete_result) {
            set_alert('danger', 'Vendor document could not be deleted.');
            redirect($this->vendor_document_redirect_url($vendor_id));
        }

        set_alert('success', 'Vendor document deleted.');
        redirect($this->vendor_document_redirect_url($vendor_id));
    }

    public function delete_vendor_document_version($vendor_id, $vendor_document_id, $version_id)
    {
        $this->assert_module_access();
        $this->assert_vendor_registry_access();

        $vendor_id = (int) $vendor_id;
        $vendor_document_id = (int) $vendor_document_id;
        $version_id = (int) $version_id;

        if (!$this->pr_model->get_vendor_document_for_vendor($vendor_id, $vendor_document_id)) {
            show_404();
        }

        if (!$this->pr_model->soft_delete_vendor_document_version($vendor_document_id, $version_id, (int) get_staff_user_id())) {
            set_alert('danger', 'The selected vendor document version could not be deleted.');
            redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id));
        }

        set_alert('success', 'Vendor document version deleted.');
        redirect($this->vendor_document_redirect_url($vendor_id, $vendor_document_id));
    }

    public function delete_vendor_document_post($vendor_id, $vendor_document_id)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $this->delete_vendor_document($vendor_id, $vendor_document_id);
    }

    public function delete_vendor_document_version_post($vendor_id, $vendor_document_id, $version_id)
    {
        if ($this->input->method() !== 'post') {
            show_404();
        }

        $this->delete_vendor_document_version($vendor_id, $vendor_document_id, $version_id);
    }

    /**
     * Created for the Vendor Registry workspace: prepares shared form data for create/edit vendor pages.
     */
    protected function build_vendor_form_view_data($vendor = null)
    {
        $return_url = $this->get_vendor_registry_return_url();
        $context = $this->build_vendor_registry_requirement_context();
        $contacts = $vendor ? $this->pr_model->get_vendor_contacts((int) ($vendor->id ?? 0)) : [];
        if (empty($contacts)) {
            $contacts = [(object) [
                'contact_name' => $vendor ? ($vendor->contact_person ?? '') : '',
                'position_title' => '',
                'email' => $vendor ? ($vendor->primary_contact_email ?? $vendor->email ?? '') : '',
                'contact_number' => $vendor ? ($vendor->primary_contact_number ?? $vendor->contact_number ?? '') : '',
                'notes' => '',
                'is_primary' => 1,
                'is_active' => 1,
            ]];
        }

        $participation_filters = $vendor && !empty($vendor->id)
            ? $this->collect_paginated_filters('participation_search', 'participation_')
            : ['search' => '', 'page' => 1, 'per_page' => 10, 'sort_by' => 'pr_number', 'sort_order' => 'desc'];
        $participation_page = $vendor && !empty($vendor->id)
            ? $this->pr_model->get_vendor_participation_table((int) $vendor->id, $participation_filters)
            : ['rows' => [], 'page' => 1, 'per_page' => 10, 'total' => 0, 'total_pages' => 1, 'sort_by' => 'pr_number', 'sort_order' => 'desc'];

        return [
            'vendor' => $vendor,
            'vendor_contacts' => $contacts,
            'vendor_form_action' => admin_url('procurement_request/workflow/vendors/save'),
            'participation_filters' => $participation_filters,
            'participation_pagination' => $participation_page,
            'vendor_participation_rows' => $participation_page['rows'],
            'return_url' => $return_url,
            'prefill_company_name' => $vendor ? '' : trim((string) $this->input->get('prefill_company_name')),
            'next_action' => trim((string) $this->input->get('next_action')),
            'pr_id' => (int) ($context['originating_pr_id'] ?? 0),
            'mode_of_procurement_id' => (int) ($context['procurement_mode_id'] ?? 0),
            'procurement_mode_label' => (string) ($context['procurement_mode_label'] ?? ''),
            'rfq_required_vendor_documents' => (array) ($context['rfq_required_vendor_documents'] ?? []),
            'rfq_requirement_filter_mode' => (string) ($context['rfq_requirement_filter_mode'] ?? 'none'),
        ];
    }

    /**
     * Created for the Vendor Registry workspace: collects vendor list filters and paging state from query string.
     */
    protected function collect_vendor_list_filters()
    {
        return [
            'search' => trim((string) $this->input->get('search')),
            'vendor_type' => trim((string) $this->input->get('vendor_type')),
            'is_active' => $this->input->get('is_active', true),
            'page' => max(1, (int) $this->input->get('page')),
            'per_page' => max(1, (int) ($this->input->get('per_page') ?: 15)),
            'sort_by' => trim((string) $this->input->get('sort_by')),
            'sort_order' => trim((string) $this->input->get('sort_order')),
        ];
    }

    /**
     * Created for the Vendor Registry workspace: collects shared search and pagination query-string fields.
     */
    protected function collect_paginated_filters($search_field = 'search', $prefix = '')
    {
        return [
            'search' => trim((string) $this->input->get($search_field)),
            'page' => max(1, (int) $this->input->get($prefix . 'page')),
            'per_page' => max(1, (int) ($this->input->get($prefix . 'per_page') ?: 15)),
            'sort_by' => trim((string) $this->input->get($prefix . 'sort_by')),
            'sort_order' => trim((string) $this->input->get($prefix . 'sort_order')),
        ];
    }

    public function rfq($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'RFQ Workspace', ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening']);
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'rfq', get_staff_user_id());
        $this->load->view('procurement_request/workflow/rfq', $data);
    }

    public function my_twg_reviews()
    {
        $staff_id = (int) get_staff_user_id();
        $this->assert_twg_review_queue_access($staff_id);
        $this->pr_model->mark_process_queue_opened($staff_id, 'twg_review');
        $data['title'] = _l('pr_queue_title_rfq_review');
        $data['reviews'] = $this->pr_model->get_twg_review_requests_for_staff($staff_id);

        $this->load->view('procurement_request/workflow/twg_reviews', $data);
    }

    public function iar_actions()
    {
        $this->render_document_action_queue('iar', _l('pr_queue_title_iar_review'), _l('pr_queue_subtitle_iar_review'));
    }

    public function ris_actions()
    {
        $this->render_document_action_queue('ris', _l('pr_queue_title_ris_review'), _l('pr_queue_subtitle_ris_review'));
    }

    public function dv_actions()
    {
        $this->render_document_action_queue('dv', _l('pr_queue_title_dv_review'), _l('pr_queue_subtitle_dv_review'));
    }

    public function ors_actions()
    {
        $this->render_document_action_queue('ors', _l('pr_queue_title_ors_review'), _l('pr_queue_subtitle_ors_review'));
    }

    public function bur_actions()
    {
        $this->render_document_action_queue('bur', _l('pr_queue_title_bur_review'), _l('pr_queue_subtitle_bur_review'));
    }

    public function twg_review($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'TWG Review Workspace', ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening'], true);
        $this->assert_twg_review_access($data['pr'], false);

        $rfq = $data['rfq'];
        $rfq_id = (int) ($rfq->id ?? 0);
        $staff_id = (int) get_staff_user_id();
        $assignment = $rfq_id > 0 ? $this->pr_model->get_rfq_twg_assignment($rfq_id, $staff_id) : null;
        $review_rows = $rfq_id > 0 ? $this->pr_model->get_rfq_twg_item_reviews($rfq_id) : [];
        $attachments = $rfq_id > 0 ? $this->pr_model->get_rfq_twg_item_attachments($rfq_id) : [];

        $review_map = [];
        foreach ($review_rows as $review_row) {
            $review_map[(int) ($review_row->pr_item_id ?? 0)] = $review_row;
        }
        $attachment_map = [];
        foreach ($attachments as $attachment) {
            $pr_item_id = (int) ($attachment->pr_item_id ?? 0);
            if (!isset($attachment_map[$pr_item_id])) {
                $attachment_map[$pr_item_id] = [];
            }
            $attachment_map[$pr_item_id][] = $attachment;
        }

        $data['twg_assignment'] = $assignment;
        $data['twg_assignments'] = $rfq_id > 0 ? $this->pr_model->get_rfq_twg_assignments($rfq_id) : [];
        $data['twg_review_map'] = $review_map;
        $data['twg_attachment_map'] = $attachment_map;
        $data['twg_general_attachments'] = $rfq_id > 0 ? $this->pr_model->get_rfq_attachments($rfq_id, 'twg_general') : [];
        $data['twg_comments'] = array_values(array_filter($this->pr_model->get_activity_log((int) $data['pr']->id), function ($entry) {
            return (string) ($entry->entry_type ?? '') === 'comment'
                && strpos((string) ($entry->message ?? ''), '[RFQ/TWG]') === 0;
        }));
        $data['twg_can_accept'] = $rfq_id > 0
            && (string) ($rfq->twg_request_status ?? 'not_requested') === 'requested'
            && (!empty($assignment) || (!empty($rfq->twg_reopened_to_group) && $this->pr_model->is_staff_eligible_twg_for_pr($staff_id, $data['pr'])))
            && empty($rfq->twg_accepted_by);
        $data['twg_can_edit'] = $rfq_id > 0
            && (int) ($rfq->twg_accepted_by ?? 0) === $staff_id
            && empty($rfq->twg_review_locked)
            && in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['accepted', 'completed'], true);
        $data['twg_review_owner'] = null;
        if (!empty($rfq->twg_accepted_by)) {
            $data['twg_review_owner'] = $this->db->select('staffid, firstname, lastname, email')
                ->from(db_prefix() . 'staff')
                ->where('staffid', (int) $rfq->twg_accepted_by)
                ->get()
                ->row();
        }

        $this->load->view('procurement_request/workflow/twg_review', $data);
    }

    public function save_twg_review($pr_id)
    {
        $this->assert_module_access();
        $pr = $this->load_pr_or_404($pr_id);
        $this->assert_twg_review_access($pr, true);

        $rfq = $this->pr_model->get_rfq_by_pr((int) $pr->id);
        if (!$rfq) {
            set_alert('danger', 'RFQ record not found for this Purchase Request.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id));
        }

        $staff_id = (int) get_staff_user_id();
        $action = trim((string) $this->input->post('twg_action'));
        $assignment = $this->pr_model->get_rfq_twg_assignment((int) $rfq->id, $staff_id);
        $eligible_reopened_twg = !empty($rfq->twg_reopened_to_group)
            && empty($rfq->twg_accepted_by)
            && $this->pr_model->is_staff_eligible_twg_for_pr($staff_id, $pr);
        if (!$assignment && !$eligible_reopened_twg) {
            access_denied('procurement_request');
        }

        if ($action === 'accept_review') {
            if (!empty($rfq->twg_accepted_by) && (int) $rfq->twg_accepted_by !== $staff_id) {
                set_alert('danger', 'Another TWG member already accepted this review request.');
                redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
            }

            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => $rfq->status,
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'accepted',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => $staff_id,
                'twg_accepted_at' => date('Y-m-d H:i:s'),
                'twg_reopened_to_group' => 0,
                'twg_review_locked' => !empty($rfq->twg_review_locked) ? 1 : 0,
                'twg_review_locked_at' => $rfq->twg_review_locked_at ?? null,
                'twg_review_locked_by' => $rfq->twg_review_locked_by ?? null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->update_rfq_twg_assignment_status((int) $rfq->id, $staff_id, 'accepted', ['accepted_at' => date('Y-m-d H:i:s')]);
            $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, 'twg', 'system', 'TWG review request accepted.');
            set_alert('success', 'You have accepted the TWG review request.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }

        if ($action === 'release_assignment') {
            if ((int) ($rfq->twg_accepted_by ?? 0) !== $staff_id) {
                set_alert('danger', 'Only the TWG reviewer who accepted this request can release the assignment.');
                redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
            }

            $existing_assignments = $this->pr_model->get_rfq_twg_assignments((int) $rfq->id);
            $all_twg_ids = [];
            foreach ($existing_assignments as $assignment_row) {
                $this->pr_model->update_rfq_twg_assignment_status((int) $rfq->id, (int) ($assignment_row->staff_id ?? 0), 'requested', ['accepted_at' => null]);
                $all_twg_ids[] = (int) ($assignment_row->staff_id ?? 0);
            }
            foreach ($this->pr_model->get_twg_staff_options($pr) as $twg_staff) {
                $all_twg_ids[] = (int) ($twg_staff['staffid'] ?? 0);
            }
            $all_twg_ids = array_values(array_unique(array_filter($all_twg_ids)));

            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => $rfq->status,
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'requested',
                'twg_requested_at' => $rfq->twg_requested_at ?? date('Y-m-d H:i:s'),
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => null,
                'twg_accepted_at' => null,
                'twg_reopened_to_group' => 1,
                'twg_review_locked' => 0,
                'twg_review_locked_at' => null,
                'twg_review_locked_by' => null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
            ], $this->build_existing_rfq_recipients_payload($rfq));

            $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, 'twg', 'system', 'TWG assignment released and reopened to the TWG group.');

            $release_notice_ids = [];
            if (!empty($rfq->twg_requested_by) && (int) $rfq->twg_requested_by !== $staff_id) {
                $release_notice_ids[] = (int) $rfq->twg_requested_by;
            }
            if (!empty($pr->staff_id) && (int) $pr->staff_id !== $staff_id) {
                $release_notice_ids[] = (int) $pr->staff_id;
            }
            $release_notice_ids = array_values(array_unique(array_filter($release_notice_ids)));

            $release_link = $this->admin_notification_link('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review');
            foreach ($release_notice_ids as $notify_id) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $notify_id,
                    'fromuserid' => $staff_id,
                    'link' => $release_link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        'Warning: TWG review assignment was released by the accepted TWG reviewer.',
                    ]),
                ]);
            }

            $reopen_link = $this->admin_notification_link('procurement_request/workflow/twg_review/' . (int) $pr->id . '?twg_reopened=' . date('YmdHis'));
            foreach ($all_twg_ids as $notify_id) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $notify_id,
                    'fromuserid' => $staff_id,
                    'link' => $reopen_link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        'Warning: TWG review is open again and urgently requesting a TWG reviewer.',
                    ]),
                ]);
            }

            if ((!empty($release_notice_ids) || !empty($all_twg_ids)) && function_exists('pusher_trigger_notification')) {
                pusher_trigger_notification(array_values(array_unique(array_merge($release_notice_ids, $all_twg_ids))));
            }

            set_alert('success', 'Your TWG assignment has been released and the review is open again to the TWG group.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }

        if ($action === 'add_comment') {
            $comment = trim((string) $this->input->post('twg_comment'));
            if (mb_strlen($comment) < 5) {
                set_alert('danger', 'Enter a more detailed coordination comment before posting.');
                redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
            }

            $this->pr_model->add_comment((int) $pr->id, $staff_id, '[RFQ/TWG] ' . $comment);
            $this->notify_rfq_handlers($pr, $rfq, $staff_id, 'New RFQ/TWG coordination comment posted.', 'procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review');
            set_alert('success', 'Coordination comment posted.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }

        if ($action === 'return_to_buyers') {
            $rfq_processor_label = $this->pr_model->get_rfq_processing_role_label($pr);
            if ((int) ($rfq->twg_accepted_by ?? 0) !== $staff_id) {
                set_alert('danger', 'Only the accepted TWG reviewer can return this RFQ to the ' . $rfq_processor_label . ' for changes.');
                redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
            }

            $return_comment = trim((string) $this->input->post('twg_comment'));

            foreach ($this->pr_model->get_rfq_twg_assignments((int) $rfq->id) as $assignment_row) {
                $this->pr_model->update_rfq_twg_assignment_status((int) $rfq->id, (int) ($assignment_row->staff_id ?? 0), 'requested', ['accepted_at' => null]);
            }

            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => 'received',
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'returned_for_changes',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => null,
                'twg_accepted_at' => null,
                'twg_reopened_to_group' => 0,
                'twg_review_locked' => 0,
                'twg_review_locked_at' => null,
                'twg_review_locked_by' => null,
                'quotation_locked' => 0,
                'quotation_locked_at' => null,
                'quotation_locked_by' => null,
            ], $this->build_existing_rfq_recipients_payload($rfq));

            $return_message = $return_comment !== ''
                ? 'Returned to ' . $rfq_processor_label . ' for changes: ' . $return_comment
                : 'Returned to ' . $rfq_processor_label . ' for changes.';
            $this->pr_model->add_comment((int) $pr->id, $staff_id, '[RFQ/TWG] ' . $return_message);
            $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, 'twg', 'system', 'TWG returned the RFQ to the ' . $rfq_processor_label . ' and unlocked the supplier quotation records for changes.');
            $this->notify_rfq_handlers($pr, $rfq, $staff_id, 'Warning: TWG returned the RFQ to the ' . $rfq_processor_label . ' for quotation changes.', 'procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review');
            set_alert('success', 'RFQ returned to the ' . $rfq_processor_label . ' for quotation changes.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }

        if ((int) ($rfq->twg_accepted_by ?? 0) !== $staff_id || !empty($rfq->twg_review_locked)) {
            set_alert('danger', 'Only the TWG member who accepted this request can submit the review.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }

        $recommended_ids = (array) $this->input->post('twg_recommended_quotation_item_id');
        $remarks_map = (array) $this->input->post('twg_recommendation_remarks');
        $reviews = [];
        foreach ((array) $this->input->post('twg_pr_item_id') as $pr_item_id) {
            $pr_item_id = (int) $pr_item_id;
            if ($pr_item_id <= 0) {
                continue;
            }
            $reviews[] = [
                'pr_item_id' => $pr_item_id,
                'recommended_quotation_item_id' => (int) ($recommended_ids[$pr_item_id] ?? 0),
                'recommendation_remarks' => trim((string) ($remarks_map[$pr_item_id] ?? '')),
            ];
        }

        $this->pr_model->save_rfq_twg_item_reviews((int) $rfq->id, $staff_id, $reviews);
        $this->handle_twg_review_uploads((int) $rfq->id);

        $this->pr_model->save_rfq((int) $pr->id, [
            'rfq_number' => $rfq->rfq_number,
            'rfq_date' => $rfq->rfq_date,
            'method_code' => $rfq->method_code,
            'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
            'served_required' => (int) $rfq->served_required,
            'quoted_required' => (int) $rfq->quoted_required,
            'status' => $rfq->status,
            'remarks' => $rfq->remarks,
            'signatory_preset_id' => $rfq->signatory_preset_id,
            'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
            'header_locked_at' => $rfq->header_locked_at ?? null,
            'header_locked_by' => $rfq->header_locked_by ?? null,
            'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
            'philgeps_reference' => $rfq->philgeps_reference ?? '',
            'twg_request_status' => 'completed',
            'twg_requested_at' => $rfq->twg_requested_at ?? null,
            'twg_requested_by' => $rfq->twg_requested_by ?? null,
            'twg_accepted_by' => $staff_id,
            'twg_accepted_at' => $rfq->twg_accepted_at ?? date('Y-m-d H:i:s'),
            'twg_reopened_to_group' => 0,
            'twg_review_locked' => !empty($rfq->twg_review_locked) ? 1 : 0,
            'twg_review_locked_at' => $rfq->twg_review_locked_at ?? null,
            'twg_review_locked_by' => $rfq->twg_review_locked_by ?? null,
            'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
            'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
            'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
        ], $this->build_existing_rfq_recipients_payload($rfq));
        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, $staff_id);
        $this->pr_model->update_rfq_twg_assignment_status((int) $rfq->id, $staff_id, 'completed');
        $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, 'twg', 'system', 'TWG review submitted and completed.');

        $notify_ids = [];
        if (!empty($rfq->twg_requested_by) && (int) $rfq->twg_requested_by !== $staff_id) {
            $notify_ids[] = (int) $rfq->twg_requested_by;
        }
        if (!empty($pr->staff_id) && (int) $pr->staff_id !== $staff_id) {
            $notify_ids[] = (int) $pr->staff_id;
        }
        $notify_ids = array_values(array_unique(array_filter($notify_ids)));
        foreach ($notify_ids as $notify_id) {
            if (function_exists('add_notification')) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $notify_id,
                    'fromuserid' => $staff_id,
                    'link' => $this->admin_notification_link('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'),
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        'TWG review has been completed.',
                    ]),
                ]);
            }
        }
        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($notify_ids);
        }

        $this->notify_rfq_handlers(
            $pr,
            $rfq,
            $staff_id,
            'TWG review has been submitted and is ready for Buyers Clerk finalization.',
            'procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'
        );

        set_alert('success', 'TWG review submitted successfully.');
        redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
    }

    public function save_rfq($pr_id)
    {
        $this->assert_module_access();
        $pr = $this->load_pr_or_404($pr_id);
        $staff_id = (int) get_staff_user_id();
        $action = trim((string) $this->input->post('rfq_action'));
        $tab = trim((string) $this->input->post('rfq_tab'));
        $rfq = $this->pr_model->get_rfq_by_pr((int) $pr->id);
        $rfq_permission_profile = $this->pr_model->get_staff_rfq_permission_profile($staff_id, $pr);
        $rfq_tabs_permission = (array) ($rfq_permission_profile['tabs'] ?? []);
        $rfq_actions_permission = (array) ($rfq_permission_profile['actions'] ?? []);
        $bac_acknowledgement_actions = ['acknowledge_bac_quotation', 'revoke_bac_quotation_acknowledgement'];
        $historical_rfq_quotation_actions = ['toggle_canvass_manual_on', 'toggle_canvass_manual_off', 'save_quotations', 'request_twg_review'];
        $historical_rfq_review_actions = ['add_review_comment', 'finalize_twg_review', 'retract_twg_review', 'unlock_quotations_for_changes'];
        $historical_rfq_buyer_review_actions = ['add_buyer_review_comment', 'finalize_buyer_recommendation'];
        $is_historical_rfq_write = ($tab === 'quotations' && in_array($action, $historical_rfq_quotation_actions, true))
            || ($tab === 'review' && in_array($action, $historical_rfq_review_actions, true))
            || ($tab === 'buyer_review' && in_array($action, $historical_rfq_buyer_review_actions, true));
        $is_bac_acknowledgement_write = $tab === 'signature' && in_array($action, $bac_acknowledgement_actions, true);
        $tab_action_map = [
            'draft' => ['save_draft' => 'save_draft', 'enable_header_edit' => 'save_draft'],
            'served' => [
                'save_served_tab' => 'process_to_vendors',
                'complete_served_tab' => 'save_served_status',
                'toggle_philgeps_manual_on' => 'save_served_status',
                'toggle_philgeps_manual_off' => 'save_served_status',
                'link_vendor_requirement_document' => 'process_to_vendors',
                'unlink_vendor_requirement_document' => 'process_to_vendors',
            ],
            'quotations' => ['save_quotations' => 'save_quotations', 'request_twg_review' => 'request_twg_review', 'toggle_canvass_manual_on' => 'save_quotations', 'toggle_canvass_manual_off' => 'save_quotations'],
            'review' => ['add_review_comment' => 'finalize_comparison_review', 'finalize_twg_review' => 'finalize_comparison_review', 'retract_twg_review' => 'finalize_comparison_review'],
            'buyer_review' => ['add_buyer_review_comment' => 'finalize_buyer_recommendation', 'finalize_buyer_recommendation' => 'finalize_buyer_recommendation'],
            'philgeps' => ['save_philgeps' => 'save_served_status', 'complete_philgeps' => 'save_served_status'],
            'signature' => ['acknowledge_bac_quotation' => 'bac_acknowledge_vendor', 'revoke_bac_quotation_acknowledgement' => 'bac_acknowledge_vendor'],
        ];
        $required_action_key = $tab_action_map[$tab][$action] ?? '';
        $tab_permission_for_write = (array) ($rfq_tabs_permission[$tab] ?? []);
        $has_rfq_permission_write = $tab !== ''
            && (($tab_permission_for_write['visibility_mode'] ?? 'visible') === 'visible')
            && !empty($tab_permission_for_write['can_view'])
            && !empty($tab_permission_for_write['can_act'])
            && ($required_action_key === '' || !empty($rfq_actions_permission[$required_action_key]));
        if ($tab === 'chief_review') {
            set_alert('danger', 'Chief of Procurement Review is no longer part of the RFQ workflow.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'));
        }
        if (
            !$is_bac_acknowledgement_write
            && !$has_rfq_permission_write
            && (!$is_historical_rfq_write || !$this->pr_model->can_staff_access_rfq_workspace($pr, $staff_id))
        ) {
            $this->assert_workflow_page_access($pr, ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening'], true);
        } elseif ($is_bac_acknowledgement_write && !$this->is_bac_user()) {
            access_denied('procurement_request');
        }

        $rfq_processor_label = $this->pr_model->get_rfq_processing_role_label($pr);
        $requires_philgeps = $this->pr_model->rfq_requires_philgeps($pr);
        $existing_twg_assignments = !empty($rfq->id) ? $this->pr_model->get_rfq_twg_assignments((int) $rfq->id) : [];
        $existing_recipient_count = $rfq ? count($this->build_existing_rfq_recipients_payload($rfq)) : 0;
        $existing_quotation_count = count($this->build_existing_workspace_quotations((int) $pr->id));
        $has_twg_assignments = !empty($existing_twg_assignments);
        $rfq_validation = $this->pr_model->get_document_validation_state((int) $pr->id, 'rfq');
        $rfq_status = (string) ($rfq->status ?? '');
        $philgeps_manual_complete = !empty($rfq->philgeps_manual_complete);
        $canvass_manual_complete = !empty($rfq->canvass_manual_complete);
        $draft_completed = !empty($rfq->header_locked) || (!empty($rfq) && in_array($rfq_status, ['updating_rfq', 'served', 'received', 'twg_review_requested', 'completed'], true));
        $served_completed = !empty($rfq) && in_array($rfq_status, ['served', 'received', 'twg_review_requested', 'completed'], true) && (int) ($rfq->served_required ?? 0) > 0;
        $quotation_phase_ready = (
            !empty($rfq)
            && in_array($rfq_status, ['updating_rfq', 'served', 'received', 'twg_review_requested', 'completed'], true)
            && (int) ($rfq->served_required ?? 0) > 0
            && (!$requires_philgeps || $philgeps_manual_complete)
        ) || $existing_quotation_count > 0;
        $quotation_completed = !empty($rfq) && (
            $existing_quotation_count > 0
            || in_array($rfq_status, ['received', 'twg_review_requested', 'completed'], true)
            || !empty($rfq->quotation_locked)
            || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true)
        );
        $buyer_review_completed = !empty($rfq->buyer_review_locked) && (string) ($rfq->evaluation_source ?? '') === 'buyers_clerk';
        $twg_review_completed = !empty($rfq->twg_review_locked) && (string) ($rfq->evaluation_source ?? '') === 'twg';
        $review_completed = !empty($rfq_validation['review_complete']);
        $review_accessible = !empty($rfq) && (
            in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed', 'returned_for_changes'], true)
            || $buyer_review_completed
        );
        $buyer_review_accessible = !empty($rfq) && !$has_twg_assignments && $quotation_completed && (float) ($pr->abc_amount ?? 0) < 200000;
        $signature_accessible = !empty($rfq) && !empty($rfq_validation['signing_ready']);
        if (!empty($tab) && isset($rfq_tabs_permission[$tab])) {
            $tab_permission = (array) $rfq_tabs_permission[$tab];
            $can_view_tab = (($tab_permission['visibility_mode'] ?? 'visible') === 'visible') && !empty($tab_permission['can_view']);
            $can_act_tab = (($tab_permission['visibility_mode'] ?? 'visible') === 'visible') && !empty($tab_permission['can_act']);
            if (!$can_view_tab || (!$can_act_tab && !$is_bac_acknowledgement_write)) {
                access_denied('procurement_request');
            }
        }
        if ($required_action_key !== '' && empty($rfq_actions_permission[$required_action_key]) && !$is_bac_acknowledgement_write) {
            access_denied('procurement_request');
        }

        if ($tab === 'served' && !$draft_completed && $existing_recipient_count <= 0) {
            set_alert('danger', 'Complete the Draft Status tab first before accessing RFQ Served Status.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-draft'));
        }
        if ($tab === 'quotations' && !$quotation_phase_ready && !$quotation_completed) {
            set_alert('danger', $requires_philgeps && !$philgeps_manual_complete
                ? 'Mark PhilGEPS Posting as completed first before proceeding to supplier quotations.'
                : 'Complete RFQ Served Status first before encoding supplier quotations.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
        }
        if ($tab === 'philgeps' && (!$requires_philgeps || (!$review_completed && empty($rfq->is_posted_to_philgeps)))) {
            set_alert('danger', 'PhilGEPS Record is not yet accessible for this RFQ.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id));
        }
        if ($tab === 'review' && !$review_accessible) {
            set_alert('danger', 'TWG Review Preview is not yet accessible for this RFQ.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'buyer_review' && (!$buyer_review_accessible || $has_twg_assignments)) {
            set_alert('danger', $rfq_processor_label . ' Recommendation is available only when no TWG reviewer was selected for this RFQ.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'));
        }
        if ($tab === 'signature' && !$signature_accessible) {
            set_alert('danger', 'Finalize the RFQ evaluation result first before opening Abstract of Quotation Review and Approval.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . ($has_twg_assignments ? '#tab-rfq-review' : '#tab-rfq-buyer-review')));
        }
        if ($tab === 'served' && $rfq && in_array($action, ['toggle_philgeps_manual_on', 'toggle_philgeps_manual_off'], true)) {
            if (!$requires_philgeps) {
                set_alert('warning', 'PhilGEPS posting is not required for this PR.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
            }

            $manual_on = $action === 'toggle_philgeps_manual_on';
            $now = date('Y-m-d H:i:s');
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => $rfq->status,
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => $rfq->twg_request_status ?? 'not_requested',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => $rfq->twg_accepted_by ?? null,
                'twg_accepted_at' => $rfq->twg_accepted_at ?? null,
                'twg_reopened_to_group' => !empty($rfq->twg_reopened_to_group) ? 1 : 0,
                'twg_review_locked' => !empty($rfq->twg_review_locked) ? 1 : 0,
                'twg_review_locked_at' => $rfq->twg_review_locked_at ?? null,
                'twg_review_locked_by' => $rfq->twg_review_locked_by ?? null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
                'evaluation_source' => $rfq->evaluation_source ?? '',
                'buyer_review_locked' => !empty($rfq->buyer_review_locked) ? 1 : 0,
                'buyer_review_locked_at' => $rfq->buyer_review_locked_at ?? null,
                'buyer_review_locked_by' => $rfq->buyer_review_locked_by ?? null,
                'signing_ready_at' => $rfq->signing_ready_at ?? null,
                'signing_ready_by' => $rfq->signing_ready_by ?? null,
                'signature_started_at' => $rfq->signature_started_at ?? null,
                'signature_started_by' => $rfq->signature_started_by ?? null,
                'philgeps_manual_complete' => $manual_on ? 1 : 0,
                'philgeps_manual_completed_at' => $manual_on ? $now : null,
                'philgeps_manual_completed_by' => $manual_on ? (int) get_staff_user_id() : null,
                'philgeps_manual_reopened' => $manual_on ? 0 : 1,
                'philgeps_manual_reopened_at' => $manual_on ? null : $now,
                'philgeps_manual_reopened_by' => $manual_on ? null : (int) get_staff_user_id(),
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());
            $this->pr_model->add_activity_log((int) $pr->id, null, (int) get_staff_user_id(), $this->pr_model->get_primary_pr_role_code((int) get_staff_user_id(), (int) $pr->id), 'system', $manual_on ? 'PhilGEPS posting manually marked complete from RFQ Served Status.' : 'PhilGEPS posting manually reopened from RFQ Served Status.');
            set_alert('success', $manual_on ? 'PhilGEPS Posting marked complete.' : 'PhilGEPS Posting reopened.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
        }
        if ($tab === 'served' && in_array($action, ['link_vendor_requirement_document', 'unlink_vendor_requirement_document', 'save_vendor_requirement_documents_bulk'], true)) {
            $vendor_id = (int) $this->input->post('rfq_requirement_vendor_id');
            $vendor_document_id = (int) $this->input->post('rfq_requirement_vendor_document_id');
            $requirement_id = (int) $this->input->post('rfq_requirement_id');
            $bulk_vendor_id = (int) $this->input->post('rfq_requirement_bulk_vendor_id');
            $bulk_json = trim((string) $this->input->post('rfq_requirement_bulk_json'));
            if ($action === 'save_vendor_requirement_documents_bulk') {
                $vendor_id = $bulk_vendor_id;
            }
            if ($vendor_id <= 0 || $requirement_id <= 0) {
                if ($action === 'save_vendor_requirement_documents_bulk') {
                    $decoded = json_decode($bulk_json, true);
                    if ($vendor_id <= 0 || !is_array($decoded)) {
                        set_alert('danger', 'Select a saved vendor and documentary requirement first.');
                        redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
                    }

                    $saved_count = 0;
                    foreach ($decoded as $bulk_row) {
                        $bulk_requirement_id = (int) ($bulk_row['requirement_id'] ?? 0);
                        $bulk_document_id = (int) ($bulk_row['vendor_document_id'] ?? 0);
                        if ($bulk_requirement_id <= 0) {
                            continue;
                        }

                        if ($bulk_document_id > 0) {
                            if ($this->pr_model->map_vendor_document_to_requirement($vendor_id, $bulk_document_id, $bulk_requirement_id)) {
                                $saved_count++;
                            }
                        } else {
                            $this->pr_model->unlink_vendor_requirement_document($vendor_id, $bulk_requirement_id);
                        }
                    }

                    set_alert('success', $saved_count > 0
                        ? 'Mapped vendor documentary requirements were updated.'
                        : 'Requirement mappings were checked and updated.');
                    redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
                }

                set_alert('danger', 'Select a saved vendor and documentary requirement first.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
            }

            if ($action === 'link_vendor_requirement_document') {
                if ($vendor_document_id <= 0) {
                    set_alert('danger', 'Select the vendor document to link.');
                    redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
                }

                $linked = $this->pr_model->map_vendor_document_to_requirement($vendor_id, $vendor_document_id, $requirement_id);
                set_alert($linked ? 'success' : 'danger', $linked ? 'Vendor document linked to the RFQ documentary requirement.' : 'Unable to link the selected vendor document.');
            } else {
                $unlinked = $this->pr_model->unlink_vendor_requirement_document($vendor_id, $requirement_id);
                set_alert($unlinked ? 'success' : 'danger', $unlinked ? 'Vendor document unlinked from the RFQ documentary requirement.' : 'Unable to unlink the mapped vendor document.');
            }

            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
        }
        if ($tab === 'quotations' && $rfq && in_array($action, ['toggle_canvass_manual_on', 'toggle_canvass_manual_off'], true)) {
            if ($action === 'toggle_canvass_manual_on' && !$quotation_completed) {
                set_alert('danger', 'Save the supplier quotations first before marking the Buyers Clerk canvass as completed.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
            }

            $manual_on = $action === 'toggle_canvass_manual_on';
            $now = date('Y-m-d H:i:s');
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => $rfq->status,
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => $rfq->twg_request_status ?? 'not_requested',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => $rfq->twg_accepted_by ?? null,
                'twg_accepted_at' => $rfq->twg_accepted_at ?? null,
                'twg_reopened_to_group' => !empty($rfq->twg_reopened_to_group) ? 1 : 0,
                'twg_review_locked' => !empty($rfq->twg_review_locked) ? 1 : 0,
                'twg_review_locked_at' => $rfq->twg_review_locked_at ?? null,
                'twg_review_locked_by' => $rfq->twg_review_locked_by ?? null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
                'evaluation_source' => $rfq->evaluation_source ?? '',
                'buyer_review_locked' => !empty($rfq->buyer_review_locked) ? 1 : 0,
                'buyer_review_locked_at' => $rfq->buyer_review_locked_at ?? null,
                'buyer_review_locked_by' => $rfq->buyer_review_locked_by ?? null,
                'signing_ready_at' => $rfq->signing_ready_at ?? null,
                'signing_ready_by' => $rfq->signing_ready_by ?? null,
                'signature_started_at' => $rfq->signature_started_at ?? null,
                'signature_started_by' => $rfq->signature_started_by ?? null,
                'canvass_manual_complete' => $manual_on ? 1 : 0,
                'canvass_manual_completed_at' => $manual_on ? $now : null,
                'canvass_manual_completed_by' => $manual_on ? (int) get_staff_user_id() : null,
                'canvass_manual_reopened' => $manual_on ? 0 : 1,
                'canvass_manual_reopened_at' => $manual_on ? null : $now,
                'canvass_manual_reopened_by' => $manual_on ? null : (int) get_staff_user_id(),
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());
            $this->pr_model->add_activity_log((int) $pr->id, null, (int) get_staff_user_id(), $this->pr_model->get_primary_pr_role_code((int) get_staff_user_id(), (int) $pr->id), 'system', $manual_on ? $rfq_processor_label . ' canvass manually marked complete.' : $rfq_processor_label . ' canvass reopened after completion.');
            set_alert('success', $manual_on ? ($rfq_processor_label . ' canvass marked complete.') : ($rfq_processor_label . ' canvass reopened. The PR progress card will now show the altered warning state.'));
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'review' && $action === 'add_review_comment' && $rfq) {
            $comment = trim((string) $this->input->post('review_comment'));
            if (mb_strlen($comment) < 5) {
                set_alert('danger', 'Enter a more detailed comment before posting to the RFQ/TWG review thread.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'));
            }

            $this->pr_model->add_comment((int) $pr->id, (int) get_staff_user_id(), '[RFQ/TWG] ' . $comment);
            $this->notify_rfq_handlers($pr, $rfq, (int) get_staff_user_id(), 'New RFQ/TWG coordination comment posted.', 'procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review');
            set_alert('success', 'Review comment posted.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'));
        }
        if ($tab === 'signature' && $rfq && in_array($action, $bac_acknowledgement_actions, true)) {
            if (!$this->is_bac_user()) {
                access_denied('procurement_request');
            }

            $quotation_id = (int) $this->input->post('quotation_id');
            $quotation = $quotation_id > 0 ? $this->pr_model->get_quotation($quotation_id) : null;
            if (!$quotation || (int) ($quotation->rfq_id ?? 0) !== (int) ($rfq->id ?? 0)) {
                set_alert('danger', 'The selected vendor quotation could not be found for this RFQ.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-signature'));
            }

            $is_acknowledged = $action === 'acknowledge_bac_quotation';
            $result = $this->pr_model->set_bac_quotation_acknowledgement($quotation_id, $is_acknowledged, (int) get_staff_user_id());
            if (!$result) {
                set_alert('danger', 'BAC acknowledgement could not be updated for the selected vendor quotation.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-signature'));
            }

            $company_name = trim((string) ($quotation->company_name ?? 'Vendor'));
            $activity_message = $is_acknowledged
                ? 'BAC acknowledged vendor quotation: ' . $company_name . '.'
                : 'BAC revoked vendor quotation acknowledgement: ' . $company_name . '.';
            $this->pr_model->add_activity_log((int) $pr->id, null, (int) get_staff_user_id(), $this->pr_model->get_primary_pr_role_code((int) get_staff_user_id(), (int) $pr->id), 'system', $activity_message);

            set_alert('success', $is_acknowledged
                ? ('BAC acknowledged the quotation for ' . $company_name . '.')
                : ('BAC acknowledgement was revoked for ' . $company_name . '.'));
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-signature'));
        }
        if ($tab === 'review' && $action === 'finalize_twg_review' && $rfq && !$this->has_resolvable_rfq_recommendation_groups((int) ($rfq->id ?? 0), (int) $pr->id)) {
            set_alert('danger', 'Technical Working Group finalization is blocked because no resolvable recommended vendor grouping is available yet. Confirm that the Technical Working Group recommendation still points to saved quotation items before finalizing.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-review'));
        }
        if ($tab === 'review' && $action === 'unlock_quotations_for_changes' && $rfq) {
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => 'received',
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'returned_for_changes',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => null,
                'twg_accepted_at' => null,
                'twg_reopened_to_group' => 0,
                'twg_review_locked' => 0,
                'twg_review_locked_at' => null,
                'twg_review_locked_by' => null,
                'quotation_locked' => 0,
                'quotation_locked_at' => null,
                'quotation_locked_by' => null,
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->add_activity_log((int) $pr->id, null, get_staff_user_id(), $this->pr_model->get_primary_pr_role_code(get_staff_user_id(), (int) $pr->id), 'system', $rfq_processor_label . ' manually reopened supplier quotations for changes because TWG review could not proceed.');
            set_alert('success', 'Supplier quotations unlocked. You can update the quotation records again.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'review' && $action === 'retract_twg_review' && $rfq) {
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => 'received',
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'returned_for_changes',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => null,
                'twg_accepted_at' => null,
                'twg_reopened_to_group' => 0,
                'twg_review_locked' => 0,
                'twg_review_locked_at' => null,
                'twg_review_locked_by' => null,
                'quotation_locked' => 0,
                'quotation_locked_at' => null,
                'quotation_locked_by' => null,
                'evaluation_source' => '',
                'buyer_review_locked' => 0,
                'buyer_review_locked_at' => null,
                'buyer_review_locked_by' => null,
                'signing_ready_at' => null,
                'signing_ready_by' => null,
                'signature_started_at' => null,
                'signature_started_by' => null,
                'philgeps_manual_complete' => !empty($rfq->philgeps_manual_complete) ? 1 : 0,
                'philgeps_manual_completed_at' => $rfq->philgeps_manual_completed_at ?? null,
                'philgeps_manual_completed_by' => $rfq->philgeps_manual_completed_by ?? null,
                'philgeps_manual_reopened' => !empty($rfq->philgeps_manual_reopened) ? 1 : 0,
                'philgeps_manual_reopened_at' => $rfq->philgeps_manual_reopened_at ?? null,
                'philgeps_manual_reopened_by' => $rfq->philgeps_manual_reopened_by ?? null,
                'canvass_manual_complete' => !empty($rfq->canvass_manual_complete) ? 1 : 0,
                'canvass_manual_completed_at' => $rfq->canvass_manual_completed_at ?? null,
                'canvass_manual_completed_by' => $rfq->canvass_manual_completed_by ?? null,
                'canvass_manual_reopened' => !empty($rfq->canvass_manual_reopened) ? 1 : 0,
                'canvass_manual_reopened_at' => $rfq->canvass_manual_reopened_at ?? null,
                'canvass_manual_reopened_by' => $rfq->canvass_manual_reopened_by ?? null,
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, (int) get_staff_user_id());
            $this->pr_model->add_comment((int) $pr->id, (int) get_staff_user_id(), '[RFQ/TWG] Finalized Technical Working Group review was retracted by the RFQ handler. Supplier quotations are open again and a fresh Technical Working Group request is required.');
            $this->pr_model->add_activity_log((int) $pr->id, null, (int) get_staff_user_id(), $this->pr_model->get_primary_pr_role_code((int) get_staff_user_id(), (int) $pr->id), 'system', 'Finalized Technical Working Group review retracted. Supplier quotations reopened and RFQ returned for changes.');
            set_alert('success', 'Technical Working Group review retracted. Supplier quotations are open again and you may request Technical Working Group review after saving the updated quotations.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'buyer_review' && $rfq) {
            $buyer_review_effectively_locked = (string) ($rfq->evaluation_source ?? '') === 'buyers_clerk'
                && !empty($rfq->buyer_review_locked)
                && $this->has_resolvable_rfq_recommendation_groups((int) ($rfq->id ?? 0), (int) $pr->id);
            if ($buyer_review_effectively_locked) {
                set_alert('warning', $rfq_processor_label . ' recommendation is already finalized and can no longer be changed.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-buyer-review'));
            }

            if ($action === 'add_buyer_review_comment') {
                $comment = trim((string) $this->input->post('review_comment'));
                if (mb_strlen($comment) < 5) {
                    set_alert('danger', 'Enter a more detailed comment before posting to the RFQ recommendation thread.');
                    redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-buyer-review'));
                }

                $this->pr_model->add_comment((int) $pr->id, (int) get_staff_user_id(), '[RFQ/TWG] ' . $comment);
                set_alert('success', 'Recommendation comment posted.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-buyer-review'));
            }

            $recommended_ids = (array) $this->input->post('twg_recommended_quotation_item_id');
            $remarks_map = (array) $this->input->post('twg_recommendation_remarks');
            $reviews = [];
            foreach ((array) $this->input->post('twg_pr_item_id') as $pr_item_id) {
                $pr_item_id = (int) $pr_item_id;
                if ($pr_item_id <= 0) {
                    continue;
                }
                $reviews[] = [
                    'pr_item_id' => $pr_item_id,
                    'recommended_quotation_item_id' => (int) ($recommended_ids[$pr_item_id] ?? 0),
                    'recommendation_remarks' => trim((string) ($remarks_map[$pr_item_id] ?? '')),
                ];
            }

            $this->pr_model->save_rfq_twg_item_reviews((int) $rfq->id, (int) get_staff_user_id(), $reviews);
            $this->handle_twg_review_uploads((int) $rfq->id);
            if (!$this->has_resolvable_rfq_recommendation_groups((int) ($rfq->id ?? 0), (int) $pr->id)) {
                set_alert('danger', $rfq_processor_label . ' finalization is blocked because no resolvable recommended vendor grouping is available yet. Select the recommended offer for each requested item before finalizing.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-buyer-review'));
            }
            $now = date('Y-m-d H:i:s');
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => 'received',
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => !empty($rfq->header_locked) ? 1 : 0,
                'header_locked_at' => $rfq->header_locked_at ?? null,
                'header_locked_by' => $rfq->header_locked_by ?? null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => 'not_requested',
                'twg_requested_at' => null,
                'twg_requested_by' => null,
                'twg_accepted_by' => null,
                'twg_accepted_at' => null,
                'twg_reopened_to_group' => 0,
                'twg_review_locked' => 0,
                'twg_review_locked_at' => null,
                'twg_review_locked_by' => null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
                'evaluation_source' => 'buyers_clerk',
                'buyer_review_locked' => 1,
                'buyer_review_locked_at' => $now,
                'buyer_review_locked_by' => (int) get_staff_user_id(),
                'signing_ready_at' => $now,
                'signing_ready_by' => (int) get_staff_user_id(),
                'signature_started_at' => $rfq->signature_started_at ?? null,
                'signature_started_by' => $rfq->signature_started_by ?? null,
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, (int) get_staff_user_id());

            $this->pr_model->add_activity_log((int) $pr->id, null, (int) get_staff_user_id(), $this->pr_model->get_primary_pr_role_code((int) get_staff_user_id(), (int) $pr->id), 'system', $rfq_processor_label . ' recommendation completed and RFQ moved to Signature and Printing.');
            if (!empty($pr->staff_id) && (int) $pr->staff_id !== (int) get_staff_user_id() && function_exists('add_notification')) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => (int) $pr->staff_id,
                    'fromuserid' => (int) get_staff_user_id(),
                    'link' => $this->admin_notification_link('procurement_request/purchase_request/rfq_signature/' . (int) $pr->id),
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        'Abstract of Quotations is ready for your review and signature.',
                    ]),
                ]);
                if (function_exists('pusher_trigger_notification')) {
                    pusher_trigger_notification([(int) $pr->staff_id]);
                }
            }

            set_alert('success', $rfq_processor_label . ' recommendation finalized. The RFQ is now ready for Signature and Printing.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-signature'));
        }

        if ($action === 'enable_header_edit' && $rfq) {
            $this->pr_model->save_rfq((int) $pr->id, [
                'rfq_number' => $rfq->rfq_number,
                'rfq_date' => $rfq->rfq_date,
                'method_code' => $rfq->method_code,
                'mode_of_procurement_id' => $rfq->mode_of_procurement_id,
                'served_required' => (int) $rfq->served_required,
                'quoted_required' => (int) $rfq->quoted_required,
                'status' => $rfq->status,
                'remarks' => $rfq->remarks,
                'signatory_preset_id' => $rfq->signatory_preset_id,
                'header_locked' => 0,
                'header_locked_at' => null,
                'header_locked_by' => null,
                'is_posted_to_philgeps' => !empty($rfq->is_posted_to_philgeps) ? 1 : 0,
                'philgeps_reference' => $rfq->philgeps_reference ?? '',
                'twg_request_status' => $rfq->twg_request_status ?? 'not_requested',
                'twg_requested_at' => $rfq->twg_requested_at ?? null,
                'twg_requested_by' => $rfq->twg_requested_by ?? null,
                'twg_accepted_by' => $rfq->twg_accepted_by ?? null,
                'twg_accepted_at' => $rfq->twg_accepted_at ?? null,
                'twg_reopened_to_group' => !empty($rfq->twg_reopened_to_group) ? 1 : 0,
                'twg_review_locked' => !empty($rfq->twg_review_locked) ? 1 : 0,
                'twg_review_locked_at' => $rfq->twg_review_locked_at ?? null,
                'twg_review_locked_by' => $rfq->twg_review_locked_by ?? null,
                'quotation_locked' => !empty($rfq->quotation_locked) ? 1 : 0,
                'quotation_locked_at' => $rfq->quotation_locked_at ?? null,
                'quotation_locked_by' => $rfq->quotation_locked_by ?? null,
            ], $this->build_existing_rfq_recipients_payload($rfq));
            $this->pr_model->add_activity_log((int) $pr->id, null, get_staff_user_id(), $this->pr_model->get_primary_pr_role_code(get_staff_user_id()), 'system', 'RFQ draft header unlocked for editing.');
            set_alert('success', 'RFQ header is now editable.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-draft'));
        }

        $quotation_locked = !empty($rfq->quotation_locked)
            && in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true);
        $quotations = $this->collect_rfq_workspace_quotations();
        if ($tab === 'quotations' && in_array($action, ['save_quotations', 'request_twg_review'], true)) {
            if (empty($quotations)) {
                set_alert('danger', 'Add at least one vendor quotation before saving or submitting this RFQ.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
            }

            foreach ($quotations as $quotation_row) {
                if ((int) ($quotation_row['vendor_id'] ?? 0) <= 0) {
                    set_alert('danger', 'Every vendor quotation must be assigned to a vendor before saving or submitting this RFQ.');
                    redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
                }
            }
        }
        if ($tab === 'served') {
            $quotations = [];
        } elseif ($tab !== 'quotations') {
            $quotations = [];
        }
        $twg_staff_ids = array_map('intval', (array) $this->input->post('twg_staff_ids'));
        $rfq_recipients = $this->collect_rfq_recipients();
        if ($tab !== 'served' && empty($rfq_recipients) && $rfq) {
            $rfq_recipients = $this->build_existing_rfq_recipients_payload($rfq);
        }
        $selected_vendor_ids = array_values(array_filter(array_map(function ($recipient) {
            return !empty($recipient['selected']) ? (int) ($recipient['vendor_id'] ?? 0) : 0;
        }, $rfq_recipients)));
        if (count($selected_vendor_ids) !== count(array_unique($selected_vendor_ids))) {
            set_alert('danger', 'The same vendor cannot be selected more than once in RFQ Served Status.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-served'));
        }
        $served_count = count(array_filter($rfq_recipients, function ($recipient) {
            return !empty($recipient['selected']);
        }));
        $quoted_required = (int) $this->input->post('quoted_required');
        if ($quoted_required <= 0) {
            $quoted_required = $this->pr_model->get_rfq_quoted_required_suggestion($pr);
        }

        if ($tab === 'quotations' && $action === 'request_twg_review' && empty($twg_staff_ids)) {
            set_alert('danger', 'Select at least one TWG user in the Draft Status tab before requesting TWG review.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'quotations' && in_array($action, ['save_quotations', 'request_twg_review'], true)) {
            $abc_amount = (float) ($pr->abc_amount ?? 0);
            if ($abc_amount >= 200000 && empty($twg_staff_ids)) {
                if (!empty($pr->staff_id) && (int) $pr->staff_id !== $staff_id && function_exists('add_notification')) {
                    add_notification([
                        'description' => 'pr_notification_stage_attention',
                        'touserid' => (int) $pr->staff_id,
                        'fromuserid' => $staff_id,
                        'link' => $this->admin_notification_link('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-draft'),
                        'additional_data' => serialize([
                            trim((string) ($pr->pr_number ?? 'PR')),
                            'TWG selection is required before vendor quotation encoding can proceed.',
                        ]),
                    ]);
                    if (function_exists('pusher_trigger_notification')) {
                        pusher_trigger_notification([(int) $pr->staff_id]);
                    }
                }
                set_alert('danger', 'ABC of 200,000 and above requires a TWG selection before vendor quotations can proceed.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-draft'));
            }
            if ($abc_amount < 200000 && !empty($twg_staff_ids) && !$this->input->post('confirm_low_abc_twg')) {
                set_alert('warning', 'TWG is optional when ABC is below 200,000. Confirm the action first if you still want to proceed with TWG.');
                redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
            }
        }
        if ($tab === 'quotations' && $quotation_locked && $action !== 'request_twg_review') {
            set_alert('warning', 'Supplier quotations are locked. They can only be edited again if TWG returns the RFQ to the ' . $rfq_processor_label . ' for changes.');
            redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-quotations'));
        }
        if ($tab === 'quotations' && $quotation_locked && $rfq) {
            $quotations = $this->build_existing_workspace_quotations((int) $pr->id);
        }

        $rfq_status = 'draft';
        $header_locked = !empty($rfq->header_locked) ? 1 : 0;
        $header_locked_at = !empty($rfq->header_locked_at) ? $rfq->header_locked_at : null;
        $header_locked_by = !empty($rfq->header_locked_by) ? (int) $rfq->header_locked_by : null;
        if ($tab === 'served') {
            $rfq_status = $action === 'complete_served_tab' ? 'served' : 'updating_rfq';
            $header_locked = 1;
        } elseif ($tab === 'quotations') {
            $rfq_status = !empty($twg_staff_ids) && $action === 'request_twg_review' ? 'twg_review_requested' : 'received';
            $header_locked = 1;
        } elseif ($tab === 'review') {
            $rfq_status = !empty($rfq->status) ? (string) $rfq->status : 'received';
            $header_locked = 1;
        } elseif ($tab === 'signature') {
            $rfq_status = !empty($rfq->status) ? (string) $rfq->status : 'received';
            $header_locked = 1;
        } elseif ($tab === 'philgeps') {
            $rfq_status = !empty($rfq->status) ? (string) $rfq->status : 'received';
            $header_locked = 1;
        } elseif ($tab === 'draft') {
            $rfq_status = 'draft';
            $header_locked = $action === 'save_draft' ? 1 : 0;
            if ($header_locked) {
                $header_locked_at = date('Y-m-d H:i:s');
                $header_locked_by = (int) get_staff_user_id();
            } else {
                $header_locked_at = null;
                $header_locked_by = null;
            }
        } elseif ($rfq) {
            $rfq_status = (string) ($rfq->status ?? 'draft');
        }

        $is_posted_to_philgeps = $requires_philgeps && ($tab === 'philgeps'
            ? ($action === 'complete_philgeps' || $this->input->post('is_posted_to_philgeps'))
            : !empty($rfq->is_posted_to_philgeps));
        $philgeps_reference = $tab === 'philgeps'
            ? trim((string) $this->input->post('philgeps_reference'))
            : trim((string) ($rfq->philgeps_reference ?? ''));
        $philgeps_posting_deadline = $tab === 'philgeps'
            ? trim((string) $this->input->post('philgeps_posting_deadline'))
            : trim((string) ($rfq->philgeps_posting_deadline ?? ''));

        $should_sync_twg_assignments = ($tab === 'draft' && $action === 'save_draft')
            || ($tab === 'quotations' && $action === 'request_twg_review');
        $should_notify_twg_assignments = ($tab === 'quotations' && $action === 'request_twg_review');
        $result = $this->pr_model->save_rfq_workspace((int) $pr->id, [
            'method_code' => $this->resolve_method_code($pr),
            'mode_of_procurement_id' => (int) (($pr->final_mode_of_procurement_id ?? 0) ?: ($pr->mode_of_procurement_id ?? 0) ?: 0),
            'department_id' => (int) ($pr->department_id ?? 0),
            'rfq_number' => $this->input->post('rfq_number'),
            'rfq_date' => $this->input->post('rfq_date'),
            'served_required' => $served_count,
            'quoted_required' => $quoted_required,
            'status' => $rfq_status,
            'remarks' => $this->input->post('remarks'),
            'signatory_preset_id' => $this->input->post('signatory_preset_id'),
            'header_locked' => $header_locked,
            'header_locked_at' => $header_locked ? $header_locked_at : null,
            'header_locked_by' => $header_locked ? $header_locked_by : null,
            'is_posted_to_philgeps' => $is_posted_to_philgeps ? 1 : 0,
            'philgeps_reference' => $philgeps_reference,
            'philgeps_posting_deadline' => $philgeps_posting_deadline !== '' ? $philgeps_posting_deadline : null,
            'twg_request_status' => ($tab === 'quotations' && $action === 'request_twg_review')
                ? 'requested'
                : ($rfq->twg_request_status ?? 'not_requested'),
            'twg_requested_at' => ($tab === 'quotations' && $action === 'request_twg_review')
                ? date('Y-m-d H:i:s')
                : ($rfq->twg_requested_at ?? null),
            'twg_requested_by' => ($tab === 'quotations' && $action === 'request_twg_review')
                ? (int) get_staff_user_id()
                : ($rfq->twg_requested_by ?? null),
            'twg_accepted_by' => $rfq->twg_accepted_by ?? null,
            'twg_accepted_at' => $rfq->twg_accepted_at ?? null,
            'twg_reopened_to_group' => ($tab === 'quotations' && $action === 'request_twg_review') ? 0 : (!empty($rfq->twg_reopened_to_group) ? 1 : 0),
            'twg_review_locked' => ($tab === 'review' && $action === 'finalize_twg_review') ? 1 : (!empty($rfq->twg_review_locked) ? 1 : 0),
            'twg_review_locked_at' => ($tab === 'review' && $action === 'finalize_twg_review') ? date('Y-m-d H:i:s') : ($rfq->twg_review_locked_at ?? null),
            'twg_review_locked_by' => ($tab === 'review' && $action === 'finalize_twg_review') ? (int) get_staff_user_id() : ($rfq->twg_review_locked_by ?? null),
            'quotation_locked' => ($tab === 'quotations' && $action === 'request_twg_review') ? 1 : $quotation_locked,
            'quotation_locked_at' => ($tab === 'quotations' && $action === 'request_twg_review') ? date('Y-m-d H:i:s') : ($quotation_locked ? ($rfq->quotation_locked_at ?? null) : null),
            'quotation_locked_by' => ($tab === 'quotations' && $action === 'request_twg_review') ? (int) get_staff_user_id() : ($quotation_locked ? ($rfq->quotation_locked_by ?? null) : null),
            'chief_review_status' => '',
            'chief_reviewed_at' => null,
            'chief_reviewed_by' => null,
            'chief_review_remarks' => '',
            'evaluation_source' => ($tab === 'review' && $action === 'finalize_twg_review')
                ? 'twg'
                : ($rfq->evaluation_source ?? ''),
            'buyer_review_locked' => !empty($rfq->buyer_review_locked) ? 1 : 0,
            'buyer_review_locked_at' => $rfq->buyer_review_locked_at ?? null,
            'buyer_review_locked_by' => $rfq->buyer_review_locked_by ?? null,
            'signing_ready_at' => ($tab === 'review' && $action === 'finalize_twg_review')
                ? date('Y-m-d H:i:s')
                : ($rfq->signing_ready_at ?? null),
            'signing_ready_by' => ($tab === 'review' && $action === 'finalize_twg_review')
                ? (int) get_staff_user_id()
                : ($rfq->signing_ready_by ?? null),
            'signature_started_at' => $rfq->signature_started_at ?? null,
            'signature_started_by' => $rfq->signature_started_by ?? null,
            'philgeps_manual_complete' => !empty($rfq->philgeps_manual_complete) ? 1 : 0,
            'philgeps_manual_completed_at' => $rfq->philgeps_manual_completed_at ?? null,
            'philgeps_manual_completed_by' => $rfq->philgeps_manual_completed_by ?? null,
            'philgeps_manual_reopened' => !empty($rfq->philgeps_manual_reopened) ? 1 : 0,
            'philgeps_manual_reopened_at' => $rfq->philgeps_manual_reopened_at ?? null,
            'philgeps_manual_reopened_by' => $rfq->philgeps_manual_reopened_by ?? null,
            'canvass_manual_complete' => !empty($rfq->canvass_manual_complete) ? 1 : 0,
            'canvass_manual_completed_at' => $rfq->canvass_manual_completed_at ?? null,
            'canvass_manual_completed_by' => $rfq->canvass_manual_completed_by ?? null,
            'canvass_manual_reopened' => !empty($rfq->canvass_manual_reopened) ? 1 : 0,
            'canvass_manual_reopened_at' => $rfq->canvass_manual_reopened_at ?? null,
            'canvass_manual_reopened_by' => $rfq->canvass_manual_reopened_by ?? null,
        ], $quotations, $twg_staff_ids, (int) get_staff_user_id(), $rfq_recipients, $should_notify_twg_assignments, $should_sync_twg_assignments);

        if (!($tab === 'quotations' && $quotation_locked)) {
            $this->handle_workspace_quotation_uploads($result['quotation_ids'] ?? []);
        }
        if ($tab === 'philgeps' && !empty($result['rfq_id'])) {
            $this->handle_rfq_attachment_uploads((int) $result['rfq_id'], 'philgeps');
        }
        if ($tab === 'draft' && $action === 'save_draft') {
            $current_step = $this->pr_model->get_current_workflow_step((int) $pr->id);
            if (!empty($current_step) && (string) ($current_step->step_code ?? '') === 'rfq_creation') {
                $this->pr_model->document_bridge_mark_step_as_completed((int) $pr->id, 'rfq_creation', (int) get_staff_user_id(), 'record_sync', 'RFQ draft completed.');
                $this->pr_model->document_bridge_activate_next_pending_step((int) $pr->id, 'assigned', (int) get_staff_user_id());
            }
        } elseif ($tab === 'served' && in_array($action, ['save_served_tab', 'complete_served_tab'], true)) {
            if ($action === 'complete_served_tab') {
                $current_step = $this->pr_model->get_current_workflow_step((int) $pr->id);
                if (!empty($current_step) && (string) ($current_step->step_code ?? '') === 'rfq_serving') {
                    $this->pr_model->document_bridge_mark_step_as_completed((int) $pr->id, 'rfq_serving', (int) get_staff_user_id(), 'record_sync', 'RFQ vendor recipients recorded.');
                    $this->pr_model->document_bridge_activate_next_pending_step((int) $pr->id, 'assigned', (int) get_staff_user_id());
                }
            } else {
                $this->pr_model->sync_request_stage_from_workflow((int) $pr->id);
            }
        } elseif ($tab === 'review' && $action === 'finalize_twg_review') {
            $this->advance_workflow_after_twg_review_finalize((int) $pr->id, (int) get_staff_user_id());
        } else {
            $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());
        }
        $this->sync_rfq_activity_and_notifications($pr, $action, $tab, !empty($twg_staff_ids));
        set_alert('success', 'RFQ workspace saved.');
        $anchor_map = [
            'draft' => '#tab-rfq-draft',
            'served' => '#tab-rfq-served',
            'quotations' => '#tab-rfq-quotations',
            'review' => '#tab-rfq-review',
            'buyer_review' => '#tab-rfq-buyer-review',
            'philgeps' => '#tab-rfq-philgeps',
            'signature' => '#tab-rfq-signature',
        ];
        redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr->id . ($anchor_map[$tab] ?? '')));
    }

    public function quotations($pr_id)
    {
        redirect(admin_url('procurement_request/workflow/rfq/' . (int) $pr_id . '#vendor-quotations'));
    }

    public function save_quotation($pr_id)
    {
        $this->assert_module_access();
        $pr = $this->load_pr_or_404($pr_id);
        $this->assert_workflow_page_access($pr, ['canvass', 'supplier_consultation', 'quotation_opening'], true);

        $pr_item_ids = (array) $this->input->post('pr_item_id');
        $offer_descriptions = (array) $this->input->post('offer_description');
        $quantities = (array) $this->input->post('quantity');
        $unit_prices = (array) $this->input->post('unit_price');

        $items = [];
        foreach ($pr_item_ids as $idx => $pr_item_id) {
            $items[] = [
                'pr_item_id' => (int) $pr_item_id,
                'offer_description' => $offer_descriptions[$idx] ?? '',
                'quantity' => $quantities[$idx] ?? 0,
                'unit_price' => $unit_prices[$idx] ?? 0,
            ];
        }

        $quotation_id = $this->pr_model->save_quotation((int) $pr->id, [
            'quotation_id' => $this->input->post('quotation_id'),
            'vendor_id' => $this->input->post('vendor_id'),
            'quotation_number' => $this->input->post('quotation_number'),
            'quoted_at' => $this->input->post('quoted_at'),
            'source_channel' => $this->input->post('source_channel'),
            'status' => $this->input->post('status'),
            'remarks' => $this->input->post('remarks'),
        ], $items);

        if (!$quotation_id) {
            set_alert('danger', 'Create the RFQ first before encoding quotations.');
            redirect(admin_url('procurement_request/workflow/quotations/' . (int) $pr->id));
        }

        $this->handle_quotation_uploads($quotation_id);
        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());

        set_alert('success', 'Quotation saved.');
        redirect(admin_url('procurement_request/workflow/quotations/' . (int) $pr->id));
    }

    public function ors($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'Obligation Request and Status', ['budget_office']);
        $data['document_type'] = 'ors';
        $data['document_label'] = 'Obligation Request and Status';
        $data['document'] = $data['snapshot']['ors'];
        $data['document_items'] = $data['snapshot']['ors_items'];
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'ors', get_staff_user_id());
        $this->load->view('procurement_request/workflow/finance_document', $data);
    }

    public function save_ors($pr_id)
    {
        $this->save_finance_document($pr_id, 'ors', 'ORS workspace saved.', ['budget_office']);
    }

    public function bur($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'Budget Utilization Request and Status', ['budget_office']);
        $data['document_type'] = 'bur';
        $data['document_label'] = 'Budget Utilization Request and Status';
        $data['document'] = $data['snapshot']['bur'];
        $data['document_items'] = $data['snapshot']['bur_items'];
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'bur', get_staff_user_id());
        $this->load->view('procurement_request/workflow/finance_document', $data);
    }

    public function save_bur($pr_id)
    {
        $this->save_finance_document($pr_id, 'bur', 'BUR workspace saved.', ['budget_office']);
    }

    public function dv($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'Disbursement Voucher', ['accounting_or_fms', 'internal_audit', 'vp_admin_or_admin'], false, true);
        $data['document_type'] = 'dv';
        $data['document_label'] = 'Disbursement Voucher';
        $data['document'] = $data['snapshot']['dv'];
        $data['document_items'] = $data['snapshot']['dv_items'];
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'dv', get_staff_user_id());
        $data['can_edit_document_workspace'] = $this->can_manage_document_workspace($data['pr'], 'dv', ['accounting_or_fms', 'internal_audit', 'vp_admin_or_admin']);
        $this->load->view('procurement_request/workflow/finance_document', $data);
    }

    public function save_dv($pr_id)
    {
        $this->save_finance_document($pr_id, 'dv', 'DV workspace saved.', ['accounting_or_fms', 'internal_audit', 'vp_admin_or_admin']);
    }

    public function iar($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'Inspection and Acceptance Report', ['goods_acceptance'], false, true);
        $data['document_type'] = 'iar';
        $data['document_label'] = 'Inspection and Acceptance Report';
        $data['document'] = $data['snapshot']['iar'];
        $data['document_items'] = $data['snapshot']['iar_items'];
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'iar', get_staff_user_id());
        $data['can_edit_document_workspace'] = $this->can_manage_document_workspace($data['pr'], 'iar', ['goods_acceptance']);
        $this->load->view('procurement_request/workflow/inventory_document', $data);
    }

    public function save_iar($pr_id)
    {
        $this->save_inventory_document($pr_id, 'iar', 'IAR workspace saved.', ['goods_acceptance']);
    }

    public function ris($pr_id)
    {
        $data = $this->build_workflow_data($pr_id, 'Requisition and Issue Slip', ['goods_acceptance'], false, true);
        $data['document_type'] = 'ris';
        $data['document_label'] = 'Requisition and Issue Slip';
        $data['document'] = $data['snapshot']['ris'];
        $data['document_items'] = $data['snapshot']['ris_items'];
        $data['signatory_states'] = $this->pr_model->get_document_signatory_states((int) $pr_id, 'ris', get_staff_user_id());
        $data['can_edit_document_workspace'] = $this->can_manage_document_workspace($data['pr'], 'ris', ['goods_acceptance']);
        $this->load->view('procurement_request/workflow/inventory_document', $data);
    }

    public function save_ris($pr_id)
    {
        $this->save_inventory_document($pr_id, 'ris', 'RIS workspace saved.', ['goods_acceptance']);
    }

    protected function build_workflow_data($pr_id, $title, array $allowed_step_codes = [], $allow_twg_assignment_view = false, $allow_view_with_pr_access = false)
    {
        $this->assert_module_access();

        $pr = $this->load_pr_or_404($pr_id);
        $staff_id = (int) get_staff_user_id();
        $is_chief_rfq_reviewer = $this->is_chief_procurement_rfq_reviewer($pr, $staff_id);
        $is_bac_rfq_acknowledger = $this->is_bac_user();
        $rfq_permission_profile = $this->pr_model->get_staff_rfq_permission_profile($staff_id, $pr);
        $rfq_tab_permissions = (array) ($rfq_permission_profile['tabs'] ?? []);
        $can_view_signature_only = $is_chief_rfq_reviewer && !empty($rfq_tab_permissions['signature']['can_view']);
        if (
            !$this->pr_model->can_view_pr($pr, $staff_id)
            && !$can_view_signature_only
            && !$is_bac_rfq_acknowledger
            && !($allow_twg_assignment_view && $this->is_assigned_twg_reviewer((int) $pr->id, $staff_id))
        ) {
            access_denied('procurement_request');
        }

        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, $staff_id);
        if (
            !$allow_view_with_pr_access
            && !$can_view_signature_only
            && !$is_bac_rfq_acknowledger
            && !($allow_twg_assignment_view && $this->is_assigned_twg_reviewer((int) $pr->id, $staff_id))
        ) {
            $this->assert_workflow_page_access($pr, $allowed_step_codes, false);
        }

        $snapshot = $this->pr_model->get_pr_workflow_snapshot((int) $pr->id);
        $data['title'] = $title;
        $data['snapshot'] = $snapshot;
        $data['pr'] = $snapshot['pr'];
        $data['method'] = $snapshot['method'];
        $data['items'] = $snapshot['items'];
        $data['vendors'] = $snapshot['vendors'];
        $data['rfq'] = $snapshot['rfq'];
        $data['rfq_recipients'] = $snapshot['rfq_recipients'];
        $data['rfq_twg_assignments'] = $snapshot['rfq_twg_assignments'];
        $data['quotations'] = $snapshot['quotations'];
        $data['quotation_items_map'] = [];
        $data['quotation_attachments_map'] = [];
        foreach ($data['quotations'] as $quotation) {
            $data['quotation_items_map'][(int) $quotation->id] = $this->pr_model->get_quotation_items((int) $quotation->id);
            $data['quotation_attachments_map'][(int) $quotation->id] = $this->pr_model->get_quotation_attachments((int) $quotation->id);
        }
        $data['abstract'] = $snapshot['abstract'];
        $data['abstract_items'] = $snapshot['abstract_items'];
        $data['award'] = $snapshot['award'];
        $data['purchase_order'] = $snapshot['purchase_order'];
        $data['purchase_order_items'] = $snapshot['purchase_order_items'];
        $data['rfq_signatory_presets'] = $this->pr_model->get_rfq_signatory_presets();
        $data['abstract_signatory_presets'] = $this->pr_model->get_abstract_signatory_presets();
        $data['workflow_steps'] = $snapshot['workflow_steps'];
        $data['current_workflow_step'] = $snapshot['current_workflow_step'];
        $data['deadline_summary'] = $snapshot['deadline_summary'];
        $data['is_bac'] = $this->is_bac_user();
        $data['can_act_on_workflow'] = is_admin() || $this->is_assigned_to_current_step($snapshot);
        $data['is_chief_procurement_rfq_reviewer'] = $is_chief_rfq_reviewer;
        $data['rfq_permission_profile'] = $rfq_permission_profile;
        $data['can_view_rfq_history'] = !$data['can_act_on_workflow']
            && $this->pr_model->can_staff_access_rfq_workspace($data['pr'], $staff_id);
        if ($can_view_signature_only || $is_bac_rfq_acknowledger) {
            $data['can_view_rfq_history'] = true;
        }
        $data['can_manage_rfq_quotations'] = !empty($rfq_tab_permissions['quotations']['can_act']);
        $data['can_manage_rfq_canvass'] = !empty($rfq_tab_permissions['served']['can_act']);
        $data['can_manage_rfq_quotation_canvass_as_buyers_clerk'] = (($rfq_permission_profile['role_code'] ?? '') === 'buyers_clerk')
            && !empty($rfq_tab_permissions['quotations']['can_view'])
            && !empty($rfq_tab_permissions['quotations']['can_act'])
            && (($rfq_tab_permissions['quotations']['visibility_mode'] ?? 'visible') === 'visible')
            && (
                !empty($rfq_actions_permission['toggle_canvass_manual_on'])
                || !empty($rfq_actions_permission['toggle_canvass_manual_off'])
            );
        $data['can_manage_rfq_recommendation'] = !empty($rfq_tab_permissions['buyer_review']['can_act']) || !empty($rfq_tab_permissions['review']['can_act']);
        $data['buyer_review_has_resolvable_recommendations'] = !empty($data['rfq'])
            ? $this->has_resolvable_rfq_recommendation_groups((int) ($data['rfq']->id ?? 0), (int) $pr->id)
            : false;
        $data['can_manage_rfq_chief_review'] = false;
        $data['can_manage_rfq_bac_acknowledgement'] = $is_bac_rfq_acknowledger;
        $data['can_manage_rfq_draft'] = !empty($rfq_tab_permissions['draft']['can_act']) && !empty($rfq_tab_permissions['draft']['can_view']) && (($rfq_tab_permissions['draft']['visibility_mode'] ?? 'visible') === 'visible');
        $data['can_edit_document_workspace'] = false;
        $data['workflow_nav'] = $this->build_workflow_nav((int) $pr->id);
        $data['purchase_admin_settings'] = $this->pr_model->get_purchase_admin_settings();
        $data['twg_staff_options'] = $this->pr_model->get_twg_staff_options($data['pr']);
        $data['rfq_processor_role'] = $this->pr_model->get_rfq_processing_role_code($data['pr']);
        $data['rfq_processor_label'] = $this->pr_model->get_rfq_processing_role_label($data['pr']);
        $data['rfq_number_preview'] = !empty($data['rfq']->rfq_number)
            ? $data['rfq']->rfq_number
            : $this->pr_model->preview_document_number('rfq', (int) $pr->id);
        $data['rfq_quoted_required_suggestion'] = $this->pr_model->get_rfq_quoted_required_suggestion($data['pr']);
        $data['rfq_requires_philgeps'] = $this->pr_model->rfq_requires_philgeps($data['pr']);
        $data['rfq_philgeps_attachments'] = $snapshot['rfq_philgeps_attachments'] ?? [];
        $documentary_compliance = $this->build_rfq_documentary_compliance_data($data['pr'], $data['rfq'], $data['quotations']);
        $data['rfq_vendor_document_requirements'] = $documentary_compliance['requirements'];
        $data['rfq_requirement_filter_mode'] = $documentary_compliance['filter_mode'] ?? 'none';
        $data['quotation_required_document_links_map'] = $documentary_compliance['links_map'];
        $data['vendor_requirement_status_map'] = $documentary_compliance['status_map'];
        $data['vendor_document_version_options_map'] = $documentary_compliance['version_options_map'];
        $data['vendor_documentary_summary_rows'] = $documentary_compliance['summary_rows'];
        $recipient_vendor_ids = [];
        foreach ((array) $data['rfq_recipients'] as $recipient_row) {
            $recipient_vendor_ids[] = (int) ($recipient_row->vendor_id ?? 0);
        }
        foreach ((array) $data['quotations'] as $quotation_row) {
            $recipient_vendor_ids[] = (int) ($quotation_row->vendor_id ?? 0);
        }
        $recipient_vendor_ids = array_values(array_unique(array_filter(array_map('intval', $recipient_vendor_ids))));
        $data['vendor_document_catalog_map'] = [];
        $data['vendor_requirement_document_map'] = [];
        foreach ($recipient_vendor_ids as $recipient_vendor_id) {
            $vendor_documents = $this->pr_model->get_vendor_documents($recipient_vendor_id, false);
            $data['vendor_document_catalog_map'][$recipient_vendor_id] = $vendor_documents;
            $mapped_rows = [];
            foreach ($vendor_documents as $vendor_document_row) {
                $requirement_id = (int) ($vendor_document_row->requirement_id ?? 0);
                if ($requirement_id > 0) {
                    $mapped_rows[$requirement_id] = $vendor_document_row;
                }
            }
            $data['vendor_requirement_document_map'][$recipient_vendor_id] = $mapped_rows;
        }
        $data['twg_review_map'] = [];
        $data['twg_attachment_map'] = [];
        $data['twg_general_attachments'] = [];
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
            $data['twg_general_attachments'] = $this->pr_model->get_rfq_attachments((int) $data['rfq']->id, 'twg_general');
        }
        $data['rfq_twg_comments'] = array_values(array_filter($this->pr_model->get_activity_log((int) $pr->id), function ($entry) {
            return (string) ($entry->entry_type ?? '') === 'comment'
                && strpos((string) ($entry->message ?? ''), '[RFQ/TWG]') === 0;
        }));

        return $data;
    }

    protected function collect_rfq_recipients()
    {
        $recipient_vendor_ids = (array) $this->input->post('recipient_vendor_id');
        $recipient_company_names = (array) $this->input->post('recipient_company_name');
        $recipient_addresses = (array) $this->input->post('recipient_address');
        $recipient_tins = (array) $this->input->post('recipient_tin');
        $recipient_contact_numbers = (array) $this->input->post('recipient_contact_number');
        $recipient_emails = (array) $this->input->post('recipient_email');
        $recipient_served_ats = (array) $this->input->post('recipient_served_at');
        $recipient_service_channels = (array) $this->input->post('recipient_service_channel');
        $recipient_statuses = (array) $this->input->post('recipient_status');
        $recipient_response_statuses = (array) $this->input->post('recipient_response_status');
        $recipient_response_notes = (array) $this->input->post('recipient_response_notes');
        $recipient_responded_ats = (array) $this->input->post('recipient_responded_at');

        $records = [];
        foreach ($recipient_company_names as $index => $company_name) {
            $records[] = [
                'vendor_id' => (int) ($recipient_vendor_ids[$index] ?? 0),
                'company_name' => trim((string) ($company_name ?? '')),
                'address' => trim((string) ($recipient_addresses[$index] ?? '')),
                'tin' => trim((string) ($recipient_tins[$index] ?? '')),
                'contact_number' => trim((string) ($recipient_contact_numbers[$index] ?? '')),
                'email' => trim((string) ($recipient_emails[$index] ?? '')),
                'served_at' => $recipient_served_ats[$index] ?? '',
                'service_channel' => trim((string) ($recipient_service_channels[$index] ?? '')),
                'status' => trim((string) ($recipient_statuses[$index] ?? 'served')) ?: 'served',
                'response_status' => trim((string) ($recipient_response_statuses[$index] ?? 'pending')) ?: 'pending',
                'response_notes' => trim((string) ($recipient_response_notes[$index] ?? '')),
                'responded_at' => $recipient_responded_ats[$index] ?? '',
                'selected' => trim((string) ($company_name ?? '')) !== '' || (int) ($recipient_vendor_ids[$index] ?? 0) > 0,
            ];
        }

        return $records;
    }

    protected function collect_vendor_contacts()
    {
        $contact_names = (array) $this->input->post('vendor_contact_name');
        $position_titles = (array) $this->input->post('vendor_contact_position_title');
        $emails = (array) $this->input->post('vendor_contact_email');
        $contact_numbers = (array) $this->input->post('vendor_contact_number');
        $notes = (array) $this->input->post('vendor_contact_notes');
        $primary_indexes = (array) $this->input->post('vendor_contact_is_primary');
        $active_indexes = (array) $this->input->post('vendor_contact_is_active');

        $contacts = [];
        foreach ($contact_names as $index => $contact_name) {
            $contacts[] = [
                'contact_name' => trim((string) $contact_name),
                'position_title' => trim((string) ($position_titles[$index] ?? '')),
                'email' => trim((string) ($emails[$index] ?? '')),
                'contact_number' => trim((string) ($contact_numbers[$index] ?? '')),
                'notes' => trim((string) ($notes[$index] ?? '')),
                'is_primary' => in_array((string) $index, array_map('strval', $primary_indexes), true) ? 1 : 0,
                'is_active' => in_array((string) $index, array_map('strval', $active_indexes), true) ? 1 : 0,
            ];
        }

        return $contacts;
    }

    protected function build_existing_rfq_recipients_payload($rfq)
    {
        if (!$rfq) {
            return [];
        }

        $rows = $this->pr_model->get_rfq_recipients((int) $rfq->id);
        $payload = [];
        foreach ($rows as $row) {
            $payload[] = [
                'vendor_id' => (int) ($row->vendor_id ?? 0),
                'selected' => 1,
                'served_at' => $row->served_at ?? null,
                'service_channel' => $row->service_channel ?? '',
                'status' => $row->status ?? 'served',
                'response_status' => $row->response_status ?? 'pending',
                'response_notes' => $row->response_notes ?? '',
                'responded_at' => $row->responded_at ?? null,
            ];
        }

        return $payload;
    }

    protected function advance_workflow_after_twg_review_finalize($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;

        foreach (['rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation'] as $step_code) {
            $this->pr_model->document_bridge_mark_step_as_completed(
                $pr_id,
                $step_code,
                $staff_id,
                'record_sync',
                'Advanced after final Technical Working Group review confirmation.'
            );
        }

        $this->pr_model->sync_pr_workflow_from_records($pr_id, $staff_id);
        $current_step = $this->pr_model->get_current_workflow_step($pr_id);
        if (empty($current_step) || (string) ($current_step->step_code ?? '') !== 'award_selection') {
            $this->pr_model->document_bridge_activate_next_pending_step($pr_id, 'assigned', $staff_id);
        }
        $this->pr_model->sync_request_stage_from_workflow($pr_id);
    }

    protected function sync_rfq_activity_and_notifications($pr, $action, $tab, $twg_requested = false)
    {
        $staff_id = (int) get_staff_user_id();
        $role_code = $this->pr_model->get_primary_pr_role_code($staff_id, (int) $pr->id);
        $rfq_processor_label = $this->pr_model->get_rfq_processing_role_label($pr);
        $message = 'RFQ workspace saved.';

        if ($action === 'save_draft') {
            $message = 'RFQ preparation saved and locked for editing.';
        } elseif ($action === 'complete_served_tab') {
            $message = 'RFQ served tracking completed.';
        } elseif ($action === 'toggle_philgeps_manual_on') {
            $message = 'PhilGEPS posting manually marked complete from Process RFQ to Vendors.';
        } elseif ($action === 'toggle_philgeps_manual_off') {
            $message = 'PhilGEPS posting manually reopened from Process RFQ to Vendors.';
        } elseif ($action === 'save_served_tab') {
            $message = 'RFQ served tracking updated.';
        } elseif ($action === 'save_quotations') {
            $message = 'Vendor quotations updated.';
        } elseif ($action === 'toggle_canvass_manual_on') {
            $message = $rfq_processor_label . ' canvass manually marked complete.';
        } elseif ($action === 'toggle_canvass_manual_off') {
            $message = $rfq_processor_label . ' canvass reopened after completion.';
        } elseif ($action === 'request_twg_review') {
            $message = 'TWG review requested from the RFQ workspace.';
        } elseif ($action === 'finalize_twg_review') {
            $message = 'TWG review finalized and locked by the ' . $rfq_processor_label . '.';
        } elseif ($action === 'finalize_buyer_recommendation') {
            $message = $rfq_processor_label . ' recommendation finalized. Abstract of Quotations is ready for review and approval.';
        }

        $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, $role_code, 'system', $message);

        if (in_array($action, ['save_draft', 'save_served_tab', 'complete_served_tab'], true)) {
            return;
        }

        $requestor_id = (int) ($pr->staff_id ?? 0);
        if ($requestor_id > 0 && $requestor_id !== $staff_id) {
            $link = $this->admin_notification_link('procurement_request/purchase_request/rfq_signature/' . (int) $pr->id);
            if (function_exists('add_notification')) {
                add_notification([
                    'touserid' => $requestor_id,
                    'fromcompany' => true,
                    'fromuserid' => $staff_id,
                    'description' => 'pr_notification_stage_attention',
                    'link' => $link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        $message,
                    ]),
                ]);
                if (function_exists('pusher_trigger_notification')) {
                    pusher_trigger_notification([$requestor_id]);
                }
            }
        }

        if ($twg_requested && $tab === 'quotations') {
            $this->pr_model->add_activity_log((int) $pr->id, null, $staff_id, $role_code, 'system', 'TWG assistance request notifications were refreshed.');
        }
    }

    protected function assert_workflow_page_access($pr, array $allowed_step_codes, $for_write = false)
    {
        if (is_admin()) {
            return;
        }

        $staff_id = get_staff_user_id();
        if (!$staff_id) {
            access_denied('procurement_request');
        }

        $rfq_step_codes = ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening'];
        $requested_step_codes = array_values(array_unique(array_map('strval', $allowed_step_codes)));
        sort($rfq_step_codes);
        sort($requested_step_codes);
        if (!$for_write && $requested_step_codes === $rfq_step_codes && $this->pr_model->can_staff_access_rfq_workspace($pr, (int) $staff_id)) {
            return;
        }

        $steps = $this->pr_model->get_pr_workflow_steps((int) $pr->id);
        $routes = $this->pr_model->get_workflow_routes((int) $pr->id);
        $current_step = $this->pr_model->get_current_workflow_step((int) $pr->id);

        foreach ($allowed_step_codes as $step_code) {
            foreach ($steps as $step) {
                if ($step->step_code !== $step_code) {
                    continue;
                }

                $assigned_ids = array_map('intval', (array) ($step->assigned_user_ids ?? []));
                if (!in_array((int) $staff_id, $assigned_ids, true)) {
                    continue;
                }

                if (!$for_write) {
                    return;
                }

                if ($current_step && (int) $current_step->id === (int) $step->id) {
                    return;
                }
            }

            foreach ($routes as $route) {
                if ($route->stage_code !== $step_code) {
                    continue;
                }

                $assigned_ids = array_map('intval', (array) ($route->assigned_staff_ids ?? []));
                if (!in_array((int) $staff_id, $assigned_ids, true)) {
                    continue;
                }

                if (!$for_write) {
                    return;
                }

                if (!empty($route->is_current_route) || !empty($route->is_unlocked)) {
                    return;
                }
            }
        }

        access_denied('procurement_request');
    }

    protected function build_workflow_nav($pr_id)
    {
        return [
            ['label' => 'RFQ', 'href' => admin_url('procurement_request/workflow/rfq/' . $pr_id)],
            ['label' => 'TWG Review', 'href' => admin_url('procurement_request/workflow/twg_review/' . $pr_id)],
            ['label' => 'Quotations', 'href' => admin_url('procurement_request/workflow/quotations/' . $pr_id)],
            ['label' => 'ORS', 'href' => admin_url('procurement_request/workflow/ors/' . $pr_id)],
            ['label' => 'BUR', 'href' => admin_url('procurement_request/workflow/bur/' . $pr_id)],
            ['label' => 'DV', 'href' => admin_url('procurement_request/workflow/dv/' . $pr_id)],
            ['label' => 'IAR', 'href' => admin_url('procurement_request/workflow/iar/' . $pr_id)],
            ['label' => 'RIS', 'href' => admin_url('procurement_request/workflow/ris/' . $pr_id)],
        ];
    }

    protected function save_finance_document($pr_id, $document_type, $success_message, array $allowed_step_codes)
    {
        $this->assert_module_access();
        $pr = $this->load_pr_or_404($pr_id);
        if (!$this->can_manage_document_workspace($pr, $document_type, $allowed_step_codes)) {
            access_denied('procurement_request');
        }

        $items = [];
        $sequence_numbers = (array) $this->input->post('item_sequence_no');
        $account_titles = (array) $this->input->post('item_account_title');
        $account_codes = (array) $this->input->post('item_account_code');
        $uacs_codes = (array) $this->input->post('item_uacs_code');
        $responsibility_codes = (array) $this->input->post('item_responsibility_code');
        $mfo_paps = (array) $this->input->post('item_mfo_pap');
        $debits = (array) $this->input->post('item_debit');
        $credits = (array) $this->input->post('item_credit');
        $amounts = (array) $this->input->post('item_amount');
        $item_remarks = (array) $this->input->post('item_remarks');

        $row_count = max(count($account_codes), count($account_titles), count($uacs_codes), count($responsibility_codes), count($debits), count($credits), count($amounts));
        for ($idx = 0; $idx < $row_count; $idx++) {
            $items[] = [
                'sequence_no' => $sequence_numbers[$idx] ?? ($idx + 1),
                'account_title' => $account_titles[$idx] ?? '',
                'account_code' => $account_codes[$idx] ?? '',
                'uacs_code' => $uacs_codes[$idx] ?? '',
                'responsibility_code' => $responsibility_codes[$idx] ?? '',
                'mfo_pap' => $mfo_paps[$idx] ?? '',
                'debit' => $debits[$idx] ?? 0,
                'credit' => $credits[$idx] ?? 0,
                'amount' => $amounts[$idx] ?? 0,
                'remarks' => $item_remarks[$idx] ?? '',
            ];
        }

        $this->pr_model->save_financial_document((int) $pr->id, $document_type, [
            'document_number' => $this->input->post('document_number'),
            'document_date' => $this->input->post('document_date'),
            'payee' => $this->input->post('payee'),
            'supplier_name' => $this->input->post('supplier_name'),
            'po_number' => $this->input->post('po_number'),
            'po_date' => $this->input->post('po_date'),
            'tin' => $this->input->post('tin'),
            'address' => $this->input->post('address'),
            'responsibility_center_code' => $this->input->post('responsibility_center_code'),
            'mfo_pap' => $this->input->post('mfo_pap'),
            'mode_of_payment' => $this->input->post('mode_of_payment'),
            'allotment_class' => $this->input->post('allotment_class'),
            'particulars' => $this->input->post('particulars'),
            'supporting_document_refs' => $this->input->post('supporting_document_refs'),
            'certified_cash_available' => $this->input->post('certified_cash_available'),
            'certified_subject_to_authority' => $this->input->post('certified_subject_to_authority'),
            'certified_supporting_documents' => $this->input->post('certified_supporting_documents'),
            'receipt_check_ada_no' => $this->input->post('receipt_check_ada_no'),
            'receipt_date' => $this->input->post('receipt_date'),
            'receipt_bank_name_account_number' => $this->input->post('receipt_bank_name_account_number'),
            'receipt_printed_name' => $this->input->post('receipt_printed_name'),
            'receipt_signature_note' => $this->input->post('receipt_signature_note'),
            'receipt_official_receipt_reference' => $this->input->post('receipt_official_receipt_reference'),
            'receipt_jev_no' => $this->input->post('receipt_jev_no'),
            'amount_in_words' => $this->input->post('amount_in_words'),
            'status' => $this->input->post('status'),
            'remarks' => $this->input->post('remarks'),
        ], $items);

        $this->pr_model->sync_document_workflow_step((int) $pr->id, $document_type, (string) $this->input->post('status'), get_staff_user_id());
        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());
        $this->pr_model->add_activity_log((int) $pr->id, null, get_staff_user_id(), $this->pr_model->get_primary_pr_role_code(get_staff_user_id()), 'system', strtoupper($document_type) . ' workspace updated.');
        set_alert('success', $success_message);
        redirect(admin_url('procurement_request/workflow/' . $document_type . '/' . (int) $pr->id));
    }

    protected function save_inventory_document($pr_id, $document_type, $success_message, array $allowed_step_codes)
    {
        $this->assert_module_access();
        $pr = $this->load_pr_or_404($pr_id);
        if (!$this->can_manage_document_workspace($pr, $document_type, $allowed_step_codes)) {
            access_denied('procurement_request');
        }

        $items = [];
        $sequence_numbers = (array) $this->input->post('item_sequence_no');
        $pr_item_ids = (array) $this->input->post('item_pr_item_id');
        $stock_numbers = (array) $this->input->post('item_stock_number');
        $uoms = (array) $this->input->post('item_uom');
        $general_names = (array) $this->input->post('item_general_name');
        $unit_costs = (array) $this->input->post('item_unit_cost');
        $total_amounts = (array) $this->input->post('item_total_amount');
        $qty_ordered = (array) $this->input->post('item_qty_ordered');
        $qty_delivered = (array) $this->input->post('item_qty_delivered');
        $qty_requested = (array) $this->input->post('item_qty_requested');
        $qty_issued = (array) $this->input->post('item_qty_issued');
        $conditions = (array) $this->input->post('item_condition');
        $item_remarks = (array) $this->input->post('item_remarks');

        foreach ($general_names as $idx => $general_name) {
            $items[] = [
                'sequence_no' => $sequence_numbers[$idx] ?? ($idx + 1),
                'pr_item_id' => $pr_item_ids[$idx] ?? 0,
                'stock_number' => $stock_numbers[$idx] ?? '',
                'uom' => $uoms[$idx] ?? '',
                'general_name' => $general_name,
                'unit_cost' => $unit_costs[$idx] ?? 0,
                'total_amount' => $total_amounts[$idx] ?? 0,
                'qty_ordered' => $qty_ordered[$idx] ?? 0,
                'qty_delivered' => $qty_delivered[$idx] ?? 0,
                'qty_requested' => $qty_requested[$idx] ?? 0,
                'qty_issued' => $qty_issued[$idx] ?? 0,
                'item_condition' => $conditions[$idx] ?? '',
                'remarks' => $item_remarks[$idx] ?? '',
            ];
        }

        $this->pr_model->save_inventory_document((int) $pr->id, $document_type, [
            'document_number' => $this->input->post('document_number'),
            'document_date' => $this->input->post('document_date'),
            'supplier_name' => $this->input->post('supplier_name'),
            'po_number' => $this->input->post('po_number'),
            'po_date' => $this->input->post('po_date'),
            'delivery_date' => $this->input->post('delivery_date'),
            'receipt_date' => $this->input->post('receipt_date'),
            'acceptance_status' => $this->input->post('acceptance_status'),
            'acceptance_partial_quantity' => $this->input->post('acceptance_partial_quantity'),
            'division' => $this->input->post('division'),
            'entity_name' => $this->input->post('entity_name'),
            'requestor_division' => $this->input->post('requestor_division'),
            'requestor_office' => $this->input->post('requestor_office'),
            'requisitioning_office' => $this->input->post('requisitioning_office'),
            'responsibility_center_code' => $this->input->post('responsibility_center_code'),
            'invoice_number' => $this->input->post('invoice_number'),
            'invoice_date' => $this->input->post('invoice_date'),
            'fund_cluster' => $this->input->post('fund_cluster'),
            'numbering_mode' => $this->input->post('numbering_mode'),
            'purpose' => $this->input->post('purpose'),
            'inspection_notes' => $this->input->post('inspection_notes'),
            'status' => $this->input->post('status'),
            'remarks' => $this->input->post('remarks'),
        ], $items);

        $this->pr_model->sync_document_workflow_step((int) $pr->id, $document_type, (string) $this->input->post('status'), get_staff_user_id());
        $this->pr_model->sync_pr_workflow_from_records((int) $pr->id, get_staff_user_id());
        $this->pr_model->add_activity_log((int) $pr->id, null, get_staff_user_id(), $this->pr_model->get_primary_pr_role_code(get_staff_user_id()), 'system', strtoupper($document_type) . ' workspace updated.');
        set_alert('success', $success_message);
        redirect(admin_url('procurement_request/workflow/' . $document_type . '/' . (int) $pr->id));
    }

    protected function build_quotation_item_options(array $quotations)
    {
        $options = [];
        foreach ($quotations as $quotation) {
            $items = $this->pr_model->get_quotation_items((int) $quotation->id);
            foreach ($items as $item) {
                $options[(int) $item->pr_item_id][] = [
                    'quotation_item_id' => (int) $item->id,
                    'vendor_id' => (int) $quotation->vendor_id,
                    'label' => trim($quotation->company_name . ' | ' . number_format((float) $item->unit_price, 2) . ' | ' . $item->offer_description),
                ];
            }
        }

        return $options;
    }

    protected function render_document_action_queue($document_type, $title, $subtitle)
    {
        $this->assert_module_access();
        $staff_id = (int) get_staff_user_id();
        $queue_key = (string) $document_type . '_review';
        $this->pr_model->mark_process_queue_opened($staff_id, $queue_key);

        $data = [
            'title' => $title,
            'subtitle' => $subtitle,
            'document_type' => (string) $document_type,
            'document_label' => strtoupper((string) $document_type),
            'requests' => $this->pr_model->get_document_action_requests_for_staff($staff_id, (string) $document_type),
        ];

        $this->load->view('procurement_request/workflow/document_action_queue', $data);
    }

    protected function can_manage_document_workspace($pr, $document_type, array $allowed_step_codes)
    {
        if (is_admin()) {
            return true;
        }

        $snapshot = $this->pr_model->get_pr_workflow_snapshot((int) $pr->id);
        if ($this->is_assigned_to_current_step($snapshot)) {
            return true;
        }

        foreach ($this->pr_model->get_document_signatory_states((int) $pr->id, (string) $document_type, get_staff_user_id()) as $signatory) {
            if ((int) ($signatory['staff_id'] ?? 0) === (int) get_staff_user_id()) {
                return true;
            }
        }

        return false;
    }

    protected function handle_quotation_uploads($quotation_id)
    {
        if (empty($_FILES['quotation_files']) || empty($_FILES['quotation_files']['name'])) {
            return;
        }

        $upload_dir = FCPATH . 'uploads/procurement_request/quotation_attachments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        $names = (array) $_FILES['quotation_files']['name'];
        $tmp_names = (array) $_FILES['quotation_files']['tmp_name'];
        $errors = (array) $_FILES['quotation_files']['error'];

        foreach ($names as $idx => $name) {
            if (empty($name) || !isset($tmp_names[$idx]) || (int) ($errors[$idx] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }

            $extension = pathinfo($name, PATHINFO_EXTENSION);
            $stored_name = 'quotation_' . $quotation_id . '_' . time() . '_' . $idx . ($extension ? '.' . $extension : '');
            $target = $upload_dir . $stored_name;

            if (@move_uploaded_file($tmp_names[$idx], $target)) {
                $this->pr_model->add_quotation_attachment($quotation_id, [
                    'file_name' => $name,
                    'stored_name' => $stored_name,
                    'file_path' => 'uploads/procurement_request/quotation_attachments/' . $stored_name,
                    'uploaded_by' => get_staff_user_id(),
                ]);
            }
        }
    }

    protected function collect_rfq_workspace_quotations()
    {
        $quotation_ids = (array) $this->input->post('quotation_id');
        $vendor_ids = (array) $this->input->post('quotation_vendor_id');
        $company_names = (array) $this->input->post('quotation_company_name');
        $addresses = (array) $this->input->post('quotation_address');
        $tins = (array) $this->input->post('quotation_tin');
        $contact_numbers = (array) $this->input->post('quotation_contact_number');
        $emails = (array) $this->input->post('quotation_email');
        $delivery_periods = (array) $this->input->post('quotation_delivery_period');
        $quotation_numbers = (array) $this->input->post('quotation_number');
        $quoted_ats = (array) $this->input->post('quotation_quoted_at');
        $source_channels = (array) $this->input->post('quotation_source_channel');
        $served_ats = (array) $this->input->post('quotation_served_at');
        $service_channels = (array) $this->input->post('quotation_service_channel');
        $statuses = (array) $this->input->post('quotation_status');
        $remarks = (array) $this->input->post('quotation_remarks');
        $item_brand_models = (array) $this->input->post('quotation_item_brand_model');
        $item_unit_prices = (array) $this->input->post('quotation_item_unit_price');
        $item_remarks = (array) $this->input->post('quotation_item_remarks');
        $item_total_prices = (array) $this->input->post('quotation_item_total_price');
        $item_pr_ids = (array) $this->input->post('quotation_item_pr_item_id');
        $item_quantities = (array) $this->input->post('quotation_item_quantity');

        $records = [];
        foreach ($company_names as $index => $company_name) {
            $items = [];
            $pr_item_ids = (array) ($item_pr_ids[$index] ?? []);
            foreach ($pr_item_ids as $rowKey => $pr_item_id) {
                $items[] = [
                    'pr_item_id' => (int) $pr_item_id,
                    'quantity' => (float) (($item_quantities[$index][$rowKey] ?? 0)),
                    'quoted_unit_price' => (float) (($item_unit_prices[$index][$rowKey] ?? 0)),
                    'total_price' => (float) (($item_total_prices[$index][$rowKey] ?? 0)),
                    'bidder_brand_model' => trim((string) (($item_brand_models[$index][$rowKey] ?? ''))),
                    'offer_description' => trim((string) (($item_brand_models[$index][$rowKey] ?? ''))),
                    'item_remarks' => trim((string) (($item_remarks[$index][$rowKey] ?? ''))),
                ];
            }

            $records[$index] = [
                'quotation_id' => (int) ($quotation_ids[$index] ?? 0),
                'vendor_id' => (int) ($vendor_ids[$index] ?? 0),
                'company_name' => trim((string) ($company_names[$index] ?? '')),
                'address' => trim((string) ($addresses[$index] ?? '')),
                'tin' => trim((string) ($tins[$index] ?? '')),
                'contact_number' => trim((string) ($contact_numbers[$index] ?? '')),
                'email' => trim((string) ($emails[$index] ?? '')),
                'committed_delivery_period' => trim((string) ($delivery_periods[$index] ?? '')),
                'quotation_number' => trim((string) ($quotation_numbers[$index] ?? '')),
                'quoted_at' => $quoted_ats[$index] ?? '',
                'source_channel' => trim((string) ($source_channels[$index] ?? '')),
                'served_at' => $served_ats[$index] ?? '',
                'service_channel' => trim((string) ($service_channels[$index] ?? '')),
                'status' => trim((string) ($statuses[$index] ?? 'received')),
                'remarks' => trim((string) ($remarks[$index] ?? '')),
                'items' => $items,
            ];
        }

        return $records;
    }

    protected function build_existing_workspace_quotations($pr_id)
    {
        $records = [];
        foreach ($this->pr_model->get_quotations_for_pr((int) $pr_id) as $index => $quotation) {
            $items = [];
            foreach ($this->pr_model->get_quotation_items((int) ($quotation->id ?? 0)) as $item) {
                $items[] = [
                    'quotation_item_id' => (int) ($item->id ?? 0),
                    'pr_item_id' => (int) ($item->pr_item_id ?? 0),
                    'quantity' => (float) ($item->quantity ?? 0),
                    'quoted_unit_price' => (float) ($item->unit_price ?? 0),
                    'total_price' => (float) ($item->total_price ?? 0),
                    'bidder_brand_model' => trim((string) ($item->bidder_brand_model ?? $item->offer_description ?? '')),
                    'offer_description' => trim((string) ($item->offer_description ?? $item->bidder_brand_model ?? '')),
                    'item_remarks' => trim((string) ($item->item_remarks ?? '')),
                ];
            }

            $records[$index] = [
                'quotation_id' => (int) ($quotation->id ?? 0),
                'vendor_id' => (int) ($quotation->vendor_id ?? 0),
                'company_name' => trim((string) ($quotation->company_name ?? '')),
                'address' => trim((string) ($quotation->address ?? '')),
                'tin' => trim((string) ($quotation->tin ?? '')),
                'contact_number' => trim((string) ($quotation->contact_number ?? '')),
                'email' => trim((string) ($quotation->email ?? '')),
                'committed_delivery_period' => trim((string) ($quotation->committed_delivery_period ?? '')),
                'quotation_number' => trim((string) ($quotation->quotation_number ?? '')),
                'quoted_at' => $quotation->quoted_at ?? '',
                'source_channel' => trim((string) ($quotation->source_channel ?? '')),
                'served_at' => $quotation->served_at ?? '',
                'service_channel' => trim((string) ($quotation->service_channel ?? '')),
                'status' => trim((string) ($quotation->status ?? 'received')),
                'remarks' => trim((string) ($quotation->remarks ?? '')),
                'items' => $items,
            ];
        }

        return $records;
    }

    protected function has_resolvable_rfq_recommendation_groups($rfq_id, $pr_id)
    {
        $rfq_id = (int) $rfq_id;
        $pr_id = (int) $pr_id;
        if ($rfq_id <= 0 || $pr_id <= 0) {
            return false;
        }

        $review_rows = $this->pr_model->get_rfq_twg_item_reviews($rfq_id);
        if (empty($review_rows)) {
            return false;
        }

        $quotation_items_by_id = [];
        foreach ($this->build_existing_workspace_quotations($pr_id) as $quotation_row) {
            foreach ((array) ($quotation_row['items'] ?? []) as $item_row) {
                $quotation_item_id = (int) ($item_row['quotation_item_id'] ?? 0);
                if ($quotation_item_id <= 0) {
                    continue;
                }
                $quotation_items_by_id[$quotation_item_id] = [
                    'quotation_id' => (int) ($quotation_row['quotation_id'] ?? 0),
                    'pr_item_id' => (int) ($item_row['pr_item_id'] ?? 0),
                ];
            }
        }

        foreach ($review_rows as $review_row) {
            $recommended_item_id = (int) ($review_row->recommended_quotation_item_id ?? 0);
            if ($recommended_item_id <= 0) {
                continue;
            }
            if (!isset($quotation_items_by_id[$recommended_item_id])) {
                continue;
            }
            return true;
        }

        return false;
    }

    protected function handle_workspace_quotation_uploads(array $quotation_ids_by_index)
    {
        $has_file_uploads = !empty($_FILES['quotation_files']) && !empty($_FILES['quotation_files']['name']) && is_array($_FILES['quotation_files']['name']);
        $source_urls = (array) $this->input->post('quotation_source_url');
        $remove_attachment_ids = (array) $this->input->post('quotation_remove_attachment_id');

        $upload_dir = FCPATH . 'uploads/procurement_request/quotation_attachments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        foreach ($quotation_ids_by_index as $index => $quotation_id) {
            $quotation_id = (int) $quotation_id;
            if ($quotation_id <= 0) {
                continue;
            }

            foreach ((array) ($remove_attachment_ids[$index] ?? []) as $attachment_id) {
                $this->pr_model->delete_quotation_attachment((int) $attachment_id);
            }

            $names = (array) ($_FILES['quotation_files']['name'][$index] ?? []);
            $tmp_names = (array) ($_FILES['quotation_files']['tmp_name'][$index] ?? []);
            $errors = (array) ($_FILES['quotation_files']['error'][$index] ?? []);

            foreach ($names as $fileIndex => $name) {
                if (empty($name) || !isset($tmp_names[$fileIndex]) || (int) ($errors[$fileIndex] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }

                $extension = pathinfo($name, PATHINFO_EXTENSION);
                $stored_name = 'quotation_' . $quotation_id . '_' . time() . '_' . $index . '_' . $fileIndex . ($extension ? '.' . $extension : '');
                $target = $upload_dir . $stored_name;

                if (@move_uploaded_file($tmp_names[$fileIndex], $target)) {
                    $this->pr_model->add_quotation_attachment($quotation_id, [
                        'file_name' => $name,
                        'stored_name' => $stored_name,
                        'file_path' => 'uploads/procurement_request/quotation_attachments/' . $stored_name,
                        'uploaded_by' => get_staff_user_id(),
                        'attachment_type' => 'file',
                    ]);
                }
            }

            foreach ((array) ($source_urls[$index] ?? []) as $urlIndex => $source_url) {
                $source_url = trim((string) $source_url);
                if ($source_url === '') {
                    continue;
                }

                if (!preg_match('#^https?://#i', $source_url)) {
                    $source_url = 'https://' . ltrim($source_url, '/');
                }

                $this->pr_model->add_quotation_attachment($quotation_id, [
                    'file_name' => 'External quotation link #' . ($urlIndex + 1),
                    'stored_name' => '',
                    'file_path' => '',
                    'uploaded_by' => get_staff_user_id(),
                    'attachment_type' => 'url',
                    'source_url' => $source_url,
                ]);
            }
        }
    }

    protected function handle_rfq_attachment_uploads($rfq_id, $category = 'general')
    {
        $upload_dir = FCPATH . 'uploads/procurement_request/rfq_attachments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        if (!empty($_FILES['rfq_attachment_files']) && !empty($_FILES['rfq_attachment_files']['name'])) {
            $names = (array) $_FILES['rfq_attachment_files']['name'];
            $tmp_names = (array) $_FILES['rfq_attachment_files']['tmp_name'];
            $errors = (array) $_FILES['rfq_attachment_files']['error'];

            foreach ($names as $index => $name) {
                if (empty($name) || !isset($tmp_names[$index]) || (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }

                $extension = pathinfo($name, PATHINFO_EXTENSION);
                $stored_name = 'rfq_' . (int) $rfq_id . '_' . time() . '_' . $index . ($extension ? '.' . $extension : '');
                $target = $upload_dir . $stored_name;
                if (@move_uploaded_file($tmp_names[$index], $target)) {
                    $this->pr_model->add_rfq_attachment((int) $rfq_id, [
                        'category' => $category,
                        'file_name' => $name,
                        'stored_name' => $stored_name,
                        'file_path' => 'uploads/procurement_request/rfq_attachments/' . $stored_name,
                        'attachment_type' => 'file',
                        'uploaded_by' => get_staff_user_id(),
                    ]);
                }
            }
        }

        foreach ((array) $this->input->post('rfq_attachment_urls') as $index => $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                $url = 'https://' . ltrim($url, '/');
            }
            $this->pr_model->add_rfq_attachment((int) $rfq_id, [
                'category' => $category,
                'file_name' => 'External link #' . ($index + 1),
                'stored_name' => '',
                'file_path' => '',
                'attachment_type' => 'url',
                'source_url' => $url,
                'uploaded_by' => get_staff_user_id(),
            ]);
        }
    }

    protected function load_pr_or_404($pr_id)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr) {
            show_404();
        }

        return $pr;
    }

    protected function resolve_method_code($pr)
    {
        return !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
    }

    protected function is_bac_user()
    {
        return is_admin() || $this->pr_model->has_role(get_staff_user_id(), 'bac_secretariat');
    }

    protected function notify_rfq_handlers($pr, $rfq, $from_staff_id, $message, $link)
    {
        $link = $this->admin_notification_link($link);
        $notify_ids = [];
        if (!empty($pr->staff_id)) {
            $notify_ids[] = (int) $pr->staff_id;
        }
        if (!empty($rfq->twg_requested_by)) {
            $notify_ids[] = (int) $rfq->twg_requested_by;
        }
        if (!empty($rfq->twg_accepted_by)) {
            $notify_ids[] = (int) $rfq->twg_accepted_by;
        }
        foreach ($this->pr_model->get_rfq_twg_assignments((int) ($rfq->id ?? 0)) as $assignment) {
            $notify_ids[] = (int) ($assignment->staff_id ?? 0);
        }

        $notify_ids = array_values(array_unique(array_filter($notify_ids, function ($id) use ($from_staff_id) {
            return (int) $id > 0 && (int) $id !== (int) $from_staff_id;
        })));

        foreach ($notify_ids as $notify_id) {
            add_notification([
                'description' => 'pr_notification_stage_attention',
                'touserid' => $notify_id,
                'fromuserid' => (int) $from_staff_id,
                'link' => $link,
                'additional_data' => serialize([
                    trim((string) ($pr->pr_number ?? 'PR')),
                    $message,
                ]),
            ]);
        }

        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($notify_ids);
        }
    }

    protected function admin_notification_link($path)
    {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }

        $admin_base = rtrim((string) admin_url(), '/');
        if (stripos($path, $admin_base) === 0) {
            $path = ltrim(substr($path, strlen($admin_base)), '/');
        }

        return ltrim($path, '/');
    }

    protected function get_chief_procurement_rfq_reviewer_ids($pr)
    {
        $staff_ids = [];
        foreach (['procurement_office', 'bac_secretariat_office'] as $office_key) {
            $staff_ids = array_merge($staff_ids, (array) $this->pr_model->find_hierarchy_staff_ids_by_role_codes(['office_head', 'director'], [
                'office_key' => $office_key,
            ]));
        }

        return array_values(array_unique(array_filter(array_map('intval', $staff_ids))));
    }

    protected function is_chief_procurement_rfq_reviewer($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        if ($this->pr_model->has_role($staff_id, 'chief_procurement')) {
            return true;
        }

        return in_array($staff_id, $this->get_chief_procurement_rfq_reviewer_ids($pr), true);
    }

    protected function get_rfq_handler_staff_ids($pr)
    {
        return array_values(array_unique(array_filter(array_map('intval', (array) $this->pr_model->find_hierarchy_staff_ids_by_role_codes(
            ['buyer', 'focal_person', 'staff', 'office_head'],
            [
                'office_key' => 'procurement_office',
                'capability' => 'can_process_pr',
            ]
        )))));
    }

    protected function notify_chief_procurement_rfq_reviewers($pr, $from_staff_id, $message, $link)
    {
        $notify_ids = array_values(array_filter($this->get_chief_procurement_rfq_reviewer_ids($pr), function ($id) use ($from_staff_id) {
            return (int) $id > 0 && (int) $id !== (int) $from_staff_id;
        }));
        if (empty($notify_ids) || !function_exists('add_notification')) {
            return;
        }

        $link = $this->admin_notification_link($link);
        foreach ($notify_ids as $notify_id) {
            add_notification([
                'description' => 'pr_notification_stage_attention',
                'touserid' => $notify_id,
                'fromuserid' => (int) $from_staff_id,
                'link' => $link,
                'additional_data' => serialize([
                    trim((string) ($pr->pr_number ?? 'PR')),
                    $message,
                ]),
            ]);
        }

        if (function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($notify_ids);
        }
    }

    protected function notify_rfq_handlers_by_ids($pr, $from_staff_id, $message, $link, array $handler_ids = [])
    {
        $notify_ids = array_values(array_unique(array_filter(array_map('intval', $handler_ids), function ($id) use ($from_staff_id) {
            return (int) $id > 0 && (int) $id !== (int) $from_staff_id;
        })));
        if (empty($notify_ids) || !function_exists('add_notification')) {
            return;
        }

        $link = $this->admin_notification_link($link);
        foreach ($notify_ids as $notify_id) {
            add_notification([
                'description' => 'pr_notification_stage_attention',
                'touserid' => $notify_id,
                'fromuserid' => (int) $from_staff_id,
                'link' => $link,
                'additional_data' => serialize([
                    trim((string) ($pr->pr_number ?? 'PR')),
                    $message,
                ]),
            ]);
        }

        if (function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($notify_ids);
        }
    }

    protected function assert_twg_review_access($pr, $for_write = false)
    {
        if (is_admin()) {
            return;
        }

        $staff_id = (int) get_staff_user_id();
        if ($staff_id <= 0) {
            access_denied('procurement_request');
        }

        $rfq = $this->pr_model->get_rfq_by_pr((int) $pr->id);
        if (!$rfq || !in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true)) {
            $this->redirect_twg_review_unavailable();
        }

        if (!empty($rfq->twg_review_locked)) {
            $this->redirect_twg_review_unavailable();
        }

        $assignment = $this->pr_model->get_rfq_twg_assignment((int) $rfq->id, $staff_id);
        $can_access_reopened_group = !empty($rfq->twg_reopened_to_group)
            && empty($rfq->twg_accepted_by)
            && $this->pr_model->is_staff_eligible_twg_for_pr($staff_id, $pr);
        if (!$assignment && !$can_access_reopened_group) {
            $this->redirect_twg_review_unavailable();
        }

        if ($for_write && !empty($rfq->twg_accepted_by) && (int) $rfq->twg_accepted_by !== $staff_id) {
            set_alert('danger', 'Another TWG member already accepted this review request.');
            redirect(admin_url('procurement_request/workflow/twg_review/' . (int) $pr->id));
        }
    }

    protected function redirect_twg_review_unavailable()
    {
        set_alert('warning', 'This TWG review is no longer available. You have been redirected to the Purchase Request list.');
        redirect(admin_url('procurement_request/purchase_request'));
    }

    protected function is_assigned_twg_reviewer($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        if ($pr_id <= 0 || $staff_id <= 0) {
            return false;
        }

        $rfq = $this->pr_model->get_rfq_by_pr($pr_id);
        if (!$rfq) {
            return false;
        }

        return (bool) $this->pr_model->get_rfq_twg_assignment((int) $rfq->id, $staff_id);
    }

    protected function handle_twg_review_uploads($rfq_id)
    {
        $rfq_id = (int) $rfq_id;
        if ($rfq_id <= 0) {
            return;
        }

        foreach ((array) $this->input->post('twg_remove_item_attachment_id') as $attachment_ids) {
            foreach ((array) $attachment_ids as $attachment_id) {
                $this->pr_model->delete_rfq_twg_item_attachment((int) $attachment_id);
            }
        }
        foreach ((array) $this->input->post('twg_remove_general_attachment_id') as $attachment_id) {
            $this->pr_model->delete_rfq_attachment((int) $attachment_id);
        }

        $upload_dir = FCPATH . 'uploads/procurement_request/twg_review_attachments/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0777, true);
        }

        if (!empty($_FILES['twg_item_files']) && is_array($_FILES['twg_item_files']['name'])) {
            foreach ((array) $_FILES['twg_item_files']['name'] as $pr_item_id => $names) {
                $pr_item_id = (int) $pr_item_id;
                $names = (array) $names;
                $tmp_names = (array) ($_FILES['twg_item_files']['tmp_name'][$pr_item_id] ?? []);
                $errors = (array) ($_FILES['twg_item_files']['error'][$pr_item_id] ?? []);

                foreach ($names as $index => $name) {
                    if (empty($name) || !isset($tmp_names[$index]) || (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                        continue;
                    }

                    $extension = pathinfo($name, PATHINFO_EXTENSION);
                    $stored_name = 'twg_review_' . $rfq_id . '_' . $pr_item_id . '_' . time() . '_' . $index . ($extension ? '.' . $extension : '');
                    $target = $upload_dir . $stored_name;
                    if (@move_uploaded_file($tmp_names[$index], $target)) {
                        $this->pr_model->add_rfq_twg_item_attachment($rfq_id, $pr_item_id, [
                            'file_name' => $name,
                            'stored_name' => $stored_name,
                            'file_path' => 'uploads/procurement_request/twg_review_attachments/' . $stored_name,
                            'attachment_type' => 'file',
                            'uploaded_by' => get_staff_user_id(),
                        ]);
                    }
                }
            }
        }

        foreach ((array) $this->input->post('twg_item_urls') as $pr_item_id => $urls) {
            foreach ((array) $urls as $index => $url) {
                $url = trim((string) $url);
                if ($url === '') {
                    continue;
                }
                if (!preg_match('#^https?://#i', $url)) {
                    $url = 'https://' . ltrim($url, '/');
                }
                $this->pr_model->add_rfq_twg_item_attachment($rfq_id, (int) $pr_item_id, [
                    'file_name' => 'TWG external link #' . ($index + 1),
                    'stored_name' => '',
                    'file_path' => '',
                    'attachment_type' => 'url',
                    'source_url' => $url,
                    'uploaded_by' => get_staff_user_id(),
                ]);
            }
        }

        if (!empty($_FILES['twg_general_files']) && !empty($_FILES['twg_general_files']['name'])) {
            $general_dir = FCPATH . 'uploads/procurement_request/rfq_attachments/';
            if (!is_dir($general_dir)) {
                @mkdir($general_dir, 0777, true);
            }

            $names = (array) $_FILES['twg_general_files']['name'];
            $tmp_names = (array) $_FILES['twg_general_files']['tmp_name'];
            $errors = (array) $_FILES['twg_general_files']['error'];
            foreach ($names as $index => $name) {
                if (empty($name) || !isset($tmp_names[$index]) || (int) ($errors[$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    continue;
                }
                $extension = pathinfo($name, PATHINFO_EXTENSION);
                $stored_name = 'twg_general_' . $rfq_id . '_' . time() . '_' . $index . ($extension ? '.' . $extension : '');
                $target = $general_dir . $stored_name;
                if (@move_uploaded_file($tmp_names[$index], $target)) {
                    $this->pr_model->add_rfq_attachment($rfq_id, [
                        'category' => 'twg_general',
                        'file_name' => $name,
                        'stored_name' => $stored_name,
                        'file_path' => 'uploads/procurement_request/rfq_attachments/' . $stored_name,
                        'attachment_type' => 'file',
                        'uploaded_by' => get_staff_user_id(),
                    ]);
                }
            }
        }

        foreach ((array) $this->input->post('twg_general_urls') as $index => $url) {
            $url = trim((string) $url);
            if ($url === '') {
                continue;
            }
            if (!preg_match('#^https?://#i', $url)) {
                $url = 'https://' . ltrim($url, '/');
            }
            $this->pr_model->add_rfq_attachment($rfq_id, [
                'category' => 'twg_general',
                'file_name' => 'TWG general link #' . ($index + 1),
                'stored_name' => '',
                'file_path' => '',
                'attachment_type' => 'url',
                'source_url' => $url,
                'uploaded_by' => get_staff_user_id(),
            ]);
        }
    }

    protected function is_assigned_to_current_step(array $snapshot)
    {
        $current = $snapshot['current_workflow_step'] ?? null;
        if (!$current) {
            return false;
        }
        $staff_id = (int) get_staff_user_id();
        $assigned = array_map('intval', (array) ($current->assigned_user_ids ?? []));
        return in_array($staff_id, $assigned, true);
    }

    protected function assert_module_access()
    {
        if (!pr_staff_has_module_access()) {
            access_denied('procurement_request');
        }
    }

    protected function assert_twg_review_queue_access($staff_id)
    {
        $staff_id = (int) $staff_id;
        if (pr_staff_has_module_access($staff_id)) {
            return;
        }

        if ($staff_id > 0 && count((array) $this->pr_model->get_twg_review_requests_for_staff($staff_id)) > 0) {
            return;
        }

        access_denied('procurement_request');
    }

    protected function get_vendor_registry_return_url($source = 'get')
    {
        $value = $source === 'post'
            ? trim((string) $this->input->post('return_url'))
            : trim((string) $this->input->get('return_url'));

        if ($value === '') {
            return '';
        }

        $decoded = rawurldecode($value);
        return preg_match('#^https?://#i', $decoded) ? '' : $decoded;
    }

    protected function build_vendor_registry_query_suffix($return_url = '', $pr_id = 0, $mode_id = 0, $prefill_company_name = '', $next_action = '', array $extra = [])
    {
        $query = array_merge([
            'return_url' => $return_url !== '' ? rawurlencode($return_url) : '',
            'pr_id' => (int) $pr_id > 0 ? (int) $pr_id : null,
            'mode_of_procurement_id' => (int) $mode_id > 0 ? (int) $mode_id : null,
            'prefill_company_name' => trim((string) $prefill_company_name) !== '' ? trim((string) $prefill_company_name) : null,
            'next_action' => trim((string) $next_action) !== '' ? trim((string) $next_action) : null,
        ], $extra);

        $query = array_filter($query, function ($value) {
            return $value !== '' && $value !== null;
        });

        return empty($query) ? '' : ('?' . http_build_query($query));
    }

    protected function build_vendor_registry_requirement_context()
    {
        $pr_id = (int) $this->input->get('pr_id');
        $mode_id = (int) $this->input->get('mode_of_procurement_id');
        $procurement_mode_label = '';
        $requirements = [];
        $required_requirements = [];
        $all_active_requirements = [];

        if ($pr_id > 0 && method_exists($this->pr_model, 'get_request')) {
            $pr = $this->pr_model->get_request($pr_id);
            if ($pr) {
                $resolved_mode_id = (int) (($pr->final_mode_of_procurement_id ?? 0) ?: ($pr->mode_of_procurement_id ?? 0) ?: 0);
                if ($resolved_mode_id > 0) {
                    $mode_id = $resolved_mode_id;
                }
            }
        }

        if ($mode_id > 0) {
            foreach ((array) $this->procurement_model->get_procurement_modes(false) as $mode_row) {
                if ((int) ($mode_row['id'] ?? 0) === $mode_id) {
                    $procurement_mode_label = (string) ($mode_row['name'] ?? '');
                    break;
                }
            }

            foreach ((array) $this->procurement_model->get_mode_documentary_requirements($mode_id, true) as $row) {
                $all_active_requirements[] = $row;
                if (!empty($row['is_required_for_vendor_quotation'])) {
                    $required_requirements[] = $row;
                }
            }

            $requirements = !empty($required_requirements) ? $required_requirements : $all_active_requirements;
        }

        return [
            'originating_pr_id' => $pr_id,
            'procurement_mode_id' => $mode_id,
            'procurement_mode_label' => $procurement_mode_label,
            'rfq_required_vendor_documents' => $requirements,
            'rfq_requirement_filter_mode' => !empty($required_requirements) ? 'required_only' : (!empty($all_active_requirements) ? 'all_active_fallback' : 'none'),
        ];
    }

    protected function get_rfq_procurement_requirement_context($pr, $rfq = null)
    {
        $mode_id = (int) (($pr->final_mode_of_procurement_id ?? 0) ?: ($pr->mode_of_procurement_id ?? 0) ?: ($rfq->mode_of_procurement_id ?? 0) ?: 0);
        $requirements = [];
        $required_requirements = [];
        $all_active_requirements = [];

        if ($mode_id > 0) {
            foreach ((array) $this->procurement_model->get_mode_documentary_requirements($mode_id, true) as $row) {
                $all_active_requirements[] = (object) $row;
                if (!empty($row['is_required_for_vendor_quotation'])) {
                    $required_requirements[] = (object) $row;
                }
            }

            $requirements = !empty($required_requirements) ? $required_requirements : $all_active_requirements;
        }

        return [
            'mode_id' => $mode_id,
            'requirements' => $requirements,
            'filter_mode' => !empty($required_requirements) ? 'required_only' : (!empty($all_active_requirements) ? 'all_active_fallback' : 'none'),
        ];
    }

    protected function build_rfq_documentary_compliance_data($pr, $rfq, array $quotations = [])
    {
        $context = $this->get_rfq_procurement_requirement_context($pr, $rfq);
        $requirements = (array) ($context['requirements'] ?? []);
        $links_map = [];
        $status_map = [];
        $version_options_map = [];
        $summary_rows = [];

        foreach ($quotations as $quotation) {
            $quotation_id = (int) ($quotation->id ?? 0);
            $vendor_id = (int) ($quotation->vendor_id ?? 0);
            $links_map[$quotation_id] = [];
            $status_map[$quotation_id] = [];

            if ($vendor_id <= 0) {
                continue;
            }

            $vendor_requirement_documents = $this->pr_model->get_vendor_documents_requirement_map($vendor_id, false);
            $vendor_summary = [
                'quotation_id' => $quotation_id,
                'vendor_id' => $vendor_id,
                'vendor_name' => (string) ($quotation->company_name ?? 'Vendor'),
                'valid_count' => 0,
                'missing_count' => 0,
                'expired_count' => 0,
                'inactive_count' => 0,
                'rows' => [],
            ];

            foreach ($requirements as $requirement) {
                $requirement_id = (int) ($requirement->id ?? 0);
                $document = $vendor_requirement_documents[$requirement_id] ?? null;
                $current_version_rows = [];
                if ($document) {
                    $current_version_rows = $this->pr_model->get_vendor_document_versions_map([(int) ($document->id ?? 0)]);
                }
                $version_rows = array_values($current_version_rows[(int) ($document->id ?? 0)] ?? []);
                $version_options_map[$vendor_id][$requirement_id] = array_map(function ($version) use ($document) {
                    return [
                        'version_id' => (int) ($version->id ?? 0),
                        'file_name' => (string) ($version->file_name ?? 'Document'),
                        'registration_date' => (string) ($version->registration_date ?? ($document->registration_date ?? '')),
                        'expiration_date' => (string) ($version->expiration_date ?? ($document->expiration_date ?? '')),
                        'is_current' => !empty($version->is_current),
                    ];
                }, $version_rows);

                $status_row = [
                    'requirement_id' => $requirement_id,
                    'status' => 'missing',
                    'status_text' => 'Missing',
                    'message' => 'No mapped vendor document yet.',
                    'vendor_document_id' => 0,
                    'version_id' => 0,
                    'document_name' => '',
                    'registration_date' => '',
                    'expiration_date' => '',
                ];

                if ($document) {
                    $status_row = [
                        'requirement_id' => $requirement_id,
                        'status' => (string) ($document->status ?? 'missing'),
                        'status_text' => (string) ($document->status_text ?? 'Missing'),
                        'message' => (string) ($document->status_message ?? 'No mapped vendor document yet.'),
                        'vendor_document_id' => (int) ($document->id ?? 0),
                        'version_id' => (int) ($document->version_id ?? 0),
                        'document_name' => (string) ($document->document_name ?? ''),
                        'registration_date' => (string) ($document->registration_date ?? ''),
                        'expiration_date' => (string) ($document->expiration_date ?? ''),
                    ];
                    $links_map[$quotation_id][] = (object) [
                        'requirement_id' => $requirement_id,
                        'vendor_document_id' => (int) ($document->id ?? 0),
                        'version_id' => (int) ($document->version_id ?? 0),
                    ];
                }

                $status_map[$quotation_id][] = $status_row;
                $vendor_summary['rows'][] = array_merge($status_row, [
                    'requirement_text' => (string) ($requirement->requirement_text ?? 'Requirement'),
                ]);

                if ($status_row['status'] === 'valid') {
                    $vendor_summary['valid_count']++;
                } elseif ($status_row['status'] === 'expired') {
                    $vendor_summary['expired_count']++;
                } elseif ($status_row['status'] === 'inactive') {
                    $vendor_summary['inactive_count']++;
                } else {
                    $vendor_summary['missing_count']++;
                }
            }

            $summary_rows[] = $vendor_summary;
        }

        return [
            'requirements' => $requirements,
            'links_map' => $links_map,
            'status_map' => $status_map,
            'version_options_map' => $version_options_map,
            'summary_rows' => $summary_rows,
            'mode_id' => (int) ($context['mode_id'] ?? 0),
        ];
    }

    protected function assert_vendor_registry_access()
    {
        if (is_admin() || $this->is_bac_user()) {
            return;
        }

        $profile = $this->pr_model->get_staff_rfq_permission_profile((int) get_staff_user_id());
        $role_code = trim((string) ($profile['role_code'] ?? ''));
        $office_key = trim((string) ($profile['office_key'] ?? ''));

        if (in_array($role_code, ['buyer', 'buyers_clerk'], true) || in_array($office_key, ['procurement_office', 'bac_secretariat_office'], true)) {
            return;
        }

        access_denied('procurement_request');
    }

    protected function assert_bac_access()
    {
        if (!$this->is_bac_user()) {
            access_denied('procurement_request');
        }
    }
}
