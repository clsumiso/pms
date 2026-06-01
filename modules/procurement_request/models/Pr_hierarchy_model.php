<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Pr_hierarchy_model extends CI_Model
{
    protected $end_user_meta_key = 'pr_hierarchy_end_user';
    protected $facade;

    /**
     * Per-request cache for requestor hierarchy context lookups to avoid redundant DB queries within a single resolution pass.
     */
    protected $runtime_requestor_hierarchy_context_cache = [];

    /**
     * Attaches the compatibility facade so hierarchy logic can reuse existing workflow and request helpers during rollout.
     */
    public function set_facade($facade)
    {
        $this->facade = $facade;
        return $this;
    }

    /**
     * Loads the procurement department directory used by hierarchy maintenance screens.
     */
    public function get_procurement_departments_directory()
    {
        $table = db_prefix() . 'procurement_departments';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->select('id, name')
            ->from($table)
            ->order_by('name', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads active staff directory rows used by hierarchy staff selectors.
     * Inactive staff stay out of pickers, while historical rows remain query-driven elsewhere.
     */
    public function get_staff_directory()
    {
        return $this->db->select('staffid, firstname, lastname, email')
            ->from(db_prefix() . 'staff')
            ->where('active', 1)
            ->order_by('firstname', 'ASC')
            ->order_by('lastname', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads available hierarchy role definitions ordered for admin screens and resolver previews.
     */
    public function get_hierarchy_roles()
    {
        $table = db_prefix() . 'pr_hierarchy_roles';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        return $this->db->order_by('sort_order', 'ASC')
            ->order_by('role_label', 'ASC')
            ->get($table)
            ->result_object();
    }

    /**
     * Loads hierarchy programs with optional active-only filtering and parent labels when available.
     */
    public function get_hierarchy_programs($active_only = false)
    {
        $table = db_prefix() . 'pr_programs';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $has_parent_program = $this->db->field_exists('parent_program_id', $table);
        $this->db->from($table . ' p');
        if ($has_parent_program) {
            $this->db->select('p.*, parent.program_name AS parent_program_name', false)
                ->join($table . ' parent', 'parent.id = p.parent_program_id', 'left');
        } else {
            $this->db->select('p.*', false);
        }
        if ($active_only) {
            $this->db->where('p.is_active', 1);
        }

        return $this->db->order_by('p.sort_order', 'ASC')
            ->order_by('p.program_name', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads offices with joined department and program labels for hierarchy directory screens.
     */
    public function get_hierarchy_offices(array $filters = [])
    {
        $table = db_prefix() . 'pr_offices';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->select('o.*, d.name AS department_name, GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ", ") AS program_names', false)
            ->from($table . ' o')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = o.department_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = o.id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->group_by('o.id');

        if (!empty($filters['program_id'])) {
            $this->db->where('po.program_id', (int) $filters['program_id']);
        }
        if (!empty($filters['office_id'])) {
            $this->db->where('o.id', (int) $filters['office_id']);
        }
        if (isset($filters['is_active']) && $filters['is_active'] !== '') {
            $this->db->where('o.is_active', (int) $filters['is_active']);
        }

        return $this->db->order_by('o.sort_order', 'ASC')
            ->order_by('o.office_name', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Returns the office-to-program membership map used when building directory trees.
     */
    public function get_hierarchy_office_program_map()
    {
        $table = db_prefix() . 'pr_program_offices';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $rows = $this->db->select('office_id, program_id')
            ->from($table)
            ->get()
            ->result_object();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->office_id][] = (int) $row->program_id;
        }

        return $map;
    }

    /**
     * Loads active and historical office assignments with staff, office, and reporting metadata.
     */
    public function get_hierarchy_assignments(array $filters = [])
    {
        $table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->select('a.*, CONCAT(s.firstname, " ", s.lastname) AS staff_name, CONCAT(r.firstname, " ", r.lastname) AS reports_to_name, o.office_name, hr.role_label, GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ", ") AS program_names', false)
            ->from($table . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'inner')
            ->join(db_prefix() . 'staff r', 'r.staffid = a.reports_to_staff_id AND r.active = 1', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_hierarchy_roles hr', 'hr.role_code = a.hierarchy_role_code', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('s.active', 1)
            ->group_by('a.id');

        if (!empty($filters['program_id'])) {
            $this->db->where('po.program_id', (int) $filters['program_id']);
        }
        if (!empty($filters['office_id'])) {
            $this->db->where('a.office_id', (int) $filters['office_id']);
        }
        if (!empty($filters['staff_id'])) {
            $this->db->where('a.staff_id', (int) $filters['staff_id']);
        }

        return $this->db->order_by('o.office_name', 'ASC')
            ->order_by('a.is_active', 'DESC')
            ->order_by('a.custom_title', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Loads all staff accounts for the hierarchy user-enrollment workspace.
     * Procurement end-user enrollment remains indicated by the meta flag, but does not gate visibility.
     */
    public function get_hierarchy_end_users()
    {
        $staff_table = db_prefix() . 'staff';
        $meta_table = db_prefix() . 'user_meta';
        $assignment_table = db_prefix() . 'pr_staff_office_assignments';

        if (
            !$this->db->table_exists($staff_table)
            || !$this->db->table_exists($meta_table)
            || !$this->db->table_exists($assignment_table)
        ) {
            return [];
        }

        $today = date('Y-m-d');

        return $this->db->select('
                s.staffid,
                s.firstname,
                s.lastname,
                s.email,
                s.active,
                s.datecreated,
                IF(um.staff_id IS NULL, 0, 1) AS is_enrolled_end_user,
                GROUP_CONCAT(DISTINCT p.program_name ORDER BY p.program_name SEPARATOR ", ") AS program_names,
                GROUP_CONCAT(DISTINCT o.office_name ORDER BY o.office_name SEPARATOR ", ") AS office_names
            ', false)
            ->from($staff_table . ' s')
            ->join($meta_table . ' um', 'um.staff_id = s.staffid AND um.meta_key = ' . $this->db->escape($this->end_user_meta_key) . ' AND um.meta_value = "1"', 'left')
            ->join($assignment_table . ' a', 'a.staff_id = s.staffid AND a.is_active = 1 AND a.can_be_requestor = 1'
                . ' AND (a.effective_from IS NULL OR a.effective_from <= ' . $this->db->escape($today) . ')'
                . ' AND (a.effective_to IS NULL OR a.effective_to >= ' . $this->db->escape($today) . ')', 'left')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id AND o.is_active = 1', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = o.id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id AND p.is_active = 1', 'left')
            ->group_by('s.staffid')
            ->order_by('s.firstname', 'ASC')
            ->order_by('s.lastname', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Creates or updates an enrolled end-user login account for hierarchy requestors.
     */
    public function save_hierarchy_end_user(array $data, $id = null)
    {
        $staff_table = db_prefix() . 'staff';
        if (!$this->db->table_exists($staff_table)) {
            return ['success' => false, 'message' => 'Staff table is not available.'];
        }

        $id = $id !== null ? (int) $id : null;
        $firstname = trim((string) ($data['firstname'] ?? ''));
        $lastname = trim((string) ($data['lastname'] ?? ''));
        $email = strtolower(trim((string) ($data['email'] ?? '')));
        $password = (string) ($data['password'] ?? '');
        $password_confirm = (string) ($data['password_confirm'] ?? '');

        if ($firstname === '' || $lastname === '' || $email === '') {
            return ['success' => false, 'message' => 'First name, last name, and email address are required.'];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Enter a valid email address.'];
        }
        if ($id === null && $password === '') {
            return ['success' => false, 'message' => 'Password is required for new end users.'];
        }
        if ($password !== '' || $password_confirm !== '') {
            if ($password === '' || $password_confirm === '') {
                return ['success' => false, 'message' => 'Enter the password in both password fields.'];
            }
            if ($password !== $password_confirm) {
                return ['success' => false, 'message' => 'Password confirmation does not match.'];
            }
        }

        $duplicate = $this->db->select('staffid')
            ->from($staff_table)
            ->where('email', $email);
        if ($id !== null) {
            $duplicate->where('staffid !=', $id);
        }
        $duplicate_row = $duplicate->get()->row();
        if ($duplicate_row) {
            return ['success' => false, 'message' => 'That email address is already being used by another staff account.'];
        }

        $slug_source = trim($firstname . ' ' . $lastname);
        $slug = function_exists('slug_it')
            ? slug_it($slug_source !== '' ? $slug_source : $email)
            : strtolower(trim((string) preg_replace('/[^a-z0-9]+/i', '-', $slug_source !== '' ? $slug_source : $email), '-'));

        $payload = [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'email' => $email,
            'admin' => 0,
            'is_not_staff' => 0,
            'media_path_slug' => $slug !== '' ? $slug : 'end-user-' . ($id ?: time()),
        ];

        if ($this->db->field_exists('default_language', $staff_table) && $id === null) {
            $payload['default_language'] = 'english';
        }
        if ($this->db->field_exists('direction', $staff_table) && $id === null) {
            $payload['direction'] = 'ltr';
        }
        if ($this->db->field_exists('hourly_rate', $staff_table) && $id === null) {
            $payload['hourly_rate'] = 0;
        }
        if ($this->db->field_exists('position', $staff_table) && $id === null) {
            $payload['position'] = '';
        }

        if ($password !== '') {
            $payload['password'] = function_exists('app_hash_password')
                ? app_hash_password($password)
                : password_hash($password, PASSWORD_BCRYPT);
            if ($this->db->field_exists('last_password_change', $staff_table)) {
                $payload['last_password_change'] = date('Y-m-d H:i:s');
            }
        }

        if ($id === null) {
            $payload['active'] = 1;
            if ($this->db->field_exists('datecreated', $staff_table)) {
                $payload['datecreated'] = date('Y-m-d H:i:s');
            }
            $this->db->insert($staff_table, $payload);
            $staff_id = (int) $this->db->insert_id();
            if ($staff_id <= 0) {
                return ['success' => false, 'message' => 'Failed to create the end user account.'];
            }
            $this->upsert_end_user_meta($staff_id);
            return ['success' => true, 'staff_id' => $staff_id, 'message' => 'End user account created.'];
        }

        $existing = $this->db->select('staffid, active')
            ->from($staff_table)
            ->where('staffid', $id)
            ->get()
            ->row();
        if (!$existing) {
            return ['success' => false, 'message' => 'End user account not found.'];
        }

        $payload['active'] = (int) ($existing->active ?? 1);

        $this->db->where('staffid', $id)->update($staff_table, $payload);
        $this->upsert_end_user_meta($id);

        return ['success' => true, 'staff_id' => $id, 'message' => 'End user account updated.'];
    }

    /**
     * Resets an enrolled end-user password to the procurement default.
     */
    public function reset_hierarchy_end_user_password($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return ['success' => false, 'message' => 'Invalid end user account.'];
        }

        $staff_table = db_prefix() . 'staff';
        $existing = $this->db->select('staffid')
            ->from($staff_table)
            ->where('staffid', $staff_id)
            ->get()
            ->row();
        if (!$existing) {
            return ['success' => false, 'message' => 'End user account not found.'];
        }

        $payload = [
            'password' => function_exists('app_hash_password')
                ? app_hash_password('Procurement123!')
                : password_hash('Procurement123!', PASSWORD_BCRYPT),
        ];
        if ($this->db->field_exists('last_password_change', $staff_table)) {
            $payload['last_password_change'] = date('Y-m-d H:i:s');
        }

        $this->db->where('staffid', $staff_id)->update($staff_table, $payload);
        return ['success' => true, 'message' => 'Password reset to Procurement123!.'];
    }

    /**
     * Soft-deletes an enrolled end-user by deactivating the linked staff login.
     */
    public function delete_hierarchy_end_user($staff_id, $actor_staff_id = 0)
    {
        $staff_id = (int) $staff_id;
        $actor_staff_id = (int) $actor_staff_id;
        if ($staff_id <= 0) {
            return ['success' => false, 'message' => 'Invalid end user account.'];
        }
        if ($staff_id === $actor_staff_id) {
            return ['success' => false, 'message' => 'You cannot deactivate your own account from this screen.'];
        }

        $staff_table = db_prefix() . 'staff';
        $existing = $this->db->select('staffid')
            ->from($staff_table)
            ->where('staffid', $staff_id)
            ->where('active', 1)
            ->get()
            ->row();
        if (!$existing) {
            return ['success' => false, 'message' => 'End user account not found.'];
        }

        $this->db->where('staffid', $staff_id)->update($staff_table, ['active' => 0]);
        return ['success' => true, 'message' => 'End user account deactivated.'];
    }

    /**
     * Updates a hierarchy user account active/inactive state from the enrollment workspace.
     */
    public function set_hierarchy_end_user_status($staff_id, $is_active, $actor_staff_id = 0)
    {
        $staff_id = (int) $staff_id;
        $actor_staff_id = (int) $actor_staff_id;
        $is_active = (int) $is_active === 1 ? 1 : 0;

        if ($staff_id <= 0) {
            return ['success' => false, 'message' => 'Invalid end user account.'];
        }
        if ($staff_id === $actor_staff_id && $is_active === 0) {
            return ['success' => false, 'message' => 'You cannot deactivate your own account from this screen.'];
        }

        $staff_table = db_prefix() . 'staff';
        $existing = $this->db->select('staffid, active')
            ->from($staff_table)
            ->where('staffid', $staff_id)
            ->get()
            ->row();
        if (!$existing) {
            return ['success' => false, 'message' => 'End user account not found.'];
        }

        $this->db->where('staffid', $staff_id)->update($staff_table, ['active' => $is_active]);
        return [
            'success' => true,
            'message' => $is_active ? 'End user account activated.' : 'End user account deactivated.',
        ];
    }

    public function download_end_user_import_template()
    {
        $workbook = $this->create_end_user_import_workbook();
        $sheet = $workbook->getActiveSheet();
        $headers = ['first_name', 'last_name', 'email_address', 'office', 'programs'];

        foreach ($headers as $index => $header) {
            $sheet->setCellValueByColumnAndRow($index, 1, $header);
        }

        $sheet->setCellValue('A2', 'Juan');
        $sheet->setCellValue('B2', 'Dela Cruz');
        $sheet->setCellValue('C2', 'juan.delacruz@example.com');
        $sheet->setCellValue('D2', 'Procurement Office');
        $sheet->setCellValue('E2', 'Administration');

        $this->stream_end_user_import_workbook($workbook, 'end_user_import_template.xlsx');
    }

    public function import_hierarchy_end_users_from_excel($temporary_file_path, $original_filename = '')
    {
        $temporary_file_path = trim((string) $temporary_file_path);
        $original_filename = trim((string) $original_filename);

        if ($temporary_file_path === '' || !is_file($temporary_file_path)) {
            return [
                'success' => false,
                'message' => 'Uploaded import file could not be found.',
                'total_rows' => 0,
                'success_count' => 0,
                'failed_count' => 0,
                'success_rows' => [],
                'failed_rows' => [],
            ];
        }

        $extension = strtolower(pathinfo($original_filename, PATHINFO_EXTENSION));
        if (!in_array($extension, ['xlsx', 'csv'], true)) {
            return [
                'success' => false,
                'message' => 'Only .xlsx and .csv files are supported for end-user import.',
                'total_rows' => 0,
                'success_count' => 0,
                'failed_count' => 0,
                'success_rows' => [],
                'failed_rows' => [],
            ];
        }

        try {
            $reader = $this->create_end_user_import_reader($extension);
            $spreadsheet = $reader->load($temporary_file_path);
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Unable to read the uploaded import file.',
                'total_rows' => 0,
                'success_count' => 0,
                'failed_count' => 0,
                'success_rows' => [],
                'failed_rows' => [],
            ];
        }

        $sheet = $spreadsheet->getActiveSheet();
        $highest_row = (int) $sheet->getHighestRow();
        $highest_column = $sheet->getHighestColumn();
        $highest_column_index = PHPExcel_Cell::columnIndexFromString($highest_column);

        $headers = [];
        for ($column_index = 0; $column_index < $highest_column_index; $column_index++) {
            $headers[$column_index] = $this->normalize_end_user_import_header(
                (string) $sheet->getCellByColumnAndRow($column_index, 1)->getValue()
            );
        }

        $expected_headers = ['first_name', 'last_name', 'email_address', 'office', 'programs'];
        if ($headers !== $expected_headers) {
            return [
                'success' => false,
                'message' => 'Invalid import template. Download the sample Excel file and use the exact header format.',
                'total_rows' => 0,
                'success_count' => 0,
                'failed_count' => 0,
                'success_rows' => [],
                'failed_rows' => [],
            ];
        }

        $office_directory = $this->get_hierarchy_offices();
        $program_directory = $this->get_hierarchy_programs(true);
        $office_map = [];
        $program_map = [];
        foreach ($office_directory as $office_row) {
            $office_name = trim((string) ($office_row->office_name ?? ''));
            if ($office_name !== '') {
                $office_map[mb_strtolower($office_name)] = $office_row;
            }
        }
        foreach ($program_directory as $program_row) {
            $program_name = trim((string) ($program_row->program_name ?? ''));
            if ($program_name !== '') {
                $program_map[mb_strtolower($program_name)] = $program_row;
            }
        }

        $staff_table = db_prefix() . 'staff';
        $existing_email_rows = $this->db->select('email')
            ->from($staff_table)
            ->where('email IS NOT NULL', null, false)
            ->get()
            ->result_array();
        $existing_emails = [];
        foreach ($existing_email_rows as $existing_email_row) {
            $email = mb_strtolower(trim((string) ($existing_email_row['email'] ?? '')));
            if ($email !== '') {
                $existing_emails[$email] = true;
            }
        }

        $seen_emails = [];
        $success_rows = [];
        $failed_rows = [];

        for ($row_index = 2; $row_index <= $highest_row; $row_index++) {
            $row = [];
            foreach ($expected_headers as $column_index => $header_name) {
                $row[$header_name] = trim((string) $sheet->getCellByColumnAndRow($column_index, $row_index)->getFormattedValue());
            }

            if ($this->is_blank_end_user_import_row($row)) {
                continue;
            }

            $errors = [];
            $email = mb_strtolower($row['email_address']);
            $office_key = mb_strtolower($row['office']);
            $program_key = mb_strtolower($row['programs']);

            if ($row['first_name'] === '') {
                $errors[] = 'First name is required.';
            }
            if ($row['last_name'] === '') {
                $errors[] = 'Last name is required.';
            }
            if ($row['email_address'] === '') {
                $errors[] = 'Email address is required.';
            } elseif (!filter_var($row['email_address'], FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email address is invalid.';
            } elseif (isset($existing_emails[$email])) {
                $errors[] = 'Email address already exists in staff records.';
            } elseif (isset($seen_emails[$email])) {
                $errors[] = 'Email address is duplicated in this import file.';
            }

            if ($row['office'] === '') {
                $errors[] = 'Office is required.';
            } elseif (!isset($office_map[$office_key])) {
                $errors[] = 'Office does not match an available active hierarchy office.';
            }

            if ($row['programs'] === '') {
                $errors[] = 'Programs is required.';
            } elseif (!isset($program_map[$program_key])) {
                $errors[] = 'Programs does not match an available active program.';
            }

            if (!empty($errors)) {
                $failed_rows[] = [
                    'row_number' => $row_index,
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'email_address' => $row['email_address'],
                    'office' => $row['office'],
                    'programs' => $row['programs'],
                    'error' => implode(' ', $errors),
                ];
                continue;
            }

            $save_result = $this->save_hierarchy_end_user([
                'firstname' => $row['first_name'],
                'lastname' => $row['last_name'],
                'email' => $row['email_address'],
                'password' => 'Procurement123!',
                'password_confirm' => 'Procurement123!',
            ], null);

            if (empty($save_result['success'])) {
                $failed_rows[] = [
                    'row_number' => $row_index,
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'email_address' => $row['email_address'],
                    'office' => $row['office'],
                    'programs' => $row['programs'],
                    'error' => (string) ($save_result['message'] ?? 'Failed to create the end-user account.'),
                ];
                continue;
            }

            $existing_emails[$email] = true;
            $seen_emails[$email] = true;
            $success_rows[] = [
                'row_number' => $row_index,
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'email_address' => $row['email_address'],
                'office' => $row['office'],
                'programs' => $row['programs'],
                'staff_id' => (int) ($save_result['staff_id'] ?? 0),
            ];
        }

        $total_rows = count($success_rows) + count($failed_rows);
        $failed_count = count($failed_rows);
        $success_count = count($success_rows);

        return [
            'success' => $success_count > 0,
            'message' => $total_rows > 0
                ? 'Import processed. Review the success and failed rows below.'
                : 'No import rows were found in the uploaded file.',
            'total_rows' => $total_rows,
            'success_count' => $success_count,
            'failed_count' => $failed_count,
            'success_rows' => $success_rows,
            'failed_rows' => $failed_rows,
        ];
    }

    public function download_failed_end_user_import_rows(array $failed_rows)
    {
        $workbook = $this->create_end_user_import_workbook();
        $sheet = $workbook->getActiveSheet();
        $headers = ['row_number', 'first_name', 'last_name', 'email_address', 'office', 'programs', 'error'];

        foreach ($headers as $index => $header) {
            $sheet->setCellValueByColumnAndRow($index, 1, $header);
        }

        $row_number = 2;
        foreach ($failed_rows as $failed_row) {
            $sheet->setCellValueByColumnAndRow(0, $row_number, (string) ($failed_row['row_number'] ?? ''));
            $sheet->setCellValueByColumnAndRow(1, $row_number, (string) ($failed_row['first_name'] ?? ''));
            $sheet->setCellValueByColumnAndRow(2, $row_number, (string) ($failed_row['last_name'] ?? ''));
            $sheet->setCellValueByColumnAndRow(3, $row_number, (string) ($failed_row['email_address'] ?? ''));
            $sheet->setCellValueByColumnAndRow(4, $row_number, (string) ($failed_row['office'] ?? ''));
            $sheet->setCellValueByColumnAndRow(5, $row_number, (string) ($failed_row['programs'] ?? ''));
            $sheet->setCellValueByColumnAndRow(6, $row_number, (string) ($failed_row['error'] ?? ''));
            $row_number++;
        }

        $this->stream_end_user_import_workbook($workbook, 'end_user_import_failed_rows.xlsx');
    }

    protected function normalize_end_user_import_header($header)
    {
        $header = mb_strtolower(trim((string) $header));
        $header = preg_replace('/[^a-z0-9]+/u', '_', $header);
        return trim((string) $header, '_');
    }

    protected function is_blank_end_user_import_row(array $row)
    {
        foreach ($row as $value) {
            if (trim((string) $value) !== '') {
                return false;
            }
        }

        return true;
    }

    protected function create_end_user_import_reader($extension = 'xlsx')
    {
        $excel_root = module_dir_path('purchase') . 'third_party/excel/';
        require_once($excel_root . 'PHPExcel.php');
        require_once($excel_root . 'PHPExcel/IOFactory.php');

        if (strtolower((string) $extension) === 'csv') {
            $reader = PHPExcel_IOFactory::createReader('CSV');
            $reader->setDelimiter(',');
            $reader->setEnclosure('"');
            $reader->setSheetIndex(0);
            return $reader;
        }

        return PHPExcel_IOFactory::createReader('Excel2007');
    }

    protected function create_end_user_import_workbook()
    {
        $excel_root = module_dir_path('purchase') . 'third_party/excel/';
        require_once($excel_root . 'PHPExcel.php');
        require_once($excel_root . 'PHPExcel/IOFactory.php');

        $workbook = new PHPExcel();
        $workbook->setActiveSheetIndex(0);
        $workbook->getActiveSheet()->setTitle('End Users');

        return $workbook;
    }

    protected function stream_end_user_import_workbook($workbook, $filename)
    {
        $writer = PHPExcel_IOFactory::createWriter($workbook, 'Excel2007');
        if (ob_get_length()) {
            @ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }

    public function get_default_rfq_tab_permissions($role_code = '', $office_key = '')
    {
        $role_code = trim((string) $role_code);
        $office_key = trim((string) $office_key);

        $all_visible = [
            'draft' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'served' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'quotations' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'review' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'buyer_review' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'philgeps' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            'signature' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
        ];

        $hidden = ['visibility_mode' => 'hidden', 'can_view' => 0, 'can_act' => 0];
        $disabled = ['visibility_mode' => 'disabled', 'can_view' => 0, 'can_act' => 0];

        if ($office_key === 'bac_secretariat_office') {
            return [
                'draft' => $hidden,
                'served' => $hidden,
                'quotations' => $hidden,
                'review' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'buyer_review' => $hidden,
                'philgeps' => $hidden,
                'signature' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            ];
        }

        if ($role_code === 'buyer') {
            return [
                'draft' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'served' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'quotations' => ['visibility_mode' => 'hidden', 'can_view' => 0, 'can_act' => 0],
                'review' => $disabled,
                'buyer_review' => $hidden,
                'philgeps' => $disabled,
                'signature' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 0],
            ];
        }

        if ($role_code === 'buyers_clerk') {
            return [
                'draft' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'served' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'quotations' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'review' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'buyer_review' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'philgeps' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
                'signature' => ['visibility_mode' => 'visible', 'can_view' => 1, 'can_act' => 1],
            ];
        }

        return $all_visible;
    }

    public function get_default_rfq_action_permissions($role_code = '', $office_key = '')
    {
        $role_code = trim((string) $role_code);
        $office_key = trim((string) $office_key);
        $defaults = [
            'enable_header_edit' => 0,
            'save_draft' => 0,
            'process_to_vendors' => 0,
            'save_served_status' => 0,
            'save_served_tab' => 0,
            'complete_served_tab' => 0,
            'toggle_philgeps_manual_on' => 0,
            'toggle_philgeps_manual_off' => 0,
            'save_quotations' => 0,
            'request_twg_review' => 0,
            'toggle_canvass_manual_on' => 0,
            'toggle_canvass_manual_off' => 0,
            'finalize_comparison_review' => 0,
            'add_review_comment' => 0,
            'finalize_twg_review' => 0,
            'retract_twg_review' => 0,
            'unlock_quotations_for_changes' => 0,
            'add_buyer_review_comment' => 0,
            'finalize_buyer_recommendation' => 0,
            'save_philgeps' => 0,
            'complete_philgeps' => 0,
            'bac_acknowledge_vendor' => 0,
            'acknowledge_bac_quotation' => 0,
            'revoke_bac_quotation_acknowledgement' => 0,
            'abstract_review_actions' => 0,
            'quotation_signature_printing' => 0,
        ];

        if ($office_key === 'bac_secretariat_office') {
            $defaults['finalize_comparison_review'] = 1;
            $defaults['add_review_comment'] = 1;
            $defaults['bac_acknowledge_vendor'] = 1;
            $defaults['acknowledge_bac_quotation'] = 1;
            $defaults['revoke_bac_quotation_acknowledgement'] = 1;
            $defaults['abstract_review_actions'] = 1;
            $defaults['quotation_signature_printing'] = 1;
            return $defaults;
        }

        if ($role_code === 'buyer') {
            $defaults['enable_header_edit'] = 1;
            $defaults['save_draft'] = 1;
            $defaults['process_to_vendors'] = 1;
            $defaults['save_served_status'] = 1;
            $defaults['save_served_tab'] = 1;
            $defaults['complete_served_tab'] = 1;
            $defaults['toggle_philgeps_manual_on'] = 1;
            $defaults['toggle_philgeps_manual_off'] = 1;
            $defaults['save_philgeps'] = 1;
            $defaults['complete_philgeps'] = 1;
            $defaults['quotation_signature_printing'] = 1;
            return $defaults;
        }

        if ($role_code === 'buyers_clerk') {
            foreach (['enable_header_edit', 'save_draft', 'process_to_vendors', 'save_served_status', 'save_served_tab', 'complete_served_tab', 'save_quotations', 'request_twg_review', 'toggle_canvass_manual_on', 'toggle_canvass_manual_off', 'finalize_comparison_review', 'add_review_comment', 'finalize_twg_review', 'retract_twg_review', 'add_buyer_review_comment', 'finalize_buyer_recommendation', 'save_philgeps', 'complete_philgeps', 'unlock_quotations_for_changes', 'abstract_review_actions', 'quotation_signature_printing'] as $action_key) {
                $defaults[$action_key] = 1;
            }
            return $defaults;
        }

        foreach (array_keys($defaults) as $action_key) {
            $defaults[$action_key] = 1;
        }

        return $defaults;
    }

    protected function normalize_rfq_visibility_mode($value)
    {
        $value = trim((string) $value);
        return in_array($value, ['visible', 'hidden', 'disabled'], true) ? $value : 'visible';
    }

    public function normalize_rfq_tab_permissions($value, $role_code = '', $office_key = '')
    {
        $defaults = $this->get_default_rfq_tab_permissions($role_code, $office_key);
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        foreach ($defaults as $tab_key => $tab_defaults) {
            $row = (array) ($decoded[$tab_key] ?? []);
            $defaults[$tab_key] = [
                'visibility_mode' => $this->normalize_rfq_visibility_mode($row['visibility_mode'] ?? $tab_defaults['visibility_mode']),
                'can_view' => array_key_exists('can_view', $row)
                    ? (!empty($row['can_view']) ? 1 : 0)
                    : (!empty($tab_defaults['can_view']) ? 1 : 0),
                'can_act' => array_key_exists('can_act', $row)
                    ? (!empty($row['can_act']) ? 1 : 0)
                    : (!empty($tab_defaults['can_act']) ? 1 : 0),
            ];
            if ($defaults[$tab_key]['visibility_mode'] !== 'visible') {
                $defaults[$tab_key]['can_view'] = 0;
                $defaults[$tab_key]['can_act'] = 0;
            }
        }

        return $defaults;
    }

    public function normalize_rfq_action_permissions($value, $role_code = '', $office_key = '')
    {
        $defaults = $this->get_default_rfq_action_permissions($role_code, $office_key);
        $decoded = is_array($value) ? $value : json_decode((string) $value, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        foreach ($defaults as $action_key => $is_allowed) {
            if (array_key_exists($action_key, $decoded)) {
                $defaults[$action_key] = !empty($decoded[$action_key]) ? 1 : 0;
            }
        }

        $alias_groups = [
            ['process_to_vendors', 'save_served_tab'],
            ['save_served_status', 'complete_served_tab', 'toggle_philgeps_manual_on', 'toggle_philgeps_manual_off', 'save_philgeps', 'complete_philgeps'],
            ['finalize_comparison_review', 'add_review_comment', 'finalize_twg_review', 'retract_twg_review', 'unlock_quotations_for_changes'],
            ['bac_acknowledge_vendor', 'acknowledge_bac_quotation', 'revoke_bac_quotation_acknowledgement'],
        ];

        foreach ($alias_groups as $action_keys) {
            $resolved_value = null;
            foreach ($action_keys as $action_key) {
                if (array_key_exists($action_key, $decoded)) {
                    $resolved_value = !empty($decoded[$action_key]) ? 1 : 0;
                    break;
                }
            }
            if ($resolved_value === null) {
                continue;
            }
            foreach ($action_keys as $action_key) {
                if (array_key_exists($action_key, $defaults)) {
                    $defaults[$action_key] = $resolved_value;
                }
            }
        }

        return $defaults;
    }

    public function get_staff_active_assignment_for_rfq($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0) {
            return null;
        }

        $today = date('Y-m-d');
        $table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        $rows = $this->db->select('a.*, o.office_key, o.office_name, po.program_id', false)
            ->from($table . ' a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->get()
            ->result_object();

        $eligible_rows = array_values(array_filter($rows, function ($row) use ($today) {
            $effective_from = trim((string) ($row->effective_from ?? ''));
            $effective_to = trim((string) ($row->effective_to ?? ''));

            if ($effective_from !== '' && $effective_from > $today) {
                return false;
            }
            if ($effective_to !== '' && $effective_to < $today) {
                return false;
            }

            return true;
        }));

        if (empty($eligible_rows)) {
            return null;
        }

        usort($eligible_rows, function ($left, $right) {
            $left_has_rfq_workspace_access = !empty($left->can_access_rfq_workspace) ? 1 : 0;
            $right_has_rfq_workspace_access = !empty($right->can_access_rfq_workspace) ? 1 : 0;
            if ($left_has_rfq_workspace_access !== $right_has_rfq_workspace_access) {
                return $right_has_rfq_workspace_access <=> $left_has_rfq_workspace_access;
            }

            $left_has_explicit_rfq = (
                trim((string) ($left->rfq_tab_permissions_json ?? '')) !== ''
                || trim((string) ($left->rfq_action_permissions_json ?? '')) !== ''
            ) ? 1 : 0;
            $right_has_explicit_rfq = (
                trim((string) ($right->rfq_tab_permissions_json ?? '')) !== ''
                || trim((string) ($right->rfq_action_permissions_json ?? '')) !== ''
            ) ? 1 : 0;
            if ($left_has_explicit_rfq !== $right_has_explicit_rfq) {
                return $right_has_explicit_rfq <=> $left_has_explicit_rfq;
            }

            $rfq_office_priority = [
                'bac_secretariat_office' => 1,
                'procurement_office' => 2,
            ];
            $left_office_priority = $rfq_office_priority[(string) ($left->office_key ?? '')] ?? 99;
            $right_office_priority = $rfq_office_priority[(string) ($right->office_key ?? '')] ?? 99;
            if ($left_office_priority !== $right_office_priority) {
                return $left_office_priority <=> $right_office_priority;
            }

            $role_priority = [
                'buyers_clerk' => 1,
                'buyer' => 2,
                'office_head' => 3,
                'director' => 4,
                'focal_person' => 5,
                'staff' => 6,
                'vp_program' => 7,
                'president' => 8,
            ];
            $left_role_priority = $role_priority[(string) ($left->hierarchy_role_code ?? '')] ?? 99;
            $right_role_priority = $role_priority[(string) ($right->hierarchy_role_code ?? '')] ?? 99;
            if ($left_role_priority !== $right_role_priority) {
                return $left_role_priority <=> $right_role_priority;
            }

            return ((int) ($left->id ?? 0)) <=> ((int) ($right->id ?? 0));
        });

        return $eligible_rows[0];
    }

    public function get_staff_rfq_permission_profile($staff_id, $pr = null)
    {
        $assignment = $this->get_staff_active_assignment_for_rfq($staff_id);
        $role_code = trim((string) ($assignment->hierarchy_role_code ?? ''));
        $office_key = trim((string) ($assignment->office_key ?? ''));
        if ($role_code === '' && $this->facade && method_exists($this->facade, 'has_role') && $this->facade->has_role((int) $staff_id, 'chief_procurement')) {
            $tabs = $this->get_default_rfq_tab_permissions();
            foreach ($tabs as $tab_key => &$tab_state) {
                $tab_state['visibility_mode'] = $tab_key === 'signature' ? 'visible' : 'hidden';
                $tab_state['can_view'] = $tab_key === 'signature' ? 1 : 0;
                $tab_state['can_act'] = $tab_key === 'signature' ? 1 : 0;
            }
            unset($tab_state);
            $actions = $this->get_default_rfq_action_permissions();
            foreach ($actions as $action_key => &$is_allowed) {
                $is_allowed = in_array($action_key, ['abstract_review_actions', 'quotation_signature_printing'], true) ? 1 : 0;
            }
            unset($is_allowed);

            return [
                'assignment' => $assignment,
                'role_code' => 'chief_procurement',
                'office_key' => $office_key,
                'tabs' => $tabs,
                'actions' => $actions,
            ];
        }
        $tabs = $this->normalize_rfq_tab_permissions($assignment->rfq_tab_permissions_json ?? '', $role_code, $office_key);
        $actions = $this->normalize_rfq_action_permissions($assignment->rfq_action_permissions_json ?? '', $role_code, $office_key);

        return [
            'assignment' => $assignment,
            'role_code' => $role_code,
            'office_key' => $office_key,
            'tabs' => $tabs,
            'actions' => $actions,
        ];
    }

    public function staff_can_view_rfq_tab($staff_id, $pr, $tab_key)
    {
        $profile = $this->get_staff_rfq_permission_profile($staff_id, $pr);
        return !empty($profile['tabs'][$tab_key]['can_view']) && ($profile['tabs'][$tab_key]['visibility_mode'] ?? 'visible') === 'visible';
    }

    public function staff_can_act_on_rfq_tab($staff_id, $pr, $tab_key)
    {
        $profile = $this->get_staff_rfq_permission_profile($staff_id, $pr);
        return !empty($profile['tabs'][$tab_key]['can_act']) && ($profile['tabs'][$tab_key]['visibility_mode'] ?? 'visible') === 'visible';
    }

    public function staff_can_do_rfq_action($staff_id, $pr, $action_key)
    {
        $profile = $this->get_staff_rfq_permission_profile($staff_id, $pr);
        return !empty($profile['actions'][$action_key]);
    }

    /**
     * Loads hierarchy override rows with resolved target names for admin maintenance screens.
     */
    public function get_hierarchy_overrides(array $filters = [])
    {
        $table = db_prefix() . 'pr_hierarchy_overrides';
        if (!$this->db->table_exists($table)) {
            return [];
        }

        $this->db->select('o.*, p.program_name, ofc.office_name, d.name AS department_name, CONCAT(s.firstname, " ", s.lastname) AS target_staff_name, hr.role_label AS target_role_label', false)
            ->from($table . ' o')
            ->join(db_prefix() . 'pr_programs p', 'p.id = o.program_id', 'left')
            ->join(db_prefix() . 'pr_offices ofc', 'ofc.id = o.office_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = o.department_id', 'left')
            ->join(db_prefix() . 'staff s', 's.staffid = o.target_staff_id AND s.active = 1', 'left')
            ->join(db_prefix() . 'pr_hierarchy_roles hr', 'hr.role_code = o.target_hierarchy_role_code', 'left');

        if (!empty($filters['program_id'])) {
            $this->db->where('o.program_id', (int) $filters['program_id']);
        }
        if (!empty($filters['office_id'])) {
            $this->db->where('o.office_id', (int) $filters['office_id']);
        }

        return $this->db->order_by('o.sort_order', 'ASC')
            ->order_by('o.id', 'ASC')
            ->get()
            ->result_object();
    }

    /**
     * Builds the nested hierarchy directory grouped by program, office, leaders, and reporting lines.
     */
    public function get_hierarchy_directory(array $filters = [])
    {
        $programs = $this->get_hierarchy_programs();
        $offices = $this->get_hierarchy_offices($filters);
        $assignments = $this->get_hierarchy_assignments($filters);
        $office_program_map = $this->get_hierarchy_office_program_map();

        $program_index = [];
        foreach ($programs as $program) {
            $program->offices = [];
            $program->office_count = 0;
            $program->assignment_count = 0;
            $program_index[(int) $program->id] = $program;
        }

        $office_index = [];
        foreach ($offices as $office) {
            $office->assignments = [];
            $office->leaders = [];
            $office->staff_members = [];
            $office->reporting_lines = [];
            $office->assignment_count = 0;
            $office->leader_count = 0;
            $office_index[(int) $office->id] = $office;

            foreach ($office_program_map[(int) $office->id] ?? [] as $program_id) {
                if (!isset($program_index[(int) $program_id])) {
                    continue;
                }
                $program_index[(int) $program_id]->offices[] = $office;
            }
        }

        foreach ($assignments as $assignment) {
            $office_id = (int) ($assignment->office_id ?? 0);
            if (!isset($office_index[$office_id])) {
                continue;
            }

            $office = $office_index[$office_id];
            $office->assignments[] = $assignment;
            $office->assignment_count++;

            $role_code = (string) ($assignment->hierarchy_role_code ?? '');
            if (in_array($role_code, ['office_head', 'director', 'vp_program', 'president'], true)) {
                $office->leaders[] = $assignment;
            } else {
                $office->staff_members[] = $assignment;
            }

            if (!empty($assignment->reports_to_name)) {
                $office->reporting_lines[] = trim((string) ($assignment->staff_name ?? '')) . ' -> ' . trim((string) $assignment->reports_to_name);
            }
        }

        foreach ($program_index as $program) {
            foreach ($program->offices as $office) {
                $office->leader_count = count($office->leaders);
                $office->reporting_lines = array_values(array_unique(array_filter($office->reporting_lines)));
                $program->office_count++;
                $program->assignment_count += (int) $office->assignment_count;
            }
        }

        return array_values($program_index);
    }

    /**
     * Returns demo login metadata grouped by program, office, and division for local development tooling.
     */
    public function get_development_login_switcher_data()
    {
        $accounts = [];
        $staff_table = db_prefix() . 'staff';
        $assignment_table = db_prefix() . 'pr_staff_office_assignments';
        $office_table = db_prefix() . 'pr_offices';
        $program_office_table = db_prefix() . 'pr_program_offices';
        $program_table = db_prefix() . 'pr_programs';
        $role_table = db_prefix() . 'pr_hierarchy_roles';
        $department_table = db_prefix() . 'procurement_departments';

        if ($this->db->table_exists($assignment_table) && $this->db->table_exists($office_table)) {
            $rows = $this->db->select('
                    s.staffid,
                    s.email,
                    s.firstname,
                    s.lastname,
                    s.two_factor_auth_enabled,
                    a.custom_title,
                    a.hierarchy_role_code,
                    hr.role_label,
                    o.office_name,
                    d.name AS division_name,
                    p.program_name
                ', false)
                ->from($staff_table . ' s')
                ->join($assignment_table . ' a', 'a.staff_id = s.staffid AND a.is_active = 1', 'left')
                ->join($office_table . ' o', 'o.id = a.office_id', 'left')
                ->join($department_table . ' d', 'd.id = o.department_id', 'left')
                ->join($program_office_table . ' po', 'po.office_id = o.id', 'left')
                ->join($program_table . ' p', 'p.id = po.program_id', 'left')
                ->join($role_table . ' hr', 'hr.role_code = a.hierarchy_role_code', 'left')
                ->where('s.active', 1)
                ->group_start()
                ->like('s.email', 'demo.pr.', 'after')
                ->or_like('s.email', 'mock.', 'after')
                ->or_like('s.email', 'demo.', 'after')
                ->group_end()
                ->order_by('s.firstname', 'ASC')
                ->order_by('s.lastname', 'ASC')
                ->get()
                ->result_array();

            foreach ($rows as $row) {
                $staff_id = (int) ($row['staffid'] ?? 0);
                if ($staff_id <= 0 || empty($row['email'])) {
                    continue;
                }

                if (!isset($accounts[$staff_id])) {
                    $accounts[$staff_id] = [
                        'staff_id' => $staff_id,
                        'email' => (string) $row['email'],
                        'name' => trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? '')),
                        'title' => trim((string) ($row['custom_title'] ?? '')) !== ''
                            ? trim((string) $row['custom_title'])
                            : trim((string) ($row['role_label'] ?? '')),
                        'role_code' => (string) ($row['hierarchy_role_code'] ?? ''),
                        'two_factor_auth_enabled' => (int) ($row['two_factor_auth_enabled'] ?? 0),
                        'program_names' => [],
                        'office_names' => [],
                        'division_names' => [],
                    ];
                }

                foreach ([
                    'program_names' => (string) ($row['program_name'] ?? ''),
                    'office_names' => (string) ($row['office_name'] ?? ''),
                    'division_names' => (string) ($row['division_name'] ?? ''),
                ] as $key => $value) {
                    $value = trim($value);
                    if ($value !== '' && !in_array($value, $accounts[$staff_id][$key], true)) {
                        $accounts[$staff_id][$key][] = $value;
                    }
                }
            }
        }

        $known_staff_ids = array_map('intval', array_keys($accounts));
        if (!empty($known_staff_ids)) {
            $this->db->where_not_in('staffid', $known_staff_ids);
        }

        $fallback_rows = $this->db->select('staffid, email, firstname, lastname, two_factor_auth_enabled', false)
            ->from($staff_table)
            ->where('active', 1)
            ->group_start()
            ->like('email', 'demo.pr.', 'after')
            ->or_like('email', 'mock.', 'after')
            ->or_like('email', 'demo.', 'after')
            ->group_end()
            ->order_by('firstname', 'ASC')
            ->order_by('lastname', 'ASC')
            ->get()
            ->result_array();

        foreach ($fallback_rows as $row) {
            $staff_id = (int) ($row['staffid'] ?? 0);
            if ($staff_id <= 0 || empty($row['email']) || isset($accounts[$staff_id])) {
                continue;
            }

            $accounts[$staff_id] = [
                'staff_id' => $staff_id,
                'email' => (string) $row['email'],
                'name' => trim((string) ($row['firstname'] ?? '') . ' ' . (string) ($row['lastname'] ?? '')),
                'title' => 'Dev/Test Account',
                'role_code' => '',
                'two_factor_auth_enabled' => (int) ($row['two_factor_auth_enabled'] ?? 0),
                'program_names' => [],
                'office_names' => [],
                'division_names' => [],
            ];
        }

        foreach ($accounts as &$account) {
            sort($account['program_names']);
            sort($account['office_names']);
            sort($account['division_names']);
            $account['program_label'] = !empty($account['program_names']) ? $account['program_names'][0] : 'Unassigned';
            $account['office_label'] = !empty($account['office_names']) ? $account['office_names'][0] : 'No office';
            $account['division_label'] = !empty($account['division_names']) ? $account['division_names'][0] : 'No division';
            $account['supports_quick_fill'] = $account['two_factor_auth_enabled'] !== 1;
        }
        unset($account);

        $accounts = array_values($accounts);
        usort($accounts, function ($a, $b) {
            return strcasecmp(
                ($a['program_label'] ?? '') . '|' . ($a['office_label'] ?? '') . '|' . ($a['name'] ?? ''),
                ($b['program_label'] ?? '') . '|' . ($b['office_label'] ?? '') . '|' . ($b['name'] ?? '')
            );
        });

        $programs = [];
        $offices = [];
        $divisions = [];
        foreach ($accounts as $account) {
            $programs[$account['program_label']] = $account['program_label'];
            $offices[$account['office_label']] = $account['office_label'];
            $divisions[$account['division_label']] = $account['division_label'];
        }

        ksort($programs, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($offices, SORT_NATURAL | SORT_FLAG_CASE);
        ksort($divisions, SORT_NATURAL | SORT_FLAG_CASE);

        return [
            'shared_password' => 'Procurement123!',
            'programs' => array_values($programs),
            'offices' => array_values($offices),
            'divisions' => array_values($divisions),
            'accounts' => $accounts,
        ];
    }

    /**
     * Persists a hierarchy program row for the admin maintenance workspace.
     */
    public function save_hierarchy_program(array $data, $id = null)
    {
        $table = db_prefix() . 'pr_programs';
        $payload = [
            'program_code' => trim((string) ($data['program_code'] ?? '')),
            'program_name' => trim((string) ($data['program_name'] ?? '')),
            'parent_program_id' => !empty($data['parent_program_id']) ? (int) $data['parent_program_id'] : null,
            'description' => trim((string) ($data['description'] ?? '')),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['program_code'] === '' || $payload['program_name'] === '') {
            return false;
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($table, $payload);
            return (int) $id;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    /**
     * Deletes a hierarchy program row.
     */
    public function delete_hierarchy_program($id)
    {
        return $this->db->where('id', (int) $id)->delete(db_prefix() . 'pr_programs');
    }

    /**
     * Persists an office row and syncs its program memberships.
     */
    public function save_hierarchy_office(array $data, array $program_ids = [], $id = null)
    {
        $table = db_prefix() . 'pr_offices';
        $normalized_office_code = $this->normalize_hierarchy_office_code($data['office_code'] ?? '');
        $payload = [
            'office_key' => trim((string) ($data['office_key'] ?? '')),
            'office_code' => $normalized_office_code !== '' ? $normalized_office_code : null,
            'office_name' => trim((string) ($data['office_name'] ?? '')),
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'description' => trim((string) ($data['description'] ?? '')),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['office_name'] === '') {
            return false;
        }

        if ($normalized_office_code !== '' && strlen($normalized_office_code) !== 3) {
            return false;
        }

        if ($normalized_office_code !== '') {
            $this->db->from($table)
                ->where('office_code', $normalized_office_code);
            if ($id) {
                $this->db->where('id !=', (int) $id);
            }

            if ((int) $this->db->count_all_results() > 0) {
                return false;
            }
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($table, $payload);
            $office_id = (int) $id;
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert($table, $payload);
            $office_id = (int) $this->db->insert_id();
        }

        $this->sync_hierarchy_office_programs($office_id, $program_ids);
        return $office_id;
    }

    protected function normalize_hierarchy_office_code($code)
    {
        $code = strtoupper(trim((string) $code));
        $code = preg_replace('/[^A-Z0-9]/', '', $code);

        return substr($code, 0, 3);
    }

    /**
     * Deletes an office row from the hierarchy registry.
     */
    public function delete_hierarchy_office($id)
    {
        return $this->db->where('id', (int) $id)->delete(db_prefix() . 'pr_offices');
    }

    /**
     * Persists an office assignment and refreshes incomplete PR route assignments when routing changes.
     */
    public function save_hierarchy_assignment(array $data, $id = null)
    {
        $table = db_prefix() . 'pr_staff_office_assignments';
        $office_id = (int) ($data['office_id'] ?? 0);
        $role_code = trim((string) ($data['hierarchy_role_code'] ?? ''));
        $office_key = '';
        if ($office_id > 0 && $this->db->table_exists(db_prefix() . 'pr_offices')) {
            $office_key = (string) $this->db->select('office_key')->from(db_prefix() . 'pr_offices')->where('id', $office_id)->get()->row('office_key');
        }
        $rfq_tab_permissions = $this->normalize_rfq_tab_permissions($data['rfq_tabs'] ?? ($data['rfq_tab_permissions_json'] ?? ''), $role_code, $office_key);
        $rfq_action_permissions = $this->normalize_rfq_action_permissions($data['rfq_actions'] ?? ($data['rfq_action_permissions_json'] ?? ''), $role_code, $office_key);
        $payload = [
            'staff_id' => (int) ($data['staff_id'] ?? 0),
            'office_id' => $office_id,
            'hierarchy_role_code' => $role_code,
            'custom_title' => trim((string) ($data['custom_title'] ?? '')),
            'reports_to_staff_id' => !empty($data['reports_to_staff_id']) ? (int) $data['reports_to_staff_id'] : null,
            'effective_from' => !empty($data['effective_from']) ? $data['effective_from'] : null,
            'effective_to' => !empty($data['effective_to']) ? $data['effective_to'] : null,
            'can_process_ppmp' => !empty($data['can_process_ppmp']) ? 1 : 0,
            'can_process_pr' => !empty($data['can_process_pr']) ? 1 : 0,
            'can_approve_ppmp' => !empty($data['can_approve_ppmp']) ? 1 : 0,
            'can_approve_pr' => !empty($data['can_approve_pr']) ? 1 : 0,
            'can_sign_documents' => !empty($data['can_sign_documents']) ? 1 : 0,
            'can_be_requestor' => !empty($data['can_be_requestor']) ? 1 : 0,
            'force_requestor_signing' => !empty($data['force_requestor_signing']) ? 1 : 0,
            'can_create_purchase_order' => !empty($data['can_create_purchase_order']) ? 1 : 0,
            'can_approve_purchase_order' => !empty($data['can_approve_purchase_order']) ? 1 : 0,
            'can_view_purchase_order' => !empty($data['can_view_purchase_order']) ? 1 : 0,
            'can_access_rfq_workspace' => !empty($data['can_access_rfq_workspace']) ? 1 : 0,
            'rfq_tab_permissions_json' => json_encode($rfq_tab_permissions),
            'rfq_action_permissions_json' => json_encode($rfq_action_permissions),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'notes' => trim((string) ($data['notes'] ?? '')),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['staff_id'] <= 0 || $payload['office_id'] <= 0 || $payload['hierarchy_role_code'] === '') {
            return false;
        }

        $this->db->from($table)
            ->where('staff_id', $payload['staff_id'])
            ->where('office_id', $payload['office_id'])
            ->where('hierarchy_role_code', $payload['hierarchy_role_code'])
            ->where('is_active', 1);
        if ($id) {
            $this->db->where('id !=', (int) $id);
        }
        if ($this->db->count_all_results() > 0 && $payload['is_active']) {
            return false;
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($table, $payload);
            $this->facade->hierarchy_bridge_refresh_all_incomplete_pr_route_assignments();
            return (int) $id;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($table, $payload);
        $assignment_id = (int) $this->db->insert_id();
        if ($assignment_id > 0) {
            $this->facade->hierarchy_bridge_refresh_all_incomplete_pr_route_assignments();
        }

        return $assignment_id;
    }

    /**
     * Deletes an office assignment and refreshes incomplete PR route assignments.
     */
    public function delete_hierarchy_assignment($id)
    {
        $deleted = $this->db->where('id', (int) $id)->delete(db_prefix() . 'pr_staff_office_assignments');
        if ($deleted) {
            $this->facade->hierarchy_bridge_refresh_all_incomplete_pr_route_assignments();
        }

        return $deleted;
    }

    /**
     * Persists a hierarchy override row for explicit signatory and route resolution exceptions.
     */
    public function save_hierarchy_override(array $data, $id = null)
    {
        $table = db_prefix() . 'pr_hierarchy_overrides';
        $payload = [
            'override_label' => trim((string) ($data['override_label'] ?? '')),
            'role_code' => trim((string) ($data['role_code'] ?? '')),
            'program_id' => !empty($data['program_id']) ? (int) $data['program_id'] : null,
            'office_id' => !empty($data['office_id']) ? (int) $data['office_id'] : null,
            'department_id' => !empty($data['department_id']) ? (int) $data['department_id'] : null,
            'document_type' => trim((string) ($data['document_type'] ?? '')),
            'step_code' => trim((string) ($data['step_code'] ?? '')),
            'min_abc' => isset($data['min_abc']) && $data['min_abc'] !== '' ? (float) $data['min_abc'] : null,
            'max_abc' => isset($data['max_abc']) && $data['max_abc'] !== '' ? (float) $data['max_abc'] : null,
            'target_staff_id' => !empty($data['target_staff_id']) ? (int) $data['target_staff_id'] : null,
            'target_hierarchy_role_code' => trim((string) ($data['target_hierarchy_role_code'] ?? '')),
            'notes' => trim((string) ($data['notes'] ?? '')),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
            'is_active' => !empty($data['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['override_label'] === '' || $payload['role_code'] === '') {
            return false;
        }

        if ($id) {
            $this->db->where('id', (int) $id)->update($table, $payload);
            return (int) $id;
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        $this->db->insert($table, $payload);
        return (int) $this->db->insert_id();
    }

    /**
     * Deletes a hierarchy override row.
     */
    public function delete_hierarchy_override($id)
    {
        return $this->db->where('id', (int) $id)->delete(db_prefix() . 'pr_hierarchy_overrides');
    }

    /**
     * Resolves role labels for a staff member within PR context using hierarchy and workflow assignments.
     */
    public function get_staff_pr_role_codes($staff_id, $pr_id = null)
    {
        $roles = [];

        if ($this->facade->has_role((int) $staff_id, 'bac_secretariat')) {
            $roles[] = 'ROLE_BAC_SEC_ADMIN';
            $roles[] = 'ROLE_BAC_SECRETARIAT';
        }
        if ($this->facade->has_role((int) $staff_id, 'dept_head')) {
            $roles[] = 'ROLE_APPROVING_OFFICIAL';
        }
        if ($this->facade->has_role((int) $staff_id, 'vp_admin')) {
            $roles[] = 'ROLE_VP_ADMIN';
        }
        if ($this->facade->has_role((int) $staff_id, 'president')) {
            $roles[] = 'ROLE_PRESIDENT';
        }

        if ($pr_id) {
            $pr = $this->facade->get_request((int) $pr_id);
            if ($pr && (int) $pr->staff_id === (int) $staff_id) {
                $roles[] = 'ROLE_END_USER';
            }

            foreach ($this->facade->get_pr_workflow_steps((int) $pr_id) as $step) {
                if ($this->facade->workflow_bridge_is_staff_assigned_to_workflow_step((int) $step->id, (int) $staff_id)) {
                    $roles[] = 'ROLE_ASSIGNED_ACTOR';
                    $mapped = $this->facade->hierarchy_bridge_map_role_code_from_stage_role($step->role_required ?? '');
                    if ($mapped) {
                        $roles[] = $mapped;
                    }
                }
            }
        }

        if (empty($roles)) {
            $roles[] = 'ROLE_END_USER';
        }

        return array_values(array_unique($roles));
    }

    /**
     * Checks whether the staff member should be treated as a BAC Secretariat admin for printable and admin access.
     */
    public function is_bac_sec_admin($staff_id)
    {
        return is_admin() || $this->facade->has_role((int) $staff_id, 'bac_secretariat');
    }

    /**
     * Shows the current resolved hierarchy target for a role under the provided PR-like context.
     */
    public function preview_hierarchy_resolution($role_code, $department_id = 0, array $options = [])
    {
        $role_code = trim((string) $role_code);
        $department_id = (int) $department_id;
        if ($role_code === '') {
            return null;
        }

        $resolved = $this->facade->hierarchy_bridge_resolve_role_staff_context($role_code, $department_id, $options);
        $staff = !empty($resolved['staff_id']) ? $this->get_active_staff_profile((int) $resolved['staff_id']) : null;
        $context = $this->facade->hierarchy_bridge_get_hierarchy_context_for_department($department_id);
        $resolved_staff_id = $staff ? (int) ($resolved['staff_id'] ?? 0) : 0;
        $resolved_source = (string) ($resolved['source'] ?? 'none');
        $resolved_note = (string) ($resolved['note'] ?? '');

        if (!empty($resolved['staff_id']) && !$staff) {
            $resolved_source = 'inactive_staff_filtered';
            $resolved_note = trim($resolved_note . ' Resolved staff is inactive in tblstaff, so the hierarchy page hides it.');
        }

        return [
            'role_code' => $role_code,
            'department_id' => $department_id,
            'program_id' => (int) ($resolved['program_id'] ?? ($options['program_id'] ?? ($context['program_id'] ?? 0))),
            'office_id' => (int) ($resolved['office_id'] ?? ($options['office_id'] ?? ($context['office_id'] ?? 0))),
            'requestor_staff_id' => (int) ($options['requestor_staff_id'] ?? 0),
            'document_type' => trim((string) ($options['document_type'] ?? '')),
            'step_code' => trim((string) ($options['step_code'] ?? '')),
            'abc_amount' => isset($options['abc_amount']) && $options['abc_amount'] !== '' ? (float) $options['abc_amount'] : null,
            'source' => $resolved_source,
            'context_source' => (string) ($resolved['context_source'] ?? ''),
            'note' => $resolved_note,
            'staff_id' => $resolved_staff_id,
            'staff_name' => $staff ? trim((string) ($staff->firstname ?? '') . ' ' . (string) ($staff->lastname ?? '')) : '',
            'staff_position' => $staff->position ?? '',
        ];
    }

    /**
     * Summarizes key hierarchy-dependent signatory roles for a PR so admins can verify resolver outputs quickly.
     */
    public function get_pr_hierarchy_resolution_summary($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $checks = [
            ['role_code' => 'ROLE_APPROVING_OFFICIAL', 'label' => 'Approving Official', 'document_type' => 'abstract'],
            ['role_code' => 'ROLE_VP_ADMIN', 'label' => 'VP / Program Lead', 'document_type' => 'abstract'],
            ['role_code' => 'ROLE_PRESIDENT', 'label' => 'President', 'document_type' => 'abstract'],
            ['role_code' => 'ROLE_BAC_SECRETARIAT', 'label' => 'BAC Secretariat', 'document_type' => 'rfq'],
            ['role_code' => 'ROLE_ACCOUNTING', 'label' => 'Accounting / FMS', 'document_type' => 'po', 'step_code' => 'po_approver'],
            ['role_code' => 'ROLE_BUDGET', 'label' => 'Budget Office', 'document_type' => 'bur'],
        ];

        $rows = [];
        foreach ($checks as $check) {
            $rows[] = array_merge($check, $this->preview_hierarchy_resolution((string) $check['role_code'], (int) ($pr->department_id ?? 0), [
                'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
                'document_type' => (string) ($check['document_type'] ?? ''),
                'step_code' => (string) ($check['step_code'] ?? ''),
                'abc_amount' => (float) ($pr->abc_amount ?? 0),
            ]) ?: []);
        }

        return $rows;
    }

    /**
     * Compares stored workflow route assignees with hierarchy-resolved targets for each PR stage.
     */
    public function get_pr_route_resolution_summary($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $programs = [];
        foreach ($this->get_hierarchy_programs() as $program) {
            $programs[(int) $program->id] = $program->program_name;
        }
        $offices = [];
        foreach ($this->get_hierarchy_offices() as $office) {
            $offices[(int) $office->id] = $office->office_name;
        }
        $hierarchy_roles = [];
        foreach ($this->get_hierarchy_roles() as $role) {
            $hierarchy_roles[(string) $role->role_code] = $role->role_label;
        }

        $rows = [];
        foreach ($this->facade->get_workflow_routes((int) $pr_id) as $route) {
            $expected = $this->facade->get_workflow_route_resolution([
                'assigned_role' => $route->assigned_role,
                'stage_code' => $route->stage_code,
                'target_program_id' => $route->target_program_id ?? null,
                'target_office_id' => $route->target_office_id ?? null,
                'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
                'target_capability' => $route->target_capability ?? '',
                'resolution_mode' => $route->resolution_mode ?? 'auto',
                'target_staff_id' => $route->target_staff_id ?? null,
                'manual_override_staff_ids' => [],
            ], $pr);

            $expected_staff_names = [];
            foreach ((array) ($expected['assigned_staff_ids'] ?? []) as $expected_staff_id) {
                $staff = $this->get_staff_profile((int) $expected_staff_id);
                if ($staff) {
                    $expected_staff_names[] = trim((string) ($staff->firstname ?? '') . ' ' . (string) ($staff->lastname ?? ''));
                }
            }
            $expected_staff_names = array_values(array_filter(array_unique($expected_staff_names)));

            $rows[] = [
                'stage_order' => (int) ($route->stage_order ?? 0),
                'stage_code' => (string) $route->stage_code,
                'stage_name' => (string) $route->stage_name,
                'assigned_role' => (string) $route->assigned_role,
                'target_program_name' => $programs[(int) ($route->target_program_id ?? 0)] ?? '',
                'target_office_name' => $offices[(int) ($route->target_office_id ?? 0)] ?? '',
                'target_role_label' => $hierarchy_roles[(string) ($route->target_hierarchy_role_code ?? '')] ?? (string) ($route->target_hierarchy_role_code ?? ''),
                'target_capability' => (string) ($route->target_capability ?? ''),
                'resolution_mode' => (string) ($route->resolution_mode ?? 'auto'),
                'current_assignees' => (array) ($route->assigned_staff_names ?? []),
                'expected_assignees' => $expected_staff_names,
                'expected_assignee' => implode(', ', $expected_staff_names),
                'expected_source' => (string) ($expected['resolution_source'] ?? ''),
                'expected_note' => (string) ($expected['resolution_note'] ?? ''),
            ];
        }

        return $rows;
    }

    /**
     * Flags PRs whose saved department context no longer matches the requestor's active VP/program assignment.
     */
    public function get_pr_context_mismatch_summary($pr_id)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return null;
        }

        $department_context = $this->facade->get_hierarchy_context_for_department((int) ($pr->department_id ?? 0));
        $requestor_context = $this->get_requestor_hierarchy_context((int) ($pr->staff_id ?? 0));
        if ((int) ($requestor_context['program_id'] ?? 0) <= 0 || (string) ($requestor_context['hierarchy_role_code'] ?? '') !== 'vp_program') {
            return null;
        }

        $is_mismatch = (int) ($department_context['program_id'] ?? 0) !== (int) ($requestor_context['program_id'] ?? 0)
            || (int) ($department_context['office_id'] ?? 0) !== (int) ($requestor_context['office_id'] ?? 0);

        if (!$is_mismatch) {
            return null;
        }

        $programs = [];
        foreach ($this->get_hierarchy_programs() as $program) {
            $programs[(int) $program->id] = $program->program_name;
        }
        $offices = [];
        foreach ($this->get_hierarchy_offices() as $office) {
            $offices[(int) $office->id] = $office->office_name;
        }

        return [
            'headline' => 'Requestor hierarchy context differs from the PR department context.',
            'message' => 'This PR was saved under the department hierarchy, but the requestor is a VP/program lead. Approval routing should now prefer the requestor hierarchy context for VP-level escalation.',
            'department_program' => $programs[(int) ($department_context['program_id'] ?? 0)] ?? '',
            'department_office' => $offices[(int) ($department_context['office_id'] ?? 0)] ?? '',
            'requestor_program' => $programs[(int) ($requestor_context['program_id'] ?? 0)] ?? '',
            'requestor_office' => $offices[(int) ($requestor_context['office_id'] ?? 0)] ?? '',
        ];
    }

    /**
     * Compares saved document signatories against hierarchy-resolved staff for the PR context.
     */
    public function get_pr_signatory_mismatch_summary($pr_id, $staff_id = 0)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        if (!$pr) {
            return [];
        }

        $document_options = [
            'rfq' => ['step_code_map' => ['ROLE_BAC_SECRETARIAT' => 'rfq_creation']],
            'abstract' => ['step_code_map' => ['ROLE_BAC_SECRETARIAT' => 'abstract_preparation', 'ROLE_APPROVING_OFFICIAL' => 'abstract_preparation', 'ROLE_VP_ADMIN' => 'abstract_preparation']],
            'po' => ['step_code_map' => ['ROLE_BAC_SECRETARIAT' => 'purchase_order', 'ROLE_APPROVING_OFFICIAL' => 'po_approver', 'ROLE_ACCOUNTING' => 'po_approver']],
            'dv' => ['step_code_map' => ['ROLE_APPROVING_OFFICIAL' => 'accounting_or_fms', 'ROLE_ACCOUNTING' => 'accounting_or_fms', 'ROLE_VP_ADMIN' => 'vp_admin_or_admin']],
        ];

        $rows = [];
        foreach ($document_options as $document_type => $config) {
            $signatories = $this->facade->get_document_signatory_states((int) $pr_id, (string) $document_type, (int) $staff_id);
            foreach ($signatories as $signatory) {
                $role_code = trim((string) ($signatory['role_code'] ?? ''));
                if ($role_code === '' || $role_code === 'ROLE_END_USER') {
                    continue;
                }

                $expected = $this->preview_hierarchy_resolution($role_code, (int) ($pr->department_id ?? 0), [
                    'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
                    'document_type' => $document_type,
                    'step_code' => (string) (($config['step_code_map'][$role_code] ?? '')),
                    'abc_amount' => (float) ($pr->abc_amount ?? 0),
                ]);

                $actual_staff_id = (int) ($signatory['staff_id'] ?? 0);
                $expected_staff_id = (int) ($expected['staff_id'] ?? 0);
                $is_match = $expected_staff_id > 0 && $actual_staff_id === $expected_staff_id;

                $rows[] = [
                    'document_type' => $document_type,
                    'slot_label' => (string) ($signatory['slot_label'] ?? 'Signatory'),
                    'role_code' => $role_code,
                    'actual_staff_id' => $actual_staff_id,
                    'actual_name' => (string) ($signatory['name'] ?? ''),
                    'actual_source' => (string) ($signatory['resolution_source'] ?? ''),
                    'expected_staff_id' => $expected_staff_id,
                    'expected_name' => (string) ($expected['staff_name'] ?? ''),
                    'expected_source' => (string) ($expected['source'] ?? ''),
                    'expected_note' => (string) ($expected['note'] ?? ''),
                    'is_match' => $is_match,
                ];
            }
        }

        return $rows;
    }

    /**
     * Builds preset target previews so workflow admins can see who each hierarchy assignment would resolve to.
     */
    public function get_workflow_preset_stage_preview_map(array $items_by_stage, $method_code = '')
    {
        $rows = [];
        foreach ($items_by_stage as $stage_code => $items) {
            $base = is_array($items) && !empty($items) ? $items[0] : null;
            if (!$base) {
                continue;
            }

            $target_program_id = (int) ($base->target_program_id ?? 0);
            $target_office_id = (int) ($base->target_office_id ?? 0);
            $target_hierarchy_role_code = trim((string) ($base->target_hierarchy_role_code ?? ''));
            $manual_override_rows = array_filter((array) $items, function ($item) {
                return !empty($item->target_staff_id) || !empty($item->assigned_staff_id);
            });

            $preview = [
                'target_summary' => 'No organization target configured yet.',
                'staff_name' => '',
                'source' => '',
                'note' => '',
            ];

            if (!empty($manual_override_rows)) {
                $names = [];
                foreach ($manual_override_rows as $item) {
                    $names[] = trim((string) ($item->target_staff_name ?? $item->staff_name ?? ''));
                }
                $names = array_values(array_filter(array_unique($names)));
                $preview = [
                    'target_summary' => 'Manual staff override',
                    'staff_name' => implode(', ', $names),
                    'source' => 'manual_override',
                    'note' => 'This stage currently uses legacy/manual staff override assignments.',
                ];
            } elseif ($target_hierarchy_role_code !== '' || $target_program_id > 0 || $target_office_id > 0) {
                $capability = trim((string) ($base->target_capability ?? '')) ?: 'process_pr';
                $staff_ids = [];
                if ($target_hierarchy_role_code !== '') {
                    $staff_ids = $this->find_hierarchy_staff_ids_by_role_codes([$target_hierarchy_role_code], [
                        'program_id' => $target_program_id ?: null,
                        'office_id' => $target_office_id ?: null,
                        'capability' => $capability,
                    ]);
                } elseif ($target_office_id > 0) {
                    $stage_role = (string) ($base->assigned_role ?? '');
                    $shared_role_codes = in_array($stage_role, ['bac_secretariat', 'procurement_buyer'], true)
                        ? ['office_head', 'focal_person', 'staff']
                        : [];
                    if (!empty($shared_role_codes)) {
                        $staff_ids = $this->find_hierarchy_staff_ids_by_role_codes($shared_role_codes, [
                            'program_id' => $target_program_id ?: null,
                            'office_id' => $target_office_id,
                            'capability' => $capability,
                        ]);
                    }
                }

                $staff_names = [];
                foreach ($staff_ids as $staff_id) {
                    $staff = $this->get_staff_profile((int) $staff_id);
                    if ($staff) {
                        $staff_names[] = trim((string) ($staff->firstname ?? '') . ' ' . (string) ($staff->lastname ?? ''));
                    }
                }
                $staff_names = array_values(array_filter(array_unique($staff_names)));
                $preview = [
                    'target_summary' => trim(implode(' / ', array_filter([
                        (string) ($base->target_program_name ?? ''),
                        (string) ($base->target_office_name ?? ''),
                        (string) ($base->target_hierarchy_role_label ?? $target_hierarchy_role_code),
                    ]))),
                    'staff_name' => implode(', ', $staff_names),
                    'source' => !empty($staff_names) ? 'hierarchy_target' : 'unresolved',
                    'note' => !empty($staff_names)
                        ? 'Current hierarchy target resolves to these eligible staff members.'
                        : 'This stage will resolve at runtime from the selected organization target.',
                ];
            }

            $rows[$stage_code] = $preview;
        }

        return $rows;
    }

    /**
     * Summarizes whether the requestor's active hierarchy assignment can safely realign unfinished workflow routes.
     */
    public function get_requestor_assignment_sync_state($pr_id, $viewer_staff_id = 0)
    {
        $pr = $this->facade->get_request((int) $pr_id);
        $viewer_staff_id = (int) $viewer_staff_id;
        if (!$pr) {
            return null;
        }

        $is_requestor = (int) ($pr->staff_id ?? 0) === $viewer_staff_id;
        $assignments = $this->get_requestor_active_assignment_candidates((int) ($pr->staff_id ?? 0));
        $assignment = !empty($assignments) ? $assignments[0] : null;
        $department_ids = array_values(array_unique(array_filter(array_map(function ($row) {
            return (int) ($row['department_id'] ?? 0);
        }, $assignments))));
        $is_ambiguous = count($department_ids) > 1;
        if (!$assignment || empty($assignment['department_id'])) {
            return [
                'is_visible' => false,
                'can_sync' => false,
                'is_requestor' => $is_requestor,
                'message' => 'No active hierarchy assignment with a department mapping is available for the requestor.',
            ];
        }

        if ($is_ambiguous) {
            return [
                'is_visible' => false,
                'can_sync' => false,
                'is_requestor' => $is_requestor,
                'is_ambiguous' => true,
                'active_assignment_count' => count($assignments),
                'message' => 'The requestor has multiple active hierarchy assignments across different departments. Please ask an administrator to clean up the hierarchy assignments first.',
            ];
        }

        $current_department_id = (int) ($pr->department_id ?? 0);
        $new_department_id = (int) ($assignment['department_id'] ?? 0);
        $has_mismatch = $current_department_id > 0 && $new_department_id > 0 && $current_department_id !== $new_department_id;

        $eligible_routes = [];
        $blocked_manual_overrides = [];
        foreach ($this->facade->get_workflow_routes((int) $pr_id) as $route) {
            if (in_array((string) ($route->status ?? 'pending'), ['completed', 'skipped'], true)) {
                continue;
            }
            if (($route->resolution_mode ?? 'auto') === 'manual_override') {
                $blocked_manual_overrides[] = (string) $route->stage_name;
                continue;
            }
            if (($route->assigned_role ?? '') === 'end_user') {
                continue;
            }
            $eligible_routes[] = (string) $route->stage_name;
        }

        $can_sync = $is_requestor && $has_mismatch && !empty($eligible_routes);
        $message = $has_mismatch
            ? 'Your current active assignment points to a different office/division than this PR. You can update unfinished workflow routing to match your new assignment.'
            : 'Your active assignment already matches the PR workflow context.';

        if ($has_mismatch && empty($eligible_routes)) {
            $message = 'A different assignment was detected, but there are no unfinished workflow stages eligible for reassignment.';
        }

        $ignored_target_department_id = $this->get_requestor_assignment_sync_ignore_target_department($pr_id, (int) ($pr->staff_id ?? 0));
        $is_ignored = $is_requestor && $has_mismatch && $ignored_target_department_id > 0 && $ignored_target_department_id === $new_department_id;

        return [
            'is_visible' => $is_requestor && $has_mismatch && !$is_ignored,
            'can_sync' => $can_sync,
            'is_requestor' => $is_requestor,
            'is_ambiguous' => false,
            'is_ignored' => $is_ignored,
            'current_department_id' => $current_department_id,
            'current_department_name' => (string) ($pr->department_name ?? ''),
            'new_department_id' => $new_department_id,
            'new_department_name' => (string) ($assignment['department_name'] ?? ''),
            'new_program_name' => (string) ($assignment['program_name'] ?? ''),
            'new_office_name' => (string) ($assignment['office_name'] ?? ''),
            'new_role_code' => (string) ($assignment['hierarchy_role_code'] ?? ''),
            'eligible_routes' => $eligible_routes,
            'blocked_manual_overrides' => $blocked_manual_overrides,
            'message' => $message,
        ];
    }

    /**
     * Lets the requestor dismiss the assignment transfer notice for the currently detected target department.
     */
    public function ignore_requestor_assignment_sync($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $pr = $this->facade->get_request($pr_id);
        if (!$pr || (int) ($pr->staff_id ?? 0) !== $staff_id) {
            return ['success' => false, 'message' => 'Only the requestor can ignore this notice.'];
        }

        $sync_state = $this->get_requestor_assignment_sync_state($pr_id, $staff_id);
        if (empty($sync_state['current_department_id']) || empty($sync_state['new_department_id'])) {
            return ['success' => false, 'message' => 'There is no assignment transfer notice to ignore.'];
        }

        if (!empty($sync_state['is_ambiguous'])) {
            return ['success' => false, 'message' => 'This request has ambiguous active assignments and cannot be ignored this way.'];
        }

        $saved = $this->set_requestor_assignment_sync_ignore_target_department($pr_id, $staff_id, (int) $sync_state['new_department_id']);
        if ($saved) {
            $this->facade->add_activity_log(
                $pr_id,
                null,
                $staff_id,
                $this->facade->get_primary_pr_role_code($staff_id, $pr_id),
                'system',
                'Requestor dismissed the assignment transfer notice for target department: ' . ($sync_state['new_department_name'] ?: ('Department #' . (int) $sync_state['new_department_id'])) . '.'
            );
        }

        return [
            'success' => (bool) $saved,
            'message' => $saved ? 'Assignment transfer notice ignored for this new assignment.' : 'Failed to ignore the assignment transfer notice.',
        ];
    }

    /**
     * Reassigns unfinished workflow routes to the requestor's current hierarchy context and logs the change.
     */
    public function sync_requestor_assignment_workflow($pr_id, $staff_id)
    {
        $pr_id = (int) $pr_id;
        $staff_id = (int) $staff_id;
        $pr = $this->facade->get_request($pr_id);
        if (!$pr || (int) ($pr->staff_id ?? 0) !== $staff_id) {
            return ['success' => false, 'message' => 'Only the requestor can update this workflow assignment.'];
        }

        $sync_state = $this->get_requestor_assignment_sync_state($pr_id, $staff_id);
        if (empty($sync_state['can_sync'])) {
            return ['success' => false, 'message' => (string) ($sync_state['message'] ?? 'Workflow alignment is not available.')];
        }

        $old_department_name = (string) ($sync_state['current_department_name'] ?? '');
        $new_department_name = (string) ($sync_state['new_department_name'] ?? '');
        $old_department_id = (int) ($sync_state['current_department_id'] ?? 0);
        $new_department_id = (int) ($sync_state['new_department_id'] ?? 0);

        if ($new_department_id <= 0 || $new_department_id === $old_department_id) {
            return ['success' => false, 'message' => 'The PR is already aligned with your current assignment.'];
        }

        $this->set_requestor_assignment_sync_ignore_target_department($pr_id, $staff_id, 0);

        $before_routes = [];
        foreach ($this->facade->get_workflow_routes($pr_id) as $route) {
            if (in_array((string) ($route->status ?? 'pending'), ['completed', 'skipped'], true)) {
                continue;
            }
            $before_routes[(string) $route->stage_code] = [
                'stage_name' => (string) $route->stage_name,
                'assignees' => (array) ($route->assigned_staff_names ?? []),
            ];
        }

        $this->facade->update_request($pr_id, ['department_id' => $new_department_id]);
        $this->facade->sync_pr_workflow_from_records($pr_id, $staff_id);

        $changed_stages = [];
        foreach ($this->facade->get_workflow_routes($pr_id) as $route) {
            $stage_code = (string) $route->stage_code;
            if (!isset($before_routes[$stage_code])) {
                continue;
            }
            $before_names = array_values(array_filter((array) $before_routes[$stage_code]['assignees']));
            $after_names = array_values(array_filter((array) ($route->assigned_staff_names ?? [])));
            if ($before_names !== $after_names) {
                $changed_stages[] = (string) $route->stage_name;
            }
        }

        $message = 'Workflow updated from ' . ($old_department_name ?: ('Department #' . $old_department_id))
            . ' to ' . ($new_department_name ?: ('Department #' . $new_department_id)) . '.';
        if (!empty($changed_stages)) {
            $message .= ' Reassigned stages: ' . implode(', ', $changed_stages) . '.';
        }
        if (!empty($sync_state['blocked_manual_overrides'])) {
            $message .= ' Manual overrides were preserved for: ' . implode(', ', $sync_state['blocked_manual_overrides']) . '.';
        }

        $this->facade->add_activity_log(
            $pr_id,
            null,
            $staff_id,
            $this->facade->get_primary_pr_role_code($staff_id, $pr_id),
            'system',
            'Requestor assignment sync applied. ' . $message
        );

        return [
            'success' => true,
            'message' => $message,
            'changed_stages' => $changed_stages,
        ];
    }

    protected function get_requestor_assignment_sync_ignore_target_department($pr_id, $staff_id)
    {
        $table = db_prefix() . 'pr_request_flags';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $row = $this->db->select('flag_value')
            ->from($table)
            ->where('pr_id', (int) $pr_id)
            ->where('staff_id', (int) $staff_id)
            ->where('flag_key', 'requestor_assignment_sync_ignore_target_department')
            ->get()
            ->row();

        return (int) ($row->flag_value ?? 0);
    }

    protected function set_requestor_assignment_sync_ignore_target_department($pr_id, $staff_id, $target_department_id)
    {
        $table = db_prefix() . 'pr_request_flags';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $payload = [
            'pr_id' => (int) $pr_id,
            'staff_id' => (int) $staff_id,
            'flag_key' => 'requestor_assignment_sync_ignore_target_department',
            'flag_value' => (string) (int) $target_department_id,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        $existing = $this->db->select('id')
            ->from($table)
            ->where('pr_id', (int) $pr_id)
            ->where('staff_id', (int) $staff_id)
            ->where('flag_key', 'requestor_assignment_sync_ignore_target_department')
            ->get()
            ->row();

        if ($existing) {
            return $this->db->where('id', (int) $existing->id)->update($table, $payload);
        }

        $payload['created_at'] = date('Y-m-d H:i:s');
        return $this->db->insert($table, $payload);
    }

    protected function sync_hierarchy_office_programs($office_id, array $program_ids)
    {
        $table = db_prefix() . 'pr_program_offices';
        if (!$this->db->table_exists($table) || (int) $office_id <= 0) {
            return;
        }

        $program_ids = array_values(array_unique(array_filter(array_map('intval', $program_ids))));
        $this->db->where('office_id', (int) $office_id)->delete($table);

        foreach ($program_ids as $program_id) {
            $this->db->insert($table, [
                'office_id' => (int) $office_id,
                'program_id' => (int) $program_id,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        }
    }

    // -------------------------------------------------------------------------
    // Role / label helpers
    // -------------------------------------------------------------------------

    public function map_role_code_from_stage_role($assigned_role)
    {
        $map = [
            'end_user' => 'ROLE_END_USER',
            'dept_head' => 'ROLE_APPROVING_OFFICIAL',
            'bac_secretariat' => 'ROLE_BAC_SECRETARIAT',
            'procurement_buyer' => 'ROLE_PROCUREMENT_BUYER',
            'vp_admin' => 'ROLE_VP_ADMIN',
            'president' => 'ROLE_PRESIDENT',
            'accounting_office' => 'ROLE_ACCOUNTING',
            'budget_office' => 'ROLE_BUDGET',
            'fms' => 'ROLE_FMS',
            'internal_audit' => 'ROLE_INTERNAL_AUDIT',
            'gpso' => 'ROLE_GOODS_SUPPLY',
            'twg' => 'ROLE_TWG',
            'cashier' => 'ROLE_CASHIER',
        ];

        return $map[$assigned_role] ?? null;
    }

    /**
     * Returns the highest-priority resolved PR role code for the staff member.
     */
    public function get_primary_pr_role_code($staff_id, $pr_id = null)
    {
        $roles = $this->get_staff_pr_role_codes((int) $staff_id, $pr_id);
        return $roles[0] ?? 'ROLE_END_USER';
    }

    public function get_role_label($role_code)
    {
        $labels = [
            'ROLE_END_USER' => 'End User',
            'ROLE_APPROVING_OFFICIAL' => 'Approving Official',
            'ROLE_BAC_SECRETARIAT' => 'BAC Secretariat',
            'ROLE_BAC_SEC_ADMIN' => 'BAC Secretariat Admin',
            'ROLE_PROCUREMENT_BUYER' => 'Procurement Buyer',
            'ROLE_VP_ADMIN' => 'VP / Program Lead',
            'ROLE_PRESIDENT' => 'President',
            'ROLE_ACCOUNTING' => 'Accounting',
            'ROLE_BUDGET' => 'Budget Office',
            'ROLE_FMS' => 'FMS',
            'ROLE_INTERNAL_AUDIT' => 'Internal Audit',
            'ROLE_GOODS_SUPPLY' => 'Goods, Property and Supply',
            'ROLE_TWG_TECHNICAL_INSPECTOR' => 'TWG Technical Inspector',
            'ROLE_PROPERTY_INSPECTOR' => 'Property Inspector',
            'ROLE_CHIEF_PROPERTY_SUPPLY' => 'Chief of Property and Supply',
            'ROLE_WAREHOUSE_CUSTODIAN' => 'Warehouse Custodian',
            'ROLE_RECEIVING_PERSONNEL' => 'Receiving Personnel',
            'ROLE_TWG' => 'Technical Working Group',
            'ROLE_CASHIER' => 'Cashier',
            'ROLE_ASSIGNED_ACTOR' => 'Assigned Actor',
            'ROLE_CHIEF_PROCUREMENT' => 'Chief, Procurement Division',
            'ROLE_ADMIN_DIRECTOR' => 'Director, Administrative Services Office',
        ];

        return $labels[(string) $role_code] ?? ucwords(strtolower(str_replace('_', ' ', str_replace('ROLE_', '', (string) $role_code))));
    }

    // -------------------------------------------------------------------------
    // Staff profile helpers
    // -------------------------------------------------------------------------

    public function get_staff_profile($staff_id)
    {
        $select = ['staffid', 'firstname', 'lastname'];
        if ($this->db->field_exists('position', db_prefix() . 'staff')) {
            $select[] = 'position';
        } else {
            $select[] = '"" AS position';
        }

        return $this->db->select(implode(', ', $select), false)
            ->where('staffid', (int) $staff_id)
            ->get(db_prefix() . 'staff')
            ->row();
    }

    public function get_active_staff_profile($staff_id)
    {
        $select = ['staffid', 'firstname', 'lastname'];
        if ($this->db->field_exists('position', db_prefix() . 'staff')) {
            $select[] = 'position';
        } else {
            $select[] = '"" AS position';
        }

        return $this->db->select(implode(', ', $select), false)
            ->where('staffid', (int) $staff_id)
            ->where('active', 1)
            ->get(db_prefix() . 'staff')
            ->row();
    }

    protected function upsert_end_user_meta($staff_id)
    {
        $staff_id = (int) $staff_id;
        $meta_table = db_prefix() . 'user_meta';
        if ($staff_id <= 0 || !$this->db->table_exists($meta_table)) {
            return false;
        }

        $existing = $this->db->select('id')
            ->from($meta_table)
            ->where('staff_id', $staff_id)
            ->where('meta_key', $this->end_user_meta_key)
            ->get()
            ->row();

        if ($existing) {
            $this->db->where('id', (int) $existing->id)->update($meta_table, ['meta_value' => '1']);
            return true;
        }

        $this->db->insert($meta_table, [
            'staff_id' => $staff_id,
            'meta_key' => $this->end_user_meta_key,
            'meta_value' => '1',
        ]);

        return $this->db->affected_rows() > 0;
    }

    public function get_staff_names_for_ids(array $staff_ids)
    {
        $names = [];
        foreach (array_values(array_unique(array_map('intval', $staff_ids))) as $staff_id) {
            if ($staff_id <= 0) {
                continue;
            }

            $staff = $this->get_staff_profile($staff_id);
            if ($staff) {
                $names[] = trim((string) ($staff->firstname ?? '') . ' ' . (string) ($staff->lastname ?? ''));
            }
        }

        return array_values(array_filter(array_unique($names)));
    }

    // -------------------------------------------------------------------------
    // Hierarchy context / resolution helpers
    // -------------------------------------------------------------------------

    public function get_hierarchy_context_for_department($department_id)
    {
        $department_id = (int) $department_id;
        if ($department_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_offices')) {
            return ['office_id' => 0, 'program_id' => 0];
        }

        $row = $this->db->select('o.id AS office_id, po.program_id', false)
            ->from(db_prefix() . 'pr_offices o')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = o.id', 'left')
            ->where('o.department_id', $department_id)
            ->where('o.is_active', 1)
            ->order_by('po.program_id', 'ASC')
            ->get()
            ->row_array();

        return [
            'office_id' => (int) ($row['office_id'] ?? 0),
            'program_id' => (int) ($row['program_id'] ?? 0),
        ];
    }

    public function get_parent_program_id($program_id)
    {
        $program_id = (int) $program_id;
        if ($program_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_programs')) {
            return 0;
        }

        $row = $this->db->select('parent_program_id')
            ->from(db_prefix() . 'pr_programs')
            ->where('id', $program_id)
            ->get()
            ->row();

        return (int) ($row->parent_program_id ?? 0);
    }

    public function get_requestor_hierarchy_context($staff_id)
    {
        $staff_id = (int) $staff_id;
        if (isset($this->runtime_requestor_hierarchy_context_cache[$staff_id])) {
            return $this->runtime_requestor_hierarchy_context_cache[$staff_id];
        }

        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return $this->runtime_requestor_hierarchy_context_cache[$staff_id] = ['office_id' => 0, 'program_id' => 0, 'hierarchy_role_code' => '', 'reports_to_staff_id' => 0];
        }

        $today = date('Y-m-d');
        $row = $this->db->select('a.office_id, po.program_id, a.hierarchy_role_code, a.reports_to_staff_id', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->group_start()->where('a.effective_from', null)->or_where('a.effective_from <=', $today)->group_end()
            ->group_start()->where('a.effective_to', null)->or_where('a.effective_to >=', $today)->group_end()
            ->order_by("FIELD(a.hierarchy_role_code, 'vp_program', 'director', 'office_head', 'focal_person', 'staff')", '', false)
            ->order_by('po.program_id', 'ASC')
            ->order_by('a.office_id', 'ASC')
            ->get()
            ->row_array();

        return $this->runtime_requestor_hierarchy_context_cache[$staff_id] = [
            'office_id' => (int) ($row['office_id'] ?? 0),
            'program_id' => (int) ($row['program_id'] ?? 0),
            'hierarchy_role_code' => (string) ($row['hierarchy_role_code'] ?? ''),
            'reports_to_staff_id' => (int) ($row['reports_to_staff_id'] ?? 0),
        ];
    }

    public function get_requestor_active_assignment_summary($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return null;
        }

        $today = date('Y-m-d');
        $row = $this->db->select('a.id, a.staff_id, a.office_id, a.hierarchy_role_code, a.reports_to_staff_id, o.office_name, o.department_id, d.name AS department_name, po.program_id, p.program_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = o.department_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->group_start()->where('a.effective_from', null)->or_where('a.effective_from <=', $today)->group_end()
            ->group_start()->where('a.effective_to', null)->or_where('a.effective_to >=', $today)->group_end()
            ->order_by("FIELD(a.hierarchy_role_code, 'vp_program', 'director', 'office_head', 'focal_person', 'staff')", '', false)
            ->order_by('po.program_id', 'ASC')
            ->order_by('a.office_id', 'ASC')
            ->get()
            ->row_array();

        return $row ?: null;
    }

    public function get_requestor_active_assignment_candidates($staff_id)
    {
        $staff_id = (int) $staff_id;
        if ($staff_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return [];
        }

        $today = date('Y-m-d');
        return $this->db->select('a.id, a.staff_id, a.office_id, a.hierarchy_role_code, a.reports_to_staff_id, o.office_name, o.department_id, d.name AS department_name, po.program_id, p.program_name', false)
            ->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'procurement_departments d', 'd.id = o.department_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_programs p', 'p.id = po.program_id', 'left')
            ->where('a.staff_id', $staff_id)
            ->where('a.is_active', 1)
            ->group_start()->where('a.effective_from', null)->or_where('a.effective_from <=', $today)->group_end()
            ->group_start()->where('a.effective_to', null)->or_where('a.effective_to >=', $today)->group_end()
            ->order_by("FIELD(a.hierarchy_role_code, 'vp_program', 'director', 'office_head', 'focal_person', 'staff')", '', false)
            ->order_by('po.program_id', 'ASC')
            ->order_by('a.office_id', 'ASC')
            ->get()
            ->result_array();
    }

    public function should_prefer_requestor_hierarchy_context($role_code, $requestor_staff_id)
    {
        $requestor_staff_id = (int) $requestor_staff_id;
        if ($requestor_staff_id <= 0) {
            return false;
        }

        return in_array((string) $role_code, ['ROLE_APPROVING_OFFICIAL', 'ROLE_VP_ADMIN', 'ROLE_PRESIDENT'], true);
    }

    public function build_hierarchy_resolution_context($role_code, $department_id = null, array $options = [])
    {
        $department_context = $this->get_hierarchy_context_for_department((int) $department_id);
        $context = [
            'program_id' => (int) ($department_context['program_id'] ?? 0),
            'office_id' => (int) ($department_context['office_id'] ?? 0),
            'context_source' => 'department_context',
            'context_note' => 'Resolved from the PR department hierarchy context.',
        ];

        $explicit_program_id = (int) ($options['program_id'] ?? 0);
        $explicit_office_id = (int) ($options['office_id'] ?? 0);
        $resolution_mode = trim((string) ($options['resolution_mode'] ?? ''));
        if ($explicit_program_id > 0 || $explicit_office_id > 0) {
            $context['program_id'] = $explicit_program_id > 0 ? $explicit_program_id : $context['program_id'];
            $context['office_id'] = $explicit_office_id > 0 ? $explicit_office_id : $context['office_id'];
            $context['context_source'] = 'explicit_target';
            $context['context_note'] = 'Resolved from the route or preset organizational target.';
            return $context;
        }

        $requestor_staff_id = (int) ($options['requestor_staff_id'] ?? 0);
        if (
            ($resolution_mode === 'requestor_first' || $resolution_mode === '' || $resolution_mode === 'auto')
            && $this->should_prefer_requestor_hierarchy_context($role_code, $requestor_staff_id)
        ) {
            $requestor_context = $this->get_requestor_hierarchy_context($requestor_staff_id);
            if (!empty($requestor_context['program_id']) && $requestor_context['hierarchy_role_code'] === 'vp_program') {
                $context['program_id'] = (int) $requestor_context['program_id'];
                $context['office_id'] = (int) $requestor_context['office_id'];
                $context['context_source'] = 'requestor_hierarchy_context';
                $context['context_note'] = 'Resolved from the requestor hierarchy context because the requestor is a VP/program lead.';
                return $context;
            }
        }

        if ($resolution_mode === 'department_first') {
            $context['context_note'] = 'Resolved from the PR department hierarchy context by explicit department-first mode.';
        }

        return $context;
    }

    public function is_staff_program_vp($staff_id, $program_id)
    {
        $staff_id = (int) $staff_id;
        $program_id = (int) $program_id;
        if ($staff_id <= 0 || $program_id <= 0 || !$this->db->table_exists(db_prefix() . 'pr_staff_office_assignments')) {
            return false;
        }

        return $this->db->from(db_prefix() . 'pr_staff_office_assignments a')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'inner')
            ->where('a.staff_id', $staff_id)
            ->where('a.hierarchy_role_code', 'vp_program')
            ->where('a.is_active', 1)
            ->where('po.program_id', $program_id)
            ->count_all_results() > 0;
    }

    public function find_hierarchy_override($role_code, array $context = [])
    {
        $table = db_prefix() . 'pr_hierarchy_overrides';
        if (!$this->db->table_exists($table)) {
            return null;
        }

        $this->db->from($table)
            ->where('role_code', (string) $role_code)
            ->where('is_active', 1)
            ->group_start()->where('program_id', null)->or_where('program_id', (int) ($context['program_id'] ?? 0))->group_end()
            ->group_start()->where('office_id', null)->or_where('office_id', (int) ($context['office_id'] ?? 0))->group_end()
            ->group_start()->where('department_id', null)->or_where('department_id', (int) ($context['department_id'] ?? 0))->group_end();

        $document_type = trim((string) ($context['document_type'] ?? ''));
        if ($document_type !== '') {
            $this->db->group_start()->where('document_type', '')->or_where('document_type', $document_type)->group_end();
        }

        $step_code = trim((string) ($context['step_code'] ?? ''));
        if ($step_code !== '') {
            $this->db->group_start()->where('step_code', '')->or_where('step_code', $step_code)->group_end();
        }

        if (isset($context['abc_amount']) && $context['abc_amount'] !== null) {
            $abc = (float) $context['abc_amount'];
            $this->db->group_start()->where('min_abc', null)->or_where('min_abc <=', $abc)->group_end();
            $this->db->group_start()->where('max_abc', null)->or_where('max_abc >=', $abc)->group_end();
        }

        return $this->db->order_by('sort_order', 'ASC')
            ->order_by('id', 'ASC')
            ->get()
            ->row_object();
    }

    public function find_hierarchy_staff_by_role_code($role_code, array $filters = [])
    {
        return $this->find_hierarchy_staff_by_role_codes([(string) $role_code], $filters);
    }

    public function find_hierarchy_staff_ids_by_role_codes(array $role_codes, array $filters = [])
    {
        $table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($table) || empty($role_codes)) {
            return [];
        }

        $today = date('Y-m-d');
        $this->db->select('a.staff_id', false)
            ->from($table . ' a')
            ->join(db_prefix() . 'staff s', 's.staffid = a.staff_id', 'inner')
            ->join(db_prefix() . 'pr_offices o', 'o.id = a.office_id', 'left')
            ->join(db_prefix() . 'pr_program_offices po', 'po.office_id = a.office_id', 'left')
            ->where_in('a.hierarchy_role_code', array_values($role_codes))
            ->where('a.is_active', 1)
            ->where('s.active', 1)
            ->where('o.is_active', 1)
            ->group_start()->where('a.effective_from', null)->or_where('a.effective_from <=', $today)->group_end()
            ->group_start()->where('a.effective_to', null)->or_where('a.effective_to >=', $today)->group_end();

        if (!empty($filters['program_id'])) {
            $this->db->where('po.program_id', (int) $filters['program_id']);
        }
        if (!empty($filters['office_id'])) {
            $this->db->where('a.office_id', (int) $filters['office_id']);
        }
        if (!empty($filters['office_key'])) {
            $this->db->where('o.office_key', (string) $filters['office_key']);
        }
        if (!empty($filters['capability'])) {
            $capability_column_map = [
                'process_ppmp' => 'a.can_process_ppmp',
                'process_pr' => 'a.can_process_pr',
                'approve_ppmp' => 'a.can_approve_ppmp',
                'approve_pr' => 'a.can_approve_pr',
                'sign' => 'a.can_sign_documents',
                'requestor' => 'a.can_be_requestor',
                'create_purchase_order' => 'a.can_create_purchase_order',
                'approve_purchase_order' => 'a.can_approve_purchase_order',
                'view_purchase_order' => 'a.can_view_purchase_order',
                'access_rfq_workspace' => 'a.can_access_rfq_workspace',
            ];
            $capability_column = $capability_column_map[(string) $filters['capability']] ?? '';
            if ($capability_column !== '') {
                $this->db->where($capability_column, 1);
            }
        }

        // Keep Procurement Office buyer stages deterministic: buyer first, then focal/staff/head.
        $normalized_role_codes = array_values(array_unique(array_map('strval', $role_codes)));
        $role_priority_cases = [];
        $default_role_priority = count($normalized_role_codes) + 1;
        if (!empty(array_intersect($normalized_role_codes, ['buyer', 'focal_person', 'staff', 'office_head']))) {
            $priority_position = 1;
            foreach (['buyer', 'focal_person', 'staff', 'office_head'] as $priority_role_code) {
                if (in_array($priority_role_code, $normalized_role_codes, true)) {
                    $role_priority_cases[] = "WHEN '" . $this->db->escape_str($priority_role_code) . "' THEN " . $priority_position;
                    $priority_position++;
                }
            }
        }

        if (!empty($role_priority_cases)) {
            $priority_sql = 'MIN(CASE a.hierarchy_role_code '
                . implode(' ', $role_priority_cases)
                . ' ELSE ' . $default_role_priority . ' END) AS role_priority';
            $this->db->select($priority_sql, false);
        }

        $this->db->group_by('a.staff_id');

        if (!empty($role_priority_cases)) {
            $this->db->order_by('role_priority', 'ASC', false);
        }

        $rows = $this->db->order_by('a.staff_id', 'ASC')->get()->result();
        return array_values(array_unique(array_map(function ($row) {
            return (int) $row->staff_id;
        }, $rows)));
    }

    public function find_hierarchy_staff_by_role_codes(array $role_codes, array $filters = [])
    {
        $staff_ids = $this->find_hierarchy_staff_ids_by_role_codes($role_codes, $filters);
        return !empty($staff_ids) ? (int) $staff_ids[0] : 0;
    }

    public function add_resolution_fallback_note($pr_id, $role_code, $message)
    {
        if ((int) $pr_id <= 0 || trim((string) $message) === '') {
            return;
        }

        $setting_key = 'hierarchy_fallback_log_pr_' . (int) $pr_id . '_' . md5((string) $role_code . '|' . $message);
        if ($this->facade->get_setting($setting_key, '') !== '') {
            return;
        }

        $this->facade->save_setting($setting_key, trim((string) $role_code . ': ' . $message), 'hierarchy_fallback', null);
    }

    public function resolve_active_signatory_delegate($role_code)
    {
        $table = db_prefix() . 'pr_signatory_delegations';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $today = date('Y-m-d');
        $row = $this->db->where('role_from', (string) $role_code)
            ->group_start()
                ->where('valid_from IS NULL', null, false)
                ->or_where('valid_from <=', $today)
            ->group_end()
            ->group_start()
                ->where('valid_until IS NULL', null, false)
                ->or_where('valid_until >=', $today)
            ->group_end()
            ->order_by('id', 'DESC')
            ->get($table)
            ->row();

        return $row ? (int) $row->user_id : 0;
    }

    // -------------------------------------------------------------------------
    // Role staff resolution
    // -------------------------------------------------------------------------

    public function resolve_role_staff_context($role_code, $department_id = null, array $options = [])
    {
        $delegated = $this->resolve_active_signatory_delegate($role_code);
        if ($delegated) {
            return [
                'staff_id' => (int) $delegated,
                'source' => 'delegation',
                'note' => 'Resolved from active signatory delegation.',
            ];
        }

        $hierarchy = $this->resolve_hierarchy_staff_context($role_code, $department_id, $options);
        if (!empty($hierarchy['staff_id'])) {
            return $hierarchy;
        }

        $fallback = $this->resolve_procurement_role_staff_context($role_code, $department_id);
        if (!empty($fallback['staff_id']) && !empty($fallback['note'])) {
            $this->add_resolution_fallback_note((int) ($options['pr_id'] ?? 0), $role_code, $fallback['note']);
        }

        return $fallback;
    }

    public function resolve_role_staff_id($role_code, $department_id = null)
    {
        $context = $this->resolve_role_staff_context($role_code, $department_id);
        return (int) ($context['staff_id'] ?? 0);
    }

    public function resolve_hierarchy_staff_context($role_code, $department_id = null, array $options = [])
    {
        $context = $this->build_hierarchy_resolution_context($role_code, $department_id, $options);
        $program_id = (int) ($context['program_id'] ?? 0);
        $office_id = (int) ($context['office_id'] ?? 0);
        $parent_program_id = $this->get_parent_program_id($program_id);
        $requestor_staff_id = (int) ($options['requestor_staff_id'] ?? 0);
        $requestor_context = $requestor_staff_id > 0 ? $this->get_requestor_hierarchy_context($requestor_staff_id) : [];
        $document_type = trim((string) ($options['document_type'] ?? ''));
        $step_code = trim((string) ($options['step_code'] ?? ''));
        $abc_amount = isset($options['abc_amount']) ? (float) $options['abc_amount'] : null;
        $capability = trim((string) ($options['capability'] ?? ''));
        if ($capability === '') {
            if ($document_type !== '') {
                $capability = 'sign';
            } elseif (in_array($role_code, ['ROLE_APPROVING_OFFICIAL', 'ROLE_VP_ADMIN', 'ROLE_PRESIDENT', 'ROLE_ACCOUNTING', 'ROLE_BUDGET', 'ROLE_FMS'], true)) {
                $capability = 'approve_pr';
            } else {
                $capability = 'process_pr';
            }
        }

        $override = $this->find_hierarchy_override($role_code, [
            'program_id' => $program_id,
            'office_id' => $office_id,
            'department_id' => (int) $department_id,
            'document_type' => $document_type,
            'step_code' => $step_code,
            'abc_amount' => $abc_amount,
        ]);

        if ($override) {
            if (!empty($override->target_staff_id)) {
                $override_staff_id = (int) $override->target_staff_id;
                if (
                    $override_staff_id === $requestor_staff_id
                    && !empty($requestor_context['hierarchy_role_code'])
                    && $requestor_context['hierarchy_role_code'] === 'vp_program'
                    && in_array((string) $role_code, ['ROLE_APPROVING_OFFICIAL', 'ROLE_VP_ADMIN', 'ROLE_PRESIDENT'], true)
                ) {
                    $override_staff_id = 0;
                }
                if ($override_staff_id > 0) {
                    return [
                        'staff_id' => $override_staff_id,
                        'source' => 'hierarchy_override',
                        'note' => trim(($context['context_note'] ?? '') . ' Override applied: ' . $override->override_label),
                        'program_id' => $program_id,
                        'office_id' => $office_id,
                        'context_source' => (string) ($context['context_source'] ?? ''),
                    ];
                }
            }

            if (!empty($override->target_hierarchy_role_code)) {
                $override_staff_id = $this->find_hierarchy_staff_by_role_code((string) $override->target_hierarchy_role_code, [
                    'program_id' => $program_id,
                    'office_id' => $office_id,
                    'capability' => $capability,
                ]);
                if (
                    $override_staff_id === $requestor_staff_id
                    && !empty($requestor_context['hierarchy_role_code'])
                    && $requestor_context['hierarchy_role_code'] === 'vp_program'
                    && in_array((string) $role_code, ['ROLE_APPROVING_OFFICIAL', 'ROLE_VP_ADMIN', 'ROLE_PRESIDENT'], true)
                ) {
                    $override_staff_id = 0;
                }
                if ($override_staff_id > 0) {
                    return [
                        'staff_id' => (int) $override_staff_id,
                        'source' => 'hierarchy_override_role',
                        'note' => trim(($context['context_note'] ?? '') . ' Override role applied: ' . $override->override_label),
                        'program_id' => $program_id,
                        'office_id' => $office_id,
                        'context_source' => (string) ($context['context_source'] ?? ''),
                    ];
                }
            }
        }

        if (
            ($context['context_source'] ?? '') === 'requestor_hierarchy_context'
            && !empty($requestor_context['reports_to_staff_id'])
            && in_array((string) $role_code, ['ROLE_APPROVING_OFFICIAL', 'ROLE_VP_ADMIN', 'ROLE_PRESIDENT'], true)
        ) {
            return [
                'staff_id' => (int) $requestor_context['reports_to_staff_id'],
                'source' => 'hierarchy_requestor_reports_to',
                'note' => trim(($context['context_note'] ?? '') . ' Escalated through the requestor reporting line.'),
                'program_id' => $program_id,
                'office_id' => $office_id,
                'context_source' => (string) ($context['context_source'] ?? ''),
            ];
        }

        if ($role_code === 'ROLE_APPROVING_OFFICIAL' && $requestor_staff_id > 0 && $program_id > 0 && $this->is_staff_program_vp($requestor_staff_id, $program_id)) {
            $president_staff_id = $this->find_hierarchy_staff_by_role_codes(['president'], [
                'program_id' => $parent_program_id > 0 ? $parent_program_id : null,
                'capability' => $capability,
            ]);
            if ($president_staff_id > 0) {
                return [
                    'staff_id' => (int) $president_staff_id,
                    'source' => 'hierarchy_parent_program',
                    'note' => trim(($context['context_note'] ?? '') . ' Escalated to the parent-program president because the requestor is a VP/program lead.'),
                    'program_id' => $program_id,
                    'office_id' => $office_id,
                    'context_source' => (string) ($context['context_source'] ?? ''),
                ];
            }
        }

        $role_preferences = [
            'ROLE_APPROVING_OFFICIAL' => [
                ['office_id' => $office_id, 'roles' => ['office_head', 'director']],
                ['program_id' => $program_id, 'roles' => ['director', 'office_head']],
            ],
            'ROLE_VP_ADMIN' => [
                ['program_id' => $program_id, 'roles' => ['vp_program']],
                ['roles' => ['vp_program']],
            ],
            'ROLE_PRESIDENT' => [
                ['program_id' => $parent_program_id, 'roles' => ['president']],
                ['roles' => ['president']],
            ],
            'ROLE_BAC_SECRETARIAT' => [
                ['office_key' => 'bac_secretariat_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
                ['office_key' => 'procurement_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
            'ROLE_PROCUREMENT_BUYER' => [
                ['office_key' => 'procurement_office', 'program_id' => $program_id, 'roles' => ['buyer', 'focal_person', 'staff', 'office_head']],
                ['program_id' => $program_id, 'roles' => ['procurement_buyer', 'buyer']],
            ],
            'ROLE_BAC_SEC_ADMIN' => [
                ['office_key' => 'bac_secretariat_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
            'ROLE_ACCOUNTING' => [
                ['office_key' => 'accounting_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
            'ROLE_FMS' => [
                ['office_key' => 'accounting_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
            'ROLE_BUDGET' => [
                ['office_key' => 'budget_office', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
            'ROLE_INTERNAL_AUDIT' => [
                ['office_key' => 'internal_audit_office', 'program_id' => $program_id, 'roles' => ['office_head', 'director', 'focal_person', 'staff']],
                ['office_id' => $office_id, 'roles' => ['office_head', 'director', 'focal_person', 'staff']],
            ],
            'ROLE_GOODS_SUPPLY' => [
                ['office_key' => 'gpso', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
                ['program_id' => $program_id, 'roles' => ['gpso', 'supply_officer']],
            ],
            'ROLE_TWG_TECHNICAL_INSPECTOR' => [
                ['office_key' => 'property_supply_division', 'program_id' => $program_id, 'roles' => ['technical_inspector']],
            ],
            'ROLE_PROPERTY_INSPECTOR' => [
                ['office_key' => 'property_supply_division', 'program_id' => $program_id, 'roles' => ['property_inspector']],
            ],
            'ROLE_CHIEF_PROPERTY_SUPPLY' => [
                ['office_key' => 'property_supply_division', 'program_id' => $program_id, 'roles' => ['chief_property_supply']],
            ],
            'ROLE_WAREHOUSE_CUSTODIAN' => [
                ['office_key' => 'property_supply_division', 'program_id' => $program_id, 'roles' => ['warehouse_custodian']],
            ],
            'ROLE_RECEIVING_PERSONNEL' => [
                ['office_key' => 'property_supply_division', 'program_id' => $program_id, 'roles' => ['receiving_personnel']],
            ],
            'ROLE_TWG' => [
                ['program_id' => $program_id, 'roles' => ['twg_member', 'twg', 'focal_person']],
            ],
            'ROLE_CASHIER' => [
                ['office_key' => 'cashiering_div', 'program_id' => $program_id, 'roles' => ['office_head', 'focal_person', 'staff']],
                ['office_id' => $office_id, 'roles' => ['office_head', 'focal_person', 'staff']],
            ],
        ];

        foreach ($role_preferences[$role_code] ?? [] as $preference) {
            $preference['capability'] = $preference['capability'] ?? $capability;
            $staff_id = $this->find_hierarchy_staff_by_role_codes($preference['roles'], $preference);
            if ($staff_id > 0) {
                return [
                    'staff_id' => (int) $staff_id,
                    'source' => 'hierarchy',
                    'note' => trim(($context['context_note'] ?? '') . ' Resolved from hierarchy role mapping.'),
                    'program_id' => $program_id,
                    'office_id' => $office_id,
                    'context_source' => (string) ($context['context_source'] ?? ''),
                ];
            }
        }

        return [
            'staff_id' => 0,
            'source' => 'none',
            'note' => (string) ($context['context_note'] ?? ''),
            'program_id' => $program_id,
            'office_id' => $office_id,
            'context_source' => (string) ($context['context_source'] ?? ''),
        ];
    }

    public function resolve_procurement_role_staff_context($role_code, $department_id = null)
    {
        $role_map = [
            'ROLE_END_USER' => 'end_user',
            'ROLE_APPROVING_OFFICIAL' => 'dept_head',
            'ROLE_BAC_SECRETARIAT' => 'bac_secretariat',
            'ROLE_BAC_SEC_ADMIN' => 'bac_secretariat',
            'ROLE_PROCUREMENT_BUYER' => 'procurement_buyer',
            'ROLE_VP_ADMIN' => 'vp_admin',
            'ROLE_PRESIDENT' => 'president',
            'ROLE_ACCOUNTING' => 'fms',
            'ROLE_BUDGET' => 'fund_verification',
            'ROLE_FMS' => 'fms',
            'ROLE_GOODS_SUPPLY' => 'gpso',
            'ROLE_TWG' => 'twg',
        ];

        $proc_role = $role_map[$role_code] ?? null;
        if (!$proc_role) {
            return ['staff_id' => 0, 'source' => 'none', 'note' => 'No role mapping available.'];
        }

        $this->db->select('staff_id')
            ->from(db_prefix() . 'procurement_roles')
            ->where('role_type', $proc_role)
            ->where('is_active', 1);

        if (!empty($department_id) && $proc_role === 'dept_head') {
            $this->db->group_start()
                ->where('department_id', (int) $department_id)
                ->or_where('department_id IS NULL', null, false)
                ->group_end();
        }

        $row = $this->db->order_by('staff_id', 'ASC')->get()->row();
        return [
            'staff_id' => $row ? (int) $row->staff_id : 0,
            'source' => $row ? 'procurement_role_fallback' : 'none',
            'note' => $row ? 'Resolved from legacy procurement role fallback.' : 'No fallback role match found.',
        ];
    }

    // -------------------------------------------------------------------------
    // Workflow route resolution
    // -------------------------------------------------------------------------

    public function normalize_workflow_resolution_mode($mode)
    {
        $mode = trim((string) $mode);
        $allowed = ['auto', 'requestor_first', 'department_first', 'explicit_target', 'manual_override'];
        return in_array($mode, $allowed, true) ? $mode : 'auto';
    }

    public function map_stage_role_to_default_hierarchy_role_code($assigned_role, $stage_code = '')
    {
        $assigned_role = trim((string) $assigned_role);
        $stage_code = trim((string) $stage_code);

        $map = [
            'dept_head' => 'office_head',
            'vp_admin' => 'vp_program',
            'president' => 'president',
        ];

        if (!empty($map[$assigned_role])) {
            return $map[$assigned_role];
        }

        if (in_array($stage_code, ['dept_head_review'], true)) {
            return 'office_head';
        }
        if (in_array($stage_code, ['vp_admin_or_admin'], true)) {
            return 'vp_program';
        }

        return '';
    }

    public function map_stage_role_to_default_office_key($assigned_role, $stage_code = '')
    {
        $assigned_role = trim((string) $assigned_role);
        $stage_code = trim((string) $stage_code);

        $map = [
            'bac_secretariat' => 'bac_secretariat_office',
            'procurement_buyer' => 'procurement_office',
            'buyer' => 'procurement_office',
            'buyers_clerk' => 'procurement_office',
            'accounting_office' => 'accounting_office',
            'fms' => 'accounting_office',
            'budget_office' => 'budget_office',
            'internal_audit' => 'internal_audit_office',
            'gpso' => 'gpso',
            'cashier' => 'cashiering_div',
        ];

        if (!empty($map[$assigned_role])) {
            return $map[$assigned_role];
        }

        if (in_array($stage_code, ['rfq_creation', 'rfq_serving', 'canvass', 'supplier_consultation', 'quotation_opening', 'abstract_preparation'], true)) {
            return 'procurement_office';
        }
        if (in_array($stage_code, ['bac_review', 'philgeps_posting', 'award_selection', 'chief_procurement_sign', 'purchase_order', 'po_approver'], true)) {
            return 'bac_secretariat_office';
        }
        if ($stage_code === 'internal_audit') {
            return 'internal_audit_office';
        }
        if ($stage_code === 'cashiers_office') {
            return 'cashiering_div';
        }

        return '';
    }

    public function extract_stage_target_config(array $stage_data)
    {
        return [
            'target_program_id' => !empty($stage_data['target_program_id']) ? (int) $stage_data['target_program_id'] : null,
            'target_office_id' => !empty($stage_data['target_office_id']) ? (int) $stage_data['target_office_id'] : null,
            'target_hierarchy_role_code' => trim((string) ($stage_data['target_hierarchy_role_code'] ?? '')),
            'target_capability' => trim((string) ($stage_data['target_capability'] ?? '')),
            'resolution_mode' => $this->normalize_workflow_resolution_mode((string) ($stage_data['resolution_mode'] ?? 'auto')),
        ];
    }

    public function get_workflow_route_resolution(array $route_like, $pr = null)
    {
        $manual_override_ids = array_values(array_unique(array_filter(array_map('intval', (array) ($route_like['manual_override_staff_ids'] ?? [])))));
        if (!empty($manual_override_ids)) {
            return [
                'assigned_staff_ids' => $manual_override_ids,
                'resolution_source' => 'manual_override',
                'resolution_note' => 'Resolved from manual staff override on the routing preset.',
            ];
        }

        $target_staff_id = (int) ($route_like['target_staff_id'] ?? 0);
        if ($target_staff_id > 0) {
            return [
                'assigned_staff_ids' => [$target_staff_id],
                'resolution_source' => 'manual_override',
                'resolution_note' => 'Resolved from the explicit target staff override on the route.',
            ];
        }

        $target_program_id = !empty($route_like['target_program_id']) ? (int) $route_like['target_program_id'] : null;
        $target_office_id = !empty($route_like['target_office_id']) ? (int) $route_like['target_office_id'] : null;
        $target_hierarchy_role_code = trim((string) ($route_like['target_hierarchy_role_code'] ?? ''));
        $target_capability = trim((string) ($route_like['target_capability'] ?? ''));
        $resolution_mode = $this->normalize_workflow_resolution_mode((string) ($route_like['resolution_mode'] ?? 'auto'));

        if ($target_hierarchy_role_code !== '') {
            $filters = [
                'program_id' => $target_program_id,
                'office_id' => $target_office_id,
                'capability' => $target_capability !== '' ? $target_capability : $this->map_stage_role_to_hierarchy_capability((string) ($route_like['assigned_role'] ?? '')),
            ];
            $shared_target_roles = ['staff', 'focal_person', 'buyer', 'buyers_clerk'];
            $staff_ids = in_array($target_hierarchy_role_code, $shared_target_roles, true)
                ? $this->find_hierarchy_staff_ids_by_role_codes([$target_hierarchy_role_code], $filters)
                : [];
            if (empty($staff_ids)) {
                $single_staff_id = $this->find_hierarchy_staff_by_role_code($target_hierarchy_role_code, $filters);
                if ($single_staff_id > 0) {
                    $staff_ids = [$single_staff_id];
                }
            }
            if (!empty($staff_ids)) {
                return [
                    'assigned_staff_ids' => $staff_ids,
                    'resolution_source' => 'route_hierarchy_target',
                    'resolution_note' => 'Resolved from the route organizational target.',
                ];
            }
        }

        $department_id = $pr ? (int) ($pr->department_id ?? 0) : 0;
        $assigned_role = (string) ($route_like['assigned_role'] ?? '');
        $role_code = $this->map_role_code_from_stage_role($assigned_role);
        $capability = $target_capability !== '' ? $target_capability : $this->map_stage_role_to_hierarchy_capability($assigned_role);

        if ($assigned_role === 'end_user' && $pr && !empty($pr->staff_id)) {
            return [
                'assigned_staff_ids' => [(int) $pr->staff_id],
                'resolution_source' => 'requestor',
                'resolution_note' => 'Resolved to the requestor/end user.',
            ];
        }

        if ($role_code === null || $role_code === '') {
            return [
                'assigned_staff_ids' => [],
                'resolution_source' => 'none',
                'resolution_note' => 'No role mapping available for this route.',
            ];
        }

        if ($target_office_id > 0 && in_array($assigned_role, ['bac_secretariat', 'procurement_buyer', 'buyer', 'buyers_clerk'], true)) {
            // Procurement Office buyer routes should resolve to the active buyer first before other office handlers.
            $office_target_role_codes = in_array($assigned_role, ['procurement_buyer', 'buyer'], true)
                ? ['buyer', 'focal_person', 'staff', 'office_head']
                : (($assigned_role === 'buyers_clerk')
                    ? ['buyers_clerk', 'buyer', 'focal_person', 'staff', 'office_head']
                    : ['office_head', 'focal_person', 'staff']);
            $office_target_ids = $this->find_hierarchy_staff_ids_by_role_codes($office_target_role_codes, [
                'program_id' => $target_program_id ?: null,
                'office_id' => $target_office_id,
                'capability' => $capability,
            ]);
            if (!empty($office_target_ids)) {
                return [
                    'assigned_staff_ids' => $office_target_ids,
                    'resolution_source' => 'route_office_target',
                    'resolution_note' => 'Resolved from the route target office and participation capability.',
                ];
            }
        }

        $multi_role_preferences = [
            'ROLE_BAC_SECRETARIAT' => [
                ['office_key' => 'bac_secretariat_office'],
                ['office_key' => 'procurement_office'],
            ],
            'ROLE_BAC_SEC_ADMIN' => [
                ['office_key' => 'bac_secretariat_office'],
            ],
        ];
        if (isset($multi_role_preferences[$role_code])) {
            $requestor_context = $pr ? $this->get_requestor_hierarchy_context((int) ($pr->staff_id ?? 0)) : [];
            $multi_program_id = $target_program_id ?: (int) ($requestor_context['program_id'] ?? 0);
            foreach ($multi_role_preferences[$role_code] as $preference) {
                $multi_filter_sets = [
                    [
                        'program_id' => $multi_program_id ?: null,
                        'office_id' => $target_office_id ?: null,
                        'office_key' => $preference['office_key'] ?? null,
                        'capability' => $capability,
                    ],
                    [
                        'office_id' => $target_office_id ?: null,
                        'office_key' => $preference['office_key'] ?? null,
                        'capability' => $capability,
                    ],
                ];

                foreach ($multi_filter_sets as $multi_filters) {
                    $multi_staff_ids = $this->find_hierarchy_staff_ids_by_role_codes(['office_head', 'focal_person', 'staff'], $multi_filters);
                    if (!empty($multi_staff_ids)) {
                        return [
                            'assigned_staff_ids' => $multi_staff_ids,
                            'resolution_source' => 'hierarchy_multi',
                            'resolution_note' => 'Resolved to all eligible hierarchy staff for this shared workflow office.',
                        ];
                    }
                }
            }
        }

        $resolved = $this->resolve_role_staff_context($role_code, $department_id, [
            'pr_id' => (int) ($pr->id ?? 0),
            'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
            'abc_amount' => isset($pr->abc_amount) ? (float) $pr->abc_amount : null,
            'document_type' => trim((string) ($route_like['document_type'] ?? '')),
            'step_code' => trim((string) ($route_like['stage_code'] ?? '')),
            'capability' => $capability,
            'program_id' => $target_program_id,
            'office_id' => $target_office_id,
            'resolution_mode' => $resolution_mode,
        ]);

        $staff_id = (int) ($resolved['staff_id'] ?? 0);
        if ($staff_id > 0) {
            if (($resolved['source'] ?? '') !== 'hierarchy' && !$this->staff_passes_capability_check($staff_id, $capability)) {
                return [
                    'assigned_staff_ids' => [],
                    'resolution_source' => 'blocked_by_capability',
                    'resolution_note' => 'The resolved staff failed the participation capability check.',
                ];
            }

            return [
                'assigned_staff_ids' => [$staff_id],
                'resolution_source' => (string) ($resolved['source'] ?? 'default'),
                'resolution_note' => (string) ($resolved['note'] ?? 'Resolved from stage role mapping.'),
            ];
        }

        return [
            'assigned_staff_ids' => [],
            'resolution_source' => (string) ($resolved['source'] ?? 'none'),
            'resolution_note' => (string) ($resolved['note'] ?? 'No assignee resolved.'),
        ];
    }

    public function refresh_pending_route_assignments($pr_id, $pr = null)
    {
        $pr_id = (int) $pr_id;
        $pr = $pr ?: $this->facade->get_request($pr_id);
        if (!$pr) {
            return;
        }

        foreach ($this->facade->get_workflow_routes($pr_id) as $route) {
            if (in_array((string) ($route->status ?? 'pending'), ['completed', 'skipped'], true)) {
                continue;
            }

            $resolution = $this->get_workflow_route_resolution([
                'assigned_role' => $route->assigned_role,
                'stage_code' => $route->stage_code,
                'target_program_id' => $route->target_program_id ?? null,
                'target_office_id' => $route->target_office_id ?? null,
                'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
                'target_capability' => $route->target_capability ?? '',
                'resolution_mode' => $route->resolution_mode ?? 'auto',
                'target_staff_id' => $route->target_staff_id ?? null,
                'manual_override_staff_ids' => ($route->resolution_mode ?? 'auto') === 'manual_override'
                    ? array_map('intval', (array) ($route->assigned_staff_ids ?? []))
                    : (!empty($route->target_staff_id) ? [(int) $route->target_staff_id] : []),
            ], $pr);

            $new_staff_ids = array_map('intval', (array) ($resolution['assigned_staff_ids'] ?? []));
            $current_staff_ids = array_map('intval', (array) ($route->assigned_staff_ids ?? []));
            sort($new_staff_ids);
            sort($current_staff_ids);

            if (
                $new_staff_ids !== $current_staff_ids
                || (string) ($route->resolution_source ?? '') !== (string) ($resolution['resolution_source'] ?? '')
                || (string) ($route->resolution_note ?? '') !== (string) ($resolution['resolution_note'] ?? '')
            ) {
                $this->facade->update_workflow_route((int) $route->id, [
                    'assigned_staff_ids' => $new_staff_ids,
                    'assigned_vendor_id' => $route->assigned_vendor_id ?? null,
                    'status' => $route->status ?? 'pending',
                    'remarks' => $route->remarks ?? '',
                    'target_program_id' => $route->target_program_id ?? null,
                    'target_office_id' => $route->target_office_id ?? null,
                    'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
                    'target_capability' => $route->target_capability ?? '',
                    'resolution_mode' => $route->resolution_mode ?? 'auto',
                    'target_staff_id' => $route->target_staff_id ?? null,
                    'resolution_source' => (string) ($resolution['resolution_source'] ?? ''),
                    'resolution_note' => (string) ($resolution['resolution_note'] ?? ''),
                ]);
            }
        }
    }

    public function refresh_all_incomplete_pr_route_assignments()
    {
        $request_table = db_prefix() . 'pr_requests';
        if (!$this->db->table_exists($request_table)) {
            return;
        }

        $requests = $this->db->select('id')
            ->from($request_table)
            ->where('current_stage !=', PR_STAGE_COMPLETED)
            ->where('overall_status !=', PR_STATUS_REJECTED)
            ->get()
            ->result();

        foreach ($requests as $request) {
            $pr_id = (int) ($request->id ?? 0);
            if ($pr_id <= 0) {
                continue;
            }

            $pr = $this->facade->get_request($pr_id);
            if (!$pr) {
                continue;
            }

            $this->refresh_pending_route_assignments($pr_id, $pr);
            $this->normalize_workflow_route_statuses($pr_id);
            $this->facade->workflow_bridge_sync_workflow_steps_from_routes($pr_id);
            $this->facade->workflow_bridge_sync_attention_notifications($pr_id);
        }
    }

    // -------------------------------------------------------------------------
    // Workflow route status helpers
    // -------------------------------------------------------------------------

    public function normalize_workflow_route_statuses($pr_id)
    {
        $routes = $this->facade->get_workflow_routes($pr_id);
        foreach ($routes as $route) {
            $status = (string) ($route->status ?? 'pending');

            if (!empty($route->is_terminal)) {
                continue;
            }

            if (!empty($route->is_current_route) && $status === 'pending') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'in_progress']);
                continue;
            }

            if (empty($route->is_unlocked) && $status === 'in_progress') {
                $this->db->where('id', (int) $route->id)
                    ->update(db_prefix() . 'pr_workflow_routes', ['status' => 'pending']);
            }
        }
    }

    public function save_workflow_route_staff($route_id, array $staff_ids)
    {
        $table = db_prefix() . 'pr_workflow_route_staff';
        if (!$this->db->table_exists($table)) {
            return false;
        }

        $this->db->where('route_id', (int) $route_id)->delete($table);
        foreach ($staff_ids as $staff_id) {
            $this->db->insert($table, [
                'route_id' => (int) $route_id,
                'staff_id' => (int) $staff_id,
            ]);
        }

        return true;
    }

    public function get_default_staff_ids_for_route($route, $pr = null)
    {
        $resolution = $this->get_workflow_route_resolution([
            'assigned_role' => $route->assigned_role ?? null,
            'stage_code' => $route->stage_code ?? '',
            'target_program_id' => $route->target_program_id ?? null,
            'target_office_id' => $route->target_office_id ?? null,
            'target_hierarchy_role_code' => $route->target_hierarchy_role_code ?? '',
            'target_capability' => $route->target_capability ?? '',
            'resolution_mode' => $route->resolution_mode ?? 'auto',
            'target_staff_id' => $route->target_staff_id ?? null,
            'manual_override_staff_ids' => [],
        ], $pr);

        return array_map('intval', (array) ($resolution['assigned_staff_ids'] ?? []));
    }

    public function get_default_staff_ids_for_assigned_role($assigned_role, $department_id = null, $pr = null)
    {
        $role_code = $this->map_role_code_from_stage_role($assigned_role);
        if (empty($role_code)) {
            return [];
        }

        $capability = $this->map_stage_role_to_hierarchy_capability($assigned_role);

        $resolved = $this->resolve_role_staff_context($role_code, $department_id, [
            'pr_id' => (int) ($pr->id ?? 0),
            'requestor_staff_id' => (int) ($pr->staff_id ?? 0),
            'abc_amount' => isset($pr->abc_amount) ? (float) $pr->abc_amount : null,
            'document_type' => '',
            'step_code' => '',
            'capability' => $capability,
        ]);

        if (!empty($resolved['staff_id'])) {
            $staff_id = (int) $resolved['staff_id'];
            // For fallback resolutions (tblprocurement_roles), capability filter was not
            // applied in the query. Apply it now as a post-check against participation tags.
            if (($resolved['source'] ?? '') !== 'hierarchy' && !$this->staff_passes_capability_check($staff_id, $capability)) {
                return [];
            }
            return [$staff_id];
        }

        return [];
    }

    public function staff_passes_capability_check($staff_id, $capability)
    {
        $capability_column_map = [
            'process_pr'  => 'can_process_pr',
            'approve_pr'  => 'can_approve_pr',
            'sign'        => 'can_sign_documents',
            'requestor'   => 'can_be_requestor',
            'process_ppmp'=> 'can_process_ppmp',
            'approve_ppmp'=> 'can_approve_ppmp',
            'create_purchase_order' => 'can_create_purchase_order',
            'approve_purchase_order' => 'can_approve_purchase_order',
            'view_purchase_order' => 'can_view_purchase_order',
            'access_rfq_workspace' => 'can_access_rfq_workspace',
        ];

        $column = $capability_column_map[$capability] ?? null;
        if (!$column) {
            return true; // unknown capability — do not block
        }

        $table = db_prefix() . 'pr_staff_office_assignments';
        if (!$this->db->table_exists($table)) {
            return true; // table not yet created — do not block
        }

        // If the staff member has ANY active assignment with the capability explicitly set to 0,
        // they are blocked. If they have no assignment record at all, assume allowed (default = 1).
        $blocked = $this->db->select('id')
            ->from($table)
            ->where('staff_id', (int) $staff_id)
            ->where('is_active', 1)
            ->where($column, 0)
            ->count_all_results() > 0;

        return !$blocked;
    }

    public function staff_has_explicit_rfq_workspace_access($staff_id)
    {
        $staff_id = (int) $staff_id;
        $table = db_prefix() . 'pr_staff_office_assignments';
        if ($staff_id <= 0 || !$this->db->table_exists($table) || !$this->db->field_exists('can_access_rfq_workspace', $table)) {
            return false;
        }

        $today = date('Y-m-d');

        return $this->db->from($table)
            ->where('staff_id', $staff_id)
            ->where('is_active', 1)
            ->where('can_access_rfq_workspace', 1)
            ->group_start()->where('effective_from', null)->or_where('effective_from <=', $today)->group_end()
            ->group_start()->where('effective_to', null)->or_where('effective_to >=', $today)->group_end()
            ->count_all_results() > 0;
    }

    public function map_stage_role_to_procurement_role($assigned_role)
    {
        $map = [
            'bac_secretariat' => 'bac_secretariat',
            'dept_head' => 'dept_head',
            'vp_admin' => 'vp_admin',
            'fms' => 'fms',
            'accounting_office' => 'fms',
            'budget_office' => 'fund_verification',
            'end_user' => 'end_user',
            'president' => 'president',
            'cashier' => 'cashier',
        ];

        return $map[$assigned_role] ?? null;
    }

    public function map_stage_role_to_hierarchy_capability($assigned_role)
    {
        $map = [
            'bac_secretariat' => 'process_pr',
            'procurement_buyer' => 'process_pr',
            'buyer' => 'process_pr',
            'buyers_clerk' => 'process_pr',
            'dept_head' => 'approve_pr',
            'vp_admin' => 'approve_pr',
            'president' => 'approve_pr',
            'accounting_office' => 'process_pr',
            'budget_office' => 'process_pr',
            'fms' => 'process_pr',
            'internal_audit' => 'process_pr',
            'gpso' => 'process_pr',
            'twg' => 'process_pr',
            'cashier' => 'process_pr',
            'end_user' => 'requestor',
        ];

        return $map[$assigned_role] ?? 'process_pr';
    }

    // -------------------------------------------------------------------------
    // Lookup / backfill helpers
    // -------------------------------------------------------------------------

    public function find_staff_id_by_name($first, $last)
    {
        $row = $this->db->select('staffid')
            ->from(db_prefix() . 'staff')
            ->like('firstname', trim((string) $first))
            ->like('lastname', trim((string) $last))
            ->order_by('staffid', 'ASC')
            ->get()
            ->row();

        return $row ? (int) $row->staffid : 0;
    }

    public function find_procurement_department_id_by_name($keyword)
    {
        $table = db_prefix() . 'procurement_departments';
        if (!$this->db->table_exists($table)) {
            return 0;
        }

        $row = $this->db->select('id')
            ->from($table)
            ->like('name', trim((string) $keyword))
            ->order_by('id', 'ASC')
            ->get()
            ->row();

        return $row ? (int) $row->id : 0;
    }

    public function find_hierarchy_office_id_by_key($office_key)
    {
        $row = $this->db->select('id')
            ->from(db_prefix() . 'pr_offices')
            ->where('office_key', trim((string) $office_key))
            ->get()
            ->row();

        return $row ? (int) $row->id : 0;
    }

    public function map_procurement_role_to_hierarchy_role($role_type)
    {
        $map = [
            'end_user' => 'staff',
            'dept_head' => 'office_head',
            'procurement_buyer' => 'buyer',
            'bac_secretariat' => 'staff',
            'fund_verification' => 'staff',
            'fms' => 'staff',
            'vp_admin' => 'vp_program',
            'vp_academic' => 'vp_program',
            'vp_business' => 'vp_program',
            'vp_research' => 'vp_program',
            'president' => 'president',
        ];

        return $map[(string) $role_type] ?? '';
    }

    public function resolve_backfill_office_id($proc_role_row)
    {
        $role_type = (string) ($proc_role_row->role_type ?? '');
        $department_id = (int) ($proc_role_row->department_id ?? 0);

        if ($department_id > 0) {
            $office = $this->db->select('id')
                ->from(db_prefix() . 'pr_offices')
                ->where('department_id', $department_id)
                ->get()
                ->row();
            if ($office) {
                return (int) $office->id;
            }
        }

        $role_office_map = [
            'bac_secretariat' => 'bac_secretariat_office',
            'fund_verification' => 'budget_office',
            'fms' => 'accounting_office',
            'vp_admin' => 'administrative_services_office',
            'president' => 'office_of_the_university_president',
        ];

        if (!empty($role_office_map[$role_type])) {
            return $this->find_hierarchy_office_id_by_key($role_office_map[$role_type]);
        }

        return 0;
    }

    // -------------------------------------------------------------------------
    // Runtime cache management
    // -------------------------------------------------------------------------

    public function clear_runtime_cache()
    {
        $this->runtime_requestor_hierarchy_context_cache = [];
    }
}
