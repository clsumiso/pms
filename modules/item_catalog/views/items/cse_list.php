<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
    <div class="content">
        <?php echo form_hidden('item_id', $item_id); ?>
        <div class="pm-page-header">
            <div>
                <h3><i class="fa fa-clone"></i><?php echo html_entity_decode($title); ?></h3>
                <div class="pm-subtitle">
                    <?php echo _l('item_catalog_filter_note'); ?>
                </div>
            </div>
        </div>

        <div class="pm-alert-banner">
            <i class="fa fa-info-circle"></i>
            <strong><?php echo _l('item_catalog_open_legacy_editor'); ?>:</strong>
            <?php echo _l('item_catalog_legacy_editor_note'); ?>
        </div>

        <div class="row item-catalog-cse-layout">
            <div class="col-md-12" id="small-table">
                <div class="pm-panel">
                    <div class="pm-panel-body">
                        <div class="row row-margin-bottom">
                            <div class="col-md-6">
                                <?php if (has_permission('purchase_items', '', 'create') || is_admin()) { ?>
                                    <a href="#" onclick="new_commodity_item(); return false;" class="btn pm-workflow-btn pull-left display-block mr-4 button-margin-r-b">
                                        <i class="fa fa-plus"></i> <?php echo _l('item_catalog_add_cse_item'); ?>
                                    </a>
                                <?php } ?>
                            </div>
                            <div class="col-md-6 text-right">
                                <a href="#" class="btn btn-default btn-with-tooltip toggle-small-view hidden-xs" onclick="toggle_small_view_proposal('.proposal_sm','#proposal_sm_view'); return false;" data-toggle="tooltip" title="<?php echo _l('invoices_toggle_table_tooltip'); ?>">
                                    <i class="fa fa-angle-double-left"></i>
                                </a>
                            </div>
                        </div>

                        <a href="#" onclick="staff_bulk_actions(); return false;" data-toggle="modal" data-table=".table-table_item_list" data-target="#leads_bulk_actions" class="hide bulk-actions-btn table-btn"><?php echo _l('bulk_actions'); ?></a>

                        <?php render_datatable([
                            '<span class="hide"> - </span><div class="checkbox mass_select_all_wrap"><input type="checkbox" id="mass_select_all" data-to-table="table_item_list"><label></label></div>',
                            _l('_images'),
                            _l('commodity_code'),
                            _l('commodity_name'),
                            _l('groups'),
                            _l('unit_name'),
                            _l('rate'),
                            _l('purchase_price'),
                            _l('tax'),
                            _l('from_vendor'),
                        ], 'table_item_list', ['proposal_sm' => 'proposal_sm'], [
                            'proposal_sm' => 'proposal_sm',
                            'id' => 'table-table_item_list',
                            'data-last-order-identifier' => 'table_item_list',
                            'data-default-order' => get_table_last_order('table_item_list'),
                        ]); ?>
                    </div>
                </div>
            </div>

            <div class="col-md-7 small-table-right-col">
                <div id="proposal_sm_view" class="hide"></div>
            </div>
        </div>
    </div>
</div>

