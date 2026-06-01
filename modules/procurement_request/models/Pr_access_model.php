<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_access_model extends CI_Model
{
    protected $facade;

    /**
     * Attaches the compatibility facade so access helpers can be reused during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Returns active procurement-role rows assigned to the staff member.
     */
    public function get_staff_roles($staff_id)
    {
        return $this->db->where('staff_id', $staff_id)
            ->where('is_active', 1)
            ->get(db_prefix() . 'procurement_roles')
            ->result_object();
    }

    /**
     * Checks whether the staff member has the requested procurement role.
     */
    public function has_role($staff_id, $role_type)
    {
        if (is_admin()) {
            return true;
        }

        return $this->has_role_for_department($staff_id, $role_type);
    }

    /**
     * Checks whether the staff member can access the procurement request module at all.
     */
    public function can_access_module($staff_id)
    {
        if (is_admin()) {
            return true;
        }

        $this->db->where('staff_id', $staff_id)->where('is_active', 1);
        return $this->db->count_all_results(db_prefix() . 'procurement_roles') > 0;
    }

    /**
     * Loads direct and delegated assignments for a procurement role type.
     */
    public function get_role_assignments($staff_id, $role_type)
    {
        $today = date('Y-m-d');

        $direct = $this->db->select('role_type, department_id')
            ->from(db_prefix() . 'procurement_roles')
            ->where('staff_id', $staff_id)
            ->where('role_type', $role_type)
            ->where('is_active', 1)
            ->get()
            ->result_object();

        $delegated = [];
        if ($this->db->table_exists(db_prefix() . 'procurement_delegations')) {
            $delegated = $this->db->select('role_type, NULL as department_id', false)
                ->from(db_prefix() . 'procurement_delegations')
                ->where('delegate_staff_id', $staff_id)
                ->where('role_type', $role_type)
                ->where('is_active', 1)
                ->where('date_from <=', $today)
                ->where('date_to >=', $today)
                ->get()
                ->result_object();
        }

        return array_merge($direct, $delegated);
    }

    /**
     * Checks whether any direct or delegated role assignment matches the department constraint.
     */
    public function has_role_for_department($staff_id, $role_type, $department_id = null)
    {
        foreach ($this->get_role_assignments($staff_id, $role_type) as $role) {
            if ($department_id === null || empty($role->department_id) || (int) $role->department_id === (int) $department_id) {
                return true;
            }
        }

        return false;
    }
}
