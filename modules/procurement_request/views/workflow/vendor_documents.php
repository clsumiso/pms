<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$vendor = is_object($vendor ?? null) ? $vendor : (object) [];
$documents = $documents ?? [];
$document_filters = $document_filters ?? [];
$pagination = $pagination ?? ['page' => 1, 'per_page' => 10, 'total' => 0, 'total_pages' => 1];
$document_versions_map = $document_versions_map ?? [];
$document_versions_with_deleted_map = $document_versions_with_deleted_map ?? [];
$edit_document = is_object($edit_document ?? null) ? $edit_document : (object) [];
$is_edit_document = !empty($edit_document->id);
$return_url = trim((string) ($return_url ?? ''));
$originating_pr_id = (int) ($originating_pr_id ?? 0);
$procurement_mode_id = (int) ($procurement_mode_id ?? 0);
$procurement_mode_label = trim((string) ($procurement_mode_label ?? ''));
$rfq_required_vendor_documents = $rfq_required_vendor_documents ?? [];
$rfq_requirement_filter_mode = (string) ($rfq_requirement_filter_mode ?? 'none');
function vendor_documents_page_url($vendor_id, $page, $filters)
{
    $query = $filters;
    $query['page'] = $page;
    return admin_url('procurement_request/workflow/vendor_documents/' . (int) $vendor_id . '?' . http_build_query(array_filter($query, function ($value) {
        return $value !== '' && $value !== null;
    })));
}

function vendor_document_preview_button($file_path, $document_name, $extra_class = '', $label = 'View')
{
    $path = trim((string) $file_path);
    if ($path === '') {
        return '';
    }

    $url = site_url($path);
    $class = trim('btn btn-info btn-xs vendor-document-preview-link ' . $extra_class);
    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $title = htmlspecialchars((string) $document_name);
    $button_label = htmlspecialchars((string) $label);

    return '<button type="button" class="' . htmlspecialchars($class) . '" data-file-url="' . htmlspecialchars($url) . '" data-file-name="' . $title . '" data-file-extension="' . htmlspecialchars($extension) . '"><i class="fa fa-eye"></i> ' . $button_label . '</button>';
}

function vendor_document_delete_button($action, $vendor_document_id, $version_id = 0, $label = 'Delete')
{
    $button_label = htmlspecialchars((string) $label);
    $action_url = htmlspecialchars((string) $action);
    $document_action = $version_id > 0 ? 'delete_document_version' : 'delete_document';

    return '<button type="button" class="btn btn-danger btn-xs vendor-document-delete-trigger"'
        . ' data-action-url="' . $action_url . '"'
        . ' data-document-action="' . htmlspecialchars($document_action) . '"'
        . ' data-vendor-document-id="' . (int) $vendor_document_id . '"'
        . ' data-version-id="' . (int) $version_id . '">'
        . '<i class="fa fa-trash"></i> ' . $button_label . '</button>';
}
?>
<style>
    .vendor-document-preview-stage {
        width: 100%;
        height: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: auto;
        background: #f4f7fb;
        border-radius: 4px;
    }

    .vendor-document-preview-image {
        max-width: 100%;
        max-height: 100%;
        transform-origin: center center;
        transition: transform 0.15s ease;
    }

    .vendor-document-preview-toolbar {
        display: flex;
        gap: 8px;
        align-items: center;
        flex-wrap: wrap;
    }

    .vendor-document-preview-toolbar .btn {
        min-width: 40px;
    }

    .vendor-document-table thead th {
        background: #6b7d1f;
        color: #fff;
        border-color: #62731c;
    }

    .vendor-document-table tr.vendor-document-current-row td {
        background: #e8f5d8;
    }

    .vendor-document-table tr.vendor-document-deleted-row td {
        background: #f4f4f4;
        color: #777;
        text-decoration: line-through;
    }

    .vendor-document-card-header {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        align-items: flex-start;
        cursor: pointer;
    }

    .vendor-document-card-header .vendor-document-toggle {
        min-width: 42px;
    }

    .vendor-document-card-body {
        margin-top: 10px;
    }
