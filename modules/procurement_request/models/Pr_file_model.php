<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_file_model extends CI_Model
{
    protected $facade;

    /**
     * Attaches the compatibility facade so file access logic can reuse workflow and role helpers during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Loads PR document rows with uploader names and resolved audience role codes.
     */
    public function get_pr_documents($pr_id)
    {
        $documents = $this->db->select('d.*, CONCAT(s.firstname, " ", s.lastname) AS uploader_name', false)
            ->from(db_prefix() . 'pr_documents d')
            ->join(db_prefix() . 'staff s', 's.staffid = d.uploaded_by_user_id', 'left')
            ->where('d.pr_id', (int) $pr_id)
            ->order_by('d.created_at', 'DESC')
            ->get()
            ->result_object();

        if (!empty($documents)) {
            $doc_ids = array_map(function ($d) { return (int) $d->id; }, $documents);
            $access_table = db_prefix() . 'pr_document_access';
            $role_map = [];
            if ($this->db->table_exists($access_table)) {
                foreach ($this->db->select('pr_document_id, role_code')
                    ->where_in('pr_document_id', $doc_ids)
                    ->order_by('role_code', 'ASC')
                    ->get($access_table)
                    ->result() as $rr) {
                    $role_map[(int) $rr->pr_document_id][] = trim((string) $rr->role_code);
                }
            }
            foreach ($documents as $document) {
                $document->role_codes = array_values(array_unique(array_filter($role_map[(int) $document->id] ?? [])));
            }
        }

        return $documents;
    }

    /**
     * Filters PR documents down to the rows the current staff member can access.
     */
    public function get_visible_pr_documents($pr_id, $staff_id)
    {
        return array_values(array_filter($this->get_pr_documents((int) $pr_id), function ($document) use ($staff_id) {
            return $this->staff_can_view_document($document, (int) $staff_id);
        }));
    }

    /**
     * Loads a single PR document row with its allowed role codes.
     */
    public function get_pr_document($document_id)
    {
        $document = $this->db->where('id', (int) $document_id)->get(db_prefix() . 'pr_documents')->row_object();
        if ($document) {
            $document->role_codes = $this->get_document_role_codes((int) $document->id);
        }

        return $document;
    }

    /**
     * Saves a PR document row, its audience roles, and the related activity entry.
     */
    public function save_pr_document($pr_id, $workflow_step_id, $staff_id, array $file, array $role_codes, $document_label = '')
    {
        if (empty($file['stored_name']) || empty($file['file_path'])) {
            return false;
        }

        $this->db->insert(db_prefix() . 'pr_documents', [
            'pr_id' => (int) $pr_id,
            'workflow_step_id' => $workflow_step_id ? (int) $workflow_step_id : null,
            'uploaded_by_user_id' => (int) $staff_id,
            'document_label' => trim((string) $document_label) !== '' ? trim((string) $document_label) : $file['file_name'],
            'file_name' => $file['file_name'],
            'stored_name' => $file['stored_name'],
            'file_path' => $file['file_path'],
            'file_size' => (int) ($file['file_size'] ?? 0),
            'mime_type' => $file['mime_type'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $document_id = (int) $this->db->insert_id();

        $this->save_pr_document_access($document_id, $role_codes);
        $this->facade->add_activity_log(
            $pr_id,
            $workflow_step_id,
            $staff_id,
            $this->facade->get_primary_pr_role_code($staff_id),
            'system',
            'Document uploaded: ' . (trim((string) $document_label) !== '' ? trim((string) $document_label) : $file['file_name'])
        );

        return $document_id;
    }

    /**
     * Checks whether the document is visible to the staff member based on uploader, role, and workflow assignment.
     */
    public function staff_can_view_document($document, $staff_id)
    {
        if (!$document) {
            return false;
        }

        if (is_admin() || $this->facade->is_bac_sec_admin($staff_id)) {
            return true;
        }

        if (isset($document->uploaded_by_user_id) && (int) $document->uploaded_by_user_id === (int) $staff_id) {
            return true;
        }

        $staff_roles = $this->facade->get_staff_pr_role_codes($staff_id, isset($document->pr_id) ? (int) $document->pr_id : null);
        $allowed_roles = $this->get_document_role_codes((int) $document->id);

        if (empty($allowed_roles)) {
            return $this->facade->file_bridge_is_staff_assigned_to_pr_workflow((int) $document->pr_id, (int) $staff_id);
        }

        return !empty(array_intersect($staff_roles, $allowed_roles));
    }

    /**
     * Removes a PR document while the uploader still owns the active workflow step.
     */
    public function delete_pr_document($document_id, $staff_id)
    {
        $document = $this->get_pr_document((int) $document_id);
        if (!$document) {
            return ['success' => false, 'message' => 'Document not found.'];
        }

        if (!is_admin() && (int) $document->uploaded_by_user_id !== (int) $staff_id) {
            return ['success' => false, 'message' => 'You can only remove documents you uploaded.'];
        }

        if (!is_admin()) {
            $current_step = $this->facade->get_current_workflow_step((int) $document->pr_id);
            if (!$current_step || (int) $document->workflow_step_id !== (int) $current_step->id) {
                return ['success' => false, 'message' => 'Documents can only be removed while the PR is at the stage they were uploaded in.'];
            }
        }

        if (!empty($document->file_path) && file_exists($document->file_path)) {
            @unlink($document->file_path);
        }

        $this->db->where('pr_document_id', (int) $document_id)->delete(db_prefix() . 'pr_document_access');
        $this->db->where('pr_document_id', (int) $document_id)->delete(db_prefix() . 'pr_document_view_log');
        $this->db->where('id', (int) $document_id)->delete(db_prefix() . 'pr_documents');

        $this->facade->add_activity_log(
            (int) $document->pr_id,
            $document->workflow_step_id ? (int) $document->workflow_step_id : null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id),
            'system',
            'Document removed: ' . ($document->document_label ?: $document->file_name)
        );

        return ['success' => true, 'message' => 'Document removed.'];
    }

    /**
     * Replaces the document audience roles and records the change in the PR activity log.
     */
    public function update_pr_document_audience($document_id, $staff_id, array $role_codes)
    {
        $document = $this->get_pr_document((int) $document_id);
        if (!$document) {
            return ['success' => false, 'message' => 'Document not found.'];
        }

        if (!is_admin() && !$this->facade->is_bac_sec_admin((int) $staff_id) && (int) $document->uploaded_by_user_id !== (int) $staff_id) {
            return ['success' => false, 'message' => 'Only the uploader, BAC admin, or an administrator can update document audience.'];
        }

        $role_codes = array_values(array_unique(array_filter(array_map('trim', $role_codes))));
        if (empty($role_codes)) {
            $role_codes = ['ROLE_ASSIGNED_ACTOR'];
        }

        $this->save_pr_document_access((int) $document_id, $role_codes);

        $role_labels = [];
        foreach ($role_codes as $role_code) {
            $role_labels[] = $this->facade->file_bridge_get_role_label($role_code);
        }

        $this->facade->add_activity_log(
            (int) $document->pr_id,
            $document->workflow_step_id ? (int) $document->workflow_step_id : null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $document->pr_id),
            'system',
            'Document audience updated: ' . ($document->document_label ?: $document->file_name) . ' -> ' . implode(', ', array_filter($role_labels))
        );

        return ['success' => true, 'message' => 'Document audience updated.'];
    }

    /**
     * Renames the document label and records the change in the PR activity log.
     */
    public function update_pr_document_label($document_id, $staff_id, $document_label)
    {
        $document = $this->get_pr_document((int) $document_id);
        if (!$document) {
            return ['success' => false, 'message' => 'Document not found.'];
        }

        if (!is_admin() && !$this->facade->is_bac_sec_admin((int) $staff_id) && (int) $document->uploaded_by_user_id !== (int) $staff_id) {
            return ['success' => false, 'message' => 'Only the uploader, BAC admin, or an administrator can rename the document label.'];
        }

        $document_label = trim((string) $document_label);
        if ($document_label === '') {
            return ['success' => false, 'message' => 'Document label is required.'];
        }

        $old_label = (string) ($document->document_label ?: $document->file_name);
        $this->db->where('id', (int) $document_id)->update(db_prefix() . 'pr_documents', [
            'document_label' => $document_label,
        ]);

        $this->facade->add_activity_log(
            (int) $document->pr_id,
            $document->workflow_step_id ? (int) $document->workflow_step_id : null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $document->pr_id),
            'system',
            'Document label updated: ' . $old_label . ' -> ' . $document_label
        );

        return ['success' => true, 'message' => 'Document label updated.'];
    }

    /**
     * Writes a document view log row for file access auditing.
     */
    public function log_document_view($document_id, $staff_id)
    {
        $this->db->insert(db_prefix() . 'pr_document_view_log', [
            'pr_document_id' => (int) $document_id,
            'viewer_user_id' => (int) $staff_id,
            'ip_address' => $this->input->ip_address(),
            'viewed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    protected function get_document_role_codes($document_id)
    {
        $table = db_prefix() . 'pr_document_access';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('role_code')
            ->where('pr_document_id', (int) $document_id)
            ->order_by('role_code', 'ASC')
            ->get($table)
            ->result();

        return array_values(array_unique(array_filter(array_map(function ($row) {
            return trim((string) $row->role_code);
        }, $rows))));
    }

    protected function save_pr_document_access($document_id, array $role_codes)
    {
        $table = db_prefix() . 'pr_document_access';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $role_codes = array_values(array_unique(array_filter(array_map('trim', $role_codes))));
        $this->db->where('pr_document_id', (int) $document_id)->delete($table);

        foreach ($role_codes as $role_code) {
            $this->db->insert($table, [
                'pr_document_id' => (int) $document_id,
                'role_code' => $role_code,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        return true;
    }
}
