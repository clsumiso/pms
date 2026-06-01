<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="row">
	<div class="col-md-12">
		<?php $company_logo_light = get_option('company_logo'); ?>
		<?php $company_logo_dark  = get_option('company_logo_dark'); ?>
		<?php if ($company_logo_light != '') { ?>
		<div class="row">
			<div class="col-md-9">
				<img src="<?= base_url('uploads/company/' . $company_logo_light); ?>"
					class="img img-responsive">
			</div>
			<?php if (staff_can('delete', 'settings')) { ?>
			<div class="col-md-3 text-right">
				<a href="<?= admin_url('settings/remove_company_logo'); ?>"
					data-toggle="tooltip"
					title="<?= _l('settings_general_company_remove_logo_tooltip'); ?>"
					class="_delete text-danger"><i class="fa fa-remove"></i></a>
			</div>
			<?php } ?>
		</div>
		<div class="clearfix"></div>
		<?php } else { ?>
		<div class="form-group">
			<label for="company_logo"
				class="control-label"><?= _l('company_logo_light'); ?></label>
			<input type="file" name="company_logo" class="form-control" value="" data-toggle="tooltip"
				title="<?= _l('settings_general_company_logo_tooltip'); ?>">
		</div>
		<?php } ?>
		<hr />
		<?php if ($company_logo_dark != '') { ?>
		<div class="row">
			<div class="col-md-9">
				<img src="<?= base_url('uploads/company/' . $company_logo_dark); ?>"
					class="img img-responsive">
			</div>
			<?php if (staff_can('delete', 'settings')) { ?>
			<div class="col-md-3 text-right">
				<a href="<?= admin_url('settings/remove_company_logo/dark'); ?>"
					data-toggle="tooltip"
					title="<?= _l('settings_general_company_remove_logo_tooltip'); ?>"
					class="_delete text-danger"><i class="fa fa-remove"></i></a>
			</div>
			<?php } ?>
		</div>
		<div class="clearfix"></div>
		<?php } else { ?>
		<div class="form-group">
			<label for="company_logo_dark"
				class="control-label"><?= _l('company_logo_dark'); ?></label>
			<input type="file" name="company_logo_dark" class="form-control" value="" data-toggle="tooltip"
				title="<?= _l('settings_general_company_logo_tooltip'); ?>">
		</div>
		<?php } ?>
		<hr />
		<?php $favicon = get_option('favicon'); ?>
		<?php if ($favicon != '') { ?>
		<div class="form-group favicon">
			<div class="row">
				<div class="col-md-9">
					<img src="<?= base_url('uploads/company/' . $favicon); ?>"
						class="img img-responsive">
				</div>
				<?php if (staff_can('delete', 'settings')) { ?>
				<div class="col-md-3 text-right">
					<a href="<?= admin_url('settings/remove_fv'); ?>"
						class="_delete text-danger"><i class="fa fa-remove"></i></a>
				</div>
				<?php } ?>
			</div>
			<div class="clearfix"></div>
		</div>
		<?php } else { ?>
		<div class="form-group favicon_upload">
			<label for="favicon"
				class="control-label"><?= _l('settings_general_favicon'); ?></label>
			<input type="file" name="favicon" class="form-control">
		</div>
		<?php } ?>
		<hr />
		<?php $attrs = (get_option('companyname') != '' ? [] : ['autofocus' => true]); ?>
		<?= render_input('settings[companyname]', 'settings_general_company_name', get_option('companyname'), 'text', $attrs); ?>
		<hr />
		<?= render_input('settings[main_domain]', 'settings_general_company_main_domain', get_option('main_domain')); ?>
		<hr />
		<?php render_yes_no_option('rtl_support_admin', 'settings_rtl_support_admin'); ?>
		<hr />
		<?php render_yes_no_option('rtl_support_client', 'settings_rtl_support_client'); ?>
		<hr />
		<?= render_input('settings[allowed_files]', 'settings_allowed_upload_file_types', get_option('allowed_files')); ?>
		<hr />
		<h4 class="tw-font-semibold tw-text-neutral-800 tw-mt-0">Login Page Settings</h4>
		<p class="text-muted">Configure the version 2 admin login page branding, messaging, and theme.</p>
		<?php $login_bg = get_option('admin_login_background_image'); ?>
		<?php if ($login_bg != '') { ?>
		<div class="row">
			<div class="col-md-9">
				<img src="<?= base_url('uploads/company/' . $login_bg); ?>"
					class="img img-responsive"
					style="border-radius:12px;border:1px solid #e5e7eb;max-height:240px;object-fit:cover;">
			</div>
			<?php if (staff_can('delete', 'settings')) { ?>
			<div class="col-md-3 text-right">
				<a href="<?= admin_url('settings/remove_login_page_background'); ?>"
					class="_delete text-danger"
					data-toggle="tooltip"
					title="Remove login page background">
					<i class="fa fa-remove"></i>
				</a>
			</div>
			<?php } ?>
		</div>
		<div class="clearfix"></div>
		<div class="form-group tw-mt-4">
			<label for="admin_login_background_image" class="control-label">Replace Login Background Image</label>
			<input type="file" name="admin_login_background_image" id="admin_login_background_image" class="form-control">
			<p class="help-block">Recommended: wide landscape image for the full login page background.</p>
		</div>
		<?php } else { ?>
		<div class="form-group">
			<label for="admin_login_background_image" class="control-label">Login Background Image</label>
			<input type="file" name="admin_login_background_image" id="admin_login_background_image" class="form-control">
			<p class="help-block">Recommended: wide landscape image for the full login page background.</p>
		</div>
		<?php } ?>
		<?= render_input('settings[admin_login_welcome_title]', 'Welcome Heading', get_option('admin_login_welcome_title') ?: 'Welcome to OliveCore'); ?>
		<?= render_input('settings[admin_login_welcome_submessage]', 'Welcome Sub Message', get_option('admin_login_welcome_submessage') ?: 'Your centralized platform for operations, insights, collaboration, and administrator-managed access.'); ?>
		<?= render_input('settings[admin_login_slogan]', 'Security Slogan', get_option('admin_login_slogan') ?: 'Secure. Reliable. Built for Enterprise.'); ?>
		<div class="row">
			<div class="col-md-6">
				<?= render_color_picker('settings[admin_login_button_color]', 'Login Button Color', get_option('admin_login_button_color') ?: '#5f6f2a'); ?>
			</div>
			<div class="col-md-6">
				<?= render_color_picker('settings[admin_login_theme_color]', 'Login Theme Color', get_option('admin_login_theme_color') ?: '#74893c'); ?>
			</div>
		</div>
	</div>
</div>
