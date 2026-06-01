<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Module Routes
 */

// Dashboard
$route['procurement']               = 'procurement/procurement/index';
$route['procurement/annual-plan']   = 'procurement/procurement/annual_plan';
$route['procurement/annual-plan/widget-data'] = 'procurement/procurement/annual_plan_widget_data';
$route['procurement/annual_plan']   = 'procurement/procurement/annual_plan';
$route['procurement/annual_plan_widget_data'] = 'procurement/procurement/annual_plan_widget_data';

// PPMP
$route['procurement/ppmp']                       = 'procurement/ppmp/index';
$route['procurement/ppmp/my_requests']            = 'procurement/ppmp/my_requests';
$route['procurement/ppmp/ppmp_pr']                = 'procurement/ppmp/ppmp_pr';
$route['procurement/ppmp/pending_approvals']       = 'procurement/ppmp/pending_approvals';
$route['procurement/ppmp/create/(:any)']           = 'procurement/ppmp/create/$1';
$route['procurement/ppmp/store']                   = 'procurement/ppmp/store';
$route['procurement/ppmp/edit/(:num)']             = 'procurement/ppmp/edit/$1';
$route['procurement/ppmp/update/(:num)']           = 'procurement/ppmp/update/$1';
$route['procurement/ppmp/delete/(:num)']           = 'procurement/ppmp/delete/$1';
$route['procurement/ppmp/view/(:num)']             = 'procurement/ppmp/view/$1';
$route['procurement/ppmp/printable/(:num)']        = 'procurement/ppmp/printable/$1';
$route['procurement/ppmp/download_printable/(:num)'] = 'procurement/ppmp/download_printable/$1';
$route['procurement/ppmp/tracker/(:num)']          = 'procurement/ppmp/tracker/$1';
$route['procurement/ppmp/sign_submit/(:num)']      = 'procurement/ppmp/sign_submit/$1';
$route['procurement/ppmp/approval_flow_data/(:num)'] = 'procurement/ppmp/approval_flow_data/$1';
$route['procurement/ppmp/process_action/(:num)']   = 'procurement/ppmp/process_action/$1';

// Items
$route['procurement/ppmp/add_item']                = 'procurement/ppmp/add_item';
$route['procurement/ppmp/update_item/(:num)']      = 'procurement/ppmp/update_item/$1';
$route['procurement/ppmp/save_item_review/(:num)'] = 'procurement/ppmp/save_item_review/$1';
$route['procurement/ppmp/item_review_action']      = 'procurement/ppmp/item_review_action';
$route['procurement/ppmp/delete_item/(:num)']      = 'procurement/ppmp/delete_item/$1';
$route['procurement/ppmp/get_catalog_items']        = 'procurement/ppmp/get_catalog_items';
$route['procurement/ppmp/add_common_item']          = 'procurement/ppmp/add_common_item';
$route['procurement/ppmp/add_common_items_batch']    = 'procurement/ppmp/add_common_items_batch';
$route['procurement/ppmp/update_common_item/(:num)'] = 'procurement/ppmp/update_common_item/$1';
$route['procurement/ppmp/delete_common_item/(:num)'] = 'procurement/ppmp/delete_common_item/$1';

// Attachments
$route['procurement/ppmp/upload_attachment/(:num)']   = 'procurement/ppmp/upload_attachment/$1';
$route['procurement/ppmp/delete_attachment/(:num)']   = 'procurement/ppmp/delete_attachment/$1';
$route['procurement/ppmp/download_attachment/(:num)'] = 'procurement/ppmp/download_attachment/$1';

// Comments
$route['procurement/ppmp/add_comment/(:num)']         = 'procurement/ppmp/add_comment/$1';

// Purchase Request
$route['procurement/ppmp/create_purchase_request/(:num)'] = 'procurement/ppmp/create_purchase_request/$1';

// Settings
$route['procurement/settings']                     = 'procurement/settings/index';
$route['procurement/settings/roles']               = 'procurement/settings/roles';
$route['procurement/settings/assign_role']          = 'procurement/settings/assign_role';
$route['procurement/settings/update_role/(:num)']   = 'procurement/settings/update_role/$1';
$route['procurement/settings/remove_role/(:num)']   = 'procurement/settings/remove_role/$1';
$route['procurement/settings/create_delegation']    = 'procurement/settings/create_delegation';
$route['procurement/settings/delete_delegation/(:num)'] = 'procurement/settings/delete_delegation/$1';
$route['procurement/settings/save_dropdown']        = 'procurement/settings/save_dropdown';
$route['procurement/settings/delete_dropdown']      = 'procurement/settings/delete_dropdown';
