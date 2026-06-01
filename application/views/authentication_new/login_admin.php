<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$welcomeTitle = trim((string) (get_option('admin_login_welcome_title') ?: 'Welcome to OliveCore'));
$welcomeSubmessage = trim((string) (get_option('admin_login_welcome_submessage') ?: 'Your centralized platform for operations, insights, collaboration, and administrator-managed access.'));
$welcomeSlogan = trim((string) (get_option('admin_login_slogan') ?: 'Secure. Reliable. Built for Enterprise.'));
$welcomeTitleParts = preg_split('/\s+/', $welcomeTitle);
$welcomeAccent = '';
$welcomePrefix = $welcomeTitle;

if (!empty($welcomeTitleParts) && count($welcomeTitleParts) > 1) {
    $welcomeAccent = array_pop($welcomeTitleParts);
    $welcomePrefix = implode(' ', $welcomeTitleParts);
}

$announcementTypeMeta = function ($announcement) {
    $title = strtolower(trim((string) ($announcement['name'] ?? '')));
    $message = strtolower(strip_tags((string) ($announcement['message'] ?? '')));
    $haystack = $title . ' ' . $message;

    if (strpos($haystack, 'maintenance') !== false) {
        return ['label' => 'Scheduled Maintenance', 'icon' => 'fa fa-cog'];
    }
    if (strpos($haystack, 'password') !== false || strpos($haystack, 'security') !== false || strpos($haystack, 'policy') !== false) {
        return ['label' => 'Security Update', 'icon' => 'fa fa-lock'];
    }
    if (strpos($haystack, 'report') !== false || strpos($haystack, 'feature') !== false || strpos($haystack, 'new') !== false) {
        return ['label' => 'New Feature', 'icon' => 'fa fa-bar-chart'];
    }

    return ['label' => 'System Update', 'icon' => 'fa fa-bullhorn'];
};
?>
<?php $this->load->view('authentication_new/includes/head.php'); ?>

