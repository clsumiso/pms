<?php

define('BASEPATH', __DIR__);
require dirname(__DIR__, 3) . '/application/config/app-config.php';

$db = new mysqli(APP_DB_HOSTNAME, APP_DB_USERNAME, APP_DB_PASSWORD, APP_DB_NAME);
if ($db->connect_errno) {
    fwrite(STDERR, "Database connection failed: " . $db->connect_error . PHP_EOL);
    exit(1);
}
$db->set_charset('utf8mb4');

function q(mysqli $db, $sql)
{
    $result = $db->query($sql);
    if ($result === false) {
        throw new RuntimeException($db->error . PHP_EOL . $sql);
    }

    return $result;
}

function qa(mysqli $db, $sql)
{
    $rows = [];
    $result = q($db, $sql);
    if ($result instanceof mysqli_result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $result->free();
    }

    return $rows;
}

function esc(mysqli $db, $value)
{
    if ($value === null) {
        return 'NULL';
    }

    return "'" . $db->real_escape_string((string) $value) . "'";
}

function number_sql($value)
{
    return number_format((float) $value, 2, '.', '');
}

function find_staff_id(mysqli $db, array $emailCandidates, $fallback = 1)
{
    foreach ($emailCandidates as $email) {
        $rows = qa($db, "SELECT staffid FROM tblstaff WHERE email = " . esc($db, $email) . " LIMIT 1");
        if (!empty($rows)) {
            return (int) $rows[0]['staffid'];
        }
    }

    return (int) $fallback;
}

function get_first_id(mysqli $db, $table, $where = '1=1', $order = 'id ASC')
{
    $rows = qa($db, "SELECT id FROM {$table} WHERE {$where} ORDER BY {$order} LIMIT 1");
    return !empty($rows) ? (int) $rows[0]['id'] : 0;
}

function get_template_role_assignments(mysqli $db)
{
    $map = [];
    $rows = qa($db, "SELECT role_required, assigned_user_ids FROM tblpr_workflow_steps WHERE pr_id = 1 ORDER BY step_number ASC");
    foreach ($rows as $row) {
        $role = (string) ($row['role_required'] ?? '');
        if ($role === '' || isset($map[$role])) {
            continue;
        }

        $decoded = json_decode((string) ($row['assigned_user_ids'] ?? '[]'), true);
        if (!is_array($decoded) || empty($decoded)) {
            continue;
        }

        $map[$role] = array_values(array_unique(array_map('intval', $decoded)));
    }

    return $map;
}

function get_stage_assignment_ids(array $staffMap, array $templateAssignments, $assignedRole, $requesterId)
{
    switch ((string) $assignedRole) {
        case 'end_user':
            return [$requesterId];
        case 'dept_head':
            return !empty($templateAssignments['dept_head']) ? $templateAssignments['dept_head'] : [$staffMap['dept_head']];
        case 'bac_secretariat':
            return !empty($templateAssignments['bac_secretariat']) ? $templateAssignments['bac_secretariat'] : [$staffMap['bac_secretariat']];
        case 'procurement_buyer':
            return !empty($templateAssignments['procurement_buyer']) ? $templateAssignments['procurement_buyer'] : [$staffMap['procurement_buyer']];
        case 'budget_office':
            return !empty($templateAssignments['budget_office']) ? $templateAssignments['budget_office'] : [$staffMap['budget_office']];
        case 'accounting_office':
        case 'fms':
            return !empty($templateAssignments['accounting_office']) ? $templateAssignments['accounting_office'] : [$staffMap['accounting_office']];
        case 'internal_audit':
            return !empty($templateAssignments['internal_audit']) ? $templateAssignments['internal_audit'] : [$staffMap['internal_audit']];
        case 'vp_admin':
            return !empty($templateAssignments['vp_admin']) ? $templateAssignments['vp_admin'] : [$staffMap['vp_admin']];
        case 'cashier':
            return !empty($templateAssignments['cashier']) ? $templateAssignments['cashier'] : [$staffMap['cashier']];
        default:
            return [$staffMap['procurement_buyer']];
    }
}

