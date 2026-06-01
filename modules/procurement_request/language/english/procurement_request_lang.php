<?php

defined('BASEPATH') or exit('No direct script access allowed');

// ─── Module Identity ──────────────────────────────────────────────
$lang['pr_module_name']      = 'Purchase Request';
$lang['pr_dashboard']        = 'PR Dashboard';
$lang['pr_purchase_requests'] = 'Purchase Requests';
$lang['pr_my_requests']      = 'My Requests';
$lang['pr_pending_approval'] = 'Pending Approvals';
$lang['pr_my_twg_reviews']   = 'My TWG Reviews';
$lang['pr_my_abstract_of_quotations'] = 'My Abstract of Quotations';
$lang['pr_my_twg_abstract_access'] = 'My TWG Abstract Access';
$lang['pr_action_inbox']     = 'PR Action Inbox';
$lang['pr_vendor_registry']  = 'Vendor Registry';
$lang['pr_settings']         = 'PR Settings';
$lang['pr_workflow_defaults'] = 'Workflow Defaults';
$lang['pr_procurement_methods'] = 'Procurement Methods';
$lang['pr_method_stage_map'] = 'Method Stage Map';
$lang['pr_document_rules']   = 'Document Rules';
$lang['pr_entity_design']    = 'Workflow Entity Design';

// Modified by Raffy Pacate on May 17
// ─── Abstract Dashboard ──────────────────────────────────────────
$lang['pr_abs_menu'] = 'ABS Monitoring';
$lang['pr_abs_dashboard'] = 'ABS Records Dashboard';
$lang['pr_abs_dashboard_title'] = 'ABS Dashboard';
$lang['pr_abs_dashboard_subtitle'] = 'Abstract of Quotation records that are already signed, entering Purchase Order processing, or already linked to Purchase Orders.';
$lang['pr_abs_toolbar_view'] = 'View';
$lang['pr_abs_toolbar_sort'] = 'Sort';
$lang['pr_abs_toolbar_rows'] = 'Rows';
$lang['pr_abs_toolbar_search'] = 'Search';
$lang['pr_abs_toolbar_apply'] = 'Apply';
$lang['pr_abs_search_placeholder'] = 'Search by RFQ #, PR #, abstract #, PO #, office, buyer, or supplier...';
$lang['pr_abs_quick_filters'] = 'Quick Filters';
$lang['pr_abs_quick_filters_help'] = 'Use these filters to focus on Abstract records that are ready for, or already inside, the Purchase Order process.';
$lang['pr_abs_quick_filters_meta'] = 'Counts are based on the full ABS dashboard dataset before page-level search.';
$lang['pr_abs_show_filters'] = 'Show Filters';
$lang['pr_abs_hide_filters'] = 'Hide Filters';
$lang['pr_abs_no_records'] = 'No Abstract of Quotation records found.';
$lang['pr_abs_view_all'] = 'All';
$lang['pr_abs_view_signed'] = 'Signed Abstract';
$lang['pr_abs_view_po_stage'] = 'PO Stage';
$lang['pr_abs_view_po_created'] = 'PO Created';
$lang['pr_abs_view_po_completed'] = 'PO Completed';
$lang['pr_abs_view_no_po_yet'] = 'No PO Yet';
$lang['pr_abs_hint_all'] = 'Show every Abstract of Quotation record visible to this dashboard.';
$lang['pr_abs_hint_signed'] = 'Show records whose Abstract signature chain is already complete.';
$lang['pr_abs_hint_po_stage'] = 'Show records currently parked at Purchase Order preparation or approval.';
$lang['pr_abs_hint_po_created'] = 'Show records that already have at least one Purchase Order created.';
$lang['pr_abs_hint_po_completed'] = 'Show records with completed Purchase Orders.';
$lang['pr_abs_hint_no_po_yet'] = 'Show records that do not yet have a Purchase Order.';
$lang['pr_abs_sort_recorded_desc'] = 'Newest recorded first';
$lang['pr_abs_sort_recorded_asc'] = 'Oldest recorded first';
$lang['pr_abs_sort_rfq_asc'] = 'RFQ number A-Z';
$lang['pr_abs_sort_rfq_desc'] = 'RFQ number Z-A';
$lang['pr_abs_sort_po_asc'] = 'PO number A-Z';
$lang['pr_abs_sort_po_desc'] = 'PO number Z-A';
$lang['pr_abs_sort_pr_asc'] = 'PR number A-Z';
$lang['pr_abs_sort_pr_desc'] = 'PR number Z-A';
$lang['pr_abs_sort_amount_desc'] = 'Estimated amount high-low';
$lang['pr_abs_sort_amount_asc'] = 'Estimated amount low-high';
$lang['pr_abs_sort_abstract_created_desc'] = 'Latest abstract created';
$lang['pr_abs_sort_abstract_created_asc'] = 'Oldest abstract created';
$lang['pr_abs_col_rfq_number'] = 'RFQ Number';
$lang['pr_abs_col_recorded_at'] = 'Date and Time Recorded';
$lang['pr_abs_col_abstract_number'] = 'Abstract of Quotation Number';
$lang['pr_abs_col_ppmp_number'] = 'PPMP Number';
$lang['pr_abs_col_po_number'] = 'Purchase Order Number';
$lang['pr_abs_col_pr_number'] = 'Purchase Request Number';
$lang['pr_abs_col_requesting_office'] = 'Requesting Office';
$lang['pr_abs_col_pr_created_at'] = 'PR Date of Creation';
$lang['pr_abs_col_item_requested'] = 'Item Requested';
$lang['pr_abs_col_estimated_amount'] = 'Estimated Amount';
$lang['pr_abs_col_source_of_fund'] = 'Source of Fund';
$lang['pr_abs_col_assigned_buyer'] = 'Assigned Buyer';
$lang['pr_abs_col_program'] = 'Program';
$lang['pr_abs_col_abstract_created_at'] = 'Abstract Date Created';
$lang['pr_abs_col_winning_supplier'] = 'Winning Supplier';
$lang['pr_abs_col_actions'] = 'Actions';
$lang['pr_abs_action_view_items'] = 'View Items';
$lang['pr_abs_action_view_more'] = 'View More';
$lang['pr_abs_modal_items_title'] = 'Requested Items';
$lang['pr_abs_modal_po_title'] = 'Purchase Order Numbers';
$lang['pr_abs_modal_winners_title'] = 'Winning Suppliers';
$lang['pr_abs_modal_close'] = 'Close';
$lang['pr_abs_inline_empty'] = '—';
$lang['pr_abs_po_vendor'] = 'Vendor';
$lang['pr_abs_po_status'] = 'Status';
$lang['pr_abs_po_open'] = 'Open';
$lang['pr_abs_winner_items'] = 'Won Items';
$lang['pr_abs_winner_quantity'] = 'Quantity';
$lang['pr_abs_winner_unit'] = 'Unit of Measurement';
$lang['pr_abs_winner_unit_price'] = 'Unit Price';
$lang['pr_abs_winner_quoted_amount'] = 'Quoted Amount';
$lang['pr_abs_item_qty'] = 'Qty';
$lang['pr_abs_item_unit'] = 'Unit';
$lang['pr_abs_item_name'] = 'Item';
$lang['pr_abs_item_description'] = 'Description';
$lang['pr_abs_pagination_meta'] = 'Showing page %s of %s | Total records: %s';

