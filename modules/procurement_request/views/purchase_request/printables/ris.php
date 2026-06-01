<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$sig1 = $signatories[0] ?? null;
$sig2 = $signatories[1] ?? null;
$sig3 = $signatories[2] ?? null;
$sig4 = $signatories[3] ?? null;
$fund_cluster = $ris->fund_cluster ?? (($pr->fund_source_code ?? '') !== '' ? (string) $pr->fund_source_code : '');
$entity_name = $ris->entity_name ?? 'Central Luzon State University';
$division = $ris->requestor_division ?? ($ris->division ?? '');
$office = $ris->requestor_office ?? '';
$total_amount = 0;
foreach ((array) $ris_items as $item) {
    $line_amount = (float) ($item->total_amount ?? 0);
    if ($line_amount <= 0) {
        $line_amount = ((float) ($item->unit_cost ?? 0)) * ((float) ($item->qty_issued ?? $item->qty_requested ?? 0));
    }
    $total_amount += $line_amount;
}
if ($total_amount <= 0) {
    $total_amount = (float) ($pr->abc_amount ?? 0);
}
function pr_ris_sig_name($sig)
{
    return trim((string) ($sig['name'] ?? ''));
}
function pr_ris_sig_designation($sig, $fallback = '')
{
    $value = trim((string) ($sig['designation'] ?? ''));
    return $value !== '' ? $value : $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RIS - <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  body { font-family: "Times New Roman", serif; font-size: 11px; color: #000; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  td, th { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
  .form-title-plain { text-align: center; font-size: 20px; font-weight: 700; margin: 8px 0 12px; text-transform: uppercase; }
  .header-table td { padding: 3px 5px; }
  .center { text-align: center; }
  .right { text-align: right; }
  .italic { font-style: italic; font-weight: 700; text-align: center; }
  .item-table td, .item-table th { font-size: 10.5px; }
  .desc-row { height: 350px; }
  .sig-table td { padding: 3px 4px; }
  .signature-line { border-bottom: 1px solid #000; height: 24px; margin-bottom: 4px; }
  .name-line { display: block; font-weight: 700; text-transform: uppercase; }
  .designation-line { display: block; font-size: 10px; }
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
    <div><strong>Requisition and Issue Slip</strong></div>
    <div style="display:flex; gap:8px; align-items:center;">
      <a href="<?php echo htmlspecialchars(admin_url('procurement_request/purchase_request/view/' . (int) $pr->id)); ?>">Back</a>
      <button class="btn-print" onclick="window.print()">Print</button>
    </div>
  </div>

  <div class="form-title-plain">Requisition and Issue Slip</div>

  <table class="header-table">
    <colgroup>
      <col style="width:90px;">
      <col style="width:265px;">
      <col style="width:110px;">
      <col style="width:120px;">
      <col style="width:90px;">
      <col style="width:140px;">
    </colgroup>
    <tr>
      <td colspan="4"><strong>Entity Name :</strong> <span style="font-weight:700; margin-left:8px;"><?= htmlspecialchars($entity_name) ?></span></td>
      <td class="right" style="font-weight:700;">Fund Cluster :</td>
      <td class="center" style="font-weight:700;"><?= htmlspecialchars($fund_cluster !== '' ? $fund_cluster : ' ') ?></td>
    </tr>
    <tr>
      <td>Division :</td>
      <td><?= htmlspecialchars($division) ?></td>
      <td colspan="2">Responsibility Center Code :</td>
      <td>RIS No. :</td>
      <td><?= htmlspecialchars($ris->ris_number ?? '') ?></td>
    </tr>
    <tr>
      <td>Office :</td>
      <td><?= htmlspecialchars($office) ?></td>
      <td colspan="4"></td>
    </tr>
  </table>

  <table class="item-table">
    <colgroup>
      <col style="width:55px;">
      <col style="width:42px;">
      <col style="width:auto;">
      <col style="width:42px;">
      <col style="width:38px;">
      <col style="width:38px;">
      <col style="width:75px;">
      <col style="width:80px;">
    </colgroup>
    <tr>
      <th colspan="4" class="italic">Requisition</th>
      <th colspan="4" class="italic">Issue</th>
    </tr>
    <tr>
      <th>Stock No.</th>
      <th>Unit</th>
      <th>Description</th>
      <th>Quantity</th>
      <th colspan="2">Stock Available?</th>
      <th>Unit Cost</th>
      <th>Amount/Remarks</th>
    </tr>
    <tr>
      <th colspan="4"></th>
      <th>Yes</th>
      <th>No</th>
      <th colspan="2"></th>
    </tr>
    <?php
    $printed = 0;
    foreach ((array) $ris_items as $item):
        $printed++;
        $line_amount = (float) ($item->total_amount ?? 0);
        if ($line_amount <= 0) {
            $line_amount = ((float) ($item->unit_cost ?? 0)) * ((float) ($item->qty_issued ?? $item->qty_requested ?? 0));
        }
    ?>
      <tr>
        <td><?= htmlspecialchars($item->stock_number ?? '') ?></td>
        <td class="center"><?= htmlspecialchars($item->uom ?? '') ?></td>
        <td class="desc-row">
          <?= nl2br(htmlspecialchars($item->general_name ?? '')) ?>
          <?php if (!empty($item->remarks)): ?>
            <div style="margin-top:6px;"><?= nl2br(htmlspecialchars($item->remarks)) ?></div>
          <?php endif; ?>
        </td>
        <td class="center"><?= rtrim(rtrim(number_format((float) ($item->qty_requested ?? 0), 2), '0'), '.') ?></td>
        <td class="center"><?= (float) ($item->qty_issued ?? 0) > 0 ? '/' : '' ?></td>
        <td class="center"><?= (float) ($item->qty_issued ?? 0) <= 0 ? '/' : '' ?></td>
        <td class="right"><?= number_format((float) ($item->unit_cost ?? 0), 2) ?></td>
        <td class="right"><?= number_format($line_amount, 2) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php for ($blank = $printed; $blank < 7; $blank++): ?>
      <tr>
        <td style="height:34px;"></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    <?php endfor; ?>
    <tr>
      <td colspan="3" class="center" style="font-weight:700;">
        <?= htmlspecialchars($po->company_name ?? $po->supplier_name ?? '') ?><br>
        <?= htmlspecialchars($po->po_number ?? '') ?>
      </td>
      <td colspan="4" class="right" style="font-weight:700;">Total</td>
      <td class="right" style="font-weight:700;"><?= number_format($total_amount, 2) ?></td>
    </tr>
    <tr>
      <td><strong>Purpose:</strong></td>
      <td colspan="7"><?= htmlspecialchars($ris->purpose ?? ($pr->purpose ?? '')) ?></td>
    </tr>
  </table>

  <table class="sig-table">
    <colgroup>
      <col style="width:80px;">
      <col style="width:205px;">
      <col style="width:205px;">
      <col style="width:205px;">
      <col style="width:205px;">
    </colgroup>
    <tr>
      <td></td>
      <td><strong>Requested by:</strong></td>
      <td><strong>Approved by:</strong></td>
      <td><strong>Issued by:</strong></td>
      <td><strong>Received by:</strong></td>
    </tr>
    <tr>
      <td>Signature :</td>
      <?php foreach ([$sig1, $sig2, $sig3, $sig4] as $sig): ?>
        <td class="center">
          <div class="signature-line">
            <?php if (!empty($sig['signature_url'])): ?><img src="<?= htmlspecialchars($sig['signature_url']) ?>" alt="Signature" style="max-height:22px; margin-top:1px;"><?php endif; ?>
          </div>
        </td>
      <?php endforeach; ?>
    </tr>
    <tr>
      <td>Printed Name :</td>
      <td class="center"><span class="name-line"><?= htmlspecialchars(pr_ris_sig_name($sig1)) ?></span></td>
      <td class="center"><span class="name-line"><?= htmlspecialchars(pr_ris_sig_name($sig2)) ?></span></td>
      <td class="center"><span class="name-line"><?= htmlspecialchars(pr_ris_sig_name($sig3)) ?></span></td>
      <td class="center"><span class="name-line"><?= htmlspecialchars(pr_ris_sig_name($sig4)) ?></span></td>
    </tr>
    <tr>
      <td>Designation :</td>
      <td class="center"><span class="designation-line"><?= htmlspecialchars(pr_ris_sig_designation($sig1, 'Requestor')) ?></span></td>
      <td class="center"><span class="designation-line"><?= htmlspecialchars(pr_ris_sig_designation($sig2, 'Director, Administrative Services')) ?></span></td>
      <td class="center"><span class="designation-line"><?= htmlspecialchars(pr_ris_sig_designation($sig3, 'Warehouse Custodian')) ?></span></td>
      <td class="center"><span class="designation-line"><?= htmlspecialchars(pr_ris_sig_designation($sig4, 'Receiving Personnel')) ?></span></td>
    </tr>
    <tr>
      <td>Date :</td>
      <td class="center"><?= htmlspecialchars(!empty($sig1['signed_at']) ? date('M j, Y', strtotime($sig1['signed_at'])) : '') ?><?php if (!empty($sig1['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig1['duki']->duki_code) ?></div><?php endif; ?></td>
      <td class="center"><?= htmlspecialchars(!empty($sig2['signed_at']) ? date('M j, Y', strtotime($sig2['signed_at'])) : '') ?><?php if (!empty($sig2['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig2['duki']->duki_code) ?></div><?php endif; ?></td>
      <td class="center"><?= htmlspecialchars(!empty($sig3['signed_at']) ? date('M j, Y', strtotime($sig3['signed_at'])) : '') ?><?php if (!empty($sig3['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig3['duki']->duki_code) ?></div><?php endif; ?></td>
      <td class="center"><?= htmlspecialchars(!empty($sig4['signed_at']) ? date('M j, Y', strtotime($sig4['signed_at'])) : '') ?><?php if (!empty($sig4['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig4['duki']->duki_code) ?></div><?php endif; ?></td>
    </tr>
  </table>

  <div class="footnote">For Property &amp; Supply Office use only</div>
</div>
<?= pr_printable_autoprint_script() ?>
</body>
</html>
