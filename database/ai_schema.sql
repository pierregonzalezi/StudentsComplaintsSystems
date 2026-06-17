-- ai_schema.sql
-- Adds AI-ready columns and logging to an existing complaint system database.

ALTER TABLE complaints
  ADD COLUMN classification_source ENUM('ml','manual','fallback') DEFAULT 'ml' AFTER confidence_score,
  ADD COLUMN model_version VARCHAR(50) DEFAULT NULL AFTER classification_source,
  ADD COLUMN classified_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER model_version;

CREATE TABLE complaint_classification_logs (
  id INT(11) PRIMARY KEY AUTO_INCREMENT,
  complaint_id INT(11) NULL,
  complaint_text TEXT NOT NULL,
  predicted_category VARCHAR(80) NOT NULL,
  predicted_urgency ENUM('critical','high','medium','low') NOT NULL,
  category_confidence DECIMAL(5,4) NULL,
  urgency_confidence DECIMAL(5,4) NULL,
  model_version VARCHAR(50) NOT NULL DEFAULT 'v1',
  source ENUM('ml','fallback','manual') DEFAULT 'ml',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (complaint_id) REFERENCES complaints(id) ON DELETE SET NULL
);

CREATE INDEX idx_complaints_category_urgency ON complaints (category, urgency_level);
CREATE INDEX idx_complaints_status_assigned ON complaints (status, assigned_to);
