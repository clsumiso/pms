<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-10 col-md-offset-1">

        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title">
              <?= _l('rfq') ?>: <strong><?= htmlspecialchars($rfq->rfq_number) ?></strong>
              <a href="<?= admin_url('purchase/pr/view/' . $pr->id) ?>" class="btn btn-default btn-xs pull-right">
                <i class="fa fa-arrow-left"></i> <?= _l('back_to_pr') ?>
              </a>
            </h4>
          </div>
          <div class="panel-body">

            <!-- RFQ META -->
            <div class="row">
              <div class="col-md-6">
                <dl class="dl-horizontal">
                  <dt><?= _l('pr_number') ?></dt>
                  <dd>
                    <a href="<?= admin_url('purchase/pr/view/' . $pr->id) ?>">
                      <?= htmlspecialchars($pr->pr_number ?: 'Draft #' . $pr->id) ?>
                    </a>
                  </dd>
                  <dt><?= _l('rfq_number') ?></dt>
                  <dd><?= htmlspecialchars($rfq->rfq_number) ?></dd>
                  <dt><?= _l('published_date') ?></dt>
                  <dd><?= $rfq->published_date ? _d($rfq->published_date) : '—' ?></dd>
                  <dt><?= _l('closing_date') ?></dt>
                  <dd><?= $rfq->closing_date ? _d($rfq->closing_date) : '—' ?></dd>
                  <dt><?= _l('philgeps_posted') ?></dt>
                  <dd>
                    <span class="label label-<?= $rfq->philgeps_posted ? 'success' : 'default' ?>">
                      <?= $rfq->philgeps_posted ? _l('yes') : _l('no') ?>
                    </span>
                  </dd>
                </dl>
              </div>
              <div class="col-md-6 text-right">
                <a href="<?= admin_url('purchase/pr/print_doc/' . $pr->id . '/rfq') ?>"
                   class="btn btn-default" target="_blank">
                  <i class="fa fa-print"></i> <?= _l('print_rfq') ?>
                </a>
              </div>
            </div>

            <hr>

            <!-- RFQ ITEMS TABLE -->
            <h5 class="bold"><?= _l('rfq_items') ?></h5>
            <?php if (!empty($items)): ?>
              <table class="table table-condensed table-bordered">
                <thead>
                  <tr>
                    <th>#</th>
                    <th><?= _l('general_name') ?></th>
                    <th><?= _l('uom') ?></th>
                    <th><?= _l('qty') ?></th>
                    <th><?= _l('required_specification') ?></th>
                    <th><?= _l('unit_cost') ?></th>
                    <th><?= _l('bidder_brand_model') ?></th>
                    <th><?= _l('quoted_unit_price') ?></th>
                    <th><?= _l('total_quoted_price') ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($items as $i => $item): ?>
                    <tr>
                      <td><?= $i + 1 ?></td>
                      <td><?= htmlspecialchars($item->general_name ?? '') ?></td>
                      <td><?= htmlspecialchars($item->uom ?? '') ?></td>
                      <td><?= number_format($item->quantity ?? 0, 2) ?></td>
                      <td><?= htmlspecialchars($item->required_specification ?? '') ?></td>
                      <td><?= number_format($item->unit_cost ?? 0, 2) ?></td>
                      <td><?= htmlspecialchars($item->bidder_brand_model ?? '') ?></td>
                      <td><?= number_format($item->quoted_unit_price ?? 0, 2) ?></td>
                      <td><?= number_format($item->total_quoted_price ?? 0, 2) ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_rfq_items_yet') ?></p>
            <?php endif; ?>

          </div>
        </div>

      </div>
    </div>
  </div>
</div>
<?php init_tail(); ?>
