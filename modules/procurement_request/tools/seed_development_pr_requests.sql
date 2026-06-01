SET @DEV_PR_SEED_YEAR := YEAR(CURDATE());

DROP TEMPORARY TABLE IF EXISTS tmp_dev_programs;
CREATE TEMPORARY TABLE tmp_dev_programs (
    seq INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    program_id INT NOT NULL,
    program_code VARCHAR(100) NULL,
    program_name VARCHAR(255) NULL
);

INSERT INTO tmp_dev_programs (program_id, program_code, program_name)
SELECT p.id, p.program_code, p.program_name
FROM tblpr_programs p
WHERE p.is_active = 1
ORDER BY p.sort_order ASC, p.program_name ASC
LIMIT 5;

DROP TEMPORARY TABLE IF EXISTS tmp_dev_requestors;
CREATE TEMPORARY TABLE tmp_dev_requestors (
    seq INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    staff_name VARCHAR(255) NULL,
    role_code VARCHAR(80) NOT NULL,
    program_id INT NULL,
    department_id INT NULL
);

INSERT INTO tmp_dev_requestors (staff_id, staff_name, role_code, program_id, department_id)
SELECT
    a.staff_id,
    TRIM(CONCAT(COALESCE(s.firstname, ''), ' ', COALESCE(s.lastname, ''))) AS staff_name,
    a.hierarchy_role_code,
    po.program_id,
    o.department_id
FROM tblpr_staff_office_assignments a
INNER JOIN tblstaff s ON s.staffid = a.staff_id
INNER JOIN tblpr_offices o ON o.id = a.office_id
LEFT JOIN tblpr_program_offices po ON po.office_id = a.office_id
WHERE a.is_active = 1
  AND a.can_be_requestor = 1
  AND a.hierarchy_role_code IN ('vp_program', 'director', 'office_head', 'focal_person', 'staff')
  AND (a.effective_from IS NULL OR a.effective_from <= CURDATE())
  AND (a.effective_to IS NULL OR a.effective_to >= CURDATE())
GROUP BY a.staff_id, a.hierarchy_role_code, po.program_id, o.department_id;

DROP TEMPORARY TABLE IF EXISTS tmp_dev_role_plan;
CREATE TEMPORARY TABLE tmp_dev_role_plan (
    seq INT NOT NULL PRIMARY KEY,
    role_code VARCHAR(80) NOT NULL
);

INSERT INTO tmp_dev_role_plan (seq, role_code) VALUES
    (1, 'vp_program'), (2, 'vp_program'), (3, 'vp_program'), (4, 'vp_program'), (5, 'vp_program'),
    (6, 'vp_program'), (7, 'vp_program'), (8, 'vp_program'), (9, 'vp_program'), (10, 'vp_program'),
    (11, 'director'), (12, 'director'), (13, 'director'), (14, 'director'), (15, 'director'),
    (16, 'office_head'), (17, 'office_head'), (18, 'office_head'), (19, 'office_head'), (20, 'office_head'),
    (21, 'focal_person'), (22, 'focal_person'), (23, 'focal_person'), (24, 'focal_person'), (25, 'focal_person'),
    (26, 'staff'), (27, 'staff'), (28, 'staff'), (29, 'staff'), (30, 'staff');

DROP TEMPORARY TABLE IF EXISTS tmp_dev_amount_plan;
CREATE TEMPORARY TABLE tmp_dev_amount_plan (
    seq INT NOT NULL PRIMARY KEY,
    amount_tier VARCHAR(20) NOT NULL,
    min_amount DECIMAL(15,2) NOT NULL,
    max_amount DECIMAL(15,2) NOT NULL
);

