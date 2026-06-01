<?php

defined('BASEPATH') or exit('No direct script access allowed');

$CI = &get_instance();
$CI->load->model('procurement_request/Pr_schema_model', 'pr_schema_model');
$CI->pr_schema_model->run_upgrade_190();
