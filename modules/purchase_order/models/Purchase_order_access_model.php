<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order_access_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
    }

    /**
     * Returns the current staff member's resolved Purchase Order participation flags.
     */
    public function get_staff_po_permissions($staff_id)
    {
        $staff_id = (int) $staff_id;
        $permissions = [
            'can_create' => false,
            'can_approve' => false,
            'can_view' => false,
        ];

        if ($staff_id <= 0) {
            return $permissions;
        }

        $rulesTable = db_prefix() . 'po_access_rules';
        $assignmentTable = db_prefix() . 'pr_staff_office_assignments';
        $programOfficeTable = db_prefix() . 'pr_program_offices';
        if (!$this->db->table_exists($assignmentTable) || !$this->db->table_exists($programOfficeTable)) {
            return $permissions;
        }

        $rulesConfigured = $this->db->table_exists($rulesTable)
            ? ((int) $this->db->count_all($rulesTable) > 0)
            : false;

        $select = 'a.can_create_purchase_order, a.can_approve_purchase_order, a.can_view_purchase_order';
        if ($rulesConfigured) {
            $select .= ', r.id AS rule_id';
        }

        $this->db->select($select, false)
            ->from($assignmentTable . ' a')
            ->join($programOfficeTable . ' po', 'po.office_id = a.office_id', 'inner')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1);

        if ($rulesConfigured) {
            $this->db->join($rulesTable . ' r', 'r.office_id = a.office_id AND r.program_id = po.program_id', 'left');
        }

        $rows = $this->db->get()->result_object();
        foreach ($rows as $row) {
            if ($rulesConfigured && empty($row->rule_id)) {
                continue;
            }

            $permissions['can_create'] = $permissions['can_create'] || !empty($row->can_create_purchase_order);
            $permissions['can_approve'] = $permissions['can_approve'] || !empty($row->can_approve_purchase_order);
            $permissions['can_view'] = $permissions['can_view']
                || !empty($row->can_view_purchase_order)
                || !empty($row->can_create_purchase_order)
                || !empty($row->can_approve_purchase_order);
        }

        return $permissions;
    }

    /**
     * Loads all configured Program + Office access rules with labels for admin screens.
     */
    public function get_access_rules()
    {
        $table = db_prefix() . 'po_access_rules';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('r.*, p.program_name, o.office_name', false)
            ->from($table . ' r')
            ->join(db_prefix() . 'pr_programs p', 'p.id = r.program_id', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = r.office_id', 'left')
            ->order_by('p.program_name', 'ASC')
            ->order_by('o.office_name', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Saves the selected Program + Office combinations by replacing the existing access rows.
     */
    public function save_access_rules(array $program_ids, array $office_ids, $staff_id, array $pairs = [])
    {
        $table = db_prefix() . 'po_access_rules';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $program_ids = array_values(array_unique(array_filter(array_map('intval', $program_ids))));
        $office_ids = array_values(array_unique(array_filter(array_map('intval', $office_ids))));
        $staff_id = (int) $staff_id;
        $valid_pairs = !empty($pairs)
            ? $this->sanitize_pair_payload($pairs)
            : $this->build_valid_program_office_pairs($program_ids, $office_ids);

        $this->db->trans_begin();
        $this->db->empty_table($table);

        if (!$this->db->trans_status()) {
            $this->db->trans_rollback();
            return false;
        }

        if (empty($valid_pairs)) {
            $this->db->trans_commit();
            return true;
        }

        $now = date('Y-m-d H:i:s');
        foreach ($valid_pairs as $pair) {
            $inserted = $this->db->insert($table, [
                'program_id' => (int) $pair['program_id'],
                'office_id' => (int) $pair['office_id'],
                'created_by' => $staff_id > 0 ? $staff_id : null,
                'created_at' => $now,
            ]);

            if (!$inserted) {
                $this->db->trans_rollback();
                return false;
            }
        }

        $this->db->trans_commit();
        return $this->db->trans_status();
    }

    /**
     * Returns the selected rule ids grouped for multi-select defaults.
     */
    public function get_selected_rule_ids()
    {
        $rules = $this->get_access_rules();
        $selected = ['program_ids' => [], 'office_ids' => []];

        foreach ($rules as $rule) {
            $selected['program_ids'][] = (int) ($rule->program_id ?? 0);
            $selected['office_ids'][] = (int) ($rule->office_id ?? 0);
        }

        $selected['program_ids'] = array_values(array_unique(array_filter($selected['program_ids'])));
        $selected['office_ids'] = array_values(array_unique(array_filter($selected['office_ids'])));

        return $selected;
    }

    /**
     * Checks whether the staff member has at least one active office assignment matching a configured Program + Office rule.
     */
    public function staff_has_access($staff_id)
    {
        $permissions = $this->get_staff_po_permissions($staff_id);

        return !empty($permissions['can_view']) || !empty($permissions['can_create']) || !empty($permissions['can_approve']);
    }

    /**
     * Returns true when the staff member is allowed to create or encode a PO.
     */
    public function staff_can_create($staff_id)
    {
        $permissions = $this->get_staff_po_permissions($staff_id);

        return !empty($permissions['can_create']);
    }

    /**
     * Returns true when the staff member is allowed to approve / certify a PO.
     */
    public function staff_can_approve($staff_id)
    {
        $permissions = $this->get_staff_po_permissions($staff_id);

        return !empty($permissions['can_approve']);
    }

    /**
     * Returns true when the staff member may open the PO module in any participant capacity.
     */
    public function staff_can_view($staff_id)
    {
        $permissions = $this->get_staff_po_permissions($staff_id);

        return !empty($permissions['can_view']) || !empty($permissions['can_create']) || !empty($permissions['can_approve']);
    }

    /**
     * Returns true when the staff member may access the PO Monitoring dashboard.
     */
    public function staff_can_access_monitoring($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return false;
        }

        $rows = $this->db->select('a.hierarchy_role_code, a.custom_title, o.office_key, o.office_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $role_code = trim((string) ($row->hierarchy_role_code ?? ''));
            $office_key = trim((string) ($row->office_key ?? ''));
            $custom_title = strtolower(trim((string) ($row->custom_title ?? '')));
            $office_name = strtolower(trim((string) ($row->office_name ?? '')));

            if ($role_code === 'president' || $role_code === 'vp_program') {
                return true;
            }

            if ($office_key === 'bac_secretariat_office') {
                return true;
            }

            if ($role_code === 'office_head'
                && in_array($office_key, ['procurement_office', 'bac_secretariat_office'], true)) {
                return true;
            }

            if ($custom_title === 'chief of procurement') {
                return true;
            }

            if ($role_code === 'office_head' && strpos($office_name, 'procurement') !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Loads active Accounting-side staff who can be selected as Certified Funds Available signatories.
     */
    public function get_certified_funds_signatories()
    {
        $assignmentTable = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($assignmentTable)) {
            return [];
        }

        return $this->db->select('a.staff_id, CONCAT(s.firstname, " ", s.lastname) AS staff_name, s.email, MIN(o.office_name) AS office_name', false)
            ->from($assignmentTable . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->where('a.is_active', 1)
            ->where('a.can_approve_purchase_order', 1)
            ->where('s.active', 1)
            ->group_start()
                ->where('a.hierarchy_role_code', 'ROLE_ACCOUNTING')
                ->or_like('o.office_name', 'Accounting')
            ->group_end()
            ->group_by('a.staff_id')
            ->order_by('s.firstname', 'ASC')
            ->order_by('s.lastname', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Filters the selected Programs and Offices down to valid hierarchy-linked combinations only.
     */
    protected function build_valid_program_office_pairs(array $program_ids, array $office_ids)
    {
        if (empty($program_ids) || empty($office_ids)) {
            return [];
        }

        $programOfficeTable = db_prefix() . 'pr_program_offices';
        if (!$this->db->table_exists($programOfficeTable)) {
            return [];
        }

        $rows = $this->db->select('program_id, office_id')
            ->from($programOfficeTable)
            ->where_in('program_id', $program_ids)
            ->where_in('office_id', $office_ids)
            ->get()
            ->result_array();

        $pairs = [];
        foreach ($rows as $row) {
            $program_id = (int) ($row['program_id'] ?? 0);
            $office_id = (int) ($row['office_id'] ?? 0);
            if ($program_id <= 0 || $office_id <= 0) {
                continue;
            }

            $pairs[$program_id . ':' . $office_id] = [
                'program_id' => $program_id,
                'office_id' => $office_id,
            ];
        }

        return array_values($pairs);
    }

    /**
     * Normalizes an explicit pair payload and keeps only hierarchy-valid Program + Office combinations.
     */
    protected function sanitize_pair_payload(array $pairs)
    {
        $program_ids = [];
        $office_ids = [];
        foreach ($pairs as $pair) {
            $program_id = (int) ($pair['program_id'] ?? 0);
            $office_id = (int) ($pair['office_id'] ?? 0);
            if ($program_id <= 0 || $office_id <= 0) {
                continue;
            }

            $program_ids[] = $program_id;
            $office_ids[] = $office_id;
        }

        $valid_pairs = $this->build_valid_program_office_pairs(
            array_values(array_unique($program_ids)),
            array_values(array_unique($office_ids))
        );

        $valid_map = [];
        foreach ($valid_pairs as $pair) {
            $valid_map[(int) $pair['program_id'] . ':' . (int) $pair['office_id']] = $pair;
        }

        $sanitized = [];
        foreach ($pairs as $pair) {
            $program_id = (int) ($pair['program_id'] ?? 0);
            $office_id = (int) ($pair['office_id'] ?? 0);
            $key = $program_id . ':' . $office_id;
            if (isset($valid_map[$key])) {
                $sanitized[$key] = $valid_map[$key];
            }
        }

        return array_values($sanitized);
    }
}
