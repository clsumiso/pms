<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<div id="wrapper">
<div class="content">
    <h3>Verify Document Key</h3>
    <form method="get" action="<?php echo admin_url('procurement_request/purchase_request/verify_duki'); ?>" style="max-width:540px; margin-bottom:20px;">
        <div class="form-group">
            <label>Document Key</label>
            <input type="text" name="code" class="form-control" value="<?php echo htmlspecialchars($requested_code ?? ''); ?>" placeholder="Enter DUKI code or verification hash">
        </div>
        <button type="submit" class="btn btn-primary">Verify</button>
    </form>

    <?php if (!empty($requested_code) && empty($duki_record)): ?>
        <div class="alert alert-danger">No document key matched the submitted value.</div>
    <?php elseif (!empty($duki_record)): ?>
        <div class="alert alert-success">Document key verified successfully.</div>
        <table class="table table-bordered" style="max-width:720px;">
            <tr><th>Document Key</th><td><code><?php echo htmlspecialchars($duki_record->duki_code); ?></code></td></tr>
            <tr><th>Document Type</th><td><?php echo htmlspecialchars(ucwords(str_replace('_', ' ', $duki_record->document_type ?: 'document'))); ?></td></tr>
            <tr><th>PR Number</th><td><?php echo htmlspecialchars($duki_record->pr_number ?: 'Draft'); ?></td></tr>
            <tr><th>Signatory</th><td><?php echo htmlspecialchars($duki_record->signatory_name ?: 'Unknown'); ?></td></tr>
            <tr><th>Signed At</th><td><?php echo !empty($duki_record->signed_at) ? date('M d, Y h:i A', strtotime($duki_record->signed_at)) : 'Not recorded'; ?></td></tr>
            <tr><th>Signature Position</th><td><?php echo htmlspecialchars($duki_record->signature_position ?: 'below'); ?></td></tr>
        </table>
    <?php endif; ?>
</div>
</div>
<?php init_tail(); ?>
