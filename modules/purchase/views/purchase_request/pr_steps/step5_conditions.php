<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
/**
 * Step 5 — Card-based condition selector (UI Rule 5)
 *
 * Displayed inline inside pr_view.php when current step is STEP_05_SYSTEM_EVALUATE.
 * Shows each active workflow condition as a card with human-readable criteria.
 * Non-technical users can see exactly which routing path applies to this PR.
 *
 * Variables expected (passed from pr_view context):
 *   $pr            — PR object (total_abc, fund_source, is_in_ppmp, mode_of_procurement_id)
 *   $current_step  — step object
 */
$CI = &get_instance();
$CI->load->model('purchase/Purchase_request_model', 'pr_model_step5');

// Load all active conditions for this PR's mode of procurement
$conditions = $CI->db->where('is_active', 1)
    ->where('mode_of_procurement_id', $pr->mode_of_procurement_id)
    ->order_by('sort_order', 'ASC')
    ->get(db_prefix() . 'pr_workflow_conditions')
    ->result();

// Evaluate which condition matches
function _step5_matches($cond, $pr) {
    if ($cond->abc_min !== null && (float)$pr->total_abc < (float)$cond->abc_min) return false;
    if ($cond->abc_max !== null && (float)$pr->total_abc > (float)$cond->abc_max) return false;
    if ($cond->fund_source !== null && $cond->fund_source !== $pr->fund_source) return false;
    if ($cond->is_in_ppmp !== null && (int)$cond->is_in_ppmp !== (int)$pr->is_in_ppmp) return false;
    return true;
}

$matched_condition = null;
foreach ($conditions as $cond) {
    if (_step5_matches($cond, $pr)) {
        $matched_condition = $cond;
        break;
    }
}
?>