</style>
<div id="wrapper">
<div class="content">
    <?php echo pr_page_header([
        'icon' => 'fa-file-text-o',
        'title' => 'Manage Vendor Documents',
        'subtitle' => 'Manage vendor document information and file versions for ' . htmlspecialchars($vendor->company_name ?? 'this vendor') . '.',
        'actions' => '<a href="' . admin_url('procurement_request/workflow/vendor_edit/' . (int) ($vendor->id ?? 0) . '?' . http_build_query(array_filter(['return_url' => $return_url !== '' ? rawurlencode($return_url) : '', 'pr_id' => $originating_pr_id ?: null, 'mode_of_procurement_id' => $procurement_mode_id ?: null], function ($value) { return $value !== '' && $value !== null; }))) . '" class="btn btn-default btn-sm"><i class="fa fa-pencil"></i> Edit Vendor</a> <a href="' . ($return_url !== '' ? $return_url : admin_url('procurement_request/workflow/vendors')) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> ' . ($return_url !== '' ? 'Back to RFQ' : 'Back to Vendor List') . '</a>',
    ]); ?>

    <?php if (!empty($rfq_required_vendor_documents)): ?>
        <div class="alert alert-info">
            <strong>Required for RFQ response:</strong>
            <?php echo htmlspecialchars($procurement_mode_label !== '' ? $procurement_mode_label : 'Selected procurement mode'); ?>
            requires the following vendor documents before this vendor should proceed in RFQ:
            <?php echo htmlspecialchars(implode(', ', array_map(function ($row) { return (string) ($row['requirement_text'] ?? 'Requirement'); }, $rfq_required_vendor_documents))); ?>.
        </div>
        <?php if ($rfq_requirement_filter_mode === 'all_active_fallback'): ?>
            <div class="alert alert-warning">
                No documentary requirement is currently tagged as <strong>Required for RFQ response</strong> in Procurement Settings for this mode yet. Showing all active procurement-mode documentary requirements so Buyers Clerk can still map uploaded vendor documents.
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="row">
        <div class="col-md-5">
            <div class="pm-panel">
                <div class="pm-panel-header">
                    <span><i class="fa fa-pencil"></i> <?php echo $is_edit_document ? 'Edit Vendor Document' : 'Add Vendor Document'; ?></span>
                </div>
                <div class="pm-panel-body" style="padding:15px;">
                    <form method="post" action="<?php echo admin_url('procurement_request/workflow/save_vendor_document/' . (int) ($vendor->id ?? 0)); ?>">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="document_id" value="<?php echo (int) ($edit_document->id ?? 0); ?>">
                        <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($return_url); ?>">
                        <input type="hidden" name="pr_id" value="<?php echo $originating_pr_id; ?>">
                        <input type="hidden" name="mode_of_procurement_id" value="<?php echo $procurement_mode_id; ?>">

                        <?php if (!empty($rfq_required_vendor_documents)): ?>
                            <div class="form-group">
                                <label>Map to Documentary Requirement</label>
                                <select name="requirement_id" id="vendor-document-requirement-id" class="form-control">
                                    <option value="">Custom / not tied to RFQ requirement</option>
                                    <?php foreach ($rfq_required_vendor_documents as $requirement_row): ?>
                                        <option
                                            value="<?php echo (int) ($requirement_row['id'] ?? 0); ?>"
                                            data-document-name="<?php echo htmlspecialchars((string) ($requirement_row['requirement_text'] ?? '')); ?>"
                                            data-requires-registration="<?php echo !empty($requirement_row['requires_registration_date']) ? '1' : '0'; ?>"
                                            data-requires-expiration="<?php echo !empty($requirement_row['requires_expiration_date']) ? '1' : '0'; ?>"
                                            <?php echo (int) ($edit_document->requirement_id ?? 0) === (int) ($requirement_row['id'] ?? 0) ? 'selected' : ''; ?>
                                        >
                                            <?php echo htmlspecialchars((string) ($requirement_row['requirement_text'] ?? 'Requirement')); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="text-muted" style="margin-top:6px;">Use this when Buyers Clerk needs to map the uploaded vendor document to the RFQ documentary requirement.</div>
                            </div>
                        <?php endif; ?>

                        <div class="form-group">
                            <label>Document Name</label>
                            <input type="text" name="document_name" id="vendor-document-name" class="form-control" required value="<?php echo htmlspecialchars($edit_document->document_name ?? ''); ?>" placeholder="Example: Mayor's Permit">
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" name="has_registration_date" id="has-registration-date" value="1" <?php echo !empty($edit_document->has_registration_date) ? 'checked' : ''; ?>>
                                    <label for="has-registration-date">Has registration date</label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="checkbox checkbox-primary">
                                    <input type="checkbox" name="has_expiration_date" id="has-expiration-date" value="1" <?php echo !empty($edit_document->has_expiration_date) ? 'checked' : ''; ?>>
                                    <label for="has-expiration-date">Has expiration date</label>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Registration Date</label>
                                    <input type="date" name="registration_date" class="form-control" value="<?php echo htmlspecialchars($edit_document->registration_date ?? ''); ?>">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Expiration Date</label>
                                    <input type="date" name="expiration_date" class="form-control" value="<?php echo htmlspecialchars($edit_document->expiration_date ?? ''); ?>">
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control" rows="2"><?php echo htmlspecialchars($edit_document->remarks ?? ''); ?></textarea>
                        </div>
                        <div class="checkbox checkbox-primary">
                            <input type="checkbox" name="is_active" id="vendor-document-active" value="1" <?php echo !$is_edit_document || !empty($edit_document->is_active) ? 'checked' : ''; ?>>
                            <label for="vendor-document-active">Active document record</label>
                        </div>
                        <p class="text-muted" style="margin-top:12px;">
                            <?php echo $is_edit_document
                                ? 'Use this form for vendor document information only. Upload new file versions from the Vendor Document Library.'
                                : 'Create the document record first, then use the Vendor Document Library to upload file versions.'; ?>
                        </p>
                        <div style="margin-top:15px;">
                            <button type="submit" class="btn btn-primary"><i class="fa fa-save"></i> <?php echo $is_edit_document ? 'Save Document Info' : 'Create Document Record'; ?></button>
                            <?php if ($is_edit_document): ?>
                                <a href="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) ($vendor->id ?? 0) . '?' . http_build_query(array_filter(['return_url' => $return_url !== '' ? rawurlencode($return_url) : '', 'pr_id' => $originating_pr_id ?: null, 'mode_of_procurement_id' => $procurement_mode_id ?: null], function ($value) { return $value !== '' && $value !== null; }))); ?>" class="btn btn-default">Cancel</a>
                            <?php endif; ?>
                        </div>
                    </form>

                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="pm-panel">
                <div class="pm-panel-header">
                    <span><i class="fa fa-folder-open"></i> Vendor Document Library</span>
                </div>
                <div class="pm-panel-body">
                    <form method="get" action="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) ($vendor->id ?? 0)); ?>" class="pm-request-toolbar">
                        <div class="pm-request-toolbar-search">
                            <label>Search</label>
                            <input type="text" name="search" class="form-control" value="<?php echo htmlspecialchars($document_filters['search'] ?? ''); ?>" placeholder="Search document name, remarks, or file name">
                        </div>
                        <div class="pm-request-toolbar-group">
                            <label>Rows</label>
                            <select name="per_page" class="form-control">
                                <?php foreach ([10, 15, 25, 50] as $size): ?>
                                    <option value="<?php echo $size; ?>" <?php echo (int) ($document_filters['per_page'] ?? 10) === $size ? 'selected' : ''; ?>><?php echo $size; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="pm-request-toolbar-actions">
                            <button type="submit" class="btn btn-info"><i class="fa fa-search"></i> Filter</button>
                            <a href="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) ($vendor->id ?? 0)); ?>" class="btn btn-default">Reset</a>
                        </div>
                    </form>

                    <?php if (empty($documents)): ?>
                        <div class="text-muted">No vendor documents matched the current search.</div>
                    <?php else: ?>
                        <?php foreach ($documents as $document): ?>
                            <?php $versions = $document_versions_map[(int) ($document->id ?? 0)] ?? []; ?>
                            <?php $all_versions = $document_versions_with_deleted_map[(int) ($document->id ?? 0)] ?? []; ?>
                            <?php $summary_versions = array_slice($versions, 0, 2); ?>
                            <div class="panel panel-default" style="padding:12px; margin-bottom:12px;">
                                <div class="vendor-document-card-header" data-toggle="collapse" data-target="#vendor-document-card-body-<?php echo (int) ($document->id ?? 0); ?>" aria-expanded="false" aria-controls="vendor-document-card-body-<?php echo (int) ($document->id ?? 0); ?>">
                                    <div>
                                        <strong><?php echo htmlspecialchars((string) ($document->document_name ?? 'Document')); ?></strong>
                                        <div class="text-muted" style="margin-top:4px;">
                                            <?php if (!empty($document->requirement_id)): ?>Mapped to RFQ requirement | <?php endif; ?>
                                            <?php if (!empty($document->has_registration_date)): ?>Registration date required<?php else: ?>No registration date<?php endif; ?>
                                            |
                                            <?php if (!empty($document->has_expiration_date)): ?>Expiration date required<?php else: ?>No expiration date<?php endif; ?>
                                            <?php if (!empty($document->version_no)): ?> | Current Version: v<?php echo (int) $document->version_no; ?><?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <span class="label label-<?php echo $document->status === 'expired' ? 'warning' : ($document->status === 'inactive' ? 'default' : ($document->status === 'valid' ? 'success' : 'danger')); ?>">
                                            <?php echo htmlspecialchars($document->status_text ?? 'Missing'); ?>
                                        </span>
                                        <div class="text-muted" style="font-size:11px; margin-top:6px;"><?php echo htmlspecialchars($document->status_message ?? ''); ?></div>
                                        <button type="button" class="btn btn-default btn-xs vendor-document-toggle" style="margin-top:8px;">
                                            <i class="fa fa-chevron-down"></i>
                                        </button>
                                    </div>
                                </div>
                                <div id="vendor-document-card-body-<?php echo (int) ($document->id ?? 0); ?>" class="collapse vendor-document-card-body">
                                    <div class="row">
                                        <div class="col-md-4"><strong>Registration</strong><div><?php echo !empty($document->registration_date) ? htmlspecialchars(date('M d, Y', strtotime((string) $document->registration_date))) : '—'; ?></div></div>
                                        <div class="col-md-4"><strong>Expiration</strong><div><?php echo !empty($document->expiration_date) ? htmlspecialchars(date('M d, Y', strtotime((string) $document->expiration_date))) : '—'; ?></div></div>
                                    </div>
                                    <?php if (!empty($document->remarks)): ?>
                                        <div style="margin-top:10px;"><strong>Remarks</strong><div><?php echo nl2br(htmlspecialchars((string) $document->remarks)); ?></div></div>
                                    <?php endif; ?>
                                    <?php if (!empty($summary_versions) || !empty($all_versions)): ?>
                                        <div style="margin-top:10px;">
                                            <strong>Versions</strong>
                                            <?php if (!empty($summary_versions)): ?>
                                                <div class="table-responsive" style="margin-top:6px;">
                                                    <table class="table table-bordered table-striped vendor-document-table" style="margin-bottom:0;">
                                                        <thead>
                                                            <tr>
                                                                <th style="width:70px;">Sequence</th>
                                                                <th style="width:90px;">Version</th>
                                                                <th>File Name</th>
                                                                <th style="width:170px;">Date Uploaded</th>
                                                                <th style="width:90px;">View</th>
                                                                <th style="width:90px;">Delete</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($summary_versions as $index => $version): ?>
                                                                <tr class="<?php echo !empty($version->is_current) ? 'vendor-document-current-row' : ''; ?>">
                                                                    <td><?php echo (int) $index + 1; ?></td>
                                                                    <td>
                                                                        v<?php echo (int) ($version->version_no ?? 0); ?>
                                                                        <?php if (!empty($version->is_current)): ?><span class="label label-success" style="margin-left:6px;">Latest</span><?php endif; ?>
                                                                    </td>
                                                                    <td><?php echo htmlspecialchars((string) ($version->file_name ?? 'Document')); ?></td>
                                                                    <td><?php echo !empty($version->uploaded_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime((string) $version->uploaded_at))) : '—'; ?></td>
                                                                    <td>
                                                                        <?php echo vendor_document_preview_button((string) ($version->file_path ?? ''), (string) ($document->document_name ?? 'Document')); ?>
                                                                    </td>
                                                                    <td style="width:90px;">
                                                                        <?php echo vendor_document_delete_button(admin_url('procurement_request/workflow/vendors/delete_document_version_post/' . (int) ($vendor->id ?? 0) . '/' . (int) ($document->id ?? 0) . '/' . (int) ($version->id ?? 0)), (int) ($document->id ?? 0), (int) ($version->id ?? 0)); ?>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php else: ?>
                                                <div class="text-muted" style="margin-top:6px;">No active versions available in the summary table.</div>
                                            <?php endif; ?>
                                            <?php if (!empty($all_versions)): ?>
                                                <div style="margin-top:10px;">
                                                    <button type="button" class="btn btn-default btn-sm" data-toggle="modal" data-target="#vendor-document-history-modal-<?php echo (int) ($document->id ?? 0); ?>">
                                                        <i class="fa fa-list"></i> View Versions
                                                    </button>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="margin-top:12px; padding:12px; background:#f8fafc; border:1px solid #e3e8ef; border-radius:4px;">
                                        <strong style="display:block; margin-bottom:10px;">Upload New Version</strong>
                                        <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('procurement_request/workflow/upload_vendor_document_file/' . (int) ($vendor->id ?? 0) . '/' . (int) ($document->id ?? 0)); ?>">
                                            <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                                            <input type="hidden" name="return_url" value="<?php echo htmlspecialchars($return_url); ?>">
                                            <input type="hidden" name="pr_id" value="<?php echo $originating_pr_id; ?>">
                                            <input type="hidden" name="mode_of_procurement_id" value="<?php echo $procurement_mode_id; ?>">
                                            <div class="row">
                                                <div class="col-md-4">
                                                    <div class="form-group">
                                                        <label>Select File</label>
                                                        <input type="file" name="vendor_document_file" class="form-control" required>
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label>Registration Date</label>
                                                        <input type="date" name="registration_date" class="form-control" value="<?php echo htmlspecialchars((string) ($document->registration_date ?? '')); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-3">
                                                    <div class="form-group">
                                                        <label>Expiration Date</label>
                                                        <input type="date" name="expiration_date" class="form-control" value="<?php echo htmlspecialchars((string) ($document->expiration_date ?? '')); ?>">
                                                    </div>
                                                </div>
                                                <div class="col-md-2">
                                                    <div class="form-group" style="margin-top:25px;">
                                                        <button type="submit" class="btn btn-info btn-block"><i class="fa fa-upload"></i> Upload</button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="form-group" style="margin-bottom:0;">
                                                <label>Version Remarks</label>
                                                <textarea name="remarks" class="form-control" rows="2"><?php echo htmlspecialchars((string) ($document->remarks ?? '')); ?></textarea>
                                            </div>
                                        </form>
                                    </div>
                                    <div style="margin-top:10px;">
                                        <a href="<?php echo admin_url('procurement_request/workflow/vendor_documents/' . (int) ($vendor->id ?? 0) . '?document_id=' . (int) ($document->id ?? 0)); ?>" class="btn btn-default btn-xs"><i class="fa fa-pencil"></i> Edit</a>
                                        <?php echo vendor_document_delete_button(admin_url('procurement_request/workflow/vendors/delete_document_post/' . (int) ($vendor->id ?? 0) . '/' . (int) ($document->id ?? 0)), (int) ($document->id ?? 0)); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>

                    <?php if (($pagination['total_pages'] ?? 1) > 1): ?>
                        <nav aria-label="Document pagination">
                            <ul class="pagination" style="margin:0;">
                                <?php for ($page = 1; $page <= (int) $pagination['total_pages']; $page++): ?>
                                    <li class="<?php echo $page === (int) $pagination['page'] ? 'active' : ''; ?>">
                                        <a href="<?php echo vendor_documents_page_url((int) ($vendor->id ?? 0), $page, $document_filters); ?>"><?php echo $page; ?></a>
                                    </li>
                                <?php endfor; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
