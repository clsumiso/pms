<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_attention_model
 *
 * Handles PPMP attention/notification state: per-staff read/unread tracking,
 * batch cache priming, actionable staff resolution, and notification sync.
 */
class Ppmp_attention_model extends App_Model
{
    /** @var Procurement_model */
    protected $facade;

    // ─── Per-request runtime caches ──────────────────────────────
    private $runtime_approval_stage_count_cache = []; // key: "ppmp_id:stage_id"
    private $runtime_approval_total_count_cache = []; // key: ppmp_id
    private $runtime_attention_row_cache        = []; // key: "ppmp_id:staff_id:stage_key:fingerprint"

    public function __construct()
    {
        parent::__construct();
    }

    public function set_facade($facade)
    {
        $this->facade = $facade;
    }

    /**
     * Clears the per-request approval count and attention row caches. When $ppmp_id is given,
     * only entries for that PPMP are evicted; otherwise all three caches are reset.
     * @param int|null $ppmp_id
     */
    public function clear_runtime_cache($ppmp_id = null)
    {
        if ($ppmp_id !== null) {
            $pid = (int) $ppmp_id;
            unset($this->runtime_approval_total_count_cache[$pid]);
            foreach (array_keys($this->runtime_approval_stage_count_cache) as $key) {
                if (strpos($key, $pid . ':') === 0) {
                    unset($this->runtime_approval_stage_count_cache[$key]);
                }
            }
            foreach (array_keys($this->runtime_attention_row_cache) as $key) {
                if (strpos($key, $pid . ':') === 0) {
                    unset($this->runtime_attention_row_cache[$key]);
                }
            }
        } else {
            $this->runtime_approval_stage_count_cache = [];
            $this->runtime_approval_total_count_cache = [];
            $this->runtime_attention_row_cache        = [];
        }
    }

    // ─── Attention table helper ───────────────────────────────────

    /** Returns the fully-prefixed attention states table name. */
    protected function get_attention_table()
    {
        return db_prefix() . 'procurement_ppmp_attention_states';
    }

    // ─── Batch priming ────────────────────────────────────────────

    /**
     * Pre-populates the per-request approval count caches for a batch of PPMP IDs in two queries
     * (one per ppmp_id, one per stage), eliminating 2N COUNT queries in list views.
     * @param int[] $ppmp_ids
     */
    public function batch_prime_ppmp_approval_counts(array $ppmp_ids)
    {
        if (empty($ppmp_ids)) {
            return;
        }
        $ppmp_ids = array_values(array_unique(array_map('intval', $ppmp_ids)));
        foreach ($ppmp_ids as $pid) {
            if (!isset($this->runtime_approval_total_count_cache[$pid])) {
                $this->runtime_approval_total_count_cache[$pid] = 0;
            }
        }
        $rows = $this->db->select('ppmp_id, stage_id, COUNT(*) AS cnt', false)
            ->from(db_prefix() . 'procurement_ppmp_approvals')
            ->where_in('ppmp_id', $ppmp_ids)
            ->group_by('ppmp_id, stage_id')
            ->get()->result_object();
        foreach ($rows as $row) {
            $pid = (int) $row->ppmp_id;
            $sid = (int) $row->stage_id;
            $cnt = (int) $row->cnt;
            $this->runtime_approval_stage_count_cache[$pid . ':' . $sid] = $cnt;
            $this->runtime_approval_total_count_cache[$pid] = ($this->runtime_approval_total_count_cache[$pid] ?? 0) + $cnt;
        }
    }

