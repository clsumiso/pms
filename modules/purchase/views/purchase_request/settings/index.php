<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
  <div class="content">
    <div class="row">
      <div class="col-md-10 col-md-offset-1">

        <?= form_open(admin_url('purchase/pr/settings'), ['id' => 'pr-settings-form']) ?>

        <!-- NUMBER FORMATS -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('number_formats') ?></h4>
          </div>
          <div class="panel-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label><?= _l('pr_number_format') ?></label>
                  <input type="text" name="pr_number_format" id="pr_number_format" class="form-control"
                         value="<?= htmlspecialchars($settings['pr_number_format'] ?? 'PR-{YY}-{####}') ?>">
                  <p class="help-block"><?= _l('pr_number_format_help') ?></p>
                  <!-- Hidden: current value stored so the word-challenge modal knows the original -->
                  <input type="hidden" id="pr_number_format_original"
                         value="<?= htmlspecialchars($settings['pr_number_format'] ?? 'PR-{YY}-{####}') ?>">
                  <input type="hidden" name="word_challenge_expected" id="word_challenge_expected"
                         value="<?= htmlspecialchars($word_challenge) ?>">
                  <input type="hidden" name="word_challenge_input" id="word_challenge_input_hidden" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label><?= _l('rfq_number_format') ?></label>
                  <input type="text" name="rfq_number_format" class="form-control"
                         value="<?= htmlspecialchars($settings['rfq_number_format'] ?? '{YY}-{####}') ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label><?= _l('ors_number_format') ?></label>
                  <input type="text" name="ors_number_format" class="form-control"
                         value="<?= htmlspecialchars($settings['ors_number_format'] ?? 'ORS-{YY}-{####}') ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label><?= _l('bur_number_format') ?></label>
                  <input type="text" name="bur_number_format" class="form-control"
                         value="<?= htmlspecialchars($settings['bur_number_format'] ?? 'BUR-{YY}-{####}') ?>">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- PROCESS SETTINGS -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('process_settings') ?></h4>
          </div>
          <div class="panel-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= _l('eprocess_enabled') ?></label>
                  <select name="eprocess_enabled" class="form-control">
                    <option value="0" <?= ($settings['eprocess_enabled'] ?? '0') == '0' ? 'selected' : '' ?>><?= _l('disabled') ?></option>
                    <option value="1" <?= ($settings['eprocess_enabled'] ?? '0') == '1' ? 'selected' : '' ?>><?= _l('enabled') ?></option>
                  </select>
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= _l('canvassing_deadline_days') ?></label>
                  <input type="number" name="canvassing_deadline_days" class="form-control" min="1"
                         value="<?= htmlspecialchars($settings['canvassing_deadline_days'] ?? '30') ?>">
                </div>
              </div>
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= _l('canvassing_warning_threshold_days') ?></label>
                  <input type="number" name="canvassing_warning_threshold_days" class="form-control" min="1"
                         value="<?= htmlspecialchars($settings['canvassing_warning_threshold_days'] ?? '5') ?>">
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- DUKI SETTINGS -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('duki_settings') ?></h4>
          </div>
          <div class="panel-body">
            <div class="row">
              <div class="col-md-4">
                <div class="form-group">
                  <label><?= _l('duki_position') ?></label>
                  <select name="duki_position" class="form-control">
                    <option value="below" <?= ($settings['duki_position'] ?? 'below') === 'below' ? 'selected' : '' ?>>
                      <?= _l('below_signature') ?>
                    </option>
                    <option value="above" <?= ($settings['duki_position'] ?? 'below') === 'above' ? 'selected' : '' ?>>
                      <?= _l('above_signature') ?>
                    </option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- RFQ TYPES -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('rfq_types') ?></h4>
          </div>
          <div class="panel-body">
            <table class="table table-condensed">
              <thead>
                <tr>
                  <th><?= _l('name') ?></th>
                  <th><?= _l('code') ?></th>
                  <th><?= _l('status') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($rfq_types)): ?>
                  <?php foreach ($rfq_types as $type): ?>
                    <tr>
                      <td><?= htmlspecialchars($type->name) ?></td>
                      <td><code><?= htmlspecialchars($type->code) ?></code></td>
                      <td>
                        <span class="label label-<?= $type->is_active ? 'success' : 'default' ?>">
                          <?= $type->is_active ? _l('active') : _l('inactive') ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- PROCUREMENT MODES -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('procurement_modes') ?></h4>
          </div>
          <div class="panel-body">
            <table class="table table-condensed">
              <thead>
                <tr>
                  <th><?= _l('code') ?></th>
                  <th><?= _l('name') ?></th>
                  <th><?= _l('section_reference') ?></th>
                  <th><?= _l('category') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($procurement_modes)): ?>
                  <?php foreach ($procurement_modes as $mode): ?>
                    <tr>
                      <td><code><?= htmlspecialchars($mode->code) ?></code></td>
                      <td><?= htmlspecialchars($mode->name) ?></td>
                      <td><?= htmlspecialchars($mode->section_reference ?? '') ?></td>
                      <td><?= ($mode->procurement_category_id == 1) ? 'Procurement Division' : 'BAC' ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- WORKFLOW CONDITIONS -->
        <div class="panel_s">
          <div class="panel-heading">
            <h4 class="panel-title"><?= _l('workflow_conditions') ?></h4>
          </div>
          <div class="panel-body">
            <table class="table table-condensed">
              <thead>
                <tr>
                  <th><?= _l('condition_code') ?></th>
                  <th><?= _l('label') ?></th>
                  <th><?= _l('abc_range') ?></th>
                  <th><?= _l('next_step') ?></th>
                  <th><?= _l('status') ?></th>
                </tr>
              </thead>
              <tbody>
                <?php if (!empty($workflow_conditions)): ?>
                  <?php foreach ($workflow_conditions as $cond): ?>
                    <tr>
                      <td><code><?= htmlspecialchars($cond->condition_code) ?></code></td>
                      <td><?= htmlspecialchars($cond->label) ?></td>
                      <td>
                        <?= $cond->abc_min !== null ? number_format($cond->abc_min, 2) : '—' ?>
                        to
                        <?= $cond->abc_max !== null ? number_format($cond->abc_max, 2) : '∞' ?>
                      </td>
                      <td><code><?= htmlspecialchars($cond->next_step_code) ?></code></td>
                      <td>
                        <span class="label label-<?= $cond->is_active ? 'success' : 'default' ?>">
                          <?= $cond->is_active ? _l('active') : _l('inactive') ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <!-- SIGNATORY DELEGATIONS (UI Rule 10) -->
        <div class="panel_s" id="delegations">
          <div class="panel-heading">
            <h4 class="panel-title">
              <?= _l('signatory_delegations') ?>
              <button type="button" class="btn btn-primary btn-xs pull-right"
                      data-toggle="modal" data-target="#addDelegationModal">
                <i class="fa fa-plus"></i> <?= _l('add_delegation') ?>
              </button>
            </h4>
          </div>
          <div class="panel-body">
            <?php if (!empty($delegations)): ?>
              <table class="table table-condensed table-bordered">
                <thead>
                  <tr>
                    <th><?= _l('delegation_role_from') ?></th>
                    <th><?= _l('delegation_role_to') ?></th>
                    <th><?= _l('delegation_user') ?></th>
                    <th><?= _l('delegation_condition') ?></th>
                    <th><?= _l('delegation_valid_from') ?></th>
                    <th><?= _l('delegation_valid_until') ?></th>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($delegations as $del): ?>
                    <tr>
                      <td><code><?= htmlspecialchars($del->role_from) ?></code></td>
                      <td><code><?= htmlspecialchars($del->role_to) ?></code></td>
                      <td><?= htmlspecialchars($del->user_id) ?></td>
                      <td>
                        <?php if ($del->condition_json): ?>
                          <small><code><?= htmlspecialchars($del->condition_json) ?></code></small>
                        <?php else: ?>
                          <em class="text-muted">None</em>
                        <?php endif; ?>
                      </td>
                      <td><?= htmlspecialchars($del->valid_from) ?></td>
                      <td><?= $del->valid_until ? htmlspecialchars($del->valid_until) : '—' ?></td>
                      <td>
                        <a href="<?= admin_url('purchase/pr/delete_delegation/' . $del->id) ?>"
                           class="btn btn-danger btn-xs"
                           onclick="return confirm('<?= _l('revoke_delegation') ?>?')">
                          <i class="fa fa-times"></i> <?= _l('revoke_delegation') ?>
                        </a>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php else: ?>
              <p class="text-muted"><?= _l('no_delegations') ?></p>
            <?php endif; ?>
          </div>
        </div>

        <!-- SAVE BUTTON -->
        <div class="panel_s">
          <div class="panel-body">
            <button type="submit" class="btn btn-primary" id="settings-save-btn"
                    onclick="handleSettingsSave(event)">
              <i class="fa fa-save"></i> <?= _l('save_settings') ?>
            </button>
          </div>
        </div>

        <?= form_close() ?>

      </div>
    </div>
  </div>
