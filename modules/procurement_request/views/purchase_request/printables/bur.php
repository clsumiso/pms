<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$sig1 = $signatories[0] ?? null;
$sig2 = $signatories[1] ?? null;
$payee = $bur->payee ?? $bur->supplier_name ?? ($po->company_name ?? $award->company_name ?? '');
$office = $pr->department_name ?? ($bur->division ?? '');
$address = $bur->address ?? 'CLSU';
$fund_code = trim((string) ($pr->fund_source_code ?? $bur->fund_cluster ?? ''));
$bur_number = $bur->bur_number ?? '';
$bur_date = !empty($bur->date) ? date('F j, Y', strtotime($bur->date)) : '';
$display_amount = 0;
foreach ((array) $bur_items as $item) {
    $row_amount = (float) ($item->amount ?? 0);
    if ($row_amount <= 0) {
        $row_amount = max((float) ($item->debit ?? 0), (float) ($item->credit ?? 0));
    }
    $display_amount += $row_amount;
}
if ($display_amount <= 0) {
    $display_amount = (float) ($pr->abc_amount ?? 0);
}
$first_row = !empty($bur_items) ? $bur_items[0] : null;
function pr_bur_sample_sig_name($sig)
{
    return trim((string) ($sig['name'] ?? ''));
}
function pr_bur_sample_sig_designation($sig, $fallback = '')
{
    $value = trim((string) ($sig['designation'] ?? ''));
    return $value !== '' ? $value : $fallback;
}
function pr_bur_sample_sig_date($sig, $fallback = '')
{
    if (!empty($sig['signed_at'])) {
        return date('M j, Y', strtotime($sig['signed_at']));
    }
    return $fallback;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>BUR - <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 10px; color: #000; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  td, th { border: 1px solid #000; padding: 3px 4px; vertical-align: top; }
  .no-border { border: 0 !important; }
  .center { text-align: center; }
  .right { text-align: right; }
  .bold { font-weight: 700; }
  .tiny { font-size: 8px; }
  .small { font-size: 9px; }
  .title-box { font-weight: 700; font-size: 15px; text-transform: uppercase; text-align: center; margin-top: 10px; }
  .subtitle-box { font-size: 12px; text-transform: uppercase; text-align: center; margin-bottom: 6px; }
  .header-main td { padding: 4px 6px; }
  .details td { padding: 3px 6px; }
  .main-grid td, .main-grid th { font-size: 10px; }
  .main-grid-body td { height: 260px; }
  .cert-cell { height: 120px; }
  .signature-label { width: 72px; }
  .line-fill { border-bottom: 1px solid #000; height: 15px; display: inline-block; vertical-align: middle; }
  .name-text { font-weight: 700; text-transform: uppercase; font-size: 14px; }
  .status-grid td, .status-grid th { font-size: 9px; }
  .status-body td { height: 105px; }
  .footer-table td { border: 0; padding: 4px 2px; }
  .boxed { border: 1px solid #000; height: 32px; }
  .duki-code { font-size: 8px; color: #555; margin-top: 2px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <div class="print-bar no-print">
    <div><strong>Budget Utilization Request and Status</strong></div>
    <div style="display:flex; gap:8px; align-items:center;">
      <a href="<?php echo htmlspecialchars(admin_url('procurement_request/purchase_request/view/' . (int) $pr->id)); ?>">Back</a>
      <button class="btn-print" onclick="window.print()">Print</button>
    </div>
  </div>

  <div class="right tiny" style="margin-top:4px;">Annex G</div>

  <table class="header-main">
    <colgroup>
      <col style="width:60%;">
      <col style="width:40%;">
    </colgroup>
    <tr>
      <td style="height:78px;">
        <div class="title-box">Budget Utilization Request and Status</div>
        <div class="subtitle-box">Central Luzon State University</div>
      </td>
      <td style="padding:0;">
        <table style="width:100%; border-collapse:collapse;">
          <tr>
            <td class="no-border bold" style="width:70px;">No.</td>
            <td class="no-border">: <span class="bold"><?= htmlspecialchars($bur_number) ?></span></td>
          </tr>
          <tr>
            <td class="no-border bold">Date</td>
            <td class="no-border">: <span class="bold"><?= htmlspecialchars($bur_date) ?></span></td>
          </tr>
          <tr>
            <td class="no-border bold">Fund</td>
            <td class="no-border">: <span class="bold"><?= htmlspecialchars($fund_code) ?></span></td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="details">
    <colgroup>
      <col style="width:90px;">
      <col style="width:auto;">
    </colgroup>
    <tr>
      <td>Payee</td>
      <td class="bold"><?= htmlspecialchars($payee) ?></td>
    </tr>
    <tr>
      <td>Office</td>
      <td><?= htmlspecialchars($office) ?></td>
    </tr>
    <tr>
      <td>Address</td>
      <td><?= htmlspecialchars($address) ?></td>
    </tr>
  </table>

  <table class="main-grid">
    <colgroup>
      <col style="width:90px;">
      <col style="width:auto;">
      <col style="width:75px;">
      <col style="width:140px;">
      <col style="width:110px;">
    </colgroup>
    <tr>
      <th class="center tiny">Responsibility Center</th>
      <th class="center">Particulars</th>
      <th class="center">MFO/PAP</th>
      <th class="center tiny">UACS Code/ Expenditure</th>
      <th class="center">Amount</th>
    </tr>
    <tr class="main-grid-body">
      <td class="center bold"><?= htmlspecialchars($bur->responsibility_center_code ?? '') ?></td>
      <td>
        <?= nl2br(htmlspecialchars($bur->particulars ?? ($pr->purpose ?? ''))) ?>
        <div style="margin-top:140px;">
          <div><span class="bold">PO# :</span> <span class="line-fill" style="width:120px;"></span></div>
          <div style="margin-top:6px;"><span class="bold">PPMP #</span> <span class="line-fill" style="width:120px;"></span></div>
        </div>
      </td>
      <td class="center"><?= htmlspecialchars($bur->mfo_pap ?? ($first_row->mfo_pap ?? '')) ?></td>
      <td class="center">
        <?= htmlspecialchars($first_row->uacs_code ?? $first_row->account_code ?? '') ?>
      </td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
    <tr>
      <td colspan="4" class="right bold"></td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:50%;">
      <col style="width:50%;">
    </colgroup>
    <tr>
      <td class="cert-cell">
        <div class="bold">A. <span style="font-style:italic;">Certified:</span></div>
        <div class="small" style="margin-top:4px;">Charges to appropriation/allotment necessary, lawful and under my direct supervision; and supporting documents valid, proper and legal</div>
        <table style="margin-top:16px; width:100%; border-collapse:collapse;">
          <tr><td class="no-border signature-label">Signature</td><td class="no-border">: <span class="line-fill" style="width:220px;"></span></td></tr>
          <tr><td class="no-border signature-label">Printed Name</td><td class="no-border">: <span class="name-text"><?= htmlspecialchars(pr_bur_sample_sig_name($sig1)) ?></span></td></tr>
          <tr><td class="no-border signature-label">Position</td><td class="no-border">: <?= htmlspecialchars(pr_bur_sample_sig_designation($sig1, 'Head, Requesting Office/Authorized Representative')) ?></td></tr>
          <tr><td class="no-border signature-label">Date</td><td class="no-border">: <?= htmlspecialchars(pr_bur_sample_sig_date($sig1, $bur_date)) ?><?php if (!empty($sig1['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig1['duki']->duki_code) ?></div><?php endif; ?></td></tr>
        </table>
      </td>
      <td class="cert-cell">
        <div class="bold">B. <span style="font-style:italic;">Certified:</span></div>
        <div class="small" style="margin-top:4px;">Allotment available and obligated for the purpose/adjustment necessary as indicated above</div>
        <table style="margin-top:16px; width:100%; border-collapse:collapse;">
          <tr><td class="no-border signature-label">Signature</td><td class="no-border">: <span class="line-fill" style="width:220px;"></span></td></tr>
          <tr><td class="no-border signature-label">Printed Name</td><td class="no-border">: <span class="name-text"><?= htmlspecialchars(pr_bur_sample_sig_name($sig2)) ?></span></td></tr>
          <tr><td class="no-border signature-label">Position</td><td class="no-border">: <?= htmlspecialchars(pr_bur_sample_sig_designation($sig2, 'Head, Budget Unit/Authorized Representatives')) ?></td></tr>
          <tr><td class="no-border signature-label">Date</td><td class="no-border">: <?= htmlspecialchars(pr_bur_sample_sig_date($sig2, $bur_date)) ?><?php if (!empty($sig2['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig2['duki']->duki_code) ?></div><?php endif; ?></td></tr>
        </table>
      </td>
    </tr>
  </table>

  <table class="status-grid">
    <colgroup>
      <col style="width:24px;">
      <col style="width:65px;">
      <col style="width:auto;">
      <col style="width:92px;">
      <col style="width:70px;">
      <col style="width:115px;">
      <col style="width:60px;">
      <col style="width:60px;">
    </colgroup>
    <tr>
      <td class="bold">C.</td>
      <td colspan="7" class="center bold">STATUS OF OBLIGATION</td>
    </tr>
    <tr>
      <th colspan="4" class="center">Reference</th>
      <th class="center" rowspan="2">Obligation</th>
      <th class="center" rowspan="2">Payment</th>
      <th class="center" rowspan="2">Not Yet Due</th>
      <th class="center" rowspan="2">Due and Demandable</th>
    </tr>
    <tr>
      <th class="center">Date</th>
      <th colspan="2" class="center">Particulars</th>
      <th class="center tiny">ORS/JEV/RCI/RADAI No.</th>
    </tr>
    <tr class="status-body">
      <td class="center"><?= !empty($bur->date) ? date('d-M-y', strtotime($bur->date)) : '' ?></td>
      <td colspan="2"><?= nl2br(htmlspecialchars($bur->particulars ?? ($pr->purpose ?? ''))) ?></td>
      <td></td>
      <td class="center">-</td>
      <td class="right"><?= number_format($display_amount, 2) ?></td>
      <td class="center">-</td>
      <td class="center">-</td>
    </tr>
    <tr>
      <td colspan="3"></td>
      <td class="right bold">Total</td>
      <td class="center bold">-</td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
      <td class="center bold">-</td>
      <td class="center bold">-</td>
    </tr>
  </table>

  <table class="footer-table" style="margin-top:10px;">
    <tr>
      <td style="width:55%; text-align:center;">
        <div class="bold">OBR/BUR Date Created :</div>
        <div style="margin-top:4px;">Prepared by: <span class="line-fill" style="width:200px;"></span></div>
        <div style="margin-top:8px;">Date out for VP Signature: <span class="line-fill" style="width:200px;"></span></div>
      </td>
      <td style="width:45%; text-align:center;">
        <div class="bold">BUDGET CONTROL NO. :</div>
        <div class="boxed" style="margin-top:6px;"></div>
      </td>
    </tr>
  </table>
</div>
<?= pr_printable_autoprint_script() ?>
</body>
</html>
