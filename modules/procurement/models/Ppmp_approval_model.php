<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_approval_model
 *
 * Handles the PPMP approval workflow: approval history, stage action processing
 * (approve/return/reject/skip), end-user sign & submit, and control number generation
 * during PR creation.
 */
class Ppmp_approval_model extends App_Model
{
    /** @var Procurement_model */
    protected $facade;

    public function __construct()
    {
        parent::__construct();
    }

    public function set_facade($facade)
    {
        $this->facade = $facade;
    }

    // ─── Approval history ────────────────────────────────────────

    /**
     * Returns all approval log rows for the given PPMP, joined with staff name and mode name,
     * ordered newest first.
     * @param int $ppmp_id
     * @return array
     */
    public function get_approval_history($ppmp_id)
    {
        $this->db->select('a.*, CONCAT(s.firstname, " ", s.lastname) as staff_name, CONCAT(actor.firstname, " ", actor.lastname) as acted_by_name, CONCAT(ob.firstname, " ", ob.lastname) as on_behalf_of_name, pm.name as mode_name');
        $this->db->from(db_prefix() . 'procurement_ppmp_approvals a');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'left');
        $this->db->join(db_prefix() . 'staff actor', 'actor.staffid = a.acted_by_staff_id', 'left');
        $this->db->join(db_prefix() . 'staff ob', 'ob.staffid = a.on_behalf_of_staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes pm', 'pm.id = a.mode_of_procurement_id', 'left');
        $this->db->where('a.ppmp_id', $ppmp_id);
        $this->db->order_by('a.created_at', 'DESC');
        return $this->db->get()->result_array();
    }

    // ─── Stage workflow ──────────────────────────────────────────

    /**
     * Processes a stage action (approved, returned, rejected, skipped) on the given PPMP.
     * Advances or reverts the current_stage, inserts an approval history row, logs global activity,
     * and triggers attention notification sync. Returns success/message array.
     * @param int   $ppmp_id
     * @param array $data  Must include action, staff_id; optionally comment, return_to_stage, mode_of_procurement_id.
     * @return array{success: bool, message: string}
     */
    public function process_stage_action($ppmp_id, $data)
    {
        $ppmp = $this->facade->get_ppmp($ppmp_id);
        if (!$ppmp) return ['success' => false, 'message' => 'PPMP not found.'];

        $action   = $data['action'];
        $comment  = isset($data['comment']) ? $data['comment'] : '';
        $staff_id = $data['staff_id'];

        if (in_array($action, ['returned', 'rejected']) && empty($comment)) {
            return ['success' => false, 'message' => _l('procurement_comment_required')];
        }

        if (!in_array($action, ['approved', 'returned', 'rejected', 'skipped'], true)) {
            return ['success' => false, 'message' => 'Invalid action.'];
        }

        $should_assign_control_number = in_array($action, ['approved', 'skipped'], true)
            && (int) $ppmp->current_stage === (int) PPMP_STAGE_FMS;

        if ($should_assign_control_number) {
            $control_number_result = $this->ensure_ppmp_control_number_assigned($ppmp_id);
            if (empty($control_number_result['success'])) {
                return [
                    'success' => false,
                    'message' => $control_number_result['message'] ?? 'Unable to assign the PPMP control number.',
                ];
            }
        }

        $approval_data = [
            'ppmp_id'               => $ppmp_id,
            'stage_id'              => $ppmp->current_stage,
            'staff_id'              => $staff_id,
            'acted_by_staff_id'     => (int) ($data['acted_by_staff_id'] ?? $staff_id),
            'on_behalf_of_staff_id' => !empty($data['on_behalf_of_staff_id']) ? (int) $data['on_behalf_of_staff_id'] : null,
            'delegation_request_id' => !empty($data['delegation_request_id']) ? (int) $data['delegation_request_id'] : null,
            'action'                => $action,
            'comment'               => $comment,
            'return_to_stage'       => isset($data['return_to_stage']) ? $data['return_to_stage'] : null,
            'mode_of_procurement_id' => isset($data['mode_of_procurement_id']) ? $data['mode_of_procurement_id'] : null,
        ];

        $this->db->insert(db_prefix() . 'procurement_ppmp_approvals', $approval_data);

        if (!empty($comment)) {
            $this->facade->add_comment([
                'ppmp_id'     => $ppmp_id,
                'staff_id'    => $staff_id,
                'stage_id'    => $ppmp->current_stage,
                'comment'     => $comment,
                'action_type' => $action,
            ]);
        }

        $update = [];

        if ($action === 'approved') {
            if ($ppmp->current_stage == PPMP_STAGE_BAC_SECRETARIAT && !empty($data['mode_of_procurement_id'])) {
                $update['final_mode_of_procurement_id'] = (int) $data['mode_of_procurement_id'];
            }
            if (
                $this->facade->normalize_ppmp_type($ppmp->ppmp_type ?? '') === PPMP_TYPE_SUPPLEMENTAL
                && $this->facade->has_role((int) $staff_id, 'bac_secretariat')
            ) {
                $summary = $this->facade->get_ppmp_unresolved_review_summary((int) $ppmp_id);
                $confirmed = !empty($data['confirm_unresolved_items']);
                if (!empty($summary['has_unresolved_items']) && !$confirmed) {
                    return [
                        'success' => false,
                        'requires_confirmation' => true,
                        'message' => 'Some Non-CSE items are still unresolved. Confirm approval if you want to continue while PR creation remains blocked.',
                    ];
                }
                if (!empty($summary['has_unresolved_items']) && $confirmed) {
                    $this->facade->add_ppmp_item_review_log((int) $ppmp_id, 0, (int) $staff_id, 'warning_approved_with_unresolved_items', 'BAC approved the PPMP stage with unresolved Non-CSE items still pending review.', [
                        'unresolved_count' => (int) ($summary['count'] ?? 0),
                    ]);
                }
            }

            $next_stage = $this->get_next_stage($ppmp->current_stage);

            if ($next_stage === null) {
                $update['current_stage']  = PPMP_STAGE_COMPLETED;
                $update['overall_status'] = PPMP_STATUS_APPROVED;
                $update['completed_at']   = date('Y-m-d H:i:s');
            } else {
                $update['current_stage'] = $next_stage;
            }
        } elseif ($action === 'skipped') {
            $next_stage = $this->get_next_stage($ppmp->current_stage);
            if ($next_stage === null) {
                $update['current_stage']  = PPMP_STAGE_COMPLETED;
                $update['overall_status'] = PPMP_STATUS_APPROVED;
                $update['completed_at']   = date('Y-m-d H:i:s');
            } else {
                $update['current_stage'] = $next_stage;
            }
        } elseif ($action === 'returned') {
            $return_stage = isset($data['return_to_stage']) ? (int) $data['return_to_stage'] : PPMP_STAGE_DRAFT;
            $update['current_stage']  = $return_stage;
            $update['overall_status'] = PPMP_STATUS_RETURNED;
        } elseif ($action === 'rejected') {
            $return_stage = isset($data['return_to_stage']) ? (int) $data['return_to_stage'] : PPMP_STAGE_DRAFT;
            $update['current_stage']  = $return_stage;
            $update['overall_status'] = PPMP_STATUS_REJECTED;
        }

        if (!empty($update)) {
            $this->db->where('id', $ppmp_id);
            $this->db->update(db_prefix() . 'procurement_ppmp', $update);
        }

        if ($action === 'approved') {
            if (!empty($update['current_stage']) && (int) $update['current_stage'] === (int) PPMP_STAGE_COMPLETED) {
                $this->facade->log_global_ppmp_activity((int) $ppmp_id, 'completed and approved.');
            } else {
                $next_label = procurement_get_stage_label((int) ($update['current_stage'] ?? $ppmp->current_stage));
                $this->facade->log_global_ppmp_activity((int) $ppmp_id, 'approved at ' . procurement_get_stage_label((int) $ppmp->current_stage) . ' and moved to ' . $next_label . '.');
                $this->facade->sync_ppmp_stage_attention_notifications((int) $ppmp_id, 'assigned', (int) $staff_id);
            }
        } elseif ($action === 'skipped') {
            if (!empty($update['current_stage']) && (int) $update['current_stage'] === (int) PPMP_STAGE_COMPLETED) {
                $this->facade->log_global_ppmp_activity((int) $ppmp_id, 'completed after a skipped stage path.');
            } else {
                $next_label = procurement_get_stage_label((int) ($update['current_stage'] ?? $ppmp->current_stage));
                $this->facade->log_global_ppmp_activity((int) $ppmp_id, 'skipped ' . procurement_get_stage_label((int) $ppmp->current_stage) . ' and moved to ' . $next_label . '.');
                $this->facade->sync_ppmp_stage_attention_notifications((int) $ppmp_id, 'assigned', (int) $staff_id);
            }
        } elseif ($action === 'returned') {
            $target_label = procurement_get_stage_label((int) ($update['current_stage'] ?? PPMP_STAGE_DRAFT));
            $message = 'returned to ' . $target_label;
            if (trim((string) $comment) !== '') {
                $message .= ': ' . trim((string) $comment);
            }
            $this->facade->log_global_ppmp_activity((int) $ppmp_id, $message . '.');
            $this->facade->sync_ppmp_stage_attention_notifications((int) $ppmp_id, 'returned', (int) $staff_id);
        } elseif ($action === 'rejected') {
            $target_label = procurement_get_stage_label((int) ($update['current_stage'] ?? PPMP_STAGE_DRAFT));
            $message = 'rejected and sent back to ' . $target_label;
            if (trim((string) $comment) !== '') {
                $message .= ': ' . trim((string) $comment);
            }
            $this->facade->log_global_ppmp_activity((int) $ppmp_id, $message . '.');
            $this->facade->sync_ppmp_stage_attention_notifications((int) $ppmp_id, 'returned', (int) $staff_id);
        }

        return ['success' => true, 'message' => 'Action processed successfully.'];
    }

    /**
     * Marks the PPMP as signed by the end user, auto-advances it to the Department Head stage,
     * inserts an approval row, logs the activity, and triggers attention notifications.
     * @param int $ppmp_id
     * @param int $staff_id
     * @return bool  False when the PPMP is not found or not in draft stage.
     */
    public function sign_and_submit($ppmp_id, $staff_id, $on_behalf_of_staff_id = 0, $delegation_request_id = 0)
    {
        $ppmp = $this->facade->get_ppmp($ppmp_id);
        if (!$ppmp || $ppmp->current_stage != PPMP_STAGE_DRAFT) {
            return false;
        }

        $submitted_by_staff_id = (int) ($staff_id ?: 0);
        $on_behalf_of_staff_id = (int) ($on_behalf_of_staff_id ?: 0);
        if ($on_behalf_of_staff_id <= 0) {
            $on_behalf_of_staff_id = $submitted_by_staff_id;
        }

        $this->db->where('id', $ppmp_id);
        $this->db->update(db_prefix() . 'procurement_ppmp', [
            'current_stage'     => PPMP_STAGE_ENDUSER_SIGNED,
            'is_submitted'      => 1,
            'submitted_at'      => date('Y-m-d H:i:s'),
            'enduser_signed_at' => date('Y-m-d H:i:s'),
            'submitted_by_staff_id' => $submitted_by_staff_id,
            'submitted_on_behalf_of_staff_id' => $on_behalf_of_staff_id,
            'delegation_request_id' => $delegation_request_id ?: null,
        ]);

        // Auto-advance to dept head
        $this->db->where('id', $ppmp_id);
        $this->db->update(db_prefix() . 'procurement_ppmp', [
            'current_stage' => PPMP_STAGE_DEPT_HEAD,
        ]);

        $this->db->insert(db_prefix() . 'procurement_ppmp_approvals', [
            'ppmp_id'  => $ppmp_id,
            'stage_id' => PPMP_STAGE_ENDUSER_SIGNED,
            'staff_id' => $on_behalf_of_staff_id,
            'acted_by_staff_id' => $submitted_by_staff_id,
            'on_behalf_of_staff_id' => $on_behalf_of_staff_id,
            'delegation_request_id' => $delegation_request_id ?: null,
            'action'   => 'approved',
            'comment'  => $submitted_by_staff_id !== $on_behalf_of_staff_id
                ? ('End User signed and submitted on behalf of ' . get_staff_full_name($on_behalf_of_staff_id) . '.')
                : 'End User signed and submitted.',
        ]);

        $activity_message = $submitted_by_staff_id !== $on_behalf_of_staff_id
            ? ('signed and submitted for Department Head review on behalf of ' . get_staff_full_name($on_behalf_of_staff_id) . '.')
            : 'signed and submitted for Department Head review.';
        $this->facade->log_global_ppmp_activity((int) $ppmp_id, $activity_message);
        $this->facade->sync_ppmp_stage_attention_notifications((int) $ppmp_id, 'assigned', (int) $staff_id);
        return true;
    }

    // ─── Workflow helpers ────────────────────────────────────────

    /**
     * Returns the next stage constant after the given stage in the PPMP approval flow,
     * or null when the given stage is the final one.
     * @param int $current  Current PPMP_STAGE_* constant.
     * @return int|null
     */
    private function get_next_stage($current)
    {
        $flow = [
            PPMP_STAGE_DRAFT            => PPMP_STAGE_ENDUSER_SIGNED,
            PPMP_STAGE_ENDUSER_SIGNED   => PPMP_STAGE_DEPT_HEAD,
            PPMP_STAGE_DEPT_HEAD        => PPMP_STAGE_BAC_SECRETARIAT,
            PPMP_STAGE_BAC_SECRETARIAT  => PPMP_STAGE_FUND_VERIFICATION,
            PPMP_STAGE_FUND_VERIFICATION => PPMP_STAGE_FMS,
            PPMP_STAGE_FMS              => PPMP_STAGE_VP_RECOMMENDING,
            PPMP_STAGE_VP_RECOMMENDING  => PPMP_STAGE_PRESIDENT,
            PPMP_STAGE_BAC_FINAL        => PPMP_STAGE_PRESIDENT,
            PPMP_STAGE_PRESIDENT        => null, // Completed
            PPMP_STAGE_BAC_RECORDING    => null, // Legacy compatibility only
        ];

        $next_stage = isset($flow[$current]) ? $flow[$current] : null;
        while ($next_stage !== null && !procurement_ppmp_stage_enabled((int) $next_stage)) {
            $next_stage = isset($flow[$next_stage]) ? $flow[$next_stage] : null;
        }

        return $next_stage;
    }

    /**
     * Generates the next unique PPMP control number using the configured prefix and sequence pad.
     * Format: {prefix}-{year}-{zero-padded sequence}.
     * @return string
     */
    public function generate_control_number()
    {
        $prefix = $this->facade->get_setting('procurement_control_prefix', 'PPMP');
        $pad    = (int) $this->facade->get_setting('procurement_sequence_pad', 5);
        $year   = date('Y');

        $this->db->select('control_number');
        $this->db->like('control_number', $prefix . '-' . $year, 'after');
        $this->db->order_by('id', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get(db_prefix() . 'procurement_ppmp')->row();

        $seq = 1;
        if ($last && $last->control_number) {
            $parts = explode('-', $last->control_number);
            $last_seq = (int) end($parts);
            $seq = $last_seq + 1;
        }

        return $prefix . '-' . $year . '-' . str_pad($seq, $pad, '0', STR_PAD_LEFT);
    }

    protected function normalize_bac_sequence_segment_pad()
    {
        return 4;
    }

    protected function normalize_office_sequence_segment_pad()
    {
        return 3;
    }

    protected function normalize_fund_sequence_segment_pad()
    {
        return 3;
    }

    protected function normalize_fund_code($code)
    {
        $code = strtoupper(trim((string) $code));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);

        return $code;
    }

    protected function normalize_office_code($code)
    {
        $code = strtoupper(trim((string) $code));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);

        return substr($code, 0, 3);
    }

    protected function derive_office_code_from_name($office_name)
    {
        $normalized_name = strtoupper(trim((string) $office_name));
        $normalized_name = preg_replace('/[^A-Z0-9 ]/', ' ', $normalized_name);
        $normalized_name = preg_replace('/\s+/', ' ', $normalized_name);
        $normalized_name = trim($normalized_name);

        if ($normalized_name === '') {
            return 'OFF';
        }

        $tokens = array_values(array_filter(explode(' ', $normalized_name)));
        $stopwords = ['OF', 'THE', 'AND', 'FOR', 'NG', 'SA', 'NA'];
        $preferred_tokens = array_values(array_filter($tokens, function ($token) use ($stopwords) {
            return !in_array($token, $stopwords, true);
        }));

        if (empty($preferred_tokens)) {
            $preferred_tokens = $tokens;
        }

        $code = '';
        if (count($preferred_tokens) >= 3) {
            $code = substr($preferred_tokens[0], 0, 1)
                . substr($preferred_tokens[1], 0, 1)
                . substr($preferred_tokens[2], 0, 1);
        } elseif (count($preferred_tokens) === 2) {
            $code = substr($preferred_tokens[0], 0, 2)
                . substr($preferred_tokens[1], 0, 1);
        } else {
            $code = substr($preferred_tokens[0], 0, 3);
        }

        $fallback = implode('', $preferred_tokens) . 'OFF';
        $resolved = $this->normalize_office_code($code . $fallback);

        return str_pad(substr($resolved, 0, 3), 3, 'X');
    }

    protected function resolve_ppmp_office_code($office)
    {
        $saved_code = $this->normalize_office_code($office->office_code ?? '');
        if ($saved_code !== '') {
            return $saved_code;
        }

        return $this->derive_office_code_from_name($office->office_name ?? '');
    }

    protected function allocate_scoped_sequence_value($year, $scope_type, $scope_key)
    {
        $table = db_prefix() . 'procurement_ppmp_sequence_counters';
        $year = (int) $year;
        $scope_type = trim((string) $scope_type);
        $scope_key = trim((string) $scope_key);

        $row = $this->db->query(
            "SELECT `id`, `current_value` FROM `" . $table . "` WHERE `sequence_year` = ? AND `scope_type` = ? AND `scope_key` = ? FOR UPDATE",
            [$year, $scope_type, $scope_key]
        )->row();

        if ($row) {
            $next_value = (int) $row->current_value + 1;
            $this->db->where('id', (int) $row->id)->update($table, ['current_value' => $next_value]);
            return $next_value;
        }

        $this->db->insert($table, [
            'sequence_year' => $year,
            'scope_type' => $scope_type,
            'scope_key' => $scope_key,
            'current_value' => 1,
        ]);

        return 1;
    }

    public function ensure_ppmp_control_number_assigned($ppmp_id)
    {
        $ppmp_id = (int) $ppmp_id;
        $ppmp = $this->facade->get_ppmp($ppmp_id);
        if (!$ppmp) {
            return ['success' => false, 'message' => 'PPMP not found.'];
        }

        $existing_control_number = trim((string) ($ppmp->control_number ?? ''));
        if ($existing_control_number !== '') {
            return ['success' => true, 'control_number' => $existing_control_number];
        }

        $office_id = (int) ($ppmp->office_id ?? 0);
        if ($office_id <= 0) {
            $resolution = $this->facade->get_staff_department_resolution((int) ($ppmp->staff_id ?? 0));
            if (empty($resolution['success']) || empty($resolution['office_id'])) {
                return ['success' => false, 'message' => 'The requestor office could not be resolved for PPMP numbering.'];
            }
            $office_id = (int) $resolution['office_id'];
            $this->db->where('id', $ppmp_id)->update(db_prefix() . 'procurement_ppmp', ['office_id' => $office_id]);
        }

        $office = $this->db->select('id, office_name, office_code')
            ->from(db_prefix() . 'pr_offices')
            ->where('id', $office_id)
            ->get()
            ->row();
        if (!$office) {
            return ['success' => false, 'message' => 'The requestor office record is missing for PPMP numbering.'];
        }
        $office_code = $this->resolve_ppmp_office_code($office);

        $fund_source = $this->db->select('id, code')
            ->from(db_prefix() . 'procurement_fund_sources')
            ->where('id', (int) ($ppmp->fund_source_id ?? 0))
            ->get()
            ->row();
        if (!$fund_source) {
            return ['success' => false, 'message' => 'The selected fund source is missing. Please update the PPMP first.'];
        }

        $fund_code = $this->normalize_fund_code($fund_source->code ?? '');
        if ($fund_code === '') {
            return ['success' => false, 'message' => 'The selected fund source needs a fund code in Procurement Settings before a PR can be created.'];
        }

        $year = (int) date('Y');
        $bac_pad = $this->normalize_bac_sequence_segment_pad();
        $office_pad = $this->normalize_office_sequence_segment_pad();
        $fund_pad = $this->normalize_fund_sequence_segment_pad();
        $bac_seq = $this->allocate_scoped_sequence_value($year, 'bac', 'global');
        $office_seq = $this->allocate_scoped_sequence_value($year, 'office', (string) $office_id);
        $fund_seq = $this->allocate_scoped_sequence_value($year, 'fund', $office_id . ':' . (int) $fund_source->id);

        $control_number = 'PPMP-' . $year
            . '-' . str_pad((string) $bac_seq, $bac_pad, '0', STR_PAD_LEFT)
            . '-' . $office_code . str_pad((string) $office_seq, $office_pad, '0', STR_PAD_LEFT)
            . '-' . $fund_code . str_pad((string) $fund_seq, $fund_pad, '0', STR_PAD_LEFT);

        $this->db->where('id', $ppmp_id)->where('(control_number IS NULL OR control_number = "")', null, false)
            ->update(db_prefix() . 'procurement_ppmp', ['control_number' => $control_number]);

        $ppmp_after_update = $this->facade->get_ppmp($ppmp_id);
        $final_control_number = trim((string) ($ppmp_after_update->control_number ?? ''));
        if ($final_control_number === '') {
            return ['success' => false, 'message' => 'Unable to assign the PPMP control number. Please try again.'];
        }

        return ['success' => true, 'control_number' => $final_control_number];
    }

    public function ensure_ppmp_control_number_for_pr_creation($ppmp_id)
    {
        return $this->ensure_ppmp_control_number_assigned($ppmp_id);
    }
}
