<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('authentication_new/includes/head.php'); ?>

<body class="authentication authentication-v2 forgot-password-v2">
    <div class="auth-shell">
        <div class="auth-layout">
            <section class="auth-hero">
                <div class="company-logo"><?php get_dark_company_logo(); ?></div>
                <div class="auth-badge">Password Recovery</div>
                <h1><?= _l('admin_auth_forgot_password_heading'); ?></h1>
                <p>Enter your staff email address and we will send a version 2 password reset link.</p>
            </section>

            <main class="auth-main">
                <div class="auth-card">
                    <div class="auth-kicker"><i class="fa fa-envelope-open"></i></div>
                    <h1><?= _l('admin_auth_forgot_password_heading'); ?></h1>
                    <p class="lead">Use your registered admin email address to continue.</p>

                    <?= form_open($this->uri->uri_string()); ?>
                    <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>
                    <?php $this->load->view('authentication/includes/alerts'); ?>
                    <?= render_input('email', 'admin_auth_forgot_password_email', set_value('email'), 'email'); ?>
                    <button type="submit" class="btn btn-primary btn-block"><?= _l('admin_auth_forgot_password_button'); ?></button>
                    <?= form_close(); ?>

                    <div class="auth-helper-links">
                        <a href="<?= admin_url('authentication/2'); ?>"><?= _l('back_to_login'); ?></a>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>

</html>
