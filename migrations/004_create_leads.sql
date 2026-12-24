CREATE TABLE IF NOT EXISTS leads (
id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, lead_uuid VARCHAR(50) NOT NULL UNIQUE,
submission_key CHAR(64) NOT NULL UNIQUE, brand_id INT UNSIGNED NULL,
name VARCHAR(150) NOT NULL, phone VARCHAR(50) NOT NULL, email VARCHAR(190) NULL, city VARCHAR(150) NULL,
budget_range VARCHAR(100) NULL, timeline VARCHAR(100) NULL, message TEXT NULL,
source_domain VARCHAR(100) NOT NULL, landing_page TEXT NULL, referrer TEXT NULL,
utm_source VARCHAR(255) NULL,
utm_medium VARCHAR(255) NULL,
utm_campaign VARCHAR(255) NULL,
utm_content VARCHAR(255) NULL,
utm_term VARCHAR(255) NULL,
gclid VARCHAR(255) NULL,
gbraid VARCHAR(255) NULL,
wbraid VARCHAR(255) NULL,
lead_score SMALLINT DEFAULT 0, lead_temperature ENUM('cold','warm','hot') DEFAULT 'cold',
lead_status VARCHAR(50) DEFAULT 'new', qualified_at DATETIME NULL, closed_at DATETIME NULL,
deal_value DECIMAL(15,2) NULL, consent_at DATETIME NULL,
created_at DATETIME DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NULL,
INDEX (brand_id), INDEX (created_at), INDEX (lead_status), INDEX (lead_temperature), INDEX (gclid),
INDEX (utm_campaign(100)), FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS visitor_attributions (
visitor_id CHAR(64) PRIMARY KEY, payload TEXT NOT NULL, created_at DATETIME NOT NULL, expires_at DATETIME NOT NULL, INDEX(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS interactions (
id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, interaction_uuid VARCHAR(50) NOT NULL UNIQUE,
brand_id INT UNSIGNED NULL, event_type VARCHAR(50) NOT NULL, page_path TEXT NULL, attribution TEXT NULL,
created_at DATETIME DEFAULT CURRENT_TIMESTAMP, INDEX(brand_id), INDEX(created_at),
FOREIGN KEY (brand_id) REFERENCES brands(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS rate_limits (
bucket CHAR(64) PRIMARY KEY, attempts INT UNSIGNED NOT NULL DEFAULT 1, expires_at BIGINT UNSIGNED NOT NULL, INDEX(expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
