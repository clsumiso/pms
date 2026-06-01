<?php require dirname(__DIR__) . '/purchase_request/printables/_print_header_shared.php'; ?>
<?php
$header = pr_printable_header_build('Abstract of Quotation', $pr, $ppmp ?? null, [
    'number_label' => 'Abstract Number',
    'number_value' => $snapshot['abstract']->abstract_number ?? 'Draft',
    'date_value' => !empty($snapshot['abstract']->created_at) ? date('D, d F Y', strtotime($snapshot['abstract']->created_at)) : date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
]);

$all_supplier_rows = array_values((array) ($snapshot['quotations'] ?? []));
$supplier_chunks = array_chunk($all_supplier_rows, 3);
if (empty($supplier_chunks)) {
    $supplier_chunks = [[]];
}
$quotation_item_map = $quotation_items_map ?? [];
$watermark_text = trim((string) ($watermark_text ?? ''));
$item_number_lines = [];
$abstract_item_map = [];
$review_recommendation_map = [];
foreach ((array) ($items ?? []) as $row_index => $pr_item) {
    $item_number_lines[] = ($row_index + 1) . ' ITEM NO.';
}
foreach ((array) ($snapshot['abstract_items'] ?? []) as $abstract_item) {
    $abstract_item_map[(int) ($abstract_item->pr_item_id ?? 0)] = (int) ($abstract_item->quotation_item_id ?? 0);
}
foreach ((array) ($twg_review_map ?? []) as $pr_item_id => $review_row) {
    $review_recommendation_map[(int) $pr_item_id] = (int) ($review_row->recommended_quotation_item_id ?? 0);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($document_label . ' - ' . ($pr->pr_number ?: 'Draft')); ?></title>
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 9px; color: #111; margin: 0; }
        <?php echo pr_printable_header_styles(); ?>
        .document { width: 100%; max-width: 100%; }
        .abstract-meta { margin-bottom: 8px; }
        .abstract-meta p { margin: 2px 0; }
        .abstract-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .abstract-table th,
        .abstract-table td { border: 1px solid #111; padding: 4px 3px; vertical-align: top; }
        .abstract-table th { text-align: center; font-size: 8px; line-height: 1.15; }
        .abstract-table td { font-size: 8px; line-height: 1.18; }
        .abstract-table .text-right { text-align: right; }
        .abstract-table .text-center { text-align: center; }
        .abstract-table .supplier-band { background: #e9eef5; font-weight: 700; letter-spacing: 0.3px; }
        .abstract-table .supplier-header { background: #f6f8fb; font-weight: 700; }
        .supplier-heading-wrap { position: relative; min-height: 18px; }
        .supplier-heading-number { position: absolute; left: 0; top: 0; font-weight: 700; }
        .supplier-heading-name { display: block; text-align: center; padding: 0 12px; font-weight: 700; font-size: 8px; line-height: 1.15; }
        .abstract-table .item-name { font-weight: 700; margin-bottom: 4px; }
        .abstract-table .item-spec { white-space: pre-line; word-break: break-word; }
        .abstract-table .offer-cell { white-space: pre-line; }
        .abstract-table .offer-primary { font-weight: 700; margin-bottom: 2px; }
        .abstract-table .offer-secondary { font-size: 7px; color: #333; }
        .abstract-table .offer-line { margin-bottom: 1px; }
        .abstract-table .total-row td { font-weight: 700; background: #fafafa; }
        .abstract-table .purpose-text { white-space: pre-line; }
        .abstract-table .award-basis-row td { font-weight: 700; background: #f5f5f5; }
        .abstract-table .footer-block { white-space: pre-line; min-height: 46px; }
        .checkbox-mark { font-family: Arial, Helvetica, sans-serif; letter-spacing: 0.2px; }
        .page-indicator { text-align: right; font-size: 8px; margin-bottom: 4px; }
        .abstract-page { page-break-after: always; }
        .abstract-page:last-of-type { page-break-after: auto; }
        .signature-grid { display: flex; gap: 12px; margin-top: 18px; }
        .signature-block { flex: 1 1 0; border-top: 1px solid #222; padding-top: 6px; min-height: 96px; }
        .signature-block img { max-height: 40px; max-width: 140px; display: block; margin: 4px 0; }
        .duki { font-family: Consolas, monospace; font-size: 8px; margin-top: 4px; }
        .print-watermark {
            position: fixed;
            top: 45%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-28deg);
            font-size: 42px;
            font-weight: 800;
            letter-spacing: 3px;
            color: rgba(150, 20, 20, 0.12);
            white-space: nowrap;
            z-index: 0;
            pointer-events: none;
        }
        .document { position: relative; z-index: 1; }
        @media print {
            html, body { width: 297mm; height: 210mm; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
<?php if ($watermark_text !== ''): ?>
<div class="print-watermark"><?php echo htmlspecialchars($watermark_text); ?></div>
<?php endif; ?>
<div class="document">
<?php foreach ($supplier_chunks as $page_index => $supplier_rows): ?>
<?php
$supplier_totals = [];
foreach ($supplier_rows as $supplier_row) {
    $quotation_id = (int) ($supplier_row->id ?? 0);
    $supplier_totals[$quotation_id] = 0.0;
    foreach ((array) ($quotation_item_map[$quotation_id] ?? []) as $quotation_item) {
        $supplier_totals[$quotation_id] += (float) ($quotation_item->total_price ?? 0);
    }
}
$page_count = count($supplier_chunks);
?>
<div class="abstract-page">
    <?php echo pr_render_printable_header($header); ?>

    <div class="page-indicator"><?php echo (int) ($page_index + 1); ?> of <?php echo (int) $page_count; ?></div>

    <div class="abstract-meta">
        <p><strong>PR Number:</strong> <?php echo htmlspecialchars($pr->pr_number ?: 'Draft'); ?></p>
        <p><strong>Abstract Number:</strong> <?php echo htmlspecialchars($snapshot['abstract']->abstract_number ?? 'Draft'); ?></p>
        <p><strong>Winning Vendor:</strong> <?php echo htmlspecialchars($snapshot['award']->company_name ?? ($snapshot['abstract']->winning_vendor_id ?? 'To be determined')); ?></p>
    </div>

    <table class="abstract-table">
        <colgroup>
            <col style="width:3.5%;">
            <col style="width:5%;">
            <col style="width:5%;">
            <col style="width:16%;">
            <col style="width:21%;">
            <col style="width:8.5%;">
            <?php if (!empty($supplier_rows)): ?>
                <?php foreach ($supplier_rows as $_unused_supplier): ?>
                    <col style="width:13%;">
                    <col style="width:7%;">
                    <col style="width:8%;">
                <?php endforeach; ?>
            <?php else: ?>
                <col style="width:13%;">
                <col style="width:7%;">
                <col style="width:8%;">
            <?php endif; ?>
        </colgroup>
        <thead>
            <tr>
                <th rowspan="3">No.</th>
                <th rowspan="3">Quantity</th>
                <th rowspan="3">UOM</th>
                <th rowspan="3">General Name of the Item</th>
                <th rowspan="3">Required Item Specification</th>
                <th rowspan="3">ABC Total Cost</th>
                <?php if (!empty($supplier_rows)): ?>
                    <th colspan="<?php echo count($supplier_rows) * 3; ?>" class="supplier-band">SUPPLIER QUOTATION DETAILS</th>
                <?php else: ?>
                    <th colspan="3" class="supplier-band">SUPPLIER QUOTATION DETAILS</th>
                <?php endif; ?>
            </tr>
            <tr>
                <?php if (!empty($supplier_rows)): ?>
                    <?php foreach ($supplier_rows as $supplier_index => $supplier_row): ?>
                        <th colspan="3" class="supplier-header">
                            <div class="supplier-heading-wrap">
                                <span class="supplier-heading-number"><?php echo (int) ($page_index * 3 + $supplier_index + 1); ?>.</span>
                                <span class="supplier-heading-name"><?php echo htmlspecialchars($supplier_row->company_name ?? 'Supplier'); ?></span>
                            </div>
                        </th>
                    <?php endforeach; ?>
                <?php else: ?>
                    <th colspan="3" class="supplier-header">No Supplier Quotation Available</th>
                <?php endif; ?>
            </tr>
            <tr>
                <?php if (!empty($supplier_rows)): ?>
                    <?php foreach ($supplier_rows as $supplier_row): ?>
                        <th>Offer Description</th>
                        <th>Unit Price</th>
                        <th>Total Cost</th>
                    <?php endforeach; ?>
                <?php else: ?>
                    <th>Offer Description</th>
                    <th>Unit Price</th>
                    <th>Total Cost</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($items)): ?>
                <?php foreach ($items as $row_index => $pr_item): ?>
                    <tr>
                        <td class="text-center"><?php echo (int) ($row_index + 1); ?></td>
                        <td class="text-center"><?php echo number_format((float) ($pr_item->quantity ?? 0), 2); ?></td>
                        <td class="text-center"><?php echo htmlspecialchars($pr_item->unit ?? ''); ?></td>
                        <td>
                            <div class="item-name"><?php echo htmlspecialchars($pr_item->item_name ?? ''); ?></div>
                        </td>
                        <td class="item-spec"><?php echo htmlspecialchars($pr_item->description ?? ''); ?></td>
                        <td class="text-right"><?php echo pr_format_money(((float) ($pr_item->quantity ?? 0)) * ((float) ($pr_item->unit_price ?? 0))); ?></td>
                        <?php if (!empty($supplier_rows)): ?>
                            <?php foreach ($supplier_rows as $supplier_row): ?>
                                <?php
                                $matched_item = null;
                                foreach ((array) ($quotation_item_map[(int) ($supplier_row->id ?? 0)] ?? []) as $quotation_item) {
                                    if ((int) ($quotation_item->pr_item_id ?? 0) === (int) ($pr_item->id ?? 0)) {
                                        $matched_item = $quotation_item;
                                        break;
                                    }
                                }
                                ?>
                                <td class="offer-cell">
                                    <?php if (!empty($matched_item)): ?>
                                        <?php
                                        $offer_details = [];
                                        foreach ([
                                            trim((string) ($matched_item->offer_description ?? '')),
                                            trim((string) ($matched_item->bidder_brand_model ?? '')),
                                        ] as $offer_part) {
                                            if ($offer_part === '') {
                                                continue;
                                            }
                                            $normalized_offer_part = preg_replace('/\s+/', ' ', $offer_part);
                                            $already_exists = false;
                                            foreach ($offer_details as $existing_offer_part) {
                                                if (strcasecmp($existing_offer_part, $normalized_offer_part) === 0) {
                                                    $already_exists = true;
                                                    break;
                                                }
                                            }
                                            if (!$already_exists) {
                                                $offer_details[] = $normalized_offer_part;
                                            }
                                        }
                                        ?>
                                        <?php if (!empty($offer_details)): ?>
                                            <?php foreach ($offer_details as $offer_index => $offer_text): ?>
                                                <div class="<?php echo $offer_index === 0 ? 'offer-primary' : 'offer-secondary'; ?> offer-line">
                                                    <?php echo nl2br(htmlspecialchars($offer_text)); ?>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="text-right"><?php echo $matched_item ? pr_format_money($matched_item->unit_price ?? 0) : ''; ?></td>
                                <td class="text-right"><?php echo $matched_item ? pr_format_money($matched_item->total_price ?? 0) : ''; ?></td>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <td></td>
                            <td></td>
                            <td></td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <tr class="total-row">
                    <td colspan="6" class="text-right">TOTAL</td>
                    <?php if (!empty($supplier_rows)): ?>
                        <?php foreach ($supplier_rows as $supplier_row): ?>
                            <td></td>
                            <td></td>
                            <td class="text-right"><?php echo pr_format_money($supplier_totals[(int) ($supplier_row->id ?? 0)] ?? 0); ?></td>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <td></td>
                        <td></td>
                        <td></td>
                    <?php endif; ?>
                </tr>
                <tr class="award-basis-row">
                    <td colspan="<?php echo 6 + max(3, count($supplier_rows) * 3); ?>">
                        AWARDING OF CONTRACT BASIS <span class="checkbox-mark">[ ] LCRB&nbsp;&nbsp;[ ] HRRB&nbsp;&nbsp;[ ] MEARB&nbsp;&nbsp;[ ] MARB</span>
                    </td>
                </tr>
                <tr>
                    <td colspan="<?php echo 6 + max(3, count($supplier_rows) * 3); ?>" class="purpose-text">
                        <strong>Purpose:</strong> <?php echo htmlspecialchars($pr->purpose ?? ''); ?>
                    </td>
                </tr>
                <?php
                $supplier_column_total = max(3, count($supplier_rows) * 3);
                $footer_middle_colspan = min(3, max(1, $supplier_column_total));
                $footer_right_colspan = 6 + $supplier_column_total - 4 - $footer_middle_colspan;
                ?>
                <tr>
                    <td colspan="4" class="footer-block">
                        <strong>Date :</strong> <?php echo htmlspecialchars(!empty($snapshot['abstract']->prepared_at) ? date('M d, Y', strtotime($snapshot['abstract']->prepared_at)) : (!empty($snapshot['abstract']->created_at) ? date('M d, Y', strtotime($snapshot['abstract']->created_at)) : date('M d, Y'))); ?>
                        <br><strong>PR No :</strong> <?php echo htmlspecialchars($pr->pr_number ?? ''); ?>
                        <br><strong>RFQ No :</strong> <?php echo htmlspecialchars($snapshot['rfq']->rfq_number ?? ''); ?>
                    </td>
                    <td colspan="<?php echo $footer_middle_colspan; ?>" class="footer-block"><?php echo htmlspecialchars(implode("\n", $item_number_lines)); ?></td>
                    <td colspan="<?php echo $footer_right_colspan; ?>" class="footer-block"><?php echo htmlspecialchars(implode("\n", $item_number_lines)); ?></td>
                </tr>
            <?php else: ?>
                <tr>
                    <td colspan="<?php echo 6 + max(3, count($supplier_rows) * 3); ?>" class="text-center">No PR items available for abstract printing.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <?php if ($page_index === $page_count - 1): ?>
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
    <?php endif; ?>
</div>
<?php endforeach; ?>
</div>
</body>
</html>
