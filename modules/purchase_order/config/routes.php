<?php

defined('BASEPATH') or exit('No direct script access allowed');

$route['purchase_order'] = 'purchase_order/purchase_order/index';
$route['admin/purchase_order/monitoring'] = 'purchase_order/purchase_order/monitoring';
$route['admin/purchase_order/all'] = 'purchase_order/purchase_order/all_purchase_orders';
$route['purchase_order/monitoring'] = 'purchase_order/purchase_order/monitoring';
$route['purchase_order/pending'] = 'purchase_order/purchase_order/pending';
$route['purchase_order/all'] = 'purchase_order/purchase_order/all_purchase_orders';
$route['purchase_order/manage/(:num)'] = 'purchase_order/purchase_order/manage/$1';
$route['purchase_order/encode/(:num)'] = 'purchase_order/purchase_order/encode/$1';
$route['purchase_order/save_encoding/(:num)'] = 'purchase_order/purchase_order/save_encoding/$1';
$route['purchase_order/check_po_number'] = 'purchase_order/purchase_order/check_po_number';
$route['purchase_order/printable/(:num)'] = 'purchase_order/purchase_order/printable/$1';
$route['purchase_order/funds_review/(:num)'] = 'purchase_order/purchase_order/funds_review/$1';
$route['purchase_order/comments/(:num)'] = 'purchase_order/purchase_order/comments/$1';
$route['purchase_order/comments/post/(:num)'] = 'purchase_order/purchase_order/post_comment/$1';
$route['purchase_order/settings'] = 'purchase_order/purchase_order/settings';
$route['purchase_order/settings/save'] = 'purchase_order/purchase_order/save_settings';
$route['purchase_order/abstract_preview/(:num)'] = 'purchase_order/purchase_order/abstract_preview/$1';
