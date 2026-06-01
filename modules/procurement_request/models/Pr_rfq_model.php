<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_rfq_model extends CI_Model
{
    protected $facade;
    protected $runtime_twg_staff_options_cache = [];
    protected $runtime_twg_eligibility_cache = [];

    /**
     * Attaches the compatibility facade so RFQ logic can reuse remaining cross-domain helpers during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Clears RFQ-related runtime caches after PR-specific changes.
     */
    public function clear_runtime_cache($pr_id = null)
    {
        if ($pr_id === null) {
            $this->runtime_twg_staff_options_cache = [];
            $this->runtime_twg_eligibility_cache = [];
            return;
        }

        $pr_id = (int) $pr_id;
        foreach (array_keys($this->runtime_twg_eligibility_cache) as $cache_key) {
            if (strpos((string) $cache_key, ':dept:' . $pr_id) !== false) {
                unset($this->runtime_twg_eligibility_cache[$cache_key]);
            }
        }
    }

    /**
     * Loads the RFQ record for a purchase request.
     */
    public function get_rfq_by_pr($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)
            ->get(db_prefix() . 'pr_rfqs')
            ->row_object();
    }

    /**
     * Returns RFQ recipients together with vendor contact details.
     */
    public function get_rfq_recipients($rfq_id)
    {
        return $this->db->select('rr.*, '
            . $this->get_vendor_name_column('v') . ' AS company_name, '
            . $this->get_vendor_contact_person_select('v') . ' AS contact_person, '
            . 'v.email, v.contact_number, v.address, v.tin'
            . ($this->db->field_exists('service_channel', db_prefix() . 'pr_vendors') ? ', v.service_channel AS vendor_service_channel' : ', "" AS vendor_service_channel')
        , false)
            ->from(db_prefix() . 'pr_rfq_recipients rr')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = rr.vendor_id', 'left')
            ->where('rr.rfq_id', $rfq_id)
            ->order_by($this->get_vendor_name_column('v'), 'ASC', false)
            ->get()
            ->result_object();
    }

    /**
     * Suggests the default number of required quotations from the procurement method rules.
     */
    public function get_rfq_quoted_required_suggestion($pr = null)
    {
        if (empty($pr)) {
            return 1;
        }

        $method_code = !empty($pr->procurement_type) ? (string) $pr->procurement_type : 'svp';
        $method = $this->facade->get_procurement_method($method_code);
        $suggested = (int) ($method->quoted_required ?? 0);

        return $suggested > 0 ? $suggested : 1;
    }

    /**
     * Lists TWG assignments for an RFQ with staff display metadata.
     */
    public function get_rfq_twg_assignments($rfq_id)
    {
        $table = db_prefix() . 'pr_rfq_twg_assignments';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('a.*, CONCAT(s.firstname, " ", s.lastname) AS staff_name, s.email', false)
            ->from($table . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'left')
            ->where('a.rfq_id', (int) $rfq_id)
            ->order_by('s.firstname', 'ASC')
            ->order_by('s.lastname', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads a single TWG assignment row for the RFQ and staff member.
     */
    public function get_rfq_twg_assignment($rfq_id, $staff_id)
    {
        $table = db_prefix() . 'pr_rfq_twg_assignments';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->where('rfq_id', (int) $rfq_id)
            ->where('staff_id', (int) $staff_id)
            ->get($table)
            ->row_object();
    }

    /**
     * Creates or updates the TWG assignment state for an RFQ reviewer.
     */
    public function update_rfq_twg_assignment_status($rfq_id, $staff_id, $status, array $extra = [])
    {
        $table = db_prefix() . 'pr_rfq_twg_assignments';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $payload = array_merge([
            'status' => trim((string) $status) ?: 'requested',
        ], $extra);

        $existing = $this->db->where('rfq_id', (int) $rfq_id)
            ->where('staff_id', (int) $staff_id)
            ->get($table)
            ->row();

        if ($existing) {
            $this->db->where('rfq_id', (int) $rfq_id)
                ->where('staff_id', (int) $staff_id)
                ->update($table, $payload);
        } else {
            $payload['rfq_id'] = (int) $rfq_id;
            $payload['staff_id'] = (int) $staff_id;
            $payload['requested_at'] = $payload['requested_at'] ?? date('Y-m-d H:i:s');
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert($table, $payload);
        }

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Loads saved TWG item reviews together with the recommended quotation details.
     */
    public function get_rfq_twg_item_reviews($rfq_id)
    {
        $table = db_prefix() . 'pr_rfq_twg_item_reviews';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('r.*, qi.quotation_id, q.vendor_id, q.company_name, qi.offer_description, qi.unit_price, qi.total_price', false)
            ->from($table . ' r')
            ->join(db_prefix() . 'pr_vendor_quotation_items qi', 'qi.id = r.recommended_quotation_item_id', 'left')
            ->join(db_prefix() . 'pr_vendor_quotations q', 'q.id = qi.quotation_id', 'left')
            ->where('r.rfq_id', (int) $rfq_id)
            ->order_by('r.pr_item_id', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Saves TWG review recommendations per PR item for the RFQ.
     */
    public function save_rfq_twg_item_reviews($rfq_id, $reviewer_staff_id, array $reviews)
    {
        $table = db_prefix() . 'pr_rfq_twg_item_reviews';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $rfq_id = (int) $rfq_id;
        $reviewer_staff_id = (int) $reviewer_staff_id;
        $saved_pr_item_ids = [];

        foreach ($reviews as $review) {
            $pr_item_id = (int) ($review['pr_item_id'] ?? 0);
            if ($pr_item_id <= 0) {
                continue;
            }

            $recommended_quotation_item_id = !empty($review['recommended_quotation_item_id']) ? (int) $review['recommended_quotation_item_id'] : 0;
            if ($recommended_quotation_item_id <= 0) {
                $candidate_rows = $this->db->select('qi.id, q.id AS quotation_id')
                    ->from(db_prefix() . 'pr_vendor_quotation_items qi')
                    ->join(db_prefix() . 'pr_vendor_quotations q', 'q.id = qi.quotation_id', 'inner')
                    ->where('q.rfq_id', $rfq_id)
                    ->where('qi.pr_item_id', $pr_item_id)
                    ->get()
                    ->result();
                if (count($candidate_rows) === 1) {
                    $recommended_quotation_item_id = (int) ($candidate_rows[0]->id ?? 0);
                }
            }

            $payload = [
                'rfq_id' => $rfq_id,
                'pr_item_id' => $pr_item_id,
                'recommended_quotation_item_id' => $recommended_quotation_item_id > 0 ? $recommended_quotation_item_id : null,
                'recommendation_remarks' => trim((string) ($review['recommendation_remarks'] ?? '')),
                'reviewer_staff_id' => $reviewer_staff_id,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            $existing = $this->db->where('rfq_id', $rfq_id)
                ->where('pr_item_id', $pr_item_id)
                ->get($table)
                ->row();

            if ($existing) {
                $this->db->where('id', (int) $existing->id)->update($table, $payload);
            } else {
                $payload['created_at'] = date('Y-m-d H:i:s');
                $this->db->insert($table, $payload);
            }

            $saved_pr_item_ids[] = $pr_item_id;
        }

        if (!empty($saved_pr_item_ids)) {
            $this->db->where('rfq_id', $rfq_id)
                ->where_not_in('pr_item_id', $saved_pr_item_ids)
                ->delete($table);
        }

        return true;
    }

    /**
     * Loads RFQ TWG attachments, optionally narrowed to one PR item.
     */
    public function get_rfq_twg_item_attachments($rfq_id, $pr_item_id = null)
    {
        $table = db_prefix() . 'pr_rfq_twg_item_attachments';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->from($table)->where('rfq_id', (int) $rfq_id);
        if ($pr_item_id !== null) {
            $this->db->where('pr_item_id', (int) $pr_item_id);
        }

        return $this->db->order_by('uploaded_at', 'DESC')->get()->result_object();
    }

    /**
     * Stores one TWG attachment row for an RFQ item.
     */
    public function add_rfq_twg_item_attachment($rfq_id, $pr_item_id, array $data)
    {
        $table = db_prefix() . 'pr_rfq_twg_item_attachments';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $this->db->insert($table, [
            'rfq_id' => (int) $rfq_id,
            'pr_item_id' => (int) $pr_item_id,
            'file_name' => trim((string) ($data['file_name'] ?? 'Attachment')),
            'stored_name' => trim((string) ($data['stored_name'] ?? '')),
            'file_path' => trim((string) ($data['file_path'] ?? '')),
            'attachment_type' => trim((string) ($data['attachment_type'] ?? 'file')) ?: 'file',
            'source_url' => trim((string) ($data['source_url'] ?? '')),
            'uploaded_by' => !empty($data['uploaded_by']) ? (int) $data['uploaded_by'] : null,
            'uploaded_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insert_id();
    }

    /**
     * Deletes a TWG item attachment row and removes the stored file when present.
     */
    public function delete_rfq_twg_item_attachment($attachment_id)
    {
        $table = db_prefix() . 'pr_rfq_twg_item_attachments';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $attachment = $this->db->where('id', (int) $attachment_id)->get($table)->row();
        if (!$attachment) {
            return false;
        }

        $file_path = trim((string) ($attachment->file_path ?? ''));
        if ($file_path !== '') {
            $absolute = FCPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file_path), DIRECTORY_SEPARATOR);
            if (is_file($absolute)) {
                @unlink($absolute);
            }
        }

        $this->db->where('id', (int) $attachment_id)->delete($table);
        return true;
    }

    /**
     * Deletes a general RFQ attachment row and removes the stored file when present.
     */
    public function delete_rfq_attachment($attachment_id)
    {
        $table = db_prefix() . 'pr_rfq_attachments';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $attachment = $this->db->where('id', (int) $attachment_id)->get($table)->row();
        if (!$attachment) {
            return false;
        }

        $file_path = trim((string) ($attachment->file_path ?? ''));
        if ($file_path !== '') {
            $absolute = FCPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file_path), DIRECTORY_SEPARATOR);
            if (is_file($absolute)) {
                @unlink($absolute);
            }
        }

        $this->db->where('id', (int) $attachment_id)->delete($table);
        return true;
    }

    /**
     * Loads RFQ attachments for the requested category, or all categories when omitted.
     */
    public function get_rfq_attachments($rfq_id, $category = null)
    {
        $table = db_prefix() . 'pr_rfq_attachments';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->from($table)->where('rfq_id', (int) $rfq_id);
        if ($category !== null) {
            $this->db->where('category', (string) $category);
        }

        return $this->db->order_by('uploaded_at', 'DESC')->get()->result_object();
    }

    /**
     * Stores one RFQ attachment row.
     */
    public function add_rfq_attachment($rfq_id, array $data)
    {
        $table = db_prefix() . 'pr_rfq_attachments';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $this->db->insert($table, [
            'rfq_id' => (int) $rfq_id,
            'category' => trim((string) ($data['category'] ?? 'general')) ?: 'general',
            'file_name' => trim((string) ($data['file_name'] ?? 'Attachment')),
            'stored_name' => trim((string) ($data['stored_name'] ?? '')),
            'file_path' => trim((string) ($data['file_path'] ?? '')),
            'attachment_type' => trim((string) ($data['attachment_type'] ?? 'file')) ?: 'file',
            'source_url' => trim((string) ($data['source_url'] ?? '')),
            'uploaded_by' => !empty($data['uploaded_by']) ? (int) $data['uploaded_by'] : null,
            'uploaded_at' => date('Y-m-d H:i:s'),
        ]);

        return (int) $this->db->insert_id();
    }

    /**
     * Indicates whether the RFQ should require PhilGEPS posting for the PR's method.
     */
    public function rfq_requires_philgeps($pr = null)
    {
        if (empty($pr)) {
            return false;
        }
        $threshold = defined('PR_ABC_PHILGEPS') ? (float) PR_ABC_PHILGEPS : 200000;
        $threshold = (float) $this->facade->get_setting('pr_abc_philgeps', $threshold);

        return (float) ($pr->abc_amount ?? 0) >= $threshold;
    }

    /**
     * Lists eligible TWG-role staff options for the PR context.
     */
    public function get_twg_staff_options($pr = null)
    {
        $cache_key = 'global';
        if (!empty($pr)) {
            $cache_key = implode(':', [
                (int) ($pr->department_id ?? 0),
                (int) ($pr->staff_id ?? 0),
                (string) ($pr->procurement_type ?? ''),
            ]);
        }
        if (isset($this->runtime_twg_staff_options_cache[$cache_key])) {
            return $this->runtime_twg_staff_options_cache[$cache_key];
        }

        $filters = ['capability' => 'process_pr'];
        if (!empty($pr->department_id)) {
            $filters['department_id'] = (int) $pr->department_id;
        }
        if (!empty($pr->staff_id)) {
            $requestor_context = $this->facade->rfq_bridge_get_requestor_hierarchy_context((int) $pr->staff_id);
            if (!empty($requestor_context['program_id'])) {
                $filters['program_id'] = (int) $requestor_context['program_id'];
            }
            if (!empty($requestor_context['office_id'])) {
                $filters['office_id'] = (int) $requestor_context['office_id'];
            }
        }

        $staff_ids = $this->facade->rfq_bridge_find_hierarchy_staff_ids_by_role_codes(['twg_member', 'twg'], $filters);
        if (empty($staff_ids)) {
            return $this->runtime_twg_staff_options_cache[$cache_key] = [];
        }

        return $this->runtime_twg_staff_options_cache[$cache_key] = $this->db->select('staffid, CONCAT(firstname, " ", lastname) AS full_name, email', false)
            ->from(db_prefix() . 'staff')
            ->where_in('staffid', array_values(array_unique(array_map('intval', $staff_ids))))
            ->where('active', 1)
            ->order_by('firstname', 'ASC')
            ->order_by('lastname', 'ASC')
            ->get()
            ->result_array();
    }

    /**
     * Checks whether a staff member is eligible to participate in TWG review for the PR.
     */
    public function is_staff_eligible_twg_for_pr($staff_id, $pr = null)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        $cache_key = $staff_id . ':dept:' . (int) ($pr->department_id ?? 0) . ':req:' . (int) ($pr->staff_id ?? 0) . ':type:' . (string) ($pr->procurement_type ?? '');
        if (isset($this->runtime_twg_eligibility_cache[$cache_key])) {
            return $this->runtime_twg_eligibility_cache[$cache_key];
        }

        foreach ($this->get_twg_staff_options($pr) as $row) {
            if ((int) ($row['staffid'] ?? 0) === $staff_id) {
                return $this->runtime_twg_eligibility_cache[$cache_key] = true;
            }
        }

        return $this->runtime_twg_eligibility_cache[$cache_key] = false;
    }

    /**
     * Returns the list of RFQ TWG review requests visible to the staff member.
     */
    public function get_twg_review_requests_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table)) {
            return [];
        }

        $rows = $this->db->select([
            'rfq.id AS rfq_id',
            'rfq.pr_id',
            'rfq.rfq_number',
            'rfq.rfq_date',
            'rfq.status AS rfq_status',
            'rfq.twg_request_status',
            'rfq.twg_requested_at',
            'rfq.twg_requested_by',
            'rfq.twg_accepted_by',
            'rfq.twg_accepted_at',
            'rfq.twg_reopened_to_group',
            'rfq.twg_review_locked',
            'pr.pr_number',
            'pr.purpose',
            'pr.overall_status AS pr_status',
            'pr.current_stage',
            'pr.staff_id AS requestor_staff_id',
            'CONCAT(req.firstname, " ", req.lastname) AS requestor_name',
            'dept.name AS department_name',
        ], false)
            ->from($rfq_table . ' rfq')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'inner')
            ->join(db_prefix() . 'staff req', 'req.staffid = pr.staff_id', 'left')
            ->join(db_prefix() . 'procurement_departments dept', 'dept.id = pr.department_id', 'left')
            ->where_in('rfq.twg_request_status', ['requested', 'accepted', 'completed'])
            ->order_by('COALESCE(rfq.twg_requested_at, rfq.rfq_date)', 'DESC', false)
            ->get()
            ->result_object();

        $results = [];
        foreach ($rows as $row) {
            if (!empty($row->twg_review_locked)) {
                continue;
            }

            $assignment = $this->get_rfq_twg_assignment((int) $row->rfq_id, $staff_id);
            $can_access_reopened_group = !empty($row->twg_reopened_to_group)
                && empty($row->twg_accepted_by)
                && $this->is_staff_eligible_twg_for_pr($staff_id, $row);

            if (!$assignment && !$can_access_reopened_group) {
                continue;
            }

            $accepted_reviewer_name = '';
            if (!empty($row->twg_accepted_by)) {
                $accepted_row = $this->db->select('CONCAT(firstname, " ", lastname) AS full_name', false)
                    ->from(db_prefix() . 'staff')
                    ->where('staffid', (int) $row->twg_accepted_by)
                    ->get()
                    ->row();
                $accepted_reviewer_name = trim((string) ($accepted_row->full_name ?? ''));
            }

            $row->assignment_status = (string) ($assignment->status ?? ($can_access_reopened_group ? 'requested' : ''));
            $row->is_directly_assigned = !empty($assignment);
            $row->can_access = true;
            $row->accepted_reviewer_name = $accepted_reviewer_name;
            $row->is_accepted_by_current = (int) ($row->twg_accepted_by ?? 0) === $staff_id;
            $results[] = $row;
        }

        return $results;
    }

    /**
     * Returns RFQ abstract pages that the assigned TWG reviewer may open for comments and discussion.
     */
    public function get_twg_rfq_signature_requests_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table)) {
            return [];
        }

        $rows = $this->db->select([
            'rfq.id AS rfq_id',
            'rfq.pr_id',
            'rfq.rfq_number',
            'rfq.rfq_date',
            'rfq.signing_ready_at',
            'rfq.evaluation_source',
            'rfq.twg_request_status',
            'rfq.twg_accepted_by',
            'pr.pr_number',
            'pr.purpose',
            'CONCAT(req.firstname, " ", req.lastname) AS requestor_name',
            'dept.name AS department_name',
        ], false)
            ->from($rfq_table . ' rfq')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'inner')
            ->join(db_prefix() . 'staff req', 'req.staffid = pr.staff_id', 'left')
            ->join(db_prefix() . 'procurement_departments dept', 'dept.id = pr.department_id', 'left')
            ->where('rfq.signing_ready_at IS NOT NULL', null, false)
            ->where_in('rfq.twg_request_status', ['requested', 'accepted', 'completed'])
            ->order_by('rfq.signing_ready_at', 'DESC')
            ->get()
            ->result_object();

        $results = [];
        foreach ($rows as $row) {
            $assignment = $this->get_rfq_twg_assignment((int) $row->rfq_id, $staff_id);
            $isAcceptedReviewer = (int) ($row->twg_accepted_by ?? 0) === $staff_id;
            if (!$assignment && !$isAcceptedReviewer) {
                continue;
            }

            $validation = $this->facade->get_document_validation_state((int) $row->pr_id, 'rfq');
            if (empty($validation['review_complete'])) {
                continue;
            }

            $row->signature_url = admin_url('procurement_request/purchase_request/rfq_signature/' . (int) $row->pr_id);
            $row->assignment_status = (string) ($assignment->status ?? '');
            $row->slot_label = 'TWG Reviewer';
            $results[] = $row;
        }

        return $results;
    }

    /**
     * Returns the number of RFQ abstract pages available to the assigned TWG reviewer.
     */
    public function count_twg_rfq_signature_requests_for_staff($staff_id)
    {
        return count($this->get_twg_rfq_signature_requests_for_staff((int) $staff_id));
    }

    /**
     * Returns true when the staff member was part of the TWG review assignment for the RFQ.
     */
    public function can_staff_access_rfq_signature_as_twg($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($pr) || $staff_id <= 0) {
            return false;
        }

        $rfq = $this->get_rfq_by_pr((int) ($pr->id ?? 0));
        if (!$rfq) {
            return false;
        }

        $validation = $this->facade->get_document_validation_state((int) ($pr->id ?? 0), 'rfq');
        if (empty($validation['review_complete'])) {
            return false;
        }

        $assignment = $this->get_rfq_twg_assignment((int) $rfq->id, $staff_id);
        if ($assignment) {
            return true;
        }

        return (int) ($rfq->twg_accepted_by ?? 0) === $staff_id;
    }

    /**
     * Checks whether the staff member can open the TWG review workspace for the PR.
     */
    public function can_staff_access_twg_review($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($pr) || $staff_id <= 0) {
            return false;
        }

        $rfq = $this->get_rfq_by_pr((int) ($pr->id ?? 0));
        if (!$rfq) {
            return false;
        }

        if (!in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true)) {
            return false;
        }

        if (!empty($rfq->twg_review_locked)) {
            return false;
        }

        $assignment = $this->get_rfq_twg_assignment((int) $rfq->id, $staff_id);
        $can_access_reopened_group = !empty($rfq->twg_reopened_to_group)
            && empty($rfq->twg_accepted_by)
            && $this->is_staff_eligible_twg_for_pr($staff_id, $pr);

        return (bool) ($assignment || $can_access_reopened_group);
    }

    /**
     * Loads saved quotations for the PR together with vendor display metadata.
     */
    public function get_quotations_for_pr($pr_id)
    {
        return $this->db->select('q.*, COALESCE(NULLIF(q.company_name, ""), ' . $this->get_vendor_name_column('v') . ') AS company_name, ' . $this->get_vendor_contact_person_select('v') . ' AS contact_person, rfq.rfq_number, CONCAT(COALESCE(ack.firstname, ""), " ", COALESCE(ack.lastname, "")) AS bac_acknowledged_by_name', false)
            ->from(db_prefix() . 'pr_vendor_quotations q')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = q.vendor_id', 'left')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.id = q.rfq_id', 'left')
            ->join(db_prefix() . 'staff ack', 'ack.staffid = q.bac_acknowledged_by', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = rfq.pr_id', 'inner')
            ->where('pr.id', $pr_id)
            ->order_by('q.quoted_at', 'DESC')
            ->order_by($this->get_vendor_name_column('v'), 'ASC', false)
            ->get()
            ->result_object();
    }

    /**
     * Loads one quotation header with vendor display metadata.
     */
    public function get_quotation($id)
    {
        return $this->db->select('q.*, COALESCE(NULLIF(q.company_name, ""), ' . $this->get_vendor_name_column('v') . ') AS company_name, CONCAT(COALESCE(ack.firstname, ""), " ", COALESCE(ack.lastname, "")) AS bac_acknowledged_by_name', false)
            ->from(db_prefix() . 'pr_vendor_quotations q')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = q.vendor_id', 'left')
            ->join(db_prefix() . 'staff ack', 'ack.staffid = q.bac_acknowledged_by', 'left')
            ->where('q.id', $id)
            ->get()
            ->row_object();
    }

    /**
     * Loads the item lines saved under a quotation.
     */
    public function get_quotation_items($quotation_id)
    {
        return $this->db->where('quotation_id', $quotation_id)
            ->get(db_prefix() . 'pr_vendor_quotation_items')
            ->result_object();
    }

    /**
     * Loads attachments saved under a quotation.
     */
    public function get_quotation_attachments($quotation_id)
    {
        return $this->db->where('quotation_id', $quotation_id)
            ->order_by('uploaded_at', 'DESC')
            ->get(db_prefix() . 'pr_vendor_quotation_attachments')
            ->result_object();
    }

    /**
     * Deletes a quotation attachment row and removes the stored file when present.
     */
    public function delete_quotation_attachment($attachment_id)
    {
        $attachment_id = (int) $attachment_id;
        if ($attachment_id <= 0) {
            return false;
        }

        $attachment = $this->db->where('id', $attachment_id)
            ->get(db_prefix() . 'pr_vendor_quotation_attachments')
            ->row();

        if (!$attachment) {
            return false;
        }

        if (!empty($attachment->file_path)) {
            $absolute_path = FCPATH . ltrim((string) $attachment->file_path, '/\\');
            if (is_file($absolute_path)) {
                @unlink($absolute_path);
            }
        }

        $this->db->where('id', $attachment_id)->delete(db_prefix() . 'pr_vendor_quotation_attachments');
        return true;
    }

    /**
     * Saves a vendor quotation and recalculates its total amount.
     */
    public function save_quotation($pr_id, array $data, array $items)
    {
        $rfq = $this->get_rfq_by_pr($pr_id);
        if (!$rfq) {
            return false;
        }

        $quotation_id = (int) ($data['quotation_id'] ?? 0);
        $payload = [
            'rfq_id' => (int) $rfq->id,
            'vendor_id' => (int) ($data['vendor_id'] ?? 0),
            'company_name' => trim((string) ($data['company_name'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'tin' => trim((string) ($data['tin'] ?? '')),
            'contact_number' => trim((string) ($data['contact_number'] ?? '')),
            'email' => trim((string) ($data['email'] ?? '')),
            'committed_delivery_period' => trim((string) ($data['committed_delivery_period'] ?? '')),
            'quotation_number' => trim($data['quotation_number'] ?? ''),
            'quoted_at' => !empty($data['quoted_at']) ? $data['quoted_at'] : null,
            'served_at' => !empty($data['served_at']) ? $data['served_at'] : null,
            'service_channel' => trim((string) ($data['service_channel'] ?? '')),
            'source_channel' => trim((string) ($data['source_channel'] ?? '')),
            'status' => trim($data['status'] ?? 'received'),
            'remarks' => trim($data['remarks'] ?? ''),
            'total_amount' => 0,
        ];
        $quotation_table = db_prefix() . 'pr_vendor_quotations';
        if ($this->db->field_exists('bac_acknowledged', $quotation_table)) {
            $payload['bac_acknowledged'] = 0;
        }
        if ($this->db->field_exists('bac_acknowledged_at', $quotation_table)) {
            $payload['bac_acknowledged_at'] = null;
        }
        if ($this->db->field_exists('bac_acknowledged_by', $quotation_table)) {
            $payload['bac_acknowledged_by'] = null;
        }

        if ($quotation_id > 0) {
            $this->db->where('id', $quotation_id)->update($quotation_table, $payload);
        } else {
            $this->db->insert($quotation_table, $payload);
            $quotation_id = (int) $this->db->insert_id();
        }

        $this->db->where('quotation_id', $quotation_id)->delete(db_prefix() . 'pr_vendor_quotation_items');

        $total = 0;
        foreach ($items as $item) {
            $pr_item_id = (int) ($item['pr_item_id'] ?? 0);
            $quantity = (float) ($item['quantity'] ?? 0);
            $unit_price = (float) ($item['unit_price'] ?? ($item['quoted_unit_price'] ?? 0));
            $line_total = round($quantity * $unit_price, 2);
            $total += $line_total;
            $offer_description = trim((string) ($item['offer_description'] ?? ''));
            $bidder_brand_model = trim((string) ($item['bidder_brand_model'] ?? ''));
            if ($offer_description === '') {
                $offer_description = $bidder_brand_model;
            }

            $this->db->insert(db_prefix() . 'pr_vendor_quotation_items', [
                'quotation_id' => $quotation_id,
                'pr_item_id' => $pr_item_id ?: null,
                'offer_description' => $offer_description,
                'bidder_brand_model' => $bidder_brand_model,
                'quantity' => $quantity,
                'unit_price' => $unit_price,
                'total_price' => $line_total,
                'item_remarks' => trim((string) ($item['item_remarks'] ?? '')),
            ]);

            if (!empty($payload['vendor_id']) && !empty($offer_description)) {
                $this->facade->rfq_bridge_upsert_vendor_product_offer(
                    (int) $payload['vendor_id'],
                    $offer_description,
                    $unit_price,
                    !empty($data['quoted_at']) ? $data['quoted_at'] : date('Y-m-d H:i:s')
                );
            }
        }

        $this->db->where('id', $quotation_id)
            ->update($quotation_table, ['total_amount' => $total]);

        return $quotation_id;
    }

    /**
     * Updates BAC acknowledgement state for one vendor quotation row.
     */
    public function set_bac_quotation_acknowledgement($quotation_id, $is_acknowledged, $staff_id = 0)
    {
        $quotation_id = (int) $quotation_id;
        if ($quotation_id <= 0) {
            return false;
        }

        $quotation_table = db_prefix() . 'pr_vendor_quotations';
        $payload = [];
        $now = date('Y-m-d H:i:s');

        if ($this->db->field_exists('bac_acknowledged', $quotation_table)) {
            $payload['bac_acknowledged'] = $is_acknowledged ? 1 : 0;
        }
        if ($this->db->field_exists('bac_acknowledged_at', $quotation_table)) {
            $payload['bac_acknowledged_at'] = $is_acknowledged ? $now : null;
        }
        if ($this->db->field_exists('bac_acknowledged_by', $quotation_table)) {
            $payload['bac_acknowledged_by'] = $is_acknowledged ? (int) $staff_id : null;
        }
        if (empty($payload)) {
            return false;
        }

        $this->db->where('id', $quotation_id)->update($quotation_table, $payload);
        if ($this->db->affected_rows() > 0) {
            return true;
        }

        $quotation = $this->get_quotation($quotation_id);
        if (!$quotation) {
            return false;
        }

        $current_ack = (int) ($quotation->bac_acknowledged ?? 0) === 1;
        $current_by = (int) ($quotation->bac_acknowledged_by ?? 0);
        $current_at = trim((string) ($quotation->bac_acknowledged_at ?? ''));

        if ($is_acknowledged) {
            return $current_ack && $current_by === (int) $staff_id && $current_at !== '';
        }

        return !$current_ack && $current_by === 0 && $current_at === '';
    }

    /**
     * Stores one attachment row under the quotation.
     */
    public function add_quotation_attachment($quotation_id, array $data)
    {
        $attachment_table = db_prefix() . 'pr_vendor_quotation_attachments';
        $payload = [
            'quotation_id' => $quotation_id,
            'file_name' => $data['file_name'],
            'stored_name' => $data['stored_name'],
            'file_path' => $data['file_path'],
            'uploaded_by' => $data['uploaded_by'],
            'uploaded_at' => date('Y-m-d H:i:s'),
        ];
        if ($this->db->field_exists('attachment_type', $attachment_table)) {
            $payload['attachment_type'] = trim((string) ($data['attachment_type'] ?? 'file')) ?: 'file';
        }
        if ($this->db->field_exists('source_url', $attachment_table)) {
            $payload['source_url'] = trim((string) ($data['source_url'] ?? ''));
        }

        $this->db->insert($attachment_table, $payload);

        return (int) $this->db->insert_id();
    }

    protected function get_vendor_name_column($alias = 'v')
    {
        $table = db_prefix() . 'pr_vendors';
        return $this->db->field_exists('company_name', $table)
            ? "{$alias}.company_name"
            : "{$alias}.vendor_name";
    }

    protected function get_vendor_contact_person_select($alias = 'v')
    {
        $table = db_prefix() . 'pr_vendors';
        $contacts_table = db_prefix() . 'pr_vendors_contacts';
        if ($this->db->table_exists($contacts_table)) {
            return '(SELECT c.contact_name FROM ' . $contacts_table . ' c WHERE c.vendor_id = ' . $alias . '.id AND c.is_primary = 1 ORDER BY c.id ASC LIMIT 1)';
        }
        return $this->db->field_exists('contact_person', $table) ? "{$alias}.contact_person" : '""';
    }

    /**
     * Resolves an existing vendor or creates one from RFQ quotation input.
     */
    public function resolve_or_create_vendor_for_quotation(array $quotation)
    {
        $vendor_id = (int) ($quotation['vendor_id'] ?? 0);
        $company_name = trim((string) ($quotation['company_name'] ?? ''));
        if ($vendor_id > 0) {
            if ($company_name !== '') {
                $this->facade->save_vendor([
                    'company_name' => $company_name,
                    'contact_person' => $quotation['contact_person'] ?? '',
                    'email' => $quotation['email'] ?? '',
                    'contact_number' => $quotation['contact_number'] ?? '',
                    'address' => $quotation['address'] ?? '',
                    'tin' => $quotation['tin'] ?? '',
                    'is_active' => 1,
                    'vendor_type' => 'supplier',
                    'contacts' => [[
                        'contact_name' => $quotation['contact_person'] ?? '',
                        'email' => $quotation['email'] ?? '',
                        'contact_number' => $quotation['contact_number'] ?? '',
                        'is_primary' => 1,
                        'is_active' => 1,
                    ]],
                ], $vendor_id);
            }
            return $vendor_id;
        }

        if ($company_name === '') {
            return 0;
        }

        $vendor_table = db_prefix() . 'pr_vendors';
        $vendor_name_column = $this->db->field_exists('company_name', $vendor_table) ? 'company_name' : 'vendor_name';
        $existing = $this->db->where('LOWER(TRIM(' . $vendor_name_column . ')) = ' . $this->db->escape(mb_strtolower($company_name)), null, false)
            ->get($vendor_table)
            ->row();
        if ($existing) {
            $vendor_id = (int) $existing->id;
            $this->facade->save_vendor([
                'company_name' => $company_name,
                'contact_person' => $quotation['contact_person'] ?? '',
                'email' => $quotation['email'] ?? '',
                'contact_number' => $quotation['contact_number'] ?? '',
                'address' => $quotation['address'] ?? '',
                'tin' => $quotation['tin'] ?? '',
                'is_active' => 1,
                'vendor_type' => 'supplier',
                'contacts' => [[
                    'contact_name' => $quotation['contact_person'] ?? '',
                    'email' => $quotation['email'] ?? '',
                    'contact_number' => $quotation['contact_number'] ?? '',
                    'is_primary' => 1,
                    'is_active' => 1,
                ]],
            ], $vendor_id);
            return $vendor_id;
        }

        return (int) $this->facade->save_vendor([
            'company_name' => $company_name,
            'contact_person' => $quotation['contact_person'] ?? '',
            'email' => $quotation['email'] ?? '',
            'contact_number' => $quotation['contact_number'] ?? '',
            'address' => $quotation['address'] ?? '',
            'tin' => $quotation['tin'] ?? '',
            'is_active' => 1,
            'vendor_type' => 'supplier',
            'contacts' => [[
                'contact_name' => $quotation['contact_person'] ?? '',
                'email' => $quotation['email'] ?? '',
                'contact_number' => $quotation['contact_number'] ?? '',
                'is_primary' => 1,
                'is_active' => 1,
            ]],
        ]);
    }

    /**
     * Rebuilds RFQ TWG assignments and optionally notifies the assigned reviewers.
     */
    public function sync_rfq_twg_assignments($rfq_id, array $staff_ids, $actor_user_id = 0, $send_notifications = false)
    {
        $table = db_prefix() . 'pr_rfq_twg_assignments';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $staff_ids = array_values(array_unique(array_filter(array_map('intval', $staff_ids))));
        $now = date('Y-m-d H:i:s');
        $this->db->where('rfq_id', (int) $rfq_id)->delete($table);

        $rfq_row = null;
        $pr = null;
        $link = '';
        if ($send_notifications) {
            $rfq_row = $this->get_rfq_by_id($rfq_id);
            $pr = !empty($rfq_row->pr_id) ? $this->facade->get_request((int) $rfq_row->pr_id) : null;
            $link = 'procurement_request/workflow/twg_review/' . (int) ($rfq_row->pr_id ?? 0);
        }

        foreach ($staff_ids as $staff_id) {
            $this->db->insert($table, [
                'rfq_id' => (int) $rfq_id,
                'staff_id' => (int) $staff_id,
                'status' => 'requested',
                'requested_at' => $now,
                'requested_by' => (int) $actor_user_id ?: null,
            ]);

            if ($send_notifications) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => (int) $staff_id,
                    'fromuserid' => (int) $actor_user_id,
                    'link' => $link,
                    'additional_data' => serialize([
                        'RFQ TWG review request',
                        $this->facade->get_rfq_processing_role_label($pr) . ' requested TWG review for vendor quotation comparison.',
                    ]),
                ]);
            }
        }

        if ($send_notifications && !empty($staff_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($staff_ids);
        }
    }

    /**
     * Creates or updates the RFQ header and replaces its recipient list.
     */
    public function save_rfq($pr_id, array $data, array $recipients = [])
    {
        $existing = $this->get_rfq_by_pr($pr_id);
        $preset_id = (int) ($data['signatory_preset_id'] ?? 0);
        $signatories_json = $existing->signatories_json ?? null;
        $rfq_number = trim((string) ($data['rfq_number'] ?? ''));
        if ($rfq_number === '') {
            $rfq_number = $this->facade->rfq_bridge_generate_document_number('rfq', $pr_id);
        }
        if ($preset_id > 0) {
            $preset = $this->facade->rfq_bridge_get_rfq_signatory_preset($preset_id);
            if ($preset) {
                $signatories_json = $this->facade->rfq_bridge_build_signatory_snapshot_json($preset->signatories_json, (int) ($data['department_id'] ?? 0));
            }
        } elseif ($this->rfq_signatory_snapshot_needs_refresh($signatories_json)) {
            $signatories_json = $this->build_current_rfq_signatory_snapshot_json((int) $pr_id);
        }

        $payload = [
            'pr_id' => $pr_id,
            'method_code' => trim($data['method_code'] ?? 'svp'),
            'mode_of_procurement_id' => !empty($data['mode_of_procurement_id']) ? (int) $data['mode_of_procurement_id'] : null,
            'rfq_number' => $rfq_number,
            'rfq_date' => !empty($data['rfq_date']) ? $data['rfq_date'] : null,
            'served_required' => (int) ($data['served_required'] ?? 0),
            'quoted_required' => (int) ($data['quoted_required'] ?? 0),
            'is_posted_to_philgeps' => !empty($data['is_posted_to_philgeps']) ? 1 : 0,
            'philgeps_reference' => trim($data['philgeps_reference'] ?? ''),
            'philgeps_posting_deadline' => array_key_exists('philgeps_posting_deadline', $data)
                ? (!empty($data['philgeps_posting_deadline']) ? $data['philgeps_posting_deadline'] : null)
                : ($existing->philgeps_posting_deadline ?? null),
            'status' => trim($data['status'] ?? 'draft'),
            'twg_request_status' => trim((string) ($data['twg_request_status'] ?? 'not_requested')) ?: 'not_requested',
            'twg_requested_at' => !empty($data['twg_requested_at']) ? $data['twg_requested_at'] : null,
            'twg_requested_by' => !empty($data['twg_requested_by']) ? (int) $data['twg_requested_by'] : null,
            'twg_accepted_by' => !empty($data['twg_accepted_by']) ? (int) $data['twg_accepted_by'] : null,
            'twg_accepted_at' => !empty($data['twg_accepted_at']) ? $data['twg_accepted_at'] : null,
            'twg_reopened_to_group' => !empty($data['twg_reopened_to_group']) ? 1 : 0,
            'twg_review_locked' => !empty($data['twg_review_locked']) ? 1 : 0,
            'twg_review_locked_at' => !empty($data['twg_review_locked_at']) ? $data['twg_review_locked_at'] : null,
            'twg_review_locked_by' => !empty($data['twg_review_locked_by']) ? (int) $data['twg_review_locked_by'] : null,
            'quotation_locked' => !empty($data['quotation_locked']) ? 1 : 0,
            'quotation_locked_at' => !empty($data['quotation_locked_at']) ? $data['quotation_locked_at'] : null,
            'quotation_locked_by' => !empty($data['quotation_locked_by']) ? (int) $data['quotation_locked_by'] : null,
            'remarks' => trim($data['remarks'] ?? ''),
            'signatory_preset_id' => $preset_id ?: null,
            'signatories_json' => $signatories_json,
        ];

        $rfq_table = db_prefix() . 'pr_rfqs';
        if ($this->db->field_exists('header_locked', $rfq_table)) {
            $payload['header_locked'] = !empty($data['header_locked']) ? 1 : 0;
        }
        if ($this->db->field_exists('header_locked_at', $rfq_table)) {
            $payload['header_locked_at'] = !empty($data['header_locked_at']) ? $data['header_locked_at'] : null;
        }
        if ($this->db->field_exists('header_locked_by', $rfq_table)) {
            $payload['header_locked_by'] = !empty($data['header_locked_by']) ? (int) $data['header_locked_by'] : null;
        }
        foreach ([
            'evaluation_source' => trim((string) ($data['evaluation_source'] ?? '')),
            'buyer_review_locked' => !empty($data['buyer_review_locked']) ? 1 : 0,
            'buyer_review_locked_at' => !empty($data['buyer_review_locked_at']) ? $data['buyer_review_locked_at'] : null,
            'buyer_review_locked_by' => !empty($data['buyer_review_locked_by']) ? (int) $data['buyer_review_locked_by'] : null,
            'signing_ready_at' => !empty($data['signing_ready_at']) ? $data['signing_ready_at'] : null,
            'signing_ready_by' => !empty($data['signing_ready_by']) ? (int) $data['signing_ready_by'] : null,
            'signature_started_at' => !empty($data['signature_started_at']) ? $data['signature_started_at'] : null,
            'signature_started_by' => !empty($data['signature_started_by']) ? (int) $data['signature_started_by'] : null,
        ] as $field => $value) {
            if ($this->db->field_exists($field, $rfq_table)) {
                $payload[$field] = $value;
            }
        }
        foreach ([
            'chief_review_status' => trim((string) ($data['chief_review_status'] ?? '')),
            'chief_reviewed_at' => !empty($data['chief_reviewed_at']) ? $data['chief_reviewed_at'] : null,
            'chief_reviewed_by' => !empty($data['chief_reviewed_by']) ? (int) $data['chief_reviewed_by'] : null,
            'chief_review_remarks' => trim((string) ($data['chief_review_remarks'] ?? '')),
        ] as $field => $value) {
            if (!$this->db->field_exists($field, $rfq_table)) {
                continue;
            }

            if (array_key_exists($field, $data)) {
                $payload[$field] = $value;
            } elseif ($existing && isset($existing->{$field})) {
                $payload[$field] = $existing->{$field};
            } else {
                $payload[$field] = $field === 'chief_review_status' ? '' : null;
            }
        }
        foreach ([
            'philgeps_manual_complete',
            'philgeps_manual_completed_at',
            'philgeps_manual_completed_by',
            'philgeps_manual_reopened',
            'philgeps_manual_reopened_at',
            'philgeps_manual_reopened_by',
            'canvass_manual_complete',
            'canvass_manual_completed_at',
            'canvass_manual_completed_by',
            'canvass_manual_reopened',
            'canvass_manual_reopened_at',
            'canvass_manual_reopened_by',
        ] as $field) {
            if (!$this->db->field_exists($field, $rfq_table)) {
                continue;
            }

            if (array_key_exists($field, $data)) {
                $payload[$field] = $data[$field];
            } elseif ($existing && isset($existing->{$field})) {
                $payload[$field] = $existing->{$field};
            } else {
                $payload[$field] = in_array($field, ['philgeps_manual_complete', 'philgeps_manual_reopened', 'canvass_manual_complete', 'canvass_manual_reopened'], true) ? 0 : null;
            }
        }

        if ($existing) {
            $this->db->where('id', $existing->id)->update($rfq_table, $payload);
            $rfq_id = (int) $existing->id;
        } else {
            $this->db->insert($rfq_table, $payload);
            $rfq_id = (int) $this->db->insert_id();
        }

        $this->db->where('rfq_id', $rfq_id)->delete(db_prefix() . 'pr_rfq_recipients');
        foreach ($recipients as $recipient) {
            $vendor_id = (int) ($recipient['vendor_id'] ?? 0);
            if ($vendor_id <= 0 || empty($recipient['selected'])) {
                continue;
            }

            $recipient_payload = [
                'rfq_id' => $rfq_id,
                'vendor_id' => $vendor_id,
                'served_at' => !empty($recipient['served_at']) ? $recipient['served_at'] : null,
                'service_channel' => trim($recipient['service_channel'] ?? ''),
                'status' => trim($recipient['status'] ?? 'served'),
            ];
            $recipient_table = db_prefix() . 'pr_rfq_recipients';
            if ($this->db->field_exists('response_status', $recipient_table)) {
                $recipient_payload['response_status'] = trim((string) ($recipient['response_status'] ?? 'pending')) ?: 'pending';
            }
            if ($this->db->field_exists('response_notes', $recipient_table)) {
                $recipient_payload['response_notes'] = trim((string) ($recipient['response_notes'] ?? ''));
            }
            if ($this->db->field_exists('responded_at', $recipient_table)) {
                $recipient_payload['responded_at'] = !empty($recipient['responded_at']) ? $recipient['responded_at'] : null;
            }
            $this->db->insert($recipient_table, $recipient_payload);
        }

        return $rfq_id;
    }

    /**
     * Saves the RFQ workspace with quotations, recipients, and optional TWG assignment syncing.
     */
    public function save_rfq_workspace($pr_id, array $rfq_data, array $quotations = [], array $twg_staff_ids = [], $actor_user_id = 0, array $rfq_recipients = [], $notify_twg_assignments = false, $sync_twg_assignments = false)
    {
        $resolved_recipients = $this->resolve_rfq_recipients($rfq_recipients);
        if (empty($resolved_recipients)) {
            $resolved_recipients = $this->build_rfq_recipients_from_quotations($quotations);
        }

        if (!array_key_exists('twg_request_status', $rfq_data)) {
            $rfq_data['twg_request_status'] = !empty($twg_staff_ids) ? 'requested' : 'not_requested';
        }
        if (!array_key_exists('twg_requested_at', $rfq_data)) {
            $rfq_data['twg_requested_at'] = !empty($twg_staff_ids) ? date('Y-m-d H:i:s') : null;
        }
        if (!array_key_exists('twg_requested_by', $rfq_data)) {
            $rfq_data['twg_requested_by'] = !empty($twg_staff_ids) ? (int) $actor_user_id : null;
        }

        if (empty($quotations)) {
            $rfq_id = $this->save_rfq($pr_id, $rfq_data, $resolved_recipients);
            if (!$rfq_id) {
                return ['rfq_id' => 0, 'quotation_ids' => []];
            }
            if ($sync_twg_assignments) {
                $this->sync_rfq_twg_assignments((int) $rfq_id, $twg_staff_ids, (int) $actor_user_id, $notify_twg_assignments);
            }
            return ['rfq_id' => (int) $rfq_id, 'quotation_ids' => []];
        }

        $rfq_id = $this->save_rfq($pr_id, $rfq_data, []);
        if (!$rfq_id) {
            return ['rfq_id' => 0, 'quotation_ids' => []];
        }

        $saved_quotation_ids = [];
        foreach ($quotations as $quote_index => $quotation) {
            $company_name = trim((string) ($quotation['company_name'] ?? ''));
            $vendor_id = $this->resolve_or_create_vendor_for_quotation($quotation);
            if ($vendor_id <= 0 && $company_name === '') {
                continue;
            }

            $quotation_items = [];
            foreach ((array) ($quotation['items'] ?? []) as $item) {
                if ((int) ($item['pr_item_id'] ?? 0) <= 0) {
                    continue;
                }
                $quotation_items[] = $item;
            }
            if (empty($quotation_items)) {
                continue;
            }

            $quotation_payload = [
                'quotation_id' => $quotation['quotation_id'] ?? 0,
                'vendor_id' => $vendor_id,
                'company_name' => $company_name,
                'address' => $quotation['address'] ?? '',
                'tin' => $quotation['tin'] ?? '',
                'contact_number' => $quotation['contact_number'] ?? '',
                'email' => $quotation['email'] ?? '',
                'committed_delivery_period' => $quotation['committed_delivery_period'] ?? '',
                'quotation_number' => $quotation['quotation_number'] ?? '',
                'quoted_at' => $quotation['quoted_at'] ?? '',
                'served_at' => $quotation['served_at'] ?? '',
                'service_channel' => $quotation['service_channel'] ?? '',
                'status' => $quotation['status'] ?? 'received',
                'remarks' => $quotation['remarks'] ?? '',
            ];
            $saved_quotation_id = $this->save_quotation($pr_id, $quotation_payload, $quotation_items);
            if ($saved_quotation_id) {
                $saved_quotation_ids[$quote_index] = (int) $saved_quotation_id;
            }
        }

        $kept_vendor_ids = array_values(array_unique(array_filter(array_map(function ($recipient) {
            return (int) ($recipient['vendor_id'] ?? 0);
        }, $resolved_recipients))));
        $this->purge_removed_rfq_vendor_data((int) $rfq_id, $kept_vendor_ids);
        $this->save_rfq($pr_id, $rfq_data, $resolved_recipients);
        if ($sync_twg_assignments) {
            $this->sync_rfq_twg_assignments((int) $rfq_id, $twg_staff_ids, (int) $actor_user_id, $notify_twg_assignments);
        }

        return ['rfq_id' => (int) $rfq_id, 'quotation_ids' => $saved_quotation_ids];
    }

    /**
     * Removes quotation rows, items, and attachments for vendors no longer kept in the RFQ recipient set.
     */
    public function purge_removed_rfq_vendor_data($rfq_id, array $kept_vendor_ids = [])
    {
        $rfq_id = (int) $rfq_id;
        if ($rfq_id <= 0) {
            return;
        }

        $quotation_rows = $this->db->select('id, vendor_id')
            ->from(db_prefix() . 'pr_vendor_quotations')
            ->where('rfq_id', $rfq_id)
            ->get()
            ->result_object();

        foreach ($quotation_rows as $quotation) {
            $vendor_id = (int) ($quotation->vendor_id ?? 0);
            if ($vendor_id > 0 && in_array($vendor_id, $kept_vendor_ids, true)) {
                continue;
            }

            $attachments = $this->get_quotation_attachments((int) $quotation->id);
            foreach ($attachments as $attachment) {
                $file_path = trim((string) ($attachment->file_path ?? ''));
                if ($file_path !== '') {
                    $absolute = FCPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $file_path), DIRECTORY_SEPARATOR);
                    if (is_file($absolute)) {
                        @unlink($absolute);
                    }
                }
            }

            $this->db->where('quotation_id', (int) $quotation->id)->delete(db_prefix() . 'pr_vendor_quotation_attachments');
            $this->db->where('quotation_id', (int) $quotation->id)->delete(db_prefix() . 'pr_vendor_quotation_items');
            $this->db->where('id', (int) $quotation->id)->delete(db_prefix() . 'pr_vendor_quotations');
        }
    }

    /**
     * Resolves RFQ recipient rows into vendor-backed recipient payloads.
     */
    public function resolve_rfq_recipients(array $rfq_recipients = [])
    {
        $resolved = [];
        foreach ($rfq_recipients as $recipient) {
            $vendor_id = $this->resolve_or_create_vendor_for_quotation([
                'vendor_id' => $recipient['vendor_id'] ?? 0,
                'company_name' => $recipient['company_name'] ?? '',
                'address' => $recipient['address'] ?? '',
                'tin' => $recipient['tin'] ?? '',
                'contact_number' => $recipient['contact_number'] ?? '',
                'email' => $recipient['email'] ?? '',
            ]);
            if ($vendor_id <= 0) {
                continue;
            }

            $resolved[] = [
                'vendor_id' => $vendor_id,
                'selected' => !empty($recipient['selected']) ? 1 : 0,
                'served_at' => $recipient['served_at'] ?? null,
                'service_channel' => $recipient['service_channel'] ?? '',
                'status' => $recipient['status'] ?? 'served',
                'response_status' => $recipient['response_status'] ?? 'pending',
                'response_notes' => $recipient['response_notes'] ?? '',
                'responded_at' => $recipient['responded_at'] ?? null,
            ];
        }

        return $resolved;
    }

    /**
     * Builds recipient rows automatically from the saved quotation set.
     */
    public function build_rfq_recipients_from_quotations(array $quotations = [])
    {
        $recipients = [];
        foreach ($quotations as $quotation) {
            $vendor_id = $this->resolve_or_create_vendor_for_quotation($quotation);
            if ($vendor_id <= 0) {
                continue;
            }

            $response_status = 'responded';
            if (in_array((string) ($quotation['status'] ?? ''), ['declined', 'no_response'], true)) {
                $response_status = (string) ($quotation['status'] ?? 'pending');
            }

            $recipients[] = [
                'vendor_id' => $vendor_id,
                'selected' => 1,
                'served_at' => $quotation['served_at'] ?? ($quotation['quoted_at'] ?? null),
                'service_channel' => $quotation['service_channel'] ?? '',
                'status' => 'served',
                'response_status' => $response_status,
                'response_notes' => '',
                'responded_at' => !empty($quotation['quoted_at']) ? $quotation['quoted_at'] : null,
            ];
        }

        return $recipients;
    }

    /**
     * Rebuilds a plain recipient payload list from the currently saved RFQ recipients.
     */
    public function build_existing_rfq_recipient_rows($rfq_id)
    {
        $rows = [];
        foreach ($this->get_rfq_recipients((int) $rfq_id) as $recipient) {
            $rows[] = [
                'vendor_id' => (int) ($recipient->vendor_id ?? 0),
                'selected' => 1,
                'served_at' => $recipient->served_at ?? null,
                'service_channel' => $recipient->service_channel ?? '',
                'status' => $recipient->status ?? 'served',
                'response_status' => $recipient->response_status ?? 'pending',
                'response_notes' => $recipient->response_notes ?? '',
                'responded_at' => $recipient->responded_at ?? null,
            ];
        }

        return $rows;
    }

    protected function get_rfq_by_id($rfq_id)
    {
        return $this->db->where('id', (int) $rfq_id)->get(db_prefix() . 'pr_rfqs')->row();
    }

    public function rfq_signatory_snapshot_needs_refresh($signatories_json)
    {
        if (empty($signatories_json)) {
            return true;
        }

        $decoded = json_decode((string) $signatories_json, true);
        if (!is_array($decoded) || empty($decoded)) {
            return true;
        }

        if (count($decoded) <= 1) {
            return true;
        }

        foreach ($decoded as $entry) {
            if (!is_array($entry) || !array_key_exists('signing_order', $entry)) {
                return true;
            }
            if ((string) ($entry['role_code'] ?? '') === 'ROLE_PROCUREMENT_BUYER') {
                return true;
            }
        }

        return false;
    }

    public function build_current_rfq_signatory_snapshot_json($pr_id)
    {
        $snapshot = $this->facade->rfq_bridge_get_pr_workflow_snapshot((int) $pr_id);
        $pr = $snapshot['pr'] ?? null;
        if (!$pr) {
            return null;
        }

        if (!empty($snapshot['rfq']) && is_object($snapshot['rfq'])) {
            $snapshot['rfq']->signatories_json = null;
        }

        $signatories = $this->facade->rfq_bridge_resolve_document_signatories('rfq', $pr, $snapshot, $this->facade->get_approval_history((int) $pr_id));
        return $this->facade->rfq_bridge_encode_signatory_snapshot($signatories);
    }

    public function send_daily_twg_review_reminders()
    {
        $today = date('Y-m-d');
        $option_key = 'pr_twg_daily_reminder_last_run';
        if ((string) get_option($option_key) === $today) {
            return;
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table)) {
            return;
        }

        $rows = $this->db->select('id, pr_id, twg_request_status, twg_accepted_by', false)
            ->from($rfq_table)
            ->where_in('twg_request_status', ['requested', 'accepted'])
            ->get()
            ->result();

        foreach ($rows as $rfq) {
            $pr = $this->get_request((int) ($rfq->pr_id ?? 0));
            if (!$pr) {
                continue;
            }

            $target_ids = [];
            $message = '';
            if ((string) ($rfq->twg_request_status ?? '') === 'accepted' && !empty($rfq->twg_accepted_by)) {
                $target_ids[] = (int) $rfq->twg_accepted_by;
                $message = 'Urgent: TWG review is still pending completion.';
            } else {
                if (!empty($rfq->twg_reopened_to_group)) {
                    foreach ($this->get_twg_staff_options($pr) as $staff_option) {
                        $target_ids[] = (int) ($staff_option['staffid'] ?? 0);
                    }
                } else {
                    $assignments = $this->get_rfq_twg_assignments((int) $rfq->id);
                    foreach ($assignments as $assignment) {
                        $target_ids[] = (int) ($assignment->staff_id ?? 0);
                    }
                    if (empty($target_ids)) {
                        foreach ($this->get_twg_staff_options($pr) as $staff_option) {
                            $target_ids[] = (int) ($staff_option['staffid'] ?? 0);
                        }
                    }
                }
                $message = 'Urgent: TWG review is still pending acceptance.';
            }

            $target_ids = array_values(array_unique(array_filter(array_map('intval', $target_ids))));
            if (empty($target_ids)) {
                continue;
            }

            $link = 'procurement_request/workflow/twg_review/' . (int) $pr->id . '?twg_reminder=' . date('Ymd');
            foreach ($target_ids as $target_id) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $target_id,
                    'fromcompany' => true,
                    'link' => $link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        $message,
                    ]),
                ]);
            }
            if (function_exists('pusher_trigger_notification')) {
                pusher_trigger_notification($target_ids);
            }
        }

        if (get_option($option_key) === false || get_option($option_key) === null) {
            add_option($option_key, $today);
        } else {
            update_option($option_key, $today);
        }
    }

    public function send_daily_philgeps_deadline_reminders()
    {
        $today = date('Y-m-d');
        $option_key = 'pr_philgeps_deadline_reminder_last_run';
        if ((string) get_option($option_key) === $today) {
            return;
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table) || !$this->db->field_exists('philgeps_posting_deadline', $rfq_table)) {
            return;
        }

        $warning_threshold = max(1, (int) $this->facade->get_setting('philgeps_warning_threshold_days', '2'));
        $rows = $this->db->select('id, pr_id, philgeps_posting_deadline, philgeps_reference, philgeps_manual_complete', false)
            ->from($rfq_table)
            ->where('philgeps_posting_deadline IS NOT NULL', null, false)
            ->group_start()
                ->where('philgeps_manual_complete', 0)
                ->or_where('philgeps_manual_complete IS NULL', null, false)
            ->group_end()
            ->get()
            ->result();

        foreach ($rows as $rfq) {
            $deadline = trim((string) ($rfq->philgeps_posting_deadline ?? ''));
            if ($deadline === '') {
                continue;
            }

            $days_remaining = (int) floor((strtotime($deadline . ' 00:00:00') - strtotime($today . ' 00:00:00')) / 86400);
            if ($days_remaining > $warning_threshold) {
                continue;
            }

            $pr = $this->facade->get_request((int) ($rfq->pr_id ?? 0));
            if (!$pr || !$this->rfq_requires_philgeps($pr)) {
                continue;
            }

            $target_ids = array_values(array_unique(array_filter(array_map('intval', array_merge(
                (array) $this->facade->find_hierarchy_staff_ids_by_role_codes(['office_head', 'staff', 'focal_person'], ['office_key' => 'bac_secretariat_office']),
                (array) $this->facade->find_hierarchy_staff_ids_by_role_codes(['office_head', 'staff'], ['office_key' => 'procurement_office'])
            )))));

            $target_ids = array_values(array_filter($target_ids, function ($staff_id) {
                return (int) $staff_id > 0 && ($this->facade->has_role((int) $staff_id, 'bac_secretariat') || $this->facade->has_role((int) $staff_id, 'bac_sec_admin'));
            }));
            if (empty($target_ids)) {
                continue;
            }

            if ($days_remaining < 0) {
                $message = 'PhilGEPS posting deadline is overdue by ' . abs($days_remaining) . ' day(s).';
            } elseif ($days_remaining === 0) {
                $message = 'PhilGEPS posting deadline is due today.';
            } else {
                $message = 'PhilGEPS posting deadline is due in ' . $days_remaining . ' day(s).';
            }

            $link = 'procurement_request/workflow/rfq/' . (int) $pr->id . '#tab-rfq-philgeps';
            foreach ($target_ids as $target_id) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $target_id,
                    'fromcompany' => true,
                    'link' => $link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        $message,
                    ]),
                ]);
            }

            if (function_exists('pusher_trigger_notification')) {
                pusher_trigger_notification($target_ids);
            }
        }

        if (get_option($option_key) === false || get_option($option_key) === null) {
            add_option($option_key, $today);
        } else {
            update_option($option_key, $today);
        }
    }
}
