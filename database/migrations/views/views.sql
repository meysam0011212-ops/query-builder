-- View: vw_users
-- Purpose: List of all users with their details, including username, name, email, and mobile number.
-- Columns: id, uuid, identity, created_at, username, name, email, mobile_number
-- Sources: sports_stack_stage
CREATE OR REPLACE VIEW vw_users AS SELECT acs.id,
       acs.uuid,
       acs.identity,
       acs.created_at,
       COALESCE(
           cu.username,
           ou.username,
           r.username
       ) AS username,
       COALESCE(
           cu.name,
           CONCAT(c.first_name, ' ', c.last_name),
           ou.name,
           p.full_name,
           r.name
       ) AS name,
       COALESCE(
           cu.email,
           c.email,
           ou.email,
           p.email,
           r.email
       ) AS email,
       COALESCE(
           cu.mobile_number,
           c.mobile_number,
           ou.mobile_number,
           r.mobile_number
       ) AS mobile_number
FROM sports_stack_stage.account_spaces acs
         LEFT JOIN sports_stack_stage.club_users cu
                   ON acs.authenticatable_type = 'App\\Domains\\Club\\Data\\Models\\ClubUser'
                       AND acs.authenticatable_id = cu.id AND cu.deleted_at IS NULL
         LEFT JOIN sports_stack_stage.coaches c ON acs.authenticatable_type = 'App\\Domains\\Coach\\Data\\Models\\Coach'
    AND acs.authenticatable_id = c.id AND c.deleted_at IS NULL
         LEFT JOIN sports_stack_stage.organizer_users ou
                   ON acs.authenticatable_type = 'App\\Domains\\Organizer\\Models\\OrganizerUser'
                       AND acs.authenticatable_id = ou.id AND ou.deleted_at IS NULL
         LEFT JOIN sports_stack_stage.parents p
                   ON acs.authenticatable_type = 'App\\Domains\\Parent\\Data\\Models\\ParentModel'
                       AND acs.authenticatable_id = p.id AND p.deleted_at IS NULL
         LEFT JOIN sports_stack_stage.referees r
                   ON acs.authenticatable_type = 'App\\Domains\\Referee\\Data\\Models\\Referee'
                       AND acs.authenticatable_id = r.id AND r.deleted_at IS NULL
WHERE acs.deleted_at IS NULL;



-- View: vw_player_teams
-- Purpose: List of all players with their team names and the number of teams they belong to
-- Columns: player_id, player_name, player_number, player_position, team_count, team_names
-- Sources: sr_account, sr_operator_prod
CREATE OR REPLACE VIEW vw_player_teams AS SELECT
  p.id AS player_id,
  CONCAT(p.first_name, ' ',  p.last_name) AS player_name,
  pt.number AS player_number,
  ps.`name` AS player_position,
  COUNT(t.id) AS team_count,
  GROUP_CONCAT(t.name, ' ') as team_names
FROM
  sr_operator_prod.players p
      INNER JOIN sr_operator_prod.player_team pt ON pt.player_id = p.id
      INNER JOIN sr_operator_prod.teams t ON t.id = pt.team_id AND t.deleted_at IS NULL
      LEFT JOIN sr_operator_prod.positions ps ON ps.id = pt.position_id
WHERE p.deleted_at IS NULL
GROUP BY p.id, player_name, player_number, player_position
ORDER BY player_id DESC;



-- View: vw_personal_accounts
-- Purpose: List of all personal accounts with their details, including organization name, user details, assigned player, and account holder information.
-- Columns: organization_name, id, full_name, email, phone, created_at, assigned_player, holder_full_name, holder_email, holder_phone
-- Sources: sr_account, sr_operator
CREATE OR REPLACE VIEW vw_personal_accounts AS SELECT
   o.NAME AS organization_name,
   u.id,
   CONCAT( u.first_name, ' ', u.last_name ) AS full_name,
   u.email,
   u.phone,
   u.created_at,
   CONCAT( p.first_name, ' ', p.last_name ) AS assigned_player,
   CONCAT( u2.first_name, ' ', u2.last_name )  AS holder_full_name,
   u2.email AS holder_email,
   u2.phone AS holder_phone