    /**
     * Pre-populates the per-request attention row cache for a batch of PPMP IDs for one staff member,
     * fetching all matching rows in a single query to eliminate N individual lookups in list views.
     * @param int[] $ppmp_ids
     * @param int   $staff_id
     */
    public function batch_prime_ppmp_attention_rows(array $ppmp_ids, $staff_id)
    {
        if (empty($ppmp_ids) || !$this->db->table_exists($this->get_attention_table())) {
            return;
        }
        $ppmp_ids = array_values(array_unique(array_map('intval', $ppmp_ids)));
        $staff_id = (int) $staff_id;
        $rows = $this->db->where('staff_id', $staff_id)
            ->where_in('ppmp_id', $ppmp_ids)
            ->get($this->get_attention_table())
            ->result();
        foreach ($rows as $row) {
            $cache_key = (int) $row->ppmp_id . ':' . $staff_id . ':' . $row->stage_key . ':' . $row->assignment_fingerprint;
            $this->runtime_attention_row_cache[$cache_key] = $row;
        }
    }

    /**
     * Pre-populates the unresolved Non-CSE item count cache for a batch of supplemental PPMP IDs.
     * Delegates to Ppmp_item_review_model (which owns that cache) via the facade.
     * @param int[] $ppmp_ids
     */
    public function batch_prime_ppmp_unresolved_counts(array $ppmp_ids)
    {
        if (empty($ppmp_ids)) {
            return;
        }
        // Delegate to item_review model via facade (it owns the unresolved cache)
        $this->facade->batch_prime_unresolved_counts_internal($ppmp_ids);
    }

    // ─── Attention context ────────────────────────────────────────

    /**
     * Builds the attention context (stage_key + assignment_fingerprint) for a staff member on a PPMP.
     * Returns null when the PPMP is not actionable for that staff member.
     * The fingerprint encodes stage, department, status, and approval iteration so that revisit
     * after a return/re-submission creates a distinct attention row.
     * @param object $ppmp
     * @param int    $staff_id
     * @return array{stage_key: string, assignment_fingerprint: string, label: string, is_actionable: bool}|null
     */
    protected function get_ppmp_attention_context($ppmp, $staff_id)
    {
        $staff_id = (int) $staff_id;
        if (empty($ppmp) || $staff_id <= 0 || !$this->facade->can_act_on_ppmp($ppmp, $staff_id)) {
            return null;
        }

        $ppmp_id  = (int) $ppmp->id;
        $stage_id = (int) ($ppmp->current_stage ?? 0);
        $stage_key = 'stage:' . $stage_id;

        $sc_key = $ppmp_id . ':' . $stage_id;
        if (isset($this->runtime_approval_stage_count_cache[$sc_key])) {
            $stage_iteration = $this->runtime_approval_stage_count_cache[$sc_key];
        } else {
            $stage_iteration = (int) $this->db->where('ppmp_id', $ppmp_id)->where('stage_id', $stage_id)->count_all_results(db_prefix() . 'procurement_ppmp_approvals');
            $this->runtime_approval_stage_count_cache[$sc_key] = $stage_iteration;
        }

        if (isset($this->runtime_approval_total_count_cache[$ppmp_id])) {
            $approval_total = $this->runtime_approval_total_count_cache[$ppmp_id];
        } else {
            $approval_total = (int) $this->db->where('ppmp_id', $ppmp_id)->count_all_results(db_prefix() . 'procurement_ppmp_approvals');
            $this->runtime_approval_total_count_cache[$ppmp_id] = $approval_total;
        }

        $fingerprint = sha1(json_encode([
            'stage_key' => $stage_key,
            'department_id' => (int) ($ppmp->department_id ?? 0),
            'overall_status' => (string) ($ppmp->overall_status ?? ''),
            'stage_iteration' => $stage_iteration,
            'approval_total' => $approval_total,
        ]));

        return [
            'stage_key' => $stage_key,
            'assignment_fingerprint' => $fingerprint,
            'label' => procurement_get_stage_label((int) ($ppmp->current_stage ?? 0)),
            'is_actionable' => true,
        ];
    }