<?php foreach ($documents as $document): ?>
    <?php $all_versions = $document_versions_with_deleted_map[(int) ($document->id ?? 0)] ?? []; ?>
    <?php if (empty($all_versions)) { continue; } ?>
    <div class="modal fade" id="vendor-document-history-modal-<?php echo (int) ($document->id ?? 0); ?>" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" style="width:92%; max-width:1200px;">
            <div class="modal-content">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                    <h4 class="modal-title"><?php echo htmlspecialchars((string) ($document->document_name ?? 'Document')); ?> Version History</h4>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped vendor-document-table" style="margin-bottom:0;">
                            <thead>
                                <tr>
                                    <th style="width:70px;">Sequence</th>
                                    <th style="width:110px;">Version</th>
                                    <th>File Name</th>
                                    <th style="width:170px;">Date Uploaded</th>
                                    <th style="width:110px;">Status</th>
                                    <th style="width:90px;">View</th>
                                    <th style="width:90px;">Delete</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($all_versions as $index => $version): ?>
                                    <tr class="<?php echo !empty($version->deleted_at) ? 'vendor-document-deleted-row' : (!empty($version->is_current) ? 'vendor-document-current-row' : ''); ?>">
                                        <td><?php echo (int) $index + 1; ?></td>
                                        <td>v<?php echo (int) ($version->version_no ?? 0); ?></td>
                                        <td><?php echo htmlspecialchars((string) ($version->file_name ?? 'Document')); ?></td>
                                        <td><?php echo !empty($version->uploaded_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime((string) $version->uploaded_at))) : '—'; ?></td>
                                        <td>
                                            <?php if (!empty($version->deleted_at)): ?>
                                                <span class="label label-default">Deleted</span>
                                            <?php elseif (!empty($version->is_current)): ?>
                                                <span class="label label-success">Latest</span>
                                            <?php else: ?>
                                                <span class="label label-info">Previous</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (empty($version->deleted_at)): ?>
                                                <?php echo vendor_document_preview_button((string) ($version->file_path ?? ''), (string) ($document->document_name ?? 'Document')); ?>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (empty($version->deleted_at)): ?>
                                                <?php echo vendor_document_delete_button(admin_url('procurement_request/workflow/vendors/delete_document_version_post/' . (int) ($vendor->id ?? 0) . '/' . (int) ($document->id ?? 0) . '/' . (int) ($version->id ?? 0)), (int) ($document->id ?? 0), (int) ($version->id ?? 0)); ?>
                                            <?php else: ?>
                                                —
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endforeach; ?>
<form method="post" id="vendor-document-delete-form" action="" style="display:none;">
    <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
    <input type="hidden" name="document_action" id="vendor-document-delete-action" value="">
    <input type="hidden" name="vendor_document_id" id="vendor-document-delete-document-id" value="">
    <input type="hidden" name="version_id" id="vendor-document-delete-version-id" value="">
