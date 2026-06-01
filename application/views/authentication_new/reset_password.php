<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('authentication_new/includes/head.php'); ?>

<body class="authentication authentication-v2 reset-password-v2">
    <div class="auth-shell">
        <div class="auth-layout">
            <section class="auth-hero">
                <div class="company-logo"><?php get_dark_company_logo(); ?></div>
                <div class="auth-badge">Reset Password</div>
                <h1><?= _l('admin_auth_reset_password_heading'); ?></h1>
                <p>Create a new password for your staff account and continue through the version 2 admin sign-in flow.</p>
            </section>

            <main class="auth-main">
                <div class="auth-card">
                    <div class="auth-kicker"><i class="fa fa-key"></i></div>
                    <h1><?= _l('admin_auth_reset_password_heading'); ?></h1>
                    <p class="lead">Choose a strong password and confirm it below.</p>

                    <?= form_open($this->uri->uri_string()); ?>
                    <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>
                    <?php $this->load->view('authentication/includes/alerts'); ?>
                    <?= render_input('password', 'admin_auth_reset_password', '', 'password'); ?>
                    <?= render_input('passwordr', 'admin_auth_reset_password_repeat', '', 'password'); ?>
                    <button type="submit" class="btn btn-primary btn-block"><?= _l('auth_reset_password_submit'); ?></button>
                    <?= form_close(); ?>
                </div>
            </main>
        </div>
    </div>
</body>

</html>
