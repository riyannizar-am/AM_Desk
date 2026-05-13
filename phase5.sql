CREATE TABLE IF NOT EXISTS fixed_event_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    event_id INT,
    group_id INT,
    event_type_id INT,
    month_year VARCHAR(7), -- e.g. "2025-06"
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
    FOREIGN KEY (group_id) REFERENCES `groups`(id) ON DELETE CASCADE,
    FOREIGN KEY (event_type_id) REFERENCES event_types(id) ON DELETE CASCADE
);
