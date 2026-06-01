<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('authentication/includes/head.php'); ?>

<body class="tw-bg-neutral-100 login_admin">

    <div class="tw-max-w-md tw-mx-auto tw-pt-24 authentication-form-wrapper tw-relative tw-z-20">
        <div class="company-logo text-center">
            <?php get_dark_company_logo(); ?>
        </div>

        <div class=" text-center tw-mb-5">
            <h1 class="tw-text-neutral-800 tw-text-2xl tw-font-bold tw-mb-1">
                <?= _l('admin_auth_login_heading'); ?>
            </h1>
            <p class="tw-text-neutral-600">
                <?= _l('welcome_back_sign_in'); ?>
            </p>
        </div>

        <div
            class="tw-bg-white tw-mx-2 sm:tw-mx-6 tw-py-8 tw-px-6 sm:tw-px-8 tw-shadow-sm tw-rounded-lg tw-border tw-border-solid tw-border-neutral-600/20">

            <?php $this->load->view('authentication/includes/alerts'); ?>

            <?= form_open($this->uri->uri_string()); ?>

            <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>

            <?php hooks()->do_action('after_admin_login_form_start'); ?>

            <div class="form-group">
                <label for="email" class="control-label !tw-mb-3">
                    <?= _l('admin_auth_login_email'); ?>
                </label>
                <input type="email" id="email" name="email" class="form-control" autofocus="1">
            </div>

            <div class="form-group tw-mt-8">
                <span class="tw-inline-flex tw-justify-between tw-items-end tw-w-full tw-mb-3">
                    <label for="password" class="control-label !tw-m-0">
                        <?= _l('admin_auth_login_password'); ?>
                    </label>
                    <a href="<?= admin_url('authentication/forgot_password'); ?>"
                        class="text-muted">
                        <?= _l('admin_auth_login_fp'); ?>
                    </a>
                </span>

                <input type="password" id="password" name="password" class="form-control">
            </div>

            <?php if (show_recaptcha()) { ?>
            <div class="g-recaptcha tw-mb-4"
                data-sitekey="<?= get_option('recaptcha_site_key'); ?>">
            </div>
            <?php } ?>

            <div class="form-group">
                <div class="checkbox checkbox-inline">
                    <input type="checkbox" id="remember" name="remember">
                    <label for="remember">
                        <?= _l('admin_auth_login_remember_me'); ?></label>
                </div>
            </div>

            <div class="tw-mt-6">
                <button type="submit" class="btn btn-primary btn-block tw-font-semibold tw-py-2">
                    <?= _l('admin_auth_login_button'); ?>
                </button>
            </div>

            <?php hooks()->do_action('before_admin_login_form_close'); ?>

            <?= form_close(); ?>
        </div>

        <?php if (!empty($dev_login_switcher_enabled)) { ?>
        <div class="tw-bg-white tw-mx-2 sm:tw-mx-6 tw-mt-6 tw-py-6 tw-px-6 sm:tw-px-8 tw-shadow-sm tw-rounded-lg tw-border tw-border-solid tw-border-amber-400/40">
            <div class="tw-flex tw-items-start tw-justify-between tw-gap-4 tw-mb-4">
                <div>
                    <h2 class="tw-text-base tw-font-semibold tw-text-neutral-900 tw-mb-1">Development Account Switcher</h2>
                    <p class="tw-text-sm tw-text-neutral-600 tw-mb-0">
                        Dev-only helper for end-to-end testing. Pick a seeded staff account by program, office, or division and autofill the normal admin login form.
                    </p>
                </div>
                <span class="label label-warning tw-whitespace-nowrap">Dev only</span>
            </div>

            <div class="alert alert-info tw-mb-4">
                <strong>Shared test password:</strong>
                <code><?= html_escape($dev_login_shared_password); ?></code>
            </div>

            <?= form_open(admin_url('authentication/reset_test_data'), ['onsubmit' => "return confirm('Reset seeded demo and mock PPMP/PR test data and delete their related uploaded files? This is for development only.');", 'class' => 'tw-mb-4']); ?>
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="fa fa-refresh"></i> Reset Test Data
                </button>
                <span class="text-muted tw-ml-2">Clears demo/mock PPMP and PR records plus related test uploads.</span>
            <?= form_close(); ?>

            <div class="tw-flex tw-flex-wrap tw-gap-3 tw-mb-4">
                <?= form_open(admin_url('authentication/clear_all_procurement_request_data'), ['onsubmit' => "return confirm('Clear ALL PPMP and PR requests and delete their related attachments? This is a full development wipe and cannot be undone.');", 'class' => 'tw-mb-0']); ?>
                    <button type="submit" class="btn btn-danger btn-sm">
                        <i class="fa fa-trash"></i> Clear All PPMP / PR Data
                    </button>
                <?= form_close(); ?>

                <?= form_open(admin_url('authentication/generate_development_cse_ppmp_requests'), ['onsubmit' => "return confirm('Generate 30 development CSE PPMP requests with the configured budget and requestor-role mix?');", 'class' => 'tw-mb-0']); ?>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa fa-cubes"></i> Generate 30 CSE PPMP Requests
                    </button>
                <?= form_close(); ?>

                <?= form_open(admin_url('authentication/generate_development_supplemental_ppmp_requests'), ['onsubmit' => "return confirm('Generate 30 development supplemental PPMP requests with the configured budget and requestor-role mix?');", 'class' => 'tw-mb-0']); ?>
                    <button type="submit" class="btn btn-success btn-sm">
                        <i class="fa fa-plus-square"></i> Generate 30 Supplemental PPMP Requests
                    </button>
                <?= form_close(); ?>
            </div>

            <div class="alert alert-warning tw-mb-4">
                <strong>Seeder mix:</strong> each 30-request batch uses 5 requests below 1k, 10 requests between 10k and 50k, and 15 requests above 200k, distributed across 5 programs and requestor role buckets.
            </div>

            <div class="row tw-mb-4">
                <div class="col-md-4 tw-mb-3 md:tw-mb-0">
                    <label for="dev-program-filter" class="control-label tw-text-xs tw-uppercase tw-tracking-wide tw-text-neutral-500">Program</label>
                    <select id="dev-program-filter" class="form-control">
                        <option value="">All programs</option>
                        <?php foreach ($dev_login_programs as $program) { ?>
                        <option value="<?= html_escape($program); ?>"><?= html_escape($program); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4 tw-mb-3 md:tw-mb-0">
                    <label for="dev-office-filter" class="control-label tw-text-xs tw-uppercase tw-tracking-wide tw-text-neutral-500">Office</label>
                    <select id="dev-office-filter" class="form-control">
                        <option value="">All offices</option>
                        <?php foreach ($dev_login_offices as $office) { ?>
                        <option value="<?= html_escape($office); ?>"><?= html_escape($office); ?></option>
                        <?php } ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="dev-division-filter" class="control-label tw-text-xs tw-uppercase tw-tracking-wide tw-text-neutral-500">Division</label>
                    <select id="dev-division-filter" class="form-control">
                        <option value="">All divisions</option>
                        <?php foreach ($dev_login_divisions as $division) { ?>
                        <option value="<?= html_escape($division); ?>"><?= html_escape($division); ?></option>
                        <?php } ?>
                    </select>
                </div>
            </div>

            <div id="dev-login-empty" class="alert alert-warning tw-mb-4 tw-hidden">
                No seeded dev account matches the current program, office, and division filters.
            </div>

            <div id="dev-login-account-list" class="tw-space-y-3" style="max-height: 360px; overflow-y: auto;">
                <?php foreach ($dev_login_accounts as $account) { ?>
                <?php
                $programs = !empty($account['program_names']) ? implode(', ', $account['program_names']) : 'Unassigned';
                $offices = !empty($account['office_names']) ? implode(', ', $account['office_names']) : 'No office';
                $divisions = !empty($account['division_names']) ? implode(', ', $account['division_names']) : 'No division';
                ?>
                <div
                    class="dev-login-account tw-rounded-lg tw-border tw-border-neutral-200 tw-bg-neutral-50 tw-p-4"
                    data-program="<?= html_escape($account['program_label']); ?>"
                    data-office="<?= html_escape($account['office_label']); ?>"
                    data-division="<?= html_escape($account['division_label']); ?>"
                    data-email="<?= html_escape($account['email']); ?>"
                    data-password="<?= html_escape($dev_login_shared_password); ?>">
                    <div class="tw-flex tw-items-start tw-justify-between tw-gap-4">
                        <div class="tw-min-w-0">
                            <div class="tw-flex tw-items-center tw-gap-2 tw-flex-wrap">
                                <strong class="tw-text-neutral-900"><?= html_escape($account['name']); ?></strong>
                                <?php if (!empty($account['title'])) { ?>
                                <span class="label label-default"><?= html_escape($account['title']); ?></span>
                                <?php } ?>
                                <?php if (empty($account['supports_quick_fill'])) { ?>
                                <span class="label label-warning">2FA enabled</span>
                                <?php } ?>
                            </div>
                            <div class="tw-text-sm tw-text-neutral-600 tw-mt-1"><?= html_escape($account['email']); ?></div>
                            <div class="tw-text-xs tw-text-neutral-500 tw-mt-2">
                                <div><strong>Program:</strong> <?= html_escape($programs); ?></div>
                                <div><strong>Office:</strong> <?= html_escape($offices); ?></div>
                                <div><strong>Division:</strong> <?= html_escape($divisions); ?></div>
                            </div>
                        </div>
                        <div class="tw-flex-shrink-0 tw-self-center">
                            <?php if (!empty($account['supports_quick_fill'])) { ?>
                            <button type="button" class="btn btn-default btn-sm dev-login-fill">Use Account</button>
                            <?php } else { ?>
                            <button type="button" class="btn btn-default btn-sm" disabled>Enter 2FA Manually</button>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
        <?php } ?>
    </div>

    <?php if (!empty($dev_login_switcher_enabled)) { ?>
    <script>
        (function() {
            var programFilter = document.getElementById('dev-program-filter');
            var officeFilter = document.getElementById('dev-office-filter');
            var divisionFilter = document.getElementById('dev-division-filter');
            var emptyState = document.getElementById('dev-login-empty');
            var accountNodes = Array.prototype.slice.call(document.querySelectorAll('.dev-login-account'));
            var emailInput = document.getElementById('email');
            var passwordInput = document.getElementById('password');

            function applyFilters() {
                var programValue = (programFilter && programFilter.value) || '';
                var officeValue = (officeFilter && officeFilter.value) || '';
                var divisionValue = (divisionFilter && divisionFilter.value) || '';
                var visibleCount = 0;

                accountNodes.forEach(function(node) {
                    var matches = (!programValue || node.getAttribute('data-program') === programValue)
                        && (!officeValue || node.getAttribute('data-office') === officeValue)
                        && (!divisionValue || node.getAttribute('data-division') === divisionValue);

                    node.style.display = matches ? '' : 'none';
                    if (matches) {
                        visibleCount++;
                    }
                });

                if (emptyState) {
                    emptyState.classList.toggle('tw-hidden', visibleCount > 0);
                }
            }

            [programFilter, officeFilter, divisionFilter].forEach(function(filterNode) {
                if (filterNode) {
                    filterNode.addEventListener('change', applyFilters);
                }
            });

            accountNodes.forEach(function(node) {
                var button = node.querySelector('.dev-login-fill');
                if (!button) {
                    return;
                }

                button.addEventListener('click', function() {
                    if (emailInput) {
                        emailInput.value = node.getAttribute('data-email') || '';
                    }
                    if (passwordInput) {
                        passwordInput.value = node.getAttribute('data-password') || '';
                    }
                    if (emailInput) {
                        emailInput.focus();
                    }
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                });
            });

            applyFilters();
        })();
    </script>
    <?php } ?>
</body>

</html>
