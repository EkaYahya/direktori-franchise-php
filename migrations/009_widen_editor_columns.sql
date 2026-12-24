-- Widen only. Runner skips columns that already have equal or greater capacity.
ALTER TABLE brands MODIFY COLUMN whatsapp_number VARCHAR(30) NULL;
ALTER TABLE blogs MODIFY COLUMN content LONGTEXT NOT NULL;
ALTER TABLE comparisons MODIFY COLUMN intro LONGTEXT NULL;
