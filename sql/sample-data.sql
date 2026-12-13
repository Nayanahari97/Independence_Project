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

-- The item categories. (The items and their prices are still sample data in includes/sample_items.php.)
INSERT INTO item_categories (name) VALUES
    ('Office stationery and consumables'),
    ('IT accessories and spare parts'),
    ('Furniture and office equipment'),
    ('Cleaning and sanitary supplies');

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