FROM
   sr_account.users u
       LEFT JOIN sr_account.sr_organizations o ON o.id = u.organization_id
       LEFT JOIN sr_account.business_types bt ON bt.id = o.organization_type_id
       LEFT JOIN sr_operator_prod.players p ON p.sr_account_user_id = u.id
       LEFT JOIN sr_account.organization_account_holders oah ON oah.holder_user_id = u.id AND oah.deleted_at IS NULL
       LEFT JOIN sr_account.users u2 ON u2.id = oah.owner_user_id
WHERE
   o.organization_type_id = 6
 AND u.deleted_at IS NULL;



-- View: vw_personal_accounts2
-- Purpose: List of all personal accounts with aggregated holder information
-- Columns: organization_name, id, full_name, email, phone, created_at, assigned_player, count_holders, holder_full_names, holder_emails
-- Sources: sr_account, sr_operator
CREATE OR REPLACE VIEW vw_personal_accounts2 AS SELECT
     o.NAME AS organization_name,
     u.id,
     CONCAT( u.first_name, ' ', u.last_name ) AS full_name,
     u.email,
     u.phone,
     u.created_at,
     CONCAT( p.first_name, ' ', p.last_name ) AS assigned_player,
     count(u2.id) AS count_holders,
     GROUP_CONCAT(CONCAT( u2.first_name, ' ', u2.last_name ))  AS holder_full_names,
     GROUP_CONCAT(u2.email) AS holder_emails
 FROM
     sr_account.users u
         LEFT JOIN sr_account.sr_organizations o ON o.id = u.organization_id
         LEFT JOIN sr_account.business_types bt ON bt.id = o.organization_type_id
         LEFT JOIN sr_operator_prod.players p ON p.sr_account_user_id = u.id
         LEFT JOIN sr_account.organization_account_holders oah ON oah.holder_user_id = u.id AND oah.deleted_at IS NULL
         LEFT JOIN sr_account.users u2 ON u2.id = oah.owner_user_id
 WHERE
     o.organization_type_id = 6
   AND u.deleted_at IS NULL
 GROUP BY u.id, email, u.phone, full_name, u.created_at, organization_name, assigned_player;



-- View: vw_biz_accounts
-- Purpose: List of all business accounts with their details and aggregated holder information.
-- Columns: account_type, organization_name, id, full_name, email, phone, created_at, assigned_player
-- Sources: sr_account, sr_operator
CREATE OR REPLACE VIEW vw_biz_accounts AS SELECT
    bt.name AS account_type,
    o.name AS organization_name,
    u.id,
    CONCAT( u.first_name, ' ', u.last_name ) AS full_name,
    u.email,
    u.phone,
    u.created_at,
    CONCAT(p.first_name, ' ', p.last_name) AS assigned_player
FROM sr_account.users AS u
         LEFT JOIN sr_account.sr_organizations AS o
                   ON o.id = u.organization_id
         LEFT JOIN sr_account.business_types AS bt
                   ON bt.id = o.organization_type_id
         LEFT JOIN sr_operator_prod.players AS p
                   ON p.sr_account_user_id = u.id
WHERE
    o.organization_type_id <> 6
  AND u.deleted_at IS NULL;



-- View: vw_organization_teams
-- Purpose: List of all organization and their teams with their details
-- Columns: id, name, team_name, team_sex, age_group
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_organization_teams AS SELECT
    o.id,
    o.`name`,
    t.name AS team_name,
    t.sex AS team_sex,
    ag.`name` AS age_group
FROM
    sr_operator.organizations o
        INNER JOIN sr_operator.teams t ON t.organization_id = o.id AND t.deleted_at IS NULL
        LEFT JOIN sr_operator.age_groups ag ON ag.id = t.age_group_id AND ag.deleted_at IS NULL
WHERE o.deleted_at IS NULL;



-- View: vw_events_without_highlights
-- Purpose: List of all events that do not have any highlights associated with them
-- Columns: id, title
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_events_without_highlights AS SELECT
    e.id,
    e.title
