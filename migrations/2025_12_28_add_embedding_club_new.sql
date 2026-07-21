-- Migration: Add embedding_club_new column to property_inspection_speech_clubbed
-- Adds a LONGTEXT column to store regenerated/translated 512-d embeddings as JSON
-- Idempotent: uses IF NOT EXISTS to avoid errors on repeated runs

ALTER TABLE property_inspection_speech_clubbed
  ADD COLUMN IF NOT EXISTS embedding_club_new LONGTEXT NULL AFTER embedding_club;

-- Optionally, you can add an index for last_embedding_update or embedding presence queries
-- ALTER TABLE property_inspection_speech_clubbed ADD INDEX idx_embedding_club_new_present ((embedding_club_new IS NOT NULL));