<body class="authentication authentication-v2 login_admin_v2">
    <div class="auth-shell">
        <div class="auth-layout">
            <section class="auth-hero">
                <div class="auth-hero-inner">
                    <div class="company-logo">
                        <?php get_dark_company_logo(); ?>
                    </div>
                    <div class="auth-brand-subtitle">Enterprise Suite</div>

                    <div class="auth-security-badge">
                        <i class="fa fa-shield"></i>
                        <span><?= html_escape($welcomeSlogan); ?></span>
                    </div>

                    <h1 class="auth-welcome-title">
                        <?= html_escape($welcomePrefix); ?>
                        <?php if ($welcomeAccent !== '') { ?>
                        <span class="olive"><?= html_escape($welcomeAccent); ?></span>
                        <?php } ?>
                    </h1>

                    <p class="auth-welcome-copy">
                        <?= html_escape($welcomeSubmessage); ?>
                    </p>

                    <div class="auth-welcome-line"></div>

                    <div class="auth-landscape" aria-hidden="true">
                        <div class="auth-bird"></div>
                        <div class="auth-banner-card">
                            <div>
                                <h2 class="auth-banner-card-title">Administrator Background Image</h2>
                                <p class="auth-banner-card-copy">
                                    This banner area is managed by administrators. Upload images, set messages, and make it your own.
                                </p>
                            </div>
                            <span class="auth-banner-manage">
                                <i class="fa fa-cog"></i>
                                Manage Banner
                            </span>
                        </div>
                    </div>
                </div>
            </section>

            <main class="auth-main">
                <div class="auth-main-inner">
                    <div class="auth-login-card">
                        <div class="auth-form-icon">
                            <i class="fa fa-lock"></i>
                        </div>

                        <h1 class="auth-form-title">Sign in to your account</h1>
                        <p class="auth-form-subtitle">Access your dashboard and applications</p>

                        <?php $this->load->view('authentication/includes/alerts'); ?>
                        <?= validation_errors('<div class="alert alert-danger text-center">', '</div>'); ?>

                        <?= form_open($this->uri->uri_string()); ?>
                        <?php hooks()->do_action('after_admin_login_form_start'); ?>

                        <div class="form-group">
                            <label for="email" class="control-label"><?= _l('admin_auth_login_email'); ?></label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your work email" autofocus="1">
                        </div>

                        <div class="form-group">
                            <label for="password" class="control-label"><?= _l('admin_auth_login_password'); ?></label>
                            <input type="password" id="password" name="password" class="form-control" placeholder="Enter your password">
                        </div>

                        <?php if (show_recaptcha()) { ?>
                        <div class="g-recaptcha tw-mb-4" data-sitekey="<?= get_option('recaptcha_site_key'); ?>"></div>
                        <?php } ?>

                        <div class="auth-inline-actions">
                            <div class="checkbox checkbox-inline">
                                <input type="checkbox" id="remember" name="remember">
                                <label for="remember"><?= _l('admin_auth_login_remember_me'); ?></label>
                            </div>
                            <a href="<?= admin_url('authentication/2/forgot_password'); ?>"><?= _l('admin_auth_login_fp'); ?></a>
                        </div>

                        <button type="submit" class="auth-signin-btn"><?= _l('admin_auth_login_button'); ?></button>

                        <?php hooks()->do_action('before_admin_login_form_close'); ?>
                        <?= form_close(); ?>

                        <div class="auth-divider">or</div>

                        <button type="button" class="auth-sso-btn" disabled title="SSO is not configured yet for this login page.">
                            <i class="fa fa-shield"></i>
                            Sign in with SSO
                        </button>

                        <div class="auth-support-links">
                            <span><i class="fa fa-life-ring"></i> Need help?</span>
                            <a href="javascript:void(0)"><i class="fa fa-question-circle"></i> Help Center</a>
                            <a href="javascript:void(0)"><i class="fa fa-headphones"></i> Contact Support</a>
                        </div>

                        <div class="auth-support-links tw-mt-3">
                            <a href="<?= admin_url('authentication'); ?>"><i class="fa fa-exchange"></i> Switch to version 1</a>
                        </div>
                    </div>
                </div>
            </main>

            <aside class="auth-announcements">
                <div class="auth-announcements-inner">
                    <div class="auth-announcements-header">
                        <div class="auth-announcements-title-wrap">
                            <div class="auth-announcements-icon">
                                <i class="fa fa-bullhorn"></i>
                            </div>
                            <div>
                                <h2 class="auth-announcements-heading">Announcements</h2>
                                <p class="auth-announcements-subtitle">Stay informed with the latest updates.</p>
                            </div>
                        </div>
                        <a href="javascript:void(0)" class="auth-view-all" title="A public announcements page is not implemented yet.">View all</a>
                    </div>

                    <?php if (!empty($login_v2_announcements)) { ?>
                    <div class="auth-announcement-list">
                        <?php foreach ($login_v2_announcements as $announcement) { ?>
                        <?php
                        $meta = $announcementTypeMeta($announcement);
                        $message = trim(strip_tags((string) ($announcement['message'] ?? '')));
                        $excerpt = mb_strlen($message) > 150 ? mb_substr($message, 0, 150) . '...' : $message;
                        $author = !empty($announcement['showname']) && !empty($announcement['userid']) ? $announcement['userid'] : 'System Administrator';
                        ?>
                        <div class="auth-announcement-card">
                            <div class="auth-announcement-card-inner">
                                <div class="auth-announcement-card-icon">
                                    <i class="<?= html_escape($meta['icon']); ?>"></i>
                                </div>
                                <div>
                                    <span class="auth-announcement-badge"><?= html_escape($meta['label']); ?></span>
                                    <h3 class="auth-announcement-title"><?= html_escape($announcement['name']); ?></h3>
                                    <p class="auth-announcement-copy"><?= html_escape($excerpt); ?></p>
                                    <div class="auth-announcement-meta">
                                        <span><i class="fa fa-calendar"></i> <?= _d($announcement['dateadded']); ?></span>
                                        <span><i class="fa fa-user-o"></i> <?= html_escape($author); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php } ?>
                    </div>
                    <?php } else { ?>
                    <div class="auth-announcement-empty">
                        No announcements are currently available for staff. Important updates will appear here once published by administrators.
                    </div>
                    <?php } ?>

                    <div class="auth-announcements-note">
                        <i class="fa fa-shield"></i>
                        <div>
                            <strong>Announcements are managed by administrators.</strong><br>
                            Important messages and updates appear here.
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</body>

</html>
