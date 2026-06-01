<?php

defined('BASEPATH') or exit('No direct script access allowed');

// ─── MODULE LABEL ────────────────────────────────────────────────────────────
$lang['purchase_request']             = 'Purchase Request';
$lang['purchase_requests']            = 'Purchase Requests';
$lang['create_purchase_request']      = 'Create Purchase Request';
$lang['pr']                           = 'PR';
$lang['pr_number']                    = 'PR Number';
$lang['pr_number_format']             = 'PR Number Format';
$lang['pr_number_format_help']        = 'Use {YY} for 2-digit year, {####} for zero-padded sequence. e.g. PR-{YY}-{####}';
$lang['pr_created_successfully']      = 'Purchase Request created successfully.';
$lang['pr_mop_required']              = 'Mode of Procurement is required.';
$lang['pr_step_advanced']             = 'Step advanced successfully.';
$lang['pr_step_returned']             = 'Step returned successfully.';
$lang['pr_comment_posted']            = 'Comment posted.';
$lang['pr_comment_too_short']         = 'Comment must be at least 5 characters.';
$lang['pr_document_uploaded']         = 'Document uploaded successfully.';
$lang['pr_access_denied']             = 'You do not have access to this Purchase Request.';
$lang['pr_not_your_turn']             = 'It is not your turn to act on this step.';
$lang['pr_print_access_denied']       = 'You do not have permission to print this document.';
$lang['pr_rfq_created']               = 'RFQ created successfully.';
$lang['pr_duki_generation_failed']    = 'DUKI generation failed. Step was not advanced.';
$lang['pr_settings_saved']            = 'Purchase Request settings saved.';
$lang['pr_word_challenge_failed']     = 'Word challenge failed. Settings were not saved.';
$lang['pr_delegation_saved']          = 'Signatory delegation saved.';
$lang['pr_delegation_deleted']        = 'Signatory delegation removed.';

// ─── FIELDS ──────────────────────────────────────────────────────────────────
$lang['total_abc']                    = 'Total ABC';
$lang['approved_budget_contract']     = 'Approved Budget for the Contract';
$lang['fund_source']                  = 'Fund Source';
$lang['mode_of_procurement']          = 'Mode of Procurement (MOP)';
$lang['select_mop']                   = 'Select Mode of Procurement';
$lang['is_eprocess']                  = 'e-Process';
$lang['is_in_ppmp']                   = 'In PPMP';
$lang['yes_in_ppmp']                  = 'In PPMP';
$lang['not_in_ppmp']                  = 'NOT in PPMP';
$lang['ppmp_line_item']               = 'PPMP Line Item';
$lang['select_ppmp_line_item']        = 'Select PPMP Line Item';
$lang['qty_requested']                = 'Quantity Requested';
$lang['qty']                          = 'Qty';
$lang['ppmp_remaining_qty']           = 'Remaining PPMP Quantity';
$lang['internally_funded']            = 'Internally Funded';
$lang['externally_funded']            = 'Externally Funded';
$lang['select_fund_source']           = 'Select Fund Source';
$lang['submit_purchase_request']      = 'Submit Purchase Request';
$lang['submitting']                   = 'Submitting…';
$lang['saving']                       = 'Saving…';
$lang['back_to_pr']                   = 'Back to PR';
$lang['none']                         = 'None';

// ─── PPMP QUANTITY VALIDATION ────────────────────────────────────────────────
$lang['pr_qty_exceeds_ppmp']          = 'Quantity exceeds available PPMP allocation.';
$lang['pr_qty_exceeds_remaining']     = 'Requested quantity exceeds remaining PPMP quantity.';
$lang['pr_qty_breakdown_intro']       = 'The following PRs are consuming this PPMP line item:';
$lang['ppmp_total_qty']               = 'PPMP Total Qty';
$lang['qty_consumed']                 = 'Qty Consumed';
$lang['qty_remaining']                = 'Qty Remaining';
$lang['consuming_prs']                = 'Consuming PRs';
$lang['remaining']                    = 'Remaining';

