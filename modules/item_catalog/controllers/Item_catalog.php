<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Item_catalog extends AdminController
{
    protected $non_cse_image_upload_dir;

    public function __construct()
    {
        parent::__construct();
        $this->load->model('purchase/purchase_model');
        $this->load->model('staff_model');
        $this->load->model('item_catalog/item_catalog_model');
        $this->non_cse_image_upload_dir = FCPATH . 'uploads/item_catalog/non_cse/';
    }

    public function index()
    {
        redirect(admin_url('item_catalog/cse_items'));
    }

    public function cse_items()
    {
        if (!has_permission('purchase_items', '', 'view') && !is_admin()) {
            access_denied('purchase_items');
        }

        $data['title'] = _l('item_catalog_cse_items');
        $data['units'] = $this->purchase_model->get_unit_add_item();
        $data['taxes'] = $this->purchase_model->get_taxes();
        $data['commodity_groups'] = $this->purchase_model->get_commodity_group_add_commodity();
        $data['sub_groups'] = $this->purchase_model->get_sub_group();
        $data['item_id'] = $this->input->get('item_id', true) ?: '';
        $data['legacy_url'] = admin_url('purchase/items');
        $this->load->view('item_catalog/items/cse_list', $data);
    }

    public function table_item_list()
    {
        if (!has_permission('purchase_items', '', 'view') && !is_admin()) {
            ajax_access_denied();
        }

        $this->app->get_table_data(module_views_path('item_catalog', 'items/table_item_list'));
    }

    public function get_item_data_ajax($id)
    {
        if (!has_permission('purchase_items', '', 'view') && !is_admin()) {
            access_denied('purchase_items');
        }

        $data['id'] = $id;
        $data['item'] = $this->purchase_model->get_item($id);
        $data['item_file'] = $this->purchase_model->get_item_attachments($id);
        $this->load->view('purchase/items/item_detail', $data);
    }

    public function commodity_list_add_edit($id = '')
    {
        if (!has_permission('purchase_items', '', 'create') && !has_permission('purchase_items', '', 'edit') && !is_admin()) {
            access_denied('purchase_items');
        }

        $data = $this->input->post();
        if (!$data) {
            show_404();
        }

        if (!isset($data['id'])) {
            $ids = $this->purchase_model->add_commodity_one_item($data);
            echo json_encode([
                'url' => admin_url('item_catalog/cse_items?item_id=' . $ids),
                'commodityid' => $ids,
            ]);
            die;
        }

        $id = $data['id'];
        unset($data['id']);
        $this->purchase_model->update_commodity_one_item($data, $id);

        echo json_encode([
            'url' => admin_url('item_catalog/cse_items?item_id=' . $id),
            'commodityid' => $id,
        ]);
        die;
    }

    public function add_commodity_attachment($id)
    {
        if (!has_permission('purchase_items', '', 'create') && !has_permission('purchase_items', '', 'edit') && !is_admin()) {
            access_denied('purchase_items');
        }

        handle_item_attachments($id);
        echo json_encode([
            'url' => admin_url('item_catalog/cse_items?item_id=' . $id),
        ]);
    }

    public function get_commodity_file_url($commodity_id)
    {
        if (!has_permission('purchase_items', '', 'view') && !is_admin()) {
            access_denied('purchase_items');
        }

        $arr_commodity_file = $this->purchase_model->get_item_attachments($commodity_id);
        $images_old_value = '';

        if (count($arr_commodity_file) > 0) {
            foreach ($arr_commodity_file as $value) {
                $images_old_value .= '<div class="dz-preview dz-image-preview image_old' . $value['id'] . '">';
                $images_old_value .= '<div class="dz-image">';
                if (file_exists(PURCHASE_MODULE_ITEM_UPLOAD_FOLDER . $value['rel_id'] . '/' . $value['file_name'])) {
                    $images_old_value .= '<img class="image-w-h" data-dz-thumbnail alt="' . $value['file_name'] . '" src="' . site_url('modules/purchase/uploads/item_img/' . $value['rel_id'] . '/' . $value['file_name']) . '">';
                } elseif (file_exists('modules/warehouse/uploads/item_img/' . $value['rel_id'] . '/' . $value['file_name'])) {
                    $images_old_value .= '<img class="image-w-h" data-dz-thumbnail alt="' . $value['file_name'] . '" src="' . site_url('modules/warehouse/uploads/item_img/' . $value['rel_id'] . '/' . $value['file_name']) . '">';
                } else {
                    $images_old_value .= '<img class="image-w-h" data-dz-thumbnail alt="' . $value['file_name'] . '" src="' . site_url('modules/manufacturing/uploads/products/' . $value['rel_id'] . '/' . $value['file_name']) . '">';
                }
                $images_old_value .= '</div>';
                $images_old_value .= '<div class="dz-error-mark"><a class="dz-remove" data-dz-remove>Remove file</a></div>';
                $images_old_value .= '<div class="remove_file"><a href="#" class="text-danger" onclick="delete_contract_attachment(this,' . $value['id'] . '); return false;"><i class="fa fa fa-times"></i></a></div>';
                $images_old_value .= '</div>';
            }
        }

        echo json_encode(['arr_images' => $images_old_value]);
        die;
    }

    public function delete_commodity_file($attachment_id)
    {
        if (!has_permission('purchase_items', '', 'delete') && !is_admin()) {
            access_denied('purchase_items');
        }

        echo json_encode([
            'success' => $this->purchase_model->delete_commodity_file($attachment_id),
        ]);
    }

    public function get_commodity_barcode()
    {
        if (!has_permission('purchase_items', '', 'create') && !has_permission('purchase_items', '', 'edit') && !is_admin()) {
            access_denied('purchase_items');
        }

        echo json_encode([$this->purchase_model->generate_commodity_barcode()]);
        die();
    }

    public function get_subgroup_fill_data()
    {
        if (!has_permission('purchase_items', '', 'view') && !is_admin()) {
            access_denied('purchase_items');
        }

        $data = $this->input->post();
        $subgroup = $this->purchase_model->list_subgroup_by_group($data['group_id']);
        echo json_encode(['subgroup' => $subgroup]);
    }

    public function delete_commodity($id)
    {
        if (!has_permission('purchase_items', '', 'delete') && !is_admin()) {
            access_denied('purchase_items');
        }

        if (!$id) {
            redirect(admin_url('item_catalog/cse_items'));
        }

        $response = $this->purchase_model->delete_commodity($id);
        if (is_array($response) && isset($response['referenced'])) {
            set_alert('warning', _l('is_referenced', _l('commodity_list')));
        } elseif ($response == true) {
            set_alert('success', _l('deleted', _l('commodity_list')));
        } else {
            set_alert('warning', _l('problem_deleting', _l('commodity_list')));
        }

        redirect(admin_url('item_catalog/cse_items'));
    }

    public function non_cse_items()
    {
        if (!has_permission('purchase_vendor_items', '', 'view') && !is_admin()) {
            access_denied('purchase_vendor_items');
        }

        $search = trim((string) $this->input->get('q', true));
        $items_page = max(1, (int) $this->input->get('page'));
        $items_per_page = (int) $this->input->get('per_page');
        $allowed_per_page = [10, 25, 50, 100];
        if (!in_array($items_per_page, $allowed_per_page, true)) {
            $items_per_page = 10;
        }
        $items_total = $this->item_catalog_model->count_non_cse_items(false, $search);
        $items_total_pages = max(1, (int) ceil($items_total / $items_per_page));
        if ($items_page > $items_total_pages) {
            $items_page = $items_total_pages;
        }
        $items_offset = ($items_page - 1) * $items_per_page;

        $history_search = trim((string) $this->input->get('history_q', true));
        $history_page = max(1, (int) $this->input->get('history_page'));
        $history_per_page = 10;
        $history_total = $this->item_catalog_model->count_non_cse_history($history_search);
        $history_total_pages = max(1, (int) ceil($history_total / $history_per_page));
        if ($history_page > $history_total_pages) {
            $history_page = $history_total_pages;
        }
        $history_offset = ($history_page - 1) * $history_per_page;

        $data['title'] = _l('item_catalog_non_cse_items');
        $data['search'] = $search;
        $data['items_page'] = $items_page;
        $data['items_per_page'] = $items_per_page;
        $data['items_total'] = $items_total;
        $data['items_total_pages'] = $items_total_pages;
        $data['history_search'] = $history_search;
        $data['items'] = $this->item_catalog_model->get_non_cse_items(false, $search, $items_per_page, $items_offset);
        $data['history_items'] = $this->item_catalog_model->get_non_cse_history($history_search, $history_per_page, $history_offset);
        $data['history_page'] = $history_page;
        $data['history_total'] = $history_total;
        $data['history_total_pages'] = $history_total_pages;
        $data['history_per_page'] = $history_per_page;
        $data['legacy_url'] = admin_url('procurement/ppmp');
        $this->load->view('item_catalog/items/non_cse_master_list', $data);
    }

    public function vendor_catalog()
    {
        redirect(admin_url('procurement_request/workflow/vendors'));
    }

    public function save_non_cse_item($id = null)
    {
        if (!has_permission('purchase_vendor_items', '', 'create') && !has_permission('purchase_vendor_items', '', 'edit') && !is_admin()) {
            access_denied('purchase_vendor_items');
        }

        if (!$this->input->post()) {
            redirect(admin_url('item_catalog/non_cse_items'));
        }

        $payload = [
            'product_name' => $this->input->post('product_name', false),
            'product_variant' => $this->input->post('product_variant', false),
            'product_description' => $this->input->post('product_description', false),
            'unit' => $this->input->post('unit', false),
            'unit_price' => $this->input->post('unit_price', false),
            'remarks' => $this->input->post('remarks', false),
            'source_link' => $this->input->post('source_link', false),
            'catalog_reference' => $this->input->post('catalog_reference', false),
            'is_active' => $this->input->post('is_active') ? 1 : 0,
        ];

        $item_id = (int) $id;
        $success = false;
        $existing_item = $item_id > 0 ? $this->item_catalog_model->get_non_cse_item($item_id) : null;
        if (!empty($existing_item['image_path'])) {
            $payload['image_path'] = $existing_item['image_path'];
        }

        $upload_result = $this->handle_non_cse_image_upload('image_file');
        if ($upload_result['success']) {
            $payload['image_path'] = $upload_result['path'];
            if (!empty($existing_item['image_path']) && $existing_item['image_path'] !== $upload_result['path']) {
                $this->delete_non_cse_image_file($existing_item['image_path']);
            }
        } elseif (!empty($upload_result['message'])) {
            set_alert('warning', $upload_result['message']);
            redirect(admin_url('item_catalog/non_cse_items'));
        }

        if ($this->input->post('remove_image')) {
            if (!empty($existing_item['image_path'])) {
                $this->delete_non_cse_image_file($existing_item['image_path']);
            }
            $payload['image_path'] = null;
        }

        if ($item_id > 0) {
            $success = $this->item_catalog_model->update_non_cse_item($item_id, $payload);
            set_alert($success ? 'success' : 'warning', $success ? _l('updated_successfully', _l('item_catalog_non_cse_item')) : _l('item_catalog_non_cse_validation_failed'));
        } else {
            $item_id = $this->item_catalog_model->add_non_cse_item($payload);
            $success = $item_id > 0;
            set_alert($success ? 'success' : 'warning', $success ? _l('added_successfully', _l('item_catalog_non_cse_item')) : _l('item_catalog_non_cse_validation_failed'));
        }

        redirect(admin_url('item_catalog/non_cse_items'));
    }

    protected function handle_non_cse_image_upload($field_name)
    {
        if (empty($_FILES[$field_name]['name'])) {
            return ['success' => false, 'path' => null, 'message' => ''];
        }

        if (!is_dir($this->non_cse_image_upload_dir)) {
            @mkdir($this->non_cse_image_upload_dir, 0755, true);
        }

        $config = [
            'upload_path' => $this->non_cse_image_upload_dir,
            'allowed_types' => 'jpg|jpeg|png|gif|webp|bmp|svg',
            'max_size' => 4096,
            'encrypt_name' => true,
        ];

        $this->load->library('upload', $config);
        $this->upload->initialize($config);

        if (!$this->upload->do_upload($field_name)) {
            return [
                'success' => false,
                'path' => null,
                'message' => strip_tags($this->upload->display_errors('', '')),
            ];
        }

        $data = $this->upload->data();

        return [
            'success' => true,
            'path' => 'uploads/item_catalog/non_cse/' . $data['file_name'],
            'message' => '',
        ];
    }

    protected function delete_non_cse_image_file($relative_path)
    {
        $relative_path = str_replace(['../', '..\\'], '', (string) $relative_path);
        $full_path = FCPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relative_path), DIRECTORY_SEPARATOR);
        if (is_file($full_path)) {
            @unlink($full_path);
        }
    }

    public function delete_non_cse_item($id)
    {
        if (!has_permission('purchase_vendor_items', '', 'delete') && !is_admin()) {
            access_denied('purchase_vendor_items');
        }

        $success = $this->item_catalog_model->delete_non_cse_item((int) $id, false);
        set_alert($success ? 'success' : 'warning', $success ? _l('deleted', _l('item_catalog_non_cse_item')) : _l('problem_deleting'));

        redirect(admin_url('item_catalog/non_cse_items'));
    }

    public function restore_non_cse_item($id)
    {
        if (!has_permission('purchase_vendor_items', '', 'edit') && !is_admin()) {
            access_denied('purchase_vendor_items');
        }

        $success = $this->item_catalog_model->update_non_cse_item((int) $id, ['is_active' => 1]);
        set_alert($success ? 'success' : 'warning', $success ? _l('item_catalog_non_cse_restored') : _l('item_catalog_non_cse_validation_failed'));

        redirect(admin_url('item_catalog/non_cse_items'));
    }

    public function settings()
    {
        if (!is_admin()) {
            access_denied('purchase');
        }

        $group = (string) $this->input->get('group', true);
        $allowed_groups = [
            'units' => _l('units'),
            'commodity_group' => _l('commodity_group'),
            'sub_group' => _l('sub_group'),
            'vendor_category' => _l('vendor_category'),
        ];

        if (!array_key_exists($group, $allowed_groups)) {
            $group = 'units';
        }

        $data['title'] = _l('item_catalog_settings');
        $data['group'] = $group;
        $data['groups'] = $allowed_groups;
        $data['settings_rows'] = $this->item_catalog_model->get_settings_group_rows($group);
        $data['commodity_group_types'] = $this->purchase_model->get_commodity_group_type();
        $data['group_lookup'] = [];
        foreach ($data['commodity_group_types'] as $group_row) {
            $data['group_lookup'][(int) ($group_row['id'] ?? 0)] = $group_row;
        }

        $this->load->view('item_catalog/settings/index', $data);
    }

    public function settings_save($group, $id = 0)
    {
        if (!is_admin()) {
            access_denied('purchase');
        }

        $allowed_groups = ['units', 'commodity_group', 'sub_group', 'vendor_category'];
        if (!in_array((string) $group, $allowed_groups, true)) {
            show_404();
        }

        if (!$this->input->post()) {
            redirect(admin_url('item_catalog/settings?group=' . $group));
        }

        $post_data = $this->input->post();
        if ($group === 'commodity_group') {
            $post_data['order'] = $post_data['commodity_group_order'] ?? ($post_data['order'] ?? 0);
            $post_data['note'] = $post_data['commodity_group_note'] ?? ($post_data['note'] ?? '');
            $post_data['display'] = !empty($post_data['commodity_group_display']) ? 1 : 0;
        } elseif ($group === 'sub_group') {
            $post_data['order'] = $post_data['sub_group_order'] ?? ($post_data['order'] ?? 0);
            $post_data['note'] = $post_data['sub_group_note'] ?? ($post_data['note'] ?? '');
            $post_data['display'] = !empty($post_data['sub_group_display']) ? 1 : 0;
        } elseif ($group === 'units') {
            $post_data['display'] = !empty($post_data['display']) ? 1 : 0;
        }

        $success = $this->item_catalog_model->save_settings_group_row((string) $group, $post_data, (int) $id);
        if ($success) {
            set_alert('success', (int) $id > 0
                ? _l('updated_successfully')
                : _l('added_successfully'));
        } else {
            set_alert('warning', _l('item_catalog_settings_validation_failed'));
        }

        redirect(admin_url('item_catalog/settings?group=' . $group));
    }

    public function settings_delete($group, $id)
    {
        if (!is_admin()) {
            access_denied('purchase');
        }

        $allowed_groups = ['units', 'commodity_group', 'sub_group', 'vendor_category'];
        if (!in_array((string) $group, $allowed_groups, true)) {
            show_404();
        }

        $success = $this->item_catalog_model->delete_settings_group_row((string) $group, (int) $id);
        if ($success) {
            set_alert('success', _l('deleted'));
        } else {
            set_alert('warning', _l('problem_deleting'));
        }

        redirect(admin_url('item_catalog/settings?group=' . $group));
    }
}
