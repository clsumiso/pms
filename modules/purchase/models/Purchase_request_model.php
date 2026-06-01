<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_request_model extends App_Model
{
    public function __construct()
    {
        parent::__construct();
    }

    // ─── PR CRUD ────────────────────────────────────────────────────────────────

    public function get_pr($id)
    {
        return $this->db->where('id', $id)
            ->where('deleted_at IS NULL')
            ->get(db_prefix() . 'pr_requests')
            ->row();
    }

    public function get_prs($where = [])
    {
        $this->db->where('deleted_at IS NULL');
        if (!empty($where)) {
            $this->db->where($where);
        }
        return $this->db->order_by('created_at', 'DESC')
            ->get(db_prefix() . 'pr_requests')
            ->result();
    }

    /**
     * PRs visible to a given user: assigned to at least one step, or BAC SEC ADMIN.
     */
    public function get_prs_for_user($user_id, $is_bac_sec_admin = false)
    {
        if ($is_bac_sec_admin) {
            return $this->get_prs();
        }

        $this->db->select(db_prefix() . 'pr_requests.*')
            ->join(db_prefix() . 'pr_workflow_steps ws',
                'ws.pr_id = ' . db_prefix() . 'pr_requests.id')
            ->where(db_prefix() . 'pr_requests.deleted_at IS NULL')
            ->group_start()
                ->where('ws.assigned_user_ids IS NOT NULL')
                ->like('ws.assigned_user_ids', '"' . $user_id . '"')
            ->group_end()
            ->group_by(db_prefix() . 'pr_requests.id');

        return $this->db->get(db_prefix() . 'pr_requests')->result();
    }

    public function create_pr($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['status']     = 'draft';
        $this->db->insert(db_prefix() . 'pr_requests', $data);
        $id = $this->db->insert_id();
        $this->log_activity($id, null, get_staff_user_id(), 'ROLE_END_USER', 'system', 'Purchase Request created.');
        return $id;
    }

    public function update_pr($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', $id)->update(db_prefix() . 'pr_requests', $data);
        return $this->db->affected_rows() > 0;
    }

    public function soft_delete_pr($id)
    {
        return $this->update_pr($id, ['deleted_at' => date('Y-m-d H:i:s')]);
    }

    // ─── PR NUMBER GENERATION ────────────────────────────────────────────────────

    /**
     * Generate and assign a PR number using the configured format.
     * Called ONLY at Step 3 completion. pr_number stays NULL until then.
     */
    public function assign_pr_number($pr_id)
    {
        $format = $this->get_setting('pr_number_format') ?: 'PR-{YY}-{####}';
        $year   = date('y');

        // Count PRs that already have a number this year
        $count = $this->db->where('pr_number IS NOT NULL')
            ->like('pr_number', 'PR-' . $year . '-')
            ->count_all_results(db_prefix() . 'pr_requests');

        $sequential = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        $number     = str_replace(['{YY}', '{####}'], [$year, $sequential], $format);

        $this->update_pr($pr_id, ['pr_number' => $number]);
        $this->log_activity($pr_id, null, get_staff_user_id(), '', 'system',
            'PR Number issued: ' . $number);

        return $number;
    }

    // ─── WORKFLOW STEPS ──────────────────────────────────────────────────────────

    public function get_step($step_id)
    {
        return $this->db->where('id', $step_id)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row();
    }

    public function get_steps_for_pr($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)
            ->order_by('step_number', 'ASC')
            ->get(db_prefix() . 'pr_workflow_steps')
            ->result();
    }

    public function get_current_step($pr_id)
    {
        $pr = $this->get_pr($pr_id);
        if (!$pr || !$pr->current_step_id) {
            return null;
        }
        return $this->get_step($pr->current_step_id);
    }

    /**
     * Snapshot workflow template into per-PR steps on PR creation.
     */
    public function snapshot_workflow_for_pr($pr_id)
    {
        $templates = $this->db->order_by('sort_order', 'ASC')
            ->where('is_active', 1)
            ->get(db_prefix() . 'pr_workflow_templates')
            ->result();

        $now = date('Y-m-d H:i:s');
        foreach ($templates as $tpl) {
            $this->db->insert(db_prefix() . 'pr_workflow_steps', [
                'pr_id'          => $pr_id,
                'step_number'    => $tpl->step_number,
                'step_code'      => $tpl->step_code,
                'step_label'     => $tpl->step_label,
                'role_required'  => $tpl->role_required,
                'is_optional'    => $tpl->is_optional,
                'allow_return'   => $tpl->allow_return,
                'created_at'     => $now,
            ]);
        }

        // Set current_step_id to the first step
        $first = $this->db->where('pr_id', $pr_id)
            ->order_by('step_number', 'ASC')
            ->limit(1)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row();

        if ($first) {
            $this->db->where('id', $pr_id)
                ->update(db_prefix() . 'pr_requests', [
                    'current_step_id' => $first->id,
                    'updated_at'      => $now,
                ]);
            $this->db->where('id', $first->id)
                ->update(db_prefix() . 'pr_workflow_steps', ['step_activated_at' => $now]);
        }
    }

    /**
     * Advance to the next non-skipped step. Returns the new current step or null if end.
     */
    public function advance_step($pr_id, $actor_user_id, $actor_role, $notes = '')
    {
        $pr           = $this->get_pr($pr_id);
        $current_step = $this->get_step($pr->current_step_id);
        $now          = date('Y-m-d H:i:s');

        // Mark current step complete
        $this->db->where('id', $current_step->id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'is_completed'          => 1,
                'completed_at'          => $now,
                'completed_by_user_id'  => $actor_user_id,
            ]);

        $this->log_step_audit($pr_id, $current_step->id, 'advance', $actor_user_id, $actor_role, $notes);

        // Find next non-skipped, non-completed step
        $next = $this->db->where('pr_id', $pr_id)
            ->where('step_number >', $current_step->step_number)
            ->where('skipped', 0)
            ->order_by('step_number', 'ASC')
            ->limit(1)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row();

        if ($next) {
            $this->db->where('id', $pr_id)
                ->update(db_prefix() . 'pr_requests', [
                    'current_step_id' => $next->id,
                    'updated_at'      => $now,
                ]);
            $this->db->where('id', $next->id)
                ->update(db_prefix() . 'pr_workflow_steps', ['step_activated_at' => $now]);

            $this->log_activity($pr_id, $next->id, $actor_user_id, $actor_role, 'step_advance',
                'Step advanced to: ' . $next->step_label);

            $this->notify_step_actors($pr_id, $next);
        } else {
            // Workflow complete
            $this->update_pr($pr_id, ['status' => 'completed']);
            $this->log_activity($pr_id, null, $actor_user_id, $actor_role, 'system', 'Purchase Request workflow completed.');
        }

        return $next;
    }

    /**
     * Return current step to the previous non-skipped step.
     * Requires a reason of at least 10 characters.
     */
    public function return_step($pr_id, $actor_user_id, $actor_role, $reason)
    {
        if (strlen(trim($reason)) < 10) {
            return ['success' => false, 'message' => 'Return reason must be at least 10 characters.'];
        }

        $pr           = $this->get_pr($pr_id);
        $current_step = $this->get_step($pr->current_step_id);

        if (!$current_step->allow_return) {
            return ['success' => false, 'message' => 'Return is not allowed for this step.'];
        }

        // Walk back past any skipped optional steps
        $previous = $this->db->where('pr_id', $pr_id)
            ->where('step_number <', $current_step->step_number)
            ->where('skipped', 0)
            ->order_by('step_number', 'DESC')
            ->limit(1)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row();

        if (!$previous) {
            return ['success' => false, 'message' => 'No previous step to return to.'];
        }

        $now = date('Y-m-d H:i:s');

        // Reset current step
        $this->db->where('id', $current_step->id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'is_completed'         => 0,
                'completed_at'         => null,
                'completed_by_user_id' => null,
            ]);

        // Reactivate previous step
        $this->db->where('id', $previous->id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'is_completed'      => 0,
                'step_activated_at' => $now,
            ]);

        // Update PR current_step
        $this->db->where('id', $pr_id)
            ->update(db_prefix() . 'pr_requests', [
                'current_step_id' => $previous->id,
                'updated_at'      => $now,
            ]);

        // Write to step_returns
        $this->db->insert(db_prefix() . 'pr_step_returns', [
            'pr_id'                 => $pr_id,
            'from_step_id'          => $current_step->id,
            'to_step_id'            => $previous->id,
            'returned_by_user_id'   => $actor_user_id,
            'return_reason'         => $reason,
            'created_at'            => $now,
        ]);

        $this->log_activity($pr_id, $previous->id, $actor_user_id, $actor_role, 'step_return',
            'Step returned to "' . $previous->step_label . '". Reason: ' . $reason);

        $this->log_step_audit($pr_id, $current_step->id, 'return', $actor_user_id, $actor_role, $reason);

        // Notify previous step actors
        $this->notify_step_actors($pr_id, $previous, $reason);

        return ['success' => true, 'previous_step' => $previous];
    }

    /**
     * Mark a step as skipped (for optional steps not triggered by conditions).
     */
    public function skip_step($step_id, $reason = '')
    {
        $this->db->where('id', $step_id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'skipped'     => 1,
                'skip_reason' => $reason,
            ]);
    }

    // ─── STEP ACTOR CHECKS ───────────────────────────────────────────────────────

    /**
     * Check whether a user is the active actor on the current step of a PR.
     */
    public function is_active_actor($pr_id, $user_id)
    {
        $step = $this->get_current_step($pr_id);
        if (!$step) {
            return false;
        }
        $ids = json_decode($step->assigned_user_ids ?: '[]', true);
        return in_array($user_id, $ids);
    }

    /**
     * Check whether a user can access (view) a PR at all.
     */
    public function can_user_access_pr($pr_id, $user_id, $is_bac_sec_admin = false)
    {
        if ($is_bac_sec_admin) {
            return true;
        }
        $count = $this->db->where('pr_id', $pr_id)
            ->like('assigned_user_ids', '"' . $user_id . '"')
            ->count_all_results(db_prefix() . 'pr_workflow_steps');

        return $count > 0;
    }

    /**
     * Assign users to a step (BAC SEC sets this per-PR).
     */
    public function assign_step_users($step_id, array $user_ids)
    {
        $this->db->where('id', $step_id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'assigned_user_ids' => json_encode(array_values(array_unique($user_ids))),
            ]);
    }

    // ─── WORKFLOW CONDITIONS (STEP 5) ────────────────────────────────────────────

    /**
     * Evaluate Step 5 conditions and return the matching next_step_code.
     */
    public function evaluate_workflow_conditions($pr_id)
    {
        $pr = $this->get_pr($pr_id);

        $conditions = $this->db->where('is_active', 1)
            ->where('mode_of_procurement_id', $pr->mode_of_procurement_id)
            ->order_by('sort_order', 'ASC')
            ->get(db_prefix() . 'pr_workflow_conditions')
            ->result();

        foreach ($conditions as $cond) {
            $abc_match = true;
            if ($cond->abc_min !== null && $pr->total_abc < $cond->abc_min) {
                $abc_match = false;
            }
            if ($cond->abc_max !== null && $pr->total_abc > $cond->abc_max) {
                $abc_match = false;
            }

            $fund_match = ($cond->fund_source === null || $cond->fund_source === $pr->fund_source);
            $ppmp_match = ($cond->is_in_ppmp === null || (int)$cond->is_in_ppmp === (int)$pr->is_in_ppmp);

            if ($abc_match && $fund_match && $ppmp_match) {
                return $cond->next_step_code;
            }
        }

        return null;
    }

    /**
     * After evaluating conditions, skip steps that are not in the resolved flow path.
     */
    public function apply_condition_routing($pr_id, $next_step_code)
    {
        $steps = $this->get_steps_for_pr($pr_id);
        $found = false;

        foreach ($steps as $step) {
            if ($step->is_completed || $step->skipped) {
                continue;
            }
            if ($step->step_code === $next_step_code) {
                $found = true;
                break;
            }
            // Skip steps between current position and the resolved next step
            if (!$found && !$step->is_completed) {
                $this->skip_step($step->id, 'Skipped by workflow condition routing.');
            }
        }
    }

    // ─── ACTIVITY LOG ────────────────────────────────────────────────────────────

    public function log_activity($pr_id, $step_id, $actor_user_id, $actor_role, $entry_type, $message)
    {
        $this->db->insert(db_prefix() . 'pr_activity_log', [
            'pr_id'         => $pr_id,
            'step_id'       => $step_id,
            'actor_user_id' => $actor_user_id,
            'actor_role'    => $actor_role,
            'entry_type'    => $entry_type,
            'message'       => $message,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    public function post_comment($pr_id, $user_id, $actor_role, $message)
    {
        $message = trim($message);
        if (strlen($message) < 5) {
            return false;
        }
        $this->log_activity($pr_id, null, $user_id, $actor_role, 'comment', $message);
        return true;
    }

    public function get_activity_log($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)
            ->order_by('created_at', 'DESC')
            ->get(db_prefix() . 'pr_activity_log')
            ->result();
    }

    // ─── STEP AUDIT ──────────────────────────────────────────────────────────────

    public function log_step_audit($pr_id, $step_id, $action, $actor_user_id, $actor_role, $notes = '')
    {
        $this->db->insert(db_prefix() . 'pr_step_audit', [
            'pr_id'         => $pr_id,
            'step_id'       => $step_id,
            'action'        => $action,
            'actor_user_id' => $actor_user_id,
            'actor_role'    => $actor_role,
            'notes'         => $notes,
            'ip_address'    => $this->input->ip_address(),
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
    }

    // ─── DOCUMENTS ───────────────────────────────────────────────────────────────

    public function add_document($data, array $role_codes = [])
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert(db_prefix() . 'pr_documents', $data);
        $doc_id = $this->db->insert_id();

        foreach ($role_codes as $role) {
            $this->db->insert(db_prefix() . 'pr_document_access', [
                'pr_document_id' => $doc_id,
                'role_code'      => $role,
            ]);
        }

        $this->log_document_action($doc_id, $data['uploaded_by_user_id'], 'upload');
        return $doc_id;
    }

    public function get_documents_for_pr($pr_id, $user_role = null)
    {
        $this->db->select(db_prefix() . 'pr_documents.*')
            ->where(db_prefix() . 'pr_documents.pr_id', $pr_id)
            ->where(db_prefix() . 'pr_documents.deleted_at IS NULL');

        if ($user_role) {
            $this->db->join(db_prefix() . 'pr_document_access da',
                'da.pr_document_id = ' . db_prefix() . 'pr_documents.id')
                ->where('da.role_code', $user_role);
        }

        return $this->db->get(db_prefix() . 'pr_documents')->result();
    }

    public function log_document_action($pr_document_id, $viewer_user_id, $action = 'view')
    {
        $this->db->insert(db_prefix() . 'pr_document_view_log', [
            'pr_document_id' => $pr_document_id,
            'viewer_user_id' => $viewer_user_id,
            'action'         => $action,
            'viewed_at'      => date('Y-m-d H:i:s'),
            'ip_address'     => $this->input->ip_address(),
        ]);
    }

    public function update_document_access($pr_document_id, array $role_codes)
    {
        $this->db->where('pr_document_id', $pr_document_id)
            ->delete(db_prefix() . 'pr_document_access');

        foreach ($role_codes as $role) {
            $this->db->insert(db_prefix() . 'pr_document_access', [
                'pr_document_id' => $pr_document_id,
                'role_code'      => $role,
            ]);
        }
    }

    // ─── RFQ ─────────────────────────────────────────────────────────────────────

    public function create_rfq($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['rfq_number'] = $this->generate_rfq_number();
        $this->db->insert(db_prefix() . 'pr_rfq', $data);
        return $this->db->insert_id();
    }

    public function generate_rfq_number()
    {
        $format = $this->get_setting('rfq_number_format') ?: '{YY}-{####}';
        $year   = date('y');
        $count  = $this->db->like('rfq_number', $year . '-')
            ->count_all_results(db_prefix() . 'pr_rfq');
        $seq    = str_pad($count + 1, 4, '0', STR_PAD_LEFT);
        return str_replace(['{YY}', '{####}'], [$year, $seq], $format);
    }

    public function get_rfq($rfq_id)
    {
        return $this->db->where('id', $rfq_id)->get(db_prefix() . 'pr_rfq')->row();
    }

    public function get_rfqs_for_pr($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)->get(db_prefix() . 'pr_rfq')->result();
    }

    public function add_rfq_item($data)
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert(db_prefix() . 'pr_rfq_items', $data);
        return $this->db->insert_id();
    }

    public function get_rfq_items($rfq_id)
    {
        return $this->db->where('rfq_id', $rfq_id)
            ->order_by('item_sequence', 'ASC')
            ->get(db_prefix() . 'pr_rfq_items')
            ->result();
    }

    // ─── DIGITAL SIGNATURE & DUKI ────────────────────────────────────────────────

    /**
     * Generate a DUKI code for a signing event. Must be called atomically with step advance.
     * Returns duki_code string on success, throws exception on failure (caller must catch and abort).
     */
    public function generate_duki($pr_id, $document_type, $document_instance_id, $signatory_user_id)
    {
        $app_secret = config_item('encryption_key') ?: 'raiden_erp_secret';
        $timestamp  = microtime(true);
        $raw        = $pr_id . $document_type . $signatory_user_id . $timestamp . $app_secret;
        $duki_code  = strtoupper(hash('sha256', $raw));

        $position = $this->get_setting('duki_position') ?: 'below';

        $this->db->insert(db_prefix() . 'pr_document_duki', [
            'pr_id'                => $pr_id,
            'document_type'        => $document_type,
            'document_instance_id' => $document_instance_id,
            'duki_code'            => $duki_code,
            'generated_at'         => date('Y-m-d H:i:s'),
            'signatory_user_id'    => $signatory_user_id,
            'signature_position'   => $position,
            'is_verified'          => 1,
        ]);

        return $duki_code;
    }

    public function get_duki($duki_code)
    {
        return $this->db->where('duki_code', $duki_code)
            ->get(db_prefix() . 'pr_document_duki')
            ->row();
    }

    public function get_active_signature($user_id)
    {
        return $this->db->where('user_id', $user_id)
            ->where('is_active', 1)
            ->where('deleted_at IS NULL')
            ->get(db_prefix() . 'pr_user_signatures')
            ->row();
    }

    // ─── PRINT ACCESS ────────────────────────────────────────────────────────────

    public function can_print_document($document_type, $user_id, $user_role)
    {
        // Check if document type is printable at all
        $config = $this->db->where('document_type', $document_type)
            ->get(db_prefix() . 'pr_document_type_config')
            ->row();

        if (!$config || !$config->is_printable) {
            return false;
        }

        // Check print_access: match by role_code OR user_id
        $count = $this->db->where('document_type', $document_type)
            ->group_start()
                ->where('role_code', $user_role)
                ->or_where('user_id', $user_id)
            ->group_end()
            ->count_all_results(db_prefix() . 'pr_print_access');

        return $count > 0;
    }

    // ─── ROLE CAPABILITIES ───────────────────────────────────────────────────────

    /**
     * Get merged capabilities for a user based on their PR role (built-in + custom union).
     */
    public function get_capabilities($role_code, $step_code = null)
    {
        $role = $this->db->where('role_code', $role_code)
            ->get(db_prefix() . 'pr_roles')
            ->row();

        if (!$role) {
            return null;
        }

        $this->db->where('role_id', $role->id);
        $this->db->group_start();
            $this->db->where('step_code', $step_code);
            $this->db->or_where('step_code IS NULL');
        $this->db->group_end();

        $rows = $this->db->get(db_prefix() . 'pr_role_capabilities')->result();

        // Union: most-permissive wins across matching rows
        $caps = [
            'can_view'    => 0, 'can_upload' => 0, 'can_print'   => 0,
            'can_sign'    => 0, 'can_advance' => 0, 'can_return'  => 0,
            'can_comment' => 0,
        ];

        foreach ($rows as $row) {
            foreach ($caps as $key => $val) {
                if ((int)$row->$key === 1) {
                    $caps[$key] = 1;
                }
            }
        }

        return $caps;
    }

    // ─── SETTINGS ────────────────────────────────────────────────────────────────

    public function get_setting($key)
    {
        $row = $this->db->where('setting_key', $key)
            ->get(db_prefix() . 'pr_settings')
            ->row();
        return $row ? $row->setting_value : null;
    }

    public function save_setting($key, $value, $changed_by)
    {
        $old = $this->get_setting($key);

        $this->db->where('setting_key', $key)
            ->update(db_prefix() . 'pr_settings', [
                'setting_value' => $value,
                'updated_by'    => $changed_by,
                'updated_at'    => date('Y-m-d H:i:s'),
            ]);

        // Audit the change
        $this->db->insert(db_prefix() . 'pr_settings_audit', [
            'setting_key' => $key,
            'old_value'   => $old,
            'new_value'   => $value,
            'changed_by'  => $changed_by,
            'created_at'  => date('Y-m-d H:i:s'),
        ]);
    }

    // ─── NOTIFICATIONS ───────────────────────────────────────────────────────────

    public function notify_step_actors($pr_id, $step, $extra_message = '')
    {
        $pr      = $this->get_pr($pr_id);
        $user_ids = json_decode($step->assigned_user_ids ?: '[]', true);

        foreach ($user_ids as $uid) {
            add_notification([
                'description'       => 'lang:pr_step_assigned',
                'touserid'          => $uid,
                'link'              => 'purchase/pr/view/' . $pr_id,
                'additional_data'   => json_encode([
                    $step->step_label,
                    $pr->pr_number ?: 'Draft',
                ]),
            ]);
        }
    }

    // ─── PO SIGNING RULES ────────────────────────────────────────────────────────

    public function get_po_signing_role($total_abc)
    {
        $rule = $this->db->where('is_active', 1)
            ->group_start()
                ->where('abc_min IS NULL')
                ->or_where('abc_min <=', $total_abc)
            ->group_end()
            ->group_start()
                ->where('abc_max IS NULL')
                ->or_where('abc_max >=', $total_abc)
            ->group_end()
            ->order_by('sort_order', 'ASC')
            ->limit(1)
            ->get(db_prefix() . 'pr_po_signing_rules')
            ->row();

        return $rule ? $rule->role_code : null;
    }

    // ─── DV SIGNATORY RULES ──────────────────────────────────────────────────────

    public function get_dv_signatory($slot, $total_abc, $signatory1_role = null)
    {
        $rows = $this->db->where('signatory_slot', $slot)
            ->where('is_active', 1)
            ->group_start()
                ->where('abc_min IS NULL')
                ->or_where('abc_min <=', $total_abc)
            ->group_end()
            ->group_start()
                ->where('abc_max IS NULL')
                ->or_where('abc_max >=', $total_abc)
            ->group_end()
            ->order_by('id', 'ASC')
            ->get(db_prefix() . 'pr_dv_signatory_rules')
            ->result();

        if ($slot == 3 && (float)$total_abc < 50000 && $signatory1_role === 'ROLE_ADMIN_SERVICES') {
            // Special case: escalate to VP of Program
            return 'ROLE_VP_ADMIN';
        }

        return isset($rows[0]) ? $rows[0]->role_code : null;
    }

    // ─── PPMP QUANTITY VALIDATION ────────────────────────────────────────────────

    /**
     * Validate that the requested quantity does not exceed remaining PPMP quantity.
     * Returns ['valid' => bool, 'ppmp_qty' => n, 'consumed' => n, 'remaining' => n, 'consuming_prs' => []]
     */
    public function validate_ppmp_quantity($ppmp_line_item_id, $qty_requested)
    {
        // Read PPMP line item total quantity
        // The PPMP module table is read-only; never modified here.
        $ppmp_item = $this->db->where('id', $ppmp_line_item_id)
            ->get(db_prefix() . 'ppmp_line_items')
            ->row();

        $ppmp_qty = $ppmp_item ? (float)$ppmp_item->quantity : 0;

        // Sum qty_requested across all non-deleted PRs for the same line item
        $existing = $this->db->select('id, pr_number, qty_requested')
            ->where('ppmp_line_item_id', $ppmp_line_item_id)
            ->where('deleted_at IS NULL')
            ->get(db_prefix() . 'pr_requests')
            ->result();

        $consumed = 0;
        foreach ($existing as $row) {
            $consumed += (float)($row->qty_requested ?? 0);
        }

        $remaining = $ppmp_qty - $consumed;

        if ($qty_requested > $remaining) {
            return [
                'valid'         => false,
                'ppmp_qty'      => $ppmp_qty,
                'consumed'      => $consumed,
                'remaining'     => $remaining,
                'consuming_prs' => $existing,
            ];
        }

        return [
            'valid'         => true,
            'ppmp_qty'      => $ppmp_qty,
            'consumed'      => $consumed,
            'remaining'     => $remaining,
            'consuming_prs' => $existing,
        ];
    }

    /**
     * Return available PPMP line items (with remaining qty > 0).
     * Reads from the PPMP module — never modifies it.
     */
    public function get_available_ppmp_items()
    {
        // Only read tblppmp_line_items; join to sum consumed qty from tblpr_requests
        $sql = 'SELECT pli.*,
                    COALESCE(SUM(pr.qty_requested), 0) AS qty_consumed,
                    (pli.quantity - COALESCE(SUM(pr.qty_requested), 0)) AS qty_remaining
                FROM ' . db_prefix() . 'ppmp_line_items pli
                LEFT JOIN ' . db_prefix() . 'pr_requests pr
                    ON pr.ppmp_line_item_id = pli.id AND pr.deleted_at IS NULL
                GROUP BY pli.id
                HAVING qty_remaining > 0
                ORDER BY pli.id DESC';

        return $this->db->query($sql)->result();
    }
}
