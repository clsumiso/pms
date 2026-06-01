<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Migration 139 — Seed tblpr_workflow_conditions with Section 9 defaults
 *
 * Conditions reference the procurement mode IDs seeded in migration 136.
 * Mode IDs (in order seeded):
 *   1 = SVP                (procurement_division)
 *   2 = NP_LEASE           (procurement_division)
 *   3 = NP_EMERG           (procurement_division)
 *   4 = NP_DIRECT          (procurement_division)
 *   5 = DC                 (bids_and_awards_committee)
 *   6 = NP_ATA_CLSU        (bids_and_awards_committee)
 *  ... (others)
 *
 * NOTE: IDs are resolved by code name to be safe across installations.
 */
class Migration_Version_139 extends App_module_migration
{
    public function up()
    {
        $CI = &get_instance();

        $table = db_prefix() . 'pr_workflow_conditions';

        // Only seed if table is empty
        if ($CI->db->count_all($table) > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        // Helper to get procurement_mode id by code
        $get_mop = function ($code) use ($CI) {
            $row = $CI->db->where('code', $code)
                ->get(db_prefix() . 'procurement_modes')
                ->row();
            return $row ? $row->id : null;
        };

        $conditions = [];
        $sort = 1;

        // ── A. SMALL VALUE PROCUREMENT (SVP) ────────────────────────────────────
        $svp = $get_mop('SVP');

        // A1 — SVP Reimbursement: ABC < 1,000 → Budget Office (Step 14)
        $conditions[] = [
            'condition_code'            => 'SVP_A_REIMB',
            'label'                     => 'SVP — Reimbursement (ABC below 1,000)',
            'mode_of_procurement_id'    => $svp,
            'abc_min'                   => null,
            'abc_max'                   => 999.99,
            'fund_source'               => null,
            'is_in_ppmp'                => null,
            'next_step_code'            => 'STEP_14_BUDGET_ORS_BUR',
            'extra_rules'               => json_encode(['rfq_required' => false, 'rfq_note' => '1 RFQ optional or none']),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // A2 — SVP Below Threshold: ABC < 200,000 → Canvassing (Step 6)
        $conditions[] = [
            'condition_code'            => 'SVP_B_BELOW_THRESHOLD',
            'label'                     => 'SVP — Below Threshold (ABC below 200,000)',
            'mode_of_procurement_id'    => $svp,
            'abc_min'                   => 1000.00,
            'abc_max'                   => 199999.99,
            'fund_source'               => null,
            'is_in_ppmp'                => null,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['min_rfq_served' => 3, 'rfq_quoted_required' => 1]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // A3 — SVP Above Threshold: ABC >= 200,000 → Canvassing (Step 6) + PhilGEPS
        $conditions[] = [
            'condition_code'            => 'SVP_C_ABOVE_THRESHOLD',
            'label'                     => 'SVP — Above Threshold (ABC 200,000 and above)',
            'mode_of_procurement_id'    => $svp,
            'abc_min'                   => 200000.00,
            'abc_max'                   => null,
            'fund_source'               => null,
            'is_in_ppmp'                => null,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['min_rfq_served' => 3, 'rfq_quoted_required' => 1, 'philgeps_required' => true]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // ── B. LEASE OF PROPERTY AND VENUE ──────────────────────────────────────
        $lease = $get_mop('NP_LEASE');

        // B_A — Lease, suppliers outside CLSU → Step 6
        $conditions[] = [
            'condition_code'            => 'LEASE_A_EXTERNAL',
            'label'                     => 'Lease — Suppliers outside CLSU (internally or externally funded)',
            'mode_of_procurement_id'    => $lease,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => null,
            'is_in_ppmp'                => null,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['po_required' => true, 'abstract_required' => false, 'rfq_optional' => true, 'supplier_type' => 'external']),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // B_B — Lease, suppliers inside CLSU, internally funded → Step 6 (no RFQ, no abstract)
        $conditions[] = [
            'condition_code'            => 'LEASE_B_INTERNAL',
            'label'                     => 'Lease — Suppliers inside CLSU (internally funded)',
            'mode_of_procurement_id'    => $lease,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => 'internally_funded',
            'is_in_ppmp'                => null,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['po_required' => true, 'abstract_required' => false, 'rfq_required' => false, 'supplier_type' => 'internal_clsu']),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // ── C. DIRECT CONTRACTING ────────────────────────────────────────────────
        $dc = $get_mop('DC');

        // C_A — DC Reimbursement: ABC < 1,000, NOT in PPMP → Budget Office (Step 14)
        $conditions[] = [
            'condition_code'            => 'DC_A_REIMB',
            'label'                     => 'Direct Contracting — Reimbursement (ABC below 1,000, NOT in PPMP)',
            'mode_of_procurement_id'    => $dc,
            'abc_min'                   => null,
            'abc_max'                   => 999.99,
            'fund_source'               => null,
            'is_in_ppmp'                => 0,
            'next_step_code'            => 'STEP_14_BUDGET_ORS_BUR',
            'extra_rules'               => json_encode(['rfq_optional' => true, 'abstract_required' => false, 'po_required' => false]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // C_B — DC Standard: IN PPMP, any amount → Canvassing (Step 6)
        $conditions[] = [
            'condition_code'            => 'DC_B_STANDARD',
            'label'                     => 'Direct Contracting — Standard (in PPMP, any amount)',
            'mode_of_procurement_id'    => $dc,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => null,
            'is_in_ppmp'                => 1,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['rfq_required' => true]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // ── D. AGENCY TO AGENCY ──────────────────────────────────────────────────
        $ata_clsu = $get_mop('NP_ATA_CLSU');
        $ata_gov  = $get_mop('NP_ATA_GOV');

        // D_A1 — ATA CLSU, internally funded, NOT in PPMP → Budget Office (Step 14)
        $conditions[] = [
            'condition_code'            => 'ATA_CLSU_A1',
            'label'                     => 'Agency-to-Agency CLSU — Internally Funded, NOT in PPMP (No RFQ/Abstract/PO)',
            'mode_of_procurement_id'    => $ata_clsu,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => 'internally_funded',
            'is_in_ppmp'                => 0,
            'next_step_code'            => 'STEP_14_BUDGET_ORS_BUR',
            'extra_rules'               => json_encode(['rfq_required' => false, 'abstract_required' => false, 'po_required' => false]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // D_A2 — ATA CLSU, internally funded, NOT in PPMP → Canvassing via SVP
        $conditions[] = [
            'condition_code'            => 'ATA_CLSU_A2',
            'label'                     => 'Agency-to-Agency CLSU — Internally Funded, NOT in PPMP (SVP outside CLSU)',
            'mode_of_procurement_id'    => $ata_clsu,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => 'internally_funded',
            'is_in_ppmp'                => 0,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['supplier_type' => 'external_svp', 'min_rfq_served' => 3, 'rfq_quoted_required' => 1]),
            'sort_order'                => $sort++,
            'is_active'                 => 0, // disabled by default — BAC SEC ADMIN activates as needed
            'created_at'                => $now,
        ];

        // D_B1 — ATA GOV, externally funded, NOT in PPMP → Budget Office
        $conditions[] = [
            'condition_code'            => 'ATA_GOV_B1',
            'label'                     => 'Agency-to-Agency Gov\'t — Externally Funded, NOT in PPMP (1 optional RFQ)',
            'mode_of_procurement_id'    => $ata_gov,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => 'externally_funded',
            'is_in_ppmp'                => 0,
            'next_step_code'            => 'STEP_14_BUDGET_ORS_BUR',
            'extra_rules'               => json_encode(['rfq_optional' => true]),
            'sort_order'                => $sort++,
            'is_active'                 => 1,
            'created_at'                => $now,
        ];

        // D_B2 — ATA GOV, externally funded, NOT in PPMP → Canvassing via SVP
        $conditions[] = [
            'condition_code'            => 'ATA_GOV_B2',
            'label'                     => 'Agency-to-Agency Gov\'t — Externally Funded, NOT in PPMP (SVP outside CLSU)',
            'mode_of_procurement_id'    => $ata_gov,
            'abc_min'                   => null,
            'abc_max'                   => null,
            'fund_source'               => 'externally_funded',
            'is_in_ppmp'                => 0,
            'next_step_code'            => 'STEP_06_PROCUREMENT_CANVASS',
            'extra_rules'               => json_encode(['supplier_type' => 'external_svp', 'min_rfq_served' => 3, 'rfq_quoted_required' => 1]),
            'sort_order'                => $sort++,
            'is_active'                 => 0, // disabled by default
            'created_at'                => $now,
        ];

        // Insert all conditions
        foreach ($conditions as $cond) {
            $CI->db->insert($table, $cond);
        }
    }
}