FROM
    `sr_operator_prod`.events e
WHERE
    e.deleted_at IS NULL
  AND EXISTS (
    SELECT 1
    FROM `sr_operator_prod`.`event_sections` es
    WHERE es.event_id = e.id
      AND es.deleted_at IS NULL
)
  AND NOT EXISTS (
    SELECT 1
    FROM `sr_operator_prod`.`event_sections` es
             JOIN `sr_operator_prod`.`highlights` h ON h.event_section_id = es.id
             JOIN `sr_operator_prod`.`highlight_details` hd ON hd.highlight_id = h.id
    WHERE es.event_id = e.id
      AND es.deleted_at IS NULL
      AND h.deleted_at IS NULL
);



-- View: vw_events_without_sections_and_highlights
-- Purpose: List of all events that do not have any sections or highlights associated with them
-- Columns: id, title
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_events_without_sections_and_highlights AS SELECT
   e.id,
   e.title
FROM
   `sr_operator_prod`.events e
WHERE
   e.deleted_at IS NULL
 AND NOT EXISTS (
   SELECT 1
   FROM `sr_operator_prod`.`event_sections` es
   WHERE es.event_id = e.id
     AND es.deleted_at IS NULL
)
 AND NOT EXISTS (
   SELECT 1
   FROM `sr_operator_prod`.`event_sections` es
            JOIN `sr_operator_prod`.`highlights` h ON h.event_section_id = es.id
            JOIN `sr_operator_prod`.`highlight_details` hd ON hd.highlight_id = h.id
   WHERE es.event_id = e.id
     AND es.deleted_at IS NULL
     AND h.deleted_at IS NULL
);

-- View: vw_event_players
-- Purpose: List of all events with their associated players
-- Columns: id, title, date, player_id, player_name, position_name, player_number
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_event_players AS SELECT
   e.id,
   e.title,
   e.`date`,
   p.id AS player_id,
   CONCAT(p.first_name, ' ', p.last_name) as player_name,
   ps.`name` AS position_name,
   ep.number AS player_number
FROM
   sr_operator_prod.`events` e
       INNER JOIN sr_operator_prod.event_players ep ON ep.event_id = e.id
       LEFT JOIN sr_operator_prod.players p ON p.id = ep.player_id AND p.deleted_at IS NULL
       LEFT JOIN sr_operator_prod.positions ps ON ps.id = ep.position_id
WHERE
   e.deleted_at IS NULL
ORDER BY e.id DESC;



-- View: vw_competition_teams_players
-- Purpose: List of all competition types with their associated teams and players
-- Columns: id, name, team_id, team_name, player_first_name, player_last_name
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_competition_teams_players AS SELECT
    ct.id,
    ct.name,
    ep.team_id,
    t.name as team_name,
    p.first_name as player_first_name,
    p.last_name as player_last_name

FROM
    `sr_operator_prod`.competition_types ct
        LEFT JOIN `sr_operator_prod`.`events` e ON e.competition_type_id = ct.id
        INNER JOIN `sr_operator_prod`.`event_players` ep ON ep.event_id = e.id
        LEFT JOIN `sr_operator_prod`.`teams` t ON t.id = ep.team_id
        LEFT JOIN `sr_operator_prod`.`players` p ON p.id = ep.player_id
WHERE
    ct.deleted_at IS NULL AND e.deleted_at IS NULL
GROUP BY ep.event_id, ep.team_id, ct.id, ct.name, team_name, player_first_name, player_last_name;



-- View: vw_competition_teams
-- Purpose: List of all competition types with their associated teams
-- Columns: id, name, team_name
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_competition_teams AS SELECT
    ct.id,
    ct.NAME,
    t.NAME AS team_name
FROM
    `sr_operator_prod`.`competition_types` ct
        LEFT JOIN `sr_operator_prod`.`events` e ON e.competition_type_id = ct.id
        AND e.deleted_at IS NULL LEFT JOIN `sr_operator_prod`.`teams` t ON t.id IN ( e.home_team_id, e.away_team_id )
