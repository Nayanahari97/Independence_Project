-- UCSC Document and Item Request Approval Workflow System
-- Database schema. Importing this file recreates the database from nothing.

DROP DATABASE IF EXISTS ucsc_workflow;
CREATE DATABASE ucsc_workflow CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ucsc_workflow;

-- ---------------------------------------------------------------------
-- Organisation: departments, sections and approver positions
-- ---------------------------------------------------------------------

CREATE TABLE departments (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE sections (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    department_id INT UNSIGNED NOT NULL,
    name          VARCHAR(100) NOT NULL,
    UNIQUE KEY uq_section_name (department_id, name),
    CONSTRAINT fk_section_department FOREIGN KEY (department_id) REFERENCES departments (id)
) ENGINE=InnoDB;

CREATE TABLE positions (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Users. Accounts are created by the Administrator only.
-- ---------------------------------------------------------------------

CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    designation   VARCHAR(100) NULL,      -- job title, for example Lecturer or Management Assistant
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('Applicant', 'Approver', 'Coordinator', 'Administrator') NOT NULL,
    position_id   INT UNSIGNED NULL,      -- only for Approvers (HOD, Bursar, Director)
    department_id INT UNSIGNED NULL,      -- empty for Administrator, Bursar and Director
    section_id    INT UNSIGNED NULL,      -- only for Applicants and Coordinators
    is_active     TINYINT(1) NOT NULL DEFAULT 1,
    created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_user_position   FOREIGN KEY (position_id)   REFERENCES positions (id),
    CONSTRAINT fk_user_department FOREIGN KEY (department_id) REFERENCES departments (id),
    CONSTRAINT fk_user_section    FOREIGN KEY (section_id)    REFERENCES sections (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Request types and their approval routes
-- ---------------------------------------------------------------------

CREATE TABLE request_types (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(10) NOT NULL UNIQUE,    -- used in reference numbers: LV, IR
    name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- One row per approval step. Routing is a lookup in this table.
CREATE TABLE route_stages (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_type_id INT UNSIGNED NOT NULL,
    stage_order     TINYINT UNSIGNED NOT NULL,
    position_id     INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_route_stage (request_type_id, stage_order),
    CONSTRAINT fk_stage_type     FOREIGN KEY (request_type_id) REFERENCES request_types (id),
    CONSTRAINT fk_stage_position FOREIGN KEY (position_id)     REFERENCES positions (id)
) ENGINE=InnoDB;

-- Item requests: staff do not get quotations themselves. They choose items from the
-- Bursar's price list, grouped by category. Each category also has a yearly budget.
CREATE TABLE item_categories (
    id   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- The Bursar's item price list.
CREATE TABLE items (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    name        VARCHAR(100) NOT NULL,
    unit        VARCHAR(20) NOT NULL,          -- each, ream, box, pack ...
    unit_price  DECIMAL(12, 2) NOT NULL,       -- the current price of one unit
    is_active   TINYINT(1) NOT NULL DEFAULT 1, -- 0 = can no longer be requested
    updated_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_item_name (category_id, name),
    CONSTRAINT fk_item_category FOREIGN KEY (category_id) REFERENCES item_categories (id)
) ENGINE=InnoDB;

-- The Bursar's yearly budget of each item category. No row means no budget is set for that year yet.
CREATE TABLE budgets (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    category_id INT UNSIGNED NOT NULL,
    year        SMALLINT UNSIGNED NOT NULL,
    amount      DECIMAL(12, 2) NOT NULL,       -- the amount allocated for the whole year
    UNIQUE KEY uq_budget_year (category_id, year),
    CONSTRAINT fk_budget_category FOREIGN KEY (category_id) REFERENCES item_categories (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Requests. Shared fields live here; type-specific fields live in
-- leave_details, and in item_request_details with its item_request_lines.
-- ---------------------------------------------------------------------

CREATE TABLE requests (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    reference_no     VARCHAR(20) NOT NULL UNIQUE,
    request_type_id  INT UNSIGNED NOT NULL,
    applicant_id     INT UNSIGNED NOT NULL,
    current_position_id INT UNSIGNED NULL,  -- the approver position it is waiting for; empty once decided or cancelled
    status           ENUM('Pending', 'Approved', 'Rejected', 'Returned', 'Cancelled') NOT NULL DEFAULT 'Pending',
    decision_reason  VARCHAR(300) NULL,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_request_type      FOREIGN KEY (request_type_id)  REFERENCES request_types (id),
    CONSTRAINT fk_request_applicant FOREIGN KEY (applicant_id)     REFERENCES users (id),
    CONSTRAINT fk_request_position  FOREIGN KEY (current_position_id) REFERENCES positions (id)
) ENGINE=InnoDB;

-- Follows UCSC's paper "Application for Leave" form.
-- The days are split by leave type (Casual, Vacation, Other), and can include half days.
CREATE TABLE leave_details (
    request_id           INT UNSIGNED PRIMARY KEY,
    casual_days          DECIMAL(4, 1) NOT NULL DEFAULT 0,
    vacation_days        DECIMAL(4, 1) NOT NULL DEFAULT 0,
    other_days           DECIMAL(4, 1) NOT NULL DEFAULT 0,
    start_date           DATE NOT NULL,           -- date of commencing leave (from)
    end_date             DATE NOT NULL,           -- last day of leave (to)
    resume_date          DATE NOT NULL,           -- date of resuming duties
    reason               VARCHAR(300) NOT NULL,
    acting_officer_id    INT UNSIGNED NULL,       -- the officer who will act for the applicant
    document_path        VARCHAR(255) NULL,
    CONSTRAINT fk_leave_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_leave_acting  FOREIGN KEY (acting_officer_id) REFERENCES users (id)
) ENGINE=InnoDB;

-- An item request is for one category (so it can be checked against that category's budget).
CREATE TABLE item_request_details (
    request_id    INT UNSIGNED PRIMARY KEY,
    category_id   INT UNSIGNED NOT NULL,
    justification VARCHAR(500) NOT NULL,
    CONSTRAINT fk_item_request          FOREIGN KEY (request_id)  REFERENCES requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_item_request_category FOREIGN KEY (category_id) REFERENCES item_categories (id)
) ENGINE=InnoDB;

-- The items in an item request: one row per item, like the lines of a shopping list.
-- unit_price is copied from the price list when the request is made, so a later price change
-- does not change the cost of requests already made.
CREATE TABLE item_request_lines (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id INT UNSIGNED NOT NULL,
    item_id    INT UNSIGNED NOT NULL,
    quantity   INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12, 2) NOT NULL,
    CONSTRAINT fk_line_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_line_item    FOREIGN KEY (item_id)    REFERENCES items (id)
) ENGINE=InnoDB;

-- One row for each decision an approver makes on a request. This is the approval history.
-- For the Bursar, Approved means "funds confirmed".
CREATE TABLE decisions (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id  INT UNSIGNED NOT NULL,
    approver_id INT UNSIGNED NOT NULL,         -- who decided
    position_id INT UNSIGNED NOT NULL,         -- the position they held when they decided
    decision    ENUM('Approved', 'Returned', 'Rejected') NOT NULL,
    comment     VARCHAR(300) NULL,             -- required to return or reject
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_decision_request  FOREIGN KEY (request_id)  REFERENCES requests (id) ON DELETE CASCADE,
    CONSTRAINT fk_decision_approver FOREIGN KEY (approver_id) REFERENCES users (id),
    CONSTRAINT fk_decision_position FOREIGN KEY (position_id) REFERENCES positions (id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Audit log: every action, with the user, request, action and time.
-- (The approval history of a request is in the decisions table.)
-- ---------------------------------------------------------------------

CREATE TABLE audit_log (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,
    request_id INT UNSIGNED NULL,        -- empty for actions such as login
    action     VARCHAR(50) NOT NULL,
    details    VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_user    FOREIGN KEY (user_id)    REFERENCES users (id),
    CONSTRAINT fk_audit_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- In-system notifications (the bell in the top bar).
-- One row per message to one user, about one request. is_read starts at 0 (unread).
-- ---------------------------------------------------------------------

CREATE TABLE notifications (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NOT NULL,     -- who receives it
    request_id INT UNSIGNED NOT NULL,     -- the request it is about
    message    VARCHAR(255) NOT NULL,
    kind       ENUM('waiting', 'approved', 'returned', 'rejected') NOT NULL DEFAULT 'waiting',  -- the colour of the dot
    is_read    TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notification_user    FOREIGN KEY (user_id)    REFERENCES users (id),
    CONSTRAINT fk_notification_request FOREIGN KEY (request_id) REFERENCES requests (id) ON DELETE CASCADE
) ENGINE=InnoDB;
