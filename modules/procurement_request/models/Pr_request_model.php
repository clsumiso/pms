<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_request_model extends CI_Model
{
    protected $facade;

    /**
     * Resolve the current hierarchy-based visibility scope for a staff member.
     * Dashboard and "all requests" screens use this so non-admin users stay limited to their office.
     */
    protected function get_staff_record_visibility_scope($staff_id)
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
     * Return the staff IDs that belong to the same active office as the current user.
     * Falls back to the same department, then the current staff member alone, when hierarchy data is incomplete.
     */
    public function get_request_visibility_scope_staff_ids($staff_id)
    {
        $scope = $this->get_staff_record_visibility_scope($staff_id);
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
            $rows = $this->db->select('DISTINCT pr.staff_id')
                ->from(db_prefix() . 'pr_requests pr')
                ->where('pr.department_id', (int) $scope['department_id'])
                ->get()
                ->result_array();

            $staff_ids = array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'staff_id')))));
            if (!empty($staff_ids)) {
                return $staff_ids;
            }
        }

        return [$scope['staff_id']];
    }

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
     * Attaches the compatibility facade so request logic can reuse existing workflow APIs during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Returns approved PPMP records that still have quantities available for PR creation.
     */
    public function get_approved_ppmps($staff_id = null)
    {
        $this->db->select([
            'p.id', 'p.control_number', 'p.project_purpose',
            'p.staff_id', 'p.department_id', 'p.fund_source_id',
            'p.general_description_id', 'p.total_amount',
            'p.estimated_budget', 'p.completed_at',
            'CONCAT(s.firstname," ",s.lastname) AS staff_name',
            'd.name AS department_name',
            'gd.name AS general_description',
            'fs.name AS fund_source_name', 'fs.code AS fund_source_code',
        ]);
        $this->db->from(db_prefix() . 'procurement_ppmp p');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = p.staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments d', 'd.id = p.department_id', 'left');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = p.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = p.fund_source_id', 'left');
        $this->db->where('p.current_stage', PPMP_STAGE_COMPLETED);
        $this->db->where('p.overall_status', 'approved');

        if ($staff_id) {
            $scope_staff_ids = $this->get_request_visibility_scope_staff_ids((int) $staff_id);
            if (!empty($scope_staff_ids) && !is_admin()) {
                $this->db->where_in('p.staff_id', $scope_staff_ids);
            } else {
                $this->db->where('p.staff_id', $staff_id);
            }
        }

        $this->db->order_by('p.completed_at', 'DESC');
        $rows = $this->db->get()->result_object();

        $eligible = [];
        foreach ($rows as $row) {
            if ($this->has_ppmp_remaining_items((int) $row->id)) {
                $eligible[] = $row;
            }
        }

        return $eligible;
    }

    /**
     * Returns the latest non-rejected PR linked to the given PPMP.
     */
    public function get_active_request_by_ppmp($ppmp_id)
    {
        $this->db->from(db_prefix() . 'pr_requests');
        $this->db->where('ppmp_id', $ppmp_id);
        $this->db->where('overall_status !=', PR_STATUS_REJECTED);
        $this->db->order_by('id', 'DESC');

        return $this->db->get()->row_object();
    }

    /**
     * Loads one PPMP header with the joined procurement metadata needed by PR screens.
     */
    public function get_ppmp($ppmp_id)
    {
        $this->db->select([
            'p.*',
            'CONCAT(s.firstname," ",s.lastname) AS staff_name',
            'd.name AS department_name',
            'gd.name AS general_description',
            'fs.name AS fund_source_name', 'fs.code AS fund_source_code',
            'm.name AS mode_name',
        ]);
        $this->db->from(db_prefix() . 'procurement_ppmp p');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = p.staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments d', 'd.id = p.department_id', 'left');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = p.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = p.fund_source_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes m', 'm.id = p.mode_of_procurement_id', 'left');
        $this->db->where('p.id', $ppmp_id);
        return $this->db->get()->row_object();
    }

    /**
     * Loads PPMP items and annotates each row with remaining quantity balance.
     */
    public function get_ppmp_items($ppmp_id, $exclude_pr_id = null)
    {
        $items = [];
        $balance_map = $this->get_ppmp_item_balance_map($ppmp_id, $exclude_pr_id);
        $ppmp = $this->get_ppmp((int) $ppmp_id);
        $ppmp_type = strtolower(trim((string) ($ppmp->ppmp_type ?? '')));
        $load_common_items = in_array($ppmp_type, ['common', 'cse'], true);
        $load_supplemental_items = !$load_common_items;

        // Only pull rows from the PPMP's actual item source table so legacy rows left in the
        // other table do not leak into PR creation as unrelated extra items.
        if ($load_supplemental_items) {
            $supplemental = $this->db->select('id, product_name AS item_name, product_description AS description, unit, quantity, unit_price, total_price, remarks')
                ->where('ppmp_id', $ppmp_id)
                ->get(db_prefix() . 'procurement_ppmp_items')
                ->result_object();
            foreach ($supplemental as $row) {
                $row->type = 'supplemental';
                $this->apply_ppmp_item_balance($row, $balance_map);
                $items[] = $row;
            }
        }

        if ($load_common_items) {
            $common = $this->db->select([
                'ci.id', 'ci.ppmp_id', 'ci.item_id', 'ci.quantity',
                'ci.unit_price', 'ci.total_price', 'ci.remarks',
                'i.description AS item_name', 'i.description AS description',
                'i.unit AS unit',
            ])
                ->from(db_prefix() . 'procurement_ppmp_common_items ci')
                ->join(db_prefix() . 'items i', 'i.id = ci.item_id', 'left')
                ->where('ci.ppmp_id', $ppmp_id)
                ->get()
                ->result_object();
            foreach ($common as $row) {
                $row->type = 'common';
                $this->apply_ppmp_item_balance($row, $balance_map);
                $items[] = $row;
            }
        }

        return $items;
    }

    /**
     * Checks whether a PPMP still has at least one item with available quantity.
     */
    public function has_ppmp_remaining_items($ppmp_id, $exclude_pr_id = null)
    {
        foreach ($this->get_ppmp_items($ppmp_id, $exclude_pr_id) as $item) {
            if ((float) ($item->remaining_quantity ?? 0) > 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * Aggregates requested quantities per PPMP item across active PRs.
     */
    public function get_ppmp_item_balance_map($ppmp_id, $exclude_pr_id = null)
    {
        $map = [];
        $rows = $this->db->select('pri.ppmp_item_id, pri.ppmp_item_type, SUM(pri.quantity) AS requested_quantity, COUNT(DISTINCT pri.pr_id) AS pr_count', false)
            ->from(db_prefix() . 'pr_request_items pri')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = pri.pr_id', 'inner')
            ->where('pr.ppmp_id', $ppmp_id)
            ->where('pr.overall_status !=', PR_STATUS_REJECTED)
            ->group_by(['pri.ppmp_item_id', 'pri.ppmp_item_type'])
            ->get()
            ->result();

        foreach ($rows as $row) {
            if ($exclude_pr_id && (int) $exclude_pr_id > 0) {
                $excluded = $this->db->select('SUM(quantity) AS qty', false)
                    ->where('pr_id', (int) $exclude_pr_id)
                    ->where('ppmp_item_id', (int) $row->ppmp_item_id)
                    ->where('ppmp_item_type', $row->ppmp_item_type)
                    ->get(db_prefix() . 'pr_request_items')
                    ->row();
                $row->requested_quantity = (float) $row->requested_quantity - (float) ($excluded->qty ?? 0);
            }

            $type_key = (string) $row->ppmp_item_type;
            if ($type_key === 'special') {
                $type_key = 'supplemental';
            }
            $map[$type_key . ':' . $row->ppmp_item_id] = [
                'requested_quantity' => max(0, (float) $row->requested_quantity),
                'pr_count' => (int) $row->pr_count,
            ];
        }

        return $map;
    }

    /**
     * Validates requested PPMP item quantities against the remaining available balances.
     */
    public function validate_ppmp_item_request($ppmp_id, array $items, $exclude_pr_id = null)
    {
        $available_map = [];
        foreach ($this->get_ppmp_items($ppmp_id, $exclude_pr_id) as $item) {
            $available_map[$item->type . ':' . $item->id] = $item;
        }

        foreach ($items as $item) {
            if (empty($item['selected'])) {
                continue;
            }

            $type_key = (string) ($item['ppmp_item_type'] ?? 'supplemental');
            if ($type_key === 'special') {
                $type_key = 'supplemental';
            }
            $key = $type_key . ':' . (int) ($item['ppmp_item_id'] ?? 0);
            $requested_qty = (float) ($item['quantity'] ?? 0);
            if ($requested_qty <= 0 || !isset($available_map[$key])) {
                return 'One or more selected PPMP items are no longer available for PR creation.';
            }

            if ($requested_qty > (float) ($available_map[$key]->remaining_quantity ?? 0)) {
                return 'Requested quantity for ' . ($available_map[$key]->item_name ?? 'an item') . ' exceeds the remaining PPMP balance.';
            }
        }

        return true;
    }

    /**
     * Loads purchase requests with lightweight filtering for list and lookup screens.
     */
    public function get_requests($filters = [])
    {
        $this->db->select([
            'pr.*',
            'CONCAT(s.firstname," ",s.lastname) AS staff_name',
            'd.name AS department_name',
            'gd.name AS general_description',
            'fs.name AS fund_source_name',
            'pp.control_number AS ppmp_control_number',
            'pp.project_purpose AS ppmp_purpose',
        ]);
        $this->db->from(db_prefix() . 'pr_requests pr');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments d', 'd.id = pr.department_id', 'left');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = pr.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = pr.fund_source_id', 'left');
        $this->db->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left');

        if (!empty($filters['staff_id'])) {
            $this->db->where('pr.staff_id', $filters['staff_id']);
        }
        if (!empty($filters['staff_ids']) && is_array($filters['staff_ids'])) {
            $this->db->where_in('pr.staff_id', array_map('intval', $filters['staff_ids']));
        }
        if (!empty($filters['department_id'])) {
            $this->db->where('pr.department_id', $filters['department_id']);
        }
        if (!empty($filters['ppmp_id'])) {
            $this->db->where('pr.ppmp_id', $filters['ppmp_id']);
        }
        if (!empty($filters['overall_status'])) {
            $this->db->where('pr.overall_status', $filters['overall_status']);
        }
        if (!empty($filters['current_stage'])) {
            $this->db->where('pr.current_stage', $filters['current_stage']);
        }
        if (!empty($filters['ids']) && is_array($filters['ids'])) {
            $this->db->where_in('pr.id', array_map('intval', $filters['ids']));
        }
        if (isset($filters['pending_for'])) {
            $this->db->where_in('pr.current_stage', $filters['pending_for']);
        }

        $this->db->order_by('pr.created_at', 'DESC');
        return $this->db->get()->result_object();
    }

    /**
     * Sorts an in-memory PR collection for list-page controls.
     */
    public function sort_requests_collection(array $requests, $sort_by = 'created_desc')
    {
        usort($requests, function ($a, $b) use ($sort_by) {
            switch ($sort_by) {
                case 'created_asc':
                    return strtotime($a->created_at) <=> strtotime($b->created_at);
                case 'pr_number_asc':
                    return strcasecmp((string) ($a->pr_number ?? ''), (string) ($b->pr_number ?? ''));
                case 'pr_number_desc':
                    return strcasecmp((string) ($b->pr_number ?? ''), (string) ($a->pr_number ?? ''));
                case 'amount_asc':
                    return ((float) $a->abc_amount) <=> ((float) $b->abc_amount);
                case 'amount_desc':
                    return ((float) $b->abc_amount) <=> ((float) $a->abc_amount);
                case 'status_asc':
                    return strcasecmp((string) ($a->overall_status ?? ''), (string) ($b->overall_status ?? ''));
                case 'stage_asc':
                    return ((int) $a->current_stage) <=> ((int) $b->current_stage);
                case 'stage_desc':
                    return ((int) $b->current_stage) <=> ((int) $a->current_stage);
                case 'created_desc':
                default:
                    return strtotime($b->created_at) <=> strtotime($a->created_at);
            }
        });

        return $requests;
    }

    /**
     * Paginates an in-memory PR collection for UI rendering.
     */
    public function paginate_requests_collection(array $requests, $page = 1, $per_page = 10)
    {
        $page = max(1, (int) $page);
        $per_page = max(1, min(100, (int) $per_page));
        $total = count($requests);
        $total_pages = max(1, (int) ceil($total / $per_page));
        $page = min($page, $total_pages);
        $offset = ($page - 1) * $per_page;

        return [
            'rows' => array_slice($requests, $offset, $per_page),
            'total' => $total,
            'page' => $page,
            'per_page' => $per_page,
            'total_pages' => $total_pages,
        ];
    }

    /**
     * Loads request rows visible to the staff member using the existing role visibility rules.
     */
    public function get_visible_requests_for_staff($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return [];
        }

        if (is_admin()) {
            return $this->get_requests();
        }

        $role_rows = $this->facade->get_staff_roles($staff_id);
        $active_role_types = array_values(array_unique(array_filter(array_map(function ($row) {
            return trim((string) ($row->role_type ?? ''));
        }, (array) $role_rows))));
        $is_twg_limited_user = $this->is_twg_limited_staff($staff_id, $active_role_types);
        $scope_staff_ids = $this->get_request_visibility_scope_staff_ids($staff_id);

        if ($this->facade->is_bac_sec_admin($staff_id) && !$is_twg_limited_user) {
            return $this->get_requests();
        }

        $ids = $this->facade->get_visible_request_ids_for_staff((int) $staff_id);
        if (!$is_twg_limited_user) {
            $scope_requests = $this->get_requests(['staff_ids' => $scope_staff_ids]);
            $scope_ids = array_values(array_unique(array_filter(array_map(function ($request) {
                return (int) ($request->id ?? 0);
            }, $scope_requests))));

            $merged_ids = array_values(array_unique(array_merge($scope_ids, $ids)));
            if (empty($merged_ids)) {
                return [];
            }

            return $this->get_requests(['ids' => $merged_ids]);
        }

        if (empty($ids)) {
            return [];
        }

        return $this->get_requests(['ids' => $ids]);
    }

    /**
     * Lightweight owned-request counter for sidebar badges and other staff-owned PR summaries.
     * Keep this query minimal so menu rendering does not need to load full request rows.
     */
    public function count_owned_requests($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return 0;
        }

        // Green sidebar badges should highlight active owned PRs only, excluding fully completed workflow records.
        return (int) $this->db
            ->where('staff_id', $staff_id)
            ->where('current_stage !=', PR_STAGE_PROCESS_DONE)
            ->count_all_results(db_prefix() . 'pr_requests');
    }

    /**
     * Loads one PR header with the joined PPMP and staff metadata needed by detail screens.
     */
    public function get_request($id)
    {
        $this->db->select([
            'pr.*',
            'CONCAT(s.firstname," ",s.lastname) AS staff_name',
            $this->get_staff_position_select('s'),
            'd.name AS department_name',
            'gd.name AS general_description',
            'fs.name AS fund_source_name', 'fs.code AS fund_source_code',
            'pp.control_number AS ppmp_control_number',
            'pp.project_purpose AS ppmp_purpose',
            'pp.ppmp_type',
            'pr.mode_of_procurement_id AS pr_mode_of_procurement_id',
            'pr.final_mode_of_procurement_id AS pr_final_mode_of_procurement_id',
            'pp.mode_of_procurement_id AS ppmp_mode_of_procurement_id',
            'pp.final_mode_of_procurement_id AS ppmp_final_mode_of_procurement_id',
            'COALESCE(pr.mode_of_procurement_id, pp.final_mode_of_procurement_id, pp.mode_of_procurement_id) AS mode_of_procurement_id',
            'COALESCE(pr.final_mode_of_procurement_id, pr.mode_of_procurement_id, pp.final_mode_of_procurement_id, pp.mode_of_procurement_id) AS final_mode_of_procurement_id',
            'pm.name AS mode_of_procurement_name',
            'pm.code AS mode_of_procurement_code',
            'fpm.name AS final_mode_name',
            'fpm.code AS final_mode_code',
        ]);
        $this->db->from(db_prefix() . 'pr_requests pr');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left');
        $this->db->join(db_prefix() . 'procurement_departments d', 'd.id = pr.department_id', 'left');
        $this->db->join(db_prefix() . 'procurement_general_descriptions gd', 'gd.id = pr.general_description_id', 'left');
        $this->db->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = pr.fund_source_id', 'left');
        $this->db->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left');
        $this->db->join(db_prefix() . 'procurement_modes pm', 'pm.id = COALESCE(pr.mode_of_procurement_id, pp.final_mode_of_procurement_id, pp.mode_of_procurement_id)', 'left');
        $this->db->join(db_prefix() . 'procurement_modes fpm', 'fpm.id = COALESCE(pr.final_mode_of_procurement_id, pr.mode_of_procurement_id, pp.final_mode_of_procurement_id, pp.mode_of_procurement_id)', 'left');
        $this->db->where('pr.id', $id);
        return $this->db->get()->row_object();
    }

    /**
     * Creates a draft PR and initializes its procurement bridge and workflow shell.
     */
    public function create_request($data)
    {
        $ppmp_mode_id = 0;
        if (!empty($data['ppmp_id']) && $this->db->table_exists(db_prefix() . 'procurement_ppmp')) {
            $ppmp_row = $this->db->select('mode_of_procurement_id, final_mode_of_procurement_id')
                ->from(db_prefix() . 'procurement_ppmp')
                ->where('id', (int) $data['ppmp_id'])
                ->get()
                ->row();
            if ($ppmp_row) {
                $ppmp_mode_id = (int) ($ppmp_row->final_mode_of_procurement_id ?: $ppmp_row->mode_of_procurement_id);
            }
        }

        if (!array_key_exists('mode_of_procurement_id', $data)) {
            $data['mode_of_procurement_id'] = $ppmp_mode_id > 0 ? $ppmp_mode_id : null;
        }
        if (!array_key_exists('final_mode_of_procurement_id', $data)) {
            $data['final_mode_of_procurement_id'] = null;
        }
        if ($ppmp_mode_id > 0) {
            $resolved_method_code = trim((string) $this->facade->resolve_method_code_from_procurement_mode($ppmp_mode_id, $data['procurement_type'] ?? 'svp'));
            if ($resolved_method_code !== '') {
                $data['procurement_type'] = $resolved_method_code;
            }
        }

        $data['created_at'] = date('Y-m-d H:i:s');
        $data['current_stage'] = PR_STAGE_DRAFT;
        $data['overall_status'] = PR_STATUS_PENDING;
        $this->db->insert(db_prefix() . 'pr_requests', $data);
        $id = $this->db->insert_id();

        if ($id) {
            $this->ensure_purchase_request_bridge($data['ppmp_id'], $data['staff_id'], $data['purpose'] ?? '');
            $this->db->where('ppmp_id', $data['ppmp_id'])
                ->update(db_prefix() . 'procurement_purchase_requests', [
                    'pur_request_id' => $id,
                    'purpose' => $data['purpose'] ?? '',
                    'status' => 'draft',
                ]);
            $this->facade->ensure_pr_workflow_steps($id, $data['procurement_type'] ?? 'svp', true);
            $this->facade->add_activity_log($id, null, (int) $data['staff_id'], 'ROLE_END_USER', 'system', 'Purchase Request created from approved PPMP.');
            $this->facade->notify_procurement_creation_recipients((int) $id, (int) $data['staff_id']);
        }

        return $id;
    }

    /**
     * Updates PR header fields and refreshes workflow scaffolding when the method changes.
     */
    public function update_request($id, $data)
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->where('id', $id)->update(db_prefix() . 'pr_requests', $data);
        if (array_key_exists('procurement_type', $data)) {
            $this->facade->ensure_pr_workflow_steps((int) $id, $data['procurement_type'] ?: 'svp', true);
            $this->facade->workflow_bridge_apply_step5_condition_routing((int) $id);
            $this->facade->sync_request_stage_from_workflow((int) $id);
        }
        return $this->db->affected_rows() > 0;
    }

    /**
     * Deletes a draft PR and clears its procurement bridge link.
     */
    public function delete_request($id)
    {
        $request = $this->get_request($id);
        if (!$request || (int) $request->current_stage !== PR_STAGE_DRAFT) {
            return false;
        }

        $this->db->where('pr_id', $id)->delete(db_prefix() . 'pr_request_items');
        $this->db->where('id', $id)->where('current_stage', PR_STAGE_DRAFT);
        $this->db->delete(db_prefix() . 'pr_requests');
        if ($this->db->affected_rows() > 0) {
            $this->db->where('pur_request_id', $id)
                ->update(db_prefix() . 'procurement_purchase_requests', [
                    'pur_request_id' => null,
                    'pr_number' => null,
                    'status' => 'draft',
                    'purpose' => $request->purpose,
                ]);
            return true;
        }

        return false;
    }

    /**
     * Loads the saved PR item lines in display order.
     */
    public function get_items($pr_id)
    {
        return $this->db->where('pr_id', $pr_id)
            ->order_by('sort_order', 'ASC')
            ->get(db_prefix() . 'pr_request_items')
            ->result_object();
    }

    /**
     * Replaces the PR item set and recalculates the request ABC from selected PPMP rows.
     */
    public function save_items($pr_id, array $items)
    {
        $request = $this->get_request($pr_id);
        if (!$request) {
            return 0;
        }

        $this->db->where('pr_id', $pr_id)->delete(db_prefix() . 'pr_request_items');

        $selected_items = array_values(array_filter($items, function ($item) {
            return !empty($item['selected']) && (float) ($item['quantity'] ?? 0) > 0;
        }));

        $validation = $this->validate_ppmp_item_request((int) $request->ppmp_id, $selected_items, $pr_id);
        if ($validation !== true) {
            return false;
        }

        $total = 0;
        foreach ($selected_items as $i => $item) {
            $qty = (float) $item['quantity'];
            $unit_price = (float) $item['unit_price'];
            $row_total = round($qty * $unit_price, 2);
            $total += $row_total;

            $this->db->insert(db_prefix() . 'pr_request_items', [
                'pr_id' => $pr_id,
                'ppmp_item_id' => $item['ppmp_item_id'] ?? null,
                'ppmp_item_type' => isset($item['ppmp_item_type']) ? (($item['ppmp_item_type'] === 'special') ? 'supplemental' : $item['ppmp_item_type']) : 'supplemental',
                'item_name' => $item['item_name'],
                'description' => $item['description'] ?? '',
                'unit' => $item['unit'] ?? '',
                'quantity' => $qty,
                'unit_price' => $unit_price,
                'total_price' => $row_total,
                'fund_source' => $item['fund_source'] ?? '',
                'stock_no' => $item['stock_no'] ?? '',
                'sort_order' => $i,
            ]);
        }

        $this->db->where('id', $pr_id)->update(db_prefix() . 'pr_requests', ['abc_amount' => $total]);
        return $total;
    }

    protected function apply_ppmp_item_balance(&$row, array $balance_map)
    {
        $key = (($row->type ?? 'supplemental') === 'special' ? 'supplemental' : ($row->type ?? 'supplemental')) . ':' . (int) $row->id;
        $requested = isset($balance_map[$key]) ? (float) $balance_map[$key]['requested_quantity'] : 0;
        $pr_count = isset($balance_map[$key]) ? (int) $balance_map[$key]['pr_count'] : 0;
        $original = (float) ($row->quantity ?? 0);

        $row->requested_quantity = $requested;
        $row->remaining_quantity = max(0, $original - $requested);
        $row->available_quantity = $row->remaining_quantity;
        $row->pr_participation_count = $pr_count;
        $row->is_fully_requested = $row->remaining_quantity <= 0 ? 1 : 0;
    }

    protected function ensure_purchase_request_bridge($ppmp_id, $staff_id, $purpose = '')
    {
        $table = db_prefix() . 'procurement_purchase_requests';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $row = $this->db->where('ppmp_id', $ppmp_id)->get($table)->row();
        if ($row) {
            return $row;
        }

        $insert = [
            'ppmp_id' => $ppmp_id,
            'staff_id' => $staff_id,
            'purpose' => $purpose,
            'status' => 'draft',
        ];

        if ($this->db->field_exists('pur_request_id', $table)) {
            $insert['pur_request_id'] = null;
        }

        $this->db->insert($table, $insert);
        return $this->db->where('ppmp_id', $ppmp_id)->get($table)->row();
    }

    protected function get_staff_position_select($alias = 's')
    {
        return $this->db->field_exists('position', db_prefix() . 'staff')
            ? "{$alias}.position AS staff_position"
            : '"" AS staff_position';
    }
}
