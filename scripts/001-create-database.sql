-- SmartU Database Schema
-- Run this script to create the database and tables

CREATE DATABASE IF NOT EXISTS smartu_db;
USE smartu_db;

-- Users table (students and admins)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('student', 'admin', 'instructor') DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Courses table
CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL UNIQUE,
    course_name VARCHAR(255) NOT NULL,
    description TEXT,
    keywords TEXT, -- comma-separated keywords for matching
    personality_traits TEXT, -- comma-separated traits
    hobbies TEXT, -- comma-separated related hobbies
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Student feedback table
CREATE TABLE IF NOT EXISTS feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    course_id INT,
    feedback_text TEXT NOT NULL,
    sentiment ENUM('positive', 'neutral', 'negative') NULL,
    confidence_score DECIMAL(5,4) NULL,
    analyzed_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
);

-- Course recommendations table
CREATE TABLE IF NOT EXISTS recommendations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    hobbies TEXT,
    personality_traits TEXT,
    preferences TEXT,
    recommended_courses TEXT, -- JSON array of course IDs and scores
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- Insert sample courses
INSERT INTO courses (course_code, course_name, description, keywords, personality_traits, hobbies) VALUES
('BSCS', 'Bachelor of Science in Computer Science', 'Study of computation, programming, and software development', 'programming,coding,software,technology,algorithms,computers,logic,problem-solving', 'analytical,logical,creative,patient,detail-oriented', 'gaming,coding,building computers,robotics,puzzles'),
('BSIT', 'Bachelor of Science in Information Technology', 'Focus on IT infrastructure, networking, and systems', 'networking,systems,infrastructure,technology,support,hardware', 'technical,helpful,organized,patient,communicative', 'gaming,tech support,networking,gadgets,troubleshooting'),
('BSA', 'Bachelor of Science in Accountancy', 'Study of financial accounting, auditing, and taxation', 'accounting,finance,numbers,auditing,taxation,business', 'detail-oriented,analytical,organized,honest,methodical', 'math,organizing,budgeting,planning,spreadsheets'),
('BSBA', 'Bachelor of Science in Business Administration', 'Business management, marketing, and entrepreneurship', 'business,management,marketing,entrepreneurship,leadership', 'leadership,social,ambitious,creative,persuasive', 'networking,public speaking,organizing events,trading,marketing'),
('BSN', 'Bachelor of Science in Nursing', 'Healthcare, patient care, and medical sciences', 'healthcare,nursing,medicine,patient care,biology,anatomy', 'caring,empathetic,patient,resilient,communicative', 'volunteering,caregiving,health,fitness,biology'),
('BSED', 'Bachelor of Secondary Education', 'Teacher education and pedagogy', 'teaching,education,pedagogy,mentoring,curriculum', 'patient,communicative,creative,organized,inspiring', 'teaching,mentoring,reading,public speaking,helping others'),
('BSEE', 'Bachelor of Science in Electrical Engineering', 'Study of electrical systems and electronics', 'electronics,circuits,electrical,engineering,power systems', 'analytical,practical,innovative,patient,technical', 'electronics,building circuits,robotics,physics,math'),
('BSME', 'Bachelor of Science in Mechanical Engineering', 'Design and manufacturing of mechanical systems', 'mechanical,machines,design,manufacturing,physics', 'practical,creative,analytical,hands-on,problem-solving', 'building things,cars,mechanics,physics,3D modeling'),
('BSARCH', 'Bachelor of Science in Architecture', 'Building design, urban planning, and construction', 'architecture,design,buildings,construction,urban planning', 'creative,visual,detail-oriented,patient,artistic', 'drawing,designing,art,photography,3D modeling'),
('BSPSYCH', 'Bachelor of Science in Psychology', 'Study of human behavior and mental processes', 'psychology,behavior,mental health,counseling,research', 'empathetic,curious,analytical,patient,observant', 'reading,helping others,research,writing,observing people');

-- Insert default admin user (password: admin123)
INSERT INTO users (email, password, full_name, role) VALUES
('admin@smartu.edu', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin');
