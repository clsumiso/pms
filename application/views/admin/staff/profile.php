<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <div class="tw-max-w-4xl tw-mx-auto">
            <h4 class="tw-mt-0 tw-font-bold tw-text-lg tw-text-neutral-700">
                <?= e($title); ?>
            </h4>
            <?= form_open_multipart($this->uri->uri_string(), ['id' => 'staff_profile_table', 'autocomplete' => 'off']); ?>

            <div class="panel_s">
                <div class="panel-body">
                    <?php if ($current_user->profile_image == null) { ?>
                    <div class="form-group">
                        <label for="profile_image"
                            class="profile-image"><?= _l('staff_edit_profile_image'); ?></label>
                        <input type="file" name="profile_image" class="form-control" id="profile_image">
                    </div>
                    <?php } ?>
                    <?php if ($current_user->profile_image != null) { ?>
                    <div class="form-group">
                        <div class="row">
                            <div class="col-md-9">
                                <?= staff_profile_image($current_user->staffid, ['img', 'img-responsive', 'staff-profile-image-thumb'], 'thumb'); ?>
                            </div>
                            <div class="col-md-3 text-right">
                                <a
                                    href="<?= admin_url('staff/remove_staff_profile_image'); ?>"><i
                                        class="fa fa-remove"></i></a>
                        </div>
                    </div>
                    <?php } ?>
                    <div class="form-group">
                        <label for="firstname"
                            class="control-label"><?= _l('staff_add_edit_firstname'); ?></label>
                        <input type="text" class="form-control" name="firstname"
                            value="<?= isset($member) ? e($member->firstname) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="lastname"
                            class="control-label"><?= _l('staff_add_edit_lastname'); ?></label>
                        <input type="text" class="form-control" name="lastname"
                            value="<?= isset($member) ? e($member->lastname) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="email"
                            class="control-label"><?= _l('staff_add_edit_email'); ?></label>
                        <input type="email"
                            <?php if (staff_can('edit', 'staff')) { ?>
                        name="email"
                        <?php } else { ?> disabled="true"
                        <?php } ?> class="form-control"
                        value="<?= e($member->email); ?>"
                        id="email">
                    </div>
                    <?php
                    $current_delegation = $current_end_user_delegation ?? null;
                    $delegation_status = trim((string) ($current_delegation->status ?? ''));
                    $can_assign_delegation = empty($current_delegation) || in_array($delegation_status, ['rejected', 'revoked', 'expired'], true);
                    $can_revoke_delegation = !empty($current_delegation) && in_array($delegation_status, ['pending', 'accepted'], true);
                    $delegation_window = '';
                    if (!empty($current_delegation->valid_from)) {
                        $delegation_window = _dt($current_delegation->valid_from);
                        if (!empty($current_delegation->valid_until)) {
                            $delegation_window .= ' to ' . _dt($current_delegation->valid_until);
                        } else {
                            $delegation_window .= ' until revoked';
                        }
                    }
                    ?>
                    <div class="panel panel-default tw-mb-4">
                        <div class="panel-body">
                            <h5 class="tw-mt-0 tw-font-semibold">End-User Delegation</h5>
                            <p class="text-muted" style="margin-bottom:12px;">
                                Assign one active staff member to act on your behalf for PPMP, PR, and RFQ requestor actions while you are away.
                                The selected staff member must accept the request first. Once accepted, they will see a global notice and may sign or approve only within the date/time range you set.
                            </p>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label for="delegation_delegate_staff_id" class="control-label">Delegate To</label>
                                        <select name="delegation_delegate_staff_id" id="delegation_delegate_staff_id" class="form-control selectpicker" data-live-search="true" data-none-selected-text="Select active staff">
                                            <option value=""></option>
                                            <?php foreach (($delegation_staff_options ?? []) as $delegation_staff_option) { ?>
                                                <option value="<?= (int) $delegation_staff_option->staffid; ?>" <?= (int) ($current_delegation->delegate_staff_id ?? 0) === (int) $delegation_staff_option->staffid ? 'selected' : ''; ?>>
                                                    <?= e(trim(($delegation_staff_option->firstname ?? '') . ' ' . ($delegation_staff_option->lastname ?? '')) . ' - ' . ($delegation_staff_option->email ?? '')); ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="delegation_valid_from" class="control-label">Valid From</label>
                                        <input type="datetime-local" name="delegation_valid_from" id="delegation_valid_from" class="form-control" value="<?= !empty($current_delegation->valid_from) ? e(date('Y-m-d\TH:i', strtotime($current_delegation->valid_from))) : ''; ?>">
                                    </div>
                                </div>
                                <div class="col-md-3">
                                    <div class="form-group">
                                        <label for="delegation_valid_until" class="control-label">Valid Until</label>
                                        <input type="datetime-local" name="delegation_valid_until" id="delegation_valid_until" class="form-control" value="<?= !empty($current_delegation->valid_until) ? e(date('Y-m-d\TH:i', strtotime($current_delegation->valid_until))) : ''; ?>">
                                    </div>
                                </div>
                            </div>
                            <div class="text-right" style="margin-bottom:12px;<?= $can_assign_delegation ? '' : ' display:none;' ?>">
                                <button type="button" id="assign_end_user_delegation_button" class="btn btn-info btn-sm">Assign Delegation</button>
                            </div>
                            <?php if (!empty($current_delegation)) { ?>
                                <div class="alert alert-info" style="margin-bottom:10px;">
                                    <strong>Current Status:</strong> <?= e(ucfirst($delegation_status ?: 'pending')); ?><br>
                                    <strong>Delegate:</strong> <?= e($current_delegation->delegate_name ?? 'Unassigned'); ?><br>
                                    <?php if ($delegation_window !== '') { ?><strong>Duration:</strong> <?= e($delegation_window); ?><br><?php } ?>
                                    <?php if ($delegation_status === 'accepted') { ?>
                                        <strong>Authorized Delegate:</strong> <?= e($current_delegation->delegate_name ?? ''); ?> may act on your behalf until the delegation expires or you revoke it.
                                    <?php } elseif ($delegation_status === 'pending') { ?>
                                        Waiting for <?= e($current_delegation->delegate_name ?? 'the selected staff member'); ?> to accept or reject this request.
                                    <?php } elseif ($delegation_status === 'rejected') { ?>
                                        This request was rejected. Saving a new delegate selection will send a fresh request.
                                    <?php } elseif (in_array($delegation_status, ['revoked', 'expired'], true)) { ?>
                                        This delegation is no longer active. Saving a new selection will send a fresh request.
                                    <?php } ?>
                                </div>
                                <?php if ($can_revoke_delegation) { ?>
                                    <div class="text-right" style="margin-top:8px;">
                                        <button type="submit"
                                            form="revoke_end_user_delegation_form"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Revoke this delegation request?');">Revoke Delegation</button>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                    <?php $value = (isset($member) ? $member->phonenumber : ''); ?>
                    <?= render_input('phonenumber', 'staff_add_edit_phonenumber', $value); ?>
                    <?php if (! is_language_disabled()) { ?>
                    <div class="form-group select-placeholder">
                        <label for="default_language"
                            class="control-label"><?= _l('localization_default_language'); ?></label>
                        <select name="default_language" data-live-search="true" id="default_language"
                            class="form-control selectpicker"
                            data-none-selected-text="<?= _l('dropdown_non_selected_tex'); ?>">
                            <option value="">
                                <?= _l('system_default_string'); ?>
                            </option>
                            <?php foreach ($this->app->get_available_languages() as $availableLanguage) {
                                $selected = '';
                                if (isset($member)) {
                                    if ($member->default_language == $availableLanguage) {
                                        $selected = 'selected';
                                    }
                                } ?>
                            <option
                                value="<?= e($availableLanguage); ?>"
                                <?= e($selected); ?>>
                                <?= e(ucfirst($availableLanguage)); ?>
                            </option>
                            <?php
                            } ?>
                        </select>
                    </div>
                    <?php } ?>
                    <div class="form-group select-placeholder">
                        <label
                            for="direction"><?= _l('document_direction'); ?></label>
                        <select class="selectpicker"
                            data-none-selected-text="<?= _l('system_default_string'); ?>"
                            data-width="100%" name="direction" id="direction">
                            <option value="" <?= isset($member) && empty($member->direction) ? ' selected' : '' ?>>
                            </option>
                            <option value="ltr" <?= isset($member) && $member->direction == 'ltr' ? ' selected' : '' ?>>
                                LTR
                            </option>
                            <option value="rtl" <?= isset($member) && $member->direction == 'rtl' ? ' selected' : '' ?>>
                                RTL
                            </option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="facebook" class="control-label"><i class="fa-brands fa-facebook-f"></i>
                            <?= _l('staff_add_edit_facebook'); ?></label>
                        <input type="text" class="form-control" name="facebook"
                            value="<?= isset($member) ? e($member->facebook) : ''; ?>">
                    </div>
                    <?php $signature_url = function_exists('pr_get_staff_signature_url') ? pr_get_staff_signature_url($member->staffid) : ''; ?>
                    <div class="form-group">
                        <label for="staff_signature" class="control-label">Staff Signature</label>
                        <input type="file" name="staff_signature" class="form-control" id="staff_signature" accept=".png,.jpg,.jpeg,.webp">
                        <span class="help-block">Upload the signature image to be used in procurement approvals and print forms.</span>
                        <?php if (!empty($signature_url)) { ?>
                            <div class="tw-mt-3">
                                <img src="<?= e($signature_url); ?>" alt="Staff signature" style="max-height:90px;max-width:260px;border:1px solid #ddd;padding:6px;background:#fff;">
                                <div class="tw-mt-2">
                                    <a href="<?= admin_url('staff/remove_staff_signature'); ?>" class="text-danger"><i class="fa fa-remove"></i> Remove signature</a>
                                </div>
                            </div>
                        <?php } ?>
                    </div>
                    <div class="form-group">
                        <label for="linkedin" class="control-label"><i class="fa-brands fa-linkedin-in"></i>
                            <?= _l('staff_add_edit_linkedin'); ?></label>
                        <input type="text" class="form-control" name="linkedin"
                            value="<?= isset($member) ? e($member->linkedin) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="skype" class="control-label"><i class="fa-brands fa-skype"></i>
                            <?= _l('staff_add_edit_skype'); ?></label>
                        <input type="text" class="form-control" name="skype"
                            value="<?= isset($member) ? e($member->skype) : ''; ?>">
                    </div>
                    <i class="fa-regular fa-circle-question" data-toggle="tooltip"
                        data-title="<?= _l('staff_email_signature_help'); ?>"></i>
                    <?php $value = (isset($member) ? $member->email_signature : ''); ?>
                    <?= render_textarea('email_signature', 'settings_email_signature', $value, ['data-entities-encode' => 'true']); ?>
                    <?php if (count($staff_departments) > 0) { ?>
                    <div class="form-group">
                        <label
                            for="departments"><?= _l('staff_edit_profile_your_departments'); ?></label>
                        <div class="clearfix"></div>
                        <?php foreach ($departments as $department) { ?>
                        <?php foreach ($staff_departments as $staff_department) { ?>
                        <?php if ($staff_department['departmentid'] == $department['departmentid']) { ?>
                        <div class="label label-primary">
                            <?= e($staff_department['name']); ?>
                        </div>
                        <?php } ?>
                        <?php } ?>
                        <?php } ?>
                    </div>
                    <?php } ?>
                </div>
                <div class="panel-footer text-right">
                    <button type="submit" class="btn btn-primary">
                        <?= _l('submit'); ?>
                    </button>
                </div>
            </div>
            <?= form_close(); ?>
            <?= form_open(admin_url('staff/edit_profile/' . get_staff_user_id()), ['id' => 'assign_end_user_delegation_form', 'style' => 'display:none;']); ?>
            <input type="hidden" name="delegation_form_action" value="assign">
            <input type="hidden" name="delegation_delegate_staff_id" id="assign_delegation_delegate_staff_id" value="">
            <input type="hidden" name="delegation_valid_from" id="assign_delegation_valid_from" value="">
            <input type="hidden" name="delegation_valid_until" id="assign_delegation_valid_until" value="">
            <?= form_close(); ?>
            <?php if ($can_revoke_delegation) { ?>
                <?= form_open(admin_url('staff/revoke_end_user_delegation/' . (int) $current_delegation->id), ['id' => 'revoke_end_user_delegation_form', 'style' => 'display:none;']); ?>
                <?= form_close(); ?>
            <?php } ?>

            <h4 class="tw-mt-0 tw-font-bold tw-text-lg tw-text-neutral-700">
                <?= _l('staff_edit_profile_change_your_password'); ?>
            </h4>

            <?= form_open('admin/staff/change_password_profile', ['id' => 'staff_password_change_form']); ?>

            <div class="panel_s">
                <div class="panel-body">
                    <div class="form-group">
                        <label for="oldpassword"
                            class="control-label"><?= _l('staff_edit_profile_change_old_password'); ?></label>
                        <input type="password" class="form-control" name="oldpassword" id="oldpassword">
                    </div>
                    <div class="form-group">
                        <label for="newpassword"
                            class="control-label"><?= _l('staff_edit_profile_change_new_password'); ?></label>
                        <input type="password" class="form-control" id="newpassword" name="newpassword">
                    </div>
                    <div class="form-group">
                        <label for="newpasswordr"
                            class="control-label"><?= _l('staff_edit_profile_change_repeat_new_password'); ?></label>
                        <input type="password" class="form-control" id="newpasswordr" name="newpasswordr">
                    </div>
                </div>

                <div class="panel-footer">
                    <div class="tw-flex tw-justify-between">
                        <span>
                            <?php if ($member->last_password_change != null) { ?>
                            <?= _l('staff_add_edit_password_last_changed'); ?>:
                            <span class="text-has-action" data-toggle="tooltip"
                                data-title="<?= e(_dt($member->last_password_change)); ?>">
                                <?= e(time_ago($member->last_password_change)); ?>
                            </span>
                            <?php } ?>
                        </span>
                        <button type="submit"
                            class="btn btn-primary"><?= _l('submit'); ?></button>
                    </div>
                </div>
            </div>
            <?= form_close(); ?>


            <h4 class="tw-font-semibold tw-text-lg tw-text-neutral-700 mtop30">
                <?= _l('staff_two_factor_authentication'); ?>
            </h4>

            <?= form_open('admin/staff/update_two_factor', ['id' => 'two_factor_auth_form']); ?>
            <div class="panel_s">
                <div class="panel-body">
                    <div class="radio radio-primary">
                        <input type="radio" id="two_factor_auth_disabled" name="two_factor_auth" value="off"
                            class="custom-control-input"
                            <?= ($current_user->two_factor_auth_enabled == 0) ? 'checked' : '' ?>>
                        <label class="custom-control-label"
                            for="two_factor_auth_disabled"><?= _l('two_factor_authentication_disabed'); ?></label>
                    </div>
                    <?php if (is_email_template_active('two-factor-authentication')) { ?>
                    <div class="radio radio-primary">
                        <input type="radio" id="two_factor_auth_enabled" name="two_factor_auth" value="email"
                            class="custom-control-input"
                            <?= ($current_user->two_factor_auth_enabled == 1) ? 'checked' : '' ?>>
                        <label for="two_factor_auth_enabled">
                            <i class="fa-regular fa-circle-question" data-placement="right" data-toggle="tooltip"
                                data-title="<?= _l('two_factor_authentication_info'); ?>"></i>
                            <?= _l('enable_two_factor_authentication'); ?>
                        </label>
                    </div>
                    <?php } ?>
                    <div class="radio radio-primary">
                        <input type="radio" id="google_two_factor_auth_enabled" name="two_factor_auth" value="google"
                            class="custom-control-input"
                            <?= ($current_user->two_factor_auth_enabled == 2) ? 'checked' : '' ?>>
                        <label class="custom-control-label"
                            for="google_two_factor_auth_enabled"><?= _l('enable_google_two_factor_authentication'); ?></label>
                    </div>
                    <div id="qr_image" class=" mtop30 card">
                    </div>


                </div>
                <div class="panel-footer text-right">
                    <button id="submit_2fa" type="submit" class="btn btn-primary">
                        <?= _l('submit'); ?>
                    </button>
                </div>
            </div>
            <?= form_close(); ?>
        </div>
    </div>
    <?php init_tail(); ?>
    <script>
        $(function() {
            var qr_loaded = 0;
            var is_g2fa_enabled =
                "<?= $current_user->two_factor_auth_enabled ?>"
            $('input[type=radio][name="two_factor_auth"]').change(function() {
                if (this.value == 'google') {
                    if (is_g2fa_enabled == 2) {
                        return;
                    }

                    if (qr_loaded == 0) {
                        $('#qr_image').load(admin_url + 'authentication/get_qr', {}, function(response,
                            status) {
                            qr_loaded = 1;
                            $('#qr_image').show();
                        });
                    } else {
                        $('#qr_image').show();
                    }
                    $('#submit_2fa').prop("disabled", true);
                } else {
                    $('#qr_image').hide();
                    $('#submit_2fa').prop("disabled", false);
                }
            });
            appValidateForm($('#staff_profile_table'), {
                firstname: 'required',
                lastname: 'required',
                email: 'required'
            });

            $('#assign_end_user_delegation_button').on('click', function() {
                $('#assign_delegation_delegate_staff_id').val($('#delegation_delegate_staff_id').val() || '');
                $('#assign_delegation_valid_from').val($('#delegation_valid_from').val() || '');
                $('#assign_delegation_valid_until').val($('#delegation_valid_until').val() || '');
                $('#assign_end_user_delegation_form').trigger('submit');
            });
            appValidateForm($('#staff_password_change_form'), {
                oldpassword: 'required',
                newpassword: 'required',
                newpasswordr: {
                    equalTo: "#newpassword"
                }
            });
            appValidateForm($('#two_factor_auth_form'), {
                two_factor_auth: 'required'
            });
        });
    </script>
    </body>

    </html>
