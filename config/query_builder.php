<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Name of databases are used
    |--------------------------------------------------------------------------
    */
    'databases' => [
        'sr_account' => env('QB_DB_SR_ACCOUNT', 'sr_account'),
        'sr_operator' => env('QB_DB_SR_OPERATOR', 'sr_operator'),
        'sports_stack' => env('QB_DB_SPORTS_STACK', 'sports_stack'),
        'shop' => env('QB_DB_SHOP', 'shop'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Allowed Sources (Tables & Views)
    |--------------------------------------------------------------------------
    | Only these tables/views are accessible to users.
    | Each item includes: real database name, display label, and allowed columns
    */
    'sources' => [

        'vw_personal_accounts' => [
            'label'   => 'Personal Accounts',
            'type'    => 'view',
            'columns' => [
                'organization_name'  => ['label' => 'Organization Name',     'type' => 'string'],
                'id'                 => ['label' => 'ID',                    'type' => 'number'],
                'full_name'          => ['label' => 'Full Name',             'type' => 'string'],
                'email'              => ['label' => 'Email',                 'type' => 'string'],
                'phone'              => ['label' => 'Phone',                 'type' => 'string'],
                'assigned_player'    => ['label' => 'Assigned Player',       'type' => 'string'],
                'holder_full_name'   => ['label' => 'Holder Full Name',      'type' => 'string'],
                'holder_email'       => ['label' => 'Holder Email',          'type' => 'string'],
                'holder_phone'       => ['label' => 'Holder Phone',          'type' => 'string'],
            ],
        ],

        'vw_biz_accounts' => [
            'label'   => 'Business Accounts',
            'type'    => 'view',
            'columns' => [
                'account_type'       => ['label' => 'Account Type',          'type' => 'string'],
                'organization_name'  => ['label' => 'Organization Name',     'type' => 'string'],
                'id'                 => ['label' => 'ID',                    'type' => 'number'],
                'full_name'          => ['label' => 'Full Name',             'type' => 'string'],
                'email'              => ['label' => 'Email',                 'type' => 'string'],
                'phone'              => ['label' => 'Phone',                 'type' => 'string'],
                'assigned_player'    => ['label' => 'Assigned Player',       'type' => 'string'],
            ],
        ],

        'vw_personal_accounts2' => [
            'label'   => 'Personal Accounts2',
            'type'    => 'view',
            'columns' => [
                'organization_name'   => ['label' => 'Organization Name',     'type' => 'string'],
                'id'                  => ['label' => 'ID',                    'type' => 'number'],
                'full_name'           => ['label' => 'Full Name',             'type' => 'string'],
                'email'               => ['label' => 'Email',                 'type' => 'string'],
                'phone'               => ['label' => 'Phone',                 'type' => 'string'],
                'created_at'          => ['label' => 'Created At',            'type' => 'datetime'],
                'assigned_player'     => ['label' => 'Assigned Player',       'type' => 'string'],
                'count_holders'       => ['label' => 'Count of Holders',      'type' => 'number'],
                'holder_full_names'   => ['label' => 'Holder Full Names',     'type' => 'string'],
                'holder_emails'       => ['label' => 'Holder Emails',         'type' => 'string'],
            ],
        ],

        'vw_competition_teams' => [
            'label'   => 'Competition Teams',
            'type'    => 'view',
            'columns' => [
                'id'        => ['label' => 'ID',          'type' => 'number'],
                'NAME'      => ['label' => 'Name',        'type' => 'string'],
                'team_name' => ['label' => 'Team Name',   'type' => 'string'],
            ],
        ],

        'vw_competition_teams_players' => [
            'label'   => 'Competition Teams and Players',
            'type'    => 'view',
            'columns' => [
                'id'                => ['label' => 'ID',                  'type' => 'number'],
                'name'              => ['label' => 'Name',                'type' => 'string'],
                'team_id'           => ['label' => 'Team ID',             'type' => 'number'],
                'team_name'         => ['label' => 'Team Name',           'type' => 'string'],
                'player_first_name' => ['label' => 'Player First Name',   'type' => 'string'],
                'player_last_name'  => ['label' => 'Player Last Name',    'type' => 'string'],
            ],
        ],

        'vw_competition_moments' => [
            'label'   => 'Competition Moments',
            'type'    => 'view',
            'columns' => [
                'id'            => ['label' => 'ID',              'type' => 'number'],
                'moments_count' => ['label' => 'Moments Count',   'type' => 'number'],
                'name'          => ['label' => 'Name',            'type' => 'string'],
            ],
        ],

        'vw_events_without_highlights' => [
            'label'   => 'Events Without Highlights',
            'type'    => 'view',
            'columns' => [
                'id'    => ['label' => 'ID',     'type' => 'number'],
                'title' => ['label' => 'Title',  'type' => 'string'],
            ],
        ],

        'vw_events_without_sections_and_highlights' => [
            'label'   => 'Events Without Sections and Highlights',
            'type'    => 'view',
            'columns' => [
                'id'    => ['label' => 'ID',     'type' => 'number'],
                'title' => ['label' => 'Title',  'type' => 'string'],
            ],
        ],

        'vw_player_teams' => [
            'label'   => 'Player Teams',
            'type'    => 'view',
            'columns' => [
                'player_id'   => ['label' => 'Player ID',     'type' => 'number'],
                'player_name' => ['label' => 'Player Name',   'type' => 'string'],
                'player_number' => ['label' => 'Player Number',   'type' => 'string'],
                'player_position' => ['label' => 'Player Position',   'type' => 'string'],
                'team_count'  => ['label' => 'Team Count',    'type' => 'number'],
                'team_names'  => ['label' => 'Team Names',    'type' => 'string'],
            ],
        ],

        'vw_event_players' => [
            'label'   => 'Event Players',
            'type'    => 'view',
            'columns' => [
                'id'            => ['label' => 'ID',              'type' => 'number'],
                'title'         => ['label' => 'Title',           'type' => 'string'],
                'date'          => ['label' => 'Date',            'type' => 'datetime'],
                'player_id'     => ['label' => 'Player ID',       'type' => 'number'],
                'player_name'   => ['label' => 'Player Name',     'type' => 'string'],
                'position_name' => ['label' => 'Position Name',   'type' => 'string'],
                'player_number' => ['label' => 'Player Number',   'type' => 'string'],
            ],
        ],

        'vw_organization_teams' => [
            'label'   => 'Organization Teams',
            'type'    => 'view',
            'columns' => [
                'id'        => ['label' => 'ID',          'type' => 'number'],
                'name'      => ['label' => 'Name',        'type' => 'string'],
                'team_name' => ['label' => 'Team Name',   'type' => 'string'],
                'team_sex'  => ['label' => 'Team Sex',    'type' => 'string'],
                'age_group' => ['label' => 'Age Group',   'type' => 'string'],
            ],
        ],

        'vw_users' => [
            'label'   => 'SportsStack Users',
            'type'    => 'view',
            'columns' => [
                'created_at'    => ['label' => 'Created At',     'type' => 'datetime'],
                'email'         => ['label' => 'Email',          'type' => 'string'],
                'id'            => ['label' => 'ID',             'type' => 'number'],
                'identity'      => ['label' => 'Identity',       'type' => 'string'],
                'mobile_number' => ['label' => 'Mobile Number',  'type' => 'string'],
                'name'          => ['label' => 'Name',           'type' => 'string'],
                'username'      => ['label' => 'Username',       'type' => 'string'],
                'uuid'          => ['label' => 'UUID',           'type' => 'string'],
            ],
        ],

        'vw_teams_with_clubs' => [
            'label'   => 'SportsStack Teams with their clubs',
            'type'    => 'view',
            'columns' => [
                'id'                 => ['label' => 'ID',                   'type' => 'number'],
                'name'               => ['label' => 'Name',                 'type' => 'string'],
                'club_name'          => ['label' => 'Club Name',            'type' => 'string'],
                'age_group_name'     => ['label' => 'Age Group Name',       'type' => 'string'],
                'gender_name'        => ['label' => 'Gender Name',          'type' => 'string'],
                'organization_names' => ['label' => 'Organization Names',   'type' => 'string'],
            ],
        ],

        'vw_invoices' => [
            'label'   => 'SportsStack Invoices',
            'type'    => 'view',
            'columns' => [
                'amount'        => ['label' => 'Amount',          'type' => 'number'],
                'created_at'    => ['label' => 'Created At',      'type' => 'datetime'],
                'currency_name' => ['label' => 'Currency Name',   'type' => 'string'],
                'email'         => ['label' => 'Email',           'type' => 'string'],
                'full_name'     => ['label' => 'Full Name',       'type' => 'string'],
                'gateway'       => ['label' => 'Gateway',         'type' => 'string'],
                'id'            => ['label' => 'ID',              'type' => 'number'],
                'is_cloned'     => ['label' => 'Is Cloned',       'type' => 'boolean'],
                'label'         => ['label' => 'Label',           'type' => 'string'],
                'ref_id'        => ['label' => 'Ref ID',          'type' => 'string'],
                'status'        => ['label' => 'Status',          'type' => 'number'],
                'updated_at'    => ['label' => 'Updated At',      'type' => 'datetime'],
                'vat_amount'    => ['label' => 'VAT Amount',      'type' => 'number'],
            ],
        ],

        'vw_invoices_with_services' => [
            'label'   => 'SportsStack Invoices with Services',
            'type'    => 'view',
            'columns' => [
                'amount'        => ['label' => 'Amount',          'type' => 'number'],
                'created_at'    => ['label' => 'Created At',      'type' => 'datetime'],
                'currency_name' => ['label' => 'Currency Name',   'type' => 'string'],
                'email'         => ['label' => 'Email',           'type' => 'string'],
                'full_name'     => ['label' => 'Full Name',       'type' => 'string'],
                'gateway'       => ['label' => 'Gateway',         'type' => 'string'],
                'id'            => ['label' => 'ID',              'type' => 'number'],
                'is_cloned'     => ['label' => 'Is Cloned',       'type' => 'boolean'],
                'label'         => ['label' => 'Label',           'type' => 'string'],
                'service_names' => ['label' => 'Service Names',   'type' => 'string'],
                'ref_id'        => ['label' => 'Ref ID',          'type' => 'string'],
                'status'        => ['label' => 'Status',          'type' => 'number'],
                'updated_at'    => ['label' => 'Updated At',      'type' => 'datetime'],
                'vat_amount'    => ['label' => 'VAT Amount',      'type' => 'number'],
            ],
        ],

        'vw_paid_invoices_with_events_without_highlights' => [
            'label'   => 'Paid Invoices with Events Without Highlights',
            'type'    => 'view',
            'columns' => [
                'invoice_id'            => ['label' => 'Invoice ID',              'type' => 'number'],
                'invoice_uuid'          => ['label' => 'Invoice UUID',            'type' => 'string'],
                'fixture_id'            => ['label' => 'Fixture ID',              'type' => 'number'],
                'fixture_uuid'          => ['label' => 'Fixture UUID',            'type' => 'string'],
                'event_id'              => ['label' => 'Event ID',                'type' => 'number'],
                'event_title'           => ['label' => 'Event Title',             'type' => 'string'],
                'service_names'         => ['label' => 'Service Names',           'type' => 'string'],
                'status'                => ['label' => 'Status',                  'type' => 'number'],
                'amount'                => ['label' => 'Amount',                  'type' => 'number'],
                'created_at'            => ['label' => 'Created At',              'type' => 'datetime'],
                'updated_at'            => ['label' => 'Updated At',              'type' => 'datetime'],
                'is_cloned'             => ['label' => 'Is Cloned',               'type' => 'boolean'],
                'currency_name'         => ['label' => 'Currency Name',           'type' => 'string'],
                'payment_gateway_name'  => ['label' => 'Payment Gateway Name',    'type' => 'string'],
                'payment_reference_id'  => ['label' => 'Payment Reference ID',    'type' => 'string'],
                'label'                 => ['label' => 'Label',                   'type' => 'string'],
                'vat_amount'            => ['label' => 'VAT Amount',              'type' => 'number'],
                'email'                 => ['label' => 'Email',                   'type' => 'string'],
                'full_name'             => ['label' => 'Full Name',               'type' => 'string'],
            ],
        ],

        'vw_invoices_with_events_with_invalid_section_links' => [
            'label'   => 'Invoices with Events Without Highlights and Invalid Section Links',
            'type'    => 'view',
            'columns' => [
                'amount'                => ['label' => 'Amount',                  'type' => 'number'],
                'created_at'            => ['label' => 'Created At',              'type' => 'datetime'],
                'currency_name'         => ['label' => 'Currency Name',           'type' => 'string'],
                'email'                 => ['label' => 'Email',                   'type' => 'string'],
                'event_id'              => ['label' => 'Event ID',                'type' => 'number'],
                'event_section_type'    => ['label' => 'Event Section Type',      'type' => 'string'],
                'event_title'           => ['label' => 'Event Title',             'type' => 'string'],
                'fixture_id'            => ['label' => 'Fixture ID',              'type' => 'number'],
                'fixture_uuid'          => ['label' => 'Fixture UUID',            'type' => 'string'],
                'full_name'             => ['label' => 'Full Name',               'type' => 'string'],
                'invoice_id'            => ['label' => 'Invoice ID',              'type' => 'number'],
                'invoice_uuid'          => ['label' => 'Invoice UUID',            'type' => 'string'],
                'is_cloned'             => ['label' => 'Is Cloned',               'type' => 'boolean'],
                'label'                 => ['label' => 'Label',                   'type' => 'string'],
                'payment_gateway_name'  => ['label' => 'Payment Gateway Name',    'type' => 'string'],
                'payment_reference_id'  => ['label' => 'Payment Reference ID',    'type' => 'string'],
                'service_names'         => ['label' => 'Service Names',           'type' => 'string'],
                'status'                => ['label' => 'Status',                  'type' => 'number'],
                'updated_at'            => ['label' => 'Updated At',              'type' => 'datetime'],
                'vat_amount'            => ['label' => 'VAT Amount',              'type' => 'number'],
                'video_url'             => ['label' => 'Video URL',               'type' => 'string'],
            ],
        ],

        'vw_events_with_invalid_section_links' => [
            'label'   => 'Events with Invalid Section Links',
            'type'    => 'view',
            'columns' => [
                'event_id'            => ['label' => 'Event ID',              'type' => 'number'],
                'event_section_id'    => ['label' => 'Event Section ID',      'type' => 'number'],
                'event_section_type'  => ['label' => 'Event Section Type',    'type' => 'string'],
                'title'               => ['label' => 'Title',                 'type' => 'string'],
                'video_url'           => ['label' => 'Video URL',             'type' => 'string'],
            ],
        ],

        'vw_sportstack_players_with_team_org_competition' => [
            'label'   => 'SportsStack Players with Team, Organization, and Competition',
            'type'    => 'view',
            'columns' => [
                'created_at'      => ['label' => 'Created At',        'type' => 'datetime'],
                'date_of_birth'   => ['label' => 'Date of Birth',     'type' => 'datetime'],
                'emirates_id'     => ['label' => 'Emirates ID',       'type' => 'string'],
                'first_name'      => ['label' => 'First Name',        'type' => 'string'],
                'gender_name'     => ['label' => 'Gender Name',       'type' => 'string'],
                'is_verified'     => ['label' => 'Is Verified',       'type' => 'boolean'],
                'last_name'       => ['label' => 'Last Name',         'type' => 'string'],
                'organizer_name'  => ['label' => 'Organizer Name',    'type' => 'string'],
                'passport_number' => ['label' => 'Passport Number',   'type' => 'string'],
                'player_id'       => ['label' => 'Player ID',         'type' => 'number'],
                'updated_at'      => ['label' => 'Updated At',        'type' => 'datetime'],
            ],
        ],

        'vw_sportstack_competition_fixtures_with_sr_account_users' => [
            'label'   => 'SportsStack Competition Fixtures with SR Account Users',
            'type'    => 'view',
            'columns' => [
                'competition_id'              => ['label' => 'Competition ID',                'type' => 'number'],
                'competition_name'            => ['label' => 'Competition Name',              'type' => 'string'],
                'competition_session_start'   => ['label' => 'Competition Session Start',     'type' => 'datetime'],
                'competition_season_end'      => ['label' => 'Competition Season End',        'type' => 'datetime'],
                'sportstack_fixture_id'       => ['label' => 'Sportstack Fixture ID',         'type' => 'number'],
                'sportstack_fixture_name'     => ['label' => 'Sportstack Fixture Name',       'type' => 'string'],
                'sportstack_fixture_date'     => ['label' => 'Sportstack Fixture Date',       'type' => 'datetime'],
                'sportstack_fixture_start_at' => ['label' => 'Sportstack Fixture Start At',   'type' => 'datetime'],
                'sportstack_fixture_end_at'   => ['label' => 'Sportstack Fixture End At',     'type' => 'datetime'],
                'shop_player_id'              => ['label' => 'Shop Player ID',                'type' => 'number'],
                'operator_player_id'          => ['label' => 'Operator Player ID',            'type' => 'number'],
                'account_user_name'           => ['label' => 'Account User Name',             'type' => 'string'],
                'account_user_email'          => ['label' => 'Account User Email',            'type' => 'string'],
                'sportstack_player_id'        => ['label' => 'Sportstack Player ID',          'type' => 'number'],
                'player_number'               => ['label' => 'Player Number',                 'type' => 'string'],
                'player_passport'             => ['label' => 'Player Passport',               'type' => 'string'],
                'player_date_of_birth'        => ['label' => 'Player Date of Birth',          'type' => 'datetime'],
                'player_gender_name'          => ['label' => 'Player Gender Name',            'type' => 'string'],
            ],
        ],

        'vw_sportstack_competition_fixtures_with_sr_account_users_aggr' => [
            'label'   => 'SportsStack Competition Fixtures with SR Account Users [Aggregate]',
            'type'    => 'view',
            'columns' => [
                'competition_id'                 => ['label' => 'Competition ID',                     'type' => 'number'],
                'competition_name'               => ['label' => 'Competition Name',                   'type' => 'string'],
                'season_start'                   => ['label' => 'Season Start',                       'type' => 'datetime'],
                'season_end'                     => ['label' => 'Season End',                         'type' => 'datetime'],
                'fixtures_count'                 => ['label' => 'Fixtures Count',                     'type' => 'number'],
                'players_count'                  => ['label' => 'Players Count',                      'type' => 'number'],
                'players_in_operator_count'      => ['label' => 'Players in Operator Count',          'type' => 'number'],
                'players_with_account_user_count'=> ['label' => 'Players with Account User Count',    'type' => 'number'],
            ],
        ],

//        'vw_event_report' => [
//            'label'   => 'Match Report',
//            'type'    => 'view',
//            'columns' => [
//                'event_id'                  => ['label' => 'Event ID',                    'type' => 'number'],
//                'event_name'                => ['label' => 'Event Name',                  'type' => 'string'],
//                'event_date'                => ['label' => 'Event Date',                  'type' => 'string'],
//                'player_id'                 => ['label' => 'Player ID',                   'type' => 'number'],
//                'player_first_name'         => ['label' => 'Player First Name',           'type' => 'string'],
//                'player_last_name'          => ['label' => 'Player Last Name',            'type' => 'string'],
//                'player_number'             => ['label' => 'Player Number',               'type' => 'string'],
//                'player_position_name'      => ['label' => 'Player Position Name',        'type' => 'string'],
//                'player_team_name'          => ['label' => 'Player Team Name',            'type' => 'string'],
//                'organization_name'         => ['label' => 'Organization Name',           'type' => 'string'],
//                'event_type_id'             => ['label' => 'Event Type ID',               'type' => 'number'],
//                'event_type_name'           => ['label' => 'Event Type Name',             'type' => 'string'],
//                'class'                     => ['label' => 'Class',                       'type' => 'string'],
//                'home_team_id'              => ['label' => 'Home Team ID',                'type' => 'number'],
//                'home_team_name'            => ['label' => 'Home Team Name',              'type' => 'string'],
//                'away_team_id'              => ['label' => 'Away Team ID',                'type' => 'number'],
//                'away_team_name'            => ['label' => 'Away Team Name',              'type' => 'string'],
//                'first_half_duration'       => ['label' => 'First Half Duration',         'type' => 'string'],
//                'first_half_real_duration'  => ['label' => 'First Half Real Duration',    'type' => 'time'],
//                'second_half_duration'      => ['label' => 'Second Half Duration',        'type' => 'string'],
//                'second_half_real_duration' => ['label' => 'Second Half Real Duration',   'type' => 'time'],
//                'extra1_duration'           => ['label' => 'Extra 1 Duration',            'type' => 'string'],
//                'extra1_real_duration'      => ['label' => 'Extra 1 Real Duration',       'type' => 'time'],
//                'extra2_duration'           => ['label' => 'Extra 2 Duration',            'type' => 'string'],
//                'extra2_real_duration'      => ['label' => 'Extra 2 Real Duration',       'type' => 'time'],
//                'third_duration'            => ['label' => 'Third Duration',              'type' => 'string'],
//                'third_real_duration'       => ['label' => 'Third Real Duration',         'type' => 'time'],
//                'duration'                  => ['label' => 'Duration',                    'type' => 'number'],
//                'real_duration'             => ['label' => 'Real Duration',               'type' => 'time'],
//                'competition_id'            => ['label' => 'Competition ID',              'type' => 'number'],
//                'competition_name'          => ['label' => 'Competition Name',            'type' => 'string'],
//            ],
//        ],
//
//        'players' => [
//            'label'   => 'Players',
//            'type'    => 'table',
//            'columns' => [
//                'assign_date'        => ['label' => 'Assign Date',         'type' => 'date'],
//                'assigner_user_id'   => ['label' => 'Assigner User ID',   'type' => 'number'],
//                'birth_date'         => ['label' => 'Birth Date',         'type' => 'date'],
//                'class'              => ['label' => 'Class',              'type' => 'string'],
//                'created_at'         => ['label' => 'Created At',         'type' => 'datetime'],
//                'deleted_at'         => ['label' => 'Deleted At',         'type' => 'datetime'],
//                'first_name'         => ['label' => 'First Name',         'type' => 'string'],
//                'id'                 => ['label' => 'ID',                 'type' => 'number'],
//                'is_merged'          => ['label' => 'Is Merged',          'type' => 'boolean'],
//                'last_name'          => ['label' => 'Last Name',          'type' => 'string'],
//                'locked_in_tunnel'   => ['label' => 'Locked In Tunnel',   'type' => 'boolean'],
//                'position_id'        => ['label' => 'Position ID',        'type' => 'number'],
//                'sex'                => ['label' => 'Sex',                'type' => 'string'],
//                'show_in_tunnel'     => ['label' => 'Show In Tunnel',     'type' => 'boolean'],
//                'sr_account_user_id' => ['label' => 'SR Account User ID', 'type' => 'number'],
//                'tunnel_id'          => ['label' => 'Tunnel ID',          'type' => 'string'],
//                'tunnel_org_id'      => ['label' => 'Tunnel Org ID',      'type' => 'number'],
//                'updated_at'         => ['label' => 'Updated At',         'type' => 'datetime'],
//                'user_name'          => ['label' => 'Username',           'type' => 'string'],
//                'password'          => ['label' => 'Password',            'type' => 'string'],
//            ],
//        ],
//
//        'teams' => [
//            'label'   => 'Teams',
//            'type'    => 'table',
//            'columns' => [
//                'abbr'            => ['label' => 'Abbreviation',     'type' => 'string'],
//                'age_group_id'    => ['label' => 'Age Group ID',     'type' => 'number'],
//                'created_at'      => ['label' => 'Created At',       'type' => 'datetime'],
//                'deleted_at'      => ['label' => 'Deleted At',       'type' => 'datetime'],
//                'id'              => ['label' => 'ID',               'type' => 'number'],
//                'label'           => ['label' => 'Label',            'type' => 'string'],
//                'name'            => ['label' => 'Name',             'type' => 'string'],
//                'organization_id' => ['label' => 'Organization ID',  'type' => 'number'],
//                'sex'             => ['label' => 'Sex',              'type' => 'string'],
//                'sport_id'        => ['label' => 'Sport ID',         'type' => 'number'],
//                'temp'            => ['label' => 'Temporary',        'type' => 'boolean'],
//                'tunnel'          => ['label' => 'Tunnel',           'type' => 'boolean'],
//                'updated_at'      => ['label' => 'Updated At',       'type' => 'datetime'],
//                'user_name'       => ['label' => 'Username',         'type' => 'string'],
//            ],
//        ],
//
//        'player_team' => [
//            'label'   => 'Player-Team',
//            'type'    => 'table',
//            'columns' => [
//                'id'          => ['label' => 'ID',            'type' => 'number'],
//                'is_active'   => ['label' => 'Is Active',     'type' => 'boolean'],
//                'is_merged'   => ['label' => 'Is Merged',     'type' => 'boolean'],
//                'number'      => ['label' => 'Number',        'type' => 'number'],
//                'player_id'   => ['label' => 'Player ID',     'type' => 'number'],
//                'position_id' => ['label' => 'Position ID',   'type' => 'number'],
//                'team_id'     => ['label' => 'Team ID',       'type' => 'number'],
//            ],
//        ],
//
//        'positions' => [
//            'label'   => 'Positions',
//            'type'    => 'table',
//            'columns' => [
//                'abbr'        => ['label' => 'Abbreviation',  'type' => 'string'],
//                'created_at'  => ['label' => 'Created At',    'type' => 'datetime'],
//                'id'          => ['label' => 'ID',            'type' => 'number'],
//                'name'        => ['label' => 'Name',          'type' => 'string'],
//                'parent_name' => ['label' => 'Parent Name',   'type' => 'string'],
//                'sport_id'    => ['label' => 'Sport ID',      'type' => 'number'],
//                'updated_at'  => ['label' => 'Updated At',    'type' => 'datetime'],
//            ],
//        ],
//
//        'highlights' => [
//            'label'   => 'Highlights',
//            'type'    => 'table',
//            'columns' => [
//                'comment'           => ['label' => 'Comment',            'type' => 'string'],
//                'created_at'        => ['label' => 'Created At',         'type' => 'datetime'],
//                'created_by_id'     => ['label' => 'Created By ID',      'type' => 'number'],
//                'deleted_at'        => ['label' => 'Deleted At',         'type' => 'datetime'],
//                'event_section_id'  => ['label' => 'Event Section ID',   'type' => 'number'],
//                'exact_from_time'   => ['label' => 'Exact Start Time',   'type' => 'time'],
//                'exact_until_time'  => ['label' => 'Exact End Time',     'type' => 'time'],
//                'from_time'         => ['label' => 'Start Time',         'type' => 'time'],
//                'id'                => ['label' => 'ID',                 'type' => 'number'],
//                'show_from_time'    => ['label' => 'Show From Time',     'type' => 'time'],
//                'show_until_time'   => ['label' => 'Show Until Time',    'type' => 'time'],
//                'star'              => ['label' => 'Star Rating',        'type' => 'number'],
//                'status'            => ['label' => 'Status',             'type' => 'string'],
//                'until_time'        => ['label' => 'End Time',           'type' => 'time'],
//                'updated_at'        => ['label' => 'Updated At',         'type' => 'datetime'],
//                'video_problem'     => ['label' => 'Video Problem',      'type' => 'boolean'],
//            ],
//        ],
//
//        'highlight_details' => [
//            'label'   => 'Highlight Details',
//            'type'    => 'table',
//            'columns' => [
//                'comment'        => ['label' => 'Comment',            'type' => 'string'],
//                'count'          => ['label' => 'Count',              'type' => 'number'],
//                'created_at'     => ['label' => 'Created At',         'type' => 'datetime'],
//                'deleted_at'     => ['label' => 'Deleted At',         'type' => 'datetime'],
//                'exact_moment'   => ['label' => 'Exact Moment',       'type' => 'time'],
//                'highlight_id'   => ['label' => 'Highlight ID',       'type' => 'number'],
//                'id'             => ['label' => 'ID',                 'type' => 'number'],
//                'player_id'      => ['label' => 'Player ID',          'type' => 'number'],
//                'tag_id'         => ['label' => 'Tag ID',             'type' => 'number'],
//                'tag_player_count'=> ['label' => 'Tag Player Count',  'type' => 'number'],
//                'team_id'        => ['label' => 'Team ID',            'type' => 'number'],
//                'updated_at'     => ['label' => 'Updated At',         'type' => 'datetime'],
//            ],
//        ],

//        'export_test_data' => [
//            'label'   => 'Test Data',
//            'type'    => 'table',
//            'columns' => [
//                'id' => ['label' => 'ID',               'type' => 'number'],
//                'name' => ['label' => 'Name',           'type' => 'string'],
//                'email' => ['label' => 'Email',         'type' => 'string'],
//                'description' => ['label' => 'Description', 'type' => 'string'],
//                'payload' => ['label' => 'Payload',     'type' => 'string'],
//                'created_at' => ['label' => 'Created At', 'type' => 'datetime'],
//            ]
//        ],

//        'events' => [
//            'label'   => 'Matches',
//            'type'    => 'table',
//            'columns' => [
//                'ad_id'                     => ['label' => 'Ad ID',                'type' => 'number'],
//                'author'                    => ['label' => 'Author',               'type' => 'number'],
//                'away_team_color'           => ['label' => 'Away Team Color',      'type' => 'string'],
//                'away_team_id'              => ['label' => 'Away Team ID',         'type' => 'number'],
//                'class'                     => ['label' => 'Class',                'type' => 'string'],
//                'competition_type_id'       => ['label' => 'Competition Type ID',  'type' => 'number'],
//                'created_at'                => ['label' => 'Created At',           'type' => 'datetime'],
//                'date'                      => ['label' => 'Date',                 'type' => 'date'],
//                'deleted_at'                => ['label' => 'Deleted At',           'type' => 'datetime'],
//                'description'               => ['label' => 'Description',          'type' => 'string'],
//                'end_time'                  => ['label' => 'End Time',             'type' => 'time'],
//                'event_type_id'             => ['label' => 'Event Type ID',        'type' => 'number'],
//                'finished'                  => ['label' => 'Finished',             'type' => 'boolean'],
//                'has_audio'                 => ['label' => 'Has Audio',            'type' => 'boolean'],
//                'home_team_color'           => ['label' => 'Home Team Color',      'type' => 'string'],
//                'home_team_id'              => ['label' => 'Home Team ID',         'type' => 'number'],
//                'id'                        => ['label' => 'ID',                   'type' => 'number'],
//                'is_sellable'               => ['label' => 'Is Sellable',          'type' => 'boolean'],
//                'is_without_result'         => ['label' => 'Is Without Result',    'type' => 'boolean'],
//                'manual_away_goals'         => ['label' => 'Manual Away Goals',    'type' => 'number'],
//                'manual_away_penalty'       => ['label' => 'Manual Away Penalty',  'type' => 'number'],
//                'manual_home_goals'         => ['label' => 'Manual Home Goals',    'type' => 'number'],
//                'manual_home_penalty'       => ['label' => 'Manual Home Penalty',  'type' => 'number'],
//                'match_format_problem'      => ['label' => 'Match Format Problem', 'type' => 'boolean'],
//                'operator_id'               => ['label' => 'Operator ID',          'type' => 'number'],
//                'power_bi_show'             => ['label' => 'Power BI Show',        'type' => 'boolean'],
//                'provider_sr_account_user_id'=> ['label' => 'Provider ID',         'type' => 'number'],
//                'right_owner_sr_account_user_id' => ['label' => 'Right Owner ID',  'type' => 'number'],
//                'sport_id'                  => ['label' => 'Sport ID',             'type' => 'number'],
//                'start_time'                => ['label' => 'Start Time',           'type' => 'time'],
//                'status'                    => ['label' => 'Status',               'type' => 'string'],
//                'title'                     => ['label' => 'Title',                'type' => 'string'],
//                'tunnel_request_id'         => ['label' => 'Tunnel Request ID',    'type' => 'number'],
//                'tunnel_status'             => ['label' => 'Tunnel Status',        'type' => 'string'],
//                'updated_at'                => ['label' => 'Updated At',           'type' => 'datetime'],
//            ],
//        ],
//
//        'event_sections' => [
//            'label'   => 'Match Sections',
//            'type'    => 'table',
//            'columns' => [
//                'created_at'                 => ['label' => 'Created At',              'type' => 'datetime'],
//                'deleted_at'                 => ['label' => 'Deleted At',              'type' => 'datetime'],
//                'end_time'                   => ['label' => 'End Time',                'type' => 'time'],
//                'event_id'                   => ['label' => 'Event ID',                'type' => 'number'],
//                'gif_url'                    => ['label' => 'GIF URL',                 'type' => 'string'],
//                'id'                         => ['label' => 'ID',                      'type' => 'number'],
//                'psd'                        => ['label' => 'PSD File',                'type' => 'string'],
//                'recording_duration_problem' => ['label' => 'Recording Duration Problem', 'type' => 'boolean'],
//                'sd'                         => ['label' => 'SD Quality',              'type' => 'string'],
//                'section_type_id'            => ['label' => 'Section Type ID',         'type' => 'number'],
//                'set'                        => ['label' => 'Set',                     'type' => 'string'],
//                'sst'                        => ['label' => 'SST',                     'type' => 'string'],
//                'start_time'                 => ['label' => 'Start Time',              'type' => 'time'],
//                'updated_at'                 => ['label' => 'Updated At',              'type' => 'datetime'],
//                'video_url'                  => ['label' => 'Video URL',               'type' => 'string'],
//                'watermark_config'           => ['label' => 'Watermark Config',        'type' => 'string'],
//                'watermark_position'         => ['label' => 'Watermark Position',      'type' => 'string'],
//            ],
//        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Join Constraints
    |--------------------------------------------------------------------------
    */
    'max_joins'        => env('QB_MAX_JOINS', 7),
    'max_conditions'   => env('QB_MAX_CONDITIONS', 10),
    'max_result_rows'   => env('QB_MAX_RESULT_ROWS', 100),
    'limitation_time_for_export'   => env('QB_LIMITATION_TIME_FOR_EXPORT', 60),
    'job_timeout' => env('QB_JOB_TIMEOUT', 90),

    /*
    |--------------------------------------------------------------------------
    | Allowed Join Types
    |--------------------------------------------------------------------------
    */
    'join_types' => ['INNER JOIN', 'LEFT JOIN', 'RIGHT JOIN'],

    /*
    |--------------------------------------------------------------------------
    | Allowed Operators per column type
    |--------------------------------------------------------------------------
    */
    'operators' => [
        'string' => [
            '='        => 'Equals',
            '!='       => 'Not Equals',
            'LIKE'     => 'Contains',
            'NOT LIKE' => 'Does Not Contain',
            'IN'       => 'In List',
        ],
        'number' => [
            '='        => 'Equals',
            '!='       => 'Not Equals',
            '>'        => 'Greater Than',
            '>='       => 'Greater Than or Equal',
            '<'        => 'Less Than',
            '<='       => 'Less Than or Equal',
            'BETWEEN'  => 'Between Two Values',
            'IN'       => 'In List',
        ],
        'date' => [
            '='        => 'Equals',
            '>'        => 'After',
            '>='       => 'On or After',
            '<'        => 'Before',
            '<='       => 'On or Before',
            'BETWEEN'  => 'Date Range',
        ],
        'datetime' => [
            '='        => 'Equals',
            '>'        => 'After',
            '>='       => 'On or After',
            '<'        => 'Before',
            '<='       => 'On or Before',
            'BETWEEN'  => 'Date Range',
        ],
        'boolean' => [
            '='        => 'Equals',
        ],
    ],

];
