<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$is_sample = isset($is_sample) ? (bool) $is_sample : true;
$sample_rows = isset($sample_rows) && is_array($sample_rows) ? $sample_rows : [];
$sample_signatories = isset($sample_signatories) && is_array($sample_signatories) ? $sample_signatories : [];
$header = pr_printable_header_build('Project Procurement Management Plan (PPMP)', null, $sample_ppmp, [
    'bar_title' => $is_sample ? 'PPMP Printable Sample' : 'PPMP Printable',
    'number_label' => 'PPMP Number',
    'number_value' => $sample_ppmp->control_number ?? '',
    'date_label' => 'Fiscal Year',
    'date_value' => $sample_ppmp->fiscal_year ?? date('Y'),
    'fund_cluster' => $sample_ppmp->fund_cluster ?? '',
    'rcc' => $sample_ppmp->rcc ?? '',
    'general_description' => $sample_ppmp->general_description ?? '',
    'purpose' => $sample_ppmp->project_purpose ?? '',
    'back_url' => admin_url('procurement_request/purchase_request'),
]);
$total_amount = 0;
foreach ($sample_rows as $row) {
    $total_amount += (float) ($row['amount'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo $is_sample ? 'PPMP Printable Sample' : 'PPMP Printable'; ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; margin: 18px; }
        <?php echo pr_printable_header_styles(); ?>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 4px 5px; font-size: 8.8pt; vertical-align: top; }
        th { text-align: center; font-weight: 700; }
        .ppmp-table th span { display: block; font-size: 7.4pt; font-weight: 400; }
        .right { text-align: right; }
        .center { text-align: center; }
        .signatory-table { margin-top: 18px; }
        .signatory-table td { width: 25%; min-height: 88px; text-align: center; vertical-align: bottom; padding: 18px 8px 8px; }
        .signatory-label { font-size: 8.4pt; font-weight: 700; display: block; margin-top: 18px; }
        @media print { body { margin: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="document">
    <?php echo pr_render_printable_header($header); ?>
    <?php if ($is_sample): ?>
        <p style="margin:0 0 12px; font-size:8.8pt; color:#555;">Sample layout data. Replace and refine formatting as needed.</p>
    <?php else: ?>
        <p style="margin:0 0 12px; font-size:8.8pt; color:#555;">
            Live PPMP printable for fiscal year <?php echo htmlspecialchars((string) ($sample_ppmp->fiscal_year ?? date('Y'))); ?>.
            Total rows: <?php echo count($sample_rows); ?>.
            Total budget: <?php echo number_format($total_amount, 2); ?>.
        </p>
    <?php endif; ?>

    <table class="ppmp-table">
        <thead>
            <tr>
                <th style="width:19%;">General Description and Objective<span>Column 1</span></th>
                <th style="width:9%;">Project Type<span>Column 2</span></th>
                <th style="width:8%;">Quantity / Size<span>Column 3</span></th>
                <th style="width:9%;">Mode of Procurement<span>Column 4</span></th>
                <th style="width:6%;">Pre-Proc. Conf.<span>Column 5</span></th>
                <th style="width:7%;">Start<span>Column 6</span></th>
                <th style="width:7%;">End<span>Column 7</span></th>
                <th style="width:8%;">Delivery<span>Column 8</span></th>
                <th style="width:10%;">Source of Fund<span>Column 9</span></th>
                <th style="width:9%;">Budget<span>Column 10</span></th>
                <th style="width:4%;">Docs<span>Column 11</span></th>
                <th style="width:4%;">Remarks<span>Column 12</span></th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sample_rows)): ?>
                <tr>
                    <td colspan="12" class="center">No PPMP line items available for this printable yet.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($sample_rows as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['description']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['project_type']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['quantity']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['mode']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['conference']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['start']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['end']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['delivery']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['fund_source']); ?></td>
                    <td class="right"><?php echo number_format((float) $row['amount'], 2); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['documents']); ?></td>
                    <td><?php echo htmlspecialchars($row['remarks']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="9" class="right"><strong>Total Budget</strong></td>
                <td class="right"><strong><?php echo number_format($total_amount, 2); ?></strong></td>
                <td></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="signatory-table">
        <tr>
            <?php if (empty($sample_signatories)): ?>
                <td>
                    <strong>Signature setup pending</strong><br>
                    Configure PPMP signatories as needed.<br>
                    <span class="signatory-label">For formatting reference</span>
                </td>
            <?php endif; ?>
            <?php foreach ($sample_signatories as $signatory): ?>
                <td>
                    <strong><?php echo htmlspecialchars($signatory['name']); ?></strong><br>
                    <?php echo htmlspecialchars($signatory['designation']); ?><br>
                    <span class="signatory-label"><?php echo htmlspecialchars($signatory['label']); ?></span>
                </td>
            <?php endforeach; ?>
        </tr>
    </table>
</div>
</body>
</html>
