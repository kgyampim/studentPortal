ALTER TABLE students
    ADD COLUMN admissionStatus VARCHAR(20) NOT NULL DEFAULT 'Pending' AFTER jambScore;
