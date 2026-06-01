<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php $delegation_notice = $delegation_notice ?? null; ?>
<?php if (!empty($delegation_notice)) { ?>
<div class="modal fade" id="endUserDelegationNoticeModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title">
                    <?php echo (string) ($delegation_notice->status ?? '') === 'pending' ? 'Delegation Request' : 'Active Delegation'; ?>
                </h4>
            </div>
            <div class="modal-body">
                <p><strong>End User:</strong> <?php echo e($delegation_notice->delegator_name ?? ''); ?></p>
                <p><strong>Delegate:</strong> <?php echo e($delegation_notice->delegate_name ?? ''); ?></p>
                <?php if (!empty($delegation_notice->valid_from)) { ?>
                    <p><strong>Starts:</strong> <?php echo e(_dt($delegation_notice->valid_from)); ?></p>
                <?php } ?>
                <p><strong>Ends:</strong> <?php echo !empty($delegation_notice->valid_until) ? e(_dt($delegation_notice->valid_until)) : 'Until revoked'; ?></p>
                <p class="text-muted" style="margin-bottom:0;">
                    Accepting this request will temporarily let you perform PPMP, PR, and RFQ requestor sign/approve actions on behalf of <?php echo e($delegation_notice->delegator_name ?? 'the requesting end user'); ?> within the allowed duration only.
                </p>
            </div>
            <div class="modal-footer">
                <?php if ((string) ($delegation_notice->status ?? '') === 'pending') { ?>
                    <form method="post" action="<?php echo admin_url('staff/respond_end_user_delegation/' . (int) $delegation_notice->id); ?>" style="display:inline-block;">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="decision" value="rejected">
                        <button type="submit" class="btn btn-default">Reject</button>
                    </form>
                    <form method="post" action="<?php echo admin_url('staff/respond_end_user_delegation/' . (int) $delegation_notice->id); ?>" style="display:inline-block;">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <input type="hidden" name="decision" value="accepted">
                        <button type="submit" class="btn btn-primary">Accept</button>
                    </form>
                <?php } else { ?>
                    <button type="button" class="btn btn-primary" data-dismiss="modal">Close</button>
                <?php } ?>
            </div>
        </div>
    </div>
</div>
<script>
    $(function() {
        $(document).on('click', '[data-end-user-delegation-open]', function(e) {
            e.preventDefault();
            $('#endUserDelegationNoticeModal').modal('show');
        });
    });
</script>
<?php } ?>
