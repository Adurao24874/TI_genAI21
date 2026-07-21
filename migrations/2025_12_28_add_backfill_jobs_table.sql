-- Add table to persist admin backfill job state
CREATE TABLE IF NOT EXISTS backfill_jobs (
  id VARCHAR(36) NOT NULL PRIMARY KEY,
  status VARCHAR(32) NOT NULL,
  params LONGTEXT NULL,
  result LONGTEXT NULL,
  started_at DATETIME NULL,
  finished_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
