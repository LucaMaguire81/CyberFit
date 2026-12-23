PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS User (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    profile_photo_url VARCHAR(255),
    is_active INTEGER NOT NULL DEFAULT 1,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS PlanTier (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    classes_per_week_limit INTEGER NOT NULL DEFAULT 0,
    priority_level INTEGER NOT NULL DEFAULT 1
);

CREATE TABLE IF NOT EXISTS Member (
    user_id INTEGER PRIMARY KEY,
    plan_tier_id INTEGER NOT NULL,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE,
    FOREIGN KEY (plan_tier_id) REFERENCES PlanTier(id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS Trainer (
    user_id INTEGER PRIMARY KEY,
    bio TEXT,
    specializations TEXT,
    certifications TEXT,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Admin (
    user_id INTEGER PRIMARY KEY,
    elevated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES User(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Specialization (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE
);

CREATE TABLE IF NOT EXISTS TrainerSpecialization (
    trainer_id INTEGER NOT NULL,
    specialization_id INTEGER NOT NULL,
    PRIMARY KEY (trainer_id, specialization_id),
    FOREIGN KEY (trainer_id) REFERENCES Trainer(user_id) ON DELETE CASCADE,
    FOREIGN KEY (specialization_id) REFERENCES Specialization(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Certification (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    trainer_id INTEGER NOT NULL,
    name VARCHAR(100) NOT NULL,
    issuing_organization VARCHAR(100) NOT NULL,
    issue_date DATE NOT NULL,
    FOREIGN KEY (trainer_id) REFERENCES Trainer(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ClassCatalog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    title VARCHAR(100) NOT NULL,
    description TEXT,
    type VARCHAR(50) NOT NULL
);

CREATE TABLE IF NOT EXISTS ClassSession (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    class_catalog_id INTEGER NOT NULL,
    trainer_id INTEGER NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    max_capacity INTEGER NOT NULL DEFAULT 1,
    CHECK (end_datetime > start_datetime),
    FOREIGN KEY (class_catalog_id) REFERENCES ClassCatalog(id) ON DELETE RESTRICT,
    FOREIGN KEY (trainer_id) REFERENCES Trainer(user_id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS ClassEnrollment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    class_session_id INTEGER NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'pending' CHECK (status IN ('pending', 'confirmed', 'cancelled', 'completed')),
    enrolled_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, class_session_id),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_session_id) REFERENCES ClassSession(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS MemberFavourite (
    member_id INTEGER NOT NULL,
    class_catalog_id INTEGER NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (member_id, class_catalog_id),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_catalog_id) REFERENCES ClassCatalog(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS IndividualSession (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    trainer_id INTEGER NOT NULL,
    start_datetime DATETIME NOT NULL,
    end_datetime DATETIME NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'scheduled' CHECK (status IN ('scheduled', 'completed', 'cancelled', 'no-show')),
    CHECK (end_datetime > start_datetime),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (trainer_id) REFERENCES Trainer(user_id) ON DELETE RESTRICT
);

CREATE TABLE IF NOT EXISTS Equipment (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    current_status VARCHAR(20) NOT NULL DEFAULT 'available' CHECK (current_status IN ('available', 'in_use', 'maintenance', 'out_of_order'))
);

CREATE TABLE IF NOT EXISTS EquipmentUsageLog (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    equipment_id INTEGER NOT NULL,
    member_id INTEGER NOT NULL,
    start_time DATETIME NOT NULL,
    end_time DATETIME,
    CHECK (end_time IS NULL OR end_time > start_time),
    FOREIGN KEY (equipment_id) REFERENCES Equipment(id) ON DELETE RESTRICT,
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS Review (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    class_session_id INTEGER NOT NULL,
    rating INTEGER NOT NULL CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, class_session_id),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_session_id) REFERENCES ClassSession(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS ClassWaitlist (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    member_id INTEGER NOT NULL,
    class_session_id INTEGER NOT NULL,
    joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (member_id, class_session_id),
    FOREIGN KEY (member_id) REFERENCES Member(user_id) ON DELETE CASCADE,
    FOREIGN KEY (class_session_id) REFERENCES ClassSession(id) ON DELETE CASCADE
);
