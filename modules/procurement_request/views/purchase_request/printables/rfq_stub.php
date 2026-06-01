<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/**
 * RFQ Print Stub
 * One file per RFQ type: rfq_{rfq_type_id}.php
 * This stub is the base — copy and rename for each type configured in tblpr_rfq_types.
 * Layout per Section 14 of the specification.
 */
require __DIR__ . '/_print_header_shared.php';
$header = pr_printable_header_build('Request for Quotation', $pr, $ppmp ?? null, [
    'number_label' => 'RFQ Number',
    'number_value' => $rfq->rfq_number ?? '',
    'date_value' => !empty($rfq->created_at) ? date('D, d F Y', strtotime($rfq->created_at)) : date('D, d F Y'),
    'general_description' => $pr->project_title ?? $pr->general_description ?? $pr->purpose ?? '',
    'purpose' => $pr->purpose ?? '',
    'meta_rows' => [
        ['label' => 'Fund Cluster', 'value' => ($pr->fund_source_name ?? '') . (!empty($pr->fund_source_code) ? ' (' . $pr->fund_source_code . ')' : '')],
        ['label' => 'RFQ Type', 'value' => $rfq_type->rfq_type_name ?? ($procurement_mode->name ?? 'RFQ')],
        ['label' => 'RCC', 'value' => $ppmp->rcc ?? $pr->rcc ?? ''],
    ],
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>RFQ <?= htmlspecialchars($rfq->rfq_number ?? '') ?></title>
<style>
  body { font-family: Arial, sans-serif; font-size: 10pt; }
  <?= pr_printable_header_styles() ?>
  .print-wrap { width: 100%; max-width: 900px; margin: 0 auto; }
  table { width: 100%; border-collapse: collapse; }
  th, td { border: 1px solid #000; padding: 3px 5px; }
  .no-border td { border: none; }
  .rfq-number { color: red; font-weight: bold; font-size: 13pt; }
  .sig-block { min-height: 70px; vertical-align: bottom; text-align: center; padding: 6px; }
  @media print {
    body { margin: 0; }
    .no-print { display: none !important; }
  }
</style>
</head>
<body>
<div class="print-wrap">
  <?= pr_render_printable_header($header) ?>

  <!-- SECTION 1 — Eligibility and Requirements -->
  <table style="margin-bottom:8px;">
    <thead>
      <tr><th colspan="2">Section 1 — Eligibility and Requirements</th></tr>
    </thead>
    <tbody>
      <?php if (!empty($rfq_requirements)): ?>
        <?php foreach ($rfq_requirements as $i => $req): ?>
          <tr>
            <td style="width:30px;"><?= $i + 1 ?>.</td>
            <td><?= htmlspecialchars($req->requirement ?? '') ?></td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- SECTION 2 — PR / Project Info -->
  <table style="margin-bottom:8px;">
    <thead>
      <tr><th colspan="4">Section 2 — Project Information</th></tr>
    </thead>
    <tbody>
      <tr>
        <th>Date Created</th>
        <td><?= htmlspecialchars($rfq->created_at ?? '') ?></td>
        <th>PR Number</th>
        <td><?= htmlspecialchars($pr->pr_number ?? '') ?></td>
      </tr>
      <tr>
        <th>Project Title</th>
        <td colspan="3"><?= htmlspecialchars($pr->project_title ?? '') ?></td>
      </tr>
      <tr>
        <th>Total ABC</th>
        <td><?= number_format($pr->total_abc ?? 0, 2) ?></td>
        <th>Mode of Procurement</th>
        <td><?= htmlspecialchars($procurement_mode->name ?? ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? '')) ?></td>
      </tr>
      <tr>
        <th>End User (Requestor)</th>
        <td><?= htmlspecialchars($requestor->full_name ?? '') ?></td>
        <th>Published Date</th>
        <td><?= htmlspecialchars($rfq->published_date ?? '') ?></td>
      </tr>
      <tr>
        <th>Closing Date</th>
        <td colspan="3"><?= htmlspecialchars($rfq->closing_date ?? '') ?></td>
      </tr>
    </tbody>
  </table>

  <!-- SECTION 3 — Items Table -->
  <table style="margin-bottom:8px;">
    <thead>
      <tr><th colspan="9">Section 3 — Items</th></tr>
      <tr>
        <th>#</th>
        <th>Qty</th>
        <th>UOM</th>
        <th>General Name</th>
        <th>Required Specification</th>
        <th>Unit Cost</th>
        <th>Bidder Brand / Model / Spec</th>
        <th>Quoted Unit Price</th>
        <th>Total Quoted Price</th>
      </tr>
    </thead>
    <tbody>
      <?php if (!empty($rfq_items)): ?>
        <?php foreach ($rfq_items as $i => $item): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td><?= number_format($item->quantity ?? 0, 2) ?></td>
            <td><?= htmlspecialchars($item->uom ?? '') ?></td>
            <td><?= htmlspecialchars($item->general_name ?? '') ?></td>
            <td><?= htmlspecialchars($item->required_specification ?? '') ?></td>
            <td><?= number_format($item->unit_cost ?? 0, 2) ?></td>
            <td><?= htmlspecialchars($item->bidder_brand_model ?? '') ?></td>
            <td><?= number_format($item->quoted_unit_price ?? 0, 2) ?></td>
            <td><?= number_format($item->total_quoted_price ?? 0, 2) ?></td>
          </tr>
        <?php endforeach; ?>
        <tr>
          <td colspan="8" style="text-align:right;"><strong>Total Quoted Amount</strong></td>
          <td><strong><?= number_format($rfq_total_quoted ?? 0, 2) ?></strong></td>
        </tr>
      <?php endif; ?>
    </tbody>
  </table>

  <!-- SECTION 4 & 5 — Bidder Info & Checkboxes -->
  <table>
    <tr>
      <!-- SECTION 4 — Bidder fills out -->
      <td style="width:50%; vertical-align:top;">
        <strong>Section 4 — Bidder Information</strong><br><br>
        Company Name: _______________________________<br><br>
        Address: ____________________________________<br><br>
        Tax Identification No.: _____________________<br><br>
        Contact No.: _______________________________<br><br>
        Email Address: _____________________________<br><br>
        Delivery Period: ___________________________<br><br>
        <br>
        Signature of Bidder's Authorized Representative: _______________<br>
        Date: _______________
      </td>

      <!-- SECTION 5 — Checkboxes & Buyer Signature -->
      <td style="width:50%; vertical-align:top;">
        <strong>Section 5 — Award Basis</strong><br><br>
        &square; LCRB &nbsp; &square; HRRB &nbsp; &square; MEARB<br>
        &square; MARB &nbsp; &square; Per Item &nbsp; &square; Per Lot<br>
        &square; Total Quoted Amount<br><br>

        <strong>Signature of Authorized Personnel</strong><br><br>
        <!-- SIGNATURE BLOCK: ROLE_PROCUREMENT_BUYER (Buyer) -->
        <table class="no-border">
          <tr>
            <td class="sig-block" style="border-top:1px solid #000; min-width:180px;">
              <?php if (!empty($sig_buyer->signature_file_path)): ?>
                <img src="<?= site_url('purchase/pr/signature_img/' . $sig_buyer->user_id) ?>"
                     alt="Signature" style="max-height:40px;">
              <?php endif; ?>
              <br><?= htmlspecialchars($sig_buyer_user->full_name ?? '') ?><br>
              Buyer — Date: <?= htmlspecialchars($sig_buyer_date ?? '') ?>
            </td>
            <!-- SIGNATURE BLOCK: ROLE_CHIEF_PROCUREMENT (Chief, Procurement Division) -->
            <td class="sig-block" style="border-top:1px solid #000; min-width:180px;">
              <?php if (!empty($sig_chief->signature_file_path)): ?>
                <img src="<?= site_url('purchase/pr/signature_img/' . $sig_chief->user_id) ?>"
                     alt="Signature" style="max-height:40px;">
              <?php endif; ?>
              <br><?= htmlspecialchars($sig_chief_user->full_name ?? '') ?><br>
              Chief, Procurement — Date: <?= htmlspecialchars($sig_chief_date ?? '') ?>
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>

</div>
</body>
</html>
