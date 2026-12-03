UPDATE students
SET admissionStatus = 'Undecided'
WHERE admissionStatus IN ('Pending', 'Not admitted');

ALTER TABLE students
    MODIFY COLUMN admissionStatus VARCHAR(20) NOT NULL DEFAULT 'Undecided';
