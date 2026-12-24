ALTER TABLE brands ADD UNIQUE INDEX brands_slug_unique (slug);
ALTER TABLE brands ADD INDEX brands_public (is_active, is_indexable, category_id);
ALTER TABLE brands ADD INDEX brands_investment (is_active, investment_min, investment_max);
ALTER TABLE blogs ADD INDEX blogs_public (is_active, is_indexable, created_at);
ALTER TABLE blogs ADD INDEX blogs_brand (brand_id);
ALTER TABLE blogs ADD INDEX blogs_category (category_id);