<div class="step5-condition-selector">

  <!-- PR SUMMARY BAR -->
  <div class="alert alert-info" style="padding:10px 14px; border-radius:4px; margin-bottom:14px;">
    <strong><?= _l('step5_abc_label') ?>:</strong>
    <?= number_format($pr->total_abc, 2) ?>
    &nbsp;|&nbsp;
    <strong><?= _l('step5_fund_label') ?>:</strong>
    <?= htmlspecialchars($pr->fund_source ?? '—') ?>
    &nbsp;|&nbsp;
    <strong><?= _l('step5_in_ppmp_label') ?>:</strong>
    <?= $pr->is_in_ppmp ? _l('yes') : _l('no') ?>
  </div>

  <?php if (empty($conditions)): ?>
    <div class="alert alert-warning">
      <i class="fa fa-exclamation-circle"></i>
      No routing conditions configured for this Mode of Procurement.
      Contact the BAC SEC ADMIN to configure workflow conditions.
    </div>
  <?php else: ?>

    <!-- CONDITION CARDS -->
    <div class="row">
      <?php foreach ($conditions as $cond): ?>
        <?php
          $is_match   = _step5_matches($cond, $pr);
          $card_style = $is_match
              ? 'border:2px solid #5cb85c; background:#f0fff0;'
              : 'border:1px solid #ddd; background:#fafafa; opacity:0.7;';
          $extra      = $cond->extra_rules ? json_decode($cond->extra_rules, true) : [];
        ?>
        <div class="col-md-6" style="margin-bottom:12px;">
          <div class="panel" style="<?= $card_style ?> border-radius:6px; margin-bottom:0;">
            <div class="panel-body" style="padding:12px 14px;">

              <?php if ($is_match): ?>
                <div style="float:right;">
                  <span class="label label-success" style="font-size:11pt; padding:4px 10px;">
                    <i class="fa fa-check"></i> <?= _l('step5_match_found') ?>
                  </span>
                </div>
              <?php endif; ?>

              <h5 style="margin:0 0 8px; font-weight:bold;">
                <?= htmlspecialchars($cond->label) ?>
              </h5>

              <!-- CRITERIA -->
              <table style="width:100%; font-size:11px;">
                <tr>
                  <td style="width:130px; color:#888;">ABC Range:</td>
                  <td>
                    <?php
                      if ($cond->abc_min === null && $cond->abc_max === null) {
                          echo 'Any amount';
                      } elseif ($cond->abc_min === null) {
                          echo 'Up to ' . number_format($cond->abc_max, 2);
                      } elseif ($cond->abc_max === null) {
                          echo number_format($cond->abc_min, 2) . ' and above';
                      } else {
                          echo number_format($cond->abc_min, 2) . ' – ' . number_format($cond->abc_max, 2);
                      }
                    ?>
                  </td>
                </tr>
                <?php if ($cond->fund_source): ?>
                  <tr>
                    <td style="color:#888;">Fund Source:</td>
                    <td><?= htmlspecialchars(str_replace('_', ' ', ucwords($cond->fund_source, '_'))) ?></td>
                  </tr>
                <?php endif; ?>
                <?php if ($cond->is_in_ppmp !== null): ?>
                  <tr>
                    <td style="color:#888;">In PPMP:</td>
                    <td><?= $cond->is_in_ppmp ? 'Yes' : 'No' ?></td>
                  </tr>
                <?php endif; ?>
                <?php if (!empty($extra)): ?>
                  <?php if (!empty($extra['rfq_required']) || !empty($extra['rfq_optional'])): ?>
                    <tr>
                      <td style="color:#888;">RFQ:</td>
                      <td>
                        <?php
                          if (!empty($extra['rfq_required']) && $extra['rfq_required']) {
                              echo 'Required';
                          } elseif (!empty($extra['rfq_optional']) && $extra['rfq_optional']) {
                              echo 'Optional';
                          } else {
                              echo 'Not required';
                          }
                          if (!empty($extra['min_rfq_served'])) {
                              echo ' (min ' . $extra['min_rfq_served'] . ' served)';
                          }
                        ?>
                      </td>
                    </tr>
                  <?php endif; ?>
                  <?php if (isset($extra['philgeps_required']) && $extra['philgeps_required']): ?>
                    <tr>
                      <td style="color:#888;">PhilGEPS:</td>
                      <td><span class="label label-warning">Required</span></td>
                    </tr>
                  <?php endif; ?>
                  <?php if (!empty($extra['po_required'])): ?>
                    <tr>
                      <td style="color:#888;">PO:</td>
                      <td><?= $extra['po_required'] ? 'Required' : 'Not required' ?></td>
                    </tr>
                  <?php endif; ?>
                <?php endif; ?>
                <tr>
                  <td style="color:#888;"><?= _l('step5_routes_to') ?>:</td>
                  <td>
                    <code style="font-size:10px;"><?= htmlspecialchars($cond->next_step_code) ?></code>
                  </td>
                </tr>
              </table>

            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>

    <!-- APPLY ROUTE FORM -->
    <?php if ($matched_condition): ?>
      <div class="alert alert-success" style="margin-top:8px;">
        <i class="fa fa-check-circle"></i>
        <strong><?= _l('step5_match_found') ?>:</strong>
        <?= htmlspecialchars($matched_condition->label) ?>
        &rarr; <code><?= htmlspecialchars($matched_condition->next_step_code) ?></code>
      </div>
      <form action="<?= admin_url('purchase/pr/advance/' . $pr->id) ?>" method="POST" id="step5-advance-form">
        <input type="hidden" name="<?= $CI->security->get_csrf_token_name() ?>"
               value="<?= $CI->security->get_csrf_hash() ?>">
        <input type="hidden" name="notes"
               value="Conditions evaluated. Route: <?= htmlspecialchars($matched_condition->condition_code) ?>">
        <button type="submit" class="btn btn-success btn-lg"
                onclick="disableBtn(this, '<?= _l('submitting') ?>')">
          <i class="fa fa-arrow-right"></i>
          <?= _l('step5_apply_route') ?>:
          <strong><?= htmlspecialchars($matched_condition->label) ?></strong>
        </button>
      </form>
    <?php else: ?>
      <div class="alert alert-danger" style="margin-top:8px;">
        <i class="fa fa-times-circle"></i>
        <strong><?= _l('step5_no_match') ?></strong>
      </div>
    <?php endif; ?>

  <?php endif; ?>

  <?php if ($current_step->allow_return): ?>
    <hr>
    <button type="button" class="btn btn-default"
            data-toggle="modal" data-target="#returnStepModal">
      <i class="fa fa-arrow-left"></i> <?= _l('return_to_previous_step') ?>
    </button>
  <?php endif; ?>

</div>