</form>
<div class="modal fade" id="vendor-document-preview-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" style="width:90%; max-width:1100px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="vendor-document-preview-title">Document Preview</h4>
            </div>
            <div class="modal-body" style="height:75vh;">
                <div class="vendor-document-preview-stage">
                    <iframe id="vendor-document-preview-frame" src="" style="width:100%; height:100%; border:0; display:none;" title="Vendor Document Preview"></iframe>
                    <img id="vendor-document-preview-image" src="" alt="" class="vendor-document-preview-image" style="display:none;">
                </div>
            </div>
            <div class="modal-footer" style="display:flex; justify-content:space-between; align-items:center;">
                <div class="text-muted" id="vendor-document-preview-note">If the document cannot be previewed here, open it in a new tab.</div>
                <div class="vendor-document-preview-toolbar">
                    <button type="button" class="btn btn-default" id="vendor-document-zoom-out" style="display:none;"><i class="fa fa-search-minus"></i></button>
                    <button type="button" class="btn btn-default" id="vendor-document-zoom-reset" style="display:none;">100%</button>
                    <button type="button" class="btn btn-default" id="vendor-document-zoom-in" style="display:none;"><i class="fa fa-search-plus"></i></button>
                    <a href="#" target="_blank" rel="noopener noreferrer" class="btn btn-info" id="vendor-document-preview-open"><i class="fa fa-external-link"></i> Open in New Tab</a>
                    <a href="#" class="btn btn-success" id="vendor-document-preview-download" download><i class="fa fa-download"></i> Download</a>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?php init_tail(); ?>
