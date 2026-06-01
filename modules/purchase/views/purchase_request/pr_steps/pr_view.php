<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">

      <!-- LEFT COLUMN: PR header, workflow stepper, current step actions -->
      <div class="col-md-8">

        <!-- PR HEADER -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title">
              <?= _l('purchase_request') ?>:
              <strong><?= $pr->pr_number ? htmlspecialchars($pr->pr_number) : 'Draft #' . $pr->id ?></strong>
              <span class="label label-<?= $pr->status === 'completed' ? 'success' : ($pr->status === 'draft' ? 'default' : 'primary') ?> pull-right">
                <?= htmlspecialchars($pr->status) ?>
              </span>
            </h4>
          </div>
          <div class="panel-body">
            <dl class="dl-horizontal">
              <dt><?= _l('total_abc') ?></dt>
              <dd><?= number_format($pr->total_abc, 2) ?></dd>
              <dt><?= _l('fund_source') ?></dt>
              <dd><?= htmlspecialchars($pr->fund_source ?? '—') ?></dd>
              <dt><?= _l('mode_of_procurement') ?></dt>
              <dd><?= htmlspecialchars($pr->mop_name ?? '—') ?></dd>
              <dt><?= _l('is_eprocess') ?></dt>
              <dd><?= $pr->is_eprocess ? _l('yes') : _l('no') ?></dd>
              <dt><?= _l('date_created') ?></dt>
              <dd><?= _dt((string)$pr->created_at) ?></dd>
            </dl>
          </div>
        </div>

        <!-- WORKFLOW STEPPER (always visible, UI Rule 2) -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('workflow_steps') ?></h4>
          </div>
          <div class="panel-body" style="padding:10px 15px;">
            <ul class="list-group" style="margin-bottom:0;">
              <?php if (!empty($steps)): ?>
                <?php foreach ($steps as $step): ?>
                  <?php
                    $is_current  = $current_step && $current_step->id == $step->id;
                    if ($step->is_completed)       { $cls = 'success'; $icon = 'fa-check-circle'; }
                    elseif ($is_current)           { $cls = 'info';    $icon = 'fa-play-circle';  }
                    elseif ($step->skipped)        { $cls = 'default'; $icon = 'fa-minus-circle'; }
                    else                           { $cls = 'warning'; $icon = 'fa-clock-o';      }
                  ?>
                  <li class="list-group-item list-group-item-<?= $cls ?>" style="padding:6px 10px;">
                    <i class="fa <?= $icon ?>"></i>
                    <span class="badge" style="margin-left:4px; margin-right:6px;"><?= $step->step_number ?></span>
                    <?= htmlspecialchars($step->step_label) ?>
                    <?php if ($step->is_completed): ?>
                      <span class="pull-right text-muted" style="font-size:11px;">
                        <i class="fa fa-user"></i> <?= htmlspecialchars($step->completed_by_user_id ?? '') ?>
                        &nbsp;<?= _d($step->completed_at) ?>
                      </span>
                    <?php elseif ($is_current): ?>
                      <span class="pull-right"><strong><?= _l('current_step') ?></strong></span>
                    <?php elseif ($step->skipped): ?>
                      <span class="pull-right"><span class="label label-default"><?= _l('skipped') ?></span></span>
                    <?php endif; ?>
                  </li>
                <?php endforeach; ?>
              <?php endif; ?>
            </ul>
          </div>
        </div>

        <!-- CURRENT STEP ACTIONS -->
        <?php if ($is_active_actor && $current_step): ?>
          <div class="panel_s">
            <div class="panel-heading">
              <h4 class="panel-title">
                <i class="fa fa-pencil"></i> <?= _l('your_action') ?>:
                <?= htmlspecialchars($current_step->step_label) ?>
              </h4>
            </div>
            <div class="panel-body">

              <!-- STEP 5: CARD-BASED CONDITION SELECTOR (UI Rule 5) -->
              <?php if ($current_step->step_code === 'STEP_05_SYSTEM_EVALUATE'): ?>
                <?php $this->load->view('purchase_request/pr_steps/step5_conditions', ['pr' => $pr, 'current_step' => $current_step]); ?>

              <?php else: ?>
                <!-- ADVANCE FORM -->
                <form action="<?= admin_url('purchase/pr/advance/' . $pr->id) ?>"
                      method="POST" id="advance-form">
                  <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">

                  <?php if ($current_step->step_code === 'STEP_02_BAC_SEC_REVIEW_MOP'): ?>
                    <div class="form-group">
                      <label><?= _l('mode_of_procurement') ?> <span class="text-danger">*</span></label>
                      <select name="mode_of_procurement_id" class="form-control" required>
                        <option value=""><?= _l('select_mop') ?></option>
                        <?php if (!empty($procurement_modes)): ?>
                          <?php foreach ($procurement_modes as $mop): ?>
                            <option value="<?= $mop->id ?>"
                              <?= $pr->mode_of_procurement_id == $mop->id ? 'selected' : '' ?>>
                              <?= htmlspecialchars($mop->name) ?>
                            </option>
                          <?php endforeach; ?>
                        <?php endif; ?>
                      </select>
                    </div>
                  <?php endif; ?>

                  <div class="form-group">
                    <label><?= _l('notes') ?></label>
                    <textarea name="notes" class="form-control" rows="2"
                              placeholder="Optional notes…"></textarea>
                  </div>

                  <!-- Prevent double-submission (UI Rule 6) -->
                  <button type="submit" class="btn btn-success" id="advance-btn"
                          onclick="disableBtn(this, '<?= _l('submitting') ?>')">
                    <i class="fa fa-arrow-right"></i> <?= _l('advance_step') ?>
                  </button>

                  <?php if ($current_step->allow_return): ?>
                    <button type="button" class="btn btn-default pull-right"
                            data-toggle="modal" data-target="#returnStepModal"
                            style="margin-left:10px;">
                      <i class="fa fa-arrow-left"></i> <?= _l('return_to_previous_step') ?>
                    </button>
                  <?php endif; ?>
                </form>
              <?php endif; ?>

            </div>
          </div>
        <?php endif; ?>

        <!-- ═══════════════════════════════════════════════════════════════════
             BOTTOM SECTION — three stacked areas (UI Rule 1):
             (a) Document Upload, (b) Printable Documents, (c) Activity Log
        ════════════════════════════════════════════════════════════════════ -->

        <!-- (a) DOCUMENT UPLOAD PANEL -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><i class="fa fa-folder-open"></i> <?= _l('documents') ?></h4>
          </div>
          <div class="panel-body">
            <?php if (!empty($documents)): ?>
              <table class="table table-condensed">
                <thead>
                  <tr>
                    <th><?= _l('document') ?></th>
                    <th><?= _l('uploaded_by') ?></th>
                    <th><?= _l('uploaded_at') ?></th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($documents as $doc): ?>
                    <tr>
                      <td><?= htmlspecialchars($doc->document_label) ?></td>
                      <td><?= htmlspecialchars($doc->uploaded_by_user_id) ?></td>
                      <td><?= _d($doc->created_at) ?></td>
                      <td>
                        <a href="<?= admin_url('purchase/pr/download_doc/' . $doc->id) ?>"
                           class="btn btn-xs btn-default">
                          <i class="fa fa-download"></i>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_documents_uploaded') ?></p>
            <?php endif; ?>

            <!-- UPLOAD FORM -->
            <form action="<?= admin_url('purchase/pr/upload_document/' . $pr->id) ?>"
                  method="POST" enctype="multipart/form-data" id="upload-form" class="mtop10">
              <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label><?= _l('document_label') ?></label>
                    <input type="text" name="document_label" class="form-control">
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label><?= _l('file') ?> <span class="text-danger">*</span></label>
                    <input type="file" name="document_file" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label><?= _l('access_roles') ?></label>
                    <select name="access_roles[]" class="form-control selectpicker" multiple
                            data-live-search="true">
                      <?php foreach ([
                        'ROLE_END_USER','ROLE_BAC_SEC','ROLE_BAC_SEC_ADMIN',
                        'ROLE_PROCUREMENT_BUYER','ROLE_CHIEF_PROCUREMENT','ROLE_TWG',
                        'ROLE_BUDGET_OFFICE','ROLE_BUDGET_CHIEF','ROLE_ACCOUNTING_OFFICE',
                        'ROLE_FMS_OFFICE','ROLE_GOODS_SUPPLY','ROLE_CASHIER',
                        'ROLE_VP_ADMIN','ROLE_OUP'
                      ] as $role): ?>
                        <option value="<?= $role ?>"><?= $role ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-sm"
                      onclick="disableBtn(this, '<?= _l('submitting') ?>')">
                <i class="fa fa-upload"></i> <?= _l('upload') ?>
              </button>
            </form>
          </div>
        </div>

        <!-- (b) PRINTABLE DOCUMENTS PANEL (gated by tblpr_print_access, UI Rule 15) -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><i class="fa fa-print"></i> <?= _l('printable_documents') ?></h4>
          </div>
          <div class="panel-body">
            <?php
              $print_labels = [
                'rfq'      => _l('print_rfq'),
                'abstract' => _l('print_abstract'),
                'po'       => _l('print_po'),
                'ors'      => _l('print_ors'),
                'bur'      => _l('print_bur'),
                'dv'       => _l('print_dv'),
                'iar'      => _l('print_iar'),
                'ris'      => _l('print_ris'),
              ];
            ?>
            <?php if (!empty($printable_docs)): ?>
              <div class="row">
                <?php foreach ($printable_docs as $dtype): ?>
                  <div class="col-md-3 col-sm-4 col-xs-6" style="margin-bottom:8px;">
                    <a href="<?= admin_url('purchase/pr/print_doc/' . $pr->id . '/' . $dtype) ?>"
                       class="btn btn-default btn-block" target="_blank">
                      <i class="fa fa-file-pdf-o"></i><br>
                      <?= htmlspecialchars($print_labels[$dtype] ?? strtoupper($dtype)) ?>
                    </a>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_printable_docs') ?></p>
            <?php endif; ?>
          </div>
        </div>

        <!-- (c) ACTIVITY LOG + COMMENT BOX (UI Rule 4) -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><i class="fa fa-comments"></i> <?= _l('activity_log') ?></h4>
          </div>
          <div class="panel-body">

            <!-- COMMENT INPUT (always at top, gated only by PR assignment) -->
            <form action="<?= admin_url('purchase/pr/post_comment/' . $pr->id) ?>"
                  method="POST" id="comment-form" class="mbot15">
              <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
              <div class="input-group">
                <input type="text" name="comment" class="form-control"
                       placeholder="<?= _l('post_a_comment') ?>" minlength="5" required>
                <span class="input-group-btn">
                  <button class="btn btn-primary" type="submit" id="comment-btn"
                          onclick="disableBtn(this, '<?= _l('submitting') ?>')">
                    <?= _l('post') ?>
                  </button>
                </span>
              </div>
            </form>

            <!-- ACTIVITY ENTRIES (newest-first) -->
            <?php if (!empty($activity_log)): ?>
              <?php foreach ($activity_log as $entry): ?>
                <?php
                  // UI Rule 4: step_return = amber, system = muted grey, comment/advance = default
                  switch ($entry->entry_type) {
                    case 'step_return':  $bg = 'background:#fff3cd;'; $badge_cls = 'warning'; break;
                    case 'system':       $bg = 'background:#f8f9fa;'; $badge_cls = 'default'; break;
                    case 'step_advance': $bg = 'background:#d1ecf1;'; $badge_cls = 'info';    break;
                    default:             $bg = '';                      $badge_cls = 'default'; break;
                  }
                ?>
                <div class="media" style="padding:8px 10px; border-radius:4px; margin-bottom:6px; <?= $bg ?>">
                  <div class="media-left" style="padding-right:10px;">
                    <div class="avatar-circle" style="width:36px;height:36px;border-radius:50%;
                         background:#aaa;display:flex;align-items:center;justify-content:center;
                         color:#fff;font-weight:bold;font-size:14px;">
                      <?= strtoupper(substr($entry->actor_role ?? 'U', 5, 1)) ?>
                    </div>
                  </div>
                  <div class="media-body">
                    <span class="label label-<?= $badge_cls ?>"><?= htmlspecialchars($entry->entry_type) ?></span>
                    <strong style="margin-left:4px;">
                      <?= htmlspecialchars($entry->actor_role ?? '') ?>
                    </strong>
                    <small class="text-muted" title="<?= _dt((string)$entry->created_at) ?>">
                      — <?= _dt((string)$entry->created_at) ?>
                    </small>
                    <p style="margin:4px 0 0;"><?= nl2br(htmlspecialchars($entry->message)) ?></p>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_activity_yet') ?></p>
            <?php endif; ?>

          </div>
        </div>

      </div><!-- /.col-md-8 -->

      <!-- RIGHT SIDEBAR: RFQs -->
      <div class="col-md-4">
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('rfqs') ?></h4>
          </div>
          <div class="panel-body">
            <?php if (!empty($rfqs)): ?>
              <ul class="list-group">
                <?php foreach ($rfqs as $rfq): ?>
                  <li class="list-group-item">
                    <a href="<?= admin_url('purchase/pr/view_rfq/' . $rfq->id) ?>">
                      <?= htmlspecialchars($rfq->rfq_number) ?>
                    </a>
                    <span class="text-muted pull-right" style="font-size:11px;">
                      <?= _d($rfq->created_at) ?>
                    </span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_rfqs_yet') ?></p>
            <?php endif; ?>

            <?php if ($is_active_actor && $current_step &&
                      $current_step->step_code === 'STEP_04_BAC_SEC_CREATE_RFQ'): ?>
              <a href="<?= admin_url('purchase/pr/create_rfq/' . $pr->id) ?>"
                 class="btn btn-primary btn-sm btn-block mtop10">
                <i class="fa fa-plus"></i> <?= _l('create_rfq') ?>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </div>

    </div><!-- /.row -->
  </div>
