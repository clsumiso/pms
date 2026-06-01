

SET @DEV_SEED_YEAR := YEAR(CURDATE());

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

DROP TEMPORARY TABLE IF EXISTS tmp_dev_candidates;
CREATE TEMPORARY TABLE tmp_dev_candidates (
    seq INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    staff_name VARCHAR(255) NULL,
    role_code VARCHAR(80) NOT NULL,
    program_id INT NULL,
    department_id INT NULL
);

INSERT INTO tmp_dev_candidates (staff_id, staff_name, role_code, program_id, department_id)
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
    (1, 'vp_program'),
    (2, 'vp_program'),
    (3, 'vp_program'),
    (4, 'vp_program'),
    (5, 'vp_program'),
    (6, 'vp_program'),
    (7, 'vp_program'),
    (8, 'vp_program'),
    (9, 'vp_program'),
    (10, 'vp_program'),
    (11, 'director'),
    (12, 'director'),
    (13, 'director'),
    (14, 'director'),
    (15, 'director'),
    (16, 'office_head'),
    (17, 'office_head'),
    (18, 'office_head'),
    (19, 'office_head'),
    (20, 'office_head'),
    (21, 'focal_person'),
    (22, 'focal_person'),
    (23, 'focal_person'),
    (24, 'focal_person'),
    (25, 'focal_person'),
    (26, 'staff'),
    (27, 'staff'),
    (28, 'staff'),
    (29, 'staff'),
    (30, 'staff');

DROP TEMPORARY TABLE IF EXISTS tmp_dev_amount_plan;
CREATE TEMPORARY TABLE tmp_dev_amount_plan (
    seq INT NOT NULL PRIMARY KEY,
    amount_tier VARCHAR(20) NOT NULL,
    min_amount DECIMAL(15,2) NOT NULL,
    max_amount DECIMAL(15,2) NOT NULL
);

INSERT INTO tmp_dev_amount_plan (seq, amount_tier, min_amount, max_amount) VALUES
    (1, 'micro', 200.00, 999.00),
    (2, 'micro', 200.00, 999.00),
    (3, 'micro', 200.00, 999.00),
    (4, 'micro', 200.00, 999.00),
    (5, 'micro', 200.00, 999.00),
    (6, 'mid', 10000.00, 50000.00),
    (7, 'mid', 10000.00, 50000.00),
    (8, 'mid', 10000.00, 50000.00),
    (9, 'mid', 10000.00, 50000.00),
    (10, 'mid', 10000.00, 50000.00),
    (11, 'mid', 10000.00, 50000.00),
    (12, 'mid', 10000.00, 50000.00),
    (13, 'mid', 10000.00, 50000.00),
    (14, 'mid', 10000.00, 50000.00),
    (15, 'mid', 10000.00, 50000.00),
    (16, 'large', 200000.00, 420000.00),
    (17, 'large', 200000.00, 420000.00),
    (18, 'large', 200000.00, 420000.00),
    (19, 'large', 200000.00, 420000.00),
    (20, 'large', 200000.00, 420000.00),
    (21, 'large', 200000.00, 420000.00),
    (22, 'large', 200000.00, 420000.00),
    (23, 'large', 200000.00, 420000.00),
    (24, 'large', 200000.00, 420000.00),
    (25, 'large', 200000.00, 420000.00),
    (26, 'large', 200000.00, 420000.00),
    (27, 'large', 200000.00, 420000.00),
    (28, 'large', 200000.00, 420000.00),
    (29, 'large', 200000.00, 420000.00),
    (30, 'large', 200000.00, 420000.00);

DELIMITER $$

