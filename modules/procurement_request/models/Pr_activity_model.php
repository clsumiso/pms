<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_activity_model extends CI_Model
{
    protected $facade;
    protected $pr_global_activity_prefix = 'PR';
    protected $runtime_pr_attention_state_cache = [];

    /**
     * Attaches the compatibility facade so this domain model can reuse stable PR APIs during the rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Clears per-request attention cache entries after workflow state changes.
     */
    public function clear_runtime_cache($pr_id)
    {
        $pr_id = (int) $pr_id;
        foreach (array_keys($this->runtime_pr_attention_state_cache) as $cache_key) {
            if (strpos($cache_key, $pr_id . ':') === 0) {
                unset($this->runtime_pr_attention_state_cache[$cache_key]);
            }
        }
    }

    /**
     * Builds the current user's read/unread attention state for the actionable PR stage.
     */
    public function get_pr_attention_state($pr, $staff_id)
    {
        $cache_key = (int) ($pr->id ?? 0) . ':' . (int) $staff_id;
        if (isset($this->runtime_pr_attention_state_cache[$cache_key])) {
            return $this->runtime_pr_attention_state_cache[$cache_key];
        }

        $context = $this->get_pr_attention_context($pr, $staff_id);
        if (!$context) {
            return $this->runtime_pr_attention_state_cache[$cache_key] = [
                'is_actionable' => false,
                'is_unread' => false,
                'can_mark_unread' => false,
                'can_mark_read' => false,
                'stage_label' => '',
                'unread_override' => false,
            ];
        }

        $row = $this->get_pr_attention_row((int) $pr->id, (int) $staff_id, $context);
        $is_unread = !$row || !empty($row->unread_override) || empty($row->read_at);

        return $this->runtime_pr_attention_state_cache[$cache_key] = [
            'is_actionable' => true,
            'is_unread' => $is_unread,
            'can_mark_unread' => !$is_unread,
            'can_mark_read' => $is_unread && !empty($row->unread_override),
            'stage_label' => $context['label'],
            'stage_key' => $context['stage_key'],
            'assignment_fingerprint' => $context['assignment_fingerprint'],
            'unread_override' => !empty($row->unread_override),
        ];
    }

    /**
     * Marks the current actionable attention state as read for the given staff member.
     */
    public function mark_pr_attention_read($pr_id, $staff_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return false;
        }

        $context = $this->get_pr_attention_context($pr, $staff_id);
        if (!$context) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->get_pr_attention_row((int) $pr_id, (int) $staff_id, $context);
        $payload = [
            'read_at' => $now,
            'unread_override' => 0,
            'last_opened_at' => $now,
        ];
        if (!$row) {
            $payload['first_seen_at'] = $now;
        }

        $this->save_pr_attention_row((int) $pr_id, (int) $staff_id, $context, $payload);
        return true;
    }

    /**
     * Toggles a user's manual unread marker for the PR's current actionable step.
     */
    public function set_pr_attention_unread($pr_id, $staff_id, $is_unread = true)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return ['success' => false, 'message' => 'PR not found.'];
        }

        $context = $this->get_pr_attention_context($pr, $staff_id);
        if (!$context) {
            return ['success' => false, 'message' => 'This request is not actionable for you right now.'];
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->get_pr_attention_row((int) $pr_id, (int) $staff_id, $context);
        $payload = [
            'unread_override' => $is_unread ? 1 : 0,
            'read_at' => $is_unread ? ($row->read_at ?? $now) : $now,
            'last_opened_at' => $now,
        ];
        if (!$row) {
            $payload['first_seen_at'] = $now;
        }

        $this->save_pr_attention_row((int) $pr_id, (int) $staff_id, $context, $payload);

        $message = $is_unread
            ? 'Marked this request as unread for later review.'
            : 'Marked this request as read.';
        $this->add_activity_log(
            (int) $pr_id,
            null,
            (int) $staff_id,
            $this->facade->get_primary_pr_role_code((int) $staff_id, (int) $pr_id),
            'system',
            $message
        );

        return [
            'success' => true,
            'message' => $is_unread ? 'Request marked as unread.' : 'Request marked as read.',
        ];
    }

    /**
     * Counts actionable pending requests that are still unread for the staff member.
     */
    public function get_pr_unread_pending_count($staff_id)
    {
        $count = 0;
        foreach ($this->facade->get_pending_for_staff((int) $staff_id) as $request) {
            $state = $this->get_pr_attention_state($request, (int) $staff_id);
            if (!empty($state['is_unread'])) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Sends a one-time bell notification to procurement-office handlers when a PR is first created
     * from PPMP, without turning the draft into a normal actionable-stage notification.
     */
    public function notify_procurement_creation_recipients($pr_id, $actor_user_id = 0)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return;
        }

        $recipient_ids = [];
        foreach ((array) $this->facade->get_workflow_routes((int) $pr_id) as $route) {
            if (trim((string) ($route->assigned_role ?? '')) !== 'procurement_buyer') {
                continue;
            }

            foreach (array_map('intval', (array) ($route->assigned_staff_ids ?? [])) as $staff_id) {
                if ($staff_id > 0) {
                    $recipient_ids[] = $staff_id;
                }
            }
        }

        if (empty($recipient_ids)) {
            $recipient_ids = array_map('intval', (array) $this->facade->find_hierarchy_staff_ids_by_role_codes(
                ['buyer', 'staff', 'focal_person', 'office_head'],
                [
                    'office_key' => 'procurement_office',
                    'capability' => 'can_process_pr',
                ]
            ));
        }

        $recipient_ids = array_values(array_unique(array_filter($recipient_ids)));
        if (empty($recipient_ids)) {
            return;
        }

        $reference = $this->get_pr_reference_label($pr);
        $stage_label = 'Procurement Office Intake';
        $link = 'procurement_request/purchase_request/view/' . (int) $pr_id . '?creation_notice=1';
        $notified_users = [];

        foreach ($recipient_ids as $staff_id) {
            if ($staff_id <= 0 || ($actor_user_id > 0 && $staff_id === (int) $actor_user_id)) {
                continue;
            }

            if ($this->pr_notification_exists($staff_id, $link)) {
                continue;
            }

            $notified = add_notification([
                'description' => 'pr_notification_stage_attention',
                'touserid' => (int) $staff_id,
                'link' => $link,
                'additional_data' => serialize([$reference, $stage_label]),
            ]);

            if ($notified) {
                $notified_users[] = (int) $staff_id;
            }
        }

        if (!empty($notified_users) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification(array_values(array_unique($notified_users)));
        }
    }

    /**
     * Persists a PR activity entry and mirrors important entries to the global system log.
     */
    public function add_activity_log($pr_id, $step_id, $actor_user_id, $actor_role, $entry_type, $message)
    {
        $this->db->insert(db_prefix() . 'pr_activity_log', [
            'pr_id' => (int) $pr_id,
            'step_id' => $step_id ? (int) $step_id : null,
            'actor_user_id' => (int) $actor_user_id,
            'actor_role' => $actor_role,
            'entry_type' => $entry_type,
            'message' => $message,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        if ($this->should_mirror_pr_activity_to_global($entry_type, $message)) {
            $this->log_global_pr_activity((int) $pr_id, (string) $message);
        }

        return (int) $this->db->insert_id();
    }

    /**
     * Pushes stage-attention notifications to the currently assigned PR actors.
     */
    public function sync_pr_stage_attention_notifications($pr_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return;
        }

        // Draft PR creation from PPMP should not fan out stage notifications until the workflow is
        // explicitly submitted and a real assigned step becomes active.
        if ((int) ($pr->current_stage ?? 0) === (int) PR_STAGE_DRAFT || empty($pr->is_submitted)) {
            return;
        }

        $current_step = $this->facade->get_current_workflow_step((int) $pr_id);
        if (!$current_step || empty($current_step->assigned_user_ids)) {
            return;
        }

        $notified_users = [];
        $description_key = $notification_type === 'returned'
            ? 'pr_notification_returned_attention'
            : 'pr_notification_stage_attention';
        $reference = $this->get_pr_reference_label($pr);

        foreach (array_unique(array_map('intval', (array) $current_step->assigned_user_ids)) as $staff_id) {
            if ($staff_id <= 0 || ($actor_user_id > 0 && $staff_id === (int) $actor_user_id)) {
                continue;
            }

            $context = $this->get_pr_attention_context($pr, $staff_id);
            if (!$context) {
                continue;
            }

            $stage_label = trim((string) ($current_step->step_label ?? $context['label'] ?? pr_get_stage_label((int) ($pr->current_stage ?? 0))));

            $link = 'procurement_request/purchase_request/view/' . (int) $pr_id
                . '?attention_stage=' . rawurlencode((string) $context['stage_key'])
                . '&attention_key=' . rawurlencode(substr((string) $context['assignment_fingerprint'], 0, 16));

            if ($this->pr_notification_exists($staff_id, $link)) {
                continue;
            }

            $notified = add_notification([
                'description' => $description_key,
                'touserid' => (int) $staff_id,
                'link' => $link,
                'additional_data' => serialize([$reference, $stage_label]),
            ]);

            if ($notified) {
                $notified_users[] = (int) $staff_id;
            }
        }

        if (!empty($notified_users) && function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification(array_values(array_unique($notified_users)));
        }
    }

    /**
     * Returns recent PR attention notifications with translated messages and unread flags.
     */
    public function get_pr_attention_notification_log($pr_id, $limit = 10)
    {
        $rows = $this->db->select('n.*, CONCAT(s.firstname, " ", s.lastname) AS target_name', false)
            ->from(db_prefix() . 'notifications n')
            ->join(db_prefix() . 'staff s', 's.staffid = n.touserid', 'left')
            ->group_start()
                ->where('n.description', 'pr_notification_stage_attention')
                ->or_where('n.description', 'pr_notification_returned_attention')
            ->group_end()
            ->like('n.link', 'procurement_request/purchase_request/view/' . (int) $pr_id, 'after')
            ->order_by('n.date', 'DESC')
            ->limit(max(0, (int) $limit))
            ->get()
            ->result_array();

        foreach ($rows as &$row) {
            $additional_data = [];
            if (!empty($row['additional_data'])) {
                $additional_data = app_unserialize($row['additional_data']);
                if (!is_array($additional_data)) {
                    $additional_data = [];
                }
            }

            $row['message'] = _l($row['description'], $additional_data);
            $row['stage_label'] = isset($additional_data[1]) ? (string) $additional_data[1] : '';
            $row['is_unread'] = ((int) ($row['isread'] ?? 1) === 0) || ((int) ($row['isread_inline'] ?? 1) === 0);
        }
        unset($row);

        return $rows;
    }

    /**
     * Loads the PR activity timeline with actor display names for the view layer.
     */
    public function get_activity_log($pr_id)
    {
        $office_assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $office_table = db_prefix() . 'pr_offices';
        $office_select = "'' AS actor_office_name";

        if ($this->db->table_exists($office_assignment_table) && $this->db->table_exists($office_table)) {
            $office_select = '(SELECT o.office_name
                FROM `' . $office_assignment_table . '` a
                LEFT JOIN `' . $office_table . '` o ON o.id = a.office_id
                WHERE a.staff_id = l.actor_user_id
                  AND a.is_active = 1
                ORDER BY a.id ASC
                LIMIT 1) AS actor_office_name';
        }

        return $this->db->select('l.*, CONCAT(s.firstname, " ", s.lastname) AS actor_name, ' . $office_select, false)
            ->from(db_prefix() . 'pr_activity_log l')
            ->join(db_prefix() . 'staff s', 's.staffid = l.actor_user_id', 'left')
            ->where('l.pr_id', (int) $pr_id)
            ->order_by('l.created_at', 'DESC')
            ->get()
            ->result_object();
    }

    /**
     * Filters the activity timeline down to printable-document interactions.
     */
    public function get_printable_activity_log($pr_id, $limit = 20)
    {
        $entries = array_values(array_filter($this->get_activity_log((int) $pr_id), function ($entry) {
            return trim((string) ($entry->entry_type ?? '')) === 'system'
                && stripos((string) ($entry->message ?? ''), 'printable') !== false;
        }));

        $limit = (int) $limit;
        if ($limit > 0 && count($entries) > $limit) {
            $entries = array_slice($entries, 0, $limit);
        }

        return $entries;
    }

    /**
     * Summarizes recent printable interactions for dashboard and workspace widgets.
     */
    public function get_printable_activity_summary($pr_id)
    {
        $entries = $this->get_printable_activity_log((int) $pr_id, 0);
        $total = count($entries);
        $last = $entries[0] ?? null;

        return [
            'total' => $total,
            'last_user' => $last ? (string) ($last->actor_name ?? 'System') : '',
            'last_action' => $last ? (string) ($last->message ?? '') : '',
            'last_when' => $last ? (string) ($last->created_at ?? '') : '',
        ];
    }

    protected function get_pr_attention_table()
    {
        return db_prefix() . 'pr_attention_states';
    }

    protected function get_pr_attention_context($pr, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($pr) || $staff_id <= 0 || !$this->facade->can_act_on_pr($pr, $staff_id)) {
            return null;
        }

        $current_step = $this->facade->get_current_workflow_step((int) $pr->id);
        if ($current_step) {
            $assigned_user_ids = array_map('intval', (array) ($current_step->assigned_user_ids ?? []));
            sort($assigned_user_ids);
            $stage_key = 'workflow_step:' . (int) $current_step->id;
            $fingerprint = sha1(json_encode([
                'stage_key' => $stage_key,
                'pr_stage' => (int) ($pr->current_stage ?? 0),
                'step_status' => (string) ($current_step->status ?? ''),
                'assigned_users' => $assigned_user_ids,
                'activated_at' => (string) ($current_step->activated_at ?? ''),
                'updated_at' => (string) ($current_step->updated_at ?? ''),
            ]));

            return [
                'stage_key' => $stage_key,
                'assignment_fingerprint' => $fingerprint,
                'label' => (string) ($current_step->step_label ?? pr_get_stage_label((int) ($pr->current_stage ?? 0))),
                'is_actionable' => true,
            ];
        }

        $stage_key = 'stage:' . (int) ($pr->current_stage ?? 0);
        $fingerprint = sha1(json_encode([
            'stage_key' => $stage_key,
            'pr_stage' => (int) ($pr->current_stage ?? 0),
            'department_id' => (int) ($pr->department_id ?? 0),
            'overall_status' => (string) ($pr->overall_status ?? ''),
        ]));

        return [
            'stage_key' => $stage_key,
            'assignment_fingerprint' => $fingerprint,
            'label' => pr_get_stage_label((int) ($pr->current_stage ?? 0)),
            'is_actionable' => true,
        ];
    }

    protected function get_pr_attention_row($pr_id, $staff_id, array $context)
    {
        return $this->db->where('pr_id', (int) $pr_id)
            ->where('staff_id', (int) $staff_id)
            ->where('stage_key', (string) $context['stage_key'])
            ->where('assignment_fingerprint', (string) $context['assignment_fingerprint'])
            ->get($this->get_pr_attention_table())
            ->row();
    }

    protected function save_pr_attention_row($pr_id, $staff_id, array $context, array $data)
    {
        $table = $this->get_pr_attention_table();
        $payload = array_merge([
            'pr_id' => (int) $pr_id,
            'staff_id' => (int) $staff_id,
            'stage_key' => (string) $context['stage_key'],
            'assignment_fingerprint' => (string) $context['assignment_fingerprint'],
        ], $data);

        $existing = $this->get_pr_attention_row((int) $pr_id, (int) $staff_id, $context);
        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($table, $payload);
            return (int) $existing->id;
        }

        if (!isset($payload['first_seen_at'])) {
            $payload['first_seen_at'] = date('Y-m-d H:i:s');
        }
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    protected function should_mirror_pr_activity_to_global($entry_type, $message)
    {
        $entry_type = trim((string) $entry_type);
        $message = trim((string) $message);
        if ($message === '') {
            return false;
        }

        if (!in_array($entry_type, ['system', 'comment', 'return', 'step_advance'], true)) {
            return false;
        }

        if (stripos($message, 'printable clicked') !== false) {
            return false;
        }

        return true;
    }

    protected function get_pr_reference_label($pr)
    {
        if (!$pr) {
            return 'PR';
        }

        $pr_number = trim((string) ($pr->pr_number ?? ''));
        if ($pr_number !== '') {
            return $pr_number;
        }

        return 'PR #' . (int) ($pr->id ?? 0);
    }

    protected function log_global_pr_activity($pr_id, $message)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return;
        }

        log_activity($this->pr_global_activity_prefix . ' ' . $this->get_pr_reference_label($pr) . ': ' . trim((string) $message));
    }

    protected function pr_notification_exists($staff_id, $link)
    {
        return (int) $this->db
            ->where('touserid', (int) $staff_id)
            ->where('link', (string) $link)
            ->count_all_results(db_prefix() . 'notifications') > 0;
    }

    public function activity_log_contains_message($pr_id, $message)
    {
        return $this->db->where('pr_id', (int) $pr_id)
            ->where('message', (string) $message)
            ->count_all_results(db_prefix() . 'pr_activity_log') > 0;
    }
}