WHERE
    ct.deleted_at IS NULL;



-- View: vw_competition_moments
-- Purpose: List of all competition types with the count of moments associated with them
-- Columns: id, name, moments_count
-- Sources: sr_operator
CREATE OR REPLACE VIEW vw_competition_moments AS SELECT
     ct.id,
     ct.name,
     count(h.id) as moments_count
 FROM
     `sr_operator_prod`.`competition_types` ct
         LEFT JOIN `sr_operator_prod`.`events` e ON e.competition_type_id = ct.id AND e.deleted_at IS NULL
         LEFT JOIN `sr_operator_prod`.`event_sections` es ON es.event_id = e.id AND es.deleted_at IS NULL
         LEFT JOIN `sr_operator_prod`.`highlights` h ON h.event_section_id = es.id AND h.deleted_at IS NULL
 GROUP BY 	ct.id, ct.NAME;


-- View: vw_invoices
-- Purpose: List of all invoices
-- Columns: id, status, amount, created_at, updated_at, is_cloned, currency_name, gateway, ref_id, label, vat_amount, email, full_name
-- Sources: sr_mc_shop
CREATE OR REPLACE VIEW vw_invoices AS SELECT
  i.id,
  i.`status`,
  i.amount,
  i.created_at,
  i.updated_at,
  i.is_cloned,
  i.currency_name,
  i.payment_gateway_name as gateway,
  i.payment_reference_id as ref_id,
  i.label,
  i.vat_amount,
  i.email,
  i.full_name
FROM
  sr_mc_shop.invoices i
WHERE deleted_at IS NULL AND payment_reference_id IS NOT NULL
ORDER BY id DESC;


-- View: vw_invoices_with_services
-- Purpose: List of all invoices with their associated services
-- Columns: id, service_names, status, amount, created_at, updated_at, is_cloned, currency_name, gateway, ref_id, label, vat_amount, email, full_name
-- Sources: sr_mc_shop
CREATE OR REPLACE VIEW vw_invoices_with_services AS SELECT
    i.id,
    GROUP_CONCAT(s.`name` SEPARATOR ', ') AS service_names,
    i.`status`,
    i.amount,
    i.created_at,
    i.updated_at,
    i.is_cloned,
    i.currency_name,
    i.payment_gateway_name as gateway,
    i.payment_reference_id as ref_id,
    i.label,
    i.vat_amount,
    i.email,
    i.full_name
FROM
    sr_mc_shop.invoices i
        LEFT JOIN sr_mc_shop.invoice_details id ON id.invoice_id = i.id AND id.deleted_at IS NULL
        LEFT JOIN sr_mc_shop.invoice_detail_services ids ON ids.invoice_detail_id = id.id
        LEFT JOIN sr_mc_shop.services s ON s.id = ids.service_id AND s.deleted_at IS NULL
WHERE i.deleted_at IS NULL AND payment_reference_id IS NOT NULL
GROUP BY
    i.id, i.`status`,
    i.amount,
    i.created_at,
    i.updated_at,
    i.is_cloned,
    i.currency_name,
    i.payment_gateway_name,
    i.payment_reference_id,
    i.label,
    i.vat_amount,
    i.email,
    i.full_name
ORDER BY id DESC;



-- View: vw_paid_invoices_with_events_without_highlights
-- Purpose: List of all paid invoices with their associated events that have sections but no highlights with details
-- Columns: invoice_id, invoice_uuid, fixture_id, fixture_uuid, event_id, event_title, service_names, status, amount, created_at, updated_at, is_cloned, currency_name, payment_gateway_name, payment_reference_id, label, vat_amount, email, full_name
-- Sources: sr_mc_shop, sr_operator_prod
CREATE OR REPLACE VIEW vw_paid_invoices_with_events_without_highlights AS SELECT
  i.id              AS invoice_id,
  i.uuid AS invoice_uuid,
  idt.fixture_id,
  f.uuid AS fixture_uuid,
  e.id              AS event_id,
  e.title           AS event_title,
  GROUP_CONCAT(s.`name` SEPARATOR ', ') AS service_names,
  i.`status`, i.amount, i.created_at, i.updated_at, i.is_cloned,
  i.currency_name, i.payment_gateway_name, i.payment_reference_id,
  i.label, i.vat_amount, i.email, i.full_name