DROP PROCEDURE IF EXISTS sp_seed_dev_ppmp_batch $$
CREATE PROCEDURE sp_seed_dev_ppmp_batch(IN p_ppmp_type VARCHAR(20))
BEGIN
    DECLARE v_i INT DEFAULT 1;
    DECLARE v_program_count INT DEFAULT 0;
    DECLARE v_program_seq INT DEFAULT 0;

    DECLARE v_role_code VARCHAR(80);
    DECLARE v_amount_tier VARCHAR(20);
    DECLARE v_min_amount DECIMAL(15,2);
    DECLARE v_max_amount DECIMAL(15,2);
    DECLARE v_target_amount DECIMAL(15,2);

    DECLARE v_program_id INT;
    DECLARE v_program_name VARCHAR(255);
    DECLARE v_staff_id INT;
    DECLARE v_staff_name VARCHAR(255);
    DECLARE v_department_id INT;

    DECLARE v_general_description_id INT;
    DECLARE v_category_id INT;
    DECLARE v_project_type_id INT;
    DECLARE v_mode_id INT;
    DECLARE v_fund_source_id INT;

    DECLARE v_start_procurement DATE;
    DECLARE v_end_procurement DATE;
    DECLARE v_expected_delivery DATE;
    DECLARE v_pre_procurement VARCHAR(20);
    DECLARE v_project_purpose VARCHAR(500);
    DECLARE v_created_at DATETIME;
    DECLARE v_ppmp_id INT;

    DECLARE v_item_id INT;
    DECLARE v_item_description VARCHAR(500);
    DECLARE v_item_long_description TEXT;
    DECLARE v_item_unit VARCHAR(100);
    DECLARE v_item_rate DECIMAL(15,2);
    DECLARE v_quantity INT;
    DECLARE v_total_amount DECIMAL(15,2);

    DECLARE v_product_name VARCHAR(500);
    DECLARE v_product_variant VARCHAR(150);
    DECLARE v_product_description TEXT;
    DECLARE v_unit VARCHAR(100);
    DECLARE v_unit_price DECIMAL(15,2);

    SELECT COUNT(*) INTO v_program_count FROM tmp_dev_programs;
    IF v_program_count = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No active hierarchy programs found in tblpr_programs.';
    END IF;

    IF (SELECT COUNT(*) FROM tmp_dev_candidates) = 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'No requestor-capable hierarchy assignments found in tblpr_staff_office_assignments.';
    END IF;

    WHILE v_i <= 30 DO
        SELECT role_code INTO v_role_code
        FROM tmp_dev_role_plan
        WHERE seq = v_i;

        SELECT amount_tier, min_amount, max_amount
        INTO v_amount_tier, v_min_amount, v_max_amount
        FROM tmp_dev_amount_plan
        WHERE seq = v_i;

        SET v_target_amount = ROUND(v_min_amount + (RAND() * (v_max_amount - v_min_amount)), 2);
        SET v_program_seq = ((v_i - 1) MOD v_program_count) + 1;

        SELECT program_id, program_name
        INTO v_program_id, v_program_name
        FROM tmp_dev_programs
        WHERE seq = v_program_seq
        LIMIT 1;

        SET v_staff_id = NULL;
        SET v_department_id = NULL;
        SET v_staff_name = NULL;

        SELECT staff_id, department_id, staff_name
        INTO v_staff_id, v_department_id, v_staff_name
        FROM tmp_dev_candidates
        WHERE role_code = v_role_code
          AND program_id = v_program_id
        ORDER BY RAND()
        LIMIT 1;

        IF v_staff_id IS NULL THEN
            SELECT staff_id, department_id, staff_name
            INTO v_staff_id, v_department_id, v_staff_name
            FROM tmp_dev_candidates
            WHERE role_code = v_role_code
            ORDER BY RAND()
            LIMIT 1;
        END IF;

        IF v_staff_id IS NULL THEN
            SELECT staff_id, department_id, staff_name
            INTO v_staff_id, v_department_id, v_staff_name
            FROM tmp_dev_candidates
            ORDER BY RAND()
            LIMIT 1;
        END IF;

        IF v_department_id IS NULL OR v_department_id = 0 THEN
            SELECT id INTO v_department_id
            FROM tblprocurement_departments
            ORDER BY id ASC
            LIMIT 1;
        END IF;

        SELECT id INTO v_general_description_id
        FROM tblprocurement_general_descriptions
        ORDER BY RAND()
        LIMIT 1;

        SELECT id INTO v_category_id
        FROM tblprocurement_categories
        ORDER BY RAND()
        LIMIT 1;

        SELECT id INTO v_project_type_id
        FROM tblprocurement_project_types
        ORDER BY RAND()
        LIMIT 1;

        SELECT id INTO v_mode_id
        FROM tblprocurement_modes
        ORDER BY RAND()
        LIMIT 1;

        SELECT id INTO v_fund_source_id
        FROM tblprocurement_fund_sources
        ORDER BY RAND()
        LIMIT 1;

        SET v_pre_procurement = ELT(FLOOR(1 + RAND() * 3), 'Yes', 'No', 'N/A');
        SET v_start_procurement = STR_TO_DATE(CONCAT(@DEV_SEED_YEAR, '-', LPAD(1 + FLOOR(RAND() * 9), 2, '0'), '-', LPAD(1 + FLOOR(RAND() * 20), 2, '0')), '%Y-%m-%d');
        SET v_end_procurement = DATE_ADD(v_start_procurement, INTERVAL 20 DAY);
        SET v_expected_delivery = DATE_ADD(v_end_procurement, INTERVAL 30 DAY);
        SET v_created_at = DATE_ADD(CONCAT(@DEV_SEED_YEAR, '-01-01 08:00:00'), INTERVAL FLOOR(RAND() * 250) DAY);
        SET v_project_purpose = CONCAT(
            'SQL Dev Seed ',
            UPPER(IF(p_ppmp_type = 'common', 'CSE', 'SUPPLEMENTAL')),
            ' PPMP #',
            LPAD(v_i, 2, '0'),
            ' - ',
            COALESCE(v_program_name, 'Program'),
            ' - Requested by ',
            CASE v_role_code
                WHEN 'vp_program' THEN 'VP'
                WHEN 'director' THEN 'Dean/Director'
                WHEN 'office_head' THEN 'Office Head'
                WHEN 'focal_person' THEN 'Focal Person'
                ELSE 'Staff'
            END
        );

        INSERT INTO tblprocurement_ppmp (
            ppmp_type,
            staff_id,
            department_id,
            project_purpose,
            general_description_id,
            category_id,
            project_type_id,
            mode_of_procurement_id,
            pre_procurement_conference,
            start_procurement,
            end_procurement,
            expected_delivery,
            fund_source_id,
            estimated_budget,
            total_amount,
            current_stage,
            overall_status,
            is_submitted,
            created_at
        ) VALUES (
            p_ppmp_type,
            v_staff_id,
            v_department_id,
            v_project_purpose,
            v_general_description_id,
            v_category_id,
            v_project_type_id,
            v_mode_id,
            v_pre_procurement,
            v_start_procurement,
            v_end_procurement,
            v_expected_delivery,
            v_fund_source_id,
            v_target_amount,
            v_target_amount,
            1,
            'pending',
            0,
            v_created_at
        );

        SET v_ppmp_id = LAST_INSERT_ID();

        IF p_ppmp_type = 'common' THEN
            SET v_item_id = NULL;
            SET v_item_description = NULL;
            SET v_item_long_description = NULL;
            SET v_item_unit = NULL;
            SET v_item_rate = NULL;
            SET v_quantity = NULL;

            SELECT
                i.id,
                i.description,
                i.long_description,
                COALESCE(NULLIF(i.unit, ''), 'unit') AS item_unit,
                i.rate,
                GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) AS qty,
                ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2) AS computed_total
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
              AND (
                    v_amount_tier <> 'micro'
                    OR i.rate <= 999
                  )
              AND ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2) BETWEEN v_min_amount AND v_max_amount
            ORDER BY ABS(ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2) - v_target_amount) ASC, RAND()
            LIMIT 1;

            IF v_item_id IS NULL THEN
                SELECT
                    i.id,
                    i.description,
                    i.long_description,
                    COALESCE(NULLIF(i.unit, ''), 'unit') AS item_unit,
                    i.rate,
                    GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) AS qty,
                    ROUND(GREATEST(1, CEIL(v_target_amount / NULLIF(i.rate, 0))) * i.rate, 2) AS computed_total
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
                ORDER BY i.rate ASC, RAND()
                LIMIT 1;
            END IF;

            INSERT INTO tblprocurement_ppmp_common_items (
                ppmp_id,
                item_id,
                quantity,
                unit_price,
                total_price,
                remarks,
                sort_order,
                created_at
            ) VALUES (
                v_ppmp_id,
                v_item_id,
                v_quantity,
                v_item_rate,
                v_total_amount,
                CONCAT('SQL development seed ', UPPER(v_amount_tier), ' common item'),
                0,
                v_created_at
            );

            UPDATE tblprocurement_ppmp
            SET estimated_budget = v_total_amount,
                total_amount = v_total_amount
            WHERE id = v_ppmp_id;
        ELSE
            SET v_product_name = CONCAT('SQL Supplemental Item ', LPAD(v_i, 2, '0'));
            SET v_product_variant = CONCAT('SQL-SUP-', LPAD(v_i, 3, '0'));
            SET v_product_description = CONCAT('SQL development supplemental item for ', COALESCE(v_program_name, 'Program'), ' / ', COALESCE(v_staff_name, 'Requestor'));
            SET v_unit = ELT(FLOOR(1 + RAND() * 4), 'unit', 'pcs', 'set', 'lot');
            SET v_unit_price = v_target_amount;
            SET v_total_amount = v_target_amount;

            INSERT INTO tblprocurement_ppmp_items (
                ppmp_id,
                product_name,
                product_variant,
                product_description,
                quantity,
                unit,
                unit_price,
                total_price,
                remarks,
                source_link,
                catalog_reference,
                sort_order,
                created_at
            ) VALUES (
                v_ppmp_id,
                v_product_name,
                v_product_variant,
                v_product_description,
                1,
                v_unit,
                v_unit_price,
                v_total_amount,
                CONCAT('SQL development seed ', UPPER(v_amount_tier), ' supplemental item'),
                '',
                'sql_seed',
                0,
                v_created_at
            );

            UPDATE tblprocurement_ppmp
            SET estimated_budget = v_total_amount,
                total_amount = v_total_amount
            WHERE id = v_ppmp_id;
        END IF;

        SET v_i = v_i + 1;
    END WHILE;
END $$

CALL sp_seed_dev_ppmp_batch('common') $$
CALL sp_seed_dev_ppmp_batch('supplemental') $$

DROP PROCEDURE IF EXISTS sp_seed_dev_ppmp_batch $$

DELIMITER ;

-- Quick verification
SELECT ppmp_type, COUNT(*) AS total_requests, ROUND(SUM(total_amount), 2) AS total_amount
FROM tblprocurement_ppmp
WHERE project_purpose LIKE 'SQL Dev Seed %'
GROUP BY ppmp_type
ORDER BY ppmp_type;
