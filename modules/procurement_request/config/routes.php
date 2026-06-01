<?php

defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Procurement Request Module Routes
 */

// Dashboard
$route['procurement_request']                   = 'procurement_request/procurement_request/index';

// Purchase Request — list views
$route['procurement_request/purchase_request']                        = 'procurement_request/purchase_request/index';
$route['procurement_request/purchase_request/my_requests']            = 'procurement_request/purchase_request/my_requests';
$route['procurement_request/purchase_request/pending_approvals']      = 'procurement_request/purchase_request/pending_approvals';
$route['procurement_request/purchase_request/my_rfq_signatures']      = 'procurement_request/purchase_request/my_rfq_signatures';
$route['procurement_request/purchase_request/my_twg_rfq_signatures']  = 'procurement_request/purchase_request/my_twg_rfq_signatures';

// Purchase Request — CRUD
$route['procurement_request/purchase_request/create/(:num)']          = 'procurement_request/purchase_request/create/$1';
$route['procurement_request/purchase_request/store']                  = 'procurement_request/purchase_request/store';
$route['procurement_request/purchase_request/edit/(:num)']            = 'procurement_request/purchase_request/edit/$1';
$route['procurement_request/purchase_request/update/(:num)']          = 'procurement_request/purchase_request/update/$1';
$route['procurement_request/purchase_request/delete/(:num)']          = 'procurement_request/purchase_request/delete/$1';
$route['procurement_request/purchase_request/view/(:num)']            = 'procurement_request/purchase_request/view/$1';
$route['procurement_request/purchase_request/rfq_signature/(:num)']   = 'procurement_request/purchase_request/rfq_signature/$1';
$route['procurement_request/purchase_request/tracker/(:num)']         = 'procurement_request/purchase_request/tracker/$1';
$route['procurement_request/purchase_request/diagnostics/(:num)']     = 'procurement_request/purchase_request/diagnostics/$1';

// Purchase Request — workflow actions
$route['procurement_request/purchase_request/submit/(:num)']          = 'procurement_request/purchase_request/submit/$1';
$route['procurement_request/purchase_request/process_action/(:num)']  = 'procurement_request/purchase_request/process_action/$1';
$route['procurement_request/purchase_request/assign_pr_number/(:num)'] = 'procurement_request/purchase_request/assign_pr_number/$1';
$route['procurement_request/purchase_request/set_procurement_type/(:num)'] = 'procurement_request/purchase_request/set_procurement_type/$1';
$route['procurement_request/purchase_request/apply_workflow_preset/(:num)'] = 'procurement_request/purchase_request/apply_workflow_preset/$1';
$route['procurement_request/purchase_request/update_workflow_route/(:num)/(:num)'] = 'procurement_request/purchase_request/update_workflow_route/$1/$2';
$route['procurement_request/purchase_request/add_comment/(:num)'] = 'procurement_request/purchase_request/add_comment/$1';
$route['procurement_request/purchase_request/upload_document/(:num)'] = 'procurement_request/purchase_request/upload_document/$1';
$route['procurement_request/purchase_request/download_document/(:num)'] = 'procurement_request/purchase_request/download_document/$1';

// Purchase Request — PPMP item helpers (AJAX)
$route['procurement_request/purchase_request/get_ppmp_items/(:num)']  = 'procurement_request/purchase_request/get_ppmp_items/$1';
$route['procurement_request/purchase_request/get_approved_ppmps']     = 'procurement_request/purchase_request/get_approved_ppmps';

