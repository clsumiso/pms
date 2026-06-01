<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$loginThemeColor = get_option('admin_login_theme_color');
$loginButtonColor = get_option('admin_login_button_color');
$loginBackgroundImage = get_option('admin_login_background_image');

if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $loginThemeColor)) {
    $loginThemeColor = '#74893c';
}

if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) $loginButtonColor)) {
    $loginButtonColor = '#5f6f2a';
}

$themeRgb = sscanf($loginThemeColor, "#%02x%02x%02x");
$buttonRgb = sscanf($loginButtonColor, "#%02x%02x%02x");
$backgroundUrl = '';

if ($loginBackgroundImage) {
    $backgroundUrl = base_url('uploads/company/' . $loginBackgroundImage);
}
?>
<!DOCTYPE html>
<html lang="en" dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no">
    <title><?php echo e(get_option('companyname')); ?> - <?php echo isset($title) ? e($title) : _l('admin_auth_login_heading'); ?></title>
    <?php echo app_compile_css('admin-auth'); ?>
    <style>
        :root {
            --olive-900: #49571f;
            --olive-800: <?php echo html_escape($loginButtonColor); ?>;
            --olive-700: <?php echo html_escape($loginThemeColor); ?>;
            --olive-200: #dfe6c5;
            --cream-050: #fbf8ef;
            --cream-100: #f5efe0;
            --cream-200: #ebe3cf;
            --text-900: #252218;
            --text-700: #5f5a4b;
            --text-500: #827b69;
            --border-soft: rgba(88, 78, 47, 0.12);
            --shadow-soft: 0 18px 70px rgba(79, 70, 41, 0.12);
            --shadow-card: 0 10px 30px rgba(79, 70, 41, 0.08);
            --theme-rgb: <?php echo (int) $themeRgb[0]; ?>, <?php echo (int) $themeRgb[1]; ?>, <?php echo (int) $themeRgb[2]; ?>;
            --button-rgb: <?php echo (int) $buttonRgb[0]; ?>, <?php echo (int) $buttonRgb[1]; ?>, <?php echo (int) $buttonRgb[2]; ?>;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
            padding: 0;
            font-size: 16px;
            background:
                <?php if ($backgroundUrl !== '') { ?>
                linear-gradient(180deg, rgba(249, 246, 236, 0.76), rgba(241, 234, 217, 0.8)),
                url('<?php echo html_escape($backgroundUrl); ?>') center/cover fixed no-repeat,
                <?php } ?>
                radial-gradient(circle at top left, rgba(117, 137, 60, 0.16), transparent 24%),
                linear-gradient(180deg, #f9f6ec 0%, #f1ead9 100%);
            color: var(--text-900);
            font-family: "Inter", sans-serif;
        }

        body > * {
            font-size: 14px;
        }

        .auth-shell {
            min-height: 100vh;
            padding: 22px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-layout {
            width: 100%;
            max-width: 1620px;
            min-height: min(92vh, 920px);
            display: grid;
            grid-template-columns: minmax(320px, 1.2fr) minmax(360px, 0.76fr) minmax(300px, 0.9fr);
            border: 1px solid var(--border-soft);
            border-radius: 30px;
            overflow: hidden;
            box-shadow: var(--shadow-soft);
            background: rgba(255, 252, 245, 0.92);
            backdrop-filter: blur(8px);
        }

        .auth-hero,
        .auth-main,
        .auth-announcements {
            position: relative;
        }

        .auth-hero {
            padding: 34px 38px 32px;
            background:
                <?php if ($backgroundUrl !== '') { ?>
                linear-gradient(180deg, rgba(252, 250, 243, 0.62), rgba(245, 239, 223, 0.72)),
                url('<?php echo html_escape($backgroundUrl); ?>') center/cover no-repeat,
                <?php } ?>
                linear-gradient(180deg, rgba(252, 250, 243, 0.28), rgba(245, 239, 223, 0.42)),
                radial-gradient(circle at bottom left, rgba(116, 137, 60, 0.18), transparent 32%),
                linear-gradient(180deg, #f7f2e3 0%, #ebe2cb 100%);
        }

        .auth-hero::before {
            content: "";
            position: absolute;
            inset: 0;
            background:
                radial-gradient(circle at 18% 82%, rgba(119, 138, 75, 0.28), transparent 18%),
                radial-gradient(circle at 74% 28%, rgba(125, 144, 78, 0.24), transparent 16%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.22), rgba(255, 255, 255, 0));
            pointer-events: none;
        }

        .auth-hero::after {
            content: "";
            position: absolute;
            top: 68px;
            right: 34px;
            width: 280px;
            height: 180px;
            background:
                radial-gradient(circle at 18% 24%, rgba(111, 129, 61, 0.72) 0 8px, transparent 10px),
                radial-gradient(circle at 32% 36%, rgba(111, 129, 61, 0.68) 0 8px, transparent 10px),
                radial-gradient(circle at 46% 48%, rgba(111, 129, 61, 0.65) 0 8px, transparent 10px),
                radial-gradient(circle at 60% 58%, rgba(111, 129, 61, 0.62) 0 8px, transparent 10px),
                radial-gradient(circle at 74% 66%, rgba(111, 129, 61, 0.6) 0 8px, transparent 10px),
                linear-gradient(115deg, transparent 0 42%, rgba(111, 129, 61, 0.5) 43% 45%, transparent 46% 100%);
            opacity: 0.58;
            transform: rotate(8deg);
            pointer-events: none;
        }

        .auth-hero-inner,
        .auth-main-inner,
        .auth-announcements-inner {
            position: relative;
            z-index: 1;
            height: 100%;
        }

        .auth-hero-inner {
            display: flex;
            flex-direction: column;
        }

        .company-logo {
            padding: 0;
            margin-bottom: 24px;
        }

        .company-logo img {
            margin: 0;
            max-width: 210px;
        }

        .auth-brand-subtitle {
            margin-top: -12px;
            color: var(--text-700);
            font-size: 18px;
            font-weight: 500;
        }

        .auth-security-badge {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 26px 0 22px;
            padding: 10px 16px;
            border-radius: 999px;
            background: rgba(255, 252, 245, 0.7);
            border: 1px solid rgba(98, 113, 45, 0.16);
            color: var(--olive-700);
            font-weight: 600;
            width: fit-content;
            box-shadow: 0 8px 18px rgba(var(--theme-rgb), 0.12);
        }

        .auth-welcome-title {
            margin: 0 0 16px;
            font-size: clamp(50px, 4vw, 68px);
            line-height: 0.95;
            letter-spacing: -0.05em;
            font-weight: 700;
            color: var(--text-900);
            max-width: 520px;
        }

        .auth-welcome-title .olive {
            display: block;
            color: var(--olive-800);
        }

        .auth-welcome-copy {
            margin: 0;
            max-width: 520px;
            color: var(--text-700);
            font-size: 18px;
            line-height: 1.7;
        }

        .auth-welcome-line {
            width: 76px;
            height: 4px;
            border-radius: 999px;
            margin: 22px 0 26px;
            background: linear-gradient(90deg, var(--olive-800), rgba(116, 137, 60, 0.2));
        }

        .auth-landscape {
            margin-top: auto;
            height: 280px;
            border-radius: 26px;
            background:
                radial-gradient(circle at 72% 28%, rgba(255, 248, 219, 0.6), transparent 20%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.16), rgba(255, 255, 255, 0)),
                linear-gradient(180deg, rgba(173, 190, 126, 0.1), rgba(110, 126, 64, 0.1));
            position: relative;
            overflow: hidden;
        }

        .auth-landscape::before,
        .auth-landscape::after {
            content: "";
            position: absolute;
            inset: auto -6% -32% -6%;
            border-radius: 50% 50% 0 0;
        }

        .auth-landscape::before {
            height: 72%;
            background:
                radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1), transparent 18%),
                linear-gradient(180deg, rgba(186, 199, 145, 0.86), rgba(154, 172, 110, 0.92));
            transform: scaleX(1.05);
        }

        .auth-landscape::after {
            height: 48%;
            background: linear-gradient(180deg, rgba(93, 110, 47, 0.9), rgba(71, 88, 29, 0.98));
        }

        .auth-bird {
            position: absolute;
            top: 86px;
            left: 52%;
            width: 28px;
            height: 10px;
            border-top: 2px solid rgba(133, 114, 68, 0.72);
            border-radius: 50% 50% 0 0;
            transform: rotate(-8deg);
        }

        .auth-bird::after {
            content: "";
            position: absolute;
            left: 18px;
            top: -3px;
            width: 20px;
            height: 8px;
            border-top: 2px solid rgba(133, 114, 68, 0.72);
            border-radius: 50% 50% 0 0;
            transform: rotate(16deg);
        }

        .auth-banner-card {
            position: absolute;
            left: 20px;
            right: 20px;
            bottom: 18px;
            padding: 18px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 18px;
            border-radius: 24px;
            background: rgba(61, 77, 19, 0.88);
            color: #f8f6ef;
            box-shadow: 0 18px 34px rgba(55, 69, 17, 0.26);
        }

        .auth-banner-card-title {
            margin: 0 0 6px;
            color: inherit;
            font-size: 24px;
            font-weight: 600;
        }

        .auth-banner-card-copy {
            margin: 0;
            color: rgba(248, 246, 239, 0.84);
            line-height: 1.6;
        }

        .auth-banner-manage {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-width: 160px;
            min-height: 52px;
            padding: 12px 18px;
            border-radius: 16px;
            color: #f8f6ef;
            border: 1px dashed rgba(248, 246, 239, 0.38);
            background: rgba(255, 255, 255, 0.08);
            font-weight: 600;
        }

        .auth-main {
            padding: 34px 26px;
            background: rgba(255, 255, 255, 0.72);
            border-left: 1px solid var(--border-soft);
            border-right: 1px solid var(--border-soft);
        }

        .auth-main-inner {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .auth-login-card {
            width: 100%;
            max-width: 420px;
            padding: 20px 6px;
        }

        .auth-form-icon {
            width: 66px;
            height: 66px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 999px;
            background: linear-gradient(180deg, var(--olive-800), var(--olive-900));
            color: #fff;
            font-size: 27px;
            box-shadow: 0 14px 28px rgba(var(--button-rgb), 0.22);
            margin-bottom: 26px;
        }

        .auth-form-title {
            margin: 0 0 8px;
            color: var(--text-900);
            font-size: 46px;
            line-height: 1.02;
            letter-spacing: -0.05em;
            font-weight: 700;
        }

        .auth-form-subtitle {
            margin: 0 0 30px;
            color: var(--text-700);
            font-size: 18px;
            line-height: 1.6;
        }

        .auth-login-card .form-group {
            margin-bottom: 20px;
        }

        .auth-login-card .control-label {
            margin-bottom: 8px;
            color: var(--text-900);
            font-weight: 600;
        }

        .auth-login-card .form-control {
            height: 52px;
            border-radius: 14px;
            border-color: rgba(88, 78, 47, 0.16);
            box-shadow: none;
            padding: 12px 16px;
            background: rgba(255, 255, 255, 0.9);
        }

        .auth-login-card .form-control:focus {
            border-color: rgba(95, 111, 42, 0.46);
            box-shadow: 0 0 0 4px rgba(var(--button-rgb), 0.12);
        }

        .auth-login-card .checkbox label,
        .auth-login-card .text-muted {
            color: var(--text-700);
        }

        .auth-inline-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            margin: 4px 0 16px;
        }

        .auth-inline-actions a,
        .auth-login-card a {
            color: var(--olive-700);
            font-weight: 600;
        }

        .auth-signin-btn {
            width: 100%;
            min-height: 54px;
            border-radius: 14px;
            border: 0;
            background: linear-gradient(180deg, var(--olive-800), var(--olive-700));
            color: #fff;
            font-size: 16px;
            font-weight: 700;
            box-shadow: 0 16px 28px rgba(var(--button-rgb), 0.24);
        }

        .auth-divider {
            display: flex;
            align-items: center;
            gap: 14px;
            margin: 26px 0 18px;
            color: var(--text-500);
        }

        .auth-divider::before,
        .auth-divider::after {
            content: "";
            flex: 1;
            height: 1px;
            background: rgba(88, 78, 47, 0.12);
        }

        .auth-sso-btn {
            width: 100%;
            min-height: 50px;
            border-radius: 14px;
            border: 1px solid rgba(88, 78, 47, 0.14);
            background: #fff;
            color: var(--text-900);
            font-weight: 600;
        }

        .auth-support-links {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 16px;
            margin-top: 28px;
            color: var(--text-700);
        }

        .auth-support-links a,
        .auth-support-links span {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--olive-700);
            font-weight: 600;
        }

        .auth-announcements {
            padding: 34px 26px;
            background: linear-gradient(180deg, rgba(255, 254, 251, 0.88), rgba(249, 245, 236, 0.9));
        }

        .auth-announcements-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 24px;
        }

        .auth-announcements-title-wrap {
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }

        .auth-announcements-icon {
            width: 54px;
            height: 54px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(var(--theme-rgb), 0.1);
            color: var(--olive-700);
            font-size: 22px;
        }

        .auth-announcements-heading {
            margin: 0 0 4px;
            color: var(--text-900);
            font-size: 36px;
            line-height: 1;
            letter-spacing: -0.04em;
            font-weight: 700;
        }

        .auth-announcements-subtitle {
            margin: 0;
            color: var(--text-700);
            font-size: 16px;
        }

        .auth-view-all {
            color: var(--olive-800);
            font-weight: 700;
            white-space: nowrap;
            margin-top: 10px;
        }

        .auth-announcement-list {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        .auth-announcement-card {
            border-radius: 22px;
            border: 1px solid rgba(88, 78, 47, 0.12);
            background: rgba(255, 255, 255, 0.94);
            box-shadow: var(--shadow-card);
            padding: 20px 18px;
        }

        .auth-announcement-card-inner {
            display: grid;
            grid-template-columns: 58px minmax(0, 1fr);
            gap: 16px;
        }

        .auth-announcement-card-icon {
            width: 58px;
            height: 58px;
            border-radius: 18px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: rgba(var(--theme-rgb), 0.1);
            color: var(--olive-700);
            font-size: 24px;
        }

        .auth-announcement-badge {
            display: inline-flex;
            align-items: center;
            min-height: 24px;
            padding: 4px 10px;
            border-radius: 999px;
            background: rgba(var(--theme-rgb), 0.12);
            color: var(--olive-700);
            font-size: 12px;
            font-weight: 700;
        }

        .auth-announcement-title {
            margin: 10px 0 8px;
            color: var(--text-900);
            font-size: 18px;
            line-height: 1.35;
            font-weight: 700;
        }

        .auth-announcement-copy {
            margin: 0;
            color: var(--text-700);
            line-height: 1.65;
        }

        .auth-announcement-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 14px;
            color: var(--text-500);
            font-size: 13px;
        }

        .auth-announcement-meta span {
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .auth-announcement-empty,
        .auth-announcements-note {
            border-radius: 18px;
            background: rgba(var(--theme-rgb), 0.08);
            color: var(--text-700);
            padding: 18px 18px;
            line-height: 1.6;
        }

        .auth-announcements-note {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin-top: 18px;
        }

        .auth-announcements-note i {
            color: var(--olive-700);
            margin-top: 2px;
        }

        .auth-dev-card {
            margin-top: 24px;
            padding: 20px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.92);
            border: 1px solid rgba(88, 78, 47, 0.12);
            box-shadow: var(--shadow-card);
        }

        .auth-dev-card h2 {
            margin-top: 0;
            font-size: 18px;
            font-weight: 700;
            color: var(--text-900);
        }

        @media screen and (max-width: 1380px) {
            .auth-layout {
                grid-template-columns: minmax(300px, 1fr) minmax(340px, 0.8fr);
            }

            .auth-announcements {
                grid-column: 1 / -1;
                border-top: 1px solid var(--border-soft);
            }

            .auth-main {
                border-right: 0;
            }
        }

        @media screen and (max-width: 991px) {
            .auth-shell {
                padding: 12px;
                align-items: stretch;
            }

            .auth-layout {
                min-height: 0;
                grid-template-columns: 1fr;
                border-radius: 22px;
            }

            .auth-main,
            .auth-announcements {
                border-left: 0;
                border-right: 0;
            }

            .auth-main {
                border-top: 1px solid var(--border-soft);
            }

            .auth-announcements {
                border-top: 1px solid var(--border-soft);
            }

            .auth-hero,
            .auth-main,
            .auth-announcements {
                padding: 22px 18px;
            }

            .auth-welcome-title {
                font-size: 42px;
            }

            .auth-form-title,
            .auth-announcements-heading {
                font-size: 32px;
            }

            .auth-landscape {
                height: 250px;
            }

            .auth-banner-card {
                position: relative;
                left: auto;
                right: auto;
                bottom: auto;
                margin-top: 18px;
                flex-direction: column;
                align-items: flex-start;
            }
        }

        @media screen and (max-width: 575px) {
            .auth-brand-subtitle {
                font-size: 16px;
            }

            .auth-welcome-title {
                font-size: 34px;
            }

            .auth-welcome-copy,
            .auth-form-subtitle {
                font-size: 15px;
            }

            .auth-form-title,
            .auth-announcements-heading {
                font-size: 28px;
            }

            .auth-announcement-card-inner {
                grid-template-columns: 1fr;
            }

            .auth-announcement-card-icon {
                width: 50px;
                height: 50px;
            }

            .auth-login-card {
                max-width: 100%;
                padding: 6px 0;
            }
        }

        @media screen and (max-height: 575px),
        screen and (min-width: 992px) and (max-width: 1199px) {
            #rc-imageselect,
            .g-recaptcha {
                transform: scale(0.83);
                -webkit-transform: scale(0.83);
                transform-origin: 0 0;
                -webkit-transform-origin: 0 0;
            }
        }
    </style>
    <?php if (show_recaptcha()) { ?>
    <script src="https://www.google.com/recaptcha/api.js"></script>
    <?php } ?>
    <?php if (file_exists(FCPATH . 'assets/css/custom.css')) { ?>
    <link href="<?php echo base_url('assets/css/custom.css'); ?>" rel="stylesheet" id="custom-css">
    <?php } ?>
    <?php hooks()->do_action('app_admin_authentication_head'); ?>
</head>
