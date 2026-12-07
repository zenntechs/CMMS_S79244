#!/bin/sh

set -eu

DB="${1:-${POSTGRES_DB:-cmms}}"

psql -v ON_ERROR_STOP=1 -v db="$DB" --username cmms --dbname "$DB" <<'EOSQL'
DO $$
DECLARE
    obj record;
    col record;
BEGIN
    FOR obj IN
        SELECT c.relname, c.relkind::text AS relkind
        FROM pg_class c
        JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE n.nspname = 'public'
          AND c.relkind IN ('r', 'p', 'v', 'm')
    LOOP
        IF obj.relkind IN ('v', 'm') THEN
            EXECUTE format('ALTER VIEW public.%I OWNER TO cmms_owner', obj.relname);
        ELSE
            EXECUTE format('ALTER TABLE public.%I OWNER TO cmms_owner', obj.relname);
        END IF;
    END LOOP;

    FOR obj IN
        SELECT c.relname
        FROM pg_class c
        JOIN pg_namespace n ON n.oid = c.relnamespace
        WHERE n.nspname = 'public'
          AND c.relkind = 'S'
    LOOP
        EXECUTE format('ALTER SEQUENCE public.%I OWNER TO cmms_owner', obj.relname);
    END LOOP;

    FOR col IN
        SELECT table_name, column_name
        FROM information_schema.columns
        WHERE table_schema = 'public'
    LOOP
        EXECUTE format('REVOKE ALL (%I) ON TABLE public.%I FROM cmms_app', col.column_name, col.table_name);
    END LOOP;
END
$$;

ALTER DATABASE :"db" OWNER TO cmms_owner;
ALTER SCHEMA public OWNER TO cmms_owner;
REVOKE ALL ON DATABASE :"db" FROM PUBLIC;
GRANT CONNECT ON DATABASE :"db" TO cmms_app, cmms_migrator;
REVOKE ALL ON SCHEMA public FROM PUBLIC;
GRANT USAGE ON SCHEMA public TO cmms_app, cmms_migrator;

REVOKE ALL ON ALL TABLES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL TABLES IN SCHEMA public FROM cmms_app;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM PUBLIC;
REVOKE ALL ON ALL SEQUENCES IN SCHEMA public FROM cmms_app;

DO $$
DECLARE
    item record;
    grants text;
BEGIN
    FOR item IN
        SELECT * FROM (VALUES
            ('assets', 'SELECT, INSERT, UPDATE'),
            ('audit_events', 'SELECT, INSERT'),
            ('maintenance_plans', 'SELECT, INSERT, UPDATE'),
            ('meter_readings', 'SELECT, INSERT'),
            ('plan_baseline_history', 'SELECT, INSERT'),
            ('sessions', 'SELECT, INSERT, UPDATE, DELETE'),
            ('spare_items', 'SELECT, INSERT, UPDATE'),
            ('spare_movements', 'SELECT, INSERT'),
            ('stock_movement_requests', 'SELECT, INSERT, UPDATE'),
            ('vessels', 'SELECT'),
            ('work_order_events', 'SELECT, INSERT'),
            ('work_orders', 'SELECT, INSERT, UPDATE')
        ) AS t(table_name, privileges)
    LOOP
        IF to_regclass(format('public.%I', item.table_name)) IS NOT NULL THEN
            grants := item.privileges;
            EXECUTE format('GRANT %s ON TABLE public.%I TO cmms_app', grants, item.table_name);
        END IF;
    END LOOP;

    IF to_regclass('public.users') IS NOT NULL THEN
        EXECUTE 'GRANT SELECT ON TABLE public.users TO cmms_app';
        EXECUTE 'GRANT UPDATE (remember_token, updated_at) ON TABLE public.users TO cmms_app';
    END IF;

    FOREACH grants IN ARRAY ARRAY['audit_events_id_seq', 'plan_baseline_history_id_seq']
    LOOP
        IF to_regclass(format('public.%I', grants)) IS NOT NULL THEN
            EXECUTE format('GRANT USAGE ON SEQUENCE public.%I TO cmms_app', grants);
        END IF;
    END LOOP;
END
$$;
EOSQL
