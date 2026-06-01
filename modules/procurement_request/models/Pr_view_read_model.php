<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_view_read_model extends CI_Model
{
    protected $facade;
    protected $runtime_workflow_summary_cache = [];
    protected $runtime_signatory_review_cache = [];
    protected $runtime_signoff_map_cache = [];
    protected $runtime_preview_ready_cache = [];
    protected $runtime_document_record_cache = [];
    protected $runtime_document_items_cache = [];
    protected $runtime_history_cache = [];
    protected $runtime_method_cache = [];

    /**
     * Attaches the compatibility facade for optimized PR view reads.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Clears per-PR read caches after workflow or document mutations.
     */
    public function clear_runtime_cache($pr_id)
    {
        $pr_id = (int) $pr_id;
        unset($this->runtime_workflow_summary_cache[$pr_id]);

        foreach (array_keys($this->runtime_signatory_review_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_signatory_review_cache[$cache_key]);
            }
        }

        foreach (array_keys($this->runtime_signoff_map_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_signoff_map_cache[$cache_key]);
            }
        }

        foreach (array_keys($this->runtime_preview_ready_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_preview_ready_cache[$cache_key]);
            }
        }

        foreach (array_keys($this->runtime_document_record_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_document_record_cache[$cache_key]);
            }
        }

        foreach (array_keys($this->runtime_document_items_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_document_items_cache[$cache_key]);
            }
        }

        unset($this->runtime_history_cache[$pr_id]);
    }

    /**
     * Builds dashboard request totals used by the procurement overview widgets.
     */
    public function get_stats($staff_id = null)
    {
        $tbl = db_prefix() . 'pr_requests';
        $scope_staff_ids = [];

        if ($staff_id && !is_admin()) {
            $scope_staff_ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->facade->get_request_visibility_scope_staff_ids((int) $staff_id)))));
            if (empty($scope_staff_ids)) {
                $scope_staff_ids = [(int) $staff_id];
            }
        }

        $this->db->from($tbl);
        if (!empty($scope_staff_ids)) {
            $this->db->where_in('staff_id', $scope_staff_ids);
        }
        $total = $this->db->count_all_results();

        $this->db->from($tbl)
            ->where('current_stage', PR_STAGE_COMPLETED)
            ->where('overall_status', PR_STATUS_APPROVED);
        if (!empty($scope_staff_ids)) {
            $this->db->where_in('staff_id', $scope_staff_ids);
        }
        $approved = $this->db->count_all_results();

        $this->db->from($tbl)
            ->where('overall_status', PR_STATUS_PENDING)
            ->where('current_stage !=', PR_STAGE_DRAFT);
        if (!empty($scope_staff_ids)) {
            $this->db->where_in('staff_id', $scope_staff_ids);
        }
        $pending = $this->db->count_all_results();

        $this->db->from($tbl)->where('overall_status', PR_STATUS_RETURNED);
        if (!empty($scope_staff_ids)) {
            $this->db->where_in('staff_id', $scope_staff_ids);
        }
        $returned = $this->db->count_all_results();

        $my_count = 0;
        if ($staff_id) {
            $this->db->where('staff_id', $staff_id);
            $my_count = $this->db->count_all_results($tbl);
        }

        return compact('total', 'approved', 'pending', 'returned', 'my_count');
    }

    /**
     * Loads the lightweight workflow payload used by the PR view and workflow modal.
     */
    public function get_pr_view_workflow_summary($pr_id, $include_routes = false)
    {
        $pr_id = (int) $pr_id;
        $include_routes = !empty($include_routes);

        if (!isset($this->runtime_workflow_summary_cache[$pr_id])) {
            $this->runtime_workflow_summary_cache[$pr_id] = [
                'current_step' => $this->facade->get_current_workflow_step($pr_id),
                'workflow_steps' => $this->facade->get_pr_workflow_steps($pr_id),
                'deadline_summary' => $this->facade->get_pr_deadline_summary($pr_id),
            ];
        }

        $summary = $this->runtime_workflow_summary_cache[$pr_id];
        if ($include_routes) {
            $summary['workflow_routes'] = $this->facade->get_workflow_routes($pr_id);
        }

        return $summary;
    }

    /**
     * Resolves signatory states for lightweight PR page document review cards.
     */
    protected function get_lightweight_document_signatory_states($pr, $document_type)
    {
        $pr_id = (int) ($pr->id ?? 0);
        $document_type = (string) $document_type;
        if ($pr_id <= 0 || !in_array($document_type, ['abstract', 'po'], true)) {
            return [];
        }

        $signatories = $this->resolve_lightweight_signatories($pr, $document_type);
        if (empty($signatories)) {
            return [];
        }

        $signed_map = $this->get_document_signoff_map($pr_id, $document_type);
        foreach ($signatories as &$signatory) {
            $state_key = (int) ($signatory['staff_id'] ?? 0);
            $signoff = $signed_map[$state_key] ?? null;
            $signatory['is_signed'] = !empty($signoff);
            $signatory['signed_at'] = $signoff->signed_at ?? null;
            $signatory['signoff_id'] = $signoff->id ?? 0;
        }
        unset($signatory);

        return $signatories;
    }

    /**
     * Reuses saved signatory snapshots or resolves only the minimum snapshot needed for the PR page.
     */
    protected function resolve_lightweight_signatories($pr, $document_type)
    {
        $record = $this->get_document_record((int) $pr->id, $document_type);
        $saved_signatories = $this->decode_saved_signatories($record->signatories_json ?? null);
        if (!empty($saved_signatories)) {
            return $saved_signatories;
        }

        $minimal_snapshot = [
            $document_type => $record,
            'method' => $this->get_method_for_pr($pr),
        ];

        return $this->facade->view_read_bridge_resolve_document_signatories(
            $document_type,
            $pr,
            $minimal_snapshot,
            $this->get_approval_history((int) $pr->id)
        );
    }

    /**
     * Decodes stored signatory snapshot JSON for view-only signatory cards.
     */
    protected function decode_saved_signatories($signatories_json)
    {
        if (empty($signatories_json)) {
            return [];
        }

        $decoded = json_decode((string) $signatories_json, true);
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

    /**
     * Reads the signoff rows once per document type for the PR page request.
     */
    protected function get_document_signoff_map($pr_id, $document_type)
    {
        $cache_key = (int) $pr_id . ':' . (string) $document_type;
        if (isset($this->runtime_signoff_map_cache[$cache_key])) {
            return $this->runtime_signoff_map_cache[$cache_key];
        }

        $table = db_prefix() . 'pr_document_signoffs';
        if (!$this->db->table_exists($table)) {
            return $this->runtime_signoff_map_cache[$cache_key] = [];
        }

        $rows = $this->db->where('pr_id', (int) $pr_id)
            ->where('document_type', (string) $document_type)
            ->get($table)
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->signatory_user_id] = $row;
        }

        return $this->runtime_signoff_map_cache[$cache_key] = $map;
    }

    /**
     * Summarizes the saved-record lifecycle checkpoints used by PR detail pages and diagnostics.
     */
    public function get_lifecycle_validation_summary($pr_id)
    {
        $pr_id = (int) $pr_id;
        $rfq_state = $this->facade->get_document_validation_state($pr_id, 'rfq');
        $quotation_state = $this->facade->get_document_validation_state($pr_id, 'quotation');
        $abstract_state = $this->facade->get_document_validation_state($pr_id, 'abstract');
        $award_state = $this->facade->get_document_validation_state($pr_id, 'award');
        $po_state = $this->facade->get_document_validation_state($pr_id, 'po');
        $ors_state = $this->facade->get_document_validation_state($pr_id, 'ors');
        $bur_state = $this->facade->get_document_validation_state($pr_id, 'bur');
        $dv_state = $this->facade->get_document_validation_state($pr_id, 'dv');
        $iar_state = $this->facade->get_document_validation_state($pr_id, 'iar');
        $ris_state = $this->facade->get_document_validation_state($pr_id, 'ris');
        $step21_state = $this->get_step21_validation_state($pr_id);
        $step23_state = $this->get_step23_validation_state($pr_id);

        $checkpoints = [
            ['label' => 'RFQ Workspace', 'is_complete' => !empty($rfq_state['is_complete']), 'detail' => $rfq_state['detail']],
            ['label' => 'RFQ Draft Status', 'is_complete' => !empty($rfq_state['draft_complete']), 'detail' => !empty($rfq_state['draft_complete']) ? 'RFQ draft header has been finalized.' : 'RFQ draft header is still incomplete or editable.'],
            ['label' => 'RFQ Served to Vendors', 'is_complete' => !empty($rfq_state['recipients_complete']), 'detail' => !empty($rfq_state['recipient_detail']) ? $rfq_state['recipient_detail'] : 'No RFQ recipients yet.'],
            ['label' => 'Buyers Clerk Canvass', 'is_complete' => !empty($rfq_state['canvass_manual_complete']), 'detail' => !empty($rfq_state['canvass_manual_complete']) ? 'Buyers Clerk canvass has been marked complete.' : 'Buyers Clerk canvass is not yet marked complete.'],
            ['label' => 'RFQ Review Finalization', 'is_complete' => !empty($rfq_state['review_complete']), 'detail' => !empty($rfq_state['review_complete']) ? 'RFQ comparison review is finalized.' : 'RFQ comparison review is still pending finalization.'],
            ['label' => 'RFQ Signatures', 'is_complete' => !empty($rfq_state['signature_complete']), 'detail' => !empty($rfq_state['signature_complete']) ? 'Required RFQ signatories have completed the signature chain.' : 'RFQ signature chain is still incomplete.'],
            ['label' => 'Quotation Collection', 'is_complete' => !empty($quotation_state['is_complete']), 'detail' => $quotation_state['detail']],
            ['label' => 'Abstract and Award', 'is_complete' => !empty($abstract_state['is_complete']) && !empty($award_state['is_complete']), 'detail' => $abstract_state['detail'] . ' | ' . $award_state['detail']],
            ['label' => 'Purchase Order', 'is_complete' => !empty($po_state['is_complete']), 'detail' => $po_state['detail']],
            ['label' => 'Budget Document', 'is_complete' => !empty($ors_state['is_complete']) || !empty($bur_state['is_complete']), 'detail' => (!empty($ors_state['is_complete']) || !empty($ors_state['detail']) ? $ors_state['detail'] : '') . (!empty($ors_state['detail']) && !empty($bur_state['detail']) ? ' | ' : '') . $bur_state['detail']],
            ['label' => 'Delivery and Disbursement', 'is_complete' => !empty($dv_state['is_complete']) && !empty($iar_state['is_complete']) && !empty($ris_state['is_complete']), 'detail' => 'DV: ' . $dv_state['detail'] . ' | IAR: ' . $iar_state['detail'] . ' | RIS: ' . $ris_state['detail']],
            ['label' => 'PhilGEPS Posting', 'is_complete' => !empty($rfq_state['philgeps_complete']), 'detail' => !empty($rfq_state['philgeps_complete']) ? 'PhilGEPS posting has been manually marked complete.' : 'PhilGEPS posting is not yet marked complete.'],
            ['label' => 'PhilGEPS Record Completion', 'is_complete' => !empty($rfq_state['philgeps_record_complete']), 'detail' => !empty($rfq_state['philgeps_record_complete']) ? 'PhilGEPS supporting record requirements are complete for award tagging.' : 'PhilGEPS supporting records or attachments are still incomplete for award tagging.'],
            ['label' => 'Step 21 - Award and PhilGEPS Documents', 'is_complete' => !empty($step21_state['is_complete']), 'detail' => $step21_state['detail']],
            ['label' => 'Step 23 - VP/OUP Internal Acknowledgment', 'is_complete' => !empty($step23_state['is_complete']), 'detail' => $step23_state['detail']],
        ];

        $complete_count = count(array_filter($checkpoints, function ($checkpoint) {
            return !empty($checkpoint['is_complete']);
        }));

        return [
            'complete_count' => $complete_count,
            'total_count' => count($checkpoints),
            'checkpoints' => $checkpoints,
        ];
    }

    /**
     * Evaluates whether Step 21 requirements are satisfied for award and PhilGEPS support documents.
     */
    public function get_step21_validation_state($pr_id)
    {
        $pr_id = (int) $pr_id;
        $pr = $this->facade->get_request($pr_id);
        if (!$pr) {
            return ['is_complete' => false, 'is_active' => false, 'detail' => 'PR not found.'];
        }

        $rfq_state = $this->facade->get_document_validation_state($pr_id, 'rfq');
        if (empty($rfq_state['philgeps_complete'])) {
            return [
                'is_complete' => true,
                'is_active' => false,
                'detail' => 'Step 21 is not required because PhilGEPS posting is not active on this PR.',
            ];
        }

        $award_state = $this->facade->get_document_validation_state($pr_id, 'award');
        $attachment_state = $this->facade->get_document_validation_state($pr_id, 'philgeps_attachment');
        $award_threshold = (float) $this->facade->get_setting('pr_abc_philgeps', 200000);
        $award_required = (float) ($pr->abc_amount ?? 0) >= $award_threshold;

        $is_complete = !empty($attachment_state['is_complete']) && (!$award_required || !empty($award_state['is_complete']));
        $detail_parts = [];
        $detail_parts[] = $award_required
            ? ('Award record required at ABC ' . number_format((float) ($pr->abc_amount ?? 0), 2) . ' and above threshold ' . number_format($award_threshold, 2) . '.')
            : ('Award record optional below ABC threshold ' . number_format($award_threshold, 2) . '.');
        $detail_parts[] = 'Award: ' . $award_state['detail'];
        $detail_parts[] = 'PhilGEPS Attachments: ' . $attachment_state['detail'];

        return [
            'is_complete' => $is_complete,
            'is_active' => true,
            'award_required' => $award_required,
            'detail' => implode(' | ', $detail_parts),
        ];
    }

    /**
     * Evaluates whether the VP/OUP internal acknowledgment step is configured, blocked, or complete.
     */
    public function get_step23_validation_state($pr_id)
    {
        $pr_id = (int) $pr_id;
        $step = null;
        foreach ($this->facade->get_pr_workflow_steps($pr_id) as $workflow_step) {
            if ((string) $workflow_step->step_code === 'vp_admin_or_admin') {
                $step = $workflow_step;
                break;
            }
        }

        if (!$step) {
            return [
                'is_complete' => true,
                'is_active' => false,
                'detail' => 'VP/OUP acknowledgment step is not configured for this PR.',
            ];
        }

        $status = trim((string) ($step->status ?? 'pending'));
        $is_complete = in_array($status, ['completed', 'skipped'], true);
        $assigned_names = !empty($step->assigned_user_names)
            ? array_values(array_filter((array) $step->assigned_user_names))
            : $this->facade->view_read_bridge_get_staff_names_for_ids((array) ($step->assigned_user_ids ?? []));
        $assigned_label = !empty($assigned_names)
            ? 'Assigned to: ' . implode(', ', $assigned_names) . '.'
            : 'No VP/OUP assignee is currently configured.';
        $step21_state = $this->get_step21_validation_state($pr_id);
        $is_blocked_by_step21 = !empty($step21_state['is_active']) && empty($step21_state['is_complete']);
        $current_step = $this->facade->get_current_workflow_step($pr_id);

        if ($is_complete) {
            $detail = 'Internal VP/OUP acknowledgment has been recorded. ' . $assigned_label;
        } elseif ($is_blocked_by_step21) {
            $detail = 'Waiting for Step 21 before VP/OUP acknowledgment can be recorded. '
                . trim((string) ($step21_state['detail'] ?? ''))
                . ' ' . $assigned_label;
        } elseif ($status === 'current') {
            $detail = 'VP/OUP acknowledgment is ready for action. ' . $assigned_label;
        } elseif ($current_step && (string) ($current_step->step_code ?? '') !== 'vp_admin_or_admin') {
            $detail = 'VP/OUP acknowledgment is not current yet. Current workflow step: '
                . trim((string) ($current_step->step_label ?? $current_step->step_code ?? 'Current Step'))
                . '. ' . $assigned_label;
        } else {
            $detail = 'Waiting for VP/OUP internal acknowledgment on the cheque-signing step. ' . $assigned_label;
        }

        return [
            'is_complete' => $is_complete,
            'is_active' => true,
            'detail' => trim($detail),
        ];
    }

    /**
     * Builds a concise blocker summary for the PR header and workflow overview cards.
     */
    public function get_workflow_blocker_summary($pr_id, $staff_id = 0)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $current_step = $this->facade->get_current_workflow_step($pr_id);
        $validation = $this->get_lifecycle_validation_summary($pr_id);
        $pending = array_values(array_filter($validation['checkpoints'], function ($checkpoint) {
            return empty($checkpoint['is_complete']);
        }));
        $assigned_names = !empty($current_step->assigned_user_names) ? array_values(array_filter((array) $current_step->assigned_user_names)) : [];
        $is_assigned_to_current_user = $staff_id > 0 && !empty($current_step->assigned_user_ids)
            ? in_array($staff_id, array_map('intval', (array) $current_step->assigned_user_ids), true)
            : false;
        $is_warning_state = !empty($current_step->is_warning_state);

        $headline = 'Workflow still has pending requirements.';
        if (!$current_step && empty($pending)) {
            $headline = 'Workflow records and checkpoints look complete.';
        } elseif ($current_step && $is_warning_state) {
            $headline = 'Current workflow step reopened: ' . $current_step->step_label . '.';
        } elseif ($current_step) {
            $headline = 'Current workflow step: ' . $current_step->step_label . '.';
        }

        $message = empty($pending)
            ? 'No blocking lifecycle checkpoints are currently detected from saved records.'
            : 'Complete the pending checkpoints below to keep this PR moving through the configured workflow.';
        if ($current_step && $is_warning_state) {
            $message = 'A previously completed manual RFQ milestone was altered or reopened. Resolve the highlighted checkpoint before the workflow can move forward again.';
        } elseif ($current_step && (string) ($current_step->step_code ?? '') === 'award_selection' && empty($rfq_state['signature_complete'])) {
            $message = 'Winning supplier selection is already in progress. The next action in this stage is the RFQ signature and requestor confirmation flow before Purchase Order can continue.';
        }

        return [
            'headline' => $headline,
            'message' => $message,
            'current_step_label' => $current_step ? (string) $current_step->step_label : null,
            'current_step_code' => $current_step ? (string) $current_step->step_code : null,
            'current_step_warning' => $is_warning_state,
            'assigned_names' => $assigned_names,
            'is_assigned_to_current_user' => $is_assigned_to_current_user,
            'pending_count' => count($pending),
            'pending_checkpoints' => array_slice($pending, 0, 4),
            'is_clear' => empty($pending),
        ];
    }

    /**
     * Builds the document diagnostics matrix shown on the PR detail and troubleshooting views.
     */
    public function get_pr_diagnostics_summary($pr_id, $staff_id = 0)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $pr = $this->facade->get_request($pr_id);
        if (!$pr) {
            return [];
        }

        $current_step = $this->facade->get_current_workflow_step($pr_id);
        $current_step_code = $current_step ? (string) $current_step->step_code : '';

        $document_labels = [];
        foreach ($this->facade->get_document_type_configs() as $config) {
            $document_labels[(string) $config->document_type] = (string) $config->label;
        }

        $document_types = ['pr', 'rfq', 'quotation', 'abstract', 'award', 'po', 'ors', 'bur', 'dv', 'iar', 'ris'];
        $workspace_map = [
            'pr' => admin_url('procurement_request/purchase_request/view/' . $pr_id),
            'rfq' => $this->resolve_rfq_workspace_url($pr_id, $current_step_code),
            'quotation' => admin_url('procurement_request/workflow/quotations/' . $pr_id),
            'po' => admin_url('purchase_order/manage/' . $pr_id),
            'ors' => admin_url('procurement_request/workflow/ors/' . $pr_id),
            'bur' => admin_url('procurement_request/workflow/bur/' . $pr_id),
            'dv' => admin_url('procurement_request/workflow/dv/' . $pr_id),
            'iar' => admin_url('procurement_request/workflow/iar/' . $pr_id),
            'ris' => admin_url('procurement_request/workflow/ris/' . $pr_id),
        ];
        $step_map = [
            'pr' => ['department_head', 'bac_secretariat_review'],
            'rfq' => ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'award_selection'],
            'quotation' => ['canvass', 'supplier_consultation', 'quotation_opening'],
            'abstract' => ['abstract_preparation'],
            'award' => ['award_selection'],
            'po' => ['purchase_order', 'po_approver'],
            'ors' => ['budget_office'],
            'bur' => ['budget_office'],
            'dv' => ['accounting_or_fms', 'internal_audit', 'vp_admin_or_admin'],
            'iar' => ['goods_acceptance'],
            'ris' => ['goods_acceptance'],
        ];
        $rows = [];

        foreach ($document_types as $document_type) {
            $validation = $this->facade->get_document_validation_state($pr_id, $document_type);
            $signatory_states = $this->facade->get_document_signatory_states($pr_id, $document_type, $staff_id);
            $signed_count = count(array_filter($signatory_states, function ($state) {
                return !empty($state['is_signed']);
            }));
            $resolution_sources = [];
            $resolution_notes = [];
            foreach ($signatory_states as $signatory_state) {
                $source = trim((string) ($signatory_state['resolution_source'] ?? ''));
                $note = trim((string) ($signatory_state['resolution_note'] ?? ''));
                if ($source !== '') {
                    $resolution_sources[$source] = true;
                }
                if ($note !== '') {
                    $resolution_notes[$note] = true;
                }
            }
            $can_print = in_array($document_type, ['quotation', 'award'], true)
                ? false
                : $this->facade->can_print_document_type($pr, $staff_id, $document_type);
            $is_current_focus = in_array($current_step_code, $step_map[$document_type] ?? [], true);
            $status_hint = !empty($validation['is_complete'])
                ? ($can_print ? 'Ready for review and printing.' : 'Ready in records, but print access is still blocked.')
                : 'Records are incomplete for this document.';

            if (count($signatory_states) > 0 && $signed_count < count($signatory_states)) {
                $status_hint = 'Waiting for document signatories to complete.';
            } elseif ($document_type === 'rfq') {
                if (empty($validation['draft_complete'])) {
                    $status_hint = 'RFQ draft details are still incomplete or not yet finalized.';
                } elseif (empty($validation['philgeps_complete'])) {
                    $status_hint = 'PhilGEPS posting is still pending for this RFQ.';
                } elseif (empty($validation['recipients_complete'])) {
                    $status_hint = 'RFQ served tracking is incomplete because the required vendor recipients are not yet finalized.';
                } elseif (empty($validation['review_complete'])) {
                    $status_hint = 'RFQ comparison review is still pending finalization.';
                } elseif (empty($validation['philgeps_record_complete'])) {
                    $status_hint = 'PhilGEPS supporting record requirements are still incomplete for award tagging.';
                } elseif (empty($validation['signature_complete'])) {
                    $status_hint = 'RFQ review is finalized, but the required signatory chain is still incomplete.';
                }
            } elseif ($document_type === 'po' && !empty($validation['is_complete']) && empty($validation['approved_complete'])) {
                $status_hint = 'PO data is encoded, but approval/sign-off is still pending.';
            }

            $rows[] = [
                'document_type' => $document_type,
                'label' => $document_labels[$document_type] ?? strtoupper($document_type),
                'is_complete' => !empty($validation['is_complete']),
                'detail' => (string) ($validation['detail'] ?? ''),
                'signatory_total' => count($signatory_states),
                'signed_count' => $signed_count,
                'can_print' => $can_print,
                'workspace_url' => $workspace_map[$document_type] ?? null,
                'print_url' => $can_print ? admin_url('procurement_request/purchase_request/printable_document/' . $pr_id . '/' . $document_type) : null,
                'is_current_focus' => $is_current_focus,
                'status_hint' => $status_hint,
                'resolution_sources' => array_keys($resolution_sources),
                'resolution_summary' => implode(', ', array_keys($resolution_sources)),
                'resolution_notes' => array_keys($resolution_notes),
                'resolution_note_summary' => implode(' | ', array_keys($resolution_notes)),
            ];
        }

        return $rows;
    }

    /**
     * Builds the troubleshooting checklist that points the user to the next incomplete document or blocker.
     */
    public function get_pr_regression_guide($pr_id, $staff_id = 0)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $diagnostics = $this->get_pr_diagnostics_summary($pr_id, $staff_id);
        $blockers = $this->get_workflow_blocker_summary($pr_id, $staff_id);
        $next_row = null;

        foreach ($diagnostics as $row) {
            if (empty($row['is_complete'])) {
                $next_row = $row;
                break;
            }
        }

        if (!$next_row) {
            foreach ($diagnostics as $row) {
                if (empty($row['can_print']) && !in_array((string) $row['document_type'], ['quotation', 'award'], true)) {
                    $next_row = $row;
                    break;
                }
            }
        }

        if (!empty($blockers['current_step_warning']) && !empty($blockers['current_step_label'])) {
            $next_action = 'Resolve reopened step: ' . $blockers['current_step_label'] . '.';
            $next_action_detail = 'A manual RFQ milestone was altered after completion, so this workflow step needs attention before downstream processing can continue.';
        } else {
            $next_action = $next_row
                ? 'Review ' . $next_row['label'] . ' next.'
                : 'Run a final printable check and compare the completed flow against your office process.';

            $next_action_detail = $next_row
                ? ($next_row['detail'] ?: 'This document is the next incomplete item in the current diagnostics order.')
                : 'No incomplete document row was detected from saved records.';
        }

        $checklist = [
            'Open the current workflow step and confirm the assigned actor can save and reopen the record.',
            'Use the diagnostics Open links to verify each downstream workspace loads without access or route errors.',
            'Use the diagnostics Print links for allowed documents and confirm each printable opens correctly.',
            'Compare any blocked or pending row against the expected office process before changing workflow rules.',
        ];

        if (!empty($blockers['pending_checkpoints'])) {
            foreach (array_slice($blockers['pending_checkpoints'], 0, 2) as $checkpoint) {
                $checklist[] = 'Validate blocker: ' . $checkpoint['label'] . ' - ' . $checkpoint['detail'];
            }
        }

        return [
            'next_action' => $next_action,
            'next_action_detail' => $next_action_detail,
            'next_workspace_url' => $next_row['workspace_url'] ?? null,
            'next_print_url' => $next_row['print_url'] ?? null,
            'checklist' => $checklist,
        ];
    }

    /**
     * Aggregates diagnostics counters for summary widgets on the PR detail page.
     */
    public function get_pr_diagnostics_totals($pr_id, $staff_id = 0)
    {
        $rows = $this->get_pr_diagnostics_summary((int) $pr_id, (int) $staff_id);

        $totals = [
            'documents' => count($rows),
            'ready' => 0,
            'pending' => 0,
            'printable' => 0,
            'signature_pending' => 0,
            'current_focus' => 0,
        ];

        foreach ($rows as $row) {
            if (!empty($row['is_complete'])) {
                $totals['ready']++;
            } else {
                $totals['pending']++;
            }

            if (!empty($row['can_print'])) {
                $totals['printable']++;
            }

            if ((int) ($row['signatory_total'] ?? 0) > (int) ($row['signed_count'] ?? 0)) {
                $totals['signature_pending']++;
            }

            if (!empty($row['is_current_focus'])) {
                $totals['current_focus']++;
            }
        }

        return $totals;
    }

    /**
     * Returns the most actionable diagnostics rows for focused troubleshooting panels.
     */
    public function get_pr_diagnostics_focus_rows($pr_id, $staff_id = 0)
    {
        $rows = $this->get_pr_diagnostics_summary((int) $pr_id, (int) $staff_id);
        $focus_rows = [];

        foreach ($rows as $row) {
            if (!empty($row['is_current_focus']) || empty($row['is_complete'])) {
                $focus_rows[] = $row;
            }
        }

        return $focus_rows;
    }

    protected function resolve_rfq_workspace_url($pr_id, $current_step_code = '')
    {
        $base = admin_url('procurement_request/workflow/rfq/' . (int) $pr_id);
        $tab_map = [
            'rfq_creation' => '#tab-rfq-draft',
            'philgeps_posting' => '#tab-rfq-served',
            'rfq_serving' => '#tab-rfq-served',
            'canvass' => '#tab-rfq-quotations',
            'supplier_consultation' => '#tab-rfq-review',
            'quotation_opening' => '#tab-rfq-review',
            'abstract_preparation' => '#tab-rfq-review',
            'award_selection' => '#tab-rfq-philgeps',
        ];

        $current_step_code = (string) $current_step_code;
        if ($current_step_code !== '' && isset($tab_map[$current_step_code])) {
            return $base . $tab_map[$current_step_code];
        }

        return $base;
    }

    /**
     * Checks lightweight preview readiness without invoking the printable payload builder.
     */
    protected function is_lightweight_signatory_preview_ready($pr, $document_type)
    {
        $cache_key = (int) ($pr->id ?? 0) . ':' . (string) $document_type;
        if (array_key_exists($cache_key, $this->runtime_preview_ready_cache)) {
            return $this->runtime_preview_ready_cache[$cache_key];
        }

        $is_ready = false;
        switch ((string) $document_type) {
            case 'abstract':
                $record = $this->get_document_record((int) $pr->id, 'abstract');
                $items = $record ? $this->get_document_items((int) $pr->id, 'abstract', (int) $record->id) : [];
                $is_ready = (bool) ($record && !empty($items));
                break;

            case 'po':
                $record = $this->get_document_record((int) $pr->id, 'po');
                $items = $record ? $this->get_document_items((int) $pr->id, 'po', (int) $record->id) : [];
                $is_ready = (bool) ($record && !empty($items));
                break;
        }

        return $this->runtime_preview_ready_cache[$cache_key] = $is_ready;
    }

    /**
     * Caches lightweight document header rows keyed by PR and document type.
     */
    protected function get_document_record($pr_id, $document_type)
    {
        $cache_key = (int) $pr_id . ':' . (string) $document_type;
        if (!array_key_exists($cache_key, $this->runtime_document_record_cache)) {
            switch ((string) $document_type) {
                case 'abstract':
                    $this->runtime_document_record_cache[$cache_key] = $this->facade->get_abstract_by_pr((int) $pr_id);
                    break;

                case 'po':
                    $this->runtime_document_record_cache[$cache_key] = $this->facade->get_purchase_order_by_pr((int) $pr_id);
                    break;

                default:
                    $this->runtime_document_record_cache[$cache_key] = null;
                    break;
            }
        }

        return $this->runtime_document_record_cache[$cache_key];
    }

    /**
     * Caches lightweight document item rows keyed by PR and document type.
     */
    protected function get_document_items($pr_id, $document_type, $record_id)
    {
        $cache_key = (int) $pr_id . ':' . (string) $document_type;
        if (!array_key_exists($cache_key, $this->runtime_document_items_cache)) {
            switch ((string) $document_type) {
                case 'abstract':
                    $this->runtime_document_items_cache[$cache_key] = $this->facade->get_abstract_items((int) $record_id);
                    break;

                case 'po':
                    $this->runtime_document_items_cache[$cache_key] = $this->facade->get_purchase_order_items((int) $record_id);
                    break;

                default:
                    $this->runtime_document_items_cache[$cache_key] = [];
                    break;
            }
        }

        return $this->runtime_document_items_cache[$cache_key];
    }

    /**
     * Caches approval history because signatory resolution reuses it across document types.
     */
    protected function get_approval_history($pr_id)
    {
        $pr_id = (int) $pr_id;
        if (!isset($this->runtime_history_cache[$pr_id])) {
            $this->runtime_history_cache[$pr_id] = $this->facade->get_approval_history($pr_id);
        }

        return $this->runtime_history_cache[$pr_id];
    }

    /**
     * Caches the procurement method row used by PO signatory resolution thresholds.
     */
    protected function get_method_for_pr($pr)
    {
        $method_code = !empty($pr->procurement_type) ? (string) $pr->procurement_type : 'svp';
        if (!isset($this->runtime_method_cache[$method_code])) {
            $this->runtime_method_cache[$method_code] = $this->facade->get_procurement_method($method_code);
        }

        return $this->runtime_method_cache[$method_code];
    }
}
