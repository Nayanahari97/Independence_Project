-- Sample requests, so the lists and the Administrator's reports have something to show.
-- They are INVENTED: no real person asked for these. In the audit log they start with "Sample data".
--
-- Import this once, after schema.sql and sample-data.sql. If it is imported again, the UNIQUE reference
-- numbers stop it with an error, and nothing is added twice.
-- It adds 12 leave requests (LV-2026-0016 to 0027) and 11 item requests (IR-2026-0001 to 0011).

SET NAMES utf8mb4;
START TRANSACTION;

-- ---- Find the people, positions and request types by name, so the rows below are easier to read ----
SET @coordinator = (SELECT id FROM users WHERE email = 'coordinator@ucsc.test');
SET @nimali = (SELECT id FROM users WHERE email = 'nimali@ucsc.test');
SET @hod_cs = (SELECT id FROM users WHERE email = 'hod.cs@ucsc.test');
SET @hod_is = (SELECT id FROM users WHERE email = 'hod.is@ucsc.test');
SET @hod_cmt = (SELECT id FROM users WHERE email = 'hod.cmt@ucsc.test');
SET @bursar = (SELECT id FROM users WHERE email = 'bursar@ucsc.test');
SET @director = (SELECT id FROM users WHERE email = 'director@ucsc.test');

SET @pos_hod = (SELECT id FROM positions WHERE name = 'HOD');
SET @pos_bursar = (SELECT id FROM positions WHERE name = 'Bursar');
SET @pos_director = (SELECT id FROM positions WHERE name = 'Director');

SET @leave = (SELECT id FROM request_types WHERE code = 'LV');
SET @items = (SELECT id FROM request_types WHERE code = 'IR');

-- ---- The requests. current_position_id is the approver a pending request is waiting for ----
INSERT INTO requests (reference_no, request_type_id, applicant_id, current_position_id, status, decision_reason, created_at, updated_at) VALUES
    ('IR-2026-0001', @items, @coordinator, NULL, 'Approved', NULL, '2026-11-09 09:30:00', '2026-11-13 14:00:00'),
    ('IR-2026-0002', @items, @nimali, NULL, 'Approved', NULL, '2026-11-11 10:15:00', '2026-11-18 10:30:00'),
    ('LV-2026-0016', @leave, @coordinator, NULL, 'Approved', NULL, '2026-11-16 09:10:00', '2026-11-17 10:05:00'),
    ('IR-2026-0003', @items, @coordinator, NULL, 'Approved', NULL, '2026-11-16 11:00:00', '2026-11-23 13:30:00'),
    ('LV-2026-0017', @leave, @nimali, NULL, 'Approved', NULL, '2026-11-17 10:20:00', '2026-11-19 11:40:00'),
    ('IR-2026-0004', @items, @nimali, NULL, 'Approved', NULL, '2026-11-18 09:40:00', '2026-11-27 09:50:00'),
    ('LV-2026-0018', @leave, @hod_cmt, NULL, 'Approved', NULL, '2026-11-18 14:15:00', '2026-11-20 09:30:00'),
    ('IR-2026-0005', @items, @nimali, NULL, 'Approved', NULL, '2026-11-19 13:10:00', '2026-11-25 14:40:00'),
    ('LV-2026-0019', @leave, @hod_is, NULL, 'Approved', NULL, '2026-11-20 08:50:00', '2026-11-23 13:20:00'),
    ('LV-2026-0020', @leave, @nimali, NULL, 'Rejected', 'Student registration is in that week, so this leave cannot be given.', '2026-11-23 14:00:00', '2026-11-26 09:45:00'),
    ('LV-2026-0021', @leave, @coordinator, NULL, 'Approved', NULL, '2026-11-25 11:30:00', '2026-11-26 15:10:00'),
    ('LV-2026-0022', @leave, @bursar, NULL, 'Approved', NULL, '2026-11-30 09:25:00', '2026-12-02 10:00:00'),
    ('IR-2026-0006', @items, @coordinator, NULL, 'Approved', NULL, '2026-11-30 10:05:00', '2026-12-14 11:20:00'),
    ('LV-2026-0023', @leave, @hod_cs, NULL, 'Approved', NULL, '2026-12-01 13:40:00', '2026-12-04 09:15:00'),
    ('IR-2026-0007', @items, @coordinator, NULL, 'Rejected', 'The laboratory already has a spare hard disk.', '2026-12-02 14:30:00', '2026-12-04 09:40:00'),
    ('LV-2026-0024', @leave, @nimali, NULL, 'Approved', NULL, '2026-12-04 10:35:00', '2026-12-07 14:25:00'),
    ('IR-2026-0008', @items, @nimali, @pos_director, 'Pending', NULL, '2026-12-08 09:50:00', '2026-12-14 15:20:00'),
    ('LV-2026-0025', @leave, @coordinator, NULL, 'Returned', 'Please attach the examination timetable.', '2026-12-09 09:00:00', '2026-12-10 11:15:00'),
    ('IR-2026-0009', @items, @coordinator, NULL, 'Cancelled', NULL, '2026-12-10 11:10:00', '2026-12-11 09:00:00'),
    ('LV-2026-0026', @leave, @hod_cmt, NULL, 'Approved', NULL, '2026-12-14 15:20:00', '2026-12-16 10:50:00'),
    ('IR-2026-0010', @items, @coordinator, @pos_bursar, 'Pending', NULL, '2026-12-15 10:00:00', '2026-12-17 11:00:00'),
    ('LV-2026-0027', @leave, @nimali, @pos_hod, 'Pending', NULL, '2026-12-21 09:05:00', '2026-12-21 09:05:00'),
    ('IR-2026-0011', @items, @nimali, @pos_hod, 'Pending', NULL, '2026-12-22 13:30:00', '2026-12-22 13:30:00');

