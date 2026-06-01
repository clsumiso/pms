<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_catalog_model
 *
 * Handles all dropdown/catalog data: categories, general descriptions, project types,
 * procurement modes (with documentary requirements), fund sources, departments,
 * project titles, and generic CRUD for these lookup tables.
 */
class Ppmp_catalog_model extends App_Model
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

    // ─── Internal normalisers ────────────────────────────────────

    /**
     * Normalises a project title source type to one of the allowed values: 'default_seed', 'admin', or 'user'.
     * @param string $source_type
     * @return string
     */
    protected function normalize_project_title_source($source_type)
    {
        $source_type = strtolower(trim((string) $source_type));
        if (!in_array($source_type, ['default_seed', 'admin', 'user'], true)) {
            $source_type = 'admin';
        }
        return $source_type;
    }

    /**
     * Normalises a mode-group string to either 'BIDS AND AWARDS COMMITTEE' or 'PROCUREMENT DIVISION'.
     * @param string $group
     * @return string
     */
    public function normalize_procurement_mode_group($group)
    {
        $group = strtoupper(trim((string) $group));
        if ($group === 'BIDS AND AWARDS COMMITTEE') {
            return 'BIDS AND AWARDS COMMITTEE';
        }
        return 'PROCUREMENT DIVISION';
    }

    // ─── Dropdown lookups ────────────────────────────────────────

    /**
     * Returns procurement category rows ordered by sort_order.
     * @param bool $active_only  When true (default), only is_active = 1 rows are returned.
     * @return array
     */
    public function get_categories($active_only = true)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        return $this->db->get(db_prefix() . 'procurement_categories')->result_array();
    }

    /**
     * Returns procurement general-description rows ordered by sort_order.
     * @param bool $active_only
     * @return array
     */
    public function get_general_descriptions($active_only = true)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        return $this->db->get(db_prefix() . 'procurement_general_descriptions')->result_array();
    }

    /**
     * Returns procurement project-type rows ordered by sort_order.
     * @param bool $active_only
     * @return array
     */
    public function get_project_types($active_only = true)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        return $this->db->get(db_prefix() . 'procurement_project_types')->result_array();
    }

    /**
     * Returns procurement mode rows ordered by sort_order then name.
     * @param bool $active_only
     * @return array
     */
    public function get_procurement_modes($active_only = true)
    {
        $modes_table = db_prefix() . 'procurement_modes';
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        $this->db->order_by('name', 'ASC');
        return $this->db->get($modes_table)->result_array();
    }

    /**
     * Returns the documentary requirements for a single procurement mode, ordered by sort_order.
     * Returns an empty array when the requirements table does not yet exist.
     * @param int  $mode_id
     * @param bool $active_only
     * @return array
     */
    public function get_mode_documentary_requirements($mode_id, $active_only = true)
    {
        $table = db_prefix() . 'procurement_mode_documentary_requirements';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->where('mode_id', (int) $mode_id);
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('sort_order', 'ASC');
        $this->db->order_by('id', 'ASC');

        return $this->db->get($table)->result_array();
    }

    /**
     * Returns all procurement modes with an embedded 'documentary_requirements' array and
     * 'documentary_requirement_count', fetched in a single batched query.
     * @param bool $active_only
     * @return array
     */
    public function get_procurement_modes_with_requirements($active_only = true)
    {
        $modes = $this->get_procurement_modes($active_only);
        if (empty($modes)) {
            return [];
        }

        $requirements_table = db_prefix() . 'procurement_mode_documentary_requirements';
        $requirements_map = [];
        if ($this->db->table_exists($requirements_table)) {
            $mode_ids = array_map('intval', array_column($modes, 'id'));
            $this->db->where_in('mode_id', $mode_ids);
            if ($active_only) {
                $this->db->where('is_active', 1);
            }
            $this->db->order_by('sort_order', 'ASC');
            $this->db->order_by('id', 'ASC');
            $requirements = $this->db->get($requirements_table)->result_array();
            foreach ($requirements as $row) {
                $requirements_map[(int) $row['mode_id']][] = $row;
            }
        }

        foreach ($modes as &$mode) {
            $mode['mode_group'] = $this->normalize_procurement_mode_group($mode['mode_group'] ?? '');
            $mode['documentary_requirements'] = $requirements_map[(int) $mode['id']] ?? [];
            $mode['documentary_requirement_count'] = count($mode['documentary_requirements']);
        }
        unset($mode);

        return $modes;
    }

    /**
     * Returns procurement fund-source rows ordered by sort_order.
     * @param bool $active_only
     * @return array
     */
    public function get_fund_sources($active_only = true)
    {
        $table = db_prefix() . 'procurement_fund_sources';
        if ($active_only) {
            $this->db->where('fs.is_active', 1);
        }
        $rows = $this->db->select('fs.*, parent.name AS parent_name, parent.code AS parent_code')
            ->from($table . ' fs')
            ->join($table . ' parent', 'parent.id = fs.parent_id', 'left')
            ->order_by('COALESCE(fs.parent_id, fs.id)', 'ASC', false)
            ->order_by('fs.parent_id IS NULL', 'DESC', false)
            ->order_by('fs.sort_order', 'ASC')
            ->order_by('fs.name', 'ASC')
            ->get()
            ->result_array();

        foreach ($rows as &$row) {
            $row['parent_id'] = isset($row['parent_id']) && $row['parent_id'] !== null ? (int) $row['parent_id'] : null;
            $row['hierarchy_name'] = !empty($row['parent_name'])
                ? trim((string) $row['parent_name']) . ' / ' . trim((string) $row['name'])
                : trim((string) $row['name']);
        }
        unset($row);

        return $rows;
    }

    /**
     * Returns procurement department rows ordered by name.
     * @param bool $active_only
     * @return array
     */
    public function get_departments($active_only = true)
    {
        if ($active_only) {
            $this->db->where('is_active', 1);
        }
        $this->db->order_by('name', 'ASC');
        return $this->db->get(db_prefix() . 'procurement_departments')->result_array();
    }

    // ─── Project titles ──────────────────────────────────────────

    /**
     * Returns project title rows from procurement_project_titles, supporting optional filters for
     * active_only, show_in_dropdown, and source_type. Returns [] when the table does not exist.
     * @param array $filters  Keys: active_only (bool), show_in_dropdown (bool), source_type (string|string[]).
     * @return array
     */
    public function get_project_titles($filters = [])
    {
        $filters = is_array($filters) ? $filters : [];
        $table = db_prefix() . 'procurement_project_titles';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        if (!array_key_exists('active_only', $filters) || !empty($filters['active_only'])) {
            $this->db->where('is_active', 1);
        }
        if (isset($filters['show_in_dropdown'])) {
            $this->db->where('show_in_dropdown', !empty($filters['show_in_dropdown']) ? 1 : 0);
        }
        if (!empty($filters['source_type'])) {
            $source_types = (array) $filters['source_type'];
            $source_types = array_values(array_filter(array_map([$this, 'normalize_project_title_source'], $source_types)));
            if (!empty($source_types)) {
                $this->db->where_in('source_type', $source_types);
            }
        }

        $this->db->order_by('sort_order', 'ASC');
        $this->db->order_by('id', 'ASC');
        return $this->db->get($table)->result_array();
    }

    /**
     * Returns the admin-managed list of project title prefixes used when the PPMP form is in
     * manual-title mode. Comment added so future admins can safely adjust this source list.
     * @param bool $active_only
     * @return array
     */
    public function get_project_title_prefixes($active_only = true)
    {
        $table = db_prefix() . 'procurement_project_title_prefixes';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        if ($active_only) {
            $this->db->where('is_active', 1);
        }

        $this->db->order_by('sort_order', 'ASC');
        $this->db->order_by('id', 'ASC');

        return $this->db->get($table)->result_array();
    }

    /**
     * Resolves the hidden General Description fallback used by the PPMP create/edit form now that
     * the field is no longer shown to end users. Comment added so the default mapping can be altered later.
     * @param string $ppmp_type
     * @return int
     */
    public function resolve_default_general_description_id($ppmp_type = '')
    {
        $ppmp_type = strtolower(trim((string) $ppmp_type));
        $descriptions = $this->get_general_descriptions(true);
        if (empty($descriptions)) {
            return 0;
        }

        $preferred_needles = $ppmp_type === PPMP_TYPE_COMMON
            ? ['common-use', 'common use', 'cse']
            : ['non-common', 'non common', 'supplemental', 'goods', 'general services'];

        foreach ($preferred_needles as $needle) {
            foreach ($descriptions as $row) {
                $name = strtolower(trim((string) ($row['name'] ?? '')));
                if ($name !== '' && strpos($name, $needle) !== false) {
                    return (int) ($row['id'] ?? 0);
                }
            }
        }

        return (int) ($descriptions[0]['id'] ?? 0);
    }

    /**
     * Finds an existing project title by case-insensitive exact name match.
     * @param string $name
     * @return array|null  Row array, or null when not found.
     */
    public function find_project_title_by_name($name)
    {
        $name = trim((string) $name);
        if ($name === '') {
            return null;
        }

        return $this->db->where('LOWER(TRIM(name)) = ' . $this->db->escape(mb_strtolower($name)), null, false)
            ->get(db_prefix() . 'procurement_project_titles')
            ->row_array();
    }

    /**
     * Ensures a manually typed project title exists in the catalog (source_type = 'user',
     * show_in_dropdown = 0). Returns the existing or newly-created row ID.
     * @param string $title
     * @param int    $staff_id  Creator staff ID; 0 means anonymous.
     * @return int
     */
    public function capture_manual_project_title($title, $staff_id = 0)
    {
        $title = trim((string) $title);
        if ($title === '') {
            return 0;
        }

        $existing = $this->find_project_title_by_name($title);
        if ($existing) {
            return (int) ($existing['id'] ?? 0);
        }

        $table = db_prefix() . 'procurement_project_titles';
        $max_sort_order = (int) ($this->db->select_max('sort_order')->get($table)->row()->sort_order ?? 0);
        $this->db->insert($table, [
            'name' => $title,
            'source_type' => 'user',
            'show_in_dropdown' => 0,
            'sort_order' => $max_sort_order + 1,
            'is_active' => 1,
            'created_by' => (int) $staff_id > 0 ? (int) $staff_id : null,
        ]);

        return (int) $this->db->insert_id();
    }

    /**
     * Ensures the PPMP's project_purpose string is present in the title catalog.
     * When project_title_mode is 'custom', calls capture_manual_project_title; otherwise attempts
     * a catalog match first. Returns the matched or newly-created title ID.
     * @param array $data  Must include project_purpose; optionally project_title_mode, staff_id.
     * @return int
     */
    public function sync_project_title_catalog(array $data)
    {
        $project_purpose = trim((string) ($data['project_purpose'] ?? ''));
        if ($project_purpose === '') {
            return 0;
        }

        $mode = trim((string) ($data['project_title_mode'] ?? 'catalog'));
        if ($mode === 'custom') {
            return $this->capture_manual_project_title($project_purpose, (int) ($data['staff_id'] ?? 0));
        }

        $existing = $this->find_project_title_by_name($project_purpose);
        if ($existing) {
            return (int) ($existing['id'] ?? 0);
        }

        return $this->capture_manual_project_title($project_purpose, (int) ($data['staff_id'] ?? 0));
    }

    // ─── Generic dropdown CRUD ───────────────────────────────────

    /**
     * Generic upsert for procurement dropdown/catalog tables. Handles special cases for 'modes',
     * 'mode_documentary_requirements', and 'project_titles'; falls back to direct table write for
     * all other table keys. Returns the affected row ID.
     * @param string $table  Logical table key (e.g. 'categories', 'modes', 'fund_sources').
     * @param array  $data   Row payload; 'id' key triggers an update instead of insert.
     * @return int
     */
    public function save_dropdown_item($table, $data)
    {
        if ($table === 'modes') {
            $table_name = db_prefix() . 'procurement_modes';
            $payload = [
                'name' => trim((string) ($data['name'] ?? '')),
                'code' => trim((string) ($data['code'] ?? '')),
                'mode_group' => $this->normalize_procurement_mode_group($data['mode_group'] ?? ''),
                'description' => trim((string) ($data['description'] ?? '')),
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (int) !!$data['is_active'] : 1,
            ];
            if ($payload['name'] === '') {
                return 0;
            }
            if (!empty($data['id'])) {
                $this->db->where('id', (int) $data['id'])->update($table_name, $payload);
                return (int) $data['id'];
            }

            $this->db->insert($table_name, $payload);
            return (int) $this->db->insert_id();
        }

        if ($table === 'mode_documentary_requirements') {
            $table_name = db_prefix() . 'procurement_mode_documentary_requirements';
            $payload = [
                'mode_id' => (int) ($data['mode_id'] ?? 0),
                'requirement_text' => trim((string) ($data['requirement_text'] ?? '')),
                'document_code' => trim((string) ($data['document_code'] ?? '')),
                'is_required_for_vendor_quotation' => isset($data['is_required_for_vendor_quotation']) ? (int) !!$data['is_required_for_vendor_quotation'] : 0,
                'requires_registration_date' => isset($data['requires_registration_date']) ? (int) !!$data['requires_registration_date'] : 0,
                'requires_expiration_date' => isset($data['requires_expiration_date']) ? (int) !!$data['requires_expiration_date'] : 0,
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (int) !!$data['is_active'] : 1,
            ];
            if ($payload['mode_id'] <= 0 || $payload['requirement_text'] === '') {
                return 0;
            }
            if ($payload['document_code'] === '') {
                $payload['document_code'] = preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower($payload['requirement_text']));
                $payload['document_code'] = trim((string) $payload['document_code'], '_');
            }
            if ($payload['document_code'] === '') {
                $payload['document_code'] = 'requirement_' . $payload['mode_id'] . '_' . max(1, $payload['sort_order']);
            }
            if (!empty($data['id'])) {
                $this->db->where('id', (int) $data['id'])->update($table_name, $payload);
                return (int) $data['id'];
            }

            $this->db->insert($table_name, $payload);
            return (int) $this->db->insert_id();
        }

        if ($table === 'project_titles') {
            $table_name = db_prefix() . 'procurement_project_titles';
            $payload = [
                'name' => trim((string) ($data['name'] ?? '')),
                'source_type' => $this->normalize_project_title_source($data['source_type'] ?? 'admin'),
                'show_in_dropdown' => !empty($data['show_in_dropdown']) ? 1 : 0,
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (int) !!$data['is_active'] : 1,
            ];
            if ($payload['name'] === '') {
                return 0;
            }
            if (!empty($data['id'])) {
                $this->db->where('id', (int) $data['id'])->update($table_name, $payload);
                return (int) $data['id'];
            }

            $payload['created_by'] = get_staff_user_id() ? (int) get_staff_user_id() : null;
            $this->db->insert($table_name, $payload);
            return (int) $this->db->insert_id();
        }

        if ($table === 'project_title_prefixes') {
            $table_name = db_prefix() . 'procurement_project_title_prefixes';
            $payload = [
                'name' => trim((string) ($data['name'] ?? '')),
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (int) !!$data['is_active'] : 1,
            ];
            if ($payload['name'] === '') {
                return 0;
            }
            if (!empty($data['id'])) {
                $this->db->where('id', (int) $data['id'])->update($table_name, $payload);
                return (int) $data['id'];
            }

            $this->db->insert($table_name, $payload);
            return (int) $this->db->insert_id();
        }

        if ($table === 'fund_sources') {
            $table_name = db_prefix() . 'procurement_fund_sources';
            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                return 0;
            }

            $parent_id = isset($data['parent_id']) && $data['parent_id'] !== '' ? (int) $data['parent_id'] : null;
            $record_id = !empty($data['id']) ? (int) $data['id'] : 0;
            if ($record_id > 0 && $parent_id === $record_id) {
                $parent_id = null;
            }

            $payload = [
                'name' => $name,
                'code' => strtoupper(trim((string) ($data['code'] ?? ''))),
                'parent_id' => $parent_id,
                'sort_order' => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
                'is_active' => isset($data['is_active']) ? (int) !!$data['is_active'] : 1,
            ];

            if ($record_id > 0) {
                $this->db->where('id', $record_id)->update($table_name, $payload);
                return $record_id;
            }

            $this->db->insert($table_name, $payload);
            return (int) $this->db->insert_id();
        }

        $table_name = db_prefix() . 'procurement_' . $table;
        if (!empty($data['id'])) {
            $this->db->where('id', $data['id']);
            $this->db->update($table_name, $data);
            return $data['id'];
        } else {
            unset($data['id']);
            $this->db->insert($table_name, $data);
            return $this->db->insert_id();
        }
    }

    /**
     * Deletes a row from a procurement dropdown/catalog table by ID.
     * Handles special cases for 'mode_documentary_requirements' and 'project_titles'.
     * @param string $table  Logical table key.
     * @param int    $id
     * @return bool  True when at least one row was deleted.
     */
    public function delete_dropdown_item($table, $id)
    {
        if ($table === 'mode_documentary_requirements') {
            $this->db->where('id', (int) $id)->delete(db_prefix() . 'procurement_mode_documentary_requirements');
            return $this->db->affected_rows() > 0;
        }

        if ($table === 'project_titles') {
            $this->db->where('id', (int) $id)->delete(db_prefix() . 'procurement_project_titles');
            return $this->db->affected_rows() > 0;
        }

        if ($table === 'project_title_prefixes') {
            $this->db->where('id', (int) $id)->delete(db_prefix() . 'procurement_project_title_prefixes');
            return $this->db->affected_rows() > 0;
        }

        $table_name = db_prefix() . 'procurement_' . $table;
        $this->db->where('id', $id)->delete($table_name);
        return $this->db->affected_rows() > 0;
    }
}
