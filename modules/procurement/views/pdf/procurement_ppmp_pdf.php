<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$pdf->SetFont($font_name, '', 8.2);
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

$rows = '';
$grand = 0;
$attachment_count = 0;
if (!empty($ppmp->id)) {
    $CI = &get_instance();
    $attachment_count = $CI->db->where('ppmp_id', (int) $ppmp->id)->count_all_results(db_prefix() . 'procurement_ppmp_attachments');
}

foreach ($items as $idx => $item) {
    $is_common = ($ppmp->ppmp_type === PPMP_TYPE_COMMON);
    $item_name = $is_common ? ($item['item_description'] ?? '—') : ($item['product_name'] ?? '—');
    $item_spec = !$is_common && !empty($item['product_description']) ? $item['product_description'] : ($item['remarks'] ?? '');
    $qty = (float) ($item['quantity'] ?? 0);
    $unit_cost = (float) ($item['unit_price'] ?? 0);
    $total = (float) ($item['total_price'] ?? 0);
    $grand += $total;

    $rows .= '<tr>
        <td width="19%" style="border:1px solid #222;">' . htmlspecialchars($item_name . ($item_spec ? ' - ' . $item_spec : '')) . '</td>
        <td width="10%" style="border:1px solid #222;" align="center">' . htmlspecialchars($ppmp->project_type_name ?: 'Goods') . '</td>
        <td width="9%" style="border:1px solid #222;" align="center">' . number_format($qty, 2) . '</td>
        <td width="9%" style="border:1px solid #222;" align="center">' . htmlspecialchars($mode_name ?: '—') . '</td>
        <td width="6%" style="border:1px solid #222;" align="center">' . htmlspecialchars($ppmp->pre_procurement_conference ?: '—') . '</td>
        <td width="7%" style="border:1px solid #222;" align="center">' . (!empty($ppmp->start_procurement) ? date('m/Y', strtotime($ppmp->start_procurement)) : '—') . '</td>
        <td width="7%" style="border:1px solid #222;" align="center">' . (!empty($ppmp->end_procurement) ? date('m/Y', strtotime($ppmp->end_procurement)) : '—') . '</td>
        <td width="7%" style="border:1px solid #222;" align="center">' . (!empty($ppmp->expected_delivery) ? date('m/Y', strtotime($ppmp->expected_delivery)) : '—') . '</td>
        <td width="10%" style="border:1px solid #222;" align="center">' . htmlspecialchars($ppmp->fund_source_name ?: '—') . '</td>
        <td width="8%" style="border:1px solid #222;" align="right">' . number_format($total, 2) . '</td>
        <td width="4%" style="border:1px solid #222;" align="center">' . ($attachment_count > 0 ? 'Yes' : 'No') . '</td>
        <td width="4%" style="border:1px solid #222;" align="center">' . htmlspecialchars($item['remarks'] ?? '') . '</td>
    </tr>';
}

if ($rows === '') {
    $rows = '<tr><td colspan="12" align="center" style="border:1px solid #222;">No items recorded.</td></tr>';
}

$html = '
<style>
    table { border-collapse: collapse; width: 100%; }
    .head td { font-size: 9pt; }
    .title { font-size: 14pt; font-weight: bold; text-align:center; }
    .subtitle { font-size: 10pt; text-align:center; }
    .meta td { font-size: 9pt; padding: 2px 4px; }
    .items th, .items td { font-size: 7.5pt; padding: 3px; vertical-align: middle; }
    .items th { border:1px solid #222; background:#f1f1f1; text-align:center; font-weight:bold; }
    .sig td { font-size: 8.5pt; padding-top: 18px; }
</style>

<table class="head" width="100%">
    <tr><td class="title">' . htmlspecialchars($is_common ? 'PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP)' : 'SUPPLEMENTAL PROJECT PROCUREMENT MANAGEMENT PLAN') . ' NO. ' . htmlspecialchars($ppmp->control_number ?: ('PPMP-' . $ppmp->id)) . '</td></tr>
    <tr><td class="subtitle">Fiscal Year : ' . htmlspecialchars($fiscal_year) . '</td></tr>
    <tr><td class="subtitle">End-User or Implementing Unit: ' . htmlspecialchars(mb_strtoupper($ppmp->department_name ?: '—')) . '</td></tr>
