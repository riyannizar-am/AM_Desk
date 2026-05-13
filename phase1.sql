-- Phase 1 SQL Schema for AM Desk

CREATE TABLE IF NOT EXISTS event_types (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    is_fixed BOOLEAN NOT NULL DEFAULT FALSE,
    recurrence ENUM('monthly', 'weekly') NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS substep_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type_id INT NOT NULL,
    step_order INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_type_id) REFERENCES event_types(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS events (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_type_id INT NOT NULL,
    group_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    status ENUM('open', 'closed') NOT NULL DEFAULT 'open',
    source ENUM('webhook', 'manual') NOT NULL DEFAULT 'manual',
    extra_data JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    closed_at TIMESTAMP NULL,
    FOREIGN KEY (event_type_id) REFERENCES event_types(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS substeps (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT NOT NULL,
    template_id INT NULL,
    step_order INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    done_by INT NULL,
    done_at TIMESTAMP NULL,
    checked_by INT NULL,
    checked_at TIMESTAMP NULL,
    status ENUM('pending', 'done', 'crosschecked') NOT NULL DEFAULT 'pending',
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (template_id) REFERENCES substep_templates(id) ON DELETE SET NULL,
    FOREIGN KEY (done_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (checked_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS webhook_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    payload TEXT,
    response TEXT,
    status ENUM('success', 'failed') NOT NULL,
    received_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Seed Data: Event Types and Templates

-- 1. Salary Processing
INSERT INTO event_types (name, is_fixed, recurrence) VALUES ('Salary Processing', TRUE, 'monthly');
SET @salary_type_id = LAST_INSERT_ID();

INSERT INTO substep_templates (event_type_id, step_order, title, description) VALUES
(@salary_type_id, 1, 'Collect attendance data', 'Gather all attendance records for the month.'),
(@salary_type_id, 2, 'Calculate salaries', 'Compute gross and net salaries including bonuses/deductions.'),
(@salary_type_id, 3, 'Get approval from manager', 'Obtain final sign-off from the manager.'),
(@salary_type_id, 4, 'Process bank transfers', 'Upload payment file to bank portal.'),
(@salary_type_id, 5, 'Generate salary slips', 'Create and distribute digital salary slips.'),
(@salary_type_id, 6, 'Archive records', 'Securely file the payroll data for future audits.');

-- 2. Bills Processing
INSERT INTO event_types (name, is_fixed, recurrence) VALUES ('Bills Processing', TRUE, 'monthly');
SET @bills_type_id = LAST_INSERT_ID();

INSERT INTO substep_templates (event_type_id, step_order, title, description) VALUES
(@bills_type_id, 1, 'Collect all pending bills', 'Gather invoices and utility bills.'),
(@bills_type_id, 2, 'Verify bill amounts', 'Cross-check invoices against services/products received.'),
(@bills_type_id, 3, 'Get approval', 'Manager approval for total payment amount.'),
(@bills_type_id, 4, 'Process payments', 'Execute bank transfers or cheque payments.'),
(@bills_type_id, 5, 'Update accounts ledger', 'Log payments in the company accounts book.'),
(@bills_type_id, 6, 'File receipts', 'Digitize and archive payment receipts.');

-- 3. Conference Challan
INSERT INTO event_types (name, is_fixed, recurrence) VALUES ('Conference Challan', FALSE, NULL);
SET @challan_type_id = LAST_INSERT_ID();

INSERT INTO substep_templates (event_type_id, step_order, title, description) VALUES
(@challan_type_id, 1, 'Verify challan details', 'Check conference equipment list and dates.'),
(@challan_type_id, 2, 'Check conference documentation', 'Ensure all vendor contracts are attached.'),
(@challan_type_id, 3, 'Get approval', 'Obtain authorization from the finance lead.'),
(@challan_type_id, 4, 'Process challan payment', 'Complete the financial transaction.'),
(@challan_type_id, 5, 'Update records', 'Entry into the conference tracker ledger.'),
(@challan_type_id, 6, 'File and archive', 'Complete the filing process for the event.');
