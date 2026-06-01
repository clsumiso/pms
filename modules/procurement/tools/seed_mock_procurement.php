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
$rngSeed = 20260313;
mt_srand($rngSeed);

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
    return trim($value, '-') ?: 'staff-user';
}

function random_pick(array $values)
{
    return $values[array_rand($values)];
}

function random_date_in_year($year)
{
    $start = strtotime($year . '-01-01 08:00:00');
    $end = strtotime($year . '-11-15 17:00:00');
    return mt_rand($start, $end);
}

function random_money($min, $max)
{
    return mt_rand($min * 100, $max * 100) / 100;
}

function upsert_staff(mysqli $db, array $staff, $passwordHash)
{
    $email = esc($db, $staff['email']);
    $rows = qa($db, "SELECT staffid FROM tblstaff WHERE email = {$email} LIMIT 1");
    $slug = esc($db, slugify($staff['firstname'] . ' ' . $staff['lastname']));

    if (!empty($rows)) {
        $staffId = (int) $rows[0]['staffid'];
        q($db, "UPDATE tblstaff
                SET firstname = " . esc($db, $staff['firstname']) . ",
                    lastname = " . esc($db, $staff['lastname']) . ",
                    password = " . esc($db, $passwordHash) . ",
                    active = 1,
                    admin = 0,
                    is_not_staff = 0,
                    media_path_slug = {$slug}
                WHERE staffid = {$staffId}");
        return $staffId;
    }

    q($db, "INSERT INTO tblstaff (
            email, firstname, lastname, password, datecreated, admin, active, default_language, direction, media_path_slug, is_not_staff, hourly_rate
        ) VALUES (
            " . esc($db, $staff['email']) . ",
            " . esc($db, $staff['firstname']) . ",
            " . esc($db, $staff['lastname']) . ",
            " . esc($db, $passwordHash) . ",
            NOW(),
            0,
            1,
            'english',
            'ltr',
            {$slug},
            0,
            0.00
        )");

    return (int) $db->insert_id;
}

function insert_comment(mysqli $db, $ppmpId, $staffId, $stageId, $comment, $actionType, $createdAt)
{
    q($db, "INSERT INTO tblprocurement_ppmp_comments (ppmp_id, staff_id, stage_id, comment, action_type, created_at)
            VALUES ({$ppmpId}, {$staffId}, {$stageId}, " . esc($db, $comment) . ", " . esc($db, $actionType) . ", " . esc($db, $createdAt) . ")");
}

$mockStaff = [
    ['email' => 'mock.enduser1@clsu.local', 'firstname' => 'Elena', 'lastname' => 'Santos', 'role_type' => 'end_user'],
    ['email' => 'mock.enduser2@clsu.local', 'firstname' => 'Marco', 'lastname' => 'Reyes', 'role_type' => 'end_user'],
    ['email' => 'mock.enduser3@clsu.local', 'firstname' => 'Nina', 'lastname' => 'Cruz', 'role_type' => 'end_user'],
    ['email' => 'mock.enduser4@clsu.local', 'firstname' => 'Paula', 'lastname' => 'Mendoza', 'role_type' => 'end_user'],
    ['email' => 'mock.enduser5@clsu.local', 'firstname' => 'Ivan', 'lastname' => 'Torres', 'role_type' => 'end_user'],
    ['email' => 'mock.enduser6@clsu.local', 'firstname' => 'Lea', 'lastname' => 'Ramos', 'role_type' => 'end_user'],
    ['email' => 'mock.depthead@clsu.local', 'firstname' => 'Diana', 'lastname' => 'Salazar', 'role_type' => 'dept_head'],
    ['email' => 'mock.bac@clsu.local', 'firstname' => 'Roberto', 'lastname' => 'Tan', 'role_type' => 'bac_secretariat'],
    ['email' => 'mock.fund@clsu.local', 'firstname' => 'Feliza', 'lastname' => 'Gomez', 'role_type' => 'fund_verification'],
    ['email' => 'mock.fms@clsu.local', 'firstname' => 'Mario', 'lastname' => 'Dela Cruz', 'role_type' => 'fms'],
    ['email' => 'mock.vpadmin@clsu.local', 'firstname' => 'Adrian', 'lastname' => 'Villanueva', 'role_type' => 'vp_admin'],
    ['email' => 'mock.president@clsu.local', 'firstname' => 'Esteban', 'lastname' => 'Navarro', 'role_type' => 'president'],
];

$rolePermissions = [
    'end_user' => ['view_own', 'create', 'edit', 'delete'],
    'dept_head' => ['view', 'approve'],
    'bac_secretariat' => ['view', 'approve', 'create_pr'],
    'fund_verification' => ['view', 'approve'],
    'fms' => ['view', 'approve'],
    'vp_admin' => ['view', 'approve'],
    'president' => ['view', 'approve'],
];

$stageActors = [
    3 => 'dept_head',
    4 => 'bac_secretariat',
    5 => 'fund_verification',
    6 => 'fms',
    7 => 'vp_admin',
    8 => 'bac_secretariat',
    9 => 'president',
    10 => 'bac_secretariat',
];

$scenarioPlan = array_merge(
    array_fill(0, 8, ['type' => 'pending', 'current_stage' => 1, 'status' => 'pending']),
    array_fill(0, 6, ['type' => 'pending', 'current_stage' => 3, 'status' => 'pending']),
    array_fill(0, 6, ['type' => 'pending', 'current_stage' => 4, 'status' => 'pending']),
    array_fill(0, 6, ['type' => 'pending', 'current_stage' => 5, 'status' => 'pending']),
    array_fill(0, 6, ['type' => 'pending', 'current_stage' => 6, 'status' => 'pending']),
    array_fill(0, 6, ['type' => 'pending', 'current_stage' => 7, 'status' => 'pending']),
    array_fill(0, 5, ['type' => 'pending', 'current_stage' => 8, 'status' => 'pending']),
    array_fill(0, 4, ['type' => 'pending', 'current_stage' => 9, 'status' => 'pending']),
    array_fill(0, 3, ['type' => 'pending', 'current_stage' => 10, 'status' => 'pending']),
    array_fill(0, 10, ['type' => 'approved', 'current_stage' => 11, 'status' => 'approved']),
    [
        ['type' => 'returned', 'current_stage' => 1, 'decision_stage' => 5, 'status' => 'returned'],
        ['type' => 'returned', 'current_stage' => 3, 'decision_stage' => 6, 'status' => 'returned'],
        ['type' => 'returned', 'current_stage' => 4, 'decision_stage' => 7, 'status' => 'returned'],
        ['type' => 'returned', 'current_stage' => 1, 'decision_stage' => 8, 'status' => 'returned'],
    ],
    [
        ['type' => 'rejected', 'current_stage' => 1, 'decision_stage' => 3, 'status' => 'rejected'],
        ['type' => 'rejected', 'current_stage' => 1, 'decision_stage' => 4, 'status' => 'rejected'],
        ['type' => 'rejected', 'current_stage' => 3, 'decision_stage' => 5, 'status' => 'rejected'],
        ['type' => 'rejected', 'current_stage' => 1, 'decision_stage' => 9, 'status' => 'rejected'],
    ]
);

try {
    $mysqli->begin_transaction();

    $departmentRows = qa($mysqli, "SELECT id FROM tblprocurement_departments ORDER BY id ASC");
    $departmentId = !empty($departmentRows) ? (int) $departmentRows[0]['id'] : 0;
    if ($departmentId < 1) {
        throw new RuntimeException('No procurement department found.');
    }

    $categories = array_column(qa($mysqli, "SELECT id FROM tblprocurement_categories"), 'id');
    $generalDescriptions = array_column(qa($mysqli, "SELECT id FROM tblprocurement_general_descriptions"), 'id');
    $projectTypes = array_column(qa($mysqli, "SELECT id FROM tblprocurement_project_types"), 'id');
    $modes = array_column(qa($mysqli, "SELECT id FROM tblprocurement_modes"), 'id');
    $fundSources = array_column(qa($mysqli, "SELECT id FROM tblprocurement_fund_sources"), 'id');
    $items = qa($mysqli, "SELECT id, description, long_description, rate, unit FROM tblitems ORDER BY id ASC");
    if (count($items) < 20) {
        throw new RuntimeException('Not enough items found in tblitems to seed mock PPMP data.');
    }

    $mockStaffIds = [];
    foreach ($mockStaff as $staff) {
        $staffId = upsert_staff($mysqli, $staff, $sharedHash);
        $mockStaffIds[$staff['role_type']][] = $staffId;
    }

    $allMockIds = [];
    foreach ($mockStaffIds as $ids) {
        foreach ($ids as $id) {
            $allMockIds[] = $id;
        }
    }
    $idList = implode(',', array_map('intval', $allMockIds));

    q($mysqli, "DELETE FROM tblprocurement_roles WHERE staff_id IN ({$idList})");
    q($mysqli, "DELETE FROM tblstaff_permissions WHERE staff_id IN ({$idList}) AND feature = 'procurement'");

    foreach ($mockStaff as $staff) {
        $staffId = array_shift($mockStaffIds[$staff['role_type']]);
        $mockStaffIds[$staff['role_type']][] = $staffId;

        q($mysqli, "INSERT INTO tblprocurement_roles (staff_id, role_type, department_id, permissions, is_active, assigned_by, created_at)
                    VALUES (
                        {$staffId},
                        " . esc($mysqli, $staff['role_type']) . ",
                        {$departmentId},
                        " . esc($mysqli, json_encode($rolePermissions[$staff['role_type']])) . ",
                        1,
                        1,
                        NOW()
                    )");

        foreach ($rolePermissions[$staff['role_type']] as $capability) {
            q($mysqli, "INSERT INTO tblstaff_permissions (staff_id, feature, capability)
                        VALUES ({$staffId}, 'procurement', " . esc($mysqli, $capability) . ")");
        }
    }

    $mockPpmpRows = qa($mysqli, "SELECT id FROM tblprocurement_ppmp WHERE project_purpose LIKE 'Mock APP Seed %'");
    if (!empty($mockPpmpRows)) {
        $mockPpmpIds = implode(',', array_map(function ($row) {
            return (int) $row['id'];
        }, $mockPpmpRows));

        q($mysqli, "DELETE FROM tblprocurement_purchase_requests WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_attachments WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_comments WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_approvals WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_common_items WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp_items WHERE ppmp_id IN ({$mockPpmpIds})");
        q($mysqli, "DELETE FROM tblprocurement_ppmp WHERE id IN ({$mockPpmpIds})");
    }

    $endUsers = $mockStaffIds['end_user'];
    $controlSequence = 1;
    $approvedSeedIds = [];

    foreach ($scenarioPlan as $index => $scenario) {
        $requesterId = $endUsers[array_rand($endUsers)];
        $isCommon = ($index % 3 === 0);
        $ppmpType = $isCommon ? 'common' : 'supplemental';
        $createdTs = random_date_in_year($year);
        $submittedTs = $createdTs + 86400;
        $budgetModeId = (int) random_pick($modes);
        $finalModeId = null;
        $itemCount = mt_rand(10, 20);
        $purpose = sprintf(
            'Mock APP Seed %d - %s procurement request for %s',
            $index + 1,
            $isCommon ? 'Common' : 'Special',
            $ppmpType === 'common' ? 'annual supply replenishment' : 'department operations'
        );

        q($mysqli, "INSERT INTO tblprocurement_ppmp (
                control_number, ppmp_type, staff_id, department_id, project_purpose, general_description_id, category_id,
                project_type_id, mode_of_procurement_id, final_mode_of_procurement_id, pre_procurement_conference,
                start_procurement, end_procurement, expected_delivery, fund_source_id, estimated_budget, total_amount,
                current_stage, overall_status, is_submitted, submitted_at, enduser_signed_at, completed_at, created_at
            ) VALUES (
                NULL,
                " . esc($mysqli, $ppmpType) . ",
                {$requesterId},
                {$departmentId},
                " . esc($mysqli, $purpose) . ",
                " . (int) random_pick($generalDescriptions) . ",
                " . (int) random_pick($categories) . ",
                " . (int) random_pick($projectTypes) . ",
                {$budgetModeId},
                NULL,
                " . esc($mysqli, random_pick(['Yes', 'No', 'N/A'])) . ",
                " . esc($mysqli, date('Y-m-d', $createdTs + 86400 * 5)) . ",
                " . esc($mysqli, date('Y-m-d', $createdTs + 86400 * 25)) . ",
                " . esc($mysqli, date('Y-m-d', $createdTs + 86400 * 45)) . ",
                " . (int) random_pick($fundSources) . ",
                0.00,
                0.00,
                " . (int) $scenario['current_stage'] . ",
                " . esc($mysqli, $scenario['status']) . ",
                " . (($scenario['current_stage'] > 1 || in_array($scenario['type'], ['returned', 'rejected'], true)) ? 1 : 0) . ",
                " . (($scenario['current_stage'] > 1 || in_array($scenario['type'], ['returned', 'rejected'], true)) ? esc($mysqli, date('Y-m-d H:i:s', $submittedTs)) : 'NULL') . ",
                " . (($scenario['current_stage'] > 1 || in_array($scenario['type'], ['returned', 'rejected'], true)) ? esc($mysqli, date('Y-m-d H:i:s', $submittedTs)) : 'NULL') . ",
                NULL,
                " . esc($mysqli, date('Y-m-d H:i:s', $createdTs)) . "
            )");

        $ppmpId = (int) $mysqli->insert_id;
        $total = 0;

        for ($i = 0; $i < $itemCount; $i++) {
            $item = $items[array_rand($items)];
            $qty = mt_rand(1, 8);
            $unitPrice = ((float) $item['rate']) > 0 ? (float) $item['rate'] : random_money(75, 2500);
            $itemTotal = $qty * $unitPrice;
            $total += $itemTotal;

            if ($ppmpType === 'common') {
                q($mysqli, "INSERT INTO tblprocurement_ppmp_common_items (
                        ppmp_id, item_id, quantity, unit_price, total_price, remarks, sort_order, created_at
                    ) VALUES (
                        {$ppmpId},
                        " . (int) $item['id'] . ",
                        {$qty},
                        " . number_format($unitPrice, 2, '.', '') . ",
                        " . number_format($itemTotal, 2, '.', '') . ",
                        " . esc($mysqli, 'Mock seeded common item line') . ",
                        {$i},
                        " . esc($mysqli, date('Y-m-d H:i:s', $createdTs + ($i * 1800))) . "
                    )");
            } else {
                $variant = mt_rand(0, 1) ? 'Variant ' . chr(65 + ($i % 5)) : '';
                q($mysqli, "INSERT INTO tblprocurement_ppmp_items (
                        ppmp_id, product_name, product_variant, product_description, quantity, unit, unit_price, total_price, remarks, sort_order, created_at
                    ) VALUES (
                        {$ppmpId},
                        " . esc($mysqli, $item['description']) . ",
                        " . esc($mysqli, $variant) . ",
                        " . esc($mysqli, $item['long_description'] ?: ('Mock item based on catalog #' . $item['id'])) . ",
                        {$qty},
                        " . esc($mysqli, $item['unit'] ?: 'unit') . ",
                        " . number_format($unitPrice, 2, '.', '') . ",
                        " . number_format($itemTotal, 2, '.', '') . ",
                        " . esc($mysqli, 'Mock seeded supplemental item line') . ",
                        {$i},
                        " . esc($mysqli, date('Y-m-d H:i:s', $createdTs + ($i * 1800))) . "
                    )");
            }
        }

        $estimatedBudget = $total * (1 + (mt_rand(2, 12) / 100));
        $updateSql = "UPDATE tblprocurement_ppmp
                      SET estimated_budget = " . number_format($estimatedBudget, 2, '.', '') . ",
                          total_amount = " . number_format($total, 2, '.', '') . "
                      WHERE id = {$ppmpId}";
        q($mysqli, $updateSql);

        if ($scenario['current_stage'] > 1 || in_array($scenario['type'], ['returned', 'rejected'], true)) {
            $submitCommentAt = date('Y-m-d H:i:s', $submittedTs);
            q($mysqli, "INSERT INTO tblprocurement_ppmp_approvals (ppmp_id, stage_id, staff_id, action, comment, created_at)
                        VALUES ({$ppmpId}, 2, {$requesterId}, 'approved', 'End User signed and submitted.', " . esc($mysqli, $submitCommentAt) . ")");
            insert_comment($mysqli, $ppmpId, $requesterId, 2, 'End User signed and submitted.', 'approved', $submitCommentAt);
        }

        $decisionStage = isset($scenario['decision_stage']) ? (int) $scenario['decision_stage'] : null;
        $lastApprovedStage = 2;
        if ($scenario['type'] === 'pending') {
            $lastApprovedStage = max(2, $scenario['current_stage'] - 1);
        } elseif ($scenario['type'] === 'approved') {
            $lastApprovedStage = 10;
        } elseif ($decisionStage) {
            $lastApprovedStage = $decisionStage - 1;
        }

        foreach (range(3, max(3, $lastApprovedStage)) as $stage) {
            if ($stage > $lastApprovedStage) {
                break;
            }
            if (!isset($stageActors[$stage])) {
                continue;
            }
            $actorRole = $stageActors[$stage];
            $actorId = $mockStaffIds[$actorRole][0];
            $actionTime = date('Y-m-d H:i:s', $submittedTs + (($stage - 2) * 86400));
            $comment = 'Mock seed approval at ' . $actorRole . ' stage.';
            $modeValue = ($stage === 8) ? (int) random_pick($modes) : 'NULL';
            q($mysqli, "INSERT INTO tblprocurement_ppmp_approvals (
                    ppmp_id, stage_id, staff_id, action, comment, mode_of_procurement_id, created_at
                ) VALUES (
                    {$ppmpId},
                    {$stage},
                    {$actorId},
                    'approved',
                    " . esc($mysqli, $comment) . ",
                    {$modeValue},
                    " . esc($mysqli, $actionTime) . "
                )");
            insert_comment($mysqli, $ppmpId, $actorId, $stage, $comment, 'approved', $actionTime);

            if ($stage >= 8) {
                $finalModeId = ($modeValue === 'NULL') ? $finalModeId : (int) $modeValue;
            }
        }

        if ($scenario['type'] === 'returned' || $scenario['type'] === 'rejected') {
            $actorRole = $stageActors[$decisionStage];
            $actorId = $mockStaffIds[$actorRole][0];
            $actionTime = date('Y-m-d H:i:s', $submittedTs + (($decisionStage - 1) * 86400));
            $comment = 'Mock seed ' . $scenario['type'] . ' action for workflow testing.';
            q($mysqli, "INSERT INTO tblprocurement_ppmp_approvals (
                    ppmp_id, stage_id, staff_id, action, return_to_stage, comment, created_at
                ) VALUES (
                    {$ppmpId},
                    {$decisionStage},
                    {$actorId},
                    " . esc($mysqli, $scenario['type']) . ",
                    {$scenario['current_stage']},
                    " . esc($mysqli, $comment) . ",
                    " . esc($mysqli, $actionTime) . "
                )");
            insert_comment($mysqli, $ppmpId, $actorId, $decisionStage, $comment, $scenario['type'], $actionTime);
        }

        if ($scenario['type'] === 'approved') {
            $completedAt = date('Y-m-d H:i:s', $submittedTs + (9 * 86400));
            $controlNumber = sprintf('PPMP-MOCK-%d-%04d', $year, $controlSequence++);
            q($mysqli, "UPDATE tblprocurement_ppmp
                        SET control_number = " . esc($mysqli, $controlNumber) . ",
                            current_stage = 11,
                            overall_status = 'approved',
                            completed_at = " . esc($mysqli, $completedAt) . ",
                            final_mode_of_procurement_id = " . (int) ($finalModeId ?: random_pick($modes)) . "
                        WHERE id = {$ppmpId}");
            $approvedSeedIds[] = ['id' => $ppmpId, 'staff_id' => $requesterId];
        } elseif ($scenario['current_stage'] >= 9) {
            q($mysqli, "UPDATE tblprocurement_ppmp
                        SET final_mode_of_procurement_id = " . (int) ($finalModeId ?: random_pick($modes)) . "
                        WHERE id = {$ppmpId}");
        }
    }

    foreach (array_slice($approvedSeedIds, 0, 5) as $row) {
        q($mysqli, "INSERT INTO tblprocurement_purchase_requests (ppmp_id, pr_number, staff_id, purpose, status, created_at)
                    VALUES (
                        " . (int) $row['id'] . ",
                        " . esc($mysqli, sprintf('PR-MOCK-%d-%04d', $year, $row['id'])) . ",
                        " . (int) $mockStaffIds['bac_secretariat'][0] . ",
                        " . esc($mysqli, 'Mock generated purchase request for approved seeded PPMP.') . ",
                        'draft',
                        NOW()
                    )");
    }

    $mysqli->commit();

    echo "Seed completed successfully." . PHP_EOL;
    echo "Shared login password for mock accounts: {$sharedPassword}" . PHP_EOL;
    echo "Mock staff accounts created/updated: " . count($mockStaff) . PHP_EOL;
    echo "Mock PPMP records inserted: " . count($scenarioPlan) . PHP_EOL;
    echo "Approved PPMP records with PR seed: " . count($approvedSeedIds) . PHP_EOL;
} catch (Throwable $e) {
    $mysqli->rollback();
    fwrite(STDERR, "Seed failed: " . $e->getMessage() . PHP_EOL);
    exit(1);
}