</div>

<!-- ═══════════════════════════════════════════════════════════════════════════
     WORD-CHALLENGE MODAL — for PR Number Format retroactive changes (UI Rule 8)
     Prominent, full-screen overlay style, signals irreversibility.
═══════════════════════════════════════════════════════════════════════════ -->
<div class="modal fade" id="wordChallengeModal" tabindex="-1" role="dialog"
     data-backdrop="static" data-keyboard="false">
  <div class="modal-dialog modal-lg" role="document"
       style="margin-top:60px;">
    <div class="modal-content" style="border:3px solid #d9534f; border-radius:6px;">
      <div class="modal-header" style="background:#d9534f; color:#fff; border-radius:3px 3px 0 0;">
        <h3 class="modal-title" style="font-weight:bold;">
          <i class="fa fa-exclamation-triangle"></i>
          <?= _l('pr_number_retroactive_change') ?>
        </h3>
      </div>
      <div class="modal-body" style="padding:30px;">
        <div class="alert alert-danger">
          <strong><?= _l('word_challenge_instructions') ?></strong>
        </div>
        <p><?= _l('word_challenge_label') ?></p>
        <div style="background:#f8f8f8; border:1px solid #ddd; padding:14px; text-align:center;
                    font-family:monospace; font-size:22px; letter-spacing:4px; font-weight:bold;
                    color:#c0392b; margin-bottom:20px; border-radius:4px;">
          <span id="challengePhrase"><?= htmlspecialchars($word_challenge) ?></span>
        </div>
        <div class="form-group">
          <input type="text" id="wordChallengeInput" class="form-control input-lg"
                 placeholder="<?= _l('word_challenge_input_placeholder') ?>"
                 autocomplete="off" spellcheck="false">
          <p class="help-block text-danger" id="challengeError" style="display:none;">
            Phrase does not match. Please type it exactly.
          </p>
        </div>
      </div>
      <div class="modal-footer" style="border-top:2px solid #d9534f;">
        <button type="button" class="btn btn-default btn-lg" id="cancelChallengeBtn"
                data-dismiss="modal"><?= _l('cancel') ?></button>
        <button type="button" class="btn btn-danger btn-lg" id="confirmChallengeBtn" disabled>
          <i class="fa fa-check"></i> <?= _l('confirm_retroactive_change') ?>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ADD DELEGATION MODAL -->
