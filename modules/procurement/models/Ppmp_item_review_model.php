<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_item_review_model
 *
 * Handles BAC item review workflow for Non-CSE (supplemental) PPMP items:
 * review row management, review logs, unresolved summary sync, Non-CSE catalog
 * search, and bulk BAC action processing.
 */
class Ppmp_item_review_model extends App_Model
{
    /** @var Procurement_model */
    protected $facade;

    /** @var array Per-request cache: ppmp_id → unresolved summary */
    private $runtime_unresolved_summary_cache = [];

    public function __construct()
    {
        parent::__construct();
    }

    public function set_facade($facade)
    {
        $this->facade = $facade;
    }

    /**
     * Clears the per-request unresolved summary cache. When $ppmp_id is given, only that
     * entry is evicted; otherwise the entire cache is reset.
     * @param int|null $ppmp_id
     */
    public function clear_runtime_cache($ppmp_id = null)
    {
        if ($ppmp_id !== null) {
            unset($this->runtime_unresolved_summary_cache[(int) $ppmp_id]);
        } else {
            $this->runtime_unresolved_summary_cache = [];
        }
    }

    // ─── Table name helpers ──────────────────────────────────────

    /** Returns the fully-prefixed table name for PPMP item reviews. */
    protected function get_reviews_table()
    {
        return db_prefix() . 'procurement_ppmp_item_reviews';
    }

    /** Returns the fully-prefixed table name for PPMP item review audit logs. */
    protected function get_review_logs_table()
    {
        return db_prefix() . 'procurement_ppmp_item_review_logs';
    }

    // ─── Review row management ───────────────────────────────────

    /**
     * Extracts and normalises the canonical item fields used in review payloads (stored as JSON).
     * @param array $item  Row from procurement_ppmp_items.
     * @return array{product_name: string, product_variant: string, product_description: string, quantity: int, unit: string, unit_price: float, total_price: float, remarks: string, source_link: string, catalog_reference: string}
     */
    public function normalize_item_review_payload(array $item)
    {
        return [
            'product_name' => trim((string) ($item['product_name'] ?? '')),
            'product_variant' => trim((string) ($item['product_variant'] ?? '')),
            'product_description' => trim((string) ($item['product_description'] ?? '')),
            'quantity' => (int) ($item['quantity'] ?? 0),
            'unit' => trim((string) ($item['unit'] ?? '')),
            'unit_price' => (float) ($item['unit_price'] ?? 0),
            'total_price' => (float) ($item['total_price'] ?? 0),
            'remarks' => trim((string) ($item['remarks'] ?? '')),
            'source_link' => trim((string) ($item['source_link'] ?? '')),
            'catalog_reference' => trim((string) ($item['catalog_reference'] ?? '')),
        ];
    }

    /**
     * Creates the review row for a PPMP item if it does not yet exist, or patches missing payload
     * columns on existing rows. Returns the review row array or null when the item is not found.
     * @param int $ppmp_item_id
     * @return array|null
     */
    public function ensure_ppmp_item_review_row($ppmp_item_id)
    {
        $ppmp_item_id = (int) $ppmp_item_id;
        $item = $this->db->where('id', $ppmp_item_id)->get(db_prefix() . 'procurement_ppmp_items')->row_array();
        if (!$item) {
            return null;
        }

        $table = $this->get_reviews_table();
        $row = $this->db->where('ppmp_item_id', $ppmp_item_id)->get($table)->row_array();
        $original_payload = json_encode($this->normalize_item_review_payload($item));
        $reviewed_payload = json_encode($this->normalize_item_review_payload($item));

        if ($row) {
            if (empty($row['original_payload'])) {
                $this->db->where('id', (int) $row['id'])->update($table, ['original_payload' => $original_payload]);
                $row['original_payload'] = $original_payload;
            }
            if (empty($row['reviewed_payload'])) {
                $this->db->where('id', (int) $row['id'])->update($table, ['reviewed_payload' => $reviewed_payload]);
                $row['reviewed_payload'] = $reviewed_payload;
            }
            return $this->db->where('id', (int) $row['id'])->get($table)->row_array();
        }

        $insert = [
            'ppmp_id' => (int) $item['ppmp_id'],
            'ppmp_item_id' => (int) $ppmp_item_id,
            'original_payload' => $original_payload,
            'reviewed_payload' => $reviewed_payload,
            'resolution_type' => 'pending_review',
            'review_status' => 'pending',
        ];
        $this->db->insert($table, $insert);
        $this->sync_ppmp_unresolved_item_summary((int) $item['ppmp_id']);

        return $this->db->where('id', (int) $this->db->insert_id())->get($table)->row_array();
    }

