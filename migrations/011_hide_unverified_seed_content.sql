-- Hides installer seed content that makes claims nobody can verify.
-- Rows are deactivated, not deleted: an admin can re-enable one in the CMS once it is backed by evidence.
-- Matches exact seed text only, so content written later by an admin is never touched.

-- Seed testimonials name brands that do not sell franchises (Mie Gacoan, Kopi Kenangan).
UPDATE testimonials SET is_active=0 WHERE name IN ('Budi Santoso','Siti Rahayu','Dimas Pratama') AND business IN ('Pemilik Kopi Kenangan Bandung','Mitra Mixue Jakarta Selatan','Owner Mie Gacoan Surabaya');

-- Seed steps promise "50+ brands", paperwork help and grand-opening marketing that the site does not provide.
UPDATE steps SET is_active=0 WHERE title IN ('Pilih Brand Impian','Konsultasi Gratis','Proses Dokumen','Grand Opening!');

-- Brand name typo: the brand is Toko Kopi Tuku (slug already correct).
UPDATE brands SET name='Toko Kopi Tuku' WHERE slug='toko-kopi-tuku' AND name='Toko Kopi Toku';
