<?php

defined('BASEPATH') or exit('No direct script access allowed');

return [
    'units' => [
        ['unit_code' => 'pc', 'unit_name' => 'Piece', 'unit_symbol' => 'PC'],
        ['unit_code' => 'box', 'unit_name' => 'Box', 'unit_symbol' => 'BOX'],
        ['unit_code' => 'pack', 'unit_name' => 'Pack', 'unit_symbol' => 'PACK'],
        ['unit_code' => 'ream', 'unit_name' => 'Ream', 'unit_symbol' => 'REAM'],
        ['unit_code' => 'pad', 'unit_name' => 'Pad', 'unit_symbol' => 'PAD'],
        ['unit_code' => 'roll', 'unit_name' => 'Roll', 'unit_symbol' => 'ROLL'],
        ['unit_code' => 'bottle', 'unit_name' => 'Bottle', 'unit_symbol' => 'BTL'],
        ['unit_code' => 'unit', 'unit_name' => 'Unit', 'unit_symbol' => 'UNIT'],
    ],
    'groups' => [
        ['name' => 'Office Supplies', 'commodity_group_code' => 'OFFICE_SUP'],
        ['name' => 'Paper Products', 'commodity_group_code' => 'PAPER_PROD'],
        ['name' => 'Computer Supplies', 'commodity_group_code' => 'COMP_SUP'],
        ['name' => 'Office Equipment', 'commodity_group_code' => 'OFFICE_EQ'],
        ['name' => 'Janitorial Supplies', 'commodity_group_code' => 'JAN_SUP'],
        ['name' => 'General Supplies', 'commodity_group_code' => 'GEN_SUP'],
    ],
    'sub_groups' => [
        ['sub_group_code' => 'WRITING', 'sub_group_name' => 'Writing Supplies', 'group_name' => 'Office Supplies'],
        ['sub_group_code' => 'FILES', 'sub_group_name' => 'Filing and Organization', 'group_name' => 'Office Supplies'],
        ['sub_group_code' => 'PAPER', 'sub_group_name' => 'Bond Paper and Notebooks', 'group_name' => 'Paper Products'],
        ['sub_group_code' => 'PRINTING', 'sub_group_name' => 'Printer Consumables', 'group_name' => 'Computer Supplies'],
        ['sub_group_code' => 'DEVICES', 'sub_group_name' => 'Computer Accessories', 'group_name' => 'Computer Supplies'],
        ['sub_group_code' => 'ELECTRIC', 'sub_group_name' => 'Electrical Accessories', 'group_name' => 'Office Equipment'],
        ['sub_group_code' => 'SANIT', 'sub_group_name' => 'Sanitation and Cleaning', 'group_name' => 'Janitorial Supplies'],
        ['sub_group_code' => 'GENERAL', 'sub_group_name' => 'General Purpose', 'group_name' => 'General Supplies'],
    ],
    'vendor_categories' => [
        ['category_name' => 'Office Supplies Vendor', 'description' => 'Suppliers of common office and paper products.'],
        ['category_name' => 'Computer and IT Vendor', 'description' => 'Suppliers of computer peripherals and consumables.'],
        ['category_name' => 'Janitorial Vendor', 'description' => 'Suppliers of cleaning, sanitation, and maintenance items.'],
        ['category_name' => 'Electrical and Equipment Vendor', 'description' => 'Suppliers of office equipment and electrical accessories.'],
        ['category_name' => 'General Merchandise Vendor', 'description' => 'Suppliers of assorted catalog and institutional items.'],
    ],
];
