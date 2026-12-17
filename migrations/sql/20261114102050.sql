-- Migration Version20261114102050
-- Generated on 2026-11-14 09:31:13 by bin/console woopie:sql:dump
--

ALTER TABLE document ADD public_links_mandatory BOOLEAN DEFAULT false NOT NULL;
ALTER TABLE document ALTER public_links_mandatory SET DEFAULT true;
