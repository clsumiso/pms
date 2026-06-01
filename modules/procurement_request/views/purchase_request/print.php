<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$office_name = strtoupper(trim((string) ($ppmp->department_name ?? $pr->department_name ?? '')));
$general_description = strtoupper(trim((string) ($pr->general_description ?? $ppmp->general_description ?? '')));
$purpose = trim((string) ($pr->purpose ?? $ppmp->project_purpose ?? ''));
$fund_cluster = trim((string) (($pr->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : '')));
$display_date = !empty($pr->pr_date) ? date('D, d F Y', strtotime($pr->pr_date)) : date('D, d F Y');
$rcc = trim((string) ($ppmp->rcc ?? $pr->rcc ?? ''));

$dept_head_event = null;
$bac_event = null;
foreach (($history ?? []) as $history_row) {
    if ((int) $history_row->stage === (int) PR_STAGE_DEPT_HEAD && $history_row->action === 'approved' && !$dept_head_event) {
        $dept_head_event = $history_row;
    }
    if ((int) $history_row->stage === (int) PR_STAGE_BAC_REVIEW && $history_row->action === 'approved') {
        $bac_event = $history_row;
    }
}

$requested_by_role = pr_find_role_staff('bac_secretariat');
$approved_by_role = pr_find_role_staff('dept_head', null, 'Admin');
if (!$approved_by_role) {
    $approved_by_role = pr_find_role_staff('dept_head');
}

$requested_by = (object) [
    'staff_id' => (int) ($bac_event->staff_id ?? $requested_by_role->staffid ?? 0),
    'name' => trim((string) ($bac_event->staff_name ?? $requested_by_role->name ?? '')),
    'designation' => 'Chief, Procurement/BAC Sec Office',
    'date' => !empty($bac_event->created_at) ? date('m / d / Y', strtotime($bac_event->created_at)) : '',
];
$approved_by = (object) [
    'staff_id' => (int) ($approved_by_role->staffid ?? $dept_head_event->staff_id ?? 0),
    'name' => trim((string) ($approved_by_role->name ?? $dept_head_event->staff_name ?? '')),
    'designation' => 'Director, Administrative Services',
    'date' => '',
];