// Modified by Raffy Pacate on May 17
// ─── Process Menus ───────────────────────────────────────────────
$lang['pr_twg_process'] = 'TWG Process';
$lang['pr_accounting_process'] = 'Accounting Process';
$lang['pr_budget_process'] = 'Budget Process';
$lang['pr_property_process'] = 'Property Process';
$lang['pr_queue_rfq_review'] = 'RFQ Review';
$lang['pr_queue_abstract_review'] = 'Abstract Review';
$lang['pr_queue_dv_review'] = 'DV Review';
$lang['pr_queue_bur_review'] = 'BUR Review';
$lang['pr_queue_ors_review'] = 'ORS Review';
$lang['pr_queue_iar_review'] = 'IAR Review';
$lang['pr_queue_ris_review'] = 'RIS Review';
$lang['pr_queue_title_rfq_review'] = 'RFQ Review';
$lang['pr_queue_title_abstract_review'] = 'Abstract Review';
$lang['pr_queue_title_dv_review'] = 'DV Review';
$lang['pr_queue_title_bur_review'] = 'BUR Review';
$lang['pr_queue_title_ors_review'] = 'ORS Review';
$lang['pr_queue_title_iar_review'] = 'IAR Review';
$lang['pr_queue_title_ris_review'] = 'RIS Review';
$lang['pr_queue_subtitle_rfq_review'] = 'Open or revisit the RFQ comparison reviews assigned to you as TWG.';
$lang['pr_queue_subtitle_abstract_review'] = 'Abstract of Quotations pages that are open to you as the assigned TWG reviewer for comments and discussion.';
$lang['pr_queue_subtitle_dv_review'] = 'Open Disbursement Voucher workspaces for PRs you want to review.';
$lang['pr_queue_subtitle_bur_review'] = 'Open Budget Utilization Request workspaces for PRs you want to review.';
$lang['pr_queue_subtitle_ors_review'] = 'Open Obligation Request and Status workspaces for PRs you want to review.';
$lang['pr_queue_subtitle_iar_review'] = 'Open Inspection and Acceptance Report workspaces for PRs you want to review.';
$lang['pr_queue_subtitle_ris_review'] = 'Open Requisition and Issue Slip workspaces for PRs you want to review.';

