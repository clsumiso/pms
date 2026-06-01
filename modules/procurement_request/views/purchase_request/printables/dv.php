<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$sig1 = $signatories[0] ?? null;
$sig2 = $signatories[1] ?? null;
$sig3 = $signatories[2] ?? null;
$sig4 = $signatories[3] ?? null;
$payee = $dv->payee ?? $dv->supplier_name ?? ($po->company_name ?? $award->company_name ?? '');
$po_number = $dv->po_number ?? ($po->po_number ?? '');
$po_date = $dv->po_date ?? ($po->po_date ?? '');
$responsibility_center_code = $dv->responsibility_center_code ?? '';
$mfo_pap = $dv->mfo_pap ?? '';
$fund_cluster = (($pr->fund_source_code ?? '') !== '' ? (string) $pr->fund_source_code : trim((string) ($pr->fund_source_name ?? '')));
$display_amount = 0;
foreach ((array) $dv_items as $item) {
    $row_amount = (float) ($item->amount ?? 0);
    if ($row_amount <= 0) {
        $row_amount = max((float) ($item->debit ?? 0), (float) ($item->credit ?? 0));
    }
    $display_amount += $row_amount;
}
if ($display_amount <= 0) {
    $display_amount = (float) ($pr->abc_amount ?? 0);
}
function pr_dv_sig_name($sig)
{
    return trim((string) ($sig['name'] ?? ''));
}
function pr_dv_sig_designation($sig, $fallback = '')
{
    $value = trim((string) ($sig['designation'] ?? ''));
    return $value !== '' ? $value : $fallback;
}
function pr_dv_sig_date($sig)
{
    return !empty($sig['signed_at']) ? date('M j, Y', strtotime($sig['signed_at'])) : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>DV - <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  body { font-family: "Times New Roman", serif; font-size: 11px; color: #000; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; table-layout: fixed; }
  td, th { border: 1px solid #000; padding: 4px 5px; vertical-align: top; }
  .form-title-plain { text-align: center; font-size: 20px; font-weight: 700; margin: 8px 0 10px; text-transform: uppercase; }
  .small { font-size: 10px; }
  .center { text-align: center; }
  .right { text-align: right; }
  .bold { font-weight: 700; }
  .section-label { font-weight: 700; white-space: nowrap; }
  .particulars-box { min-height: 215px; line-height: 1.35; }
  .amount-box { min-height: 215px; }
  .entry-row td { height: 23px; }
  .check-box { display: inline-block; width: 15px; height: 15px; border: 1px solid #000; text-align: center; line-height: 13px; margin-right: 6px; font-size: 13px; vertical-align: middle; }
  .signature-space { height: 30px; }
  .name-line { display: block; font-weight: 700; text-transform: uppercase; font-size: 13px; margin-top: 8px; }
  .designation-line { display: block; font-size: 11px; }
  .duki-code { font-size: 8px; color: #555; margin-top: 3px; }
  .footer-line { border-bottom: 1px solid #000; height: 16px; }
  .appendix { text-align: right; font-style: italic; font-size: 10px; margin-bottom: 2px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <div class="print-bar no-print">
    <div><strong>Disbursement Voucher</strong></div>
    <div style="display:flex; gap:8px; align-items:center;">
      <a href="<?php echo htmlspecialchars(admin_url('procurement_request/purchase_request/view/' . (int) $pr->id)); ?>">Back</a>
      <button class="btn-print" onclick="window.print()">Print</button>
    </div>
  </div>

  <div class="appendix">Appendix 32</div>
  <div class="form-title-plain">Disbursement Voucher</div>

  <table>
    <colgroup>
      <col style="width:110px;">
      <col style="width:250px;">
      <col style="width:80px;">
      <col style="width:120px;">
      <col style="width:80px;">
      <col style="width:120px;">
    </colgroup>
    <tr>
      <td class="section-label">Payee</td>
      <td><?= htmlspecialchars($payee) ?></td>
      <td class="section-label">DV No.</td>
      <td><?= htmlspecialchars($dv->dv_number ?? '') ?></td>
      <td class="section-label">Date</td>
      <td><?= htmlspecialchars(!empty($dv->date) ? date('M j, Y', strtotime($dv->date)) : '') ?></td>
    </tr>
    <tr>
      <td class="section-label">Address</td>
      <td><?= htmlspecialchars($dv->address ?? '') ?></td>
      <td class="section-label">TIN</td>
      <td><?= htmlspecialchars($dv->tin ?? '') ?></td>
      <td class="section-label">Fund Cluster</td>
      <td><?= htmlspecialchars($fund_cluster) ?></td>
    </tr>
    <tr>
      <td class="section-label">PO No.</td>
      <td><?= htmlspecialchars($po_number) ?></td>
      <td class="section-label">PO Date</td>
      <td><?= htmlspecialchars(!empty($po_date) ? date('F j, Y', strtotime($po_date)) : '') ?></td>
      <td class="section-label">Mode</td>
      <td><?= htmlspecialchars($dv->mode_of_payment ?? '') ?></td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:auto;">
      <col style="width:120px;">
      <col style="width:120px;">
      <col style="width:120px;">
    </colgroup>
    <tr>
      <th class="center">Particulars</th>
      <th class="center">Responsibility Center Code</th>
      <th class="center">MFO/PAP</th>
      <th class="center">Amount</th>
    </tr>
    <tr>
      <td class="particulars-box">
        <?= nl2br(htmlspecialchars($dv->particulars ?? ('To: Payment of supplies with P.O.# ' . $po_number . ($po_date ? ' dated ' . date('F j, Y', strtotime($po_date)) : '')))) ?>
        <?php if (!empty($dv->supporting_document_refs)): ?>
          <div style="margin-top:10px;"><strong>Supporting Documents:</strong> <?= nl2br(htmlspecialchars($dv->supporting_document_refs)) ?></div>
        <?php endif; ?>
      </td>
      <td class="center amount-box"><?= htmlspecialchars($responsibility_center_code) ?></td>
      <td class="center amount-box"><?= htmlspecialchars($mfo_pap) ?></td>
      <td class="right amount-box bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
    <tr>
      <td colspan="3" class="right bold">TOTAL</td>
      <td class="right bold"><?= number_format($display_amount, 2) ?></td>
    </tr>
  </table>

  <table>
    <tr>
      <td style="width:34px;" class="section-label">A.</td>
      <td><strong>Certified:</strong> Expenses/Cash Advance necessary, lawful and incurred under my direct supervision.</td>
    </tr>
    <tr>
      <td colspan="2" class="center" style="padding:18px 8px 12px;">
        <?php if (!empty($sig1['signature_url'])): ?><img src="<?= htmlspecialchars($sig1['signature_url']) ?>" alt="Signature" style="max-height:42px;"><br><?php endif; ?>
        <span class="name-line"><?= htmlspecialchars(pr_dv_sig_name($sig1)) ?></span>
        <span class="designation-line"><?= htmlspecialchars(pr_dv_sig_designation($sig1, 'Certifying Officer')) ?></span>
        <?php if (!empty($sig1['duki']->duki_code)): ?><div class="duki-code">Document Key: <?= htmlspecialchars($sig1['duki']->duki_code) ?></div><?php endif; ?>
      </td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:34px;">
      <col style="width:auto;">
      <col style="width:120px;">
      <col style="width:120px;">
    </colgroup>
    <tr>
      <td class="section-label">B.</td>
      <td class="bold">Accounting Entry:</td>
      <td class="center bold">Debit</td>
      <td class="center bold">Credit</td>
    </tr>
    <tr>
      <td></td>
      <td class="center bold small">Account Title / UACS / Resp. Code</td>
      <td></td>
      <td></td>
    </tr>
    <?php
    $printed_rows = 0;
    foreach ((array) $dv_items as $item):
        $printed_rows++;
        $entry_label = trim(
            ($item->account_title ?? '')
            . (($item->uacs_code ?? '') !== '' ? ' | ' . $item->uacs_code : '')
            . (($item->responsibility_code ?? '') !== '' ? ' | ' . $item->responsibility_code : '')
        );
        if ($entry_label === '') {
            $entry_label = trim((string) ($item->account_code ?? ''));
        }
    ?>
      <tr class="entry-row">
        <td></td>
        <td><?= htmlspecialchars($entry_label) ?></td>
        <td class="right"><?= (float) ($item->debit ?? 0) > 0 ? number_format((float) $item->debit, 2) : '' ?></td>
        <td class="right"><?= (float) ($item->credit ?? 0) > 0 ? number_format((float) $item->credit, 2) : '' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php for ($blank = $printed_rows; $blank < 7; $blank++): ?>
      <tr class="entry-row">
        <td></td>
        <td></td>
        <td></td>
        <td></td>
      </tr>
    <?php endfor; ?>
  </table>

  <table>
    <colgroup>
      <col style="width:50%;">
      <col style="width:50%;">
    </colgroup>
    <tr>
      <td class="section-label">C. Certified:</td>
      <td class="section-label">D. Approved for Payment</td>
    </tr>
    <tr>
      <td style="height:130px;">
        <div style="margin-bottom:10px;"><span class="check-box"><?= !empty($dv->certified_cash_available) ? '&#10003;' : '' ?></span> Cash available</div>
        <div style="margin-bottom:10px;"><span class="check-box"><?= !empty($dv->certified_subject_to_authority) ? '&#10003;' : '' ?></span> Subject to Authority to Debit Account (when applicable)</div>
        <div><span class="check-box"><?= !empty($dv->certified_supporting_documents) ? '&#10003;' : '' ?></span> Supporting documents complete and amount claimed</div>
      </td>
      <td></td>
    </tr>
    <tr>
      <td>
        <div class="section-label small">Signature</div>
        <div class="signature-space center"><?php if (!empty($sig2['signature_url'])): ?><img src="<?= htmlspecialchars($sig2['signature_url']) ?>" alt="Signature" style="max-height:40px;"><?php endif; ?></div>
        <div class="section-label small">Printed Name</div>
        <div class="center"><span class="name-line"><?= htmlspecialchars(pr_dv_sig_name($sig2)) ?></span></div>
        <div class="section-label small">Position</div>
        <div class="center"><span class="designation-line"><?= htmlspecialchars(pr_dv_sig_designation($sig2, 'Chief Accountant')) ?></span></div>
        <div class="section-label small">Date</div>
        <div class="center"><?= htmlspecialchars(pr_dv_sig_date($sig2)) ?><?php if (!empty($sig2['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig2['duki']->duki_code) ?></div><?php endif; ?></div>
      </td>
      <td>
        <div class="section-label small">Signature</div>
        <div class="signature-space center"><?php if (!empty($sig3['signature_url'])): ?><img src="<?= htmlspecialchars($sig3['signature_url']) ?>" alt="Signature" style="max-height:40px;"><?php endif; ?></div>
        <div class="section-label small">Printed Name</div>
        <div class="center"><span class="name-line"><?= htmlspecialchars(pr_dv_sig_name($sig3)) ?></span></div>
        <div class="section-label small">Position</div>
        <div class="center"><span class="designation-line"><?= htmlspecialchars(pr_dv_sig_designation($sig3, 'Approving Official')) ?></span></div>
        <div class="section-label small">Date</div>
        <div class="center"><?= htmlspecialchars(pr_dv_sig_date($sig3)) ?><?php if (!empty($sig3['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig3['duki']->duki_code) ?></div><?php endif; ?></div>
      </td>
    </tr>
  </table>

  <table>
    <colgroup>
      <col style="width:34px;">
      <col style="width:250px;">
      <col style="width:110px;">
      <col style="width:230px;">
      <col style="width:110px;">
    </colgroup>
    <tr>
      <td class="section-label">E.</td>
      <td colspan="3" class="bold">Receipt of Payment</td>
      <td class="bold">JEV No.</td>
    </tr>
    <tr>
      <td></td>
      <td class="small">Check/ADA No.:</td>
      <td class="small">Date :</td>
      <td class="small">Bank Name &amp; Account Number:</td>
      <td><?= htmlspecialchars($dv->receipt_jev_no ?? '') ?></td>
    </tr>
    <tr>
      <td></td>
      <td><?= htmlspecialchars($dv->receipt_check_ada_no ?? '') ?></td>
      <td><?= htmlspecialchars(!empty($dv->receipt_date) ? date('M j, Y', strtotime($dv->receipt_date)) : '') ?></td>
      <td><?= htmlspecialchars($dv->receipt_bank_name_account_number ?? '') ?></td>
      <td></td>
    </tr>
    <tr>
      <td></td>
      <td class="small">Signature :</td>
      <td class="small">Date :</td>
      <td class="small">Printed Name:</td>
      <td class="small">Date</td>
    </tr>
    <tr>
      <td></td>
      <td style="height:48px;" class="center"><?php if (!empty($sig4['signature_url'])): ?><img src="<?= htmlspecialchars($sig4['signature_url']) ?>" alt="Signature" style="max-height:40px;"><?php endif; ?></td>
      <td><?= htmlspecialchars(!empty($dv->receipt_date) ? date('M j, Y', strtotime($dv->receipt_date)) : '') ?></td>
      <td class="center">
        <span class="name-line"><?= htmlspecialchars($dv->receipt_printed_name ?? pr_dv_sig_name($sig4)) ?></span>
        <?php if (!empty($sig4['duki']->duki_code)): ?><div class="duki-code">Key: <?= htmlspecialchars($sig4['duki']->duki_code) ?></div><?php endif; ?>
      </td>
      <td><?= htmlspecialchars(!empty($sig4['signed_at']) ? date('M j, Y', strtotime($sig4['signed_at'])) : '') ?></td>
    </tr>
    <tr>
      <td></td>
      <td colspan="4" class="small">Official Receipt No. &amp; Date / Other Documents: <?= htmlspecialchars($dv->receipt_official_receipt_reference ?? '') ?></td>
    </tr>
  </table>
</div>
<?= pr_printable_autoprint_script() ?>
</body>
</html>
