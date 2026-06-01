<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$mode_name = trim((string) ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? $method['name'] ?? 'Mode not set'));
$evaluation_source = (string) ($rfq->evaluation_source ?? '');
$rfq_processor_label = (string) ($rfq_processor_label ?? 'Buyers Clerk');
$rfq_processor_recommendation_label = $rfq_processor_label . ' Recommendation';
$signatory_states = $signatory_states ?? [];
$twg_review_map = $twg_review_map ?? [];
$twg_attachment_map = $twg_attachment_map ?? [];
$saved_quotation_rows = $quotations ?? [];
$ppmp_reference = (string) ($pr->ppmp_reference ?? ($ppmp->ppmp_number ?? ('PPMP #' . (int) ($pr->ppmp_id ?? 0))));
$twg_staff_directory = [];
foreach (($rfq_twg_assignments ?? []) as $twg_assignment_row) {
    $twg_staff_id = (int) ($twg_assignment_row->staff_id ?? 0);
    if ($twg_staff_id <= 0) {
        continue;
    }
    $twg_staff_directory[$twg_staff_id] = trim((string) ($twg_assignment_row->staff_name ?? ''));
}

$pr_item_rows = [];
foreach (($items ?? []) as $index => $item) {
    $pr_item_rows[] = [
        'id' => (int) ($item->id ?? 0),
        'row_number' => $index + 1,
        'quantity' => (float) ($item->quantity ?? 0),
        'unit' => (string) ($item->unit ?? ''),
        'item_name' => (string) ($item->item_name ?? ''),
        'description' => (string) ($item->description ?? ''),
    ];
}

$signature_cluster_signed = false;
$requestor_signature_done = false;
$chief_signature_done = false;
$director_signature_done = false;
$signature_signed_total = 0;
$signature_required_total = 0;
$signature_current_actors = [];
$signature_signed_actors = [];

foreach ($signatory_states as $signatory_state) {
    if (!empty($signatory_state['is_signed'])) {
        $signature_signed_total++;
        $signature_signed_actors[] = $signatory_state;
    }
    if (!empty($signatory_state['any_one_group']) && (string) ($signatory_state['signing_group'] ?? '') === 'rfq_initial') {
        if (!$signature_cluster_signed && !empty($signatory_state['is_signed'])) {
            $signature_cluster_signed = true;
        }
        continue;
    }
    $signature_required_total++;
    $order = (int) ($signatory_state['signing_order'] ?? 0);
    if ($order === 2 && !empty($signatory_state['is_signed'])) {
        $requestor_signature_done = true;
    } elseif ($order === 3 && !empty($signatory_state['is_signed'])) {
        $chief_signature_done = true;
    } elseif ($order === 4 && !empty($signatory_state['is_signed'])) {
        $director_signature_done = true;
    }
}
if (!empty($signatory_states)) {
    $signature_required_total += 1;
}
foreach ($signatory_states as $signatory_state) {
    if (!empty($signatory_state['is_signed'])) {
        continue;
    }
    $is_initial_group = !empty($signatory_state['any_one_group']) && (string) ($signatory_state['signing_group'] ?? '') === 'rfq_initial';
    if ($is_initial_group) {
        if (!$signature_cluster_signed || !empty($signatory_state['can_sign_after_cluster'])) {
            $signature_current_actors[] = $signatory_state;
        }
        continue;
    }
    $order = (int) ($signatory_state['signing_order'] ?? 0);
    if ($order === 2 && $signature_cluster_signed && !$requestor_signature_done) {
        $signature_current_actors[] = $signatory_state;
        continue;
    }
    if ($order === 3 && $requestor_signature_done && !$chief_signature_done) {
        $signature_current_actors[] = $signatory_state;
        continue;
    }
    if ($order === 4 && $chief_signature_done && !$director_signature_done) {
        $signature_current_actors[] = $signatory_state;
        continue;
    }
}

$signature_current_user_slot = null;
$viewer_signatory_slot = null;
foreach ($signatory_states as $signatory_state) {
    if ((int) ($signatory_state['staff_id'] ?? 0) === (int) get_staff_user_id()) {
        $viewer_signatory_slot = $signatory_state;
        break;
    }
}
foreach ($signature_current_actors as $current_actor) {
    if ((int) ($current_actor['staff_id'] ?? 0) === (int) get_staff_user_id()) {
        $signature_current_user_slot = $current_actor;
        break;
    }
}

$review_completed = (
    ($evaluation_source === 'twg' && (!empty($rfq->twg_review_locked) || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['completed'], true)))
    || (!empty($rfq->buyer_review_locked) && $evaluation_source === 'buyers_clerk')
);
$signature_accessible = !empty($rfq) && $review_completed;
$signature_completed = $signature_accessible && $signature_cluster_signed && $requestor_signature_done && $chief_signature_done && $director_signature_done;
$signature_completion_percent = $signature_required_total > 0 ? (int) round(($signature_signed_total / $signature_required_total) * 100) : 0;
$comparison_result_label = $evaluation_source === 'buyers_clerk' ? ($rfq_processor_label . ' Recommended') : 'TWG Recommended';
$viewer_is_twg_signer = !empty($viewer_signatory_slot) && (string) ($viewer_signatory_slot['role_code'] ?? '') === 'ROLE_TWG';
$rfq_signature_cards = [];
foreach ($signatory_states as $signatory_state) {
    $rfq_signature_cards[] = [
        'signed' => !empty($signatory_state['is_signed']),
        'signed_at' => $signatory_state['signed_at'] ?? null,
        'name' => strtoupper((string) (
            !empty($signatory_state['signed_note']) && !empty($signatory_state['acted_by_name'])
                ? $signatory_state['acted_by_name']
                : ($signatory_state['name'] ?? 'TO BE ASSIGNED')
        )),
        'role' => (string) ($signatory_state['slot_label'] ?? 'Signatory'),
        'dept' => (string) ($signatory_state['designation'] ?? 'Pending assignment'),
        'staff_id' => (int) ($signatory_state['staff_id'] ?? 0),
        'note' => (string) ($signatory_state['signed_note'] ?? ''),
    ];
}

$resolved_review_map = [];
foreach (($twg_review_map ?? []) as $review_key => $review_row) {
    $resolved_review_map[(int) $review_key] = $review_row;
}
foreach ($pr_item_rows as $pr_item_row) {
    $pr_item_id = (int) ($pr_item_row['id'] ?? 0);
    $existing_review = $resolved_review_map[$pr_item_id] ?? null;
    if (!empty($existing_review) && !empty($existing_review->recommended_quotation_item_id)) {
        continue;
    }
    $candidate_items = [];
    foreach ($saved_quotation_rows as $quotation_row) {
        foreach (($quotation_items_map[(int) ($quotation_row->id ?? 0)] ?? []) as $quotation_item_row) {
            if ((int) ($quotation_item_row->pr_item_id ?? 0) === $pr_item_id) {
                $candidate_items[] = [
                    'quotation_id' => (int) ($quotation_row->id ?? 0),
                    'quotation_item_id' => (int) ($quotation_item_row->id ?? 0),
                ];
            }
        }
    }
    if (count($candidate_items) === 1) {
        $existing_review = $existing_review ?: (object) ['pr_item_id' => $pr_item_id, 'recommendation_remarks' => ''];
        $existing_review->quotation_id = $candidate_items[0]['quotation_id'];
        $existing_review->recommended_quotation_item_id = $candidate_items[0]['quotation_item_id'];
        $resolved_review_map[$pr_item_id] = $existing_review;
    }
}