<div class="modal fade" id="addDelegationModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <?= form_open(admin_url('purchase/pr/save_delegation'), ['id' => 'delegation-form']) ?>
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title"><?= _l('add_delegation') ?></h4>
      </div>
      <div class="modal-body">
        <input type="hidden" name="id" value="">
        <div class="form-group">
          <label><?= _l('delegation_role_from') ?> <span class="text-danger">*</span></label>
          <select name="role_from" class="form-control" required>
            <?php foreach ([
              'ROLE_END_USER','ROLE_BAC_SEC','ROLE_PROCUREMENT_BUYER',
              'ROLE_CHIEF_PROCUREMENT','ROLE_TWG','ROLE_ADMIN_SERVICES',
              'ROLE_APPROVING_OFFICER','ROLE_BUDGET_OFFICE','ROLE_BUDGET_CHIEF',
              'ROLE_ACCOUNTING_OFFICE','ROLE_FMS_OFFICE','ROLE_GOODS_SUPPLY',
              'ROLE_CASHIER','ROLE_VP_ADMIN','ROLE_OUP'
            ] as $r): ?>
              <option value="<?= $r ?>"><?= $r ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label><?= _l('delegation_role_to') ?> <span class="text-danger">*</span></label>
          <select name="role_to" class="form-control" required>
            <?php foreach ([
              'ROLE_END_USER','ROLE_BAC_SEC','ROLE_PROCUREMENT_BUYER',
              'ROLE_CHIEF_PROCUREMENT','ROLE_TWG','ROLE_ADMIN_SERVICES',
              'ROLE_APPROVING_OFFICER','ROLE_BUDGET_OFFICE','ROLE_BUDGET_CHIEF',
              'ROLE_ACCOUNTING_OFFICE','ROLE_FMS_OFFICE','ROLE_GOODS_SUPPLY',
              'ROLE_CASHIER','ROLE_VP_ADMIN','ROLE_OUP'
            ] as $r): ?>
              <option value="<?= $r ?>"><?= $r ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label><?= _l('delegation_user') ?> <span class="text-danger">*</span></label>
          <input type="number" name="user_id" class="form-control" required min="1"
                 placeholder="Staff user ID">
        </div>
        <div class="form-group">
          <label><?= _l('delegation_condition') ?> <small class="text-muted">(JSON, optional)</small></label>
          <input type="text" name="condition_json" class="form-control"
                 placeholder='e.g. {"fund_source":"externally_funded"}'>
        </div>
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label><?= _l('delegation_valid_from') ?> <span class="text-danger">*</span></label>
              <input type="date" name="valid_from" class="form-control" required>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label><?= _l('delegation_valid_until') ?></label>
              <input type="date" name="valid_until" class="form-control">
            </div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><?= _l('cancel') ?></button>
        <button type="submit" class="btn btn-primary">
          <i class="fa fa-save"></i> <?= _l('pr_delegation_saved') ?>
        </button>
      </div>
      <?= form_close() ?>
    </div>
  </div>
