<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php require __DIR__ . '/_print_header_shared.php'; ?>
<?php
$header = pr_printable_header_build('Purchase Order', $pr, $ppmp ?? null, [
    'number_label' => 'PO Number',
    'number_value' => $po->po_number ?? '',
    'date_value' => $po->date ?? date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>PO — <?= htmlspecialchars($pr->pr_number ?? '') ?></title>
<style>
  <?= pr_printable_header_styles() ?>
  body { font-family: Arial, sans-serif; font-size: 11pt; }
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 4px 6px; }
  .no-border td { border: none; }
  .sig-block { min-height: 80px; vertical-align: bottom; text-align: center; padding: 8px; }
  .duki-code { font-size: 8pt; color: #555; letter-spacing: 1px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <?= pr_render_printable_header($header) ?>

  <!-- PO HEADER INFO -->
  <table>
    <tr>
      <th>PO Number</th>
      <td><?= htmlspecialchars($po->po_number ?? '') ?></td>
      <th>Date</th>
      <td><?= htmlspecialchars($po->date ?? '') ?></td>
    </tr>
    <tr>
      <th>PR Number</th>
      <td colspan="3"><?= htmlspecialchars($pr->pr_number ?? '') ?></td>
    </tr>
    <tr>
      <th>Supplier / Vendor Name</th>
      <td><?= htmlspecialchars($supplier->company ?? '') ?></td>
      <th>TIN</th>
      <td><?= htmlspecialchars($supplier->vat_number ?? '') ?></td>
    </tr>
    <tr>
      <th>Address</th>
      <td colspan="3"><?= htmlspecialchars($supplier->address ?? '') ?></td>
    </tr>
    <tr>
      <th>Contact</th>
      <td colspan="3"><?= htmlspecialchars($supplier->phone ?? '') ?></td>
    </tr>
  </table>

  <!-- ITEMS TABLE -->
  <table style="margin-top:10px;">
    <thead>
      <tr>
        <th>#</th>
        <th>Description</th>
        <th>UOM</th>
        <th>Qty</th>
        <th>Unit Price</th>
        <th>Total</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($po_items)): ?>
        <?php foreach ($po_items as $i => $item): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= htmlspecialchars($item->general_name ?? '') ?></td>
            <td><?= htmlspecialchars($item->uom ?? '') ?></td>
            <td><?= number_format($item->quantity ?? 0, 2) ?></td>
            <td><?= number_format($item->unit_cost ?? 0, 2) ?></td>
            <td><?= number_format(($item->quantity ?? 0) * ($item->unit_cost ?? 0), 2) ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
      <tr>
        <td colspan="5" style="text-align:right;"><strong>Grand Total ABC</strong></td>
        <td><strong><?= number_format($pr->total_abc ?? 0, 2) ?></strong></td>
      </tr>
    </tbody>
  </table>

  <!-- TERMS -->
  <table style="margin-top:10px;">
    <tr>
      <th>Delivery Terms</th>
      <td><?= htmlspecialchars($po->delivery_terms ?? '') ?></td>
      <th>Payment Terms</th>
      <td><?= htmlspecialchars($po->payment_terms ?? '') ?></td>
    </tr>
  </table>

  <!-- SIGNATORY BLOCKS (3 signatories — 3rd is conditional per ABC) -->
  <table style="margin-top:20px;">
    <tr>
      <!-- SIGNATURE BLOCK: ROLE_PROCUREMENT_BUYER (Procurement Office) -->
      <td class="sig-block">
        <?php if (!empty($sig1->signature_file_path)): ?>
          <img src="<?= site_url('purchase/pr/signature_img/' . $sig1->user_id) ?>"
               alt="Signature" style="max-height:50px;">
        <?php endif; ?>
        <br><strong><?= htmlspecialchars($sig1_user->full_name ?? '') ?></strong><br>
        <?= htmlspecialchars($sig1_user->designation ?? '') ?><br>
        Date: <?= htmlspecialchars($sig1_date ?? '') ?>
        <?php if (!empty($duki1)): ?>
          <div class="duki-code">DUKI: <?= chunk_split($duki1->duki_code, 8, '-') ?></div>
        <?php endif; ?>
      </td>

      <!-- SIGNATURE BLOCK: ROLE_APPROVING_OFFICER (Approving Officer) -->
      <td class="sig-block">
        <?php if (!empty($sig2->signature_file_path)): ?>
          <img src="<?= site_url('purchase/pr/signature_img/' . $sig2->user_id) ?>"
               alt="Signature" style="max-height:50px;">
        <?php endif; ?>
        <br><strong><?= htmlspecialchars($sig2_user->full_name ?? '') ?></strong><br>
        <?= htmlspecialchars($sig2_user->designation ?? '') ?><br>
        Date: <?= htmlspecialchars($sig2_date ?? '') ?>
        <?php if (!empty($duki2)): ?>
          <div class="duki-code">DUKI: <?= chunk_split($duki2->duki_code, 8, '-') ?></div>
        <?php endif; ?>
      </td>

      <!-- SIGNATURE BLOCK: ROLE_ACCOUNTING_OFFICE or ROLE_FMS_OFFICE (conditional on ABC — see Section 10) -->
      <td class="sig-block">
        <?php if (!empty($sig3->signature_file_path)): ?>
          <img src="<?= site_url('purchase/pr/signature_img/' . $sig3->user_id) ?>"
               alt="Signature" style="max-height:50px;">
        <?php endif; ?>
        <br><strong><?= htmlspecialchars($sig3_user->full_name ?? '') ?></strong><br>
        <?= htmlspecialchars($sig3_user->designation ?? '') ?><br>
        Date: <?= htmlspecialchars($sig3_date ?? '') ?>
        <?php if (!empty($duki3)): ?>
          <div class="duki-code">DUKI: <?= chunk_split($duki3->duki_code, 8, '-') ?></div>
        <?php endif; ?>
      </td>
    </tr>
    <tr>
      <th style="text-align:center;">Procurement Office</th>
      <th style="text-align:center;">Approving Officer</th>
      <th style="text-align:center;"><?= ($pr->total_abc ?? 0) >= 50000 ? 'FMS Office' : 'Accounting Office' ?></th>
    </tr>
  </table>

</div>
</body>
</html>
