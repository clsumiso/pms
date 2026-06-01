<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require dirname(__DIR__) . '/purchase_request/printables/_print_header_shared.php'; ?>
<?php
$header = pr_printable_header_build('Purchase Order', $pr, $ppmp ?? null, [
    'number_label' => 'PO Number',
    'number_value' => $snapshot['purchase_order']->po_number ?? 'Draft',
    'date_value' => !empty($snapshot['purchase_order']->created_at) ? date('D, d F Y', strtotime($snapshot['purchase_order']->created_at)) : date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($document_label . ' - ' . ($pr->pr_number ?: 'Draft')); ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 24px; }
        <?php echo pr_printable_header_styles(); ?>
        .signature-grid { display: flex; gap: 18px; margin-top: 28px; }
        .signature-block { flex: 1 1 0; border-top: 1px solid #222; padding-top: 8px; min-height: 120px; }
        .signature-block img { max-height: 54px; max-width: 180px; display: block; margin: 6px 0; }
        .duki { font-family: Consolas, monospace; font-size: 11px; margin-top: 6px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="document">
<?php echo pr_render_printable_header($header); ?>
<p><strong>PR Number:</strong> <?php echo htmlspecialchars($pr->pr_number ?: 'Draft'); ?></p>
<p><strong>PO Number:</strong> <?php echo htmlspecialchars($snapshot['purchase_order']->po_number ?? 'Draft'); ?></p>
<p><strong>Vendor:</strong> <?php echo htmlspecialchars($snapshot['purchase_order']->company_name ?? $snapshot['award']->company_name ?? 'To be assigned'); ?></p>

<p><!-- SIGNATURE BLOCK: po_signatories -->This printable is a scaffold only. It exposes data bindings and signature slots for later layout work.</p>

<table border="1" cellspacing="0" cellpadding="6" width="100%">
    <thead>
        <tr>
            <th align="left">Item</th>
            <th align="center">Qty</th>
            <th align="center">Unit</th>
            <th align="right">Unit Price</th>
            <th align="right">Total</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach (($snapshot['purchase_order_items'] ?? []) as $row): ?>
        <tr>
            <td><?php echo htmlspecialchars($row->item_name); ?></td>
            <td align="center"><?php echo number_format((float) $row->quantity, 2); ?></td>
            <td align="center"><?php echo htmlspecialchars($row->unit); ?></td>
            <td align="right"><?php echo pr_format_money($row->unit_price); ?></td>
            <td align="right"><?php echo pr_format_money($row->total_price); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<div class="signature-grid">
    <?php foreach ($signatories as $signatory): ?>
    <div class="signature-block">
        <div><strong><?php echo htmlspecialchars($signatory['slot_label']); ?></strong></div>
        <?php if ($duki_position === 'above' && !empty($signatory['duki']->duki_code)): ?>
        <div class="duki">Document Key: <?php echo htmlspecialchars($signatory['duki']->duki_code); ?></div>
        <?php endif; ?>
        <!-- SIGNATURE BLOCK: <?php echo htmlspecialchars($signatory['role_code']); ?> -->
        <?php if (!empty($signatory['signature_url']) && !empty($signatory['staff_id'])): ?>
        <img src="<?php echo htmlspecialchars($signatory['signature_url']); ?>" alt="Signature">
        <?php endif; ?>
        <div><strong><?php echo htmlspecialchars($signatory['name']); ?></strong></div>
        <div><?php echo htmlspecialchars($signatory['designation']); ?></div>
        <?php if ($duki_position !== 'above' && !empty($signatory['duki']->duki_code)): ?>
        <div class="duki">Document Key: <?php echo htmlspecialchars($signatory['duki']->duki_code); ?></div>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
</div>
</div>
</body>
</html>
