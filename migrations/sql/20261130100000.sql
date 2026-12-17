-- Migration Version20261130100000
-- Generated on 2026-12-08 13:55:58 by bin/console woopie:sql:dump
--

    UPDATE "user" SET roles = REPLACE(roles::text, '"ROLE_SUPER_ADMIN"', '"ROLE_TENANT_ADMIN"')::jsonb WHERE roles @> '["ROLE_SUPER_ADMIN"]';


