<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_attachment_model
 *
 * Handles PPMP-level file attachments and discussion comments.
 */
class Ppmp_attachment_model extends App_Model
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

    // ─── Attachments ─────────────────────────────────────────────

    /**
     * Returns all attachment rows for the given PPMP, including the uploader's full name.
     * @param int $ppmp_id
     * @return array
     */
    public function get_attachments($ppmp_id)
    {
        $this->db->select('a.*, CONCAT(s.firstname, " ", s.lastname) as uploader_name');
        $this->db->from(db_prefix() . 'procurement_ppmp_attachments a');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = a.uploaded_by', 'left');
        $this->db->where('a.ppmp_id', $ppmp_id);
        $this->db->order_by('a.created_at', 'DESC');
        return $this->db->get()->result_array();
    }

    /**
     * Inserts an attachment record into procurement_ppmp_attachments and logs the upload activity.
     * @param array $data  Must include ppmp_id, uploaded_by, and file meta fields.
     * @return int  The new attachment ID, or 0 on failure.
     */
    public function add_attachment($data)
    {
        $this->db->insert(db_prefix() . 'procurement_ppmp_attachments', $data);
        $id = (int) $this->db->insert_id();
        if ($id > 0) {
            $label = trim((string) ($data['description'] ?? ''));
            if ($label === '') {
                $label = trim((string) ($data['original_name'] ?? 'Attachment'));
            }
            $this->facade->log_global_ppmp_activity((int) ($data['ppmp_id'] ?? 0), 'document uploaded: ' . $label . '.');
        }

        return $id;
    }

    /**
     * Returns a single attachment row by its primary key, or null when not found.
     * @param int $id
     * @return object|null
     */
    public function get_attachment($id)
    {
        return $this->db->where('id', $id)->get(db_prefix() . 'procurement_ppmp_attachments')->row();
    }

    /**
     * Deletes an attachment record and removes the physical file from disk when it is a file upload.
     * @param int $id
     * @return bool  False when the attachment does not exist.
     */
    public function delete_attachment($id)
    {
        $att = $this->get_attachment($id);
        if (!$att) return false;

        if ((isset($att->source_type) ? $att->source_type : 'file') !== 'link' && !empty($att->file_name)) {
            $path = FCPATH . 'uploads/procurement/' . $att->file_name;
            if (file_exists($path)) {
                unlink($path);
            }
        }
        $this->db->where('id', $id)->delete(db_prefix() . 'procurement_ppmp_attachments');
        return true;
    }

    /**
     * Returns all active allowed file-extension rows from procurement_allowed_extensions.
     * @return array
     */
    public function get_allowed_extensions()
    {
        $this->db->where('is_active', 1);
        return $this->db->get(db_prefix() . 'procurement_allowed_extensions')->result_array();
    }

    // ─── Comments ────────────────────────────────────────────────

    /**
     * Returns all discussion comments for the given PPMP, including the commenter's full name.
     * @param int $ppmp_id
     * @return array
     */
    public function get_comments($ppmp_id)
    {
        $this->db->select('c.*, CONCAT(s.firstname, " ", s.lastname) as staff_name');
        $this->db->from(db_prefix() . 'procurement_ppmp_comments c');
        $this->db->join(db_prefix() . 'staff s', 's.staffid = c.staff_id', 'left');
        $this->db->where('c.ppmp_id', $ppmp_id);
        $this->db->order_by('c.created_at', 'DESC');
        return $this->db->get()->result_array();
    }

    /**
     * Inserts a comment into procurement_ppmp_comments and logs the activity on the PPMP.
     * @param array $data  Must include ppmp_id, staff_id, and comment fields.
     * @return int  The new comment ID, or 0 on failure.
     */
    public function add_comment($data)
    {
        $this->db->insert(db_prefix() . 'procurement_ppmp_comments', $data);
        $id = (int) $this->db->insert_id();
        if ($id > 0) {
            $comment = trim((string) ($data['comment'] ?? ''));
            if ($comment !== '') {
                $this->facade->log_global_ppmp_activity((int) ($data['ppmp_id'] ?? 0), 'comment added: ' . mb_strimwidth($comment, 0, 140, '...'));
            }
        }

        return $id;
    }
}