</div>

<script>
(function () {
  'use strict';

  var originalFormat  = document.getElementById('pr_number_format_original').value;
  var formatInput     = document.getElementById('pr_number_format');
  var challengePhrase = document.getElementById('challengePhrase').textContent;
  var challengeInput  = document.getElementById('wordChallengeInput');
  var confirmBtn      = document.getElementById('confirmChallengeBtn');
  var challengeError  = document.getElementById('challengeError');
  var challengeHidden = document.getElementById('word_challenge_input_hidden');
  var settingsForm    = document.getElementById('pr-settings-form');
  var pendingSubmit   = false;

  // ─── WORD-CHALLENGE TRIGGER ───────────────────────────────────────────────
  window.handleSettingsSave = function (e) {
    var newFormat = formatInput.value.trim();
    if (newFormat !== originalFormat) {
      e.preventDefault();
      pendingSubmit = true;
      $('#wordChallengeModal').modal('show');
    }
    // If no format change, let the form submit normally
  };

  // Validate typed phrase against challenge
  challengeInput.addEventListener('input', function () {
    var match = this.value === challengePhrase;
    confirmBtn.disabled = !match;
    challengeError.style.display = (this.value.length > 0 && !match) ? 'block' : 'none';
  });

  // On confirm: populate hidden field and submit
  confirmBtn.addEventListener('click', function () {
    challengeHidden.value = challengeInput.value;
    $('#wordChallengeModal').modal('hide');
    pendingSubmit = false;
    settingsForm.submit();
  });

  // On cancel: clear the PR number format field back to original
  document.getElementById('cancelChallengeBtn').addEventListener('click', function () {
    formatInput.value = originalFormat;
    challengeInput.value = '';
    confirmBtn.disabled = true;
    challengeError.style.display = 'none';
  });

  // ─── DOUBLE SUBMISSION PREVENTION (UI Rule 6) ─────────────────────────────
  settingsForm.addEventListener('submit', function () {
    var btn = document.getElementById('settings-save-btn');
    if (!pendingSubmit) {
      btn.disabled = true;
      btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> <?= _l('saving') ?>';
    }
  });
}());
</script>

<?php init_tail(); ?>