$requested_signature = !empty($requested_by->staff_id) ? pr_get_staff_signature_url((int) $requested_by->staff_id) : '';
$approved_signature = !empty($approved_by->staff_id) ? pr_get_staff_signature_url((int) $approved_by->staff_id) : '';
$blank_rows = max(0, 10 - count($items));
$requested_duki = $signatories[0]['duki']->duki_code ?? '';
$approved_duki = $signatories[1]['duki']->duki_code ?? '';
$duki_position = $duki_position ?? 'below';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Purchase Request <?php echo htmlspecialchars($pr->pr_number ?: 'Draft', ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10.5pt;
            color: #000;
            background: #fff;
        }
        @page {
            size: legal portrait;
            margin: 12mm 12mm 14mm;
        }
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
        .print-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 10px 18px;
            background: #144f16;
            color: #fff;
        }
        .print-bar a {
            color: #fff;
            text-decoration: underline;
        }
        .btn-print {
            border: 0;
            background: #d2b14d;
            color: #222;
            font-weight: 700;
            padding: 7px 16px;
            border-radius: 4px;
            cursor: pointer;
        }
        .document {
            width: 100%;
            max-width: 1000px;
            margin: 0 auto;
            padding: 12px 0 24px;
        }
        .heading-top {
            text-align: center;
            margin-bottom: 2px;
            font-size: 10pt;
            font-weight: 700;
            letter-spacing: .2px;
            text-transform: uppercase;
        }
        .heading-sub {
            text-align: center;
            font-size: 10pt;
            margin-bottom: 12px;
        }
        .form-title {
            text-align: center;
            font-size: 18pt;
            font-weight: 700;
            text-transform: uppercase;
            margin-bottom: 12px;
            letter-spacing: .8px;
        }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .meta-grid td {
            vertical-align: top;
            padding: 0;
        }
        .meta-left {
            width: 48%;
            padding-right: 14px !important;
        }
        .meta-right {
            width: 52%;
        }
        .meta-right-row {
            display: flex;
            align-items: baseline;
            gap: 8px;
            margin-bottom: 4px;
        }
        .meta-label {
            min-width: 112px;
            font-weight: 700;
        }
        .meta-value {
            flex: 1 1 auto;
            border-bottom: 1px solid #000;
            min-height: 18px;
            padding: 0 4px 1px;
        }
        .office-value {
            border-bottom: 1px solid #000;
            min-height: 18px;
            padding: 0 4px 2px;
            margin-bottom: 2px;
            font-weight: 700;
        }
        .office-caption {
            text-align: center;
            font-size: 8.4pt;
            margin-top: 2px;
        }
        .general-description {
            text-align: center;
            text-transform: uppercase;
            font-weight: 700;
            font-size: 12pt;
            margin: 8px 0 10px;
            letter-spacing: .4px;
        }
        .purpose-row {
            display: flex;
            align-items: flex-start;
            gap: 8px;
            margin-bottom: 8px;
        }
        .purpose-label {
            width: 72px;
            font-weight: 700;
        }
        .purpose-value {
            flex: 1 1 auto;
            border-bottom: 1px solid #000;
            min-height: 22px;
            padding: 0 4px 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
            font-size: 9.1pt;
        }
        .items-table th,
        .items-table td {
            border: 1px solid #000;
            padding: 4px 5px;
            vertical-align: top;
        }
        .items-table thead th {
            text-align: center;
            font-weight: 700;
        }
        .items-table thead .subhead {
            font-size: 8pt;
            font-weight: 400;
        }
        .items-table .col-no { width: 7%; text-align: center; }
        .items-table .col-qty { width: 8%; text-align: center; }
        .items-table .col-unit { width: 9%; text-align: center; }
        .items-table .col-name { width: 28%; }
        .items-table .col-spec { width: 28%; }
        .items-table .col-unit-cost { width: 10%; text-align: right; }
        .items-table .col-total { width: 10%; text-align: right; }
        .items-table tbody td.center { text-align: center; }
        .items-table tbody td.right { text-align: right; }
        .items-table .blank-row td {
            height: 26px;
        }
        .total-row {
            width: 100%;
            border: 1px solid #000;
            border-top: 0;
            border-collapse: collapse;
            margin-top: -1px;
        }
        .total-row td {
            padding: 6px 8px;
            font-weight: 700;
        }
        .total-row .label-cell {
            text-align: right;
        }
        .total-row .value-cell {
            width: 18%;
            text-align: right;
        }
        .signatory-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
        }
        .signatory-table td {
            width: 50%;
            vertical-align: top;
            padding: 0 18px 0 0;
        }
        .signatory-table td:last-child {
            padding-right: 0;
            padding-left: 18px;
        }
        .sig-block-title {
            font-weight: 700;
            margin-bottom: 4px;
        }
        .sig-row {
            display: flex;
            align-items: flex-end;
            gap: 6px;
            margin-bottom: 6px;
        }
        .sig-label {
            width: 88px;
        }
        .sig-fill {
            flex: 1 1 auto;
            min-height: 20px;
            border-bottom: 1px solid #000;
            position: relative;
            padding: 0 4px 2px;
        }
        .sig-signature {
            position: absolute;
            left: 4px;
            bottom: 1px;
            max-width: 190px;
            max-height: 54px;
        }
        .sig-fill.typed {
            min-height: 24px;
        }
        .sig-name {
            font-weight: 700;
            text-transform: uppercase;
        }
        .sig-designation {
            font-size: 9pt;
        }
        .form-code {
            margin-top: 20px;
            font-size: 8.5pt;
        }
        .duki-line {
            font-family: Consolas, monospace;
            font-size: 8.5pt;
            margin-bottom: 4px;
        }
    </style>
</head>
<body>
<div class="print-bar no-print">
    <div>
        <strong>Purchase Request Form</strong> |
        <?php echo htmlspecialchars($pr->pr_number ?: 'Draft', ENT_QUOTES, 'UTF-8'); ?>
    </div>
    <div style="display:flex; gap:8px; align-items:center;">
        <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . $pr->id); ?>">Back to PR</a>
        <button class="btn-print" onclick="window.print()">Print</button>
    </div>
</div>