-- ---- The days and dates of the leave requests ----
INSERT INTO leave_details (request_id, casual_days, vacation_days, other_days, start_date, end_date, resume_date, reason) VALUES
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0016'), 1, 0, 0, '2026-11-20', '2026-11-20', '2026-11-23', 'Personal matter at home.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0017'), 0, 3, 0, '2026-11-25', '2026-11-27', '2026-11-30', 'Family trip.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0018'), 0, 2, 0, '2026-11-26', '2026-11-27', '2026-11-30', 'Family visit to Galle.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0019'), 1, 0, 0, '2026-11-30', '2026-11-30', '2026-12-01', 'Personal matter.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0020'), 0, 4, 0, '2026-12-07', '2026-12-10', '2026-12-11', 'Visiting relatives.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0021'), 0, 5, 0, '2026-12-14', '2026-12-18', '2026-12-21', 'Year-end family holiday.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0022'), 2, 0, 0, '2026-12-07', '2026-12-08', '2026-12-09', 'Family function.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0023'), 0, 2, 0, '2026-12-16', '2026-12-17', '2026-12-18', 'Family trip.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0024'), 2, 0, 0, '2026-12-17', '2026-12-18', '2026-12-21', 'Moving house.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0025'), 0, 0, 1, '2026-12-22', '2026-12-22', '2026-12-24', 'Attending an examination.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0026'), 1.5, 0, 0, '2026-12-21', '2026-12-22', '2026-12-24', 'Personal matter.'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0027'), 0, 2, 0, '2026-12-30', '2026-12-31', '2027-01-04', 'Year-end family holiday.');

