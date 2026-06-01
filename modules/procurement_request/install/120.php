<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Request Module — Upgrade 120
 * Adds printable document configuration, print access control, signature proxying, and DUKI support.
 */

$CI->load->model('procurement_request/Procurement_request_model', 'pr_upgrade_model');
$CI->pr_upgrade_model->run_upgrade_120();
