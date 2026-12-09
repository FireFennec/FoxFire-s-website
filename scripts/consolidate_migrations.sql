BEGIN;

LOCK TABLE doctrine_migration_versions IN ACCESS EXCLUSIVE MODE;

DO $$
DECLARE
expected_versions TEXT[] := ARRAY[
        '20261020233408',
        '20261025124855',
        '20261025235517',
        '20261026010811',
        '20261026011020',
        '20261110234102',
        '20261112233450',
        '20261113235738',
        '20261118024841',
        '20261119002434',
        '20261124001539',
        '20261124002459',
        '20261126000322',
        '20261201005136',
        '20261203234152',
        '20261204012311',
        '20261204023044',
        '20261204121248',
        '20261204123421',
        '20261208001703',
        '20261208011309'
    ];

    actual_versions TEXT[];
BEGIN
SELECT array_agg(version::TEXT ORDER BY version)
INTO actual_versions
FROM doctrine_migration_versions;

IF actual_versions IS DISTINCT FROM ARRAY(
        SELECT 'DoctrineMigrations' || chr(92) || 'Version' || v
        FROM unnest(expected_versions) AS v
        ORDER BY v
    ) THEN
        RAISE EXCEPTION 'Unexpected migration history. Consolidation aborted.';
END IF;

DELETE FROM doctrine_migration_versions;

INSERT INTO doctrine_migration_versions (
    version,
    executed_at,
    execution_time
)
SELECT
    'DoctrineMigrations' || chr(92) || 'Version' || v,
    CURRENT_TIMESTAMP,
    0
FROM unnest(ARRAY[
            '20261209063735',
            '20261209063736',
            '20261209063737',
            '20261209063738',
            '20261209063739'
                ]) AS v;
END;
$$;

COMMIT;
