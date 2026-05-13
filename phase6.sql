-- AM Desk Phase 6 Database Updates

-- 1. Update event_types to support broader recurrence and auto-creation settings
ALTER TABLE event_types MODIFY COLUMN recurrence ENUM('weekly', 'monthly', 'yearly') NULL;
ALTER TABLE event_types ADD COLUMN auto_create_day INT NULL;
ALTER TABLE event_types ADD COLUMN default_due_days INT NULL;

-- 2. Add due_date to events
ALTER TABLE events ADD COLUMN due_date DATE NULL;

-- 3. Ensure username column in users is indexed (good for editing/searching)
ALTER TABLE users MODIFY COLUMN username VARCHAR(50) NOT NULL UNIQUE;
