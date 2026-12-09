CREATE TABLE attendance (
    user_id        INTEGER NOT NULL REFERENCES users(id),
    event_id       INTEGER NOT NULL REFERENCES events(id),
    registered_at  TEXT NOT NULL,
    UNIQUE (user_id, event_id)                           -- no duplicate RSVPs
);

CREATE TABLE clubs (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    name         TEXT NOT NULL UNIQUE COLLATE NOCASE,   -- unique ignoring upper/lower case (US12)
    description  TEXT NOT NULL,
    tags         TEXT NOT NULL DEFAULT '',
    leader_id    INTEGER NOT NULL REFERENCES users(id),
    created_at   TEXT NOT NULL
);

CREATE TABLE events (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    club_id     INTEGER NOT NULL REFERENCES clubs(id),
    title       TEXT NOT NULL,
    starts_at   TEXT NOT NULL,
    location    TEXT NOT NULL,
    capacity    INTEGER CHECK (capacity IS NULL OR capacity > 0),   -- NULL = no limit
    created_by  INTEGER NOT NULL REFERENCES users(id)
);

CREATE TABLE forum_posts (
                             id          INTEGER PRIMARY KEY AUTOINCREMENT,
                             club_id     INTEGER NOT NULL REFERENCES clubs(id),
                             user_id     INTEGER NOT NULL REFERENCES users(id),     -- who wrote it
                             category    TEXT NOT NULL CHECK (category IN ('General discussion', 'Advice & tips', 'Questions', 'Club ideas')),
                             title       TEXT NOT NULL CHECK (length(title) BETWEEN 1 AND 150),
                             body        TEXT NOT NULL CHECK (length(body) BETWEEN 1 AND 5000),
                             created_at  TEXT NOT NULL                                -- UTC, like every other table
);

CREATE TABLE forum_replies (
                               id          INTEGER PRIMARY KEY AUTOINCREMENT,
                               post_id     INTEGER NOT NULL REFERENCES forum_posts(id),
                               user_id     INTEGER NOT NULL REFERENCES users(id),
                               body        TEXT NOT NULL CHECK (length(body) BETWEEN 1 AND 2000),
                               created_at  TEXT NOT NULL
);

CREATE TABLE interests (
                                         id         INTEGER PRIMARY KEY AUTOINCREMENT,
                                         name       TEXT NOT NULL UNIQUE COLLATE NOCASE,
                                         created_by INTEGER,                                   -- NULL for the starter interests
                                         created_at TEXT NOT NULL DEFAULT (datetime('now')),
                                         FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE memberships (
    user_id    INTEGER NOT NULL REFERENCES users(id),
    club_id    INTEGER NOT NULL REFERENCES clubs(id),
    joined_at  TEXT NOT NULL,
    UNIQUE (user_id, club_id)                            -- nobody can join twice
);

CREATE TABLE messages (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    club_id     INTEGER NOT NULL REFERENCES clubs(id),
    user_id     INTEGER NOT NULL REFERENCES users(id),
    body        TEXT NOT NULL CHECK (length(body) BETWEEN 1 AND 1000),
    created_at  TEXT NOT NULL
, expires_at TEXT);

CREATE TABLE "notifications" (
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

CREATE TABLE users (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    name        TEXT NOT NULL,
    email       TEXT NOT NULL UNIQUE,
    department  TEXT NOT NULL,
    interests   TEXT NOT NULL DEFAULT '',
    created_at  TEXT NOT NULL
, location TEXT, vibe_tags TEXT, profile_picture TEXT, disappearing TEXT);

CREATE INDEX idx_attendance_event ON attendance(event_id);

CREATE INDEX idx_events_club ON events(club_id);

CREATE INDEX idx_forum_posts_club ON forum_posts(club_id);

CREATE INDEX idx_forum_replies_post ON forum_replies(post_id);

CREATE INDEX idx_memberships_club ON memberships(club_id);

CREATE INDEX idx_messages_club ON messages(club_id);

CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);

CREATE TABLE club_photos (
                             id           INTEGER PRIMARY KEY AUTOINCREMENT,
                             club_id      INTEGER NOT NULL REFERENCES clubs(id),
                             file_path    TEXT NOT NULL,
                             caption      TEXT NOT NULL DEFAULT '',
                             uploaded_by  INTEGER NOT NULL REFERENCES users(id),
                             uploaded_at  TEXT NOT NULL,
                             post_id      INTEGER REFERENCES forum_posts(id)   -- NULL = gallery upload, otherwise the forum post it belongs to
);