-- ---- The category and items of the item requests ----
INSERT INTO item_request_details (request_id, category_id, justification) VALUES
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), (SELECT id FROM item_categories WHERE name = 'Office stationery and consumables'), 'For the software laboratory.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), (SELECT id FROM item_categories WHERE name = 'Office stationery and consumables'), 'For printing student letters.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), (SELECT id FROM item_categories WHERE name = 'IT accessories and spare parts'), 'To replace broken equipment in the laboratory.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), (SELECT id FROM item_categories WHERE name = 'Furniture and office equipment'), 'Two chairs in the office are broken.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), (SELECT id FROM item_categories WHERE name = 'Cleaning and sanitary supplies'), 'Monthly supplies for the office.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), (SELECT id FROM item_categories WHERE name = 'Furniture and office equipment'), 'Chairs for the software laboratory.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0007'), (SELECT id FROM item_categories WHERE name = 'IT accessories and spare parts'), 'For backing up laboratory work.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), (SELECT id FROM item_categories WHERE name = 'IT accessories and spare parts'), 'The UPS batteries no longer hold power.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0009'), (SELECT id FROM item_categories WHERE name = 'IT accessories and spare parts'), 'Spare mice for the laboratory.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), (SELECT id FROM item_categories WHERE name = 'Office stationery and consumables'), 'For the new semester.'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0011'), (SELECT id FROM item_categories WHERE name = 'Cleaning and sanitary supplies'), 'Cleaning supplies for January.');

INSERT INTO item_request_lines (request_id, item_id, quantity, unit_price) VALUES
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), (SELECT id FROM items WHERE name = 'A4 paper'), 5, 1850),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), (SELECT id FROM items WHERE name = 'Whiteboard markers (pack of 4)'), 2, 1200),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), (SELECT id FROM items WHERE name = 'A4 paper'), 6, 1850),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), (SELECT id FROM items WHERE name = 'Printer toner (HP 85A)'), 1, 14500),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), (SELECT id FROM items WHERE name = '24-inch monitor'), 1, 42000),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), (SELECT id FROM items WHERE name = 'USB keyboard'), 2, 3200),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), (SELECT id FROM items WHERE name = 'USB mouse'), 2, 1800),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), (SELECT id FROM items WHERE name = 'Office chair'), 2, 28000),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), (SELECT id FROM items WHERE name = 'Hand wash (500 ml)'), 6, 650),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), (SELECT id FROM items WHERE name = 'Toilet paper (pack of 12)'), 2, 1900),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), (SELECT id FROM items WHERE name = 'Office chair'), 1, 28000),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0007'), (SELECT id FROM items WHERE name = 'External hard disk (1 TB)'), 1, 18500),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), (SELECT id FROM items WHERE name = 'UPS battery (12V 9Ah)'), 2, 6500),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), (SELECT id FROM items WHERE name = 'HDMI cable (2 m)'), 2, 1500),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0009'), (SELECT id FROM items WHERE name = 'USB mouse'), 2, 1800),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), (SELECT id FROM items WHERE name = 'A4 paper'), 4, 1850),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), (SELECT id FROM items WHERE name = 'File folders (pack of 10)'), 3, 900),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0011'), (SELECT id FROM items WHERE name = 'Garbage bags (pack of 50)'), 3, 1100),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0011'), (SELECT id FROM items WHERE name = 'Floor cleaner (5 L)'), 1, 2400);

