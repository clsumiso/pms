<?php

define('BASEPATH', __DIR__);
define('APPPATH', dirname(__DIR__, 3) . '/application/');
define('FCPATH', dirname(__DIR__, 3) . '/');

require APPPATH . 'config/app-config.php';
require APPPATH . 'config/constants.php';

$mysqli = new mysqli(APP_DB_HOSTNAME, APP_DB_USERNAME, APP_DB_PASSWORD, APP_DB_NAME);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "Database connection failed: " . $mysqli->connect_error . PHP_EOL);
    exit(1);
}
$mysqli->set_charset('utf8mb4');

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
    return "'" . $db->real_escape_string((string) $value) . "'";
}

try {
    $prRows = qa($mysqli, "SELECT id, pr_number, procurement_type FROM tblpr_requests ORDER BY id ASC LIMIT 1");
    if (empty($prRows)) {
        throw new RuntimeException('No Purchase Request found. Create at least one PR first.');
    }

    $prId = (int) $prRows[0]['id'];
    $prNumber = $prRows[0]['pr_number'] ?: ('PR#' . $prId);

    q($mysqli, "UPDATE tblpr_requests SET procurement_type = 'svp' WHERE id = {$prId}");

    $rfqRows = qa($mysqli, "SELECT id FROM tblpr_rfqs WHERE pr_id = {$prId} LIMIT 1");
    if (!empty($rfqRows)) {
        $rfqId = (int) $rfqRows[0]['id'];
    } else {
        q($mysqli, "INSERT INTO tblpr_rfqs (pr_id, method_code, rfq_number, rfq_date, served_required, quoted_required, status, remarks)
            VALUES ({$prId}, 'svp', " . esc($mysqli, 'RFQ-DEMO-' . date('Ymd')) . ", CURDATE(), 3, 1, 'received', 'Seeded abstract demo RFQ')");
        $rfqId = (int) $mysqli->insert_id;
    }

    $prItems = qa($mysqli, "SELECT id, item_name, quantity, unit_price, description FROM tblpr_request_items WHERE pr_id = {$prId} ORDER BY id ASC");
    if (empty($prItems)) {
        throw new RuntimeException('Selected PR has no line items.');
    }

    $vendorIds = [];
    for ($i = 1; $i <= 20; $i++) {
        $vendorName = sprintf('Demo Vendor %02d', $i);
        $vendorRows = qa($mysqli, "SELECT id FROM tblpr_vendors WHERE vendor_name = " . esc($mysqli, $vendorName) . " LIMIT 1");
        if (!empty($vendorRows)) {
            $vendorId = (int) $vendorRows[0]['id'];
        } else {
            q($mysqli, "INSERT INTO tblpr_vendors (vendor_name, contact_person, vendor_type, address, email, contact_number, tin, is_active, notes)
                VALUES (
                    " . esc($mysqli, $vendorName) . ",
                    " . esc($mysqli, 'Sales Contact ' . $i) . ",
                    'supplier',
                    " . esc($mysqli, 'Demo Address ' . $i) . ",
                    " . esc($mysqli, 'vendor' . $i . '@demo.local') . ",
                    " . esc($mysqli, '09' . str_pad((string) $i, 9, '0', STR_PAD_LEFT)) . ",
                    " . esc($mysqli, 'TIN-' . str_pad((string) $i, 6, '0', STR_PAD_LEFT)) . ",
                    1,
                    'Seeded vendor for abstract visualization'
                )");
            $vendorId = (int) $mysqli->insert_id;
        }

        $vendorIds[] = $vendorId;
    }

    q($mysqli, "DELETE FROM tblpr_rfq_recipients WHERE rfq_id = {$rfqId}");
    foreach ($vendorIds as $vendorId) {
        q($mysqli, "INSERT INTO tblpr_rfq_recipients (rfq_id, vendor_id, served_at, service_channel, status)
            VALUES ({$rfqId}, {$vendorId}, NOW(), 'Email', 'quoted')");
    }

    q($mysqli, "DELETE qi FROM tblpr_vendor_quotation_items qi INNER JOIN tblpr_vendor_quotations q ON q.id = qi.quotation_id WHERE q.rfq_id = {$rfqId}");
    q($mysqli, "DELETE FROM tblpr_vendor_quotations WHERE rfq_id = {$rfqId}");

    $lowestByItem = [];
    foreach ($vendorIds as $index => $vendorId) {
        $quotationNo = sprintf('Q-%03d-%s', $index + 1, date('Ymd'));
        q($mysqli, "INSERT INTO tblpr_vendor_quotations (rfq_id, vendor_id, quotation_number, quoted_at, status, total_amount, remarks)
            VALUES ({$rfqId}, {$vendorId}, " . esc($mysqli, $quotationNo) . ", NOW(), 'received', 0, 'Seeded quotation')");
        $quotationId = (int) $mysqli->insert_id;

        $quotationTotal = 0;
        foreach ($prItems as $itemIndex => $item) {
            $base = (float) $item['unit_price'];
            $variation = (($index % 5) - 2) * 7.5 + ($itemIndex * 1.75);
            $unitPrice = max(1, round($base + $variation, 2));
            $quantity = (float) $item['quantity'];
            $total = round($unitPrice * $quantity, 2);
            $quotationTotal += $total;

            q($mysqli, "INSERT INTO tblpr_vendor_quotation_items (quotation_id, pr_item_id, offer_description, quantity, unit_price, total_price)
                VALUES (
                    {$quotationId},
                    " . (int) $item['id'] . ",
                    " . esc($mysqli, ($item['description'] ?: $item['item_name']) . ' | Offer from ' . sprintf('Demo Vendor %02d', $index + 1)) . ",
                    {$quantity},
                    {$unitPrice},
                    {$total}
                )");
            $quotationItemId = (int) $mysqli->insert_id;

            if (!isset($lowestByItem[$item['id']]) || $unitPrice < $lowestByItem[$item['id']]['unit_price']) {
                $lowestByItem[$item['id']] = [
                    'quotation_item_id' => $quotationItemId,
                    'vendor_id' => $vendorId,
                    'unit_price' => $unitPrice,
                ];
            }

            q($mysqli, "INSERT INTO tblpr_vendor_products (vendor_id, product_name, last_offered_price, last_offered_at, offer_history_notes)
                VALUES (
                    {$vendorId},
                    " . esc($mysqli, $item['item_name']) . ",
                    {$unitPrice},
                    NOW(),
                    " . esc($mysqli, 'Seeded from abstract demo') . "
                )");
        }

        q($mysqli, "UPDATE tblpr_vendor_quotations SET total_amount = {$quotationTotal} WHERE id = {$quotationId}");
    }

    q($mysqli, "DELETE FROM tblpr_abstract_items WHERE abstract_id IN (SELECT id FROM (SELECT id FROM tblpr_abstracts WHERE pr_id = {$prId}) AS x)");
    q($mysqli, "DELETE FROM tblpr_abstracts WHERE pr_id = {$prId}");
    q($mysqli, "INSERT INTO tblpr_abstracts (pr_id, rfq_id, abstract_number, prepared_at, winning_vendor_id, status, remarks)
        VALUES ({$prId}, {$rfqId}, " . esc($mysqli, 'ABS-DEMO-' . date('Ymd')) . ", NOW(), " . (int) reset($lowestByItem)['vendor_id'] . ", 'draft', 'Seeded abstract demo')");
    $abstractId = (int) $mysqli->insert_id;

    foreach ($lowestByItem as $prItemId => $selected) {
        q($mysqli, "INSERT INTO tblpr_abstract_items (abstract_id, pr_item_id, quotation_item_id, vendor_id, offer_description, unit_price, is_selected)
            SELECT {$abstractId}, qi.pr_item_id, qi.id, {$selected['vendor_id']}, qi.offer_description, qi.unit_price, 1
            FROM tblpr_vendor_quotation_items qi
            WHERE qi.id = {$selected['quotation_item_id']}");
    }

    echo "Seeded abstract demo for {$prNumber} (PR ID {$prId})" . PHP_EOL;
    echo "RFQ ID: {$rfqId}" . PHP_EOL;
    echo "Vendors added/reused: 20" . PHP_EOL;
    echo "Quotations seeded: 20" . PHP_EOL;
    echo "Abstract ID: {$abstractId}" . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Seed failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