// ─── WORKFLOW ────────────────────────────────────────────────────────────────
$lang['workflow_steps']               = 'Workflow Steps';
$lang['current_step']                 = 'Current Step';
$lang['your_action']                  = 'Your Action';
$lang['advance_step']                 = 'Advance Step';
$lang['return_to_previous_step']      = 'Return to Previous Step';
$lang['reason_for_return']            = 'Reason for Return';
$lang['return_reason_placeholder']    = 'Enter the reason for returning this step (minimum 10 characters)…';
$lang['return_reason_min_chars']      = 'Reason must be at least 10 characters.';
$lang['confirm_return']               = 'Confirm Return';
$lang['skipped']                      = 'Skipped';
$lang['notes']                        = 'Notes';
$lang['status']                       = 'Status';
$lang['date_created']                 = 'Date Created';
$lang['requestor']                    = 'Requestor';
$lang['options']                      = 'Options';
$lang['view']                         = 'View';

// ─── DOCUMENTS ───────────────────────────────────────────────────────────────
$lang['documents']                    = 'Documents';
$lang['document']                     = 'Document';
$lang['document_label']               = 'Document Label';
$lang['uploaded_by']                  = 'Uploaded By';
$lang['uploaded_at']                  = 'Uploaded At';
$lang['file']                         = 'File';
$lang['upload']                       = 'Upload';
$lang['access_roles']                 = 'Roles with Access';
$lang['no_documents_uploaded']        = 'No documents uploaded yet.';

// ─── PRINTABLE DOCUMENTS ─────────────────────────────────────────────────────
$lang['printable_documents']          = 'Printable Documents';
$lang['print_rfq']                    = 'Print RFQ';
$lang['print_abstract']               = 'Print Abstract of Quotation';
$lang['print_po']                     = 'Print Purchase Order';
$lang['print_ors']                    = 'Print ORS';
$lang['print_bur']                    = 'Print BUR';
$lang['print_dv']                     = 'Print DV';
$lang['print_iar']                    = 'Print IAR';
$lang['print_ris']                    = 'Print RIS';
$lang['no_printable_docs']            = 'No printable documents available for your role.';

// ─── ACTIVITY LOG ────────────────────────────────────────────────────────────
$lang['activity_log']                 = 'Activity Log';
$lang['post_a_comment']               = 'Post a comment…';
$lang['post']                         = 'Post';
$lang['no_activity_yet']              = 'No activity recorded yet.';

// ─── RFQ ─────────────────────────────────────────────────────────────────────
$lang['rfqs']                         = 'RFQs';
$lang['rfq']                          = 'RFQ';
$lang['create_rfq']                   = 'Create RFQ';
$lang['rfq_type']                     = 'RFQ Type';
$lang['select_rfq_type']              = 'Select RFQ Type';
$lang['rfq_number']                   = 'RFQ Number';
$lang['rfq_number_format']            = 'RFQ Number Format';
$lang['published_date']               = 'Published Date';
$lang['closing_date']                 = 'Closing Date';
$lang['philgeps_posted']              = 'PhilGEPS Posted';
$lang['rfq_items']                    = 'RFQ Items';
$lang['no_rfq_items_yet']             = 'No items added to this RFQ yet.';
$lang['no_rfqs_yet']                  = 'No RFQs created yet.';
$lang['general_name']                 = 'General Name';
$lang['uom']                          = 'Unit of Measure';
$lang['required_specification']       = 'Required Specification';
$lang['unit_cost']                    = 'Unit Cost';
$lang['bidder_brand_model']           = 'Bidder Brand/Model/Spec';
$lang['quoted_unit_price']            = 'Quoted Unit Price';
$lang['total_quoted_price']           = 'Total Quoted Price';