FROM shop.invoices i
       JOIN shop.invoice_details idt
            ON idt.invoice_id = i.id AND idt.deleted_at IS NULL
       JOIN shop.invoice_detail_services ids
            ON ids.invoice_detail_id = idt.id
       LEFT JOIN shop.services s
                 ON s.id = ids.service_id AND s.deleted_at IS NULL
       LEFT JOIN shop.fixtures f
                 ON f.id = idt.fixture_id
-- fixture_id  ->  event_id  (via model_sources on the sr_operator_prod gateway)
       JOIN shop.model_sources ms
            ON ms.gateway_app_id  = '3c4b4488-2e0a-4a6e-a839-36d5b3902927'
                AND ms.sourceable_type = 'App\\Models\\Fixture'
                AND ms.sourceable_id   = idt.fixture_id
       JOIN sr_operator_prod.events e
            ON e.id = ms.app_source_id AND e.deleted_at IS NULL
WHERE i.deleted_at IS NULL
AND i.payment_reference_id IS NOT NULL
AND i.payment_reference_id LIKE 'PAY%'

-- event has sections but no highlight with details
AND EXISTS (
  SELECT 1 FROM sr_operator_prod.event_sections es
  WHERE es.event_id = e.id AND es.deleted_at IS NULL
)
AND NOT EXISTS (
  SELECT 1 FROM sr_operator_prod.event_sections es
                    JOIN sr_operator_prod.highlights h  ON h.event_section_id = es.id
                    JOIN sr_operator_prod.highlight_details hd ON hd.highlight_id = h.id
  WHERE es.event_id = e.id
    AND es.deleted_at IS NULL
    AND h.deleted_at  IS NULL
)
GROUP BY i.id, idt.fixture_id, e.id, e.title,
       i.`status`, i.amount, i.created_at, i.updated_at, i.is_cloned,
       i.currency_name, i.payment_gateway_name, i.payment_reference_id,
       i.label, i.vat_amount, i.email, i.full_name
ORDER BY i.id DESC;



-- View: vw_invoices_with_events_without_highlights_and_invalid_section_links
-- Purpose: List of all invoices with their associated events that have sections but no highlights with details, filtered for specific events
-- Columns: invoice_id, invoice_uuid, fixture_id, fixture_uuid, event_id, event_title, event_section_type, video_url, service_names, status, amount, created_at, updated_at, is_cloned, currency_name, payment_gateway_name, payment_reference_id, label, vat_amount, email, full_name
-- Sources: sr_mc_shop, sr_operator_prod
CREATE OR REPLACE VIEW vw_invoices_with_events_without_highlights_and_invalid_section_links AS SELECT
  i.id AS invoice_id,
  i.uuid AS invoice_uuid,
  idt.fixture_id,
  f.uuid AS fixture_uuid,
  e.id AS event_id,
  e.title AS event_title,
  st.name AS event_section_type,
  es.video_url,
  GROUP_CONCAT( s.`name` SEPARATOR ', ' ) AS service_names,
  i.`status`,
  i.amount,
  i.created_at,
  i.updated_at,
  i.is_cloned,
  i.currency_name,
  i.payment_gateway_name,
  i.payment_reference_id,
  i.label,
  i.vat_amount,
  i.email,
  i.full_name
