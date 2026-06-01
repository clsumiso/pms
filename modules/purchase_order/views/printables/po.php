<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require dirname(dirname(dirname(__DIR__))) . '/procurement_request/views/purchase_request/printables/_print_header_shared.php'; ?>
<?php
$purchase_order = $selected_po ?? null;
$vendor_name = $purchase_order->company_name ?? 'To be assigned';
$certified_signature_url = '';
if (!empty($purchase_order->funds_verified_by)) {
    $certified_signature_url = admin_url('procurement_request/purchase_request/signature/' . (int) $purchase_order->funds_verified_by . '?variant=print');
}
$header = pr_printable_header_build('Purchase Order', $pr, $ppmp ?? null, [
    'number_label' => 'PO Number',
    'number_value' => $purchase_order->po_number ?? 'Draft',
    'date_value' => !empty($purchase_order->po_date) ? date('D, d F Y', strtotime($purchase_order->po_date)) : date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
    'back_url' => admin_url('purchase_order/manage/' . (int) ($pr->id ?? 0)),
    'bar_title' => 'Purchase Order Printable',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars('Purchase Order - ' . ($purchase_order->po_number ?? 'Draft')); ?></title>
    <style>
        @page { size: A4 portrait; margin: 16mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 0; }
        <?php echo pr_printable_header_styles(); ?>
        .header { margin-bottom: 18px; }
        .header h2 { margin: 0 0 6px; }
        .meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px 18px; margin-bottom: 14px; }
        .meta-row strong { display: inline-block; min-width: 160px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #222; padding: 6px 8px; vertical-align: top; }
        th { background: #f3f6ef; text-align: left; }
        .text-right { text-align: right; }
        .signatures { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 26px; margin-top: 40px; }
        .signature-box { border-top: 1px solid #222; padding-top: 8px; min-height: 80px; }
        .signature-image { display: block; max-width: 180px; max-height: 60px; object-fit: contain; margin: 0 0 8px; }
    </style>
</head>
<body>
    <?php echo pr_render_printable_header($header); ?>
    <div class="header">
        <div><strong>PR Number:</strong> <?php echo htmlspecialchars($pr->pr_number ?? '—'); ?></div>
        <div><strong>PPMP Number:</strong> <?php echo htmlspecialchars($ppmp->control_number ?? '—'); ?></div>
    </div>

    <div class="meta-grid">
        <div class="meta-row"><strong>PO Number:</strong> <?php echo htmlspecialchars($purchase_order->po_number ?? 'Draft'); ?></div>
        <div class="meta-row"><strong>PO Date:</strong> <?php echo !empty($purchase_order->po_date) ? _d($purchase_order->po_date) : '—'; ?></div>
        <div class="meta-row"><strong>Vendor:</strong> <?php echo htmlspecialchars($vendor_name); ?></div>
        <div class="meta-row"><strong>Mode of Procurement:</strong> <?php echo htmlspecialchars($purchase_order->mode_of_procurement ?? '—'); ?></div>
        <div class="meta-row"><strong>Requestor:</strong> <?php echo htmlspecialchars($pr->staff_name ?? '—'); ?></div>
        <div class="meta-row"><strong>Certified Funds Available:</strong> <?php echo htmlspecialchars($purchase_order->certified_funds_name ?? 'To be selected'); ?></div>
        <div class="meta-row"><strong>Funds Verification:</strong> <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($purchase_order->funds_verification_status ?? 'pending_certification')))); ?></div>
        <div class="meta-row"><strong>Total Amount:</strong> <?php echo purchase_order_format_money($purchase_order->total_amount ?? 0); ?></div>
    </div>

    <div style="margin-top:10px;">
        <strong>Purpose:</strong>
        <div><?php echo nl2br(htmlspecialchars($pr->purpose ?? '—')); ?></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Description</th>
                <th>UOM</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Unit Price</th>
                <th class="text-right">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach (($purchase_order->items ?? []) as $item): ?>
                <tr>
                    <td><?php echo htmlspecialchars($item->item_name ?? 'Item'); ?></td>
                    <td><?php echo htmlspecialchars($item->description ?? '—'); ?></td>
                    <td><?php echo htmlspecialchars($item->uom ?? '—'); ?></td>
                    <td class="text-right"><?php echo number_format((float) ($item->quantity ?? 0), 2); ?></td>
                    <td class="text-right"><?php echo purchase_order_format_money($item->unit_price ?? 0); ?></td>
                    <td class="text-right"><?php echo purchase_order_format_money($item->total_amount ?? 0); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="signatures">
        <div class="signature-box">
            <strong>Prepared By</strong><br>
            Procurement / BAC Secretariat
        </div>
        <div class="signature-box">
            <strong>Certified Funds Available</strong><br>
            <?php if (!empty($certified_signature_url) && (string) ($purchase_order->funds_verification_status ?? '') === 'verified'): ?>
                <img src="<?php echo htmlspecialchars($certified_signature_url); ?>" alt="Certified Funds Signature" class="signature-image">
            <?php endif; ?>
            <?php echo htmlspecialchars($purchase_order->certified_funds_name ?? 'To be selected'); ?>
            <?php if (!empty($purchase_order->funds_verified_at)): ?>
                <div style="margin-top:6px;font-size:11px;">Signed on <?php echo _dt($purchase_order->funds_verified_at); ?></div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
