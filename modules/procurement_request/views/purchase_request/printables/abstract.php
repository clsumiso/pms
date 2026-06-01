<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$header = pr_printable_header_build('Abstract of Quotation', $pr, $ppmp ?? null, [
    'number_label' => 'Abstract Number',
    'number_value' => $abstract_record->abstract_number ?? ($snapshot['abstract']->abstract_number ?? 'Draft'),
    'date_value' => date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Abstract of Quotation — <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  <?= pr_printable_header_styles() ?>
  body { font-family: Arial, sans-serif; font-size: 10pt; }
  .print-wrap { width: 100%; max-width: 1000px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 3px 5px; font-size: 9pt; }
  .no-border td { border: none; }
  .sig-block { min-height: 80px; vertical-align: bottom; text-align: center; padding: 6px; }
  .duki-code { font-size: 7pt; color: #555; letter-spacing: 1px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <?= pr_render_printable_header($header) ?>

  <!-- META -->
  <table style="margin-bottom:8px;">
    <tr>
      <th>PR Number</th>
      <td><?= htmlspecialchars($pr->pr_number ?? '') ?></td>
      <th>Date</th>
      <td><?= htmlspecialchars(date('Y-m-d')) ?></td>
    </tr>
    <tr>
      <th>Project Title</th>
      <td colspan="3"><?= htmlspecialchars($pr->project_title ?? '') ?></td>
    </tr>
  </table>

  <!-- SUPPLIER COLUMNS TABLE -->
  <?php
  // $suppliers = array of supplier objects with name
  // $rfq_items = grouped by item, with per-supplier quoted prices
  ?>
  <table>
    <thead>
      <tr>
        <th rowspan="2">Item #</th>
        <th rowspan="2">Description</th>
        <th rowspan="2">UOM</th>
        <th rowspan="2">Qty</th>
        <?php if (!empty($suppliers)): ?>
          <?php foreach ($suppliers as $sup): ?>
            <th><?= htmlspecialchars($sup->company ?? '') ?><br>Unit Price</th>
          <?php endforeach; ?>
        <?php endif; ?>
        <th rowspan="2">Lowest Quoted</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($abstract_items)): ?>
        <?php foreach ($abstract_items as $i => $item): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($item->general_name ?? '') ?></td>
            <td><?= htmlspecialchars($item->uom ?? '') ?></td>
            <td><?= number_format($item->quantity ?? 0, 2) ?></td>
            <?php if (!empty($suppliers)): ?>
              <?php foreach ($suppliers as $sup): ?>
                <td><?= number_format($item->prices[$sup->id] ?? 0, 2) ?></td>
              <?php endforeach; ?>
            <?php endif; ?>
            <td><strong><?= number_format($item->lowest_price ?? 0, 2) ?></strong></td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td colspan="4" style="text-align:right;"><strong>Totals</strong></td>
          <?php if (!empty($suppliers)): ?>
            <?php foreach ($suppliers as $sup): ?>
              <td><?= number_format($sup->total_quoted ?? 0, 2) ?></td>
            <?php endforeach; ?>
          <?php endif; ?>
          <td><strong><?= number_format($abstract_lowest_total ?? 0, 2) ?></strong></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- RECOMMENDED AWARD -->
  <table style="margin-top:8px;">
    <tr>
      <th>Recommended Award</th>
      <td><?= htmlspecialchars($recommended_supplier ?? '') ?></td>
      <th>Total Amount</th>
      <td><?= number_format($recommended_amount ?? 0, 2) ?></td>
    </tr>
    <tr>
      <th>Basis</th>
      <td colspan="3"><?= htmlspecialchars($award_basis ?? 'Lowest Calculated Responsive Bid (LCRB)') ?></td>
    </tr>
  </table>

  <!-- SIGNATORY BLOCKS (5 for Procurement Division / 8 for BAC — per preset) -->
  <?php
  // $signatories = ordered array from tblpr_abstract_signatory_items (preset selected at Step 10)
  // Each entry: role_label, user full_name, designation, signature_file_path, duki, date
  ?>
  <table style="margin-top:20px;">
    <tr>
      <?php if (!empty($signatories)): ?>
        <?php foreach ($signatories as $sig): ?>
          <!-- SIGNATURE BLOCK: <?= htmlspecialchars($sig->role_label ?? '') ?> -->
          <td class="sig-block">
            <?php if (!empty($sig->signature_file_path)): ?>
              <img src="<?= site_url('purchase/pr/signature_img/' . $sig->user_id) ?>"
                   alt="Signature" style="max-height:50px;">
            <?php endif; ?>
            <br><strong><?= htmlspecialchars($sig->full_name ?? '') ?></strong><br>
            <?= htmlspecialchars($sig->designation ?? '') ?><br>
            Date: <?= htmlspecialchars($sig->signed_date ?? '') ?>
            <?php if (!empty($sig->duki)): ?>
              <div class="duki-code">DUKI: <?= chunk_split($sig->duki->duki_code, 8, '-') ?></div>
            <?php endif; ?>
          </td>
        <?php endforeach; ?>
      <?php endif; ?>
    </tr>
    <tr>
      <?php if (!empty($signatories)): ?>
        <?php foreach ($signatories as $sig): ?>
          <th style="text-align:center;"><?= htmlspecialchars($sig->role_label ?? '') ?></th>
        <?php endforeach; ?>
      <?php endif; ?>
    </tr>
  </table>

</div>
</body>
</html>