<div class="document">
    <div class="heading-top">ADMINISTRATIVE SERVICES OFFICE</div>
    <div class="heading-sub">Procurement Division</div>
    <div class="form-title">PURCHASE REQUEST</div>

    <table class="meta-grid">
        <tr>
            <td class="meta-left">
                <div class="office-value"><?php echo htmlspecialchars($office_name ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="office-caption">Office/Department/Division/Unit/Project</div>
            </td>
            <td class="meta-right">
                <div class="meta-right-row">
                    <div class="meta-label">PR Number :</div>
                    <div class="meta-value"><?php echo htmlspecialchars($pr->pr_number ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                    <div class="meta-label" style="min-width:54px;">Date :</div>
                    <div class="meta-value"><?php echo htmlspecialchars($display_date, ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div class="meta-right-row">
                    <div class="meta-label">Fund Cluster :</div>
                    <div class="meta-value"><?php echo htmlspecialchars($fund_cluster ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <div class="meta-right-row">
                    <div class="meta-label">RCC :</div>
                    <div class="meta-value"><?php echo htmlspecialchars($rcc ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
            </td>
        </tr>
    </table>

    <div class="general-description"><?php echo htmlspecialchars($general_description ?: 'PURCHASE REQUEST', ENT_QUOTES, 'UTF-8'); ?></div>

    <div class="purpose-row">
        <div class="purpose-label">Purpose :</div>
        <div class="purpose-value"><?php echo htmlspecialchars($purpose ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
    </div>

    <table class="items-table">
        <thead>
            <tr>
                <th class="col-no">NO.<br><span class="subhead">(a)</span></th>
                <th class="col-qty">QTY.<br><span class="subhead">(b)</span></th>
                <th class="col-unit">UNIT<br><span class="subhead">(c)</span></th>
                <th class="col-name">GENERAL NAME<br>OF THE ITEM<br><span class="subhead">(d)</span></th>
                <th class="col-spec">REQUIRED ITEM SPECIFICATION<br><span class="subhead">(e)</span></th>
                <th class="col-unit-cost">UNIT COST<br><span class="subhead">(f)</span></th>
                <th class="col-total">TOTAL COST<br><span class="subhead">(b*f)</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $index => $item): ?>
                <tr>
                    <td class="center"><?php echo (int) $index + 1; ?></td>
                    <td class="center"><?php echo number_format((float) $item->quantity, 0, '.', ','); ?></td>
                    <td class="center"><?php echo htmlspecialchars($item->unit ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($item->item_name ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($item->description ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                    <td class="right"><?php echo number_format((float) $item->unit_price, 2); ?></td>
                    <td class="right"><?php echo number_format((float) $item->total_price, 2); ?></td>
                </tr>
            <?php endforeach; ?>
            <?php for ($i = 0; $i < $blank_rows; $i++): ?>
                <tr class="blank-row">
                    <td>&nbsp;</td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            <?php endfor; ?>
        </tbody>
    </table>

    <table class="total-row">
        <tr>
            <td class="label-cell">TOTAL AMOUNT</td>
            <td class="value-cell"><?php echo number_format((float) $pr->abc_amount, 2); ?></td>
        </tr>
    </table>

    <table class="signatory-table">
        <tr>
            <td>
                <div class="sig-block-title">Requested by :</div>
                <div class="sig-row">
                    <div class="sig-label">Signature</div>
                    <div class="sig-fill">
                        <?php if ($duki_position === 'above' && $requested_duki): ?>
                            <div class="duki-line">Document Key: <?php echo htmlspecialchars($requested_duki, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <!-- SIGNATURE BLOCK: ROLE_END_USER -->
                        <?php if ($requested_signature): ?>
                            <img class="sig-signature" src="<?php echo htmlspecialchars($requested_signature, ENT_QUOTES, 'UTF-8'); ?>" alt="Requested by signature">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Printed Name</div>
                    <div class="sig-fill typed"><span class="sig-name"><?php echo htmlspecialchars($requested_by->name ?: ' ', ENT_QUOTES, 'UTF-8'); ?></span></div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Designation</div>
                    <div class="sig-fill typed"><span class="sig-designation"><?php echo htmlspecialchars($requested_by->designation, ENT_QUOTES, 'UTF-8'); ?></span></div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Date</div>
                    <div class="sig-fill typed"><?php echo htmlspecialchars($requested_by->date ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <?php if ($duki_position !== 'above' && $requested_duki): ?>
                <div class="duki-line">Document Key: <?php echo htmlspecialchars($requested_duki, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
            </td>
            <td>
                <div class="sig-block-title">Approved by :</div>
                <div class="sig-row">
                    <div class="sig-label">Signature</div>
                    <div class="sig-fill">
                        <?php if ($duki_position === 'above' && $approved_duki): ?>
                            <div class="duki-line">Document Key: <?php echo htmlspecialchars($approved_duki, ENT_QUOTES, 'UTF-8'); ?></div>
                        <?php endif; ?>
                        <!-- SIGNATURE BLOCK: ROLE_APPROVING_OFFICIAL -->
                        <?php if ($approved_signature): ?>
                            <img class="sig-signature" src="<?php echo htmlspecialchars($approved_signature, ENT_QUOTES, 'UTF-8'); ?>" alt="Approved by signature">
                        <?php endif; ?>
                    </div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Printed Name</div>
                    <div class="sig-fill typed"><span class="sig-name"><?php echo htmlspecialchars($approved_by->name ?: ' ', ENT_QUOTES, 'UTF-8'); ?></span></div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Designation</div>
                    <div class="sig-fill typed"><span class="sig-designation"><?php echo htmlspecialchars($approved_by->designation, ENT_QUOTES, 'UTF-8'); ?></span></div>
                </div>
                <div class="sig-row">
                    <div class="sig-label">Date</div>
                    <div class="sig-fill typed"><?php echo htmlspecialchars($approved_by->date ?: ' ', ENT_QUOTES, 'UTF-8'); ?></div>
                </div>
                <?php if ($duki_position !== 'above' && $approved_duki): ?>
                <div class="duki-line">Document Key: <?php echo htmlspecialchars($approved_duki, ENT_QUOTES, 'UTF-8'); ?></div>
                <?php endif; ?>
            </td>
        </tr>
    </table>

    <div class="form-code">ADM.ADS.PRO.F.023 (Revision No. 2; February 10, 2026)</div>
</div>
</body>
</html>
