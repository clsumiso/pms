
SET FOREIGN_KEY_CHECKS = 0;

-- Bridge / cross-module
TRUNCATE TABLE `tblprocurement_purchase_requests`;

-- PR workflow + activity + unread state
TRUNCATE TABLE `tblpr_workflow_route_staff`;
TRUNCATE TABLE `tblpr_workflow_step_assignments`;
TRUNCATE TABLE `tblpr_workflow_routes`;
TRUNCATE TABLE `tblpr_workflow_steps`;
TRUNCATE TABLE `tblpr_step_audit`;
TRUNCATE TABLE `tblpr_step_returns`;
TRUNCATE TABLE `tblpr_activity_log`;
TRUNCATE TABLE `tblpr_approvals`;
TRUNCATE TABLE `tblpr_attention_states`;
TRUNCATE TABLE `tblpr_request_flags`;

-- PR documents + access/signoff tracking
TRUNCATE TABLE `tblpr_document_access`;
TRUNCATE TABLE `tblpr_document_view_log`;
TRUNCATE TABLE `tblpr_document_duki`;
TRUNCATE TABLE `tblpr_document_signoffs`;
TRUNCATE TABLE `tblpr_documents`;

-- RFQ / quotation flow
TRUNCATE TABLE `tblpr_vendor_quotation_items`;
TRUNCATE TABLE `tblpr_vendor_quotation_attachments`;
TRUNCATE TABLE `tblpr_vendor_quotations`;
TRUNCATE TABLE `tblpr_rfq_recipients`;
TRUNCATE TABLE `tblpr_rfqs`;

-- Abstract / PO / financial / inventory docs
TRUNCATE TABLE `tblpr_abstract_items`;
TRUNCATE TABLE `tblpr_abstracts`;
TRUNCATE TABLE `tblpr_purchase_order_items`;
TRUNCATE TABLE `tblpr_purchase_orders`;
TRUNCATE TABLE `tblpr_financial_document_items`;
TRUNCATE TABLE `tblpr_financial_documents`;
TRUNCATE TABLE `tblpr_inventory_document_items`;
TRUNCATE TABLE `tblpr_inventory_documents`;

-- PR line items + parent PR
TRUNCATE TABLE `tblpr_request_items`;
TRUNCATE TABLE `tblpr_requests`;

-- PPMP unread state
TRUNCATE TABLE `tblprocurement_ppmp_attention_states`;

-- PPMP item-level attachments + items
TRUNCATE TABLE `tblprocurement_ppmp_item_attachments`;
TRUNCATE TABLE `tblprocurement_ppmp_items`;
TRUNCATE TABLE `tblprocurement_ppmp_common_items`;

-- PPMP documents/comments/approvals
TRUNCATE TABLE `tblprocurement_ppmp_attachments`;
TRUNCATE TABLE `tblprocurement_ppmp_comments`;
TRUNCATE TABLE `tblprocurement_ppmp_approvals`;

-- Parent PPMP table
TRUNCATE TABLE `tblprocurement_ppmp`;

SET FOREIGN_KEY_CHECKS = 1;

-- Optional verification
SELECT 'tblprocurement_ppmp' AS table_name, COUNT(*) AS remaining_rows FROM `tblprocurement_ppmp`
UNION ALL
SELECT 'tblpr_requests' AS table_name, COUNT(*) AS remaining_rows FROM `tblpr_requests`
UNION ALL
SELECT 'tblprocurement_purchase_requests' AS table_name, COUNT(*) AS remaining_rows FROM `tblprocurement_purchase_requests`;
