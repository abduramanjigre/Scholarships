ALTER TABLE profile_saved_scholarships
    ADD COLUMN application_status ENUM(
        'Interested', 'In Progress', 'Submitted', 'Awarded', 'Not Awarded'
    ) NOT NULL DEFAULT 'Interested';