FROM
  shop.invoices i
      JOIN shop.invoice_details idt ON idt.invoice_id = i.id
      AND idt.deleted_at
                                           IS NULL JOIN shop.invoice_detail_services ids ON ids.invoice_detail_id = idt.id
      LEFT JOIN shop.services s ON s.id = ids.service_id
      AND s.deleted_at
                                       IS NULL LEFT JOIN shop.fixtures f ON f.id = idt.fixture_id -- fixture_id  ->  event_id  (via model_sources on the sr_operator_prod gateway)
      JOIN shop.model_sources ms ON ms.gateway_app_id = '3c4b4488-2e0a-4a6e-a839-36d5b3902927'
      AND ms.sourceable_type = 'App\\Models\\Fixture'
      AND ms.sourceable_id = idt.fixture_id
      JOIN sr_operator_prod.events e ON e.id = ms.app_source_id
      AND e.deleted_at IS NULL
      JOIN sr_operator_prod.event_sections es ON es.event_id = e.id
      AND es.deleted_at IS NULL
      JOIN sr_operator_prod.section_types st ON st.id = es.section_type_id
WHERE
  i.deleted_at IS NULL
AND i.payment_reference_id IS NOT NULL
AND i.payment_reference_id LIKE 'PAY%'
AND es.video_url NOT LIKE 'https://cdn-prod.smartrunners.ai%'
AND es.video_url NOT LIKE 'https://content-us-1.you.pixellot.tv%'
AND es.video_url NOT LIKE 'https://d24ual8ei6p7z.cloudfront.net%'
GROUP BY
  i.id,
  idt.fixture_id,
  e.id,
  e.title,
  st.`name`,
  es.video_url,
  i.`status`,
  i.amount,
  i.created_at,
  i.updated_at,
  i.is_cloned,
  i.currency_name,
  i.payment_gateway_name,
  i.payment_reference_id,
  i.label,
  i.vat_amount,
  i.email,
  i.full_name
ORDER BY
  i.id DESC;



-- View: vw_events_with_invalid_section_links
-- Purpose: List of all events that have sections with invalid links
-- Columns: id, title, section_id, section_title, section_link
-- Sources: sr_operator_prod
CREATE OR REPLACE VIEW vw_events_with_invalid_section_links AS SELECT
   es.event_id,
   e.title,
   es.id AS event_section_id,
   st.name AS event_section_type,
   es.video_url
FROM
   sr_operator_prod.`events` e
       LEFT JOIN sr_operator_prod.event_sections es ON es.event_id = e.id AND es.deleted_at IS NULL
       LEFT JOIN sr_operator_prod.section_types st ON st.id = es.section_type_id
WHERE
   e.deleted_at IS NULL
 AND video_url NOT LIKE 'https://cdn-prod.smartrunners.ai%'
 AND video_url NOT LIKE 'https://content-us-1.you.pixellot.tv%'
 AND video_url NOT LIKE 'https://d24ual8ei6p7z.cloudfront.net%';
ORDER BY e.id DESC



-- View: vw_sportstack_players_with_team_org_competition
-- Purpose: List of all players with Team, Organization, and Competition
-- Columns: player_id, first_name, last_name, emirates_id, passport_number, date_of_birth, is_verified, gender_name, organizer_name, created_at, updated_at
-- Sources: sportstack_prod
CREATE OR REPLACE VIEW vw_sportstack_players_with_team_org_competition AS SELECT
  pt.player_id,
  p.first_name,
  p.last_name,
  p.emirates_id,
  p.passport_number,
  p.date_of_birth,
  p.is_verified,
  g.`name` AS gender_name,
  o.`name` AS organizer_name,
  p.created_at,
  p.updated_at
FROM
  sportstack_prod.players p
      LEFT JOIN sportstack_prod.player_teams pt ON pt.player_id = p.id AND pt.deleted_at IS NULL
      LEFT JOIN sportstack_prod.teams t ON t.id = pt.team_id AND t.deleted_at IS NULL  -- ← fixed here
      LEFT JOIN sportstack_prod.genders g ON g.id = p.gender_id AND g.deleted_at IS NULL
      LEFT JOIN sportstack_prod.organizers o ON o.id = p.organizer_id AND o.deleted_at IS NULL
WHERE
  p.deleted_at IS NULL;



