<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php require_once dirname(__DIR__) . '/partials/ui_template.php'; ?>
<?php
$current = current_url();
$mode_name = trim((string) ($pr->final_mode_name ?? $pr->mode_of_procurement_name ?? $method['name'] ?? 'Mode not set'));
$served_count = count($rfq_recipients ?? []);
$saved_quotation_rows = $quotations ?? [];
$rfq_vendor_document_requirements = $rfq_vendor_document_requirements ?? [];
$quotation_required_document_links_map = $quotation_required_document_links_map ?? [];
$vendor_requirement_status_map = $vendor_requirement_status_map ?? [];
$vendor_document_version_options_map = $vendor_document_version_options_map ?? [];
$vendor_document_catalog_map = $vendor_document_catalog_map ?? [];
$vendor_requirement_document_map = $vendor_requirement_document_map ?? [];
$purchase_admin_settings = $purchase_admin_settings ?? [];
$rfq_requirement_filter_mode = (string) ($rfq_requirement_filter_mode ?? 'none');
$rfq_tab_label_draft = _l('pr_rfq_tab_draft');
$rfq_tab_label_philgeps = _l('pr_rfq_tab_philgeps');
$rfq_tab_label_served = _l('pr_rfq_tab_served');
$rfq_tab_label_quotations = _l('pr_rfq_tab_quotations');
$rfq_tab_label_review = _l('pr_rfq_tab_review');
$rfq_tab_label_signature = _l('pr_rfq_tab_signature');
$rfq_button_edit_draft_header = _l('pr_rfq_button_edit_draft_header');
$rfq_button_save_draft = _l('pr_rfq_button_save_draft');
$rfq_button_save_philgeps_record = _l('pr_rfq_button_save_philgeps_record');
$rfq_button_mark_philgeps_complete = _l('pr_rfq_button_mark_philgeps_complete');
$rfq_button_mark_philgeps_posting_done = _l('pr_rfq_button_mark_philgeps_posting_done');
$rfq_button_reopen_philgeps_posting = _l('pr_rfq_button_reopen_philgeps_posting');
$rfq_button_open_vendor_registry = _l('pr_rfq_button_open_vendor_registry');
$rfq_button_register_new_vendor = _l('pr_rfq_button_register_new_vendor');
$rfq_button_manage_vendor_documents = _l('pr_rfq_button_manage_vendor_documents');
$rfq_button_view_document = _l('pr_rfq_button_view_document');
$rfq_button_save_link = _l('pr_rfq_button_save_link');
$rfq_button_remove_link = _l('pr_rfq_button_remove_link');
$rfq_button_add_vendor_served = _l('pr_rfq_button_add_vendor_served');
$rfq_button_print_request_for_quotation = _l('pr_rfq_button_print_request_for_quotation');
$rfq_button_remove = _l('pr_rfq_button_remove');
$rfq_button_save_quotations = _l('pr_rfq_button_save_quotations');
$rfq_button_request_twg_review = _l('pr_rfq_button_request_twg_review');
$rfq_button_mark_canvass_complete = sprintf(_l('pr_rfq_button_mark_canvass_complete'), $rfq_processor_label ?? 'Buyers Clerk');
$rfq_button_reopen_canvass = _l('pr_rfq_button_reopen_canvass');
$rfq_button_print_preview = _l('pr_rfq_button_print_preview');
$rfq_button_post_review_comment = _l('pr_rfq_button_post_review_comment');
$rfq_button_finalize_lock_twg_review = _l('pr_rfq_button_finalize_lock_twg_review');
$rfq_button_retract_reopen_twg_review = _l('pr_rfq_button_retract_reopen_twg_review');
$rfq_button_unlock_supplier_quotations = _l('pr_rfq_button_unlock_supplier_quotations');
$rfq_button_post_comment = _l('pr_rfq_button_post_comment');
$rfq_button_finalize_recommendation = sprintf(_l('pr_rfq_button_finalize_recommendation'), $rfq_processor_recommendation_label ?? 'Recommendation');
$rfq_button_open_comparison_review_matrix = _l('pr_rfq_button_open_comparison_review_matrix');
$rfq_button_open_bac_vendor_review = _l('pr_rfq_button_open_bac_vendor_review');
$rfq_button_open_documentary_compliance_review = _l('pr_rfq_button_open_documentary_compliance_review');
$rfq_button_revoke_bac_acknowledgement = _l('pr_rfq_button_revoke_bac_acknowledgement');
$rfq_button_acknowledge_vendor_quotation = _l('pr_rfq_button_acknowledge_vendor_quotation');
$rfq_section_twg_assistance_selection = _l('pr_rfq_section_twg_assistance_selection');
$rfq_section_purchase_request_items = _l('pr_rfq_section_purchase_request_items');
$rfq_section_rfq_header = _l('pr_rfq_section_rfq_header');
$rfq_section_draft_summary = _l('pr_rfq_section_draft_summary');
$rfq_section_philgeps_posting_milestone = _l('pr_rfq_section_philgeps_posting_milestone');
$rfq_section_vendor_proposal_index = _l('pr_rfq_section_vendor_proposal_index');
$rfq_section_required_documentary_requirements_mapping = _l('pr_rfq_section_required_documentary_requirements_mapping');
$rfq_section_register_vendor_quotations = _l('pr_rfq_section_register_vendor_quotations');
$rfq_section_canvass_milestone = sprintf(_l('pr_rfq_section_canvass_milestone'), $rfq_processor_label ?? 'Buyers Clerk');
$rfq_section_rfq_twg_coordination_comments = _l('pr_rfq_section_rfq_twg_coordination_comments');
$rfq_section_review_comment = sprintf(_l('pr_rfq_section_review_comment'), $rfq_processor_label ?? 'Buyers Clerk');
$rfq_section_general_evaluation_report_attachments = _l('pr_rfq_section_general_evaluation_report_attachments');
$rfq_section_philgeps_record = _l('pr_rfq_section_philgeps_record');
$rfq_section_abstract_review_approval = _l('pr_rfq_section_abstract_review_approval');
$rfq_section_abstract_summary_for_signature = _l('pr_rfq_section_abstract_summary_for_signature');
$rfq_section_signature_what_to_do_here = _l('pr_rfq_section_signature_what_to_do_here');
$rfq_section_signature_who_signs_next = _l('pr_rfq_section_signature_who_signs_next');
$rfq_section_signature_review_action = _l('pr_rfq_section_signature_review_action');
$rfq_section_signature_bac_verification_action = _l('pr_rfq_section_signature_bac_verification_action');
        $rfq_section_signature_comparison_review_matrix = _l('pr_rfq_section_signature_comparison_review_matrix');
        $rfq_section_signature_vendor_documentary_compliance = _l('pr_rfq_section_signature_vendor_documentary_compliance');
        $rfq_section_signature_bac_vendor_review = _l('pr_rfq_section_signature_bac_vendor_review');
        $rfq_section_purpose = _l('pr_rfq_section_purpose');
        $rfq_section_procured_items = _l('pr_rfq_section_procured_items');
        $rfq_section_twg_recommended_vendors_award_basis = _l('pr_rfq_section_twg_recommended_vendors_award_basis');
        $rfq_section_signature_progress = _l('pr_rfq_section_signature_progress');
$rfq_modal_print_request_for_quotation = _l('pr_rfq_modal_print_request_for_quotation');
$rfq_modal_attachment_viewer = _l('pr_rfq_modal_attachment_viewer');
$rfq_modal_comparison_review_result_matrix = _l('pr_rfq_modal_comparison_review_result_matrix');
$rfq_modal_vendor_documentary_compliance_review = _l('pr_rfq_modal_vendor_documentary_compliance_review');
$rfq_modal_bac_vendor_review_acknowledgement = _l('pr_rfq_modal_bac_vendor_review_acknowledgement');
$quoted_required_value = (int) ($rfq->quoted_required ?? ($rfq_quoted_required_suggestion ?? 1));
$header_locked = !empty($rfq->header_locked);
$rfq_requires_philgeps = !empty($rfq_requires_philgeps);
$quotation_inputs_locked = !empty($rfq->quotation_locked)
    && in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true);
$twg_returned_for_changes = (string) ($rfq->twg_request_status ?? 'not_requested') === 'returned_for_changes';
$twg_request_exists = in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed', 'returned_for_changes'], true);
$has_twg_assignments = !empty($rfq_twg_assignments);
$evaluation_source = (string) ($rfq->evaluation_source ?? '');
$rfq_processor_label = (string) ($rfq_processor_label ?? 'Buyers Clerk');
$rfq_processor_recommendation_label = $rfq_processor_label . ' Recommendation';
$rfq_permission_profile = $rfq_permission_profile ?? [];
$rfq_tab_permissions = (array) ($rfq_permission_profile['tabs'] ?? []);
$rfq_action_permissions = (array) ($rfq_permission_profile['actions'] ?? []);
$rfq_mode_requirement_count = count($rfq_vendor_document_requirements ?? []);
$rfq_served_return_url = admin_url('procurement_request/workflow/rfq/' . (int) ($pr->id ?? 0) . '#tab-rfq-served');
$vendor_registry_url = admin_url('procurement_request/workflow/vendors?return_url=' . rawurlencode($rfq_served_return_url));
$vendor_create_base_url = admin_url('procurement_request/workflow/vendor_create');
$vendor_documents_base_url = admin_url('procurement_request/workflow/vendor_documents/');
$rfq_procurement_mode_id = (int) (($pr->final_mode_of_procurement_id ?? 0) ?: ($pr->mode_of_procurement_id ?? 0) ?: ($rfq->mode_of_procurement_id ?? 0) ?: 0);
$can_view_rfq_history = !empty($can_view_rfq_history);
$can_manage_rfq_quotations = !empty($can_manage_rfq_quotations);
$can_manage_rfq_canvass = !empty($can_manage_rfq_canvass);
$can_manage_rfq_quotation_canvass_as_buyers_clerk = !empty($can_manage_rfq_quotation_canvass_as_buyers_clerk);
$can_manage_rfq_recommendation = !empty($can_manage_rfq_recommendation);
$buyer_review_has_resolvable_recommendations = !empty($buyer_review_has_resolvable_recommendations);
$can_manage_rfq_bac_acknowledgement = !empty($can_manage_rfq_bac_acknowledgement);
$can_manage_rfq_draft = !empty($can_manage_rfq_draft);
$is_chief_procurement_rfq_reviewer = !empty($is_chief_procurement_rfq_reviewer);
$show_rfq_read_only_notice = $can_view_rfq_history && empty($can_act_on_workflow);
$buyer_review_locked = !empty($rfq->buyer_review_locked);
$twg_review_locked = !empty($rfq->twg_review_locked);
$is_buyer_role = (($rfq_permission_profile['role_code'] ?? '') === 'buyer');
$is_buyers_clerk_role = (($rfq_permission_profile['role_code'] ?? '') === 'buyers_clerk');
$signatory_states = $signatory_states ?? [];
$twg_selected_ids = array_map('intval', array_map(function ($assignment) {
    return $assignment->staff_id ?? 0;
}, $rfq_twg_assignments ?? []));
$vendor_header_palettes = [
    ['header' => '#3f74a8', 'body' => '#e8f3ff'],
    ['header' => '#b77b18', 'body' => '#fff3dd'],
    ['header' => '#7b57a8', 'body' => '#f6eaff'],
    ['header' => '#3f8b63', 'body' => '#e9f8ef'],
    ['header' => '#b35b74', 'body' => '#ffe8ee'],
    ['header' => '#5e69b6', 'body' => '#eef1ff'],
    ['header' => '#b08727', 'body' => '#fff7e8'],
    ['header' => '#3a8a8a', 'body' => '#e8fbfb'],
    ['header' => '#b06395', 'body' => '#fceef7'],
    ['header' => '#6f9951', 'body' => '#eef7e8'],
];
$quotation_recommended_counts = [];
$quotation_total_amounts = [];
foreach (($saved_quotation_rows ?? []) as $quotation_row) {
    $quotation_id = (int) ($quotation_row->id ?? 0);
    $quotation_total_amounts[$quotation_id] = 0;
    foreach (($quotation_items_map[$quotation_id] ?? []) as $quotation_item_row) {
        $quotation_total_amounts[$quotation_id] += (float) ($quotation_item_row->total_price ?? 0);
    }
    $quotation_recommended_counts[$quotation_id] = 0;
}
foreach (($twg_review_map ?? []) as $twg_review_row) {
    $recommended_quotation_id = (int) ($twg_review_row->quotation_id ?? 0);
    if ($recommended_quotation_id > 0 && isset($quotation_recommended_counts[$recommended_quotation_id])) {
        $quotation_recommended_counts[$recommended_quotation_id]++;
    }
}

$vendor_directory = [];
foreach (($vendors ?? []) as $vendor) {
    $vendor_directory[] = [
        'id' => (int) ($vendor->id ?? 0),
        'company_name' => (string) ($vendor->company_name ?? ''),
        'address' => (string) ($vendor->address ?? ''),
        'tin' => (string) ($vendor->tin ?? ''),
        'contact_number' => (string) ($vendor->contact_number ?? ''),
        'email' => (string) ($vendor->email ?? ''),
        'service_channel' => (string) ($vendor->service_channel ?? ''),
    ];
}
$vendor_requirement_status_directory = [];
foreach (($saved_quotation_rows ?? []) as $quotation_row) {
    $vendor_id = (int) ($quotation_row->vendor_id ?? 0);
    $quotation_id = (int) ($quotation_row->id ?? 0);
    if ($vendor_id > 0 && !empty($vendor_requirement_status_map[$quotation_id])) {
        $vendor_requirement_status_directory[$vendor_id] = $vendor_requirement_status_map[$quotation_id];
    }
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

$recipient_rows = [];
$responded_vendor_options = [];
$quotation_vendor_options = [];
$current_datetime_local = date('Y-m-d\TH:i');
foreach (($rfq_recipients ?? []) as $recipient) {
    $recipient_rows[] = [
        'vendor_id' => (int) ($recipient->vendor_id ?? 0),
        'is_saved' => true,
        'company_name' => (string) ($recipient->company_name ?? ''),
        'address' => (string) ($recipient->address ?? ''),
        'tin' => (string) ($recipient->tin ?? ''),
        'contact_number' => (string) ($recipient->contact_number ?? ''),
        'email' => (string) ($recipient->email ?? ''),
        'served_at' => (string) ($recipient->served_at ?? ''),
        'service_channel' => (string) (($recipient->service_channel ?? '') !== '' ? $recipient->service_channel : ($recipient->vendor_service_channel ?? '')),
        'status' => (string) ($recipient->status ?? 'served'),
        'response_status' => (string) ($recipient->response_status ?? 'pending'),
        'response_notes' => (string) ($recipient->response_notes ?? ''),
        'responded_at' => (string) ($recipient->responded_at ?? ''),
    ];
    if (($recipient->response_status ?? 'pending') === 'responded') {
        $responded_vendor_options[] = [
            'vendor_id' => (int) ($recipient->vendor_id ?? 0),
            'company_name' => (string) ($recipient->company_name ?? ''),
            'address' => (string) ($recipient->address ?? ''),
            'tin' => (string) ($recipient->tin ?? ''),
            'contact_number' => (string) ($recipient->contact_number ?? ''),
            'email' => (string) ($recipient->email ?? ''),
        ];
    }
    if (($recipient->response_status ?? 'pending') !== 'no_response') {
        $quotation_vendor_options[] = [
            'vendor_id' => (int) ($recipient->vendor_id ?? 0),
            'company_name' => (string) ($recipient->company_name ?? ''),
            'address' => (string) ($recipient->address ?? ''),
            'tin' => (string) ($recipient->tin ?? ''),
            'contact_number' => (string) ($recipient->contact_number ?? ''),
            'email' => (string) ($recipient->email ?? ''),
        ];
    }
}

$responded_count = count($responded_vendor_options);
$initial_quotation_count = 0;
foreach (($quotations ?? []) as $quotation_row) {
    if ((int) ($quotation_row->vendor_id ?? 0) > 0 || (int) ($quotation_row->id ?? 0) > 0) {
        $initial_quotation_count++;
    }
}
$rfq_status_value = (string) ($rfq->status ?? '');
$philgeps_manual_complete = !empty($rfq->philgeps_manual_complete);
$philgeps_manual_reopened = !empty($rfq->philgeps_manual_reopened);
$philgeps_posting_deadline = trim((string) ($rfq->philgeps_posting_deadline ?? ''));
$philgeps_deadline_passed = $philgeps_posting_deadline !== '' && strtotime($philgeps_posting_deadline . ' 23:59:59') < time();
$philgeps_deadline_status_label = 'Not set';
$philgeps_deadline_status_class = 'label-default';
if ($philgeps_posting_deadline !== '') {
    $deadline_day_delta = (int) floor((strtotime($philgeps_posting_deadline . ' 00:00:00') - strtotime(date('Y-m-d') . ' 00:00:00')) / 86400);
    if ($deadline_day_delta < 0) {
        $philgeps_deadline_status_label = 'Overdue by ' . abs($deadline_day_delta) . ' day(s)';
        $philgeps_deadline_status_class = 'label-danger';
    } elseif ($deadline_day_delta === 0) {
        $philgeps_deadline_status_label = 'Due today';
        $philgeps_deadline_status_class = 'label-warning';
    } else {
        $philgeps_warning_threshold_days = max(1, (int) ($purchase_admin_settings['philgeps_warning_threshold_days'] ?? 2));
        $philgeps_deadline_status_label = $deadline_day_delta <= $philgeps_warning_threshold_days
            ? ('Due in ' . $deadline_day_delta . ' day(s)')
            : 'On time';
        $philgeps_deadline_status_class = $deadline_day_delta <= $philgeps_warning_threshold_days ? 'label-warning' : 'label-success';
    }
}
$twg_staff_directory = [];
foreach (($rfq_twg_assignments ?? []) as $twg_assignment_row) {
    $twg_staff_id = (int) ($twg_assignment_row->staff_id ?? 0);
    if ($twg_staff_id <= 0) {
        continue;
    }
    $twg_staff_directory[$twg_staff_id] = trim((string) ($twg_assignment_row->staff_name ?? ''));
}
$canvass_manual_complete = !empty($rfq->canvass_manual_complete);
$canvass_manual_reopened = !empty($rfq->canvass_manual_reopened);
$quotation_phase_ready = (
    !empty($rfq)
    && in_array($rfq_status_value, ['updating_rfq', 'served', 'received', 'twg_review_requested', 'completed'], true)
    && $served_count > 0
    && (!$rfq_requires_philgeps || $philgeps_manual_complete)
) || $initial_quotation_count > 0;
$draft_completed = $header_locked || (!empty($rfq) && in_array($rfq_status_value, ['updating_rfq', 'served', 'received', 'twg_review_requested', 'completed'], true));
$served_completed = !empty($rfq) && in_array($rfq_status_value, ['served', 'received', 'twg_review_requested', 'completed'], true) && $served_count > 0;
$quotations_completed = !empty($rfq) && (
    $initial_quotation_count > 0
    || in_array($rfq_status_value, ['received', 'twg_review_requested', 'completed'], true)
    || !empty($rfq->quotation_locked)
    || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed', 'returned_for_changes'], true)
);
$review_completed = (
    ($evaluation_source === 'twg' && ($twg_review_locked || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['completed'], true)))
    || ($buyer_review_locked && $evaluation_source === 'buyers_clerk')
);
$review_accessible = !empty($rfq) && (in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed', 'returned_for_changes'], true) || ($buyer_review_locked && $evaluation_source === 'buyers_clerk'));
$buyer_review_accessible = !empty($rfq) && !$has_twg_assignments && $quotations_completed;
$buyer_review_completed = $buyer_review_locked && $evaluation_source === 'buyers_clerk' && $buyer_review_has_resolvable_recommendations;
$buyer_review_needs_repair = $buyer_review_locked && $evaluation_source === 'buyers_clerk' && !$buyer_review_has_resolvable_recommendations;
$signature_accessible = !empty($rfq) && $review_completed;
$signature_completed = false;
$signature_cluster_signed = false;
$signature_required_total = 0;
$signature_signed_total = 0;
$requestor_signature_done = false;
$chief_signature_done = false;
$director_signature_done = false;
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
$signature_completed = $signature_accessible && $signature_cluster_signed && $requestor_signature_done && $chief_signature_done && $director_signature_done;
$rfq_amounts_hidden = $is_buyer_role && !$signature_completed && !$philgeps_deadline_passed;
$signature_completion_percent = $signature_required_total > 0 ? (int) round(($signature_signed_total / $signature_required_total) * 100) : 0;
$signature_initial_candidates = [];
foreach ($signatory_states as $signatory_state) {
    $is_initial_group = !empty($signatory_state['any_one_group']) && (string) ($signatory_state['signing_group'] ?? '') === 'rfq_initial';
    if ($is_initial_group) {
        $signature_initial_candidates[] = $signatory_state;
    }
    if (!empty($signatory_state['is_signed'])) {
        continue;
    }
    if ($is_initial_group) {
        if (!$signature_cluster_signed) {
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
$requestor_is_pending_signer = false;
$requestor_pending_actor = null;
foreach ($signature_current_actors as $_actor) {
    if ((int) ($_actor['signing_order'] ?? 0) === 2) {
        $requestor_is_pending_signer = true;
        $requestor_pending_actor = $_actor;
        break;
    }
}
unset($_actor);
$rfq_signature_cards = [];
foreach ($signatory_states as $signatory_state) {
    $rfq_signature_cards[] = [
        'signed' => !empty($signatory_state['is_signed']),
        'signed_at' => $signatory_state['signed_at'] ?? null,
        'name' => strtoupper((string) ($signatory_state['name'] ?? 'TO BE ASSIGNED')),
        'role' => (string) ($signatory_state['slot_label'] ?? 'Signatory'),
        'dept' => (string) ($signatory_state['designation'] ?? 'Pending assignment'),
        'staff_id' => (int) ($signatory_state['staff_id'] ?? 0),
    ];
}
$served_accessible = $draft_completed || $served_completed || $served_count > 0;
$quotation_accessible = $quotation_phase_ready || $quotations_completed || $review_completed;
$philgeps_completed = !empty($rfq->is_posted_to_philgeps) && !empty($rfq->philgeps_reference) && !empty($rfq_philgeps_attachments);
$philgeps_accessible = $rfq_requires_philgeps && ($review_completed || $signature_accessible || $philgeps_completed);
$comparison_result_label = $evaluation_source === 'buyers_clerk' ? ($rfq_processor_label . ' Recommended') : 'TWG Recommended';
$review_accessible = $review_accessible && ($is_buyers_clerk_role || !empty($is_bac));
$buyer_review_accessible = $buyer_review_accessible && $is_buyers_clerk_role && (float) ($pr->abc_amount ?? 0) < 200000;
$can_finalize_twg_review = $is_buyers_clerk_role && !empty($rfq_action_permissions['finalize_twg_review']);
$can_retract_twg_review = $is_buyers_clerk_role && !empty($rfq_action_permissions['retract_twg_review']);
$can_unlock_twg_quotations = $is_buyers_clerk_role && !empty($rfq_action_permissions['unlock_quotations_for_changes']);
$draft_tab_is_actionable = $can_manage_rfq_draft && !empty($rfq_action_permissions['save_draft']);
$can_save_rfq_served_updates = $can_manage_rfq_canvass
    && (!empty($rfq_action_permissions['process_to_vendors']) || !empty($rfq_action_permissions['save_served_tab']));
$can_mark_rfq_served = $can_manage_rfq_canvass
    && (!empty($rfq_action_permissions['save_served_status']) || !empty($rfq_action_permissions['complete_served_tab']));
$served_tab_is_actionable = $can_save_rfq_served_updates || $can_mark_rfq_served;
$can_toggle_philgeps_manual_on = $can_manage_rfq_canvass
    && (!empty($rfq_action_permissions['save_served_status']) || !empty($rfq_action_permissions['toggle_philgeps_manual_on']));
$can_toggle_philgeps_manual_off = $can_manage_rfq_canvass
    && (!empty($rfq_action_permissions['save_served_status']) || !empty($rfq_action_permissions['toggle_philgeps_manual_off']));
$can_manage_served_philgeps_milestone = $can_toggle_philgeps_manual_on || $can_toggle_philgeps_manual_off;
$rfq_save_vendors_label = _l('pr_rfq_save_vendors');
$rfq_submit_to_buyers_clerk_label = _l('pr_rfq_submit_to_buyers_clerk_for_encoding');
$rfq_served_guidance_actions = _l('pr_rfq_served_guidance_actions', $rfq_save_vendors_label, $rfq_submit_to_buyers_clerk_label);

foreach (['draft', 'philgeps', 'served', 'quotations', 'review', 'buyer_review', 'signature'] as $rfq_tab_key) {
    if (!isset($rfq_tab_permissions[$rfq_tab_key])) {
        continue;
    }
    $permission_row = (array) $rfq_tab_permissions[$rfq_tab_key];
    $is_visible = (($permission_row['visibility_mode'] ?? 'visible') === 'visible') && !empty($permission_row['can_view']);
    switch ($rfq_tab_key) {
        case 'draft': $draft_tab_visible = $is_visible; break;
        case 'philgeps': $philgeps_tab_visible = $is_visible; break;
        case 'served': $served_accessible = $served_accessible && $is_visible; break;
        case 'quotations': $quotation_accessible = $quotation_accessible && $is_visible; break;
        case 'review': $review_accessible = $review_accessible && $is_visible; break;
        case 'buyer_review': $buyer_review_accessible = $buyer_review_accessible && $is_visible; break;
        case 'signature': $signature_accessible = $signature_accessible && $is_visible; break;
    }
}
$draft_tab_visible = isset($draft_tab_visible) ? $draft_tab_visible : true;
$philgeps_tab_visible = isset($philgeps_tab_visible) ? $philgeps_tab_visible : $rfq_requires_philgeps;
$rfq_tab_visibility_lookup = function ($tab_key, $default = 'visible') use ($rfq_tab_permissions) {
    $tab_permissions_row = (array) ($rfq_tab_permissions[$tab_key] ?? []);
    $visibility_mode = trim((string) ($tab_permissions_row['visibility_mode'] ?? $default));
    return in_array($visibility_mode, ['visible', 'hidden', 'disabled'], true) ? $visibility_mode : $default;
};
$rfq_visible_tab_order = [];
if ($draft_tab_visible) { $rfq_visible_tab_order[] = 'draft'; }
if ($rfq_requires_philgeps && $philgeps_tab_visible) { $rfq_visible_tab_order[] = 'philgeps'; }
if ($rfq_tab_visibility_lookup('served') !== 'hidden') { $rfq_visible_tab_order[] = 'served'; }
if ($rfq_tab_visibility_lookup('quotations') !== 'hidden') { $rfq_visible_tab_order[] = 'quotations'; }
if ($rfq_tab_visibility_lookup('review') !== 'hidden') { $rfq_visible_tab_order[] = 'review'; }
if (!$has_twg_assignments && $rfq_tab_visibility_lookup('buyer_review') !== 'hidden') { $rfq_visible_tab_order[] = 'buyer_review'; }
if ($rfq_tab_visibility_lookup('signature') !== 'hidden') { $rfq_visible_tab_order[] = 'signature'; }
$active_rfq_tab_key = !empty($rfq_visible_tab_order) ? (string) $rfq_visible_tab_order[0] : 'draft';
$default_quotation_number = trim((string) ($rfq->rfq_number ?? $rfq_number_preview ?? ''));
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
        if (empty($existing_review)) {
            $existing_review = (object) [
                'pr_item_id' => $pr_item_id,
                'reviewer_staff_id' => (int) get_staff_user_id(),
                'recommendation_remarks' => '',
            ];
        }
        $existing_review->quotation_id = $candidate_items[0]['quotation_id'];
        $existing_review->recommended_quotation_item_id = $candidate_items[0]['quotation_item_id'];
        $resolved_review_map[$pr_item_id] = $existing_review;
    }
}
$recommended_vendor_groups = [];
$recommended_vendor_group_index = 0;
$bac_vendor_tab_rows = [];
foreach ($saved_quotation_rows as $quotation_index => $quotation_row) {
    $quotation_id = (int) ($quotation_row->id ?? 0);
    if ($quotation_id <= 0) {
        continue;
    }

    $bac_vendor_rows = [];
    foreach ($pr_item_rows as $pr_item_row) {
        $matched_vendor_item = null;
        foreach (($quotation_items_map[$quotation_id] ?? []) as $quotation_item_row) {
            if ((int) ($quotation_item_row->pr_item_id ?? 0) === (int) ($pr_item_row['id'] ?? 0)) {
                $matched_vendor_item = $quotation_item_row;
                break;
            }
        }
        $bac_vendor_rows[] = [
            'pr_item' => $pr_item_row,
            'quotation_item' => $matched_vendor_item,
        ];
    }
    $bac_vendor_tab_rows[] = [
        'quotation' => $quotation_row,
        'rows' => $bac_vendor_rows,
        'attachments' => $quotation_attachments_map[$quotation_id] ?? [],
        'palette' => $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)],
        'tab_id' => 'rfq-bac-vendor-' . $quotation_id,
    ];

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
            'review' => $review_row,
            'quotation_item' => $matched_item,
            'attachments' => $twg_attachment_map[(int) $pr_item_row['id']] ?? [],
        ];
    }

    if (empty($group_rows)) {
        continue;
    }

    $palette = $vendor_header_palettes[$recommended_vendor_group_index % count($vendor_header_palettes)];
    $recommended_vendor_groups[] = [
        'quotation' => $quotation_row,
        'rows' => $group_rows,
        'group_total' => $group_total,
        'palette' => $palette,
        'collapse_id' => 'rfqRecommendedVendorGroup' . $quotation_id,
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
    $recommended_vendor_group_index++;
}

$signature_current_user_slot = null;
foreach ($signature_current_actors as $current_actor) {
    if ((int) ($current_actor['staff_id'] ?? 0) === (int) get_staff_user_id()) {
        $signature_current_user_slot = $current_actor;
        break;
    }
}

if (!function_exists('rfq_tab_class')) {
    function rfq_tab_class($accessible, $completed, $visibility_mode = 'visible')
    {
        if ($completed) {
            return 'rfq-tab-complete';
        }
        if ($visibility_mode !== 'visible' || !$accessible) {
            return 'rfq-tab-locked';
        }
        return 'rfq-tab-pending';
    }
}

if (!function_exists('rfq_tab_visibility_mode')) {
    function rfq_tab_visibility_mode($permissions, $tab_key, $default = 'visible')
    {
        return (string) ($permissions[$tab_key]['visibility_mode'] ?? $default);
    }
}

