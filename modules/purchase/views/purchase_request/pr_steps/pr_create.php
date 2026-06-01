<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-8 col-md-offset-2">

        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('create_purchase_request') ?></h4>
          </div>
          <div class="panel-body">

            <?php if (!empty($ppmp_error) && !$ppmp_error['valid']): ?>
              <!-- QUANTITY VALIDATION ERROR — breakdown table per UI Rule 7 -->
              <div class="alert alert-danger">
                <strong><?= _l('pr_qty_exceeds_ppmp') ?></strong><br>
                <?= _l('pr_qty_breakdown_intro') ?>
              </div>
              <table class="table table-condensed table-bordered">
                <thead>
                  <tr>
                    <th><?= _l('ppmp_total_qty') ?></th>
                    <th><?= _l('qty_consumed') ?></th>
                    <th><?= _l('qty_remaining') ?></th>
                    <th><?= _l('consuming_prs') ?></th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td><?= number_format($ppmp_error['ppmp_qty'], 2) ?></td>
                    <td><?= number_format($ppmp_error['consumed'], 2) ?></td>
                    <td class="text-danger"><strong><?= number_format($ppmp_error['remaining'], 2) ?></strong></td>
                    <td>
                      <?php if (!empty($ppmp_error['consuming_prs'])): ?>
                        <ul class="list-unstyled mbot0">
                          <?php foreach ($ppmp_error['consuming_prs'] as $cpr): ?>
                            <li>
                              <a href="<?= admin_url('purchase/pr/view/' . $cpr->id) ?>" target="_blank">
                                <?= $cpr->pr_number ? htmlspecialchars($cpr->pr_number) : 'Draft #' . $cpr->id ?>
                              </a>
                              — <?= _l('qty') ?>: <?= number_format($cpr->qty_requested ?? 0, 2) ?>
                            </li>
                          <?php endforeach; ?>
                        </ul>
                      <?php else: ?>
                        <em class="text-muted"><?= _l('none') ?></em>
                      <?php endif; ?>
                    </td>
                  </tr>
                </tbody>
              </table>
              <hr>
            <?php endif; ?>

            <?= form_open(admin_url('purchase/pr/create'), ['id' => 'pr-create-form']) ?>

              <div class="form-group">
                <label><?= _l('ppmp_line_item') ?> <span class="text-danger">*</span></label>
                <select name="ppmp_line_item_id" id="ppmp_line_item_id" class="form-control selectpicker" required
                        data-live-search="true">
                  <option value=""><?= _l('select_ppmp_line_item') ?></option>
                  <?php if (!empty($ppmp_items)): ?>
                    <?php foreach ($ppmp_items as $item): ?>
                      <option value="<?= $item->id ?>"
                              data-remaining="<?= $item->qty_remaining ?>"
                              data-uom="<?= htmlspecialchars($item->uom ?? '') ?>">
                        <?= htmlspecialchars($item->description ?? 'Item #' . $item->id) ?>
                        (<?= _l('remaining') ?>: <?= number_format($item->qty_remaining, 2) ?> <?= htmlspecialchars($item->uom ?? '') ?>)
                      </option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>

              <div id="qty-info" class="alert alert-info hidden">
                <?= _l('ppmp_remaining_qty') ?>: <strong id="remaining-qty-display">—</strong>
              </div>

              <div class="form-group">
                <label><?= _l('qty_requested') ?> <span class="text-danger">*</span></label>
                <input type="number" name="qty_requested" id="qty_requested" class="form-control"
                       step="0.01" min="0.01" required>
                <p class="help-block hidden text-danger" id="qty-exceed-warning">
                  <?= _l('pr_qty_exceeds_remaining') ?>
                </p>
              </div>

              <div class="form-group">
                <label><?= _l('total_abc') ?> (<?= _l('approved_budget_contract') ?>) <span class="text-danger">*</span></label>
                <input type="number" name="total_abc" class="form-control" step="0.01" min="0" required>
              </div>

              <div class="form-group">
                <label><?= _l('fund_source') ?> <span class="text-danger">*</span></label>
                <select name="fund_source" class="form-control" required>
                  <option value=""><?= _l('select_fund_source') ?></option>
                  <option value="internally_funded"><?= _l('internally_funded') ?></option>
                  <option value="externally_funded"><?= _l('externally_funded') ?></option>
                </select>
              </div>

              <div class="form-group">
                <label><?= _l('is_in_ppmp') ?></label>
                <div>
                  <label class="radio-inline">
                    <input type="radio" name="is_in_ppmp" value="1" checked> <?= _l('yes_in_ppmp') ?>
                  </label>
                  <label class="radio-inline">
                    <input type="radio" name="is_in_ppmp" value="0"> <?= _l('not_in_ppmp') ?>
                  </label>
                </div>
              </div>

              <button type="submit" class="btn btn-primary" id="pr-submit-btn">
                <i class="fa fa-paper-plane"></i> <?= _l('submit_purchase_request') ?>
              </button>
              <a href="<?= admin_url('purchase/pr') ?>" class="btn btn-default"><?= _l('cancel') ?></a>

            <?= form_close() ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
  // Live remaining qty display
  document.getElementById('ppmp_line_item_id').addEventListener('change', function () {
    var opt = this.options[this.selectedIndex];
    var remaining = parseFloat(opt.getAttribute('data-remaining') || 0);
    document.getElementById('remaining-qty-display').textContent = remaining.toFixed(2) + ' ' + (opt.getAttribute('data-uom') || '');
    document.getElementById('qty-info').classList.remove('hidden');
    document.getElementById('qty_requested').max = remaining;
  });

  // Warn if qty exceeds remaining
  document.getElementById('qty_requested').addEventListener('input', function () {
    var max = parseFloat(this.max || 0);
    var val = parseFloat(this.value || 0);
    var warn = document.getElementById('qty-exceed-warning');
    if (max > 0 && val > max) {
      warn.classList.remove('hidden');
    } else {
      warn.classList.add('hidden');
    }
  });

  // Prevent double-submission (UI Rule 6)
  document.getElementById('pr-create-form').addEventListener('submit', function () {
    var btn = document.getElementById('pr-submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <?= _l('submitting') ?>';
  });
</script>

<?php init_tail(); ?>
