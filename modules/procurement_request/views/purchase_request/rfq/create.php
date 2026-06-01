<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-8 col-md-offset-2">

        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title">
              <?= _l('create_rfq') ?> —
              <?= _l('pr') ?>: <strong><?= htmlspecialchars($pr->pr_number ?: 'Draft #' . $pr->id) ?></strong>
            </h4>
          </div>
          <div class="panel-body">

            <?= form_open(admin_url('purchase/pr/create_rfq/' . $pr->id), ['id' => 'rfq-create-form']) ?>

              <div class="form-group">
                <label><?= _l('rfq_type') ?> <span class="text-danger">*</span></label>
                <select name="rfq_type_id" class="form-control" required>
                  <option value=""><?= _l('select_rfq_type') ?></option>
                  <?php if (!empty($rfq_types)): ?>
                    <?php foreach ($rfq_types as $type): ?>
                      <option value="<?= $type->id ?>"><?= htmlspecialchars($type->name) ?></option>
                    <?php endforeach; ?>
                  <?php endif; ?>
                </select>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label><?= _l('published_date') ?></label>
                    <input type="date" name="published_date" class="form-control">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label><?= _l('closing_date') ?></label>
                    <input type="date" name="closing_date" class="form-control">
                  </div>
                </div>
              </div>

              <div class="form-group">
                <div class="checkbox">
                  <label>
                    <input type="checkbox" name="philgeps_posted" value="1">
                    <?= _l('philgeps_posted') ?>
                  </label>
                </div>
              </div>

              <button type="submit" class="btn btn-primary" id="rfq-submit-btn">
                <i class="fa fa-save"></i> <?= _l('create_rfq') ?>
              </button>
              <a href="<?= admin_url('purchase/pr/view/' . $pr->id) ?>" class="btn btn-default">
                <?= _l('cancel') ?>
              </a>

            <?= form_close() ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>

<script>
  // Prevent double-submission (UI Rule 6)
  document.getElementById('rfq-create-form').addEventListener('submit', function () {
    var btn = document.getElementById('rfq-submit-btn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <?= _l('saving') ?>';
  });
</script>

<?php init_tail(); ?>
