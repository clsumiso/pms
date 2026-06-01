<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_schema_model extends CI_Model
{
    protected $facade;
    protected static $runtime_schema_bootstrapped = false;
    protected $schema_bootstrap_lock_name = 'procurement_request_runtime_schema_bootstrap';

    /**
     * Attaches the legacy facade while schema responsibilities are being extracted incrementally.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Runs the lightweight runtime bootstrap that keeps schema and seed prerequisites in place.
     */
    public function bootstrap_runtime_schema()
    {
        if (self::$runtime_schema_bootstrapped) {
            return;
        }

        if (!$this->acquire_runtime_schema_lock()) {
            return;
        }

        try {
            $this->ensure_extended_schema();
            $this->ensure_hierarchy_schema();
            $this->ensure_end_user_delegation_schema();
            $this->ensure_performance_indexes();
            $this->seed_procurement_method_blueprints();
            $this->seed_workflow_presets();
            $this->normalize_workflow_preset_targets();
            $this->normalize_legacy_workflow_overrides();
            $this->backfill_goods_acceptance_steps();
            $this->patch_procurement_buyer_stage_roles();
            $this->seed_default_hierarchy_structure();
            $this->backfill_hierarchy_from_procurement_roles();
            self::$runtime_schema_bootstrapped = true;
        } finally {
            $this->release_runtime_schema_lock();
        }
    }

    /**
     * Applies the module's v110 schema and workflow backfill steps.
     */
    public function run_upgrade_110()
    {
        $this->ensure_extended_schema();
        $this->seed_procurement_method_blueprints();
        $this->seed_workflow_presets();
        $this->facade->backfill_legacy_pr_workflow_data();
    }

    /**
     * Applies the module's v120 schema and printable configuration updates.
     */
    public function run_upgrade_120()
    {
        $this->ensure_extended_schema();
        $this->seed_default_printable_configs();
    }

    /**
     * Applies the module's v130 schema updates.
     */
    public function run_upgrade_130()
    {
        $this->ensure_extended_schema();
    }

    /**
     * Applies the module's v140 hierarchy schema and backfill updates.
     */
    public function run_upgrade_140()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
        $this->seed_default_hierarchy_structure();
        $this->backfill_hierarchy_from_procurement_roles();
    }

    /**
     * Applies the module's v150 property-supply and document workspace upgrades.
     */
    public function run_upgrade_150()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
        $this->seed_default_hierarchy_structure();
        $this->backfill_hierarchy_from_procurement_roles();
    }

    /**
     * Applies the module's v160 RFQ role split and hierarchy-permission upgrades.
     */
    public function run_upgrade_160()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
        $this->seed_default_hierarchy_structure();
        $this->backfill_hierarchy_from_procurement_roles();
        $this->patch_procurement_buyer_stage_roles();
        $this->seed_default_rfq_test_staff();
    }

    public function run_upgrade_170()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
    }

    public function run_upgrade_180()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
    }

    public function run_upgrade_190()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
    }

    public function run_upgrade_200()
    {
        $this->ensure_extended_schema();
        $this->ensure_hierarchy_schema();
        $this->ensure_end_user_delegation_schema();
    }

    public function ensure_table_index($table, $index_name, array $columns, $unique = false)
    {
        if (!$this->db->table_exists($table) || empty($columns)) {
            return false;
        }

        $existing = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = " . $this->db->escape($index_name))->result();
        if (!empty($existing)) {
            return true;
        }

        $escaped_columns = array_map(function ($column) {
            return '`' . str_replace('`', '', (string) $column) . '`';
        }, $columns);

        $sql = sprintf(
            'ALTER TABLE `%s` ADD %s `%s` (%s)',
            $table,
            $unique ? 'UNIQUE INDEX' : 'INDEX',
            str_replace('`', '', (string) $index_name),
            implode(', ', $escaped_columns)
        );

        $this->db->query($sql);
        return true;
    }

    protected function ensure_table_column($table, $column, $definition)
    {
        if (!$this->db->table_exists($table) || $this->db->field_exists($column, $table)) {
            return false;
        }

        $this->db->query("ALTER TABLE `{$table}` ADD `{$column}` {$definition}");
        return true;
    }

    protected function acquire_runtime_schema_lock()
    {
        try {
            $row = $this->db->query(
                'SELECT GET_LOCK(' . $this->db->escape($this->schema_bootstrap_lock_name) . ', 0) AS acquired'
            )->row();
            return !empty($row) && (int) ($row->acquired ?? 0) === 1;
        } catch (Throwable $e) {
            log_message('error', 'Failed to acquire procurement request schema bootstrap lock: ' . $e->getMessage());
            return false;
        }
    }

    protected function release_runtime_schema_lock()
    {
        try {
            $this->db->query(
                'SELECT RELEASE_LOCK(' . $this->db->escape($this->schema_bootstrap_lock_name) . ')'
            );
        } catch (Throwable $e) {
            log_message('error', 'Failed to release procurement request schema bootstrap lock: ' . $e->getMessage());
        }
    }

    public function ensure_performance_indexes()
    {
        $this->ensure_table_index(db_prefix() . 'pr_end_user_delegations', 'idx_pr_end_user_delegate_lookup', ['delegate_staff_id', 'status', 'is_active']);
        $this->ensure_table_index(db_prefix() . 'pr_end_user_delegations', 'idx_pr_end_user_delegator_lookup', ['delegator_staff_id', 'status', 'is_active']);
        $this->ensure_table_index(db_prefix() . 'pr_requests', 'idx_pr_requests_staff_created', ['staff_id', 'created_at']);
        $this->ensure_table_index(db_prefix() . 'pr_requests', 'idx_pr_requests_status_created', ['overall_status', 'created_at']);
        $this->ensure_table_index(db_prefix() . 'pr_staff_signatures', 'uidx_pr_staff_signatures_staff_id', ['staff_id'], true);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_steps', 'idx_pr_steps_pr_status_order', ['pr_id', 'status', 'step_number']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_steps', 'idx_pr_steps_status_pr', ['status', 'pr_id']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_steps', 'idx_pr_steps_pr_step_code', ['pr_id', 'step_code']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_step_assignments', 'idx_pr_step_assign_staff_step', ['staff_id', 'workflow_step_id']);
        $this->ensure_table_index(db_prefix() . 'pr_attention_states', 'idx_pr_attention_staff_pr', ['staff_id', 'pr_id']);
        $this->ensure_table_index(db_prefix() . 'pr_rfqs', 'idx_pr_rfqs_pr_status', ['pr_id', 'twg_request_status', 'twg_review_locked']);
        $this->ensure_table_index(db_prefix() . 'pr_rfq_twg_assignments', 'idx_pr_rfq_twg_staff_rfq', ['staff_id', 'rfq_id']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_routes', 'idx_pr_routes_pr_stage', ['pr_id', 'stage_code']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_routes', 'idx_pr_routes_pr_stage_order', ['pr_id', 'stage_order']);
        $this->ensure_table_index(db_prefix() . 'pr_workflow_route_staff', 'idx_pr_route_staff_staff_route', ['staff_id', 'route_id']);
        $this->ensure_table_index(db_prefix() . 'pr_document_signoffs', 'idx_pr_signoffs_pr_document', ['pr_id', 'document_type']);
        $this->ensure_table_index(db_prefix() . 'pr_document_duki', 'idx_pr_duki_lookup', ['pr_id', 'document_type', 'signatory_user_id', 'document_reference_id']);
        $this->ensure_table_index(db_prefix() . 'pr_document_duki', 'idx_pr_duki_code', ['duki_code']);
        $this->ensure_table_index(db_prefix() . 'pr_document_duki', 'idx_pr_duki_verification_hash', ['verification_hash']);
        $this->ensure_table_index(db_prefix() . 'pr_vendors_contacts', 'idx_pr_vendor_contacts_vendor_primary', ['vendor_id', 'is_primary']);
        $this->ensure_table_index(db_prefix() . 'pr_vendor_documents', 'idx_pr_vendor_documents_vendor_requirement', ['vendor_id', 'requirement_id'], true);
        if ($this->db->table_exists(db_prefix() . 'pr_vendor_documents') && $this->db->field_exists('document_name', db_prefix() . 'pr_vendor_documents')) {
            $this->ensure_table_index(db_prefix() . 'pr_vendor_documents', 'idx_pr_vendor_documents_vendor_name', ['vendor_id', 'document_name']);
        }
        $this->ensure_table_index(db_prefix() . 'pr_vendor_document_versions', 'idx_pr_vendor_document_versions_document_current', ['vendor_document_id', 'is_current']);
        $this->ensure_table_index(db_prefix() . 'pr_vendor_quotation_required_documents', 'idx_pr_vendor_quote_req_lookup', ['quotation_id', 'requirement_id']);
        // Hierarchy role resolution — hot path for every page load that resolves workflow actors
        $this->ensure_table_index(db_prefix() . 'pr_staff_office_assignments', 'idx_soa_role_active', ['hierarchy_role_code', 'is_active']);
        // pr_program_offices: office_id-only JOIN (existing UNIQUE is (program_id, office_id) — not usable left-to-right for office_id alone)
        $this->ensure_table_index(db_prefix() . 'pr_program_offices', 'idx_po_office_id', ['office_id']);
        // PPMP approvals: composite for the two COUNT queries per PPMP list row
        $this->ensure_table_index(db_prefix() . 'procurement_ppmp_approvals', 'idx_ppmp_approv_ppmp_stage', ['ppmp_id', 'stage_id']);
        // Procurement roles: director/VP lookups filter by role_type + is_active together
        $this->ensure_table_index(db_prefix() . 'procurement_roles', 'idx_proc_roles_type_active', ['role_type', 'is_active']);
        // PPMP is_submitted filter (pending approval list)
        $this->ensure_table_index(db_prefix() . 'procurement_ppmp', 'idx_ppmp_submitted', ['is_submitted']);
    }

    protected function ensure_end_user_delegation_schema()
    {
        $charset = $this->db->char_set ?? 'utf8mb4';
        $table = db_prefix() . 'pr_end_user_delegations';

        if (!$this->db->table_exists($table)) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `{$table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `delegator_staff_id` INT(11) NOT NULL,
                `delegate_staff_id` INT(11) NOT NULL,
                `status` VARCHAR(30) NOT NULL DEFAULT 'pending',
                `valid_from` DATETIME NULL,
                `valid_until` DATETIME NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `accepted_by_staff_id` INT(11) NULL,
                `accepted_at` DATETIME NULL,
                `revoked_by_staff_id` INT(11) NULL,
                `revoked_at` DATETIME NULL,
                `created_by_staff_id` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};");
        }

        foreach ([
            [db_prefix() . 'procurement_ppmp', 'submitted_by_staff_id', 'INT(11) NULL AFTER `enduser_signed_at`'],
            [db_prefix() . 'procurement_ppmp', 'submitted_on_behalf_of_staff_id', 'INT(11) NULL AFTER `submitted_by_staff_id`'],
            [db_prefix() . 'procurement_ppmp', 'delegation_request_id', 'INT(11) NULL AFTER `submitted_on_behalf_of_staff_id`'],
            [db_prefix() . 'procurement_ppmp_approvals', 'acted_by_staff_id', 'INT(11) NULL AFTER `staff_id`'],
            [db_prefix() . 'procurement_ppmp_approvals', 'on_behalf_of_staff_id', 'INT(11) NULL AFTER `acted_by_staff_id`'],
            [db_prefix() . 'procurement_ppmp_approvals', 'delegation_request_id', 'INT(11) NULL AFTER `on_behalf_of_staff_id`'],
            [db_prefix() . 'pr_requests', 'submitted_by_staff_id', 'INT(11) NULL AFTER `submitted_at`'],
            [db_prefix() . 'pr_requests', 'submitted_on_behalf_of_staff_id', 'INT(11) NULL AFTER `submitted_by_staff_id`'],
            [db_prefix() . 'pr_requests', 'delegation_request_id', 'INT(11) NULL AFTER `submitted_on_behalf_of_staff_id`'],
            [db_prefix() . 'pr_approvals', 'acted_by_staff_id', 'INT(11) NULL AFTER `staff_id`'],
            [db_prefix() . 'pr_approvals', 'on_behalf_of_staff_id', 'INT(11) NULL AFTER `acted_by_staff_id`'],
            [db_prefix() . 'pr_approvals', 'delegation_request_id', 'INT(11) NULL AFTER `on_behalf_of_staff_id`'],
            [db_prefix() . 'pr_document_signoffs', 'acted_by_staff_id', 'INT(11) NULL AFTER `signatory_user_id`'],
            [db_prefix() . 'pr_document_signoffs', 'on_behalf_of_staff_id', 'INT(11) NULL AFTER `acted_by_staff_id`'],
            [db_prefix() . 'pr_document_signoffs', 'delegation_request_id', 'INT(11) NULL AFTER `on_behalf_of_staff_id`'],
        ] as $column_spec) {
            $this->ensure_table_column($column_spec[0], $column_spec[1], $column_spec[2]);
        }
    }

    public function seed_default_printable_configs()
    {
        $config_table = db_prefix() . 'pr_document_type_config';
        $access_table = db_prefix() . 'pr_print_access';
        if (!$this->db->table_exists($config_table) || !$this->db->table_exists($access_table)) {
            return;
        }

        if ((int) $this->db->count_all($config_table) === 0) {
            $defaults = [
                ['pr', 'Purchase Request Form', 1, 10],
                ['rfq', 'Request for Quotation', 1, 20],
                ['abstract', 'Abstract of Quotations', 1, 30],
                ['po', 'Purchase Order', 1, 40],
                ['ors', 'Obligation Request and Status', 0, 50],
                ['bur', 'Budget Utilization Request', 0, 60],
                ['dv', 'Disbursement Voucher', 0, 70],
                ['iar', 'Inspection and Acceptance Report', 0, 80],
                ['ris', 'Requisition and Issue Slip', 0, 90],
            ];

            foreach ($defaults as $row) {
                $this->db->insert($config_table, [
                    'document_type' => $row[0],
                    'label' => $row[1],
                    'is_printable' => $row[2],
                    'sort_order' => $row[3],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        if ((int) $this->db->count_all($access_table) === 0) {
            $defaults = [
                ['pr', 'ROLE_BAC_SEC_ADMIN', null],
                ['rfq', 'ROLE_BAC_SEC_ADMIN', null],
                ['abstract', 'ROLE_BAC_SEC_ADMIN', null],
                ['po', 'ROLE_BAC_SEC_ADMIN', null],
                ['pr', 'ROLE_BAC_SECRETARIAT', null],
                ['rfq', 'ROLE_BAC_SECRETARIAT', null],
                ['abstract', 'ROLE_BAC_SECRETARIAT', null],
                ['po', 'ROLE_BAC_SECRETARIAT', null],
            ];

            foreach ($defaults as $row) {
                $this->db->insert($access_table, [
                    'document_type' => $row[0],
                    'role_code' => $row[1],
                    'user_id' => $row[2],
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function seed_default_signatory_presets()
    {
        $rfq_table = db_prefix() . 'pr_rfq_signatory_presets';
        $abstract_table = db_prefix() . 'pr_abstract_signatory_presets';
        if (!$this->db->table_exists($rfq_table) || !$this->db->table_exists($abstract_table)) {
            return;
        }

        if ((int) $this->db->count_all($rfq_table) === 0) {
            $this->db->insert($rfq_table, [
                'preset_name' => 'Default RFQ Signatories',
                'signatories_json' => json_encode([
                    ['role_code' => 'ROLE_BAC_SECRETARIAT', 'slot_label' => 'Procurement / BAC Secretariat'],
                ]),
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if ((int) $this->db->count_all($abstract_table) === 0) {
            $defaults = [
                [
                    'preset_name' => 'Procurement Division Abstract',
                    'abstract_type' => 'procurement_division',
                    'signatories_json' => json_encode([
                        ['role_code' => 'ROLE_BAC_SECRETARIAT', 'slot_label' => 'Prepared By'],
                        ['role_code' => 'ROLE_APPROVING_OFFICIAL', 'slot_label' => 'Reviewed By'],
                        ['role_code' => 'ROLE_VP_ADMIN', 'slot_label' => 'Approved By'],
                    ]),
                ],
                [
                    'preset_name' => 'Department Abstract',
                    'abstract_type' => 'department',
                    'signatories_json' => json_encode([
                        ['role_code' => 'ROLE_BAC_SECRETARIAT', 'slot_label' => 'Prepared By'],
                        ['role_code' => 'ROLE_APPROVING_OFFICIAL', 'slot_label' => 'Recommended By'],
                        ['role_code' => 'ROLE_PRESIDENT', 'slot_label' => 'Approved By'],
                    ]),
                ],
            ];

            foreach ($defaults as $row) {
                $this->db->insert($abstract_table, [
                    'preset_name' => $row['preset_name'],
                    'abstract_type' => $row['abstract_type'],
                    'signatories_json' => $row['signatories_json'],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function normalize_workflow_preset_targets()
    {
        $table = db_prefix() . 'pr_workflow_preset_stage_assignments';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $rows = $this->db->select('i.id, i.stage_code, i.assigned_staff_id, i.target_staff_id, i.target_capability, i.target_hierarchy_role_code, i.target_office_id, i.resolution_mode, p.method_code, ms.assigned_role', false)
            ->from($table . ' i')
            ->join(db_prefix() . 'pr_workflow_presets p', 'p.id = i.preset_id', 'left')
            ->join(db_prefix() . 'pr_method_stages ms', 'ms.method_code = p.method_code AND ms.stage_code = i.stage_code', 'left')
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $update = [];
            $capability = trim((string) ($row->target_capability ?? ''));
            if ($capability === '' && !empty($row->assigned_role)) {
                $update['target_capability'] = $this->facade->map_stage_role_to_hierarchy_capability((string) $row->assigned_role);
            }

            $target_role_code = trim((string) ($row->target_hierarchy_role_code ?? ''));
            if ((string) ($row->stage_code ?? '') === 'rfq_creation' && $target_role_code === 'focal_person') {
                $update['target_hierarchy_role_code'] = null;
                $target_role_code = '';
            }
            if ((string) ($row->stage_code ?? '') === 'internal_audit' && $target_role_code === 'office_head') {
                $update['target_hierarchy_role_code'] = null;
                $target_role_code = '';
            }
            if ($target_role_code === '' && !empty($row->assigned_role) && (string) ($row->stage_code ?? '') !== 'rfq_creation') {
                $default_target_role = $this->facade->map_stage_role_to_default_hierarchy_role_code((string) $row->assigned_role, (string) ($row->stage_code ?? ''));
                if ($default_target_role !== '') {
                    $update['target_hierarchy_role_code'] = $default_target_role;
                }
            }

            if ((int) ($row->target_office_id ?? 0) <= 0 && !empty($row->assigned_role)) {
                $default_office_key = $this->facade->map_stage_role_to_default_office_key((string) $row->assigned_role, (string) ($row->stage_code ?? ''));
                if ($default_office_key !== '') {
                    $default_office_id = $this->facade->find_hierarchy_office_id_by_key($default_office_key);
                    if ($default_office_id > 0) {
                        $update['target_office_id'] = $default_office_id;
                    }
                }
            }

            if (!empty($row->assigned_staff_id) && empty($row->target_staff_id)) {
                $update['target_staff_id'] = (int) $row->assigned_staff_id;
            }

            $resolution_mode = trim((string) ($row->resolution_mode ?? ''));
            if ($resolution_mode === '' || $resolution_mode === 'auto') {
                if (!empty($row->assigned_staff_id)) {
                    $update['resolution_mode'] = 'manual_override';
                } else {
                    $update['resolution_mode'] = 'auto';
                }
            }

            if (!empty($update)) {
                $this->db->where('id', (int) $row->id)->update($table, $update);
            }
        }
    }

    public function normalize_legacy_workflow_overrides()
    {
        $preset_table = db_prefix() . 'pr_workflow_preset_stage_assignments';
        $route_table = db_prefix() . 'pr_workflow_routes';
        $route_staff_table = db_prefix() . 'pr_workflow_route_staff';

        $did_change = false;

        if ($this->db->table_exists($preset_table)) {
            $duplicate_manual_rows = $this->db->query(
                "SELECT manual.id
                 FROM `{$preset_table}` manual
                 INNER JOIN `{$preset_table}` auto
                    ON auto.preset_id = manual.preset_id
                   AND auto.stage_code = manual.stage_code
                   AND auto.id <> manual.id
                 WHERE manual.stage_code = 'rfq_creation'
                   AND manual.resolution_mode = 'manual_override'
                   AND auto.resolution_mode = 'auto'
                   AND COALESCE(manual.assigned_staff_id, 0) > 0
                   AND COALESCE(manual.target_staff_id, manual.assigned_staff_id) = manual.assigned_staff_id"
            )->result_object();

            if (!empty($duplicate_manual_rows)) {
                $preset_ids = array_map(function ($row) {
                    return (int) $row->id;
                }, $duplicate_manual_rows);
                $this->db->where_in('id', $preset_ids)->delete($preset_table);
                $did_change = true;
            }
        }

        if ($this->db->table_exists($route_table)) {
            $legacy_routes = $this->db->select('id, pr_id')
                ->from($route_table)
                ->where('stage_code', 'rfq_creation')
                ->where('resolution_mode', 'manual_override')
                ->group_start()
                    ->where('target_staff_id IS NULL', null, false)
                    ->or_where('target_staff_id', 0)
                ->group_end()
                ->where('target_hierarchy_role_code', 'focal_person')
                ->get()
                ->result_object();

            if (!empty($legacy_routes)) {
                $route_ids = array_map(function ($row) {
                    return (int) $row->id;
                }, $legacy_routes);

                $this->db->where_in('id', $route_ids)->update($route_table, [
                    'resolution_mode' => 'auto',
                    'assigned_staff_id' => null,
                ]);

                if ($this->db->table_exists($route_staff_table)) {
                    $this->db->where_in('workflow_route_id', $route_ids)->delete($route_staff_table);
                }

                $did_change = true;
            }

            foreach ([
                ['stage_code' => 'rfq_creation', 'target_hierarchy_role_code' => 'focal_person'],
                ['stage_code' => 'internal_audit', 'target_hierarchy_role_code' => 'office_head'],
            ] as $legacy_target) {
                $this->db->where('stage_code', $legacy_target['stage_code'])
                    ->where('target_hierarchy_role_code', $legacy_target['target_hierarchy_role_code'])
                    ->group_start()
                        ->where('target_staff_id IS NULL', null, false)
                        ->or_where('target_staff_id', 0)
                    ->group_end()
                    ->update($route_table, ['target_hierarchy_role_code' => null]);

                if ($this->db->affected_rows() > 0) {
                    $did_change = true;
                }
            }
        }

        if ($did_change) {
            $this->facade->hierarchy_bridge_refresh_all_incomplete_pr_route_assignments();
        }
    }

    /**
     * Creates and updates the hierarchy-supporting tables used by routing, signatory resolution, and admin maintenance.
     */
    public function ensure_hierarchy_schema()
    {
        $queries = [
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_programs` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `program_code` VARCHAR(100) NOT NULL,
                `program_name` VARCHAR(255) NOT NULL,
                `parent_program_id` INT(11) NULL,
                `description` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `parent_program_id` (`parent_program_id`),
                UNIQUE KEY `program_code` (`program_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_hierarchy_roles` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `role_code` VARCHAR(100) NOT NULL,
                `role_label` VARCHAR(255) NOT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                PRIMARY KEY (`id`),
                UNIQUE KEY `role_code` (`role_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_offices` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `office_key` VARCHAR(120) NULL,
                `office_code` VARCHAR(3) NULL,
                `office_name` VARCHAR(255) NOT NULL,
                `department_id` INT(11) NULL,
                `description` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `department_id` (`department_id`),
                KEY `office_key` (`office_key`),
                UNIQUE KEY `office_code` (`office_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_program_offices` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `program_id` INT(11) NOT NULL,
                `office_id` INT(11) NOT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `program_office_unique` (`program_id`,`office_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_staff_office_assignments` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `staff_id` INT(11) NOT NULL,
                `office_id` INT(11) NOT NULL,
                `hierarchy_role_code` VARCHAR(100) NOT NULL,
                `custom_title` VARCHAR(255) NULL,
                `reports_to_staff_id` INT(11) NULL,
                `effective_from` DATE NULL,
                `effective_to` DATE NULL,
                `can_process_ppmp` TINYINT(1) NOT NULL DEFAULT 1,
                `can_process_pr` TINYINT(1) NOT NULL DEFAULT 1,
                `can_approve_ppmp` TINYINT(1) NOT NULL DEFAULT 1,
                `can_approve_pr` TINYINT(1) NOT NULL DEFAULT 1,
                `can_sign_documents` TINYINT(1) NOT NULL DEFAULT 1,
                `can_be_requestor` TINYINT(1) NOT NULL DEFAULT 1,
                `force_requestor_signing` TINYINT(1) NOT NULL DEFAULT 1,
                `can_access_rfq_workspace` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `notes` TEXT NULL,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `staff_id` (`staff_id`),
                KEY `office_id` (`office_id`),
                KEY `hierarchy_role_code` (`hierarchy_role_code`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_hierarchy_overrides` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `override_label` VARCHAR(255) NOT NULL,
                `role_code` VARCHAR(100) NOT NULL,
                `program_id` INT(11) NULL,
                `office_id` INT(11) NULL,
                `department_id` INT(11) NULL,
                `document_type` VARCHAR(100) NOT NULL DEFAULT '',
                `step_code` VARCHAR(100) NOT NULL DEFAULT '',
                `min_abc` DECIMAL(15,2) NULL,
                `max_abc` DECIMAL(15,2) NULL,
                `target_staff_id` INT(11) NULL,
                `target_hierarchy_role_code` VARCHAR(100) NOT NULL DEFAULT '',
                `notes` TEXT NULL,
                `sort_order` INT(11) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `created_at` DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL,
                PRIMARY KEY (`id`),
                KEY `role_code` (`role_code`),
                KEY `program_id` (`program_id`),
                KEY `office_id` (`office_id`),
                KEY `department_id` (`department_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
        ];

        foreach ($queries as $query) {
            $this->db->query($query);
        }

        $program_table = db_prefix() . 'pr_programs';
        if ($this->db->table_exists($program_table) && !$this->db->field_exists('parent_program_id', $program_table)) {
            $this->db->query("ALTER TABLE `{$program_table}` ADD `parent_program_id` INT(11) NULL AFTER `program_name`");
            $this->db->query("ALTER TABLE `{$program_table}` ADD KEY `parent_program_id` (`parent_program_id`)");
        }

        $office_table = db_prefix() . 'pr_offices';
        if ($this->db->table_exists($office_table) && !$this->db->field_exists('office_code', $office_table)) {
            $this->db->query("ALTER TABLE `{$office_table}` ADD `office_code` VARCHAR(3) NULL AFTER `office_key`");
        }
        $this->ensure_table_index($office_table, 'office_code', ['office_code'], true);

        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $assignment_fields = [
            'can_process_ppmp' => "ALTER TABLE `{$assignment_table}` ADD `can_process_ppmp` TINYINT(1) NOT NULL DEFAULT 1 AFTER `effective_to`",
            'can_process_pr' => "ALTER TABLE `{$assignment_table}` ADD `can_process_pr` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_process_ppmp`",
            'can_approve_ppmp' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_ppmp` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_process_pr`",
            'can_approve_pr' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_pr` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_approve_ppmp`",
            'can_sign_documents' => "ALTER TABLE `{$assignment_table}` ADD `can_sign_documents` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_approve_pr`",
            'can_be_requestor' => "ALTER TABLE `{$assignment_table}` ADD `can_be_requestor` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_sign_documents`",
            'force_requestor_signing' => "ALTER TABLE `{$assignment_table}` ADD `force_requestor_signing` TINYINT(1) NOT NULL DEFAULT 1 AFTER `can_be_requestor`",
            'can_access_rfq_workspace' => "ALTER TABLE `{$assignment_table}` ADD `can_access_rfq_workspace` TINYINT(1) NOT NULL DEFAULT 0 AFTER `force_requestor_signing`",
            'can_create_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_create_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_access_rfq_workspace`",
            'can_approve_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_approve_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_create_purchase_order`",
            'can_view_purchase_order' => "ALTER TABLE `{$assignment_table}` ADD `can_view_purchase_order` TINYINT(1) NOT NULL DEFAULT 0 AFTER `can_approve_purchase_order`",
            'rfq_tab_permissions_json' => "ALTER TABLE `{$assignment_table}` ADD `rfq_tab_permissions_json` LONGTEXT NULL AFTER `can_view_purchase_order`",
            'rfq_action_permissions_json' => "ALTER TABLE `{$assignment_table}` ADD `rfq_action_permissions_json` LONGTEXT NULL AFTER `rfq_tab_permissions_json`",
        ];
        if ($this->db->table_exists($assignment_table)) {
            foreach ($assignment_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $assignment_table)) {
                    $this->db->query($alter_query);
                }
            }

            $this->db->query("UPDATE `{$assignment_table}` a
                INNER JOIN `" . db_prefix() . "pr_offices` o ON o.id = a.office_id
                SET a.can_create_purchase_order = 1,
                    a.can_view_purchase_order = 1
                WHERE a.can_create_purchase_order = 0
                  AND a.can_view_purchase_order = 0
                  AND (
                    o.office_key IN ('procurement_office', 'bac_secretariat')
                    OR o.office_name LIKE '%Procurement%'
                    OR o.office_name LIKE '%BAC Secretariat%'
                  )");

            $this->db->query("UPDATE `{$assignment_table}` a
                INNER JOIN `" . db_prefix() . "pr_offices` o ON o.id = a.office_id
                SET a.can_approve_purchase_order = 1,
                    a.can_view_purchase_order = 1
                WHERE a.can_approve_purchase_order = 0
                  AND a.can_view_purchase_order = 0
                  AND (
                    o.office_key = 'accounting_office'
                    OR o.office_name LIKE '%Accounting%'
                  )");
        }

        $preset_stage_table = db_prefix() . 'pr_workflow_preset_stage_assignments';
        $preset_stage_fields = [
            'target_program_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_program_id` INT(11) NULL AFTER `assigned_vendor_id`",
            'target_office_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_office_id` INT(11) NULL AFTER `target_program_id`",
            'target_hierarchy_role_code' => "ALTER TABLE `{$preset_stage_table}` ADD `target_hierarchy_role_code` VARCHAR(80) NULL AFTER `target_office_id`",
            'target_capability' => "ALTER TABLE `{$preset_stage_table}` ADD `target_capability` VARCHAR(50) NULL AFTER `target_hierarchy_role_code`",
            'resolution_mode' => "ALTER TABLE `{$preset_stage_table}` ADD `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto' AFTER `target_capability`",
            'target_staff_id' => "ALTER TABLE `{$preset_stage_table}` ADD `target_staff_id` INT(11) NULL AFTER `resolution_mode`",
        ];
        if ($this->db->table_exists($preset_stage_table)) {
            foreach ($preset_stage_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $preset_stage_table)) {
                    $this->db->query($alter_query);
                }
            }
        }

        $route_table = db_prefix() . 'pr_workflow_routes';
        $route_fields = [
            'target_program_id' => "ALTER TABLE `{$route_table}` ADD `target_program_id` INT(11) NULL AFTER `assigned_vendor_id`",
            'target_office_id' => "ALTER TABLE `{$route_table}` ADD `target_office_id` INT(11) NULL AFTER `target_program_id`",
            'target_hierarchy_role_code' => "ALTER TABLE `{$route_table}` ADD `target_hierarchy_role_code` VARCHAR(80) NULL AFTER `target_office_id`",
            'target_capability' => "ALTER TABLE `{$route_table}` ADD `target_capability` VARCHAR(50) NULL AFTER `target_hierarchy_role_code`",
            'resolution_mode' => "ALTER TABLE `{$route_table}` ADD `resolution_mode` VARCHAR(50) NOT NULL DEFAULT 'auto' AFTER `target_capability`",
            'target_staff_id' => "ALTER TABLE `{$route_table}` ADD `target_staff_id` INT(11) NULL AFTER `resolution_mode`",
            'resolution_source' => "ALTER TABLE `{$route_table}` ADD `resolution_source` VARCHAR(80) NULL AFTER `target_staff_id`",
            'resolution_note' => "ALTER TABLE `{$route_table}` ADD `resolution_note` TEXT NULL AFTER `resolution_source`",
        ];
        if ($this->db->table_exists($route_table)) {
            foreach ($route_fields as $field => $alter_query) {
                if (!$this->db->field_exists($field, $route_table)) {
                    $this->db->query($alter_query);
                }
            }
        }

        $request_flag_table = db_prefix() . 'pr_request_flags';
        $request_flag_charset = $this->db->char_set ?: 'utf8mb4';
        if (!$this->db->table_exists($request_flag_table)) {
            $this->db->query("CREATE TABLE IF NOT EXISTS `{$request_flag_table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `pr_id` INT(11) NOT NULL,
                `staff_id` INT(11) NOT NULL,
                `flag_key` VARCHAR(120) NOT NULL,
                `flag_value` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_staff_flag_key` (`pr_id`,`staff_id`,`flag_key`),
                KEY `staff_id` (`staff_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$request_flag_charset};");
        }
    }

    public function seed_default_hierarchy_structure()
    {
        $programs = [
            ['GASS', 'GASS PROGRAM', 'General Administration and Support Services', 10],
            ['ACADEMIC', 'ACADEMIC', 'Academic program hierarchy', 20],
            ['UBAC', 'UBAC', 'University President / UBAC hierarchy', 30],
            ['VPAA', 'VPAA', 'Business affairs hierarchy', 40],
            ['RIE', 'RESEARCH INNOVATION AND EXTENSION', 'Research, innovation, and extension hierarchy', 50],
        ];
        foreach ($programs as $program) {
            if (!$this->db->where('program_code', $program[0])->count_all_results(db_prefix() . 'pr_programs')) {
                $this->db->insert(db_prefix() . 'pr_programs', [
                    'program_code' => $program[0],
                    'program_name' => $program[1],
                    'description' => $program[2],
                    'sort_order' => $program[3],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $ubac_program_id = (int) $this->db->select('id')->from(db_prefix() . 'pr_programs')->where('program_code', 'UBAC')->get()->row('id');
        if ($ubac_program_id > 0) {
            $this->db->where_in('program_code', ['GASS', 'ACADEMIC', 'VPAA', 'RIE'])
                ->where('(parent_program_id IS NULL OR parent_program_id = 0)', null, false)
                ->update(db_prefix() . 'pr_programs', ['parent_program_id' => $ubac_program_id]);
        }

        $roles = [
            ['staff', 'Staff', 10],
            ['buyer', 'Buyer', 15],
            ['buyers_clerk', 'Buyers Clerk', 18],
            ['focal_person', 'Focal Person', 20],
            ['office_head', 'Office Head', 30],
            ['director', 'Dean / Director', 40],
            ['vp_program', 'Vice President / Program Lead', 50],
            ['president', 'University President', 60],
            ['twg', 'Technical Working Group', 65],
            ['twg_member', 'Technical Working Group Member', 68],
            ['technical_inspector', 'TWG Technical Inspector', 70],
            ['property_inspector', 'Property Inspector', 80],
            ['chief_property_supply', 'Chief of Property and Supply', 90],
            ['warehouse_custodian', 'Warehouse Custodian', 100],
            ['receiving_personnel', 'Receiving Personnel', 110],
        ];
        foreach ($roles as $role) {
            if (!$this->db->where('role_code', $role[0])->count_all_results(db_prefix() . 'pr_hierarchy_roles')) {
                $this->db->insert(db_prefix() . 'pr_hierarchy_roles', [
                    'role_code' => $role[0],
                    'role_label' => $role[1],
                    'sort_order' => $role[2],
                    'is_active' => 1,
                ]);
            }
        }

        $program_ids = [];
        foreach ($this->facade->get_hierarchy_programs() as $program) {
            $program_ids[$program->program_code] = (int) $program->id;
        }

        $offices = [
            ['administrative_services_office', 'Administrative Services Office', $this->facade->find_procurement_department_id_by_name('Administrative Services'), ['GASS'], 10],
            ['procurement_office', 'Procurement Office', $this->facade->find_procurement_department_id_by_name('Procurement'), ['GASS'], 20],
            ['bac_secretariat_office', 'BAC Secretariat Office', $this->facade->find_procurement_department_id_by_name('BAC Secretariat'), ['GASS'], 30],
            ['accounting_office', 'Accounting Office', $this->facade->find_procurement_department_id_by_name('Accounting'), ['GASS'], 40],
            ['budget_office', 'Budget Office', $this->facade->find_procurement_department_id_by_name('Budget'), ['GASS'], 50],
            ['office_of_the_university_president', 'Office of the University President', $this->facade->find_procurement_department_id_by_name('University President'), ['UBAC'], 60],
            ['property_supply_division', 'Property and Supply Division', $this->facade->find_procurement_department_id_by_name('Property and Supply Division'), ['GASS'], 70],
        ];

        foreach ($offices as $office) {
            $existing = $this->db->where('office_key', $office[0])->get(db_prefix() . 'pr_offices')->row_object();
            if ($existing) {
                $office_id = (int) $existing->id;
            } else {
                $this->db->insert(db_prefix() . 'pr_offices', [
                    'office_key' => $office[0],
                    'office_name' => $office[1],
                    'department_id' => $office[2] ?: null,
                    'sort_order' => $office[4],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $office_id = (int) $this->db->insert_id();
            }

            $program_ids_for_office = [];
            foreach ($office[3] as $program_code) {
                if (!empty($program_ids[$program_code])) {
                    $program_ids_for_office[] = (int) $program_ids[$program_code];
                }
            }
            $this->facade->sync_hierarchy_office_programs($office_id, $program_ids_for_office);
        }

        $seed_staff = [
            ['Cheryl', 'Ramos', 'administrative_services_office', 'director', 'Director, Administrative Services'],
            ['Ariel', 'Mactal', 'administrative_services_office', 'vp_program', 'VP for Administration'],
            ['Ravelina', 'Velasco', 'office_of_the_university_president', 'vp_program', 'VP for Academic Affairs'],
            ['Evaristo', 'Abella', 'office_of_the_university_president', 'president', 'University President'],
            ['Karenina', 'Romualdo', 'office_of_the_university_president', 'vp_program', 'VP for Business Affairs'],
            ['Emmanuel', 'Cruz', 'office_of_the_university_president', 'vp_program', 'VP for Research, Innovation and Extension'],
            ['Ronnie', 'Gutierrez', 'procurement_office', 'office_head', 'Chief of Procurement'],
            ['Ronnie', 'Gutierrez', 'bac_secretariat_office', 'office_head', 'Chief of Procurement'],
            ['Jonjon', 'Licudan', 'procurement_office', 'focal_person', 'Procurement Office Focal Person'],
            ['Raymond', 'Gelacio', 'bac_secretariat_office', 'focal_person', 'BAC Secretariat Office Focal Person'],
            ['Terry', 'Inspector', 'property_supply_division', 'technical_inspector', 'TWG Technical Inspector'],
            ['Paula', 'Inspector', 'property_supply_division', 'property_inspector', 'Property Inspector'],
            ['Carlos', 'Supply', 'property_supply_division', 'chief_property_supply', 'Chief of Property and Supply'],
            ['Wendy', 'Custodian', 'property_supply_division', 'warehouse_custodian', 'Warehouse Custodian'],
            ['Rex', 'Receiver', 'property_supply_division', 'receiving_personnel', 'Receiving Personnel'],
        ];

        $this->ensure_property_supply_test_staff();

        foreach ($seed_staff as $seed_row) {
            $staff_id = $this->facade->find_staff_id_by_name($seed_row[0], $seed_row[1]);
            $office_id = $this->facade->find_hierarchy_office_id_by_key($seed_row[2]);
            if ($staff_id <= 0 || $office_id <= 0) {
                continue;
            }

            $exists = $this->db->where('staff_id', $staff_id)
                ->where('office_id', $office_id)
                ->where('hierarchy_role_code', $seed_row[3])
                ->count_all_results(db_prefix() . 'pr_staff_office_assignments');
            if ($exists) {
                continue;
            }

            $this->db->insert(db_prefix() . 'pr_staff_office_assignments', [
                'staff_id' => $staff_id,
                'office_id' => $office_id,
                'hierarchy_role_code' => $seed_row[3],
                'custom_title' => $seed_row[4],
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        $gass_program_id = (int) ($program_ids['GASS'] ?? 0);
        $admin_services_office_id = $this->facade->find_hierarchy_office_id_by_key('administrative_services_office');
        $vp_admin_id = $this->facade->find_staff_id_by_name('Ariel', 'Mactal');
        $director_admin_id = $this->facade->find_staff_id_by_name('Cheryl', 'Ramos');

        $override_rows = [
            ['GASS Below 50k Approving Official', 'ROLE_APPROVING_OFFICIAL', $gass_program_id, $admin_services_office_id, null, '', '', 0, 49999.99, $director_admin_id, '', 10],
            ['GASS 50k Above VP Signer', 'ROLE_VP_ADMIN', $gass_program_id, $admin_services_office_id, null, '', '', 50000, null, $vp_admin_id, '', 20],
        ];
        foreach ($override_rows as $override) {
            if (!$this->db->where('override_label', $override[0])->count_all_results(db_prefix() . 'pr_hierarchy_overrides')) {
                $this->db->insert(db_prefix() . 'pr_hierarchy_overrides', [
                    'override_label' => $override[0],
                    'role_code' => $override[1],
                    'program_id' => $override[2] ?: null,
                    'office_id' => $override[3] ?: null,
                    'department_id' => $override[4] ?: null,
                    'document_type' => $override[5],
                    'step_code' => $override[6],
                    'min_abc' => $override[7],
                    'max_abc' => $override[8],
                    'target_staff_id' => $override[9] ?: null,
                    'target_hierarchy_role_code' => $override[10],
                    'sort_order' => $override[11],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    protected function seed_default_rfq_test_staff()
    {
        $staff_table = db_prefix() . 'staff';
        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($staff_table) || !$this->db->table_exists($assignment_table)) {
            return;
        }

        $procurement_office_id = (int) $this->db->select('id')
            ->from(db_prefix() . 'pr_offices')
            ->where('office_key', 'procurement_office')
            ->get()
            ->row('id');
        if ($procurement_office_id <= 0) {
            return;
        }

        $defaults = [
            [
                'email' => 'buyer.rfq.demo@example.com',
                'firstname' => 'RFQ',
                'lastname' => 'Buyer Demo',
                'role_code' => 'buyer',
            ],
            [
                'email' => 'buyersclerk.rfq.demo@example.com',
                'firstname' => 'RFQ',
                'lastname' => 'Buyers Clerk Demo',
                'role_code' => 'buyers_clerk',
            ],
        ];

        foreach ($defaults as $default_staff) {
            $staff_id = (int) $this->db->select('staffid')
                ->from($staff_table)
                ->where('email', $default_staff['email'])
                ->get()
                ->row('staffid');

            if ($staff_id <= 0) {
                $payload = [];
                $field_map = [
                    'firstname' => $default_staff['firstname'],
                    'lastname' => $default_staff['lastname'],
                    'email' => $default_staff['email'],
                    'password' => password_hash('Password123!', PASSWORD_BCRYPT),
                    'datecreated' => date('Y-m-d H:i:s'),
                    'last_password_change' => date('Y-m-d H:i:s'),
                    'active' => 1,
                    'admin' => 0,
                    'role' => 0,
                    'phonenumber' => '',
                    'job_title' => ucfirst(str_replace('_', ' ', $default_staff['role_code'])),
                    'default_language' => 'english',
                    'email_signature' => '',
                    'direction' => 'ltr',
                    'is_not_staff' => 0,
                    'hourly_rate' => 0,
                    'two_factor_auth_enabled' => 0,
                ];
                foreach ($field_map as $field => $value) {
                    if ($this->db->field_exists($field, $staff_table)) {
                        $payload[$field] = $value;
                    }
                }

                if (!empty($payload)) {
                    $this->db->insert($staff_table, $payload);
                    $staff_id = (int) $this->db->insert_id();
                }
            }

            if ($staff_id <= 0) {
                continue;
            }

            $exists = (int) $this->db->from($assignment_table)
                ->where('staff_id', $staff_id)
                ->where('office_id', $procurement_office_id)
                ->where('hierarchy_role_code', $default_staff['role_code'])
                ->count_all_results() > 0;
            if (!$exists) {
                $this->facade->save_hierarchy_assignment([
                    'staff_id' => $staff_id,
                    'office_id' => $procurement_office_id,
                    'hierarchy_role_code' => $default_staff['role_code'],
                    'can_process_pr' => 1,
                    'can_process_ppmp' => 0,
                    'can_approve_pr' => 0,
                    'can_approve_ppmp' => 0,
                    'can_sign_documents' => 0,
                    'can_be_requestor' => 0,
                    'force_requestor_signing' => 0,
                    'is_active' => 1,
                ]);
            }
        }
    }

    protected function ensure_property_supply_test_staff()
    {
        $accounts = [
            ['email' => 'mock.techinspector@clsu.local', 'firstname' => 'Terry', 'lastname' => 'Inspector', 'position' => 'TWG Technical Inspector'],
            ['email' => 'mock.propertyinspector@clsu.local', 'firstname' => 'Paula', 'lastname' => 'Inspector', 'position' => 'Property Inspector'],
            ['email' => 'mock.chiefpropertysupply@clsu.local', 'firstname' => 'Carlos', 'lastname' => 'Supply', 'position' => 'Chief of Property and Supply'],
            ['email' => 'mock.warehousecustodian@clsu.local', 'firstname' => 'Wendy', 'lastname' => 'Custodian', 'position' => 'Warehouse Custodian'],
            ['email' => 'mock.receivingpersonnel@clsu.local', 'firstname' => 'Rex', 'lastname' => 'Receiver', 'position' => 'Receiving Personnel'],
        ];

        foreach ($accounts as $account) {
            $this->ensure_test_staff_account($account);
        }
    }

    protected function ensure_test_staff_account(array $account)
    {
        $staff_table = db_prefix() . 'staff';
        if (!$this->db->table_exists($staff_table)) {
            return 0;
        }

        $email = trim((string) ($account['email'] ?? ''));
        if ($email === '') {
            return 0;
        }

        $existing = $this->db->where('email', $email)->get($staff_table)->row();
        $password_hash = function_exists('app_hash_password')
            ? app_hash_password('Procurement123!')
            : password_hash('Procurement123!', PASSWORD_BCRYPT);
        $slug_source = trim((string) ($account['firstname'] ?? '') . ' ' . (string) ($account['lastname'] ?? ''));
        $slug = function_exists('slug_it')
            ? slug_it($slug_source !== '' ? $slug_source : $email)
            : strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $slug_source !== '' ? $slug_source : $email), '-'));

        $payload = [
            'firstname' => trim((string) ($account['firstname'] ?? '')),
            'lastname' => trim((string) ($account['lastname'] ?? '')),
            'password' => $password_hash,
            'active' => 1,
            'admin' => 0,
            'is_not_staff' => 0,
            'media_path_slug' => $slug,
        ];
        if ($this->db->field_exists('position', $staff_table)) {
            $payload['position'] = trim((string) ($account['position'] ?? ''));
        }
        if ($this->db->field_exists('default_language', $staff_table)) {
            $payload['default_language'] = 'english';
        }
        if ($this->db->field_exists('direction', $staff_table)) {
            $payload['direction'] = 'ltr';
        }
        if ($this->db->field_exists('hourly_rate', $staff_table)) {
            $payload['hourly_rate'] = 0;
        }

        if ($existing) {
            $this->db->where('staffid', (int) $existing->staffid)->update($staff_table, $payload);
            return (int) $existing->staffid;
        }

        $payload['email'] = $email;
        if ($this->db->field_exists('datecreated', $staff_table)) {
            $payload['datecreated'] = date('Y-m-d H:i:s');
        }

        $this->db->insert($staff_table, $payload);
        return (int) $this->db->insert_id();
    }

    public function backfill_hierarchy_from_procurement_roles()
    {
        $table = db_prefix() . 'procurement_roles';
        if (!$this->db->table_exists($table)) {
            return;
        }

        $rows = $this->db->where('is_active', 1)->get($table)->result_object();
        foreach ($rows as $row) {
            $assignment = [
                'staff_id' => (int) $row->staff_id,
                'office_id' => $this->facade->resolve_backfill_office_id($row),
                'hierarchy_role_code' => $this->facade->map_procurement_role_to_hierarchy_role((string) $row->role_type),
                'custom_title' => ucwords(str_replace('_', ' ', (string) $row->role_type)),
                'reports_to_staff_id' => null,
                'is_active' => 1,
            ];

            if ($assignment['office_id'] <= 0 || $assignment['hierarchy_role_code'] === '') {
                continue;
            }

            $exists = $this->db->where('staff_id', $assignment['staff_id'])
                ->where('office_id', $assignment['office_id'])
                ->where('hierarchy_role_code', $assignment['hierarchy_role_code'])
                ->count_all_results(db_prefix() . 'pr_staff_office_assignments');
            if ($exists > 0) {
                continue;
            }

            $assignment['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert(db_prefix() . 'pr_staff_office_assignments', $assignment);
        }
    }

    /**
     * Creates and upgrades the expanded PR/RFQ/document schema introduced by the workflow refactor.
     */
    public function ensure_extended_schema()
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
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendors_contacts` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `vendor_id` INT(11) NOT NULL,
                `contact_name` VARCHAR(255) NOT NULL,
                `position_title` VARCHAR(255) NULL,
                `email` VARCHAR(255) NULL,
                `contact_number` VARCHAR(100) NULL,
                `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `notes` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `vendor_id` (`vendor_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_documents` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `vendor_id` INT(11) NOT NULL,
                `requirement_id` INT(11) NULL,
                `document_name` VARCHAR(255) NULL,
                `has_registration_date` TINYINT(1) NOT NULL DEFAULT 0,
                `has_expiration_date` TINYINT(1) NOT NULL DEFAULT 0,
                `registration_date` DATE NULL,
                `expiration_date` DATE NULL,
                `remarks` TEXT NULL,
                `is_active` TINYINT(1) NOT NULL DEFAULT 1,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                `deleted_at` DATETIME NULL,
                `deleted_by` INT(11) NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `vendor_requirement_unique` (`vendor_id`,`requirement_id`),
                KEY `requirement_id` (`requirement_id`),
                KEY `document_name` (`document_name`)
            ) ENGINE=InnoDB DEFAULT CHARSET={$charset};",
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_document_versions` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `vendor_document_id` INT(11) NOT NULL,
                `version_no` INT(11) NOT NULL DEFAULT 1,
                `file_name` VARCHAR(255) NOT NULL,
                `stored_name` VARCHAR(255) NOT NULL,
                `file_path` TEXT NOT NULL,
                `mime_type` VARCHAR(150) NULL,
                `registration_date` DATE NULL,
                `expiration_date` DATE NULL,
                `remarks` TEXT NULL,
                `uploaded_by` INT(11) NULL,
                `uploaded_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `is_current` TINYINT(1) NOT NULL DEFAULT 1,
                `is_deleted` TINYINT(1) NOT NULL DEFAULT 0,
                `deleted_at` DATETIME NULL,
                `deleted_by` INT(11) NULL,
                PRIMARY KEY (`id`),
                KEY `vendor_document_id` (`vendor_document_id`),
                KEY `is_current` (`is_current`)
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
                `philgeps_posting_deadline` DATE NULL,
                `philgeps_manual_complete` TINYINT(1) NOT NULL DEFAULT 0,
                `philgeps_manual_completed_at` DATETIME NULL,
                `philgeps_manual_completed_by` INT(11) NULL,
                `philgeps_manual_reopened` TINYINT(1) NOT NULL DEFAULT 0,
                `philgeps_manual_reopened_at` DATETIME NULL,
                `philgeps_manual_reopened_by` INT(11) NULL,
                `canvass_manual_complete` TINYINT(1) NOT NULL DEFAULT 0,
                `canvass_manual_completed_at` DATETIME NULL,
                `canvass_manual_completed_by` INT(11) NULL,
                `canvass_manual_reopened` TINYINT(1) NOT NULL DEFAULT 0,
                `canvass_manual_reopened_at` DATETIME NULL,
                `canvass_manual_reopened_by` INT(11) NULL,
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
                `chief_review_status` VARCHAR(30) NOT NULL DEFAULT '',
                `chief_reviewed_at` DATETIME NULL,
                `chief_reviewed_by` INT(11) NULL,
                `chief_review_remarks` TEXT NULL,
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
                `bac_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
                `bac_acknowledged_at` DATETIME NULL,
                `bac_acknowledged_by` INT(11) NULL,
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
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_vendor_quotation_required_documents` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `quotation_id` INT(11) NOT NULL,
                `vendor_id` INT(11) NOT NULL,
                `requirement_id` INT(11) NOT NULL,
                `vendor_document_id` INT(11) NULL,
                `vendor_document_version_id` INT(11) NULL,
                `linked_by` INT(11) NULL,
                `linked_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `quotation_requirement_unique` (`quotation_id`,`requirement_id`),
                KEY `vendor_id` (`vendor_id`),
                KEY `vendor_document_version_id` (`vendor_document_version_id`)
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
            "CREATE TABLE IF NOT EXISTS `" . db_prefix() . "pr_queue_open_states` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `staff_id` INT(11) NOT NULL,
                `queue_key` VARCHAR(120) NOT NULL,
                `last_opened_fingerprint` VARCHAR(64) NOT NULL,
                `last_opened_count` INT(11) NOT NULL DEFAULT 0,
                `last_opened_at` DATETIME NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_at` DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `pr_queue_open_unique` (`staff_id`,`queue_key`),
                KEY `queue_key` (`queue_key`)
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

        $pr_requests_table = db_prefix() . 'pr_requests';
        $this->ensure_table_column($pr_requests_table, 'mode_of_procurement_id', "INT(11) NULL AFTER `procurement_type`");
        $this->ensure_table_column($pr_requests_table, 'final_mode_of_procurement_id', "INT(11) NULL AFTER `mode_of_procurement_id`");
        $this->ensure_table_column($pr_requests_table, 'procurement_mode_finalized_at', "DATETIME NULL AFTER `final_mode_of_procurement_id`");
        $this->ensure_table_column($pr_requests_table, 'procurement_mode_finalized_by', "INT(11) NULL AFTER `procurement_mode_finalized_at`");
        $this->backfill_pr_procurement_modes($pr_requests_table);
        $this->backfill_rfq_procurement_modes($pr_requests_table, db_prefix() . 'pr_rfqs');

        $vendor_table = db_prefix() . 'pr_vendors';
        if ($this->db->table_exists($vendor_table) && !$this->db->field_exists('contact_person', $vendor_table)) {
            $after_column = $this->db->field_exists('vendor_name', $vendor_table) ? 'vendor_name' : 'vendor_type';
            $this->db->query("ALTER TABLE `{$vendor_table}` ADD `contact_person` VARCHAR(255) NULL AFTER `{$after_column}`");
        }
        if ($this->db->table_exists($vendor_table) && !$this->db->field_exists('service_channel', $vendor_table)) {
            $after_column = $this->db->field_exists('contact_person', $vendor_table) ? 'contact_person' : ($this->db->field_exists('vendor_name', $vendor_table) ? 'vendor_name' : 'vendor_type');
            $this->db->query("ALTER TABLE `{$vendor_table}` ADD `service_channel` VARCHAR(100) NULL AFTER `{$after_column}`");
        }
        $this->backfill_vendor_primary_contacts($vendor_table);

        $workflow_steps_table = db_prefix() . 'pr_workflow_steps';
        if ($this->db->table_exists($workflow_steps_table) && !$this->db->field_exists('activated_at', $workflow_steps_table)) {
            $this->db->query("ALTER TABLE `{$workflow_steps_table}` ADD `activated_at` DATETIME NULL AFTER `assigned_user_ids`");
        }

        $financial_documents_table = db_prefix() . 'pr_financial_documents';
        $this->ensure_table_column($financial_documents_table, 'supplier_name', "VARCHAR(255) NULL AFTER `payee`");
        $this->ensure_table_column($financial_documents_table, 'po_number', "VARCHAR(100) NULL AFTER `supplier_name`");
        $this->ensure_table_column($financial_documents_table, 'po_date', "DATE NULL AFTER `po_number`");
        $this->ensure_table_column($financial_documents_table, 'responsibility_center_code', "VARCHAR(100) NULL AFTER `address`");
        $this->ensure_table_column($financial_documents_table, 'mfo_pap', "VARCHAR(150) NULL AFTER `responsibility_center_code`");
        $this->ensure_table_column($financial_documents_table, 'supporting_document_refs', "TEXT NULL AFTER `particulars`");
        $this->ensure_table_column($financial_documents_table, 'certified_cash_available', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `supporting_document_refs`");
        $this->ensure_table_column($financial_documents_table, 'certified_subject_to_authority', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `certified_cash_available`");
        $this->ensure_table_column($financial_documents_table, 'certified_supporting_documents', "TINYINT(1) NOT NULL DEFAULT 0 AFTER `certified_subject_to_authority`");
        $this->ensure_table_column($financial_documents_table, 'receipt_check_ada_no', "VARCHAR(150) NULL AFTER `certified_supporting_documents`");
        $this->ensure_table_column($financial_documents_table, 'receipt_date', "DATE NULL AFTER `receipt_check_ada_no`");
        $this->ensure_table_column($financial_documents_table, 'receipt_bank_name_account_number', "TEXT NULL AFTER `receipt_date`");
        $this->ensure_table_column($financial_documents_table, 'receipt_printed_name', "VARCHAR(255) NULL AFTER `receipt_bank_name_account_number`");
        $this->ensure_table_column($financial_documents_table, 'receipt_signature_note', "VARCHAR(255) NULL AFTER `receipt_printed_name`");
        $this->ensure_table_column($financial_documents_table, 'receipt_official_receipt_reference', "TEXT NULL AFTER `receipt_signature_note`");
        $this->ensure_table_column($financial_documents_table, 'receipt_jev_no', "VARCHAR(100) NULL AFTER `receipt_official_receipt_reference`");

        $financial_items_table = db_prefix() . 'pr_financial_document_items';
        $this->ensure_table_column($financial_items_table, 'sequence_no', "INT(11) NOT NULL DEFAULT 0 AFTER `financial_document_id`");
        $this->ensure_table_column($financial_items_table, 'account_title', "VARCHAR(255) NULL AFTER `sequence_no`");
        $this->ensure_table_column($financial_items_table, 'uacs_code', "VARCHAR(100) NULL AFTER `account_title`");
        $this->ensure_table_column($financial_items_table, 'debit', "DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `uacs_code`");
        $this->ensure_table_column($financial_items_table, 'credit', "DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `debit`");
        $this->ensure_table_column($financial_items_table, 'mfo_pap', "VARCHAR(150) NULL AFTER `responsibility_code`");

        $inventory_documents_table = db_prefix() . 'pr_inventory_documents';
        $this->ensure_table_column($inventory_documents_table, 'supplier_name', "VARCHAR(255) NULL AFTER `document_date`");
        $this->ensure_table_column($inventory_documents_table, 'po_number', "VARCHAR(100) NULL AFTER `supplier_name`");
        $this->ensure_table_column($inventory_documents_table, 'po_date', "DATE NULL AFTER `po_number`");
        $this->ensure_table_column($inventory_documents_table, 'requisitioning_office', "VARCHAR(255) NULL AFTER `po_date`");
        $this->ensure_table_column($inventory_documents_table, 'invoice_number', "VARCHAR(100) NULL AFTER `requisitioning_office`");
        $this->ensure_table_column($inventory_documents_table, 'invoice_date', "DATE NULL AFTER `invoice_number`");
        $this->ensure_table_column($inventory_documents_table, 'receipt_date', "DATE NULL AFTER `delivery_date`");
        $this->ensure_table_column($inventory_documents_table, 'acceptance_status', "VARCHAR(20) NULL AFTER `receipt_date`");
        $this->ensure_table_column($inventory_documents_table, 'acceptance_partial_quantity', "DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `acceptance_status`");
        $this->ensure_table_column($inventory_documents_table, 'entity_name', "VARCHAR(255) NULL AFTER `division`");
        $this->ensure_table_column($inventory_documents_table, 'requestor_division', "VARCHAR(255) NULL AFTER `entity_name`");
        $this->ensure_table_column($inventory_documents_table, 'requestor_office', "VARCHAR(255) NULL AFTER `requestor_division`");
        $this->ensure_table_column($inventory_documents_table, 'fund_cluster', "VARCHAR(100) NULL AFTER `requestor_office`");
        $this->ensure_table_column($inventory_documents_table, 'numbering_mode', "VARCHAR(20) NOT NULL DEFAULT 'manual' AFTER `fund_cluster`");

        $inventory_items_table = db_prefix() . 'pr_inventory_document_items';
        $this->ensure_table_column($inventory_items_table, 'sequence_no', "INT(11) NOT NULL DEFAULT 0 AFTER `inventory_document_id`");
        $this->ensure_table_column($inventory_items_table, 'unit_cost', "DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `general_name`");
        $this->ensure_table_column($inventory_items_table, 'total_amount', "DECIMAL(15,2) NOT NULL DEFAULT 0.00 AFTER `unit_cost`");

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
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('chief_review_status', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `chief_review_status` VARCHAR(30) NOT NULL DEFAULT '' AFTER `quotation_locked_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('chief_reviewed_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `chief_reviewed_at` DATETIME NULL AFTER `chief_review_status`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('chief_reviewed_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `chief_reviewed_by` INT(11) NULL AFTER `chief_reviewed_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('chief_review_remarks', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `chief_review_remarks` TEXT NULL AFTER `chief_reviewed_by`");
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
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_complete', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_complete` TINYINT(1) NOT NULL DEFAULT 0 AFTER `philgeps_reference`");
        }
        $this->ensure_table_column($rfq_table, 'philgeps_posting_deadline', "DATE NULL AFTER `philgeps_reference`");
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_completed_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_completed_at` DATETIME NULL AFTER `philgeps_manual_complete`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_completed_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_completed_by` INT(11) NULL AFTER `philgeps_manual_completed_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_reopened', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_reopened` TINYINT(1) NOT NULL DEFAULT 0 AFTER `philgeps_manual_completed_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_reopened_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_reopened_at` DATETIME NULL AFTER `philgeps_manual_reopened`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('philgeps_manual_reopened_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `philgeps_manual_reopened_by` INT(11) NULL AFTER `philgeps_manual_reopened_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_complete', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_complete` TINYINT(1) NOT NULL DEFAULT 0 AFTER `philgeps_manual_reopened_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_completed_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_completed_at` DATETIME NULL AFTER `canvass_manual_complete`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_completed_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_completed_by` INT(11) NULL AFTER `canvass_manual_completed_at`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_reopened', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_reopened` TINYINT(1) NOT NULL DEFAULT 0 AFTER `canvass_manual_completed_by`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_reopened_at', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_reopened_at` DATETIME NULL AFTER `canvass_manual_reopened`");
        }
        if ($this->db->table_exists($rfq_table) && !$this->db->field_exists('canvass_manual_reopened_by', $rfq_table)) {
            $this->db->query("ALTER TABLE `{$rfq_table}` ADD `canvass_manual_reopened_by` INT(11) NULL AFTER `canvass_manual_reopened_at`");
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

        $quotation_table = db_prefix() . 'pr_vendor_quotations';
        if ($this->db->table_exists($quotation_table) && !$this->db->field_exists('source_channel', $quotation_table)) {
            $this->db->query("ALTER TABLE `{$quotation_table}` ADD `source_channel` VARCHAR(120) NULL AFTER `service_channel`");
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
            'bac_acknowledged' => "ALTER TABLE `{$quotation_table}` ADD `bac_acknowledged` TINYINT(1) NOT NULL DEFAULT 0 AFTER `remarks`",
            'bac_acknowledged_at' => "ALTER TABLE `{$quotation_table}` ADD `bac_acknowledged_at` DATETIME NULL AFTER `bac_acknowledged`",
            'bac_acknowledged_by' => "ALTER TABLE `{$quotation_table}` ADD `bac_acknowledged_by` INT(11) NULL AFTER `bac_acknowledged_at`",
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

        $procurement_requirements_table = db_prefix() . 'procurement_mode_documentary_requirements';
        if ($this->db->table_exists($procurement_requirements_table) && !$this->db->field_exists('document_code', $procurement_requirements_table)) {
            $this->db->query("ALTER TABLE `{$procurement_requirements_table}` ADD `document_code` VARCHAR(120) NULL AFTER `requirement_text`");
        }
        if ($this->db->table_exists($procurement_requirements_table) && !$this->db->field_exists('is_required_for_vendor_quotation', $procurement_requirements_table)) {
            $this->db->query("ALTER TABLE `{$procurement_requirements_table}` ADD `is_required_for_vendor_quotation` TINYINT(1) NOT NULL DEFAULT 0 AFTER `document_code`");
        }
        if ($this->db->table_exists($procurement_requirements_table) && !$this->db->field_exists('requires_registration_date', $procurement_requirements_table)) {
            $this->db->query("ALTER TABLE `{$procurement_requirements_table}` ADD `requires_registration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_required_for_vendor_quotation`");
        }
        if ($this->db->table_exists($procurement_requirements_table) && !$this->db->field_exists('requires_expiration_date', $procurement_requirements_table)) {
            $this->db->query("ALTER TABLE `{$procurement_requirements_table}` ADD `requires_expiration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `requires_registration_date`");
        }
        $this->backfill_requirement_document_codes($procurement_requirements_table);

        $vendor_documents_table = db_prefix() . 'pr_vendor_documents';
        if ($this->db->table_exists($vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` MODIFY `requirement_id` INT(11) NULL");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('document_name', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `document_name` VARCHAR(255) NULL AFTER `requirement_id`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('has_registration_date', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `has_registration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `document_name`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('has_expiration_date', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `has_expiration_date` TINYINT(1) NOT NULL DEFAULT 0 AFTER `has_registration_date`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('registration_date', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `registration_date` DATE NULL AFTER `has_expiration_date`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('expiration_date', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `expiration_date` DATE NULL AFTER `registration_date`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('remarks', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `remarks` TEXT NULL AFTER `expiration_date`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('is_deleted', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `is_deleted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_active`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('deleted_at', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `deleted_at` DATETIME NULL AFTER `is_deleted`");
        }
        if ($this->db->table_exists($vendor_documents_table) && !$this->db->field_exists('deleted_by', $vendor_documents_table)) {
            $this->db->query("ALTER TABLE `{$vendor_documents_table}` ADD `deleted_by` INT(11) NULL AFTER `deleted_at`");
        }
        if ($this->db->table_exists($vendor_documents_table) && $this->db->table_exists(db_prefix() . 'pr_vendor_document_versions')) {
            $versions_table = db_prefix() . 'pr_vendor_document_versions';
            $version_join = "LEFT JOIN `{$versions_table}` v ON v.vendor_document_id = d.id AND v.is_current = 1";
            if ($this->db->field_exists('deleted_at', $versions_table)) {
                $version_join .= " AND v.deleted_at IS NULL";
            }
            $this->db->query(
                "UPDATE `{$vendor_documents_table}` d
                {$version_join}
                SET d.registration_date = COALESCE(d.registration_date, v.registration_date),
                    d.expiration_date = COALESCE(d.expiration_date, v.expiration_date)
                WHERE d.registration_date IS NULL OR d.expiration_date IS NULL"
            );
        }
        $vendor_document_versions_table = db_prefix() . 'pr_vendor_document_versions';
        if ($this->db->table_exists($vendor_document_versions_table) && !$this->db->field_exists('is_deleted', $vendor_document_versions_table)) {
            $this->db->query("ALTER TABLE `{$vendor_document_versions_table}` ADD `is_deleted` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_current`");
        }
        if ($this->db->table_exists($vendor_document_versions_table) && !$this->db->field_exists('deleted_at', $vendor_document_versions_table)) {
            $this->db->query("ALTER TABLE `{$vendor_document_versions_table}` ADD `deleted_at` DATETIME NULL AFTER `is_deleted`");
        }
        if ($this->db->table_exists($vendor_document_versions_table) && !$this->db->field_exists('deleted_by', $vendor_document_versions_table)) {
            $this->db->query("ALTER TABLE `{$vendor_document_versions_table}` ADD `deleted_by` INT(11) NULL AFTER `deleted_at`");
        }
        $this->backfill_vendor_document_labels($vendor_documents_table, $procurement_requirements_table);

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

        $this->seed_default_printable_configs();
        $this->seed_default_signatory_presets();
    }

    protected function backfill_vendor_primary_contacts($vendor_table)
    {
        $contacts_table = db_prefix() . 'pr_vendors_contacts';
        if (!$this->db->table_exists($vendor_table) || !$this->db->table_exists($contacts_table)) {
            return;
        }

        $vendor_name_column = $this->db->field_exists('company_name', $vendor_table) ? 'company_name' : 'vendor_name';
        $vendors = $this->db->select('id, ' . $vendor_name_column . ' AS company_name, contact_person, email, contact_number')
            ->from($vendor_table)
            ->get()
            ->result_array();

        foreach ($vendors as $vendor) {
            $vendor_id = (int) ($vendor['id'] ?? 0);
            if ($vendor_id <= 0) {
                continue;
            }
            $existing_primary = $this->db->where('vendor_id', $vendor_id)
                ->where('is_primary', 1)
                ->count_all_results($contacts_table);
            if ($existing_primary > 0) {
                continue;
            }

            $contact_name = trim((string) ($vendor['contact_person'] ?? ''));
            if ($contact_name === '') {
                $contact_name = trim((string) ($vendor['company_name'] ?? ''));
            }
            if ($contact_name === '') {
                continue;
            }

            $this->db->insert($contacts_table, [
                'vendor_id' => $vendor_id,
                'contact_name' => $contact_name,
                'position_title' => '',
                'email' => trim((string) ($vendor['email'] ?? '')),
                'contact_number' => trim((string) ($vendor['contact_number'] ?? '')),
                'is_primary' => 1,
                'is_active' => 1,
                'notes' => '',
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    protected function backfill_requirement_document_codes($requirements_table)
    {
        if (!$this->db->table_exists($requirements_table)) {
            return;
        }

        $rows = $this->db->select('id, requirement_text, document_code')
            ->from($requirements_table)
            ->get()
            ->result_array();

        foreach ($rows as $row) {
            $requirement_id = (int) ($row['id'] ?? 0);
            if ($requirement_id <= 0 || trim((string) ($row['document_code'] ?? '')) !== '') {
                continue;
            }

            $document_code = preg_replace('/[^a-z0-9]+/i', '_', mb_strtolower(trim((string) ($row['requirement_text'] ?? ''))));
            $document_code = trim((string) $document_code, '_');
            if ($document_code === '') {
                $document_code = 'requirement_' . $requirement_id;
            }

            $this->db->where('id', $requirement_id)->update($requirements_table, [
                'document_code' => $document_code,
            ]);
        }
    }

    public function patch_procurement_buyer_stage_roles()
    {
        $table = db_prefix() . 'pr_method_stages';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $role_updates = [
            'rfq_creation' => 'buyer',
            'philgeps_posting' => 'buyer',
            'rfq_serving' => 'buyer',
            'canvass' => 'buyers_clerk',
            'supplier_consultation' => 'buyers_clerk',
            'quotation_opening' => 'buyers_clerk',
            'abstract_preparation' => 'buyers_clerk',
        ];

        foreach ($role_updates as $stage_code => $assigned_role) {
            $this->db->where('stage_code', $stage_code)
                ->where_in('method_code', ['svp', 'direct_acquisition', 'direct_contracting'])
                ->update($table, ['assigned_role' => $assigned_role]);
        }

        return true;
    }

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
                'pr_id'             => $row->pr_id,
                'step_number'       => $next_num,
                'step_code'         => 'goods_acceptance',
                'step_label'        => 'Goods Acceptance & Inventory Documents',
                'role_required'     => 'gpso',
                'status'            => 'pending',
                'is_optional'       => 0,
                'allow_return'      => 1,
                'assigned_user_ids' => '',
                'activated_at'      => null,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        }
    }

    /**
     * Seeds default procurement methods, stage maps, and document rules when the extended schema is first installed.
     */
    public function seed_procurement_method_blueprints()
    {
        $table = db_prefix() . 'pr_procurement_methods';
        if ($this->db->count_all($table) > 0) {
            return;
        }

        $methods = [
            ['agency_to_agency', 'Agency to Agency', 'Agency-only procurement and CLSU internal sourcing conditions.', 10, 0, 0, 0, 50000, 50000, 50000, 1, 0, 0, 0, 0, 0, 0, 0],
            ['direct_acquisition', 'Direct Acquisition', 'Direct acquisition for low-threshold goods with simplified supplier requirements.', 20, 0, 200000, 0, 50000, 50000, 50000, 1, 0, 1, 0, 1, 0, 0, 0],
            ['direct_contracting', 'Direct Contracting', 'Exclusive distributor or authorized seller procurement with direct-contracting requirements.', 30, 1000, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['direct_retail', 'Direct Retail / POL / Online Subscription / Airline Tickets', 'Direct retail purchase path including online subscriptions and airline tickets.', 40, 0, 0, 0, 50000, 50000, 50000, 0, 0, 1, 0, 0, 0, 0, 0],
            ['lease_property', 'Lease of Property & Venue', 'Lease workflow with inside/outside CLSU supplier and funding conditions.', 50, 0, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['scientific_media', 'Scientific / Artistic / Exclusive / Tech / Media Services', 'Specialized service procurement with service-provider compliance requirements.', 60, 2000, 0, 0, 50000, 50000, 50000, 1, 1, 1, 0, 1, 0, 1, 1],
            ['svp', 'Small Value Procurement', 'Small value procurement with reimbursement, RFQ, PhilGEPS, abstract, award, and PO flow.', 70, 1000, 200000, 200000, 50000, 50000, 50000, 1, 1, 1, 1, 1, 1, 1, 1],
        ];

        foreach ($methods as $method) {
            $this->db->insert($table, [
                'code' => $method[0],
                'name' => $method[1],
                'description' => $method[2],
                'sort_order' => $method[3],
                'reimbursement_threshold' => $method[4],
                'rfq_threshold' => $method[5],
                'philgeps_threshold' => $method[6],
                'accounting_threshold' => $method[7],
                'vp_admin_threshold' => $method[8],
                'award_threshold' => $method[9],
                'require_rfq' => $method[10],
                'require_abstract' => $method[11],
                'require_po' => $method[12],
                'require_philgeps' => $method[13],
                'require_vendor_quotation' => $method[14],
                'require_notice_of_award' => $method[15],
                'require_end_user_final_sign' => $method[16],
                'require_chief_procurement_sign' => $method[17],
            ]);
        }

        $stageRows = [
            ['svp', 'pr_draft', 'End User PR Draft', 10, 'end_user', 'approval', 1, 1, 0],
            ['svp', 'dept_head_review', 'Department Head Approval', 20, 'dept_head', 'approval', 1, 1, 0],
            ['svp', 'bac_review', 'BAC Secretariat Review / Mode Determination', 30, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'rfq_creation', 'RFQ Creation', 40, 'buyer', 'workflow', 1, 0, 0],
            ['svp', 'philgeps_posting', 'PhilGEPS Posting', 50, 'buyer', 'workflow', 1, 0, 1],
            ['svp', 'rfq_serving', 'RFQ Serving to Vendors', 60, 'buyer', 'workflow', 1, 0, 1],
            ['svp', 'canvass', 'Buyers Clerk Canvass', 70, 'buyers_clerk', 'workflow', 1, 0, 1],
            ['svp', 'supplier_consultation', 'Supplier / Contractor Consultation', 80, 'buyers_clerk', 'workflow', 1, 0, 1],
            ['svp', 'quotation_opening', 'Opening of Quotations', 90, 'buyers_clerk', 'workflow', 1, 0, 1],
            ['svp', 'abstract_preparation', 'Abstract of Quotations', 100, 'buyers_clerk', 'workflow', 1, 0, 0],
            ['svp', 'award_selection', 'Winning Supplier / Award Tagging and Requestor Confirmation', 110, 'bac_secretariat', 'workflow', 1, 1, 0],
            ['svp', 'end_user_final_sign', 'End User Final Signature', 120, 'end_user', 'approval', 1, 1, 0],
            ['svp', 'chief_procurement_sign', 'Chief of Procurement Signature', 130, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'purchase_order', 'Purchase Order Preparation', 140, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['svp', 'po_approver', 'Purchase Order Approving Officer', 150, 'bac_secretariat', 'approval', 1, 1, 0],
            ['svp', 'budget_office', 'Budget Office ORS/BURS', 160, 'budget_office', 'workflow', 1, 0, 1],
            ['svp', 'accounting_or_fms', 'Accounting Office / FMS Review', 170, 'accounting_office', 'workflow', 1, 0, 1],
            ['svp', 'internal_audit', 'Internal Audit Services', 180, 'internal_audit', 'workflow', 1, 0, 1],
            ['svp', 'vp_admin_or_admin', 'VP Admin / Administrative Office', 190, 'vp_admin', 'approval', 1, 1, 0],
            ['svp', 'goods_acceptance', 'Goods Acceptance & Inventory Documents', 195, 'gpso', 'workflow', 1, 0, 0],
            ['svp', 'cashiers_office', 'Cashier Preparation of Check', 200, 'cashier', 'workflow', 0, 0, 1],
            ['direct_acquisition', 'bac_review', 'BAC Review / Mode Determination', 10, 'bac_secretariat', 'approval', 1, 1, 0],
            ['direct_acquisition', 'rfq_creation', 'RFQ Creation', 20, 'buyer', 'workflow', 1, 0, 0],
            ['direct_acquisition', 'supplier_consultation', 'Supplier / Contractor Consultant', 30, 'buyers_clerk', 'workflow', 1, 0, 1],
            ['direct_acquisition', 'purchase_order', 'Purchase Order', 40, 'bac_secretariat', 'workflow', 1, 0, 0],
            ['direct_contracting', 'bac_review', 'BAC Review / Mode Determination', 10, 'bac_secretariat', 'approval', 1, 1, 0],
            ['direct_contracting', 'rfq_creation', 'RFQ Creation', 20, 'buyer', 'workflow', 1, 0, 0],
            ['direct_contracting', 'abstract_preparation', 'Abstract Preparation', 30, 'buyers_clerk', 'workflow', 1, 0, 0],
            ['direct_contracting', 'purchase_order', 'Purchase Order', 40, 'bac_secretariat', 'workflow', 1, 0, 0],
        ];

        foreach ($stageRows as $row) {
            $this->db->insert(db_prefix() . 'pr_method_stages', [
                'method_code' => $row[0],
                'stage_code' => $row[1],
                'stage_name' => $row[2],
                'stage_order' => $row[3],
                'assigned_role' => $row[4],
                'stage_kind' => $row[5],
                'is_returnable' => $row[6],
                'is_rejectable' => $row[7],
                'is_manual_status' => $row[8],
            ]);
        }

        $documentRows = [
            ['svp', 'rfq', 'Request for Quotation', 'Required whenever the SVP branch enters RFQ servicing.', 'if abc >= reimbursement threshold', 1, 10],
            ['svp', 'quotation', 'Vendor Quotation', 'At least one accepted quotation; at least three served RFQs when applicable.', 'if abc >= reimbursement threshold', 1, 20],
            ['svp', 'abstract', 'Abstract of Quotations', 'Required for quotation comparison and winning supplier selection.', 'if abstract enabled', 1, 30],
            ['svp', 'po', 'Purchase Order', 'Generated after all signatories and award tagging are completed.', 'if po required', 1, 40],
            ['direct_contracting', 'exclusive_distributor_proof', 'Exclusive Distributor / Authorized Seller Proof', 'Supports direct contracting qualification.', 'always', 1, 10],
            ['direct_retail', 'subscription_documents', 'Online Subscription Supporting Documents', 'Term of agreement, billing, and approval letters for online subscriptions.', 'if online subscription', 1, 10],
            ['scientific_media', 'service_compliance', 'Service Provider Compliance Documents', 'Mayor permit, PhilGEPS, and tax return rules for specialized services.', 'always', 1, 10],
        ];

        foreach ($documentRows as $row) {
            $this->db->insert(db_prefix() . 'pr_method_document_rules', [
                'method_code' => $row[0],
                'rule_code' => $row[1],
                'label' => $row[2],
                'description' => $row[3],
                'applies_when' => $row[4],
                'is_required' => $row[5],
                'sort_order' => $row[6],
            ]);
        }

        $workflowDefaults = [
            'pr_scope_default' => 'all',
            'pr_list_default_sort' => 'created_desc',
            'pr_list_default_per_page' => '10',
            'pr_svp_served_rfq_required' => '3',
            'pr_svp_quoted_rfq_required' => '1',
            'pr_enable_manual_canvass_status' => '1',
            'pr_enable_supplier_consultation_status' => '1',
            'pr_enable_quotation_opening_status' => '1',
            'eprocess_enabled' => '0',
            'rfq_number_format' => '{YY}-{####}',
            'ors_number_format' => 'ORS-{YEAR}-{SEQ}',
            'bur_number_format' => 'BUR-{YEAR}-{SEQ}',
            'duki_position' => 'below',
            'canvassing_deadline_days' => '7',
            'canvassing_warning_threshold_days' => '2',
            'philgeps_warning_threshold_days' => '2',
        ];

        foreach ($workflowDefaults as $key => $value) {
            $this->facade->save_setting($key, $value, 'workflow');
        }

        $rfq_type_table = db_prefix() . 'pr_rfq_types';
        if ($this->db->table_exists($rfq_type_table) && $this->db->count_all($rfq_type_table) === 0) {
            $rfq_types = [
                ['Goods RFQ', 'Standard goods and supplies request for quotation.', 'print_goods', 10],
                ['Services RFQ', 'Service-oriented request for quotation.', 'print_services', 20],
                ['Infrastructure RFQ', 'Infrastructure or works quotation format.', 'print_infra', 30],
            ];

            foreach ($rfq_types as $type) {
                $this->db->insert($rfq_type_table, [
                    'rfq_type_name' => $type[0],
                    'description' => $type[1],
                    'print_view' => $type[2],
                    'sort_order' => $type[3],
                    'is_active' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }

        $workflow_condition_table = db_prefix() . 'pr_workflow_conditions';
        if ($this->db->table_exists($workflow_condition_table) && $this->db->count_all($workflow_condition_table) === 0) {
            $defaults = [
                ['SVP Reimbursement Route', 'svp', '', 0, 999.99, '', 0, 'end_user_final_sign', null, 10, 1],
                ['SVP Standard RFQ Route', 'svp', '', 1000, 199999.99, '', 0, 'rfq_creation', null, 20, 1],
                ['SVP PhilGEPS Route', 'svp', '', 200000, null, '', 0, 'philgeps_posting', null, 30, 1],
                ['Emergency Process Route', 'svp', '', 0, null, '', 1, 'budget_office', '{"note":"Bypass canvassing when e-process is enabled"}', 40, 1],
            ];

            foreach ($defaults as $row) {
                $this->db->insert($workflow_condition_table, [
                    'condition_label' => $row[0],
                    'method_code' => $row[1],
                    'fund_source_code' => $row[2],
                    'min_abc' => $row[3],
                    'max_abc' => $row[4],
                    'mode_code' => $row[5],
                    'is_eprocess' => $row[6],
                    'next_step_code' => $row[7],
                    'condition_json' => $row[8],
                    'sort_order' => $row[9],
                    'is_active' => $row[10],
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    /**
     * Created for the Vendor Registry workspace: backfills free-text vendor document labels from legacy requirement mappings.
     */
    protected function backfill_vendor_document_labels($vendor_documents_table, $requirements_table)
    {
        if (!$this->db->table_exists($vendor_documents_table)) {
            return;
        }

        $rows = $this->db->select('d.id, d.requirement_id, d.document_name, d.has_registration_date, d.has_expiration_date')
            ->from($vendor_documents_table . ' d')
            ->get()
            ->result_array();

        if (empty($rows)) {
            return;
        }

        $requirement_map = [];
        if ($this->db->table_exists($requirements_table)) {
            foreach ($this->db->select('id, requirement_text, requires_registration_date, requires_expiration_date')
                ->from($requirements_table)
                ->get()
                ->result_array() as $requirement_row) {
                $requirement_map[(int) ($requirement_row['id'] ?? 0)] = $requirement_row;
            }
        }

        foreach ($rows as $row) {
            $requirement_id = (int) ($row['requirement_id'] ?? 0);
            $requirement = $requirement_map[$requirement_id] ?? null;
            $payload = [];

            if (trim((string) ($row['document_name'] ?? '')) === '' && !empty($requirement['requirement_text'])) {
                $payload['document_name'] = trim((string) $requirement['requirement_text']);
            }
            if ((int) ($row['has_registration_date'] ?? 0) === 0 && !empty($requirement['requires_registration_date'])) {
                $payload['has_registration_date'] = 1;
            }
            if ((int) ($row['has_expiration_date'] ?? 0) === 0 && !empty($requirement['requires_expiration_date'])) {
                $payload['has_expiration_date'] = 1;
            }

            if (!empty($payload)) {
                $this->db->where('id', (int) ($row['id'] ?? 0))->update($vendor_documents_table, $payload);
            }
        }
    }

    /**
     * Seeds default workflow presets so new installations have baseline stage-assignment templates.
     */
    public function seed_workflow_presets()
    {
        $table = db_prefix() . 'pr_workflow_presets';
        if (!$this->db->table_exists($table) || $this->db->count_all($table) > 0) {
            return;
        }

        $presets = [
            [
                'method_code' => 'svp',
                'preset_code' => 'svp_standard_role_routing',
                'preset_name' => 'SVP Standard Routing',
                'description' => 'Auto-fills SVP stages using active role assignments where available.',
                'is_default' => 1,
                'is_active' => 1,
            ],
            [
                'method_code' => 'direct_acquisition',
                'preset_code' => 'direct_acquisition_standard',
                'preset_name' => 'Direct Acquisition Standard Routing',
                'description' => 'Prefills the common direct acquisition routing chain.',
                'is_default' => 1,
                'is_active' => 1,
            ],
        ];

        foreach ($presets as $preset_data) {
            $this->db->insert($table, $preset_data);
            $preset_id = (int) $this->db->insert_id();
            if (!$preset_id) {
                continue;
            }

            $sort_order = 10;
            foreach ($this->facade->get_method_stage_map($preset_data['method_code']) as $stage) {
                $this->db->insert(db_prefix() . 'pr_workflow_preset_stage_assignments', [
                    'preset_id' => $preset_id,
                    'stage_code' => $stage['stage_code'],
                    'default_status' => 'pending',
                    'remarks' => 'Preset applied for ' . $stage['stage_name'] . '.',
                    'sort_order' => $sort_order,
                ]);
                $sort_order += 10;
            }
        }
    }

    protected function backfill_pr_procurement_modes($pr_requests_table)
    {
        $ppmp_table = db_prefix() . 'procurement_ppmp';
        if (
            !$this->db->table_exists($pr_requests_table)
            || !$this->db->table_exists($ppmp_table)
            || !$this->db->field_exists('mode_of_procurement_id', $pr_requests_table)
            || !$this->db->field_exists('final_mode_of_procurement_id', $pr_requests_table)
        ) {
            return;
        }

        $bac_stage = defined('PR_STAGE_BAC_REVIEW') ? (int) PR_STAGE_BAC_REVIEW : 4;
        $resolved_mode_sql = 'COALESCE(pp.final_mode_of_procurement_id, pp.mode_of_procurement_id)';

        $this->db->query(
            "UPDATE `{$pr_requests_table}` pr
             LEFT JOIN `{$ppmp_table}` pp ON pp.id = pr.ppmp_id
             SET pr.mode_of_procurement_id = {$resolved_mode_sql}
             WHERE pr.mode_of_procurement_id IS NULL
               AND {$resolved_mode_sql} IS NOT NULL"
        );

        $this->db->query(
            "UPDATE `{$pr_requests_table}` pr
             LEFT JOIN `{$ppmp_table}` pp ON pp.id = pr.ppmp_id
             SET pr.final_mode_of_procurement_id = {$resolved_mode_sql}
             WHERE pr.final_mode_of_procurement_id IS NULL
               AND {$resolved_mode_sql} IS NOT NULL
               AND (
                    pr.pr_number IS NOT NULL
                    OR pr.bac_reviewed_at IS NOT NULL
                    OR pr.current_stage > " . $bac_stage . "
               )"
        );

        if ($this->db->field_exists('procurement_mode_finalized_at', $pr_requests_table)) {
            $this->db->query(
                "UPDATE `{$pr_requests_table}` pr
                 SET pr.procurement_mode_finalized_at = COALESCE(pr.bac_reviewed_at, pr.updated_at, pr.created_at)
                 WHERE pr.procurement_mode_finalized_at IS NULL
                   AND pr.final_mode_of_procurement_id IS NOT NULL
                   AND (
                        pr.pr_number IS NOT NULL
                        OR pr.bac_reviewed_at IS NOT NULL
                        OR pr.current_stage > " . $bac_stage . "
                   )"
            );
        }
    }

    protected function backfill_rfq_procurement_modes($pr_requests_table, $rfq_table)
    {
        if (
            !$this->db->table_exists($pr_requests_table)
            || !$this->db->table_exists($rfq_table)
            || !$this->db->field_exists('mode_of_procurement_id', $rfq_table)
        ) {
            return;
        }

        $resolved_mode_sql = 'COALESCE(pr.final_mode_of_procurement_id, pr.mode_of_procurement_id)';
        $this->db->query(
            "UPDATE `{$rfq_table}` rfq
             INNER JOIN `{$pr_requests_table}` pr ON pr.id = rfq.pr_id
             SET rfq.mode_of_procurement_id = {$resolved_mode_sql}
             WHERE {$resolved_mode_sql} IS NOT NULL
               AND (
                    rfq.mode_of_procurement_id IS NULL
                    OR rfq.mode_of_procurement_id <> {$resolved_mode_sql}
               )"
        );
    }
}
