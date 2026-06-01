<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-12">

        <div class="panel_s">
          <div class="panel-body">

            <div class="_buttons">
              <a href="<?= admin_url('purchase/pr/create') ?>" class="btn btn-primary pull-left">
                <i class="fa fa-plus"></i> <?= _l('create_purchase_request') ?>
              </a>
            </div>

            <hr class="hr-panel-heading">

            <table class="table dt-table" id="pr-workflow-list">
              <thead>
                <tr>
                  <th><?= _l('pr_number') ?></th>
                  <th><?= _l('requestor') ?></th>
                  <th><?= _l('total_abc') ?></th>
                  <th><?= _l('status') ?></th>
                  <th><?= _l('current_step') ?></th>
                  <th><?= _l('date_created') ?></th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($prs)): ?>
                  <?php foreach ($prs as $pr): ?>
                    <tr>
                      <td>
                        <?= $pr->pr_number
                            ? '<strong>' . htmlspecialchars($pr->pr_number) . '</strong>'
                            : '<em class="text-muted">Draft</em>' ?>
                      </td>
                      <td><?= htmlspecialchars($pr->requestor_name ?? $pr->requestor_user_id) ?></td>
                      <td><?= number_format($pr->total_abc, 2) ?></td>
                      <td>
                        <span class="label label-<?= $pr->status === 'completed' ? 'success' : ($pr->status === 'draft' ? 'default' : 'primary') ?>">
                          <?= htmlspecialchars($pr->status) ?>
                        </span>
                      </td>
                      <td><?= htmlspecialchars($pr->current_step_label ?? '—') ?></td>
                      <td><?= _d($pr->created_at) ?></td>
                      <td>
                        <a href="<?= admin_url('purchase/pr/view/' . $pr->id) ?>"
                           class="btn btn-default btn-xs">
                          <i class="fa fa-eye"></i> <?= _l('view') ?>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