-- View: vw_sportstack_competition_fixtures_with_sr_account_users_aggr
-- Purpose: List of all competitions with aggregated counts of fixtures, players, and players that exist in the sr_operator_prod and sr_account_prod databases
-- Columns: competition_id, competition_name, season_start, season_end, fixtures_count, players_count, players_in_operator_count, players_with_account_user_count
-- Sources: sportstack_prod, sr_operator_prod, sr_account_prod
CREATE OR REPLACE VIEW vw_sportstack_competition_fixtures_with_sr_account_users_aggr AS
SELECT
    c.id AS competition_id,
    c.name AS competition_name,
    c.season_start,
    c.season_end,
    (SELECT COUNT(*)
     FROM sportstack_prod.fixtures f
     WHERE f.competition_id = c.id
       AND f.deleted_at IS NULL) AS fixtures_count,
    (SELECT COUNT(DISTINCT pc.player_id)
     FROM sportstack_prod.player_competitions pc
              INNER JOIN sportstack_prod.players p ON p.id = pc.player_id AND p.deleted_at IS NULL
     WHERE pc.competition_id = c.id
       AND pc.deleted_at IS NULL) AS players_count,
    -- players of this competition that also exist in sr_operator_prod
    (SELECT COUNT(DISTINCT pc.player_id)
     FROM sportstack_prod.player_competitions pc
              INNER JOIN sportstack_prod.players p ON p.id = pc.player_id AND p.deleted_at IS NULL
     WHERE pc.competition_id = c.id
       AND pc.deleted_at IS NULL
       AND pc.player_id IN (
         SELECT ms_ss.app_source_id
         FROM shop.model_sources ms_ss
                  JOIN shop.registry_entities re
                       ON re.entity_type = 'App\\Models\\Player'
                           AND re.entity_id = ms_ss.sourceable_id
                  JOIN shop.registries r
                       ON r.id = re.registry_id AND r.deleted_at IS NULL
                  JOIN shop.registry_entities re2
                       ON re2.registry_id = re.registry_id
                           AND re2.entity_type = 'App\\Models\\Player'
                  JOIN shop.model_sources ms_op
                       ON ms_op.sourceable_id = re2.entity_id
                           AND ms_op.gateway_app_id = '3c4b4488-2e0a-4a6e-a839-36d5b3902927'
                           AND ms_op.sourceable_type = 'App\\Models\\Player'
                  JOIN sr_operator_prod.players op
                       ON op.id = ms_op.app_source_id AND op.deleted_at IS NULL
         WHERE ms_ss.gateway_app_id = 'ab5aba77-cfa7-443c-a341-a77423659b51'
           AND ms_ss.sourceable_type = 'App\\Models\\Player'
     )) AS players_in_operator_count,
    -- players of this competition paired with a live sr_account_prod user
    (SELECT COUNT(DISTINCT pc.player_id)
     FROM sportstack_prod.player_competitions pc
              INNER JOIN sportstack_prod.players p ON p.id = pc.player_id AND p.deleted_at IS NULL
     WHERE pc.competition_id = c.id
       AND pc.deleted_at IS NULL
       AND pc.player_id IN (
         SELECT ms_ss.app_source_id
         FROM shop.model_sources ms_ss
                  JOIN shop.registry_entities re
                       ON re.entity_type = 'App\\Models\\Player'
                           AND re.entity_id = ms_ss.sourceable_id
                  JOIN shop.registries r
                       ON r.id = re.registry_id AND r.deleted_at IS NULL
                  JOIN shop.registry_entities re2
                       ON re2.registry_id = re.registry_id
                           AND re2.entity_type = 'App\\Models\\Player'
                  JOIN shop.model_sources ms_op
                       ON ms_op.sourceable_id = re2.entity_id
                           AND ms_op.gateway_app_id = '3c4b4488-2e0a-4a6e-a839-36d5b3902927'
                           AND ms_op.sourceable_type = 'App\\Models\\Player'
                  JOIN sr_operator_prod.players op
                       ON op.id = ms_op.app_source_id AND op.deleted_at IS NULL
                  JOIN sr_account_prod.users u
                       ON u.id = op.sr_account_user_id AND u.deleted_at IS NULL
         WHERE ms_ss.gateway_app_id = 'ab5aba77-cfa7-443c-a341-a77423659b51'
           AND ms_ss.sourceable_type = 'App\\Models\\Player'
     )) AS players_with_account_user_count