    /**
     * Appends an audit entry to the item review logs table and writes to the CI activity log.
     * @param int    $ppmp_id
     * @param int    $ppmp_item_id
     * @param int    $staff_id
     * @param string $action_key  Short machine-readable event key (e.g. 'draft_item_created').
     * @param string $message
     * @param array  $context     Optional additional data stored as JSON.
     */
    public function add_ppmp_item_review_log($ppmp_id, $ppmp_item_id, $staff_id, $action_key, $message, array $context = [])
    {
        $this->db->insert($this->get_review_logs_table(), [
            'ppmp_id' => (int) $ppmp_id,
            'ppmp_item_id' => (int) $ppmp_item_id,
            'staff_id' => (int) $staff_id,
            'action_key' => (string) $action_key,
            'message' => (string) $message,
            'context_payload' => !empty($context) ? json_encode($context) : null,
        ]);

        log_activity('PPMP item review [' . (int) $ppmp_item_id . ']: ' . $message);
    }

    /**
     * Sends a Perfex notification to the PPMP requestor about an item review action, unless the
     * actor and the requestor are the same person or the requestor ID is missing.
     * @param object|null $ppmp
     * @param int         $ppmp_item_id
     * @param string      $message
     * @param int         $actor_user_id
     */
    protected function notify_ppmp_requestor_about_item_review($ppmp, $ppmp_item_id, $message, $actor_user_id = 0)
    {
        if (!$ppmp) {
            return;
        }

        $requestor_id = (int) ($ppmp->staff_id ?? 0);
        if ($requestor_id <= 0 || $requestor_id === (int) $actor_user_id) {
            return;
        }

        $link = 'procurement/ppmp/view/' . (int) $ppmp->id . '?item_review=' . (int) $ppmp_item_id . '&t=' . time();
        add_notification([
            'description' => 'procurement_notification_stage_attention',
            'touserid' => $requestor_id,
            'fromcompany' => 0,
            'fromuserid' => (int) $actor_user_id,
            'link' => $link,
            'additional_data' => serialize([
                $this->facade->get_ppmp_reference_label($ppmp),
                $message,
            ]),
        ]);
        if (function_exists('pusher_trigger_notification')) {
            pusher_trigger_notification([$requestor_id]);
        }
    }

    // ─── Review getters ──────────────────────────────────────────

    /**
     * Returns the review row for a PPMP item with decoded JSON payloads attached as
     * 'original_payload_data' and 'reviewed_payload_data'. Creates the row if it does not exist.
     * @param int $ppmp_item_id
     * @return array|null  Null when the item does not exist.
     */
    public function get_ppmp_item_review($ppmp_item_id)
    {
        $row = $this->ensure_ppmp_item_review_row((int) $ppmp_item_id);
        if (!$row) {
            return null;
        }

        $row['original_payload_data'] = !empty($row['original_payload']) ? json_decode($row['original_payload'], true) : [];
        $row['reviewed_payload_data'] = !empty($row['reviewed_payload']) ? json_decode($row['reviewed_payload'], true) : [];

        return $row;
    }