if (empty($quotations)) {
    $blank = new stdClass();
    $blank->id = 0;
    $blank->vendor_id = (int) ($quotation_vendor_options[0]['vendor_id'] ?? 0);
    $blank->company_name = (string) ($quotation_vendor_options[0]['company_name'] ?? '');
    $blank->address = (string) ($quotation_vendor_options[0]['address'] ?? '');
    $blank->tin = (string) ($quotation_vendor_options[0]['tin'] ?? '');
    $blank->contact_number = (string) ($quotation_vendor_options[0]['contact_number'] ?? '');
    $blank->email = (string) ($quotation_vendor_options[0]['email'] ?? '');
    $blank->committed_delivery_period = '';
    $blank->quotation_number = '';
    $blank->quoted_at = '';
    $blank->served_at = '';
    $blank->service_channel = '';
    $blank->status = 'received';
    $blank->remarks = '';
    $blank->total_amount = 0;
    $quotations = [$blank];
}
?>
<div id="wrapper">
<div class="content">

    <?php echo pr_page_header([
        'icon' => 'fa-envelope-open-o',
        'title' => 'RFQ Workspace',
        'subtitle' => 'PR #' . htmlspecialchars($pr->pr_number ?: 'Draft') . ' | ' . htmlspecialchars($mode_name),
        'actions' => '<a href="' . admin_url('procurement_request/purchase_request/view/' . (int) $pr->id) . '" class="btn btn-default btn-sm"><i class="fa fa-arrow-left"></i> Back to PR</a>'
            . ' <a href="' . $vendor_registry_url . '" class="btn btn-info btn-sm"><i class="fa fa-building-o"></i> Vendor Registry</a>',
    ]); ?>

    <?php if (is_admin()): ?>
    <div class="pm-workflow-nav">
        <?php foreach ($workflow_nav as $nav): ?>
            <?php $active_nav = strpos($nav['href'], admin_url('procurement_request/workflow/rfq/' . (int) $pr->id)) === 0 && strpos($current, admin_url('procurement_request/workflow/rfq/' . (int) $pr->id)) === 0; ?>
            <a href="<?php echo $nav['href']; ?>" class="btn btn-sm <?php echo $active_nav ? 'btn-primary' : 'btn-default'; ?>"><?php echo htmlspecialchars($nav['label']); ?></a>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($deadline_summary['has_deadline'])): ?>
        <div class="alert alert-<?php echo $deadline_summary['deadline_status'] === 'overdue' ? 'danger' : ($deadline_summary['deadline_status'] === 'warning' ? 'warning' : 'info'); ?>">
            <strong><?php echo htmlspecialchars($deadline_summary['current_step']->step_label ?? 'Current Step'); ?> deadline:</strong>
            <?php echo htmlspecialchars($deadline_summary['deadline_message']); ?>
            <?php if (!empty($deadline_summary['deadline_at'])): ?>
                Deadline is <?php echo date('M d, Y h:i A', strtotime($deadline_summary['deadline_at'])); ?>.
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <style>
        .rfq-tab-shell .nav-tabs { border-bottom: 1px solid #dfe5dc; }
        .rfq-tab-shell .nav-tabs > li > a { font-weight: 600; color: #365125; border-radius: 8px 8px 0 0; margin-right: 6px; border-width: 1px; border-style: solid; }
        .rfq-tab-shell .nav-tabs > li.active > a,
        .rfq-tab-shell .nav-tabs > li.active > a:focus,
        .rfq-tab-shell .nav-tabs > li.active > a:hover { background: #f7faf6; border-color: #dfe5dc #dfe5dc transparent; color: #1f3713; }
        .rfq-tab-shell .nav-tabs > li.rfq-tab-complete > a,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-complete > a:hover,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-complete > a:focus { background: #e5f4df; color: #27411c; border-color: #b9d8ad; }
        .rfq-tab-shell .nav-tabs > li.rfq-tab-pending > a,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-pending > a:hover,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-pending > a:focus { background: #fff1dd; color: #8a5718; border-color: #efc992; }
        .rfq-tab-shell .nav-tabs > li.rfq-tab-locked > a,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-locked > a:hover,
        .rfq-tab-shell .nav-tabs > li.rfq-tab-locked > a:focus { background: #eceff3; color: #6f7882; border-color: #cfd6de; }
        .rfq-tab-shell .nav-tabs > li.rfq-tab-locked > a .label { background: #b7bec8; }
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-complete > a,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-complete > a:hover,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-complete > a:focus { background: #dff0d8; border-color: #b7d4aa #b7d4aa transparent; color: #20401c; }
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-pending > a,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-pending > a:hover,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-pending > a:focus { background: #ffe7c2; border-color: #efc992 #efc992 transparent; color: #7b4b12; }
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-locked > a,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-locked > a:hover,
        .rfq-tab-shell .nav-tabs > li.active.rfq-tab-locked > a:focus { background: #dfe4ea; border-color: #c7d0da #c7d0da transparent; color: #5f6771; }
        .rfq-tab-pane { padding-top: 18px; }
        .rfq-tabs-card { border: 1px solid #dfe5dc; border-radius: 10px; background: #fff; overflow: hidden; box-shadow: 0 1px 3px rgba(20, 32, 20, 0.05); }
        .rfq-tabs-card .nav-tabs { margin: 0; padding: 14px 14px 0; background: #f7faf6; }
        .rfq-tabs-card .tab-content { padding: 0 14px 14px; }
        .rfq-workspace-section { margin-bottom: 18px; }
        .rfq-quote-card { border: 1px solid #dfe5dc; border-radius: 8px; margin-bottom: 18px; background: #fff; overflow: hidden; }
        .rfq-quote-card-header { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 12px 15px; background: #f7faf6; border-bottom: 1px solid #dfe5dc; cursor: pointer; }
        .rfq-quote-card-body { padding: 15px; }
        .rfq-quote-card.is-collapsed .rfq-quote-card-body { display: none; }
        .rfq-quote-card-header-main { min-width: 0; flex: 1 1 auto; }
        .rfq-quote-card-header-meta { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; justify-content: flex-end; }
        .rfq-quote-summary-total { font-size: 15px; font-weight: 700; color: #2d4a22; }
        .rfq-quote-badge { display: inline-block; padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 700; }
        .rfq-quote-header-toggle { color: #55704d; }
        .rfq-quote-card.is-collapsed .rfq-quote-header-toggle .fa:before { content: "\f078"; }
        .rfq-quote-card:not(.is-collapsed) .rfq-quote-header-toggle .fa:before { content: "\f077"; }
        .rfq-quote-rank-low .rfq-quote-card-header { background: #e3f4df; border-bottom-color: #b9d8ad; }
        .rfq-quote-rank-low .rfq-quote-badge { background: #bfe4b5; color: #1e4a1e; }
        .rfq-quote-rank-mid .rfq-quote-card-header { background: #fff4d8; border-bottom-color: #efd28f; }
        .rfq-quote-rank-mid .rfq-quote-badge { background: #f3df9a; color: #765200; }
        .rfq-quote-rank-high .rfq-quote-card-header { background: #f9dfdf; border-bottom-color: #e1b7b7; }
        .rfq-quote-rank-high .rfq-quote-badge { background: #efc1c1; color: #7a1f1f; }
        .rfq-meta-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .rfq-summary-chip { display: inline-block; margin: 0 8px 8px 0; padding: 6px 10px; border-radius: 999px; background: #f4f8f2; border: 1px solid #d6e2d0; font-size: 12px; }
        .rfq-quote-total { font-size: 16px; font-weight: 700; color: #2d4a22; }
        <?php if ($rfq_amounts_hidden): ?>
        .quotation-total-summary,
        .quotation-total-amount,
        .rfq-amount-cell,
        .compare-total-cost,
        .rfq-quote-total { filter: blur(6px); user-select: none; pointer-events: none; }
        <?php endif; ?>
        .rfq-items-table td, .rfq-items-table th { vertical-align: top !important; }
        .rfq-readonly { background: #f7f7f7 !important; }
        .is-invalid { border-color: #d9534f !important; box-shadow: 0 0 0 1px rgba(217, 83, 79, 0.08); }
        .rfq-summary-list { margin: 0; padding-left: 18px; }
        .rfq-summary-list li { margin-bottom: 8px; }
        .rfq-help-card { border: 1px dashed #d6e2d0; border-radius: 8px; padding: 12px; background: #fbfdf9; }
        .rfq-guidance-card { border: 1px solid #d7e6d0; border-radius: 8px; background: #f7fbf5; padding: 14px; margin-bottom: 14px; }
        .rfq-guidance-card h5 { margin: 0 0 8px; color: #2c4a20; font-weight: 700; }
        .rfq-guidance-card ol { margin: 0; padding-left: 18px; }
        .rfq-guidance-card li { margin-bottom: 6px; color: #3d4b39; }
        .rfq-vendor-assigned-note { border: 1px solid #dfe5dc; border-radius: 8px; background: #f8fbf6; padding: 12px; margin-bottom: 14px; }
        .rfq-vendor-assigned-note.is-invalid { border-color: #d9534f !important; background: #fff5f5; }
        .rfq-vendor-summary { border: 1px solid #dfe5dc; border-radius: 8px; background: #f9fcf8; padding: 14px; margin-bottom: 14px; }
        .rfq-vendor-summary-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 16px; }
        .rfq-vendor-summary-item strong { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #61725b; margin-bottom: 4px; }
        .rfq-vendor-summary-item span { color: #2e3b2c; }
        .rfq-spec-cell { position: relative; }
        .rfq-spec-actions { margin-top: 8px; }
        .rfq-copy-spec-btn { white-space: nowrap; }
        .rfq-upload-panel { border: 1px solid #dfe5dc; border-radius: 8px; background: #fbfdf9; padding: 14px; margin-bottom: 14px; }
        .rfq-dropzone { border: 2px dashed #bdd3b5; border-radius: 8px; background: #f4faf1; padding: 18px; text-align: center; color: #55704d; cursor: pointer; transition: background-color .2s ease, border-color .2s ease; }
        .rfq-dropzone.is-dragover { background: #eaf6e4; border-color: #8fb685; }
        .rfq-dropzone input[type="file"] { display: none; }
        .rfq-upload-preview-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .rfq-upload-preview-item { min-width: 140px; max-width: 220px; border: 1px solid #dce7d7; border-radius: 8px; background: #fff; padding: 10px; position: relative; }
        .rfq-upload-preview-item .fa { font-size: 22px; color: #6c8d63; margin-bottom: 8px; }
        .rfq-upload-preview-item-name { font-size: 12px; color: #2e3b2c; word-break: break-word; }
        .rfq-upload-preview-remove { position: absolute; top: 6px; right: 6px; border: 0; background: transparent; color: #b34a4a; }
        .rfq-signature-hero { border: 1px solid #d7e6d0; border-radius: 12px; background: linear-gradient(135deg, #2f5c23 0%, #4f8b3d 60%, #6cad54 100%); color: #fff; padding: 18px 20px; margin-bottom: 16px; box-shadow: 0 10px 24px rgba(47, 92, 35, 0.16); }
        .rfq-signature-hero-title { font-size: 24px; font-weight: 800; margin-bottom: 6px; }
        .rfq-signature-hero-subtitle { font-size: 14px; opacity: .92; max-width: 820px; }
        .rfq-signature-chip-row { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 14px; }
        .rfq-signature-chip { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.18); border-radius: 999px; padding: 8px 12px; font-size: 12px; font-weight: 600; }
        .rfq-signature-layout { display: grid; grid-template-columns: minmax(0, 1.7fr) minmax(320px, 0.9fr); gap: 18px; align-items: start; }
        .rfq-signature-main .pm-panel,
        .rfq-signature-side .pm-panel { margin-bottom: 16px; }
        .rfq-signature-side { position: sticky; top: 18px; align-self: start; }
        .rfq-signature-progress-bar { height: 10px; border-radius: 999px; background: #e7efe3; overflow: hidden; margin: 10px 0 14px; }
        .rfq-signature-progress-fill { height: 100%; background: linear-gradient(90deg, #4f8b3d, #84c76d); }
        .rfq-signature-callout { border-radius: 10px; padding: 12px 14px; margin-bottom: 12px; }
        .rfq-signature-callout strong { display: block; margin-bottom: 4px; }
        .rfq-signature-callout-info { background: #eef7ea; border: 1px solid #cfe4c7; color: #2d4a22; }
        .rfq-signature-callout-warning { background: #fff4df; border: 1px solid #f0d49a; color: #8a5b16; }
        .rfq-signature-callout-success { background: #e7f6e3; border: 1px solid #bcdab4; color: #21501c; }
        .rfq-signature-quick-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; margin-bottom: 14px; }
        .rfq-signature-quick-card { border: 1px solid #dfe5dc; border-radius: 10px; background: #fbfdf9; padding: 14px; }
        .rfq-signature-quick-label { font-size: 11px; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: #6d7c67; margin-bottom: 6px; }
        .rfq-signature-quick-value { font-size: 18px; font-weight: 800; color: #29411e; }
        .rfq-signature-quick-subvalue { font-size: 12px; color: #61725b; margin-top: 4px; }
        .rfq-signature-action-row { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
        .rfq-signature-info-table { margin-bottom: 15px; }
        .rfq-signature-info-table th { width: 22%; background: #f2f8ef; color: #28411c; border-color: #d9e6d3; font-weight: 700; }
        .rfq-signature-info-table td { background: #fff; border-color: #d9e6d3; color: #24351d; font-weight: 600; }
        .rfq-signature-summary-table thead th { background: #f2f8ef; color: #28411c; border-color: #d9e6d3; font-weight: 700; }
        .rfq-signature-summary-table tbody td { vertical-align: top !important; }
        .rfq-signature-summary-table tbody tr:nth-child(even) td { background: #fcfdfb; }
        .rfq-signature-step { border: 1px solid #e2e9dd; border-radius: 10px; padding: 12px; margin-bottom: 10px; background: #fff; }
        .rfq-signature-step.is-signed { border-color: #bdd8b4; background: #f2faef; }
        .rfq-signature-step.is-current { border-color: #f0d49a; background: #fff8e8; box-shadow: inset 0 0 0 1px rgba(240, 212, 154, 0.35); }
        .rfq-signature-step-head { display: flex; justify-content: space-between; gap: 10px; align-items: flex-start; }
        .rfq-signature-step-title { font-weight: 700; color: #28411c; }
        .rfq-signature-step-meta { color: #697767; font-size: 12px; margin-top: 4px; }
        .rfq-signature-step-note { margin-top: 8px; font-size: 12px; color: #61725b; }
        .rfq-signature-comment-stream { max-height: 260px; overflow: auto; }
        .rfq-signature-comment-entry { border-bottom: 1px solid #e8eee4; padding: 10px 0; }
        .rfq-signature-comment-entry:last-child { border-bottom: 0; }
        .rfq-signature-attachment-strip { display: flex; flex-wrap: wrap; gap: 8px; }
        .rfq-recommended-vendor-card { border: 1px solid #dfe5dc; border-radius: 10px; margin-bottom: 14px; overflow: hidden; background: #fff; }
        .rfq-recommended-vendor-header { display: flex; justify-content: space-between; gap: 12px; align-items: center; padding: 14px 16px; cursor: pointer; color: #fff; }
        .rfq-recommended-vendor-title { font-size: 16px; font-weight: 800; margin-bottom: 4px; }
        .rfq-recommended-vendor-subtitle { font-size: 12px; opacity: .92; }
        .rfq-recommended-vendor-meta { display: flex; align-items: center; flex-wrap: wrap; gap: 8px; justify-content: flex-end; }
        .rfq-recommended-vendor-total { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); border-radius: 999px; padding: 6px 10px; font-size: 12px; font-weight: 700; }
        .rfq-recommended-vendor-body { padding: 0; }
        .rfq-recommended-vendor-table thead th { background: #eff7ea; color: #28411c; border-color: #d4e4cc; font-weight: 700; }
        .rfq-recommended-vendor-table td { vertical-align: top !important; }
        .rfq-recommended-vendor-table tbody tr:nth-child(even) td { background: #fcfefb; }
        .rfq-recommended-vendor-offer { font-weight: 700; color: #29411e; margin-bottom: 4px; }
        .rfq-recommended-vendor-notes { font-size: 12px; color: #5d6c58; }
        .rfq-recommended-vendor-attachments { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
        .rfq-signature-utility-card { border: 1px dashed #d3e3cb; border-radius: 10px; padding: 14px; background: #fbfdf9; margin-bottom: 14px; }
        .rfq-signature-utility-card h5 { margin: 0 0 6px; font-weight: 800; color: #27411d; }
        .rfq-signature-utility-card p { margin: 0 0 10px; color: #5f7158; }
        .rfq-signature-meta-line { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 6px; font-size: 12px; color: #5b6d54; }
        .rfq-signature-meta-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 999px; border: 1px solid #d7e4d1; background: #f4faf1; padding: 5px 10px; }
        .rfq-comparison-modal-scroll { max-height: 72vh; overflow: auto; border-top: 1px solid #e4ece0; }
        .rfq-comparison-modal-table { min-width: 1680px; margin-bottom: 0; }
        .rfq-bac-review-shell { border: 1px solid #d9e5d4; border-radius: 12px; overflow: hidden; background: #fff; }
        .rfq-bac-review-header { padding: 14px 16px; background: linear-gradient(135deg, #fff7ea 0%, #fef1d2 100%); border-bottom: 1px solid #eed8a5; }
        .rfq-bac-review-tabs { padding: 12px; background: linear-gradient(180deg, #fffdf7 0%, #fff8e9 100%); border-bottom: 1px solid #eee4cb; overflow-x: auto; white-space: nowrap; display: flex; gap: 10px; }
        .rfq-bac-review-tabs > li { float: none; display: inline-block; margin-bottom: 0; flex: 0 0 auto; }
        .rfq-bac-review-tabs > li > a { color: #6f5312; font-weight: 700; border: 1px solid #eadbb0; border-radius: 12px; background: #fff; min-width: 220px; padding: 12px 14px; box-shadow: 0 4px 12px rgba(111, 83, 18, 0.08); }
        .rfq-bac-review-tabs > li.active > a,
        .rfq-bac-review-tabs > li.active > a:hover,
        .rfq-bac-review-tabs > li.active > a:focus { background: linear-gradient(135deg, #fff6d8 0%, #ffefb9 100%); border-color: #dfc16a; color: #3c2d0a; box-shadow: 0 8px 18px rgba(190, 152, 44, 0.22); }
        .rfq-bac-review-tabs > li > a:hover { background: #fffaf0; border-color: #e2c97e; }
        .rfq-bac-tab-card-name { display: block; font-size: 14px; font-weight: 800; color: #3c2d0a; margin-bottom: 6px; }
        .rfq-bac-tab-card-meta { display: flex; flex-wrap: wrap; gap: 6px; }
        .rfq-bac-tab-card-badge { display: inline-flex; align-items: center; gap: 5px; border-radius: 999px; padding: 4px 8px; font-size: 11px; font-weight: 700; background: #fff6da; color: #7a5710; border: 1px solid #edd08d; }
        .rfq-bac-tab-card-badge.is-success { background: #edf8ea; color: #2b6b2f; border-color: #b8dbb7; }
        .rfq-bac-tab-card-badge.is-muted { background: #f5f5f5; color: #66727a; border-color: #d9dfe3; }
        .rfq-bac-review-pane { padding: 16px; }
        .rfq-bac-vendor-hero { border-radius: 10px; padding: 14px 16px; color: #fff; margin-bottom: 14px; }
        .rfq-bac-vendor-hero h5 { margin: 0 0 4px; font-size: 18px; font-weight: 800; }
        .rfq-bac-vendor-hero p { margin: 0; opacity: .92; }
        .rfq-bac-vendor-hero-meta { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
        .rfq-bac-vendor-hero-meta span { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.2); border-radius: 999px; padding: 5px 10px; font-size: 12px; font-weight: 700; }
        .rfq-bac-review-table { min-width: 1100px; }
        .rfq-bac-review-table thead th { background: #f7fbf4; color: #28411c; border-color: #d7e6d0; }
        .rfq-bac-review-table td { vertical-align: top !important; }
        .rfq-bac-review-table tbody tr:nth-child(even) td { background: #fcfefb; }
        .rfq-bac-review-empty { color: #8b9684; font-style: italic; }
        .rfq-bac-review-actions { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px; }
        .rfq-compare-table .compare-vendor-group-header.is-recommended,
        .rfq-compare-table .compare-vendor-subheader.is-recommended { box-shadow: inset 0 0 0 2px rgba(255,255,255,.55); }
        .rfq-compare-table .compare-vendor-cell.compare-recommended-column { background: #fff8d9 !important; box-shadow: inset 0 0 0 1px #efd27a; }
        .rfq-compare-table .compare-vendor-group-header .compare-header-badge-row { display: flex; flex-wrap: wrap; gap: 6px; justify-content: center; margin-bottom: 8px; }
        .rfq-compare-table .compare-vendor-group-header .compare-header-badge-row .label { font-size: 10px; letter-spacing: .03em; }
        .rfq-bac-review-modal-body { max-height: 78vh; overflow: auto; padding: 0; }
        @media (max-width: 991px) { .rfq-signature-layout { grid-template-columns: 1fr; } }
        @media (max-width: 767px) {
            .rfq-signature-hero { padding: 16px; }
            .rfq-signature-hero-title { font-size: 20px; }
            .rfq-signature-quick-grid { grid-template-columns: 1fr; }
        }
        @media (max-width: 991px) { .rfq-signature-side { position: static; } }
        .rfq-existing-attachment-list { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 12px; }
        .rfq-existing-attachment-box { min-width: 150px; max-width: 240px; border: 1px solid #b9d8ad; border-radius: 8px; background: #e8f6e3; padding: 12px; position: relative; }
        .rfq-existing-attachment-box .fa { font-size: 20px; color: #4f7c43; margin-bottom: 8px; }
        .rfq-existing-attachment-box.is-removed { opacity: .45; background: #f5f5f5; border-color: #d8d8d8; }
        .rfq-existing-attachment-type { display: inline-block; font-size: 11px; font-weight: 700; color: #2f5f25; margin-bottom: 6px; }
        .rfq-existing-attachment-name { font-size: 12px; color: #2e3b2c; word-break: break-word; margin-bottom: 10px; }
        .rfq-existing-attachment-actions { display: flex; gap: 6px; flex-wrap: wrap; }
        .rfq-existing-attachment-actions .btn-danger,
        .rfq-existing-attachment-actions .btn-danger .fa { color: #fff !important; }
        .rfq-url-row { display: flex; align-items: center; gap: 8px; margin-top: 8px; }
        .rfq-url-row .form-control { flex: 1 1 auto; }
        .rfq-url-row-actions { display: flex; align-items: center; gap: 6px; }
        .rfq-items-table .col-item-no,
        .rfq-items-table .col-qty,
        .rfq-items-table .col-uom,
        .rfq-items-table .cell-item-no,
        .rfq-items-table .cell-qty,
        .rfq-items-table .cell-uom { white-space: nowrap; }
        .rfq-items-table .col-item-no,
        .rfq-items-table .cell-item-no { width: 1%; min-width: 48px; text-align: center; }
        .rfq-items-table .col-qty,
        .rfq-items-table .cell-qty { width: 1%; min-width: 76px; text-align: center; }
        .rfq-items-table .col-uom,
        .rfq-items-table .cell-uom { width: 1%; min-width: 68px; text-align: center; }
        .rfq-recipient-card { border: 1px solid #e2e8de; border-radius: 8px; padding: 14px; margin-bottom: 12px; background: #fff; }
        .rfq-recipient-card.collapsed-card .rfq-recipient-card-body { display: none; }
        .rfq-recipient-card-header { display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom: 12px; }
        .rfq-recipient-card.collapsed-card .rfq-recipient-card-header { margin-bottom:0; }
        .rfq-recipient-card-body { background: #eef8ea; border: 1px solid #c9dfbe; border-radius: 8px; padding: 12px; }
        .rfq-recipient-card-body .form-control { background: #f7fcf4; border-color: #bdd8ae; }
        .rfq-recipient-card-body .form-control[readonly],
        .rfq-recipient-card-body .form-control:disabled { background: #e4f2dc; }
        .rfq-recipient-card.rfq-duplicate-entry { border-color: #f0ad4e; background: #fff4e5; box-shadow: 0 0 0 1px rgba(240, 173, 78, 0.18); }
        .rfq-registry-helper { margin-top: 10px; padding: 10px 12px; border: 1px dashed #bfd2b2; border-radius: 8px; background: #f8fcf6; }
        .rfq-registry-helper-actions { display:flex; gap:8px; flex-wrap:wrap; margin-top:8px; }
        .rfq-registry-match-banner { margin-top: 12px; padding: 10px 12px; border-radius: 8px; border: 1px solid #9ed3a4; background: #ecfbef; color: #216332; display:flex; justify-content:space-between; gap:12px; align-items:center; flex-wrap:wrap; }
        .rfq-registry-match-banner .label { background: #2f8f4f; color: #fff; }
        .rfq-requirement-panel { margin-top: 14px; border: 1px solid #d7e4cf; border-radius: 8px; background: #fbfdf9; }
        .rfq-requirement-panel-header { padding: 12px 14px; border-bottom: 1px solid #e5efe0; display:flex; justify-content:space-between; gap:10px; align-items:center; flex-wrap:wrap; }
        .rfq-requirement-panel-body { padding: 14px; }
        .rfq-requirement-table { margin-bottom: 0; min-width: 980px; }
        .rfq-requirement-table th { background: #eef6ea; color: #2a4b2f; font-size: 12px; }
        .rfq-requirement-table td { vertical-align: top; background: #fff; }
        .rfq-requirement-doc-status { display: inline-block; margin-top: 6px; font-size: 11px; color: #5c6d59; }
        .rfq-requirement-required-flag { display:inline-block; margin-left:8px; background:#d9534f; color:#fff; font-size:11px; font-weight:700; border-radius:999px; padding:2px 8px; text-transform:uppercase; letter-spacing:.02em; }
        .rfq-requirement-suggestion { margin-top:6px; font-size:11px; color:#8a6d1d; font-weight:600; }
        .rfq-requirement-modal-vendor { font-size: 16px; font-weight: 700; color: #25502b; }
        .rfq-requirement-modal-subnote { margin-top:4px; color:#62755e; }
        .rfq-requirement-modal-header-row { display:flex; justify-content:space-between; align-items:flex-start; gap:12px; flex-wrap:wrap; }
        .rfq-requirement-modal-save-wrap { margin-left:auto; }
        .rfq-requirement-guide-note { margin-top:10px; padding:10px 12px; border-radius:8px; background:#fff9e8; border:1px solid #ecd69d; color:#6f5416; }
        .rfq-requirement-doc-actions { display:flex; gap:6px; flex-wrap:wrap; }
        .rfq-requirement-doc-empty { color: #8c9a87; font-style: italic; }
        .rfq-requirement-status-pill { display:inline-block; min-width:110px; text-align:center; font-size:11px; font-weight:700; border-radius:999px; padding:5px 10px; }
        .rfq-requirement-status-pill.is-complied { background:#2f8f4f; color:#fff; }
        .rfq-requirement-status-pill.is-pending { background:#f0ad4e; color:#fff; }
        .rfq-requirement-status-pill.is-empty { background:#d9534f; color:#fff; }
        .rfq-requirement-top-panel { margin-bottom: 12px; border: 1px solid #d6e6cb; border-radius: 8px; background: linear-gradient(180deg, #f8fcf5 0%, #eef7e8 100%); }
        .rfq-requirement-top-panel .pm-panel-body { padding: 14px; }
        .rfq-doc-preview-stage { width:100%; height:100%; display:flex; align-items:center; justify-content:center; overflow:auto; background:#f4f7fb; border-radius:4px; }
        .rfq-doc-preview-image { max-width:100%; max-height:100%; transform-origin:center center; transition:transform .15s ease; }
        .rfq-doc-preview-toolbar { display:flex; gap:8px; align-items:center; flex-wrap:wrap; }
        .rfq-duplicate-warning { margin-top: 10px; color: #8a5718; font-weight: 600; }
        .rfq-scroll { overflow-x: auto; }
        .rfq-compare-table { min-width: 1400px; }
        .rfq-compare-table .compare-pr-group-header { background: #4f8f56; color: #fff; }
        .rfq-compare-table .compare-pr-subheader { background: #dff1df; color: #244028; }
        .rfq-compare-table .compare-pr-cell { background: #f2fbf2; }
        .rfq-compare-table .compare-vendor-group-header { color: #fff; }
        .rfq-compare-table .compare-vendor-subheader { color: #fff; }
        .rfq-compare-table .compare-vendor-cell { vertical-align: top; }
        .rfq-compare-table .compare-total-cost { font-weight: 700; font-size: 15px; }
        .rfq-compare-table .compare-vendor-total-row td { font-weight: 700; }
        .rfq-compare-table .compare-vendor-total-label { text-align: right; }
        .rfq-compare-table .compare-recommended-cell { background: #fff8d9 !important; box-shadow: inset 0 0 0 1px #efd27a; position: relative; }
        .rfq-compare-table .compare-recommended-badge { display: inline-block; margin-top: 6px; background: #6dab4d; color: #fff; font-size: 11px; font-weight: 700; border-radius: 999px; padding: 2px 8px; }
        .rfq-compare-table .compare-recommendation-header { background: #fff4d8; color: #6f4a07; }
        .rfq-compare-table .compare-recommendation-cell { background: #fffaf0; min-width: 220px; }
        .rfq-compare-table .compare-recommendation-vendor { font-weight: 700; color: #2d4a22; }
        .rfq-compare-table .compare-recommendation-price { margin-top: 6px; font-weight: 700; color: #6f4a07; }
        .rfq-compare-table .compare-recommendation-notes { margin-top: 8px; font-size: 12px; color: #5a6855; }
        .rfq-compare-table .compare-twg-remarks { margin-top: 8px; padding: 8px; background: rgba(255,255,255,.65); border-radius: 6px; font-size: 12px; }
        .rfq-compare-table .compare-twg-attachments { margin-top: 8px; display: flex; flex-wrap: wrap; gap: 6px; }
        .rfq-compare-table .compare-twg-attachment-link { display: inline-flex; align-items: center; gap: 4px; background: rgba(255,255,255,.78); border: 1px solid rgba(0,0,0,.08); border-radius: 999px; padding: 3px 8px; font-size: 11px; color: #2e3a43; text-decoration: none; }
        .rfq-general-review-attachments { margin-top: 14px; padding: 14px; border: 1px solid #dbe7d3; background: #f7fbf3; border-radius: 8px; }
        .rfq-general-review-attachments-list { display: flex; flex-wrap: wrap; gap: 8px; margin-top: 8px; }
        .rfq-general-review-attachment-link { display: inline-flex; align-items: center; gap: 6px; background: #fff; border: 1px solid #d9e7d0; border-radius: 999px; padding: 6px 10px; color: #2f5032; text-decoration: none; }
        @media (max-width: 767px) {
            .rfq-tabs-card .nav-tabs {
                display: flex;
                flex-wrap: nowrap;
                overflow-x: auto;
                overflow-y: hidden;
                white-space: nowrap;
                padding: 12px 12px 0;
                -webkit-overflow-scrolling: touch;
            }
            .rfq-tabs-card .nav-tabs > li {
                float: none;
                display: inline-flex;
                flex: 0 0 84%;
                max-width: 84%;
                margin-right: 8px;
            }
            .rfq-tabs-card .nav-tabs > li > a {
                width: 100%;
                min-height: 68px;
                white-space: normal;
                line-height: 1.35;
                padding: 10px 12px;
            }
            .rfq-tabs-card .tab-content {
                padding: 0 10px 12px;
            }
        }
        @media (max-width: 991px) {
            .rfq-meta-grid { grid-template-columns: 1fr; }
            .rfq-vendor-summary-grid { grid-template-columns: 1fr; }
            .rfq-url-row { flex-direction: column; align-items: stretch; }
            .rfq-url-row-actions { justify-content: flex-end; }
        }
    </style>

    <form method="post" enctype="multipart/form-data" action="<?php echo admin_url('procurement_request/workflow/save_rfq/' . (int) $pr->id); ?>" id="rfq-workspace-form">
        <?php echo form_hidden($this->security->get_csrf_token_name(), $this->security->get_csrf_hash()); ?>
        <input type="hidden" name="rfq_tab" id="rfq-tab-input" value="draft">
        <input type="hidden" name="rfq_action" id="rfq-action-input" value="save_draft">
        <input type="hidden" name="confirm_low_abc_twg" id="confirm-low-abc-twg-input" value="0">
        <input type="hidden" name="quotation_id" id="rfq-quotation-id-input" value="">
        <input type="hidden" name="rfq_requirement_vendor_id" id="rfq-requirement-vendor-id-input" value="">
        <input type="hidden" name="rfq_requirement_vendor_document_id" id="rfq-requirement-vendor-document-id-input" value="">
        <input type="hidden" name="rfq_requirement_id" id="rfq-requirement-id-input" value="">
        <input type="hidden" name="rfq_requirement_bulk_vendor_id" id="rfq-requirement-bulk-vendor-id-input" value="">
        <input type="hidden" name="rfq_requirement_bulk_json" id="rfq-requirement-bulk-json-input" value="">
        <?php if ($show_rfq_read_only_notice): ?>
            <div class="alert alert-info" style="margin-bottom:14px;">
                You can review this RFQ because it belongs to your Procurement workflow history. Quotation updates, canvass completion, buyer recommendation, and TWG review requests remain available to eligible Procurement handlers, while later RFQ actions stay restricted to the currently assigned workflow user.
            </div>
        <?php endif; ?>

        <?php
        $rfq_tab_number = 1;
        $rfq_tab_draft_number = $rfq_tab_number++;
        $rfq_tab_philgeps_number = $rfq_requires_philgeps ? $rfq_tab_number++ : null;
        $rfq_tab_served_number = $rfq_tab_number++;
        $rfq_tab_quotations_number = $rfq_tab_number++;
        $rfq_tab_review_number = $rfq_tab_number++;
        $rfq_tab_buyer_review_number = !$has_twg_assignments ? $rfq_tab_number++ : null;
        $rfq_tab_signature_number = $rfq_tab_number++;
        ?>

        <div class="rfq-tab-shell rfq-tabs-card">
            <ul class="nav nav-tabs" role="tablist">
                <?php if ($draft_tab_visible): ?>
                <li role="presentation" class="<?php echo $active_rfq_tab_key === 'draft' ? 'active ' : ''; ?><?php echo rfq_tab_class(true, $draft_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'draft')); ?>"><a href="#tab-rfq-draft" data-toggle="tab" data-accessible="1"><?php echo $rfq_tab_draft_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_draft); ?> <?php echo $draft_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
                <?php if ($rfq_requires_philgeps && $philgeps_tab_visible): ?>
                    <li role="presentation" class="<?php echo $active_rfq_tab_key === 'philgeps' ? 'active ' : ''; ?><?php echo rfq_tab_class($philgeps_accessible, $philgeps_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'philgeps')); ?>"><a href="#tab-rfq-philgeps" data-toggle="tab" data-accessible="<?php echo $philgeps_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_philgeps_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_philgeps); ?> <?php echo $philgeps_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
                <?php if (rfq_tab_visibility_mode($rfq_tab_permissions, 'served') !== 'hidden'): ?>
                <li role="presentation" class="<?php echo $active_rfq_tab_key === 'served' ? 'active ' : ''; ?><?php echo rfq_tab_class($served_accessible, $served_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'served')); ?>"><a href="#tab-rfq-served" data-toggle="tab" data-accessible="<?php echo $served_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_served_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_served); ?> (<span id="rfq-served-tab-count"><?php echo (int) $served_count; ?></span>) <?php echo $served_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
                <?php if (rfq_tab_visibility_mode($rfq_tab_permissions, 'quotations') !== 'hidden'): ?>
                <li role="presentation" class="<?php echo $active_rfq_tab_key === 'quotations' ? 'active ' : ''; ?><?php echo rfq_tab_class($quotation_accessible, $quotations_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'quotations')); ?>"><a href="#tab-rfq-quotations" data-toggle="tab" data-accessible="<?php echo $quotation_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_quotations_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_quotations); ?> (<span id="rfq-quotation-tab-count"><?php echo (int) $initial_quotation_count; ?></span>) <?php echo $quotations_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
                <?php if (rfq_tab_visibility_mode($rfq_tab_permissions, 'review') !== 'hidden'): ?>
                <li role="presentation" class="<?php echo $active_rfq_tab_key === 'review' ? 'active ' : ''; ?><?php echo rfq_tab_class($review_accessible, $review_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'review')); ?>"><a href="#tab-rfq-review" data-toggle="tab" data-accessible="<?php echo $review_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_review_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_review); ?> <?php echo $review_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
                <?php if (!$has_twg_assignments): ?>
                    <?php if (rfq_tab_visibility_mode($rfq_tab_permissions, 'buyer_review') !== 'hidden'): ?>
                    <li role="presentation" class="<?php echo $active_rfq_tab_key === 'buyer_review' ? 'active ' : ''; ?><?php echo rfq_tab_class($buyer_review_accessible, $buyer_review_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'buyer_review')); ?>"><a href="#tab-rfq-buyer-review" data-toggle="tab" data-accessible="<?php echo $buyer_review_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_buyer_review_number; ?>. <?php echo htmlspecialchars($rfq_processor_recommendation_label); ?> <?php echo $buyer_review_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (rfq_tab_visibility_mode($rfq_tab_permissions, 'signature') !== 'hidden'): ?>
                <li role="presentation" class="<?php echo $active_rfq_tab_key === 'signature' ? 'active ' : ''; ?><?php echo rfq_tab_class($signature_accessible, $signature_completed, rfq_tab_visibility_mode($rfq_tab_permissions, 'signature')); ?>"><a href="#tab-rfq-signature" data-toggle="tab" data-accessible="<?php echo $signature_accessible ? '1' : '0'; ?>"><?php echo $rfq_tab_signature_number; ?>. <?php echo htmlspecialchars($rfq_tab_label_signature); ?> <?php echo $signature_completed ? '<span class="label label-success">Completed</span>' : ''; ?></a></li>
                <?php endif; ?>
            </ul>

            <div class="tab-content">
                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'draft' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-draft">
        <div class="rfq-guidance-card">
                        <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: RFQ Preparation</h5>
            <ol>
                <li>Review the RFQ header details taken from the Purchase Request, including the generated RFQ number, RFQ date, mode of procurement, and required quotation count.</li>
                <li>Use <strong>TWG Assistance Selection</strong> to identify the TWG users who may later evaluate vendor quotations. If no TWG user appears, notify the administrator so a TWG role assignment can be configured first.</li>
                <li>Confirm that the draft details are complete before saving. This step establishes the working RFQ draft and unlocks the next RFQ Served phase.</li>
                <li>Click <strong>Save Draft</strong> when ready. Once saved, this tab is treated as completed until you intentionally unlock it using <strong>Edit Draft Header</strong>.</li>
            </ol>
        </div>
        <div class="row">
            <div class="col-md-8">
                <div class="pm-panel rfq-workspace-section">
                    <div class="pm-panel-header"><span><i class="fa fa-users"></i> <?php echo htmlspecialchars($rfq_section_twg_assistance_selection); ?></span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <?php if (empty($twg_staff_options)): ?>
                            <div class="alert alert-warning" style="margin-bottom:0;">No TWG Assistance user role is configured yet. Please notify the administrator to define the role before requesting TWG review.</div>
                        <?php else: ?>
                            <div class="form-group" style="margin-bottom:0;">
                                <label>Select TWG Staff to Notify</label>
                                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:10px; margin-top:10px;">
                                    <?php foreach (($twg_staff_options ?? []) as $twg_staff): ?>
                                        <?php $twg_staff_id = (int) $twg_staff['staffid']; ?>
                                        <label style="display:flex; align-items:flex-start; gap:10px; padding:12px; border:1px solid #d7e5cf; border-radius:8px; background:#f8fcf6; margin:0; cursor:<?php echo $header_locked ? 'default' : 'pointer'; ?>;">
                                            <input type="checkbox" name="twg_staff_ids[]" value="<?php echo $twg_staff_id; ?>" <?php echo in_array($twg_staff_id, $twg_selected_ids, true) ? 'checked' : ''; ?> <?php echo $header_locked ? 'disabled' : ''; ?> style="margin-top:2px;">
                                            <span>
                                                <strong style="display:block;"><?php echo htmlspecialchars($twg_staff['full_name']); ?></strong>
                                                <?php if (!empty($twg_staff['email'])): ?>
                                                    <span class="text-muted" style="display:block;"><?php echo htmlspecialchars($twg_staff['email']); ?></span>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <?php if ($header_locked): ?>
                                    <?php foreach ($twg_selected_ids as $selected_id): ?>
                                        <input type="hidden" name="twg_staff_ids[]" value="<?php echo (int) $selected_id; ?>">
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pm-panel rfq-workspace-section">
                    <div class="pm-panel-header"><span><i class="fa fa-list-ul"></i> <?php echo htmlspecialchars($rfq_section_purchase_request_items); ?></span><span class="text-muted">Shown above the RFQ header for quick reference</span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <?php if (empty($items)): ?>
                            <div class="alert alert-warning" style="margin-bottom:0;">No Purchase Request items were found for this RFQ workspace.</div>
                        <?php else: ?>
                            <?php $pr_items_total_cost = 0; ?>
                            <div class="table-responsive">
                                <table class="table table-bordered table-striped" style="margin-bottom:0;">
                                    <thead>
                                        <tr>
                                            <th style="width:60px;">#</th>
                                            <th>Item / Specification</th>
                                            <th style="width:110px;">Unit</th>
                                            <th style="width:110px;">Qty</th>
                                            <th style="width:150px;">Unit Cost</th>
                                            <th style="width:170px;">Total Cost</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($items as $index => $item): ?>
                                            <?php
                                            $qty = (float) ($item->quantity ?? 0);
                                            $unit_cost = isset($item->unit_price) ? (float) $item->unit_price : ((isset($item->unit_cost) ? (float) $item->unit_cost : 0));
                                            $total_cost = isset($item->total_price) ? (float) $item->total_price : ((isset($item->total_cost) ? (float) $item->total_cost : ($qty * $unit_cost)));
                                            $pr_items_total_cost += $total_cost;
                                            $item_title = trim((string) ($item->item_name ?? $item->description ?? $item->general_description ?? ''));
                                            $item_spec = trim((string) ($item->specification ?? $item->purpose ?? ''));
                                            $qty_display = fmod($qty, 1.0) === 0.0
                                                ? number_format($qty, 0)
                                                : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
                                            ?>
                                            <tr>
                                                <td><?php echo (int) ($index + 1); ?></td>
                                                <td>
                                                    <strong><?php echo htmlspecialchars($item_title !== '' ? $item_title : 'PR Item'); ?></strong>
                                                    <?php if ($item_spec !== ''): ?>
                                                        <div class="text-muted" style="margin-top:4px;"><?php echo htmlspecialchars($item_spec); ?></div>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?php echo htmlspecialchars((string) ($item->unit ?? $item->unit_name ?? $item->uom ?? '—')); ?></td>
                                                <td><?php echo htmlspecialchars($qty_display); ?></td>
                                                <td><?php echo pr_format_money($unit_cost); ?></td>
                                                <td><?php echo pr_format_money($total_cost); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="5" class="text-right">Total PR Amount</th>
                                            <th><?php echo pr_format_money($pr_items_total_cost); ?></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="pm-panel rfq-workspace-section">
                    <div class="pm-panel-header"><span><i class="fa fa-id-card-o"></i> <?php echo htmlspecialchars($rfq_section_rfq_header); ?></span><span class="text-muted"><?php echo $header_locked ? 'Locked after draft save' : 'Editable draft'; ?></span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <div class="rfq-meta-grid">
                            <div class="form-group">
                                <label>RFQ Number</label>
                                <input type="text" name="rfq_number" class="form-control rfq-readonly" readonly value="<?php echo htmlspecialchars($rfq_number_preview ?? ($rfq->rfq_number ?? '')); ?>">
                            </div>
                            <div class="form-group">
                                <label>RFQ Date</label>
                                <input type="date" name="rfq_date" class="form-control" value="<?php echo htmlspecialchars($rfq->rfq_date ?? date('Y-m-d')); ?>" <?php echo $header_locked ? 'disabled' : ''; ?>>
                                <?php if ($header_locked): ?><input type="hidden" name="rfq_date" value="<?php echo htmlspecialchars($rfq->rfq_date ?? date('Y-m-d')); ?>"><?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label>Mode of Procurement</label>
                                <input type="text" class="form-control rfq-readonly" readonly value="<?php echo htmlspecialchars($mode_name); ?>">
                            </div>
                            <div class="form-group">
                                <label>RFQ Served</label>
                                <input type="text" class="form-control rfq-readonly" readonly value="<?php echo (int) $served_count; ?>">
                            </div>
                            <div class="form-group">
                                <label>Quoted RFQ Required</label>
                                <input type="number" min="0" name="quoted_required" class="form-control rfq-readonly" readonly value="<?php echo htmlspecialchars($quoted_required_value); ?>">
                                <span class="help-block">Suggested from the current process flow and mode of procurement.</span>
                            </div>
                        </div>
                        <?php $selected_preset_id = (int) ($rfq->signatory_preset_id ?? 0); ?>
                        <input type="hidden" name="signatory_preset_id" value="<?php echo $selected_preset_id; ?>">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Remarks</label>
                            <textarea name="remarks" class="form-control" rows="3" <?php echo $header_locked ? 'disabled' : ''; ?>><?php echo htmlspecialchars($rfq->remarks ?? ''); ?></textarea>
                            <?php if ($header_locked): ?><input type="hidden" name="remarks" value="<?php echo htmlspecialchars($rfq->remarks ?? ''); ?>"><?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php if ($draft_tab_is_actionable): ?>
                    <div style="margin-bottom:18px;">
                        <?php if ($header_locked): ?>
                            <button type="submit" class="btn btn-default btn-rfq-action" data-tab="draft" data-action="enable_header_edit"><i class="fa fa-pencil"></i> <?php echo htmlspecialchars($rfq_button_edit_draft_header); ?></button>
                        <?php else: ?>
                            <button type="submit" class="btn btn-success btn-rfq-action" data-tab="draft" data-action="save_draft"><i class="fa fa-save"></i> <?php echo htmlspecialchars($rfq_button_save_draft); ?></button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="col-md-4">
                <div class="pm-panel rfq-workspace-section">
                    <div class="pm-panel-header"><span><i class="fa fa-bar-chart"></i> <?php echo htmlspecialchars($rfq_section_draft_summary); ?></span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <div class="rfq-summary-chip"><strong>Status:</strong> <?php echo htmlspecialchars(ucwords(str_replace('_', ' ', (string) ($rfq->status ?? 'draft')))); ?></div>
                        <div class="rfq-summary-chip"><strong>Mode:</strong> <?php echo htmlspecialchars($mode_name); ?></div>
                        <div class="rfq-summary-chip"><strong>Quoted Required:</strong> <?php echo (int) $quoted_required_value; ?></div>
                        <div class="rfq-summary-chip"><strong>TWG Selected:</strong> <?php echo count($twg_selected_ids); ?></div>
                        <div class="rfq-help-card" style="margin-top:12px;">Saving this draft locks the RFQ header until the assigned RFQ processor explicitly clicks <strong>Edit Draft Header</strong>.</div>
                    </div>
                </div>
            </div>
        </div>
                </div>

                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'served' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-served">
                    <div class="rfq-guidance-card">
                        <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: Process RFQ to Vendors</h5>
                        <ol>
                            <li>Register every vendor or supplier that received the RFQ. Start by selecting a vendor from the searchable registry dropdown whenever possible.</li>
                            <li>Verify the company details, date served, and service channel so the served tracking record reflects how and when the RFQ was sent.</li>
                            <li>Update the vendor response tracking as quotations are received. Vendors marked <strong>No Response</strong> will no longer be available in the quotation encoding tab.</li>
                            <li>Use the PhilGEPS Posting subsection below when this PR is above the PhilGEPS threshold. Later RFQ tabs stay blocked until PhilGEPS posting is manually marked complete.</li>
                            <li><?php echo $rfq_served_guidance_actions; ?></li>
                            <li>Use <strong>Print Request for Quotation</strong> here when you need the printable RFQ document to send out to vendors.</li>
                        </ol>
                    </div>
                    <?php if ($rfq_requires_philgeps): ?>
                    <div class="pm-panel rfq-workspace-section">
                        <div class="pm-panel-header"><span><i class="fa fa-globe"></i> <?php echo htmlspecialchars($rfq_section_philgeps_posting_milestone); ?></span></div>
                        <div class="pm-panel-body" style="padding:15px;">
                            <div class="rfq-help-card" style="margin-bottom:12px;">
                                Mark this only when the PhilGEPS posting itself has already been done. The later PhilGEPS tab is still used to upload the final supporting record and attachments for award tagging.
                            </div>
                            <div style="display:flex; justify-content:space-between; gap:12px; align-items:center; flex-wrap:wrap;">
                                <div>
                                    <strong>Status:</strong>
                                    <?php if ($philgeps_manual_complete): ?>
                                        <span class="label label-success">Posting Completed</span>
                                    <?php elseif ($philgeps_manual_reopened): ?>
                                        <span class="label label-warning">Reopened / Altered</span>
                                    <?php else: ?>
                                        <span class="label label-default">Pending</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($can_manage_served_philgeps_milestone): ?>
                                <div>
                                    <?php if ($can_toggle_philgeps_manual_on): ?>
                                        <button type="submit" class="btn btn-success btn-rfq-action" data-tab="served" data-action="toggle_philgeps_manual_on" <?php echo $philgeps_manual_complete ? 'disabled' : ''; ?>><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_mark_philgeps_posting_done); ?></button>
                                    <?php endif; ?>
                                    <?php if ($can_toggle_philgeps_manual_off): ?>
                                        <button type="submit" class="btn btn-warning btn-rfq-action" data-tab="served" data-action="toggle_philgeps_manual_off" <?php echo !$philgeps_manual_complete && !$philgeps_manual_reopened ? 'disabled' : ''; ?>><i class="fa fa-undo"></i> <?php echo htmlspecialchars($rfq_button_reopen_philgeps_posting); ?></button>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                    <div class="pm-panel rfq-workspace-section">
                        <div class="pm-panel-header">
                            <span><i class="fa fa-paper-plane-o"></i> <?php echo htmlspecialchars($rfq_section_vendor_proposal_index); ?></span>
                            <button type="button" class="btn btn-info btn-xs" id="btn-open-rfq-print-modal"><i class="fa fa-print"></i> <?php echo htmlspecialchars($rfq_button_print_request_for_quotation); ?></button>
                        </div>
                        <div class="pm-panel-body" style="padding:15px;">
                            <div class="rfq-help-card" style="margin-bottom:12px;">Register each vendor/company served with the RFQ. Vendors tagged as <strong>No Response</strong> will not appear in the quotations tab.</div>
                            <?php if ($rfq_mode_requirement_count > 0): ?>
                                    <div class="rfq-requirement-top-panel">
                                        <div class="pm-panel-body">
                                            <div style="display:flex; justify-content:space-between; gap:14px; align-items:flex-start; flex-wrap:wrap;">
                                            <div>
                                                <strong><?php echo htmlspecialchars($mode_name); ?></strong> requires the following documentary requirements for RFQ response.
                                                BAC and Buyer should make sure participating vendors submit and map these documents before the RFQ proceeds further.
                                                <div class="rfq-requirement-guide-note">Open the vendor-specific documentary requirements modal from each saved vendor below so the mapping clearly shows which vendor you are currently reviewing.</div>
                                            </div>
                                            <div>
                                                <a href="<?php echo $vendor_registry_url; ?>" class="btn btn-info btn-sm"><i class="fa fa-building-o"></i> <?php echo htmlspecialchars($rfq_button_open_vendor_registry); ?></a>
                                                <a href="<?php echo $vendor_create_base_url . '?' . http_build_query(['return_url' => rawurlencode($rfq_served_return_url), 'pr_id' => (int) $pr->id, 'mode_of_procurement_id' => $rfq_procurement_mode_id, 'next_action' => 'documents']); ?>" class="btn btn-primary btn-sm"><i class="fa fa-plus"></i> <?php echo htmlspecialchars($rfq_button_register_new_vendor); ?></a>
                                            </div>
                                            </div>
                                            <?php if ($rfq_requirement_filter_mode === 'all_active_fallback'): ?>
                                                <div class="alert alert-warning" style="margin:12px 0 0;">
                                                    No documentary requirement is currently tagged as <strong>Required for RFQ response</strong> in Procurement Settings for this mode yet. Showing all active procurement-mode documentary requirements for Buyer and BAC reference and mapping.
                                                </div>
                                            <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div id="rfq-recipient-list">
                                <?php if (empty($recipient_rows)): ?>
                                    <div class="text-muted" id="rfq-recipient-empty-state">No vendors served have been added yet.</div>
                                <?php endif; ?>
                                <?php foreach ($recipient_rows as $recipient_index => $recipient_row): ?>
                                    <?php $recipient_saved = !empty($recipient_row['is_saved']); ?>
                                    <?php $recipient_vendor_documents = $vendor_document_catalog_map[(int) ($recipient_row['vendor_id'] ?? 0)] ?? []; ?>
                                    <?php $recipient_requirement_document_map = $vendor_requirement_document_map[(int) ($recipient_row['vendor_id'] ?? 0)] ?? []; ?>
                                    <div class="rfq-recipient-card collapsed-card" data-index="<?php echo (int) $recipient_index; ?>" data-saved="<?php echo $recipient_saved ? '1' : '0'; ?>">
                                        <div class="rfq-recipient-card-header">
                                            <div>
                                                <strong><?php echo htmlspecialchars($recipient_row['company_name'] !== '' ? $recipient_row['company_name'] : 'New Vendor Served'); ?></strong>
                                                <div class="text-muted"><?php echo htmlspecialchars(($recipient_row['email'] ?: 'No email') . ($recipient_row['served_at'] ? ' | Served ' . date('M d, Y h:i A', strtotime($recipient_row['served_at'])) : '')); ?></div>
                                            </div>
                                            <div>
                                                <button type="button" class="btn btn-default btn-xs btn-toggle-recipient-card"><i class="fa fa-chevron-down"></i> Expand</button>
                                                <button type="button" class="btn btn-danger btn-xs btn-remove-recipient-card"><i class="fa fa-trash"></i> <?php echo htmlspecialchars($rfq_button_remove); ?></button>
                                            </div>
                                        </div>
                                        <div class="rfq-recipient-card-body">
                                        <div class="rfq-meta-grid">
                                            <div class="form-group">
                                                <label>Vendor Registry Match</label>
                                                <select name="recipient_vendor_id[<?php echo (int) $recipient_index; ?>]" class="form-control selectpicker recipient-vendor-select" data-live-search="true" data-width="100%">
                                                    <option value="">Select vendor</option>
                                                    <?php foreach ($vendor_directory as $vendor): ?>
                                                        <option value="<?php echo (int) $vendor['id']; ?>" <?php echo (int) $recipient_row['vendor_id'] === (int) $vendor['id'] ? 'selected' : ''; ?>><?php echo htmlspecialchars($vendor['company_name']); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                                <?php
                                                $recipient_create_vendor_url = $vendor_create_base_url . '?' . http_build_query(array_filter([
                                                    'return_url' => rawurlencode($rfq_served_return_url),
                                                    'pr_id' => (int) $pr->id,
                                                    'mode_of_procurement_id' => $rfq_procurement_mode_id ?: null,
                                                    'prefill_company_name' => trim((string) ($recipient_row['company_name'] ?? '')) ?: null,
                                                    'next_action' => 'documents',
                                                ], function ($value) {
                                                    return $value !== '' && $value !== null;
                                                }));
                                                $recipient_documents_url = (int) ($recipient_row['vendor_id'] ?? 0) > 0
                                                    ? ($vendor_documents_base_url . (int) $recipient_row['vendor_id'] . '?' . http_build_query(array_filter([
                                                        'return_url' => rawurlencode($rfq_served_return_url),
                                                        'pr_id' => (int) $pr->id,
                                                        'mode_of_procurement_id' => $rfq_procurement_mode_id ?: null,
                                                    ], function ($value) {
                                                        return $value !== '' && $value !== null;
                                                    })))
                                                    : '#';
                                                ?>
                                                <div class="rfq-registry-helper">
                                                    <div class="text-muted">
                                                        <?php if ($rfq_mode_requirement_count > 0): ?>
                                                            This procurement mode requires vendor documents for RFQ response. Register the vendor first if it is missing from the registry, then upload the required documents.
                                                        <?php else: ?>
                                                            If this supplier is not yet in the Vendor Registry, register the vendor first so its company and document history can be tracked properly.
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="rfq-registry-helper-actions">
                                                        <a href="<?php echo $recipient_create_vendor_url; ?>" class="btn btn-info btn-xs btn-register-recipient-vendor"><i class="fa fa-plus"></i> <?php echo htmlspecialchars($rfq_button_register_new_vendor); ?></a>
                                                        <a href="<?php echo $recipient_documents_url; ?>" class="btn btn-primary btn-xs btn-manage-recipient-vendor-documents <?php echo (int) ($recipient_row['vendor_id'] ?? 0) > 0 ? '' : 'disabled'; ?>" <?php echo (int) ($recipient_row['vendor_id'] ?? 0) > 0 ? '' : 'aria-disabled="true"'; ?>><i class="fa fa-file-text-o"></i> <?php echo htmlspecialchars($rfq_button_manage_vendor_documents); ?></a>
                                                    </div>
                                                </div>
                                                <?php if ((int) ($recipient_row['vendor_id'] ?? 0) > 0): ?>
                                                    <div class="rfq-registry-match-banner">
                                                        <div>
                                                            <span class="label label-success">Registry Match Saved</span>
                                                            <strong style="margin-left:8px;"><?php echo htmlspecialchars($recipient_row['company_name'] ?? 'Vendor'); ?></strong>
                                                            <div class="text-muted" style="margin-top:4px;">This served vendor is already linked to the Vendor Registry. Open the documentary requirements modal to map the uploaded vendor documents for this specific vendor.</div>
                                                        </div>
                                                        <div class="text-right">
                                                            <div><strong><?php echo count($recipient_vendor_documents); ?></strong> uploaded vendor document record(s)</div>
                                                            <?php if (!empty($rfq_vendor_document_requirements)): ?>
                                                                <button
                                                                    type="button"
                                                                    class="btn btn-warning btn-xs"
                                                                    style="margin-top:8px;"
                                                                    data-toggle="modal"
                                                                    data-target="#rfqRequirementMappingModal"
                                                                    data-vendor-id="<?php echo (int) ($recipient_row['vendor_id'] ?? 0); ?>"
                                                                    data-vendor-name="<?php echo htmlspecialchars((string) ($recipient_row['company_name'] ?? 'Vendor'), ENT_QUOTES, 'UTF-8'); ?>"
                                                                >
                                                                    <i class="fa fa-folder-open"></i> Open Documentary Requirements
                                                                </button>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="form-group">
                                                <label>Company Name</label>
                                                <input type="text" name="recipient_company_name[<?php echo (int) $recipient_index; ?>]" class="form-control recipient-company-name" value="<?php echo htmlspecialchars($recipient_row['company_name']); ?>" required <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Address</label>
                                                <textarea name="recipient_address[<?php echo (int) $recipient_index; ?>]" class="form-control" rows="2" required <?php echo $recipient_saved ? 'readonly' : ''; ?>><?php echo htmlspecialchars($recipient_row['address']); ?></textarea>
                                            </div>
                                            <div class="form-group">
                                                <label>Tax ID No.</label>
                                                <input type="text" name="recipient_tin[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo htmlspecialchars($recipient_row['tin']); ?>" inputmode="numeric" pattern="[0-9-]*" required <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Contact Number</label>
                                                <input type="text" name="recipient_contact_number[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo htmlspecialchars($recipient_row['contact_number']); ?>" required <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Email Address</label>
                                                <input type="email" name="recipient_email[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo htmlspecialchars($recipient_row['email']); ?>" required <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Date Served</label>
                                                <input type="datetime-local" name="recipient_served_at[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo !empty($recipient_row['served_at']) ? date('Y-m-d\TH:i', strtotime($recipient_row['served_at'])) : $current_datetime_local; ?>" required <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Service Channel</label>
                                                <input type="text" name="recipient_service_channel[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo htmlspecialchars($recipient_row['service_channel']); ?>" <?php echo $recipient_saved ? 'readonly' : ''; ?>>
                                            </div>
                                            <div class="form-group">
                                                <label>Vendor Response</label>
                                                <select name="recipient_response_status[<?php echo (int) $recipient_index; ?>]" class="form-control">
                                                    <?php foreach (['pending' => 'Waiting Response', 'responded' => 'Responded', 'no_response' => 'No Response'] as $value => $label): ?>
                                                        <option value="<?php echo $value; ?>" <?php echo $recipient_row['response_status'] === $value ? 'selected' : ''; ?>><?php echo $label; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="form-group">
                                                <label>Responded At</label>
                                                <input type="datetime-local" name="recipient_responded_at[<?php echo (int) $recipient_index; ?>]" class="form-control" value="<?php echo !empty($recipient_row['responded_at']) ? date('Y-m-d\TH:i', strtotime($recipient_row['responded_at'])) : $current_datetime_local; ?>">
                                            </div>
                                        </div>
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label>Response Notes</label>
                                            <textarea name="recipient_response_notes[<?php echo (int) $recipient_index; ?>]" class="form-control" rows="2"><?php echo htmlspecialchars($recipient_row['response_notes']); ?></textarea>
                                        </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <button type="button" class="btn btn-default" id="btn-add-rfq-recipient"><i class="fa fa-plus"></i> <?php echo htmlspecialchars($rfq_button_add_vendor_served); ?></button>
                        </div>
                    </div>

                    <?php if ($served_tab_is_actionable): ?>
                        <div style="margin-bottom:18px;">
                            <?php if ($can_save_rfq_served_updates): ?>
                                <button type="submit" class="btn btn-primary btn-rfq-action" data-tab="served" data-action="save_served_tab"><i class="fa fa-save"></i> <?php echo htmlspecialchars($rfq_save_vendors_label); ?></button>
                            <?php endif; ?>
                            <?php if ($can_mark_rfq_served): ?>
                                <button type="submit" class="btn btn-success btn-rfq-action" data-tab="served" data-action="complete_served_tab"><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_submit_to_buyers_clerk_label); ?></button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'quotations' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-quotations">
        <div class="rfq-guidance-card">
            <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: Vendors Quotations Encoding</h5>
            <ol>
                <li>Encode quotation records only for vendors that already responded from the Process RFQ to Vendors tab.</li>
                <li>Use <strong>Add Vendor Quotation</strong> to assign a responded vendor, then complete the quotation number, quoted date, delivery commitment, files or links, and item prices.</li>
                <li>Use <strong>Save Quotations</strong> to keep working updates without locking the tab. The quotations stay editable until <strong>Request for TWG Review</strong> is submitted.</li>
                <li>Once <strong>Request for TWG Review</strong> is confirmed, the quotation records are locked so the BAC/Procurement Buyer cannot change the submitted canvass while review is ongoing.</li>
                <li>If a served vendor was added but has not yet submitted a quote, leave that vendor only in Process RFQ to Vendors and do not create a quotation card yet.</li>
            </ol>
        </div>
        <div class="row">
            <div class="col-md-12">
                <?php if (($is_buyers_clerk_role || !empty($can_manage_rfq_canvass) || !empty($can_manage_rfq_quotation_canvass_as_buyers_clerk)) && !in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['accepted', 'completed'], true)): ?>
                <div class="pm-panel rfq-workspace-section">
                    <div class="pm-panel-header"><span><i class="fa fa-toggle-on"></i> <?php echo htmlspecialchars($rfq_section_canvass_milestone); ?></span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <div class="rfq-help-card" style="margin-bottom:12px;">
                            Use this manual toggle when the <?php echo htmlspecialchars($rfq_processor_label); ?> canvass is already complete. Turning it off again will reopen the canvass step and notify the requestor through the Procurement Approval Progress warning state.
                        </div>
                        <div style="display:flex; justify-content:space-between; gap:12px; align-items:center; flex-wrap:wrap;">
                            <div>
                                <strong>Status:</strong>
                                <?php if ($canvass_manual_complete): ?>
                                    <span class="label label-success">Completed</span>
                                <?php elseif ($canvass_manual_reopened): ?>
                                    <span class="label label-warning">Reopened / Altered</span>
                                <?php else: ?>
                                    <span class="label label-default">Pending</span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($can_manage_rfq_canvass) || !empty($can_manage_rfq_quotation_canvass_as_buyers_clerk)): ?>
                            <div>
                                <button type="submit" class="btn btn-success btn-rfq-action" data-tab="quotations" data-action="toggle_canvass_manual_on" <?php echo $canvass_manual_complete ? 'disabled' : ''; ?>><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_mark_canvass_complete); ?></button>
                                <button type="submit" class="btn btn-warning btn-rfq-action" data-tab="quotations" data-action="toggle_canvass_manual_off" <?php echo !$canvass_manual_complete && !$canvass_manual_reopened ? 'disabled' : ''; ?>><i class="fa fa-undo"></i> <?php echo htmlspecialchars($rfq_button_reopen_canvass); ?></button>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <div class="pm-panel rfq-workspace-section" id="vendor-quotations">
                    <div class="pm-panel-header"><span><i class="fa fa-files-o"></i> <?php echo htmlspecialchars($rfq_section_register_vendor_quotations); ?></span></div>
                    <div class="pm-panel-body" style="padding:15px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:12px; margin-bottom:12px; flex-wrap:wrap;">
                            <div class="text-muted">Encode quotation details only for vendors tagged as responded, attach supplier quotation files or URLs, and capture the bidder offered specification for each PR item.</div>
                            <button type="button" class="btn btn-default" id="btn-add-quotation-card" <?php echo $quotation_inputs_locked ? 'disabled title="Supplier quotations are locked until TWG returns the RFQ for changes."' : ''; ?>><i class="fa fa-plus"></i> Add Vendor Quotation</button>
                        </div>

                        <div id="rfq-quotation-cards">
                            <?php foreach ($quotations as $quote_index => $quotation): ?>
                                <?php
                                $quotation_items = $quotation_items_map[(int) ($quotation->id ?? 0)] ?? [];
                                $quotation_item_map = [];
                                foreach ($quotation_items as $quotation_item) {
                                    $quotation_item_map[(int) ($quotation_item->pr_item_id ?? 0)] = $quotation_item;
                                }
                                $quotation_attachments = $quotation_attachments_map[(int) ($quotation->id ?? 0)] ?? [];
                                $quotation_is_saved = (int) ($quotation->id ?? 0) > 0;
                                ?>
                                <div class="rfq-quote-card quotation-card <?php echo $quote_index > 0 ? 'is-collapsed' : ''; ?>" data-index="<?php echo (int) $quote_index; ?>">
                                    <div class="rfq-quote-card-header">
                                        <div class="rfq-quote-card-header-main">
                                            <strong>Vendor Quotation #<?php echo (int) $quote_index + 1; ?></strong>
                                            <div class="text-muted quotation-card-summary-name"><?php echo htmlspecialchars(($quotation->company_name ?? '') ?: 'New vendor quotation'); ?></div>
                                        </div>
                                        <div class="rfq-quote-card-header-meta">
                                            <span class="rfq-quote-badge quotation-rank-badge">Moderate Price</span>
                                            <span class="rfq-quote-summary-total quotation-total-summary"><?php echo pr_format_money($quotation->total_amount ?? 0); ?></span>
                                            <span class="rfq-quote-header-toggle"><i class="fa"></i></span>
                                            <?php if (!$quotation_is_saved && !$quotation_inputs_locked): ?>
                                                <button type="button" class="btn btn-danger btn-sm btn-remove-quotation-card"><i class="fa fa-trash"></i> <?php echo htmlspecialchars($rfq_button_remove); ?></button>
                                            <?php else: ?>
                                                <span class="text-muted" style="font-size:12px;">Delete this vendor from <strong>RFQ Served Status</strong> to remove its quotation records.</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="rfq-quote-card-body">
                                        <input type="hidden" name="quotation_id[<?php echo (int) $quote_index; ?>]" value="<?php echo (int) ($quotation->id ?? 0); ?>">
                                        <input type="hidden" name="quotation_vendor_id[<?php echo (int) $quote_index; ?>]" class="quotation-vendor-id" value="<?php echo (int) ($quotation->vendor_id ?? 0); ?>">
                                        <div class="rfq-vendor-assigned-note">
                                            <strong>Assigned Vendor</strong>
                                            <div class="quotation-assigned-vendor-display"><?php echo htmlspecialchars(($quotation->company_name ?? '') ?: 'Waiting for vendor assignment'); ?></div>
                                        </div>

                                        <div class="rfq-vendor-summary">
                                            <div class="rfq-vendor-summary-grid">
                                                <div class="rfq-vendor-summary-item"><strong>Company Name</strong><span class="quotation-vendor-company-display"><?php echo htmlspecialchars($quotation->company_name ?? 'Not selected'); ?></span></div>
                                                <div class="rfq-vendor-summary-item"><strong>Tax ID No.</strong><span class="quotation-vendor-tin-display"><?php echo htmlspecialchars($quotation->tin ?? 'Not available'); ?></span></div>
                                                <div class="rfq-vendor-summary-item"><strong>Contact Number</strong><span class="quotation-vendor-contact-display"><?php echo htmlspecialchars($quotation->contact_number ?? 'Not available'); ?></span></div>
                                                <div class="rfq-vendor-summary-item"><strong>Email Address</strong><span class="quotation-vendor-email-display"><?php echo htmlspecialchars($quotation->email ?? 'Not available'); ?></span></div>
                                                <div class="rfq-vendor-summary-item" style="grid-column: 1 / -1;"><strong>Address</strong><span class="quotation-vendor-address-display"><?php echo htmlspecialchars($quotation->address ?? 'Not available'); ?></span></div>
                                            </div>
                                        </div>
                                        <input type="hidden" name="quotation_company_name[<?php echo (int) $quote_index; ?>]" class="quotation-company-name" value="<?php echo htmlspecialchars($quotation->company_name ?? ''); ?>">
                                        <input type="hidden" name="quotation_address[<?php echo (int) $quote_index; ?>]" class="quotation-address" value="<?php echo htmlspecialchars($quotation->address ?? ''); ?>">
                                        <input type="hidden" name="quotation_tin[<?php echo (int) $quote_index; ?>]" class="quotation-tin" value="<?php echo htmlspecialchars($quotation->tin ?? ''); ?>">
                                        <input type="hidden" name="quotation_contact_number[<?php echo (int) $quote_index; ?>]" class="quotation-contact-number" value="<?php echo htmlspecialchars($quotation->contact_number ?? ''); ?>">
                                        <input type="hidden" name="quotation_email[<?php echo (int) $quote_index; ?>]" class="quotation-email" value="<?php echo htmlspecialchars($quotation->email ?? ''); ?>">
                                        <input type="hidden" name="quotation_status[<?php echo (int) $quote_index; ?>]" value="<?php echo htmlspecialchars($quotation->status ?? 'received'); ?>">

                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>Quotation Number</label>
                                                    <input type="text" name="quotation_number[<?php echo (int) $quote_index; ?>]" class="form-control" value="<?php echo htmlspecialchars(trim((string) ($quotation->quotation_number ?? '')) !== '' ? (string) $quotation->quotation_number : $default_quotation_number); ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>Quoted At</label>
                                                    <input type="datetime-local" name="quotation_quoted_at[<?php echo (int) $quote_index; ?>]" class="form-control" value="<?php echo !empty($quotation->quoted_at) ? date('Y-m-d\TH:i', strtotime($quotation->quoted_at)) : ''; ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>Committed Delivery Period</label>
                                                    <input type="text" name="quotation_delivery_period[<?php echo (int) $quote_index; ?>]" class="form-control" value="<?php echo htmlspecialchars($quotation->committed_delivery_period ?? ''); ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Quotation Source</label>
                                                    <input type="text" name="quotation_source_channel[<?php echo (int) $quote_index; ?>]" class="form-control" placeholder="e.g. Email, Facebook, Walk-in, Phone" value="<?php echo htmlspecialchars($quotation->source_channel ?? ''); ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="rfq-upload-panel">
                                            <label style="display:block; margin-bottom:8px;">Upload Supplier Quotation Files</label>
                                            <?php if ($quotation_inputs_locked): ?>
                                                <div class="alert alert-warning" style="margin-bottom:10px;">Quotation files and links are locked while this RFQ is under saved/review state.</div>
                                            <?php endif; ?>
                                            <label class="rfq-dropzone quotation-dropzone" data-index="<?php echo (int) $quote_index; ?>">
                                                <input type="file" name="quotation_files[<?php echo (int) $quote_index; ?>][]" class="quotation-file-input" multiple <?php echo $quotation_inputs_locked ? 'disabled' : ''; ?>>
                                                <div><i class="fa fa-cloud-upload"></i></div>
                                                <div><strong>Drag and drop files here</strong> or click to browse</div>
                                                <div class="text-muted" style="margin-top:4px;">PDFs, images, and other supplier quotation files are allowed.</div>
                                            </label>
                                            <div class="rfq-upload-preview-list quotation-file-preview-list"></div>
                                            <?php if (!empty($quotation_attachments)): ?>
                                                <div style="margin-top:10px;">
                                                    <strong>Saved Attachment(s) / Link(s)</strong>
                                                    <div class="rfq-existing-attachment-list">
                                                    <?php foreach ($quotation_attachments as $attachment): ?>
                                                        <div class="rfq-existing-attachment-box" data-attachment-id="<?php echo (int) $attachment->id; ?>">
                                                            <div class="rfq-existing-attachment-type"><?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'URL Link' : 'File Attachment'; ?></div>
                                                            <div><i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-file-o'; ?>"></i></div>
                                                            <div class="rfq-existing-attachment-name"><?php echo htmlspecialchars($attachment->file_name); ?></div>
                                                            <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                            <input type="hidden" name="quotation_remove_attachment_id[<?php echo (int) $quote_index; ?>][]" class="quotation-remove-attachment-input" value="">
                                                            <div class="rfq-existing-attachment-actions">
                                                                <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>">
                                                                    <i class="fa fa-eye"></i> View
                                                                </button>
                                                                <?php if (!$quotation_inputs_locked): ?>
                                                                    <button type="button" class="btn btn-danger btn-xs btn-toggle-remove-attachment" data-attachment-id="<?php echo (int) $attachment->id; ?>">
                                                                        <i class="fa fa-trash"></i> Remove
                                                                    </button>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                </div>
                                            <?php endif; ?>
                                            <div style="margin-top:12px;">
                                                <label style="display:block; margin-bottom:0;">Quotation URL Links</label>
                                                <div class="quotation-source-urls" data-index="<?php echo (int) $quote_index; ?>">
                                                    <div class="rfq-url-row">
                                                        <input type="text" name="quotation_source_url[<?php echo (int) $quote_index; ?>][]" class="form-control" placeholder="Paste quotation URL such as Google Drive link" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>>
                                                        <div class="rfq-url-row-actions">
                                                            <button type="button" class="btn btn-default btn-sm btn-add-source-url" data-index="<?php echo (int) $quote_index; ?>" <?php echo $quotation_inputs_locked ? 'disabled' : ''; ?>><i class="fa fa-plus"></i></button>
                                                            <button type="button" class="btn btn-danger btn-sm btn-remove-source-url" disabled <?php echo $quotation_inputs_locked ? 'data-locked="1"' : ''; ?>><i class="fa fa-times"></i></button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="table-responsive">
                                            <table class="table table-bordered rfq-items-table">
                                                <thead>
                                                    <tr>
                                                        <th class="col-item-no">#</th>
                                                        <th class="col-qty">Qty</th>
                                                        <th class="col-uom">UOM</th>
                                                        <th style="width:18%;">General Name</th>
                                                        <th style="width:21%;">Required Item Specification</th>
                                                        <th style="width:18%;">Bidder Offered Brand / Model / Specification</th>
                                                        <th style="width:10%;">Quoted Unit Price</th>
                                                        <th style="width:10%;">Total Quoted Price</th>
                                                        <th style="width:12%;">Remarks</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <?php foreach ($pr_item_rows as $row_key => $pr_item_row): ?>
                                                        <?php $saved_item = $quotation_item_map[$pr_item_row['id']] ?? null; ?>
                                                        <?php $saved_unit_price = (float) ($saved_item->unit_price ?? 0); ?>
                                                        <?php $saved_total_price = (float) ($saved_item->total_price ?? ($pr_item_row['quantity'] * $saved_unit_price)); ?>
                                                        <tr>
                                                            <td class="cell-item-no">
                                                                <?php echo (int) $pr_item_row['row_number']; ?>
                                                                <input type="hidden" name="quotation_item_pr_item_id[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" value="<?php echo (int) $pr_item_row['id']; ?>">
                                                                <input type="hidden" name="quotation_item_quantity[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" value="<?php echo htmlspecialchars($pr_item_row['quantity']); ?>">
                                                            </td>
                                                            <td class="cell-qty"><?php echo number_format((float) $pr_item_row['quantity'], 2); ?></td>
                                                            <td class="cell-uom"><?php echo htmlspecialchars($pr_item_row['unit']); ?></td>
                                                            <td><?php echo htmlspecialchars($pr_item_row['item_name']); ?></td>
                                                            <td class="rfq-spec-cell">
                                                                <div class="quotation-required-spec"><?php echo nl2br(htmlspecialchars($pr_item_row['description'])); ?></div>
                                                                <div class="rfq-spec-actions">
                                                                    <button type="button" class="btn btn-default btn-xs rfq-copy-spec-btn" <?php echo $quotation_inputs_locked ? 'disabled' : ''; ?>><i class="fa fa-copy"></i> Copy to Offer</button>
                                                                </div>
                                                            </td>
                                                            <td><textarea name="quotation_item_brand_model[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" class="form-control quotation-item-brand-model" rows="2" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>><?php echo htmlspecialchars($saved_item->bidder_brand_model ?? $saved_item->offer_description ?? ''); ?></textarea></td>
                                                            <td><input type="number" step="0.01" min="0" name="quotation_item_unit_price[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" class="form-control quotation-item-unit-price" required value="<?php echo htmlspecialchars(number_format($saved_unit_price, 2, '.', '')); ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>></td>
                                                            <td><input type="number" step="0.01" min="0" name="quotation_item_total_price[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" class="form-control quotation-item-total-price rfq-readonly" readonly value="<?php echo htmlspecialchars(number_format($saved_total_price, 2, '.', '')); ?>"></td>
                                                            <td><input type="text" name="quotation_item_remarks[<?php echo (int) $quote_index; ?>][<?php echo (int) $row_key; ?>]" class="form-control" value="<?php echo htmlspecialchars($saved_item->item_remarks ?? ''); ?>" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>></td>
                                                        </tr>
                                                    <?php endforeach; ?>
                                                </tbody>
                                            </table>
                                        </div>

                                        <div class="row">
                                            <div class="col-md-8">
                                                <div class="form-group" style="margin-bottom:0;">
                                                    <label>Vendor Remarks</label>
                                                    <textarea name="quotation_remarks[<?php echo (int) $quote_index; ?>]" class="form-control" rows="2" <?php echo $quotation_inputs_locked ? 'readonly' : ''; ?>><?php echo htmlspecialchars($quotation->remarks ?? ''); ?></textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-4">
                                                <label>Total Quoted Amount</label>
                                                <div class="rfq-quote-total quotation-total-amount"><?php echo number_format((float) ($quotation->total_amount ?? 0), 2); ?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <?php if (!empty($can_manage_rfq_quotations)): ?>
                    <div style="margin-bottom:18px;">
                        <button type="submit" class="btn btn-primary btn-rfq-action" data-tab="quotations" data-action="save_quotations" <?php echo $quotation_inputs_locked ? 'disabled title="Supplier quotations are locked until TWG returns the RFQ for changes."' : ''; ?>><i class="fa fa-save"></i> <?php echo htmlspecialchars($rfq_button_save_quotations); ?></button>
                        <button type="submit" class="btn btn-warning btn-rfq-action btn-request-twg-review" data-tab="quotations" data-action="request_twg_review" <?php echo (empty($twg_selected_ids) || in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted', 'completed'], true)) ? 'disabled' : ''; ?> title="<?php echo empty($twg_selected_ids) ? 'Select at least one TWG user in RFQ Preparation first.' : 'Request Technical Working Group review'; ?>"><i class="fa fa-users"></i> <?php echo htmlspecialchars($rfq_button_request_twg_review); ?></button>
                        <?php if (empty($twg_selected_ids) && (float) ($pr->abc_amount ?? 0) >= 200000): ?>
                            <div class="text-danger" style="margin-top:8px;">Select at least one TWG user in the Draft Status tab before requesting TWG review.</div>
                        <?php elseif (!empty($twg_selected_ids) && (float) ($pr->abc_amount ?? 0) < 200000): ?>
                            <div class="text-warning" style="margin-top:8px;">TWG is optional when ABC is below 200,000. Continuing will ask for confirmation.</div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
                </div>

                <!-- Chief of Procurement Review tab removed. Final-stage signing remains under Abstract of Quotation Review and Approval. -->

                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'review' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-review">
                    <div class="rfq-guidance-card">
                        <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: Comparison Review Result</h5>
                        <ol>
                            <li>This tab shows the side-by-side comparison layout that will be used for TWG review and recommendation.</li>
                            <li>Check that the PR item details, vendor offers, and computed totals are aligned correctly before handing the record over for review.</li>
                            <li>Use <strong>Print Preview</strong> if you need a view-only working copy for checking, briefing, or coordination.</li>
                            <li>This tab becomes more useful once the TWG review phase is completed, because it reflects the same comparison structure that the reviewers will use.</li>
                        </ol>
                    </div>
                    <div class="pm-panel rfq-workspace-section">
                        <div class="pm-panel-header">
                            <span><i class="fa fa-columns"></i> Comparison Review Result</span>
                            <button type="button" class="btn btn-info btn-xs" id="btn-print-comparison-preview"><i class="fa fa-print"></i> <?php echo htmlspecialchars($rfq_button_print_preview); ?></button>
                        </div>
                        <div class="pm-panel-body" style="padding:15px;">
                            <?php if (empty($saved_quotation_rows)): ?>
                                <div class="alert alert-warning" style="margin-bottom:0;">No vendor quotations are available yet for preview.</div>
                            <?php else: ?>
                                <?php if (!empty($rfq_twg_comments)): ?>
                                    <div class="pm-panel rfq-workspace-section" style="margin-bottom:12px;">
                                        <div class="pm-panel-header"><span><i class="fa fa-comments"></i> <?php echo htmlspecialchars($rfq_section_rfq_twg_coordination_comments); ?></span></div>
                                        <div class="pm-panel-body" style="padding:15px; max-height:240px; overflow:auto;">
                                            <?php foreach ($rfq_twg_comments as $comment_entry): ?>
                                                <div style="border-bottom:1px solid #e8eee4; padding:8px 0;">
                                                    <div style="font-weight:700;"><?php echo htmlspecialchars($comment_entry->actor_name ?? 'User'); ?></div>
                                                    <div class="text-muted" style="font-size:12px;"><?php echo !empty($comment_entry->created_at) ? date('M d, Y h:i A', strtotime($comment_entry->created_at)) : ''; ?></div>
                                                    <div style="margin-top:4px;"><?php echo nl2br(htmlspecialchars(preg_replace('/^\[RFQ\/TWG\]\s*/', '', (string) ($comment_entry->message ?? '')))); ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="pm-panel rfq-workspace-section" style="margin-bottom:12px;">
                                    <div class="pm-panel-header"><span><i class="fa fa-comment"></i> <?php echo htmlspecialchars($rfq_section_review_comment); ?></span></div>
                                    <div class="pm-panel-body" style="padding:15px;">
                                        <div class="text-muted" style="margin-bottom:10px;">Use this if you need to respond to TWG, explain follow-up action, or document why quotations were reopened or finalized.</div>
                                        <div class="form-group" style="margin-bottom:10px;">
                                            <textarea name="review_comment" class="form-control" rows="4" placeholder="Write a coordination comment for TWG and RFQ handlers."></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-default btn-rfq-action" data-tab="review" data-action="add_review_comment">
                                            <i class="fa fa-comment"></i> <?php echo htmlspecialchars($rfq_button_post_review_comment); ?>
                                        </button>
                                    </div>
                                </div>
                                <div class="rfq-help-card" style="margin-bottom:12px;">This is the RFQ processor preview of the vendor comparison layout for the incoming TWG review step.</div>
                                <?php if (!empty($rfq->twg_review_locked)): ?>
                                    <div class="alert alert-success" style="margin-bottom:12px;">TWG review has been finalized and locked by the RFQ processor. TWG access is now closed. If the quotations need to be re-evaluated, you may retract this finalized review and send a fresh Technical Working Group request again.</div>
                                <?php elseif ($can_finalize_twg_review && (string) ($rfq->twg_request_status ?? 'not_requested') === 'completed'): ?>
                                    <div class="alert alert-warning" style="margin-bottom:12px;">TWG review is complete but still editable by the accepted TWG reviewer until you finalize and lock it here.</div>
                                <?php elseif ($can_unlock_twg_quotations && in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted'], true)): ?>
                                    <div class="alert alert-info" style="margin-bottom:12px;">TWG review is in progress. If TWG is unavailable and you need to revise the quotation records, you may reopen the quotation tab for changes.</div>
                                <?php elseif ((string) ($rfq->twg_request_status ?? 'not_requested') === 'returned_for_changes'): ?>
                                    <div class="alert alert-warning" style="margin-bottom:12px;">TWG returned this RFQ for changes. Review the coordination comments, update the quotations, then request TWG review again.</div>
                                <?php endif; ?>
                                <div class="rfq-scroll">
                                    <table class="table table-bordered rfq-compare-table">
                                        <thead>
                                            <tr>
                                                <th colspan="4" class="text-center compare-pr-group-header">PR / Request for Quotation Items</th>
                                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                    <th colspan="3" class="text-center compare-vendor-group-header" style="background: <?php echo $palette['header']; ?>;">
                                                        <?php echo htmlspecialchars($quotation->company_name ?? 'Vendor'); ?>
                                                        <?php if (!empty($quotation->source_channel)): ?>
                                                            <div style="font-size:11px; margin-top:4px; opacity:.92;">Source: <?php echo htmlspecialchars($quotation->source_channel); ?></div>
                                                        <?php endif; ?>
                                                        <?php if (!empty($quotation_recommended_counts[(int) ($quotation->id ?? 0)])): ?>
                                                            <span class="label label-success" style="margin-left:6px;"><?php echo htmlspecialchars($comparison_result_label); ?></span>
                                                        <?php endif; ?>
                                                    </th>
                                                <?php endforeach; ?>
                                                <th class="text-center compare-recommendation-header">Technical Working Group Recommendation</th>
                                            </tr>
                                            <tr>
                                                <th class="compare-pr-subheader">Item No.</th>
                                                <th class="compare-pr-subheader">Qty</th>
                                                <th class="compare-pr-subheader">UOM</th>
                                                <th class="compare-pr-subheader">General Name / Required Item Specification</th>
                                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                    <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Offer Description</th>
                                                    <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Unit Price</th>
                                                    <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Total Cost</th>
                                                <?php endforeach; ?>
                                                <th class="compare-recommendation-header">Marked Item / Basis</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($pr_item_rows as $pr_item_row): ?>
                                                <?php $twg_review_row = $resolved_review_map[(int) $pr_item_row['id']] ?? null; ?>
                                                <?php $twg_item_attachments = $twg_attachment_map[(int) $pr_item_row['id']] ?? []; ?>
                                                <?php
                                                $recommended_vendor_name = '';
                                                $recommended_unit_price = null;
                                                $recommended_total_price = null;
                                                $recommended_offer = '';
                                                if (!empty($twg_review_row) && (int) ($twg_review_row->recommended_quotation_item_id ?? 0) > 0) {
                                                    foreach ($saved_quotation_rows as $recommended_quotation_row) {
                                                        $recommended_quotation_id = (int) ($recommended_quotation_row->id ?? 0);
                                                        if ($recommended_quotation_id <= 0) {
                                                            continue;
                                                        }
                                                        foreach (($quotation_items_map[$recommended_quotation_id] ?? []) as $recommended_item_row) {
                                                            if ((int) ($recommended_item_row->id ?? 0) !== (int) ($twg_review_row->recommended_quotation_item_id ?? 0)) {
                                                                continue;
                                                            }
                                                            $recommended_vendor_name = (string) ($recommended_quotation_row->company_name ?? 'Recommended Vendor');
                                                            $recommended_unit_price = (float) ($recommended_item_row->unit_price ?? 0);
                                                            $recommended_total_price = (float) ($recommended_item_row->total_price ?? 0);
                                                            $recommended_offer = trim((string) ($recommended_item_row->bidder_brand_model ?? $recommended_item_row->offer_description ?? ''));
                                                            break 2;
                                                        }
                                                    }
                                                }
                                                ?>
                                                <tr>
                                                    <td class="compare-pr-cell"><?php echo (int) $pr_item_row['row_number']; ?></td>
                                                    <td class="compare-pr-cell"><?php echo number_format((float) $pr_item_row['quantity'], 2); ?></td>
                                                    <td class="compare-pr-cell"><?php echo htmlspecialchars($pr_item_row['unit']); ?></td>
                                                    <td class="compare-pr-cell"><strong><?php echo htmlspecialchars($pr_item_row['item_name']); ?></strong><div class="text-muted"><?php echo nl2br(htmlspecialchars($pr_item_row['description'])); ?></div></td>
                                                    <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                        <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                        <?php $matched_item = null; foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) { if ((int) ($quotation_item->pr_item_id ?? 0) === (int) $pr_item_row['id']) { $matched_item = $quotation_item; break; } } ?>
                                                        <?php
                                                        $is_recommended_vendor = !empty($twg_review_row)
                                                            && (int) ($twg_review_row->recommended_quotation_item_id ?? 0) > 0
                                                            && (int) ($twg_review_row->quotation_id ?? 0) === (int) ($quotation->id ?? 0)
                                                            && !empty($matched_item)
                                                            && (int) ($matched_item->id ?? 0) === (int) ($twg_review_row->recommended_quotation_item_id ?? 0);
                                                        ?>
                                                        <td class="compare-vendor-cell <?php echo $is_recommended_vendor ? 'compare-recommended-cell' : ''; ?>" style="background: <?php echo $palette['body']; ?>;">
                                                            <?php echo nl2br(htmlspecialchars($matched_item->bidder_brand_model ?? $matched_item->offer_description ?? '')); ?>
                                                            <?php if ($is_recommended_vendor): ?>
                                                                <div class="compare-recommended-badge"><i class="fa fa-check"></i> <?php echo htmlspecialchars($comparison_result_label); ?></div>
                                                                <?php if (!empty($twg_review_row->recommendation_remarks)): ?>
                                                                    <div class="compare-twg-remarks"><strong><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? ($rfq_processor_label . ' Remarks:') : 'TWG Remarks:'); ?></strong><br><?php echo nl2br(htmlspecialchars($twg_review_row->recommendation_remarks)); ?></div>
                                                                <?php endif; ?>
                                                                <?php if (!empty($twg_item_attachments)): ?>
                                                                    <div class="compare-twg-attachments">
                                                                        <?php foreach ($twg_item_attachments as $twg_attachment): ?>
                                                                            <?php $attachment_url = ($twg_attachment->attachment_type ?? 'file') === 'url' ? ($twg_attachment->source_url ?? '') : site_url($twg_attachment->file_path); ?>
                                                                            <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal compare-twg-attachment-link" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($twg_attachment->file_name ?? 'TWG Attachment'); ?>">
                                                                                <i class="fa <?php echo ($twg_attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i> <?php echo htmlspecialchars($twg_attachment->file_name ?? 'TWG Attachment'); ?>
                                                                            </button>
                                                                        <?php endforeach; ?>
                                                                    </div>
                                                                <?php endif; ?>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-right compare-vendor-cell <?php echo $is_recommended_vendor ? 'compare-recommended-cell' : ''; ?>" style="background: <?php echo $palette['body']; ?>;"><?php echo pr_format_money($matched_item->unit_price ?? 0); ?></td>
                                                        <td class="text-right compare-vendor-cell compare-total-cost <?php echo $is_recommended_vendor ? 'compare-recommended-cell' : ''; ?>" style="background: <?php echo $palette['body']; ?>;"><?php echo pr_format_money($matched_item->total_price ?? 0); ?></td>
                                                    <?php endforeach; ?>
                                                    <td class="compare-recommendation-cell">
                                                        <?php if ($recommended_vendor_name !== ''): ?>
                                                            <div class="compare-recommended-badge"><i class="fa fa-check"></i> <?php echo htmlspecialchars($comparison_result_label); ?></div>
                                                            <div class="compare-recommendation-vendor"><?php echo htmlspecialchars($recommended_vendor_name); ?></div>
                                                            <?php if ($recommended_offer !== ''): ?>
                                                                <div class="compare-recommendation-notes"><strong>Offer:</strong> <?php echo nl2br(htmlspecialchars($recommended_offer)); ?></div>
                                                            <?php endif; ?>
                                                            <div class="compare-recommendation-price">Unit: <?php echo pr_format_money($recommended_unit_price ?? 0); ?> | Total: <?php echo pr_format_money($recommended_total_price ?? 0); ?></div>
                                                            <?php if (!empty($twg_review_row->recommendation_remarks)): ?>
                                                                <div class="compare-recommendation-notes"><strong><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? ($rfq_processor_label . ' Remarks:') : 'Technical Working Group Remarks:'); ?></strong><br><?php echo nl2br(htmlspecialchars($twg_review_row->recommendation_remarks)); ?></div>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">No marked recommendation yet.</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                            <tr class="compare-vendor-total-row">
                                                <td colspan="4" class="compare-pr-cell compare-vendor-total-label"><strong>Total Sum Amount</strong></td>
                                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                    <td colspan="3" class="text-right compare-vendor-cell compare-total-cost" style="background: <?php echo $palette['body']; ?>;"><?php echo pr_format_money($quotation_total_amounts[(int) ($quotation->id ?? 0)] ?? 0); ?></td>
                                                <?php endforeach; ?>
                                                <td class="compare-recommendation-cell"></td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                                <?php
                                $twg_evaluation_attachment_rows = [];
                                foreach (($pr_item_rows ?? []) as $pr_item_row) {
                                    $twg_review_row = $resolved_review_map[(int) $pr_item_row['id']] ?? null;
                                    $recommended_vendor_name = trim((string) ($twg_review_row->company_name ?? ''));
                                    foreach (($twg_attachment_map[(int) $pr_item_row['id']] ?? []) as $twg_attachment) {
                                        $twg_evaluation_attachment_rows[] = [
                                            'label' => 'ITEM (' . (int) $pr_item_row['row_number'] . ')' . ($recommended_vendor_name !== '' ? ' [ ' . $recommended_vendor_name . ' ]' : '') . ' - ' . trim((string) ($twg_attachment->file_name ?? 'TWG Attachment')),
                                            'url' => ($twg_attachment->attachment_type ?? 'file') === 'url' ? ($twg_attachment->source_url ?? '') : site_url($twg_attachment->file_path),
                                            'icon' => ($twg_attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip',
                                        ];
                                    }
                                }
                                foreach (($twg_general_attachments ?? []) as $general_attachment) {
                                    $twg_evaluation_attachment_rows[] = [
                                        'label' => 'GENERAL - ' . trim((string) ($general_attachment->file_name ?? 'TWG General Attachment')),
                                        'url' => ($general_attachment->attachment_type ?? 'file') === 'url' ? ($general_attachment->source_url ?? '') : site_url($general_attachment->file_path),
                                        'icon' => ($general_attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip',
                                    ];
                                }
                                ?>
                                <?php if (!empty($twg_evaluation_attachment_rows)): ?>
                                    <div class="rfq-general-review-attachments">
                                        <strong><i class="fa fa-folder-open"></i> Evaluation Report by TWG Attachments</strong>
                                        <div class="rfq-general-review-attachments-list">
                                            <?php foreach ($twg_evaluation_attachment_rows as $attachment_row): ?>
                                                <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal rfq-general-review-attachment-link" data-url="<?php echo htmlspecialchars($attachment_row['url']); ?>" data-title="<?php echo htmlspecialchars($attachment_row['label']); ?>">
                                                    <i class="fa <?php echo $attachment_row['icon']; ?>"></i> <?php echo htmlspecialchars($attachment_row['label']); ?>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if ($can_finalize_twg_review && (string) ($rfq->twg_request_status ?? 'not_requested') === 'completed' && empty($rfq->twg_review_locked)): ?>
                                    <?php if (empty($recommended_vendor_groups)): ?>
                                        <div class="alert alert-danger" style="margin-top:12px; margin-bottom:12px;">Technical Working Group finalization is blocked because no resolvable recommended vendor grouping is available yet. The signature section would remain empty, so recheck the saved recommendation before finalizing.</div>
                                        <div style="margin-top:12px;">
                                            <button type="button" class="btn btn-success" disabled title="No resolvable recommended vendor grouping is available yet.">
                                                <i class="fa fa-lock"></i> <?php echo htmlspecialchars($rfq_button_finalize_lock_twg_review); ?>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <div style="margin-top:12px;">
                                            <button type="submit" class="btn btn-success btn-rfq-action btn-finalize-twg-review" data-tab="review" data-action="finalize_twg_review">
                                                <i class="fa fa-lock"></i> <?php echo htmlspecialchars($rfq_button_finalize_lock_twg_review); ?>
                                            </button>
                                        </div>
                                    <?php endif; ?>
                                <?php elseif ($can_retract_twg_review && !empty($rfq->twg_review_locked)): ?>
                                    <div style="margin-top:12px;">
                                        <button type="submit" class="btn btn-danger btn-rfq-action btn-retract-twg-review" data-tab="review" data-action="retract_twg_review">
                                            <i class="fa fa-undo"></i> <?php echo htmlspecialchars($rfq_button_retract_reopen_twg_review); ?>
                                        </button>
                                    </div>
                                <?php elseif ($can_unlock_twg_quotations && in_array((string) ($rfq->twg_request_status ?? 'not_requested'), ['requested', 'accepted'], true) && !empty($rfq->quotation_locked)): ?>
                                    <div style="margin-top:12px;">
                                        <button type="submit" class="btn btn-warning btn-rfq-action btn-unlock-quotations" data-tab="review" data-action="unlock_quotations_for_changes">
                                            <i class="fa fa-unlock"></i> <?php echo htmlspecialchars($rfq_button_unlock_supplier_quotations); ?>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php if (!$has_twg_assignments): ?>
                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'buyer_review' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-buyer-review">
                    <div class="rfq-guidance-card">
                        <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: Recommendation</h5>
                        <ol>
                            <li>This tab is used only when no TWG reviewer was selected in Draft Status.</li>
                            <li>Review all vendor quotations side by side, choose the recommended offer per item, and encode recommendation remarks.</li>
                            <li>You may attach supporting files or links per item and upload general evaluation documents at the bottom.</li>
                            <li>When you submit this tab, the recommendation is finalized and the Abstract of Quotations proceeds to Signature and Printing.</li>
                        </ol>
                    </div>
                    <div class="pm-panel rfq-workspace-section">
                                <div class="pm-panel-header"><span><i class="fa fa-user-circle"></i> <?php echo htmlspecialchars($rfq_processor_recommendation_label); ?></span></div>
                        <div class="pm-panel-body" style="padding:15px;">
                            <div class="rfq-help-card" style="margin-bottom:12px;">This recommendation workspace reuses the comparison and attachment flow normally handled by TWG. Once finalized, supplier quotations remain locked and the result becomes the source of truth for RFQ signing.</div>
                            <?php if ($buyer_review_needs_repair): ?>
                                <div class="alert alert-warning" style="margin-bottom:12px;">A previous Buyers Clerk finalization did not save a resolvable recommended vendor grouping yet. Re-select the recommended offer for each requested item, then finalize again so the recommendation can reflect in Review and Signature.</div>
                            <?php elseif ($buyer_review_completed): ?>
                                <div class="alert alert-info" style="margin-bottom:12px;">This Buyers Clerk recommendation is already finalized and now serves as the RFQ recommendation source. The selected recommended vendors are locked from further changes.</div>
                            <?php endif; ?>
                            <?php if (!empty($rfq_twg_comments)): ?>
                                <div class="pm-panel rfq-workspace-section" style="margin-bottom:12px;">
                                    <div class="pm-panel-header"><span><i class="fa fa-comments"></i> RFQ Coordination Comments</span></div>
                                    <div class="pm-panel-body" style="padding:15px; max-height:240px; overflow:auto;">
                                        <?php foreach ($rfq_twg_comments as $comment_entry): ?>
                                            <div style="border-bottom:1px solid #e8eee4; padding:8px 0;">
                                                <div style="font-weight:700;"><?php echo htmlspecialchars($comment_entry->actor_name ?? 'User'); ?></div>
                                                <div class="text-muted" style="font-size:12px;"><?php echo !empty($comment_entry->created_at) ? date('M d, Y h:i A', strtotime($comment_entry->created_at)) : ''; ?></div>
                                                <div style="margin-top:4px;"><?php echo nl2br(htmlspecialchars(preg_replace('/^\[RFQ\/TWG\]\s*/', '', (string) ($comment_entry->message ?? '')))); ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <div class="pm-panel rfq-workspace-section" style="margin-bottom:12px;">
                                <div class="pm-panel-header"><span><i class="fa fa-comment"></i> Recommendation Comment</span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                            <textarea name="review_comment" class="form-control" rows="4" placeholder="Post a recommendation coordination comment for this RFQ."></textarea>
                                    <div style="margin-top:10px;">
                                        <?php if (!empty($can_manage_rfq_recommendation) && !$buyer_review_completed): ?>
                                            <button type="submit" class="btn btn-default btn-rfq-action" data-tab="buyer_review" data-action="add_buyer_review_comment"><i class="fa fa-comment"></i> <?php echo htmlspecialchars($rfq_button_post_comment); ?></button>
                                        <?php elseif ($buyer_review_completed): ?>
                                            <button type="button" class="btn btn-default" disabled><i class="fa fa-comment"></i> <?php echo htmlspecialchars($rfq_button_post_comment); ?></button>
                                        <?php elseif ($show_rfq_read_only_notice): ?>
                                            <button type="button" class="btn btn-default" disabled><i class="fa fa-comment"></i> <?php echo htmlspecialchars($rfq_button_post_comment); ?></button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            <div class="rfq-scroll">
                                <table class="table table-bordered rfq-compare-table">
                                    <thead>
                                        <tr>
                                            <th colspan="4" class="text-center compare-pr-group-header">PR / Request for Quotation Items</th>
                                            <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                <th colspan="3" class="text-center compare-vendor-group-header" style="background: <?php echo $palette['header']; ?>;">
                                                    <?php echo htmlspecialchars($quotation->company_name ?? 'Vendor'); ?>
                                                </th>
                                            <?php endforeach; ?>
                                            <th colspan="3" class="text-center" style="background:#fff4d8;"><?php echo htmlspecialchars($rfq_processor_recommendation_label); ?></th>
                                        </tr>
                                        <tr>
                                            <th class="compare-pr-subheader">Item No.</th>
                                            <th class="compare-pr-subheader">Qty</th>
                                            <th class="compare-pr-subheader">UOM</th>
                                            <th class="compare-pr-subheader">General Name / Required Item Specification</th>
                                            <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Offer Description</th>
                                                <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Unit Price</th>
                                                <th class="compare-vendor-subheader" style="background: <?php echo $palette['header']; ?>;">Total Cost</th>
                                            <?php endforeach; ?>
                                            <th style="background:#fff4d8;">Recommended Offer</th>
                                            <th style="background:#fff4d8;">Remarks</th>
                                            <th style="background:#fff4d8;">Files / Links</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pr_item_rows as $pr_item_row): ?>
                                            <?php
                                            $saved_review_row = $resolved_review_map[(int) $pr_item_row['id']] ?? null;
                                            $saved_attachments = $twg_attachment_map[(int) $pr_item_row['id']] ?? [];
                                            ?>
                                            <tr>
                                                <td class="compare-pr-cell"><?php echo (int) $pr_item_row['row_number']; ?><input type="hidden" name="twg_pr_item_id[]" value="<?php echo (int) $pr_item_row['id']; ?>"></td>
                                                <td class="compare-pr-cell"><?php echo number_format((float) $pr_item_row['quantity'], 2); ?></td>
                                                <td class="compare-pr-cell"><?php echo htmlspecialchars($pr_item_row['unit']); ?></td>
                                                <td class="compare-pr-cell"><strong><?php echo htmlspecialchars($pr_item_row['item_name']); ?></strong><div class="text-muted"><?php echo nl2br(htmlspecialchars($pr_item_row['description'])); ?></div></td>
                                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                                    <?php $matched_item = null; foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) { if ((int) ($quotation_item->pr_item_id ?? 0) === (int) $pr_item_row['id']) { $matched_item = $quotation_item; break; } } ?>
                                                    <td class="compare-vendor-cell" style="background: <?php echo $palette['body']; ?>;"><?php echo nl2br(htmlspecialchars($matched_item->bidder_brand_model ?? $matched_item->offer_description ?? '')); ?></td>
                                                    <td class="text-right compare-vendor-cell" style="background: <?php echo $palette['body']; ?>;"><?php echo pr_format_money($matched_item->unit_price ?? 0); ?></td>
                                                    <td class="text-right compare-vendor-cell compare-total-cost" style="background: <?php echo $palette['body']; ?>;"><?php echo pr_format_money($matched_item->total_price ?? 0); ?></td>
                                                <?php endforeach; ?>
                                                <td style="background:#fffdf4;">
                                                    <select name="twg_recommended_quotation_item_id[<?php echo (int) $pr_item_row['id']; ?>]" class="form-control" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>>
                                                        <option value="">Select recommended offer</option>
                                                        <?php foreach ($saved_quotation_rows as $quotation): ?>
                                                            <?php foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item): ?>
                                                                <?php if ((int) ($quotation_item->pr_item_id ?? 0) !== (int) $pr_item_row['id']) { continue; } ?>
                                                                <option value="<?php echo (int) $quotation_item->id; ?>" <?php echo (int) ($saved_review_row->recommended_quotation_item_id ?? 0) === (int) $quotation_item->id ? 'selected' : ''; ?>>
                                                                    <?php echo htmlspecialchars(($quotation->company_name ?? 'Vendor') . ' | ' . number_format((float) ($quotation_item->unit_price ?? 0), 2)); ?>
                                                                </option>
                                                            <?php endforeach; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </td>
                                                <td style="background:#fffdf4; min-width:320px;">
                                                    <textarea name="twg_recommendation_remarks[<?php echo (int) $pr_item_row['id']; ?>]" class="form-control" rows="5" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>><?php echo htmlspecialchars($saved_review_row->recommendation_remarks ?? ''); ?></textarea>
                                                </td>
                                                <td style="background:#fffdf4; min-width:280px;">
                                                    <?php if (!empty($saved_attachments)): ?>
                                                        <div style="margin-bottom:10px;">
                                                            <?php foreach ($saved_attachments as $attachment): ?>
                                                                <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                                <div class="twg-attachment-box">
                                                                    <div><i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-file-o'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name); ?></div>
                                                                    <div style="margin-top:6px;">
                                                                        <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>"><i class="fa fa-eye"></i> View</button>
                                                                        <label style="display:block; margin-top:6px; font-weight:normal;"><input type="checkbox" name="twg_remove_item_attachment_id[<?php echo (int) $pr_item_row['id']; ?>][]" value="<?php echo (int) $attachment->id; ?>" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>> Remove on submit</label>
                                                                    </div>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        </div>
                                                    <?php endif; ?>
                                                    <input type="file" name="twg_item_files[<?php echo (int) $pr_item_row['id']; ?>][]" class="form-control" multiple style="margin-bottom:8px;" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>>
                                                    <div class="twg-url-list">
                                                        <div class="input-group" style="margin-bottom:6px;">
                                                            <input type="text" name="twg_item_urls[<?php echo (int) $pr_item_row['id']; ?>][]" class="form-control" placeholder="Paste Google Drive or external link" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>>
                                                            <span class="input-group-btn"><button type="button" class="btn btn-default btn-add-twg-url" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>><i class="fa fa-plus"></i></button></span>
                                                        </div>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            <div class="pm-panel rfq-workspace-section" style="margin-top:12px;">
                                <div class="pm-panel-header"><span><i class="fa fa-paperclip"></i> <?php echo htmlspecialchars($rfq_section_general_evaluation_report_attachments); ?></span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                    <?php if (!empty($twg_general_attachments)): ?>
                                        <div class="twg-general-attachments-grid">
                                            <?php foreach ($twg_general_attachments as $attachment): ?>
                                                <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                <div class="twg-general-attachment-box">
                                                    <div><i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-file-o'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name); ?></div>
                                                    <div style="margin-top:8px;">
                                                        <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>"><i class="fa fa-eye"></i> View</button>
                                                        <label style="display:block; margin-top:6px; font-weight:normal;"><input type="checkbox" name="twg_remove_general_attachment_id[]" value="<?php echo (int) $attachment->id; ?>" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>> Remove on submit</label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div class="row" style="margin-top:12px;">
                                        <div class="col-md-6">
                                            <label>Upload Evaluation Files</label>
                                            <input type="file" name="twg_general_files[]" class="form-control" multiple <?php echo $buyer_review_completed ? 'disabled' : ''; ?>>
                                        </div>
                                        <div class="col-md-6">
                                            <label>Evaluation Links</label>
                                            <div id="twg-general-url-list">
                                                <div class="input-group" style="margin-bottom:6px;">
                                                    <input type="text" name="twg_general_urls[]" class="form-control" placeholder="Paste Google Drive or external link" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>>
                                                    <span class="input-group-btn"><button type="button" class="btn btn-default" id="btn-add-twg-general-url" <?php echo $buyer_review_completed ? 'disabled' : ''; ?>><i class="fa fa-plus"></i></button></span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div style="margin-top:12px;">
                                <?php if (!empty($can_manage_rfq_recommendation) && !$buyer_review_completed): ?>
                                    <button type="submit" class="btn btn-success btn-rfq-action" data-tab="buyer_review" data-action="finalize_buyer_recommendation"><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_finalize_recommendation); ?></button>
                                <?php elseif ($buyer_review_completed): ?>
                                    <button type="button" class="btn btn-success" disabled><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_finalize_recommendation); ?></button>
                                <?php elseif ($show_rfq_read_only_notice): ?>
                                    <button type="button" class="btn btn-success" disabled><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_finalize_recommendation); ?></button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php if ($rfq_requires_philgeps): ?>
                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'philgeps' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-philgeps">
                    <div class="rfq-guidance-card">
                        <h5><?php echo htmlspecialchars($rfq_processor_label); ?> Guidance: PhilGEPS Record</h5>
                        <ol>
                            <li>This tab is available only when the current mode of procurement requires PhilGEPS posting based on the configured process flow.</li>
                            <li>The actual posting milestone is marked from RFQ Served Status. This tab is for the final PhilGEPS record, reference number, and supporting files needed before award tagging is treated as complete.</li>
                            <li>Record the PhilGEPS reference number and attach the supporting proof files or external links here.</li>
                            <li>Use <strong>Save PhilGEPS Record</strong> while the record is still being assembled or checked.</li>
                            <li>Use <strong>Mark PhilGEPS Complete</strong> only when the PhilGEPS record is final for award-tagging purposes.</li>
                        </ol>
                    </div>
                    <div class="pm-panel rfq-workspace-section">
                        <div class="pm-panel-header"><span><i class="fa fa-globe"></i> <?php echo htmlspecialchars($rfq_section_philgeps_record); ?></span></div>
                        <div class="pm-panel-body" style="padding:15px;">
                            <div class="rfq-help-card" style="margin-bottom:12px;">This tab finalizes the PhilGEPS record after posting has already been marked done from RFQ Served Status.</div>
                            <div class="rfq-meta-grid">
                                <div class="form-group">
                                    <label>PhilGEPS Reference Number</label>
                                    <input type="text" name="philgeps_reference" class="form-control" value="<?php echo htmlspecialchars($rfq->philgeps_reference ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label>PhilGEPS Posting Deadline</label>
                                    <input type="date" name="philgeps_posting_deadline" class="form-control" value="<?php echo htmlspecialchars($philgeps_posting_deadline); ?>">
                                    <span class="help-block">Used only for BAC reminder timing and Buyer-side abstract amount reveal. This is separate from the canvassing deadline.</span>
                                </div>
                                <div class="form-group">
                                    <label>Record Ready</label>
                                    <div class="checkbox checkbox-primary" style="margin-top:8px;">
                                        <input type="checkbox" name="is_posted_to_philgeps" id="rfq-philgeps-complete" value="1" <?php echo !empty($rfq->is_posted_to_philgeps) ? 'checked' : ''; ?>>
                                        <label for="rfq-philgeps-complete">PhilGEPS record ready for award tagging</label>
                                    </div>
                                </div>
                            </div>
                            <div class="alert alert-<?php echo $philgeps_deadline_status_class === 'label-danger' ? 'danger' : ($philgeps_deadline_status_class === 'label-warning' ? 'warning' : 'info'); ?>" style="margin-bottom:12px;">
                                <strong>Deadline Status:</strong>
                                <?php echo htmlspecialchars($philgeps_deadline_status_label); ?>
                                <?php if ($philgeps_posting_deadline !== ''): ?>
                                    | Posting deadline: <?php echo htmlspecialchars(date('M d, Y', strtotime($philgeps_posting_deadline))); ?>
                                <?php endif; ?>
                            </div>
                            <div class="form-group">
                                <label>Upload PhilGEPS Attachment(s)</label>
                                <input type="file" name="rfq_attachment_files[]" class="form-control" multiple>
                            </div>
                            <div class="form-group">
                                <label>External Link(s)</label>
                                <div id="rfq-philgeps-url-list">
                                    <input type="text" name="rfq_attachment_urls[]" class="form-control" placeholder="Paste Google Drive or external link">
                                </div>
                                <button type="button" class="btn btn-default btn-xs" id="btn-add-philgeps-url" style="margin-top:6px;"><i class="fa fa-plus"></i> Add URL</button>
                            </div>
                            <?php if (!empty($rfq_philgeps_attachments)): ?>
                                <div class="rfq-help-card">
                                    <strong>Saved PhilGEPS Attachment(s)</strong>
                                    <div style="margin-top:8px;">
                                        <?php foreach ($rfq_philgeps_attachments as $attachment): ?>
                                            <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                            <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name); ?>">
                                                <i class="fa fa-paperclip"></i> <?php echo htmlspecialchars($attachment->file_name); ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php if (!empty($can_act_on_workflow)): ?>
                        <div style="margin-bottom:18px;">
                            <button type="submit" class="btn btn-primary btn-rfq-action" data-tab="philgeps" data-action="save_philgeps"><i class="fa fa-save"></i> <?php echo htmlspecialchars($rfq_button_save_philgeps_record); ?></button>
                            <button type="submit" class="btn btn-success btn-rfq-action" data-tab="philgeps" data-action="complete_philgeps"><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_mark_philgeps_complete); ?></button>
                        </div>
                    <?php elseif ($show_rfq_read_only_notice): ?>
                        <div style="margin-bottom:18px;">
                            <button type="button" class="btn btn-primary" disabled><i class="fa fa-save"></i> <?php echo htmlspecialchars($rfq_button_save_philgeps_record); ?></button>
                            <button type="button" class="btn btn-success" disabled><i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_mark_philgeps_complete); ?></button>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
                <div role="tabpanel" class="tab-pane <?php echo $active_rfq_tab_key === 'signature' ? 'active ' : ''; ?>rfq-tab-pane" id="tab-rfq-signature">
                    <div class="rfq-signature-hero">
                        <div class="rfq-signature-hero-title"><?php echo htmlspecialchars($rfq_section_abstract_review_approval); ?></div>
                        <div class="rfq-signature-hero-subtitle">Review the final recommendation, confirm the supporting comparison, then route the Abstract of Quotations through the signature chain without losing sight of who signs next.</div>
                        <div class="rfq-signature-chip-row">
                            <div class="rfq-signature-chip"><strong>PPMP:</strong> <?php echo htmlspecialchars($pr->ppmp_reference ?? ($ppmp->ppmp_number ?? ('PPMP #' . (int) ($pr->ppmp_id ?? 0)))); ?></div>
                            <div class="rfq-signature-chip"><strong>PR:</strong> <?php echo htmlspecialchars($pr->pr_number ?? ('Draft PR #' . (int) ($pr->id ?? 0))); ?></div>
                            <div class="rfq-signature-chip"><strong>RFQ:</strong> <?php echo htmlspecialchars($rfq->rfq_number ?? 'Draft'); ?></div>
                            <div class="rfq-signature-chip"><strong>Recommendation Source:</strong> <?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? $rfq_processor_recommendation_label : 'TWG Review'); ?></div>
                            <div class="rfq-signature-chip"><strong>Signatures:</strong> <?php echo (int) $signature_signed_total; ?>/<?php echo (int) $signature_required_total; ?> completed</div>
                            <div class="rfq-signature-chip"><strong>Status:</strong> <?php echo $signature_completed ? 'Fully Signed' : ($signature_accessible ? 'Ready for Signing' : 'Waiting for Evaluation'); ?></div>
                        </div>
                    </div>
                    <div class="rfq-signature-layout">
                        <div class="rfq-signature-main">
                            <div class="pm-panel rfq-workspace-section">
                                <div class="pm-panel-header"><span><i class="fa fa-file-text-o"></i> <?php echo htmlspecialchars($rfq_section_abstract_summary_for_signature); ?></span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                    <div class="pm-banner pm-banner-green" style="margin-bottom:15px;">
                                        <div class="pm-banner-title"><?php echo htmlspecialchars($pr->pr_number ?: 'Draft PR'); ?></div>
                                        <div class="pm-banner-subtitle"><?php echo htmlspecialchars($pr->project_title ?? ($pr->project_purpose ?? ($pr->purpose ?? 'Request for Quotation'))); ?></div>
                                    </div>
                                    <div class="rfq-signature-quick-grid">
                                        <div class="rfq-signature-quick-card">
                                            <div class="rfq-signature-quick-label"><?php echo htmlspecialchars($rfq_section_signature_what_to_do_here); ?></div>
                                            <div class="rfq-signature-quick-value">Review, Confirm, Sign</div>
                                            <div class="rfq-signature-quick-subvalue">Use this page as the final review and approval sheet before the Abstract of Quotations moves to the next office.</div>
                                        </div>
                                        <div class="rfq-signature-quick-card">
                                            <div class="rfq-signature-quick-label"><?php echo htmlspecialchars($rfq_section_signature_who_signs_next); ?></div>
                                            <div class="rfq-signature-quick-value"><?php echo !empty($signature_current_actors) ? htmlspecialchars(implode(', ', array_map(function ($actor) { return (string) ($actor['slot_label'] ?? 'Signatory'); }, $signature_current_actors))) : 'No pending signer'; ?></div>
                                            <div class="rfq-signature-quick-subvalue"><?php echo $signature_cluster_signed ? 'Initial signer already satisfied.' : 'Any one of the initial signers may sign first.'; ?></div>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered rfq-signature-info-table">
                                            <tbody>
                                                <tr>
                                                    <th>PPMP Reference</th>
                                                    <td><?php echo htmlspecialchars($pr->ppmp_reference ?? ($ppmp->ppmp_number ?? ('PPMP #' . (int) ($pr->ppmp_id ?? 0)))); ?></td>
                                                    <th>PR Number</th>
                                                    <td><?php echo htmlspecialchars($pr->pr_number ?? ('Draft PR #' . (int) ($pr->id ?? 0))); ?></td>
                                                </tr>
                                                <tr>
                                                    <th>RFQ Number</th>
                                                    <td><?php echo htmlspecialchars($rfq->rfq_number ?? 'Draft'); ?></td>
                                                    <th>Mode of Procurement</th>
                                                    <td><?php echo htmlspecialchars($mode_name); ?></td>
                                                </tr>
                                                <tr>
                                                    <th>Department</th>
                                                    <td><?php echo htmlspecialchars($pr->department_name ?? ''); ?></td>
                                                    <th>Requestor</th>
                                                    <td><?php echo htmlspecialchars($pr->requestor_name ?? $pr->requested_by_name ?? $pr->staff_name ?? ''); ?></td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <div class="pm-panel" style="margin-bottom:12px;">
                                        <div class="pm-panel-header"><span><i class="fa fa-bullseye"></i> <?php echo htmlspecialchars($rfq_section_purpose); ?></span></div>
                                        <div class="pm-panel-body" style="padding:15px;"><?php echo nl2br(htmlspecialchars($pr->purpose ?? '')); ?></div>
                                    </div>
                                    <div class="pm-panel" style="margin-bottom:12px;">
                                        <div class="pm-panel-header"><span><i class="fa fa-list"></i> <?php echo htmlspecialchars($rfq_section_procured_items); ?></span></div>
                                        <div class="pm-panel-body" style="padding:0;">
                                            <div class="table-responsive">
                                                <table class="table table-bordered rfq-signature-summary-table" style="margin-bottom:0;">
                                                    <thead>
                                                        <tr>
                                                            <th style="width:70px;">Item No.</th>
                                                            <th style="width:90px;">Qty</th>
                                                            <th style="width:90px;">UOM</th>
                                                            <th>General Name</th>
                                                            <th>Required Item Specification</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($pr_item_rows as $pr_item_row): ?>
                                                            <tr>
                                                                <td><?php echo (int) $pr_item_row['row_number']; ?></td>
                                                                <td><?php echo number_format((float) $pr_item_row['quantity'], 2); ?></td>
                                                                <td><?php echo htmlspecialchars($pr_item_row['unit']); ?></td>
                                                                <td><?php echo htmlspecialchars($pr_item_row['item_name']); ?></td>
                                                                <td><?php echo nl2br(htmlspecialchars($pr_item_row['description'])); ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="pm-panel">
                                        <div class="pm-panel-header"><span><i class="fa fa-columns"></i> <?php echo htmlspecialchars($rfq_section_twg_recommended_vendors_award_basis); ?></span></div>
                                        <div class="pm-panel-body" style="padding:15px;">
                                            <div class="alert alert-info" style="margin-bottom:12px;">
                                                Recommendation source: <strong><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? $rfq_processor_recommendation_label : 'TWG Review'); ?></strong>. Each winning vendor is grouped below so signatories can review awarded items without scanning one overloaded comparison matrix.
                                            </div>
                                            <?php if (!empty($recommended_vendor_groups)): ?>
                                                <?php foreach ($recommended_vendor_groups as $group_index => $recommended_group): ?>
                                                    <?php $group_palette = $recommended_group['palette']; ?>
                                                    <div class="rfq-recommended-vendor-card">
                                                        <div class="rfq-recommended-vendor-header" style="background: <?php echo $group_palette['header']; ?>;" data-toggle="collapse" data-target="#<?php echo htmlspecialchars($recommended_group['collapse_id']); ?>" aria-expanded="<?php echo $group_index === 0 ? 'true' : 'false'; ?>">
                                                            <div>
                                                                <div class="rfq-recommended-vendor-title"><?php echo htmlspecialchars($recommended_group['quotation']->company_name ?? 'Recommended Vendor'); ?></div>
                                                                <div class="rfq-recommended-vendor-subtitle"><?php echo count($recommended_group['rows']); ?> recommended item(s) under this vendor | <?php echo htmlspecialchars($comparison_result_label); ?></div>
                                                            </div>
                                                            <div class="rfq-recommended-vendor-meta">
                                                                <span class="label label-success"><?php echo htmlspecialchars($comparison_result_label); ?></span>
                                                                <span class="rfq-recommended-vendor-total">Total: <?php echo pr_format_money($recommended_group['group_total']); ?></span>
                                                                <span class="rfq-recommended-vendor-total"><i class="fa fa-chevron-<?php echo $group_index === 0 ? 'up' : 'down'; ?>"></i></span>
                                                            </div>
                                                        </div>
                                                        <div id="<?php echo htmlspecialchars($recommended_group['collapse_id']); ?>" class="collapse <?php echo $group_index === 0 ? 'in' : ''; ?>">
                                                            <div class="rfq-recommended-vendor-body">
                                                                <div class="table-responsive">
                                                                    <table class="table table-bordered rfq-recommended-vendor-table" style="margin-bottom:0;">
                                                                        <thead>
                                                                            <tr>
                                                                                <th style="width:80px;">Item No.</th>
                                                                                <th style="width:34%;">PR / RFQ Item</th>
                                                                                <th style="width:34%;">Recommended Vendor Offer</th>
                                                                                <th style="width:120px;">Unit Price</th>
                                                                                <th style="width:130px;">Total Cost</th>
                                                                                <th style="width:24%;">Remarks / Attachments</th>
                                                                            </tr>
                                                                        </thead>
                                                                        <tbody>
                                                                            <?php foreach ($recommended_group['rows'] as $group_row): ?>
                                                                                <tr>
                                                                                    <td><?php echo (int) ($group_row['pr_item']['row_number'] ?? 0); ?></td>
                                                                                    <td>
                                                                                        <strong><?php echo htmlspecialchars($group_row['pr_item']['item_name'] ?? ''); ?></strong>
                                                                                        <div class="text-muted" style="margin-top:4px;"><?php echo number_format((float) ($group_row['pr_item']['quantity'] ?? 0), 2); ?> <?php echo htmlspecialchars($group_row['pr_item']['unit'] ?? ''); ?></div>
                                                                                        <div class="rfq-recommended-vendor-notes" style="margin-top:6px;"><?php echo nl2br(htmlspecialchars($group_row['pr_item']['description'] ?? '')); ?></div>
                                                                                    </td>
                                                                                    <td style="background: <?php echo $group_palette['body']; ?>;">
                                                                                        <div class="rfq-recommended-vendor-offer"><?php echo nl2br(htmlspecialchars($group_row['quotation_item']->bidder_brand_model ?? $group_row['quotation_item']->offer_description ?? '')); ?></div>
                                                                                        <div class="rfq-recommended-vendor-notes"><?php echo htmlspecialchars($recommended_group['quotation']->company_name ?? 'Vendor'); ?></div>
                                                                                        <?php if (!empty($recommended_group['quotation']->source_channel)): ?>
                                                                                            <div class="rfq-recommended-vendor-notes">Source: <?php echo htmlspecialchars($recommended_group['quotation']->source_channel); ?></div>
                                                                                        <?php endif; ?>
                                                                                    </td>
                                                                                    <td class="text-right rfq-amount-cell" style="background: <?php echo $group_palette['body']; ?>;"><?php echo pr_format_money($group_row['quotation_item']->unit_price ?? 0); ?></td>
                                                                                    <td class="text-right compare-total-cost rfq-amount-cell" style="background: <?php echo $group_palette['body']; ?>;"><?php echo pr_format_money($group_row['quotation_item']->total_price ?? 0); ?></td>
                                                                                    <td>
                                                                                        <div><?php echo nl2br(htmlspecialchars($group_row['review']->recommendation_remarks ?? $group_row['quotation_item']->item_remarks ?? '')); ?></div>
                                                                                        <?php if (!empty($group_row['attachments'])): ?>
                                                                                            <div class="rfq-recommended-vendor-attachments">
                                                                                                <?php foreach ($group_row['attachments'] as $attachment): ?>
                                                                                                    <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                                                                    <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name ?? 'Evaluation Attachment'); ?>">
                                                                                                        <i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name ?? 'Attachment'); ?>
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
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="alert alert-warning" style="margin-bottom:0;">No finalized TWG or buyer recommendation grouping is available yet. Complete the comparison and recommendation stage first.</div>
                                            <?php endif; ?>
                                            <?php if (!empty($twg_general_attachments)): ?>
                                                <div class="rfq-general-review-attachments" style="margin-top:12px;">
                                                    <strong><i class="fa fa-folder-open"></i> Evaluation Report Attachments</strong>
                                                    <div class="rfq-general-review-attachments-list rfq-signature-attachment-strip">
                                                        <?php foreach ($twg_general_attachments as $general_attachment): ?>
                                                            <?php $attachment_url = ($general_attachment->attachment_type ?? 'file') === 'url' ? ($general_attachment->source_url ?? '') : site_url($general_attachment->file_path); ?>
                                                            <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal rfq-general-review-attachment-link" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($general_attachment->file_name ?? 'Evaluation Attachment'); ?>">
                                                                <i class="fa <?php echo ($general_attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i> <?php echo htmlspecialchars($general_attachment->file_name ?? 'Evaluation Attachment'); ?>
                                                            </button>
                                                        <?php endforeach; ?>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="rfq-signature-side">
                            <div class="pm-panel rfq-workspace-section">
                                <div class="pm-panel-header"><span><i class="fa fa-search"></i> <?php echo htmlspecialchars($rfq_section_signature_review_action); ?></span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                    <div class="rfq-signature-utility-card" style="margin-bottom:0; border:1px solid #c9ddbb; background:linear-gradient(180deg,#f8fcf5 0%,#eef7e8 100%);">
                                        <h5 style="font-size:16px; margin-bottom:8px;"><?php echo htmlspecialchars($rfq_section_signature_comparison_review_matrix); ?></h5>
                                        <p style="font-size:13px; line-height:1.6; color:#355233;">Open the full participating-vendor matrix to review every offer beside the PR item list and quickly identify the recommended vendor for each requested item.</p>
                                        <div class="rfq-signature-meta-line" style="margin-bottom:12px;">
                                            <span class="rfq-signature-meta-pill"><i class="fa fa-building-o"></i> <?php echo (int) count($saved_quotation_rows); ?> Participating Vendor(s)</span>
                                            <span class="rfq-signature-meta-pill"><i class="fa fa-check-square-o"></i> Recommended vendors appear beside each PR item</span>
                                        </div>
                                        <button type="button" class="btn btn-default btn-block" data-toggle="modal" data-target="#rfqComparisonReviewModal">
                                            <i class="fa fa-table"></i> <?php echo htmlspecialchars($rfq_button_open_comparison_review_matrix); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php if ($can_manage_rfq_bac_acknowledgement): ?>
                            <div class="pm-panel rfq-workspace-section">
                                <div class="pm-panel-header"><span><i class="fa fa-gavel"></i> <?php echo htmlspecialchars($rfq_section_signature_bac_verification_action); ?></span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                    <div class="rfq-signature-utility-card" style="margin-bottom:0; border:1px solid #e6cf9a; background:linear-gradient(180deg,#fff9ee 0%,#fff2d9 100%);">
                                        <p style="font-size:13px; line-height:1.6; color:#6d551e;">Use the BAC-only vendor review panel to inspect each participating vendor, verify uploaded quotation documents, and confirm whether the submission is ready for BAC acknowledgement.</p>
                                        <div class="rfq-signature-meta-line" style="margin-bottom:12px;">
                                            <span class="rfq-signature-meta-pill"><i class="fa fa-lock"></i> Visible to BAC only</span>
                                            <span class="rfq-signature-meta-pill"><i class="fa fa-folder-open"></i> Review supporting quotation documents per vendor tab</span>
                                        </div>
                                        <button type="button" class="btn btn-warning btn-block" data-toggle="modal" data-target="#rfqBacVendorReviewModal">
                                            <i class="fa fa-gavel"></i> <?php echo htmlspecialchars($rfq_button_open_bac_vendor_review); ?>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="pm-panel rfq-workspace-section">
                                <div class="pm-panel-header"><span><i class="fa fa-pencil"></i> <?php echo htmlspecialchars($rfq_section_signature_progress); ?></span></div>
                                <div class="pm-panel-body" style="padding:15px;">
                                    <div class="rfq-signature-progress-bar"><div class="rfq-signature-progress-fill" style="width: <?php echo (int) max(0, min(100, $signature_completion_percent)); ?>%;"></div></div>
                                    <div class="rfq-signature-callout <?php echo $signature_completed ? 'rfq-signature-callout-success' : ($signature_accessible ? 'rfq-signature-callout-info' : 'rfq-signature-callout-warning'); ?>">
                                        <strong>
                                            <?php if ($signature_completed): ?>
                                                RFQ signing is complete
                                            <?php elseif ($signature_accessible): ?>
                                                RFQ signing is ready
                                            <?php else: ?>
                                                Evaluation must be completed first
                                            <?php endif; ?>
                                        </strong>
                                        <span>
                                            <?php if ($signature_completed): ?>
                                                All required signers already completed the RFQ routing.
                                            <?php elseif ($signature_accessible): ?>
                                                One initial signer goes first, then the Requestor, Chief of Procurement Division, and Director continue in order.
                                            <?php else: ?>
                                                Finalize the TWG review or <?php echo htmlspecialchars($rfq_processor_recommendation_label); ?> before this tab becomes actionable.
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                    <?php if ($requestor_is_pending_signer && !$signature_completed): ?>
                                        <div class="rfq-signature-step is-current" style="margin-bottom:12px; border-color:#f0d49a; background:#fff8e8;">
                                            <div class="rfq-signature-step-head">
                                                <div>
                                                    <div class="rfq-signature-step-title"><i class="fa fa-user-o"></i> Requestor Signature Required</div>
                                                    <div class="rfq-signature-step-meta"><?php echo htmlspecialchars($requestor_pending_actor['name'] ?? 'Requestor'); ?> is the current signer.</div>
                                                </div>
                                                <span class="label label-warning">Pending</span>
                                            </div>
                                            <div class="rfq-signature-step-note">The Requestor must review and sign through their dedicated page. Use the button below to open it or share the link.</div>
                                            <a href="<?php echo admin_url('procurement_request/purchase_request/rfq_signature/' . (int) $pr->id); ?>" target="_blank" class="btn btn-warning btn-block" style="margin-top:10px; font-size:13px;">
                                                <i class="fa fa-external-link"></i> Open Requestor Signing Page
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (!empty($signature_current_user_slot) && !$signature_completed): ?>
                                        <button type="button" class="btn btn-success btn-block btn-sign-document" data-document-type="rfq" data-pr-id="<?php echo (int) $pr->id; ?>" data-slot-label="<?php echo htmlspecialchars((string) ($signature_current_user_slot['slot_label'] ?? '')); ?>" style="margin-bottom:12px;">
                                            <i class="fa fa-check-circle"></i> Sign and Approve
                                        </button>
                                    <?php endif; ?>
                                    <?php foreach ($signatory_states as $signatory): ?>
                                        <?php
                                        $is_initial_group = !empty($signatory['any_one_group']) && (string) ($signatory['signing_group'] ?? '') === 'rfq_initial';
                                        $status_label = !empty($signatory['is_signed']) ? 'Signed' : 'Pending';
                                        $is_current_signer = false;
                                        foreach ($signature_current_actors as $current_actor) {
                                            if ((string) ($current_actor['slot_label'] ?? '') === (string) ($signatory['slot_label'] ?? '') && (int) ($current_actor['staff_id'] ?? 0) === (int) ($signatory['staff_id'] ?? 0)) {
                                                $is_current_signer = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        <div class="rfq-signature-step <?php echo !empty($signatory['is_signed']) ? 'is-signed' : ($is_current_signer ? 'is-current' : ''); ?>">
                                            <div class="rfq-signature-step-head">
                                                <div>
                                                    <div class="rfq-signature-step-title"><?php echo htmlspecialchars($signatory['slot_label'] ?? 'Signatory'); ?></div>
                                                    <div class="rfq-signature-step-meta"><?php echo htmlspecialchars($signatory['name'] ?? 'To be assigned'); ?><?php echo !empty($signatory['designation']) ? ' | ' . htmlspecialchars($signatory['designation']) : ''; ?></div>
                                                </div>
                                                <span class="label label-<?php echo !empty($signatory['is_signed']) ? 'success' : 'default'; ?>"><?php echo $status_label; ?></span>
                                            </div>
                                            <?php if (!empty($signatory['signed_at'])): ?><div class="rfq-signature-step-note">Signed on <?php echo date('M d, Y h:i A', strtotime($signatory['signed_at'])); ?>.</div><?php endif; ?>
                                            <?php if ($is_initial_group): ?><div class="rfq-signature-step-note">Initial signer cluster: any one of these signers can sign first.</div><?php endif; ?>
                                            <?php if ($is_current_signer && empty($signatory['is_signed'])): ?><div class="rfq-signature-step-note">This signer is currently allowed to act on the RFQ.</div><?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php if (!empty($rfq_twg_comments)): ?>
                                <div class="pm-panel rfq-workspace-section">
                                    <div class="pm-panel-header"><span><i class="fa fa-comments"></i> <?php echo htmlspecialchars($rfq_section_rfq_twg_coordination_comments); ?></span></div>
                                    <div class="pm-panel-body rfq-signature-comment-stream" style="padding:15px;">
                                        <?php foreach ($rfq_twg_comments as $comment_entry): ?>
                                            <div class="rfq-signature-comment-entry">
                                                <div style="font-weight:700;"><?php echo htmlspecialchars($comment_entry->actor_name ?? 'User'); ?></div>
                                                <div class="text-muted" style="font-size:12px;"><?php echo !empty($comment_entry->created_at) ? date('M d, Y h:i A', strtotime($comment_entry->created_at)) : ''; ?></div>
                                                <div style="margin-top:4px;"><?php echo nl2br(htmlspecialchars(preg_replace('/^\[RFQ\/TWG\]\s*/', '', (string) ($comment_entry->message ?? '')))); ?></div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                            </div>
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
        </div>
    </form>

</div>
</div>

<div class="modal fade" id="rfqRequirementMappingModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:96%;max-width:1450px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><?php echo htmlspecialchars($rfq_section_required_documentary_requirements_mapping); ?></h4>
            </div>
            <div class="modal-body">
                <div class="rfq-requirement-modal-header-row">
                    <div>
                        <div class="rfq-requirement-modal-vendor" id="rfqRequirementModalVendorName">Vendor: —</div>
                        <div class="rfq-requirement-modal-subnote">Map the uploaded vendor documents from Vendor Registry to the RFQ documentary requirements for this exact participating vendor.</div>
                    </div>
                    <?php if ($served_tab_is_actionable): ?>
                    <div class="rfq-requirement-modal-save-wrap">
                        <button type="button" class="btn btn-success" id="rfqRequirementModalSaveAll"><i class="fa fa-save"></i> Save All Mapped Documents</button>
                    </div>
                    <?php endif; ?>
                </div>
                <?php if ($rfq_requirement_filter_mode === 'all_active_fallback'): ?>
                    <div class="alert alert-warning" style="margin-top:12px;">
                        No documentary requirement is currently tagged as <strong>Required for RFQ response</strong> in Procurement Settings for this mode yet. Showing all active procurement-mode documentary requirements for mapping.
                    </div>
                <?php endif; ?>
                <div class="table-responsive" style="margin-top:12px;">
                    <table class="table table-bordered rfq-requirement-table">
                        <thead>
                            <tr>
                                <th style="width:70px;">Seq.</th>
                                <th style="min-width:260px;">Name of Documents</th>
                                <th style="min-width:310px;">Vendor Document Mapping</th>
                                <th style="width:140px;">Registered Date</th>
                                <th style="width:140px;">Doc Expiration Date</th>
                                <th style="width:140px;">Status</th>
                                <th style="width:120px;">Unlink</th>
                            </tr>
                        </thead>
                        <tbody id="rfqRequirementModalTableBody">
                            <tr>
                                <td colspan="7" class="text-center text-muted">Select a saved vendor from Vendor Proposal Index to load the documentary requirements mapping.</td>
                            </tr>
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

<div class="modal fade" id="rfqPrintModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:92%;max-width:1200px">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><?php echo htmlspecialchars($rfq_modal_print_request_for_quotation); ?></h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <iframe src="<?php echo admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/rfq'); ?>" style="width:100%;height:75vh;border:0;"></iframe>
            </div>
            <div class="modal-footer">
                <a href="<?php echo admin_url('procurement_request/purchase_request/printable_document/' . (int) $pr->id . '/rfq'); ?>" target="_blank" class="btn btn-primary"><i class="fa fa-print"></i> Open Printable in New Tab</a>
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="rfqAttachmentModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:92%;max-width:1200px">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="rfqAttachmentModalTitle"><?php echo htmlspecialchars($rfq_modal_attachment_viewer); ?></h4>
            </div>
            <div class="modal-body">
                <div class="rfq-doc-preview-stage" style="height:72vh;">
                    <iframe id="rfqAttachmentModalFrame" src="about:blank" style="width:100%;height:100%;border:0;display:none;" title="<?php echo htmlspecialchars($rfq_modal_attachment_viewer); ?>"></iframe>
                    <img id="rfqAttachmentModalImage" src="" alt="" class="rfq-doc-preview-image" style="display:none;">
                </div>
                <div class="text-muted" style="margin-top:10px;">If the document cannot be previewed here, open it in a new tab.</div>
                <div class="rfq-doc-preview-toolbar" style="margin-top:12px;">
                    <button type="button" class="btn btn-default" id="rfqAttachmentZoomOut" style="display:none;"><i class="fa fa-search-minus"></i></button>
                    <button type="button" class="btn btn-default" id="rfqAttachmentZoomReset" style="display:none;">100%</button>
                    <button type="button" class="btn btn-default" id="rfqAttachmentZoomIn" style="display:none;"><i class="fa fa-search-plus"></i></button>
                    <a href="#" target="_blank" class="btn btn-primary" id="rfqAttachmentOpenTab"><i class="fa fa-external-link"></i> Open in New Tab</a>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<div class="modal fade" id="rfqComparisonReviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:96%;max-width:1500px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><?php echo htmlspecialchars($rfq_modal_comparison_review_result_matrix); ?></h4>
            </div>
            <div class="modal-body" style="padding:0;">
                <div class="rfq-signature-utility-card" style="margin:16px;">
                    <h5>Participating Vendors and Recommended Offer</h5>
                    <p>This matrix includes all participating vendors. The right-most column shows the recommended vendor and winning offer next to each PR / Request for Quotation item.</p>
                </div>
                <div class="rfq-comparison-modal-scroll">
                    <table class="table table-bordered rfq-compare-table rfq-comparison-modal-table">
                        <thead>
                            <tr>
                                <th colspan="4" class="text-center compare-pr-group-header">PR / Request for Quotation Items</th>
                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                    <?php $is_vendor_recommended = !empty($quotation_recommended_counts[(int) ($quotation->id ?? 0)]); ?>
                                    <th colspan="4" class="text-center compare-vendor-group-header <?php echo $is_vendor_recommended ? 'is-recommended' : ''; ?>" style="background: <?php echo $palette['header']; ?>;">
                                        <?php if ($is_vendor_recommended): ?>
                                            <div class="compare-header-badge-row">
                                                <span class="label label-success"><i class="fa fa-check"></i> <?php echo htmlspecialchars($comparison_result_label); ?></span>
                                                <span class="label label-default">Marked Price Visible Below</span>
                                            </div>
                                        <?php endif; ?>
                                        <?php echo htmlspecialchars($quotation->company_name ?? 'Vendor'); ?>
                                        <?php if (!empty($quotation->source_channel)): ?>
                                            <div style="font-size:11px; margin-top:4px; opacity:.92;">Source: <?php echo htmlspecialchars($quotation->source_channel); ?></div>
                                        <?php endif; ?>
                                    </th>
                                <?php endforeach; ?>
                                <th class="text-center compare-recommendation-header">Recommended Offer Beside PR Item</th>
                            </tr>
                            <tr>
                                <th class="compare-pr-subheader">Item No.</th>
                                <th class="compare-pr-subheader">Qty</th>
                                <th class="compare-pr-subheader">UOM</th>
                                <th class="compare-pr-subheader">General Name / Required Specification</th>
                                <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                    <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                    <?php $is_vendor_recommended = !empty($quotation_recommended_counts[(int) ($quotation->id ?? 0)]); ?>
                                    <th class="compare-vendor-subheader <?php echo $is_vendor_recommended ? 'is-recommended' : ''; ?>" style="background: <?php echo $palette['header']; ?>;">Offer Description</th>
                                    <th class="compare-vendor-subheader <?php echo $is_vendor_recommended ? 'is-recommended' : ''; ?>" style="background: <?php echo $palette['header']; ?>;">Unit Price</th>
                                    <th class="compare-vendor-subheader <?php echo $is_vendor_recommended ? 'is-recommended' : ''; ?>" style="background: <?php echo $palette['header']; ?>;">Total Cost</th>
                                    <th class="compare-vendor-subheader <?php echo $is_vendor_recommended ? 'is-recommended' : ''; ?>" style="background: <?php echo $palette['header']; ?>;">Quotation Source</th>
                                <?php endforeach; ?>
                                <th class="compare-recommendation-header">Recommended Vendor / Basis</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($pr_item_rows as $pr_item_row): ?>
                                <?php $twg_review_row = $resolved_review_map[(int) ($pr_item_row['id'] ?? 0)] ?? null; ?>
                                <?php
                                $recommended_vendor_name = '';
                                $recommended_offer = '';
                                $recommended_unit_price = null;
                                $recommended_total_price = null;
                                $recommended_source = '';
                                if (!empty($twg_review_row) && (int) ($twg_review_row->recommended_quotation_item_id ?? 0) > 0) {
                                    foreach ($saved_quotation_rows as $recommended_quotation_row) {
                                        $recommended_quotation_id = (int) ($recommended_quotation_row->id ?? 0);
                                        if ($recommended_quotation_id <= 0) {
                                            continue;
                                        }
                                        foreach (($quotation_items_map[$recommended_quotation_id] ?? []) as $recommended_item_row) {
                                            if ((int) ($recommended_item_row->id ?? 0) !== (int) ($twg_review_row->recommended_quotation_item_id ?? 0)) {
                                                continue;
                                            }
                                            $recommended_vendor_name = (string) ($recommended_quotation_row->company_name ?? 'Recommended Vendor');
                                            $recommended_offer = trim((string) ($recommended_item_row->bidder_brand_model ?? $recommended_item_row->offer_description ?? ''));
                                            $recommended_unit_price = (float) ($recommended_item_row->unit_price ?? 0);
                                            $recommended_total_price = (float) ($recommended_item_row->total_price ?? 0);
                                            $recommended_source = (string) ($recommended_quotation_row->source_channel ?? '');
                                            break 2;
                                        }
                                    }
                                }
                                ?>
                                <tr>
                                    <td class="compare-pr-cell"><?php echo (int) ($pr_item_row['row_number'] ?? 0); ?></td>
                                    <td class="compare-pr-cell"><?php echo number_format((float) ($pr_item_row['quantity'] ?? 0), 2); ?></td>
                                    <td class="compare-pr-cell"><?php echo htmlspecialchars($pr_item_row['unit'] ?? ''); ?></td>
                                    <td class="compare-pr-cell"><strong><?php echo htmlspecialchars($pr_item_row['item_name'] ?? ''); ?></strong><div class="text-muted"><?php echo nl2br(htmlspecialchars($pr_item_row['description'] ?? '')); ?></div></td>
                                    <?php foreach ($saved_quotation_rows as $quotation_index => $quotation): ?>
                                        <?php $palette = $vendor_header_palettes[$quotation_index % count($vendor_header_palettes)]; ?>
                                        <?php $matched_item = null; foreach (($quotation_items_map[(int) ($quotation->id ?? 0)] ?? []) as $quotation_item) { if ((int) ($quotation_item->pr_item_id ?? 0) === (int) ($pr_item_row['id'] ?? 0)) { $matched_item = $quotation_item; break; } } ?>
                                        <?php
                                        $is_recommended_item = !empty($twg_review_row)
                                            && (int) ($twg_review_row->quotation_id ?? 0) === (int) ($quotation->id ?? 0)
                                            && !empty($matched_item)
                                            && (int) ($matched_item->id ?? 0) === (int) ($twg_review_row->recommended_quotation_item_id ?? 0);
                                        $modal_vendor_cell_style = $is_recommended_item ? 'background:#fff8d9;' : 'background:#fff;';
                                        ?>
                                        <td class="compare-vendor-cell <?php echo $is_recommended_item ? 'compare-recommended-column' : ''; ?>" style="<?php echo $modal_vendor_cell_style; ?>"><?php echo $matched_item ? nl2br(htmlspecialchars($matched_item->bidder_brand_model ?? $matched_item->offer_description ?? '')) : '<span class="rfq-bac-review-empty">No offer</span>'; ?></td>
                                        <td class="text-right compare-vendor-cell rfq-amount-cell <?php echo $is_recommended_item ? 'compare-recommended-column' : ''; ?>" style="<?php echo $modal_vendor_cell_style; ?>"><?php echo $matched_item ? pr_format_money($matched_item->unit_price ?? 0) : '—'; ?></td>
                                        <td class="text-right compare-vendor-cell compare-total-cost rfq-amount-cell <?php echo $is_recommended_item ? 'compare-recommended-column' : ''; ?>" style="<?php echo $modal_vendor_cell_style; ?>"><?php echo $matched_item ? pr_format_money($matched_item->total_price ?? 0) : '—'; ?></td>
                                        <td class="compare-vendor-cell <?php echo $is_recommended_item ? 'compare-recommended-column' : ''; ?>" style="<?php echo $modal_vendor_cell_style; ?>"><?php echo htmlspecialchars($quotation->source_channel ?: 'Not provided'); ?></td>
                                    <?php endforeach; ?>
                                    <td class="compare-recommendation-cell">
                                        <?php if ($recommended_vendor_name !== ''): ?>
                                            <div class="compare-recommendation-vendor"><?php echo htmlspecialchars($recommended_vendor_name); ?></div>
                                            <div class="compare-recommendation-price rfq-amount-cell">Unit: <?php echo pr_format_money($recommended_unit_price ?? 0); ?> | Total: <?php echo pr_format_money($recommended_total_price ?? 0); ?></div>
                                            <div class="compare-recommendation-notes"><strong>Source:</strong> <?php echo htmlspecialchars($recommended_source !== '' ? $recommended_source : 'Not provided'); ?></div>
                                            <?php if ($recommended_offer !== ''): ?>
                                                <div class="compare-recommendation-notes"><strong>Offer:</strong> <?php echo nl2br(htmlspecialchars($recommended_offer)); ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($twg_review_row->recommendation_remarks)): ?>
                                                <div class="compare-recommendation-notes"><strong><?php echo htmlspecialchars($evaluation_source === 'buyers_clerk' ? ($rfq_processor_label . ' Remarks:') : 'Technical Working Group Remarks:'); ?></strong><br><?php echo nl2br(htmlspecialchars($twg_review_row->recommendation_remarks)); ?></div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">No marked recommendation yet.</span>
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
<?php if ($can_manage_rfq_bac_acknowledgement): ?>
<div class="modal fade" id="rfqBacVendorReviewModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="width:96%;max-width:1500px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title"><?php echo htmlspecialchars($rfq_modal_bac_vendor_review_acknowledgement); ?></h4>
            </div>
            <div class="modal-body rfq-bac-review-modal-body">
                <div class="rfq-bac-review-shell" style="border:0; border-radius:0;">
                    <div class="rfq-bac-review-header">
                        <strong><i class="fa fa-gavel"></i> <?php echo htmlspecialchars($rfq_modal_bac_vendor_review_acknowledgement); ?></strong>
                        <div class="text-muted" style="margin-top:4px;">Each vendor tab shows the PR items beside that vendor's offered items so BAC can review, inspect attachments, and acknowledge quotations from one place.</div>
                    </div>
                    <?php if (!empty($bac_vendor_tab_rows)): ?>
                        <ul class="nav nav-tabs rfq-bac-review-tabs" role="tablist">
                            <?php foreach ($bac_vendor_tab_rows as $vendor_tab_index => $vendor_tab_row): ?>
                                <?php $vendor_tab_quotation = $vendor_tab_row['quotation']; ?>
                                <li role="presentation" class="<?php echo $vendor_tab_index === 0 ? 'active' : ''; ?>">
                                    <a href="#<?php echo htmlspecialchars($vendor_tab_row['tab_id']); ?>" data-toggle="tab">
                                        <span class="rfq-bac-tab-card-name"><?php echo htmlspecialchars($vendor_tab_quotation->company_name ?? 'Vendor'); ?></span>
                                        <span class="rfq-bac-tab-card-meta">
                                            <span class="rfq-bac-tab-card-badge <?php echo !empty($vendor_tab_quotation->bac_acknowledged) ? 'is-success' : ''; ?>">
                                                <i class="fa <?php echo !empty($vendor_tab_quotation->bac_acknowledged) ? 'fa-check-circle' : 'fa-clock-o'; ?>"></i>
                                                <?php echo !empty($vendor_tab_quotation->bac_acknowledged) ? 'Acknowledged' : 'Pending Review'; ?>
                                            </span>
                                            <span class="rfq-bac-tab-card-badge is-muted">
                                                <i class="fa fa-link"></i>
                                                <?php echo htmlspecialchars($vendor_tab_quotation->source_channel ?: 'No source'); ?>
                                            </span>
                                        </span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="tab-content">
                            <?php foreach ($bac_vendor_tab_rows as $vendor_tab_index => $vendor_tab_row): ?>
                                <?php $vendor_quotation = $vendor_tab_row['quotation']; ?>
                                <?php $vendor_palette = $vendor_tab_row['palette']; ?>
                                <div role="tabpanel" class="tab-pane <?php echo $vendor_tab_index === 0 ? 'active ' : ''; ?>rfq-bac-review-pane" id="<?php echo htmlspecialchars($vendor_tab_row['tab_id']); ?>">
                                    <div class="rfq-bac-vendor-hero" style="background: linear-gradient(135deg, <?php echo $vendor_palette['header']; ?> 0%, <?php echo $vendor_palette['header']; ?>cc 100%);">
                                        <h5><?php echo htmlspecialchars($vendor_quotation->company_name ?? 'Vendor'); ?></h5>
                                        <p>Review this participating vendor's quotation details, supporting files, and BAC acknowledgement state before continuing with abstract approval.</p>
                                        <div class="rfq-bac-vendor-hero-meta">
                                            <span>Source: <?php echo htmlspecialchars($vendor_quotation->source_channel ?: 'Not provided'); ?></span>
                                            <span>Quoted At: <?php echo !empty($vendor_quotation->quoted_at) ? htmlspecialchars(date('M d, Y h:i A', strtotime($vendor_quotation->quoted_at))) : 'Not provided'; ?></span>
                                            <span>Status: <?php echo !empty($vendor_quotation->bac_acknowledged) ? 'Acknowledged' : 'Pending BAC acknowledgement'; ?></span>
                                        </div>
                                    </div>
                                    <div class="table-responsive">
                                        <table class="table table-bordered rfq-bac-review-table">
                                            <thead>
                                                <tr>
                                                    <th style="width:72px;">Item No.</th>
                                                    <th style="width:34%;">PR / Request for Quotation Item</th>
                                                    <th style="width:34%;">Vendor Item Offered</th>
                                                    <th style="width:120px;">Unit Price</th>
                                                    <th style="width:130px;">Total Cost</th>
                                                    <th style="width:20%;">Remarks</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($vendor_tab_row['rows'] as $vendor_item_row): ?>
                                                    <?php $vendor_item = $vendor_item_row['quotation_item']; ?>
                                                    <tr>
                                                        <td><?php echo (int) ($vendor_item_row['pr_item']['row_number'] ?? 0); ?></td>
                                                        <td>
                                                            <strong><?php echo htmlspecialchars($vendor_item_row['pr_item']['item_name'] ?? ''); ?></strong>
                                                            <div class="text-muted" style="margin-top:4px;"><?php echo number_format((float) ($vendor_item_row['pr_item']['quantity'] ?? 0), 2); ?> <?php echo htmlspecialchars($vendor_item_row['pr_item']['unit'] ?? ''); ?></div>
                                                            <div class="rfq-recommended-vendor-notes" style="margin-top:6px;"><?php echo nl2br(htmlspecialchars($vendor_item_row['pr_item']['description'] ?? '')); ?></div>
                                                        </td>
                                                        <td style="background: <?php echo $vendor_palette['body']; ?>;">
                                                            <?php if ($vendor_item): ?>
                                                                <div class="rfq-recommended-vendor-offer"><?php echo nl2br(htmlspecialchars($vendor_item->bidder_brand_model ?? $vendor_item->offer_description ?? '')); ?></div>
                                                            <?php else: ?>
                                                                <div class="rfq-bac-review-empty">No offer saved for this PR item.</div>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td class="text-right rfq-amount-cell" style="background: <?php echo $vendor_palette['body']; ?>;"><?php echo $vendor_item ? pr_format_money($vendor_item->unit_price ?? 0) : '—'; ?></td>
                                                        <td class="text-right compare-total-cost rfq-amount-cell" style="background: <?php echo $vendor_palette['body']; ?>;"><?php echo $vendor_item ? pr_format_money($vendor_item->total_price ?? 0) : '—'; ?></td>
                                                        <td><?php echo $vendor_item ? nl2br(htmlspecialchars($vendor_item->item_remarks ?? '')) : '<span class="rfq-bac-review-empty">No remarks.</span>'; ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php if ($is_buyer_role && $philgeps_deadline_passed && !$signature_completed): ?>
                                        <div class="alert alert-info" style="margin-bottom:12px;">
                                            Buyer-side amount masking is now lifted because the <strong>PhilGEPS Posting Deadline</strong> has already passed, even though the full abstract signature chain is not yet complete.
                                        </div>
                                    <?php endif; ?>
                                    <div style="margin-top:14px;">
                                        <strong><i class="fa fa-paperclip"></i> Supplier Quotation Attachments</strong>
                                        <div class="rfq-recommended-vendor-attachments" style="margin-top:8px;">
                                            <?php if (!empty($vendor_tab_row['attachments'])): ?>
                                                <?php foreach ($vendor_tab_row['attachments'] as $attachment): ?>
                                                    <?php $attachment_url = ($attachment->attachment_type ?? 'file') === 'url' ? ($attachment->source_url ?? '') : site_url($attachment->file_path); ?>
                                                    <button type="button" class="btn btn-default btn-xs btn-open-attachment-modal" data-url="<?php echo htmlspecialchars($attachment_url); ?>" data-title="<?php echo htmlspecialchars($attachment->file_name ?? 'Quotation Attachment'); ?>">
                                                        <i class="fa <?php echo ($attachment->attachment_type ?? 'file') === 'url' ? 'fa-link' : 'fa-paperclip'; ?>"></i> <?php echo htmlspecialchars($attachment->file_name ?? 'Attachment'); ?>
                                                    </button>
                                                <?php endforeach; ?>
                                            <?php else: ?>
                                                <div class="rfq-bac-review-empty" style="margin-top:8px;">No quotation attachments uploaded for this vendor yet.</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <div class="rfq-bac-review-actions">
                                        <?php if (!empty($vendor_quotation->bac_acknowledged)): ?>
                                            <button type="submit" class="btn btn-warning btn-rfq-action" data-tab="signature" data-action="revoke_bac_quotation_acknowledgement" data-quotation-id="<?php echo (int) ($vendor_quotation->id ?? 0); ?>">
                                                <i class="fa fa-undo"></i> <?php echo htmlspecialchars($rfq_button_revoke_bac_acknowledgement); ?>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-success btn-rfq-action" data-tab="signature" data-action="acknowledge_bac_quotation" data-quotation-id="<?php echo (int) ($vendor_quotation->id ?? 0); ?>">
                                                <i class="fa fa-check"></i> <?php echo htmlspecialchars($rfq_button_acknowledge_vendor_quotation); ?>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!empty($vendor_quotation->bac_acknowledged_by_name) || !empty($vendor_quotation->bac_acknowledged_at)): ?>
                                            <span class="text-muted" style="align-self:center;">
                                                <?php echo !empty($vendor_quotation->bac_acknowledged_by_name) ? htmlspecialchars($vendor_quotation->bac_acknowledged_by_name) : 'BAC'; ?>
                                                <?php if (!empty($vendor_quotation->bac_acknowledged_at)): ?>
                                                    | <?php echo htmlspecialchars(date('M d, Y h:i A', strtotime($vendor_quotation->bac_acknowledged_at))); ?>
                                                <?php endif; ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="rfq-bac-review-pane">
                            <div class="alert alert-warning" style="margin-bottom:0;">No participating vendor quotations are available for BAC review yet.</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<div class="modal fade" id="rfqActionConfirmModal" tabindex="-1">
    <div class="modal-dialog modal-lg" style="max-width:760px;">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title" id="rfqActionConfirmTitle">Confirm Action</h4>
            </div>
            <div class="modal-body">
                <div id="rfqActionConfirmBody"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="rfqActionConfirmProceed">Proceed</button>
                <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script type="application/json" id="rfqVendorDirectoryJson"><?php echo json_encode($vendor_directory); ?></script>
<script type="application/json" id="rfqPrItemsJson"><?php echo json_encode($pr_item_rows); ?></script>
<script type="application/json" id="rfqRespondedVendorsJson"><?php echo json_encode($quotation_vendor_options); ?></script>
<script type="application/json" id="rfqVendorDocumentCatalogMapJson"><?php echo json_encode(array_map(function ($documentRows) {
    return array_map(function ($document) {
        $file_path = (string) ($document->file_path ?? '');
        return [
            'id' => (int) ($document->id ?? 0),
            'document_name' => (string) ($document->document_name ?? 'Document'),
            'file_url' => $file_path !== '' ? site_url($file_path) : '',
            'file_extension' => strtolower(pathinfo($file_path, PATHINFO_EXTENSION)),
            'registration_date' => (string) ($document->registration_date ?? ''),
            'expiration_date' => (string) ($document->expiration_date ?? ''),
            'status_text' => (string) ($document->status_text ?? ''),
            'status_message' => (string) ($document->status_message ?? ''),
        ];
    }, $documentRows ?? []);
}, $vendor_document_catalog_map ?? [])); ?></script>
<script type="application/json" id="rfqVendorRequirementDocumentMapJson"><?php echo json_encode(array_map(function ($requirementMap) {
    $rows = [];
    foreach (($requirementMap ?? []) as $requirement_id => $document) {
        $file_path = (string) ($document->file_path ?? '');
        $rows[(int) $requirement_id] = [
            'id' => (int) ($document->id ?? 0),
            'document_name' => (string) ($document->document_name ?? 'Document'),
            'file_url' => $file_path !== '' ? site_url($file_path) : '',
            'file_extension' => strtolower(pathinfo($file_path, PATHINFO_EXTENSION)),
            'registration_date' => (string) ($document->registration_date ?? ''),
            'expiration_date' => (string) ($document->expiration_date ?? ''),
            'status_text' => (string) ($document->status_text ?? ''),
            'status_message' => (string) ($document->status_message ?? ''),
        ];
    }
    return $rows;
}, $vendor_requirement_document_map ?? [])); ?></script>
<?php init_tail(); ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var vendorDirectory = JSON.parse(document.getElementById('rfqVendorDirectoryJson').textContent || '[]');
    var prItems = JSON.parse(document.getElementById('rfqPrItemsJson').textContent || '[]');
    var respondedVendors = JSON.parse(document.getElementById('rfqRespondedVendorsJson').textContent || '[]');
    var vendorDocumentCatalogMap = JSON.parse(document.getElementById('rfqVendorDocumentCatalogMapJson').textContent || '{}');
    var vendorRequirementDocumentMap = JSON.parse(document.getElementById('rfqVendorRequirementDocumentMapJson').textContent || '{}');
    var quotationCards = document.getElementById('rfq-quotation-cards');
    var addQuotationButton = document.getElementById('btn-add-quotation-card');
    var rfqTabInput = document.getElementById('rfq-tab-input');
    var rfqActionInput = document.getElementById('rfq-action-input');
    var rfqActionConfirmModal = window.jQuery ? jQuery('#rfqActionConfirmModal') : null;
    var rfqActionConfirmTitle = document.getElementById('rfqActionConfirmTitle');
    var rfqActionConfirmBody = document.getElementById('rfqActionConfirmBody');
    var rfqActionConfirmProceed = document.getElementById('rfqActionConfirmProceed');
    var twgRequestExists = <?php echo $twg_request_exists ? 'true' : 'false'; ?>;
    var pendingActionConfirmation = null;

    function submitDocumentSignature(button) {
        if (!button) {
            return;
        }
        var prId = button.getAttribute('data-pr-id');
        var documentType = button.getAttribute('data-document-type');
        button.disabled = true;
        $.post('<?php echo admin_url('procurement_request/purchase_request/sign_document/'); ?>' + prId + '/' + documentType, {
            <?php echo json_encode($this->security->get_csrf_token_name()); ?>: <?php echo json_encode($this->security->get_csrf_hash()); ?>
        }).done(function (response) {
            var data = typeof response === 'string' ? JSON.parse(response) : response;
            alert(data.message || 'Signature recorded.');
            if (data.success) { window.location.reload(); }
        }).fail(function () {
            alert('Unable to record the signature right now.');
        }).always(function () {
            button.disabled = false;
        });
    }

    document.querySelectorAll('.rfq-tab-pane input, .rfq-tab-pane select, .rfq-tab-pane textarea').forEach(function (field) {
        field.dataset.rfqLocked = field.disabled ? '1' : '0';
    });

    function syncActiveTabFormScope(activePaneSelector) {
        document.querySelectorAll('.rfq-tab-pane').forEach(function (pane) {
            var isActive = activePaneSelector
                ? ('#' + pane.id) === activePaneSelector
                : pane.classList.contains('active');

            pane.querySelectorAll('input, select, textarea').forEach(function (field) {
                if ((field.type || '').toLowerCase() === 'hidden') {
                    return;
                }

                if (isActive) {
                    field.disabled = field.dataset.rfqLocked === '1';
                    if (field.dataset.rfqRequired === '1') {
                        field.required = true;
                    }
                } else {
                    field.dataset.rfqRequired = field.required ? '1' : (field.dataset.rfqRequired || '0');
                    field.required = false;
                    field.disabled = true;
                }
            });
        });
    }

    function moneyValue(value) {
        var parsed = parseFloat(value || 0);
        return isNaN(parsed) ? 0 : parsed;
    }

    function escapeHtml(value) {
        return String(value || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    var rfqVendorRequirements = <?php echo json_encode(array_map(function ($requirement) {
        return [
            'id' => (int) ($requirement->id ?? 0),
            'requirement_text' => (string) ($requirement->requirement_text ?? ''),
            'document_code' => (string) ($requirement->document_code ?? ''),
            'requires_registration_date' => !empty($requirement->requires_registration_date) ? 1 : 0,
            'requires_expiration_date' => !empty($requirement->requires_expiration_date) ? 1 : 0,
        ];
    }, $rfq_vendor_document_requirements ?? [])); ?>;
    var vendorRequirementStatusDirectory = <?php echo json_encode($vendor_requirement_status_directory ?? []); ?>;
    var vendorDocumentVersionOptionsMap = <?php echo json_encode($vendor_document_version_options_map ?? []); ?>;
    var vendorCreateBaseUrl = <?php echo json_encode($vendor_create_base_url); ?>;
    var vendorDocumentsBaseUrl = <?php echo json_encode($vendor_documents_base_url); ?>;
    var rfqServedReturnUrl = <?php echo json_encode($rfq_served_return_url); ?>;
    var rfqProcurementModeId = <?php echo (int) $rfq_procurement_mode_id; ?>;
    var rfqCurrentPrId = <?php echo (int) ($pr->id ?? 0); ?>;
    var rfqButtonRemoveLabel = <?php echo json_encode($rfq_button_remove); ?>;
    var rfqButtonRegisterNewVendorLabel = <?php echo json_encode($rfq_button_register_new_vendor); ?>;
    var rfqButtonManageVendorDocumentsLabel = <?php echo json_encode($rfq_button_manage_vendor_documents); ?>;

    function getRequirementStatusLabel(status) {
        status = String(status || 'missing');
        if (status === 'valid') { return 'label-success'; }
        if (status === 'expired') { return 'label-warning'; }
        return 'label-default';
    }

    function rfqPaneSelectorForTab(tab) {
        return '#tab-rfq-' + String(tab || '').replace(/_/g, '-');
    }

    function submitRfqAction(tab, action) {
        rfqTabInput.value = tab;
        rfqActionInput.value = action;
        var lowAbcTwgInput = document.getElementById('confirm-low-abc-twg-input');
        if (lowAbcTwgInput) {
            lowAbcTwgInput.value = action === 'request_twg_review' && <?php echo (float) ($pr->abc_amount ?? 0); ?> < 200000 ? '1' : '0';
        }
        syncActiveTabFormScope(rfqPaneSelectorForTab(tab));
        var form = rfqTabInput.form;
        if (form) {
            form.submit();
        }
    }

    function openRfqActionConfirmModal(config) {
        pendingActionConfirmation = config || null;
        if (rfqActionConfirmTitle) {
            rfqActionConfirmTitle.textContent = (config && config.title) ? config.title : 'Confirm Action';
        }
        if (rfqActionConfirmBody) {
            rfqActionConfirmBody.innerHTML = (config && config.bodyHtml) ? config.bodyHtml : '';
        }
        if (rfqActionConfirmProceed) {
            rfqActionConfirmProceed.textContent = (config && config.proceedLabel) ? config.proceedLabel : 'Proceed';
            rfqActionConfirmProceed.className = 'btn ' + ((config && config.proceedClass) ? config.proceedClass : 'btn-primary');
        }
        if (rfqActionConfirmModal) {
            rfqActionConfirmModal.modal('show');
        }
    }

    if (rfqActionConfirmProceed) {
        rfqActionConfirmProceed.addEventListener('click', function () {
            if (!pendingActionConfirmation) {
                return;
            }
            var config = pendingActionConfirmation;
            pendingActionConfirmation = null;
            if (rfqActionConfirmModal) {
                rfqActionConfirmModal.modal('hide');
            }
            if (config.kind === 'sign_document') {
                submitDocumentSignature(config.button);
                return;
            }
            submitRfqAction(config.tab, config.action);
        });
    }

    document.querySelectorAll('.btn-rfq-action').forEach(function (button) {
        button.addEventListener('click', function (event) {
            var tab = this.getAttribute('data-tab') || 'draft';
            var action = this.getAttribute('data-action') || 'save_draft';
            var quotationIdInput = document.getElementById('rfq-quotation-id-input');
            if (quotationIdInput) {
                quotationIdInput.value = this.getAttribute('data-quotation-id') || '';
            }
            event.preventDefault();
            if (this.classList.contains('btn-finalize-twg-review')) {
                openRfqActionConfirmModal({
                    tab: tab,
                    action: action,
                    title: 'Confirm Technical Working Group Review Finalization',
                    proceedLabel: 'Finalize and Lock Review',
                    proceedClass: 'btn-success',
                    bodyHtml: '<p>You are about to finalize and lock the Technical Working Group review for this RFQ.</p>'
                        + '<p>Once confirmed, the Technical Working Group review page will no longer be editable and the recorded recommendation will become the basis for the next Procurement Approval Request stage.</p>'
                        + '<p>The Procurement Approval Request will then move forward from the canvass and quotation review portion to <strong>Winning Supplier / Award Tagging and Requestor Confirmation</strong>.</p>'
                        + '<div class="alert alert-warning" style="margin-bottom:0;">Proceed only when the Technical Working Group recommendation and attachments are complete and final.</div>'
                });
                return;
            }
            if (this.classList.contains('btn-retract-twg-review')) {
                openRfqActionConfirmModal({
                    tab: tab,
                    action: action,
                    title: 'Retract Finalized Technical Working Group Review',
                    proceedLabel: 'Retract and Reopen',
                    proceedClass: 'btn-danger',
                    bodyHtml: '<p>You are about to retract the finalized Technical Working Group review for this RFQ.</p>'
                        + '<p>This will reopen the supplier quotations, remove the finalized Technical Working Group lock, and return the RFQ to a change state so you can request Technical Working Group review again.</p>'
                        + '<p>After confirmation, you will be redirected to <strong>Supplier Quotations</strong> and the <strong>Request for Technical Working Group Review</strong> button will be available again after you save any needed quotation updates.</p>'
                        + '<div class="alert alert-warning" style="margin-bottom:0;">Proceed only if the current finalized recommendation must be withdrawn and replaced with a new Technical Working Group review cycle.</div>'
                });
                return;
            }
            if (this.classList.contains('btn-unlock-quotations')) {
                if (!confirm('Unlock the supplier quotations for changes? This will reopen the quotation tab, clear the active TWG acceptance, and require a new TWG review request after the quotation data is updated.')) {
                    return;
                }
            }
            if (this.classList.contains('btn-request-twg-review') && this.hasAttribute('disabled')) {
                alert('Select the required TWG user in RFQ Preparation before requesting TWG review.');
                return;
            }
            if (tab === 'served' && action !== 'toggle_philgeps_manual_on' && action !== 'toggle_philgeps_manual_off') {
                if (highlightDuplicateRecipientCards()) {
                    alert('Duplicate vendor entry detected in RFQ Served Status. Please remove or change the duplicate vendor before saving or marking as served.');
                    return;
                }
            }
            if (tab === 'quotations' && action !== 'toggle_canvass_manual_on' && action !== 'toggle_canvass_manual_off') {
                if (!hasValidQuotationSubmission(action)) {
                    return;
                }
            }
            if (tab === 'quotations' && action === 'save_quotations') {
                openRfqActionConfirmModal({
                    tab: tab,
                    action: action,
                    title: 'Confirm Vendor Quotation Save',
                    proceedLabel: 'Save Vendor Quotations',
                    proceedClass: 'btn-primary',
                    bodyHtml: '<p>You are about to save the registered vendor quotations for this RFQ.</p>'
                        + '<p>Use this when the vendor assignments, quotation details, attachments, and price entries are ready to be stored without submitting the RFQ to Technical Working Group review yet.</p>'
                        + '<div class="alert alert-info" style="margin-bottom:0;">You can still return and continue editing these vendor quotations later until the RFQ is formally submitted for review.</div>'
                });
                return;
            }
            if (tab === 'quotations' && action === 'request_twg_review') {
                var lowAbcBody = <?php echo (float) ($pr->abc_amount ?? 0); ?> < 200000 && <?php echo !empty($twg_selected_ids) ? 'true' : 'false'; ?>;
                openRfqActionConfirmModal({
                    tab: tab,
                    action: action,
                    title: 'Confirm Technical Working Group Review Request',
                    proceedLabel: 'Submit Review Request',
                    proceedClass: 'btn-warning',
                    bodyHtml: (lowAbcBody ? '<p><strong>ABC is below 200,000.</strong> TWG review is optional, so this extra review step needs your confirmation.</p>' : '')
                        + '<p>The supplier quotations encoded in this tab will no longer be editable once this request is submitted.</p>'
                        + '<p>The next step will depend on the Technical Working Group response. The RFQ cannot proceed further until the TWG team completes its review activity.</p>'
                        + '<p>You may only monitor the review progress and resulting recommendation from the <strong>Comparison Review Result</strong> tab while the request is in process.</p>'
                        + '<div class="alert alert-warning" style="margin-bottom:0;">Proceed only when the supplier quotations are final and ready for Technical Working Group evaluation.</div>'
                });
                return;
            }
            if (tab === 'quotations' && action === 'toggle_canvass_manual_on') {
                openRfqActionConfirmModal({
                    tab: tab,
                    action: action,
                    title: 'Confirm Canvass Completion',
                    proceedLabel: 'Mark Canvass Complete',
                    proceedClass: 'btn-success',
                    bodyHtml: twgRequestExists
                        ? '<p>A Technical Working Group review request already exists for this RFQ.</p>'
                            + '<p>If you continue, any TWG review request that has already been processed will be disregarded and pulled out from the active flow so this canvass completion can proceed.</p>'
                            + '<p>Use this only when you intentionally want to continue without the existing TWG-requested review path.</p>'
                            + '<div class="alert alert-warning" style="margin-bottom:0;">Confirm only if you are sure the current action should override the previously requested Technical Working Group review.</div>'
                        : '<p>You are about to mark the <?php echo addslashes(htmlspecialchars($rfq_processor_label)); ?> canvass as complete.</p>'
                            + '<div class="alert alert-warning" style="margin-bottom:0;">Confirm only if you are sure this action is final.</div>'
                });
                return;
            }
            submitRfqAction(tab, action);
        });
    });

    function getFirstAccessibleTabHref() {
        var firstAccessibleTab = document.querySelector('.nav-tabs a[data-toggle="tab"][data-accessible="1"]');
        return firstAccessibleTab ? firstAccessibleTab.getAttribute('href') : '#tab-rfq-draft';
    }

    function resolveAllowedTabHref(requestedHref) {
        if (requestedHref) {
            var requestedTab = document.querySelector('.nav-tabs a[href="' + requestedHref + '"]');
            if (requestedTab && requestedTab.getAttribute('data-accessible') === '1') {
                return requestedHref;
            }
        }
        return getFirstAccessibleTabHref();
    }

    if (window.jQuery) {
        jQuery('.nav-tabs li.rfq-tab-locked a').css('cursor', 'not-allowed');
        jQuery('.nav-tabs a[data-accessible="0"]').on('click', function (event) {
            event.preventDefault();
            return false;
        });
        jQuery('.nav-tabs a').on('shown.bs.tab', function (event) {
            if (event.target && event.target.getAttribute('href')) {
                var targetHref = event.target.getAttribute('href');
                window.location.hash = targetHref;
                syncActiveTabFormScope(targetHref);
            }
        });
        var initialTabHref = resolveAllowedTabHref(window.location.hash);
        var initialTab = document.querySelector('.nav-tabs a[href="' + initialTabHref + '"]');
        if (initialTab) {
            if (window.location.hash !== initialTabHref) {
                if (window.history && typeof window.history.replaceState === 'function') {
                    window.history.replaceState(null, document.title, window.location.pathname + window.location.search + initialTabHref);
                } else {
                    window.location.hash = initialTabHref;
                }
            }
            jQuery(initialTab).tab('show');
        }
    }

    syncActiveTabFormScope(resolveAllowedTabHref(window.location.hash));

    function populateRecipientFromVendor(card, vendorId) {
        var selectedVendor = vendorDirectory.find(function (vendor) {
            return Number(vendor.id) === Number(vendorId || 0);
        });
        if (!selectedVendor || !card) {
            return;
        }
        var companyInput = card.querySelector('input[name*="recipient_company_name"]');
        var addressInput = card.querySelector('textarea[name*="recipient_address"]');
        var tinInput = card.querySelector('input[name*="recipient_tin"]');
        var contactInput = card.querySelector('input[name*="recipient_contact_number"]');
        var emailInput = card.querySelector('input[name*="recipient_email"]');
        var serviceChannelInput = card.querySelector('input[name*="recipient_service_channel"]');
        if (companyInput) { companyInput.value = selectedVendor.company_name || ''; }
        if (addressInput) { addressInput.value = selectedVendor.address || ''; }
        if (tinInput) { tinInput.value = selectedVendor.tin || ''; }
        if (contactInput) { contactInput.value = selectedVendor.contact_number || ''; }
        if (emailInput) { emailInput.value = selectedVendor.email || ''; }
        if (serviceChannelInput) { serviceChannelInput.value = selectedVendor.service_channel || ''; }
        refreshRecipientCardSummary(card);
        refreshRecipientRegistryActions(card);
    }

    function refreshRecipientCardSummary(card) {
        if (!card) {
            return;
        }
        var title = card.querySelector('.rfq-recipient-card-header strong');
        var meta = card.querySelector('.rfq-recipient-card-header .text-muted');
        var companyInput = card.querySelector('input[name*="recipient_company_name"]');
        var emailInput = card.querySelector('input[name*="recipient_email"]');
        var servedInput = card.querySelector('input[name*="recipient_served_at"]');
        if (title) {
            title.textContent = (companyInput && companyInput.value.trim() !== '') ? companyInput.value.trim() : 'New Vendor Served';
        }
        if (meta) {
            var metaText = (emailInput && emailInput.value.trim() !== '') ? emailInput.value.trim() : 'No email';
            if (servedInput && servedInput.value) {
                metaText += ' | Served ' + servedInput.value.replace('T', ' ');
            }
            meta.textContent = metaText;
        }
    }

    function buildRecipientVendorCreateUrl(companyName) {
        var query = [
            'return_url=' + encodeURIComponent(rfqServedReturnUrl),
            'pr_id=' + encodeURIComponent(String(rfqCurrentPrId || 0)),
            'next_action=documents'
        ];
        if (Number(rfqProcurementModeId || 0) > 0) {
            query.push('mode_of_procurement_id=' + encodeURIComponent(String(rfqProcurementModeId)));
        }
        if (String(companyName || '').trim() !== '') {
            query.push('prefill_company_name=' + encodeURIComponent(String(companyName).trim()));
        }
        return vendorCreateBaseUrl + '?' + query.join('&');
    }

    function buildRecipientVendorDocumentsUrl(vendorId) {
        vendorId = Number(vendorId || 0);
        if (vendorId <= 0) {
            return '#';
        }
        var query = [
            'return_url=' + encodeURIComponent(rfqServedReturnUrl),
            'pr_id=' + encodeURIComponent(String(rfqCurrentPrId || 0))
        ];
        if (Number(rfqProcurementModeId || 0) > 0) {
            query.push('mode_of_procurement_id=' + encodeURIComponent(String(rfqProcurementModeId)));
        }
        return vendorDocumentsBaseUrl + vendorId + '?' + query.join('&');
    }

    function refreshRecipientRegistryActions(card) {
        if (!card) {
            return;
        }
        var vendorSelect = card.querySelector('.recipient-vendor-select');
        var companyInput = card.querySelector('.recipient-company-name');
        var createButton = card.querySelector('.btn-register-recipient-vendor');
        var docsButton = card.querySelector('.btn-manage-recipient-vendor-documents');
        var selectedVendorId = Number(vendorSelect ? (vendorSelect.value || 0) : 0);
        var companyName = companyInput ? companyInput.value : '';

        if (createButton) {
            createButton.setAttribute('href', buildRecipientVendorCreateUrl(companyName));
        }
        if (docsButton) {
            if (selectedVendorId > 0) {
                docsButton.setAttribute('href', buildRecipientVendorDocumentsUrl(selectedVendorId));
                docsButton.classList.remove('disabled');
                docsButton.removeAttribute('aria-disabled');
            } else {
                docsButton.setAttribute('href', '#');
                docsButton.classList.add('disabled');
                docsButton.setAttribute('aria-disabled', 'true');
            }
        }
    }

    function updateServedTabCount() {
        var countNode = document.getElementById('rfq-served-tab-count');
        if (!countNode) {
            return;
        }
        var servedCount = getRecipientCards().length;
        countNode.textContent = String(servedCount);
    }

    function getRecipientCards() {
        var wrap = document.getElementById('rfq-recipient-list');
        return wrap ? Array.prototype.slice.call(wrap.querySelectorAll('.rfq-recipient-card')) : [];
    }

    function highlightDuplicateRecipientCards() {
        var vendorMap = {};
        getRecipientCards().forEach(function (card) {
            var select = card.querySelector('.recipient-vendor-select');
            var vendorId = Number(select ? (select.value || 0) : 0);
            if (vendorId <= 0) {
                return;
            }
            vendorMap[vendorId] = vendorMap[vendorId] || [];
            vendorMap[vendorId].push(card);
        });

        var hasDuplicates = false;
        getRecipientCards().forEach(function (card) {
            card.classList.remove('rfq-duplicate-entry');
            var warning = card.querySelector('.rfq-duplicate-warning');
            if (warning) {
                warning.remove();
            }
        });

        Object.keys(vendorMap).forEach(function (vendorId) {
            if ((vendorMap[vendorId] || []).length > 1) {
                hasDuplicates = true;
                vendorMap[vendorId].forEach(function (card) {
                    card.classList.add('rfq-duplicate-entry');
                    var body = card.querySelector('.rfq-recipient-card-body');
                    if (body && !body.querySelector('.rfq-duplicate-warning')) {
                        body.insertAdjacentHTML('beforeend', '<div class="rfq-duplicate-warning"><i class="fa fa-warning"></i> Duplicate vendor entry detected. Remove or change this vendor before saving.</div>');
                    }
                });
            }
        });

        return hasDuplicates;
    }

    function updateQuotationTotals(card) {
        var total = 0;
        card.querySelectorAll('tbody tr').forEach(function (row) {
            var qtyInput = row.querySelector('input[type="hidden"][name*="quotation_item_quantity"]');
            var qty = moneyValue(qtyInput ? qtyInput.value : 0);
            var unitPriceInput = row.querySelector('.quotation-item-unit-price');
            var totalInput = row.querySelector('.quotation-item-total-price');
            var lineTotal = qty * moneyValue(unitPriceInput.value);
            totalInput.value = lineTotal.toFixed(2);
            total += lineTotal;
        });
        var totalDisplay = card.querySelector('.quotation-total-amount');
        if (totalDisplay) {
            totalDisplay.textContent = total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        var totalSummary = card.querySelector('.quotation-total-summary');
        if (totalSummary) {
            totalSummary.textContent = 'PHP ' + total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        }
        updateQuotationRankIndicators();
    }

    function refreshQuotationCardSummary(card) {
        if (!card) {
            return;
        }
        var vendorSelect = card.querySelector('.quotation-vendor-select');
        var companyInput = card.querySelector('.quotation-company-name');
        var summaryName = card.querySelector('.quotation-card-summary-name');
        var name = '';
        if (companyInput && companyInput.value.trim() !== '') {
            name = companyInput.value.trim();
        } else if (vendorSelect && vendorSelect.options[vendorSelect.selectedIndex]) {
            name = vendorSelect.options[vendorSelect.selectedIndex].text || '';
        }
        if (!name || name === 'Select responded vendor') {
            name = 'New vendor quotation';
        }
        if (summaryName) {
            summaryName.textContent = name;
        }
    }

    function refreshQuotationVendorSummary(card) {
        if (!card) {
            return;
        }
        var company = (card.querySelector('.quotation-company-name') || {}).value || '';
        var address = (card.querySelector('.quotation-address') || {}).value || '';
        var tin = (card.querySelector('.quotation-tin') || {}).value || '';
        var contact = (card.querySelector('.quotation-contact-number') || {}).value || '';
        var email = (card.querySelector('.quotation-email') || {}).value || '';

        var companyDisplay = card.querySelector('.quotation-vendor-company-display');
        var addressDisplay = card.querySelector('.quotation-vendor-address-display');
        var tinDisplay = card.querySelector('.quotation-vendor-tin-display');
        var contactDisplay = card.querySelector('.quotation-vendor-contact-display');
        var emailDisplay = card.querySelector('.quotation-vendor-email-display');

        if (companyDisplay) { companyDisplay.textContent = company || 'Not selected'; }
        if (addressDisplay) { addressDisplay.textContent = address || 'Not available'; }
        if (tinDisplay) { tinDisplay.textContent = tin || 'Not available'; }
        if (contactDisplay) { contactDisplay.textContent = contact || 'Not available'; }
        if (emailDisplay) { emailDisplay.textContent = email || 'Not available'; }
    }

    function calculateSpecRows(specText) {
        var text = String(specText || '');
        var lineCount = text.split(/\r\n|\r|\n/).length;
        var approxWrapRows = Math.ceil(text.length / 55);
        return Math.max(2, Math.min(8, Math.max(lineCount, approxWrapRows)));
    }

    function bindSpecCopyActions(card) {
        if (!card) {
            return;
        }
        card.querySelectorAll('tbody tr').forEach(function (row) {
            var specCell = row.querySelector('.quotation-required-spec');
            var copyButton = row.querySelector('.rfq-copy-spec-btn');
            var offerTextarea = row.querySelector('.quotation-item-brand-model');
            if (!specCell || !offerTextarea) {
                return;
            }

            var specText = (specCell.textContent || '').trim();
            offerTextarea.setAttribute('rows', calculateSpecRows(specText));

            if (copyButton && !copyButton.dataset.bound) {
                copyButton.dataset.bound = '1';
                copyButton.addEventListener('click', function () {
                    offerTextarea.value = specText;
                    offerTextarea.setAttribute('rows', calculateSpecRows(specText));
                    offerTextarea.dispatchEvent(new Event('input', { bubbles: true }));
                });
            }
        });
    }

    function buildUrlRow(index, value, disableRemove) {
        return '<div class="rfq-url-row">'
            + '<input type="text" name="quotation_source_url[' + index + '][]" class="form-control" placeholder="Paste quotation URL such as Google Drive link" value="' + escapeHtml(value || '') + '">'
            + '<div class="rfq-url-row-actions">'
            + '<button type="button" class="btn btn-default btn-sm btn-add-source-url" data-index="' + index + '"><i class="fa fa-plus"></i></button>'
            + '<button type="button" class="btn btn-danger btn-sm btn-remove-source-url"' + (disableRemove ? ' disabled' : '') + '><i class="fa fa-times"></i></button>'
            + '</div>'
            + '</div>';
    }

    function syncFileInputFiles(fileInput, files) {
        if (!fileInput || typeof DataTransfer === 'undefined') {
            return;
        }
        var dt = new DataTransfer();
        files.forEach(function (file) {
            dt.items.add(file);
        });
        fileInput.files = dt.files;
    }

    function renderFilePreview(card) {
        var fileInput = card.querySelector('.quotation-file-input');
        var previewList = card.querySelector('.quotation-file-preview-list');
        if (!fileInput || !previewList) {
            return;
        }
        previewList.innerHTML = '';
        Array.prototype.slice.call(fileInput.files || []).forEach(function (file, fileIndex) {
            var item = document.createElement('div');
            item.className = 'rfq-upload-preview-item';
            item.innerHTML = '<button type="button" class="rfq-upload-preview-remove" data-file-index="' + fileIndex + '"><i class="fa fa-times"></i></button>'
                + '<div><i class="fa fa-file-o"></i></div>'
                + '<div class="rfq-upload-preview-item-name">' + escapeHtml(file.name) + '</div>';
            previewList.appendChild(item);
        });
        previewList.querySelectorAll('.rfq-upload-preview-remove').forEach(function (button) {
            button.addEventListener('click', function () {
                var removeIndex = Number(this.getAttribute('data-file-index') || -1);
                var remainingFiles = Array.prototype.slice.call(fileInput.files || []).filter(function (_file, idx) {
                    return idx !== removeIndex;
                });
                syncFileInputFiles(fileInput, remainingFiles);
                renderFilePreview(card);
            });
        });
    }

    function appendFilesToInput(fileInput, newFiles) {
        var merged = Array.prototype.slice.call(fileInput.files || []).concat(Array.prototype.slice.call(newFiles || []));
        syncFileInputFiles(fileInput, merged);
    }

    function bindQuotationUploadPanel(card) {
        var dropzone = card.querySelector('.quotation-dropzone');
        var fileInput = card.querySelector('.quotation-file-input');
        if (dropzone && fileInput && !dropzone.dataset.bound) {
            dropzone.dataset.bound = '1';
            dropzone.addEventListener('dragover', function (event) {
                event.preventDefault();
                dropzone.classList.add('is-dragover');
            });
            dropzone.addEventListener('dragleave', function () {
                dropzone.classList.remove('is-dragover');
            });
            dropzone.addEventListener('drop', function (event) {
                event.preventDefault();
                dropzone.classList.remove('is-dragover');
                appendFilesToInput(fileInput, event.dataTransfer.files);
                renderFilePreview(card);
            });
            fileInput.addEventListener('change', function () {
                renderFilePreview(card);
            });
        }

        var urlContainer = card.querySelector('.quotation-source-urls');
        if (urlContainer) {
            urlContainer.querySelectorAll('.btn-add-source-url').forEach(function (button) {
                if (button.dataset.bound === '1') { return; }
                button.dataset.bound = '1';
                button.addEventListener('click', function () {
                    var index = this.getAttribute('data-index');
                    urlContainer.insertAdjacentHTML('beforeend', buildUrlRow(index, '', false));
                    bindQuotationUploadPanel(card);
                });
            });
            urlContainer.querySelectorAll('.btn-remove-source-url').forEach(function (button) {
                if (button.dataset.bound === '1') { return; }
                button.dataset.bound = '1';
                button.addEventListener('click', function () {
                    if (this.hasAttribute('disabled')) {
                        return;
                    }
                    var row = this.closest('.rfq-url-row');
                    if (row) {
                        row.remove();
                    }
                });
            });
        }

        card.querySelectorAll('.btn-toggle-remove-attachment').forEach(function (button) {
            if (button.dataset.bound === '1') { return; }
            button.dataset.bound = '1';
            button.addEventListener('click', function () {
                var attachmentBox = this.closest('.rfq-existing-attachment-box');
                if (!attachmentBox) {
                    return;
                }
                var attachmentId = this.getAttribute('data-attachment-id') || '';
                var hiddenInput = attachmentBox.querySelector('.quotation-remove-attachment-input');
                var isRemoved = attachmentBox.classList.toggle('is-removed');
                if (hiddenInput) {
                    hiddenInput.value = isRemoved ? attachmentId : '';
                }
                this.innerHTML = isRemoved
                    ? '<i class="fa fa-undo"></i> Undo'
                    : '<i class="fa fa-trash"></i> Remove';
                this.classList.toggle('btn-default', isRemoved);
                this.classList.toggle('btn-danger', !isRemoved);
            });
        });

        renderFilePreview(card);
    }

    function validateQuotationCard(card) {
        var isValid = true;
        var vendorInput = card.querySelector('.quotation-vendor-id');
        var hasAssignedVendor = Number(vendorInput ? (vendorInput.value || 0) : 0) > 0;
        var assignedVendorNote = card.querySelector('.rfq-vendor-assigned-note');
        if (!hasAssignedVendor) {
            if (assignedVendorNote) {
                assignedVendorNote.classList.add('is-invalid');
            }
            isValid = false;
        } else if (assignedVendorNote) {
            assignedVendorNote.classList.remove('is-invalid');
        }
        card.querySelectorAll('.quotation-item-unit-price').forEach(function (input) {
            var value = (input.value || '').trim();
            if (value === '') {
                input.classList.add('is-invalid');
                isValid = false;
            } else {
                input.classList.remove('is-invalid');
            }
        });
        return isValid;
    }

    function hasValidQuotationSubmission(action) {
        var cards = getQuotationCards();
        if (!cards.length) {
            alert(action === 'request_twg_review'
                ? 'Add at least one vendor quotation before submitting to Technical Working Group review.'
                : 'Add at least one vendor quotation before saving.');
            return false;
        }

        var allValid = true;
        cards.forEach(function (card) {
            if (!validateQuotationCard(card)) {
                allValid = false;
                card.classList.remove('is-collapsed');
            }
        });

        if (!allValid) {
            alert('Assign a vendor to every quotation card and complete the required quoted unit prices before continuing.');
            return false;
        }

        return true;
    }

    function updateQuotationRankIndicators() {
        if (!quotationCards) {
            return;
        }
        var cards = Array.prototype.slice.call(quotationCards.querySelectorAll('.quotation-card'));
        var entries = cards.map(function (card) {
            return {
                card: card,
                total: moneyValue((card.querySelector('.quotation-total-amount') || {}).textContent || 0)
            };
        });
        var positiveTotals = entries.filter(function (entry) {
            return entry.total > 0;
        }).map(function (entry) {
            return entry.total;
        });
        var minTotal = positiveTotals.length ? Math.min.apply(Math, positiveTotals) : 0;
        var maxTotal = positiveTotals.length ? Math.max.apply(Math, positiveTotals) : 0;

        entries.forEach(function (entry) {
            var badge = entry.card.querySelector('.quotation-rank-badge');
            var rankClass = 'rfq-quote-rank-mid';
            var label = 'Moderate Price';

            entry.card.classList.remove('rfq-quote-rank-low', 'rfq-quote-rank-mid', 'rfq-quote-rank-high');

            if (entry.total <= 0) {
                label = 'Pending Price';
            } else if (positiveTotals.length <= 1 || minTotal === maxTotal) {
                rankClass = 'rfq-quote-rank-low';
                label = 'Quoted Price';
            } else if (entry.total === minTotal) {
                rankClass = 'rfq-quote-rank-low';
                label = 'Lowest Price';
            } else if (entry.total === maxTotal) {
                rankClass = 'rfq-quote-rank-high';
                label = 'Highest Price';
            }

            entry.card.classList.add(rankClass);
            if (badge) {
                badge.textContent = label;
            }
        });
    }

    function buildItemRows(index) {
        return prItems.map(function (item, rowIndex) {
            return ''
                + '<tr>'
                + '<td class="cell-item-no">' + item.row_number
                + '<input type="hidden" name="quotation_item_pr_item_id[' + index + '][' + rowIndex + ']" value="' + item.id + '">'
                + '<input type="hidden" name="quotation_item_quantity[' + index + '][' + rowIndex + ']" value="' + item.quantity + '"></td>'
                + '<td class="cell-qty">' + Number(item.quantity).toFixed(2) + '</td>'
                + '<td class="cell-uom">' + escapeHtml(item.unit || '') + '</td>'
                + '<td>' + escapeHtml(item.item_name || '') + '</td>'
                + '<td class="rfq-spec-cell"><div class="quotation-required-spec">' + escapeHtml(item.description || '') + '</div><div class="rfq-spec-actions"><button type="button" class="btn btn-default btn-xs rfq-copy-spec-btn"><i class="fa fa-copy"></i> Copy to Offer</button></div></td>'
                + '<td><textarea name="quotation_item_brand_model[' + index + '][' + rowIndex + ']" class="form-control quotation-item-brand-model" rows="2"></textarea></td>'
                + '<td><input type="number" step="0.01" min="0" name="quotation_item_unit_price[' + index + '][' + rowIndex + ']" class="form-control quotation-item-unit-price" required value=""></td>'
                + '<td><input type="number" step="0.01" min="0" name="quotation_item_total_price[' + index + '][' + rowIndex + ']" class="form-control quotation-item-total-price rfq-readonly" readonly value="0.00"></td>'
                + '<td><input type="text" name="quotation_item_remarks[' + index + '][' + rowIndex + ']" class="form-control"></td>'
                + '</tr>';
        }).join('');
    }

    function getQuotationCards() {
        return quotationCards ? Array.prototype.slice.call(quotationCards.querySelectorAll('.quotation-card')) : [];
    }

    function updateQuotationTabCount() {
        var countNode = document.getElementById('rfq-quotation-tab-count');
        if (!countNode) {
            return;
        }
        var quotationCount = getQuotationCards().filter(function (card) {
            var vendorInput = card.querySelector('.quotation-vendor-id');
            return Number(vendorInput ? (vendorInput.value || 0) : 0) > 0;
        }).length;
        countNode.textContent = String(quotationCount);
    }

    function renumberQuotationCards() {
        getQuotationCards().forEach(function (card, index) {
            var title = card.querySelector('.rfq-quote-card-header-main strong');
            if (title) {
                title.textContent = 'Vendor Quotation #' + (index + 1);
            }
        });
    }

    function getSelectedQuotationVendorIds(excludeCard) {
        return getQuotationCards().map(function (card) {
            if (excludeCard && card === excludeCard) {
                return 0;
            }
            var vendorInput = card.querySelector('.quotation-vendor-id');
            return Number(vendorInput ? (vendorInput.value || 0) : 0);
        }).filter(function (vendorId) {
            return vendorId > 0;
        });
    }

    function getAvailableQuotationVendors(excludeCard) {
        var takenVendorIds = getSelectedQuotationVendorIds(excludeCard);
        return respondedVendors.filter(function (vendor) {
            return takenVendorIds.indexOf(Number(vendor.vendor_id)) === -1;
        });
    }

    function refreshAllQuotationVendorSelects() {
        renumberQuotationCards();
        updateQuotationTabCount();
        if (addQuotationButton) {
            var availableCount = getAvailableQuotationVendors().length;
            addQuotationButton.disabled = availableCount <= 0;
            addQuotationButton.setAttribute('title', availableCount <= 0 ? 'All responded vendors already have quotation cards.' : 'Add Vendor Quotation');
        }
    }

    function populateQuotationVendorFromSelection(card, selectedVendorId) {
        var selectedVendor = respondedVendors.find(function (vendor) {
            return Number(vendor.vendor_id) === Number(selectedVendorId || 0);
        }) || vendorDirectory.find(function (vendor) {
            return Number(vendor.id) === Number(selectedVendorId || 0);
        });

        if (!selectedVendor) {
            if (card.querySelector('.quotation-vendor-id')) { card.querySelector('.quotation-vendor-id').value = ''; }
            if (card.querySelector('.quotation-company-name')) { card.querySelector('.quotation-company-name').value = ''; }
            if (card.querySelector('.quotation-address')) { card.querySelector('.quotation-address').value = ''; }
            if (card.querySelector('.quotation-tin')) { card.querySelector('.quotation-tin').value = ''; }
            if (card.querySelector('.quotation-contact-number')) { card.querySelector('.quotation-contact-number').value = ''; }
            if (card.querySelector('.quotation-email')) { card.querySelector('.quotation-email').value = ''; }
            var emptyAssignedDisplay = card.querySelector('.quotation-assigned-vendor-display');
            if (emptyAssignedDisplay) { emptyAssignedDisplay.textContent = 'Waiting for vendor assignment'; }
            refreshQuotationCardSummary(card);
            refreshQuotationVendorSummary(card);
            refreshAllQuotationVendorSelects();
            return;
        }

        if (card.querySelector('.quotation-vendor-id')) { card.querySelector('.quotation-vendor-id').value = String(selectedVendor.vendor_id || selectedVendor.id || ''); }
        card.querySelector('.quotation-company-name').value = selectedVendor.company_name || '';
        card.querySelector('.quotation-address').value = selectedVendor.address || '';
        card.querySelector('.quotation-tin').value = selectedVendor.tin || '';
        card.querySelector('.quotation-contact-number').value = selectedVendor.contact_number || '';
        card.querySelector('.quotation-email').value = selectedVendor.email || '';
        var assignedDisplay = card.querySelector('.quotation-assigned-vendor-display');
        if (assignedDisplay) { assignedDisplay.textContent = selectedVendor.company_name || 'Assigned vendor'; }
        refreshQuotationCardSummary(card);
        refreshQuotationVendorSummary(card);
        refreshAllQuotationVendorSelects();
    }

    function buildQuotationCard(index, preselectedVendorId) {
        var selectedVendorId = Number(preselectedVendorId || 0);
        return ''
            + '<div class="rfq-quote-card quotation-card is-collapsed" data-index="' + index + '">'
            + '<div class="rfq-quote-card-header"><div class="rfq-quote-card-header-main"><strong>Vendor Quotation #' + (index + 1) + '</strong><div class="text-muted quotation-card-summary-name">New vendor quotation</div></div><div class="rfq-quote-card-header-meta"><span class="rfq-quote-badge quotation-rank-badge">Moderate Price</span><span class="rfq-quote-summary-total quotation-total-summary">PHP 0.00</span><span class="rfq-quote-header-toggle"><i class="fa"></i></span><button type="button" class="btn btn-danger btn-sm btn-remove-quotation-card"><i class="fa fa-trash"></i> ' + escapeHtml(rfqButtonRemoveLabel) + '</button></div></div>'
            + '<div class="rfq-quote-card-body">'
            + '<input type="hidden" name="quotation_id[' + index + ']" value="0">'
            + '<input type="hidden" name="quotation_vendor_id[' + index + ']" class="quotation-vendor-id" value="' + selectedVendorId + '">'
            + '<div class="rfq-vendor-assigned-note"><strong>Assigned Vendor</strong><div class="quotation-assigned-vendor-display">Waiting for vendor assignment</div></div>'
            + '<div class="rfq-vendor-summary"><div class="rfq-vendor-summary-grid"><div class="rfq-vendor-summary-item"><strong>Company Name</strong><span class="quotation-vendor-company-display">Not selected</span></div><div class="rfq-vendor-summary-item"><strong>Tax ID No.</strong><span class="quotation-vendor-tin-display">Not available</span></div><div class="rfq-vendor-summary-item"><strong>Contact Number</strong><span class="quotation-vendor-contact-display">Not available</span></div><div class="rfq-vendor-summary-item"><strong>Email Address</strong><span class="quotation-vendor-email-display">Not available</span></div><div class="rfq-vendor-summary-item" style="grid-column: 1 / -1;"><strong>Address</strong><span class="quotation-vendor-address-display">Not available</span></div></div></div>'
            + '<input type="hidden" name="quotation_company_name[' + index + ']" class="quotation-company-name" value="">'
            + '<input type="hidden" name="quotation_address[' + index + ']" class="quotation-address" value="">'
            + '<input type="hidden" name="quotation_tin[' + index + ']" class="quotation-tin" value="">'
            + '<input type="hidden" name="quotation_contact_number[' + index + ']" class="quotation-contact-number" value="">'
            + '<input type="hidden" name="quotation_email[' + index + ']" class="quotation-email" value="">'
            + '<input type="hidden" name="quotation_status[' + index + ']" value="received">'
            + '<div class="row"><div class="col-md-4"><div class="form-group"><label>Quotation Number</label><input type="text" name="quotation_number[' + index + ']" class="form-control" value="<?php echo addslashes($default_quotation_number); ?>"></div></div><div class="col-md-4"><div class="form-group"><label>Quoted At</label><input type="datetime-local" name="quotation_quoted_at[' + index + ']" class="form-control"></div></div><div class="col-md-4"><div class="form-group"><label>Committed Delivery Period</label><input type="text" name="quotation_delivery_period[' + index + ']" class="form-control"></div></div></div>'
            + '<div class="row"><div class="col-md-6"><div class="form-group"><label>Quotation Source</label><input type="text" name="quotation_source_channel[' + index + ']" class="form-control" placeholder="e.g. Email, Facebook, Walk-in, Phone"></div></div></div>'
            + '<div class="rfq-upload-panel"><label style="display:block; margin-bottom:8px;">Upload Supplier Quotation Files</label><label class="rfq-dropzone quotation-dropzone" data-index="' + index + '"><input type="file" name="quotation_files[' + index + '][]" class="quotation-file-input" multiple><div><i class="fa fa-cloud-upload"></i></div><div><strong>Drag and drop files here</strong> or click to browse</div><div class="text-muted" style="margin-top:4px;">PDFs, images, and other supplier quotation files are allowed.</div></label><div class="rfq-upload-preview-list quotation-file-preview-list"></div><div style="margin-top:12px;"><label style="display:block; margin-bottom:0;">Quotation URL Links</label><div class="quotation-source-urls" data-index="' + index + '"><div class="rfq-url-row"><input type="text" name="quotation_source_url[' + index + '][]" class="form-control" placeholder="Paste quotation URL such as Google Drive link"><div class="rfq-url-row-actions"><button type="button" class="btn btn-default btn-sm btn-add-source-url" data-index="' + index + '"><i class="fa fa-plus"></i></button><button type="button" class="btn btn-danger btn-sm btn-remove-source-url" disabled><i class="fa fa-times"></i></button></div></div></div></div></div>'
            + '<div class="table-responsive"><table class="table table-bordered rfq-items-table"><thead><tr><th class="col-item-no">#</th><th class="col-qty">Qty</th><th class="col-uom">UOM</th><th style="width:18%;">General Name</th><th style="width:21%;">Required Item Specification</th><th style="width:18%;">Bidder Offered Brand / Model / Specification</th><th style="width:10%;">Quoted Unit Price</th><th style="width:10%;">Total Quoted Price</th><th style="width:12%;">Remarks</th></tr></thead><tbody>' + buildItemRows(index) + '</tbody></table></div>'
            + '<div class="row"><div class="col-md-8"><div class="form-group" style="margin-bottom:0;"><label>Vendor Remarks</label><textarea name="quotation_remarks[' + index + ']" class="form-control" rows="2"></textarea></div></div><div class="col-md-4"><label>Total Quoted Amount</label><div class="rfq-quote-total quotation-total-amount">0.00</div></div></div>'
            + '</div></div>';
    }

    function bindCard(card) {
        var header = card.querySelector('.rfq-quote-card-header');
        if (header) {
            header.addEventListener('click', function (event) {
                if (event.target.closest('.btn-remove-quotation-card')) {
                    return;
                }
                card.classList.toggle('is-collapsed');
            });
        }
        card.querySelectorAll('.quotation-item-unit-price').forEach(function (input) {
            input.addEventListener('input', function () {
                input.classList.remove('is-invalid');
                updateQuotationTotals(card);
            });
        });
        card.querySelectorAll('.quotation-company-name').forEach(function (input) {
            input.addEventListener('input', function () {
                refreshQuotationCardSummary(card);
            });
        });
        var removeButton = card.querySelector('.btn-remove-quotation-card');
        if (removeButton) {
            removeButton.addEventListener('click', function () {
                var vendorInput = card.querySelector('.quotation-vendor-id');
                if (vendorInput) {
                    vendorInput.value = '';
                }
                card.parentNode.removeChild(card);
                updateQuotationRankIndicators();
                refreshAllQuotationVendorSelects();
            });
        }
        card.querySelectorAll('.btn-add-source-url').forEach(function (button) {
            button.addEventListener('click', function () {
                var index = this.getAttribute('data-index');
                var container = card.querySelector('.quotation-source-urls[data-index="' + index + '"]');
                if (!container) {
                    return;
                }
                container.insertAdjacentHTML('beforeend', '<input type="text" name="quotation_source_url[' + index + '][]" class="form-control" style="margin-top:6px;" placeholder="Paste quotation URL such as Google Drive link">');
            });
        });
        updateQuotationTotals(card);
        var vendorInput = card.querySelector('.quotation-vendor-id');
        if (vendorInput && Number(vendorInput.value || 0) > 0) {
            populateQuotationVendorFromSelection(card, vendorInput.value);
        }
        refreshQuotationCardSummary(card);
        refreshQuotationVendorSummary(card);
        bindSpecCopyActions(card);
        bindQuotationUploadPanel(card);
        refreshAllQuotationVendorSelects();
    }

    document.querySelectorAll('.quotation-card').forEach(bindCard);
    updateQuotationRankIndicators();
    refreshAllQuotationVendorSelects();
    updateQuotationTabCount();
    if (addQuotationButton && quotationCards) {
        addQuotationButton.addEventListener('click', function () {
            if (!respondedVendors.length) {
                alert('No responded vendors are available yet. Update the RFQ Served Status tab first.');
                return;
            }
            var availableVendors = getAvailableQuotationVendors();
            if (!availableVendors.length) {
                alert('All responded vendors already have quotation cards. Remove an existing vendor quotation first if you need to replace it.');
                return;
            }
            var newIndex = 0;
            quotationCards.querySelectorAll('.quotation-card').forEach(function (card) {
                var cardIndex = Number(card.getAttribute('data-index') || 0);
                if (cardIndex >= newIndex) {
                    newIndex = cardIndex + 1;
                }
            });
            var nextVendor = availableVendors[0];
            quotationCards.insertAdjacentHTML('beforeend', buildQuotationCard(newIndex, nextVendor ? nextVendor.vendor_id : 0));
            var newCard = quotationCards.querySelector('.quotation-card:last-child');
            bindCard(newCard);
            if (nextVendor) {
                populateQuotationVendorFromSelection(newCard, nextVendor.vendor_id);
            }
            newCard.classList.remove('is-collapsed');
            updateQuotationTabCount();
        });
    }

    document.querySelectorAll('.btn-sign-document').forEach(function (button) {
        button.addEventListener('click', function () {
            var self = this;
            var slotLabel = (self.getAttribute('data-slot-label') || '').toLowerCase();
            var isRequestorSigner = slotLabel.indexOf('requestor') !== -1 || slotLabel.indexOf('end user') !== -1;

            if (isRequestorSigner) {
                openRfqActionConfirmModal({
                    kind: 'sign_document',
                    button: self,
                    title: 'Confirm Requestor Signature',
                    proceedLabel: 'Sign and Approve',
                    proceedClass: 'btn-success',
                    bodyHtml: '<p>You are about to sign and approve the <strong>Abstract of Quotations</strong> as the Requestor.</p>'
                        + '<p>Please review the recommended vendor grouping, item details, and supporting comparison before proceeding.</p>'
                        + '<div class="alert alert-warning" style="margin-bottom:0;">After confirmation, your signature will be recorded as part of the RFQ signature chain.</div>'
                });
                return;
            }

            submitDocumentSignature(self);
        });
    });

    var addRecipientButton = document.getElementById('btn-add-rfq-recipient');
    if (addRecipientButton) {
        addRecipientButton.addEventListener('click', function () {
            var getCurrentDateTimeLocalValue = function () {
                var now = new Date();
                var year = now.getFullYear();
                var month = String(now.getMonth() + 1).padStart(2, '0');
                var day = String(now.getDate()).padStart(2, '0');
                var hours = String(now.getHours()).padStart(2, '0');
                var minutes = String(now.getMinutes()).padStart(2, '0');
                return year + '-' + month + '-' + day + 'T' + hours + ':' + minutes;
            };
            var wrap = document.getElementById('rfq-recipient-list');
            if (!wrap) {
                return;
            }
            var emptyState = document.getElementById('rfq-recipient-empty-state');
            if (emptyState) {
                emptyState.remove();
            }
            var index = wrap.querySelectorAll('.rfq-recipient-card').length;
            var currentDateTimeLocal = getCurrentDateTimeLocalValue();
            var html = ''
                + '<div class="rfq-recipient-card"><div class="rfq-recipient-card-header"><div><strong>New Vendor Served</strong><div class="text-muted">No email</div></div><div><button type=\"button\" class=\"btn btn-default btn-xs btn-toggle-recipient-card\"><i class=\"fa fa-chevron-up\"></i> Collapse</button> <button type=\"button\" class=\"btn btn-danger btn-xs btn-remove-recipient-card\"><i class=\"fa fa-trash\"></i> ' + escapeHtml(rfqButtonRemoveLabel) + '</button></div></div><div class="rfq-recipient-card-body"><div class="rfq-meta-grid">'
                + '<div class="form-group"><label>Vendor Registry Match</label><select name="recipient_vendor_id[' + index + ']" class="form-control selectpicker recipient-vendor-select" data-live-search="true" data-width="100%"><option value=\"\">Select vendor</option>';
            vendorDirectory.forEach(function (vendor) {
                html += '<option value=\"' + vendor.id + '\">' + escapeHtml(vendor.company_name) + '</option>';
            });
            html += '</select></div>'
                + '<div class="form-group"><label>Company Name</label><input type="text" name="recipient_company_name[' + index + ']" class="form-control recipient-company-name" required></div>'
                + '<div class="form-group"><label>Address</label><textarea name="recipient_address[' + index + ']" class="form-control" rows="2" required></textarea></div>'
                + '<div class="form-group"><label>Tax ID No.</label><input type="text" name="recipient_tin[' + index + ']" class="form-control" inputmode="numeric" pattern="[0-9-]*" required></div>'
                + '<div class="form-group"><label>Contact Number</label><input type="text" name="recipient_contact_number[' + index + ']" class="form-control" required></div>'
                + '<div class="form-group"><label>Email Address</label><input type="email" name="recipient_email[' + index + ']" class="form-control" required></div>'
                + '<div class="form-group"><label>Date Served</label><input type="datetime-local" name="recipient_served_at[' + index + ']" class="form-control" value="' + currentDateTimeLocal + '" required></div>'
                + '<div class="form-group"><label>Service Channel</label><input type="text" name="recipient_service_channel[' + index + ']" class="form-control"></div>'
                + '<div class="form-group"><label>Vendor Response</label><select name="recipient_response_status[' + index + ']" class="form-control"><option value=\"pending\">Waiting Response</option><option value=\"responded\">Responded</option><option value=\"no_response\">No Response</option></select></div>'
                + '<div class="form-group"><label>Responded At</label><input type="datetime-local" name="recipient_responded_at[' + index + ']" class="form-control" value="' + currentDateTimeLocal + '"></div>'
                + '</div><div class="rfq-registry-helper"><div class="text-muted"><?php echo $rfq_mode_requirement_count > 0 ? addslashes('This procurement mode requires vendor documents for RFQ response. Register the vendor first if it is missing from the registry, then upload the required documents.') : addslashes('If this supplier is not yet in the Vendor Registry, register the vendor first so its company and document history can be tracked properly.'); ?></div><div class="rfq-registry-helper-actions"><a href="' + buildRecipientVendorCreateUrl('') + '" class="btn btn-info btn-xs btn-register-recipient-vendor"><i class="fa fa-plus"></i> ' + escapeHtml(rfqButtonRegisterNewVendorLabel) + '</a><a href="#" class="btn btn-primary btn-xs btn-manage-recipient-vendor-documents disabled" aria-disabled="true"><i class="fa fa-file-text-o"></i> ' + escapeHtml(rfqButtonManageVendorDocumentsLabel) + '</a></div></div><div class="form-group" style="margin-bottom:0;"><label>Response Notes</label><textarea name="recipient_response_notes[' + index + ']" class="form-control" rows="2"></textarea></div></div></div>';
            wrap.insertAdjacentHTML('beforeend', html);
            if (window.jQuery) {
                jQuery(wrap.querySelector('.rfq-recipient-card:last-child .selectpicker')).selectpicker();
            }
            bindRecipientCards();
            highlightDuplicateRecipientCards();
        });
    }

    function bindRecipientCards() {
        document.querySelectorAll('.btn-toggle-recipient-card').forEach(function (button) {
            if (button.dataset.bound === '1') { return; }
            button.dataset.bound = '1';
            button.addEventListener('click', function () {
                var card = this.closest('.rfq-recipient-card');
                if (!card) { return; }
                card.classList.toggle('collapsed-card');
                this.innerHTML = card.classList.contains('collapsed-card')
                    ? '<i class="fa fa-chevron-down"></i> Expand'
                    : '<i class="fa fa-chevron-up"></i> Collapse';
            });
        });
        document.querySelectorAll('.btn-remove-recipient-card').forEach(function (button) {
            if (button.dataset.bound === '1') { return; }
            button.dataset.bound = '1';
            button.addEventListener('click', function () {
                var card = this.closest('.rfq-recipient-card');
                if (!card) { return; }
                if (card.getAttribute('data-saved') === '1') {
                    var confirmed = confirm('Removing this saved vendor will also delete its supplier quotation details and uploaded quotation attachments after you save the RFQ Served updates. Continue?');
                    if (!confirmed) {
                        return;
                    }
                }
                card.remove();
                var wrap = document.getElementById('rfq-recipient-list');
                if (wrap && !wrap.querySelector('.rfq-recipient-card') && !document.getElementById('rfq-recipient-empty-state')) {
                    wrap.insertAdjacentHTML('beforeend', '<div class="text-muted" id="rfq-recipient-empty-state">No vendors served have been added yet.</div>');
                }
                highlightDuplicateRecipientCards();
                updateServedTabCount();
            });
        });
        document.querySelectorAll('.recipient-vendor-select').forEach(function (select) {
            if (select.dataset.bound === '1') { return; }
            select.dataset.bound = '1';
            select.addEventListener('change', function () {
                populateRecipientFromVendor(this.closest('.rfq-recipient-card'), this.value);
                highlightDuplicateRecipientCards();
            });
        });
        document.querySelectorAll('.rfq-recipient-card input[name*="recipient_company_name"], .rfq-recipient-card input[name*="recipient_email"], .rfq-recipient-card input[name*="recipient_served_at"]').forEach(function (input) {
            if (input.dataset.summaryBound === '1') { return; }
            input.dataset.summaryBound = '1';
            input.addEventListener('input', function () {
                refreshRecipientCardSummary(this.closest('.rfq-recipient-card'));
                refreshRecipientRegistryActions(this.closest('.rfq-recipient-card'));
            });
            input.addEventListener('change', function () {
                refreshRecipientCardSummary(this.closest('.rfq-recipient-card'));
                refreshRecipientRegistryActions(this.closest('.rfq-recipient-card'));
            });
        });
        document.querySelectorAll('.rfq-recipient-card').forEach(function (card) {
            refreshRecipientCardSummary(card);
            refreshRecipientRegistryActions(card);
        });
        highlightDuplicateRecipientCards();
        updateServedTabCount();
    }
    bindRecipientCards();
    updateServedTabCount();

    var philgepsUrlButton = document.getElementById('btn-add-philgeps-url');
    if (philgepsUrlButton) {
        philgepsUrlButton.addEventListener('click', function () {
            var wrap = document.getElementById('rfq-philgeps-url-list');
            if (!wrap) { return; }
            wrap.insertAdjacentHTML('beforeend', '<input type="text" name="rfq_attachment_urls[]" class="form-control" style="margin-top:6px;" placeholder="Paste Google Drive or external link">');
        });
    }

    var twgGeneralUrlButton = document.getElementById('btn-add-twg-general-url');
    if (twgGeneralUrlButton) {
        twgGeneralUrlButton.addEventListener('click', function () {
            var wrap = document.getElementById('twg-general-url-list');
            if (!wrap) { return; }
            var row = document.createElement('div');
            row.className = 'input-group';
            row.style.marginBottom = '6px';
            row.innerHTML = '<input type="text" name="twg_general_urls[]" class="form-control" placeholder="Paste Google Drive or external link"><span class="input-group-btn"><button type="button" class="btn btn-danger btn-remove-twg-general-url"><i class="fa fa-times"></i></button></span>';
            wrap.appendChild(row);
            row.querySelector('.btn-remove-twg-general-url').addEventListener('click', function () {
                row.remove();
            });
        });
    }

    document.querySelectorAll('.btn-add-twg-url').forEach(function (button) {
        button.addEventListener('click', function () {
            var list = this.closest('.twg-url-list');
            if (!list) { return; }
            var firstInput = list.querySelector('input[name^="twg_item_urls"]');
            var nameAttr = firstInput ? firstInput.getAttribute('name') : '';
            var row = document.createElement('div');
            row.className = 'input-group';
            row.style.marginBottom = '6px';
            row.innerHTML = '<input type="text" name="' + nameAttr + '" class="form-control" placeholder="Paste Google Drive or external link"><span class="input-group-btn"><button type="button" class="btn btn-danger btn-remove-twg-url"><i class="fa fa-times"></i></button></span>';
            list.appendChild(row);
            row.querySelector('.btn-remove-twg-url').addEventListener('click', function () {
                row.remove();
            });
        });
    });

    var restoreAttachmentParentModalSelector = null;
    var pendingAttachmentParentModalSelector = null;
    var attachmentImageScale = 1;
    var attachmentImageExtensions = ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'webp', 'svg'];
    var attachmentFrame = document.getElementById('rfqAttachmentModalFrame');
    var attachmentImage = document.getElementById('rfqAttachmentModalImage');
    var attachmentZoomIn = document.getElementById('rfqAttachmentZoomIn');
    var attachmentZoomOut = document.getElementById('rfqAttachmentZoomOut');
    var attachmentZoomReset = document.getElementById('rfqAttachmentZoomReset');
    var requirementVendorIdInput = document.getElementById('rfq-requirement-vendor-id-input');
    var requirementVendorDocumentIdInput = document.getElementById('rfq-requirement-vendor-document-id-input');
    var requirementIdInput = document.getElementById('rfq-requirement-id-input');
    var requirementBulkVendorIdInput = document.getElementById('rfq-requirement-bulk-vendor-id-input');
    var requirementBulkJsonInput = document.getElementById('rfq-requirement-bulk-json-input');
    var requirementMappingModal = window.jQuery ? jQuery('#rfqRequirementMappingModal') : null;
    var requirementModalSaveAll = document.getElementById('rfqRequirementModalSaveAll');
    var requirementModalVendorName = document.getElementById('rfqRequirementModalVendorName');
    var requirementModalTableBody = document.getElementById('rfqRequirementModalTableBody');
    var requirementModalCurrentVendorId = 0;

    function normalizeRequirementSuggestionText(value) {
        return String(value || '')
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function getSuggestedVendorDocument(requirement, vendorDocuments) {
        var requirementText = normalizeRequirementSuggestionText(requirement.requirement_text || '');
        if (!requirementText || !vendorDocuments || !vendorDocuments.length) {
            return null;
        }
        var requirementTokens = requirementText.split(' ').filter(function (token) {
            return token && ['valid', 'current', 'and', 'the', 'for', 'of', 'or', 'number', 'no', 'a', 'an', 'to'].indexOf(token) === -1;
        });
        var bestDocument = null;
        var bestScore = 0;

        vendorDocuments.forEach(function (documentRow) {
            var documentText = normalizeRequirementSuggestionText(documentRow.document_name || '');
            if (!documentText) {
                return;
            }
            var score = 0;
            if (requirementText.indexOf(documentText) !== -1 || documentText.indexOf(requirementText) !== -1) {
                score += 10;
            }
            requirementTokens.forEach(function (token) {
                if (documentText.indexOf(token) !== -1) {
                    score += 2;
                }
            });
            if (score > bestScore) {
                bestScore = score;
                bestDocument = documentRow;
            }
        });

        return bestScore > 0 ? bestDocument : null;
    }

    function buildRequirementModalRows(vendorId) {
        vendorId = Number(vendorId || 0);
        if (!requirementModalTableBody) {
            return;
        }
        var vendorDocuments = vendorDocumentCatalogMap[String(vendorId)] || vendorDocumentCatalogMap[vendorId] || [];
        var mappedDocuments = vendorRequirementDocumentMap[String(vendorId)] || vendorRequirementDocumentMap[vendorId] || {};

        if (!rfqVendorRequirements.length) {
            requirementModalTableBody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No documentary requirements are configured for the current procurement mode.</td></tr>';
            return;
        }

        var html = '';
        rfqVendorRequirements.forEach(function (requirement, index) {
            var mappedDocument = mappedDocuments[String(requirement.id)] || mappedDocuments[requirement.id] || null;
            var suggestedDocument = getSuggestedVendorDocument(requirement, vendorDocuments);
            var selectedDocumentId = mappedDocument && Number(mappedDocument.id || 0) > 0
                ? Number(mappedDocument.id || 0)
                : (suggestedDocument ? Number(suggestedDocument.id || 0) : 0);
            var selectedDocument = null;
            var options = '<option value="">Select vendor document</option>';

            vendorDocuments.forEach(function (documentRow) {
                var isSelected = Number(documentRow.id || 0) === selectedDocumentId;
                var isSuggested = suggestedDocument && Number(documentRow.id || 0) === Number(suggestedDocument.id || 0);
                if (isSelected) {
                    selectedDocument = documentRow;
                }
                options += '<option value="' + Number(documentRow.id || 0) + '"'
                    + ' data-url="' + escapeHtml(documentRow.file_url || '') + '"'
                    + ' data-title="' + escapeHtml(documentRow.document_name || 'Vendor Document') + '"'
                    + ' data-extension="' + escapeHtml(documentRow.file_extension || '') + '"'
                    + ' data-registration-date="' + escapeHtml(documentRow.registration_date || '') + '"'
                    + ' data-expiration-date="' + escapeHtml(documentRow.expiration_date || '') + '"'
                    + (isSelected ? ' selected' : '')
                    + '>'
                    + escapeHtml(documentRow.document_name || 'Document')
                    + (mappedDocument && Number(mappedDocument.id || 0) === Number(documentRow.id || 0) ? ' (Currently linked)' : '')
                    + (isSuggested ? ' - Suggested' : '')
                    + '</option>';
            });

            var registrationDate = selectedDocument ? (selectedDocument.registration_date || '') : '';
            var expirationDate = selectedDocument ? (selectedDocument.expiration_date || '') : '';
            var linkedStatus = mappedDocument
                ? 'Linked document status: ' + escapeHtml(mappedDocument.status_text || 'Mapped') + ((mappedDocument.status_message || '') !== '' ? ' | ' + escapeHtml(mappedDocument.status_message || '') : '')
                : 'No linked vendor document yet.';
            var suggestionHtml = suggestedDocument
                ? '<div class="rfq-requirement-suggestion"><i class="fa fa-lightbulb-o"></i> Suggested document: ' + escapeHtml(suggestedDocument.document_name || 'Document') + '</div>'
                : '<div class="rfq-requirement-suggestion text-muted">No close suggestion found from the vendor uploads yet.</div>';
            var statusHtml = mappedDocument
                ? '<span class="rfq-requirement-status-pill is-complied">Complied</span>'
                : '<span class="rfq-requirement-status-pill is-empty">Not Yet Complied</span>';

            html += '<tr>'
                + '<td>' + (index + 1) + '</td>'
                + '<td><strong>' + escapeHtml(requirement.requirement_text || 'Requirement') + '</strong><span class="rfq-requirement-required-flag">Required</span>'
                + '<div class="rfq-requirement-doc-status">'
                + (requirement.requires_registration_date ? 'Registration date required' : 'No registration date required')
                + ' | '
                + (requirement.requires_expiration_date ? 'Expiration date required' : 'No expiration date required')
                + '</div></td>'
                + '<td><div style="display:flex; gap:8px; align-items:flex-start; flex-wrap:wrap;">'
                + '<select class="form-control rfq-requirement-document-select" data-vendor-id="' + vendorId + '" data-requirement-id="' + Number(requirement.id || 0) + '" style="min-width:220px; flex:1 1 240px;">'
                + options
                + '</select>'
                + '<button type="button" class="btn btn-default btn-open-rfq-document-preview" data-vendor-id="' + vendorId + '" data-requirement-id="' + Number(requirement.id || 0) + '"><i class="fa fa-eye"></i> <?php echo addslashes(htmlspecialchars($rfq_button_view_document)); ?></button>'
                + '</div>'
                + suggestionHtml
                + '<div class="rfq-requirement-doc-status">' + linkedStatus + '</div></td>'
                + '<td class="rfq-requirement-registration-date">' + escapeHtml(registrationDate || '—') + '</td>'
                + '<td class="rfq-requirement-expiration-date">' + escapeHtml(expirationDate || '—') + '</td>'
                + '<td class="rfq-requirement-status-cell" data-linked-document-id="' + (mappedDocument ? Number(mappedDocument.id || 0) : 0) + '">' + statusHtml + '</td>'
                + '<td><?php if ($served_tab_is_actionable): ?><button type="button" class="btn btn-danger btn-xs btn-unlink-rfq-requirement-document" data-vendor-id="' + vendorId + '" data-requirement-id="' + Number(requirement.id || 0) + '"><i class="fa fa-unlink"></i> <?php echo addslashes(htmlspecialchars($rfq_button_remove_link)); ?></button><?php else: ?><span class="text-muted">Read only</span><?php endif; ?></td>'
                + '</tr>';
        });

        requirementModalTableBody.innerHTML = html;
    }

    function openRequirementMappingModal(vendorId, vendorName) {
        requirementModalCurrentVendorId = Number(vendorId || 0);
        if (requirementBulkVendorIdInput) {
            requirementBulkVendorIdInput.value = requirementModalCurrentVendorId || '';
        }
        if (requirementModalVendorName) {
            requirementModalVendorName.textContent = 'Vendor: ' + String(vendorName || 'Vendor');
        }
        buildRequirementModalRows(requirementModalCurrentVendorId);
    }

    function updateRequirementRowStatus(row) {
        if (!row) {
            return;
        }
        var select = row.querySelector('.rfq-requirement-document-select');
        var statusCell = row.querySelector('.rfq-requirement-status-cell');
        if (!select || !statusCell) {
            return;
        }
        var currentSelectedId = Number(select.value || 0);
        var linkedDocumentId = Number(statusCell.getAttribute('data-linked-document-id') || 0);
        var statusHtml = '<span class="rfq-requirement-status-pill is-empty">Not Yet Complied</span>';
        if (currentSelectedId > 0 && linkedDocumentId > 0 && currentSelectedId === linkedDocumentId) {
            statusHtml = '<span class="rfq-requirement-status-pill is-complied">Complied</span>';
        } else if (currentSelectedId > 0) {
            statusHtml = '<span class="rfq-requirement-status-pill is-pending">Pending Update</span>';
        }
        statusCell.innerHTML = statusHtml;
    }

    function collectRequirementBulkMappings() {
        var payload = [];
        if (!requirementModalTableBody) {
            return payload;
        }
        requirementModalTableBody.querySelectorAll('tr').forEach(function (row) {
            var select = row.querySelector('.rfq-requirement-document-select');
            if (!select) {
                return;
            }
            payload.push({
                requirement_id: Number(select.getAttribute('data-requirement-id') || 0),
                vendor_document_id: Number(select.value || 0)
            });
        });
        return payload;
    }

    function updateAttachmentImageZoom() {
        if (!attachmentImage || !attachmentZoomReset) {
            return;
        }
        attachmentImage.style.transform = 'scale(' + attachmentImageScale + ')';
        attachmentZoomReset.textContent = Math.round(attachmentImageScale * 100) + '%';
    }

    function openRfqDocumentPreview(url, title, extension) {
        var safeUrl = url || 'about:blank';
        var safeTitle = title || <?php echo json_encode($rfq_modal_attachment_viewer); ?>;
        document.getElementById('rfqAttachmentModalTitle').textContent = safeTitle;
        document.getElementById('rfqAttachmentOpenTab').href = safeUrl;

        var isImage = attachmentImageExtensions.indexOf(String(extension || '').toLowerCase()) !== -1;
        attachmentImageScale = 1;

        if (attachmentFrame) {
            attachmentFrame.style.display = isImage ? 'none' : 'block';
            attachmentFrame.src = isImage ? 'about:blank' : safeUrl;
        }
        if (attachmentImage) {
            attachmentImage.style.display = isImage ? 'block' : 'none';
            attachmentImage.src = isImage ? safeUrl : '';
            attachmentImage.alt = safeTitle;
        }
        if (attachmentZoomIn && attachmentZoomOut && attachmentZoomReset) {
            attachmentZoomIn.style.display = isImage ? 'inline-block' : 'none';
            attachmentZoomOut.style.display = isImage ? 'inline-block' : 'none';
            attachmentZoomReset.style.display = isImage ? 'inline-block' : 'none';
            updateAttachmentImageZoom();
        }

        if (window.jQuery) {
            jQuery('#rfqAttachmentModal').modal('show');
        }
    }

    if (window.jQuery) {
        jQuery('#rfqRequirementMappingModal').on('show.bs.modal', function (event) {
            var trigger = event.relatedTarget;
            var vendorId = trigger ? (trigger.getAttribute('data-vendor-id') || '') : '';
            var vendorName = trigger ? (trigger.getAttribute('data-vendor-name') || '') : '';
            openRequirementMappingModal(vendorId, vendorName);
        });

        jQuery('#rfqAttachmentModal').on('hidden.bs.modal', function () {
            if (attachmentFrame) {
                attachmentFrame.src = 'about:blank';
                attachmentFrame.style.display = 'none';
            }
            if (attachmentImage) {
                attachmentImage.src = '';
                attachmentImage.alt = '';
                attachmentImage.style.display = 'none';
                attachmentImage.style.transform = 'scale(1)';
            }
            if (restoreAttachmentParentModalSelector) {
                var modalToRestore = restoreAttachmentParentModalSelector;
                restoreAttachmentParentModalSelector = null;
                jQuery(modalToRestore).modal('show');
            }
        });
    }

    document.querySelectorAll('.btn-open-attachment-modal').forEach(function (button) {
        button.addEventListener('click', function () {
            var targetUrl = this.getAttribute('data-url') || 'about:blank';
            var targetTitle = this.getAttribute('data-title') || <?php echo json_encode($rfq_modal_attachment_viewer); ?>;
            var targetExtension = '';
            var urlParts = targetUrl.split('?')[0].split('.');
            if (urlParts.length > 1) {
                targetExtension = urlParts[urlParts.length - 1];
            }

            if (!window.jQuery) {
                openRfqDocumentPreview(targetUrl, targetTitle, targetExtension);
                return;
            }

            var parentModal = this.closest('.modal');
            if (parentModal && parentModal.id && parentModal.id !== 'rfqAttachmentModal') {
                pendingAttachmentParentModalSelector = '#' + parentModal.id;
                jQuery(parentModal).one('hidden.bs.modal', function () {
                    restoreAttachmentParentModalSelector = pendingAttachmentParentModalSelector;
                    pendingAttachmentParentModalSelector = null;
                    openRfqDocumentPreview(targetUrl, targetTitle, targetExtension);
                });
                jQuery(parentModal).modal('hide');
                return;
            }

            restoreAttachmentParentModalSelector = null;
            pendingAttachmentParentModalSelector = null;
            openRfqDocumentPreview(targetUrl, targetTitle, targetExtension);
        });
    });

    if (attachmentZoomIn) {
        attachmentZoomIn.addEventListener('click', function () {
            attachmentImageScale = Math.min(attachmentImageScale + 0.25, 5);
            updateAttachmentImageZoom();
        });
    }
    if (attachmentZoomOut) {
        attachmentZoomOut.addEventListener('click', function () {
            attachmentImageScale = Math.max(attachmentImageScale - 0.25, 0.25);
            updateAttachmentImageZoom();
        });
    }
    if (attachmentZoomReset) {
        attachmentZoomReset.addEventListener('click', function () {
            attachmentImageScale = 1;
            updateAttachmentImageZoom();
        });
    }

    document.addEventListener('click', function (event) {
        var unlinkButton = event.target.closest('.btn-unlink-rfq-requirement-document');
        if (unlinkButton) {
            var unlinkVendorId = unlinkButton.getAttribute('data-vendor-id') || '';
            var unlinkRequirementId = unlinkButton.getAttribute('data-requirement-id') || '';
            if (!confirm('Unlink the currently mapped vendor document from this requirement?')) {
                return;
            }
            if (requirementVendorIdInput) { requirementVendorIdInput.value = unlinkVendorId; }
            if (requirementVendorDocumentIdInput) { requirementVendorDocumentIdInput.value = ''; }
            if (requirementIdInput) { requirementIdInput.value = unlinkRequirementId; }
            submitRfqAction('served', 'unlink_vendor_requirement_document');
            return;
        }

        var previewButton = event.target.closest('.btn-open-rfq-document-preview');
        if (previewButton) {
            var previewRow = previewButton.closest('tr');
            var previewSelect = previewRow ? previewRow.querySelector('.rfq-requirement-document-select') : null;
            var selectedOption = previewSelect ? previewSelect.options[previewSelect.selectedIndex] : null;
            var previewUrl = selectedOption ? (selectedOption.getAttribute('data-url') || '') : '';
            var previewTitle = selectedOption ? (selectedOption.getAttribute('data-title') || 'Vendor Document') : 'Vendor Document';
            var previewExtension = selectedOption ? (selectedOption.getAttribute('data-extension') || '') : '';
            if (!previewUrl) {
                alert('No previewable document file is available for the selected vendor document.');
                return;
            }
            if (window.jQuery && requirementMappingModal && requirementMappingModal.hasClass('in')) {
                pendingAttachmentParentModalSelector = '#rfqRequirementMappingModal';
                requirementMappingModal.one('hidden.bs.modal', function () {
                    restoreAttachmentParentModalSelector = pendingAttachmentParentModalSelector;
                    pendingAttachmentParentModalSelector = null;
                    openRfqDocumentPreview(previewUrl, previewTitle, previewExtension);
                });
                requirementMappingModal.modal('hide');
                return;
            }
            openRfqDocumentPreview(previewUrl, previewTitle, previewExtension);
        }
    });

    document.addEventListener('change', function (event) {
        var select = event.target.closest('.rfq-requirement-document-select');
        if (!select) {
            return;
        }
        var row = select.closest('tr');
        var selectedOption = select.options[select.selectedIndex];
        if (!row || !selectedOption) {
            return;
        }
        var registrationCell = row.querySelector('.rfq-requirement-registration-date');
        var expirationCell = row.querySelector('.rfq-requirement-expiration-date');
        if (registrationCell) {
            registrationCell.textContent = selectedOption.getAttribute('data-registration-date') || '—';
        }
        if (expirationCell) {
            expirationCell.textContent = selectedOption.getAttribute('data-expiration-date') || '—';
        }
        updateRequirementRowStatus(row);
    });

    if (requirementModalSaveAll) {
        requirementModalSaveAll.addEventListener('click', function () {
            var payload = collectRequirementBulkMappings();
            if (!payload.length) {
                alert('No documentary requirement rows are available to save.');
                return;
            }
            if (requirementBulkVendorIdInput) {
                requirementBulkVendorIdInput.value = requirementModalCurrentVendorId || '';
            }
            if (requirementBulkJsonInput) {
                requirementBulkJsonInput.value = JSON.stringify(payload);
            }
            submitRfqAction('served', 'save_vendor_requirement_documents_bulk');
        });
    }

    var printButton = document.getElementById('btn-open-rfq-print-modal');
    if (printButton && window.jQuery) {
        printButton.addEventListener('click', function () {
            jQuery('#rfqPrintModal').modal('show');
        });
    }

    var previewPrintButton = document.getElementById('btn-print-comparison-preview');
    if (previewPrintButton) {
        previewPrintButton.addEventListener('click', function () {
            window.print();
        });
    }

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
});
</script>
