<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$sig1 = $signatories[0] ?? null;
$sig2 = $signatories[1] ?? null;
$payee = $ors->payee ?? $ors->supplier_name ?? ($po->company_name ?? $award->company_name ?? '');
$fund_source = trim((string) (($pr->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : '')));
$display_amount = 0;
foreach ((array) $ors_items as $item) {
    $row_amount = (float) ($item->amount ?? 0);
    if ($row_amount <= 0) {
        $row_amount = max((float) ($item->debit ?? 0), (float) ($item->credit ?? 0));
    }
    $display_amount += $row_amount;
}
if ($display_amount <= 0) {
    $display_amount = (float) ($pr->abc_amount ?? 0);
}
function pr_ors_sig_name($sig)
{
    return trim((string) ($sig['name'] ?? ''));
}
function pr_ors_sig_designation($sig, $fallback = '')
{
    $value = trim((string) ($sig['designation'] ?? ''));
    return $value !== '' ? $value : $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>ORS - <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  body { font-family: "Times New Roman", serif; font-size: 11px; color: #000; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  td, th { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
  .form-title-plain { text-align: center; font-size: 20px; font-weight: 700; margin: 8px 0 10px; text-transform: uppercase; }
  .center { text-align: center; }
  .right { text-align: right; }
  .bold { font-weight: 700; }
  .section-label { font-weight: 700; white-space: nowrap; }
  .particulars-box { min-height: 150px; line-height: 1.35; }
  .duki-code { font-size: 8px; color: #555; margin-top: 3px; }
  .name-line { display: block; font-weight: 700; text-transform: uppercase; margin-top: 8px; }
  .designation-line { display: block; font-size: 11px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <div class="print-bar no-print">
    <div><strong>Obligation Request and Status</strong></div>
    <div style="display:flex; gap:8px; align-items:center;">
      <a href="<?php echo htmlspecialchars(admin_url('procurement_request/purchase_request/view/' . (int) $pr->id)); ?>">Back</a>
      <button class="btn-print" onclick="window.print()">Print</button>
    </div>
  </div>

  <div class="form-title-plain">Obligation Request and Status</div>

  <table>
    <colgroup>
      <col style="width:120px;">
      <col style="width:220px;">
      <col style="width:90px;">
      <col style="width:120px;">
      <col style="width:90px;">
      <col style="width:140px;">
    </colgroup>
    <tr>
      <td class="section-label">ORS No.</td>
      <td><?= htmlspecialchars($ors->ors_number ?? '') ?></td>
      <td class="section-label">Date</td>
      <td><?= htmlspecialchars(!empty($ors->date) ? date('M j, Y', strtotime($ors->date)) : '') ?></td>
      <td class="section-label">Fund Source</td>
      <td><?= htmlspecialchars($fund_source) ?></td>
    </tr>
    <tr>
      <td class="section-label">Payee</td>
      <td><?= htmlspecialchars($payee) ?></td>
      <td class="section-label">TIN</td>
      <td><?= htmlspecialchars($ors->tin ?? '') ?></td>
      <td class="section-label">Allotment Class</td>
      <td><?= htmlspecialchars($ors->allotment_class ?? '') ?></td>
    </tr>
    <tr>
      <td class="section-label">Address</td>
      <td colspan="5"><?= htmlspecialchars($ors->address ?? '') ?></td>
    </tr>
    <tr>
      <td class="section-label">PR Number</td>
      <td><?= htmlspecialchars($pr->pr_number ?? '') ?></td>
      <td class="section-label">PR Date</td>
      <td><?= htmlspecialchars(!empty($pr->pr_date) ? date('M j, Y', strtotime($pr->pr_date)) : '') ?></td>
      <td class="section-label">Amount</td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:auto;">
      <col style="width:140px;">
      <col style="width:140px;">
    </colgroup>
    <tr>
      <th class="center">Particulars</th>
      <th class="center">Responsibility Code</th>
      <th class="center">Amount</th>
    </tr>
    <tr>
      <td class="particulars-box">
        <?= nl2br(htmlspecialchars($ors->particulars ?? ($pr->purpose ?? ''))) ?>
      </td>
      <td class="center"><?= htmlspecialchars($ors->responsibility_center_code ?? '') ?></td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
  </table>

  <table>
    <tr>
      <th class="center">Requesting Officer</th>
      <th class="center">Approving Officer</th>
    </tr>
    <tr>
      <td class="center" style="height:115px;">
        <?php if (!empty($sig1['signature_url'])): ?><img src="<?= htmlspecialchars($sig1['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
        <span class="name-line"><?= htmlspecialchars(pr_ors_sig_name($sig1)) ?></span>
        <span class="designation-line"><?= htmlspecialchars(pr_ors_sig_designation($sig1, 'Requesting Officer')) ?></span>
        <?php if (!empty($sig1['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig1['duki']->duki_code) ?></div><?php endif; ?>
      </td>
      <td class="center">
        <?php if (!empty($sig2['signature_url'])): ?><img src="<?= htmlspecialchars($sig2['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
        <span class="name-line"><?= htmlspecialchars(pr_ors_sig_name($sig2)) ?></span>
        <span class="designation-line"><?= htmlspecialchars(pr_ors_sig_designation($sig2, 'Approving Officer')) ?></span>
        <?php if (!empty($sig2['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig2['duki']->duki_code) ?></div><?php endif; ?>
      </td>
    </tr>
  </table>
</div>
<?= pr_printable_autoprint_script() ?>
</body>
</html>
