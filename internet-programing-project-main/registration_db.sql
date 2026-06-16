

CREATE DATABASE IF NOT EXISTS registration_db
    CHARACTER SET utf8
    COLLATE utf8_general_ci;

USE registration_db;


CREATE TABLE IF NOT EXISTS students (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    student_number VARCHAR(20)  NOT NULL UNIQUE,
    name           VARCHAR(100) NOT NULL,
    email          VARCHAR(100) NOT NULL UNIQUE,
    username       VARCHAR(50)  NOT NULL UNIQUE,
    password       VARCHAR(255) NOT NULL,
    major          VARCHAR(100) NOT NULL DEFAULT '',
    year           VARCHAR(20)  NOT NULL DEFAULT ''
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS admins (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    name       VARCHAR(100) NOT NULL,
    email      VARCHAR(100) NOT NULL UNIQUE,
    username   VARCHAR(50)  NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    department VARCHAR(100) NOT NULL DEFAULT ''
) ENGINE=InnoDB;
 

CREATE TABLE IF NOT EXISTS courses (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20)  NOT NULL UNIQUE,
    title       VARCHAR(150) NOT NULL,
    description TEXT,
    credits     INT          NOT NULL DEFAULT 3,
    instructor  VARCHAR(100) NOT NULL DEFAULT '',
    department  VARCHAR(20)  NOT NULL DEFAULT '',
    capacity    INT          NOT NULL DEFAULT 30,
    enrolled    INT          NOT NULL DEFAULT 0
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS course_prerequisites (
    id                    INT AUTO_INCREMENT PRIMARY KEY,
    course_id             INT NOT NULL,
    prerequisite_course_id INT NOT NULL,
    FOREIGN KEY (course_id)              REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (prerequisite_course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE KEY unique_prereq (course_id, prerequisite_course_id)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS registrations (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    student_id        INT  NOT NULL,
    course_id         INT  NOT NULL,
    registration_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_registration (student_id, course_id)
) ENGINE=InnoDB;


CREATE TABLE IF NOT EXISTS completed_courses (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    student_id         INT         NOT NULL,
    course_id          INT         NOT NULL,
    completion_status  VARCHAR(20) NOT NULL DEFAULT 'passed',
    FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id)  REFERENCES courses(id)  ON DELETE CASCADE,
    UNIQUE KEY unique_completion (student_id, course_id)
) ENGINE=InnoDB;


INSERT IGNORE INTO students (student_number, name, email, username, password, major, year) VALUES
('S001', 'Sara Ahmed',   'sara@university.edu',  'student', 'student123', 'Computer Science', '3rd Year'),
('S002', 'John Khalil',  'john@university.edu',  'john',    'john123',    'Information Tech',  '2nd Year'),
('S003', 'Lina Nasser',  'lina@university.edu',  'lina',    'lina123',    'Computer Science', '4th Year');

INSERT IGNORE INTO admins (name, email, username, password, department) VALUES
('Dr. Omar Hasan', 'omar@university.edu', 'admin', 'admin123', "Registrar's Office");

INSERT IGNORE INTO courses (course_code, title, credits, instructor, department, capacity, enrolled) VALUES
('CS101',   'Introduction to Programming',  3, 'Dr. Ali Nasser',    'CS',   30, 24),
('CS201',   'Data Structures & Algorithms', 3, 'Dr. Hana Yousef',   'CS',   25, 25),
('CS301',   'Database Systems',             3, 'Dr. Rami Saleh',    'CS',   30, 18),
('CS302',   'Operating Systems',            3, 'Dr. Layla Ibrahim', 'CS',   28, 20),
('CS401',   'Software Engineering',         3, 'Dr. Samir Haddad',  'CS',   25, 15),
('IT101',   'Computer Networks',            3, 'Dr. Nour Khalid',   'IT',   30, 22),
('IT201',   'Network Security',             3, 'Dr. Faris Mansour', 'IT',   20, 12),
('MATH101', 'Calculus I',                   4, 'Dr. Yasmin Jaber',  'MATH', 40, 35),
('MATH201', 'Linear Algebra',               3, 'Dr. Basel Qasem',   'MATH', 35, 28),
('ENG101',  'Technical Writing',            2, 'Dr. Maya Issa',     'ENG',  30, 20),
('CS202',   'Object-Oriented Programming',  3, 'Dr. Tamer Ziad',    'CS',   28, 16),
('CS403',   'Artificial Intelligence',      3, 'Dr. Reem Nabulsi',  'CS',   20, 10);


INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS201' AND p.course_code = 'CS101';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS301' AND p.course_code = 'CS201';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS302' AND p.course_code = 'CS201';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS401' AND p.course_code = 'CS301';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'IT201' AND p.course_code = 'IT101';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'MATH201' AND p.course_code = 'MATH101';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS202' AND p.course_code = 'CS101';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS403' AND p.course_code = 'CS301';

INSERT IGNORE INTO course_prerequisites (course_id, prerequisite_course_id)
SELECT c.id, p.id FROM courses c, courses p
WHERE c.course_code = 'CS403' AND p.course_code = 'MATH201';

INSERT IGNORE INTO registrations (student_id, course_id)
SELECT s.id, c.id FROM students s, courses c
WHERE s.username = 'student' AND c.course_code = 'CS101';

INSERT IGNORE INTO registrations (student_id, course_id)
SELECT s.id, c.id FROM students s, courses c
WHERE s.username = 'student' AND c.course_code = 'MATH101';

INSERT IGNORE INTO completed_courses (student_id, course_id, completion_status)
SELECT s.id, c.id, 'passed' FROM students s, courses c
WHERE s.username = 'student' AND c.course_code IN ('CS101', 'MATH101');
