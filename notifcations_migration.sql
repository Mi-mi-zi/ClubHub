-- notifications_migration.sql
-- Upgrades the notifications table so it can hold more than event notifications:
--   club_created     a new club matches the user's interests
--   event_created    a club the user is in planned an event
--   event_updated    an event was edited
--   event_cancelled  an event was cancelled
--   message          new chat message in a club the user is in
--
-- SQLite can't change a column from NOT NULL to NULL, so the table is rebuilt.
-- Existing rows are kept (they all become 'event_created').
-- Run once:   sqlite3 clubhub.sqlite < notifications_migration.sql

PRAGMA foreign_keys = OFF;

BEGIN TRANSACTION;

CREATE TABLE notifications_new (
                                   id          INTEGER PRIMARY KEY AUTOINCREMENT,
                                   user_id     INTEGER NOT NULL REFERENCES users(id),
                                   type        TEXT NOT NULL CHECK (type IN ('club_created', 'event_created', 'event_updated', 'event_cancelled', 'message')),
                                   club_id     INTEGER REFERENCES clubs(id),
                                   event_id    INTEGER REFERENCES events(id) ON DELETE SET NULL,   -- NULL for club/message notifications, or once the event is deleted
                                   message     TEXT NOT NULL,
                                   link        TEXT NOT NULL DEFAULT 'index.php',                  -- page to open when the notification is clicked
                                   is_read     INTEGER NOT NULL DEFAULT 0,
                                   created_at  TEXT NOT NULL
);

INSERT INTO notifications_new (id, user_id, type, club_id, event_id, message, link, is_read, created_at)
SELECT n.id, n.user_id, 'event_created', e.club_id, n.event_id, n.message,
       'view_club.php?id=' || e.club_id, n.is_read, n.created_at
FROM notifications n
         LEFT JOIN events e ON e.id = n.event_id;

DROP TABLE notifications;
ALTER TABLE notifications_new RENAME TO notifications;

CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

COMMIT;

PRAGMA foreign_keys = ON;