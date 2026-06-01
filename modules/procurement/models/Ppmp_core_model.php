<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_core_model
 *
 * Handles core PPMP CRUD operations: create, read, update, delete, pagination,
 * cost center generation, payload validation, total recalculation, type normalisation,
 * and global activity logging.
 */
class Ppmp_core_model extends App_Model
{
    protected $ppmp_global_activity_prefix = 'PPMP';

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

    // ─── Type helpers ─────────────────────────────────────────────

    /**
     * Normalises a raw PPMP type string to either PPMP_TYPE_SUPPLEMENTAL or PPMP_TYPE_COMMON.
     * Treats 'special' as an alias for supplemental.
     * @param string $type
     * @return string
     */
    public function normalize_ppmp_type($type)
    {
        $type = strtolower(trim((string) $type));
        if ($type === 'special' || $type === PPMP_TYPE_SUPPLEMENTAL) {
            return PPMP_TYPE_SUPPLEMENTAL;
        }

        return $type === PPMP_TYPE_COMMON ? PPMP_TYPE_COMMON : PPMP_TYPE_SUPPLEMENTAL;
    }

    /**
     * Returns the human-readable label for a PPMP type (localised string).
     * @param string $type
     * @return string
     */
    public function get_ppmp_type_label($type)
    {
        $normalized = $this->normalize_ppmp_type($type);
        if ($normalized === PPMP_TYPE_COMMON) {
            return _l('procurement_ppmp_type_common');
        }

        return _l('procurement_ppmp_type_supplemental');
    }

    // ─── Staff department resolution ─────────────────────────────

    /**
     * Resolves the procurement department for a requestor by looking up their active office
     * assignment in pr_staff_office_assignments. Returns a success array with department_id,
     * office_id, and role_code, or a failure array with an error message.
     * @param int $staff_id
     * @return array{success: bool, department_id?: int, department_name?: string, office_id?: int, office_name?: string, role_code?: string, message?: string}
     */
    public function get_staff_department_resolution($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [
                'success' => false,
                'message' => 'Unable to resolve the requestor department.',
            ];
        }

        if (
            !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')
            || !$this->db->table_exists(db_prefix() . 'pr_offices')
        ) {
            return [
                'success' => false,
                'message' => 'The requestor office hierarchy tables are not available.',
            ];
        }

        $today = date('Y-m-d');
        $rows = $this->db->select('o.department_id, d.name AS department_name, a.office_id, o.office_name, a.hierarchy_role_code', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'inner')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = o.department_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->where('a.can_be_requestor', 1)
            ->group_start()
                ->where('a.effective_from IS NULL', null, false)
                ->or_where('a.effective_from <=', $today)
            ->group_end()
            ->group_start()
                ->where('a.effective_to IS NULL', null, false)
                ->or_where('a.effective_to >=', $today)
            ->group_end()
            ->where('o.department_id IS NOT NULL', null, false)
            ->order_by('a.id', 'ASC')
            ->get()
            ->result_array();

        if (empty($rows)) {
            return [
                'success' => false,
                'message' => 'No active requestor office assignment with a procurement department mapping is available for this user.',
            ];
        }