    /**
     * Returns all audit log entries for a given PPMP item, joined with the actor's full name,
     * ordered newest first.
     * @param int $ppmp_item_id
     * @return array
     */
    public function get_ppmp_item_review_logs($ppmp_item_id)
    {
        $ppmp_item_id = (int) $ppmp_item_id;
        if ($ppmp_item_id <= 0) {
            return [];
        }

        return $this->db->select('l.*, CONCAT(s.firstname, " ", s.lastname) AS staff_name', false)
            ->from($this->get_review_logs_table() . ' l')
            ->join(db_prefix() . 'staff s', 's.staffid = l.staff_id', 'left')
            ->where('l.ppmp_item_id', $ppmp_item_id)
            ->order_by('l.created_at', 'DESC')
            ->get()
            ->result_array();
    }

    // ─── Unresolved summary ──────────────────────────────────────

    /**
     * Batch-primes the per-request unresolved summary cache for a set of PPMP IDs in a single query.
     * Called via the facade from Ppmp_attention_model during list pre-loading to avoid N+1 lookups.
     * @param int[] $ppmp_ids
     */
    public function batch_prime_unresolved_counts_internal(array $ppmp_ids)
    {
        if (empty($ppmp_ids)) {
            return;
        }
        $ppmp_ids = array_values(array_unique(array_map('intval', $ppmp_ids)));
        foreach ($ppmp_ids as $pid) {
            $this->runtime_unresolved_summary_cache[$pid] = ['count' => 0, 'has_unresolved_items' => false];
        }
        $rows = $this->db->select('ppmp_id, COUNT(*) AS cnt', false)
            ->from(db_prefix() . 'procurement_ppmp_items')
            ->where_in('ppmp_id', $ppmp_ids)
            ->group_start()
                ->where('review_status !=', 'resolved')
                ->or_where('review_resolution_type', 'pending_review')
            ->group_end()
            ->group_by('ppmp_id')
            ->get()->result_object();
        foreach ($rows as $row) {
            $pid = (int) $row->ppmp_id;
            $cnt = (int) $row->cnt;
            $this->runtime_unresolved_summary_cache[$pid] = ['count' => $cnt, 'has_unresolved_items' => $cnt > 0];
        }
    }

    /**
     * Returns the unresolved Non-CSE item count and has_unresolved_items flag for a PPMP,
     * using the per-request cache when available.
     * @param int $ppmp_id
     * @return array{count: int, has_unresolved_items: bool}
     */
    public function get_ppmp_unresolved_review_summary($ppmp_id)
    {
        $ppmp_id = (int) $ppmp_id;
        if (isset($this->runtime_unresolved_summary_cache[$ppmp_id])) {
            return $this->runtime_unresolved_summary_cache[$ppmp_id];
        }
        $count = (int) $this->db->from(db_prefix() . 'procurement_ppmp_items')
            ->where('ppmp_id', $ppmp_id)
            ->group_start()
                ->where('review_status !=', 'resolved')
                ->or_where('review_resolution_type', 'pending_review')
            ->group_end()
            ->count_all_results();

        return $this->runtime_unresolved_summary_cache[$ppmp_id] = [
            'count' => $count,
            'has_unresolved_items' => $count > 0,
        ];
    }

    /**
     * Recounts unresolved Non-CSE items for a PPMP, writes has_unresolved_non_cse_items and
     * unresolved_non_cse_count to the PPMP row, and evicts the per-request cache entry.
     * @param int $ppmp_id
     */
    public function sync_ppmp_unresolved_item_summary($ppmp_id)
    {
        $ppmp_id = (int) $ppmp_id;
        if ($ppmp_id <= 0) {
            return;
        }

        $count = (int) $this->db->from(db_prefix() . 'procurement_ppmp_items')
            ->where('ppmp_id', $ppmp_id)
            ->group_start()
                ->where('review_status !=', 'resolved')
                ->or_where('review_resolution_type', 'pending_review')
            ->group_end()
            ->count_all_results();

        $this->db->where('id', $ppmp_id)->update(db_prefix() . 'procurement_ppmp', [
            'has_unresolved_non_cse_items' => $count > 0 ? 1 : 0,
            'unresolved_non_cse_count' => $count,
        ]);

        // Invalidate cache
        unset($this->runtime_unresolved_summary_cache[$ppmp_id]);
    }

