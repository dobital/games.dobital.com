-- Sprache des Kontos für E-Mails, die nicht aus einem Seitenaufruf des Spielers entstehen (Newsletter)
ALTER TABLE users ADD COLUMN lang CHAR(2) CHARACTER SET ascii NOT NULL DEFAULT 'de' AFTER newsletter
