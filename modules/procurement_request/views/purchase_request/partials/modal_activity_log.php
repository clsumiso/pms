<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<div class="pr-modal-section">
    <?php if (!empty($can_comment)): ?>
    <div class="form-group">
        <label>Add Comment</label>
        <textarea id="activity-comment" class="form-control" rows="3" placeholder="Add a permanent PR comment..."></textarea>
    </div>
    <button class="btn btn-default" id="btn-add-comment" style="margin-bottom:15px;">
        <i class="fa fa-comment"></i> Post Comment
    </button>
    <?php endif; ?>

    <div class="pm-activity-filter">
        <p class="pm-activity-filter-label">Timeline Filters</p>
        <label class="pm-activity-switch">
            <input type="checkbox" class="js-system-activity-toggle" data-target-scope="pr-modal-section">
            <span class="pm-activity-switch-slider"></span>
            <span class="pm-activity-switch-text">Hide System Updates</span>
        </label>
    </div>

    <?php if (empty($activity_log)): ?>
        <p class="text-muted">No activity recorded yet.</p>
    <?php else: ?>
    <ul class="pm-timeline" style="max-height:420px; overflow-y:auto; padding-right:4px; margin-bottom:0;">
        <?php foreach ($activity_log as $entry): ?>
        <?php
            $timeline_class = 'is-comment';
            $timeline_icon = 'fa-cog';
            $timeline_tag_class = 'pm-timeline-tag-comment';

            if ($entry->entry_type === 'comment') {
                $timeline_class = 'is-pr-comment';
                $timeline_icon = 'fa-commenting';
                $timeline_tag_class = 'pm-timeline-tag-pr-comment';
            } elseif ($entry->entry_type === 'return') {
                $timeline_class = 'is-returned';
                $timeline_icon = 'fa-undo';
                $timeline_tag_class = 'pm-timeline-tag-returned';
            } elseif ($entry->entry_type === 'rejected') {
                $timeline_class = 'is-rejected';
                $timeline_icon = 'fa-times';
                $timeline_tag_class = 'pm-timeline-tag-rejected';
            } elseif (in_array((string) $entry->entry_type, ['step_advance', 'approved'], true)) {
                $timeline_class = 'is-pr-approved';
                $timeline_icon = 'fa-check';
                $timeline_tag_class = 'pm-timeline-tag-pr-approved';
            } elseif ($entry->entry_type === 'attachment') {
                $timeline_class = 'is-attachment';
                $timeline_icon = 'fa-paperclip';
                $timeline_tag_class = 'pm-timeline-tag-attachment';
            } elseif ($entry->entry_type === 'skipped') {
                $timeline_class = 'is-skipped';
                $timeline_icon = 'fa-forward';
                $timeline_tag_class = 'pm-timeline-tag-skipped';
            }
        ?>
        <li class="pm-timeline-item <?php echo $timeline_class; ?> <?php echo $entry->entry_type === 'system' ? 'js-system-activity-entry' : ''; ?>" data-activity-type="<?php echo htmlspecialchars((string) $entry->entry_type); ?>">
            <div class="pm-timeline-dot <?php echo $timeline_class; ?>"><i class="fa <?php echo $timeline_icon; ?>"></i></div>
            <div class="pm-timeline-content">
                <div class="pm-timeline-who">
                    <?php echo htmlspecialchars($entry->actor_name ?: 'System'); ?>
                    <?php if (!empty($entry->actor_office_name)): ?>
                    <div style="font-size:12px; font-weight:400; color:#7a7a7a; margin-top:2px;">
                        <?php echo htmlspecialchars($entry->actor_office_name); ?>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="pm-timeline-when"><?php echo date('M d, Y h:i A', strtotime($entry->created_at)); ?></div>
                <div class="pm-timeline-callout">
                    <div class="pm-timeline-callout-title">
                        <span class="pm-timeline-tag <?php echo $timeline_tag_class; ?>"><?php echo htmlspecialchars(pr_format_activity_type($entry->entry_type)); ?></span>
                    </div>
                    <div class="pm-timeline-text"><?php echo nl2br(htmlspecialchars($entry->message)); ?></div>
                </div>
            </div>
        </li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