// ─── DUKI ────────────────────────────────────────────────────────────────────
$lang['duki_verification']            = 'Document Key (DUKI) Verification';
$lang['duki_valid']                   = 'This document key is valid and verified.';
$lang['duki_not_found']               = 'Document key not found.';
$lang['duki_not_found_desc']          = 'The DUKI code you entered could not be found in the system. Please check the code and try again.';
$lang['document_type']                = 'Document Type';
$lang['pr_id']                        = 'PR Reference';
$lang['signed_by']                    = 'Signed By';
$lang['date_signed']                  = 'Date Signed';
$lang['verified']                     = 'Verified';
$lang['revoked']                      = 'Revoked';

// ─── SETTINGS ────────────────────────────────────────────────────────────────
$lang['pr_settings']                  = 'Purchase Request Settings';
$lang['number_formats']               = 'Number Formats';
$lang['process_settings']             = 'Process Settings';
$lang['duki_settings']                = 'DUKI Settings';
$lang['duki_position']                = 'DUKI Code Position';
$lang['below_signature']              = 'Below Signature';
$lang['above_signature']              = 'Above Signature';
$lang['eprocess_enabled']             = 'Emergency Process (e-Process) Enabled';
$lang['canvassing_deadline_days']     = 'Canvassing Deadline (Days)';
$lang['canvassing_warning_threshold_days'] = 'Warning Threshold Before Deadline (Days)';
$lang['ors_number_format']            = 'ORS Number Format';
$lang['bur_number_format']            = 'BUR Number Format';
$lang['rfq_types']                    = 'RFQ Types';
$lang['procurement_modes']            = 'Procurement Modes';
$lang['workflow_conditions']          = 'Workflow Routing Conditions (Step 5)';
$lang['condition_code']               = 'Condition Code';
$lang['abc_range']                    = 'ABC Range';
$lang['next_step']                    = 'Routes To';
$lang['section_reference']            = 'Section Reference';
$lang['category']                     = 'Category';
$lang['save_settings']                = 'Save Settings';
$lang['enabled']                      = 'Enabled';
$lang['disabled']                     = 'Disabled';
$lang['active']                       = 'Active';
$lang['inactive']                     = 'Inactive';

// ─── WORD CHALLENGE ──────────────────────────────────────────────────────────
$lang['pr_number_retroactive_change'] = 'PR Number Format — Retroactive Change';
$lang['word_challenge_instructions']  = 'This change is irreversible. To confirm, type the phrase below exactly:';
$lang['word_challenge_label']         = 'Type this phrase to confirm:';
$lang['word_challenge_input_placeholder'] = 'Type the phrase above exactly…';
$lang['confirm_retroactive_change']   = 'Confirm Retroactive Change';
$lang['cancel']                       = 'Cancel';

// ─── DELEGATION ──────────────────────────────────────────────────────────────
$lang['signatory_delegations']        = 'Signatory Delegations';
$lang['delegation_role_from']         = 'Delegating Role';
$lang['delegation_role_to']           = 'Receiving Role';
$lang['delegation_user']              = 'Delegated To (User)';
$lang['delegation_condition']         = 'Condition';
$lang['delegation_valid_from']        = 'Valid From';
$lang['delegation_valid_until']       = 'Valid Until';
$lang['add_delegation']               = 'Add Delegation';
$lang['edit_delegation']              = 'Edit Delegation';
$lang['revoke_delegation']            = 'Revoke';
$lang['no_delegations']               = 'No signatory delegations configured.';

// ─── STEP 5 CONDITION SELECTOR ───────────────────────────────────────────────
$lang['select_process_route']         = 'Select Process Route';
$lang['step5_card_title']             = 'Routing Conditions for This PR';
$lang['step5_abc_label']              = 'Approved Budget for the Contract (ABC)';
$lang['step5_fund_label']             = 'Fund Source';
$lang['step5_in_ppmp_label']          = 'In PPMP?';
$lang['step5_match_found']            = 'Matching Route Found';
$lang['step5_no_match']               = 'No matching condition. Contact BAC SEC ADMIN.';
$lang['step5_apply_route']            = 'Apply This Route';
$lang['step5_routes_to']              = 'Routes to';