INSERT INTO tmp_dev_amount_plan (seq, amount_tier, min_amount, max_amount) VALUES
    (1, 'micro', 200.00, 999.00), (2, 'micro', 200.00, 999.00), (3, 'micro', 200.00, 999.00), (4, 'micro', 200.00, 999.00), (5, 'micro', 200.00, 999.00),
    (6, 'mid', 10000.00, 50000.00), (7, 'mid', 10000.00, 50000.00), (8, 'mid', 10000.00, 50000.00), (9, 'mid', 10000.00, 50000.00), (10, 'mid', 10000.00, 50000.00),
    (11, 'mid', 10000.00, 50000.00), (12, 'mid', 10000.00, 50000.00), (13, 'mid', 10000.00, 50000.00), (14, 'mid', 10000.00, 50000.00), (15, 'mid', 10000.00, 50000.00),
    (16, 'large', 200000.00, 420000.00), (17, 'large', 200000.00, 420000.00), (18, 'large', 200000.00, 420000.00), (19, 'large', 200000.00, 420000.00), (20, 'large', 200000.00, 420000.00),
    (21, 'large', 200000.00, 420000.00), (22, 'large', 200000.00, 420000.00), (23, 'large', 200000.00, 420000.00), (24, 'large', 200000.00, 420000.00), (25, 'large', 200000.00, 420000.00),
    (26, 'large', 200000.00, 420000.00), (27, 'large', 200000.00, 420000.00), (28, 'large', 200000.00, 420000.00), (29, 'large', 200000.00, 420000.00), (30, 'large', 200000.00, 420000.00);

DROP TEMPORARY TABLE IF EXISTS tmp_dev_scenario_plan;
CREATE TEMPORARY TABLE tmp_dev_scenario_plan (
    seq INT NOT NULL PRIMARY KEY,
    scenario_code VARCHAR(40) NOT NULL,
    current_seq INT NOT NULL,
    overall_status VARCHAR(20) NOT NULL,
    is_submitted TINYINT(1) NOT NULL,
    needs_pr_number TINYINT(1) NOT NULL
);

INSERT INTO tmp_dev_scenario_plan (seq, scenario_code, current_seq, overall_status, is_submitted, needs_pr_number) VALUES
    (1, 'draft', 1, 'pending', 0, 0), (2, 'draft', 1, 'pending', 0, 0), (3, 'draft', 1, 'pending', 0, 0),
    (4, 'draft', 1, 'pending', 0, 0), (5, 'draft', 1, 'pending', 0, 0), (6, 'draft', 1, 'pending', 0, 0),
    (7, 'dept_review', 2, 'pending', 1, 0), (8, 'dept_review', 2, 'pending', 1, 0), (9, 'dept_review', 2, 'pending', 1, 0),
    (10, 'dept_review', 2, 'pending', 1, 0), (11, 'dept_review', 2, 'pending', 1, 0), (12, 'dept_review', 2, 'pending', 1, 0),
    (13, 'bac_review', 3, 'pending', 1, 0), (14, 'bac_review', 3, 'pending', 1, 0), (15, 'bac_review', 3, 'pending', 1, 0),
    (16, 'bac_review', 3, 'pending', 1, 0), (17, 'bac_review', 3, 'pending', 1, 0), (18, 'bac_review', 3, 'pending', 1, 0),
    (19, 'returned', 2, 'returned', 1, 0), (20, 'returned', 2, 'returned', 1, 0), (21, 'returned', 2, 'returned', 1, 0),
    (22, 'returned', 2, 'returned', 1, 0), (23, 'returned', 2, 'returned', 1, 0),
    (24, 'rejected', 2, 'rejected', 1, 0), (25, 'rejected', 2, 'rejected', 1, 0),
    (26, 'completed', 999, 'approved', 1, 1), (27, 'completed', 999, 'approved', 1, 1), (28, 'completed', 999, 'approved', 1, 1),
    (29, 'completed', 999, 'approved', 1, 1), (30, 'completed', 999, 'approved', 1, 1);

DROP TEMPORARY TABLE IF EXISTS tmp_pr_stage_template;
CREATE TEMPORARY TABLE tmp_pr_stage_template (
    seq INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    stage_code VARCHAR(80) NOT NULL,
    stage_name VARCHAR(255) NOT NULL,
    assigned_role VARCHAR(80) NULL,
    stage_kind VARCHAR(50) NOT NULL,
    is_manual_status TINYINT(1) NOT NULL DEFAULT 0
);

INSERT INTO tmp_pr_stage_template (stage_code, stage_name, assigned_role, stage_kind, is_manual_status)
SELECT stage_code, stage_name, assigned_role, stage_kind, is_manual_status
FROM tblpr_method_stages
WHERE method_code = 'svp'
  AND is_active = 1
ORDER BY stage_order ASC, id ASC;

SET @PR_STAGE_COUNT := (SELECT COUNT(*) FROM tmp_pr_stage_template);

DELETE sa
FROM tblprocurement_ppmp_approvals sa
INNER JOIN tblprocurement_ppmp sp ON sp.id = sa.ppmp_id
WHERE sp.project_purpose LIKE 'SQL PR Seed %';

