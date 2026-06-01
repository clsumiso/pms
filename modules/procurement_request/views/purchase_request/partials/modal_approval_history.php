<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="pr-modal-section">
    <?php if (empty($history)): ?>
        <p class="text-muted" style="font-size:12px; margin-bottom:0;">No actions recorded yet.</p>
    <?php else: ?>
    <ul class="pm-timeline" style="max-height:420px; overflow-y:auto; margin-bottom:0;">
        <?php foreach ($history as $h): ?>
        <li class="pm-timeline-item">
            <div class="pm-timeline-dot pm-timeline-<?php echo pr_action_badge($h->action); ?>"></div>
            <div class="pm-timeline-content">
                <strong><?php echo htmlspecialchars(($h->acted_by_name ?? '') !== '' ? $h->acted_by_name : ($h->staff_name ?? 'System')); ?></strong>
                <span class="label label-<?php echo pr_action_badge($h->action); ?>" style="margin-left:4px;">
                    <?php echo htmlspecialchars(ucfirst($h->action)); ?>
                </span>
                <div style="font-size:11px; color:#666; margin-top:2px;">
                    <?php echo pr_stage_role_label($h->stage); ?>
                    — <?php echo date('M d, Y h:i A', strtotime($h->created_at)); ?>
                </div>
                <?php if (!empty($h->acted_by_name) && !empty($h->on_behalf_of_name) && (int) ($h->acted_by_staff_id ?? 0) !== (int) ($h->on_behalf_of_staff_id ?? 0)): ?>
                <div style="font-size:11px; color:#8a5a00; margin-top:4px;">
                    Performed on behalf of <?php echo htmlspecialchars($h->on_behalf_of_name); ?>
                </div>
                <?php endif; ?>
                <?php if ($h->comment): ?>
                <div class="pm-timeline-callout"><?php echo htmlspecialchars($h->comment); ?></div>
                <?php endif; ?>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