-- ---- What the approvers decided, in order ----
INSERT INTO decisions (request_id, approver_id, position_id, decision, comment, created_at) VALUES
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-11-10 10:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), @hod_is, @pos_hod, 'Approved', NULL, '2026-11-12 09:20:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), @bursar, @pos_bursar, 'Approved', NULL, '2026-11-12 11:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), @director, @pos_director, 'Approved', NULL, '2026-11-13 14:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), @bursar, @pos_bursar, 'Approved', NULL, '2026-11-16 13:45:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0016'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-11-17 10:05:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-11-17 10:10:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), @director, @pos_director, 'Approved', NULL, '2026-11-18 10:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0017'), @hod_is, @pos_hod, 'Approved', NULL, '2026-11-19 11:40:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), @hod_is, @pos_hod, 'Approved', NULL, '2026-11-19 11:45:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), @hod_is, @pos_hod, 'Approved', NULL, '2026-11-20 09:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0018'), @director, @pos_director, 'Approved', NULL, '2026-11-20 09:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), @bursar, @pos_bursar, 'Approved', NULL, '2026-11-20 15:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), @bursar, @pos_bursar, 'Approved', NULL, '2026-11-23 11:15:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0019'), @director, @pos_director, 'Approved', NULL, '2026-11-23 13:20:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), @director, @pos_director, 'Approved', NULL, '2026-11-23 13:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), @bursar, @pos_bursar, 'Approved', NULL, '2026-11-25 10:20:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), @director, @pos_director, 'Approved', NULL, '2026-11-25 14:40:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0020'), @hod_is, @pos_hod, 'Rejected', 'Student registration is in that week, so this leave cannot be given.', '2026-11-26 09:45:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0021'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-11-26 15:10:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), @director, @pos_director, 'Approved', NULL, '2026-11-27 09:50:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-12-01 09:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0022'), @director, @pos_director, 'Approved', NULL, '2026-12-02 10:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), @bursar, @pos_bursar, 'Returned', 'There is not enough money left for this many chairs. Please ask for fewer.', '2026-12-03 14:10:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0023'), @director, @pos_director, 'Approved', NULL, '2026-12-04 09:15:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0007'), @hod_cs, @pos_hod, 'Rejected', 'The laboratory already has a spare hard disk.', '2026-12-04 09:40:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0024'), @hod_is, @pos_hod, 'Approved', NULL, '2026-12-07 14:25:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-12-08 10:40:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), @hod_is, @pos_hod, 'Approved', NULL, '2026-12-09 10:30:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0025'), @hod_cs, @pos_hod, 'Returned', 'Please attach the examination timetable.', '2026-12-10 11:15:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), @bursar, @pos_bursar, 'Approved', NULL, '2026-12-10 13:00:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), @director, @pos_director, 'Approved', NULL, '2026-12-14 11:20:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), @bursar, @pos_bursar, 'Approved', NULL, '2026-12-14 15:20:00'),
    ((SELECT id FROM requests WHERE reference_no = 'LV-2026-0026'), @director, @pos_director, 'Approved', NULL, '2026-12-16 10:50:00'),
    ((SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), @hod_cs, @pos_hod, 'Approved', NULL, '2026-12-17 11:00:00');

