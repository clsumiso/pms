<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_document_model extends CI_Model
{
    protected $facade;
    protected $runtime_staff_signature_cache    = [];
    protected $runtime_validation_state_cache   = [];
    protected $runtime_signatory_states_cache   = [];

    /**
     * Attaches the compatibility facade so document logic can reuse workflow and request helpers during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Loads a financial document header for the PR and normalizes legacy field aliases.
     */
    public function get_financial_document_by_pr($pr_id, $document_type)
    {
        $row = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->get(db_prefix() . 'pr_financial_documents')
            ->row_object();

        return $this->normalize_financial_document($row, $document_type);
    }

    /**
     * Loads item rows for a financial document.
     */
    public function get_financial_document_items($document_id)
    {
        return $this->db->where('financial_document_id', (int) $document_id)
            ->order_by('sequence_no', 'ASC')
            ->order_by('id', 'ASC')
            ->get(db_prefix() . 'pr_financial_document_items')
            ->result_object();
    }

    /**
     * Saves a financial document header and replaces its line items.
     */
    public function save_financial_document($pr_id, $document_type, array $data, array $items = [])
    {
        $existing = $this->get_financial_document_by_pr($pr_id, $document_type);
        $document_number = trim((string) ($data['document_number'] ?? ''));
        if ($document_number === '') {
            $document_number = $this->generate_document_number($document_type, $pr_id);
        }

        $payload = [
            'pr_id' => (int) $pr_id,
            'document_type' => (string) $document_type,
            'document_number' => $document_number,
            'document_date' => !empty($data['document_date']) ? $data['document_date'] : null,
            'payee' => trim((string) ($data['payee'] ?? '')),
            'supplier_name' => trim((string) ($data['supplier_name'] ?? '')),
            'po_number' => trim((string) ($data['po_number'] ?? '')),
            'po_date' => !empty($data['po_date']) ? $data['po_date'] : null,
            'tin' => trim((string) ($data['tin'] ?? '')),
            'address' => trim((string) ($data['address'] ?? '')),
            'responsibility_center_code' => trim((string) ($data['responsibility_center_code'] ?? '')),
            'mfo_pap' => trim((string) ($data['mfo_pap'] ?? '')),
            'mode_of_payment' => trim((string) ($data['mode_of_payment'] ?? '')),
            'allotment_class' => trim((string) ($data['allotment_class'] ?? '')),
            'particulars' => trim((string) ($data['particulars'] ?? '')),
            'supporting_document_refs' => trim((string) ($data['supporting_document_refs'] ?? '')),
            'certified_cash_available' => !empty($data['certified_cash_available']) ? 1 : 0,
            'certified_subject_to_authority' => !empty($data['certified_subject_to_authority']) ? 1 : 0,
            'certified_supporting_documents' => !empty($data['certified_supporting_documents']) ? 1 : 0,
            'receipt_check_ada_no' => trim((string) ($data['receipt_check_ada_no'] ?? '')),
            'receipt_date' => !empty($data['receipt_date']) ? $data['receipt_date'] : null,
            'receipt_bank_name_account_number' => trim((string) ($data['receipt_bank_name_account_number'] ?? '')),
            'receipt_printed_name' => trim((string) ($data['receipt_printed_name'] ?? '')),
            'receipt_signature_note' => trim((string) ($data['receipt_signature_note'] ?? '')),
            'receipt_official_receipt_reference' => trim((string) ($data['receipt_official_receipt_reference'] ?? '')),
            'receipt_jev_no' => trim((string) ($data['receipt_jev_no'] ?? '')),
            'amount_in_words' => trim((string) ($data['amount_in_words'] ?? '')),
            'status' => trim((string) ($data['status'] ?? 'draft')),
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update(db_prefix() . 'pr_financial_documents', $payload);
            $document_id = (int) $existing->id;
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert(db_prefix() . 'pr_financial_documents', $payload);
            $document_id = (int) $this->db->insert_id();
        }

        $this->db->where('financial_document_id', $document_id)->delete(db_prefix() . 'pr_financial_document_items');
        foreach ($items as $item) {
            if (trim((string) ($item['account_code'] ?? '')) === ''
                && trim((string) ($item['account_title'] ?? '')) === ''
                && trim((string) ($item['uacs_code'] ?? '')) === ''
                && trim((string) ($item['responsibility_code'] ?? '')) === ''
                && trim((string) ($item['mfo_pap'] ?? '')) === ''
                && (float) ($item['amount'] ?? 0) <= 0
                && (float) ($item['debit'] ?? 0) <= 0
                && (float) ($item['credit'] ?? 0) <= 0
                && trim((string) ($item['remarks'] ?? '')) === '') {
                continue;
            }

            $this->db->insert(db_prefix() . 'pr_financial_document_items', [
                'financial_document_id' => $document_id,
                'sequence_no' => (int) ($item['sequence_no'] ?? 0),
                'account_title' => trim((string) ($item['account_title'] ?? '')),
                'account_code' => trim((string) ($item['account_code'] ?? '')),
                'uacs_code' => trim((string) ($item['uacs_code'] ?? '')),
                'responsibility_code' => trim((string) ($item['responsibility_code'] ?? '')),
                'mfo_pap' => trim((string) ($item['mfo_pap'] ?? '')),
                'debit' => (float) ($item['debit'] ?? 0),
                'credit' => (float) ($item['credit'] ?? 0),
                'amount' => (float) ($item['amount'] ?? 0),
                'remarks' => trim((string) ($item['remarks'] ?? '')),
            ]);
        }

        return $document_id;
    }

    /**
     * Loads an inventory document header for the PR and normalizes legacy field aliases.
     */
    public function get_inventory_document_by_pr($pr_id, $document_type)
    {
        $row = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->get(db_prefix() . 'pr_inventory_documents')
            ->row_object();

        return $this->normalize_inventory_document($row, $document_type);
    }

    /**
     * Loads item rows for an inventory document.
     */
    public function get_inventory_document_items($document_id)
    {
        return $this->db->select('*, item_condition AS condition', false)
            ->where('inventory_document_id', (int) $document_id)
            ->order_by('sequence_no', 'ASC')
            ->order_by('id', 'ASC')
            ->get(db_prefix() . 'pr_inventory_document_items')
            ->result_object();
    }

    /**
     * Saves an inventory document header and replaces its line items.
     */
    public function save_inventory_document($pr_id, $document_type, array $data, array $items = [])
    {
        $existing = $this->get_inventory_document_by_pr($pr_id, $document_type);
        $document_number = trim((string) ($data['document_number'] ?? ''));
        if ($document_number === '') {
            $document_number = $this->generate_document_number($document_type, $pr_id);
        }

        $payload = [
            'pr_id' => (int) $pr_id,
            'document_type' => (string) $document_type,
            'document_number' => $document_number,
            'document_date' => !empty($data['document_date']) ? $data['document_date'] : null,
            'supplier_name' => trim((string) ($data['supplier_name'] ?? '')),
            'po_number' => trim((string) ($data['po_number'] ?? '')),
            'po_date' => !empty($data['po_date']) ? $data['po_date'] : null,
            'delivery_date' => !empty($data['delivery_date']) ? $data['delivery_date'] : null,
            'receipt_date' => !empty($data['receipt_date']) ? $data['receipt_date'] : null,
            'acceptance_status' => trim((string) ($data['acceptance_status'] ?? '')),
            'acceptance_partial_quantity' => (float) ($data['acceptance_partial_quantity'] ?? 0),
            'division' => trim((string) ($data['division'] ?? '')),
            'entity_name' => trim((string) ($data['entity_name'] ?? '')),
            'requestor_division' => trim((string) ($data['requestor_division'] ?? '')),
            'requestor_office' => trim((string) ($data['requestor_office'] ?? '')),
            'requisitioning_office' => trim((string) ($data['requisitioning_office'] ?? '')),
            'responsibility_center_code' => trim((string) ($data['responsibility_center_code'] ?? '')),
            'invoice_number' => trim((string) ($data['invoice_number'] ?? '')),
            'invoice_date' => !empty($data['invoice_date']) ? $data['invoice_date'] : null,
            'fund_cluster' => trim((string) ($data['fund_cluster'] ?? '')),
            'numbering_mode' => trim((string) ($data['numbering_mode'] ?? 'manual')) ?: 'manual',
            'purpose' => trim((string) ($data['purpose'] ?? '')),
            'inspection_notes' => trim((string) ($data['inspection_notes'] ?? '')),
            'status' => trim((string) ($data['status'] ?? 'draft')),
            'remarks' => trim((string) ($data['remarks'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update(db_prefix() . 'pr_inventory_documents', $payload);
            $document_id = (int) $existing->id;
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert(db_prefix() . 'pr_inventory_documents', $payload);
            $document_id = (int) $this->db->insert_id();
        }

        $this->db->where('inventory_document_id', $document_id)->delete(db_prefix() . 'pr_inventory_document_items');
        foreach ($items as $item) {
            if ((int) ($item['pr_item_id'] ?? 0) <= 0
                && trim((string) ($item['general_name'] ?? '')) === ''
                && trim((string) ($item['stock_number'] ?? '')) === '') {
                continue;
            }

            $this->db->insert(db_prefix() . 'pr_inventory_document_items', [
                'inventory_document_id' => $document_id,
                'sequence_no' => (int) ($item['sequence_no'] ?? 0),
                'pr_item_id' => !empty($item['pr_item_id']) ? (int) $item['pr_item_id'] : null,
                'stock_number' => trim((string) ($item['stock_number'] ?? '')),
                'uom' => trim((string) ($item['uom'] ?? '')),
                'general_name' => trim((string) ($item['general_name'] ?? '')),
                'unit_cost' => (float) ($item['unit_cost'] ?? 0),
                'total_amount' => (float) ($item['total_amount'] ?? 0),
                'qty_ordered' => (float) ($item['qty_ordered'] ?? 0),
                'qty_delivered' => (float) ($item['qty_delivered'] ?? 0),
                'qty_requested' => (float) ($item['qty_requested'] ?? 0),
                'qty_issued' => (float) ($item['qty_issued'] ?? 0),
                'item_condition' => trim((string) ($item['item_condition'] ?? '')),
                'remarks' => trim((string) ($item['remarks'] ?? '')),
            ]);
        }

        return $document_id;
    }

    /**
     * Advances the workflow when a document-owned step is completed in its workspace.
     */
    public function sync_document_workflow_step($pr_id, $document_type, $status, $staff_id = null, $remarks = '')
    {
        $status = trim((string) $status);
        if (!in_array($status, ['completed', 'approved'], true)) {
            return false;
        }

        $step_code_map = [
            'ors' => 'budget_office',
            'bur' => 'budget_office',
            'dv' => 'accounting_or_fms',
            'iar' => 'goods_acceptance',
            'ris' => 'goods_acceptance',
        ];

        $step_code = $step_code_map[(string) $document_type] ?? '';
        if ($step_code === '') {
            return false;
        }

        $current = $this->facade->get_current_workflow_step((int) $pr_id);
        if (!$current || $current->step_code !== $step_code) {
            return false;
        }

        $this->facade->document_bridge_mark_step_as_completed((int) $pr_id, $step_code, (int) ($staff_id ?: 0), 'document_completed', $remarks ?: strtoupper($document_type) . ' completed');
        $this->facade->document_bridge_activate_next_pending_step((int) $pr_id, 'assigned', (int) ($staff_id ?: 0));

        return true;
    }

    /**
     * Builds the next document number preview using the configured format for the document type.
     */
    public function preview_document_number($document_type, $pr_id)
    {
        return $this->generate_document_number((string) $document_type, (int) $pr_id);
    }

    /**
     * Loads a staff member's saved signature record.
     */
    public function get_staff_signature($staff_id)
    {
        $staff_id = (int) $staff_id;
        if (array_key_exists($staff_id, $this->runtime_staff_signature_cache)) {
            return $this->runtime_staff_signature_cache[$staff_id];
        }

        $signature = $this->db->select('id, staff_id, file_name, stored_name, file_path, uploaded_at')
            ->where('staff_id', $staff_id)
            ->limit(1)
            ->get(db_prefix() . 'pr_staff_signatures')
            ->row_object();

        $this->runtime_staff_signature_cache[$staff_id] = $signature ?: null;

        return $this->runtime_staff_signature_cache[$staff_id];
    }

    /**
     * Saves or replaces a staff member's signature record.
     */
    public function save_staff_signature($staff_id, array $data)
    {
        $table = db_prefix() . 'pr_staff_signatures';
        $existing = $this->get_staff_signature($staff_id);
        $payload = [
            'staff_id' => (int) $staff_id,
            'file_name' => $data['file_name'],
            'stored_name' => $data['stored_name'],
            'file_path' => $data['file_path'],
            'uploaded_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing) {
            $this->db->where('staff_id', (int) $staff_id)->update($table, $payload);
            $this->runtime_staff_signature_cache[(int) $staff_id] = null;
            return $existing->id;
        }

        $this->db->insert($table, $payload);
        $this->runtime_staff_signature_cache[(int) $staff_id] = null;
        return (int) $this->db->insert_id();
    }

    /**
     * Deletes a staff member's signature record and returns the removed row.
     */
    public function delete_staff_signature($staff_id)
    {
        $signature = $this->get_staff_signature($staff_id);
        if ($signature) {
            $this->db->where('staff_id', (int) $staff_id)->delete(db_prefix() . 'pr_staff_signatures');
        }

        $this->runtime_staff_signature_cache[(int) $staff_id] = null;

        return $signature;
    }

    /**
     * Checks whether a staff member can print a document based on readiness, role access, and signatory preview rules.
     */
    public function can_print_document_type($pr, $staff_id, $document_type)
    {
        if (!$pr || !$staff_id) {
            return false;
        }

        if (!$this->facade->can_view_pr($pr, (int) $staff_id)) {
            return false;
        }

        $config = $this->facade->document_bridge_get_document_type_config($document_type);
        if ($config && empty($config->is_printable)) {
            return false;
        }

        $document_type = (string) $document_type;
        $is_signatory_preview = $this->can_preview_document_type_as_signatory((int) $pr->id, $document_type, (int) $staff_id);
        // RFQ workspace handlers should be able to open the printable RFQ directly from the served tab
        // even before later document-readiness milestones are completed.
        if ($document_type === 'rfq' && $this->facade->can_staff_access_rfq_workspace($pr, (int) $staff_id)) {
            return true;
        }
        // Inventory and finance workspaces are currently in review-first mode, so users who can open
        // the workspace should also be able to preview the printable even before strict completion.
        if (in_array($document_type, ['ors', 'bur', 'dv', 'iar', 'ris'], true)) {
            return true;
        }
        if (!$is_signatory_preview && !$this->is_printable_document_ready((int) $pr->id, $document_type)) {
            return false;
        }

        $table = db_prefix() . 'pr_print_access';
        if (!$this->db->table_exists($table)) {
            return in_array($document_type, ['pr', 'rfq', 'abstract', 'po'], true);
        }

        $entries = $this->db->where('document_type', $document_type)->get($table)->result_object();
        if (empty($entries)) {
            return $this->facade->is_bac_sec_admin((int) $staff_id) || $is_signatory_preview;
        }

        $staff_roles = $this->facade->get_staff_pr_role_codes((int) $staff_id, (int) $pr->id);
        foreach ($entries as $entry) {
            if (!empty($entry->user_id) && (int) $entry->user_id === (int) $staff_id) {
                return true;
            }

            if (!empty($entry->role_code) && in_array((string) $entry->role_code, $staff_roles, true)) {
                return true;
            }
        }

        return $is_signatory_preview;
    }

    /**
     * Checks whether the staff member is one of the resolved signatories for the document.
     */
    public function is_staff_document_signatory($pr_id, $document_type, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        $signatories = $this->get_document_signatory_states((int) $pr_id, (string) $document_type, $staff_id);
        foreach ($signatories as $signatory) {
            if ((int) ($signatory['staff_id'] ?? 0) === $staff_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Allows signatories to preview draft-ready documents before general printable access is opened.
     */
    public function can_preview_document_type_as_signatory($pr_id, $document_type, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $document_type = (string) $document_type;

        if ($staff_id <= 0 || !$this->is_staff_document_signatory($pr_id, $document_type, $staff_id)) {
            return false;
        }

        switch ($document_type) {
            case 'abstract':
                $abstract = $this->facade->get_abstract_by_pr($pr_id);
                $items = $abstract ? $this->facade->get_abstract_items((int) $abstract->id) : [];
                return (bool) ($abstract && !empty($items));

            case 'po':
                $po = $this->facade->get_purchase_order_by_pr($pr_id);
                $items = $po ? $this->facade->get_purchase_order_items((int) $po->id) : [];
                return (bool) ($po && !empty($items));

            case 'rfq':
                $rfq = $this->facade->get_rfq_by_pr($pr_id);
                return (bool) ($rfq && trim((string) ($rfq->rfq_number ?? '')) !== '');
        }

        return false;
    }

    /**
     * Builds the signatory review list used by signers to preview, sign, or retract document actions.
     */
    public function get_signatory_review_documents($pr_id, $staff_id, array $document_types = ['abstract'])
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr || !$this->facade->can_view_pr($pr, (int) $staff_id)) {
            return [];
        }

        $rows = [];
        foreach ($document_types as $document_type) {
            $document_type = (string) $document_type;
            $signatory_states = $this->get_document_signatory_states((int) $pr_id, $document_type, (int) $staff_id);
            if (empty($signatory_states)) {
                continue;
            }

            $current_signatory = null;
            foreach ($signatory_states as $signatory) {
                if ((int) ($signatory['staff_id'] ?? 0) === (int) $staff_id) {
                    $current_signatory = $signatory;
                    break;
                }
            }

            if (!$current_signatory) {
                continue;
            }

            $rows[] = [
                'document_type' => $document_type,
                'label' => $this->facade->document_bridge_get_document_type_label($document_type),
                'preview_url' => admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr_id . '/' . $document_type),
                'can_preview' => $this->can_preview_document_type_as_signatory((int) $pr_id, $document_type, (int) $staff_id),
                'can_sign' => empty($current_signatory['is_signed']),
                'can_retract' => !empty($current_signatory['is_signed']) && $this->can_retract_document_signature((int) $pr_id, $document_type, (int) $staff_id),
                'current_signatory' => $current_signatory,
                'signatory_states' => $signatory_states,
            ];
        }

        return $rows;
    }

    /**
     * Loads RFQ signature tasks where the given staff member is the current actionable signer.
     */
    public function get_pending_rfq_signature_requests_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if (!$this->db->table_exists($rfq_table)) {
            return [];
        }

        $rfq_rows = $this->db->select('id, pr_id, rfq_number, evaluation_source, twg_request_status, twg_review_locked, buyer_review_locked, signing_ready_at, signature_started_at', false)
            ->from($rfq_table)
            ->where('signing_ready_at IS NOT NULL', null, false)
            ->order_by('signing_ready_at', 'DESC')
            ->get()
            ->result_object();

        $rows = [];
        foreach ($rfq_rows as $rfq) {
            $pr_id = (int) ($rfq->pr_id ?? 0);
            if ($pr_id <= 0) {
                continue;
            }

            $pr = $this->facade->get_request($pr_id);
            if (!$pr) {
                continue;
            }

            $validation = $this->get_document_validation_state($pr_id, 'rfq');
            if (empty($validation['review_complete']) || !empty($validation['signature_complete'])) {
                continue;
            }

            $signatory_states = $this->get_document_signatory_states($pr_id, 'rfq', $staff_id);
            if (empty($signatory_states)) {
                continue;
            }

            $current_actors = [];
            $signature_cluster_signed = false;
            $requestor_signature_done = false;
            $chief_signature_done = false;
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
                    if (!$signature_cluster_signed) {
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
            foreach ($current_actors as $current_actor) {
                if ((int) ($current_actor['staff_id'] ?? 0) === $staff_id) {
                    $current_user_slot = $current_actor;
                    break;
                }
            }

            if (empty($current_user_slot)) {
                continue;
            }

            $rows[] = (object) [
                'pr_id' => $pr_id,
                'pr_number' => (string) ($pr->pr_number ?? ''),
                'rfq_number' => (string) ($rfq->rfq_number ?? ''),
                'requestor_name' => (string) ($pr->requestor_name ?? $pr->requested_by_name ?? ''),
                'department_name' => (string) ($pr->department_name ?? ''),
                'purpose' => (string) ($pr->purpose ?? ''),
                'evaluation_source' => (string) ($rfq->evaluation_source ?? ''),
                'slot_label' => (string) ($current_user_slot['slot_label'] ?? 'Signatory'),
                'signing_ready_at' => $rfq->signing_ready_at ?? null,
                'signature_started_at' => $rfq->signature_started_at ?? null,
                'signature_url' => admin_url('procurement_request/purchase_request/rfq_signature/' . $pr_id),
            ];
        }

        return $rows;
    }

    /**
     * Returns the number of RFQ signature tasks currently actionable by the staff member.
     */
    public function count_pending_rfq_signature_requests_for_staff($staff_id)
    {
        return count($this->get_pending_rfq_signature_requests_for_staff((int) $staff_id));
    }

    /**
     * Lists the printable documents currently available to the viewer for a PR.
     */
    public function get_printable_document_catalog($pr_id, $staff_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $catalog = [];
        foreach ($this->facade->get_document_type_configs() as $config) {
            if (empty($config->is_printable) || !$this->can_print_document_type($pr, (int) $staff_id, (string) $config->document_type)) {
                continue;
            }

            $catalog[] = (object) [
                'document_type' => $config->document_type,
                'label' => $config->label,
                'url' => admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/' . $config->document_type),
            ];
        }

        return $catalog;
    }

    /**
     * Builds the full printable payload consumed by document views and signatory state screens.
     */
    public function build_printable_document_payload($pr_id, $document_type, $staff_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return null;
        }

        $snapshot = $this->facade->get_pr_workflow_snapshot((int) $pr_id);
        $ppmp = $this->facade->get_ppmp((int) $pr->ppmp_id);
        $history = $this->facade->get_approval_history((int) $pr_id);
        $signatories = $this->facade->rfq_bridge_resolve_document_signatories($document_type, $pr, $snapshot, $history);
        $duki_position = $this->facade->get_setting('duki_position', 'below');
        $procurement_mode_id = (int) ($pr->final_mode_of_procurement_id ?? 0);
        if ($procurement_mode_id <= 0) {
            $procurement_mode_id = (int) ($pr->mode_of_procurement_id ?? 0);
        }
        $procurement_mode = null;
        if ($procurement_mode_id > 0) {
            $procurement_modes = $this->procurement_model->get_procurement_modes(false);
            foreach ($procurement_modes as $mode_row) {
                if ((int) ($mode_row['id'] ?? 0) === $procurement_mode_id) {
                    $procurement_mode = (object) $mode_row;
                    break;
                }
            }
        }
        $rfq_requirements = [];
        foreach ($this->procurement_model->get_mode_documentary_requirements($procurement_mode_id, true) as $req_row) {
            $rfq_requirements[] = (object) ['requirement' => (string) ($req_row['requirement_text'] ?? '')];
        }
        $rfq = $snapshot['rfq'] ?? null;
        $twg_review_rows = !empty($rfq->id) ? $this->facade->get_rfq_twg_item_reviews((int) $rfq->id) : [];
        $twg_review_map = [];
        foreach ($twg_review_rows as $review_row) {
            $twg_review_map[(int) ($review_row->pr_item_id ?? 0)] = $review_row;
        }
        $twg_item_attachments = !empty($rfq->id) ? $this->facade->get_rfq_twg_item_attachments((int) $rfq->id) : [];
        $twg_attachment_map = [];
        foreach ($twg_item_attachments as $attachment_row) {
            $pr_item_id = (int) ($attachment_row->pr_item_id ?? 0);
            if (!isset($twg_attachment_map[$pr_item_id])) {
                $twg_attachment_map[$pr_item_id] = [];
            }
            $twg_attachment_map[$pr_item_id][] = $attachment_row;
        }
        $twg_general_attachments = !empty($rfq->id) ? $this->facade->get_rfq_attachments((int) $rfq->id, 'twg_general') : [];
        $quotation_items_map = [];
        foreach ((array) ($snapshot['quotations'] ?? []) as $quotation_row) {
            $quotation_id = (int) ($quotation_row->id ?? 0);
            if ($quotation_id <= 0) {
                continue;
            }
            $quotation_items_map[$quotation_id] = $this->facade->get_quotation_items($quotation_id);
        }

        foreach ($signatories as &$signatory) {
            $signatory['duki'] = null;
            if (!empty($signatory['staff_id'])) {
                $signatory['signature_url'] = admin_url('procurement_request/purchase_request/signature/' . (int) $signatory['staff_id'] . '?variant=print');
                $signatory['duki'] = $this->facade->ensure_document_duki((int) $pr_id, (string) $document_type, (int) $signatory['staff_id'], (int) ($signatory['reference_id'] ?? 0), $duki_position);
            } else {
                $signatory['signature_url'] = '';
            }
        }
        unset($signatory);

        return [
            'pr' => $pr,
            'ppmp' => $ppmp,
            'items' => $this->facade->get_items((int) $pr_id),
            'history' => $history,
            'snapshot' => $snapshot,
            'document_type' => $document_type,
            'document_label' => $this->facade->document_bridge_get_document_type_label($document_type),
            'duki_position' => $duki_position,
            'signatories' => $signatories,
            'procurement_mode' => $procurement_mode,
            'rfq_requirements' => $rfq_requirements,
            'rfq_type' => $this->facade->document_bridge_get_default_rfq_type(),
            'twg_review_map' => $twg_review_map,
            'twg_attachment_map' => $twg_attachment_map,
            'twg_general_attachments' => $twg_general_attachments,
            'quotation_items_map' => $quotation_items_map,
            'po' => $snapshot['purchase_order'],
            'abstract_record' => $snapshot['abstract'],
            'award_record' => $snapshot['award'],
            'supplier' => $snapshot['purchase_order'] ?: $snapshot['award'],
            'ors' => $snapshot['ors'] ?: $this->facade->document_bridge_build_financial_printable_stub($pr, 'ors'),
            'bur' => $snapshot['bur'] ?: $this->facade->document_bridge_build_financial_printable_stub($pr, 'bur'),
            'dv' => $snapshot['dv'] ?: $this->facade->document_bridge_build_financial_printable_stub($pr, 'dv'),
            'iar' => $snapshot['iar'] ?: $this->facade->document_bridge_build_inventory_printable_stub($pr, 'iar'),
            'ris' => $snapshot['ris'] ?: $this->facade->document_bridge_build_inventory_printable_stub($pr, 'ris'),
            'ors_items' => !empty($snapshot['ors_items']) ? $snapshot['ors_items'] : $this->facade->document_bridge_build_financial_item_rows($pr),
            'bur_items' => !empty($snapshot['bur_items']) ? $snapshot['bur_items'] : $this->facade->document_bridge_build_financial_item_rows($pr),
            'dv_items' => !empty($snapshot['dv_items']) ? $snapshot['dv_items'] : $this->facade->document_bridge_build_financial_item_rows($pr),
            'iar_items' => !empty($snapshot['iar_items']) ? $snapshot['iar_items'] : $this->facade->document_bridge_build_inventory_item_rows($pr),
            'ris_items' => !empty($snapshot['ris_items']) ? $snapshot['ris_items'] : $this->facade->document_bridge_build_inventory_item_rows($pr),
        ];
    }

    /**
     * Loads signatory state rows for a printable document, including existing signoff metadata.
     */
    public function get_document_signatory_states($pr_id, $document_type, $staff_id = null)
    {
        $cache_key = (int) $pr_id . '|' . (string) $document_type . '|' . (int) ($staff_id ?: 0);
        if (array_key_exists($cache_key, $this->runtime_signatory_states_cache)) {
            return $this->runtime_signatory_states_cache[$cache_key];
        }

        $payload = $this->facade->build_printable_document_payload((int) $pr_id, (string) $document_type, (int) ($staff_id ?: 0));
        if (!$payload || empty($payload['signatories'])) {
            return $this->runtime_signatory_states_cache[$cache_key] = [];
        }

        $signed_map = $this->get_document_signoff_map((int) $pr_id, (string) $document_type);
        $rfq_twg_submitter_ids = [];
        if ((string) $document_type === 'rfq') {
            $rfq_twg_submitter_ids = $this->get_rfq_twg_review_submitter_ids((int) $pr_id);
        }
        foreach ($payload['signatories'] as &$signatory) {
            $state_key = (int) ($signatory['staff_id'] ?? 0);
            $signoff = $signed_map[$state_key] ?? null;
            $signatory['is_signed'] = !empty($signoff);
            $signatory['signed_at'] = $signoff->signed_at ?? null;
            $signatory['signoff_id'] = $signoff->id ?? 0;
            $signatory['acted_by_staff_id'] = $signoff->acted_by_staff_id ?? 0;
            $signatory['on_behalf_of_staff_id'] = $signoff->on_behalf_of_staff_id ?? 0;
            $signatory['acted_by_name'] = $signoff->acted_by_name ?? '';
            $signatory['on_behalf_of_name'] = $signoff->on_behalf_of_name ?? '';
            $signatory['delegation_request_id'] = $signoff->delegation_request_id ?? 0;
            $signatory['signed_note'] = !empty($signoff)
                && !empty($signoff->acted_by_name)
                && !empty($signoff->on_behalf_of_name)
                && (int) ($signoff->acted_by_staff_id ?? 0) !== (int) ($signoff->on_behalf_of_staff_id ?? 0)
                    ? ('Signed by ' . $signoff->acted_by_name . ' on behalf of ' . $signoff->on_behalf_of_name)
                    : '';
            $signatory['is_twg_review_submitter'] = !empty($rfq_twg_submitter_ids) && in_array($state_key, $rfq_twg_submitter_ids, true);
            $signatory['can_sign_after_cluster'] = (string) ($signatory['role_code'] ?? '') === 'ROLE_TWG' && !empty($signatory['is_twg_review_submitter']);
        }
        unset($signatory);

        return $this->runtime_signatory_states_cache[$cache_key] = $payload['signatories'];
    }

    /**
     * Signs a printable document for the assigned signatory after validating workflow and RFQ order rules.
     */
    public function sign_document_as_signatory($pr_id, $document_type, $staff_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return ['success' => false, 'message' => 'Unauthorized.'];
        }

        $signatories = $this->get_document_signatory_states((int) $pr_id, (string) $document_type, (int) $staff_id);
        $matched = null;
        foreach ($signatories as $signatory) {
            if ((int) ($signatory['staff_id'] ?? 0) === (int) $staff_id) {
                $matched = $signatory;
                break;
            }
        }

        $is_pr_requestor = (int) $staff_id === (int) ($pr->staff_id ?? 0)
            || !empty($this->facade->get_active_end_user_delegation_for_pair((int) $staff_id, (int) ($pr->staff_id ?? 0)));
        if (!$matched && !$is_pr_requestor && !$this->facade->can_view_pr($pr, (int) $staff_id)) {
            return ['success' => false, 'message' => 'Unauthorized.'];
        }

        if (!$matched) {
            return ['success' => false, 'message' => 'You are not an assigned signatory for this document.'];
        }

        if ((string) $document_type === 'rfq') {
            $rfq = $this->facade->get_rfq_by_pr((int) $pr_id);
            $rfq_sign_check = $this->validate_rfq_signatory_can_sign($rfq, $signatories, $matched);
            if (empty($rfq_sign_check['success'])) {
                return $rfq_sign_check;
            }
        }

        if (!$this->get_staff_signature((int) $staff_id)) {
            return ['success' => false, 'message' => 'Upload your staff signature first before signing this document.'];
        }

        $duki = $this->facade->ensure_document_duki(
            (int) $pr_id,
            (string) $document_type,
            (int) $staff_id,
            (int) ($matched['reference_id'] ?? 0),
            $this->facade->get_setting('duki_position', 'below')
        );
        if (!$duki) {
            return ['success' => false, 'message' => 'Unable to prepare the DUKI record for signing.'];
        }

        $represented_staff_id = !empty($matched['represented_staff_id'])
            ? (int) $matched['represented_staff_id']
            : (int) $staff_id;
        $delegation_request_id = !empty($matched['delegation_request_id'])
            ? (int) $matched['delegation_request_id']
            : 0;

        $signoff_table = db_prefix() . 'pr_document_signoffs';
        $existing = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->where('signatory_user_id', (int) $staff_id)
            ->get($signoff_table)
            ->row_object();

        if ($existing) {
            return ['success' => true, 'message' => 'Document already signed.', 'signed_at' => $existing->signed_at];
        }

        $now = date('Y-m-d H:i:s');
        $this->db->insert($signoff_table, [
            'pr_id' => (int) $pr_id,
            'document_type' => (string) $document_type,
            'signatory_user_id' => (int) $staff_id,
            'acted_by_staff_id' => (int) $staff_id,
            'on_behalf_of_staff_id' => $represented_staff_id,
            'delegation_request_id' => $delegation_request_id ?: null,
            'duki_id' => (int) $duki->id,
            'signed_at' => $now,
            'created_at' => $now,
        ]);

        $this->db->where('id', (int) $duki->id)->update(db_prefix() . 'pr_document_duki', ['signed_at' => $now]);
        $this->facade->add_activity_log(
            (int) $pr_id,
            null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
            'system',
            strtoupper((string) $document_type) . ' signed by '
                . ($matched['delegate_name'] ?? $matched['name'] ?? 'signatory')
                . (
                    !empty($matched['represented_name']) && (int) $represented_staff_id !== (int) $staff_id
                        ? (' on behalf of ' . $matched['represented_name'])
                        : ''
                ) . '.'
        );

        if ((string) $document_type === 'rfq') {
            $this->after_rfq_signature_recorded($pr, $signatories, $matched, (int) $staff_id, $now);
        }

        return ['success' => true, 'message' => 'Document signed successfully.', 'signed_at' => $now];
    }

    /**
     * Checks whether a signer can still retract their document signature during the active workflow step.
     */
    public function can_retract_document_signature($pr_id, $document_type, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $document_type = (string) $document_type;

        if ($staff_id <= 0) {
            return false;
        }

        $signoff = $this->db->where('pr_id', $pr_id)
            ->where('document_type', $document_type)
            ->where('signatory_user_id', $staff_id)
            ->get(db_prefix() . 'pr_document_signoffs')
            ->row_object();

        if (!$signoff) {
            return false;
        }

        $related_steps = $this->get_document_related_workflow_steps($document_type);
        if (empty($related_steps)) {
            return false;
        }

        $current = $this->facade->get_current_workflow_step($pr_id);
        if (!$current || !in_array((string) $current->step_code, $related_steps, true)) {
            return false;
        }

        return true;
    }

    /**
     * Removes a stored signoff while the document is still in its active workflow step.
     */
    public function retract_document_signature($pr_id, $document_type, $staff_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr || !$this->facade->can_view_pr($pr, (int) $staff_id)) {
            return ['success' => false, 'message' => 'Unauthorized.'];
        }

        if (!$this->can_retract_document_signature((int) $pr_id, (string) $document_type, (int) $staff_id)) {
            return ['success' => false, 'message' => 'Signature can only be retracted while this document is still in its active workflow step.'];
        }

        $signoff = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->where('signatory_user_id', (int) $staff_id)
            ->get(db_prefix() . 'pr_document_signoffs')
            ->row_object();

        if (!$signoff) {
            return ['success' => false, 'message' => 'No signature record found to retract.'];
        }

        $this->db->where('id', (int) $signoff->id)->delete(db_prefix() . 'pr_document_signoffs');

        if (!empty($signoff->duki_id)) {
            $remaining = $this->db->where('duki_id', (int) $signoff->duki_id)
                ->count_all_results(db_prefix() . 'pr_document_signoffs');
            if ((int) $remaining === 0) {
                $this->db->where('id', (int) $signoff->duki_id)
                    ->update(db_prefix() . 'pr_document_duki', ['signed_at' => null]);
            }
        }

        $this->facade->add_activity_log(
            (int) $pr_id,
            null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
            'system',
            strtoupper((string) $document_type) . ' signature retracted by ' . get_staff_full_name((int) $staff_id) . '.'
        );

        return ['success' => true, 'message' => 'Signature retracted successfully.'];
    }

    /**
     * Looks up a DUKI record by display code or verification hash for the verification page.
     */
    public function get_document_duki_by_code($code)
    {
        $table = db_prefix() . 'pr_document_duki';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->select('d.*, CONCAT(s.firstname, " ", s.lastname) AS signatory_name, pr.pr_number', false)
            ->from($table . ' d')
            ->join(db_prefix() . 'staff s', 's.staffid = d.signatory_user_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = d.pr_id', 'left')
            ->group_start()
                ->where('d.duki_code', strtoupper(trim((string) $code)))
                ->or_where('d.verification_hash', strtolower(trim((string) $code)))
            ->group_end()
            ->order_by('d.id', 'DESC')
            ->get()
            ->row_object();
    }

    /**
     * Stores a low-level printable access log row when the audit table exists.
     */
    public function log_printable_document_action($pr_id, $staff_id, $document_type, $action)
    {
        $table = db_prefix() . 'pr_document_view_log';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $payload = [
            'pr_document_id' => 0,
            'viewer_user_id' => (int) $staff_id,
            'ip_address' => $this->input->ip_address(),
            'viewed_at' => date('Y-m-d H:i:s'),
        ];

        if ($this->db->field_exists('action', $table)) {
            $payload['action'] = $action;
        }
        if ($this->db->field_exists('document_type', $table)) {
            $payload['document_type'] = $document_type;
        }

        $this->db->insert($table, $payload);
        return true;
    }

    /**
     * Records printable access in both the document log table and the PR activity timeline.
     */
    public function log_printable_activity($pr_id, $staff_id, $document_type, $action = 'print')
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $document_type = strtolower(trim((string) $document_type));
        $action = strtolower(trim((string) $action)) ?: 'print';

        $this->log_printable_document_action($pr_id, $staff_id, $document_type, $action);

        if ($pr_id > 0 && $staff_id > 0) {
            $label = $this->facade->document_bridge_get_document_type_label($document_type);
            $verb = $action === 'view' ? 'opened' : 'clicked print for';
            $this->facade->add_activity_log(
                $pr_id,
                null,
                $staff_id,
                $this->facade->get_primary_pr_role_code($staff_id, $pr_id),
                'system',
                $label . ' printable ' . $verb . '.'
            );
        }
    }

    public function normalize_financial_document($row, $document_type)
    {
        if (!$row) {
            return null;
        }

        $number_field = $document_type . '_number';
        $row->{$number_field} = $row->document_number;
        $row->date = $row->document_date;

        return $row;
    }

    public function normalize_inventory_document($row, $document_type)
    {
        if (!$row) {
            return null;
        }

        $number_field = $document_type . '_number';
        $row->{$number_field} = $row->document_number;
        $row->date = $row->document_date;

        return $row;
    }

    public function generate_document_number($document_type, $pr_id)
    {
        $setting_map = [
            'pr' => 'pr_number_format',
            'rfq' => 'rfq_number_format',
            'ors' => 'ors_number_format',
            'bur' => 'bur_number_format',
        ];

        $default_map = [
            'pr' => '{PREFIX}-{YEAR}-{SEQ}',
            'rfq' => '{YY}-{####}',
            'ors' => 'ORS-{YEAR}-{SEQ}',
            'bur' => 'BUR-{YEAR}-{SEQ}',
            'dv' => 'DV-{YEAR}-{SEQ}',
            'iar' => 'IAR-{YEAR}-{SEQ}',
            'ris' => 'RIS-{YEAR}-{SEQ}',
            'po' => 'PO-{YEAR}-{SEQ}',
        ];

        $setting_key = $setting_map[$document_type] ?? '';
        $format = $setting_key !== ''
            ? $this->facade->get_setting($setting_key, $default_map[$document_type] ?? strtoupper($document_type) . '-{YEAR}-{SEQ}')
            : ($default_map[$document_type] ?? strtoupper($document_type) . '-{YEAR}-{SEQ}');

        $year = date('Y');
        $yy = date('y');
        $sequence = $this->get_document_sequence($document_type, $year);
        $pr = $this->facade->get_request((int) $pr_id);
        $prefix = strtoupper((string) $document_type);

        if ($document_type === 'pr' && $pr && !empty($pr->pr_prefix)) {
            $prefix = (string) $pr->pr_prefix;
        }

        $replacements = [
            '{PREFIX}' => $prefix,
            '{YEAR}' => $year,
            '{YY}' => $yy,
            '{SEQ}' => str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            '{####}' => str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
            '{###}' => str_pad((string) $sequence, 3, '0', STR_PAD_LEFT),
            '{##}' => str_pad((string) $sequence, 2, '0', STR_PAD_LEFT),
        ];

        return strtr((string) $format, $replacements);
    }

    public function get_document_sequence($document_type, $year)
    {
        $sequence = 1;

        if (in_array($document_type, ['ors', 'bur', 'dv'], true) && $this->db->table_exists(db_prefix() . 'pr_financial_documents')) {
            $sequence = (int) $this->db->where('document_type', (string) $document_type)
                ->like('document_date', (string) $year, 'after')
                ->count_all_results(db_prefix() . 'pr_financial_documents') + 1;
        } elseif (in_array($document_type, ['iar', 'ris'], true) && $this->db->table_exists(db_prefix() . 'pr_inventory_documents')) {
            $sequence = (int) $this->db->where('document_type', (string) $document_type)
                ->like('document_date', (string) $year, 'after')
                ->count_all_results(db_prefix() . 'pr_inventory_documents') + 1;
        } elseif ($document_type === 'po' && $this->db->table_exists(db_prefix() . 'pr_purchase_orders')) {
            $sequence = (int) $this->db->like('po_date', (string) $year, 'after')
                ->count_all_results(db_prefix() . 'pr_purchase_orders') + 1;
        } elseif ($document_type === 'rfq' && $this->db->table_exists(db_prefix() . 'pr_rfqs')) {
            $sequence = (int) $this->db->like('rfq_date', (string) $year, 'after')
                ->count_all_results(db_prefix() . 'pr_rfqs') + 1;
        }

        return max(1, $sequence);
    }

    protected function get_rfq_signing_state($rfq, array $signatory_states)
    {
        $rfq = $rfq ?: (object) [];
        $evaluation_source = (string) ($rfq->evaluation_source ?? '');
        $twg_status = (string) ($rfq->twg_request_status ?? 'not_requested');
        $buyer_review_complete = $evaluation_source === 'buyers_clerk' && !empty($rfq->buyer_review_locked);
        $twg_review_complete = $evaluation_source === 'twg'
            && (
                !empty($rfq->twg_review_locked)
                || in_array($twg_status, ['completed'], true)
            );
        $evaluation_complete = $twg_review_complete || $buyer_review_complete;
        $cluster_signed = false;
        $requestor_signed = false;
        $chief_signed = false;
        $director_signed = false;
        $signed_count = 0;
        $required_total = 0;

        foreach ($signatory_states as $state) {
            $is_signed = !empty($state['is_signed']);
            if ($is_signed) {
                $signed_count++;
            }

            if (!empty($state['any_one_group']) && (string) ($state['signing_group'] ?? '') === 'rfq_initial') {
                if (!$cluster_signed) {
                    $required_total++;
                }
                if ($is_signed) {
                    $cluster_signed = true;
                }
                continue;
            }

            if (!empty($state['is_required'])) {
                $required_total++;
            }

            $order = (int) ($state['signing_order'] ?? 0);
            if ($order === 2 && $is_signed) {
                $requestor_signed = true;
            } elseif ($order === 3 && $is_signed) {
                $chief_signed = true;
            } elseif ($order === 4 && $is_signed) {
                $director_signed = true;
            }
        }

        return [
            'evaluation_complete' => $evaluation_complete,
            'signing_ready' => $evaluation_complete,
            'cluster_signed' => $cluster_signed,
            'requestor_signed' => $requestor_signed,
            'chief_signed' => $chief_signed,
            'director_signed' => $director_signed,
            'signed_count' => $signed_count,
            'required_total' => $required_total,
            'all_required_signed' => $evaluation_complete && $cluster_signed && $requestor_signed && $chief_signed && $director_signed,
        ];
    }

    protected function validate_rfq_signatory_can_sign($rfq, array $signatory_states, array $matched)
    {
        $state = $this->get_rfq_signing_state($rfq, $signatory_states);
        if (empty($state['evaluation_complete'])) {
            return ['success' => false, 'message' => 'Finalize the evaluation result first before RFQ signing can begin.'];
        }

        $group = (string) ($matched['signing_group'] ?? '');
        $order = (int) ($matched['signing_order'] ?? 0);
        if (!empty($matched['any_one_group']) && $group === 'rfq_initial') {
            if ((string) ($matched['role_code'] ?? '') === 'ROLE_TWG' && empty($matched['is_twg_review_submitter'])) {
                return ['success' => false, 'message' => 'Only TWG members who actually submitted TWG review content can sign the RFQ.'];
            }
            if (!empty($matched['can_sign_after_cluster'])) {
                return ['success' => true];
            }
            if (!empty($state['cluster_signed'])) {
                return ['success' => false, 'message' => 'The initial RFQ signatory stage is already satisfied by another signer.'];
            }
            return ['success' => true];
        }

        if ($order === 2 && empty($state['cluster_signed'])) {
            return ['success' => false, 'message' => 'The RFQ still needs one initial signer from BAC Secretariat / Procurement Office or TWG before the Requestor can sign.'];
        }
        if ($order === 3 && empty($state['requestor_signed'])) {
            return ['success' => false, 'message' => 'The Requestor must sign the RFQ before the Chief of Procurement Division can sign.'];
        }
        if ($order === 4 && empty($state['chief_signed'])) {
            return ['success' => false, 'message' => 'The Chief of Procurement Division must sign the RFQ before the Director can sign.'];
        }

        return ['success' => true];
    }

    protected function get_rfq_twg_review_submitter_ids($pr_id)
    {
        $rfq = $this->facade->get_rfq_by_pr((int) $pr_id);
        if (!$rfq || empty($rfq->id)) {
            return [];
        }

        $submitter_ids = [];
        $review_table = db_prefix() . 'pr_rfq_twg_item_reviews';
        if ($this->db->table_exists($review_table)) {
            foreach ($this->db->select('DISTINCT reviewer_staff_id', false)
                ->from($review_table)
                ->where('rfq_id', (int) $rfq->id)
                ->where('reviewer_staff_id IS NOT NULL', null, false)
                ->get()
                ->result() as $row) {
                $submitter_ids[] = (int) ($row->reviewer_staff_id ?? 0);
            }
        }

        $attachment_table = db_prefix() . 'pr_rfq_twg_item_attachments';
        if ($this->db->table_exists($attachment_table)) {
            foreach ($this->db->select('DISTINCT uploaded_by', false)
                ->from($attachment_table)
                ->where('rfq_id', (int) $rfq->id)
                ->where('uploaded_by IS NOT NULL', null, false)
                ->get()
                ->result() as $row) {
                $submitter_ids[] = (int) ($row->uploaded_by ?? 0);
            }
        }

        $general_attachment_table = db_prefix() . 'pr_rfq_attachments';
        if ($this->db->table_exists($general_attachment_table)) {
            foreach ($this->db->select('DISTINCT uploaded_by', false)
                ->from($general_attachment_table)
                ->where('rfq_id', (int) $rfq->id)
                ->where('category', 'twg_general')
                ->where('uploaded_by IS NOT NULL', null, false)
                ->get()
                ->result() as $row) {
                $submitter_ids[] = (int) ($row->uploaded_by ?? 0);
            }
        }

        return array_values(array_unique(array_filter(array_map('intval', $submitter_ids))));
    }

    protected function after_rfq_signature_recorded($pr, array $signatories, array $matched, $staff_id, $signed_at)
    {
        $pr_id = (int) ($pr->id ?? 0);
        $staff_id = (int) $staff_id;
        $rfq = $this->facade->get_rfq_by_pr($pr_id);
        if (!$rfq) {
            return;
        }

        $group = (string) ($matched['signing_group'] ?? '');
        $order = (int) ($matched['signing_order'] ?? 0);
        $link = 'procurement_request/purchase_request/rfq_signature/' . $pr_id;
        $notify_ids = [];
        $updated_fields = [
            'signature_started_at' => !empty($rfq->signature_started_at) ? $rfq->signature_started_at : $signed_at,
            'signature_started_by' => !empty($rfq->signature_started_by) ? (int) $rfq->signature_started_by : $staff_id,
        ];

        if (!empty($matched['any_one_group']) && $group === 'rfq_initial') {
            foreach ($signatories as $signatory) {
                if ((int) ($signatory['signing_order'] ?? 0) === 2 && (int) ($signatory['staff_id'] ?? 0) > 0) {
                    $notify_ids[] = (int) $signatory['staff_id'];
                }
            }
        } elseif ($order === 2) {
            foreach ($signatories as $signatory) {
                if ((int) ($signatory['signing_order'] ?? 0) === 3 && (int) ($signatory['staff_id'] ?? 0) > 0) {
                    $notify_ids[] = (int) $signatory['staff_id'];
                }
            }
        } elseif ($order === 3) {
            foreach ($signatories as $signatory) {
                if ((int) ($signatory['signing_order'] ?? 0) === 4 && (int) ($signatory['staff_id'] ?? 0) > 0) {
                    $notify_ids[] = (int) $signatory['staff_id'];
                }
            }
        } elseif ($order === 4) {
            $updated_fields['status'] = 'completed';
        }

        $this->facade->save_rfq($pr_id, array_merge([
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
        ], $updated_fields), $this->facade->document_bridge_build_existing_rfq_recipient_rows((int) $rfq->id));

        $notify_ids = array_values(array_unique(array_filter(array_map('intval', $notify_ids))));
        foreach ($notify_ids as $notify_id) {
            if (function_exists('add_notification')) {
                add_notification([
                    'description' => 'pr_notification_stage_attention',
                    'touserid' => $notify_id,
                    'fromuserid' => $staff_id,
                    'link' => $link,
                    'additional_data' => serialize([
                        trim((string) ($pr->pr_number ?? 'PR')),
                        'Abstract of Quotations signature requested. Your signature step is now ready.',
                    ]),
                ]);
            }
        }
        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification($notify_ids);
        }
    }

    public function get_document_related_workflow_steps($document_type)
    {
        $map = [
            'rfq' => ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation', 'award_selection'],
            'abstract' => ['abstract_preparation'],
            'po' => ['purchase_order', 'po_approver'],
            'ors' => ['budget_office'],
            'bur' => ['budget_office'],
            'dv' => ['accounting_or_fms', 'internal_audit', 'vp_admin_or_admin'],
            'iar' => ['goods_acceptance'],
            'ris' => ['goods_acceptance'],
        ];

        return $map[(string) $document_type] ?? [];
    }

    public function get_document_signoff_map($pr_id, $document_type)
    {
        $table = db_prefix() . 'pr_document_signoffs';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('d.*, CONCAT(actor.firstname, " ", actor.lastname) AS acted_by_name, CONCAT(ob.firstname, " ", ob.lastname) AS on_behalf_of_name', false)
            ->from($table . ' d')
            ->join(db_prefix() . 'staff actor', 'actor.staffid = d.acted_by_staff_id', 'left')
            ->join(db_prefix() . 'staff ob', 'ob.staffid = d.on_behalf_of_staff_id', 'left')
            ->where('d.pr_id', (int) $pr_id)
            ->where('d.document_type', (string) $document_type)
            ->get()
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->signatory_user_id] = $row;
        }

        return $map;
    }

    protected function is_printable_document_ready($pr_id, $document_type)
    {
        $state = $this->get_document_validation_state((int) $pr_id, (string) $document_type);
        return !empty($state['is_complete']);
    }

    /**
     * Evaluates whether a document has enough completed data to be treated as ready in lifecycle and diagnostics views.
     */
    public function get_document_validation_state($pr_id, $document_type)
    {
        $cache_key = (int) $pr_id . '|' . (string) $document_type;
        if (!array_key_exists($cache_key, $this->runtime_validation_state_cache)) {
            $this->runtime_validation_state_cache[$cache_key] = $this->compute_document_validation_state((int) $pr_id, (string) $document_type);
        }
        return $this->runtime_validation_state_cache[$cache_key];
    }

    protected function compute_document_validation_state($pr_id, $document_type)
    {
        $pr_id = (int) $pr_id;
        $document_type = (string) $document_type;

        switch ($document_type) {
            case 'pr':
                return ['is_complete' => true, 'detail' => 'PR form available.'];

            case 'rfq':
                $rfq = $this->facade->get_rfq_by_pr($pr_id);
                if (!$rfq) {
                    return [
                        'is_complete' => false,
                        'detail' => 'RFQ not yet created.',
                        'draft_complete' => false,
                        'recipients_complete' => false,
                        'recipient_detail' => 'No RFQ recipients yet.',
                        'philgeps_complete' => false,
                        'philgeps_manual_complete' => false,
                        'canvass_manual_complete' => false,
                        'philgeps_record_complete' => false,
                        'review_complete' => false,
                        'signature_complete' => false,
                    ];
                }
                $recipients = $this->facade->get_rfq_recipients((int) $rfq->id);
                $served_required = max(1, (int) ($rfq->served_required ?? 0));
                $recipient_count = count($recipients);
                $rfq_status = trim((string) ($rfq->status ?? 'draft'));
                $status_ready = in_array($rfq_status, ['served', 'received', 'completed'], true);
                $signatory_states = $this->get_document_signatory_states($pr_id, 'rfq');
                $rfq_signing_state = $this->get_rfq_signing_state($rfq, $signatory_states);
                $signed_count = (int) ($rfq_signing_state['signed_count'] ?? 0);
                $evaluation_complete = !empty($rfq_signing_state['evaluation_complete']);
                $review_complete = $evaluation_complete;
                $requires_philgeps = $this->facade->rfq_requires_philgeps($this->facade->get_request($pr_id));
                $rfq_attachments = $this->facade->get_rfq_attachments((int) $rfq->id, 'philgeps');
                $philgeps_reference = trim((string) ($rfq->philgeps_reference ?? ''));
                $philgeps_manual_complete = !empty($rfq->philgeps_manual_complete);
                $canvass_manual_complete = !empty($rfq->canvass_manual_complete);
                $philgeps_record_complete = !$requires_philgeps || (
                    $philgeps_manual_complete
                    && $philgeps_reference !== ''
                    && !empty($rfq_attachments)
                );

                return [
                    'is_complete' => ($rfq->rfq_number ?? '') !== '' && $status_ready && $evaluation_complete && !empty($rfq_signing_state['all_required_signed']),
                    'detail' => 'RFQ #' . ($rfq->rfq_number ?: 'Draft') . ' | status: ' . ucfirst($rfq_status) . ' | evaluation: ' . (!empty($evaluation_complete) ? 'Finalized' : 'Pending') . ' | signatories: ' . $signed_count . '/' . (int) ($rfq_signing_state['required_total'] ?? count($signatory_states)) . ' satisfied',
                    'draft_complete' => !empty($rfq->header_locked),
                    'recipients_complete' => $recipient_count >= $served_required,
                    'recipient_detail' => $recipient_count . ' recipient(s) listed; requirement: ' . $served_required . '.',
                    'philgeps_complete' => !$requires_philgeps || $philgeps_manual_complete,
                    'philgeps_manual_complete' => $philgeps_manual_complete,
                    'canvass_manual_complete' => $canvass_manual_complete,
                    'philgeps_record_complete' => $philgeps_record_complete,
                    'evaluation_complete' => $evaluation_complete,
                    'signing_ready' => !empty($rfq_signing_state['signing_ready']),
                    'review_complete' => $review_complete,
                    'signature_complete' => !empty($rfq_signing_state['all_required_signed']),
                ];

            case 'quotation':
                $quotations = $this->facade->get_quotations_for_pr($pr_id);
                return [
                    'is_complete' => !empty($quotations),
                    'detail' => !empty($quotations) ? (count($quotations) . ' quotation record(s) captured.') : 'No quotation records yet.',
                ];

            case 'philgeps_attachment':
                $rfq_state = $this->get_document_validation_state($pr_id, 'rfq');
                if (empty($rfq_state['philgeps_manual_complete'])) {
                    return [
                        'is_complete' => true,
                        'detail' => 'PhilGEPS attachment not required for this PR.',
                    ];
                }

                $rfq = $this->facade->get_rfq_by_pr($pr_id);
                $matches = !empty($rfq->id) ? $this->facade->get_rfq_attachments((int) $rfq->id, 'philgeps') : [];
                $match_labels = array_values(array_filter(array_unique(array_map(function ($attachment) {
                    return trim((string) ($attachment->file_name ?? ''));
                }, $matches))));

                return [
                    'is_complete' => !empty($rfq_state['philgeps_record_complete']),
                    'detail' => !empty($matches)
                        ? (count($matches) . ' PhilGEPS attachment(s) uploaded in the RFQ workspace: ' . implode(', ', $match_labels) . '.')
                        : 'PhilGEPS posting is marked complete, but no PhilGEPS record attachment has been uploaded in the RFQ workspace yet.',
                ];

            case 'abstract':
                $abstract = $this->facade->get_abstract_by_pr($pr_id);
                if (!$abstract) {
                    return ['is_complete' => false, 'detail' => 'Abstract missing.'];
                }
                $items = $this->facade->get_abstract_items((int) $abstract->id);
                $signatory_states = $this->get_document_signatory_states($pr_id, 'abstract');
                $signed_count = count(array_filter($signatory_states, function ($state) {
                    return !empty($state['is_signed']);
                }));
                return [
                    'is_complete' => !empty($items) && in_array((string) ($abstract->status ?? ''), ['for_signature', 'completed'], true) && $signed_count >= count($signatory_states),
                    'detail' => 'Abstract #' . ($abstract->abstract_number ?: 'Draft') . ' | items: ' . count($items) . ' | signatories: ' . $signed_count . '/' . count($signatory_states) . ' signed | status: ' . ucfirst((string) ($abstract->status ?? 'draft')),
                ];

            case 'award':
                $award = $this->facade->get_award_by_pr($pr_id);
                return [
                    'is_complete' => (bool) ($award && (int) ($award->vendor_id ?? 0) > 0),
                    'detail' => $award ? ('Awarded to vendor #' . (int) $award->vendor_id . ' | status: ' . ucfirst((string) ($award->award_status ?? 'draft'))) : 'Award not tagged.',
                ];

            case 'po':
                $po = $this->facade->get_purchase_order_by_pr($pr_id);
                $items = $po ? $this->facade->get_purchase_order_items((int) $po->id) : [];
                $signatory_states = $this->get_document_signatory_states($pr_id, 'po');
                $signed_count = count(array_filter($signatory_states, function ($state) {
                    return !empty($state['is_signed']);
                }));
                return [
                    'is_complete' => (bool) ($po && ($po->po_number ?? '') !== '' && !empty($items)),
                    'approved_complete' => (bool) ($po && in_array((string) ($po->status ?? ''), ['approved'], true) && $signed_count >= count($signatory_states)),
                    'detail' => $po ? ('PO #' . ($po->po_number ?: 'Draft') . ' | items: ' . count($items) . ' | signatories: ' . $signed_count . '/' . count($signatory_states) . ' signed | status: ' . ucfirst((string) ($po->status ?? 'draft'))) : 'Purchase order not yet prepared.',
                ];

            case 'ors':
            case 'bur':
                $document = $this->get_financial_document_by_pr($pr_id, $document_type);
                $items = $document ? $this->get_financial_document_items((int) $document->id) : [];
                return [
                    'is_complete' => (bool) ($document && in_array((string) ($document->status ?? ''), ['completed', 'approved'], true) && !empty($items)),
                    'detail' => $document ? (strtoupper($document_type) . ' #' . ($document->document_number ?: 'Draft') . ' | rows: ' . count($items) . ' | status: ' . ucfirst((string) ($document->status ?? 'draft'))) : strtoupper($document_type) . ' not yet created.',
                ];

            case 'dv':
                $snapshot = $this->facade->get_pr_workflow_snapshot($pr_id);
                $pr = $snapshot['pr'];
                $history = $this->facade->get_approval_history($pr_id);
                $signatories = $this->facade->rfq_bridge_resolve_document_signatories('dv', $pr, $snapshot, $history);
                $signed_map = $this->get_document_signoff_map($pr_id, 'dv');
                $document = $snapshot['dv'] ?? null;
                $items = $snapshot['dv_items'] ?? [];
                $signed_count = 0;
                foreach ($signatories as $signatory) {
                    if (!empty($signed_map[(int) ($signatory['staff_id'] ?? 0)])) {
                        $signed_count++;
                    }
                }
                return [
                    'is_complete' => (bool) ($document
                        && in_array((string) ($document->status ?? ''), ['completed', 'approved'], true)
                        && !empty($items)
                        && count($signatories) >= 4
                        && $signed_count >= 4
                        && trim((string) ($document->payee ?? '')) !== ''),
                    'detail' => $document ? ('DV #' . ($document->document_number ?: 'Draft') . ' | rows: ' . count($items) . ' | signatories: ' . $signed_count . '/' . count($signatories) . ' signed | status: ' . ucfirst((string) ($document->status ?? 'draft'))) : 'DV not yet created.',
                ];

            case 'iar':
            case 'ris':
                $snapshot = $this->facade->get_pr_workflow_snapshot($pr_id);
                $pr = $snapshot['pr'];
                $history = $this->facade->get_approval_history($pr_id);
                $signatories = $this->facade->rfq_bridge_resolve_document_signatories($document_type, $pr, $snapshot, $history);
                $signed_map = $this->get_document_signoff_map($pr_id, $document_type);
                $document = $snapshot[$document_type] ?? null;
                $items = $snapshot[$document_type . '_items'] ?? [];
                $qty_field = $document_type === 'iar' ? 'qty_delivered' : 'qty_issued';
                $quantities_ok = !empty($items);
                foreach ($items as $item) {
                    if ((float) ($item->{$qty_field} ?? 0) <= 0) {
                        $quantities_ok = false;
                        break;
                    }
                }
                $signed_count = 0;
                foreach ($signatories as $signatory) {
                    if (!empty($signed_map[(int) ($signatory['staff_id'] ?? 0)])) {
                        $signed_count++;
                    }
                }
                $required_signatories = $document_type === 'iar' ? 3 : 4;
                return [
                    'is_complete' => (bool) ($document
                        && in_array((string) ($document->status ?? ''), ['completed', 'approved'], true)
                        && $quantities_ok
                        && count($signatories) >= $required_signatories
                        && $signed_count >= $required_signatories),
                    'detail' => $document ? (strtoupper($document_type) . ' #' . ($document->document_number ?: 'Draft') . ' | rows: ' . count($items) . ' | signatories: ' . $signed_count . '/' . count($signatories) . ' signed | status: ' . ucfirst((string) ($document->status ?? 'draft'))) : strtoupper($document_type) . ' not yet created.',
                ];

            default:
                return ['is_complete' => true, 'detail' => 'No validation rule defined.'];
        }
    }

    // -------------------------------------------------------------------------
    // Signatory resolution
    // -------------------------------------------------------------------------

    public function resolve_document_signatories($document_type, $pr, array $snapshot, array $history)
    {
        $signatories = [];
        $requestor_id = (int) ($pr->staff_id ?? 0);
        $dept_head_id = 0;
        $bac_id = 0;

        foreach ($history as $entry) {
            if ((int) $entry->stage === (int) PR_STAGE_DEPT_HEAD && $entry->action === 'approved' && empty($dept_head_id)) {
                $dept_head_id = (int) $entry->staff_id;
            }
            if ((int) $entry->stage === (int) PR_STAGE_BAC_REVIEW && $entry->action === 'approved' && empty($bac_id)) {
                $bac_id = (int) $entry->staff_id;
            }
        }

        switch ((string) $document_type) {
            case 'rfq':
                $saved_signatories = [];
                if (!$this->facade->rfq_signatory_snapshot_needs_refresh($snapshot['rfq']->signatories_json ?? null)) {
                    $saved_signatories = $this->resolve_signatories_from_saved_snapshot($snapshot['rfq']->signatories_json ?? null);
                }
                if (!empty($saved_signatories)) {
                    return $this->apply_active_delegate_signatories($saved_signatories, $pr);
                }
                $rfq = $snapshot['rfq'] ?? null;
                $twg_involved = !empty($rfq)
                    && (
                        !empty($rfq->twg_accepted_by)
                        || !empty($snapshot['rfq_twg_assignments'])
                        || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed', 'returned_for_changes'], true)
                    );
                $rfq_handler_id = 0;
                if (!empty($rfq->buyer_review_locked_by)) {
                    $rfq_handler_id = (int) $rfq->buyer_review_locked_by;
                } elseif (!empty($rfq->signing_ready_by)) {
                    $rfq_handler_id = (int) $rfq->signing_ready_by;
                } elseif (!empty($rfq->twg_review_locked_by)) {
                    $rfq_handler_id = (int) $rfq->twg_review_locked_by;
                } elseif (!empty($rfq->quotation_locked_by)) {
                    $rfq_handler_id = (int) $rfq->quotation_locked_by;
                }
                $bac_handler_is_bac = $rfq_handler_id > 0 && (
                    $this->facade->has_role($rfq_handler_id, 'bac_secretariat')
                    || $this->facade->is_bac_sec_admin($rfq_handler_id)
                );
                $bac_signatory = $bac_handler_is_bac
                    ? $this->build_signatory_slot('ROLE_BAC_SECRETARIAT', 'BAC Secretariat / Procurement Office', $rfq_handler_id, ['resolution_source' => 'rfq_handler', 'signing_group' => 'rfq_initial', 'signing_order' => 1, 'any_one_group' => 1])
                    : ($bac_id
                        ? $this->build_signatory_slot('ROLE_BAC_SECRETARIAT', 'BAC Secretariat / Procurement Office', $bac_id, ['resolution_source' => 'history', 'signing_group' => 'rfq_initial', 'signing_order' => 1, 'any_one_group' => 1])
                        : $this->build_signatory_slot_from_resolver('ROLE_BAC_SECRETARIAT', 'BAC Secretariat / Procurement Office', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'rfq', 'signing_group' => 'rfq_initial', 'signing_order' => 1, 'any_one_group' => 1]));
                $signatories[] = $bac_signatory;
                if ($twg_involved) {
                    $twg_signatory_ids = $this->resolve_rfq_twg_signatory_staff_ids($rfq, $snapshot);
                    if (!empty($twg_signatory_ids)) {
                        foreach ($twg_signatory_ids as $twg_staff_id) {
                            $signatories[] = $this->build_signatory_slot('ROLE_TWG', 'Technical Working Group', $twg_staff_id, [
                                'signing_group' => 'rfq_initial',
                                'signing_order' => 1,
                                'any_one_group' => 1,
                            ]);
                        }
                    } else {
                        $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_TWG', 'Technical Working Group', (int) $pr->department_id, [
                            'pr_id' => (int) $pr->id,
                            'document_type' => 'rfq',
                            'signing_group' => 'rfq_initial',
                            'signing_order' => 1,
                            'any_one_group' => 1,
                        ]);
                    }
                }
                $signatories[] = $this->build_signatory_slot('ROLE_END_USER', 'Requestor / End User', $requestor_id, ['signing_order' => 2]);
                $signatories[] = $this->build_rfq_chief_procurement_signatory((int) $pr->id, (int) $pr->department_id);
                $signatories[] = $this->build_rfq_admin_director_signatory((int) $pr->id, (int) $pr->department_id);
                break;
            case 'abstract':
                $saved_signatories = $this->resolve_signatories_from_saved_snapshot($snapshot['abstract']->signatories_json ?? null);
                if (!empty($saved_signatories)) {
                    return $this->apply_active_delegate_signatories($saved_signatories, $pr);
                }
                $signatories[] = $bac_id
                    ? $this->build_signatory_slot('ROLE_BAC_SECRETARIAT', 'Prepared By', $bac_id, ['resolution_source' => 'history'])
                    : $this->build_signatory_slot_from_resolver('ROLE_BAC_SECRETARIAT', 'Prepared By', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'abstract']);
                $signatories[] = $dept_head_id
                    ? $this->build_signatory_slot('ROLE_APPROVING_OFFICIAL', 'Reviewed By', $dept_head_id, ['resolution_source' => 'history'])
                    : $this->build_signatory_slot_from_resolver('ROLE_APPROVING_OFFICIAL', 'Reviewed By', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'abstract', 'abc_amount' => (float) ($pr->abc_amount ?? 0), 'requestor_staff_id' => (int) ($pr->staff_id ?? 0)]);
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_VP_ADMIN', 'Approved By', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'abstract', 'abc_amount' => (float) ($pr->abc_amount ?? 0), 'requestor_staff_id' => (int) ($pr->staff_id ?? 0)]);
                break;
            case 'po':
                $saved_signatories = $this->resolve_signatories_from_saved_snapshot($snapshot['po']->signatories_json ?? null);
                if (!empty($saved_signatories)) {
                    return $this->apply_active_delegate_signatories($saved_signatories, $pr);
                }
                $signatories[] = $bac_id
                    ? $this->build_signatory_slot('ROLE_BAC_SECRETARIAT', 'Procurement Office', $bac_id, ['resolution_source' => 'history'])
                    : $this->build_signatory_slot_from_resolver('ROLE_BAC_SECRETARIAT', 'Procurement Office', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'po', 'step_code' => 'purchase_order']);
                $signatories[] = $dept_head_id
                    ? $this->build_signatory_slot('ROLE_APPROVING_OFFICIAL', 'Approving Officer', $dept_head_id, ['resolution_source' => 'history'])
                    : $this->build_signatory_slot_from_resolver('ROLE_APPROVING_OFFICIAL', 'Approving Officer', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'po', 'step_code' => 'po_approver', 'abc_amount' => (float) ($pr->abc_amount ?? 0), 'requestor_staff_id' => (int) ($pr->staff_id ?? 0)]);
                if ((float) ($pr->abc_amount ?? 0) >= (float) ($snapshot['method']['accounting_threshold'] ?? 50000)) {
                    $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_ACCOUNTING', 'Accounting / FMS Office', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'po', 'step_code' => 'po_approver', 'abc_amount' => (float) ($pr->abc_amount ?? 0)]);
                }
                break;
            case 'ors':
            case 'bur':
                $signatories[] = $this->build_signatory_slot('ROLE_END_USER', 'Requesting Officer', $requestor_id);
                $signatories[] = $this->build_signatory_slot('ROLE_APPROVING_OFFICIAL', 'Approving Officer', $dept_head_id ?: $this->facade->resolve_role_staff_id('ROLE_APPROVING_OFFICIAL', (int) $pr->department_id));
                break;
            case 'iar':
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_TWG_TECHNICAL_INSPECTOR', 'Inspected By (TWG Technical Inspector)', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'iar']);
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_PROPERTY_INSPECTOR', 'Inspected By (Property Inspector)', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'iar']);
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_CHIEF_PROPERTY_SUPPLY', 'Approved By (Chief of Property and Supply)', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'iar']);
                break;
            case 'ris':
                $signatories[] = $this->build_signatory_slot('ROLE_END_USER', 'Requested By', $requestor_id);
                $admin_director = $this->build_rfq_admin_director_signatory((int) $pr->id, (int) $pr->department_id);
                $admin_director['slot_label'] = 'Approved By (Director of Administrative Services)';
                $signatories[] = $admin_director;
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_WAREHOUSE_CUSTODIAN', 'Issued By (Warehouse Custodian)', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'ris']);
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_RECEIVING_PERSONNEL', 'Received By', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'ris']);
                break;
            case 'dv':
                $sig1 = $dept_head_id
                    ? $this->build_signatory_slot('ROLE_APPROVING_OFFICIAL', 'A. Certified', $dept_head_id, ['resolution_source' => 'history'])
                    : $this->build_signatory_slot_from_resolver('ROLE_APPROVING_OFFICIAL', 'A. Certified', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'dv', 'abc_amount' => (float) ($pr->abc_amount ?? 0), 'requestor_staff_id' => (int) ($pr->staff_id ?? 0)]);
                $signatories[] = $sig1;
                $signatories[] = $this->build_signatory_slot_from_resolver('ROLE_ACCOUNTING', 'C. Certified (Chief Accountant)', (int) $pr->department_id, ['pr_id' => (int) $pr->id, 'document_type' => 'dv']);
                $admin_director = $this->build_rfq_admin_director_signatory((int) $pr->id, (int) $pr->department_id);
                $admin_director['slot_label'] = 'D. Approved for Payment';
                $signatories[] = $admin_director;
                $signatories[] = $this->build_signatory_slot('ROLE_END_USER', 'E. Receipt of Payment', $requestor_id);
                break;
            case 'pr':
            default:
                $signatories[] = $this->build_signatory_slot('ROLE_END_USER', 'Requested By', $requestor_id);
                $signatories[] = $this->build_signatory_slot('ROLE_APPROVING_OFFICIAL', 'Approved By', $dept_head_id ?: $this->facade->resolve_role_staff_id('ROLE_APPROVING_OFFICIAL', (int) $pr->department_id));
                break;
        }

        return $this->apply_active_delegate_signatories($signatories, $pr);
    }

    public function resolve_signatories_from_saved_snapshot($signatories_json)
    {
        if (empty($signatories_json)) {
            return [];
        }

        $decoded = json_decode($signatories_json, true);
        if (!is_array($decoded)) {
            return [];
        }

        $signatories = [];
        foreach ($decoded as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $signatories[] = [
                'role_code' => (string) ($entry['role_code'] ?? ''),
                'slot_label' => (string) ($entry['slot_label'] ?? 'Signatory'),
                'staff_id' => (int) ($entry['staff_id'] ?? 0),
                'name' => (string) ($entry['name'] ?? 'To be assigned'),
                'designation' => (string) ($entry['designation'] ?? ''),
                'reference_id' => (int) ($entry['reference_id'] ?? ($entry['staff_id'] ?? 0)),
                'signing_group' => (string) ($entry['signing_group'] ?? ''),
                'signing_order' => (int) ($entry['signing_order'] ?? 0),
                'any_one_group' => !empty($entry['any_one_group']) ? 1 : 0,
                'is_required' => array_key_exists('is_required', $entry) ? (!empty($entry['is_required']) ? 1 : 0) : 1,
            ];
        }

        return $signatories;
    }

    public function build_signatory_snapshot_json($preset_json, $department_id)
    {
        $entries = json_decode((string) $preset_json, true);
        if (!is_array($entries)) {
            return null;
        }

        $snapshot = [];
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }

            $role_code = trim((string) ($entry['role_code'] ?? ''));
            $slot_label = trim((string) ($entry['slot_label'] ?? $entry['label'] ?? 'Signatory'));
            $staff_id = (int) ($entry['staff_id'] ?? 0);

            if ($staff_id <= 0 && $role_code !== '') {
                $staff_id = (int) $this->facade->resolve_role_staff_id($role_code, (int) $department_id);
            }

            $slot = $this->build_signatory_slot($role_code, $slot_label, $staff_id);
            if (!empty($entry['designation'])) {
                $slot['designation'] = trim((string) $entry['designation']);
            }

            $snapshot[] = $slot;
        }

        return !empty($snapshot) ? json_encode($snapshot) : null;
    }

    public function encode_signatory_snapshot(array $signatories)
    {
        $snapshot = [];
        foreach ($signatories as $signatory) {
            if (!is_array($signatory)) {
                continue;
            }

            $snapshot[] = [
                'role_code' => (string) ($signatory['role_code'] ?? ''),
                'slot_label' => (string) ($signatory['slot_label'] ?? 'Signatory'),
                'staff_id' => (int) ($signatory['staff_id'] ?? 0),
                'name' => (string) ($signatory['name'] ?? 'To be assigned'),
                'designation' => (string) ($signatory['designation'] ?? ''),
                'reference_id' => (int) ($signatory['reference_id'] ?? ($signatory['staff_id'] ?? 0)),
                'resolution_source' => (string) ($signatory['resolution_source'] ?? ''),
                'resolution_note' => (string) ($signatory['resolution_note'] ?? ''),
                'signing_group' => (string) ($signatory['signing_group'] ?? ''),
                'signing_order' => (int) ($signatory['signing_order'] ?? 0),
                'any_one_group' => !empty($signatory['any_one_group']) ? 1 : 0,
                'is_required' => array_key_exists('is_required', $signatory) ? (!empty($signatory['is_required']) ? 1 : 0) : 1,
            ];
        }

        return !empty($snapshot) ? json_encode($snapshot) : null;
    }

    public function build_signatory_slot_from_resolver($role_code, $slot_label, $department_id = null, array $options = [])
    {
        $options['capability'] = $options['capability'] ?? 'sign';
        $resolved = $this->facade->resolve_role_staff_context($role_code, $department_id, $options);
        $staff_id = (int) ($resolved['staff_id'] ?? 0);
        // Post-check: if resolved via fallback, ensure the staff member can sign documents
        if ($staff_id > 0 && ($resolved['source'] ?? '') !== 'hierarchy' && !$this->facade->staff_passes_capability_check($staff_id, 'sign')) {
            $staff_id = 0;
        }
        return $this->build_signatory_slot($role_code, $slot_label, $staff_id, [
            'resolution_source' => $resolved['source'] ?? 'unknown',
            'resolution_note' => $resolved['note'] ?? '',
        ]);
    }

    public function build_signatory_slot($role_code, $slot_label, $staff_id, array $meta = [])
    {
        $profile = $staff_id ? $this->facade->get_staff_profile((int) $staff_id) : null;

        return [
            'role_code' => $role_code,
            'slot_label' => $slot_label,
            'staff_id' => $profile ? (int) $profile->staffid : 0,
            'name' => $profile ? trim($profile->firstname . ' ' . $profile->lastname) : 'To be assigned',
            'designation' => $profile && !empty($profile->position) ? $profile->position : '',
            'reference_id' => $profile ? (int) $profile->staffid : 0,
            'resolution_source' => $meta['resolution_source'] ?? '',
            'resolution_note' => $meta['resolution_note'] ?? '',
            'signing_group' => $meta['signing_group'] ?? '',
            'signing_order' => isset($meta['signing_order']) ? (int) $meta['signing_order'] : 0,
            'any_one_group' => !empty($meta['any_one_group']) ? 1 : 0,
            'is_required' => array_key_exists('is_required', $meta) ? (!empty($meta['is_required']) ? 1 : 0) : 1,
            'represented_staff_id' => isset($meta['represented_staff_id']) ? (int) $meta['represented_staff_id'] : 0,
            'represented_name' => $meta['represented_name'] ?? '',
            'delegate_staff_id' => isset($meta['delegate_staff_id']) ? (int) $meta['delegate_staff_id'] : 0,
            'delegate_name' => $meta['delegate_name'] ?? '',
            'delegation_request_id' => isset($meta['delegation_request_id']) ? (int) $meta['delegation_request_id'] : 0,
        ];
    }

    protected function apply_active_delegate_signatories(array $signatories, $pr)
    {
        $delegator_staff_id = (int) ($pr->staff_id ?? 0);
        if ($delegator_staff_id <= 0) {
            return $signatories;
        }

        $delegation = $this->facade->get_active_end_user_delegation_for_delegator($delegator_staff_id);
        if (empty($delegation) || empty($delegation->delegate_staff_id)) {
            return $signatories;
        }

        foreach ($signatories as &$signatory) {
            if ((string) ($signatory['role_code'] ?? '') !== 'ROLE_END_USER') {
                continue;
            }

            $signatory['represented_staff_id'] = (int) ($signatory['staff_id'] ?? $delegator_staff_id);
            $signatory['represented_name'] = (string) ($signatory['name'] ?? '');
            $signatory['delegate_staff_id'] = (int) $delegation->delegate_staff_id;
            $signatory['delegate_name'] = (string) ($delegation->delegate_name ?? '');
            $signatory['delegation_request_id'] = (int) ($delegation->id ?? 0);
            $signatory['staff_id'] = (int) $delegation->delegate_staff_id;
            $signatory['reference_id'] = (int) $delegation->delegate_staff_id;
            $signatory['resolution_note'] = trim((string) ($signatory['resolution_note'] ?? '') . ' Delegated requestor authority is active.');
        }
        unset($signatory);

        return $signatories;
    }

    // -------------------------------------------------------------------------
    // RFQ / DV signatory builders
    // -------------------------------------------------------------------------

    public function build_rfq_chief_procurement_signatory($pr_id, $department_id)
    {
        $staff_id = (int) $this->facade->find_hierarchy_staff_by_role_codes(['office_head', 'director'], [
            'office_key' => 'procurement_office',
            'capability' => 'sign',
        ]);
        if ($staff_id <= 0) {
            $staff_id = (int) $this->facade->resolve_role_staff_id('ROLE_BAC_SECRETARIAT', (int) $department_id);
        }

        return $this->build_signatory_slot('ROLE_CHIEF_PROCUREMENT', 'Chief, Procurement Division', $staff_id, [
            'signing_order' => 3,
        ]);
    }

    public function build_rfq_admin_director_signatory($pr_id, $department_id)
    {
        $staff_id = (int) $this->facade->find_hierarchy_staff_by_role_codes(['director', 'office_head'], [
            'office_key' => 'administrative_services_office',
            'capability' => 'sign',
        ]);
        if ($staff_id <= 0) {
            $staff_id = (int) $this->facade->find_staff_id_by_name('Cheryl', 'Ramos');
        }
        if ($staff_id <= 0) {
            $staff_id = (int) $this->facade->resolve_role_staff_id('ROLE_APPROVING_OFFICIAL', (int) $department_id);
        }

        return $this->build_signatory_slot('ROLE_ADMIN_DIRECTOR', 'Director, Administrative Services Office', $staff_id, [
            'signing_order' => 4,
        ]);
    }

    protected function resolve_rfq_twg_signatory_staff_ids($rfq, array $snapshot)
    {
        return $this->get_rfq_twg_review_submitter_ids((int) ($rfq->pr_id ?? 0));
    }

    public function resolve_dv_third_signatory($pr, array $sig1)
    {
        $sig1Designation = strtolower(trim((string) ($sig1['designation'] ?? '')));
        $use_vp = (float) ($pr->abc_amount ?? 0) >= 50000
            || ((float) ($pr->abc_amount ?? 0) < 50000 && strpos($sig1Designation, 'director') !== false);

        if ($use_vp) {
            return $this->build_signatory_slot_from_resolver('ROLE_VP_ADMIN', 'VP of the Program', (int) $pr->department_id, [
                'pr_id' => (int) $pr->id,
                'document_type' => 'dv',
                'abc_amount' => (float) ($pr->abc_amount ?? 0),
            ]);
        }

        return $this->build_signatory_slot_from_resolver('ROLE_APPROVING_OFFICIAL', 'Director of Administrative Services', (int) $pr->department_id, [
            'pr_id' => (int) $pr->id,
            'document_type' => 'dv',
            'abc_amount' => (float) ($pr->abc_amount ?? 0),
        ]);
    }

    // -------------------------------------------------------------------------
    // Printable document stubs and item rows
    // -------------------------------------------------------------------------

    public function build_financial_printable_stub($pr, $document_type)
    {
        $prefixMap = [
            'ors' => 'ORS',
            'bur' => 'BUR',
            'dv' => 'DV',
        ];
        $prefix = $prefixMap[$document_type] ?? strtoupper($document_type);

        return (object) [
            $document_type . '_number' => $prefix . '-' . date('Y') . '-' . str_pad((string) $pr->id, 5, '0', STR_PAD_LEFT),
            'date' => !empty($pr->pr_date) ? $pr->pr_date : date('Y-m-d'),
            'supplier_name' => '',
            'po_number' => '',
            'po_date' => !empty($pr->pr_date) ? $pr->pr_date : date('Y-m-d'),
            'responsibility_center_code' => '',
            'mfo_pap' => '',
            'particulars' => (string) ($pr->purpose ?? ''),
            'supporting_document_refs' => '',
            'amount_in_words' => '',
            'payee' => '',
            'tin' => '',
            'address' => '',
            'mode_of_payment' => '',
            'allotment_class' => '',
            'receipt_check_ada_no' => '',
            'receipt_date' => !empty($pr->completed_at) ? date('Y-m-d', strtotime($pr->completed_at)) : date('Y-m-d'),
            'receipt_bank_name_account_number' => '',
            'receipt_printed_name' => trim((string) (($pr->firstname ?? '') . ' ' . ($pr->lastname ?? ''))),
            'receipt_official_receipt_reference' => '',
            'receipt_jev_no' => '',
        ];
    }

    public function build_inventory_printable_stub($pr, $document_type)
    {
        $prefixMap = [
            'iar' => 'IAR',
            'ris' => 'RIS',
        ];
        $prefix = $prefixMap[$document_type] ?? strtoupper($document_type);

        return (object) [
            $document_type . '_number' => $prefix . '-' . date('Y') . '-' . str_pad((string) $pr->id, 5, '0', STR_PAD_LEFT),
            'date' => !empty($pr->pr_date) ? $pr->pr_date : date('Y-m-d'),
            'delivery_date' => !empty($pr->completed_at) ? date('Y-m-d', strtotime($pr->completed_at)) : date('Y-m-d'),
            'receipt_date' => !empty($pr->completed_at) ? date('Y-m-d', strtotime($pr->completed_at)) : date('Y-m-d'),
            'supplier_name' => '',
            'po_number' => '',
            'po_date' => !empty($pr->pr_date) ? $pr->pr_date : date('Y-m-d'),
            'requisitioning_office' => (string) ($pr->department_name ?? ''),
            'invoice_number' => '',
            'invoice_date' => !empty($pr->pr_date) ? $pr->pr_date : date('Y-m-d'),
            'inspection_notes' => '',
            'division' => (string) ($pr->department_name ?? ''),
            'responsibility_center_code' => '',
            'purpose' => (string) ($pr->purpose ?? ''),
            'fund_cluster' => (string) ($pr->fund_source_code ?? $pr->fund_source_name ?? ''),
            'entity_name' => 'Central Luzon State University',
            'requestor_division' => (string) ($pr->department_name ?? ''),
            'requestor_office' => (string) ($pr->office_name ?? ''),
            'acceptance_status' => 'complete',
            'acceptance_partial_quantity' => 0,
        ];
    }

    public function build_financial_item_rows($pr)
    {
        return [
            (object) [
                'account_code' => '',
                'responsibility_code' => '',
                'amount' => (float) ($pr->abc_amount ?? 0),
            ],
        ];
    }

    public function build_inventory_item_rows($pr)
    {
        $rows = [];
        foreach ($this->facade->get_items((int) $pr->id) as $item) {
            $rows[] = (object) [
                'sequence_no' => count($rows) + 1,
                'stock_number' => (string) ($item->stock_no ?? ''),
                'uom' => (string) ($item->unit ?? ''),
                'qty_requested' => (float) ($item->quantity ?? 0),
                'qty_issued' => (float) ($item->quantity ?? 0),
                'qty_ordered' => (float) ($item->quantity ?? 0),
                'qty_delivered' => (float) ($item->quantity ?? 0),
                'general_name' => (string) ($item->item_name ?? ''),
                'unit_cost' => (float) ($item->unit_cost ?? $item->estimated_unit_cost ?? 0),
                'total_amount' => ((float) ($item->quantity ?? 0)) * ((float) ($item->unit_cost ?? $item->estimated_unit_cost ?? 0)),
                'condition' => '',
                'remarks' => (string) ($item->description ?? ''),
            ];
        }

        return $rows;
    }

    // -------------------------------------------------------------------------
    // Document type config
    // -------------------------------------------------------------------------

    public function get_document_type_config($document_type)
    {
        $table = db_prefix() . 'pr_document_type_config';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->where('document_type', (string) $document_type)->get($table)->row_object();
    }

    // -------------------------------------------------------------------------
    // Document DUKI
    // -------------------------------------------------------------------------

    public function ensure_document_duki($pr_id, $document_type, $staff_id, $document_reference_id = 0, $signature_position = 'below')
    {
        $table = db_prefix() . 'pr_document_duki';
        if (!$this->db->table_exists($table) || $staff_id <= 0) {
            return null;
        }

        $existing = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->where('signatory_user_id', (int) $staff_id)
            ->where('document_reference_id', (int) $document_reference_id)
            ->get($table)
            ->row_object();

        if ($existing) {
            return $existing;
        }

        $timestamp = date('Y-m-d H:i:s');
        $secret = (string) get_option('encryption_key');
        $raw_hash = hash('sha256', $pr_id . '|' . $document_type . '|' . $staff_id . '|' . $timestamp . '|' . $secret);
        $formatted = strtoupper(implode('-', str_split(substr($raw_hash, 0, 32), 4)));

        $payload = [
            'pr_id' => (int) $pr_id,
            'document_type' => (string) $document_type,
            'document_reference_id' => (int) $document_reference_id,
            'signatory_user_id' => (int) $staff_id,
            'signature_position' => $signature_position === 'above' ? 'above' : 'below',
            'duki_code' => $formatted,
            'duki_label' => 'Document Key',
            'verification_hash' => $raw_hash,
            'signed_at' => null,
            'created_at' => $timestamp,
        ];

        $this->db->insert($table, $payload);
        return $this->db->where('id', (int) $this->db->insert_id())->get($table)->row_object();
    }

    // -------------------------------------------------------------------------
    // Purchase order signatory snapshot
    // -------------------------------------------------------------------------

    public function ensure_purchase_order_signatory_snapshot($purchase_order)
    {
        if (!$purchase_order || !empty($purchase_order->signatories_json) || empty($purchase_order->pr_id) || !$this->db->field_exists('signatories_json', db_prefix() . 'pr_purchase_orders')) {
            return $purchase_order;
        }

        $signatories_json = $this->build_purchase_order_signatory_snapshot_json((int) $purchase_order->pr_id);
        if (empty($signatories_json)) {
            return $purchase_order;
        }

        $this->db->where('id', (int) $purchase_order->id)
            ->update(db_prefix() . 'pr_purchase_orders', ['signatories_json' => $signatories_json]);
        $purchase_order->signatories_json = $signatories_json;

        return $purchase_order;
    }

    public function build_purchase_order_signatory_snapshot_json($pr_id)
    {
        if (!$this->db->field_exists('signatories_json', db_prefix() . 'pr_purchase_orders')) {
            return null;
        }

        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return null;
        }

        $history = $this->facade->get_approval_history((int) $pr_id);
        $method_code = !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
        $snapshot = [
            'method' => $this->facade->get_procurement_method($method_code),
        ];
        $signatories = $this->resolve_document_signatories('po', $pr, $snapshot, $history);

        return $this->encode_signatory_snapshot($signatories);
    }

    // -------------------------------------------------------------------------
    // PhilGEPS document detection
    // -------------------------------------------------------------------------

    public function is_step21_philgeps_document($document)
    {
        $haystack = strtolower(trim((string) (($document->document_label ?? '') . ' ' . ($document->file_name ?? ''))));
        if ($haystack === '') {
            return false;
        }

        $keywords = [
            'philgeps',
            'posting',
            'notice',
            'award attachment',
            'award_attachment',
            'posting proof',
            'posting_proof',
        ];

        foreach ($keywords as $keyword) {
            if (strpos($haystack, $keyword) !== false) {
                return true;
            }
        }

        return false;
    }
}
