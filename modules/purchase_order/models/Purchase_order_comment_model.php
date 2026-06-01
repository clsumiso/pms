<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order_comment_model extends CI_Model
{
    /**
     * Loads upstream PR visibility helpers used to scope the PO chat thread safely.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        require_once(module_dir_path('purchase_order') . 'helpers/purchase_order_helper.php');
        $this->ensure_po_comment_schema();
    }

    /**
     * Returns true when the staff member can read and post inside the PO comment thread.
     */
    public function can_access_thread($pr_id, $staff_id)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr || (int) $staff_id <= 0) {
            return false;
        }

        return purchase_order_staff_has_access((int) $staff_id)
            || purchase_order_staff_can_access_monitoring((int) $staff_id)
            || $this->pr_model->can_view_pr($pr, (int) $staff_id);
    }

    /**
     * Loads PO-only chat messages together with actor labels.
     */
    public function get_comments($pr_id)
    {
        return $this->get_comments_by_scope((int) $pr_id, 0);
    }

    /**
     * Loads PO-only chat messages for one specific Purchase Order thread.
     */
    public function get_po_comments($po_id)
    {
        return $this->get_comments_by_scope(0, (int) $po_id);
    }

    /**
     * Loads PO-only chat messages together with actor labels.
     */
    protected function get_comments_by_scope($pr_id = 0, $po_id = 0)
    {
        $commentTable = db_prefix() . 'po_comments';
        if (!$this->db->table_exists($commentTable)) {
            return [];
        }

        $query = $this->db->select('c.*, CONCAT(s.firstname, " ", s.lastname) AS author_name', false)
            ->from($commentTable . ' c')
            ->join(db_prefix() . 'staff s', 's.staffid = c.created_by', 'left');

        if ((int) $po_id > 0) {
            $query->where('c.po_id', (int) $po_id);
        } else {
            $query->where('c.pr_id', (int) $pr_id);
            if ($this->db->field_exists('po_id', $commentTable)) {
                $query->group_start()->where('c.po_id', 0)->or_where('c.po_id IS NULL', null, false)->group_end();
            }
        }

        $comments = $query
            ->order_by('c.created_at', 'ASC')
            ->get()
            ->result_object();

        return $comments;
    }

    /**
     * Inserts one PO chat message.
     */
    public function add_comment($pr_id, $staff_id, $message)
    {
        return $this->add_comment_by_scope((int) $pr_id, 0, (int) $staff_id, $message);
    }

    /**
     * Inserts one PO chat message for a specific Purchase Order.
     */
    public function add_po_comment($po_id, $staff_id, $message)
    {
        return $this->add_comment_by_scope(0, (int) $po_id, (int) $staff_id, $message);
    }

    /**
     * Inserts one PO chat message.
     */
    protected function add_comment_by_scope($pr_id, $po_id, $staff_id, $message)
    {
        $commentTable = db_prefix() . 'po_comments';
        if (!$this->db->table_exists($commentTable) || ((int) $pr_id <= 0 && (int) $po_id <= 0) || (int) $staff_id <= 0) {
            return false;
        }

        $message = trim((string) $message);
        if ($message === '') {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->insert($commentTable, [
            'pr_id' => (int) $pr_id,
            'po_id' => (int) $po_id > 0 ? (int) $po_id : 0,
            'message' => $message,
            'created_by' => (int) $staff_id,
            'created_at' => $now,
        ]);

        $commentId = (int) $this->db->insert_id();
        if ($commentId <= 0) {
            return $commentId;
        }

        if ((int) $po_id > 0) {
            $this->sync_po_comment_notifications_by_po((int) $po_id, (int) $staff_id);
        } else {
            $this->sync_po_comment_notifications((int) $pr_id, (int) $staff_id);
        }

        return $commentId;
    }

    /**
     * Marks the current staff member's aggregated PO discussion notification as read.
     */
    public function mark_po_comment_notifications_read($pr_id, $staff_id)
    {
        $staff_id = (int) $staff_id;
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0 || $staff_id <= 0) {
            return false;
        }

        $this->db->where('touserid', $staff_id)
            ->where('description', 'purchase_order_comment_notification')
            ->where('link', 'purchase_order/manage/' . $pr_id)
            ->update(db_prefix() . 'notifications', [
                'isread' => 1,
                'isread_inline' => 1,
            ]);

        return true;
    }

    /**
     * Marks the current staff member's PO-specific discussion notification as read.
     */
    public function mark_po_comment_notifications_read_by_po($po_id, $staff_id)
    {
        $staff_id = (int) $staff_id;
        $po_id = (int) $po_id;
        if ($po_id <= 0 || $staff_id <= 0) {
            return false;
        }

        $this->db->where('touserid', $staff_id)
            ->where('description', 'purchase_order_comment_notification')
            ->where('link', 'purchase_order/funds_review/' . $po_id)
            ->update(db_prefix() . 'notifications', [
                'isread' => 1,
                'isread_inline' => 1,
            ]);

        return true;
    }

    /**
     * Refreshes one aggregated PO discussion notification per recipient instead of one row per comment.
     */
    public function sync_po_comment_notifications($pr_id, $actor_user_id = 0)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr) {
            return;
        }

        $reference = trim((string) ($pr->pr_number ?? '')) !== '' ? (string) $pr->pr_number : ('PR #' . (int) $pr->id);
        $link = 'purchase_order/manage/' . (int) $pr_id;
        $table = db_prefix() . 'notifications';
        $notify_ids = [];

        foreach ($this->get_po_comment_notification_recipient_ids((int) $pr_id, (int) $actor_user_id) as $recipient_id) {
            $existing = $this->db->where('touserid', (int) $recipient_id)
                ->where('description', 'purchase_order_comment_notification')
                ->where('link', $link)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get($table)
                ->row();

            $count = 1;
            if ($existing) {
                $existing_data = [];
                if (!empty($existing->additional_data)) {
                    $existing_data = @unserialize($existing->additional_data);
                    if (!is_array($existing_data)) {
                        $existing_data = [];
                    }
                }

                if (empty($existing->isread) && !empty($existing_data[1])) {
                    $count = max(1, (int) $existing_data[1] + 1);
                }

                $this->db->where('id', (int) $existing->id)->update($table, [
                    'date' => date('Y-m-d H:i:s'),
                    'isread' => 0,
                    'isread_inline' => 0,
                    'fromuserid' => (int) $actor_user_id,
                    'fromclientid' => 0,
                    'fromcompany' => null,
                    'from_fullname' => $actor_user_id > 0 ? get_staff_full_name((int) $actor_user_id) : '',
                    'additional_data' => serialize([$reference, $count]),
                ]);
            } else {
                if (function_exists('add_notification')) {
                    add_notification([
                        'description' => 'purchase_order_comment_notification',
                        'touserid' => (int) $recipient_id,
                        'link' => $link,
                        'additional_data' => serialize([$reference, $count]),
                        'isread' => 0,
                        'isread_inline' => 0,
                    ]);
                }
            }

            $notify_ids[] = (int) $recipient_id;
        }

        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification(array_values(array_unique($notify_ids)));
        }
    }

    /**
     * Refreshes one aggregated PO discussion notification per recipient for a specific Purchase Order.
     */
    public function sync_po_comment_notifications_by_po($po_id, $actor_user_id = 0)
    {
        $po_id = (int) $po_id;
        if ($po_id <= 0) {
            return;
        }

        $po_table = db_prefix() . 'po_purchase_orders';
        if (!$this->db->table_exists($po_table)) {
            return;
        }

        $purchase_order = $this->db->select('id, pr_id, po_number')
            ->from($po_table)
            ->where('id', $po_id)
            ->get()
            ->row();
        if (!$purchase_order) {
            return;
        }

        $pr = $this->pr_model->get_request((int) $purchase_order->pr_id);
        if (!$pr) {
            return;
        }

        $reference = trim((string) ($purchase_order->po_number ?? '')) !== '' ? (string) $purchase_order->po_number : ('PO #' . $po_id);
        $link = 'purchase_order/funds_review/' . $po_id;
        $table = db_prefix() . 'notifications';
        $notify_ids = [];

        foreach ($this->get_po_comment_notification_recipient_ids((int) $purchase_order->pr_id, (int) $actor_user_id) as $recipient_id) {
            $existing = $this->db->where('touserid', (int) $recipient_id)
                ->where('description', 'purchase_order_comment_notification')
                ->where('link', $link)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get($table)
                ->row();

            $count = 1;
            if ($existing) {
                $existing_data = [];
                if (!empty($existing->additional_data)) {
                    $existing_data = @unserialize($existing->additional_data);
                    if (!is_array($existing_data)) {
                        $existing_data = [];
                    }
                }

                if (empty($existing->isread) && !empty($existing_data[1])) {
                    $count = max(1, (int) $existing_data[1] + 1);
                }

                $this->db->where('id', (int) $existing->id)->update($table, [
                    'date' => date('Y-m-d H:i:s'),
                    'isread' => 0,
                    'isread_inline' => 0,
                    'fromuserid' => (int) $actor_user_id,
                    'fromclientid' => 0,
                    'fromcompany' => null,
                    'from_fullname' => $actor_user_id > 0 ? get_staff_full_name((int) $actor_user_id) : '',
                    'additional_data' => serialize([$reference, $count]),
                ]);
            } else {
                if (function_exists('add_notification')) {
                    add_notification([
                        'description' => 'purchase_order_comment_notification',
                        'touserid' => (int) $recipient_id,
                        'link' => $link,
                        'additional_data' => serialize([$reference, $count]),
                        'isread' => 0,
                        'isread_inline' => 0,
                    ]);
                }
            }

            $notify_ids[] = (int) $recipient_id;
        }

        if (!empty($notify_ids) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification(array_values(array_unique($notify_ids)));
        }
    }

    /**
     * Resolves the users who should receive aggregated PO discussion notifications.
     */
    public function get_po_comment_notification_recipient_ids($pr_id, $actor_user_id = 0)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $recipient_ids = [];
        if (!empty($pr->staff_id)) {
            $recipient_ids[] = (int) $pr->staff_id;
        }

        $po_table = db_prefix() . 'po_purchase_orders';
        if ($this->db->table_exists($po_table)) {
            $po_rows = $this->db->select('created_by, updated_by, certified_funds_staff_id, funds_verified_by')
                ->from($po_table)
                ->where('pr_id', (int) $pr_id)
                ->get()
                ->result_object();
            foreach ($po_rows as $po_row) {
                foreach (['created_by', 'updated_by', 'certified_funds_staff_id', 'funds_verified_by'] as $field) {
                    $value = (int) ($po_row->{$field} ?? 0);
                    if ($value > 0) {
                        $recipient_ids[] = $value;
                    }
                }
            }
        }

        $workflow_steps_table = db_prefix() . 'pr_workflow_steps';
        $step_assignments_table = db_prefix() . 'pr_workflow_step_assignments';
        if ($this->db->table_exists($workflow_steps_table) && $this->db->table_exists($step_assignments_table)) {
            $step_ids = $this->db->select('id')
                ->from($workflow_steps_table)
                ->where('pr_id', (int) $pr_id)
                ->where_in('step_code', ['purchase_order', 'po_approver'])
                ->get()
                ->result_object();

            $ids = array_values(array_filter(array_map(function ($row) {
                return (int) ($row->id ?? 0);
            }, $step_ids)));

            if (!empty($ids)) {
                $assignment_rows = $this->db->select('staff_id')
                    ->from($step_assignments_table)
                    ->where_in('workflow_step_id', $ids)
                    ->get()
                    ->result_object();
                foreach ($assignment_rows as $assignment_row) {
                    $staff_id = (int) ($assignment_row->staff_id ?? 0);
                    if ($staff_id > 0) {
                        $recipient_ids[] = $staff_id;
                    }
                }
            }
        }

        $recipient_ids = array_values(array_unique(array_filter(array_map('intval', $recipient_ids))));
        if ((int) $actor_user_id > 0) {
            $recipient_ids = array_values(array_filter($recipient_ids, function ($recipient_id) use ($actor_user_id) {
                return (int) $recipient_id !== (int) $actor_user_id;
            }));
        }

        return $recipient_ids;
    }

    /**
     * Ensures the PO-specific thread key exists on upgraded installations.
     */
    protected function ensure_po_comment_schema()
    {
        $commentTable = db_prefix() . 'po_comments';
        if ($this->db->table_exists($commentTable) && !$this->db->field_exists('po_id', $commentTable)) {
            $this->db->query("ALTER TABLE `{$commentTable}` ADD `po_id` INT(11) NOT NULL DEFAULT 0 AFTER `pr_id`");
            $this->db->query("ALTER TABLE `{$commentTable}` ADD INDEX `idx_po_comments_po_id` (`po_id`)");
        }
    }
}