DELETE sc
FROM tblprocurement_ppmp_common_items sc
INNER JOIN tblprocurement_ppmp sp ON sp.id = sc.ppmp_id
WHERE sp.project_purpose LIKE 'SQL PR Seed %';

DELETE ss
FROM tblprocurement_ppmp_items ss
INNER JOIN tblprocurement_ppmp sp ON sp.id = ss.ppmp_id
WHERE sp.project_purpose LIKE 'SQL PR Seed %';

DELETE rsa
FROM tblpr_workflow_route_staff rsa
INNER JOIN tblpr_workflow_routes r ON r.id = rsa.route_id
INNER JOIN tblpr_requests pr ON pr.id = r.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE ssa
FROM tblpr_workflow_step_assignments ssa
INNER JOIN tblpr_workflow_steps ws ON ws.id = ssa.workflow_step_id
INNER JOIN tblpr_requests pr ON pr.id = ws.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE rs
FROM tblpr_workflow_routes rs
INNER JOIN tblpr_requests pr ON pr.id = rs.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE ws
FROM tblpr_workflow_steps ws
INNER JOIN tblpr_requests pr ON pr.id = ws.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE aa
FROM tblpr_activity_log aa
INNER JOIN tblpr_requests pr ON pr.id = aa.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE ap
FROM tblpr_approvals ap
INNER JOIN tblpr_requests pr ON pr.id = ap.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE ri
FROM tblpr_request_items ri
INNER JOIN tblpr_requests pr ON pr.id = ri.pr_id
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE bridge
FROM tblprocurement_purchase_requests bridge
INNER JOIN tblprocurement_ppmp sp ON sp.id = bridge.ppmp_id
WHERE sp.project_purpose LIKE 'SQL PR Seed %';

DELETE pr
FROM tblpr_requests pr
WHERE pr.purpose LIKE 'SQL PR Seed %';