    /**
     * Fetches the attention row for a specific ppmp+staff+stage+fingerprint combination,
     * using the per-request cache to avoid repeated DB hits within one page load.
     * @param int   $ppmp_id
     * @param int   $staff_id
     * @param array $context  Must include stage_key and assignment_fingerprint.
     * @return object|null
     */
    protected function get_ppmp_attention_row($ppmp_id, $staff_id, array $context)
    {
        $cache_key = (int) $ppmp_id . ':' . (int) $staff_id . ':' . (string) $context['stage_key'] . ':' . (string) $context['assignment_fingerprint'];
        if (array_key_exists($cache_key, $this->runtime_attention_row_cache)) {
            return $this->runtime_attention_row_cache[$cache_key];
        }
        $row = $this->db->where('ppmp_id', (int) $ppmp_id)
            ->where('staff_id', (int) $staff_id)
            ->where('stage_key', (string) $context['stage_key'])
            ->where('assignment_fingerprint', (string) $context['assignment_fingerprint'])
            ->get($this->get_attention_table())
            ->row();
        return $this->runtime_attention_row_cache[$cache_key] = $row;
    }

    /**
     * Upserts an attention row for a ppmp+staff+context combination. Creates a new row when none
     * exists (setting first_seen_at); updates the existing row otherwise.
     * @param int   $ppmp_id
     * @param int   $staff_id
     * @param array $context  Must include stage_key and assignment_fingerprint.
     * @param array $data     Column values to write (e.g. read_at, unread_override).
     * @return int  Row ID of the upserted record.
     */
    protected function save_ppmp_attention_row($ppmp_id, $staff_id, array $context, array $data)
    {
        $table = $this->get_attention_table();
        $payload = array_merge([
            'ppmp_id' => (int) $ppmp_id,
            'staff_id' => (int) $staff_id,
            'stage_key' => (string) $context['stage_key'],
            'assignment_fingerprint' => (string) $context['assignment_fingerprint'],
        ], $data);

        $existing = $this->get_ppmp_attention_row((int) $ppmp_id, (int) $staff_id, $context);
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

    // ─── Public attention state API ───────────────────────────────

    /**
     * Returns the full attention state for a staff member on a PPMP: whether it is actionable,
     * unread, and which mark-as-read/unread operations are available.
     * @param object $ppmp
     * @param int    $staff_id
     * @return array{is_actionable: bool, is_unread: bool, can_mark_unread: bool, can_mark_read: bool, stage_label: string, unread_override: bool}
     */
    public function get_ppmp_attention_state($ppmp, $staff_id)
    {
        $context = $this->get_ppmp_attention_context($ppmp, $staff_id);
        if (!$context) {
            return [
                'is_actionable' => false,
                'is_unread' => false,
                'can_mark_unread' => false,
                'can_mark_read' => false,
                'stage_label' => '',
                'unread_override' => false,
            ];
        }

        $row = $this->get_ppmp_attention_row((int) $ppmp->id, (int) $staff_id, $context);
        $is_unread = !$row || !empty($row->unread_override) || empty($row->read_at);

        return [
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
     * Marks the PPMP as read for the given staff member by setting read_at and clearing the
     * unread_override flag. Returns false when the PPMP is not found or not actionable.
     * @param int $ppmp_id
     * @param int $staff_id
     * @return bool
     */
    public function mark_ppmp_attention_read($ppmp_id, $staff_id)
    {
        $ppmp = $this->facade->get_ppmp((int) $ppmp_id);
        if (!$ppmp) {
            return false;
        }

        $context = $this->get_ppmp_attention_context($ppmp, $staff_id);
        if (!$context) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->get_ppmp_attention_row((int) $ppmp_id, (int) $staff_id, $context);
        $payload = [
            'read_at' => $now,
            'unread_override' => 0,
            'last_opened_at' => $now,
        ];
        if (!$row) {
            $payload['first_seen_at'] = $now;
        }

        $this->save_ppmp_attention_row((int) $ppmp_id, (int) $staff_id, $context, $payload);
        return true;
    }

    /**
     * Sets or clears the unread_override flag on the attention row for the given staff member.
     * Returns a success/message array. Returns failure when the PPMP is not found or not actionable.
     * @param int  $ppmp_id
     * @param int  $staff_id
     * @param bool $is_unread  True to mark as unread; false to mark as read.
     * @return array{success: bool, message: string}
     */
    public function set_ppmp_attention_unread($ppmp_id, $staff_id, $is_unread = true)
    {
        $ppmp = $this->facade->get_ppmp((int) $ppmp_id);
        if (!$ppmp) {
            return ['success' => false, 'message' => 'PPMP not found.'];
        }

        $context = $this->get_ppmp_attention_context($ppmp, $staff_id);
        if (!$context) {
            return ['success' => false, 'message' => 'This PPMP is not actionable for you right now.'];
        }

        $now = date('Y-m-d H:i:s');
        $row = $this->get_ppmp_attention_row((int) $ppmp_id, (int) $staff_id, $context);
        $payload = [
            'unread_override' => $is_unread ? 1 : 0,
            'read_at' => $is_unread ? ($row->read_at ?? $now) : $now,
            'last_opened_at' => $now,
        ];
        if (!$row) {
            $payload['first_seen_at'] = $now;
        }

        $this->save_ppmp_attention_row((int) $ppmp_id, (int) $staff_id, $context, $payload);
        log_activity('PPMP #' . (int) $ppmp_id . ' marked as ' . ($is_unread ? 'unread' : 'read') . ' by staff #' . (int) $staff_id . '.');

        return [
            'success' => true,
            'message' => $is_unread ? 'PPMP marked as unread.' : 'PPMP marked as read.',
        ];
    }

    /**
     * Returns the number of pending PPMPs that are currently unread (is_unread = true) for the
     * given staff member, by iterating get_pending_for_staff and checking each attention state.
     * @param int $staff_id
     * @return int
     */
    public function get_ppmp_unread_pending_count($staff_id)
    {
        $count = 0;
        foreach ($this->facade->get_pending_for_staff((int) $staff_id) as $ppmp) {
            $state = $this->get_ppmp_attention_state((object) $ppmp, (int) $staff_id);
            if (!empty($state['is_unread'])) {
                $count++;
            }
        }

        return $count;
    }

    // ─── Notification helpers ─────────────────────────────────────

    /**
     * Returns true when a notification with the exact link already exists for the staff member,
     * preventing duplicate notification rows.
     * @param int    $staff_id
     * @param string $link
     * @return bool
     */
    protected function ppmp_notification_exists($staff_id, $link)
    {
        return (int) $this->db
            ->where('touserid', (int) $staff_id)
            ->where('link', (string) $link)
            ->count_all_results(db_prefix() . 'notifications') > 0;
    }

    /**
     * Returns the list of staff IDs who can currently act on the PPMP at its current stage.
     * Handles special VP routing based on the department's vp_area field.
     * Returns the owner's ID for draft/signed stages; [] for completed PPMPs.
     * @param object|null $ppmp
     * @return int[]
     */
    protected function get_ppmp_actionable_staff_ids($ppmp)
    {
        if (!$ppmp) {
            return [];
        }

        $stage = (int) ($ppmp->current_stage ?? 0);
        if (in_array($stage, [PPMP_STAGE_COMPLETED], true)) {
            return [];
        }

        if (!procurement_ppmp_stage_enabled($stage)) {
            return [];
        }

        if (in_array($stage, [PPMP_STAGE_DRAFT, PPMP_STAGE_ENDUSER_SIGNED], true)) {
            $owner_id = (int) ($ppmp->staff_id ?? 0);
            return $owner_id > 0 ? [$owner_id] : [];
        }

        $required_roles = [
            PPMP_STAGE_DEPT_HEAD => ['dept_head'],
            PPMP_STAGE_BAC_SECRETARIAT => ['bac_secretariat'],
            PPMP_STAGE_FUND_VERIFICATION => ['fund_verification'],
            PPMP_STAGE_FMS => ['fms'],
            PPMP_STAGE_BAC_FINAL => ['bac_secretariat'],
            PPMP_STAGE_PRESIDENT => ['president'],
        ];

        if ($stage === PPMP_STAGE_VP_RECOMMENDING) {
            $dept = $this->db->where('id', (int) ($ppmp->department_id ?? 0))
                ->get(db_prefix() . 'procurement_departments')
                ->row();
            $vp_role_map = [
                'Administration' => 'vp_admin',
                'Academic Affairs' => 'vp_academic',
                'Business Affairs' => 'vp_business',
                'Research and Extension' => 'vp_research',
            ];
            $role = $dept && isset($vp_role_map[$dept->vp_area]) ? $vp_role_map[$dept->vp_area] : '';
            $required_roles[$stage] = $role !== '' ? [$role] : [];
        }

        $roles = $required_roles[$stage] ?? [];
        if (empty($roles)) {
            return [];
        }

        $staff_ids = [];
        foreach ((array) $this->facade->get_roles(['is_active' => 1]) as $role_row) {
            if (!in_array((string) ($role_row['role_type'] ?? ''), $roles, true)) {
                continue;
            }

            $staff_id = (int) ($role_row['staff_id'] ?? 0);
            if ($staff_id <= 0 || !$this->facade->staff_has_capability($staff_id, 'approve', [(string) ($role_row['role_type'] ?? '')])) {
                continue;
            }

            $staff_ids[] = $staff_id;
        }

        return array_values(array_unique(array_map('intval', $staff_ids)));
    }

    /**
     * Sends stage attention notifications to all actionable staff for the PPMP's current stage,
     * skipping duplicate notifications and the actor who triggered the transition.
     * notification_type 'returned' uses a different description key than 'assigned'.
     * @param int    $ppmp_id
     * @param string $notification_type  'assigned' (default) or 'returned'.
     * @param int    $actor_user_id      Excluded from notifications.
     */
    public function sync_ppmp_stage_attention_notifications($ppmp_id, $notification_type = 'assigned', $actor_user_id = 0)
    {
        $ppmp = $this->facade->get_ppmp((int) $ppmp_id);
        if (!$ppmp) {
            return;
        }

        $description_key = $notification_type === 'returned'
            ? 'procurement_notification_returned_attention'
            : 'procurement_notification_stage_attention';
        $reference = $this->facade->get_ppmp_reference_label($ppmp);
        $stage_label = procurement_get_stage_label((int) ($ppmp->current_stage ?? 0));
        $notified_users = [];

        foreach ($this->get_ppmp_actionable_staff_ids($ppmp) as $staff_id) {
            if ($staff_id <= 0 || ($actor_user_id > 0 && $staff_id === (int) $actor_user_id)) {
                continue;
            }

            $context = $this->get_ppmp_attention_context($ppmp, (int) $staff_id);
            if (!$context) {
                continue;
            }

            $link = 'procurement/ppmp/view/' . (int) $ppmp_id
                . '?attention_stage=' . rawurlencode((string) $context['stage_key'])
                . '&attention_key=' . rawurlencode(substr((string) $context['assignment_fingerprint'], 0, 16));

            if ($this->ppmp_notification_exists((int) $staff_id, $link)) {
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
     * Returns the most recent procurement stage attention notifications for a PPMP, with the
     * target staff name, human-readable message, stage label, and is_unread flag attached.
     * @param int $ppmp_id
     * @param int $limit  Defaults to 10.
     * @return array
     */
    public function get_ppmp_attention_notification_log($ppmp_id, $limit = 10)
    {
        $rows = $this->db->select('n.*, CONCAT(s.firstname, " ", s.lastname) AS target_name', false)
            ->from(db_prefix() . 'notifications n')
            ->join(db_prefix() . 'staff s', 's.staffid = n.touserid', 'left')
            ->group_start()
                ->where('n.description', 'procurement_notification_stage_attention')
                ->or_where('n.description', 'procurement_notification_returned_attention')
            ->group_end()
            ->like('n.link', 'procurement/ppmp/view/' . (int) $ppmp_id, 'after')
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
}
