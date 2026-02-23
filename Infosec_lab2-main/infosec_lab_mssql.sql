-- =============================================================================
--  infosec_lab  –  SQL Server (T-SQL) Schema
-- =============================================================================
USE infosec_lab;
GO

-- ── courses ──────────────────────────────────────────────────────────────────
IF OBJECT_ID('dbo.students', 'U') IS NOT NULL
    DROP TABLE dbo.students;
IF OBJECT_ID('dbo.courses',  'U') IS NOT NULL
    DROP TABLE dbo.courses;
IF OBJECT_ID('dbo.users',    'U') IS NOT NULL
    DROP TABLE dbo.users;
GO

CREATE TABLE dbo.courses (
    id          INT          NOT NULL IDENTITY(1,1) PRIMARY KEY,
    course_code NVARCHAR(20)  NOT NULL,
    course_name NVARCHAR(100) NOT NULL,
    description NVARCHAR(255) NOT NULL DEFAULT '',
    CONSTRAINT uq_course_code UNIQUE (course_code)
);
GO

INSERT INTO dbo.courses (course_code, course_name, description) VALUES
('BSIT',  'BS Information Technology',  'Bachelor of Science in Information Technology'),
('BSCS',  'BS Computer Science',        'Bachelor of Science in Computer Science'),
('BSECE', 'BS Electronics Engineering', 'Bachelor of Science in Electronics Engineering');
GO

-- ── students ─────────────────────────────────────────────────────────────────
CREATE TABLE dbo.students (
    id         INT           NOT NULL IDENTITY(1,1) PRIMARY KEY,
    student_id NVARCHAR(50)  NOT NULL,
    fullname   NVARCHAR(100) NOT NULL,
    email      NVARCHAR(100) NOT NULL,
    course_id  INT           NOT NULL,
    CONSTRAINT uq_student_id UNIQUE (student_id),
    CONSTRAINT uq_email      UNIQUE (email),
    CONSTRAINT fk_student_course FOREIGN KEY (course_id)
        REFERENCES dbo.courses (id)
        ON DELETE NO ACTION
        ON UPDATE CASCADE
);
GO

-- ── users ─────────────────────────────────────────────────────────────────────
-- password_hash stores a bcrypt hash produced by PHP password_hash().
-- Run setup.php once after import to create the admin account.
CREATE TABLE dbo.users (
    id            INT           NOT NULL IDENTITY(1,1) PRIMARY KEY,
    username      NVARCHAR(100) NOT NULL,
    password_hash NVARCHAR(255) NOT NULL,
    CONSTRAINT uq_username UNIQUE (username)
);
GO

SELECT 'Schema created successfully.' AS status;
GO