DELETE sp
FROM tblprocurement_ppmp sp
WHERE sp.project_purpose LIKE 'SQL PR Seed %';

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_seed_dev_pr_requests $$
CREATE PROCEDURE sp_seed_dev_pr_requests()
BEGIN
    DECLARE v_i INT DEFAULT 1;
    DECLARE v_program_count INT DEFAULT 0;
    DECLARE v_program_seq INT DEFAULT 0;

    DECLARE v_role_code VARCHAR(80);
    DECLARE v_amount_tier VARCHAR(20);
    DECLARE v_min_amount DECIMAL(15,2);
    DECLARE v_max_amount DECIMAL(15,2);
    DECLARE v_target_amount DECIMAL(15,2);

    DECLARE v_scenario_code VARCHAR(40);
    DECLARE v_current_seq INT;
    DECLARE v_overall_status VARCHAR(20);
    DECLARE v_is_submitted TINYINT(1);
    DECLARE v_needs_pr_number TINYINT(1);

    DECLARE v_program_id INT;
    DECLARE v_program_name VARCHAR(255);
    DECLARE v_requestor_id INT;
    DECLARE v_requestor_name VARCHAR(255);
    DECLARE v_department_id INT;

    DECLARE v_dept_head_id INT;
    DECLARE v_bac_id INT;
    DECLARE v_general_description_id INT;
    DECLARE v_category_id INT;
    DECLARE v_project_type_id INT;
    DECLARE v_mode_id INT;
    DECLARE v_fund_source_id INT;
    DECLARE v_fund_source_label VARCHAR(255);

    DECLARE v_ppmp_type VARCHAR(20);
    DECLARE v_ppmp_id INT;
    DECLARE v_pr_id INT;

    DECLARE v_item_id INT;
    DECLARE v_item_description VARCHAR(500);
    DECLARE v_item_long_description TEXT;
    DECLARE v_item_unit VARCHAR(100);
    DECLARE v_item_rate DECIMAL(15,2);
    DECLARE v_quantity INT;
    DECLARE v_total_amount DECIMAL(15,2);

    DECLARE v_route_id INT;
    DECLARE v_step_id INT;
    DECLARE v_stage_seq INT;
    DECLARE v_stage_code VARCHAR(80);
    DECLARE v_stage_name VARCHAR(255);
    DECLARE v_assigned_role VARCHAR(80);
    DECLARE v_stage_kind VARCHAR(50);
    DECLARE v_route_status VARCHAR(50);
    DECLARE v_step_status VARCHAR(50);
    DECLARE v_assigned_staff_id INT;

    DECLARE v_created_at DATETIME;
    DECLARE v_submitted_at DATETIME;
    DECLARE v_dept_action_at DATETIME;
    DECLARE v_bac_action_at DATETIME;
    DECLARE v_completed_at DATETIME;
    DECLARE v_pr_number VARCHAR(100);

    SELECT COUNT(*) INTO v_program_count FROM tmp_dev_programs;
    IF v_program_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active hierarchy programs found in tblpr_programs.';
    END IF;

    IF (SELECT COUNT(*) FROM tmp_dev_requestors) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No requestor-capable hierarchy assignments found in tblpr_staff_office_assignments.';
    END IF;

    IF @PR_STAGE_COUNT = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active SVP workflow stages found in tblpr_method_stages.';
    END IF;

    SELECT id INTO v_general_description_id FROM tblprocurement_general_descriptions ORDER BY id ASC LIMIT 1;
    SELECT id INTO v_category_id FROM tblprocurement_categories ORDER BY id ASC LIMIT 1;
    SELECT id INTO v_project_type_id FROM tblprocurement_project_types ORDER BY id ASC LIMIT 1;
    SELECT id INTO v_mode_id FROM tblprocurement_modes ORDER BY id ASC LIMIT 1;
    SELECT id, COALESCE(NULLIF(name, ''), code, 'General Fund')
    INTO v_fund_source_id, v_fund_source_label
    FROM tblprocurement_fund_sources
    ORDER BY id ASC
    LIMIT 1;

    WHILE v_i <= 30 DO
        SELECT role_code INTO v_role_code FROM tmp_dev_role_plan WHERE seq = v_i;
        SELECT amount_tier, min_amount, max_amount INTO v_amount_tier, v_min_amount, v_max_amount FROM tmp_dev_amount_plan WHERE seq = v_i;
        SELECT scenario_code, current_seq, overall_status, is_submitted, needs_pr_number
        INTO v_scenario_code, v_current_seq, v_overall_status, v_is_submitted, v_needs_pr_number
        FROM tmp_dev_scenario_plan WHERE seq = v_i;

        SET v_target_amount = ROUND(v_min_amount + (RAND() * (v_max_amount - v_min_amount)), 2);
        SET v_program_seq = ((v_i - 1) MOD v_program_count) + 1;

        SELECT program_id, program_name INTO v_program_id, v_program_name
        FROM tmp_dev_programs
        WHERE seq = v_program_seq
        LIMIT 1;

        SET v_requestor_id = NULL;
        SET v_requestor_name = NULL;
        SET v_department_id = NULL;

        SELECT staff_id, department_id, staff_name
        INTO v_requestor_id, v_department_id, v_requestor_name
        FROM tmp_dev_requestors
        WHERE role_code = v_role_code
          AND program_id = v_program_id
        ORDER BY RAND()
        LIMIT 1;

        IF v_requestor_id IS NULL THEN
            SELECT staff_id, department_id, staff_name
            INTO v_requestor_id, v_department_id, v_requestor_name
            FROM tmp_dev_requestors
            WHERE role_code = v_role_code
            ORDER BY RAND()
            LIMIT 1;
        END IF;

        IF v_requestor_id IS NULL THEN
            SELECT staff_id, department_id, staff_name
            INTO v_requestor_id, v_department_id, v_requestor_name
            FROM tmp_dev_requestors
            ORDER BY RAND()
            LIMIT 1;
        END IF;

        IF v_department_id IS NULL OR v_department_id = 0 THEN
            SELECT id INTO v_department_id FROM tblprocurement_departments ORDER BY id ASC LIMIT 1;
        END IF;

        SET v_dept_head_id = NULL;
        SELECT staff_id INTO v_dept_head_id
        FROM tmp_dev_requestors
        WHERE role_code IN ('director', 'office_head')
          AND program_id = v_program_id
        ORDER BY RAND()
        LIMIT 1;

        IF v_dept_head_id IS NULL THEN
            SELECT staff_id INTO v_dept_head_id
            FROM tmp_dev_requestors
            WHERE role_code IN ('director', 'office_head')
            ORDER BY RAND()
            LIMIT 1;
        END IF;

        IF v_dept_head_id IS NULL THEN
            SET v_dept_head_id = v_requestor_id;
        END IF;

        SET v_bac_id = NULL;
        SELECT staff_id INTO v_bac_id
        FROM tblprocurement_roles
        WHERE role_type = 'bac_secretariat'
          AND is_active = 1
        ORDER BY staff_id ASC
        LIMIT 1;

        IF v_bac_id IS NULL THEN
            SELECT a.staff_id INTO v_bac_id
            FROM tblpr_staff_office_assignments a
            WHERE a.is_active = 1
              AND a.hierarchy_role_code = 'bac_secretariat'
            ORDER BY a.staff_id ASC
            LIMIT 1;
        END IF;

        IF v_bac_id IS NULL THEN
            SET v_bac_id = v_dept_head_id;
        END IF;

        SET v_created_at = DATE_SUB(NOW(), INTERVAL (45 - v_i) DAY);
        SET v_submitted_at = IF(v_is_submitted = 1, DATE_ADD(v_created_at, INTERVAL 4 HOUR), NULL);
        SET v_dept_action_at = IF(v_current_seq >= 2 OR v_overall_status IN ('returned', 'rejected', 'approved'), DATE_ADD(v_created_at, INTERVAL 1 DAY), NULL);
        SET v_bac_action_at = IF(v_current_seq >= 3 OR v_overall_status = 'approved', DATE_ADD(v_created_at, INTERVAL 2 DAY), NULL);
        SET v_completed_at = IF(v_overall_status = 'approved', DATE_ADD(v_created_at, INTERVAL 4 DAY), NULL);
        SET v_pr_number = IF(v_needs_pr_number = 1, CONCAT('PR-SQL-', @DEV_PR_SEED_YEAR, '-', LPAD(v_i, 4, '0')), NULL);
        SET v_ppmp_type = IF(MOD(v_i, 2) = 1, 'common', 'supplemental');

        INSERT INTO tblprocurement_ppmp (
            control_number, ppmp_type, staff_id, department_id, project_purpose, general_description_id, category_id,
            project_type_id, mode_of_procurement_id, final_mode_of_procurement_id, pre_procurement_conference,
            start_procurement, end_procurement, expected_delivery, fund_source_id, estimated_budget, total_amount,
            current_stage, overall_status, is_submitted, submitted_at, enduser_signed_at, completed_at, created_at
        ) VALUES (
            CONCAT('PPMP-SQLPR-', @DEV_PR_SEED_YEAR, '-', LPAD(v_i, 4, '0')),
            v_ppmp_type,
            v_requestor_id,
            v_department_id,
            CONCAT('SQL PR Seed ', LPAD(v_i, 2, '0'), ' - ', COALESCE(v_program_name, 'Program'), ' / ', COALESCE(v_requestor_name, 'Requestor')),
            v_general_description_id,
            v_category_id,
            v_project_type_id,
            v_mode_id,
            v_mode_id,
            'No',
            DATE_ADD(CURDATE(), INTERVAL 10 DAY),
            DATE_ADD(CURDATE(), INTERVAL 25 DAY),
            DATE_ADD(CURDATE(), INTERVAL 45 DAY),
            v_fund_source_id,
            0.00,
            0.00,
            11,
            'approved',
            1,
            IFNULL(v_submitted_at, v_created_at),
            IFNULL(v_submitted_at, v_created_at),
            IFNULL(v_completed_at, DATE_ADD(v_created_at, INTERVAL 3 DAY)),
            v_created_at
        );

        SET v_ppmp_id = LAST_INSERT_ID();
        SET v_item_id = NULL;
        SET v_total_amount = NULL;

        IF v_ppmp_type = 'common' THEN
            SELECT
                i.id,
                i.description,
                i.long_description,
                COALESCE(NULLIF(i.unit, ''), 'unit'),
                i.rate,
                GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) AS qty,
                ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2)
            INTO
                v_item_id,
                v_item_description,
                v_item_long_description,
                v_item_unit,
                v_item_rate,
                v_quantity,
                v_total_amount
            FROM tblitems i
            WHERE i.rate > 0
              AND (v_amount_tier <> 'micro' OR i.rate <= 999)
            ORDER BY ABS(ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2) - v_target_amount) ASC, RAND()
            LIMIT 1;

            INSERT INTO tblprocurement_ppmp_common_items (
                ppmp_id, item_id, quantity, unit_price, total_price, remarks, sort_order, created_at
            ) VALUES (
                v_ppmp_id, v_item_id, v_quantity, v_item_rate, v_total_amount,
                CONCAT('SQL PR seed ', UPPER(v_amount_tier), ' common item'),
                0, v_created_at
            );
        ELSE
            SET v_item_description = CONCAT('SQL Supplemental Item ', LPAD(v_i, 2, '0'));
            SET v_item_long_description = CONCAT('Supplemental seeded item for ', COALESCE(v_program_name, 'Program'), ' / ', COALESCE(v_requestor_name, 'Requestor'));
            SET v_item_unit = ELT(FLOOR(1 + RAND() * 4), 'unit', 'pcs', 'set', 'lot');
            SET v_item_rate = v_target_amount;
            SET v_quantity = 1;
            SET v_total_amount = v_target_amount;

            INSERT INTO tblprocurement_ppmp_items (
                ppmp_id, product_name, product_variant, product_description, quantity, unit, unit_price, total_price,
                remarks, source_link, catalog_reference, sort_order, created_at
            ) VALUES (
                v_ppmp_id,
                v_item_description,
                CONCAT('SQL-PR-', LPAD(v_i, 4, '0')),
                v_item_long_description,
                1,
                v_item_unit,
                v_item_rate,
                v_total_amount,
                CONCAT('SQL PR seed ', UPPER(v_amount_tier), ' supplemental item'),
                '',
                'sql_pr_seed',
                0,
                v_created_at
            );
        END IF;

        UPDATE tblprocurement_ppmp
        SET estimated_budget = v_total_amount,
            total_amount = v_total_amount
        WHERE id = v_ppmp_id;

        INSERT INTO tblprocurement_ppmp_approvals (ppmp_id, stage_id, staff_id, action, comment, created_at)
        VALUES
            (v_ppmp_id, 2, v_requestor_id, 'approved', 'SQL seed end user submission.', IFNULL(v_submitted_at, v_created_at)),
            (v_ppmp_id, 3, v_dept_head_id, 'approved', 'SQL seed department approval.', IFNULL(v_dept_action_at, DATE_ADD(v_created_at, INTERVAL 1 DAY))),
            (v_ppmp_id, 4, v_bac_id, 'approved', 'SQL seed BAC approval.', IFNULL(v_bac_action_at, DATE_ADD(v_created_at, INTERVAL 2 DAY)));

        INSERT INTO tblpr_requests (
            ppmp_id, pr_number, pr_date, staff_id, department_id, purpose, general_description_id, fund_source_id,
            abc_amount, procurement_type, current_stage, overall_status, is_submitted, submitted_at,
            dept_head_signed_at, bac_reviewed_at, completed_at, created_at, updated_at
        ) VALUES (
            v_ppmp_id,
            v_pr_number,
            IF(v_pr_number IS NULL, NULL, DATE(v_completed_at)),
            v_requestor_id,
            v_department_id,
            CONCAT('SQL PR Seed ', LPAD(v_i, 2, '0'), ' - ', COALESCE(v_program_name, 'Program'), ' / ', COALESCE(v_requestor_name, 'Requestor')),
            v_general_description_id,
            v_fund_source_id,
            v_total_amount,
            'svp',
            LEAST(v_current_seq, @PR_STAGE_COUNT),
            v_overall_status,
            v_is_submitted,
            v_submitted_at,
            v_dept_action_at,
            v_bac_action_at,
            v_completed_at,
            v_created_at,
            NOW()
        );

        SET v_pr_id = LAST_INSERT_ID();

        INSERT INTO tblprocurement_purchase_requests (ppmp_id, pr_number, staff_id, purpose, status, created_at)
        VALUES (
            v_ppmp_id,
            v_pr_number,
            v_requestor_id,
            CONCAT('SQL PR Seed bridge ', LPAD(v_i, 2, '0')),
            IF(v_overall_status = 'approved', 'completed', v_overall_status),
            v_created_at
        );

        IF EXISTS (SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'tblprocurement_purchase_requests' AND COLUMN_NAME = 'pur_request_id') THEN
            UPDATE tblprocurement_purchase_requests
            SET pur_request_id = v_pr_id
            WHERE ppmp_id = v_ppmp_id;
        END IF;

        INSERT INTO tblpr_request_items (
            pr_id, ppmp_item_id, ppmp_item_type, item_name, description, unit, quantity, unit_price, total_price, fund_source, stock_no, sort_order
        ) VALUES (
            v_pr_id,
            IF(v_ppmp_type = 'common', v_item_id, NULL),
            v_ppmp_type,
            v_item_description,
            v_item_long_description,
            v_item_unit,
            v_quantity,
            v_item_rate,
            v_total_amount,
            v_fund_source_label,
            CONCAT('SQL-PR-', LPAD(v_i, 4, '0')),
            0
        );

        INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
        VALUES
            (v_pr_id, NULL, v_requestor_id, v_role_code, 'system', CONCAT('SQL seed PR created for ', COALESCE(v_program_name, 'Program'), '.'), v_created_at);

        IF v_is_submitted = 1 THEN
            INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
            VALUES (v_pr_id, NULL, v_requestor_id, v_role_code, 'system', 'SQL seed PR submitted by requestor.', v_submitted_at);

            INSERT INTO tblpr_approvals (pr_id, stage, staff_id, action, return_to_stage, comment, created_at)
            VALUES (v_pr_id, 1, v_requestor_id, 'approved', NULL, 'SQL seed submission approval.', v_submitted_at);
        END IF;

        IF v_scenario_code IN ('bac_review', 'returned', 'rejected', 'completed') THEN
            INSERT INTO tblpr_approvals (pr_id, stage, staff_id, action, return_to_stage, comment, created_at)
            VALUES (v_pr_id, 2, v_dept_head_id, 'approved', NULL, 'SQL seed department review passed.', v_dept_action_at);

            INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
            VALUES (v_pr_id, NULL, v_dept_head_id, 'dept_head', 'system', 'SQL seed Department Head review completed.', v_dept_action_at);
        END IF;

        IF v_scenario_code = 'returned' THEN
            INSERT INTO tblpr_approvals (pr_id, stage, staff_id, action, return_to_stage, comment, created_at)
            VALUES (v_pr_id, 2, v_dept_head_id, 'returned', 1, 'SQL seed request returned for revision.', DATE_ADD(v_dept_action_at, INTERVAL 20 MINUTE));

            INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
            VALUES (v_pr_id, NULL, v_dept_head_id, 'dept_head', 'system', 'SQL seed request returned to requestor.', DATE_ADD(v_dept_action_at, INTERVAL 20 MINUTE));
        ELSEIF v_scenario_code = 'rejected' THEN
            INSERT INTO tblpr_approvals (pr_id, stage, staff_id, action, return_to_stage, comment, created_at)
            VALUES (v_pr_id, 2, v_dept_head_id, 'rejected', NULL, 'SQL seed request rejected.', DATE_ADD(v_dept_action_at, INTERVAL 20 MINUTE));

            INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
            VALUES (v_pr_id, NULL, v_dept_head_id, 'dept_head', 'system', 'SQL seed request rejected.', DATE_ADD(v_dept_action_at, INTERVAL 20 MINUTE));
        ELSEIF v_scenario_code IN ('completed') THEN
            INSERT INTO tblpr_approvals (pr_id, stage, staff_id, action, return_to_stage, comment, created_at)
            VALUES (v_pr_id, 3, v_bac_id, 'approved', NULL, 'SQL seed BAC review completed.', v_bac_action_at);

            INSERT INTO tblpr_activity_log (pr_id, step_id, actor_user_id, actor_role, entry_type, message, created_at)
            VALUES (v_pr_id, NULL, v_bac_id, 'bac_secretariat', 'system', 'SQL seed BAC review completed.', v_bac_action_at);
        END IF;

        SET v_stage_seq = 1;
        WHILE v_stage_seq <= @PR_STAGE_COUNT DO
            SELECT stage_code, stage_name, assigned_role, stage_kind
            INTO v_stage_code, v_stage_name, v_assigned_role, v_stage_kind
            FROM tmp_pr_stage_template
            WHERE seq = v_stage_seq;

            IF v_overall_status = 'approved' THEN
                SET v_route_status = 'completed';
                SET v_step_status = 'completed';
            ELSEIF v_stage_seq < v_current_seq THEN
                SET v_route_status = 'completed';
                SET v_step_status = 'completed';
            ELSEIF v_stage_seq = v_current_seq THEN
                SET v_route_status = 'in_progress';
                SET v_step_status = 'in_progress';
            ELSE
                SET v_route_status = 'pending';
                SET v_step_status = 'pending';
            END IF;

            IF v_assigned_role = 'dept_head' OR v_stage_code LIKE '%dept%' THEN
                SET v_assigned_staff_id = v_dept_head_id;
            ELSEIF v_assigned_role IN ('bac_secretariat', 'procurement_buyer') OR v_stage_code LIKE '%bac%' OR v_stage_code LIKE 'rfq_%' THEN
                SET v_assigned_staff_id = v_bac_id;
            ELSE
                SET v_assigned_staff_id = v_requestor_id;
            END IF;

            INSERT INTO tblpr_workflow_routes (
                pr_id, method_code, stage_code, stage_name, stage_order, assigned_role, stage_kind, is_manual_status,
                assigned_staff_id, status, acted_by, acted_at, resolution_source, resolution_note, created_at
            ) VALUES (
                v_pr_id,
                'svp',
                v_stage_code,
                v_stage_name,
                v_stage_seq,
                v_assigned_role,
                v_stage_kind,
                0,
                v_assigned_staff_id,
                v_route_status,
                IF(v_route_status = 'completed', v_assigned_staff_id, NULL),
                IF(v_route_status = 'completed', DATE_ADD(v_created_at, INTERVAL v_stage_seq HOUR), NULL),
                'sql_seed',
                CONCAT('SQL seeded route for scenario ', v_scenario_code),
                v_created_at
            );

            SET v_route_id = LAST_INSERT_ID();

            INSERT INTO tblpr_workflow_route_staff (route_id, staff_id, created_at)
            VALUES (v_route_id, v_assigned_staff_id, v_created_at);

            INSERT INTO tblpr_workflow_steps (
                pr_id, step_number, step_code, step_label, role_required, status, is_optional, allow_return,
                assigned_user_ids, activated_at, completed_at, created_at
            ) VALUES (
                v_pr_id,
                v_stage_seq,
                v_stage_code,
                v_stage_name,
                v_assigned_role,
                v_step_status,
                0,
                1,
                JSON_ARRAY(v_assigned_staff_id),
                IF(v_stage_seq <= v_current_seq, DATE_ADD(v_created_at, INTERVAL v_stage_seq HOUR), NULL),
                IF(v_step_status = 'completed', DATE_ADD(v_created_at, INTERVAL v_stage_seq + 1 HOUR), NULL),
                v_created_at
            );

            SET v_step_id = LAST_INSERT_ID();

            INSERT INTO tblpr_workflow_step_assignments (workflow_step_id, staff_id, assigned_at)
            VALUES (v_step_id, v_assigned_staff_id, v_created_at);

            IF v_step_status = 'completed' THEN
                INSERT INTO tblpr_step_audit (
                    pr_id, workflow_step_id, staff_id, action, from_status, to_status, remarks, created_at
                ) VALUES (
                    v_pr_id, v_step_id, v_assigned_staff_id, 'completed', 'in_progress', 'completed',
                    CONCAT('SQL seeded completion for ', v_stage_name), DATE_ADD(v_created_at, INTERVAL v_stage_seq + 1 HOUR)
                );
            END IF;

            SET v_stage_seq = v_stage_seq + 1;
        END WHILE;

        SET v_i = v_i + 1;
    END WHILE;