// ─── Permissions ──────────────────────────────────────────────────
$lang['pr_permission_view']    = 'View Purchase Requests';
$lang['pr_permission_create']  = 'Create Purchase Requests';
$lang['pr_permission_edit']    = 'Edit Purchase Requests';
$lang['pr_permission_delete']  = 'Delete Purchase Requests';
$lang['pr_permission_approve'] = 'Approve Purchase Requests';

// ─── Page Titles ──────────────────────────────────────────────────
$lang['pr_create_purchase_request'] = 'Create Purchase Request';
$lang['pr_edit_purchase_request']   = 'Edit Purchase Request';
$lang['pr_view_purchase_request']   = 'View Purchase Request';
$lang['pr_all_purchase_requests']   = 'All Purchase Requests';

// ─── Success / Error Messages ─────────────────────────────────────
$lang['pr_created_successfully']  = 'Purchase Request created successfully.';
$lang['pr_updated_successfully']  = 'Purchase Request updated successfully.';
$lang['pr_deleted_successfully']  = 'Purchase Request deleted successfully.';
$lang['pr_create_failed']         = 'Failed to create Purchase Request. Please try again.';
$lang['pr_ppmp_not_eligible']     = 'The selected PPMP is not eligible for a Purchase Request. It must be fully approved (Stage 11).';

// ─── Submit / Workflow ────────────────────────────────────────────
$lang['pr_submitted_successfully'] = 'Purchase Request submitted to Department Head for review.';
$lang['pr_submit_failed']          = 'Failed to submit Purchase Request.';
$lang['pr_not_submittable']        = 'This Purchase Request cannot be submitted at its current stage.';
$lang['pr_not_editable']           = 'This Purchase Request cannot be edited. Only draft requests can be modified.';
$lang['pr_no_items_to_submit']     = 'Please select at least one item before submitting the Purchase Request.';

// ─── Approval Actions ─────────────────────────────────────────────
$lang['pr_action_recorded']    = 'Action recorded successfully.';
$lang['pr_action_failed']      = 'Failed to record action. Please try again.';
$lang['pr_select_return_stage'] = 'Please select a stage to return this request to.';
$lang['pr_notification_stage_attention'] = 'PR requires your attention - %s (%s)';
$lang['pr_notification_returned_attention'] = 'PR returned to you - %s (%s)';
$lang['pr_notification_aoq_comment'] = 'Abstract of Quotations for %s has %s new comment(s).';
$lang['pr_notification_end_user_delegate_request'] = 'End-user delegation request from %s.';
$lang['pr_notification_end_user_delegate_accepted'] = '%s accepted your end-user delegation request.';
$lang['pr_notification_end_user_delegate_rejected'] = '%s rejected your end-user delegation request.';
$lang['pr_notification_end_user_delegate_revoked'] = "%s revoked your delegated authority. You no longer have access to sign or approve on this end user's behalf.";

// ─── PR Number ───────────────────────────────────────────────────
$lang['pr_number_assigned']      = 'PR Number assigned successfully. Purchase Request is now complete.';
$lang['pr_number_assign_failed'] = 'Failed to assign PR Number. Please try again.';
$lang['pr_not_at_bac_stage']     = 'This request must be at BAC Secretariat Review stage before assigning a PR Number.';
$lang['pr_number_required']      = 'PR Number is required when auto-generation is disabled.';

// ─── Stages ───────────────────────────────────────────────────────
$lang['pr_stage_draft']       = 'Draft';
$lang['pr_stage_submitted']   = 'Submitted';
$lang['pr_stage_dept_head']   = 'Dept Head Review';
$lang['pr_stage_bac_review']  = 'BAC Secretariat Review';
$lang['pr_stage_completed']   = 'PR Number Assigned';

