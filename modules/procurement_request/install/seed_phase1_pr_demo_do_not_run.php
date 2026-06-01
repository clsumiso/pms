<?php

define('BASEPATH', __DIR__);
define('APPPATH', dirname(__DIR__, 3) . '/application/');
define('FCPATH', dirname(__DIR__, 3) . '/');

require APPPATH . 'config/app-config.php';
require APPPATH . 'config/constants.php';
require APPPATH . 'third_party/phpass.php';

$mysqli = new mysqli(APP_DB_HOSTNAME, APP_DB_USERNAME, APP_DB_PASSWORD, APP_DB_NAME);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Database connection failed: " . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

$hasher = new PasswordHash(PHPASS_HASH_STRENGTH, PHPASS_HASH_PORTABLE);
$sharedPassword = 'Procurement123!';
$sharedHash = $hasher->HashPassword($sharedPassword);
$year = (int) date('Y');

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
    return "'" . $db->real_escape_string($value) . "'";
}

function slugify($value)
{
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    return trim($value, '-') ?: 'seed-user';
}

function upsert_staff(mysqli $db, array $staff, $passwordHash)
{
    $email = esc($db, $staff['email']);
    $rows = qa($db, "SELECT staffid FROM tblstaff WHERE email = {$email} LIMIT 1");
    $slug = esc($db, slugify($staff['firstname'] . ' ' . $staff['lastname']));
    $hasPosition = !empty(qa($db, "SHOW COLUMNS FROM tblstaff LIKE 'position'"));

    if (!empty($rows)) {
        $staffId = (int) $rows[0]['staffid'];
        q($db, "UPDATE tblstaff
                SET firstname = " . esc($db, $staff['firstname']) . ",
                    lastname = " . esc($db, $staff['lastname']) . ",
                    " . ($hasPosition ? ("position = " . esc($db, $staff['position']) . ",") : '') . "
                    password = " . esc($db, $passwordHash) . ",
                    active = 1,
                    admin = 0,
                    is_not_staff = 0,
                    media_path_slug = {$slug}
                WHERE staffid = {$staffId}");
        return $staffId;
    }

    $columns = [
        'email',
        'firstname',
        'lastname',
    ];
    if ($hasPosition) {
        $columns[] = 'position';
    }
    $columns = array_merge($columns, [
        'password',
        'datecreated',
        'admin',
        'active',
        'default_language',
        'direction',
        'media_path_slug',
        'is_not_staff',
        'hourly_rate',
    ]);

    $values = [
        esc($db, $staff['email']),
        esc($db, $staff['firstname']),
        esc($db, $staff['lastname']),
    ];
    if ($hasPosition) {
        $values[] = esc($db, $staff['position']);
    }
    $values = array_merge($values, [
        esc($db, $passwordHash),
        'NOW()',
        '0',
        '1',
        "'english'",
        "'ltr'",
        $slug,
        '0',
        '0.00',
    ]);

    q($db, "INSERT INTO tblstaff (" . implode(', ', $columns) . ")
        VALUES (
            " . implode(",\n            ", $values) . "
        )");

    return (int) $db->insert_id;
}

function sync_procurement_role(mysqli $db, $staffId, $roleType, $departmentId, array $permissions)
{
    q($db, "DELETE FROM tblprocurement_roles
            WHERE staff_id = {$staffId}
              AND role_type = " . esc($db, $roleType));

    q($db, "INSERT INTO tblprocurement_roles (
            staff_id, role_type, department_id, permissions, is_active, assigned_by, created_at
        ) VALUES (
            {$staffId},
            " . esc($db, $roleType) . ",
            " . ($departmentId ? (int) $departmentId : 'NULL') . ",
            " . esc($db, json_encode($permissions)) . ",
            1,
            1,
            NOW()
        )");
}

function build_ppmp_items(mysqli $db, $ppmpId, array $catalogItems, $seedOffset)
{
    $total = 0;

    foreach (array_slice($catalogItems, $seedOffset, 3) as $index => $item) {
        $qty = 1 + $index;
        $unitPrice = (float) $item['rate'] > 0 ? (float) $item['rate'] : (650 + ($index * 175));
        $lineTotal = $qty * $unitPrice;
        $total += $lineTotal;

        q($db, "INSERT INTO tblprocurement_ppmp_items (
                ppmp_id, product_name, product_variant, product_description, quantity, unit, unit_price, total_price, remarks, sort_order, created_at
            ) VALUES (
                {$ppmpId},
                " . esc($db, $item['description']) . ",
                " . esc($db, 'Seed Option ' . chr(65 + $index)) . ",
                " . esc($db, $item['long_description'] ?: ('Seed specification for catalog item #' . $item['id'])) . ",
                {$qty},
                " . esc($db, $item['unit'] ?: 'unit') . ",
                " . number_format($unitPrice, 2, '.', '') . ",
                " . number_format($lineTotal, 2, '.', '') . ",
                " . esc($db, 'Phase 1 PR demo line item') . ",
                {$index},
                NOW()
            )");
    }

    return $total;
}

function insert_ppmp(mysqli $db, array $data)
{
    q($db, "INSERT INTO tblprocurement_ppmp (
            control_number, ppmp_type, staff_id, department_id, project_purpose, general_description_id, category_id,
            project_type_id, mode_of_procurement_id, final_mode_of_procurement_id, pre_procurement_conference,
            start_procurement, end_procurement, expected_delivery, fund_source_id, estimated_budget, total_amount,
            current_stage, overall_status, is_submitted, submitted_at, enduser_signed_at, completed_at, created_at
        ) VALUES (
            " . esc($db, $data['control_number']) . ",
            'supplemental',
            {$data['staff_id']},
            {$data['department_id']},
            " . esc($db, $data['project_purpose']) . ",
            {$data['general_description_id']},
            {$data['category_id']},
            {$data['project_type_id']},
            {$data['mode_of_procurement_id']},
            {$data['final_mode_of_procurement_id']},
            " . esc($db, 'No') . ",
            " . esc($db, $data['start_procurement']) . ",
            " . esc($db, $data['end_procurement']) . ",
            " . esc($db, $data['expected_delivery']) . ",
            {$data['fund_source_id']},
            " . number_format($data['estimated_budget'], 2, '.', '') . ",
            " . number_format($data['total_amount'], 2, '.', '') . ",
            11,
            'approved',
            1,
            " . esc($db, $data['submitted_at']) . ",
            " . esc($db, $data['submitted_at']) . ",
            " . esc($db, $data['completed_at']) . ",
            " . esc($db, $data['created_at']) . "
        )");

    return (int) $db->insert_id;
}

function insert_ppmp_approval(mysqli $db, $ppmpId, $stageId, $staffId, $comment, $createdAt)
{
    q($db, "INSERT INTO tblprocurement_ppmp_approvals (
            ppmp_id, stage_id, staff_id, action, comment, created_at
        ) VALUES (
            {$ppmpId},
            {$stageId},
            {$staffId},
            'approved',
            " . esc($db, $comment) . ",
            " . esc($db, $createdAt) . "
        )");
}

function insert_pr(mysqli $db, array $data)
{
    q($db, "INSERT INTO tblpr_requests (
            ppmp_id, pr_number, pr_date, staff_id, department_id, purpose, general_description_id, fund_source_id,
            abc_amount, procurement_type, current_stage, overall_status, is_submitted, submitted_at,
            dept_head_signed_at, bac_reviewed_at, completed_at, created_at, updated_at
        ) VALUES (
            {$data['ppmp_id']},
            " . ($data['pr_number'] ? esc($db, $data['pr_number']) : 'NULL') . ",
            " . ($data['pr_date'] ? esc($db, $data['pr_date']) : 'NULL') . ",
            {$data['staff_id']},
            {$data['department_id']},
            " . esc($db, $data['purpose']) . ",
            {$data['general_description_id']},
            {$data['fund_source_id']},
            " . number_format($data['abc_amount'], 2, '.', '') . ",
            'svp',
            {$data['current_stage']},
            " . esc($db, $data['overall_status']) . ",
            {$data['is_submitted']},
            " . ($data['submitted_at'] ? esc($db, $data['submitted_at']) : 'NULL') . ",
            " . ($data['dept_head_signed_at'] ? esc($db, $data['dept_head_signed_at']) : 'NULL') . ",
            " . ($data['bac_reviewed_at'] ? esc($db, $data['bac_reviewed_at']) : 'NULL') . ",
            " . ($data['completed_at'] ? esc($db, $data['completed_at']) : 'NULL') . ",
            " . esc($db, $data['created_at']) . ",
            " . esc($db, $data['updated_at']) . "
        )");

    return (int) $db->insert_id;
}

function insert_pr_items_from_ppmp(mysqli $db, $prId, $ppmpId, $fundLabel)
{
    $items = qa($db, "SELECT id, product_name, product_description, unit, quantity, unit_price, total_price
                      FROM tblprocurement_ppmp_items
                      WHERE ppmp_id = {$ppmpId}
                      ORDER BY sort_order ASC");

    foreach ($items as $index => $item) {
        q($db, "INSERT INTO tblpr_request_items (
                pr_id, ppmp_item_id, ppmp_item_type, item_name, description, unit, quantity, unit_price, total_price, fund_source, stock_no, sort_order
            ) VALUES (
                {$prId},
                " . (int) $item['id'] . ",
                'supplemental',
                " . esc($db, $item['product_name']) . ",
                " . esc($db, $item['product_description']) . ",
                " . esc($db, $item['unit']) . ",
                " . number_format((float) $item['quantity'], 2, '.', '') . ",
                " . number_format((float) $item['unit_price'], 2, '.', '') . ",
                " . number_format((float) $item['total_price'], 2, '.', '') . ",
                " . esc($db, $fundLabel) . ",
                " . esc($db, 'SEED-' . str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT)) . ",
                {$index}
            )");
    }
}

function insert_pr_approval(mysqli $db, $prId, $stage, $staffId, $action, $comment, $createdAt, $returnToStage = null)
{
    q($db, "INSERT INTO tblpr_approvals (
            pr_id, stage, staff_id, action, return_to_stage, comment, created_at
        ) VALUES (
            {$prId},
            {$stage},
            {$staffId},
            " . esc($db, $action) . ",
            " . ($returnToStage === null ? 'NULL' : (int) $returnToStage) . ",
            " . esc($db, $comment) . ",
            " . esc($db, $createdAt) . "
        )");
}

try {
    $mysqli->begin_transaction();

    $department = qa($mysqli, "SELECT id, name FROM tblprocurement_departments ORDER BY id ASC LIMIT 1");
    $general = qa($mysqli, "SELECT id FROM tblprocurement_general_descriptions ORDER BY id ASC LIMIT 1");
    $category = qa($mysqli, "SELECT id FROM tblprocurement_categories ORDER BY id ASC LIMIT 1");
    $projectType = qa($mysqli, "SELECT id FROM tblprocurement_project_types ORDER BY id ASC LIMIT 1");
    $mode = qa($mysqli, "SELECT id FROM tblprocurement_modes ORDER BY id ASC LIMIT 1");
    $fund = qa($mysqli, "SELECT id, name, code FROM tblprocurement_fund_sources ORDER BY id ASC LIMIT 1");
    $catalogItems = qa($mysqli, "SELECT id, description, long_description, rate, unit FROM tblitems ORDER BY id ASC LIMIT 12");

    if (empty($department) || empty($general) || empty($category) || empty($projectType) || empty($mode) || empty($fund) || count($catalogItems) < 3) {
        throw new RuntimeException('Missing procurement setup data. Ensure departments, descriptions, categories, project types, modes, fund sources, and items exist first.');
    }

    if ($mysqli->query("SHOW COLUMNS FROM tblprocurement_purchase_requests LIKE 'pur_request_id'")->num_rows === 0) {
        throw new RuntimeException('Bridge column pur_request_id is missing. Run the procurement_request module install/activation first.');
    }

    $departmentId = (int) $department[0]['id'];
    $generalId = (int) $general[0]['id'];
    $categoryId = (int) $category[0]['id'];
    $projectTypeId = (int) $projectType[0]['id'];
    $modeId = (int) $mode[0]['id'];
    $fundId = (int) $fund[0]['id'];
    $fundLabel = trim($fund[0]['name'] . (!empty($fund[0]['code']) ? ' (' . $fund[0]['code'] . ')' : ''));

    $staffMap = [
        'end_user' => [
            'email' => 'demo.pr.enduser@clsu.local',
            'firstname' => 'Patricia',
            'lastname' => 'Flores',
            'position' => 'Administrative Aide',
        ],
        'dept_head' => [
            'email' => 'demo.pr.depthead@clsu.local',
            'firstname' => 'Daniel',
            'lastname' => 'Soriano',
            'position' => 'Department Head',
        ],
        'bac_secretariat' => [
            'email' => 'demo.pr.bac@clsu.local',
            'firstname' => 'Bea',
            'lastname' => 'Cordero',
            'position' => 'BAC Secretariat Officer',
        ],
    ];

    $staffIds = [];
    foreach ($staffMap as $role => $staff) {
        $staffIds[$role] = upsert_staff($mysqli, $staff, $sharedHash);
    }

    sync_procurement_role($mysqli, $staffIds['end_user'], 'end_user', $departmentId, ['view_own', 'create', 'edit', 'delete']);
    sync_procurement_role($mysqli, $staffIds['dept_head'], 'dept_head', $departmentId, ['view', 'approve']);
    sync_procurement_role($mysqli, $staffIds['bac_secretariat'], 'bac_secretariat', null, ['view', 'approve', 'create_pr']);

    $seedPpmps = qa($mysqli, "SELECT id FROM tblprocurement_ppmp WHERE project_purpose LIKE 'PR Demo Seed %'");
    $seedPrs = qa($mysqli, "SELECT id FROM tblpr_requests WHERE purpose LIKE 'PR Demo Seed %'");

    if (!empty($seedPrs)) {
        $prIds = implode(',', array_map(function ($row) {
            return (int) $row['id'];
        }, $seedPrs));
        q($mysqli, "DELETE FROM tblpr_approvals WHERE pr_id IN ({$prIds})");
        q($mysqli, "DELETE FROM tblpr_request_items WHERE pr_id IN ({$prIds})");
        q($mysqli, "DELETE FROM tblpr_requests WHERE id IN ({$prIds})");
        q($mysqli, "UPDATE tblprocurement_purchase_requests
                    SET pur_request_id = NULL, pr_number = NULL, status = 'draft'
                    WHERE pur_request_id IN ({$prIds})");
    }

    if (!empty($seedPpmps)) {
        $ppmpIds = implode(',', array_map(function ($row) {
            return (int) $row['id'];
        }, $seedPpmps));
        q($mysqli, "DELETE FROM tblprocurement_purchase_requests WHERE ppmp_id IN ({$ppmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_approvals WHERE ppmp_id IN ({$ppmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_items WHERE ppmp_id IN ({$ppmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp WHERE id IN ({$ppmpIds})");
    }

    $scenarioLabels = [
        'ready' => 'Ready For PR Creation',
        'draft' => 'Draft Purchase Request',
        'dept_review' => 'Pending Department Head Review',
        'bac_review' => 'Pending BAC Review',
        'completed' => 'Completed Purchase Request',
    ];

    $created = [];
    $seedIndex = 1;
    foreach ($scenarioLabels as $key => $label) {
        $createdAt = date('Y-m-d H:i:s', strtotime("-" . (10 - $seedIndex) . " days 08:00:00"));
        $submittedAt = date('Y-m-d H:i:s', strtotime($createdAt . ' +1 day'));
        $completedAt = date('Y-m-d H:i:s', strtotime($createdAt . ' +4 days'));
        $controlNumber = sprintf('PPMP-PRDEMO-%d-%03d', $year, $seedIndex);
        $projectPurpose = 'PR Demo Seed ' . $label . ' for office supply and operational support';

        $ppmpId = insert_ppmp($mysqli, [
            'control_number' => $controlNumber,
            'staff_id' => $staffIds['end_user'],
            'department_id' => $departmentId,
            'project_purpose' => $projectPurpose,
            'general_description_id' => $generalId,
            'category_id' => $categoryId,
            'project_type_id' => $projectTypeId,
            'mode_of_procurement_id' => $modeId,
            'final_mode_of_procurement_id' => $modeId,
            'fund_source_id' => $fundId,
            'estimated_budget' => 0,
            'total_amount' => 0,
            'submitted_at' => $submittedAt,
            'completed_at' => $completedAt,
            'created_at' => $createdAt,
            'start_procurement' => date('Y-m-d', strtotime($createdAt . ' +5 days')),
            'end_procurement' => date('Y-m-d', strtotime($createdAt . ' +15 days')),
            'expected_delivery' => date('Y-m-d', strtotime($createdAt . ' +30 days')),
        ]);

        $ppmpTotal = build_ppmp_items($mysqli, $ppmpId, $catalogItems, $seedIndex - 1);
        q($mysqli, "UPDATE tblprocurement_ppmp
                    SET estimated_budget = " . number_format($ppmpTotal, 2, '.', '') . ",
                        total_amount = " . number_format($ppmpTotal, 2, '.', '') . "
                    WHERE id = {$ppmpId}");

        insert_ppmp_approval($mysqli, $ppmpId, 2, $staffIds['end_user'], 'End User signed and submitted.', $submittedAt);
        insert_ppmp_approval($mysqli, $ppmpId, 3, $staffIds['dept_head'], 'Department Head approved the PPMP.', date('Y-m-d H:i:s', strtotime($submittedAt . ' +1 day')));
        insert_ppmp_approval($mysqli, $ppmpId, 4, $staffIds['bac_secretariat'], 'BAC Secretariat reviewed and recorded the PPMP.', date('Y-m-d H:i:s', strtotime($submittedAt . ' +2 day')));
        insert_ppmp_approval($mysqli, $ppmpId, 10, $staffIds['bac_secretariat'], 'BAC recording completed.', $completedAt);

        $created[$key] = [
            'ppmp_id' => $ppmpId,
            'ppmp_control' => $controlNumber,
            'purpose' => $projectPurpose,
            'total' => $ppmpTotal,
        ];

        $seedIndex++;
    }

    $prScenarios = [
        'draft' => [
            'current_stage' => 1,
            'overall_status' => 'pending',
            'is_submitted' => 0,
            'pr_number' => null,
            'pr_date' => null,
        ],
        'dept_review' => [
            'current_stage' => 3,
            'overall_status' => 'pending',
            'is_submitted' => 1,
            'pr_number' => null,
            'pr_date' => null,
        ],
        'bac_review' => [
            'current_stage' => 4,
            'overall_status' => 'pending',
            'is_submitted' => 1,
            'pr_number' => null,
            'pr_date' => null,
        ],
        'completed' => [
            'current_stage' => 5,
            'overall_status' => 'approved',
            'is_submitted' => 1,
            'pr_number' => sprintf('PR-DEMO-%d-001', $year),
            'pr_date' => date('Y-m-d'),
        ],
    ];

    foreach ($prScenarios as $key => $state) {
        $ppmpId = $created[$key]['ppmp_id'];
        $purpose = 'PR Demo Seed ' . $scenarioLabels[$key] . ' derived from ' . $created[$key]['ppmp_control'];
        $createdAt = date('Y-m-d H:i:s', strtotime('-2 days 09:00:00'));
        $submittedAt = $state['is_submitted'] ? date('Y-m-d H:i:s', strtotime('-1 day 09:30:00')) : null;
        $deptApprovedAt = ((int) $state['current_stage'] >= 4 || $state['overall_status'] === 'approved') ? date('Y-m-d H:i:s', strtotime('-1 day 13:00:00')) : null;
        $bacReviewedAt = ($state['overall_status'] === 'approved') ? date('Y-m-d H:i:s', strtotime('-1 day 16:00:00')) : null;
        $completedAt = ($state['overall_status'] === 'approved') ? date('Y-m-d H:i:s', strtotime('-1 day 16:15:00')) : null;

        q($mysqli, "INSERT INTO tblprocurement_purchase_requests (ppmp_id, staff_id, purpose, status, created_at)
                    VALUES (
                        {$ppmpId},
                        {$staffIds['end_user']},
                        " . esc($mysqli, $purpose) . ",
                        " . esc($mysqli, $state['overall_status'] === 'approved' ? 'approved' : 'draft') . ",
                        NOW()
                    )");
        $bridgeId = (int) $mysqli->insert_id;

        $prId = insert_pr($mysqli, [
            'ppmp_id' => $ppmpId,
            'pr_number' => $state['pr_number'],
            'pr_date' => $state['pr_date'],
            'staff_id' => $staffIds['end_user'],
            'department_id' => $departmentId,
            'purpose' => $purpose,
            'general_description_id' => $generalId,
            'fund_source_id' => $fundId,
            'abc_amount' => $created[$key]['total'],
            'current_stage' => $state['current_stage'],
            'overall_status' => $state['overall_status'],
            'is_submitted' => $state['is_submitted'],
            'submitted_at' => $submittedAt,
            'dept_head_signed_at' => $deptApprovedAt,
            'bac_reviewed_at' => $bacReviewedAt,
            'completed_at' => $completedAt,
            'created_at' => $createdAt,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        insert_pr_items_from_ppmp($mysqli, $prId, $ppmpId, $fundLabel);

        q($mysqli, "UPDATE tblprocurement_purchase_requests
                    SET pur_request_id = {$prId},
                        pr_number = " . ($state['pr_number'] ? esc($mysqli, $state['pr_number']) : 'NULL') . ",
                        status = " . esc($mysqli, $state['overall_status'] === 'approved' ? 'approved' : 'draft') . "
                    WHERE id = {$bridgeId}");

        if ($submittedAt) {
            insert_pr_approval($mysqli, $prId, 1, $staffIds['end_user'], 'submitted', 'Purchase Request submitted for Department Head review.', $submittedAt);
        }
        if ($deptApprovedAt) {
            insert_pr_approval($mysqli, $prId, 3, $staffIds['dept_head'], 'approved', 'Department Head approved the request.', $deptApprovedAt);
        }
        if ($bacReviewedAt) {
            insert_pr_approval($mysqli, $prId, 4, $staffIds['bac_secretariat'], 'approved', 'BAC Secretariat assigned the PR number and completed the request.', $bacReviewedAt);
        }

        $created[$key]['pr_id'] = $prId;
        $created[$key]['pr_number'] = $state['pr_number'];
    }

    $mysqli->commit();

    echo "Phase 1 PR demo seed completed successfully." . PHP_EOL;
    echo "Shared login password: {$sharedPassword}" . PHP_EOL;
    echo "End User: " . $staffMap['end_user']['email'] . PHP_EOL;
    echo "Department Head: " . $staffMap['dept_head']['email'] . PHP_EOL;
    echo "BAC Secretariat: " . $staffMap['bac_secretariat']['email'] . PHP_EOL;
    echo PHP_EOL;
    echo "Created demo records:" . PHP_EOL;
    echo "- Approved PPMP ready for PR creation: " . $created['ready']['ppmp_control'] . " (PPMP ID " . $created['ready']['ppmp_id'] . ")" . PHP_EOL;
    echo "- Draft PR: PR ID " . $created['draft']['pr_id'] . " linked to " . $created['draft']['ppmp_control'] . PHP_EOL;
    echo "- Dept Head review PR: PR ID " . $created['dept_review']['pr_id'] . " linked to " . $created['dept_review']['ppmp_control'] . PHP_EOL;
    echo "- BAC review PR: PR ID " . $created['bac_review']['pr_id'] . " linked to " . $created['bac_review']['ppmp_control'] . PHP_EOL;
    echo "- Completed PR: " . $created['completed']['pr_number'] . " (PR ID " . $created['completed']['pr_id'] . ")" . PHP_EOL;
} catch (Throwable $e) {
    $mysqli->rollback();
    fwrite(STDERR, "Phase 1 PR demo seed failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
