<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_end_user_delegate_model extends CI_Model
{
    protected $facade;

    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    protected function get_table()
    {
        return db_prefix() . 'pr_end_user_delegations';
    }

    protected function now()
    {
        return date('Y-m-d H:i:s');
    }

    public function expire_stale_requests()
    {
        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return;
        }

        $now = $this->now();
        $this->db->where('status', 'accepted')
            ->where('valid_until IS NOT NULL', null, false)
            ->where('valid_until <', $now)
            ->update($table, [
                'status' => 'expired',
                'is_active' => 0,
                'updated_at' => $now,
            ]);

        $this->db->where('status', 'pending')
            ->where('valid_until IS NOT NULL', null, false)
            ->where('valid_until <', $now)
            ->update($table, [
                'status' => 'expired',
                'is_active' => 0,
                'updated_at' => $now,
            ]);
    }

    public function get_active_staff_directory($exclude_staff_id = 0)
    {
        $this->db->select('staffid, firstname, lastname, email')
            ->from(db_prefix() . 'staff')
            ->where('active', 1);

        if ((int) $exclude_staff_id > 0) {
            $this->db->where('staffid !=', (int) $exclude_staff_id);
        }

        return $this->db->order_by('firstname', 'ASC')
            ->order_by('lastname', 'ASC')
            ->get()
            ->result_object();
    }

    public function get_request($id)
    {
        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->select('d.*,
                CONCAT(req.firstname, " ", req.lastname) AS delegator_name,
                req.email AS delegator_email,
                CONCAT(del.firstname, " ", del.lastname) AS delegate_name,
                del.email AS delegate_email,
                CONCAT(acc.firstname, " ", acc.lastname) AS accepted_by_name,
                CONCAT(rev.firstname, " ", rev.lastname) AS revoked_by_name', false)
            ->from($table . ' d')
            ->join(db_prefix() . 'staff req', 'req.staffid = d.delegator_staff_id', 'left')
            ->join(db_prefix() . 'staff del', 'del.staffid = d.delegate_staff_id', 'left')
            ->join(db_prefix() . 'staff acc', 'acc.staffid = d.accepted_by_staff_id', 'left')
            ->join(db_prefix() . 'staff rev', 'rev.staffid = d.revoked_by_staff_id', 'left')
            ->where('d.id', (int) $id)
            ->get()
            ->row_object();
    }

    public function get_latest_request_for_delegator($delegator_staff_id)
    {
        $this->expire_stale_requests();

        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->from($table)
            ->where('delegator_staff_id', (int) $delegator_staff_id)
            ->order_by('id', 'DESC')
            ->get()
            ->row_object();
    }

    public function get_incoming_notice_for_delegate($delegate_staff_id)
    {
        $this->expire_stale_requests();

        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return null;
        }

        $now = $this->now();

        $row = $this->db->select('d.id', false)
            ->from($table . ' d')
            ->join(db_prefix() . 'staff delegator', 'delegator.staffid = d.delegator_staff_id AND delegator.active = 1', 'inner')
            ->join(db_prefix() . 'staff delegate', 'delegate.staffid = d.delegate_staff_id AND delegate.active = 1', 'inner')
            ->where('d.delegate_staff_id', (int) $delegate_staff_id)
            ->where_in('d.status', ['pending', 'accepted'])
            ->group_start()
                ->where('d.valid_until IS NULL', null, false)
                ->or_where('d.valid_until >=', $now)
            ->group_end()
            ->order_by("FIELD(d.status, 'pending', 'accepted')", '', false)
            ->order_by('d.id', 'DESC')
            ->get()
            ->row();

        return $row ? $this->get_request((int) $row->id) : null;
    }

    public function get_active_request_for_delegator($delegator_staff_id)
    {
        $this->expire_stale_requests();

        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return null;
        }

        $now = $this->now();
        $row = $this->db->select('id')
            ->from($table)
            ->where('delegator_staff_id', (int) $delegator_staff_id)
            ->where('status', 'accepted')
            ->where('is_active', 1)
            ->group_start()
                ->where('valid_from IS NULL', null, false)
                ->or_where('valid_from <=', $now)
            ->group_end()
            ->group_start()
                ->where('valid_until IS NULL', null, false)
                ->or_where('valid_until >=', $now)
            ->group_end()
            ->order_by('id', 'DESC')
            ->get()
            ->row();

        return $row ? $this->get_request((int) $row->id) : null;
    }

    public function get_active_request_for_delegate_and_delegator($delegate_staff_id, $delegator_staff_id)
    {
        $this->expire_stale_requests();

        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return null;
        }

        $now = $this->now();
        $row = $this->db->select('id')
            ->from($table)
            ->where('delegate_staff_id', (int) $delegate_staff_id)
            ->where('delegator_staff_id', (int) $delegator_staff_id)
            ->where('status', 'accepted')
            ->where('is_active', 1)
            ->group_start()
                ->where('valid_from IS NULL', null, false)
                ->or_where('valid_from <=', $now)
            ->group_end()
            ->group_start()
                ->where('valid_until IS NULL', null, false)
                ->or_where('valid_until >=', $now)
            ->group_end()
            ->order_by('id', 'DESC')
            ->get()
            ->row();

        return $row ? $this->get_request((int) $row->id) : null;
    }

    public function get_active_delegator_ids_for_delegate($delegate_staff_id)
    {
        $this->expire_stale_requests();

        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $now = $this->now();
        $rows = $this->db->distinct()
            ->select('delegator_staff_id')
            ->from($table)
            ->where('delegate_staff_id', (int) $delegate_staff_id)
            ->where('status', 'accepted')
            ->where('is_active', 1)
            ->group_start()
                ->where('valid_from IS NULL', null, false)
                ->or_where('valid_from <=', $now)
            ->group_end()
            ->group_start()
                ->where('valid_until IS NULL', null, false)
                ->or_where('valid_until >=', $now)
            ->group_end()
            ->get()
            ->result_array();

        return array_values(array_unique(array_filter(array_map('intval', array_column($rows, 'delegator_staff_id')))));
    }

    protected function disable_existing_requests($delegator_staff_id, $actor_staff_id, $reason_status = 'revoked')
    {
        $table = $this->get_table();
        if (!$this->db->table_exists($table)) {
            return;
        }

        $this->db->where('delegator_staff_id', (int) $delegator_staff_id)
            ->where_in('status', ['pending', 'accepted'])
            ->update($table, [
                'status' => $reason_status,
                'is_active' => 0,
                'revoked_at' => $this->now(),
                'revoked_by_staff_id' => (int) $actor_staff_id,
                'updated_at' => $this->now(),
            ]);
    }

    public function save_request($delegator_staff_id, $delegate_staff_id, $valid_from, $valid_until, $actor_staff_id)
    {
        $delegator_staff_id = (int) $delegator_staff_id;
        $delegate_staff_id = (int) $delegate_staff_id;
        $actor_staff_id = (int) $actor_staff_id;
        $table = $this->get_table();

        if (!$this->db->table_exists($table)) {
            return ['success' => false, 'message' => 'Delegation table is not available.'];
        }
        if ($delegator_staff_id <= 0 || $delegate_staff_id <= 0) {
            return ['success' => false, 'message' => 'Select a valid delegate.'];
        }
        if ($delegator_staff_id === $delegate_staff_id) {
            return ['success' => false, 'message' => 'You cannot delegate authority to yourself.'];
        }

        $delegate = $this->db->select('staffid, active')
            ->from(db_prefix() . 'staff')
            ->where('staffid', $delegate_staff_id)
            ->get()
            ->row();
        if (!$delegate || (int) ($delegate->active ?? 0) !== 1) {
            return ['success' => false, 'message' => 'Selected delegate is not active.'];
        }

        $valid_from = trim((string) $valid_from) !== '' ? date('Y-m-d H:i:s', strtotime((string) $valid_from)) : $this->now();
        $valid_until = trim((string) $valid_until) !== '' ? date('Y-m-d H:i:s', strtotime((string) $valid_until)) : null;

        if ($valid_until !== null && strtotime($valid_until) <= strtotime($valid_from)) {
            return ['success' => false, 'message' => 'Delegation end date/time must be later than the start date/time.'];
        }

        $this->disable_existing_requests($delegator_staff_id, $actor_staff_id, 'revoked');

        $payload = [
            'delegator_staff_id' => $delegator_staff_id,
            'delegate_staff_id' => $delegate_staff_id,
            'status' => 'pending',
            'valid_from' => $valid_from,
            'valid_until' => $valid_until,
            'is_active' => 1,
            'created_by_staff_id' => $actor_staff_id ?: $delegator_staff_id,
            'created_at' => $this->now(),
            'updated_at' => $this->now(),
        ];

        $this->db->insert($table, $payload);
        $request_id = (int) $this->db->insert_id();

        if ($request_id > 0) {
            $request = $this->get_request($request_id);
            add_notification([
                'touserid' => $delegate_staff_id,
                'description' => 'pr_notification_end_user_delegate_request',
                'link' => 'staff/edit_profile/' . $delegate_staff_id,
                'additional_data' => serialize([
                    $request ? $request->delegator_name : get_staff_full_name($delegator_staff_id),
                    _dt($valid_from),
                    !empty($valid_until) ? _dt($valid_until) : 'Until revoked',
                ]),
            ]);
        }

        return ['success' => $request_id > 0, 'message' => $request_id > 0 ? 'Delegation request sent. The selected staff member must accept it before it becomes active.' : 'Failed to save delegation request.'];
    }

    public function revoke_request($request_id, $actor_staff_id)
    {
        $request = $this->get_request($request_id);
        if (!$request) {
            return ['success' => false, 'message' => 'Delegation request not found.'];
        }

        $actor_staff_id = (int) $actor_staff_id;
        if ((int) $request->delegator_staff_id !== $actor_staff_id && !is_admin()) {
            return ['success' => false, 'message' => 'You are not allowed to revoke this delegation.'];
        }

        $affected_requests = $this->db->select('id')
            ->from($this->get_table())
            ->where('delegator_staff_id', (int) $request->delegator_staff_id)
            ->where_in('status', ['pending', 'accepted'])
            ->get()
            ->result_array();

        // Revoke every still-actionable delegation for this end user immediately so
        // delegate notices and access checks stop on the next request without any
        // further action from the delegate.
        $this->disable_existing_requests((int) $request->delegator_staff_id, $actor_staff_id, 'revoked');

        foreach ($affected_requests as $affected_request_row) {
            $affected_request = $this->get_request((int) ($affected_request_row['id'] ?? 0));
            if (empty($affected_request) || empty($affected_request->delegate_staff_id)) {
                continue;
            }

            add_notification([
                'touserid' => (int) $affected_request->delegate_staff_id,
                'description' => 'pr_notification_end_user_delegate_revoked',
                'link' => 'staff/edit_profile/' . (int) $affected_request->delegate_staff_id,
                'additional_data' => serialize([
                    $affected_request->delegator_name ?: get_staff_full_name((int) $request->delegator_staff_id),
                ]),
            ]);
        }

        return ['success' => true, 'message' => 'Delegation revoked.'];
    }

    public function respond_to_request($request_id, $delegate_staff_id, $decision)
    {
        $request = $this->get_request($request_id);
        if (!$request) {
            return ['success' => false, 'message' => 'Delegation request not found.'];
        }

        $delegate_staff_id = (int) $delegate_staff_id;
        if ((int) $request->delegate_staff_id !== $delegate_staff_id) {
            return ['success' => false, 'message' => 'You are not allowed to respond to this request.'];
        }
        if ((string) $request->status !== 'pending') {
            return ['success' => false, 'message' => 'This delegation request is no longer pending.'];
        }

        $decision = strtolower(trim((string) $decision));
        if (!in_array($decision, ['accepted', 'rejected'], true)) {
            return ['success' => false, 'message' => 'Invalid response.'];
        }

        $payload = [
            'status' => $decision,
            'is_active' => $decision === 'accepted' ? 1 : 0,
            'accepted_by_staff_id' => $decision === 'accepted' ? $delegate_staff_id : null,
            'accepted_at' => $decision === 'accepted' ? $this->now() : null,
            'updated_at' => $this->now(),
        ];

        $this->db->where('id', (int) $request_id)->update($this->get_table(), $payload);

        add_notification([
            'touserid' => (int) $request->delegator_staff_id,
            'description' => $decision === 'accepted' ? 'pr_notification_end_user_delegate_accepted' : 'pr_notification_end_user_delegate_rejected',
            'link' => 'staff/edit_profile/' . (int) $request->delegator_staff_id,
            'additional_data' => serialize([
                $request->delegate_name ?: get_staff_full_name($delegate_staff_id),
                !empty($request->valid_until) ? _dt($request->valid_until) : 'Until revoked',
            ]),
        ]);

        return [
            'success' => true,
            'message' => $decision === 'accepted'
                ? 'Delegation accepted. You can now act on behalf of the requesting end user within the allowed duration.'
                : 'Delegation request rejected.',
        ];
    }
}
