<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('authentication_new/includes/head.php'); ?>

<body class="authentication authentication-v2 set-password-v2">
    <div class="auth-shell">
        <div class="auth-layout">
            <section class="auth-hero">
                <div class="company-logo"><?php get_dark_company_logo(); ?></div>
                <div class="auth-badge">Set Password</div>
                <h1><?= _l('admin_auth_set_password_heading'); ?></h1>
                <p>Finish preparing your staff account by setting a password for the version 2 admin login.</p>
            </section>

            <main class="auth-main">
                <div class="auth-card">
                    <div class="auth-kicker"><i class="fa fa-shield"></i></div>
                    <h1><?= _l('admin_auth_set_password_heading'); ?></h1>
                    <p class="lead">Set your new password and continue to the updated admin authentication flow.</p>

                    <?= form_open($this->uri->uri_string()); ?>
                    <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>
                    <?php $this->load->view('authentication/includes/alerts'); ?>
                    <?= render_input('password', 'admin_auth_set_password', '', 'password'); ?>
                    <?= render_input('passwordr', 'admin_auth_set_password_repeat', '', 'password'); ?>
                    <button type="submit" class="btn btn-primary btn-block"><?= _l('admin_auth_set_password_heading'); ?></button>
                    <?= form_close(); ?>
                </div>
            </main>
        </div>
    </div>
</body>

</html>
