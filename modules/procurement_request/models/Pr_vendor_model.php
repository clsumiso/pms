<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_vendor_model extends CI_Model
{
    protected $vendor_document_soft_delete_supported;
    protected $vendor_document_version_soft_delete_supported;

    protected function write_vendor_delete_trace($message)
    {
        $path = APPPATH . 'logs/codex_delete_trace.txt';
        @file_put_contents($path, '[' . date('Y-m-d H:i:s') . '] ' . $message . PHP_EOL, FILE_APPEND);
    }

    protected function get_vendor_table()
    {
        return db_prefix() . 'pr_vendors';
    }

    protected function get_vendor_contacts_table()
    {
        return db_prefix() . 'pr_vendors_contacts';
    }

    protected function get_vendor_documents_table()
    {
        return db_prefix() . 'pr_vendor_documents';
    }

    protected function get_vendor_document_versions_table()
    {
        return db_prefix() . 'pr_vendor_document_versions';
    }

    protected function supports_vendor_document_soft_delete()
    {
        if ($this->vendor_document_soft_delete_supported !== null) {
            return $this->vendor_document_soft_delete_supported;
        }

        $table = $this->get_vendor_documents_table();
        $this->vendor_document_soft_delete_supported = $this->db->table_exists($table)
            && $this->db->field_exists('is_deleted', $table)
            && $this->db->field_exists('deleted_at', $table)
            && $this->db->field_exists('deleted_by', $table);

        return $this->vendor_document_soft_delete_supported;
    }

    protected function supports_vendor_document_version_soft_delete()
    {
        if ($this->vendor_document_version_soft_delete_supported !== null) {
            return $this->vendor_document_version_soft_delete_supported;
        }

        $table = $this->get_vendor_document_versions_table();
        $this->vendor_document_version_soft_delete_supported = $this->db->table_exists($table)
            && $this->db->field_exists('is_deleted', $table)
            && $this->db->field_exists('deleted_at', $table)
            && $this->db->field_exists('deleted_by', $table);

        return $this->vendor_document_version_soft_delete_supported;
    }

    protected function current_vendor_document_version_join_clause()
    {
        $clause = 'v.vendor_document_id = d.id AND v.is_current = 1';
        if ($this->supports_vendor_document_version_soft_delete()) {
            $clause .= ' AND v.is_deleted = 0';
        }

        return $clause;
    }

    protected function apply_vendor_document_not_deleted_filter($alias = 'd')
    {
        if ($this->supports_vendor_document_soft_delete()) {
            $this->db->where($alias . '.is_deleted', 0);
        }
    }

    /**
     * Updated for the Vendor Registry workspace: paginates vendor rows for the main list screen.
     */
    public function get_vendors_paginated($filters = [])
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per_page = max(1, min(100, (int) ($filters['per_page'] ?? 15)));
        $offset = ($page - 1) * $per_page;
        $sort_by = $this->normalize_vendor_sort_by($filters['sort_by'] ?? 'company_name');
        $sort_order = $this->normalize_sort_order($filters['sort_order'] ?? 'asc');

        $this->db->from($this->get_vendor_table() . ' v')
            ->join($this->get_vendor_contacts_table() . ' primary_contact', 'primary_contact.vendor_id = v.id AND primary_contact.is_primary = 1', 'left');
        $this->apply_vendor_filters($filters);

        $total = (int) $this->db->count_all_results('', false);

        $rows = $this->db->select($this->get_vendor_select_columns('v'))
            ->order_by($this->get_vendor_sort_column($sort_by), strtoupper($sort_order), false)
            ->order_by('v.id', 'DESC')
            ->limit($per_page, $offset)
            ->get()
            ->result_object();

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
            'sort_by' => $sort_by,
            'sort_order' => $sort_order,
        ];
    }

    /**
     * Updated for the Vendor Registry workspace: loads vendor rows without pagination when a full list is needed.
     */
    public function get_vendors($filters = [])
    {
        return $this->get_vendors_paginated(array_merge($filters, ['page' => 1, 'per_page' => 1000]))['rows'];
    }

    /**
     * Updated for the Vendor Registry workspace: loads one vendor record with normalized company and primary-contact fields.
     */
    public function get_vendor($id)
    {
        return $this->db->select($this->get_vendor_select_columns('v'))
            ->from($this->get_vendor_table() . ' v')
            ->join($this->get_vendor_contacts_table() . ' primary_contact', 'primary_contact.vendor_id = v.id AND primary_contact.is_primary = 1', 'left')
            ->where('v.id', (int) $id)
            ->get()
            ->row_object();
    }

    /**
     * Created for the Vendor Registry workspace: loads normalized contact rows for a vendor.
     */
    public function get_vendor_contacts($vendor_id, $active_only = false)
    {
        $this->db->from($this->get_vendor_contacts_table())
            ->where('vendor_id', (int) $vendor_id)
            ->order_by('is_primary', 'DESC')
            ->order_by('contact_name', 'ASC');

        if ($active_only) {
            $this->db->where('is_active', 1);
        }

        return $this->db->get()->result_object();
    }

    /**
     * Updated for the Vendor Registry workspace: groups vendor product history for summary screens.
     */
    public function get_vendor_product_history($vendor_id = null)
    {
        if ($vendor_id) {
            $this->db->where('vp.vendor_id', (int) $vendor_id);
        }

        $rows = $this->db->select('vp.*, ' . $this->get_vendor_name_column('v') . ' AS company_name', false)
            ->from(db_prefix() . 'pr_vendor_products vp')
            ->join($this->get_vendor_table() . ' v', 'v.id = vp.vendor_id', 'left')
            ->order_by('vp.last_offered_at', 'DESC')
            ->order_by('vp.product_name', 'ASC')
            ->get()
            ->result_object();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->vendor_id][] = $row;
        }

        return $vendor_id ? ($grouped[$vendor_id] ?? []) : $grouped;
    }

    /**
     * Created for the Vendor Registry workspace: paginates one vendor's offered-product history.
     */
    public function get_vendor_products_paginated($vendor_id, $filters = [])
    {
        $vendor_id = (int) $vendor_id;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per_page = max(1, min(100, (int) ($filters['per_page'] ?? 15)));
        $offset = ($page - 1) * $per_page;
        $search = trim((string) ($filters['search'] ?? ''));
        $sort_by = $this->normalize_product_sort_by($filters['sort_by'] ?? 'last_offered_at');
        $sort_order = $this->normalize_sort_order($filters['sort_order'] ?? 'desc');

        $this->db->from(db_prefix() . 'pr_vendor_products vp')
            ->where('vp.vendor_id', $vendor_id);

        if ($search !== '') {
            $this->db->group_start()
                ->like('vp.product_name', $search)
                ->or_like('vp.specification', $search)
                ->or_like('vp.offer_history_notes', $search)
                ->group_end();
        }

        $total = (int) $this->db->count_all_results('', false);

        $rows = $this->db->select('vp.*, ' . $this->get_vendor_name_column('v') . ' AS company_name', false)
            ->join($this->get_vendor_table() . ' v', 'v.id = vp.vendor_id', 'left')
            ->order_by($this->get_product_sort_column($sort_by), strtoupper($sort_order), false)
            ->order_by('vp.id', 'DESC')
            ->limit($per_page, $offset)
            ->get()
            ->result_object();

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
            'sort_by' => $sort_by,
            'sort_order' => $sort_order,
        ];
    }

    /**
     * Created for the Vendor Registry workspace: maps vendor products to PR records through quotation history.
     */
    public function get_vendor_product_pr_references($vendor_id, array $product_names)
    {
        $vendor_id = (int) $vendor_id;
        $product_names = array_values(array_unique(array_filter(array_map('trim', $product_names))));
        if ($vendor_id <= 0 || empty($product_names)) {
            return [];
        }

        $rows = $this->db->select('qi.offer_description AS product_name, pr.id AS pr_id, pr.pr_number, pr.procurement_type, q.id AS quotation_id, q.quotation_number, q.quoted_at', false)
            ->from(db_prefix() . 'pr_vendor_quotation_items qi')
            ->join(db_prefix() . 'pr_vendor_quotations q', 'q.id = qi.quotation_id', 'inner')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'left')
            ->where('q.vendor_id', $vendor_id)
            ->where_in('qi.offer_description', $product_names)
            ->order_by('q.quoted_at', 'DESC')
            ->order_by('pr.id', 'DESC')
            ->get()
            ->result_object();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[trim((string) ($row->product_name ?? ''))][] = $row;
        }

        return $grouped;
    }

    /**
     * Updated for the Vendor Registry workspace: summarizes vendor participation across RFQ quotation activity.
     */
    public function get_vendor_participation_summary()
    {
        $rows = $this->db->select('q.vendor_id, COUNT(DISTINCT q.id) AS quotation_count, COUNT(DISTINCT rfq.pr_id) AS pr_count, MAX(q.quoted_at) AS latest_quoted_at, GROUP_CONCAT(DISTINCT COALESCE(pr.pr_number, CONCAT("PR#", pr.id)) ORDER BY pr.id DESC SEPARATOR ", ") AS pr_references', false)
            ->from(db_prefix() . 'pr_vendor_quotations q')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'left')
            ->group_by('q.vendor_id')
            ->get()
            ->result_object();

        $summary = [];
        foreach ($rows as $row) {
            $summary[$row->vendor_id] = $row;
        }

        return $summary;
    }

    /**
     * Updated for the Vendor Registry workspace: returns per-vendor PR participation rows.
     */
    public function get_vendor_participation_details($vendor_id = null)
    {
        if ($vendor_id) {
            $this->db->where('q.vendor_id', (int) $vendor_id);
        }

        $rows = $this->db->select('q.vendor_id, pr.id AS pr_id, pr.pr_number, pr.procurement_type, pr.current_stage, q.id AS quotation_id, q.quotation_number, q.quoted_at, a.vendor_id AS award_vendor_id, a.award_status, po.vendor_id AS po_vendor_id, po.status AS po_status, po.po_number, po.po_date', false)
            ->from(db_prefix() . 'pr_vendor_quotations q')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'left')
            ->join(db_prefix() . 'pr_awards a', 'a.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'pr_purchase_orders po', 'po.pr_id = pr.id', 'left')
            ->order_by('q.quoted_at', 'DESC')
            ->order_by('pr.id', 'DESC')
            ->get()
            ->result_object();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->vendor_id][] = $row;
        }

        return $vendor_id ? ($grouped[$vendor_id] ?? []) : $grouped;
    }

    /**
     * Created for the Vendor Registry workspace: returns one vendor's searchable participation rows with award/PO tags.
     */
    public function get_vendor_participation_table($vendor_id, $filters = [])
    {
        $vendor_id = (int) $vendor_id;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per_page = max(1, min(100, (int) ($filters['per_page'] ?? 10)));
        $offset = ($page - 1) * $per_page;
        $search = trim((string) ($filters['search'] ?? ''));
        $sort_by = $this->normalize_participation_sort_by($filters['sort_by'] ?? 'pr_number');
        $sort_order = $this->normalize_sort_order($filters['sort_order'] ?? 'desc');

        $this->db->from(db_prefix() . 'pr_vendor_quotations q')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'left')
            ->join(db_prefix() . 'pr_awards a', 'a.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'pr_purchase_orders po', 'po.pr_id = pr.id', 'left')
            ->where('q.vendor_id', $vendor_id);

        if ($search !== '') {
            $this->db->group_start()
                ->like('pr.pr_number', $search)
                ->or_like('q.quotation_number', $search)
                ->or_like('po.po_number', $search)
                ->or_like('pr.procurement_type', $search)
                ->group_end();
        }

        $total = (int) $this->db->count_all_results('', false);

        $rows = $this->db->select('q.vendor_id, pr.id AS pr_id, pr.pr_number, pr.procurement_type, pr.current_stage, q.id AS quotation_id, q.quotation_number, q.quoted_at, a.vendor_id AS award_vendor_id, a.award_status, po.vendor_id AS po_vendor_id, po.status AS po_status, po.po_number, po.po_date', false)
            ->order_by($this->get_participation_sort_column($sort_by), strtoupper($sort_order), false)
            ->order_by('pr.id', 'DESC')
            ->limit($per_page, $offset)
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $row->status_tags = $this->build_vendor_participation_tags($row);
        }

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
            'sort_by' => $sort_by,
            'sort_order' => $sort_order,
        ];
    }

    /**
     * Updated for the Vendor Registry workspace: creates or updates a vendor record and its contacts.
     */
    public function save_vendor(array $data, $id = null)
    {
        $payload = [
            'email' => trim((string) ($data['email'] ?? '')),
            'contact_number' => trim((string) ($data['contact_number'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'tin' => trim((string) ($data['tin'] ?? '')),
            'vendor_type' => trim((string) ($data['vendor_type'] ?? 'general')),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $vendor_table = $this->get_vendor_table();
        $vendor_name_column = $this->db->field_exists('company_name', $vendor_table) ? 'company_name' : 'vendor_name';
        $payload[$vendor_name_column] = trim((string) ($data['company_name'] ?? ''));

        if ($this->db->field_exists('contact_person', $vendor_table)) {
            $payload['contact_person'] = trim((string) ($data['contact_person'] ?? ''));
        }
        if ($this->db->field_exists('service_channel', $vendor_table)) {
            $payload['service_channel'] = trim((string) ($data['service_channel'] ?? ''));
        }
        if ($this->db->field_exists('inside_clsu', $vendor_table)) {
            $payload['inside_clsu'] = trim((string) ($data['vendor_type'] ?? '')) === 'inside_clsu' ? 1 : 0;
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($vendor_table, $payload);
            $vendor_id = (int) $id;
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert($vendor_table, $payload);
            $vendor_id = (int) $this->db->insert_id();
        }

        $contacts = isset($data['contacts']) && is_array($data['contacts']) ? $data['contacts'] : [];
        if (empty($contacts)) {
            $contacts[] = [
                'contact_name' => trim((string) ($data['contact_person'] ?? '')),
                'email' => trim((string) ($data['email'] ?? '')),
                'contact_number' => trim((string) ($data['contact_number'] ?? '')),
                'is_primary' => 1,
                'is_active' => 1,
            ];
        }

        $this->replace_vendor_contacts($vendor_id, $contacts);
        $this->sync_vendor_summary_contact($vendor_id);

        return $vendor_id;
    }

    /**
     * Updated for the Vendor Registry workspace: replaces a vendor's contact rows in one save.
     */
    public function replace_vendor_contacts($vendor_id, array $contacts)
    {
        $vendor_id = (int) $vendor_id;
        if ($vendor_id <= 0) {
            return;
        }

        $table = $this->get_vendor_contacts_table();
        $this->db->where('vendor_id', $vendor_id)->delete($table);

        $normalized_contacts = [];
        foreach ($contacts as $contact) {
            $contact_name = trim((string) ($contact['contact_name'] ?? ''));
            $email = trim((string) ($contact['email'] ?? ''));
            $contact_number = trim((string) ($contact['contact_number'] ?? ''));
            $position_title = trim((string) ($contact['position_title'] ?? ''));
            $notes = trim((string) ($contact['notes'] ?? ''));
            $is_active = isset($contact['is_active']) ? (int) !empty($contact['is_active']) : 1;

            if ($contact_name === '' && $email === '' && $contact_number === '') {
                continue;
            }

            $normalized_contacts[] = [
                'vendor_id' => $vendor_id,
                'contact_name' => $contact_name !== '' ? $contact_name : 'Vendor Contact',
                'position_title' => $position_title,
                'email' => $email,
                'contact_number' => $contact_number,
                'is_primary' => !empty($contact['is_primary']) ? 1 : 0,
                'is_active' => $is_active,
                'notes' => $notes,
                'created_at' => date('Y-m-d H:i:s'),
            ];
        }

        if (empty($normalized_contacts)) {
            return;
        }

        $has_primary = false;
        foreach ($normalized_contacts as $contact) {
            if (!empty($contact['is_primary'])) {
                $has_primary = true;
                break;
            }
        }
        if (!$has_primary) {
            $normalized_contacts[0]['is_primary'] = 1;
        }

        foreach ($normalized_contacts as $contact) {
            $this->db->insert($table, $contact);
        }
    }

    /**
     * Created for the Vendor Registry workspace: paginates vendor-owned document rows with current-version metadata.
     */
    public function get_vendor_documents_paginated($vendor_id, $filters = [])
    {
        $this->deactivate_expired_vendor_documents((int) $vendor_id);

        $vendor_id = (int) $vendor_id;
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per_page = max(1, min(100, (int) ($filters['per_page'] ?? 10)));
        $offset = ($page - 1) * $per_page;
        $search = trim((string) ($filters['search'] ?? ''));

        $this->db->from($this->get_vendor_documents_table() . ' d')
            ->join($this->get_vendor_document_versions_table() . ' v', $this->current_vendor_document_version_join_clause(), 'left')
            ->where('d.vendor_id', $vendor_id);
        $this->apply_vendor_document_not_deleted_filter('d');

        if ($search !== '') {
            $this->db->group_start()
                ->like('d.document_name', $search)
                ->or_like('d.remarks', $search)
                ->or_like('v.file_name', $search)
                ->group_end();
        }

        $total = (int) $this->db->count_all_results('', false);

        $rows = $this->db->select('d.*, v.id AS version_id, v.version_no, v.file_name, v.stored_name, v.file_path, v.mime_type, COALESCE(v.registration_date, d.registration_date) AS registration_date, COALESCE(v.expiration_date, d.expiration_date) AS expiration_date, v.remarks AS version_remarks, v.uploaded_by, v.uploaded_at, v.is_current', false)
            ->order_by('d.updated_at', 'DESC')
            ->order_by('d.id', 'DESC')
            ->limit($per_page, $offset)
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $status = $this->build_vendor_document_status_payload($row);
            $row->status = $status['status'];
            $row->status_text = $status['status_text'];
            $row->status_message = $status['message'];
        }

        return [
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
        ];
    }

    /**
     * Created for the Vendor Registry workspace: loads current-document rows for a vendor without pagination.
     */
    public function get_vendor_documents($vendor_id, $active_only = false)
    {
        $result = $this->get_vendor_documents_paginated($vendor_id, ['page' => 1, 'per_page' => 1000]);
        $rows = $result['rows'];

        if (!$active_only) {
            return $rows;
        }

        return array_values(array_filter($rows, function ($row) {
            return !empty($row->is_active);
        }));
    }

    /**
     * Created for the Vendor Registry workspace: loads one vendor document for edit screens.
     */
    public function get_vendor_document_for_vendor($vendor_id, $vendor_document_id)
    {
        $this->deactivate_expired_vendor_documents((int) $vendor_id);

        $row = $this->db->select('d.*, v.id AS version_id, v.version_no, v.file_name, v.stored_name, v.file_path, v.mime_type, COALESCE(v.registration_date, d.registration_date) AS registration_date, COALESCE(v.expiration_date, d.expiration_date) AS expiration_date, v.remarks AS version_remarks, v.uploaded_by, v.uploaded_at, v.is_current', false)
            ->from($this->get_vendor_documents_table() . ' d')
            ->join($this->get_vendor_document_versions_table() . ' v', $this->current_vendor_document_version_join_clause(), 'left')
            ->where('d.vendor_id', (int) $vendor_id)
            ->where('d.id', (int) $vendor_document_id);
        $this->apply_vendor_document_not_deleted_filter('d');
        $row = $this->db->get()->row_object();

        if ($row) {
            $status = $this->build_vendor_document_status_payload($row);
            $row->status = $status['status'];
            $row->status_text = $status['status_text'];
            $row->status_message = $status['message'];
        }

        return $row;
    }

    /**
     * Created for the Vendor Registry workspace: loads all version rows for one vendor document.
     */
    public function get_vendor_document_versions($vendor_document_id)
    {
        $this->db->from($this->get_vendor_document_versions_table())
            ->where('vendor_document_id', (int) $vendor_document_id);

        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }

        return $this->db->order_by('version_no', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result_object();
    }

    public function get_vendor_document_versions_with_deleted($vendor_document_id)
    {
        $rows = $this->db->from($this->get_vendor_document_versions_table())
            ->where('vendor_document_id', (int) $vendor_document_id)
            ->order_by('version_no', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result_object();

        return $rows;
    }

    /**
     * Created for the Vendor Registry workspace: loads version rows grouped by vendor document id.
     */
    public function get_vendor_document_versions_map(array $vendor_document_ids)
    {
        $vendor_document_ids = array_values(array_unique(array_filter(array_map('intval', $vendor_document_ids))));
        if (empty($vendor_document_ids)) {
            return [];
        }

        $rows = $this->db->from($this->get_vendor_document_versions_table())
            ->where_in('vendor_document_id', $vendor_document_ids);

        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }

        $rows = $this->db->order_by('vendor_document_id', 'ASC')
            ->order_by('version_no', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->vendor_document_id ?? 0)][] = $row;
        }

        return $map;
    }

    public function get_vendor_document_versions_map_with_deleted(array $vendor_document_ids)
    {
        $vendor_document_ids = array_values(array_unique(array_filter(array_map('intval', $vendor_document_ids))));
        if (empty($vendor_document_ids)) {
            return [];
        }

        $rows = $this->db->from($this->get_vendor_document_versions_table())
            ->where_in('vendor_document_id', $vendor_document_ids)
            ->order_by('vendor_document_id', 'ASC')
            ->order_by('version_no', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->vendor_document_id ?? 0)][] = $row;
        }

        return $map;
    }

    /**
     * Created for the Vendor Registry workspace: creates or updates one logical vendor document record.
     */
    public function save_vendor_document(array $data, $vendor_document_id = null)
    {
        // Updated for Vendor Registry stability: fail loudly when the vendor document record is rejected by the database.
        $requirement_id = !empty($data['requirement_id']) ? (int) $data['requirement_id'] : null;
        $payload = [
            'vendor_id' => (int) ($data['vendor_id'] ?? 0),
            'requirement_id' => $requirement_id > 0 ? $requirement_id : null,
            'document_name' => trim((string) ($data['document_name'] ?? '')),
            'has_registration_date' => !empty($data['has_registration_date']) ? 1 : 0,
            'has_expiration_date' => !empty($data['has_expiration_date']) ? 1 : 0,
            'registration_date' => !empty($data['registration_date']) ? $data['registration_date'] : null,
            'expiration_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($vendor_document_id) {
            $this->db->where('id', (int) $vendor_document_id)->update($this->get_vendor_documents_table(), $payload);
            if ($this->db->error()['code']) {
                throw new RuntimeException('Unable to update vendor document: ' . $this->db->error()['message']);
            }
            $this->sync_vendor_document_expiration_state((int) $vendor_document_id);
            return (int) $vendor_document_id;
        }

        $payload['created_by'] = !empty($data['created_by']) ? (int) $data['created_by'] : null;
        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($this->get_vendor_documents_table(), $payload);
        if ($this->db->error()['code']) {
            throw new RuntimeException('Unable to create vendor document: ' . $this->db->error()['message']);
        }

        $vendor_document_id = (int) $this->db->insert_id();
        $this->sync_vendor_document_expiration_state($vendor_document_id);

        return $vendor_document_id;
    }

    public function get_vendor_documents_requirement_map($vendor_id, $active_only = false)
    {
        $rows = $this->get_vendor_documents($vendor_id, $active_only);
        $map = [];
        foreach ($rows as $row) {
            $requirement_id = (int) ($row->requirement_id ?? 0);
            if ($requirement_id <= 0) {
                continue;
            }
            $map[$requirement_id] = $row;
        }

        return $map;
    }

    public function map_vendor_document_to_requirement($vendor_id, $vendor_document_id, $requirement_id)
    {
        $vendor_id = (int) $vendor_id;
        $vendor_document_id = (int) $vendor_document_id;
        $requirement_id = (int) $requirement_id;
        if ($vendor_id <= 0 || $vendor_document_id <= 0 || $requirement_id <= 0) {
            return false;
        }

        $document = $this->get_vendor_document_for_vendor($vendor_id, $vendor_document_id);
        if (!$document) {
            return false;
        }

        $table = $this->get_vendor_documents_table();
        $this->db->where('vendor_id', $vendor_id)
            ->where('requirement_id', $requirement_id)
            ->where('id <>', $vendor_document_id)
            ->update($table, [
                'requirement_id' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        $this->db->where('id', $vendor_document_id)->update($table, [
            'requirement_id' => $requirement_id,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        return $this->db->affected_rows() >= 0;
    }

    public function unlink_vendor_requirement_document($vendor_id, $requirement_id)
    {
        $vendor_id = (int) $vendor_id;
        $requirement_id = (int) $requirement_id;
        if ($vendor_id <= 0 || $requirement_id <= 0) {
            return false;
        }

        $this->db->where('vendor_id', $vendor_id)
            ->where('requirement_id', $requirement_id)
            ->update($this->get_vendor_documents_table(), [
                'requirement_id' => null,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Created for the Vendor Registry workspace: appends file versions under one logical vendor document.
     */
    public function append_vendor_document_versions($vendor_document_id, array $versions)
    {
        $vendor_document_id = (int) $vendor_document_id;
        if ($vendor_document_id <= 0 || empty($versions)) {
            return 0;
        }

        $current_version_row = $this->db->select('MAX(version_no) AS max_version', false)
            ->from($this->get_vendor_document_versions_table())
            ->where('vendor_document_id', $vendor_document_id);
        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }
        $current_version_row = $this->db->get()->row();
        $next_version = (int) ($current_version_row->max_version ?? 0) + 1;

        $this->db->where('vendor_document_id', $vendor_document_id);
        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }
        $this->db->update($this->get_vendor_document_versions_table(), ['is_current' => 0]);

        $last_inserted_id = 0;
        $last_index = count($versions) - 1;
        foreach (array_values($versions) as $index => $version) {
            $payload = [
                'vendor_document_id' => $vendor_document_id,
                'version_no' => $next_version + $index,
                'file_name' => trim((string) ($version['file_name'] ?? '')),
                'stored_name' => trim((string) ($version['stored_name'] ?? '')),
                'file_path' => trim((string) ($version['file_path'] ?? '')),
                'mime_type' => trim((string) ($version['mime_type'] ?? '')),
                'registration_date' => !empty($version['registration_date']) ? $version['registration_date'] : null,
                'expiration_date' => !empty($version['expiration_date']) ? $version['expiration_date'] : null,
                'remarks' => trim((string) ($version['remarks'] ?? '')),
                'uploaded_by' => !empty($version['uploaded_by']) ? (int) $version['uploaded_by'] : null,
                'uploaded_at' => date('Y-m-d H:i:s'),
                'is_current' => $index === $last_index ? 1 : 0,
            ];
            $this->db->insert($this->get_vendor_document_versions_table(), $payload);
            $last_inserted_id = (int) $this->db->insert_id();
        }

        $latest_version = end($versions);
        $this->db->where('id', $vendor_document_id)->update($this->get_vendor_documents_table(), [
            'registration_date' => !empty($latest_version['registration_date']) ? $latest_version['registration_date'] : null,
            'expiration_date' => !empty($latest_version['expiration_date']) ? $latest_version['expiration_date'] : null,
            'remarks' => trim((string) ($latest_version['remarks'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->sync_vendor_document_expiration_state($vendor_document_id);

        return $last_inserted_id;
    }

    /**
     * Created for the Vendor Registry workspace: updates date and remarks metadata on the current document version.
     */
    public function update_vendor_document_current_version($vendor_document_id, array $data)
    {
        $document_payload = [
            'registration_date' => !empty($data['registration_date']) ? $data['registration_date'] : null,
            'expiration_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        $this->db->where('id', (int) $vendor_document_id)
            ->update($this->get_vendor_documents_table(), $document_payload);

        $payload = [
            'registration_date' => !empty($data['registration_date']) ? $data['registration_date'] : null,
            'expiration_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            'remarks' => trim((string) ($data['remarks'] ?? '')),
        ];

        $this->db->where('vendor_document_id', (int) $vendor_document_id)
            ->where('is_current', 1);
        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }
        $this->db->update($this->get_vendor_document_versions_table(), $payload);
        $this->sync_vendor_document_expiration_state((int) $vendor_document_id);
    }

    protected function update_vendor_delete_tracking($table, $record_id, $deleted_by = null, array $extra_payload = [])
    {
        $record_id = (int) $record_id;
        if ($record_id <= 0 || !$this->db->table_exists($table)) {
            $this->write_vendor_delete_trace('Model update_vendor_delete_tracking aborted. table=' . $table . ', record_id=' . $record_id);
            log_message('error', 'Vendor delete tracking aborted: invalid record or missing table. table=' . $table . ', record_id=' . $record_id);
            return false;
        }

        $payload = [
            'is_deleted' => 1,
            'deleted_by' => !empty($deleted_by) ? (int) $deleted_by : null,
            'deleted_at' => date('Y-m-d H:i:s'),
        ];

        if ($this->db->field_exists('updated_at', $table)) {
            $payload['updated_at'] = date('Y-m-d H:i:s');
        }

        foreach ($extra_payload as $column => $value) {
            if ($this->db->field_exists($column, $table)) {
                $payload[$column] = $value;
            }
        }

        $this->db->where('id', $record_id)->update($table, $payload);
        $db_error = $this->db->error();
        if (!empty($db_error['code'])) {
            $this->write_vendor_delete_trace('Model update_vendor_delete_tracking query failed. table=' . $table . ', record_id=' . $record_id . ', error=' . $db_error['message']);
            log_message('error', 'Vendor delete tracking query failed. table=' . $table . ', record_id=' . $record_id . ', error=' . $db_error['message']);
            return false;
        }

        $row = $this->db->select('is_deleted, deleted_at', false)
            ->from($table)
            ->where('id', $record_id)
            ->get()
            ->row();

        $verified = $row && (int) ($row->is_deleted ?? 0) === 1 && !empty($row->deleted_at);
        $this->write_vendor_delete_trace('Model update_vendor_delete_tracking verified=' . ($verified ? 'true' : 'false') . '. table=' . $table . ', record_id=' . $record_id . ', is_deleted=' . (int) ($row->is_deleted ?? 0) . ', deleted_at=' . (string) ($row->deleted_at ?? ''));
        log_message('error', 'TRACE vendor delete tracking verification. table=' . $table . ', record_id=' . $record_id . ', verified=' . ($verified ? 'true' : 'false') . ', is_deleted=' . (int) ($row->is_deleted ?? 0) . ', deleted_at=' . (string) ($row->deleted_at ?? ''));

        return $verified;
    }

    protected function update_vendor_delete_tracking_where($table, array $where_conditions, $deleted_by = null, array $extra_payload = [])
    {
        if (!$this->db->table_exists($table) || empty($where_conditions)) {
            $this->write_vendor_delete_trace('Model update_vendor_delete_tracking_where aborted. table=' . $table);
            log_message('error', 'Vendor bulk delete tracking aborted: missing table or empty where conditions. table=' . $table);
            return false;
        }

        $payload = [
            'is_deleted' => 1,
            'deleted_by' => !empty($deleted_by) ? (int) $deleted_by : null,
            'deleted_at' => date('Y-m-d H:i:s'),
        ];

        foreach ($extra_payload as $column => $value) {
            if ($this->db->field_exists($column, $table)) {
                $payload[$column] = $value;
            }
        }

        foreach ($where_conditions as $column => $value) {
            $this->db->where($column, $value);
        }

        $this->db->update($table, $payload);
        $db_error = $this->db->error();
        if (!empty($db_error['code'])) {
            $this->write_vendor_delete_trace('Model update_vendor_delete_tracking_where query failed. table=' . $table . ', error=' . $db_error['message']);
            log_message('error', 'Vendor bulk delete tracking query failed. table=' . $table . ', error=' . $db_error['message']);
            return false;
        }

        $this->write_vendor_delete_trace('Model update_vendor_delete_tracking_where affected_rows=' . $this->db->affected_rows() . '. table=' . $table);
        log_message('error', 'TRACE vendor bulk delete tracking updated. table=' . $table . ', affected_rows=' . $this->db->affected_rows());

        return true;
    }

    public function soft_delete_vendor_document_version($vendor_document_id, $version_id, $deleted_by = null)
    {
        $vendor_document_id = (int) $vendor_document_id;
        $version_id = (int) $version_id;

        $version = $this->db->from($this->get_vendor_document_versions_table())
            ->where('id', $version_id)
            ->where('vendor_document_id', $vendor_document_id);
        if ($this->supports_vendor_document_version_soft_delete()) {
            $this->db->where('is_deleted', 0);
        }
        $version = $this->db->get()->row_object();

        if (!$version) {
            return false;
        }

        if (!$this->update_vendor_delete_tracking($this->get_vendor_document_versions_table(), $version_id, $deleted_by, [
            'is_current' => 0,
        ])) {
            return false;
        }

        $replacement = $this->db->from($this->get_vendor_document_versions_table())
            ->where('vendor_document_id', $vendor_document_id)
            ->where('is_deleted', 0);
        $replacement = $this->db->order_by('version_no', 'DESC')
            ->order_by('id', 'DESC')
            ->get()
            ->row_object();

        $document_payload = [
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($replacement) {
            $this->db->where('vendor_document_id', $vendor_document_id)
                ->where('is_deleted', 0);
            $this->db->update($this->get_vendor_document_versions_table(), ['is_current' => 0]);
            $this->db->where('id', (int) $replacement->id)
                ->update($this->get_vendor_document_versions_table(), ['is_current' => 1]);

            $document_payload['registration_date'] = !empty($replacement->registration_date) ? $replacement->registration_date : null;
            $document_payload['expiration_date'] = !empty($replacement->expiration_date) ? $replacement->expiration_date : null;
            $document_payload['remarks'] = trim((string) ($replacement->remarks ?? ''));
        } else {
            $document_payload['registration_date'] = null;
            $document_payload['expiration_date'] = null;
        }

        $this->db->where('id', $vendor_document_id)->update($this->get_vendor_documents_table(), $document_payload);
        $this->sync_vendor_document_expiration_state($vendor_document_id);

        return true;
    }

    public function soft_delete_vendor_document($vendor_document_id, $deleted_by = null)
    {
        $vendor_document_id = (int) $vendor_document_id;
        if ($vendor_document_id <= 0) {
            $this->write_vendor_delete_trace('Model soft_delete_vendor_document aborted: invalid vendor_document_id=' . $vendor_document_id);
            log_message('error', 'Vendor document soft delete aborted: invalid vendor_document_id=' . $vendor_document_id);
            return false;
        }

        $document = $this->db->from($this->get_vendor_documents_table())
            ->where('id', $vendor_document_id)
            ->where('is_deleted', 0)
            ->get()
            ->row_object();
        if (!$document) {
            $this->write_vendor_delete_trace('Model soft_delete_vendor_document aborted: active document row not found. vendor_document_id=' . $vendor_document_id);
            log_message('error', 'Vendor document soft delete aborted: active document row not found. vendor_document_id=' . $vendor_document_id);
            return false;
        }

        $this->write_vendor_delete_trace('Model soft_delete_vendor_document starting. vendor_document_id=' . $vendor_document_id . ', deleted_by=' . (int) $deleted_by);
        log_message('error', 'TRACE vendor document soft delete starting. vendor_document_id=' . $vendor_document_id . ', deleted_by=' . (int) $deleted_by);

        $versions_table = $this->get_vendor_document_versions_table();
        $documents_table = $this->get_vendor_documents_table();

        $this->db->trans_begin();

        if (!$this->update_vendor_delete_tracking_where($versions_table, [
            'vendor_document_id' => $vendor_document_id,
            'is_deleted' => 0,
        ], $deleted_by, [
            'is_current' => 0,
        ])) {
            $this->write_vendor_delete_trace('Model soft_delete_vendor_document failed on child version update. vendor_document_id=' . $vendor_document_id);
            log_message('error', 'Vendor document soft delete failed while updating child versions. vendor_document_id=' . $vendor_document_id);
            $this->db->trans_rollback();
            return false;
        }

        if (!$this->update_vendor_delete_tracking($documents_table, $vendor_document_id, $deleted_by, [
            'is_active' => 0,
        ])) {
            $this->write_vendor_delete_trace('Model soft_delete_vendor_document failed on parent update. vendor_document_id=' . $vendor_document_id);
            log_message('error', 'Vendor document soft delete failed while updating parent document. vendor_document_id=' . $vendor_document_id);
            $this->db->trans_rollback();
            return false;
        }

        $this->db->trans_commit();
        $this->write_vendor_delete_trace('Model soft_delete_vendor_document committed successfully. vendor_document_id=' . $vendor_document_id);
        log_message('error', 'TRACE vendor document soft delete committed successfully. vendor_document_id=' . $vendor_document_id);

        return true;
    }

    /**
     * Updated for the Vendor Registry workspace: deletes a logical document and all stored versions.
     */
    public function delete_vendor_document($vendor_document_id)
    {
        $document = $this->db->from($this->get_vendor_documents_table())
            ->where('id', (int) $vendor_document_id)
            ->get()
            ->row_object();
        if (!$document) {
            return false;
        }

        foreach ($this->get_vendor_document_versions((int) $vendor_document_id) as $version) {
            if (!empty($version->file_path)) {
                $absolute_path = FCPATH . ltrim((string) $version->file_path, '/\\');
                if (is_file($absolute_path)) {
                    @unlink($absolute_path);
                }
            }
        }

        $this->db->where('vendor_document_id', (int) $vendor_document_id)->delete($this->get_vendor_document_versions_table());
        $this->db->where('id', (int) $vendor_document_id)->delete($this->get_vendor_documents_table());

        return true;
    }

    protected function apply_vendor_filters(array $filters)
    {
        if (!empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $this->db->group_start()
                ->like($this->get_vendor_name_column('v'), $search, 'both', false)
                ->or_like('primary_contact.contact_name', $search)
                ->or_like('primary_contact.email', $search)
                ->or_like('primary_contact.contact_number', $search)
                ->or_like('v.email', $search)
                ->or_like('v.contact_number', $search)
                ->or_like('v.tin', $search)
                ->group_end();
        }

        if (!empty($filters['vendor_type'])) {
            $this->db->where('v.vendor_type', $filters['vendor_type']);
        }

        if (isset($filters['is_active']) && $filters['is_active'] !== '' && $filters['is_active'] !== null) {
            $this->db->where('v.is_active', (int) $filters['is_active']);
        }
    }

    protected function build_vendor_participation_tags($row)
    {
        $tags = [];
        $vendor_id = (int) ($row->vendor_id ?? 0);
        if ((int) ($row->award_vendor_id ?? 0) === $vendor_id) {
            $tags[] = ['label' => 'Vendor Won', 'class' => 'success'];
        }
        if ((int) ($row->po_vendor_id ?? 0) === $vendor_id) {
            $served = in_array((string) ($row->po_status ?? ''), ['approved', 'served', 'completed'], true)
                || (string) ($row->current_stage ?? '') === 'goods_acceptance';
            $tags[] = [
                'label' => $served ? 'PO Served' : 'PO Created / Not Yet Served',
                'class' => $served ? 'primary' : 'warning',
            ];
        }

        return $tags;
    }

    protected function normalize_vendor_sort_by($sort_by)
    {
        $allowed = ['company_name', 'primary_contact', 'tin', 'vendor_type', 'is_active'];
        $sort_by = trim((string) $sort_by);
        return in_array($sort_by, $allowed, true) ? $sort_by : 'company_name';
    }

    protected function get_vendor_sort_column($sort_by)
    {
        switch ($sort_by) {
            case 'primary_contact':
                return 'COALESCE(primary_contact.contact_name, ' . $this->get_vendor_name_column('v') . ')';
            case 'tin':
                return 'v.tin';
            case 'vendor_type':
                return 'v.vendor_type';
            case 'is_active':
                return 'v.is_active';
            case 'company_name':
            default:
                return $this->get_vendor_name_column('v');
        }
    }

    protected function normalize_product_sort_by($sort_by)
    {
        $allowed = ['product_name', 'specification', 'last_offered_price', 'last_offered_at'];
        $sort_by = trim((string) $sort_by);
        return in_array($sort_by, $allowed, true) ? $sort_by : 'last_offered_at';
    }

    protected function get_product_sort_column($sort_by)
    {
        switch ($sort_by) {
            case 'product_name':
                return 'vp.product_name';
            case 'specification':
                return 'vp.specification';
            case 'last_offered_price':
                return 'vp.last_offered_price';
            case 'last_offered_at':
            default:
                return 'vp.last_offered_at';
        }
    }

    protected function normalize_participation_sort_by($sort_by)
    {
        $allowed = ['pr_number', 'procurement_type', 'quotation_number', 'quoted_at', 'po_number'];
        $sort_by = trim((string) $sort_by);
        return in_array($sort_by, $allowed, true) ? $sort_by : 'pr_number';
    }

    protected function get_participation_sort_column($sort_by)
    {
        switch ($sort_by) {
            case 'procurement_type':
                return 'pr.procurement_type';
            case 'quotation_number':
                return 'q.quotation_number';
            case 'quoted_at':
                return 'q.quoted_at';
            case 'po_number':
                return 'po.po_number';
            case 'pr_number':
            default:
                return 'pr.pr_number';
        }
    }

    protected function normalize_sort_order($sort_order)
    {
        $sort_order = strtolower(trim((string) $sort_order));
        return $sort_order === 'desc' ? 'desc' : 'asc';
    }

    protected function build_vendor_document_status_payload($document)
    {
        $status = 'missing';
        $status_text = 'Missing';
        $message = 'No document version uploaded yet.';
        $today = date('Y-m-d');

        if ($document) {
            if (empty($document->is_active)) {
                $status = 'inactive';
                $status_text = 'Inactive';
                $message = 'Document record is inactive.';
            } elseif (empty($document->version_id)) {
                $status = 'missing';
                $status_text = 'Missing';
                $message = 'No document version uploaded yet.';
            } elseif (!empty($document->has_registration_date) && empty($document->registration_date)) {
                $status = 'missing';
                $status_text = 'Missing Date';
                $message = 'Registration date is required.';
            } elseif (!empty($document->has_expiration_date) && empty($document->expiration_date)) {
                $status = 'missing';
                $status_text = 'Missing Date';
                $message = 'Expiration date is required.';
            } elseif (!empty($document->has_expiration_date) && !empty($document->expiration_date) && (string) $document->expiration_date < $today) {
                $status = 'expired';
                $status_text = 'Expired';
                $message = 'Document is expired based on server date.';
            } else {
                $status = 'valid';
                $status_text = 'Active';
                $message = 'Document is active and current.';
            }
        }

        return [
            'status' => $status,
            'status_text' => $status_text,
            'message' => $message,
        ];
    }

    protected function sync_vendor_document_expiration_state($vendor_document_id)
    {
        $vendor_document_id = (int) $vendor_document_id;
        if ($vendor_document_id <= 0) {
            return;
        }

        $document = $this->db->select('d.id, d.is_active, d.has_expiration_date, COALESCE(v.expiration_date, d.expiration_date) AS expiration_date', false)
            ->from($this->get_vendor_documents_table() . ' d')
            ->join($this->get_vendor_document_versions_table() . ' v', $this->current_vendor_document_version_join_clause(), 'left')
            ->where('d.id', $vendor_document_id);
        $this->apply_vendor_document_not_deleted_filter('d');
        $document = $this->db->get()->row_object();

        if (!$document || empty($document->has_expiration_date) || empty($document->expiration_date)) {
            return;
        }

        if ((string) $document->expiration_date < date('Y-m-d') && !empty($document->is_active)) {
            $this->db->where('id', $vendor_document_id)->update($this->get_vendor_documents_table(), [
                'is_active' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function deactivate_expired_vendor_documents($vendor_id = null)
    {
        $this->db->select('d.id', false)
            ->from($this->get_vendor_documents_table() . ' d')
            ->join($this->get_vendor_document_versions_table() . ' v', $this->current_vendor_document_version_join_clause(), 'left')
            ->where('d.is_active', 1)
            ->where('d.has_expiration_date', 1)
            ->where('COALESCE(v.expiration_date, d.expiration_date) IS NOT NULL', null, false)
            ->where('COALESCE(v.expiration_date, d.expiration_date) <', date('Y-m-d'), false);
        $this->apply_vendor_document_not_deleted_filter('d');

        if ($vendor_id !== null) {
            $this->db->where('d.vendor_id', (int) $vendor_id);
        }

        $rows = $this->db->get()->result_object();
        if (empty($rows)) {
            return;
        }

        $document_ids = array_map(function ($row) {
            return (int) ($row->id ?? 0);
        }, $rows);

        $this->db->where_in('id', $document_ids)->update($this->get_vendor_documents_table(), [
            'is_active' => 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function sync_vendor_summary_contact($vendor_id)
    {
        $vendor_id = (int) $vendor_id;
        if ($vendor_id <= 0) {
            return;
        }

        $primary_contact = $this->db->from($this->get_vendor_contacts_table())
            ->where('vendor_id', $vendor_id)
            ->where('is_primary', 1)
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        if (!$primary_contact) {
            return;
        }

        $payload = [];
        if ($this->db->field_exists('contact_person', $this->get_vendor_table())) {
            $payload['contact_person'] = trim((string) ($primary_contact->contact_name ?? ''));
        }
        if (trim((string) ($primary_contact->email ?? '')) !== '') {
            $payload['email'] = trim((string) $primary_contact->email);
        }
        if (trim((string) ($primary_contact->contact_number ?? '')) !== '') {
            $payload['contact_number'] = trim((string) $primary_contact->contact_number);
        }
        if (!empty($payload)) {
            $payload['updated_at'] = date('Y-m-d H:i:s');
            $this->db->where('id', $vendor_id)->update($this->get_vendor_table(), $payload);
        }
    }

    protected function get_vendor_name_column($alias = 'v')
    {
        return $this->db->field_exists('company_name', $this->get_vendor_table())
            ? "{$alias}.company_name"
            : "{$alias}.vendor_name";
    }

    protected function get_vendor_select_columns($alias = 'v')
    {
        return implode(', ', [
            "{$alias}.*",
            $this->get_vendor_name_column($alias) . ' AS company_name',
            'COALESCE(primary_contact.contact_name, ' . $this->get_vendor_name_column($alias) . ') AS contact_person',
            'primary_contact.contact_name AS primary_contact_name',
            'primary_contact.position_title AS primary_contact_position_title',
            'COALESCE(NULLIF(primary_contact.email, ""), ' . $alias . '.email) AS primary_contact_email',
            'COALESCE(NULLIF(primary_contact.contact_number, ""), ' . $alias . '.contact_number) AS primary_contact_number',
        ]);
    }
}
