<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$is_sample = isset($is_sample) ? (bool) $is_sample : true;
$sample_rows = isset($sample_rows) && is_array($sample_rows) ? $sample_rows : [];
$sample_signatories = isset($sample_signatories) && is_array($sample_signatories) ? $sample_signatories : [];
$header = pr_printable_header_build('Annual Procurement Plan (APP)', null, $sample_app, [
    'bar_title' => $is_sample ? 'APP Printable Sample' : 'APP Printable',
    'number_label' => 'APP Number',
    'number_value' => $sample_app->app_number ?? '',
    'date_label' => 'Fiscal Year',
    'date_value' => $sample_app->fiscal_year ?? date('Y'),
    'fund_cluster' => $sample_app->fund_cluster ?? '',
    'rcc' => $sample_app->rcc ?? '',
    'general_description' => $sample_app->project_title ?? '',
    'purpose' => $sample_app->purpose ?? '',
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
    <title><?php echo $is_sample ? 'APP Printable Sample' : 'APP Printable'; ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 10pt; color: #111; margin: 18px; }
        <?php echo pr_printable_header_styles(); ?>
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #000; padding: 5px 6px; font-size: 8.9pt; vertical-align: top; }
        th { text-align: center; font-weight: 700; }
        .right { text-align: right; }
        .center { text-align: center; }
        .signatory-table { margin-top: 18px; }
        .signatory-table td { width: 33.33%; min-height: 88px; text-align: center; vertical-align: bottom; padding: 18px 8px 8px; }
        .signatory-label { font-size: 8.4pt; font-weight: 700; display: block; margin-top: 18px; }
        @media print { body { margin: 0; } .no-print { display: none !important; } }
    </style>
</head>
<body>
<div class="document">
    <?php echo pr_render_printable_header($header); ?>
    <?php if ($is_sample): ?>
        <p style="margin:0 0 12px; font-size:8.8pt; color:#555;">Sample consolidated APP rows. Replace and refine formatting as needed.</p>
    <?php elseif (!empty($app_summary)): ?>
        <p style="margin:0 0 12px; font-size:8.8pt; color:#555;">
            Live consolidated APP for fiscal year <?php echo htmlspecialchars((string) ($app_summary['year'] ?? $sample_app->fiscal_year ?? '')); ?>.
            Approved PPMP count: <?php echo (int) ($app_summary['count'] ?? 0); ?>.
            Total cost: <?php echo number_format((float) ($app_summary['total_cost'] ?? 0), 2); ?>.
        </p>
    <?php endif; ?>

    <table>
        <thead>
            <tr>
                <th style="width:16%;">Office</th>
                <th style="width:14%;">PPMP Number</th>
                <th style="width:18%;">Category</th>
                <th style="width:12%;">Mode</th>
                <th style="width:14%;">Fund Source</th>
                <th style="width:12%;">Amount</th>
                <th style="width:14%;">Remarks</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($sample_rows)): ?>
                <tr>
                    <td colspan="7" class="center">No APP rows are available for this printable yet.</td>
                </tr>
            <?php endif; ?>
            <?php foreach ($sample_rows as $row): ?>
                <tr>
                    <td><?php echo htmlspecialchars($row['office']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['ppmp_number']); ?></td>
                    <td><?php echo htmlspecialchars($row['category']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['mode']); ?></td>
                    <td class="center"><?php echo htmlspecialchars($row['fund_source']); ?></td>
                    <td class="right"><?php echo number_format((float) $row['amount'], 2); ?></td>
                    <td><?php echo htmlspecialchars($row['remarks']); ?></td>
                </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="5" class="right"><strong>Total Consolidated APP Amount</strong></td>
                <td class="right"><strong><?php echo number_format($total_amount, 2); ?></strong></td>
                <td></td>
            </tr>
        </tbody>
    </table>

    <table class="signatory-table">
        <tr>
            <?php if (empty($sample_signatories)): ?>
                <td>
                    <strong>Signature setup pending</strong><br>
                    Configure APP signatories as needed.<br>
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