END $$

CALL sp_seed_dev_pr_requests() $$
DROP PROCEDURE IF EXISTS sp_seed_dev_pr_requests $$

DELIMITER ;

DROP TEMPORARY TABLE IF EXISTS tmp_pr_stage_template;
DROP TEMPORARY TABLE IF EXISTS tmp_dev_scenario_plan;
DROP TEMPORARY TABLE IF EXISTS tmp_dev_amount_plan;
DROP TEMPORARY TABLE IF EXISTS tmp_dev_role_plan;
DROP TEMPORARY TABLE IF EXISTS tmp_dev_requestors;
DROP TEMPORARY TABLE IF EXISTS tmp_dev_programs;

SELECT 'Seeded PR rows' AS label, COUNT(*) AS total
FROM tblpr_requests
WHERE purpose LIKE 'SQL PR Seed %'
UNION ALL
SELECT 'Seeded workflow routes', COUNT(*)
FROM tblpr_workflow_routes
WHERE pr_id IN (SELECT id FROM tblpr_requests WHERE purpose LIKE 'SQL PR Seed %')
UNION ALL
SELECT 'Seeded workflow steps', COUNT(*)
FROM tblpr_workflow_steps
WHERE pr_id IN (SELECT id FROM tblpr_requests WHERE purpose LIKE 'SQL PR Seed %');