        $department_ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'department_id')))));
        if (count($department_ids) > 1) {
            return [
                'success' => false,
                'message' => 'Multiple active requestor office assignments map to different departments. Please ask an administrator to clean up the hierarchy assignments first.',
            ];
        }

        $row = $rows[0];

        return [
            'success' => true,
            'department_id' => (int) ($row['department_id'] ?? 0),
            'department_name' => (string) ($row['department_name'] ?? ''),
            'office_id' => (int) ($row['office_id'] ?? 0),
            'office_name' => (string) ($row['office_name'] ?? ''),
            'role_code' => (string) ($row['hierarchy_role_code'] ?? ''),
        ];
    }

    // ─── Cost center ──────────────────────────────────────────────

    /**
     * Returns a preview of what the next cost center string would be for a given department,
     * without collision-detection (intended for UI display only, not for insertion).
     * @param int    $department_id
     * @param string $department_name  Fallback when the department has no stored abbreviation.
     * @return string
     */
    public function preview_next_cost_center($department_id, $department_name = '')
    {
        $department_id = (int) $department_id;
        $abbr = $this->facade->ensure_department_abbreviation($department_id, $department_name);
        $table = db_prefix() . 'procurement_ppmp';
        $seq = (int) ($this->db->select('COUNT(*) AS total', false)->get($table)->row()->total ?? 0) + 1;

        return str_pad((string) $seq, 5, '0', STR_PAD_LEFT) . '-' . strtoupper($abbr);
    }

    /**
     * Generates a unique cost center code for a department, retrying with incremented sequences
     * until a value not already present in procurement_ppmp is found.
     * @param int    $department_id
     * @param string $department_name
     * @return string  Format: {zero-padded seq}-{DEPT_ABBR}
     */
    protected function generate_unique_cost_center($department_id, $department_name = '')
    {
        $department_id = (int) $department_id;
        $abbr = $this->facade->ensure_department_abbreviation($department_id, $department_name);
        $table = db_prefix() . 'procurement_ppmp';
        $seq = (int) ($this->db->select('COUNT(*) AS total', false)->get($table)->row()->total ?? 0) + 1;

        do {
            $cost_center = str_pad((string) $seq, 5, '0', STR_PAD_LEFT) . '-' . strtoupper($abbr);
            $exists = (int) $this->db->where('cost_center', $cost_center)->count_all_results($table);
            $seq++;
        } while ($exists > 0);

        return $cost_center;
    }

    // ─── Validation ───────────────────────────────────────────────

    /**
     * Validates that end_procurement is not before start_procurement.
     * Returns true when the dates are valid or absent, or an error string when invalid.
     * @param array $data
     * @return true|string
     */
    protected function validate_procurement_dates(array $data)
    {
        $start = trim((string) ($data['start_procurement'] ?? ''));
        $end = trim((string) ($data['end_procurement'] ?? ''));
        if ($start === '' || $end === '') {
            return true;
        }

        if (strtotime($end) < strtotime($start)) {
            return 'End procurement must not be earlier than start procurement.';
        }

        return true;
    }

    /**
     * Normalizes a money-like value into a fixed 2-decimal string for DECIMAL columns.
     * @param mixed $value
     * @return string
     */
    protected function normalize_money_value($value)
    {
        $raw = preg_replace('/[^0-9.\-]/', '', (string) $value);
        if ($raw === '' || $raw === '-' || $raw === '.' || $raw === '-.') {
            return '0.00';
        }

        return number_format((float) $raw, 2, '.', '');
    }

    protected function resolve_final_fund_source_id(array $data, $existing_ppmp = null)
    {
        $child_id = isset($data['fund_source_child_id']) && $data['fund_source_child_id'] !== '' ? (int) $data['fund_source_child_id'] : 0;
        if ($child_id > 0) {
            return $child_id;
        }

        $parent_id = isset($data['fund_source_parent_id']) && $data['fund_source_parent_id'] !== '' ? (int) $data['fund_source_parent_id'] : 0;
        if ($parent_id > 0) {
            return $parent_id;
        }

        if (isset($data['fund_source_id']) && $data['fund_source_id'] !== '') {
            return (int) $data['fund_source_id'];
        }

        return (int) ($existing_ppmp->fund_source_id ?? 0);
    }

    protected function validate_fund_source_selection(array $data, $existing_ppmp = null)
    {
        $parent_id = isset($data['fund_source_parent_id']) && $data['fund_source_parent_id'] !== '' ? (int) $data['fund_source_parent_id'] : 0;
        $child_id = isset($data['fund_source_child_id']) && $data['fund_source_child_id'] !== '' ? (int) $data['fund_source_child_id'] : 0;
        $fallback_id = isset($data['fund_source_id']) && $data['fund_source_id'] !== '' ? (int) $data['fund_source_id'] : 0;
        $final_id = $this->resolve_final_fund_source_id($data, $existing_ppmp);

        $fund_sources = $this->facade->get_fund_sources(false);
        $fund_map = [];
        $children_by_parent = [];
        foreach ($fund_sources as $source) {
            $source_id = (int) ($source['id'] ?? 0);
            $fund_map[$source_id] = $source;
            $source_parent_id = isset($source['parent_id']) && $source['parent_id'] !== null ? (int) $source['parent_id'] : 0;
            if ($source_parent_id > 0) {
                $children_by_parent[$source_parent_id][] = $source;
            }
        }

        if ($parent_id <= 0 && $child_id <= 0 && $fallback_id <= 0) {
            return [false, 'Source of Funds is required.', 0];
        }

        if ($parent_id > 0 && !isset($fund_map[$parent_id])) {
            return [false, 'Selected parent fund source is invalid.', 0];
        }

        if ($child_id > 0) {
            if (!isset($fund_map[$child_id])) {
                return [false, 'Selected child fund source is invalid.', 0];
            }
            $child_parent_id = (int) ($fund_map[$child_id]['parent_id'] ?? 0);
            if ($parent_id > 0 && $child_parent_id !== $parent_id) {
                return [false, 'Selected child fund source does not belong to the chosen parent fund.', 0];
            }
        }

        if ($parent_id > 0 && $child_id <= 0 && !empty($children_by_parent[$parent_id])) {
            return [false, 'Please select the child fund source for the chosen parent fund.', 0];
        }

        if ($final_id <= 0 || !isset($fund_map[$final_id])) {
            return [false, 'Source of Funds is required.', 0];
        }

        return [true, '', $final_id];
    }

    /**
     * Validates that the estimated budget does not exceed the current item total for an existing PPMP.
     * Returns true on pass or an error string on failure.
     * @param string $ppmp_type
     * @param float  $estimated_budget
     * @param int    $ppmp_id  When > 0, the existing item total is recalculated for comparison.
     * @return true|string
     */
    protected function validate_budget_against_items($ppmp_type, $estimated_budget, $ppmp_id = 0)
    {
        $estimated_budget = (float) $this->normalize_money_value($estimated_budget);
        $current_total = 0;
        $ppmp_id = (int) $ppmp_id;

        if ($ppmp_id > 0) {
            $current_total = (float) ($this->recalculate_total($ppmp_id) ?: 0);
        }

        if ($ppmp_id > 0 && $current_total > 0 && $estimated_budget > $current_total) {
            return 'Estimated budget cannot be greater than the total amount of the requested items.';
        }

        return true;
    }

    /**
     * Validates the full PPMP payload: resolves the requestor's department, checks procurement dates,
     * validates budget vs. item total, and generates a cost_center when creating.
     * Returns a success array with the enriched 'data' payload, or a failure array with 'message'.
     * @param array       $data
     * @param object|null $existing_ppmp  Provide when updating to retain immutable fields.
     * @return array{success: bool, data?: array, department_context?: array, message?: string}
     */
    public function validate_ppmp_payload(array $data, $existing_ppmp = null)
    {
        $staff_id = (int) ($data['staff_id'] ?? ($existing_ppmp->staff_id ?? 0));
        $department_resolution = $this->get_staff_department_resolution($staff_id);
        if (empty($department_resolution['success'])) {
            return [
                'success' => false,
                'message' => $department_resolution['message'] ?? 'Unable to resolve the requestor department.',
            ];
        }

        $date_validation = $this->validate_procurement_dates($data);
        if ($date_validation !== true) {
            return [
                'success' => false,
                'message' => $date_validation,
            ];
        }

        $budget_validation = $this->validate_budget_against_items(
            $data['ppmp_type'] ?? ($existing_ppmp->ppmp_type ?? PPMP_TYPE_SUPPLEMENTAL),
            $data['estimated_budget'] ?? ($existing_ppmp->estimated_budget ?? 0),
            (int) ($existing_ppmp->id ?? 0)
        );
        if ($budget_validation !== true) {
            return [
                'success' => false,
                'message' => $budget_validation,
            ];
        }
        list($fund_valid, $fund_message, $final_fund_source_id) = $this->validate_fund_source_selection($data, $existing_ppmp);
        if (!$fund_valid) {
            return [
                'success' => false,
                'message' => $fund_message,
            ];
        }

        $payload = $data;
        $payload['estimated_budget'] = $this->normalize_money_value($data['estimated_budget'] ?? ($existing_ppmp->estimated_budget ?? 0));
        $payload['department_id'] = (int) $department_resolution['department_id'];
        $payload['office_id'] = (int) ($existing_ppmp->office_id ?? 0) > 0
            ? (int) $existing_ppmp->office_id
            : (int) ($department_resolution['office_id'] ?? 0);
        $payload['department_name'] = (string) $department_resolution['department_name'];
        $payload['fund_source_id'] = (int) $final_fund_source_id;
        $payload['general_description_id'] = (int) ($data['general_description_id'] ?? 0);
        if ($payload['general_description_id'] <= 0) {
            $payload['general_description_id'] = !empty($existing_ppmp->general_description_id)
                ? (int) $existing_ppmp->general_description_id
                : (int) $this->facade->resolve_default_general_description_id($data['ppmp_type'] ?? ($existing_ppmp->ppmp_type ?? ''));
        }
        if (empty($existing_ppmp)) {
            $payload['cost_center'] = $this->generate_unique_cost_center(
                (int) $department_resolution['department_id'],
                (string) $department_resolution['department_name']
            );
        } else {
            $payload['cost_center'] = trim((string) ($existing_ppmp->cost_center ?? ''));
            if ($payload['cost_center'] === '') {
                $payload['cost_center'] = $this->generate_unique_cost_center(
                    (int) $department_resolution['department_id'],
                    (string) $department_resolution['department_name']
                );
            }
        }

        return [
            'success' => true,
            'data' => $payload,
            'department_context' => $department_resolution,
        ];
    }

    // ─── PPMP List query ──────────────────────────────────────────

    /**
     * Applies the main PPMP list SELECT / JOIN / WHERE clauses to the active query builder.
     * Supports filters: staff_id, staff_ids, department_id, current_stage, overall_status, ppmp_type,
     * vp_area, stage_in (array), is_submitted.
     * @param array $filters
     */
    public function build_ppmp_list_query($filters = [])
    {
        $this->sync_disabled_workflow_stages();

        $this->db->select('p.*,
            gd.name as general_description_name,
            cat.name as category_name,
            pt.name as project_type_name,
            pm.name as mode_of_procurement_name,
            fpm.name as final_mode_name,
            fs.name as fund_source_name,
            fs.code as fund_source_code,
            fs.parent_id as fund_source_parent_id,
            pfs.name as fund_source_parent_name,
            pfs.code as fund_source_parent_code,
            dept.name as department_name,
            CONCAT(s.firstname, " ", s.lastname) as staff_name');
        $this->db->from(db_prefix() . 'procurement_ppmp p');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = p.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_categories cat', 'cat.id = p.category_id', 'left');
        $this->db->join(db_prefix() . 'procurement_project_types pt', 'pt.id = p.project_type_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes pm', 'pm.id = p.mode_of_procurement_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes fpm', 'fpm.id = p.final_mode_of_procurement_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = p.fund_source_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources pfs', 'pfs.id = fs.parent_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments dept', 'dept.id = p.department_id', 'left');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = p.staff_id', 'left');

        if (!empty($filters['staff_id'])) {
            $this->db->where('p.staff_id', $filters['staff_id']);
        }
        if (!empty($filters['staff_ids']) && is_array($filters['staff_ids'])) {
            $this->db->where_in('p.staff_id', array_map('intval', $filters['staff_ids']));
        }
        if (!empty($filters['department_id'])) {
            $this->db->where('p.department_id', $filters['department_id']);
        }
        if (!empty($filters['current_stage'])) {
            $this->db->where('p.current_stage', $filters['current_stage']);
        }
        if (!empty($filters['overall_status'])) {
            $this->db->where('p.overall_status', $filters['overall_status']);
        }
        if (!empty($filters['ppmp_type'])) {
            $this->db->where('p.ppmp_type', $filters['ppmp_type']);
        }
        if (!empty($filters['vp_area'])) {
            $this->db->where('dept.vp_area', $filters['vp_area']);
        }
        if (!empty($filters['stage_in']) && is_array($filters['stage_in'])) {
            $this->db->where_in('p.current_stage', array_map('intval', $filters['stage_in']));
        }
        if (isset($filters['is_submitted'])) {
            $this->db->where('p.is_submitted', (int) $filters['is_submitted']);
        }
    }

    protected function sync_disabled_workflow_stages()
    {
        $disabled_stage_targets = [];

        if (!procurement_ppmp_stage_enabled(PPMP_STAGE_VP_RECOMMENDING)) {
            $disabled_stage_targets[PPMP_STAGE_VP_RECOMMENDING] = procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT)
                ? PPMP_STAGE_PRESIDENT
                : PPMP_STAGE_COMPLETED;
        }
        if (!procurement_ppmp_stage_enabled(PPMP_STAGE_PRESIDENT)) {
            $disabled_stage_targets[PPMP_STAGE_PRESIDENT] = PPMP_STAGE_COMPLETED;
        }

        if (empty($disabled_stage_targets)) {
            return;
        }

        foreach ($disabled_stage_targets as $disabled_stage => $target_stage) {
            $rows = $this->db->select('id, current_stage')
                ->where('current_stage', (int) $disabled_stage)
                ->where('overall_status', PPMP_STATUS_PENDING)
                ->get(db_prefix() . 'procurement_ppmp')
                ->result();

            if (empty($rows)) {
                continue;
            }

            $this->db->where('current_stage', (int) $disabled_stage)
                ->where('overall_status', PPMP_STATUS_PENDING)
                ->update(db_prefix() . 'procurement_ppmp', ['current_stage' => (int) $target_stage]);

            foreach ($rows as $row) {
                $this->facade->log_global_ppmp_activity(
                    (int) $row->id,
                    strtolower(procurement_get_stage_label((int) $disabled_stage)) . ' was disabled in Procurement Settings and the workflow auto-advanced to ' . procurement_get_stage_label((int) $target_stage) . '.'
                );
            }
        }
    }

    /**
     * Applies an ORDER BY clause to the active query builder based on a sort key string.
     * Supported keys: created_asc, created_desc (default), budget_asc, budget_desc,
     * requestor_asc, department_asc, stage_asc, status_asc.
     * @param string $sort
     */
    protected function apply_ppmp_sort($sort)
    {
        switch ($sort) {
            case 'created_asc':
                $this->db->order_by('p.created_at', 'ASC');
                break;
            case 'budget_desc':
                $this->db->order_by('COALESCE(NULLIF(p.total_amount, 0), p.estimated_budget, 0)', 'DESC', false);
                break;
            case 'budget_asc':
                $this->db->order_by('COALESCE(NULLIF(p.total_amount, 0), p.estimated_budget, 0)', 'ASC', false);
                break;
            case 'requestor_asc':
                $this->db->order_by('s.firstname', 'ASC');
                $this->db->order_by('s.lastname', 'ASC');
                break;
            case 'department_asc':
                $this->db->order_by('dept.name', 'ASC');
                break;
            case 'stage_asc':
                $this->db->order_by('p.current_stage', 'ASC');
                break;
            case 'status_asc':
                $this->db->order_by('p.overall_status', 'ASC');
                break;
            case 'created_desc':
            default:
                $this->db->order_by('p.created_at', 'DESC');
                break;
        }
    }

    // ─── PPMP CRUD ────────────────────────────────────────────────

    /**
     * Returns a single PPMP object when $id is given, or a full list array when $id is empty.
     * For supplemental PPMPs, syncs the unresolved item summary before returning the row.
     * Filters support the same keys as build_ppmp_list_query.
     * @param int|string $id       Leave empty for list.
     * @param array      $filters
     * @return object|array|null
     */
    public function get_ppmp($id = '', $filters = [])
    {
        $this->build_ppmp_list_query($filters);

        if ($id !== '') {
            $this->db->where('p.id', $id);
            $row = $this->db->get()->row();
            if ($row && $this->normalize_ppmp_type($row->ppmp_type ?? '') === PPMP_TYPE_SUPPLEMENTAL) {
                $this->facade->sync_ppmp_unresolved_item_summary((int) $row->id);
                $this->build_ppmp_list_query($filters);
                $this->db->where('p.id', $id);
                $row = $this->db->get()->row();
            }
            return $row;
        }
        $this->apply_ppmp_sort('created_desc');
        return $this->db->get()->result_array();
    }

    /**
     * Lightweight owned-PPMP counter for menu badges without loading joined list rows.
     */
    public function count_owned_ppmp($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return 0;
        }

        // Green sidebar badges should highlight active owned PPMPs only, excluding completed workflow records.
        return (int) $this->db
            ->where('staff_id', $staff_id)
            ->where('current_stage !=', PPMP_STAGE_COMPLETED)
            ->count_all_results(db_prefix() . 'procurement_ppmp');
    }

    /**
     * Returns a paginated slice of PPMP rows, applying the given filters and sort.
     * @param array  $filters
     * @param int    $page
     * @param int    $per_page
     * @param string $sort     Sort key; see apply_ppmp_sort() for supported values.
     * @return array{rows: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function get_ppmp_paginated($filters = [], $page = 1, $per_page = 10, $sort = 'created_desc')
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->build_ppmp_list_query($filters);
        $total = $this->db->count_all_results('', false);
        $this->apply_ppmp_sort($sort);
        $this->db->limit($per_page, $offset);
        $rows = $this->db->get()->result_array();

        return [
            'rows' => $rows,
            'total' => (int) $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => max(1, (int) ceil($total / $per_page)),
        ];
    }

    /**
     * Returns an array of PPMP_STAGE_* constants that represent stages pending action for the
     * given staff member, derived from their active role types.
     * @param int $staff_id
     * @return int[]
     */
    public function get_pending_stage_filters_for_staff($staff_id)
    {
        $roles = $this->facade->get_staff_roles($staff_id);
        if (empty($roles) && !is_admin()) {
            return [];
        }

        $role_types = array_column($roles, 'role_type');
        $stage_map = [
            'dept_head' => PPMP_STAGE_DEPT_HEAD,
            'bac_secretariat' => [PPMP_STAGE_BAC_SECRETARIAT],
            'fund_verification' => PPMP_STAGE_FUND_VERIFICATION,
            'fms' => PPMP_STAGE_FMS,
            'vp_admin' => PPMP_STAGE_VP_RECOMMENDING,
            'vp_academic' => PPMP_STAGE_VP_RECOMMENDING,
            'vp_business' => PPMP_STAGE_VP_RECOMMENDING,
            'vp_research' => PPMP_STAGE_VP_RECOMMENDING,
            'president' => PPMP_STAGE_PRESIDENT,
        ];

        $stages = [];
        foreach ($role_types as $rt) {
            if (!isset($stage_map[$rt])) {
                continue;
            }
            $mapped = $stage_map[$rt];
            $stages = array_merge($stages, is_array($mapped) ? $mapped : [$mapped]);
        }

        $stages = array_values(array_unique(array_map('intval', $stages)));

        return array_values(array_filter($stages, function ($stage_id) {
            return procurement_ppmp_stage_enabled((int) $stage_id);
        }));
    }

    /**
     * Validates the payload and creates a new PPMP in draft state. Syncs the project title catalog
     * and logs the creation activity. Returns success/ppmp_id/message array.
     * @param array $data  Must include staff_id, ppmp_type, project_purpose, and all required fields.
     * @return array{success: bool, ppmp_id: int, message: string}
     */
    public function create_ppmp($data)
    {
        $validation = $this->validate_ppmp_payload($data);
        if (empty($validation['success'])) {
            return [
                'success' => false,
                'message' => $validation['message'] ?? _l('procurement_error_occurred'),
            ];
        }
        $data = $validation['data'];

        $insert = [
            'ppmp_type'              => $this->normalize_ppmp_type($data['ppmp_type'] ?? ''),
            'staff_id'               => $data['staff_id'],
            'department_id'          => isset($data['department_id']) ? $data['department_id'] : null,
            'office_id'              => isset($data['office_id']) ? (int) $data['office_id'] : null,
            'cost_center'            => isset($data['cost_center']) ? $data['cost_center'] : null,
            'project_purpose'        => $data['project_purpose'],
            'general_description_id' => $data['general_description_id'],
            'category_id'            => $data['category_id'],
            'project_type_id'        => $data['project_type_id'],
            'mode_of_procurement_id' => $data['mode_of_procurement_id'],
            'pre_procurement_conference' => $data['pre_procurement_conference'],
            'start_procurement'      => $data['start_procurement'],
            'end_procurement'        => $data['end_procurement'],
            'expected_delivery'      => $data['expected_delivery'],
            'fund_source_id'         => $data['fund_source_id'],
            'estimated_budget'       => $this->normalize_money_value($data['estimated_budget'] ?? 0),
            'current_stage'          => PPMP_STAGE_DRAFT,
            'overall_status'         => PPMP_STATUS_PENDING,
        ];

        $this->db->insert(db_prefix() . 'procurement_ppmp', $insert);
        $ppmp_id = $this->db->insert_id();

        if ($ppmp_id) {
            $this->facade->sync_project_title_catalog($data);
            $this->log_global_ppmp_activity((int) $ppmp_id, 'created.');
        }

        return [
            'success' => $ppmp_id > 0,
            'ppmp_id' => (int) $ppmp_id,
            'message' => $ppmp_id ? '' : _l('procurement_error_occurred'),
        ];
    }

    /**
     * Validates the payload and updates the allowed fields of an existing PPMP. Syncs the project
     * title catalog and logs the update. Returns success/message array.
     * @param int   $id
     * @param array $data
     * @return array{success: bool, message: string}
     */
    public function update_ppmp($id, $data)
    {
        $existing = $this->get_ppmp((int) $id);
        if (!$existing) {
            return ['success' => false, 'message' => _l('procurement_not_found')];
        }

        $data['staff_id'] = (int) ($existing->staff_id ?? 0);
        $validation = $this->validate_ppmp_payload($data, $existing);
        if (empty($validation['success'])) {
            return [
                'success' => false,
                'message' => $validation['message'] ?? _l('procurement_error_occurred'),
            ];
        }
        $data = $validation['data'];
        $update = [];
        $allowed = [
            'project_purpose', 'general_description_id', 'category_id',
            'project_type_id', 'mode_of_procurement_id', 'pre_procurement_conference',
            'start_procurement', 'end_procurement', 'expected_delivery',
            'fund_source_id', 'estimated_budget', 'department_id',
            'fund_source_parent_id', 'fund_source_child_id',
        ];

        foreach ($allowed as $field) {
            if (isset($data[$field])) {
                $update[$field] = $data[$field];
            }
        }
        unset($update['fund_source_parent_id'], $update['fund_source_child_id']);

        if (!empty($update)) {
            $this->db->where('id', $id);
            $this->db->update(db_prefix() . 'procurement_ppmp', $update);
            $this->facade->sync_project_title_catalog($data);
            log_activity('PPMP Request Updated [ID: ' . $id . ']');
            return ['success' => true, 'message' => ''];
        }

        return ['success' => false, 'message' => 'No changes to save.'];
    }

    /**
     * Deletes a PPMP that is in returned+draft state: removes items, their attachments, PPMP-level
     * attachments, comments, and approval rows before deleting the PPMP row itself.
     * Returns false when the PPMP is not found or not in a deletable state.
     * @param int $id
     * @return bool
     */
    public function delete_ppmp($id)
    {
        $ppmp = $this->get_ppmp($id);
        if (!$ppmp || $ppmp->current_stage != PPMP_STAGE_DRAFT || $ppmp->overall_status != PPMP_STATUS_RETURNED) {
            return false;
        }

        $items = $this->facade->get_ppmp_items($id);
        foreach ($items as $item) {
            $this->facade->delete_ppmp_item_attachments_for_item((int) ($item['id'] ?? 0));
        }
        $this->db->where('ppmp_id', $id)->delete(db_prefix() . 'procurement_ppmp_items');
        $this->db->where('ppmp_id', $id)->delete(db_prefix() . 'procurement_ppmp_common_items');

        $attachments = $this->facade->get_attachments($id);
        foreach ($attachments as $att) {
            $path = FCPATH . 'uploads/procurement/' . $att['file_name'];
            if (file_exists($path)) {
                unlink($path);
            }
        }
        $this->db->where('ppmp_id', $id)->delete(db_prefix() . 'procurement_ppmp_attachments');
        $this->db->where('ppmp_id', $id)->delete(db_prefix() . 'procurement_ppmp_comments');
        $this->db->where('ppmp_id', $id)->delete(db_prefix() . 'procurement_ppmp_approvals');
        $this->db->where('id', $id)->delete(db_prefix() . 'procurement_ppmp');

        log_activity('PPMP Request Deleted [ID: ' . $id . ']');
        return true;
    }

    /**
     * Sums the total_price of all items (CSE or supplemental, based on ppmp_type) and writes the
     * result to procurement_ppmp.total_amount. Returns the new total, or false when the PPMP is not found.
     * @param int $ppmp_id
     * @return float|false
     */
    public function recalculate_total($ppmp_id)
    {
        $ppmp = $this->get_ppmp($ppmp_id);
        if (!$ppmp) return false;

        $total = 0;
        if ($ppmp->ppmp_type === PPMP_TYPE_COMMON) {
            $this->db->select_sum('total_price');
            $this->db->where('ppmp_id', $ppmp_id);
            $row = $this->db->get(db_prefix() . 'procurement_ppmp_common_items')->row();
            $total = $row ? round((float) $row->total_price, 2) : 0;
        } else {
            $this->db->select_sum('total_price');
            $this->db->where('ppmp_id', $ppmp_id);
            $row = $this->db->get(db_prefix() . 'procurement_ppmp_items')->row();
            $total = $row ? round((float) $row->total_price, 2) : 0;
        }

        $normalized_total = $this->normalize_money_value($total);

        $this->db->where('id', $ppmp_id);
        $this->db->update(db_prefix() . 'procurement_ppmp', [
            'total_amount' => $normalized_total,
            'estimated_budget' => $normalized_total,
        ]);
        return (float) $normalized_total;
    }

    // ─── Activity & reference ────────────────────────────────────

    /**
     * Returns the display reference string for a PPMP: the control_number when assigned,
     * or 'PPMP #N' as a fallback.
     * @param object|null $ppmp
     * @return string
     */
    public function get_ppmp_reference_label($ppmp)
    {
        if (!$ppmp) {
            return 'PPMP';
        }

        $control_number = trim((string) ($ppmp->control_number ?? ''));
        if ($control_number !== '') {
            return $control_number;
        }

        return 'PPMP #' . (int) ($ppmp->id ?? 0);
    }

    /**
     * Writes a global CI activity log entry prefixed with the PPMP's reference label.
     * Does nothing when the PPMP is not found.
     * @param int    $ppmp_id
     * @param string $message  Short description of the action (e.g. 'created.', 'approved at…').
     */
    public function log_global_ppmp_activity($ppmp_id, $message)
    {
        $ppmp = $this->get_ppmp((int) $ppmp_id);
        if (!$ppmp) {
            return;
        }

        log_activity($this->ppmp_global_activity_prefix . ' ' . $this->get_ppmp_reference_label($ppmp) . ': ' . trim((string) $message));
    }
}
