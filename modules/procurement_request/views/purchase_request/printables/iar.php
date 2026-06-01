<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$supplier_name = $iar->supplier_name ?? ($supplier->company_name ?? $supplier->company ?? $po->company_name ?? '');
$po_number = $iar->po_number ?? ($po->po_number ?? '');
$po_date = $iar->po_date ?? ($po->po_date ?? '');
$requisitioning_office = $iar->requisitioning_office ?? ($pr->department_name ?? '');
$fund_cluster = $iar->fund_cluster ?? (($pr->fund_source_code ?? '') !== '' ? (string) $pr->fund_source_code : trim((string) ($pr->fund_source_name ?? '')));
$sig1 = $signatories[0] ?? null;
$sig2 = $signatories[1] ?? null;
$sig3 = $signatories[2] ?? null;
$total_amount = 0;
foreach ((array) $iar_items as $item) {
    $line_amount = (float) ($item->total_amount ?? 0);
    if ($line_amount <= 0) {
        $line_amount = ((float) ($item->unit_cost ?? 0)) * ((float) ($item->qty_delivered ?? $item->qty_ordered ?? 0));
    }
    $total_amount += $line_amount;
}
if ($total_amount <= 0) {
    $total_amount = (float) ($pr->abc_amount ?? 0);
}
function pr_sig_name($sig)
{
    return trim((string) ($sig['name'] ?? ''));
}
function pr_sig_designation($sig, $fallback = '')
{
    $value = trim((string) ($sig['designation'] ?? ''));
    return $value !== '' ? $value : $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>IAR - <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  body { font-family: "Times New Roman", serif; font-size: 11px; color: #000; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  td, th { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
  .form-title-plain { text-align: center; font-size: 20px; font-weight: 700; margin: 8px 0 12px; text-transform: uppercase; }
  .header-table td { padding: 3px 5px; }
  .label-cell { width: 115px; white-space: nowrap; }
  .value-cell { font-weight: 700; }
  .center { text-align: center; }
  .right { text-align: right; }
  .italic { font-style: italic; }
  .item-head { font-style: italic; font-weight: 700; text-align: center; }
  .item-table td, .item-table th { font-size: 10.5px; }
  .description-cell { height: 360px; }
  .desc-line { line-height: 1.25; }
  .total-row td { font-weight: 700; }
  .section-title { font-style: italic; font-weight: 700; text-align: center; }
  .signature-line { display: block; border-bottom: 1px solid #000; height: 22px; margin-bottom: 4px; }
  .name-line { font-weight: 700; text-transform: uppercase; display: block; margin-top: 14px; }
  .designation-line { display: block; }
  .check-box { display: inline-block; width: 15px; height: 15px; border: 1px solid #000; text-align: center; line-height: 13px; margin-right: 6px; font-size: 13px; }
  .duki-code { font-size: 8px; color: #555; margin-top: 3px; }
  .footnote { font-size: 10px; margin-top: 4px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <div class="print-bar no-print">
    <div><strong>Inspection and Acceptance Report</strong></div>
    <div style="display:flex; gap:8px; align-items:center;">
      <a href="<?php echo htmlspecialchars(admin_url('procurement_request/purchase_request/view/' . (int) $pr->id)); ?>">Back</a>
      <button class="btn-print" onclick="window.print()">Print</button>
    </div>
  </div>

  <div class="form-title-plain">Inspection and Acceptance Report</div>

  <table class="header-table">
    <colgroup>
      <col style="width:115px;">
      <col style="width:260px;">
      <col style="width:110px;">
      <col style="width:140px;">
      <col style="width:95px;">
      <col style="width:140px;">
    </colgroup>
    <tr>
      <td colspan="4" style="border-right:0;"></td>
      <td class="right" style="border-left:0; font-weight:700;">Fund Cluster :</td>
      <td class="value-cell center"><?= htmlspecialchars($fund_cluster !== '' ? $fund_cluster : ' ') ?></td>
    </tr>
    <tr>
      <td class="label-cell">Supplier</td>
      <td colspan="3" class="value-cell"><?= htmlspecialchars($supplier_name) ?></td>
      <td class="label-cell">IAR No.</td>
      <td class="value-cell"><?= htmlspecialchars($iar->iar_number ?? '') ?></td>
    </tr>
    <tr>
      <td class="label-cell">PO No./Date</td>
      <td colspan="3" class="value-cell"><?= htmlspecialchars(trim($po_number . ($po_date ? '    ' . date('F j, Y', strtotime($po_date)) : ''))) ?></td>
      <td class="label-cell">Date</td>
      <td class="value-cell"><?= htmlspecialchars(!empty($iar->date) ? date('n-j-y', strtotime($iar->date)) : '') ?></td>
    </tr>
    <tr>
      <td class="label-cell">Requisitioning Office/Dept.</td>
      <td colspan="3" class="value-cell"><?= htmlspecialchars($requisitioning_office) ?></td>
      <td class="label-cell">Invoice No.</td>
      <td class="value-cell"><?= htmlspecialchars($iar->invoice_number ?? '') ?></td>
    </tr>
    <tr>
      <td class="label-cell">Responsibility Center Code</td>
      <td colspan="3" class="value-cell"><?= htmlspecialchars($iar->responsibility_center_code ?? '') ?></td>
      <td class="label-cell">Date</td>
      <td class="value-cell"><?= htmlspecialchars(!empty($iar->invoice_date) ? date('n-j-y', strtotime($iar->invoice_date)) : '') ?></td>
    </tr>
  </table>

  <table class="item-table">
    <colgroup>
      <col style="width:75px;">
      <col style="width:auto;">
      <col style="width:70px;">
      <col style="width:70px;">
      <col style="width:80px;">
      <col style="width:95px;">
    </colgroup>
    <tr>
      <th class="item-head">Stock/<br>Property No.</th>
      <th class="item-head">Description</th>
      <th class="item-head">Unit</th>
      <th class="item-head">Unit Cost</th>
      <th class="item-head">Quantity</th>
      <th class="item-head">Amount</th>
    </tr>
    <?php
    $printed = 0;
    foreach ((array) $iar_items as $item):
        $printed++;
        $line_amount = (float) ($item->total_amount ?? 0);
        if ($line_amount <= 0) {
            $line_amount = ((float) ($item->unit_cost ?? 0)) * ((float) ($item->qty_delivered ?? $item->qty_ordered ?? 0));
        }
    ?>
      <tr>
        <td><?= htmlspecialchars($item->stock_number ?? '') ?></td>
        <td class="description-cell">
          <div class="desc-line"><?= nl2br(htmlspecialchars($item->general_name ?? '')) ?></div>
          <?php if (!empty($item->remarks)): ?>
            <div class="desc-line" style="margin-top:6px;"><?= nl2br(htmlspecialchars($item->remarks)) ?></div>
          <?php endif; ?>
        </td>
        <td class="center"><?= htmlspecialchars($item->uom ?? '') ?></td>
        <td class="right"><?= number_format((float) ($item->unit_cost ?? 0), 2) ?></td>
        <td class="center"><?= rtrim(rtrim(number_format((float) ($item->qty_delivered ?? $item->qty_ordered ?? 0), 2), '0'), '.') ?></td>
        <td class="right"><?= number_format($line_amount, 2) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php for ($blank = $printed; $blank < 6; $blank++): ?>
      <tr>
        <td>&nbsp;</td>
        <td style="height:44px;"></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    <?php endfor; ?>
    <tr class="total-row">
      <td colspan="5" class="right">TOTAL</td>
      <td class="right"><?= number_format($total_amount, 2) ?></td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:50%;">
      <col style="width:50%;">
    </colgroup>
    <tr>
      <td class="section-title">INSPECTION</td>
      <td class="section-title">ACCEPTANCE</td>
    </tr>
    <tr>
      <td>
        <div><strong>Date Inspected :</strong> <span class="signature-line" style="display:inline-block; width:180px; height:16px; margin:0 0 0 6px; vertical-align:middle;"><?= htmlspecialchars(!empty($iar->delivery_date) ? date('n/j/y', strtotime($iar->delivery_date)) : '') ?></span></div>
        <div style="margin-top:10px;">Inspected, verified and found in order as to quantity and specifications</div>
        <div style="margin-top:18px; text-align:center;">
          <?php if (!empty($sig1['signature_url'])): ?><img src="<?= htmlspecialchars($sig1['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
          <span class="name-line"><?= htmlspecialchars(pr_sig_name($sig1)) ?></span>
          <span class="designation-line"><?= htmlspecialchars(pr_sig_designation($sig1, 'Technical Inspector')) ?></span>
          <?php if (!empty($sig1['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig1['duki']->duki_code) ?></div><?php endif; ?>
        </div>
        <div style="margin-top:16px; text-align:center;">
          <?php if (!empty($sig2['signature_url'])): ?><img src="<?= htmlspecialchars($sig2['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
          <span class="name-line"><?= htmlspecialchars(pr_sig_name($sig2)) ?></span>
          <span class="designation-line"><?= htmlspecialchars(pr_sig_designation($sig2, 'Property Inspector')) ?></span>
          <?php if (!empty($sig2['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig2['duki']->duki_code) ?></div><?php endif; ?>
        </div>
      </td>
      <td>
        <div><strong>Date Received :</strong> <span class="signature-line" style="display:inline-block; width:180px; height:16px; margin:0 0 0 6px; vertical-align:middle;"><?= htmlspecialchars(!empty($iar->receipt_date) ? date('M j, Y', strtotime($iar->receipt_date)) : '') ?></span></div>
        <div style="margin-top:14px;">
          <div><span class="check-box"><?= (!isset($iar->acceptance_status) || $iar->acceptance_status === '' || $iar->acceptance_status === 'complete') ? '&#10003;' : '' ?></span> Complete</div>
          <div style="margin-top:10px;"><span class="check-box"><?= !empty($iar->acceptance_status) && $iar->acceptance_status === 'partial' ? '&#10003;' : '' ?></span> Partial (pls. specify quantity)<?= !empty($iar->acceptance_partial_quantity) ? ': ' . htmlspecialchars(rtrim(rtrim(number_format((float) $iar->acceptance_partial_quantity, 2), '0'), '.')) : '' ?></div>
        </div>
        <div style="margin-top:44px; text-align:center;">
          <?php if (!empty($sig3['signature_url'])): ?><img src="<?= htmlspecialchars($sig3['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
          <span class="name-line"><?= htmlspecialchars(pr_sig_name($sig3)) ?></span>
          <span class="designation-line"><?= htmlspecialchars(pr_sig_designation($sig3, 'Chief, Property and Supply')) ?></span>
          <?php if (!empty($sig3['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig3['duki']->duki_code) ?></div><?php endif; ?>
        </div>
      </td>
    </tr>
  </table>

  <div class="footnote">For Property &amp; Supply Office use only</div>
</div>
<?= pr_printable_autoprint_script() ?>
</body>
</html>
