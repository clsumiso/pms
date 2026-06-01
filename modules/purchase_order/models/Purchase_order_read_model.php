<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Purchase_order_read_model extends CI_Model
{
    /**
     * Loads upstream PR and PPMP readers used to assemble PO pages from finalized procurement data.
     */
    public function __construct()
    {
        parent::__construct();
        $this->load->model('procurement_request/Procurement_request_model', 'pr_model');
        $this->load->model('procurement/Procurement_model', 'procurement_model');
        require_once(module_dir_path('procurement_request') . 'helpers/procurement_request_helper.php');
        require_once(module_dir_path('procurement') . 'helpers/procurement_helper.php');
    }

    /**
     * Returns dashboard counters for completed and in-progress module-owned purchase orders.
     */
    public function get_dashboard_summary()
    {
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        $summary = [
            'in_progress_count' => 0,
            'completed_count' => 0,
            'all_count' => 0,
            'pending_pr_count' => count($this->get_pending_pr_rows()),
            'recent_purchase_orders' => [],
        ];

        if (!$this->db->table_exists($table)) {
            return $summary;
        }

        $summary['all_count'] = (int) $this->db->count_all($table);
        $summary['completed_count'] = (int) $this->db->where('status', 'completed')->count_all_results($table);
        $summary['in_progress_count'] = max(0, $summary['all_count'] - $summary['completed_count']);
        $summary['recent_purchase_orders'] = $this->db->select('po.*, pr.pr_number, pr.purpose, pp.control_number AS ppmp_control_number, rfq.rfq_number, ' . $vendorNameColumn . ' AS company_name, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = po.pr_id', 'left')
            ->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->order_by('po.updated_at', 'DESC')
            ->limit(8)
            ->get()
            ->result_object();

        return $summary;
    }

    /**
     * Returns PR rows whose current workflow step is Purchase Order Preparation.
     */
    public function get_pending_pr_rows()
    {
        $requests = $this->pr_model->get_requests();
        $rows = [];

        foreach ($requests as $request) {
            $current_step = $this->pr_model->get_current_workflow_step((int) $request->id);
            if ((string) ($current_step->step_code ?? '') !== 'purchase_order') {
                continue;
            }

            $request->current_step = $current_step;
            $request->ppmp_control_number = (string) ($request->ppmp_control_number ?? $request->ppmp_reference ?? '');
            $rfq = $this->pr_model->get_rfq_by_pr((int) $request->id);
            $request->rfq_number = (string) ($rfq->rfq_number ?? '');
            $rows[] = $request;
        }

        return $rows;
    }

    /**
     * Returns module-owned Purchase Order rows enriched with PR and vendor labels.
     */
    public function get_all_purchase_orders()
    {
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('po.*, pr.pr_number, pr.purpose, pp.control_number AS ppmp_control_number, rfq.rfq_number, CONCAT(s.firstname, " ", s.lastname) AS requestor_name, d.name AS department_name, ' . $vendorNameColumn . ' AS company_name, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = po.pr_id', 'left')
            ->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = pr.department_id', 'left')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->order_by('po.updated_at', 'DESC')
            ->get()
            ->result_object();
    }

    /**
     * Builds the PO monitoring dashboard payload with filters, sorting, search, and pagination.
     */
    public function get_po_monitoring_dashboard(array $filters = [])
    {
        $view = trim((string) ($filters['view'] ?? 'all')) ?: 'all';
        $sort = trim((string) ($filters['sort'] ?? 'recorded_desc')) ?: 'recorded_desc';
        $search = trim((string) ($filters['search'] ?? ''));
        $page = max(1, (int) ($filters['page'] ?? 1));
        $per_page = max(10, min(100, (int) ($filters['per_page'] ?? 25)));

        $all_rows = $this->get_po_monitoring_rows();
        $quick_filters = $this->build_po_monitoring_quick_filters($all_rows);
        $filtered_rows = $this->filter_po_monitoring_rows($all_rows, $view, $search);
        $sorted_rows = $this->sort_po_monitoring_rows($filtered_rows, $sort);

        $total = count($sorted_rows);
        $total_pages = max(1, (int) ceil($total / $per_page));
        if ($page > $total_pages) {
            $page = $total_pages;
        }

        $offset = ($page - 1) * $per_page;
        $rows = array_slice($sorted_rows, $offset, $per_page);

        return [
            'rows' => $rows,
            'view_type' => $view,
            'sort' => $sort,
            'search' => $search,
            'per_page' => $per_page,
            'quick_filters' => $quick_filters,
            'view_options' => [
                'all' => _l('purchase_order_monitoring_view_all'),
                'with_dv' => _l('purchase_order_monitoring_view_with_dv'),
                'no_dv' => _l('purchase_order_monitoring_view_no_dv'),
                'delivery_completed' => _l('purchase_order_monitoring_view_delivery_completed'),
                'payment_in_progress' => _l('purchase_order_monitoring_view_payment_in_progress'),
                'payment_paid' => _l('purchase_order_monitoring_view_payment_paid'),
            ],
            'sort_options' => [
                'recorded_desc' => _l('purchase_order_monitoring_sort_recorded_desc'),
                'recorded_asc' => _l('purchase_order_monitoring_sort_recorded_asc'),
                'po_asc' => _l('purchase_order_monitoring_sort_po_asc'),
                'po_desc' => _l('purchase_order_monitoring_sort_po_desc'),
                'pr_asc' => _l('purchase_order_monitoring_sort_pr_asc'),
                'pr_desc' => _l('purchase_order_monitoring_sort_pr_desc'),
                'rfq_asc' => _l('purchase_order_monitoring_sort_rfq_asc'),
                'rfq_desc' => _l('purchase_order_monitoring_sort_rfq_desc'),
                'abstract_asc' => _l('purchase_order_monitoring_sort_abstract_asc'),
                'abstract_desc' => _l('purchase_order_monitoring_sort_abstract_desc'),
                'ppmp_asc' => _l('purchase_order_monitoring_sort_ppmp_asc'),
                'ppmp_desc' => _l('purchase_order_monitoring_sort_ppmp_desc'),
                'dv_asc' => _l('purchase_order_monitoring_sort_dv_asc'),
                'dv_desc' => _l('purchase_order_monitoring_sort_dv_desc'),
                'contract_signing_asc' => _l('purchase_order_monitoring_sort_contract_signing_asc'),
                'contract_signing_desc' => _l('purchase_order_monitoring_sort_contract_signing_desc'),
                'issued_po_asc' => _l('purchase_order_monitoring_sort_issued_po_asc'),
                'issued_po_desc' => _l('purchase_order_monitoring_sort_issued_po_desc'),
                'dv_date_asc' => _l('purchase_order_monitoring_sort_dv_date_asc'),
                'dv_date_desc' => _l('purchase_order_monitoring_sort_dv_date_desc'),
                'conforme_asc' => _l('purchase_order_monitoring_sort_conforme_asc'),
                'conforme_desc' => _l('purchase_order_monitoring_sort_conforme_desc'),
                'delivery_completion_asc' => _l('purchase_order_monitoring_sort_delivery_completion_asc'),
                'delivery_completion_desc' => _l('purchase_order_monitoring_sort_delivery_completion_desc'),
                'award_notice_asc' => _l('purchase_order_monitoring_sort_award_notice_asc'),
                'award_notice_desc' => _l('purchase_order_monitoring_sort_award_notice_desc'),
                'delivery_terms_asc' => _l('purchase_order_monitoring_sort_delivery_terms_asc'),
                'delivery_terms_desc' => _l('purchase_order_monitoring_sort_delivery_terms_desc'),
                'vendor_asc' => _l('purchase_order_monitoring_sort_vendor_asc'),
                'vendor_desc' => _l('purchase_order_monitoring_sort_vendor_desc'),
                'office_asc' => _l('purchase_order_monitoring_sort_office_asc'),
                'office_desc' => _l('purchase_order_monitoring_sort_office_desc'),
                'fund_asc' => _l('purchase_order_monitoring_sort_fund_asc'),
                'fund_desc' => _l('purchase_order_monitoring_sort_fund_desc'),
                'buyer_asc' => _l('purchase_order_monitoring_sort_buyer_asc'),
                'buyer_desc' => _l('purchase_order_monitoring_sort_buyer_desc'),
                'payment_status_asc' => _l('purchase_order_monitoring_sort_payment_status_asc'),
                'payment_status_desc' => _l('purchase_order_monitoring_sort_payment_status_desc'),
                'amount_desc' => _l('purchase_order_monitoring_sort_amount_desc'),
                'amount_asc' => _l('purchase_order_monitoring_sort_amount_asc'),
            ],
            'pagination' => [
                'page' => $page,
                'per_page' => $per_page,
                'total' => $total,
                'total_pages' => $total_pages,
                'offset' => $offset,
            ],
        ];
    }

    /**
     * Loads all vendor-scoped PO rows together with monitoring metadata.
     */
    public function get_po_monitoring_rows()
    {
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('
                po.*,
                pr.pr_number,
                pr.created_at AS pr_created_at,
                pr.staff_id AS requestor_staff_id,
                pr.department_id,
                fs.name AS fund_source_name,
                d.name AS requesting_office,
                pp.id AS ppmp_id,
                pp.control_number AS ppmp_control_number,
                rfq.id AS rfq_id,
                rfq.rfq_number,
                q.committed_delivery_period,
                a.id AS abstract_id,
                a.abstract_number,
                a.prepared_at AS abstract_prepared_at,
                CONCAT(s.firstname, " ", s.lastname) AS requestor_name,
                ' . $vendorNameColumn . ' AS company_name
            ', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = po.pr_id', 'left')
            ->join(db_prefix() . 'procurement_ppmp pp', 'pp.id = pr.ppmp_id', 'left')
            ->join(db_prefix() . 'pr_rfqs rfq', 'rfq.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'pr_vendor_quotations q', 'q.id = po.quotation_id', 'left')
            ->join(db_prefix() . 'pr_abstracts a', 'a.pr_id = pr.id', 'left')
            ->join(db_prefix() . 'procurement_fund_sources fs', 'fs.id = pr.fund_source_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = pr.department_id', 'left')
            ->join(db_prefix() . 'staff s', 's.staffid = pr.staff_id', 'left')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->order_by('po.created_at', 'DESC')
            ->get()
            ->result_object();

        if (empty($rows)) {
            return [];
        }

        $pr_ids = [];
        $po_ids = [];
        foreach ($rows as $row) {
            $pr_ids[] = (int) ($row->pr_id ?? 0);
            $po_ids[] = (int) ($row->id ?? 0);
        }
        $pr_ids = array_values(array_unique(array_filter($pr_ids)));
        $po_ids = array_values(array_unique(array_filter($po_ids)));

        $po_items_map = $this->get_po_monitoring_items_map($po_ids);
        $dv_map = $this->get_po_monitoring_financial_document_map($pr_ids, 'dv');
        $iar_map = $this->get_po_monitoring_inventory_document_map($pr_ids, 'iar');
        $award_map = $this->get_po_monitoring_award_map($pr_ids);

        foreach ($rows as $row) {
            $pr_id = (int) ($row->pr_id ?? 0);
            $po_id = (int) ($row->id ?? 0);
            $row->assigned_buyer_name = $this->resolve_po_monitoring_buyer_name($pr_id);
            $requestor_context = $this->get_staff_assignment_context((int) ($row->requestor_staff_id ?? 0));
            $row->program_name = (string) ($requestor_context['program_name'] ?? '');
            if ((string) ($row->requesting_office ?? '') === '') {
                $row->requesting_office = (string) ($requestor_context['office_name'] ?? '');
            }

            $row->item_awarded_rows = $po_items_map[$po_id] ?? [];
            $row->item_awarded_preview = $this->build_po_monitoring_item_preview($row->item_awarded_rows);

            $dv = $dv_map[$pr_id] ?? null;
            $iar = $iar_map[$pr_id] ?? null;
            $award = $award_map[$pr_id] ?? null;

            $row->dv_document = $dv;
            $row->iar_document = $iar;
            $row->award_document = $award;

            $row->recorded_received_at = !empty($row->date_recorded_received)
                ? (string) $row->date_recorded_received
                : (string) ($row->created_at ?? '');
            $row->contract_signing_po_value = !empty($row->contract_signing_po_date) ? (string) $row->contract_signing_po_date : '';
            $row->issued_po_value = !empty($row->issued_po_date)
                ? (string) $row->issued_po_date
                : (string) ($row->po_date ?? '');
            $row->dv_date_value = (string) ($dv->document_date ?? '');
            $row->conforme_date_value = !empty($row->conforme_date)
                ? (string) $row->conforme_date
                : (string) ($dv->receipt_date ?? '');
            $row->delivery_completion_value = (string) ($iar->receipt_date ?? '');
            $row->notice_of_award_value = !empty($row->notice_of_award_date)
                ? (string) $row->notice_of_award_date
                : (string) ($award->awarded_at ?? '');
            $row->delivery_terms_value = (string) ($row->committed_delivery_period ?? '');
            $row->payment_status_value = $this->resolve_po_monitoring_payment_status($row, $dv);
            $row->remarks_entries = $this->build_po_monitoring_remarks_entries($row, $dv, $iar, $award);
            $row->has_dv = !empty($dv);
            $row->has_delivery_completed = !empty($iar) && !empty($iar->receipt_date);
        }

        return $rows;
    }

    public function filter_po_monitoring_rows(array $rows, $view = 'all', $search = '')
    {
        $view = trim((string) $view);
        $search = mb_strtolower(trim((string) $search));

        $rows = array_values(array_filter($rows, function ($row) use ($view) {
            switch ($view) {
                case 'with_dv':
                    return !empty($row->has_dv);
                case 'no_dv':
                    return empty($row->has_dv);
                case 'delivery_completed':
                    return !empty($row->has_delivery_completed);
                case 'payment_in_progress':
                    return (string) ($row->payment_status_value ?? '') === 'IN_PROGRESS';
                case 'payment_paid':
                    return (string) ($row->payment_status_value ?? '') === 'PAID';
                case 'all':
                default:
                    return true;
            }
        }));

        if ($search === '') {
            return $rows;
        }

        return array_values(array_filter($rows, function ($row) use ($search) {
            $haystacks = [
                (string) ($row->po_number ?? ''),
                (string) ($row->abstract_number ?? ''),
                (string) ($row->rfq_number ?? ''),
                (string) ($row->pr_number ?? ''),
                (string) ($row->ppmp_control_number ?? ''),
                (string) ($row->company_name ?? ''),
                (string) ($row->fund_source_name ?? ''),
                (string) ($row->requesting_office ?? ''),
                (string) ($row->assigned_buyer_name ?? ''),
                (string) ($row->delivery_terms_value ?? ''),
                (string) ($row->payment_status_value ?? ''),
                (string) ($row->program_name ?? ''),
                (string) ($row->dv_document->document_number ?? ''),
            ];

            foreach ($haystacks as $haystack) {
                if ($haystack !== '' && mb_stripos($haystack, $search) !== false) {
                    return true;
                }
            }

            foreach ((array) ($row->item_awarded_rows ?? []) as $item) {
                if (mb_stripos((string) ($item->item_name ?? ''), $search) !== false
                    || mb_stripos((string) ($item->description ?? ''), $search) !== false) {
                    return true;
                }
            }

            return false;
        }));
    }

    public function sort_po_monitoring_rows(array $rows, $sort = 'recorded_desc')
    {
        usort($rows, function ($left, $right) use ($sort) {
            switch ((string) $sort) {
                case 'recorded_asc':
                    return strtotime((string) ($left->recorded_received_at ?? '')) <=> strtotime((string) ($right->recorded_received_at ?? ''));
                case 'recorded_desc':
                    return strtotime((string) ($right->recorded_received_at ?? '')) <=> strtotime((string) ($left->recorded_received_at ?? ''));
                case 'po_asc':
                    return strcasecmp((string) ($left->po_number ?? ''), (string) ($right->po_number ?? ''));
                case 'po_desc':
                    return strcasecmp((string) ($right->po_number ?? ''), (string) ($left->po_number ?? ''));
                case 'pr_asc':
                    return strcasecmp((string) ($left->pr_number ?? ''), (string) ($right->pr_number ?? ''));
                case 'pr_desc':
                    return strcasecmp((string) ($right->pr_number ?? ''), (string) ($left->pr_number ?? ''));
                case 'rfq_asc':
                    return strcasecmp((string) ($left->rfq_number ?? ''), (string) ($right->rfq_number ?? ''));
                case 'rfq_desc':
                    return strcasecmp((string) ($right->rfq_number ?? ''), (string) ($left->rfq_number ?? ''));
                case 'abstract_asc':
                    return strcasecmp((string) ($left->abstract_number ?? ''), (string) ($right->abstract_number ?? ''));
                case 'abstract_desc':
                    return strcasecmp((string) ($right->abstract_number ?? ''), (string) ($left->abstract_number ?? ''));
                case 'ppmp_asc':
                    return strcasecmp((string) ($left->ppmp_control_number ?? ''), (string) ($right->ppmp_control_number ?? ''));
                case 'ppmp_desc':
                    return strcasecmp((string) ($right->ppmp_control_number ?? ''), (string) ($left->ppmp_control_number ?? ''));
                case 'dv_asc':
                    return strcasecmp((string) ($left->dv_document->document_number ?? ''), (string) ($right->dv_document->document_number ?? ''));
                case 'dv_desc':
                    return strcasecmp((string) ($right->dv_document->document_number ?? ''), (string) ($left->dv_document->document_number ?? ''));
                case 'contract_signing_asc':
                    return strtotime((string) ($left->contract_signing_po_value ?? '')) <=> strtotime((string) ($right->contract_signing_po_value ?? ''));
                case 'contract_signing_desc':
                    return strtotime((string) ($right->contract_signing_po_value ?? '')) <=> strtotime((string) ($left->contract_signing_po_value ?? ''));
                case 'issued_po_asc':
                    return strtotime((string) ($left->issued_po_value ?? '')) <=> strtotime((string) ($right->issued_po_value ?? ''));
                case 'issued_po_desc':
                    return strtotime((string) ($right->issued_po_value ?? '')) <=> strtotime((string) ($left->issued_po_value ?? ''));
                case 'dv_date_asc':
                    return strtotime((string) ($left->dv_date_value ?? '')) <=> strtotime((string) ($right->dv_date_value ?? ''));
                case 'dv_date_desc':
                    return strtotime((string) ($right->dv_date_value ?? '')) <=> strtotime((string) ($left->dv_date_value ?? ''));
                case 'conforme_asc':
                    return strtotime((string) ($left->conforme_date_value ?? '')) <=> strtotime((string) ($right->conforme_date_value ?? ''));
                case 'conforme_desc':
                    return strtotime((string) ($right->conforme_date_value ?? '')) <=> strtotime((string) ($left->conforme_date_value ?? ''));
                case 'delivery_completion_asc':
                    return strtotime((string) ($left->delivery_completion_value ?? '')) <=> strtotime((string) ($right->delivery_completion_value ?? ''));
                case 'delivery_completion_desc':
                    return strtotime((string) ($right->delivery_completion_value ?? '')) <=> strtotime((string) ($left->delivery_completion_value ?? ''));
                case 'award_notice_asc':
                    return strtotime((string) ($left->notice_of_award_value ?? '')) <=> strtotime((string) ($right->notice_of_award_value ?? ''));
                case 'award_notice_desc':
                    return strtotime((string) ($right->notice_of_award_value ?? '')) <=> strtotime((string) ($left->notice_of_award_value ?? ''));
                case 'delivery_terms_asc':
                    return strcasecmp((string) ($left->delivery_terms_value ?? ''), (string) ($right->delivery_terms_value ?? ''));
                case 'delivery_terms_desc':
                    return strcasecmp((string) ($right->delivery_terms_value ?? ''), (string) ($left->delivery_terms_value ?? ''));
                case 'vendor_asc':
                    return strcasecmp((string) ($left->company_name ?? ''), (string) ($right->company_name ?? ''));
                case 'vendor_desc':
                    return strcasecmp((string) ($right->company_name ?? ''), (string) ($left->company_name ?? ''));
                case 'office_asc':
                    return strcasecmp((string) ($left->requesting_office ?? ''), (string) ($right->requesting_office ?? ''));
                case 'office_desc':
                    return strcasecmp((string) ($right->requesting_office ?? ''), (string) ($left->requesting_office ?? ''));
                case 'fund_asc':
                    return strcasecmp((string) ($left->fund_source_name ?? ''), (string) ($right->fund_source_name ?? ''));
                case 'fund_desc':
                    return strcasecmp((string) ($right->fund_source_name ?? ''), (string) ($left->fund_source_name ?? ''));
                case 'buyer_asc':
                    return strcasecmp((string) ($left->assigned_buyer_name ?? ''), (string) ($right->assigned_buyer_name ?? ''));
                case 'buyer_desc':
                    return strcasecmp((string) ($right->assigned_buyer_name ?? ''), (string) ($left->assigned_buyer_name ?? ''));
                case 'payment_status_asc':
                    return strcasecmp((string) ($left->payment_status_value ?? ''), (string) ($right->payment_status_value ?? ''));
                case 'payment_status_desc':
                    return strcasecmp((string) ($right->payment_status_value ?? ''), (string) ($left->payment_status_value ?? ''));
                case 'amount_asc':
                    return ((float) ($left->total_amount ?? 0)) <=> ((float) ($right->total_amount ?? 0));
                case 'amount_desc':
                    return ((float) ($right->total_amount ?? 0)) <=> ((float) ($left->total_amount ?? 0));
                default:
                    return strtotime((string) ($right->recorded_received_at ?? '')) <=> strtotime((string) ($left->recorded_received_at ?? ''));
            }
        });

        return $rows;
    }

    /**
     * Returns all vendor-scoped module-owned PO headers under one PR.
     */
    public function get_purchase_orders_by_pr($pr_id)
    {
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('po.*, ' . $vendorNameColumn . ' AS company_name, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->where('po.pr_id', (int) $pr_id)
            ->order_by('po.updated_at', 'DESC')
            ->get()
            ->result_object();

        foreach ($rows as $row) {
            $row->items = $this->get_purchase_order_items((int) ($row->id ?? 0));
        }

        return $rows;
    }

    protected function build_po_monitoring_quick_filters(array $rows)
    {
        $counts = [
            'all' => count($rows),
            'with_dv' => 0,
            'no_dv' => 0,
            'delivery_completed' => 0,
            'payment_in_progress' => 0,
            'payment_paid' => 0,
        ];

        foreach ($rows as $row) {
            if (!empty($row->has_dv)) {
                $counts['with_dv']++;
            } else {
                $counts['no_dv']++;
            }

            if (!empty($row->has_delivery_completed)) {
                $counts['delivery_completed']++;
            }

            if ((string) ($row->payment_status_value ?? '') === 'IN_PROGRESS') {
                $counts['payment_in_progress']++;
            }

            if ((string) ($row->payment_status_value ?? '') === 'PAID') {
                $counts['payment_paid']++;
            }
        }

        return [
            ['value' => 'all', 'label' => _l('purchase_order_monitoring_view_all'), 'hint' => _l('purchase_order_monitoring_hint_all'), 'count' => $counts['all']],
            ['value' => 'with_dv', 'label' => _l('purchase_order_monitoring_view_with_dv'), 'hint' => _l('purchase_order_monitoring_hint_with_dv'), 'count' => $counts['with_dv']],
            ['value' => 'no_dv', 'label' => _l('purchase_order_monitoring_view_no_dv'), 'hint' => _l('purchase_order_monitoring_hint_no_dv'), 'count' => $counts['no_dv']],
            ['value' => 'delivery_completed', 'label' => _l('purchase_order_monitoring_view_delivery_completed'), 'hint' => _l('purchase_order_monitoring_hint_delivery_completed'), 'count' => $counts['delivery_completed']],
            ['value' => 'payment_in_progress', 'label' => _l('purchase_order_monitoring_view_payment_in_progress'), 'hint' => _l('purchase_order_monitoring_hint_payment_in_progress'), 'count' => $counts['payment_in_progress']],
            ['value' => 'payment_paid', 'label' => _l('purchase_order_monitoring_view_payment_paid'), 'hint' => _l('purchase_order_monitoring_hint_payment_paid'), 'count' => $counts['payment_paid']],
        ];
    }

    /**
     * Returns one vendor-scoped module-owned PO header under one PR.
     */
    public function get_purchase_order_by_pr_vendor($pr_id, $vendor_id)
    {
        $table = db_prefix() . 'po_purchase_orders';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        return $this->db->select('po.*, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->where('pr_id', (int) $pr_id)
            ->where('vendor_id', (int) $vendor_id)
            ->get()
            ->row();
    }

    /**
     * Returns one module-owned Purchase Order by id with vendor and Accounting signatory labels.
     */
    public function get_purchase_order_by_id($po_id)
    {
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        if (!$this->db->table_exists($table) || (int) $po_id <= 0) {
            return null;
        }

        $row = $this->db->select('po.*, ' . $vendorNameColumn . ' AS company_name, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name, pr.pr_number, pr.staff_id AS requestor_staff_id', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = po.pr_id', 'left')
            ->where('po.id', (int) $po_id)
            ->get()
            ->row();

        if ($row) {
            $row->items = $this->get_purchase_order_items((int) $row->id);
        }

        return $row;
    }

    /**
     * Returns true when at least one vendor-scoped PO already exists for the PR.
     */
    public function pr_has_purchase_orders($pr_id)
    {
        $table = db_prefix() . 'po_purchase_orders';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        return $this->db->where('pr_id', (int) $pr_id)->count_all_results($table) > 0;
    }

    /**
     * Loads module-owned Purchase Order items for the supplied PO id.
     */
    public function get_purchase_order_items($po_id)
    {
        $table = db_prefix() . 'po_purchase_order_items';
        if (!$this->db->table_exists($table) || (int) $po_id <= 0) {
            return [];
        }

        return $this->db->where('po_id', (int) $po_id)
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get($table)
            ->result_object();
    }

    /**
     * Builds the Purchase Order overview payload with PR/PPMP context, existing vendor PO cards, and completed approvals.
     */
    public function get_manage_context($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $pr = $this->pr_model->get_request($pr_id);
        if (!$pr) {
            return null;
        }

        $snapshot = $this->pr_model->get_pr_workflow_snapshot($pr_id);
        $ppmp = $this->procurement_model->get_ppmp((int) ($pr->ppmp_id ?? 0));
        $pr_items = $this->pr_model->get_items($pr_id);
        $pr_documents = $this->pr_model->get_pr_documents($pr_id);
        $ppmp_attachments = $ppmp ? $this->procurement_model->get_attachments((int) $ppmp->id) : [];
        $pr_history = $this->pr_model->get_approval_history($pr_id);
        $ppmp_history = $ppmp ? $this->procurement_model->get_approval_history((int) $ppmp->id) : [];
        $requestor_context = $this->get_staff_assignment_context((int) ($pr->staff_id ?? 0));
        $recommended_vendor_groups = $this->get_recommended_vendor_groups($pr_id);
        $purchase_orders = $this->get_purchase_orders_by_pr($pr_id);
        $poTotalsByVendor = [];

        foreach ($purchase_orders as $purchaseOrder) {
            $poTotalsByVendor[(int) ($purchaseOrder->vendor_id ?? 0)] = (float) ($purchaseOrder->total_amount ?? 0);
        }

        return [
            'pr' => $pr,
            'ppmp' => $ppmp,
            'snapshot' => $snapshot,
            'pr_items' => $pr_items,
            'pr_documents' => $pr_documents,
            'ppmp_attachments' => $ppmp_attachments,
            'requestor_context' => $requestor_context,
            'vendor_quotations' => (array) ($snapshot['quotations'] ?? []),
            'recommended_vendor_groups' => $recommended_vendor_groups,
            'purchase_orders' => $purchase_orders,
            'has_created_purchase_orders' => !empty($purchase_orders),
            'po_totals_by_vendor' => $poTotalsByVendor,
            'po_phase_summary' => $this->build_po_phase_summary($purchase_orders),
            'pr_approval_cards' => $this->build_pr_signatory_rows($pr_history),
            'ppmp_approval_cards' => $this->build_ppmp_signatory_rows($ppmp_history),
            'can_view_abstract' => $this->pr_model->can_print_document_type($pr, $staff_id, 'abstract'),
        ];
    }

    /**
     * Builds the dedicated PO encoding page payload for one active recommended vendor.
     */
    public function get_encoding_context($pr_id, $staff_id, $active_vendor_id = 0)
    {
        $context = $this->get_manage_context($pr_id, $staff_id);
        if (!$context) {
            return null;
        }

        $groups = $context['recommended_vendor_groups'];
        if (empty($groups)) {
            $context['active_vendor_group'] = null;
            return $context;
        }

        if ($active_vendor_id <= 0) {
            $active_vendor_id = (int) ($groups[0]['vendor_id'] ?? 0);
        }

        $activeGroup = null;
        foreach ($groups as $group) {
            if ((int) ($group['vendor_id'] ?? 0) === $active_vendor_id) {
                $activeGroup = $group;
                break;
            }
        }

        if (!$activeGroup) {
            $activeGroup = $groups[0];
            $active_vendor_id = (int) ($activeGroup['vendor_id'] ?? 0);
        }

        $existingPo = $this->get_purchase_order_by_pr_vendor($pr_id, $active_vendor_id);
        $existingItems = $existingPo ? $this->get_purchase_order_items((int) $existingPo->id) : [];
        $existingItemMap = [];
        foreach ($existingItems as $existingItem) {
            $existingItemMap[(int) ($existingItem->pr_item_id ?? 0)] = $existingItem;
        }

        $remainingMap = $this->get_remaining_quantity_map($pr_id, (int) ($existingPo->id ?? 0));
        $selectionRows = [];
        foreach ((array) ($activeGroup['rows'] ?? []) as $row) {
            $prItem = $row['pr_item'] ?? null;
            $quotationItem = $row['quotation_item'] ?? null;
            $prItemId = (int) ($prItem->id ?? 0);
            $existingSelection = $existingItemMap[$prItemId] ?? null;
            $remainingQty = (float) ($remainingMap[$prItemId] ?? (float) ($prItem->quantity ?? 0));
            $defaultQty = $existingSelection ? (float) ($existingSelection->quantity ?? 0) : min(
                max($remainingQty, 0),
                (float) ($quotationItem->quantity ?? $prItem->quantity ?? 0)
            );

            $selectionRows[] = [
                'pr_item' => $prItem,
                'quotation_item' => $quotationItem,
                'remaining_quantity' => $remainingQty,
                'selected_quantity' => $defaultQty,
                'selected' => $existingSelection ? 1 : ($defaultQty > 0 ? 1 : 0),
                'existing_item' => $existingSelection,
            ];
        }

        $context['active_vendor_id'] = $active_vendor_id;
        $context['active_vendor_group'] = $activeGroup;
        $context['existing_po'] = $existingPo;
        $context['selection_rows'] = $selectionRows;
        $context['remaining_quantity_map'] = $remainingMap;

        return $context;
    }

    /**
     * Returns a lightweight duplicate summary for a PO number check modal.
     */
    public function get_po_number_duplicate_summary($po_number, $exclude_po_id = 0)
    {
        $po_number = trim((string) $po_number);
        $table = db_prefix() . 'po_purchase_orders';
        $vendorNameColumn = $this->get_vendor_name_column('v');
        if ($po_number === '' || !$this->db->table_exists($table)) {
            return null;
        }

        $this->db->select('po.id, po.po_number, po.po_date, po.status, po.total_amount, pr.pr_number, ' . $vendorNameColumn . ' AS company_name, CONCAT(cf.firstname, " ", cf.lastname) AS certified_funds_name', false)
            ->from($table . ' po')
            ->join(db_prefix() . 'pr_requests pr', 'pr.id = po.pr_id', 'left')
            ->join(db_prefix() . 'pr_vendors v', 'v.id = po.vendor_id', 'left')
            ->join(db_prefix() . 'staff cf', 'cf.staffid = po.certified_funds_staff_id', 'left')
            ->where('po.po_number', $po_number);

        if ((int) $exclude_po_id > 0) {
            $this->db->where('po.id !=', (int) $exclude_po_id);
        }

        return $this->db->get()->row();
    }

    /**
     * Builds the Accounting certification page payload for the selected PO signatory.
     */
    public function get_accounting_review_context($po_id, $staff_id)
    {
        $purchase_order = $this->get_purchase_order_by_id($po_id);
        if (!$purchase_order) {
            return null;
        }

        $context = $this->get_manage_context((int) $purchase_order->pr_id, (int) $staff_id);
        if (!$context) {
            return null;
        }

        $context['selected_po'] = $purchase_order;

        return $context;
    }

    /**
     * Returns recommended RFQ rows grouped by vendor for PO encoding.
     */
    public function get_recommended_vendor_groups($pr_id)
    {
        $pr = $this->pr_model->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $snapshot = $this->pr_model->get_pr_workflow_snapshot((int) $pr_id);
        $pr_items = $this->pr_model->get_items((int) $pr_id);
        $quotation_items_map = [];
        foreach ((array) ($snapshot['quotations'] ?? []) as $quotation_row) {
            $quotation_id = (int) ($quotation_row->id ?? 0);
            if ($quotation_id <= 0) {
                continue;
            }

            $quotation_items_map[$quotation_id] = $this->pr_model->get_quotation_items($quotation_id);
        }

        return $this->build_recommended_vendor_groups($snapshot, $pr_items, $quotation_items_map);
    }

    /**
     * Computes remaining purchasable quantity per PR item after subtracting already-encoded PO rows.
     */
    public function get_remaining_quantity_map($pr_id, $exclude_po_id = 0)
    {
        $remainingMap = [];
        foreach ($this->pr_model->get_items((int) $pr_id) as $prItem) {
            $remainingMap[(int) ($prItem->id ?? 0)] = (float) ($prItem->quantity ?? 0);
        }

        $table = db_prefix() . 'po_purchase_order_items';
        $headerTable = db_prefix() . 'po_purchase_orders';
        if (!$this->db->table_exists($table) || !$this->db->table_exists($headerTable)) {
            return $remainingMap;
        }

        $this->db->select('i.pr_item_id, SUM(i.quantity) AS allocated_quantity', false)
            ->from($table . ' i')
            ->join($headerTable . ' h', 'h.id = i.po_id', 'inner')
            ->where('h.pr_id', (int) $pr_id)
            ->group_by('i.pr_item_id');
        if ((int) $exclude_po_id > 0) {
            $this->db->where('h.id !=', (int) $exclude_po_id);
        }

        $rows = $this->db->get()->result_object();
        foreach ($rows as $row) {
            $prItemId = (int) ($row->pr_item_id ?? 0);
            if (!isset($remainingMap[$prItemId])) {
                continue;
            }

            $remainingMap[$prItemId] = max(0, $remainingMap[$prItemId] - (float) ($row->allocated_quantity ?? 0));
        }

        return $remainingMap;
    }

    /**
     * Resolves the first active staff assignment context used for requestor program and office labels.
     */
    public function get_staff_assignment_context($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return ['program_name' => '', 'office_name' => ''];
        }

        $row = $this->db->select('p.program_name, o.office_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->order_by('po.program_id', 'ASC')
            ->order_by('a.office_id', 'ASC')
            ->get()
            ->row();

        return [
            'program_name' => (string) ($row->program_name ?? ''),
            'office_name' => (string) ($row->office_name ?? ''),
        ];
    }

    /**
     * Converts PR approval history into completed approval cards for the overview page.
     */
    protected function build_pr_signatory_rows(array $history)
    {
        $rows = [];
        foreach ($history as $entry) {
            $action = is_array($entry) ? (string) ($entry['action'] ?? '') : (string) ($entry->action ?? '');
            if ($action !== 'approved') {
                continue;
            }

            $rows[] = [
                'label' => is_array($entry) ? (string) ($entry['stage_name'] ?? 'Approved By') : (string) ($entry->stage_name ?? 'Approved By'),
                'name' => strtoupper(is_array($entry) ? (string) ($entry['staff_name'] ?? '—') : (string) ($entry->staff_name ?? '—')),
                'acted_at' => is_array($entry) ? (string) ($entry['acted_at'] ?? '') : (string) ($entry->acted_at ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Converts PPMP approval history into completed approval cards for the overview page.
     */
    protected function build_ppmp_signatory_rows(array $history)
    {
        $rows = [];
        foreach ($history as $entry) {
            $action = is_array($entry) ? (string) ($entry['action'] ?? '') : (string) ($entry->action ?? '');
            if ($action !== 'approved') {
                continue;
            }

            $rows[] = [
                'label' => is_array($entry) ? (string) ($entry['stage_name'] ?? 'Approved By') : (string) ($entry->stage_name ?? 'Approved By'),
                'name' => strtoupper(is_array($entry) ? (string) ($entry['staff_name'] ?? '—') : (string) ($entry->staff_name ?? '—')),
                'acted_at' => is_array($entry) ? (string) ($entry['acted_at'] ?? '') : (string) ($entry->acted_at ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Groups finalized TWG or buyer-recommended quotation rows by vendor for PO encoding.
     */
    protected function build_recommended_vendor_groups(array $snapshot, array $pr_items, array $quotation_items_map)
    {
        $rfq = $snapshot['rfq'] ?? null;
        if (empty($rfq->id)) {
            return [];
        }

        $reviewRows = $this->pr_model->get_rfq_twg_item_reviews((int) $rfq->id);
        if (empty($reviewRows)) {
            return [];
        }

        $prItemIndex = [];
        foreach ($pr_items as $pr_item) {
            $prItemIndex[(int) ($pr_item->id ?? 0)] = $pr_item;
        }

        $quotationIndex = [];
        foreach ((array) ($snapshot['quotations'] ?? []) as $quotationRow) {
            $quotationIndex[(int) ($quotationRow->id ?? 0)] = $quotationRow;
        }

        $groups = [];
        foreach ($reviewRows as $reviewRow) {
            $quotationId = (int) ($reviewRow->quotation_id ?? 0);
            $prItemId = (int) ($reviewRow->pr_item_id ?? 0);
            $recommendedItemId = (int) ($reviewRow->recommended_quotation_item_id ?? 0);
            if ($quotationId <= 0 || $prItemId <= 0 || $recommendedItemId <= 0 || empty($quotationIndex[$quotationId])) {
                continue;
            }

            $matchedItem = null;
            foreach ((array) ($quotation_items_map[$quotationId] ?? []) as $quotationItemRow) {
                if ((int) ($quotationItemRow->id ?? 0) === $recommendedItemId) {
                    $matchedItem = $quotationItemRow;
                    break;
                }
            }
            if (!$matchedItem) {
                continue;
            }

            $vendorId = (int) ($quotationIndex[$quotationId]->vendor_id ?? 0);
            if (!isset($groups[$vendorId])) {
                $groups[$vendorId] = [
                    'vendor_id' => $vendorId,
                    'vendor_name' => (string) ($quotationIndex[$quotationId]->company_name ?? 'Vendor'),
                    'quotation_id' => $quotationId,
                    'quotation' => $quotationIndex[$quotationId],
                    'rows' => [],
                    'group_total' => 0,
                ];
            }

            $groups[$vendorId]['rows'][] = [
                'pr_item' => $prItemIndex[$prItemId] ?? null,
                'quotation_item' => $matchedItem,
                'review' => $reviewRow,
            ];
            $groups[$vendorId]['group_total'] += (float) ($matchedItem->total_price ?? 0);
        }

        return array_values($groups);
    }

    /**
     * Summarizes the current PO phase based on module-owned PO headers.
     */
    protected function build_po_phase_summary(array $purchase_orders)
    {
        $summary = [
            'created_count' => count($purchase_orders),
            'pending_accounting_count' => 0,
            'verified_count' => 0,
            'phase_key' => 'not_started',
            'phase_label' => 'PO Not Yet Created',
            'phase_badge_class' => 'default',
            'phase_message' => 'No module-owned Purchase Order has been encoded for this request yet.',
            'latest_created_at' => null,
            'latest_verified_at' => null,
            'latest_activity_at' => null,
        ];

        foreach ($purchase_orders as $purchase_order) {
            $createdAt = !empty($purchase_order->created_at) ? $purchase_order->created_at : null;
            $updatedAt = !empty($purchase_order->updated_at) ? $purchase_order->updated_at : null;
            $verifiedAt = !empty($purchase_order->funds_verified_at) ? $purchase_order->funds_verified_at : null;

            if ($createdAt && (empty($summary['latest_created_at']) || strtotime($createdAt) > strtotime($summary['latest_created_at']))) {
                $summary['latest_created_at'] = $createdAt;
            }
            if ($verifiedAt && (empty($summary['latest_verified_at']) || strtotime($verifiedAt) > strtotime($summary['latest_verified_at']))) {
                $summary['latest_verified_at'] = $verifiedAt;
            }
            foreach ([$updatedAt, $verifiedAt, $createdAt] as $activityAt) {
                if ($activityAt && (empty($summary['latest_activity_at']) || strtotime($activityAt) > strtotime($summary['latest_activity_at']))) {
                    $summary['latest_activity_at'] = $activityAt;
                }
            }

            if ((string) ($purchase_order->funds_verification_status ?? 'pending_certification') === 'verified') {
                $summary['verified_count']++;
            } else {
                $summary['pending_accounting_count']++;
            }
        }

        if ($summary['created_count'] <= 0) {
            return $summary;
        }

        if ($summary['pending_accounting_count'] > 0 && $summary['verified_count'] > 0) {
            $summary['phase_key'] = 'partially_verified';
            $summary['phase_label'] = 'Partially Verified by Accounting';
            $summary['phase_badge_class'] = 'warning';
            $summary['phase_message'] = $summary['verified_count'] . ' PO(s) already have Accounting certification, while '
                . $summary['pending_accounting_count'] . ' PO(s) are still waiting for Accounting review.';
        } elseif ($summary['pending_accounting_count'] > 0) {
            $summary['phase_key'] = 'awaiting_accounting';
            $summary['phase_label'] = 'Awaiting Accounting Verification';
            $summary['phase_badge_class'] = 'warning';
            $summary['phase_message'] = $summary['pending_accounting_count'] . ' created PO(s) are waiting for the selected Certified Funds Available signatory.';
        } else {
            $summary['phase_key'] = 'accounting_verified';
            $summary['phase_label'] = 'Accounting Verified';
            $summary['phase_badge_class'] = 'success';
            $summary['phase_message'] = 'All created PO(s) for this request have already been certified by Accounting.';
        }

        return $summary;
    }

    protected function get_po_monitoring_items_map(array $po_ids)
    {
        if (empty($po_ids) || !$this->db->table_exists(db_prefix() . 'po_purchase_order_items')) {
            return [];
        }

        $rows = $this->db->where_in('po_id', $po_ids)
            ->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get(db_prefix() . 'po_purchase_order_items')
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->po_id ?? 0)][] = $row;
        }

        return $map;
    }

    protected function get_po_monitoring_financial_document_map(array $pr_ids, $document_type)
    {
        if (empty($pr_ids) || !$this->db->table_exists(db_prefix() . 'pr_financial_documents')) {
            return [];
        }

        $rows = $this->db->where_in('pr_id', $pr_ids)
            ->where('document_type', (string) $document_type)
            ->get(db_prefix() . 'pr_financial_documents')
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->pr_id ?? 0)] = $row;
        }

        return $map;
    }

    protected function get_po_monitoring_inventory_document_map(array $pr_ids, $document_type)
    {
        if (empty($pr_ids) || !$this->db->table_exists(db_prefix() . 'pr_inventory_documents')) {
            return [];
        }

        $rows = $this->db->where_in('pr_id', $pr_ids)
            ->where('document_type', (string) $document_type)
            ->get(db_prefix() . 'pr_inventory_documents')
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->pr_id ?? 0)] = $row;
        }

        return $map;
    }

    protected function get_po_monitoring_award_map(array $pr_ids)
    {
        if (empty($pr_ids) || !$this->db->table_exists(db_prefix() . 'pr_awards')) {
            return [];
        }

        $rows = $this->db->where_in('pr_id', $pr_ids)
            ->get(db_prefix() . 'pr_awards')
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) ($row->pr_id ?? 0)] = $row;
        }

        return $map;
    }

    protected function resolve_po_monitoring_buyer_name($pr_id)
    {
        $pr_id = (int) $pr_id;
        if ($pr_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_workflow_routes')) {
            return '';
        }

        $route = $this->db->select('COALESCE(rs.staff_id, r.assigned_staff_id) AS resolved_staff_id', false)
            ->from(db_prefix() . 'pr_workflow_routes r')
            ->join(db_prefix() . 'pr_workflow_route_staff rs', 'rs.route_id = r.id', 'left')
            ->where('r.pr_id', $pr_id)
            ->where_in('r.stage_code', ['rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation', 'purchase_order'])
            ->order_by('r.stage_order', 'ASC')
            ->order_by('rs.id', 'ASC')
            ->get()
            ->row();

        $staff_id = (int) ($route->resolved_staff_id ?? 0);
        if ($staff_id <= 0) {
            return '';
        }

        $staff = $this->db->select('firstname, lastname')->from(db_prefix() . 'staff')->where('staffid', $staff_id)->get()->row();
        return $staff ? trim((string) ($staff->firstname ?? '') . ' ' . (string) ($staff->lastname ?? '')) : '';
    }

    protected function build_po_monitoring_item_preview(array $items)
    {
        if (empty($items)) {
            return '';
        }

        $names = [];
        foreach (array_slice($items, 0, 2) as $item) {
            $name = trim((string) ($item->item_name ?? ''));
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return implode(', ', $names);
    }

    protected function resolve_po_monitoring_payment_status($row, $dv)
    {
        $value = strtoupper(trim((string) ($row->payment_status ?? '')));
        if (in_array($value, ['RECEIVED', 'IN_PROGRESS', 'PAID'], true)) {
            return $value;
        }

        if (!empty($dv) && !empty($dv->receipt_date) && (string) ($dv->status ?? '') === 'completed') {
            return 'PAID';
        }

        if (!empty($dv) && !empty($dv->document_date)) {
            return 'IN_PROGRESS';
        }

        return 'RECEIVED';
    }

    protected function build_po_monitoring_remarks_entries($row, $dv, $iar, $award)
    {
        $entries = [];
        $sources = [
            _l('purchase_order_monitoring_remarks_po') => (string) ($row->remarks ?? ''),
            _l('purchase_order_monitoring_remarks_accounting') => (string) ($row->accounting_remarks ?? ''),
            _l('purchase_order_monitoring_remarks_dv') => (string) ($dv->remarks ?? ''),
            _l('purchase_order_monitoring_remarks_iar') => (string) ($iar->remarks ?? ''),
            _l('purchase_order_monitoring_remarks_award') => (string) ($award->remarks ?? ''),
        ];

        foreach ($sources as $label => $value) {
            $value = trim($value);
            if ($value === '') {
                continue;
            }

            $entries[] = [
                'label' => $label,
                'value' => $value,
            ];
        }

        return $entries;
    }

    /**
     * Returns the vendor-name column compatible with both legacy and upgraded vendor schemas.
     */
    protected function get_vendor_name_column($alias = 'v')
    {
        return $this->db->field_exists('company_name', db_prefix() . 'pr_vendors')
            ? "{$alias}.company_name"
            : "{$alias}.vendor_name";
    }
}
