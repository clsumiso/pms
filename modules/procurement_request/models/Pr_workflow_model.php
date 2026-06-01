<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_workflow_model extends CI_Model
{
    protected $facade;
    protected $runtime_pr_workflow_routes_cache = [];
    protected $runtime_pr_workflow_steps_cache = [];
    protected $runtime_pr_current_workflow_step_cache = [];
    protected $runtime_pr_ensure_steps_cache = [];

    protected function is_twg_limited_staff($staff_id, array $active_role_types = [])
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        if (!empty(array_intersect($active_role_types, ['twg']))) {
            return true;
        }

        $hierarchy_table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($hierarchy_table)) {
            return false;
        }

        $row = $this->db->select('hierarchy_role_code')
            ->from($hierarchy_table)
            ->where('staff_id', $staff_id)
            ->where('is_active', 1)
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        return !empty($row) && trim((string) ($row->hierarchy_role_code ?? '')) === 'twg';
    }

    /**
     * Attaches the compatibility facade so workflow logic can reuse remaining cross-domain helpers.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Clears per-PR workflow caches after a step or assignment mutation.
     */
    public function clear_runtime_cache($pr_id)
    {
        $pr_id = (int) $pr_id;
        unset($this->runtime_pr_workflow_routes_cache[$pr_id]);
        unset($this->runtime_pr_workflow_steps_cache[$pr_id]);
        unset($this->runtime_pr_current_workflow_step_cache[$pr_id]);

        foreach (array_keys($this->runtime_pr_ensure_steps_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_pr_ensure_steps_cache[$cache_key]);
            }
        }
    }

    /**
     * Submits a draft PR into the workflow and activates the next assigned approval step.
     */
    public function submit_request($pr_id, $staff_id, $on_behalf_of_staff_id = 0, $delegation_request_id = 0)
    {
        $pr = $this->facade->get_request($pr_id);
        if (!$pr || $pr->current_stage != PR_STAGE_DRAFT) {
            return false;
        }

        $this->ensure_pr_workflow_steps($pr_id, $pr->procurement_type ?: 'svp', true);

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', [
            'current_stage' => PR_STAGE_DEPT_HEAD,
            'overall_status' => PR_STATUS_PENDING,
            'is_submitted' => 1,
            'submitted_at' => $now,
            'submitted_by_staff_id' => (int) $staff_id,
            'submitted_on_behalf_of_staff_id' => !empty($on_behalf_of_staff_id) ? (int) $on_behalf_of_staff_id : (int) $staff_id,
            'delegation_request_id' => !empty($delegation_request_id) ? (int) $delegation_request_id : null,
            'updated_at' => $now,
        ]);

        $comment = (int) $staff_id !== (int) ($on_behalf_of_staff_id ?: $staff_id)
            ? 'Purchase Request submitted on behalf of ' . get_staff_full_name((int) $on_behalf_of_staff_id) . ' for Dept Head review.'
            : 'Purchase Request submitted for Dept Head review.';
        $this->log_approval(
            $pr_id,
            PR_STAGE_DRAFT,
            !empty($on_behalf_of_staff_id) ? (int) $on_behalf_of_staff_id : (int) $staff_id,
            'submitted',
            null,
            $comment,
            (int) $staff_id,
            !empty($on_behalf_of_staff_id) ? (int) $on_behalf_of_staff_id : (int) $staff_id,
            (int) $delegation_request_id
        );
        $this->mark_step_as_completed($pr_id, 'pr_draft', $staff_id, 'submitted', 'Purchase Request submitted for Department Head review.');
        $this->activate_next_pending_step($pr_id, 'assigned', (int) $staff_id);
        $this->sync_request_stage_from_workflow($pr_id);

        return true;
    }

    /**
     * Processes approve, return, or reject actions against the current workflow step.
     */
    public function process_action($pr_id, $data)
    {
        $pr = $this->facade->get_request($pr_id);
        $action = $data['action'];
        $now = date('Y-m-d H:i:s');

        if (!$pr) {
            return false;
        }

        $this->ensure_pr_workflow_steps($pr_id, $pr->procurement_type ?: 'svp', true);
        $current_step = $this->get_current_workflow_step($pr_id);
        if (!$current_step) {
            return false;
        }

        if ($action === 'approved' && $current_step->step_code === 'vp_admin_or_admin') {
            $step21_state = $this->facade->get_step21_validation_state($pr_id);
            if (empty($step21_state['is_complete'])) {
                return false;
            }
        }

        if ($action === 'approved') {
            $action_label = $current_step->step_code === 'vp_admin_or_admin' ? 'acknowledged' : 'approved';
            $remarks = isset($data['comment']) ? $data['comment'] : '';
            if ($current_step->step_code === 'vp_admin_or_admin' && trim((string) $remarks) === '') {
                $remarks = 'Internal VP/OUP acknowledgment recorded.';
            }

            $is_legacy_stage = in_array((string) $current_step->step_code, ['pr_draft', 'dept_head_review', 'bac_review'], true);
            $next = $is_legacy_stage ? $this->get_next_stage($pr->current_stage) : $pr->current_stage;
            $update = [
                'current_stage' => $next,
                'overall_status' => ($is_legacy_stage && $next === PR_STAGE_COMPLETED) ? PR_STATUS_APPROVED : PR_STATUS_PENDING,
                'updated_at' => $now,
            ];

            if ($is_legacy_stage && $pr->current_stage === PR_STAGE_DEPT_HEAD) {
                $update['dept_head_signed_at'] = $now;
            }
            if ($is_legacy_stage && $pr->current_stage === PR_STAGE_BAC_REVIEW) {
                $update['bac_reviewed_at'] = $now;
            }
            if ($is_legacy_stage && $next === PR_STAGE_COMPLETED) {
                $update['completed_at'] = $now;
            }

            $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', $update);
            $this->mark_step_as_completed($pr_id, $current_step->step_code, (int) $data['staff_id'], $action_label, $remarks);
            $this->activate_next_pending_step($pr_id, 'assigned', (int) $data['staff_id']);
        } elseif ($action === 'returned') {
            $return_to = (int) $data['return_to_stage'];
            $comment = trim((string) ($data['comment'] ?? ''));
            if (mb_strlen($comment) < 10) {
                return false;
            }

            $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', [
                'current_stage' => $return_to,
                'overall_status' => PR_STATUS_RETURNED,
                'updated_at' => $now,
            ]);
            $this->return_workflow_step($pr_id, $current_step, (int) $data['staff_id'], $comment);
        } elseif ($action === 'rejected') {
            $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', [
                'overall_status' => PR_STATUS_REJECTED,
                'updated_at' => $now,
            ]);
            $this->mark_workflow_step_status((int) $current_step->id, 'rejected', (int) $data['staff_id'], isset($data['comment']) ? $data['comment'] : '');
        }

        $this->log_approval(
            $pr_id,
            $pr->current_stage,
            $data['staff_id'],
            ($action === 'approved' && $current_step->step_code === 'vp_admin_or_admin') ? 'acknowledged' : $action,
            isset($data['return_to_stage']) ? $data['return_to_stage'] : null,
            isset($remarks) ? $remarks : (isset($data['comment']) ? $data['comment'] : '')
        );
        $this->sync_request_stage_from_workflow($pr_id);

        return true;
    }

    /**
     * Assigns a PR number after BAC review and advances the record into post-review workflow.
     */
    public function assign_pr_number($pr_id, $pr_number, $staff_id)
    {
        $pr = $this->facade->get_request($pr_id);
        if (!$pr || (int) $pr->current_stage !== (int) PR_STAGE_BAC_REVIEW) {
            return false;
        }

        $this->ensure_pr_workflow_steps($pr_id, $pr->procurement_type ?: 'svp', true);

        if (!empty($pr_number)) {
            $this->db->where('pr_number', $pr_number);
            $this->db->where('id !=', $pr_id);
            if ($this->db->count_all_results(db_prefix() . 'pr_requests') > 0) {
                return false;
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', [
            'pr_number' => $pr_number,
            'pr_date' => date('Y-m-d'),
            'current_stage' => PR_STAGE_COMPLETED,
            'overall_status' => PR_STATUS_PENDING,
            'bac_reviewed_at' => $now,
            'completed_at' => null,
            'updated_at' => $now,
        ]);

        $this->db->where('ppmp_id', $pr->ppmp_id)
            ->update(db_prefix() . 'procurement_purchase_requests', [
                'pr_number' => $pr_number,
                'status' => 'approved',
            ]);

        $this->log_approval($pr_id, PR_STAGE_BAC_REVIEW, $staff_id, 'approved', null, 'PR Number assigned: ' . $pr_number);
        $this->mark_step_as_completed($pr_id, 'bac_review', $staff_id, 'approved', 'PR Number assigned: ' . $pr_number);
        $this->activate_next_pending_step($pr_id);
        $this->facade->add_activity_log($pr_id, null, $staff_id, $this->facade->get_primary_pr_role_code($staff_id), 'system', 'PR Number assigned: ' . $pr_number);
        $this->sync_request_stage_from_workflow($pr_id);

        return true;
    }

    /**
     * Resolves the next legacy approval stage in the original linear PR flow.
     */
    public function get_next_stage($current)
    {
        $flow = [
            PR_STAGE_DRAFT => PR_STAGE_DEPT_HEAD,
            PR_STAGE_DEPT_HEAD => PR_STAGE_BAC_REVIEW,
            PR_STAGE_BAC_REVIEW => PR_STAGE_COMPLETED,
        ];

        return isset($flow[$current]) ? $flow[$current] : $current;
    }

    /**
     * Writes an approval trail record for PR approval, return, and rejection actions.
     */
    public function log_approval($pr_id, $stage, $staff_id, $action, $return_to = null, $comment = '', $acted_by_staff_id = 0, $on_behalf_of_staff_id = 0, $delegation_request_id = 0)
    {
        $this->db->insert(db_prefix() . 'pr_approvals', [
            'pr_id' => $pr_id,
            'stage' => $stage,
            'staff_id' => $staff_id,
            'acted_by_staff_id' => $acted_by_staff_id ?: $staff_id,
            'on_behalf_of_staff_id' => $on_behalf_of_staff_id ?: $staff_id,
            'delegation_request_id' => $delegation_request_id ?: null,
            'action' => $action,
            'return_to_stage' => $return_to,
            'comment' => $comment,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Returns the chronological approval trail with staff display metadata.
     */
    public function get_approval_history($pr_id)
    {
        $this->db->select([
            'a.*',
            'CONCAT(s.firstname," ",s.lastname) AS staff_name',
            'CONCAT(actor.firstname," ",actor.lastname) AS acted_by_name',
            'CONCAT(ob.firstname," ",ob.lastname) AS on_behalf_of_name',
            $this->get_staff_position_select('s'),
        ]);
        $this->db->from(db_prefix() . 'pr_approvals a');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'left');
        $this->db->join(db_prefix() . 'staff actor', 'actor.staffid = a.acted_by_staff_id', 'left');
        $this->db->join(db_prefix() . 'staff ob', 'ob.staffid = a.on_behalf_of_staff_id', 'left');
        $this->db->where('a.pr_id', $pr_id);
        $this->db->order_by('a.created_at', 'ASC');

        return $this->db->get()->result_object();
    }

    /**
     * Checks whether the staff member can act on the PR's current workflow step.
     */
    public function can_act_on_pr($pr, $staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $this->ensure_pr_workflow_steps((int) $pr->id, $pr->procurement_type ?: 'svp', true);
        $current_step = $this->get_current_workflow_step((int) $pr->id);
        if ($current_step) {
            if ($this->is_staff_assigned_to_workflow_step((int) $current_step->id, (int) $staff_id)) {
                return true;
            }

            return $this->facade->is_bac_sec_admin($staff_id);
        }

        switch ((int) $pr->current_stage) {
            case PR_STAGE_DRAFT:
                return (int) $pr->staff_id === (int) $staff_id
                    || !empty($this->facade->get_active_end_user_delegation_for_pair((int) $staff_id, (int) ($pr->staff_id ?? 0)));
            case PR_STAGE_DEPT_HEAD:
                return $this->facade->has_role_for_department($staff_id, 'dept_head', (int) $pr->department_id);
            case PR_STAGE_BAC_REVIEW:
                return $this->facade->has_role_for_department($staff_id, 'bac_secretariat');
        }

        return false;
    }

    /**
     * Determines whether a staff member can access the RFQ workspace through assigned workflow stages.
     */
    public function can_staff_access_rfq_workspace($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (!$pr || $staff_id <= 0) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        $this->ensure_pr_workflow_steps((int) $pr->id, $pr->procurement_type ?: 'svp', true);
        $allowed_step_codes = ['rfq_creation', 'philgeps_posting', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening'];
        $has_rfq_history = !empty($this->facade->get_rfq_by_pr((int) $pr->id))
            || (int) ($pr->current_stage ?? 0) >= (int) PR_STAGE_RFQ_PREP;

        // Keep future RFQ assignees from seeing workspace links before the workflow has actually
        // entered the RFQ stage family. Once the PR reaches RFQ prep or has RFQ history, normal
        // assignment-based access can continue.
        if (!$has_rfq_history) {
            return false;
        }

        // BAC users need direct RFQ workspace visibility once an RFQ already exists or the PR
        // has entered the RFQ stage family, even when they are not the currently assigned RFQ
        // handler for a specific step.
        if ($this->facade->is_bac_sec_admin($staff_id)) {
            return true;
        }

        if ($this->facade->staff_has_explicit_rfq_workspace_access($staff_id)) {
            return true;
        }

        foreach ($this->get_pr_workflow_steps((int) $pr->id) as $step) {
            if (!in_array((string) ($step->step_code ?? ''), $allowed_step_codes, true)) {
                continue;
            }

            if ($this->is_staff_assigned_to_workflow_step((int) $step->id, $staff_id)) {
                return true;
            }
        }

        foreach ($this->facade->get_workflow_routes((int) $pr->id) as $route) {
            if (!in_array((string) ($route->stage_code ?? ''), $allowed_step_codes, true)) {
                continue;
            }

            $assigned_ids = array_map('intval', (array) ($route->assigned_staff_ids ?? []));
            if (in_array($staff_id, $assigned_ids, true)) {
                return true;
            }
        }

        // Allow procurement-office RFQ handlers to reopen historical RFQ workspaces
        // in read-only mode after the PR has already moved downstream.
        if ($has_rfq_history && $this->is_staff_procurement_rfq_team_member($staff_id)) {
            return true;
        }

        return false;
    }

    protected function is_staff_procurement_rfq_team_member($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return false;
        }

        if ($this->facade->has_role($staff_id, 'procurement_buyer') || $this->facade->has_role($staff_id, 'chief_procurement')) {
            return true;
        }

        $staff_ids = array_map('intval', (array) $this->facade->find_hierarchy_staff_ids_by_role_codes(
            ['buyers_clerk', 'buyer', 'staff', 'focal_person', 'office_head'],
            [
                'office_key' => 'procurement_office',
                'capability' => 'can_process_pr',
            ]
        ));

        return in_array($staff_id, $staff_ids, true);
    }

    /**
     * Determines whether a staff member can view the PR through ownership, permission, or workflow assignment.
     */
    public function can_view_pr($pr, $staff_id)
    {
        if (is_admin() || has_permission('procurement_request', '', 'view') || $this->facade->is_bac_sec_admin($staff_id)) {
            return true;
        }

        if ($this->is_staff_procurement_rfq_team_member($staff_id)) {
            return true;
        }

        $role_rows = $this->facade->get_staff_roles((int) $staff_id);
        $active_role_types = array_values(array_unique(array_filter(array_map(function ($row) {
            return trim((string) ($row->role_type ?? ''));
        }, (array) $role_rows))));
        $twg_role_types = ['twg'];
        $broad_role_types = array_diff($active_role_types, $twg_role_types);
        $is_twg_limited_user = $this->is_twg_limited_staff((int) $staff_id, $active_role_types);

        if (!$is_twg_limited_user || !empty($broad_role_types)) {
            $scope_staff_ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->facade->get_request_visibility_scope_staff_ids((int) $staff_id)))));
            if (!empty($scope_staff_ids) && in_array((int) ($pr->staff_id ?? 0), $scope_staff_ids, true)) {
                return true;
            }
        }

        $this->ensure_pr_workflow_steps((int) $pr->id, $pr->procurement_type ?: 'svp', true);

        return (int) $pr->staff_id === (int) $staff_id
            || !empty($this->facade->get_active_end_user_delegation_for_pair((int) $staff_id, (int) ($pr->staff_id ?? 0)))
            || $this->is_staff_assigned_to_pr_workflow((int) $pr->id, (int) $staff_id);
    }

    /**
     * Returns PR rows currently awaiting action from the given staff member.
     */
    public function get_pending_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        $assignment_table = db_prefix() . 'pr_workflow_step_assignments';
        $step_table = db_prefix() . 'pr_workflow_steps';
        if (!$this->db->table_exists($assignment_table) || !$this->db->table_exists($step_table)) {
            return [];
        }

        $scope_staff_ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->facade->get_request_visibility_scope_staff_ids($staff_id)))));
        if (empty($scope_staff_ids)) {
            $scope_staff_ids = [$staff_id];
        }

        $ids = $this->db->select('s.pr_id, MAX(pr.created_at) AS latest_created_at', false)
            ->from($assignment_table . ' a')
            ->join($step_table . ' s', 's.id = a.workflow_step_id', 'inner')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = s.pr_id', 'inner')
            ->where_in('a.staff_id', $scope_staff_ids)
            ->where('s.status', 'current')
            ->where('pr.overall_status !=', PR_STATUS_REJECTED)
            ->group_by('s.pr_id')
            ->order_by('latest_created_at', 'DESC')
            ->get()
            ->result_array();

        $pr_ids = array_values(array_unique(array_map(function ($row) {
            return (int) ($row['pr_id'] ?? 0);
        }, $ids)));

        if (empty($pr_ids)) {
            $route_table = db_prefix() . 'pr_workflow_routes';
            $route_staff_table = db_prefix() . 'pr_workflow_route_staff';
            if ($this->db->table_exists($route_table) && $this->db->table_exists($route_staff_table)) {
                // Route assignment fallback keeps downstream procurement-office users visible even
                // when a PR's route assignments have been resolved before step-level assignment rows.
                $route_rows = $this->db->distinct()
                    ->select('r.pr_id', false)
                    ->from($route_staff_table . ' rs')
                    ->join($route_table . ' r', 'r.id = rs.route_id', 'inner')
                    ->where_in('rs.staff_id', $scope_staff_ids)
                    ->where_in('r.status', ['current', 'pending'])
                    ->get()
                    ->result_array();

                $pr_ids = array_values(array_unique(array_map(function ($row) {
                    return (int) ($row['pr_id'] ?? 0);
                }, $route_rows)));
            }
        }

        if (empty($pr_ids)) {
            $delegator_ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->facade->get_end_user_delegator_ids_for_delegate($staff_id)))));
            if (!empty($delegator_ids)) {
                $delegated_rows = $this->db->select('id')
                    ->from(db_prefix() . 'pr_requests')
                    ->where_in('staff_id', $delegator_ids)
                    ->where('current_stage', PR_STAGE_DRAFT)
                    ->where('overall_status !=', PR_STATUS_REJECTED)
                    ->get()
                    ->result_array();

                $pr_ids = array_values(array_unique(array_map(function ($row) {
                    return (int) ($row['id'] ?? 0);
                }, $delegated_rows)));
            }
        }

        if (empty($pr_ids)) {
            return [];
        }

        return $this->facade->get_requests(['ids' => $pr_ids]);
    }

    /**
     * Returns PR ids visible to the staff member through ownership or workflow assignment.
     */
    public function get_visible_request_ids_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        if (is_admin() || $this->facade->is_bac_sec_admin($staff_id)) {
            $all_rows = $this->db->select('id')
                ->from(db_prefix() . 'pr_requests')
                ->get()
                ->result_array();

            $all_ids = array_values(array_unique(array_filter(array_map(function ($row) {
                return (int) ($row['id'] ?? 0);
            }, $all_rows))));
            rsort($all_ids);

            return $all_ids;
        }

        $ids = [];
        $own_rows = $this->db->select('id')
            ->from(db_prefix() . 'pr_requests')
            ->where('staff_id', $staff_id)
            ->get()
            ->result_array();
        foreach ($own_rows as $row) {
            $ids[] = (int) ($row['id'] ?? 0);
        }

        if ($this->is_staff_procurement_rfq_team_member($staff_id)) {
            $all_rows = $this->db->select('id')
                ->from(db_prefix() . 'pr_requests')
                ->where('overall_status !=', PR_STATUS_REJECTED)
                ->get()
                ->result_array();

            foreach ($all_rows as $row) {
                $ids[] = (int) ($row['id'] ?? 0);
            }
        }

        $role_rows = $this->facade->get_staff_roles($staff_id);
        $active_role_types = array_values(array_unique(array_filter(array_map(function ($row) {
            return trim((string) ($row->role_type ?? ''));
        }, (array) $role_rows))));
        $twg_role_types = ['twg'];
        $broad_role_types = array_diff($active_role_types, $twg_role_types);
        $is_twg_limited_user = $this->is_twg_limited_staff($staff_id, $active_role_types);

        if ($is_twg_limited_user && empty($broad_role_types)) {
            foreach ($this->facade->get_twg_review_requests_for_staff($staff_id) as $twg_request_row) {
                $ids[] = (int) ($twg_request_row->pr_id ?? 0);
            }

            $ids = array_values(array_unique(array_filter($ids)));
            rsort($ids);

            return $ids;
        }

        $assignment_table = db_prefix() . 'pr_workflow_step_assignments';
        $step_table = db_prefix() . 'pr_workflow_steps';
        if ($this->db->table_exists($assignment_table) && $this->db->table_exists($step_table)) {
            $assigned_rows = $this->db->distinct()
                ->select('s.pr_id', false)
                ->from($assignment_table . ' a')
                ->join($step_table . ' s', 's.id = a.workflow_step_id', 'inner')
                ->where('a.staff_id', $staff_id)
                ->get()
                ->result_array();

            foreach ($assigned_rows as $row) {
                $ids[] = (int) ($row['pr_id'] ?? 0);
            }
        }

        $route_table = db_prefix() . 'pr_workflow_routes';
        $route_staff_table = db_prefix() . 'pr_workflow_route_staff';
        if ($this->db->table_exists($route_table) && $this->db->table_exists($route_staff_table)) {
            // Route assignment fallback keeps RFQ / procurement-office PRs visible even when
            // the route has been resolved but step-level assignment records lag behind.
            $route_rows = $this->db->distinct()
                ->select('r.pr_id', false)
                ->from($route_staff_table . ' rs')
                ->join($route_table . ' r', 'r.id = rs.route_id', 'inner')
                ->where('rs.staff_id', $staff_id)
                ->get()
                ->result_array();

            foreach ($route_rows as $row) {
                $ids[] = (int) ($row['pr_id'] ?? 0);
            }
        }

        $ids = array_values(array_unique(array_filter($ids)));
        rsort($ids);

        return $ids;
    }

    /**
     * Loads workflow preset stage rows grouped by stage code for admin preset editing screens.
     */
    public function get_workflow_preset_items($preset_id)
    {
        $rows = $this->db->select('i.*, CONCAT(s.firstname, " ", s.lastname) AS staff_name, CONCAT(ts.firstname, " ", ts.lastname) AS target_staff_name, p.program_name AS target_program_name, o.office_name AS target_office_name, hr.role_label AS target_hierarchy_role_label', false)
            ->from(db_prefix() . 'pr_workflow_preset_stage_assignments i')
            ->join(db_prefix() . 'staff s', 's.staffid = i.assigned_staff_id', 'left')
            ->join(db_prefix() . 'staff ts', 'ts.staffid = i.target_staff_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = i.target_program_id', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = i.target_office_id', 'left')
            ->join(db_prefix() . 'pr_hierarchy_roles hr', 'hr.role_code = i.target_hierarchy_role_code', 'left')
            ->where('i.preset_id', (int) $preset_id)
            ->order_by('i.sort_order', 'ASC')
            ->get()
            ->result_object();

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row->stage_code][] = $row;
        }

        return $grouped;
    }

    /**
     * Creates or updates a workflow preset together with its stage-target assignments and manual overrides.
     */
    public function save_workflow_preset(array $preset, array $stage_assignments, $preset_id = null)
    {
        $payload = [
            'method_code' => trim((string) ($preset['method_code'] ?? 'svp')),
            'preset_code' => trim((string) ($preset['preset_code'] ?? '')),
            'preset_name' => trim((string) ($preset['preset_name'] ?? '')),
            'description' => trim((string) ($preset['description'] ?? '')),
            'is_default' => !empty($preset['is_default']) ? 1 : 0,
            'is_active' => !empty($preset['is_active']) ? 1 : 0,
        ];

        if ($payload['preset_code'] === '') {
            $payload['preset_code'] = url_title($payload['method_code'] . '_' . $payload['preset_name'], '_', true);
        }

        if ($preset_id) {
            $this->db->where('id', (int) $preset_id)->update(db_prefix() . 'pr_workflow_presets', $payload);
        } else {
            $this->db->insert(db_prefix() . 'pr_workflow_presets', $payload);
            $preset_id = (int) $this->db->insert_id();
        }

        if (!$preset_id) {
            return false;
        }

        if (!empty($payload['is_default'])) {
            $this->db->where('method_code', $payload['method_code'])
                ->where('id !=', (int) $preset_id)
                ->update(db_prefix() . 'pr_workflow_presets', ['is_default' => 0]);
        }

        $items_table = db_prefix() . 'pr_workflow_preset_stage_assignments';
        $this->db->where('preset_id', (int) $preset_id)->delete($items_table);

        $sort_order = 10;
        foreach ($stage_assignments as $stage_code => $stage_data) {
            $staff_ids = array_values(array_unique(array_filter(array_map('intval', (array) ($stage_data['staff_ids'] ?? [])))));
            $default_status = trim((string) ($stage_data['default_status'] ?? 'pending'));
            $remarks = trim((string) ($stage_data['remarks'] ?? ''));
            $assigned_vendor_id = !empty($stage_data['assigned_vendor_id']) ? (int) $stage_data['assigned_vendor_id'] : null;
            $target_config = $this->extract_stage_target_config((array) $stage_data);

            $base_payload = [
                'preset_id' => (int) $preset_id,
                'stage_code' => $stage_code,
                'assigned_vendor_id' => $assigned_vendor_id,
                'default_status' => $default_status,
                'remarks' => $remarks,
                'sort_order' => $sort_order,
                'target_program_id' => $target_config['target_program_id'],
                'target_office_id' => $target_config['target_office_id'],
                'target_hierarchy_role_code' => $target_config['target_hierarchy_role_code'] !== '' ? $target_config['target_hierarchy_role_code'] : null,
                'target_capability' => $target_config['target_capability'] !== '' ? $target_config['target_capability'] : null,
                'resolution_mode' => $target_config['resolution_mode'],
            ];

            $this->db->insert($items_table, $base_payload);
            $sort_order += 10;

            foreach ($staff_ids as $staff_id) {
                $override_payload = $base_payload;
                $override_payload['sort_order'] = $sort_order;
                $override_payload['assigned_staff_id'] = $staff_id;
                $override_payload['target_staff_id'] = $staff_id;
                $override_payload['resolution_mode'] = 'manual_override';
                $this->db->insert($items_table, $override_payload);
                $sort_order += 10;
            }
        }

        return $preset_id;
    }

    /**
     * Deletes a workflow preset together with its stage-assignment rows.
     */
    public function delete_workflow_preset($preset_id)
    {
        $preset_id = (int) $preset_id;
        if ($preset_id <= 0) {
            return false;
        }

        $this->db->where('preset_id', $preset_id)
            ->delete(db_prefix() . 'pr_workflow_preset_stage_assignments');
        $this->db->where('id', $preset_id)
            ->delete(db_prefix() . 'pr_workflow_presets');

        return true;
    }

    /**
     * Loads workflow routes with assignment, actor, and gate-state metadata for a PR.
     */
    public function get_workflow_routes($pr_id)
    {
        $pr_id = (int) $pr_id;
        if (isset($this->runtime_pr_workflow_routes_cache[$pr_id])) {
            return $this->runtime_pr_workflow_routes_cache[$pr_id];
        }

        $routes = $this->db->select('r.*, CONCAT(s.firstname, " ", s.lastname) AS assigned_staff_name, ' . $this->facade->workflow_bridge_get_vendor_name_column('v') . ' AS assigned_vendor_name, CONCAT(a.firstname, " ", a.lastname) AS acted_by_name, p.program_name AS target_program_name, o.office_name AS target_office_name, hr.role_label AS target_hierarchy_role_label, CONCAT(ts.firstname, " ", ts.lastname) AS target_staff_name', false)
            ->from(db_prefix() . 'pr_workflow_routes r')
            ->join(db_prefix() . 'staff s', 's.staffid = r.assigned_staff_id', 'left')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = r.assigned_vendor_id', 'left')
            ->join(db_prefix() . 'staff a', 'a.staffid = r.acted_by', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = r.target_program_id', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = r.target_office_id', 'left')
            ->join(db_prefix() . 'pr_hierarchy_roles hr', 'hr.role_code = r.target_hierarchy_role_code', 'left')
            ->join(db_prefix() . 'staff ts', 'ts.staffid = r.target_staff_id', 'left')
            ->where('r.pr_id', $pr_id)
            ->order_by('r.stage_order', 'ASC')
            ->get()
            ->result_object();

        $route_ids = array_map(function ($route) {
            return (int) $route->id;
        }, $routes);
        $assigned_map = $this->facade->workflow_bridge_get_workflow_route_staff_map($route_ids);

        foreach ($routes as $route) {
            $route->assigned_staff_ids = [];
            $route->assigned_staff_names = [];

            if (isset($assigned_map[(int) $route->id])) {
                foreach ($assigned_map[(int) $route->id] as $assignment) {
                    $route->assigned_staff_ids[] = (int) $assignment->staff_id;
                    $route->assigned_staff_names[] = trim($assignment->firstname . ' ' . $assignment->lastname);
                }
            } elseif (!empty($route->assigned_staff_id) && !empty($route->assigned_staff_name)) {
                $route->assigned_staff_ids[] = (int) $route->assigned_staff_id;
                $route->assigned_staff_names[] = $route->assigned_staff_name;
            }

            $route->assigned_staff_names_text = !empty($route->assigned_staff_names)
                ? implode(', ', array_unique($route->assigned_staff_names))
                : ($route->assigned_staff_name ?: '');

            $target_parts = array_filter([
                $route->target_program_name ?? '',
                $route->target_office_name ?? '',
                $route->target_hierarchy_role_label ?? '',
            ]);
            $route->target_summary = !empty($target_parts) ? implode(' / ', $target_parts) : '';
        }

        return $this->runtime_pr_workflow_routes_cache[$pr_id] = $this->facade->workflow_bridge_apply_workflow_route_gate_state($routes);
    }

    /**
     * Loads a single workflow route row by its primary key.
     */
    public function get_workflow_route($route_id)
    {
        return $this->db->where('id', (int) $route_id)
            ->get(db_prefix() . 'pr_workflow_routes')
            ->row_object();
    }

    /**
     * Returns the gated workflow route view row for a specific PR route.
     */
    public function get_workflow_route_gate_state($pr_id, $route_id)
    {
        foreach ($this->get_workflow_routes($pr_id) as $route) {
            if ((int) $route->id === (int) $route_id) {
                return $route;
            }
        }

        return null;
    }

    /**
     * Lists active workflow presets for admin setup and routing selection screens.
     */
    public function get_workflow_presets($method_code = null)
    {
        $this->db->from(db_prefix() . 'pr_workflow_presets')
            ->where('is_active', 1);

        if (!empty($method_code)) {
            $this->db->where('method_code', $method_code);
        }

        return $this->db->order_by('is_default', 'DESC')
            ->order_by('preset_name', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads a single active workflow preset definition for editing or applying routes.
     */
    public function get_workflow_preset($preset_id)
    {
        return $this->db->where('id', (int) $preset_id)
            ->where('is_active', 1)
            ->get(db_prefix() . 'pr_workflow_presets')
            ->row_object();
    }

    /**
     * Keeps route statuses aligned with the current gate-state view for the PR.
     */
    protected function normalize_workflow_route_statuses($pr_id)
    {
        $routes = $this->get_workflow_routes($pr_id);
        foreach ($routes as $route) {
            $status = (string) ($route->status ?? 'pending');

            if (!empty($route->is_terminal)) {
                continue;
            }

            if (!empty($route->is_current_route) && $status === 'pending') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'in_progress']);
                continue;
            }

            if (empty($route->is_unlocked) && $status === 'in_progress') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'pending']);
            }
        }
    }

    /**
     * Replaces the multi-staff route-assignment rows for a workflow route.
     */
    protected function save_workflow_route_staff($route_id, array $staff_ids)
    {
        $table = db_prefix() . 'pr_workflow_route_staff';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->where('route_id', (int) $route_id)->delete($table);
        foreach ($staff_ids as $staff_id) {
            $this->db->insert($table, [
                'route_id' => (int) $route_id,
                'staff_id' => (int) $staff_id,
            ]);
        }

        return true;
    }

    /**
     * Ensures the persisted workflow-route rows match the active method stage map.
     */
    public function ensure_workflow_routes($pr_id, $method_code)
    {
        $pr_id = (int) $pr_id;
        $pr = $this->facade->get_request($pr_id);
        $stages = array_map(function ($stage) use ($pr) {
            return $this->normalize_stage_for_pr($stage, $pr);
        }, $this->facade->get_method_stage_map($method_code));
        $default_preset_targets = $this->get_default_workflow_preset_stage_targets($method_code);
        $existing = $this->db->where('pr_id', $pr_id)->get(db_prefix() . 'pr_workflow_routes')->result_object();
        $existing_map = [];
        foreach ($existing as $row) {
            $existing_map[$row->stage_code] = $row;
        }

        foreach ($stages as $stage) {
            $preset_target = $default_preset_targets[$stage['stage_code']] ?? [];
            $payload = [
                'pr_id' => $pr_id,
                'method_code' => $method_code,
                'stage_code' => $stage['stage_code'],
                'stage_name' => $stage['stage_name'],
                'stage_order' => (int) $stage['stage_order'],
                'assigned_role' => $stage['assigned_role'],
                'stage_kind' => $stage['stage_kind'],
                'is_manual_status' => (int) $stage['is_manual_status'],
            ];

            $dynamic_rfq_processor_stage = $this->is_dynamic_rfq_stage_code($stage['stage_code'] ?? '');
            if ($dynamic_rfq_processor_stage) {
                $payload['target_program_id'] = null;
                $payload['target_office_id'] = null;
                $payload['target_hierarchy_role_code'] = null;
                $payload['target_capability'] = null;
                $payload['resolution_mode'] = 'auto';
                $payload['target_staff_id'] = null;
            }

            if (isset($existing_map[$stage['stage_code']])) {
                $existing_route = $existing_map[$stage['stage_code']];
                if (
                    !$dynamic_rfq_processor_stage
                    && empty($existing_route->target_program_id)
                    && array_key_exists('target_program_id', $preset_target)
                    && $preset_target['target_program_id'] !== null
                ) {
                    $payload['target_program_id'] = $preset_target['target_program_id'];
                }
                if (
                    !$dynamic_rfq_processor_stage
                    && empty($existing_route->target_office_id)
                    && array_key_exists('target_office_id', $preset_target)
                    && $preset_target['target_office_id'] !== null
                ) {
                    $payload['target_office_id'] = $preset_target['target_office_id'];
                }
                if (
                    !$dynamic_rfq_processor_stage
                    && empty($existing_route->target_hierarchy_role_code)
                    && !empty($preset_target['target_hierarchy_role_code'])
                ) {
                    $payload['target_hierarchy_role_code'] = $preset_target['target_hierarchy_role_code'];
                }
                if (
                    !$dynamic_rfq_processor_stage
                    && empty($existing_route->target_capability)
                    && !empty($preset_target['target_capability'])
                ) {
                    $payload['target_capability'] = $preset_target['target_capability'];
                }
                if (
                    !$dynamic_rfq_processor_stage
                    && (empty($existing_route->resolution_mode) || (string) $existing_route->resolution_mode === 'auto')
                    && !empty($preset_target['resolution_mode'])
                    && empty($existing_route->target_staff_id)
                ) {
                    $payload['resolution_mode'] = $preset_target['resolution_mode'];
                }
                $this->db->where('id', (int) $existing_route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', $payload);
            } else {
                $payload['status'] = 'pending';
                $payload['target_program_id'] = $preset_target['target_program_id'] ?? null;
                $payload['target_office_id'] = $preset_target['target_office_id'] ?? null;
                $payload['target_hierarchy_role_code'] = $preset_target['target_hierarchy_role_code'] ?? null;
                $payload['target_capability'] = $preset_target['target_capability'] ?? null;
                $payload['resolution_mode'] = $preset_target['resolution_mode'] ?? 'auto';
                $payload['target_staff_id'] = null;
                $this->db->insert(db_prefix() . 'pr_workflow_routes', $payload);
            }
        }

        $valid_codes = array_column($stages, 'stage_code');
        if (!empty($valid_codes)) {
            $this->db->where('pr_id', $pr_id)
                ->where_not_in('stage_code', $valid_codes)
                ->delete(db_prefix() . 'pr_workflow_routes');
        }

        $this->normalize_workflow_route_statuses($pr_id);
        if (!empty($pr)) {
            $this->facade->workflow_bridge_refresh_pending_route_assignments((int) $pr_id, $pr);
            $this->sync_workflow_steps_from_routes((int) $pr_id);
        }
        $this->facade->workflow_bridge_clear_pr_runtime_cache($pr_id);
    }

    /**
     * Updates a workflow route row together with its multi-staff assignments and audit trail.
     */
    public function update_workflow_route($route_id, array $data)
    {
        $assigned_staff_ids = isset($data['assigned_staff_ids'])
            ? array_values(array_unique(array_filter(array_map('intval', (array) $data['assigned_staff_ids']))))
            : [];
        $existing_route = $this->get_workflow_route((int) $route_id);
        $payload = [
            'assigned_staff_id' => !empty($assigned_staff_ids)
                ? (int) $assigned_staff_ids[0]
                : (!empty($data['assigned_staff_id']) ? (int) $data['assigned_staff_id'] : null),
            'assigned_vendor_id' => !empty($data['assigned_vendor_id']) ? (int) $data['assigned_vendor_id'] : null,
            'status' => trim($data['status'] ?? 'pending'),
            'remarks' => trim($data['remarks'] ?? ''),
            'acted_by' => !empty($data['acted_by']) ? (int) $data['acted_by'] : null,
            'acted_at' => !empty($data['acted_at']) ? $data['acted_at'] : null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $optional_fields = [
            'target_program_id' => !empty($data['target_program_id']) ? (int) $data['target_program_id'] : null,
            'target_office_id' => !empty($data['target_office_id']) ? (int) $data['target_office_id'] : null,
            'target_hierarchy_role_code' => trim((string) ($data['target_hierarchy_role_code'] ?? '')) ?: null,
            'target_capability' => trim((string) ($data['target_capability'] ?? '')) ?: null,
            'resolution_mode' => array_key_exists('resolution_mode', $data) ? $this->normalize_workflow_resolution_mode((string) $data['resolution_mode']) : null,
            'target_staff_id' => !empty($data['target_staff_id']) ? (int) $data['target_staff_id'] : null,
            'resolution_source' => trim((string) ($data['resolution_source'] ?? '')) ?: null,
            'resolution_note' => trim((string) ($data['resolution_note'] ?? '')) ?: null,
        ];
        foreach ($optional_fields as $field => $value) {
            if (array_key_exists($field, $data) && $this->db->field_exists($field, db_prefix() . 'pr_workflow_routes')) {
                $payload[$field] = $value;
            }
        }

        $this->db->where('id', (int) $route_id)->update(db_prefix() . 'pr_workflow_routes', $payload);
        if (array_key_exists('assigned_staff_ids', $data)) {
            $this->save_workflow_route_staff($route_id, $assigned_staff_ids);
        }
        $route = $this->db->select('pr_id')->where('id', (int) $route_id)->get(db_prefix() . 'pr_workflow_routes')->row();
        if ($route) {
            $this->normalize_workflow_route_statuses((int) $route->pr_id);
            $this->sync_workflow_steps_from_routes((int) $route->pr_id);
            if (!empty($data['acted_by'])) {
                $message = 'Workflow route updated: ' . ($existing_route->stage_name ?? 'Stage');
                if (!empty($payload['status']) && $payload['status'] !== ($existing_route->status ?? '')) {
                    $message .= ' [' . $payload['status'] . ']';
                }
                if (!empty($payload['remarks'])) {
                    $message .= ' - ' . $payload['remarks'];
                }
                $this->facade->add_activity_log((int) $route->pr_id, null, (int) $data['acted_by'], $this->facade->get_primary_pr_role_code((int) $data['acted_by'], (int) $route->pr_id), 'system', $message);
            }
        }

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Applies a workflow preset to a PR and resolves route assignments from the preset targets.
     */
    public function apply_workflow_preset($pr_id, $preset_id, $actor_staff_id = null)
    {
        $pr = $this->facade->get_request($pr_id);
        $preset = $this->get_workflow_preset($preset_id);
        if (!$pr || !$preset) {
            return false;
        }

        $method_code = $preset->method_code ?: ($pr->procurement_type ?: 'svp');
        $this->facade->update_request($pr_id, ['procurement_type' => $method_code]);
        $this->ensure_workflow_routes($pr_id, $method_code);

        $preset_items = $this->db->where('preset_id', (int) $preset_id)
            ->order_by('sort_order', 'ASC')
            ->get(db_prefix() . 'pr_workflow_preset_stage_assignments')
            ->result_object();

        $items_by_stage = [];
        foreach ($preset_items as $item) {
            $items_by_stage[$item->stage_code][] = $item;
        }

        foreach ($this->get_workflow_routes($pr_id) as $route) {
            $assigned_staff_ids = [];
            $assigned_vendor_id = null;
            $status = 'pending';
            $remarks = '';
            $target_program_id = null;
            $target_office_id = null;
            $target_hierarchy_role_code = '';
            $target_capability = '';
            $resolution_mode = 'auto';
            $target_staff_id = null;

            foreach (($items_by_stage[$route->stage_code] ?? []) as $item) {
                if (!empty($item->target_staff_id)) {
                    $assigned_staff_ids[] = (int) $item->target_staff_id;
                } elseif (!empty($item->assigned_staff_id)) {
                    $assigned_staff_ids[] = (int) $item->assigned_staff_id;
                }
                if (empty($assigned_vendor_id) && !empty($item->assigned_vendor_id)) {
                    $assigned_vendor_id = (int) $item->assigned_vendor_id;
                }
                if (empty($remarks) && !empty($item->remarks)) {
                    $remarks = $item->remarks;
                }
                if (!empty($item->default_status)) {
                    $status = $item->default_status;
                }
                if ($target_program_id === null && isset($item->target_program_id) && $item->target_program_id !== null) {
                    $target_program_id = (int) $item->target_program_id;
                }
                if ($target_office_id === null && isset($item->target_office_id) && $item->target_office_id !== null) {
                    $target_office_id = (int) $item->target_office_id;
                }
                if ($target_hierarchy_role_code === '' && !empty($item->target_hierarchy_role_code)) {
                    $target_hierarchy_role_code = (string) $item->target_hierarchy_role_code;
                }
                if ($target_capability === '' && !empty($item->target_capability)) {
                    $target_capability = (string) $item->target_capability;
                }
                if ($resolution_mode === 'auto' && !empty($item->resolution_mode)) {
                    $resolution_mode = (string) $item->resolution_mode;
                }
                if ($target_staff_id === null && !empty($item->target_staff_id)) {
                    $target_staff_id = (int) $item->target_staff_id;
                }
            }

            $resolution = $this->facade->workflow_bridge_get_workflow_route_resolution([
                'assigned_role' => $route->assigned_role,
                'stage_code' => $route->stage_code,
                'target_program_id' => $target_program_id,
                'target_office_id' => $target_office_id,
                'target_hierarchy_role_code' => $target_hierarchy_role_code,
                'target_capability' => $target_capability,
                'resolution_mode' => $resolution_mode,
                'target_staff_id' => $target_staff_id,
                'manual_override_staff_ids' => $assigned_staff_ids,
            ], $pr);

            $assigned_staff_ids = $resolution['assigned_staff_ids'] ?? [];

            $this->update_workflow_route((int) $route->id, [
                'assigned_staff_ids' => $assigned_staff_ids,
                'assigned_vendor_id' => $assigned_vendor_id,
                'status' => $status,
                'remarks' => $remarks,
                'target_program_id' => $target_program_id,
                'target_office_id' => $target_office_id,
                'target_hierarchy_role_code' => $target_hierarchy_role_code,
                'target_capability' => $target_capability,
                'resolution_mode' => $resolution_mode,
                'target_staff_id' => $target_staff_id,
                'resolution_source' => (string) ($resolution['resolution_source'] ?? ''),
                'resolution_note' => (string) ($resolution['resolution_note'] ?? ''),
                'acted_by' => $actor_staff_id,
                'acted_at' => $actor_staff_id ? date('Y-m-d H:i:s') : null,
            ]);
        }

        $this->normalize_workflow_route_statuses($pr_id);
        $this->sync_workflow_steps_from_routes($pr_id);
        if ($actor_staff_id) {
            $this->facade->add_activity_log((int) $pr_id, null, (int) $actor_staff_id, $this->facade->get_primary_pr_role_code((int) $actor_staff_id, (int) $pr_id), 'system', 'Workflow routing preset applied: ' . $preset->preset_name);
        }

        return true;
    }

    /**
     * Loads workflow steps with assignment and deadline metadata for a PR.
     */
    public function get_pr_workflow_steps($pr_id)
    {
        $pr_id = (int) $pr_id;
        if (isset($this->runtime_pr_workflow_steps_cache[$pr_id])) {
            return $this->runtime_pr_workflow_steps_cache[$pr_id];
        }

        $this->ensure_workflow_step_activation_timestamps($pr_id);

        $steps = $this->db->from(db_prefix() . 'pr_workflow_steps')
            ->where('pr_id', $pr_id)
            ->order_by('step_number', 'ASC')
            ->get()
            ->result_object();

        $step_ids = array_map(function ($step) {
            return (int) $step->id;
        }, $steps);
        $assignments = $this->get_workflow_step_assignment_map($step_ids);
        $latest_audits = $this->get_workflow_step_latest_audit_map($step_ids);

        foreach ($steps as $step) {
            $step->step_label = $this->get_workflow_step_display_label((string) ($step->step_code ?? ''), (string) ($step->step_label ?? ''));
            $step->assigned_user_ids = [];
            $step->assigned_user_names = [];
            foreach (($assignments[(int) $step->id] ?? []) as $assignment) {
                $step->assigned_user_ids[] = (int) $assignment->staff_id;
                $step->assigned_user_names[] = trim($assignment->firstname . ' ' . $assignment->lastname);
            }
            $latest_audit = $latest_audits[(int) $step->id] ?? null;
            $step->latest_audit_action = $latest_audit->action ?? '';
            $step->latest_audit_remarks = $latest_audit->remarks ?? '';
            $step->latest_audit_created_at = $latest_audit->created_at ?? null;
            $step->is_warning_state = $step->status === 'current'
                && in_array((string) ($step->latest_audit_action ?? ''), ['manual_reopened', 'reopened'], true);
        }

        return $this->runtime_pr_workflow_steps_cache[$pr_id] = $this->hydrate_workflow_step_deadlines($steps);
    }

    protected function get_workflow_step_display_label($step_code, $fallback_label = '')
    {
        $step_code = (string) $step_code;
        $fallback_label = trim((string) $fallback_label);

        $overrides = [
            'award_selection' => 'Winning Supplier / Award Tagging and Requestor Confirmation',
        ];

        if (isset($overrides[$step_code])) {
            return $overrides[$step_code];
        }

        return $fallback_label;
    }

    protected function get_workflow_step_latest_audit_map(array $step_ids)
    {
        $table = db_prefix() . 'pr_step_audit';
        $step_ids = array_values(array_unique(array_filter(array_map('intval', $step_ids))));
        if (empty($step_ids) || !$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('workflow_step_id, action, remarks, created_at, id')
            ->from($table)
            ->where_in('workflow_step_id', $step_ids)
            ->order_by('id', 'DESC')
            ->get()
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $step_id = (int) ($row->workflow_step_id ?? 0);
            if ($step_id <= 0 || isset($map[$step_id])) {
                continue;
            }
            $map[$step_id] = $row;
        }

        return $map;
    }

    /**
     * Returns the current workflow step, or the next actionable pending step when none is marked current.
     */
    public function get_current_workflow_step($pr_id)
    {
        $pr_id = (int) $pr_id;
        if (array_key_exists($pr_id, $this->runtime_pr_current_workflow_step_cache)) {
            return $this->runtime_pr_current_workflow_step_cache[$pr_id];
        }

        $steps = $this->get_pr_workflow_steps($pr_id);
        foreach ($steps as $step) {
            if ($step->status === 'current') {
                return $this->runtime_pr_current_workflow_step_cache[$pr_id] = $step;
            }
        }

        foreach ($steps as $step) {
            if (in_array($step->status, ['pending', 'in_progress', 'returned'], true)) {
                return $this->runtime_pr_current_workflow_step_cache[$pr_id] = $step;
            }
        }

        return $this->runtime_pr_current_workflow_step_cache[$pr_id] = null;
    }

    /**
     * Ensures the PR has workflow steps created for its procurement method.
     */
    public function ensure_pr_workflow_steps($pr_id, $method_code = 'svp', $respect_existing = true)
    {
        $pr_id = (int) $pr_id;
        $table = db_prefix() . 'pr_workflow_steps';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $pr = $this->facade->get_request($pr_id);
        if (!$pr) {
            return [];
        }

        $ensure_cache_key = $pr_id . ':' . ($method_code ?: ($pr->procurement_type ?: 'svp')) . ':' . (int) $respect_existing;
        if ($respect_existing && isset($this->runtime_pr_ensure_steps_cache[$ensure_cache_key])) {
            return $this->get_pr_workflow_steps($pr_id);
        }

        $existing = $this->get_pr_workflow_steps($pr_id);
        if (!empty($existing) && $respect_existing) {
            if (!empty($pr->procurement_type)) {
                $this->facade->ensure_workflow_routes((int) $pr_id, $method_code ?: ($pr->procurement_type ?: 'svp'));
            }
            $this->runtime_pr_ensure_steps_cache[$ensure_cache_key] = true;
            return $this->get_pr_workflow_steps($pr_id);
        }

        if (!empty($existing)) {
            return $existing;
        }

        $stage_map = array_map(function ($stage) use ($pr) {
            return $this->facade->workflow_bridge_normalize_stage($stage, $pr);
        }, $this->facade->get_method_stage_map($method_code ?: ($pr->procurement_type ?: 'svp')));

        $step_number = 1;
        foreach ($stage_map as $stage) {
            $payload = [
                'pr_id' => (int) $pr_id,
                'step_number' => $step_number,
                'step_code' => $stage['stage_code'],
                'step_label' => $stage['stage_name'],
                'role_required' => $stage['assigned_role'],
                'status' => $step_number === 1 ? 'current' : 'pending',
                'is_optional' => !empty($stage['is_manual_status']) ? 1 : 0,
                'allow_return' => isset($stage['is_returnable']) ? (int) $stage['is_returnable'] : 1,
                'assigned_user_ids' => '[]',
                'activated_at' => $step_number === 1 ? date('Y-m-d H:i:s') : null,
                'created_at' => date('Y-m-d H:i:s'),
            ];
            $this->db->insert($table, $payload);
            $step_id = (int) $this->db->insert_id();
            $this->save_workflow_step_assignments($step_id, $this->get_default_staff_ids_for_workflow_step($stage, $pr));
            $step_number++;
        }

        $this->sync_request_stage_from_workflow($pr_id);
        $this->runtime_pr_ensure_steps_cache[$ensure_cache_key] = true;

        return $this->get_pr_workflow_steps($pr_id);
    }

    /**
     * Saves the workflow assignment list for a step and refreshes related runtime caches.
     */
    public function save_workflow_step_assignments($step_id, array $staff_ids)
    {
        $table = db_prefix() . 'pr_workflow_step_assignments';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $step_row = $this->db->select('pr_id')
            ->from(db_prefix() . 'pr_workflow_steps')
            ->where('id', (int) $step_id)
            ->get()
            ->row();
        $pr_id = (int) ($step_row->pr_id ?? 0);

        $staff_ids = array_values(array_unique(array_filter(array_map('intval', $staff_ids))));

        $this->db->where('workflow_step_id', (int) $step_id)->delete($table);
        foreach ($staff_ids as $staff_id) {
            $payload = [
                'workflow_step_id' => (int) $step_id,
                'staff_id' => (int) $staff_id,
                'assigned_at' => date('Y-m-d H:i:s'),
            ];
            $insert_sql = $this->db->insert_string($table, $payload);
            $insert_sql = preg_replace('/^INSERT\s+INTO/i', 'INSERT IGNORE INTO', $insert_sql, 1);
            $this->db->query($insert_sql);
        }

        $this->db->where('id', (int) $step_id)->update(db_prefix() . 'pr_workflow_steps', [
            'assigned_user_ids' => json_encode(array_values($staff_ids)),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        if ($pr_id > 0) {
            $this->facade->workflow_bridge_clear_runtime_cache($pr_id);
        }

        return true;
    }

    /**
     * Loads workflow-step assignment rows grouped by step id.
     */
    public function get_workflow_step_assignment_map(array $step_ids)
    {
        $map = [];
        if (empty($step_ids)) {
            return $map;
        }

        $table = db_prefix() . 'pr_workflow_step_assignments';
        if (!$this->db->table_exists($table)) {
            return $map;
        }

        $rows = $this->db->select('a.workflow_step_id, a.staff_id, s.firstname, s.lastname')
            ->from($table . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'left')
            ->where_in('a.workflow_step_id', array_map('intval', $step_ids))
            ->order_by('s.firstname', 'ASC')
            ->order_by('s.lastname', 'ASC')
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $map[(int) $row->workflow_step_id][] = $row;
        }

        return $map;
    }

    /**
     * Resolves the default assignees for a workflow step using the PR context and role rules.
     */
    public function get_default_staff_ids_for_workflow_step(array $stage, $pr = null)
    {
        $stage = $this->facade->workflow_bridge_normalize_stage($stage, $pr);
        $assigned_role = $stage['assigned_role'] ?? null;

        if ($assigned_role === 'end_user' && $pr && !empty($pr->staff_id)) {
            return [(int) $pr->staff_id];
        }

        if ($assigned_role === 'dept_head' && $pr) {
            return $this->facade->workflow_bridge_get_default_staff_ids_for_assigned_role('dept_head', (int) $pr->department_id, $pr);
        }

        return $this->facade->workflow_bridge_get_default_staff_ids_for_assigned_role($assigned_role, $pr ? (int) $pr->department_id : null, $pr);
    }

    /**
     * Checks whether the staff member is assigned to the workflow step.
     */
    public function is_staff_assigned_to_workflow_step($step_id, $staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $table = db_prefix() . 'pr_workflow_step_assignments';
        if ($this->db->table_exists($table)) {
            $count = $this->db->where('workflow_step_id', (int) $step_id)
                ->where('staff_id', (int) $staff_id)
                ->count_all_results($table);
            if ($count > 0) {
                return true;
            }
        }

        $step = $this->db->select('assigned_user_ids')
            ->where('id', (int) $step_id)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row();

        if (!$step || empty($step->assigned_user_ids)) {
            return false;
        }

        $assigned = json_decode($step->assigned_user_ids, true);
        return is_array($assigned) && in_array((int) $staff_id, array_map('intval', $assigned), true);
    }

    /**
     * Checks whether the staff member is assigned anywhere in the PR's workflow.
     */
    public function is_staff_assigned_to_pr_workflow($pr_id, $staff_id)
    {
        foreach ($this->get_pr_workflow_steps((int) $pr_id) as $step) {
            if ($this->is_staff_assigned_to_workflow_step((int) $step->id, (int) $staff_id)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Syncs step labels, assignees, and terminal statuses from workflow route records.
     */
    public function sync_workflow_steps_from_routes($pr_id)
    {
        $pr_id = (int) $pr_id;
        $route_map = [];
        foreach ($this->facade->get_workflow_routes($pr_id) as $route) {
            $route_map[$route->stage_code] = $route;
        }

        $steps = $this->get_pr_workflow_steps($pr_id);
        foreach ($steps as $step) {
            if (empty($route_map[$step->step_code])) {
                continue;
            }

            $route = $route_map[$step->step_code];
            $assigned_staff_ids = array_map('intval', (array) ($route->assigned_staff_ids ?? []));
            if (!in_array($step->status, ['completed', 'skipped'], true)) {
                $update_payload = [];
                if ((string) ($step->role_required ?? '') !== (string) ($route->assigned_role ?? '')) {
                    $update_payload['role_required'] = (string) ($route->assigned_role ?? '');
                }
                if ((string) ($step->step_label ?? '') !== (string) ($route->stage_name ?? '')) {
                    $update_payload['step_label'] = (string) ($route->stage_name ?? '');
                }
                if (!empty($update_payload)) {
                    $update_payload['updated_at'] = date('Y-m-d H:i:s');
                    $this->db->where('id', (int) $step->id)->update(db_prefix() . 'pr_workflow_steps', $update_payload);
                }
                $this->save_workflow_step_assignments((int) $step->id, $assigned_staff_ids);
            }

            if (!empty($route->is_terminal) && !in_array($step->status, ['completed', 'skipped'], true)) {
                $this->db->where('id', (int) $step->id)
                    ->update(db_prefix() . 'pr_workflow_steps', [
                        'status' => $route->status === 'skipped' ? 'skipped' : 'completed',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ]);
            }
        }

        $this->facade->workflow_bridge_clear_runtime_cache($pr_id);
    }

    /**
     * Marks the named workflow step as completed for the PR.
     */
    public function mark_step_as_completed($pr_id, $step_code, $staff_id, $action = 'approved', $remarks = '')
    {
        $step = $this->db->where('pr_id', (int) $pr_id)
            ->where('step_code', $step_code)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row_object();

        if (!$step) {
            return false;
        }

        return $this->mark_workflow_step_status((int) $step->id, 'completed', (int) $staff_id, $remarks, $action);
    }

    /**
     * Updates workflow step status and writes audit/activity trail entries.
     */
    public function mark_workflow_step_status($step_id, $status, $staff_id = null, $remarks = '', $action = null)
    {
        $step = $this->db->where('id', (int) $step_id)->get(db_prefix() . 'pr_workflow_steps')->row_object();
        if (!$step) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $payload = [
            'status' => $status,
            'updated_at' => $now,
        ];

        if (in_array($status, ['completed', 'skipped', 'rejected'], true)) {
            $payload['completed_at'] = $now;
        }
        if ($status === 'current') {
            $payload['completed_at'] = null;
            $payload['activated_at'] = $now;
        }

        $this->db->where('id', (int) $step_id)->update(db_prefix() . 'pr_workflow_steps', $payload);
        $this->facade->workflow_bridge_clear_runtime_cache((int) $step->pr_id);

        if ($this->db->table_exists(db_prefix() . 'pr_step_audit')) {
            $this->db->insert(db_prefix() . 'pr_step_audit', [
                'pr_id' => (int) $step->pr_id,
                'workflow_step_id' => (int) $step_id,
                'staff_id' => $staff_id ? (int) $staff_id : null,
                'action' => $action ?: $status,
                'from_status' => $step->status,
                'to_status' => $status,
                'remarks' => trim((string) $remarks),
                'created_at' => $now,
            ]);
        }

        if ($staff_id) {
            $this->facade->add_activity_log(
                (int) $step->pr_id,
                (int) $step_id,
                (int) $staff_id,
                $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $step->pr_id),
                'system',
                $step->step_label . ': ' . ucfirst(str_replace('_', ' ', $action ?: $status)) . (trim((string) $remarks) !== '' ? ' - ' . trim((string) $remarks) : '')
            );
        }

        return true;
    }

    /**
     * Activates the next actionable workflow step and refreshes PR attention state.
     */
    public function activate_next_pending_step($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        $steps = $this->get_pr_workflow_steps((int) $pr_id);
        $current_found = false;

        foreach ($steps as $step) {
            if ($step->status === 'current') {
                $current_found = true;
                break;
            }
        }

        if ($current_found) {
            return true;
        }

        $resolved = $this->apply_step5_condition_routing((int) $pr_id);
        if ($resolved) {
            $steps = $this->get_pr_workflow_steps((int) $pr_id);
            foreach ($steps as $step) {
                if ($step->status === 'current') {
                    $this->sync_request_stage_from_workflow((int) $pr_id);
                    $this->facade->workflow_bridge_sync_attention_notifications((int) $pr_id, (string) $notification_type, (int) $actor_user_id);
                    return true;
                }
            }
        }

        foreach ($steps as $step) {
            if (in_array($step->status, ['pending', 'returned', 'in_progress'], true)) {
                $this->activate_workflow_step((int) $step->id);
                $this->sync_request_stage_from_workflow((int) $pr_id);
                $this->facade->workflow_bridge_sync_attention_notifications((int) $pr_id, (string) $notification_type, (int) $actor_user_id);
                return true;
            }
        }

        return false;
    }

    /**
     * Applies workflow-condition routing after BAC review to skip irrelevant downstream steps.
     */
    public function apply_step5_condition_routing($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return false;
        }

        $steps = $this->get_pr_workflow_steps((int) $pr_id);
        $bac_review_completed = false;
        $target_step = null;

        foreach ($steps as $step) {
            if ($step->step_code === 'bac_review' && in_array($step->status, ['completed', 'skipped'], true)) {
                $bac_review_completed = true;
                break;
            }
        }

        if (!$bac_review_completed) {
            return false;
        }

        foreach ($steps as $step) {
            if ($step->status === 'current') {
                return false;
            }
        }

        $target_step_code = $this->resolve_next_step_code_from_conditions($pr);
        if (!$target_step_code) {
            return false;
        }

        foreach ($steps as $step) {
            if ($step->step_code === $target_step_code) {
                $target_step = $step;
                break;
            }
        }

        if (!$target_step) {
            return false;
        }

        $started_skipping = false;
        foreach ($steps as $step) {
            if ($step->step_code === 'bac_review') {
                $started_skipping = true;
                continue;
            }

            if (!$started_skipping) {
                continue;
            }

            if ((int) $step->id === (int) $target_step->id) {
                $this->activate_workflow_step((int) $step->id);
                break;
            }

            if (in_array($step->status, ['pending', 'in_progress', 'returned'], true)) {
                $this->db->where('id', (int) $step->id)->update(db_prefix() . 'pr_workflow_steps', [
                    'status' => 'skipped',
                    'completed_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        return true;
    }

    /**
     * Resolves the next workflow step code from configured procurement conditions.
     */
    public function resolve_next_step_code_from_conditions($pr)
    {
        $conditions = $this->facade->get_workflow_conditions();
        if (empty($conditions) || !$pr) {
            return null;
        }

        $fund_source_code = strtoupper(trim((string) ($pr->fund_source_code ?? '')));
        $method_code = strtolower(trim((string) ($pr->procurement_type ?: 'svp')));
        $mode_code = strtolower(trim((string) ($pr->mode_name ?? $pr->procurement_type ?? '')));
        $abc_amount = (float) ($pr->abc_amount ?? 0);
        $is_eprocess = $this->db->field_exists('is_eprocess', db_prefix() . 'pr_requests') ? (int) ($pr->is_eprocess ?? 0) : 0;
        $eprocess_enabled = $this->facade->get_setting('eprocess_enabled', '0') === '1';

        foreach ($conditions as $condition) {
            if (empty($condition->is_active)) {
                continue;
            }
            if ($condition->method_code && strtolower((string) $condition->method_code) !== $method_code) {
                continue;
            }
            if ($condition->fund_source_code && strtoupper((string) $condition->fund_source_code) !== $fund_source_code) {
                continue;
            }
            if ($condition->mode_code && strtolower((string) $condition->mode_code) !== $mode_code) {
                continue;
            }
            if ($abc_amount < (float) $condition->min_abc) {
                continue;
            }
            if ($condition->max_abc !== null && $condition->max_abc !== '' && $abc_amount > (float) $condition->max_abc) {
                continue;
            }
            if ((int) $condition->is_eprocess === 1 && (!$eprocess_enabled || !$is_eprocess)) {
                continue;
            }

            return (string) $condition->next_step_code;
        }

        return null;
    }

    protected function normalize_workflow_resolution_mode($mode)
    {
        $mode = trim((string) $mode);
        $allowed = ['auto', 'requestor_first', 'department_first', 'explicit_target', 'manual_override'];
        return in_array($mode, $allowed, true) ? $mode : 'auto';
    }

    protected function extract_stage_target_config(array $stage_data)
    {
        return [
            'target_program_id' => !empty($stage_data['target_program_id']) ? (int) $stage_data['target_program_id'] : null,
            'target_office_id' => !empty($stage_data['target_office_id']) ? (int) $stage_data['target_office_id'] : null,
            'target_hierarchy_role_code' => trim((string) ($stage_data['target_hierarchy_role_code'] ?? '')),
            'target_capability' => trim((string) ($stage_data['target_capability'] ?? '')),
            'resolution_mode' => $this->normalize_workflow_resolution_mode((string) ($stage_data['resolution_mode'] ?? 'auto')),
        ];
    }

    /**
     * Loads the default target metadata attached to each workflow stage for a method preset.
     */
    protected function get_default_workflow_preset_stage_targets($method_code)
    {
        $method_code = trim((string) $method_code);
        if ($method_code === '') {
            return [];
        }

        $preset = $this->db->select('id')
            ->from(db_prefix() . 'pr_workflow_presets')
            ->where('method_code', $method_code)
            ->where('is_default', 1)
            ->where('is_active', 1)
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        if (!$preset) {
            return [];
        }

        $rows = $this->db->select('stage_code, target_program_id, target_office_id, target_hierarchy_role_code, target_capability, resolution_mode, target_staff_id')
            ->from(db_prefix() . 'pr_workflow_preset_stage_assignments')
            ->where('preset_id', (int) $preset->id)
            ->order_by('sort_order', 'ASC')
            ->get()
            ->result();

        $targets = [];
        foreach ($rows as $row) {
            $stage_code = (string) ($row->stage_code ?? '');
            if ($stage_code === '') {
                continue;
            }
            if (!isset($targets[$stage_code])) {
                $targets[$stage_code] = [
                    'target_program_id' => isset($row->target_program_id) && $row->target_program_id !== null ? (int) $row->target_program_id : null,
                    'target_office_id' => isset($row->target_office_id) && $row->target_office_id !== null ? (int) $row->target_office_id : null,
                    'target_hierarchy_role_code' => trim((string) ($row->target_hierarchy_role_code ?? '')) ?: null,
                    'target_capability' => trim((string) ($row->target_capability ?? '')) ?: null,
                    'resolution_mode' => $this->normalize_workflow_resolution_mode((string) ($row->resolution_mode ?? 'auto')),
                ];
            }

            if (!empty($row->target_staff_id)) {
                $targets[$stage_code]['resolution_mode'] = 'manual_override';
            }
        }

        return $targets;
    }

    /**
     * Synchronizes the PR header stage and status with its current workflow state.
     */
    public function sync_request_stage_from_workflow($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return false;
        }

        $steps = $this->get_pr_workflow_steps((int) $pr_id);
        $current_step = $this->get_current_workflow_step((int) $pr_id);
        $all_done = !empty($steps);

        foreach ($steps as $step) {
            if (!in_array($step->status, ['completed', 'skipped'], true)) {
                $all_done = false;
                break;
            }
        }

        $next_stage = (int) $pr->current_stage;
        $next_status = $pr->overall_status;

        if ($all_done) {
            $next_stage = PR_STAGE_PROCESS_DONE;
            $next_status = PR_STATUS_APPROVED;
        } elseif ($current_step) {
            switch ($current_step->step_code) {
                case 'pr_draft':
                    $next_stage = PR_STAGE_DRAFT;
                    break;
                case 'dept_head_review':
                    $next_stage = PR_STAGE_DEPT_HEAD;
                    break;
                case 'bac_review':
                    $next_stage = PR_STAGE_BAC_REVIEW;
                    break;
                case 'rfq_creation':
                case 'philgeps_posting':
                case 'rfq_serving':
                    $next_stage = PR_STAGE_RFQ_PREP;
                    break;
                case 'canvass':
                case 'supplier_consultation':
                    $next_stage = PR_STAGE_CANVASS;
                    break;
                case 'quotation_opening':
                case 'abstract_preparation':
                    $next_stage = PR_STAGE_EVALUATION;
                    break;
                case 'award_selection':
                case 'end_user_final_sign':
                case 'chief_procurement_sign':
                    $next_stage = PR_STAGE_AWARD_SIGN;
                    break;
                case 'purchase_order':
                case 'po_approver':
                    $next_stage = PR_STAGE_PURCHASE_ORDER;
                    break;
                case 'budget_office':
                    $next_stage = PR_STAGE_BUDGET;
                    break;
                case 'accounting_or_fms':
                    $next_stage = PR_STAGE_ACCOUNTING;
                    break;
                case 'internal_audit':
                case 'vp_admin_or_admin':
                    $next_stage = PR_STAGE_AUDIT_ADMIN;
                    break;
                case 'goods_acceptance':
                    $next_stage = PR_STAGE_DELIVERY;
                    break;
                case 'cashiers_office':
                    $next_stage = PR_STAGE_PAYMENT;
                    break;
                default:
                    $next_stage = PR_STAGE_COMPLETED;
                    break;
            }

            if ($current_step->status === 'returned') {
                $next_status = PR_STATUS_RETURNED;
            } elseif ($pr->overall_status !== PR_STATUS_REJECTED) {
                $next_status = PR_STATUS_PENDING;
            }
        }

        $payload = [
            'current_stage' => $next_stage,
            'overall_status' => $next_status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($all_done && empty($pr->completed_at)) {
            $payload['completed_at'] = date('Y-m-d H:i:s');
        } elseif (!$all_done && !empty($pr->completed_at)) {
            $payload['completed_at'] = null;
        }

        $this->db->where('id', (int) $pr_id)->update(db_prefix() . 'pr_requests', $payload);
        return true;
    }

    /**
     * Returns the current workflow step back to the previous actionable step.
     */
    public function return_workflow_step($pr_id, $current_step, $staff_id, $reason)
    {
        $steps = $this->get_pr_workflow_steps((int) $pr_id);
        $target_step = null;
        $current_index = null;

        foreach ($steps as $index => $step) {
            if ((int) $step->id === (int) $current_step->id) {
                $current_index = $index;
                break;
            }
        }

        if ($current_index === null || $current_index === 0) {
            return false;
        }

        $target_step = $steps[$current_index - 1];
        $now = date('Y-m-d H:i:s');

        $this->db->where('id', (int) $current_step->id)->update(db_prefix() . 'pr_workflow_steps', [
            'status' => 'returned',
            'updated_at' => $now,
        ]);

        $this->db->where('id', (int) $target_step->id)->update(db_prefix() . 'pr_workflow_steps', [
            'status' => 'current',
            'completed_at' => null,
            'activated_at' => $now,
            'updated_at' => $now,
        ]);

        if ($this->db->table_exists(db_prefix() . 'pr_step_returns')) {
            $this->db->insert(db_prefix() . 'pr_step_returns', [
                'pr_id' => (int) $pr_id,
                'from_workflow_step_id' => (int) $current_step->id,
                'to_workflow_step_id' => (int) $target_step->id,
                'returned_by' => (int) $staff_id,
                'reason' => trim((string) $reason),
                'created_at' => $now,
            ]);
        }

        if ($this->db->table_exists(db_prefix() . 'pr_step_audit')) {
            $this->db->insert(db_prefix() . 'pr_step_audit', [
                'pr_id' => (int) $pr_id,
                'workflow_step_id' => (int) $current_step->id,
                'staff_id' => (int) $staff_id,
                'action' => 'returned',
                'from_status' => $current_step->status,
                'to_status' => 'returned',
                'remarks' => trim((string) $reason),
                'created_at' => $now,
            ]);
        }

        $this->facade->add_activity_log(
            (int) $pr_id,
            (int) $current_step->id,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
            'return',
            $current_step->step_label . ' returned to ' . $target_step->step_label . ': ' . trim((string) $reason)
        );
        $this->facade->workflow_bridge_sync_attention_notifications((int) $pr_id, 'returned', (int) $staff_id);

        return true;
    }

    /**
     * Marks a workflow step as current and records its activation timestamp.
     */
    public function activate_workflow_step($step_id, $activated_at = null)
    {
        $now = $activated_at ?: date('Y-m-d H:i:s');

        $this->db->where('id', (int) $step_id)->update(db_prefix() . 'pr_workflow_steps', [
            'status' => 'current',
            'completed_at' => null,
            'activated_at' => $now,
            'updated_at' => $now,
        ]);

        return $this->db->affected_rows() >= 0;
    }

    /**
     * Backfills missing activation timestamps for already-started workflow steps.
     */
    public function ensure_workflow_step_activation_timestamps($pr_id)
    {
        $table = db_prefix() . 'pr_workflow_steps';
        if (!$this->db->table_exists($table) || !$this->db->field_exists('activated_at', $table)) {
            return;
        }

        $steps = $this->db->select('id, status, activated_at, created_at, updated_at')
            ->from($table)
            ->where('pr_id', (int) $pr_id)
            ->order_by('step_number', 'ASC')
            ->get()
            ->result_object();

        foreach ($steps as $step) {
            if (!empty($step->activated_at)) {
                continue;
            }
            if (!in_array($step->status, ['current', 'in_progress', 'returned', 'completed', 'skipped', 'rejected'], true)) {
                continue;
            }

            $fallback = !empty($step->updated_at) ? $step->updated_at : $step->created_at;
            if (!$fallback) {
                continue;
            }

            $this->db->where('id', (int) $step->id)->update($table, [
                'activated_at' => $fallback,
                'updated_at' => !empty($step->updated_at) ? $step->updated_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Enriches workflow steps with canvassing deadline metadata for UI summaries.
     */
    public function hydrate_workflow_step_deadlines(array $steps)
    {
        $deadline_days = max(0, (int) $this->facade->get_setting('canvassing_deadline_days', '0'));
        $warning_days = max(0, (int) $this->facade->get_setting('canvassing_warning_threshold_days', '0'));
        $now_ts = time();

        foreach ($steps as $step) {
            $step->deadline_scope = $this->workflow_step_supports_deadline($step->step_code) ? 'canvassing' : null;
            $step->deadline_at = null;
            $step->deadline_status = 'none';
            $step->deadline_days_remaining = null;
            $step->deadline_message = '';

            if ($step->deadline_scope === null || empty($step->activated_at) || $deadline_days <= 0) {
                continue;
            }

            $activated_ts = strtotime($step->activated_at);
            if (!$activated_ts) {
                continue;
            }

            $deadline_ts = strtotime('+' . $deadline_days . ' days', $activated_ts);
            if (!$deadline_ts) {
                continue;
            }

            $seconds_remaining = $deadline_ts - $now_ts;
            $days_remaining = $seconds_remaining >= 0
                ? (int) ceil($seconds_remaining / 86400)
                : (int) floor($seconds_remaining / 86400);

            $step->deadline_at = date('Y-m-d H:i:s', $deadline_ts);
            $step->deadline_days_remaining = $days_remaining;

            if (in_array($step->status, ['completed', 'skipped', 'rejected'], true)) {
                $step->deadline_status = 'resolved';
                $step->deadline_message = 'Deadline tracking closed when this step was marked ' . $step->status . '.';
                continue;
            }

            if ($seconds_remaining < 0) {
                $step->deadline_status = 'overdue';
                $step->deadline_message = 'Overdue by ' . abs($days_remaining) . ' day' . (abs($days_remaining) === 1 ? '' : 's') . '.';
            } elseif ($warning_days > 0 && $days_remaining <= $warning_days) {
                $step->deadline_status = 'warning';
                $step->deadline_message = 'Due within ' . $days_remaining . ' day' . ($days_remaining === 1 ? '' : 's') . '.';
            } else {
                $step->deadline_status = 'on_track';
                $step->deadline_message = 'Due in ' . $days_remaining . ' day' . ($days_remaining === 1 ? '' : 's') . '.';
            }
        }

        return $steps;
    }

    /**
     * Identifies workflow steps that participate in canvassing deadline tracking.
     */
    public function workflow_step_supports_deadline($step_code)
    {
        return in_array((string) $step_code, [
            'canvass',
            'supplier_consultation',
            'quotation_opening',
        ], true);
    }

    /**
     * Summarizes current workflow deadlines for PR dashboards and detail screens.
     */
    public function get_pr_deadline_summary($pr_id)
    {
        $steps = $this->get_pr_workflow_steps((int) $pr_id);
        $current_step = $this->get_current_workflow_step((int) $pr_id);
        $summary = [
            'current_step' => $current_step,
            'has_deadline' => false,
            'deadline_status' => 'none',
            'deadline_at' => null,
            'deadline_message' => '',
            'warning_steps' => [],
            'overdue_steps' => [],
        ];

        foreach ($steps as $step) {
            if ($step->deadline_status === 'warning') {
                $summary['warning_steps'][] = $step;
            } elseif ($step->deadline_status === 'overdue') {
                $summary['overdue_steps'][] = $step;
            }
        }

        if ($current_step && !empty($current_step->deadline_at) && in_array($current_step->deadline_status, ['on_track', 'warning', 'overdue'], true)) {
            $summary['has_deadline'] = true;
            $summary['deadline_status'] = $current_step->deadline_status;
            $summary['deadline_at'] = $current_step->deadline_at;
            $summary['deadline_message'] = $current_step->deadline_message;
        }

        return $summary;
    }

    protected function get_staff_position_select($alias = 's')
    {
        return $this->db->field_exists('position', db_prefix() . 'staff')
            ? "{$alias}.position AS staff_position"
            : '"" AS staff_position';
    }

    // ---------------------------------------------------------------------------
    // RFQ processor / dynamic-stage helpers
    // ---------------------------------------------------------------------------

    protected function get_rfq_processor_threshold()
    {
        $fallback = defined('PR_ABC_PHILGEPS') ? (float) PR_ABC_PHILGEPS : 200000;
        return (float) $this->facade->get_setting('pr_abc_philgeps', $fallback);
    }

    protected function get_dynamic_rfq_stage_codes()
    {
        return [
            'rfq_creation',
            'philgeps_posting',
            'rfq_serving',
            'canvass',
            'supplier_consultation',
            'quotation_opening',
            'abstract_preparation',
        ];
    }

    protected function is_dynamic_rfq_stage_code($stage_code)
    {
        return in_array((string) $stage_code, $this->get_dynamic_rfq_stage_codes(), true);
    }

    protected function get_rfq_processing_role($pr = null)
    {
        if (empty($pr)) {
            return 'procurement_buyer';
        }

        $abc_amount = (float) ($pr->abc_amount ?? 0);
        return $abc_amount >= $this->get_rfq_processor_threshold()
            ? 'bac_secretariat'
            : 'procurement_buyer';
    }

    public function get_rfq_processing_role_code($pr = null)
    {
        return $this->get_rfq_processing_role($pr);
    }

    public function get_rfq_processing_role_label($pr = null)
    {
        return 'Buyers Clerk';
    }

    protected function get_rfq_processing_stage_name($stage_code, $role_code, $fallback_name = '')
    {
        $role_label = 'Buyers Clerk';
        $names = [
            'rfq_creation'          => 'RFQ Creation',
            'philgeps_posting'      => 'PhilGEPS Posting',
            'rfq_serving'           => 'RFQ Serving to Vendors',
            'canvass'               => $role_label . ' Canvass',
            'supplier_consultation' => 'Supplier / Contractor Consultation',
            'quotation_opening'     => 'Opening of Quotations',
            'abstract_preparation'  => 'Abstract of Quotations',
        ];

        return $names[(string) $stage_code] ?? $fallback_name;
    }

    protected function normalize_stage_for_pr(array $stage, $pr = null)
    {
        if (empty($pr) || !$this->is_dynamic_rfq_stage_code($stage['stage_code'] ?? '')) {
            return $stage;
        }

        $normalized_role = $this->get_rfq_processing_role($pr);
        $stage['assigned_role'] = $normalized_role;
        $stage['stage_name'] = $this->get_rfq_processing_stage_name(
            $stage['stage_code'] ?? '',
            $normalized_role,
            (string) ($stage['stage_name'] ?? '')
        );

        return $stage;
    }

    // ---------------------------------------------------------------------------
    // Legacy backfill helpers
    // ---------------------------------------------------------------------------

    protected function backfill_legacy_pr_record($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return false;
        }

        $method_code = !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
        $this->ensure_workflow_routes((int) $pr_id, $method_code);
        $this->ensure_pr_workflow_steps((int) $pr_id, $method_code, true);
        $this->backfill_approval_stage_steps($pr);
        $this->sync_workflow_steps_from_routes((int) $pr_id);
        $this->backfill_post_bac_workflow_state((int) $pr_id, $pr);
        $this->backfill_step_audit_from_approvals((int) $pr_id);
        $this->backfill_step_returns_from_approvals((int) $pr_id);
        $this->backfill_activity_log_from_legacy_data($pr);
        $this->ensure_workflow_step_activation_timestamps((int) $pr_id);
        $this->sync_request_stage_from_workflow((int) $pr_id);

        return true;
    }

    protected function backfill_approval_stage_steps($pr)
    {
        $approvals       = $this->facade->get_approval_history((int) $pr->id);
        $submitted_at    = !empty($pr->submitted_at)       ? $pr->submitted_at       : $this->find_legacy_approval_time($approvals, PR_STAGE_DRAFT,     'submitted');
        $dept_approved_at = !empty($pr->dept_head_signed_at) ? $pr->dept_head_signed_at : $this->find_legacy_approval_time($approvals, PR_STAGE_DEPT_HEAD, 'approved');
        $bac_approved_at  = !empty($pr->bac_reviewed_at)    ? $pr->bac_reviewed_at    : $this->find_legacy_approval_time($approvals, PR_STAGE_BAC_REVIEW,  'approved');

        if (!empty($submitted_at) || !empty($pr->is_submitted) || (int) $pr->current_stage !== (int) PR_STAGE_DRAFT) {
            $this->backfill_update_step_state((int) $pr->id, 'pr_draft', 'completed', $pr->created_at, $submitted_at ?: $pr->created_at);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'pr_draft', 'current', $pr->created_at, null);
        }

        if (!empty($dept_approved_at) || (int) $pr->current_stage > (int) PR_STAGE_DEPT_HEAD) {
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', 'completed', $submitted_at ?: $pr->created_at, $dept_approved_at ?: $submitted_at ?: $pr->created_at);
        } elseif ((int) $pr->current_stage === (int) PR_STAGE_DEPT_HEAD) {
            $dept_status = $pr->overall_status === PR_STATUS_RETURNED ? 'returned' : 'current';
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', $dept_status, $submitted_at ?: $pr->updated_at ?: $pr->created_at, null);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', 'pending', null, null);
        }

        if (!empty($bac_approved_at) || !empty($pr->pr_number) || (int) $pr->current_stage >= (int) PR_STAGE_COMPLETED) {
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', 'completed', $dept_approved_at ?: $submitted_at ?: $pr->created_at, $bac_approved_at ?: $pr->completed_at ?: $pr->updated_at ?: $pr->created_at);
        } elseif ((int) $pr->current_stage === (int) PR_STAGE_BAC_REVIEW || ((int) $pr->current_stage === (int) PR_STAGE_COMPLETED && empty($pr->pr_number))) {
            $bac_status = $pr->overall_status === PR_STATUS_RETURNED ? 'returned' : 'current';
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', $bac_status, $dept_approved_at ?: $submitted_at ?: $pr->updated_at ?: $pr->created_at, null);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', 'pending', null, null);
        }
    }

    protected function backfill_legacy_route_statuses($pr_id, $pr)
    {
        $table = db_prefix() . 'pr_workflow_routes';
        if (!$this->db->table_exists($table)) {
            return;
        }

        // Mark pre-BAC routes as completed based on the legacy current_stage integer
        $completions = [];
        if ((int) $pr->current_stage > (int) PR_STAGE_DRAFT) {
            $completions[] = 'pr_draft';
        }
        if ((int) $pr->current_stage > (int) PR_STAGE_DEPT_HEAD) {
            $completions[] = 'dept_head_review';
        }
        if ((int) $pr->current_stage >= (int) PR_STAGE_COMPLETED || !empty($pr->pr_number)) {
            $completions[] = 'bac_review';
        }

        foreach ($completions as $stage_code) {
            $this->db->where('pr_id', (int) $pr_id)
                ->where('stage_code', $stage_code)
                ->where_in('status', ['pending', 'in_progress'])
                ->update($table, ['status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    protected function backfill_post_bac_workflow_state($pr_id, $pr)
    {
        $steps        = $this->get_pr_workflow_steps((int) $pr_id);
        $bac_completed = false;

        foreach ($steps as $step) {
            if ($step->step_code === 'bac_review' && in_array($step->status, ['completed', 'skipped'], true)) {
                $bac_completed = true;
                break;
            }
        }

        if (!$bac_completed) {
            return;
        }

        $has_current = false;
        foreach ($steps as $step) {
            if ($step->status === 'current') {
                $has_current = true;
                break;
            }
        }

        if ($pr->overall_status === PR_STATUS_REJECTED && $has_current) {
            foreach ($steps as $step) {
                if ($step->status === 'current') {
                    $this->backfill_update_step_state((int) $pr_id, $step->step_code, 'rejected', $step->activated_at ?: $pr->updated_at ?: $pr->created_at, $pr->updated_at ?: date('Y-m-d H:i:s'));
                    return;
                }
            }
        }

        if (!$has_current) {
            $this->apply_step5_condition_routing((int) $pr_id);
            $this->activate_next_pending_step((int) $pr_id);
        }
    }

    protected function backfill_update_step_state($pr_id, $step_code, $status, $activated_at = null, $completed_at = null)
    {
        $table   = db_prefix() . 'pr_workflow_steps';
        $payload = [
            'status'     => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($this->db->field_exists('activated_at', $table)) {
            $payload['activated_at'] = $activated_at;
        }

        if (in_array($status, ['completed', 'skipped', 'rejected'], true)) {
            $payload['completed_at'] = $completed_at ?: $activated_at;
        } else {
            $payload['completed_at'] = null;
        }

        $this->db->where('pr_id', (int) $pr_id)
            ->where('step_code', $step_code)
            ->update($table, $payload);
    }

    protected function backfill_step_audit_from_approvals($pr_id)
    {
        $table = db_prefix() . 'pr_step_audit';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr_id)->count_all_results($table) > 0) {
            return;
        }

        $step_ids = [];
        foreach ($this->get_pr_workflow_steps((int) $pr_id) as $step) {
            $step_ids[$step->step_code] = (int) $step->id;
        }

        foreach ($this->facade->get_approval_history((int) $pr_id) as $approval) {
            $step_code = $this->map_legacy_stage_to_workflow_step((int) $approval->stage);
            if (!$step_code || empty($step_ids[$step_code])) {
                continue;
            }

            $to_status = $approval->action === 'approved'
                ? 'completed'
                : ($approval->action === 'returned' ? 'returned' : ($approval->action === 'rejected' ? 'rejected' : 'completed'));

            $this->db->insert($table, [
                'pr_id'            => (int) $pr_id,
                'workflow_step_id' => (int) $step_ids[$step_code],
                'staff_id'         => !empty($approval->staff_id) ? (int) $approval->staff_id : null,
                'action'           => (string) $approval->action,
                'from_status'      => null,
                'to_status'        => $to_status,
                'remarks'          => trim((string) ($approval->comment ?? '')),
                'created_at'       => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function backfill_step_returns_from_approvals($pr_id)
    {
        $table = db_prefix() . 'pr_step_returns';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr_id)->count_all_results($table) > 0) {
            return;
        }

        $steps_by_code = [];
        foreach ($this->get_pr_workflow_steps((int) $pr_id) as $step) {
            $steps_by_code[$step->step_code] = $step;
        }

        foreach ($this->facade->get_approval_history((int) $pr_id) as $approval) {
            if ($approval->action !== 'returned') {
                continue;
            }

            $from_code = $this->map_legacy_stage_to_workflow_step((int) $approval->stage);
            $to_code   = $this->map_legacy_stage_to_workflow_step((int) ($approval->return_to_stage ?? 0));
            if (empty($steps_by_code[$from_code]) || empty($steps_by_code[$to_code])) {
                continue;
            }

            $this->db->insert($table, [
                'pr_id'                  => (int) $pr_id,
                'from_workflow_step_id'  => (int) $steps_by_code[$from_code]->id,
                'to_workflow_step_id'    => (int) $steps_by_code[$to_code]->id,
                'returned_by'            => (int) ($approval->staff_id ?? 0),
                'reason'                 => trim((string) ($approval->comment ?? 'Legacy return entry')),
                'created_at'             => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function backfill_activity_log_from_legacy_data($pr)
    {
        $table = db_prefix() . 'pr_activity_log';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr->id)->count_all_results($table) > 0) {
            return;
        }

        $this->db->insert($table, [
            'pr_id'         => (int) $pr->id,
            'step_id'       => null,
            'actor_user_id' => (int) ($pr->staff_id ?? 0),
            'actor_role'    => 'ROLE_END_USER',
            'entry_type'    => 'system',
            'message'       => 'Purchase Request created from approved PPMP.',
            'created_at'    => !empty($pr->created_at) ? $pr->created_at : date('Y-m-d H:i:s'),
        ]);

        foreach ($this->facade->get_approval_history((int) $pr->id) as $approval) {
            $action_label = ucfirst((string) $approval->action);
            $message      = $action_label . ' at ' . $this->get_legacy_stage_role_label((int) $approval->stage);
            if (!empty($approval->comment)) {
                $message .= ': ' . trim((string) $approval->comment);
            }

            $this->db->insert($table, [
                'pr_id'         => (int) $pr->id,
                'step_id'       => null,
                'actor_user_id' => (int) ($approval->staff_id ?? 0),
                'actor_role'    => $this->facade->get_primary_pr_role_code((int) ($approval->staff_id ?? 0), (int) $pr->id),
                'entry_type'    => $approval->action === 'returned' ? 'return' : ($approval->action === 'approved' ? 'step_advance' : 'system'),
                'message'       => $message,
                'created_at'    => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function find_legacy_approval_time(array $approvals, $stage, $action)
    {
        foreach ($approvals as $approval) {
            if ((int) $approval->stage === (int) $stage && (string) $approval->action === (string) $action) {
                return $approval->created_at;
            }
        }

        return null;
    }

    protected function map_legacy_stage_to_workflow_step($stage)
    {
        $map = [
            PR_STAGE_DRAFT     => 'pr_draft',
            PR_STAGE_DEPT_HEAD => 'dept_head_review',
            PR_STAGE_BAC_REVIEW => 'bac_review',
        ];

        return $map[(int) $stage] ?? null;
    }

    protected function get_legacy_stage_role_label($stage)
    {
        $map = [
            PR_STAGE_DRAFT      => 'Draft',
            PR_STAGE_DEPT_HEAD  => 'Department Head Review',
            PR_STAGE_BAC_REVIEW => 'BAC Secretariat Review',
            PR_STAGE_COMPLETED  => 'Completed',
        ];

        return $map[(int) $stage] ?? 'Workflow Stage';
    }

    // ---------------------------------------------------------------------------
    // Step control helpers
    // ---------------------------------------------------------------------------

    protected function rewind_current_step_if_prerequisite_incomplete($pr_id, $target_step_code, array $downstream_step_codes, $is_ready, $staff_id = null, $remarks = '')
    {
        if ($is_ready) {
            return false;
        }

        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current || !in_array((string) $current->step_code, $downstream_step_codes, true)) {
            return false;
        }

        $target = $this->db->where('pr_id', (int) $pr_id)
            ->where('step_code', (string) $target_step_code)
            ->get(db_prefix() . 'pr_workflow_steps')
            ->row_object();

        if (!$target) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->where('id', (int) $current->id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'status'       => 'pending',
                'completed_at' => null,
                'updated_at'   => $now,
            ]);

        $this->db->where('id', (int) $target->id)
            ->update(db_prefix() . 'pr_workflow_steps', [
                'status'       => 'current',
                'completed_at' => null,
                'activated_at' => $now,
                'updated_at'   => $now,
            ]);

        if ($staff_id) {
            $this->facade->add_activity_log(
                (int) $pr_id,
                (int) $target->id,
                (int) $staff_id,
                $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
                'system',
                $target->step_label . ': Re-opened because ' . trim((string) $remarks)
            );
        }

        return true;
    }

    protected function complete_workflow_step_if_current($pr_id, $step_code, $staff_id = null, $remarks = '')
    {
        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current || $current->step_code !== (string) $step_code) {
            return false;
        }

        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            $assigned  = array_map('intval', (array) ($current->assigned_user_ids ?? []));
            $staff_id  = !empty($assigned) ? (int) $assigned[0] : 0;
        }

        $this->mark_step_as_completed((int) $pr_id, (string) $step_code, $staff_id, 'record_sync', $remarks);
        $this->activate_next_pending_step((int) $pr_id);

        return true;
    }

    protected function auto_complete_notification_steps($pr_id, $staff_id = null, $philgeps_ready = true)
    {
        $current = $this->get_current_workflow_step((int) $pr_id);
        if (!$current) {
            return false;
        }

        if ($current->step_code !== 'cashiers_office') {
            return false;
        }

        if (!$philgeps_ready) {
            return false;
        }

        $actor_id = (int) $staff_id;
        if ($actor_id <= 0) {
            $assigned_ids = array_map('intval', (array) ($current->assigned_user_ids ?? []));
            $actor_id     = !empty($assigned_ids) ? (int) $assigned_ids[0] : 0;
        }

        $message = "Cashier's Office notified for cheque preparation.";
        if (!$this->facade->activity_log_contains_message((int) $pr_id, $message)) {
            $this->facade->add_activity_log(
                (int) $pr_id,
                (int) $current->id,
                $actor_id,
                $actor_id > 0 ? $this->facade->get_primary_pr_role_code($actor_id, (int) $pr_id) : 'ROLE_CASHIER',
                'system',
                $message
            );
        }

        $this->mark_workflow_step_status((int) $current->id, 'completed', $actor_id, 'Notification-only step auto-completed.', 'notification_sent');
        $this->activate_next_pending_step((int) $pr_id);

        return true;
    }
}
