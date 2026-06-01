<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->model('procurement_request/Procurement_request_model', 'pr_model');
$CI->pr_model->run_upgrade_150();
