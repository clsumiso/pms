<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$group_meta = [
    'units' => [
        'icon' => 'fa-balance-scale',
        'add_label' => 'Add Unit',
        'modal_title_add' => 'Add Unit',
        'modal_title_edit' => 'Edit Unit',
        'fields' => ['unit_code', 'unit_name', 'unit_symbol', 'order', 'display', 'note'],
    ],
    'commodity_group' => [
        'icon' => 'fa-object-group',
        'add_label' => 'Add Commodity Group',
        'modal_title_add' => 'Add Commodity Group',
        'modal_title_edit' => 'Edit Commodity Group',
        'fields' => ['commodity_group_code', 'name', 'order', 'display', 'note'],
    ],
    'sub_group' => [
        'icon' => 'fa-sitemap',
        'add_label' => 'Add Sub Group',
        'modal_title_add' => 'Add Sub Group',
        'modal_title_edit' => 'Edit Sub Group',
        'fields' => ['sub_group_code', 'sub_group_name', 'group_id', 'order', 'display', 'note'],
    ],
    'vendor_category' => [
        'icon' => 'fa-tags',
        'add_label' => 'Add Vendor Category',
        'modal_title_add' => 'Add Vendor Category',
        'modal_title_edit' => 'Edit Vendor Category',
        'fields' => ['category_name', 'description'],
    ],
];
$active_meta = $group_meta[$group];
?>
<div id="wrapper">
    <div class="content">
        <div class="pm-page-header">
            <div>
                <h3><i class="fa fa-cog"></i><?php echo html_entity_decode($title); ?></h3>
                <div class="pm-subtitle"><?php echo _l('item_catalog_settings_intro'); ?></div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-3">
                <div class="pm-panel">
                    <div class="pm-panel-header"><span><i class="fa fa-bars"></i>Groups</span></div>
                    <div class="pm-panel-body item-catalog-settings-nav">
                        <?php foreach ($groups as $group_code => $group_label) { ?>
                            <a href="<?php echo admin_url('item_catalog/settings?group=' . $group_code); ?>" class="item-catalog-settings-link<?php echo $group === $group_code ? ' active' : ''; ?>">
                                <?php echo html_entity_decode($group_label); ?>
                            </a>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <div class="col-md-9">
                <div class="pm-panel">
                    <div class="pm-panel-header item-catalog-settings-header">
                        <span><i class="fa <?php echo $active_meta['icon']; ?>"></i><?php echo html_entity_decode($groups[$group]); ?></span>
                        <button type="button"
                                class="btn btn-info btn-sm item-catalog-settings-add-btn"
                                data-toggle="modal"
                                data-target="#item-catalog-settings-modal"
                                data-group="<?php echo htmlspecialchars($group); ?>"
                                data-mode="create">
                            <i class="fa fa-plus"></i> <?php echo htmlspecialchars($active_meta['add_label']); ?>
                        </button>
                    </div>
                    <div class="pm-panel-body item-catalog-settings-body">
                        <div class="item-catalog-settings-help">
                            <?php echo _l('item_catalog_settings_group_help_' . $group); ?>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered item-catalog-settings-table">
                                <thead>
                                <?php if ($group === 'units') { ?>
                                    <tr>
                                        <th>ID</th>
                                        <th>Unit Code</th>
                                        <th>Unit Name</th>
                                        <th>Unit Symbol</th>
                                        <th>Order</th>
                                        <th>Display</th>
                                        <th>Note</th>
                                        <th>Actions</th>
                                    </tr>
                                <?php } elseif ($group === 'commodity_group') { ?>
                                    <tr>
                                        <th>ID</th>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Order</th>
                                        <th>Display</th>
                                        <th>Note</th>
                                        <th>Actions</th>
                                    </tr>
                                <?php } elseif ($group === 'sub_group') { ?>
                                    <tr>
                                        <th>ID</th>
                                        <th>Code</th>
                                        <th>Name</th>
                                        <th>Commodity Group</th>
                                        <th>Order</th>
                                        <th>Display</th>
                                        <th>Note</th>
                                        <th>Actions</th>
                                    </tr>
                                <?php } else { ?>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Description</th>
                                        <th>Actions</th>
                                    </tr>
                                <?php } ?>
                                </thead>
                                <tbody>
                                <?php foreach ($settings_rows as $row) { ?>
                                    <?php
                                    $row_id = (int) ($group === 'units' ? ($row['unit_type_id'] ?? 0) : ($row['id'] ?? 0));
                                    $payload = htmlspecialchars(json_encode($row), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr>
                                        <?php if ($group === 'units') { ?>
                                            <td><?php echo $row_id; ?></td>
                                            <td><?php echo htmlspecialchars($row['unit_code'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['unit_name'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['unit_symbol'] ?? ''); ?></td>
                                            <td><?php echo (int) ($row['order'] ?? 0); ?></td>
                                            <td><span class="label label-<?php echo !empty($row['display']) ? 'success' : 'default'; ?>"><?php echo !empty($row['display']) ? 'Display' : 'Hidden'; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['note'] ?? ''); ?></td>
                                        <?php } elseif ($group === 'commodity_group') { ?>
                                            <td><?php echo $row_id; ?></td>
                                            <td><?php echo htmlspecialchars($row['commodity_group_code'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['name'] ?? ''); ?></td>
                                            <td><?php echo (int) ($row['order'] ?? 0); ?></td>
                                            <td><span class="label label-<?php echo !empty($row['display']) ? 'success' : 'default'; ?>"><?php echo !empty($row['display']) ? 'Display' : 'Hidden'; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['note'] ?? ''); ?></td>
                                        <?php } elseif ($group === 'sub_group') { ?>
                                            <td><?php echo $row_id; ?></td>
                                            <td><?php echo htmlspecialchars($row['sub_group_code'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['sub_group_name'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($group_lookup[(int) ($row['group_id'] ?? 0)]['name'] ?? 'Unknown Group'); ?></td>
                                            <td><?php echo (int) ($row['order'] ?? 0); ?></td>
                                            <td><span class="label label-<?php echo !empty($row['display']) ? 'success' : 'default'; ?>"><?php echo !empty($row['display']) ? 'Display' : 'Hidden'; ?></span></td>
                                            <td><?php echo htmlspecialchars($row['note'] ?? ''); ?></td>
                                        <?php } else { ?>
                                            <td><?php echo $row_id; ?></td>
                                            <td><?php echo htmlspecialchars($row['category_name'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['description'] ?? ''); ?></td>
                                        <?php } ?>
                                        <td class="item-catalog-settings-actions">
                                            <button type="button"
                                                    class="btn btn-default btn-icon item-catalog-settings-edit"
                                                    data-toggle="modal"
                                                    data-target="#item-catalog-settings-modal"
                                                    data-group="<?php echo htmlspecialchars($group); ?>"
                                                    data-mode="edit"
                                                    data-id="<?php echo $row_id; ?>"
                                                    data-row="<?php echo $payload; ?>">
                                                <i class="fa fa-pencil-square-o"></i>
                                            </button>
                                            <a href="<?php echo admin_url('item_catalog/settings/delete/' . $group . '/' . $row_id); ?>"
                                               class="btn btn-danger btn-icon _delete">
                                                <i class="fa fa-remove"></i>
                                            </a>
                                        </td>
                                    </tr>
                                <?php } ?>
                                <?php if (empty($settings_rows)) { ?>
                                    <tr>
                                        <td colspan="<?php echo $group === 'vendor_category' ? 4 : ($group === 'sub_group' ? 8 : 7); ?>" class="text-center text-muted">
                                            No records found yet for this settings group.
                                        </td>
                                    </tr>
                                <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="item-catalog-settings-modal" tabindex="-1" role="dialog">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="item-catalog-settings-form">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title" id="item-catalog-settings-modal-title"></h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="id" id="item-catalog-settings-id" value="">

                    <div class="item-catalog-settings-fields item-catalog-settings-fields-units">
                        <?php echo render_input('unit_code', 'unit_code'); ?>
                        <?php echo render_input('unit_name', 'unit_name'); ?>
                        <?php echo render_input('unit_symbol', 'unit_symbol'); ?>
                        <?php echo render_input('order', 'order', '', 'number'); ?>
                        <div class="checkbox checkbox-primary mtop10">
                            <input type="checkbox" name="display" id="units_display" value="1" checked>
                            <label for="units_display"><?php echo _l('display'); ?></label>
                        </div>
                        <?php echo render_textarea('note', 'note', ''); ?>
                    </div>

                    <div class="item-catalog-settings-fields item-catalog-settings-fields-commodity_group">
                        <?php echo render_input('commodity_group_code', 'commodity_group_code'); ?>
                        <?php echo render_input('name', 'commodity_group_name'); ?>
                        <?php echo render_input('commodity_group_order', 'order', '', 'number'); ?>
                        <div class="checkbox checkbox-primary mtop10">
                            <input type="checkbox" name="commodity_group_display" id="commodity_group_display" value="1" checked>
                            <label for="commodity_group_display"><?php echo _l('display'); ?></label>
                        </div>
                        <?php echo render_textarea('commodity_group_note', 'note', ''); ?>
                    </div>

                    <div class="item-catalog-settings-fields item-catalog-settings-fields-sub_group">
                        <?php echo render_input('sub_group_code', 'sub_group_code'); ?>
                        <?php echo render_input('sub_group_name', 'sub_group_name'); ?>
                        <div class="form-group">
                            <label for="sub_group_group_id" class="control-label"><?php echo _l('commodity_group'); ?></label>
                            <select name="group_id" id="sub_group_group_id" class="form-control">
                                <option value="">Select commodity group</option>
                                <?php foreach ($commodity_group_types as $group_row) { ?>
                                    <option value="<?php echo (int) $group_row['id']; ?>"><?php echo htmlspecialchars($group_row['name']); ?></option>
                                <?php } ?>
                            </select>
                        </div>
                        <?php echo render_input('sub_group_order', 'order', '', 'number'); ?>
                        <div class="checkbox checkbox-primary mtop10">
                            <input type="checkbox" name="sub_group_display" id="sub_group_display" value="1" checked>
                            <label for="sub_group_display"><?php echo _l('display'); ?></label>
                        </div>
                        <?php echo render_textarea('sub_group_note', 'note', ''); ?>
                    </div>

                    <div class="item-catalog-settings-fields item-catalog-settings-fields-vendor_category">
                        <?php echo render_input('category_name', 'name'); ?>
                        <?php echo render_textarea('description', 'description', ''); ?>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal"><?php echo _l('close'); ?></button>
                    <button type="submit" class="btn btn-info"><?php echo _l('submit'); ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = document.getElementById('item-catalog-settings-modal');
    var form = document.getElementById('item-catalog-settings-form');
    var title = document.getElementById('item-catalog-settings-modal-title');
    var idField = document.getElementById('item-catalog-settings-id');
    var groupConfig = <?php echo json_encode($group_meta); ?>;
    var activeGroup = <?php echo json_encode($group); ?>;

    function setFieldValue(name, value) {
        var field = form.querySelector('[name="' + name + '"]');
        if (!field) {
            return;
        }
        if (field.type === 'checkbox') {
            field.checked = String(value) === '1' || String(value).toLowerCase() === 'yes';
            return;
        }
        field.value = value == null ? '' : value;
    }

    function resetDisplayCheckboxes() {
        ['units_display', 'commodity_group_display', 'sub_group_display'].forEach(function (id) {
            var checkbox = document.getElementById(id);
            if (checkbox) {
                checkbox.checked = true;
            }
        });
    }

    function resetForm(group) {
        form.reset();
        idField.value = '';
        resetDisplayCheckboxes();
        form.action = <?php echo json_encode(admin_url('item_catalog/settings/save/')); ?> + group;
        form.querySelectorAll('.item-catalog-settings-fields').forEach(function (section) {
            section.style.display = 'none';
            section.querySelectorAll('input, select, textarea').forEach(function (field) {
                field.disabled = true;
            });
        });
        var activeSection = form.querySelector('.item-catalog-settings-fields-' + group);
        if (activeSection) {
            activeSection.style.display = 'block';
            activeSection.querySelectorAll('input, select, textarea').forEach(function (field) {
                field.disabled = false;
            });
        }
    }

    $('#item-catalog-settings-modal').on('show.bs.modal', function (event) {
        var button = $(event.relatedTarget);
        var group = button.data('group') || activeGroup;
        var mode = button.data('mode') || 'create';
        var row = button.data('row');
        if (typeof row === 'string') {
            try { row = JSON.parse(row); } catch (e) { row = null; }
        }

        resetForm(group);

        if (mode === 'edit' && row) {
            idField.value = button.data('id') || '';
            form.action = <?php echo json_encode(admin_url('item_catalog/settings/save/')); ?> + group + '/' + idField.value;
            title.textContent = groupConfig[group].modal_title_edit;

            if (group === 'units') {
                setFieldValue('unit_code', row.unit_code);
                setFieldValue('unit_name', row.unit_name);
                setFieldValue('unit_symbol', row.unit_symbol);
                setFieldValue('order', row.order);
                setFieldValue('display', row.display);
                setFieldValue('note', row.note);
            } else if (group === 'commodity_group') {
                setFieldValue('commodity_group_code', row.commodity_group_code);
                setFieldValue('name', row.name);
                setFieldValue('commodity_group_order', row.order);
                setFieldValue('commodity_group_display', row.display);
                setFieldValue('commodity_group_note', row.note);
            } else if (group === 'sub_group') {
                setFieldValue('sub_group_code', row.sub_group_code);
                setFieldValue('sub_group_name', row.sub_group_name);
                setFieldValue('group_id', row.group_id);
                setFieldValue('sub_group_order', row.order);
                setFieldValue('sub_group_display', row.display);
                setFieldValue('sub_group_note', row.note);
            } else if (group === 'vendor_category') {
                setFieldValue('category_name', row.category_name);
                setFieldValue('description', row.description);
            }
        } else {
            title.textContent = groupConfig[group].modal_title_add;
        }
    });
});
</script>
<?php init_tail(); ?>
</body>
</html>
