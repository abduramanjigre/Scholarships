-- Save scholarships separately for each child profile.
-- A parent can only save scholarships for profiles they own.

CREATE TABLE IF NOT EXISTS profile_saved_scholarships (
    profile_saved_id INT AUTO_INCREMENT PRIMARY KEY,
    profile_id INT NOT NULL,
    scholarship_id INT NOT NULL,
    saved_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (profile_id)
        REFERENCES student_profiles(profile_id)
        ON DELETE CASCADE,

    FOREIGN KEY (scholarship_id)
        REFERENCES scholarships(scholarship_id)
        ON DELETE CASCADE,

    UNIQUE KEY uq_profile_saved_scholarship
        (profile_id, scholarship_id),

    INDEX idx_profile_saved_profile (profile_id),
    INDEX idx_profile_saved_scholarship (scholarship_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
