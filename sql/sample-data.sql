-- Sample data for local development and demonstration only.
-- The three departments are UCSC's real academic departments
-- (UCSC Masters' Handbook 2025, "Our Organization").
-- The sections, people and accounts below are invented.
-- Every sample account uses the password: Ucsc-9a571ad5

USE ucsc_workflow;

INSERT INTO departments (id, name) VALUES
    (1, 'Department of Computation and Intelligent Systems'),
    (2, 'Department of Information Systems Engineering'),
    (3, 'Department of Communication and Media Technologies');

INSERT INTO sections (id, department_id, name) VALUES
    (1, 1, 'Software Laboratory'),
    (2, 1, 'Network Laboratory'),
    (3, 2, 'Academic Support'),
    (4, 2, 'Student Records'),
    (5, 3, 'Media Laboratory'),
    (6, 3, 'Digital Media Studio');

INSERT INTO positions (id, name) VALUES
    (1, 'HOD'),
    (2, 'Bursar'),
    (3, 'Director');

INSERT INTO request_types (id, code, name) VALUES
    (1, 'LV', 'Leave request'),
    (2, 'IR', 'Item request');

-- Leave: HOD only. Item requests: HOD, then Bursar, then Director.
-- These exceptions are decided in the PHP code, not in this table:
--   - the HOD's own leave, and the Bursar's leave (the Bursar has no HOD), go to the Director;
--   - the Director does not apply for leave in this system (the Vice-Chancellor approves it, outside the system);
--   - only staff without an approver position (Applicants, Coordinators) make item requests.
INSERT INTO route_stages (request_type_id, stage_order, position_id) VALUES
    (1, 1, 1),
    (2, 1, 1),
    (2, 2, 2),
    (2, 3, 3);

INSERT INTO item_categories (id, name) VALUES
    (1, 'Office stationery and consumables'),
    (2, 'IT accessories and spare parts'),
    (3, 'Furniture and office equipment'),
    (4, 'Cleaning and sanitary supplies');

-- The Bursar's price list (invented prices). The last value is 1 if the item can be requested.
INSERT INTO items (category_id, name, unit, unit_price, is_active) VALUES
    (4, 'Floor cleaner (5 L)', 'bottle', 2400, 1),
    (4, 'Garbage bags (pack of 50)', 'pack', 1100, 1),
    (4, 'Hand wash (500 ml)', 'bottle', 650, 1),
    (4, 'Mop with bucket', 'set', 3800, 1),
    (4, 'Toilet paper (pack of 12)', 'pack', 1900, 1),
    (3, 'Bookshelf (5 shelves)', 'each', 32000, 1),
    (3, 'Filing cabinet (4 drawers)', 'each', 52000, 1),
    (3, 'Office chair', 'each', 28000, 1),
    (3, 'Office desk', 'each', 45000, 1),
    (3, 'Visitor chair', 'each', 12500, 1),
    (3, 'Wooden cupboard (old model)', 'each', 38000, 0),
    (2, '24-inch monitor', 'each', 42000, 1),
    (2, 'External hard disk (1 TB)', 'each', 18500, 1),
    (2, 'HDMI cable (2 m)', 'each', 1500, 1),
    (2, 'UPS battery (12V 9Ah)', 'each', 6500, 1),
    (2, 'USB keyboard', 'each', 3200, 1),
    (2, 'USB mouse', 'each', 1800, 1),
    (1, 'A4 paper', 'ream', 1850, 1),
    (1, 'Ballpoint pens, blue (box of 50)', 'box', 1500, 1),
    (1, 'File folders (pack of 10)', 'pack', 900, 1),
    (1, 'Printer toner (HP 85A)', 'each', 14500, 1),
    (1, 'Stapler', 'each', 950, 1),
    (1, 'Whiteboard markers (pack of 4)', 'pack', 1200, 1);

-- The yearly budget of each category, in rupees.
INSERT INTO budgets (category_id, year, amount) VALUES
    (1, 2026, 60000),
    (2, 2026, 150000),
    (3, 2026, 100000),
    (4, 2026, 25000),
    (1, 2027, 65000);

SET @pw = '$2y$10$TMp2QC9UCFikG/ihvQDZvey3kuE0QOZCgoYUb2CscVAqiYWs57ISK';

INSERT INTO users (full_name, designation, email, password_hash, role, position_id, department_id, section_id) VALUES
    ('System Administrator', 'Administrative Officer', 'admin@ucsc.test',       @pw, 'Administrator', NULL, NULL, NULL),
    ('Prof. D. Fernando',    'Director', 'director@ucsc.test',    @pw, 'Approver',      3,    NULL, NULL),
    ('Ms. R. Jayasinghe',    'Senior Assistant Bursar', 'bursar@ucsc.test',      @pw, 'Approver',      2,    NULL, NULL),
    ('Dr. A. Silva',         'Senior Lecturer', 'hod.cs@ucsc.test',      @pw, 'Approver',      1,    1,    NULL),
    ('Dr. N. Wijesinghe',    'Senior Lecturer', 'hod.is@ucsc.test',      @pw, 'Approver',      1,    2,    NULL),
    ('Dr. K. Rathnayake',    'Senior Lecturer', 'hod.cmt@ucsc.test',     @pw, 'Approver',      1,    3,    NULL),
    ('Mr. S. Bandara',       'Senior Technical Officer', 'coordinator@ucsc.test', @pw, 'Coordinator',   NULL, 1,    1),
    ('Kamal Perera',         'Technical Officer', 'kamal@ucsc.test',       @pw, 'Applicant',     NULL, 1,    1),
    ('Nimali Dias',          'Management Assistant', 'nimali@ucsc.test',      @pw, 'Applicant',     NULL, 2,    3);
