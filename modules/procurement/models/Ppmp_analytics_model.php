<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_analytics_model
 *
 * Handles Annual Procurement Plan reporting, dashboard stats, and widget queries.
 * All queries are read-only aggregations over the procurement_ppmp table.
 */
class Ppmp_analytics_model extends App_Model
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

    /**
     * Resolve the logged-in staff member's active hierarchy assignment for dashboard/list visibility.
     * Non-admin PPMP analytics use this to constrain results to the same office whenever possible.
     */
    protected function get_staff_visibility_scope($staff_id)
    {
        $staff_id = (int) $staff_id;
        $scope = [
            'staff_id' => $staff_id,
            'office_id' => 0,
            'department_id' => 0,
            'restrict_to_self' => $staff_id > 0,
        ];

        if ($staff_id <= 0 || is_admin() || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments') || !$this->db->table_exists(db_prefix() . 'pr_offices')) {
            $scope['restrict_to_self'] = !is_admin() && $staff_id > 0;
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
            $scope['restrict_to_self'] = false;
        }

        return $scope;
    }

    /**
     * Apply office-aware requestor visibility filtering to a PPMP query.
     * The requestor's active hierarchy office is matched first; department/self fallbacks prevent empty dashboards.
     */
    protected function apply_ppmp_visibility_scope($staff_alias, $department_alias, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || is_admin()) {
            return;
        }

        $scope = $this->get_staff_visibility_scope($staff_id);
        if (!empty($scope['office_id']) && $this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            $today = date('Y-m-d');
            $subquery = '(SELECT 1 FROM ' . db_prefix() . 'pr_staff_office_assignments scope_a'
                . ' WHERE scope_a.staff_id = ' . $staff_alias
                . ' AND scope_a.office_id = ' . (int) $scope['office_id']
                . ' AND scope_a.is_active = 1'
                . ' AND (scope_a.effective_from IS NULL OR scope_a.effective_from <= ' . $this->db->escape($today) . ')'
                . ' AND (scope_a.effective_to IS NULL OR scope_a.effective_to >= ' . $this->db->escape($today) . ')'
                . ' LIMIT 1)';
            $this->db->where('EXISTS ' . $subquery, null, false);
            return;
        }

        if (!empty($scope['department_id'])) {
            $this->db->where($department_alias, (int) $scope['department_id']);
            return;
        }

        $this->db->where($staff_alias, $staff_id);
    }

    // ─── Annual Procurement Plan ──────────────────────────────────

    /**
     * Applies the base Annual Procurement Plan SELECT / JOIN / WHERE clauses to the active query builder.
     * Call one of the public wrappers (get_annual_procurement_plan, get_annual_procurement_plan_paginated,
     * get_widget_ppmp_paginated) to execute the query.
     * @param int|null  $year         Fiscal year; defaults to the current year.
     * @param int|null  $staff_id     When set, restricts rows to this requestor.
     * @param bool      $approved_only When true, only completed+approved PPMPs are included.
     * @param array     $filters      Optional status filter (overall_status key).
     */
    protected function annual_procurement_plan_query($year = null, $staff_id = null, $approved_only = true, $filters = [])
    {
        $year = $year ?: date('Y');
        $cost_expression = 'COALESCE(NULLIF(p.total_amount, 0), p.estimated_budget, 0)';

        $this->db->select('
            p.id,
            p.control_number,
            p.ppmp_type,
            p.project_purpose,
            p.estimated_budget,
            p.total_amount,
            p.completed_at,
            p.created_at,
            p.overall_status,
            p.current_stage,
            gd.name as general_description_name,
            cat.name as category_name,
            pt.name as project_type_name,
            COALESCE(fpm.name, pm.name) as mode_of_procurement_name,
            fs.name as fund_source_name,
            dept.name as department_name,
            dept.vp_area,
            CONCAT(req.firstname, " ", req.lastname) as requester_name,
            ' . $cost_expression . ' as app_total_cost,
            director_lookup.director_name as director_name
        ', false);
        $this->db->from(db_prefix() . 'procurement_ppmp p');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = p.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_categories cat', 'cat.id = p.category_id', 'left');
        $this->db->join(db_prefix() . 'procurement_project_types pt', 'pt.id = p.project_type_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes pm', 'pm.id = p.mode_of_procurement_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes fpm', 'fpm.id = p.final_mode_of_procurement_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = p.fund_source_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments dept', 'dept.id = p.department_id', 'left');
        $this->db->join(db_prefix() . 'staff req', 'req.staffid = p.staff_id', 'left');
        $this->db->join('(
            SELECT dr.department_id, GROUP_CONCAT(DISTINCT CONCAT(ds.firstname, " ", ds.lastname) SEPARATOR ", ") as director_name
            FROM ' . db_prefix() . 'procurement_roles dr
            LEFT JOIN ' . db_prefix() . 'staff ds ON ds.staffid = dr.staff_id
            WHERE dr.role_type = "dept_head" AND dr.is_active = 1
            GROUP BY dr.department_id
        ) director_lookup', 'director_lookup.department_id = p.department_id', 'left', false);
        $this->db->where('YEAR(COALESCE(p.completed_at, p.updated_at, p.created_at)) =', (int) $year, false);

        if ($approved_only) {
            $this->db->where('p.current_stage', PPMP_STAGE_COMPLETED);
            $this->db->where('p.overall_status', PPMP_STATUS_APPROVED);
        }

        if (!empty($filters['overall_status']) && in_array($filters['overall_status'], [PPMP_STATUS_PENDING, PPMP_STATUS_APPROVED, PPMP_STATUS_RETURNED, PPMP_STATUS_REJECTED], true)) {
            $this->db->where('p.overall_status', $filters['overall_status']);
        }

        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('p.staff_id', 'p.department_id', (int) $staff_id);
        }
    }

    /**
     * Returns all approved PPMP rows for the given fiscal year, ordered newest first.
     * @param int|null $year     Fiscal year; defaults to the current year.
     * @param int|null $staff_id When set, restricts results to this requestor.
     * @return array
     */
    public function get_annual_procurement_plan($year = null, $staff_id = null)
    {
        $this->annual_procurement_plan_query($year, $staff_id, true);
        $this->db->order_by('COALESCE(p.completed_at, p.created_at)', 'DESC', false);
        return $this->db->get()->result_array();
    }

    /**
     * Returns a paginated slice of the Annual Procurement Plan (approved PPMPs only).
     * @param int|null $year
     * @param int|null $staff_id
     * @param int      $page
     * @param int      $per_page
     * @return array{rows: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function get_annual_procurement_plan_paginated($year = null, $staff_id = null, $page = 1, $per_page = 20)
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->annual_procurement_plan_query($year, $staff_id, true);
        $total = $this->db->count_all_results('', false);
        $this->db->order_by('COALESCE(p.completed_at, p.created_at)', 'DESC', false);
        $this->db->limit($per_page, $offset);
        $rows = $this->db->get()->result_array();

        return [
            'rows'        => $rows,
            'total'       => (int) $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total / $per_page),
        ];
    }

    /**
     * Returns a paginated slice of PPMPs for the dashboard widget, supporting optional status filters
     * and including both approved and non-approved records (unlike the strict APP query).
     * @param int|null $year
     * @param int|null $staff_id
     * @param int      $page
     * @param int      $per_page
     * @param array    $filters  Supports overall_status key.
     * @return array{rows: array, total: int, page: int, per_page: int, total_pages: int}
     */
    public function get_widget_ppmp_paginated($year = null, $staff_id = null, $page = 1, $per_page = 20, $filters = [])
    {
        $page = max(1, (int) $page);
        $per_page = max(1, (int) $per_page);
        $offset = ($page - 1) * $per_page;

        $this->annual_procurement_plan_query($year, $staff_id, false, $filters);
        $total = $this->db->count_all_results('', false);
        $this->db->order_by('COALESCE(p.completed_at, p.updated_at, p.created_at)', 'DESC', false);
        $this->db->limit($per_page, $offset);
        $rows = $this->db->get()->result_array();

        return [
            'rows'        => $rows,
            'total'       => (int) $total,
            'page'        => $page,
            'per_page'    => $per_page,
            'total_pages' => (int) ceil($total / $per_page),
        ];
    }

    /**
     * Returns a summary (count and total cost) of approved PPMPs for the fiscal year.
     * @param int|null $year
     * @param int|null $staff_id
     * @return array{year: int, count: int, total_cost: float}
     */
    public function get_annual_procurement_plan_summary($year = null, $staff_id = null)
    {
        $year = $year ?: date('Y');
        $table = db_prefix() . 'procurement_ppmp';
        $cost_expression = 'COALESCE(NULLIF(' . $table . '.total_amount, 0), ' . $table . '.estimated_budget, 0)';

        $this->db->select('COUNT(*) as total_rows, COALESCE(SUM(' . $cost_expression . '), 0) as total_cost', false);
        $this->db->from($table);
        $this->db->where('current_stage', PPMP_STAGE_COMPLETED);
        $this->db->where('overall_status', PPMP_STATUS_APPROVED);
        $this->db->where('YEAR(COALESCE(' . $table . '.completed_at, ' . $table . '.updated_at, ' . $table . '.created_at)) =', (int) $year, false);

        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }

        $row = $this->db->get()->row_array();

        return [
            'year'       => (int) $year,
            'count'      => isset($row['total_rows']) ? (int) $row['total_rows'] : 0,
            'total_cost' => isset($row['total_cost']) ? (float) $row['total_cost'] : 0,
        ];
    }

    /**
     * Returns approved and pending PPMP cost totals plus total record count for the dashboard widget.
     * @param int|null $year
     * @param int|null $staff_id
     * @return array{year: int, total_records: int, approved_total_cost: float, pending_total_cost: float}
     */
    public function get_widget_ppmp_summary($year = null, $staff_id = null)
    {
        $year = $year ?: date('Y');
        $table = db_prefix() . 'procurement_ppmp';
        $cost_expression = 'COALESCE(NULLIF(' . $table . '.total_amount, 0), ' . $table . '.estimated_budget, 0)';

        $this->db->select('
            COUNT(*) as total_records,
            COALESCE(SUM(CASE WHEN ' . $table . '.current_stage = ' . PPMP_STAGE_COMPLETED . ' AND ' . $table . '.overall_status = ' . $this->db->escape(PPMP_STATUS_APPROVED) . ' THEN ' . $cost_expression . ' ELSE 0 END), 0) as approved_total_cost,
            COALESCE(SUM(CASE WHEN ' . $table . '.overall_status = ' . $this->db->escape(PPMP_STATUS_PENDING) . ' THEN ' . $cost_expression . ' ELSE 0 END), 0) as pending_total_cost
        ', false);
        $this->db->from($table);
        $this->db->where('YEAR(COALESCE(' . $table . '.completed_at, ' . $table . '.updated_at, ' . $table . '.created_at)) =', (int) $year, false);

        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }

        $row = $this->db->get()->row_array();

        return [
            'year'                => (int) $year,
            'total_records'       => isset($row['total_records']) ? (int) $row['total_records'] : 0,
            'approved_total_cost' => isset($row['approved_total_cost']) ? (float) $row['approved_total_cost'] : 0,
            'pending_total_cost'  => isset($row['pending_total_cost']) ? (float) $row['pending_total_cost'] : 0,
        ];
    }

    // ─── Dashboard stats ─────────────────────────────────────────

    /**
     * Returns per-status and per-stage PPMP counts for the dashboard overview.
     * When $staff_id is given, also includes personal totals (my_total, my_completed).
     * @param int|null $staff_id
     * @return array
     */
    public function get_dashboard_stats($staff_id = null)
    {
        $stats = [];

        $table = db_prefix() . 'procurement_ppmp';

        $this->db->from($table);
        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }
        $stats['total'] = $this->db->count_all_results();

        $this->db->from($table)->where('overall_status', 'pending');
        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }
        $stats['pending'] = $this->db->count_all_results();

        $this->db->from($table)->where('overall_status', 'approved');
        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }
        $stats['approved'] = $this->db->count_all_results();

        $this->db->from($table)->where('overall_status', 'returned');
        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }
        $stats['returned'] = $this->db->count_all_results();

        $this->db->from($table)->where('overall_status', 'rejected');
        if ($staff_id) {
            $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
        }
        $stats['rejected'] = $this->db->count_all_results();

        $stages = procurement_get_stages();
        $stats['by_stage'] = [];
        foreach ($stages as $sid => $sname) {
            $this->db->from($table)->where('current_stage', $sid);
            if ($staff_id) {
                $this->apply_ppmp_visibility_scope('staff_id', 'department_id', (int) $staff_id);
            }
            $stats['by_stage'][$sid] = [
                'name'  => $sname,
                'count' => $this->db->count_all_results(),
            ];
        }

        if ($staff_id) {
            $this->db->from($table)->where('staff_id', (int) $staff_id);
            $stats['my_total'] = $this->db->count_all_results();

            $this->db->from($table)->where('staff_id', (int) $staff_id)->where('current_stage', PPMP_STAGE_COMPLETED);
            $stats['my_completed'] = $this->db->count_all_results();
        }

        return $stats;
    }

    /**
     * Load recent PPMP records for dashboard tables using the same office-aware visibility scope
     * as the summary counters so list totals and cards stay aligned for non-admin users.
     */
    public function get_dashboard_recent_ppmp_records($staff_id = null, $limit = 50)
    {
        $limit = max(1, (int) $limit);
        $filters = [];

        if ($staff_id && !is_admin()) {
            $scope = $this->get_staff_visibility_scope((int) $staff_id);
            if (!empty($scope['office_id']) && $this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
                $today = date('Y-m-d');
                $assignments_table = db_prefix() . 'pr_staff_office_assignments';
                $sql = 'SELECT a.staff_id
                    FROM `' . $assignments_table . '` a
                    WHERE a.office_id = ' . (int) $scope['office_id'] . '
                      AND a.is_active = 1
                      AND (a.effective_from IS NULL OR a.effective_from <= ' . $this->db->escape($today) . ')
                      AND (a.effective_to IS NULL OR a.effective_to >= ' . $this->db->escape($today) . ')';
                $staff_rows = $this->db->query($sql)->result_array();
                $filters['staff_ids'] = array_values(array_unique(array_filter(array_map('intval', array_column($staff_rows, 'staff_id')))));
            } elseif (!empty($scope['department_id'])) {
                $filters['department_id'] = (int) $scope['department_id'];
            } else {
                $filters['staff_id'] = (int) $staff_id;
            }
        }

        $rows = $this->facade->get_ppmp('', $filters);
        usort($rows, function ($a, $b) {
            return strtotime((string) ($b['updated_at'] ?? $b['created_at'] ?? '')) <=> strtotime((string) ($a['updated_at'] ?? $a['created_at'] ?? ''));
        });

        return array_slice($rows, 0, $limit);
    }
}
