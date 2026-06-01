<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Request Module — Upgrade 110
 * Introduces workflow-step/audit/document tables and backfills legacy PR records.
 */

$CI->load->model('procurement_request/Procurement_request_model', 'pr_upgrade_model');
$CI->pr_upgrade_model->run_upgrade_110();