$recommended_vendor_groups = [];
foreach ($saved_quotation_rows as $quotation_row) {
    $quotation_id = (int) ($quotation_row->id ?? 0);
    if ($quotation_id <= 0) {
        continue;
    }
    $group_rows = [];
    $group_total = 0.0;
    foreach ($pr_item_rows as $pr_item_row) {
        $review_row = $resolved_review_map[(int) $pr_item_row['id']] ?? null;
        if (!empty($review_row) && (int) ($review_row->quotation_id ?? 0) <= 0 && !empty($review_row->recommended_quotation_item_id)) {
            foreach ($saved_quotation_rows as $candidate_quotation_row) {
                $candidate_quotation_id = (int) ($candidate_quotation_row->id ?? 0);
                if ($candidate_quotation_id <= 0) {
                    continue;
                }

                foreach (($quotation_items_map[$candidate_quotation_id] ?? []) as $candidate_item_row) {
                    if ((int) ($candidate_item_row->id ?? 0) === (int) ($review_row->recommended_quotation_item_id ?? 0)) {
                        $review_row->quotation_id = $candidate_quotation_id;
                        break 2;
                    }
                }
            }
        }

        if (empty($review_row) || (int) ($review_row->quotation_id ?? 0) !== $quotation_id) {
            continue;
        }
        $matched_item = null;
        foreach (($quotation_items_map[$quotation_id] ?? []) as $quotation_item_row) {
            if ((int) ($quotation_item_row->pr_item_id ?? 0) === (int) $pr_item_row['id']
                && (int) ($quotation_item_row->id ?? 0) === (int) ($review_row->recommended_quotation_item_id ?? 0)) {
                $matched_item = $quotation_item_row;
                break;
            }
        }
        if (empty($matched_item)) {
            continue;
        }
        $group_total += (float) ($matched_item->total_price ?? 0);
        $group_rows[] = [
            'pr_item' => $pr_item_row,
            'quotation_item' => $matched_item,
            'review' => $review_row,
            'attachments' => $twg_attachment_map[(int) $pr_item_row['id']] ?? [],
        ];
    }
    if (!empty($group_rows)) {
        $recommended_vendor_groups[] = [
            'quotation' => $quotation_row,
            'rows' => $group_rows,
            'group_total' => $group_total,
            'reviewer_names' => array_values(array_unique(array_filter(array_map(function ($group_row) use ($twg_staff_directory, $rfq, $evaluation_source) {
                if ($evaluation_source !== 'twg') {
                    return '';
                }

                $reviewer_staff_id = (int) ($group_row['review']->reviewer_staff_id ?? 0);
                if ($reviewer_staff_id > 0 && !empty($twg_staff_directory[$reviewer_staff_id])) {
                    return (string) $twg_staff_directory[$reviewer_staff_id];
                }

                if (!empty($rfq->twg_accepted_by) && !empty($twg_staff_directory[(int) $rfq->twg_accepted_by])) {
                    return (string) $twg_staff_directory[(int) $rfq->twg_accepted_by];
                }

                return '';
            }, $group_rows)))),
        ];
    }
}
$recommended_groups = $recommended_vendor_groups;
?>
<div id="wrapper">
<div class="content">
    <style>
        /* ── Layout ──────────────────────────────────────────── */
        .rqs-wrap { width: 100%; }
        .rqs-layout { display: grid; grid-template-columns: minmax(0, 1.85fr) minmax(360px, 1fr); gap: 20px; align-items: start; }
        .rqs-side { position: sticky; top: 18px; align-self: start; }
        /* ── Hero ────────────────────────────────────────────── */
        .rqs-hero { background: linear-gradient(135deg, #2f5c23 0%, #4a8238 55%, #6cad54 100%); color: #fff; border-radius: 14px; padding: 22px 24px; margin-bottom: 20px; box-shadow: 0 12px 28px rgba(47, 92, 35, .18); }
        .rqs-hero-title { font-size: 22px; font-weight: 800; margin-bottom: 4px; }
        .rqs-hero-sub { font-size: 13px; opacity: .9; max-width: 780px; margin-bottom: 14px; }
        .rqs-hero-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr)); gap: 10px; margin-top: 14px; }
        .rqs-hero-stat { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); border-radius: 10px; padding: 10px 14px; }
        .rqs-hero-stat-label { font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; opacity: .78; margin-bottom: 4px; }
        .rqs-hero-stat-value { font-size: 15px; font-weight: 800; }
        .rqs-chip-row { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .rqs-chip { background: rgba(255,255,255,.13); border: 1px solid rgba(255,255,255,.22); border-radius: 999px; padding: 6px 12px; font-size: 12px; font-weight: 600; }
        /* ── Cards ───────────────────────────────────────────── */
        .rqs-card { background: #fff; border: 1px solid #d5e8cd; border-radius: 13px; box-shadow: 0 4px 16px rgba(47,92,35,.07); margin-bottom: 18px; overflow: hidden; }
        .rqs-card-head { padding: 13px 16px; border-bottom: 1px solid #e4eedf; background: #f5faf2; font-weight: 800; color: #28411c; font-size: 14px; display: flex; align-items: center; gap: 8px; }
        .rqs-card-body { padding: 16px; }
        /* ── Info grid ───────────────────────────────────────── */
        .rqs-info-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .rqs-info-grid-4 { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 10px; }
        .rqs-info-cell { background: #fbfdf9; border: 1px solid #e4eee0; border-radius: 9px; padding: 11px 13px; }
        .rqs-info-label { font-size: 10px; font-weight: 700; letter-spacing: .07em; text-transform: uppercase; color: #6c7f64; margin-bottom: 4px; }
        .rqs-info-value { font-size: 13px; font-weight: 700; color: #264019; }
        /* ── Tables ──────────────────────────────────────────── */
        .rqs-table thead th { background: #f2f8ef; color: #28411c; border-color: #d9e6d3; font-weight: 700; font-size: 12px; text-transform: uppercase; letter-spacing: .04em; }
        /* ── Signatory chain ─────────────────────────────────── */
        .rqs-chain { display: flex; flex-direction: column; gap: 0; }
        .rqs-chain-item { position: relative; padding: 14px 14px 14px 50px; border: 1px solid #e2e9dd; border-radius: 11px; margin-bottom: 10px; background: #fff; transition: box-shadow .15s; }
        .rqs-chain-item.is-signed { border-color: #9dcf8f; background: linear-gradient(135deg, #f2faef, #e8f7e2); }
        .rqs-chain-item.is-current { border-color: #f0c860; background: linear-gradient(135deg, #fffbef, #fff5d6); box-shadow: 0 0 0 2px rgba(240,200,96,.35); }
        .rqs-chain-item.is-pending { opacity: .72; }
        .rqs-chain-dot { position: absolute; left: 14px; top: 14px; width: 26px; height: 26px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; }
        .rqs-chain-dot-signed { background: #2d7a2d; color: #fff; }
        .rqs-chain-dot-current { background: #e6a800; color: #fff; }
        .rqs-chain-dot-pending { background: #e0e8db; color: #7a8f72; border: 2px solid #ccdbc5; }
        .rqs-chain-title { font-weight: 800; font-size: 13px; color: #28411c; }
        .rqs-chain-name { font-size: 12px; color: #697767; margin-top: 2px; }
        .rqs-chain-note { font-size: 11px; color: #7a9070; margin-top: 6px; }
        .rqs-chain-date { font-size: 11px; color: #2d7a2d; margin-top: 4px; font-weight: 600; }
        /* ── Progress bar ────────────────────────────────────── */
        .rqs-progress-wrap { margin-bottom: 16px; }
        .rqs-progress-track { height: 12px; border-radius: 999px; background: #e3eedc; overflow: hidden; }
        .rqs-progress-fill { height: 100%; background: linear-gradient(90deg, #4f8b3d, #7ec45a); border-radius: 999px; transition: width .4s; }
        .rqs-progress-labels { display: flex; justify-content: space-between; margin-top: 6px; font-size: 11px; color: #7a9070; font-weight: 600; }
        /* ── Status callout ──────────────────────────────────── */
        .rqs-callout { border-radius: 10px; padding: 12px 14px; margin-bottom: 14px; border: 1px solid; }
        .rqs-callout strong { display: block; margin-bottom: 3px; font-size: 14px; }
        .rqs-callout span { font-size: 13px; line-height: 1.5; }
        .rqs-callout-info { background: #edf7e8; border-color: #c4ddb8; color: #2d4a22; }
        .rqs-callout-warn { background: #fff8e3; border-color: #edd699; color: #8a5b16; }
        .rqs-callout-ok   { background: #e4f7de; border-color: #a8d89e; color: #1d5218; }
        /* ── Review/sign steps ───────────────────────────────── */
        .rqs-step-wrap { margin-bottom: 14px; }
        .rqs-step-card { border: 1px solid #dfe5dc; border-radius: 10px; padding: 14px; background: #fbfdf9; margin-bottom: 10px; }
        .rqs-step-badge { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #4f8b3d; color: #fff; font-size: 12px; font-weight: 800; margin-right: 6px; flex-shrink: 0; }
        .rqs-step-label { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #4f8b3d; margin-bottom: 6px; display: flex; align-items: center; }
        .rqs-step-note { font-size: 13px; color: #425140; margin-bottom: 10px; }
        /* ── Attachment strip ────────────────────────────────── */
        .rqs-attach-strip { display: flex; flex-wrap: wrap; gap: 7px; }
        .rqs-attach-btn { display: inline-flex; align-items: center; gap: 5px; background: #f4f8f2; border: 1px solid #cfdfc8; border-radius: 999px; padding: 5px 10px; font-size: 12px; color: #2d4a22; cursor: pointer; font-weight: 600; }
        /* ── Signed-by list ──────────────────────────────────── */
        .rqs-signed-entry { padding: 10px 0; border-top: 1px solid #edf2eb; }
        .rqs-signed-entry:first-child { border-top: 0; padding-top: 0; }
        /* ── Comments ────────────────────────────────────────── */
        .rqs-comment-stream { max-height: 280px; overflow-y: auto; }
        .rqs-comment-entry { padding: 10px 0; border-bottom: 1px solid #e8eee4; }
        .rqs-comment-entry:last-child { border-bottom: 0; }
        /* ── Vendor tabs ─────────────────────────────────────── */
        .rfq-signature-attachment-strip { display: flex; flex-wrap: wrap; gap: 8px; }
        /* ── Responsive ──────────────────────────────────────── */
        @media (max-width: 1100px) { .rqs-info-grid-4 { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 991px)  { .rqs-layout { grid-template-columns: 1fr; } .rqs-side { position: static; } .rqs-hero-grid { grid-template-columns: repeat(2, 1fr); } }
        @media (max-width: 600px)  { .rqs-info-grid, .rqs-info-grid-4 { grid-template-columns: 1fr; } .rqs-hero-grid { grid-template-columns: 1fr; } }
        /* ── Keep legacy aliases ─────────────────────────────── */
        .rfq-review-action-wrap { margin-bottom: 12px; }
        .rfq-review-step-card   { border: 1px solid #dfe5dc; border-radius: 10px; padding: 14px; background: #fbfdf9; margin-bottom: 10px; }
        .rfq-review-step-badge  { display: inline-flex; align-items: center; justify-content: center; width: 22px; height: 22px; border-radius: 50%; background: #4f8b3d; color: #fff; font-size: 12px; font-weight: 800; margin-right: 6px; }
        .rfq-review-step-label  { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #4f8b3d; margin-bottom: 6px; display: flex; align-items: center; }
        .rfq-review-step-note   { font-size: 13px; color: #425140; margin-bottom: 10px; }
    </style>

    <?php
    echo pr_page_header([
        'title' => 'Abstract of Quotation Review and Approval',
        'subtitle' => 'Requestor view of the Abstract of Quotations signature routing sheet',
        'icon' => 'fa-pencil-square-o',
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request/view/' . (int) $pr->id) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR</a> <button type="button" class="btn btn-info btn-sm" id="aoqOpenCommentsBtn" data-toggle="modal" data-target="#aoqCommentsModal"><i class="fa fa-comments"></i> Abstract Comments</button>',
    ]);
    ?>

    <div class="rqs-wrap">

        <!-- ══ HERO ══════════════════════════════════════════ -->
        <div class="rqs-hero">
            <div class="rqs-hero-title"><i class="fa fa-pencil-square-o" style="margin-right:8px;"></i>Abstract of Quotation — Signature &amp; Printing</div>
            <div class="rqs-hero-sub">Review the final recommendation, confirm the comparison, then route the Abstract of Quotations through the signature chain.</div>
            <div class="rqs-hero-grid">
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">PPMP Reference</div>
                    <div class="rqs-hero-stat-value"><?php echo htmlspecialchars($ppmp_reference); ?></div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">PR Number</div>
                    <div class="rqs-hero-stat-value"><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">RFQ Number</div>
                    <div class="rqs-hero-stat-value"><?php echo htmlspecialchars($rfq->rfq_number ?? 'Draft'); ?></div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">Signatures</div>
                    <div class="rqs-hero-stat-value"><?php echo (int) $signature_signed_total; ?> / <?php echo (int) $signature_required_total; ?> completed</div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">Status</div>
                    <div class="rqs-hero-stat-value">
                        <?php if ($signature_completed): ?><i class="fa fa-check-circle"></i> Fully Signed
                        <?php elseif ($signature_accessible): ?><i class="fa fa-pencil"></i> Ready for Signing
                        <?php else: ?><i class="fa fa-hourglass-half"></i> Awaiting Evaluation
                        <?php endif; ?>
                    </div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">Recommendation Source</div>
                    <div class="rqs-hero-stat-value"><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? $rfq_processor_recommendation_label : 'TWG Review'); ?></div>
                </div>
                <div class="rqs-hero-stat">
                    <div class="rqs-hero-stat-label">Who Signs Next</div>
                    <div class="rqs-hero-stat-value" style="font-size:13px;"><?php echo !empty($signature_current_actors) ? htmlspecialchars(implode(', ', array_map(function ($a) { return (string) ($a['slot_label'] ?? 'Signatory'); }, $signature_current_actors))) : ($signature_completed ? '— All signed —' : 'No pending signer'); ?></div>
                </div>
            </div>
        </div>

        <!-- ══ TWO-COLUMN LAYOUT ══════════════════════════════ -->
        <div class="rqs-layout">

            <!-- ── LEFT: Document content ─────────────────────── -->
            <div>
                <!-- Request overview -->
                <div class="rqs-card">
                    <div class="rqs-card-head"><i class="fa fa-info-circle"></i> Request Overview</div>
                    <div class="rqs-card-body">
                        <div style="background:linear-gradient(135deg,#2f5c23,#4f8b3d);border-radius:10px;padding:14px 16px;color:#fff;margin-bottom:14px;">
                            <div style="font-weight:800;font-size:16px;"><?php echo htmlspecialchars($pr->pr_number ?: 'Draft PR'); ?></div>
                            <div style="font-size:13px;opacity:.9;margin-top:3px;"><?php echo htmlspecialchars($pr->project_title ?? ($pr->purpose ?? 'Request for Quotation')); ?></div>
                        </div>
                        <div class="rqs-info-grid-4" style="margin-bottom:12px;">
                            <div class="rqs-info-cell"><div class="rqs-info-label">PPMP Reference</div><div class="rqs-info-value"><?php echo htmlspecialchars($ppmp_reference); ?></div></div>
                            <div class="rqs-info-cell"><div class="rqs-info-label">RFQ Number</div><div class="rqs-info-value"><?php echo htmlspecialchars($rfq->rfq_number ?? 'Draft'); ?></div></div>
                            <div class="rqs-info-cell"><div class="rqs-info-label">Mode of Procurement</div><div class="rqs-info-value"><?php echo htmlspecialchars($mode_name); ?></div></div>
                            <div class="rqs-info-cell"><div class="rqs-info-label">Requestor</div><div class="rqs-info-value"><?php echo htmlspecialchars($pr->requestor_name ?? $pr->requested_by_name ?? $pr->staff_name ?? '—'); ?></div></div>
                            <div class="rqs-info-cell"><div class="rqs-info-label">Department</div><div class="rqs-info-value"><?php echo htmlspecialchars($pr->department_name ?? '—'); ?></div></div>
                        </div>

                        <?php
                        // ── Financial breakdown ──────────────────────────────
                        $abc_amount    = (float) ($pr->abc_amount ?? 0);
                        $award_total   = 0.0;
                        $award_vendors = [];
                        foreach ($recommended_groups as $_rg) {
                            $award_total   += (float) ($_rg['group_total'] ?? 0);
                            $vname = trim((string) ($_rg['quotation']->company_name ?? ''));
                            if ($vname !== '' && !in_array($vname, $award_vendors, true)) {
                                $award_vendors[] = $vname;
                            }
                        }
                        $has_award   = $award_total > 0;
                        $savings     = $abc_amount - $award_total;
                        $within_budget = $savings >= 0;
                        ?>
                        <div style="border:1px solid #dde3ec;border-radius:11px;overflow:hidden;margin-bottom:14px;box-shadow:0 2px 8px rgba(0,0,0,.05);">
                            <div style="background:#f0f4f9;padding:10px 14px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#4a5568;border-bottom:1px solid #dde3ec;">
                                <i class="fa fa-bar-chart" style="color:#4a90d9;margin-right:6px;"></i> Budget &amp; Award Summary
                            </div>
                            <div style="display:grid;grid-template-columns:1fr 1fr <?php echo $has_award ? '1fr' : ''; ?>;gap:0;">
                                <div style="padding:14px 16px;border-right:1px solid #dde3ec;background:#f6faff;">
                                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#3d6b9e;margin-bottom:6px;"><i class="fa fa-shield" style="margin-right:4px;"></i>Approved Budget (ABC)</div>
                                    <div style="font-size:22px;font-weight:800;color:#1a3e6f;"><?php echo pr_format_money($abc_amount); ?></div>
                                    <div style="font-size:11px;color:#6b88a8;margin-top:4px;">Total approved procurement budget</div>
                                </div>
                                <?php if ($has_award): ?>
                                <div style="padding:14px 16px;border-right:1px solid #dde3ec;background:<?php echo $within_budget ? '#f2fbf6' : '#fef6f6'; ?>;">
                                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:<?php echo $within_budget ? '#1d7a4a' : '#b91c1c'; ?>;margin-bottom:6px;"><i class="fa fa-trophy" style="margin-right:4px;"></i>Recommended Award Total</div>
                                    <div style="font-size:22px;font-weight:800;color:<?php echo $within_budget ? '#145c37' : '#991b1b'; ?>;"><?php echo pr_format_money($award_total); ?></div>
                                    <div style="font-size:11px;color:<?php echo $within_budget ? '#3a8c5e' : '#b91c1c'; ?>;margin-top:4px;"><?php echo count($award_vendors) > 1 ? count($award_vendors) . ' vendors · split award' : 'Recommended award amount'; ?></div>
                                </div>
                                <div style="padding:14px 16px;background:<?php echo $within_budget ? '#eefbf3' : '#fff1f2'; ?>;">
                                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:<?php echo $within_budget ? '#166534' : '#b91c1c'; ?>;margin-bottom:6px;">
                                        <i class="fa fa-<?php echo $within_budget ? 'arrow-down' : 'exclamation-triangle'; ?>" style="margin-right:4px;"></i><?php echo $within_budget ? 'Savings' : 'Over Budget'; ?>
                                    </div>
                                    <div style="font-size:22px;font-weight:800;color:<?php echo $within_budget ? '#14532d' : '#991b1b'; ?>;">
                                        <?php echo $within_budget ? '' : '−'; ?><?php echo pr_format_money(abs($savings)); ?>
                                    </div>
                                    <div style="font-size:11px;color:<?php echo $within_budget ? '#16a34a' : '#b91c1c'; ?>;margin-top:4px;font-weight:600;">
                                        <?php echo $within_budget
                                            ? number_format(($savings / max(1, $abc_amount)) * 100, 1) . '% below ABC'
                                            : 'Exceeds approved procurement budget'; ?>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div style="padding:14px 16px;background:#fafafa;">
                                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#8a9ab0;margin-bottom:6px;"><i class="fa fa-clock-o" style="margin-right:4px;"></i>Recommended Award Total</div>
                                    <div style="font-size:16px;font-weight:700;color:#b0bec5;">— Pending evaluation</div>
                                    <div style="font-size:11px;color:#90a0b0;margin-top:4px;">Finalize evaluation to see award amount</div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($award_vendors)): ?>
                            <div style="padding:11px 16px;background:#f8f6ff;border-top:1px solid #e0d9f5;">
                                <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#6d4eb4;margin-right:10px;"><i class="fa fa-building-o"></i> Award Basis</span>
                                <?php foreach ($award_vendors as $_vi => $_vname): ?>
                                <span style="background:#ede9f7;border:1px solid #c4b5e8;border-radius:999px;padding:4px 11px;font-size:12px;font-weight:700;color:#5b21b6;margin-right:6px;display:inline-flex;align-items:center;gap:5px;">
                                    <i class="fa fa-check-circle" style="color:#7c3aed;"></i><?php echo htmlspecialchars($_vname); ?>
                                    <?php if (count($recommended_groups) > 1 && isset($recommended_groups[$_vi])): ?>
                                    <span style="font-weight:400;color:#7c5cba;"> · <?php echo pr_format_money($recommended_groups[$_vi]['group_total'] ?? 0); ?></span>
                                    <?php endif; ?>
                                </span>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($pr->purpose)): ?>
                        <div style="padding:12px 14px;background:#f5faf2;border-radius:9px;border-left:3px solid #6cad54;">
                            <div class="rqs-info-label" style="margin-bottom:5px;"><i class="fa fa-bullseye"></i> Purpose</div>
                            <div style="font-size:13px;color:#28411c;line-height:1.6;"><?php echo nl2br(htmlspecialchars($pr->purpose)); ?></div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Procured Items -->
                <div class="rqs-card">
                    <div class="rqs-card-head"><i class="fa fa-list-ul"></i> Procured Items <span style="margin-left:auto;font-size:12px;font-weight:400;color:#6c7f64;"><?php echo count($pr_item_rows); ?> item(s)</span></div>
                    <div class="rqs-card-body" style="padding:0;">
                        <div class="table-responsive">
                            <table class="table table-bordered rqs-table" style="margin-bottom:0;">
                                <thead><tr><th style="width:50px;">#</th><th style="width:80px;">Qty</th><th style="width:80px;">UOM</th><th>General Name</th><th>Required Specification</th></tr></thead>
                                <tbody>
                                    <?php foreach ($pr_item_rows as $pr_item_row): ?>
                                    <tr>
                                        <td class="text-center"><?php echo (int) $pr_item_row['row_number']; ?></td>
                                        <td class="text-center"><?php echo number_format((float) $pr_item_row['quantity'], 2); ?></td>
                                        <td><?php echo htmlspecialchars($pr_item_row['unit']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($pr_item_row['item_name']); ?></strong></td>
                                        <td style="font-size:13px;"><?php echo nl2br(htmlspecialchars($pr_item_row['description'])); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Recommended Vendors -->
                <div class="rqs-card">
                    <div class="rqs-card-head">
                        <i class="fa fa-check-circle" style="color:#2d7a2d;"></i> Recommended Vendor(s) &amp; Award Basis
                        <span style="margin-left:auto;font-size:12px;font-weight:400;color:#6c7f64;">Source: <strong><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? $rfq_processor_recommendation_label : 'TWG Review'); ?></strong></span>
                    </div>
                    <div class="rqs-card-body">
                        <?php if (!empty($recommended_vendor_groups)): ?>
                            <?php foreach ($recommended_vendor_groups as $recommended_group): ?>
                            <div style="border:1px solid #c5dcbe;border-radius:11px;overflow:hidden;margin-bottom:14px;">
                                <div style="background:linear-gradient(135deg,#f2faef,#e6f5e0);padding:12px 16px;display:flex;justify-content:space-between;align-items:center;">
                                    <div>
                                        <div style="font-weight:800;font-size:15px;color:#1e3d16;"><?php echo htmlspecialchars($recommended_group['quotation']->company_name ?? 'Recommended Vendor'); ?></div>
                                        <div style="font-size:12px;color:#527b3d;margin-top:2px;">Recommended supplier for this procurement</div>
                                    </div>
                                    <div style="font-size:20px;font-weight:800;color:#2f5c23;"><?php echo pr_format_money($recommended_group['group_total']); ?></div>
                                </div>
                                <div style="padding:0;">
                                    <div class="table-responsive">
                                        <table class="table table-bordered rqs-table" style="margin-bottom:0;">
                                            <thead><tr><th style="width:50px;">#</th><th style="width:28%;">PR Item</th><th style="width:28%;">Vendor Offer</th><th style="width:100px;" class="text-right">Unit Price</th><th style="width:110px;" class="text-right">Total</th><th>Remarks / Attachments</th></tr></thead>
                                            <tbody>
                                                <?php foreach ($recommended_group['rows'] as $group_row): ?>
                                                <tr>
                                                    <td class="text-center"><?php echo (int) ($group_row['pr_item']['row_number'] ?? 0); ?></td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars($group_row['pr_item']['item_name'] ?? ''); ?></strong>
                                                        <div class="text-muted" style="font-size:12px;margin-top:3px;"><?php echo number_format((float) ($group_row['pr_item']['quantity'] ?? 0), 2); ?> <?php echo htmlspecialchars($group_row['pr_item']['unit'] ?? ''); ?></div>
                                                        <?php if (!empty($group_row['pr_item']['description'])): ?><div style="font-size:12px;margin-top:4px;"><?php echo nl2br(htmlspecialchars($group_row['pr_item']['description'])); ?></div><?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <div style="font-size:13px;"><?php echo nl2br(htmlspecialchars($group_row['quotation_item']->bidder_brand_model ?? $group_row['quotation_item']->offer_description ?? '')); ?></div>
                                                        <div class="text-muted" style="font-size:11px;margin-top:3px;"><?php echo htmlspecialchars($recommended_group['quotation']->company_name ?? 'Vendor'); ?></div>
                                                    </td>
                                                    <td class="text-right"><?php echo pr_format_money($group_row['quotation_item']->unit_price ?? 0); ?></td>
                                                    <td class="text-right" style="font-weight:700;"><?php echo pr_format_money($group_row['quotation_item']->total_price ?? 0); ?></td>
                                                    <td>
                                                        <div style="font-size:12px;"><?php echo nl2br(htmlspecialchars($group_row['review']->recommendation_remarks ?? $group_row['quotation_item']->item_remarks ?? '')); ?></div>
                                                        <?php if (!empty($group_row['attachments'])): ?>
                                                        <div class="rqs-attach-strip" style="margin-top:6px;">
                                                            <?php foreach ($group_row['attachments'] as $attachment): ?>
                                                            <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                            <button type="button" class="rqs-attach-btn btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name ?? 'Attachment'); ?>">
                                                                <i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i><?php echo htmlspecialchars($attachment->file_name ?? 'Attachment'); ?>
                                                            </button>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div style="padding:12px 14px; border-top:1px solid #d9e6d3; background:#fbfdf9;">
                                        <?php if ($evaluation_source === 'twg'): ?>
                                            <div style="font-size:12px; font-weight:700; color:#28411c; margin-bottom:4px;">
                                                <i class="fa fa-user-md"></i> TWG Reviewer
                                            </div>
                                            <div style="font-size:13px; color:#425140;">
                                                <?php echo !empty($recommended_group['reviewer_names']) ? htmlspecialchars(implode(', ', $recommended_group['reviewer_names'])) : 'TWG reviewer not recorded'; ?>
                                            </div>
                                        <?php else: ?>
                                            <div style="font-size:12px; font-weight:700; color:#28411c; margin-bottom:4px;">
                                                <i class="fa fa-check-square-o"></i> Recommended By
                                            </div>
                                            <div style="font-size:13px; color:#425140;">
                                                <?php echo htmlspecialchars($rfq_processor_recommendation_label); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <div style="padding:16px;background:#fff8e3;border-radius:10px;border:1px solid #edd699;color:#8a5b16;font-size:13px;">
                            <i class="fa fa-exclamation-triangle"></i> No finalized recommendation available yet. Complete the TWG or buyer evaluation stage first.
                        </div>
                        <?php endif; ?>
                        <?php if (!empty($twg_general_attachments)): ?>
                        <div style="margin-top:14px;padding-top:12px;border-top:1px solid #e4eedf;">
                            <div class="rqs-info-label" style="margin-bottom:8px;"><i class="fa fa-folder-open"></i> Evaluation Report Attachments</div>
                            <div class="rqs-attach-strip">
                                <?php foreach ($twg_general_attachments as $general_attachment): ?>
                                <?php $attachment_url = ($general_attachment->attachment_type ?? 'file') === 'url' ? ($general_attachment->source_url ?? '') : site_url($general_attachment->file_path); ?>
                                <button type="button" class="rqs-attach-btn btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($general_attachment->file_name ?? 'Evaluation Attachment'); ?>">
                                    <i class="fa <?php echo ($general_attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i><?php echo htmlspecialchars($general_attachment->file_name ?? 'Evaluation Attachment'); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- ── RIGHT: Signature sidebar ───────────────────── -->
            <div class="rqs-side">

                <!-- Progress -->
                <div class="rqs-card">
                    <div class="rqs-card-head"><i class="fa fa-tasks"></i> Signature Progress</div>
                    <div class="rqs-card-body">
                        <div class="rqs-progress-wrap">
                            <div class="rqs-progress-track"><div class="rqs-progress-fill" style="width:<?php echo (int) max(0, min(100, $signature_completion_percent)); ?>%;"></div></div>
                            <div class="rqs-progress-labels"><span><?php echo (int) $signature_signed_total; ?> of <?php echo (int) $signature_required_total; ?> signed</span><span><?php echo (int) max(0, min(100, $signature_completion_percent)); ?>%</span></div>
                        </div>
                        <div class="rqs-callout <?php echo $signature_completed ? 'rqs-callout-ok' : ($signature_accessible ? 'rqs-callout-info' : 'rqs-callout-warn'); ?>">
                            <strong>
                                <?php if ($signature_completed): ?><i class="fa fa-check-circle"></i> Abstract of Quotations signing is complete
                                <?php elseif ($signature_accessible): ?><i class="fa fa-pencil"></i> Abstract of Quotations signing is ready
                                <?php else: ?><i class="fa fa-hourglass-half"></i> Evaluation must be completed first
                                <?php endif; ?>
                            </strong>
                            <span>
                                <?php if ($signature_completed): ?>All required signers have completed the Abstract of Quotations routing.
                                <?php elseif ($signature_accessible): ?>One initial signer goes first, then Requestor → Chief → Director continue in order.
                                <?php else: ?>Finalize the TWG review or <?php echo htmlspecialchars($rfq_processor_recommendation_label); ?> before this page becomes actionable.
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if ($viewer_is_twg_signer && !$signature_completed): ?>
                        <div class="rqs-callout rqs-callout-info" style="margin-top:-2px;">
                            <strong><i class="fa fa-info-circle"></i> TWG review submission is separate from TWG signing</strong>
                            <span>Your TWG recommendation was saved from the TWG review workspace, but it does not record an RFQ signature. Use this page to record the TWG signature once your slot is currently allowed to act.</span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($can_print_rfq)): ?>
                        <a href="<?php echo admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/abstract'); ?>" target="_blank" class="btn btn-info btn-block" style="margin-bottom:12px;"><i class="fa fa-print"></i> Print Abstract of Quotations</a>
                        <?php endif; ?>

                        <?php if (!empty($signature_current_user_slot) && !$signature_completed): ?>
                        <?php $has_signature = !empty($current_user_signature_url ?? ''); ?>
                        <div class="rfq-review-action-wrap">
                            <div class="rfq-review-step-card">
                                <div class="rfq-review-step-label"><span class="rfq-review-step-badge">1</span> Review</div>
                                <div class="rfq-review-step-note">Open and review the Abstract of Quotation before signing.</div>
                                <a href="<?php echo admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/abstract'); ?>" target="_blank" class="btn btn-info btn-block">
                                    <i class="fa fa-external-link"></i> Open Abstract in New Tab
                                </a>
                            </div>
                            <div class="rfq-review-step-card">
                                <div class="rfq-review-step-label"><span class="rfq-review-step-badge">2</span> Sign</div>
                                <?php if ($has_signature): ?>
                                    <div style="margin-bottom:10px;text-align:center;">
                                        <img src="<?php echo htmlspecialchars($current_user_signature_url); ?>" alt="Your signature" style="max-height:60px;max-width:100%;border:1px solid #d9e6d3;border-radius:6px;padding:4px;background:#fff;">
                                    </div>
                                    <div class="rfq-review-step-note">Once satisfied with the document, confirm your signature below.</div>
                                    <button type="button" class="btn btn-success btn-block btn-sign-document-confirm" data-document-type="rfq" data-pr-id="<?php echo (int) $pr->id; ?>">
                                        <i class="fa fa-check-circle"></i> Sign and Approve
                                    </button>
                                <?php else: ?>
                                    <div class="alert alert-warning" style="margin-bottom:10px;border-radius:8px;font-size:13px;">
                                        <i class="fa fa-exclamation-triangle"></i> <strong>Signature image required.</strong><br>Upload your digital signature before signing.
                                    </div>
                                    <a href="<?php echo admin_url('staff/edit_profile/' . (int) get_staff_user_id()); ?>#staff_signature" target="_blank" class="btn btn-warning btn-block">
                                        <i class="fa fa-upload"></i> Go to Profile — Upload Signature
                                    </a>
                                    <button type="button" class="btn btn-success btn-block" disabled style="margin-top:8px;opacity:.5;cursor:not-allowed;"><i class="fa fa-check-circle"></i> Sign and Approve</button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($viewer_signatory_slot) && !empty($viewer_signatory_slot['is_signed']) && !$signature_completed): ?>
                        <button type="button" class="btn btn-danger btn-block btn-retract-document" data-document-type="rfq" data-pr-id="<?php echo (int) $pr->id; ?>" style="margin-bottom:12px;">
                            <i class="fa fa-undo"></i> Retract Signature
                        </button>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Signatory chain -->
                <div class="rqs-card">
                    <div class="rqs-card-head"><i class="fa fa-users"></i> Signing Chain <span style="margin-left:auto;font-size:12px;font-weight:400;color:#6c7f64;"><?php echo (int) $signature_signed_total; ?>/<?php echo (int) $signature_required_total; ?></span></div>
                    <div class="rqs-card-body">
                        <div class="rqs-chain">
                        <?php foreach ($signatory_states as $signatory): ?>
                            <?php
                            $is_initial_group = !empty($signatory['any_one_group']) && (string) ($signatory['signing_group'] ?? '') === 'rfq_initial';
                            $is_signed = !empty($signatory['is_signed']);
                            $is_current_signer = false;
                            foreach ($signature_current_actors as $current_actor) {
                                if ((string) ($current_actor['slot_label'] ?? '') === (string) ($signatory['slot_label'] ?? '') && (int) ($current_actor['staff_id'] ?? 0) === (int) ($signatory['staff_id'] ?? 0)) {
                                    $is_current_signer = true;
                                    break;
                                }
                            }
                            $chain_class = $is_signed ? 'is-signed' : ($is_current_signer ? 'is-current' : 'is-pending');
                            $dot_class   = $is_signed ? 'rqs-chain-dot-signed' : ($is_current_signer ? 'rqs-chain-dot-current' : 'rqs-chain-dot-pending');
                            $dot_icon    = $is_signed ? 'fa-check' : ($is_current_signer ? 'fa-pencil' : 'fa-lock');
                            ?>
                            <div class="rqs-chain-item <?php echo $chain_class; ?>">
                                <div class="rqs-chain-dot <?php echo $dot_class; ?>"><i class="fa <?php echo $dot_icon; ?>" style="font-size:11px;"></i></div>
                                <div class="rqs-chain-title"><?php echo htmlspecialchars($signatory['slot_label'] ?? 'Signatory'); ?></div>
                                <div class="rqs-chain-name"><?php echo htmlspecialchars($signatory['name'] ?? 'To be assigned'); ?><?php echo !empty($signatory['designation']) ? ' · ' . htmlspecialchars($signatory['designation']) : ''; ?></div>
                                <?php if ($is_signed && !empty($signatory['signed_at'])): ?>
                                <div class="rqs-chain-date"><i class="fa fa-check-circle"></i> Signed <?php echo date('M d, Y h:i A', strtotime($signatory['signed_at'])); ?></div>
                                <?php if (!empty($signatory['signed_note'])): ?>
                                <div class="rqs-chain-note" style="color:#8a5a00;font-weight:600;"><i class="fa fa-user-circle-o"></i> <?php echo htmlspecialchars($signatory['signed_note']); ?></div>
                                <?php endif; ?>
                                <?php elseif ($is_initial_group && !empty($signatory['can_sign_after_cluster'])): ?>
                                <div class="rqs-chain-note" style="color:#2d7a2d;font-weight:600;"><i class="fa fa-pencil-square-o"></i> TWG review submitter may still sign even after the initial signer step is already satisfied.</div>
                                <?php elseif ($is_initial_group): ?>
                                <div class="rqs-chain-note"><i class="fa fa-info-circle"></i> Any one of the initial signers may sign first.</div>
                                <?php elseif ($is_current_signer): ?>
                                <div class="rqs-chain-note" style="color:#b07400;font-weight:600;"><i class="fa fa-arrow-right"></i> Currently waiting for this signature.</div>
                                <?php else: ?>
                                <div class="rqs-chain-note"><i class="fa fa-clock-o"></i> Pending — signs after the previous step.</div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($rfq_twg_comments)): ?>
                <div class="rqs-card">
                    <div class="rqs-card-head"><i class="fa fa-comments"></i> Abstract of Quotations / TWG Comments</div>
                    <div class="rqs-card-body" style="padding:0;">
                        <div class="rqs-comment-stream" style="padding:12px 14px;">
                            <?php foreach ($rfq_twg_comments as $comment_entry): ?>
                            <div class="rqs-comment-entry">
                                <div style="font-weight:700;font-size:13px;"><?php echo htmlspecialchars($comment_entry->actor_name ?? 'User'); ?></div>
                                <div class="text-muted" style="font-size:11px;margin-bottom:5px;"><?php echo !empty($comment_entry->created_at) ? date('M d, Y h:i A', strtotime($comment_entry->created_at)) : ''; ?></div>
                                <div style="font-size:13px;color:#2a3d22;line-height:1.6;"><?php echo nl2br(htmlspecialchars(preg_replace('/^\[RFQ\/TWG\]\s*/', '', (string) ($comment_entry->message ?? '')))); ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </div>

        <?php if (!empty($saved_quotation_rows)): ?>
        <?php
        $pr_item_by_id = [];
        foreach ($pr_item_rows as $_pi) {
            $pr_item_by_id[(int) $_pi['id']] = $_pi;
        }
        $first_vendor_id = (int) ($saved_quotation_rows[0]->id ?? 0);
        ?>
        <div class="rfq-vendors-section" style="margin-top:18px;">
            <div class="pm-panel" style="margin-bottom:0;">
                <div class="pm-panel-header rfq-vendors-toggle" style="cursor:pointer; user-select:none;" id="rfqVendorsToggleHeader">
                    <span><i class="fa fa-building-o"></i> Participating Vendor Quotations <span class="text-muted" style="font-weight:400; font-size:12px;">(<?php echo count($saved_quotation_rows); ?> vendor<?php echo count($saved_quotation_rows) !== 1 ? 's' : ''; ?>)</span></span>
                    <span class="pull-right" style="font-size:13px;">
                        <i class="fa fa-chevron-down" id="rfqVendorsChevron"></i>
                        <span id="rfqVendorsToggleLabel" style="margin-left:6px; font-size:12px;">Show</span>
                    </span>
                </div>
                <div id="rfqVendorsBody" style="display:none;">
                    <ul class="nav nav-tabs" style="margin:0; padding:0 15px; background:#f9fbf8; border-bottom:1px solid #dde8d8;">
                        <?php foreach ($saved_quotation_rows as $vi => $vq): ?>
                        <li class="<?php echo $vi === 0 ? 'active' : ''; ?>" style="margin-bottom:-1px;">
                            <a href="#rfqVendorTab<?php echo (int) $vq->id; ?>" data-toggle="tab" style="border-radius:6px 6px 0 0;">
                                <i class="fa fa-building-o" style="margin-right:5px;"></i><?php echo htmlspecialchars($vq->company_name ?? ('Vendor ' . ($vi + 1))); ?>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <div class="tab-content" style="padding:18px 15px 15px;">
                        <?php foreach ($saved_quotation_rows as $vi => $vq): ?>
                        <?php $vq_id = (int) ($vq->id ?? 0); $vq_items = $quotation_items_map[$vq_id] ?? []; ?>
                        <div id="rfqVendorTab<?php echo $vq_id; ?>" class="tab-pane <?php echo $vi === 0 ? 'active' : ''; ?>">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
                                <div>
                                    <div style="font-size:17px; font-weight:800; color:#28411c;"><?php echo htmlspecialchars($vq->company_name ?? 'Vendor'); ?></div>
                                    <?php if (!empty($vq->address)): ?><div class="text-muted" style="font-size:13px;"><?php echo htmlspecialchars($vq->address); ?></div><?php endif; ?>
                                    <?php if (!empty($vq->contact_person)): ?><div class="text-muted" style="font-size:12px;"><i class="fa fa-user-o"></i> <?php echo htmlspecialchars($vq->contact_person); ?></div><?php endif; ?>
                                </div>
                                <?php
                                $vq_total = 0.0;
                                foreach ($vq_items as $vqi) { $vq_total += (float) ($vqi->total_price ?? 0); }
                                ?>
                                <div style="text-align:right;">
                                    <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#6d7c67;">Total Quoted Amount</div>
                                    <div style="font-size:20px; font-weight:800; color:#2f5c23;"><?php echo pr_format_money($vq_total); ?></div>
                                </div>
                            </div>
                            <?php if (!empty($vq_items)): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" style="margin-bottom:0;">
                                    <thead style="background:#f2f8ef;">
                                        <tr>
                                            <th style="width:55px;">Item No.</th>
                                            <th>General Name</th>
                                            <th style="width:30%;">Vendor Offer / Brand / Model</th>
                                            <th style="width:80px; text-align:center;">Qty</th>
                                            <th style="width:70px; text-align:center;">UOM</th>
                                            <th style="width:110px; text-align:right;">Unit Price</th>
                                            <th style="width:120px; text-align:right;">Total Price</th>
                                            <th style="width:22%;">Remarks</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($vq_items as $vqi): ?>
                                        <?php $pr_item = $pr_item_by_id[(int) ($vqi->pr_item_id ?? 0)] ?? null; ?>
                                        <tr>
                                            <td class="text-center"><?php echo $pr_item ? (int) $pr_item['row_number'] : '—'; ?></td>
                                            <td>
                                                <strong><?php echo htmlspecialchars($pr_item['item_name'] ?? ''); ?></strong>
                                                <?php if (!empty($pr_item['description'])): ?>
                                                <div class="text-muted" style="font-size:12px; margin-top:3px;"><?php echo nl2br(htmlspecialchars($pr_item['description'])); ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?php echo nl2br(htmlspecialchars($vqi->bidder_brand_model ?? $vqi->offer_description ?? '')); ?></td>
                                            <td class="text-center"><?php echo $pr_item ? number_format((float) $pr_item['quantity'], 2) : '—'; ?></td>
                                            <td class="text-center"><?php echo htmlspecialchars($pr_item['unit'] ?? ''); ?></td>
                                            <td class="text-right"><?php echo pr_format_money($vqi->unit_price ?? 0); ?></td>
                                            <td class="text-right"><?php echo pr_format_money($vqi->total_price ?? 0); ?></td>
                                            <td><?php echo nl2br(htmlspecialchars($vqi->item_remarks ?? '')); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="6" class="text-right" style="font-weight:700;">Total Quoted Amount</td>
                                            <td class="text-right" style="font-weight:800; color:#2f5c23;"><?php echo pr_format_money($vq_total); ?></td>
                                            <td></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                            <?php else: ?>
                            <div class="text-muted" style="padding:12px 0;">No quotation items recorded for this vendor.</div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="pm-panel" style="margin-top:20px;">
            <div class="pm-panel-header"><i class="fa fa-pencil-square-o"></i> Signatories</div>
            <div class="pm-panel-body">
                <div class="pm-signatories" style="margin-top:0;">
                    <div class="pm-sig-row">
                        <?php foreach ($rfq_signature_cards as $card): ?>
                        <div class="pm-sig-box <?php echo !empty($card['signed']) ? 'signed' : 'pending'; ?>">
                            <?php if (!empty($card['signed'])): ?>
                            <div class="pm-sig-status"><i class="fa fa-check"></i> Signed</div>
                            <?php endif; ?>
                            <?php if (!empty($card['signed']) && !empty($card['staff_id'])): ?>
                            <div class="pm-sig-image" style="min-height:50px;display:flex;align-items:flex-end;justify-content:center;padding-bottom:2px;">
                                <img src="<?php echo admin_url('procurement_request/purchase_request/signature/' . (int) $card['staff_id']); ?>"
                                     alt="Signature"
                                     style="max-height:52px;max-width:130px;object-fit:contain;"
                                     onerror="this.style.display='none';this.parentNode.innerHTML='<div class=\'pm-sig-line\'></div>';">
                            </div>
                            <?php else: ?>
                            <div class="pm-sig-line"></div>
                            <?php endif; ?>
                            <div class="pm-sig-name"><?php echo htmlspecialchars($card['name']); ?></div>
                            <div class="pm-sig-role"><?php echo htmlspecialchars($card['role']); ?></div>
                            <div class="pm-sig-dept"><?php echo htmlspecialchars($card['dept']); ?></div>
                            <?php if (!empty($card['note'])): ?>
                            <div class="pm-sig-dept" style="font-style:italic;"><?php echo htmlspecialchars($card['note']); ?></div>
                            <?php endif; ?>
                            <?php if (!empty($card['signed_at'])): ?>
                            <div class="pm-sig-date">Signed <?php echo date('M j, Y h:i A', strtotime($card['signed_at'])); ?></div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>

<div class="modal fade" id="rfqSignConfirmModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-check-circle text-success"></i> Confirm Signature</h4>
            </div>
            <div class="modal-body">
                <p>By signing, you confirm that you have reviewed the Abstract of Quotation and agree to the recommended award basis.</p>
                <p class="text-muted" style="font-size:13px;">This action cannot be undone. Your digital signature will be recorded against this Abstract of Quotations.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success" id="rfqSignConfirmExecuteBtn">
                    <i class="fa fa-check-circle"></i> Sign and Approve
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="rfqAttachmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:92%;max-width:1200px">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="rfqAttachmentModalTitle">Attachment Viewer</h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <iframe id="rfqAttachmentModalFrame" src="about:blank" style="width:100%;height:75vh;border:0;"></iframe>
            </div>
            <div class="modal-footer">
                <a href="#" target="_blank" class="btn btn-primary" id="rfqAttachmentOpenTab"><i class="fa fa-external-link"></i> Open in New Tab</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ══ AoQ Comments Modal ══════════════════════════════ -->
<div class="modal fade" id="aoqCommentsModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" style="width:94%;max-width:860px;" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1a4f8a,#2c73c9);color:#fff;border-radius:6px 6px 0 0;padding:14px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;opacity:.85;font-size:22px;">&times;</button>
                <h4 class="modal-title" style="font-weight:800;font-size:16px;color:#fff;">
                    <i class="fa fa-comments" style="margin-right:8px;"></i> Abstract of Quotation — Discussion
                    <span style="font-size:12px;font-weight:400;color:rgba(255,255,255,.82);margin-left:10px;"><?php echo htmlspecialchars($pr->pr_number ?: ('PR #' . (int) $pr->id)); ?></span>
                </h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <!-- Comment stream -->
                <div id="aoqCommentStream" style="height:400px;overflow-y:auto;padding:16px 20px 8px;background:#f2f5fb;border-bottom:1px solid #dde5f0;display:flex;flex-direction:column;gap:6px;">
                    <div style="flex:1;display:flex;align-items:center;justify-content:center;color:#90a0b8;font-size:13px;"><i class="fa fa-spinner fa-spin" style="margin-right:6px;"></i> Loading comments…</div>
                </div>
                <!-- Post form -->
                <div style="padding:14px 20px;background:#fff;">
                    <form id="aoqCommentForm" autocomplete="off">
                        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
                        <div style="display:flex;gap:10px;align-items:flex-end;">
                            <textarea id="aoqCommentMessage" name="message" rows="3" placeholder="Write your comment about this Abstract of Quotation…" class="form-control" style="resize:vertical;font-size:13px;flex:1;"></textarea>
                            <div style="display:flex;flex-direction:column;gap:8px;flex-shrink:0;">
                                <button type="submit" class="btn btn-primary btn-sm" style="padding:8px 16px;"><i class="fa fa-paper-plane"></i> Post</button>
                                <button type="button" id="aoqRefreshComments" class="btn btn-default btn-sm" style="padding:8px 12px;" title="Refresh comments"><i class="fa fa-refresh"></i> Refresh</button>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#8090a8;margin-top:6px;"><i class="fa fa-info-circle"></i> Visible to all personnel involved with this PR — TWG, Procurement, BAC, Chief, Requestor, and Director.</div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* ── Chat row ──────────────────────────────────────────── */
    .aoq-row { display: flex; gap: 9px; align-items: flex-end; max-width: 82%; }
    .aoq-row-other { align-self: flex-start; }
    .aoq-row-self  { align-self: flex-end; flex-direction: row-reverse; }
    /* ── Avatar ────────────────────────────────────────────── */
    .aoq-avatar { width: 34px; height: 34px; min-width: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 800; color: #fff; letter-spacing: .02em; box-shadow: 0 2px 6px rgba(0,0,0,.18); }
    /* ── Bubble wrapper ────────────────────────────────────── */
    .aoq-bub-wrap { display: flex; flex-direction: column; }
    .aoq-row-self .aoq-bub-wrap { align-items: flex-end; }
    /* ── Name (only on other side) ─────────────────────────── */
    .aoq-name { font-size: 11px; font-weight: 700; color: #4a5e78; margin-bottom: 4px; padding-left: 2px; }
    /* ── Bubble ────────────────────────────────────────────── */
    .aoq-bub { padding: 9px 13px; font-size: 13px; line-height: 1.6; white-space: pre-wrap; word-break: break-word; max-width: 100%; }
    .aoq-bub-other { background: #fff; border: 1px solid #dde5f0; border-radius: 4px 16px 16px 16px; color: #2d3a4e; box-shadow: 0 1px 4px rgba(0,0,0,.07); }
    .aoq-bub-self  { background: linear-gradient(135deg, #1a4f8a, #2c73c9); color: #fff; border-radius: 16px 4px 16px 16px; box-shadow: 0 2px 8px rgba(26,79,138,.28); }
    /* ── Timestamp ─────────────────────────────────────────── */
    .aoq-time { font-size: 10px; color: #a0aec0; margin-top: 4px; padding: 0 2px; }
    /* ── Empty / status ────────────────────────────────────── */
    .aoq-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; flex: 1; color: #90a0b8; font-size: 13px; padding: 20px 0; }
    .aoq-empty i { font-size: 32px; margin-bottom: 10px; opacity: .5; }
</style>

<?php init_tail(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-sign-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var prId = this.getAttribute('data-pr-id');
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            self.disabled = true;
            $.post('<?php echo admin_url('procurement_request/purchase_request/sign_document/'); ?>' + prId + '/' + documentType, {
                <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>
            }).done(function (response) {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
                alert(data.message || 'Signature recorded.');
                if (data.success) { window.location.reload(); }
            }).fail(function () {
                alert('Unable to record the signature right now.');
            }).always(function () {
                self.disabled = false;
            });
        });
    });

    document.querySelectorAll('.btn-retract-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var prId = this.getAttribute('data-pr-id');
            var documentType = this.getAttribute('data-document-type');
            var self = this;
            if (!confirm('Retract your signature for this document?')) {
                return;
            }
            self.disabled = true;
            $.post('<?php echo admin_url('procurement_request/purchase_request/retract_document_signature/'); ?>' + prId + '/' + documentType, {
                <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>
            }).done(function (response) {
                var data = typeof response === 'string' ? JSON.parse(response) : response;
                alert(data.message || 'Signature retracted.');
                if (data.success) { window.location.reload(); }
            }).fail(function () {
                alert('Unable to retract the signature right now.');
            }).always(function () {
                self.disabled = false;
            });
        });
    });

    (function () {
        var pendingSignPrId = null;
        var pendingSignDocType = null;

        document.querySelectorAll('.btn-sign-document-confirm').forEach(function (button) {
            button.addEventListener('click', function () {
                pendingSignPrId = this.getAttribute('data-pr-id');
                pendingSignDocType = this.getAttribute('data-document-type');
                jQuery('#rfqSignConfirmModal').modal('show');
            });
        });

        var confirmExecuteBtn = document.getElementById('rfqSignConfirmExecuteBtn');
        if (confirmExecuteBtn) {
            confirmExecuteBtn.addEventListener('click', function () {
                var confirmBtn = this;
                confirmBtn.disabled = true;
                jQuery('#rfqSignConfirmModal').modal('hide');
                $.post(
                    '<?php echo admin_url('procurement_request/purchase_request/sign_document/'); ?>' + pendingSignPrId + '/' + pendingSignDocType,
                    { <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?> }
                ).done(function (response) {
                    var data = typeof response === 'string' ? JSON.parse(response) : response;
                    alert(data.message || 'Signature recorded.');
                    if (data.success) { window.location.reload(); }
                }).fail(function () {
                    alert('Unable to record the signature right now.');
                }).always(function () {
                    confirmBtn.disabled = false;
                });
            });
        }
    }());

    document.querySelectorAll('.btn-open-attachment-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            document.getElementById('rfqAttachmentModalTitle').textContent = this.getAttribute('data-title') || 'Attachment Viewer';
            document.getElementById('rfqAttachmentModalFrame').src = this.getAttribute('data-url') || 'about:blank';
            document.getElementById('rfqAttachmentOpenTab').href = this.getAttribute('data-url') || '#';
            if (window.jQuery) {
                jQuery('#rfqAttachmentModal').modal('show');
            }
        });
    });

    var vendorsBody   = document.getElementById('rfqVendorsBody');
    var vendorsToggle = document.getElementById('rfqVendorsToggleHeader');
    var vendorsLabel  = document.getElementById('rfqVendorsToggleLabel');
    var vendorsChevron = document.getElementById('rfqVendorsChevron');
    if (vendorsToggle && vendorsBody) {
        vendorsToggle.addEventListener('click', function () {
            var open = vendorsBody.style.display !== 'none';
            vendorsBody.style.display = open ? 'none' : 'block';
            vendorsLabel.textContent  = open ? 'Show' : 'Hide';
            vendorsChevron.className  = open ? 'fa fa-chevron-down' : 'fa fa-chevron-up';
        });
    }

    // ── AoQ Comments modal ──────────────────────────────────
    (function () {
        var prId        = <?php echo (int) $pr->id; ?>;
        var currentUid  = <?php echo (int) get_staff_user_id(); ?>;
        var loadUrl     = '<?php echo admin_url('procurement_request/purchase_request/get_aoq_comments/'); ?>' + prId;
        var postUrl     = '<?php echo admin_url('procurement_request/purchase_request/add_aoq_comment/'); ?>' + prId;
        var csrfName    = <?php echo json_encode($this->security->get_csrf_token_name()); ?>;
        var csrfHash    = <?php echo json_encode($this->security->get_csrf_hash()); ?>;
        var $stream     = document.getElementById('aoqCommentStream');
        var $form       = document.getElementById('aoqCommentForm');
        var $msg        = document.getElementById('aoqCommentMessage');
        var $refresh    = document.getElementById('aoqRefreshComments');

        var palette = ['#3b82f6','#059669','#d97706','#7c3aed','#0891b2','#db2777','#65a30d','#0d9488','#b45309','#4f46e5'];
        function avatarColor(name) {
            var h = 0;
            for (var i = 0; i < (name || '').length; i++) { h = ((h << 5) - h) + (name || '').charCodeAt(i); h |= 0; }
            return palette[Math.abs(h) % palette.length];
        }
        function initials(name) {
            if (!name) return '?';
            var p = name.trim().split(/\s+/);
            return p.length === 1 ? p[0].charAt(0).toUpperCase() : (p[0].charAt(0) + p[p.length - 1].charAt(0)).toUpperCase();
        }
        function esc(s) { return (s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
        function fmtDate(str) {
            if (!str) return '';
            try { return new Date(str.replace(' ', 'T')).toLocaleString([], { month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' }); }
            catch (e) { return str; }
        }

        function loadComments() {
            $stream.innerHTML = '<div class="aoq-empty"><i class="fa fa-spinner fa-spin"></i> Loading comments…</div>';
            $.get(loadUrl, function (data) {
                var d = typeof data === 'string' ? JSON.parse(data) : data;
                if (!d.success) {
                    $stream.innerHTML = '<div class="aoq-empty" style="color:#e53e3e;">Failed to load comments.</div>';
                    return;
                }
                if (!d.comments || d.comments.length === 0) {
                    $stream.innerHTML = '<div class="aoq-empty"><i class="fa fa-comment-o"></i>No comments yet.<br><span style="font-size:12px;opacity:.7;">Start the discussion below.</span></div>';
                    return;
                }
                d.comments.sort(function (a, b) {
                    return new Date((a.created_at || '').replace(' ', 'T')) - new Date((b.created_at || '').replace(' ', 'T'));
                });
                var frag = '';
                d.comments.forEach(function (c) {
                    var isSelf = parseInt(c.actor_user_id, 10) === currentUid;
                    var name   = c.actor_name || 'User';
                    var msg    = esc((c.message || '').replace(/^\[AoQ\]\s*/i, '')).replace(/\n/g, '<br>');
                    var color  = avatarColor(name);
                    var ini    = initials(name);
                    var time   = fmtDate(c.created_at);
                    var avatarHtml = '<div class="aoq-avatar" style="background:' + color + ';" title="' + esc(name) + '">' + ini + '</div>';
                    if (isSelf) {
                        frag += '<div class="aoq-row aoq-row-self">'
                            + avatarHtml
                            + '<div class="aoq-bub-wrap">'
                            +   '<div class="aoq-bub aoq-bub-self">' + msg + '</div>'
                            +   '<div class="aoq-time">' + time + '</div>'
                            + '</div>'
                            + '</div>';
                    } else {
                        frag += '<div class="aoq-row aoq-row-other">'
                            + avatarHtml
                            + '<div class="aoq-bub-wrap">'
                            +   '<div class="aoq-name">' + esc(name) + '</div>'
                            +   '<div class="aoq-bub aoq-bub-other">' + msg + '</div>'
                            +   '<div class="aoq-time">' + time + '</div>'
                            + '</div>'
                            + '</div>';
                    }
                });
                $stream.innerHTML = frag;
                $stream.scrollTop = $stream.scrollHeight;
            }).fail(function () {
                $stream.innerHTML = '<div class="aoq-empty" style="color:#e53e3e;">Unable to load comments right now.</div>';
            });
        }

        jQuery('#aoqCommentsModal').on('show.bs.modal', loadComments);
        if ($refresh) { $refresh.addEventListener('click', function () { $refresh.innerHTML = '<i class="fa fa-refresh fa-spin"></i>'; loadComments(); setTimeout(function () { $refresh.innerHTML = '<i class="fa fa-refresh"></i> Refresh'; }, 800); }); }

        if ($form) {
            $form.addEventListener('submit', function (e) {
                e.preventDefault();
                var text = $msg.value.trim();
                if (text.length < 5) { alert('Comment must be at least 5 characters.'); return; }
                var btn = $form.querySelector('button[type="submit"]');
                btn.disabled = true;
                var payload = {};
                payload[csrfName] = csrfHash;
                payload['message'] = text;
                $.post(postUrl, payload, function (response) {
                    var d = typeof response === 'string' ? JSON.parse(response) : response;
                    if (d.success) { $msg.value = ''; loadComments(); }
                    else { alert(d.message || 'Failed to post comment.'); }
                }).fail(function () { alert('Unable to post comment right now.'); })
                  .always(function () { btn.disabled = false; });
            });
        }
    }());
});
</script>