<div class="modal bulk_actions" id="table_commodity_list_bulk_actions" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h4 class="modal-title"><?php echo _l('bulk_actions'); ?></h4>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
                <div class="checkbox checkbox-danger">
                    <div class="row">
                        <?php if (has_permission('purchase_items', '', 'delete') || is_admin()) { ?>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <input type="checkbox" name="mass_delete" id="mass_delete">
                                    <label for="mass_delete"><?php echo _l('mass_delete'); ?></label>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <div class="row">
                        <?php if (has_permission('purchase_items', '', 'create') || is_admin()) { ?>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <input type="checkbox" name="clone_items" id="clone_items">
                                    <label for="clone_items"><?php echo _l('clone_this_items'); ?></label>
                                </div>
                            </div>
                        <?php } ?>
                    </div>

                    <?php if (has_permission('purchase_items', '', 'edit') || is_admin()) { ?>
                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <input type="checkbox" name="change_item_selling_price" id="change_item_selling_price">
                                    <label for="change_item_selling_price"><?php echo _l('change_item_selling_price'); ?></label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="input-group" id="discount-total">
                                        <input type="number" class="form-control text-right" min="0" max="100" name="selling_price" value="">
                                        <div class="input-group-addon">
                                            <div class="dropdown"><span class="discount-type-selected">%</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-5">
                                <div class="form-group">
                                    <input type="checkbox" name="change_item_purchase_price" id="change_item_purchase_price">
                                    <label for="change_item_purchase_price"><?php echo _l('change_item_purchase_price'); ?></label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <div class="input-group" id="discount-total">
                                        <input type="number" class="form-control text-right" min="0" max="100" name="b_purchase_price" value="">
                                        <div class="input-group-addon">
                                            <div class="dropdown"><span class="discount-type-selected">%</span></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <?php if (has_permission('purchase_items', '', 'delete') || is_admin()) { ?>
                    <a href="#" class="btn btn-info" onclick="purchase_delete_bulk_action(this); return false;"><?php echo _l('confirm'); ?></a>
                <?php } ?>
            </div>
        </div>
    </div>
</div>

<div class="modal" id="commodity_list-add-edit" tabindex="-1" role="dialog">
    <div class="modal-dialog ht-dialog-width">
        <?php echo form_open_multipart(admin_url('item_catalog/commodity_list_add_edit'), ['class' => 'commodity_list-add-edit', 'autocomplete' => 'off']); ?>
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">×</span></button>
                <h4 class="modal-title">
                    <span class="edit-commodity-title"><?php echo _l('edit_item'); ?></span>
                    <span class="add-commodity-title"><?php echo _l('add_item'); ?></span>
                </h4>
            </div>

            <div class="modal-body">
                <div id="commodity_item_id"></div>
                <div role="tabpanel" class="tab-pane active" id="interview_infor">
                    <div class="row">
                        <div class="col-md-6">
                            <?php echo render_input('commodity_code', 'commodity_code'); ?>
                        </div>
                        <div class="col-md-6">
                            <?php echo render_input('description', 'commodity_name'); ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4">
                            <?php echo render_input('commodity_barcode', 'commodity_barcode', '', 'text'); ?>
                        </div>
                        <div class="col-md-4">
                            <a href="#" class="pull-right display-block input_method"><i class="fa fa-question-circle skucode-tooltip" data-toggle="tooltip" title="" data-original-title="<?php echo _l('commodity_sku_code_tooltip'); ?>"></i></a>
                            <?php echo render_input('sku_code', 'sku_code', '', ''); ?>
                        </div>
                        <div class="col-md-4">
                            <?php echo render_input('sku_name', 'sku_name'); ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12">
                            <?php echo render_textarea('long_description', 'description'); ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <?php echo render_select('group_id', $commodity_groups, ['id', 'name'], 'commodity_group'); ?>
                        </div>
                        <div class="col-md-6">
                            <?php echo render_select('sub_group', $sub_groups, ['id', 'sub_group_name'], 'sub_group'); ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <?php echo render_input('rate', 'rate', '', 'number'); ?>
                        </div>
                        <div class="col-md-6">
                            <?php echo render_input('purchase_price', 'purchase_price', '', 'number'); ?>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <?php echo render_select('unit_id', $units, ['unit_type_id', 'unit_name'], 'units'); ?>
                        </div>
                        <div class="col-md-3">
                            <?php echo render_select('tax', $taxes, ['id', 'label'], 'tax_1'); ?>
                        </div>
                        <div class="col-md-3">
                            <?php echo render_select('tax2', $taxes, ['id', 'label'], 'tax_2'); ?>
                        </div>
                    </div>

                    <div id="dropzoneDragArea" class="dz-default dz-message">
                        <span><?php echo _l('item_add_edit_attach_image'); ?></span>
                    </div>
                    <div class="dropzone-previews"></div>
                    <div id="images_old_preview"></div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                <button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>
            </div>
        </div>
        <?php echo form_close(); ?>
    </div>
</div>

<?php init_tail(); ?>
<script>
var hidden_columns = [3,7];
var expenseDropzone;
var table_item_list;
var _table_api;

$(function () {
  "use strict";

  if ($('#dropzoneDragArea').length > 0) {
    expenseDropzone = new Dropzone(".commodity_list-add-edit", appCreateDropzoneOptions({
      autoProcessQueue: false,
      clickable: '#dropzoneDragArea',
      previewsContainer: '.dropzone-previews',
      addRemoveLinks: true,
      maxFiles: 10,
      success: function(file, response) {
        response = JSON.parse(response);
        if (this.getUploadingFiles().length === 0 && this.getQueuedFiles().length === 0) {
          window.location.assign(response.url);
        } else {
          expenseDropzone.processQueue();
        }
      }
    }));
  }

  appValidateForm($("body").find('.commodity_list-add-edit'), {
    'commodity_code': 'required',
    'description': 'required',
    'unit_id': 'required',
    'group_id': 'required',
    'purchase_price': 'required'
  }, expenseSubmitHandler);

  $('select[name="group_id"]').on('change', function () {
    $.post(admin_url + 'item_catalog/get_subgroup_fill_data', {group_id: $('select[name="group_id"]').val()}).done(function(response) {
      response = JSON.parse(response);
      $("select[name='sub_group']").html('');
      $("select[name='sub_group']").append(response.subgroup);
      $("select[name='sub_group']").selectpicker('refresh');
    });
  });

  table_item_list = $('table.table-table_item_list');
  _table_api = initDataTable(table_item_list, admin_url + 'item_catalog/table_item_list', [0], [0], '', [1, 'desc']);
  table_item_list.on('draw.dt', function() {
    $('#table-table_item_list a[href*="/admin/purchase/delete_commodity/"]').each(function() {
      this.href = this.href.replace('/admin/purchase/delete_commodity/', '/admin/item_catalog/delete_commodity/');
    });
    $('#table-table_item_list a[href*="/admin/purchase/commodity_detail/"]').each(function() {
      this.href = this.href.replace('/admin/purchase/commodity_detail/', '/admin/item_catalog/get_item_data_ajax/');
    });
  });

  init_commodity_detail();
});

function init_commodity_detail(id) {
  load_small_table_item_proposal(id, '#proposal_sm_view', 'item_id', 'item_catalog/get_item_data_ajax', '.proposal_sm');
}

function load_small_table_item_proposal(pr_id, selector, input_name, url, table) {
  "use strict";
  var _tmpID = $('input[name="' + input_name + '"]').val();
  if (_tmpID !== '' && !window.location.hash) {
    pr_id = _tmpID;
    $('input[name="' + input_name + '"]').val('');
  } else if (window.location.hash && !pr_id) {
    pr_id = window.location.hash.substring(1);
  }
  if (typeof(pr_id) === 'undefined' || pr_id === '') { return; }
  if (!$("body").hasClass('small-table')) { toggle_small_view_proposal(table, selector); }
  $('input[name="' + input_name + '"]').val(pr_id);
  do_hash_helper(pr_id);
  $(selector).load(admin_url + url + '/' + pr_id);
}

function toggle_small_view_proposal(table, main_data) {
  "use strict";
  $("body").toggleClass('small-table');
  var tablewrap = $('#small-table');
  if (tablewrap.length === 0) { return; }
  var _visible = false;
  if (tablewrap.hasClass('col-md-5')) {
    tablewrap.removeClass('col-md-5').addClass('col-md-12');
    _visible = true;
    $('.toggle-small-view').find('i').removeClass('fa fa-angle-double-right').addClass('fa fa-angle-double-left');
  } else {
    tablewrap.addClass('col-md-5').removeClass('col-md-12');
    $('.toggle-small-view').find('i').removeClass('fa fa-angle-double-left').addClass('fa fa-angle-double-right');
  }
  var _table = $(table).DataTable();
  _table.columns(hidden_columns).visible(_visible, false);
  _table.columns.adjust();
  $(main_data).toggleClass('hide');
  $(window).trigger('resize');
}

function expenseSubmitHandler(form) {
  $.post(form.action, $(form).serialize()).done(function(response) {
    response = JSON.parse(response);
    if (response.commodityid && typeof(expenseDropzone) !== 'undefined' && expenseDropzone.getQueuedFiles().length > 0) {
      expenseDropzone.options.url = admin_url + 'item_catalog/add_commodity_attachment/' + response.commodityid;
      expenseDropzone.processQueue();
    } else {
      window.location.assign(response.url);
    }
  });
  return false;
}

function delete_contract_attachment(wrapper, id) {
  "use strict";
  if (confirm_delete()) {
    $.get(admin_url + 'item_catalog/delete_commodity_file/' + id, function (response) {
      if (response.success == true) {
        $(wrapper).parents('.dz-preview').remove();
        alert_float('success', "<?php echo _l('delete_commodity_file_success') ?>");
      } else {
        alert_float('danger', "<?php echo _l('delete_commodity_file_false') ?>");
      }
    }, 'json');
  }
  return false;
}

function edit_commodity_item(invoker){
  "use strict";
  $('#commodity_list-add-edit').modal('show');
  $('#commodity_item_id').empty().append(hidden_input('id',$(invoker).data('commodity_id')));
  $('.edit-commodity-title').removeClass('hide');
  $('.add-commodity-title').addClass('hide');
  $('#commodity_list-add-edit input[name="commodity_code"]').val($(invoker).data('commodity_code'));
  $('#commodity_list-add-edit input[name="commodity_barcode"]').val($(invoker).data('commodity_barcode'));
  $('#commodity_list-add-edit input[name="description"]').val($(invoker).data('description'));
  $('#commodity_list-add-edit textarea[name="long_description"]').val($(invoker).data('long_description'));
  $('#commodity_list-add-edit input[name="sku_code"]').val($(invoker).data('sku_code'));
  $('#commodity_list-add-edit input[name="sku_name"]').val($(invoker).data('sku_name'));
  $('#commodity_list-add-edit input[name="purchase_price"]').val($(invoker).data('purchase_price'));
  $('#commodity_list-add-edit select[name="unit_id"]').val($(invoker).data('unit_id')).change();
  $('#commodity_list-add-edit select[name="group_id"]').val($(invoker).data('group_id')).change();
  $('#commodity_list-add-edit select[name="tax"]').val($(invoker).data('tax') || '').change();
  $('#commodity_list-add-edit select[name="tax2"]').val($(invoker).data('tax2') || '').change();
  $('#commodity_list-add-edit input[name="rate"]').val($(invoker).data('rate'));
  $('#commodity_list-add-edit select[name="sub_group"]').val($(invoker).data('sub_group')).change();
  $.post(admin_url + 'item_catalog/get_commodity_file_url/' + $(invoker).data('commodity_id')).done(function(response) {
    response = JSON.parse(response);
    $('#images_old_preview').empty();
    if (response != '') {
      $('#images_old_preview').prepend(response.arr_images);
    }
  });
}

function new_commodity_item(){
  "use strict";
  $.post(admin_url + 'item_catalog/get_commodity_barcode').done(function(response) {
    response = JSON.parse(response);
    $('#commodity_list-add-edit input[name="commodity_barcode"]').val(response);
  });
  $('#commodity_list-add-edit').modal('show');
  $('#commodity_item_id').empty();
  $('.edit-commodity-title').addClass('hide');
  $('.add-commodity-title').removeClass('hide');
  $('.dropzone-previews').empty();
  $('#images_old_preview').empty();
  $('#commodity_list-add-edit').find('input[type="text"], input[type="number"], textarea').val('');
  $('#commodity_list-add-edit').find('select').val('').change();
}
</script>
</body>
</html>