// ─── Misc Labels ─────────────────────────────────────────────────
$lang['pr_requestor']          = 'Requestor';
$lang['pr_department']         = 'Department';
$lang['pr_fund_cluster']       = 'Fund Cluster';
$lang['pr_general_description'] = 'General Description';
$lang['pr_purpose']            = 'Purpose';
$lang['pr_abc_amount']         = 'ABC Amount';
$lang['pr_pr_number']          = 'PR Number';
$lang['pr_pr_date']            = 'PR Date';
$lang['pr_ppmp_reference']     = 'PPMP Reference';
$lang['pr_items']              = 'Items';
$lang['pr_no_requests_found']  = 'No purchase requests found.';
$lang['pr_no_items_found']     = 'No items found for this Purchase Request.';

// Modified by Raffy Pacate on May 17
// ─── RFQ Tabs ────────────────────────────────────────────────────
$lang['pr_rfq_tab_draft'] = 'RFQ Preparation';
$lang['pr_rfq_tab_philgeps'] = 'PhilGEPS Record';
$lang['pr_rfq_tab_served'] = 'Process RFQ to Vendors';
$lang['pr_rfq_tab_quotations'] = 'Vendors Quotations Encoding';
$lang['pr_rfq_tab_review'] = 'Comparison Review Result';
$lang['pr_rfq_tab_signature'] = 'Abstract of Quotation Review and Approval';

// Modified by Raffy Pacate on May 17
// ─── RFQ Draft Tab ───────────────────────────────────────────────
$lang['pr_rfq_button_edit_draft_header'] = 'Edit Draft Header';
$lang['pr_rfq_button_save_draft'] = 'Save Draft';

// Modified by Raffy Pacate on May 17
// ─── RFQ PhilGEPS Tab ────────────────────────────────────────────
$lang['pr_rfq_button_save_philgeps_record'] = 'Save PhilGEPS Record';
$lang['pr_rfq_button_mark_philgeps_complete'] = 'Mark PhilGEPS Complete';

// Modified by Raffy Pacate on May 17
// ─── RFQ Served Tab ──────────────────────────────────────────────
$lang['pr_rfq_button_mark_philgeps_posting_done'] = 'Mark PhilGEPS Posting Done';
$lang['pr_rfq_button_reopen_philgeps_posting'] = 'Reopen PhilGEPS Posting';
$lang['pr_rfq_button_open_vendor_registry'] = 'Open Vendor Registry';
$lang['pr_rfq_button_register_new_vendor'] = 'Register New Vendor';
$lang['pr_rfq_button_manage_vendor_documents'] = 'Manage Vendor Documents';
$lang['pr_rfq_button_view_document'] = 'View';
$lang['pr_rfq_button_save_link'] = 'Save';
$lang['pr_rfq_button_remove_link'] = 'Remove';
$lang['pr_rfq_button_add_vendor_served'] = 'Add Vendor Served';
$lang['pr_rfq_button_print_request_for_quotation'] = 'Print Request for Quotation';
$lang['pr_rfq_button_remove'] = 'Remove';
$lang['pr_rfq_save_vendors'] = 'Save Vendors';
$lang['pr_rfq_submit_to_buyers_clerk_for_encoding'] = 'Submit to Buyers Clerk for Encoding';
$lang['pr_rfq_served_guidance_actions'] = 'Use <strong>%s</strong> while the served list is still being maintained. Use <strong>%s</strong> only when this tab is finalized for the current RFQ cycle.';

// Modified by Raffy Pacate on May 17
// ─── RFQ Quotations Tab ──────────────────────────────────────────
$lang['pr_rfq_button_save_quotations'] = 'Save Quotations';
$lang['pr_rfq_button_request_twg_review'] = 'Request for Technical Working Group Review';
$lang['pr_rfq_button_mark_canvass_complete'] = 'Mark %s Canvass Complete';
$lang['pr_rfq_button_reopen_canvass'] = 'Reopen Canvass';

// Modified by Raffy Pacate on May 17
// ─── RFQ Review Tab ──────────────────────────────────────────────
$lang['pr_rfq_button_print_preview'] = 'Print Preview';
$lang['pr_rfq_button_post_review_comment'] = 'Post Review Comment';
$lang['pr_rfq_button_finalize_lock_twg_review'] = 'Finalize and Lock Technical Working Group Review';
$lang['pr_rfq_button_retract_reopen_twg_review'] = 'Retract and Reopen Technical Working Group Review';
$lang['pr_rfq_button_unlock_supplier_quotations'] = 'Unlock Supplier Quotations for Changes';