</table>

<br>

<table class="meta" width="100%">
    <tr>
        <td width="25%"><b>Requestor:</b> ' . htmlspecialchars($ppmp->staff_name ?: '—') . '</td>
        <td width="25%"><b>Cost Center:</b> ' . htmlspecialchars($ppmp->cost_center ?: '—') . '</td>
        <td width="25%"><b>Source of Funds:</b> ' . htmlspecialchars($ppmp->fund_source_name ?: '—') . '</td>
        <td width="25%"><b>Mode of Procurement:</b> ' . htmlspecialchars($mode_name ?: '—') . '</td>
    </tr>
    <tr>
        <td colspan="4" style="padding-top:6px;">
            <b>General Description and Objective of the Project to be Procured:</b>
            ' . nl2br(htmlspecialchars($ppmp->project_purpose ?: '—')) . '
        </td>
    </tr>
</table>

<br>

<table class="items" width="100%">
    <thead>
        <tr>
            <th width="19%">General Description and Objective of the Project to be Procured<br><span style="font-weight:normal;">Column 1</span></th>
            <th width="10%">Type of the Project to be Procured<br><span style="font-weight:normal;">Column 2</span></th>
            <th width="9%">Quantity and Size of the Project to be Procured<br><span style="font-weight:normal;">Column 3</span></th>
            <th width="9%">Recommended Mode of Procurement<br><span style="font-weight:normal;">Column 4</span></th>
            <th width="6%">Pre-Procurement Conference<br><span style="font-weight:normal;">Column 5</span></th>
            <th width="7%">Start of Procurement Activity<br><span style="font-weight:normal;">Column 6</span></th>
            <th width="7%">End of Procurement Activity<br><span style="font-weight:normal;">Column 7</span></th>
            <th width="7%">Expected Delivery / Implementation Period<br><span style="font-weight:normal;">Column 8</span></th>
            <th width="10%">Source of Fund<br><span style="font-weight:normal;">Column 9</span></th>
            <th width="8%">Estimated Budget / Authorized Budgetary Allocation (PhP)<br><span style="font-weight:normal;">Column 10</span></th>
            <th width="4%">Attached Supporting Documents<br><span style="font-weight:normal;">Column 11</span></th>
            <th width="4%">Remarks<br><span style="font-weight:normal;">Column 12</span></th>
        </tr>
    </thead>
    <tbody>
        ' . $rows . '
        <tr>
            <td colspan="9" align="right" style="border:1px solid #222;"><b>TOTAL BUDGET:</b></td>
            <td align="right" style="border:1px solid #222;"><b>' . number_format($grand_total ?: $grand, 2) . '</b></td>
            <td style="border:1px solid #222;"></td>
            <td style="border:1px solid #222;"></td>
        </tr>
    </tbody>
</table>

<br><br>

<table width="100%" class="meta">
    <tr>
        <td width="25%" valign="top">
            Prepared by:<br><br>
            <b>' . htmlspecialchars($signatories['prepared_by']['name'] ?? '—') . '</b><br>
            END USER (PREPARED BY)<br>
            Date: ____________
        </td>
        <td width="25%" valign="top">
            Reviewed by:<br><br>
            <b>' . htmlspecialchars($signatories['department_head']['name'] ?? '—') . '</b><br>
            DEPARTMENT HEAD<br>
            Date: ____________
        </td>
        <td width="25%" valign="top">
            Submitted by:<br><br>
            <b>' . htmlspecialchars($signatories['bac_secretariat']['name'] ?? '—') . '</b><br>
            HEAD OF BAC SECRETARIAT OFFICE<br>
            Date: ____________
        </td>
        <td width="25%" valign="top">
            Certified Fund Available:<br><br>
            <b>' . htmlspecialchars($signatories['fms']['name'] ?? '—') . '</b><br>
            FMS FOR FUND CERTIFYING<br>
            Date: ____________
        </td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');