    /**
     * Returns whether a Purchase Request may be created for the given PPMP by the given staff member.
     * Checks requestor ownership, PPMP approval status, and (for supplemental PPMPs) that no
     * Non-CSE items remain unresolved.
     * @param object|null $ppmp
     * @param int         $staff_id
     * @return array{allowed: bool, message: string, has_unresolved_items: bool}
     */
    public function get_ppmp_pr_gate_state($ppmp, $staff_id)
    {
        if (!$ppmp) {
            return [
                'allowed' => false,
                'message' => 'PPMP not found.',
                'has_unresolved_items' => false,
            ];
        }

        $staff_id = (int) $staff_id;
        $is_requestor = is_admin() || (int) ($ppmp->staff_id ?? 0) === $staff_id;
        if (!$is_requestor) {
            return [
                'allowed' => false,
                'message' => 'Only the original PPMP requestor can create this Purchase Request.',
                'has_unresolved_items' => false,
            ];
        }

        if ((int) ($ppmp->current_stage ?? 0) !== (int) PPMP_STAGE_COMPLETED || (string) ($ppmp->overall_status ?? '') !== PPMP_STATUS_APPROVED) {
            return [
                'allowed' => false,
                'message' => 'PPMP must be fully approved before a Purchase Request can be created.',
                'has_unresolved_items' => false,
            ];
        }

        if (!$this->facade->has_ppmp_remaining_items((int) ($ppmp->id ?? 0))) {
            return [
                'allowed' => false,
                'message' => 'Purchase Request creation is unavailable because all PPMP item quantities have already been fully allocated.',
                'has_unresolved_items' => false,
                'has_existing_pr' => false,
                'is_fully_consumed' => true,
                'unresolved_count' => 0,
            ];
        }

        if ($this->facade->normalize_ppmp_type($ppmp->ppmp_type ?? '') === PPMP_TYPE_SUPPLEMENTAL) {
            $summary = $this->get_ppmp_unresolved_review_summary((int) $ppmp->id);
            if (!empty($summary['has_unresolved_items'])) {
                return [
                    'allowed' => false,
                    'message' => 'Purchase Request creation is blocked until BAC accepts or maps all Non-CSE items for this PPMP.',
                    'has_unresolved_items' => true,
                    'has_existing_pr' => false,
                    'is_fully_consumed' => false,
                    'unresolved_count' => (int) ($summary['count'] ?? 0),
                ];
            }
        }

        return [
            'allowed' => true,
            'message' => '',
            'has_unresolved_items' => false,
            'has_existing_pr' => false,
            'is_fully_consumed' => false,
            'unresolved_count' => 0,
        ];
    }

    // ─── Non-CSE catalog search ──────────────────────────────────