function cleanup_existing_seed(mysqli $db)
{
    $ppmpRows = qa($db, "SELECT id FROM tblprocurement_ppmp WHERE project_purpose LIKE 'RFQ TEST SEED %'");
    $prRows = qa($db, "SELECT id FROM tblpr_requests WHERE purpose LIKE 'RFQ TEST SEED %' OR pr_number LIKE 'PR-RFQTEST-%'");

    $ppmpIds = array_map('intval', array_column($ppmpRows, 'id'));
    $prIds = array_map('intval', array_column($prRows, 'id'));

    if (!empty($prIds)) {
        $prIdList = implode(',', $prIds);
        $stepRows = qa($db, "SELECT id FROM tblpr_workflow_steps WHERE pr_id IN ({$prIdList})");
        $stepIds = array_map('intval', array_column($stepRows, 'id'));
        if (!empty($stepIds)) {
            q($db, "DELETE FROM tblpr_workflow_step_assignments WHERE workflow_step_id IN (" . implode(',', $stepIds) . ")");
            if (!empty(qa($db, "SHOW TABLES LIKE 'tblpr_step_audit'"))) {
                q($db, "DELETE FROM tblpr_step_audit WHERE workflow_step_id IN (" . implode(',', $stepIds) . ")");
            }
            q($db, "DELETE FROM tblpr_workflow_steps WHERE id IN (" . implode(',', $stepIds) . ")");
        }

        foreach (['tblpr_request_items', 'tblpr_activity_logs', 'tblpr_stage_attention', 'tblpr_notifications'] as $table) {
            if (!empty(qa($db, "SHOW TABLES LIKE '{$table}'"))) {
                q($db, "DELETE FROM {$table} WHERE pr_id IN ({$prIdList})");
            }
        }

        q($db, "DELETE FROM tblpr_requests WHERE id IN ({$prIdList})");
    }

    if (!empty($ppmpIds)) {
        $ppmpIdList = implode(',', $ppmpIds);
        foreach ([
            'tblprocurement_purchase_requests',
            'tblprocurement_ppmp_item_attachments',
            'tblprocurement_ppmp_item_review_logs',
            'tblprocurement_ppmp_attachments',
            'tblprocurement_ppmp_comments',
            'tblprocurement_ppmp_approvals',
            'tblprocurement_ppmp_common_items',
            'tblprocurement_ppmp_items',
        ] as $table) {
            if (!empty(qa($db, "SHOW TABLES LIKE '{$table}'"))) {
                $cols = qa($db, "SHOW COLUMNS FROM {$table} LIKE 'ppmp_id'");
                if (!empty($cols)) {
                    q($db, "DELETE FROM {$table} WHERE ppmp_id IN ({$ppmpIdList})");
                }
            }
        }

        q($db, "DELETE FROM tblprocurement_ppmp WHERE id IN ({$ppmpIdList})");
    }
}

