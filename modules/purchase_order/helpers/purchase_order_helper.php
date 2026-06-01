<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Returns true when the current or provided staff member may access the Purchase Order module.
 */
function purchase_order_staff_has_access($staff_id = null)
{
    if (is_admin()) {
        return true;
    }

    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('purchase_order/Purchase_order_access_model', 'purchase_order_access_model');

    return $CI->purchase_order_access_model->staff_has_access($staff_id);
}

/**
 * Returns true when the current or provided staff member may create Purchase Orders.
 */
function purchase_order_staff_can_create($staff_id = null)
{
    if (is_admin()) {
        return true;
    }

    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('purchase_order/Purchase_order_access_model', 'purchase_order_access_model');

    return $CI->purchase_order_access_model->staff_can_create($staff_id);
}

/**
 * Returns true when the current or provided staff member may approve Purchase Orders.
 */
function purchase_order_staff_can_approve($staff_id = null)
{
    if (is_admin()) {
        return true;
    }

    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('purchase_order/Purchase_order_access_model', 'purchase_order_access_model');

    return $CI->purchase_order_access_model->staff_can_approve($staff_id);
}

/**
 * Returns true when the current or provided staff member may view Purchase Orders.
 */
function purchase_order_staff_can_view($staff_id = null)
{
    if (is_admin()) {
        return true;
    }

    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('purchase_order/Purchase_order_access_model', 'purchase_order_access_model');

    return $CI->purchase_order_access_model->staff_can_view($staff_id);
}

/**
 * Returns true when the current or provided staff member may access PO Monitoring.
 */
function purchase_order_staff_can_access_monitoring($staff_id = null)
{
    if (is_admin()) {
        return true;
    }

    $staff_id = (int) ($staff_id ?: get_staff_user_id());
    if ($staff_id <= 0) {
        return false;
    }

    $CI = &get_instance();
    $CI->load->model('purchase_order/Purchase_order_access_model', 'purchase_order_access_model');

    return $CI->purchase_order_access_model->staff_can_access_monitoring($staff_id);
}

/**
 * Formats money consistently for Purchase Order pages even when PR helpers are unavailable.
 */
function purchase_order_format_money($amount)
{
    if (function_exists('app_format_money')) {
        return app_format_money((float) $amount, '');
    }

    return number_format((float) $amount, 2);
}