-- ---- The audit log ----
INSERT INTO audit_log (user_id, request_id, action, details, created_at) VALUES
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0001', '2026-11-09 09:30:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0001', '2026-11-10 10:00:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0002', '2026-11-11 10:15:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0002', '2026-11-12 09:20:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0001', '2026-11-12 11:30:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0001'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0001', '2026-11-13 14:00:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0016'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0016', '2026-11-16 09:10:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0003', '2026-11-16 11:00:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0002', '2026-11-16 13:45:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0016'), 'REQUEST_APPROVED', 'Sample data. HOD: LV-2026-0016', '2026-11-17 10:05:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0003', '2026-11-17 10:10:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0017'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0017', '2026-11-17 10:20:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0004', '2026-11-18 09:40:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0002'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0002', '2026-11-18 10:30:00'),
    (@hod_cmt, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0018'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0018', '2026-11-18 14:15:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0017'), 'REQUEST_APPROVED', 'Sample data. HOD: LV-2026-0017', '2026-11-19 11:40:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0004', '2026-11-19 11:45:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0005', '2026-11-19 13:10:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0019'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0019', '2026-11-20 08:50:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0005', '2026-11-20 09:00:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0018'), 'REQUEST_APPROVED', 'Sample data. Director: LV-2026-0018', '2026-11-20 09:30:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0003', '2026-11-20 15:00:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0005', '2026-11-23 11:15:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0019'), 'REQUEST_APPROVED', 'Sample data. Director: LV-2026-0019', '2026-11-23 13:20:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0003'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0003', '2026-11-23 13:30:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0020'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0020', '2026-11-23 14:00:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0004', '2026-11-25 10:20:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0021'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0021', '2026-11-25 11:30:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0005'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0005', '2026-11-25 14:40:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0020'), 'REQUEST_REJECTED', 'Sample data. HOD: LV-2026-0020', '2026-11-26 09:45:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0021'), 'REQUEST_APPROVED', 'Sample data. HOD: LV-2026-0021', '2026-11-26 15:10:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0004'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0004', '2026-11-27 09:50:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0022'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0022', '2026-11-30 09:25:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0006', '2026-11-30 10:05:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0006', '2026-12-01 09:30:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0023'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0023', '2026-12-01 13:40:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0022'), 'REQUEST_APPROVED', 'Sample data. Director: LV-2026-0022', '2026-12-02 10:00:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0007'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0007', '2026-12-02 14:30:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'REQUEST_RETURNED', 'Sample data. Bursar: IR-2026-0006', '2026-12-03 14:10:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0023'), 'REQUEST_APPROVED', 'Sample data. Director: LV-2026-0023', '2026-12-04 09:15:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0007'), 'REQUEST_REJECTED', 'Sample data. HOD: IR-2026-0007', '2026-12-04 09:40:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0024'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0024', '2026-12-04 10:35:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'ITEM_REQUEST_UPDATED', 'Sample data. Updated IR-2026-0006', '2026-12-07 09:15:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0024'), 'REQUEST_APPROVED', 'Sample data. HOD: LV-2026-0024', '2026-12-07 14:25:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0008', '2026-12-08 09:50:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0006', '2026-12-08 10:40:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0025'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0025', '2026-12-09 09:00:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0008', '2026-12-09 10:30:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0009'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0009', '2026-12-10 11:10:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0025'), 'REQUEST_RETURNED', 'Sample data. HOD: LV-2026-0025', '2026-12-10 11:15:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0006', '2026-12-10 13:00:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0009'), 'ITEM_REQUEST_CANCELLED', 'Sample data. Cancelled IR-2026-0009', '2026-12-11 09:00:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0006'), 'REQUEST_APPROVED', 'Sample data. Director: IR-2026-0006', '2026-12-14 11:20:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), 'REQUEST_APPROVED', 'Sample data. Bursar: IR-2026-0008', '2026-12-14 15:20:00'),
    (@hod_cmt, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0026'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0026', '2026-12-14 15:20:00'),
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0010', '2026-12-15 10:00:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0026'), 'REQUEST_APPROVED', 'Sample data. Director: LV-2026-0026', '2026-12-16 10:50:00'),
    (@hod_cs, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), 'REQUEST_APPROVED', 'Sample data. HOD: IR-2026-0010', '2026-12-17 11:00:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0027'), 'LEAVE_SUBMITTED', 'Sample data. Submitted LV-2026-0027', '2026-12-21 09:05:00'),
    (@nimali, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0011'), 'ITEM_REQUEST_SUBMITTED', 'Sample data. Submitted IR-2026-0011', '2026-12-22 13:30:00');

-- ---- Notifications for the requests that still need someone to act ----
INSERT INTO notifications (user_id, request_id, kind, message, created_at) VALUES
    (@coordinator, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0025'), 'returned', 'Your leave request was returned by Dr. A. Silva (HOD). Open it to see the reason, correct it and send it again.', '2026-12-10 11:15:00'),
    (@director, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0008'), 'waiting', 'Nimali Dias''s item request (Rs 16,000.00) is waiting for your final approval.', '2026-12-14 15:20:00'),
    (@bursar, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0010'), 'waiting', 'Mr. S. Bandara''s item request (Rs 10,100.00) is waiting for your budget check.', '2026-12-17 11:00:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'LV-2026-0027'), 'waiting', 'Nimali Dias''s leave request is waiting for your decision.', '2026-12-21 09:05:00'),
    (@hod_is, (SELECT id FROM requests WHERE reference_no = 'IR-2026-0011'), 'waiting', 'Nimali Dias''s item request (Rs 5,700.00) is waiting for your decision.', '2026-12-22 13:30:00');

COMMIT;
