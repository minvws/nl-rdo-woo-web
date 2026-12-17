-- Migration Version20261109135133
-- Generated on 2026-11-09 12:54:37 by bin/console woopie:sql:dump
--

ALTER TABLE document DROP COLUMN document_number;
ALTER TABLE document ADD COLUMN document_number TEXT GENERATED ALWAYS AS (lower(publication_context || '-' || document_id)) STORED NOT NULL;
CREATE INDEX IDX_D8698A7628F2AE32 ON document (document_number);
CREATE UNIQUE INDEX lower_case_document_nr ON document (lower(document_number));


