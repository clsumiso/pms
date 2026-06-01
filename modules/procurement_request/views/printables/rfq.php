<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require dirname(__DIR__) . '/purchase_request/printables/_print_header_shared.php'; ?>
<?php
$header = pr_printable_header_build('Request for Quotation', $pr, $ppmp ?? null, [
    'number_label' => 'RFQ Number',
    'number_value' => $snapshot['rfq']->rfq_number ?? 'Draft',
    'date_value' => !empty($snapshot['rfq']->created_at) ? date('D, d F Y', strtotime($snapshot['rfq']->created_at)) : date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
    'meta_rows' => [
        ['label' => 'Fund Cluster', 'value' => ($pr->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : '')],
        ['label' => 'RFQ Type', 'value' => $rfq_type->rfq_type_name ?? 'Default RFQ'],
        ['label' => 'RCC', 'value' => $ppmp->rcc ?? $pr->rcc ?? ''],
    ],
]);
$quotations = $snapshot['quotations'] ?? [];
$quotation_items_map = [];
foreach ($quotations as $quotation_row) {
    $quotation_items_map[(int) ($quotation_row->id ?? 0)] = $this->pr_model->get_quotation_items((int) ($quotation_row->id ?? 0));
}
$evaluation_source_label = ((string) ($snapshot['rfq']->evaluation_source ?? '') === 'buyers_clerk')
    ? 'Buyers Clerk Recommendation'
    : 'TWG Review';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($document_label . ' - ' . ($pr->pr_number ?: 'Draft')); ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 24px; }
        <?php echo pr_printable_header_styles(); ?>
        .doc-meta { margin-bottom: 18px; }
        .doc-meta div { margin-bottom: 4px; }
        .requirements-table { margin: 16px 0 18px; border-collapse: collapse; width: 100%; }
        .requirements-table th,
        .requirements-table td { border: 1px solid #222; padding: 6px 8px; vertical-align: top; }
        .items-table,
        .compare-table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        .items-table th,
        .items-table td,
        .compare-table th,
        .compare-table td { border: 1px solid #222; padding: 6px 8px; vertical-align: top; }
        .compare-table th { font-size: 11px; }
        .compare-pr-head { background: #dcefd9; }
        .compare-recommended { background: #eef8e9; }
        .section-title { margin-top: 18px; margin-bottom: 8px; font-size: 14px; font-weight: 700; }
        .attachment-list { margin: 8px 0 0; padding-left: 18px; }
        .attachment-list li { margin-bottom: 4px; }
        .signature-grid { display: flex; gap: 24px; margin-top: 28px; }
        .signature-block { flex: 1 1 0; border-top: 1px solid #222; padding-top: 8px; min-height: 120px; }
        .signature-block img { max-height: 54px; max-width: 180px; display: block; margin: 6px 0; }
        .duki { font-family: Consolas, monospace; font-size: 11px; margin-top: 6px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body>
<div class="document">
<?php echo pr_render_printable_header($header); ?>
<div class="doc-meta">
    <div><strong>PR Number:</strong> <?php echo htmlspecialchars($pr->pr_number ?: 'Draft'); ?></div>
    <div><strong>RFQ Number:</strong> <?php echo htmlspecialchars($snapshot['rfq']->rfq_number ?? 'Draft'); ?></div>
    <div><strong>RFQ Type:</strong> <?php echo htmlspecialchars($rfq_type->rfq_type_name ?? 'Default RFQ'); ?></div>
    <div><strong>Mode of Procurement:</strong> <?php echo htmlspecialchars($procurement_mode->name ?? ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? '')); ?></div>
    <div><strong>Purpose:</strong> <?php echo htmlspecialchars($pr->purpose ?: ''); ?></div>
    <div><strong>Recommendation Source:</strong> <?php echo htmlspecialchars($evaluation_source_label); ?></div>
</div>

<?php if (!empty($rfq_requirements)): ?>
<table class="requirements-table">
    <thead>
        <tr>
            <th colspan="2" align="left">Documentary Requirements</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($rfq_requirements as $index => $requirement): ?>
        <tr>
            <td style="width:40px;" align="center"><?php echo (int) $index + 1; ?></td>
            <td><?php echo htmlspecialchars($requirement->requirement ?? ''); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<div class="section-title">Procured Items</div>
<table class="items-table">
    <thead>
        <tr>
            <th align="center" style="width:55px;">#</th>
            <th align="center" style="width:80px;">Qty</th>
            <th align="center" style="width:80px;">UOM</th>
            <th align="left">General Name of the Item</th>
            <th align="left">Required Item Specification</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $index => $item): ?>
        <tr>
            <td align="center"><?php echo (int) $index + 1; ?></td>
            <td align="center"><?php echo number_format((float) $item->quantity, 2); ?></td>
            <td align="center"><?php echo htmlspecialchars($item->unit); ?></td>
            <td><?php echo htmlspecialchars($item->item_name); ?></td>
            <td><?php echo nl2br(htmlspecialchars($item->description ?? '')); ?></td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if (!empty($quotations)): ?>
<div class="section-title">Comparison Review Result</div>
<table class="compare-table">
    <thead>
        <tr>
            <th colspan="4" class="compare-pr-head">PR / Request for Quotation Items</th>
            <?php foreach ($quotations as $quotation): ?>
                <th colspan="3"><?php echo htmlspecialchars($quotation->company_name ?? 'Vendor'); ?></th>
            <?php endforeach; ?>
        </tr>
        <tr>
            <th class="compare-pr-head">Item No.</th>
            <th class="compare-pr-head">Qty</th>
            <th class="compare-pr-head">UOM</th>
            <th class="compare-pr-head">General Name / Required Item Specification</th>
            <?php foreach ($quotations as $quotation): ?>
                <th>Offer Description</th>
                <th>Unit Price</th>
                <th>Total Cost</th>
            <?php endforeach; ?>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($items as $index => $item): ?>
            <?php $review_row = $twg_review_map[(int) ($item->id ?? 0)] ?? null; ?>
            <tr>
                <td class="compare-pr-head" align="center"><?php echo (int) $index + 1; ?></td>
                <td class="compare-pr-head" align="center"><?php echo number_format((float) $item->quantity, 2); ?></td>
                <td class="compare-pr-head" align="center"><?php echo htmlspecialchars($item->unit); ?></td>
                <td class="compare-pr-head"><strong><?php echo htmlspecialchars($item->item_name); ?></strong><br><?php echo nl2br(htmlspecialchars($item->description ?? '')); ?></td>
                <?php foreach ($quotations as $quotation): ?>
                    <?php $matched_item = null; foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) { if ((int) ($quotation_item->pr_item_id ?? 0) === (int) ($item->id ?? 0)) { $matched_item = $quotation_item; break; } } ?>
                    <?php $is_recommended = !empty($review_row) && (int) ($review_row->quotation_id ?? 0) === (int) ($quotation->id ?? 0) && !empty($matched_item) && (int) ($matched_item->id ?? 0) === (int) ($review_row->recommended_quotation_item_id ?? 0); ?>
                    <td class="<?php echo $is_recommended ? 'compare-recommended' : ''; ?>">
                        <?php echo nl2br(htmlspecialchars($matched_item->bidder_brand_model ?? $matched_item->offer_description ?? '')); ?>
                        <?php if ($is_recommended): ?><div><strong><?php echo htmlspecialchars($evaluation_source_label); ?></strong></div><?php endif; ?>
                    </td>
                    <td align="right" class="<?php echo $is_recommended ? 'compare-recommended' : ''; ?>"><?php echo pr_format_money($matched_item->unit_price ?? 0); ?></td>
                    <td align="right" class="<?php echo $is_recommended ? 'compare-recommended' : ''; ?>"><?php echo pr_format_money($matched_item->total_price ?? 0); ?></td>
                <?php endforeach; ?>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>

<?php if (!empty($twg_general_attachments)): ?>
<div class="section-title">Evaluation Report Attachments</div>
<ul class="attachment-list">
    <?php foreach ($twg_general_attachments as $attachment): ?>
        <li><?php echo htmlspecialchars($attachment->file_name ?? 'Attachment'); ?><?php if (($attachment->attachment_type ?? 'file') === 'url'): ?> - <?php echo htmlspecialchars($attachment->source_url ?? ''); ?><?php endif; ?></li>
    <?php endforeach; ?>
</ul>
<?php endif; ?>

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
