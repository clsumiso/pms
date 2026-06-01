<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_settings_model
 *
 * Handles procurement settings key-value store and department abbreviation helpers.
 */
class Ppmp_settings_model extends App_Model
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

    // ─── Settings ────────────────────────────────────────────────

    /**
     * Returns the value of a procurement setting by key, or $default when the key is not found.
     * @param string $key
     * @param mixed  $default
     * @return mixed
     */
    public function get_setting($key, $default = '')
    {
        $this->db->where('setting_key', $key);
        $row = $this->db->get(db_prefix() . 'procurement_settings')->row();
        return $row ? $row->setting_value : $default;
    }

    /**
     * Upserts a key-value pair in procurement_settings. Creates the row when the key does not yet exist.
     * @param string $key
     * @param mixed  $value
     * @param string $group  Setting group; defaults to 'general'.
     * @return true
     */
    public function save_setting($key, $value, $group = 'general')
    {
        $this->db->where('setting_key', $key);
        $exists = $this->db->count_all_results(db_prefix() . 'procurement_settings');

        if ($exists) {
            $this->db->where('setting_key', $key);
            $this->db->update(db_prefix() . 'procurement_settings', ['setting_value' => $value]);
        } else {
            $this->db->insert(db_prefix() . 'procurement_settings', [
                'setting_key'   => $key,
                'setting_value' => $value,
                'setting_group' => $group,
            ]);
        }
        return true;
    }

    // ─── Department abbreviation helpers ─────────────────────────

    /**
     * Derives a short uppercase abbreviation (up to 6 characters) from a department name by
     * taking the first letter of each significant word, skipping common stop-words.
     * @param string $name
     * @return string
     */
    public function normalize_department_abbreviation($name)
    {
        $name = strtoupper(trim((string) $name));
        if ($name === '') {
            return 'DEPT';
        }

        $name = preg_replace('/[^A-Z0-9 ]+/', ' ', $name);
        $parts = preg_split('/\s+/', trim((string) $name));
        $stopwords = ['AND', 'OF', 'THE', 'FOR', 'TO', 'IN', 'ON', 'OFFICE'];
        $abbr = '';

        foreach ($parts as $part) {
            if ($part === '' || in_array($part, $stopwords, true)) {
                continue;
            }
            $abbr .= substr($part, 0, 1);
            if (strlen($abbr) >= 6) {
                break;
            }
        }

        if ($abbr === '') {
            $compact = preg_replace('/[^A-Z0-9]+/', '', $name);
            $abbr = substr($compact, 0, 6);
        }

        return $abbr !== '' ? $abbr : 'DEPT';
    }

    /**
     * Returns the stored abbreviation for a department, generating and persisting one when absent.
     * Runs the ALTER TABLE migration to add the abbreviation column if it does not yet exist.
     * @param int    $department_id
     * @param string $department_name  Fallback name used when the row's name field is empty.
     * @return string
     */
    public function ensure_department_abbreviation($department_id, $department_name = '')
    {
        $department_id = (int) $department_id;
        if ($department_id <= 0) {
            return 'DEPT';
        }

        $departments_table = db_prefix() . 'procurement_departments';
        if ($this->db->table_exists($departments_table) && !$this->db->field_exists('abbreviation', $departments_table)) {
            $this->db->query("ALTER TABLE `" . $departments_table . "` ADD `abbreviation` VARCHAR(20) NULL AFTER `name`");
        }

        $department = $this->db->select('id, name, abbreviation')
            ->where('id', $department_id)
            ->get($departments_table)
            ->row();

        $abbr = trim((string) ($department->abbreviation ?? ''));
        if ($abbr !== '') {
            return strtoupper($abbr);
        }

        $resolved_name = trim((string) ($department->name ?? $department_name));
        $abbr = $this->normalize_department_abbreviation($resolved_name);
        $this->db->where('id', $department_id)->update($departments_table, ['abbreviation' => $abbr]);

        return $abbr;
    }
}
