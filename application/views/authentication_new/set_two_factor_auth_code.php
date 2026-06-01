<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $this->load->view('authentication_new/includes/head.php'); ?>

<body class="authentication authentication-v2 two-factor-authentication-code-v2">
    <div class="auth-shell">
        <div class="auth-layout">
            <section class="auth-hero">
                <div class="company-logo"><?php get_dark_company_logo(); ?></div>
                <div class="auth-badge">Two-Factor Verification</div>
                <h1><?= _l('admin_two_factor_auth_heading'); ?></h1>
                <p>Enter the code from your email or authenticator app to complete the version 2 sign-in process.</p>
            </section>

            <main class="auth-main">
                <div class="auth-card">
                    <div class="auth-kicker"><i class="fa fa-mobile"></i></div>
                    <h1><?= _l('two_factor_authentication'); ?></h1>
                    <p class="lead"><?= _l('admin_two_factor_auth_heading'); ?></p>

                    <?= form_open($this->uri->uri_string()); ?>
                    <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>
                    <?php $this->load->view('authentication/includes/alerts'); ?>
                    <?= render_input('code', 'two_factor_authentication_code'); ?>
                    <div class="form-group">
                        <a href="<?= admin_url('authentication/2'); ?>"><?= _l('back_to_login'); ?></a>
                    </div>
                    <button type="submit" class="btn btn-primary btn-block"><?= _l('confirm'); ?></button>
                    <?= form_close(); ?>
                </div>
            </main>
        </div>
    </div>
</body>

</html>
