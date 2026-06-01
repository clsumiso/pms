<?php

defined('BASEPATH') or exit('No direct script access allowed');

$route['item_catalog'] = 'item_catalog/item_catalog/index';
$route['item_catalog/cse_items'] = 'item_catalog/item_catalog/cse_items';
$route['item_catalog/table_item_list'] = 'item_catalog/item_catalog/table_item_list';
$route['item_catalog/get_item_data_ajax/(:num)'] = 'item_catalog/item_catalog/get_item_data_ajax/$1';
$route['item_catalog/commodity_list_add_edit'] = 'item_catalog/item_catalog/commodity_list_add_edit';
$route['item_catalog/add_commodity_attachment/(:num)'] = 'item_catalog/item_catalog/add_commodity_attachment/$1';
$route['item_catalog/get_commodity_file_url/(:num)'] = 'item_catalog/item_catalog/get_commodity_file_url/$1';
$route['item_catalog/delete_commodity_file/(:num)'] = 'item_catalog/item_catalog/delete_commodity_file/$1';
$route['item_catalog/get_commodity_barcode'] = 'item_catalog/item_catalog/get_commodity_barcode';
$route['item_catalog/get_subgroup_fill_data'] = 'item_catalog/item_catalog/get_subgroup_fill_data';
$route['item_catalog/delete_commodity/(:num)'] = 'item_catalog/item_catalog/delete_commodity/$1';
$route['item_catalog/non_cse_items'] = 'item_catalog/item_catalog/non_cse_items';
$route['item_catalog/non_cse_items/save'] = 'item_catalog/item_catalog/save_non_cse_item';
$route['item_catalog/non_cse_items/save/(:num)'] = 'item_catalog/item_catalog/save_non_cse_item/$1';
$route['item_catalog/non_cse_items/delete/(:num)'] = 'item_catalog/item_catalog/delete_non_cse_item/$1';
$route['item_catalog/non_cse_items/restore/(:num)'] = 'item_catalog/item_catalog/restore_non_cse_item/$1';
$route['item_catalog/vendor_catalog'] = 'item_catalog/item_catalog/vendor_catalog';
$route['item_catalog/settings'] = 'item_catalog/item_catalog/settings';
$route['item_catalog/settings/save/(:any)'] = 'item_catalog/item_catalog/settings_save/$1';
$route['item_catalog/settings/save/(:any)/(:num)'] = 'item_catalog/item_catalog/settings_save/$1/$2';
$route['item_catalog/settings/delete/(:any)/(:num)'] = 'item_catalog/item_catalog/settings_delete/$1/$2';