// Print
$route['procurement_request/purchase_request/print/(:num)']           = 'procurement_request/purchase_request/printable/$1';
$route['procurement_request/purchase_request/printable/(:num)']       = 'procurement_request/purchase_request/printable/$1';
$route['procurement_request/purchase_request/print_pr/(:num)']        = 'procurement_request/purchase_request/printable/$1';
$route['procurement_request/purchase_request/printable_document/(:num)/(:any)'] = 'procurement_request/purchase_request/printable_document/$1/$2';
$route['procurement_request/purchase_request/sample_printable/ppmp']  = 'procurement_request/purchase_request/sample_printable/ppmp';
$route['procurement_request/purchase_request/sample_printable/app']   = 'procurement_request/purchase_request/sample_printable/app';
$route['procurement_request/purchase_request/ppmp_printable']         = 'procurement_request/purchase_request/ppmp_printable';
$route['procurement_request/purchase_request/ppmp_printable/(:num)']  = 'procurement_request/purchase_request/ppmp_printable/$1';
$route['procurement_request/purchase_request/app_printable']          = 'procurement_request/purchase_request/app_printable';
$route['procurement_request/purchase_request/app_printable/(:num)']   = 'procurement_request/purchase_request/app_printable/$1';
$route['procurement_request/purchase_request/signature/(:num)'] = 'procurement_request/purchase_request/signature/$1';
$route['procurement_request/purchase_request/verify_duki'] = 'procurement_request/purchase_request/verify_duki';
$route['procurement_request/purchase_request/sign_document/(:num)/(:any)'] = 'procurement_request/purchase_request/sign_document/$1/$2';
$route['procurement_request/purchase_request/retract_document_signature/(:num)/(:any)'] = 'procurement_request/purchase_request/retract_document_signature/$1/$2';
$route['procurement_request/purchase_request/get_aoq_comments/(:num)'] = 'procurement_request/purchase_request/get_aoq_comments/$1';
$route['procurement_request/purchase_request/add_aoq_comment/(:num)'] = 'procurement_request/purchase_request/add_aoq_comment/$1';

// Settings
$route['procurement_request/settings']                                = 'procurement_request/settings/index';
$route['procurement_request/settings/save']                           = 'procurement_request/settings/save';
$route['procurement_request/settings/save_preset']                    = 'procurement_request/settings/save_preset';
$route['procurement_request/settings/delete_preset/(:num)']           = 'procurement_request/settings/delete_preset/$1';

// Hierarchy
$route['procurement_request/hierarchy']                               = 'procurement_request/hierarchy/index';
$route['procurement_request/hierarchy/save_program']                  = 'procurement_request/hierarchy/save_program';
$route['procurement_request/hierarchy/delete_program/(:num)']         = 'procurement_request/hierarchy/delete_program/$1';
$route['procurement_request/hierarchy/save_office']                   = 'procurement_request/hierarchy/save_office';
$route['procurement_request/hierarchy/delete_office/(:num)']          = 'procurement_request/hierarchy/delete_office/$1';
$route['procurement_request/hierarchy/save_assignment']               = 'procurement_request/hierarchy/save_assignment';
$route['procurement_request/hierarchy/delete_assignment/(:num)']      = 'procurement_request/hierarchy/delete_assignment/$1';
$route['procurement_request/hierarchy/save_override']                 = 'procurement_request/hierarchy/save_override';
$route['procurement_request/hierarchy/delete_override/(:num)']        = 'procurement_request/hierarchy/delete_override/$1';
$route['procurement_request/hierarchy/save_end_user']                 = 'procurement_request/hierarchy/save_end_user';
$route['procurement_request/hierarchy/reset_end_user_password/(:num)']= 'procurement_request/hierarchy/reset_end_user_password/$1';
$route['procurement_request/hierarchy/delete_end_user/(:num)']        = 'procurement_request/hierarchy/delete_end_user/$1';
$route['procurement_request/hierarchy/toggle_end_user_status/(:num)'] = 'procurement_request/hierarchy/toggle_end_user_status/$1';

