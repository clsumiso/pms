<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_legacy_model extends CI_Model
{
    protected $facade;

    /**
     * Attaches the compatibility facade so legacy routines can reuse modern workflow APIs.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Rebuilds workflow records for legacy PR rows in ascending PR order.
     */
    public function backfill_legacy_pr_workflow_data($limit = null)
    {
        $this->db->select('id');
        $this->db->from(db_prefix() . 'pr_requests');
        $this->db->order_by('id', 'ASC');

        if ($limit !== null) {
            $this->db->limit((int) $limit);
        }

        $requests = $this->db->get()->result_object();
        foreach ($requests as $request) {
            $this->backfill_legacy_pr_record((int) $request->id);
        }

        return count($requests);
    }

    public function backfill_legacy_pr_record($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return false;
        }

        $method_code = !empty($pr->procurement_type) ? $pr->procurement_type : 'svp';
        $this->facade->ensure_workflow_routes((int) $pr_id, $method_code);
        $this->facade->ensure_pr_workflow_steps((int) $pr_id, $method_code, true);
        $this->backfill_approval_stage_steps($pr);
        $this->facade->workflow_bridge_sync_workflow_steps_from_routes((int) $pr_id);
        $this->backfill_post_bac_workflow_state((int) $pr_id, $pr);
        $this->backfill_step_audit_from_approvals((int) $pr_id);
        $this->backfill_step_returns_from_approvals((int) $pr_id);
        $this->backfill_activity_log_from_legacy_data($pr);
        $this->facade->workflow_bridge_ensure_workflow_step_activation_timestamps((int) $pr_id);
        $this->facade->sync_request_stage_from_workflow((int) $pr_id);

        return true;
    }

    public function backfill_approval_stage_steps($pr)
    {
        $approvals = $this->facade->get_approval_history((int) $pr->id);
        $submitted_at = !empty($pr->submitted_at) ? $pr->submitted_at : $this->find_legacy_approval_time($approvals, PR_STAGE_DRAFT, 'submitted');
        $dept_approved_at = !empty($pr->dept_head_signed_at) ? $pr->dept_head_signed_at : $this->find_legacy_approval_time($approvals, PR_STAGE_DEPT_HEAD, 'approved');
        $bac_approved_at = !empty($pr->bac_reviewed_at) ? $pr->bac_reviewed_at : $this->find_legacy_approval_time($approvals, PR_STAGE_BAC_REVIEW, 'approved');

        if (!empty($submitted_at) || !empty($pr->is_submitted) || (int) $pr->current_stage !== (int) PR_STAGE_DRAFT) {
            $this->backfill_update_step_state((int) $pr->id, 'pr_draft', 'completed', $pr->created_at, $submitted_at ?: $pr->created_at);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'pr_draft', 'current', $pr->created_at, null);
        }

        if (!empty($dept_approved_at) || (int) $pr->current_stage > (int) PR_STAGE_DEPT_HEAD) {
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', 'completed', $submitted_at ?: $pr->created_at, $dept_approved_at ?: $submitted_at ?: $pr->created_at);
        } elseif ((int) $pr->current_stage === (int) PR_STAGE_DEPT_HEAD) {
            $dept_status = $pr->overall_status === PR_STATUS_RETURNED ? 'returned' : 'current';
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', $dept_status, $submitted_at ?: $pr->updated_at ?: $pr->created_at, null);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'dept_head_review', 'pending', null, null);
        }

        if (!empty($bac_approved_at) || !empty($pr->pr_number) || (int) $pr->current_stage >= (int) PR_STAGE_COMPLETED) {
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', 'completed', $dept_approved_at ?: $submitted_at ?: $pr->created_at, $bac_approved_at ?: $pr->completed_at ?: $pr->updated_at ?: $pr->created_at);
        } elseif ((int) $pr->current_stage === (int) PR_STAGE_BAC_REVIEW || ((int) $pr->current_stage === (int) PR_STAGE_COMPLETED && empty($pr->pr_number))) {
            $bac_status = $pr->overall_status === PR_STATUS_RETURNED ? 'returned' : 'current';
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', $bac_status, $dept_approved_at ?: $submitted_at ?: $pr->updated_at ?: $pr->created_at, null);
        } else {
            $this->backfill_update_step_state((int) $pr->id, 'bac_review', 'pending', null, null);
        }
    }

    public function backfill_legacy_route_statuses($pr_id, $pr)
    {
        $table = db_prefix() . 'pr_workflow_routes';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $completions = [];
        if ((int) $pr->current_stage > (int) PR_STAGE_DRAFT) {
            $completions[] = 'pr_draft';
        }
        if ((int) $pr->current_stage > (int) PR_STAGE_DEPT_HEAD) {
            $completions[] = 'dept_head_review';
        }
        if ((int) $pr->current_stage >= (int) PR_STAGE_COMPLETED || !empty($pr->pr_number)) {
            $completions[] = 'bac_review';
        }

        foreach ($completions as $stage_code) {
            $this->db->where('pr_id', (int) $pr_id)
                ->where('stage_code', $stage_code)
                ->where_in('status', ['pending', 'in_progress'])
                ->update($table, ['status' => 'completed', 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function backfill_post_bac_workflow_state($pr_id, $pr)
    {
        $steps = $this->facade->get_pr_workflow_steps((int) $pr_id);
        $bac_completed = false;

        foreach ($steps as $step) {
            if ($step->step_code === 'bac_review' && in_array($step->status, ['completed', 'skipped'], true)) {
                $bac_completed = true;
                break;
            }
        }

        if (!$bac_completed) {
            return;
        }

        $has_current = false;
        foreach ($steps as $step) {
            if ($step->status === 'current') {
                $has_current = true;
                break;
            }
        }

        if ($pr->overall_status === PR_STATUS_REJECTED && $has_current) {
            foreach ($steps as $step) {
                if ($step->status === 'current') {
                    $this->backfill_update_step_state((int) $pr_id, $step->step_code, 'rejected', $step->activated_at ?: $pr->updated_at ?: $pr->created_at, $pr->updated_at ?: date('Y-m-d H:i:s'));
                    return;
                }
            }
        }

        if (!$has_current) {
            $this->facade->workflow_bridge_apply_step5_condition_routing((int) $pr_id);
            $this->facade->workflow_bridge_activate_next_pending_step((int) $pr_id);
        }
    }

    public function backfill_update_step_state($pr_id, $step_code, $status, $activated_at = null, $completed_at = null)
    {
        $table = db_prefix() . 'pr_workflow_steps';
        $payload = [
            'status' => $status,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($this->db->field_exists('activated_at', $table)) {
            $payload['activated_at'] = $activated_at;
        }

        if (in_array($status, ['completed', 'skipped', 'rejected'], true)) {
            $payload['completed_at'] = $completed_at ?: $activated_at;
        } else {
            $payload['completed_at'] = null;
        }

        $this->db->where('pr_id', (int) $pr_id)
            ->where('step_code', $step_code)
            ->update($table, $payload);
    }

    public function backfill_step_audit_from_approvals($pr_id)
    {
        $table = db_prefix() . 'pr_step_audit';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr_id)->count_all_results($table) > 0) {
            return;
        }

        $step_ids = [];
        foreach ($this->facade->get_pr_workflow_steps((int) $pr_id) as $step) {
            $step_ids[$step->step_code] = (int) $step->id;
        }

        foreach ($this->facade->get_approval_history((int) $pr_id) as $approval) {
            $step_code = $this->map_legacy_stage_to_workflow_step((int) $approval->stage);
            if (!$step_code || empty($step_ids[$step_code])) {
                continue;
            }

            $to_status = $approval->action === 'approved'
                ? 'completed'
                : ($approval->action === 'returned' ? 'returned' : ($approval->action === 'rejected' ? 'rejected' : 'completed'));

            $this->db->insert($table, [
                'pr_id' => (int) $pr_id,
                'workflow_step_id' => (int) $step_ids[$step_code],
                'staff_id' => !empty($approval->staff_id) ? (int) $approval->staff_id : null,
                'action' => (string) $approval->action,
                'from_status' => null,
                'to_status' => $to_status,
                'remarks' => trim((string) ($approval->comment ?? '')),
                'created_at' => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function backfill_step_returns_from_approvals($pr_id)
    {
        $table = db_prefix() . 'pr_step_returns';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr_id)->count_all_results($table) > 0) {
            return;
        }

        $steps_by_code = [];
        foreach ($this->facade->get_pr_workflow_steps((int) $pr_id) as $step) {
            $steps_by_code[$step->step_code] = $step;
        }

        foreach ($this->facade->get_approval_history((int) $pr_id) as $approval) {
            if ($approval->action !== 'returned') {
                continue;
            }

            $from_code = $this->map_legacy_stage_to_workflow_step((int) $approval->stage);
            $to_code = $this->map_legacy_stage_to_workflow_step((int) ($approval->return_to_stage ?? 0));
            if (empty($steps_by_code[$from_code]) || empty($steps_by_code[$to_code])) {
                continue;
            }

            $this->db->insert($table, [
                'pr_id' => (int) $pr_id,
                'from_workflow_step_id' => (int) $steps_by_code[$from_code]->id,
                'to_workflow_step_id' => (int) $steps_by_code[$to_code]->id,
                'returned_by' => (int) ($approval->staff_id ?? 0),
                'reason' => trim((string) ($approval->comment ?? 'Legacy return entry')),
                'created_at' => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function backfill_activity_log_from_legacy_data($pr)
    {
        $table = db_prefix() . 'pr_activity_log';
        if (!$this->db->table_exists($table)) {
            return;
        }

        if ((int) $this->db->where('pr_id', (int) $pr->id)->count_all_results($table) > 0) {
            return;
        }

        $this->db->insert($table, [
            'pr_id' => (int) $pr->id,
            'step_id' => null,
            'actor_user_id' => (int) ($pr->staff_id ?? 0),
            'actor_role' => 'ROLE_END_USER',
            'entry_type' => 'system',
            'message' => 'Purchase Request created from approved PPMP.',
            'created_at' => !empty($pr->created_at) ? $pr->created_at : date('Y-m-d H:i:s'),
        ]);

        foreach ($this->facade->get_approval_history((int) $pr->id) as $approval) {
            $action_label = ucfirst((string) $approval->action);
            $message = $action_label . ' at ' . $this->get_legacy_stage_role_label((int) $approval->stage);
            if (!empty($approval->comment)) {
                $message .= ': ' . trim((string) $approval->comment);
            }

            $this->db->insert($table, [
                'pr_id' => (int) $pr->id,
                'step_id' => null,
                'actor_user_id' => (int) ($approval->staff_id ?? 0),
                'actor_role' => $this->facade->get_primary_pr_role_code((int) ($approval->staff_id ?? 0), (int) $pr->id),
                'entry_type' => $approval->action === 'returned' ? 'return' : ($approval->action === 'approved' ? 'step_advance' : 'system'),
                'message' => $message,
                'created_at' => !empty($approval->created_at) ? $approval->created_at : date('Y-m-d H:i:s'),
            ]);
        }
    }

    public function find_legacy_approval_time(array $approvals, $stage, $action)
    {
        foreach ($approvals as $approval) {
            if ((int) $approval->stage === (int) $stage && (string) $approval->action === (string) $action) {
                return $approval->created_at;
            }
        }

        return null;
    }

    public function map_legacy_stage_to_workflow_step($stage)
    {
        $map = [
            PR_STAGE_DRAFT => 'pr_draft',
            PR_STAGE_DEPT_HEAD => 'dept_head_review',
            PR_STAGE_BAC_REVIEW => 'bac_review',
        ];

        return $map[(int) $stage] ?? null;
    }

    public function get_legacy_stage_role_label($stage)
    {
        $map = [
            PR_STAGE_DRAFT => 'Draft',
            PR_STAGE_DEPT_HEAD => 'Department Head Review',
            PR_STAGE_BAC_REVIEW => 'BAC Secretariat Review',
            PR_STAGE_COMPLETED => 'Completed',
        ];

        return $map[(int) $stage] ?? 'Workflow Stage';
    }

    public function ensure_extended_schema_legacy_unused()
    {
        $charset = $this->db->char_set ?: 'utf8mb4';

        $queries = [
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_procurement_methods` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `code` VARCHAR(50) NOT NULL,
                `name` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `reimbursement_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `rfq_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `philgeps_threshold` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `accounting_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
                `vp_admin_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
                `award_threshold` DECIMAL(15,2) NOT NULL DEFAULT 50000.00,
                `require_rfq` TINYINT(1) NOT NULL DEFAULT 0,
                `require_abstract` TINYINT(1) NOT NULL DEFAULT 0,
                `require_po` TINYINT(1) NOT NULL DEFAULT 1,
                `require_philgeps` TINYINT(1) NOT NULL DEFAULT 0,
                `require_vendor_quotation` TINYINT(1) NOT NULL DEFAULT 0,
                `require_notice_of_award` TINYINT(1) NOT NULL DEFAULT 0,
                `require_end_user_final_sign` TINYINT(1) NOT NULL DEFAULT 0,
                `require_chief_procurement_sign` TINYINT(1) NOT NULL DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `code` (`code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_method_stages` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `method_code` VARCHAR(50) NOT NULL,
                `stage_code` VARCHAR(80) NOT NULL,
                `stage_name` VARCHAR(255) NOT NULL,
                `stage_order` INT(11) NOT NULL DEFAULT 0,
                `assigned_role` VARCHAR(80) NULL,
                `stage_kind` VARCHAR(50) NOT NULL DEFAULT 'workflow',
                `is_returnable` TINYINT(1) NOT NULL DEFAULT 1,
                `is_rejectable` TINYINT(1) NOT NULL DEFAULT 1,
                `is_manual_status` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                KEY `method_code` (`method_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_method_document_rules` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `method_code` VARCHAR(50) NOT NULL,
                `rule_code` VARCHAR(80) NOT NULL,
                `label` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `applies_when` VARCHAR(255) NULL,
                `is_required` TINYINT(1) NOT NULL DEFAULT 1,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `method_code` (`method_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendors` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `vendor_name` VARCHAR(255) NOT NULL,
                `vendor_type` VARCHAR(50) NOT NULL DEFAULT 'supplier',
                `address` TEXT NULL,
                `email` VARCHAR(255) NULL,
                `contact_number` VARCHAR(100) NULL,
                `tin` VARCHAR(100) NULL,
                `inside_clsu` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `notes` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_products` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `vendor_id` INT(11) NOT NULL,
                `product_name` VARCHAR(255) NOT NULL,
                `specification` TEXT NULL,
                `last_offered_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `last_offered_at` DATETIME NULL,
                `offer_history_notes` TEXT NULL,
                PRIMARY KEY (`id`),
                KEY `vendor_id` (`vendor_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfqs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `method_code` VARCHAR(50) NOT NULL DEFAULT 'svp',
                `rfq_number` VARCHAR(100) NULL,
                `rfq_date` DATE NULL,
                `served_required` INT(11) NOT NULL DEFAULT 0,
                `quoted_required` INT(11) NOT NULL DEFAULT 0,
                `is_posted_to_philgeps` TINYINT(1) NOT NULL DEFAULT 0,
                `philgeps_reference` VARCHAR(100) NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `twg_request_status` VARCHAR(50) NOT NULL DEFAULT 'not_requested',
                `twg_requested_at` DATETIME NULL,
                `twg_requested_by` INT(11) NULL,
                `twg_accepted_by` INT(11) NULL,
                `twg_accepted_at` DATETIME NULL,
                `twg_reopened_to_group` TINYINT(1) NOT NULL DEFAULT 0,
                `twg_review_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `twg_review_locked_at` DATETIME NULL,
                `twg_review_locked_by` INT(11) NULL,
                `quotation_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `quotation_locked_at` DATETIME NULL,
                `quotation_locked_by` INT(11) NULL,
                `evaluation_source` VARCHAR(30) NULL,
                `buyer_review_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `buyer_review_locked_at` DATETIME NULL,
                `buyer_review_locked_by` INT(11) NULL,
                `signing_ready_at` DATETIME NULL,
                `signing_ready_by` INT(11) NULL,
                `signature_started_at` DATETIME NULL,
                `signature_started_by` INT(11) NULL,
                `remarks` TEXT NULL,
                `signatory_preset_id` INT(11) NULL,
                `signatories_json` LONGTEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_recipients` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `vendor_id` INT(11) NOT NULL,
                `served_at` DATETIME NULL,
                `service_channel` VARCHAR(50) NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'served',
                PRIMARY KEY (`id`),
                KEY `rfq_id` (`rfq_id`),
                KEY `vendor_id` (`vendor_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_twg_assignments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'requested',
                `requested_at` DATETIME NULL,
                `requested_by` INT(11) NULL,
                `accepted_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `rfq_id` (`rfq_id`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_twg_item_reviews` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NOT NULL,
                `recommended_quotation_item_id` INT(11) NULL,
                `recommendation_remarks` TEXT NULL,
                `reviewer_staff_id` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `rfq_item_unique` (`rfq_id`,`pr_item_id`),
                KEY `recommended_quotation_item_id` (`recommended_quotation_item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_twg_item_attachments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NULL,
                `file_path` TEXT NULL,
                `attachment_type` VARCHAR(20) NOT NULL DEFAULT 'file',
                `source_url` TEXT NULL,
                `uploaded_by` INT(11) NULL,
                `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `rfq_id` (`rfq_id`),
                KEY `pr_item_id` (`pr_item_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_quotations` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `vendor_id` INT(11) NOT NULL,
                `quotation_number` VARCHAR(100) NULL,
                `quoted_at` DATETIME NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'received',
                `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `remarks` TEXT NULL,
                PRIMARY KEY (`id`),
                KEY `rfq_id` (`rfq_id`),
                KEY `vendor_id` (`vendor_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_quotation_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `quotation_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NULL,
                `offer_description` TEXT NOT NULL,
                `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `total_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `quotation_id` (`quotation_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_quotation_attachments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `quotation_id` INT(11) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NOT NULL,
                `file_path` TEXT NOT NULL,
                `uploaded_by` INT(11) NULL,
                `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `quotation_id` (`quotation_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_attachments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_id` INT(11) NOT NULL,
                `category` VARCHAR(50) NOT NULL DEFAULT 'general',
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NULL,
                `file_path` TEXT NULL,
                `attachment_type` VARCHAR(20) NOT NULL DEFAULT 'file',
                `source_url` TEXT NULL,
                `uploaded_by` INT(11) NULL,
                `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `rfq_id` (`rfq_id`),
                KEY `category` (`category`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_abstracts` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `rfq_id` INT(11) NULL,
                `abstract_number` VARCHAR(100) NULL,
                `prepared_at` DATETIME NULL,
                `winning_vendor_id` INT(11) NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `remarks` TEXT NULL,
                `signatory_preset_id` INT(11) NULL,
                `signatories_json` LONGTEXT NULL,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_abstract_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `abstract_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NULL,
                `quotation_item_id` INT(11) NULL,
                `vendor_id` INT(11) NULL,
                `offer_description` TEXT NULL,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `is_selected` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `abstract_id` (`abstract_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_awards` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `abstract_id` INT(11) NULL,
                `vendor_id` INT(11) NOT NULL,
                `award_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `award_status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `awarded_at` DATETIME NULL,
                `remarks` TEXT NULL,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_purchase_orders` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `vendor_id` INT(11) NOT NULL,
                `quotation_id` INT(11) NULL,
                `po_number` VARCHAR(100) NULL,
                `po_date` DATE NULL,
                `mode_of_procurement` VARCHAR(100) NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `total_amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `remarks` TEXT NULL,
                `signatories_json` LONGTEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_purchase_order_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `po_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NULL,
                `item_name` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `quantity` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
                `unit` VARCHAR(100) NULL,
                `unit_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `total_price` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                PRIMARY KEY (`id`),
                KEY `po_id` (`po_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_financial_documents` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `document_type` VARCHAR(20) NOT NULL,
                `document_number` VARCHAR(100) NULL,
                `document_date` DATE NULL,
                `payee` VARCHAR(255) NULL,
                `tin` VARCHAR(100) NULL,
                `address` TEXT NULL,
                `mode_of_payment` VARCHAR(100) NULL,
                `allotment_class` VARCHAR(150) NULL,
                `particulars` TEXT NULL,
                `amount_in_words` TEXT NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `remarks` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_document_type` (`pr_id`,`document_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_financial_document_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `financial_document_id` INT(11) NOT NULL,
                `account_code` VARCHAR(100) NULL,
                `responsibility_code` VARCHAR(100) NULL,
                `amount` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `remarks` TEXT NULL,
                PRIMARY KEY (`id`),
                KEY `financial_document_id` (`financial_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_inventory_documents` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `document_type` VARCHAR(20) NOT NULL,
                `document_number` VARCHAR(100) NULL,
                `document_date` DATE NULL,
                `delivery_date` DATE NULL,
                `division` VARCHAR(255) NULL,
                `responsibility_center_code` VARCHAR(100) NULL,
                `purpose` TEXT NULL,
                `inspection_notes` TEXT NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'draft',
                `remarks` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_inventory_document_type` (`pr_id`,`document_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_inventory_document_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `inventory_document_id` INT(11) NOT NULL,
                `pr_item_id` INT(11) NULL,
                `stock_number` VARCHAR(100) NULL,
                `uom` VARCHAR(100) NULL,
                `general_name` VARCHAR(255) NULL,
                `qty_ordered` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `qty_delivered` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `qty_requested` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `qty_issued` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `item_condition` VARCHAR(100) NULL,
                `remarks` TEXT NULL,
                PRIMARY KEY (`id`),
                KEY `inventory_document_id` (`inventory_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_routes` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `method_code` VARCHAR(50) NOT NULL,
                `stage_code` VARCHAR(80) NOT NULL,
                `stage_name` VARCHAR(255) NOT NULL,
                `stage_order` INT(11) NOT NULL DEFAULT 0,
                `assigned_role` VARCHAR(80) NULL,
                `stage_kind` VARCHAR(50) NOT NULL DEFAULT 'workflow',
                `is_manual_status` TINYINT(1) NOT NULL DEFAULT 0,
                `assigned_staff_id` INT(11) NULL,
                `assigned_vendor_id` INT(11) NULL,
                `target_program_id` INT(11) NULL,
                `target_office_id` INT(11) NULL,
                `target_hierarchy_role_code` VARCHAR(80) NULL,
                `target_capability` VARCHAR(50) NULL,
                `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto',
                `target_staff_id` INT(11) NULL,
                `resolution_source` VARCHAR(80) NULL,
                `resolution_note` TEXT NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
                `remarks` TEXT NULL,
                `acted_by` INT(11) NULL,
                `acted_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`),
                KEY `stage_code` (`stage_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_route_staff` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `route_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `route_staff` (`route_id`,`staff_id`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_presets` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `method_code` VARCHAR(50) NOT NULL,
                `preset_code` VARCHAR(80) NOT NULL,
                `preset_name` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `is_default` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `preset_code` (`preset_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_preset_stage_assignments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `preset_id` INT(11) NOT NULL,
                `stage_code` VARCHAR(80) NOT NULL,
                `assigned_staff_id` INT(11) NULL,
                `assigned_vendor_id` INT(11) NULL,
                `target_program_id` INT(11) NULL,
                `target_office_id` INT(11) NULL,
                `target_hierarchy_role_code` VARCHAR(80) NULL,
                `target_capability` VARCHAR(50) NULL,
                `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto',
                `target_staff_id` INT(11) NULL,
                `default_status` VARCHAR(50) NOT NULL DEFAULT 'pending',
                `remarks` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `preset_id` (`preset_id`),
                KEY `stage_code` (`stage_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_staff_signatures` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `staff_id` INT(11) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NOT NULL,
                `file_path` TEXT NOT NULL,
                `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_steps` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `step_number` INT(11) NOT NULL DEFAULT 0,
                `step_code` VARCHAR(80) NOT NULL,
                `step_label` VARCHAR(255) NOT NULL,
                `role_required` VARCHAR(80) NULL,
                `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
                `is_optional` TINYINT(1) NOT NULL DEFAULT 0,
                `allow_return` TINYINT(1) NOT NULL DEFAULT 1,
                `assigned_user_ids` TEXT NULL,
                `activated_at` DATETIME NULL,
                `completed_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`),
                KEY `step_code` (`step_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_step_assignments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `workflow_step_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `assigned_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `workflow_step_staff` (`workflow_step_id`,`staff_id`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_step_audit` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `workflow_step_id` INT(11) NOT NULL,
                `staff_id` INT(11) NULL,
                `action` VARCHAR(80) NOT NULL,
                `from_status` VARCHAR(50) NULL,
                `to_status` VARCHAR(50) NULL,
                `remarks` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`),
                KEY `workflow_step_id` (`workflow_step_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_step_returns` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `from_workflow_step_id` INT(11) NOT NULL,
                `to_workflow_step_id` INT(11) NOT NULL,
                `returned_by` INT(11) NOT NULL,
                `reason` TEXT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_activity_log` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `step_id` INT(11) NULL,
                `actor_user_id` INT(11) NOT NULL,
                `actor_role` VARCHAR(80) NULL,
                `entry_type` VARCHAR(50) NOT NULL DEFAULT 'system',
                `message` TEXT NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_attention_states` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `stage_key` VARCHAR(120) NOT NULL,
                `assignment_fingerprint` VARCHAR(64) NOT NULL,
                `first_seen_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `read_at` DATETIME NULL,
                `unread_override` TINYINT(1) NOT NULL DEFAULT 0,
                `last_opened_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_attention_unique` (`pr_id`,`staff_id`,`stage_key`,`assignment_fingerprint`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_documents` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `workflow_step_id` INT(11) NULL,
                `uploaded_by_user_id` INT(11) NOT NULL,
                `document_label` VARCHAR(255) NOT NULL,
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NOT NULL,
                `file_path` TEXT NOT NULL,
                `file_size` BIGINT(20) NOT NULL DEFAULT 0,
                `mime_type` VARCHAR(150) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_id` (`pr_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_document_access` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_document_id` INT(11) NOT NULL,
                `role_code` VARCHAR(80) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_document_id` (`pr_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_document_view_log` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_document_id` INT(11) NOT NULL,
                `viewer_user_id` INT(11) NOT NULL,
                `document_type` VARCHAR(80) NULL,
                `action` VARCHAR(20) NOT NULL DEFAULT 'view',
                `ip_address` VARCHAR(64) NULL,
                `viewed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_document_id` (`pr_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_document_duki` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_document_id` INT(11) NOT NULL DEFAULT 0,
                `pr_id` INT(11) NOT NULL DEFAULT 0,
                `document_type` VARCHAR(80) NULL,
                `document_reference_id` INT(11) NOT NULL DEFAULT 0,
                `signatory_user_id` INT(11) NULL,
                `signature_position` VARCHAR(10) NOT NULL DEFAULT 'below',
                `duki_code` VARCHAR(80) NOT NULL,
                `duki_label` VARCHAR(255) NULL,
                `verification_hash` VARCHAR(64) NULL,
                `signed_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `pr_document_id` (`pr_document_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_document_signoffs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `document_type` VARCHAR(80) NOT NULL,
                `signatory_user_id` INT(11) NOT NULL,
                `duki_id` INT(11) NULL,
                `signed_at` DATETIME NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_document_signatory` (`pr_id`,`document_type`,`signatory_user_id`),
                KEY `duki_id` (`duki_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_document_type_config` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `document_type` VARCHAR(80) NOT NULL,
                `label` VARCHAR(255) NOT NULL,
                `is_printable` TINYINT(1) NOT NULL DEFAULT 1,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `document_type` (`document_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_print_access` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `document_type` VARCHAR(80) NOT NULL,
                `role_code` VARCHAR(80) NULL,
                `user_id` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `document_type` (`document_type`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_settings_audit` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `setting_key` VARCHAR(120) NOT NULL,
                `old_value` LONGTEXT NULL,
                `new_value` LONGTEXT NULL,
                `setting_group` VARCHAR(60) NOT NULL DEFAULT 'general',
                `changed_by` INT(11) NOT NULL,
                `meta_json` LONGTEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `setting_key` (`setting_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_workflow_conditions` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `condition_label` VARCHAR(255) NOT NULL,
                `method_code` VARCHAR(80) NOT NULL DEFAULT 'svp',
                `fund_source_code` VARCHAR(80) NULL,
                `min_abc` DECIMAL(15,2) NOT NULL DEFAULT 0.00,
                `max_abc` DECIMAL(15,2) NULL,
                `mode_code` VARCHAR(80) NULL,
                `is_eprocess` TINYINT(1) NOT NULL DEFAULT 0,
                `next_step_code` VARCHAR(80) NOT NULL,
                `condition_json` LONGTEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_types` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `rfq_type_name` VARCHAR(255) NOT NULL,
                `description` TEXT NULL,
                `print_view` VARCHAR(255) NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_signatory_delegations` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `role_from` VARCHAR(80) NOT NULL,
                `role_to` VARCHAR(80) NULL,
                `user_id` INT(11) NOT NULL,
                `condition_json` LONGTEXT NULL,
                `valid_from` DATE NULL,
                `valid_until` DATE NULL,
                `created_by` INT(11) NOT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `role_from` (`role_from`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_abstract_signatory_presets` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `preset_name` VARCHAR(255) NOT NULL,
                `abstract_type` VARCHAR(80) NOT NULL DEFAULT 'procurement_division',
                `signatories_json` LONGTEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_rfq_signatory_presets` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `preset_name` VARCHAR(255) NOT NULL,
                `signatories_json` LONGTEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
        ];

        foreach ($queries as $sql) {
            $this->db->query($sql);
        }

        $vendor_table = db_prefix() . 'pr_vendors';
        if ($this->db->table_exists($vendor_table) && !$this->db->field_exists('contact_person', $vendor_table)) {
            $after_column = $this->db->field_exists('vendor_name', $vendor_table) ? 'vendor_name' : 'vendor_type';
            $this->db->query("ALTER TABLE `{$vendor_table}` ADD `contact_person` VARCHAR(255) NULL AFTER `{$after_column}`");
        }
        if ($this->db->table_exists($vendor_table) && !$this->db->field_exists('service_channel', $vendor_table)) {
            $after_column = $this->db->field_exists('contact_person', $vendor_table) ? 'contact_person' : ($this->db->field_exists('vendor_name', $vendor_table) ? 'vendor_name' : 'vendor_type');
            $this->db->query("ALTER TABLE `{$vendor_table}` ADD `service_channel` VARCHAR(100) NULL AFTER `{$after_column}`");
        }

        $workflow_steps_table = db_prefix() . 'pr_workflow_steps';
        if ($this->db->table_exists($workflow_steps_table) && !$this->db->field_exists('activated_at', $workflow_steps_table)) {
            $this->db->query("ALTER TABLE `{$workflow_steps_table}` ADD `activated_at` DATETIME NULL AFTER `assigned_user_ids`");
        }

        $rfq_table = db_prefix() . 'pr_rfqs';
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signatory_preset_id', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signatory_preset_id` INT(11) NULL AFTER `remarks`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signatories_json', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signatories_json` LONGTEXT NULL AFTER `signatory_preset_id`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('mode_of_procurement_id', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `mode_of_procurement_id` INT(11) NULL AFTER `method_code`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_request_status', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_request_status` VARCHAR(50) NOT NULL DEFAULT 'not_requested' AFTER `status`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_requested_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_requested_at` DATETIME NULL AFTER `twg_request_status`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_requested_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_requested_by` INT(11) NULL AFTER `twg_requested_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_accepted_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_accepted_by` INT(11) NULL AFTER `twg_requested_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_accepted_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_accepted_at` DATETIME NULL AFTER `twg_accepted_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_reopened_to_group', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_reopened_to_group` TINYINT(1) NOT NULL DEFAULT 0 AFTER `twg_accepted_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_review_locked', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_review_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `twg_reopened_to_group`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_review_locked_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_review_locked_at` DATETIME NULL AFTER `twg_review_locked`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('twg_review_locked_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `twg_review_locked_by` INT(11) NULL AFTER `twg_review_locked_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('quotation_locked', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `quotation_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `twg_review_locked_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('quotation_locked_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `quotation_locked_at` DATETIME NULL AFTER `quotation_locked`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('quotation_locked_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `quotation_locked_by` INT(11) NULL AFTER `quotation_locked_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('header_locked', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `header_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `twg_accepted_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('header_locked_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `header_locked_at` DATETIME NULL AFTER `header_locked`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('header_locked_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `header_locked_by` INT(11) NULL AFTER `header_locked_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('evaluation_source', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `evaluation_source` VARCHAR(30) NULL AFTER `header_locked_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('buyer_review_locked', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `buyer_review_locked` TINYINT(1) NOT NULL DEFAULT 0 AFTER `evaluation_source`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('buyer_review_locked_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `buyer_review_locked_at` DATETIME NULL AFTER `buyer_review_locked`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('buyer_review_locked_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `buyer_review_locked_by` INT(11) NULL AFTER `buyer_review_locked_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signing_ready_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signing_ready_at` DATETIME NULL AFTER `buyer_review_locked_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signing_ready_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signing_ready_by` INT(11) NULL AFTER `signing_ready_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signature_started_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signature_started_at` DATETIME NULL AFTER `signing_ready_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('signature_started_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `signature_started_by` INT(11) NULL AFTER `signature_started_at`");
        }

        $rfq_recipient_table = db_prefix() . 'pr_rfq_recipients';
        if ($this->db->table_exists($rfq_recipient_table) && !$this->db->field_exists('response_status', $rfq_recipient_table)) {
            $this->db->query("ALTER TABLE `{$rfq_recipient_table}` ADD `response_status` VARCHAR(50) NOT NULL DEFAULT 'pending' AFTER `status`");
        }
        if ($this->db->table_exists($rfq_recipient_table) && !$this->db->field_exists('response_notes', $rfq_recipient_table)) {
            $this->db->query("ALTER TABLE `{$rfq_recipient_table}` ADD `response_notes` TEXT NULL AFTER `response_status`");
        }
        if ($this->db->table_exists($rfq_recipient_table) && !$this->db->field_exists('responded_at', $rfq_recipient_table)) {
            $this->db->query("ALTER TABLE `{$rfq_recipient_table}` ADD `responded_at` DATETIME NULL AFTER `response_notes`");
        }

        $quotation_table = db_prefix() . 'pr_vendor_quotations';
        $quotation_alters = [
            'company_name' => "ALTER TABLE `{$quotation_table}` ADD `company_name` VARCHAR(255) NULL AFTER `vendor_id`",
            'address' => "ALTER TABLE `{$quotation_table}` ADD `address` TEXT NULL AFTER `company_name`",
            'tin' => "ALTER TABLE `{$quotation_table}` ADD `tin` VARCHAR(100) NULL AFTER `address`",
            'contact_number' => "ALTER TABLE `{$quotation_table}` ADD `contact_number` VARCHAR(100) NULL AFTER `tin`",
            'email' => "ALTER TABLE `{$quotation_table}` ADD `email` VARCHAR(255) NULL AFTER `contact_number`",
            'committed_delivery_period' => "ALTER TABLE `{$quotation_table}` ADD `committed_delivery_period` VARCHAR(255) NULL AFTER `email`",
            'served_at' => "ALTER TABLE `{$quotation_table}` ADD `served_at` DATETIME NULL AFTER `quoted_at`",
            'service_channel' => "ALTER TABLE `{$quotation_table}` ADD `service_channel` VARCHAR(50) NULL AFTER `served_at`",
        ];
        foreach ($quotation_alters as $field => $sql) {
            if ($this->db->table_exists($quotation_table) && !$this->db->field_exists($field, $quotation_table)) {
                $this->db->query($sql);
            }
        }

        $quotation_items_table = db_prefix() . 'pr_vendor_quotation_items';
        $quotation_item_alters = [
            'bidder_brand_model' => "ALTER TABLE `{$quotation_items_table}` ADD `bidder_brand_model` TEXT NULL AFTER `offer_description`",
            'item_remarks' => "ALTER TABLE `{$quotation_items_table}` ADD `item_remarks` TEXT NULL AFTER `total_price`",
        ];
        foreach ($quotation_item_alters as $field => $sql) {
            if ($this->db->table_exists($quotation_items_table) && !$this->db->field_exists($field, $quotation_items_table)) {
                $this->db->query($sql);
            }
        }

        $quotation_attachment_table = db_prefix() . 'pr_vendor_quotation_attachments';
        if ($this->db->table_exists($quotation_attachment_table) && !$this->db->field_exists('attachment_type', $quotation_attachment_table)) {
            $this->db->query("ALTER TABLE `{$quotation_attachment_table}` ADD `attachment_type` VARCHAR(20) NOT NULL DEFAULT 'file' AFTER `file_path`");
        }
        if ($this->db->table_exists($quotation_attachment_table) && !$this->db->field_exists('source_url', $quotation_attachment_table)) {
            $this->db->query("ALTER TABLE `{$quotation_attachment_table}` ADD `source_url` TEXT NULL AFTER `attachment_type`");
        }

        $abstract_table = db_prefix() . 'pr_abstracts';
        $po_table = db_prefix() . 'pr_purchase_orders';
        if ($this->db->table_exists($abstract_table) && !$this->db->field_exists('signatory_preset_id', $abstract_table)) {
            $this->db->query("ALTER TABLE `{$abstract_table}` ADD `signatory_preset_id` INT(11) NULL AFTER `remarks`");
        }
        if ($this->db->table_exists($abstract_table) && !$this->db->field_exists('signatories_json', $abstract_table)) {
            $this->db->query("ALTER TABLE `{$abstract_table}` ADD `signatories_json` LONGTEXT NULL AFTER `signatory_preset_id`");
        }

        if ($this->db->table_exists($po_table) && !$this->db->field_exists('signatories_json', $po_table)) {
            $this->db->query("ALTER TABLE `{$po_table}` ADD `signatories_json` LONGTEXT NULL AFTER `remarks`");
        }

        $document_view_table = db_prefix() . 'pr_document_view_log';
        if ($this->db->table_exists($document_view_table) && !$this->db->field_exists('action', $document_view_table)) {
            $this->db->query("ALTER TABLE `{$document_view_table}` ADD `action` VARCHAR(20) NOT NULL DEFAULT 'view' AFTER `viewer_user_id`");
        }
        if ($this->db->table_exists($document_view_table) && !$this->db->field_exists('document_type', $document_view_table)) {
            $this->db->query("ALTER TABLE `{$document_view_table}` ADD `document_type` VARCHAR(80) NULL AFTER `pr_document_id`");
        }

        $duki_table = db_prefix() . 'pr_document_duki';
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('pr_id', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `pr_id` INT(11) NOT NULL DEFAULT 0 AFTER `pr_document_id`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('document_type', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `document_type` VARCHAR(80) NULL AFTER `pr_id`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('document_reference_id', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `document_reference_id` INT(11) NOT NULL DEFAULT 0 AFTER `document_type`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('signatory_user_id', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `signatory_user_id` INT(11) NULL AFTER `document_reference_id`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('signature_position', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `signature_position` VARCHAR(10) NOT NULL DEFAULT 'below' AFTER `signatory_user_id`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('verification_hash', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `verification_hash` VARCHAR(64) NULL AFTER `duki_label`");
        }
        if ($this->db->table_exists($duki_table) && !$this->db->field_exists('signed_at', $duki_table)) {
            $this->db->query("ALTER TABLE `{$duki_table}` ADD `signed_at` DATETIME NULL AFTER `verification_hash`");
        }

        $this->facade->seed_default_printable_configs();
        $this->facade->seed_default_signatory_presets();
    }


    /**
     * Legacy migration no-op retained for compatibility.
     */
    public function patch_procurement_buyer_stage_roles()
    {
        return false;
    }

    /**
     * Backfills the goods-acceptance step for records that completed PO approval before the step existed.
     */
    public function backfill_goods_acceptance_steps()
    {
        $step_table = db_prefix() . 'pr_workflow_steps';
        if (!$this->db->table_exists($step_table)) {
            return;
        }

        $done_po = $this->db->select('pr_id')
            ->from($step_table)
            ->where('step_code', 'po_approver')
            ->where_in('status', ['completed', 'document_completed'])
            ->get()->result();

        foreach ($done_po as $row) {
            $exists = $this->db->from($step_table)
                ->where('pr_id', $row->pr_id)
                ->where('step_code', 'goods_acceptance')
                ->count_all_results();

            if ($exists > 0) {
                continue;
            }

            $max = $this->db->select_max('step_number')
                ->from($step_table)
                ->where('pr_id', $row->pr_id)
                ->get()->row();

            $next_num = (int) ($max->step_number ?? 0) + 1;

            $this->db->insert($step_table, [
                'pr_id' => $row->pr_id,
                'step_number' => $next_num,
                'step_code' => 'goods_acceptance',
                'step_label' => 'Goods Acceptance & Inventory Documents',
                'role_required' => 'gpso',
                'status' => 'pending',
                'is_optional' => 0,
                'allow_return' => 1,
                'assigned_user_ids' => '',
                'activated_at' => null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