// Modified by Raffy Pacate on May 17
// ─── RFQ Buyer Review Tab ────────────────────────────────────────
$lang['pr_rfq_button_post_comment'] = 'Post Comment';
$lang['pr_rfq_button_finalize_recommendation'] = 'Finalize %s';

// Modified by Raffy Pacate on May 17
// ─── RFQ Signature Tab ───────────────────────────────────────────
$lang['pr_rfq_button_open_comparison_review_matrix'] = 'Open Comparison Review Matrix';
$lang['pr_rfq_button_open_bac_vendor_review'] = 'Open BAC Vendor Review';
$lang['pr_rfq_button_open_documentary_compliance_review'] = 'Open Documentary Compliance Review';
$lang['pr_rfq_button_revoke_bac_acknowledgement'] = 'Revoke BAC Acknowledgement';
$lang['pr_rfq_button_acknowledge_vendor_quotation'] = 'Acknowledge Vendor Quotation';

// Modified by Raffy Pacate on May 17
// ─── RFQ Section Labels ──────────────────────────────────────────
$lang['pr_rfq_section_twg_assistance_selection'] = 'TWG Assistance Selection';
$lang['pr_rfq_section_purchase_request_items'] = 'Purchase Request Items';
$lang['pr_rfq_section_rfq_header'] = 'RFQ Header';
$lang['pr_rfq_section_draft_summary'] = 'Draft Summary';
$lang['pr_rfq_section_philgeps_posting_milestone'] = 'PhilGEPS Posting Milestone';
$lang['pr_rfq_section_vendor_proposal_index'] = 'Vendor Proposal Index';
$lang['pr_rfq_section_required_documentary_requirements_mapping'] = 'Required Documentary Requirements Mapping';
$lang['pr_rfq_section_register_vendor_quotations'] = 'Register Vendor Quotations';
$lang['pr_rfq_section_canvass_milestone'] = '%s Canvass Milestone';
$lang['pr_rfq_section_rfq_twg_coordination_comments'] = 'RFQ / TWG Coordination Comments';
$lang['pr_rfq_section_review_comment'] = '%s Comment';
$lang['pr_rfq_section_general_evaluation_report_attachments'] = 'General Evaluation Report Attachments';
$lang['pr_rfq_section_philgeps_record'] = 'PhilGEPS Record';
$lang['pr_rfq_section_abstract_review_approval'] = 'Abstract of Quotation Review and Approval';
$lang['pr_rfq_section_abstract_summary_for_signature'] = 'Abstract of Quotations Summary for Signature';
$lang['pr_rfq_section_signature_what_to_do_here'] = 'What To Do Here';
$lang['pr_rfq_section_signature_who_signs_next'] = 'Who Signs Next';
$lang['pr_rfq_section_signature_review_action'] = 'Review Action';
$lang['pr_rfq_section_signature_bac_verification_action'] = 'BAC Verification Action';
$lang['pr_rfq_section_signature_comparison_review_matrix'] = 'Comparison Review Matrix';
$lang['pr_rfq_section_signature_vendor_documentary_compliance'] = 'Vendor Documentary Compliance';
$lang['pr_rfq_section_signature_bac_vendor_review'] = 'BAC Vendor Review';
$lang['pr_rfq_section_purpose'] = 'Purpose';
$lang['pr_rfq_section_procured_items'] = 'Procured Items';
$lang['pr_rfq_section_twg_recommended_vendors_award_basis'] = 'TWG / Recommended Vendors and Award Basis';
$lang['pr_rfq_section_signature_progress'] = 'Approve and Sign';

// Modified by Raffy Pacate on May 17
// ─── RFQ Modal Titles ────────────────────────────────────────────
$lang['pr_rfq_modal_print_request_for_quotation'] = 'Print Request for Quotation';
$lang['pr_rfq_modal_attachment_viewer'] = 'Attachment Viewer';
$lang['pr_rfq_modal_comparison_review_result_matrix'] = 'Comparison Review Result Matrix';
$lang['pr_rfq_modal_vendor_documentary_compliance_review'] = 'Vendor Documentary Compliance Review';
$lang['pr_rfq_modal_bac_vendor_review_acknowledgement'] = 'BAC Vendor Review and Quotation Acknowledgement';