$dataset = [
    [
        'type' => 'common',
        'band' => '0-5000',
        'target_total' => 4200,
        'title' => 'Office supply replenishment for faculty records and filing',
        'items' => [
            ['catalog_id' => 2, 'name' => 'CLEARBOOK, A4 size', 'description' => 'Clearbook for faculty office records', 'unit' => 'piece', 'qty' => 40, 'unit_price' => 35.52],
            ['catalog_id' => 5, 'name' => 'SIGN PEN, Extra Fine Tip, Blue', 'description' => 'Blue sign pen for clerical use', 'unit' => 'piece', 'qty' => 60, 'unit_price' => 27.11],
            ['catalog_id' => 1, 'name' => 'Green Cross Ethyl Alcohol', 'description' => 'Sanitation support for office counters', 'unit' => 'gallon', 'qty' => 1, 'unit_price' => 1172.20],
        ],
    ],
    [
        'type' => 'common',
        'band' => '10000-50000',
        'target_total' => 24800,
        'title' => 'CSE classroom cleaning and sanitation bundle',
        'items' => [
            ['catalog_id' => 30, 'name' => 'HAND SOAP, liquid, 500mL', 'description' => 'Liquid hand soap for classroom sinks', 'unit' => 'bottle', 'qty' => 120, 'unit_price' => 43.60],
            ['catalog_id' => 25, 'name' => 'DETERGENT POWDER, all purpose', 'description' => 'Detergent powder for custodial support', 'unit' => 'pouch', 'qty' => 140, 'unit_price' => 54.89],
            ['catalog_id' => 26, 'name' => 'DISINFECTANT SPRAY', 'description' => 'Disinfectant spray for laboratory rooms', 'unit' => 'can', 'qty' => 85, 'unit_price' => 141.98],
        ],
    ],
    [
        'type' => 'common',
        'band' => '50000-200000',
        'target_total' => 126000,
        'title' => 'Instructional device support for smart classroom rollout',
        'items' => [
            ['catalog_id' => 15, 'name' => 'DOCUMENT CAMERA', 'description' => 'Document camera for hybrid instruction rooms', 'unit' => 'unit', 'qty' => 2, 'unit_price' => 23977.95],
            ['catalog_id' => 16, 'name' => 'MULTIMEDIA PROJECTOR', 'description' => 'Projector units for lecture halls', 'unit' => 'unit', 'qty' => 4, 'unit_price' => 16836.82],
            ['catalog_id' => 15, 'name' => 'DOCUMENT CAMERA', 'description' => 'Additional reserve units for shared classrooms', 'unit' => 'unit', 'qty' => 1, 'unit_price' => 10596.82],
        ],
    ],
    [
        'type' => 'common',
        'band' => '200000-300000',
        'target_total' => 248000,
        'title' => 'Campus audiovisual equipment refresh for large instruction rooms',
        'items' => [
            ['catalog_id' => 16, 'name' => 'MULTIMEDIA PROJECTOR', 'description' => 'Large-room projector package', 'unit' => 'unit', 'qty' => 10, 'unit_price' => 16836.82],
            ['catalog_id' => 15, 'name' => 'DOCUMENT CAMERA', 'description' => 'Lecture capture camera support package', 'unit' => 'unit', 'qty' => 3, 'unit_price' => 23977.95],
            ['catalog_id' => 16, 'name' => 'MULTIMEDIA PROJECTOR', 'description' => 'Reserve projector stock', 'unit' => 'unit', 'qty' => 1, 'unit_price' => 7697.95],
        ],
    ],
    [
        'type' => 'common',
        'band' => '300000-1000000',
        'target_total' => 612000,
        'title' => 'University-wide classroom equipment modernization package',
        'items' => [
            ['catalog_id' => 16, 'name' => 'MULTIMEDIA PROJECTOR', 'description' => 'Projector rollout for college classrooms', 'unit' => 'unit', 'qty' => 20, 'unit_price' => 16836.82],
            ['catalog_id' => 15, 'name' => 'DOCUMENT CAMERA', 'description' => 'Document camera rollout for demonstration rooms', 'unit' => 'unit', 'qty' => 8, 'unit_price' => 23977.95],
            ['catalog_id' => 16, 'name' => 'MULTIMEDIA PROJECTOR', 'description' => 'Spare deployment units', 'unit' => 'unit', 'qty' => 1, 'unit_price' => 76833.20],
        ],
    ],
    [
        'type' => 'supplemental',
        'band' => '0-5000',
        'target_total' => 4800,
        'title' => 'Short-term education software access for online advising',
        'items' => [
            ['name' => 'Video conferencing premium seats', 'description' => 'Two-month premium video conferencing seats for student advising and committee interviews.', 'unit' => 'license', 'qty' => 8, 'unit_price' => 600],
        ],
    ],
    [
        'type' => 'supplemental',
        'band' => '10000-50000',
        'target_total' => 32500,
        'title' => 'Specialized anti-plagiarism and writing assistance subscription',
        'items' => [
            ['name' => 'Anti-plagiarism software subscription', 'description' => 'Annual anti-plagiarism screening access for thesis and capstone manuscript review.', 'unit' => 'subscription', 'qty' => 1, 'unit_price' => 18500],
            ['name' => 'Academic writing support toolkit', 'description' => 'Department writing assistance toolkit for research offices and student support.', 'unit' => 'subscription', 'qty' => 1, 'unit_price' => 14000],
        ],
    ],
    [
        'type' => 'supplemental',
        'band' => '50000-200000',
        'target_total' => 132000,
        'title' => 'Creative and media production software package for campus information office',
        'items' => [
            ['name' => 'Creative design software suite', 'description' => 'Licensed design software for publications, campus campaigns, and multimedia outputs.', 'unit' => 'seat', 'qty' => 6, 'unit_price' => 18000],
            ['name' => 'Photo and video stock access', 'description' => 'Supplementary stock content package for official university communication outputs.', 'unit' => 'subscription', 'qty' => 1, 'unit_price' => 24000],
        ],
    ],
    [
        'type' => 'supplemental',
        'band' => '200000-300000',
        'target_total' => 245000,
        'title' => 'Learning platform server and virtualization software renewal',
        'items' => [
            ['name' => 'Virtualization platform renewal', 'description' => 'Enterprise virtualization renewal supporting learning management and internal web services.', 'unit' => 'license', 'qty' => 1, 'unit_price' => 145000],
            ['name' => 'Application server support package', 'description' => 'Server-side software support for central learning applications and backup services.', 'unit' => 'package', 'qty' => 1, 'unit_price' => 100000],
        ],
    ],
    [
        'type' => 'supplemental',
        'band' => '300000-1000000',
        'target_total' => 684000,
        'title' => 'University digital library and research database subscription package',
        'items' => [
            ['name' => 'Digital library database subscription', 'description' => 'Access package for peer-reviewed journals, e-books, and research indexing services.', 'unit' => 'subscription', 'qty' => 1, 'unit_price' => 420000],
            ['name' => 'Research analytics platform', 'description' => 'Analytics and citation monitoring suite for institutional research productivity tracking.', 'unit' => 'subscription', 'qty' => 1, 'unit_price' => 264000],
        ],
    ],
];

