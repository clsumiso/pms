<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<div id="wrapper">
    <div class="content">
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_page_header(array(
                    'title' => _l('procurement_roles'),
                    'subtitle' => 'Procurement overview for role assignments and delegated approvals',
                    'icon' => 'fa-users'
                )); ?>
            </div>
        </div>

        <!-- Assign Role Form -->
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_panel_open('Assign Role', 'fa-user-plus'); ?>
                    <div class="panel-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Staff Member <span class="text-danger">*</span></label>
                                    <select class="form-control selectpicker" id="role_staff_id" data-live-search="true" required>
                                        <option value="">-- Select Staff --</option>
                                        <?php foreach ($staff as $s): ?>
                                        <option value="<?php echo $s['staffid']; ?>">
                                            <?php echo $s['firstname'] . ' ' . $s['lastname'] . ' (' . $s['email'] . ')'; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Role Type <span class="text-danger">*</span></label>
                                    <select class="form-control" id="role_type" required>
                                        <option value="">-- Select Role --</option>
                                        <?php foreach ($role_types as $key => $label): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Department <small class="text-muted">(for Dept Head / End User)</small></label>
                                    <select class="form-control selectpicker" id="role_department_id" data-live-search="true">
                                        <option value="">-- Optional --</option>
                                        <?php foreach ($departments as $d): ?>
                                        <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn btn-success btn-block" id="btnAssignRole">
                                        <i class="fa fa-plus"></i> Assign
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-12">
                                <div class="form-group" style="margin-bottom:0;">
                                    <label>Capabilities</label>
                                    <div id="roleCapabilityMatrix" style="border:1px solid #e1e7ef;border-radius:6px;padding:12px 14px;background:#f8fbf6;">
                                        <?php foreach ($capability_labels as $capability => $label): ?>
                                        <label class="checkbox-inline" style="display:inline-block;min-width:220px;margin:0 18px 10px 0;">
                                            <input type="checkbox" class="role-capability" value="<?php echo $capability; ?>"> <?php echo $label; ?>
                                        </label>
                                        <?php endforeach; ?>
                                    </div>
                                    <p class="text-muted" style="margin-top:6px;">Use these to control whether the assigned staff can see all PPMP records, only their own, create drafts, edit, delete, approve, or create purchase requests.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php echo procurement_panel_close(); ?>
            </div>
        </div>

        <!-- Current Roles -->
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_panel_open('Current Role Assignments', 'fa-table'); ?>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered dt-table">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Staff</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Department</th>
                                        <th>Capabilities</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($roles as $r): ?>
                                    <?php $role_is_effectively_active = !empty($r['is_active']) && !empty($r['staff_account_active']); ?>
                                    <tr>
                                        <td><?php echo $r['id']; ?></td>
                                        <td><?php echo $r['staff_name']; ?></td>
                                        <td><?php echo $r['email']; ?></td>
                                        <td>
                                            <span class="label label-primary"><?php echo procurement_role_label($r['role_type']); ?></span>
                                        </td>
                                        <td><?php echo $r['department_name'] ?? '--'; ?></td>
                                        <td><?php echo procurement_capability_badges($r['permissions']); ?></td>
                                        <td>
                                            <span class="label label-<?php echo $role_is_effectively_active ? 'success' : 'default'; ?>">
                                                <?php echo $role_is_effectively_active ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-info btn-edit-role"
                                                data-id="<?php echo $r['id']; ?>"
                                                data-staff="<?php echo htmlspecialchars($r['staff_name'], ENT_QUOTES, 'UTF-8'); ?>"
                                                data-role-type="<?php echo $r['role_type']; ?>"
                                                data-department-id="<?php echo (int) ($r['department_id'] ?? 0); ?>"
                                                data-is-active="<?php echo (int) $r['is_active']; ?>"
                                                data-permissions='<?php echo json_encode($r['permissions']); ?>'>
                                                <i class="fa fa-pencil"></i> Edit
                                            </button>
                                            <button type="button" class="btn btn-xs btn-danger btn-remove-role" data-id="<?php echo $r['id']; ?>">
                                                <i class="fa fa-trash"></i> Remove
                                            </button>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php echo procurement_panel_close(); ?>
            </div>
        </div>

        <!-- Delegation Section -->
        <div class="row">
            <div class="col-md-12">
                <?php echo procurement_panel_open('Authority Delegations', 'fa-exchange'); ?>
                    <div class="panel-body">
                        <p class="text-muted">Higher-level users can delegate their approval authority to another staff for a specified period.</p>

                        <div class="row mbot15">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Delegate To <span class="text-danger">*</span></label>
                                    <select class="form-control selectpicker" id="delegate_staff_id" data-live-search="true">
                                        <option value="">-- Select Staff --</option>
                                        <?php foreach ($staff as $s): ?>
                                        <option value="<?php echo $s['staffid']; ?>">
                                            <?php echo $s['firstname'] . ' ' . $s['lastname']; ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Role <span class="text-danger">*</span></label>
                                    <select class="form-control" id="delegate_role_type">
                                        <?php foreach ($role_types as $key => $label): ?>
                                        <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>From Date <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control datepicker" id="delegate_from" />
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>To Date <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control datepicker" id="delegate_to" />
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="form-group">
                                    <label>Reason</label>
                                    <input type="text" class="form-control" id="delegate_reason" placeholder="Optional" />
                                </div>
                            </div>
                            <div class="col-md-1">
                                <div class="form-group">
                                    <label>&nbsp;</label>
                                    <button type="button" class="btn btn-warning btn-block" id="btnDelegate">
                                        <i class="fa fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <?php if (!empty($delegations)): ?>
                        <table class="table table-condensed table-striped">
                            <thead>
                                <tr><th>Delegator</th><th>Delegate</th><th>Role</th><th>From</th><th>To</th><th>Reason</th><th>Action</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($delegations as $d): ?>
                                <tr>
                                    <td><?php echo $d['delegator_name']; ?></td>
                                    <td><?php echo $d['delegate_name']; ?></td>
                                    <td><?php echo procurement_role_label($d['role_type']); ?></td>
                                    <td><?php echo _d($d['date_from']); ?></td>
                                    <td><?php echo _d($d['date_to']); ?></td>
                                    <td><?php echo $d['reason']; ?></td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-danger btn-delete-delegation" data-id="<?php echo $d['id']; ?>">
                                            <i class="fa fa-trash"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p class="text-center text-muted">No active delegations.</p>
                        <?php endif; ?>
                    </div>
                <?php echo procurement_panel_close(); ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="editRoleModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#2d4a22;color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.8;"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-pencil"></i> Edit Procurement Role</h4>
            </div>
            <div class="modal-body">
                <input type="hidden" id="edit_role_id">
                <div class="form-group">
                    <label>Staff Member</label>
                    <input type="text" class="form-control" id="edit_role_staff" readonly>
                </div>
                <div class="form-group">
                    <label>Role Type</label>
                    <select class="form-control" id="edit_role_type">
                        <?php foreach ($role_types as $key => $label): ?>
                        <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Department</label>
                    <select class="form-control selectpicker" id="edit_role_department_id" data-live-search="true">
                        <option value="">-- Optional --</option>
                        <?php foreach ($departments as $d): ?>
                        <option value="<?php echo $d['id']; ?>"><?php echo $d['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status</label>
                    <select class="form-control" id="edit_role_status">
                        <option value="1">Active</option>
                        <option value="0">Inactive</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Capabilities</label>
                    <div id="editRoleCapabilityMatrix" style="border:1px solid #e1e7ef;border-radius:6px;padding:12px 14px;background:#f8fbf6;">
                        <?php foreach ($capability_labels as $capability => $label): ?>
                        <label class="checkbox-inline" style="display:inline-block;min-width:220px;margin:0 18px 10px 0;">
                            <input type="checkbox" class="edit-role-capability" value="<?php echo $capability; ?>"> <?php echo $label; ?>
                        </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="btnUpdateRole">
                    <i class="fa fa-save"></i> Save Changes
                </button>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
var admin_url = '<?php echo admin_url(); ?>';
var procurementRoleDefaults = <?php echo json_encode($role_capability_defaults); ?>;

$(function(){
    if ($.fn.DataTable) { $('.dt-table').DataTable(); }

    function setCapabilities($scope, capabilities){
        $scope.find('input[type="checkbox"]').prop('checked', false);
        $.each(capabilities || [], function(_, capability){
            $scope.find('input[value="' + capability + '"]').prop('checked', true);
        });
    }

    function getCapabilities(selector){
        return $(selector + ':checked').map(function(){ return $(this).val(); }).get();
    }

    $('#role_type').on('change', function(){
        setCapabilities($('#roleCapabilityMatrix'), procurementRoleDefaults[$(this).val()] || []);
    });

    $('#edit_role_type').on('change', function(){
        setCapabilities($('#editRoleCapabilityMatrix'), procurementRoleDefaults[$(this).val()] || []);
    });

    // Assign role
    $('#btnAssignRole').on('click', function(){
        var data = {
            staff_id: $('#role_staff_id').val(),
            role_type: $('#role_type').val(),
            department_id: $('#role_department_id').val(),
            permissions: getCapabilities('.role-capability')
        };
        if (!data.staff_id || !data.role_type) {
            alert_float('warning', 'Staff and Role are required.');
            return;
        }
        $.post(admin_url + 'procurement/settings/assign_role', data, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    $(document).on('click', '.btn-edit-role', function(){
        var permissions = $(this).data('permissions');
        if (typeof permissions === 'string') {
            permissions = JSON.parse(permissions);
        }
        $('#edit_role_id').val($(this).data('id'));
        $('#edit_role_staff').val($(this).data('staff'));
        $('#edit_role_type').val($(this).data('role-type'));
        $('#edit_role_department_id').selectpicker('val', $(this).data('department-id') || '');
        $('#edit_role_department_id').selectpicker('refresh');
        $('#edit_role_status').val($(this).data('is-active'));
        setCapabilities($('#editRoleCapabilityMatrix'), permissions || []);
        $('#editRoleModal').modal('show');
    });

    $('#btnUpdateRole').on('click', function(){
        var id = $('#edit_role_id').val();
        var data = {
            role_type: $('#edit_role_type').val(),
            department_id: $('#edit_role_department_id').val(),
            is_active: $('#edit_role_status').val(),
            permissions: getCapabilities('.edit-role-capability')
        };

        $.post(admin_url + 'procurement/settings/update_role/' + id, data, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    // Remove role
    $(document).on('click', '.btn-remove-role', function(){
        if (!confirm('Remove this role assignment?')) return;
        var id = $(this).data('id');
        $.post(admin_url + 'procurement/settings/remove_role/' + id, {}, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    // Delegate
    $('#btnDelegate').on('click', function(){
        var data = {
            delegate_staff_id: $('#delegate_staff_id').val(),
            role_type: $('#delegate_role_type').val(),
            date_from: $('#delegate_from').val(),
            date_to: $('#delegate_to').val(),
            reason: $('#delegate_reason').val()
        };
        if (!data.delegate_staff_id || !data.date_from || !data.date_to) {
            alert_float('warning', 'Please fill in all required fields.');
            return;
        }
        $.post(admin_url + 'procurement/settings/create_delegation', data, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });

    // Delete delegation
    $(document).on('click', '.btn-delete-delegation', function(){
        if (!confirm('Remove this delegation?')) return;
        var id = $(this).data('id');
        $.post(admin_url + 'procurement/settings/delete_delegation/' + id, {}, function(response){
            var res = JSON.parse(response);
            if (res.success) { alert_float('success', res.message); location.reload(); }
            else { alert_float('danger', res.message); }
        });
    });
});
</script>
