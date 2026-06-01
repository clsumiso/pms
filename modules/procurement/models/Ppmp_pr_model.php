<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ppmp_pr_model
 *
 * Handles Purchase Request creation linked to an approved PPMP, and PR link queries.
 */
class Ppmp_pr_model extends App_Model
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

    // ─── Purchase Requests ────────────────────────────────────────

    /**
     * Creates a draft purchase-request record linked to the given PPMP after confirming the PR gate
     * is open. Returns the new record ID on success, false when the gate check fails.
     * @param array $data  Must include ppmp_id and staff_id.
     * @return int|false
     */
    public function create_purchase_request($data)
    {
        $ppmp = $this->facade->get_ppmp($data['ppmp_id']);
        $gate = $this->facade->get_ppmp_pr_gate_state($ppmp, (int) ($data['staff_id'] ?? 0));
        if (empty($gate['allowed'])) {
            return false;
        }

        $this->db->insert(db_prefix() . 'procurement_purchase_requests', [
            'ppmp_id'  => $data['ppmp_id'],
            'staff_id' => $data['staff_id'],
            'purpose'  => isset($data['purpose']) ? $data['purpose'] : '',
            'status'   => 'draft',
        ]);

        return $this->db->insert_id();
    }

    /**
     * Returns the most-recent purchase request row linked to the given PPMP from procurement_purchase_requests.
     * @param int $ppmp_id
     * @return object|null
     */
    public function get_ppmp_purchase_request($ppmp_id)
    {
        $this->db->where('ppmp_id', $ppmp_id);
        $this->db->order_by('id', 'DESC');
        return $this->db->get(db_prefix() . 'procurement_purchase_requests')->row();
    }

    /**
     * Returns all purchase request rows from pr_requests linked to the given PPMP, newest first.
     * @param int $ppmp_id
     * @return array
     */
    public function get_ppmp_purchase_requests($ppmp_id)
    {
        return $this->db->select('pr.id, pr.ppmp_id, pr.pr_number, pr.current_stage, pr.overall_status, pr.created_at')
            ->from(db_prefix() . 'pr_requests pr')
            ->where('pr.ppmp_id', (int) $ppmp_id)
            ->order_by('pr.id', 'DESC')
            ->get()
            ->result_array();
    }

    /**
     * Returns a map of ppmp_id → array of PR rows for a batch of PPMP IDs, useful for rendering
     * PR link badges on list views without N+1 queries.
     * @param int[] $ppmp_ids
     * @return array<int, array>  Keyed by ppmp_id.
     */
    public function get_ppmp_pr_links_map(array $ppmp_ids)
    {
        $map = [];
        if (empty($ppmp_ids)) {
            return $map;
        }

        $rows = $this->db->select('pr.id, pr.ppmp_id, pr.pr_number, pr.current_stage, pr.overall_status, pr.created_at')
            ->from(db_prefix() . 'pr_requests pr')
            ->where_in('pr.ppmp_id', array_map('intval', $ppmp_ids))
            ->order_by('pr.id', 'DESC')
            ->get()
            ->result_array();

        foreach ($rows as $row) {
            $map[(int) $row['ppmp_id']][] = $row;
        }

        return $map;
    }
}