FROM sportstack_prod.competitions c
WHERE c.deleted_at IS NULL
ORDER BY c.id;



-- View: vw_sportstack_competition_fixtures_with_sr_account_users
-- Purpose: List of all competitions with their fixtures, players, and associated sr_account_prod users
-- Columns: competition_id, competition_name, competition_session_start, competition_season_end, sportstack_fixture_id, sportstack_fixture_name, sportstack_fixture_date, sportstack_fixture_start_at, sportstack_fixture_end_at, shop_player_id, operator_player_id, account_user_name, account_user_email, sportstack_player_id, player_fullname, player_passport, player_date_of_birth, player_gender_name
-- Sources: sportstack_prod, sr_operator_prod, sr_account_prod
CREATE
OR REPLACE VIEW vw_sportstack_competition_fixtures_with_sr_account_users AS SELECT
    f.competition_id,
    c.name AS competition_name,
    c.season_start AS competition_session_start,
    c.season_end AS competition_season_end,
    f.id AS sportstack_fixture_id,
    CONCAT(th.`name`,' vs ', ta.`name`) AS sportstack_fixture_name,
    f.date AS sportstack_fixture_date,
    f.start_at AS sportstack_fixture_start_at,
    f.end_at AS sportstack_fixture_end_at,
    ms.sourceable_id AS shop_player_id,
    ms_op.app_source_id AS operator_player_id,
    u.user_name AS account_user_name,
    u.email AS account_user_email,
    pc.player_id AS sportstack_player_id,
    CONCAT(p.first_name, ' ', p.last_name) AS player_fullname,
    p.passport_number AS player_passport,
    p.date_of_birth AS player_date_of_birth,
    g.name AS player_gender_name
FROM sportstack_prod.competitions c
         LEFT JOIN sportstack_prod.fixtures f ON f.competition_id = c.id AND f.deleted_at IS NULL
         LEFT JOIN sportstack_prod.teams ta ON ta.id = f.away_team_id AND ta.deleted_at IS NULL
         LEFT JOIN sportstack_prod.teams th ON th.id = f.home_team_id AND th.deleted_at IS NULL
         LEFT JOIN sportstack_prod.player_competitions pc ON pc.competition_id = c.id
         LEFT JOIN sportstack_prod.players p ON p.id = pc.player_id AND p.deleted_at IS NULL
         LEFT JOIN sportstack_prod.genders g ON g.id = p.gender_id AND g.deleted_at IS NULL
-- sportstack player -> shop entity (gateway = sportstack app)
         INNER JOIN shop.model_sources ms
                    ON ms.gateway_app_id = 'ab5aba77-cfa7-443c-a341-a77423659b51'
                        AND ms.sourceable_type = 'App\\Models\\Player'
                        AND ms.app_source_id = pc.player_id
-- shop entity -> registry -> partner shop entity
         INNER JOIN shop.registry_entities re
                    ON re.entity_type = 'App\\Models\\Player'
                        AND re.entity_id = ms.sourceable_id
         INNER JOIN shop.registries r
                    ON r.id = re.registry_id AND r.deleted_at IS NULL
         INNER JOIN shop.registry_entities re2
                    ON re2.registry_id = re.registry_id
                        AND re2.entity_type = 'App\\Models\\Player'
-- partner shop entity -> operator player id (gateway = operator app)
         INNER JOIN shop.model_sources ms_op
                    ON ms_op.sourceable_id = re2.entity_id
                        AND ms_op.gateway_app_id = '3c4b4488-2e0a-4a6e-a839-36d5b3902927'
                        AND ms_op.sourceable_type = 'App\\Models\\Player'
         INNER JOIN sr_operator_prod.players op
                    ON op.id = ms_op.app_source_id
                        AND op.deleted_at IS NULL
-- keep only operator players paired with a live sr_account user
         INNER JOIN sr_account_prod.users u
                    ON u.id = op.sr_account_user_id
                        AND u.deleted_at IS NULL
WHERE c.deleted_at IS NULL;
