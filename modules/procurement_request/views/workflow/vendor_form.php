<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$vendor = is_object($vendor ?? null) ? $vendor : (object) [];
$vendor_contacts = $vendor_contacts ?? [];
$form_action = $vendor_form_action ?? admin_url('procurement_request/workflow/vendors/save');
$participation_filters = $participation_filters ?? [];
$participation_pagination = $participation_pagination ?? ['page' => 1, 'per_page' => 10, 'total' => 0, 'total_pages' => 1];
$vendor_participation_rows = $vendor_participation_rows ?? [];
$return_url = trim((string) ($return_url ?? ''));
$prefill_company_name = trim((string) ($prefill_company_name ?? ''));
$next_action = trim((string) ($next_action ?? ''));
$originating_pr_id = (int) ($pr_id ?? 0);
$mode_of_procurement_id = (int) ($mode_of_procurement_id ?? 0);
$procurement_mode_label = trim((string) ($procurement_mode_label ?? ''));
$rfq_required_vendor_documents = $rfq_required_vendor_documents ?? [];
function vendor_participation_page_url($vendor_id, $page, $filters)
{
    $query = [
        'participation_search' => $filters['search'] ?? '',
        'participation_per_page' => $filters['per_page'] ?? 10,
        'participation_sort_by' => $filters['sort_by'] ?? 'pr_number',
        'participation_sort_order' => $filters['sort_order'] ?? 'desc',
        'participation_page' => $page,
    ];
    return admin_url('procurement_request/workflow/vendor_edit/' . (int) $vendor_id . '?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
function vendor_participation_sort_url($vendor_id, $column, $filters)
{
    $current_sort = (string) ($filters['sort_by'] ?? '');
    $current_order = strtolower((string) ($filters['sort_order'] ?? 'asc'));
    $query = [
        'participation_search' => $filters['search'] ?? '',
        'participation_per_page' => $filters['per_page'] ?? 10,
        'participation_sort_by' => $column,
        'participation_sort_order' => ($current_sort === $column && $current_order === 'asc') ? 'desc' : 'asc',
        'participation_page' => 1,
    ];
    return admin_url('procurement_request/workflow/vendor_edit/' . (int) $vendor_id . '?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}
$participation_row_start = ((int) ($participation_pagination['page'] ?? 1) - 1) * (int) ($participation_pagination['per_page'] ?? 10);
?>
<div id="wrapper">
<div class="content">
    <?php echo pr_page_header([
        'icon' => 'fa-building-o',
        'title' => !empty($vendor->id) ? 'Edit Vendor' : 'Add Vendor',
        'subtitle' => 'Maintain company details and multiple vendor contacts from the registry workspace.',
        'actions' => '<a href="' . ($return_url !== '' ? $return_url : admin_url('procurement_request/workflow/vendors')) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> ' . ($return_url !== '' ? 'Back to RFQ' : 'Back to Vendor List') . '</a>',
    ]); ?>

    <?php if (!empty($rfq_required_vendor_documents)): ?>
        <div class="alert alert-info">
            <strong>RFQ Documentary Requirement Reminder:</strong>
            <?php echo htmlspecialchars($procurement_mode_label !== '' ? $procurement_mode_label : 'Selected procurement mode'); ?>
            currently requires <?php echo count($rfq_required_vendor_documents); ?> vendor document<?php echo count($rfq_required_vendor_documents) === 1 ? '' : 's'; ?> for RFQ response.
            Save this vendor first, then upload or validate the following in Vendor Documents:
            <?php echo htmlspecialchars(implode(', ', array_map(function ($row) { return (string) ($row['requirement_text'] ?? 'Requirement'); }, $rfq_required_vendor_documents))); ?>.
        </div>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-8">
            <div class="pm-panel">
                <div class="pm-panel-header">
                    <span><i class="fa fa-pencil"></i> Vendor Details</span>
                </div>
                <div class="pm-panel-body" style="padding:15px;">
                    <form method="post" action="<?php echo $form_action; ?>">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="vendor_id" value="<?php echo (int) ($vendor->id ?? 0); ?>">
                        <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($return_url); ?>">
                        <input type="hidden" name="next_action" value="<?php echo htmlspecialchars($next_action); ?>">
                        <input type="hidden" name="pr_id" value="<?php echo $originating_pr_id; ?>">
                        <input type="hidden" name="mode_of_procurement_id" value="<?php echo $mode_of_procurement_id; ?>">

                        <div class="form-group">
                            <label>Company Name</label>
                            <input type="text" name="company_name" class="form-control" required value="<?php echo htmlspecialchars(($vendor->company_name ?? '') !== '' ? (string) $vendor->company_name : $prefill_company_name); ?>">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Company Email</label>
                                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($vendor->email ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Company Contact Number</label>
                                    <input type="text" name="contact_number" class="form-control" value="<?php echo htmlspecialchars($vendor->contact_number ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>TIN</label>
                                    <input type="text" name="tin" class="form-control" value="<?php echo htmlspecialchars($vendor->tin ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Service Channel</label>
                                    <input type="text" name="service_channel" class="form-control" value="<?php echo htmlspecialchars($vendor->service_channel ?? ''); ?>" placeholder="Email, walk-in, courier, PhilGEPS, etc.">
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Vendor Type</label>
                                    <select name="vendor_type" class="form-control">
                                        <?php $selected_type = $vendor->vendor_type ?? 'general'; ?>
                                        <?php foreach (['general' => 'General', 'inside_clsu' => 'Inside CLSU', 'outside_clsu' => 'Outside CLSU', 'exclusive' => 'Exclusive / Direct Contracting'] as $type => $label): ?>
                                            <option value="<?php echo $type; ?>" <?php echo $selected_type === $type ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="checkbox checkbox-primary" style="margin-top:30px;">
                                    <input type="checkbox" name="is_active" id="vendor-active" value="1" <?php echo empty($vendor->id) || !empty($vendor->is_active) ? 'checked' : ''; ?>>
                                    <label for="vendor-active">Active vendor</label>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Address</label>
                            <textarea name="address" class="form-control" rows="3"><?php echo htmlspecialchars($vendor->address ?? ''); ?></textarea>
                        </div>

                        <div class="pm-panel" style="margin-bottom:15px;">
                            <div class="pm-panel-header"><span><i class="fa fa-users"></i> Vendor Contacts</span></div>
                            <div class="pm-panel-body" style="padding:12px;">
                                <div id="vendor-contact-rows">
                                    <?php foreach ($vendor_contacts as $index => $contact): ?>
                                        <div class="vendor-contact-row panel panel-default" style="padding:12px; margin-bottom:12px;">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Contact Name</label>
                                                        <input type="text" name="vendor_contact_name[]" class="form-control" value="<?php echo htmlspecialchars($contact->contact_name ?? ''); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Position Title</label>
                                                        <input type="text" name="vendor_contact_position_title[]" class="form-control" value="<?php echo htmlspecialchars($contact->position_title ?? ''); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Email</label>
                                                        <input type="email" name="vendor_contact_email[]" class="form-control" value="<?php echo htmlspecialchars($contact->email ?? ''); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="form-group">
                                                        <label>Contact Number</label>
                                                        <input type="text" name="vendor_contact_number[]" class="form-control" value="<?php echo htmlspecialchars($contact->contact_number ?? ''); ?>">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label>Notes</label>
                                                <textarea name="vendor_contact_notes[]" class="form-control" rows="2"><?php echo htmlspecialchars($contact->notes ?? ''); ?></textarea>
                                            </div>
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <div class="checkbox checkbox-primary">
                                                        <input type="checkbox" name="vendor_contact_is_primary[]" id="vendor-contact-primary-<?php echo (int) $index; ?>" value="<?php echo (int) $index; ?>" <?php echo !empty($contact->is_primary) ? 'checked' : ''; ?>>
                                                        <label for="vendor-contact-primary-<?php echo (int) $index; ?>">Primary contact</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="checkbox checkbox-primary">
                                                        <input type="checkbox" name="vendor_contact_is_active[]" id="vendor-contact-active-<?php echo (int) $index; ?>" value="<?php echo (int) $index; ?>" <?php echo !isset($contact->is_active) || !empty($contact->is_active) ? 'checked' : ''; ?>>
                                                        <label for="vendor-contact-active-<?php echo (int) $index; ?>">Active</label>
                                                    </div>
                                                </div>
                                                <div class="col-md-2 text-right">
                                                    <button type="button" class="btn btn-danger btn-sm btn-remove-contact-row" style="margin-top:24px;"><i class="fa fa-trash"></i></button>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <button type="button" class="btn btn-default btn-sm" id="btn-add-contact-row"><i class="fa fa-plus"></i> Add Contact</button>
                            </div>
                        </div>

                        <div>
                            <button type="submit" class="btn btn-success"><i class="fa fa-save"></i> Save Vendor</button>
                            <a href="<?php echo $return_url !== '' ? $return_url : admin_url('procurement_request/workflow/vendors'); ?>" class="btn btn-default">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="pm-panel">
                <div class="pm-panel-header">
                    <span><i class="fa fa-info-circle"></i> Registry Notes</span>
                </div>
                <div class="pm-panel-body" style="padding:15px;">
                    <p class="text-muted" style="margin-bottom:10px;">Use this page for reusable vendor master data only.</p>
                    <ul style="padding-left:18px; margin-bottom:0;">
                        <li>Company fields stay on the vendor record.</li>
                        <li>People-specific details belong under Vendor Contacts.</li>
                        <li>Documents and product history are managed from their own pages after saving the vendor.</li>
                    </ul>
                    <?php if (!empty($vendor->id)): ?>
                        <hr>
                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_products/' . (int) $vendor->id); ?>" class="btn btn-info btn-sm btn-block"><i class="fa fa-tags"></i> Show Products</a>
                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) $vendor->id . '?' . http_build_query(array_filter(['return_url' => $return_url !== '' ? rawurlencode($return_url) : '', 'pr_id' => $originating_pr_id ?: null, 'mode_of_procurement_id' => $mode_of_procurement_id ?: null], function ($value) { return $value !== '' && $value !== null; }))); ?>" class="btn btn-primary btn-sm btn-block"><i class="fa fa-file-text-o"></i> Manage Vendor Documents</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($vendor->id)): ?>
        <div class="pm-panel">
            <div class="pm-panel-header">
                <span><i class="fa fa-history"></i> Vendor Participation History</span>
            </div>
            <div class="pm-panel-body">
                <form method="get" action="<?php echo admin_url('procurement_request/workflow/vendor_edit/' . (int) $vendor->id); ?>" class="pm-request-toolbar">
                    <div class="pm-request-toolbar-search">
                        <label>Search</label>
                        <input type="text" name="participation_search" class="form-control" value="<?php echo htmlspecialchars($participation_filters['search'] ?? ''); ?>" placeholder="Search PR number, quotation number, or PO number">
                    </div>
                    <div class="pm-request-toolbar-group">
                        <label>Rows</label>
                        <select name="participation_per_page" class="form-control">
                            <?php foreach ([10, 15, 25, 50] as $size): ?>
                                <option value="<?php echo $size; ?>" <?php echo (int) ($participation_filters['per_page'] ?? 10) === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="pm-request-toolbar-actions">
                        <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Filter</button>
                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_edit/' . (int) $vendor->id); ?>" class="btn btn-default">Reset</a>
                    </div>
                </form>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered">
                        <thead>
                            <tr>
                                <th style="width:6%;">#</th>
                                <th><a href="<?php echo vendor_participation_sort_url((int) $vendor->id, 'pr_number', $participation_filters); ?>" style="color:inherit;">PR Number</a></th>
                                <th><a href="<?php echo vendor_participation_sort_url((int) $vendor->id, 'procurement_type', $participation_filters); ?>" style="color:inherit;">Procurement Type</a></th>
                                <th><a href="<?php echo vendor_participation_sort_url((int) $vendor->id, 'quotation_number', $participation_filters); ?>" style="color:inherit;">Quotation</a></th>
                                <th><a href="<?php echo vendor_participation_sort_url((int) $vendor->id, 'quoted_at', $participation_filters); ?>" style="color:inherit;">Quoted At</a></th>
                                <th><a href="<?php echo vendor_participation_sort_url((int) $vendor->id, 'po_number', $participation_filters); ?>" style="color:inherit;">PO Number</a></th>
                                <th>Status Tags</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($vendor_participation_rows)): ?>
                                <tr><td colspan="7" class="text-center text-muted">No participation records found for this vendor.</td></tr>
                            <?php else: ?>
                                <?php foreach ($vendor_participation_rows as $row): ?>
                                    <tr>
                                        <td><?php echo (int) (++$participation_row_start); ?></td>
                                        <td>
                                            <a href="<?php echo admin_url('procurement_request/purchase_request/view/' . (int) $row->pr_id); ?>">
                                                <?php echo htmlspecialchars($row->pr_number ?: 'PR#' . $row->pr_id); ?>
                                            </a>
                                        </td>
                                        <td><?php echo htmlspecialchars(strtoupper($row->procurement_type ?: 'svp')); ?></td>
                                        <td><?php echo htmlspecialchars($row->quotation_number ?: '—'); ?></td>
                                        <td><?php echo !empty($row->quoted_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime((string) $row->quoted_at))) : '—'; ?></td>
                                        <td><?php echo htmlspecialchars($row->po_number ?: '—'); ?></td>
                                        <td>
                                            <?php if (empty($row->status_tags)): ?>
                                                <span class="text-muted">No tags</span>
                                            <?php else: ?>
                                                <?php foreach ($row->status_tags as $tag): ?>
                                                    <span class="label label-<?php echo htmlspecialchars($tag['class']); ?>" style="margin-right:4px;"><?php echo htmlspecialchars($tag['label']); ?></span>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <?php if (($participation_pagination['total_pages'] ?? 1) > 1): ?>
                    <nav aria-label="Participation pagination">
                        <ul class="pagination" style="margin:0;">
                            <?php for ($page = 1; $page <= (int) $participation_pagination['total_pages']; $page++): ?>
                                <li class="<?php echo $page === (int) $participation_pagination['page'] ? 'active' : ''; ?>">
                                    <a href="<?php echo vendor_participation_page_url((int) $vendor->id, $page, $participation_filters); ?>"><?php echo $page; ?></a>
                                </li>
                            <?php endfor; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
</div>
<script>
$(function () {
    function refreshContactRowIndexes() {
        $('#vendor-contact-rows .vendor-contact-row').each(function(index){
            $(this).find('input[name="vendor_contact_is_primary[]"]').val(index).attr('id', 'vendor-contact-primary-' + index);
            $(this).find('label[for^="vendor-contact-primary-"]').attr('for', 'vendor-contact-primary-' + index);
            $(this).find('input[name="vendor_contact_is_active[]"]').val(index).attr('id', 'vendor-contact-active-' + index);
            $(this).find('label[for^="vendor-contact-active-"]').attr('for', 'vendor-contact-active-' + index);
        });
    }

    $('#btn-add-contact-row').on('click', function(){
        $('#vendor-contact-rows').append(
            '<div class="vendor-contact-row panel panel-default" style="padding:12px; margin-bottom:12px;">'
                + '<div class="row"><div class="col-md-6"><div class="form-group"><label>Contact Name</label><input type="text" name="vendor_contact_name[]" class="form-control"></div></div><div class="col-md-6"><div class="form-group"><label>Position Title</label><input type="text" name="vendor_contact_position_title[]" class="form-control"></div></div></div>'
                + '<div class="row"><div class="col-md-6"><div class="form-group"><label>Email</label><input type="email" name="vendor_contact_email[]" class="form-control"></div></div><div class="col-md-6"><div class="form-group"><label>Contact Number</label><input type="text" name="vendor_contact_number[]" class="form-control"></div></div></div>'
                + '<div class="form-group"><label>Notes</label><textarea name="vendor_contact_notes[]" class="form-control" rows="2"></textarea></div>'
                + '<div class="row"><div class="col-md-6"><div class="checkbox checkbox-primary"><input type="checkbox" name="vendor_contact_is_primary[]"><label>Primary contact</label></div></div><div class="col-md-4"><div class="checkbox checkbox-primary"><input type="checkbox" name="vendor_contact_is_active[]" checked><label>Active</label></div></div><div class="col-md-2 text-right"><button type="button" class="btn btn-danger btn-sm btn-remove-contact-row" style="margin-top:24px;"><i class="fa fa-trash"></i></button></div></div>'
            + '</div>'
        );
        refreshContactRowIndexes();
    });

    $(document).on('click', '.btn-remove-contact-row', function(){
        if ($('#vendor-contact-rows .vendor-contact-row').length === 1) {
            $(this).closest('.vendor-contact-row').find('input[type="text"], input[type="email"], textarea').val('');
            return;
        }
        $(this).closest('.vendor-contact-row').remove();
        refreshContactRowIndexes();
    });

    refreshContactRowIndexes();
});
</script>
<?php init_tail(); ?>
</body>
</html>