<script>
    (function () {
        var requirementSelect = document.getElementById('vendor-document-requirement-id');
        var nameInput = document.getElementById('vendor-document-name');
        var registrationCheckbox = document.getElementById('has-registration-date');
        var expirationCheckbox = document.getElementById('has-expiration-date');
        if (!requirementSelect || !nameInput) {
            return;
        }

        function syncRequirementMapping() {
            var option = requirementSelect.options[requirementSelect.selectedIndex];
            if (!option || !option.value) {
                return;
            }
            if (nameInput.value.trim() === '') {
                nameInput.value = option.getAttribute('data-document-name') || '';
            }
            if (registrationCheckbox && option.getAttribute('data-requires-registration') === '1') {
                registrationCheckbox.checked = true;
            }
            if (expirationCheckbox && option.getAttribute('data-requires-expiration') === '1') {
                expirationCheckbox.checked = true;
            }
        }

        requirementSelect.addEventListener('change', syncRequirementMapping);
        syncRequirementMapping();
    })();
</script>
<script>
    (function ($) {
        'use strict';

        var $modal = $('#vendor-document-preview-modal');
        var $frame = $('#vendor-document-preview-frame');
        var $image = $('#vendor-document-preview-image');
        var $title = $('#vendor-document-preview-title');
        var $open = $('#vendor-document-preview-open');
        var $download = $('#vendor-document-preview-download');
        var $zoomIn = $('#vendor-document-zoom-in');
        var $zoomOut = $('#vendor-document-zoom-out');
        var $zoomReset = $('#vendor-document-zoom-reset');
        var imageScale = 1;
        var imageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];

        function updateImageZoom() {
            $image.css('transform', 'scale(' + imageScale + ')');
            $zoomReset.text(Math.round(imageScale * 100) + '%');
        }

        function resetPreview() {
            imageScale = 1;
            $frame.attr('src', '').hide();
            $image.attr('src', '').attr('alt', '').hide().css('transform', 'scale(1)');
            $title.text('Document Preview');
            $open.attr('href', '#');
            $download.attr('href', '#');
            $zoomIn.hide();
            $zoomOut.hide();
            $zoomReset.hide().text('100%');
        }

        $(document).on('click', '.vendor-document-preview-link', function (event) {
            event.preventDefault();

            var fileUrl = $(this).data('fileUrl') || $(this).attr('href');
            var fileName = $(this).data('fileName') || 'Document Preview';
            var fileExtension = String($(this).data('fileExtension') || '').toLowerCase();
            var isImage = imageExtensions.indexOf(fileExtension) !== -1;

            $title.text(fileName);
            $open.attr('href', fileUrl);
            $download.attr('href', fileUrl);

            if (isImage) {
                imageScale = 1;
                $frame.hide().attr('src', '');
                $image.attr('src', fileUrl).attr('alt', fileName).show();
                $zoomIn.show();
                $zoomOut.show();
                $zoomReset.show();
                updateImageZoom();
            } else {
                $image.hide().attr('src', '').attr('alt', '');
                $frame.attr('src', fileUrl).show();
                $zoomIn.hide();
                $zoomOut.hide();
                $zoomReset.hide();
            }

            $modal.modal('show');
        });

        $zoomIn.on('click', function () {
            imageScale = Math.min(imageScale + 0.25, 5);
            updateImageZoom();
        });

        $zoomOut.on('click', function () {
            imageScale = Math.max(imageScale - 0.25, 0.25);
            updateImageZoom();
        });

        $zoomReset.on('click', function () {
            imageScale = 1;
            updateImageZoom();
        });

        $(document).on('show.bs.collapse hide.bs.collapse', '.vendor-document-card-body', function (event) {
            var $body = $(this);
            var $panel = $body.closest('.panel');
            var $icon = $panel.find('.vendor-document-toggle i');
            if (event.type === 'show') {
                $icon.removeClass('fa-chevron-down').addClass('fa-chevron-up');
            } else {
                $icon.removeClass('fa-chevron-up').addClass('fa-chevron-down');
            }
        });

        $(document).on('click', '.vendor-document-delete-trigger', function () {
            var $button = $(this);
            if (!window.confirm('Are you sure you want to delete this record?')) {
                return;
            }

            $('#vendor-document-delete-form').attr('action', $button.data('actionUrl'));
            $('#vendor-document-delete-action').val($button.data('documentAction') || '');
            $('#vendor-document-delete-document-id').val($button.data('vendorDocumentId') || '');
            $('#vendor-document-delete-version-id').val($button.data('versionId') || '');
            $('#vendor-document-delete-form').trigger('submit');
        });

        $modal.on('hidden.bs.modal', function () {
            resetPreview();
        });
    })(jQuery);
</script>
</body>
</html>