// Workflow / SVP Transactions
$route['procurement_request/workflow/vendors/create']                 = 'procurement_request/workflow/vendor_create';
$route['procurement_request/workflow/vendors/edit/(:num)']            = 'procurement_request/workflow/vendor_edit/$1';
$route['procurement_request/workflow/vendors/products/(:num)']        = 'procurement_request/workflow/vendor_products/$1';
$route['procurement_request/workflow/vendors/documents/(:num)']       = 'procurement_request/workflow/vendor_documents/$1';
$route['procurement_request/workflow/vendors/save']                   = 'procurement_request/workflow/save_vendor';
$route['procurement_request/workflow/vendors/save_document/(:num)']   = 'procurement_request/workflow/save_vendor_document/$1';
$route['procurement_request/workflow/vendors/upload_document_file/(:num)/(:num)'] = 'procurement_request/workflow/upload_vendor_document_file/$1/$2';
$route['procurement_request/workflow/vendors/delete_document/(:num)/(:num)'] = 'procurement_request/workflow/delete_vendor_document/$1/$2';
$route['procurement_request/workflow/vendors/delete_document_post/(:num)/(:num)'] = 'procurement_request/workflow/delete_vendor_document_post/$1/$2';
$route['procurement_request/workflow/vendors/delete_document_version/(:num)/(:num)/(:num)'] = 'procurement_request/workflow/delete_vendor_document_version/$1/$2/$3';
$route['procurement_request/workflow/vendors/delete_document_version_post/(:num)/(:num)/(:num)'] = 'procurement_request/workflow/delete_vendor_document_version_post/$1/$2/$3';
$route['procurement_request/workflow/vendors']                        = 'procurement_request/workflow/vendors';
$route['procurement_request/workflow/vendor_catalog']                 = 'procurement_request/workflow/vendor_catalog';
$route['procurement_request/workflow/my_twg_reviews']                 = 'procurement_request/workflow/my_twg_reviews';
$route['procurement_request/workflow/ors_actions']                    = 'procurement_request/workflow/ors_actions';
$route['procurement_request/workflow/bur_actions']                    = 'procurement_request/workflow/bur_actions';
$route['procurement_request/workflow/iar_actions']                    = 'procurement_request/workflow/iar_actions';
$route['procurement_request/workflow/ris_actions']                    = 'procurement_request/workflow/ris_actions';
$route['procurement_request/workflow/dv_actions']                     = 'procurement_request/workflow/dv_actions';
$route['procurement_request/workflow/rfq/(:num)']                     = 'procurement_request/workflow/rfq/$1';
$route['procurement_request/workflow/rfq/save/(:num)']                = 'procurement_request/workflow/save_rfq/$1';
$route['procurement_request/workflow/save_rfq/(:num)']                = 'procurement_request/workflow/save_rfq/$1';
$route['procurement_request/workflow/quotations/(:num)']              = 'procurement_request/workflow/quotations/$1';
$route['procurement_request/workflow/quotations/save/(:num)']         = 'procurement_request/workflow/save_quotation/$1';
$route['procurement_request/workflow/save_quotation/(:num)']          = 'procurement_request/workflow/save_quotation/$1';
$route['procurement_request/workflow/save_purchase_order/(:num)']     = 'procurement_request/workflow/save_purchase_order/$1';
$route['procurement_request/workflow/ors/(:num)']                     = 'procurement_request/workflow/ors/$1';
$route['procurement_request/workflow/ors/save/(:num)']                = 'procurement_request/workflow/save_ors/$1';
$route['procurement_request/workflow/save_ors/(:num)']                = 'procurement_request/workflow/save_ors/$1';
$route['procurement_request/workflow/bur/(:num)']                     = 'procurement_request/workflow/bur/$1';
$route['procurement_request/workflow/bur/save/(:num)']                = 'procurement_request/workflow/save_bur/$1';
$route['procurement_request/workflow/save_bur/(:num)']                = 'procurement_request/workflow/save_bur/$1';
$route['procurement_request/workflow/dv/(:num)']                      = 'procurement_request/workflow/dv/$1';
$route['procurement_request/workflow/dv/save/(:num)']                 = 'procurement_request/workflow/save_dv/$1';
$route['procurement_request/workflow/save_dv/(:num)']                 = 'procurement_request/workflow/save_dv/$1';
$route['procurement_request/workflow/iar/(:num)']                     = 'procurement_request/workflow/iar/$1';
$route['procurement_request/workflow/iar/save/(:num)']                = 'procurement_request/workflow/save_iar/$1';
$route['procurement_request/workflow/save_iar/(:num)']                = 'procurement_request/workflow/save_iar/$1';
$route['procurement_request/workflow/ris/(:num)']                     = 'procurement_request/workflow/ris/$1';
$route['procurement_request/workflow/ris/save/(:num)']                = 'procurement_request/workflow/save_ris/$1';
$route['procurement_request/workflow/save_ris/(:num)']                = 'procurement_request/workflow/save_ris/$1';
