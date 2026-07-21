-- Add feature_tokens column to property_inspection_speech_clubbed to support feature-aware search
ALTER TABLE property_inspection_speech_clubbed
  ADD COLUMN feature_tokens TEXT NULL;

-- Add a short prefix index to speed up LIKE-based queries (prefix length may be adjusted for your charset)
CREATE INDEX idx_feature_tokens_prefix ON property_inspection_speech_clubbed ((LEFT(feature_tokens,255)));

-- If your MySQL supports FULLTEXT and you intend to use full-text search, consider adding:
-- ALTER TABLE property_inspection_speech_clubbed ADD FULLTEXT KEY ft_feature_tokens (feature_tokens);