try {
    $db->begin_transaction();

    cleanup_existing_seed($db);

    $templatePrRows = qa($db, "SELECT department_id, fund_source_id FROM tblpr_requests WHERE id = 1 LIMIT 1");
    $templatePr = !empty($templatePrRows) ? $templatePrRows[0] : null;
    $departmentId = !empty($templatePr['department_id']) ? (int) $templatePr['department_id'] : get_first_id($db, 'tblprocurement_departments', 'is_active = 1', 'id ASC');
    $generalCommonId = get_first_id($db, 'tblprocurement_general_descriptions', "name LIKE '%Common%'", 'id ASC');
    $generalNonCseId = get_first_id($db, 'tblprocurement_general_descriptions', "name LIKE '%Non-Common%'", 'id ASC');
    $categoryOfficeId = get_first_id($db, 'tblprocurement_categories', "name LIKE '%Office%'", 'id ASC');
    $categoryItId = get_first_id($db, 'tblprocurement_categories', "name LIKE '%IT%'", 'id ASC');
    $projectTypeId = get_first_id($db, 'tblprocurement_project_types', "name LIKE '%MOOE%'", 'id ASC');
    $modeId = get_first_id($db, 'tblprocurement_modes', "is_active = 1", 'id ASC');
    $fundSourceId = !empty($templatePr['fund_source_id']) ? (int) $templatePr['fund_source_id'] : get_first_id($db, 'tblprocurement_fund_sources', "is_active = 1", 'id ASC');

    if ($departmentId <= 0 || $projectTypeId <= 0 || $modeId <= 0 || $fundSourceId <= 0) {
        throw new RuntimeException('Missing required reference data for procurement seed.');
    }

    $requesters = [
        find_staff_id($db, ['mock.enduser1@clsu.local'], 4),
        find_staff_id($db, ['mock.enduser2@clsu.local'], 5),
        find_staff_id($db, ['mock.enduser3@clsu.local'], 6),
        find_staff_id($db, ['mock.enduser4@clsu.local'], 7),
        find_staff_id($db, ['mock.enduser5@clsu.local'], 8),
    ];
    $staffMap = [
        'procurement_buyer' => find_staff_id($db, ['ronnie@clsu.gov.ph', 'raiden@raiden.com'], 2),
        'dept_head' => find_staff_id($db, ['mock.depthead@clsu.local'], 10),
        'bac_secretariat' => find_staff_id($db, ['mock.bac@clsu.local'], 11),
        'budget_office' => find_staff_id($db, ['mock.fund@clsu.local'], 12),
        'accounting_office' => find_staff_id($db, ['mock.fms@clsu.local'], 13),
        'internal_audit' => find_staff_id($db, ['mock.fms@clsu.local'], 13),
        'vp_admin' => find_staff_id($db, ['mock.vpadmin@clsu.local'], 14),
        'cashier' => find_staff_id($db, ['mock.bac@clsu.local'], 11),
    ];
    $templateAssignments = get_template_role_assignments($db);

    $stageMap = qa($db, "SELECT stage_order, stage_code, stage_name, assigned_role, is_manual_status, is_returnable FROM tblpr_method_stages WHERE method_code = 'svp' ORDER BY stage_order ASC");
    if (empty($stageMap)) {
        throw new RuntimeException('No workflow stage map found for method code svp.');
    }

    $year = (int) date('Y');
    $now = date('Y-m-d H:i:s');
    $createdCount = 0;

    foreach ($dataset as $index => $record) {
        $requesterId = $requesters[$index % count($requesters)];
        $isCommon = $record['type'] === 'common';
        $ppmpType = $isCommon ? 'common' : 'supplemental';
        $generalDescriptionId = $isCommon ? ($generalCommonId ?: 1) : ($generalNonCseId ?: 2);
        $categoryId = $isCommon ? ($categoryOfficeId ?: 1) : ($categoryItId ?: 2);
        $ppmpNumber = sprintf('PPMP-RFQTEST-%d-%03d', $year, $index + 1);
        $prNumber = sprintf('PR-RFQTEST-%d-%03d', $year, $index + 1);
        $costCenter = sprintf('RFQTEST-%s-%03d', strtoupper($isCommon ? 'CSE' : 'NCSE'), $index + 1);
        $createdAt = date('Y-m-d H:i:s', strtotime("-" . (20 - $index) . " days"));
        $submittedAt = date('Y-m-d H:i:s', strtotime($createdAt . ' +1 day'));
        $completedAt = date('Y-m-d H:i:s', strtotime($submittedAt . ' +2 days'));
        $ppmpPurpose = sprintf('RFQ TEST SEED %02d - %s [%s]', $index + 1, $record['title'], $record['band']);

        q($db, "INSERT INTO tblprocurement_ppmp (
            control_number, ppmp_type, staff_id, department_id, cost_center, has_unresolved_non_cse_items, unresolved_non_cse_count,
            project_purpose, general_description_id, category_id, project_type_id, mode_of_procurement_id, final_mode_of_procurement_id,
            pre_procurement_conference, start_procurement, end_procurement, expected_delivery, fund_source_id,
            estimated_budget, total_amount, current_stage, overall_status, is_submitted, submitted_at, enduser_signed_at, completed_at, created_at, updated_at
        ) VALUES (
            " . esc($db, $ppmpNumber) . ",
            " . esc($db, $ppmpType) . ",
            {$requesterId},
            {$departmentId},
            " . esc($db, $costCenter) . ",
            0,
            0,
            " . esc($db, $ppmpPurpose) . ",
            {$generalDescriptionId},
            {$categoryId},
            {$projectTypeId},
            {$modeId},
            {$modeId},
            'N/A',
            " . esc($db, date('Y-m-d', strtotime($createdAt . ' +7 days'))) . ",
            " . esc($db, date('Y-m-d', strtotime($createdAt . ' +21 days'))) . ",
            " . esc($db, date('Y-m-d', strtotime($createdAt . ' +35 days'))) . ",
            {$fundSourceId},
            0.00,
            0.00,
            11,
            'approved',
            1,
            " . esc($db, $submittedAt) . ",
            " . esc($db, $submittedAt) . ",
            " . esc($db, $completedAt) . ",
            " . esc($db, $createdAt) . ",
            " . esc($db, $now) . "
        )");
        $ppmpId = (int) $db->insert_id;

        $totalAmount = 0.0;
        foreach ($record['items'] as $lineIndex => $item) {
            $lineTotal = round(((float) $item['qty']) * ((float) $item['unit_price']), 2);
            $totalAmount += $lineTotal;

            if ($isCommon) {
                q($db, "INSERT INTO tblprocurement_ppmp_common_items (
                    ppmp_id, item_id, quantity, unit_price, total_price, remarks, sort_order, created_at
                ) VALUES (
                    {$ppmpId},
                    " . (int) $item['catalog_id'] . ",
                    " . (int) $item['qty'] . ",
                    " . number_sql($item['unit_price']) . ",
                    " . number_sql($lineTotal) . ",
                    " . esc($db, 'RFQ test seed common item') . ",
                    {$lineIndex},
                    " . esc($db, $createdAt) . "
                )");
            } else {
                q($db, "INSERT INTO tblprocurement_ppmp_items (
                    ppmp_id, product_name, product_variant, product_description, quantity, unit, unit_price, total_price, remarks,
                    source_link, catalog_reference, review_resolution_type, review_status, review_catalog_item_id, reviewed_by, reviewed_at, review_notes,
                    sort_order, created_at, updated_at
                ) VALUES (
                    {$ppmpId},
                    " . esc($db, $item['name']) . ",
                    '',
                    " . esc($db, $item['description']) . ",
                    " . (int) $item['qty'] . ",
                    " . esc($db, $item['unit']) . ",
                    " . number_sql($item['unit_price']) . ",
                    " . number_sql($lineTotal) . ",
                    " . esc($db, 'RFQ test seed supplemental item') . ",
                    '',
                    '',
                    'accepted_as_new_catalog_item',
                    'resolved',
                    NULL,
                    {$staffMap['bac_secretariat']},
                    " . esc($db, $completedAt) . ",
                    " . esc($db, 'Pre-resolved for RFQ testing dataset.') . ",
                    {$lineIndex},
                    " . esc($db, $createdAt) . ",
                    " . esc($db, $now) . "
                )");
            }
        }

        q($db, "UPDATE tblprocurement_ppmp
                SET estimated_budget = " . number_sql($totalAmount) . ",
                    total_amount = " . number_sql($totalAmount) . "
                WHERE id = {$ppmpId}");

        q($db, "INSERT INTO tblprocurement_purchase_requests (
            ppmp_id, pur_request_id, pr_number, staff_id, purpose, status, created_at, updated_at
        ) VALUES (
            {$ppmpId},
            NULL,
            " . esc($db, $prNumber) . ",
            {$requesterId},
            " . esc($db, $ppmpPurpose) . ",
            'approved',
            " . esc($db, $createdAt) . ",
            " . esc($db, $now) . "
        )");
        $bridgeId = (int) $db->insert_id;

        q($db, "INSERT INTO tblpr_requests (
            ppmp_id, pr_number, pr_date, staff_id, department_id, purpose, general_description_id, fund_source_id,
            abc_amount, procurement_type, current_stage, overall_status, is_submitted, submitted_at, dept_head_signed_at, bac_reviewed_at, completed_at, created_at, updated_at
        ) VALUES (
            {$ppmpId},
            " . esc($db, $prNumber) . ",
            " . esc($db, date('Y-m-d', strtotime($completedAt))) . ",
            {$requesterId},
            {$departmentId},
            " . esc($db, $ppmpPurpose) . ",
            {$generalDescriptionId},
            {$fundSourceId},
            " . number_sql($totalAmount) . ",
            'svp',
            5,
            'pending',
            1,
            " . esc($db, $submittedAt) . ",
            " . esc($db, date('Y-m-d H:i:s', strtotime($submittedAt . ' +12 hours'))) . ",
            " . esc($db, date('Y-m-d H:i:s', strtotime($submittedAt . ' +1 day'))) . ",
            NULL,
            " . esc($db, $createdAt) . ",
            " . esc($db, $now) . "
        )");
        $prId = (int) $db->insert_id;

        q($db, "UPDATE tblprocurement_purchase_requests
                SET pur_request_id = {$prId},
                    pr_number = " . esc($db, $prNumber) . ",
                    status = 'linked',
                    updated_at = " . esc($db, $now) . "
                WHERE id = {$bridgeId}");

        foreach ($record['items'] as $lineIndex => $item) {
            $lineTotal = round(((float) $item['qty']) * ((float) $item['unit_price']), 2);
            if ($isCommon) {
                $ppmpItemRow = qa($db, "SELECT id FROM tblprocurement_ppmp_common_items WHERE ppmp_id = {$ppmpId} ORDER BY id ASC LIMIT {$lineIndex},1");
                $ppmpItemId = !empty($ppmpItemRow) ? (int) $ppmpItemRow[0]['id'] : 0;
                $itemName = $item['name'];
                $description = $item['description'];
            } else {
                $ppmpItemRow = qa($db, "SELECT id FROM tblprocurement_ppmp_items WHERE ppmp_id = {$ppmpId} ORDER BY id ASC LIMIT {$lineIndex},1");
                $ppmpItemId = !empty($ppmpItemRow) ? (int) $ppmpItemRow[0]['id'] : 0;
                $itemName = $item['name'];
                $description = $item['description'];
            }

            q($db, "INSERT INTO tblpr_request_items (
                pr_id, ppmp_item_id, ppmp_item_type, item_name, description, unit, quantity, unit_price, total_price, fund_source, stock_no, sort_order
            ) VALUES (
                {$prId},
                {$ppmpItemId},
                " . esc($db, $isCommon ? 'common' : 'supplemental') . ",
                " . esc($db, $itemName) . ",
                " . esc($db, $description) . ",
                " . esc($db, $item['unit']) . ",
                " . number_sql($item['qty']) . ",
                " . number_sql($item['unit_price']) . ",
                " . number_sql($lineTotal) . ",
                " . esc($db, 'GAA') . ",
                '',
                {$lineIndex}
            )");
        }

        foreach ($stageMap as $stepIndex => $stage) {
            $stageCode = (string) $stage['stage_code'];
            $status = 'pending';
            $activatedAt = null;
            $completedAtStep = null;
            if (in_array($stageCode, ['pr_draft', 'dept_head_review', 'bac_review'], true)) {
                $status = 'completed';
                $activatedAt = date('Y-m-d H:i:s', strtotime($createdAt . " +" . $stepIndex . " hours"));
                $completedAtStep = date('Y-m-d H:i:s', strtotime($activatedAt . ' +30 minutes'));
            } elseif ($stageCode === 'rfq_creation') {
                $status = 'current';
                $activatedAt = date('Y-m-d H:i:s', strtotime($completedAt . ' +1 hour'));
            }

            $assignedUserIds = get_stage_assignment_ids($staffMap, $templateAssignments, (string) $stage['assigned_role'], $requesterId);
            q($db, "INSERT INTO tblpr_workflow_steps (
                pr_id, step_number, step_code, step_label, role_required, status, is_optional, allow_return, assigned_user_ids, activated_at, completed_at, created_at, updated_at
            ) VALUES (
                {$prId},
                " . ($stepIndex + 1) . ",
                " . esc($db, $stageCode) . ",
                " . esc($db, $stage['stage_name']) . ",
                " . esc($db, $stage['assigned_role']) . ",
                " . esc($db, $status) . ",
                " . (!empty($stage['is_manual_status']) ? 1 : 0) . ",
                " . (int) ($stage['is_returnable'] ?? 1) . ",
                " . esc($db, json_encode($assignedUserIds)) . ",
                " . esc($db, $activatedAt) . ",
                " . esc($db, $completedAtStep) . ",
                " . esc($db, $createdAt) . ",
                " . esc($db, $now) . "
            )");
            $stepId = (int) $db->insert_id;

            foreach ($assignedUserIds as $assignedUserId) {
                q($db, "INSERT INTO tblpr_workflow_step_assignments (workflow_step_id, staff_id, assigned_at)
                        VALUES ({$stepId}, " . (int) $assignedUserId . ", " . esc($db, $activatedAt ?: $createdAt) . ")");
            }
        }

        $createdCount++;
    }

    $db->commit();

    echo "RFQ test dataset created successfully." . PHP_EOL;
    echo "PPMP/PR pairs created: {$createdCount}" . PHP_EOL;
    echo "Prefix used: RFQ TEST SEED / PR-RFQTEST / PPMP-RFQTEST" . PHP_EOL;
    echo "PRs were seeded as RFQ-ready (current step: rfq_creation)." . PHP_EOL;
    echo "Procurement buyer assignment defaulted to staff ID {$staffMap['procurement_buyer']}." . PHP_EOL;
} catch (Throwable $e) {
    $db->rollback();
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
