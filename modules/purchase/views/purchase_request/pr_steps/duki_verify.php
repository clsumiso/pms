<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-6 col-md-offset-3">

        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('duki_verification') ?></h4>
          </div>
          <div class="panel-body">

            <?php if (!empty($duki)): ?>
              <div class="alert alert-success">
                <i class="fa fa-check-circle"></i>
                <strong><?= _l('duki_valid') ?></strong>
              </div>
              <dl class="dl-horizontal">
                <dt><?= _l('document_type') ?></dt>
                <dd><?= htmlspecialchars(strtoupper($duki->document_type)) ?></dd>
                <dt><?= _l('pr_id') ?></dt>
                <dd>#<?= $duki->pr_id ?></dd>
                <dt><?= _l('signed_by') ?></dt>
                <dd><?= htmlspecialchars($duki->signatory_user_id) ?></dd>
                <dt><?= _l('date_signed') ?></dt>
                <dd><?= _dt($duki->generated_at) ?></dd>
                <dt><?= _l('status') ?></dt>
                <dd>
                  <span class="label label-<?= $duki->is_verified ? 'success' : 'danger' ?>">
                    <?= $duki->is_verified ? _l('verified') : _l('revoked') ?>
                  </span>
                </dd>
              </dl>
            <?php else: ?>
              <div class="alert alert-danger">
                <i class="fa fa-times-circle"></i>
                <strong><?= _l('duki_not_found') ?></strong>
              </div>
              <p><?= _l('duki_not_found_desc') ?></p>
            <?php endif; ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
