<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php
$po_current_uid = (int) ($po_comment_current_user_id ?? 0);
$display_mode = (string) ($po_comment_display_mode ?? 'comment');
$is_chat_mode = $display_mode === 'chat';
$po_palette = ['#3b82f6','#059669','#d97706','#7c3aed','#0891b2','#db2777','#65a30d','#0d9488','#b45309','#4f46e5'];

function po_chat_color($name, $palette) {
    $h = 0;
    $n = (string) $name;
    for ($i = 0, $len = strlen($n); $i < $len; $i++) { $h = ($h << 5) - $h + ord($n[$i]); $h &= 0x7fffffff; }
    return $palette[$h % count($palette)];
}

function po_chat_initials($name) {
    if (!$name) {
        return '?';
    }
    $parts = preg_split('/\s+/', trim((string) $name));
    if (count($parts) === 1) {
        return strtoupper(substr($parts[0], 0, 1));
    }

    return strtoupper(substr($parts[0], 0, 1) . substr(end($parts), 0, 1));
}
?>

<?php if ($is_chat_mode): ?>
<div style="display:flex;flex-direction:column;gap:10px;">
<?php if (!empty($po_comments)): ?>
    <?php foreach ($po_comments as $comment): ?>
    <?php
    $author = (string) ($comment->author_name ?? 'User');
    $uid    = (int) ($comment->created_by ?? 0);
    $isSelf = $po_current_uid > 0 && $uid === $po_current_uid;
    $color  = po_chat_color($author, $po_palette);
    $ini    = po_chat_initials($author);
    $rowStyle = 'display:flex;gap:10px;align-items:flex-end;max-width:100%;' . ($isSelf ? 'flex-direction:row-reverse;justify-content:flex-end;' : 'justify-content:flex-start;');
    $stackStyle = 'display:flex;flex-direction:column;max-width:min(62%, 420px);' . ($isSelf ? 'align-items:flex-end;' : 'align-items:flex-start;');
    $bubbleStyle = 'display:inline-block;width:auto;max-width:100%;padding:10px 14px;font-size:13px;line-height:1.55;white-space:pre-wrap;word-break:break-word;overflow-wrap:anywhere;text-align:left;' . ($isSelf
        ? 'background:linear-gradient(135deg,#1a4f8a,#2c73c9);color:#fff;border-radius:16px 4px 16px 16px;box-shadow:0 2px 8px rgba(26,79,138,.28);'
        : 'background:#fff;border:1px solid #dde5f0;border-radius:4px 16px 16px 16px;color:#2d3a4e;box-shadow:0 1px 4px rgba(0,0,0,.07);');
    ?>
    <div style="<?php echo $rowStyle; ?>">
        <div style="width:34px;min-width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:800;color:#fff;background:<?php echo $color; ?>;flex-shrink:0;box-shadow:0 2px 6px rgba(0,0,0,.18);" title="<?php echo htmlspecialchars($author); ?>"><?php echo htmlspecialchars($ini); ?></div>
        <div style="<?php echo $stackStyle; ?>">
            <?php if (!$isSelf): ?><div style="font-size:11px;font-weight:700;color:#4a5e78;margin-bottom:4px;padding-left:2px;line-height:1.2;"><?php echo htmlspecialchars($author); ?></div><?php endif; ?>
            <div style="<?php echo $bubbleStyle; ?>">
                <?php echo nl2br(htmlspecialchars($comment->message ?? '')); ?>
            </div>
            <div style="font-size:10px;color:#a0aec0;margin-top:4px;padding:0 2px;line-height:1.2;<?php echo $isSelf ? 'text-align:right;' : 'text-align:left;'; ?>"><?php echo !empty($comment->created_at) ? _dt($comment->created_at) : '—'; ?></div>
        </div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:30px 0;color:#90a0b8;font-size:13px;text-align:center;">
        <i class="fa fa-comment-o" style="font-size:32px;margin-bottom:10px;opacity:.5;display:block;"></i>
        No comments yet. Start the discussion below.
    </div>
<?php endif; ?>
</div>
<?php else: ?>
<div style="display:flex;flex-direction:column;gap:12px;">
<?php if (!empty($po_comments)): ?>
    <?php $comment_rows = array_reverse((array) $po_comments); ?>
    <?php foreach ($comment_rows as $comment): ?>
    <?php
    $author = (string) ($comment->author_name ?? 'User');
    $accent = po_chat_color($author, $po_palette);
    $bg = 'rgba(' . hexdec(substr($accent, 1, 2)) . ',' . hexdec(substr($accent, 3, 2)) . ',' . hexdec(substr($accent, 5, 2)) . ',0.08)';
    ?>
    <div style="background:<?php echo htmlspecialchars($bg); ?>;border:1px solid rgba(0,0,0,.06);border-left:4px solid <?php echo htmlspecialchars($accent); ?>;border-radius:12px;padding:12px 14px;">
        <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:8px;">
            <div>
                <div style="font-size:12px;font-weight:800;color:<?php echo htmlspecialchars($accent); ?>;"><?php echo htmlspecialchars($author); ?></div>
                <div style="font-size:10px;color:#8a9a84;margin-top:2px;"><?php echo !empty($comment->created_at) ? _dt($comment->created_at) : '—'; ?></div>
            </div>
        </div>
        <div style="font-size:13px;line-height:1.65;color:#314129;white-space:pre-wrap;word-break:break-word;"><?php echo nl2br(htmlspecialchars($comment->message ?? '')); ?></div>
    </div>
    <?php endforeach; ?>
<?php else: ?>
    <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;flex:1;padding:30px 0;color:#90a0b8;font-size:13px;text-align:center;">
        <i class="fa fa-comment-o" style="font-size:32px;margin-bottom:10px;opacity:.5;display:block;"></i>
        No comments yet. Start the discussion below.
    </div>
<?php endif; ?>
</div>
<?php endif; ?>