    /**
     * Searches for supplemental item suggestions from the Non-CSE catalog, prior PPMP item history,
     * and the Perfex items table (fallback). Returns deduplicated results up to $limit.
     * @param string $term   Search keyword; empty string returns Perfex catalog fallback only.
     * @param int    $limit  Maximum results to return (capped at 20).
     * @return array
     */
    public function search_supplemental_item_catalog($term = '', $limit = 8)
    {
        $term = trim((string) $term);
        $limit = max(1, min(20, (int) $limit));
        $results = [];

        $non_cse_table = db_prefix() . 'item_catalog_non_cse_items';

        if ($term !== '') {
            if ($this->db->table_exists($non_cse_table)) {
                $catalog_rows = $this->db->select('id, product_name, product_variant, product_description, unit, unit_price, source_link, catalog_reference', false)
                    ->from($non_cse_table)
                    ->where('is_active', 1)
                    ->group_start()
                    ->like('product_name', $term)
                    ->or_like('product_variant', $term)
                    ->group_end()
                    ->order_by('product_name', 'ASC')
                    ->limit($limit)
                    ->get()
                    ->result_array();

                foreach ($catalog_rows as $row) {
                    $name = trim((string) ($row['product_name'] ?? ''));
                    if ($name === '') {
                        continue;
                    }
                    $key = strtolower($name . '|' . trim((string) ($row['product_variant'] ?? '')));
                    if (isset($results[$key])) {
                        continue;
                    }
                    $results[$key] = [
                        'product_name' => $name,
                        'product_variant' => trim((string) ($row['product_variant'] ?? '')),
                        'product_description' => trim((string) ($row['product_description'] ?? '')),
                        'unit' => trim((string) ($row['unit'] ?? '')),
                        'unit_price' => (float) ($row['unit_price'] ?? 0),
                        'source_link' => trim((string) ($row['source_link'] ?? '')),
                        'catalog_reference' => 'non_cse:' . (int) ($row['id'] ?? 0),
                        'source' => 'Non-CSE catalog',
                    ];
                }
            }

            $history = $this->db->select('product_name, product_variant, product_description, unit, unit_price, source_link, catalog_reference', false)
                ->from(db_prefix() . 'procurement_ppmp_items')
                ->like('product_name', $term)
                ->order_by('product_name', 'ASC')
                ->limit($limit)
                ->get()
                ->result_array();

            foreach ($history as $row) {
                $name = trim((string) ($row['product_name'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = strtolower($name . '|' . trim((string) ($row['product_variant'] ?? '')));
                if (isset($results[$key])) {
                    continue;
                }
                $results[$key] = [
                    'product_name' => $name,
                    'product_variant' => trim((string) ($row['product_variant'] ?? '')),
                    'product_description' => trim((string) ($row['product_description'] ?? '')),
                    'unit' => trim((string) ($row['unit'] ?? '')),
                    'unit_price' => (float) ($row['unit_price'] ?? 0),
                    'source_link' => trim((string) ($row['source_link'] ?? '')),
                    'catalog_reference' => trim((string) ($row['catalog_reference'] ?? 'history')),
                    'source' => 'Supplemental history',
                ];
            }
        }

        if (count($results) < $limit) {
            $this->db->select('description, long_description, unit, rate', false)
                ->from(db_prefix() . 'items');
            if ($term !== '') {
                $this->db->group_start()
                    ->like('description', $term)
                    ->or_like('long_description', $term)
                    ->group_end();
            }
            $fallback = $this->db->order_by('description', 'ASC')
                ->limit($limit)
                ->get()
                ->result_array();

            foreach ($fallback as $row) {
                $name = trim((string) ($row['description'] ?? ''));
                if ($name === '') {
                    continue;
                }
                $key = strtolower($name . '|');
                if (isset($results[$key])) {
                    continue;
                }
                $results[$key] = [
                    'product_name' => $name,
                    'product_variant' => '',
                    'product_description' => trim((string) ($row['long_description'] ?? '')),
                    'unit' => trim((string) ($row['unit'] ?? '')),
                    'unit_price' => (float) ($row['rate'] ?? 0),
                    'source_link' => '',
                    'catalog_reference' => 'items_catalog',
                    'source' => 'Catalog fallback',
                ];
                if (count($results) >= $limit) {
                    break;
                }
            }
        }

        return array_values($results);
    }

    // ─── BAC save/process review ─────────────────────────────────

    /**
     * Saves a BAC review for a single Non-CSE item. Validates payload, resolves resolution type
     * (pending_review / mapped_to_catalog / accepted_as_new_catalog_item), updates both the item
     * row and its review row, recalculates the PPMP total, syncs the unresolved summary, appends
     * audit logs, and notifies the requestor.
     * @param int   $item_id
     * @param array $data     May include product_name, unit_price, resolution_type, matched_catalog_item_id, review_notes, action_context.
     * @param int   $staff_id
     * @return array{success: bool, message: string}
     */
    public function save_bac_item_review($item_id, array $data, $staff_id)
    {
        $item_id = (int) $item_id;
        $staff_id = (int) $staff_id;
        $item = $this->db->where('id', $item_id)->get(db_prefix() . 'procurement_ppmp_items')->row_array();
        if (!$item) {
            return ['success' => false, 'message' => 'PPMP item not found.'];
        }

        $payload = [
            'product_name' => trim((string) ($data['product_name'] ?? $item['product_name'] ?? '')),
            'product_variant' => trim((string) ($data['product_variant'] ?? $item['product_variant'] ?? '')),
            'product_description' => trim((string) ($data['product_description'] ?? $item['product_description'] ?? '')),
            'quantity' => isset($data['quantity']) ? (int) $data['quantity'] : (int) ($item['quantity'] ?? 0),
            'unit' => trim((string) ($data['unit'] ?? $item['unit'] ?? '')),
            'unit_price' => isset($data['unit_price']) && $data['unit_price'] !== '' ? (float) $data['unit_price'] : (float) ($item['unit_price'] ?? 0),
            'remarks' => trim((string) ($data['remarks'] ?? $item['remarks'] ?? '')),
            'source_link' => trim((string) ($data['source_link'] ?? $item['source_link'] ?? '')),
            'catalog_reference' => trim((string) ($data['catalog_reference'] ?? $item['catalog_reference'] ?? '')),
        ];
        $payload['total_price'] = round((float) $payload['quantity'] * (float) $payload['unit_price'], 2);

        if ($payload['product_name'] === '' || $payload['product_variant'] === '' || $payload['quantity'] <= 0 || $payload['unit'] === '') {
            return ['success' => false, 'message' => 'Please complete the reviewed Non-CSE item details before saving.'];
        }
        if ($payload['source_link'] !== '' && !filter_var($payload['source_link'], FILTER_VALIDATE_URL)) {
            return ['success' => false, 'message' => 'Please provide a valid reviewed source link.'];
        }

        $resolution_type = trim((string) ($data['resolution_type'] ?? 'pending_review'));
        if (!in_array($resolution_type, ['pending_review', 'mapped_to_catalog', 'accepted_as_new_catalog_item'], true)) {
            $resolution_type = 'pending_review';
        }

        $matched_catalog_item_id = isset($data['matched_catalog_item_id']) ? (int) $data['matched_catalog_item_id'] : (int) ($item['review_catalog_item_id'] ?? 0);
        if ($resolution_type === 'mapped_to_catalog' && $matched_catalog_item_id <= 0) {
            return ['success' => false, 'message' => 'Select a valid Non-CSE catalog item before saving the mapping.'];
        }

        if ($resolution_type === 'accepted_as_new_catalog_item') {
            if (!$this->db->table_exists(db_prefix() . 'item_catalog_non_cse_items')) {
                return ['success' => false, 'message' => 'The Non-CSE catalog table is not available.'];
            }
            if ($matched_catalog_item_id > 0) {
                $existing_catalog_row = $this->db->where('id', $matched_catalog_item_id)->get(db_prefix() . 'item_catalog_non_cse_items')->row_array();
                if (!$existing_catalog_row) {
                    $matched_catalog_item_id = 0;
                }
            }
            if ($matched_catalog_item_id <= 0) {
                $catalog_insert = [
                    'product_name' => $payload['product_name'],
                    'product_variant' => $payload['product_variant'],
                    'product_description' => $payload['product_description'],
                    'unit' => $payload['unit'],
                    'unit_price' => $payload['unit_price'],
                    'remarks' => $payload['remarks'],
                    'source_link' => $payload['source_link'],
                    'catalog_reference' => trim((string) ($payload['catalog_reference'] ?: ('ppmp-item-' . $item_id))),
                    'is_active' => 1,
                ];
                $this->db->insert(db_prefix() . 'item_catalog_non_cse_items', $catalog_insert);
                $matched_catalog_item_id = (int) $this->db->insert_id();
                if ($matched_catalog_item_id <= 0) {
                    return ['success' => false, 'message' => 'Unable to add the reviewed item to the Non-CSE catalog.'];
                }
            }
            $payload['catalog_reference'] = 'non_cse:' . $matched_catalog_item_id;
        } elseif ($resolution_type === 'mapped_to_catalog') {
            if (!$this->db->table_exists(db_prefix() . 'item_catalog_non_cse_items')) {
                return ['success' => false, 'message' => 'The Non-CSE catalog table is not available.'];
            }
            $catalog_row = $this->db->where('id', $matched_catalog_item_id)->get(db_prefix() . 'item_catalog_non_cse_items')->row_array();
            if (!$catalog_row) {
                return ['success' => false, 'message' => 'The selected Non-CSE catalog item could not be found.'];
            }
            $payload['catalog_reference'] = 'non_cse:' . $matched_catalog_item_id;
        }

        $review_status = $resolution_type === 'pending_review' ? 'pending' : 'resolved';
        $review_notes = trim((string) ($data['review_notes'] ?? ''));
        $action_context = trim((string) ($data['action_context'] ?? ''));
        $now = date('Y-m-d H:i:s');

        $this->db->where('id', $item_id)->update(db_prefix() . 'procurement_ppmp_items', [
            'product_name' => $payload['product_name'],
            'product_variant' => $payload['product_variant'],
            'product_description' => $payload['product_description'],
            'quantity' => $payload['quantity'],
            'unit' => $payload['unit'],
            'unit_price' => $payload['unit_price'],
            'total_price' => $payload['total_price'],
            'remarks' => $payload['remarks'],
            'source_link' => $payload['source_link'],
            'catalog_reference' => $payload['catalog_reference'],
            'review_resolution_type' => $resolution_type,
            'review_status' => $review_status,
            'review_catalog_item_id' => $matched_catalog_item_id > 0 ? $matched_catalog_item_id : null,
            'reviewed_by' => $staff_id,
            'reviewed_at' => $review_status === 'resolved' ? $now : null,
            'review_notes' => $review_notes !== '' ? $review_notes : null,
        ]);

        $this->ensure_ppmp_item_review_row($item_id);
        $this->db->where('ppmp_item_id', $item_id)->update($this->get_reviews_table(), [
            'reviewed_payload' => json_encode($payload),
            'resolution_type' => $resolution_type,
            'matched_catalog_item_id' => $matched_catalog_item_id > 0 ? $matched_catalog_item_id : null,
            'review_status' => $review_status,
            'review_notes' => $review_notes !== '' ? $review_notes : null,
            'reviewed_by' => $staff_id,
            'reviewed_at' => $review_status === 'resolved' ? $now : null,
        ]);

        $this->facade->recalculate_total((int) $item['ppmp_id']);
        $this->sync_ppmp_unresolved_item_summary((int) $item['ppmp_id']);

        $action_key = $resolution_type === 'mapped_to_catalog'
            ? 'mapped_to_catalog'
            : ($resolution_type === 'accepted_as_new_catalog_item' ? 'accepted_as_new_catalog_item' : 'review_saved_pending');
        $message = $resolution_type === 'mapped_to_catalog'
            ? 'BAC mapped the Non-CSE item to the catalog.'
            : ($resolution_type === 'accepted_as_new_catalog_item'
                ? 'BAC accepted the Non-CSE item and saved it to the catalog.'
                : 'BAC updated the Non-CSE item review but left it pending.');

        if ($action_context === 'quick_accept') {
            $action_key = 'quick_accepted_from_list';
            $message = 'BAC quickly accepted the Non-CSE item from the PPMP item list.';
        } elseif ($action_context === 'quick_for_review') {
            $action_key = 'returned_to_review_from_list';
            $message = 'BAC moved the Non-CSE item back to For Review from the PPMP item list.';
        }

        $this->add_ppmp_item_review_log((int) $item['ppmp_id'], $item_id, $staff_id, $action_key, $message, [
            'resolution_type' => $resolution_type,
            'matched_catalog_item_id' => $matched_catalog_item_id,
            'review_notes' => $review_notes,
            'action_context' => $action_context,
        ]);
        if ($review_status === 'resolved') {
            $this->add_ppmp_item_review_log((int) $item['ppmp_id'], $item_id, $staff_id, 'review_finalized', 'BAC finalized the Non-CSE item review.', [
                'resolution_type' => $resolution_type,
                'matched_catalog_item_id' => $matched_catalog_item_id,
                'review_notes' => $review_notes,
                'action_context' => $action_context,
            ]);
        }

        $ppmp = $this->facade->get_ppmp((int) $item['ppmp_id']);
        $this->notify_ppmp_requestor_about_item_review($ppmp, $item_id, $message, $staff_id);

        return [
            'success' => true,
            'message' => $message,
        ];
    }

    /**
     * Applies a bulk BAC action ('accept' or 'for_review') to a set of Non-CSE items in one PPMP.
     * Delegates each item to save_bac_item_review; returns early with the first failure message.
     * @param int      $ppmp_id
     * @param int[]    $item_ids
     * @param string   $action   'accept' or 'for_review'.
     * @param int      $staff_id
     * @return array{success: bool, message: string}
     */
    public function process_bac_item_review_action($ppmp_id, array $item_ids, $action, $staff_id)
    {
        $ppmp_id = (int) $ppmp_id;
        $staff_id = (int) $staff_id;
        $action = trim((string) $action);
        $item_ids = array_values(array_unique(array_filter(array_map('intval', $item_ids))));

        if ($ppmp_id <= 0 || empty($item_ids)) {
            return ['success' => false, 'message' => 'Select at least one PPMP item first.'];
        }

        if (!in_array($action, ['accept', 'for_review'], true)) {
            return ['success' => false, 'message' => 'Unsupported BAC item action.'];
        }

        $items = $this->db->where('ppmp_id', $ppmp_id)
            ->where_in('id', $item_ids)
            ->get(db_prefix() . 'procurement_ppmp_items')
            ->result_array();

        if (count($items) !== count($item_ids)) {
            return ['success' => false, 'message' => 'One or more selected PPMP items could not be found.'];
        }

        $processed = 0;
        foreach ($items as $item) {
            $payload = [
                'resolution_type' => $action === 'accept' ? 'accepted_as_new_catalog_item' : 'pending_review',
                'review_notes' => $action === 'accept'
                    ? 'BAC quickly accepted the item from the PPMP item list.'
                    : 'BAC moved the item back to For Review from the PPMP item list.',
                'action_context' => $action === 'accept' ? 'quick_accept' : 'quick_for_review',
            ];
            if (!empty($item['review_catalog_item_id'])) {
                $payload['matched_catalog_item_id'] = (int) $item['review_catalog_item_id'];
            }

            $result = $this->save_bac_item_review((int) ($item['id'] ?? 0), $payload, $staff_id);
            if (empty($result['success'])) {
                return $result;
            }
            $processed++;
        }

        return [
            'success' => true,
            'message' => $action === 'accept'
                ? $processed . ' PPMP item' . ($processed === 1 ? ' was' : 's were') . ' accepted successfully.'
                : $processed . ' PPMP item' . ($processed === 1 ? ' was' : 's were') . ' moved back to For Review.',
        ];
    }
}
