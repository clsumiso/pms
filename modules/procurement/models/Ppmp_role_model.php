<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_role_model
 *
 * Handles procurement roles, delegations, all permission checks (can_*),
 * staff capability queries, and stage-filtered PPMP views for staff.
 */
class Ppmp_role_model extends App_Model
{
    /** @var Procurement_model */
    protected $facade;

    /** @var array Per-request cache: staff_id → roles array */
    private $runtime_staff_roles_cache = [];

    public function __construct()
    {
        parent::__construct();
    }

    public function set_facade($facade)
    {
        $this->facade = $facade;
    }

    /** Clears the per-request staff roles cache. */
    public function clear_runtime_cache($ppmp_id = null)
    {
        $this->runtime_staff_roles_cache = [];
    }

    // ─── Roles ───────────────────────────────────────────────────

    /**
     * Returns procurement role rows joined with staff and department data, with permissions normalised.
     * Supports filters: role_type, staff_id, is_active, staff_active.
     * @param array $filters
     * @return array
     */
    public function get_roles($filters = [])
    {
        $this->db->select('r.*, CONCAT(s.firstname, " ", s.lastname) as staff_name, s.email, s.active as staff_account_active, dept.name as department_name');
        $this->db->from(db_prefix() . 'procurement_roles r');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = r.staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments dept', 'dept.id = r.department_id', 'left');

        if (!empty($filters['role_type'])) {
            $this->db->where('r.role_type', $filters['role_type']);
        }
        if (!empty($filters['staff_id'])) {
            $this->db->where('r.staff_id', $filters['staff_id']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('r.is_active', $filters['is_active']);
        }
        if (isset($filters['staff_active']) && $filters['staff_active'] !== '') {
            $this->db->where('s.active', (int) $filters['staff_active']);
        }

        $roles = $this->db->get()->result_array();

        foreach ($roles as &$role) {
            $role['permissions'] = procurement_normalize_capabilities(isset($role['permissions']) ? $role['permissions'] : null, $role['role_type']);
        }

        return $roles;
    }

    /**
     * Returns all active role rows for a staff member with normalised permissions.
     * Results are cached per request to avoid repeated queries within a single page load.
     * @param int $staff_id
     * @return array
     */
    public function get_staff_roles($staff_id)
    {
        $staff_id = (int) $staff_id;
        if (isset($this->runtime_staff_roles_cache[$staff_id])) {
            return $this->runtime_staff_roles_cache[$staff_id];
        }
        $this->db->where('staff_id', $staff_id);
        $this->db->where('is_active', 1);
        $roles = $this->db->get(db_prefix() . 'procurement_roles')->result_array();

        foreach ($roles as &$role) {
            $role['permissions'] = procurement_normalize_capabilities(isset($role['permissions']) ? $role['permissions'] : null, $role['role_type']);
        }

        return $this->runtime_staff_roles_cache[$staff_id] = $roles;
    }

    /**
     * Returns a single procurement role row by its primary key with normalised permissions, or null.
     * @param int $id
     * @return array|null
     */
    public function get_role($id)
    {
        $this->db->where('id', $id);
        $role = $this->db->get(db_prefix() . 'procurement_roles')->row_array();
        if ($role) {
            $role['permissions'] = procurement_normalize_capabilities(isset($role['permissions']) ? $role['permissions'] : null, $role['role_type']);
        }
        return $role;
    }

    /**
     * Returns true when the staff member holds the given role type directly or via an active delegation
     * whose date range covers today.
     * @param int    $staff_id
     * @param string $role_type
     * @return bool
     */
    public function has_role($staff_id, $role_type)
    {
        $this->db->where('staff_id', $staff_id);
        $this->db->where('role_type', $role_type);
        $this->db->where('is_active', 1);
        $count = $this->db->count_all_results(db_prefix() . 'procurement_roles');

        if ($count > 0) return true;

        $today = date('Y-m-d');
        $this->db->where('delegate_staff_id', $staff_id);
        $this->db->where('role_type', $role_type);
        $this->db->where('is_active', 1);
        $this->db->where('date_from <=', $today);
        $this->db->where('date_to >=', $today);
        $count = $this->db->count_all_results(db_prefix() . 'procurement_delegations');

        return $count > 0;
    }

    /**
     * Inserts a new active role assignment for a staff member with normalised permissions.
     * @param array $data  Must include staff_id, role_type; optionally department_id, permissions, assigned_by.
     * @return int  New role row ID.
     */
    public function assign_role($data)
    {
        $permissions = procurement_normalize_capabilities(isset($data['permissions']) ? $data['permissions'] : null, $data['role_type']);
        $this->db->insert(db_prefix() . 'procurement_roles', [
            'staff_id'      => $data['staff_id'],
            'role_type'     => $data['role_type'],
            'department_id' => isset($data['department_id']) ? $data['department_id'] : null,
            'permissions'   => json_encode($permissions),
            'is_active'     => 1,
            'assigned_by'   => isset($data['assigned_by']) ? $data['assigned_by'] : get_staff_user_id(),
        ]);
        return $this->db->insert_id();
    }

    /**
     * Updates the role type, department, permissions, and active status of an existing role row.
     * @param int   $id
     * @param array $data  Must include role_type; optionally department_id, permissions, is_active.
     * @return bool
     */
    public function update_role($id, $data)
    {
        $update = [
            'role_type'     => $data['role_type'],
            'department_id' => isset($data['department_id']) && $data['department_id'] !== '' ? $data['department_id'] : null,
            'permissions'   => json_encode(procurement_normalize_capabilities(isset($data['permissions']) ? $data['permissions'] : null, $data['role_type'])),
            'is_active'     => isset($data['is_active']) ? (int) $data['is_active'] : 1,
        ];

        $this->db->where('id', $id)->update(db_prefix() . 'procurement_roles', $update);
        return $this->db->affected_rows() >= 0;
    }

    /**
     * Hard-deletes a procurement role row by its primary key.
     * @param int $id
     * @return bool  True when a row was deleted.
     */
    public function remove_role($id)
    {
        $this->db->where('id', $id)->delete(db_prefix() . 'procurement_roles');
        return $this->db->affected_rows() > 0;
    }

    // ─── Capability checks ───────────────────────────────────────

    /**
     * Returns true when the staff member's active roles include the given capability.
     * Admins always pass. Optionally restricts the role lookup to specific role_types.
     * @param int      $staff_id
     * @param string   $capability
     * @param string[] $role_types  When non-empty, only roles matching these types are checked.
     * @return bool
     */
    public function staff_has_capability($staff_id, $capability, $role_types = [])
    {
        if (is_admin()) {
            return true;
        }

        $roles = $this->get_staff_roles($staff_id);
        foreach ($roles as $role) {
            if (!empty($role_types) && !in_array($role['role_type'], (array) $role_types)) {
                continue;
            }

            if (in_array($capability, $role['permissions'])) {
                return true;
            }
        }

        return false;
    }

    /**
     * Returns true when the staff member has at least one capability or role that grants access
     * to the procurement module. Admins always pass.
     * @param int $staff_id
     * @return bool
     */
    public function can_access_module($staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $checks = ['view', 'view_own', 'create', 'approve', 'create_pr'];
        foreach ($checks as $capability) {
            if ($this->staff_has_capability($staff_id, $capability)) {
                return true;
            }
        }

        return count($this->get_staff_roles($staff_id)) > 0;
    }

    /**
     * Returns true when the staff member may view the given PPMP (global 'view' capability or own PPMP
     * with 'view_own' capability). Admins always pass.
     * @param object $ppmp
     * @param int    $staff_id
     * @return bool
     */
    public function can_view_ppmp($ppmp, $staff_id)
    {
        if (is_admin()) {
            return true;
        }

        if ($this->staff_has_capability($staff_id, 'view')) {
            return true;
        }

        if ($ppmp->staff_id == $staff_id && $this->staff_has_capability($staff_id, 'view_own')) {
            return true;
        }

        return function_exists('pr_is_staff_end_user_delegate_for')
            && pr_is_staff_end_user_delegate_for((int) $staff_id, (int) ($ppmp->staff_id ?? 0));
    }

    /**
     * Returns true when the PPMP is fully approved and the staff member is a BAC secretariat.
     * Used to gate access to the printable PPMP view.
     * @param object|null $ppmp
     * @param int         $staff_id
     * @return bool
     */
    public function can_view_ppmp_printable($ppmp, $staff_id)
    {
        if (!$ppmp) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        if ((int) $ppmp->current_stage !== (int) PPMP_STAGE_COMPLETED || $ppmp->overall_status !== PPMP_STATUS_APPROVED) {
            return false;
        }

        return $this->has_role($staff_id, 'bac_secretariat');
    }

    /**
     * Returns true when the staff member has the 'create' capability or is an admin.
     * @param int $staff_id
     * @return bool
     */
    public function can_create_ppmp($staff_id)
    {
        return is_admin() || $this->staff_has_capability($staff_id, 'create');
    }

    /**
     * Returns true when the staff member owns the PPMP, has the 'edit' capability, and the PPMP
     * is in a draft or returned/rejected stage that allows editing.
     * @param object $ppmp
     * @param int    $staff_id
     * @return bool
     */
    public function can_edit_ppmp($ppmp, $staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $current_stage = (int) ($ppmp->current_stage ?? 0);
        $allowed_stage = in_array($current_stage, [PPMP_STAGE_DRAFT], true);
        $returned_to_requestor = in_array((string) ($ppmp->overall_status ?? ''), [PPMP_STATUS_RETURNED, PPMP_STATUS_REJECTED], true)
            && in_array($current_stage, [PPMP_STAGE_DRAFT, PPMP_STAGE_ENDUSER_SIGNED], true);

        return $ppmp->staff_id == $staff_id
            && $this->staff_has_capability($staff_id, 'edit')
            && ($allowed_stage || $returned_to_requestor);
    }

    /**
     * Returns true when the staff member owns the PPMP, it is in returned+draft state, and they
     * have the 'delete' capability.
     * @param object $ppmp
     * @param int    $staff_id
     * @return bool
     */
    public function can_delete_ppmp($ppmp, $staff_id)
    {
        return $ppmp->staff_id == $staff_id
            && $ppmp->overall_status == PPMP_STATUS_RETURNED
            && $ppmp->current_stage == PPMP_STAGE_DRAFT
            && $this->staff_has_capability($staff_id, 'delete');
    }

    /**
     * Check if staff can act on a PPMP at its current stage.
     */
    public function can_act_on_ppmp($ppmp, $staff_id)
    {
        if (is_admin()) return true;

        $stage = (int) $ppmp->current_stage;
        $is_owner = (int) ($ppmp->staff_id ?? 0) === (int) $staff_id;
        if ($is_owner && $stage === (int) PPMP_STAGE_ENDUSER_SIGNED) {
            return true;
        }

        if (!$this->staff_has_capability($staff_id, 'approve')) {
            return false;
        }

        $staff_roles = $this->get_staff_roles($staff_id);
        $role_types  = array_column($staff_roles, 'role_type');

        $stage_roles = [
            PPMP_STAGE_DRAFT           => ['end_user'],
            PPMP_STAGE_ENDUSER_SIGNED  => ['end_user'],
            PPMP_STAGE_DEPT_HEAD       => ['dept_head'],
            PPMP_STAGE_BAC_SECRETARIAT => ['bac_secretariat'],
            PPMP_STAGE_FUND_VERIFICATION => ['fund_verification'],
            PPMP_STAGE_FMS             => ['fms'],
            PPMP_STAGE_VP_RECOMMENDING => ['vp_admin', 'vp_academic', 'vp_business', 'vp_research'],
            PPMP_STAGE_BAC_FINAL       => ['bac_secretariat'],
            PPMP_STAGE_PRESIDENT       => ['president'],
        ];

        if (!isset($stage_roles[$stage])) return false;

        $required = $stage_roles[$stage];
        $has_role = !empty(array_intersect($role_types, $required));

        if ($has_role && $stage == PPMP_STAGE_VP_RECOMMENDING) {
            $dept = $this->db->where('id', $ppmp->department_id)->get(db_prefix() . 'procurement_departments')->row();
            if ($dept) {
                $vp_role_map = [
                    'Administration'          => 'vp_admin',
                    'Academic Affairs'        => 'vp_academic',
                    'Business Affairs'        => 'vp_business',
                    'Research and Extension'  => 'vp_research',
                ];
                $required_vp = isset($vp_role_map[$dept->vp_area]) ? $vp_role_map[$dept->vp_area] : '';
                return in_array($required_vp, $role_types);
            }
        }

        return $has_role;
    }

    /**
     * Check if a BAC officer (with approve capability) can skip VP or President stage.
     */
    public function can_bac_skip_stage($ppmp, $staff_id)
    {
        $skippable = [PPMP_STAGE_VP_RECOMMENDING, PPMP_STAGE_PRESIDENT];
        if (!in_array((int) $ppmp->current_stage, $skippable, true)) {
            return false;
        }
        if (!$this->has_role($staff_id, 'bac_secretariat')) {
            return false;
        }
        return $this->staff_has_capability($staff_id, 'approve', ['bac_secretariat']);
    }

    /**
     * Returns true when BAC Secretariat may still resolve lingering supplemental item reviews
     * after the PPMP has already moved beyond the original BAC Secretariat stage.
     */
    public function can_resolve_unresolved_supplemental_items($ppmp, $staff_id)
    {
        if (!$ppmp) {
            return false;
        }

        if (is_admin()) {
            return true;
        }

        if ($this->facade->normalize_ppmp_type($ppmp->ppmp_type ?? '') !== PPMP_TYPE_SUPPLEMENTAL) {
            return false;
        }

        if (!$this->has_role($staff_id, 'bac_secretariat')) {
            return false;
        }

        if (!$this->staff_has_capability($staff_id, 'approve', ['bac_secretariat'])) {
            return false;
        }

        $summary = $this->facade->get_ppmp_unresolved_review_summary((int) ($ppmp->id ?? 0));
        return !empty($summary['has_unresolved_items']);
    }

    // ─── Stage-filtered PPMP views ────────────────────────────────

    /**
     * Returns PPMPs visible to the given staff member based on their capabilities.
     * Mode 'auto': global view for admins/viewers, own-only for view_own, empty otherwise.
     * Mode 'own': forces own-only scope.
     * @param int    $staff_id
     * @param string $mode  'auto' or 'own'.
     * @return array
     */
    public function get_ppmp_for_staff($staff_id, $mode = 'auto')
    {
        if (is_admin()) {
            return $this->facade->get_ppmp();
        }

        if ($this->staff_has_capability($staff_id, 'view') || $this->staff_has_capability($staff_id, 'approve')) {
            return $this->facade->get_ppmp('', ['staff_ids' => $this->get_same_office_staff_ids($staff_id)]);
        }

        if ($mode === 'own' || $this->staff_has_capability($staff_id, 'view_own')) {
            return $this->facade->get_ppmp('', ['staff_id' => $staff_id]);
        }

        return [];
    }

    /**
     * Resolve the logged-in staff member's current office/department scope from the PR hierarchy tables
     * so PPMP listings can be restricted to the same organizational office for non-admin users.
     */
    protected function get_staff_visibility_scope($staff_id)
    {
        $staff_id = (int) $staff_id;
        $scope = [
            'staff_id' => $staff_id,
            'office_id' => 0,
            'department_id' => 0,
        ];

        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments') || !$this->db->table_exists(db_prefix() . 'pr_offices')) {
            return $scope;
        }

        $today = date('Y-m-d');
        $assignments_table = db_prefix() . 'pr_staff_office_assignments';
        $offices_table = db_prefix() . 'pr_offices';
        $sql = 'SELECT a.office_id, o.department_id
            FROM `' . $assignments_table . '` a
            LEFT JOIN `' . $offices_table . '` o ON o.id = a.office_id
            WHERE a.staff_id = ' . (int) $staff_id . '
              AND a.is_active = 1
              AND (a.effective_from IS NULL OR a.effective_from <= ' . $this->db->escape($today) . ')
              AND (a.effective_to IS NULL OR a.effective_to >= ' . $this->db->escape($today) . ')
            ORDER BY FIELD(a.hierarchy_role_code, \'vp_program\', \'director\', \'office_head\', \'focal_person\', \'staff\'), a.office_id ASC
            LIMIT 1';
        $row = $this->db->query($sql)->row_array();

        if ($row) {
            $scope['office_id'] = (int) ($row['office_id'] ?? 0);
            $scope['department_id'] = (int) ($row['department_id'] ?? 0);
        }

        return $scope;
    }

    /**
     * Build the list of requestor staff IDs that belong to the same active office as the current user.
     * Falls back to the same department, then the staff member alone, when hierarchy office data is unavailable.
     */
    protected function get_same_office_staff_ids($staff_id)
    {
        $scope = $this->get_staff_visibility_scope($staff_id);
        if ($scope['staff_id'] <= 0) {
            return [];
        }

        $today = date('Y-m-d');
        if ($scope['office_id'] > 0 && $this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            $assignments_table = db_prefix() . 'pr_staff_office_assignments';
            $sql = 'SELECT a.staff_id
                FROM `' . $assignments_table . '` a
                WHERE a.office_id = ' . (int) $scope['office_id'] . '
                  AND a.is_active = 1
                  AND (a.effective_from IS NULL OR a.effective_from <= ' . $this->db->escape($today) . ')
                  AND (a.effective_to IS NULL OR a.effective_to >= ' . $this->db->escape($today) . ')';
            $rows = $this->db->query($sql)->result_array();

            $staff_ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'staff_id')))));
            if (!empty($staff_ids)) {
                return $staff_ids;
            }
        }

        if ($scope['department_id'] > 0) {
            $ppmp_rows = $this->db->select('DISTINCT staff_id')
                ->from(db_prefix() . 'procurement_ppmp')
                ->where('department_id', (int) $scope['department_id'])
                ->get()
                ->result_array();
            $staff_ids = array_values(array_unique(array_filter(array_map('intval', array_column($ppmp_rows, 'staff_id')))));
            if (!empty($staff_ids)) {
                return $staff_ids;
            }
        }

        return [$scope['staff_id']];
    }

    /**
     * Returns submitted PPMPs that are pending action for the given staff member, filtered by the
     * stages their roles are assigned to action.
     * @param int $staff_id
     * @return array
     */
    public function get_pending_for_staff($staff_id)
    {
        $stages = $this->facade->get_pending_stage_filters_for_staff($staff_id);
        if (empty($stages) && !is_admin()) {
            return [];
        }

        $filters = ['is_submitted' => 1];
        if (!is_admin()) {
            $filters['stage_in'] = $stages;
        }
        $this->facade->build_ppmp_list_query($filters);
        $this->db->order_by('p.updated_at', 'DESC');
        return $this->db->get()->result_array();
    }

    // ─── Delegations ─────────────────────────────────────────────

    /**
     * Returns delegation rows joined with delegator and delegate names.
     * Supports filters: delegator_staff_id, staff_active.
     * @param array $filters
     * @return array
     */
    public function get_delegations($filters = [])
    {
        $this->db->select('d.*,
            CONCAT(s1.firstname, " ", s1.lastname) as delegator_name,
            CONCAT(s2.firstname, " ", s2.lastname) as delegate_name');
        $this->db->from(db_prefix() . 'procurement_delegations d');
        $this->db->join(db_prefix() . 'staff s1', 's1.staffid = d.delegator_staff_id', 'left');
        $this->db->join(db_prefix() . 'staff s2', 's2.staffid = d.delegate_staff_id', 'left');

        if (!empty($filters['delegator_staff_id'])) {
            $this->db->where('d.delegator_staff_id', $filters['delegator_staff_id']);
        }
        if (isset($filters['staff_active']) && $filters['staff_active'] !== '') {
            $this->db->where('s1.active', (int) $filters['staff_active']);
            $this->db->where('s2.active', (int) $filters['staff_active']);
        }

        $this->db->order_by('d.created_at', 'DESC');
        return $this->db->get()->result_array();
    }

    /**
     * Inserts a new active role delegation record.
     * @param array $data  Must include delegator_staff_id, delegate_staff_id, role_type, date_from, date_to.
     * @return int  New delegation ID.
     */
    public function create_delegation($data)
    {
        $this->db->insert(db_prefix() . 'procurement_delegations', [
            'delegator_staff_id' => $data['delegator_staff_id'],
            'delegate_staff_id'  => $data['delegate_staff_id'],
            'role_type'          => $data['role_type'],
            'date_from'          => $data['date_from'],
            'date_to'            => $data['date_to'],
            'reason'             => isset($data['reason']) ? $data['reason'] : '',
            'is_active'          => 1,
        ]);
        return $this->db->insert_id();
    }

    /**
     * Hard-deletes a delegation row by its primary key.
     * @param int $id
     * @return bool  True when a row was deleted.
     */
    public function delete_delegation($id)
    {
        $this->db->where('id', $id)->delete(db_prefix() . 'procurement_delegations');
        return $this->db->affected_rows() > 0;
    }
}