</div>

<!-- RETURN STEP MODAL (UI Rule 3: secondary style, mandatory comment) -->
<?php if ($is_active_actor && $current_step && $current_step->allow_return): ?>
<div class="modal fade" id="returnStepModal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <form action="<?= admin_url('purchase/pr/return_step/' . $pr->id) ?>"
            method="POST" id="return-form">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            <span aria-hidden="true">&times;</span>
          </button>
          <h4 class="modal-title">
            <i class="fa fa-arrow-left"></i>
            <?= _l('return_to_previous_step') ?>
          </h4>
        </div>
        <div class="modal-body">
          <p class="text-warning">
            <i class="fa fa-exclamation-triangle"></i>
            This will move the PR back to the previous step and notify the previous actor.
          </p>
          <div class="form-group">
            <label><?= _l('reason_for_return') ?> <span class="text-danger">*</span></label>
            <textarea id="returnReasonInput" name="return_reason" class="form-control"
                      rows="4" minlength="10" required
                      placeholder="<?= _l('return_reason_placeholder') ?>"></textarea>
            <p class="help-block text-danger" id="returnReasonError" style="display:none;">
              <?= _l('return_reason_min_chars') ?>
            </p>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal">
            <?= _l('cancel') ?>
          </button>
          <button type="submit" id="confirmReturnBtn" class="btn btn-warning" disabled>
            <i class="fa fa-arrow-left"></i> <?= _l('confirm_return') ?>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
<?php endif; ?>

<script>
// ─── DOUBLE SUBMISSION PREVENTION (UI Rule 6) ─────────────────────────────
function disableBtn(btn, loadingText) {
  var original = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> ' + loadingText;
  // Safety fallback: re-enable after 10s in case of navigation issue
  setTimeout(function () {
    btn.disabled = false;
    btn.innerHTML = original;
  }, 10000);
}

// ─── RETURN STEP MODAL — enable confirm only when reason >= 10 chars ──────
<?php if ($is_active_actor && $current_step && $current_step->allow_return): ?>
(function () {
  var input  = document.getElementById('returnReasonInput');
  var btn    = document.getElementById('confirmReturnBtn');
  var errMsg = document.getElementById('returnReasonError');
  if (!input) return;

  input.addEventListener('input', function () {
    var len = this.value.trim().length;
    if (len >= 10) {
      btn.disabled = false;
      errMsg.style.display = 'none';
    } else {
      btn.disabled = true;
      errMsg.style.display = len > 0 ? 'block' : 'none';
    }
  });

  document.getElementById('return-form').addEventListener('submit', function () {
    disableBtn(btn, '<?= _l('submitting') ?>');
  });
}());
<?php endif; ?>
</script>

<?php init_tail(); ?>
